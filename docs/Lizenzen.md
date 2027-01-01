# Lizenzen — was in dieser Anwendung von anderen stammt

Diese Datei zählt **jeden** Bestandteil auf, der nicht in diesem Projekt
geschrieben wurde: Bibliotheken, Schriften, Symbole und die beiden Dienste,
die der Browser zur Laufzeit anspricht. Sie ist zugleich die Antwort auf die
Frage, die ein Impressum stellt — *woher kommt, was hier läuft?*

Entstanden in P3/O12. Wer eine Abhängigkeit hinzufügt, austauscht oder
entfernt, pflegt sie im selben Arbeitspaket nach (`CLAUDE.md`, Abschnitt 9).

---

## 1. Die Anwendung selbst

**GNU Affero General Public License, Version 3** (`LICENSE` im
Wurzelverzeichnis). Der Lizenzhinweis steht in der Fußzeile jeder Seite:
„© Gen-EM · Open Source · AGPL-3.0". **Ausgenommen sind die Zeichen der
Produktmarke** — Abschnitt 1a.

Die AGPL ist bewusst gewählt und nicht bloß eine GPL mit anderem Buchstaben:
Sie verlangt die Herausgabe des Quelltexts auch dann, wenn die Software nicht
*ausgeliefert*, sondern nur über ein Netz *betrieben* wird. Genau das ist der
Normalfall dieser Anwendung.

**Und die Anwendung erfüllt das sichtbar:** Die Fußzeile jeder Seite verlinkt
den Lizenztext im Quelltextverzeichnis —
`https://github.com/gen-em/einsatzdoku-luftrettung/blob/main/LICENSE`,
gesetzt in `ui_fuss_seite()` (`server/ui.php`). Das ist **kein
Fremdbestandteil und keine Laufzeitquelle**: Es wird nichts von dort geladen,
es ist ein Verweis. Es steht hier, weil die AGPL genau diesen Verweis
verlangt — und weil die Regelklasse `netz` sonst zu Recht fragt, was eine
fremde Adresse im Markup zu suchen hat.

**Die Lizenzen mischen sich nicht.** Fremdbestandteile behalten ihre eigene
Lizenz — die Symbole bleiben MIT, Leaflet bleibt BSD-2, die Schriften bleiben
OFL. Keine dieser Lizenzen verlangt, dass der Anwendungscode ihre Bedingungen
übernimmt; alle vier sind mit der AGPL verträglich.

### 1a. Die Produktmarke ist ausgenommen

Seit dem 30.12.2026 stehen die Zeichen der Produktmarke NAdoku **nicht**
unter der AGPL (E-MB-01, Q-MB-06 des Konzepts MB). Alle Rechte daran bleiben
vorbehalten; wer die Anwendung verändert oder unter eigenem Namen anbietet,
ersetzt sie durch eigene. Gemeint sind:

- `server/assets/images/nadoku-*`, `favicon-nadoku-*`, `apple-touch-nadoku-*`,
  `symbol-nadoku-*` und `server/favicon.ico`;
- `android/gemeinsam/res/drawable-nodpi/marke_*.png`;
- `launcher_icon.png`, `logo_luft.png` und `logo_boden.png` unter
  `watch/resources*/drawables/`;
- Abbildungen dieser Zeichen in Dokumentation, Mockups und Store-Bildern.

**Was vorher veröffentlicht wurde, bleibt, wie es war:** Bis dahin nannte
Abschnitt 8 die Produktmarke ausdrücklich unter der Projektlizenz, und an
jenen Fassungen erteilte Rechte nimmt dieser Absatz nicht zurück. Die
Farbwerte im Stylesheet und in den Apps sind hier nicht ausgenommen. Mit
v1.0 verlassen Zeichen und Farben das öffentliche Repositorium (R93).

---

## 2. Grundsatz: keine fremde Quelle zur Laufzeit

Es gibt **kein CDN, keine Google Fonts, kein externes Skript**. Jede
Bibliothek und jede Schrift liegt im Repositorium und wird vom eigenen Server
ausgeliefert.

Das ist keine Vorliebe, sondern folgt aus dem Zweck der Anwendung: Sie
verschlüsselt Diagnose, Alter, Einsatzort und die übrigen Angaben aus
`Technik.md` 4.14 im Browser, damit sie den Server
nie im Klartext erreichen. Eine Schrift, die bei jedem Seitenaufruf von einem
fremden Server geholt wird, meldet demselben Server die IP-Adresse und den
Zeitpunkt — und damit, *dass und wann* jemand Einsatzdaten bearbeitet. Das ist
ein Bruch in derselben Linie, nur eine Etage tiefer (Backlog Nr. 12).

Die **beiden Ausnahmen** sind Kartendienste, und sie sind in Abschnitt 6
einzeln begründet: Kartenkacheln und Adresssuche lassen sich nicht mitliefern.

Jede vendorierte Datei trägt im Kopf **Herkunft, Version und SHA-256**. Bei
einem Update wird die Datei komplett ausgetauscht und der Kopf mitgezogen —
nicht hineingepatcht.

---

## 3. Bibliotheken

Alle unter `server/assets/vendor/`.

| Bibliothek | Version | Lizenz | Datei | wofür |
|---|---|---|---|---|
| **Leaflet** | 1.9.4 | BSD-2-Clause | `vendor/leaflet/leaflet.js`, `leaflet.css`, `images/` | Die Karten auf Tagesübersicht, Einsatzansicht, Zeitraum und in der Ortswahl |
| **SheetJS Community Edition** (`xlsx`) | 0.20.3 | Apache-2.0 | `vendor/xlsx.full.min.js` | Excel-Export und -Import; läuft **im Browser**, die Datei entsteht dort |
| **zip.js** | 2.8.34 | BSD-3-Clause | `vendor/zipjs.min.js` | Das verschlüsselte Archiv des Exports |
| **qrcode-generator** (Kazuhiko Arase) | 2.0.4 | MIT | `vendor/qrcode.js` | Der QR-Code beim Einrichten des Zweitfaktors (seit Web 20.42.0, E-P5c-41). Gebraucht wird **nur die Modulmatrix**; das SVG baut `assets/qr.js` selbst, mit Klassen und Token |
| **Open Location Code** (Google) | Commit `2afe39f` (13.06.2025), Paketfassung 20250411.0.0 | Apache-2.0 | `vendor/openlocationcode.js` | Plus Codes in der Ortseingabe (`assets/locparse.js`, Einsatzformular und Standorte). Reine Rechnung, ohne DOM und ohne Netz. *Bis Web 23.5.0 lag sie als `assets/openlocationcode.js` ohne Herkunftskopf und fehlte in dieser Tabelle (F-R17-51)* |

**Prüfsummen** (SHA-256, wie im Dateikopf vermerkt):

