# Arbeitsanweisung für Claude Code

Dieses Repositorium ist **Gen-EM NAdoku**, die Dokumentation von
Notarzteinsätzen: eine Garmin-Uhr-App (Monkey C) und seit S4 eine Android-App mit Wear-OS-Gegenstück
(Kotlin/Compose, `android/`) erfassen Dienste, GPS und Reanimations-Ereignisse,
eine PHP/MySQL-Weboberfläche zeigt und bearbeitet sie. Patientendaten sind
Ende-zu-Ende-verschlüsselt.

Einstieg in die Sache selbst: `README.md`, dann `docs/Technik.md` (Architektur,
Verzeichnisstruktur, Abläufe, Betrieb). Reihenfolge, Status und
Programmentscheidungen: `docs/Rahmenplan.md` (Steuerung) und
`docs/Rahmenplan-Archiv.md` (Werdegang bis Fassung 15).

---

## 1. Zusammenarbeit

- **Deutsch.** Antworten, Commit-Nachrichten, Code-Kommentare und Dokumentation
  sind deutsch. Bezeichner im Code sind es überwiegend auch
  (`ist_admin()`, `mf_tagesspalten()`) — dieser Linie folgen.
- **Klar und direkt.** Probleme, Widersprüche und Missverständnisse ansprechen,
  auch unaufgefordert. Kein Beschönigen.
- **Bei Unklarheit nachfragen statt annehmen.** Lieber eine Rückfrage zu viel.
- **Vor größeren Aufgaben** die Aufgabe zusammenfassen und bestätigen lassen,
  bevor Dateien geändert werden. Dafür den Plan-Modus nutzen.
- **Mehrschrittiges nummerieren.** Nach einem Schritt, dessen Ergebnis die
  weiteren Schritte bestimmt, anhalten und auf Rückmeldung warten. Nur
  tatsächlich unabhängige Schritte auf einmal ausgeben.

## 2. Was bei jeder Codeänderung mitläuft

Diese fünf Punkte sind kein Nachklapp, sondern Teil der Änderung:

1. **`server/version.php` hochstufen.** Zählweise `Haupt.Neben.Korrektur`:
   Haupt = grundlegender Umbau (Datenmodell, Verschlüsselung, Migration — oder
   spürbar veränderte Wege durch die Anwendung), Neben = neue Funktionen und
   Felder, Korrektur = Fehlerbehebung und Feinschliff. Was eine
   Fassung brachte, steht im Changelog und **nicht** in der Datei. Die Garmin-Uhr zählt getrennt in `watch/source/Const.mc`,
   die Android-Apps in `android/version.properties`. **Drei Zählungen, drei
   Auslieferungen** — eine Änderung, die nur `tools/` oder `docs/` anfasst,
   stuft keine davon hoch.
2. **`docs/CHANGELOG.md` ergänzen.** Format nach *Keep a Changelog*, Präfix
   `Web` oder `Uhr`. Der bestehende Ton ist erklärende Prosa mit **Begründung**,
   nicht eine Liste von Stichpunkten: Was war das Problem, warum diese Lösung,
   was bleibt bewusst stehen. Diesen Ton halten. **Höchstens fünf Sätze je
   Eintrag** (seit PU-07, E-PU-10): Problem und Grund der Lösung. Prüfzahlen,
   Werkzeugbefunde und Paketnummern gehören nicht hinein — sie stehen im
   Konzept und in der Git-Historie. **Kein Riegel misst das** (E-PU-12), die
   Regel kann also unbemerkt reißen; wer einen Eintrag schreibt, zählt selbst
   nach.
3. **Dokumentation nachziehen** — `docs/Handbuch.md` (Bedienung),
   `docs/Betreiberhandbuch.md` (Verwaltung, Betrieb, Notfälle),
   `docs/Installation.md` (Anlage aufsetzen, eigene App, eigene Kette),
   `docs/Technik.md` (Architektur, Verzeichnisstruktur, Runbook), bei
   Schnittstellenänderungen `docs/JSON-Vertrag.md`, `docs/Export-Format.md`,
   `docs/Backup-Format.md`. **Entfernte Funktionen werden ausgetragen**, nicht
   nur neue eingetragen. Danach die betroffenen Dokumente auf Konsistenz
   gegenlesen; sie verweisen aufeinander.
4. **Backlog pflegen — zwei Dateien, eine Zählung** (Konzept SD, E-SD-18).
   `docs/Backlog.md` hält die offenen Punkte, jeder mit Kopfzeile
   `NNN. **Titel.** · gehört zu: ZIEL · Stand: STAND · seit DD.MM.YYYY`
   (Vokabular im Kopf der Datei, E-SD-16), höchstens 20 Zeilen, jede
   Folgezeile mit fünf Leerzeichen; `docs/Backlog-Erledigt.md` hält die
   erledigten wörtlich. Nummern sind dauerhaft: Ein erledigter Punkt wandert
   mit seinem Text in die zweite Datei und behält seine Nummer, neue Punkte
   hängen hinten an, 4, 5, 6 und 7 bleiben frei. **Wer Nummern vergeben
   könnte, reserviert zuerst eine Zehnerspanne in der Tabelle im Kopf von
   `Backlog.md` und pusht das** (E-SD-21). Kopfzeilen und Decken misst
   `tools/steuerung/` im Prüfstand und meldet einen Riss als Hinweis, der
   nicht aufhält (seit PU-05, E-PU-06; bis dahin rot in Stufe 1);
   Doppelungen misst `bestand` in Stufe 1. Ob eine
   neue Nummer schon auf einem anderen Zweig steht, misst
   `tools/steuerung/nummern.py` — nur örtlich im Prüfstand, weil Stufe 1
   die anderen Zweige nicht sieht (Nr. 339).
5. **Rahmenplan schreiben — an vier Anlässen, sonst nicht.** (1) Ein
   Schritt beginnt oder endet (Fahrplanzeile, Erledigt-Eintrag). (2) Eine
   Programmentscheidung fällt (R-Nummer). (3) Die Reihenfolge ändert sich.
   (4) Eine Zuarbeit entsteht oder ist erledigt (Abschnitt 6). Alles
   innerhalb eines Schritts — Arbeitspakete, Befunde, Messungen,
   Abnahmen — steht im Statusblock des Konzepts und im Prüfdokument, nicht
   im Rahmenplan. **Eine Berichtigung ist eine Verlaufszeile, nie ein
   Absatz im Text:** Wer etwas Falsches findet, ersetzt es und schreibt in
   die Verlaufszeile (`docs/Rahmenplan-Verlauf.md`), was falsch war. Der
   Kopf hält höchstens 15 Zeilen; die übrigen Decken misst
   `tools/steuerung/` (Konzept SD).

Welches Dokument zu welcher Änderung gehört, steht in Abschnitt 9
(Pflegepflichten).

**Kommentare im Code: Grund ja, Nummer nein** (GV-09). Ein Kommentar sagt in
der Gegenwart, warum eine Stelle so ist und was ohne sie bräche. Er erzählt
nicht, was früher dort stand, und nennt keine Fassung, kein Paket, keinen
Befund und keine Backlog-Nummer; das steht in der Git-Historie. Dasselbe gilt
für Meldungen der Werkzeuge. **Ausnahme:** die Zeile „Anlass: Nr. …" eines
Prüfmittels (Abschnitt 6, Grundsatz 5) und die Kennung, nach der die
Bedienprobe ihre Wege auswählt (`paket:`, `punkt:`).

## 3. Deployment — Vorsicht

