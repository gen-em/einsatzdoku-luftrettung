# Gen-EM NAdoku

Dokumentation von Notarzteinsätzen — **luftgebunden wie bodengebunden**
(RTH, NEF, NAW). Eine Uhr-App (derzeit für Garmin-Uhren — rund hundert
Modelle laut `watch/manifest.xml`, gebaut und geprüft an Fenix 6 Pro,
Forerunner 945, Venu 3s) erfasst Einsatzphasen, GPS-Tracks und
Reanimations-Ereignisse und lädt sie auf einen eigenen Server; die Web-App
(PHP/MySQL) zeigt **Diensttage**, Einsätze und Rea-Protokolle und erlaubt
Nachtragen/Bearbeiten. Name, Geburtsdatum, Alter, Diagnose, Einsatznummer,
Adresse, Koordinate und Beschreibung des Einsatzorts, der manuelle Abfahrtort
und die Notizen des Einsatzes sind **Ende-zu-Ende-verschlüsselt** (Schlüssel aus dem
Login-Passwort, Wiederherstellungsschlüssel als Rettungsanker). Seit Web 22
ebenso die **GPS-Daten**, die **Koordinate jeder Einsatzphase**, der
**Verlauf einer Reanimation**, das **Transportziel** samt Koordinate und die
**Höhe des Einsatzorts**: Uhr, Handy und Browser verschließen sie, bevor sie
etwas senden, öffnen kann sie nur der Browser des Kontos, und der Server
nimmt sie unverschlüsselt gar nicht an. Ein verschlüsseltes **Backup**
(.edbak) sichert alle Daten in eine Datei.

> **Was die Verschlüsselung nicht abdeckt.** Für den Server lesbar bleiben
> unter anderem die Notizen des Diensttags, die Zeiten und Nummern der
> Einsatzphasen, Strecke und Anstieg, Rettungsmittel und Standort,
> Einsatzmerkmale wie Transportart oder Fehleinsatz und die Namen der
> Besatzung — er sortiert, zählt und wertet damit aus. Wer weiß, wann ein
> Einsatz war, findet ihn darüber; Ort, GPS-Daten, Klinik und Reanimation
> findet er nicht. **Grenzen gehören dazu:** Uhr und Handy halten eine
> Aufzeichnung unverschlüsselt im Gerätespeicher, bis der Server sie
> angenommen hat; den Schlüssel, mit dem sie verschließen, bekommen sie ohne
> zweiten Kanal vom Server; und Adresssuche und Karte fragen fremde Dienste.
> Wer eine Installation betreibt, behandelt den Datenbankzugang entsprechend;
> Einzelheiten in `docs/Technik.md` 4.14 und im Bedrohungsmodell
> (`docs/Bedrohungsmodell.md`).

Zum Ausprobieren gibt es ein **Demo-Konto** mit erfundenen Daten
(`demo@gen-em.org` / `teekanne-wanderstock-58`), das sich 30 Minuten nach der ersten
Änderung selbst zurücksetzt. Es ist die **einzige** Stelle, an der die
Ende-zu-Ende-Verschlüsselung bewusst ausgesetzt ist — sein Schlüsselmaterial
liegt auf dem Server, damit die Rücksetzung funktioniert. Näheres im Handbuch
(Abschnitt 3.2) und in `docs/Technik.md` 4.21.

**Einen Demo-Knopf auf der Anmeldeseite gibt es bewusst nicht** — die
Zugangsdaten stehen hier und im Handbuch, und das genügt. Eine BetreiberIn
kann die Demo-Anmeldung seit Web 20.18.0 **abschalten** (Betrieb →
Servereinstellungen → Konten); der Bestand bleibt dabei liegen, abgeschaltet
wird nur der Weg hinein.

## So sieht es aus

| | |
|---|---|
| ![Tagesübersicht am Schreibtisch](docs/bilder/tagesuebersicht-desktop.png) | **Tagesübersicht**, 1920 px: links die Diensttage nach Jahr und Monat, oben die Angaben des Tages, darunter die Einsatztabelle, rechts die Karte. |
| ![Tagesübersicht auf dem Handy](docs/bilder/tagesuebersicht-mobil.png) ![Die Schublade](docs/bilder/schublade-mobil.png) | **Dasselbe bei 414 px.** Aus der Tabelle wird eine Kachelliste, aus der Leiste eine Schublade hinter dem Menüknopf. Keine Seite läuft waagerecht aus dem Bild — in keiner der acht geprüften Breiten. |
| ![Einsatzansicht](docs/bilder/einsatzansicht-desktop.png) | **Einsatzansicht:** Phasen, Karte, geschützte Angaben. Diagnose, Alter, Einsatzort und die übrigen geschützten Angaben werden erst im Browser entschlüsselt. |
| ![Zeitraumübersicht](docs/bilder/zeitraum-desktop.png) | **Zeitraum:** Kennzahlen je Jahr oder Monat, darunter dieselbe Einsatztabelle wie in der Suche. |

## Dokumentation

