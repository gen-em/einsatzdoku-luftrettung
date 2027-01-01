# Gen-EM NAdoku — Technische Dokumentation

Wie die Anwendung gebaut ist und warum. Bedienung: `Handbuch.md`, Betrieb: `Betreiberhandbuch.md`, Einrichten:
`Installation.md`, Schnittstelle der Geräte: `JSON-Vertrag.md`, Zusagen und Grenzen: `Bedrohungsmodell.md`.

1. Architekturüberblick
2. Verzeichnisstruktur
3. Datenmodell
4. Anmeldung und Konten
5. Verschlüsselung
6. Diensttage und Einsätze
7. GPS-Daten
8. Geräte
9. Backups
10. Betrieb
11. Oberfläche
12. Schutz der Endpunkte
13. Plattform und Name der Installation
14. Uhr-App (Garmin)
15. Android-Apps
16. Auslieferungskette
17. Entwickeln

## 1. Architekturüberblick

```
Garmin-Uhr (Monkey C) ──┐
Handy (Kotlin) ─────────┼─ HTTPS, JSON ──► ingest.php, pair.php ──┐
  ▲ Data Layer          │  X-Device-Id, X-Api-Key                 │
Wear-OS-Uhr (Kotlin) ───┘                                         ├─► MySQL / MariaDB
                                                                  │   sicherungen/ (Dateien)
Browser ─── HTTPS, Sitzung ──► *.php (Seiten), api/… (JSON) ──────┘
  Ver- und Entschlüsselung, Karten, Import, Export
```

- **Der Server ist geräteneutral.** Er kennt nur den Vertrag (`JSON-Vertrag.md`), keine Gerätetypen.
- **Geschütztes wird auf dem Gerät oder im Browser verschlossen.** Der Server prüft Form und Größe, nie den Inhalt.
  Was verschlossen ist und was nicht: Abschnitt 5.5. Gegen wen das hält: `Bedrohungsmodell.md`; bei Widerspruch gilt jenes.
- **Zeiten** liegen in UTC und werden in der Zeitzone der Installation angezeigt (Vorgabe Europe/Berlin).
- **Jede Abfrage ist nach `user_id` getrennt.** Eine fremde Kennung ergibt 404, nicht 403.
- **Ein Gerät löscht lokale Daten erst, wenn der Server sie bestätigt hat.**
- **Kein Framework, kein Bauschritt, keine fremde Quelle zur Laufzeit.** PHP 8.2, JavaScript ohne Übersetzer,
  Bibliotheken und Schriften liegen im Repositorium (`Lizenzen.md`).

Wer etwas ändert, beginnt bei `CLAUDE.md` (Regeln), dann Kapitel 17 (Rezepte).

## 2. Verzeichnisstruktur

```
server/                 die Webanwendung, wird 1:1 ausgeliefert
  *.php                 Seiten und Endpunkte
  *_lib.php             Bibliotheken, von außen gesperrt
  *_teile.php, *_dialog.php   Markup, das mehrere Seiten teilen
  api/                  JSON-Endpunkte hinter der Anmeldung (Ausnahmen: Abschnitt 2.2)
  assets/               Stylesheet, Skripte, Schriften, Symbole, fremde Bibliotheken
  migrations/           Hilfsdateien einzelner Migrationen
  vendor/               Bibliotheken, die auf dem Server laufen (phpseclib)
  demo/                 Fixture des Demo-Kontos
  doku/                 hierher kopiert die Kette die Handbücher
  schema.sql            Schema einer neuen Anlage
  version.php           WEB_VERSION, die einzige Stelle
  config.example.php    jede Angabe der config.php, beschrieben
watch/                  Garmin-App (Kapitel 14)
android/                Handy- und Wear-OS-App (Kapitel 15)
tools/                  Prüfmittel, Erzeuger, Arbeitsumgebung; je Ordner eine LIESMICH.md
docs/                   Dokumente; docs/konzepte/ laufende Konzepte
.github/workflows/      Prüfung und Auslieferung (Kapitel 16)
```

Nur auf dem Server und nie im Repositorium: `config.php`, `install.lock`, `.sitzungen/`, `.zustand/`, `sicherungen/`,
`apk/` (Abschnitt 9.3).

### 2.1 Bibliotheken des Servers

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
| `validate_lib.php` | gemeinsame Prüfschicht aller Schreibwege (Abschnitt 11.12) |
| `ui.php`, `stammdaten_ui.php` | Seitenhülle und Bausteine (Abschnitt 11) |
| `auth_guard.php` | Anmeldung, Rolle, CSRF, Tore vor jeder Seite (Abschnitt 4.1) |
| `sitzung_lib.php`, `session_lib.php` | Ablage und Start der Sitzung; Abmelden samt Räumung im Browser |
| `konto_lib.php`, `konten_einstellungen_lib.php` | Lebenszyklus eines Kontos, Werte der Karte „Konten" |
| `totp_lib.php`, `passkey_lib.php`, `rueckweg_lib.php` | Zweitfaktor, Passkeys, Rückweg (Abschnitt 4.12) |
| `einwilligung_lib.php`, `einstieg_lib.php`, `rechtstexte_lib.php` | Rechtstexte, ihre Annahme, Dialoge nach der Anmeldung |
| `nachweis_lib.php` | Nachweisdateien für Einrichter, Wiederanlauf und Notzugang |
| `kontopaar_lib.php`, `standbuch_lib.php` | Schlüsselpaar des Kontos, Abschrift des Standbuchs (Abschnitt 5.7, Abschnitt 5.9) |
| `serverkrypto_lib.php`, `schluesselwechsel_lib.php` | die zwei Schlüssel des Servers, Siegel `edsk1:`, Wechsel |
| `diensttag_lib.php`, `tageszuordnung_lib.php` | Diensttage anlegen, einfrieren, umhängen, umdatieren |
| `einsatz_lib.php`, `mission_fields.php`, `mission_fields_lib.php` | Einsatz laden, Feldkatalog und seine Sichten |
| `trash_lib.php`, `nachbearbeitung_lib.php` | Papierkorb; Zuordnung offener Diensttage |
| `spur_lib.php` | GPS-Spuren, der einzige Zugriff auf `track_stuecke` (Abschnitt 7) |
| `geraete_lib.php`, `geraetemodelle.php`, `geraetemodelle_lib.php` | Gerätekennung; Modelltabelle (erzeugt) und Nachlösen |
| `kopplung_lib.php`, `apk_lib.php` | Kopplungssitzungen; Liste der APK-Dateien |
| `backup_lib.php`, `adminbackup_lib.php`, `komplett_lib.php`, `sicherungsziel_lib.php`, `zip_lib.php` | die Backups (Kapitel 9) |
| `jobs_lib.php`, `wartung_lib.php`, `migration_lib.php` | Hintergrundjobs, Wartungsmodus und Überlast, Updates |
| `protokoll_lib.php`, `protokoll_archiv_lib.php`, `systemmeldung_lib.php` | Betriebsprotokoll, Archiv, Fehlerprotokoll |
| `mail_lib.php`, `smtp.php` | Katalog und Warteschlange der E-Mails; Versand |
| `status_lib.php`, `statistik_lib.php`, `speicher_lib.php`, `plattform_lib.php` | Erhebungen der Betriebsseiten |
| `ratelimit_lib.php`, `netz_lib.php`, `kopfzeilen_lib.php` | Ratenschutz, Client-Adresse, Sicherheitskopfzeilen |
| `instanz_lib.php`, `umgebung_lib.php`, `ankuendigung_lib.php`, `geocoder_lib.php` | Name der Installation, Testanlage, Ankündigung, Adresssuche |
| `demo_lib.php`, `doku_lib.php` | Demo-Konto; Handbücher als Seiten |
| `php_mindest.php` | die PHP-Untergrenze, lesbar auch für alte PHP-Fassungen. Lädt nichts |

### 2.2 Endpunkte ohne Anmeldung

`ingest.php` und `pair.php` (Geräte), `auth_salt.php`, `jobs.php`, `api/health.php` und `api/csp_bericht.php`. Alles übrige
unter `api/` lädt `auth_guard.php`, verlangt beim Schreiben das CSRF-Token und antwortet auch bei Fehlern mit JSON.

### 2.3 Skripte im Browser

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

### 2.4 Werkzeuge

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

## 3. Datenmodell

Maßgeblich ist `server/schema.sql` mit seinen Kommentaren. Hier steht, was man dort nicht sieht.

### 3.1 Vier Grundsätze

- **Jeder Stammdatensatz gehört einem Konto** (`user_id NOT NULL`). Gemeinsame Einträge gibt es nicht.
- **Ein Diensttag friert ein.** Er kopiert beim Zuordnen Standort, Rettungsmittel, Rollen und Fähigkeiten. Änderungen
  an den Stammdaten wirken nur auf künftige Dienste.
- **Regeln stehen im Code, nicht im Schema,** wo sie vom Typ abhängen: `pruef_rettungsmittel()` (Standort nur beim Typ
  `standard` Pflicht), `veh_caps_erlaubt()` (wer Winde und Bergwacht führen darf).
- **Ortsdaten liegen nur verschlossen in der Datenbank.** Spalten oder Tabellen für Klartext davon gibt es nicht.

### 3.2 Konto und Anmeldung

| Tabelle | Was man wissen muss |
|---|---|
| `users` | Rolle (`user`, `support`, `admin`, `betreiberin`) und Status (`unbestaetigt`, `wartet`, `aktiv`, `gesperrt`). `password_hash` ist NULL, solange kein Passwort gesetzt ist. `kdf_salt` und `kdf_iter` gehören zur Ableitung im Browser; `pat_wrap_pw` und `pat_wrap_rc` sind die zwei Hüllen des Inhaltsschlüssels, `pat_key_check` seine Prüfsumme. `session_epoch` beendet bei jeder Erhöhung alle Sitzungen. `totp_*`, `rw_*`, `kp_*`: Abschnitt 4.12, Abschnitt 5.7. `logo_wahl` und `darstellung`: leer heißt „Standard der Installation" bzw. „Umschalter" |
| `totp_codes` | Wiederherstellungscodes als Hash, **nicht** am Serverschlüssel: Sie sind der Rückweg, wenn das Geheimnis nicht mehr aufgeht. Angenommen wird mit einem `UPDATE … WHERE benutzt_am IS NULL` |
| `vertraute_geraete` | SHA-256 des Cookies. Ob eine Zeile gilt, rechnet die Prüfung aus `angelegt_am` und der heutigen Dauer, nicht aus einem gespeicherten Ende |
| `passkeys` | eindeutig über `credential_hash`, weil ein Index über die Kennung selbst zu lang würde. `rp_id` bindet an die Adresse der Anlage. Schlüssel als PEM, damit die Anmeldung ohne CBOR auskommt |
| `password_resets` | SHA-256 des Tokens, höchstens ein offener je Konto. Geschrieben nur von `konto_lib.php`; jeder Passwortwechsel entwertet alle |
| `konto_einwilligungen` | eine Zeile je Konto und Text; der Verlauf steht im Protokoll |
| `stand_blaetter` | Abschrift des Standbuchs: 16 Blätter und das Gerätebuch (Abschnitt 5.9) |

User-Agent, Gerätename oder AAGUID werden nirgends gespeichert.

### 3.3 Geräte

| Tabelle | Was man wissen muss |
|---|---|
| `devices` | Kennung und Hash des API-Schlüssels. Abschalten über `active`, nicht löschen. Höchstens `MAX_GERAETE` (5) echte je Konto; `manual-<user_id>` ist ein virtuelles Gerät für Einträge von Hand, immer inaktiv und in Listen ausgeblendet. `geraet_art`, `geraet_modell`, `geraet_teil` sind NULL-fähig, weil nur die Kopplung etwas über das Gerät weiß. `abgewiesen_seit` und `abgewiesen_anzahl`: Abschnitt 12.7. `spk` und `herkunft`: Abschnitt 5.9 |
| `pair_sessions` | eine schwebende Kopplung, 10 Minuten ab `erstellt_am`. Keine Endzustände: Bestätigt und verworfen werden gelöscht (Abschnitt 8.4) |
| `deleted_refs` | 90 Tage Sperre gelöschter `client_ref`, für Einsätze und Ruhesegmente, gegen Wiederkehr aus dem Gerätepuffer |

### 3.4 Dienste und Einsätze

| Tabelle | Was man wissen muss |
|---|---|
| `days` | ein Dienst, kein Kalendertag; mehrere je Datum sind erlaubt. `kind IS NULL`: noch nicht zugeordnet. `vehicle_id IS NULL` bei gesetztem `vehicle_name`: ein Rettungsmittel nur für diesen Dienst. `created_at` ist die Serverzeit und der Anker des Ersetzfensters (Abschnitt 8.5) |
| `day_refs` | Kennungen, unter denen Geräte diesen Dienst führen. Nach dem Zusammenführen trägt ein Dienst mehrere, und `ingest.php` findet ihn ohne Umleitung |
| `day_crew`, `day_capabilities` | eingefrorener Rollensatz und Fähigkeiten. Auch leere Zeilen gehören dazu: Sie sagen, welche Rollen es gab |
| `missions` | `UNIQUE(device_id, client_ref)` ist der Anker gegen Dubletten. `uhr_gesperrt`: Das Gerät darf nicht mehr überschreiben; in Backup und Export heißt das Feld `manual`. `origin`: Herkunft, ändert sich nie. `edited`: nach dem Anlegen verändert. `crew_override`: eigene Besatzung in `mission_crew`, sonst gilt `day_crew`. `pat_blob` und `ort_huelle`: Abschnitt 5.5. Spaltenregister: `mf_missions_register()` (Abschnitt 11.10) |
| `mission_phases` | Phasen 2 bis 9, Nummer und Zeit. Mehrere je Phase sind Korrekturen, keine Dubletten. Der Abschluss ist `ended_at`, keine Phase |
| `mission_crew`, `mission_resources` | Besatzung und weitere Rettungsmittel je Einsatz |
| `rest_segments` | Ruheabschnitte, dasselbe Schema gegen Dubletten |
| `track_stuecke` | verschlossene Spurstücke (Abschnitt 7) |
| `track_cuts` | gesperrte Zeiträume nach Schneiden oder Löschen. `mission_id IS NULL`: ein gelöschter Zeitraum |

`letzter_punkt_am` an Einsatz und Segment ist die **Ankunft** des letzten Punkts, nicht seine Aufzeichnung: Eine Uhr
kann einen Puffer Wochen später senden.

### 3.5 Stammdaten

`bases`, `vehicles`, `vehicle_roles`, `vehicle_capabilities`, `crew_presets`, `resources`, `bw_units`,
`transport_dests`, `user_defaults`. `vehicles` hat zwei Achsen: `kind` (`air`, `ground`) bestimmt Rollen, Kacheln und
Höhenangaben, `typ` (`standard`, `bergwacht`, `veranstaltung`, `sonstiges`) die Art des Dienstes. Rollen stammen aus
`CREW_ROLES` in `db.php`. `missions.transport_dest` ist ein Vorschlag aus `transport_dests`, kein Verweis.

### 3.6 Betrieb

| Tabelle | Was man wissen muss |
|---|---|
| `app_state` | Schlüssel und Wert, **höchstens 190 Zeichen**. Längeres braucht eine eigene Tabelle |
| `rate_limits` | Versuche je Topf und Merkmal, mit Stufe der Sperrleiter. Die Töpfe stehen in `RATE_GRENZEN` (Abschnitt 12.6) |
| `sicherheit_ereignisse` | eine Zeile je Sperre, mit Adresse im Klartext, 30 Tage. Ins Komplett-Backup geht nur die leere Tabelle |
| `protokoll_ereignisse` | Betriebsprotokoll, **ohne Fremdschlüssel auf `users`**: Sonst löschte die Kontolöschung ihren eigenen Eintrag (Abschnitt 10.6) |
| `mail_warteschlange` | jede ausgehende Nachricht; Adresse und Text fallen beim Zustellen weg (Abschnitt 10.1) |
| `jobs`, `job_laeufe` | Zustand und Verlauf der Hintergrundjobs. `laeuft_seit` ist ein Zeitpunkt, kein Schalter: Ein abgestürzter Lauf gäbe sonst nie frei |
| `backup_targets`, `sicherungsziel_dateien` | Backup-Ziele mit versiegelten Zugangsdaten; was dort liegt |
| `rechtstexte` | vier Texte mit von Hand gesetztem Standdatum |
| `csp_berichte` | zusammengefasste Verstöße gegen die Richtlinie, ohne Adresse und Konto |
| `schema_migrations` | welche Updates gelaufen sind (Abschnitt 10.4) |

## 4. Anmeldung und Konten

Was eine Zusage gegen wen hält, steht in [Bedrohungsmodell.md](Bedrohungsmodell.md). Hier steht, wie es gebaut ist.

### 4.1 Wie eine Sitzung endet

Abmelden, Ablauf, gelöschtes Konto und Passwortwechsel laufen alle über `session_lib.php`. Eine bloße Weiterleitung führte
kein Skript aus, und die Schlüssel blieben im Browser liegen. Unter `api/` antwortet `auth_guard.php` mit 401 und JSON.

Rolle und Existenz des Kontos kommen bei **jeder Anfrage** aus der Datenbank, nie aus der Sitzung; ein Rollenentzug wirkt
sofort. Jeder Passwortwechsel erhöht `users.session_epoch` in derselben Transaktion, und jede Sitzung mit einem älteren
Stand ist beendet. Die Sitzung, die den Wechsel auslöst, zieht mit.

`pat_key_check` ist eine Prüfsumme des Inhaltsschlüssels aus dem Browser. Der Server kann die Hüllen nicht öffnen und
merkte sonst nicht, wenn eine neue Hülle einen anderen Schlüssel trägt; dann wäre jeder Datensatz unlesbar. Geprüft wird
beim Passwortwechsel, beim Reset und beim Einspielen eines Backups.

### 4.2 Passwort setzen

`pw_handling.php` ist die einzige Stelle, an der ein Passwort über einen Einmal-Link entsteht. Was gilt, liest der Server
aus dem Konto, nie aus der Anfrage:

- **Erstvergabe** (`pat_wrap_rc IS NULL`): Der Browser erzeugt Inhalts- und Wiederherstellungsschlüssel, zeigt letzteren
  einmal und lässt ihn bestätigen.
- **Reset:** verlangt den Wiederherstellungsschlüssel, packt den Inhaltsschlüssel neu und lässt `pat_wrap_rc` stehen.

Hash, Salz und Hüllen werden in einer Transaktion geschrieben; ein anmeldbares Konto ohne Hüllen gibt es nicht. Die
Verwaltung kann nur den Link schicken. Passwort ändern packt im Browser um; gelingt das nicht, ändert sich nichts.

Der Token verschwindet beim ersten Aufruf aus der Adresse in eine eigene Sitzung (`EDPWSESS`), damit eine offene Anmeldung
im selben Browser unberührt bleibt. Ihr Cookie ist `SameSite=Lax`: Der Link kommt aus dem Mailprogramm, `Strict` käme nicht
zurück.

### 4.3 Adresse ändern

Im Profil verlangt der Wechsel das Passwort. Sonst könnte, wer eine offene Sitzung übernimmt, die Adresse umschreiben und
sich einen Setz-Link schicken. Die Hinweismail geht an die **alte** Adresse.

Ändert die Verwaltung die Adresse, gilt sie sofort, ist aber **sieben Tage unbestätigt** (`ADRESSE_FRIST_S`): Solange geht
kein Setz-Link hinaus, es sei denn, die alte Adresse stimmt zu. Die Mail dorthin führt auf `adresse_verwaltung.php`; der
Aufruf ändert nichts, weil Mailprogramme Links vorab abrufen, erst der Knopf antwortet. Ein Widerspruch setzt zurück,
beendet Sitzungen und offene Links und meldet es jeder BetreiberIn. Bei mehreren Wechseln bleibt die erste alte Adresse
stehen. Gespeichert in `app_state` unter `adresse_offen:<id>` und `adresse_alt:<id>`.

### 4.4 Formular-Token

Jedes Formular trägt `csrf_field()`, jede JSON-Anfrage den Kopf `X-CSRF`, auch die Anmeldung: Sonst meldete eine fremde
Seite den Browser in ein Konto des Angreifers an, und neue Eingaben landeten dort. Geprüft wird bei der Anmeldung vor allen
Zählern, denn ein abgelaufenes Formular ist kein Fehlversuch. Nach der Anmeldung entsteht ein neues Token.

### 4.5 Demo-Konto

Ein Konto mit erfundenen Daten und öffentlichen Zugangsdaten. Für dieses **eine** Konto liegt das Schlüsselmaterial auf dem
Server (`server/demo/fixture.json.gz`), damit ein Zurücksetzen den Bestand wieder lesbar macht. Jede Funktion in
`demo_lib.php` arbeitet auf der Kennung aus `app_state.demo_user_id` und nimmt keine von außen an.

- **Zurückgesetzt** wird 30 Minuten nach der ersten Änderung, sonst einmal am Tag, von der nächsten Anfrage des Kontos,
  **bevor** sie ihre Daten liest. Gemerkt wird die Änderung bei jeder gültigen Absendung und jedem Upload;
  `DEMO_POST_OHNE_MARKE` nennt Skripte, die dort sicher nichts schreiben.
- Eingespielt wird über `edbak_restore()` in einer Transaktion samt Konto, Hüllen und Geräten. Orte und GPS-Daten
  verschließt dabei der Server mit dem öffentlichen Schlüssel des Kontos; das tut er für kein anderes.
- **Die Hüllen in der Fixture hängen nicht am Server-Anteil,** und ihre Rundenzahl muss in `KDF_ITER_LISTE` stehen. Beides
  prüfen Erzeuger und Einspieler, weil die Datei reist.
- **Gesperrt ist die Identität:** Profil, Passwort, Zurücksetzen per E-Mail. Sonst fände die nächste BesucherIn ein Konto,
  dessen öffentliche Zugangsdaten nicht stimmen. `reset_request.php` weist still ab.
- Die Töpfe `demo` (20 je Stunde und Adresse) und `demog` (300 je Stunde) zählen **gelungene** Anmeldungen.

Die Fixture erzeugt `tools/referenzdatensatz/fixture/erzeugen.php`.

### 4.6 Lebenszyklus eines Kontos

`konto_lib.php` ist der eine Ort, an dem Konten und Setz-Links entstehen. Der Einrichter braucht sie vor der `config.php`;
deshalb lädt sie `db.php` nur, wenn es geht, und nimmt eine Verbindung entgegen. Wer dort eine Funktion aus einer bedingt
geladenen Datei ruft, richtet danach einmal neu ein (`bash tools/sandbox/hochfahren.sh --neu`).

| von | nach |
|---|---|
| `unbestaetigt` | `wartet`, `aktiv`, `gesperrt` |
| `wartet` | `aktiv`, `gesperrt` |
| `aktiv` | `gesperrt` |
| `gesperrt` | `aktiv` |

**Entsperren leert auch `loeschung_am`,** sonst löschte der Job ein Konto, dessen Löschung gerade zurückgenommen wurde.
Geprüft wird der Zustand beim Anmelden, bei jeder Anfrage und in `ingest.php` (403 mit `konto`, nach der Schlüsselprüfung;
das Gerät puffert).

Die Einstellungen dazu hält `konten_einstellungen_lib.php`: Betriebsart (Vorgabe `einladung`, auch bei einem unbekannten
Wert), Fristen, Mengengrenzen, Demo-Anmeldung. **Leer ist ein Wert:** Eine leere Aufbewahrung heißt „unbegrenzt" und darf nicht
auf die Vorgabe zurückfallen.

