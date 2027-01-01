# Exportformate

Der Export erzeugt Dateien **zum Weiterverarbeiten in anderen Programmen** —
Tabellenkalkulation, Auswertung, Weitergabe an Dritte. Er ist **kein Backup**:
Ein Backup (`.edbak`, siehe `Backup-Format.md`) sichert alles und lässt sich
vollständig zurückspielen; ein Export ist auf Lesbarkeit und Anschlussfähigkeit
ausgelegt.

Der gesamte Dateiaufbau passiert **im Browser**. Der Server (`api/export_data.php`)
liefert ausschließlich Rohdaten und sieht zu keinem Zeitpunkt Klartext der
geschützten Angaben. Ist „Personenbezogene Angaben einschließen" nicht gesetzt,
sendet der Server die betroffenen Felder gar nicht erst mit — siehe
[Abschnitt 0](#0-die-schranke-personenbezogene-angaben).

## 0. Die Schranke „Personenbezogene Angaben"

Der Export kennt **eine** Schranke. Sie heißt seit Web 5.8.0
„Personenbezogene Angaben einschließen"; bis dahin hieß sie „Patientendaten
einschließen" und deckte nur die `pat_`-Felder ab. Alles andere ging immer mit
— auch Angaben, die nicht der PatientIn gehören, aber trotzdem einer Person.

Unter der Schranke stehen:

| Gruppe | Felder |
|---|---|
| Patientendaten | `pat_mission_no`, `pat_nachname`, `pat_vorname`, `pat_geburtsdatum`, `pat_alter`, `pat_diagnose`, `pat_ort_adresse`, `pat_ort_lat`, `pat_ort_lon`, `pat_ort_beschreibung` |
| Besatzung | `tag_crew_*` und `crew_*` (Einsätze) sowie `crew_*` (Diensttage) — je Rolle des Katalogs eine Spalte, siehe 3.8 |
| Weitere Namen | `bw_info` („Bergwacht: Namen / Infos"), `other_ema` (andere NotärztIn) |
| Freitext | `notizen` (Diensttag). Die `notizen` des **Einsatzes** stehen seit Web 19 im verschlüsselten Block und fallen mit ihm — die Schranke wirkt für sie also weiter, nur über den `pat_blob` statt über eine eigene Spalte |
| Ort des Geschehens | `phase_02_lat/lon` … `phase_09_lat/lon`, `hoehe_einsatzort_m`, GPX-Spuren unter `tracks/` |
| Transportziel (seit Web 22.4.0) | `transport_dest`, `ziel_lat`, `ziel_lon` — das Ziel liegt seit Web 22.1.0 verschlüsselt im `pat_blob` (entschieden 16.10.2026, E-S11-53) |
| Reanimation (seit Web 22.4.0; seit Web 23 jedes Einsatzes) | `rea_json` der Einsätze, deren Reanimation in der Einsatzhülle liegt (E-S11-54) — seit Web 23 sind das alle, weil es den Altbestand im Klartext nicht mehr gibt (S11-12); siehe unten |

**Warum die Phasenkoordinaten.** Phase 4 ist „Ankunft Einsatzort", Phase 5
„Ankunft PatientIn". Diese Punkte *sind* der Einsatzort. Bis Web 5.7.0 nannte
ein Export „ohne Patientendaten" ihn trotzdem — nur in einer anderen Spalte als
`pat_ort_lat/lon`. Dasselbe gilt für die GPX-Spuren, die dort enden, und für
`hoehe_einsatzort_m`, das aus demselben Ort gerechnet ist.

**Nicht** unter der Schranke stehen, jeweils einzeln entschieden:

| Feld | Warum es bleibt |
|---|---|
| `bw_unit` | Dieselbe Klasse: eine Einheit, kein Name. Die Namen der Bergwacht stehen in `bw_info`, und das fällt unter die Schranke. |
| `weitere_rettungsmittel` | Organisationskennungen wie „RTW Talwang". Das Feld ist Freitext und trägt damit denselben Vorbehalt wie die Notizen; entschieden wurde trotzdem für „bleibt enthalten", weil es der Sache nach eine Betriebsangabe ist. |
| `crew_abweichend` | Sagt nur, **dass** die Besatzung an diesem Einsatz von der des Diensttags abwich, nicht wer geflogen ist. Ohne ihn ließe sich nicht erkennen, dass die leeren Namensspalten leer *gemacht* wurden. |
| Zeitpunkte der Phasen | Sie tragen Alarmzeit, Endzeit und Dauer — ohne sie bliebe von der Datei nichts Auswertbares übrig. |

**Was sich mit S11 verschoben hat (Web 22.4.0).** Das Transportziel stand
bis dahin hier unter „bleibt": eine Einrichtung, keine Person. Seit Web
22.1.0 liegt es verschlüsselt im `pat_blob`, also bei den geschützten
Angaben, und der Export folgt dem (E-S11-53). Die Reanimation liegt seit
S11-04 in der Einsatzhülle, die nur mit dem Passwort aufgeht (E-S11-02); ein
Export ohne Haken entsperrt nicht, und so stand sie dort bis Web 22.7.0 nur
noch für den Altbestand (E-S11-54) — die Datei ohne Haken war gemischt.
**Seit Web 23 (S11-12) trägt eine Datei ohne Haken keine Reanimation mehr.**
Bis dahin stand hier unter „bleibt" eine Zeile `rea_json` des Altbestands:
Der Verlauf ohne Angabe, wen er betraf, sollte ohne Haken auswertbar bleiben.
Das Feld bleibt in der Datei (leer ohne Haken); `felder.csv` führt es weiter
als „nicht personenbezogen", weil es keinen Namen trägt.

**Die Schranke wirkt an zwei Stellen.** `api/export_data.php` liefert die
Felder nicht aus (erste und wirksame Schranke, `action: 'track'` wird ganz
abgewiesen), `assets/export.js` entfernt sie ein zweites Mal aus dem geladenen
Bestand, bevor eines der Profile ihn sieht (`entpersonalisieren()`). Das ist
Absicht: Wer an einer Stelle ein Feld ergänzt und an der anderen nicht, fällt
auf; wer sich auf eine der beiden allein verlässt, nicht.

**Der Rückweg löscht nichts.** Ein Rückimport einer Datei ohne
personenbezogene Angaben überschreibt vorhandene Besatzung, Notizen,
`bw_info`, `other_ema` und die geschützten Angaben im Bestand **nicht** — auch
dann nicht, wenn in der Importmaske „überschreiben" gewählt wurde. Die
Phasenkoordinaten und die Reanimation überleben das Ersetzen ebenfalls. Einzelheiten in
[Abschnitt 5.3](#53-rückimport-ohne-personenbezogene-angaben).

Es gibt drei Profile:

| Profil | Datei | Zielgruppe | Verlustfrei |
|---|---|---|---|
| CSV (Standard) | `…_csv_….zip` | Maschinen | ja |
| Excel (Standard) | `…_standard_….xlsx` | Menschen | nein |
| Excel (GuteSeele) | `…_guteseele_….xlsx` | Dritte | nein |

Benennung und Reihenfolge sind dieselben wie im Auswahlfeld des Imports.

Dateiname durchgängig:

```
nadoku_export_TT-MM-JJJJ_<profil>_<inhalt>_<schutz>_<konto>.<endung>
```

| Segment | Werte | Bedeutung |
|---|---|---|
| `TT-MM-JJJJ` | Datum | **Tag der Erstellung**, nicht der ausgewählte Zeitraum — der steht in der Datei selbst (Titelzeile bzw. `LIESMICH.txt`) |
| `<profil>` | `standard`, `guteseele`, `csv` | gewähltes Format |
| `<inhalt>` | `mit-pers`, `ohne-pers` | ob personenbezogene Angaben enthalten sind (bis Web 5.7.0: `mit-pat`, `ohne-pat`) |
| `<schutz>` | `verschl`, `unverschl` | ob **diese** Datei verschlüsselt ist |
| `<konto>` | bereinigter Anzeigename, sonst bereinigte E-Mail-Adresse | aus welchem Konto der Export stammt |

Beispiele:

```
nadoku_export_06-08-2026_standard_ohne-pers_unverschl_philipp-mueller.xlsx
nadoku_export_06-08-2026_csv_mit-pers_verschl_philipp-mueller.zip
```

Mit Passwortschutz entsteht in allen Fällen ein `.zip`.

**Beide Marker stehen immer da, auch im Negativfall.** Ohne den Negativfall
liesse sich eine Datei ohne personenbezogene Angaben nicht von einer Datei aus
einem Stand vor dieser Regel unterscheiden.

**Ältere Dateien tragen `mit-pat`/`ohne-pat`.** Sie behalten ihren Namen, und
er ist für sie auch richtig: Sie stammen aus einer Zeit, in der die Schranke
tatsächlich nur die Patientendaten umfasste. Eine Datei `ohne-pat` enthält
also Besatzungsnamen und Einsatzkoordinaten, eine Datei `ohne-pers` nicht —
der Unterschied ist am Namen ablesbar und genau dafür ist er da.

**`<schutz>` beschreibt die Datei, an der er steht — nicht den Vorgang.** Bei
den Excel-Profilen mit Passwort liegt in einem Archiv `…_verschl.zip` eine
Tabelle `…_unverschl.xlsx`: Nach dem Entpacken ist sie offen, und genau das ist
die Angabe, auf die es beim Aufbewahren ankommt. Die festen Namen im
CSV-Archiv (`einsaetze.csv`, `felder.csv`, `LIESMICH.txt`, `tracks/`) tragen
keine Marker — sie sind Teil des Formats und werden vom Rückimport gesucht.

**Bereinigung von `<konto>`:** Kleinbuchstaben, Umlaute nach deutscher Lesart
ausgeschrieben (`ä`→`ae`, `ß`→`ss`), übrige Akzente auf den Grundbuchstaben
zurückgeführt, alles Weitere zu `-` zusammengezogen, auf 40 Zeichen gekürzt.
Aus `max@example.invalid` wird so `max-example-invalid` — die Punkte müssen
weg, sonst sieht der Name nach mehrfacher Dateiendung aus. Bleibt von Name
und Adresse nichts übrig, steht `konto` da.

---

## 1. Passwortschutz

Optional für alle drei Profile. Verfahren: **AES-256 nach WinZip-Standard**
(`encryptionStrength: 3`), erzeugt mit zip.js 2.8.34. Das ältere ZipCrypto wird
bewusst **nicht** angeboten — es ist bei bekanntem Klartext in Minuten zu
brechen, und bei einem dokumentierten Format ist der Klartext immer bekannt.

Solche Archive öffnen **weder der Windows-Explorer noch das Archivprogramm von
macOS**. Gebraucht wird 7-Zip (Windows) oder Keka bzw. The Unarchiver (macOS),
beide kostenlos. Ohne Passwort entsteht ein normales Archiv, das überall aufgeht.

Das Passwort wird nirgends gespeichert, nicht protokolliert und nicht an den
Server gesendet. Es lässt sich nicht wiederherstellen.

Dateinamen enthalten **nie** einen Bezug auf eine bestimmte Person — weder der
Archivname noch die GPX-Dateinamen. Erlaubt sind Datum, Uhrzeit, die interne
Einsatz-ID und die Kennung des exportierenden Kontos. Der Marker `mit-pers`
sagt nur, **dass** personenbezogene Angaben enthalten sind, nicht **wessen**; er ist als
Warnetikett für den Umgang mit der Datei gedacht. Wer sie weitergibt, gibt
damit allerdings auch die Kontokennung — im Zweifel die E-Mail-Adresse —
mit heraus.

---

## 2. Excel (Standard)

Ein Blatt namens `Einsätze`.

- Zeile 1: Titel `Gen-EM NAdoku – Einsätze <von> – <bis>` (beim ganzen Bestand
  `Gen-EM NAdoku – Einsätze, gesamter Zeitraum`)
- Zeile 2: leer
- Zeile 3: Kopfzeile mit deutschen Beschriftungen, Autofilter
- ab Zeile 4: eine Zeile je Einsatz, sortiert nach Datum, dann Alarmzeit

Alle Zeiten stehen in **Ortszeit** ohne Zonenangabe. Leere Werte stehen als `-`
(Bindestrich), nicht als leere Zelle — das unterscheidet „nicht erhoben"
sichtbar von „übersehen". Ein **Diensttag ohne Einsatz** erscheint als eine Zeile,
in der nur Rettungsmittel, Standort und Datum gefüllt sind.

Die mit `*` markierten Spalten entfallen **ersatzlos**, wenn
„Personenbezogene Angaben einschließen" nicht gesetzt ist; die übrigen rücken
auf. Seit Web 5.8.0 gehören dazu auch die Besatzungsspalten (seit Web 6.0.0
sieben, aus dem Rollenkatalog), „Höhe Einsatzort (m)" und „Notizen" — vorher
blieben sie stehen (A9). Seit Web 22.4.0 auch „Transportziel" (E-S11-53).

| # | Beschriftung |
|---|---|
| 1 | Rettungsmittel |
| 2 | Standort |
| 3 | Einsatzdatum |
| 4 | Alarmzeit |
| 5 | Endzeit |
| 6 | Dauer |
| 7 | Einsatznummer * |
| 8 | Nachname * |
| 9 | Vorname * |
| 10 | Geburtsdatum * |
| 11 | Alter * |
| 12 | Einsatzort * |
| 13 | Diagnose * |
| 14 | Pilot 1 * |
| 15 | Pilot 2 * |
| 16 | HEMS-TC * |
| 17 | Flugretter * |
| 18 | Fahrer * |
| 19 | Praktikant * |
| 20 | Sonstige Besatzung * |
| 21 | Sekundärtransport |
| 22 | Transportziel * (seit Web 22.4.0) |
| 23 | Schockraum |
| 24 | Windeneinsatz |
| 25 | Windenzyklen gesamt |
| 26 | Bergwacht |
| 27 | Bergwacht-Einheit |
| 28 | Weitere Rettungsmittel |
| 29 | Höhe Einsatzort (m) * |
| 30 | Kilometer |
| 31 | Notizen * |

31 Spalten; die geschützten tragen in der Tabelle ein Sternchen (bis R17-27 stand hier „16 geschützte", seit `transport_dest` verschlüsselt ist, sind es 17). Die Beschriftungen folgen dem Wortlaut aus
`server/mission_fields.php` — die Tabelle soll dieselben Begriffe verwenden wie
das Eingabeformular.

**Die Spalten 14 bis 20 entstehen aus dem Rollenkatalog** (`CREW_ROLES` in
`server/db.php`), nicht aus einer festen Liste: Sie tragen dessen
Beschriftungen und stehen in dessen Reihenfolge. Deshalb sind es sieben und
nicht fünf, und deshalb heißt Spalte 16 „HEMS-TC" und nicht „HEMS". An einem
**bodengebundenen** Diensttag bleiben die vier Luftrollen leer und die beiden
Bodenrollen gefüllt; die Datei führt trotzdem alle sieben Spalten, damit
Dateien aus beiden Arten dieselbe Form haben.

**Alter** ist der angezeigte Wert: bei bekanntem Geburtsdatum daraus gerechnet
(bezogen auf den Einsatztag, nicht auf heute), sonst der von Hand eingetragene.
Die Spalte bleibt damit auch bei unbekannten Personen gefüllt. Das CSV
unterscheidet die beiden Fälle, siehe 3.7.

**Bewusst nicht in Excel (Standard)** (nur im CSV): Andere NotärztIn, Beschreibung
Einsatzort, Höhenmeter, alle Phasen außer Alarmierung und Endzeit, sämtliche
Koordinaten, Reanimationsdokumentation, Tracks, Ruhezeiten, die Herkunft des
Datensatzes und — seit Web 14.1.0 — die **Geräteangaben** (`geraet_art`,
`geraet_modell`). Ebenfalls nicht enthalten, weil in einer Übersichtstabelle
entbehrlich: Windenzyklen mit PatientIn, Luftverladung und die
Bergwacht-Zusatzangabe. Alle drei stehen weiterhin vollständig im CSV.

Die Geräteangaben stehen aus demselben Grund draußen wie die Herkunft: Diese
Tabelle liest ein Mensch, und sie beantwortet die Frage „was ist passiert", nicht
„womit wurde es aufgezeichnet". **Der Spaltensatz von Excel (Standard) ist damit
unverändert** — wer eine Auswertung darauf gebaut hat, merkt von Web 14.1.0
nichts.

**Effektive Besatzung:** Für jede Rolle gilt — bei abweichender Besatzung und
belegtem Einsatzfeld der Wert vom Einsatz, sonst der Wert vom Diensttag. Woher der
Wert stammt, wird nicht ausgewiesen; in dieser Tabelle zählt nur, wer den
Einsatz gefahren oder geflogen ist.

**Fette Schrift und Fensterfixierung** sind nicht gesetzt. Die mitgelieferte
freie Ausgabe von SheetJS kann Zellformatierung und fixierte Fenster nicht
schreiben; eine Datei, die es vorgibt, wäre schlechter als eine ohne.
Spaltenbreiten, Autofilter und echte Datumszellen funktionieren.

---

## 3. CSV (Standard)

Ein ZIP-Archiv:

```
LIESMICH.txt         Aufbau, Formate, Erzeugungsdatum, App-Version, Zeitzone
felder.csv           jedes Feld jeder Tabelle:
                     datei;feld;typ;einheit;personenbezogen;beschreibung
einsaetze.csv        eine Zeile je Einsatz — vollständig
diensttage.csv       eine Zeile je Diensttag, auch ohne Einsatz
ruhezeiten.csv       eine Zeile je Ruhesegment
tracks/              nur mit personenbezogenen Angaben und aktiviertem Haken
  mission_000042_2026-03-14_1150.gpx
  rest_000007_2026-03-14_1330.gpx
```

Die Liste zeigt den Inhalt, nicht die Reihenfolge im Archiv; die ist nicht
zugesagt. **Seit Web 25.0.0 stehen die Spuren vorn**: Jede GPX-Datei geht
gleich nach dem Öffnen ins Archiv, statt bis zum Packen im Speicher zu
liegen, und die Tabellen folgen am Ende, weil sie die Dateinamen der Spuren
nennen (Backlog Nr. 569).

### 3.1 CSV-Konventionen

Gelten für alle drei Tabellen:

- Trennzeichen **Semikolon**, Zeichensatz **UTF-8 mit BOM**, Zeilenende `CRLF`.
  So öffnet die Datei in Excel per Doppelklick spaltenrichtig und wird von
  `pandas.read_csv(sep=';')` ohne weitere Angaben gelesen.
- Quoting nach RFC 4180: Felder mit `;`, `"` oder Zeilenumbruch stehen in
  Anführungszeichen, enthaltene Anführungszeichen sind verdoppelt.
- **Formelschutz (seit Web 4.6.0):** Ein Textwert, der mit `=`, `+`, `-`, `@`,
  Tabulator oder Wagenrücklauf beginnt, bekommt einen vorangestellten
  Apostroph. Er gehört **nicht zum Wert**, sondern verhindert, dass ein
  Tabellenprogramm die Zelle als Formel ausführt — das tun Excel und
  LibreOffice auch bei einer Zelle in Anführungszeichen, weil das Quoting zum
  Dateiformat gehört und nicht zum Zellinhalt.
  **Zahlen sind ausgenommen:** Ein Wert der Form `-12` oder `-3.5` bleibt
  unverändert und damit eine Zahl. Wer die Dateien maschinell liest, entfernt
  einen führenden Apostroph aus Textspalten.
  Der XLSX-Weg (Profile Standard und GuteSeele) ist **nicht** betroffen und
  bekommt deshalb auch keinen Apostroph: Dort entstehen echte Zellen vom Typ
  Zeichenkette, die per Dateiformat nie als Formel gelesen werden.
- Genau **eine** Kopfzeile mit stabilen technischen Namen. Keine Titelzeile,
  keine Leerzeile — die Datei ist maschinenlesbar, nicht hübsch.
- **Zeitstempel:** ISO 8601 mit Zonenversatz, z. B. `2026-03-14T11:50:00+01:00`.
  Zusätzlich gibt es je Tabelle die Bequemlichkeitsspalten `datum` und
  `uhrzeit_ortszeit`.
- **Datum ohne Zeit:** `JJJJ-MM-TT`.
- **Wahrheitswerte:** `1` / `0`, nie `Ja`/`Nein`.
- **Leere Werte:** leeres Feld. (Anders als in Excel (Standard), wo `-` steht:
  Dort liest ein Mensch, hier würde `-` von jedem Importer als Text
  eingelesen.)
- **Dezimaltrennzeichen: Punkt.** Das Semikolon als Feldtrenner würde zwar auch
  das deutsche Komma erlauben, aber dann liest jedes nicht-deutsche Werkzeug
  falsch. Der Punkt ist eindeutig.
- Mehrfachwerte in einer Zelle mit `|` getrennt, ohne Leerzeichen.

### 3.2 Stabiler Spaltensatz

Der Spaltensatz hängt **nicht** am Haken „Personenbezogene Angaben
einschließen". Ohne Haken bleiben alle Spalten der Schranke (Abschnitt 0)
vorhanden und leer — seit Web 5.8.0 sind das nicht mehr nur die
`pat_`-Spalten, sondern auch die Besatzung, `bw_info`, `other_ema`, die
Notizen, die Phasenkoordinaten und `hoehe_einsatzort_m`.

Nur der Ordner `tracks/` fehlt in diesem Fall ganz. Das ist kein Bruch mit der
Regel: Er ist keine Spalte, sondern eine Menge von Dateien, und ein leerer
Ordner wäre keine Information, sondern eine Frage.

Mit Web 3.3.0 hat sich der Satz um eine Spalte verschoben — nicht in der Zahl,
aber in der Zuordnung: `site_desc` ist aus dem ungeschützten Bereich
verschwunden und als `pat_ort_beschreibung` in den geschützten gewandert. Ohne
Haken ist die Beschreibung also nicht mehr enthalten. Beim **Zurücklesen** wird
die alte Kopfzeile `site_desc` weiterhin angenommen und auf dasselbe Ziel
abgebildet, damit Exportdateien früherer Versionen lesbar bleiben; der Wert
landet dann ebenfalls im verschlüsselten Block. Ein Programm, das diese
Dateien einliest, muss deshalb nicht zwei Fälle unterscheiden. `felder.csv`
beschreibt immer den vollen Formatumfang.

(Excel (Standard) verhält sich bewusst anders: Dort entfallen die geschützten
Spalten, weil eine dauerhaft leere Spalte für eine lesende Person nur Ballast
ist.)

### 3.3 Gewollte Redundanz

`rettungsmittel`, `standort` und die Tagesbesatzung stehen in `einsaetze.csv`
**und** in `diensttage.csv`. Das ist Absicht: Wer nur die Einsatztabelle einliest,
soll ein vollständiges Bild haben, ohne nachschlagen zu müssen.

**Bei Abweichungen gilt `einsaetze.csv`.** `diensttage.csv` wird nur für Tage ohne
Einsatz und für Tagesnotizen gebraucht.

**Effektive Besatzung:** `crew_p1` bis `crew_other` in `einsaetze.csv` sind die
Namen, die für diesen Einsatz tatsächlich gelten — bei gesetztem
`crew_abweichend` und belegtem Einsatzfeld der Wert vom Einsatz, sonst der Wert
vom Diensttag. Die `tag_crew_`-Spalten daneben führen den unveränderten Wert des
Diensttags, sodass sich beides gegeneinander halten lässt.

### 3.4 Struktur von `rea_json`

Ein JSON-Array, auch bei nur einer Sitzung; leer, wenn keine Reanimation
dokumentiert ist. Zeitstempel im selben Format wie die übrigen Spalten.

```json
[{"beginn":"2026-03-14T11:02:00+01:00",
  "ereignisse":[{"typ":"adrenalin","bezeichnung":"Adrenalingabe",
                 "zeit":"2026-03-14T11:05:00+01:00"}]}]
```

`typ` ist der gespeicherte Schlüssel, `bezeichnung` der Klartext. Beide sind
enthalten: der Schlüssel für den Rückimport, der Klartext für Menschen, die die
Datei ohne diese Dokumentation öffnen. Beim Rückimport wird `bezeichnung`
verworfen — maßgeblich ist `typ`.

### 3.5 GPX-Dateien

- GPX 1.1, ein `<trk>` mit einem `<trkseg>` je Datei.
- Je Punkt `<trkpt lat lon>` mit `<ele>` (falls vorhanden) und `<time>` in UTC
  (`...Z`) — so schreibt es der Standard, und alle Programme erwarten es so.
- `<name>` = `Einsatz <id> — <Datum> <Uhrzeit>` bzw. `Ruhezeit <id> — …`.
  Kein Patientenbezug.
- `<metadata><time>` = Erzeugungszeit des Exports.
- **`creator` benennt die _Software_, nicht die Installation** — seit Web
  20.8.0 in der Form `Gen-EM NAdoku <Fassung>`, etwa
  `creator="Gen-EM NAdoku 20.8.0"`.

  > **Warum das ausdrücklich dasteht.** Seit Web 20.8.0 hängt der Name dieser
  > Anlage an einer Einstellung (`instanz_kurz()`, siehe `docs/Technik.md`
  > 13.2) und lässt sich umbenennen. **Dieses Feld ist davon ausgenommen**, und
  > zwar nach dem Format selbst: GPX 1.1 beschreibt `creator` als *„the name
  > and URL of the software that created your GPX document"* — es benennt das
  > **erzeugende Programm**. Wer die Anwendung aufsetzt, hat sie nicht
  > geschrieben; sein Name gehört in `<metadata>`, nicht hierher.
  >
  > Ohne diesen Absatz wäre der Wert das, was er bis Web 20.7.0 war: ein
  > **Überbleibsel**. Eine umbenannte Installation lieferte Dateien aus, die
  > weiterhin „Gen-EM NAdoku" sagten — weder der Name der Installation noch
  > ein bewusst gewählter Softwarename.

  **Die Fassung steht mit dabei**, weil diese Anwendung GPX auch wieder
  **einliest** (`api/gpx_import.php`): Eine Datei, die nach einem Jahr
  zurückkommt, sagt damit selbst, welche Fassung sie geschrieben hat.

  **Zwei Stellen schreiben den Kopf** und müssen denselben Wert erzeugen:
  `server/assets/gpx.js` (Spur-Download; bis Web 22.2.0 `gpx_creator()` in
  `server/gpx_lib.php`) und `server/assets/export.js` (großer Export). Beide
  nehmen die Fassung aus `<html data-webversion>`. **Das Format des
  Spur-Downloads hat sich mit dem Umzug in den Browser nicht geändert**
  (S11-05d): dieselben Elemente, Beschreibungen und Dateinamen, Byte für Byte
  gegen `tools/proben/gpx/soll/` gemessen. Einzige Ausnahme: Eine Koordinate
  unter 1e-4 schrieb der Server als `1.0E-7` — kein gültiges `xsd:decimal` —,
  der Browser schreibt `0.0000001`.

  **Für den Referenzvergleich** ist die **Fassung** maskiert, der **Name**
  nicht (`tools/referenzdatensatz/vergleich/normalisieren.py`) — genau wie
  `App-Version:` in der LIESMICH. Sonst meldete der Kreislauf bei jeder
  Auslieferung 204 Unterschiede, einen je GPX-Datei des Referenz-Exports.
- Einsätze ohne Punkte bekommen **keine** Datei; `track_datei` bleibt leer.
- **Nur mit personenbezogenen Angaben** (seit Web 5.8.0, A9). Ein Track
  endet am Einsatzort und nennt ihn genauer als jede Koordinatenspalte — der
  bodengebundene so gut wie der luftgebundene. Ohne
  den Haken bietet die Oberfläche die GPX-Wahl gar nicht erst an, und
  `api/export_data.php` weist die Anfrage `action: 'track'` mit
  `error: 'personenbezogen'` ab — die zweite Schranke ist die wirksame.

### 3.6 `herkunft`, `edited` und `manual`

Drei Spalten, die nach einer Angabe aussehen und drei verschiedene Dinge sagen:

| Spalte | Antwortet auf | Ändert sich später |
|---|---|---|
| `herkunft` | Wie ist der Einsatz entstanden? | nein, wird beim Anlegen vergeben |
| `edited` | Wurde er danach verändert? | ja, sobald jemand ihn bearbeitet |
| `manual` | Darf die Uhr ihn noch überschreiben? | ja, als Nebenwirkung einer Bearbeitung |

> **Das Feld der Exportdatei heißt `manual`, die Datenbankspalte dahinter
> `uhr_gesperrt`** (seit Web 20.25.0, Backlog Nr. 238 — `MANUAL` ist in
> MySQL 8.4.0–8.4.10 ein reserviertes Wort). `api/export_data.php` bildet
> die Spalte per Alias auf den Dateinamen ab. **Am Format ändert sich
> nichts**: Bestehende Auswertungen und der Rückimport laufen unverändert
> weiter, und alte Exportdateien bleiben gültig.

**Der Wertevorrat von `herkunft`** — sechs Werte seit Web 14.0.0, **einer je
Client-App**:

| Wert | Bedeutung |
|---|---|
| `uhr` | Garmin-Uhr-App |
| `handy` | Android-App auf dem Handy |
| `wear` | an der Wear-OS-Uhr begonnen — **gesendet hat ihn das Handy** |
| `manuell` | im Einsatzformular angelegt |
| `import` | aus einer Datei übernommen (CSV oder GPX) |
| `schnitt` | aus einem Ruhesegment herausgeschnitten (Handbuch, „Einen vergessenen Einsatz ausschneiden") |

**`uhr` bleibt die Garmin-Uhr-App, dauerhaft.** Eine künftige App eines anderen
Uhrenherstellers bekommt einen eigenen Wert und wird nicht unter `uhr`
einsortiert — sonst würde jede Auswertung, die auf `uhr` filtert, rückwirkend
mehrdeutig, ohne dass sich das der Datei ansehen ließe. Welcher Hersteller es
war, steht in `geraet_modell`.

**`handy` und `wear` kommen vom selben Gerät.** Die Wear-OS-App hat weder
Serveradresse noch Zugangsschlüssel; sie schickt ihre Ereignisse an das Handy,
und das Handy sendet. Der Unterschied sagt, *wo* der Einsatz begonnen wurde,
nicht *wer* ihn hochgeladen hat.

**Bis Web 14.0.0 gab es nur drei Werte**, und `handy` wie `wear` erschienen als
`uhr`; der Schnitt erschien als `manuell`. Wer Dateien aus der Zeit davor
auswertet, muss damit rechnen. Ein Wert, den diese Fassung nicht kennt, wird
**unübersetzt** ausgegeben — nicht als `uhr`.

Der Fall, an dem der Unterschied hängt: Ein von der Uhr aufgezeichneter Einsatz,
den jemand im Formular korrigiert, behält `herkunft = uhr` und bekommt
`edited = 1`. In der Datenbank bekommt er zusätzlich `uhr_gesperrt = 1` — in
der Exportdatei ist das die Spalte `manual` — nicht, weil er von Hand
angelegt worden wäre, sondern damit ein späterer Upload derselben Uhr die
Korrektur nicht wieder überschreibt. Wer die Herkunft auswerten will, nimmt
`herkunft`; `manual` ist ein Schutzschalter und taugt dafür nicht.

Die Einsatzansicht der Anwendung zeigt dieselben beiden Angaben als Kennzeichen
„Uhr / Handy / Wear / manuell / importiert / Schnitt" und zusätzlich „editiert".

### 3.6a `geraet_art` und `geraet_modell`

Seit Web 14.1.0 tragen `einsaetze.csv` **und** `ruhezeiten.csv` als letzte zwei
Spalten, **mit welchem Gerät** der Datensatz aufgezeichnet wurde:

| Spalte | Werte |
|---|---|
| `geraet_art` | `uhr` \| `handy` \| `sonstiges`; leer = unbekannt |
| `geraet_modell` | Modellname, z. B. `Google Pixel 8`; bei einer Uhr der Sammelname der Hardware, unter dem sie verkauft wird; leer = unbekannt |

Drei Dinge dazu, die man wissen muss:

**Es ist eine Momentaufnahme.** Beide Werte werden in dem Augenblick kopiert, in
dem der Datensatz entsteht, und danach **nie nachgezogen**. Ein Gerät, das
später neu koppelt oder anders aufgelöst wird, ändert an einem bestehenden
Einsatz nichts. Das ist Absicht: Die Angabe soll sagen, womit *damals*
aufgezeichnet wurde.

**Leer heißt unbekannt, nicht „kein Gerät".** Nur die Kopplung kennt Art und
Modell (seit Web 12.9.0). Von Hand angelegte, importierte und vor 12.9.0
gekoppelte Datensätze haben nichts zu melden; dort bleibt die Zelle leer. Das
Wort „unbekannt" steht bewusst nicht in der Datei — es wäre eine Aussage, wo
keine ist.

**Sie stehen am Ende und nicht neben `herkunft`.** Wer schon Auswertungen auf
diese Datei gebaut hat, zählt Spalten von links; und die beiden beschreiben
nicht den Einsatz, sondern das Gerät.

Beim **Rückimport** werden sie nicht übernommen (5.1) — wie `herkunft`.

**Einschränkung für Altbestand:** Für Einsätze, die vor dem 30.07.2026 angelegt
wurden, ließ sich `edited` nur dort zuverlässig herleiten, wo der Einsatz von
der Uhr stammt. Von Hand angelegte und importierte Einsätze starten mit
`edited = 0`, auch wenn sie tatsächlich bearbeitet worden sind — eine frühere
Bearbeitung ist rückwirkend nicht mehr feststellbar. Für diesen Altbestand ist
`edited` also als „mindestens" zu lesen, nicht als „genau". `herkunft` ist davon
nicht betroffen und für den gesamten Bestand belastbar.

### 3.7 `pat_alter` und `pat_geburtsdatum`

Die Anwendung führt das Alter auf zwei Wegen: Ist ein Geburtsdatum bekannt,
rechnet sie es bezogen auf den Einsatztag aus und speichert es **nicht**. Ist
keines bekannt — bei unbekannten Personen der Regelfall — lässt es sich von Hand
eintragen und liegt dann als `age` im `pat_blob`.

`pat_alter` führt genau diesen gespeicherten Wert und ist deshalb bei einem
Einsatz mit Geburtsdatum leer. Das ist Absicht: Ein zusätzlich hineingerechnetes
Alter wäre eine zweite Quelle für dieselbe Angabe und liefe auseinander, sobald
jemand das Geburtsdatum korrigiert. Wer das Alter für eine Auswertung braucht,
rechnet es aus `pat_geburtsdatum` und `datum` und greift auf `pat_alter`
zurück, wenn das Geburtsdatum fehlt — dieselbe Reihenfolge, die die Anwendung
selbst anwendet.

Excel (Standard) verhält sich umgekehrt und zeigt in der Spalte `Alter` immer
den angezeigten Wert: Dort liest ein Mensch, und eine leere Zelle neben einem
leeren Geburtsdatum wäre für ihn nur eine fehlende Angabe.

### 3.8 Feldlisten

> **Diese Listen stehen auch in der Exportdatei selbst.** `felder.csv` wird beim
> Erzeugen aus derselben Quelle gebaut wie die Spalten — wer eine Datei in der
> Hand hat, braucht dieses Dokument nicht. Es beschreibt den Stand von Web
> 14.1.0.

#### Die Besatzungsspalten entstehen aus dem Rollenkatalog

Sie stehen nicht fest, sondern folgen `CREW_ROLES` in `server/db.php` (E4). Zu
**jeder** Rolle des Katalogs gibt es eine Spalte, unabhängig davon, ob der
Diensttag sie anbietet — sonst hinge der Spaltensatz am Bestand, und zwei
Exporte desselben Kontos hätten verschiedene Köpfe (Abschnitt 3.2).

| Rolle | Kennung | Spalte im Diensttag | Spalte im Einsatz |
|---|---|---|---|
| Pilot 1 | `p1` | `tag_crew_p1` | `crew_p1` |
| Pilot 2 | `p2` | `tag_crew_p2` | `crew_p2` |
| HEMS-TC | `hems` | `tag_crew_hems` | `crew_hems` |
| Flugretter | `fr` | `tag_crew_fr` | `crew_fr` |
| Fahrer | `driver` | `tag_crew_driver` | `crew_driver` |
| Praktikant | `trainee` | `tag_crew_trainee` | `crew_trainee` |
| Sonstige | `other` | `tag_crew_other` | `crew_other` |

**Sieben statt fünf.** Bis Web 5.10.0 gab es nur die fünf Flugrollen als feste
Spalten `crew_p1 … crew_other`. Mit den bodengebundenen Rettungsmitteln sind
Fahrer und Praktikant dazugekommen; „Sonstige" ist dieselbe Rolle für beide
Arten (E6).

`tag_crew_*` ist die Besatzung des **Diensttags**, `crew_*` die **tatsächliche**
des Einsatzes — bei `crew_abweichend = 0` sind sie gleich (Abschnitt 3.3). Alle
Besatzungsspalten sind personenbezogen.

#### `einsaetze.csv`

| Spalte | Typ | Einheit | Pers. | Bedeutung |
|---|---|---|---|---|
| `einsatz_id` | int | — | nein | interne ID, Bezugsschlüssel für tracks/ |
| `diensttag` | date | — | nein | Datum des Diensttags (days.day) |
| `diensttag_id` | int | — | nein | interne ID des Diensttags — Bezugsschlüssel zum Blatt Diensttage |
| `datum` | date | — | nein | Datum des Einsatzes in Ortszeit — bei einem Dienst über Mitternacht NICHT identisch zu diensttag |
| `uhrzeit_ortszeit` | time | — | nein | Alarmzeit HH:MM, für Tabellenprogramme — **ohne Phase 2 der Einsatzbeginn** (seit Web 14.2.1; ein geschnittener Einsatz hat keine Alarmierung, und der eigene Import verlangt diese Spalte) |
| `herkunft` | text | — | nein | wie der Einsatz entstanden ist (missions.origin): uhr = Garmin-Uhr-App \| handy = Android-App \| wear = an der Wear-OS-Uhr begonnen, vom Handy gesendet \| manuell \| import \| schnitt = aus einem Ruhesegment geschnitten |
| `final` | 0/1 | — | nein | abgeschlossen |
| `manual` | 0/1 | — | nein | Schutz: Uhr überschreibt Metadaten/Phasen/Rea nicht mehr (Herkunft siehe Spalte herkunft). Datenbankspalte: `missions.uhr_gesperrt` |
| `edited` | 0/1 | — | nein | nach dem Anlegen verändert (missions.edited) — unabhängig von der Herkunft, nicht zu verwechseln mit manual |
| `rettungsmittel` | text | — | nein | Bezeichnung des Rettungsmittels (Diensttag, eingefroren) |
| `art` | text | — | nein | Art des Diensttags: luft \| boden \| (leer = ohne Zuordnung) |
| `standort` | text | — | nein | Standort (Diensttag, eingefroren) |
| `crew_abweichend` | 0/1 | — | nein | missions.crew_override |
| `beginn` | ts | — | nein | started_at |
| `ende` | ts | — | nein | ended_at |
| `dauer_min` | int | min | nein | Phase 2 → Phase 9, leer wenn unvollständig. **Nicht zu verwechseln mit der Dauer in der Oberfläche**, die seit Web 14.2.2 von `beginn` bis `ende` rechnet; diese Spalte bleibt bewusst die Spanne der *Phasen* |
| `strecke_m` | int | m | nein | Einsatzstrecke (distance_m) |
| `hoehenmeter_m` | int | m | nein | Höhenmeter (ascent_m) |
| `hoehe_einsatzort_m` | int | m | **ja** | Höhe des Einsatzorts |
| `transport_art` | text | — | nein | Transportart (missions.transport_mode): air \| ground \| ambulant — im Formular „Luft", „Boden", „Ambulant"; leer = nicht angegeben |
| `na_begleitung` | 0/1 | — | nein | NA-Begleitung beim Transport (entfällt bei „Ambulant") |
| `fehleinsatz` | 0/1 | — | nein | Fehleinsatz / Storno / Abbruch |
| `transport_dest` | text | — | **ja** | Transportziel (pat_blob.transport_dest.addr) — bis Web 22.3.0 nicht personenbezogen |
| `ziel_lat` | dec | — | **ja** | Koordinate der Zielklinik, am Einsatz eingefroren (pat_blob.transport_dest.lat) |
| `ziel_lon` | dec | — | **ja** | Koordinate der Zielklinik (pat_blob.transport_dest.lon) |
| `abfahrt_regel` | text | — | nein | Herkunft des Abfahrtorts (missions.start_src): base \| prev_site \| prev_dest \| manual; leer = keine Linie. Gespeichert ist die REGEL, nicht der Ort |
| `schockraum` | 0/1 | — | nein | Schockraum alarmiert |
| `secondary` | 0/1 | — | nein | Sekundärtransport |
| `winch` | 0/1 | — | nein | Windeneinsatz |
| `winch_cycles` | int | — | nein | Windenzyklen gesamt (Formular: „Cycles") |
| `winch_cycles_pat` | int | — | nein | Windenzyklen mit PatientIn (Formular: „Cycles mit PatientIn") |
| `winch_airload` | 0/1 | — | nein | Luftverladung |
| `bergwacht` | 0/1 | — | nein | Bergwacht beteiligt |
| `bw_unit` | text | — | nein | Bergwacht-Einheit |
| `bw_info` | text | — | **ja** | Bergwacht: Namen / Infos |
| `other_ema` | text | — | **ja** | Andere NotärztIn |
| `weitere_rettungsmittel` | text | — | nein | mission_resources.name, mit \| verkettet |
| `notizen` | text | — | **ja** | pat_blob.notes — **verschlüsselt** (seit Web 19.0.0); ohne entsperrte Sitzung bleibt die Spalte leer, auch mit gesetztem Haken |
| `pat_mission_no` | text | — | **ja** | Einsatznummer (pat_blob.mission_no) |
| `pat_nachname` | text | — | **ja** | pat_blob.last |
| `pat_vorname` | text | — | **ja** | pat_blob.first |
| `pat_geburtsdatum` | date | — | **ja** | pat_blob.dob |
| `pat_alter` | int | Jahre | **ja** | pat_blob.age — nur belegt, wenn kein Geburtsdatum vorliegt; sonst folgt das Alter aus pat_geburtsdatum und datum |
| `pat_diagnose` | text | — | **ja** | pat_blob.dx |
| `pat_ort_adresse` | text | — | **ja** | pat_blob.loc.addr |
| `pat_ort_lat` | dec | — | **ja** | pat_blob.loc.lat |
| `pat_ort_lon` | dec | — | **ja** | pat_blob.loc.lon |
| `pat_ort_beschreibung` | text | — | **ja** | pat_blob.site_desc (bis Web 3.2.0: Spalte site_desc) |
| `pat_start_adresse` | text | — | **ja** | pat_blob.start.addr — manueller Abfahrtort |
| `pat_start_lat` | dec | — | **ja** | pat_blob.start.lat |
| `pat_start_lon` | dec | — | **ja** | pat_blob.start.lon |
| `rea_json` | json | — | nein | Reanimationssitzungen mit Ereignissen, siehe 3.4; leer wenn keine Reanimation |
| `track_datei` | text | — | nein | relativer Pfad unter tracks/, oder leer |
| `track_punkte` | int | — | nein | Anzahl Trackpunkte |
| `geraet_art` | text | — | nein | Art des aufzeichnenden Geräts, festgehalten beim Anlegen (missions.geraet_art): uhr \| handy \| sonstiges; leer = unbekannt (3.6a) |
| `geraet_modell` | text | — | nein | Modell des aufzeichnenden Geräts, festgehalten beim Anlegen (missions.geraet_modell); leer = unbekannt. Wird NICHT nachgezogen, wenn das Gerät später anders aufgelöst wird |

**Was seit Web 6.0.0 neu oder anders heißt:**

| Spalte | Änderung |
|---|---|
| `diensttag`, `diensttag_id` | ersetzen `flugtag`. Der Diensttag ist keine Kalenderdatumsangabe mehr, sondern eine eigene Zeile mit eigener Kennung — mehrere pro Kalendertag sind zulässig. |
| `datum` | war bis Web 5.10.0 mit `flugtag` identisch. Jetzt das Datum des **Einsatzes**: Bei einem Dienst über Mitternacht sind die beiden verschieden. |
| `rettungsmittel` | ersetzt `hubschrauber`. |
| `art` | **neu** — `luft`, `boden` oder leer für einen Diensttag ohne Zuordnung. |
| `phase_03_ausruecken` | hieß `phase_03_abflug`. |
| `phase_07_ankunft_klinik` | hieß `phase_07_landung_krankenhaus`. |
| `transport_art`, `na_begleitung`, `fehleinsatz` | **neu** (Web 6.1.0). |
| `ziel_lat`, `ziel_lon` | **neu** — Koordinaten der Zielklinik, am Einsatz eingefroren. |
| `abfahrt_regel` | **neu** — gespeichert ist die **Regel**, nicht der Ort. |
| `pat_start_adresse`, `pat_start_lat`, `pat_start_lon` | **neu**, personenbezogen — nur bei `abfahrt_regel = manual` belegt. |
| `crew_driver`, `crew_trainee`, `tag_crew_driver`, `tag_crew_trainee` | **neu** aus dem Rollenkatalog. |

**Die beiden Phasenspalten sind eine Umbenennung, keine Ergänzung.** Wer eine
Auswertung auf `phase_03_abflug` gebaut hat, findet die Spalte nicht mehr. Der
**Rückimport** kennt die alten Namen weiterhin als Zweitnamen auf dasselbe Ziel
(Abschnitt 5.1) — eine alte Exportdatei verliert ihre Alarm- und Klinikzeit
also nicht.

**Auch der Dateiname hat sich geändert:** Er beginnt mit `nadoku_export_…`.
Dateien mit einem früheren Anfang lassen sich unverändert importieren; der
Import erkennt sie an der Kopfzeile, nicht am Namen.

#### `diensttage.csv`

| Spalte | Typ | Einheit | Pers. | Bedeutung |
|---|---|---|---|---|
| `diensttag_id` | int | — | nein | interne ID des Diensttags |
| `diensttag` | date | — | nein | days.day — Datum des Dienstbeginns, Sortier- und Anzeigewert |
| `dienst_beginn` | ts | — | nein | days.started_at — echter Dienstbeginn |
| `dienst_ende` | ts | — | nein | days.ended_at — echtes Dienstende |
| `rettungsmittel` | text | — | nein | Bezeichnung, eingefroren beim Anlegen (E8) |
| `art` | text | — | nein | luft \| boden \| (leer = ohne Zuordnung) |
| `standort` | text | — | nein | Standort, eingefroren beim Anlegen (E8) |
| `faehigkeiten` | text | — | nein | eingefrorene Fähigkeiten, mit Komma getrennt: winch, bergwacht |
| `notizen` | text | — | **ja** | days.notes |
| `anzahl_einsaetze` | int | — | nein | Anzahl Einsätze an diesem Diensttag im Export |

`diensttage.csv` hieß bis Web 5.10.0 `flugtage.csv`. Es führt jetzt eine
**eigene Kennung** (`diensttag_id`), auf die `einsaetze.csv` und
`ruhezeiten.csv` verweisen — das Datum allein benennt keine Zeile mehr, seit
mehrere Diensttage auf einem Kalendertag liegen können.

#### `ruhezeiten.csv`

| Spalte | Typ | Einheit | Pers. | Bedeutung |
|---|---|---|---|---|
| `ruhezeit_id` | int | — | nein | interne ID, Bezugsschlüssel für tracks/ |
| `diensttag` | date | — | nein | Datum des Diensttags, an dem das Ruhesegment hängt |
| `diensttag_id` | int | — | nein | interne ID des Diensttags — Bezugsschlüssel zum Blatt Diensttage |
| `beginn` | ts | — | nein | started_at |
| `ende` | ts | — | nein | ended_at |
| `dauer_min` | int | min | nein | ende − beginn |
| `final` | 0/1 | — | nein | abgeschlossen |
| `track_datei` | text | — | nein | relativer Pfad unter tracks/, oder leer |
| `track_punkte` | int | — | nein | Anzahl Trackpunkte |
| `geraet_art` | text | — | nein | Art des aufzeichnenden Geräts, festgehalten beim Anlegen (rest_segments.geraet_art): uhr \| handy \| sonstiges; leer = unbekannt (3.6a) |
| `geraet_modell` | text | — | nein | Modell des aufzeichnenden Geräts, festgehalten beim Anlegen (rest_segments.geraet_modell); leer = unbekannt |

Eine Spalte `herkunft` gibt es hier **nicht**: Das Ruhesegment trägt keine.
Gezählt werden Einsätze, und woher ein Segment stammt, sagt seine
Client-Kennung (JSON-Vertrag 8).

---

## 4. Excel (GuteSeele)

Erhält das bisherige Listenlayout für die Weitergabe an Dritte. Aufbau exakt wie
das Importprofil `ch17_jahresliste`:

- Titelzeile in F1: `Einsatzdokumentation Christoph 17 - <Jahr>`
- Zeile 2 leer, Kopfzeile in Zeile 3, Daten ab Zeile 4
- Spalten: Datum, Zeit, Name, Geb.dat, Vers., Einsatzort, RTW, Diagnose,
  Transport, Winde, HEMS, Pilot, Einsatz-Nr

Rückabbildung: `Datum` als `T.M.` ohne Jahr, `Zeit` als `HH:MM` Ortszeit, `Name`
als `Nachname, Vorname`, `Winde` als `j` bzw. leer, `RTW` aus den weiteren
Rettungsmitteln mit `, ` verkettet, `HEMS` und `Pilot` als effektive Besatzung.

**`Vers.` bleibt leer** — das Feld wird im System nicht geführt und wurde schon
beim Import bewusst verworfen. Es wird insbesondere *nicht* aus
„Sekundärtransport" hergeleitet.

Umfasst der Zeitraum mehrere Kalenderjahre, entsteht **je Jahr ein Blatt**,
benannt nach dem Jahr. Ohne personenbezogene Angaben bleiben `Name`,
`Geb.dat`, `Diagnose`, `Einsatzort` und seit Web 5.8.0 auch `HEMS` und `Pilot`
leer — die Datei behält ihr Layout, ist inhaltlich aber weitgehend leer.

Anders als Profil A entfallen die Spalten hier **nicht**: Die Spaltenfolge ist
von der Jahresliste vorgegeben und Teil des Vertrags mit dem Empfänger.

---

## 5. Rückimport

Zwei Formate auf derselben Seite unter „Import".

### 5.1 `export_csv_v1` — verlustfrei für Einsätze

Liest `einsaetze.csv`, wahlweise als einzelne Datei oder direkt aus dem `.zip`
(bei einem passwortgeschützten Archiv wird nach dem Passwort gefragt).
Übernommen werden alle Einsatzfelder, die Phasen 2–9 samt Koordinaten, die
weiteren Rettungsmittel und die Reanimationsdokumentation.

„Verlustfrei" heißt: für **Einsätze**, und mit den Ausnahmen unten. Bis Web
7.3.1 zählte dieser Abschnitt drei auf; gemessen sind es **sechs**. Jede trägt
die Zahl, mit der sie am Referenzdatensatz belegt ist (82 Einsätze, 95
Ruhesegmente, 15 Diensttage im Export).

**1. `einsatz_id` wird nicht übernommen.** IDs sind kontospezifisch; ein Import
in ein anderes Konto vergibt neue.

**2. GPX-Dateien werden nicht eingelesen** (gemessen 171×). Tracks stammen von
der Uhr und sind der Rohbestand; ein Rückspielen über den Export wäre ein
zweiter, schlechterer Weg neben dem Backup. Wer Tracks braucht, nutzt das
Backup. Folge in der Datei: `track_datei` bleibt leer, `track_punkte` steht auf
0 (je 76×).

**3. Rettungsmittel und Standort** werden wie bei jedem Import oben auf der
Seite ausgewählt (gemessen 51× an Einsätzen, 8× an Diensttagen). Ein
Kennzeichen aus der Datei würde sonst stillschweigend neue Stammdaten anlegen.
Daran hängen die Art (luft/boden), der Standort und die eingefrorenen
Fähigkeiten des Diensttags — und, weil der Rollensatz am Rettungsmittel hängt,
auch Besatzungsnamen einer Rolle, die die andere Art nicht kennt. Eine Datei
mit drei Rettungsmitteln fällt beim Rückimport auf **eines** zusammen.

**4. Ruhesegmente kommen nicht zurück** (gemessen 95 → 0). Für sie gibt es
keinen Importweg: Das Profil liest `einsaetze.csv`, und `ruhezeiten.csv` kennt
es nicht. Nach einem Umlauf ist die Tabelle leer. Das ist Bauart, keine Panne —
aber es stand bis Web 7.3.1 in keiner Fassung dieses Abschnitts.

**5. Der zweite Dienst eines Kalendertags geht verloren** (gemessen 15 → 13
Diensttage; die zweite fehlende Zeile ist ein Diensttag **ohne** Einsatz, der
nur in `diensttage.csv` steht). `gruppiere()` bündelt nach Kalendertag und legt
je Datum höchstens einen Diensttag an — obwohl seit Web 6.0.0 zwei Dienste an
einem Datum zulässig sind und die Datei mit `diensttag_id` den unterscheidenden
Schlüssel mitführt. Er wird bewusst nicht ausgewertet (`target: null`): Er ist
kontospezifisch wie `einsatz_id`. Eine Tabelle sagt sonst nichts darüber, ob
zwei Einsätze desselben Datums zu einem oder zu zwei Diensten gehören; eine
geratene Aufteilung wäre schlechter als eine, die jemand bewusst vornimmt
(`einsatz_verschieben.php`).

**6. Der Formelschutz-Apostroph bleibt im Wert stehen** (gemessen 3 Zellen,
Backlog Nr. 24). Der Export stellt Textwerten, die mit `=`, `+`, `-`, `@`,
Tabulator oder Wagenrücklauf beginnen, einen Apostroph voran (3.1); der
Rückimport entfernt ihn **nicht**. Nach einem Umlauf steht er im Bestand:
`@Leitstelle …` wird zu `'@Leitstelle …`.

Das ist die unauffälligste der sechs Ausnahmen, denn ein Kreislauftest sieht
sie nicht: Der nächste Export fügt keinen zweiten Apostroph hinzu (`'` ist kein
Formel-Anfangszeichen), die Datei sieht also unverändert aus, während der
gespeicherte Wert ein Zeichen länger geworden ist.

**Und sie wird bewusst nicht behoben.** Ein Import, der einen führenden
Apostroph entfernt, schafft den nächsten stillen Verlust — ein echtes `'` am
Textanfang verschwände. Wer die Dateien maschinell weiterverarbeitet, entfernt
den Apostroph selbst (3.1 sagt das auch); wer die Datei zurückspielt und den
Wert unverändert braucht, korrigiert die drei betroffenen Zellen im Formular.

Ebenfalls nicht übernommen werden **`herkunft`, `edited`, `geraet_art` und
`geraet_modell`**. Alle vier beschreiben, wie und womit ein Datensatz *in der
Installation entstanden ist, aus der die Datei stammt*. Beim Einlesen entsteht
er neu: Die Herkunft wird auf „importiert" gesetzt, der Bearbeitungsstatus beim
Aktualisieren eines bestehenden Einsatzes, und ein Gerät gibt es dabei nicht —
der Import läuft über das virtuelle Gerät des Kontos. Ein Wert aus der Datei
wäre an dieser Stelle eine Aussage über ein fremdes Konto.

**Unbekannte Spalten stören den Rückimport nicht.** Das Profil `export_csv_v1`
ordnet über Spaltennamen zu und geht über jede Kopfzeile hinweg, die es nicht
kennt; die Erkennungsschwelle zählt nur die Spalten, die es kennt. Eine Datei
aus Web 14.1.0 lässt sich damit auch von einer älteren Installation einlesen —
die zwei neuen Spalten fallen dort einfach weg.

Eine Exportdatei ohne die Spalte `edited` (Auslieferungen bis Web 3.3.2) oder
ohne `pat_alter` (bis Web 3.4.0) lässt sich unverändert einlesen — die
Formaterkennung zählt Treffer gegen die erwarteten Spaltennamen bei einem
Schwellwert von 20, und ein oder zwei fehlende von 78 ändern daran nichts.

**`diensttag` und `datum` werden beide gelesen** (seit Web 7.3.1), und sie tun
Verschiedenes: `diensttag` sagt, zu welchem Dienst ein Einsatz gehört
(Gruppierung, `day_id`); `datum` ist der Bezugstag der Alarmzeit. Bei einem
Dienst über Mitternacht weichen sie planmäßig voneinander ab — ein Einsatz um
01:38 des Dienstes vom 28. liegt am 29. Bis Web 7.3.0 wurde `datum` verworfen
und die Uhrzeit auf den Diensttag gerechnet; solche Einsätze landeten
24 Stunden zu früh. Übernommen wird das Datum nur, wenn es der Diensttag selbst
ist oder der Tag darauf — eine Datei ohne die Spalte oder mit einem unsinnigen
Wert verhält sich wie bisher.

**`final` und `ende` werden übernommen** (seit Web 8.0.0), und zwar in beide
Richtungen: beim Anlegen **und** beim Überschreiben. Beides ist **Zustand des
Einsatzes**, nicht Aussage über das Quellkonto — anders als `herkunft` und
`edited` darüber.

Dabei gilt eine Unterscheidung, die es vorher nicht gab: **eine fehlende Spalte
ist etwas anderes als eine leere Zelle.**

| | Wirkung |
|---|---|
| Spalte fehlt (Jahresliste, Excel) | wie bisher: `ende = Beginn`, beim Anlegen `final = 1`, beim Überschreiben bleibt `final` unangetastet |
| Zelle leer | Aussage: Ende offen (`NULL`), `final` wie in der Datei |

Bis Web 7.3.1 war beides ununterscheidbar, weil der Browser `ended_utc` immer
sendete und `api/import_commit.php` `final` als Literal `1` schrieb. Der einzige
nicht abgeschlossene Einsatz des Referenzdatensatzes kam damit als
abgeschlossen zurück — im Überschreiben-Modus auch dann, wenn er im Bestand
richtig stand. Jetzt sendet der Browser die beiden Felder nur, wenn das Profil
die Spalte führt.

> **Seit Web 19.0.0 liegt die Einsatznotiz im `pat_blob`.** Für das
> CSV-Format ändert sich die Spalte nicht — sie heißt weiter `notizen` und
> steht an derselben Stelle. Was sich ändert, ist ihre Herkunft und damit ihre
> Bedingung: Sie ist nur gefüllt, wenn **beides** zutrifft — der Haken für
> personenbezogene Angaben ist gesetzt **und** die Verschlüsselung ist in
> dieser Sitzung entsperrt. Beim Rückimport ist sie ein `sensitive`-Feld und
> wird im Browser verschlüsselt, bevor sie den Rechner verlässt.

**Mehrzeilige Notizen behalten ihre Zeilenumbrüche** (seit Web 8.0.0). Der
Parser `trim` zog jede Leerraumfolge auf ein Leerzeichen zusammen, und ein
Zeilenumbruch ist Leerraum: Der Text kam vollständig zurück, seine Gliederung
nicht. Für die Notizspalten gilt jetzt `trimMehrzeilig` — zusammengezogen wird
nur **innerhalb** einer Zeile. Bei einzeiligen Werten ist das Ergebnis
identisch; die Längengrenze bleibt 2000 Zeichen. Gemessen am Referenzdatensatz:
vier Notizen mit je einem Umbruch, 164/253/119/150 Zeichen, nach dem Umlauf
unverändert.

Dubletten werden zuerst über die Einsatznummer erkannt (clientseitig gegen die
entschlüsselten Bestandsdaten), hilfsweise über Tag und Alarmzeit.

**Eigenheit beim Rundlauf:** Der Export schreibt die *effektive* Besatzung. Ein
Einsatz, bei dem nur eine Rolle abwich und die übrigen vom Diensttag geerbt waren,
hat nach dem Rückimport alle Rollen ausdrücklich gespeichert. Die effektive
Besatzung und damit auch eine erneut exportierte Datei sind identisch — nur die
Speicherung ist expliziter.

### 5.2 `export_excel_v1` — verdichtet

Liest den Standard-Excel-Export (Kopfzeile in Zeile 3). Vor dem Import wird
angezeigt:

> Diese Datei enthält nicht alle Felder, die das System kennt. Nach dem Import
> bleiben leer: die Phasen Ausrücken, Ankunft Einsatzort, Ankunft PatientIn,
> Transportbeginn, Ankunft Klinik und Übergabezeit, sämtliche Koordinaten,
> die Reanimationsdokumentation, der Track (und damit auch die Kilometer)
> sowie ein von Hand eingetragenes Alter ohne Geburtsdatum. Für einen
> vollständigen Rückweg nutze den CSV-Export, für eine echte Wiederherstellung
> das Backup.

Die Aussagerichtung ist bewusst „bleibt leer" und nicht „geht verloren": Die
Angaben stehen in dieser Datei nie drin, es werden lediglich Felder nicht
befüllt.

**Ignorierte Spalten:** `Dauer` ist gerechnet, nicht gespeichert; sie zu
übernehmen würde zu Widersprüchen führen, sobald jemand eine Zeit korrigiert.
Die Spalte `Kilometer` (bis Web 5.10.0 `Flugkilometer`) wird ebenfalls
verworfen, weil der Wert aus dem Track stammt und ohne Track nicht
nachvollziehbar wäre.

`Alter` wird ebenfalls verworfen, aber aus einem anderen Grund: Die Spalte führt
mal einen gerechneten, mal einen gespeicherten Wert (siehe 2), und beim Einlesen
lassen sich die beiden Fälle nur über das Geburtsdatum derselben Zeile
auseinanderhalten. Ein gerechnetes Alter, das dabei versehentlich im `pat_blob`
landet, liefe bei der nächsten Korrektur des Geburtsdatums auseinander. Der
verlustfreie Weg ist `pat_alter` im CSV.

`Alarmzeit` setzt Phase 2, `Endzeit` setzt Phase 9. Eine Zeile für einen
**Diensttag ohne Einsatz** (nur Rettungsmittel, Standort und Datum gefüllt) legt den
Diensttag an, aber keinen Einsatz.

**Dieses Format führt weder `ende` noch `final`.** Für den Rückimport heißt das
(5.1, Tabelle): Beim Anlegen wird `ende = Beginn` gesetzt und der Einsatz gilt
als abgeschlossen; beim Überschreiben bleibt `final` unangetastet, `ende` wird
auf den Beginn gesetzt. Ein Einsatz, der im Bestand offen war, verliert dabei
sein leeres Ende — nicht durch einen Fehler, sondern weil die Datei zum Ende
nichts sagt und das Feld außerhalb der COALESCE-Schranke liegt (5.3). Wer den
offenen Zustand erhalten will, nimmt den CSV-Weg.

---

### 5.3 Rückimport ohne personenbezogene Angaben

Der Fall, der A9 überhaupt erst prüfbar gemacht hat (Prüfschritt P10): Jemand
exportiert **ohne** personenbezogene Angaben, arbeitet mit der Datei und spielt
sie später zurück — mit der Wahl **überschreiben** in der Importmaske.

Bis Web 5.7.0 hätte das die Besatzung gelöscht. `api/import_commit.php` setzte
beim Überschreiben jede Spalte unbedingt, und ein leerer Wert aus der Datei kam
als `NULL` im Bestand an. Der Export hätte die Angaben damit nicht nur nicht
enthalten, sondern auf dem Rückweg vernichtet.

**Seit Web 5.8.0 gilt:** Die Felder unter der Schranke werden beim
Überschreiben nur gesetzt, wenn die Datei tatsächlich etwas liefert
(`COALESCE(?, spalte)`) — dasselbe Muster, das der Diensttag-Pfad seit jeher
benutzt. Betroffen sind `crew_p1`…`crew_other`, `bw_info`, `other_ema`,
`notes` und `pat_blob`.

**Seit Web 22.4.0 führt der Browser den `pat_blob` zusammen** (entschieden
16.10.2026, E-S11-52): Beim Überschreiben bleibt jeder vorhandene Eintrag,
die Datei ersetzt nur, was sie selbst nennt. Bis dahin ersetzte ein Blob aus
der Datei den vorhandenen ganz; seit Transportziel und Ortshöhe darin liegen,
hätte eine Datei ohne Haken, die nur das Transportziel des Altbestands trägt,
Name und Diagnose gelöscht. (Bis Web 22.7.0 zogen dabei Transportziel und
Höhe aus den Klartextspalten des Altbestands in den Blob um.)

**Die Phasenkoordinaten und die Reanimation überleben das Ersetzen.** Der
Phasensatz wird weiterhin komplett ersetzt und nicht gemischt. Liefert die
Datei zu einer Phase keinen Ort, erbt die neue Phase den Ort der bisherigen
gleicher Phasennummer — der Reihe nach, weil mehrfache Einträge je Phase
erlaubt sind und der Export je Phase genau eine Spalte schreibt. Gibt die Datei
Koordinaten an, gelten ihre. Liefert sie keine Reanimation, bleibt die
vorhandene. Seit Web 22.4.0 geschieht beides im Browser, in der
Einsatzhülle; bis dahin rechnete der Server es in den Klartexttabellen.

**Der Preis, bewusst bezahlt:** Ein Feld unter der Schranke lässt sich per
Import nicht mehr gezielt **leeren**. Wer eine Notiz loswerden will, tut das im
Formular. Der umgekehrte Fehler wäre teurer — ein Formular vergisst einen Wert
je Einsatz, ein Import vergisst ihn für einen ganzen Jahrgang.

Felder **außerhalb** der Schranke (`bw_unit`, `distance_m`, die Flags …; bis
Web 22.3.0 auch `transport_dest`) sind davon nicht betroffen: Sie stehen in jedem Export, ein leerer
Wert ist dort eine Aussage.

---

## 6. Grenzen

- Höchstens **5000 Einsätze** je Export. Darüber meldet der Server einen Fehler
  und rät zu kleineren Zeiträumen.
- **Der Papierkorb ist in keinem Exportprofil enthalten** — gelöschte
  Einsätze, Ruhesegmente und Diensttage tauchen nirgends auf
  (`api/export_data.php` filtert `deleted_at IS NULL`). Ein Export ist eine
  Auswertung des aktiven Bestands, kein Backup.

  **Das Backup (`.edbak`) verhält sich seit Web 8.0.0 anders**: Es führt
  den Papierkorb und spielt ihn als Papierkorb zurück
  (`docs/Backup-Format.md` 2). Wer gelöschte Einträge erhalten will, nimmt
  also das Backup, nicht den Export — und diese Zeile steht hier, damit man
  das nicht ausprobieren muss.
- Tracks werden blockweise geladen (höchstens 25 auf einmal); bei vielen
  Einsätzen mit Track dauert der Aufbau entsprechend, der Fortschritt wird
  angezeigt.
