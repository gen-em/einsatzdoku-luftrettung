## Schutz der Endpunkte {#schutz}

### Gleiche Antwort, gleiche Dauer {#antwortzeit}

Ob es ein Konto oder Gerät gibt, darf weder der Wortlaut noch die Dauer verraten:

| Endpunkt | Womit die Dauer angeglichen ist |
|---|---|
| `login.php` | Prüfung gegen `AUTH_VERGLEICHSWERT`, dazu `rate_gleiche_dauer()` |
| `ingest.php` | Vergleich gegen `GERAET_VERGLEICHSWERT` |
| `reset_request.php` | Antwort geht vor dem Mailversand hinaus (`antwort_abschliessen()`), mindestens 0,5 s |
| `auth_salt.php` | mindestens 50 ms; eine unbekannte Adresse bekommt ein festes, gerechnetes Salz |

`antwort_abschliessen()` nutzt PHP-FPM oder LiteSpeed. Ohne beide kündigt der Server nur das Ende an, und ein
vorgelagerter Server kann puffern; welcher Weg greift, zeigt Betrieb → Status, Karte E-Mail.

### Ausgabe ins Skript {#json-js}

Werte in einem `<script>`-Block gehen über `json_js()`, nicht über `json_encode()`. Ein `<!--<script>` im Wert ließe den
Parser das nächste echte `</script>` übergehen, und der ganze Block verschwände ohne Meldung. In API-Antworten und
Dateiformate gehört der Baustein nicht, dort hängen Prüfsummen an den Bytes.

### Eingang und Antwort der JSON-Endpunkte {#json-eingang}

Ein Endpunkt unter `api/` beginnt immer so:

```php
api_methode();        // 405 method
csrf_check();         // 403 csrf
$b = api_rumpf();     // 400 leer oder format, 413 zu_gross
```

Die Reihenfolge ist fest: Läse er den Rumpf vor dem Token, bekäme ein Aufrufer ohne Token Auskunft über den Inhalt.
`api/csp_bericht.php` ist die Ausnahme und antwortet immer mit einer stummen 204. Die Geräte-Endpunkte haben eigene
Fehlerschlüssel (`JSON-Vertrag.md`).

Jede Antwort geht über `json_out()`, fertiger Text über `json_roh_out()`; `json_kopf()` setzt nur die Kopfzeilen und
steht allein, wo danach weitergearbeitet wird. Alle setzen `no-store`: Der Inhalt ist verschlüsselt, Zeiten und Nummern
darum herum nicht. Nur `wartung_lib.php` setzt seine Kopfzeilen selbst, sie darf `db.php` nicht laden.

**Ein Aufruf per GET verändert nichts.** Auch Updates laufen erst nach einer bestätigten Absendung.

### Was der Webserver sperrt {#htaccess}

`server/.htaccess` erzwingt HTTPS und antwortet mit 403 auf:

- `apk/`, `demo/` und `migrations/`; gelesen werden sie nur vom Code,
- jede Punktdatei, **außer `.well-known/`:** Ohne diese Ausnahme scheiterte die Zertifikatserneuerung, und zwar lautlos,
- alles, was mit `config.php` beginnt; eine `config.php.bak` käme sonst als Text heraus,
- `*_lib.php`, `*_teile.php`, `*_dialog.php`. Jede dieser Dateien prüft dazu selbst, ob sie direkt aufgerufen wurde, und
  antwortet dann auf jedem Webserver mit 404.

`sicherungen/` und `.sitzungen/` bekommen ihre Sperre vom Code. nginx liest keine `.htaccess`; die Vorlage steht in
`Installation.md`. Verzeichnislisten schaltet der Hoster ab: Ein `Options` in der Datei ergäbe dort, wo er es nicht
erlaubt, auf jeder Seite einen 500er.

**Ob gesperrt ist, zeigt nur ein 403.** Ein 404 heißt „gibt es nicht" und sagt über die Sperre nichts. Die
Integritätswache fragt so täglich Produktiv, Stufe 2 Staging.

### Kopfzeilen und CSP {#kopfzeilen}

`kopfzeilen_lib.php` setzt sie, nicht der Webserver; so gelten sie auch ohne Apache. `.htaccess` ergänzt nur
(`setifempty`) für Dateien, die nicht durch PHP gehen. Seiten bekommen die CSP mit Nonce, JSON-Antworten nur `nosniff`,
`Referrer-Policy` und HSTS.