**Gelöscht wird ein Konto nur über `konto_loeschen()`.** Sie räumt auch, was an keinem Fremdschlüssel hängt: GPS-Daten,
Backup-Ordner, wartende Mails, Sperrliste der Geräte und die Marken in `app_state`. Nach einer Wiederherstellung kann eine
Kontonummer ein zweites Mal vergeben werden; ein Rest träfe dann das falsche Konto.

**Selbstlöschung:** Das Konto wird gesperrt und nach 30 Tagen gelöscht, höchstens fünf je Joblauf. Die Anmeldung nimmt die
Löschung zurück; `login.php` und `auth_guard.php` lassen diesen Sperrgrund deshalb durch.

### 4.7 Registrierung

1. `registrieren.php` nimmt Adresse, Name und die Zustimmungen, kein Passwort: Der Datenschlüssel hängt am Server-Anteil und
   der an der Kontonummer, also muss das Konto zuerst da sein.
2. Das Konto entsteht als `unbestaetigt`, der Link gilt 48 Stunden.
3. `pw_handling.php` setzt Passwort und Schlüssel; danach ist das Konto `aktiv` oder `wartet` auf Freischaltung.
4. Unbestätigte Konten löscht `konto_verfall` nach 48 Stunden, wartende nach der eingestellten Frist.

**Die Antwort ist in jedem Fall dieselbe,** in Text und Dauer, auch bei belegter Adresse oder einer Wegwerfadresse. Was los
ist, sagt nur die Mail, und die geht erst nach der Antwort hinaus. Auch keine Bremse meldet sich, sonst läse ein Skript
darin, woran es scheitert:

| Bremse | Was |
|---|---|
| Rechenaufgabe | SHA-256 mit 16 Nullbits (`POW_BITS`), im Worker gelöst, einmal gültig, zwei Stunden lang; verteuert Masse, hält niemanden auf |
| Honigtopf, Mindestdauer | verstecktes Feld; signierter Zeitstempel, mindestens 4 Sekunden |
| Töpfe | 10 je Stunde und IP, 100 je Stunde insgesamt, 3 je Tag und **Zieladresse** (als Hash) |
| Wegwerfliste | `server/wegwerfdomains.txt`, prüft auch Unterdomains, wird nie zur Laufzeit geholt |

### 4.8 Einwilligungen

| Text | Zustimmung | neue Fassung |
|---|---|---|
| Nutzungsbedingungen, AVV | angenommen | sperrt bis zur Annahme |
| Datenschutz | zur Kenntnis genommen | Streifen auf jeder Seite |
| Impressum | keine | nichts |

Verglichen werden `rechtstexte.stand_am` und `konto_einwilligungen.stand_am`. **Ein Text ohne Stand verlangt nichts,** sonst
sperrte ein leerer Platzhalter alle aus. Das Tor in `auth_guard.php` lässt Abmelden, Export und Löschen offen; Endpunkte
und Geräte betrifft es nicht. Wer wann was annahm, steht im Protokoll.

### 4.9 Mengengrenze

Je Konto gelten eine Grenze für Einsätze und eine für Speicher; der größere Anteil zählt. `NULL` in der Kontozeile heißt
„die Vorgabe gilt". Jeder **anlegende** Weg fragt `konto_anlegen_pruefen()` und antwortet mit `507`; Bearbeiten und Löschen
bleiben frei, und der Papierkorb zählt nicht, sonst käme niemand mehr unter die Grenze. Der Stand liegt als `mengen:<id>` in
`app_state`, wird bei jedem Upload geschätzt und nachts gemessen. Das Demo-Konto hat feste, kleine Grenzen.

### 4.10 Einstiege nach der Anmeldung

Es erscheint höchstens einer, in dieser Reihenfolge (`einstieg_faellig()`):

1. Einwilligung, eine eigene Seite.
2. Rückfrage zum Schlüsselblatt, nur BetreiberIn: alle drei Monate und sofort nach einem Schlüsselwechsel. Der Server nennt
   je Wert zwei Gruppen, die vom Blatt abzutippen sind, und vergleicht alle vier, damit die Dauer nichts verrät.
3. Rückfrage zum Notfallblatt: nach 30 Tagen, 6 Monaten, dann jährlich. Die Uhr startet bei der Anmeldung.
4. Erste Schritte, eine Karte und kein Dialog. „Brauche ich nicht" ist eine Antwort und wird gemerkt.

**Das Notfallblatt füllt der Browser.** `notfallblatt.php` liefert ein leeres Blatt, `blatt-uebergabe.js` reicht den Schlüssel
per `postMessage` hinüber und prüft Ursprung und Fenster. In der Adresse stünde er im Verlauf. Später lässt es sich deshalb
nicht noch einmal drucken; wer es verliert, erzeugt einen neuen Schlüssel.

**Einen neuen Wiederherstellungsschlüssel** rechnet `schluessel.js`. Vor dem Verpacken hält es den Inhaltsschlüssel gegen
`pat_key_check`; ein falscher würde sonst verpackt und der alte Rückweg überschrieben. Das Passwort wird verlangt, damit
niemand mit einer fremden Sitzung den Zettel entwertet.

### 4.11 Wer darf was

Die Tabelle ist die **Vorgabe**: `tools/proben/rollen/probe.php` liest sie zwischen den zwei Markierungen und fährt jede
Zelle. Wer ein Tor ändert, ändert die Zeile; wer eine Handlung ergänzt, ergänzt eine.

- **Zahl:** der Statuscode. `403` ist das Rollentor.
- **`durch`:** Die Probe schickt ein falsches Formular-Token, und die Ablehnung kommt vom Token, nicht von der Rolle. So
  belegt sie den Weg, ohne etwas auszuführen.
- **Frischer Code:** Die Handlung steht in `ZF_FRISCH_HANDLUNGEN` und verlangt einen Code, der höchstens 15 Minuten alt ist.
- `{ziel}`, `{admin}`, `{support}` und `{betreiberin}` sind Konten, die die Probe anlegt und wieder löscht.
- **Nach oben kein Griff:** Ein Admin sieht das Konto einer BetreiberIn und ändert nichts daran. Support betreut nur Konten
  ohne Rolle.

<!-- rollenprobe:anfang -->
| Handlung | Aufruf | user | support | admin | betreiberin | frischer Code |
|---|---|---|---|---|---|---|
| Protokoll: die Seite | `GET admin_protokoll.php` | 403 | 200 | 200 | 200 | — |
| Protokoll: Reiter Verwaltung | `GET admin_protokoll.php?r=verwaltung` | 403 | 200 | 200 | 200 | — |
| Protokoll: Reiter Sicherheit | `GET admin_protokoll.php?r=sicherheit` | 403 | 403 | 403 | 200 | — |
| Protokoll: Reiter E-Mail | `GET admin_protokoll.php?r=email` | 403 | 200 | 200 | 200 | — |
| Protokoll: Reiter Jobs | `GET admin_protokoll.php?r=jobs` | 403 | 403 | 200 | 200 | — |
| Protokoll: Reiter Sicherung | `GET admin_protokoll.php?r=sicherung` | 403 | 403 | 200 | 200 | — |
| Protokoll: Reiter Ziele | `GET admin_protokoll.php?r=ziele` | 403 | 403 | 403 | 200 | — |
| Protokoll: Reiter System | `GET admin_protokoll.php?r=system` | 403 | 403 | 403 | 200 | — |
| Protokoll: Archiv | `GET admin_protokoll.php?r=archiv` | 403 | 403 | 403 | 200 | — |
| Protokoll: Archiv herunterladen | `POST admin_protokoll.php action=archiv_laden` | 403 | 403 | 403 | durch | — |
| Protokoll: Fehlerkennung wechselt auf System | `GET admin_protokoll.php?q=0badc0de` | 403 | 200 | 200 | 303 | — |
| Protokoll: unbekannter Reiter | `GET admin_protokoll.php?r=gibtesnicht` | 403 | 404 | 404 | 404 | — |
| Protokoll: Fristen und Archiv einstellen | `POST betrieb_server.php action=protokoll` | 403 | 403 | 403 | durch | — |
| Komplett-Backup: die Seite | `GET admin_komplettsicherung.php` | 403 | 403 | 403 | 200 | — |
| Komplett-Backup: herunterladen | `POST admin_komplettsicherung.php action=herunterladen` | 403 | 403 | 403 | durch | ja |
| Komplett-Backup: jetzt sichern | `POST admin_komplettsicherung.php action=jetzt_sichern` | 403 | 403 | 403 | durch | — |
| Komplett-Backup: fortsetzen | `POST admin_komplettsicherung.php action=fortsetzen` | 403 | 403 | 403 | durch | — |
| Komplett-Backup: abbrechen | `POST admin_komplettsicherung.php action=abbrechen` | 403 | 403 | 403 | durch | — |
| Komplett-Backup: Regeln | `POST admin_komplettsicherung.php action=regeln` | 403 | 403 | 403 | durch | — |
| Komplett-Backup: Stand löschen | `POST admin_komplettsicherung.php action=stand_loeschen` | 403 | 403 | 403 | durch | — |
| Backup-Ziele: die Seite (leitet seit Web 24.7.0 auf die Servereinstellungen um) | `GET admin_sicherungsziele.php` | 403 | 403 | 403 | 302 | — |
| Backup-Ziele: Ziel speichern | `POST admin_sicherungsziele.php action=ziel_speichern` | 403 | 403 | 403 | durch | — |
| Backup-Ziele: Ziel löschen | `POST admin_sicherungsziele.php action=ziel_loeschen` | 403 | 403 | 403 | durch | — |
| Backup-Ziele: Abdruck vergessen | `POST admin_sicherungsziele.php action=abdruck_vergessen` | 403 | 403 | 403 | durch | — |
| Backup-Ziele: Versand an oder aus | `POST admin_sicherungsziele.php action=versand_schalter` | 403 | 403 | 403 | durch | — |
| Backup-Ziele: jetzt versenden | `POST admin_sicherungsziele.php action=jetzt_versenden` | 403 | 403 | 403 | durch | — |
| Backup-Ziele: Ziel prüfen | `POST admin_sicherungsziele.php action=ziel_pruefen` | 403 | 403 | 403 | durch | — |
| Backup-Ziele: Bestand ansehen | `POST admin_sicherungsziele.php action=ziel_bestand` | 403 | 403 | 403 | durch | — |
| NutzerInnen: die Liste | `GET admin_users.php` | 403 | 200 | 200 | 200 | — |
| NutzerInnen: Konto anlegen | `POST admin_users.php action=user_add` | 403 | 403 | durch | durch | — |
| NutzerInnen: Konto mit Rechten anlegen | `POST admin_users.php action=user_add&role=admin` | 403 | 403 | durch | durch | ja |
| NutzerInnen: Auswahl sichern | `POST admin_users.php action=sichern_auswahl` | 403 | 403 | durch | durch | — |
| Kontoseite: Konto einer NutzerIn | `GET admin_user.php?id={ziel}` | 403 | 200 | 200 | 200 | — |
| Kontoseite: Konto eines Admins | `GET admin_user.php?id={admin}` | 403 | 403 | 200 | 200 | — |
| Kontoseite: Rolle, Name, Adresse | `POST admin_user.php?id={ziel} action=konto` | 403 | 403 | durch | durch | — |
| Kontoseite: Adresse ändern (R17-20) | `POST admin_user.php?id={ziel} action=konto&email=rollenprobe-anders@probe.invalid` | 403 | 403 | durch | durch | ja |
| Kontoseite: Rolle wechseln | `POST admin_user.php?id={ziel} action=konto&role=support` | 403 | 403 | durch | durch | ja |
| Kontoseite: Mengengrenzen | `POST admin_user.php?id={ziel} action=konto_grenzen` | 403 | 403 | durch | durch | — |
| Kontoseite: Status | `POST admin_user.php?id={ziel} action=konto_status` | 403 | 403 | durch | durch | — |
| Kontoseite: Setz-Link senden | `POST admin_user.php?id={ziel} action=pw_reset` | 403 | durch | durch | durch | ja |
| Kontoseite: Bestätigung erneut senden | `POST admin_user.php?id={ziel} action=verifikation` | 403 | durch | durch | durch | — |
| Kontoseite: Konto-Backup erzeugen | `POST admin_user.php?id={ziel} action=sichern` | 403 | 403 | durch | durch | — |
| Kontoseite: Konto-Backup einspielen | `POST admin_user.php?id={ziel} action=einspielen` | 403 | 403 | durch | durch | — |
| Kontoseite: Backup freigeben | `POST admin_user.php?id={ziel} action=freigeben` | 403 | 403 | durch | durch | ja |
| Kontoseite: Freigabe widerrufen | `POST admin_user.php?id={ziel} action=widerrufen` | 403 | 403 | durch | durch | — |
| Kontoseite: Backup löschen | `POST admin_user.php?id={ziel} action=paket_loeschen` | 403 | 403 | durch | durch | — |
| Kontoseite: Konto löschen | `POST admin_user.php?id={ziel} action=user_delete` | 403 | 403 | durch | durch | ja |
| Kontoseite: Gerät an oder aus | `POST admin_user.php?id={ziel} action=device_toggle` | 403 | 403 | durch | durch | — |
| Kontoseite: Gerät deaktivieren | `POST admin_user.php?id={ziel} action=device_aus` | 403 | durch | durch | durch | — |
| Kontoseite: Gerät entkoppeln | `POST admin_user.php?id={ziel} action=device_delete` | 403 | 403 | durch | durch | — |
| Kontoseite: Setz-Link an einen Admin | `POST admin_user.php?id={admin} action=pw_reset` | 403 | 403 | durch | durch | ja |
| Kontoseite: Zweitfaktor zurücksetzen | `POST admin_user.php?id={ziel} action=totp_zuruecksetzen` | 403 | 403 | durch | durch | ja |
| Kontoseite: Zweitfaktor eines Admins zurücksetzen | `POST admin_user.php?id={admin} action=totp_zuruecksetzen` | 403 | 403 | 403 | durch | ja |
| Kontoseite: Konto eines Supports | `GET admin_user.php?id={support}` | 403 | 403 | 200 | 200 | — |
| Kontoseite: Setz-Link an einen Support | `POST admin_user.php?id={support} action=pw_reset` | 403 | 403 | durch | durch | ja |
| Kontoseite: Bestätigung an einen Support | `POST admin_user.php?id={support} action=verifikation` | 403 | 403 | durch | durch | — |
| Kontoseite: Gerät eines Supports deaktivieren | `POST admin_user.php?id={support} action=device_aus` | 403 | 403 | durch | durch | — |
| Kontoseite: Zweitfaktor eines Supports zurücksetzen | `POST admin_user.php?id={support} action=totp_zuruecksetzen` | 403 | 403 | 403 | durch | ja |
| Kontoseite: Konto einer zweiten BetreiberIn (R17-20) | `GET admin_user.php?id={betreiberin}` | 403 | 403 | 200 | 200 | — |
| Kontoseite: BetreiberIn — Name, Adresse | `POST admin_user.php?id={betreiberin} action=konto` | 403 | 403 | 403 | durch | — |
| Kontoseite: BetreiberIn — Status | `POST admin_user.php?id={betreiberin} action=konto_status` | 403 | 403 | 403 | durch | — |
| Kontoseite: BetreiberIn — Mengengrenzen | `POST admin_user.php?id={betreiberin} action=konto_grenzen` | 403 | 403 | 403 | durch | — |
| Kontoseite: BetreiberIn — Setz-Link | `POST admin_user.php?id={betreiberin} action=pw_reset` | 403 | 403 | 403 | durch | ja |
| Kontoseite: BetreiberIn — Konto-Backup erzeugen | `POST admin_user.php?id={betreiberin} action=sichern` | 403 | 403 | 403 | durch | — |
| Kontoseite: BetreiberIn — Gerät an oder aus | `POST admin_user.php?id={betreiberin} action=device_toggle` | 403 | 403 | 403 | durch | — |
| Kontoseite: BetreiberIn — Konto löschen | `POST admin_user.php?id={betreiberin} action=user_delete` | 403 | 403 | 403 | durch | ja |
| Konto-Backups: die Seite | `GET admin_sicherungen.php` | 403 | 403 | 200 | 200 | — |
| Konto-Backups: Regeln | `POST admin_sicherungen.php action=regeln` | 403 | 403 | durch | durch | — |
| Konto-Backups: alle sichern | `POST admin_sicherungen.php action=sichern_alle` | 403 | 403 | durch | durch | — |
| Konto-Backups: einspielen | `POST admin_sicherungen.php action=einspielen` | 403 | 403 | durch | durch | — |
| Konto-Backups: freigeben | `POST admin_sicherungen.php action=freigeben` | 403 | 403 | durch | durch | ja |
| Konto-Backups: Freigabe widerrufen | `POST admin_sicherungen.php action=widerrufen` | 403 | 403 | durch | durch | — |
| Konto-Backups: Paket löschen | `POST admin_sicherungen.php action=paket_loeschen` | 403 | 403 | durch | durch | — |
| Konto-Backups: Ordner löschen | `POST admin_sicherungen.php action=ordner_loeschen` | 403 | 403 | durch | durch | — |
| Installation: die Seite | `GET admin_installation.php` | 403 | 403 | 200 | 200 | — |
| Installation: Name | `POST admin_installation.php action=instanz_name` | 403 | 403 | durch | durch | — |
| Installation: Adressen | `POST admin_installation.php action=instanz_adressen` | 403 | 403 | 403 | durch | — |
| Installation: Logo | `POST admin_installation.php action=logo_standard` | 403 | 403 | durch | durch | — |
| Rechtstexte: die Seite | `GET admin_rechtstexte.php` | 403 | 403 | 200 | 200 | — |
| Rechtstexte: speichern | `POST admin_rechtstexte.php` | 403 | 403 | durch | durch | — |
| Rechtstexte: Vorschau beim Tippen | `POST api/rechtstext_vorschau.php` | 403 | 403 | durch | durch | — |
| Demo-Konto: die alte Seite (leitet seit Web 24.9.1 um — Administration auf Installation, BetreiberIn auf die Statusseite) | `GET admin_demo.php` | 403 | 403 | 302 | 302 | — |
| Demo-Konto: anlegen | `POST admin_installation.php action=demo_anlegen` | 403 | 403 | durch | durch | — |
| Demo-Konto: zurücksetzen | `POST admin_installation.php action=demo_reset` | 403 | 403 | durch | durch | — |
| Demo-Konto: entfernen | `POST admin_installation.php action=demo_entfernen` | 403 | 403 | durch | durch | — |
| Demo-Konto: Anmeldung zulassen | `POST admin_installation.php action=demo_anmeldung` | 403 | 403 | durch | durch | — |
| Rückweg: Paar ablegen (Konzept RW) | `POST api/rueckweg_anlegen.php` | durch | durch | durch | durch | — |
| Notzugang (SR-04): die Seite | `GET zweitfaktor_notweg.php` | 200 | 200 | 200 | 200 | — |
| Betrieb · Server: die Seite | `GET betrieb_server.php` | 403 | 403 | 403 | 200 | — |
| Betrieb · Server: Ankündigung setzen | `POST betrieb_server.php action=ankuendigung` | 403 | 403 | 403 | durch | — |
| Betrieb · Server: Ankündigung als Rundmail | `POST betrieb_server.php action=rundmail` | 403 | 403 | 403 | durch | — |
| Betrieb · Server: Ankündigung entfernen | `POST betrieb_server.php action=ankuendigung_weg` | 403 | 403 | 403 | durch | — |
| Betrieb · Server: Serverschlüssel anlegen | `POST betrieb_server.php action=schluessel_sk_anlegen` | 403 | 403 | 403 | durch | ja |
| Betrieb · Server: Server-Anteil anlegen | `POST betrieb_server.php action=schluessel_anteil_anlegen` | 403 | 403 | 403 | durch | ja |
| Betrieb · Server: Serverschlüssel nachtragen | `POST betrieb_server.php action=schluessel_sk_nachtragen` | 403 | 403 | 403 | durch | ja |
| Betrieb · Server: Server-Anteil nachtragen | `POST betrieb_server.php action=schluessel_anteil_nachtragen` | 403 | 403 | 403 | durch | ja |
| Betrieb · Server: Server-Anteil wechseln | `POST betrieb_server.php action=schluessel_anteil_wechseln` | 403 | 403 | 403 | durch | ja |
| Betrieb · Server: alten Anteil entfernen | `POST betrieb_server.php action=schluessel_anteil_alt_entfernen` | 403 | 403 | 403 | durch | ja |
| Betrieb · Server: Anteil neu anfangen | `POST betrieb_server.php action=schluessel_anteil_neuanfang` | 403 | 403 | 403 | durch | ja |
| Betrieb · Server: Speicher | `POST betrieb_server.php action=speicher` | 403 | 403 | 403 | durch | — |
| Betrieb · Server: Sicherheitskopfzeilen | `POST betrieb_server.php action=kopfzeilen` | 403 | 403 | 403 | durch | — |
| Betrieb · Server: Konten | `POST betrieb_server.php action=konten` | 403 | 403 | 403 | durch | — |
| Betrieb · Server: Demo-Anmeldung abschalten | `POST betrieb_server.php action=demo_aus` | 403 | 403 | 403 | durch | — |
| Betrieb · Server: Ratenschutz | `POST betrieb_server.php action=ratenschutz` | 403 | 403 | 403 | durch | — |
| Betrieb · Server: Adresssuche | `POST betrieb_server.php action=geocoder` | 403 | 403 | 403 | durch | — |
| Betrieb · Server: Anmeldung (Gerät merken) | `POST betrieb_server.php action=anmeldung` | 403 | 403 | 403 | durch | — |
| Profil: gemerkte Geräte vergessen (nur das eigene Konto) | `POST einstellungen.php?t=profil action=zf_geraete_vergessen` | durch | durch | durch | durch | — |
| Profil: Zweitfaktor ausschalten (nur ohne Pflicht) | `POST einstellungen.php?t=profil action=zf_ausschalten` | durch | durch | durch | durch | ja |
| Profil: Passkey hinzufügen (SR-09) | `POST api/passkey_anlegen.php` | durch | durch | durch | durch | ja |
| Profil: Passkey entfernen (SR-09) | `POST einstellungen.php?t=profil action=passkey_entfernen` | durch | durch | durch | durch | ja |
| Profil: Passkey umbenennen (seit Web 24.10.0) | `POST einstellungen.php?t=profil action=passkey_umbenennen` | durch | durch | durch | durch | — |
| Profil: neue Wiederherstellungscodes (R17-20) | `POST einstellungen.php?t=profil action=zf_codes_neu` | durch | durch | durch | durch | ja |
| Betrieb · Jobs: die Seite | `GET betrieb_jobs.php` | 403 | 403 | 403 | 200 | — |
| Betrieb · Jobs: Auslöser-Token neu | `POST betrieb_jobs.php action=jobs_token_neu` | 403 | 403 | 403 | durch | ja |
| Betrieb · Jobs: Kettentoken neu (Web 23.1.0) | `POST betrieb_jobs.php action=kette_token_neu` | 403 | 403 | 403 | durch | ja |
| Betrieb · Jobs: Health-Token neu (Web 23.5.0) | `POST betrieb_jobs.php action=health_token_neu` | 403 | 403 | 403 | durch | ja |
| Betrieb · Jobs: Health-Abfrage abschalten (Web 23.5.0) | `POST betrieb_jobs.php action=health_token_aus` | 403 | 403 | 403 | durch | ja |
| Betrieb · Jobs: pausieren | `POST betrieb_jobs.php action=jobs_pause_an` | 403 | 403 | 403 | durch | — |
| Betrieb · Jobs: Pause aufheben | `POST betrieb_jobs.php action=jobs_pause_aus` | 403 | 403 | 403 | durch | — |
| Betrieb · Updates: die Seite | `GET betrieb_updates.php` | 403 | 403 | 403 | 200 | — |
| Betrieb · Updates: Wartung an | `POST betrieb_updates.php action=wartung_an` | 403 | 403 | 403 | durch | — |
| Betrieb · Updates: Wartung aus | `POST betrieb_updates.php action=wartung_aus` | 403 | 403 | 403 | durch | — |
| Betrieb · Updates: Migrationen anwenden | `POST betrieb_updates.php action=migrate` | 403 | 403 | 403 | durch | — |
| Betrieb · Status: die Seite | `GET betrieb_status.php` | 403 | 403 | 403 | 200 | — |
| Betrieb · Status: Testmail | `POST betrieb_status.php action=testmail` | 403 | 403 | 403 | durch | — |
| Betrieb · Sicherheit: die Seite | `GET betrieb_sicherheit.php` | 403 | 403 | 403 | 200 | — |
| Betrieb · Sicherheit: Sperre aufheben | `POST betrieb_sicherheit.php action=aufheben` | 403 | 403 | 403 | durch | — |
| Betrieb · Statistik: die Seite | `GET betrieb_statistik.php` | 403 | 403 | 403 | 200 | — |
| Betrieb · Statistik: Gerätemodelle als CSV | `GET betrieb_statistik.php?r=geraete&export=csv` | 403 | 403 | 403 | 200 | — |
| Betrieb · Statistik: eigener Zeitraum | `GET betrieb_statistik.php?r=einsaetze&von=2026-03-01&bis=2026-05-31` | 403 | 403 | 403 | 200 | — |
| Betrieb · Schlüsselblatt: Positionen stellen | `POST api/schluesselblatt_pruefen.php aktion=stellen` | 403 | 403 | 403 | durch | — |
| Betrieb · Schlüsselblatt: prüfen | `POST api/schluesselblatt_pruefen.php aktion=pruefen` | 403 | 403 | 403 | durch | — |
| Betrieb · Schlüsselblatt: die Seite | `GET betrieb_schluesselblatt.php` | 403 | 403 | 403 | 200 | ja |
<!-- rollenprobe:ende -->

