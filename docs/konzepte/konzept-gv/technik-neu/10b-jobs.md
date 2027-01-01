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

### Wartungsmodus {#wartung}

Der Schalter schließt die Installation für alle außer der Verwaltung, mit **503 statt 500**: Uhr und Handy puffern darauf
und liefern nach.

- **Die Datei ist der Schalter** (`server/.zustand/wartung.lock`), keine Datenbank; gebraucht wird er, wenn sie umgebaut
  wird. Ist ihr Inhalt unlesbar, gilt die Wartung trotzdem.
- `wartung_tor()` läuft in `db.php` vor jeder Verbindung, nicht in `auth_guard.php`: `ingest.php` und `pair.php` laden nur
  `db.php`. Endpunkte antworten mit `{"error":"maintenance"}`, Seiten ohne `ui.php`.
- **`WARTUNG_AUSNAHMEN`** nennt die Skripte, die offen bleiben, mit Grund: Betriebsseiten, Anmeldung, Zweitfaktor, Jobs,
  Updates, Backup, Betreiberhandbuch. Das Tor fragt nicht nach der Rolle. Wer eine Seite baut, die in einer Störung
  gebraucht wird, trägt sie dort **und** in `tools/proben/wartung/probe.php` ein.
- Nach einer Anmeldung in der Wartung bleibt nur, wer Verwaltung oder Betrieb ist.
- Jobs laufen weiter, damit das Komplett-Backup in der Ruhe entsteht.
- Von selbst schaltet er sich nicht aus; ein Balken nennt, wer und seit wann.

#### Der Torwächter

Steht nach einem Deploy eine Migration aus, schaltet die erste angemeldete Anfrage die Wartung selbst ein
(`auth_guard.php`; `von` ist dann `torwaechter`, bei der Kette `kette`). Im Tor von `db.php` stünde die Frage falsch, denn
das kommt ohne Datenbank aus.

Den Katalog prüft nicht jede Anfrage: `app_state` merkt sich die Antwort zusammen mit einem Hash über die Kennungen. Nach
einem Lauf schreibt `migrationen_lauf()` sie neu, nach dem Einspielen eines Komplett-Backups **verwirft**
`wiederherstellen.php` sie, denn der Dump bringt das Register der Quelle mit. Kann der Torwächter nicht messen, bleibt die
Installation offen. Bis zur ersten angemeldeten Anfrage bekommen Geräte 500; sie puffern auch darauf.

### Migrationen {#migrationen}

`migration_lib.php` trägt Katalog und Lauf; `betrieb_updates.php` und `php update.php` rufen sie nur auf. Der Weg über die
Konsole ist der Notausgang, falls die Anmeldung an einer Migration hängt.

Je Eintrag gibt es sechs Anzeigen: `ok`, `todo`, `skip` (nicht nötig, noch nicht verbucht), `stopp` (Daten stehen darin),
`warn` (nicht feststellbar), `fail`. **`skip` ist nicht `skipped`:** Letzteres steht im Register und heißt „verbucht, nichts
ausgeführt". Wer eine Anzeige ergänzt, ergänzt in `betrieb_updates.php` Filter **und** Plakette; fehlt eines, verschwindet
die Zeile oder erscheint als Fehler.

- **`zerstoert`** nennt, was verloren geht, und **`inhalt`** zählt es; steht etwas darin, hält die Migration an, bis jemand
  sie freigibt.
- **`vorbedingung`** lässt sich nicht freigeben, und `vorbedingung_weg` sagt, was zu tun ist.
- Eine angehaltene Migration hält die folgenden nicht auf, ein Fehler schon; dahinter steht „nicht mehr versucht".
- **DDL bestätigt eine offene Transaktion still.** Eine Migration muss sich nach jedem Schritt wiederholen lassen.

### Status und Statistik {#status}

`betrieb_status.php` fragt, ob etwas zu tun ist, `betrieb_statistik.php`, was die Installation trägt. `status_lib.php` erhebt
einmal für Karten und Menüzähler; eine zweite Rechnung sagte früher oder später etwas anderes als die Seite.

| Ton | heißt |
|---|---|
| blau | in Ordnung |
| orange | arbeitet, braucht Aufmerksamkeit |
| rot | arbeitet nicht, oder es geht etwas verloren |
| neutral | nicht eingerichtet, oder eine bloße Zahl |

- Die **Testmail** wird verarbeitet, bevor die Karten erheben, und nur mit eingerichtetem SMTP versucht; sonst machte ein
  Klick aus „nicht eingerichtet" einen Fehler.
- **„Adresse der Anlage"** vergleicht `app.base_url` mit dem Host der Anfrage. Ein Proxy, der ihn umschreibt, färbt sie zu
  Unrecht orange.
- Die Karte zur `config.php` zeigt eine feste Liste; Geheimnisse erscheinen nur als „gesetzt" oder „leer".
- **Der freie Webspace ist eine Angabe** (`webspace_gb`), denn `disk_free_space()` nennt auf geteiltem Hosting den Datenträger
  des Hosters. Gemessen wird nachts im Aufräumjob, nicht beim Aufruf.

