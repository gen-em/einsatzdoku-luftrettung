---
kuerzel: MB
titel: Markenset (Logos und Farben) aus dem öffentlichen Repo auslagern
stand: freigegeben
datum: 2026-12-30
gelesen_gegen:
  einsatzdoku-luftrettung: dd69bf4
  gen-em-branding: 238e561
gehoert_zu: Rahmenplan Schritt 14 (P8, Schnitt), R68
voraussetzung: Schritt 13 (P7) abgeschlossen
code_enthalten: nein
pakete: [MB-01, MB-02, MB-03, MB-04, MB-05, MB-06, MB-07, MB-08, MB-09]
offene_fragen: [Q-MB-03, Q-MB-07, Q-MB-08]
---

# Konzept MB: Markenset auslagern

## Statusblock

| | |
|---|---|
| Stand | **Freigegeben** am 2026-12-30 (BetreiberIn), mit den Empfehlungen aus Abschnitt 4. Umsetzung nach Schritt 13 |
| In Arbeit | nichts |
| Erledigt | Q-MB-06: `docs/Lizenzen.md` 1, 1a und 8 berichtigt |
| Hakt | nichts. Offen: Mockup (Q-MB-03, in MB-01), juristische Prüfung (Q-MB-07, vor MB-05), Webroot (Q-MB-08, im Konzept zu Schritt 14) |
| Prüfdokument | entsteht mit MB-09 |

Dieses Konzept legt keine Versionsnummern fest. Je Paket steht nur die Stufe.

## 1. Aufgabe

**Auftrag (BetreiberIn, 2026-12-30):** Logos und Farbgebung kommen aus dem öffentlichen Repo heraus und liegen nur noch im privaten Repo `gen-em/gen-em-branding`. Auslieferungen holen sie dort ab. Für v1.0 entsteht ein neues Repo mit neutralem Inhalt.

**Ergebnis, das erreicht sein muss:**

1. `gen-em/nadoku` enthält vom ersten Commit an kein GenEM-Zeichen und keinen Markenwert der Sperrliste (MB-01). Weiß und Schwarz zählen nicht als Markenwert.
2. Wer das Repo klont, bekommt ohne weiteren Zugriff eine vollständige, benutzbare Anwendung in neutralem Aussehen.
3. Staging, Produktiv, Android-App und Garmin-App tragen das GenEM-Markenset.
4. Der Baum des öffentlichen Repos legt weiterhin eindeutig fest, was ausgeliefert wird.

**Was das nicht leistet:** Es hält nichts geheim. Browser, APK und Garmin-Paket zeigen Logos und Farben weiterhin. Der Gewinn ist die saubere Lizenztrennung und dass fremde Installationen nicht wie GenEM aussehen.

**Nicht Teil der Aufgabe:** neue Gestaltung der GenEM-Oberfläche, Umbau der Farbrollen, Änderungen am Datenmodell.

## 2. Bestand (gemessen)

| Bereich | Stelle | Befund |
|---|---|---|
| Web, Farben | `server/assets/style.css` 146–280 und 687–763 | Block aus dem Branding-Repo, wörtlich übernommen, klar abgegrenzt |
| Web, Farbrollen | `server/assets/style.css` ab 282 | 165 Verweise auf 57 verschiedene `--genem-*`-Namen (ohne Kommentare und ohne die übernommenen Blöcke) |
| Web, Reste | `server/assets/style.css` 644–646 | drei `rgba()`-Werte, aus Dunkelblau und Asphalt abgeleitet, außerhalb des Blocks |
| Web, Zeichen | `server/assets/images/`, `server/favicon.ico` | 16 Dateien und das ICO |
| Android | `android/gemeinsam/res/` | `farben.xml`, `rollen.xml` hell und dunkel, vier `marke_*.png`; beide Module binden den Ordner ein. Das App-Symbol hängt an `marke_luft_weiss` und `marke_dunkelblau` |
| Android, Rest | `android/uhr/src/main/res/drawable/symbol_schloss.xml` 20, 25 | Sand als fester Farbwert |
| Werkzeuge | `tools/screenshots/aufnehmen.mjs` 2053–2064, Testfall in `tools/quelltext/bestand.py` 1969 | feste Markenwerte, keine Auslieferung |
| Garmin | `watch/source/Ui.mc` 164–166, `watch/resources*/drawables/` | drei Farbkonstanten, 17 PNG |
| Doku | `docs/Design.md`, `docs/bilder/`, `docs/store/garmin/`, `geraete.png` | Farbtabellen, Screenshots, Store-Bilder |
| Branding-Repo | `1 Logos/Produktmarken/NAdoku/`, `9 Technik/Tokens/` | Web-SVG, Favicons und Farb-Token vorhanden; Android- und Garmin-Fassungen fehlen |