Daneben misst die Probe **Wirkungen** mit gültigem Token: genau ein Protokolleintrag je Rollenwechsel, und die Grenzen des
Supports.

### 4.12 Zweitfaktor

Code aus einer App (TOTP, sechs Ziffern, 30 Sekunden, ein Schritt Toleranz) oder Passkey. **Pflicht** für Support, Admin und
BetreiberIn, **Angebot** für alle anderen, gesperrt im Demo-Konto.

**Die Abfrage steht vor der Sitzung.** Nach dem Passwort gibt es nur einen halben Stand (`totp_halb`, fünf Minuten);
`user_id` entsteht erst mit dem Code. Für jede andere Seite ist die halbe Anmeldung deshalb „nicht angemeldet". Danach wird
das Konto noch einmal gelesen, es kann inzwischen gesperrt sein.

- **Kein Code gilt zweimal:** Angenommen wird nur ein späterer Zeitschritt als `totp_schritt`, in der Bedingung des `UPDATE`.
- Zehn Wiederherstellungscodes, gehasht, je einmal gültig.
- Der Topf `totp` zählt je Konto: fünf Versuche in 15 Minuten.
- **`totp_abschalten()` nimmt Passkeys und gemerkte Geräte in derselben Transaktion mit.**

**Das Einrichtungstor** schickt eine Pflichtrolle ohne Zweitfaktor auf `zweitfaktor.php`. Es schweigt, solange die Spalten
fehlen, die Wartung an ist oder kein Serverschlüssel da ist; sonst sperrte es die BetreiberIn vor der Tür aus, durch die sie
den Fehler behebt.

**Sitzungsbindung.** Der Dateiname allein ist keine Sitzung: Das Cookie `EDBIND` trägt 32 Zufallsbyte, in der Sitzungsdatei
steht nur ihr Hash. Wer Dateien oder ein Backup des Webspace liest, kommt damit nicht hinein. Wer das Cookie selbst
abgreift, schon.

**Gerät merken.** Nach App-Code oder Passkey, nicht nach einem Wiederherstellungscode. Das Cookie `EDGERAET` verweist über
seinen Hash auf `vertraute_geraete`. Die Dauer je Rollengruppe wird **beim Prüfen** gerechnet; wer sie verkürzt, meldet ältere
Geräte sofort ab. Passwortwechsel und Zurücksetzen vergessen alle. Auf einem gemerkten Gerät gilt die Kontosperre nach
Fehlversuchen nicht, sonst könnte jeder ein Konto aussperren.

**Frischer Code.** Vor den Handlungen in `ZF_FRISCH_HANDLUNGEN` muss der letzte Code jünger als 15 Minuten sein, sonst führt
der Weg über `zweitfaktor.php?bestaetigen=1`. Die Handlung wird danach nicht nachgespielt. Der Rücksprung geht nur auf
Seiten der Liste, sonst wäre die Seite ein offener Umleiter.

**Passkeys** (`passkey_lib.php`) sind ein weiteres Verfahren desselben Faktors und setzen ihn voraus; Codes bleiben der
Notweg. Was die Prüfung verlangt:

- Herausforderung einmal gültig und an das Konto gebunden; Ursprung und `rp.id` kommen aus `app.base_url`. Ein Passkey gilt
  deshalb nur für **eine** Adresse; Staging und Produktiv sind zwei. Auf einer IP-Adresse oder ohne HTTPS gibt es keine.
- Nur P-256 oder RSA von 2 048 bis 4 096 Bit mit begrenztem Exponenten. Die Form von Schlüssel und Signatur wird vor der
  Bibliothek geprüft: Ohne Obergrenze kostete eine Prüfung Minuten oder Hunderte Megabyte.
- Ein Zähler, der zurückläuft, wird abgelehnt und gemeldet; der Passkey bleibt, sonst sperrte ein Verdacht die Betroffene
  aus. Zweimal null ist gültig, synchronisierte Passkeys melden nichts anderes.
- Eine Ablehnung nennt nach außen keinen Grund; er steht im Protokoll.
- Kein Passkey leitet einen Schlüssel ab: Das Geheimnis läge sonst bei einem Plattformanbieter.

### 4.13 Rückwege ohne Zweitfaktor

1. **Wiederherstellungscode.**
2. **Wiederherstellungsschlüssel.** Der Browser signiert eine Herausforderung des Servers mit dem privaten Teil eines eigenen
   Paars (`users.rw_*`, P-256). Der liegt unter dem Inhaltsschlüssel, geöffnet wird er mit dem Notfallblatt. **Wer nur die
   Datenbank hat, kann prüfen und nicht signieren.** Gegen `pat_key_check` zu vergleichen genügte nicht, denn den enthält
   jeder Abzug. Das Paar entsteht still nach der Anmeldung, nie beim Einschalten des Zweitfaktors, weil dort kein Passwort
   nachgewiesen wird. Abgeschaltet wird der Zweitfaktor erst, wenn die Anmeldung wirklich gelungen ist.
3. **Verwaltung:** BetreiberIn für alle, Admin nur für Konten ohne Rolle.
4. **Notzugang** (`zweitfaktor_notweg.php`), nur für die **einzige** BetreiberIn. Er verlangt eine Datei, deren Namen die Seite
   nennt, den Wert `app_state.notzugang_geheim` aus der Datenbank und das Passwort. Jede andere Lage bekommt dieselbe
   Antwort in derselben Zeit. Er meldet niemanden an; danach wartet das Einrichtungstor. Wer auf dem Webspace schreiben
   kann, den hält er nicht auf, und das gilt für jeden solchen Weg.

`rw_verfuegbar()` prüft die Signaturrechnung einmal je Fassung gegen einen festen Vektor; die Statusseite zeigt das
Ergebnis. Wer je einen Weg baut, den Inhaltsschlüssel zu wechseln, verpackt `rw_privat` und `kp_privat` mit.

**Ein Datenbankfehler ist kein Nein.** Nur eine fehlende Spalte heißt „noch kein Zweitfaktor"; jeder andere Fehler bricht ab,
sonst meldete `login.php` ohne Code an.

## 5. Verschlüsselung

Gegen wen das hält und gegen wen nicht, steht in `Bedrohungsmodell.md`. Hier steht, wie es gebaut ist.

### 5.1 Schlüssel und Hüllen

Der Browser leitet beim Anmelden per PBKDF2-SHA256 aus Passwort und `kdf_salt` 64 Byte ab: eine **Hälfte** für den
Datenschlüssel und ein **Anmelde-Token**, das den Server statt des Passworts erreicht. Weniger als 310 000 Runden oder
ein Salz, das nicht aus 32 Hexzeichen besteht, nimmt er nicht an.

```
kontoAnteil    = HMAC-SHA256( kdf_anteil, "konto:"   + users.id )
Datenschlüssel = HKDF-SHA256( ikm = Hälfte, salt = kontoAnteil, info = "edka1|dk" )
pfeffer        = HMAC-SHA256( kdf_anteil, "pfeffer:" + users.id )
password_hash  = "pf1:" + Kennung des Anteils + ":" + bcrypt( HMAC-SHA256( pfeffer, Token ) als Hex )
```

- **Inhaltsschlüssel:** 256 Bit Zufall je Konto, nicht vom Passwort abgeleitet. Ein Passwortwechsel erneuert nur die
  Hülle, kein Datensatz wird neu verschlossen.
- **Zwei Hüllen in `users`:** `pat_wrap_pw` unter dem Datenschlüssel (`edka2:<Kennung des Anteils>:…`), `pat_wrap_rc`
  unter dem Wiederherstellungsschlüssel (`edk2:…`, **ohne** Anteil).
- **Server-Anteil** `kdf_anteil` steht in `config.php`, nie in der Datenbank. Ein Abzug allein reicht damit weder zum
  Öffnen der Hülle noch zum Raten am Anmelde-Hash. Der Server kann mit dem Anteil nichts öffnen.
- **Der Pfeffer ist nicht der Konto-Anteil:** Den bekommt jede angemeldete Sitzung, und mit ihm ließe sich am Hash
  weiterraten.
- **Warum aus der Kontonummer:** Beim Passwortwechsel entsteht das neue Salz im Browser; ein davon abgeleiteter Anteil
  wäre genau dann unbekannt.
- **`pat_wrap_rc`, `kp_privat` und `rw_privat` hängen nie am Anteil** (`WRAP_RC_RE`, `KP_PRIVAT_RE`, `RW_PRIVAT_RE`).
  Geht er verloren, ist das ein Passwort-Reset für alle, kein Datenverlust.
- **Das Demo-Konto bekommt keinen Anteil;** seine Hülle stammt aus der Fixture und muss überall aufgehen.

Jeder Schreib- und Prüfweg des Hashes geht über `anmeldehash_bilden()`, `anmeldehash_pruefen()` (`ok`, `falsch`,
`anteil_fehlt`) und `anmeldehash_veraltet()`. Fehlt der Anteil zu einem Hash, kommt niemand hinein, auch die BetreiberIn
nicht; die Anmeldung sagt „Server-Anteil fehlt". Der Weg zurück steht im Betreiberhandbuch.

**Hüllen gehen nur über `datenschluessel()`, `huelleOeffnen()` und `huelleBauen()`** in `crypto.js`. Geöffnet wird nach
dem Präfix der Hülle, nicht nach dem Zustand der Installation: Während eines Wechsels gilt beides, je für einen Teil der
Konten. Gebaut wird immer mit dem aktuellen Anteil; so stellt jeder Schreibweg nebenbei um. Ausgeliefert wird nur der
eigene Anteil an die angemeldete Sitzung (`ui_krypto_bootstrap()`) und an das Konto eines eingelösten Setz-Links.

Jeder Chiffretext beginnt mit einer lesbaren Kennung (`edk2:`, `edka2:`, `edsk1:`, Gerätehülle Abschnitt 5.8). Ein
Doppelpunkt kommt in base64 nicht vor, deshalb ist das Format in der Datenbank ohne Öffnen erkennbar. Eine unbekannte
Kennung meldet der Browser mit Grund, nicht als „Schlüssel passt nicht".

### 5.2 Zustand und Wechsel des Server-Anteils

`anteil_zustand()` vergleicht `config.php` mit der Marke `app_state.kdf_anteil_kennung` (acht Hexzeichen aus SHA-256,
ein Vergleichsmerkmal):

| Lage | Bedingung | Verhalten |
|---|---|---|
| `fehlt` | kein Wert, keine Marke | keine Auslieferung, Hüllen ohne Anteil |
| `bereit` | Wert gleich Marke | Auslieferung, stille Umstellung |
| `rotation` | dazu `kdf_anteil_alt` | beide werden ausgeliefert; Umstellung je Konto beim Anmelden |
| `abweichend` | Wert ungleich Marke oder Wert fehlt | **keine Auslieferung**, die Seite nennt die erwartete Kennung |

Dass im Zweifel nichts ausgeliefert wird, ist Absicht: Ein falscher Anteil sähe für alle gleichzeitig wie ein falsches
Passwort aus. Bedient wird das unter Betrieb → Servereinstellungen → „Schlüssel des Servers" (`serverkrypto_lib.php`):

| Handlung | Funktion | Bedingung |
|---|---|---|
| anlegen | `anteil_anlegen()`, `serverschluessel_eintragen()` | fehlt |
| wechseln | `anteil_wechseln()` | kein alter Anteil mehr da |
| alten entfernen | `anteil_alt_entfernen()` | `anteil_zaehlung()['alt'] === 0` |
| nachtragen | `anteil_nachtragen()`, `serverschluessel_nachtragen()` | abweichend, und die Kennung der Eingabe passt |
| neu erzeugen | `anteil_neuanfang()` | nur abweichend; alle setzen ihr Passwort über den Wiederherstellungsschlüssel neu |

Die Karte zeigt nur Kennungen; der Wert steht allein auf dem **Schlüsselblatt** (`betrieb_schluesselblatt.php`, `no-store`,
auch im Wartungsmodus erreichbar). `anteil_wechseln()` sichert zuerst den alten Wert und nimmt ihn bei einem Fehlschlag
zurück.

### 5.3 Der Schlüssel im Browser

| Was | Wo | Wie lange |
|---|---|---|
| Inhaltsschlüssel | IndexedDB `nadoku-schluessel`, `CryptoKey` mit `extractable: false`, für alle Tabs | bis Abmelden, Anmelden oder 30 Minuten ohne Gebrauch |
| Datenschlüssel | nur in der Funktion, die die Hülle öffnet | bis zu deren Ende |
| Standbuch | IndexedDB `nadoku-stand`, je Konto verschlossen | übersteht das Abmelden (Abschnitt 5.9) |
| Vormerkfach `edkvor` | `sessionStorage` | bis zur ersten angemeldeten Seite, höchstens sechs Minuten |

Das **Vormerkfach** gibt es, weil beim Anmelden das Passwort da ist, aber die Hülle fehlt, und danach umgekehrt.
`login.php` legt dort die Hälften ab, die erste Seite mit `unlock.js` löst sie auf.

- **Bindung:** `EdKeyGuard.contentKey(wrap)` gibt den Schlüssel nur heraus, wenn die Kennung der Hülle dazu passt. Ist
  die Hülle fremd, bleibt der Eintrag stehen, sonst sperrte ein Tab von vor dem Passwortwechsel alle anderen mit.
- **Frist:** Sitzung und Schlüssel messen beide die Inaktivität. Liefen sie verschieden, entstünde mitten in der Arbeit
  „angemeldet, aber gesperrt".
- **Räumen ist asynchron.** Ein Seitenwechsel kann es abbrechen; deshalb löscht `login.php` die Ablage beim Laden noch
  einmal, auf einer Seite, die stehen bleibt.
- **Grenze:** Nicht extrahierbar ist der Inhaltsschlüssel, nicht alles, was er öffnet. Den privaten Teil des Kontopaars
  und `rw_privat` kann ein Skript in der Seite auspacken. Erste Linie dagegen ist die Richtlinie der Seite (Abschnitt 12.5).

`EdUnlock.ensureContentKey(wrap, salt, iter)` liefert den Schlüssel oder fragt in einem Dialog nach dem Passwort; bei
Abbruch `null`. Beim Ändern beachten:

- Nur ein Dialog gleichzeitig; weitere Aufrufe hängen sich an dasselbe Versprechen.
- Escape ist während der Ableitung gesperrt, sonst hielte die Seite sie für abgebrochen.
- Kein `window.prompt` als Rückfall, es zeigte das Passwort im Klartext.
- Was hinter dem Entsperr-Knopf läuft, muss ein zweites Mal aufrufbar sein, ohne doppelt zu zeichnen.
- **Gesperrt speichern lässt den Block unangetastet:** Ohne Schlüssel baut `einsatz_form.php` keinen `pat_blob`. Fiele das
  weg, löschte ein Speichern die Patientendaten. `#missionform` trägt `data-pat-geladen` (`offen`, `gesperrt`), sobald das
  Entschlüsseln fertig ist.

### 5.4 Rundenzahl anheben

`KDF_ITER_ZIEL` ist der Zielwert, `KDF_ITER_LISTE` nennt alle, die vorkommen dürfen. `auth_salt.php` verrät nicht, welche
für ein Konto gilt; der Browser leitet für jede ab, der Server wählt das passende Token. Steht ein Konto darunter, packt
die erste angemeldete Seite die Hülle um und schickt sie mit altem und neuem Token an `api/kdf_upgrade.php`. Der Endpunkt
verlangt das alte Token, sonst wäre er ein Weg, aus einer übernommenen Sitzung ein Passwort zu setzen; er lehnt Senkungen
ab und lässt `session_epoch` stehen. Ein Fehlschlag bleibt still und wird beim nächsten Anmelden wiederholt. Derselbe Weg
stellt auf einen neuen Server-Anteil um.

Ein Altwert darf erst aus der Liste, wenn Betrieb → Status, Zeile „Schlüsselableitung" kein Konto mehr darunter nennt.
Das Demo-Konto zählt dort nicht mit; es folgt seiner Fixture.

### 5.5 Was verschlossen ist und was nicht

Diese Liste ist die vollständige Auskunft darüber, was ein Datenbankabzug zeigt. Wer ein Feld verschließt, ergänzt sie,
`CLAUDE.md` Abschnitt 4 und `tools/quelltext/kennzeichnung-soll.md`; der Riegel `kennzeichnung` prüft das Schloss an jeder
Stelle.

**Im `pat_blob`** (Inhaltsschlüssel, nur im Browser):

| Schlüssel | Inhalt |
|---|---|
| `last`, `first`, `dob` | Name, Geburtsdatum |
| `age` | Alter, nur wenn es nicht aus `dob` folgt |
| `dx`, `mission_no` | Diagnose, Einsatznummer |
| `loc.addr`, `.lat`, `.lon` | Einsatzort |
| `site_desc` | Beschreibung des Einsatzorts |
| `start.addr`, `.lat`, `.lon` | manueller Abfahrtort |
| `transport_dest.addr`, `.lat`, `.lon` | Transportziel |
| `ortshoehe` | Höhe des Einsatzorts, im Browser gerechnet |
| `notes` | Notizen des Einsatzes |

Ein fehlender Schlüssel heißt „keine Angabe"; `__CLEAR__` löscht den Block. Über den Feldkatalog (`'store' => 'pat'`)
kommen `notes` und `transport_dest`, die übrigen stehen fest in `einsatz_form.php`.

**In der Gerätehülle** (öffentlicher Kontoschlüssel, Abschnitt 5.8): GPS-Punkte (`track_stuecke.huelle`), dazu in
`missions.ort_huelle` die Koordinate jeder Phase und der Reanimationsverlauf.

**Im Klartext,** weil der Server damit filtert, sortiert und zählt:

- Zeiten und Nummern der Phasen; von den GPS-Stücken Nummern, Punktzahl, Zeitraum und Stufe; Strecke und Anstieg,
- Notizen des Diensttags (`days.notes`), Besatzungsnamen, Rettungsmittel, Standort,
- Schockraum, Transportart, Winde und die übrigen Merkmale,
- die Freitexte „Namen / Infos" der Bergwacht (`bw_info`), „Weitere NotärztIn" (`other_ema`), „Weitere Rettungsmittel",
- Koordinaten der Stammdaten (Standorte, Transportziele) und ihre Kopie am Diensttag.

Jedes Freitextfeld davon trägt „Klartext — keine Patientendaten". Über die Zeiten findet einen Einsatz, wer weiß, wann er
war; Ort, Aufzeichnung, Klinik und Reanimation findet er nicht.

**An Dritte** geht beim Tippen die Adresse und beim Wählen auf der Karte die Koordinate (Adresssuche, Abschnitt 11.4), außerdem
der Kartenausschnitt an die Kartendienste. Der Dienst sieht Ort, Zeit und IP-Adresse, aber keine Person.

**Klartext außerhalb der Datenbank** gibt es an drei Stellen: der Dump, während ein Komplett-Backup entsteht
(`sicherungen/komplett/.bau-…`; ein Abbruch räumt ihn, spätestens der nächste Aufräumlauf), der Setz-Link im Zugriffslog
und in der Sitzungsdatei bis zur Einlösung, und derselbe Link auf der Kontoseite, wenn die Mail nicht hinausging.

### 5.6 Altbestand verschließen

Wandert ein Feld aus einer Klartextspalte in den Block, kann nur der Browser es umziehen. `api/pat_anheben.php` ist das
Muster: GET liefert bis zu 200 Einsätze mit Klartext, POST nimmt die neuen Blöcke und leert die Spalte; `unlock.js` stößt
es nach jedem Entsperren im Hintergrund an. Dabei gilt:

- Das `UPDATE` verlangt, dass der Block noch der gelesene ist (`pat_blob <=> ?`), sonst überschriebe ein zweites Fenster
  eine frische Änderung.
- `uhr_gesperrt` und `edited` bleiben unberührt, sonst nähme der Lauf keinem Gerät mehr Daten ab.
- Steht im Block schon ein Wert, gewinnt er. Ein Block, der nicht aufgeht, bleibt samt Klartext, wie er ist.
- Ein Merker „erledigt" wird nicht gespeichert; er wäre falsch, sobald wieder Klartext hereinkommt.

**Größe des Blocks** (`pruef_pat_blob()`): nur `edk2:`, mindestens Größenklasse 512, höchstens 60 000 Zeichen. Eine
kleinere Klasse verriete, wie viel darin steht; ohne Obergrenze schnitte die Spalte den Block ab, und er wäre für immer
unlesbar.

### 5.7 Schlüsselpaar des Kontos

Uhr und Handy müssen verschließen können, ohne lesen zu können. Dafür hat jedes Konto ein Paar auf P-256.

| Teil | Ablage |
|---|---|
| öffentlich | `users.kp_oeffentlich`, **versiegelt** mit dem Serverschlüssel, damit ihn niemand in der Datenbank austauscht |
| privat | `users.kp_privat`, unter dem Inhaltsschlüssel |