| Datei | SHA-256 |
|---|---|
| `leaflet.js` | `db49d009c841f5ca34a888c96511ae936fd9f5533e90d8b2c4d57596f4e5641a` |
| `xlsx.full.min.js` | `cc015130aa8521e7f088f88898eba949ccdcbfb38df0bd129b44b7273c3a6f41` |
| `zipjs.min.js` | `52351e49074131fca386e6b13913e1c0bad5e66af7a2b87a815c0d0ca8714982` |
| `qrcode.js` | `79ec86f82856005b1c887905cfccfcfbec3821ca61c7fd5a952faa5f778f791c` (ohne den Herkunftskopf) |
| `leaflet.css` | `337bfca5cabd03b39815b2700febe2b3b7edf55921c59cd49f88ecb328212303` (abgelegt mit LF; das npm-Original mit CRLF hat `a7837102…`, F-R17-50) |
| `openlocationcode.js` | `271165812e3007d71b025b518cb2c0424a2646cb94cb5751521f3313d4b1e505` |

Leaflet, zip.js und qrcode-generator sind über das npm-Paketarchiv
bezogen (`npm pack <paket>@<version>`), Open Location Code aus dem
GitHub-Repositorium von Google (auf npm gibt es diesen Stand nicht).
**SheetJS kommt seit Web 24.13.0 vom Hersteller**
(`https://cdn.sheetjs.com/xlsx-0.20.3/package/dist/xlsx.full.min.js`, KA-05,
F-KA-11): Das npm-Archiv führt nach 0.18.5 keine Fassung mehr, und 0.18.5
hatte zwei bekannte Lücken beim Lesen fremder Dateien (CVE-2023-30533,
CVE-2024-22363). Bezogen wird zur Bauzeit, nicht zur Laufzeit — die Seite
lädt die Datei weiter aus `vendor/`. Alle sind
unverändert übernommen und tragen oben einen Herkunftskopf; **jede Prüfsumme
gilt für die Datei ohne diesen Kopf, so wie sie hier liegt.** Seit Web 23.5.0
rechnet `tools/quelltext/fremdsummen.py` sie in Stufe 1 nach — Kopf gegen
Datei und Kopf gegen diese Tabelle (R17-26). Bis dahin tat es niemand, und
zwei Lücken fielen erst im Review auf (F-R17-50, -51).

**Warum der QR-Code nicht von einem Dienst kommt:** Er trägt das Geheimnis des
Zweitfaktors. Ein fremder Erzeuger — ein Diagrammdienst, eine Bild-API — sähe
es und könnte fortan jeden Code des Kontos rechnen. Leaflet bringt fünf PNG-Dateien mit
(`vendor/leaflet/images/`) — Marker, Markerschatten und das Ebenensymbol; sie
gehören zur Bibliothek und stehen unter derselben Lizenz.

**Warum SheetJS und zip.js im Browser laufen und nicht auf dem Server:** Ein
Export enthält die entschlüsselten Angaben. Entstünde er auf dem Server,
müssten sie dorthin — und damit wäre die Ende-zu-Ende-Verschlüsselung an
genau der Stelle aufgehoben, an der jemand seine Daten mitnehmen will.

### 3a. Bibliotheken, die auf dem Server laufen

Alle unter `server/vendor/` — getrennt von `assets/vendor/`, weil sie **nicht**
an den Browser ausgeliefert werden. Eine `.htaccess` im Ordner sperrt den
Abruf; geladen werden sie über `server/vendor/laden.php`, einen
zwanzigzeiligen PSR-4-Lader. Es gibt keinen Composer: Auf einem Webspace läuft
kein `composer install`, und ein erzeugter Composer-Autoloader mit absoluten
Pfaden gehört nicht ins Repositorium.

| Bibliothek | Version | Lizenz | Verzeichnis | wofür |
|---|---|---|---|---|
| **phpseclib** | 3.0.57 | MIT | `vendor/phpseclib3/` | Der SFTP-Adapter der Backup-Ziele (S2/AP7); seit Web 20.43.0 **zweiter Verwender**: die Prüfung der Signaturen des Rückwegs beim Zweitfaktor (`rueckweg_lib.php`, ECDSA P-256 aus `Crypt/EC/`, Konzept RW); seit Web 21.10.0 **dritter**: die Passkeys (`passkey_lib.php`, WebAuthn — `Crypt/EC/` für ES256, `Crypt/RSA/` für RS256, COSE → SPKI über `PublicKeyLoader`; Schritt 18, SR-09). Keine Datei mehr im Paket als vorher (338) |
| **constant_time_encoding** | 2.7.0 | MIT | `vendor/ParagonIE/ConstantTime/` | Von phpseclib vorausgesetzt (genau eine Stelle: `Common/Functions/Strings.php`); seit Web 20.42.0 auch unmittelbar: Base32 des Zweitfaktor-Geheimnisses (`totp_lib.php`, P5c/AP5) |
| **Parsedown** | 1.7.4 | MIT | `vendor/Parsedown.php` | Rendert `docs/Handbuch.md` und `docs/Was-ist-NAdoku.md` für `hilfe.php` und `ueber.php` (P5b/AP8) |

Herkunft, Commit-Kennung und die Anleitung zum Austausch stehen in
`server/vendor/HERKUNFT.md`; die Lizenztexte liegen daneben
(`LIZENZ-phpseclib.txt`, `LIZENZ-constant-time-encoding.txt`). Übernommen sind
nur die Quellverzeichnisse — Tests, Build-Dateien und `composer.json` nicht.

**Die Prüfsummen stehen nicht im Dateikopf, sondern in zwei Listen.** Bei 338
bzw. 11 Dateien wäre ein Kopfkommentar je Datei von Hand nicht zu pflegen und
beim ersten Austausch falsch. Nachrechnen:

```sh
cd server/vendor
sha256sum -c phpseclib3.sha256              # 338 Dateien
sha256sum -c ParagonIE-ConstantTime.sha256  #  11 Dateien
```

Das ist die einzige Abweichung von der Regel in Abschnitt 2, und sie ist eine
Verschärfung: Eine Liste prüft jede Datei, ein Kopfkommentar behauptet etwas
über eine. **Seit KA-01 rechnet ein Riegel sie in Stufe 1 nach**
(`tools/quelltext/fremdsummen.py`, F-KA-26) — jede Zeile beider Listen, keine
Datei im Verzeichnis ohne Zeile, dazu `Parsedown.php` nach dem Rezept in
`HERKUNFT.md`. Bis dahin waren die Listen ausdrücklich ausgenommen.