Die Richtlinie beginnt bei `default-src 'none'`. Jedes eigene `<script>` in einer Seite braucht `kopf_nonce_attr()`; ohne
ihn ist die Seite still lahm. Drei Lockerungen mit Grund:

- `style-src-attr 'unsafe-inline'`: Leaflet und Zeilenvorlagen setzen Stilattribute; ein Skript führt das nicht aus.
- `img-src data:`: Leaflet tauscht weggeräumte Kacheln gegen ein eingebautes Bild.
- `connect-src` nennt die Adresssuche, solange sie an ist.

**Scharf oder nur meldend** schaltet Betrieb → Servereinstellungen. `api/csp_bericht.php` nimmt Meldungen ohne Anmeldung an,
denn ein Verstoß auf der Anmeldeseite zählt am meisten. Gleiche Meldungen werden eine Zeile; IP, Konto und Abfrageteil der
Adresse werden nicht gespeichert. `report-to` steht nur mit vollständiger HTTPS-Adresse, sonst verwirft Chromium die
Berichte.

**HSTS** ist einstellbar (aus, 1 Tag, 7 Tage, 1 Jahr; Vorgabe 1 Tag). Eine zu lange Bindung an einen Namen lässt sich nicht
zurücknehmen.

**Die Adresse des Gegenübers** liefert `netz_client_ip()`. `X-Forwarded-For` gilt nur, wenn `REMOTE_ADDR` in
`netz.vertrauenswuerdige_proxys` steht, und dann der **letzte** Eintrag, weil den ersten jeder selbst schreiben kann. Ohne
diese Angabe zählt der Ratenschutz hinter einem Proxy alle als eine Person.

### Ratenschutz {#raten}

`ratelimit_lib.php` zählt je **Topf** und **Merkmal** (Konto oder Adresse) in `rate_limits`. Grenze, Fenster, Dauer und die
Frage, ob ein Topf eine Leiter hat, stehen in `RATE_GRENZEN` mit Begründung; maßgeblich ist diese Tabelle im Code.

**Die Leiter:** Jede weitere Sperre dauert länger, in der Vorgabe 15, 20, 30 und 60 Minuten. Nach 24 Stunden ohne
Fehlversuch beginnt sie von vorn. Einstellbar unter Betrieb → Servereinstellungen.

| Töpfe | Leiter | Grund |
|---|---|---|
| `login`, `login_ip`, `salt`, `blatt`, `totp`, `notweg`, `notweg_ip`, `ingest`, `ingest_ip` | ja | jemand rät; eine längere Sperre kostet den ehrlichen Fall nur Zeit |
| `reset` | nein | sperrt ohnehin eine Stunde, und still: Die Antwort ist dieselbe wie sonst |
| `pair`, `pair_start`, `pair_code` | nein | eine lange Sperre beendete eine Kopplung, die gerade läuft |
| `demo`, `demog`, `testmail`, `csp`, `kontopaar`, `health`, `rt_vorschau`, `reg`, `regg`, `regz` | nein | zählen Menge, nicht Fehlversuche |

- **Konto und Adresse sind zwei Töpfe** (`login` 10, `login_ip` 50), sonst sperrte hinter einem Kliniknetz die zehnte
  Vertipperin alle anderen aus. Wer einen Konto-Topf ruft, gibt `rate_nur_konto()` mit: `rate_merkmale()` hängt die Adresse
  immer an. Nach einer gelungenen Anmeldung leert `login.php` beide.
- **Eine laufende Sperre endet nicht mit dem Zählfenster.** Sonst befreite sich ein Gesperrter durch weiteres Klopfen.
- **Aufheben:** Ein neues Passwort gibt das Konto frei (`rate_konto_freigeben()`), nicht die Adresse. Der Knopf der
  Verwaltung ruft `rate_sperre_aufheben()`. `rate_erfolg()` taugt dafür nicht, es nimmt die Merkmale des **Aufrufers**.
- Fehlen die Spalten der Leiter vor einem Update, zählt der Grundschutz weiter; die Leiter ist eine eigene Anweisung.

**Die Verlangsamung:** Ab 200 Fehlversuchen in 15 Minuten über alle Konten wartet jede gescheiterte Anmeldung 1, 2, 4 oder
8 Sekunden. Das geht durch `rate_gleiche_dauer_gebremst()`, denn ein zweites Warten daneben zerstörte die gleiche Dauer
(§antwortzeit). **Wer gesperrt ist, wartet nicht:** Jede wartende Anfrage hält einen PHP-Prozess, und die Bremse wäre sonst
selbst die Überlast.