Die Statistik zählt ohne Demo-Konto und ohne Papierkorb, nach dem **Beginn** des Einsatzes und mit Ober- und Untergrenze; die
Statistik der NutzerIn zählt nach Diensttag, die Summen können deshalb abweichen. Wear-OS-Uhren fehlen unter Geräte, weil
sie nicht koppeln. Den Hersteller leitet die Seite aus der Geräteart ab. Die CSV-Datei hat Semikolon und BOM, sonst liest
Excel sie falsch.

### Protokoll {#protokoll}

`protokoll_ereignisse` hält **Betriebsereignisse**: Konten, Rollen, Wartung, Backups, Fehler. **Es ist kein Zugriffsprotokoll**;
wer welchen Einsatz ansah, steht nirgends. Wer das ändert, ändert eine Zusage.

| Reiter | liest aus | Frist | sieht |
|---|---|---|---|
| Verwaltung | `protokoll_ereignisse` | 365 Tage, einstellbar | Support, Admin, BetreiberIn |
| E-Mail | dazu `mail_warteschlange`: Vorlage, Zustand, Zeit | 30 Tage | Support, Admin, BetreiberIn |
| Jobs, Sicherung | dazu `job_laeufe` | 30 Tage | Admin, BetreiberIn |
| Sicherheit | `sicherheit_ereignisse`, `csp_berichte` | 30 Tage | BetreiberIn |
| Ziele | dazu `sicherungsziel_dateien` (ohne Frist) | 30 Tage | BetreiberIn |
| System | `protokoll_ereignisse` | 30 Tage | BetreiberIn |

- **IP-Adressen stehen nur unter Sicherheit**, in einer eigenen Tabelle, damit ihre kürzere Frist nicht untergeht. Die
  E-Mail-Sicht zeigt weder Empfänger noch Fehlertext, denn eine offene Zeile trägt einen gültigen Link.
- **Kein Fremdschlüssel auf `users`:** Er löschte oder verhinderte den Eintrag „Konto gelöscht". Der Urheber ist `0`, wenn kein
  Mensch handelte.
- **Je Quelle eine Abfrage, kein `UNION`:** Die Tabellen können verschiedene Kollationen haben.
- **Scheitert das Schreiben,** läuft der Vorgang weiter; ein Zähler färbt die Statusseite rot. Nur ein Fehler, der die
  Transaktion schon beendet hat (1213, 2006, 2013), wird weitergeworfen.
- Eine Art ohne Eintrag in `PROTOKOLL_ARTEN` erscheint als ihr Schlüssel. Löschen können nur die Fristen.

#### Fehler

`system_melden()` nimmt eigene Worte und die Ursache und gibt eine Kennung zurück. Behandler aus `db.php` fangen alles
Übrige, auch Speicherende. Die Fehlerseite nennt nur die Kennung, das Protokoll Datei, Zeile und Klasse.

- Anfrage, Kopfzeilen und Sitzung kommen nicht hinein; in fremden Meldungen werden Werte, Adressen und IP ersetzt.
- `systemmeldung_lib.php` lädt nichts von selbst; der Einrichter hat noch keine Datenbank. Fällt sie aus, steht der Satz mit
  derselben Kennung im Fehlerprotokoll des Webspace. Eine Meldung während des Meldens geht immer dorthin, sonst liefe sie
  im Kreis.
- Was `@` unterdrückt, fragt die Stelle selbst ab. Je Anfrage zählt jede Stelle einmal, höchstens 20.
- In einer Transaktion wartet der Eintrag bis zum Ende der Anfrage.

#### Archiv

Der Job `protokoll_archiv` packt alle 7 Tage jeden Reiter als JSON-Zeilen, versiegelt mit dem Serverschlüssel, nach
`sicherungen/protokoll/` (Format: `Backup-Format.md` 7). IP-Adressen und Merkmale bleiben draußen, Adressen im Text der
Verwaltung bleiben drin. Ohne Serverschlüssel entsteht kein Archiv. Die Kennung des Schlüssels steht im Namen, daran
erkennt die Seite eines von einem anderen Schlüssel.

### Health-Endpunkt {#health}

`GET api/health.php` mit der Kopfzeile `X-Health-Token`; `?token=` geht auch, steht dann aber im Zugriffslog des Hosters.
Erzeugt wird der Token unter Betrieb → Hintergrundjobs; ohne ihn ist der Endpunkt aus, und die Antwort verrät das nicht.

| Lage | Antwort |
|---|---|
| in Ordnung | 200, `ok: true` |
| Datenbank fort, Migration offen | 503, `ok: false` |
| Token fehlt oder falsch | 403 `token` |
| mehr als 60 je Minute | 429 |
| Wartung oder Überlast | 503 `maintenance` oder `ausgelastet`, vor der Token-Prüfung |

Felder: `web_version`, `db`, `migration_ausstehend`, `jobs_alter_s`, `system_24h`, `protokoll_fehler`, `speicher_pct`; keine
Konten, keine Mengen. Was sich nicht feststellen lässt, ist `null`. Der Topf wächst nicht mit, sonst träfe er das eigene
Monitoring.
