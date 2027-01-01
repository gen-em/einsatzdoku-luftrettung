## Entwickeln {#entwickeln}

Was BetreiberInnen tun, steht im [Betreiberhandbuch](Betreiberhandbuch.md). Regeln der Zusammenarbeit: `CLAUDE.md`. Prüfen:
`Pruefablauf.md`. Offene Punkte: `Backlog.md`, erledigte: `Backlog-Erledigt.md`.

### Ein Feld für Einsätze ergänzen {#neues-feld}

1. Update in `migrationen_katalog()` (`migration_lib.php`) mit `ALTER TABLE missions ADD COLUMN …`, dieselbe Kennung in die
   `skipped`-Liste von `schema.sql`.
2. Spalte ins `CREATE TABLE missions` von `schema.sql`. Fehlt sie dort, weichen neue und aktualisierte Anlagen ab.
3. Eintrag in `mission_fields.php` (§feldkatalog). Formular, Speichern, API und Anzeige ziehen nach.

Ein verschlüsseltes Feld braucht weder Schritt 1 noch 2, dafür `'store' => 'pat'` (§katalog) und einen Anhebelauf für den
Altbestand. In der Leseansicht ordnen `RANG` und `KARTE_ZIEL` in `einsatz.php` die Zeilen. Eine Spaltenbreite hängt an der
Klasse `c-dc-<spalte>`, nie an `:nth-child`: Das zählt Spalten ab und rutscht beim Streichen still auf die falsche.

### Ein Update, das Rechte einführt {#rechte-update}

Es muss **ohne diese Rechte ausführbar sein.** Verlangt Betrieb → Updates eine Rolle, die erst das Update anlegt, sperrt es alle
aus, und auf einfachem Webspace gibt es keine Kommandozeile. Wer einen Wächter vor eine Seite zieht, prüft den Zustand
**vor** dem Update mit. Der Notweg bleibt: die Anweisungen in der Reihenfolge des Katalogs im Datenbankwerkzeug ausführen,
neu anmelden, dann unter Betrieb → Updates „Ausstehende ausführen" drücken. Den Vermerk schreibt die Anwendung selbst.

### Zeiteingaben {#zeitfeld}

Uhrzeiten laufen über Textfelder der Klasse `zeitfeld` (`assets/zeitfeld.js`), nicht über `<input type="time">`: Dessen Anzeige
folgt dem Betriebssystem und zeigt dort „01:30 PM", auch auf einer deutschen Seite. Datumsfelder bleiben nativ. Geprüft
wird auf dem Server (`local_to_utc()`).

### Fremdes nur aus dem eigenen Haus {#fremdes}

Schriften liegen in `server/assets/fonts/`, Bibliotheken in `server/assets/vendor/`, Herkunft und SHA-256 im Dateikopf und in
`Lizenzen.md`. Ein neuer Schriftschnitt braucht die Datei und ein `@font-face` in `style.css`.

**Die Liste der Wegwerfdomains** (`server/wegwerfdomains.txt`) altert, ohne dass es auffällt. Vor jeder Auslieferung:

```
python3 tools/erzeugen/wegwerfdomains.py              # holen, prüfen, Unterschied zeigen
python3 tools/erzeugen/wegwerfdomains.py --schreiben
```

Das Werkzeug schreibt nicht, wenn eine bekannte Provider- oder Klinikdomain auf der Liste steht; die ÄrztIn dahinter käme nie
hinein und erführe nicht, warum. Dann wechselt man die Quelle. Danach Zahl und Datum in `Lizenzen.md` nachziehen.

**Neue Garmin-Modelle:** `tools/erzeugen/geraetemodelle.py` mit den Gerätedateien des SDK-Managers fahren und ausliefern. Der Job
`nachaufloesen` zieht bestehende Geräte nach; bis dahin steht dort die Teilenummer.

### Demo-Bestand {#demobestand}

Der Referenzbestand entsteht vollständig aus dem Repositorium. Die Reihenfolge steht in
`tools/referenzdatensatz/einspielen/LIESMICH.md`; sie zählt, denn eine Fixture aus einem halben Bestand sieht vollständig
aus. Danach:

1. `php tools/referenzdatensatz/fixture/erzeugen.php` schreibt `server/demo/fixture.json.gz`.
2. Ausliefern und unter Verwaltung → Installation, Karte „Demo-Konto", zurücksetzen.

Kennungen der Datensätze und Geräte sind nach einem Neuaufbau andere, das ist richtig so.

**Viele Daten:** `tools/messstand/messen.py --frisch` legt ein Konto mit 5000 Einsätzen an und misst Suche, Tagesansicht und
Backup. Nie gegen eine Anlage mit echten Daten; das Werkzeug füllt nur Konten mit dem Präfix `messstand`.

### Einrichter {#einrichter}

`install.php` bricht vor der ersten Tabelle ab, wenn die Datenbank nicht leer ist: `CREATE` lässt sich in MySQL nicht
zurückrollen, und ein halbes Schema hielte jeden weiteren Versuch auf. Es gibt absichtlich keinen Schalter, der
Vorhandenes löscht; es wäre der einzige Weg, eine Datenbank ohne Anmeldung zu leeren.

Dass jemand Zugriff auf den Webspace hat, belegt eine **Nachweisdatei** (`nachweis_lib.php`): `install-nachweis-…` und
`wiederher-nachweis-…` legt die Seite an, und der Mensch tippt die Kennung ab. `zweitfaktor-notweg-…` nennt die Seite, und
der Mensch legt sie an. Die Kennung steht im Dateinamen, weil eine Datei mit festem Namen abrufbar wäre. Das erste Konto ist
die BetreiberIn und bekommt einen Link statt eines Passworts.