**Befunde, die den Entwurf bestimmen:**

| Nr. | Befund |
|---|---|
| F-MB-01 | Die Integritätswache vergleicht jede Datei unter `server/assets/` byteweise mit dem Zeiger `produktion`. Mit neutralen Dateien im Repo wäre sie nach jeder Auslieferung rot. `server/favicon.ico` prüft sie schon heute nicht. |
| F-MB-02 | Der Android-Bau läuft bewusst ohne Geheimnisse (E-R17-32). Er kann das private Repo nicht selbst lesen. |
| F-MB-03 | Pull Requests aus Forks bekommen keine Geheimnisse. Stufe 1 muss deshalb vollständig mit dem neutralen Set laufen. |
| F-MB-04 | `kontrast.py`, `design.py`, `vollstaendigkeit.py`, `farbabgleich.py` und `kontraste.py` erwarten die Farben an den heutigen Stellen. `UhrBildTest.kt` enthält zwei feste Farbwerte. |
| F-MB-05 | `docs/Lizenzen.md` 8 stellt die Produktmarke unter die Projektlizenz (AGPL). |
| F-MB-06 | R68 sieht vor, das Altrepo öffentlich zu archivieren. Die Logos blieben dort sichtbar. |
| F-MB-08 | Hotfixes gehen per Handlauf von einem Zweig `hotfix/*` auf Staging, App-Probeläufe vom Arbeitszweig. Eine Umgebung nur für `main` und Tags würde beide aussperren. |
| F-MB-09 | Fußzeile (`server/ui.php` 1452) und `textprobe-ausnahmen.json` verweisen fest auf das Altrepo. Wird es privat, führt der Lizenzverweis ins Leere. |
| F-MB-10 | Der FTPS-Abgleich löscht nur, was seine Zustandsdatei kennt. Mit einer neuen, leeren Zustandsdatei blieben alte Logos und alte PHP-Dateien im Webroot liegen. |
| F-MB-07 | Die Token-Namen nennen GenEM und die Gründer (`--genem-philipp-orange`). Ein neutrales Repo braucht neutrale Namen. |

## 3. Entscheidungen