Es entsteht still nach der Anmeldung (`kontopaar.js`, `api/kontopaar.php`) und verlangt den Nachweis des Passworts, denn wer es
ablegt, bestimmt, für wen die Geräte verschließen. Auf späteren Seiten gilt zehn Minuten lang eine Marke der Sitzung. Ersetzt
wird es nie, sonst wäre alles darunter verloren. Geht das Siegel nicht auf, bekommt kein Gerät den Schlüssel. Der Browser
vergleicht beim Entsperren beide Teile und meldet eine Abweichung im Protokoll, ebenso eine Hülle, die nicht aufgeht, mit
Art und Grund, nie mit Inhalt.

### 5.8 Gerätehülle

GPS-Daten, Orte der Phasen und Reanimation verschließt das Gerät vor dem Senden. Format, Prüfvektoren und Begründung stehen
im Kopf von `tools/proben/huelle/referenz.py` **und nur dort**, der Transport in `JSON-Vertrag.md` 3.4.

| Was | Spalte | Klartext daneben |
|---|---|---|
| Stück der GPS-Daten | `track_stuecke.huelle` | Nummern, Punktzahl, Zeitraum, Stufe |
| Einsatzhülle (Orte, Reanimation) | `missions.ort_huelle` | Nummer und Zeit der Phasen |

- `ingest.php` weist Ortsdaten im Klartext ganz ab (`400 klartext`). Was er quittiert, löscht das Gerät.
- **Der Server kann weder öffnen noch verschließen**; die Bibliothek dafür liegt nur bei den Proben.
- Die Einsatzhülle geht mit der Phasenliste und wird mit ihr ersetzt.
- Geöffnet wird nur über `EdOrtsdaten` (`ortsdaten.js`). Das Einsatzformular verschließt die Hülle bei jedem Speichern neu und
  verweigert, wenn es die alte nicht öffnen kann, sonst gingen Orte und Reanimation verloren. Weichen die Phasenzeiten des
  Browsers von denen des Servers ab, wird nichts gespeichert.
- Zielklinik und Ortshöhe liegen im `pat_blob`; die Ortshöhe rechnet der Browser aus der Spur.

### 5.9 Bindung und Herkunft

Verschlüsselt allein reicht nicht: Wer die Datenbank beschreibt, könnte Blöcke zwischen Einsätzen tauschen, alte Stände
zurücklegen oder Gerätedaten erfinden. Dagegen stehen drei Dinge (Format: `referenz_inhalt.py`, `referenz.py`):

- **Bindung.** `edk2:` trägt Konto, Datensatz und Zweck als Zusatzdaten (`inhalt2.js`).
- **Standbuch.** `standbuch.js` führt je Datensatz den Zähler, verschlüsselt in 16 Blättern (`stand_blaetter`, dazu
  IndexedDB). Ein Block mit kleinerem Zähler ist zurückgelegt. Datensatz und Blatt gehen in **einer** Anfrage und
  Transaktion, sonst `409 blatt`. Eine Wiederherstellung liest ohne Standbuch und schreibt mit neuem Zähler.
- **Herkunft.** Eine Hülle weist nach, welches Gerät sie schrieb (`huelle2.js`). Beim Umdatieren eines Tags rechnet der Browser
  den Versatz selbst und trägt ihn ein, sonst passten die gebundenen Zeiten nicht mehr.

Befunde zeigt die Einsatzansicht: `zurueckgelegt` und `ohne-herkunft` rot, `offen-nach-schluss` und `uhrzeit-pruefen` gelb. Ob
eine Fassung verlangt wird, steht im Skript und kommt nicht vom Server.

**Der Vergleichswert der Kopplung** schließt die Lücke, dass der öffentliche Schlüssel vom Server kommt. Das Gerät schickt beim
`start` seinen Schlüssel und eine Zusage; erst danach zieht der Browser seine Zufallszahl. Beide rechnen sechs Ziffern, und
ein Mensch vergleicht sie. Abgeschlossen wird, wenn beide Seiten zugestimmt haben; „Wert ist anders" bricht ab.

- **Das Gerätebuch** führt der Browser. Er trägt ein Gerät ein, **bevor** er „Wert stimmt" an den Server meldet; erst dann
  nimmt der Eingang dessen Hüllen an. Geht das Buch nicht auf, holt er nichts vom Server, sondern legt die eigene Fassung
  zurück oder beginnt ein leeres und bittet, die Geräte neu zu verbinden.
- **Eine Lücke in der Spur braucht einen Vermerk im Standbuch.** Schneiden, Löschen und Einspielen tragen ihn ein, sonst gilt die
  Spur als beschädigt. Ein Vermerk erklärt eine Lücke, er blendet nichts aus.
- Viele Hüllen auf einmal (Export, Backup) öffnet `EdOrtsdaten.fuerViele()`; das Standbuch schreibt dabei gesammelt.

### 5.10 Serverschlüssel

`server_key` in `config.php` (32 Byte) verschließt, was der **Server** selbst wieder lesen muss:
`edsk1:base64(nonce ‖ Prüfsumme ‖ Chiffre)`, AES-256-GCM, Zusatzdaten `edsk1|<Zweck>`. Der Zweck bindet jedes Stück an
seine Stelle; wer ein Paket umbenennt, macht es unlesbar.

| Zweck | Wofür | Beim Wechsel |
|---|---|---|
| `sicherungsziel:<id>:<feld>` | Zugangsdaten eines Backup-Ziels | umgehüllt |
| `totp\|<konto>` | Geheimnis des Zweitfaktors | umgehüllt |
| `adminkonto\|<kennung>` | Begleitdatei `konto.json` | umgehüllt |
| `adminpaket\|<kennung>\|<paket>\|<teil>` | jeder Eintrag eines Konto-Backups | umgehüllt |
| `protokollarchiv\|<name>\|<teil>` | Archive des Protokolls | umgehüllt, unter neuem Namen |
| Komplett-Backup `EDKOMP1` | je Block zu 256 KiB, kein `edsk1:` | bleibt unter dem bisherigen |

`sk_oeffnen()` gibt bei Misserfolg `null` zurück, und jeder Aufrufer muss das sagen; ein still leeres Passwort endete als
„Zugang verweigert". Geschrieben wird `config.php` in eine Nebendatei mit Endung `.php` (eine `.tmp` wäre als Text
abrufbar), zur Probe ausgeführt, umbenannt, und der OPcache-Eintrag wird verworfen.

#### Wechsel

Solange `server_key_alt` daneben steht, ist die Lage `rotation`: Versiegelt wird mit dem neuen, geöffnet mit beiden. Sind
beide Werte gleich, ist es ein abgebrochener Anfang und gilt als `bereit`.

1. **Beginn** (`serverschluessel_wechseln()`): schreibt erst den bisherigen nach `server_key_alt`, dann den neuen. Nicht
   neben einem Wechsel des Anteils. Protokoll, Mail an jede BetreiberIn.
2. **Umhüllen** (Job `schluesselwechsel`, `schluesselwechsel_lib.php`): Ziele, Zweitfaktor, Konto-Backups, Archive. Je
   Stück: mit dem bisherigen öffnen, neu versiegeln, neu öffnen und vergleichen, erst dann ersetzen. Der Zustand ist ein
   Zeiger, keine Liste; sie wüchse über das Feld hinaus.
3. **Nachweis:** ein Durchgang, der nur liest, frühestens zehn Minuten nach dem Beginn (`SW_NACHZUEGLER_S`). Jeder
   Prozess hält den Schlüssel im Speicher und versiegelt bis zu seinem Ende mit dem bisherigen.
4. **Abschluss** (`serverschluessel_alt_entfernen()`): verlangt den Nachweis, ein Komplett-Backup unter dem neuen und die
   beantwortete Rückfrage zum Schlüsselblatt (`sw_bedingungen()`).

- **Sperre:** Jeder Griff an einen Schlüssel läuft über `schluessel_unter_sperre()` auf der Zeile des Jobs. Zwei
  gleichzeitige Wechsel überschrieben sonst einen Schlüssel, unter dem schon Stücke liegen. Stirbt ein Lauf, verfällt die
  Sperre nach einer Stunde.
- **Ein Stück, das nicht umzuhüllen ist,** hält den Rest nicht auf; die Karte nennt es, der Abschluss bleibt zu. Was mit
  keinem Schlüssel aufgeht, war vorher schon verloren und wird nur genannt.
- **Dateien** gehen über `sicherungen/.schluesselwechsel/` und `rename`. Mit 3 s (mitlaufend) werden sie nie umgehüllt, nur
  nachgewiesen.
- **Ein Eintrag von Hand** in `config.php` wird wie ein Beginn behandelt.
- **Nach dem Einspielen eines Komplett-Backups** beginnt der Nachweis von vorn; die Dateien dort sind andere.
- **Was auf einem Backup-Ziel liegt,** bleibt unter dem bisherigen. Dessen Schlüsselblatt wird aufgehoben, solange dort
  etwas liegt.

## 6. Diensttage und Einsätze

### 6.1 Besatzung, Rollen und Fähigkeiten

Ein Diensttag friert beim Zuordnen ein, was das Rettungsmittel an Rollen (`day_crew`) und Fähigkeiten (`day_capabilities`)
hat. Ein Rettungsmittel nur für diesen Dienst bekommt die Rollen seiner Betriebsart (`crew_roles_fuer_art()`), ein Dienst
ohne Rettungsmittel keine.

Die **wirksame Besatzung** eines Einsatzes ist je Rolle: bei `crew_override = 1` der Name aus `mission_crew`, falls dort
einer steht, sonst der aus `day_crew`. Kopiert wird nichts. Die Namensfelder sind Freitext mit Vorschlägen aus
`crew_presets`, weil gerade die Aushilfe nicht in den Stammdaten steht.

Drei Tore in `mission_fields.php` entscheiden, was das Formular zeigt (`mf_gates_erfuellt()`): `role_gate` (Rolle im
Dienst), `cap_gate` (Fähigkeit), `kind_gate` (Betriebsart).

- **Ein ausgeblendetes Feld wird trotzdem ausgegeben, nur mit `hidden`.** Fehlte es, läse das Speichern „leer" und
  überschriebe den Bestand.
- **Ein Tor versteckt, `show_if` leert** (Abschnitt 11.11). Ein Feld mit Inhalt bleibt auch hinter einem geschlossenen Tor
  sichtbar.
- **Bearbeiten folgt der Fähigkeit allein, Auswerten der Betriebsart und der Fähigkeit:** Ein bodengebundener
  Bergwacht-Dienst hat Windenfelder im Formular, aber keine Windenspalte in Tages- und Zeitraumübersicht. Die Suche
  filtert nicht nach Betriebsart, sie geht über den ganzen Bestand.

`api/day.php?vorschau=<vehicle_id>` liefert Rollen und Vorlagen zu einer noch nicht gespeicherten Wahl und schreibt
nichts; eingefroren wird erst in `dt_zuordnen()`. Die Rechteprüfung gilt auch für die Vorschau, sonst verriete sie Namen
fremder Standorte.

### 6.2 Einsatz verschieben, Diensttag umdatieren

Beides liegt in `tageszuordnung_lib.php` und ist verschieden:

| | `tz_einsatz_verschieben()` | `tz_tag_datum_aendern()` |
|---|---|---|
| Anlass | Einsatz am falschen Dienst | Uhr war falsch gestellt |
| Zeiten | bleiben | wandern mit |
| Umfang | ein Einsatz | Dienst mit Einsätzen, Ruhesegmenten, Phasen, Spuren, Sperrvermerken, Papierkorb |

- Verschoben wird um den Abstand der **Ortsmitternachte**, nicht um Tage × 86 400 Sekunden. Nur so bleibt die Ortszeit
  über eine Zeitumstellung stehen.
- `track_stuecke.ts_von` und `ts_bis` sind vorzeichenlose Unix-Zeiten; eine Verschiebung unter null wird vorher geprüft.
- Die Auskunft auf beiden Seiten zeigt nur an. Ihre Listen sind gedeckelt und können veralten; geprüft wird beim Schreiben.
- Kein automatischer Weg ändert den Diensttag eines bestehenden Einsatzes, auch kein erneuter Upload des Geräts.

### 6.3 Auswertung: Zeitraum und Suche

`api/range.php` liefert die Einsätze eines Zeitraums ohne Spuren, dazu Diensttage nach Art (`tage_art`, auch solche ohne
Einsatz) und die Fähigkeiten der Luftdienste. Ort, Alter und Diagnose entschlüsselt der Browser.

**Die Suche filtert vollständig im Browser.** Der Server sieht die geschützten Felder nicht, und ein Nachname im Suchfeld
ist selbst ein Patientendatum. `api/suchindex.php` nimmt keine Suchbegriffe an und liefert den ganzen Bestand, ohne
Spuren und Phasen, mit fünf Abfragen unabhängig von der Menge.

- Der Filterzustand steht im **Fragment** der Adresse, nie im Query-String: Fragmente erreichen kein Zugriffsprotokoll.
  Die Kurznamen der Filter stecken in verschickten Links und bleiben, wie sie sind.
- Beide Seiten zeigen höchstens 200 Zeilen und öffnen diese zuerst (`EdPat.listeLaden()`). Sortiert die Tabelle nach
  einem geschützten Feld, wird alles am Stück geöffnet.
- Standort und Rettungsmittel kommen aus der eingefrorenen Kopie am Diensttag, damit auch Dienste mit inzwischen
  gelöschten Stammdaten auffindbar sind.
- Ein Alter wird mit `alterAnzeige()` angezeigt (Geburtsdatum, sonst gespeichertes Alter). `alterAm()` kennt nur das
  Geburtsdatum und ist für Entscheidungen da.

Drei Tageslisten sind gedeckelt (Leiste 500, `api/day.php` 120, Verschieben 400) und sagen es. Sie fragen je einen Eintrag
mehr ab, als sie zeigen.

**Filter** stehen in der Liste `FILTER` in `suche.php`; Fragment, Zählung, Plaketten und Aufklappen leiten sich daraus
ab. Ein Filter mit `spalte` erscheint, wenn der **ganze** Bestand dort etwas führt (nicht die Trefferliste, sonst hüpfte
die Spalte beim Tippen). Hängt das Feld an einer Fähigkeit, entscheidet sie, damit auch „Winde: nein" suchbar ist. Ein
Filter aus einem geteilten Link bleibt immer sichtbar. Aufgegebene Kurznamen (`hk`, `re`, `rt`, `hv`, `hb`) werden nicht
neu vergeben.

**Freitextsuche** (`suchtext.js`): UND, ODER, NICHT, Phrasen und Klammern. Der Parser bemängelt nichts, weil bei jedem
Tastendruck halbfertige Ausdrücke ankommen; Undeutbares fällt auf „alle Wörter" zurück. `hervor()` bekommt den Text
**bereits maskiert** und umschließt nur; andersherum würde ein `<` aus einer Diagnose zu Markup.

### 6.4 Die gemeinsame Einsatztabelle

`missiontable.js` zeichnet Tagesübersicht, Zeitraum und Suche, als Tabelle und als Kacheln aus demselben Bestand.
`ui_tabellen_bootstrap()` steht davor und liefert Symbole und Katalogspalten. Eine Spalte ist ein Eintrag in `SPALTEN`.

- `day_col` im Feldkatalog bringt ein Feld in jede Tabelle: einen Haken als Plakette unter „Merkmale", Text als Spalte.
- `opts.ohne` nennt, was eine Seite nicht führt; `setSpaltenBestand()` und `setFaehigkeiten()` sagen, worüber `nurWenn`
  entscheidet. Ohne den zweiten Aufruf zählt allein der Einsatz.
- Begrenzt ist nur die Anzeige (`opts.seite`), sortiert und gezählt wird die volle Liste. Wer zu einer Zeile springt, ruft
  `zeigeEinsatz()`, das nachlädt.
- Sortiert wird nach `start_sort` (Datum und Uhrzeit). `start_hhmm` allein stellt 01:10 vor 23:50.

In der Zeitraumübersicht erscheint die Wahl Gemischt, Luft, Boden nur, wenn beide Arten vorkommen; maßgeblich sind die
Diensttage. „Gemischt" zeigt vier Kacheln, weil Kilometer und Dauern sich über beide Arten nicht sinnvoll addieren.

### 6.5 Papierkorb und Überschneidungen

Einsätze, Ruhesegmente und Diensttage tragen `deleted_at`; jeder Lesepfad filtert darauf, nur das Backup führt den
Papierkorb mit. `trash_lib.php` bündelt Löschen und Wiederherstellen, der Job `aufraeumen` entfernt nach `TRASH_DAYS` (90).

**Ein aktiver Einsatz an einem gelöschten Diensttag ist ausgeschlossen,** er wäre in der Suche sichtbar und sonst
nirgends. Das halten vier Stellen: `trash_restore_mission()` lehnt ab, `ingest.php` legt für ein sendendes Gerät einen
neuen Dienst an, `trash_purge_day()` nimmt alles am Tag mit und nennt es vorher, und das Einspielen eines Backups prüft es.
Uploads zu Einträgen im Papierkorb werden quittiert und verworfen; erst endgültiges Löschen schreibt nach `deleted_refs`.

`dt_ueberlappungen()` meldet Dienste, die sich um mehr als `DT_UEBERLAPPUNG_MIN` (15 Minuten) überschneiden: Zwei Geräte
am selben Dienst legen zwei Diensttage an. Ein laufender Dienst endet dabei „jetzt", gerechnet in SQL.

### 6.6 Schutz bearbeiteter Einsätze

Speichern im Formular, Handanlage und Import setzen `uhr_gesperrt`. Danach ändert ein Upload weder Angaben noch Phasen;
GPS-Punkte laufen weiter ein. `origin` (`watch`, `manual`, `import`) ändert sich nie, `edited` sagt, ob nachbearbeitet
wurde. Uhrzeiten im Formular sind Ortszeit; eine, die kleiner ist als die vorige, gehört zum nächsten Tag.

### 6.7 Import

Dateien werden **nie hochgeladen**, sie enthalten Patientendaten. Alles bis zum letzten Schritt läuft im Browser:

1. SheetJS liest `xlsx`, `xls`, `csv`, `ods`.
2. `import_profiles.js` beschreibt je Format, welche Spalte in welches Feld geht. Ein neues Format ist ein Eintrag dort.
3. `import.js` rechnet und prüft, ohne Oberfläche und Netz.
4. `import_ui.js` zeigt die Prüftabelle, löst Konflikte und verschließt: geschützte Angaben in den `pat_blob`, Phasenorte
   und Reanimation in die Einsatzhülle.
5. `api/import_commit.php` mit `check` bekommt nur Datum und Uhrzeit und liefert vorhandene Blöcke, gegen die der Browser
   Nummern vergleicht. `commit` schreibt in einer Transaktion.

- **Zeiten aus Excel nie über `Date`:** Excel zählt ab 1899, und die damalige Zonenzeit verschiebt still um 53 Minuten.
- **Jeder importierte Einsatz bekommt Phase 2,** sonst lässt er sich im Formular nicht bearbeiten.
- **Überschreiben löscht nichts, was die Datei nicht kennt** (`COALESCE(?, spalte)`); Felder lassen sich per Import
  deshalb nicht leeren. Geht der vorhandene Block nicht auf, verweigert der Browser die Übernahme.
- **Der Browser rechnet die Phasenliste mit,** der Server vergleicht sie nach dem Schreiben und bricht bei einer Abweichung
  ab (409 `ortsdaten`). Die Hülle trüge sonst Orte zu anderen Phasen.

### 6.8 Export

`api/export_data.php` liest nur: `action=meta` liefert Dienste, Einsätze und Segmente (höchstens 5 000 Einsätze),
`action=track` Spuren für höchstens 25 Kennungen. `export.js` entschlüsselt und baut die Datei, verpackt mit AES-256.
Felder und Aufbau: `Export-Format.md`.

- Ohne den Haken „Personenbezogene Angaben einschließen" (`patient` in der Anfrage) werden die Felder auf dem Server
  nicht gelesen und im Browser noch einmal entfernt (`entpersonalisieren()`). Das CSV behält die Spalten, leer; `tracks/`
  fehlt ganz.
- Die Spaltenköpfe in `SPALTEN_A` (`export.js`) und `expectedHeaders` im Importprofil müssen Wort für Wort gleich sein,
  sonst lässt sich der eigene Export nicht zurücklesen.
- SheetJS kennzeichnet Datumszellen als `'n'`; eine Prüfung auf `'d'` greift nie. Fettschrift und fixierte Zeilen kann die
  freie Fassung nicht schreiben.
- Die Kennzeichen im Dateinamen stehen nur außen. Die Namen im Archiv sind Teil des Formats.

## 7. GPS-Daten

GPS-Daten liegen als verschlossene Stücke in `track_stuecke`. **Jeder Zugriff geht über `spur_lib.php`.** Ein Stück ist ein
Ausschnitt; wer die Tabelle selbst liest oder löscht, zeigt oder hinterlässt eine halbe Aufzeichnung, ohne Fehlermeldung.

| Zweck | Funktion |
|---|---|
| lesen | `spur2_lesen()`, `spur2_lesen_viele()` |
| schreiben, Stand | `spur2_stueck_schreiben()`, `spur2_stand()`, `spur_naechste_seq()` |
| Zahlen | `spur_zahlen()`, `spur_stand()`, `spur_min_ts()` |
| Wartungslauf | `spur2_faellig()`, `spur2_wartung_tauschen()` |
| löschen, umdatieren | `spur_loeschen()`, `spur_zeit_verschieben()` |

Beim Umdatieren wandern nur `ts_von` und `ts_bis`; die Punkte stehen relativ dazu, die Hülle bleibt unverändert.

### 7.1 Drei Stufen und die Ausdünnung

| Stufe | Inhalt | Wann |
|---|---|---|
| 1 | Stücke, wie das Gerät sie schickt | solange es sendet |
| 2 | zusammengefügt, verlustfrei | nach dem Abschluss |
| 3 | ausgedünnt | sechs Monate nach Einsatzende; das Original ist danach weg |

Stufe 2 und 3 macht der Browser im Wartungslauf (Abschnitt 7.4), der Server sieht die Punkte nicht. „Verlustfrei" gilt
innerhalb der Auflösung des Formats: 10⁻⁶ Grad, 0,1 m Höhe, 1 s.

Ausgedünnt wird mit Douglas-Peucker, 2 m waagerecht und 3 m senkrecht. Vier Dinge gehen leicht schief:

- **Beide Toleranzen in einem Lauf** (`s = max(waagerecht/2, senkrecht/3)`). Zwei Läufe zu vereinigen ergibt einen Weg, für
  den keiner etwas zugesagt hat; gemessen waren das 8,6 m statt 2.
- **Pflichtpunkte sind Abschnittsgrenzen, keine Nachträge:** Anfang, Ende und je Phase der zeitnächste Punkt. Ohne ihn fände
  die Ortshöhe später nichts.
- **Fehlende Höhen** werden zwischen den Nachbarn über die Zeit gefüllt; ein Punkt ohne Höhe schaltete sonst den Höhentest
  seiner beiden Abschnitte ab.
- **Alle 1 000 Punkte eine Grenze.** Ein Schwebeflug mit GPS-Rauschen ist der schlechteste Fall, und das Verfahren ist
  quadratisch.

Vor dem Ersetzen wird das Ergebnis unabhängig nachgemessen: nichts erfunden, Reihenfolge und Ränder gleich, Zeitanker da,
jeder verworfene Punkt innerhalb der Toleranz. Danach zeigen Export und Papierkorb die kleinere Punktzahl, und eine
geänderte Phasenzeit überschreibt die Ortshöhe nicht mehr durch „leer". Reanimationszeitpunkte sind nicht geschützt.

