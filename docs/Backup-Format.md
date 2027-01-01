# Backup-Dateiformat (`.edbak`)

Ein Backup sichert **alle** Daten einer NutzerIn in einer passwortverschlüsselten Datei. Ver- und Entschlüsselung
passieren vollständig im Browser (`assets/crypto.js`); der Server sieht keinen Klartext. Die geschützten Angaben
werden beim Sichern entschlüsselt und beim Einspielen mit dem Schlüssel des Zielkontos neu verschlüsselt. Deshalb
lässt sich ein Backup **in jedes Konto** einspielen.

| Name | Was | Wer legt es an | Abschnitt |
|---|---|---|---|
| **Backup** | `.edbak`, die Daten *einer* NutzerIn | die NutzerIn selbst | 1–4 |
| **Konto-Backup** | dieselben Daten, auf dem Server abgelegt | die Verwaltung, je Konto | 5 |
| **Komplett-Backup** | `.edk`, ein SQL-Dump jeder Tabelle | die Verwaltung, für die Installation | 6 |

Das Komplett-Backup hilft, wenn der Webspace weg ist, nicht, wenn sich jemand vertan hat. Das **Archiv des
Protokolls** (Abschnitt 7) ist kein Backup, es benutzt nur dasselbe Siegel und dieselbe Ablage.

**Gelesen wird genau ein Stand:** Containerfassung 4 mit Nutzlast 13 und einer Kennung, die mit `nadoku-` beginnt.
Alles andere wird mit Grund abgewiesen, ehe etwas geschrieben ist. Die Kennung entscheidet über das Alter, nicht die
Fassungsnummer der Anwendung; `web_version` steht nur zur Auskunft da.

| Weg | Wo geprüft | Antwort auf eine alte Datei |
|---|---|---|
| eigenes Backup, Browser | `fassung4Oeffnen()`, sobald das Manifest offen ist | der Satz `EDBAK_ALT_SATZ`; ein falsches Passwort meldet sich vorher, denn auch das Manifest ist verschlüsselt |
| eigenes Backup, Server | `api/backup_restore.php` | `409 kennung_alt` oder `409 version_alt`; eine fremde Kennung `400 format` |
| Konto-Backup einspielen und freigeben | `edbak_paket_zu_alt()` | derselbe Satz; eine fremde Kennung gilt als nicht lesbar |
| freigegebenes Paket abholen | `api/adminbackup_freigabe.php` | `409 fassung_alt` mit dem Satz |

---

## 1. Container, Fassung 4

### 1.1 Warum mehrteilig

Ein Backup mit 5000 Einsätzen trägt rund drei Millionen Spurpunkte. Am Stück wäre das eine JSON-Zeichenkette, an der
ein Telefon scheitert, und ein POST, den viele Webserver ablehnen. Die Datei besteht deshalb aus Teilen: einem Kopf,
Fenstern mit je 250 Einträgen und Teilen mit GPS-Punkten.

Die **250** kommen von der strengsten verbreiteten Servergrenze: nginx nimmt in der Vorgabe 1 MB je Anfrage, und der
Rückweg schickt genau diese Fenster. Am 5000er-Bestand ist das größte 0,44 MB groß.

### 1.2 Aufbau

Ein ZIP, **gespeichert und nicht gepackt** (`compressionMethod: 0`), denn die Teile sind schon gzip-gepackt und
verschlüsselt:

| Eintrag | Inhalt |
|---|---|
| `manifest.edbak` | Teileliste mit SHA-256 je Teil, Backup-Kennung, Zeit |
| `kopf.edbak` | Stammdaten, Diensttage, `eintraege_gesamt` |
| `eintraege/0001.edbak` … | je 250 Einträge (Einsätze **und** Ruhesegmente) ohne Punkte |
| `spuren/0001.edbak` … | Punktlisten, je Teil rund 100 000 Punkte |

Das Manifest im Klartext:

```jsonc
{
  "format": "nadoku-backup-manifest",
  "fassung": 4,
  "kennung": "9f3c…",              // 16 Byte Zufall, hex: bindet die Teile
  "erzeugt_am": "2026-08-31T12:00:00.000Z",
  "web_version": "28.4.3",         // nur zur Auskunft
  "nutzlast": 13,                  // Fassung des Inhalts, Abschnitt 2
  "teile": [
    { "name": "kopf.edbak",          "art": "kopf",      "sha256": "…" },
    { "name": "eintraege/0001.edbak","art": "eintraege", "sha256": "…" },
    { "name": "spuren/0001.edbak",   "art": "spuren",    "sha256": "…" }
  ],
  "eintragsteile": 1,
  "eintraege": 188,                // Einsätze und Ruhesegmente zusammen
  "spurteile": 1,
  "spuren": 182,
  "punkte": 55861,
  "pat_key_check": "3f2a…",        // Abschnitt 1.7
  "unlesbar": 0,                   // Abschnitt 1.7
  "ort_unlesbar": 0
}
```

Der erste Eintrag in `teile` **muss** `art: "kopf"` sein. Die Reihenfolge ist die Nummerierung in den Zusatzdaten
(1.4). Im Archiv steht das Manifest zuletzt, weil es erst dann alle Prüfsummen kennt; gelesen wird nach Namen.

Ein Eintragsteil und ein Spurteil im Klartext:

```jsonc
{ "missions": [ /* … Abschnitt 2 */ ], "rest_segments": [ /* … */ ] }

{ "spuren": [
    { "spur_ref": 1, "punkte": [ [0, 47.72, 10.31, 712.5, 1721383200], … ],
      //                          seq lat    lon    ele    ts (Unix-Sekunden, UTC)
      "stufe": 2, "n_original": 443, "n": 443 } ] }
```

