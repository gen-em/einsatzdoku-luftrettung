# Arbeitsumgebung — was sie mitbringt, was nachgeholt wird, was sie nicht kann

*Prüfablauf: `Pruefablauf.md` · Architektur und Betrieb: `Technik.md` · Arbeitsanweisung: `CLAUDE.md`.*

Die Arbeit an diesem Repositorium findet in einem **Wegwerf-Container** statt: Er entsteht mit der Sitzung, und alles,
was nicht im Repositorium liegt, holt er sich jedes Mal neu. Dieses Dokument sagt, **was er mitbringt**, **wie das
Fehlende beschafft wird** und **was auch danach nicht geht** (6).

---

## 1. Was der Container mitbringt

**Das Abbild wechselt ohne Ankündigung.** Es gilt die Messung (`php -v`, `python3 -V`, `docker -v`), nicht dieser
Absatz; eine Probe, die gestern grün war, kann am Wechsel rot werden.

**Im Abbild vorhanden** (28.10.2026): PHP 8.3.6 mit `pdo_mysql`, `mysqli`, `openssl`, `gd`, `zip`, `mbstring`; Node 22.22
samt einem Playwright und dessen Chromium unter `/opt/pw-browsers/`; Python 3.13 mit `requests` und `cryptography`; Java,
`socat`, `zip`, `unzip`, `git`, `curl`, `openssl`, Docker 29.9. Vier Kerne, 15 GB Speicher.

**Was fehlen kann, und wer es braucht.** `aufbauen.sh` prüft je Stück und holt nur, was fehlt:

| Stück | wer es braucht |
|---|---|
| **MariaDB** | jede Browserprobe, beide Kreisläufe, Bedienprobe, Wartungsprobe, `lokal_einrichten.sh` |
| **ImageMagick** (`convert`, `compare`), **rsvg-convert** (`librsvg2-bin`) | `tools/erzeugen/uhr-bilder.sh` und jeder Bildvergleich |
| **cmark-gfm** | die Quelltextprüfungen `handbuch` und `bestand` |
| **Python `jsonschema`** | `tools/referenzdatensatz/quelldaten/pruefen.py` |
| **Python `pyftpdlib`, `paramiko`, `pyopenssl`** | die Gegenstellen der Versandprobe (`tools/proben/versand/gegenstellen.py`) |
| **Playwright in der Fassung `PW_FASSUNG` und seine drei Engines** (1.3) | jede Browserprobe (`Pruefablauf.md` 1, Grundsatz 8) |
| **Systembibliotheken für WebKit** (Liste in `aufbauen.sh`) | jede Probe in WebKit; Firefox startet ohne sie |
| **Android-SDK** (Plattform 37.0, Build-Tools 36.0.0, `cmdline-tools` 23.0) | `./gradlew build` im Ordner `android/` |
| **Emulator, Abbilder API 37, `lz4`, `cpio`, `libpulse0`** | `android/werkzeuge/emulator.sh` |
| **Uhr-SDK und Gerätedateien** | `tools/uhr-pruefstand/` |

### 1.1 Warum alle drei Engines dazugehören

Die Oberfläche hängt an Container-Abfragen, `:has()` und `dvh`. Eine Engine, die eines davon nicht kann, fiele sonst
lautlos durch jede Prüfung, und manche Breite rechnet nur WebKit anders. Die Motorwahl steht an einer Stelle,
`tools/motor.mjs`.

### 1.2 Eine Beschaffung

`tools/sandbox/aufbauen.sh` ist die eine Beschaffung; der Sitzungshook `.claude/hooks/session-start.sh` ruft sie mit
`web`. Startet WebKit nicht, nennt Playwright die fehlenden Paketnamen selbst, und `aufbauen.sh` gibt diese Meldung aus.

### 1.3 Playwright und die Engines

`aufbauen.sh web` holt zuerst die Bibliotheken, dann Playwright in der Fassung `PW_FASSUNG`, dann `playwright install
chromium firefox webkit`. Der Nachweis prüft die Fassung und startet alle drei Engines einzeln.

