# Exportformate

Der Export erzeugt Dateien **zum Weiterverarbeiten in anderen Programmen**: Tabellenkalkulation, Auswertung,
Weitergabe an Dritte. Er ist **kein Backup**. Ein Backup (`.edbak`, `docs/Backup-Format.md`) sichert alles und lässt
sich vollständig zurückspielen; ein Export ist auf Lesbarkeit ausgelegt.

Die Dateien entstehen **im Browser**. Der Server (`api/export_data.php`) liefert nur Rohdaten und sieht keinen
Klartext der geschützten Angaben.

| Format | Datei | Für wen | Verlustfrei |
|---|---|---|---|
| CSV (Standard) | `…_csv_….zip` | Maschinen | ja, mit den Ausnahmen in 5.1 |
| Excel (Standard) | `…_standard_….xlsx` | Menschen | nein |
| Excel (GuteSeele) | `…_guteseele_….xlsx` | Dritte | nein |

**Dateiname:**

```
nadoku_export_TT-MM-JJJJ_<profil>_<inhalt>_<schutz>_<konto>.<endung>
nadoku_export_06-08-2026_standard_ohne-pers_unverschl_philipp-mueller.xlsx
```

| Segment | Werte | Bedeutung |
|---|---|---|
| `TT-MM-JJJJ` | Datum | **Tag der Erstellung**. Der Zeitraum steht in der Datei selbst (Titelzeile oder `LIESMICH.txt`) |
| `<profil>` | `standard`, `guteseele`, `csv` | das Format |
| `<inhalt>` | `mit-pers`, `ohne-pers` | ob personenbezogene Angaben enthalten sind |
| `<schutz>` | `verschl`, `unverschl` | ob **diese** Datei verschlüsselt ist |
| `<konto>` | Anzeigename, sonst E-Mail-Adresse, bereinigt | aus welchem Konto der Export stammt |

Beide Marker stehen immer da, auch im Negativfall. `<schutz>` beschreibt die Datei, an der er steht: In einem Archiv
`…_verschl.zip` liegt eine Tabelle `…_unverschl.xlsx`, denn nach dem Entpacken ist sie offen. Die Dateien im
CSV-Archiv tragen feste Namen, weil der Rückimport sie danach sucht.

`<konto>` wird klein geschrieben, Umlaute werden ausgeschrieben, alles Übrige wird zu `-`, höchstens 40 Zeichen. Aus
`max@example.invalid` wird `max-example-invalid`.

## 0. Die Schranke „Personenbezogene Angaben"

Der Export kennt **eine** Schranke, den Haken „Personenbezogene Angaben einschließen". Darunter fallen:

