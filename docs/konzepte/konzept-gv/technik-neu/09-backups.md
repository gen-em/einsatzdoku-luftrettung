## Backups {#backups}

Aufbau der Dateien: `Backup-Format.md`. Bedienung, Plan und Wiederanlauf: `Betreiberhandbuch.md`.

| Art | Wer erzeugt | Womit verschlossen | Wofür |
|---|---|---|---|
| eigenes Backup | der Browser der NutzerIn | selbst gewähltes Passwort | mitnehmen, in ein anderes Konto einspielen |
| Konto-Backup | Verwaltung oder Job, auf dem Server | Serverschlüssel; Geschütztes bleibt unter dem Inhaltsschlüssel | gelöschter Einsatz, gelöschtes Konto |
| Komplett-Backup | Betrieb oder Job | Serverschlüssel | der Webspace ist weg |

### Eigenes Backup {#konto-backup-browser}

Der Browser holt den Bestand stückweise (`api/backup_data.php`, 250 Einträge je Fenster; `api/backup_spuren.php`, 25
Kennungen), entschlüsselt ihn und schreibt ein ZIP aus einzeln versiegelten Teilen. 250 sind es, weil dieselben Fenster
beim Einspielen zurückgehen und nginx in der Vorgabe 1 MB je Anfrage annimmt.

Einspielen: Kopf an `api/backup_restore.php` (liefert die Zuordnung der Diensttage), Einträge an
`api/backup_eintraege_restore.php`, GPS-Daten an `api/backup_spuren_restore.php`. Der Browser verschließt vorher alles für
das **Zielkonto**; Klartext lehnt der Server ab (`400 klartext`), eine zu alte Datei mit `409 version_alt`. Vorhandenes
wird übersprungen.

- **Sperrvermerke ohne Quelle werden nachgereicht:** Die Datei führt Einsätze vor Ruhesegmenten, ein Vermerk kann also
  vor seiner Quelle ankommen. Nach dem letzten Fenster schickt der Browser die offenen noch einmal.
- **Gewarnt wird vor dem ersten Schreiben:** Das Manifest nennt, wie viele Einsätze beim Sichern nicht lesbar waren.
- Der Papierkorb geht mit und kommt als Papierkorb zurück.

### Komplett-Backup {#komplett}

`komplett_lib.php` schreibt jede Tabelle der Datenbank. **Nicht darin:** `config.php` (sie öffnet die Datei) und der Ordner
`sicherungen/`. `sicherheit_ereignisse` und `rate_limits` gehen nur als leere Tabellen mit, weil sie IP-Adressen mit kurzer
Frist führen; ganz ohne sie scheiterte die erste Anmeldung nach dem Einspielen.

Der Dump entsteht in PHP, weil geteilter Webspace kein `mysqldump` hat, in drei Schichten: SQL mit **einem Statement je
Zeile**, gzip, `EDKOMP1` (AES-256-GCM je 256 KiB).

- **Kein Literal enthält einen echten Zeilenumbruch** (`komp_quote()`), sonst bräuchte der Rückweg einen SQL-Zerleger.
- **Die letzte Zeile ist eine Endmarke;** ohne sie sähe ein abgebrochener Dump vollständig aus.
- **Jedes Häppchen ist ein eigenes gzip-Glied.** Entpackt wird nur mit `gzopen()` und `gzread()`: `gzdecode()` und
  `inflate_add()` hören nach dem ersten Glied auf, ohne Fehler.
- **Die Dateilänge wird mitgezählt, nicht mit `ftell()` erfragt;** im Anhängemodus zählt es nur die laufende Anfrage.
- **Jedes Häppchen schneidet die Datei erst auf die gemerkte Länge zurück.** Sonst stünde nach einem Abbruch ein zweites
  `DROP TABLE` darin und löschte beim Einspielen das erste Häppchen. Ist sie kürzer als gemerkt, beginnt der Lauf von vorn.
- **Gelesen wird über den Primärschlüssel,** mit ausgeschriebener Bedingung (`a > ? OR (a = ? AND b > ?)`); beim
  Vergleich `(a,b) > (?,?)` läuft MariaDB den Index jedes Mal von vorn ab. Eine ENUM-Spalte vorn wird über ihre Werte
  durchlaufen.
- **Der Stand ist nicht scharf:** Eine Zeile, die währenddessen entsteht, kann fehlen. Übersprungen wird keine.

Jeder Block bindet über seine Zusatzdaten Kopf, Nummer und Ende; vertauschte Blöcke, eine gekürzte Datei und ein
geänderter Kopf fallen auf. Der Kopf nennt die Kennung des Schlüssels. Wechselt der Serverschlüssel mitten im Versiegeln,
beginnt es von vorn. Ohne Serverschlüssel gibt es kein Backup.