- **Die Fassung steht einmal**, in der Zeile `PW_FASSUNG` von `tools/sandbox/aufbauen.sh`. Stufe 2 auf GitHub liest sie
  dort und ist rot, wenn ihre Sperrdatei (`tools/kette/stufe2-npm/`) eine andere nennt. Wer die Fassung anhebt, erzeugt
  die Sperrdatei im selben Zug neu (`tools/kette/LIESMICH.md`).
- **Das Playwright des Abbilds benutzt kein Prüfmittel.** `aufbauen.sh` installiert nach `/opt/playwright-<Fassung>` und
  biegt den Verweis unter `/opt/node22/lib/node_modules/` um; die Rückfallpfade der Werkzeuge gelten damit weiter.
- **Wer `PLAYWRIGHT_MODUL` setzt**, bekommt keine Anhebung. Der Nachweis misst die Fassung trotzdem.
- **Die Engines kommen von `cdn.playwright.dev`**, und die Netzrichtlinie der Umgebung muss diesen Host zulassen
  („Allowed domains" in den Einstellungen der Umgebung). Ohne ihn antwortet der Proxy 403, und auch `hochfahren.sh`
  richtet nicht ein, weil das Admin-Passwort im Browser gesetzt wird. Eine gesperrte Adresse wird gemeldet, nicht
  umgangen.

---

## 2. Die fünf Ausbaustufen und das Modul

`tools/sandbox/aufbauen.sh <web|android|emulator|uhr|plattform|alles>` stellt eine fest beschriebene Ausbaustufe her,
idempotent, und **misst nach, was steht**.

| Stufe | Enthält | Wofür |
|---|---|---|
| `web` | MariaDB, PHP, **drei** Engines, Python-Pakete, die elf Umgebungswerte geprüft | jede Änderung unter `server/`, `docs/`, `tools/` |
| `android` | `web` plus Android-SDK, JDK 21 geprüft, Gradle über Googles Spiegel mit mehr Wiederholungen (5.1). Kein Emulator-Abbild | Änderungen unter `android/` |
| `emulator` | `android` plus Emulator, Abbilder mit API 37 (Handy `google_apis`, Uhr `android-wear-signed`), die AVDs `handy37` und `uhr37` und die Debug-Ramdisk der Uhr. Rund 9 GB, und der Start einer AVD verlangt **weitere 7,4 GB frei**. Nicht in `alles` | den Emulatorlauf (`android/LIESMICH.md`) |
| `uhr` | `web` plus Uhr-SDK, Gerätedateien, Simulator-Bibliotheken | Änderungen unter `watch/` |
| `alles` | `web`, `android`, `uhr` plus das Modul `plattform` | Hauptstufe, Abnahmen |
| Modul `plattform` | PHP 8.3.33, MariaDB 10.6, MySQL 8.0, MySQL 8.4.0 | Hauptstufe; einzeln nachladbar |

### 2.1 Die Nachweistabelle

Jeder Lauf endet mit einer Tabelle, die **je Stück die Fassung nennt**: die drei Engines einzeln, davor die Fassung von
Playwright gegen `PW_FASSUNG`, die Umgebungswerte mit ihrer Länge, nie mit ihrem Wert. „3 Browser da" sagt nicht, welcher
fehlt.

### 2.2 Das Modul `plattform`

```
bash tools/sandbox/plattform.sh [php83|mariadb106|mysql80|mysql84|alles|schema|--aus]
```

Alle vier Stücke laufen über Docker; die Datenbanken liegen auf den Ports 3310 (MariaDB 10.6), 3307 (MySQL 8.0) und 3308
(MySQL 8.4.0), neben der örtlichen MariaDB auf 3306. `schema` fährt `tools/schemaprobe/` je Fassung. Das PHP-Abbild
braucht nur `hochfahren.sh --php 8.3`.

- **Der Docker-Dienst läuft nicht von selbst:** `dockerd >/tmp/dockerd.log 2>&1 &`.
- **Das PHP-Abbild braucht die Zertifizierungsstellen des Wirts.** Das Werkzeug kopiert sie aus
  `/usr/local/share/ca-certificates/` in den Bauplatz. Löst der Bau-Behälter `deb.debian.org` nicht auf, baut es nicht.
- **Beim Warten auf MySQL zählt eine echte Abfrage**, kein Ping: Der Einstiegspunkt startet den Dienst nach dem
  Einrichten neu.

Die Matrix gibt es, weil Staging auf MySQL 8.4 läuft und Produktiv auf MariaDB 10.11. Hier fällt ein Unterschied auf,
bevor er ausgeliefert ist.

---

## 3. Hochfahren

```
bash tools/sandbox/hochfahren.sh [--neu] [--php 8.3] [--welche-wurzel]
```

Startet MariaDB, richtet die Anwendung ein oder startet sie, setzt TLS davor. **Ein Rückgabewert**, und am Ende eine
Zeile mit Adresse, HTTP-Code und gemeldeter Fassung.

- **Ohne `--neu` wird nicht neu eingerichtet.** `lokal_einrichten.sh` löscht die Datenbank und `config.php`.
- **Eine offene Migration ist rot**, mit Kennung und Weg: `--neu`, oder `php server/update.php`, wenn der Bestand bleiben
  soll. Ohne diese Frage antwortete `login.php` mit 200, und eine Probe mäße gegen ein Schema von gestern.
- **Ein Server, ein Baum, eine Datenbank.** Bedient der laufende Server ein anderes `server/` (`--welche-wurzel` sagt
  es), startet er um. Ein Arbeitsbaum (`git worktree`) ohne `config.php` übernimmt `config.php` und `install.lock` des
  laufenden Baums. `pruefen.sh` gibt den Server am Ende dem Baum zurück, den er vorgefunden hat.
- **Der PHP-Server läuft mit vier Arbeitern** (`PHP_ARBEITER`). Mit einem bediente er eine Anfrage zur Zeit, und ein
  Browser mit sechs Verbindungen färbte den Prüfstand grundlos rot.
- **Zuletzt legt er die Prüfkonten der Rollen Admin und Support an** (`pruefkonten.sh` unter
  `tools/referenzdatensatz/einspielen/`); ein fertiges lässt er stehen.
- **`--php 8.3`** fährt die Anwendung im Abbild `nadoku-php83`, gegen dieselbe Datenbank und denselben TLS-Vorbau. Dafür
  muss das Abbild stehen (`plattform.sh php83`).

**Eine Lage in `config.php` herstellen** (anderer Serverschlüssel, kein Anteil) und wieder zurücknehmen:
`tools/sandbox/konfig_stellen.php`, von mehreren Proben eingebunden. Es stellt am Ende Datei **und** die Marken
`server_key_kennung` und `kdf_anteil_kennung` in `app_state` zurück, auch nach einem Abbruch, und wartet dann drei
Sekunden, weil der Webserver die Datei erst nach seinem OPcache-Intervall sieht (6.1). Nach einem `kill -9` liegt die
Sicherung als `nadoku-konfig-vor-probe-<kennung>.php` im Temp-Verzeichnis; der Pfad stand beim Start auf stderr.

---

## 4. Die elf Umgebungswerte

Sie stehen **nicht** im Repositorium, sondern in den Umgebungsvariablen der Arbeitsumgebung. Hier stehen nur die Namen.

| Name | Wofür |
|---|---|
| `NADOKU_STAGING_URL` | Adresse der Prüfanlage |
| `NADOKU_STAGING_KONTO` | **eigenes** Konto der Arbeitsumgebung dort, Rolle **BetreiberIn** |
| `NADOKU_STAGING_PASS` | dessen Passwort |
| `NADOKU_STAGING_TOTP` | dessen Zweitfaktor-Geheimnis (Base32) |
| `NADOKU_STAGING_WIEDERHERSTELLUNG` | dessen Wiederherstellungsschlüssel |
| `NADOKU_STAGING_BEHALTEN` | Konten auf Staging, die `tools/sandbox/staging_konten.py` **behält** (kommagetrennt; das eigene und `demo@…` bleiben immer). Fehlt der Wert, löscht das Skript nichts |
| `NADOKU_STAGING_JOBS_TOKEN` | Kettentoken für `jobs.php` |
| `_MAIL_URL` | Webmail der Prüfanlage |
| `_MAIL_USER` | Postfach dort |
| `_MAIL_PASS` | dessen Passwort |
| `CIQ_GERAETE_URL` | Gerätedateien des Uhr-SDK |

- **Die drei Mailwerte tragen einen führenden Unterstrich und kein Präfix.**
- **Passwörter stehen in Anführungszeichen**, sonst schneidet ein `#` sie ab. `aufbauen.sh` prüft jeden Wert: gesetzt,
  Länge, antwortet die Adresse. Der Wert selbst wird **nie ausgegeben**.
- **Zwei Zweitfaktoren, zwei Orte.** Örtlich rechnen die Werkzeuge mit dem Geheimnis, das `tools/zweitfaktor/pruefkonto.php`
  beim Einrichten einträgt; **`NADOKU_TOTP` muss hier leer bleiben**, sonst scheitert die Anmeldung am Code-Schritt.
  Gegen Staging nehmen sie es als Schalter (`--admin-totp`).
- **Getrennte Konten für Kette und Arbeitsumgebung sind Absicht:** Der Server nimmt keinen Code zweimal, und eine Sitzung
  am Konto der Kette machte einen laufenden Stufe-2-Lauf rot. Wer die Umgebung lesen kann, ist BetreiberIn auf Staging;
  tragbar, weil dort nur Testdaten liegen.

### 4.1 Zwei weitere, die der Container NICHT mitbringt

`WEGWERFKONTO` und `WEGWERFPASSWORT` braucht genau eine Probe, `spaltenregister-wegprobe`. Sie **schreibt**: Sie
schneidet einen Einsatz und überschreibt einen zweiten, und das darf weder den Demo- noch den Referenzbestand treffen. Wer
sie fahren will, legt ein Konto an, dessen Verlust niemanden stört, und setzt die beiden Werte in der Sitzung.

---

## 5. Das Netz

### 5.1 Was durchkommt und was nicht

**Nur Port 443.** Kein IMAP, kein SMTP, kein anderer Port nach außen.

| offen | gesperrt |
|---|---|
| Ubuntu-Hauptquellen, `deb.debian.org` über HTTPS | `ppa.launchpadcontent.net` |
| GitHub | `repo.mysql.com` |
| Docker Hub (drosselt anonyme Abrufe mit 429) | `php.net` |
| `cdn.playwright.dev`, `playwright.download.prss.microsoft.com`, `registry.npmjs.org` | jeder Port außer 443 |
| Maven Central (drosselt mit 429) und Googles Spiegel `maven-central.storage-download.googleapis.com` | |
| Staging und dessen Webmail | |

**Gegen die Drosselung von Maven Central** schreibt `aufbauen.sh android` zwei Dateien, nur in die Arbeitsumgebung:
`~/.gradle/init.d/spiegel.gradle` setzt Googles Spiegel vor die Quellen des Projekts, `~/.gradle/gradle.properties` erhöht
die Wiederholungen je Abruf.

Fällt eine Freigabe weg, scheitert die Beschaffung, und das ist **ein Befund mit Zahl**: welcher Abruf, welche Antwort,
welche Adresse.

### 5.2 Die Engines und die Proxy-Zertifizierungsstelle

Der ausgehende Verkehr läuft über einen Proxy mit eigener Zertifizierungsstelle. Node und WebKit kennen sie, **Chromium
und Firefox nicht**. `proxyRoute()` in `tools/motor.mjs` leitet deren Anfragen mit `page.route` durch den Node-Stack,
**ohne `ignoreHTTPSErrors`**: Das Zertifikat wird weiterhin geprüft, nur an einer anderen Stelle.

**Örtliche Adressen laufen nicht über die Umleitung**, denn der Proxy kennt `127.0.0.1` nicht. Dort ist
`ignoreHTTPSErrors` richtig, weil dieser Container die Stelle selbst angelegt hat; nach draußen wäre es falsch.
`kontextMachen()` hält beide Fälle auseinander.

### 5.3 Der Dialog „Schlüsselblatt bestätigen"

Er erscheint alle drei Monate nach der Anmeldung, und jedes Werkzeug, das sich anmeldet, schließt ihn mit „Später"
(`blattDialogSchliessen()` in `tools/motor.mjs`, von `anmelden()` mitgerufen). Zwei Fallen:

- **Er öffnet sich rund zwei Sekunden nach der Anmeldung**, nicht mit ihr. Gewartet wird nur, wenn das Element im Markup
  liegt.
- **Die Adresse taugt nicht als Merkmal:** Nach der Anmeldung steht die Tagesübersicht unter `/login.php`. Verlässlich ist
  das Verschwinden des Passwortfeldes.

---

## 6. Was die Arbeitsumgebung nicht kann

Wer hier etwas annimmt, das nicht stimmt, misst etwas anderes, als er glaubt.

| Nicht möglich | Folge |
|---|---|
| **Mailversand und -empfang** | Geprüft werden Warteschlange und Katalog; ob eine Nachricht ankommt, zeigt nur das Webmail der Prüfanlage. |
| **Der Apache des Hosters** | `.htaccess` gilt hier nicht. Punktdateien und `.well-known` misst **allein** die Prüfung auf Staging (`Pruefablauf.md` 2.4). |
| **Plattformverhalten von Produktiv** | Die Plattformmatrix (2.2) misst dieselben Fassungen, nicht dieselbe Anlage. |
| **Ein echtes Gerät** | Kein echter Data Layer, kein echter Schlüsselspeicher, kein gekoppeltes Gerät (`android/LIESMICH.md`, `tools/uhr-pruefstand/geraete.md`). |
| **Ein echtes Sicherungsziel** | Es wird keine Gegenstelle angefahren, die wirklich außer Haus schreibt. |
| **Ein echter Safari** | Playwrights WebKit ist die Engine, nicht der Browser: ohne Apples Netzstapel, ohne iCloud-Schlüsselbund, ohne die Eigenheiten von iOS. Das bleibt Handprüfung. |
| **Docker ohne Maß** | Docker Hub antwortet nach einigen Abrufen mit 429, und das sieht aus wie ein Netzfehler. Ausweg: der Spiegel `mirror.gcr.io/library/…`, danach `docker tag`. |

### 6.1 Zwei Fallen, die Zeit kosten

**`python3` ist nicht das Python, für das apt baut.** Ein `apt-get install python3-jsonschema` landet in einem
Verzeichnis, das `python3` nicht liest. `aufbauen.sh` installiert deshalb mit `pip --break-system-packages` den ganzen Satz
aus `tools/sandbox/anforderungen.txt`, mit festen Fassungen und `--require-hashes`.

**Der eingebaute PHP-Server liefert nach einer Dateiänderung für einige Sekunden den alten Stand.** Das ist OPcache:
`php -S` richtet sich nach `opcache.enable` und prüft den Zeitstempel einer Datei höchstens alle
`opcache.revalidate_freq` Sekunden. Wer eine Serveränderung prüft, startet den Server vorher neu.

### 6.1a Der Container wird abgeräumt, während die Sitzung wartet

Ein Hintergrundlauf schützt eine ruhende Sitzung **nicht**: Beendet sie ihren Zug und wartet auf die Benachrichtigung,
wird der Container nach gut einer halben Stunde abgeräumt, und der Lauf endet mit `Terminated`. Deshalb den Prüfstand mit
`nohup` starten, die PID merken und **im Zug** in Abschnitten auf ihn warten (`timeout 570 tail --pid=<PID> -f
/dev/null`).

Nach einem Neustart die ganze Folge:

1. `dockerd` starten, `bash tools/sandbox/aufbauen.sh web`, `bash tools/sandbox/hochfahren.sh`;
2. `php server/update.php`; bei offenen Migrationen schließt der Torwächter die Anlage, und jede Probe sieht 503;
3. `bash tools/sandbox/plattform.sh alles`, sonst fehlen der Schemaprobe drei Datenbanken;
4. nachsehen, ob `server/.zustand/wartung.lock` liegt.

Ein abgebrochener Lauf hinterlässt Reste (verwaiste Spurzeilen, Protokollarchive). Er ist kein Bericht und wird ganz neu
gefahren.

### 6.2 Der Emulator ist eine Eigenschaft des Containers

Er läuft ohne KVM: QEMU übersetzt selbst, auf **einem** Kern, und Start und Aufspielen liegen in Minuten. **Bevor man ihn
abschreibt, wird `-accel off` versucht.** **Und bevor man ein Abbild abschreibt, wird die AVD angesehen:** Ein veraltetes
`cmdline-tools` schreibt `target=android-0` hinein, und die AVD startet nicht. `emulator.sh` berichtigt den Eintrag und
setzt für `user`-Builds den Watchdog-Faktor über die Debug-Ramdisk statt über `adb root`.
