---
kuerzel: NL
titel: Nachlauf statt voller Wiederholung (Prüfstand)
stand: freigegeben
datum: 2027-01-01
gelesen_gegen:
  einsatzdoku-luftrettung: 4f78c8d7 (Zweig von Schritt 13, Web 28.4.3)
gehoert_zu: eigener Werkzeugschritt vor Schritt 14 (Q-NL-01)
voraussetzung: Schritt 13 und die Reparaturen Nr. 592/596 sind gemergt
code_enthalten: nein
pakete: [NL-01, NL-02, NL-03, NL-04, NL-05, NL-06, NL-07, NL-08]
offene_fragen: []
anlage: konzept-nl/zuordnung.json
---

# Konzept NL: Nachlauf statt voller Wiederholung

## Statusblock

| | |
|---|---|
| Stand | **Freigegeben** von der BetreiberIn am 2027-01-01, Bau vor Schritt 14. Begonnen am 2027-01-02 auf `8f39c32` (Schritt 13 und Nr. 592/596 auf `main`) |
| In Arbeit | NL-05 (Zweig `claude/project-thread-uhsvcf`, Schritt 29) |
| Erledigt | NL-01 bis NL-03; NL-04 gebaut, Abnahme mit dem Lauf aus NL-05 |
| Hakt | nichts |
| Prüfdokument | entsteht mit NL-08 |

Dieses Konzept legt keine Versionsnummern fest. Es ändert nur `tools/`, `docs/` und `CLAUDE.md`, also keine der drei Fassungen.

## 1. Aufgabe

**Auftrag (BetreiberIn, 2027-01-01):** Konzept für die neue Prüfregel. Grundlage ist die Auswertung der Prüfstände vom selben Tag.

**Ergebnis, das erreicht sein muss:**

1. Nach einem vollen Prüfstand kostet eine Korrektur an Prüfmitteln oder Dokumentation einen **Nachlauf** statt eines zweiten vollen Laufs.
2. Kein Ergebnis bleibt als grün stehen, wenn sich etwas geändert hat, von dem es abhängt.
3. Rot hält weiter auf. Ein Ergebnis, das ohne belegte Ursache zwischen Rot und Grün wechselt, wird nie durch einen Nachlauf grün.
4. Das Tor rechnet jeden Nachlauf selbst nach.
5. Komplett-Backup und Backup-Kreislauf laufen im vollen Prüfstand auch gegen MySQL 8.4.

**Nicht Teil der Aufgabe:**

| Thema | Warum |
|---|---|
| Nachlauf nach Änderungen an `server/`, `android/` oder `watch/` | Hier läuft weiter alles neu. Erst nach Erfahrung mit dem Nachlauf neu bewerten |
| Firefox und WebKit seltener fahren | dito |
| PHP 8.3 als zweite Fassung, Uhr-Stufe II, `edbak` je Datenbankpaar | bleibt in Nr. 300 |
| Nur einzelne Seiten im Nachlauf des Bilderlaufs | zweite Ausbaustufe, falls Handbuchkorrekturen oft nach dem Grundlauf kommen |

## 2. Begriffe

| Begriff | Bedeutung |
|---|---|
| **Grundlauf** | ein voller Prüfstand (`umfang=voll:…`), der nichts erbt und jede Probe misst, die Stufe und Berührung gegen `main` verlangen. Sein Bericht darf rote Punkte enthalten. „Voll" heißt heute nicht „alle Proben" (F-NL-14) |
| **Nachlauf** | ein Lauf, der sich auf genau einen Grundlauf bezieht, das Nötige misst und den Rest von dort erbt |
| **Unterschied** | alle Dateien, die sich zwischen dem Baum des Grundlaufs und dem jetzigen Baum unterscheiden, auch gelöschte und umbenannte (alter und neuer Pfad) |

## 3. Bestand (gemessen am 2027-01-01)

