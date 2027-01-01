## Auslieferungskette {#kette}

| Auslöser | Ziel | Davor |
|---|---|---|
| Push auf `main` | Staging, danach Stufe 2 | Stufe 1 |
| Handlauf auf `hotfix/*` | Staging, danach Stufe 2 | Stufe 1 |
| Tag `web-vX.Y.Z` | Produktiv | Stufe 1 und grüner Staging-Lauf, Freigabe, Backup-Tor |
| Tag `android-vX.Y.Z`, `uhr-vX.Y.Z` | §app-auslieferung | App-Tor, Freigabe |

| Datei unter `.github/workflows/` | Aufgabe |
|---|---|
| `pruefung.yml` | Stufe 1: jeder Pull Request, jeder Push auf `main` |
| `auslieferung.yml` | **wann** ausgeliefert wird: Auslöser, Jobs, Freigabe |
| `ausliefern-lauf.yml` | **was** dabei geschieht: die Schrittfolge, einmal für beide Umgebungen |
| `integritaet.yml` | die Wache |

**Der Tag ist die Fassung** und muss zu `WEB_VERSION` passen. Zurück geht es mit einem Lauf auf dem vorigen Tag.

**Ohne GitHub** geht es genauso: Dateien hochladen, `update.php` aufrufen. Die Anwendung weiß nicht, wie sie auf den Server
kam. Einrichten der eigenen Kette: `Installation.md` 7.

### Ablauf einer Auslieferung {#ablauf}

1. Adresse, Zielpfad und Zustandsdatei bestimmen; fehlt ein Wert, ist der Lauf rot, bevor er den Server berührt.
2. Zugangsdaten vorhanden? Nur Produktiv: Tag gegen Fassung, grüne Läufe, `PRODUKTION_URL` gegen `WACHE_BASIS`.
3. **Zielprobe** (`zielprobe.py`): eine Datei per FTPS hinauf, über HTTPS zurück, löschen. So fällt auf, wenn FTP-Konto und
   Adresse zwei Orte meinen.
4. **Backup-Tor** (`tor.py`): stößt ein Komplett-Backup an und wartet, bis ein Stand da ist, der **jünger als der Lauf** ist.
5. Handbücher nach `server/doku/` kopieren, Zustandsdatei bereitstellen.
6. **Wartung an**, gleich danach der FTPS-Abgleich.
7. Produktiv: Meldet die Anlage wirklich die neue Fassung? Wenn nicht, bleibt die Wartung an.
8. Steht ein Update der Datenbank aus, bleibt die Wartung an, und der Lauf sagt es; sonst geht sie aus.

Die Regel dahinter: **Was scheitern kann, ohne den Server zu verändern, steht vor der Wartung.** Scheitert etwas, nennt der
letzte Schritt Wartung und Fassung der Anlage, oder `unbekannt`.

- **Nicht über `A && B || C` in einem Ausdruck** zwischen den Umgebungen wählen: Ist `B` leer, gilt still `C`, und ein
  Produktivlauf misst Staging. Es steht ein `case`, der abbricht.
- **Je Umgebung läuft einer, abgebrochen wird keiner.** Ein halber Abgleich ließe die Wartung an. Es wartet höchstens ein
  Lauf; ein dritter verdrängt ihn.
- **Ein Wert der Umgebung darf auf keiner Ebene darüber denselben Namen tragen.** GitHub nähme sonst still den oberen, und
  die Prüfung „ist er da?" ginge immer auf. Stufe 1 misst es.

### Was nur auf dem Server liegt {#ausnahmen}

Ausgenommen vom Abgleich sind **sieben Pfade**: `config.php`, `install.lock`, `install.php`, `sicherungen/`, `apk/`,
`.sitzungen/`, `.zustand/`. Die Liste steht einmal, im FTPS-Schritt; alle außer `install.php` stehen auch in `.gitignore`.
`tools/kettenaufrufe/` hält sie fest. Ordner stehen zweimal darin (`apk/**` und `apk/`), weil die Aktion Dateien und
Verzeichnisse getrennt prüft. `install.php` kommt für eine leere Anlage einmal von Hand hinauf.

### Die Zustandsdatei {#zustandsdatei}

Die FTPS-Aktion vergleicht das Repositorium mit **ihrer eigenen Datei** (`FTP_STATE_PFAD`), nie mit dem Server. Daraus folgt:

- **Fehlt sie, liefert die Kette gar nicht aus.** Der Server schließt die Datenverbindung, die Aktion deutet das als erste
  Auslieferung und bricht später an einer anderen Stelle mit `ECONNRESET` ab. `zustand.py` legt deshalb vor jedem
  Abgleich eine leere an, wenn keine da ist, und fasst eine vorhandene nie an.