| Nr. | Entscheidung | Status |
|---|---|---|
| E-MB-01 | Logos **und** Farben werden ausgelagert | entschieden, BetreiberIn, 2026-12-30 |
| E-MB-02 | Für v1.0 ein neues Repo mit neutralem Inhalt | entschieden, BetreiberIn, 2026-12-30 |
| E-MB-03 | Das heutige Repo wird nicht umgebaut und liefert bis zum Umzug aus wie bisher | entschieden, BetreiberIn, 2026-12-30 |
| E-MB-04 | **Ein Markenset je Plattform an einer Stelle:** Web `server/assets/marke/` (einzige Ausnahme `server/favicon.ico`, das im Webroot liegen muss), Android ein eigener Ressourcenordner, Garmin ein eigener Quell- und Bildordner. Außerhalb davon steht kein Markenwert | freigegeben, BetreiberIn, 2026-12-30 |
| E-MB-05 | **Das neutrale Set liegt im öffentlichen Repo** und ist vollständig: gleiche Dateinamen, gleiche Bildmaße, gleiche Token-Namen wie das GenEM-Set | freigegeben, BetreiberIn, 2026-12-30 |
| E-MB-06 | **Token heißen `--marke-*`** und nach ihrer Aufgabe, nicht nach Personen. Die GenEM-Fassung mit diesen Namen erzeugt das Branding-Repo | freigegeben, BetreiberIn, 2026-12-30 |
| E-MB-07 | **Eine Sperrdatei im öffentlichen Repo** nennt den Commit des Branding-Repos und die SHA-256 jeder Datei des GenEM-Sets. Ein neuer Markenstand kommt nur durch einen Pull Request, der sie ändert | freigegeben, BetreiberIn, 2026-12-30 |
| E-MB-08 | **Staging bekommt das GenEM-Set ebenso wie Produktiv**, sonst prüft Staging ein anderes Aussehen | freigegeben, BetreiberIn, 2026-12-30 |
| E-MB-09 | **Ein eigener Job holt das Set**, prüft es gegen die Sperrdatei und reicht es als kurzlebiges Artefakt weiter. Nur dieser Job kennt den Schlüssel | freigegeben, BetreiberIn, 2026-12-30 |
| E-MB-10 | **Scheitert das Abholen oder eine Prüfsumme, ist der Lauf rot**, vor Backup und Wartungsmodus. Es gibt keinen stillen Rückfall auf das neutrale Set. Ein App-Probelauf vom Arbeitszweig nimmt das neutrale Set und sagt es im Protokoll | freigegeben, BetreiberIn, 2026-12-30 |
| E-MB-11 | **Das GenEM-Set wird nie in den Arbeitsbaum gelegt.** Lokale Läufe setzen es in eine Kopie ein, damit es nicht versehentlich eingecheckt wird | freigegeben, BetreiberIn, 2026-12-30 |

## 4. Fragen und Antworten

**Beantwortet am 2026-12-30 durch die Freigabe (BetreiberIn):** Q-MB-01, -02 (Altrepo wird privat), -04, -05, -06 und -09 nach Empfehlung. **Offen:** Q-MB-03 (Mockup), Q-MB-07 (juristisch), Q-MB-08 (mit Schritt 14).

| Nr. | Frage | Empfehlung | Blockiert |
|---|---|---|---|
| Q-MB-01 | Stimmt die Lesart: Umsetzung im Zuge von Schritt 14, das heutige Repo bleibt unverändert? | ja | alles |
| Q-MB-02 | Was wird aus dem Altrepo: öffentlich archiviert (R68) oder privat? | **Privat**, weil Logos und Farben sonst im alten öffentlichen Repo stehen bleiben. Preis: Verweise dorthin laufen für Außenstehende ins Leere (F-MB-09, vorher umstellen), R68 wird geändert. Bestehende Kopien erreicht das nicht | MB-09 |
| Q-MB-03 | Wie sieht das neutrale Set aus (Zeichen für Luft und Boden, Farben hell und dunkel)? | schlichte Zeichen in einer Farbe, graublaue Palette; Mockup mit zwei Varianten in MB-01 | MB-02 |
| Q-MB-04 | Zeigen Handbuch, README und Store-Bilder das GenEM- oder das neutrale Aussehen? | README und Handbuch neutral, Store-Bilder ins Branding-Repo. Preis: Das Handbuch auf Produktiv zeigt andere Farben als die Anwendung | MB-08 |
| Q-MB-05 | Bleiben die Namen „NAdoku" und „GenEM" im Code? | ja: Das Repo heißt so, der Urhebervermerk muss bleiben, und die Android-Kennung `org.genem.nadoku` lässt sich nach der Veröffentlichung im Store nicht mehr ändern | MB-08 |
| Q-MB-06 | Darf der Lizenztext (F-MB-05) schon jetzt im heutigen Repo berichtigt werden? | ja, als kleine Dokumentänderung; sonst erscheint bis v1.0 jede weitere Fassung unter der AGPL | nichts |
| Q-MB-07 | Wer prüft die Lizenzangaben im Branding-Repo und im neuen Repo juristisch? | vor MB-05 klären, weil dort die erste Lizenzangabe entsteht | MB-05, MB-08 |
| Q-MB-08 | Kommt v1.0 in den bisherigen oder in einen leeren Webroot? | im Konzept zu Schritt 14 entscheiden. Bisheriger Webroot: Zustandsdatei übernehmen. Leerer Webroot: `install.php` einmal von Hand hochladen und einrichten | MB-09 |
| Q-MB-09 | Wie lange bleibt das Altrepo als Rückfall lieferfähig, bevor es stillgelegt wird? | vier Wochen nach v1.0, in dieser Zeit mit abgeschalteter Kette | MB-09 |