| Nr. | Befund | Fundstelle |
|---|---|---|
| F-NL-01 | In `haupt` und in jedem vollen Lauf erbt keine Probe. Jede Korrektur ändert den Baum, der Bericht passt nicht mehr, und alles läuft neu | `auswahl.py`, `erbfehler()`; `bericht.py`, Lage 1 und 5 |
| F-NL-02 | Lauf in drei Engines: 7 711 bis 12 205 s laut Berichten, in Schritt 13 rund 3 h 42 min. Firefox und WebKit tragen grob zwei Drittel | Messprotokoll PU-09; Commits seit 07.11.2026 |
| F-NL-03 | Fünf lange Wiederholungen in drei Engines, zwischen denen sich nur Doku, Buchführung oder die Ausgabe der Bedienprobe änderten, fanden keinen Anwendungsfehler. Vier davon sind gemessen: zusammen 12 h | `8e21a436`, `f0b74ecd`, `592a3e8f`, `6d0638a1`, `a99ea212` |
| F-NL-04 | **Gegenbeispiel:** Nr. 328 (Backup nicht zu öffnen) fand ein zweiter voller Lauf über denselben Baum. Im ersten war die Komplettprobe grün, einzeln gefahren auch. Den zweiten Lauf gab es nur, weil im ersten die Schemaprobe nicht gemessen war | Prüfdokument P5c, Abschluss, zweiter Lauf; F-P5c-170 |
| F-NL-05 | **Die heutige Zuordnung ist für das Erben zu lückenhaft.** Rund 60 Dateien, von denen Proben abhängen, nennt kein Muster. Das betrifft auch das Erben, das es in `neben` schon gibt | Anlage; drei unabhängige Prüfungen, Abschnitt 4 |
| F-NL-06 | Der Bericht trägt den Baum vom **Ende** des Laufs. Wird während des Laufs etwas geändert, behauptet er einen Stand, den die frühen Proben nie gesehen haben. In Schritt 13 änderten sich während des Laufs drei Kurzanleitungen | `bericht.py`, `baum_hash()`; `pruefen.sh` hält keinen Stand vom Anfang fest |
| F-NL-07 | Die Bedienprobe schreibt ihre Ausgabe in versionierte Dateien. Der Baum ändert sich also durch den Lauf selbst | `tools/bedienprobe/ausgabe/` |
| F-NL-08 | `stilvergleich` misst gegen `origin/main`, `nummern` gegen alle fernen Zweige. Beide können ohne Änderung im Baum kippen | `gegen.sh`, `nummern.py` |
| F-NL-09 | Ergebnisse können mit dem Datum altern: Der Messstand war am 1. Januar rot, weil er im leeren Jahr 2027 suchte | F-GV-35 |
| F-NL-10 | `uhr-krypto` übersetzt Dateien aus `watch/source/`, das Muster `uhr` nennt die Probe nicht | `krypto-probe/monkey.jungle` |
| F-NL-11 | „Zweimal hintereinander grün" ist keine allgemeine Regel, sondern war die Abnahme von Konzept MA (E-MA-34); Konzept OF hat sie übernommen | `c30f2e26^`, `eee70469^` |
| F-NL-12 | Komplettprobe und Kreislauf `edbak` laufen im Prüfstand nur gegen MariaDB. Nr. 597 (Komplett-Backup auf MySQL 8 leer) kam deshalb einen Tag nach einem grünen vollen Lauf durch | Nr. 300, Nr. 597 |
| F-NL-13 | Der Messstand läuft fast am Ende. Er lässt sein Konto mit rund 5 000 Einsätzen stehen, das Verwaltungsseiten danach zeigen | `messen.py`; Reihenfolge aus `auswahl.py` |
| F-NL-14 | „Voll" hebt Engines, Breiten und Seiten und holt drei Bildproben dazu. Die übrigen Proben folgen weiter der Berührung. Ein voller Lauf über einen Zweig, der nur `tools/` und `docs/` ändert, fährt keinen Kreislauf, keinen Messstand und keine Komplettprobe | `auswahl.py`, `treffer()` und `proben_mit_umfang()` |
| F-NL-15 | `git diff --name-only` nennt bei einer Umbenennung nur den neuen Pfad. Eine nach `docs/konzepte/` verschobene Datei sähe folgenlos aus | `auswahl.py`, `bericht.py` |
| F-NL-16 | Der Prüfstand fährt die Komplettprobe ohne `--pruefdb`. Die Rückspielung entfällt dann, und sie ist der Teil, der Nr. 597 zeigt | `komplett/probe.php`; Nr. 597 |

## 4. Die Zuordnung Datei zu Probe

**Wie geprüft:** Drei Agenten (zweimal Opus, einmal Fable) haben unabhängig, ohne Kenntnis voneinander und ohne Hinweis auf erwartete Lücken, für alle 55 Proben außerhalb der Riegel jede Datei außerhalb von `server/`, `android/` und `watch/` gesucht, von der das Ergebnis abhängt. Gelesen wurde statisch, gefahren wurde nichts.

**Ergebnis:** 855 Dateien eingeordnet. Alle drei fanden dieselben Hauptlücken:

1. die Kette hinter `vergleich/pruefkonto.py` (Anmeldung der Prüfkonten), an elf Proben, in fast keinem Muster;
2. `tools/proben/huelle/`, das mehrere andere Proben und `android-bau` mitbenutzen;
3. Handbuch, Betreiberhandbuch, „Was ist NAdoku" und `docs/bilder/`: Die Seiten zeigen sie, also hängen `bilderlauf`, `bilderlauf-dunkel` und `barrierefreiheit` daran;
4. Aufbau und Befüllung der Anlage;
5. fünf der sechs Skripte des Messstands.

**Abgleich:** Es gilt die **Vereinigung** der Funde. Was nur ein Agent nennt, gilt als abhängig. Folgenlos ist nur, was alle drei so einstuften. Nennen nicht alle drei eine Abhängigkeit, steht sie in der Anlage unter `nicht_einig`; sie zwingt zum Messen, genügt aber nicht für B5. `von_hand_gefahren` ist nur eine Notiz: Diese sieben Dateien ruft kein Prüfstand auf, für die Auswahl gilt ihr Eintrag unter `proben`. Einzige Ausnahme sind die `LIESMICH.md` unter `tools/`: Ein Agent hatte einige über Ordnermuster erfasst; die Gegenprobe (Suche über `tools/` und `android/`) zeigt, dass nur der Riegel `bestand` sie liest.

**Die vollständige Liste ist die Anlage** [`konzept-nl/zuordnung.json`](konzept-nl/zuordnung.json). Sie kennt drei Klassen, geprüft in dieser Reihenfolge:

| Klasse | Inhalt | Folge im Nachlauf |
|---|---|---|
| `folgenlos` | Konzepte, Mockups, Changelog, Kurzanleitungen, Riegel-Werkzeuge und Ähnliches | löst keine Probe aus |
| `voll` | `server/`, `android/`, `watch/`, der Prüfstand, Aufbau der Anlage, Anmeldekette, `motor.mjs`, `.gitattributes` | **kein Nachlauf möglich**, neuer Grundlauf |
| `proben` | 246 Dateien mit den Proben, die an ihnen hängen | diese Proben messen neu |
| *ohne Eintrag* | jede neue oder vergessene Datei, heute zwei | wie `voll` |