**Warum überhaupt eine Fremdbibliothek und nicht `ext/ssh2`:** Die Erweiterung
ist auf geteiltem Webspace praktisch nie vorhanden und lässt sich dort nicht
nachinstallieren. phpseclib ist reines PHP und läuft überall, wo diese
Anwendung läuft. Geladen wird der Lader `vendor/laden.php` von **vier**
Stellen: dem SFTP-Adapter (`sicherungsziel_lib.php`, erst beim Aufbau einer
Verbindung), `totp_lib.php` (Base32, seit Web 20.42.0),
`rueckweg_lib.php` (ECDSA, seit Web 20.43.0) und `passkey_lib.php`
(WebAuthn, seit Web 21.10.0). **Warum für die Passkeys keine
WebAuthn-Bibliothek:** Was dafür gebraucht wird, lag zu vier Fünfteln schon
im Haus — `rw_pruefen()` ist der Kern einer Assertion; es fehlte ein
CBOR-Leser für vier Typen. Eine WebAuthn-Bibliothek brächte
Attestation-Ketten, Metadaten-Dienste und ein Dutzend Formate mit, die hier
niemand braucht (Konzept SR, E-SR-30). Bis Web 20.42.0 stand hier
„nur vom SFTP-Adapter" — AP5 hatte den zweiten Lader nicht nachgetragen
(Konzept RW, F-RW-11). **Warum phpseclib und nicht `openssl_verify()`
unmittelbar für den Rückweg:** phpseclib nimmt `openssl`, wo es geht, und
rechnet sonst in reinem PHP — ein Hoster ohne passende Kurve bricht damit
nicht, er ist nur langsamer (rund 170 ms je Prüfung). Zwei Prüfwege wären
zwei Stellen (E-RW-03).

FTP und FTPS brauchen keine Bibliothek: Sie laufen über die PHP-Erweiterung
`ftp`, die zum Sprachumfang gehört.

**Parsedown folgt der Regel aus Abschnitt 2 und nicht der Ausnahme oben:** Es
ist **eine** Datei, also stehen Herkunft, Fassung und SHA-256
(`af4a4b29f38b5a00b003a3b7a752282274c969e42dee88e55a427b2b61a2f38f`) in ihrem
Kopfkommentar. Der eigene Kommentar steht **vor** dem Originalinhalt; an der
Bibliothek selbst ist nichts geändert. Nachrechnen (der Befehl sucht die Länge
des Kommentars, statt sie einzutippen — sonst stimmt er nur bis zur nächsten
ergänzten Zeile):

```sh
N=$(grep -n '^ \*/$' server/vendor/Parsedown.php | head -1 | cut -d: -f1)
{ echo '<?php'; tail -n +$((N+1)) server/vendor/Parsedown.php; } | sha256sum
```

**Es geht am Lader vorbei.** Die Klasse `Parsedown` trägt keinen Namensraum,
der PSR-4-Lader hätte also nichts zu tun; `doku_lib.php` bindet die Datei
direkt ein. Geladen wird sie nur, wenn `hilfe.php` oder `ueber.php` aufgerufen
wird — jede andere Seite rührt sie nicht an.

**Warum ein zweiter Markdown-Renderer neben `rt_html()`.** Das Projekt hat
seit P3 einen eigenen, handgeschriebenen: Er kennt Überschriften, Listen und
geprüfte Links, und das ist kein Mangel, sondern die Zusage (E-P3-38) — sein
Text kommt aus der Datenbank und wird von einer AdministratorIn getippt, jede
Erweiterung wäre dort eine Vertragsänderung. Das Handbuch braucht Tabellen,
Codeblöcke, Zitate, Fettung und Bilder; keines davon kann `rt_html()`, und
keines davon soll es können. Zwei Renderer sind zwei Angriffsflächen — der
Preis ist bewusst gezahlt, weil die **Quellen** verschieden sind: der eine
liest ein Formular, der andere das Repositorium. Aufgerufen wird Parsedown an
genau einer Stelle und immer mit `setSafeMode(true)` **und**
`setMarkupEscaped(true)`.

**Eine Einschränkung setzt das Projekt selbst durch, nicht die Bibliothek:**
`DokuMarkdown::inlineImage()` lässt nur relative Bildquellen zu.
Nachgemessen am 17.09.2026 — Parsedown liefert mit SafeMode für
`![B](https://fremd.example/b.png)` ein `<img src="https://fremd.example/…">`
und lädt damit eine fremde Quelle zur Laufzeit. SafeMode prüft das **Schema**,
nicht die **Herkunft**; die Zusage aus Abschnitt 1 hält an dieser Stelle allein
der eigene Überschreiber.

---

## 4. Schriften

Beide unter `server/assets/fonts/`, eingebunden über `@font-face` in
`server/assets/style.css`, Abschnitt 1.

| Schrift | Schnitte | Lizenz | Herkunft |
|---|---|---|---|
| **Bricolage Grotesque** | 500 | SIL Open Font License 1.1 | npm `@fontsource/bricolage-grotesque` 5.3.0 |
| **Open Sans** | 400, 700 | SIL Open Font License 1.1 | npm `@fontsource/open-sans` 5.3.0 |

Übernommen wurden **ausschließlich die Schnitte, die die Marke vorsieht**
(Branding-Repo `gen-em/gen-em-branding`, `5 Regeln/Typografie.md`), je in
den Subsets `latin` und `latin-ext` — sechs `.woff2`-Dateien. Bis Schritt 26
waren es zehn; die 600er beider Familien sind entfallen (E-MA-15). Das Repo
liefert dieselben Familien auch als variable Dateien; die Anwendung bleibt
bei den kleineren Subsets. Wer einen
weiteren Schnitt braucht, legt die Datei dazu *und* trägt sie im Stylesheet
ein; ohne `@font-face` nutzt eine Datei im Ordner nichts.

`unicode-range` trennt die beiden Subsets, sodass `latin-ext` nur geladen
wird, wenn ein Zeichen daraus vorkommt. `font-display:swap` zeigt sofort die
Ersatzschrift und tauscht danach — eine Seite, die auf eine Schrift wartet,
ist auf einem Einsatzfahrzeug keine.

Die OFL erlaubt Nutzung, Einbettung und Weitergabe, auch kommerziell. Ihre
eine ernste Bedingung: Eine **veränderte** Schrift darf den ursprünglichen
Namen nicht weiterführen. Hier wird nichts verändert.

---

## 5. Symbole

**Tabler Icons** (tabler.io/icons), **MIT-Lizenz**. Lizenztext:
`server/assets/images/symbole/LICENSE-tabler-icons.txt`
(© 2020–2026 Paweł Kuna).

64 Dateien unter `server/assets/images/symbole/`, je Zeichen eine Datei,
24 × 24, Strich 2 px, Farbe über `currentColor`. Jede Datei trägt im Kommentar
ihren Tabler-Namen; die Zuordnungstabelle steht in der `LIESMICH.md` daneben.
Eine erzeugte Übersicht liefert `python3 tools/erzeugen/design.py symbole`.

**Eine** Datei stammt nicht von Tabler: `luftlinie.svg` ist ein eigener
Entwurf im selben Stil (24er-Raster, 2 px, runde Enden) und im Dateikopf als
solcher gekennzeichnet. Zeichen aus anderen Bibliotheken werden nicht
gemischt; die Begründung steht in `docs/Design.md`, Kapitel 8.

MIT erlaubt Nutzung, Änderung und Verbreitung, auch in kommerziellen Produkten
und Diensten; einzige Pflicht ist die Mitlieferung des Lizenztexts. Die
Symbole bleiben unter MIT, der Anwendungscode unter AGPL-3.0.

---