## 5. Zielbild

**Ablauf einer Auslieferung:**

1. Der Lauf startet auf dem öffentlichen Repo (Push auf `main` oder Tag).
2. Der Job `marke` liest die Sperrdatei und holt aus dem Branding-Repo genau den genannten Commit, nur den Exportordner für NAdoku.
3. Er prüft: jede Prüfsumme stimmt, keine Datei fehlt oder ist zu viel, Dateinamen, Bildmaße und Token-Namen decken sich mit dem neutralen Set, Kontraste halten.
4. Er gibt das Set als Artefakt weiter. Es bleibt 30 Tage erhalten, damit es die Wartezeit auf die Freigabe übersteht.
5. Web-, Android- und Garmin-Jobs prüfen die Summen erneut und ersetzen in ihrer Arbeitskopie das neutrale Set.
6. Danach läuft die Auslieferung wie heute.

**Zugriff:** ein Deploy-Key mit reinem Leserecht auf `gen-em-branding`. Er liegt in einer neuen GitHub-Umgebung `marke`, die nur `main`, `hotfix/*` und die Release-Tags zulässt und keine Freigabe verlangt. Der Key kann das ganze Branding-Repo lesen; GitHub kann ihn nicht auf einen Ordner beschränken.

**Sichtbarkeit des Artefakts:** Artefakte eines öffentlichen Repos kann jede angemeldete Person herunterladen. Deshalb enthält es ausschließlich Dateien, die ohnehin in Web und Apps landen.

**Zurücksetzen:** Ein alter Tag bringt seine alte Sperrdatei mit und damit den damaligen Markenstand. Voraussetzung: Im Branding-Repo wird die Historie nicht umgeschrieben.

**Integritätswache:** Für die Dateien des Markensets und `favicon.ico` vergleicht sie gegen die Sperrdatei des Zeigers `produktion`, für alles andere wie heute gegen die Datei. Sie braucht keinen Zugriff auf das private Repo.

**Was welche Prüfung misst:**

| Ort | neutrales Set | GenEM-Set |
|---|---|---|
| Stufe 1, Fork-PR | alles | nichts, kein Zugriff |
| Prüfstand örtlich | alles | Kontraste und Bilderlauf, wenn das Branding-Repo daneben liegt; der Bericht nennt Set und Commit. Fehlt es, steht „nicht gemessen" da |
| Job `marke` | – | Vollständigkeit, Summen, Kontraste |
| Staging, Stufe 2 | – | Anwendung mit GenEM-Set |

## 6. Arbeitspakete

Jedes Paket wird einzeln umgesetzt, geprüft und hier fortgeschrieben. Modell, wo nicht anders genannt: Opus. Fächerung: keine.

### MB-01 Neutrales Set entwerfen
- **Inhalt:** Mockup mit zwei Varianten: Zeichen Luft und Boden, Favicon, App-Symbol, Farben hell und dunkel, gezeigt an Anmeldung, Tagesübersicht, Handy- und Uhransicht.
- **Hängt an:** Q-MB-01, Q-MB-03
- **Fertig, wenn:** die BetreiberIn eine Variante freigibt und alle Kontrastpaare die Schwelle halten; der Namens- und Maßvertrag steht: Liste aller Dateinamen, Bildmaße und Token-Namen beider Sets, dazu die Sperrliste der Markenwerte.
- **Stufe:** keine

