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