Zwei Grenzen: `LIMIT_TRACKPUNKTE_ANFRAGE` (2 000) kappt eine Anfrage und meldet es, `LIMIT_TRACKPUNKTE_SPUR` (50 000) lehnt
beim Einspielen die ganze Aufzeichnung ab. Eine halbe sieht aus wie eine ganze.

### 7.2 GPX

`gpx.js` (`EdGpx`) baut die Datei im Browser, einzeln oder für eine Auswahl aus `tag_spuren.php`.

- **Die Reihenfolge der Elemente ist Teil des Formats:** `<desc>` steht in `<metadata>` vor `<time>` und in `<trk>` zwischen
  `<name>` und `<trkseg>`. Falsch gereiht öffnen viele Programme die Datei, sie fällt aber durch das Schema.
- **Mehrere Aufzeichnungen sind mehrere `<trk>`.** In einem gemeinsamen `<trkseg>` zöge jedes Kartenprogramm eine Linie
  vom Ende der einen zum Anfang der nächsten.
- **Die Stufe** (Original oder ausgedünnt) steht in der Datei, im Dateinamen und auf der Seite. Der Dateiname trägt nie
  eine geschützte Angabe; er landet in Ordnern und Mails.
- Die Liste ist zeitlich geordnet, Einsätze und Ruhezeiten gemischt. Ohne Punkte gibt es keinen Knopf statt einer leeren
  Datei.

`EdGpx.lesen()` ist der Weg zurück: Eine Datei wird im Browser gelesen, verschlossen und als Ruhesegment (Aufzeichnung
eines Dienstes) oder Einsatz angelegt (`api/gpx_import.php`, Kennung `imp-`). Angenommen werden GPX 1.0 und 1.1, auch ohne
Namensraum; mehrere Abschnitte werden nach Zeit sortiert zusammengeführt. Abgelehnt werden unter anderem Dateien ohne
Zeitstempel, mit DOCTYPE, über 50 000 Punkte oder über 12 MB, immer mit einem Satz zum Grund.

### 7.3 Schneiden und Löschen

Fehlt ein Einsatz, liegt seine Aufzeichnung im Ruhesegment. `schneiden.js` öffnet es, verschließt die Punkte des
Zeitraums als Spur eines neuen Einsatzes (`cut-…`, `origin = 'schnitt'`), und `api/schneiden.php` legt beides in einer
Transaktion an. **Das Segment bleibt, wie es ist;** ein Vermerk in `track_cuts` sperrt den Zeitraum beim Öffnen.

| Aktion | Wirkung | Abgewiesen |
|---|---|---|
| `schneiden` | neuer Einsatz mit Punkten, Vermerk | ohne Punkte im Zeitraum |
| `rueckgaengig` | Einsatz, seine Punkte und der Vermerk gehen | wenn am Einsatz schon etwas eingetragen ist; 409 `verdichtet`, wenn das Segment danach gepackt wurde, denn dann liegen die Punkte nur noch im Einsatz; 409 `altschnitt` bei Schnitten ohne eigene Stücke |
| `loeschen` | die Stücke werden ohne den Zeitraum ersetzt, endgültig | 409 `stand`, wenn sich die Stücke inzwischen geändert haben; 409 `alles`; 409 `stufe` |

- **Gesperrt wird ein Zeitraum, kein Nummernbereich.** Das Gerät weiß vom Schnitt nichts und liefert gepufferte Punkte
  unter neuen Nummern nach. Sie werden quittiert und verworfen, sonst schickte es sie ewig.
- Auch `track_cuts` wird nur über `spur_lib.php` angefasst (`schnitt…`-Funktionen). Ein vergessener Vermerk sperrt einen
  Zeitraum für immer, und niemand sieht es.
- Zeiten kommen fertig in Ortszeit vom Server. Rechnete der Browser mit `new Date()`, schnitte er auf einem Gerät in
  anderer Zeitzone daneben.

### 7.4 Wartungslauf im Browser

Geräte schicken kleine, ungepackte Stücke. Zusammenfügen und Ausdünnen kann nur, wer sie öffnen kann. Der Server weiß aus
den Klartextzahlen, **was fällig ist** (`spur2_faellig()`), und tauscht nur, **was sich seit dem Lesen nicht geändert hat**.

1. Fällig ist ein abgeschlossener Einsatz mit ungepacktem Stück, einer 31 Tage nach dem Ende oder einer mit einem Schnitt,
   der jünger ist als sein jüngstes Stück. Je Aufruf kommen höchstens 20.
2. `wartungslauf.js` öffnet, dünnt aus, baut **ein** gepacktes Stück, öffnet es wieder und vergleicht Punkt für Punkt.
3. `spur2_wartung_tauschen()` tauscht; weder Stufe noch `n_original` dürfen sinken. Ein 409 ist der normale Ausgang eines
   Wettlaufs.

Ein gepacktes Stück deckt `seq_from` bis `seq_from + n_original − 1`; danach sendet das Gerät weiter. Der Lauf arbeitet still
auf der Startseite und sichtbar unter Einstellungen → Backup; nach dem Passwort fragt er nie. Was er nicht öffnen kann,
lässt er für diese Sitzung aus. Proben, die Daten vergleichen, beantworten `api/wartungslauf.php` selbst mit „nichts
fällig", sonst verändert er ihren Bestand.

## 8. Geräte

### 8.1 Was ein Gerät über sich meldet

Beim Koppeln schickt das Gerät den Block `geraet` (Felder: `JSON-Vertrag.md` 1a.4). Gespeichert werden nur Art, Modell und
Rohangabe. Die Garmin-Uhr kennt ihren Modellnamen nicht und sendet die Teilenummer; `server/geraetemodelle.php` löst sie
auf. Diese Tabelle ist erzeugt (`tools/erzeugen/geraetemodelle.py`) und braucht Garmins Gerätedateien über
`CIQ_GERAETE_URL`; ohne sie bleibt die Teilenummer stehen.

- **Bei der Art schlägt die Tabelle die Selbstauskunft:** Auch ein Radcomputer meldet sich als Uhr.
- **Eine Kopplung scheitert nie an diesen Angaben.** `geraete_lib.php` schneidet zu und verwirft Unbekanntes.
- **Dauerhafte Kennungen werden nicht gesendet** (Seriennummer, IMEI, `ANDROID_ID`, `uniqueIdentifier`).
- Kommt eine neue Modelltabelle, trägt der Job `nachaufloesen` nach. Auslöser ist ein Hash ihres Inhalts, weil ein Deploy
  jedes Dateidatum ändert; geschrieben wird er erst am Ende, sonst gälte ein halber Durchlauf als fertig.

### 8.2 Geräte je Konto

Höchstens fünf (`MAX_GERAETE`), abgeschaltete zählen mit, das virtuelle Gerät nicht. Geprüft wird beim Eingeben des Codes
**und** beim Ja am Gerät, weil dazwischen eine zweite Kopplung fertig werden kann; dann antwortet `pair.php` mit 409
`device_limit` und löscht die Sitzung. Jede neue Kopplung löst eine E-Mail und einen Hinweis auf der Startseite aus: Die
Mail erreicht auch, wer zur Eingabe eines fremden Codes bewegt wurde.

### 8.3 Die Android-Apps verteilen

Die Karte „NAdoku für Android" zeigt, was in `server/apk/` liegt: Fassung aus dem Dateinamen, Größe, Datum und die bei jedem
Aufruf gerechnete SHA-256. Ausgeliefert wird angemeldet über `apk.php`, das einen Namen nicht prüft, sondern in der
gelesenen Liste sucht; ein Pfad von außen erreicht `fopen()` nie. Wie die Dateien dorthin kommen: Abschnitt 16.10.

### 8.4 Kopplung

Das Gerät zeigt einen Code, ein Mensch gibt ihn im Browser ein, und das Gerät hat das letzte Wort. Der Ablauf im Wortlaut
steht in `JSON-Vertrag.md` 1a.

1. `start`: Das Gerät bekommt Code, Kennung und Schlüssel. Sie liegen in `pair_sessions`, zehn Minuten lang; ein Gerät gibt
   es noch nicht, und `ingest.php` weist sie ab.
2. Im Browser zeigt die Karte „Dieses Gerät koppeln?" Art und Modell, erst der zweite Knopf bindet die Sitzung ans Konto.
3. Gerät und Browser zeigen den Vergleichswert (Abschnitt 5.9), das Gerät dazu die maskierte Adresse des Kontos.
4. `bestaetigen`: Mit dem Ja entsteht die Zeile in `devices`, und die Hinweismail geht hinaus.

**Zwei Tore gegen zwei Angriffe:** Der Browser zeigt, was gekoppelt wird (fremdes Gerät im eigenen Konto), das Gerät zeigt,
an wen (eigenes Gerät im fremden Konto). Der Code weist nichts aus; wer ihn abliest, kann am Gerät nichts auslösen.

| Angriff | Gegenmittel |
|---|---|
| Codes raten | höchstens 1 000 offene Sitzungen auf 1,07 Milliarden Codes, Töpfe `pair_start` und `pair_code`; ein Treffer liefe noch in die Bestätigung am Gerät |
| Obergrenze füllen | gezählt werden nur unverfallene Sitzungen; laufende Geräte sind nicht betroffen |
| Gerätekennungen an der Dauer erkennen | `abweisen()` gleicht sie an, beide 401 sind byteweise gleich |
| Antwort auf das Ja geht verloren | eine Wiederholung bekommt wieder `ok`; ein spätes Nein tut nichts |
| Schlüssel mitlesen | er geht einmal über die Leitung, gespeichert ist der Hash, und ohne das Ja ist er wertlos |

`api/kopplung_stand.php` nimmt keine Eingabe; welche Sitzung gemeint ist, steht in der Browsersitzung. Der Topf `pair`
gehört `pair.php` **und** `jobs.php`; ein Erfolg leert ihn nicht, sonst holte sich ein Angreifer mit einem eigenen Gerät
frische Versuche.

### 8.5 Das Ersetzfenster

Wer eine Uhr findet, kann nichts lesen, aber hochladen. Deshalb ändert ein Gerät einen **bestehenden** Datensatz nur 72
Stunden lang (`INGEST_ERSETZFENSTER_H`), gezählt ab `created_at`, also ab der Serverzeit. Ab einer Zeit des Geräts
gerechnet, sperrte eine falsch gestellte Uhr ihren laufenden Einsatz aus. Danach antwortet der Server mit `ok` und nennt,
was er behalten hat (`kept_…`); ein Fehler ließe das Gerät endlos wiederholen. **Neue** Datensätze nimmt er immer an.

- Anders als bei `uhr_gesperrt` werden dann auch keine Punkte mehr angehängt: Unsicher ist hier der Absender.
- Beginn und Ende eines Diensttags wandern nur 72 Stunden nach dessen Anlegen mit.
- **Passen die Zeiten nicht zum `day`** (Vortag bis 31 Tage danach), wird der Wert verworfen, nicht der Upload. Ein Gerät,
  dessen Kalender auf 1970 steht, muss seine Daten loswerden. So weit ist das Fenster, weil in der Handy-App jedes Paket
  den Tag des Dienstbeginns trägt und ein Dienst keine Höchstdauer hat.

Der Weg gegen ein verlorenes Gerät bleibt das Trennen.

## 9. Backups

Aufbau der Dateien: `Backup-Format.md`. Bedienung, Plan und Wiederanlauf: `Betreiberhandbuch.md`.

| Art | Wer erzeugt | Womit verschlossen | Wofür |
|---|---|---|---|
| eigenes Backup | der Browser der NutzerIn | selbst gewähltes Passwort | mitnehmen, in ein anderes Konto einspielen |
| Konto-Backup | Verwaltung oder Job, auf dem Server | Serverschlüssel; Geschütztes bleibt unter dem Inhaltsschlüssel | gelöschter Einsatz, gelöschtes Konto |
| Komplett-Backup | Betrieb oder Job | Serverschlüssel | der Webspace ist weg |

### 9.1 Eigenes Backup

Der Browser holt den Bestand stückweise (`api/backup_data.php`, 250 Einträge je Fenster; `api/backup_spuren.php`, 25
Kennungen), entschlüsselt ihn und schreibt ein ZIP aus einzeln versiegelten Teilen. 250 sind es, weil dieselben Fenster
beim Einspielen zurückgehen und nginx in der Vorgabe 1 MB je Anfrage annimmt.

Einspielen: Kopf an `api/backup_restore.php` (liefert die Zuordnung der Diensttage), Einträge an
`api/backup_eintraege_restore.php`, GPS-Daten an `api/backup_spuren_restore.php`. Der Browser verschließt vorher alles für
das **Zielkonto**; Klartext lehnt der Server ab (`400 klartext`), eine zu alte Datei mit `409 version_alt`. Vorhandenes
wird übersprungen.

- **Sperrvermerke ohne Quelle werden nachgereicht:** Die Datei führt Einsätze vor Ruhesegmenten, ein Vermerk kann also
  vor seiner Quelle ankommen. Nach dem letzten Fenster schickt der Browser die offenen noch einmal.
- **Gewarnt wird vor dem ersten Schreiben:** Das Manifest nennt, wie viele Einsätze beim Sichern nicht lesbar waren.
- Der Papierkorb geht mit und kommt als Papierkorb zurück.

### 9.2 Komplett-Backup

`komplett_lib.php` schreibt jede Tabelle der Datenbank. **Nicht darin:** `config.php` (sie öffnet die Datei) und der Ordner
`sicherungen/`. `sicherheit_ereignisse` und `rate_limits` gehen nur als leere Tabellen mit, weil sie IP-Adressen mit kurzer
Frist führen; ganz ohne sie scheiterte die erste Anmeldung nach dem Einspielen.

Der Dump entsteht in PHP, weil geteilter Webspace kein `mysqldump` hat, in drei Schichten: SQL mit **einem Statement je
Zeile**, gzip, `EDKOMP1` (AES-256-GCM je 256 KiB).

- **Kein Literal enthält einen echten Zeilenumbruch** (`komp_quote()`), sonst bräuchte der Rückweg einen SQL-Zerleger.
- **Die letzte Zeile ist eine Endmarke;** ohne sie sähe ein abgebrochener Dump vollständig aus.
- **Jedes Häppchen ist ein eigenes gzip-Glied.** Entpackt wird nur mit `gzopen()` und `gzread()`: `gzdecode()` und
  `inflate_add()` hören nach dem ersten Glied auf, ohne Fehler.
- **Die Dateilänge wird mitgezählt, nicht mit `ftell()` erfragt;** im Anhängemodus zählt es nur die laufende Anfrage.
- **Jedes Häppchen schneidet die Datei erst auf die gemerkte Länge zurück.** Sonst stünde nach einem Abbruch ein zweites
  `DROP TABLE` darin und löschte beim Einspielen das erste Häppchen. Ist sie kürzer als gemerkt, beginnt der Lauf von vorn.
- **Gelesen wird über den Primärschlüssel,** mit ausgeschriebener Bedingung (`a > ? OR (a = ? AND b > ?)`); beim
  Vergleich `(a,b) > (?,?)` läuft MariaDB den Index jedes Mal von vorn ab. Eine ENUM-Spalte vorn wird über ihre Werte
  durchlaufen.
- **Der Stand ist nicht scharf:** Eine Zeile, die währenddessen entsteht, kann fehlen. Übersprungen wird keine.

Jeder Block bindet über seine Zusatzdaten Kopf, Nummer und Ende; vertauschte Blöcke, eine gekürzte Datei und ein
geänderter Kopf fallen auf. Der Kopf nennt die Kennung des Schlüssels. Wechselt der Serverschlüssel mitten im Versiegeln,
beginnt es von vorn. Ohne Serverschlüssel gibt es kein Backup.

Herunterladen gibt es als `.sql.gz` im Klartext (für `mysql`) und unter einer Passphrase neu versiegelt; beides verlangt
einen frischen Code (Abschnitt 4.12). Hinaus geht von selbst nur die versiegelte Fassung. Der Plan sagt, wie alt der jüngste
Stand höchstens sein darf; wann gearbeitet wird, bestimmt der Auslöser der Jobs.

**Einspielen** (`wiederherstellen.php`) läuft ohne Anmeldung, weil es noch kein Konto gibt. Drei Schranken: Die Datenbank
ist leer, eine Nachweisdatei im Webroot belegt den Zugriff, und die Datei kommt aus `sicherungen/eingang/`, nie aus einem
Formular. Die Seite verrät nichts: Fehler nennt sie nur mit Kennung. Erst entsteht ein Klartext-Dump, dann wird er
zeilenweise eingespielt und danach gelöscht. Migrationen laufen dort nicht; eine Seite ohne Anmeldung soll keine Spalten
löschen können.

### 9.3 Konto-Backups der Verwaltung

Ein Konto-Backup entsteht auf dem Server, ohne dass die Verwaltung die geschützten Angaben lesen kann: `edbak_build()` lässt
sie unter dem Inhaltsschlüssel. Es liegt in `server/sicherungen/<kontokennung>/`, daneben `konto.json` als Verzeichnis und
Begleitdatei. In die Datenbank gehört es nicht: Auf geteiltem Webspace ist `max_allowed_packet` oft 16 MB, und ein Backup
im selben Behälter wie das Gesicherte ist keines.

- **Gegen den Abruf** schützen eine `.htaccess`, die jeder Schreibzugriff nachlegt, und der nicht erratbare Ordnername. Die
  Kennung (`users.account_key`) erscheint deshalb nie in einer Seite; Formulare tragen `edbak_handgriff()`. Adresse und
  Kontonummer taugen nicht als Name: Die eine ändert sich, die andere kann nach einem Neustart wieder vergeben werden.
- **Gebaut wird in Fenstern zu 250 Einträgen** in einem Bauordner; das Archiv nimmt die Dateien mit `addFile()` auf.
  `addFromString()` hielte alles bis zum Schluss im Speicher.
- **Die Speichergrenze** wird vor dem Bau geprüft und lehnt ab. Verdrängt wird nie still.
- **Verdrängung** (`edbak_verdraengen()`) läuft nach jedem Sichern nach Anzahl, nicht nach Alter. Das jüngste und ein
  freigegebenes Paket bleiben immer.
- **„Alle sichern"** arbeitet 20 Sekunden je Anfrage, in der Reihenfolge der Kontonummern, und der Job `adminbackup` macht weiter. Der
  Auftrag in `app_state` ist ein Zeiger, keine Liste. Der Rahmen misst auch den Speicher (`jobs_speicher_knapp()`).
- **Das Demo-Konto ist ausgenommen.** Jede neue Abfrage über Konten mit Backups nimmt `edbak_ohne_demo_sql()`.
- Die Liste der NutzerInnen liest den Stand mit einem Verzeichnisdurchlauf (`edbak_staende()`) und sucht, filtert und
  sortiert danach im Speicher; zwei Filter kennen kein SQL.

**Zurückspielen** entscheidet `edbak_weg()` an der Kennung:

| Fall | Weg |
|---|---|
| Paket und Ziel tragen dieselbe Kennung | direkt einspielen |
| verschiedene Kennung, mit geschützten Angaben | nur als Freigabe an die NutzerIn |
| verschiedene Kennung, ohne geschützte Angaben | direkt einspielen |
| geschützte Angaben, aber `pat_wrap_rc` fehlt | gesperrt; den Inhaltsschlüssel öffnet niemand mehr |

**Eine Freigabe** bekommt nur das Herkunftskonto oder ein Konto mit derselben Adresse wie in der Begleitdatei, und nicht,
solange dessen Adresswechsel unbestätigt ist (`edbak_freigabe_erlaubt()`, geprüft beim Erteilen und beim Einlösen). Sie
verlangt einen frischen Code, steht im Protokoll und geht als Mail an beide Adressen. Einlösen läuft im Browser: Der
Wiederherstellungsschlüssel öffnet `pat_wrap_rc`, der Browser schlüsselt jeden Einsatz auf das eigene Konto um und spielt
über denselben Weg ein wie ein eigenes Backup.

**Die Erinnerung** an überfällige Backups plant der Aufräumjob höchstens einmal je Woche. Sie nennt Adressen und Alter,
sonst nichts. Ihre Marke wird vor dem Versand gesetzt: Eine ausgefallene Mail ist billiger als eine doppelte.

### 9.4 Backup-Ziele

`sicherungsziel_lib.php` beschreibt mit `Zielweg`, was ein Ziel kann; Adapter gibt es für SFTP (phpseclib) und FTPS
(`ext/ftp`). Alle Pfade sind relativ zum Grundpfad. Ein unbekanntes Protokoll bekommt keine Verbindung.

- **Nur SFTP erkennt den Server wieder.** Der Fingerabdruck wird bei „Verbindung prüfen" übernommen, wo ein Mensch ihn
  sieht, und danach **vor** der Anmeldung verglichen. Ohne gespeicherten Abdruck sendet der Job nicht.
- **FTPS verschlüsselt, prüft aber das Zertifikat nicht;** das kann `ext/ftp` nicht.
- **„Verbindung prüfen"** schreibt, liest zurück, vergleicht und löscht. Eine Anmeldung allein sagt nichts über
  Schreibrechte.
- **Was neu ist, liest der Versand am Ziel ab** (Name und Größe). Eine Merkliste behauptete „versandt" auch nach einem
  Löschen drüben.
- Die Reserve je Konto folgt dem Auslöser, höchstens 25 s und nie mehr als die halbe Zeit; mitlaufend sendet der Job nicht.

**Aufbewahrung am Ziel ist aus, bis sie jemand einschaltet** (`backup_targets.behalten_*`, NULL heißt aus). Ein Ziel soll
auch einen Fehler überleben, der hier zu viel löscht. Gelöscht wird nur, was nach Name **und** Versandprotokoll
(`sicherungsziel_dateien`) von dieser Installation stammt, nie unter die eingestellte Zahl und nur nach einem fehlerfreien
Versand. Was einmal entfernt wurde, geht nicht erneut hinüber, sonst liefe beides im Kreis. Archive des Protokolls haben
keine Regel.

## 10. Betrieb

### 10.1 E-Mail

`mail_lib.php` ist der einzige Versandweg, `smtp_send()` ruft nur sie auf. `mail_einreihen($schluessel, $empfaenger,
$daten, $sofort = true)` prüft gegen den Katalog (`mail_katalog()`), schließt überholte Nachrichten derselben Art, legt
eine Zeile in `mail_warteschlange` an und versucht sofort den Versand. Die Antwort ist `zugestellt`, `wartet`,
`unzustellbar` oder `abgelehnt`. Ohne Sofortversuch läuft die Rundmail: Vierzig Versuche hielten sonst die Seite auf.

- **Wiederholt** wird nach 5 min, 30 min, 2 h, 8 h und 24 h (`MAIL_LEITER`), je ab dem vorigen Versuch. Läge ein Versuch
  hinter der Frist der Nachricht, wird sie `zu_spaet`: lieber keine als ein toter Link.
- **Endgültig** ist nur die Absage an den Empfänger (5xx bei `RCPT TO` oder nach den Daten). Ein falsches Passwort (535)
  bleibt auf der Leiter, sonst verfiele die ganze Warteschlange. 552 (Postfach voll) auch.