- **`spur_ref`** ist der Index des Eintrags über das ganze Backup: erst alle Einsätze, dann alle Ruhesegmente. Sie ist
  über alle Fenster eindeutig und gilt nur in dieser Datei. Ein Eintrag ohne Spur hat keine.
- **Punkte statt verschlossener Stücke:** Auf dem Server liegen Spuren in Stücken, die nur der Browser öffnet
  (`docs/Technik.md` 7). Er schreibt sie als Punktliste, damit sie in jedes Konto passen.
- **Geschnitten wird an Spurgrenzen**, und die Einteilung steht vor dem ersten Abruf fest, weil die Zusatzdaten die
  Gesamtzahl der Teile tragen.

### 1.3 Jedes Teil ist ein Container

| Bytes | Inhalt |
|---|---|
| 0–7 | Magie: ASCII `EDBAK2` + `0x00` + Fassung `0x04` |
| 8 | Flag: `1` = Inhalt gzip-gepackt, `0` = roh |
| 9–12 | Rundenzahl der Schlüsselableitung (big endian) |
| 13–28 | Salt (16 Bytes), **in allen Teilen derselbe** |
| 29–40 | AES-GCM-Initialisierungsvektor (12 Bytes, je Teil neu) |
| ab 41 | Chiffretext, die letzten 16 Bytes sind das GCM-Tag |

Schlüssel: `PBKDF2-SHA256(Backup-Passwort, Salt, Runden, 32 Bytes)`, Verfahren AES-256-GCM. Die **Rundenzahl steht im
Kopf**, damit eine spätere Anhebung ältere Dateien nicht unlesbar macht.

Eine Datei mit unbekannter Fassungsnummer wird als „stammt aus einer neueren Fassung" gemeldet und nicht als falsches
Passwort. Ein einzeln vorgelegtes Teil bekommt eine eigene Meldung.

### 1.4 Die Zusatzdaten binden den Platz des Teils

```
AAD = die ersten 13 Bytes  ‖  eine der beiden Zeichenketten (UTF-8):

  Manifest       EDBAK4|manifest
  jedes andere   EDBAK4|<kennung>|<name>|<nr>/<gesamt>
```

`<nr>` ist die Stellung in der Teileliste, ab 1 gezählt. Ein fehlendes, doppeltes, vertauschtes oder aus einem
**anderen** Backup stammendes Teil fällt damit beim Entsiegeln auf. Die SHA-256 im Manifest fängt dieselben Fälle,
sagt aber etwas anderes: „dieses Teil gehört nicht hierher" statt „ließ sich nicht öffnen".

### 1.5 Eine Schlüsselableitung je Vorgang

Salt und Rundenzahl stehen in allen Teilen gleich. Der Schlüssel wird einmal abgeleitet, sonst wären es bei zwölf
Teilen zwölf Ableitungen zu je 600 000 Runden (`KDF_ITER_ZIEL`). Wer eine Datei liest, nimmt beides aus dem Manifest.

### 1.6 Von Hand öffnen (Python)

```python
import hashlib, gzip, json, struct, zipfile
from cryptography.hazmat.primitives.ciphers.aead import AESGCM

passwort = '…'

def teil_oeffnen(roh, schluessel, aad_text):
    assert roh[:6] == b'EDBAK2' and roh[7] == 4, 'kein Teil der Fassung 4'
    kopf, flag = roh[:13], roh[8]
    aad = kopf + aad_text.encode('utf-8')
    koerper = AESGCM(schluessel).decrypt(roh[29:41], roh[41:], aad)
    return json.loads(gzip.decompress(koerper) if flag == 1 else koerper)

with zipfile.ZipFile('backup.edbak') as z:
    m = z.read('manifest.edbak')
    runden = struct.unpack('>I', m[9:13])[0]
    key = hashlib.pbkdf2_hmac('sha256', passwort.encode(), m[13:29], runden, 32)

    manifest = teil_oeffnen(m, key, 'EDBAK4|manifest')
    gesamt = len(manifest['teile'])
    for nr, t in enumerate(manifest['teile'], start=1):
        roh = z.read(t['name'])
        assert hashlib.sha256(roh).hexdigest() == t['sha256'], t['name']
        aad = f"EDBAK4|{manifest['kennung']}|{t['name']}|{nr}/{gesamt}"
        inhalt = teil_oeffnen(roh, key, aad)
        # art 'kopf': Stammdaten, Diensttage · 'eintraege': missions,
        # rest_segments · 'spuren': Liste mit spur_ref und punkte
```

### 1.7 Unlesbare Angaben

Lässt sich ein Einsatz beim Sichern nicht entschlüsseln, **bleibt der Chiffretext in der Datei**, statt zu
verschwinden: Wer den Verdacht hat, dass mit den Daten etwas nicht stimmt, legt als Erstes ein Backup an, und genau
dieses Backup darf den Verlust nicht vollenden.

| Was nicht aufging | In der Datei | Gezählt in |
|---|---|---|
| geschützte Angaben | `pat_blob` mit `pat_unreadable: true` statt `pat` | `unlesbar` |
| Orte und Reanimation | `ort_huelle` (Base64) mit `ort_unlesbar: true` | `ort_unlesbar` |

Die Anwendung nennt die Zahl beim Sichern und warnt vor dem Einspielen. Ob der Chiffretext im Zielkonto lesbar ist,
entscheidet `pat_key_check`, die Prüfsumme des Inhaltsschlüssels, mit dem gesichert wurde. Passt sie nicht oder fehlt
sie, fragt das Einspielen nach. Über den Schlüssel verrät sie nichts.

## 2. Inneres JSON

**Nutzlast 13.** Der Kopf trägt `format`, `version`, `created_at`, `app`, `user`, `pat_key_check`, `stammdaten`,
`days` und `eintraege_gesamt`; die Einträge stehen in den Eintragsteilen. Zusammen gelesen:

