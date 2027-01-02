# JSON-Vertrag Gerät → Server

**Fassung:** 1.0
**Endpunkte:** `POST https://<host>/ingest.php` (Daten) und
`POST https://<host>/pair.php` (Kopplung)
**Content-Type:** `application/json`

> **Dieses Dokument ist die führende Quelle.** Wer einen neuen Client baut,
> implementiert gegen diesen Text. Weicht ein Client oder der Server davon
> ab, ist das ein Fehler in der Umsetzung; bekannte Abweichungen stehen in
> Abschnitt 0.

> **Geltungsbereich:** der Vertrag zwischen einem aufzeichnenden Gerät und dem
> Server. Geräte sind die Garmin-Uhr („Uhr") und die Android-Handy-App
> („Handy"). Die Wear-OS-Uhr spricht nur mit dem Handy (Abschnitt 8). Die
> JSON-Endpunkte der Weboberfläche (`server/api/*.php`) gehören nicht dazu;
> sie stehen in `Technik.md`, Abschnitt 2.2.

Die Abschnittsnummern sind fest: Server- und Gerätecode verweisen auf sie.
Die Fassung des Vertrags wird nicht übertragen. Ein Client übergeht Felder,
die er nicht kennt.

## 0. Bekannte Abweichungen

Der Server hält jede Regel dieses Dokuments ein. An drei Stellen tun es die
eigenen Clients noch nicht; Daten gehen dabei nicht verloren.

| Regel | Abweichung | Backlog |
|---|---|---|
| `kept_*` anzeigen (5) | Das Handy wertet `kept_ort` nicht aus und meldet eine übergangene Einsatzhülle deshalb nicht | Nr. 600 |
| `rejected` und `kept_*` anzeigen (5) | Die Uhr wertet beides nicht aus und behandelt jedes `ok: true` als vollen Erfolg | Nr. 601 |
| 413: Stück halbieren (5) | Die Uhr sendet dasselbe Stück unverändert wieder. Bei 500 Punkten je Anfrage erreicht sie die Grenze nicht | Nr. 602 |

## 1. Authentifizierung (jede Anfrage)

| Header | Inhalt |
|---|---|
| `X-Device-Id` | Öffentliche Gerätekennung. Nur die Kopplung vergibt sie (1a) |
| `X-Api-Key` | Geheimer Geräteschlüssel. Im Klartext liegt er nur auf dem sendenden Gerät, der Server speichert einen SHA-256 |

Unbekannte Kennung und falscher Schlüssel bekommen dieselbe Antwort,
`401 {"error":"auth"}`, in gleicher Dauer. Sonst verriete der Endpunkt, welche
Kennungen es gibt.

## 1a. Kopplung (`pair.php`)

`pair.php` kennt fünf Anliegen: `start`, `status`, `offenlegen`, `bestaetigen`
(dieser Abschnitt) und `trennen` (1b). Jedes ist ein `POST` mit dem
Pflichtfeld `aktion` im Rumpf.

**Das Gerät zeigt einen Code, das Web nimmt ihn entgegen, das Gerät bestätigt
das Konto.** Der Ablauf:

1. **`start`:** Das Gerät bittet um eine Kopplungssitzung, ohne Kopfzeilen.
   Es bekommt einen Anzeigecode für den Menschen und die Zugangsdaten.
2. **`status`:** Das Gerät fragt nach, ob jemand den Code in sein Konto
   eingegeben hat. Ab hier mit den Kopfzeilen aus Abschnitt 1.
3. **`offenlegen`:** Das Gerät schickt seine Zufallszahl. Danach zeigen
   Gerät und Webseite denselben sechsstelligen Vergleichswert (1a.7).
4. **`bestaetigen`:** Die Person sagt am Gerät Ja oder Nein zum angezeigten
   Konto. Die Kopplung entsteht, wenn das Ja am Gerät **und** „Wert stimmt" im
   Web vorliegen.

Es gibt damit zwei Tore: Ein fremdes Gerät im eigenen Konto scheitert an der
Bestätigungsseite im Web, die Art und Modell zeigt. Das eigene Gerät im
fremden Konto scheitert am Ja auf dem Gerät, das die maskierte Adresse zeigt.

Der Code ist **nur für den Menschen** und weist das Gerät nirgends aus. Die
Zugangsdaten aus Schritt 1 sind bis zum Abschluss **schwebend**: `ingest.php`
weist sie mit `401` ab, und nach zehn Minuten sind sie wertlos.

**Antworten, die jedes Anliegen bekommen kann:**

| Code | Rumpf | Bedeutung |
|---|---|---|
| 400 | `{"error":"aktion","meldung":"Uhr-App aktualisieren"}` | `aktion` fehlt oder ist unbekannt (1a.6) |
| 405 | `{"error":"method"}` | kein `POST`; der Rumpf wird nicht gelesen |
| 429 | `{"error":"zu_viele_versuche","meldung":"…"}` | Ratenschutz. `start` zählt jede Anfrage je Adresse (20 in zehn Minuten), die übrigen Anliegen zählen ihre `401` (10 in zehn Minuten). Die Sperre dauert zehn Minuten. Ohne `Retry-After` |
| 503 | `maintenance`, `ausgelastet` | wie in Abschnitt 5 |

Das Feld `meldung` ist ein Satz für den Menschen. Sein Wortlaut kann sich
ändern; ein Client entscheidet am Feld `error`.

### 1a.1 `start`: Sitzung anlegen

Ohne Kopfzeilen. Kommen welche mit, liest der Server sie nicht.

```json
{ "aktion": "start",
  "geraet": { "art": "uhr", "teil": "006-B4261-00", "br": 390, "ho": 390,
              "touch": true, "fw": [11, 40], "ciq": "5.2.0", "app": "6.0.3" },
  "schluessel": { "spk": "<65 Byte, Base64>", "zusage": "<32 Byte, Base64>" } }
```

- `schluessel` ist **Pflicht** (1a.7).
- `geraet` ist **freiwillig** (1a.4). Eine Kopplung scheitert nie daran; ohne
  Angabe zeigt die Bestätigungsseite „Gerät unbekannt".

Antwort `200`:

```json
{ "code": "AB3K7Q",
  "device_id": "dev-3f9a…",
  "api_key": "8c1e…",
  "frist_s": 600 }
```

| Feld | Bedeutung |
|---|---|
| `code` | sechs Zeichen aus `ABCDEFGHJKLMNPQRSTUVWXYZ23456789` (ohne 0/O und 1/I), ohne Trennzeichen. Das Gerät zeigt zwei Dreiergruppen („AB3 K7Q"); das Web nimmt ihn mit und ohne Leerzeichen oder Bindestrich, groß und klein |
| `device_id` | die künftige Gerätekennung, `dev-` und 32 Hexzeichen |
| `api_key` | der Geräteschlüssel, 48 Hexzeichen. Er wird **genau einmal** übertragen, hier |
| `frist_s` | die volle Gültigkeitsdauer der Sitzung in Sekunden (600) |

Die Frist läuft ab dem Anlegen auf dem Server. Verlässlich ist deshalb
`rest_s` aus `status`. Danach sind Code und Zugangsdaten wertlos.

**`start` ist nicht idempotent:** Jeder Aufruf legt eine neue Sitzung an. Ein
schon gekoppeltes Gerät verliert dadurch nichts.

| Code | Rumpf | Bedeutung / Verhalten des Geräts |
|---|---|---|
| 400 | `{"error":"schluessel","grund":"fehlt"}` | der Block `schluessel` fehlt: Die App ist zu alt |
| 400 | `{"error":"schluessel"}` | der Block hat eine falsche Form: Fehler der App, Wiederholen hilft nicht |
| 429 | `{"error":"zu_viele_sitzungen","meldung":"…"}` | der Server hält gerade die Höchstzahl offener Sitzungen (1000). Das dauert Minuten |
| 500 | `{"error":"server"}` | nichts ist entstanden; das Gerät darf wiederholen |

### 1a.2 `status`: nachfragen

```json
{ "aktion": "status" }
```

Antwort `200`, vier Zustände:

| Rumpf | Bedeutung |
|---|---|
| `{"zustand":"offen","rest_s":540}` | noch hat niemand den Code eingegeben |
| `{"zustand":"beansprucht","konto":"ph***@gen-em.org","rest_s":300,"kontoschluessel":"BBcf…","n_b":"…"}` | ein Konto hat den Code eingegeben. `konto` ist die maskierte Adresse: zwei Zeichen, `***`, die volle Domain, klein geschrieben. Liegt das Ja vor und fehlt noch „Wert stimmt", kommt `"wartet":"browser"` dazu (1a.7) |
| `{"zustand":"abgelehnt","grund":"wert"}` oder `"zusage"` | im Web abgelehnt. Kein Paar ablegen, „Im Web abgelehnt" zeigen |
| `{"zustand":"gekoppelt","kontoschluessel":"BBcf…","huelle":2}` | zu diesen Kopfzeilen gibt es ein Gerät. Das Gerät speichert die Zugangsdaten, falls die Antwort auf das Ja verlorenging, und den Kontoschlüssel (1a.3a). `huelle` siehe 1a.7 |

Die Domain steht voll da, damit ein fremdes Konto auffällt. Die ganze Adresse
gehört nicht auf ein Uhrendisplay. Ein Client zeigt `konto` an, zerlegt es
nicht und speichert es nicht.

Das Gerät fragt **höchstens alle fünf Sekunden** und nie, bevor die vorige
Antwort da ist. Ein Verbindungsfehler, ein 429 oder ein 5xx beendet die
Sitzung nicht.

| Code | Rumpf | Bedeutung / Verhalten des Geräts |
|---|---|---|
| 401 | `{"error":"auth"}` | Kennung unbekannt oder Schlüssel falsch: von vorn beginnen. Eine mit `nein` beendete oder im Web abgebrochene Sitzung ist gelöscht und ergibt ebenfalls 401 |
| 403 | `{"error":"device_disabled"}` | das gekoppelte Gerät ist im Web deaktiviert; kein Kontoschlüssel. Behandlung wie in Abschnitt 5 |
| 403 | `{"error":"konto","grund":"…"}` | das Konto des Geräts ist nicht aktiv, wie in Abschnitt 5 |
| 410 | `{"error":"abgelaufen"}` | die Sitzung ist verfallen: von vorn beginnen |

Die beiden 403 gelten für **jedes** Anliegen mit den Zugangsdaten eines schon
gekoppelten Geräts, auch für `offenlegen`, `bestaetigen` und `trennen`.

### 1a.3 `bestaetigen`: Ja oder Nein

```json
{ "aktion": "bestaetigen", "antwort": "ja" }
```

| Antwort | Bedeutung |
|---|---|
| `200 {"ok":true,"kontoschluessel":"BBcf…","huelle":2}` (nach `ja`) | **Das Gerät existiert jetzt**, die Sitzung ist beendet. Kennung, Schlüssel und Kontoschlüssel dauerhaft speichern. Die KontoinhaberIn bekommt eine E-Mail. Eine Wiederholung bekommt dieselbe Antwort |
| `200 {"ok":true}` (nach `nein`) | die Sitzung samt Zugangsdaten ist gelöscht. `nein` ist in **jedem** Zustand erlaubt, auch nach Fristablauf |
| `202 {"wartet":"browser"}` | das Ja ist vermerkt, „Wert stimmt" fehlt noch. Weiter mit `status` nachfragen |
| `400 {"error":"payload"}` | `antwort` ist weder `ja` noch `nein` |
| `401 {"error":"auth"}` | wie in 1a.2 |
| `409 {"error":"nicht_beansprucht"}` | `ja`, bevor ein Konto den Code eingegeben hat. Die Sitzung bleibt |
| `409 {"error":"zustand"}` | `ja` vor dem Offenlegen (1a.7). Die Sitzung bleibt |
| `409 {"error":"abgelehnt","grund":"wert"}` oder `"zusage"` | im Web abgelehnt |
| `409 {"error":"device_limit","meldung":"…"}` | das Konto hat schon fünf Geräte. **Die Sitzung ist gelöscht**; erst ein Gerät im Web löschen, dann von vorn |
| `410 {"error":"abgelaufen"}` | Frist vorbei, und die Antwort war `ja` |
| `500 {"error":"server"}` | das Anlegen scheiterte. Die Sitzung besteht weiter; das Gerät darf wiederholen |

Gezählt und künstlich verzögert wird nur `401`. 409 und 410 setzen Kennung
und Schlüssel voraus und verraten einem Fremden nichts.

Der Server legt das Gerät an und löscht die Sitzung in **einer** Transaktion.
Ein zweites Ja findet die Sitzung nicht mehr und bekommt `200` vom fertigen
Gerät. Die Kopplung hängt damit an keinem einzelnen Funkpaket.

Zwei Randfälle:

- **`nein` an einem schon gekoppelten Gerät** ändert nichts: `200` wie nach
  `ja`, das Gerät bleibt. Ein Nein, das ein fertiges Gerät löschte, wäre ein
  Trennen ohne Benachrichtigung.
- **`trennen` mit schwebenden Zugangsdaten** wirkt wie `nein`.

### 1a.3a Der Kontoschlüssel

`kontoschluessel` ist der **öffentliche Schlüssel des Kontos**: ein Punkt auf
P-256 als 65 Byte SEC1 (`0x04 ‖ X ‖ Y`, big-endian) in Base64, 88 Zeichen.
Damit verschließt das Gerät Spur, Phasenkoordinaten und Reanimation (3.4).
Öffnen kann nur der Browser des Kontos.

| Wert | Bedeutung / Verhalten des Geräts |
|---|---|
| 88 Zeichen | neben Kennung und Schlüssel speichern |
| `null` | das Konto hat noch kein Schlüsselpaar (es entsteht beim ersten Entsperren im Browser), oder der Server kann es nicht lesen. **Das Gerät sendet nichts**, bis es ihn hat |

**Nachgeholt wird er über `status`** mit den eigenen Zugangsdaten: auf der Uhr
auf Tastendruck, auf dem Handy in jedem Sendelauf. Dieselbe Kennung heißt
dasselbe Konto, der Rückstand geht also an das richtige.

Connect IQ erwartet Schlüssel je Koordinate byte-vertauscht und ohne `0x04`.
Die Uhr rechnet um; auf der Leitung steht immer SEC1.

### 1a.4 Der Block `geraet`: Uhr und Handy

Die Garmin-Uhr kennt ihren Modellnamen nicht und sendet ihre Teilenummer. Das
Handy sendet Hersteller und Modell.

| Feld | Uhr | Handy |
|---|---|---|
| `art` | `"uhr"` | `"handy"` |
| `teil` | Teilenummer (`partNumber`) | `null` |
| `hersteller` | entfällt | `Build.MANUFACTURER` |
| `modell` | entfällt | `Build.MODEL` |
| `br`, `ho` | Displaybreite und -höhe in Pixeln | ebenso |
| `touch` | Touchscreen vorhanden | immer `true` |
| `fw` | Firmware-Stand als Liste (`[11, 40]`) | Android-Fassung (`Build.VERSION.RELEASE`) |
| `ciq` | Fassung von Connect IQ, `major.minor.patch` | entfällt |
| `sdk` | entfällt | API-Stufe (`Build.VERSION.SDK_INT`) |
| `app` | Fassung der Uhr-App | Fassung der Handy-App |

Ein Wert, den das Gerät nicht ermitteln kann, ist `null`. Dauerhafte
Gerätekennungen (`uniqueIdentifier`, `ANDROID_ID`, IMEI, Seriennummer) sendet
kein Client: Für eine Stückzahl braucht es sie nicht.

### 1a.5 Was der Server davon speichert

| Spalte an `devices` | Inhalt |
|---|---|
| `geraet_art` | `uhr`, `handy` oder `sonstiges`; alles andere wird `NULL` |
| `geraet_modell` | aufgelöster Klarname (`Venu 3S`, `Google Pixel 8`) |
| `geraet_teil` | die Rohangabe des Geräts, unverändert |

Die übrigen Felder werden nicht gespeichert. Die Teilenummer löst der Server
über `server/geraetemodelle.php` auf (erzeugt aus den Gerätedateien der
Plattform); kennt die Tabelle sie, gilt auch ihre Geräteart. Die Rohangabe
bleibt stehen, damit ein heute unbekanntes Gerät später auflösbar ist.

Gelesen wird der Block bei `start`, in `devices` übertragen beim Abschluss.
Längen werden gekürzt, Steuerzeichen ersetzt. Ein unbrauchbarer Block ergibt
drei leere Werte und **keinen Fehler**.

### 1a.6 Rumpf ohne bekannte `aktion`

`400 {"error":"aktion","meldung":"Uhr-App aktualisieren"}`. Das trifft einen
Client, der den Ablauf aus 1a nicht kennt. Ist seine Adresse gerade gesperrt,
bekommt er stattdessen 429.

### 1a.7 Der Vergleichswert

Das Gerät erzeugt bei jeder Kopplung ein eigenes P-256-Paar, den
**Geräteschlüssel**. Gerät und Webseite zeigen dieselbe sechsstellige Zahl und
bestätigen damit beide öffentlichen Schlüssel. Die Rechnung steht im Kopf von
`tools/proben/huelle/referenz.py` („DER VERGLEICHSWERT DER KOPPLUNG") und nur
dort. **Der Server rechnet sie nicht nach**; er trägt die Werte und hält die
Reihenfolge. Alle Werte sind Base64 mit Auffüllung.

1. **`start`** trägt
   `"schluessel": {"spk": "<65 Byte SEC1, 0x04 vorn>", "zusage": "<32 Byte>"}`.
2. Die Person tippt den Code. Der Browser zieht **N_b** (16 Byte) erst,
   nachdem er `spk` und `zusage` gesehen hat.
3. **`status`** trägt im Zustand `beansprucht` `kontoschluessel` und `n_b`.
   Das Gerät legt sich auf das **erste** Paar fest; ein anderes in einer
   späteren Antwort ist ein Abbruch.
4. **`offenlegen`**, mit Kopfzeilen: `{"aktion":"offenlegen","n_g":"<16 Byte>"}`.
   Danach rechnet das Gerät den Wert und zeigt ihn mit der maskierten Adresse.

   | Antwort | Bedeutung |
   |---|---|
   | `200 {"ok":true}` | angenommen; auch bei Wiederholung mit demselben `n_g` und nach dem Abschluss |
   | `400 {"error":"payload"}` | `n_g` fehlt oder hat eine falsche Form |
   | `401 {"error":"auth"}` | wie in 1a.2 |
   | `409 {"error":"n_g"}` | ein anderes `n_g` liegt schon vor |
   | `409 {"error":"zustand"}` | noch nicht beansprucht oder schon abgelehnt |
   | `410 {"error":"abgelaufen"}` | Frist vorbei |
5. **`bestaetigen`** mit `ja` zählt erst nach dem Offenlegen (1a.3).

**`"huelle": 2`** steht in den Antworten an ein gekoppeltes Gerät (`status`,
`bestaetigen`), sobald der Browser den Geräteschlüssel nach „Wert stimmt" ins
Gerätebuch eingetragen hat. **Nur dann sendet das Gerät** (3.4). Fehlt das
Feld oder hat das Gerät sein Paar verloren, sendet es nichts und verlangt eine
neue Kopplung.

## 1b. Trennen (`pair.php`)

Das Gerät gibt seine Kopplung zurück, mit den Kopfzeilen aus Abschnitt 1:

```json
{ "aktion": "trennen" }
```

| Antwort | Bedeutung |
|---|---|
| `200 {"ok":true}` | das Gerät ist gelöscht, die KontoinhaberIn bekommt eine E-Mail |
| `401 {"error":"auth"}` | Kennung oder Schlüssel falsch |
| `403 {"error":"device_disabled"}` oder `{"error":"konto",…}` | ein deaktiviertes Gerät oder eines mit nicht aktivem Konto **löscht sich nicht selbst**; gelöscht wird es im Web |
| `500 {"error":"server"}` | das Löschen scheiterte, das Gerät besteht weiter |

**Der Server löscht, er deaktiviert nicht**, weil ein deaktiviertes Gerät
weiter einen der fünf Plätze belegt. Hochgeladene Daten bleiben vollständig.

**Das Gerät trennt sich lokal bei jeder Antwort, auch ohne eine.** Es löscht
seine Zugangsdaten und sagt, wenn der Eintrag im Web noch zu löschen ist.

**Vorher muss der Rückstand leer sein.** Abgeschlossene, nicht gesendete Pakete
gehören dem bisherigen Konto. Die Ausnahme ist ein Gerät, das nicht mehr senden
kann (401, 403 oder Gerätepaar verloren): Es darf trennen, der Rückstand bleibt
an den bisherigen Kontoschlüssel gebunden und geht nur an ein Konto mit
demselben Schlüssel. Pakete, die der Server endgültig abgewiesen hat, sperren
das Trennen nicht und werden dabei verworfen. Während eines Dienstes wird nicht
getrennt.

## 2. Grundprinzipien

- **Zeitstempel:** ISO 8601 in UTC mit `Z` (`2026-07-16T08:31:05Z`).
  Spurstücke nutzen Unix-Sekunden.
- **Idempotenz:** Jeder Einsatz und jedes Ruhesegment trägt eine vom Gerät
  erzeugte `client_ref` (Abschnitt 8). Wiederholtes Senden schadet nicht,
  **auch nicht in falscher Reihenfolge**: Bei `ended_at`, `distance_m` und
  `ascent_m` überschreibt ein Wert, ein `null` lässt stehen. `final` geht nie
  zurück.
- **Inkrementelle Spur:** Punkte tragen fortlaufende Sequenznummern. Der Server
  antwortet mit `next_seq`; ab dort sendet das Gerät weiter, alles davor darf
  es löschen (Abschnitt 5).
- **Diensttag:** `day` (`YYYY-MM-DD`) ist ein **Ortsdatum** zum Sortieren und
  Anzeigen. Zugeordnet wird über `day_ref` (2.1). Die Uhr nimmt den Tag des
  jeweiligen Datensatzes, das Handy den Tag des Dienstbeginns für alle Pakete
  des Dienstes. Beides ist erlaubt, und weil ein Dienst keine Höchstdauer hat,
  ist der Abstand zwischen `day` und den Zeitstempeln nicht begrenzt.
- **Nachzügler:** Ohne Verbindung puffert das Gerät und sendet später
  unverändert nach.
- **Ortsdaten nur verschlossen:** Spur, Koordinate jeder Phase und Reanimation
  verschließt das Gerät vor dem Senden in eine **Gerätehülle** (3.4). Der
  Server prüft Form und Größe; öffnen kann er sie nicht. Ein Paket mit
  Ortsdaten im Klartext weist er **ganz** ab (`400 klartext`).
- **Die Ablage auf dem Server geht das Gerät nichts an.** Spuren werden dort
  zusammengefasst und sechs Monate nach Einsatzende ausgedünnt (`Technik.md`
  7.1). Das Gerät merkt es nur an `next_seq` und `dropped_points`.

### 2.1 Dienstkennung `day_ref`

Optionales Feld in `mission` und `rest_segment`. Das Gerät erzeugt es beim
Dienstbeginn und schickt es mit **allen** Paketen dieses Dienstes unverändert.
Es ist nötig, weil zwei Dienste an einem Kalendertag vorgesehen sind.

| Fall | Verhalten des Servers |
|---|---|
| `day_ref` bekannt | der zugehörige Diensttag |
| `day_ref` unbekannt, Datensatz hängt schon an einem Diensttag | die Kennung wird an **diesen** gebunden |
| `day_ref` unbekannt, Datensatz neu | neuer Diensttag mit dieser Kennung |
| `day_ref` fehlt oder ist unbrauchbar | Zuordnung über Konto und `day` |

**Die Zuordnung ohne `day_ref` bleibt dauerhaft**, damit ein Client ohne
Kennung weiter arbeitet. Liegen auf dem Datum mehrere Diensttage, gilt
der, dessen Zeitraum den Datensatz umschließt, sonst der letzte davor
begonnene, sonst der früheste.

Ein Diensttag kann mehrere Kennungen tragen: Beim Zusammenführen im Web wandern
sie zum Zieltag, spätere Pakete landen dort von selbst.

Ein vom Gerät angelegter Diensttag ist **neutral**. Art, Standort,
Rettungsmittel und Besatzung trägt die Weboberfläche nach.

## 3. Nachricht `mission` (Einsatz)

Gesendet beim **Abschluss** (`final: true`), optional auch zwischendurch
(`final: false`). Der Abschluss ist keine Phase, sondern `final: true` zusammen
mit `ended_at`.

```json
{
  "kind": "mission",
  "client_ref": "m-42-1837704912",
  "day": "2026-07-16",
  "day_ref": "d-41-0938175520",
  "started_at": "2026-07-16T08:31:05Z",
  "ended_at": "2026-07-16T09:12:40Z",
  "distance_m": 148230,
  "ascent_m": 410,
  "final": true,
  "phases": [
    { "phase": 2, "at": "2026-07-16T08:31:05Z" },
    { "phase": 3, "at": "2026-07-16T08:36:22Z" },
    { "phase": 4, "at": "2026-07-16T08:51:02Z" }
  ],
  "ort_huelle": "AiSx3…(Base64, Einsatzhülle, 3.4)…",
  "track": {
    "seq_from": 0,
    "punkte": 2,
    "ts_von": 1784190665,
    "ts_bis": 1784190675,
    "huelle": "AgT9k…(Base64, Spurstück, 3.4)…"
  }
}
```

- **Pflicht** sind `kind`, `client_ref`, `day` und `started_at`. Fehlt eines
  oder ist es unbrauchbar, ist die Nachricht `400 payload`.
- `ended_at` ist `null`, solange `final: false`.
- `phases[]` enthält **alle** bisher gesetzten Phasen mit Nummer und Zeit, kein
  Delta. **Mehrfache Einträge derselben Nummer sind erlaubt** und bleiben
  erhalten: Eine erneut gesetzte Phase ist eine Korrektur. Niemand darf sie
  entdoppeln.
- `ort_huelle` ist die **Einsatzhülle**: die Koordinaten aller Phasen und jede
  Reanimation. Sie ist immer vollständig, und der Server ersetzt sie
  **zusammen mit der Phasenliste** (3.1). Ohne `phases[]` legt er sie nur ab,
  wenn noch keine dasteht.
- `track` ist **ein Spurstück**: Punkt i hat die Sequenznummer `seq_from + i`.
  Ist eine Angabe darin unbrauchbar, ist die ganze Anfrage `400 payload`.
  Ohne `track` ändert sich an der Spur nichts.
- `distance_m` und `ascent_m` rechnet das Gerät fortlaufend. Unbrauchbare Werte
  werden `null`, nicht `0`.

### 3.1 Fehlende und leere Listen

Für `phases[]` und die Einsatzhülle, die mit ihr geht:

| Zustand | Verhalten des Servers |
|---|---|
| Schlüssel **fehlt** | vorhandene Daten bleiben |
| Liste **leer** oder **kürzer** als der vorhandene Stand | vorhandene Daten bleiben; die Antwort nennt es (`kept_phases`, `kept_ort`) |
| Liste **gleich lang oder länger** | ersetzt den vorhandenen Stand |

Eine leere oder zu kurze Liste entsteht eher durch einen Fehler beim Aufbau als
durch Absicht, denn Phasen kommen auf einem Gerät nur hinzu. Gelöscht wird in
der Weboberfläche. Gezählt wird **nach** der Prüfung aus 3.2.

**Die Reanimation zählt der Server nicht**, weil sie in der Hülle steckt.
Ein Gerät schickt sie deshalb nie kürzer: Bei gleich vielen Phasen überschriebe
es sonst die vollständigere Hülle.

### 3.2 Grenzen und Mengen

Ein unbrauchbarer Einzelwert wird **verworfen und in `rejected` genannt**, der
Upload scheitert daran nicht. Ausnahmen sind die Pflichtfelder aus Abschnitt 3
und die Hüllen: Dort ist es `400 payload`.

| Feld | Grenze |
|---|---|
| `phases[].phase` | ganze Zahl 2 bis 9 |
| `phases[]` | höchstens 500 Einträge; der Rest wird verworfen |
| `track.seq_from` | ab 0 |
| `track.punkte` | 1 bis 2000 (Richtwert 500, Abschnitt 6); 0 nur im leeren Schlussstück (3.4) |
| `track.ts_von`, `ts_bis` | ab 0, `ts_bis` nicht vor `ts_von` |
| `track.huelle` | 138 bis 28 146 Byte |
| `ort_huelle` | 138 Byte bis 256 KB |
| in der Einsatzhülle | `lat` −90 bis +90, `lon` −180 bis +180, höchstens 20 Sitzungen zu je 200 Ereignissen. **Geprüft vom Gerät beim Erzeugen und vom Browser beim Öffnen**, nicht vom Server |
| `client_ref`, `day_ref` | höchstens 64 Zeichen. Der Server kürzt längere und nennt es; eine gekürzte Kennung ist nicht mehr sicher eindeutig |
| `day` | `YYYY-MM-DD`, existierender Kalendertag (kein 30. Februar) |
| Zeitstempel | `YYYY-MM-DDThh:mm[:ss]Z`, existierender Kalendertag |
| `distance_m` | 0 bis 100 000 000 |
| `ascent_m` | 0 bis 100 000 |

### 3.3 Reanimationsarten

`ereignisse[].art` in der Einsatzhülle ist eine von neun Arten: `zugang`,
`adrenalin`, `rhythmuskontrolle`, `defibrillation`, `intubation`, `amiodaron`,
`sonographie`, `rosc`, `tod`.

**Der Beginn der Reanimation ist kein Ereignis**, sondern der Beginn der
Sitzung (`rea[].t`). Der Schlüssel `beginn`, den die Weboberfläche für ihre
Anzeige führt, wird nie als Ereignis geschrieben.

Ein Client darf weniger Arten erzeugen, aber keine anderen. Diese Liste ist die
führende; eine neue Art kommt zuerst hierher, dann in `RESUS_LABELS`
(`server/db.php`) und `Const.mc` der Uhr. Das Handy dokumentiert keine
Reanimation.

### 3.4 Die Gerätehülle

Das Format steht im Kopf von `tools/proben/huelle/referenz.py` und nur dort,
samt den Prüfvektoren für Browser, Uhr und Handy. Angenommen wird **nur
Fassung 2** (Kennbyte `0x02`): Kopf mit Absenderkennung, flüchtigem Schlüssel
und IV (90 Byte), AES-256-CBC, HMAC-SHA256. Übertragen wird sie als Base64.

**Der Absender** sind die ersten 8 Byte von
`SHA-256("nadoku-absender-1" ‖ spk)`. Der Server nimmt eine Hülle nur unter der
Kennung des sendenden Geräts an, und nur, wenn dessen Schlüssel bestätigt ist
(1a.7). Fassung 1, eine fremde Kennung oder ein unbestätigter Schlüssel ergeben
`400 payload`.

**Die Bindung** geht in die HMAC ein und steht nicht in der Hülle. Eine Hülle,
die an einen anderen Datensatz gehängt wird, geht dort nicht auf.

| Hülle | Art | Kennung | Platz | Innen |
|---|---|---|---|---|
| Spurstück eines Einsatzes | `spur` | `client_ref` | `<seq_from>:<punkte>` | binär |
| Spurstück eines Ruhesegments | `ruhe` | `client_ref` | `<seq_from>:<punkte>` | binär |
| Einsatzhülle (`ort_huelle`) | `einsatz` | `client_ref` | leer | JSON |

**Spurstück innen:** ein Kopf von 12 Byte (absolute Zeit `ts_von`, Merker, zwei
Nullfelder), dann je Punkt 14 Byte, big-endian: Breite und Länge in 1e-7 Grad
(`int32`), Höhe in ganzen Metern (`int16`; `-32768` heißt keine Höhe), Zeit in
Sekunden ab `ts_von` (`uint32`). Der Merker SCHLUSS steht am letzten Stück
einer abgeschlossenen Aufzeichnung.

**Das leere Schlussstück:** Ist beim Abschluss kein Punkt mehr offen, schickt
das Gerät ein Stück mit `"punkte": 0`, Platz `<seq>:0`, innen nur dem Kopf mit
SCHLUSS, und `ts_von` = `ts_bis` = Sekunde des Abschlusses. Ob es an das letzte
Stück anschließt, prüft der Browser.

**Einsatzhülle innen:** JSON, UTF-8, Schlüssel in dieser Reihenfolge, `t` in
Sekunden ab `start`:

```json
{ "fassung": 2, "z": 1784193160, "start": 1784190665, "schluss": true,
  "phasen": [ { "phase": 4, "t": 1197, "lat": 47.5601, "lon": 10.7002 } ],
  "rea": [ { "t": 1445, "ereignisse": [ { "art": "adrenalin", "t": 1617 } ] } ] }
```

- `phasen[]` steht in der Reihenfolge von `phases[]`. `lat` und `lon` dürfen
  `null` sein.
- `z` ist ein Zähler, der bei jeder Änderung des Inhalts steigt und bei einer
  Wiederholung gleich bleibt. Ein kleinerer als der zuletzt gelesene fällt
  dem Browser auf.

Auch der Browser schreibt Hüllen dieses Formats, etwa beim Speichern eines
Einsatzes. Ein im Web bearbeiteter Einsatz ist gesperrt: Ein Gerät ergänzt dort
nur noch Punkte (Abschnitt 5).

## 4. Nachricht `rest_segment` (Ruhesegment)

Die Aufzeichnung zwischen den Einsätzen: in Abständen während des Dienstes und
am Ende des Segments (Einsatzbeginn oder Dienstende) mit `final: true`.

```json
{
  "kind": "rest_segment",
  "client_ref": "r-43-2094771830",
  "day": "2026-07-16",
  "day_ref": "d-41-0938175520",
  "started_at": "2026-07-16T05:02:11Z",
  "ended_at": null,
  "final": false,
  "track": {
    "seq_from": 240,
    "punkte": 1,
    "ts_von": 1784188931,
    "ts_bis": 1784188931,
    "huelle": "AgSf2…(Base64, Art ruhe)…"
  }
}
```

Es gelten die Regeln aus Abschnitt 3, ohne Strecke, Anstieg, Phasen und
Einsatzhülle.

## 5. Antworten des Servers

**Erfolg (`200`):**

```json
{ "ok": true, "id": 17, "stored_points": 212, "next_seq": 452 }
```

- `id`: Kennung des Datensatzes auf dem Server. `0`, wenn er im Web gelöscht
  ist oder im Papierkorb liegt; das Paket ist dann quittiert und verworfen,
  das Gerät darf seinen Puffer leeren.
- `stored_points`: neu abgelegte Punkte. Bei einer Wiederholung `0`.
- `next_seq`: die nächste erwartete Sequenznummer. **Alles darunter ist
  erledigt**, also gespeichert oder endgültig verworfen. Sie ist mindestens
  `seq_from + punkte`, mit einer Ausnahme: Liegt an derselben Stelle schon ein
  Stück anderer Größe, wird nichts abgelegt, und `next_seq` nennt nur das Ende
  dessen, was liegt. Das Gerät sendet ab dort nach.

Ein Gerät übernimmt `next_seq` **höchstens bis `seq_from + punkte`**. Eine
größere Zahl quittierte Punkte, die der Server nie gesehen hat.

**Felder, die nur bei Anlass erscheinen:**

| Feld | Bedeutung |
|---|---|
| `rejected` | verworfene Einzelwerte, nach Ursache gezählt (`{"phases.phase: ausserhalb von 2…9": 2}`) |
| `kept_phases` | die Phasenliste wurde übergangen: leer oder kürzer (3.1), Einsatz im Web bearbeitet oder Ersetzfenster zu. Wert: Zahl der behaltenen Einträge |
| `kept_ort` | die Einsatzhülle wurde übergangen, aus denselben Gründen oder weil sie ohne `phases[]` kam und schon eine dasteht. Wert immer `1` |
| `kept_points` | Punkte nicht angehängt, weil das Ersetzfenster zu ist. Wert: ihre Anzahl. Sie sind quittiert |
| `kept_meta` | Ende, `final`, Strecke und Anstieg übergangen, weil das Ersetzfenster zu ist. Wert immer `1` |
| `dropped_points` | Punkte zu einer schon ausgedünnten Spur. Quittiert, kein Fehler |
| `cut_points` | Punkte aus einem im Web herausgeschnittenen Zeitraum. Quittiert, kein Fehler |

Ein `ok: true` mit `rejected` oder einem `kept_*` heißt: angekommen, aber
**nicht vollständig übernommen**. Das Gerät zeigt das an. `dropped_points` und
`cut_points` verlangen nichts.

> **Das Ersetzfenster.** Ein bestehender Datensatz lässt sich von seinem Gerät
> nur **72 Stunden** ab dem Augenblick verändern, in dem der Server ihn zum
> ersten Mal gesehen hat. Danach bleibt die Antwort `ok`, übernommen wird
> nichts, und die `kept_*`-Felder sagen es. **Neue** Datensätze werden immer
> angenommen; den Zeitraum eines Diensttags, den der Server vor mehr als 72
> Stunden angelegt hat, schreiben sie nicht mehr fort. Begründung:
> `Technik.md` 8.5.

> **Zeiten, die nicht zum `day` passen,** schreiben den Diensttag nicht fort.
> Geprüft wird, ob `started_at` und `ended_at` zwischen Mitternacht des
> Vortags und dem Ende des 31. Tages nach `day` liegen und ob das Ende nicht
> vor dem Beginn liegt. Der Datensatz entsteht trotzdem mit den gesendeten
> Zeiten; was durchfällt, steht in `rejected`. So wird ein Gerät mit falsch
> gestellter Uhr nicht ausgesperrt.

**Fehler:**

> **Endgültig ist eine Antwort nur mit ihrem `error`-Feld.** 400, 401 und 403
> schickt auch ein Zwischenstück, etwa die Anmeldeseite eines WLANs. Dieselbe
> Zahl ohne das passende Feld heißt „später unverändert erneut".

| Code | Rumpf | Bedeutung / Verhalten des Geräts |
|---|---|---|
| 400 | `{"error":"payload","grund":"…"}` | Nachricht fehlerhaft: **nicht wiederholen**, als abgewiesen merken, mit dem nächsten Paket weitermachen |
| 400 | `{"error":"klartext","grund":"…"}` | Ortsdaten im Klartext: `track.points`, eine Phase mit `lat` oder `lon`, eine Reanimation (`resus_sessions`, `resus`). Behalten und später erneut; nach der Aktualisierung der App geht dasselbe Paket verschlossen hinaus |
| 401 | `{"error":"auth"}` | Gerät gelöscht oder Schlüssel ungültig. Senden **anhalten**, alles behalten, Grund nennen. Der Weg heraus ist eine neue Kopplung |
| 403 | `{"error":"device_disabled"}` | Gerät im Web deaktiviert. Anhalten, alles behalten, Grund nennen. Der Weg heraus ist das Web |
| 403 | `{"error":"konto","grund":"gesperrt"}`, `"wartet"` oder `"unbestaetigt"` | das Konto ist nicht aktiv. Behandlung wie `device_disabled` |
| 405 | `{"error":"method"}` | kein `POST` |
| 413 | `{"error":"too_large"}` | Rumpf über der Grenze aus Abschnitt 6: Stück halbieren und wiederholen |
| 429 | `{"error":"zu_viele_versuche"}` | 30 **fehlgeschlagene** Anmeldungen in 15 Minuten, je Kennung oder bei unbekannter Kennung je Adresse. Alles behalten, später erneut. `Retry-After` nennt die Restzeit, die erste Sperre dauert 15 Minuten. Gelungene Uploads zählen nie |
| 500 | `{"error":"server","kennung":"…"}` | unerwarteter Fehler: später unverändert erneut. Die Kennung führt im Protokoll zur Ursache |
| 503 | `{"error":"maintenance","meldung":"…"}` | Wartung, für längere Zeit und mit Absicht: später unverändert erneut. `Retry-After` 300 |
| 503 | `{"error":"ausgelastet","meldung":"…"}` | die Datenbank nimmt keine Verbindung an, oder ein Gedrängel um eine Sperre hat drei Versuche überdauert: später unverändert erneut. `Retry-After` 5, an den Stundengrenzen des Hosters 300 |
| 507 | `{"error":"kontingent","grund":"…"}` | das Konto ist voll (Einsätze oder Speicher). Alles behalten. Es löst sich nur im Web, dort bleiben Bearbeiten und Löschen frei. Ohne `Retry-After` |

Jeder andere Code, auch jeder andere 5xx, heißt: später unverändert erneut.

**Wie lange die Geräte warten.** Die Uhr kann Kopfzeilen nicht lesen und wartet
feste Zeiten.

| Code | Handy | Uhr |
|---|---|---|
| 429 | `Retry-After`, sonst 15 Minuten; höchstens sechs Stunden | 15 Minuten |
| 503 | `Retry-After`, sonst fünf Minuten; höchstens sechs Stunden | fünf Minuten |
| 507 | eine Stunde | eine Stunde |
| 400 `klartext` | eine Stunde | beim nächsten Anlass |

**Die Frist auf dem Gerät.** Endgültig abgewiesene Pakete räumt das Gerät nach
30 Tagen. Nach der ersten Antwort 401 oder 403 gilt dieselbe Frist für seinen
ganzen Rückstand; vor dem Räumen geht noch ein Sendeversuch hinaus, und eine
angenommene Anfrage hebt die Frist auf.

**Reihenfolge der Prüfung in `ingest.php`:** 503 Wartung, 405, 413, 429, 401,
403 Gerät, 403 Konto, 507, 400. Ein volles Konto bekommt also 507, auch wenn
das Paket fehlerhaft ist.

## 6. Stückgrößen

- Richtwert: **höchstens 500 Punkte je Anfrage**. Größere Bestände gehen in
  mehreren Anfragen hinaus, `seq_from` fortlaufend.
- Obergrenze des Servers: 2000 Punkte je Anfrage (sonst `400 payload`) und
  512 KB Rumpf (sonst `413`; einstellbar als `app.max_body_bytes`).

## 7. Phasennummern

`1` Frei · `2` Alarmierung · `3` Ausrücken · `4` Ankunft Einsatzort ·
`5` Ankunft PatientIn · `6` Transportbeginn · `7` Ankunft Klinik ·
`8` Übergabezeit · `9` Endzeit des Einsatzes.

**Übertragen werden nur die Nummern 2 bis 9**, keine Beschriftungen. Phase 1
ist ein Anzeigezustand des Geräts. Eine Phase 10 gibt es nicht.

## 8. Format der Client-Kennung (`client_ref`)

Die Kennung benennt einen Einsatz oder ein Ruhesegment eindeutig **je Gerät**
und ist damit der Anker der Idempotenz. An ihrem **Präfix hängt Verhalten**.

| Präfix | Erzeuger | Bedeutung | Herkunft (`origin`) |
|---|---|---|---|
| `m-` | Garmin-Uhr | Einsatz | `watch` |
| `r-` | Garmin-Uhr | Ruhesegment | keine |
| `d-` | Garmin-Uhr | Dienst (`day_ref`, 2.1) | keine |
| `am-` | Handy | Einsatz | `android` |
| `ar-` | Handy | Ruhesegment | keine |
| `ad-` | Handy | Dienst | keine |
| `wm-` | Wear-OS-Uhr | Einsatz, dort begonnen, vom Handy gesendet | `wear` |
| `man-` | Einsatzformular | von Hand angelegt | `manual` |
| `imp-` | Import | aus einer Datei übernommen | `import` |
| `cut-` | Schneiden im Web | aus einem Ruhesegment herausgeschnitten | `schnitt` |
| `bak-` | Wiedereinspielen | Datensatz aus einem Backup ohne eigene Kennung | aus dem Backup, sonst `watch` |

Regeln:

- höchstens 64 Zeichen, keine Leerzeichen
- je Gerät eindeutig und über die Lebensdauer des Datensatzes unveränderlich
- **kein Zeitstempel:** Uhr und Handy bilden sie aus Präfix, einem fortlaufenden
  Zähler im Gerätespeicher und einem Zufallsanteil (`m-42-1837704912`). Der
  Zähler übersteht Neustarts und Zeitsprünge. Eine Kennung aus der Uhrzeit
  könnte sich wiederholen und träfe dann einen fremden alten Datensatz.
- Der Server prüft weder Format noch Präfix.

**Beim endgültigen Löschen** kommt die Kennung auf eine Sperrliste, damit ein
Gerät mit gepufferten Daten den Datensatz nicht wieder anlegt. Für `man-` gilt
das nicht, dort liefert kein Gerät nach.

**Die Wear-OS-Uhr ist kein eigener Client.** Sie kennt weder Serveradresse noch
Schlüssel und schickt ihre Ereignisse an das Handy. `wm-` sagt, wo der Einsatz
begonnen wurde, nicht, wer ihn gesendet hat.

### Die Herkunft wird abgeleitet, nicht gesendet

Der Server leitet sie beim Anlegen aus dem Präfix ab (`herkunft_ableiten()` in
`server/geraete_lib.php`) und ändert sie nie. Bei unbekanntem Präfix
entscheidet die Geräteart aus der Kopplung: `handy` ergibt `android`, alles
andere `watch`.

**Ein Wert je Client-App, nicht je Hersteller.** Wer eine weitere App baut,
trägt hier ein neues Präfix ein und bekommt einen eigenen Herkunftswert. Das
kostet drei Einträge: diese Tabelle, `HERKUNFT_WERTE` und die Beschriftungen
(`Export-Format.md` 3.6).
