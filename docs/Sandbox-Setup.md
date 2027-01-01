# Arbeitsumgebung — was sie mitbringt, was nachgeholt wird, was sie nicht kann

*Prüfablauf: `Pruefablauf.md` · Architektur und Betrieb:
`Technik.md` · Arbeitsanweisung: `CLAUDE.md`.*

Die Arbeit an diesem Repositorium findet in einem **Wegwerf-Container**
statt: Er entsteht mit der Sitzung, wird beim Ende weggeworfen, und alles,
was nicht im Repositorium liegt, muss er sich jedes Mal neu holen. Dieses
Dokument sagt, **was er mitbringt**, **wie das Fehlende beschafft wird** und
**was auch danach nicht geht**. Es ist die eine Stelle dafür.

Aufgestellt mit **Konzept PK** (PK-01). Es löst `Technik.md` 2.1 ab; dort
steht seither ein Verweis hierher.

> **Der letzte Abschnitt ist der wichtigste.** Eine Umgebung, von der man
> annimmt, sie könne etwas, das sie nicht kann, erzeugt Messwerte, die nach
> einer Prüfung aussehen. Abschnitt 6 nennt die Grenzen beim Namen.

---

## 0. Was schon gilt und was noch entsteht

| Stück | Stand |
|---|---|
| Was das Abbild mitbringt (1) | **gemessen 21.09.2026** |
| Die elf Umgebungswerte (4) | **10 von 10 gemessen** (02.11.2026); der elfte, `NADOKU_STAGING_BEHALTEN`, seit 13.11.2026 — gemessen erst nach dem nächsten Neustart der Sitzung |
| Netzregeln und Grenzen (5, 6) | **gemessen 21.09.2026** |
| `tools/sandbox/aufbauen.sh`, `hochfahren.sh`, `plattform.sh` | **gebaut und gemessen mit PK-02** |
| Die Ausbaustufen `web` und `plattform` (2) | **gebaut und gemessen** |
| Die Ausbaustufe `android` (2) | **gemessen 24.09.2026** (Konzept AR): 22 s, rc 0, 18 von 18 Stücken; seit AR-03 mit Plattform 37.0, JDK-Prüfung und Gradle-Spiegel |
| Die Ausbaustufe `emulator` (2) | **gemessen 25.09.2026** (Konzept AR, F-AR-18) — Zahlen in 2 |
| Die Ausbaustufe `uhr` (2) | gebaut, **noch nicht gemessen** — siehe Prüfdokument PK |
| Die Route nach draußen (5.2) | **gebaut und gemessen** in `tools/motor.mjs` |
| Der Schlüsselblatt-Dialog (5.3) | **gebaut und gemessen**, örtlich und gegen die Prüfanlage |
| Zwei Beschaffer mit zwei Listen (1.2) | **behoben mit PK-02** — es gibt nur noch einen |
| Firefox und WebKit nachladen (1.3) | **gebaut und gemessen 19.10.2026** (Konzept DM, DM-01) |

---

## 1. Was der Container heute mitbringt

Gemessen am 28.10.2026 mit `php -v`, `python3 -V`, `docker -v`, `nproc` und
`free -g`. **Das Abbild wechselt ohne Ankündigung** — es gilt die Messung,
nicht dieser Absatz; eine Probe, die gestern grün war, kann am Wechsel rot
werden (Komplettprobe, Nr. 393).

