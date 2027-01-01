## Diensttage und Einsätze {#dienste}

### Besatzung, Rollen und Fähigkeiten {#besatzung}

Ein Diensttag friert beim Zuordnen ein, was das Rettungsmittel an Rollen (`day_crew`) und Fähigkeiten (`day_capabilities`)
hat. Ein Rettungsmittel nur für diesen Dienst bekommt die Rollen seiner Betriebsart (`crew_roles_fuer_art()`), ein Dienst
ohne Rettungsmittel keine.

Die **wirksame Besatzung** eines Einsatzes ist je Rolle: bei `crew_override = 1` der Name aus `mission_crew`, falls dort
einer steht, sonst der aus `day_crew`. Kopiert wird nichts. Die Namensfelder sind Freitext mit Vorschlägen aus
`crew_presets`, weil gerade die Aushilfe nicht in den Stammdaten steht.

Drei Tore in `mission_fields.php` entscheiden, was das Formular zeigt (`mf_gates_erfuellt()`): `role_gate` (Rolle im
Dienst), `cap_gate` (Fähigkeit), `kind_gate` (Betriebsart).

- **Ein ausgeblendetes Feld wird trotzdem ausgegeben, nur mit `hidden`.** Fehlte es, läse das Speichern „leer" und
  überschriebe den Bestand.
- **Ein Tor versteckt, `show_if` leert** (§speichern). Ein Feld mit Inhalt bleibt auch hinter einem geschlossenen Tor
  sichtbar.
- **Bearbeiten folgt der Fähigkeit allein, Auswerten der Betriebsart und der Fähigkeit:** Ein bodengebundener
  Bergwacht-Dienst hat Windenfelder im Formular, aber keine Windenspalte in Tages- und Zeitraumübersicht. Die Suche
  filtert nicht nach Betriebsart, sie geht über den ganzen Bestand.

`api/day.php?vorschau=<vehicle_id>` liefert Rollen und Vorlagen zu einer noch nicht gespeicherten Wahl und schreibt
nichts; eingefroren wird erst in `dt_zuordnen()`. Die Rechteprüfung gilt auch für die Vorschau, sonst verriete sie Namen
fremder Standorte.

### Einsatz verschieben, Diensttag umdatieren {#umhaengen}

Beides liegt in `tageszuordnung_lib.php` und ist verschieden:

| | `tz_einsatz_verschieben()` | `tz_tag_datum_aendern()` |
|---|---|---|
| Anlass | Einsatz am falschen Dienst | Uhr war falsch gestellt |
| Zeiten | bleiben | wandern mit |
| Umfang | ein Einsatz | Dienst mit Einsätzen, Ruhesegmenten, Phasen, Spuren, Sperrvermerken, Papierkorb |

- Verschoben wird um den Abstand der **Ortsmitternachte**, nicht um Tage × 86 400 Sekunden. Nur so bleibt die Ortszeit
  über eine Zeitumstellung stehen.
- `track_stuecke.ts_von` und `ts_bis` sind vorzeichenlose Unix-Zeiten; eine Verschiebung unter null wird vorher geprüft.
- Die Auskunft auf beiden Seiten zeigt nur an. Ihre Listen sind gedeckelt und können veralten; geprüft wird beim Schreiben.
- Kein automatischer Weg ändert den Diensttag eines bestehenden Einsatzes, auch kein erneuter Upload des Geräts.

### Auswertung: Zeitraum und Suche {#auswertung}

`api/range.php` liefert die Einsätze eines Zeitraums ohne Spuren, dazu Diensttage nach Art (`tage_art`, auch solche ohne
Einsatz) und die Fähigkeiten der Luftdienste. Ort, Alter und Diagnose entschlüsselt der Browser.

**Die Suche filtert vollständig im Browser.** Der Server sieht die geschützten Felder nicht, und ein Nachname im Suchfeld
ist selbst ein Patientendatum. `api/suchindex.php` nimmt keine Suchbegriffe an und liefert den ganzen Bestand, ohne
Spuren und Phasen, mit fünf Abfragen unabhängig von der Menge.

