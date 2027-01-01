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