Der letzte Fall ist der Kern der Absicherung: **Eine fehlende Zeile kostet Zeit, nicht Schutz.** Ein falsches Grün braucht eine *falsche* Zeile. Dagegen steht die Messung in NL-05.

Die Anlage ersetzt im Nachlauf für Dateien außerhalb von `server/`, `android/` und `watch/` die heutigen Muster. Diese sind dort teils zu eng (F-NL-05), teils zu weit: `tools/stilvergleich/**` löst heute auch den Bilderlauf aus, obwohl er nichts daraus liest.

## 5. Die neue Regel

### 5.1 Ablauf

1. `main` hereinholen, alle Änderungen abschließen, Dokumentation eingeschlossen. Auch neue Dateien jetzt anlegen und in die Zuordnung eintragen: Später erzwingt beides einen neuen Grundlauf.
2. **Grundlauf** fahren. Er läuft bis zum Ende durch, auch wenn etwas rot ist, damit alle Befunde auf einmal vorliegen.
3. Den gemessenen Baum **sofort mit dem Bericht committen**, auch wenn er rot ist, und pushen.
4. Alles grün und nichts mehr zu ändern: Pull Request öffnen, fertig. **Ein grüner Lauf genügt.**
5. Sonst: Ursache jedes roten Punkts klären, als Befund ins Konzept schreiben, beheben, committen.
6. `pruefen.sh --nachlauf` fahren. Der Prüfstand entscheidet, ob ein Nachlauf erlaubt ist, und sagt sonst den Grund.
7. Auch den Nachlauf **sofort mit Bericht committen**. Ist er rot, weiter bei 5. Der nächste Nachlauf bezieht sich auf denselben Grundlauf, muss aber auch das neue Rot erklären (B5).
8. Ein Commit mit Bericht wird nie nachträglich geändert (`--amend`, Rebase), sonst verschwindet ein roter Bericht. Hat ein Lauf keine Datei geändert, trägt ein leerer Commit (`--allow-empty`) den Bericht.

### 5.2 Wann ein Nachlauf erlaubt ist

Alle Bedingungen müssen gelten, sonst ist ein neuer Grundlauf nötig:

| Nr. | Bedingung |
|---|---|
| B1 | Der Grundlauf ist der **jüngste** Commit des Zweigs mit einem vollen Bericht, Vorfahr des jetzigen Stands und nicht schon auf `main`. Einen älteren zu wählen ist nicht möglich |
| B2 | Sein Bericht gilt seinem eigenen Baum, trägt `umfang=voll:…`, alle drei Engines, kein geerbtes Ergebnis, `anlage=neu` und **jede Probe, die Stufe und Berührung verlangen**. Ist gegen `main` außerhalb von `server/`, `android/` und `watch/` eine Datei der Klasse `voll` oder ohne Eintrag berührt, muss er `voll:alles` sein, denn die heutigen Muster wählen dort nicht alle abhängigen Proben (F-NL-05). Die Sollmenge rechnet `auswahl.py`; ein mit `--datei` verkürzter Lauf fällt damit heraus |
| B3 | Seine Stufe ist mindestens die, die der jetzige Unterschied gegen `main` verlangt. Kommen Proben hinzu, die der Grundlauf nicht zu fahren hatte, misst sie der Nachlauf |
| B4 | Keine Datei im Unterschied hat die Klasse `voll` oder gar keinen Eintrag |
| B5 | Jede Probe, die im Grundlauf **oder in einem späteren Bericht** rot war, hängt laut Anlage (`einig`) an mindestens einer Datei, die sich **seit dem letzten roten Bericht dieser Probe** geändert hat |
| B6 | Die Fassungen von PHP, Datenbanken, Playwright, Android- und Uhr-SDK sind dieselben wie im Grundlauf. Ausnahme: Was im Grundlauf fehlte, darf nachgerüstet sein |
| B7 | Zwischen den Commits von Grundlauf und Nachlauf liegen höchstens sieben Tage |

**Zu B5:** Ist an einer roten Probe nichts geändert worden, wäre ein grünes Ergebnis nur ein zweiter Versuch. Die Maschine prüft, *dass* etwas geändert wurde; *ob* es die Ursache war, steht als Befund mit Nummer im Konzept. War die Ursache die Umgebung (Zeitgrenze, Neustart), gibt es nur zwei Wege: die Probe unempfindlich machen oder ein neuer Grundlauf.

**Spätere Berichte** heißt hier und in 5.3 und 5.5: alle Berichte des Zweigs nach dem Grundlauf, gleich welchen Umfangs. Berichte, die mit `main` hereinkamen, zählen nicht (Commits `GRUNDLAUF..HEAD` ohne die von `origin/main`).

**B5 gilt nicht für Riegel.** Sie laufen immer, und das Tor misst sie selbst nach.

### 5.3 Was der Nachlauf misst

1. **Immer:** alle Riegel, `erzeugen`, `steuerung`, `nummern`, `stilvergleich` (F-NL-08), `kreislauf-edbak` und `komplettprobe` (F-NL-04), dazu die Backup-Proben auf MySQL 8.4 aus NL-03. Kreislauf, Komplettprobe und die MySQL-Proben laufen nach diesem Punkt nur, wenn auch der Grundlauf sie zu fahren hatte; verlangt ein anderer Punkt sie, laufen sie in jedem Fall.
2. Jede Probe, die im Grundlauf oder in einem späteren Bericht **rot** oder **nicht gemessen** war.
3. Jede Probe, die laut Anlage an einer Datei im Unterschied hängt (`einig` und `nicht_einig`).
4. Jede Probe, die Stufe und Berührung gegen `main` jetzt verlangen und die der Grundlauf nicht zu fahren hatte (B3).
5. Die Voraussetzungen (`nach`) jeder Probe, die misst.