- Der Filterzustand steht im **Fragment** der Adresse, nie im Query-String: Fragmente erreichen kein Zugriffsprotokoll.
  Die Kurznamen der Filter stecken in verschickten Links und bleiben, wie sie sind.
- Beide Seiten zeigen höchstens 200 Zeilen und öffnen diese zuerst (`EdPat.listeLaden()`). Sortiert die Tabelle nach
  einem geschützten Feld, wird alles am Stück geöffnet.
- Standort und Rettungsmittel kommen aus der eingefrorenen Kopie am Diensttag, damit auch Dienste mit inzwischen
  gelöschten Stammdaten auffindbar sind.
- Ein Alter wird mit `alterAnzeige()` angezeigt (Geburtsdatum, sonst gespeichertes Alter). `alterAm()` kennt nur das
  Geburtsdatum und ist für Entscheidungen da.

Drei Tageslisten sind gedeckelt (Leiste 500, `api/day.php` 120, Verschieben 400) und sagen es. Sie fragen je einen Eintrag
mehr ab, als sie zeigen.

**Filter** stehen in der Liste `FILTER` in `suche.php`; Fragment, Zählung, Plaketten und Aufklappen leiten sich daraus
ab. Ein Filter mit `spalte` erscheint, wenn der **ganze** Bestand dort etwas führt (nicht die Trefferliste, sonst hüpfte
die Spalte beim Tippen). Hängt das Feld an einer Fähigkeit, entscheidet sie, damit auch „Winde: nein" suchbar ist. Ein
Filter aus einem geteilten Link bleibt immer sichtbar. Aufgegebene Kurznamen (`hk`, `re`, `rt`, `hv`, `hb`) werden nicht
neu vergeben.

**Freitextsuche** (`suchtext.js`): UND, ODER, NICHT, Phrasen und Klammern. Der Parser bemängelt nichts, weil bei jedem
Tastendruck halbfertige Ausdrücke ankommen; Undeutbares fällt auf „alle Wörter" zurück. `hervor()` bekommt den Text
**bereits maskiert** und umschließt nur; andersherum würde ein `<` aus einer Diagnose zu Markup.

### Die gemeinsame Einsatztabelle {#einsatztabelle}

`missiontable.js` zeichnet Tagesübersicht, Zeitraum und Suche, als Tabelle und als Kacheln aus demselben Bestand.
`ui_tabellen_bootstrap()` steht davor und liefert Symbole und Katalogspalten. Eine Spalte ist ein Eintrag in `SPALTEN`.

- `day_col` im Feldkatalog bringt ein Feld in jede Tabelle: einen Haken als Plakette unter „Merkmale", Text als Spalte.
- `opts.ohne` nennt, was eine Seite nicht führt; `setSpaltenBestand()` und `setFaehigkeiten()` sagen, worüber `nurWenn`
  entscheidet. Ohne den zweiten Aufruf zählt allein der Einsatz.
- Begrenzt ist nur die Anzeige (`opts.seite`), sortiert und gezählt wird die volle Liste. Wer zu einer Zeile springt, ruft
  `zeigeEinsatz()`, das nachlädt.
- Sortiert wird nach `start_sort` (Datum und Uhrzeit). `start_hhmm` allein stellt 01:10 vor 23:50.

In der Zeitraumübersicht erscheint die Wahl Gemischt, Luft, Boden nur, wenn beide Arten vorkommen; maßgeblich sind die
Diensttage. „Gemischt" zeigt vier Kacheln, weil Kilometer und Dauern sich über beide Arten nicht sinnvoll addieren.

### Papierkorb und Überschneidungen {#papierkorb}

Einsätze, Ruhesegmente und Diensttage tragen `deleted_at`; jeder Lesepfad filtert darauf, nur das Backup führt den
Papierkorb mit. `trash_lib.php` bündelt Löschen und Wiederherstellen, der Job `aufraeumen` entfernt nach `TRASH_DAYS` (90).