### MB-02 Web: Markenset trennen
- **Inhalt:** Farb-Token und die drei `rgba()`-Reste in eine eigene Datei des Markenordners, Zeichen und Favicons dazu. Alle Seiten laden die Farbdatei vor `style.css`, auch Wartungsseite, `install.php`, Notfallblatt, Codeblatt und die Fehlerseite in `kopfzeilen_lib.php`. Token-Umbenennung nach E-MB-06. `logo_path` für eigene Logos bleibt, alte Pfade gelten weiter als mitgeliefert.
- **Hängt an:** MB-01, Export dieser Plattform aus MB-05
- **Fertig, wenn:** mit eingesetztem GenEM-Set der Stilvergleich gegen den heutigen Stand keine Abweichung zeigt und mit dem neutralen Set keine Seite einen Wert der Sperrliste ausgibt.
- **Stufe Web:** Neben

### MB-03 Android: Markenset trennen
- **Inhalt:** `farben.xml`, Farbwerte aus `rollen.xml` und Bildmarken in einen austauschbaren Ressourcenordner. `symbol_schloss.xml` nimmt den Wert aus den Ressourcen. Der Bau nimmt den neutralen Ordner, wenn kein anderer angegeben ist. `UhrBildTest` liest die Farben aus den Ressourcen.
- **Hängt an:** MB-01, Export dieser Plattform aus MB-05
- **Fertig, wenn:** beide Sets ohne Änderung am Quelltext bauen und die Tests mit beiden bestehen.
- **Stufe Android:** Neben

### MB-04 Garmin: Markenset trennen
- **Inhalt:** drei Farbkonstanten in eine eigene Quelldatei, 17 Bilder in austauschbare Ordner, `monkey.jungle` nachziehen. Die Signalfarben der Menüs bleiben, sie sind keine Markenfarben.
- **Hängt an:** MB-01, Export dieser Plattform aus MB-05
- **Fertig, wenn:** beide Sets für alle Zielgeräte übersetzen und die Bildmaße je Gerät gleich bleiben.
- **Stufe Uhr:** Neben

### MB-05 Branding-Repo: Export für NAdoku
- **Inhalt:** Exportordner mit der GenEM-Fassung für Web, Android und Garmin, erzeugt aus den vorhandenen Token und Zeichen. Die Erzeuger `logos.mjs`, `bildmarken.sh` und `uhr-bilder.sh` ziehen sinngemäß dorthin um; sie bringen Playwright, `rsvg-convert` und ImageMagick als Abhängigkeiten mit. Für die Rollen der Android-App braucht es eine eigene Zuordnungstabelle, die gibt es im Branding-Repo noch nicht. Entsteht in drei Teilen, je Plattform vor MB-02, MB-03 und MB-04. Dazu eine Lizenzangabe im Branding-Repo.
- **Hängt an:** MB-01 (Namens- und Maßvertrag), Q-MB-07
- **Fertig, wenn:** ein zweiter Erzeugerlauf keine Änderung ergibt und Web-Zeichen und Farben mit dem heutigen Stand übereinstimmen.
- **Stufe:** keine

### MB-06 Kette: Sperrdatei und Abholen
- **Inhalt:** Sperrdatei, Job `marke`, Einsetzen in Web-, Android- und Garmin-Lauf, auch im Probelauf. Der Schlüssel steht nie auf der Befehlszeile. Die Riegel in `tools/kettenaufrufe/` gelten auch für den neuen Job.
- **Hängt an:** MB-02 bis MB-05
- **Fertig, wenn:** eine falsche Prüfsumme, eine fehlende Datei, eine überzählige Datei und ein fehlender Schlüssel in der Selbstprobe je rot sind. Dieselben Fälle als echte Kettenläufe gehören zu MB-09.
- **Stufe:** keine (Werkzeug)

### MB-07 Wache und Prüfmittel
- **Inhalt:** Integritätswache nach Abschnitt 5, mit eigener Selbstprobe. Kontrast-, Farb- und Vollständigkeitsprüfungen lesen den Markenordner und lassen sich auf ein Set richten. Der Prüfbericht nennt Set und Branding-Commit. Neuer Riegel in Stufe 1: Kein Bild und keine Farbdatei im Repo trägt eine Prüfsumme aus der Sperrdatei. Er erkennt nur bytegleiche Dateien. Der Prüfstand sucht zusätzlich nach der Sperrliste, wenn das Branding-Repo daneben liegt.
- **Hängt an:** MB-06
- **Fertig, wenn:** die Wache ein verändertes Zeichen, eine veränderte Farbdatei und ein verändertes `favicon.ico` meldet und ein eingechecktes GenEM-Zeichen Stufe 1 rot macht.
- **Stufe:** keine (Werkzeug)

