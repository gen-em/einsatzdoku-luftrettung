### Backup-Ziele {#ziele}

`sicherungsziel_lib.php` beschreibt mit `Zielweg`, was ein Ziel kann; Adapter gibt es für SFTP (phpseclib) und FTPS
(`ext/ftp`). Alle Pfade sind relativ zum Grundpfad. Ein unbekanntes Protokoll bekommt keine Verbindung.

- **Nur SFTP erkennt den Server wieder.** Der Fingerabdruck wird bei „Verbindung prüfen" übernommen, wo ein Mensch ihn
  sieht, und danach **vor** der Anmeldung verglichen. Ohne gespeicherten Abdruck sendet der Job nicht.
- **FTPS verschlüsselt, prüft aber das Zertifikat nicht;** das kann `ext/ftp` nicht.
- **„Verbindung prüfen"** schreibt, liest zurück, vergleicht und löscht. Eine Anmeldung allein sagt nichts über
  Schreibrechte.
- **Was neu ist, liest der Versand am Ziel ab** (Name und Größe). Eine Merkliste behauptete „versandt" auch nach einem
  Löschen drüben.
- Die Reserve je Konto folgt dem Auslöser, höchstens 25 s und nie mehr als die halbe Zeit; mitlaufend sendet der Job nicht.

**Aufbewahrung am Ziel ist aus, bis sie jemand einschaltet** (`backup_targets.behalten_*`, NULL heißt aus). Ein Ziel soll
auch einen Fehler überleben, der hier zu viel löscht. Gelöscht wird nur, was nach Name **und** Versandprotokoll
(`sicherungsziel_dateien`) von dieser Installation stammt, nie unter die eingestellte Zahl und nur nach einem fehlerfreien
Versand. Was einmal entfernt wurde, geht nicht erneut hinüber, sonst liefe beides im Kreis. Archive des Protokolls haben
keine Regel.