Engines, Breiten und Seiten sind die des Grundlaufs. Grundlauf und Nachlauf starten beide auf einer **neu aufgebauten** Anlage (`hochfahren.sh --neu`, E-NL-12). Alles Übrige erbt; ein geerbter Hinweis bleibt im Protokoll des Tors als Hinweis sichtbar.

Maßgeblich für B3, B4 und Punkt 3 ist immer der **ganze** Unterschied zum Grundlauf, gerechnet mit `--no-renames` (F-NL-15). Geerbt wird nur vom Grundlauf, nie von einem Nachlauf.

### 5.4 Der Bericht

| Feld | Wert |
|---|---|
| Kopfzeile | Stufe des Grundlaufs, Baum vom Ende des Nachlaufs |
| `umfang` | `nachlauf` |
| `grundlauf` | Commit des Grundlaufs, 40-stellig |
| `NAME` | `0`, `hinweis`, rot wie bisher, oder `ererbt:<Baum des Grundlaufs>` |
| `umgebung` | die Fassungen aus B6 ohne Leerzeichen, fehlende als `-`; steht ab NL-06 in jedem Bericht |
| `anlage` | `neu`, nur nach einem Aufbau mit `hochfahren.sh --neu` in diesem Lauf, sonst `-`; ab NL-06 in jedem Bericht |
| `motoren`, `breiten`, `seiten` | wie im Grundlauf |

### 5.5 Was das Tor prüft

Eine neue rote Lage in `bericht.py`. Das Tor rechnet **mit derselben Funktion wie der Prüfstand** nach. Dazu liest es den Grundlauf und **alle späteren Berichte des Zweigs** (Abgrenzung in 5.2):

- B1 bis B7 und `anlage=neu` in beiden Berichten; für B6 vergleicht es die Berichte, denn der Läufer auf GitHub hat eine andere Umgebung;
- jede Probe aus 5.3 ist wirklich gemessen und grün oder `hinweis`;
- keine Probe des Grundlaufs fehlt, und kein geerbter Wert war im Grundlauf oder danach rot oder nicht gemessen;
- Stufe, Engines, Breiten und Seiten entsprechen dem Grundlauf.

Die vorhandenen Lagen müssen den neuen Umfang kennen, sonst lehnen sie ihn ab oder lassen zu viel durch:

| Lage | Änderung |
|---|---|
| 1 Baum, 2 Stufe, 3 Flächen, 4 Riegel | unverändert; ein geerbter grüner Bau gilt wie heute als gebaut |
| 5 Rot hält auf | bleibt; `grundlauf`, `umgebung` und `anlage` sind keine Proben |
| 6 Engines, Breiten, Seiten | `nachlauf` zählt wie voll. Heute gälte ein unbekannter Umfang als schmal, und Chromium allein genügte |
| 7 Umfang | `nachlauf` ist überall zulässig, wenn die neue Lage grün ist, auch wo voll verlangt ist |
| 8 Erben vom direkten Vorgänger | gilt nur noch für den schmalen Lauf |

### 5.6 Verhältnis zu dem, was es schon gibt

| Regel | Änderung |
|---|---|
| Erben in `neben`, schmaler Lauf | bleibt, mit zwei Ergänzungen für Dateien außerhalb von `server/`, `android/`, `watch/`: Klasse `proben` sperrt das Erben für die genannten Proben, Klasse `voll` und fehlender Eintrag sperren es ganz. Für `server/`, `android/` und `watch/` gelten dort weiter die heutigen Muster |
| Nach einem fremden Merge (`Pruefablauf.md` 5.3) | Nachlauf möglich, wenn `main` nur Dateien mitbringt, die B4 erfüllen. Bringt `main` Servercode mit, ist ein Grundlauf nötig |
| Hauptstufe | braucht immer einen Grundlauf. Danach darf ein Nachlauf den Bericht für den Pull Request liefern |
| R91, Nachprüfung auf Staging | unverändert |

## 6. Durchgespielt an früheren Läufen

B4 und die Auswahl aus 5.3 mit der Anlage auf echte Commits angewandt. Gerechnet, nicht gefahren. Die übrigen Bedingungen lassen sich an alten Berichten nicht prüfen, weil ihnen Felder fehlen.

| Fall | Dateien im Unterschied | Ergebnis |
|---|---|---|
| Schritt 13, zweiter Durchgang (`f043a436` → `4f78c8d7`) | 15 | **Nachlauf.** Neben den immer gemessenen: `messstand`, `kreislauf-csv`, `gpxprobe`, `spurprobe`, `spaltenregister-wegprobe` |
| MA Lauf 3, OF Lauf 4, R17-30 zweimal | 2, 2, 7 und 3 | **Nachlauf**, nur die immer gemessenen; im Fall mit 7 Dateien dazu `schemaprobe`, weil sie im Grundlauf nicht gemessen war |
| OF Lauf 3 (`8f0d1c80` → `5acd6dfa`) | 3 | **Nachlauf**, dazu `messstand` |
| KA-06b-2, `492ba17a` → `a99ea212` | 3 | nach B4 ja, **nach B5 nein**: Anlass war eine wackelnde WebKit-Probe ohne Korrektur |
| KA-06d, 06e, KA-07 und die übrigen Folgeberichte seit 07.11.2026 | 4 und mehr | **Grundlauf**, weil `server/`, `android/`, `watch/` oder der Prüfstand berührt war |