### MB-08 Dokumentation und Lizenz
- **Inhalt:** `Lizenzen.md` 8 (Marke nicht unter AGPL, neutrales Set schon), README mit Markenhinweis und Anleitung für ein eigenes Set, `Design.md` 2 und 3 auf das neutrale Set und die Rollen, `Technik.md` (Ablauf, Runbook, Schlüsselwechsel), `Bedrohungsmodell.md` (neues Geheimnis), `CLAUDE.md` beider Repos. Screenshots und Store-Bilder nach Q-MB-04.
- **Hängt an:** MB-07, Q-MB-04, Q-MB-05, Q-MB-07
- **Fertig, wenn:** eine Suche nach der Sperrliste im ganzen Baum leer ist, auch in `tools/`; Fußzeile und Ausnahmeliste auf das neue Repo zeigen (F-MB-09).
- **Stufe:** keine

### MB-09 Umzug und Abnahme
- **Inhalt:** Teil des Pakets „Repo-Umzug und Inventur" (R68). Erster Commit von `gen-em/nadoku` ist der geprüfte neutrale Stand. Mockups, alte Konzepte und Bilder mit Markenbezug ziehen nicht mit um. Prüfdokument schreiben.
- **Umschaltfolge:**
  1. Bestätigen, dass alle Originalschlüssel vorliegen (MB-M3).
  2. Neues Repo mit Umgebungen, Geheimnissen und Variablen einrichten.
  3. Im Altrepo Auslieferung und Wache abschalten, damit nie zwei Ketten denselben Server beliefern.
  4. Webroot und FTPS-Zustandsdatei nach Q-MB-08 vorbereiten.
  5. Staging ausliefern, Kettenproben aus MB-06 echt fahren.
  6. Produktiv ausliefern. Erst danach gibt es den Zeiger `produktion`, vorher ist die neue Wache rot.
  7. Nach der Frist aus Q-MB-09 Geheimnisse im Altrepo löschen und es nach Q-MB-02 stilllegen.
- **Rückweg:** Im neuen Repo fehlen die alten Tags. Bis Schritt 7 wird deshalb bei Bedarf aus dem Altrepo zurückgesetzt, samt Datenbank aus der Sicherung.
- **Hängt an:** MB-01 bis MB-08, MB-M2, übrige Pakete von Schritt 14
- **Fertig, wenn:** die Handprüfliste abgearbeitet ist: frische Installation ohne Zugriff aufs Branding-Repo zeigt das neutrale Set; Staging und Produktiv zeigen GenEM; beide Apps tragen das richtige Symbol; die Wache ist grün.
- **Stufe:** mit v1.0

**Wo wird gebaut?** Reihenfolge: MB-01, dann je Plattform der Export aus MB-05 und das Trennen (MB-02, MB-03, MB-04), danach MB-06 bis MB-09. Die Anteile im heutigen Repo entstehen nach Schritt 13 auf einem Arbeitszweig des heutigen Repos, der nicht nach `main` gemergt wird. Dort stehen Prüfmittel und Vergleichsstand bereit. Der fertige Baum wird der erste Commit des neuen Repos. Die Kette (MB-06) lässt sich erst im neuen Repo vollständig fahren, weil die Umgebung `marke` nur `main` und Tags zulässt; vorher laufen ihre Selbstproben.

### Zuarbeiten der BetreiberIn