**Seit Web 20.4.0 gibt es zwei Wege** (P5a/AP1, R67; Einzelheiten in
`docs/Technik.md` 12). **Die Kette liegt seit Kette II/AP5 in zwei Dateien:**
`.github/workflows/auslieferung.yml` sagt, **wann** ausgeliefert wird (die
Auslöser, die Jobs, die Freigabe), und
`.github/workflows/ausliefern-lauf.yml` sagt, **was dabei geschieht** — die
Schrittfolge, einmal, für beide Umgebungen. Wer einen Schritt ändert, ändert
ihn dort und damit für beide; das ist der Zweck (E-KH-14, -17).

- **Push auf `main`** → per FTPS auf **Staging**
  (`staging-nadoku.gen-em.org`). Kein Produktivserver.
- **Tag `web-vX.Y.Z`** → nach **Pflichtfreigabe durch die Betreiberin**
  (GitHub-Umgebung `produktion`) und nach dem **Backup-Tor** auf Produktiv.
- **Tag `android-vX.Y.Z`** → nach dem **App-Tor** (grüner Job `Stufe 1` auf
  demselben Baum, der Commit liegt auf `main`; seit R17-19, E-R17-33) in einem
  Job **ohne Geheimnisse** bauen, dann nach derselben Pflichtfreigabe in einem
  zweiten Job, ohne Gradle, mit dem App-Signaturschlüssel signieren (E-R17-32),
  beide APKs nach `server/apk/` auf Produktiv; dort bleibt je Gerät nur die
  neueste Fassung. **Tag `uhr-vX.Y.Z`** → nach demselben Tor das Garmin-Paket
  als Artefakt des Laufs. Der Tag muss zur Fassung in der Datei passen (seit
  PK-08, E-PK-53, -59, -60; `docs/Technik.md` 4.13).

**Staging liegt seit dem 20.09.2026 bei einem anderen Hoster als Produktiv**
(lima-city, `staging-nadoku.gen-em.org`; E-KH-04). Vorher lag es im selben
Webspace wie Produktiv, und das war der Fehler: Staging-PHP konnte Produktivs
`config.php` lesen. Der Preis des Umzugs steht in `docs/Technik.md` 12.5 —
**Staging belegt kein Plattformverhalten von Produktiv mehr.** Eine Zahl, die
Stufe 2 auf Staging misst (Zeitgrenzen, Speicher, `max_user_connections`),
gilt für Staging und sonst nirgends. Wer eine ältere Quelle liest, findet
dort `staging.nadoku.gen-em.org` im selben Tarif — das ist der Stand bis zum
19.09.2026.

