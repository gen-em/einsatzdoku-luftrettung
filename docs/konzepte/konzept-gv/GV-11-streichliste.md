# GV-11: Was aus dem alten Handbuch wohin kam

Altes Handbuch: 4 587 Zeilen (Stand GV-10, Commit `9a386fa`). Neues: rund 1 140. Kapitel 11 und 12 stehen seit GV-10 im
Betreiberhandbuch. Tabelle 1 ordnet jeden alten Abschnitt zu, Tabelle 2 nennt, was ersatzlos entfiel, und warum.

## 1. Zuordnung

| Alt | Neu |
|---|---|
| 1 Was ist Gen-EM NAdoku? | Einleitung |
| 2.0 Unterstützte Uhren | „Tasten je Uhr", „Seiten der Uhr-App" |
| 2.1 Dienst beginnen und beenden | „Mit der Garmin-Uhr dokumentieren" |
| 2.2 Die Oberflächen | „Seiten der Uhr-App", „Einsatzphasen" |
| 2.3 Reanimationsmodus | „Mit der Garmin-Uhr dokumentieren", „Tasten in der Reanimation", „Vibration bei der Reanimation" |
| 2.4 Datenübertragung | „Mit der Garmin-Uhr dokumentieren", „Meldungen der Uhr" |
| 3 Überblick | „Sich zurechtfinden" |
| 3.1, 3.1d, 3.1e Anmelden, Konto anlegen, erste Schritte | „Erste Schritte", „Meldungen bei der Anmeldung" |
| 3.1a, 3.1b, 3.1c, 3.1f Profil, Löschen, Umfang, Zweitfaktor | „Dein Konto", „Zweitfaktor und Passkeys: Einzelheiten" |
| 3.1g Startbildschirm | „Auf dem Startbildschirm ablegen" |
| 3.2 Demo-Konto | „Gefahrlos ausprobieren" |
| 4.1 bis 4.5b Diensttage und Einsätze | „Diensttage und Einsätze im Browser", „Nachschlagen" |
| 4.6 Suche | „Einsätze suchen", „Suchbegriffe verknüpfen" |
| 5 Verschlüsselung | „Verschlüsselung", „Was verschlüsselt ist und was nicht" |
| 6, 7 Backup, Import, Export | „Backup, Import und Export", „Meldungen beim Backup", „Exportformate" |
| 8 Löschen und Papierkorb | „Löschen und Papierkorb", „Zuordnung offen" |
| 9 Stammdaten | „Standorte und Rettungsmittel", „Typen von Rettungsmitteln" |
| 10, 13 Geräte, neue Uhr | „Geräte koppeln", „Mit dem Handy dokumentieren", „Meldungen der Handy-App", „Anzeigen in der Geräteliste" |
| `docs/Geraete-Eingabe.md` | Bedienung in „Tasten je Uhr"; Messwerte in `tools/uhr-pruefstand/geraete.md` (siehe unten) |

## 2. Entfallen, mit Grund

| Was | Grund |
|---|---|
| Alle Sätze „seit Web …", „bis Web …" und frühere Bedienwege | Fassungsgeschichte; steht im Changelog des Altrepos |
| Uhr ohne Kopplung einrichten (Geräte-ID und API-Schlüssel abtippen) | Den Weg gibt es nicht mehr, die Uhr kennt nur noch die Kopplung |
| „Phase 10 Beendigung" und die Seite „Einsatzübersicht Zeiten" der Uhr | Beides gibt es im Code nicht (F-GV-30). Es sind neun Phasen, der Abschluss ist eine bestätigte Aktion |
| Warum etwas so gebaut ist: Rundenzahl der Schlüsselableitung, Cookies, Punktschemata, Gerätebuch, Standbuch, Aufbau der Backup-Datei | Hilft beim Bedienen nicht; steht in `Technik.md`, `Backup-Format.md` oder `Bedrohungsmodell.md` |
| Wie sich Leiste, Sprungmarken und Karten bei jeder Breite verhalten | Beschreibt, was man ohnehin sieht; Regeln in `Design.md` |
| GPX-Kleinteiliges: Zeichenkodierung, GPX 1.0, Toleranzen in Metern | Der Import meldet selbst, wenn er eine Datei nicht lesen kann |
| Erkennung doppelter Zeilen beim Import, Feld für Feld | Die Vorschau zeigt jede Dublette mit Grund, bevor etwas gespeichert wird |
| Inhalt des Demo-Bestands | Ändert sich mit dem Referenzdatensatz; man sieht ihn beim Ausprobieren |
| Notzugang, Kontofreigabe, Konto-Backups aus Sicht der Verwaltung | Gehört der BetreiberIn; steht im Betreiberhandbuch |
| Verdichten der GPS-Daten, Stufen und Fristen im Einzelnen | Läuft von selbst; im Handbuch steht nur, was danach noch da ist |
| Reanimation auf Handy und Wear-OS-Uhr | War nie eine Funktion; das Handbuch sagt jetzt ausdrücklich, dass nur die Garmin-Uhr sie erfasst |

## 3. Geräteliste

`Geraete-Eingabe.md` war zu zwei Dritteln kein Handbuch, sondern die Messgrundlage für den Code der Uhr-App: Tastencodes,
Ereignisfolgen, Fallen des Simulators. Diese Werte stehen gekürzt (139 statt 346 Zeilen) neben dem Werkzeug, das sie misst. Die
Abschnittsnummern sind geblieben, weil Kommentare darauf verweisen.