Herunterladen gibt es als `.sql.gz` im Klartext (für `mysql`) und unter einer Passphrase neu versiegelt; beides verlangt
einen frischen Code (§zweitfaktor). Hinaus geht von selbst nur die versiegelte Fassung. Der Plan sagt, wie alt der jüngste
Stand höchstens sein darf; wann gearbeitet wird, bestimmt der Auslöser der Jobs.

**Einspielen** (`wiederherstellen.php`) läuft ohne Anmeldung, weil es noch kein Konto gibt. Drei Schranken: Die Datenbank
ist leer, eine Nachweisdatei im Webroot belegt den Zugriff, und die Datei kommt aus `sicherungen/eingang/`, nie aus einem
Formular. Die Seite verrät nichts: Fehler nennt sie nur mit Kennung. Erst entsteht ein Klartext-Dump, dann wird er
zeilenweise eingespielt und danach gelöscht. Migrationen laufen dort nicht; eine Seite ohne Anmeldung soll keine Spalten
löschen können.

### Konto-Backups der Verwaltung {#serverbestand}

Ein Konto-Backup entsteht auf dem Server, ohne dass die Verwaltung die geschützten Angaben lesen kann: `edbak_build()` lässt
sie unter dem Inhaltsschlüssel. Es liegt in `server/sicherungen/<kontokennung>/`, daneben `konto.json` als Verzeichnis und
Begleitdatei. In die Datenbank gehört es nicht: Auf geteiltem Webspace ist `max_allowed_packet` oft 16 MB, und ein Backup
im selben Behälter wie das Gesicherte ist keines.

- **Gegen den Abruf** schützen eine `.htaccess`, die jeder Schreibzugriff nachlegt, und der nicht erratbare Ordnername. Die
  Kennung (`users.account_key`) erscheint deshalb nie in einer Seite; Formulare tragen `edbak_handgriff()`. Adresse und
  Kontonummer taugen nicht als Name: Die eine ändert sich, die andere kann nach einem Neustart wieder vergeben werden.
- **Gebaut wird in Fenstern zu 250 Einträgen** in einem Bauordner; das Archiv nimmt die Dateien mit `addFile()` auf.
  `addFromString()` hielte alles bis zum Schluss im Speicher.
- **Die Speichergrenze** wird vor dem Bau geprüft und lehnt ab. Verdrängt wird nie still.
- **Verdrängung** (`edbak_verdraengen()`) läuft nach jedem Sichern nach Anzahl, nicht nach Alter. Das jüngste und ein
  freigegebenes Paket bleiben immer.
- **„Alle sichern"** arbeitet 20 Sekunden je Anfrage, das älteste Konto zuerst, und der Job `adminbackup` macht weiter. Der
  Auftrag in `app_state` ist ein Zeiger, keine Liste. Der Rahmen misst auch den Speicher (`jobs_speicher_knapp()`).
- **Das Demo-Konto ist ausgenommen.** Jede neue Abfrage über Konten mit Backups nimmt `edbak_ohne_demo_sql()`.
- Die Liste der NutzerInnen liest den Stand mit einem Verzeichnisdurchlauf (`edbak_staende()`) und sucht, filtert und
  sortiert danach im Speicher; zwei Filter kennen kein SQL.

**Zurückspielen** entscheidet `edbak_weg()` an der Kennung:

| Fall | Weg |
|---|---|
| Paket und Ziel tragen dieselbe Kennung | direkt einspielen |
| verschiedene Kennung, mit geschützten Angaben | nur als Freigabe an die NutzerIn |
| verschiedene Kennung, ohne geschützte Angaben | direkt einspielen |
| geschützte Angaben, aber `pat_wrap_rc` fehlt | gesperrt; den Inhaltsschlüssel öffnet niemand mehr |

**Eine Freigabe** bekommt nur das Herkunftskonto oder ein Konto mit derselben Adresse wie in der Begleitdatei, und nicht,
solange dessen Adresswechsel unbestätigt ist (`edbak_freigabe_erlaubt()`, geprüft beim Erteilen und beim Einlösen). Sie
verlangt einen frischen Code, steht im Protokoll und geht als Mail an beide Adressen. Einlösen läuft im Browser: Der
Wiederherstellungsschlüssel öffnet `pat_wrap_rc`, der Browser schlüsselt jeden Einsatz auf das eigene Konto um und spielt
über denselben Weg ein wie ein eigenes Backup.

**Die Erinnerung** an überfällige Backups plant der Aufräumjob höchstens einmal je Woche. Sie nennt Adressen und Alter,
sonst nichts. Ihre Marke wird vor dem Versand gesetzt: Eine ausgefallene Mail ist billiger als eine doppelte.
