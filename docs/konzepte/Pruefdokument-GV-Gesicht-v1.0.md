# Prüfdokument GV: Gesicht v1.0

Stand 2027-01-01, nach GV-14 (Web 28.4.3, Android 0.27.2, Uhr 6.0.3). Es wächst mit jedem Paket und wird mit GV-15 abgeschlossen. Was maschinell gemessen ist, steht mit Mittel und Zahl im Prüfprotokoll von `Konzept-GV-Gesicht-v1.0.md`, Abschnitt 9.

## 1. Was nicht geprüft werden konnte, und warum

- **Der eingestellte Name auf Staging und Produktiv.** Ob dort die alte Vorgabe als eigener Name gespeichert ist (F-GV-16), zeigt nur die Anlage selbst. Das ist Punkt 1.
- **Firefox und WebKit.** Je Paket wird in Chromium gemessen; alle drei Engines laufen im vollen Prüfstand von GV-15.
- **Der Vertrag an echten Geräten.** Das Verhalten von Uhr und Handy ist am Code gelesen; gemessen ist die Serverseite. Ein eigener Handpunkt entsteht nicht, weil GV-03 keinen Code ändert.
- **Die Backups auf Staging und Produktiv.** Gemessen ist mit Dateien der örtlichen Anlage. Das sind die Punkte 3 bis 6.
- **1 254 Textstellen im dunklen Bilderlauf.** Sie stehen über einer Karte oder einem Verlauf; das Messmittel kann ihren Kontrast nicht entscheiden.
- **Der Startbildschirm echter Geräte.** Chromium bestätigt die Manifeste; wie S24 und iPhone Symbol und Namen zeigen, sieht nur das Gerät. Das ist Punkt 9.
- **Die geänderten Kommentare auf ihren Sinn.** Maschinell belegt ist, dass der Code gleich blieb. Ob jeder umformulierte Satz stimmt, ist nur in Stichproben gelesen.
- **Die Anleitungen des Betreiberhandbuchs am Ernstfall.** Der Text ist aus dem bisherigen Handbuch und dem Runbook verdichtet; Wiederanlauf und Schlüsselwechsel wurden danach nicht noch einmal Schritt für Schritt gefahren.
- **Die Bedienwege des Handbuchs am Gerät.** Beschriftungen und Tasten sind am Quelltext abgeglichen, nicht an Uhr und Handy nachgespielt. Das ist Punkt 11.
- **Die eigene Auslieferungskette nach `docs/Installation.md` 7.** Ein zweites Repositorium mit eigenen Zugängen gibt es hier nicht. Der erste echte Lauf ist Schritt 14, wenn das neue Repositorium eingerichtet wird.
- **Der Sinn der neu gefassten Dokumente, Satz für Satz** (Technik, Formate, Gestaltung, Prüfablauf, `CLAUDE.md`). Namen, Tabellen und Verweise sind am Code abgeglichen; die Erklärungen sind aus dem alten Text verdichtet.

## 2. Grenzen der benutzten Prüfmittel

- Die Mailprobe rendert jede Vorlage und misst die Zustellung an einer nachgebauten Gegenstelle. Wie ein echtes Postfach Absender und Betreff zeigt, sagt sie nicht. Das ist Punkt 2.
- Der Bildlauf fürs Handbuch belegt, dass zwei Läufe gleiche Bytes liefern. Ob ein Bild zeigt, was der Text daneben sagt, sieht nur ein Mensch.

## 3. Handprüfliste

| Nr. | Wer | Weg | Erwartet | Gescheitert, wenn | Ab Paket |
|---|---|---|---|---|---|
| P-GV-01 | beide (Claude Staging, BetreiberIn Produktiv) | Verwaltung → Installation, Karte „Name" | Im Feld „Name" steht „Gen-EM NAdoku" oder ein selbst gewählter Name | dort „Gen-EM Einsatzdokumentation Notarzt" steht. Dann Feld leeren und speichern | GV-01 |
| P-GV-02 | beide | Betrieb → Status, „Testmail an mich", Post öffnen | Betreff „Testmail — Gen-EM NAdoku", derselbe Name unter dem Gruß und als Absender | irgendwo der alte Name steht. Beim Absender ist es `from_name` in `config.php` oder der Mailanbieter | GV-01 |
| P-GV-03 | beide | Nach dem Update Verwaltung → NutzerInnen, dann ein Konto öffnen | Konten mit alten Paketen stehen als „überfällig · altes Format", das Paket trägt „altes Format" und hat keinen Knopf „Einspielen". Nach „Alle sichern" steht dort „aktuell" | ein Konto vor „Alle sichern" als „aktuell" gilt oder danach nicht | GV-02 |
| P-GV-04 | BetreiberIn | Einstellungen → Backup, ein altes eigenes Backup mit richtigem Passwort einspielen | „Dieses Backup stammt aus einer älteren Fassung …", nichts geändert | eine andere Meldung erscheint oder Daten dazukommen | GV-02 |
| P-GV-05 | BetreiberIn | Produktiv: neues eigenes Backup in ein zweites, leeres Konto einspielen, danach das Konto löschen (Konzept, Abschnitt 5 Punkt 6) | Alle Einsätze mit Spuren und Patientenangaben | Zahlen weichen ab oder Angaben unlesbar sind | GV-02 |
| P-GV-06 | beide | Demo-Konto zurücksetzen, dann an- und abmelden | `teekanne-wanderstock-58` gilt, das alte Passwort nicht mehr | das alte noch gilt | GV-02 |
| P-GV-07 | beide | Verwaltung → NutzerInnen, Kopf „Status" anklicken; danach Betrieb → Status | Gesperrte und eingeladene Konten oben, das Demo-Konto mit „Demo, ohne Backup" und ohne Kästchen; keine Zahl zählt es mit | das Demo-Konto als „nie gesichert" oder „überfällig" erscheint | GV-05 |
| P-GV-08 | BetreiberIn | Eigener Rechner: Suche und Jahresübersicht 2026 öffnen, auf „Merkmale" klicken | Alle Spalten bis „km" im Bild, Plaketten lesbar, Einsätze mit Merkmalen beieinander | die Tabelle sich am Schreibtisch quer rollen lässt | GV-06 |
| P-GV-09 | BetreiberIn | S24 (Chrome) und iPhone (Safari): Seite nach dem Handbuch („Auf dem Startbildschirm ablegen") ablegen und öffnen | „NAdoku Web" mit dem gewählten Zeichen, ohne Adressleiste, Startseite oder Anmeldung | Name oder Symbol fehlt oder die Adressleiste sichtbar ist | GV-07 |
| P-GV-10 | BetreiberIn | Betreiberhandbuch öffnen (Betrieb → Status, „?"), „Was tun, wenn …" lesen und die Betriebsakte ausfüllen | Jeder Fall ist ohne Rückfrage ausführbar, jede Zeile der Betriebsakte hat einen Eintrag | ein Schritt fehlt oder eine Zeile nicht zu deiner Anlage passt | GV-10 |
| P-GV-11 | BetreiberIn | Mit dem Handbuch in der Hand: „Eine Garmin-Uhr koppeln", „Einen Dienst beginnen und beenden", „Einen Einsatz mitschreiben", dasselbe mit dem Handy | Jeder Schritt heißt am Gerät wie im Text | eine Taste, ein Knopf oder eine Reihenfolge weicht ab | GV-11 |
