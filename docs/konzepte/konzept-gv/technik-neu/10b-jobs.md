### Hintergrundjobs {#jobs}

`jobs_lib.php` führt Katalog und Ausführung, `jobs.php` ist der Einstieg, `jobs` der Zustand. Ein Cron ist nicht
Voraussetzung, denn einfacher Webspace hat oft keinen:

| Auslöser | Aufruf | Zeit je Lauf |
|---|---|---|
| `cli` | `php <Webroot>/jobs.php`, jede Minute; empfohlen | 300 s |
| `token` | `https://…/jobs.php?token=…` | 20 s |
| `anfrage` | läuft mit einer angemeldeten Seite mit, je Job höchstens alle 5 Minuten | 3 s |
| `seite` | „Jetzt weiterarbeiten" beim Schlüsselwechsel | 20 s |

- Jeder Job bekommt `$zeitLinks()`, hört auf, wenn die Zeit um ist, und merkt sich die Stelle in `jobs.zustand`.
- **Die Sperre ist ein bedingtes `UPDATE` auf einen Zeitpunkt** (`laeuft_seit`) und verfällt nach einer Stunde. Ein
  Schalter bliebe nach einem Absturz für immer stehen.
- **Der Katalog läuft der Reihe nach** und überspringt, was nicht mehr in die Zeit passt. Was dringend ist, steht vorn.
- **Pause** (`jobs_pause()`, höchstens zwei Stunden) gilt für `cli`, `token` und `anfrage`; gebraucht wird sie beim Messen
  und beim Einspielen großer Backups.
- `jobs.php` lädt `auth_guard.php` nicht, sonst startete der Job sich selbst.
- Ein gescheiterter Job hält weder die Seite noch die anderen auf; sein Fehler steht in der Tabelle und im Reiter System.

#### Zwei Tokens

| Token | öffnet | Weg |
|---|---|---|
| Job-Token | einen Lauf aller fälligen Jobs | in der Adresse; sie steht im Zugriffsprotokoll des Hosters |
| Kettentoken | `aktion` = `komplett`, `wartung_an`, `wartung_aus`, `zustand`, `pause` | nur im Rumpf einer POST-Anfrage |

Gespeichert ist je nur der Hash in `app_state`; der Wert erscheint einmal beim Erzeugen. Beide zählen im Ratentopf `pair`:
Nach zehn Fehlversuchen antwortet der Endpunkt dieser Adresse zehn Minuten mit 429, auch dem richtigen Token. Ein
fehlendes `sekunden` bei `pause` ist ein Fehler, denn 0 hebt die Pause auf.

#### Der Katalog

Diese Tabelle hält `tools/quelltext/jobregister.php` gegen den Code, mit Namen und Zahl der Schritte.

| Job | täglich? | was er tut |
|---|---|---|
| `mail` | nein | Nachrichten, deren erster Versuch scheiterte (§mail) |
| `konto_loeschung` | nein | Konten löschen, deren Karenz von 30 Tagen abgelaufen ist, höchstens fünf je Lauf |
| `aufraeumen` | ja, höchstens 1×/Kalendertag | **achtzehn Schritte**: Kopplungssitzungen, Sitzungsdateien, Gemerkte Geräte, Sperrliste gelöschter Kennungen, Ratenschutz-Zähler, Sperrereignisse, Gerätevermerke, CSP-Berichte, Mail-Warteschlange, Betriebsprotokoll, Mengen je Konto, Verwaiste Kontomarken, Job-Verlauf, Papierkorb, Passwort-Tokens, Erinnerung an die Verwaltung, Speicher messen, Warnschwellen melden. Maßgeblich ist `job_aufraeumen_schritte()`; jeder Schritt hat seinen eigenen Fehlerblock |
| `konto_verfall` | nein | nicht bestätigte Registrierungen und abgelaufene Freischaltfristen, höchstens fünf je Lauf |
| `adminbackup` | nein, nur mit Auftrag | Konto-Backups aus „Alle sichern" |
| `protokoll_archiv` | nein | abgelaufene Zeiträume des Protokolls versiegelt als ZIP ablegen, alte Archive löschen (§protokoll); vor `versand`, damit ein Archiv im selben Lauf hinausgeht |
| `schluesselwechsel` | nein, nur während eines Wechsels | umhüllen und nachweisen (§serverschluessel) |
| `versand` | nein | Backups und Archive auf die Backup-Ziele, samt Aufbewahrung dort (§ziele) |
| `komplett` | nein, nach Plan | Komplett-Backup (§komplett) |
| `nachaufloesen` | nein, nur nach neuer Modelltabelle | Teilenummern bestehender Geräte erneut auflösen |
| `waisen` | nein, läuft solange Rückstand da ist | Spurstücke ohne Eigentümer, blockweise über den Primärschlüssel; ein Sicherheitsnetz, die Löschwege räumen selbst |