**Ein aktiver Einsatz an einem gelöschten Diensttag ist ausgeschlossen,** er wäre in der Suche sichtbar und sonst
nirgends. Das halten vier Stellen: `trash_restore_mission()` lehnt ab, `ingest.php` legt für ein sendendes Gerät einen
neuen Dienst an, `trash_purge_day()` nimmt alles am Tag mit und nennt es vorher, und das Einspielen eines Backups prüft es.
Uploads zu Einträgen im Papierkorb werden quittiert und verworfen; erst endgültiges Löschen schreibt nach `deleted_refs`.

`dt_ueberlappungen()` meldet Dienste, die sich um mehr als `DT_UEBERLAPPUNG_MIN` (15 Minuten) überschneiden: Zwei Geräte
am selben Dienst legen zwei Diensttage an. Ein laufender Dienst endet dabei „jetzt", gerechnet in SQL.

### Schutz bearbeiteter Einsätze {#uhr-gesperrt}

Speichern im Formular, Handanlage und Import setzen `uhr_gesperrt`. Danach ändert ein Upload weder Angaben noch Phasen;
GPS-Punkte laufen weiter ein. `origin` (`watch`, `manual`, `import`) ändert sich nie, `edited` sagt, ob nachbearbeitet
wurde. Uhrzeiten im Formular sind Ortszeit; eine, die kleiner ist als die vorige, gehört zum nächsten Tag.

### Import {#import}

Dateien werden **nie hochgeladen**, sie enthalten Patientendaten. Alles bis zum letzten Schritt läuft im Browser:

1. SheetJS liest `xlsx`, `xls`, `csv`, `ods`.
2. `import_profiles.js` beschreibt je Format, welche Spalte in welches Feld geht. Ein neues Format ist ein Eintrag dort.
3. `import.js` rechnet und prüft, ohne Oberfläche und Netz.
4. `import_ui.js` zeigt die Prüftabelle, löst Konflikte und verschließt: geschützte Angaben in den `pat_blob`, Phasenorte
   und Reanimation in die Einsatzhülle.
5. `api/import_commit.php` mit `check` bekommt nur Datum und Uhrzeit und liefert vorhandene Blöcke, gegen die der Browser
   Nummern vergleicht. `commit` schreibt in einer Transaktion.

- **Zeiten aus Excel nie über `Date`:** Excel zählt ab 1899, und die damalige Zonenzeit verschiebt still um 53 Minuten.
- **Jeder importierte Einsatz bekommt Phase 2,** sonst lässt er sich im Formular nicht bearbeiten.
- **Überschreiben löscht nichts, was die Datei nicht kennt** (`COALESCE(?, spalte)`); Felder lassen sich per Import
  deshalb nicht leeren. Geht der vorhandene Block nicht auf, verweigert der Browser die Übernahme.
- **Der Browser rechnet die Phasenliste mit,** der Server vergleicht sie nach dem Schreiben und bricht bei einer Abweichung
  ab (409 `ortsdaten`). Die Hülle trüge sonst Orte zu anderen Phasen.

### Export {#export}

`api/export_data.php` liest nur: `action=meta` liefert Dienste, Einsätze und Segmente (höchstens 5 000 Einsätze),
`action=track` Spuren für höchstens 25 Kennungen. `export.js` entschlüsselt und baut die Datei, verpackt mit AES-256.
Felder und Aufbau: `Export-Format.md`.

- Ohne den Haken „Personenbezogene Angaben einschließen" (`patient` in der Anfrage) werden die Felder auf dem Server
  nicht gelesen und im Browser noch einmal entfernt (`entpersonalisieren()`). Das CSV behält die Spalten, leer; `tracks/`
  fehlt ganz.
- Die Spaltenköpfe in `SPALTEN_A` (`export.js`) und `expectedHeaders` im Importprofil müssen Wort für Wort gleich sein,
  sonst lässt sich der eigene Export nicht zurücklesen.
- SheetJS kennzeichnet Datumszellen als `'n'`; eine Prüfung auf `'d'` greift nie. Fettschrift und fixierte Zeilen kann die
  freie Fassung nicht schreiben.
- Die Kennzeichen im Dateinamen stehen nur außen. Die Namen im Archiv sind Teil des Formats.