| Gruppe | Felder |
|---|---|
| Patientendaten | alle `pat_`-Spalten |
| Besatzung | `tag_crew_*` und `crew_*` |
| Weitere Namen | `bw_info` („Bergwacht: Namen / Infos"), `other_ema` (andere NotärztIn) |
| Freitext | `notizen` an Einsatz und Diensttag |
| Ort des Geschehens | `phase_02_lat/lon` … `phase_09_lat/lon`, `hoehe_einsatzort_m`, die GPX-Dateien unter `tracks/` |
| Transportziel | `transport_dest`, `ziel_lat`, `ziel_lon` |
| Reanimation | `rea_json` |

Die Phasenkoordinaten gehören dazu, weil Phase 4 „Ankunft Einsatzort" und Phase 5 „Ankunft PatientIn" der Einsatzort
**sind**. Dasselbe gilt für die Spuren, die dort enden. Die Reanimation liegt verschlossen in der Einsatzhülle und
geht ohne Entsperren nicht auf; `felder.csv` führt sie als „nicht personenbezogen", weil sie keinen Namen trägt.

**Nicht** unter der Schranke stehen:

| Feld | Warum es bleibt |
|---|---|
| `bw_unit` | eine Einheit, kein Name |
| `weitere_rettungsmittel` | Kennungen wie „RTW Talwang". Das Feld ist Freitext, der Sache nach aber eine Betriebsangabe |
| `crew_abweichend` | sagt nur, **dass** die Besatzung abwich. Ohne ihn wäre nicht zu erkennen, dass leere Namensspalten leer gemacht wurden |
| Zeitpunkte der Phasen | ohne Alarmzeit, Endzeit und Dauer bliebe nichts Auswertbares |

**Die Schranke wirkt an zwei Stellen.** `api/export_data.php` liefert die Felder nicht aus und weist `action: 'track'`
ab; das ist die wirksame Schranke. `assets/export.js` entfernt sie ein zweites Mal (`entpersonalisieren()`), damit ein
Feld auffällt, das nur an einer Stelle ergänzt wurde.

Ein Rückimport einer Datei ohne personenbezogene Angaben löscht nichts (5.3).

## 1. Passwortschutz

Für alle drei Formate wählbar: **AES-256 nach WinZip-Standard** (`encryptionStrength: 3`), erzeugt mit zip.js. Es
entsteht immer ein `.zip`. Das ältere ZipCrypto gibt es nicht: Es ist bei bekanntem Klartext in Minuten zu brechen,
und bei einem dokumentierten Format ist der Klartext bekannt.

Solche Archive öffnen **weder der Windows-Explorer noch das Archivprogramm von macOS**. Gebraucht wird 7-Zip (Windows)
oder Keka oder The Unarchiver (macOS). Ohne Passwort entsteht ein gewöhnliches Archiv.

Das Passwort wird nirgends gespeichert und nicht gesendet. Es lässt sich nicht wiederherstellen.

Kein Dateiname trägt einen Bezug auf eine PatientIn, auch keine GPX-Datei. Er trägt aber die Kennung des Kontos, im
Zweifel die E-Mail-Adresse. Wer die Datei weitergibt, gibt sie mit weiter.

## 2. Excel (Standard)

Ein Blatt namens `Einsätze`: Zeile 1 Titel (`Gen-EM NAdoku – Einsätze <von> – <bis>`), Zeile 2 leer, Zeile 3 Kopfzeile
mit Autofilter, ab Zeile 4 je Einsatz eine Zeile, sortiert nach Datum und Alarmzeit.

Alle Zeiten stehen in **Ortszeit**. Leere Werte stehen als `-`: Das unterscheidet „nicht erhoben" sichtbar von
„übersehen". Ein **Diensttag ohne Einsatz** steht als Zeile, in der nur Rettungsmittel, Standort und Datum gefüllt
sind.

Ohne personenbezogene Angaben **entfallen** die mit `*` markierten Spalten, und die übrigen rücken auf. Eine dauerhaft
leere Spalte wäre für einen Menschen nur Ballast.

| # | Beschriftung | # | Beschriftung | # | Beschriftung |
|---|---|---|---|---|---|
| 1 | Rettungsmittel | 12 | Einsatzort * | 23 | Schockraum |
| 2 | Standort | 13 | Diagnose * | 24 | Windeneinsatz |
| 3 | Einsatzdatum | 14 | Pilot 1 * | 25 | Windenzyklen gesamt |
| 4 | Alarmzeit | 15 | Pilot 2 * | 26 | Bergwacht |
| 5 | Endzeit | 16 | HEMS-TC * | 27 | Bergwacht-Einheit |
| 6 | Dauer | 17 | Flugretter * | 28 | Weitere Rettungsmittel |
| 7 | Einsatznummer * | 18 | Fahrer * | 29 | Höhe Einsatzort (m) * |
| 8 | Nachname * | 19 | Praktikant * | 30 | Kilometer |
| 9 | Vorname * | 20 | Sonstige Besatzung * | 31 | Notizen * |
| 10 | Geburtsdatum * | 21 | Sekundärtransport | | |
| 11 | Alter * | 22 | Transportziel * | | |

- **Die Spalten 14 bis 20 entstehen aus dem Rollenkatalog** (`CREW_ROLES` in `server/db.php`), mit dessen Beschriftung
  und Reihenfolge. Jede Datei führt alle sieben, auch wenn ein Diensttag die Rolle nicht kennt.
- **Besatzung:** bei abweichender Besatzung und belegtem Einsatzfeld der Wert des Einsatzes, sonst der des Diensttags.
- **Alter** ist der angezeigte Wert: aus dem Geburtsdatum gerechnet, bezogen auf den Einsatztag, sonst der von Hand
  eingetragene. Das CSV unterscheidet beide Fälle (3.7).
- **Nur im CSV stehen:** andere NotärztIn, Beschreibung des Einsatzorts, Höhenmeter, die übrigen Phasen, alle
  Koordinaten, Reanimation, GPS-Daten, Ruhezeiten, Herkunft, Gerät, Windenzyklen mit PatientIn, Luftverladung und
  „Bergwacht: Namen / Infos". Diese Tabelle beantwortet, was passiert ist, nicht, womit es aufgezeichnet wurde.

## 3. CSV (Standard)

Ein ZIP-Archiv:

```
LIESMICH.txt         Aufbau, Formate, Erzeugungsdatum, App-Version, Zeitzone
felder.csv           jedes Feld jeder Tabelle:
                     datei;feld;typ;einheit;personenbezogen;beschreibung
einsaetze.csv        eine Zeile je Einsatz, vollständig
diensttage.csv       eine Zeile je Diensttag, auch ohne Einsatz
ruhezeiten.csv       eine Zeile je Ruhesegment
tracks/              nur mit personenbezogenen Angaben und gesetztem Haken
  mission_000042_2026-03-14_1150.gpx
  rest_000007_2026-03-14_1330.gpx
```

Die Reihenfolge im Archiv ist nicht zugesagt: Die Spuren gehen gleich nach dem Öffnen hinein, statt bis zum Packen im
Speicher zu liegen.

### 3.1 CSV-Konventionen

- Trennzeichen **Semikolon**, **UTF-8 mit BOM**, Zeilenende `CRLF`. So öffnet die Datei in Excel per Doppelklick
  spaltenrichtig.
- Quoting nach RFC 4180.
- **Formelschutz:** Ein Textwert, der mit `=`, `+`, `-`, `@`, Tabulator oder Wagenrücklauf beginnt, bekommt einen
  vorangestellten Apostroph. Er gehört **nicht zum Wert**, sondern verhindert, dass ein Tabellenprogramm die Zelle als
  Formel ausführt. Zahlen wie `-12` bleiben unverändert. Wer die Dateien maschinell liest, entfernt den Apostroph.
- Genau **eine** Kopfzeile mit stabilen technischen Namen.
- **Zeitstempel** nach ISO 8601 mit Zonenversatz: `2026-03-14T11:50:00+01:00`. **Datum ohne Zeit:** `JJJJ-MM-TT`.
- **Wahrheitswerte** `1` / `0`. **Leere Werte** sind ein leeres Feld.
- **Dezimaltrennzeichen ist der Punkt.** Das Komma läse jedes nicht-deutsche Werkzeug falsch.
- Mehrere Werte in einer Zelle trennt `|`, ohne Leerzeichen.

### 3.2 Stabiler Spaltensatz

Der Spaltensatz hängt **nicht** am Haken. Ohne ihn bleiben alle Spalten der Schranke vorhanden und leer, damit ein
Programm nicht zwei Fälle unterscheiden muss. Nur der Ordner `tracks/` fehlt dann ganz. `felder.csv` beschreibt immer
den vollen Umfang; an der Spalte `personenbezogen` ist zu erkennen, welche leeren Zellen leer **gemacht** wurden.

### 3.3 Gewollte Redundanz

`rettungsmittel`, `standort` und die Besatzung des Diensttags stehen in `einsaetze.csv` **und** in `diensttage.csv`,
damit die Einsatztabelle allein ein vollständiges Bild gibt. Bei Abweichungen gilt `einsaetze.csv`.

`crew_*` in `einsaetze.csv` sind die Namen, die für diesen Einsatz gelten: bei gesetztem `crew_abweichend` und
belegtem Einsatzfeld der Wert des Einsatzes, sonst der des Diensttags. `tag_crew_*` daneben führt den unveränderten
Wert des Diensttags.

### 3.4 Struktur von `rea_json`

Ein JSON-Array, auch bei nur einer Sitzung; leer ohne Reanimation.

```json
[{"beginn":"2026-03-14T11:02:00+01:00",
  "ereignisse":[{"typ":"adrenalin","bezeichnung":"Adrenalingabe",
                 "zeit":"2026-03-14T11:05:00+01:00"}]}]
```

`typ` ist der gespeicherte Schlüssel und für den Rückimport maßgeblich, `bezeichnung` der Klartext für Menschen.

### 3.5 GPX-Dateien

- GPX 1.1, ein `<trk>` mit einem `<trkseg>` je Datei. Je Punkt `<trkpt lat lon>` mit `<ele>` (falls vorhanden) und
  `<time>` in UTC.
- `<name>` ist `Einsatz <id> — <Datum> <Uhrzeit>` oder `Ruhezeit <id> — …`, ohne Bezug auf eine PatientIn.
- **`creator` benennt die Software, nicht die Installation:** `Gen-EM NAdoku <Fassung>`. GPX 1.1 beschreibt das Feld
  als Namen des erzeugenden Programms; ein eingestellter Installationsname gehört deshalb nicht hinein. Die Fassung
  steht dabei, weil die Anwendung GPX auch einliest.
- **Zwei Stellen schreiben den Kopf** und müssen denselben Wert erzeugen: `server/assets/gpx.js` (Download einer Spur)
  und `server/assets/export.js`.
- Ein Einsatz ohne Punkte bekommt keine Datei; `track_datei` bleibt leer.
- Nur mit personenbezogenen Angaben: Eine Spur endet am Einsatzort und nennt ihn genauer als jede Koordinatenspalte.
  Ohne den Haken weist `api/export_data.php` die Anfrage mit `error: 'personenbezogen'` ab.

### 3.6 `herkunft`, `edited`, `manual` und das Gerät

| Spalte | Antwortet auf | Ändert sich später |
|---|---|---|
| `herkunft` | Wie ist der Einsatz entstanden? | nein |
| `edited` | Wurde er danach verändert? | ja, sobald ihn jemand bearbeitet |
| `manual` | Darf die Uhr ihn noch überschreiben? | ja, als Folge einer Bearbeitung |

| `herkunft` | Bedeutung |
|---|---|
| `uhr` | Garmin-Uhr-App, und nur sie |
| `handy` | Android-App auf dem Handy |
| `wear` | an der Wear-OS-Uhr begonnen, **gesendet hat ihn das Handy** |
| `manuell` | im Einsatzformular angelegt |
| `import` | aus einer Datei übernommen (CSV oder GPX) |
| `schnitt` | aus einem Ruhesegment herausgeschnitten |

Ein Einsatz von der Uhr, den jemand im Formular korrigiert, behält `herkunft = uhr` und bekommt `edited = 1` und
`manual = 1`. `manual` ist ein Schutzschalter, der einen späteren Upload von der Korrektur fernhält; für eine
Auswertung der Herkunft taugt er nicht. In der Datenbank heißt die Spalte `uhr_gesperrt`, weil `MANUAL` in einigen
MySQL-Fassungen ein reserviertes Wort ist.

**`geraet_art` und `geraet_modell`** sagen, mit welchem Gerät aufgezeichnet wurde. Beides ist eine Momentaufnahme aus
dem Augenblick des Anlegens und wird nie nachgezogen. **Leer heißt unbekannt**, nicht „kein Gerät": Nur die Kopplung
kennt Art und Modell, von Hand angelegte und importierte Einsätze haben nichts zu melden.

### 3.7 `pat_alter` und `pat_geburtsdatum`

Ist ein Geburtsdatum bekannt, rechnet die Anwendung das Alter daraus und speichert es nicht; `pat_alter` ist dann
**leer**. Nur ohne Geburtsdatum lässt es sich von Hand eintragen und steht hier. Ein zusätzlich hineingerechneter Wert
wäre eine zweite Quelle, die beim nächsten Korrigieren auseinanderliefe. Für eine Auswertung: das Alter aus
`pat_geburtsdatum` und `datum` rechnen und auf `pat_alter` zurückgreifen, wenn das Geburtsdatum fehlt.

### 3.8 Feldlisten

Dieselben Listen stehen als `felder.csv` in jeder Exportdatei. Maßgeblich sind die Feldtabellen in
`server/assets/export.js`.

**Die Besatzungsspalten entstehen aus dem Rollenkatalog** (`CREW_ROLES` in `server/db.php`). Zu jeder Rolle gibt es
eine Spalte, gleich ob der Diensttag sie anbietet; sonst hinge der Spaltensatz am Bestand.

Die Kennungen sind `p1` (Pilot 1), `p2` (Pilot 2), `hems` (HEMS-TC), `fr` (Flugretter), `driver` (Fahrer), `trainee`
(Praktikant) und `other` (Sonstige). Die Spalten heißen danach `crew_p1`, `tag_crew_p1` und so fort.

#### `einsaetze.csv`

| Spalte | Typ | Pers. | Bedeutung |
|---|---|---|---|
| `einsatz_id` | int | nein | interne ID, Bezugsschlüssel für tracks/ |
| `diensttag` | date | nein | Datum des Diensttags (days.day) |
| `diensttag_id` | int | nein | interne ID des Diensttags — Bezugsschlüssel zum Blatt Diensttage |
| `datum` | date | nein | Datum des Einsatzes in Ortszeit — bei einem Dienst über Mitternacht nicht identisch zu diensttag |
| `uhrzeit_ortszeit` | time | nein | Alarmzeit HH:MM, für Tabellenprogramme — ohne Phase 2 (geschnittener Einsatz) der Einsatzbeginn |
| `herkunft` | text | nein | wie der Einsatz entstanden ist (missions.origin): uhr = Garmin-Uhr-App \| handy = Android-App \| wear = an der Wear-OS-Uhr begonnen, vom Handy gesendet \| manuell \| import \| schnitt = aus einem Ruhesegment geschnitten |
| `final` | 0/1 | nein | abgeschlossen |
| `manual` | 0/1 | nein | Schutz: Uhr überschreibt Metadaten/Phasen/Rea nicht mehr (Herkunft siehe Spalte herkunft) |
| `edited` | 0/1 | nein | nach dem Anlegen verändert (missions.edited) — unabhängig von der Herkunft, nicht zu verwechseln mit manual |
| `rettungsmittel` | text | nein | Bezeichnung des Rettungsmittels (Diensttag, eingefroren) |
| `art` | text | nein | Art des Diensttags: luft \| boden \| (leer = ohne Zuordnung) |
| `standort` | text | nein | Standort (Diensttag, eingefroren) |
| `tag_crew_<rolle>` | text | **ja** | Besatzung des Diensttags, sieben Spalten (oben) |
| `crew_abweichend` | 0/1 | nein | missions.crew_override |
| `crew_<rolle>` | text | **ja** | tatsächliche Besatzung, sieben Spalten (3.3) |
| `beginn`, `ende` | ts | nein | started_at und ended_at |
| `dauer_min` | int (min) | nein | Phase 2 → Phase 9, leer wenn unvollständig |
| `phase_02_alarmierung` … `phase_09_endzeit` | ts | nein | Zeitpunkt der Phasen 2 bis 9: `alarmierung`, `ausruecken`, `ankunft_einsatzort`, `ankunft_patientin`, `transportbeginn`, `ankunft_klinik`, `uebergabezeit`, `endzeit` |
| `phase_02_lat`, `phase_02_lon` … `phase_09_lon` | dec | **ja** | Ort der Phasen 2 bis 9, je Phase zwei Spalten |
| `strecke_m`, `hoehenmeter_m` | int (m) | nein | Einsatzstrecke (distance_m) und Höhenmeter (ascent_m) |
| `hoehe_einsatzort_m` | int (m) | **ja** | Höhe des Einsatzorts |
| `transport_art` | text | nein | Transportart (missions.transport_mode): air \| ground \| ambulant — im Formular „Luft", „Boden", „Ambulant"; leer = nicht angegeben |
| `na_begleitung` | 0/1 | nein | NA-Begleitung beim Transport (entfällt bei „Ambulant") |
| `fehleinsatz` | 0/1 | nein | Fehleinsatz / Storno / Abbruch |
| `transport_dest` | text | **ja** | Transportziel (pat_blob.transport_dest.addr) |
| `ziel_lat`, `ziel_lon` | dec | **ja** | Koordinate der Zielklinik, am Einsatz eingefroren (pat_blob.transport_dest.lat) |
| `abfahrt_regel` | text | nein | Herkunft des Abfahrtorts (missions.start_src): base \| prev_site \| prev_dest \| manual; leer = keine Linie. Gespeichert ist die Regel, nicht der Ort |
| `schockraum` | 0/1 | nein | Schockraum alarmiert |
| `secondary` | 0/1 | nein | Sekundärtransport |
| `winch` | 0/1 | nein | Windeneinsatz |
| `winch_cycles`, `winch_cycles_pat` | int | nein | Windenzyklen gesamt und mit PatientIn |
| `winch_airload` | 0/1 | nein | Luftverladung |
| `bergwacht` | 0/1 | nein | Bergwacht beteiligt |
| `bw_unit` | text | nein | Bergwacht-Einheit |
| `bw_info` | text | **ja** | Bergwacht: Namen / Infos |
| `other_ema` | text | **ja** | Andere NotärztIn |
| `weitere_rettungsmittel` | text | nein | mission_resources.name, mit \| verkettet |
| `notizen` | text | **ja** | pat_blob.notes |
| `pat_mission_no` | text | **ja** | Einsatznummer (pat_blob.mission_no) |
| `pat_nachname`, `pat_vorname` | text | **ja** | pat_blob.last, .first |
| `pat_geburtsdatum` | date | **ja** | pat_blob.dob |
| `pat_alter` | int (Jahre) | **ja** | pat_blob.age — nur belegt, wenn kein Geburtsdatum vorliegt; sonst folgt das Alter aus pat_geburtsdatum und datum |
| `pat_diagnose` | text | **ja** | pat_blob.dx |
| `pat_ort_adresse`, `pat_ort_lat`, `pat_ort_lon` | text, dec | **ja** | pat_blob.loc.addr, .lat, .lon |
| `pat_ort_beschreibung` | text | **ja** | pat_blob.site_desc |
| `pat_start_adresse`, `pat_start_lat`, `pat_start_lon` | text, dec | **ja** | pat_blob.start — manueller Abfahrtort |
| `rea_json` | json | nein | Reanimationssitzungen mit Ereignissen, siehe 3.4; leer wenn keine Reanimation |
| `track_datei`, `track_punkte` | text | nein | relativer Pfad unter tracks/ oder leer; Anzahl der Punkte |
| `geraet_art`, `geraet_modell` | text | nein | Art (uhr \| handy \| sonstiges) und Modell des aufzeichnenden Geräts, festgehalten beim Anlegen; leer = unbekannt (3.6) |

Drei Spalten werden leicht verwechselt:

- `diensttag` ist das Datum des **Dienstes**, `datum` das des **Einsatzes**. Bei einem Dienst über Mitternacht sind
  sie verschieden.
- `uhrzeit_ortszeit` ist die Alarmzeit. Ein geschnittener Einsatz hat keine Phase 2; dort steht der Einsatzbeginn,
  weil der Rückimport die Spalte verlangt.
- `dauer_min` ist die Spanne der **Phasen**. Die Oberfläche rechnet die Dauer dagegen von `beginn` bis `ende`.

`notizen` und alle `pat_`-Spalten sind nur gefüllt, wenn der Haken gesetzt **und** die Verschlüsselung in dieser
Sitzung entsperrt ist.

#### `diensttage.csv`

| Spalte | Typ | Pers. | Bedeutung |
|---|---|---|---|
| `diensttag_id` | int | nein | interne ID des Diensttags |
| `diensttag` | date | nein | days.day — Datum des Dienstbeginns, Sortier- und Anzeigewert |
| `dienst_beginn`, `dienst_ende` | ts | nein | days.started_at und days.ended_at — echter Beginn und echtes Ende |
| `rettungsmittel` | text | nein | Bezeichnung, eingefroren beim Anlegen |
| `art` | text | nein | luft \| boden \| (leer = ohne Zuordnung) |
| `standort` | text | nein | Standort, eingefroren beim Anlegen |
| `faehigkeiten` | text | nein | eingefrorene Fähigkeiten, mit Komma getrennt: winch, bergwacht |
| `crew_<rolle>` | text | **ja** | Besatzung des Diensttags, sieben Spalten |
| `notizen` | text | **ja** | days.notes |
| `anzahl_einsaetze` | int | nein | Anzahl Einsätze an diesem Diensttag im Export |
| `typ` | text | nein | Typ des Rettungsmittels, eingefroren beim Anlegen: standard \| bergwacht \| veranstaltung \| sonstiges; leer = ohne Rettungsmittel |
| `rettungsmittel_kurz` | text | nein | Kurzname des Rettungsmittels, eingefroren beim Anlegen; leer = keiner gesetzt. Die volle Bezeichnung steht in `rettungsmittel` |

`einsaetze.csv` und `ruhezeiten.csv` verweisen auf `diensttag_id`. Das Datum allein benennt keine Zeile, weil mehrere
Diensttage auf einem Kalendertag liegen können.

#### `ruhezeiten.csv`

| Spalte | Typ | Pers. | Bedeutung |
|---|---|---|---|
| `ruhezeit_id` | int | nein | interne ID, Bezugsschlüssel für tracks/ |
| `diensttag` | date | nein | Datum des Diensttags, an dem das Ruhesegment hängt |
| `diensttag_id` | int | nein | interne ID des Diensttags — Bezugsschlüssel zum Blatt Diensttage |
| `beginn`, `ende` | ts | nein | started_at und ended_at |
| `dauer_min` | int (min) | nein | ende − beginn |
| `final` | 0/1 | nein | abgeschlossen |
| `track_datei`, `track_punkte` | text | nein | relativer Pfad unter tracks/ oder leer; Anzahl der Punkte |
| `geraet_art`, `geraet_modell` | text | nein | Art (uhr \| handy \| sonstiges) und Modell des aufzeichnenden Geräts, festgehalten beim Anlegen; leer = unbekannt (3.6) |

Eine Spalte `herkunft` gibt es hier nicht; woher ein Segment stammt, sagt seine Client-Kennung
(`docs/JSON-Vertrag.md`).

## 4. Excel (GuteSeele)

Die Datei hat den Aufbau einer vorgegebenen Jahresliste und entspricht dem Importprofil `ch17_jahresliste`:

- Titelzeile in F1: `Einsatzdokumentation Christoph 17 - <Jahr>`
- Zeile 2 leer, Kopfzeile in Zeile 3, Daten ab Zeile 4
- Spalten: Datum, Zeit, Name, Geb.dat, Vers., Einsatzort, RTW, Diagnose, Transport, Winde, HEMS, Pilot, Einsatz-Nr

`Datum` steht als `T.M.` ohne Jahr, `Zeit` als `HH:MM` Ortszeit, `Name` als `Nachname, Vorname`, `Winde` als `j` oder
leer, `RTW` aus den weiteren Rettungsmitteln mit `, ` verkettet. `Vers.` bleibt leer, weil die Anwendung das Feld
nicht führt. Umfasst der Zeitraum mehrere Jahre, entsteht **je Jahr ein Blatt**.

Ohne personenbezogene Angaben bleiben `Name`, `Geb.dat`, `Diagnose`, `Einsatzort`, `Transport`, `HEMS` und `Pilot`
leer. Die Spalten entfallen **nicht**, denn ihre Folge ist von der Jahresliste vorgegeben.

## 5. Rückimport

Beide eigenen Formate liest dieselbe Seite unter „Import".

### 5.1 CSV: verlustfrei für Einsätze (`export_csv_v1`)

Liest `einsaetze.csv`, einzeln oder direkt aus dem `.zip`; bei einem geschützten Archiv wird nach dem Passwort
gefragt. Übernommen werden alle Einsatzfelder, die Phasen 2 bis 9 samt Koordinaten, die weiteren Rettungsmittel und
die Reanimation.

**Sechs Ausnahmen**, jede am Referenzdatensatz gemessen:

1. **`einsatz_id` wird nicht übernommen.** Kennungen gelten nur in ihrem Konto.
2. **GPX-Dateien werden nicht eingelesen.** Wer die GPS-Daten braucht, nutzt das Backup.
3. **Rettungsmittel und Standort** werden oben auf der Seite ausgewählt, damit eine Datei nicht still neue Stammdaten
   anlegt. Daran hängen Art, Standort, Fähigkeiten und Rollensatz. Eine Datei mit drei Rettungsmitteln fällt auf
   **eines** zusammen.
4. **Ruhesegmente kommen nicht zurück.** Das Profil liest nur `einsaetze.csv`.
5. **Der zweite Dienst eines Kalendertags geht verloren**, ebenso ein Diensttag ohne Einsatz. Gebündelt wird nach
   Kalendertag; `diensttag_id` ist kontospezifisch und wird nicht ausgewertet. Trennen lässt sich das danach mit
   `einsatz_verschieben.php`.
6. **Der Apostroph des Formelschutzes bleibt im Wert stehen** (3.1). Aus `@Leitstelle …` wird `'@Leitstelle …`. Ein
   Import, der einen führenden Apostroph entfernte, verlöre dafür echte.

Nicht übernommen werden außerdem `herkunft`, `edited`, `geraet_art` und `geraet_modell`: Sie beschreiben, wie der
Datensatz in der Ausgangsanlage entstanden ist. Hier entsteht er neu, mit der Herkunft „importiert".

**Was die übrigen Spalten bewirken:**

- `diensttag` sagt, zu welchem Dienst ein Einsatz gehört; `datum` ist der Bezugstag der Alarmzeit. Übernommen wird
  `datum` nur, wenn es der Diensttag selbst ist oder der Tag darauf.
- **`final` und `ende` werden übernommen**, beim Anlegen und beim Überschreiben. Eine fehlende Spalte ist dabei etwas
  anderes als eine leere Zelle:

  | | Wirkung |
  |---|---|
  | Spalte fehlt (Jahresliste, Excel) | `ende = Beginn`; beim Anlegen `final = 1`, beim Überschreiben bleibt `final` |
  | Zelle leer | Ende offen (`NULL`), `final` wie in der Datei |

- **Notizen behalten ihre Zeilenumbrüche**, höchstens 2000 Zeichen. Alle geschützten Felder werden im Browser
  verschlüsselt, bevor sie ihn verlassen.
- **Unbekannte Spalten stören nicht**, und einzelne fehlende auch nicht: Das Format wird an der Zahl bekannter
  Spaltennamen erkannt. Ältere Namen wie `flugtag`, `hubschrauber` oder `site_desc` werden weiter verstanden.

Dubletten erkennt der Browser zuerst an der Einsatznummer, hilfsweise an Tag und Alarmzeit.

**Eigenheit beim Rundlauf:** Der Export schreibt die *geltende* Besatzung. Ein Einsatz, bei dem nur eine Rolle abwich,
hat nach dem Rückimport alle Rollen ausdrücklich gespeichert. Eine erneut exportierte Datei ist identisch.

### 5.2 Excel: verdichtet (`export_excel_v1`)

Liest den Excel-Export (Standard). Vor dem Import nennt die Seite, was leer bleibt: die Phasen zwischen Alarmierung
und Endzeit, alle Koordinaten, Reanimation, GPS-Daten und ein von Hand eingetragenes Alter.

`Alarmzeit` setzt Phase 2, `Endzeit` Phase 9. Eine Zeile für einen Diensttag ohne Einsatz legt den Diensttag an.
Verworfen werden `Dauer` und `Kilometer`, weil sie gerechnet sind, und `Alter`, weil die Spalte einen gerechneten Wert
tragen kann.

Das Format führt weder `ende` noch `final`. Ein offener Einsatz verliert beim Überschreiben deshalb sein offenes Ende;
wer es erhalten will, nimmt das CSV.

### 5.3 Rückimport ohne personenbezogene Angaben

Wer **ohne** personenbezogene Angaben exportiert und die Datei mit der Wahl **überschreiben** zurückspielt, verliert
nichts:

- Besatzung, `bw_info` und `other_ema` werden nur gesetzt, wenn die Datei etwas liefert (`COALESCE(?, spalte)`).
- Den verschlüsselten Block führt der Browser zusammen: Jeder vorhandene Eintrag bleibt, die Datei ersetzt nur, was
  sie selbst nennt.
- Liefert die Datei zu einer Phase keinen Ort, erbt sie den der bisherigen Phase gleicher Nummer. Liefert sie keine
  Reanimation, bleibt die vorhandene.

**Der Preis:** Ein Feld unter der Schranke lässt sich per Import nicht gezielt **leeren**; das geht im Formular.
Felder außerhalb der Schranke stehen in jedem Export, ein leerer Wert ist dort eine Aussage.

## 6. Grenzen

- Höchstens **5000 Einsätze** je Export. Darüber rät der Server zu kleineren Zeiträumen.
- **Der Papierkorb ist in keinem Format enthalten** (`deleted_at IS NULL`). Wer gelöschte Einträge erhalten will,
  nimmt das Backup (`docs/Backup-Format.md` 2).
- Spuren werden in Blöcken von höchstens 25 geladen; bei vielen Einsätzen dauert der Aufbau entsprechend, der
  Fortschritt wird angezeigt.
