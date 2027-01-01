### Serverschlüssel {#serverschluessel}

`server_key` in `config.php` (32 Byte) verschließt, was der **Server** selbst wieder lesen muss:
`edsk1:base64(nonce ‖ Prüfsumme ‖ Chiffre)`, AES-256-GCM, Zusatzdaten `edsk1|<Zweck>`. Der Zweck bindet jedes Stück an
seine Stelle; wer ein Paket umbenennt, macht es unlesbar.

| Zweck | Wofür | Beim Wechsel |
|---|---|---|
| `sicherungsziel:<id>:<feld>` | Zugangsdaten eines Backup-Ziels | umgehüllt |
| `totp\|<konto>` | Geheimnis des Zweitfaktors | umgehüllt |
| `adminkonto\|<kennung>` | Begleitdatei `konto.json` | umgehüllt |
| `adminpaket\|<kennung>\|<paket>\|<teil>` | jeder Eintrag eines Konto-Backups | umgehüllt |
| `protokollarchiv\|<name>\|<teil>` | Archive des Protokolls | umgehüllt, unter neuem Namen |
| Komplett-Backup `EDKOMP1` | je Block zu 256 KiB, kein `edsk1:` | bleibt unter dem bisherigen |

`sk_oeffnen()` gibt bei Misserfolg `null` zurück, und jeder Aufrufer muss das sagen; ein still leeres Passwort endete als
„Zugang verweigert". Geschrieben wird `config.php` in eine Nebendatei mit Endung `.php` (eine `.tmp` wäre als Text
abrufbar), zur Probe ausgeführt, umbenannt, und der OPcache-Eintrag wird verworfen.

#### Wechsel

Solange `server_key_alt` daneben steht, ist die Lage `rotation`: Versiegelt wird mit dem neuen, geöffnet mit beiden. Sind
beide Werte gleich, ist es ein abgebrochener Anfang und gilt als `bereit`.

1. **Beginn** (`serverschluessel_wechseln()`): schreibt erst den bisherigen nach `server_key_alt`, dann den neuen. Nicht
   neben einem Wechsel des Anteils. Protokoll, Mail an jede BetreiberIn.
2. **Umhüllen** (Job `schluesselwechsel`, `schluesselwechsel_lib.php`): Ziele, Zweitfaktor, Konto-Backups, Archive. Je
   Stück: mit dem bisherigen öffnen, neu versiegeln, neu öffnen und vergleichen, erst dann ersetzen. Der Zustand ist ein
   Zeiger, keine Liste; sie wüchse über das Feld hinaus.
3. **Nachweis:** ein Durchgang, der nur liest, frühestens zehn Minuten nach dem Beginn (`SW_NACHZUEGLER_S`). Jeder
   Prozess hält den Schlüssel im Speicher und versiegelt bis zu seinem Ende mit dem bisherigen.
4. **Abschluss** (`serverschluessel_alt_entfernen()`): verlangt den Nachweis, ein Komplett-Backup unter dem neuen und die
   beantwortete Rückfrage zum Schlüsselblatt (`sw_bedingungen()`).

- **Sperre:** Jeder Griff an einen Schlüssel läuft über `schluessel_unter_sperre()` auf der Zeile des Jobs. Zwei
  gleichzeitige Wechsel überschrieben sonst einen Schlüssel, unter dem schon Stücke liegen. Stirbt ein Lauf, verfällt die
  Sperre nach einer Stunde.
- **Ein Stück, das nicht umzuhüllen ist,** hält den Rest nicht auf; die Karte nennt es, der Abschluss bleibt zu. Was mit
  keinem Schlüssel aufgeht, war vorher schon verloren und wird nur genannt.
- **Dateien** gehen über `sicherungen/.schluesselwechsel/` und `rename`. Mit 3 s (mitlaufend) werden sie nie umgehüllt, nur
  nachgewiesen.
- **Ein Eintrag von Hand** in `config.php` wird wie ein Beginn behandelt.
- **Nach dem Einspielen eines Komplett-Backups** beginnt der Nachweis von vorn; die Dateien dort sind andere.
- **Was auf einem Backup-Ziel liegt,** bleibt unter dem bisherigen. Dessen Schlüsselblatt wird aufgehoben, solange dort
  etwas liegt.