**Im Abbild vorhanden:** PHP **8.3.6**, und nur diese Fassung
(`/usr/bin/php8.3`; die Anwendung verlangt mindestens 8.2,
`PLATTFORM_PHP_MIN`; Produktiv läuft 8.3.33, Staging 8.4.27, `docs/Technik.md`
12.5) — mit `pdo_mysql`, `mysqli`,
`openssl`, `gd`, `zip`, `mbstring`; Node **22.22** samt einem Playwright des
Abbilds und dessen Chromium unter `/opt/pw-browsers/`. **Das Playwright des
Abbilds benutzt seit Nr. 393 kein Prüfmittel mehr:** `aufbauen.sh` hebt auf
die Fassung in seiner Zeile `PW_FASSUNG` an und lädt deren drei Engines
(1.3). Python **3.13** mit `requests` und `cryptography`, Java, `socat`,
`zip`, `unzip`, `git`, `curl`, `openssl`, Docker **29.9**. Vier Kerne, 15 GB
Speicher. *(Bis R17-27 standen hier die Messungen vom 21.09., 21.10. und
25.10.2026 übereinander — PHP 8.4.19, Python 3.11, Docker 29.3.1,
Playwright 1.56 und 1.63 —, und die Zeile darüber sagte „gemessen am
21.09.2026"; F-R17-59.)*

**Nicht im Abbild, und ohne diese steht die Hälfte der Prüfmittel:**
*(Am 26.09.2026 brachte das Abbild MariaDB, ImageMagick und `rsvg-convert`
schon mit — der apt-Verlauf zeigt sie am 22.09.2026, vom Sitzungshook vor
PK-02; cmark-gfm und die vier WebKit-Bibliotheken fehlten. `aufbauen.sh`
prüft je Paket und holt nur, was fehlt.)*

| fehlt | wer es braucht |
|---|---|
| **MariaDB** | jede Browserprobe, beide Kreisläufe, Bedienprobe, Wartungsprobe, `lokal_einrichten.sh` |
| **ImageMagick** (`convert`, `compare`) | der Erzeuger `tools/erzeugen/uhr-bilder.sh` und jeder Bildvergleich |
| **rsvg-convert** (`librsvg2-bin`) | dieselbe Kette: SVG nach PNG |
| **cmark-gfm** | die Quelltextprüfungen `handbuch` — rendern Handbuch und „Was ist NAdoku"? (seit BR-03) — und `bestand`, die die Tabelle der Quelltextprüfungen so liest, wie GitHub sie zeigt (seit BR-05) |
| **Python `jsonschema`** | `tools/referenzdatensatz/quelldaten/pruefen.py` |
| **Python `pyftpdlib`, `paramiko`, `pyopenssl`** | die Gegenstellen der Versandprobe (`tools/proben/versand/gegenstellen.py`); ohne `pyopenssl` fehlt FTPS, und alle drei Nachbauten brechen ab (RP-01) |
| **Playwright 1.64.1 und seine drei Engines** (`chromium-1248`, `firefox-1555`, `webkit-2370`) — das Abbild bringt 1.56.1 (seit dem Abbild vom 22.10.2026 1.63.0) und nur dessen Chromium; angehoben seit Nr. 393, Engines nachgeladen seit Konzept DM (1.3) | jede Browserprobe — sie läuft in drei Engines, wo Grundsatz 8 es verlangt (voller Lauf, Stylesheet oder `ui.php` ab `neben`, Stufe 2), und ist rot, wenn eine verlangte fehlt (R89, `Pruefablauf.md` 1, Grundsatz 8) |
| **Neun Systembibliotheken für WebKit** (`libenchant-2-2`, `libsecret-1-0`, `libwayland-server0`, `libmanette-0.2-0`, seit 19.10.2026 dazu `libgtk-4-1`, `libevent-2.1-7t64`, `libgstreamer-plugins-bad1.0-0`, `libavif16`, `libgles2`) — Firefox startet ohne sie, WebKit nicht (die ersten vier gemessen 26.09.2026: entfernt, Start versucht, wieder geholt; Backlog Nr. 301; die fünf weiteren nannte Playwright am 19.10.2026, F-DM-01) | jede Probe in WebKit (R89) |
| **Android-SDK** (Plattform 37.0, Build-Tools 36.0.0, `cmdline-tools` 23.0) | `./gradlew build` im Ordner `android/`; `cmdline-tools` unter 23.0 legt AVDs mit API 37 falsch an (F-AR-18) |
| **Emulator, Abbilder API 37, `lz4`, `cpio`, `libpulse0`** | `android/werkzeuge/emulator.sh` — der Emulatorlauf nach `Pruefablauf.md` 6.9 |
| **Uhr-SDK und Gerätedateien** | `tools/uhr-pruefstand/` |

### 1.1 Warum alle drei Engines dazugehören

Bis zum 14.09.2026 lief jede Browserprobe in Chromium — tragbar, solange
die Oberfläche sich auf Breitentricks beschränkte. Seit Web 19.4.1 hängt
eine Darstellung an einer Container-Abfrage, seit P3 an `:has()` und `dvh`.
Eine Engine, die eines davon nicht kann, fiele **lautlos** durch jede
Prüfung.

Der dreifache Lauf hat am ersten Tag zwei Befunde geliefert, die sonst nicht
aufgefallen wären: `import.php` lief bei 360 px **nur in WebKit** um 6 px
über, weil WebKit den längsten Eintrag eines Auswahlfelds in den Überlauf
rechnet (Backlog Nr. 185); und ein Prüfmittel maß eine Drehung mit
`getScreenCTM()`, das in WebKit die Transformation eines Vorfahren nicht
enthält — ein Fehler im Prüfmittel, der wie einer der Anwendung aussah
(Nr. 186). Die Motorwahl steht an einer Stelle, `tools/motor.mjs`.

### 1.2 Zwei Beschaffungswege mit zwei Listen — behoben mit PK-02

**Bis PK-02 beschafften zwei Stellen dasselbe, und zwar verschieden.**
Gemessen am 21.09.2026, kurz bevor sie zusammengelegt wurden:

| | `.claude/hooks/session-start.sh` | `tools/containeraufbau/aufbau.sh` |
|---|---|---|
| Läuft | beim Sitzungsstart, nur bei `CLAUDE_CODE_REMOTE=true` | von Hand, mit Unterbefehlen |
| Systempakete | `mariadb-server`, `imagemagick`, `librsvg2-bin` | dieselben **plus** `socat`, `unzip`, `wget`, `curl` |
| Engine-Bibliotheken | `libgtk-4-1`, `libwoff1`, `libevent-2.1-7t64`, `libgstreamer-plugins-bad1.0-0`, `libflite1`, `gstreamer1.0-libav` — **sechs** | `libenchant-2-2`, `libsecret-1-0`, `libwayland-server0`, `libmanette-0.2-0` — **vier, keine davon dieselbe** |
| Engines selbst | ruft `playwright install firefox webkit` | ruft es **ausdrücklich nicht** („ein Nachladen zöge eine zweite, abweichende Fassung daneben") |
| Python | `jsonschema`, `cryptography` geprüft und nur im Fehlerfall ersetzt | `cffi`, `jsonschema` |
| Datenbank starten | **nein**, ausdrücklich nicht | ja (`datenbank`) |
| Android-SDK | nein | ja (`android`) |
| Bei Fehlschlag | meldet und gibt **0** zurück | bricht mit **1** ab |

**Die beiden Bibliothekslisten haben keinen einzigen Eintrag gemeinsam**,
und in der Frage, ob Engines nachgeladen werden, widersprechen sich die
Dateien. Welche Arbeitsmittel eine Sitzung vorfand, hing also davon ab,
welche der beiden Dateien zuletzt jemand gepflegt hatte.

**PK-02 hat beide zu einer zusammengelegt.** `tools/sandbox/aufbauen.sh` ist
die eine Beschaffung, `session-start.sh` ruft sie mit `web`,
`tools/containeraufbau/` ist entfernt.

**Der Widerspruch ist durch Messung entschieden, nicht durch Abwägung.**
Playwright nennt die Paketnamen selbst, wenn WebKit nicht startet — und es
sind die vier aus `aufbau.sh`:

```
Alternatively, use apt:
    apt-get install libenchant-2-2 libsecret-1-0 libwayland-server0 libmanette-0.2-0
```

Gemessen am 21.09.2026 in dieser Sitzung, **nachdem der Hook gelaufen war**:
seine sechs Pakete installiert, die vier von `aufbau.sh` nicht — und WebKit
startete nicht. Nach dem Nachziehen der vier: **3 von 3 Engines, WebKit 26.0**.
Die Engine-Dateien lagen damals im Abbild (`chromium-1194`, `firefox-1495`,
`webkit-2215`), und `aufbauen.sh` lud deshalb keine nach. Das gilt seit dem
19.10.2026 nicht mehr (1.3). Geblieben ist: Bei einem Fehlschlag gibt
`aufbauen.sh` die Meldung von Playwright aus — sie nennt die Namen und
altert nicht mit.

### 1.3 Die Engines werden nachgeladen — seit Konzept DM

**Seit dem Abbild vom 11.10.2026 liegt unter `/opt/pw-browsers` nur noch
Chromium** (F-S11-20). Der Satz in `aufbauen.sh`, die Engines lägen im Abbild
und würden nicht nachgeladen, galt damit nicht mehr, und ganz S11 lief in
einer Engine. Seit R87 läuft jede Browserprobe in drei — seit R89 dort, wo
Grundsatz 8 es verlangt —, und eine fehlende Engine ist rot; also holt das
Standard-Setup sie (E-DM-03).

**Was `aufbauen.sh web` tut:** zuerst die neun Bibliotheken (sonst lädt
Playwright herunter und bricht danach an der eigenen Prüfung ab), dann
Playwright selbst in der Fassung `PW_FASSUNG`, dann `playwright install
chromium firefox webkit`. Playwright überspringt dabei, was in seiner Fassung
schon liegt, und lädt nur den Rest. Der Nachweis prüft danach die Fassung und
startet alle drei Engines einzeln.

*Gemessen am 19.10.2026, noch mit 1.56:* Firefox und WebKit beiseitegelegt,
`aufbauen.sh web` gefahren — „nachladen: firefox webkit", danach Chromium
141.0.7390.37, Firefox 142.0.1, WebKit 26.0, Rückgabewert 0, 12 s. **Nicht
gemessen:** das Nachholen der fünf neuen Bibliotheken aus einem Abbild, dem
sie fehlen — sie lagen nach dem ersten Lauf vor, und sie zu entfernen hätte
abhängige Pakete mitgerissen.

### 1.3a Playwright wird angehoben — seit Nr. 393

**Warum nicht das Playwright des Abbilds:** 1.56 hat keine WebKit-Fassung
für Ubuntu 26.04, und Stufe 2 musste deshalb als einziger Job der Kette auf
24.04 laufen (F-DM-13). Stufe 2 allein anzuheben hätte sie andere Engines
messen lassen als den Prüfstand. Angehoben wird deshalb beides, und die
Fassung steht **einmal**: in der Zeile `PW_FASSUNG` von
`tools/sandbox/aufbauen.sh`. Stufe 2 liest sie dort und ist rot, wenn sie
keine findet — oder wenn ihre Sperrdatei (`tools/kette/stufe2-npm/`, seit
R17-19) eine andere nennt. Wer `PW_FASSUNG` anhebt, erzeugt die Sperrdatei
im selben Zug neu (`tools/kette/LIESMICH.md`).

**Wie:** Das Abbild legt `/opt/node22/lib/node_modules/playwright` als
Verweis nach `/opt/node-tools/`, wo auch `eslint`, `prettier` und andere
liegen. `aufbauen.sh` installiert die Fassung in ein eigenes Verzeichnis
(`/opt/playwright-<Fassung>`) und biegt nur diesen Verweis und die beiden
unter `/opt/node22/bin/` um. Damit gelten die rund 35 Rückfallpfade der
Werkzeuge weiter, und `node-tools` bleibt, wie das Abbild es brachte. Liegt
dort statt des Verweises ein echtes Verzeichnis, wird es beiseitegelegt
(`playwright.abbild-<Fassung>`); sonst legte `ln -sfn` den Verweis hinein. Die
Engines des Abbilds (`chromium-1194`, seit dem Abbild vom 22.10.2026
`chromium-1243`, und, falls vorhanden, `firefox-1495`, `webkit-2215`) bleiben
liegen; kein Werkzeug startet sie mehr. Die
Sorge aus 1.2, ein Nachladen lege eine zweite, abweichende Fassung daneben,
ist damit nicht übergangen, sondern umgedreht: Die abweichende Fassung ist
die des Abbilds, und sie ist abgehängt.

**Wer `PLAYWRIGHT_MODUL` setzt,** bekommt keine Anhebung — `aufbauen.sh`
fasst eine fremde Installation nicht an. Der Nachweis misst ihre Fassung
trotzdem und ist rot, wenn sie nicht `PW_FASSUNG` ist.

*Gemessen am 20.10.2026:* erster Lauf „anheben: 1.56.1 -> 1.64.1", danach
`playwright 1.64.1`, Chromium 156.0.8078.4, Firefox 157.0, WebKit 27.2,
41 s; zweiter Lauf „liegt: 1.64.1", nichts geladen, 3,9 s. Keine neue
Systembibliothek nötig — die neun aus 1.3 genügten.

**Die Engines kommen von `cdn.playwright.dev`, und die Netzrichtlinie der
Umgebung muss diesen Host zulassen.** Am 25.10.2026 antwortete der Proxy
darauf mit 403 („no rule or allowlist entry allows host"). `aufbauen.sh`
meldete „Nachladen der Engines meldet einen Fehler", der Nachweis alle drei
Engines als FEHLT. Ohne sie richtet auch `hochfahren.sh` nicht ein, denn
Schritt 6 setzt das Admin-Passwort im Browser. Die BetreiberIn hat den Host
in den Einstellungen der Umgebung unter „Allowed domains" eingetragen; danach
ging es ohne Neustart des Containers, in 24 s. Einen anderen Spiegel hat
niemand versucht: Eine gesperrte Adresse wird gemeldet, nicht umgangen. Wer
eine Umgebung neu anlegt, trägt den Host gleich mit ein.

---

## 2. Die fünf Ausbaustufen und das Modul

`tools/sandbox/aufbauen.sh <web|android|emulator|uhr|plattform|alles>` stellt eine
fest beschriebene Ausbaustufe her, idempotent, und **misst nach, was
steht**.

| Stufe | Enthält | Wofür |
|---|---|---|
| `web` | MariaDB 10.11, PHP 8.4, **drei** Engines (nachgemessen, nicht angenommen), Python-Pakete, die elf Umgebungswerte geprüft | jede Änderung unter `server/`, `docs/`, `tools/` |
| `android` | `web` plus Android-SDK (Plattform 37.0 — der Prüfstand erkennt die Stufe an der Plattform aus `compileSdk`, seit R4-02; bis dahin kam 36 dazu, nur für die Erkennung, Nr. 335), JDK 21 geprüft, Gradle über Googles Spiegel mit mehr Wiederholungen (5.1). **Kein Emulator-Abbild** — das holt `android/werkzeuge/emulator.sh aufbauen`, mehrere GB, nur für den Emulatorlauf. *Bis zum 24.09.2026 stand hier „Emulator-Abbild"; das Skript hat es nie geholt (Konzept AR, F-AR-02).* | Änderungen unter `android/` |
| `emulator` | `android` plus Emulator, die Abbilder mit API 37 (Handy `google_apis`, Uhr `android-wear-signed`), die AVDs `handy37` und `uhr37` mit berichtigtem `target` und die Debug-Ramdisk der Uhr; `lz4`, `cpio`, `libpulse0`. Rund 9 GB, und der Start einer AVD verlangt **weitere 7,4 GB frei** für die Datenpartition — der Emulator bricht sonst sofort ab. Nicht in `alles` | den Emulatorlauf (`android/LIESMICH.md`, „Wear OS 7 ohne Root“) |
| `uhr` | `web` plus Uhr-SDK, Gerätedateien, Simulator-Bibliotheken | Änderungen unter `watch/` |
| `alles` | `web`, `android`, `uhr` plus das Modul `plattform` — **ohne** `emulator` | Hauptstufe, Abnahmen |
| Modul `plattform` | PHP 8.3.33, MariaDB 10.6, MySQL 8.0, MySQL 8.4.0 | Hauptstufe; einzeln nachladbar |

Der Hook ruft `web`. Wer mehr braucht, ruft nach.

### 2.1 Die Nachweistabelle

Jeder Lauf endet mit einer Tabelle, die **je Stück die Fassung nennt** — die
drei Engines **einzeln**, davor die Fassung von Playwright gegen
`PW_FASSUNG` (seit Nr. 393), die elf Umgebungswerte mit ihrer Länge, nie mit
ihrem Wert. Der Grund steht in `Pruefablauf.md` 6.5: „3 Browser da" sagt
nicht, welcher fehlt, und es fehlt immer nur einer. Der Prüfbericht führt
diese Tabelle mit (`Pruefablauf.md` 5).

### 2.2 Das Modul `plattform` — Fassungen und Wege

```
bash tools/sandbox/plattform.sh [php83|mariadb106|mysql80|mysql84|alles|schema|--aus]
```

**Alle vier über Docker, gemessen am 21.09.2026 — `alles` in 29,7 s:**

| Stück | Weg | gemessen |
|---|---|---|
| PHP 8.3.33 | Abbild aus `php:8.3.33-cli` plus fünf Erweiterungen (`pdo_mysql`, `mysqli`, `zip`, `intl`, `gd`) | Bau **47 s**; alle fünf geladen |
| MariaDB 10.6 | `mariadb:10.6`, Port 3310 | bereit nach **5 s**, 10.6.28 |
| MySQL 8.0 | `mysql:8.0`, Port 3307 | bereit nach **8 s**, 8.0.46 |
| MySQL 8.4.0 | `mysql:8.4.0`, Port 3308 | bereit nach **10 s**, 8.4.0 |
| MariaDB 10.11 | die örtliche, Port 3306 | 10.11.14 |
| Schemaprobe je Fassung | `tools/schemaprobe/` | **4 × „52 Prüfungen, 0 Fehlschläge"** (seit BR6-02, Fall 8; seit S11-12 bis dahin 50, R4-15 40, P5c/AP8 30, davor 19) |

*Am 25.10.2026 baute das PHP-Abbild nicht:* Im Bau-Behälter ließ sich
`deb.debian.org` nicht auflösen („Could not resolve"), apt fand die
Bibliotheken der fünf Erweiterungen nicht, und `plattform.sh alles` endete
mit „1 Stück fehlen". Die drei Datenbankfassungen liefen, die Schemaprobe in
allen vier Fassungen mit 50 Prüfungen und 0 Fehlschlägen. Gebraucht wird das
Abbild nur für `hochfahren.sh --php 8.3`; die Stufe `neben` misst es nicht.
Die Ursache ist nicht untersucht.

**Drei Dinge, die erst die Messung ergeben hat** — und die alle drei gegen die
erste Planung stehen:

- **Der Docker-Dienst läuft nicht von selbst.** Er muss gestartet werden
  (`dockerd >/tmp/dockerd.log 2>&1 &`), sonst meldet jeder Aufruf „dial unix
  /var/run/docker.sock: no such file". Das Werkzeug sagt es und rät nicht.
- **Die Drosselung von Docker Hub trägt den Umweg nicht.** Vier Abrufe und
  ein Bau liefen durch, ohne einen 429 zu sehen. Der vorgesehene Umweg über
  Ubuntu-Pakete unter `/opt` ist damit **nicht gebaut worden**: Er wäre
  aufwendiger, zerbrechlicher und löst ein Problem, das bei vier Abbildern
  nicht auftritt. Tritt es später auf, ist es ein Befund mit Zahl.
- **Das PHP-Abbild braucht die Zertifizierungsstellen des Wirts.** Nur HTTPS
  kommt hinaus, und im Behälter scheitert es ohne sie mit „certificate
  verify failed". Gemessen: die Stelle des Agent-Proxys **allein genügt
  nicht** — der Verkehr des Behälters läuft über das Egress-Gateway. Das
  Werkzeug kopiert deshalb alle Stellen aus
  `/usr/local/share/ca-certificates/` in den Bauplatz, bis auf die, die
  `lokal_starten.sh` je Behälter neu erzeugt.

**Und eine Falle beim Warten:** Der Einstiegspunkt von MySQL richtet erst ein
und startet den Dienst **danach neu**. Ein Ping gelingt schon vorher — die
Schemaprobe lief prompt in „MySQL server has gone away". Gewartet wird
deshalb auf eine echte Abfrage (`SELECT VERSION()`), nicht auf ein Ping.

**Warum die Matrix überhaupt:** Staging läuft auf **MySQL 8.4.10**,
Produktiv auf **MariaDB 10.11.14**. Am 21.09.2026 scheiterte ein Export auf
der einen und lief auf der anderen, und keine der beiden Anlagen hatte je
gesagt, dass sie verschieden sind. Die Matrix ist die Stelle, an der das
auffällt, bevor es ausgeliefert ist.

---

## 3. Hochfahren

```
bash tools/sandbox/hochfahren.sh [--neu] [--php 8.3] [--welche-wurzel]
```

Er fasst zusammen, was vorher drei Aufrufe waren: MariaDB starten, die
Anwendung einrichten oder starten, TLS davor. **Ein Rückgabewert**, und am
Ende eine Zeile, die den Gegenstand nennt — Adresse, HTTP-Code, gemeldete
Fassung, nicht bloß „läuft".

**Ein Server, ein Baum — und mehrere Bäume teilen eine Datenbank** (seit
BR6-01, Nr. 490). `hochfahren.sh` fragt die Befehlszeile des laufenden
Servers, welches `server/` er bedient (`--welche-wurzel` sagt es nur), und
startet ihn um, wenn es ein anderes ist. Ein Arbeitsbaum (`git worktree`)
ohne `config.php` übernimmt `config.php` und `install.lock` des laufenden
Baums, statt neu einzurichten: Das Einrichten löschte die gemeinsame
Datenbank und schrieb einen neuen Server-Anteil, und der Hauptbaum konnte
sich danach nicht mehr anmelden. `pruefen.sh` gibt den Server am Ende
dem Baum zurück, den er vorgefunden hat, auch nach einem Abbruch. Bis dahin
zeigte die Anlage nach dem Löschen des Arbeitsbaums ins Leere (404), und
jede Probe im Hauptbaum scheiterte.

**Der PHP-Server läuft mit vier Arbeitern** (`PHP_CLI_SERVER_WORKERS`, seit
dem Abschluss von P5c; `PHP_ARBEITER` stellt die Zahl, in
`lokal_starten.sh` und `lokal_einrichten.sh`). Mit einem Arbeiter bediente
er eine Anfrage zur Zeit, hinter socat, für einen Browser, der sechs
Verbindungen gleichzeitig und weitere auf Vorrat öffnet. Das hat dreimal
einen Prüfstand rot gefärbt, ohne dass die Anwendung etwas falsch machte:
WebKit hing beim zweiten Anmelden (F-RW-23, Backlog Nr. 301), und zweimal
kam die Bedienprobe nach der Anmeldung nicht an ihre erste Seite
(`net::ERR_TOO_MANY_RETRIES`, RW-04 und der Abschluss von P5c) — die
Anfrage erreichte den Server nie. Die Anwendung zählt nichts im
Prozessspeicher; Sitzungen und Ratenbremsen liegen in Dateien und in der
Datenbank, und Produktiv bedient ohnehin viele Anfragen zugleich.

**Ohne `--neu` wird nicht neu eingerichtet.** `lokal_einrichten.sh` löscht die
Datenbank und `config.php`; das soll niemand aus Versehen auslösen. Steht
eine Installation, wird sie nur gestartet.

**Und dann fragt er das Schema** (seit R4-02, Backlog Nr. 332): dieselbe Frage
wie der Torwächter — `migrationen_lauf()` ohne Ausführen —, und jede offene
Migration ist **rot** mit Kennung und Weg (`--neu`, oder `php
server/update.php`, wenn der Bestand bleiben soll). Anlass: Nach dem
Aufnehmen von `main` stand die Anlage auf dem Schema davor, `login.php`
antwortete trotzdem 200, und eine Probe maß still gegen einen Stand, den es
nirgends gab. Neu eingerichtet wird dabei **nicht** von selbst.

**Zuletzt legt er die Prüfkonten der Rollen Admin und Support an** (seit
R4-08, Backlog Nr. 297): `pruefkonten.sh` unter
`tools/referenzdatensatz/einspielen/` nimmt dieselben Wege wie jedes Konto
und lässt ein fertiges stehen — ohne diesen Schritt käme der Bilderlauf nicht
über die Anmeldung seiner zwei neuen Rollen. Er löscht nichts und läuft
deshalb bei jedem Start; eine Anlage von vor R4-08 bekommt die Konten, ohne
`--neu`.

**`--php 8.3`** beendet den PHP-Server des Containers und fährt die Anwendung
im Abbild `nadoku-php83` weiter, im Netzwerk des Wirts, gegen dieselbe
Datenbank und denselben TLS-Vorbau. Dafür muss das Abbild stehen
(`plattform.sh php83`).

*Gemessen am 21.09.2026: frische Einrichtung auf einer leeren Datenbank,
106 Einsätze und 21 Diensttage eingespielt, `login.php` HTTP **200**,
Fassung 20.26.2, Rückgabewert 0.*

**Eine Lage in `config.php` herstellen** — einen anderen Serverschlüssel,
keinen Anteil — und wieder zurücknehmen: `tools/sandbox/konfig_stellen.php`.
Acht Proben binden es ein — `anteil`, `komplett`, `passkey`, `raten`,
`schluesselwechsel`, `versand`, `wiederherstellung`, `zweitfaktor` — und ein
Weg der Bedienprobe (hier stand bis Nr. 393 „vier", danach „sieben"; gezählt
am 25.10.2026 mit R17-19). Es schreibt die Datei und ruft
`konfig_verwerfen()`, denselben Weg wie die Anwendung, und legt am Ende den
vorigen Stand zurück, auch nach einem Abbruch. **Seit Nr. 393 gehören dazu die
beiden Marken in `app_state`** (`server_key_kennung`, `kdf_anteil_kennung`):
Fehlt eine, legt die Anwendung sie beim nächsten Lesen mit dem Schlüssel an,
der gerade in der Datei steht — und das war bis dahin der der gestellten Lage.
Eine frisch eingerichtete Anlage stand danach auf „abweichend" (gemessen am
25.10.2026 nach der `versandprobe` und der `komplettprobe`). **Die Sicherung
für einen harten Abbruch liegt seit R17-19 im Temp-Verzeichnis**
(`nadoku-konfig-vor-probe-<kennung>.php`, nur für den Besitzer lesbar, der
Pfad steht beim Start auf stderr), nicht mehr als `config.php.vor-probe`
neben der Datei: Dort lag sie im Webverzeichnis, unter einem Namen, den der
Webserver als Text ausliefert (F-R17-55). Wer nach einem `kill -9` eine
verstellte `config.php` findet, legt diese Datei zurück. **Nach dem
Zurücklegen wartet der Rückweg drei Sekunden** (seit Nr. 403), wenn sich die
Datei der Anlage geändert hat: Der Webserver sieht sie erst nach seinem
OPcache-Intervall (6.1), und bis dahin meldete sich die nächste Probe unter
der gestellten Lage an.

---

## 4. Die elf Umgebungswerte

Sie stehen **nicht** im Repositorium, sondern in den Umgebungsvariablen der
Arbeitsumgebung. Hier stehen nur die Namen, und das bleibt so: Ein Wert, der
in der Dokumentation steht, ist keiner mehr.

| Name | Wofür | gemessen 21.09.2026, wo nicht anders genannt |
|---|---|---|
| `NADOKU_STAGING_URL` | Adresse der Prüfanlage | gesetzt, 33 Zeichen |
| `NADOKU_STAGING_KONTO` | **eigenes** Konto der Arbeitsumgebung dort, Rolle **BetreiberIn** (seit 02.11.2026; bis dahin das Prüfkonto der Kette) | gesetzt, 24 Zeichen (02.11.2026) |
| `NADOKU_STAGING_PASS` | dessen Passwort | gesetzt, 24 Zeichen (02.11.2026) |
| `NADOKU_STAGING_TOTP` | Zweitfaktor-Geheimnis dieses Kontos (Base32), seit 02.11.2026 | gesetzt, 39 Zeichen (02.11.2026) |
| `NADOKU_STAGING_WIEDERHERSTELLUNG` | Wiederherstellungsschlüssel dieses Kontos (öffnet die verschlüsselten Daten ohne Passwort, `pat_wrap_rc`), seit 02.11.2026 | gesetzt, 24 Zeichen (02.11.2026) |
| `NADOKU_STAGING_BEHALTEN` | Konten auf Staging, die das Aufräumskript `tools/sandbox/staging_konten.py` **behält** (kommagetrennt; das eigene Konto und `demo@…` bleiben immer). Fehlt der Wert, löscht das Skript nichts (E-KA-65), seit 13.11.2026 | gesetzt, 38 Zeichen (13.11.2026) |
| `NADOKU_STAGING_JOBS_TOKEN` | Aktionen von `jobs.php` — seit Web 23.1.0 das **Kettentoken** (Karte „Auslieferungskette") | gesetzt, 64 Zeichen |
| `_MAIL_URL` | Webmail der Prüfanlage | gesetzt, 17 Zeichen |
| `_MAIL_USER` | Postfach dort | gesetzt, 18 Zeichen |
| `_MAIL_PASS` | dessen Passwort | gesetzt, 20 Zeichen |
| `CIQ_GERAETE_URL` | Gerätedateien des Uhr-SDK | gesetzt, 33 Zeichen |

> **Zwei Zweitfaktoren, zwei Orte.** In der Sandbox rechnen die Werkzeuge mit dem Geheimnis der
> Sandbox, das `tools/zweitfaktor/pruefkonto.php` beim Einrichten einträgt
> (`lokal_einrichten.sh`, Schritt 6b). **`NADOKU_TOTP` muss hier leer
> bleiben** — ist es gesetzt, rechnen die Rechner mit diesem Geheimnis, und
> die Anmeldung an der Sandbox scheitert am Code-Schritt; die Meldung nennt
> die Quelle. Gegen Staging nehmen die Werkzeuge das Geheimnis als
> Schalter (`--admin-totp`): Die Kette reicht `STAGING_TOTP` ihres
> Prüfkontos durch (`tools/zweitfaktor/LIESMICH.md`), die Arbeitsumgebung
> `"$NADOKU_STAGING_TOTP"` ihres eigenen Kontos. **Getrennte Konten sind
> Absicht:** Der Server nimmt keinen Code zweimal, und eine Sitzung, die im
> selben Fenster rechnet wie ein laufender Stufe-2-Lauf, machte ihn rot;
> ebenso misst Stufe 2 einen anderen Bestand, wenn eine Sitzung am selben
> Konto Daten ändert. Wer die Umgebung lesen kann, ist damit BetreiberIn
> auf Staging — tragbar, weil dort nur Testdaten liegen (Bedrohungsmodell,
> „Staging getrennt"). **Die Python-Sitzung der Werkzeuge** (`sitzung.py`)
> geht seit dem 02.11.2026 nur zur örtlichen Anlage am Proxy vorbei; nach
> draußen nimmt sie Proxy und `REQUESTS_CA_BUNDLE` der Umgebung, sonst
> scheiterte sie hier an der Zertifikatskette.

> **Die drei Mailwerte tragen einen führenden Unterstrich und kein Präfix.**
> Sie heißen `_MAIL_URL`, `_MAIL_USER`, `_MAIL_PASS` — nicht
> `NADOKU_STAGING_MAIL_URL`. Wer die Kurzschreibweise `NADOKU_STAGING_URL,
> _KONTO, _PASS, _MAIL_URL` als gemeinsames Präfix liest, sucht drei Werte,
> die es nicht gibt. Deshalb stehen sie hier ausgeschrieben.

**Zwei davon waren am Vormittag des 21.09.2026 falsch** — die Adresse zeigte
auf die stillgelegte Anlage, und zwei Passwörter waren am `#` abgeschnitten,
weil sie ohne Anführungszeichen gesetzt waren. **Kein Werkzeug hat es
gemerkt**; die Prüfläufe meldeten Anmeldefehler und niemand sah die Ursache.
Seither stehen die Passwörter in Anführungszeichen, und `aufbauen.sh` prüft
ab PK-02 jeden der Werte: ist er gesetzt, wie lang ist er, antwortet die
Adresse — **nie wird der Wert ausgegeben**.

**`CIQ_GERAETE_URL`** liegt seit dem 03.09.2026 ebenfalls in den
Umgebungswerten. Prüfen mit `[ -n "$CIQ_GERAETE_URL" ]`, und nur erfragen,
wenn sie fehlt.

### 4.1 Zwei weitere, die der Container NICHT mitbringt

`WEGWERFKONTO` und `WEGWERFPASSWORT` gehören nicht zu den zehn. Sie stehen
in keiner Ausbaustufe, `aufbauen.sh` misst sie nicht, und eine Arbeitsumgebung
ohne sie ist vollständig. Gebraucht werden sie von **genau einer** Probe:
`spaltenregister-wegprobe` (Schritt 15/AP6).

**Warum sie eigene Werte sind und nicht die Prüfkonto-Werte darüber.** Die
Wegprobe **schreibt**: Sie schneidet einen Einsatz und überschreibt einen
zweiten. Auf der Demo wäre das ein zerstörter Vorführbestand, auf dem
Referenzbestand ein zerstörter Vergleichsmaßstab — beides fällt nicht sofort
auf, sondern erst beim nächsten Kreislauf, der dann eine Abweichung meldet,
die keine ist. Ein Wegwerfkonto ist eines, dessen Verlust niemanden stört.

Wer die Probe fahren will, legt sich eines an und setzt die beiden Werte in
der Sitzung. Sie gehören aus demselben Grund nicht ins Repositorium wie die
acht darüber: **Ein eingecheckter Zugang ist ein Zugang.**

---

## 5. Das Netz

### 5.1 Was durchkommt und was nicht

**Nur Port 443.** Kein IMAP, kein SMTP, kein anderer Port nach außen.

| offen | gesperrt |
|---|---|
| Ubuntu-Hauptquellen | `ppa.launchpadcontent.net` (meldet 403) |
| GitHub | `repo.mysql.com` |
| Docker Hub (drosselt, 429 nach rund acht Abrufen) | `php.net` |
| `deb.debian.org` **über HTTPS** | jeder Port außer 443 |
| `cdn.playwright.dev`, `playwright.download.prss.microsoft.com` | |
| `registry.npmjs.org` — für die Anhebung von Playwright (1.3a, 20.10.2026) | |
| Maven Central — **aber gedrosselt**: `repo.maven.apache.org` 13 von 20 Abrufen `429` (24.09.2026) | |
| Googles Spiegel `maven-central.storage-download.googleapis.com` (10 von 10) | |
| Staging und dessen Webmail | |

**Die Drosselung von Maven Central trifft den Android-Bau** (Konzept AR,
F-AR-01): Der unveränderte Stand baute am 24.09.2026 erst im fünften Anlauf,
jedes Mal mit `Received status code 429`. Seither schreibt `aufbauen.sh
android` zwei Dinge — **nur in die Arbeitsumgebung, nicht ins
Repositorium**: `~/.gradle/init.d/spiegel.gradle` setzt Googles Spiegel vor
die Quellen des Projekts (Maven Central bleibt als Rückfall dahinter), und
`~/.gradle/gradle.properties` erhöht die Wiederholungen je Abruf auf zehn.
Der Spiegel liefert dieselben Dateien — die SHA-1 des Robolectric-Abbilds
stimmt auf Spiegel, Central und im Cache überein.

Fällt eine dieser Freigaben weg, scheitert die Beschaffung — und das ist
**ein Befund mit Zahl**, kein stiller Ausfall: welcher Abruf, welche
Antwort, welche Adresse.

### 5.2 Chromium und die Proxy-Zertifizierungsstelle

Der ausgehende Verkehr läuft über einen Proxy mit eigener
Zertifizierungsstelle. Node kennt sie; **Chromium nicht**. Der saubere Weg
(`certutil`, die Stelle in den Zertifikatsspeicher des Browsers legen) wird
vom Auto-Modus als Sicherheitsschwächung abgelehnt.

**Der tragfähige Umweg** leitet die Anfragen des Browsers mit `page.route`
durch den Node-Stack, der die Stelle kennt — **ohne
`ignoreHTTPSErrors`**. Das ist der Unterschied, auf den es ankommt: Der
Umweg prüft das Zertifikat weiterhin, er prüft es nur an einer anderen
Stelle. `ignoreHTTPSErrors` prüfte gar nicht mehr, und eine Prüfanlage, die
man nicht mehr von einer untergeschobenen unterscheiden kann, misst nichts.

**Gebaut mit PK-02**, in `tools/motor.mjs`: `proxyRoute()` legt die Umleitung
auf einen Kontext, `kontextMachen()` trifft die Entscheidung gleich mit.

**Zwei Dinge, die dabei erst die Messung zeigte:**

- **Es sind zwei Engines, nicht eine.** Gemessen gegen die Prüfanlage:
  Chromium `ERR_CERT_AUTHORITY_INVALID`, **Firefox
  `SEC_ERROR_UNKNOWN_ISSUER`**, WebKit HTTP 200 (es nimmt den
  Systemspeicher), Node HTTP 200.
- **Örtliche Adressen dürfen NICHT über die Umleitung laufen.** Der
  Node-Stack schickt auch `127.0.0.1` durch den Proxy, und der kennt den
  Wirt nicht: Mit Umleitung scheiterte `https://127.0.0.1:8443` in allen
  drei Engines. Für die örtliche Anlage ist `ignoreHTTPSErrors` richtig und
  harmlos — die Stelle hat dieser Behälter vor Minuten selbst angelegt, und
  auf 127.0.0.1 sitzt niemand dazwischen. **Nach draußen wäre dasselbe
  falsch.** `kontextMachen()` hält beide Fälle auseinander, damit die Wahl
  nicht in jedem Werkzeug neu getroffen wird.

*Gemessen: 6 von 6 — drei Engines, örtlich und gegen die Prüfanlage,
angemeldet.*

### 5.3 Der Dialog „Schlüsselblatt bestätigen"

Er erscheint alle drei Monate nach der Anmeldung. **Jedes Werkzeug, das sich
anmeldet, muss ihn mit „Später" schließen können** — sonst bleibt es alle
drei Monate an einer Stelle hängen, die mit seiner Messung nichts zu tun
hat, und meldet einen Fehlschlag, den niemand zuordnet.
`blattDialogSchliessen()` in `tools/motor.mjs` übernimmt das seit PK-02,
`anmelden()` ruft es mit.

**Er öffnet sich NACH der Anmeldung, nicht mit ihr.** Gemessen am 21.09.2026
in allen drei Engines: unmittelbar nachdem das Passwortfeld verschwunden ist,
steht `dialog.open` auf `false`, zwei Sekunden später auf `true`. Wer sofort
nachsieht, findet nichts und meldet „kein Dialog" — und stolpert eine Messung
später über ihn. Deshalb wird gewartet, und zwar nur dann, wenn das Element
überhaupt im Markup liegt (der Server bindet es nur ein, wenn er fragen will).

**Und die Adresse taugt nicht als Merkmal:** Nach der Anmeldung steht die
Tagesübersicht **unter `/login.php`** — es gibt keine Umleitung. Eine Prüfung
auf „Adresse enthält login.php nicht mehr" wartet auf etwas, das nie
eintritt. Das verlässliche Merkmal ist das Verschwinden des Passwortfeldes;
gemessene Dauer danach 1,1 s. Dass die Anmeldung überhaupt Zeit braucht,
liegt an der Ableitung im Browser (`KDF_ITER_ZIEL`, heute 600 000 Runden,
während einer Anhebung zweimal; hier stand bis R17-27 „310 000").

---

## 6. Was die Arbeitsumgebung nicht kann

Der wichtigste Abschnitt. Wer hier etwas annimmt, das nicht stimmt, misst
etwas anderes, als er glaubt.

| Nicht möglich | Folge |
|---|---|
| **Mailversand und -empfang** | Nur Port 443. Geprüft werden Warteschlange und Katalog; ob eine Nachricht ankommt, zeigt nur das Webmail der Prüfanlage. |
| **Der Apache des Hosters** | `.htaccess` gilt hier nicht. Punktdateien und `.well-known` misst **allein** die Prüfung auf Staging (`Pruefablauf.md` 2.4). |
| **Plattformverhalten von Produktiv** | Es gibt keine Anlage, die Produktiv nachstellt. Die Plattformmatrix (2.2) misst dieselben Fassungen, nicht dieselbe Anlage. |
| **Ein echtes Gerät** | Kein echter Data Layer, kein echter Schlüsselspeicher, kein gekoppeltes Gerät. Was der Emulator und der Uhr-Simulator dafür können und was nicht, steht in `android/LIESMICH.md` und `tools/uhr-pruefstand/geraete.md`. |
| **Ein echtes Sicherungsziel** | Es wird keine Gegenstelle angefahren, die wirklich außer Haus schreibt. |
| **Ein echter Safari** | Playwrights WebKit ist die Engine, nicht der Browser: ohne Apples Netzstapel, ohne iCloud-Schlüsselbund, ohne die Eigenheiten von iOS. Jede Browserprobe läuft in WebKit (R87); was nur Safari zeigt, bleibt Handprüfung in den Prüflisten (E-DM-04). |
| **Docker ohne Maß** | Docker Hub drosselt anonyme Abrufe. Ein Lauf, der acht Abbilder holt, scheitert beim neunten mit 429 — und das sieht aus wie ein Netzfehler. Am 31.10.2026 kam `mariadb:10.6` über eine Stunde lang nur mit 429; geholt über den Spiegel `mirror.gcr.io/library/mariadb:10.6` und als `mariadb:10.6` markiert (`docker tag`); ob der Digest dem von Docker Hub gleicht, ließ sich nicht prüfen. |

### 6.1 Zwei Fallen, die Zeit kosten

**`python3` ist nicht das Python, für das apt baut.** *(Bis R17-19 stand
hier „3.11"; am 25.10.2026 meldet das Abbild 3.13.17.)* Ein
`apt-get install python3-jsonschema` landet in einem Verzeichnis, das
`python3` nicht liest. Deshalb `pip` mit `--break-system-packages`. Dasselbe
erklärt, warum ein apt-`cryptography` hier nur meistens trägt — der Import
wird geprüft und nur im Fehlerfall nachinstalliert, und zwar seit R17-19 der
ganze Satz aus `tools/sandbox/anforderungen.txt`, mit festen Fassungen und
`--require-hashes` (F-R17-20).

**Der eingebaute PHP-Server liefert nach einer Dateiänderung für einige
Sekunden den alten Stand.** Gemessen am 13.09.2026: dieselbe Anfrage 0 s
nach der Änderung mit dem alten Verhalten, 4 s danach mit dem neuen. **Es
ist OPcache — das des Webservers:** `php -S` richtet sich nach
`opcache.enable` (1), nicht nach `opcache.enable_cli` (Off, gilt nur für
die Kommandozeile), und prüft den Zeitstempel einer Datei höchstens alle
`opcache.revalidate_freq` Sekunden (2). *(Bis zum 02.11.2026 stand hier „Es
ist nicht OPcache" mit dem Verweis auf `enable_cli` — das war die falsche
Einstellung, Konzept PR, F-PR-03.)* Wer eine Serveränderung prüft, startet
den Server vorher neu — sonst misst er den Stand davor und hält ihn für den
danach. Eine Probe, die `config.php` umstellt, wartet aus demselben Grund
nach dem Zurücklegen (`konfig_stellen.php`, Abschnitt 3).

### 6.1a Der Container wird abgeräumt, während die Sitzung wartet

**Gemessen am 16.10.2026 (S11-05e, F-S11-62):** Zweimal hintereinander endete
ein Prüfstandslauf mit `Terminated` — einmal nach 37, einmal nach 41 Minuten,
beide Male im Bilderlauf —, und der Container stand danach frisch da
(`uptime` 0 min). Kein Speichertod (16 GB, davon nach dem Neustart 0,5 GB
belegt; ein OOM hieße `Killed`), keine volle Platte. Beide Male lief der
Prüfstand im Hintergrund, und die Sitzung hatte ihren Zug beendet, um auf
die Benachrichtigung zu warten. Der dritte Lauf, bei dem die Sitzung in
Abschnitten von knapp zehn Minuten auf den Prozess wartete
(`timeout 570 tail --pid=<PID> -f /dev/null`), lief durch. **Eine ruhende
Sitzung schützt einen Hintergrundlauf also nicht.** Ein früherer Lauf am
selben Tag hielt durch — damals kamen laufend Nachrichten herein; wie lange
Ruhe genau reicht, ist nicht gemessen.

**Folge für die Arbeit:** Den Prüfstand (rund 95 Minuten) mit `nohup`
starten, die PID merken und **im Zug** in Abschnitten auf ihn warten, statt
den Zug zu beenden. Wer einen Abbruch findet, fährt nach dem Neustart die
ganze Folge wieder hoch, nicht nur einen Teil:

1. `dockerd` starten, `bash tools/sandbox/hochfahren.sh`;
2. `php server/update.php` — bei offenen Migrationen schließt der
   Torwächter die Anlage, und jede Probe sieht 503 (am 16.10.2026 einmal
   mitten in einem Lauf gesehen; die Ursache war die Schemaprobe, die bis
   Nr. 510 die `config.php` der Anlage für ihre Laufzeit austauschte);
3. `bash tools/sandbox/plattform.sh alles` — ohne das sind die drei
   Datenbankfassungen der Schemaprobe nicht erreichbar;
4. nachsehen, ob `server/.zustand/wartung.lock` (bis Web 23.3.0
   `server/wartung.lock`) liegt.

Ein abgebrochener Lauf hinterlässt Reste: verwaiste Spurzeilen (die
Jobprobe meldete danach 10 statt 7) und Protokollarchive aus dem
Wartungsmodus. Ein abgebrochener Prüfstand ist deshalb kein Bericht — er wird
ganz neu gefahren.

### 6.2 Der Emulator ist eine Eigenschaft des Containers

Er läuft ohne KVM: QEMU übersetzt dann selbst, auf **einem** Kern, und Start
und Aufspielen liegen in Minuten statt Sekunden. **Bevor man ihn
abschreibt, wird `-accel off` versucht** — am 03.09.2026 stand in
`android/LIESMICH.md`, das x86_64-Abbild brauche KVM; es braucht es nicht.
Der Satz verwechselte „startet nicht ohne Weiteres" mit „geht nicht" und
kostete ein ganzes Arbeitspaket ohne Simulatorprüfung.

**Und bevor man ein Abbild abschreibt, wird die AVD angesehen.** Am
25.09.2026 galt das Wear-Abbild mit API 37 als unbrauchbar, weil es ein
`user`-Build ist; tatsächlich lag es an `target=android-0`, das ein
veraltetes `cmdline-tools` in die AVD schrieb (F-AR-18). Die Stufe
`emulator` holt deshalb `cmdline-tools` 23.0, `emulator.sh` berichtigt den
Eintrag, und für `user`-Builds setzt es den Watchdog-Faktor über die
Debug-Ramdisk von AOSP statt über `adb root`.

---

## 7. Herkunft

Konzept PK, freigegeben am 21.09.2026 (E-PK-12, E-PK-29, E-PK-30). Die
Zahlen sind am 21.09.2026 gemessen, die des Moduls `plattform` in einem
Nachbau von Hand. Der Werdegang steht in den Commit-Nachrichten der
PK-Pakete, im Changelog und im Backlog — nicht hier (`Pruefablauf.md` 1,
Grundsatz 6).