```jsonc
{
  "format": "nadoku-backup",
  "version": 13,
  "app": "nadoku-notarzt",
  "created_at": "2026-07-20T18:00:00+00:00",   // UTC
  "user": { "email": "...", "name": "..." },   // Herkunftskonto, zur Anzeige
  "pat_key_check": "3f2a…",                    // 32 Hexzeichen oder null
  "eintraege_gesamt": 188,

  "stammdaten": {
    // Der NAME ist der tragbare Schlüssel: Datenbankkennungen gälten nur in
    // der Datenbank, aus der das Backup stammt.
    "bases":    [ { "name": "Hochkreuth", "lat": 47.72, "lon": 10.31,
                    "is_default": 1 } ],

    // kind: "air" | "ground" (Betriebsart)
    // typ:  "standard" | "bergwacht" | "veranstaltung" | "sonstiges"
    // kurz: Kurzname bis 16 Zeichen, null = keiner
    // base_ref darf bei jedem Typ außer "standard" null sein.
    // roles: Kennungen aus CREW_ROLES, alphabetisch: p1, p2, hems, fr
    //        (Luft), driver, trainee (Boden), other (beide)
    "vehicles": [ { "name": "Alpenfalke 1", "kurz": null, "typ": "standard",
                    "kind": "air", "base_ref": "Hochkreuth",
                    "roles": ["fr", "hems", "other", "p1", "p2"],
                    "capabilities": ["bergwacht", "winch"], "is_default": 1 } ],

    "crew_presets":    [ { "role_code": "p1", "name": "…", "base_ref": "Hochkreuth" } ],
    "bw_units":        [ { "name": "Bergwacht Sonnenau", "base_ref": "Hochkreuth" } ],
    "resources":       [ { "name": "RTW Talwang 21/83", "base_ref": "Hochkreuth" } ],
    "transport_dests": [ { "name": "Bergklinik Sonnenau", "lat": 47.72, "lon": 10.31,
                           "base_ref": "Hochkreuth" } ]
  },

  "days": [ {
    "id": 17,                             // gilt NUR in dieser Datei;
                                          // day_id verweist darauf
    "day": "2026-07-19",                  // lokales Datum des Dienstbeginns
    "started_at": "2026-07-19 05:00:00",  // UTC
    "ended_at":   "2026-07-19 17:30:00",
    "kind": "air",                        // null = noch nicht zugeordnet
    // Eingefroren beim Anlegen; beim Einspielen aus der Datei genommen,
    // nicht aus den heutigen Stammdaten nachgeschlagen.
    "vehicle_name": "Alpenfalke 1", "vehicle_typ": "standard", "vehicle_kurz": null,
    "base_name": "Hochkreuth", "base_lat": 47.72, "base_lon": 10.31,
    "capabilities": ["winch"],
    // Verweise auf die Stammdaten, null, wenn sie fehlen
    "vehicle_ref": "Alpenfalke 1", "base_ref": "Hochkreuth",
    "notes": "…",
    "deleted_at": null,                   // gesetzt = im Papierkorb
    // Die Schlüsselmenge ist der eingefrorene Rollensatz, auch leere Rollen.
    "crew": { "fr": "…", "hems": "…", "other": null, "p1": "…", "p2": null },
    // Uhr-Kennungen, auch mehrere. Ohne sie legte ein später Upload
    // derselben Uhr den Diensttag noch einmal an.
    "refs": [ { "day_ref": "d-41-0938175520", "device_id": "watch-001" } ]
  } ],

  "missions": [ {
    "client_ref": "m-42-1837704912",      // Schutz vor Dubletten
    "day_id": 17,
    "started_at": "2026-07-19 08:15:00",
    "ended_at":   "2026-07-19 09:02:00",  // null = kein Abschluss
    "created_at": "2026-07-19 08:16:12",
    "manual": 0, "final": 1, "origin": "watch", "edited": 0,
    "geraet_art": "uhr", "geraet_modell": "…",   // null = unbekannt
    "distance_m": 38400, "ascent_m": 550,
    "deleted_at": null, "deleted_with_day": 0,   // Papierkorb
    "transport_mode": "ground",           // air | ground | ambulant | null
    "na_escort": 1, "false_alarm": 0, "schockraum": 0, "secondary": 0,
    "start_src": "base",                  // base | prev_site | prev_dest |
                                          // manual | null
    "winch": 0, "winch_cycles": null, "winch_cycles_pat": null, "winch_airload": 0,
    "bergwacht": 0, "bw_unit": null, "bw_info": null, "other_ema": null,
    // crew_override = 0: der Einsatz erbt die Besatzung seines Diensttags.
    // Sonst stehen hier nur die belegten Rollen.
    "crew_override": 0, "crew": { },

    // Die geschützten Angaben, in der Datei offen (der Container ist ja
    // verschlüsselt). start nur bei start_src = "manual".
    "pat": { "last": "…", "first": "…", "dob": "1984-05-02", "age": null,
             "dx": "Polytrauma", "mission_no": "2026-0042",
             "loc":   { "addr": "Ringstr. 18, 87411 Hochkreuth", "lat": 47.72, "lon": 10.31 },
             "site_desc": "Zufahrt über Forstweg",
             "notes": "Landeplatz durch die Feuerwehr freigeräumt.",
             "start": { "addr": "Wache Hochkreuth", "lat": 47.72, "lon": 10.31 },
             "transport_dest": { "addr": "Klinikum …", "lat": 47.72, "lon": 10.31 },
             "ortshoehe": 712 },

    "phases": [ { "phase": 2, "occurred_at": "2026-07-19 08:15:00",
                  "lat": 47.72, "lon": 10.31 } ],
    "resus":  [ { "started_at": "2026-07-19 08:40:00",
                  "events": [ { "type": "adrenalin",
                                "occurred_at": "2026-07-19 08:43:00" } ] } ],
    "resources": [ "RTW 1", "First Responder" ],
    "schnitte": [ ],                      // Sperrvermerke, siehe unten
    "spur_ref": 1, "stufe": 2, "n_original": 443, "n": 443
  } ],

  "rest_segments": [ {
    "client_ref": "r-…", "day_id": 17,
    "started_at": "…", "ended_at": "…", "final": 1,
    "geraet_art": "uhr", "geraet_modell": "…",
    "deleted_at": null, "deleted_with_day": 0,
    // Zeiträume, die aus der Spur gelöscht und gegen eine erneute Lieferung
    // gesperrt sind
    "loeschungen": [ { "von_ts": 1721390000, "bis_ts": 1721390600,
                       "n_punkte": 37, "erstellt_am": "2026-07-19 10:00:00" } ],
    "spur_ref": 82, "stufe": 2, "n_original": 129, "n": 129
  } ]
}
```