## 6. Dienste zur Laufzeit — die beiden Ausnahmen

Hier verlässt eine Anfrage den eigenen Server. Beide Fälle sind unvermeidlich
und beide sind eng gefasst.

### 6.1 Kartenkacheln

Der Browser lädt die Kartenbilder direkt beim jeweiligen Anbieter. Vier
Ebenen stehen zur Wahl (`server/assets/map_layers.js`; hier stand bis Web
24.8.0 „drei", die Tabelle führte vier). Die Auswahl nennt seit Web 24.8.0
nur die Kartenart, nicht den Anbieter (Konzept OF, E-OF-13); die
Namensnennung, die die Lizenz verlangt, steht je Ebene im Attributionsband
unten rechts:

| Ebene | Anbieter | Daten unter |
|---|---|---|
| Standard | `tile.openstreetmap.org` | **ODbL** — © OpenStreetMap-Mitwirkende |
| Topografisch | `tile.opentopomap.org` | **CC-BY-SA**, Daten © OpenStreetMap-Mitwirkende |
| Wanderkarte | `tile.openmaps.fr` (OpenHikingMap) | Daten **ODbL** — © OpenStreetMap-Mitwirkende; Kacheln nach der Tile usage policy von openmaps.fr (Absatz darunter) |
| Satellitenbild | `server.arcgisonline.com` (Esri World Imagery) | Esri-Nutzungsbedingungen |

**Die Namensnennung verweist auf** `wiki.openstreetmap.org`,
`www.openstreetmap.org`, `opentopomap.org`, `openmaps.fr` und `www.esri.com`.
Das sind Links im Attributionsband, keine Kachelquellen — abgerufen wird von
ihnen nichts.

> **Die Zeile „Wanderkarte" (bis Web 24.8.0 „Wandern") ist seit dem 03.11.2026 geprüft** (Backlog Nr. 280,
> P-PK-27). Bis dahin stand hier, dass die Bedingungen unbekannt sind: Die
> Ebene kam mit `map_layers.js` und der Content-Security-Policy
> (`kopfzeilen_lib.php`), ohne in dieser Liste zu stehen, und die
> Arbeitsumgebung erreichte die Seiten von openmaps.fr nicht.
>
> **Was die Tile usage policy von openmaps.fr verlangt** (gelesen am
> 03.11.2026 auf den Seiten „Tile usage policy“ und „About“ von
> openmaps.fr), und wie NAdoku es hält:
>
> - **Nur nicht-kommerzielle, kostenlose Projekte**, bis **500.000 Kacheln
>   im Monat** (und 5.000 je Stunde und Adresse). NAdoku ist nach Auskunft
>   der BetreiberIn nicht-kommerziell und für die Nutzenden kostenlos; die
>   Ebene ist eine von vier zur Wahl.
> - **Die Adresse** `https://tile.openmaps.fr/openhikingmap/{z}/{x}/{y}.png`
>   — so steht sie in `map_layers.js`.
> - **Sichtbare Namensnennung** mit Verweis auf die Stilseite, einem
>   Spendenlink und © OpenStreetMap — das Attributionsband nennt
>   „© OpenHikingMap · Spenden · © OpenStreetMap" mit diesen drei Links.
> - **Ein Referer aus Webseiten** — die Seiten senden
>   `Referrer-Policy: strict-origin-when-cross-origin`, also den Ursprung.
> - **Kein Massenabruf, kein Vorabladen** — die Karte lädt nur, was sie
>   zeigt; Uhr und Android-Apps benutzen die Ebene nicht.
> - **Keine Zusage zur Verfügbarkeit**; openmaps.fr darf drosseln oder
>   sperren. Fällt die Ebene aus, bleiben die drei anderen.
>
> Ändert sich die Nutzung (kommerziell, deutlich mehr Abrufe), gilt das
> nicht mehr; dann eine Vereinbarung mit openmaps.fr oder die Ebene
> ausbauen.

Die **Namensnennung steht in der Karte selbst** — Leaflet zeigt sie unten
rechts, und `map_layers.js` setzt sie je Ebene. Das ist keine Höflichkeit,
sondern die Bedingung, unter der die Daten benutzt werden dürfen: Die ODbL
verlangt die Nennung der Quelle bei jeder öffentlichen Darstellung.

**Was dabei übertragen wird:** die Kachelkoordinaten — also mittelbar der
Kartenausschnitt, den jemand ansieht, und die IP-Adresse. Keine Einsatzdaten,
keine Kennungen, keine Patientenangaben. Wer auch das vermeiden will, betreibt
einen eigenen Kachelserver und trägt ihn in `map_layers.js` ein.

### 6.2 Adresssuche und Rückwärtssuche

**Photon**, Daten aus OpenStreetMap unter **ODbL**. Angesprochen von
`server/assets/geocoder.js` — seit Web 15.8.0 die **einzige** Stelle, die
nach draußen fragt; `ortsfeld.js` (Suche nach einer Adresse), `ortswahl.js`
(Koordinaten → Adresse) und das Suchfeld des Kartendialogs rufen nur noch
dieses Modul.

**Welcher Photon-Dienst gefragt wird, entscheidet die Installation.** Die
Vorgabe ist `https://photon.komoot.io`, betrieben von komoot; sie steht
**einmal** in `server/geocoder_lib.php` (`GEOCODER_VORGABE`) und in keiner
ausgelieferten Browserdatei — `grep -rn "komoot" server/assets/` = 0. Unter
Betrieb → Servereinstellungen, Karte „Adresssuche", trägt die BetreiberIn eine
andere Adresse ein; wer einen eigenen Photon betreibt, hält die Anfragen damit
im eigenen Haus, ohne eine Zeile Code und ohne neue Auslieferung.