**Erwartete Ersparnis:** in Schritt 13 rund 2½ bis 3 Stunden (Schätzung; der Messstand braucht gut 25 Minuten, beide Kreisläufe laufen in drei Engines; ein echter Nachlauf ist noch nicht gemessen). Der Gewinn fällt nur an, wenn zwischen den Läufen kein Anwendungscode geändert wurde. Wo der Grundlauf echte Fehler findet, bleibt der zweite volle Lauf, und dort ist er auch sinnvoll.

## 7. Restrisiken

| Nr. | Risiko | Gegenmittel | Was bleibt |
|---|---|---|---|
| RI-01 | Eine Datei ist falsch eingetragen, oder eine Probe liest später eine Datei, die als folgenlos geführt wird | drei unabhängige Prüfungen, Vereinigung, Messung in NL-05; die Messung wird je Hauptversion wiederholt | ein Lesezugriff, den weder Lesen noch Messen zeigt, und die Zeit zwischen zwei Messungen |
| RI-02 | **Fehler, die nur manchmal auftreten, bekommen weniger Gelegenheiten.** Ein Fehler wie Nr. 328 wäre mit dieser Regel nur gefunden worden, weil die Komplettprobe jetzt immer neu misst. B5 hätte ihn nicht gezeigt, denn im ersten Lauf war nichts rot | `komplettprobe` und `kreislauf-edbak` messen in jedem Nachlauf, dessen Grundlauf sie zu fahren hatte; zeitabhängige Lagen werden in der Probe erzwungen, wie seither in der Komplettprobe | seltene Wettläufe in allen übrigen Proben. Ein einzelner grüner Lauf hat sie nie ausgeschlossen |
| RI-03 | Wechselwirkungen zwischen Proben zeigen sich im Nachlauf nicht, und eine Probe kann still eine Vorgängerin brauchen | Der Grundlauf misst sie; die Korrektur darf keinen geteilten Aufbau berühren (B4); beide Läufe starten auf neuer Anlage; echter Nachlauf in NL-08 | eine korrigierte Probe, die eine andere neu stört. Das zeigt erst der nächste Grundlauf |
| RI-04 | Die Regel selbst hat einen Fehler | Selbstprobe mit je einer roten Lage, Tor rechnet nach | wie bei jedem Prüfmittel |
| RI-05 | Ein roter Lauf wird nicht committet und einfach wiederholt, oder jemand ändert eine Zeile nur, damit B5 erfüllt ist | Pflicht zum Commit, Befund mit Ursache im Konzept; der Prüfstand merkt sich rote Läufe örtlich und verweigert den nächsten Nachlauf, solange der Bericht nicht committet ist | nach einem neuen Container ist das örtliche Gedächtnis fort. Auch heute sieht das Tor nur, was im Commit steht (`Pruefablauf.md` 5.2) |

## 8. Arbeitspakete

Ein Paket nach dem anderen. Modell: Opus. Fächerung: nur wo angegeben. Bis NL-08 gemergt ist, gilt die heutige Regel.

### NL-01 Der Bericht gilt dem gemessenen Stand

- **Aufgabe:** Baum nach `erzeugen` und vor der ersten Probe festhalten, am Ende vergleichen. Erlaubt sind nur die Ausgabe der Bedienprobe und Dateien der Klasse `folgenlos`; letztere nennt der Lauf als Hinweis. Alles andere macht den Lauf rot, mit Dateinamen. Im Bericht steht der Baum vom **Ende**, sonst passt er nach jeder Bedienprobe nicht zum Commit. Die Liste `folgenlos` kommt dafür schon hier in `pruefablauf.json`.
- **Abnahme:** Gegenprobe: eine Datei unter `server/` während eines kurzen Laufs ändern, der Lauf wird rot. Dieselbe Probe mit einem Konzept: Hinweis.

### NL-02 Die Zuordnung

- **Aufgabe:** Die Anlage nach `pruefablauf.json` übernehmen, vorher gegen den dann aktuellen Baum nachziehen (Nr. 592/596 und spätere Änderungen). Eine Funktion in `auswahl.py` liefert je Datei Klasse und Proben; das Erben in `neben` nutzt sie nach 5.6. Alle Unterschiede in `auswahl.py` und `bericht.py` mit `--no-renames`. `uhr-krypto` ins Muster `uhr` (F-NL-10). Die Selbstprobe, die `docs/Handbuch.md` beim Bilderlauf für folgenlos erklärt, umdrehen. Neuer Schalter `--alles`: voller Lauf mit allen Proben unabhängig von der Berührung (F-NL-14), im Bericht `umfang=voll:alles`. Den Wert kennen Prüfstand und Tor ab diesem Paket.
- **Abnahme:** `--abdeckung` nennt jede versionierte Datei ohne Eintrag; Fälle in der Selbstprobe für jede Klasse, für eine neue, eine gelöschte und eine umbenannte Datei; `--alles --trocken` wählt jede Probe; Tabelle in `Pruefablauf.md` 4 neu erzeugt.

### NL-03 MySQL 8.4 für die Backups