Im Kopf steht außerdem `schnitte_verwaist`, **nur wenn größer als 0**: die Zahl der Sperrvermerke, deren Quelle sich
nicht auflösen ließ. Es dürfte sie nicht geben.

### Die GPS-Daten in der Datei

Die Datei trägt den Stand, der auf dem Server liegt. Ist eine Spur dort schon **ausgedünnt** (Stufe 3,
`docs/Technik.md` 7.1), steht die ausgedünnte Spur in der Datei, und `n_original` nennt die ursprüngliche Punktzahl.
Wer den vollen Stand behalten will, sichert vor Ablauf der Frist. Die Koordinaten sind auf 10⁻⁶ Grad genau (rund 0,11
m), die Höhe auf 0,1 m.

Ein eingespielter Bestand wird vom Wartungslauf wieder verdichtet und ausgedünnt (`docs/Technik.md` 7.4). Eine Spur
hat höchstens **50 000 Punkte** (`LIMIT_TRACKPUNKTE_SPUR`).

### Der Papierkorb in der Datei

Gelöschte Diensttage, Einsätze und Ruhesegmente stehen in jedem Backup. **Übernommen wird der Zustand, nicht der
Zeitpunkt:** Beim Einspielen zählt nur, *ob* `deleted_at` gesetzt ist, und die 90-Tage-Frist beginnt neu. Mit dem
alten Zeitpunkt löschte der nächste Aufräumjob Einträge, die noch niemand gesehen hat.

`deleted_with_day = 1` heißt: mit dem ganzen Diensttag gelöscht. Der Eintrag erscheint nicht einzeln im Papierkorb und
kehrt mit dem Tag zurück.

### Feldkonventionen

- Zeitstempel sind `JJJJ-MM-TT hh:mm:ss` in **UTC**, `ts` sind Unix-Sekunden.
- Zusatzfelder folgen `server/mission_fields.php`. Unbekannte Felder überliest der Rückweg.
- **`origin`** ist die Herkunft und wird nie geändert:

  | Wert | Bedeutung |
  |---|---|
  | `watch` | Garmin-Uhr-App |
  | `android` | Android-App auf dem Handy |
  | `wear` | an der Wear-OS-Uhr begonnen, vom Handy gesendet |
  | `manual` | im Einsatzformular angelegt |
  | `import` | aus einer Datei übernommen |
  | `schnitt` | aus einem Ruhesegment geschnitten |

  Ein unbekannter Wert wird nicht übernommen, sondern aus dem Präfix der `client_ref` abgeleitet
  (`herkunft_ableiten()` in `server/geraete_lib.php`).
- **`manual`** heißt in der Datenbank `uhr_gesperrt`: Ein Gerät überschreibt den Einsatz nicht mehr. **`edited`**
  sagt, dass er nach dem Anlegen verändert wurde.
- **`geraet_art`** (`uhr`, `handy`, `sonstiges`) und **`geraet_modell`** sind eine Momentaufnahme vom Anlegen. `null`
  heißt unbekannt.
- **`schnitte`** sind die Sperrvermerke des Schnitts, leer erlaubt:

  ```jsonc
  { "quelle_art": "rest",              // "rest" | "mission"
    "quelle_ref": "r-17-3391822034",   // client_ref der Quelle
    "von_ts": 1756718400, "bis_ts": 1756722000,
    "n_punkte": 143,
    "erstellt_am": "2026-09-02 10:14:31" }   // UTC, reist mit
  ```

- **`is_default`** wird nur übernommen, wenn im Zielkonto noch kein Standard gesetzt ist.

## 3. Einspielen

### Der Ablauf

1. **Manifest öffnen, Teileliste prüfen**, bevor etwas angelegt wird.
2. **Kopf und Eintragsteile senden** (`api/backup_restore.php`). Der Server legt an und antwortet mit der Spurkarte:
   `spur_ref` → angelegter Datensatz.
3. **GPS-Daten senden** (`api/backup_spuren_restore.php`), in Häppchen. Vorhandenes wird übersprungen; ein
   abgebrochenes Einspielen lässt sich damit fortsetzen.

Eingespielt wird immer in das **eigene, angemeldete** Konto. Vorhandenes wird nie überschrieben, nur Fehlendes
ergänzt. Der Vorgang ist gefahrlos wiederholbar.

### Ortsdaten nur verschlossen

Der Server nimmt Orte der Phasen, Reanimation und Spuren nur verschlossen an. Der Browser bringt die Datei vor dem
Senden in diese Form (`einstellungen.php`, Helfer `rw…`):

| In der Datei | Was der Browser sendet |
|---|---|
| `phases[].lat/lon`, `resus` | `ort_huelle`, verschlossen für das Schlüsselpaar des Zielkontos und an die `client_ref` gebunden; die Phasen ohne Ort |
| `pat` | `pat_blob`, mit dem Schlüssel des Zielkontos verschlüsselt (`edk2:`) |
| `punkte` | verschlossene Stücke; eine ausgedünnte Spur als ein Stück der Stufe 3 |
| `ort_huelle` mit `ort_unlesbar` | unverändert |

