# Backup-Dateiformat (`.edbak`)

Der Export sichert **alle** Daten einer NutzerIn in einer
passwortverschlüsselten Datei. Seit **Version 2** passieren Ver- und
Entschlüsselung vollständig im Browser (`assets/crypto.js`) — der Server sieht
zu keinem Zeitpunkt Klartext. Weil die geschützten Angaben dabei entschlüsselt
in den Container wandern und beim Import mit dem Schlüssel des Zielkontos neu
verschlüsselt werden, lässt sich ein Backup **in jedes Konto** einspielen.

**Seit Web 11.0.0 ist die Datei mehrteilig** (Containerfassung 4): ein ZIP mit
versiegelten Teilen. **Seit Web 23 (S11-12) wird nur noch sie gelesen, und
nur mit Nutzlast 13.** Die einteiligen Fassungen 2 und 3 und die Nutzlasten 6
bis 12 trugen die Ortsdaten im Klartext; der Browser weist eine solche Datei
mit Grund ab (E-S11-85, Backlog Nr. 46). Die Entscheidung vom 31.08.2026
hatte das für NaDoku 1.0 vorgesehen; S11-12 hat es vorgezogen, weil es keine
alten Sicherungen mehr gibt.

**Seit Web 28.0.0 (GV-02, E-GV-02, -11) entscheidet die Kennung, nicht die
Fassungsnummer.** Dateien tragen `nadoku-…` in `format`; eine Datei mit der
alten Kennung `einsatzdoku-…` wird erkannt und abgewiesen, auf jedem Weg mit
demselben Satz (`EDBAK_ALT_SATZ` in `backup_lib.php`). `web_version` steht
weiter im Manifest, geprüft wird sie nicht: Bis Web 27 verlangte das eigene
Backup Hauptnummer 26, das Konto-Backup 27, und mit der Zählung ab 1.0 hätte
die Anwendung danach ihre eigenen Dateien abgewiesen. Der Grund der Grenze
gilt weiter — ältere Dateien können Gerätehüllen der Fassung 1 und Blöcke
`edk1:` tragen, die niemand mehr liest. Die Nutzlast bleibt 13.

| Weg | Wo geprüft | Antwort auf eine alte Datei |
|---|---|---|
| eigenes Backup, Browser | `fassung4Oeffnen()`, sobald das Manifest offen ist, vor jedem Teil und vor dem ersten Senden | der Satz; ein falsches Passwort meldet sich vorher, denn auch das Manifest ist verschlüsselt |
| eigenes Backup, Server | `api/backup_restore.php` | `409 kennung_alt` mit dem Satz; eine fremde Kennung `400 format` |
| Konto-Backup einspielen und freigeben | `edbak_paket_zu_alt()` | der Satz, ehe etwas geschrieben ist; eine fremde Kennung gilt als nicht lesbar |
| freigegebenes Paket abholen | `api/adminbackup_freigabe.php` | `409 fassung_alt` mit dem Satz |

| Fassung | Gestalt | geschrieben | gelesen |
|---|---|---|---|
| **4** | ZIP mit versiegelten Teilen (`PK`-Magie) | seit Web 11.0.0 | ja, seit Web 23 nur Nutzlast 13, seit Web 28 nur mit Kennung `nadoku-…` |
| 3 | eine versiegelte Datei (`EDBAK2`, Kopf mit Rundenzahl) | Web 5.0.0 – 10.3.0 | bis Web 22.7.0 |
| 2 | eine versiegelte Datei ohne Rundenzahl im Kopf | bis Web 4.7.0 | bis Web 22.7.0 |

### Drei Backups, drei Namen (S8/AP3, E-S8-06)

Das Wort „Backup" hieß in dieser Anwendung dreierlei, und dieses Dokument
beschreibt zwei davon. Seit Web 15.2.0 heißt jedes anders:

| Name | Was | Wer legt es an | Wo |
|---|---|---|---|
| **Backup** | `.edbak`, die Daten *einer* NutzerIn | die NutzerIn selbst, im eigenen Bereich | Abschnitte 1–4 |
| **Konto-Backup** | dasselbe Format, aber von der Verwaltung angelegt und auf dem Server abgelegt | die Verwaltung, je Konto | Abschnitt 5 |
| **Komplett-Backup** | `.edk`, Format `EDKOMP1`, ein SQL-Dump jeder Tabelle | die Verwaltung, für die ganze Installation | Abschnitt 6 |

**Bis Web 15.1.0 hieß das Konto-Backup „Admin-Backup"** — der Begriff ist
gestrichen (Konzept S8, Abschnitt 5.4). Gleich geblieben ist alles andere:
Format, Ablage, Freigabeweg.

**Das Komplett-Backup hilft gegen „der Webspace ist weg"**, nicht gegen
„jemand hat sich vertan". Backup und Konto-Backup können beides.

**Das Archiv des Protokolls ist keines davon** (seit Web 20.39.0): Es sichert
keine Daten, die man zurückspielen könnte, sondern hält Protokolleinträge
über ihre Frist hinaus. Sein Format steht trotzdem hier, in Abschnitt 7, weil
es denselben Siegel und dieselbe Ablage benutzt.

---

## 1. Container, Fassung 4 (seit Web 11.1.0)

### 1.1 Warum mehrteilig

Ein Backup mit 5000 Einsätzen trägt rund drei Millionen Spurpunkte. Bis
Web 10.3.0 entstand sie als **eine** JSON-Zeichenkette im Browser und ging als
**ein** POST zurück. Beides sprengt jedes Budget, das ein Telefon oder ein
einfacher Webspace hat — und zwar an der Stelle, an der jemand ohnehin schon
beunruhigt ist.

Fassung 4 zerlegt sie deshalb. **Gemessen** am Referenzbestand (87 Einsätze,
100 Ruhesegmente, 48 981 Spurpunkte): 218 KB statt 739 KB, also 70 % weniger,
bei gleichem Inhalt.

**In zwei Schritten, und der zweite steht hier.** Web 11.0.0 holte die
Punktlisten aus der Nutzlast heraus; übrig blieb ein `kern.edbak`, der beim
5000er-Bestand selbst 10,5 MB wog. Das ist auf dem Rückweg ein POST von
9,4 MB gegen ein Limit, das niemand kennt — nginx nimmt in der Vorgabe 1 MB —
und im Server ein Bau von 39,5 MB gegen ein Budget von 64. Web 11.1.0 zerlegt
deshalb auch ihn, in einen Kopf und Eintragsfenster. **`kern.edbak` gibt es
nicht mehr**; eine solche Datei wird beim Öffnen mit Namen abgewiesen. Sie
kann nur im Werkstattbestand liegen — Web 11.0.0 ist nie ausgeliefert worden.

**Gemessen** am 31.08.2026 (`memory_get_peak_usage(true)`, PHP-CLI):

| Bestand | Kern am Stück | in Fenstern zu 250 |
|---|---|---|
| Demo, 187 Einträge | 0,18 MB Text, **4,0 MB** Spitze | 0,17 MB größtes Fenster, **4,0 MB** |
| Messstand, 10 797 Einträge | 10,47 MB Text, **39,5 MB** Spitze | 0,44 MB größtes Fenster, **10,0 MB** |

Am Stück wächst die Spitze mit dem Bestand — rund 3,3 kB je Eintrag, aus den
zwei Messpunkten fortgeschrieben; 64 MB wären bei etwa 18 000 Einträgen
erreicht. In Fenstern wächst sie kaum: Was bleibt, ist die Kennungsliste.

### 1.2 Aufbau

Ein ZIP, **gespeichert und nicht gepackt** (`compressionMethod: 0`) — die
Teile sind bereits gzip *und* verschlüsselt; ein zweiter Packlauf kostet Zeit
und bringt nichts. *Bis Web 23.0.2 stand dort `level: 0`: dasselbe Archiv bis auf die Zeitstempel,
aber zip.js versuchte dabei sein WebAssembly zu laden, und die CSP meldete
das bei jeder Sicherung zweimal.* Gelesen wird beides gleich:

| Eintrag | Inhalt |
|---|---|
| `manifest.edbak` | Teileliste mit SHA-256 je Teil, Backup-Kennung, Erzeugungszeit, Web-Version |
| `kopf.edbak` | Stammdaten, Diensttage, `eintraege_gesamt` — die Nutzlast (Abschnitt 2) **ohne** Einträge |
| `eintraege/0001.edbak`, `eintraege/0002.edbak`, … | je 250 Einträge (Einsätze **und** Ruhesegmente) **ohne** Punktlisten |
| `spuren/0001.edbak`, `spuren/0002.edbak`, … | je Teil eine Liste `{spur_ref, punkte}` — Punktlisten, Ziel 100 000 Punkte (seit Nutzlast 13; bis 12 `{spur_ref, blob}` mit SPUR1, Ziel 250 000) |

**Warum 250 Einträge je Fenster.** Die Zahl kommt von der strengsten
verbreiteten Servergrenze, nicht aus dem Gefühl: `client_max_body_size` steht
bei nginx in der Vorgabe auf 1 MB, und der Rückweg schickt genau diese Fenster
als POST zurück. **Gemessen** am 5000er-Bestand: bei 500 Einträgen ist das
größte Fenster 0,87 MB — unter der Grenze, aber ohne Reserve; bei 250 sind es
**0,44 MB** in 44 Anfragen.

**Die Reihenfolge der Einträge ist die Ordnung, auf die sich `spur_ref`
bezieht** (Abschnitt 2): erst alle Einsätze, dann alle Ruhesegmente, jeweils
nach Kennung. Ein Fenster ist ein Ausschnitt daraus, kein eigener Zähler —
deshalb bleibt `spur_ref` über alle Fenster hinweg eindeutig.

Das Manifest steht **physisch zuletzt** im Archiv: Es kennt erst dann alle
Prüfsummen. Gelesen wird ohnehin nach Namen, nicht nach Reihenfolge.

Das Manifest im Klartext:

```jsonc
{
  "format": "nadoku-backup-manifest",
  "fassung": 4,
  "kennung": "9f3c…",              // 16 Byte Zufall, hex — bindet die Teile
  "erzeugt_am": "2026-08-31T12:00:00.000Z",
  "web_version": "11.1.0",
  "nutzlast": 13,                  // Fassung der Nutzlast, s. Abschnitt 2
  "teile": [
    { "name": "kopf.edbak",          "art": "kopf",      "sha256": "…" },
    { "name": "eintraege/0001.edbak","art": "eintraege", "sha256": "…" },
    { "name": "spuren/0001.edbak",   "art": "spuren",    "sha256": "…" }
  ],
  "eintragsteile": 1,
  "eintraege": 188,                // Einsätze und Ruhesegmente zusammen
  "spurteile": 1,
  "spuren": 182,                   // wie viele Spuren die Datei trägt
  "punkte": 55861,                 // und wie viele Punkte darin stecken
  "pat_key_check": "3f2a…",        // wie bisher, s. Abschnitt 2
  "unlesbar": 0,                   // s. unten
  "ort_unlesbar": 0                // seit Nutzlast 13, s. unten
}
```

**Die Reihenfolge in `teile` ist die Reihenfolge der Nummerierung** in den
Zusatzdaten (Abschnitt 1.4): Teil 1 ist `kopf.edbak`, dann die Eintragsteile,
dann die Spurteile. Der erste Eintrag **muss** `art: "kopf"` sein; eine Datei,
die damit nicht anfängt, wird abgewiesen.

**`unlesbar`** zählt die Einsätze, deren geschützte Angaben beim *Sichern*
nicht zu entschlüsseln waren und deshalb als Chiffretext in der Datei liegen.
Nur die kommen beim Einspielen unlesbar an; alle anderen tragen Klartext und
werden für das Zielkonto neu verschlüsselt. Der Einspielweg warnt anhand
dieser Zahl — er kann sie nicht selbst ermitteln, ohne alle Eintragsteile zu
öffnen, und die Warnung steht vor dem ersten Schreiben. **Fehlt das Feld**
(Datei aus einem Stand vor Web 11.1.0), wird gewarnt: „nicht erhoben" ist
etwas anderes als „keine".

**`ort_unlesbar`** (seit Nutzlast 13) zählt die Einsätze, deren
**Einsatzhülle** (Orte der Phasen, Reanimation) sich beim Sichern nicht
öffnen ließ. Sie liegt dann als Chiffretext in `ort_huelle`, mit dem
Kennzeichen `ort_unlesbar: true` — wie ein unlesbares `pat_blob`, und aus
demselben Grund: Mit dem Schlüsselpaar des Kontos, aus dem die Sicherung
stammt, geht sie später noch auf; verworfen wäre sie verloren.

Ein Eintragsteil im Klartext:

```jsonc
{
  "missions": [ /* … wie in Abschnitt 2, ohne "track" */ ],
  "rest_segments": [ /* … */ ]
}
```

Ein Spurteil im Klartext, seit Nutzlast 13:

```jsonc
{
  "spuren": [
    { "spur_ref": 1, "punkte": [ [0, 47.72, 10.31, 712.5, 1721383200], … ],
      "stufe": 2, "n_original": 443, "n": 443 }
  ]
}
```

**Punktlisten statt SPUR1 (E-S11-56).** Seit S11 liegt eine Spur auf dem
Server verschlossen in Stücken, die nur der Browser öffnet; der Server kann
daraus kein SPUR1 mehr bauen. Der Browser holt je Spur die Stücke
(`api/backup_spuren.php`, Form `punkte`; bis Web 22.7.0 dazu den Altbestand
als Punkte), öffnet sie
und schreibt die Spur als Liste `[seq, lat, lon, ele, ts]` — dieselbe Form wie
`track` bis Nutzlast 7. **Die Sperrzeiten gehen dabei nicht ein:** Die
Sperrvermerke reisen am Einsatz (`schnitte`) und am Segment (`loeschungen`)
mit und sperren nach dem Einspielen dieselben Punkte wieder. **Gemessen am
16.10.2026** am Referenzbestand (221 Spuren, 67 292 Punkte): 280 KB als
Nutzlast 12 mit SPUR1, **880 KB** als Nutzlast 13 — Faktor 3,1. An einer
Zufallsspur von 250 000 Punkten: 11,8 MB JSON, 3,07 MB nach gzip, 12,3 Byte je
Punkt gegen 3,56 als SPUR1.

Bis Nutzlast 12 trug der Spurteil `{"spur_ref", "blob": "<SPUR1, Base64>",
"stufe", "n_original", "n"}`; der Einspielweg las bis Web 22.7.0 beide
Formen, seit Web 23 nur noch die Punktliste.

**Geschnitten wird an Spurgrenzen.** Eine Spur liegt ganz in einem Teil; eine
über die Grenze gestückelte wäre nur mit beiden Teilen brauchbar, und dann
hätte die Teilung nichts gebracht. Die Einteilung steht **vor** dem ersten
Abruf fest (100 000 Punkte je Teil seit Nutzlast 13, bis dahin 250 000 —
beides rund 1,2 MB je Teil), weil die Zusatzdaten `<nr>/<gesamt>` tragen —
die Gesamtzahl muss bekannt sein, bevor das erste Teil versiegelt wird.

### 1.3 Jedes Teil ist ein Container

| Bytes | Inhalt |
|---|---|
| 0–7 | Magie: ASCII `EDBAK2` + `0x00` + Fassung `0x04` |
| 8 | Flag: `1` = Inhalt gzip-komprimiert, `0` = roh |
| 9–12 | Rundenzahl der Schlüsselableitung (4 Bytes, big endian) |
| 13–28 | Salt (16 Bytes) — **in allen Teilen derselbe** |
| 29–40 | AES-GCM-Initialisierungsvektor (12 Bytes, je Teil neu) |
| ab 41 | Chiffretext, die letzten 16 Bytes sind das GCM-Auth-Tag |

Der Aufbau ist der der Fassung 3 — **bis auf die Fassungsnummer und die
Zusatzdaten.**

**Warum das Fassungsbyte trotzdem 0x04 ist.** Die Zusage aus Abschnitt 1a
lautet „AAD = die ersten 13 Bytes", und für ein Teil stimmt sie nicht mehr.
Wer ein Teil einzeln öffnet — von Hand, mit dem Rezept unten —, bekäme mit
`0x03` die Meldung für ein falsches Passwort und suchte den Fehler an der
falschen Stelle. Mit `0x04` kann jeder Leser sagen, was es wirklich ist.

### 1.4 Die Zusatzdaten binden den Platz des Teils

```
AAD = die ersten 13 Bytes  ‖  eine der beiden Zeichenketten (UTF-8):

  Manifest       EDBAK4|manifest
  jedes andere   EDBAK4|<kennung>|<name>|<nr>/<gesamt>
```

`<kennung>` ist die Backup-Kennung aus dem Manifest, `<name>` der
Archivname des Teils, `<nr>` seine Stellung in der Teileliste (1-basiert) und
`<gesamt>` deren Länge. Der Kopf bleibt gebunden wie bisher; der Platz kommt
dazu.

**Was das leistet:** Ein fehlendes, doppeltes, vertauschtes oder aus einer
**anderen** Backup stammendes Teil fällt beim Entsiegeln auf — nicht erst
beim Datenvergleich, und nicht gar nicht. Ohne diese Bindung ließe sich
`spuren/0003.edbak` einem fremden Backup unterschieben; es entsiegelte
klaglos (dasselbe Passwort genügt) und brächte die Spuren eines fremden
Bestands mit. Das Muster ist von Cryptomator und age abgeschaut, wo der
Blockindex aus demselben Grund in die Zusatzdaten wandert.

**Zwei Absicherungen, und jede trägt für sich.** Die SHA-256 aus dem Manifest
fängt dieselben Fälle wie die Zusatzdaten — aber sie sagt Verschiedenes: „Teil
X ist nicht das, das hier stehen soll" gegen „ließ sich nicht öffnen". Für
wen ein Backup nicht aufgeht, ist das der Unterschied zwischen zehnmal
Passwort tippen und die richtige Datei suchen. `tools/proben/container/` weist
beide **einzeln** nach.

### 1.5 Eine PBKDF2 je Vorgang

Salt und Rundenzahl stehen in **allen** Teilköpfen gleich; der Schlüssel wird
einmal abgeleitet und weitergereicht. Bei zwölf Teilen wären es sonst zwölf
Ableitungen zu je 600 000 Runden (`KDF_ITER_ZIEL`) — auf einem gedrosselten Telefon eine knappe
Minute reines Warten, und zwar zweimal: beim Sichern und beim Einspielen.

