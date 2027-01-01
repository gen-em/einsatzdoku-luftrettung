## Verzeichnisstruktur {#verzeichnis}

```
server/                 die Webanwendung, wird 1:1 ausgeliefert
  *.php                 Seiten und Endpunkte
  *_lib.php             Bibliotheken, von außen gesperrt
  *_teile.php, *_dialog.php   Markup, das mehrere Seiten teilen
  api/                  JSON-Endpunkte hinter der Anmeldung (Ausnahmen: §api)
  assets/               Stylesheet, Skripte, Schriften, Symbole, fremde Bibliotheken
  migrations/           Hilfsdateien einzelner Migrationen
  vendor/               Bibliotheken, die auf dem Server laufen (phpseclib)
  demo/                 Fixture des Demo-Kontos
  doku/                 hierher kopiert die Kette die Handbücher
  schema.sql            Schema einer neuen Anlage
  version.php           WEB_VERSION, die einzige Stelle
  config.example.php    jede Angabe der config.php, beschrieben
watch/                  Garmin-App (Kapitel §uhr)
android/                Handy- und Wear-OS-App (Kapitel §android)
tools/                  Prüfmittel, Erzeuger, Arbeitsumgebung; je Ordner eine LIESMICH.md
docs/                   Dokumente; docs/konzepte/ laufende Konzepte
.github/workflows/      Prüfung und Auslieferung (Kapitel §kette)
```

Nur auf dem Server und nie im Repositorium: `config.php`, `install.lock`, `.sitzungen/`, `.zustand/`, `sicherungen/`,
`apk/` (§serverbestand).

### Bibliotheken des Servers {#bibliotheken}

Der Kopf jeder Datei sagt, warum sie so gebaut ist. **Lädt nichts** heißt: Die Datei zieht keine andere nach und läuft
ohne `config.php` oder Datenbank. Das ist Bedingung, weil Einrichter, Wartungsseite oder Fehlerweg sie brauchen.

| Datei | Zuständig für |
|---|---|
| `db.php` | Verbindung, Rollen, Kataloge, Helfer, Einstieg der mitlaufenden Jobs; verlangt `config.php` |
| `konfig_lib.php` | `konfig('app.timezone')`, der eine Leser der `config.php`. Lädt nichts |
| `eingabe_lib.php` | `post_text()`, `get_text()`, `post_datum()`, `get_datum()`. Lädt nichts |
| `transaktion_lib.php` | `db_transaktion()`. Lädt nichts |
| `format_lib.php` | aus Zahl, Größe oder Zeitpunkt wird Text; im Browser `format.js` |
| `email_lib.php` | eine Schreibweise und eine Prüfung für Adressen |
| `validate_lib.php` | gemeinsame Prüfschicht aller Schreibwege (§pruefschicht) |
| `ui.php`, `stammdaten_ui.php` | Seitenhülle und Bausteine (§oberflaeche) |
| `auth_guard.php` | Anmeldung, Rolle, CSRF, Tore vor jeder Seite (§sitzung) |
| `sitzung_lib.php`, `session_lib.php` | Ablage und Start der Sitzung; Abmelden samt Räumung im Browser |
| `konto_lib.php`, `konten_einstellungen_lib.php` | Lebenszyklus eines Kontos, Werte der Karte „Konten" |
| `totp_lib.php`, `passkey_lib.php`, `rueckweg_lib.php` | Zweitfaktor, Passkeys, Rückweg (§zweitfaktor) |
| `einwilligung_lib.php`, `einstieg_lib.php`, `rechtstexte_lib.php` | Rechtstexte, ihre Annahme, Dialoge nach der Anmeldung |
| `nachweis_lib.php` | Nachweisdateien für Einrichter, Wiederanlauf und Notzugang |
| `kontopaar_lib.php`, `standbuch_lib.php` | Schlüsselpaar des Kontos, Abschrift des Standbuchs (§kontopaar, §bindung) |
| `serverkrypto_lib.php`, `schluesselwechsel_lib.php` | die zwei Schlüssel des Servers, Siegel `edsk1:`, Wechsel |
| `diensttag_lib.php`, `tageszuordnung_lib.php` | Diensttage anlegen, einfrieren, umhängen, umdatieren |
| `einsatz_lib.php`, `mission_fields.php`, `mission_fields_lib.php` | Einsatz laden, Feldkatalog und seine Sichten |
| `trash_lib.php`, `nachbearbeitung_lib.php` | Papierkorb; Zuordnung offener Diensttage |
| `spur_lib.php` | GPS-Spuren, der einzige Zugriff auf `track_stuecke` (§spuren) |
| `geraete_lib.php`, `geraetemodelle.php`, `geraetemodelle_lib.php` | Gerätekennung; Modelltabelle (erzeugt) und Nachlösen |
| `kopplung_lib.php`, `apk_lib.php` | Kopplungssitzungen; Liste der APK-Dateien |
| `backup_lib.php`, `adminbackup_lib.php`, `komplett_lib.php`, `sicherungsziel_lib.php`, `zip_lib.php` | die Backups (Kapitel §backups) |
| `jobs_lib.php`, `wartung_lib.php`, `migration_lib.php` | Hintergrundjobs, Wartungsmodus und Überlast, Updates |
| `protokoll_lib.php`, `protokoll_archiv_lib.php`, `systemmeldung_lib.php` | Betriebsprotokoll, Archiv, Fehlerprotokoll |
| `mail_lib.php`, `smtp.php` | Katalog und Warteschlange der E-Mails; Versand |
| `status_lib.php`, `statistik_lib.php`, `speicher_lib.php`, `plattform_lib.php` | Erhebungen der Betriebsseiten |
| `ratelimit_lib.php`, `netz_lib.php`, `kopfzeilen_lib.php` | Ratenschutz, Client-Adresse, Sicherheitskopfzeilen |
| `instanz_lib.php`, `umgebung_lib.php`, `ankuendigung_lib.php`, `geocoder_lib.php` | Name der Installation, Testanlage, Ankündigung, Adresssuche |
| `demo_lib.php`, `doku_lib.php` | Demo-Konto; Handbücher als Seiten |
| `php_mindest.php` | die PHP-Untergrenze, lesbar auch für alte PHP-Fassungen. Lädt nichts |

