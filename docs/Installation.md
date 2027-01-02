# Gen-EM NAdoku — Installation und Selbsthosting

Für alle, die eine eigene Anlage aufsetzen. Du brauchst Webspace mit PHP und MySQL, Zugriff auf die Dateien und rund
eine halbe Stunde. Was danach im Betrieb anfällt, steht im [Betreiberhandbuch](Betreiberhandbuch.md), wie die
Anwendung innen gebaut ist, in `docs/Technik.md`.

Der kürzeste Weg sind die Abschnitte 1 bis 3. Alles ab Abschnitt 4 ist nur nötig, wenn du es willst.

| Abschnitt | Wofür |
|---|---|
| 1 | Was der Server können muss |
| 2 | Einrichten |
| 3 | Aktualisieren |
| 4 | Andere Webserver als Apache |
| 5 | Garmin-Uhr mit deiner Anlage |
| 6 | Eigene Android-App |
| 7 | Automatisch ausliefern mit GitHub |
| 8 | Wenn etwas nicht klappt |

## 1. Voraussetzungen

**Muss.** Der Einrichter prüft diese Liste selbst und hält an, wenn etwas fehlt.

| Was | Wert |
|---|---|
| PHP | 8.2 oder neuer, mit `pdo_mysql`, `openssl`, `mbstring`, `zip`, `zlib` |
| Grenzen | `memory_limit` ab 64 MB, `max_execution_time` ab 30 s, `post_max_size` und `upload_max_filesize` ab 2 MB |
| Datenbank | MySQL ab 8.0 oder MariaDB ab 10.6, mit InnoDB und `utf8mb4`; eine **leere** Datenbank und ein Zugang, der darin alles darf |
| Verbindungen | mindestens 10 gleichzeitig (`max_user_connections`) |
| HTTPS | gültiges Zertifikat; ohne HTTPS verschlüsselt der Browser nicht, und Uhr und Handy senden nicht |
| Schreibrechte | PHP darf im Anwendungsverzeichnis Dateien anlegen |

**Empfohlen.** PHP ab 8.3 mit OPcache, 50 Verbindungen, ein Zeitgeber (Cron) und ein Postfach für ausgehende E-Mails.
Ohne E-Mail läuft die Anlage, aber niemand kann sein Passwort selbst zurücksetzen.

**Eine Adresse nur für die Anlage.** Nimm eine eigene Subdomain, zum Beispiel `nadoku.example.org`, deren
Wurzelverzeichnis die Anwendung ist. Ein Unterordner einer bestehenden Seite ist nicht vorgesehen.