**Zwei Schalter davor** (ebenfalls seit Web 15.8.0): einer für die
Installation (`app_state`-Schlüssel `adresssuche`, Betrieb →
Servereinstellungen), einer je Konto (`users.adresssuche`, Einstellungen →
Profil, Karte „Datenschutz"). Beide stehen auf „an"; ist einer aus, unterbleibt
**jede** Anfrage an den Dienst — Vorwärtssuche, Umkehrsuche und das Suchfeld im
Kartendialog. Nachgemessen am Netzwerkprotokoll (`tools/bedienprobe/`, damals `klickprobe`, Weg
`ap2-kontoschalter-aus-keine-anfrage`): eingeschaltet 2 Anfragen auf demselben
Weg, ausgeschaltet 0. Damit ist dies der einzige Laufzeitdienst des Projekts,
der sich **abschalten** lässt; die Kartenkacheln (6.1) sind die Karte selbst
und können es nicht.

**Was dabei übertragen wird:** die eingetippten Buchstaben bzw. die gewählten
Koordinaten.

**Das Tippen in einem Ortsfeld löst Suchanfragen aus** (seit Web 12.3.3).
Vorher stand hier, die Suche laufe nur auf ausdrückliches Auslösen; für die
Felder Standort und Zielklinik stimmt das nicht mehr. Sie suchen jetzt beim
Tippen, weil ein Klick auf die Lupe für einen Weg, den man zwanzigmal am Tag
geht, eine Handlung zu viel ist. Drei Grenzen fassen das ein — seit Web
15.8.0 in `server/assets/geocoder.js`, vorher in `ortsfeld.js`:

| Grenze | Wert | wozu |
|---|---|---|
| Entprellung | **400 ms** Ruhe nach dem letzten Tastendruck | beim flüssigen Tippen eines Ortsnamens entsteht **eine** Anfrage, nicht eine je Buchstabe |
| Mindestlänge | **3 Zeichen** | unter drei Zeichen sucht niemand ernsthaft |
| offene Anfragen | **höchstens eine** | eine laufende wird abgebrochen, bevor die nächste startet |

Photon ist ein **frei betriebener Gemeinschaftsdienst**. Eine Anfrage je
Tastendruck wäre Missbrauch seiner Gutmütigkeit — und jede Anfrage trägt die
eingetippten Buchstaben zu einem Dritten.

**Freiwillig bleibt das Feld:** Wer eine Koordinate von Hand einträgt, einen
Plus Code einfügt oder den Ort auf der Karte wählt, löst **keine** Anfrage
aus; die Formaterkennung läuft lokal und hat Vorrang. Stehen bereits
Koordinaten, ruht die Adresssuche ganz.

**Die Ende-zu-Ende-Verschlüsselung ist davon nicht berührt.** Gesucht wird,
**bevor** aus der Eingabe ein gespeicherter — und damit verschlüsselter —
Wert wird. Das war beim Klick auf die Lupe so und ist es beim Tippen.

**Wer den Dienst nennen muss, bekommt den Satz dazu.** Die Anwendung liefert
keinen Rechtstext mit (Betreiberhandbuch, „Rechtstexte"); für den Datenschutztext liegt unter
Verwaltung → Installation ein Textbaustein zum Kopieren bereit, in dem die
tatsächlich eingetragene Dienstadresse schon steht. Dieselbe Adresse nennen
die Kleinzeile unter dem Ortsfeld und die Karte „Datenschutz" im Profil.

---

## 6a. Die Android-Apps (seit S4)

Handy- und Wear-OS-App liegen unter `android/` und werden **nicht über den
Deploy verteilt**, sondern als APK auf den Server gelegt (`server/apk/`,
Technik 4.13). Ihre Fremdbestandteile sind deshalb eine eigene Aufstellung —
sie laufen auf dem Telefon, nicht auf dem Server und nicht im Browser.

**So wenige wie möglich, und das ist gemessen.** HTTP läuft über
`HttpURLConnection`, JSON über `org.json`, der Puffer über
`SQLiteOpenHelper` — alles drei **Bordmittel von Android**. Sie stehen
deshalb nicht in dieser Tabelle: Was mit dem Betriebssystem kommt, ist keine
Abhängigkeit des Projekts.

| Bestandteil | Version | Lizenz | wofür |
|---|---|---|---|
| **AndroidX / Jetpack Compose** (`core-ktx`, `lifecycle`, `activity-compose`, Compose-BOM, `wear.compose`, `wear-input`) | BOM 2026.09.00 (Compose 1.12.1), Wear-Compose 1.7.0, `core-ktx` 1.19.1, `lifecycle` 2.11.0, `activity-compose` 1.13.0, `wear-input` 1.2.0 — seit Android 0.16.0; bis 0.15.1 BOM 2025.06.01, Wear-Compose 1.4.1 | Apache-2.0 | Die gesamte Oberfläche beider Module |
| **Kotlin-Standardbibliothek** (`kotlin-stdlib`) | 2.4.20 (seit Android 0.16.0; bis 0.15.1 2.1.21) | Apache-2.0 | Die Laufzeit der Sprache — sie liegt in jedem Kotlin-APK und stand hier bis 0.16.0 nicht, obwohl sie es immer tat |
| **play-services-wearable** | 20.0.1 | **proprietär** (Google APIs ToS) | **Ausschließlich** der Wear Data Layer — der Weg zwischen Uhr und Handy |

**Zwei statt vier seit Android 0.11.0.** Bis dahin standen hier auch
**CameraX** (`camera-core`, `camera2`, `lifecycle`, `view`, 1.4.2,
Apache-2.0) für das Kamerabild und **ZXing** (`core`, 3.5.4, Apache-2.0) für
die QR-Erkennung daraus. Beide hingen an einer einzigen Funktion: dem
Adress-QR der Kopplung (E-S4-15). Mit R63 kennt die App genau eine
Serveradresse, es gibt nichts mehr zu scannen — und damit keinen Verbraucher
mehr für die beiden. Sie sind aus `android/gradle/libs.versions.toml` und dem
Bauskript ausgetragen, die `CAMERA`-Berechtigung aus dem Manifest.

Der Eintrag bleibt als Absatz stehen und wird nicht bloß gelöscht: Eine
Abhängigkeit, die es einmal gab, ist eine Angabe über frühere Auslieferungen,
und die Fassungen 0.2.0 bis 0.10.1 haben sie mitgeführt.

Nur zum Prüfen, nichts davon liegt im APK der Anwendung: JUnit 4.13.2
(EPL-1.0), Robolectric 4.16.1 (Apache-2.0), `androidx.test` 1.7.0 / 1.3.0
(Apache-2.0) und seit Android 0.7.6 `androidx.test:runner` 1.7.0
(Apache-2.0) — der Läufer für die **instrumentierten** Fälle. Er wird in ein
eigenes Test-APK gepackt, das nur `am instrument` installiert.

Die vollständige, maschinenlesbare Liste steht in
`android/gradle/libs.versions.toml` — **eine** Datei, ein Eintrag je
Bestandteil. Wer eine Fassung hochzieht, zieht sie dort hoch und trägt sie
hier nach.

**Alle werden nur zur Bauzeit bezogen.** Die App lädt zur Laufzeit nichts
nach — der Grundsatz aus Abschnitt 2 gilt für sie unverändert. Sie spricht
mit genau einem Server: dem, den die BedienerIn bei der Kopplung eingetragen
hat.

### Die proprietäre unter ihnen — und warum sie verträglich ist

`play-services-wearable` ist **nicht** quelloffen. Das ist eine Aussage, die
in einer AGPL-Anwendung nicht nebenbei stehen darf, deshalb ausführlich:

**Sie steckt nicht im APK.** Google-Play-Dienste sind eine *Systemkomponente*
des Geräts. Was die App mitliefert, ist eine dünne Client-Schicht, die auf
den auf dem Gerät vorhandenen Dienst zugreift — dieselbe Lage wie bei jeder
anderen Android-Systemschnittstelle. Die AGPL verlangt die Quellen des
Werks; ein Systemdienst des Betriebssystems gehört nicht dazu (die
Ausnahme für „System Libraries" in GPL-3 §1, auf die die AGPL sich stützt).

**Sie ist eingegrenzt und die Grenze ist nachprüfbar.** Das **Senden** läuft
an genau einer Stelle: `android/gemeinsam/quelle/…/WearNachrichtenweg.kt`, der
Umsetzung der Schnittstelle `Nachrichtenweg`. Der **Empfang** kann nicht
dahinter — das System stellt eine Nachricht einem `WearableListenerService`
zu —, und so steckt die Bibliothek dazu in den zwei Horchern `HandyHorcher.kt`
und `UhrHorcher.kt`, die nur weiterreichen; dazu kommt ein Gerätetest
(`DataLayerErreichbarTest.kt`). *(Bis R17-27 stand hier „an genau einer
Stelle"; F-R17-27.)* Alles darüber — Puffer,
Quittung, Nummernvergabe, Bedienbild — kennt nur diese Schnittstelle. Wer
den Data Layer ersetzen will (Bluetooth unmittelbar, ein anderer Hersteller),
schreibt eine zweite Umsetzung und rührt nichts anderes an. Genau diese
Trennung ist der Grund, warum die Prüffälle beider Module ohne Play-Dienste
laufen: Sie benutzen eine Attrappe derselben Schnittstelle.

**Sie überträgt nichts nach außen.** Der Data Layer verbindet Uhr und Handy
desselben Menschen. Einsatzdaten gehen von dort zum eingetragenen Server und
sonst nirgendwohin; die Uhr-App kennt weder Serveradresse noch Zugangsdaten
(E-S4-11).

**Der Preis, offen gesagt:** Eine Wear-OS-Uhr ohne Google-Play-Dienste — ein
degoogeltes System, eine Uhr in China — kann die Verbindung zum Handy nicht
herstellen. Die Handy-App bleibt davon unberührt und ist vollständig
benutzbar; die Uhr ist eine Bequemlichkeit, kein Erfordernis. Eine
freie Alternative zum Data Layer gibt es nicht: Er *ist* die Schnittstelle,
über die Wear OS Uhr und Telefon koppelt.

---

## 7. Werkzeuge — nicht ausgeliefert

Alles unter `tools/` ist Prüf- und Erzeugungswerkzeug und **wird nicht auf den
Server geladen** (der Deploy nimmt den Ordner aus). Es benutzt Playwright mit
Chromium, Firefox und WebKit sowie Python-Standardbibliothek und Pillow. Diese
Abhängigkeiten sind Teil der Entwicklungsumgebung, nicht der Anwendung, und
stehen deshalb nicht in dieser Aufstellung. **Ihre Fassungen stehen seit
R17-19 fest, mit Prüfsummen** (F-R17-20): die Python-Pakete der Arbeitsumgebung
in `tools/sandbox/anforderungen.txt`, die von Stufe 2 in
`tools/kette/stufe2-anforderungen.txt`, Playwright für Stufe 2 in
`tools/kette/stufe2-npm/package-lock.json`, das SDK der Uhr-App und die
Simulator-Bibliotheken in `tools/uhr-pruefstand/pruefstand.sh`, die
Gradle-Abhängigkeiten in `android/gradle/verification-metadata.xml`.

Für die Uhr-App gilt dasselbe in die andere Richtung: `watch/` ist Monkey C
und benutzt ausschließlich das Connect-IQ-SDK von Garmin.

Auch `android/werkzeuge/` gehört hierher: Farb-, Kontrast-, Bildmarken- und
Stromprüfung der Android-Module sind Prüfmittel und liegen in keinem APK.
Die Bauwerkzeuge (Gradle, das Android-Gradle-Plugin, der Kotlin-Compiler)
sind Entwicklungsumgebung wie Playwright und Pillow — die Fassungen stehen in
`android/gradle/libs.versions.toml`.

### 7.0 Der QR-Decoder jsQR (seit Web 20.42.0)

**jsQR** 1.4.0 (Cosmo Wolfe), **Apache-2.0**, liegt unter
`tools/bedienprobe/vendor/jsQR.js`, die Lizenz daneben (`jsQR-LICENSE`).
Bezogen über das npm-Paketarchiv (`npm pack jsqr@1.4.0`), Datei
`dist/jsQR.js`, SHA-256 `bc40c8a15196236b2314db0856f72ca0b49980cd5413b8c852a7349f5fee0859`
(ohne den Herkunftskopf). **Nur Prüfwerkzeug** (E-P5c-41, -87): Der Bedienweg
„Zweitfaktor einrichten" liest damit den QR-Code aus einem Abzug und hält den
Inhalt gegen die angezeigte otpauth-Adresse. Zur Laufzeit wird er nie geladen.

### 7.0a Die Prüfbibliothek axe-core (seit Schritt 26)

**axe-core** 4.14.0 (Deque Systems), **MPL-2.0**, liegt unter
`tools/barrierefreiheit/vendor/axe.min.js`, die Lizenz daneben
(`axe-core-LICENSE`). Bezogen über das npm-Paket (`npm i axe-core@4.14.0`,
07.11.2026), Datei `axe.min.js` **byteweise unverändert**, SHA-256
`20c09fe157a8a34a30e241aaa1fcdade657734f08ab379ecfbeb7d45cc46e878`; die
Probe rechnet sie vor jedem Lauf nach. Ohne Herkunftskopf in der Datei —
ein Kopf änderte die Summe, und die MPL verlangt, dass ihr eigener Kopf
oben bleibt. **Nur Prüfwerkzeug** (E-MA-33, Nr. 524): Die Barrierefreiheitsprobe
spielt sie in jede gemessene Seite ein. Zur Laufzeit wird sie nie geladen
und liegt in keinem ausgelieferten Verzeichnis.

### 7.1 Das GPX-1.1-Schema (seit Web 10.3.0)

Eine Ausnahme von „hier steht nur, was ausgeliefert wird" — sie steht
trotzdem in dieser Aufstellung, weil es eine **fremde Datei** ist und die
Herkunft nachweisbar bleiben soll.

| | |
|---|---|
| Datei | `tools/proben/gpx/gpx11.xsd` |
| Herkunft | `https://topografix.com/GPX/1/1/gpx.xsd`, bezogen am 31.08.2026 |
| Größe | 26 665 Byte, **byteweise unverändert** |
| SHA-256 | `9e4d1988b862edbe556305b130f8f6f1b29864fefd0dc02d5dab04ccdd1f34d6` |
| Urheber | TopoGrafix (Dan Foster), GPX 1.1 |
| Zweck | `tools/proben/gpx/` validiert damit die erzeugten GPX-Dateien |

**Die Prüfsumme steht hier und in `tools/proben/gpx/probe.mjs` (`XSD_SHA`; bis Web 22.2.0 `probe.php`), nicht im
Dateikopf.** Ein Kommentar in der Datei änderte sie, und sie ist der Punkt: Die
Probe rechnet sie bei jedem Lauf nach. Ein Schemalauf gegen ein verändertes
Schema belegt nichts.

**Und Git schreibt sie nicht um.** Die `.gitattributes` des Projekts setzen
`* text=auto eol=lf`; das Schema hat 788 CRLF und wäre auf 25 877 Byte
geschrumpft — die Arbeitskopie hier unverändert, jeder frische Klon aber mit
falscher Prüfsumme. Die Zeile `tools/proben/gpx/gpx11.xsd -text` hält es
byteweise so, wie es kam. **Wer die Datei austauscht, prüft beides nach:**
Summe hier und Größe nach einem Klon.

**Zur Laufzeit wird sie nie geladen.** Sie liegt unter `tools/`, der Deploy
nimmt den Ordner aus, und die Anwendung kennt sie nicht. Die Zusage aus
Abschnitt 2 bleibt unberührt.

---

## 7a. Die Modelltabelle der Garmin-Geräte (seit Web 12.9.0)

**Eigener Abschnitt und nicht 7.2**, weil das Gegenteil von Abschnitt 7 gilt:
Diese Datei **wird ausgeliefert**. Sie gehört zur Anwendung, nicht zum
Werkzeug — und sie ist aus fremdem Material erzeugt. Beides zusammen macht
einen Eintrag nötig.

| | |
|---|---|
| Datei | `server/geraetemodelle.php` (erzeugt) |
| Erzeuger | `tools/erzeugen/geraetemodelle.py` |
| Quelle | Connect-IQ-Gerätedateien von Garmin (`compiler.json` je Gerät) |
| Übernommen | Teilenummer → Produktname und Gerätegruppe |
| Nicht übernommen | die Gerätedateien selbst, Auflösungen, Speichergrenzen, Schriften, Bilder |

**Was übernommen wird, sind Sachangaben, keine Datei.** Eine Teilenummer ist
eine Kennzeichnung eines Produkts, ein Produktname sein Name — beide stehen
auf der Verpackung und im Datenblatt. Die Tabelle ordnet das eine dem anderen
zu und ist damit ein Verzeichnis von Tatsachen, nicht eine Vervielfältigung
der Quelle.

**Die Gerätedateien liegen nicht im Repositorium.** Sie gehören Garmin, das
Repositorium ist öffentlich, und eine Bereitstellung für den eigenen Gebrauch
ist etwas anderes als eine Veröffentlichung — dieselbe Überlegung wie beim
Uhr-Prüfstand (`tools/uhr-pruefstand/LIESMICH.md`). Ihre Bereitstellungsadresse
(`CIQ_GERAETE_URL`) steht bewusst nicht hier. Sie liegt seit dem 03.09.2026 in den **Umgebungsvariablen der Arbeitsumgebung** und ist in einer eingerichteten Umgebung bereits gesetzt; erfragt werden muss sie nur, wenn `$CIQ_GERAETE_URL` leer ist.

**Das Erzeugungswerkzeug fällt unter Abschnitt 7** und wird nicht
ausgeliefert. Die erzeugte Datei ist reines PHP ohne Abhängigkeit; zur
Laufzeit wird nichts nachgeladen, die Zusage aus Abschnitt 2 bleibt unberührt.

---

## 7b. Die Wegwerfdomain-Liste (seit P5b/AP3)

**Wie 7a, und aus demselben Grund ein eigener Abschnitt:** Die Datei **wird
ausgeliefert**, sie gehört zur Anwendung und nicht zum Werkzeug, und sie
stammt vollständig aus fremdem Material. Anders als 7a ist sie keine
Zusammenstellung von Sachangaben, sondern die **Quelldatei selbst** — deshalb
zählt hier die Lizenz und nicht die Überlegung zum Verzeichnis von Tatsachen.

| | |
|---|---|
| Datei | `server/wegwerfdomains.txt` (übernommen) |
| Werkzeug | `tools/erzeugen/wegwerfdomains.py` |
| Quelle | `disposable-email-domains/disposable-email-domains`, Datei `disposable_email_blocklist.conf` |
| Lizenz | **CC0 1.0 Universal** (Public Domain Dedication) |
| Stand | 17.09.2026 — **8 883 Domains**, 126 389 Byte, SHA-256 `87bf7187…` |
| Übernommen | die Datei unverändert, eine Domain je Zeile |
| Nicht übernommen | nichts — es gibt nichts anderes in ihr |

**CC0 verlangt keine Namensnennung**, und der Eintrag steht trotzdem hier. Wer
in fünf Jahren wissen will, woher 8 883 Domainnamen in einem Repositorium
kommen, findet es sonst nicht mehr heraus; die Lizenzfrage ist nur der Anlass
für den Eintrag, nicht sein Zweck.

**Die Lizenzdatei des Projekts heißt `LICENSE.txt`**, nicht `LICENSE` — ein
Abruf auf `LICENSE` gibt 404 und ist kein Befund. Nachgesehen am 17.09.2026.

**Verworfen wurden zwei Alternativen** (E-P5b-23): `7c/fakefilter` (BSD-3,
10 686 Einträge, mit Kommentarzeilen und Doppelungen — die Leseseite müsste
normalisieren, und sie läuft bei jeder Registrierung) und
`FGRibreau/mailchecker` (MIT, 56 355 Einträge — sechsmal so groß und damit
sechsmal so viel Risiko, eine echte Domain zu treffen).

**Zur Laufzeit wird nichts geholt** (R36). Der Preis dafür ist, dass die Datei
altert, und zwar unbemerkt: Eine durchgelassene Registrierung sieht aus wie
eine richtige. Der Handgriff steht im Runbook (`docs/Technik.md` 13) und als
Backlog Nr. 230.

---

## 8. Was hier NICHT steht

- **Der Referenzdatensatz** (`tools/referenzdatensatz/`) ist erfunden. Namen,
  Diagnosen und Orte sind frei erdacht; die Straßengeometrie stammt aus
  OpenStreetMap (ODbL) und ist dort im Ordner vermerkt.
- **Die Produktmarke** (`server/assets/images/nadoku-*.svg`, seit Schritt 26)
  ist eine eigene Datei des Projekts, steht aber **nicht** unter der
  Projektlizenz (Abschnitt 1a); sie
  kommt aus dem Branding-Repo `gen-em/gen-em-branding`
  (`1 Logos/Produktmarken/NAdoku/`, Commit `e7bf4fc`). Die Favicons stammen
  aus dem Set des Repos (`…/NAdoku/Favicon/`), die PNG sind daraus erzeugt;
  beides holt `tools/erzeugen/logos.mjs`. Regeln für ihren Einsatz:
  `docs/Design.md`, Kapitel 2.
- **Der Inhalt von Impressum und Datenschutzerklärung** ist Sache der
  BetreiberIn. Die Anwendung liefert keinen Text mit (R32); sie stellt nur die
  Seiten und den Editor.

---

## Änderungsverlauf

| Fassung | Was |
|---|---|
| 30.12.2026 (Konzept MB) | Abschnitt 1a neu: Die Zeichen der Produktmarke sind von der AGPL ausgenommen; Abschnitt 8 nannte sie bis dahin unter der Projektlizenz. |
| Web 24.3.0 (Schritt 27, Konzept OF, OF-02) | Abschnitt 5: **sechs neue Zeichen**, Tabler Icons **„filter", „restore", „download", „upload", „moon", „sun"** (MIT), Outline, unverändert übernommen und deutsch benannt (`filter`, `wiederherstellen`, `herunterladen`, `hochladen`, `mond`, `sonne`), freigegeben mit den Mockups der Oberflächenrunde. Quelle: npm-Paket `@tabler/icons` 3.31.0 — `arrow-left` daraus ist byte-gleich mit `zurueck.svg`, also derselbe Satz. **58 → 64 Dateien.** Kein neuer Fremdbestandteil. |
| Web 23.11.1–23.11.2 (Schritt 26, MA-13, MA-15) | Abschnitt 7.0a: **axe-core** 4.14.0 (MPL-2.0) als Prüfwerkzeug unter `tools/barrierefreiheit/vendor/` (E-MA-33, Nr. 524), byteweise unverändert mit SHA-256. Die Favicons der Produktmarke kommen aus dem Set des Branding-Repos (Commit `e7bf4fc`). |
| Web 20.42.0 (P5c/AP5) | Abschnitt 3: **qrcode-generator** 2.0.4 (MIT) für den QR-Code des Zweitfaktors (E-P5c-41, hebt SP-11 in diesem Punkt auf). Nur die Modulmatrix; das SVG baut die Anwendung. Abschnitt 7.0: **jsQR** 1.4.0 (Apache-2.0) als Prüfwerkzeug unter `tools/bedienprobe/vendor/` (E-P5c-87). Beide mit Herkunft und SHA-256 im Dateikopf. |
| Web 20.39.0 (P5c/AP2) | Abschnitt 5: **ein neues Zeichen**, Tabler Icons **„list"** (MIT), Outline, Strich 2 im 24-px-Raster wie der übrige Vorrat — `protokoll.svg`. Es trägt den Menüpunkt Verwaltung → Protokoll; jeder Punkt der Einstellungsleiste trägt ein Zeichen, und der Vorrat hatte keines für eine Ereignisliste. **57 → 58 Dateien.** Die Zahl in Abschnitt 5 stand noch bei **56** und war damit schon vor diesem Paket um ein Zeichen hinter dem Ordner zurück; gezählt am 24.09.2026: 58 `.svg` im Ordner. Kein neuer Fremdbestandteil und kein neuer Laufzeitdienst: derselbe Satz, aus dem die übrigen kommen. |
| Web 19.3.0 (Backlog-Runde 2) | Abschnitt 5: **ein neues Zeichen**, Tabler Icons **„mail"** (MIT), Outline, Strich 2 im 24-px-Raster wie der übrige Vorrat — `mail.svg`. Es trägt den Knopf „Testmail an mich" auf Betrieb → Status (Backlog Nr. 120). **52 → 53 Dateien.** Kein neuer Fremdbestandteil und kein neuer Laufzeitdienst: derselbe Satz, aus dem die 52 kommen. Gebraucht wurde es, weil der Vorrat kein Zeichen für „E-Mail" hatte (gemessen: 0 Treffer) und alle elf vorhandenen Kopfaktionen eines tragen — eine textnackte wäre eine neue Darstellung gewesen. |
| Web 16.0.0 (S9/AP4) | Abschnitt 5: `veranstaltung.svg` trägt jetzt Tabler Icons **„ticket“** statt „building-stadium“ — dieselbe Quelle, dieselbe Lizenz, eine andere Zeichnung. Grund ist die Lesbarkeit im Kartenschild: Gemessen am 07.09.2026 hält „ticket“ seine eine Binnenfläche von 96 px bis herunter auf 16 px unverändert, während „building-stadium“ bei 18 px zwei seiner vier Binnenflächen auf einen einzelnen Pixel verliert und bei 16 px zwei ganz schließt; der Deckungsgrad liegt bei 33 statt 26 Prozent. M-S9-02 hatte „ticket“ selbst empfohlen und „building-stadium“ bei 20 px „einen Klumpen“ genannt. **Die Zahl der Dateien bleibt 52.** |
| Web 15.9.0 (S9/AP3) | Abschnitt 5: **drei neue Zeichen**, alle Tabler Icons (MIT), Outline, Strich 2 im 24-px-Raster wie der übrige Vorrat — `bergwacht.svg` („mountain“), `veranstaltung.svg` („building-stadium“), `sonstiges.svg` („dots-circle-horizontal“). Sie stehen für die Diensttag-Typen aus M-S9-02. **49 → 52 Dateien.** Kein neuer Fremdbestandteil und kein neuer Laufzeitdienst: Es ist derselbe Satz, aus dem die 49 kommen. |
| Web 15.8.0 (S9/AP2) | Abschnitt 6.2 neu gefasst: Der Adressdienst ist **einstellbar** und **abschaltbar** geworden. Die Vorgabe `https://photon.komoot.io` steht nur noch in `server/geocoder_lib.php`; in den ausgelieferten Browserdateien kommt der Name nicht mehr vor. Zwei Schalter (Installation, Konto) können den Dienst ganz ausschalten — nachgemessen am Netzwerkprotokoll, nicht behauptet. |
| Web 12.9.0 (S6) | Abschnitt 7a: die erzeugte Modelltabelle `server/geraetemodelle.php`. Sie liegt im ausgelieferten Verzeichnis und stammt aus Garmins Connect-IQ-Gerätedateien — übernommen sind Teilenummern und Produktnamen als Sachangaben, nicht die Dateien selbst. |
| S4/D2 | `androidx.test:runner` 1.7.0 in Abschnitt 6a — der Läufer für die instrumentierten Prüffälle (Keystore, Wearable-Erreichbarkeit). Test-only, Apache-2.0, nicht im App-APK. |
| Android 0.11.0 (S4-Rest) | Abschnitt 6a: **CameraX und ZXing ausgetragen** (R63, Backlog Nr. 84). Der Adress-QR entfällt, damit ihr einziger Verbraucher; die `CAMERA`-Berechtigung geht mit. Vier Fremdbestandteile werden zwei, das APK wird um 1,81 MB kleiner. |
| S4/D1 | Abschnitt 6a: die Android-Apps. Vier Fremdbestandteile, drei davon Apache-2.0; die vierte (`play-services-wearable`) ist proprietär und bekommt eine eigene Begründung — sie steckt nicht im APK, ist auf **eine** Datei eingegrenzt, überträgt nichts nach außen, und der Preis (keine Uhr ohne Play-Dienste) steht dabei. |
| Web 10.3.0 (S2/AP4) | Abschnitt 7.1: das vendorierte GPX-1.1-Schema von TopoGrafix, mit Herkunft und SHA-256. Es liegt unter `tools/` und wird zur Laufzeit nie geladen. |
| Web 9.13.0 (P3/O12) | Erstfassung. Zusammengetragen aus den Dateiköpfen unter `server/assets/vendor/`, dem Stylesheet-Kommentar zu den Schriften, `LICENSE-tabler-icons.txt` und den Adressen in `map_layers.js`, `ortsfeld.js` und `ortswahl.js`. |