| Nr. | Was | Vor |
|---|---|---|
| MB-M1 | Deploy-Key mit Leserecht für `gen-em-branding` anlegen, in der neuen Umgebung `marke` hinterlegen | erster Auslieferung in MB-09, nach MB-M2 |
| MB-M2 | `gen-em/nadoku` mit Umgebungen und Zweigschutz anlegen (steht schon im Rahmenplan) | MB-M1 und MB-09 |
| MB-M3 | Originale aller Geheimnisse bereitlegen: App-Signaturspeicher mit Passwörtern, Garmin-Entwicklerschlüssel, Adresse der Garmin-Gerätedateien, FTP-Zugänge, Prüfkonto, Kettentoken. GitHub gibt gespeicherte Werte nicht wieder heraus. **Ohne den App-Signaturschlüssel lassen sich installierte Apps nicht mehr aktualisieren** | MB-09 |

## 7. Risiken

| Risiko | Gegenmittel |
|---|---|
| Neues Geheimnis in der Kette | nur Leserecht, eigene Umgebung, nur ein Job, Eintrag im Bedrohungsmodell |
| Das Branding-Repo nimmt Pushes direkt auf `main` an, ungeprüftes CSS könnte ausgeliefert werden | ausgeliefert wird nur, was die Sperrdatei nennt; sie ändert sich nur per Pull Request |
| Zwei Sets laufen auseinander | gleiche Namen und Maße sind eine Prüfung im Job `marke`, kein Vorsatz |
| Prüfungen messen nur das neutrale Set | Tabelle in Abschnitt 5; Staging zeigt immer das GenEM-Set |
| Ein GenEM-Zeichen rutscht ins neue Repo | Riegel aus MB-07, vor dem ersten Commit gefahren |
| Schritt 13 ändert dieselben Dateien (Manifest-Symbole, Umbenennung) | MB beginnt erst danach; die Manifest-Symbole gehören dann zum Markenset |

## 8. Nicht geprüft

- GitHub-Umgebungen, Geheimnisse und Regeln beider Repos (kein Zugriff).
- Rechtsfragen.
- Gebaut oder ausgeführt wurde nichts; die Aussagen stammen aus dem Quelltext der genannten Commits.

## 9. Gegenprüfung des Entwurfs

Zwei Prüfer, unabhängig voneinander: Fable und ein Opus-Agent. Beide haben nur gelesen.

| Fund | Von | Umgang |
|---|---|---|
| Pakete hingen im Kreis: MB-02 bis -04 brauchten MB-05 und umgekehrt | beide | behoben, Vertrag in MB-01, Export je Plattform vorab |
| Umgebung `marke` sperrt Hotfix-Zweige und Probeläufe aus | Opus, Fable | behoben, F-MB-08 |
| `symbol_schloss.xml` fehlte im Bestand | beide | ergänzt |
| Artefakt mit einem Tag Frist verfällt vor der Freigabe | Opus | 30 Tage |
| Umschaltfolge, FTPS-Zustand, Rückweg und Schlüsselliste fehlten | Opus | MB-09, MB-M3, Q-MB-08, Q-MB-09 |
| Lizenzverweis bricht bei privatem Altrepo | Opus | F-MB-09 |
| Zählung der Token-Verweise falsch | Fable | berichtigt nach eigener Nachzählung (165 und 57); Fable nannte 194 und 63, die Zählweise unterscheidet sich |
| Android-Zuordnung und Abhängigkeiten der Erzeuger fehlten | Fable | MB-05 ergänzt |
| Summenriegel erkennt nur bytegleiche Dateien | Fable | als Grenze benannt |
| `#B9B2A9` habe keine Quelle im Branding-Repo | Fable | nicht übernommen: Der Wert steht nur in einem Kommentar |

## 10. Fortschreibung

| Datum | Paket | Was geschah, Probleme, Lösung |
|---|---|---|
| 2026-12-30 | – | Entwurf angelegt. Machbarkeit vorab von zwei Modellen geprüft (Opus, Fable) |
| 2026-12-30 | – | Entwurf nach der Gegenprüfung überarbeitet (Abschnitt 9) |
| 2026-12-30 | – | Freigegeben. Lizenztext berichtigt; R68 geändert, R93 angelegt. Die Farbwerte nimmt der Lizenztext nicht aus: Sie stehen bis v1.0 in Quelldateien unter AGPL |