- **Aufgabe:** In der Hauptstufe und mit `--alles` Komplettprobe **mit `--pruefdb`** und Kreislauf `edbak` (Chromium) zusätzlich gegen MySQL 8.4.0 aus dem Modul `plattform`. Auch die vorhandene Komplettprobe gegen MariaDB bekommt `--pruefdb` (F-NL-16). Weg aus GV-15: Schema aus `schema.sql`, Bestand über die Anwendung oder nur als Daten; ein vollständiger Abzug aus MariaDB lässt sich nicht einspielen. Die Anlage steht danach wieder auf MariaDB, auch nach einem Abbruch. Die neuen Proben kommen in die Zuordnung und in die Liste der immer gemessenen.
- **Abnahme:** grün auf MySQL 8.4.0 und MariaDB, ohne offene Erwartung. Gegenprobe: mit dem Fehler aus Nr. 597 wird die neue Probe rot. Nr. 300 wird um den erledigten Teil gekürzt. Zusätzliche Laufzeit messen und nennen.

### NL-04 Kurze und fehleranfällige Proben zuerst

- **Aufgabe:** Riegel, dann Serverproben, Kreisläufe und Messstand, danach die langen Bildproben (`bilderlauf`, `bedienprobe`, `barrierefreiheit`, `bilderlauf-dunkel`). Voraussetzung: Der Messstand löscht sein Konto am Ende (F-NL-13). Die Reihenfolge steht an einer Stelle in `pruefablauf.json`, `nach` gilt weiter.
- **Risiko:** Die Bildproben laufen dann auf einer benutzten Anlage. Ob sie das vertragen, ist nicht belegt: In Schritt 13 lief auch `bilderlauf-dunkel` noch vor dem Messstand.
- **Abnahme:** der Lauf aus NL-05. Lässt sich ein Rot nur durch die Reihenfolge erklären und nicht sauber beheben, bleibt die alte, und das Paket endet mit diesem Befund.

### NL-05 Messen statt nur lesen

- **Aufgabe:** Während eines Laufs mit `--alles` je Probe aufzeichnen, welche versionierten Dateien ihre Prozesse und der Server der Anlage öffnen, und gegen die Zuordnung halten. Gelesen, aber nicht eingetragen: eintragen. Das Mittel (zum Beispiel `strace`) wählt die Umsetzung nach einem Versuch an einer kleinen Probe. Verlangsamt es zu stark, werden die Proben einzeln aufgezeichnet. Der Lauf nimmt zugleich NL-03 und NL-04 ab. Wird einzeln aufgezeichnet oder färbt die Aufzeichnung selbst Proben rot, übernimmt das ein eigener Lauf mit `--alles` ohne Aufzeichnung. Das Werkzeug bleibt und wird je Hauptversion wieder gefahren (RI-01).
- **Vorher zu klären:** ob das Mittel auch Browser, Java und den PHP-Server sieht. Was es nicht sieht, steht mit Namen im Prüfdokument.
- **Fächerung:** Die Auswertung der Abweichungen prüfen drei Agenten unabhängig (zweimal Opus, einmal Fable).
- **Abnahme:** Jede Probe außerhalb der Riegel hat eine Aufzeichnung oder steht mit Grund im Prüfdokument; keine gelesene Datei ohne passenden Eintrag.

### NL-06 Der Nachlauf im Prüfstand

- **Aufgabe:** `pruefen.sh --nachlauf`, Grundlauf nach B1 ohne Auswahl von Hand. Entscheidung nach 5.2, Auswahl nach 5.3, Bericht nach 5.4, `anlage` nach 5.4. Das örtliche Gedächtnis aus RI-05 liegt im Git-Verzeichnis (`git rev-parse --git-path`), nie im Arbeitsbaum, sonst änderte es den Baum-Hash. `--trocken` zeigt Entscheidung und Gründe ohne Lauf. Grundlauf und Nachlauf bauen die Anlage neu auf und sagen vorher, dass der örtliche Bestand verloren geht.
- **Abnahme:** B4 und die Auswahl liefern für die Fälle aus Abschnitt 6 das dort genannte Ergebnis. B1 bis B3 und B5 bis B7 werden mit gestellten Berichten geprüft, weil den alten Berichten Felder fehlen.

### NL-07 Das Tor

- **Aufgabe:** Neue Lage und Anpassungen nach 5.5. Selbstprobe je Bedingung B1 bis B7, dazu: fehlende Probe, geerbtes Rot, Erbe aus einem Nachlauf, älterer Grundlauf trotz jüngerem, Nachlauf nur in Chromium, und **rot im ersten Nachlauf, grün im zweiten ohne Änderung**.
- **Abnahme:** Jede Lage wird einzeln rot. Ein gültiger Nachlauf ist grün.

### NL-08 Regeln, Dokumente, Abschluss

- **Aufgabe:** `Pruefablauf.md` 2.2, 3, 5.1, 5.3, 5.3a, 5.4 und 6; `CLAUDE.md` 6 und 8; `tools/pruefstand/LIESMICH.md`; Rahmenplan mit neuer R-Nummer. Der Satz „Ein grüner Lauf genügt; eine doppelte Abnahme verlangt kein Konzept" kommt in `Pruefablauf.md` 3, E-MA-34 wird dort als abgelöst genannt. Prüfdokument.
- **Abnahme:** (1) Ein Grundlauf mit `--alles` über den fertigen Zweig. (2) Danach **ein echter Nachlauf** auf einem Wegwerfzweig: eine Datei der Klasse `proben` ändern, Nachlauf fahren, mit `bericht.py lesen` gegenlesen, Dauer messen. (3) Das Ergebnis ins Prüfdokument schreiben; dafür fährt der Zweig selbst einen Nachlauf, und dessen Bericht trägt den Pull Request. Zeigt (2) einen Fehler im Prüfstand, ist nach der Korrektur ein neuer Grundlauf mit `--alles` nötig.