Findet der Server dennoch Klartext (`edbak_klartext_fund()`), antwortet er `400 klartext`, und es ist nichts
geschrieben. Ausgenommen ist der Demo-Reset: Seine Daten liegen offen im Repositorium, und dort verschließt der Server
selbst.

### Dubletten

- **Einsätze und Ruhesegmente** über `client_ref`, **Stammdaten** über ihren Namen.
- **Diensttage** über die `client_ref` ihrer Einsätze. Führen diese auf mehrere verschiedene Tage, entscheidet
  ersatzweise ein Fingerabdruck aus Datum, Beginn, Ende, Art und den eingefrorenen Bezeichnungen, und der Fall wird
  als `tag_mehrdeutig` gezählt.

### Der Papierkorb beim Einspielen

1. Alle gelöschten Einträge eines Vorgangs bekommen denselben `deleted_at`, den des Vorgangs.
2. **`deleted_with_day` ist eine UND-Verknüpfung:** `1` nur, wenn der Eintrag in der Datei am Tag hing **und** der
   Zieltag hier im Papierkorb liegt. Sonst entstünde ein Eintrag, der im Papierkorb unsichtbar und nicht
   wiederherstellbar ist.
3. Ein **aktiver** Tag der Datei wird übersprungen, wenn am selben Datum hier ein Tag im Papierkorb liegt
   (`tag_im_papierkorb`): Das Löschen war eine bewusste Handlung. Seine Einträge zählen als `tag_uebersprungen`.
4. Ein in der Datei **gelöschter** Tag entsteht als Papierkorbeintrag, wenn er hier nicht gefunden wird. Wird er
   gefunden, bleibt der Zieltag unangetastet, auch wenn er aktiv ist.
5. Ein **aktiver** Eintrag, dessen Zieltag hier im Papierkorb liegt, wird abgelehnt. Er wäre sonst halb sichtbar: in
   der Suche ja, in der Tagesübersicht nein.

Überspringgründe in der Rückmeldung: `bereits_vorhanden`, `datum_oder_zeit`, `aufbau`, `tag_im_papierkorb`,
`tag_unbrauchbar`, `tag_uebersprungen`, `tag_mehrdeutig`.

### Eine unbrauchbare Angabe kostet ihre Zeile, nicht den Lauf

Jede Angabe läuft durch die Prüfschicht (`validate_lib.php`). Was sie nicht besteht, fehlt danach und steht gezählt
unter `rejected`; die Abschlussmeldung nennt Feld und Anzahl. Übersprungene Stammdaten zählt `stammdaten_skipped`:
ohne Namen, mit unauflösbarem Standort oder ein Rettungsmittel, das die Prüfung nicht besteht.

### Sperrvermerke

Sie kommen nach allen Einsätzen und Ruhesegmenten zurück, weil ein Vermerk auf zwei Datensätze zeigt. Steht die Quelle
in einem späteren Fenster, wird er nachgereicht.

| Lage | Ausgang (`stats.schnitte`) |
|---|---|
| Ziel neu angelegt, Quelle auflösbar, Werte brauchbar | übernommen |
| Ziel stand schon da | übersprungen: Ein Einspielen belebt keine Sperre wieder, die hier jemand zurückgenommen hat |
| Ziel nicht angelegt, Quelle nicht auflösbar oder Wert unbrauchbar | verworfen, mit Grund (`schnitt_ohne_ziel`, `schnitt_ohne_quelle`, `schnitt_werte`, `schnitt_aufbau`) |

Höchstens `LIMIT_SCHNITTE` = 200 je Einsatz. **Die Grenze:** Nach einem abgebrochenen Einspielen gilt beim zweiten
Anlauf jeder Einsatz als vorhanden, und seine Vermerke kommen nicht mehr. Wer sie braucht, spielt in ein frisches
Konto ein.

## 4. Was nicht in der Datei steht

Das Format ist **aufgezählt**, nicht „alles, was in der Tabelle steht". Kommt eine Spalte hinzu, die gesichert werden
soll, ist sie in `backup_lib.php` einzutragen und hier zu ergänzen.

**Interne Verweise:** `user_id`, `device_id` und die `id` von Einsätzen und Ruhesegmenten. Sie gelten nur in der
Ausgangsdatenbank. `days[].id` steht als einzige darin, als Kennung innerhalb der Datei.

**`days.created_at`:** Die Spalte entscheidet, ob Geräte den Zeitraum eines Diensttags noch fortschreiben
(`docs/Technik.md` 8.5). Beim Einspielen wird sie auf den Dienstbeginn gesetzt; mit dem Zeitpunkt des Einspielens
schriebe ein Gerät den Zeitraum wieder fort.

**Ganze Bereiche, die nach einer Wiederherstellung fehlen:**

| Bereich | Warum | Folge |
|---|---|---|
| Geräte | ein mitgesichertes Gerät wäre ein mitgesicherter Zugang | jedes Gerät neu koppeln |
| Kopplungssitzungen (`pair_sessions`) | leben zehn Minuten und tragen schwebende Zugangsdaten | keine |
| Sperrliste (`deleted_refs`) | hängt an der Gerätekennung | ein noch gekoppeltes Gerät könnte einen endgültig gelöschten Einsatz erneut anlegen |
| gemerkte Geräte (`vertraute_geraete`) | gehören zu einem Browser an einer Adresse | die Anmeldung fragt wieder nach dem Code |
| Passkeys (`passkeys`) | gelten nur für die Adresse, an der sie entstanden | neu anlegen |