Wer eine Fassung-4-Datei liest, nimmt Salt und Runden aus dem **Manifest** —
es ist das erste Teil, das er anfasst.

### 1.6 Von Hand öffnen (Python)

```python
import hashlib, gzip, json, struct, zipfile, base64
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
    salz = m[13:29]
    key = hashlib.pbkdf2_hmac('sha256', passwort.encode(), salz, runden, 32)

    manifest = teil_oeffnen(m, key, 'EDBAK4|manifest')
    gesamt = len(manifest['teile'])
    for nr, t in enumerate(manifest['teile'], start=1):
        roh = z.read(t['name'])
        assert hashlib.sha256(roh).hexdigest() == t['sha256'], t['name']
        aad = f"EDBAK4|{manifest['kennung']}|{t['name']}|{nr}/{gesamt}"
        inhalt = teil_oeffnen(roh, key, aad)
        if t['art'] == 'kopf':
            kopf = inhalt                    # Stammdaten, Diensttage
        elif t['art'] == 'eintraege':
            eintraege = inhalt               # {missions, rest_segments}
        else:
            for e in inhalt['spuren']:
                punkte = e['punkte']         # [[seq, lat, lon, ele, ts], …]
```

Eine Spur gehört über `spur_ref` zu ihrem Eintrag. Bis Nutzlast 12 stand
statt `punkte` ein SPUR1-Blob (`e['blob']`); den liest seit Web 23 nichts
mehr (Abschnitt „SPUR1 von Hand lesen" bleibt als Werdegang).

---

## 1a. Container, Fassung 3 (Web 5.0.0 bis 10.3.0) — gelesen bis Web 22.7.0

> Seit Web 23 lehnt der Browser eine solche Datei ab (S11-12, E-S11-85). Die
> Beschreibung bleibt, weil Fassung 4 je Teil denselben Aufbau benutzt.

| Bytes   | Inhalt                                                          |
|---------|-----------------------------------------------------------------|
| 0–7     | Magie: ASCII `EDBAK2` + `0x00` + Formatversion `0x03`           |
| 8       | Flag: `1` = Inhalt gzip-komprimiert, `0` = roh                  |
| 9–12    | **Rundenzahl der Schlüsselableitung** (4 Bytes, big endian)     |
| 13–28   | Salt für die Schlüsselableitung (16 Bytes, zufällig)            |
| 29–40   | AES-GCM-Initialisierungsvektor (12 Bytes, zufällig)             |
| ab 41   | Chiffretext, die letzten 16 Bytes sind das GCM-Auth-Tag         |

- **Schlüssel:** `PBKDF2-SHA256(Backup-Passwort, Salt, Runden aus dem Kopf, 32 Bytes)`
- **Verfahren:** AES-256-GCM; die ersten **13 Bytes** (Magie + Flag + Runden)
  sind als *additional authenticated data* gebunden. Jede Änderung am Kopf oder
  am Inhalt lässt die Entschlüsselung scheitern — kein stilles Korrumpieren.
  Insbesondere lässt sich die Rundenzahl nicht fälschen.
- **Klartext:** JSON (UTF-8), bei gesetztem Flag gzip-komprimiert.

**Warum die Rundenzahl in den Kopf gehört.** Sie stand bis Web 4.7.0 nur als
Konstante im Code. Wer sie anhebt, macht damit jede bereits erzeugte
Backup-Datei unlesbar — und zwar ohne Fehlermeldung, die den Grund nennt: Es
sieht aus wie ein falsches Passwort. Backups werden aber gerade für den
Fall aufbewahrt, dass etwas schiefgeht; eine Datei, die genau dann nicht mehr
aufgeht, ist keine.

## 1b. Container, Fassung 2 (bis Web 4.7.0) — gelesen bis Web 22.7.0

| Bytes   | Inhalt                                                          |
|---------|-----------------------------------------------------------------|
| 0–7     | Magie: ASCII `EDBAK2` + `0x00` + Formatversion `0x02`           |
| 8       | Flag: `1` = Inhalt gzip-komprimiert, `0` = roh                  |
| 9–24    | Salt für die Schlüsselableitung (16 Bytes, zufällig)            |
| 25–36   | AES-GCM-Initialisierungsvektor (12 Bytes, zufällig)             |
| ab 37   | Chiffretext, die letzten 16 Bytes sind das GCM-Auth-Tag         |

Rundenzahl: **immer 310 000**, nirgends vermerkt. AAD: die ersten 9 Bytes.
Die Fassungsnummer ersetzt die fehlende Angabe — deshalb bleiben diese Dateien
lesbar. Geschrieben werden sie nicht mehr.

Eine Datei mit einer Fassungsnummer, die diese Installation nicht kennt, wird
nicht als „Passwort falsch" gemeldet, sondern als „stammt aus einer neueren
Fassung" — sonst sucht die lesende Person den Fehler an der falschen Stelle.
Ein einzeln vorgelegtes **Teil** (Fassung 4) bekommt eine eigene Meldung: Es
ist kein Bestand, sondern ein Stück, und die Meldung sagt, wonach zu suchen
ist.

Entschlüsselung von Hand (Beispiel, Python; behandelt beide Fassungen):

```python
import hashlib, gzip, json, struct
from cryptography.hazmat.primitives.ciphers.aead import AESGCM

b = open('backup.edbak', 'rb').read()
assert b[0:6] == b'EDBAK2'
version = (b[6] << 8) | b[7]
if version == 3:
    kopf, runden = 13, struct.unpack('>I', b[9:13])[0]
elif version == 2:
    kopf, runden = 9, 310_000
else:
    raise SystemExit(f'Unbekannte Containerversion {version}')

key = hashlib.pbkdf2_hmac('sha256', passwort.encode(),
                          b[kopf:kopf+16], runden, 32)
roh = AESGCM(key).decrypt(b[kopf+16:kopf+28], b[kopf+28:], b[0:kopf])
daten = json.loads(gzip.decompress(roh) if b[8] == 1 else roh)
```

## 1c. Unlesbare Angaben (seit Web 4.1.0)

Der Export entschlüsselt die geschützten Angaben, bevor er die Datei
versiegelt — das ist der Grund, warum sich ein Backup in **jedes** Konto
einspielen lässt. Wenn ein Einsatz sich mit dem aktuellen Inhaltsschlüssel
*nicht* entschlüsseln lässt, gilt seit Web 4.1.0:

* Der **Chiffretext bleibt in der Datei** (Feld `pat_blob` neben dem
  Kennzeichen `pat_unreadable`).
* Der Export **nennt die Zahl** der betroffenen Einsätze in der Meldung.

Vorher wurde der Chiffretext auch im Fehlerfall entfernt und der Vorgang als
„Fertig" gemeldet. Das war die gefährlichste Stelle des ganzen Formats: In der
Datenbank lagen die Daten noch und wären mit dem richtigen Schlüssel lesbar
gewesen — in der Datei waren sie weg. Und wer den Verdacht hat, dass mit
seinen Daten etwas nicht stimmt, erstellt als Erstes ein Backup. Genau
diese Handlung vollendete den Verlust.

**Was mit dem mitgeführten Chiffretext beim Einspielen geschieht:** Er wird
unverändert übernommen — umschlüsseln ist unmöglich, der Klartext wurde nie
gesehen. Zurück in dasselbe Konto gespielt, sind die Angaben damit wieder
lesbar.

Ob es dasselbe Konto ist, entscheidet seit Web 4.1.2 das Feld `pat_key_check`
im Kopf der Datei (siehe Abschnitt 2): Es enthält die Prüfsumme des
Inhaltsschlüssels, mit dem das Backup erstellt wurde. Stimmt sie mit der des
Zielkontos überein, sind die Angaben dort lesbar. Stimmt sie nicht oder fehlt
sie (Dateien vor Web 4.1.2), fragt das Einspielen ausdrücklich nach und
übernimmt die Angaben nur nach Bestätigung — sie sind dann vorhanden, aber
nicht lesbar.

Die Prüfsumme verrät nichts über den Schlüssel: Er ist 256 Bit Zufall und aus
einem Hashwert nicht zurückrechenbar.

## 2. Inneres JSON

> **Seit Web 23 (S11-12) liest der Einspielweg nur Nutzlast 13.** Die
> Absätze „*Rückwärts:*" der älteren Nutzlasten unten beschreiben, was bis
> Web 22.7.0 galt; eine Datei mit Nutzlast 6 bis 12 weist der Browser heute
> mit Grund ab, der Server ebenso (`409 version_alt`). Einzig der Demo-Reset
> spielt seine Fixture aus dem Repositorium als Nutzlast 7 ein (E-S11-20).

**Nutzlastversion 13 (seit Web 22.5.0, S11-06).** Wie 12, mit drei
Unterschieden — alle aus demselben Grund: Seit S11 liegen Orte der Phasen,
Reanimation und Spur auf dem Server nur noch verschlossen, und der Browser
öffnet sie beim Sichern.

1. **Orte und Reanimation stehen wieder offen im Kern.** Der Browser öffnet
   die Einsatzhülle und füllt `phases[].lat/lon` und `resus` daraus — der Kern
   ist mit dem Sicherungspasswort verschlossen, und die Datei soll sich auch
   in ein Konto mit anderem Schlüsselpaar einspielen lassen. Geht eine Hülle
   nicht auf, steht sie als `ort_huelle` (Base64) mit `ort_unlesbar: true` in
   der Datei. Transportziel und Ortshöhe stehen seit Web 22.1.0 im `pat`-Block
   (`transport_dest` als `{addr, lat, lon}`, `ortshoehe`). Die Schlüssel
   `transport_dest`, `dest_lat`, `dest_lon` und `site_ele_m` am Einsatz
   trugen bis Web 22.7.0 den Altbestand (sonst `null`); seit Web 23 fehlen
   sie, weil es die Spalten nicht mehr gibt. Eine 13er-Datei aus Web 22 mit
   `null` darin wird angenommen, ein Wert darin ist Klartext und `400`.
2. **Die Spuren stehen als Punktlisten im Spurteil**, nicht als SPUR1
   (Abschnitt 1.2, E-S11-56).
3. **Jedes Ruhesegment trägt seine Löschvermerke** (`loeschungen`, leer
   erlaubt): Zeiträume, die aus seiner Spur gelöscht wurden und gegen eine
   erneute Lieferung gesperrt sind (Backlog Nr. 161, F-S11-52). Bis Web 22.4.0
   fehlten sie in jeder Sicherung.

*Bis Web 22.4.0 fehlten Orte, Reanimation und Spur jedes Einsatzes, der seit
S11-04 verschlossen eingegangen war, in jeder Sicherung* (F-S11-63): Der Kern
las Phasen und Reanimation aus den Tabellen, in denen sie nicht mehr stehen,
und die Spurteile nur SPUR1.

*Rückwärts:* Bis Web 22.7.0 blieben Nutzlast 6 bis 12 lesbar, und der
Einspielweg verschloss jede Fassung gleich, bevor er sendete. Seit Web 23 ist
13 die einzige (S11-12, E-S11-85). `NUTZLAST_HOECHSTENS` steht auf 13; ein
Stand vor Web 22.5.0 weist eine 13er-Datei ab — er kennt die Punktlisten im
Spurteil nicht und liefe still ohne Spuren.

**Nutzlastversion 12 (seit Web 21.0.0, P5c/AP8).** Wie 11, mit zwei
Unterschieden. **Die Auswahl zentraler Standorte fehlt unter `stammdaten`.**
Das Feld war seit Web 18.0.0 immer leer. Mit der Migration
`2026_09_25_zentrale_stammdaten` gibt es die Tabelle dazu nicht mehr (R39,
Backlog Nr. 168), und jeder Stammdatensatz gehört einem Konto. **Und ein
Diensttag mit einem Rettungsmittel nur für diesen Tag trägt in `crew` die
Rollen seiner Betriebsart** (Nr. 169). Bis Nutzlast 11 hatte er dort keine.

*Rückwärts:* Nutzlast 6 bis 11 bleiben lesbar. Die Standortauswahl darin wird
**still überlesen** — eine Toleranz, die mit NaDoku 1.0 fällt (Backlog
Nr. 46). Ein Diensttag aus einer älteren Datei kommt so zurück, wie er dort
steht: ohne Rollensatz. Die Wiederherstellung legt an, was in der Datei steht
(E8), und leitet nichts neu ab. Einmal die Zuordnung speichern trägt den Satz
nach.

*Warum die Zahl trotzdem steigt:* Eine ältere Installation läse eine 12er-Datei
ohne Schaden. Ihr fehlte ein Feld, das sie überliest, und die Rollen blendete
sie aus. Die Nummer sagt aber, was in der Datei stehen **kann**. Und hinter
Web 21.0.0 führt ohnehin kein Weg zurück, denn Code davor läuft auf diesem
Schema nicht. `NUTZLAST_HOECHSTENS` stand bis Web 22.4.0 auf 12. Die geschriebene Zahl steht
seit Web 21.0.0 an **einer** Stelle, `EDBAK_NUTZLAST` in `backup_lib.php`.
Bis dahin stand sie viermal, und drei davon — das Manifest der
Admin-Sicherung und die zwei Wege, die Eintragsteile einspielen — sagten 10.

**Nutzlastversion 11 (Web 19.0.0 bis 20.47.0).** Wie 10, mit einer Verschiebung: Die
**Notizen des Einsatzes** stehen nicht mehr als Klartextspalte `notes` im
`missions`-Datensatz, sondern als Schlüssel `notes` im verschlüsselten
`pat`-Block daneben. Die Spalte `notes` bleibt im Format bestehen und ist in
einer 11er-Datei **immer `null`** — sie trägt den Altbestand einer Installation,
die die Anhebung noch nicht durchlaufen hat.

*Warum die Zahl steigen musste:* Eine Installation vor Web 19 sucht die Notiz
in der Spalte. Sie fände dort `null`, spielte die Datei ein und meldete Erfolg —
mit lauter leeren Notizen. Genau dieser stille Schaden ist der Grund für die
Nutzlastnummer; eine ältere Installation **weist eine 11er-Datei jetzt ab**.
Umgekehrt bleibt der Weg offen: Web 19 liest eine 10er-Datei weiterhin
vollständig ein, schreibt den Klartext in die Spalte, und der Anhebelauf holt
ihn beim nächsten Entsperren in den Blob.

*Die Tagesnotizen (`days.notes`) sind davon nicht betroffen* — sie sind
Betriebsnotizen und bleiben Klartext.

**Nutzlastversion 10 (Web 16.0.0 bis 18.1.1).** Wie 9 — keine Punktlisten, Spuren
als Verweise —, dazu **vier Felder mehr**, alle zum Rettungsmittel:

| Was | Wo |
|---|---|
| `typ` | je Rettungsmittel: `standard` \| `bergwacht` \| `veranstaltung` \| `sonstiges` (E-S9-09). Der Wertevorrat steht in `VEHICLE_TYPEN` (`server/db.php`) |
| `kurz` | je Rettungsmittel: der Kurzname, bis 16 Zeichen; `null` = keiner gesetzt |
| `vehicle_typ` | je Diensttag: der eingefrorene Typ (E8); `null` = kein Rettungsmittel |
| `vehicle_kurz` | je Diensttag: der eingefrorene Kurzname; `null` = keiner |

**Alle vier sind optional.** Eine 9er-Datei ist gültig; ein fehlender `typ`
wird beim Einspielen zu `standard` — was die richtige Aussage ist, denn jedes
Rettungsmittel aus der Zeit davor **war** ein Standard-Rettungsmittel. Ein
fehlender Kurzname bleibt `null`. Ein **unbekannter** `typ` dagegen wird
abgelehnt und gezählt, nicht stillschweigend zu `standard` gemacht: Das machte
aus einem Bergwacht-Rettungsmittel einer neueren Fassung ein
Standard-Rettungsmittel, ohne dass es jemand merkt.

**`base_ref` darf jetzt `null` sein.** Bis Nutzlast 9 wurde ein
Rettungsmittel ohne auflösbaren Standort übersprungen — `vehicles.base_id`
trug NOT NULL. Seit E-S9-09 ist der Standort nur beim Typ `standard` Pflicht;
die drei anderen dürfen ohne bestehen. Ein **Standard**-Rettungsmittel ohne
auflösbaren Standort wird weiterhin übersprungen und gezählt.

**Warum die Nummer dann überhaupt steigt:** derselbe Grund wie bei der 9 —
sie sagt einem Leser, was in der Datei stehen **kann**, und sie lässt die
Schranke nach oben arbeiten. Hier besonders deutlich: Ohne sie legte eine
Installation vor Web 16.0.0 ein Bergwacht-Rettungsmittel als
**Standard**-Rettungsmittel an, mit Standortpflicht und Rollenvorlagen — und
man sähe dem Datensatz den Verlust nicht an.

**Der Vergleich, der über den Spurweg entscheidet, bleibt bei `>= 8`.** Eine
Anhebung auf 9 oder 10 würfe jede vorhandene 8er- und 9er-Datei in den
Punktlisten-Zweig: Die Einsätze kämen an, die Spuren nicht — ohne Meldung.

**Nutzlastversion 9 (Web 14.2.0 bis 15.9.0).** Wie 8 — keine Punktlisten, Spuren als
Verweise —, dazu **drei Dinge mehr**:

| Was | Wo |
|---|---|
| `geraet_art`, `geraet_modell` | je Einsatz **und** je Ruhesegment: die Momentaufnahme des aufzeichnenden Geräts (R64) |
| `schnitte` | je Einsatz: die **Sperrvermerke des Schnitts**, über Verweise auf die Quelle (Backlog Nr. 63) |
| `schnitte_verwaist` | im Kopf, **nur wenn > 0**: Vermerke, deren Quelle sich beim Erzeugen nicht auflösen ließ |

**Alle drei sind optional.** Eine Datei ohne sie ist gültig; was fehlt, wird
beim Einspielen zu NULL bzw. zu „keine Vermerke". Deshalb ändert sich am
Rückweg der Spuren nichts.

**Warum die Nummer dann überhaupt steigt:** Sie sagt einem Leser, was in der
Datei stehen **kann** — und sie ist der einzige Weg, die Schranke nach oben
arbeiten zu lassen. Eine Installation vor Web 14.2.0 soll eine 9er-Datei
**abweisen** statt sie halb einzulesen; genau dafür ist `NUTZLAST_HOECHSTENS`
gebaut.

**Nutzlastversion 8 (Web 11.0.0 bis 14.1.0).** Sie trägt **keine Punktlisten
mehr**: Jedes spurtragende Objekt hat statt `track` eine `spur_ref` und die
Angaben `stufe`, `n_original` und `n`; die Punkte stehen als SPUR1-Blobs in
den Spurteilen des Containers (Abschnitt 1.2).

> **Die Fassung entscheidet, welchen Weg der Rückweg nimmt** — nicht die
> Anwesenheit eines `track`-Feldes. Eine Spur ohne Punkte sähe genauso aus wie
> ein Verweis, und dann liefe eine Fassung-8-Datei still in den alten Zweig
> und verlöre alle Spuren. Der Vergleich steht auf **`>= 8`** und deckt damit
> 9 mit ab; eine Anhebung auf `>= 9` würfe jede vorhandene 8er-Datei in den
> Punktlisten-Zweig. `api/backup_restore.php` prüft nach unten **und nach
> oben**: unter 6 abgelehnt (s. u.), über **9** ebenfalls, mit der Meldung
> „stammt aus einer neueren Fassung".

**Nutzlastversion 7 (Web 8.0.0 bis 10.3.0).** Der Container blieb Version 3,
die Signatur `EDBAK2` unverändert — geändert hatte sich allein der **Inhalt**:
Die Datei führt seither den **Papierkorb**. Gelöschte Einsätze, Ruhesegmente und Diensttage stehen
darin und kommen beim Einspielen als Papierkorbeinträge zurück. Bis Version 6
fehlten sie ganz; eine Wiederherstellung leerte den Papierkorb endgültig.

**Version 6 (seit Web 6.0.0)** war der Umbau auf Diensttage: Der Flugtag ist
zum Diensttag mit eigener Kennung geworden, die Besatzung ist normalisiert,
und der Standort ist der Anker der Stammdaten. Version-6-Dateien wurden bis
Web 22.7.0 **weiterhin gelesen** und vollständig eingespielt — ihnen fehlt nichts, was
sich erraten müsste, sie beschreiben schlicht einen Bestand ohne gelöschte
Einträge.

> **Der Sprung auf 7 kennzeichnet, er sperrt nicht.** Die Annahmeschranke in
> `api/backup_restore.php` steht unverändert bei „ab Version 6". Ein bereits
> **ausgelieferter** Stand (Web 7.3.1 und älter) hat dieselbe Schranke,
> wertet `deleted_at` aber nicht aus — er nimmt eine Version-7-Datei an und
> bringt deren Papierkorb als **aktiven Bestand** zurück. Das lässt sich
> nachträglich nicht verhindern: Eine Sperre hätte in jenen Ständen stehen
> müssen. Wer eine Version-7-Backup in eine ältere Installation einspielt,
> muss damit rechnen und den Papierkorb dort anschließend von Hand leeren.

**Nutzlasten der Version 5 und älter werden nicht mehr eingelesen.** Das ist
eine bewusste Entscheidung und kein Versäumnis: Einer alten Datei fehlen die
Kennung des Diensttags (der Kalendertag *war* sie), die Art des
Rettungsmittels, der Rollensatz, die Standortzuordnung der Stammdaten und die
Uhr-Kennungen. Jede dieser Lücken ließe sich nur mit einer Annahme füllen — und
eine Wiederherstellung ist der falsche Ort für Annahmen, weil wer sie startet
meist keinen zweiten Versuch hat.

Die Ablehnung ist deshalb **ausdrücklich und benannt** (`error: version_alt`,
HTTP 409) und nicht ein Fehler beim Einlesen. Sie kommt vom Server und nicht
schon im Browser: Der Container ist unverändert, die Datei ließ sich also
entsiegeln. Wer eine alte Datei hat, spielt sie in einer Installation vor Web
6.0.0 ein und sichert dort neu.

Im Kopf der Datei steht neben `format`, `version`, `created_at` und `user`
seit Web 4.1.2 auch:

```jsonc
  // Prüfsumme des Inhaltsschlüssels, mit dem dieses Backup erstellt wurde.
  // Dient beim Einspielen der Frage, ob mitgeführter Chiffretext im Zielkonto
  // lesbar wäre. `null` bei Konten aus der Zeit vor Web 4.0.0.
  "pat_key_check": "3f2a…"   // 32 Hexzeichen oder null
```

```jsonc
{
  "format": "nadoku-backup",       // Kennung, immer dieser Wert
  "version": 13,                        // seit Web 22.5.0; einspielbar seit Web 23 nur 13
  "app": "nadoku-notarzt",         // Kennung der Anwendung
  "created_at": "2026-07-20T18:00:00+00:00",   // Export-Zeitpunkt (UTC)
  "user": { "email": "...", "name": "..." },   // Herkunftskonto, wird beim
                                               // Einspielen angezeigt

  "stammdaten": {
    // Standorte tragen seit Version 6 optionale Koordinaten (Quelle des
    // Abfahrtorts "Standort"). Der NAME bleibt der portable Schlüssel, an dem
    // alle übrigen Stammdaten hängen.
    "bases":        [ { "name": "Hochkreuth", "lat": 47.72, "lon": 10.31,
                        "is_default": 1 } ],

    // Rettungsmittel (bis Version 5: "aircraft" mit der Spalte "registration"
    // und fünf Rollen-Flags). Art, Rollensatz und Fähigkeiten gehören dazu;
    // der Standort steht als NAME, weil Kennungen nur in der Datenbank gelten,
    // aus der das Backup stammt. `kind` ist "air" oder "ground"; zwei
    // Beispiele, damit beide Arten zu sehen sind.
    //
    // ROLLENKENNUNGEN sind die des Katalogs (CREW_ROLES in server/db.php):
    // p1, p2, hems, fr (luftgebunden), driver, trainee (bodengebunden) und
    // other (beide). Ihre Beschriftungen stehen in docs/Export-Format.md 3.8.
    // Die Liste kommt SORTIERT aus der Datenbank — `ORDER BY role_code`, also
    // alphabetisch, nicht in der Reihenfolge des Katalogs. Sie bedeutet
    // nichts; wer sie ausliest, sortiert selbst.
    // `typ` und `kurz` seit Nutzlast 10 (E-S9-09). `kind` ist die
    // BETRIEBSART, `typ` die ART DES DIENSTES — zwei Achsen, unabhängig
    // voneinander. `kurz` ist der Kurzname (bis 16 Zeichen) und NULL, wenn
    // keiner gesetzt ist; ein Leerstring wäre eine Angabe, wo keine ist.
    // `base_ref` darf bei jedem Typ AUSSER `standard` null sein: Diese
    // Rettungsmittel brauchen keinen Standort. Der dritte Eintrag unten zeigt
    // den Fall — ohne Standort, ohne Rollen-Vorlagen, ohne Fähigkeiten.
    "vehicles":     [ { "name": "Alpenfalke 1", "kurz": null,
                        "typ": "standard", "kind": "air",
                        "base_ref": "Hochkreuth",
                        "roles": ["fr", "hems", "other", "p1", "p2"],
                        "capabilities": ["winch", "bergwacht"],
                        "is_default": 1 },
                      { "name": "NEF Hochkreuth 1", "kurz": null,
                        "typ": "standard", "kind": "ground",
                        "base_ref": "Hochkreuth",
                        "roles": ["driver", "other", "trainee"],
                        "capabilities": [],
                        "is_default": 0 },
                      { "name": "Sanitätsdienst Seefest",
                        "kurz": "SanD Fest",
                        "typ": "veranstaltung", "kind": "ground",
                        "base_ref": null,
                        "roles": [],
                        "capabilities": [],
                        "is_default": 0 } ],

    // Bis Nutzlast 11 stand hier die Auswahl ZENTRALER Standorte als
    // Namensliste (E16), seit Web 18.0.0 immer leer. Seit Nutzlast 12 fehlt
    // sie; in älteren Dateien wird sie still überlesen (R39, Backlog Nr. 168).

    // Alle übrigen Stammdaten tragen ihren Standort (base_ref). Ohne ihn ließe
    // sich nach dem Einspielen nicht entscheiden, zu welchem Standort eine
    // Zielklinik gehört.
    "crew_presets": [ { "role_code": "p1", "name": "…", "base_ref": "Hochkreuth" } ],
    "bw_units":     [ { "name": "Bergwacht Sonnenau", "base_ref": "Hochkreuth" } ],
    "resources":    [ { "name": "RTW Talwang 21/83", "base_ref": "Hochkreuth" } ],
    "transport_dests": [ { "name": "Bergklinik Sonnenau", "lat": 47.72, "lon": 10.31,
                           "base_ref": "Hochkreuth" } ]
  },

  // Diensttage (bis Version 5: Flugtage, mit dem Datum als Schlüssel).
  //
  // ANGEZEIGT UND GESICHERT WERDEN DIE SNAPSHOT-SPALTEN: vehicle_name und
  // base_name stehen im Diensttag selbst und sind beim Anlegen eingefroren.
  // Die Verweise auf die Stammdaten laufen zusätzlich als NAMEN mit
  // (vehicle_ref, base_ref), damit das Einspielen sie wieder verknüpfen kann;
  // sie können leer sein, wenn der Stammdatensatz inzwischen fehlt.
  "days": [ {
    "day": "2026-07-19",                  // Datum des DIENSTBEGINNS, nur
                                          // Sortierung und Anzeige
    "started_at": "2026-07-19 05:00:00",  // DATETIME, UTC
    "ended_at":   "2026-07-19 17:30:00",
    "kind": "air",                        // null = neutral, noch nicht zugeordnet
    "vehicle_name": "Alpenfalke 1",       // eingefroren
    // Typ und Kurzname gehören zur SELBEN Momentaufnahme (E8) und stehen seit
    // Nutzlast 10 hier. Beide null, wenn der Tag kein Rettungsmittel führt;
    // `vehicle_kurz` auch dann, wenn das Rettungsmittel keinen Kurznamen hat.
    // Sie werden beim Einspielen AUS DER DATEI genommen, nicht aus den
    // heutigen Stammdaten nachgeschlagen — das wäre der Durchgriff, den das
    // Einfrieren gerade ausschließt.
    "vehicle_typ": "standard",            // eingefroren, null = kein Rettungsmittel
    "vehicle_kurz": null,                 // eingefroren, null = kein Kurzname
    "base_name": "Hochkreuth",            // eingefroren
    "base_lat": 47.72, "base_lon": 10.31, // eingefroren
    "vehicle_ref": "Alpenfalke 1", "base_ref": "Hochkreuth",   // Stammdaten-Verweis
    "notes": "…",

    // PAPIERKORB (seit Version 7). null = aktiv; ein Zeitstempel = der Tag
    // liegt im Papierkorb. Der ZEITPUNKT wird beim Einspielen NICHT
    // übernommen — siehe „Der Papierkorb in der Datei" unten.
    "deleted_at": null,                   // DATETIME (UTC) oder null

    // Besatzung des Diensttags, je Rolle ein Eintrag. Die SCHLÜSSELMENGE ist
    // der eingefrorene Rollensatz — auch leere Rollen stehen darin, denn sie
    // sagen aus, welche Rollen dieser Dienst überhaupt anbot. Kennungen und
    // Sortierung wie bei "vehicles" oben.
    "crew": { "fr": "…", "hems": "…", "other": null, "p1": "…", "p2": null },

    // Eingefrorene Fähigkeiten des Rettungsmittels. Sie steuern, welche
    // Einsatzfelder der Diensttag zeigt; wird der Windenhaken Jahre später
    // entfernt, verlieren alte Einsätze ihre Windendokumentation nicht.
    "capabilities": ["winch"],

    // Uhr-Kennungen dieses Diensttags. MEHRERE sind zulässig — nach dem
    // Zusammenführen zweier Diensttage trägt der Zieltag die Kennungen beider.
    // Sie MÜSSEN in das Backup: Ohne sie legte ein später eintreffender
    // Upload derselben Uhr den Diensttag nach einer Wiederherstellung erneut
    // an. device_id ist die ÖFFENTLICHE Gerätekennung; null = Gerät gelöscht.
    "refs": [ { "day_ref": "d-41-0938175520", "device_id": "watch-001" } ],

    // Kennung INNERHALB DIESER DATEI. missions[].day_id und
    // rest_segments[].day_id verweisen darauf; beim Einspielen wird sie auf
    // die neu vergebene Kennung umgeschrieben. Siehe Abschnitt 4.
    "id": 17
  } ],

  "missions": [ {
    "client_ref": "m-42-1837704912",    // eindeutige Referenz (Dubletten-Schutz)
    "day_id": 17,                       // Verweis auf den Diensttag DIESER
                                        // Datei; beim Einspielen auf die neu
                                        // vergebene Kennung umgeschrieben
    "started_at": "2026-07-19 08:15:00",  // DATETIME, UTC
    "ended_at":   "2026-07-19 09:02:00",  // null = kein Abschluss
    "manual": 0, "final": 1,
    "origin": "watch", "edited": 0,        // seit Version 4 (Herkunft/Bearbeitungsstatus)
    "created_at": "2026-07-19 08:16:12",   // Anlegezeitpunkt der ZEILE (UTC)
    "distance_m": 38400, "ascent_m": 550,
    // `site_ele_m` stand hier bis Web 22.7.0 (Altbestand, sonst null); die
    // Höhe liegt seit Web 22.1.0 im pat-Block (`ortshoehe`), s. Abschnitt 3

    // PAPIERKORB (seit Version 7). deleted_with_day = 1 heisst: mit dem
    // ganzen Diensttag gelöscht, erscheint nicht einzeln im Papierkorb und
    // kehrt mit ihm gemeinsam zurück. Beide Felder standen schon vorher in
    // der Datei, waren aber immer null/0.
    "deleted_at": null, "deleted_with_day": 0,

    // Transport und Zielklinik (seit Version 6). transport_mode ist ein
    // ENUM('air','ground','ambulant'); bei "ambulant" entfallen Zielklinik,
    // Schockraum und NA-Begleitung.
    "transport_mode": "ground", "na_escort": 1, "false_alarm": 0,
    // Transportziel: seit Web 22.1.0 im pat-Block. `transport_dest`,
    // `dest_lat`, `dest_lon` standen hier bis Web 22.7.0 (Altbestand).
    "schockraum": 0, "secondary": 0,

    // Regel, aus der der Abfahrtort abgeleitet wird — nicht die Koordinate:
    // "base" | "prev_site" | "prev_dest" | "manual" | null. Ein MANUELLER
    // Abfahrtort liegt verschlüsselt im pat-Block (siehe pat.start unten).
    "start_src": "base",

    "winch": 0, "winch_cycles": null, "winch_cycles_pat": null,
    "winch_airload": 0, "bergwacht": 0, "bw_unit": null, "bw_info": null,
    // `notes` ist in Nutzlast 11 IMMER null — die Notiz steht unten im
    // `pat`-Block. Gefuellt ist die Spalte nur in aelteren Dateien.
    "other_ema": null, "notes": null,

    // Abweichende Besatzung (seit Version 6 als Objekt role_code => name; bis
    // Version 5 waren es fünf feste Spalten). crew_override = 0 -> das Objekt
    // ist leer und der Einsatz erbt die Besatzung seines Diensttags. Die
    // Rollenkennungen stammen aus dem festen Katalog im Code:
    // p1, p2, hems, fr, other (luftgebunden) und driver, trainee, other
    // (boden). Anders als bei "days" stehen hier NUR belegte Rollen — es sind
    // Abweichungen, keine Leerzeilen.
    "crew_override": 0,
    "crew": { },

    // Geschützte Angaben — im Container KLARTEXT (der Container selbst ist
    // ja verschlüsselt). Beim Import werden sie mit dem Inhaltsschlüssel des
    // Zielkontos verschlüsselt und als `pat_blob` gespeichert.
    "pat": { "dx": "Polytrauma", "age": 41, "mission_no": "2026-0042",
             "loc": { "addr": "Ringstr. 18, 87411 Hochkreuth",
                      "lat": 47.72, "lon": 10.31 },
             "site_desc": "Zufahrt über Forstweg, letzte 300 m zu Fuß",
             "notes": "Landeplatz durch die Feuerwehr freigeräumt.\nRTW …",
             "start": { "addr": "Wache Hochkreuth", "lat": 47.72, "lon": 10.31 },
             "transport_dest": { "addr": "Klinikum …", "lat": 47.72, "lon": 10.31 },
             "ortshoehe": 712 },
                                            // site_desc seit Version 5,
                                            // start seit Version 6 (manueller
                                            // Abfahrtort, nur bei
                                            // start_src = "manual"),
                                            // notes seit Nutzlast 11 — die
                                            // Notiz des Einsatzes, mit ihren
                                            // Zeilenumbrüchen; transport_dest
                                            // und ortshoehe seit Web 22.1.0
    // Ließ sich ein Einsatz beim Export NICHT entschlüsseln, steht statt
    // `pat` das Kennzeichen `pat_unreadable` und — seit Web 4.1.0 — der
    // unveränderte Chiffretext `pat_blob` in der Datei:
    // "pat_unreadable": true,
    // "pat_blob": "edk2:Base64 …"   -> unverändert übernommener Chiffretext
    //
    // Seit Web 25.0.0 ist der Chiffretext gebunden (`edk2:`, Zweck `pat`,
    // Bezug die client_ref). Bis Web 26 gab es daneben `edk1:` (seit Web
    // 5.1.0, M2-10) und Text ohne Kennung; seit Web 27.0.0 (KA-07) nimmt der
    // Einspielweg nur noch `edk2:` an.

    "phases": [ { "phase": 2, "occurred_at": "2026-07-19 08:15:00",
                  "lat": 47.72, "lon": 10.31 } ],
    "resus": [ { "started_at": "2026-07-19 08:40:00",
                 "events": [ { "type": "adrenalin",
                               "occurred_at": "2026-07-19 08:43:00" } ] } ],
    "resources": [ "RTW 1", "First Responder" ],   // Namen aus den Stammdaten

    // SEIT NUTZLAST 13 stehen `lat`/`lon` der Phasen und `resus` wieder offen
    // hier — der Browser hat sie aus der Einsatzhülle geholt. Ging die Hülle
    // nicht auf, steht sie statt dessen unverändert da:
    // "ort_huelle": "<Gerätehülle, Base64>", "ort_unlesbar": true

    // AB NUTZLAST 8: ein Verweis statt der Punkte. Die Spur selbst steht im
    // Spurteil — seit Nutzlast 13 als Punktliste, bis 12 als SPUR1-Blob
    // (Abschnitt 1.2). `spur_ref` ist eine laufende
    // Nummer DIESES Exportvorgangs und sonst nichts — die Datenbankkennung
    // gälte nur in der Datenbank, aus der das Backup stammt (E9, E15).
    //
    // WER KEINE SPUR HAT, BEKOMMT KEINE `spur_ref`. Ein leeres Feld sähe aus
    // wie „hat keine Spur"; die Fassung sagt, dass die Punkte woanders stehen.
    "spur_ref": 1, "stufe": 2, "n_original": 443, "n": 443

    // BIS NUTZLAST 7 stand hier stattdessen die Punktliste:
    // "track": [ [0, 47.72, 10.31, 712.5, 1721383200] ]
    //             seq  lat    lon    ele    ts(Unix-Sekunden UTC); ele kann null sein
  } ],

  "rest_segments": [ {
    "client_ref": "r-…", "day_id": 17,
    "started_at": "…", "ended_at": "…", "final": 1,
    "deleted_at": null, "deleted_with_day": 0,   // Papierkorb, seit Version 7
    "spur_ref": 82, "stufe": 2, "n_original": 129, "n": 129,
    // Löschvermerke seit Nutzlast 13 (F-S11-52), leer erlaubt:
    "loeschungen": [ { "von_ts": 1721390000, "bis_ts": 1721390600,
                       "n_punkte": 37, "erstellt_am": "2026-07-19 10:00:00" } ]
  } ]
}
```

### Woher die Punkte kommen (seit Web 10.0.0, neu gefasst mit Web 11.0.0)

Serverseitig liegen die Punkte seit Web 10.0.0 nicht mehr nur als Zeilen in
`track_points`, sondern je nach Alter als **Blob** in `track_blobs` (Format
SPUR1, `docs/Technik.md` 7). **Von Web 11.0.0 bis 22.4.0 gab das Backup
sie genauso weiter**, statt sie auszupacken: Der Spurteil trug den Blob, wie
er liegt. **Seit Nutzlast 13 (Web 22.5.0) steht im Spurteil die Punktliste**
— der Browser öffnet die Stücke (Abschnitt 1.2; bis Web 22.7.0 setzte er
Altbestand und Stücke zusammen); was dieser Abschnitt über Blobstufen sagt,
gilt für Dateien bis Nutzlast 12, die seit Web 23 nicht mehr gelesen werden.

**Eine Zusage hat sich dabei geändert, und das gehört gesagt.** Bis Web 10.3.0
hieß es hier: „das Backup nimmt den Datenbankstand und kodiert nicht neu".
Das gilt so nicht mehr:

| Bestand | in der Datei |
|---|---|
| Stufe 1 (nur Zeilen) | **Stufe 2** — verlustfrei kodiert beim Sichern |
| Stufe 2, dazu nachgereichte Zeilen | **Stufe 2** — zusammengesetzt und neu kodiert |
| Stufe 2 ohne Nachzügler | Stufe 2 — der Blob, wie er liegt |
| Stufe 3 (ausgedünnt) | Stufe 3 — der Blob, wie er liegt |

Der **Bestand** bleibt dabei unangetastet; nur die Datei trägt die Spur
kodiert. Der Grund: Ohne das müsste die Datei zwei Spurformen führen und der
Rückweg zwei Wege haben, und der ganze Mengengewinn entfiele für frische
Bestände — gerade die mit den meisten Punkten.

**Eine Folge, die man kennen sollte:** Eine so kodierte Stufe-1-Spur kommt
beim Einspielen als Blob zurück und überspringt damit die Karenzfrist
(E-S2-06). Für die Spur ist das folgenlos — sie ist verlustfrei —, aber der
Bestand steht danach eine Stufe weiter, als er stand.

**Drei Fälle werden abgelehnt statt still halbiert** (`spur_lib.php`,
`spur_fuer_sicherung_viele()`): eine ausgedünnte Spur *mit* nachgereichten
Zeilen (die Nummern der beiden Teile meinen Verschiedenes), eine Lücke in den
Punktnummern (die Position *ist* die Nummer) und eine Spur über **50 000
Punkten** (die Grenze, die auch der Rückweg zieht — `LIMIT_TRACKPUNKTE_SPUR`
in `validate_lib.php`; abgelehnt wird die ganze Spur, nicht gekappt). Jeder
dieser Fälle wird beim Sichern **benannt**.

**Eine Folge davon gehört gesagt:** Die Blob-Stufen legen die Koordinaten mit
**10⁻⁶ Grad** (≈ 0,11 m) und die Höhe mit **0,1 m** ab. Ein Backup aus
einem verdichteten Bestand trägt also gerundete Werte — nicht, weil das
Backup rundet, sondern weil der Bestand es tut. Nachgemessen: Über den
Referenzdatensatz (55 861 Punkte) ist das Backup vor und nach der
Verdichtung **identisch**, weil die Uhr ohnehin nicht feiner liefert, als das
Format ablegt.

Ab sechs Monaten nach Einsatzende steht in der Datei die **ausgedünnte** Spur
(Stufe 3, E-S2-13) — das Backup nimmt den Datenbankstand und kodiert nicht
neu. Seit Web 10.2.0 tut sie das wirklich; bis dahin war es beschrieben, aber
es gab keinen Job, der ausdünnte.

**Was das für die Nummern bedeutet.** In einer ausgedünnten Spur sind die `seq`
der Datei **nicht mehr lückenlos gegen das Original**: Sie zählen die
gespeicherten Punkte durch, nicht die ursprünglichen. Der Rückweg setzt keine
bestimmte Nummernfolge voraus, sondern nur Lückenlosigkeit *innerhalb der
Datei* und keine Dubletten — beides gilt. Die Punktzahl in der Datei ist
entsprechend kleiner als die ursprünglich aufgezeichnete; gemessen bleiben rund
32 bis 41 % der Punkte, je nach Bestand.

**Nicht rückgängig zu machen.** Wer ein Backup aus einem ausgedünnten
Bestand einspielt, bekommt die ausgedünnte Spur — das Original ist auf dem
Server nicht mehr vorhanden. Wer den vollen Stand behalten will, sichert
**vor** Ablauf der sechs Monate.

**Ein wiederhergestellter Bestand wird von neuem verdichtet und ausgedünnt.**
Die eingespielten Einsätze tragen ihre alten Daten; seit Web 22.6.0 fasst sie
der Wartungslauf im Browser zusammen, sobald das Konto die Startseite oder den
Reiter Backup öffnet, und was älter als 31 Tage ist, dünnt er aus (E-S11-25,
`docs/Technik.md` 7.4). Das ist gewollt, sollte aber wissen, wer ein altes
Backup zur Ansicht einspielt. Die Pause der Hintergrundjobs hält ihn **nicht**
an — er ist kein Job. Bis Web 22.5 taten es die Jobs `verdichtung` und
`ausduennen` nach zwei Wochen bzw. sechs Monaten.

### SPUR1 von Hand lesen (Dateien bis Nutzlast 12, Datenbank bis Web 22.7.0)

Wer einen Blob außerhalb der Anwendung öffnen will — etwa aus einer alten
Sicherung oder einem Komplettbackup der Datenbank von vor Web 23 —, braucht
kein eigenes Werkzeug:

```python
import struct, zlib

def spur1_lesen(blob: bytes):
    assert blob[:2] == b"SP", "kein SPUR-Blob"
    fassung, stufe, aufl = blob[2], blob[3], blob[4]
    assert fassung == 1 and aufl == 1, f"Fassung {fassung}, Auflösung {aufl}"
    n_original, n = struct.unpack("<II", blob[5:13])
    roh = zlib.decompress(blob[13:])

    def spalte(pos, anzahl):
        werte, lauf = [], 0
        for d in struct.unpack(f"<{anzahl}i", roh[pos:pos + 4 * anzahl]):
            lauf += d
            werte.append(lauf)
        return werte, pos + 4 * anzahl

    lat, pos = spalte(0, n)
    lon, pos = spalte(pos, n)
    bits = roh[pos:pos + (n + 7) // 8]; pos += (n + 7) // 8
    hat = [bool(bits[i // 8] & (1 << (i % 8))) for i in range(n)]
    hoehen, pos = spalte(pos, sum(hat))
    ts, pos = spalte(pos, n)

    h = iter(hoehen)
    return [(i, lat[i] / 1e6, lon[i] / 1e6,
             next(h) / 10 if hat[i] else None, ts[i]) for i in range(n)]
```

Dieselben drei Zeilen gehen in PHP mit `unpack('l*', gzuncompress(...))` und
in JavaScript mit `DataView` — deshalb ist das Format so und nicht mit einer
Varint-Kodierung gebaut, die 0,2 Byte je Punkt gespart hätte (E-S2-04).

### Der Papierkorb in der Datei (seit Version 7)

Drei Felder tragen ihn: `days[].deleted_at`, `missions[].deleted_at` /
`missions[].deleted_with_day` und dieselben zwei an den Ruhesegmenten. Sie
standen schon in Version 6 in jeder Datei, waren dort aber ausnahmslos `null`
beziehungsweise `0` — die Abfragen filterten Gelöschtes vorher weg.

**Übernommen wird der Zustand, nicht der Zeitpunkt.** Beim Einspielen
entscheidet allein, *ob* `deleted_at` gesetzt ist; der Wert selbst wird
verworfen und durch den **Einspielzeitpunkt** ersetzt. Die 90-Tage-Frist
beginnt damit neu.

Das ist eine Entscheidung, keine Nachlässigkeit, und sie folgt derselben Linie
wie `origin`: Der Eintrag **entsteht in dieser Installation neu**. Die
Gegenrechnung wäre, den alten Zeitpunkt zu übernehmen — dann könnte ein
Backup Einträge mitbringen, deren Frist längst abgelaufen ist, und der
nächste Aufräumjob löschte sie endgültig, ohne dass jemand sie je gesehen
hätte. Eine Wiederherstellung, die Daten einspielt und wenige Stunden später
selbst wieder entfernt, wäre die schlechtere Bauart.

**`deleted_with_day` ist eine UND-Verknüpfung aus Datei und Zieltag.**
Geschrieben wird `1` nur, wenn der Eintrag in der **Datei** am Tag hing **und**
der Diensttag, dem er nach der Zuordnung zufällt, selbst im Papierkorb liegt;
sonst `0` (einzeln gelöscht). Damit kann kein Eintrag mit
`deleted_with_day = 1` an einem aktiven Tag entstehen — der wäre im Papierkorb
unsichtbar (`trash_list_missions()` zeigt nur `deleted_with_day = 0`) und über
den Tag nicht wiederherstellbar (`trash_restore_day()` holt nur zurück, was am
gelöschten Tag hängt). Und ein einzeln gelöschter Eintrag wird nicht zum
mitgelöschten, nur weil sein Zieltag ebenfalls im Papierkorb liegt. Details
in Abschnitt 3.

### Feldkonventionen

- Zeitstempel `started_at`/`ended_at`/`occurred_at`: `YYYY-MM-DD HH:MM:SS` in
  **UTC**; Trackpunkt-`ts` ist Unix-Epoche in Sekunden (UTC).
- `day` ist das **lokale** Kalenderdatum des Beginns (Tageswechsel 0:00).
- Zusatzfelder der Einsätze folgen `server/mission_fields.php`; künftige
  Versionen können Felder ergänzen (Import ignoriert Unbekanntes).
- `is_default` bei `bases`/`vehicles` (bis Nutzlast 5 hieß der Block
  `aircraft`): intern seit Version 3 in einer
  nutzerbezogenen Tabelle (`user_defaults`) abgelegt, im Exportformat aber
  weiterhin als Flag je Zeile abgebildet (Abwärtskompatibilität).
- **Übersprungene Stammdaten** zählt die Ergebnismeldung
  (`stammdaten_skipped`). Seit Web 21.0.0 gibt es dafür zwei Gründe: Der
  Standort lässt sich nicht auflösen, oder die Prüfung eines Rettungsmittels
  schlägt an. **Seit Web 23.3.2 ein dritter:** ein Eintrag ohne Namen
  (F-R17-34). Seither gehen **alle** Stammdaten durch die Prüfschicht — Namen
  ohne Leerraum am Rand und gekürzt auf die Spaltenlänge (Standort,
  Besatzung, Ressourcen, Bergwacht 120 Zeichen, Zielklinik 190), Koordinaten
  als Zahl im Bereich, sonst leer. Was gekürzt oder verworfen wird, steht in
  `rejected` (`bases.name`, `transport_dests.lat` …). Die Verweise der
  Rettungsmittel und Listen (`base_ref`) werden genauso geschnitten, damit sie
  ihren Standort wiederfinden. Bis dahin ging ein Standortname roh in die
  Datenbank und brach, wenn er zu lang war, im strikten SQL-Modus den ganzen
  Lauf ab. Bis dahin kam ein dritter hinzu: Ein gleichnamiger **zentraler**
  Eintrag war schon vorhanden. Zentrale Stammdaten gibt es seit Web 18.0.0
  nicht mehr in der Oberfläche und seit Web 21.0.0 nicht mehr im Schema
  (R39).
- **`origin`** (seit Version 4): Herkunft des Einsatzes, wird beim Anlegen
  einmalig gesetzt und nie wieder geändert. **Sechs Werte seit Web 14.0.0**
  (vorher drei), einer je Client-App:

  | Wert | Bedeutung |
  |---|---|
  | `watch` | Garmin-Uhr-App |
  | `android` | Android-App auf dem Handy |
  | `wear` | an der Wear-OS-Uhr begonnen, vom Handy gesendet |
  | `manual` | im Einsatzformular angelegt |
  | `import` | aus einer Datei übernommen |
  | `schnitt` | aus einem Ruhesegment geschnitten |

  **Ein unbekannter Wert wird nicht übernommen**, sondern aus `client_ref`
  abgeleitet — dieselbe Regel wie bei einer Datei ohne das Feld. Der
  Wertevorrat steht an einer Stelle im Code (`HERKUNFT_WERTE` in
  `server/geraete_lib.php`), die Ableitung daneben (`herkunft_ableiten()`).

  **`manual`** — **der Schlüssel der DATEI heißt so, die Datenbankspalte
  dahinter heißt seit Web 20.25.0 `uhr_gesperrt`** (Backlog Nr. 238; `MANUAL`
  ist in MySQL 8.4.0–8.4.10 ein reserviertes Wort). `backup_lib.php` bildet
  beim Sichern per Alias ab und beim Einspielen zurück. **Am Format ändert
  sich nichts** — alte Sicherungen bleiben unverändert einspielbar, und der
  ausgelieferte Demo-Bestand ist selbst eine solche Datei.

  **`edited`** (seit Version 4): wurde der Einsatz nach dem Anlegen verändert.
  Ältere Backups bleiben lesbar — fehlen die Felder (Version ≤ 3), werden sie
  beim Import aus `client_ref` abgeleitet: Präfix `man-` → `origin=manual`,
  `imp-` → `origin=import`, `am-`/`ar-` → `android`, `wm-` → `wear`,
  `cut-` → `schnitt`, sonst `origin=watch`; `edited=1` nur, wenn `manual=1`
  und weder `man-` noch `imp-` zutrifft, sonst `edited=0`.

- **`geraet_art`** (`uhr`/`handy`/`sonstiges`) und **`geraet_modell`** (seit
  Nutzlast 9): die **Momentaufnahme** des Geräts, das den Datensatz
  aufgezeichnet hat — an Einsätzen **und** Ruhesegmenten. Sie entsteht beim
  Anlegen und wird nie nachgezogen. Fehlen sie oder stehen sie auf `null`,
  heißt das **unbekannt** und nicht „kein Gerät": Nur eine Kopplung kennt Art
  und Modell.

  Sie stehen in der Datei, weil `device_id` es **nicht** tut (Abschnitt 4) —
  der Verweis gälte nur in der Datenbank, aus der die Datei stammt. Die
  Momentaufnahme gilt überall.

  **Auf dem Rückweg wird `geraet_art` gegen die drei Werte gehalten** (seit
  Web 20.14.0, Backlog Nr. 195) — dieselbe Verengung wie beim Koppeln: Was
  nicht `uhr`, `handy` oder `sonstiges` heißt, landet als `NULL`, und das
  Prüfprotokoll der Wiederherstellung sagt es. Bis dahin wurde allein die
  **Länge** geprüft (16 Zeichen), also ging jede Zeichenkette durch. Beim
  Nachbarfeld `origin` war es schon immer anders.

  `geraet_modell` bleibt **Freitext** und wird nicht verengt: Es ist die
  Bezeichnung, die das Gerät von sich gemeldet hat, und ein Katalog dafür
  wäre beim nächsten Modell veraltet.

- **`schnitte`** (seit Nutzlast 9): die Sperrvermerke des Schnitts, **an jedem
  Einsatz, leer erlaubt**. Ein fehlender Schlüssel wäre zweideutig — „keine
  Vermerke" oder „diese Fassung kennt sie nicht"; eine leere Liste sagt das
  erste. Je Eintrag:

  ```jsonc
  { "quelle_art": "rest",              // "rest" | "mission"
    "quelle_ref": "r-17-3391822034",   // client_ref der QUELLE, nicht ihre id
    "von_ts": 1756718400,              // Sekunden seit 1970, ganzzahlig
    "bis_ts": 1756722000,              // >= von_ts
    "n_punkte": 143,                   // gewanderte Punkte, >= 1
    "erstellt_am": "2026-09-02 10:14:31" }   // UTC, reist MIT
  ```

  **Die Quelle steht als `client_ref` da und nicht als Kennung.** Das ist
  derselbe Anker, mit dem das Einspielen Einsätze wiedererkennt — eine
  Datenbanknummer gälte nur in der Quelldatenbank. `erstellt_am` reist
  ausdrücklich mit: Ein Vermerk ist ein **Ereignis der Vergangenheit** und
  keine Frist dieser Installation (anders als `deleted_at`, das neu entsteht).

- **`schnitte_verwaist`** (Kopf, seit Nutzlast 9, **nur wenn > 0**): Zahl der
  Vermerke, deren Quelle sich beim Erzeugen nicht auflösen ließ und die
  deshalb **nicht** in der Datei stehen. Es dürfte sie nicht geben — beim
  Löschen einer Quelle werden ihre Vermerke mit entfernt. Steht das Feld da,
  ist es ein Befund und keine Fußnote.

## 3. Import-Verhalten

### Zwei Schritte statt einem (seit Nutzlast 8)

Eine Fassung-4-Datei wird in zwei Zügen eingespielt, und zwar in dieser
Reihenfolge:

1. **Manifest öffnen und die Teileliste prüfen** — *bevor* irgendetwas
   angelegt wird. Ein fehlendes Teil soll auffallen, solange noch nichts
   geschehen ist, nicht auf halbem Weg.
2. **Kern senden** (`api/backup_restore.php`). Der Server legt an wie bisher
   und liefert die **Spurkarte** zurück: `spur_ref` → angelegter Datensatz.
   Sie steht getrennt von der Rückmeldung an die NutzerIn — sie ist eine
   Arbeitsangabe für den nächsten Zug, keine Auskunft.
3. **Spurteile senden** (`api/backup_spuren_restore.php`), in Häppchen von
   höchstens 1,5 MB. Der Server prüft Eigentum und Blob, schreibt über
   `spur_lib.php` und **überspringt Vorhandenes** — eine abgebrochene
   Wiederherstellung lässt sich damit fortsetzen.

**Eine `spur_ref` ohne Ziel ist kein Fehler**, sondern der Normalfall beim
zweiten Einspielen derselben Datei: Der Einsatz war schon da und wurde
übersprungen, also gibt es für seine Spur keine neue Kennung. Gezählt und
gemeldet wird es trotzdem.

**Die Höhe des Einsatzortes rechnet der Rückweg seit Web 22.5.0 nicht mehr**
(F-S11-45): Sie steht im `pat`-Block (`ortshoehe`). Bis dahin entstand sie
erst im dritten Zug aus der Spur; bis Web 22.7.0 füllte der Browser den Block
aus `site_ele_m` einer älteren Datei.

### Ortsdaten nur verschlossen (seit Web 22.5.0, S11-06)

Der Server nimmt Orte der Phasen, Reanimation und Spur nur noch verschlossen
an, Transportziel und Ortshöhe nur im `pat_blob` — wie der Eingang der Geräte
(`ingest.php`) und der CSV-Import. **Der Browser bringt die Datei in diese
Form, bevor er sendet** (`einstellungen.php`, Helfer `rw…`):

| In der Datei (Nutzlast 13) | Was der Browser sendet |
|---|---|
| `phases[].lat/lon`, `resus` | `ort_huelle` — Einsatzhülle, verschlossen mit dem öffentlichen Schlüssel des Zielkontos, gebunden an die `client_ref`; die Phasen ohne Ort, `resus` leer |
| `pat.transport_dest`, `pat.ortshoehe` | im `pat`-Block, mit dem Schlüssel des Zielkontos neu verschlüsselt |
| Spurteil mit `punkte` | Stücke an `api/backup_spuren_restore.php`, eine lange Spur über mehrere Anfragen (`fortsetzung`); eine **ausgedünnte** Spur (Stufe 3) seit Web 22.6.0 als **ein** gepacktes Stück der Stufe 3, das die ganze Originalspur deckt |
| `ort_huelle` mit `ort_unlesbar` | unverändert |

Bis Web 22.7.0 brachte er so auch jede ältere Nutzlast ab 6 in Form: die
Zielspalten in den `pat`-Block, `track` im Eintrag (6, 7) als `spur_stuecke`,
SPUR1-Blobs der Spurteile (8 bis 12) als Stücke. Seit Web 23 lehnt er solche
Dateien ab (S11-12).

Eine Datei ohne `client_ref` bekommt sie jetzt vom Browser (`bak-` + 24 Hex):
Die Hülle ist an sie gebunden, und eine Kennung, die erst der Server vergäbe,
passte nicht dazu. **Geht ein `pat_blob` nicht auf**, kann der Browser
Transportziel und Ortshöhe nicht hineinlegen; sie fehlen dann im Zielkonto,
und die Abschlussmeldung nennt die Zahl.

**Was der Server dennoch im Klartext bekommt, weist er ab**:
`edbak_klartext_fund()` sucht vor der Transaktion die erste solche Stelle, und
der Endpunkt antwortet `400 klartext` — es ist dann nichts geschrieben. Im
Spurweg genügt ein `blob` in der Anfrage.

**Der Demo-Reset** hat seine Daten auf dem Server ohnehin im Klartext — die
Fixture liegt im Repositorium —, und dort verschließt der Server selbst
(E-S11-20); er kennt auch den Inhaltsschlüssel, weil das Passwort des
Demo-Kontos öffentlich ist. Bis Web 22.7.0 ging der direkte Weg der
Verwaltung (Konto-Backup ins selbe Konto, Abschnitt 5) ebenso, mit Ziel und
Höhe als Altbestand in ihren Spalten (E-S11-57); seit Web 23 spielt auch die
Verwaltung im Browser ein (E-S11-84).

**Löschvermerke** (`loeschungen` am Segment, Nutzlast 13) werden wie die
Schnitte mit ihrem Zeitpunkt aus der Datei angelegt; ein unbrauchbarer zählt
unter `schnitte.verworfen`.

### Allgemein

- Import immer in das **eigene, angemeldete** Konto; bestehende Daten werden
  nie überschrieben.
- Dubletten-Erkennung: Einsätze und Ruhesegmente über `client_ref`, Diensttage
  über eine bereits vorhandene `client_ref` eines ihrer Einsätze und ersatzweise
  über einen Fingerabdruck aus Datum, Beginn, Ende, Art und den eingefrorenen
  Bezeichnungen, Stammdaten über ihre Namen — Vorhandenes wird übersprungen,
  nur Fehlendes ergänzt. Der Import ist damit gefahrlos wiederholbar.
- **Die Wiedererkennung eines Diensttags über die Einsatzkennungen verlangt
  Eindeutigkeit** (seit Web 8.0.0). Nachgeschlagen werden **alle**
  `client_ref` des Datei-Tags, und nur auf **aktive** Zieltage. Genau ein
  Ergebnis wird benutzt; führen sie auf **mehrere verschiedene** Diensttage —
  weil jemand einen der Einsätze verschoben hat —, gilt dieser Schritt als
  ergebnislos, der Fingerabdruck entscheidet, und der Widerspruch wird als
  `tag_mehrdeutig` gezählt. Vorher gewann der erste Treffer und verhängte
  seinen Diensttag über den ganzen Datei-Tag.
- Die geschützten Angaben werden vor dem Senden im Browser mit dem
  Inhaltsschlüssel des Zielkontos verschlüsselt; der Server speichert nur
  Chiffretext.
- Standard-Markierungen (★) werden nur importiert, wenn noch kein Standard
  gesetzt ist (es bleibt bei genau einem).

### Der Papierkorb beim Einspielen (seit Version 7)

Was in der Datei gelöscht ist, kommt **als Papierkorbeintrag** zurück — nicht
als aktiver Bestand. Fünf Regeln entscheiden das im Einzelnen:

1. **Der Zustand kommt aus der Datei, der Zeitpunkt aus diesem Lauf.** Alle
   Einträge eines Einspielvorgangs tragen denselben `deleted_at` — den des
   Vorgangs. Die Frist beginnt neu (Abschnitt 2, „Der Papierkorb in der
   Datei"). Die Rückmeldung nennt die Zahlen und sagt den Fristbeginn
   ausdrücklich.

2. **`deleted_with_day` ist eine UND-Verknüpfung** aus dem Wert der Datei und
   dem Zustand des Zieltags: `1` nur, wenn der Eintrag **in der Datei** am Tag
   hing **und** der Diensttag, dem er hier zufällt, selbst im Papierkorb liegt;
   sonst `0`. Beide Hälften sind nötig, und keine reicht allein:

   - Ein in der Datei **mitgelöschter** Einsatz, dessen Zieltag hier **aktiv**
     ist, kommt **einzeln gelöscht** an — sichtbar im Papierkorb und von dort
     wiederherstellbar. Die Gegenrechnung wäre ein Eintrag, den niemand mehr
     sieht und niemand mehr zurückholt.
   - Ein in der Datei **einzeln** gelöschter Einsatz an einem hier **ebenfalls
     gelöschten** Tag bleibt **einzeln gelöscht**. Er wird nicht zum
     Mitgelöschten, nur weil sein Tag zufällig auch im Papierkorb liegt: Er
     stünde sonst nicht mehr in der Papierkorbliste (die zeigt nur
     `deleted_with_day = 0`) und würde beim Wiederherstellen des Tages
     ungewollt wieder aktiv — er war ja vorher schon gelöscht.

   Kurz: Der Wert aus der Datei sagt, ob der Eintrag am Tag hing; der Zieltag
   sagt, ob das hier gelten kann. `deleted_with_day = 1` **setzt** einen
   gelöschten Zieltag voraus, folgt aber nicht aus ihm.

3. **Ein Diensttag im Papierkorb DES ZIELKONTOS blockiert weiterhin** — aber
   nur gegen **aktive** Datei-Tage desselben Datums. Sie werden übersprungen
   und gezählt (Grund `tag_im_papierkorb`); ihre Einsätze und Ruhesegmente
   ebenfalls (Grund `tag_uebersprungen`). Grund: Das Löschen war eine bewusste
   Handlung, und ein Einspielen soll sie nicht nebenbei rückgängig machen.

4. **Ein in der Datei gelöschter Tag** wird nicht am Ziel-Papierkorb gemessen —
   er will ja gar nicht aktiv werden. Er durchläuft die normale
   Wiedererkennung; wird er nicht gefunden, entsteht er als Papierkorbeintrag
   samt seinen mitgelöschten Einsätzen und Ruhesegmenten. Wird er gefunden,
   bleibt der Zieltag **unangetastet** — auch wenn er dort aktiv ist. „Angaben
   werden nicht überschrieben" gilt für den Löschzustand genauso wie für
   Rettungsmittel und Besatzung.

   Zwei gelöschte Tage desselben Datums (einer aus der Datei, einer im Ziel,
   verschiedener Fingerabdruck) dürfen nebeneinander bestehen. Der Papierkorb
   kennt keine Eindeutigkeit je Datum, und seit Web 6.0.0 gibt es sie auch bei
   den aktiven Tagen nicht mehr.

5. **Ein in der Datei AKTIVER Einsatz oder Ruhesegment, dessen Zieltag hier im
   Papierkorb liegt, wird abgelehnt** — übersprungen und gezählt (Grund
   `tag_im_papierkorb`). Das ist die Gegenrichtung zu Regel 2 und dieselbe
   Regel wie Nummer 3, eine Ebene tiefer: Was hier im Papierkorb liegt, nimmt
   nichts Neues auf.

   Ohne sie stünde der Eintrag an einem Tag, den die Tagesübersicht nicht
   zeigt — in der Suche und auf der Einsatzseite sichtbar, in Tagesliste,
   Zeitraum, Export, Nachbearbeitung und Papierkorb nicht; beim endgültigen
   Löschen des Tages bliebe er ohne Diensttag zurück. Halb sichtbar ist
   schlechter als unsichtbar.

   Die Datumsprüfung aus Regel 3 fängt den Fall **nicht** ab: Sie vergleicht
   Kalenderdaten, und die Wiedererkennung über `client_ref` kann auf einen
   Zieltag anderen Datums führen.

**Überspringgründe in der Rückmeldung:** `bereits_vorhanden`,
`datum_oder_zeit`, `aufbau`, `tag_im_papierkorb`, `tag_unbrauchbar`,
`tag_uebersprungen`, `tag_mehrdeutig`. Alle sieben haben eine Beschriftung; ein
roher Schlüssel erscheint nicht mehr. `tag_mehrdeutig` zählt **Diensttage**,
nicht Einsätze, und es ist kein Übersprungvorgang, sondern ein Hinweis: Der
Tag wurde eingespielt, nur eben über den Fingerabdruck statt über die
Einsatzkennungen. Ruhesegmente zählen ihre Gründe seit S1 mit — vorher
fielen sie unter den Tisch, obwohl „bereits vorhanden" bei ihnen die häufigste
Ursache überhaupt ist.

### Eine unbrauchbare Angabe kostet ihre Zeile, nicht den Lauf (seit Web 8.0.0)

Das Einspielen hängt an **einer** Transaktion: Was eine Datenbankausnahme
auslöst, reißt alles mit — auch die neunzig heilen Einsätze daneben, und der
Aufrufer sieht statt einer Bilanz nur eine Fehlermeldung. Jede Angabe aus der
Datei läuft deshalb durch die Prüfschicht, und was sie nicht passiert, kostet
seine Zeile beziehungsweise seinen Punkt und erscheint gezählt unter
`rejected`. **Angezeigt wird es seit Web 23.0.2** (Backlog Nr. 387): Die
Abschlussmeldung nennt Feld und Anzahl und ist dann orange — im Browser über
`verworfenSatz()` in `einstellungen.php`, in der Verwaltung über
`edbak_verworfen_satz()`. Bis dahin las die Oberfläche das Feld nicht, und
beim Einspielen in Fenstern fiel es beim Aufsummieren heraus. Drei Stellen
taten das bis Web 7.3.1 nicht:

- **Ruhesegmente hatten gar keine Prüfschicht.** `started_at` und `ended_at`
  gingen roh gegen `DATETIME NOT NULL`, `client_ref` ohne Längengrenze gegen
  `VARCHAR(64)`.
- **Die Spur eines Ruhesegments** wurde ungeprüft und unbegrenzt geschrieben;
  `(float)"Unfug"` ist `0.0`, aus einem unbrauchbaren Punkt wurde also still
  eine Koordinate im Golf von Guinea.
- **Doppelte Spurnummern.** `track_points` hatte bis Web 22.7.0 den
  Primärschlüssel `(owner_type, owner_id, seq)`. Zwei Punkte mit derselben Nummer lösen einen
  Schlüsselkonflikt aus; der zweite wird jetzt übersprungen und als
  `…track.seq: Nummer doppelt` gemeldet. Ein eigener Export erzeugt keine
  Wiedergänger — eine von Hand bearbeitete oder fremde Datei kann es.

### Die Sperrvermerke des Schnitts beim Einspielen (seit Nutzlast 9)

Sie kommen in einem **dritten Durchgang** zurück, nach den Einsätzen und nach
den Ruhesegmenten und in derselben Transaktion. Nach beiden, weil ein Vermerk
auf **zwei** Datensätze zeigt: das Ziel (einen Einsatz) und die Quelle (einen
Einsatz *oder* ein Ruhesegment). Solange die Segmentschleife nicht durch ist,
gibt es Quellen, die es gleich geben wird.

**Drei Ausgänge, und alle drei werden gezählt** (`stats.schnitte`):

| Lage | Ausgang |
|---|---|
| Das Ziel wurde in diesem Lauf **neu angelegt**, die Quelle ist auflösbar, die Werte sind brauchbar | **übernommen** |
| Das Ziel **stand schon da** | **übersprungen** |
| Das Ziel wurde gar nicht angelegt, die Quelle ist nicht auflösbar, oder ein Wert ist unbrauchbar | **verworfen** |

**„Übersprungen" ist kein Fehler, sondern eine Zusage.** Ein Restore darf keine
Sperre wiederbeleben, die jemand im Zielkonto bewusst zurückgenommen hat — das
Rückgängigmachen eines Schnitts löscht sie. Und für einen unveränderten
Bestand stehen sie ohnehin schon.

**„Verworfen" trifft alle Abbruchgründe des Ziels**, nicht nur einen: Ein
Einsatz kann wegen eines kaputten Aufbaus, eines unbrauchbaren Datums, eines
übersprungenen oder eines gelöschten Diensttags liegenbleiben. Ein Vermerk
ohne Ziel ist keiner. Die Aufschlüsselung nennt vier Gründe:
`schnitt_ohne_ziel`, `schnitt_ohne_quelle`, `schnitt_werte`,
`schnitt_aufbau`; die betroffene `quelle_ref` steht unter `rejected`.

**„Nicht auflösbar" heißt seit Web 23.3.2: auch nach dem letzten Fenster
nicht** (Backlog Nr. 386). Die Datei führt alle Einsätze vor allen
Ruhesegmenten, und eingespielt wird in Fenstern; ein Vermerk an einem Segment
findet seine Quelle in seinem eigenen Fenster deshalb meist nicht. Er wird
dann nicht verworfen, sondern nach dem letzten Fenster nachgereicht und erst
dort gezählt (`docs/Technik.md`, Abschnitt zum Einspielen in Fenstern). Bis
Web 23.3.1 gingen solche Vermerke verloren, sobald eine Sicherung mehr als ein
Fenster hatte — eine Datei ändert sich dadurch nicht.

**Jede Zeile kostet nur sich selbst.** Ein unbrauchbarer Vermerk nimmt weder
die anderen Vermerke desselben Einsatzes mit noch die Wiederherstellung —
dieselbe Linie wie seit Web 8.0.0 überall sonst. Höchstens
`LIMIT_SCHNITTE` = 200 Vermerke je Einsatz.

**Die Grenze: eine Wiederaufnahme bringt keine Vermerke.** Bricht ein
Einspiellauf zwischen Kern und Spurteilen ab, ist beim zweiten Anlauf **jeder**
Einsatz „bereits vorhanden" — und damit jeder Vermerk „übersprungen". Wer sie
braucht, spielt in ein **frisches** Konto ein. Anders als bei den Spuren ist
das vertretbar: Spuren *müssen* nachgeliefert werden, Vermerke sind selten,
und der Fall ist ein Abbruch in einem Abbruch.

## 4. Was NICHT in der Datei steht — und was nicht zurückkommt

Seit Web 4.5.2 ist das Format **aufgezählt** statt „alles, was in der Tabelle
steht". Vorher ergab es sich aus dem Datenbankschema: Jede neue Spalte war
automatisch in jedem Backup, ohne dass das jemand entschieden hätte.

**Nicht in der Datei:**

- `user_id`, `device_id` sowie die `id` von `missions` und `rest_segments` —
  interne Verweise. Sie gelten nur in der Datenbank, aus der das Backup
  stammt; ein Backup soll sich auch in ein anderes Konto und eine andere
  Installation einspielen lassen.

  **`device_id` bleibt draußen — Art und Modell stehen seit Nutzlast 9 aber
  drin** (`geraet_art`, `geraet_modell`, Abschnitt 2). Das ist kein
  Widerspruch, sondern der Grund für die Momentaufnahme: Der Verweis trägt
  nicht einmal in der eigenen Datenbank dauerhaft (`ON DELETE SET NULL`, und
  Trennen ist bei geteilter Uhr der Normalfall), in einer fremden erst recht
  nicht. Ein Name trägt überall.

  **Seit Nutzlast 9 kommen auch die Sperrvermerke des Schnitts zurück**
  (`schnitte`). Sie standen bis dahin in keiner Konto-Sicherung — mit der
  Folge, dass nach einem Wiedereinspielen ein Gerät mit gepufferten Punkten
  den geschnittenen Zeitraum nachlieferte und die Fahrt in Einsatz **und**
  Segment lag. Sie benennen ihre Quelle über deren `client_ref`, nicht über
  eine Kennung.

  **Ausnahme: `days[].id` steht sehr wohl in der Datei** (`backup_lib.php`,
  Abfrage der Diensttage). Sie muss darin stehen, denn `missions[].day_id`
  und `rest_segments[].day_id` verweisen darauf — ohne sie ließe sich nach
  dem Einspielen nicht sagen, welcher Einsatz zu welchem Dienst gehörte. Es
  ist eine Kennung **innerhalb dieser Datei**, keine Aussage über die
  Datenbank: Beim Einspielen wird sie auf die neu vergebene Kennung
  umgeschrieben. Bis Web 7.2.3 behauptete dieser Abschnitt das Gegenteil,
  und das Beispiel weiter oben zeigte den Schlüssel nicht.

- **`_spur_index`** (seit Web 11.0.0). Der Kern trägt beim Abruf ein
  Arbeitsfeld mit den Datenbankkennungen der Spuren — der Browser braucht sie,
  um die Blobs zu holen (`api/backup_spuren.php`). Es wird **entfernt, bevor
  versiegelt wird**, und trägt den Unterstrich, den dieses Projekt für solche
  Felder benutzt (`_pat`, `_patState`). In der Datei steht statt dessen die
  laufende `spur_ref`.

  Dass es wirklich draußen bleibt, belegt der Kreislauf `edbak`
  (`tools/referenzdatensatz/vergleich/`): Er vergleicht den ganzen Kern, und
  ein Feld, das die Referenz nicht hat, ist eine unerklärte Abweichung —
  nachgemessen am 24.09.2026 mit einem eingesetzten `_spur_index`: 1 Meldung,
  ohne ihn 0. Bis dahin stand hier die Containerprobe; die prüft das nicht.
- `other_resources` (in `missions`) — tote Altspalte. Die weiteren
  Rettungsmittel liegen seit der Migration `2026_07` als einzelne Zeilen in
  `mission_resources` und stehen in der Datei unter `resources`. Die Spalte
  wurde damals nur nicht gelöscht und wanderte bis Web 4.5.1 leer mit.

**In der Datei, kommt beim Einspielen aber nicht zurück:**

- *(bis Web 22.7.0)* `site_ele_m` (Einsatzort-Höhe) als SPALTE. Ab
  Web 22.5.0 legte der Browser den Wert in den `pat`-Block (`ortshoehe`); bis
  Web 22.4.0 wurde er nach dem Einspielen aus Phasen und Spurpunkten neu
  berechnet (`site_elevation_lib.php`), danach noch auf dem direkten Weg der
  Verwaltung (`hoehe_fehler`). Seit Web 23 gibt es weder Spalte noch Rechnung
  noch Schlüssel in der Datei; die Höhe reist im `pat`-Block.

**`created_at` kommt seit Version 7 zurück** und steht deshalb nicht mehr in
dieser Liste. Bis dahin galt: gesichert ja, eingespielt nein — nach einer
Wiederherstellung trugen alle Einsätze den Zeitpunkt des Einspielens (am
Referenzdatensatz der Phase P1 gemessen: 79 verschiedene Werte davor, 5
danach). Der Verlust war folgenlos für die Dokumentation selbst —
`started_at` ist die fachliche Zeit —, aber er war ein Verlust, und ein
Backup, das eine Angabe stillschweigend fallenlässt, ist keine
(Backlog Nr. 25).

Jetzt steht `created_at` als benannte Ausnahmespalte neben `start_src` und
`pat_blob` in der Einspielroutine. Der Wert läuft durch `pruef_utc_oder_sql`;
ist er unbrauchbar, wird die Spalte **weggelassen** statt auf `NULL` gesetzt —
dann greift die Vorgabe der Datenbank, und die Zeile bleibt. Ein Komfortwert
darf eine Wiederherstellung nicht kosten.

**`days.created_at` steht nicht in der Datei** (seit Web 21.3.0, Schritt 17,
R4-15, Nr. 158) — die Nutzlast bleibt, wie sie ist. Die Spalte ist der Anker,
ob Geräte den Zeitraum eines Diensttags noch fortschreiben (`docs/Technik.md`
8.5). Beim Einspielen wird sie gesetzt wie der Rückfall der Migration:
`started_at`, ohne eines der Tag um 00:00, höchstens jetzt. Mit der Vorgabe
der Datenbank stünde an jedem eingespielten Tag die Zeit des Einspielens,
und ein Gerät schriebe seinen Zeitraum danach drei Tage lang wieder fort.

**Was im Backup gar nicht vorkommt — und deshalb nach einer
Wiederherstellung fehlt:**

Der Abschnitt oben zählt Spalten auf. Diese vier sind ganze Bereiche, und ihr
Fehlen fällt erst auf, wenn man danach sucht:

- **Geräte.** Eine Uhr trägt einen API-Schlüssel; ein mitgesichertes Gerät
  wäre ein mitgesicherter Zugang. Nach einer Wiederherstellung muss deshalb
  **jede Uhr neu gekoppelt werden**. Die Dienstkennungen (`day_refs`) bleiben
  dagegen erhalten — sie verhindern, dass ein später eintreffender Upload
  einen Diensttag ein zweites Mal anlegt; ihr Feld `device_id` steht danach
  auf `null`.
- **Kopplungssitzungen** (`pair_sessions`). Sie sind kurzlebig und haben
  außerhalb ihres Zeitfensters keine Bedeutung — seit Web 13.0.0 in doppelter
  Hinsicht. Bis Web 12.9.4 hieß die Tabelle `pair_codes` und trug nur den
  Code, den das Web erzeugte; seither zeigt das **Gerät** den Code, und die
  Zeile hält für zehn Minuten auch die **schwebenden Zugangsdaten** —
  Gerätekennung und den Hash eines Schlüssels für ein Gerät, das es noch nicht
  gibt. Genau deshalb bleibt sie draußen: Sie ist von derselben Art wie die
  Geräte darüber, nur mit einem Verfallsdatum. Eine mitgesicherte Sitzung wäre
  in einer Datei, die Monate alt werden kann, ein Zugang ohne Halter — und
  beim Einspielen ohnehin längst verfallen. Es fehlt hier also nichts, was
  jemand vermissen könnte: Wer während einer Sicherung gerade koppelt, koppelt
  danach neu.
- **Die Sperrliste** (`deleted_refs`). Sie merkt sich, welche Uhr-Referenzen
  endgültig gelöscht wurden, damit ein Nachzügler-Upload sie nicht wieder
  anlegt. Nach einer Wiederherstellung ist sie leer — ein Upload einer noch
  gekoppelten Uhr könnte einen endgültig gelöschten Einsatz also erneut
  anlegen. In der Praxis entschärft sich das dadurch, dass die Kopplung
  ebenfalls weg ist.

  **Die Sperrliste ist nicht der Papierkorb**, auch wenn beide mit Löschen zu
  tun haben. Der Papierkorb gehört dem Konto und steht seit Version 7 in jedem
  Backup; die Sperrliste hängt an einer **Gerätekennung**, und Geräte
  stehen aus dem Grund darüber in keinem Backup. Sie bleibt deshalb
  ausdrücklich draußen. Eine Folge davon gehört dazu: Wiederhergestellte
  Einträge tragen `device_id = NULL`, und wer sie später endgültig löscht,
  füllt damit die Sperrliste nicht (`trash_block_ref()` verlangt eine
  Gerätekennung). Das ist dasselbe „Geräte weg → Sperrliste leer" wie oben,
  keine zusätzliche Lücke.
- **Gemerkte Geräte** (`vertraute_geraete`, seit Web 21.8.0, Schritt 18,
  SR-02). Eine Zeile gehört zu einem Cookie, und ein Cookie gehört zu
  **einem Browser an einer Adresse** — nicht zum Konto. In einer anderen
  Installation gäbe es den Browser nicht, der das Cookie trägt; in derselben
  gilt die Zeile ohnehin weiter. Nach dem Einspielen fragt die Anmeldung also
  wieder nach dem Code, und der Haken merkt das Gerät neu. Dasselbe gilt für
  das Konto-Backup in Abschnitt 5.
- **Passkeys** (`passkeys`, seit Web 21.10.0, Schritt 18, SR-09). Ein
  Passkey gilt nur für die **Adresse, an der er entstand**: Seine `rp.id` ist
  der Hostname aus `app.base_url` (E-SR-42) und steht seit Web 21.11.0 in der
  Zeile (`rp_id`), und ein Browser bietet ihn einer anderen Adresse gar nicht
  erst an — auch nicht Staging neben Produktiv. In
  einer anderen Installation wäre die Zeile ein Schloss ohne Tür. Nach dem
  Einspielen gilt dort der Code aus der App, und wer mag, legt den Passkey an
  der neuen Adresse neu an. Dasselbe gilt für das Konto-Backup in
  Abschnitt 5 — es trägt die Tabelle **nicht**.

**Der Papierkorb steht seit Version 7 in der Datei** und stand bis Version 6
in keiner. Der Absatz, der ihn hier als fehlend führte, ist damit gegenstandslos;
was stattdessen gilt, steht in Abschnitt 2 („Der Papierkorb in der Datei") und
Abschnitt 3. Für **Version-6-Dateien** gilt die alte Aussage weiter: Sie
enthalten keinen Papierkorb, und eine Wiederherstellung aus ihnen leert ihn.

**Kommt eine Spalte hinzu, die mitgesichert werden soll**, ist sie in
`backup_lib.php` einzutragen (Liste `$missionSpalten` beziehungsweise die
Aufzählungen für `rest_segments` und `days`) und hier zu ergänzen. Das ist
Absicht: Es soll eine Entscheidung sein, keine Nebenwirkung.

---

## 5. Konto-Backup, Fassung 3 (seit Web 20.2.0)

Ein anderes Format als die `.edbak`-Datei — es umschliesst sie. Erzeugt von
`adminbackup_lib.php`, abgelegt unter `server/sicherungen/<kontokennung>/`.

**VERSIEGELT seit Web 20.2.0** (S10/AP4). Jeder Eintrag im ZIP ist
gzip-gepackt und mit dem **Serverschlüssel** versiegelt (`edsk1:`, Abschnitt
zu `sk_versiegeln()` in `docs/Technik.md`), das `manifest.json`
eingeschlossen — und die Begleitdatei `konto.json` daneben ebenso.

> **Hier stand bis Web 20.1.0 das Gegenteil, und es war zu seiner Zeit
> richtig:** „Unverschlüsselt: Der Server hat keinen Schlüssel, mit dem er es
> versiegeln könnte, ohne ihn ebenfalls zu speichern." Den Schlüssel gibt es
> seit Web 12.1.0 — er steht in `config.php` und nicht in der Datenbank, also
> gerade nicht neben dem Schloss. Was den Ausschlag gab, war S10: Seit
> Fassung 3 der Schlüsselkette ist `config.php` Schlüsselträger der ganzen
> Installation, und ein Paket, das per Versand an eine fremde Gegenstelle
> geht, soll unterwegs nicht lesbar sein.

**Das ist keine Ende-zu-Ende-Verschlüsselung.** Der Server kann das Siegel
öffnen. Was es verhindert, ist der Zugriff **ohne** den Server: ein kopiertes
Backup, ein mitgelesener Versand, ein Blick in den Ablageordner. `pat_blob`
bleibt unabhängig davon Ende-zu-Ende verschlüsselt; das Siegel liegt darüber.

**Der Siegelzweck bindet drei Dinge:** `adminpaket|<kontokennung>|<paketname>|<teil>`.
Der Paketname gehört dazu, weil sich sonst ein Teil aus einem *älteren Paket
desselben Kontos* unterschieben ließe — das Manifest führt nur Namen, keine
Prüfsummen je Teil.

> **Wer ein Paket umbenennt, macht es unlesbar.** Der Dateiname ist Teil des
> Siegels. Das gilt auch für ein Paket, das von einem Backup-Ziel unter einem
> anderen Namen zurückkommt. Der Name war schon vorher die Identität in der
> Ablage (`edbak_verzeichnis_abgleichen()`); seit Web 20.2.0 hängt die
> Lesbarkeit daran.

**Die Begleitdatei `konto.json`** trägt ihren eigenen Zweck
(`adminkonto|<kontokennung>`) und ist **nicht** gzip-gepackt — sie ist ein
paar hundert Byte gross, da kostet der Rahmen mehr, als er einspart. Eine
unversiegelte Datei aus der Zeit davor wird weiter gelesen und versiegelt sich
beim nächsten Schreiben von selbst.

**Ohne Serverschlüssel entsteht kein Paket.** `edbak_sicherung_erzeugen()`
bricht mit Grund ab, bevor irgendetwas gelesen wird — derselbe Riegel wie beim
Komplett-Backup.

**Beim Wechsel des Serverschlüssels** (seit Web 21.12.0, `docs/Technik.md`
9.4) werden Paket und Begleitdatei **unter demselben Namen** umgehüllt:
jeder versiegelte Eintrag mit dem bisherigen geöffnet, mit dem neuen
versiegelt, das ZIP neu gebaut und jeder Eintrag daran mit dem neuen
geöffnet und gegen die Prüfsumme davor gehalten, erst dann ersetzt. Zweck
und Inhalt bleiben gleich; es ändert sich nur der Schlüssel. Pakete der
Fassung 1 und 2 tragen kein Siegel und bleiben, wie sie sind. **Was schon
auf einem Backup-Ziel liegt, bleibt unter dem bisherigen** — dieselbe Datei
unter demselben Namen gilt dem Versand als dort vorhanden und geht nicht
noch einmal hinaus.

**Ein Paket ist seit Web 12.0.0 ein ZIP** mit dem Namen
`<zeitstempel>_<8 Hexziffern>.zip`. Die Endung unterscheidet **einteilig von
mehrteilig**: `.json` = die einteilige Fassung 1 (Abschnitt 5a), `.zip` =
mehrteilig. Sie sagt **nicht**, ob die Teile versiegelt sind — das entscheidet
das Präfix `edsk1:` am `manifest.json`, und die Fassungsnummer steht in dessen
`version`. Zwei Zahlen, die beide „Fassung" heissen: `edbak_paket_fassung()`
liest die Endung und bleibt bei 2, `manifest.version` ist seit Web 20.2.0
die 3.

**Ist das Manifest versiegelt, muss es jeder Teil sein** (seit Web 23.3.2,
F-R17-35). Bis dahin entschied das Präfix je Teil, und ein Teil, dem jemand
das Siegel abgenommen und den Klartext hingelegt hatte, ging in einem
Fassung-3-Paket ohne Prüfung durch — die Bindung an Server, Konto, Paket und
Teilnamen fiel für ihn weg. Jetzt ist er unlesbar wie einer mit falschem
Siegel, beim Einspielen wie beim Teilweg des Browsers. **Ein Paket der
Fassung 2 (Manifest ohne Siegel) ist seit Web 24.13.0 unlesbar** (KA-05,
F-KA-40, E-KA-31), ebenso eine Begleitdatei `konto.json` ohne Siegel. Bis
dahin wurden beide unverändert gelesen — ohne Bindung an Server, Konto und
Namen, und die Adresse in der Begleitdatei entscheidet seit Web 24.12.0 über
eine Freigabe.

| Eintrag | Inhalt |
|---|---|
| `manifest.json` | Umfang, Schlüsselhüllen, Teileliste, `geschuetzte` |
| `kopf.json` | Stammdaten, Diensttage, `eintraege_gesamt` |
| `eintraege/0001.json` … | je 250 Einträge (Einsätze **und** Ruhesegmente) ohne Punktlisten |
| `spuren/0001.json` … | je Teil eine Liste `{spur_ref, stuecke, stufe, n, fortsetzung?}` — die verschlossenen Stücke, wie sie liegen (seit Web 22.5.0; bis Web 22.7.0 dazu `{spur_ref, blob, stufe, n_original, n}` mit SPUR1 für den Altbestand); seit Web 22.6.0 trägt **jedes Stück seine `stufe`** (1 Gerät, 2 gepackt, 3 ausgedünnt — die Innenform der Stufen 2 und 3 in `docs/Technik.md` 7.4). Ein Paket aus Web 22.5 ohne Stufe am Stück spielt sich als Stufe 1 ein |

**Ungepackt im ZIP, aber gzip davor.** Bis Fassung 2 packte das ZIP die Teile
(sie waren blankes JSON). Ein Siegel ist Zufallsrauschen — darüber bringt ein
Packlauf nichts und kostet Zeit; die Einträge stehen deshalb mit
`ZipArchive::CM_STORE` darin, und die Kompression geschieht **vor** dem Siegel
mit `gzencode`/`gzdecode`.

> `gzencode` und nicht `gzcompress`: `spur_lib.php` wählt zlib, **weil** Python
> und JavaScript die Spur lesen müssen. Hier liest niemand ausser PHP — ohne
> den Serverschlüssel kommt ohnehin keiner an den Inhalt. Der gzip-Rahmen
> bringt dafür eine CRC mit, an der ein beschädigter Teil auffällt, statt halb
> entpackt zu werden.

**Gemessen** am Referenzkonto (83 Einsätze, 150 690 Byte Klartext in den
Teilen):

| | Paketgrösse | gegen Fassung 2 |
|---|--:|--:|
| Fassung 2 — JSON, vom ZIP gepackt | 33 281 Byte | — |
| Siegel **ohne** gzip-Vorstufe | 201 390 Byte | **+505 %** |
| **gzip, dann Siegel** (Fassung 3) | 45 290 Byte | +36 % |

Die verbleibenden 36 Prozent sind der **base64-Rahmen** von `edsk1:` und nicht
der Packlauf: Ein Siegel ist Text, damit es durch jede Stelle passt, die Text
erwartet, und das kostet ein Drittel. Die ältere Zahl „11,42 MB statt 94,28 MB
am 5000er-Bestand" vergleicht Fassung 2 gegen Fassung 1 und bleibt davon
unberührt.

Der Aufbau der Teile ist der der Containerfassung 4 (Abschnitt 1) — und
`pat_blob` bleibt darin Chiffretext, unabhängig vom Siegel darüber. Die `spur_ref` ist wie dort
der **Index des Eintrags über das ganze Backup** (erst Einsätze, dann
Ruhesegmente).

```jsonc
// manifest.json
{
  "format":      "nadoku-adminsicherung",
  "version":     3,
  "erzeugt":     "2026-09-01T04:53:17Z",
  "web_version": "12.0.0",
  "konto":  { "account_key": "…16 Hexziffern…", "email": "…", "name": "…" },
  "schluessel": { "pat_wrap_rc": "…", "pat_key_check": "…",
                  "kp_privat": "edk2:…" },   // seit Web 22.5.0 (bis Web 24 `edk1:`), s. unten
  "umfang": { "einsaetze": 42, "diensttage": 12, "ruhezeiten": 3,
              "papierkorb": { "einsaetze": 5, "diensttage": 1, "ruhezeiten": 5 } },
  "nutzlast":      13,         // Fassung des Kerns, s. Abschnitt 2 (EDBAK_NUTZLAST)
  "eintraege":     45,         // Einsätze und Ruhesegmente zusammen
  "eintragsteile": 1,
  "spurteile":     1,
  "spuren":        40,
  "punkte":        12345,
  "geschuetzte":   38,         // s. unten
  "ortsdaten_verschlossen": 61, // seit Web 22.5.0: Einsatzhüllen und Spuren aus Stücken
  "teile":     ["kopf.json", "eintraege/0001.json", "spuren/0001.json"],
  "abgelehnt": []              // Spuren, die der Server nicht kodieren konnte
}
```

**`geschuetzte` ist keine Zierde.** Es zählt die Einsätze, deren `pat_blob`
gesetzt ist. `edbak_paket_hat_geschuetzte()` sah bis Web 11.1.1 in die
Einsatzliste des Pakets; im gefensterten Kern steht sie dort nicht mehr. Ohne
die Zahl hätte die Funktion still `false` geliefert und damit die Sperre aus
E20 ausgehebelt: Ein Paket mit unlesbaren Angaben wäre als „direkt
einspielbar" durchgegangen. **Fehlt das Feld** in einem Fassung-2-Paket, wird
vorsichtig entschieden — der teurere Weg ist hier der sichere.

**Verschlossene Ortsdaten (seit Web 22.5.0, S11-06c).** Der Kern trägt die
Einsatzhülle als `ort_huelle` (Base64), und die Spurteile tragen die Stücke,
wie sie liegen — der Server kann beides nicht öffnen und muss es nicht. Ist
eine Spur zu groß für einen Eintrag, stehen mehrere mit derselben `spur_ref`
im Teil, die folgenden mit `fortsetzung` (bis Web 22.7.0 ebenso bei einer
Spur aus Altbestand **und** Stücken). Hülle und Stücke sind an
das **Schlüsselpaar des Kontos** gebunden; deshalb:

- **`ortsdaten_verschlossen`** zählt Einsätze mit Hülle und Spuren mit
  Stücken, und `edbak_paket_hat_geschuetzte()` nimmt die Zahl mit. Ein Paket,
  das sie trägt, geht nie direkt in ein **anderes** Konto (E20), sondern über
  den Freigabeweg.
- **`schluessel.kp_privat`** ist der private Teil des Paars, verschlüsselt
  unter dem Inhaltsschlüssel — derselbe Chiffretext wie `users.kp_privat`. Auf
  dem Freigabeweg öffnet ihn der Browser des Zielkontos mit dem, was
  `pat_wrap_rc` hergibt, öffnet damit Hüllen und Stücke und verschließt sie für
  das eigene Paar neu. Der Server sieht dabei nichts, was er nicht schon hat.
- **Der direkte Weg ins selbe Konto** lässt Hüllen und Stücke, wie sie sind
  (`edbak_paket_einspielen()`, seit Web 23 über `'browser'`, E-S11-84). Bis
  Web 22.7.0 verschloss er dazu den Klartext eines älteren Pakets — Orte,
  Reanimation, SPUR1 — selbst (E-S11-57); seit Web 23 nimmt er ein solches
  Paket nicht mehr an. Hat das Konto kein Paar, wird abgewiesen, bevor etwas
  geschrieben ist.

**Eingespielt wird nur ein Paket der Fassung 3 (ZIP)** (bis Web 24.12.1 auch
Fassung 2), über
`edbak_paket_einspielen()` bzw. `edbak_paket_zurueckspielen()`. Ein Kern darf
nie an `edbak_restore()` am Stück gehen: Er trägt die Punkte in eigenen
Teilen, und das Ergebnis wäre jeder Einsatz und **keine einzige Spur** —
genau dieser Fall ist einmal eingetreten (F-S2-E, 91 208 Punkte). Bis
Web 22.7.0 las `edbak_paket_lesen()` dafür ein Paket der Fassung 1 am Stück;
mit ihr ist der Weg gegangen.

**Die Ablage kennt zwei weitere Dinge**, die keine Pakete sind und trotzdem
Platz belegen: `konto.json` (Begleitdatei, s. unten) und Reste abgebrochener
Läufe — ein Bauordner `.bau-<8 Hex>/` oder eine `<paket>.zip.tmp`. Die
Speichergrenze (Abschnitt 5b) zählt sie **mit**; die Ordnerlöschung räumt sie
**mit**.

### 5a. Konto-Backup, Fassung 1 (Web 5.9.0 bis 11.1.1)

Wird **nicht mehr geschrieben und seit Web 23 nicht mehr eingespielt**
(S11-12; Freigabe `409 fassung_alt`); die Liste zeigt seinen Kopf noch, und
der erste Lauf nach dem Umstieg entfernt es (Entscheidung vom 31.08.2026). Eine einzige JSON-Datei
`<zeitstempel>_<8 Hexziffern>.json`:

```json
{
  "format":      "einsatzdoku-adminsicherung",
  "version":     1,
  "erzeugt":     "2026-08-16T18:22:31Z",
  "web_version": "5.9.0",
  "konto":  { "account_key": "…16 Hexziffern…",
              "email": "…", "name": "…" },
  "schluessel": { "pat_wrap_rc": "…", "pat_key_check": "…" },
  "umfang": { "einsaetze": 42, "diensttage": 12, "ruhezeiten": 3,
              "papierkorb": { "einsaetze": 5, "diensttage": 1,
                              "ruhezeiten": 5 } },
  "daten":  { … das innere JSON aus Abschnitt 2, Nutzlast 7 … }
}
```

**`umfang.papierkorb` seit S1**, additiv — die Paketversion blieb deshalb 1.
Die drei Zahlen darüber zählen den Papierkorb **mit**; ohne den Unterblock
wäre aus „42 Einsätze" nicht zu erkennen, dass fünf davon gelöscht sind. Bei
Backups aus der Zeit davor fehlt der Block, und die Anzeige lässt ihn dann
**weg** statt eine Null zu zeigen: „nicht erhoben" ist etwas anderes als
„nichts drin".

**Der Kopf lässt sich hier nicht getrennt lesen** — Umschlag und Bestand
liegen in derselben Struktur. `edbak_paket_kopf_lesen()` muss die ganze Datei
öffnen und `daten` danach wegwerfen. Das ist einer der Gründe, aus denen
Fassung 1 nicht bleibt.

### 5b. Speichergrenze und Warnschwellen (seit Web 12.0.0)

`server/sicherungen/` hat eine Grenze — Vorgabe **2 GB**, im Adminbereich
einstellbar (`app_state.adminbackup_grenze_gb`). **Ist sie erreicht, wird
abgelehnt mit Meldung; es wird nie still verdrängt** (E-S2-14). Geprüft wird
**vor** dem Bau: Beim 5000er-Konto kostet er 14 Sekunden, und die erst
auszugeben und das Ergebnis dann wegzuwerfen wäre bei „Alle sichern" derselbe
Preis je Konto.

**Gezählt wird das ganze Verzeichnis**, nicht nur die Pakete — es füllt sich
auch mit Begleitdateien und Resten. Was nicht in Paketen steckt, wird getrennt
ausgewiesen, damit ein auffälliger Rest auffällt statt in einer Summe
unterzugehen.

**Warnschwellen** in Prozent, Vorgabe `70, 90`
(`app_state.adminbackup_schwellen`). Je überschrittener Schwelle geht
**einmal** eine Meldung an die Admin-Adressen; die Marke wird **nach**
erfolgreichem Versand gesetzt, nicht davor — scheitert er, käme die Warnung
sonst nie. Fällt der Verbrauch wieder unter eine Schwelle, wird sie vergessen
und beim nächsten Überschreiten erneut gemeldet. **Ohne eingerichtetes SMTP**
(`smtp_eingerichtet()`) wird gar nicht erst versucht; stattdessen steht ein
dauerhafter Hinweis im Adminbereich.

### 5c. Der Auftrag „Alle sichern" (seit Web 12.0.0)

Er läuft in Schüben: von der Schaltfläche, solange die Anfrage Zeit hat, und
vom Wartungsjob `adminbackup` weiter. Der Merkzettel steht in
`app_state.adminbackup_auftrag` und ist **ein Zeiger, keine Liste**:

```json
{"cur":137,"ges":31,"gut":12,"feh":0,"seit":"2026-09-01T05:00:00Z"}
```

`cur` ist die zuletzt gesicherte `users.id`; gearbeitet wird in der
Reihenfolge der Kennung. **Warum ein Zeiger:** `app_state.v` ist
`varchar(190)`. Die erste Fassung legte die Kennungen aller offenen Konten
hinein — bei 31 Konten schon 350 Zeichen; das INSERT scheiterte, und weil
`edbak_marke_setzen()` jeden Fehler schluckte, meldete die Schaltfläche „0 von
0 Konten gesichert". Beides ist behoben: Der Zeiger passt immer, und die
Marke sagt jetzt, wenn sie nicht schreiben konnte.

**Was damit wegfällt:** „ältestes Backup zuerst". Das war ohnehin keine
Reihenfolge, sondern ein Ersatz für den fehlenden Merkzettel — gerechnet
wurde in *Tagen*, und bei Gleichstand war sie beliebig. Zugesagt ist jetzt
etwas Belastbareres: **jedes Konto genau einmal**, und ein Abbruch verliert
höchstens das laufende.

**Automatisch entsteht nichts.** Der Job arbeitet nur auf Auftrag; nächtliche
Backups je Konto sind ausdrücklich abgelehnt (E-S2-19) — sie bräuchten den
Inhaltsschlüssel, und den hat der Server nicht.

**`daten` ist unverändert das Backup-JSON** — mit einem Unterschied zur
`.edbak`-Datei: Dort ersetzt der Browser `pat_blob` vor dem Versiegeln durch
Klartext. Hier bleibt der **Chiffretext** stehen, genau wie in der Datenbank.
Der Server sieht also nie etwas, was er nicht ohnehin sieht.

**`schluessel` ist der Grund, warum das Format überhaupt existiert.**
`pat_wrap_rc` enthält den Inhaltsschlüssel, verpackt mit dem
Wiederherstellungsschlüssel — und bleibt bei Passwortwechseln unberührt, ist
also über die Lebensdauer des Kontos stabil. Ohne diesen Wert liesse sich das
Paket nur in dasselbe Konto zurückspielen; der Hauptanwendungsfall ist aber das
neu aufgesetzte Konto, und dort ist er der einzige Weg vom
Wiederherstellungsschlüssel zum alten Inhaltsschlüssel.

`pat_key_check` ist die Prüfsumme des Inhaltsschlüssels und darf `null` sein
(Konten aus der Zeit vor Web 4.0.0). `pat_wrap_rc` darf ebenfalls `null` sein —
bei Konten, die zwischen Einladung und erster Passwortvergabe gesichert wurden.
Sie haben dann auch keine geschützten Angaben.

**`konto.json` im selben Ordner** ist Begleitdatei und Verzeichnis in einem:

```json
{
  "account_key":      "…",
  "email":            "…",
  "name":             "…",
  "letzte_sicherung": "2026-08-16T18:22:31Z",
  "sicherungen":      [ { "datei": "…", "erzeugt": "…", "umfang": { … },
                          "kennung": "nadoku-adminsicherung" } ],
  "freigabe":         { "datei": "…", "ziel_user": 7,
                        "erstellt": "…", "eingeloest": null }
}
```

Sie hält Name und Adresse fest, **damit die Zuordnung eine Kontolöschung
überlebt** — genau dafür gibt es den Abschnitt „verwaiste Backups" in der
Übersicht. Die Liste der Pakete entsteht bei der Anzeige trotzdem aus dem
Verzeichnis und nicht aus dieser Datei: Ein Eintrag ohne Datei darf kein
Backup vortäuschen, und eine vorhandene Datei darf nicht unsichtbar bleiben,
weil sie hier fehlt. **`kennung`** (seit Web 28.0.0) sagt, ob ein Paket für den
Stand „aktuell" zählt, ohne es zu öffnen (`edbak_eintrag_verwendbar()`); ein
Eintrag ohne sie ist älter, und ein Konto, das nur solche hat, gilt als
überfällig. Ist `konto.json` unlesbar, wird der Ordner mit Hinweis
aufgeführt statt übergangen.

---

## 6. Komplett-Backup der Installation (`.edk`, EDKOMP1, seit Web 12.2.0)

Die Abschnitte 1 bis 5 beschreiben das Backup **eines Kontos**. Dieser
Abschnitt beschreibt das Backup der **Installation**: jede Tabelle der
Datenbank als SQL-Dump. Sie ist ein anderes Ding mit einem anderen Zweck —
„der Webspace ist weg" statt „jemand hat sich vertan" — und hat deshalb ein
eigenes Format. Beschlossen in E-S2-19 bis E-S2-21, gebaut in S2/AP8.

**Nicht enthalten: `config.php`.** Sie trägt das Datenbankpasswort und den
Serverschlüssel — also genau das, womit sich diese Datei öffnen lässt. Sie
gehört ins getrennt aufbewahrte Wiederanlaufpaket
(`docs/Betreiberhandbuch.md`, „Das Wiederanlaufpaket").

**Das Schlüsselpaar des Rückwegs reist hier mit, und nur hier** (seit Web
20.43.0, Konzept RW, E-RW-09): `users.rw_oeffentlich`, `rw_privat` und
`rw_seit` sind Spalten von `users` und stehen damit im Dump wie jede andere.
Das Konto-Backup (Abschnitte 1 bis 5) und die Freigabe tragen sie **nicht** —
beide dienen dem Einspielen in ein anderes Konto, dessen Paar an seinem
eigenen Inhaltsschlüssel hängt.

**Ebenso das Schlüsselpaar des Kontos** (seit Web 22.0.0, S11-03):
`users.kp_oeffentlich`, `kp_privat` und `kp_seit` stehen im Dump wie jede
Spalte; Konto-Backup und Freigabe tragen sie nicht, aus demselben Grund.
**`kp_oeffentlich` ist mit dem Serverschlüssel versiegelt**, an die
Kontonummer gebunden: Ein Stand geht nur auf einer Anlage mit demselben
Serverschlüssel und denselben Kontonummern wieder auf — mit dem
Wiederanlaufpaket also. Auf einer Anlage mit anderem Serverschlüssel gibt
der Server den Schlüssel nicht aus (`KP_STAND` `'siegel'`, Reiter System),
wie das Geheimnis des Zweitfaktors.

### 6.1 Drei Schichten

    1. SQL-Text     ein Statement je Zeile, INSERT-Stapel bis 1 MB
    2. gzip         je Häppchen ein eigenes gzip-Glied
    3. EDKOMP1      AES-256-GCM je 256-KB-Block

Die zweite Schicht ist eine Folge der dritten Bedingung von E-S2-20 („nie als
Array am Stück"): Der Dump entsteht in Häppchen über mehrere Anfragen, und ein
`deflate`-Zustand lässt sich zwischen zwei Anfragen nicht aufbewahren.
Aneinandergehängte gzip-Glieder sind gültiges gzip — aber nicht jedes Werkzeug
liest sie. Nachgemessen an einer Datei aus **15 Gliedern**
(122 469 394 Byte entpackt):

| | liest | |
|---|---|---|
| `gunzip` / `zcat` | alles | |
| PHP `gzopen()` + `gzread()` | alles | 122 469 394 |
| PHP `gzdecode()` | **nur das erste Glied** | 13 573 234 (11 %) |
| PHP `inflate_add()` | **nur das erste Glied** | 13 573 234 |
| Python `gzip.open()` | alles | 122 469 394 |
| Python `gzip.decompress()` | alles | 122 469 394 |

Die beiden PHP-Wege, die abschneiden, tun es **ohne Fehlermeldung** — heraus
kommt eine Datei, die aussieht wie eine ganze. In der Anwendung wird deshalb
ausschliesslich `gzopen()`/`gzread()` benutzt.

### 6.2 Aufbau der `.edk`-Datei

    Offset  Länge  Inhalt
    0       8      "EDKOMP1\n"
    8       n      Kopfzeile als JSON, danach "\n" (kein \n innerhalb)
    …              je Block:
                     4 Byte  Länge N der Chiffre, big endian (max. 262144)
                    12 Byte  Nonce
                    16 Byte  Prüfsumme (GCM-Tag)
                     N Byte  Chiffre

Der Dateiname ist `JJJJ-MM-TTTHH-MM-SSZ_<8 Hexzeichen>.edk` — Zeitpunkt (UTC,
sortierbar) plus 32 Bit Zufall. Der Zufall ist die zweite Schranke gegen einen
Abruf über den Browser; die erste ist `sicherungen/.htaccess`.

### 6.3 Die Kopfzeile

```json
{
  "art":       "komplett",
  "fassung":   1,
  "erzeugt":   "2026-09-01T09:24:16Z",
  "web":       "12.2.0",
  "migration": "2026_09_01_sicherungsziele",
  "tabellen":  34,
  "zeilen":    1121802,
  "roh":       45798320,
  "block":     262144,
  "kdf":       null,
  "kennung":   "04ab5524"
}
```

`kdf: null` heisst **Serverschlüssel** aus `config.php`. **`kennung`** (seit
Web 21.12.0, F-SR-11) ist dessen Kennung — die ersten acht Hexzeichen von
SHA-256 über den Schlüssel, dieselbe wie auf dem Schlüsselblatt. Sie steht
nur bei `kdf: null`; ältere Stände haben sie nicht. Über die Bindung (6.4)
hängt sie an jedem Block: Wer sie ändert, macht die Datei unlesbar. Sie
**sagt**, welcher Schlüssel es war; ob er es **ist**, zeigt erst der erste
Block. Die Anwendung versucht erst den heutigen, dann — während eines
Wechsels — den bisherigen (`komp_serverschluessel_fuer()`); **umgehüllt
wird ein Stand nie** (E-SR-21). Nach dem Wechsel öffnet einen Stand von
vorher nur der Wert vom bisherigen Blatt. **Kopf und Blöcke hängen an
EINEM Schlüssel:** Wechselt er, während ein Stand versiegelt wird, beginnt
die Versiegelung seit Web 21.12.1 mit neuem Kopf von vorn
(`komp_kopf_angleichen()`); bis dahin konnten die ersten Blöcke unter dem
bisherigen, die übrigen unter dem neuen liegen. Für die Fassung mit
Passphrase steht dort stattdessen:

```json
"kdf": { "art": "pbkdf2", "hash": "sha256", "iter": 320000, "salz": "<32 Hexzeichen>" }
```

`roh` ist die Grösse des gepackten Klartexts (Schicht 2), nicht die des SQL.

### 6.4 Die Zusatzdaten binden Reihenfolge, Ende und Kopf

Je Block:

    edkomp1|<SHA-256 von "EDKOMP1\n" + Kopfzeile + "\n">|<Index>|<0 oder 1>

Die letzte Stelle ist 1 für den **letzten** Block und sonst 0. Alle drei
Bestandteile sind nötig:

* **Ohne den Index** liessen sich zwei Blöcke vertauschen, und die Prüfsumme
  jedes einzelnen bliebe richtig.
* **Ohne die Endemarkierung** liesse sich die Datei hinten abschneiden, und
  was übrig bleibt, wäre ein gültiges, kürzeres Backup. Nachgemessen: Eine
  an einer Blockgrenze um zehn Blöcke gekürzte Datei bricht beim Öffnen ab.
* **Ohne die Bindung an den Kopf** liesse sich der Kopf austauschen — etwa
  „mit Passphrase" gegen „mit Serverschlüssel". So macht jede Änderung daran
  jeden Block unlesbar.

Der Leser bestimmt „letzter Block" aus der Dateiposition, nicht aus einer
Angabe im Kopf. Dadurch fällt jedes Abschneiden auf, egal wo.

### 6.5 Der SQL-Text darin

* **Ein Statement je Zeile.** Damit lässt sich die Datei zeilenweise
  abarbeiten — ohne SQL-Zerleger. Kein Literal enthält je einen echten
  Zeilenumbruch (`\n`, `\r`, `\0`, `\x1a`, `'`, `"`, `\` werden abgebildet).
* **INSERT-Stapel bis 1 MB**, mit ausdrücklicher Spaltenliste.
* **Binärspalten hexadezimal** (`0x…`), eine leere als `''` — `0x` ohne
  Ziffern wäre kein gültiges Literal.
* **Tabellen in einspielbarer Reihenfolge** (topologisch nach
  Fremdschlüsseln); `SET FOREIGN_KEY_CHECKS = 0` steht daneben als Gürtel.
* **Kopfkommentare** mit Web-Version, Migrationsstand, Zeitpunkt,
  Datenbankserver und Tabellenzahl — dazu die Zeilen „NICHT ENTHALTEN:
  config.php" und seit Web 20.39.0 „OHNE ZEILEN: …" (6.9).
* **Eine Endmarke** am Schluss: `-- EDKOMP-ENDE <n> Zeilen in <m> Tabellen`.
  Sie ist der Beleg, dass die Datei nicht mitten im Erzeugen abgebrochen ist.
  Ein `mysqldump` hat sie nicht; der Rückweg verlangt sie deshalb nur bei
  Dateien, die sich im Kopf als eigene ausweisen.

### 6.6 Von Hand öffnen (Python)

```python
import hashlib, json, struct, gzip, sys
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
        letzte = pos >= len(roh)
        aad = f"edkomp1|{bindung}|{i}|{1 if letzte else 0}".encode()
        aus += aes.decrypt(nonce, chiffre + tag, aad)           # Tag hinten anhängen
        i += 1
    return aus                    # das gepackte gzip, noch nicht entpackt

open('/tmp/dump.sql.gz', 'wb').write(oeffnen(sys.argv[1], schluessel_hex=sys.argv[2]))
# danach:  gunzip -c /tmp/dump.sql.gz > /tmp/dump.sql
#      oder in Python:  gzip.decompress(daten)  bzw.  gzip.open(...)
```

**Gefahren und nachgemessen** (Web 12.2.0, cryptography 50.0.1, Python 3.13):
Die Datei mit dem Serverschlüssel und dieselbe Datei unter einer Passphrase
ergeben denselben Klartext, und der ist byteweise der, den PHP herausgibt.

Python entpackt beide Wege vollständig — `gzip.decompress()` genauso wie
`gzip.open()`; die Mehrgliedrigkeit ist hier **kein** Stolperstein. Sie ist
einer in PHP: Dort sehen `gzdecode()` und `inflate_add()` nur das erste Glied,
und zwar stillschweigend (Tabelle in 6.1).

### 6.7 Der Weg zurück

Drei Wege spielen dieselbe Datei ein:

1. **`mysql`** (oder phpMyAdmin) mit der unverschlüsselt heruntergeladenen
   Fassung: `mysql -u… -p… DATENBANK < dump.sql`.
2. **`wiederherstellen.php`** der Anwendung — nur bei leerer Datenbank, mit
   Nachweisdatei, liest aus `sicherungen/eingang/`, arbeitet in Durchgängen.
3. **Von Hand** über Abschnitt 6.6 und dann Weg 1.

Nach jedem davon gehört der **Migrationslauf** (`update.php`), wenn der Dump
aus einer älteren Fassung stammt. Das Betreiberhandbuch (`docs/Betreiberhandbuch.md`)
führt die ganze Reihenfolge auf.

### 6.8 Die Rolle im Dump (seit Web 15.0.0)

Der Dump enthält die ganze Tabelle `users`, also auch `role`. Ein Stand aus
der Zeit **vor Web 15.0.0** bringt deshalb das alte zweiwertige
`ENUM('user','admin')` und lauter `admin` zurück — die Rolle `betreiberin` gab
es dort noch nicht.

**Das ist gültig und sperrt niemanden aus.** Ein Admin darf verwalten
(`rolle_darf_verwalten()` ist für ihn wahr), kommt also an `update.php` und
kann den Migrationslauf starten. Angehoben wird beim Einspielen **nichts**:
Der Dump wird so eingespielt, wie er ist, und die Migration
`2026_09_05_rolle_betreiberin` erledigt danach genau das, was sie beim ersten
Mal erledigt hat — ENUM erweitern, alle Admins zu BetreiberInnen machen. Sie
läuft erneut, weil sie am ENUM erkennt, dass sie in dieser Datenbank noch
nicht gelaufen ist.

Bis dahin hat die Installation **keine BetreiberIn** und damit keinen Zugang
zum Bereich Betrieb. Deshalb steht der Migrationslauf im Wiederherstellungsweg
an zweiter Stelle, direkt nach dem Anmelden.

**Ein `.edbak` trägt keine Rolle** — weder das Backup, das eine NutzerIn sich
selbst herunterlädt, noch das Konto-Backup der Verwaltung. Es ist die Datei
*einer* NutzerIn und sagt nichts darüber, was sie darf. Wer es in ein anderes
Konto einspielt, ändert dessen Rolle nicht; das ist Absicht und war nie
anders.

### 6.9 Zwei Tabellen ohne Zeilen (seit Web 20.39.0)

`sicherheit_ereignisse` und `rate_limits` stehen mit **Schema, aber ohne
Zeilen** im Dump (P5c/AP2, E-P5c-57, F-P5c-20). Beide führen IP-Adressen —
die erste auch E-Mail-Adressen — und verfallen bewusst nach 30 Tagen bzw.
von selbst (E-P5a-09); ein Komplett-Stand liegt länger und geht außer Haus.

Im Dump steht an der Stelle der Zeilen ein Kommentar mit dem Grund:

```
-- `sicherheit_ereignisse`: ohne Zeilen — IP- und E-Mail-Adressen, verfallen nach 30 Tagen (E-P5a-09).
```

und im Kopf eine Zeile `-- OHNE ZEILEN: sicherheit_ereignisse, rate_limits — …`.

**Ganz weglassen ginge nicht:** Nach einem Wiederanlauf aus einem Dump ohne
die Tabellen scheiterte `ratelimit_lib.php` bei der ersten Anmeldung. Mit
Schema und ohne Zeilen beginnt die Installation mit leeren Zählern.
**Der Preis:** Sperren und Sperrereignisse der letzten 30 Tage kommen nicht
zurück; eine laufende Sperre ist nach dem Einspielen aufgehoben.

**Ältere Stände** (vor Web 20.39.0) tragen die Zeilen noch und werden
unverändert eingespielt — die Tabellen verfallen danach wie gewohnt.

### 6.10 Gemerkte Geräte (seit Web 21.8.0)

`vertraute_geraete` reist **mit Zeilen** im Komplett-Stand (Schritt 18,
SR-02). Sie tragen keinen Gerätenamen und keinen Browsertyp, nur den SHA-256
eines Cookies, das Konto und zwei Zeitpunkte — ein Stand, der außer Haus
geht, verrät damit nicht, womit sich jemand anmeldet. **Nach einem
Wiederanlauf auf derselben Adresse** gelten die Zeilen weiter, solange ihre
Dauer läuft (sie wird beim Prüfen aus der Einstellung der Anlage gerechnet,
nicht aus dem Stand); **auf einer anderen Adresse** schickt kein Browser das
Cookie, und sie verfallen mit dem Aufräumjob. Anders als die zwei Tabellen
in 6.9 halten sie keine IP- oder E-Mail-Adressen, und ihr Fehlen hätte nur
einen Code-Schritt mehr gekostet — ein Grund, sie ohne Zeilen mitzunehmen,
fehlt.

### 6.11 Passkeys (seit Web 21.10.0)

`passkeys` reist **mit Zeilen** im Komplett-Stand (Schritt 18, SR-09) — die
Komplettsicherung nimmt jede Tabelle mit, die nicht in `KOMP_OHNE_ZEILEN`
steht, und für einen Eintrag dort gibt es keinen Grund. Eine Zeile trägt den
**öffentlichen** Schlüssel (SPKI als PEM), seine Kennung (`credential_id`,
Base64url) und deren SHA-256 (`credential_hash`, der eindeutige Schlüssel der
Tabelle), die Adresse, für die er entstand (`rp_id`), den Algorithmus, den
Zähler, die selbst gewählte Bezeichnung und drei Zeitpunkte (angelegt,
zuletzt benutzt, zuletzt wegen des Zählers gewarnt) — `credential_hash`,
`rp_id` und `gewarnt_am` seit Web 21.11.0 (H-SR-08). **Nichts davon meldet
jemanden an:** Der private Teil hat das Gerät nie verlassen; ein Stand, der
außer Haus geht, verrät, dass es einen Passkey gibt, für welche Adresse und
wann er zuletzt benutzt wurde, mehr nicht. Die Zeilen hängen **nicht** am
Serverschlüssel. **Nach einem Wiederanlauf auf derselben Adresse** gelten sie
weiter; **auf einer anderen Adresse** passt die `rp_id` nicht: Die Anmeldung
bietet sie seit Web 21.11.0 gar nicht erst an und fragt nach dem Code
(Abschnitt 4), die Karte „Zweitfaktor" zeigt sie mit der Plakette „andere
Adresse", und sie zählen nicht zur Grenze von zehn (E-SR-48). Bis dahin stand
der Knopf „Mit Passkey bestätigen" auch dort, und der Browser meldete
„abgebrochen". Die Zeilen bleiben stehen, bis die NutzerIn sie entfernt oder
der Zweitfaktor ausgeschaltet wird.

---

## 7. Archiv des Protokolls (seit Web 20.39.0)

*Code: `server/protokoll_archiv_lib.php`; Betrieb und Entscheidungen:
`docs/Technik.md` 10.6.*

Alle 7 Tage (einstellbar 1–31) schreibt der Job `protokoll_archiv` die
Einträge eines abgelaufenen Zeitraums aus allen sieben Reitern der
Protokollseite in ein Archiv. Es liegt 365 Tage (90–1095) auf dem Server und
geht mit dem Versandjob auf die Sicherungsziele.

### 7.1 Name und Ablage

```
sicherungen/protokoll/2026-09-13T22-00-00Z_1a2b3c4d.zip
                      └──── Beginn (UTC) ───┘ └Kennung┘
```

Der **Beginn** ist Mitternacht in der Zeitzone der Anlage, als UTC
geschrieben — dasselbe Zeitstempelmuster wie Kontopakete und Komplett-Stände,
damit `sz_zeit_aus_dateiname()` es liest und der Name zeitlich sortiert. Die
**Kennung** ist die Kennung des Serverschlüssels
(`serverschluessel_kennung()`: die ersten acht Hexzeichen von SHA-256 über
den Schlüssel — dieselbe, die das Schlüsselblatt zeigt). Ein Archiv eines anderen Schlüssels erkennt
die Seite am Namen, ohne es zu öffnen.

**Beim Wechsel des Serverschlüssels** (seit Web 21.12.0, `docs/Technik.md`
9.4) bekommt ein Archiv deshalb einen **neuen Namen**: gleicher Beginn,
neue Kennung. Weil der Name im Zweck jedes Teils steht, wird jeder Teil
unter dem neuen Namen versiegelt; im Manifest ändert sich nur `kennung` —
leere `zeilen` und `gekuerzt` bleiben `{}` (bis Web 21.12.0 wurden sie beim
Umhüllen zu `[]`). Seit Web 21.12.1 wird die neue Datei **im Arbeitsordner
nachgewiesen, dann abgelegt**, erst dann die alte gelöscht; bis dahin wurde
sie abgelegt und danach nachgewiesen. Umgehüllt wird jedes Archiv, dessen
Manifest mit dem bisherigen aufgeht, auch wenn im Namen eine dritte Kennung
steht.
Dem Versand gilt sie als „nur lokal" und geht noch einmal hinaus — auf dem
Ziel liegt dann dasselbe Archiv unter beiden Schlüsseln, jedes unter seinem
Namen.

### 7.2 Aufbau

Ein ZIP, **ungepackt** (die Teile sind versiegelt, und ein Siegel ist
Zufallsrauschen):

| Eintrag | Inhalt |
|---|---|
| `manifest.json.sk` | das Manifest (7.3), versiegelt |
| `<reiter>.<nnnn>.jsonl.sk` | je Reiter ein oder mehr Teile, fortlaufend ab `0001`, je höchstens **1 MB** Klartext, versiegelt |

**Versiegelt** heißt: `sk_versiegeln($klartext, $zweck)` — AES-256-GCM mit
dem Serverschlüssel, Format `edsk1:` (`docs/Technik.md`, Serverschlüssel).
Der **Zweck** ist

```
protokollarchiv|<Name des Archivs>|<Name des Teils ohne .sk>
```

und steht, mit `edsk1|` davor, in den Zusatzdaten von AES-GCM.

Ein umbenanntes Archiv oder ein vertauschter Teil lässt sich deshalb nicht
öffnen. **Warum Teile:** AES-GCM verlangt den Klartext am Stück, und ein Guss
über ein Jahr Sicherheitsereignisse sprengte das Speicherlimit von PHP.

### 7.3 Das Manifest

```json
{
  "format": "nadoku-protokollarchiv",
  "fassung": 1,
  "von": "2026-09-13 22:00:00",
  "bis": "2026-09-20 22:00:00",
  "kennung": "1a2b3c4d",
  "erzeugt": "2026-09-21T03:12:44Z",
  "web": "20.39.0",
  "zeilen": { "verwaltung": 41, "sicherheit": 7, "jobs": 318 },
  "teile": ["jobs.0001.jsonl", "sicherheit.0001.jsonl", "verwaltung.0001.jsonl"],
  "gekuerzt": {},
  "hinweis": "Sicherheit ohne merkmal und wer, E-Mail nur Vorlage, Zustand, Zeit (E-P5c-39)."
}
```

`von` und `bis` sind UTC, `bis` ausschließlich. `teile` nennt die Teile
**ohne** `.sk` — so, wie sie im Zweck stehen. **`gekuerzt`** nennt je Reiter
die Zeilen, die nicht mehr hineinpassten: Ein Archiv hält höchstens
**32 MB** Klartext, und was darüber liegt — praktisch nur ein Angriff, der
Zehntausende Sperren schreibt —, wird nicht archiviert. Ein Reiter ohne
Zeilen im Zeitraum hat keinen Teil.

### 7.4 Eine Zeile

Je Zeile ein JSON-Objekt. **Was hineindarf, hängt am Reiter** (E-P5c-39, -75):

| Reiter | Felder |
|---|---|
| Sicherheit — Sperrereignis | `zeit`, `art`, `topf`, `stufe` — **nicht** `merkmal` (IP oder Adresse) und `wer` |
| Sicherheit — CSP-Bericht | `zeit`, `art` (`csp_bericht`), `richtlinie`, `quelle`, `seite`, `anzahl` |
| E-Mail — aus der Warteschlange | `zeit`, `art` (`mail_…`), `vorlage` |
| alle übrigen (auch Protokolleinträge in E-Mail, Jobs, Ziele) | `zeit`, `art`, `urheber` (Kontonummer, 0 = kein Mensch), `urheber_art`, `betroffen`, `text`, `daten` — **wie gespeichert, samt Adressen im Text** |

`zeit` ist UTC (`JJJJ-MM-TT hh:mm:ss`). Die Zeilen eines Reiters stehen nach
Quelle und darin nach Zeit.

### 7.5 Der Download

Die Seite (Verwaltung → Protokoll → Archiv, nur BetreiberIn) liefert **kein**
versiegeltes Archiv aus, sondern entsiegelt es: ein gewöhnliches, gepacktes
ZIP mit `manifest.json` und je Reiter **einer** `<reiter>.jsonl` (die Teile
hintereinander), Name `protokoll-<JJJJ-MM-TT>.zip`. Das geht nur mit dem
Serverschlüssel, der das Archiv versiegelt hat; ein Archiv eines anderen
Schlüssels lässt sich hier nicht öffnen — dafür ist das Wiederanlaufpaket
mit dem alten `config.php` da.

**Von Hand öffnen:** Jeder Teil ist `edsk1:` gefolgt von Base64 über
Nonce (12 Byte), Tag (16 Byte) und Chiffretext; Schlüssel ist `server_key`
aus `config.php` (32 Byte, hexadezimal), Zusatzdaten
`edsk1|protokollarchiv|<Name>|<Teil>`. Anders als bei den Konto-Backups ist
der Klartext **nicht** gzip-gepackt.