## 9. Entscheidungen

| Nr. | Entscheidung | Von |
|---|---|---|
| E-NL-01 | Ein voller Lauf je Hauptversion bleibt, in allen drei Browsern; Rot hält auf | BetreiberIn, 2027-01-01, mit dem Auftrag auf die Empfehlung |
| E-NL-02 | Nach Korrekturen nur an Doku oder Prüfmitteln laufen rote und betroffene Proben, Backup-Kreislauf und Riegel; der Rest erbt. Die Komplettprobe kam nach der Gegenprüfung dazu | wie vor |
| E-NL-03 | Nach Änderungen an Servercode läuft alles neu | wie vor |
| E-NL-04 | „Zweimal hintereinander grün" entfällt | wie vor |
| E-NL-05 | Backup-Proben auch auf MySQL 8.4 | wie vor |
| E-NL-06 | Wechselnde Ergebnisse werden nicht zum Hinweis herabgestuft; die Ursache muss belegt sein | wie vor |
| E-NL-07 | Eine Datei ohne Eintrag zählt wie Servercode | mit der Freigabe, 2027-01-01 |
| E-NL-08 | `android/` und `watch/` zählen wie Servercode | mit der Freigabe, 2027-01-01 |
| E-NL-09 | Alles bezieht sich auf einen Grundlauf, Nachläufe erben nicht voneinander | mit der Freigabe, 2027-01-01 |
| E-NL-10 | Ein Grundlauf gilt höchstens sieben Tage und nur in derselben Umgebung | mit der Freigabe, 2027-01-01 |
| E-NL-11 | Jeder Grundlauf und jeder Nachlauf wird mit seinem Bericht committet, auch ein roter | mit der Freigabe, 2027-01-01 |
| E-NL-12 | Beide Läufe bauen die örtliche Testanlage neu auf; ihr bisheriger Bestand geht dabei verloren. Betroffen ist nur die Arbeitsumgebung, nie Staging oder Produktiv | mit der Freigabe, 2027-01-01 |

## 10. Fragen an die BetreiberIn (beantwortet am 2027-01-01)

Q-NL-01: **vor Schritt 14**, auf der Karte gewählt. Q-NL-02: **ja**, als Empfehlung mit der Freigabe vorgelegt, ohne Einwand; bis zum Beginn von NL-02 änderbar.

| Nr. | Frage | Empfehlung |
|---|---|---|
| Q-NL-01 | Wann wird das gebaut? Vor Schritt 14 oder danach? | **Vor 14.** Schritt 14 braucht mehrere volle Läufe, und das neue Repo übernimmt dann gleich die fertige Regel. Kosten: der Schritt verschiebt sich um dieses Konzept samt mindestens einem vollen Lauf |
| Q-NL-02 | Soll die neue Zuordnung auch im kleinen Lauf Proben auswählen? Heute löst dort zum Beispiel ein geändertes Vergleichsarchiv den CSV-Kreislauf nicht aus, der es liest | **Ja, für die Klasse `proben`.** Kaputte Prüfmittel fallen dann sofort auf statt erst im nächsten vollen Lauf. Bei Dateien der Klasse `voll` sagt der kleine Lauf nur, dass erst ein Lauf mit `--alles` sie ganz misst. Kosten: Korrekturen an Prüfmitteln und Handbuch dauern im kleinen Lauf länger |

## 11. Prüfprotokoll

| Was | Mittel | Ergebnis |
|---|---|---|
| Zuordnung | drei unabhängige statische Prüfungen, 55 Proben | 855 Dateien: 570 folgenlos, 246 mit Proben, 37 `voll`, 2 ohne Eintrag. 46 Dateien stuften die Prüfungen gegensätzlich ein, entschieden nach Abschnitt 4. Davon zu trennen: Bei 76 Dateien nennen nicht alle drei dieselben Proben (`nicht_einig`) |
| Regel | auf sieben frühere Wiederholungen und die Folgeberichte seit 07.11.2026 gerechnet | Abschnitt 6 |
| Gegenprüfung des Entwurfs | drei unabhängige Lesungen gegen Code und Historie (zweimal Opus, einmal Fable) | keine falsch als folgenlos geführte Datei gefunden. Drei blockierende Fehler in der Regel, alle behoben: wiederholbares Rot im Nachlauf (B1, B5), unerfüllbares B5 bei Riegeln, „voll" misst nicht alles (F-NL-14, `--alles`). Dazu Lagen 5, 6 und 8 in 5.5, Umbenennungen, `--pruefdb`, Reihenfolge der Pakete, Nr. 328 in RI-02 richtiggestellt |
| Zweite Gegenprüfung, nach der Überarbeitung | ein Opus und Fable, mit Kenntnis ihrer ersten Befunde | alle früheren Befunde behoben, nichts Blockierendes. Widersprüche im Wortlaut bereinigt: hinzugekommene Proben (5.3), welche Berichte zählen (5.2), `--amend` (5.1), `anlage` (5.4), Abnahme von NL-04, NL-05 und NL-08. Diese letzten Änderungen hat niemand mehr gegengelesen |
| Schnellprüfungen über die neuen Dateien | `dokumente`, `linkprobe`, `textprobe`, `bestand` | die ersten drei ohne Befund; `bestand` nur zum Teil gemessen, weil `cmark-gfm` im Container fehlt. Kein Prüfstand gefahren |
| Nicht geprüft | Lesezugriffe im Lauf (NL-05), Laufzeit eines echten Nachlaufs, Uhr-Skripte im Einzelnen | offen, in den Paketen |