Dasselbe gilt für das Konto-Backup.

---

## 5. Konto-Backup

Erzeugt von `adminbackup_lib.php`, abgelegt unter `server/sicherungen/<kontokennung>/` als `<zeitstempel>_<8
Hexziffern>.zip`. Paketfassung **3**.

**Versiegelt, aber nicht Ende-zu-Ende.** Jeder Eintrag, auch `manifest.json`, ist gzip-gepackt und mit dem
**Serverschlüssel** versiegelt (`edsk1:`, `docs/Technik.md` 5.10). Der Server kann das Siegel öffnen; es schützt vor
einer kopierten Datei, einem mitgelesenen Versand und einem Blick in den Ordner. Die geschützten Angaben bleiben
darunter Chiffretext, genau wie in der Datenbank. Ohne Serverschlüssel entsteht kein Paket.

**Der Siegelzweck** ist `adminpaket|<kontokennung>|<paketname>|<teil>`. Ein Teil aus einem älteren Paket lässt sich
damit nicht unterschieben.

> **Wer ein Paket umbenennt, macht es unlesbar.** Der Dateiname ist Teil des Siegels, auch nach einer Rückkehr vom
> Backup-Ziel.

| Eintrag | Inhalt |
|---|---|
| `manifest.json` | Umfang, Schlüsselhüllen, Teileliste |
| `kopf.json` | Stammdaten, Diensttage, `eintraege_gesamt` |
| `eintraege/0001.json` … | je 250 Einträge ohne Punkte, mit `pat_blob` und `ort_huelle` (Base64) |
| `spuren/0001.json` … | Liste `{spur_ref, stuecke, stufe, n, fortsetzung?}`: die verschlossenen Stücke, wie sie liegen. Jedes trägt seine `stufe` (1 Gerät, 2 gepackt, 3 ausgedünnt) |

Im ZIP liegen die Teile ungepackt (`ZipArchive::CM_STORE`), weil ein Siegel sich nicht packen lässt; gepackt wird
davor mit `gzencode`.

```jsonc
// manifest.json
{
  "format":      "nadoku-adminsicherung",
  "version":     3,
  "erzeugt":     "2026-09-01T04:53:17Z",
  "web_version": "28.4.3",
  "konto":  { "account_key": "…16 Hexziffern…", "email": "…", "name": "…" },
  "schluessel": { "pat_wrap_rc": "…", "pat_key_check": "…", "kp_privat": "edk2:…" },
  "umfang": { "einsaetze": 42, "diensttage": 12, "ruhezeiten": 3,
              "papierkorb": { "einsaetze": 5, "diensttage": 1, "ruhezeiten": 5 } },
  "nutzlast": 13, "eintraege": 45, "eintragsteile": 1,
  "spurteile": 1, "spuren": 40, "punkte": 12345,
  "geschuetzte": 38,            // Einsätze mit pat_blob
  "ortsdaten_verschlossen": 61, // Einsatzhüllen und Spuren
  "teile":     ["kopf.json", "eintraege/0001.json", "spuren/0001.json"],
  "abgelehnt": []               // Spuren, die der Server nicht lesen konnte
}
```

- Die Zahlen in `umfang` zählen den Papierkorb **mit**.
- **`geschuetzte` und `ortsdaten_verschlossen`** entscheiden, ob ein Paket direkt in ein **anderes** Konto darf. Trägt
  es verschlossene Angaben, geht es nur über die Freigabe, weil nur der Browser des Zielkontos sie umschlüsseln kann.
- **`schluessel`** ist der Weg dorthin: `pat_wrap_rc` enthält den Inhaltsschlüssel, verpackt mit dem
  Wiederherstellungsschlüssel. Damit öffnet der Browser `kp_privat` und mit ihm Hüllen und Stücke. Ohne diesen Wert
  ließe sich ein Paket nur in dasselbe Konto zurückspielen.

**`konto.json`** im selben Ordner ist die Begleitdatei (Siegelzweck `adminkonto|<kontokennung>`, nicht gepackt):

```json
{
  "account_key": "…", "email": "…", "name": "…",
  "letzte_sicherung": "2026-08-16T18:22:31Z",
  "sicherungen": [ { "datei": "…", "erzeugt": "…", "umfang": { },
                     "kennung": "nadoku-adminsicherung" } ],
  "freigabe":    { "datei": "…", "ziel_user": 7, "erstellt": "…", "eingeloest": null }
}
```

Sie hält Name und Adresse fest, damit die Zuordnung eine Kontolöschung überlebt. Die Liste der Pakete entsteht
trotzdem aus dem Verzeichnis: Ein Eintrag ohne Datei täuscht kein Backup vor, und eine Datei ohne Eintrag bleibt
sichtbar.

**Wechsel des Serverschlüssels:** Paket und Begleitdatei werden unter demselben Namen umgehüllt, und erst nach einem
Nachweis der neuen Datei wird die alte ersetzt. Was auf einem Backup-Ziel liegt, bleibt unter dem bisherigen Schlüssel
(`docs/Technik.md` 9.4). Speichergrenze, Warnschwellen und der Auftrag „Alle sichern" stehen in `docs/Technik.md` 9.3.

---

## 6. Komplett-Backup (`.edk`, EDKOMP1)

Jede Tabelle der Datenbank als SQL-Dump. **Nicht enthalten ist `config.php`:** Sie trägt den Serverschlüssel, also
genau das, womit sich die Datei öffnen lässt. Sie gehört ins Wiederanlaufpaket (`docs/Betreiberhandbuch.md`).

### 6.1 Drei Schichten

    1. SQL-Text     ein Statement je Zeile, INSERT-Stapel bis 1 MB
    2. gzip         je Häppchen ein eigenes gzip-Glied
    3. EDKOMP1      AES-256-GCM je 256-KB-Block