Davor stehen zwei Prüftore: Stufe 1 (`pruefung.yml`, ohne Installation) und
Stufe 2 (gegen Staging). **Stufe 1 liest seit PK-05 den Prüfbericht gegen**
(`docs/Pruefablauf.md` 5): Ein PR ohne Bericht aus dem Prüfstand, oder mit
einem Bericht über einen anderen Baum, ist rot. Android und Uhr baut dort
niemand mehr — das tut der Prüfstand, und der Bericht sagt es. **Der Produktionslauf verlangt einen grünen
Stufe-1-Lauf auf demselben Baum** — ein grüner PR-Lauf zählt, ein Lauf mit
übersprungener Stufe 1 nicht; fehlt er, bricht er ab, statt ungeprüft
auszuliefern (Konzept TB, seit dem 23.09.2026; bis dahin „auf demselben
Commit", und ein Tag wartete auf einen zweiten Lauf über denselben Inhalt).
**Seit R17-19 gilt das auch für die App-Tags** (Job `app-tor`, F-R17-17);
bis dahin las sich dieser Satz, als gälte er für alle drei, und er galt nur
für `web-v*`.

**Stufe 1 läuft seit dem 21.09.2026 auf Arbeitszweigen nur noch beim Pull
Request, auf `main` bei jedem Push** (Vorgriff auf PK-05). Bis dahin stand
dort `branches: ['**']`, und jeder Push löste **zwei** Läufe desselben Namens
aus: einen schnellen über das Ereignis `pull_request` (rund eine Minute, weil
er gegen den gemeinsamen Vorfahren vergleicht) und einen langsamen über
`push` (rund 56 Minuten, weil er ohne Vergleichsstand im Zweifel alles
misst). Der Zweigschutz wartet auf den Namen, also auf den langsameren. Wer
eine ältere Quelle liest, findet dort „jeder Push, jeder Zweig".

**Auf `main` verweist der Lauf seit dem 23.09.2026, statt zu messen, wenn
ein grüner PR-Lauf denselben Baum gemessen hat** (Job `Schon gemessen?`,
Konzept TB). Beweisbar ist das, weil im Ruleset „Main Protect" **„Require
branches to be up to date before merging"** gesetzt ist: Ein PR muss den
Kopf von `main` enthalten, sonst lässt er sich nicht mergen. **Preis:** Nach
einem fremden Merge muss jeder offene PR `main` aufnehmen — und seit PK-05
**nicht über „Update branch"**: Der Merge-Commit dieses Knopfs trägt keinen
Bericht, und Stufe 1 wird rot (E-PK-42). Der Weg steht in
`docs/Pruefablauf.md` 5.3: örtlich mergen, Prüfstand fahren, den
Merge-Commit mit dem Bericht schreiben.

**Bis Web 20.3.0 stand hier das Gegenteil**, und es stimmte: Ein Push auf
`main` mit Änderungen unter `server/` lud sofort auf den Produktivserver, ohne
Zwischenstufe und ohne Testumgebung. Wer eine alte Sitzung, ein altes
Protokoll oder einen alten Kommentar liest, liest das noch.

- **Niemals ungefragt pushen.** Committen ja, wenn beauftragt; pushen nur auf
  ausdrückliche Anweisung. Das gilt weiter — ein Push auf `main` löst zwar
  keinen Produktiv-Deploy mehr aus, aber einen auf Staging.
- **Ein Tag ist die Auslieferung.** Er wird nie nebenbei gesetzt.
- Nach einem Deploy mit Schemaänderung muss eine Administratorin `update.php`
  aufrufen. Das steht sonst still und die Anwendung läuft ins Leere — beim
  Vorschlagen einer Migration ausdrücklich mit ansagen. Die Kette lässt in
  diesem Fall den **Wartungsmodus an** und sagt es im Lauf; ab P5a/AP3 tut es
  der Torwächter auch ohne Kette.
- Ohne erhöhte `WEB_VERSION` sieht der Browser alte Dateien. Seit P5a
  verweigert der Produktionslauf außerdem, wenn Tag und `WEB_VERSION`
  auseinandergehen — **und seit Kette II/AP6 prüft er nach dem Abgleich
  nach**, ob die Anlage die neue Fassung auch wirklich meldet. Tut sie es
  nicht, bleibt die Wartung an.
- **Die Kette hat keine Vorgabewerte mehr** (E-KH-07, AP6). `FTP_ZIELPFAD`
  und `FTP_STATE_PFAD` müssen in **beiden** Umgebungen stehen, `WACHE_BASIS`
  als Repositoriums-Variable; fehlt eine, ist der Lauf **rot** — im ersten
  Schritt, vor jedem Zugriff auf den Server. Bis dahin sprang ein fest
  eingebauter Wert ein, und das ließ eine falsch eingerichtete Anlage nicht
  auffallen: Der Lauf war grün und synchronisierte in ein fremdes
  Verzeichnis. Wer eine Anlage neu einrichtet, trägt sie zuerst ein.
- **Überspringen ist rot** (E-KH-12, AP6). Die fünf Stellen in Stufe 2, die
  sich bei fehlender Zuarbeit selbst übersprangen und grün meldeten, brechen
  ab. Ein Prüfschritt, der sich selbst überspringt, meldet grün, ohne
  gemessen zu haben.
- **Jede fremde `uses:`-Zeile hängt an einer 40-stelligen Commit-SHA**
  (E-KH-10), die Version als Kommentar daneben — **neunzehn sind es** (seit
  R17-19: App-Tor, Android-Bau und Signatur sind drei Jobs statt einem und
  bringen je ihr `actions/checkout`, zweimal `actions/setup-java` und
  einmal `actions/upload-artifact` mit, alle an denselben SHAs wie zuvor —
  keine neue Aktion; seit PK-08 waren es fünfzehn, von PK-05 bis PK-08
  zehn, bis Nr. 236 vierzehn). Die zwei **lokalen** (`./.github/workflows/…`)
  tragen keine und können es nicht: Ein lokaler Pfad nimmt keinen Ref und
  läuft immer auf dem Commit des Aufrufers. Wer eine Aktion aktualisiert,
  tauscht SHA **und** Kommentar. **Die Zahl ist kein Prüfwert, sondern eine
  Orientierung** — der Prüfwert ist „keine fremde Zeile ohne SHA", und
  **seit R17-19 misst ihn ein Riegel in Stufe 1** (`tools/kettenaufrufe/`,
  F-R17-16): Eine fremde Zeile ohne 40-stellige SHA oder ohne Fassung als
  Kommentar ist rot. Bis dahin zählte nur dieser Handbefehl nach, und er
  bleibt die unabhängige Gegenprobe:
  `grep -rhoE 'uses: [^ ]+@[0-9a-f]{40}' .github/workflows/ | wc -l` gegen
  `grep -rh 'uses:' .github/workflows/ | grep -vc 'uses: \./'`.
- **Seit KA-01 hält derselbe Riegel vier Dinge mehr** (Audit KA,
  `docs/Technik.md` 12.14): **kein Eingang im Skript** — `${{ inputs.* }}`,
  `github.event.*` und `github.head_ref` stehen nie im Text eines `run:`,
  sondern kommen über `env:` (F-KA-14); **jedes `image:` am Digest**
  (F-KA-39); **kein Geheimnis auf der Befehlszeile** — FTP-Passwort,
  Kettentoken und Prüfkonto gehen über die Umgebung (F-KA-37); **der
  FTPS-Schritt mit `security: strict`** (F-KA-02). Scheitert die
  Zertifikatsprüfung in einem Lauf, ist der Name in `FTP_SERVER` zu
  berichtigen, nicht der Schalter. Dazu hat **jeder Job ein Zeitlimit**
  (`timeout-minutes`, F-KA-44); wer einen Job anlegt, gibt ihm eines.
- `server/config.php`, `install.lock`, `server/sicherungen/`,
  `server/apk/`, — seit Web 20.26.0 — `server/.sitzungen/` (die
  PHP-Sitzungsdateien, Schritt 16, E-SA-05) und — seit Web 23.3.1 —
  `server/.zustand/` (Schalter des Wartungsmodus `wartung.lock` und Zähler
  der Verbindungsgrenze `ueberlast.json`, R17-22, F-R17-47) liegen nur auf
  dem Server. Sie stehen in `.gitignore` **und** in der Ausnahmeliste des
  FTPS-Schritts — beides muss so bleiben.
  **Sieben Pfade sind es, und die Zahl ist der Prüfwert** — seit R17-19
  gemessen vom zweiten Riegel in `tools/kettenaufrufe/` (Sollliste, dazu
  `.gitignore` und keine eingecheckte `server/config.php*`, F-R17-16,
  -55). Die vier
  Verzeichnisse stehen dort zweimal, als Datei- und als Verzeichnismuster
  (`sicherungen/**` und `sicherungen/`), weil die Aktion beides getrennt
  prüft; die drei Dateien je einmal. *(Bis Web 23.3.0 waren es acht Pfade:
  `wartung.lock` und `ueberlast.json` lagen als Dateien im Webroot, und
  während einer Wartung lieferte `https://<host>/wartung.lock` jedem den
  Namen des schaltenden Kontos.)* *(Bis PK-06 stand hier „jeder steht
  zweimal" — das galt nur für die Verzeichnisse, F-PK-11.)*
  **Seit Kette II/AP5 steht die Liste EINMAL**, in
  `.github/workflows/ausliefern-lauf.yml` (E-KH-20 (1)). Bis dahin stand sie
  zweimal, wortgleich, je einmal für Staging und Produktiv — und zwei
  wortgleiche Listen sind keine zwei Riegel, sondern einer und ein
  Versprechen: Wer die eine ergänzt und die andere vergisst, schützt eine
  Umgebung und die andere nicht, und merkt es erst, wenn eine Datei fehlt,
  die es nur auf dem Server gab. **Wer eine ältere Quelle liest, findet dort
  „beide FTPS-Schritte" — das ist der Stand bis zum 21.09.2026.**
  **Was passiert, wenn `.sitzungen/` fehlt:** beim heutigen Transport nichts —
  die Fremd-Aktion listet das Fernverzeichnis nie, sondern liest nur ihre
  eigene Zustandsdatei (nachgemessen im Quelltext von
  `@samkirkland/ftp-deploy` 1.2.3 bis 1.2.5). Bei einem Spiegel mit
  Löschabgleich **löscht jeder Deploy alle Sitzungen**, und alle Angemeldeten
  fliegen raus.
- **`server/install.php` steht seit Web 20.15.2 ebenfalls in der
  Ausnahmeliste** (Nr. 214) — anders als die Zeile darüber aber **nicht** in
  `.gitignore`: Sie liegt im Repositorium, wird nur nicht ausgeliefert, weil
  das Runbook „danach löschen" sagt. **Preis:** Eine leere Anlage lässt sich
  nicht mehr allein über die Kette einrichten — die Datei muss einmal von Hand
  hinauf.
- **`integritaet.yml` hängt am Anzeigenamen des Auslieferungslaufs.** Er heißt
  jetzt „Auslieferung" und nicht mehr „Server per FTP hochladen". Wer ihn
  umbenennt, hängt die Wache ab, und zwar still.
- **Der Zweig `produktion` ist ein Zeiger, kein Arbeitszweig** (seit AP2 der
  Kettenhärtung, E-KH-13). Er zeigt auf den Commit, der auf dem
  Produktivserver liegt, und die Integritätswache vergleicht **gegen ihn**.
  Bewegt wird er **ausschließlich vom Job `zeiger`** in
  `.github/workflows/auslieferung.yml`, und nur nach einem erfolgreichen
  `produktion`-Job. Daraus folgt dreierlei: **Niemand entwickelt dort**, es
  gibt **keinen PR dorthin**, und er wird **nicht von Hand bewegt** — ein
  Zeiger, der auf etwas anderes zeigt als auf das Ausgelieferte, macht die
  Wache nicht blind, sondern zu einer Quelle von Falschmeldungen, und das ist
  schlimmer.
  **Rückwärts ist erlaubt und ausdrücklich vorgesehen:** Ein Zurücksetzen legt
  einen älteren Stand oben auf, und der Zeiger folgt dorthin. Deshalb schiebt
  der Job erzwungen.
  **Fehlt der Zweig, ist die Wache rot** und sagt, wie man ihn anlegt — sie
  läuft nie still grün weiter. Wer den Zweig löscht, schaltet damit keine
  Prüfung ab, sondern löst sie aus.

## 4. Feste Zusagen der Anwendung

Diese Eigenschaften sind das Versprechen des Projekts. Eine Änderung, die eine
davon aufweicht, wird nicht nebenbei gemacht, sondern angesprochen:

- **Ende-zu-Ende-Verschlüsselung — und zwar genau dieser Felder.** Name,
  Geburtsdatum, Alter, Diagnose, Einsatznummer, Adresse und Koordinate des
  Einsatzorts, dessen Beschreibung, der **manuelle Abfahrtort** (Adresse und
  Koordinate, seit Web 6.2.0) und — seit Web 19.0.0 — die **Notizen des
  Einsatzes** werden im Browser ver- und entschlüsselt (der Katalog steht in
  `docs/Technik.md` 4.14). *(Der Abfahrtort fehlte in diesem Satz bis zum
  25.09.2026, obwohl er seit Web 6.2.0 im Block liegt — gefunden von der
  Gegenprüfung in Konzept BV, F-BV-13.)* Klartext dieser Felder geht nie an den Server, in
  ein Log oder in eine API-Antwort. **An Dritte aber schon, und das gehört
  zur Zusage:** Die Adresssuche (Photon, `photon.komoot.io`, Vorgabe an)
  bekommt getippte Adresse und gewählte Koordinate von Einsatz- und
  Abfahrtort, die Kartendienste den Ausschnitt um den Einsatzort;
  abschaltbar für die Installation und je Konto (`docs/Technik.md` 4.14,
  Bedrohungsmodell Lage G, F-R17-09). „Keine fremde Quelle zur Laufzeit"
  weiter unten meint Skripte, nicht Verbindungen.
  **Seit S11 (Web 22, Uhr 4.0.0, Android 0.18.0) ebenso verschlossen:** die
  GPS-Spur, die Koordinate **jeder Phase** (Phase 4 und 5 sind der
  Einsatzort) und der **Reanimationsverlauf** — in der **Gerätehülle**:
  Uhr, Handy und Browser verschließen mit dem öffentlichen Teil des
  Schlüsselpaars des Kontos, öffnen kann nur der Browser mit dem privaten
  Teil unter dem Inhaltsschlüssel; der Server nimmt Klartext nicht mehr an
  (`400 klartext`). **Transportziel samt Koordinate und Ortshöhe** liegen im
  `pat_blob` (Feldkatalog, `'store' => 'pat'`). Format und Katalog:
  `docs/Technik.md` 4.14 und 4.40.
  **Im Klartext liegen dagegen:** die **Notizen des Diensttags**
  (`days.notes` — Betriebsnotizen, nicht die des Einsatzes), **Zeiten** und
  **Nummern der Phasen**, der **Umriss der Spurstücke** (Nummern,
  Punktzahl, Zeitraum, Stufe), Strecke, Anstieg und Besatzungsnamen —
  vollständig steht die Liste in `docs/Technik.md` 4.14, samt den
  Klartext-Freitexten wie „Namen / Infos" der Bergwacht (F-R17-25). Über
  die Zeiten findet einen Einsatz, wer weiß, wann er war — Ort, Spur,
  Klinik und Reanimation findet er nicht mehr.
  **Mit zwei Grenzen, die zur Zusage gehören:** (1) Die **Puffer auf
  Garmin und Handy** sind Klartext bis zum Senden (Bedrohungsmodell,
  Lage H). (2) Der öffentliche Schlüssel kommt vom Server; **seit Web
  25.0.0** bestätigt ihn bei der Kopplung der **Vergleichswert** (sechs
  Ziffern, die ein Mensch an Gerät und Browser vergleicht, Bedrohungsmodell
  6.3) — ein Gerät, das vorher gekoppelt wurde, hat ihn ohne zweiten Kanal
  bekommen, bis es neu koppelt. **Seit Web 25.0.0 sind die Blöcke außerdem
  gebunden und belegt:** `edk2:` an Konto, Datensatz und Zweck, mit Zähler
  gegen Zurücklegen im Standbuch des Browsers, Gerätedaten mit
  Herkunftsnachweis des Geräts (Konzept KA, `docs/Technik.md` 4.42). Wer
  die Zusage zitiert, zitiert diesen Absatz vollständig oder gar nicht. *(Bis S11-11 stand
  hier, Spur, Phasenkoordinaten, Reanimation und Transportziel lägen im
  Klartext — das war der Stand bis Web 21. Bis Web 22.7.0 standen hier
  vier Grenzen: dazu der Altbestand im Klartext bis zum Umzug und
  Sicherungen von vor S11. Seit Web 23 (S11-12) gibt es weder Spalten
  noch Tabellen für Klartext-Ortsdaten, und eine Sicherung unter
  Nutzlast 13 lässt sich nicht mehr einspielen.)*
  **Der Weg ins Blob führt über den Feldkatalog** (`'store' => 'pat'` in
  `mission_fields.php`), nicht über handgeschriebenes Markup: `mf_ist_spalte()`
  nimmt ein solches Feld dann von selbst aus jedem `SELECT`, `INSERT` und
  `UPDATE` auf `missions`. Wer ein weiteres Feld verschlüsselt, ergänzt den
  Katalogeintrag, diesen Absatz **und** `docs/Technik.md` 4.14 — und schreibt
  einen Anhebelauf für den Altbestand (`api/pat_anheben.php` ist das Muster;
  der Server kann nicht verschlüsseln, nur der Browser kann es).
  **Seit S10 hängt der Datenschlüssel zusätzlich am Server-Anteil**
  (`kdf_anteil` in `config.php`, E-S10-17). Er wird je Konto per HMAC über die
  Kontonummer abgeleitet, geht per HKDF in den Datenschlüssel ein und wird nur
  an die angemeldete Sitzung ausgeliefert. **Der Server kann damit weiterhin
  nichts öffnen** — er kennt den Anteil, nicht die PBKDF2-Hälfte aus dem
  Passwort. Was sich ändert, ist die Rechnung des Angreifers: Ein
  Datenbankabzug allein reicht nicht mehr für einen Offline-Angriff auf das
  Passwort — **seit Web 23.2.0 wahr, weil auch der Anmelde-Hash einen Pfeffer
  aus `kdf_anteil` trägt** (`pf1:`, `anmeldehash_bilden()`, R17-20, E-R17-20,
  -51), für jedes Konto, das sich seither angemeldet hat; das Demo-Konto ist
  ausgenommen. *(Bis dahin stand der Satz hier, und er war falsch: Der Hash
  war bcrypt des Tokens ohne Anteil, und an ihm ließ sich offline raten,
  F-R17-01.)* Der Preis: Fehlt der Anteil, meldet sich niemand an, auch die
  BetreiberIn nicht (E-R17-44, `docs/Betreiberhandbuch.md`).
  **`config.php` ist damit Schlüsselträger aller Konten** — das
  Wiederanlaufpaket (vier Stücke) und das Schlüsselblatt sind Pflicht, nicht
  Empfehlung. Wer diesen Absatz zitiert, zitiert den nächsten Satz mit:
  **`pat_wrap_rc` hängt NICHT am Anteil.** Der Wiederherstellungsschlüssel
  öffnet ohne ihn, und deshalb ist der Verlust des Anteils **kein
  Datenverlust**, sondern ein Passwort-Reset für alle. Eine
  `edka2:`-Wiederherstellungshülle wäre der Verlust genau dieses Rückwegs;
  `WRAP_RC_RE` und `huelle_rc_pruefen()` lassen sie nicht zu. **Dasselbe
  gilt für `rw_privat`**, den privaten Teil des Rückwegs beim Zweitfaktor:
  Er liegt als `edk2:` unter dem Inhaltsschlüssel und muss mit dem
  Wiederherstellungsschlüssel allein aufgehen (`RW_PRIVAT_RE = WRAP_RC_RE`,
  `docs/Technik.md` 4.38).
  **Zwei Zeichen tragen die Zusage in die Oberfläche:** ein Schloss an jedem
  verschlüsselten Feld, die Kleinzeile „Klartext — keine Patientendaten" an
  jedem Klartext-Freitextfeld. Sie schließen einander aus; die Wahl steht an
  einer Stelle (`$feldKennzeichen()` in `einsatz_form.php`), der Satz einmal im
  Katalog. Das Schloss gilt für **beide** Ansichten — im Formular und in
  `einsatz.php` (`dtGeschuetzt()`); kann eine Karte es an keinem Feld tragen,
  weil deren Beschriftung ausgeblendet ist, trägt es der **Kartentitel**
  (`ui_karte_start(['geschuetzt' => true])`). **Und: Die Zahl belegt es
  nicht.** „8 Schlösser gezählt" sagt nichts darüber, ob eines fehlt — beide
  Lücken, die Web 19.1.1 geschlossen hat, standen neben einer richtigen Zahl
  (Backlog Nr. 170). Seit Web 21.1.5 hält der Riegel `kennzeichnung` jedes
  Zeichen gegen eine Sollliste (`tools/quelltext/kennzeichnung-soll.md`);
  wer ein Feld verschlüsselt, trägt es auch dort ein.
  **Gegen wen das alles hält und gegen wen nicht, steht an einer Stelle:
  `docs/Bedrohungsmodell.md`** (Schritt 12, Review R17 Stück 1) — Schutzziele,
  Angreiferlagen A bis P, jede Zusage mit ihrer Grenze, die Bausteine, die
  Restrisiken. Wo dieser Absatz und das Modell auseinandergehen, gilt das
  Modell; die Abweichung steht als Befund im Konzept, das sie findet, bis
  eine Freigaberunde den Absatz nachzieht (E-R17-99). Wer die Verschlüsselung,
  die Anmeldung, die Schlüsselablage eines Geräts oder die Kette ändert,
  schreibt das Modell fort.
  **Der Inhaltsschlüssel im Browser** liegt seit Web 23.4.0 als nicht
  extrahierbarer `CryptoKey` in IndexedDB, für alle Tabs, und der
  Datenschlüssel wird nach dem Entsperren nicht aufbewahrt (R17-25, Nr. 370,
  E-R17-76; `docs/Technik.md`, „Entsperren des Inhaltsschlüssels").
  **Nicht extrahierbar ist er, nicht alles, was er öffnet:** Der private
  Teil des Kontopaars (Ortsdaten) und `rw_privat` liegen unter ihm verpackt,
  und ein Skript in der Seite kann sie auspacken und mitnehmen (E-R17-77).
  Wer den Satz „der Schlüssel lässt sich nicht stehlen" schreibt, schreibt
  diesen mit.
- **Keine fremde Quelle zur Laufzeit.** Kein CDN, keine Google Fonts, kein
  externes Skript. Schriften und Bibliotheken liegen unter
  `server/assets/fonts/` bzw. `server/assets/vendor/`, mit Herkunft und
  SHA-256 im Dateikopf. Eine neue Abhängigkeit wird lokal vendoriert und
  ebenso dokumentiert.
- **Gemeinsame Prüfschicht.** Einsatzdaten laufen über `validate_lib.php` —
  alle Schreibwege, ohne Ausnahme. An einem verschlossenen Wert (Gerätehülle,
  `pat_blob`) prüft sie **Form und Größe**, nicht den Inhalt — den prüfen
  das Gerät beim Erzeugen und der Browser beim Öffnen (E-S11-13).
- **Feldkatalog statt Sonderfall.** Zusatzfelder werden in
  `mission_fields.php` beschrieben; Formular, Speichern, API und Anzeige ziehen
  von selbst nach. Ein neues Feld, das an fünf Stellen von Hand eingebaut wird,
  ist ein Fehler. Vorgehen: `docs/Technik.md`, Abschnitt 13 (Runbook).
- **Die Uhr kennt keine Zugangsdaten.** Die Wear-OS-App (`android/uhr/`) hat
  weder Serveradresse noch API-Schlüssel; sie schickt ihre Ereignisse an das
  Handy, und das Handy sendet (E-S4-11). Eine verlorene Uhr gibt keinen Zugang
  preis. Wer das aufweicht — und sei es „nur zum Prüfen" —, nimmt der Bauform
  ihre Sicherheitsaussage. Der Prüfstand zählt die Schlüssel des
  Nachrichtenformats nach.
- **Der Data Layer steckt hinter einer Schnittstelle — das Senden.**
  `Nachrichtenweg`, eine Umsetzung (`WearNachrichtenweg.kt`). Alles darüber
  kennt nur die Schnittstelle — deshalb laufen die Prüffälle ohne
  Play-Dienste. **Der Empfang kann nicht dahinter:** Ihn stellt das System
  einem `WearableListenerService` zu, und den gibt es je Modul einmal
  (`HandyHorcher.kt`, `UhrHorcher.kt`). Die eine proprietäre Bibliothek des
  Projekts steckt damit in **drei** Dateien, nicht in einer (`docs/Lizenzen.md`
  6a, F-R17-27); die Horcher reichen nur weiter. Ein Aufruf am Weg vorbei ist
  ein Fehler.
- **Spuren nur über `spur_lib.php`.** Seit Web 22 liegen GPS-Punkte als
  verschlossene Stücke in `track_stuecke` (SPUR2, `spur2_…`), seit Web 23
  nur noch dort (S11-12; bis dahin daneben der Altbestand als Zeilen in
  `track_points` oder als SPUR1-Blob in `track_blobs`). Die Stücke hängen
  an keinem Fremdschlüssel, und ein Stück trägt einen Ausschnitt einer
  Spur samt Löschvermerken daneben; wer `track_stuecke` unmittelbar per SQL
  liest, schreibt oder löscht, zeigt oder hinterlässt früher oder später
  eine halbe Spur, und zwar ohne Fehlermeldung. Es gibt genau einen Weg:
  `spur2_lesen()`, `spur2_lesen_viele()`, `spur2_stueck_schreiben()`,
  `spur2_stand()`, `spur2_faellig()`, `spur2_wartung_tauschen()`,
  `spur_min_ts()`,
  `spur_zahlen()`, `spur_stand()`, `spur_naechste_seq()`,
  `spur_loeschen()`, `spur_zeit_verschieben()`. Ein neuer Verbraucher, der
  daran vorbeigeht, ist ein Fehler. Format und Begründung:
  `docs/Technik.md`, Abschnitt 4.6; Nachweis: `php tools/proben/spur/probe.php`.

- **Eine Stelle je Sache — und ein Register, das es nachzählt** (R83,
  Schritt 15). Diese Wege haben seither genau einen Eingang, und wer daneben
  einen zweiten baut, färbt Stufe 1 rot:

  | Sache | Der eine Weg | Nicht |
  |---|---|---|
  | Konfiguration lesen | `konfig('schluessel')` | `$CFG`, `global $CFG`, `config.php` einbinden |
  | Sitzung starten | `sitzung_starten()` | `session_start()` |
  | Schema fragen (auch in neuen Migrationen) | `db_hat_tabelle()`, `db_hat_spalte()`, `db_hat_index()`, `db_spalte_typ()`, `db_spalte_nullbar()` | `information_schema` von Hand |
  | Transaktion | `db_transaktion()` | `beginTransaction()` |
  | Formularfeld als Text lesen | `post_text()`, `get_text()` | `(string)($_POST[…])`, eigene `is_string()`-Hülle |
  | Aus Zahl oder Zeitpunkt Text machen | `format_lib.php` (PHP), `EdFormat` (Browser) | eigene Rechnung |
  | Anfrage an den Server (Browser) | `EdApi.postJson()` / `.postForm()` | `fetch` mit eigenem `X-CSRF` |
  | Meldung im Browser | `EdHtml.meldung()` | Markup von Hand |
  | Spalten von `missions` | `mf_spalten($zweck)` | eigene Spaltenliste |
  | Archiv (ZIP) bauen oder öffnen | `zip_lib.php` | `new ZipArchive` |
  | Melden, was schiefging (Reiter System) | `system_melden()`, ohne Datenbank `system_rueckfall()` | `error_log()` |
  | Suche, Filter, Seitenwahl, Reiter einer Seite | `ui_listenkopf()`, `ui_listenfuss()`, `ui_reiter()` | Markup von Hand |

  **Das Register steht in `tools/zaehlung/register.php`** und führt je Sache
  EINE Zeile mit einer Decke. Der Stufe-1-Schritt „Zentralisierung — hält
  jede Sache ihre eine Stelle?" schlägt an, sobald eine Zeile darüber steigt.

  **Nicht jede Decke ist null, und das ist Absicht.** Wo eine Zeile darüber
  endet, steht der Grund ausgeschrieben daneben — die Zentrale selbst zählt
  mit, ein Zählmuster schlägt falsch an, oder eine Weiterleitung bindet einen
  benannten Vorgabewert. Wer eine Zeile auf null zwingt, ohne die Stelle zu
  verstehen, bekommt eine grüne Zahl und eine schlechtere Anwendung.

  **Und das Register ist eine Liste, kein Spürsinn.** Es sieht keine Sache,
  für die niemand eine Zeile angelegt hat, und seine Zeilen messen
  verschieden scharf: Die Zeile für die Formatierer zählt über eine
  NAMENSLISTE — die sechste Kilometerfassung des Bestands hat erst eine
  Gegenprobe über das Muster der RECHNUNG gefunden. Wer etwas zentralisiert,
  zählt am Ende einmal unabhängig nach.

## 5. Oberfläche

Die Gestaltungsrichtlinie ist **`docs/Design.md`** — Farben, Token, Schriften,
Schwellen, Symbole, Bausteine, Seitentypen. Sie ist verbindlich; wer eine
Oberflächenänderung anfängt, liest zuerst dort. Kurz:

- **Ein neuer Baustein oder eine neue Darstellung entsteht nur nach
  ausdrücklicher Freigabe mit Mockup.** Bis dahin werden vorhandene Bausteine
  verwendet — der Vorrat steht in `Design.md`, Kapitel 9.
- Farben ausschließlich über die Token aus `:root` in
  `server/assets/style.css`. Kein Hexwert direkt in einer Regel.
- Ein neuer Farbwert oder eine neue Schriftgröße braucht eine Herkunft
  (Markenwert oder begründete Ableitung) und wird in `docs/Design.md`
  nachgetragen. Die Skala ist geschlossen.
- Kontrast gegen die tatsächliche Fläche prüfen (Schnee/Rauch, nicht Weiß),
  Zielwert AA. `python3 tools/screenshots/kontrast.py` rechnet ihn nach.
- Bedienhöhe der **Weboberfläche**: **44 px** — und **36 px am Zeigergerät
  ab 1024 px** (`(hover:hover) and (pointer:fine) and (min-width:1024px)`,
  E-S8-09/R76, seit Web 15.5.0). Alle drei Bedingungen müssen gelten: Ein
  Touch-Laptop mit 1920 px ist ein Fingergerät. Der Bilderlauf misst gegen
  beide Sollwerte (`--finger` schaltet ihn auf Fingergerät um). Die
  Android-Apps folgen der Plattformvorgabe von **48 dp** (R58, 02.09.2026):
  Sie werden mit Handschuhen bedient, und dafür ist die Android-Zahl
  gemacht.
- Spaltenbreiten in Tabellen nie über `:nth-child` — sie zählen Spalten ab und
  rutschen beim Streichen einer Spalte still auf die falsche. Klassen benutzen.
- Die Tabellen in `Design.md` (Token, Schwellen, Symbole, Bausteine) sind
  **erzeugt**: `python3 tools/erzeugen/design.py schreiben` ersetzt sie dort.
  Wer eine davon von Hand ändert, ändert sie an der falschen Stelle — und wer
  `ui.php`, `style.css` oder ein Symbol ändert, erzeugt sie neu, sonst ist
  Stufe 1 rot (`bestand`, Regel `design`, seit R4-25). **Der Prüfstand
  erzeugt sie seit PU-06 selbst** — samt der Tabelle in `Pruefablauf.md` 4 —
  und meldet die Änderung als Hinweis; sie gehört in den Commit (E-PU-07).

## 6. Prüfen

Es gibt **keine automatisierten Tests** für Web und Uhr; die Android-Module
haben welche. Geprüft wird durch Lesen, im Browser, im Emulator und im
Simulator. **Wo welche Prüfung läuft, mit welchem Mittel und ab welcher
Stufe, steht in `docs/Pruefablauf.md`** — das ist die eine Stelle dafür. Die
Arbeitsumgebung, ihre Ausbaustufen, die Umgebungswerte und was sie
**nicht** kann: `docs/Sandbox-Setup.md`.

**Die acht Grundsätze** (ausgeführt in `docs/Pruefablauf.md` 1):

1. **Jede Prüfung hat genau eine Stelle.** Sie steht dort — nicht in einem
   Kommentar, nicht im Gedächtnis.
2. **Arbeit örtlich, Riegel in der Kette.** Was Fehler *findet*, läuft in der
   Arbeitsumgebung; was Fehler *aufhält*, im Tor. Die Anlage misst nur, was
   nur die Anlage zeigen kann.
3. **Zweimal nur die Gegenlesung.** Sonst wird nichts zweimal gemessen.
4. **Der Umfang folgt der Änderung, nicht dem Kalender.**
5. **Ein Prüfmittel braucht einen Fehler** — eine Zeile „Anlass: Nr. …"
   mit einer Backlog-Nummer. Ohne sie ist Stufe 1 rot (seit Konzept BR).
6. **Geschichte steht im Commit, nicht im Werkzeug.**
7. **Kein stilles Überspringen, keine grüne Zahl ohne Gegenstand.**
8. **Jede Browserprobe läuft in drei Engines, wo sie sich unterscheiden
   können** — Chromium immer; Firefox und WebKit dazu beim vollen Lauf
   (Hauptstufe, Zehnergrenze der Nebennummer, `--voll`), ab `neben` bei
   berührtem `style.css` oder `ui.php`, und in Stufe 2 immer. Fehlt eine
   verlangte Engine, ist die Probe rot (R89, E-PU-02, seit PU-03; bis dahin
   R87: dreifach ab `neben`, gleich was berührt war). Ein neues Browserwerkzeug startet über
   `starten()` aus `tools/motor.mjs` und bekommt eine Zeile im Register
   `tools/pruefstand/motoren.md`; was nur Chromium kann, steht dort mit
   Grund. WebKit ist nicht Safari — ein echter Safari bleibt Handprüfung.

Fünf Sätze, die beim Arbeiten im Kopf sein müssen:

- **Die Prüfmittel laufen zuletzt**, nach der letzten Änderung — erst Code,
  dann Dokumentation, dann die Mittel. Ein Werkzeug, das davor lief, misst
  einen Stand, den es nicht mehr gibt.
- **Eine grüne Zahl ist erst dann ein Beleg, wenn sie das Gemessene
  benennt.** Dazusagen, **was** gemessen wurde, und im Zweifel eine
  unabhängige Gegenprobe fahren.
- **Was nicht geprüft werden konnte, wird gesagt**, statt als erledigt
  gemeldet zu werden — und im Prüfdokument an den Anfang, nicht in eine
  Fußnote.
- **Pflicht ist der Versuch, nicht der Erfolg.** Ein Prüfmittel, das in
  diesem Container nicht läuft, ist ein **Befund mit Zahl** — welches
  Abbild, welche Fassung, welche Meldung —, kein stillschweigend
  übersprungener Punkt.
- **Den Prüfstand im Zug abwarten, nicht im Hintergrund ruhen lassen.**
  Mit `nohup` starten, die PID merken und in Abschnitten von höchstens
  9½ Minuten auf sie warten (`timeout 570 tail --pid=<PID> -f /dev/null`),
  einen nach dem anderen, bis er endet. Beendet die Sitzung ihren Zug und
  wartet auf eine Benachrichtigung, wird der Container abgeräumt — am
  16.10.2026 zweimal nach 37 und 41 Minuten (`Terminated`, F-S11-62). Nach
  einem Neustart die ganze Startfolge aus `docs/Sandbox-Setup.md` 6.1a
  fahren; ein abgebrochener Prüfstand ist kein Bericht.

Drei Regeln haben schon Schaden angerichtet, als sie nirgends standen. Sie
stehen ausgeführt in `docs/Pruefablauf.md` und **nur dort**; hier steht, dass
es sie gibt und wo:

- **Markup aus einer Quelldatei lesen** — welches Muster, warum die kurze
  Form dreimal Schaden angerichtet hat, und wann sie ausnahmsweise richtig
  ist: `Pruefablauf.md` 6.4.
- **Sichtbarer Text und die Wortliste** — welche Bereiche sie liest, was grün
  heißt, und warum ein neues Verzeichnis oder Dokument im selben Paket
  eingetragen wird: `Pruefablauf.md` 6.6.
- **Android-Änderung und der Emulator** — was er belegt, was der Bilderlauf
  stattdessen belegt, und was gilt, wenn er nicht startet:
  `Pruefablauf.md` 6.9.

**Nach jedem Merge auf `main` prüft die Arbeitsumgebung auf Staging nach**
(R91, seit 02.11.2026): Ist der Auslieferungslauf grün, arbeitet sie die
Punkte der Prüfliste ab, deren Spalte „Wer" **Claude** oder **beide**
sagt — mit ihrem eigenen BetreiberIn-Konto (`NADOKU_STAGING_KONTO`,
`_PASS`, `_TOTP`), nie mit dem Prüfkonto der Kette. Wie und mit welchen
Grenzen: `docs/Pruefablauf.md` 2.4.

**Keine Prüfzahl steht in dieser Datei.** Sie steht in der `LIESMICH.md` des
Werkzeugs und in `docs/Pruefablauf.md` 6.11. Eine Zahl an zwei Stellen altert
an einer davon unbemerkt: `docs/Technik.md` nannte bis Web 20.21.1 noch 366
Bilder, während die Kette längst mit 377 lief.

## 7. Konzept und Umsetzung

Konzeptarbeit findet in einer getrennten Sitzung statt und mündet in ein
Konzeptdokument. **Ablage: `docs/konzepte/`** — das Konzept, das Prüfdokument
daneben, Mockups in einem Unterordner. Der abgeschlossene Bestand bis S3 liegt
in `docs/konzepte/erledigt/` und wird nicht mehr fortgeschrieben (Rahmenplan
R62). Innerhalb von Claude Code gilt:

- Die Aufgabe ist in Arbeitspakete gegliedert; **eines nach dem anderen**.
- Nach jedem Arbeitspaket: Konzeptdokument fortschreiben — was ist erledigt,
  welche Probleme sind aufgetreten, wie wurden sie gelöst, welche Entscheidungen
  sind dabei gefallen. Dazu ein Prüfstand: was wurde geprüft und wie, was steht
  noch aus und auf welchem Weg. **Ein Statusblock am Kopf des Konzepts** sagt,
  welches Paket in Arbeit ist, welche erledigt sind und wo es hakt; danach
  wird der Arbeitszweig **gepusht**, damit andere Instanzen den Stand sehen
  (Abschnitt 8).
- Erst dann zum nächsten Paket.
- **Nach der Freigabe des Abschlusses:** Erledigt-Zeile in
  `docs/Rahmenplan.md` Abschnitt 8 — **eine Tabellenzeile** (Kennung,
  Versionen, Datum · PR, letzter Commit des Konzepts, Prüfdokument, Kern;
  E-SD-10), die Prüfzahlen stehen im Prüfprotokoll des Konzepts —, Reste nach Abschnitt 6,
  der Backlog in die Kopfzeilen (`gehört zu`), eine Verlaufszeile in
  `docs/Rahmenplan-Verlauf.md` — und **das Konzept wird gelöscht**, die
  Fahrplanzeile geht mit; die Git-Historie behält es. **Das Prüfdokument geht
  in der Prüfliste auf** (seit PU-08, E-PU-09): Seine offenen Punkte wandern,
  Doppelungen gestrichen, nach Bereich in `docs/konzepte/Pruefliste.md`, die
  Datei wird gelöscht, die Zeile in Rahmenplan 6.1 verweist auf die
  Prüfliste. *(Bis PU-08 blieb jedes Prüfdokument stehen, bis seine Liste
  abgehakt war — am 01.11.2026 lagen dreizehn nebeneinander, F-PU-03.)* Wer ein
  Konzept löscht, ohne die Erledigt-Zeile zu schreiben, hat die Phase nicht
  abgeschlossen.
- **Am Ende der Phase ein Prüfdokument** — eine eigene Datei neben dem
  Konzept, nicht ein Abschnitt darin. Das Prüfprotokoll im Konzept beantwortet
  „ist es belegt?“; das Prüfdokument beantwortet „was muss **ich** noch tun?“.
  **Es ist eine Prüfliste und nichts sonst** (seit PU-07, E-PU-08), in
  dieser Reihenfolge: (1) **was nicht geprüft werden konnte und warum** —
  zuerst; (2) die **Grenzen der benutzten Prüfmittel**; (3) die
  **Handprüfliste**, höchstens **20 Punkte**, je Punkt der konkrete
  Bedienweg, das erwartete Ergebnis und **woran ein Scheitern zu erkennen
  ist**. Was maschinell gemessen wurde, steht mit Mittel und Zahl im
  **Prüfprotokoll des Konzepts** und im **Prüfbericht des Commits**, nicht
  hier. *(Bis PU-07 trug das Prüfdokument auch die maschinellen Zahlen und
  das, was im Browser geprüft wurde — die Hälfte des Textes stand dann
  zweimal.)*
  Zwei Regeln dabei: **Eine Prüfung ohne Zahl ist keine Prüfung**
  („39 447 Elementmessungen, keine Abweichung“ statt „unverändert“), und
  **was nicht geprüft werden konnte, wird gesagt, nicht weggelassen** — an den
  Anfang, nicht in eine Fußnote.
- **Benennung.** Jedes Konzept führt ein Kürzel; daraus leiten sich alle
  Nummern ab: `XX-NN Schlagwort` für Arbeitspakete, `XX-MN` für Meilensteine
  der Betreiberin, `E-XX-NN` für Entscheidungen, `F-XX-NN` für **Befunde**,
  `Q-XX-NN` für **Fragen an die Betreiberin**, `P-XX-NN` für Prüfpunkte.
  Nummern sind **zweistellig** und werden **nie wiederverwendet**; die
  Commit-Nachricht beginnt mit dem Paket (`PK-03: …`). **`F` und `Q` waren
  bis zum 21.09.2026 ein Kürzel** („Befunde und offene Fragen") — wer eine
  ältere Quelle liest, findet Fragen dort als `F-…`. Die Tabelle steht in
  `docs/Pruefablauf.md` 7.

**Modellwahl:** Standard für die Umsetzung ist **Opus**, ohne Nachfrage.
Sieht das Konzept für einen Schritt ausdrücklich **Fable** vor, vor Beginn
dieses Schritts darauf hinweisen und **pausieren**, bis das Modell
umgestellt oder anders entschieden ist.

**Fächerung auf Unter-Agenten (Ultracode):** Ein Konzept legt **je
Arbeitspaket** fest, was auf Agenten gefächert wird und was seriell bleibt —
eine Zeile, gebaut wie die Modellwahl darüber. Ohne diese Zeile wird nicht
gefächert; ein Workflow wird nie nebenbei aufgemacht, weil er zweistellig
viele Agenten und entsprechend Credits verbraucht. Beschlossen am 22.09.2026
(Schritt 15, E-ZE-25); Schritt 15 selbst fährt noch ohne die Zeile und
berichtet die Fächerung hinterher im Paketbericht.

Zwei Dinge lassen sich in diesem Projekt **nicht** fächern, und das ist keine
Vorsicht, sondern eine Eigenschaft der Anlage:

- **Prüfarbeit.** Es gibt eine lokale Installation und einen Demo-Bestand.
  Zwei Agenten, die gleichzeitig Proben fahren, messen einander — und der
  Bilderlauf schreibt in einen Ausgabeordner, nicht in zwei.
- **Erzählender Text.** `docs/CHANGELOG.md` und das Konzept haben einen Ton (Abschnitt 2). Drei Agenten schreiben drei.

Gut gefächert sind dagegen die **Messung** (lesend, ohne Nebenwirkung) und der
**Umbau getrennter Dateien**. Fassen zwei Teilaufgaben dieselbe Datei an,
bleiben sie seriell; sonst überschreiben sie sich gegenseitig.

## 8. Commits

Ein Commit je abgeschlossenem Arbeitspaket, deutsche Nachricht. Die Historie
nennt bislang nur die Version (`web v7.0.2`); besser ist Version **und** ein
Satz zur Sache — bei einem Konzept beginnt sie mit dem Paket (Abschnitt 7).
**Der Arbeitszweig wird nach jedem Arbeitspaket gepusht** (Rahmenplan K7,
R62) — das deployt nichts, solange es nicht `main` ist, und andere Instanzen
sehen Stand und laufendes Paket.

**Vor dem letzten Prüfstand und vor dem Öffnen eines PR wird `main`
hereingeholt** (BetreiberIn, 16.11.2026; `docs/Pruefablauf.md` 5.3a): erst
`git fetch origin main`, liegt `main` vorn, mergen und Konflikte lösen,
dann messen; vor dem Öffnen noch einmal nachsehen. Ein PR, der mit Konflikt
aufgeht, kostet einen zweiten vollen Lauf.

**Eine Instanz mergt nie.** Sie öffnet am Ende der Phase einen Pull Request;
die Betreiberin mergt ihn. Auf `main` kommt eine Phase einmal, am Ende, nach
ausdrücklicher Bestätigung — und ein Push dorthin ist seit dem 21.09.2026
ohnehin gesperrt (Zweigschutz, `docs/Pruefablauf.md` 2.3). Das gilt auch für
den Weg über ein Werkzeug: `mcp__github__merge_pull_request` und
`mcp__github__enable_pr_auto_merge` stehen in der Deny-Liste von
`.claude/settings.json`, seit R17-19 auch `mcp__github__push_files` (ein
Schreiben an Git und am Zweigschutz-Bericht vorbei) und
`mcp__github__actions_run_trigger` (eine Instanz startet keinen Lauf — einen
Staging- oder App-Probelauf startet die Betreiberin, F-R17-14), seit KA-01
`mcp__github__create_or_update_file` und `mcp__github__delete_file` (derselbe
Nachbarweg über die Contents-Schnittstelle, F-KA-15). Der Grund ist gemessen (F-PK-01): Die
GitHub-Werkzeuge handeln unter der Identität der Betreiberin, und ein Ruleset
kann sie deshalb nicht von ihr unterscheiden — ein Merge über die
Schnittstelle ging durch. **Wer die Deny-Liste ändert, hebt diesen Riegel
auf**; das fällt im Pull Request auf, weil die Datei dann in der Berührung
steht.

**Einen eigenen Pull Request beobachtet die Instanz, ohne zu fragen**
(BetreiberIn, 10.11.2026): Gleich nach dem Öffnen abonniert sie seine
Aktivität (`subscribe_pr_activity`) und reagiert auf Kommentare, Reviews und
einen roten Lauf nach den Regeln, die das Abonnement mitbringt. Nach dem Merge
oder Schließen meldet sie sich ab. Beobachten heißt nicht mergen: Das bleibt
bei der BetreiberIn, und ein Kommentar auf GitHub ist kein Auftrag, der diese
Datei aufhebt.

Nicht committen: `config.php`, Build-Ausgaben der Uhr (`watch/bin/`,
`*.prg`), Sicherungen.

## 9. Pflegepflichten

Beschlossen in P3 (E-P3-06). Abschnitt 2 sagt, **was** bei jeder Änderung
mitläuft; dieser Abschnitt sagt, **wohin** es gehört.

Wer etwas ändert, pflegt das zugehörige Dokument im selben Paket nach —
nicht später, nicht „in P6":

- **Gestaltung** (Stylesheet, Bausteine in `ui.php`, Symbole, Token,
  Schwellen): `docs/Design.md`. Ein neuer Baustein oder eine neue
  Darstellung entsteht nur nach ausdrücklicher Freigabe mit Mockup; bis
  dahin werden vorhandene Bausteine verwendet.
- **Sicherung und Import** (`backup_*`, `adminbackup_*`, `import*`,
  Formate): `docs/Backup-Format.md`, `docs/Technik.md`; der Werdegang liegt
  in `docs/konzepte/erledigt/Konzept-S1-Sicherung-Import.md` und
  `…/Konzept-S2-Mengen-Spuren-Sicherung.md` (Protokoll, nicht mehr
  fortgeschrieben).
- **Begriffe und Texte:** Handbuch an der betroffenen Stelle nachziehen.
  Die Textprobe **von Hand zu fahren ist seit PK-04/1c nicht mehr nötig** —
  sie läuft im Tor und meldet nur **neue** Treffer (E-PK-08).
- **Fremdbestandteile** (Bibliotheken, Schriften, Symbole, Dienste):
  `docs/Lizenzen.md`.
- **Android-App** (`android/`): `android/LIESMICH.md` (Bauanleitung,
  Entscheidungen, Prüfstand), `docs/Technik.md` 6 (wie es zusammenhängt),
  `docs/Lizenzen.md` 6a (Fremdbestandteile — die Liste selbst steht in
  `android/gradle/libs.versions.toml`), `tools/uhr-pruefstand/geraete.md` (Wear-Teil).
- **Steuerungsdokumente** (`docs/Rahmenplan.md`, `Rahmenplan-Verlauf.md`,
  `Backlog.md`, `Backlog-Erledigt.md`): Was hinein gehört, sagt Rahmenplan 9
  und der Kopf jeder Datei; die Form misst `tools/steuerung/` (Decken in
  `decken.py`, Kopfzeilen in `uebersicht.py`) in Stufe 1. Die Archive
  `Rahmenplan-Archiv.md` und `Rahmenplan-Archiv-2.md` werden nicht
  fortgeschrieben.
- **Prüfmittel:** welches Mittel welche Berührung beantwortet, steht in
  `docs/Pruefablauf.md` — dort und nur dort. Hier stand bis PK-01 eine
  zweite, kürzere Liste; sie nannte den Stilvergleich als „ab P4 wieder",
  und P4 ist mit O12 vorbei.

**Stand der Umsetzung:** erledigt mit O12. `docs/Design.md` und
`docs/Lizenzen.md` stehen; `docs/Branding.md` ist damit abgelöst und aus dem
Repositorium entfernt. Was daraus noch galt, ist übernommen — die drei offenen
Punkte B1 bis B3 sind in P3 erledigt worden und in `Design.md` als solche
vermerkt.