Apache wertet die mitgelieferte `.htaccess` aus. Nutzt du nginx oder Caddy, lies vorher [Abschnitt 4](#4-andere-webserver-als-apache):
Ohne die Regeln dort sind Dateien abrufbar, die niemand sehen soll.

## 2. Einrichten

### 2.1 Dateien hochladen

1. Lade das Repositorium herunter und entpacke es.
2. Kopiere die Dokumente, die die Anwendung anzeigt, in den Ordner der Anwendung:

   ```bash
   cp docs/Handbuch.md docs/Betreiberhandbuch.md docs/Was-ist-NAdoku.md server/doku/
   cp -r docs/bilder server/doku/
   ```

3. Lade den **Inhalt** von `server/` in das Wurzelverzeichnis deiner Subdomain, samt der versteckten Datei
   `.htaccess`. FTPS, SFTP und rsync sind gleichwertig. Alles andere aus dem Repositorium gehört nicht auf den Server.

Lässt du Schritt 2 aus, läuft die Anwendung, aber das „?" zeigt „Dieses Dokument fehlt".

### 2.2 Den Einrichter ausfüllen

Mach das gleich nach dem Hochladen. Solange die Anlage nicht eingerichtet ist, steht das Formular offen.

1. Rufe `https://nadoku.example.org/install.php` auf, mit deiner Adresse.
2. **Nachweis:** Im Anwendungsverzeichnis liegt jetzt eine Datei `install-nachweis-….txt`. Trag die Zeichenfolge aus
   ihrem Namen ein. Damit belegst du, dass du an die Dateien kommst.
3. **Datenbank**, **Zugang der BetreiberIn** und **Anwendung** ausfüllen. Die Basis-URL ist die Adresse aus Schritt 1
   ohne `install.php` und ohne Schrägstrich am Ende. **SMTP** darf leer bleiben und lässt sich später in der
   `config.php` nachtragen.
4. **„Einrichten"**. Meldet die Seite etwas, steht dabei, was gemessen wurde und was gebraucht wird.
5. **„Passwort jetzt festlegen"** und dem Weg folgen. Der Link gilt 24 Stunden.

Die Seite zeigt dabei einmal deinen Wiederherstellungsschlüssel. Drucke ihn aus; verloren ist er nicht wieder zu
beschaffen, und ohne Schlüssel und Passwort sind deine Patientendaten nicht lesbar.

### 2.3 Abschließen

1. Lösche `install.php` vom Server. Gesperrt ist der Einrichter ohnehin, sobald `install.lock` da ist.
2. Sichere die neue Datei `config.php` an einem getrennten Ort. Sie enthält die Datenbankzugänge und **zwei
   Schlüssel, die es nur dort gibt**. Gib sie nie in ein Repositorium.
3. Arbeite im Betreiberhandbuch [Nach der Einrichtung](Betreiberhandbuch.md#nach-der-einrichtung) ab: Zweitfaktor,
   Schlüsselblatt, Backup, Zeitgeber, Rechtstexte, zweite BetreiberIn.

### 2.4 Was in der `config.php` steht

Der Einrichter schreibt die Datei; später änderst du sie mit einem Editor auf dem Server. Jede Angabe ist in
`server/config.example.php` beschrieben.

| Angabe | Wofür |
|---|---|
| `db` | Zugang zur Datenbank |
| `app.base_url` | Adresse der Anlage. Links in E-Mails und Passkeys hängen daran |
| `app.timezone` | Zeitzone der Anzeige; gespeichert wird immer UTC |
| `app.umgebung`, `mail.betreff_praefix` | Kennzeichen einer Testanlage, siehe [Betreiberhandbuch](Betreiberhandbuch.md#eine-testanlage-kennzeichnen) |
| `smtp` | Postausgang. Port 465 mit TLS |
| `netz.vertrauenswuerdige_proxys` | nur hinter einem Reverse Proxy oder DDoS-Schutz: dessen Adressen. Fehlen sie, zählt der Ratenschutz alle als eine Person und sperrt alle gemeinsam |
| `server_key`, `kdf_anteil` | die zwei Schlüssel. Nie von Hand ändern, nur über Betrieb → Servereinstellungen |

## 3. Aktualisieren

Den Ablauf mit Sichern, Wartungsmodus und Kontrolle beschreibt das Betreiberhandbuch unter
[Ein Update einspielen](Betreiberhandbuch.md#ein-update-einspielen). Hier steht, wie die Dateien hinaufkommen.

1. Neue Fassung herunterladen und die Dokumente kopieren wie in 2.1.
2. Den Inhalt von `server/` über den alten Stand laden. **Diese sieben Dinge darf kein Abgleich löschen oder
   überschreiben:** `config.php`, `install.lock`, `install.php`, `.zustand/`, `.sitzungen/`, `sicherungen/`, `apk/`.
3. **Betrieb → Updates** öffnen und **„Ausstehende ausführen"**.

Mit rsync in einem Befehl; `--delete` räumt dabei Dateien weg, die es in der neuen Fassung nicht mehr gibt:

```bash
rsync -rlt --delete \
  --exclude=/config.php --exclude=/install.lock --exclude=/install.php \
  --exclude=/.zustand/ --exclude=/.sitzungen/ --exclude=/sicherungen/ --exclude=/apk/ \
  server/ benutzer@server:/pfad/zur/anlage/
```

Fahre ihn beim ersten Mal mit `--dry-run` und lies, was er löschen würde.

**Zurück auf eine ältere Fassung** geht nur ohne Weiteres, solange dazwischen kein Datenbank-Update lag. Sonst
brauchst du das Komplett-Backup von vorher.

## 4. Andere Webserver als Apache

Die Anwendung schreibt ihre Sicherheitskopfzeilen selbst. Die Sperren aus `server/.htaccess` muss der Webserver
nachbilden. Für nginx mit PHP-FPM:

```nginx
server {
    listen 443 ssl;
    server_name nadoku.example.org;
    root /var/www/nadoku;
    index index.php;
    client_max_body_size 20m;

    ssl_certificate     /pfad/fullchain.pem;
    ssl_certificate_key /pfad/privkey.pem;

    location ~ ^/(apk|demo|migrations|sicherungen)(/|$) { deny all; }
    location ~ /\.(?!well-known/)                       { deny all; }
    location ~* ^/#?config\.php                         { deny all; }
    location ~ ^/(config\.example\.php|schema\.sql|db\.php|smtp\.php|auth_guard\.php|install\.lock)$ { deny all; }
    location ~ _(lib|teile|dialog)\.php$                { deny all; }
    location ~ ^/(install-nachweis|wiederher-nachweis|zweitfaktor-notweg)-.*\.txt$ { deny all; }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_pass unix:/run/php/php-fpm.sock;
    }
    location ~ \.webmanifest$ { default_type application/manifest+json; }
}
server {
    listen 80;
    server_name nadoku.example.org;
    return 301 https://$host$request_uri;
}
```

**Prüfe die Sperren,** gleich welcher Webserver es ist. Jeder dieser Abrufe muss **403** oder **404** liefern, die
Anmeldung **200**:

```bash
A=https://nadoku.example.org
for p in config.php install.lock schema.sql db.php konto_lib.php .zustand/ .sitzungen/ sicherungen/ demo/ migrations/; do
  curl -s -o /dev/null -w "%{http_code}  $p\n" "$A/$p"
done
curl -s -o /dev/null -w "%{http_code}  login.php\n" "$A/login.php"
```

Verzeichnislisten schaltest du am besten ganz ab (`Options -Indexes` bei Apache; bei nginx sind sie es schon).

## 5. Garmin-Uhr mit deiner Anlage

Dafür musst du nichts bauen. Die App aus dem Connect IQ Store spricht mit jeder Anlage:

1. **„NAdoku"** aus dem Connect IQ Store auf der Uhr installieren.
2. In der Garmin-Connect-App die Einstellungen von NAdoku öffnen und unter **„Server-Adresse"** nur den Rechnernamen
   eintragen, zum Beispiel `nadoku.example.org`.
3. Koppeln, wie im Handbuch unter [Eine Garmin-Uhr koppeln](Handbuch.md#eine-garmin-uhr-koppeln).

Das gilt für jede Person, die deine Anlage nutzt. Soll deine Adresse schon voreingestellt sein, brauchst du eine
eigene App: Adresse in `watch/resources/settings/properties.xml` ändern, eine eigene App-ID in `watch/manifest.xml`
eintragen und mit dem Connect-IQ-SDK bauen (`docs/Technik.md`, Kapitel zur Uhr-App).

## 6. Eigene Android-App

Die Handy-App gehört fest zu **einer** Anlage; die Adresse lässt sich in der App nicht ändern. Für deine Anlage baust
du sie selbst. Gebraucht werden JDK 21 und das Android SDK (Plattform 37.0, Build-Tools 36.0.0); Gradle holt sich der
Bau allein.

1. **Einmal einen Schlüssel erzeugen** und gut verwahren. Jede spätere Fassung muss damit signiert sein. Mit einem
   anderen Schlüssel lässt sich kein Update installieren, nur neu aufspielen, und dabei gehen ungesendete Daten
   verloren.

   ```bash
   keytool -genkeypair -keystore android/meine-anlage.jks -alias nadoku \
           -keyalg RSA -keysize 4096 -validity 10000
   ```

2. Im Ordner `android/` eine Datei **`signatur.properties`** anlegen. Datei und Schlüssel gehören nicht ins Repositorium; `.gitignore`
   schließt beide aus.

   ```properties
   speicherDatei=meine-anlage.jks
   speicherPasswort=…
   schluesselName=nadoku
   schluesselPasswort=…
   ```

   Beide Passwörter sind dasselbe, nämlich das, nach dem `keytool` gefragt hat.

3. **Bauen**, mit deiner Adresse:

   ```bash
   cd android
   ./gradlew :handy:assembleRelease :uhr:assembleRelease \
             -Pnadoku.serverBasis=https://nadoku.example.org/
   ```

4. **Ablegen:** `handy/build/outputs/apk/release/handy-release.apk` als `nadoku-X.Y.Z.apk` und
   `uhr/build/outputs/apk/release/uhr-release.apk` als `nadoku-uhr-X.Y.Z.apk` in den Ordner `apk/` auf dem Server.
   Die Fassung steht in `android/version.properties`.
5. Unter **Einstellungen → Geräte** erscheint die Karte „NAdoku für Android" mit beiden Dateien.

Handy- und Wear-OS-App müssen aus demselben Bau mit demselben Schlüssel kommen, sonst stellt Android zwischen ihnen
nichts zu. Ist auf dem Handy schon eine App mit fremdem Schlüssel, muss sie zuerst weg.

Die App trägt Namen und Zeichen von Gen-EM NAdoku. Was das für eine Weitergabe heißt, steht in `docs/Lizenzen.md`.

## 7. Automatisch ausliefern mit GitHub

Nur sinnvoll, wenn du selbst am Code arbeitest. Die Arbeitsläufe unter `.github/workflows/` liefern einen Push auf
`main` an eine Testanlage und einen Tag `web-vX.Y.Z` nach deiner Freigabe an die Produktivanlage. Du brauchst also
**zwei** Anlagen, beide nach Abschnitt 2 eingerichtet, und je einen FTPS-Zugang, der nur das Verzeichnis seiner
Anlage sieht.

1. Repositorium übernehmen und unter **Settings → Environments** die Umgebungen `staging` und `produktion` anlegen.
   Trag bei `produktion` dich selbst als **Required reviewer** ein.
2. Auf jeder Anlage unter **Betrieb → Hintergrundjobs**, Karte „Auslieferungskette", ein Token erzeugen.
3. Die Werte eintragen. Setze sie **nur** an der Umgebung und nie zusätzlich am Repositorium: Sonst fällt ein
   fehlender Wert nicht auf.

   | Umgebung | Secrets | Variables |
   |---|---|---|
   | `staging` | `FTP_SERVER`, `FTP_USERNAME`, `FTP_PASSWORD`, `JOBS_TOKEN`, `STAGING_KONTO`, `STAGING_PASS`, `STAGING_TOTP` | `FTP_ZIELPFAD`, `FTP_STATE_PFAD`, `STAGING_URL` |
   | `produktion` | `FTP_SERVER`, `FTP_USERNAME`, `FTP_PASSWORD`, `JOBS_TOKEN` | `FTP_ZIELPFAD`, `FTP_STATE_PFAD`, `PRODUKTION_URL` |
   | Repositorium | | `WACHE_BASIS`, derselbe Wert wie `PRODUKTION_URL` |

4. Einmal auf `main` pushen. Der Lauf „Auslieferung" muss grün sein und die Testanlage die neue Fassung zeigen.
5. Den Tag setzen und die Auslieferung freigeben.

| Wert | Beispiel | Achtung |
|---|---|---|
| `FTP_SERVER` | `ftp.example.org` | nackter Rechnername; er muss zum Zertifikat des FTP-Servers passen |
| `FTP_ZIELPFAD` | `/` | Verzeichnis der Anwendung aus Sicht des FTP-Zugangs |
| `FTP_STATE_PFAD` | `../.deploy-state-staging.json` | je Umgebung ein eigener Name, im Zielpfad gedacht |
| `STAGING_KONTO`, `_PASS`, `_TOTP` | | ein eigenes Prüfkonto auf der Testanlage, nie eines mit echten Daten |

Die sieben Pfade aus Abschnitt 3 nimmt die Kette von selbst aus. Ein Lauf bricht ab, statt zu raten: Fehlt ein Wert,
sagt der erste Schritt, welcher. Vor jeder Auslieferung auf die Produktivanlage zieht er ein Komplett-Backup und
schaltet den Wartungsmodus ein.

Die Apps baut die Kette ebenfalls, mit den Tags `android-vX.Y.Z` und `uhr-vX.Y.Z`. Dafür kommen an `produktion` die
Schlüsselwerte `APK_SPEICHER_B64`, `APK_SPEICHER_PASSWORT`, `APK_SCHLUESSEL_NAME`, `APK_SCHLUESSEL_PASSWORT` und
`UHR_ENTWICKLERSCHLUESSEL_B64` dazu, als Variable `APK_ZERTIFIKAT_SHA256` und am Repositorium `CIQ_GERAETE_URL`.
Deine Adresse musst du dann fest in `android/handy/build.gradle.kts` eintragen, weil die Kette den Schalter aus
Abschnitt 6 nicht setzt, und in `tools/kette/appbau.sh` Anfang und Ende deines Zertifikats (`DOKU_ANFANG`,
`DOKU_ENDE`): Die Kette weist jedes andere ab. Wie die Kette im Einzelnen arbeitet, steht in `docs/Technik.md`.

## 8. Wenn etwas nicht klappt

| Was du siehst | Ursache | Was hilft |
|---|---|---|
| Parse Error oder leere Seite auf der Startseite | PHP ist zu alt | `install.php` unmittelbar aufrufen: Sie nennt die Fassung. PHP beim Hoster umstellen |
| Der Einrichter meldet „Kein Schreibrecht" | PHP darf im Verzeichnis nichts anlegen | Eigentümer oder Rechte des Verzeichnisses richtigstellen, Seite neu laden |
| „Die Datenbank … enthält schon … Tabellen" | ein früherer Versuch brach ab, oder die Datenbank wird schon benutzt | eine leere Datenbank nehmen oder diese beim Hoster leeren |
| „Bereits eingerichtet" | `config.php` oder `install.lock` liegt da | Soll wirklich neu begonnen werden: beide löschen und die Datenbank leeren |
| Endlose Weiterleitung auf HTTPS | ein Proxy nimmt HTTPS an und spricht intern HTTP | die Weiterleitung in `.htaccess` dem Proxy überlassen und ihn unter `vertrauenswuerdige_proxys` eintragen |
| Passwort-Link abgelaufen, keine E-Mail eingerichtet | der Link gilt 24 Stunden | `smtp` in der `config.php` eintragen und auf der Anmeldung „Passwort vergessen oder erstmalig setzen" |
| „Sitzungsablage" steht rot im Status | der Hoster gibt den Ort vor | [Betreiberhandbuch](Betreiberhandbuch.md#sitzungsablage-steht-rot) |
| Uhr oder Handy melden „Keine Verbindung" | Zertifikat ungültig oder falsche Adresse | Adresse am Handy im Browser öffnen; erscheint eine Warnung, zuerst das Zertifikat richten |
