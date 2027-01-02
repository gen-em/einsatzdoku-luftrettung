# Prüfablauf — jede Prüfung einmal, an ihrer Stelle

*Arbeitsumgebung: `Sandbox-Setup.md` · Architektur und Betrieb: `Technik.md` · Arbeitsanweisung: `CLAUDE.md`.*

Dieses Dokument sagt, **wo** eine Prüfung läuft, **wann** sie läuft und **wer** sie fährt. Es ist die eine Stelle dafür;
`CLAUDE.md` 6 nennt nur die Grundsätze.

---

## 1. Die acht Grundsätze

1. **Jede Prüfung hat genau eine Stelle.** Sie steht hier, nicht in einem Kommentar und nicht im Gedächtnis.
2. **Arbeit in der Arbeitsumgebung, Riegel in der Kette.** Was Minuten kostet und Fehler *findet*, läuft örtlich. Was
   Sekunden kostet und Fehler *aufhält*, läuft im Tor. Die Anlage misst nur, was nur die Anlage zeigen kann.
3. **Zweimal nur die Gegenlesung.** Das Tor wiederholt die billigen Riegel und hält sie gegen den Prüfbericht. Sonst
   wird nichts zweimal gemessen.
4. **Der Umfang folgt der Änderung, nicht dem Kalender** (3).
5. **Ein Prüfmittel braucht einen Fehler.** Jedes Werkzeug nennt in einer Zeile „Anlass: Nr. …", welchen Fehler es
   gefangen hat oder hätte fangen müssen (6.1). Ohne sie ist Stufe 1 rot.
6. **Geschichte steht im Commit, nicht im Werkzeug.**
7. **Kein stilles Überspringen, keine grüne Zahl ohne Gegenstand.** Ein Prüfschritt, der nicht laufen kann, bricht ab.
   Eine Zahl belegt erst etwas, wenn sie benennt, was sie gezählt hat (6.5). Die eine Auslassung, die kein Überspringen
   ist, steht in 2.3: Auf `main` verweist Stufe 1 auf einen grünen PR-Lauf über denselben Baum, mit Lauf und Commit.
8. **Jede Browserprobe läuft in drei Engines, wo sie sich unterscheiden können:** Chromium immer; Firefox und WebKit
   dazu beim vollen Lauf (3) und ab `neben`, wenn `server/assets/style.css` oder `server/ui.php` berührt ist. Stufe 2
   misst immer dreifach. Fehlt eine verlangte Engine, ist die Probe rot. Was nur Chromium kann (CPU-Drossel, virtueller
   Passkey-Authenticator, beides über CDP), steht mit Grund im Register `tools/pruefstand/motoren.md`. WebKit ist nicht
   Safari; ein echter Safari bleibt Handprüfung.

---

## 2. Die fünf Stationen

| Station | Wann | Wer | Was dort geprüft wird | Dauer |
|---|---|---|---|---|
| **A Arbeit** | während der Entwicklung | die Instanz in der Arbeitsumgebung | Browser, Emulator, Uhr-Simulator, die Proben, die zur Änderung gehören | nach Bedarf |
| **B Prüfstand** | vor dem Pull Request, **ein Befehl** | dieselbe Instanz | örtliche Installation, Referenzbestand, die Proben der Stufe, Bau der Apps (unsigniert), die billigen Riegel. Ergebnis ist der **Prüfbericht** (5) | klein rund 5 min; neben je nach Berührung; voll rund 2½ h |
| **C Tor** | beim Pull Request und auf `main` | GitHub | die billigen Riegel als Gegenlesung, Schemaprobe gegen MySQL 8.4.0 und MariaDB 10.6, Bericht passt zu Baum und Berührung. **Rot in `Stufe 1` heißt kein Merge** | 1 bis 2 min |
| **D Staging** | nach dem Merge | GitHub, danach die Arbeitsumgebung | Auslieferung, dann Antwortprobe, Punktdateien, ein Kreislauf `edbak`, Rückwegprobe; danach die Handprüfungen (2.4) | unter 10 min |
| **E Produktiv** | beim Tag, nach Freigabe | GitHub | dieselbe Auslieferung, Backup-Tor, Fassungsprüfung, Integritätswache; App-Tags bauen und signieren einmal | `Technik.md` 16 |

### 2.1 Station A — Arbeit

Hier wird der Fehler **gefunden**: der Browser, der Emulator, der Uhr-Simulator, die Probe des Endpunkts, den die
Änderung anfasst (`Sandbox-Setup.md`).

- **Der Weg im Browser:** Seite öffnen, **Konsole lesen**, den Weg durchklicken, den die Änderung betrifft, und die
  Seiten mitprüfen, die denselben Baustein benutzen.
- **Was nicht gemessen werden konnte, wird gesagt**, nicht als erledigt gemeldet, und steht im Prüfdokument am
  **Anfang**. Die Form des Prüfdokuments steht in `CLAUDE.md` 7; nach dem Merge geht es in
  `docs/konzepte/Pruefliste.md` auf.

### 2.2 Station B — der Prüfstand

**Ein Befehl vor dem Pull Request**, `bash tools/pruefstand/pruefen.sh`. Er bestimmt Stufe und Umfang (3), fährt die
örtliche Installation hoch, läuft die Proben, die zur Berührung gehören (4), und erzeugt den Prüfbericht (5). Vorher
erzeugt er die Tabellen in `Design.md` und in Abschnitt 4 neu; die Änderung gehört in den Commit.

Vier Ergebnisse gibt es:

| Ergebnis | heißt |
|---|---|
| grün | gemessen, kein Befund |
| rot | gemessen, Befund; rc 1 |
| *nicht gemessen* | es fehlt etwas (Android-SDK, `CIQ_GERAETE_URL`, Modul `plattform`, ein Umgebungswert). Steht mit Grund im Lauf und als `nicht-gemessen` im Bericht, und das Tor liest es als rot |
| `hinweis` | gemessen, gemeldet, hält nicht auf: eine Probe mit `"hinweis": true`, die rot endet, oder eine grüne, die Zeilen mit `HINWEIS: ` schreibt |

Station B ist die geprüfte Partei. Ihr Bericht ist ein **Nachweis**, kein Riegel (5.2).

### 2.3 Station C — das Tor

Beim Pull Request, auf `main` und beim Handlauf. Ein Push auf einen Arbeitszweig löst keine Prüfung aus.

**Der Riegel ist der Zweigschutz.** Zwei Rulesets auf `main`: „Main Protect" (Pull-Request-Pflicht, Pflichtprüfung
`Stufe 1` mit „Require branches to be up to date before merging", kein Force-Push, kein Löschen, Bypass leer) und „Main
Merge-Recht" (Bypass nur die BetreiberIn, nur über Pull Requests). Der Zweigschutz nennt den Job `Stufe 1` beim Namen;
ein umbenannter Job hängt die Pflichtprüfung still ab.

**Der Zweigschutz allein reicht nicht:** Die GitHub-Werkzeuge in Claude Code sprechen mit dem Anschluss der BetreiberIn
und handeln als sie, und ein Ruleset kann beide nicht unterscheiden. Deshalb drei Lagen:

1. **Das Ruleset**, gegen Git und jede fremde Anwendung.
2. **Die Deny-Liste in `.claude/settings.json`**: Mergen, Auto-Merge, Schreiben an Git vorbei und das Starten von Läufen.
3. **Der Satz in `CLAUDE.md` 8:** Eine Instanz mergt nie.

Eine Deny-Regel nimmt das Werkzeug ganz aus dem Zusammenhang. **Gemessen wird also die Abwesenheit**, mit Gegenprobe an
einem anderen Werkzeug desselben Anschlusses. Zwei Wege bleiben offen: Ein Eintrag **mit Klammern** wird beim Laden
still übersprungen, und `.claude/settings.local.json` steht über der geteilten Datei. Wer die versionierte Liste ändert,
hebt Lage 2 auf; das fällt im Pull Request auf.

**Der Arbeitslauf `pruefung.yml`** hat drei Jobs: `Schon gemessen?`, `Stufe 1` und `Schema gegen …`. Der erste sagt auf
einem PR „messen"; beim Push auf `main` sucht er den grünen PR-Lauf mit demselben Baum (`tools/kette/baumsuche.py`) und
lässt die anderen beiden dann aus, mit Verweis auf Lauf, Commit und Zeitpunkt.

### 2.4 Station D — Staging

Nach dem Merge, auf `main`. Die Auslieferung steht in `Technik.md` 16. Danach misst der Job „Prüfung Stufe 2", was nur
die echte Anlage beantwortet: ob `login.php` wie eine eingerichtete Installation antwortet, ob Punktdateien gesperrt und
`.well-known` offen ist, ob **ein** Kreislauf `edbak` durchläuft und ob die Anlage die Signatur des Rückwegs prüft.
Kreislauf und Rückwegprobe laufen je Engine einmal. Playwright kommt aus der Sperrdatei
`tools/kette/stufe2-npm/package-lock.json` in der Fassung `PW_FASSUNG` von `tools/sandbox/aufbauen.sh`; nennen beide
Verschiedenes, ist der Schritt rot.