- **Reservierte Domains** (`.invalid`, `.test`, `.example`, `.localhost`) werden nicht eingereiht.
- **Adresse, Betreff und Text** fallen weg, sobald die Zeile geschlossen ist; bei `unzustellbar` bleibt die Adresse.
- **Protokolle nennen nie einen Empfänger,** nur eine Kennung, die auch in der Warteschlange steht.
- **Auf der Leitung:** TLS und Anmeldung sind Pflicht, der Text geht quoted-printable hinaus.

Der Job `mail` ist der erste im Katalog und nicht täglich: Hinter einem Job mit Rückstand bekäme er keine Zeit, und ein
einziger Fehlschlag sperrte ihn bis zum nächsten Tag. Er fängt ab 1,5 s Restzeit an (`MAIL_MINDEST_S`), weil der
mitlaufende Weg insgesamt nur 3 s hat.

### 10.2 Hintergrundjobs

`jobs_lib.php` führt Katalog und Ausführung, `jobs.php` ist der Einstieg, `jobs` der Zustand. Ein Cron ist nicht
Voraussetzung, denn einfacher Webspace hat oft keinen:

| Auslöser | Aufruf | Zeit je Lauf |
|---|---|---|
| `cli` | `php <Webroot>/jobs.php`, jede Minute; empfohlen | 300 s |
| `token` | `https://…/jobs.php?token=…` | 20 s |
| `anfrage` | läuft mit einer angemeldeten Seite mit, je Job höchstens alle 5 Minuten | 3 s |
| `seite` | „Jetzt weiterarbeiten" beim Schlüsselwechsel | 20 s |

- Jeder Job bekommt `$zeitLinks()`, hört auf, wenn die Zeit um ist, und merkt sich die Stelle in `jobs.zustand`.
- **Die Sperre ist ein bedingtes `UPDATE` auf einen Zeitpunkt** (`laeuft_seit`) und verfällt nach einer Stunde. Ein
  Schalter bliebe nach einem Absturz für immer stehen.
- **Der Katalog läuft der Reihe nach** und überspringt, was nicht mehr in die Zeit passt. Was dringend ist, steht vorn.
- **Pause** (`jobs_pause()`, höchstens zwei Stunden) gilt für `cli`, `token` und `anfrage`; gebraucht wird sie beim Messen
  und beim Einspielen großer Backups.
- `jobs.php` lädt `auth_guard.php` nicht, sonst startete der Job sich selbst.
- Ein gescheiterter Job hält weder die Seite noch die anderen auf; sein Fehler steht in der Tabelle und im Reiter System.

#### Zwei Tokens

| Token | öffnet | Weg |
|---|---|---|
| Job-Token | einen Lauf aller fälligen Jobs | in der Adresse; sie steht im Zugriffsprotokoll des Hosters |
| Kettentoken | `aktion` = `komplett`, `wartung_an`, `wartung_aus`, `zustand`, `pause` | nur im Rumpf einer POST-Anfrage |

Gespeichert ist je nur der Hash in `app_state`; der Wert erscheint einmal beim Erzeugen. Beide zählen im Ratentopf `pair`:
Nach zehn Fehlversuchen antwortet der Endpunkt dieser Adresse zehn Minuten mit 429, auch dem richtigen Token. Ein
fehlendes `sekunden` bei `pause` ist ein Fehler, denn 0 hebt die Pause auf.

#### Der Katalog

Diese Tabelle hält `tools/quelltext/jobregister.php` gegen den Code, mit Namen und Zahl der Schritte.

| Job | täglich? | was er tut |
|---|---|---|
| `mail` | nein | Nachrichten, deren erster Versuch scheiterte (Abschnitt 10.1) |
| `konto_loeschung` | nein | Konten löschen, deren Karenz von 30 Tagen abgelaufen ist, höchstens fünf je Lauf |
| `aufraeumen` | ja, höchstens 1×/Kalendertag | **achtzehn Schritte**: Kopplungssitzungen, Sitzungsdateien, Gemerkte Geräte, Sperrliste gelöschter Kennungen, Ratenschutz-Zähler, Sperrereignisse, Gerätevermerke, CSP-Berichte, Mail-Warteschlange, Betriebsprotokoll, Mengen je Konto, Verwaiste Kontomarken, Job-Verlauf, Papierkorb, Passwort-Tokens, Erinnerung an die Verwaltung, Speicher messen, Warnschwellen melden. Maßgeblich ist `job_aufraeumen_schritte()`; jeder Schritt hat seinen eigenen Fehlerblock |
| `konto_verfall` | nein | nicht bestätigte Registrierungen und abgelaufene Freischaltfristen, höchstens fünf je Lauf |
| `adminbackup` | nein, nur mit Auftrag | Konto-Backups aus „Alle sichern" |
| `protokoll_archiv` | nein | abgelaufene Zeiträume des Protokolls versiegelt als ZIP ablegen, alte Archive löschen (Abschnitt 10.6); vor `versand`, damit ein Archiv im selben Lauf hinausgeht |
| `schluesselwechsel` | nein, nur während eines Wechsels | umhüllen und nachweisen (Abschnitt 5.10) |
| `versand` | nein | Backups und Archive auf die Backup-Ziele, samt Aufbewahrung dort (Abschnitt 9.4) |
| `komplett` | nein, nach Plan | Komplett-Backup (Abschnitt 9.2) |
| `nachaufloesen` | nein, nur nach neuer Modelltabelle | Teilenummern bestehender Geräte erneut auflösen |
| `waisen` | nein, läuft solange Rückstand da ist | Spurstücke ohne Eigentümer, blockweise über den Primärschlüssel; ein Sicherheitsnetz, die Löschwege räumen selbst |

### 10.3 Wartungsmodus

Der Schalter schließt die Installation für alle außer der Verwaltung, mit **503 statt 500**: Uhr und Handy puffern darauf
und liefern nach.

- **Die Datei ist der Schalter** (`server/.zustand/wartung.lock`), keine Datenbank; gebraucht wird er, wenn sie umgebaut
  wird. Ist ihr Inhalt unlesbar, gilt die Wartung trotzdem.
- `wartung_tor()` läuft in `db.php` vor jeder Verbindung, nicht in `auth_guard.php`: `ingest.php` und `pair.php` laden nur
  `db.php`. Endpunkte antworten mit `{"error":"maintenance"}`, Seiten ohne `ui.php`.
- **`WARTUNG_AUSNAHMEN`** nennt die Skripte, die offen bleiben, mit Grund: Betriebsseiten, Anmeldung, Zweitfaktor, Jobs,
  Updates, Backup, Betreiberhandbuch. Das Tor fragt nicht nach der Rolle. Wer eine Seite baut, die in einer Störung
  gebraucht wird, trägt sie dort **und** in `tools/proben/wartung/probe.php` ein.
- Nach einer Anmeldung in der Wartung bleibt nur, wer Verwaltung oder Betrieb ist.
- Jobs laufen weiter, damit das Komplett-Backup in der Ruhe entsteht.
- Von selbst schaltet er sich nicht aus; ein Balken nennt, wer und seit wann.

#### Der Torwächter

Steht nach einem Deploy eine Migration aus, schaltet die erste angemeldete Anfrage die Wartung selbst ein
(`auth_guard.php`; `von` ist dann `torwaechter`, bei der Kette `kette`). Im Tor von `db.php` stünde die Frage falsch, denn
das kommt ohne Datenbank aus.

Den Katalog prüft nicht jede Anfrage: `app_state` merkt sich die Antwort zusammen mit einem Hash über die Kennungen. Nach
einem Lauf schreibt `migrationen_lauf()` sie neu, nach dem Einspielen eines Komplett-Backups **verwirft**
`wiederherstellen.php` sie, denn der Dump bringt das Register der Quelle mit. Kann der Torwächter nicht messen, bleibt die
Installation offen. Bis zur ersten angemeldeten Anfrage bekommen Geräte 500; sie puffern auch darauf.

### 10.4 Migrationen

`migration_lib.php` trägt Katalog und Lauf; `betrieb_updates.php` und `php update.php` rufen sie nur auf. Der Weg über die
Konsole ist der Notausgang, falls die Anmeldung an einer Migration hängt.

Je Eintrag gibt es sechs Anzeigen: `ok`, `todo`, `skip` (nicht nötig, noch nicht verbucht), `stopp` (Daten stehen darin),
`warn` (nicht feststellbar), `fail`. **`skip` ist nicht `skipped`:** Letzteres steht im Register und heißt „verbucht, nichts
ausgeführt". Wer eine Anzeige ergänzt, ergänzt in `betrieb_updates.php` Filter **und** Plakette; fehlt eines, verschwindet
die Zeile oder erscheint als Fehler.

- **`zerstoert`** nennt, was verloren geht, und **`inhalt`** zählt es; steht etwas darin, hält die Migration an, bis jemand
  sie freigibt.
- **`vorbedingung`** lässt sich nicht freigeben, und `vorbedingung_weg` sagt, was zu tun ist.
- Eine angehaltene Migration hält die folgenden nicht auf, ein Fehler schon; dahinter steht „nicht mehr versucht".
- **DDL bestätigt eine offene Transaktion still.** Eine Migration muss sich nach jedem Schritt wiederholen lassen.

### 10.5 Status und Statistik

`betrieb_status.php` fragt, ob etwas zu tun ist, `betrieb_statistik.php`, was die Installation trägt. `status_lib.php` erhebt
einmal für Karten und Menüzähler; eine zweite Rechnung sagte früher oder später etwas anderes als die Seite.

| Ton | heißt |
|---|---|
| blau | in Ordnung |
| orange | arbeitet, braucht Aufmerksamkeit |
| rot | arbeitet nicht, oder es geht etwas verloren |
| neutral | nicht eingerichtet, oder eine bloße Zahl |

- Die **Testmail** wird verarbeitet, bevor die Karten erheben, und nur mit eingerichtetem SMTP versucht; sonst machte ein
  Klick aus „nicht eingerichtet" einen Fehler.
- **„Adresse der Anlage"** vergleicht `app.base_url` mit dem Host der Anfrage. Ein Proxy, der ihn umschreibt, färbt sie zu
  Unrecht orange.
- Die Karte zur `config.php` zeigt eine feste Liste; Geheimnisse erscheinen nur als „gesetzt" oder „leer".
- **Der freie Webspace ist eine Angabe** (`webspace_gb`), denn `disk_free_space()` nennt auf geteiltem Hosting den Datenträger
  des Hosters. Gemessen wird nachts im Aufräumjob, nicht beim Aufruf.

Die Statistik zählt ohne Demo-Konto und ohne Papierkorb, nach dem **Beginn** des Einsatzes und mit Ober- und Untergrenze; die
Statistik der NutzerIn zählt nach Diensttag, die Summen können deshalb abweichen. Wear-OS-Uhren fehlen unter Geräte, weil
sie nicht koppeln. Den Hersteller leitet die Seite aus der Geräteart ab. Die CSV-Datei hat Semikolon und BOM, sonst liest
Excel sie falsch.

### 10.6 Protokoll

`protokoll_ereignisse` hält **Betriebsereignisse**: Konten, Rollen, Wartung, Backups, Fehler. **Es ist kein Zugriffsprotokoll**;
wer welchen Einsatz ansah, steht nirgends. Wer das ändert, ändert eine Zusage.

| Reiter | liest aus | Frist | sieht |
|---|---|---|---|
| Verwaltung | `protokoll_ereignisse` | 365 Tage, einstellbar | Support, Admin, BetreiberIn |
| E-Mail | dazu `mail_warteschlange`: Vorlage, Zustand, Zeit | 30 Tage | Support, Admin, BetreiberIn |
| Jobs, Sicherung | dazu `job_laeufe` | 30 Tage | Admin, BetreiberIn |
| Sicherheit | `sicherheit_ereignisse`, `csp_berichte` | 30 Tage | BetreiberIn |
| Ziele | dazu `sicherungsziel_dateien` (ohne Frist) | 30 Tage | BetreiberIn |
| System | `protokoll_ereignisse` | 30 Tage | BetreiberIn |

- **IP-Adressen stehen nur unter Sicherheit**, in einer eigenen Tabelle, damit ihre kürzere Frist nicht untergeht. Die
  E-Mail-Sicht zeigt weder Empfänger noch Fehlertext, denn eine offene Zeile trägt einen gültigen Link.
- **Kein Fremdschlüssel auf `users`:** Er löschte oder verhinderte den Eintrag „Konto gelöscht". Der Urheber ist `0`, wenn kein
  Mensch handelte.
- **Je Quelle eine Abfrage, kein `UNION`:** Die Tabellen können verschiedene Kollationen haben.
- **Scheitert das Schreiben,** läuft der Vorgang weiter; ein Zähler färbt die Statusseite rot. Nur ein Fehler, der die
  Transaktion schon beendet hat (1213, 2006, 2013), wird weitergeworfen.
- Eine Art ohne Eintrag in `PROTOKOLL_ARTEN` erscheint als ihr Schlüssel. Löschen können nur die Fristen.

#### Fehler

`system_melden()` nimmt eigene Worte und die Ursache und gibt eine Kennung zurück. Behandler aus `db.php` fangen alles
Übrige, auch Speicherende. Die Fehlerseite nennt nur die Kennung, das Protokoll Datei, Zeile und Klasse.

- Anfrage, Kopfzeilen und Sitzung kommen nicht hinein; in fremden Meldungen werden Werte, Adressen und IP ersetzt.
- `systemmeldung_lib.php` lädt nichts von selbst; der Einrichter hat noch keine Datenbank. Fällt sie aus, steht der Satz mit
  derselben Kennung im Fehlerprotokoll des Webspace. Eine Meldung während des Meldens geht immer dorthin, sonst liefe sie
  im Kreis.
- Was `@` unterdrückt, fragt die Stelle selbst ab. Je Anfrage zählt jede Stelle einmal, höchstens 20.
- In einer Transaktion wartet der Eintrag bis zum Ende der Anfrage.

#### Archiv

Der Job `protokoll_archiv` packt alle 7 Tage jeden Reiter als JSON-Zeilen, versiegelt mit dem Serverschlüssel, nach
`sicherungen/protokoll/` (Format: `Backup-Format.md` 7). IP-Adressen und Merkmale bleiben draußen, Adressen im Text der
Verwaltung bleiben drin. Ohne Serverschlüssel entsteht kein Archiv. Die Kennung des Schlüssels steht im Namen, daran
erkennt die Seite eines von einem anderen Schlüssel.

### 10.7 Health-Endpunkt

`GET api/health.php` mit der Kopfzeile `X-Health-Token`; `?token=` geht auch, steht dann aber im Zugriffslog des Hosters.
Erzeugt wird der Token unter Betrieb → Hintergrundjobs; ohne ihn ist der Endpunkt aus, und die Antwort verrät das nicht.

| Lage | Antwort |
|---|---|
| in Ordnung | 200, `ok: true` |
| Datenbank fort, Migration offen | 503, `ok: false` |
| Token fehlt oder falsch | 403 `token` |
| mehr als 60 je Minute | 429 |
| Wartung oder Überlast | 503 `maintenance` oder `ausgelastet`, vor der Token-Prüfung |

Felder: `web_version`, `db`, `migration_ausstehend`, `jobs_alter_s`, `system_24h`, `protokoll_fehler`, `speicher_pct`; keine
Konten, keine Mengen. Was sich nicht feststellen lässt, ist `null`. Der Topf wächst nicht mit, sonst träfe er das eigene
Monitoring.

## 11. Oberfläche

Farben, Abstände und Bausteine beschreibt `Design.md`. Hier steht das Verhalten, das beim Ändern bricht.

### 11.1 Gerüst und Grundlagen

`ui_geruest_start()` gibt Kopfleiste, Leiste und Inhalt aus, `ui_geruest_ende()` schließt sie und lädt die Skripte des
Gerüsts. Unter 1024 px liegt **dieselbe** Leiste als Schublade über dem Inhalt; der Unterschied ist nur CSS, und
`schublade.js` hängt an der Klasse, nicht am Inhalt. Welches Jahr und welcher Monat offen ist, bestimmt PHP.

- **Zwischenspeicher:** `asset($pfad)` hängt den Zeitstempel der Datei an, nicht die Version; sonst lüde jede Korrektur
  alles neu. Eine Datei ohne Zeitstempel bekommt `WEB_VERSION`.
- **Web-App:** `favicon_tags()` verweist auf Symbole und Manifest. Je Zeichen gibt es ein Manifest mit derselben
  Startadresse, deshalb bleibt eine installierte App beim Zeichenwechsel eine. **Einen Service Worker gibt es nicht:** Die
  Anwendung braucht das Netz, und ein Zwischenspeicher hielte alte Skripte und geschützte Seiten fest.
- **Anfragen** gehen über `EdApi.postJson()` und `.postForm()`. Beim Verlassen der Seite bricht `EdApi` ab, was noch
  läuft; ein eigener `fetch` nimmt `EdApi.signal()` mit. Ein Abbruch ist keine Fehlermeldung.
- **Fehler der JSON-Endpunkte** sind immer `{"error": …, "meldung": …}`, auch bei einer Ausnahme. Ein leerer 500er ließe
  die Seite stumm.
- **Rückfragen:** `data-confirm` zeigt einen Dialog im Seiteninhalt, weil sich native Dialoge dauerhaft unterdrücken
  lassen. Das Löschen ganzer Diensttage und Konten geht über eigene Zwischenseiten auf dem Server.
- **Ungespeichertes:** `data-dirty-track` merkt Änderungen; `data-cancel-form` fragt beim Abbrechen nur dann nach. Beide
  nutzen dasselbe Kennzeichen (`window.EdForms`).
- **Stylesheet, Abschnitt Grundformen:** nur Elementnamen. Seine Regeln schlagen mit (0,1,1) jede bloße Klasse; ein
  Kästchen blendet man über `input[type=checkbox].klasse` aus.

### 11.2 Karten

Jede Karte entsteht über `EdKarte.anlegen(el, {mitte, zoom, groesse, leaflet})` in `map_layers.js`. `mitte` und `zoom`
haben keine Vorgabe: Eine Karte am falschen Ort fiele niemandem auf. `setView()` läuft vor den Ebenen, sonst rechnet
Leaflet ihre Lage nicht aus.

- **Größe:** Leaflet misst seinen Behälter einmal. `attachBaseLayers()` zieht per `ResizeObserver` nach, sonst bleibt die
  Karte beim Wachsen halb leer.
- **Vollbild:** die Browserschnittstelle, auf iOS Safari eine Überlagerung (`.map-fs`).
- **Ebenen:** OpenStreetMap, OpenHikingMap, OpenTopoMap, Esri World Imagery. Übertragen wird nur der Ausschnitt. Esri
  erwartet `{z}/{y}/{x}`; vertauscht kommen falsche Kacheln ohne Fehler.
- **Zeichen und Spurfarben** liefert `EdGeo` (`geo.js`): Standort, Ziel, Einsatzort, Ring, Punkt, Pfeile. Farbe und Form
  stehen im Stylesheet, die **Maße an zwei Stellen**, im Token und als Zahl in `geo.js`, weil Leaflet sie für den Anker
  braucht. Wer eines ändert, ändert beide.
- Ein `<span>` ohne `display` nimmt weder Drehung noch Größe an; `getComputedStyle` meldet sie trotzdem.

### 11.3 Ortsfeld

Das Feld nimmt Adressen (Photon, Abschnitt 11.4) und vier Koordinatenschreibweisen (Dezimalgrad, Grad und Dezimalminuten, Grad,
Minuten und Sekunden, Plus-Code). `locparse.js` erkennt sie ohne Netz und bietet sie in derselben Vorschlagsliste an.

Bestätigte Koordinaten stehen als Chip unter dem Feld, die Werte in `#loclat` und `#loclon`. **Tippen leert sie nicht:**
Wer den Koordinaten einen Namen gibt, verlöre sie sonst beim ersten Buchstaben. Entfernt werden sie am Kreuz oder durch
einen anderen Vorschlag; solange sie stehen, laufen weder Erkennung noch Adresssuche.

Die Komponente besteht aus `ui_ortsfeld()` (Markup) und `EdOrtsfeld.init()` (Verhalten), verbunden über ein Präfix. Bei
`getrennteSuche: true` sucht erst der Knopf und der Treffer setzt nur Koordinaten, denn ein Standortname ist keine
Adresse. Vorschläge zeichnet überall `EdVorschlaege`. Der Pin öffnet „Meine Position" oder eine Karte mit Fadenkreuz
(`ortswahl.js`); eine Suche dort verschiebt nur den Ausschnitt, erst „Übernehmen" schreibt ins Formular.

### 11.4 Adresssuche

`EdGeocoder` ist der einzige Zugang: 400 ms Wartezeit, mindestens drei Zeichen, höchstens sechs Treffer, überholte
Anfragen werden abgebrochen. Gefragt wird nur, wenn Installation **und** Konto sie erlauben (`geocoder_an()`); fehlen die
Werte auf der Seite, geht nichts hinaus. Der Dienst ist einstellbar, nur `https`, und `kopf_csp()` lässt genau ihn zu. Die
Werte kommen aus `ui_ortsfeld()` selbst, damit keine Seite sie vergisst.

### 11.5 Luftlinie

Ohne GPS-Aufzeichnung zeichnet `luftlinie.js` gestrichelt Abfahrtort, Einsatzort und Ziel. Fehlt der Einsatzort oder die
Koordinate der gewählten Quelle, entsteht keine Linie. Ihre Länge zählt in keiner Summe. `missions.start_src` speichert
nur die **Regel** (`base`, `prev_site`, `prev_dest`, `manual`); alles außer `base` löst der Browser auf.

### 11.6 Hinweise und Reiter

`ui_hinweise()` gibt die Streifen über dem Inhalt in fester Reihenfolge aus: Umgebung, Ankündigung, Demo, Datenschutz. Das
Etikett der Umgebung kommt aus `app.umgebung`, nie aus einer Ableitung. Eine Ankündigung, die jemand schließt, merkt sich
die Sitzung; eine neue erscheint wieder. Der Demo-Streifen lässt sich nicht schließen.

`ui_reiter()` wechselt auf dem Server, der Reiter steht in der Adresse; solche Seiten haben keine Unterpunkte in der Leiste.
`ui_krypto_bootstrap()` gibt die Skripte und Werte der Verschlüsselung aus, genau einmal je Seite: Ein zweites `crypto.js`
verwürfe das ganze zweite Skript.

**Passwortgüte** prüft nur der Browser (`pwquality.js`), der Server sieht kein Passwort.

### 11.7 Menü des Einstellungsbereichs

`ui_einstellungen_punkte()` ist die eine Quelle für Leiste und Übersicht, samt Rollenfrage. PHP zeichnet die Vorgabe, welche
Blöcke offen stehen; `menue.js` legt darüber, was in dieser Sitzung geändert wurde. Die Unterpunkte entstehen im Browser
aus den Karten der Seite und brauchen dafür eine `id` mit `k-`. Seiten mit Reitern bekommen keine. Die Menüzähler liegen 60
Sekunden in `app_state`; `status_lib.php` wird erst hinter der Rollenprüfung geladen, weil der Einrichter `ui.php` ohne
Datenbank braucht.

### 11.8 Handbücher als Seiten

`hilfe.php`, `betreiberhandbuch.php` und `ueber.php` zeigen die Markdown-Dateien aus `docs/`; `doku_pfad()` sucht erst dort,
dann in `server/doku/`, wohin die Kette sie kopiert. **Bilder holt der Browser,** und der sieht `docs/` nicht: Wer selbst
hochlädt, kopiert `docs/bilder/` nach `server/doku/bilder/`.