Der Dump entsteht in Häppchen über mehrere Anfragen, daher die vielen gzip-Glieder. Das ist gültiges gzip, aber **PHPs
`gzdecode()` und `inflate_add()` lesen nur das erste Glied**, ohne Fehlermeldung. Richtig sind `gunzip`, `zcat`, in
PHP `gzopen()` mit `gzread()`, in Python `gzip.open()` und `gzip.decompress()`.

### 6.2 Aufbau der Datei

    Offset  Länge  Inhalt 0       8      "EDKOMP1\n" 8       n      Kopfzeile als JSON, danach "\n" (kein \n
    innerhalb) …              je Block: 4 Byte  Länge N der Chiffre, big endian (max. 262144) 12 Byte  Nonce 16 Byte
    Prüfsumme (GCM-Tag) N Byte  Chiffre

Der Name ist `JJJJ-MM-TTTHH-MM-SSZ_<8 Hexzeichen>.edk`. Der Zufall darin ist die zweite Schranke gegen einen Abruf
über den Browser; die erste ist `sicherungen/.htaccess`.

### 6.3 Die Kopfzeile

```json
{ "art": "komplett", "fassung": 1, "erzeugt": "2026-09-01T09:24:16Z",
  "web": "28.4.3", "migration": "2026_09_01_sicherungsziele",
  "tabellen": 34, "zeilen": 1121802, "roh": 45798320, "block": 262144,
  "kdf": null, "kennung": "04ab5524" }
```

- **`kdf: null`** heißt Serverschlüssel. Mit Passphrase steht dort
  `{"art":"pbkdf2","hash":"sha256","iter":600000,"salz":"<32 Hexzeichen>"}`.
- **`kennung`** sind die ersten acht Hexzeichen von SHA-256 über den Serverschlüssel, dieselbe wie auf dem
  Schlüsselblatt. Sie sagt, welcher Schlüssel es war. Ein Stand wird bei einem Schlüsselwechsel **nie** umgehüllt;
  danach öffnet ihn nur der Wert vom bisherigen Blatt.
- **`roh`** ist die Größe des gepackten Klartexts, nicht die des SQL.

### 6.4 Die Zusatzdaten binden Reihenfolge, Ende und Kopf

    edkomp1|<SHA-256 von "EDKOMP1\n" + Kopfzeile + "\n">|<Index>|<0 oder 1>

Die letzte Stelle ist 1 für den **letzten** Block. Ohne den Index ließen sich Blöcke vertauschen, ohne die
Endemarkierung ließe sich die Datei hinten abschneiden, ohne die Bindung an den Kopf ließe er sich austauschen. Der
Leser bestimmt den letzten Block aus der Dateiposition.

### 6.5 Der SQL-Text darin

- **Ein Statement je Zeile.** Kein Literal enthält einen echten Zeilenumbruch. INSERT-Stapel mit ausdrücklicher
  Spaltenliste.
- **Binärspalten hexadezimal** (`0x…`), eine leere als `''`.
- **Tabellen in einspielbarer Reihenfolge**, dazu `SET FOREIGN_KEY_CHECKS = 0`.
- **Kopfkommentare** mit Web-Version, Migrationsstand, Zeitpunkt, Datenbankserver und Tabellenzahl, dazu „NICHT
  ENTHALTEN: config.php" und „OHNE ZEILEN: …".
- **Endmarke** `-- EDKOMP-ENDE <n> Zeilen in <m> Tabellen`. Sie belegt, dass die Datei vollständig ist.

### 6.6 Von Hand öffnen (Python)

```python
import hashlib, json, struct, sys
from cryptography.hazmat.primitives.ciphers.aead import AESGCM

def oeffnen(pfad, schluessel_hex=None, passphrase=None):
    roh = open(pfad, 'rb').read()
    assert roh[:8] == b'EDKOMP1\n', 'keine EDKOMP1-Datei'
    ende = roh.index(b'\n', 8)
    kopfzeile = roh[8:ende + 1]
    kopf = json.loads(kopfzeile)
    bindung = hashlib.sha256(roh[:8] + kopfzeile).hexdigest()

    if kopf['kdf'] is None:
        schluessel = bytes.fromhex(schluessel_hex)          # server_key aus config.php
    else:
        k = kopf['kdf']
        schluessel = hashlib.pbkdf2_hmac('sha256', passphrase.encode(),
                                         bytes.fromhex(k['salz']), k['iter'], 32)

    aes = AESGCM(schluessel)
    pos, i, aus = ende + 1, 0, b''
    while pos < len(roh):
        (n,) = struct.unpack('>I', roh[pos:pos + 4]);           pos += 4
        nonce = roh[pos:pos + 12];                              pos += 12
        tag   = roh[pos:pos + 16];                              pos += 16
        chiffre = roh[pos:pos + n];                             pos += n
        aad = f"edkomp1|{bindung}|{i}|{1 if pos >= len(roh) else 0}".encode()
        aus += aes.decrypt(nonce, chiffre + tag, aad)           # Tag hinten anhängen
        i += 1
    return aus                    # das gepackte gzip

open('/tmp/dump.sql.gz', 'wb').write(oeffnen(sys.argv[1], schluessel_hex=sys.argv[2]))
# danach:  gunzip -c /tmp/dump.sql.gz > /tmp/dump.sql
```

### 6.7 Der Weg zurück

1. **`mysql`** (oder phpMyAdmin) mit der unverschlüsselt heruntergeladenen Fassung: `mysql -u… -p… DATENBANK <
   dump.sql`.
2. **`wiederherstellen.php`**, nur bei leerer Datenbank und mit Nachweisdatei, liest aus `sicherungen/eingang/`.
3. **Von Hand** über 6.6, danach Weg 1.