> **Staging belegt kein Plattformverhalten von Produktiv.** Es liegt bei einem anderen Hoster und auf MySQL 8.4,
> Produktiv auf MariaDB 10.11. Eine Zahl aus Station D gilt für Staging und sonst nirgends.

**Danach die Handprüfungen der Arbeitsumgebung.** Ist der Auslieferungslauf grün, arbeitet sie die Punkte der Prüfliste
ab, deren Spalte „Wer" **Claude** oder **beide** sagt (`docs/konzepte/Pruefliste.md`):

- mit ihrem **eigenen** BetreiberIn-Konto, nicht mit dem Prüfkonto der Kette; der Server nimmt keinen Code zweimal;
- erst, wenn der Lauf durch ist. Geweckt wird sie nur vom Merge ihres eigenen Pull Requests;
- bestandene Punkte löscht sie, gescheiterte werden Backlog-Punkte, beides in **einem** Pull Request je Durchgang; die
  BetreiberIn bekommt die Liste dessen, was nur sie prüfen kann;
- sie ändert Testdaten und eigene Testkonten; Serverschlüssel, Wartung und Servereinstellungen nur, wo ein Punkt genau
  das verlangt, und stellt danach den Ausgangszustand her;
- am Ende räumt sie auf: `python3 tools/sandbox/staging_konten.py --wirklich` löscht jedes Konto außer dem eigenen,
  `demo@…` und denen aus `NADOKU_STAGING_BEHALTEN`; ohne die Variable löscht es nichts. Sonst steht jede Mail an eine
  erfundene Adresse als Störung im Reiter System.

### 2.5 Station E — Produktiv

Beim Tag `web-vX.Y.Z`, nach der Pflichtfreigabe und dem Backup-Tor (`Technik.md` 16). Dazu gehören der Zeiger-Zweig
`produktion` und die Integritätswache, die gegen ihn vergleicht.

**Eine App** (Tag `android-vX.Y.Z` oder `uhr-vX.Y.Z`) wird **einmal** je Fassung gebaut und signiert, hinter derselben
Freigabe. Die Kette prüft dabei: grüne `Stufe 1` auf demselben Baum und Commit auf `main`, Tag gegen Fassung, Bau in
einem Job ohne Geheimnisse mit Gradle-Verifikation, Zertifikat, Paketname und `versionName` beider APKs, die abgelegte
Datei Byte für Byte gegen die gebaute; bei der Uhr die Prüfsumme des SDK. **Was sie nicht prüft:** ob die App
funktioniert. Das sind Station B und der Gerätetest.

---

## 3. Die drei Stufen des Prüfstands

Die Stufe folgt der Versionsstufe in `server/version.php` im Unterschied gegen `main` und der Berührung. Der Befehl
bestimmt sie selbst und **sagt sie**; `--stufe` überschreibt und steht im Bericht. Ist die Fassung in einem der beiden
Stände nicht lesbar, ist das rot.

| Stufe | Auslöser | Umfang |
|---|---|---|
| **klein** | Korrekturstufe `a.a.Y`, oder kein Versionssprung | billige Riegel; je berührter Datei die zugeordneten Proben (4); Bilderlauf der berührten Seiten in drei Breiten; Bedienprobe, wenn ihr Muster greift |
| **neben** | Nebenstufe `a.X.a` | alle Proben gegen die örtliche Installation, beide Kreisläufe; Bilderlauf und Bedienprobe über ihre Muster, der Bilderlauf in fünf Breiten (390, 768, 1024, 1200, 1600); Handy- und Uhr-Bau, wenn berührt |
| **haupt** | Hauptstufe `X.a.a`, **eine neue Migration** oder `--stufe haupt` | wie neben, voll, dazu Plattformmatrix, beide Backup-Wege auf MySQL 8.4.0, Messstand (Chromium allein), Anteil- und Verbindungsprobe |

**Schmal oder voll.** Neben der Stufe bestimmt der Befehl den **Umfang**: **voll** in jeder Hauptstufe, in `neben`, wenn
die Nebennummer zwischen `main` und dem Zweig eine durch 10 teilbare Zahl erreicht oder überschreitet (23.9 → 23.10 und
23.9 → 23.11, nicht 23.10 → 23.11), und mit `--voll` jederzeit; sonst **schmal**. Voll heißt: alle Seiten in zehn
Breiten, alle Wege der Bedienprobe, drei Engines. Welche Proben laufen, folgt auch dann der Berührung; jede Probe fährt
nur `--alles` (im Bericht `voll:alles`). Zehn Breiten und drei Engines gelten ab `neben` auch, wenn Stylesheet
oder `ui.php` berührt ist.

**Die Seitenwahl.** Eine Seite aus `tools/screenshots/seiten.json` gilt als berührt, wenn ihre eigene Datei berührt ist.
Jede andere Datei, die den Bilderlauf auslöst (Bibliothek, Skript, Endpunkt, `ui.php`, Stylesheet), gilt als geteilt und
bringt alle Seiten. `server/version.php` löst nichts aus. Die Bedienprobe fährt alle Wege, wenn sie läuft.

**Die dunkle Darstellung** misst `bilderlauf-dunkel`: alle Seiten in drei Breiten, nur in Chromium, und jeden Text gegen
seine Fläche. Er läuft beim vollen Lauf; sonst sieht die Barrierefreiheitsprobe eine Auswahl der Seiten dunkel.

**Die Plattformmatrix** gibt es, weil eine Abfrage auf MySQL 8.4 scheitern und auf MariaDB laufen kann. Gebaut sind die
Schemaprobe gegen vier Datenbanken und, auf MySQL 8.4.0, das Komplett-Backup samt Rückspielung und der Kreislauf `edbak`
(`tools/sandbox/backup84.sh`). **Nicht gebaut** sind PHP 8.3.33 als zweite Fassung, der Kreislauf gegen die übrigen
Datenbanken und der Uhr-Prüfstand Stufe II (Backlog Nr. 300); bis dahin fährt ein Paket in `haupt` die Teile, die es
berühren, von Hand (`hochfahren.sh --php 8.3`) und nennt im Prüfdokument, was fehlt.

---

## 4. Berührung → Probe

`tools/pruefstand/pruefablauf.json` ist die eine Zuordnung von der berührten Datei zur Probe: je Muster auf Dateipfade
die Werkzeuge und die Stufe, ab der sie laufen. Die Tabelle wird **daraus erzeugt**.

- **`tools/kettenaufrufe/` liest dieselbe Datei mit** und hält jeden Aufruf gegen die Schnittstelle seines Werkzeugs.
- **Eine Probe kann eine andere voraussetzen** (`nach`): Der Prüfstand zieht die genannte mit in den Lauf und stellt sie
  davor.
- **Der Demo-Reset trifft keine Probe** (`"demo": true`): Er spielt den Demo-Bestand neu ein, und die Einsätze bekommen
  neue Kennungen. Der Prüfstand schiebt vor jedem Engine-Lauf einer solchen Probe die Marke des letzten Resets auf
  „jetzt" und stellt sie am Ende zurück. Das Feld trägt, wer das Demo-Konto anmeldet oder Demo-Daten über ihre Kennungen
  liest.
- **Der Prüfstand meldet, wenn eine Datei unter `server/` kein Muster trifft.**
- **Außerhalb von `server/`, `android/` und `watch/` gilt dazu `zuordnung`**, je Datei statt je Muster. Vier Klassen,
  gelesen in dieser Reihenfolge: `folgenlos` löst keine Probe aus; an `voll` kann jede Probe hängen; `proben` nennt die
  Proben, die die Datei lesen, und der Prüfstand fährt sie in jeder Stufe; **ohne Eintrag** zählt eine Datei wie `voll`.
  Wer eine Datei anlegt, trägt sie ein; `auswahl.py --abdeckung` nennt jede, die fehlt. Ist eine Datei der Klasse `voll`
  berührt, sagt der Lauf, dass sie erst ein Lauf mit `--alles` ganz misst.

<!-- ERZEUGT von tools/pruefstand/bericht.py erzeugen-doku — nicht von Hand ändern. -->

