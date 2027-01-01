## Datenmodell {#datenmodell}

Maßgeblich ist `server/schema.sql` mit seinen Kommentaren. Hier steht, was man dort nicht sieht.

### Vier Grundsätze {#dm-grundsaetze}

- **Jeder Stammdatensatz gehört einem Konto** (`user_id NOT NULL`). Gemeinsame Einträge gibt es nicht.
- **Ein Diensttag friert ein.** Er kopiert beim Zuordnen Standort, Rettungsmittel, Rollen und Fähigkeiten. Änderungen
  an den Stammdaten wirken nur auf künftige Dienste.
- **Regeln stehen im Code, nicht im Schema,** wo sie vom Typ abhängen: `pruef_rettungsmittel()` (Standort nur beim Typ
  `standard` Pflicht), `veh_caps_erlaubt()` (wer Winde und Bergwacht führen darf).
- **Ortsdaten liegen nur verschlossen in der Datenbank.** Spalten oder Tabellen für Klartext davon gibt es nicht.

### Konto und Anmeldung {#dm-konto}

| Tabelle | Was man wissen muss |
|---|---|
| `users` | Rolle (`user`, `support`, `admin`, `betreiberin`) und Status (`unbestaetigt`, `wartet`, `aktiv`, `gesperrt`). `password_hash` ist NULL, solange kein Passwort gesetzt ist. `kdf_salt` und `kdf_iter` gehören zur Ableitung im Browser; `pat_wrap_pw` und `pat_wrap_rc` sind die zwei Hüllen des Inhaltsschlüssels, `pat_key_check` seine Prüfsumme. `session_epoch` beendet bei jeder Erhöhung alle Sitzungen. `totp_*`, `rw_*`, `kp_*`: §zweitfaktor, §kontopaar. `logo_wahl` und `darstellung`: leer heißt „Standard der Installation" bzw. „Umschalter" |
| `totp_codes` | Wiederherstellungscodes als Hash, **nicht** am Serverschlüssel: Sie sind der Rückweg, wenn das Geheimnis nicht mehr aufgeht. Angenommen wird mit einem `UPDATE … WHERE benutzt_am IS NULL` |
| `vertraute_geraete` | SHA-256 des Cookies. Ob eine Zeile gilt, rechnet die Prüfung aus `angelegt_am` und der heutigen Dauer, nicht aus einem gespeicherten Ende |
| `passkeys` | eindeutig über `credential_hash`, weil ein Index über die Kennung selbst zu lang würde. `rp_id` bindet an die Adresse der Anlage. Schlüssel als PEM, damit die Anmeldung ohne CBOR auskommt |
| `password_resets` | SHA-256 des Tokens, höchstens ein offener je Konto. Geschrieben nur von `konto_lib.php`; jeder Passwortwechsel entwertet alle |
| `konto_einwilligungen` | eine Zeile je Konto und Text; der Verlauf steht im Protokoll |
| `stand_blaetter` | Abschrift des Standbuchs: 16 Blätter und das Gerätebuch (§bindung) |

User-Agent, Gerätename oder AAGUID werden nirgends gespeichert.

### Geräte {#dm-geraete}

| Tabelle | Was man wissen muss |
|---|---|
| `devices` | Kennung und Hash des API-Schlüssels. Abschalten über `active`, nicht löschen. Höchstens `MAX_GERAETE` (5) echte je Konto; `manual-<user_id>` ist ein virtuelles Gerät für Einträge von Hand, immer inaktiv und in Listen ausgeblendet. `geraet_art`, `geraet_modell`, `geraet_teil` sind NULL-fähig, weil nur die Kopplung etwas über das Gerät weiß. `abgewiesen_seit` und `abgewiesen_anzahl`: §mengenbremse. `spk` und `herkunft`: §bindung |
| `pair_sessions` | eine schwebende Kopplung, 10 Minuten ab `erstellt_am`. Keine Endzustände: Bestätigt und verworfen werden gelöscht (§kopplung) |
| `deleted_refs` | 90 Tage Sperre gelöschter `client_ref`, für Einsätze und Ruhesegmente, gegen Wiederkehr aus dem Gerätepuffer |

### Dienste und Einsätze {#dm-einsaetze}