`DokuMarkdown` lässt kein rohes HTML und nur **relative** Bilder zu; Parsedown prüft auch im sicheren Modus nur das Schema,
nicht die Herkunft. Jede Überschrift bekommt eine Sprungmarke. **Eine gedruckte Marke gilt für immer:** Was auf einem Blatt
steht, hält `DOKU_WEITERE_MARKEN`, und `tools/quelltext/anker.php` prüft es.

### 11.9 Farben und Dark Mode

Die Farbwerte kommen aus dem Branding-Repo. Abschnitt 2 von `style.css` trägt dessen Farbtoken wörtlich, mit Commit und
Prüfsumme; darunter stehen die **Rollen** der Anwendung (`--text`, `--aktion` …). Regeln benutzen nur Rollen, Leitwerte nur,
wo die Marke gemeint ist. Wer die Farben nachzieht, ersetzt beide Blöcke (hell und dunkel) samt Prüfsumme und rechnet
`tools/screenshots/kontrast.py`.

Der Dark Mode ist eine zweite Zuordnung derselben Rollen. Das Attribut `data-theme` setzt der Server, damit nichts
aufblitzt; ohne Anmeldung gilt das Gerät. Der Umschalter in der Kopfleiste gilt bis zur Abmeldung, die Einstellung am Konto
dauerhaft. Hell bleiben Karte, Kopfleiste, Druckblätter und jeder Ausdruck.

### 11.10 Der Feldkatalog

Zusatzfelder stehen in `mission_fields.php`; Formular, Speichern, API, Anzeige, Export und Backup ziehen nach. Der
Dateikopf erklärt alle Schlüssel. Die Reihenfolge dort ist die im Formular, in der Tabelle und im Export.

| Schlüssel | Wirkung |
|---|---|
| `store => 'pat'` | liegt im `pat_blob`, keine Spalte (`mf_ist_spalte()`) |
| `role_gate`, `cap_gate`, `kind_gate` | zeigen oder **verstecken** |
| `show_if` | ausgeschlossenes Unterfeld, wird **geleert** |
| `gruppe`, `nebeneinander`, `einzug`, `darstellung` | Platz und Form im Formular; ohne Gruppe unter „Weitere Angaben" |
| `options`, `options_src`, `suggest_src` | feste Werte (Liste oder Wert und Beschriftung), Stammdaten, Vorschläge |
| `day_col`, `tag`, `such_label` | Tabelle, Plakette, Suchfeld |
| `vorbelegt_bei` | setzt einen Haken beim Nachtragen, solange ihn niemand angefasst hat |

`mf_missions_register()` führt jede Spalte von `missions` einmal und sagt je Zweck (Export, Backup, Import, Suche …), ob
und an welcher Stelle sie vorkommt; fehlt sie, steht der Grund in `mf_missions_gruende()`. `mf_spalten($zweck)` liefert die
Liste, `mf_spalten_sql()` den SQL-Text. Die Reihenfolge ist Teil des CSV-Formats.

### 11.11 Was Speichern leert und was es behält

- **Versteckt durch ein Tor:** Das Feld kommt am Dienst nicht vor, sein Inhalt bleibt gültig. Gefragt wird immer der
  eingefrorene Stand des Diensttags.
- **Ausgeschlossen durch `show_if`:** Transport „Ambulant" mit Zielklinik wäre ein Widerspruch; der Wert wird vor den Augen
  der Person geleert.
- „Belegt" heißt bei einem Haken: gesetzt. Sonst wäre jeder gespeicherte Haken belegt und kein Tor griffe.
- Beim Nachtragen gehört eine Phase vor Dienstbeginn zum Folgetag. Verglichen werden Minuten, nicht Text.
- Der Abfahrtort steht nur im Formular, wenn weniger als zwei GPS-Punkte da sind.

### 11.12 Gemeinsame Prüfschicht

Formular, Import, Gerät und Backup prüfen mit denselben Funktionen aus `validate_lib.php`: Bereiche, Längen, Formate,
Mengen, echte Kalendertage. An einem verschlossenen Wert prüft sie Form und Größe; den Inhalt prüfen das Gerät beim
Erzeugen und der Browser beim Öffnen.

### 11.13 Eine Stelle je Sache

Für diese Dinge gibt es genau einen Weg. `tools/zaehlung/register.php` zählt jeden daneben und hält Stufe 1 an.

| Sache | Weg |
|---|---|
| Konfiguration, Sitzung | `konfig()`, `sitzung_starten()` |
| Eingang und Antwort eines Endpunkts | `api_methode()`, `api_rumpf()`, `json_out()` |
| Formularfeld lesen | `post_text()`, `get_text()`, `post_datum()`, `get_datum()` |
| Schema fragen, Transaktion | `db_hat_…()`, `db_spalte_…()`, `db_transaktion()` |
| `app_state` | `app_state_lesen()`, `app_state_setzen()`, `app_state_einmalig()` |
| Einsatz laden, Kindtabellen schreiben | `einsatz_laden()`, `einsatz_…_ersetzen()` |
| Zahl, Größe, Datum, Zeit | `format_lib.php`, im Browser `EdFormat` |
| Anfrage und Meldung im Browser | `EdApi`, `EdHtml.meldung()` |
| Meldung über eine Umleitung | `flash_setzen()`, `flash_holen()`; **kein Geheimnis hinein**, es läge in der Sitzungsdatei |
| ZIP, Liste mit Suche und Reitern | `zip_lib.php`, `ui_listenkopf()`, `ui_listenfuss()`, `ui_reiter()` |
| Fehler melden | `system_melden()`, ohne Datenbank `system_rueckfall()` |

Das Register ist eine Liste, kein Spürsinn: Es sieht nur, wofür jemand eine Zeile angelegt hat. Wer zusammenführt, zählt am
Ende einmal unabhängig nach. Steht eine Decke über null, steht der Grund daneben.

Was an diesen Bausteinen leicht übersehen wird:

- **`db_transaktion()`** öffnet in einer fremden Transaktion keine eigene und bestätigt dann auch nichts.
- **`TIMESTAMP` rechnet MySQL nach UTC um, `DATETIME` nicht.** Die Verbindung steht fest auf UTC.
- **`EdApi`** wirft nie. `ok` heißt „angekommen", nicht „fachlich gelungen". Eine Meldung, die das Verlassen der Seite
  überleben muss, braucht `{ueberdauert: true}`.
- **`ui_meldung_markup()` und `EdHtml.meldung()`** maskieren ihren Text; ein Tag darin erscheint als Text.
- **`json_fehler()`** schreibt den vollen Text ins Protokoll und gibt nach außen nur eine Kennung.
- **Die Rundenzahl der Ableitung** ist überall Pflichtparameter; ein Vorgabewert fiele erst bei der nächsten Anhebung auf.
- **`AUTH_VERGLEICHSWERT`** muss zur Rundenzahl von `PASSWORD_DEFAULT` passen, sonst verrät die Dauer wieder das Konto;
  `login.php` prüft es.
- **`ui.php` lädt auf oberster Ebene nichts,** weil der Einrichter sie vor der `config.php` braucht.
- **Zahlen als Feldschlüssel** werden in PHP zu Ganzzahlen; `e()` bricht dann ab. Jahr und Monat als Text führen.

## 12. Schutz der Endpunkte

### 12.1 Gleiche Antwort, gleiche Dauer

Ob es ein Konto oder Gerät gibt, darf weder der Wortlaut noch die Dauer verraten:

| Endpunkt | Womit die Dauer angeglichen ist |
|---|---|
| `login.php` | Prüfung gegen `AUTH_VERGLEICHSWERT`, dazu `rate_gleiche_dauer()` |
| `ingest.php` | Vergleich gegen `GERAET_VERGLEICHSWERT` |
| `reset_request.php` | Antwort geht vor dem Mailversand hinaus (`antwort_abschliessen()`), mindestens 0,5 s |
| `auth_salt.php` | mindestens 50 ms; eine unbekannte Adresse bekommt ein festes, gerechnetes Salz |

`antwort_abschliessen()` nutzt PHP-FPM oder LiteSpeed. Ohne beide kündigt der Server nur das Ende an, und ein
vorgelagerter Server kann puffern; welcher Weg greift, zeigt Betrieb → Status, Karte E-Mail.

### 12.2 Ausgabe ins Skript

Werte in einem `<script>`-Block gehen über `json_js()`, nicht über `json_encode()`. Ein `<!--<script>` im Wert ließe den
Parser das nächste echte `</script>` übergehen, und der ganze Block verschwände ohne Meldung. In API-Antworten und
Dateiformate gehört der Baustein nicht, dort hängen Prüfsummen an den Bytes.

### 12.3 Eingang und Antwort der JSON-Endpunkte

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

### 12.4 Was der Webserver sperrt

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

### 12.5 Kopfzeilen und CSP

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

### 12.6 Ratenschutz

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
(Abschnitt 12.1). **Wer gesperrt ist, wartet nicht:** Jede wartende Anfrage hält einen PHP-Prozess, und die Bremse wäre sonst
selbst die Überlast.

**Die Sicherheitsseite** (`betrieb_sicherheit.php`) zeigt Sperren, Verlangsamung, abgewiesene Geräte und die Ereignisse der
letzten 30 Tage; aufheben ist ihre einzige Handlung. Sperrereignisse schreiben nur Töpfe mit Leiter, und die Karte sagt
das, sonst läse sich eine kurze Liste als Entwarnung. Die Mail dazu lässt sich abschalten, das Protokoll nicht.

### 12.7 Mengenbremse der Geräte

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

### 12.8 Ausgelastet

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

### 12.9 Rechtstexte ausgeben

`rt_html()` in `rechtstexte_lib.php` ist die einzige Stelle, an der aus einer Eingabe HTML wird: erst säubern (auch
Steuerzeichen für die Schreibrichtung, mit denen ein Link etwas anderes zeigt als sein Ziel), dann den **ganzen** Text
maskieren, erst danach Struktur erkennen. Heraus kommen nur `h2 h3 p br ul ol li a` mit `href`, und Ziele nur von einer
Positivliste; ein abgelehntes bleibt als Text stehen. Nachweis: `tools/proben/rechtstexte/`.

- **Die Vorschau rendert auf dem Server** (`api/rechtstext_vorschau.php`). Ein zweiter Renderer im Browser läse eines
  Tages anders als der öffentliche.
- **Die öffentlichen Seiten laden `auth_guard.php` nicht,** der leitete auf die Anmeldung um. Sie nehmen eine vorhandene
  Sitzung an (`sitzung_starten('lesend')`), legen keine an und lesen die Rolle aus der Datenbank.
- Eine Historie der Texte gibt es nicht; mitgeliefert wird keiner.

## 13. Plattform und Name der Installation

`plattform_pruefen()` ist die eine Liste dessen, was eine Installation braucht. `install.php` fragt sie vor der Einrichtung, die
Statusseite im Betrieb, weil ein Hoster Fassung und Grenzen jederzeit ändert.

| Stufe | Wirkung | Punkte |
|---|---|---|
| **Muss** | hält die Einrichtung an, Status rot | PHP ab 8.2 mit `pdo_mysql`, `openssl`, `mbstring`, `zip`, `zlib`; `memory_limit` 64 MB, Laufzeit 30 s, Upload 2 MB; Schreibrechte; Platz für ein Komplett-Backup; HTTPS; MySQL ab 8.0 oder MariaDB ab 10.6 mit InnoDB und `utf8mb4`; 10 Verbindungen; Kontingent der Datenbank; SMTP; Sitzungsablage |
| **Empfohlen** | Hinweis, färbt nichts | PHP ab 8.3, OPcache, gepflegte Datenbankfassung, 50 Verbindungen, `config.php` beschreibbar, eigene Sitzungsablage |

- Jeder Punkt antwortet mit erfüllt, nicht erfüllt oder **nicht feststellbar**; nur „nicht erfüllt" hält an.
- **Schreibrechte misst eine Probedatei**, weil `is_writable()` bei ACLs und `open_basedir` irrt.
- Für Versionen gilt: vom Hersteller noch gepflegt. Die Zahlen stehen als Konstanten in `plattform_lib.php`, die PHP-Grenze
  in `php_mindest.php`.
- **`install.php` muss auf PHP 7.4 lesbar bleiben,** sonst sieht eine zu alte Fassung einen Parse Error statt der Erklärung;
  `tools/quelltext/` zählt es nach.
- Webspace und Datenbankkontingent sind Angaben der BetreiberIn, kein Hoster macht sie abfragbar. Gewarnt wird bei 70 und 90 %.

### 13.1 Sitzungsablage

Die Anwendung legt ihre Sitzungen in `server/.sitzungen/` ab (0700). Geprüft wird der **wirksame** Pfad, nicht der gewünschte;
rot wird er, sobald andere ihn lesen können. `sitzung_ablage_stand()` benennt die Lage, `sitzung_ablage_satz()` hat je Lage
einen Satz.

**Ob der Pfad greift, zeigt nur das Zurücklesen:** Sperrt `open_basedir` ihn aus, gibt `session_save_path()` den alten Pfad
zurück, und das sieht aus wie Erfolg. Gibt der Hoster den Pfad vor, hilft eine `.user.ini` neben `index.php`
(Betreiberhandbuch). Kein Weg aus `sitzung_lib.php` oder `plattform_lib.php` darf `db.php` laden, der Zyklus bräche still.

### 13.2 Name und Adressen

`instanz_lib.php` ist die eine Stelle für den Namen: `instanz_kurz()` auf Seiten, `instanz_name()` in Mails. Gepflegt wird er
unter Verwaltung → Installation; ein leeres Feld folgt der Vorgabe. Die Datei lädt nichts, weil Einrichter, Wartungsseite und
HTTPS-Tor ohne Datenbank auskommen. Die Wartungsseite bekommt den Namen beim Einschalten in die Schalterdatei;
`wartung_daten()` liest nur bekannte Schlüssel. Zeilenumbrüche weist der Server ab, der Name geht in einen Mailbetreff.

- **Fest bleiben** die Urheberzeile im Fuß und `creator` in GPX-Dateien: Sie nennen die Software, nicht den Betrieb.
- `instanz_kontakt()` steht in jeder Mail; leer entfällt die Zeile. `betrieb_mail()` bekommt Betriebspost; leer geht sie an
  die Verwaltung, damit keine Warnung verschwindet. Ändern darf beide nur die BetreiberIn, und die alte Adresse erfährt es.
- **`app_url()`** baut jede Adresse; einen doppelten Schrägstrich gibt es so nicht.
- In den Apps ist `nadoku.gen-em.org` die Vorgabe der Serveradresse. Wer eine eigene Installation betreibt, baut eigene Apps.
  Der Paketname `org.genem.nadoku` bleibt, sonst bräche jede installierte App.

### 13.3 Logo der Installation

Drei Ebenen: `LOGO_STANDARD_VORGABE` im Code, `app_state.logo_standard` für die Installation, `users.logo_wahl` für ein Konto.
In der Sitzung steht die **Wahl**, nicht ihr Ergebnis; so wirkt ein neuer Standard sofort bei allen, die ihm folgen. Nur
„wechselnd" wird bei der Anmeldung ausgewürfelt. `logo_src()` bedient die Seiten ohne Sitzung; `app.logo_path` gewinnt nur
mit einer fremden Datei.

## 14. Uhr-App (Garmin)

Monkey C, Quelltext unter `watch/source/`. Layoutregeln für runde Displays: `Uhr-Layout_Regeln.md`.

| Datei | Aufgabe |
|---|---|
| `NAdokuApp.mc` | Einstieg, stellt nach einem Neustart alles wieder her |
| `Model.mc` | Dienst, Phasen, Einsätze, Segmente, gespeicherter Zustand |
| `Track.mc` | GPS, Strecke, Anstieg; Punkte in Teilen zu 200 im Flash |
| `Cpr.mc` | Reanimation: Takt, Zyklus von zwei Minuten, Ereignisse |
| `Uploader.mc` | Warteschlange, Senden, Umgang mit Absagen |
| `Huelle.mc`, `Huelle2.mc` | Verschließen, Gerätepaar, Vergleichswert, Selbsttest |
| `Pair.mc`, `PairView.mc` | Kopplung, Trennen |
| `Input.mc`, `DeviceProfile.mc` | Tasten und Gesten, je Geräteprofil |
| `Nav.mc`, `*View.mc` | Seiten: Uhr, Tempo, Statistik, Sync, Reanimation |
| `Ui.mc`, `Util.mc`, `Const.mc` | Geometrie, Farben, Vibration, Texte, Fassung |

**Drei Eigenheiten des Typprüfers:** Die Null-Prüfung greift nur bei lokalen Variablen, also den Wert erst holen, dann prüfen.
`Storage.getValue()` braucht eine Zusicherung mit der Form, die `save()` schrieb. Arrays brauchen einen Elementtyp, und lieber
keine Angabe als eine falsche. `method()` gibt es nur an Objekten, deshalb die kleinen Träger-Klassen (`TrackCb`, …).

### 14.1 Tasten und Gesten

**Fünf Tasten** (Fenix, Forerunner, Epix; mit Touch kommen Wischen und Tippen dazu):

| Eingabe | Hauptseiten | Reanimation läuft | Listen |
|---|---|---|---|
| UP / DOWN | Seite zurück / vor | Adrenalin / Defibrillation, auch lang | hoch / runter |
| START | – | Rhythmuskontrolle | wählen |
| START halten (1 s) | Schnellmenü; Sync-Seite: koppeln, trennen | Untermenü | – |
| BACK | App verlassen, mit Rückfrage | zur Uhrseite | schließen |
| START und zweite Taste | nichts (Tastensperre) | nichts | – |

Ohne laufende Reanimation blättern UP und DOWN auch auf deren Seite, und START beginnt sie.

**Drei Tasten mit Touch** (Venu 3s): Action wirkt wie START, Wischen blättert, Wischen nach rechts ist BACK. Halten geht mit
Action **und** Zurück, weil die Uhr den langen Druck auf Action abfangen könnte. Adrenalin und Defibrillation stehen im
Untermenü.

`touchEnabled` schaltet die Berührung ab. Connect IQ sagt nicht, ob ein Ereignis von Taste oder Bildschirm kam, deshalb
verwirft `Input` jedes, vor dem keine Taste gedrückt war. Die Dialoge des Systems erreicht das nicht.

### 14.2 Reanimation

Aus, laufend oder angehalten. Anhalten stoppt nur den Countdown, **nicht die Gesamtdauer**; übertragen wird es nicht, aber
gespeichert, damit ein Neustart nichts entscheidet. `buchen()` ist der eine Weg für Tasten und Menü und sperrt dieselbe
Ereignisart fünf Sekunden lang.

### 14.3 Senden und Absagen

| Antwort | Bedeutung | Was die Uhr tut |
|---|---|---|
| 401 mit Fehlerfeld | abgemeldet | hält an, behält alles 30 Tage |
| 403 mit Fehlerfeld | gesperrt | hält an, zeigt den Grund |
| 400 mit Fehlerfeld | **dieses** Paket taugt nicht | parkt es und sendet weiter |
| 429, 503, 507 | Server bremst oder ist voll | wartet eine feste Zeit |
| alles andere | Störung | später erneut |

- **Geparkt heißt übersprungen, nicht entfernt.** Entfernt wird nur über `verwerfen()`, das die Spur mitnimmt, sonst bliebe sie
  als Waise im Speicher. Im Rückstand zählen sie nicht, sonst ließe sich die Uhr nicht mehr trennen.
- **Quittiert wird höchstens, was gesendet wurde.** Ein Stück ohne Antwort geht genauso noch einmal hinaus.
- Gesendet wird nur verschlossen. Ohne Kontoschlüssel, Gerätepaar oder bestandenen Selbsttest sendet die Uhr nicht.
- Der Zähler der Einsatzhülle gehört zum Inhalt: Er steigt nur, wenn sich etwas geändert hat.
- Nach einem Trennen mit Rückstand bleibt der an das alte Konto gebunden. Im laufenden Dienst lässt sich nicht trennen.

Die Server-Adresse ist eine Einstellung in Garmin Connect; `http://` wird zu `https://`. Kennung und Schlüssel setzt allein die
Kopplung. **Die App-Kennung im `manifest.xml` wird nie gewechselt**, für die Uhr wäre das eine andere App.

### 14.4 Geräteprofile

`monkey.jungle` weist jedem Gerät Quell- und Ressourcenpfad **vollständig** zu. `$(<gerät>.sourcePath)` sammelt alle
`source*`-Ordner ein, und der Bau scheitert an `Redefinition of 'HAS_UP_DOWN'`. `resources-icon<N>` hält nur das
Launcher-Symbol, `resources-marke<K>` nur die Bildmarke; beide Größen laufen nicht miteinander. Bilder erzeugt
`tools/erzeugen/uhr-bilder.sh`, die Zeilen `tools/uhr-pruefstand/geraeteklassen.py --bloecke`.

Bevor ein Gerät ins Manifest kommt, misst `tools/uhr-pruefstand/eingabe-probe/`, welche Tasten ankommen; Datenblätter sagen es
nicht. Ergebnisse stehen in `tools/uhr-pruefstand/geraete.md`.

### 14.5 Bauen und prüfen ohne Arbeitsplatz

`tools/uhr-pruefstand/pruefstand.sh` richtet SDK und Simulator auf einem Linux-Rechner ein (Anleitung dort). Gerätedateien und
Schriften gehören Garmin und kommen aus einer eigenen Ablage (`CIQ_GERAETE_URL`); ihre Prüfsummen stehen in
`geraetedateien.sha256` im Repository, nicht neben den Archiven. Wer sie neu packt, trägt die Summen im selben Commit ein.

- Der Simulator behält Einstellungen und Speicher über einen neuen Bau hinweg; `einstellungen-leeren` und `speicher-leeren`
  räumen sie.
- Über blankes HTTP meldet er einen Fehler, obwohl der Server die Anfrage **ausgeführt** hat. Nötig ist HTTPS mit eigener CA
  (`lokal_starten.sh`).
- `rundlauf/` koppelt, sendet und öffnet das Ergebnis mit dem Demo-Schlüssel. Echte Uhr, GPS und Zeiten ersetzt er nicht.

## 15. Android-Apps

Kotlin und Compose. Bau, Entscheidungen und Prüfungen: `android/LIESMICH.md`.

| Modul | läuft auf | Besonderheit |
|---|---|---|
| `android/handy/` | Telefon | koppelt, zeichnet auf, sendet, hält die Zugangsdaten |
| `android/uhr/` | Wear OS | bedient, **ohne** Serveradresse und Schlüssel |
| `android/gemeinsam/` | beide | Nachrichten, Phasen, Farben, Bildmarke |

- **Eine verlorene Uhr gibt keinen Zugang preis.** Ihre Meldung trägt genau `uhr, nr, art, zeit, phase, einsatz_ref`; ein
  Prüffall zählt die Felder nach. Sie verlangt keine Berechtigung.
- Beide Module haben dieselbe `applicationId` und **müssen mit demselben Schlüssel signiert sein**, sonst stellt Wear nicht zu.
- Der Geräteschlüssel folgt keiner Umleitung, und Klartext ist im Release doppelt verboten. Certificate Pinning gibt es
  bewusst nicht, WebView auch nicht.
- Das Handy verlangt weder Standort im Hintergrund noch die Ausnahme vom Stromsparen.
- Farben kommen als Rollen aus `rollen.xml`; `android/werkzeuge/farbabgleich.py` hält sie gegen das Web.

### 15.1 Zwischen Uhr und Handy