- **Eine von Hand gelöschte Datei kommt nicht zurück.** Leg sie per FTPS im ausgelieferten Stand wieder hin. Die
  Zustandsdatei zu löschen hilft auch, überträgt aber alles neu, bei eingeschalteter Wartung.

### Die Tore {#tore}

**Stufe 1** liest den Prüfbericht des Commits gegen und fährt die billigen Riegel selbst; was genau, steht in
`Pruefablauf.md`. Ein Job hält daneben `schema.sql` und die Updates gegen MySQL und MariaDB. Der Zweigschutz kennt den
**Namen des Jobs** (`Stufe 1`), und `baumsuche.py` sucht denselben; ein umbenannter Job hängt beide ab.

**Stufe 2** misst auf Staging, was nur eine echte Anlage zeigt: ob sie antwortet, die gesperrten Pfade, ein Backup hin und
zurück, den Rückweg des Zweitfaktors. Sie braucht ein Prüfkonto.

**Das Tor der grünen Läufe** (`freigabe.py`) lässt einen Tag nur durch, wenn

- Stufe 1 auf **demselben Baum** grün war, gleich in welchem Lauf; ein übersprungener Job zählt nicht, und
- dieser Commit auf Staging grün war: per Push auf `main`, oder per Handlauf auf `hotfix/*`, wenn er vom Zeiger `produktion`
  abstammt. Lässt sich die Abstammung nicht ermitteln, bleibt es zu.

**Läufer** tragen ein festes Abbild, nicht `ubuntu-latest`; ein Wechsel soll ein Commit sein und kein Datum. Das Python und Node
des Abbilds sind neuer als auf den Anlagen, ebenso PHP: `php -l` fängt Syntax nicht, die erst die neuere Fassung kennt. Wie
man das Abbild wechselt, steht in `Pruefablauf.md`.

### Staging und Produktiv {#staging}

Die beiden gehören auf **zwei Anlagen, die einander nicht lesen können**, am besten bei zwei Hostern. Im selben Webspace
könnte Staging die `config.php` von Produktiv lesen, an Freigabe und Backup-Tor vorbei. Der Preis: Zeitgrenzen, Speicher und
Verbindungszahl, die Stufe 2 misst, gelten für Staging und für sonst nichts. Der Gewinn: Ein Zuschnitt auf einen Hoster
fällt auf.

**Der Probelauf** (Handlauf mit `probelauf`) fährt gegen Produktiv Zugangsdaten, Adressvergleich, Zielprobe und den Abgleich als
Trockenlauf; ausgeliefert wird nichts. Hinterlassen wird höchstens die Zustandsdatei. Zwei Zusätze grenzen Fehler der
Verbindung ein: `probelauf_mengenprobe` viele Dateien über eine Verbindung, `probelauf_gespraech` den echten Abgleich samt
FTP-Dialog in den Ordner `.zielprobe-gespraech/`. Den räumst du danach von Hand weg.

### Zeiger und Integritätswache {#wache}

Der Zweig `produktion` zeigt auf den ausgelieferten Commit. Ihn bewegt **nur** der Job `zeiger`, erzwungen, damit er auch einem
Zurücksetzen folgt. Niemand entwickelt dort, und es gibt keinen Pull Request dorthin.

Die Wache (`integritaet.yml`, `tools/integritaetswache/`) hält täglich und nach jeder Auslieferung die Dateien unter `assets/`,
die Anmeldeseite und die gesperrten Pfade von Produktiv gegen diesen Zeiger. Gegen `main` verglichen wäre sie fast immer
rot. Fehlt der Zweig, ist sie rot und sagt, wie man ihn anlegt. Was bei Rot zu tun ist: `Betreiberhandbuch.md`.

**Sie hängt am Anzeigenamen „Auslieferung".** Wer den Lauf umbenennt, hängt sie ab, und zwar still.

### Regeln für die Arbeitsläufe {#kettenregeln}

`tools/kettenaufrufe/` hält sie in Stufe 1, samt jedem Schalter, mit dem ein Lauf ein Werkzeug ruft:

- Jede fremde Aktion hängt an einer 40-stelligen Commit-SHA, die Fassung als Kommentar daneben; jedes Abbild am Digest.
- Kein Eingang im Text eines Skripts. `inputs.*`, `github.event.*` und `github.head_ref` kommen über `env:`.
- Kein Geheimnis auf der Befehlszeile; jeder Prozess des Läufers liest sie.
- Der FTPS-Schritt trägt `security: strict`. Scheitert die Zertifikatsprüfung, wird der Name in `FTP_SERVER` berichtigt.
- Jeder Job hat `timeout-minutes`.
- Python- und Node-Pakete kommen mit Prüfsummen (`tools/kette/stufe2-*`).
- Das Protokoll eines öffentlichen Repositoriums liest jeder. `tor.py` druckt deshalb nur den Zeitstempel eines Backups, nicht
  seinen Namen.

### GitHub einrichten {#github}

1. **Environments → `produktion` → Deployment branches and tags:** ein Eintrag vom Typ *Branch* (`main`), drei vom Typ **Tag**
   (`web-v*`, `android-v*`, `uhr-v*`). Steht darüber „0 tags allowed", sind es Zweigregeln, und kein Tag liefert aus.
2. **Required reviewers:** die BetreiberIn. „Prevent self-review" bleibt aus, solange es nur eine gibt.
3. **Rulesets** für die drei Tag-Muster, Ziel *Tag*, als `refs/tags/web-v*`; Anlegen, Ändern, Löschen und Force-Push gesperrt,
   Bypass nur die BetreiberIn. „does not target any resources" heißt: wirkungslos.
4. **Ruleset für `main`:** Pull Request, Pflichtprüfungen `Stufe 1` und die beiden `Schema gegen …`, „Require branches to be up to
   date". Nur so ist der Baum des Pull Requests der von `main`.
5. **Actions → General:** „Require actions to be pinned to a full-length commit SHA".

### Hotfix {#hotfix}

Wenn Produktiv repariert werden muss und `main` schon weiter ist:

1. **Schema vergleichen.** Hat `main` seit dem ausgelieferten Tag ein Update der Datenbank, setz Staging zurück: Die
   Zusammenfassung der Auslieferung nennt den Komplett-Stand, den der Job `Rückfallstand (Staging)` angelegt hat;
   einspielen unter Betrieb → Wiederherstellen. Aufbewahrt werden in der Vorgabe nur zwei.
2. **Vom Zeiger abzweigen:** `git fetch origin produktion && git switch -c hotfix/<name> origin/produktion`. Beheben,
   Korrekturnummer hochstufen, Prüfstand fahren, Bericht in den Commit.
3. **Handlauf** „Auslieferung" auf dem Zweig, alle Kästchen leer; dazu einen von `pruefung.yml`. Staging und Stufe 2 müssen
   grün sein.
4. **Tag setzen und freigeben.**
5. **Pull Request nach `main`;** dort bleibt die höhere Fassung.
6. **Staging zurück auf `main`** mit einem Handlauf, danach Betrieb → Updates.

| Meldung | Ursache |
|---|---|
| „stammt NICHT vom Zeiger `produktion` ab" | von `main` abgezweigt, oder der Zeiger ist weitergerückt: neu abzweigen |
| „Abstammung: nein (… nicht ermittelt)" | der Zweig `produktion` fehlt |
| „Kein Prüfbericht in der Nachricht" | Prüfstand fahren, Commit mit Bericht darüber |

Scheitert der Rückfallstand, wird trotzdem ausgeliefert. Sonst sperrte eine kranke Testanlage die Reparatur der echten.

### Die Apps {#app-auslieferung}

| Tag | Was geschieht |
|---|---|
| `android-vX.Y.Z` | App-Tor, Bau **ohne** Geheimnisse, Pflichtfreigabe, Signatur auf frischem Läufer ohne Gradle, Ablage nach `server/apk/` |
| `uhr-vX.Y.Z` | App-Tor, Store-Paket `.iq` als Artefakt des Laufs; in den Store lädt es die BetreiberIn |

- **App-Tor:** grüne Stufe 1 auf demselben Baum, und der Commit liegt auf `main`. Der Tag muss zur Fassung passen.
- **Bau und Signatur sind zwei Jobs,** weil fremder Build-Code die Umgebung seines Schritts liest und ein
  Hintergrundprozess auch die des nächsten.
- **Geprüft wird nach dem Signieren** (`tools/kette/appbau.sh`): genau ein Zertifikat, das erwartete, beide Apps gleich
  signiert (der Data Layer verlangt es), Paketname und Fassung.
- **Ablage** (`apkablage.py`): hochladen als `.teil`, zurückholen, vergleichen, umbenennen und erst dann die ältere
  Fassung löschen. Je Gerät bleibt nur die neueste.
- Ein Probelauf (`app_probelauf`) baut und signiert, legt aber nichts ab.
- Der App-Signaturschlüssel lässt sich nicht zurücksetzen. Er liegt nur in der Umgebung `produktion`.
