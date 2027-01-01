# Gen-EM NAdoku

Dokumentation von Notarzteinsätzen, **luftgebunden wie bodengebunden** (RTH, NEF, NAW), zum Selbstbetreiben. Eine
Uhr-App für Garmin und eine Android-App mit Wear-OS-Gegenstück erfassen Einsatzphasen, GPS-Daten und
Reanimationen; die Web-App (PHP und MySQL) zeigt Diensttage und Einsätze, lässt sie nachtragen und bearbeiten und
rechnet sie über Zeiträume aus.

**Patientendaten und Ortsdaten sind Ende-zu-Ende-verschlüsselt:** Name, Geburtsdatum, Alter, Diagnose, Einsatznummer,
Einsatz- und Abfahrtort, Transportziel, Notizen des Einsatzes, GPS-Aufzeichnung, Koordinate jeder Phase und der Verlauf
einer Reanimation. Uhr, Handy und Browser verschließen sie vor dem Senden, öffnen kann sie nur der Browser des Kontos.

> **Was die Verschlüsselung nicht abdeckt.** Für den Server lesbar bleiben unter anderem Zeiten und Nummern der
> Einsatzphasen, Strecke und Anstieg, Rettungsmittel, Standort und Besatzung, Merkmale wie Transportart oder Fehleinsatz
> und die Notizen des Diensttags. Wer weiß, wann ein Einsatz war, findet ihn darüber; Ort, GPS-Daten, Klinik und
> Reanimation findet er nicht. Uhr und Handy halten eine Aufzeichnung unverschlüsselt im Gerätespeicher, bis der Server
> sie angenommen hat, und Adresssuche und Karte fragen fremde Dienste. Vollständig: [`docs/Technik.md`](docs/Technik.md)
> 5.5 und [`docs/Bedrohungsmodell.md`](docs/Bedrohungsmodell.md).

## So sieht es aus

| | |
|---|---|
| ![Tagesübersicht am Schreibtisch](docs/bilder/tagesuebersicht-desktop.png) | **Tagesübersicht:** links die Diensttage nach Jahr und Monat, daneben die Angaben des Tages, die Einsätze und die Karte. |
| ![Tagesübersicht auf dem Handy](docs/bilder/tagesuebersicht-mobil.png) ![Die Schublade](docs/bilder/schublade-mobil.png) | **Dasselbe auf dem Handy:** Kacheln statt Tabelle, die Leiste als Schublade. |
| ![Einsatzansicht](docs/bilder/einsatzansicht-desktop.png) | **Einsatzansicht:** Phasen, Karte und die geschützten Angaben, die erst der Browser entschlüsselt. |
| ![Zeitraumübersicht](docs/bilder/zeitraum-desktop.png) | **Zeitraum:** Kennzahlen je Jahr oder Monat, darunter die Einsätze. |

## Ausprobieren

Das **Demo-Konto** `demo@gen-em.org` / `teekanne-wanderstock-58` enthält erfundene Einsätze und setzt sich 30 Minuten
nach der ersten Änderung zurück. Es ist die einzige Stelle, an der die Verschlüsselung bewusst ausgesetzt ist: Sein
Schlüssel liegt auf dem Server, sonst ginge das Zurücksetzen nicht. Eine BetreiberIn kann die Demo-Anmeldung
abschalten.

## Selbst betreiben

Gebraucht werden PHP ab 8.2 und eine leere MySQL- oder MariaDB-Datenbank: den Inhalt von `server/` hochladen,
`install.php` aufrufen, fertig. Für ein Update neue Dateien hochladen und `update.php` aufrufen. Schritt für Schritt,
samt Uhr, App und eigener Auslieferung über GitHub: [`docs/Installation.md`](docs/Installation.md).

## Dokumentation

| Für wen | Dokument | Inhalt |
|---|---|---|
| alle | [`docs/Was-ist-NAdoku.md`](docs/Was-ist-NAdoku.md) | Vorstellung auf einer Seite |
| NutzerInnen | [`docs/Handbuch.md`](docs/Handbuch.md) | Bedienung von Web, Uhr und Handy |
| BetreiberInnen | [`docs/Installation.md`](docs/Installation.md) | eine Anlage aufsetzen und aktualisieren |
| BetreiberInnen | [`docs/Betreiberhandbuch.md`](docs/Betreiberhandbuch.md) | Konten, Backups, Updates, Notfälle |
| Entwicklung | [`docs/Technik.md`](docs/Technik.md) | Architektur, Datenmodell, Abläufe, Kette, Runbook |
| Entwicklung | [`docs/Bedrohungsmodell.md`](docs/Bedrohungsmodell.md) | was geschützt ist, gegen wen, und wo die Grenzen liegen |
| Entwicklung | [`docs/JSON-Vertrag.md`](docs/JSON-Vertrag.md) | Schnittstelle zwischen Geräten und Server |
| Entwicklung | [`docs/Backup-Format.md`](docs/Backup-Format.md), [`docs/Export-Format.md`](docs/Export-Format.md) | Aufbau der Backup- und Exportdateien |
| Entwicklung | [`docs/Design.md`](docs/Design.md), [`docs/Uhr-Layout_Regeln.md`](docs/Uhr-Layout_Regeln.md) | Gestaltung von Web und Uhr |
| Entwicklung | [`docs/Pruefablauf.md`](docs/Pruefablauf.md), [`docs/Sandbox-Setup.md`](docs/Sandbox-Setup.md) | wie geprüft wird, und die Arbeitsumgebung dafür |
| Entwicklung | [`docs/Rahmenplan.md`](docs/Rahmenplan.md), [`docs/Backlog.md`](docs/Backlog.md) | was als Nächstes kommt, was offen ist |
| alle | [`docs/CHANGELOG.md`](docs/CHANGELOG.md) | was sich geändert hat |

## Lizenz

Freie Software unter der AGPL-3.0. Bibliotheken, Schriften, Symbole und Dienste mit Herkunft und Lizenz, und was für
Name und Logo gilt: [`docs/Lizenzen.md`](docs/Lizenzen.md).