Stammt der Dump aus einer älteren Fassung, gehört danach `update.php` dazu. Die ganze Reihenfolge steht im
Betreiberhandbuch.

### 6.8 Was der Dump anders behandelt

- **Zwei Tabellen ohne Zeilen:** `sicherheit_ereignisse` und `rate_limits` stehen nur mit ihrem Schema darin
  (`KOMP_OHNE_ZEILEN`). Sie führen IP- und E-Mail-Adressen und verfallen bewusst; ein Stand liegt länger und geht
  außer Haus. Der Preis: Eine laufende Sperre ist nach dem Einspielen aufgehoben.
- **Schlüsselpaare reisen mit:** `users.rw_…` (Rückweg) und `users.kp_…` (Kontopaar) stehen im Dump wie jede Spalte,
  im Konto-Backup der Rückweg nicht. `kp_oeffentlich` ist mit dem Serverschlüssel versiegelt und an die Kontonummer
  gebunden; der Stand geht nur mit demselben Serverschlüssel wieder auf.
- **Gemerkte Geräte und Passkeys reisen mit Zeilen.** Auf derselben Adresse gelten sie weiter. Auf einer anderen
  schickt kein Browser das Cookie, und ein Passkey passt nicht zur Adresse: Die Karte „Zweitfaktor" zeigt ihn mit der
  Plakette „andere Adresse". Keine der Zeilen meldet für sich jemanden an.
- **Die Rolle** (`users.role`) steht im Dump, in keinem `.edbak` und keinem Konto-Backup.

---

## 7. Archiv des Protokolls

*Code: `server/protokoll_archiv_lib.php`; Betrieb: `docs/Technik.md` 10.6.*

Alle 7 Tage (einstellbar 1–31) schreibt der Job `protokoll_archiv` die Einträge eines abgelaufenen Zeitraums aus allen
Reitern der Protokollseite in ein Archiv. Es bleibt 365 Tage (90–1095) auf dem Server und geht mit dem Versand auf die
Backup-Ziele.

### 7.1 Name und Ablage

```
sicherungen/protokoll/2026-09-13T22-00-00Z_1a2b3c4d.zip
                      └──── Beginn (UTC) ───┘ └Kennung┘
```

Der **Beginn** ist Mitternacht in der Zeitzone der Anlage, als UTC geschrieben. Die **Kennung** ist die des
Serverschlüssels (`serverschluessel_kennung()`); ein Archiv eines anderen Schlüssels ist damit am Namen zu erkennen.
Beim Schlüsselwechsel bekommt es deshalb einen neuen Namen und geht noch einmal auf die Ziele.

### 7.2 Aufbau

Ein ungepacktes ZIP:

| Eintrag | Inhalt |
|---|---|
| `manifest.json.sk` | das Manifest, versiegelt |
| `<reiter>.<nnnn>.jsonl.sk` | je Reiter ein oder mehr Teile ab `0001`, je höchstens **1 MB** Klartext, versiegelt |

Versiegelt heißt `sk_versiegeln($klartext, $zweck)` mit dem Zweck `protokollarchiv|<Name des Archivs>|<Name des Teils
ohne .sk>`. Ein umbenanntes Archiv oder ein vertauschter Teil lässt sich nicht öffnen. Geteilt wird, weil AES-GCM den
Klartext am Stück verlangt.

### 7.3 Das Manifest

```json
{
  "format": "nadoku-protokollarchiv", "fassung": 1,
  "von": "2026-09-13 22:00:00", "bis": "2026-09-20 22:00:00",
  "kennung": "1a2b3c4d", "erzeugt": "2026-09-21T03:12:44Z", "web": "28.4.3",
  "zeilen": { "verwaltung": 41, "sicherheit": 7, "jobs": 318 },
  "teile": ["jobs.0001.jsonl", "sicherheit.0001.jsonl", "verwaltung.0001.jsonl"],
  "gekuerzt": {},
  "hinweis": "…"
}
```

`von` und `bis` sind UTC, `bis` ausschließlich. `gekuerzt` nennt je Reiter die Zeilen, die über die Grenze von **32
MB** Klartext gingen und nicht archiviert sind. `zeilen` und `gekuerzt` sind auch leer ein Objekt, nie eine Liste.

### 7.4 Eine Zeile

Je Zeile ein JSON-Objekt, `zeit` in UTC. Was hineindarf, hängt am Reiter:

| Reiter | Felder |
|---|---|
| Sicherheit, Sperrereignis | `zeit`, `art`, `topf`, `stufe`; **nicht** `merkmal` (IP oder Adresse) und `wer` |
| Sicherheit, CSP-Bericht | `zeit`, `art`, `richtlinie`, `quelle`, `seite`, `anzahl` |
| E-Mail, aus der Warteschlange | `zeit`, `art`, `vorlage` |
| alle übrigen | `zeit`, `art`, `urheber` (Kontonummer, 0 = kein Mensch), `urheber_art`, `betroffen`, `text`, `daten`, wie gespeichert, **samt Adressen im Text** |

### 7.5 Der Download

Die Seite (Verwaltung → Protokoll → Archiv, nur BetreiberIn) liefert das Archiv **entsiegelt** aus: ein gewöhnliches
ZIP `protokoll-<JJJJ-MM-TT>.zip` mit `manifest.json` und je Reiter einer `<reiter>.jsonl`. Ein Archiv eines anderen
Schlüssels braucht das Wiederanlaufpaket mit dem alten `config.php`.

**Von Hand öffnen:** Jeder Teil ist `edsk1:`, gefolgt von Base64 über Nonce (12 Byte), Tag (16 Byte) und Chiffretext.
Schlüssel ist `server_key` aus `config.php` (32 Byte, hexadezimal), Zusatzdaten sind
`edsk1|protokollarchiv|<Name>|<Teil>`. Der Klartext ist nicht gzip-gepackt.