| Berührung | ab Stufe | Proben | Anlass |
|---|---|---|---|
| `server/**` | klein | — (nur die Riegel) | Auffangmuster: Jede Datei unter server/ laeuft durch die billigen Riegel. Sie traegt KEINE eigene Probe -- wer hier landet und sonst nirgends, hat keine zugeordnete Probe, und der Pruefstand sagt das. |
| `server/**`, `docs/Design.md`, `docs/Pruefablauf.md`, `tools/erzeugen/design.py`, `tools/pruefstand/**` | klein | `erzeugen` | F-PU-01 (PU-06): Was die vier Tabellen in Design.md (Stylesheet, ui.php, Symbole und ihre Verwendung unter server/) oder die Tabelle in Pruefablauf.md 4 (pruefablauf.json, bericht.py) speist, erzeugt sie vor dem Riegel neu. |
| `server/spur_lib.php`, `server/tag_spuren.php`, `server/api/backup_spuren*.php` | klein | `spurprobe`, `containerprobe` | int gegen float (S2) |
| `server/ingest.php`, `server/validate_lib.php` | klein | `ingestprobe` | stiller Datenverlust bei "ok" |
| `server/jobs_lib.php`, `server/jobs.php` | klein | `jobprobe`, `jobregister` | Huckepack 18 s; Nr. 208 |
| `server/backup_lib.php`, `server/adminbackup_*.php`, `server/import*.php` | klein | `wiederherstellung`, `containerprobe`, `kreislauf-edbak` | Nr. 31, 33, 34, 35 |
| `server/komplett_lib.php`, `server/admin_komplettsicherung.php`, `server/wiederherstellen.php` | klein | `komplettprobe` | count(null), F-S10-AP4-02; admin_komplettsicherung.php seit R4-11 (Nr. 250, F-R4-38): der Klickweg der Probe geht ueber diese Seite; wiederherstellen.php seit R17-23 (F-R17-33): Teil 8a prueft, dass die Seite komp_dump_eigen() fragt |
| `server/assets/gpx.js`, `server/api/gpx_import.php`, `server/tag_spuren.php`, `server/*export*.php`, `server/assets/export.js`, `server/einsatz.php` | klein | `gpxprobe` | Nr. 130; Nr. 43 (seit S11-05d baut und liest der Browser GPX) |
| `server/geraete_lib.php`, `server/pair.php`, `server/geraete*.php`, `server/kopplung_lib.php`, `tools/proben/kopplung/**` | klein | `geraeteprobe`, `kopplungsprobe` | Edge, das sich "uhr" nennt; Nr. 178, 180; seit KA-06c auch kopplung_lib.php und die Probe selbst (F-KA-114: der Prüfstand wählte die Kopplungsprobe bei geänderter Bibliothek nicht aus) |
| `server/mail_lib.php`, `server/email_lib.php`, `server/ankuendigung_lib.php`, `server/smtp.php` | klein | `mailprobe` | smtp_letzter_fehler(); Rundmail Nr. 296 |
| `server/auth_guard.php`, `server/db.php`, `server/admin_*.php`, `server/betrieb_*.php`, `server/api/rechtstext_vorschau.php`, `docs/Technik.md`, `server/zeitraum.php` | klein | `rollenprobe` | Nr. 286, Nr. 149 |
| `server/login.php`, `server/auth_guard.php`, `server/totp_lib.php`, `server/zweitfaktor.php`, `server/zweitfaktor_teile.php`, `server/codeblatt.php`, `server/status_lib.php`, `server/demo_lib.php`, `server/pw_handling.php`, `server/einstellungen.php`, `server/betrieb_schluesselblatt.php`, `server/betrieb_server.php`, `server/zweitfaktor_notweg.php`, `server/nachweis_lib.php`, `tools/zweitfaktor/**`, `tools/proben/zweitfaktor/**` | klein | `zweitfaktorprobe` | F-P5c-31 (Code vor der Sitzung), F-P5c-37 (kein Code gilt zweimal), E-P5c-54 (Demo-Reset); seit SR-02 auch das Vergessen gemerkter Geraete beim Passwortwechsel (einstellungen.php) und -reset (pw_handling.php), E-SR-07; seit SR-07 der frische Code am Schluesselblatt und an den Schluesselgriffen (Teil 5c, E-SR-20); seit SR-09 Passkeys an Anmeldung und Bestaetigung (Teil 5d, E-SR-32); seit SR-04 der Notzugang der einzigen BetreiberIn mit seiner Nachweisdatei (Teil 8, Nr. 249); seit Nr. 460 auch die eigene Probe (tools/proben/zweitfaktor/**) |
| `server/rueckweg_lib.php`, `server/status_lib.php`, `server/vendor/phpseclib3/**`, `server/api/rueckweg_anlegen.php`, `server/assets/rueckweg.js`, `server/login.php`, `server/zweitfaktor.php`, `tools/proben/rueckweg/**`, `tools/bedienprobe/wege/einstellungen_profil_rueckweg.mjs` | klein | `rueckwegprobe`, `rollenprobe`, `bedienprobe` | Nr. 319 (F-P5c-106: Rueckweg pruefte gegen einen Wert aus der Datenbank), Konzept RW E-RW-03, -11, -12 |
| `server/protokoll_lib.php`, `server/protokoll_archiv_lib.php`, `server/zip_lib.php`, `server/admin_protokoll.php`, `server/systemmeldung_lib.php` | klein | `protokollprobe`, `versandprobe` | F-P5c-18, F-P5c-19; versandprobe Teil 13 für die Archive auf dem Ziel (E-P5c-39); protokollprobe Teil 7 für das Fehlerprotokoll (Nr. 248) |
| `server/sicherungsziel_lib.php`, `server/admin_sicherungsziele.php`, `server/sicherungsziele_teile.php` | klein | `versandprobe` | halb englische Meldungen |
| `server/ratelimit_lib.php`, `server/login.php`, `server/auth_guard.php`, `server/zweitfaktor_notweg.php`, `server/api/schluesselblatt_pruefen.php` | klein | `ratenprobe` | Stufe fiel nie zurueck |
| `server/registrieren.php`, `server/assets/pow.js`, `server/assets/pow-worker.js`, `tools/bedienprobe/wege/registrieren.mjs` | klein | `ratenprobe`, `browserprobe-csp`, `bedienprobe` | Nr. 228 (SR-08, E-SR-26): die Rechenaufgabe vor der Registrierung -- Faelle und Dauer in der Ratenprobe (Abschnitt 12), der Worker unter scharfer Richtlinie in der CSP-Browserprobe, Zeit bis zur Loesung und gesperrter Knopf im Bedienweg registrieren; F-SR-96 (Felder als Liste) |
| `server/wartung_lib.php`, `server/auth_guard.php`, `server/betrieb_updates.php` | klein | `wartungsprobe` | F-S8-P-04, Nr. 171; betrieb_updates.php seit R4-11 (Nr. 250, F-R4-38): die Probe schaltet ueber diese Seite |
| `server/api/health.php`, `server/speicher_lib.php` | klein | `ratenprobe`, `wartungsprobe` | E-P5c-17, -52 (Health, P5c/AP6): Token, Felder, Migration und Menge in der Ratenprobe, die Antwort aus dem Tor in der Wartungsprobe |
| `server/db.php`, `server/ingest.php`, `server/wartung_lib.php`, `tools/proben/verbindung/**` | klein | `verbindungsprobe` | Nr. 210. Seit Schritt 18 (SR-05, F-SR-08) auch ingest.php, wartung_lib.php und die Probe selbst: Sie misst das Gedraengel gleichzeitiger Uploads und lief bis dahin fuer eine Aenderung an ingest.php erst in haupt -- eine Korrektur am Deadlock haette die Probe, die ihn misst, nicht gefahren. |
| `server/serverkrypto_lib.php`, `server/auth_salt.php`, `server/assets/unlock.js`, `server/assets/crypto.js`, `server/login.php` | klein | `anteilprobe`, `containerprobe` | S10-Kern, F-S10-AP3-03; seit R17-20 auch login.php (Teil F der Anteilprobe: Anmeldung mit Pfeffer und ohne Anteil) |
| `server/*freigabe*.php`, `server/*schluessel*.php` | klein | `freigabeprobe` | F-S2-F |
| `server/sitzung_lib.php`, `server/session_lib.php`, `server/assets/keyguard.js` | klein | `fristprobe`, `abmelde-probe`, `sitzungshaertung` | R44; Nr. 22; Nr. 205 |
| `server/passkey_lib.php`, `server/api/passkey_anlegen.php`, `server/assets/passkey.js`, `server/vendor/phpseclib3/**`, `server/login.php`, `server/zweitfaktor.php`, `server/einstellungen.php`, `tools/proben/passkey/**`, `tools/bedienprobe/wege/einstellungen_profil_passkey.mjs` | klein | `passkeyprobe`, `zweitfaktorprobe`, `rollenprobe`, `bedienprobe` | Nr. 350 (Schritt 18, SR-09): Passkeys ohne WebAuthn-Bibliothek -- ein eigener CBOR-Leser und eine eigene Pruefung beider Zeremonien (E-SR-30, -36); die Gegenlesung H-SR-08 fand 41 Befunde, die die Probe bis dahin nicht sah (F-SR-43). |
| `server/sitzung_lib.php`, `server/session_lib.php`, `server/auth_guard.php`, `server/login.php`, `server/notfallblatt.php` | klein | `sitzungsprobe` | Nr. 242 (Schritt 18, SR-01): die Sitzungsdatei allein war die Anmeldung. notfallblatt.php, weil die Probe an ihm die lesenden Seiten misst (F-SR-15). |
| `server/serverkrypto_lib.php`, `server/schluesselwechsel_lib.php`, `server/komplett_lib.php`, `server/adminbackup_lib.php`, `server/protokoll_archiv_lib.php`, `server/sicherungsziel_lib.php`, `server/totp_lib.php`, `server/einstieg_lib.php`, `server/jobs_lib.php`, `server/betrieb_server.php`, `server/betrieb_schluesselblatt.php`, `server/admin_sicherungen.php`, `tools/proben/schluesselwechsel/**`, `tools/proben/anteil/**`, `tools/bedienprobe/wege/betrieb_server.mjs` | klein | `schluesselwechselprobe`, `anteilprobe`, `bedienprobe` | Nr. 247 (Schritt 18, SR-03): Es gab keinen Wechsel des Serverschluessels -- wer server_key von Hand aenderte, machte alles Versiegelte stumm. Die Pfade sind die sechs Versiegler (F-SR-01), der Job, die Blatt-Marke (Nr. 233, E-SR-11: dafuer die Anteilprobe mit Teil E) und die Seite von Nr. 344. Die Bedienprobe faehrt den Wechsel im Browser (betrieb-server-schluesselwechsel) und misst das Blatt auf einer A4-Seite (E-SR-60). |
| `tools/sandbox/konfig_stellen.php` | klein | `anteilprobe`, `ratenprobe`, `schluesselwechselprobe`, `passkeyprobe`, `komplettprobe`, `wiederherstellung`, `zweitfaktorprobe`, `versandprobe`, `bedienprobe` | Nr. 460 (Schritt PR): Der gemeinsame Rueckweg der Proben, die config.php umstellen -- wer ihn aendert, faehrt die Proben, die ihn gehen. Nr. 403 lag hier: Er wartete nicht auf den Webserver. |
| `server/kopfzeilen_lib.php` | klein | `cspprobe`, `browserprobe-csp` | 15.09.: Meldeweg tot |
| `server/schema.sql`, `server/migration_lib.php`, `server/update.php` | klein | `migrationsregister`, `schemaprobe` | Nr. 238; Hausregel dreimal vergessen |
| `server/spur_lib.php`, `tools/schemaprobe/**` | klein | `schemaprobe` | Nr. 458 -- eine Abfrage, die nur MySQL mit ONLY_FULL_GROUP_BY und echt vorbereiteten Anweisungen ablehnt (Schemaprobe, Fall 8) |
| `server/install.php`, `server/plattform_lib.php` | klein | `installweiche` | PP-1 |
| `docs/rechtstexte/*.md`, `server/nutzungsbedingungen.php`, `server/avv.php`, `server/datenschutz.php` | klein | `rechtstexte` | P3/O10 |
| `server/assets/style.css`, `tools/stilvergleich/**` | klein | `stilvergleich`, `bilderlauf`, `kontraste`, `barrierefreiheit` | P0/A3 |
| `server/*.php`, `server/assets/*.js` | klein | `bilderlauf`, `bedienprobe`, `barrierefreiheit` | Nr. 185, 225; PS-2 |
| `tools/screenshots/aufnehmen.mjs`, `tools/screenshots/kacheln.mjs`, `tools/screenshots/seiten.json` | klein | `bilderlauf`, `bilderlauf-dunkel` | F-PU-08 (PU-04): Wer den Bilderlauf oder seine Seitenliste aendert, faehrt ihn. Bis dahin fuehrte keine Zeile von tools/screenshots/ zum Bilderlauf -- nur der Stilvergleich und der Riegel kettenaufrufe sahen die Datei. |
| `tools/bedienprobe/*.mjs`, `tools/bedienprobe/wege/**` | klein | `bedienprobe` | F-PU-08 (PU-04): Wer die Bedienprobe oder einen ihrer Wege aendert, faehrt sie. Bis dahin fuehrte nur wege/registrieren.mjs dorthin (Muster registrierung). Nicht tools/bedienprobe/**: ausgabe/bericht.* ist eingecheckt, und jeder Lauf haette den naechsten ausgeloest. |
| `tools/barrierefreiheit/**` | klein | `barrierefreiheit` | Nr. 524 (Schritt 26, MA-15): Wer die Probe, ihre Seitenliste oder die vendorierte Bibliothek aendert, faehrt sie. |
| `.github/workflows/*.yml`, `tools/**` | klein | `kettenaufrufe` | Nr. 217 |
| `android/**` | klein | `android-bau`, `android-kontraste`, `android-farbabgleich`, `android-bildmarken`, `android-stroeme` | E-PK-02 |
| `server/notfallblatt.php`, `server/codeblatt.php`, `server/assets/blatt-uebergabe.js`, `server/pw_handling.php`, `server/schluessel_teile.php`, `server/assets/rueckfrage.js`, `server/zweitfaktor_teile.php`, `tools/proben/notfallblatt/**`, `tools/referenzdatensatz/vergleich/pruefkonto.py` | klein | `notfallblattprobe` | Nr. 560 (F-KA-01: der Druck des Notfallblatts schickte den Schluessel an den Server; F-KA-36: das Codeblatt gab geschickte Werte wieder) |
| `server/kontopaar_lib.php`, `server/api/kontopaar.php`, `server/assets/kontopaar.js`, `server/assets/unlock.js`, `tools/proben/kontopaar/**` | klein | `kontopaarprobe` | Nr. 43 |
| `server/ingest.php`, `server/spur_lib.php`, `server/api/mission.php`, `server/api/day.php`, `tools/proben/huelle/geraetehuelle_lib.php`, `tools/proben/ortsdaten/**`, `tools/proben/huelle/geraet.php`, `tools/proben/huelle/geraet_cli.php`, `server/assets/umdatieren.js`, `server/diensttag_datum.php`, `server/einstellungen.php`, `server/admin_sicherungen.php`, `server/admin_user.php`, `server/api/import_commit.php` | klein | `ortsdatenprobe` | Nr. 43; seit Web 23.0.2 auch die Meldung beim Einspielen (Schritt 16, Nr. 387) |
| `server/api/wartungslauf.php`, `server/assets/wartungslauf.js`, `server/spur_lib.php`, `server/validate_lib.php`, `tools/proben/wartungslauf/**` | klein | `wartungslaufprobe` | Nr. 43 |
| `tools/proben/huelle/**`, `tools/uhr-pruefstand/krypto-probe/**`, `server/assets/crypto.js`, `server/assets/inhalt2.js`, `server/assets/huelle2.js`, `server/assets/standbuch.js`, `server/assets/ortsdaten.js` | klein | `huellenprobe`, `uhr-krypto` | Nr. 43 |
| `watch/**`, `tools/uhr-pruefstand/**` | klein | `uhr-stufe1`, `uhr-krypto`, `uhr-rundlauf`, `uhr-syncseite`, `uhr-sendeweg`, `uhr-rea` | E-PK-02 |
| `server/**` | neben | `ingestprobe`, `spurprobe`, `jobprobe`, `komplettprobe`, `wiederherstellung`, `gpxprobe`, `geraeteprobe`, `kopplungsprobe`, `mailprobe`, `versandprobe`, `ratenprobe`, `wartungsprobe`, `freigabeprobe`, `fristprobe`, `abmelde-probe`, `containerprobe`, `browserprobe-csp`, `kreislauf-csv`, `kreislauf-edbak`, `spaltenregister-wegprobe`, `protokollprobe`, `rollenprobe`, `zweitfaktorprobe`, `rueckwegprobe`, `sitzungsprobe`, `passkeyprobe`, `schluesselwechselprobe`, `notfallblattprobe` | Pruefablauf.md 3, Zeile neben: alle Proben gegen die oertliche Installation, beide Kreislaeufe, Bilderlauf aller Seiten in zehn Breiten (acht bis R4-08), Bedienprobe. Bis PK-05 gab es dieses Muster nicht -- eine Nebenstufe mass dasselbe wie eine Korrekturstufe (F-P5c-49, E-P5c-32). protokollprobe und rollenprobe kamen mit P5c/AP2 und fehlten hier bis AP3 (F-P5c-90). zweitfaktorprobe kam mit P5c/AP5 und steht hier im selben Paket, rueckwegprobe ebenso mit RW-01, sitzungsprobe mit SR-01, passkeyprobe mit SR-09, schluesselwechselprobe mit SR-03. Bilderlauf und Bedienprobe stehen seit PU-04 nicht mehr hier: Sie laufen wie in klein nur ueber ihre eigenen Muster, beim vollen Lauf immer (E-PU-04, Q-PU-03). |
| `server/betrieb_statistik.php`, `server/statistik_lib.php` | klein | `messstand`, `bilderlauf` | Nr. 295 (Messstand-Schritt statistik: drei Reiter unter 1 s bei 5000 Einsätzen, EXPLAIN). Stand bis R4-04 am ENDE der Muster, weil die Reihenfolge der Proben entschied, wen der Demo-Reset traf (F-P5c-127); seit R4-04 schiebt der Pruefstand die Demo-Marke vor jeder Probe mit demo: true (Nr. 322), und die Stelle ist gleichgueltig. |
| `server/**` | haupt | `messstand`, `anteilprobe`, `verbindungsprobe`, `komplettprobe-mysql84`, `kreislauf-edbak-mysql84`, `schemaprobe` | F-S2-E; Nr. 267 -- der Export scheiterte nur auf MySQL 8.4 -- dazu, was Pruefablauf.md 3 erst der Hauptstufe gibt: Messstand, Anteil- und Verbindungsprobe (PK-05). Nr. 597, Nr. 300 (NL-03): beide Backup-Wege auch auf MySQL 8.4. |
| `docs/Rahmenplan*.md`, `docs/Backlog*.md`, `CLAUDE.md`, `tools/steuerung/**` | klein | `steuerung`, `nummern` | Nr. 177, 196, 199 (Konzept SD): die Decken der Steuerungsdokumente und die Kopfzeilen des Backlogs. Der Riegel laeuft ohnehin in jeder Stufe; das Muster benennt die Beruehrung. Nr. 339 (R4-03): eine neue Nummer, die ein anderer Zweig schon traegt -- nur oertlich, deshalb nur hier. Seit PU-05 (E-PU-06) laeuft steuerung nur noch hier, als hinweis; Stufe 1 faehrt sie nicht mehr. |
| `server/assets/style.css`, `server/assets/images/nadoku-*.png` | klein | `android-farbabgleich`, `android-bildmarken` | Nr. 334 (R4-04): Die App uebernimmt Farbwerte und Bildmarken aus dem Web (E-S4-22a). Wer sie dort aendert, erfaehrt hier, dass die App nachzieht -- ohne den Android-Bau, der dafuer nichts misst. |
| `tools/motor.mjs`, `tools/pruefstand/motoren.md`, `tools/zweitfaktor/totp.mjs` | klein | `gpxprobe`, `freigabeprobe`, `fristprobe`, `abmelde-probe`, `containerprobe`, `huellenprobe`, `kontopaarprobe`, `ortsdatenprobe`, `wartungslaufprobe`, `browserprobe-csp`, `bedienprobe`, `bilderlauf`, `stilvergleich`, `kreislauf-csv`, `kreislauf-edbak`, `rueckwegprobe`, `notfallblattprobe`, `barrierefreiheit` | Nr. 390 — die Engine-Wahl und das Register gelten fuer jede Browserprobe; wer sie aendert, faehrt alle Browserproben. tools/motor.mjs hebt ab neben auf drei Engines (umfang.engine_wahl, E-PU-16); bis PU-03 hiess es hier pauschal drei (R87). |

**Die billigen Riegel laufen in jeder Stufe, ohne Muster:** `syntax-php`, `wortliste`, `vollstaendigkeit`, `kontraste`, `linkprobe`, `anker`, `kennzeichnung`, `fremdsummen`, `druckblatt`, `schranken`, `dokumente`, `bestand`, `syntax-py`, `handbuch`, `installweiche`, `behandler`, `sitzungshaertung`, `cspprobe`, `jobregister`, `migrationsregister`, `rechtstexte`, `kettenaufrufe`, `zaehlung`, `spaltenregister`, `fixtureabgleich`.

**Außerhalb von `server/`, `android/` und `watch/` kann an diesen Dateien jede Probe hängen** (`zuordnung.voll`): `.claude/**`, `.gitattributes`, `.gitignore`, `tools/motor.mjs`, `tools/proben/proben.sh`, `tools/pruefstand/**`, `tools/sandbox/**`, `tools/zweitfaktor/**`, `tools/referenzdatensatz/einspielen/**`, `tools/referenzdatensatz/demo-zugang.mjs`, `tools/referenzdatensatz/vergleich/pruefkonto.py`, `tools/referenzdatensatz/vergleich/kreislauf.py`.

**Stufenregel `migration`:** eine neue Kennung in `server/migration_lib.php` heißt mindestens **haupt** — E-P5c-36, E-P5c-88: Ein Paket mit Migration faehrt die Plattformmatrix, und die laeuft nur in haupt -- dort sind Nr. 238 und Nr. 267 gefunden worden. Ausgeloest von einer NEUEN Kennung im Katalog, nicht von einer Aenderung an der Datei: Die aendert sich auch ohne Migration (P5c/AP2, AP3).

---

## 5. Der Prüfbericht

Der Prüfstand schreibt am Ende einen Block, der in die Commit-Nachricht gehört und maschinell lesbar ist:

```
Prüfstand: neben · Baum a1b2c3d… · Konfiguration web
  syntax=php:511/0,py:48/0  textprobe=0  quelltext=6/0
  kreislauf=edbak:0,csv:0  bilderlauf=62/0/0/0  proben=ingest:10/10
  handy=nicht berührt  uhr=nicht berührt
```

### 5.1 Die Lagen, in denen das Tor rot wird

1. **Baum:** Der Baum-Hash ist nicht der Baum des PR-Kopfs. Sonst gälte eine Zahl, die vor der letzten Änderung gemessen
   wurde.
   Dazu rot: Während des Laufs hat sich eine Datei geändert, von der eine Probe abhängen kann (`stand=1`), oder der
   Bericht sagt darüber nichts. Erlaubt sind die Ausgabe der Bedienprobe und, als Hinweis, folgenlose Dateien (4).
2. **Stufe:** Sie ist kleiner, als die Versionsstufe im Unterschied verlangt, oder die Versionsstufe ist nicht lesbar.
3. **Fläche:** Eine berührte Fläche steht nicht auf „gebaut": `handy` gegen `android/`, `uhr` gegen `watch/` und
   `tools/uhr-pruefstand/`.
4. **Riegel:** Ein billiger Riegel liefert im Tor eine andere Zahl als der Bericht, oder er fehlt im Aufruf. Meldet der
   Bericht `hinweis`, passt das zu einer 0 im Tor.
5. **Probe:** Eine Probe meldet etwas anderes als 0, also rot oder `nicht-gemessen`. Eine dreifache Probe nennt die
   Engines, die rot waren (`bedienprobe=rot:firefox,webkit`). Der Wert `hinweis` ist nicht rot, `hinweis:…` schon.
6. **Engines, Breiten, Seiten:** Das Tor rechnet aus Stufe, Umfang und Berührung mit denselben Funktionen nach wie der
   Prüfstand (`motoren_aus()`, `breiten_aus()`, `seitenwahl()` in `auswahl.py`). Mehr zu messen passt immer.
7. **Umfang:** Der Bericht nennt keinen, einen unbekannten, oder `schmal`, wo der Unterschied den vollen Lauf verlangt.
8. **Geerbt:** Ein Ergebnis `name=ererbt:<Baum>` durfte nicht erben (5.4; `erbfehler()` in `auswahl.py`).

Dazu rot: **kein Bericht** in der Nachricht des PR-Kopfs. Gelesen wird mit einem Werkzeug, das eine Selbstprobe hat
(`bericht.py lesen`), nicht mit einer Shell-Zeile.

### 5.2 Was der Bericht **nicht** ist

Das Tor kann einen teuren Lauf nicht nachrechnen. Für Kreisläufe, Bilderlauf und die Bauläufe der Apps ist der Bericht
ein **Nachweis** aus der Hand der geprüften Partei; ein Bericht, der einen Bau behauptet, den es nicht gab, kommt durch.
Zwei Dinge halten die Grenze klein: Der Block wird vom Befehl erzeugt und nicht geschrieben, und vor dem Merge liest ihn
ein Mensch.

### 5.3 Nach einem fremden Merge — nicht „Update branch"

Ein PR muss den Kopf von `main` enthalten (2.3). Der Knopf „Update branch" schreibt dafür einen Merge-Commit **ohne
Bericht** über einen Baum, den der Prüfstand nie gesehen hat, und Stufe 1 ist danach rot. Der Weg, der grün wird:

1. `git fetch origin main && git merge --no-commit origin/main`; Konflikte lösen, nichts committen.
2. `bash tools/pruefstand/pruefen.sh`. Bringt `main` Migrationen mit, ist er schon beim Hochfahren rot; dann
   `hochfahren.sh --neu` und noch einmal.
3. `git add -A`, den Merge-Commit mit dem Bericht als Nachricht schreiben, pushen.

Berührt ist dabei nur, was diese Arbeit gegen `main` ändert, nicht, was `main` mitbringt. Wer doch „Update branch"
gedrückt hat, holt den Commit herunter und fährt ab Schritt 2 mit einem eigenen Commit darüber.

### 5.3a Vor dem letzten Prüfstand — erst `main` hereinholen

Der volle Prüfstand, dessen Bericht in den PR geht, misst **einen** Baum. Holt der Zweig `main` erst danach herein, ist
der Bericht verbraucht, und ein zweiter Lauf über Stunden folgt. Deshalb, in dieser Reihenfolge:

1. **Vor dem Start des Prüfstands:** `git fetch origin main`. Liegt `main` vor dem Zweig (`git log --oneline
   HEAD..origin/main` nicht leer), erst nach 5.3 mergen, dann messen.
2. **Vor dem Öffnen des PR:** noch einmal `git fetch origin main`. Ist `main` während des Laufs weitergegangen, den PR
   **nicht** öffnen, sondern der BetreiberIn sagen, dass ein Merge und ein weiterer Lauf nötig sind.

### 5.4 Der ererbte Bericht

In `neben`, im schmalen Lauf, übernimmt der Prüfstand das Ergebnis einer Probe vom **direkten Vorgänger** (dem Commit in
HEAD, der auf dem Zweig liegt und einen Bericht über seinen eigenen Baum trägt), wenn die Probe dort **grün** war und der
Unterschied zwischen beiden Bäumen **keines ihrer Muster** trifft. Der Bericht schreibt `name=ererbt:<Baum>`.

**Nie geerbt werden:** die Riegel; der Kreislauf `edbak`; alles in `klein`, in `haupt` und beim vollen Lauf; jede Probe,
wenn der Vorgänger selbst erbt; eine Probe, die laut `zuordnung` an einer geänderten Datei hängt; jede Probe, wenn
außerhalb der Anwendungen eine Datei der Klasse `voll` oder ohne Eintrag geändert ist; eine Probe, deren Voraussetzung (`nach`) misst; eine Probe, deren Werkzeug oder der
Prüfstand selbst berührt ist. Sobald irgendetwas unter `server/` berührt ist, misst jede Probe der Nebenstufe neu.

**Der Preis:** Für `server/`, `android/` und `watch/` gelten von Hand gepflegte Muster; ein Muster, das eine Datei dort
nicht nennt, erbt fälschlich grün.

---

## 6. Regeln für Prüfmittel

### 6.1 Ein Prüfmittel braucht einen Fehler

Jedes Werkzeug nennt in einer Zeile „Anlass: Nr. …", welchen Fehler es gefangen hat oder hätte fangen müssen. Ohne einen
solchen Fehler misst es etwas, das nicht kaputtgeht, oder daneben, und beides kostet bei jedem Lauf Zeit.

**Ein Anlass ist eine Backlog-Nummer.** Befund- und Entscheidungskennungen stehen in einem Konzept, das am Ende gelöscht
wird. Wer ein Prüfmittel anlegt, legt deshalb **zuerst** die Nummer an, auch für einen Fehler, der im selben Paket
behoben wird. Ausgenommen ist die Spalte „Anlass" in `pruefablauf.json`. Ein Erzeuger, der keinen Fehler fangen kann,
trägt genau `Anlass: entfällt — Erzeuger (E-BR-05)`. Eine Quelltextprüfung hat keinen eigenen Ordner; ihr Anlass steht in
der Tabelle von `tools/quelltext/LIESMICH.md`.

### 6.2 Die Anleitung: fünf Abschnitte, höchstens 40 Zeilen

Eine `LIESMICH.md` je Werkzeug hat **fünf feste Abschnitte** und **höchstens 40 Zeilen**:

1. **Aufruf** — die Befehlszeile, mit den Schaltern.
2. **Was es misst** — der Gegenstand, in zwei Sätzen.
3. **Was es braucht** — Ausbaustufe, Umgebungswerte, laufende Installation.
4. **Erwartete Zahl** — woran man grün erkennt.
5. **Was es nicht kann** — die benannte Grenze.

Dazu **eine** Zeile, die mit `Anlass: Nr. …` beginnt. Funde und Zahlengeschichte stehen in der Commit-Nachricht, im
Backlog und im Changelog.

**`tools/quelltext/` `bestand` misst das**, ohne Decke und ohne Ausnahmeliste: die Form jeder `LIESMICH.md` unter
`tools/`, die Anlass-Zeile je Ordner und je Probe, dass jeder Ordner irgendwo gerufen wird, dass außer `motor.mjs` keine
Datei lose unter `tools/` liegt, dass jedes Mittel richtig eingehängt ist (6.12), dass die Tabelle in 4 die Ausgabe ihres
Erzeugers ist, dass keine Probe mit `braucht: nichts` die Anlage lädt (`anlage`) und dass jeder Riegel auch im Tor steht
(`tor`). Nur die 40 Zeilen sind ein Hinweis, kein Rot. Was er nicht sieht, steht im Kopf von `bestand.py`.

### 6.3 Selbstprobe nur, wo etwas aufgehalten wird

Ein Werkzeug braucht eine Selbstprobe, wenn es einen Merge oder eine Auslieferung **verhindern** kann. Proben, die in
Station B nur messen, brauchen keine: Dort sieht eine Instanz das Ergebnis und kann es nachfahren.

### 6.4 Wer Markup aus einer Quelldatei liest

Der Tag-Rumpf wird so gelesen, und zwar in **jedem** Tag-Muster:

```
(?:<\?(?:php\b|=).*?\?>|[^>])*
```

Ein `[^>]*` endet am ersten `>`, und in einer PHP-Quelle ist das oft das `>` eines `?>` mitten im Tag: `<script<?=
kopf_nonce_attr() ?>>`, `<form data-sperre-rest="<?= (int)$rest ?>">`. Was das anrichtet, hängt am Muster: ein Werkzeug
wird grundlos rot, oder es wird für genau den Angriff blind, für den es da ist.

Wo die kurze Form richtig ist, weil die PHP-Inseln vorher ausgeräumt wurden, **steht das als Kommentar daneben**. Muster
über *gelieferte* Antworten (Serverausgabe, `tools/referenzdatensatz/`, `tools/messstand/`) sind nicht betroffen: Dort ist
das PHP ausgeführt, und die lange Form wäre falsch.

### 6.5 Eine grüne Zahl ist erst ein Beleg, wenn sie den Gegenstand nennt

Ein Bilderlauf hat einmal „248 Bilder, 0 Überlauf" gemeldet, und 176 davon zeigten die Anmeldeseite. Bei jedem
Prüfmittel dazusagen, **was** es gemessen hat, und im Zweifel eine unabhängige Gegenprobe fahren. Ebenso sagt „8 Schlösser
gezählt" nichts darüber, ob eines fehlt; deshalb misst `kennzeichnung` gegen eine Sollliste.

### 6.6 Jeder sichtbare Text läuft durch die Wortliste

`tools/quelltext/` `textprobe` läuft im Tor und im Prüfstand über jeden sichtbaren Text: Weboberfläche, Handy- und
Uhr-Anwendungen, normative Dokumente. Erwartet werden null Treffer außerhalb der Ausnahmeliste und null ungenutzte
Ausnahmen; ein Begriff, der bleiben soll, braucht einen Eintrag **mit Begründung**.

> **Ein Lauf, der einen Bereich übergeht, meldet keine Null, er meldet gar nichts.** Wer ein Verzeichnis oder ein
> normatives Dokument hinzufügt, trägt es im selben Paket in `BEREICHE` ein, in dem es entsteht.

| Klasse | Was sie misst |
|---|---|
| `luft` | Land- und Luftbegriffe, die nur eine Seite nennen |
| `hausform` | 18 Rollenwörter im großen Binnen-I |
| `adressen` | E-Mail-Adressen außerhalb der von RFC 2606 reservierten Formen; erlaubt ist `demo@gen-em.org` |
| `netz` | Adressen im Netz, die nicht in `docs/Lizenzen.md` stehen |
| `namen` | reale Orts- und Rufnamen, auch in Kommentaren und im Stylesheet |
| `zusage` | Sätze, die Ortsdaten als Klartext beschreiben, **satzweise** gelesen |

Der Altbestand steht mit Zahl in `textprobe-altbestand.json`; rot ist nur ein **neuer** Treffer. Wer eine Stelle
bereinigt, zieht ihn mit `--altbestand-schreiben --stand PAKET` nach. Zwei Fallen beim Schreiben einer Regel:

- **Ein Muster ohne `"gross": true` liest ohne Rücksicht auf Groß- und Kleinschreibung.** Es trifft dann auch Bezeichner
  im Code und die Hausform selbst. Wer ein Muster für sichtbaren Text schreibt, setzt den Schalter.
- **Eine Ausnahme ohne `muster`-Feld gilt nur für die Klasse `luft`.** Sie meldet trotzdem „gegriffen".

**Was die Null bedeutet.** `hausform` misst den sichtbaren Text ohne Kommentare; nicht gelesen werden Rahmenplan, Backlog,
Changelog und `docs/konzepte/**`. `namen` liest zusätzlich Kommentare; ungelesen bleiben `tools/`, `docs/konzepte/**`, die
Steuerungsdokumente und der Kotlin-Quelltext. `zusage` misst **Wortlaut, nicht den Sachverhalt**: Sie sieht keine
Aussage, die auf zwei Sätze, eine Tabellenzeile oder Überschrift und Absatz verteilt ist, und keine Zusage, die zu viel
verspricht. Das Übrige bleibt Lesen.

### 6.7 Die Prüfmittel laufen zuletzt, nicht zwischendurch

Erst der Code, dann die Dokumentation, **dann** die Prüfmittel. Ein Werkzeug, das vor der letzten Änderung lief, misst
einen Stand, den es nicht mehr gibt.

**Und der Wartungslauf läuft nicht dazwischen.** Er packt und dünnt im Browser aus, sobald eine Seite ihn anstößt. Ein
Werkzeug, das Daten vergleicht, beantwortet `api/wartungslauf.php` im eigenen Browserkontext mit „nichts fällig"; sonst
mäße der Vergleich den Lauf statt der Sache. Gemessen wird der Lauf in seiner eigenen Probe (`wartungslaufprobe`).

### 6.8 Was die Kette selbst prüft

`tools/kettenaufrufe/` hält jeden Werkzeugaufruf in `.github/workflows/` gegen die tatsächliche Schnittstelle des
Werkzeugs, ohne es auszuführen. Wer einen Aufruf ändert oder ein Werkzeug umbenennt, fährt es davor. Dazu trägt es sechs
Riegel der Kette:

1. Jede fremde `uses:`-Zeile hängt an einer 40-stelligen SHA mit Fassung als Kommentar.
2. Die Ausnahmeliste des FTPS-Schritts hält ihre Sollliste; jeder Serverpfad außer `install.php` steht in `.gitignore`,
   und keine `server/config.php*` ist eingecheckt.
3. Kein Eingang (`${{ inputs.* }}`, `github.event.*`, `github.head_ref`) steht im Text eines `run:`.
4. Jede `image:`-Zeile hängt am Digest.
5. Kein Geheimnis steht auf einer Befehlszeile.
6. Der FTPS-Schritt trägt `security: strict`. Gemessen wird die Zeile, nicht die Verbindung.

Die Kette misst außerdem selbst: die Punktpfade gegen Produktiv (`integritaet.yml`) und Staging (Stufe 2), und mit
`appbau.sh --selbstprobe`, dass der Gradle-Aufruf kein Geheimnis sieht. Die Selbstproben von Wache und App-Bau laufen
zusätzlich in Stufe 1.

**Wer das Läuferabbild wechselt** (die `runs-on`-Zeilen, `docs/Technik.md` 16), misst vorher dreifach: Stufe 1 und
Schemaprobe per Handlauf von `pruefung.yml` auf dem Arbeitszweig; die Selbstproben der Kette und den Uhr-Bau örtlich in
einem Container der neuen Fassung; Stufe 2, Auslieferung und App-Bauläufe erst auf `main` oder über einen
`hotfix/*`-Zweig, denn die Umgebung `staging` nimmt einen Arbeitszweig nicht an. Was bis zum Merge nicht gemessen ist,
steht im Pull Request.

### 6.9 Die Bauläufe der beiden Anwendungen

- **Uhr** (`watch/`): `tools/uhr-pruefstand/`. Stufe I übersetzt für alle Zielgeräte, Stufe II startet im Simulator. Der
  Aufbau braucht `CIQ_GERAETE_URL` (`Sandbox-Setup.md` 4).
- **Handy und Uhr-Gegenstück** (`android/`): `./gradlew build` mit `ANDROID_HOME=/opt/android-sdk`. Erwartet werden **0
  Lint-Fehler** und **0 Fehlschläge**; Warnungen werden gezählt und nicht stummgeschaltet. Was nur auf einem
  Android-System geht, steht in `src/androidTest/` (`android/LIESMICH.md`). Dort sind Namen in schrägen
  Anführungszeichen mit Leerzeichen verboten: D8 lehnt sie unterhalb von DEX 040 ab, und dann bricht der Bau.
- **Der Emulator läuft mit.** Bei jeder Änderung an einem der beiden Android-Module wird er gestartet, die Änderung darin
  **angesehen und bedient** und mit **Bildern belegt** (`android/werkzeuge/emulator.sh`). Der Bilderlauf ersetzt ihn
  nicht: Robolectric zeichnet das *gerechnete* Bild, der Emulator zeigt das *gelaufene*, mit Systemleisten, rundem Glas
  und dem, was nach einem Druck passiert. **Pflicht ist der Versuch, nicht der Erfolg:** Läuft er nicht, ist das ein
  Befund mit Zahl.

### 6.10 Der Stilvergleich — wann er zu fahren ist

**Auslöser:** jede Änderung an `server/assets/style.css`, die Regeln **verschiebt, zusammenführt, entfernt** oder deren
**Reihenfolge** berührt. Dann vergleicht `tools/stilvergleich/` Kaskade und berechnete Stile über mehrere Fensterbreiten
gegen den Stand aus Git.

**Bei einer beabsichtigten Änderung ist das Ergebnis keine Null, sondern eine Liste.** Sie steht je Engine in
`tools/stilvergleich/geplant-<motor>.txt`, je Zeile eine Signatur: Probe, Element, die Namen der Eigenschaften, die sich
ändern. Grün ist der Lauf, wenn Messung und Liste **gleich** sind; eine geplante Zeile, die nicht gemessen wird, ist
ebenso rot wie eine ungeplante Abweichung. Fehlt die Datei oder ist sie leer, gilt die Null. Geschrieben wird sie mit
`bash tools/stilvergleich/gegen.sh --schreiben`, **gelesen im Pull Request**. Nach dem Merge bleibt sie stehen: Eine Zeile,
die im Vergleichsstand wortgleich steht und nicht gemessen wird, zählt als „geerbt".

Er misst statisches Markup, keine Bedienzustände, und ersetzt die Browserprüfung nicht.

### 6.11 Die Sollwerte, die heute gelten

Die Zahlen stehen in der `LIESMICH.md` des jeweiligen Werkzeugs und die Schwellen in `pruefablauf.json`: Eine Prüfzahl an
zwei Stellen altert an einer davon unbemerkt. Hier steht nur, **was grün heißt**:

| Mittel | grün heißt |
|---|---|
| `tools/quelltext/` `textprobe` | 0 Treffer außerhalb der Ausnahmen, 0 ungenutzte Ausnahmen, 0 durchgerutschte Fallen |
| `tools/quelltext/` `vollstaendigkeit` | 0 Befunde in allen Prüfungen, ohne Schwelle |
| `tools/screenshots/` | 0 Überlauf, 0 Konsolenfehler, 0 Knöpfe falscher Höhe, 0 Karten außerhalb von `main.inhalt`; mit `--etikett NAME` zusätzlich 0 Abweichungen bei Titel und Kopfleiste. Rollende Behälter werden genannt und halten nicht auf |
| `tools/screenshots/` `kontrast.py` | 0 Paare unter ihrem Sollwert, 0 Paare des Stylesheets ohne Eintrag in `PAARE` oder `AUSNAHMEN` |
| `tools/kettenaufrufe/` | 0 Befunde, jeder ungeprüfte Aufruf benannt, die sechs Riegel aus 6.8 |
| `tools/quelltext/` `bestand` | 0 Befunde in allen Regeln; die Zeilendecke einer Anleitung ist ein Hinweis |
| `tools/quelltext/` `anker` | 0 Verweise ohne Ziel in Handbuch und Betreiberhandbuch, aus `server/`, aus den Dokumenten und von den gedruckten Blättern |
| `tools/quelltext/` `kennzeichnung` | alle Kennzeichen der Sollliste stehen, jedes Klartext-Freitextfeld trägt die Kleinzeile, 0 Blobfelder ohne Zeile |
| `tools/quelltext/` `fremdsummen` | jede Datei unter `server/assets/vendor/` mit Herkunftskopf und passender SHA-256; jede Zeile der Listen unter `server/vendor/`, `Parsedown.php` und die Gradle-Wrapper-JAR stimmen |
| `tools/quelltext/` `dokumente` | jeder Pfad in den Dokumenten trifft den Baum oder steht mit Grund in `dokumente-ausnahmen.md`; Zahlen an Verzeichnissen stimmen; die Gliederung von `Technik.md` läuft fort; jeder Abschnittsverweis im Code trifft eine Überschrift |
| `tools/quelltext/` `pysyntax`, `handbuch` | 0 Syntaxfehler und Warnungen bei mindestens einer Datei; beide Dokumente rendern, 0 Bilder aus fremder Quelle |
| `tools/referenzdatensatz/fixture/` `abgleich.py` | Fixture und Referenz gleich, `umriss.json` gehört zur eingecheckten `.edbak` |
| `./gradlew build` | 0 Lint-Fehler, 0 Fehlschläge |
| `tools/stilvergleich/` | die gemessenen Abweichungen sind je Engine genau `geplant-<motor>.txt` (6.10) |
| `tools/barrierefreiheit/` | 0 Befunde von axe-core (WCAG 2.0–2.2 A/AA, best-practice) je Seite und Engine; „unentschieden" zählt nur |
| `tools/steuerung/` | 0 Decken gerissen, 0 Kopfzeilen ohne Grammatik oder gültiges Ziel, 0 Nummern in beiden Backlog-Dateien; im Prüfstand als Hinweis, kein Riegel im Tor |

Wo ein Mittel eine Selbstprobe hat, gehört sie dazu: alle Fälle grün.

### 6.12 Ein neues Prüfmittel

In dieser Reihenfolge. In Klammern steht, welches Mittel einen ausgelassenen Schritt meldet.

1. **Die Backlog-Nummer anlegen** (6.1), am Ende von `docs/Backlog.md`, mit der nächsten freien Nummer aus der
   Reservierungstabelle im Kopf der Datei; dort steht auch die Form. Vorher auf `origin/main` **und** auf den offenen
   Arbeitszweigen nachsehen. Behebt das Paket den Fehler gleich mit, wandert der Eintrag ans Ende von
   `docs/Backlog-Erledigt.md`. `bestand` meldet eine Nummer, die zweimal steht, und eine Anlass-Zeile, deren Nummer es
   nicht gibt. Er liest **jede** Zeile, die mit Zahl und Punkt beginnt, als Nummer, auch ein umbrochenes Datum.
2. **Den Ort wählen.** Keine Datei lose unter `tools/` (`bestand`, `lose`).
   - **Liest es nur Quelltext** → `tools/quelltext/<name>.py` oder `.php`. Den Namen in `NAMEN` von
     `tools/quelltext/pruefen.sh` eintragen (`kettenaufrufe`), bei `.py` auch in `starter()` dort; eine Zeile in der
     Tabelle von `tools/quelltext/LIESMICH.md` mit Name, Gegenstand und Anlass (`bestand`, `zeile`).
   - **Braucht es die laufende Anlage** → `tools/proben/<name>/`, eine Zeile in `RUF` von `tools/proben/proben.sh`, und
     im Kopfkommentar der Startdatei eine Zeile, die mit `Anlass: Nr. …` beginnt (`bestand`, `probe`).
   - **Sonst** ein eigener Ordner `tools/<ordner>/`.
3. **Die Anleitung in der Form** (6.2) für einen eigenen Ordner (`bestand`: `form`, `anleitung`, `anlass`). Für einen
   Sammelordner die Zähler mitziehen: im ersten Satz, unter *Erwartete Zahl* und im Kopfkommentar von `pruefen.sh` bzw.
   `proben.sh`.
4. **Eine Selbstprobe, wenn es aufhält** (6.3). `--selbstprobe` baut je Fehlerart einen Fall mit eingebautem Fehler und
   eine Gegenprobe, die grün bleiben muss; am Ende „N Fälle, M Fehlschläge". Rückgabewert **0** grün, **1** Befund, **2**
   nicht gelaufen. Vorlage: `tools/quelltext/pysyntax.py`. Eine Quelltextprüfung trägt ihren Namen dann auch in `SELBST`
   von `pruefen.sh` (`bestand`, `selbst`).
5. **Die Zeile in `tools/pruefstand/pruefablauf.json`.** Unter `proben` ein Eintrag (`bestand`, `ablauf`); der Schlüssel
   ist der Name im Bericht:

   ```json
   "attrappe": {"aufruf": "bash tools/proben/proben.sh attrappe",
                "braucht": "installation", "nach": ["kreislauf-edbak"]}
   ```

   `braucht` ist `nichts`, `installation`, `plattform`, `android` oder `uhr`; `"demo": true` nach 4; `nach` nur, wenn es
   eine andere Probe voraussetzt, nie im Kreis und nie an einem Riegel. Ein neuer Schlüssel, den ein Werkzeug liest,
   gehört auch in `SCHLUESSEL` von `bestand.py`. Dann **eines** von beiden:
   - ein Eintrag unter `muster`, wenn es nur bei einer Berührung laufen soll. Alle fünf Felder sind Pflicht, jeder Pfad
     steht relativ zur Wurzel:

     ```json
     {"id": "attrappe", "ab": "klein", "pfade": ["server/attrappe*.php"],
      "proben": ["attrappe"], "anlass": "Nr. NNN"}
     ```
   - oder der Name in `riegel.proben`, wenn es in jeder Stufe laufen und im Tor gegengelesen werden soll. Dann braucht
     `.github/workflows/pruefung.yml` einen Schritt mit `id:`, der es fährt, und „Prüfbericht gegenlesen" ein
     `--riegel`: für eine Quelltextprüfung `--riegel "<name>=$q"`, sonst `--riegel "<name>=$(r "$X")"` mit
     `X: ${{ steps.<id>.outcome }}` unter `env:` (`bestand`, `tor`).

   Ein Ordner, der hier nicht steht, muss in einem Arbeitslauf, in `tools/pruefstand/pruefen.sh` oder in
   `docs/Sandbox-Setup.md` genannt sein (`bestand`, `inventur`).
6. **Die Tabelle in 4 erzeugen:** Das tut der Prüfstand; von Hand `python3 tools/pruefstand/bericht.py erzeugen`
   (`bestand`, `tabelle`).
7. **Die Riegel grün:** `bash tools/quelltext/pruefen.sh bestand`, `python3 tools/kettenaufrufe/pruefen.py` und `bash
   tools/quelltext/pruefen.sh --selbstprobe`. Ein neuer Riegel bekommt in 6.11 eine Zeile. Dann den `aufruf` **einmal von
   Hand fahren**: Positionsargumente prüft keines der Mittel.

### 6.13 Die Bilder des Handbuchs

Vor jeder Hauptfassung entstehen alle Bilder unter `docs/bilder/` neu, aus drei Erzeugern und nie von Hand:

```bash
bash tools/erzeugen/erzeugen.sh handbuchbilder          # Weboberfläche
bash tools/erzeugen/erzeugen.sh handbuchbilder-handy    # Handy-App
bash tools/erzeugen/erzeugen.sh handbuchbilder-uhr      # Uhr-App
```

Danach im Handbuch ansehen, ob jedes Bild noch zeigt, was der Text daneben sagt. Das misst kein Werkzeug. Ändert ein
Paket eine abgebildete Seite sichtbar, entsteht ihr Bild im selben Paket neu (`--nur <name>`).

---

## 7. Benennung

Jedes Konzept führt ein Kürzel; daraus leiten sich alle Nummern ab:

| Form | Was | Beispiel |
|---|---|---|
| `XX-NN Schlagwort` | Arbeitspaket | `PK-03 Prüfstand-Befehl` |
| `XX-MN` | Meilenstein der BetreiberIn | `PK-M1` |
| `E-XX-NN` | Entscheidung | `E-PK-04` |
| `F-XX-NN` | **Befund** — etwas, das gemessen anders ist als angenommen | `F-PK-01` |
| `Q-XX-NN` | **Frage an die BetreiberIn**, mit ihrer Antwort im Konzept | `Q-PK-01` |
| `P-XX-NN` | Prüfpunkt im Prüfdokument | `P-PK-03` |

Nummern sind **zweistellig** und werden **nie wiederverwendet**. Commit-Nachrichten beginnen mit dem Paket: `PK-03: …`.

---

## 8. Was nicht geprüft wird — und wo es steht

Diese Liste ist Teil des Ablaufs, nicht sein Kleingedrucktes.

| Was | Stand |
|---|---|
| **Deploy, Anmeldung, `update.php` in einem Zug** | Kein Prüfmittel fährt diesen Weg (Backlog Nr. 234). Der benannte Platz dafür ist ein Kommentar im Job `stufe2` von `auslieferung.yml`. |
| **Echte Geräte** | Uhr-Simulator und Android-Emulator sind Rechenmodelle, ohne echten Data Layer und Schlüsselspeicher (`android/LIESMICH.md`, `tools/uhr-pruefstand/geraete.md`). |
| **Echte Sicherungsziele** | Geprüft wird die Bibliothek gegen örtliche Gegenstellen, kein Ziel außer Haus. |
| **Mailversand** | Die Arbeitsumgebung erreicht nur Port 443. Geprüft werden Warteschlange und Katalog; ob eine Nachricht ankommt, sieht nur die BetreiberIn. |
| **Apache des Hosters** | Punktdateien und `.well-known` misst **allein** Station D. |
| **Plattformverhalten von Produktiv** | Staging ist ein anderer Hoster (2.4). Der Ersatz ist die Plattformmatrix (3). |
| **Der Bericht aus Station B** | Kein Riegel, ein Nachweis (5.2). |