**Die Sicherheitsseite** (`betrieb_sicherheit.php`) zeigt Sperren, Verlangsamung, abgewiesene Geräte und die Ereignisse der
letzten 30 Tage; aufheben ist ihre einzige Handlung. Sperrereignisse schreiben nur Töpfe mit Leiter, und die Karte sagt
das, sonst läse sich eine kurze Liste als Entwarnung. Die Mail dazu lässt sich abschalten, das Protokoll nicht.

### Mengenbremse der Geräte {#mengenbremse}

`ingest.php` zählt nur Fehlversuche, 30 in 15 Minuten, in zwei Töpfen: `ingest` bei bekannter Kennung mit falschem Schlüssel,
`ingest_ip` bei unbekannter. 30 lässt einen Schlüsselwechsel zu, bei dem die Pakete eines ganzen Dienstes nacheinander in
die Abweisung laufen.

- **Geprüft wird vor der Geräteabfrage,** gezählt nur dort, wo `401` herauskommt. Eine Bremse hinter der Arbeit bremst
  nichts.
- **Beide Schwellen sind gleich,** weil verschiedene verrieten, ob es die Kennung gibt. Ein Rest bleibt: Wer erst die
  fragliche und dann eine erfundene Kennung schickt, sieht den Unterschied. Die Kennung ist Zufall und kein Geheimnis.
- Antwort: `429` mit `Retry-After`. Das Handy liest die Zeile, die Garmin-Uhr bekommt keine Kopfzeilen und wartet feste
  Zeiten.
- `devices.abgewiesen_seit` und `abgewiesen_anzahl` tragen den Vermerk in Einstellungen → Geräte und auf die Statusseite; der
  nächste gelungene Upload leert sie, sonst nach 30 Tagen der Aufräumjob.

### Ausgelastet {#ueberlast}

Weist die Datenbank eine **Verbindung** ab (`UEBERLAST_CODES`: 1040, 1203, 1226), antwortet `db()` mit 503 und
`Retry-After: 5` statt mit einem Fehler. Seiten bekommen einen Satz, Endpunkte `{"error":"ausgelastet"}`. Geräte warten und
liefern nach.

- **Gezählt wird in einer Datei** (`server/.zustand/ueberlast.json`), denn die Datenbank antwortet gerade nicht. Die
  Statusseite färbt sich ab zehn Vorfällen in einer Stunde.
- Diese Antwort lädt `kopfzeilen_seite()` nicht, und ein Riegel verhindert, dass sie selbst wieder eine Verbindung sucht;
  sonst liefe sie im Kreis.
- Auf der Kommandozeile wird gezählt, aber nicht geantwortet: Ein Job soll seinen Fehler sehen.
- Dauerhafte Verbindungen (`ATTR_PERSISTENT`) bleiben aus, sie belegen genau diesen Platz.

**Gedrängel** ist dasselbe eine Ebene tiefer: 1213 (Deadlock) und 1205 (Sperre nicht bekommen) antworten ebenfalls mit 503.
`ingest.php` wiederholt seinen Rumpf bis zu dreimal mit Zufallsabstand und schreibt Tageszeitraum und `last_seen` erst
**nach** dem Commit. Diese Zeilen teilen alle Pakete eines Diensttags; in der Transaktion warteten zwei Uploads
aufeinander. Was der Rumpf ergänzt und die Antwort liest, geht am Anfang jedes Anlaufs auf Anfang.

### Rechtstexte ausgeben {#rechtstexte}

`rt_html()` in `rechtstexte_lib.php` ist die einzige Stelle, an der aus einer Eingabe HTML wird: erst säubern (auch
Steuerzeichen für die Schreibrichtung, mit denen ein Link etwas anderes zeigt als sein Ziel), dann den **ganzen** Text
maskieren, erst danach Struktur erkennen. Heraus kommen nur `h2 h3 p br ul ol li a` mit `href`, und Ziele nur von einer
Positivliste; ein abgelehntes bleibt als Text stehen. Nachweis: `tools/proben/rechtstexte/`.

- **Die Vorschau rendert auf dem Server** (`api/rechtstext_vorschau.php`). Ein zweiter Renderer im Browser läse eines
  Tages anders als der öffentliche.
- **Die öffentlichen Seiten laden `auth_guard.php` nicht,** der leitete auf die Anmeldung um. Sie nehmen eine vorhandene
  Sitzung an (`sitzung_starten('lesend')`), legen keine an und lesen die Rolle aus der Datenbank.
- Eine Historie der Texte gibt es nicht; mitgeliefert wird keiner.