### Endpunkte ohne Anmeldung {#api}

`ingest.php` und `pair.php` (Geräte), `auth_salt.php`, `api/csp_bericht.php`, `api/health.php`, `jobs.php`,
`api/rechtstext_vorschau.php` nur mit Anmeldung, aber ohne Datenbankzugriff auf Konten. Alles übrige unter `api/` lädt
`auth_guard.php`, verlangt beim Schreiben das CSRF-Token und antwortet auch bei Fehlern mit JSON.

### Skripte im Browser {#skripte}

| Gruppe | Dateien |
|---|---|
| Verschlüsselung | `crypto.js`, `inhalt2.js`, `huelle2.js`, `kontopaar.js`, `standbuch.js`, `keyguard.js`, `unlock.js`, `patient.js`, `ortsdaten.js`, `schluessel.js`, `rueckweg.js`, `umdatieren.js`, `wartungslauf.js` |
| Grundlagen | `api.js` (jede Anfrage), `html.js` (Maskierung, Meldung), `format.js`, `symbol.js`, `forms.js`, `dialog.js`, `confirm.js`, `vorladen.js` |
| Karten und Orte | `map_layers.js`, `map_fullscreen.js`, `geo.js`, `luftlinie.js`, `ortsfeld.js`, `ortswahl.js`, `locparse.js`, `geocoder.js`, `vorschlagsliste.js` |
| Listen und Seiten | `missiontable.js`, `daylist.js`, `blatt.js`, `listenkopf.js`, `kartenfilter.js`, `suchtext.js`, `reiter.js`, `schublade.js`, `menue.js`, `klappkarte.js`, `wahlkarten.js`, `segment.js` |
| Dateien | `gpx.js`, `schneiden.js`, `import.js`, `import_profiles.js`, `import_ui.js`, `export.js` |
| Anmeldung und Konto | `pwquality.js`, `passkey.js`, `zweitfaktor.js`, `qr.js`, `pow.js`, `pow-worker.js`, `kopplung.js`, `rueckfrage.js` |
| Eingabe, Blätter, Übriges | `datumsfeld.js`, `zeitfeld.js`, `blatt-drucken.js`, `blatt-uebergabe.js`, `schluesselblatt.js`, `kopieren.js`, `darstellung.js`, `doku.js`, `ankuendigung.js`, `rechtstext_vorschau.js` |

Fremde Bibliotheken liegen unter `assets/vendor/`, mit Herkunft und SHA-256 im Dateikopf; `tools/quelltext/`
`fremdsummen` rechnet die Summe nach.

### Werkzeuge {#werkzeuge}

Die Arbeitsumgebung beschreibt `Sandbox-Setup.md`, welche Prüfung wann läuft `Pruefablauf.md`, was ein Werkzeug misst
seine `LIESMICH.md`. Hier steht nur, was wo liegt.

| Ordner | Inhalt |
|---|---|
| `sandbox`, `pruefstand` | Umgebung aufbauen und starten; Ablaufplan, Auswahl nach Berührung, Bericht |
| `quelltext`, `zaehlung`, `spaltenregister`, `kettenaufrufe`, `schemaprobe`, `steuerung` | Riegel, die nur lesen |
| `proben` | Prüfungen gegen die laufende Anlage |
| `bedienprobe`, `screenshots`, `stilvergleich`, `barrierefreiheit`, `motor.mjs` | Prüfungen im Browser |
| `referenzdatensatz` | erfundener Bestand, Fixture des Demo-Kontos, Kreislaufvergleiche |
| `messstand` | Messung an einem Konto mit 5 000 Einsätzen |
| `erzeugen` | Tabellen, Logos, Bilder, Modelltabelle |
| `uhr-pruefstand` | Garmin-SDK, Simulator, Eingabemessung |
| `kette`, `integritaetswache`, `zweitfaktor` | was die Auslieferung und Stufe 2 brauchen |