## 12. Umsetzung, Paket für Paket

### NL-01 (2027-01-02)

`bericht.py stand` hält den Baum vor der ersten Probe fest und vergleicht ihn am Ende; der Bericht trägt `stand=0` oder `stand=1`. Ein fehlendes `stand` ist im Tor rot, damit ein Bericht ohne die Messung nicht durchgeht. Die Liste `folgenlos` steht in `pruefablauf.json` unter `zuordnung`.

| Geprüft | Ergebnis |
|---|---|
| Selbstproben | `bericht.py` 54 / 0, `auswahl.py` 108 / 0 |
| Gegenprobe: `server/index.php` während eines kurzen Laufs (25 Riegel, 44 s) geändert | Lauf rot, Datei genannt, `stand=1` |
| Dieselbe Probe mit einem Konzept | Lauf grün, Hinweis mit Dateiname, `stand=0` |

Grenze: Eine Datei, die während des Laufs geändert und vor dem Ende zurückgestellt wird, fällt nicht auf.

### NL-02 (2027-01-02)

Die Anlage steht in `pruefablauf.json` unter `zuordnung`, je Datei eine Zeile. `zuordnung()` in `auswahl.py` liefert die Klasse und die Proben; Auswahl (jede Stufe, Q-NL-02) und Erben in `neben` benutzen sie. Alle Unterschiede laufen über `geaendert()` ohne Umbenennungen. `--alles` gibt es am Prüfstand und im Tor.

**Gegen den heutigen `main` gehalten:** PR #203 hat acht Dateien geändert, alle mit Eintrag, keine neue. Die beiden Dateien ohne Eintrag sind jetzt `folgenlos`: `tools/kette/zustand.py` ruft nur der Auslieferungslauf, sonst liest sie nur der Riegel `syntax-py`; `jsQR-LICENSE` nennt außer `docs/Lizenzen.md` und einem Kommentar in `jsQR.js` niemand (Suche über das ganze Repo). NL-05 misst beides nach.

| Geprüft | Ergebnis |
|---|---|
| Selbstproben | `auswahl.py` 129 / 0 (jede Klasse, neue, gelöschte und umbenannte Datei gegen ein echtes Git), `bericht.py` 55 / 0 |
| `--abdeckung` | 857 Dateien: 574 folgenlos, 246 mit Proben, 37 `voll`, 0 ohne Eintrag |
| `--alles --trocken` | alle 55 Proben und 25 Riegel |
| Tabelle in `Pruefablauf.md` 4 | neu erzeugt, dazu die Liste `voll` |

### NL-03 (2027-01-02)

`tools/sandbox/backup84.sh` legt das Schema aus `schema.sql` auf MySQL 8.4.0 an, holt den Bestand der Anlage nur als Daten, stellt `config.php` um, fragt die Anwendung nach ihrer Datenbank und fährt die Probe. Zwei neue Proben: `komplettprobe-mysql84` und `kreislauf-edbak-mysql84`, in `haupt` und mit `--alles`. In der Zuordnung hängen sie an denselben Dateien wie ihre Gegenstücke. Auch die Komplettprobe gegen MariaDB spielt jetzt zurück.

**Problem F-NL-17:** War die Prüfdatenbank nicht erreichbar, meldete die Komplettprobe „offen gelassen" und blieb grün. Wer `--pruefdb` verlangt, bekommt jetzt Rot.

| Geprüft | Ergebnis |
|---|---|
| Komplettprobe mit Rückspielung | MariaDB 10.11 und MySQL 8.4.0 je 85 Erwartungen, 0 nicht erfüllt; 4,5 s und 12 s |
| Kreislauf `edbak` auf MySQL 8.4.0, Chromium | 345 356 Einzelvergleiche, 0 unerklärte Abweichungen; 36 s |
| Gegenprobe mit dem Fehler aus Nr. 597 | MySQL rot (`Unknown column ''`, 42 gegen 1 Tabelle), MariaDB grün |
| Abbruch mit `TERM` | `config.php` sofort zurückgelegt |
| Abbruch mit `kill -9` | Anlage steht auf MySQL; `hochfahren.sh` legt `config.php` zurück |

Drei Teile misst die Komplettprobe an diesem Bestand nicht, wie bisher: die Teilung in Häppchen, den Wiederanlauf mitten im Dump (beides braucht einen großen Bestand) und den Versand.

### NL-04 (2027-01-02)

`reihenfolge.zuletzt` in `pruefablauf.json` nennt, was ans Ende kommt: Kreisläufe, die beiden MySQL-Proben, Messstand, dann `bilderlauf`, `bedienprobe`, `barrierefreiheit`, `bilderlauf-dunkel`. Alles andere läuft davor. `nach` geht vor: `kreislauf-edbak` läuft deshalb mit `--alles` schon vor `spaltenregister-wegprobe`. Der Prüfstand ruft den Messstand mit `--danach-loeschen`; das Konto geht auch nach einem Fehler.

| Geprüft | Ergebnis |
|---|---|
| Selbstprobe `auswahl.py` | 133 / 0 |
| Messstand mit 318 Einsätzen und `--danach-loeschen` | Konto fort, Spurstücke wie vorher (269) |
| Bildproben auf der benutzten Anlage | offen, mit dem Lauf aus NL-05 |