Drei Pfade über den Wear Data Layer: `/nadoku/ereignis` zum Handy, `/nadoku/quittung` und `/nadoku/stand` zurück. Gesendet
wird nur über die Schnittstelle `Nachrichtenweg`; den Empfang stellt das System den zwei Horchern zu.

- **Gegen doppelte Zustellung:** fortlaufende Nummern, quittiert bis zur höchsten **lückenlosen**, und dazu die Kennung des
  Einsatzes, falls die Nummern neu beginnen.
- **Gegen fremde Absender:** Paket und Signatur prüft Wear, den verbundenen Knoten die App. Die Zeit darf höchstens fünf
  Minuten in der Zukunft und vor dem Dienst liegen, ohne laufenden Dienst höchstens zwölf Stunden zurück; außerhalb wird
  quittiert und nichts getan.
- Ist das Handy nicht gekoppelt, beginnt die Uhr keinen Dienst.
- Die Hauptansicht liest den Puffer nur nach Änderungen, nicht im Sekundentakt.

### 15.2 Ortung

`Ortungswaechter` ist eine Zustandsmaschine ohne Android-Bezug und damit auf der JVM prüfbar.

| Zustand | Bedingung |
|---|---|
| `FREIGABE_FEHLT`, `STANDORT_AUS` | keine Berechtigung, GPS aus |
| `SUCHT` | noch kein Fund, höchstens 120 s |
| `KEIN_SIGNAL` | kein Fund seit 120 s, nach einem Fund seit 60 s |
| `UNGENAU` | seit 60 s keiner unter 100 m |
| `OK` | brauchbarer Fund in den letzten 60 s |

- „Brauchbar" ist dieselbe Schwelle, nach der aufgezeichnet wird; sonst zeigte die Anzeige etwas anderes als der Puffer.
- Gemessen wird mit `elapsedRealtime()`, weil Wanduhr und GPS-Zeit springen.
- Warnungen haben einen eigenen Kanal; die Dauermeldung ist stumm. Nach 26 Stunden Dienst erinnert die App einmal.
- Ohne Standort beginnt am Handy kein Dienst. Von der Uhr aus schon, denn dort kann niemand gefragt werden; sie warnt.
- Sendetakt und Wächtertakt teilen einen `Handler` mit getrennten Token, sonst löscht der eine den anderen.

### 15.3 Senden und Nachsenden

Derselbe Vertrag wie bei der Garmin-Uhr; der Server unterscheidet die Geräte beim Upload nicht. Alle Anlässe (Takt von 15
Minuten, Phase, Abschluss, Netz wieder da, Knopf) gehen durch **einen** Ausführer, damit nie zwei Läufe zugleich und kein
älteres Paket nach einem abschließenden ankommt.

- **Dienstende:** Der Vordergrunddienst bleibt stehen, bis der Sendelauf zurück ist, sonst räumt Android ihn ab. Was liegen
  bleibt, holt `NachsendeDienst` (`JobScheduler`); wann er geplant wird, entscheidet allein `Nachsenden.planen()`.
- **Abgewiesene Pakete** (400) bleiben sichtbar, lassen sich verwerfen und werden nach 30 Tagen geräumt.
- **Abgemeldet** (401, 403) heißt: 30 Tage aufheben, dann löschen; vorher geht noch ein Versuch hinaus.
- Endgültig gilt eine Absage nur mit dem Fehlerfeld des Vertrags; dieselbe Zahl ohne es ist eine Störung.
- **Bestätigt wird nur, was gesendet wurde:** Ändert sich ein Paket während der Anfrage, bleibt es offen.
- **Daten eines Kontos gehen nie an ein anderes.** Der Puffer ist bis zum Senden Klartext. Beim Trennen wird ein Rückstand an
  den bisherigen Kontoschlüssel gebunden, und was eine neue Kopplung vorfindet, gilt als fremd. Im Dienst trennt die App
  nicht.

**Schlüssel:** Das Gerätepaar liegt im Android Keystore, nicht exportierbar. Ohne Paar oder ohne Kontoschlüssel sendet die App
nichts. Der Zähler der Einsatzhülle entsteht in derselben Transaktion wie die Änderung.

**Der Stand zur Uhr** geht bei jedem Wechsel der Ortung über einen eigenen Ausführer, damit ein Upload ihn nicht aufhält.
Verlorene Meldungen werden nicht nachgeliefert, der nächste Wechsel trägt den gültigen Stand.

### 15.4 Prüfen ohne Gerät

JUnit und Robolectric, Bilder im NATIVE-Modus, dazu instrumentierte Prüffälle im Emulator am Gradle-Lauf vorbei (`adb shell am
instrument`). Nicht prüfbar ist die **Zustellung** zwischen echter Uhr und echtem Handy: Zwei Emulatoren zu koppeln verlangt
eine App aus dem Play Store. Einzelheiten: `android/LIESMICH.md`.

## 16. Auslieferungskette

| Auslöser | Ziel | Davor |
|---|---|---|
| Push auf `main` | Staging, danach Stufe 2 | Stufe 1 |
| Handlauf auf `hotfix/*` | Staging, danach Stufe 2 | Stufe 1 |
| Tag `web-vX.Y.Z` | Produktiv | Stufe 1 und grüner Staging-Lauf, Freigabe, Backup-Tor |
| Tag `android-vX.Y.Z`, `uhr-vX.Y.Z` | Abschnitt 16.10 | App-Tor, Freigabe |

| Datei unter `.github/workflows/` | Aufgabe |
|---|---|
| `pruefung.yml` | Stufe 1: jeder Pull Request, jeder Push auf `main` |
| `auslieferung.yml` | **wann** ausgeliefert wird: Auslöser, Jobs, Freigabe |
| `ausliefern-lauf.yml` | **was** dabei geschieht: die Schrittfolge, einmal für beide Umgebungen |
| `integritaet.yml` | die Wache |

**Der Tag ist die Fassung** und muss zu `WEB_VERSION` passen. Zurück geht es mit einem Lauf auf dem vorigen Tag.

**Ohne GitHub** geht es genauso: Dateien hochladen, `update.php` aufrufen. Die Anwendung weiß nicht, wie sie auf den Server
kam. Einrichten der eigenen Kette: `Installation.md` 7.

### 16.1 Ablauf einer Auslieferung

1. Adresse, Zielpfad und Zustandsdatei bestimmen; fehlt ein Wert, ist der Lauf rot, bevor er den Server berührt.
2. Zugangsdaten vorhanden? Nur Produktiv: Tag gegen Fassung, grüne Läufe, `PRODUKTION_URL` gegen `WACHE_BASIS`.
3. **Zielprobe** (`zielprobe.py`): eine Datei per FTPS hinauf, über HTTPS zurück, löschen. So fällt auf, wenn FTP-Konto und
   Adresse zwei Orte meinen.
4. **Backup-Tor** (`tor.py`): stößt ein Komplett-Backup an und wartet, bis ein Stand da ist, der **jünger als der Lauf** ist.
5. Handbücher nach `server/doku/` kopieren, Zustandsdatei bereitstellen.
6. **Wartung an**, gleich danach der FTPS-Abgleich.
7. Produktiv: Meldet die Anlage wirklich die neue Fassung? Wenn nicht, bleibt die Wartung an.
8. Steht ein Update der Datenbank aus, bleibt die Wartung an, und der Lauf sagt es; sonst geht sie aus.

Die Regel dahinter: **Was scheitern kann, ohne den Server zu verändern, steht vor der Wartung.** Scheitert etwas, nennt der
letzte Schritt Wartung und Fassung der Anlage, oder `unbekannt`.

- **Nicht über `A && B || C` in einem Ausdruck** zwischen den Umgebungen wählen: Ist `B` leer, gilt still `C`, und ein
  Produktivlauf misst Staging. Es steht ein `case`, der abbricht.
- **Je Umgebung läuft einer, abgebrochen wird keiner.** Ein halber Abgleich ließe die Wartung an. Es wartet höchstens ein
  Lauf; ein dritter verdrängt ihn.
- **Ein Wert der Umgebung darf auf keiner Ebene darüber denselben Namen tragen.** GitHub nähme sonst still den oberen, und
  die Prüfung „ist er da?" ginge immer auf. Stufe 1 misst es.

### 16.2 Was nur auf dem Server liegt

Ausgenommen vom Abgleich sind **sieben Pfade**: `config.php`, `install.lock`, `install.php`, `sicherungen/`, `apk/`,
`.sitzungen/`, `.zustand/`. Die Liste steht einmal, im FTPS-Schritt; alle außer `install.php` stehen auch in `.gitignore`.
`tools/kettenaufrufe/` hält sie fest. Ordner stehen zweimal darin (`apk/**` und `apk/`), weil die Aktion Dateien und
Verzeichnisse getrennt prüft. `install.php` kommt für eine leere Anlage einmal von Hand hinauf.

### 16.3 Die Zustandsdatei

Die FTPS-Aktion vergleicht das Repositorium mit **ihrer eigenen Datei** (`FTP_STATE_PFAD`), nie mit dem Server. Daraus folgt:

- **Fehlt sie, liefert die Kette gar nicht aus.** Der Server schließt die Datenverbindung, die Aktion deutet das als erste
  Auslieferung und bricht später an einer anderen Stelle mit `ECONNRESET` ab. `zustand.py` legt deshalb vor jedem
  Abgleich eine leere an, wenn keine da ist, und fasst eine vorhandene nie an.
- **Eine von Hand gelöschte Datei kommt nicht zurück.** Leg sie per FTPS im ausgelieferten Stand wieder hin. Die
  Zustandsdatei zu löschen hilft auch, überträgt aber alles neu, bei eingeschalteter Wartung.

### 16.4 Die Tore

**Stufe 1** liest den Prüfbericht des Commits gegen und fährt die billigen Riegel selbst; was genau, steht in
`Pruefablauf.md`. Ein Job hält daneben `schema.sql` und die Updates gegen MySQL und MariaDB. Der Zweigschutz kennt den
**Namen des Jobs** (`Stufe 1`), und `baumsuche.py` sucht denselben; ein umbenannter Job hängt beide ab.

**Stufe 2** misst auf Staging, was nur eine echte Anlage zeigt: ob sie antwortet, die gesperrten Pfade, ein Backup hin und
zurück, den Rückweg des Zweitfaktors. Sie braucht ein Prüfkonto.

**Das Tor der grünen Läufe** (`freigabe.py`) lässt einen Tag nur durch, wenn

- Stufe 1 auf **demselben Baum** grün war, gleich in welchem Lauf; ein übersprungener Job zählt nicht, und
- dieser Commit auf Staging grün war: per Push auf `main`, oder per Handlauf auf `hotfix/*`, wenn er vom Zeiger `produktion`
  abstammt. Lässt sich die Abstammung nicht ermitteln, bleibt es zu.

**Läufer** tragen ein festes Abbild, nicht `ubuntu-latest`; ein Wechsel soll ein Commit sein und kein Datum. Das Python und Node
des Abbilds sind neuer als auf den Anlagen, ebenso PHP: `php -l` fängt Syntax nicht, die erst die neuere Fassung kennt. Wie
man das Abbild wechselt, steht in `Pruefablauf.md`.

### 16.5 Staging und Produktiv

Die beiden gehören auf **zwei Anlagen, die einander nicht lesen können**, am besten bei zwei Hostern. Im selben Webspace
könnte Staging die `config.php` von Produktiv lesen, an Freigabe und Backup-Tor vorbei. Der Preis: Zeitgrenzen, Speicher und
Verbindungszahl, die Stufe 2 misst, gelten für Staging und für sonst nichts. Der Gewinn: Ein Zuschnitt auf einen Hoster
fällt auf.

**Der Probelauf** (Handlauf mit `probelauf`) fährt gegen Produktiv Zugangsdaten, Adressvergleich, Zielprobe und den Abgleich als
Trockenlauf; ausgeliefert wird nichts. Hinterlassen wird höchstens die Zustandsdatei. Zwei Zusätze grenzen Fehler der
Verbindung ein: `probelauf_mengenprobe` viele Dateien über eine Verbindung, `probelauf_gespraech` den echten Abgleich samt
FTP-Dialog in den Ordner `.zielprobe-gespraech/`. Den räumst du danach von Hand weg.

### 16.6 Zeiger und Integritätswache

Der Zweig `produktion` zeigt auf den ausgelieferten Commit. Ihn bewegt **nur** der Job `zeiger`, erzwungen, damit er auch einem
Zurücksetzen folgt. Niemand entwickelt dort, und es gibt keinen Pull Request dorthin.

Die Wache (`integritaet.yml`, `tools/integritaetswache/`) hält täglich und nach jeder Auslieferung die Dateien unter `assets/`,
die Anmeldeseite und die gesperrten Pfade von Produktiv gegen diesen Zeiger. Gegen `main` verglichen wäre sie fast immer
rot. Fehlt der Zweig, ist sie rot und sagt, wie man ihn anlegt. Was bei Rot zu tun ist: `Betreiberhandbuch.md`.

**Sie hängt am Anzeigenamen „Auslieferung".** Wer den Lauf umbenennt, hängt sie ab, und zwar still.

### 16.7 Regeln für die Arbeitsläufe

`tools/kettenaufrufe/` hält sie in Stufe 1, samt jedem Schalter, mit dem ein Lauf ein Werkzeug ruft:

- Jede fremde Aktion hängt an einer 40-stelligen Commit-SHA, die Fassung als Kommentar daneben; jedes Abbild am Digest.
- Kein Eingang im Text eines Skripts. `inputs.*`, `github.event.*` und `github.head_ref` kommen über `env:`.
- Kein Geheimnis auf der Befehlszeile; jeder Prozess des Läufers liest sie.
- Der FTPS-Schritt trägt `security: strict`. Scheitert die Zertifikatsprüfung, wird der Name in `FTP_SERVER` berichtigt.
- Jeder Job hat `timeout-minutes`.
- Python- und Node-Pakete kommen mit Prüfsummen (`tools/kette/stufe2-*`).
- Das Protokoll eines öffentlichen Repositoriums liest jeder. `tor.py` druckt deshalb nur den Zeitstempel eines Backups, nicht
  seinen Namen.

### 16.8 GitHub einrichten

1. **Environments → `produktion` → Deployment branches and tags:** ein Eintrag vom Typ *Branch* (`main`), drei vom Typ **Tag**
   (`web-v*`, `android-v*`, `uhr-v*`). Steht darüber „0 tags allowed", sind es Zweigregeln, und kein Tag liefert aus.
2. **Required reviewers:** die BetreiberIn. „Prevent self-review" bleibt aus, solange es nur eine gibt.
3. **Rulesets** für die drei Tag-Muster, Ziel *Tag*, als `refs/tags/web-v*`; Anlegen, Ändern, Löschen und Force-Push gesperrt,
   Bypass nur die BetreiberIn. „does not target any resources" heißt: wirkungslos.
4. **Ruleset für `main`:** Pull Request, Pflichtprüfungen `Stufe 1` und die beiden `Schema gegen …`, „Require branches to be up to
   date". Nur so ist der Baum des Pull Requests der von `main`.
5. **Actions → General:** „Require actions to be pinned to a full-length commit SHA".

### 16.9 Hotfix

Wenn Produktiv repariert werden muss und `main` schon weiter ist:

1. **Schema vergleichen.** Hat `main` seit dem ausgelieferten Tag ein Update der Datenbank, setz Staging zurück: Die
   Zusammenfassung der Auslieferung nennt den Komplett-Stand, den der Job `Rückfallstand (Staging)` angelegt hat;
   einspielen unter Betrieb → Wiederherstellen. Aufbewahrt werden in der Vorgabe nur zwei.
2. **Vom Zeiger abzweigen:** `git fetch origin produktion && git switch -c hotfix/<name> origin/produktion`. Beheben,
   Korrekturnummer hochstufen, Prüfstand fahren, Bericht in den Commit.
3. **Handlauf** „Auslieferung" auf dem Zweig, alle Kästchen leer; dazu einen von `pruefung.yml`. Staging und Stufe 2 müssen
   grün sein.
4. **Tag setzen und freigeben.**
5. **Pull Request nach `main`;** dort bleibt die höhere Fassung.
6. **Staging zurück auf `main`** mit einem Handlauf, danach Betrieb → Updates.

| Meldung | Ursache |
|---|---|
| „stammt NICHT vom Zeiger `produktion` ab" | von `main` abgezweigt, oder der Zeiger ist weitergerückt: neu abzweigen |
| „Abstammung: nein (… nicht ermittelt)" | der Zweig `produktion` fehlt |
| „Kein Prüfbericht in der Nachricht" | Prüfstand fahren, Commit mit Bericht darüber |

Scheitert der Rückfallstand, wird trotzdem ausgeliefert. Sonst sperrte eine kranke Testanlage die Reparatur der echten.

### 16.10 Die Apps

| Tag | Was geschieht |
|---|---|
| `android-vX.Y.Z` | App-Tor, Bau **ohne** Geheimnisse, Pflichtfreigabe, Signatur auf frischem Läufer ohne Gradle, Ablage nach `server/apk/` |
| `uhr-vX.Y.Z` | App-Tor, Store-Paket `.iq` als Artefakt des Laufs; in den Store lädt es die BetreiberIn |

- **App-Tor:** grüne Stufe 1 auf demselben Baum, und der Commit liegt auf `main`. Der Tag muss zur Fassung passen.
- **Bau und Signatur sind zwei Jobs,** weil fremder Build-Code die Umgebung seines Schritts liest und ein
  Hintergrundprozess auch die des nächsten.
- **Geprüft wird nach dem Signieren** (`tools/kette/appbau.sh`): genau ein Zertifikat, das erwartete, beide Apps gleich
  signiert (der Data Layer verlangt es), Paketname und Fassung.
- **Ablage** (`apkablage.py`): hochladen als `.teil`, zurückholen, vergleichen, umbenennen und erst dann die ältere
  Fassung löschen. Je Gerät bleibt nur die neueste.
- Ein Probelauf (`app_probelauf`) baut und signiert, legt aber nichts ab.
- Der App-Signaturschlüssel lässt sich nicht zurücksetzen. Er liegt nur in der Umgebung `produktion`.

## 17. Entwickeln

Was BetreiberInnen tun, steht im [Betreiberhandbuch](Betreiberhandbuch.md). Regeln der Zusammenarbeit: `CLAUDE.md`. Prüfen:
`Pruefablauf.md`. Offene Punkte: `Backlog.md`, erledigte: `Backlog-Erledigt.md`.

### 17.1 Ein Feld für Einsätze ergänzen

1. Update in `migrationen_katalog()` (`migration_lib.php`) mit `ALTER TABLE missions ADD COLUMN …`, dieselbe Kennung in die
   `skipped`-Liste von `schema.sql`.
2. Spalte ins `CREATE TABLE missions` von `schema.sql`. Fehlt sie dort, weichen neue und aktualisierte Anlagen ab.
3. Eintrag in `mission_fields.php` (Abschnitt 11.10). Formular, Speichern, API und Anzeige ziehen nach.

Ein verschlüsseltes Feld braucht weder Schritt 1 noch 2, dafür `'store' => 'pat'` (Abschnitt 5.5) und einen Anhebelauf für den
Altbestand. In der Leseansicht ordnen `RANG` und `KARTE_ZIEL` in `einsatz.php` die Zeilen. Eine Spaltenbreite hängt an der
Klasse `c-dc-<spalte>`, nie an `:nth-child`: Das zählt Spalten ab und rutscht beim Streichen still auf die falsche.

### 17.2 Ein Update, das Rechte einführt

Es muss **ohne diese Rechte ausführbar sein.** Verlangt Betrieb → Updates eine Rolle, die erst das Update anlegt, sperrt es alle
aus, und auf einfachem Webspace gibt es keine Kommandozeile. Wer einen Wächter vor eine Seite zieht, prüft den Zustand
**vor** dem Update mit. Der Notweg bleibt: die Anweisungen in der Reihenfolge des Katalogs im Datenbankwerkzeug ausführen,
neu anmelden, dann unter Betrieb → Updates „Ausstehende ausführen" drücken. Den Vermerk schreibt die Anwendung selbst.

### 17.3 Zeiteingaben

Uhrzeiten laufen über Textfelder der Klasse `zeitfeld` (`assets/zeitfeld.js`), nicht über `<input type="time">`: Dessen Anzeige
folgt dem Betriebssystem und zeigt dort „01:30 PM", auch auf einer deutschen Seite. Datumsfelder bleiben nativ. Geprüft
wird auf dem Server (`local_to_utc()`).

### 17.4 Fremdes nur aus dem eigenen Haus

Schriften liegen in `server/assets/fonts/`, Bibliotheken in `server/assets/vendor/`, Herkunft und SHA-256 im Dateikopf und in
`Lizenzen.md`. Ein neuer Schriftschnitt braucht die Datei und ein `@font-face` in `style.css`.

**Die Liste der Wegwerfdomains** (`server/wegwerfdomains.txt`) altert, ohne dass es auffällt. Vor jeder Auslieferung:

```
python3 tools/erzeugen/wegwerfdomains.py              # holen, prüfen, Unterschied zeigen
python3 tools/erzeugen/wegwerfdomains.py --schreiben
```

Das Werkzeug schreibt nicht, wenn eine bekannte Provider- oder Klinikdomain auf der Liste steht; die ÄrztIn dahinter käme nie
hinein und erführe nicht, warum. Dann wechselt man die Quelle. Danach Zahl und Datum in `Lizenzen.md` nachziehen.

**Neue Garmin-Modelle:** `tools/erzeugen/geraetemodelle.py` mit den Gerätedateien des SDK-Managers fahren und ausliefern. Der Job
`nachaufloesen` zieht bestehende Geräte nach; bis dahin steht dort die Teilenummer.

### 17.5 Demo-Bestand

Der Referenzbestand entsteht vollständig aus dem Repositorium. Die Reihenfolge steht in
`tools/referenzdatensatz/einspielen/LIESMICH.md`; sie zählt, denn eine Fixture aus einem halben Bestand sieht vollständig
aus. Danach:

1. `php tools/referenzdatensatz/fixture/erzeugen.php` schreibt `server/demo/fixture.json.gz`.
2. Ausliefern und unter Verwaltung → Installation, Karte „Demo-Konto", zurücksetzen.

Kennungen der Datensätze und Geräte sind nach einem Neuaufbau andere, das ist richtig so.

**Viele Daten:** `tools/messstand/messen.py --frisch` legt ein Konto mit 5000 Einsätzen an und misst Suche, Tagesansicht und
Backup. Nie gegen eine Anlage mit echten Daten; das Werkzeug füllt nur Konten mit dem Präfix `messstand`.

### 17.6 Einrichter

`install.php` bricht vor der ersten Tabelle ab, wenn die Datenbank nicht leer ist: `CREATE` lässt sich in MySQL nicht
zurückrollen, und ein halbes Schema hielte jeden weiteren Versuch auf. Es gibt absichtlich keinen Schalter, der
Vorhandenes löscht; es wäre der einzige Weg, eine Datenbank ohne Anmeldung zu leeren.

Dass jemand Zugriff auf den Webspace hat, belegt eine **Nachweisdatei** (`nachweis_lib.php`): `install-nachweis-…` und
`wiederher-nachweis-…` legt die Seite an, und der Mensch tippt die Kennung ab. `zweitfaktor-notweg-…` nennt die Seite, und
der Mensch legt sie an. Die Kennung steht im Dateinamen, weil eine Datei mit festem Namen abrufbar wäre. Das erste Konto ist
die BetreiberIn und bekommt einen Link statt eines Passworts.
