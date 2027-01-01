### Der Feldkatalog {#feldkatalog}

Zusatzfelder stehen in `mission_fields.php`; Formular, Speichern, API, Anzeige, Export und Backup ziehen nach. Der
Dateikopf erklärt alle Schlüssel. Die Reihenfolge dort ist die im Formular, in der Tabelle und im Export.

| Schlüssel | Wirkung |
|---|---|
| `store => 'pat'` | liegt im `pat_blob`, keine Spalte (`mf_ist_spalte()`) |
| `role_gate`, `cap_gate`, `kind_gate` | zeigen oder **verstecken** |
| `show_if` | ausgeschlossenes Unterfeld, wird **geleert** |
| `gruppe`, `nebeneinander`, `einzug`, `darstellung` | Platz und Form im Formular; ohne Gruppe unter „Weitere Angaben" |
| `options`, `options_src`, `suggest_src` | feste Werte (Liste oder Wert und Beschriftung), Stammdaten, Vorschläge |
| `day_col`, `tag`, `such_label` | Tabelle, Plakette, Suchfeld |
| `vorbelegt_bei` | setzt einen Haken beim Nachtragen, solange ihn niemand angefasst hat |

`mf_missions_register()` führt jede Spalte von `missions` einmal und sagt je Zweck (Export, Backup, Import, Suche …), ob
und an welcher Stelle sie vorkommt; fehlt sie, steht der Grund in `mf_missions_gruende()`. `mf_spalten($zweck)` liefert die
Liste, `mf_spalten_sql()` den SQL-Text. Die Reihenfolge ist Teil des CSV-Formats.

### Was Speichern leert und was es behält {#speichern}

- **Versteckt durch ein Tor:** Das Feld kommt am Dienst nicht vor, sein Inhalt bleibt gültig. Gefragt wird immer der
  eingefrorene Stand des Diensttags.
- **Ausgeschlossen durch `show_if`:** Transport „Ambulant" mit Zielklinik wäre ein Widerspruch; der Wert wird vor den Augen
  der Person geleert.
- „Belegt" heißt bei einem Haken: gesetzt. Sonst wäre jeder gespeicherte Haken belegt und kein Tor griffe.
- Beim Nachtragen gehört eine Phase vor Dienstbeginn zum Folgetag. Verglichen werden Minuten, nicht Text.
- Der Abfahrtort steht nur im Formular, wenn weniger als zwei GPS-Punkte da sind.

### Gemeinsame Prüfschicht {#pruefschicht}

Formular, Import, Gerät und Backup prüfen mit denselben Funktionen aus `validate_lib.php`: Bereiche, Längen, Formate,
Mengen, echte Kalendertage. An einem verschlossenen Wert prüft sie Form und Größe; den Inhalt prüfen das Gerät beim
Erzeugen und der Browser beim Öffnen.

### Eine Stelle je Sache {#register}

Für diese Dinge gibt es genau einen Weg. `tools/zaehlung/register.php` zählt jeden daneben und hält Stufe 1 an.

| Sache | Weg |
|---|---|
| Konfiguration, Sitzung | `konfig()`, `sitzung_starten()` |
| Eingang und Antwort eines Endpunkts | `api_methode()`, `api_rumpf()`, `json_out()` |
| Formularfeld lesen | `post_text()`, `get_text()`, `post_datum()`, `get_datum()` |
| Schema fragen, Transaktion | `db_hat_…()`, `db_spalte_…()`, `db_transaktion()` |
| `app_state` | `app_state_lesen()`, `app_state_setzen()`, `app_state_einmalig()` |
| Einsatz laden, Kindtabellen schreiben | `einsatz_laden()`, `einsatz_…_ersetzen()` |
| Zahl, Größe, Datum, Zeit | `format_lib.php`, im Browser `EdFormat` |
| Anfrage und Meldung im Browser | `EdApi`, `EdHtml.meldung()` |
| Meldung über eine Umleitung | `flash_setzen()`, `flash_holen()`; **kein Geheimnis hinein**, es läge in der Sitzungsdatei |
| ZIP, Liste mit Suche und Reitern | `zip_lib.php`, `ui_listenkopf()`, `ui_listenfuss()`, `ui_reiter()` |
| Fehler melden | `system_melden()`, ohne Datenbank `system_rueckfall()` |

Das Register ist eine Liste, kein Spürsinn: Es sieht nur, wofür jemand eine Zeile angelegt hat. Wer zusammenführt, zählt am
Ende einmal unabhängig nach. Steht eine Decke über null, steht der Grund daneben.

Was an diesen Bausteinen leicht übersehen wird:

- **`db_transaktion()`** öffnet in einer fremden Transaktion keine eigene und bestätigt dann auch nichts.
- **`TIMESTAMP` rechnet MySQL nach UTC um, `DATETIME` nicht.** Die Verbindung steht fest auf UTC.
- **`EdApi`** wirft nie. `ok` heißt „angekommen", nicht „fachlich gelungen". Eine Meldung, die das Verlassen der Seite
  überleben muss, braucht `{ueberdauert: true}`.
- **`ui_meldung_markup()` und `EdHtml.meldung()`** maskieren ihren Text; ein Tag darin erscheint als Text.
- **`json_fehler()`** schreibt den vollen Text ins Protokoll und gibt nach außen nur eine Kennung.
- **Die Rundenzahl der Ableitung** ist überall Pflichtparameter; ein Vorgabewert fiele erst bei der nächsten Anhebung auf.
- **`AUTH_VERGLEICHSWERT`** muss zur Rundenzahl von `PASSWORD_DEFAULT` passen, sonst verrät die Dauer wieder das Konto;
  `login.php` prüft es.
- **`ui.php` lädt auf oberster Ebene nichts,** weil der Einrichter sie vor der `config.php` braucht.
- **Zahlen als Feldschlüssel** werden in PHP zu Ganzzahlen; `e()` bricht dann ab. Jahr und Monat als Text führen.
