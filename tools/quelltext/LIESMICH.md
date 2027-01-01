# Quelltextprüfungen

**Anlass: Nr. 148, 170, 188, 205, 208, 238, 248, 283, 293, 315, 318, 560, 562** — achtzehn Prüfungen, die Quelltext lesen und im Tor laufen (E-PK-24), je Prüfung mit Anlass in der Tabelle.

## Aufruf
`bash tools/quelltext/pruefen.sh <name> [zusatz…]` — dazu `alle` · `--selbstprobe` · `--liste`

## Was es misst

| Name | Prüft | Anlass |
|---|---|---|
| `installweiche` | die Weiche in `install.php` | PP-1 |
| `sitzungshaertung` | Sitzungsflaggen und ihre Setzstellen | Nr. 205 |
| `csp` | Kopfzeilen gegen `kopfzeilen_lib.php` | 15.09.: Meldeweg tot |
| `jobregister` | Registerzeilen gegen `jobs_lib.php` | Nr. 208 |
| `migrationsregister` | Migrationen gegen `schema.sql` | Nr. 238 |
| `behandler` | die drei Behandler des Fehlerprotokolls in `db.php` | Nr. 248 |
| `linkprobe` | jeder Verweis nennt einen Parameter, den sein Ziel liest | Nr. 148, 151 |
| `vollstaendigkeit` | Klasse ohne Regel, Wert außerhalb `:root`, `style=`; Ton ohne Regel (auch über eine Bedingung); Selektor, dessen Klasse niemand setzt | Nr. 36, 179, 227, 331 |
| `textprobe` | **sechs Regelklassen** in sichtbarem Text: Luftbegriffe, Binnen-I, E-Mail-Adressen, Netzadressen, reale Namen — diese auch in Kommentaren und im Stylesheet —, und die Zusage der Verschlüsselung, **satzweise** gelesen (Sicht `satz`, seit R17-18), auch in den Store-Texten (Bereich `g`) | B-S4-06, E-PK-08, Nr. 283, F-R17-58 |
| `bestand` | jedes Werkzeug unter `tools/` gegen `Pruefablauf.md` 6, Regeln (`REGELN`): Form, Anlass, gerufen, keine lose Datei, keine Backlog-Nummer zweimal; eingehängt in `SELBST`, Tabelle, `pruefablauf.json` und die Tabelle in 4; keine Probe ohne Anlage lädt `db.php`, jeder Riegel steht im Tor; die vier erzeugten Tabellen in `Design.md` sind die Ausgabe von `design.py` (seit R4-25) | Nr. 209, 293, 315, 329 |
| `pysyntax` | jedes Python-Werkzeug unter `tools/` übersetzt, auch mit Warnungen als Fehler | Kette II/AP4: `zustand.py`; Nr. 318 |
| `handbuch` | Handbuch, Betreiberhandbuch und „Was ist NAdoku" rendern, UTF-8 streng, kein fremdes Bild | P5b/AP8 |
| `anker` | jeder Verweis auf Handbuch und Betreiberhandbuch trifft eine Stelle des gerenderten Dokuments — aus `server/`, aus den Dokumenten selbst und von den drei gedruckten Blättern | Nr. 188 |
| `kennzeichnung` | Schloss an jedem verschlüsselten Feld in Formular und Leseansicht, gegen `kennzeichnung-soll.md`; Kleinzeile an jedem Klartext-Freitextfeld des Katalogs | Nr. 170 |
| `fremdsummen` | die SHA-256 im Herkunftskopf jeder Datei unter `server/assets/vendor/`, nachgerechnet ohne den Kopf und gegen die Tabelle in `Lizenzen.md` 3; seit KA-01 auch jede Zeile der zwei Listen unter `server/vendor/` (keine Datei daneben), `Parsedown.php` und die Gradle-Wrapper-JAR | F-R17-50, -51, F-KA-26 |
| `druckblatt` | kein Formular und kein Abruf schickt an `notfallblatt.php` oder `codeblatt.php`; beide lesen keinen Anfragewert und weisen einen POST mit 400 ab | Nr. 560 |
| `dokumente` | jeder Pfad in den Dokumenten gegen den Baum (Ausnahmen mit Grund in `dokumente-ausnahmen.md`), Zahlen an Verzeichnissen gegen `ls`, keine „Stand:"-Kopfzeile, Gliederung von `Technik.md`; im Code jeder Abschnittsverweis („`Technik.md` 4.14") gegen die Überschriften | Nr. 188 |
| `schranken` | jede `*_lib/_teile/_dialog.php` trägt den Wächter (404 bei direktem Aufruf), kein `preg_match` mit `^…$` ohne `D`, die `.htaccess` sperrt Teile und `migrations/` | Nr. 562 |

## Was es braucht

`php`, `python3`, `bash`; für `handbuch` und `bestand` `cmark-gfm` (Ausbaustufe `web`) — fehlt es, ist `handbuch` rc 2 und `bestand` rot.
## Erwartete Zahl

`alle` → **18 von 18 grün**, `--selbstprobe` → **16 von 16**; ohne Schwelle. Die Textprobe meldet nur **neue** Treffer gegen `textprobe-altbestand.json` (neu schreiben mit `--altbestand-schreiben`, nie von Hand).

## Was es nicht kann

Browser und Anlage (dafür `tools/proben/`); `linkprobe` und `vollstaendigkeit` ohne Selbstprobe.