| Tabelle | Was man wissen muss |
|---|---|
| `days` | ein Dienst, kein Kalendertag; mehrere je Datum sind erlaubt. `kind IS NULL`: noch nicht zugeordnet. `vehicle_id IS NULL` bei gesetztem `vehicle_name`: ein Rettungsmittel nur für diesen Dienst. `created_at` ist die Serverzeit und der Anker des Ersetzfensters (§ersetzfenster) |
| `day_refs` | Kennungen, unter denen Geräte diesen Dienst führen. Nach dem Zusammenführen trägt ein Dienst mehrere, und `ingest.php` findet ihn ohne Umleitung |
| `day_crew`, `day_capabilities` | eingefrorener Rollensatz und Fähigkeiten. Auch leere Zeilen gehören dazu: Sie sagen, welche Rollen es gab |
| `missions` | `UNIQUE(device_id, client_ref)` ist der Anker gegen Dubletten. `uhr_gesperrt`: Das Gerät darf nicht mehr überschreiben; in Backup und Export heißt das Feld `manual`. `origin`: Herkunft, ändert sich nie. `edited`: nach dem Anlegen verändert. `crew_override`: eigene Besatzung in `mission_crew`, sonst gilt `day_crew`. `pat_blob` und `ort_huelle`: §katalog. Spaltenregister: `mf_missions_register()` (§feldkatalog) |
| `mission_phases` | Phasen 2 bis 9, Nummer und Zeit. Mehrere je Phase sind Korrekturen, keine Dubletten. Der Abschluss ist `ended_at`, keine Phase |
| `mission_crew`, `mission_resources` | Besatzung und weitere Rettungsmittel je Einsatz |
| `rest_segments` | Ruheabschnitte, dasselbe Schema gegen Dubletten |
| `track_stuecke` | verschlossene Spurstücke (§spuren) |
| `track_cuts` | gesperrte Zeiträume nach Schneiden oder Löschen. `mission_id IS NULL`: ein gelöschter Zeitraum |

`letzter_punkt_am` an Einsatz und Segment ist die **Ankunft** des letzten Punkts, nicht seine Aufzeichnung: Eine Uhr
kann einen Puffer Wochen später senden.

### Stammdaten {#dm-stammdaten}

`bases`, `vehicles`, `vehicle_roles`, `vehicle_capabilities`, `crew_presets`, `resources`, `bw_units`,
`transport_dests`, `user_defaults`. `vehicles` hat zwei Achsen: `kind` (`air`, `ground`) bestimmt Rollen, Kacheln und
Höhenangaben, `typ` (`standard`, `bergwacht`, `veranstaltung`, `sonstiges`) die Art des Dienstes. Rollen stammen aus
`CREW_ROLES` in `db.php`. `missions.transport_dest` ist ein Vorschlag aus `transport_dests`, kein Verweis.

### Betrieb {#dm-betrieb}

| Tabelle | Was man wissen muss |
|---|---|
| `app_state` | Schlüssel und Wert, **höchstens 190 Zeichen**. Längeres braucht eine eigene Tabelle |
| `rate_limits` | Versuche je Topf und Merkmal, mit Stufe der Sperrleiter. Die Töpfe stehen in `RATE_GRENZEN` (§raten) |
| `sicherheit_ereignisse` | eine Zeile je Sperre, mit Adresse im Klartext, 30 Tage. Ins Komplett-Backup geht nur die leere Tabelle |
| `protokoll_ereignisse` | Betriebsprotokoll, **ohne Fremdschlüssel auf `users`**: Sonst löschte die Kontolöschung ihren eigenen Eintrag (§protokoll) |
| `mail_warteschlange` | jede ausgehende Nachricht; Adresse und Text fallen beim Zustellen weg (§mail) |
| `jobs`, `job_laeufe` | Zustand und Verlauf der Hintergrundjobs. `laeuft_seit` ist ein Zeitpunkt, kein Schalter: Ein abgestürzter Lauf gäbe sonst nie frei |
| `backup_targets`, `sicherungsziel_dateien` | Backup-Ziele mit versiegelten Zugangsdaten; was dort liegt |
| `rechtstexte` | vier Texte mit von Hand gesetztem Standdatum |
| `csp_berichte` | zusammengefasste Verstöße gegen die Richtlinie, ohne Adresse und Konto |
| `schema_migrations` | welche Updates gelaufen sind (§migrationen) |