| Dokument | Inhalt |
|---|---|
| [`docs/Handbuch.md`](docs/Handbuch.md) | Vorstellung und Bedienung aller Funktionen (Uhr + Web) |
| [`docs/Installation.md`](docs/Installation.md) | eine eigene Anlage aufsetzen und aktualisieren, Uhr und App dazu, eigene Auslieferung |
| [`docs/Betreiberhandbuch.md`](docs/Betreiberhandbuch.md) | Verwaltung und Betrieb einer Installation: Konten, Backups, Updates, Notfälle |
| [`docs/Technik.md`](docs/Technik.md) | Architektur, Datenmodell, Abläufe, Build, Deployment |
| [`docs/Technik-Gliederung-alt-neu.md`](docs/Technik-Gliederung-alt-neu.md) | eingefroren: die Abschnittsnummern von `Technik.md` bis R17-27 und ihre neuen — für Kommentare, Konzepte und Changelog |
| [`docs/Bedrohungsmodell.md`](docs/Bedrohungsmodell.md) | Was die Anwendung schützt, gegen wen, womit — und wo die Grenzen liegen; die Referenz für Review, S11 und die Rechtstexte |
| [`docs/CHANGELOG.md`](docs/CHANGELOG.md) | Änderungshistorie |
| [`docs/JSON-Vertrag.md`](docs/JSON-Vertrag.md) | Schnittstelle Uhr/Fremdquellen → Server |
| [`docs/Backup-Format.md`](docs/Backup-Format.md) | Aufbau der `.edbak` und was **nicht** darin steht |
| [`docs/Export-Format.md`](docs/Export-Format.md) | CSV- und Excel-Export, Rückimport |
| [`docs/Backlog.md`](docs/Backlog.md) | bewusst offene Punkte, je Eintrag mit Kopfzeile (Ziel, Stand, seit); Nummern sind dauerhaft |
| [`docs/Backlog-Erledigt.md`](docs/Backlog-Erledigt.md) | erledigte Punkte, wörtlich, samt dem Werdegang der Nummernvergabe |
| [`docs/konzepte/Pruefliste.md`](docs/konzepte/Pruefliste.md) | die offenen Handprüfungen der BetreiberIn, nach Bereich — eine Liste statt eines Prüfdokuments je Phase (seit PU-08) |
| [`docs/Design.md`](docs/Design.md) | Gestaltungsrichtlinie: Farben, Token, Schwellen, Symbole, Bausteine, Seitentypen — verbindlich für jede Oberflächenänderung |
| [`docs/Lizenzen.md`](docs/Lizenzen.md) | Bibliotheken, Schriften, Symbole und Dienste — Herkunft, Version, Lizenz |
| [`tools/uhr-pruefstand/geraete.md`](tools/uhr-pruefstand/geraete.md) | gemessenes Eingabeverhalten je Uhrmodell |
| [`docs/Uhr-Layout_Regeln.md`](docs/Uhr-Layout_Regeln.md) | Layoutregeln der Uhr-Oberflächen |
| [`docs/konzepte/erledigt/Konzept-S1-Sicherung-Import.md`](docs/konzepte/erledigt/Konzept-S1-Sicherung-Import.md) | Konzept der Phase S1 (Backup und Rückspielweg) |
| [`docs/konzepte/erledigt/Pruefdokument-S1-Sicherung-Import.md`](docs/konzepte/erledigt/Pruefdokument-S1-Sicherung-Import.md) | Prüfdokument dazu: was geprüft ist, was noch zu tun bleibt |
| [`docs/konzepte/erledigt/Konzept-P2-Terminologie.md`](docs/konzepte/erledigt/Konzept-P2-Terminologie.md) | Konzept der Phase P2 (neutraler Wortlaut Land/Luft) |
| [`docs/konzepte/erledigt/Pruefdokument-P2-Terminologie.md`](docs/konzepte/erledigt/Pruefdokument-P2-Terminologie.md) | Prüfdokument dazu |
| [`docs/konzepte/erledigt/Pruefung-Sofortpaket-22.md`](docs/konzepte/erledigt/Pruefung-Sofortpaket-22.md) | Prüfdokument des Sofortpakets zu Backlog Nr. 22 (Web 7.2.1) |
| [`tools/referenzdatensatz/LIESMICH.md`](tools/referenzdatensatz/LIESMICH.md) | erfundener Beispielbestand: Demo-Konto **und** Regressionsreferenz |
| [`tools/quelltext/LIESMICH.md`](tools/quelltext/LIESMICH.md) | die Quelltextprüfungen im Tor — darunter die Textprobe (neutral von Land und Luft) und der Bestandsriegel |

## Schnellstart

**Server:** PHP ab 8.2 und eine leere MySQL- oder MariaDB-Datenbank bereitstellen, den
Inhalt von `server/` hochladen, `install.php` aufrufen. Schritt für Schritt, samt eigener
App und Auslieferung über GitHub: [`docs/Installation.md`](docs/Installation.md).

**Uhr (Garmin, Connect IQ):** `watch/` mit VS Code + Monkey-C-Erweiterung +
Connect-IQ-SDK bauen (Ziele `fenix6pro`, `fr945`, `venu3s`; vorher die
Server-Domain in `properties.xml` eintragen), `.prg` per USB nach
`GARMIN/Apps/`, dann **koppeln**: Auf der Uhr Sync-Seite → Gerät koppeln —
sie zeigt einen Code aus sechs Zeichen. Den im Web unter Einstellungen →
Geräte eingeben; die Uhr fragt danach noch einmal nach, und erst das Ja dort
schließt die Kopplung ab (seit Web 13.0.0 ist der Weg umgedreht; Details:
Handbuch, „Geräte koppeln"; Tasten unter „Tasten je Uhr").

**Deployment — zwei Wege:** Ein Push auf `main` geht per FTPS auf **Staging**,
ein Tag `web-vX.Y.Z` nach Freigabe auf **Produktiv** (GitHub Actions,
`.github/workflows/auslieferung.yml`). Nach DB-Änderungen als Admin
`update.php` aufrufen; steht eine Migration aus, lässt die Kette den
Wartungsmodus an und sagt es.

**Selbst hosten geht ohne das alles:** Dateien hochladen, `update.php`
aufrufen — fertig. Die Kette ist der bequeme Weg des Projekts, nicht die
Voraussetzung.
