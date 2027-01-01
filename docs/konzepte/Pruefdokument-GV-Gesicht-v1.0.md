# Prüfdokument GV: Gesicht v1.0

Stand 2027-01-01, nach GV-01 (Web 27.1.0). Es wächst mit jedem Paket und wird mit GV-15 abgeschlossen. Was maschinell gemessen ist, steht mit Mittel und Zahl im Prüfprotokoll von `Konzept-GV-Gesicht-v1.0.md`, Abschnitt 9.

## 1. Was nicht geprüft werden konnte, und warum

- **Der eingestellte Name auf Staging und Produktiv.** Ob dort die alte Vorgabe als eigener Name gespeichert ist (F-GV-16), zeigt nur die Anlage selbst. Das ist Punkt 1.
- **Firefox und WebKit.** Je Paket wird in Chromium gemessen; alle drei Engines laufen im vollen Prüfstand von GV-15.

## 2. Grenzen der benutzten Prüfmittel

- Die Mailprobe rendert jede Vorlage und misst die Zustellung an einer nachgebauten Gegenstelle. Wie ein echtes Postfach Absender und Betreff zeigt, sagt sie nicht. Das ist Punkt 2.

## 3. Handprüfliste

| Nr. | Wer | Weg | Erwartet | Gescheitert, wenn | Ab Paket |
|---|---|---|---|---|---|
| P-GV-01 | beide (Claude Staging, BetreiberIn Produktiv) | Verwaltung → Installation, Karte „Name" | Im Feld „Name" steht „Gen-EM NAdoku" oder ein selbst gewählter Name | dort „Gen-EM Einsatzdokumentation Notarzt" steht. Dann Feld leeren und speichern | GV-01 |
| P-GV-02 | beide | Betrieb → Status, „Testmail an mich", Post öffnen | Betreff „Testmail — Gen-EM NAdoku", derselbe Name unter dem Gruß und als Absender | irgendwo der alte Name steht. Beim Absender ist es `from_name` in `config.php` oder der Mailanbieter | GV-01 |
