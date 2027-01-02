# Rahmenplan — Programm „Gen-EM NAdoku" bis v1.0

**Fassung 259 (02.01.2027)** · Steuerung: Reihenfolge, Status, programmweite
Entscheidungen. Verlauf: `Rahmenplan-Verlauf.md`. Fassungen 1–15:
`Rahmenplan-Archiv.md`; Fassungen 16–124: `Rahmenplan-Archiv-2.md`.

**Stand `origin/main`** (Commit `8f39c32`, PR #203, gemessen 02.01.2027): Web 28.4.3 ·
Uhr 6.0.2 · Android 0.27.1; Tags `web-v27.0.1`, `android-v0.27.1` (20.11.2026), `uhr-v6.0.2` (21.11.2026).
**Läuft:** 13 — Konzept GV gemergt (PR #202), offen Staging und der Produktiv-Tag (GV-M2). 29 — Konzept NL. 28 — offen nur der Garmin-Teil KG (Gerätetests).
**Als Nächstes:** nach 29 folgt 14 mit Konzept MB.
**Offene PRs:** keine.
**Fällig bei der Betreiberin:** 47 Posten (Abschnitt 6.1). **`update.php`:** auf Staging nichts offen (Betreiberin, 12.11.2026, nach KA-06b-2); auf Produktiv seit dem Tag `web-v24.11.0` fällig, falls noch nicht aufgerufen (Migration `2026_11_07_darstellung`).

Kennungen sind Namen, keine Reihenfolge.

## 1. Ziel und Nicht-Ziele

Die bestehende Einsatzdokumentation wird von einem Luftrettungs-Werkzeug mit
bodengebundener Erweiterung zu **Gen-EM NAdoku v1.0**: ein
Notarzt-Dokumentationswerkzeug für Land und Luft gleichrangig, mit neuem
Namen, neuer Oberfläche, Mehrbenutzerfähigkeit und einem frischen Repositorium
`gen-em/nadoku` (R68). Betrieben wird es als **offener Dienst mit
Selbstregistrierung** bis 1 000 Konten (R36), mit einem zweiten Client neben
der Garmin-Uhr: Android-Handy und Wear-OS-Uhr (R45).

Feste Zusagen, die keine Phase aufweicht (Einzelheiten `CLAUDE.md` 4):
Ende-zu-Ende-Verschlüsselung der geschützten Felder · keine fremde Quelle zur
Laufzeit · **keine Telemetrie** — Betriebszahlen nur aus vorhandenen Spalten,
einzige Ausnahme die Gerätekennung beim Koppeln (R36, R42) · das Demo-Konto
als einzige benannte E2E-Ausnahme (R25).

**Nicht Ziel:** iOS und watchOS (R46) · Produktionsfreigabe der Clients in den
Stores vor v1.0 (Betriebsübergang, R41, R65; der interne Play-Test-Track ab
Schritt 6 ist Ziel) · ein Migrationspfad für Bestandsinstallationen (R11: v1.0
übernimmt genau einmal das eigene Backup) · Rückwärtskompatibilität ab v1.0 (R60).

## 2. Regeln der Zusammenarbeit

### 2.1 Konventionen K1–K9

- **K1** Je Phase ein Konzept: Befund, Entscheidungen (E), Fragen an die
  Betreiberin (Q), Arbeitspakete mit Abnahmekriterien, Prüfprotokoll, Befunde
  (F); Benennung nach `docs/Pruefablauf.md` 7. Ablage `docs/konzepte/`,
  Mockups im Unterordner; Lebenszyklus in 2.2 (R62). **Ein Konzept benennt
  für jede neue Funktion ihren Ort** (R74); ohne benannten Ort kein Merge.
- **K2** Konzepte nennen keine Modellempfehlung je Arbeitspaket.
  **Standardmodell der Umsetzung ist Opus**; Fable-Schritte sind im Konzept
  ausdrücklich markiert.
- **K3** Konzepte legen keine Versionsnummern fest; das tut die Umsetzung.
- **K4** Fehlerfunde während einer Phase werden gesammelt, nicht sofort
  behoben — außer der Fund blockiert die laufende Arbeit.
- **K5** Jede Phase endet mit lauffähigem Stand, fortgeschriebenem Konzept
  und Prüfprotokoll und ihrem Eintrag hier: **eine Fahrplanzeile beim Beginn**
  (Zweig und Konzept, nicht je Paket) und **die Erledigt-Zeile nach der
  Freigabe** (Abschnitt 8). Pakete, Befunde, Messungen und Abnahmen sagt der
  Statusblock am Kopf des Konzepts, fortgeschrieben nach jedem Paket (R62).
- **K6** Q-Fragen werden vor Umsetzungsbeginn des betroffenen Pakets
  entschieden und als E-Eintrag ins Konzept überführt.
- **K7** Je Arbeitspaket ein Commit (deutsche Nachricht), **und der
  Arbeitszweig wird nach jedem Paket gepusht**. **Auf `main` kommt eine Phase
  einmal, am Ende, per Pull Request nach ausdrücklicher Bestätigung**; der
  Merge deployt auf Staging, Produktiv erreicht nur ein Tag (R67).
- **K8** Nur vor einem **Fable-Schritt** pausiert die umsetzende Instanz und
  weist darauf hin; alles Übrige läuft ohne Modellnachfrage mit Opus.
- **K9** Jede Phase liefert ein **Prüfdokument**, getrennt vom Konzept: das
  Nicht-Prüfbare zuerst, maschinelle Prüfungen mit Mittel **und** Zahl, eine
  abhakbare Prüfliste mit Bedienweg, Erwartung und Bedeutung eines
  Fehlschlags je Punkt. **Die Prüfzahlen stehen dort**, nicht in der
  Erledigt-Zeile (E-SD-10). Muster: `erledigt/Pruefdokument-S3-Oberflaechen-Nacharbeit.md`.

### 2.2 Dauerpflichten, die aus Entscheidungen erwachsen sind

- **Regressionspflicht (R24):** vor jedem Phasenabschluss beide Kreisläufe
  (`tools/referenzdatensatz/vergleich/kreislauf.py`, `csv` und `edbak`),
  Sollstand **0** unerklärte Abweichungen; Zahlen ins Prüfdokument.
- **Prüfmittel laufen mit** — welche Berührung welches Mittel ab welcher Stufe
  auslöst, steht an **einer** Stelle: `docs/Pruefablauf.md`. Die Entscheidungen
  dahinter bleiben hier verzeichnet (R27, R28, R35).
- **Prüfmittel laufen zuletzt**, nach der letzten Änderung, und jede grüne
  Zahl benennt, was sie gemessen hat (`CLAUDE.md` 6).
- **Modell (R14):** Konzepte mit Fable, mechanische Pflege ohne; Umsetzung
  nach K2/K8.
- **Deploy (R40, R67):** `main` deployt auf Staging, ein Tag `web-vX.Y.Z` nach
  Pflichtfreigabe und Backup-Tor auf Produktiv; am P8-Schnitt einmaliges
  Neuaufsetzen mit Datenübernahme per edbak (R11).
- **Backlog-Nummern sind dauerhaft.** Wer einen Zweig anlegt, der Nummern
  vergeben könnte, reserviert im Backlog-Kopf eine Spanne und pusht das
  zuerst; der Riegel `bestand` (Regel `backlog`) meldet jede doppelte Nummer.
- **Migrationsregister beim Merge:** `migration_lib.php` und `schema.sql`
  tragen je eine Liste der Kennungen; beim Zusammenführen **beide** Seiten
  behalten und gegenzählen — der Lauf schluckt doppelte Anlagen still.
- **Pflegepflichten** je Änderung nach `CLAUDE.md` 2 und 9.
- **Lebenszyklus eines Konzepts (R62).** Es entsteht in `docs/konzepte/`
  (Prüfdokument daneben) und bekommt eine Fahrplanzeile. Während der
  Umsetzung wird es nach **jedem Arbeitspaket** fortgeschrieben und der Zweig
  gepusht (K7). Nach der **Freigabe des Abschlusses** schreibt die umsetzende
  Instanz die Erledigt-Zeile (Versionen, Datum und PR, letzter Commit des
  Konzepts, Prüfdokument, Kern), die Reste nach Abschnitt 6, den Backlog in
  die Kopfzeilen, eine Verlaufszeile — und **löscht das Konzept**; die
  Fahrplanzeile geht mit, die Git-Historie behält es. Das **Prüfdokument
  bleibt, bis seine Prüfliste abgehakt ist**, und wird dann ebenso gelöscht.
  Der Bestand bis S3 liegt als Protokoll in `docs/konzepte/erledigt/`.

## 3. Fahrplan — die nächsten Schritte

Schrittnummern sind **Namen**, keine Reihenfolge; sie werden nie umvergeben.
**Die Reihenfolge der offenen Schritte ist:** 28 → 13 → 29 → 14 (28 als Sofortpunkt davor, R92, 10.11.2026; 13 → 14 nach E-BE-02 bis -04; 29 dazwischen, Betreiberin, 01.01.2027; PR, 21 bis 24, BR7, 26 und 27 sind erledigt); der Betriebsübergang folgt auf v1.0. Daneben, ohne Platz in
der Reihe: die Paketschnitte von **11** und Teil C von **6** (seit SD-M1
frei). **Warum so:** P6 liegt in zwei Hälften um S11 (R86): das
**Bedrohungsmodell (12, abgeschlossen) vor S11 (12a, abgeschlossen)**, weil es dessen
Entwurfsfragen beantwortet hat — was Klartext bleibt, wie der Schlüssel aufs
Gerät kommt (`docs/Bedrohungsmodell.md` 6, E-R17-09, -10) —, und der
**Code-Review (12b) nach S11**, damit er die
Krypto auf Uhr und Handy, SPUR2 und die Spurfunktionen im Browser mitliest
und den Code genau einmal, in seiner Endfassung, liest. 12a lag vor der Öffnung,
weil das Altbestand-Werkzeug ein einziges Konto voraussetzte.

| Schritt | Kennung | Inhalt | Voraussetzung | Konzept | Status |
|---|---|---|---|---|---|
| 6 | **S4 — Rest, Teil C** | Play Console nach R65: interner Test-Track für Handy und Uhr unter einem Eintrag, Versionscode-Versatz, Signaturweg; Android 1.0.0 (E-R45-7). Die Vorbereitung ohne D-U-N-S und Schlüssel ist gebaut (Android 0.13.0), die Gerätetests sind erfolgt (24.09.2026) | D-U-N-S, Organisationskonto und Play App Signing — erledigt 26.09.2026 (SD-M1); offen in 6.2: Wear-OS-Uhr, Demo-Video, Datensicherheitsformular | `docs/konzepte/Konzept-S4-Handy-Uhr-Client.md` 13; `Vorbereitung-Play-Console.md` | offen — Teile A bis C gemergt 04.09.2026 (PR #33, Abschnitt 8); Android 1.0.0 und der interne Test-Track können beginnen |
| 11 | **Planung v1.0** | Festlegungen vor dem Schnitt (R65 bis R73, entschieden 03.09.2026); Ergebnis sind die Konzepte der Phasen P6 bis P8 mit je eigenem Paketschnitt (P6 nach der Freigaberunde des Reviews) | keine | `docs/konzepte/Konzept-Planung-v1.0.md` | gemergt 03.09.2026 — Festlegungen entschieden (R65–R73); offen nur die Paketschnitte, je mit dem Konzept zu 12b, 13 und 14 |
| 13 | **P7 — Gesicht v1.0** | Namen und Kennungen auf „nadoku“, Demo-Passwort (R25); Vertrag 1.0 (R12, Nr. 23); Plaketten, Kontenliste, Einsatztabellen (Nr. 342, 594); Manifest (R70); Kommentare (Nr. 409); Doku-Neufassung mit Betreiberhandbuch (R16, R72) | 26 | `docs/konzepte/Konzept-GV-Gesicht-v1.0.md` | gemergt 02.01.2027 (PR #202), 15 Pakete. Endet mit dem Produktiv-Tag (GV-M2) |
| 29 | **NL — Nachlauf** | Prüfstand: Nach einem vollen Lauf kostet eine Korrektur an Prüfmitteln oder Doku einen Nachlauf statt eines zweiten vollen Laufs; Backup-Proben auch auf MySQL 8.4. Nur `tools/` und `docs/` | 13 gemergt | `docs/konzepte/Konzept-NL-Nachlauf.md` | Umsetzung — begonnen 02.01.2027, Zweig `claude/project-thread-uhsvcf` |
| 14 | **P8 — Schnitt** | Neuaufsetzen mit Übernahme per edbak (R40 (3), R60, Nr. 324); Migrationsregister neu (R66); Repo-Umzug und Inventur mit Begründung je Weglassung (R68); Kette im neuen Repositorium (R67, R40 (4)); Rechts- und Betreiberunterlagen (R41); Abnahme nach R11; Tags `web-v1.0.0`, `uhr-v…`, `android-v1.0.0` | 13, 29 | eigenes Konzept nach K1 | offen — nach 29; die Inventur (R68) entscheidet die zwölf Werkzeug-Punkte mit `gehört zu: 14` (E-BE-04) |
| 28 | **KA — Sicherheitspaket** | Alle 43 Befunde des Audits beheben, hoch bis Hinweis (E-KA-04): Kette (FTPS-Zertifikat), Notfallblatt im Browser, Schranken der Verwaltung, Kontobindung der Geräte, Mengen und Fremdbestandteile, Bindung und Herkunft der Chiffretexte (Formatwechsel, E-KA-05), Modell und Texte | keine | Konzept KA und Audit-Bericht gelöscht (`ef2a12ad`); Garmin-Teil `docs/konzepte/Konzept-KG-Garmin-Sicherheit.md` | Umsetzung — KA abgeschlossen (KA-01 bis KA-07, Abschnitt 8); offen nur KG, die Gerätetests der Betreiberin. Von KA-M2 bleibt die SHA-Pflicht |
| — | **Betriebsübergang** | Öffnung in Wellen über die Betriebsarten (R41); Produktionsfreigabe in den Stores mit Welle 1 (R65; nach MDR-Abgrenzung und Rechtsunterlagen); mit Welle 1 entfällt die Seitenladung (`apk.php`, Handbuch 10.1); Garmin-Uhr über den Connect-IQ-Store; halbjährliche Probe-Wiederherstellung | v1.0 | — | offen — beginnt mit v1.0 (nach den Schritten 13 und 14); Wellen nach R41 |

Kein offener Schritt hat einen Block: Die Zeilen nennen den Inhalt; den
Volltext von 13, 14 und Betriebsübergang hält `Rahmenplan-Archiv-2.md` 3,
den der erledigten Schritte 21 und 22 `docs/konzepte/Vorbereitung-Backlog-Einordnung.md` 4.

## 4. Parallelität und Sperren

**Faustregel:** Ein Paket, das nur `android/` oder nur `watch/` anfasst, kann
immer laufen. Alles, was `server/`, `docs/JSON-Vertrag.md`, `schema.sql` oder
`update.php` schreibt, wartet auf das Paket davor. Gemeinsam ist immer die
Buchführung — dort sind Konflikte mechanisch, aber Migrationsliste und
Backlog-Nummern verlangen die Gegenproben aus 2.2.

| jetzt parallel möglich | nicht parallel |
|---|---|
| Konzeptarbeit zu allem; ein Abschluss nach K9 zu allem — er schreibt nur Buchführung | 28 → 13 → 29 → 14 nacheinander in der Umsetzung (R71, R86, R92, E-BE-02); in 28 läuft KA-04 nicht neben einem Paket, das `server/` schreibt |

**Merge-Reihenfolge auf `main`:** ein Pull Request je Phase nach Freigabe
(K7); nach jeder Migration `update.php`; nach einem fremden Merge nimmt jeder
offene PR `main` nach `Pruefablauf.md` 5.3 auf, nicht über „Update branch".

## 5. Zuordnung der offenen Backlog-Punkte

Die Zuordnung steht in den Kopfzeilen der Backlog-Einträge (`gehört zu`,
`Stand`, `seit`; Konzept SD, E-SD-02); die Übersicht je Schritt erzeugt
`python3 tools/steuerung/uebersicht.py` — erzeugt, nicht gepflegt. Der letzte
handgeführte Stand ist `Rahmenplan-Archiv-2.md` 5 (Fassung 124, mit den dort
genannten Lücken).

## 6. Offene Abnahmen und Zuarbeiten

Eine Zeile je Posten, in drei Gruppen; Bedienweg und Erwartung stehen in
`docs/konzepte/Pruefliste.md` (nach Bereich, seit PU-08, E-PU-09) oder im
Betreiberhandbuch (`docs/Betreiberhandbuch.md`), der Werdegang in
`Rahmenplan-Archiv-2.md` 6. Erledigt heißt gelöscht, mit Verlaufszeile. **Durchgesehen von der
Betreiberin am 26.09.2026** (SD-M1, E-SD-34): 27 Zeilen als erledigt
gestrichen, 6a abgehakt; was steht, ist bestätigt offen.

### 6.1 Jetzt — blockiert etwas oder ist seit einem Merge fällig

| Was | Wofür | seit | Bedienweg |
|---|---|---|---|
| **Prüfliste GV:** elf Punkte ab dem Merge — Name und Testmail, Backups alter Kennung, Kontenliste, Startbildschirm an S24 und iPhone, beide Handbücher | 13 | 01.01.2027 | `Pruefdokument-GV-Gesicht-v1.0.md` 3 |
| **KA-M2, Rest — seit KA-01 fällig:** die SHA-Pflicht für Aktionen einschalten (das geprüfte FTPS-Zertifikat ist auf Staging, Lauf 191, und Produktiv, Lauf 193, belegt) | 28 (KA) | 10.11.2026 | `Pruefliste.md` 1, P-KA-02; Konzept KA 6 |
| **Prüfkonto der Kette auf Staging zurücksetzen** — Verwaltung → das Konto aus `STAGING_KONTO` → Passwort-Link, im Browser neu setzen (wie `STAGING_PASS`); danach den Lauf auf `main` neu starten. Bis dahin ist Stufe 2 rot (Lauf 229) | 28 (KA) | 19.11.2026 | `Pruefliste.md` 1, P-KA-25 |
| **KA-07:** P-KA-25 (Zählabfrage, Staging vor dem Merge, Produktiv vor dem Tag `web-v27.0.0`), -26 und -27 (Lesen, Sichern, Konto-Backups ab Web 27; nach dem Tag „Alle sichern“), -28 (Apps am Gerät) | 28 (KA) | 19.11.2026 | `Pruefliste.md` 1, 6, 10 |
| **P-KA-05 — vor dem Tag von KA-03:** auf Produktiv jedes SFTP-Backup-Ziel mit gespeichertem Hostschlüssel (sonst „Verbindung prüfen"), denn ab Web 24.12.0 sendet der Job ohne Abdruck nicht | 28 (KA) | 10.11.2026 | `Pruefliste.md` 6, P-KA-05 |
| **P-PK-37:** `STAGING_PASS` einmal falsch, einmal leer setzen — Stufe 2 rot mit Grund im ersten Messschritt; P-PK-18 (zwei Merges in einer Minute) bei Gelegenheit. P-PK-19, -21, -38 und PK-M2 sind seit Lauf 101 erledigt | PK | 29.09.2026 | `Pruefliste.md` 1, 5s |
| **Prüfliste PK ohne Merge:** Z12 — „Schema gegen MySQL 8.4.0" und „Schema gegen MariaDB 10.6" als Pflichtprüfung (P-PK-36) | PK | 23.09.2026 | `Pruefliste.md` 1 |
| **Health-Endpunkt auf Staging** — Token unter Betrieb → Hintergrundjobs, Karte „Monitoring“ (seit Web 23.5.0), als Kopfzeile; Produktiv überwacht Uptime Kuma seit dem 02.11.2026 | 10c AP6 | 20.09.2026 | Betreiberhandbuch „Monitoring"; P-P5c-29 bis -31 |
| **Vorhandene Komplett-Backups auf Produktiv öffnen** (`gzip -t`) — ein Stand, der sich nicht öffnen lässt, ist kein Rückfallstand (Nr. 328). War vor dem Merge fällig; der Merge ist gelaufen, der Punkt steht aus | 10c AP11 | 25.09.2026 | P-P5c-45 |
| **Prüfliste P5c/AP1:** Produktiv blau nach dem Tag, Ankündigung am Handy | 10c AP1 | 23.09.2026 | P-P5c-01 bis -04 |
| **Prüfliste P5c/AP2:** die Archivseite am Handy; Archive und Versand auf Staging geprüft (Nr. 453) | 10c AP2 | 24.09.2026 | P-P5c-05, -08 |
| **Prüfliste P5c/AP3 und AP4:** Reiter System mit echtem Fehler, Fehlerseite, stilles Fehlerprotokoll des Webspace; ein Support-Konto, seine Sicht, der Admin-Weg vor `update.php` | 10c AP3, AP4 | 25.09.2026 | P-P5c-11 bis -17 |
| **Prüfliste P5c/AP5:** Einrichtung mit echter Authenticator-App, Codeblatt aus Chromium und Firefox gedruckt | 10c AP5 | 24.09.2026 | P-P5c-20 ff. |
| **Prüfpunkte RW:** Statuszeile „Rückweg-Prüfung" auf Produktiv nach dem Tag | 10c AP5b | 24.09.2026 | P-RW-01 |
| **Prüfliste P5c/AP7:** nach `update.php` auf Staging `SHOW INDEX FROM missions` und ein `EXPLAIN`, die drei Reiter der Statistik an echten Zahlen, die Seite am Handy | 10c AP7 | 24.09.2026 | P-P5c-32 bis -34 |
| **Prüfliste P5c/AP8:** `update.php` auf Staging mit der zerstörenden Migration, ein Diensttag mit „Anderem Rettungsmittel" in Luft und Boden, Sicherungsziele ohne FTP-Plakette; auf Produktiv nach dem Tag dasselbe | 10c AP8 | 25.09.2026 | P-P5c-35 bis -38 |
| **Prüfliste P5c/AP9:** die eigene Datenschutzerklärung nachziehen (P-P5c-40, sofort), Rechtstexte mit Vorschau in Firefox und am Handy, beide Blätter auf Papier, Wartungsmodus nach einem echten Deploy | 10c AP9 | 25.09.2026 | P-P5c-39 bis -44 |
| **Prüfliste AR:** Gerätetests P-AR-03/-04 (Android 17), -06, -07, -10 (Handy), -11 bis -14 (Wear-OS-Uhr), -01 (Bau ohne Spiegel); -15 erledigt mit BR6-01 (04.11.2026) | AR | 26.09.2026 | `Pruefliste.md` |
| **Prüfliste BV:** P-BV-04 (Wertekasten Hintergrundjobs gegen `Technik.md` 10.2), P-BV-07 (die zwei Rechtstexte: Höhe, Notizen, Abfahrtort), P-BV-09 (Textbaustein 11.5a neu übernehmen, nach P-P5c-40) | BV | 26.09.2026 | `Pruefliste.md` |
| **Prüfliste BR:** P-BR-05 und -06 (Anlass-Zeilen und Nr. 304–313 lesen); freiwillig -03. P-BR-08 bestanden mit `web-v23.8.2` (05.11.2026) | BR | 24.09.2026 | `Pruefliste.md` |
| **Zwei tote Zweige löschen:** `claude/nice-lovelace-snlo8m` und `claude/pk05-tor-umbauen` — nichts Ungemergtes (F-R4-04); auf GitHub unter Branches | 17 (Q-R4-01, E-R4-15) | 26.09.2026 | `Pruefliste.md`, P-R4-06 |
| **Prüfliste R4:** P-R4-16 (Produktiv), -19, -21 und -23 (Handy), -22, je nach dem Deploy ihrer Fassung — Formular und Leseansicht, Konten, Demo-Reset, Handy, Verwerfen in der App, Statistik, Backlog auf GitHub | 17 | 28.09.2026 | `Pruefliste.md` 4 |
| **Prüfliste SR:** auf Staging P-SR-05, -10, -11, -14, -16, -17 — Notzugang, Passkeys und Rechenaufgabe an echten Geräten, Cookie-Absatz; freiwillig -09 | 18 | 05.10.2026 | `Pruefliste.md` 4 |
| **Zuarbeiten aus Kette II:** Aufbewahrung der Komplett-Stände auf Staging (Nr. 261, Vorschlag 5); `info.php` auf Staging löschen; Hotfix-Weg beim ersten Hotfix | Kette II | 21.09.2026 | `Pruefliste.md`, 4a, 9, 27, 28 |
| **Prüfliste S11:** Gerätetests Uhr 4.0.0 und Android 0.18.0 (P-S11-32 bis -35, -05, -39), Staging (-23 echte Uhr-Datei, -25 (b) alte Sicherung; -30 und -31 bestanden mit Schritt 24, 05.11.2026), Safari (-43), alte Sicherungen (-07, -08), Rechtstexte (-40) | 12a | 20.10.2026 | `Pruefliste.md` 4 |
| **Prüfliste PU:** P-PU-07 beim nächsten passenden Paket (Stylesheet), -09 und -10 lesen; -01, -04, -06 bestanden mit Schritt 24 (05.11.2026), -05 mit Web 25.0.0 (16.11.2026) | 20 | 02.11.2026 | `Pruefliste.md` 2, 12 |
| **Prüfliste PR:** P-PR-03 (keine Sperrzeile nach der Zweitfaktorprobe); -01 und -02 bestanden mit dem Merge zu PR #190 (16.11.2026) | PR | 02.11.2026 | `Pruefliste.md` 12 |
| **Prüfliste DM:** P-DM-03 (Registrierung in Safari: Knopf sofort frei), -06 (dasselbe auf Produktiv nach dem Tag `web-v23.0.1`, nur bei offener Registrierung) | 19 | 20.10.2026 | `Pruefliste.md` 3 |
| **Prüfliste R17:** P-R17-38 (lesen); -11, -27 (Geräte); -34 (Rest Nr. 430); -26 ging in P-GR-02 auf; freiwillig -24, -31, -32. Der Rest ist erledigt (02.11.2026) | 12, 12b | 11.10.2026 | `Pruefliste.md` |
| **Antwort des Hosters auswerten** (gestellt 28.10.2026): Haltedauer der Zugriffslogs (F-R17-22, -57; in die Betriebsakte) und ob er GitHub-Läufer zeitweise sperrt (F-R17-74) | 12b (R17-19, Übergabe) | 21.10.2026 | `Review-R17.md` 2.3 und 2.3a (gelöscht, `630756f0`) |
| **Server-Anteil anlegen** — Betrieb → Servereinstellungen, Karte „Schlüssel des Servers"; ohne den Griff tut S10 nichts, die Statuszeile steht rot | S10 | 14.09.2026 | Archiv-2 6; Runbook |
| **Schlüsselblatt drucken** — zwei Ausdrucke, zwei Orte (Betriebsakte, Passwortmanager); Ablageort in der Betriebsakte vermerken | S10 | 14.09.2026 | Archiv-2 6 |
| **Einmal anmelden und auf Status nachsehen** — die Zeile „Server-Anteil" zählt die stille Umstellung je Konto mit | S10 | 14.09.2026 | Archiv-2 6 |
| **Ein `ftp`-Ziel, falls vorhanden, auf SFTP oder FTPS umstellen** — seit 10c AP8 fällt die Zielart ganz | S10 | 14.09.2026 | Archiv-2 6 |
| **Wiederanlaufpaket um den Server-Anteil ergänzen** — vier Stücke: `config.php`, Serverschlüssel, Server-Anteil, Zugang zum Backup-Ziel (E-S10-17) | S10 | 14.09.2026 | Archiv-2 6 |
| **Demo-Konto einmal „Auf Standard zurücksetzen"** (Adminbereich) — der Deploy legt nur die Fixture ab, das Konto zeigt bis zum nächsten Reset den alten Bestand | 9d | 15.09.2026 | Archiv-2 6 |
| **Abnahme S6:** je eine Kopplung mit Garmin-Uhr und Handy-App (Art und Modell in der Liste), eine Sitzung über 30 Minuten mit Bedienung, ein Leerlauf mit Abmeldung | S6 | 02.09.2026 | Archiv-2 6 |
| **`tools/erzeugen/geraetemodelle-nachaufloesen.php` auf Produktiv fahren** — oder feststellen, dass der Nachlöse-Job aus P5a AP11 (Nr. 80 Teil 1) es schon getan hat | Nr. 80, R42 | 14.09.2026 | Archiv-2 6 |
| **Das geplante Komplett-Backup einmal im Betrieb sehen** — Plan „täglich", ein Tag warten; erster Betriebsnachweis für Nr. 89 | S7 | 03.09.2026 | Archiv-2 6 |
| **SPF/DKIM/DMARC der Versanddomain; `smtp.from` als echtes Postfach**, das die Betreiberin liest — Rückläufer liest die Anwendung nicht (E-P5c-51) | P5 | 15.09.2026 | Archiv-2 6 |
| **Prüfliste BR5:** P-BR5-11 (echter Safari), P-R17-34 (Bitwarden, Nr. 430, seit Web 23.7.2 erneut), P-BR5-14 (APK-Zeilen nach dem nächsten Android-Tag); P-BR5-08 prüft Claude, sobald ein Job scheitert | 22 | 04.11.2026 | `Pruefliste.md` 3, 8, 10 |
| **Prüfliste GR:** P-GR-01 bis -03 (Garmin), -04 bis -07 (Handy) auf echten Geräten gegen Staging — Abmelden, Aktivieren, Rückstand, fremdes Konto; die Tags `uhr-v4.3.2` und `android-v0.21.0` sind ohne sie gesetzt (05.11.2026) | 21 | 04.11.2026 | `Pruefliste.md` 10 |
| **Prüfliste BR6:** P-BR6-04 (Venu 3s), -05, -06 (Telefon, Frist), nach den Tags (05.11.2026); -07 freiwillig (Safari) | 23 | 05.11.2026 | `Pruefliste.md` 9, 10 |
| **Prüfliste OF:** Betreiberin: P-OF-35 (Mockups), -28 (zwei Abweichungen), P-NV-10 (Safari), P-OF-34 (VoiceOver), P-NV-05 (Handy), P-OF-16 (Geräte), -25 (Versand) | 27 | 09.11.2026 | `Pruefliste.md` 5 bis 10 |
| **Prüfliste MA:** P-MA-01 (`update.php` nach dem Tag), -08, -11, -16 (Safari, VoiceOver/TalkBack), -12, -17 (Android 0.22.0, Garmin 4.3.3 am Gerät), -09 Wartungsseite; Staging-Rest geprüft 08.11.2026 (R91, Nr. 540–542) | 26 | 07.11.2026 | `Pruefliste.md` 7 bis 10 |
| **Prüfliste RD:** P-RD-09 (Safari: Segment mit Schnitt über Mitternacht), P-RD-10 (Produktiv nach dem Tag `web-v23.8.2`: Demo zurücksetzen, Karte öffnet, keine Gerätemeldung) | 24 | 05.11.2026 | `Pruefliste.md` 9 |

### 6.2 Vor einem bestimmten Schritt

| Was | Wofür | seit | Bedienweg |
|---|---|---|---|
| **Garmin-Paket in den Connect-IQ-Store** (P-PK-42), sobald die App im Portal angelegt ist — das Artefakt aus Lauf 110 hält bis 29.12.2026, danach ein neuer Tag `uhr-v…` | Betriebsübergang | 30.09.2026 | `Pruefliste.md` 1, 5u |
| **Demo-Video des Vordergrunddienstes auf echtem Gerät** für die Standort-Deklaration — falls der interne Track sie verlangt (beim Einrichten prüfen) | 6 Teil C | 03.09.2026 | `Vorbereitung-Play-Console.md` |
| **Datensicherheitsformular der Play Console** — setzt die Datenschutzerklärung voraus (6.3) | 6 Teil C | 03.09.2026 | `Vorbereitung-Play-Console.md` |
| **Wear-OS-Uhr für den Gerätetest**, die Wear-OS-Prüfrunde und den Installationstest aus dem Track | 6 Teil C; Prüfliste AR | 31.08.2026 | `Pruefliste.md` |
| **Impressums- und Datenschutztext der Installation** über den Editor eintragen (R32); für das Datensicherheitsformular der Play Console schon vor dem ersten Track-Release | vor 13 | 30.08.2026 | Betreiberhandbuch „Rechtstexte" |
| **Produktiv-Tag nach 13 mit Backup-Folge** (GV-M2): eigenes Backup vor dem Tag, neues direkt danach, „Alle sichern“, Demo zurücksetzen, Einspielprobe. Alte Backups sind ab dem Tag nicht mehr lesbar | vor 14 | 01.01.2027 | Konzept GV 5 |
| **GitHub: `gen-em/nadoku` anlegen** (öffentlich, AGPL-3.0), Umgebungen `staging` und `produktion` mit Pflichtfreigabe, Zweigschutz; dieses Repositorium nach der Frist aus Konzept MB (Q-MB-09) privat schalten | mit dem Umzug in 14 (R68) | 03.09.2026 | Fahrplan, Schritt 14 |

### 6.3 Vor v1.0 oder vor der Öffnung

| Was | Wofür | seit | Bedienweg |
|---|---|---|---|
| **Datenschutzerklärung des Dienstes** — Entwurf `docs/rechtstexte/Datenschutzerklaerung.md` (Stand nach S11): Platzhalter füllen, prüfen lassen, eintragen, wenn S11 auf Produktiv läuft | Öffnung (R41) | 16.09.2026 | Prüfhinweise im Entwurf |
| **Anwaltliche Prüfung der drei Rechtstext-Entwürfe** in `docs/rechtstexte/` (E-P5b-24), mit der 30-Tage-Frist für IP-Adressen (E-P5b-06) und der Rechtsform der GbR; mit S11 Runde 2, Nr. 400 | vor dem Einspielen (es schaltet das Einwilligungstor scharf), vor Welle 1 | 16.09.2026 | Archiv-2 6 |
| **MDR-Abgrenzung nach R41 vorziehen:** vor der Produktionsfreigabe (Welle 1); für den internen Track beim Einrichten prüfen | R41, R65 | 03.09.2026 | Archiv-2 6 |
| **Betriebsakte der eigenen Installation ausfüllen** (Hoster, Domain, Mail, Aufsichtsbehörde, zweiter Admin, Ablageort des Wiederanlaufpakets, Play Console) — außerhalb des Repositoriums | R41, R72 | 03.09.2026 | Archiv-2 6 |
| **Wellenplan der Öffnung** | Betriebsübergang | 03.09.2026 | Archiv-2 6 |
| **Play-Store-Beitrittslink des internen Tests** für die Karte „App installieren" (Konstante `PLAY_TEST_URL`) | S8 AP6, vor der Produktionsfreigabe | 06.09.2026 | Archiv-2 6 |
| **Adresse der Uhr-App im Connect-IQ-Store**, falls veröffentlicht (Konstante `CONNECT_IQ_URL`) | S8 AP6 | 06.09.2026 | Archiv-2 6 |
| **Prüfliste S2** (12 Punkte), darunter die **Probe-Wiederherstellung der ganzen Installation** auf einem Wegwerf-Webspace — wichtigster offener Punkt, blockiert nichts; danach halbjährlich | S2 | 01.09.2026 | `erledigt/Pruefdokument-S2-Mengen-Spuren-Sicherung.md` |
| **Bilderlauf für die zweite Logo-Wahl; Autosuche gegen den echten Photon; Bedienzustände** | S3 | 02.09.2026 | Archiv-2 6 |

### 6a. Staging einrichten — die zehn Schritte

Die Nummern sind gebunden (E-KH-21): `auslieferung.yml` nennt sie in seinen
Fehlermeldungen. Die Kette richtet nichts ein und legt `config.php` nie an.
Werdegang und Kästen: `Rahmenplan-Archiv-2.md` 6a.

| # | Schritt | Wo | Stand |
|---|---|---|---|
| 1 | Subdomain `staging-nadoku.gen-em.org` mit eigenem Verzeichnis, HTTPS | Hoster | ☑ 20.09.2026 |
| 2 | Leere Datenbank samt eigenem DB-Nutzer | Hoster | ☑ 20.09.2026 |
| 3 | FTPS-Konto, das nur das Staging-Verzeichnis sieht | Hoster | ☑ 20.09.2026 |
| 4 | Umgebung `staging`: `FTP_SERVER`, `FTP_USERNAME`, `FTP_PASSWORD`; Variablen `FTP_ZIELPFAD`, `FTP_STATE_PFAD`, `STAGING_URL` | GitHub | ☑ 21.09.2026 (`FTP_STATE_PFAD` mit Kette II/AP6) |
| 5 | Push auf `main` — ab hier synchronisiert die Kette | — | ☑ 21.09.2026 (17 Schritte in 49 s) |
| 6 | `install.php` im Browser: `config.php`, BetreiberIn, `install.lock`; eigener Serverschlüssel und Server-Anteil | Browser | ☑ 20.09.2026 |
| 7 | `config.php`: `smtp` auf `staging@gen-em.org`, `mail.betreff_praefix` `[Staging]`; dazu `app.umgebung` (6.1) | FTP | ☑ 26.09.2026 (Auskunft der Betreiberin, SD-M1) |
| 8 | Demo-Konto aus der Fixture anlegen (Verwaltung → Demo-Konto) | Browser | ☑ 26.09.2026 (Auskunft der Betreiberin, SD-M1) |
| 9 | Eigenes SFTP-Sicherungsziel für Staging | Anwendung | ☑ 26.09.2026 (Auskunft der Betreiberin, SD-M1) |
| 10 | `JOBS_TOKEN` als Environment secret der Umgebung `staging` | GitHub | ☑ 20.09.2026 |

| Variable | Staging (lima-city) | Produktiv (Plesk) |
|---|---|---|
| FTP-Wurzel des Kontos / `FTP_ZIELPFAD` | `/`, eingesperrt / `/` | `/`, eingesperrt / `/` |
| `FTP_STATE_PFAD` | `../.deploy-state-staging.json` | `../.deploy-state-produktion.json` |
| `STAGING_URL` / `PRODUKTION_URL` | `https://staging-nadoku.gen-em.org` | `https://nadoku.gen-em.org` (= `WACHE_BASIS`) |
| Anwendungswurzel | `…/nadoku-staging` | `…/nadoku-produktion` |

### 6b. Zweigschutz für `main`

Gesetzt seit dem 21.09.2026 (PK-M1), „Require branches to be up to date" seit
dem 23.09.2026 (TB-M1). Die drei Lagen des Riegels: `Pruefablauf.md` 2.3. Die
Maske des Rulesets „Main Protect" und die vier Fallen: `Rahmenplan-Archiv-2.md` 6b.

## 7. Programmentscheidungen — Register

R1 bis R50 im Volltext: `Rahmenplan-Archiv.md` 3; R51 bis R85:
`Rahmenplan-Archiv-2.md` 7 oder das genannte Konzept. Neue Entscheidungen
werden hier kompakt angehängt; **der Statussatz wird ersetzt, nicht ergänzt**
(E-SD-12). Nummern werden nie neu vergeben.

| Nr. | Kern | Status | Volltext |
|---|---|---|---|
| R1 | Rahmenplan plus Phasenkonzepte statt eines Großdokuments | gilt; seit Fassung 16 mit Archiv (R51), seit Fassung 125 mit zweitem Archiv und Verlauf-Datei (Konzept SD) | Archiv 3 |
| R2 | Phasenfolge P0 → … → P6 mit Zwischenpaketen | überholt durch Abschnitt 3 | Archiv 3 |
| R3 | Luftbegriffe nur ersetzen, wo sie Allgemeines meinen; Luftfahrt-Fachfelder bleiben | gilt; Wortliste in Konzept P2, 5; Prüfmittel R28 | Archiv 3 |
| R4 | Referenzdatensatz wird generiert und über reguläre Wege eingespielt | erledigt (P1); seit Schritt 24 22 Diensttage und 111 Einsätze in Quelldaten und Bestand | Archiv 3 |
| R5 | Gespeicherte Namen bleiben; Ausnahme: Datei- und Formatkennungen werden in 13 ohne Übergang „nadoku“ | umgesetzt mit 13 (Web 28.0.0); geändert 31.12.2026 (Betreiberin), E-GV-02 | `konzepte/Konzept-GV-Gesicht-v1.0.md` |
| R6 | Backlog-Zuordnung (alt) | überholt durch die Kopfzeilen im Backlog (Abschnitt 5) | Archiv 3 |
| R7 | Ordnerumbau vor P3 | gegenstandslos (E-A6-12) | Archiv 3 |
| R8 | Gründerfarben präsenter | erledigt in P3 (`Design.md`) | Archiv 3 |
| R9 | Registrierung in drei Betriebsarten plus Sicherheitspaket | erledigt in 10b (E-P5b-01, -13, -14): Vorgabe „nur auf Einladung", Einstellung seit Web 20.16.5, `registrieren.php` seit 20.22.0; Wellen (R41) fahren darüber | Archiv 3 |
| R10 | Rollen- und Sichtbarkeitsmodell, auch was der Admin nicht kann | erledigt in P5 (R38, R75; Support-Rolle und Tor je Handlung mit 10c AP4) | Archiv 3 |
| R11 | Kein Migrationspfad; v1.0 übernimmt genau einmal das eigene Backup aus der letzten Fassung vor 1.0 | gilt; Abnahme in P8 (R71); Nr. 324, Bedingungen in Konzept GV 5 und 9b | Archiv 3 |
| R12 | Weitere Clients: Basisfähigkeit, Vertragsreview in P7 (R71) | gilt; Payloads und Texte erledigt; Vertragsabschnitt 1a seit S5 nach E-R49-7 | Archiv 3 |
| R13 | Versionshistorische Kommentare am v1.0-Schnitt ersetzen | gilt, P6 — Kommentardurchgang des R17-Reviews (R69) | Archiv 3 |
| R14 | Konzepte mit Fable, mechanische Pflege ohne | gilt | Archiv 3 |
| R15 | Changelog ab v1.0 als Stichpunkte | gilt, P7 (R71) | Archiv 3 |
| R16 | Doku-Neufassung zu v1.0 mit Screenshots; Anforderungsgespräch vorher | gilt; Anforderungen R72, Umsetzung P7 | Archiv 3 |
| R17 | Bug- und Sicherheitsreview mit Fable vor v1.0 | gilt, Eingang von P6; Umfang und Form nach R69 | Archiv 3 |
| R18 | Konzept im Projektraum, Umsetzung in Claude Code | gilt | Archiv 3 |
| R19 | Mengenbremse `ingest.php`: Grundsatzfrage und vier Randbedingungen | erledigt: Grundsatzfrage ja (E-P5a-01, 15.09.2026), gebaut in P5a AP7 | Archiv 3 |
| R20 | Sofortpaket Nr. 22 (Altersfeld maskieren) | erledigt (Web 7.2.1) | Archiv 3 |
| R21 | Backlog-Zuordnung nach P0 | überholt durch die Kopfzeilen im Backlog (`csrf_check` ist Nr. 67) | Archiv 3 |
| R22 | Papierkorb in beiden Sicherungen | erledigt (S1, Web 8.0.0) | Archiv 3 |
| R23 | Zwischenpaket S1 | erledigt | Archiv 3 |
| R24 | Regressionspflicht: beide Kreisläufe je Phase, 0 unerklärt | gilt, dauerhaft | Archiv 3 |
| R25 | Demo-Konto dauerhaft, einzige E2E-Ausnahme; auf der Kontoseite gesperrt | gilt; in 10b umgesetzt (E-P5b-07, Web 20.18.0: abschaltbar ist die Anmeldung, nicht das Konto); P6 prüft die Konstruktion, P7 bringt das neue Passwort | Archiv 3 |
| R26 | Backlog-Zuordnung nach P1 | überholt durch die Kopfzeilen im Backlog | Archiv 3 |
| R27 | Prüfmittel Wiederherstellungsprobe und Papierkorb-Mischfall | gilt, dauerhaft | Archiv 3 |
| R28 | Prüfmittel Wortliste | gilt, dauerhaft | Archiv 3 |
| R29 | Uhr-Umbenennung in P6 | erledigt vorzeitig (R48, Uhr 2.0.0) | Archiv 3 |
| R30 | Nacharbeit zu P2 statt Backlog | erledigt | Archiv 3 |
| R31 | Support-Adresse konfigurierbar (P5), Namensbeispiele raus (P6), Farbnamen bleiben | gilt; Support-Adresse erledigt (P5), Namensbeispiele im Review (R69) | Archiv 3 |
| R32 | Impressum und Datenschutz als editierbare Seiten | erledigt in P3; seit 10c AP9 als eigene Seite „Rechtstexte" mit Vorschau | Archiv 3 |
| R33 | Servicemodell mit Abonnements | gilt, P5 | Archiv 3 |
| R34 | Zwischenpaket S2 | erledigt | Archiv 3 |
| R35 | Prüfmittel Messstand | gilt, dauerhaft; aus der Kette gestrichen (P5a AP9, Nr. 206), läuft örtlich vor einer Auslieferung | Archiv 3 |
| R36 | Zielbild Dienstbetrieb, keine Telemetrie, Hosting-Entscheidung vor P5 | gilt; Hosting entschieden 15.09.2026 (R81) | Archiv 3 |
| R37 | Konto-Lebenszyklus und Registrierungs-Sicherheitspaket (elf Punkte) | erledigt: (8), (9) in P5a; (1) bis (7), (10), (11) in 10b (Web 20.17.0 bis 20.24.0); der Proof-of-Work aus (4) mit 18 (Web 21.14.0, Nr. 228) | Archiv 3 |
| R38 | Support-Rolle, Admin-TOTP, Audit, Dashboard im Minimalumfang | erledigt mit 10c (Web 20.38.0 bis 21.1.1; E-P5c-13 bis -18, -41, -42, -44); „Gerät merken" mit 18 (Web 21.8.0, Rest aus Nr. 141) | Archiv 3 |
| R39 | Zentrale Stammdaten entfallen; Regionen-Modell verworfen | erledigt mit 10c AP8 (Web 21.0.0): jeder Stammdatensatz gehört einem Konto, `user_bases` ist fort; Regionen als Nr. 71 festgehalten | Archiv 3 |
| R40 | Deploy-Umbau: Staging ab P5, Neuaufsetzen am P8-Schnitt, CI-Prüftor, Torwächter | (1) und (2) erledigt (Web 20.4.0, präzisiert durch R67); (3) und (4) in P8 | Archiv 3 |
| R41 | Recht und Betreiberorganisation vor der Öffnung; Öffnung in Wellen | gilt; Prüfung in P8 (R71); MDR-Abgrenzung vor Welle 1 (R65); Betreiberhandbuch generisch mit Notfall-FAQ (R72) | Archiv 3 |
| R42 | Gerätekennung beim Koppeln | erledigt: Uhr-Seite 1.9.0, Speicherung Web 12.9.0 (S6), Auswertung Web 20.47.0 (10c AP7 — Geräteverteilung und Herkunft je Einsatz) | Archiv 3 |
| R43 | Zwischenpaket S3 | erledigt | Archiv 3 |
| R44 | Inhaltsschlüssel führt eine Inaktivitätsfrist wie die Sitzung | erledigt (Web 12.9.0, S6) — als Aufräumen; der Dialog kommt vom tabweisen `sessionStorage` und steht im Handbuch | Archiv 3 |
| R45 | Zwischenpaket S4 mit E-R45-1 bis -13 | Schritt 1 und Schritt 6 Teile A bis C gemergt (02./04.09.2026); offen Android 1.0.0 (E-R45-7, Teil C); E-R45-6 ersetzt durch R65 | Archiv 3 |
| R46 | Keine Apple Watch; P7 entfällt | gilt | Archiv 3 |
| R47 | Garmin-Uhr-Auslieferung vorgezogen | erledigt (Uhr 1.10.1 bis 1.11.1, Web 9.15.0) | Archiv 3 |
| R48 | Uhr heißt NAdoku, echte Anwendungs-ID | erledigt (Uhr 2.0.0) | Archiv 3 |
| R49 | Zwischenpaket S5 „Kopplung umgekehrt" mit E-R49-1 bis -8 | erledigt (Schritte 3 und 5; Web 13.0.0 bis 13.2.0, Uhr 3.0.0) | Archiv 3 |
| R50 | „Sicherung" wird „Backup", in einem Zug, nach S3 | erledigt (S7, Web 12.9.3 und 12.9.4) | Archiv 3 |
| R51 | Rahmenplan in zwei Dateien: Steuerung und wörtliches Archiv | gilt; seit Fassung 125 drei Dateien und zwei Archive (Konzept SD, E-SD-01, -06) | Archiv-2 7 |
| R52 | Kennungen bleiben; S6 und S7 für die beiden R-Pakete; der Fahrplan trägt die Reihenfolge | gilt | Archiv-2 7 |
| R53 | P4 aufgelöst; Reste als Backlog-Runde ohne Konzept | gilt; Runden 1 bis 4 erledigt (Runde 4: Schritt 17, PR #94) | Archiv-2 7 |
| R54 | R-Einträge nur als Kurzregister, Volltext im Archiv | gilt; seit Fassung 125 Kern und Status je höchstens 160 Zeichen (E-SD-12) | Archiv-2 7 |
| R55 | P0-Bedienprüfung und P2-Prüfliste überholt; P2-Punkt 4.1 geht in S5 | erledigt | Archiv-2 7 |
| R56 | S7: Verb „sichern", Symbolname und `admin_sicherungen.php` bleiben | gilt | Archiv-2 7 |
| R57 | Überlappende aktive Diensttage: Hinweis im Browser (Weg c) | erledigt (Web 13.3.0, Handbuch 4.5b); der 404 des Knopfes mit Nr. 148 behoben (Web 15.5.2) | Archiv-2 7 |
| R58 | Android-Bedienhöhe 48 dp in beiden Modulen; `CLAUDE.md` 5 ergänzen | erledigt (S4-Merge) | Archiv-2 7 |
| R59 | Vor v1.0 ein Planungsgespräch; Ergebnis sind die Konzepte P6–P8 (R71) | erledigt: vorgezogen und als R65 bis R73 entschieden (03.09.2026, Schritt 11) | Archiv-2 7 |
| R60 | Ab v1.0 keine Rückwärtskompatibilität; Neuaufsetzen; eine ältere Sicherung einmal über ein Wegwerf-Formular | gilt; Update-Weg entschieden (R66) | Archiv-2 7 |
| R61 | Zwischenpaket S8 „Einstellungen, Administration und Wartung" mit Konzept und Mockups | erledigt (Schritt 7, Web 15.0.0 bis 15.5.1) | Archiv-2 7 |
| R62 | Konzeptablage `docs/konzepte/` mit Lebenszyklus: Statusblock und Push je Paket; Erledigt-Zeile und Löschung nach der Freigabe; Prüfdokument bis zur Prüfliste | gilt; Regel in 2.2; Erledigt-Zeile seit Fassung 125 als Tabellenzeile, Prüfzahlen im Prüfdokument (E-SD-10) | Archiv-2 7 |
| R63 | Android-App kennt nur `nadoku.gen-em.org`; Adressfeld, Adress-QR und Adresswahl entfallen; Handy-App „Gen-EM NAdoku", Wear-Uhr „NAdoku" | erledigt (Android 0.11.0, Nr. 84 bis 86) | Archiv-2 7 |
| R64 | Herkunft und Gerät je Einsatz: Momentaufnahme an `missions` und `rest_segments`, `origin` mit sechs Werten, sichtbar im Dashboard | erledigt: Speicherung Web 14.0.0 (Nutzlast 9), Dashboard Web 20.47.0 (10c AP7); die Kachel Nr. 88 ist am 12.09.2026 verworfen | Archiv-2 7 |
| R65 | Store-Verteilung in zwei Stufen: Organisationskonto (D-U-N-S), interner Test-Track ab Schritt 6, Produktionsfreigabe als Welle 1; Play App Signing | gilt; Konto und Play App Signing 26.09.2026, Track mit 6 Teil C, Produktion im Betriebsübergang; Seitenladung signiert die Kette (E-PK-53) | `Konzept-Planung-v1.0.md`, E-PV-1 |
| R66 | Update-Weg ab v1.0: keine Selbstprüfung, kein Selbst-Update, Produktion nur auf Auslösung; Register beginnt bei v1.0 neu | gilt; Ausgeführte seit Web 20.39.0 im Protokoll (Q-P5c-53); `git pull` auf dem Server verworfen (E-KH-02); Neubeginn in P8 | `Konzept-Planung-v1.0.md`, E-PV-2 |
| R67 | Auslieferungskette: `main` → Staging, Tag → Produktion nach Pflichtfreigabe und Backup-Tor; Prüftor in Stufen; Rollback = voriger Tag | gilt; gebaut P5a, gehärtet Kette II (M1 21.09.2026), Prüfkette PK: Stufe 1 liest den Prüfbericht, Apps über `android-v`/`uhr-v` (E-PK-53) | `Konzept-Planung-v1.0.md`, E-PV-3; Konzepte Kette II und PK (Abschnitt 8) |
| R68 | Ein Repositorium, frisch, öffentlich: `gen-em/nadoku` (AGPL-3.0) ohne Historie; Altrepositorium wird nach einer Frist privat | gilt; Umzug in P8 mit dem Neuaufsetzen; Altrepositorium privat statt archiviert seit 30.12.2026 (R93) | `Konzept-Planung-v1.0.md`, E-PV-4 |
| R69 | R17-Review liest alles in zwölf Stücken mit Fable; Stück 1 Bedrohungsmodell; Funde in `Review-R17.md`, kritisch → Sofortpaket | umgesetzt; Stück 1 als Schritt 12 vor S11, Stücke 2 bis 12 als Schritt 12b danach (R86), abgeschlossen 01.11.2026; das Konzept ist gelöscht (`630756f0`) | `Konzept-Planung-v1.0.md`, E-PV-5 |
| R70 | Web-App-Manifest allein, kein Service Worker, mit 13; fertige Symbole, Name „NAdoku Web“; Nachweis am S24 und am iPhone | umgesetzt mit 13 (Web 28.3.0), Nachweis am Gerät offen; E-GV-05, -12, -13 | `konzepte/Konzept-GV-Gesicht-v1.0.md` |
| R71 | Drei Phasen vor v1.0: P6 Review, P7 Gesicht, P8 Schnitt — nacheinander, je ein Konzept | gilt; P6 in zwei Hälften um S11 (R86): Schritte 12, 12a, 12b, dann 13 und 14 | `Konzept-Planung-v1.0.md`, E-PV-7 |
| R72 | Doku-Neufassung: vier Dokumente nach Zielgruppe plus Vertrag, rund ein Drittel; Handbuch bleibt als `hilfe.php` in der Anwendung | umgesetzt mit 13; geändert 01.01.2027, E-GV-03, -07, -09 | `konzepte/Konzept-GV-Gesicht-v1.0.md` |
| R73 | Problemsammlung als S9 (Schritt 8), Konzept mit Fable | erledigt (S9, Web 15.7.0 bis 19.1.1) | `Konzept-Planung-v1.0.md`, E-PV-9 |
| R74 | Ordnungsprinzip: jede Funktion hat genau einen Ort (wer, woran, wie oft); Ausnahmen eine Ebene tiefer; wer baut, benennt den Ort (K1) | gilt, dauerhaft; (5) seit 23.09.2026: je Karte höchstens ein Satz, Erklärtext im Handbuch (E-P5c-06, -49) | Archiv-2 7 |
| R75 | Rolle „BetreiberIn": dritte Rolle, kann alles, was ein Admin kann, sieht allein den Block Betrieb; das letzte Konto ist unlöschbar | erledigt (S8 AP1); vierte Rolle Support seit 10c AP4 | Archiv-2 7 |
| R76 | Bedienhöhe in zwei Stufen: 44 px, am Zeigergerät ab 1024 px 36 px; Android bleibt bei 48 dp (R58) | erledigt (S8 AP7, Web 15.5.0) | Archiv-2 7 |
| R77 | Drei Backup-Begriffe: Backup, Konto-Backup, Komplett-Backup; Verben sichern, einspielen, wiederherstellen | erledigt (S8 AP2, AP3) | Archiv-2 7 |
| R78 | Krypto-Review vorgezogen; acht Beschlüsse: Sofortpaket 9a, S10, Zweitfaktor, CSP, Weg B als S11, Deploy-Tor, Photon-Schalter, Ersetzfenster 72 h | gilt; 9a, S10, Zweitfaktor (10c AP5, QR-Code E-P5c-41) und CSP (P5a AP4) erledigt; Weg B erledigt mit Schritt 12a (S11, 20.10.2026) | Krypto-Review vom 05.09.2026 (gelöscht 11.10.2026 mit R17-04, Git-Historie; Stand je Befund in `Review-R17.md` 3.4, gelöscht, `630756f0`), `Vorbereitung-Sicherheitspaket.md` |
| R79 | Geocoding abschaltbar je Installation und je Konto; Dienstadresse als Einstellung | erledigt (S9 AP2) | Archiv-2 7 |
| R80 | Ob ein Rettungsmittel Fähigkeiten führen darf, entscheidet sein Typ mit (`veh_caps_erlaubt()`) | erledigt (9d AP0, Web 20.3.0); Übersichten seit Schritt 15 nach Betriebsart und Fähigkeit (E-ZE-31); Nr. 198 nicht umgesetzt | Archiv-2 7 |
| R81 | Plattformprofil hosterneutral in zwei Stufen (Muss, Empfohlen); `install.php` und Status prüfen es | gilt; gebaut in P5a AP2 | `Vorbereitung-P5-Plattformprofil.md`, E-PP-01 bis -04 |
| R82 | Schritt 10 (P5) in drei Teilkonzepten 10a, 10b, 10c mit je eigener Freigabe und eigenem Prüfdokument | erledigt (10a PR #50, 10b PR #57, 10c PR #89) | Archiv-2 7 |
| R83 | Zentralisiert wird beim zweiten echten Verbraucher; Bibliothek statt Seite | gilt; Schritt 15 erledigt, das Register `tools/zaehlung/` misst es in Stufe 1 | Archiv-2 7 |
| R84 | Kein Schritt der Auslieferungskette geht ungeprobt auf Produktiv; wer einen Schritt hinzufügt, sagt, wodurch er geprobt wird | gilt | Konzept Kette II (gelöscht, `8854b86`), E-KH-17 |
| R85 | Die Kette des Tags N spricht mit dem Server der Fassung N−1; ein unbekanntes Feld ist `unbekannt`, nie eine erfundene Null | gilt | Konzept Kette II (gelöscht, `8854b86`), E-KH-19 |
| R86 | P6 in zwei Hälften um S11: Bedrohungsmodell als 12 vor 12a, Code-Review als 12b danach — S11 wird gegengelesen, der Code einmal, in Endfassung | gilt; entschieden 27.09.2026 (Betreiberin, Konzeptsitzung SR) | Abschnitt 3 („Warum so", Blöcke 12 und 12b) |
| R87 | Browserproben in Chromium, Firefox und WebKit ab Stufe neben und in Stufe 2, in klein Chromium; fehlt eine Engine, rot. Ausnahmen begründet; Safari von Hand | abgelöst durch R89 (umgesetzt mit PU-03, 01.11.2026); entschieden 19.10.2026 (Betreiberin), umgesetzt in Schritt 19 (abgeschlossen 20.10.2026) | Konzept DM (gelöscht, `3bedc25`), E-DM-01 bis -11 |
| R88 | Die Pakete von 12b (R17-18 bis -30) laufen mit Opus, Kryptographie eingeschlossen — K8 (Krypto mit Fable, E-PV-5 (7)) gilt für 12b nicht; das Review war Fable | umgesetzt mit 12b (01.11.2026); entschieden 21.10.2026 (Betreiberin, Freigaberunde) | `Review-R17.md` 2.1 (gelöscht, `630756f0`), E-R17-28 |
| R89 | Der Prüfumfang folgt der Berührung: drei Engines, zehn Breiten und alle Seiten nur bei Stylesheet-Berührung, Zehnerregel oder `haupt`; sonst schmal. Ersetzt R87 | umgesetzt in Schritt 20 (abgeschlossen 02.11.2026); entschieden 01.11.2026 (Betreiberin); E-PU-16 und -18 bestätigt 02.11.2026 | Konzept PU (gelöscht, `47a8567c`), E-PU-01 bis -19 |
| R90 | Vor v1.0 liegt, was v1.0 festschreibt oder Daten gefährdet; was nicht kommt, wird verworfen statt geparkt. Schritte PR, 21 (GR), 22 (BR5) vor 13 | gilt; entschieden 02.11.2026 (Betreiberin); Stand `verworfen` in `Backlog-Erledigt.md` ersetzt `nicht umsetzen`; Zuordnung in den Kopfzeilen | `Vorbereitung-Backlog-Einordnung.md`, E-BE-01 bis -07 |
| R91 | Nach jedem Merge auf `main` prüft die Arbeitsumgebung auf Staging die Prüflisten-Punkte „Claude" und „beide", mit eigenem BetreiberIn-Konto | gilt; entschieden 02.11.2026 (Betreiberin) | `Pruefablauf.md` 2.4, `Pruefliste.md` (Spalte „Wer") |
| R92 | Audit KA als Sofortpunkt 28 vor 13: alle 43 Befunde werden behoben; Bindung und Herkunft der Chiffretexte in einem Zug, vor v1.0 | gilt; entschieden 10.11.2026 (Betreiberin); KA umgesetzt bis Web 27.0.0 | Konzept KA (gelöscht, `ef2a12ad`), E-KA-04 bis -07 |
| R93 | Logos und Farben liegen ab v1.0 nur im Branding-Repo; `gen-em/nadoku` trägt ein neutrales Set, Auslieferungen holen das eigene | gilt; entschieden 30.12.2026 (Betreiberin); Umsetzung mit 14, nach 13 | `konzepte/Konzept-MB-Markenset-auslagern.md` |

## 8. Erledigt

Eine Zeile je Schritt; Prüfzahlen stehen im Prüfdokument, der Volltext in
`Rahmenplan-Archiv-2.md` 8. `5e501ae` ist der letzte Stand der Dokumente, die
die Aufräumfassung vom 24.09.2026 gelöscht hat (Archiv-2, Verlaufszeile 110).

| Kennung | Versionen | Datum · PR | Konzept (letzter Commit) | Prüfdokument | Kern |
|---|---|---|---|---|---|
| P0 — Aufräumen | Web 7.1.0–7.2.0 | 23.08.2026 · PR #1, #2 | nicht im Repositorium | — | Toter Code raus, Seitenhülle an einer Stelle, Stylesheet entdoppelt; Prüfmittel `tools/stilvergleich/`; 43 Restfunde als Nr. 21 |
| Sofortpaket Nr. 22 | Web 7.2.1 | 23.08.2026 · PR #3 | — (R20) | `erledigt/Pruefung-Sofortpaket-22.md` | Altersfeld in den Einsatztabellen maskiert — Skriptausführung über den Import war möglich |
| P1 — Referenzdatensatz und Demo-Konto | Web 7.2.2–7.3.1 | 23.08.2026 · PR #4 | `erledigt/Konzept-P1.md` | `erledigt/Pruefdokument-P1.md` | Generierter Datensatz (16 Diensttage, 87 Einsätze), Demo-Konto mit Reset, Kreislaufvergleich als Regressionsnetz |
| S1 — Sicherung und Import | Web 8.0.0 | 24.08.2026 · PR #5 | `erledigt/Konzept-S1-Sicherung-Import.md` | `erledigt/Pruefdokument-S1-Sicherung-Import.md` | Papierkorb in beiden Sicherungen, CSV-Kreislauf auf 0, Prüfmittel Wiederherstellungsprobe (R27) |
| P2 — Terminologie | Web 8.0.1 | 25.08.2026 · PR #6 | `erledigt/Konzept-P2-Terminologie.md` | `erledigt/Pruefdokument-P2-Terminologie.md` | Wortlaut Land/Luft neutral in Oberfläche und Doku; Prüfmittel Wortliste (R28) |
| P3 — Oberflächen-Redesign | Web 9.0.0–9.14.0 | 30.08.2026 · PR #7, #8, #10 | `erledigt/Konzept-P3-Oberflaeche.md` | `erledigt/Pruefdokument-P3-Oberflaeche.md` | Mobil-first-Oberfläche mit `Design.md`, Tabler-Symbole vendoriert, Fußzeile mit Rechtstexten (R32), Kontoseite als Drehscheibe |
| Uhr-Auslieferung | Uhr 1.8.1–2.0.0, Web 9.15.0 | 31.08.2026 · PR #9, #11 | kein Konzept (R47, R48) | — | 99 Geräte, Gerätekennung beim Koppeln (R42), Name NAdoku mit echter Anwendungs-ID; Prüfmittel `tools/uhr-pruefstand/` |
| S2 — Mengen, Spuren, Sicherung | Web 10.0.0–12.2.0 | 01.09.2026 · PR #15 | `erledigt/Konzept-S2-Mengen-Spuren-Sicherung.md` | `erledigt/Pruefdokument-S2-Mengen-Spuren-Sicherung.md` (Prüfliste offen, 6.3) | Spurpunkte als Blob SPUR1 über `spur_lib.php`, Container Fassung 4, Sicherungsziele, Komplettsicherung, Messstand (R35) |
| Zweite Rückmeldungsrunde | Web 12.2.1 | 01.09.2026 · PR #16 | — | — | Dateifeld mittig, Dateiname in den Abschlussmeldungen, Warnzeichen für `warn`; Nr. 56 |
| S3 — Oberflächen-Nacharbeit | Web 12.2.2–12.4.2 | 02.09.2026 · PR #17 | `erledigt/Konzept-S3-Oberflaechen-Nacharbeit.md` | `erledigt/Pruefdokument-S3-Oberflaechen-Nacharbeit.md` | Abstandsregel in `Design.md` 6, Ortsfeld sucht beim Tippen, Demo-Konto auf der Kontoseite gesperrt, Markerversatz behoben |
| 1 — S4 Merge | Web 12.8.0, Android 0.7.7 | 02.09.2026 · PR #22 | `Konzept-S4-Handy-Uhr-Client.md` (bleibt für Schritt 6) | Prüfliste S4 abgearbeitet 24.09.2026 | Der S4-Zweig auf `main`: Android-Handy und Wear-Uhr, Schneidewerkzeug, GPX-Import |
| 2 — S6 Gerätekennung und Schlüsselfrist | Web 12.9.0–12.9.2 | 02.09.2026 · PR #23, #24 | keins (R42, R44) | — (Abnahme offen, 6.1) | Gerätekennung in drei Spalten, 325 Teilenummern auf 173 Modelle, Inaktivitätsfrist des Inhaltsschlüssels (R44) |
| 3 — S5 Konzept | — | 03.09.2026 | Konzept S5, gelöscht 24.09.2026 (`5e501ae`) | — | E-R49-1 bis -8 ausgearbeitet; Freigabe mit E-S5-32 bis -47 |
| S7 — Backup-Begriff (Schritt 4) | Web 12.9.3–12.9.4 | 03.09.2026 · PR #27 | `Umstellung-Backup.md`, gelöscht (`7057e7b`) | gelöscht 24.09.2026 (`5e501ae`) | „Sicherung" heißt überall „Backup" (642 → 167 Stellen in `server/`); dabei Nr. 89: das geplante Komplett-Backup lief nie |
| S5 — Kopplung umgekehrt (Schritt 5) | Web 13.0.0–13.2.0, Uhr 3.0.0; Paket E Android 0.8.0–0.10.2 | 03.09.2026 · PR #28, #29, #31 | drei Konzepte, gelöscht (`5e501ae`) | gelöscht (`5e501ae`) | Das Gerät zeigt den Code, das Web nimmt ihn, das Gerät bestätigt; Geräteschlüssel als SHA-256 (E-S5-42); Wartungsmodus (Paket W); Ortungswächter und Dienstende der Handy-App |
| S4-Rest, Teile A bis C (Schritt 6) | Web 13.3.0–14.2.2, Android 0.11.0–0.13.0 | 04.09.2026 · PR #33 | Konzept S4 bleibt (Teil C offen); Konzept R64 gelöscht 24.09.2026 (`5e501ae`) | gelöscht 24.09.2026 (`5e501ae`) | Kopplungsmodul auf 1a, feste Server-Adresse (R63), Herkunft und Gerät je Einsatz (R64, Nutzlast 9), Play-Console-Vorbereitung |
| Uhr-Korrekturen vom Gerät | Uhr 3.0.1–3.0.2 | 05.09.2026 · PR #34 | — | — | Sync-Seite mit UP verlassen; `_fremdKey` blockierte START nach der Sync-Seite |
| S8 — Einstellungen, Verwaltung und Betrieb (Schritt 7) | Web 15.0.0–15.5.1 | 06.09.2026 · PR #35 | gelöscht (`fc470b0`) | gelöscht 24.09.2026 (`5e501ae`) | Drei Blöcke Einstellungen, Verwaltung, Betrieb; Rolle BetreiberIn (R75); Wartungsseite aufgelöst; zwei Bedienhöhen (R76); Ordnungsprinzip (R74) |
| 9a — Sofortpaket Sicherheit | Web 15.6.0, Android 0.14.0; dazu Uhr 3.1.0, Android 0.15.0 | 08.09.2026 · PR #37 | `Vorbereitung-Sicherheitspaket.md` (bleibt, R78) | gelöscht 24.09.2026 (`5e501ae`) | Rundenzahl 600 000, Login-CSRF, Ersetzfenster 72 h, Weg C, Integritätswache; Android: Klartextverbot im Release, Absenderprüfung, Prüfsumme der Gradle-Verteilung |
| S9 — Einsatzbearbeitung und Rettungsmittel (Schritt 8) | Web 15.7.0–19.1.1 | 10.09.2026 · PR #38, #39 | gelöscht 24.09.2026 (`5e501ae`; letzter inhaltlicher Commit `3e9849c`) | gelöscht 24.09.2026 (`5e501ae`) | Geocoder mit Kontoschalter, Rettungsmittel mit Typ und Kurznamen, Standort zuerst, Notizen des Einsatzes verschlüsselt (Nr. 109), Schloss und Klartext-Hinweis |
| Backlog-Runde 1 (Schritt 9) | Web 19.1.2 | 12.09.2026 · PR #40 | keins | — | Sieben Punkte (38, 93, 97, 151, 153, 156, 167); Nr. 171: im Wartungsmodus kam niemand mehr herein |
| Backlog-Runde 2 (Schritt 9) | Web 19.2.0–19.3.0 | 12.09.2026 · PR #41, #42 | keins | gelöscht 24.09.2026 (`5e501ae`) | Fünf Punkte (118, 119, 120, 125, 126); Nr. 57 vermessen, Nr. 174 gefunden |
| Backlog-Runde 3 (Schritt 9) | Web 19.3.1 | 13.09.2026 · PR #43 | gelöscht 24.09.2026 (`5e501ae`) | gelöscht 24.09.2026 (`5e501ae`) | Sieben Punkte; Gruppe „Zusagen" in der Vollständigkeitsprüfung; der Prüfstand der Arbeitsumgebung entstand hier |
| Mockup-Runde 9c | Web 19.4.0–19.6.0 | 14.09.2026 · PR #44 | gelöscht 24.09.2026 (`5e501ae`) | gelöscht 24.09.2026 (`5e501ae`) | Nr. 41, 42, 45, 124: Importvorschau, Chips mit Symbolen, dritte Kartengröße, Aktionsblatt; drei Motoren für Bilderlauf, Klickprobe und Stilvergleich (Nr. 183) |
| S10 — Sicherheit (Schritt 9b) | Web 19.7.0–20.2.1 | 14.09.2026 · PR #45, #46 | gelöscht (`a00f6b5`) | gelöscht 24.09.2026 (`5e501ae`) | Server-Anteil am Datenschlüssel (`kdf_anteil`, HKDF), Schlüsselblatt, Adminpakete versiegelt, `ftp` abgeschafft; Betriebsposten in 6.1 |
| Demo-Ausbau 9d | Web 20.3.0 | 15.09.2026 · PR #48 | gelöscht 24.09.2026 (`5e501ae`) | gelöscht 24.09.2026 (`5e501ae`) | Referenzbestand 16 → 21 Diensttage, 88 → 106 Einsätze mit den S9-Typen im Betrieb; R80 |
| P5a — Kette und Fundament (Schritt 10a) | Web 20.4.0–20.15.2 | 16.09.2026 · PR #49, #50 | gelöscht (`bcbb04f`) | gelöscht 24.09.2026 (`5e501ae`) | `main` deployt auf Staging, ein Tag mit Pflichtfreigabe und Backup-Tor auf Produktiv; Plattformprüfung, Torwächter, CSP-Kopfzeilen, Mail-Warteschlange, Mengenbremse |
| P5b — Konto und Registrierung (Schritt 10b) | Web 20.15.3–20.24.0 | 18.09.2026 · PR #57 (danach #58, #59, #60) | gelöscht 24.09.2026 (`5e501ae`) | gelöscht 24.09.2026 (`5e501ae`) | Protokoll-Schreibweg, Konto-Lebenszyklus in `konto_lib.php`, Selbstregistrierung in drei Betriebsarten, Einwilligungen, Selbstlöschung, Handbuch ohne Anmeldung, Erststart |
| 16 — Sitzungsablage | Web 20.26.0 | 20.09.2026 · PR #61, #62 | gelöscht 24.09.2026 (`5e501ae`) | gelöscht 24.09.2026 (`5e501ae`) | Die Anwendung legt `.sitzungen/` selbst an (`0700`), Rückfall mit Anzeige, achter Schutzlistenpfad der Auslieferung |
| 15 — Zentralisierung | Web 20.27.0–20.37.0 | 23.09.2026 · PR #74 | gelöscht 22.09.2026 (`1c21bea`) | gelöscht 24.09.2026 (`5e501ae`) | Zehn Wege mit genau einem Eingang (`konfig()`, `sitzung_starten()`, `db_transaktion()`, `mf_spalten()`, `EdApi`, `EdFormat` …); Register `tools/zaehlung/` als Stufe-1-Schritt (R83) |
| RP — rote Proben der Nebenstufe | nur Werkzeug | 23.09.2026 · PR #83 | gelöscht 24.09.2026 (`5e501ae`) | gelöscht 24.09.2026 (`5e501ae`) | Neun von 36 Proben waren rot, keine ein Fehler der Anwendung; Nebenstufe 36 grün in 1 239 s (Nr. 292) |
| TB — Produktionstor vergleicht Baum statt Commit | nur Werkzeug | 23.09.2026 · PR #77 | gelöscht (`a72c7df`) | gelöscht 24.09.2026 (`5e501ae`) | Ein Tag wartet nicht mehr auf eine zweite Messung; Job `Schon gemessen?` auf `main`; „Require branches to be up to date" (TB-M1, Nr. 285) |
| BR — Bestandsriegel | nur Werkzeug | 24.09.2026 · PR #85, #86 | gelöscht (`d4e96e6`) | `Pruefdokument-BR-Bestandsriegel.md` (P-BR-05, -06, -08, -09 offen) | `tools/quelltext/bestand.py` misst den Werkzeugbestand in elf Regeln; 57 Befunde → 0; `Pruefablauf.md` 6.12 (Nr. 293) |
| P5c — Rollen, Sicherheit, Betriebslage (Schritt 10c) | Web 20.38.0–21.1.3 | 26.09.2026 · PR #89, #90 (Tag offen, 6.1) | gelöscht 25.09.2026 (`ae829e6`; mit Konzept RW) | Prüfdokumente P5c (P-P5c-01 bis -45) und RW (P-RW-01 bis -05) | Umgebungsbanner, Protokoll mit Archiv, Reiter System, Rolle Support, Zweitfaktor mit Rückweg, Health-Endpunkt, Statistik nach R38, Rückbau von R39, Ein-Satz-Regel |
| BV — Vorgriff auf Backlog-Runde 4 | nur Werkzeug | 26.09.2026 · PR #87 | gelöscht 26.09.2026 (`8e29cf0`) | `Pruefdokument-BV-Backlog-Vorgriff.md` (P-BV-04, -07, -09 offen, 6.1) | Nr. 184, 274, 40, 214, 194 erledigt, 222, 270, 281, 212 ausgetragen, 150 zum Teil; Verschlüsselungsumfang in 18 Doku-Stellen nachgezogen (Abfahrtort); zwei Nummernkollisionen (F-BV-14, -18) → Nr. 339; E-BV-01 bis -20 |
| AR — Android-Runde | Android 0.16.0 | 26.09.2026 · PR #88 | gelöscht 26.09.2026 (`956c370`) | `Pruefdokument-AR-Android-Runde.md` (Gerätetests offen, 6.1) | AGP 9.4.1, Kotlin 2.4.20, API 37 in beiden Modulen, Lint 0/0 (vorher 14); `kontraste.py` prüft seine Vollständigkeit (Nr. 116, Android-Hälfte); Nr. 284 nachgereicht (P-PK-28); Emulator für Handy und Wear OS 7 (Nr. 337); E-AR-01 bis -14 |
| 17 — Backlog-Runde 4 (Konzept R4) | Web 21.1.4–21.6.1, Android 0.16.1–0.17.0 | 28.09.2026 · PR #94 | gelöscht 28.09.2026 (`a6908a8`) | `Pruefdokument-R4-Backlog-Runde-4.md` (P-R4-05 bis -23 offen, 6.1) | 27 Pakete; Ziel 17: 45 erledigt, 10 umgehängt, neu 340–347; Nummernriegel, Erzeuger als Riegel, `days.created_at`, Statistik mit Diagrammen, Zeitraumübersicht schneller |
| SD — Steuerungsdokumente schneiden | nur Werkzeug | 26.09.2026 · PR #92 | gelöscht 26.09.2026 (`831e3e7`) | `Pruefdokument-SD-Steuerungsdokumente.md` (3.1–3.5 offen; P-SD-20 in Konzept 17) | Rahmenplan in drei Dateien (Kopf 15 Zeilen), Backlog mit Kopfzeilen und Erledigt-Datei (keiner über 20 Zeilen), `tools/steuerung/` als Riegel in Stufe 1 (20 Decken); Nr. 177, 193, 196, 199, 294 |
| Kette II — Härtung der Auslieferungskette | nur Werkzeug; dazu Android 0.15.1 | 21.09.2026 · PR #65, #66, #68 | gelöscht 29.09.2026 (`8854b86`) | `Pruefdokument-Kette-Haertung.md` (2c, 4a, 9, 27, 28 offen, 6.1) | Zeiger `produktion` und Wache, Tor und Zielprobe, F3 behoben, eine Schrittfolge für beide Umgebungen, Überspringen ist rot, Hotfix-Weg; M1 21.09.2026 (`web-v20.26.3`) |
| PK — Prüfkette | Web 20.37.1 (PK-04), sonst nur Werkzeug | 29.09.2026 · PR #67, #70–#72, #75, #81, #82, #96 | gelöscht 29.09.2026 (`80efce0`) | `Pruefdokument-PK-Pruefkette.md` (Abnahmen nach dem Merge, 6.1) | Station B mit Prüfstand und Bericht, Stufe 1 liest ihn gegen, Werkzeuge 49 → 15 Ordner, Stufe 2 schlank, Apps über Tag mit Signatur; PK-M2 29.09.2026 (Lauf 101) |
| 12 — Bedrohungsmodell (Review R17, Stück 1) | keine (`docs/`, zwei Zeilen `tools/quelltext/`) | 11.10.2026 · PR #103 | `Review-R17.md` blieb für 12b (E-R17-02), Stand `30d7226` | `Pruefdokument-R17-Review.md` (P-R17-03 bis -05 offen, 6.1) | `docs/Bedrohungsmodell.md`: 5 Werte, 16 Lagen, 13 Zusagen mit Grenze, 20 Restrisiken; 31 Befunde (5 hoch) für 12b; Nr. 146 erledigt, 370 und 371 neu |
| 18 — Sicherheitsrunde II (Konzept SR) | Web 21.7.0–21.14.0 | 05.10.2026 · PR #95, #101 | gelöscht 05.10.2026 (`0cbc19d`) | `Pruefdokument-SR-Sicherheitsrunde-II.md` (P-SR-04 bis -20 außer -15 offen, 6.1) | 9 Pakete, 2 Fable-Lesungen: Sitzungsbindung, Gerät merken, frischer Code, Passkeys, Schlüsselwechsel, Notzugang, `ingest.php` ohne Deadlock, Rechenaufgabe; Ziel 18: 10 erledigt, 1 umgehängt |
| 19 — DM: drei Engines (R87) | Web 23.0.1, sonst Werkzeug | 20.10.2026 · PR #112–#114 | gelöscht (`3bedc25`) | `Pruefdokument-DM-Drei-Motoren.md` (P-DM-02, -03, -06 offen, 6.1) | Firefox und WebKit im Setup, Start über `motor.mjs` mit Register und Riegel; ab `neben` und in Stufe 2 dreifach (Stufe 2 auf 24.04, Nr. 393); Nr. 390 erledigt |
| 12a — S11: Ortsdaten verschlüsselt (Weg B, R78) | Web 22.0.0–23.0.0, Uhr 4.0.0, Android 0.18.0 | 20.10.2026 · PR #106, #111 | gelöscht (`0a6b926`) | `Pruefdokument-S11-Ortsdaten.md` (Gerätetests und Staging-Wege offen, 6.1) | Konto-Schlüsselpaar; Gerätehülle für Spur, Phasenorte, Reanimation; Zielklinik im `pat_blob`; Spurfunktionen im Browser; Klartext weg; Nr. 43, 53, 161 |
| 12b — P6: Review und Bereinigung (R17-05 bis -30) | Web 23.0.2–23.6.0, Uhr 4.0.0–4.1.1, Android 0.18.0–0.18.2 | 01.11.2026 · PR #118, #122, #123, #125 | gelöscht (`630756f0`) | `Pruefdokument-R17-Review.md` (offen, 6.1) | Review in elf Stücken, 59 Befunde, kein kritischer; Kette, Pfeffer, Uhr, Server, Sicherung, Android, `CryptoKey`, Herkunft, Doku, Kommentare, Seitenaufbau |
| 20 — PU: Prüfumfang (R89) | nur Werkzeug | 02.11.2026 · PR #124, #126, #127 | gelöscht (`47a8567c`) | `Pruefliste.md` 2, 12 (P-PU-01 bis -10) | Umfang schmal oder voll (Zehnerregel, `--voll`), Engines, Breiten, Seiten je Berührung; `hinweis`; ererbter Bericht; Steuerung aus dem Tor; Erzeuger vor dem Riegel; eine Prüfliste statt dreizehn Prüfdokumente |
| PR — Prüfmittel | nur Werkzeug | 02.11.2026 · PR #133 | gelöscht (`a1ce3b65`) | `Pruefliste.md` 12 (P-PR-01 bis -03) | Freigabeprobe brach nach der Anteilprobe ab: Rückweg von `konfig_stellen` wartet auf den OPcache des Webservers (Nr. 403); `nummern.py` im offenen Merge (352); Zweitfaktorprobe räumt ab (385); Muster für beide Werkzeugdateien (460) |
| 22 — BR5: Backlog-Runde 5, Web | Web 23.6.3–23.7.3 | 04.11.2026 · PR #141, #148 | gelöscht (`778b7953`) | `Pruefliste.md` 3, 8, 10 | Anlegemarke für Kontopaar und Rückweg, eine Passwortprüfung, `post_text()`, Mail-Absagen, Deadlock in `protokoll()`, APK nach Gerät; neu 480, 481 |
| 23 — BR6: Backlog-Runde 6 | Web 23.7.4–23.7.7, Uhr 4.3.2, Android 0.21.0 | 04.11.2026 · PR #150 | gelöscht (`e62c7632`) | `Pruefliste.md` 9, 10 | Wartungslauf auf MySQL, Demo-Marke, Mail-Absage, Formularabstand, Sync-Zeile Venu 3s, Frist des Handypuffers, Prüfstand im Arbeitsbaum, Rundlauf mit Schlüsselpaar; Schemaprobe Fall 8; neu 500 |
| 24 — RD: Referenzdatensatz und Demo, alle Spurfälle | Web 23.8.0–23.8.2 | 05.11.2026 · PR #152 | gelöscht (`99d82b32`) | `Pruefliste.md` 9 | Fixture wieder erzeugbar, alle Spurfälle in Referenz und Demo; Reset packt Stufe 2/3; Rücknahme und Fälligkeit berichtigt; Riegel `fixtureabgleich`; keine Gerätewarnung nach Reset; neu 510 |
| 27 — OF: Oberflächenrunde (Gerüst NV, 37 Punkte) | Web 23.12.0–24.9.1 | 09.11.2026 · PR #159 | gelöscht (`3bd5282`) | `Pruefliste.md` 5 bis 10 | Bereichszeile und Rahmenkarte; drei Regeln je Seite mit Messung im Bilderlauf; Klappkarte, Datumsfeld, Wahlkarten, Koppel-Dialog; Betrieb „Probleme zuerst“; Einsatz und Transport im Feldkatalog; Mond/Sonne; vier volle Läufe, 3 und 4 grün; Nr. 530 |
| 26 — MA: Markenabgleich mit dem Branding-Repo | Web 23.9.0–23.11.3, Android 0.21.1–0.22.0, Uhr 4.3.3 | 07.11.2026 · PR #156 | gelöscht (`57ef0f0`) | `Pruefliste.md` 7 bis 10 | Marke aus `gen-em-branding`; Aktion Dunkelblau, Hauptaktion Orange; Dark Mode; axe-core 0 Verstöße |
| BR7 — Backlog-Runde 7 | nur Werkzeug | 06.11.2026 · PR #154 | gelöscht (`063eb827`) | — (kein Handpunkt) | Schemaprobe auf einer Kopie von `server/` (Nr. 510); Bedienprobe misst den Nachladeknopf auf 390 px statt P-R4-17; Prüfrunde auf Staging, Zeiger `produktion` 26 h fehlend, jetzt mit Löschsperre |
| 21 — GR: Geräterunde | Uhr 4.2.0–4.3.1, Android 0.19.0–0.20.0 | 02.11.2026 · PR #136 | gelöscht (`129604f2`) | `Pruefliste.md` 10 | Antwortauswertung nach der Fehlertabelle im Vertrag (403, 429, 503, 507), Neukoppeln mit Schlüsselbindung gegen fremde Konten, Senden nach Reaktivieren, Sync-Seite ohne Überlappung; ausgeliefert noch nicht (Tags offen); neu 470, 471 |
| 28 — KA: Sicherheitspaket | Web 24.11.0–27.0.0, Android 0.23.0–0.27.1, Uhr 6.0.0–6.0.1 | 19.11.2026 · PR #165–#192, PR KA-07 | gelöscht (`ef2a12ad`) | `Pruefliste.md` 1, 5, 6, 10 | 43 Befunde behoben; Chiffretexte gebunden, Gerätedaten mit Herkunft, Standbuch, Kopplung mit Vergleichswert; seit Web 27 kein Altformat; Garmin bei KG |

## 9. Pflege dieses Dokuments

- **Rahmenplan schreiben — an vier Anlässen, sonst nicht** (Konzept SD,
  E-SD-15): (1) ein Schritt beginnt oder endet, (2) eine Programmentscheidung
  fällt, (3) die Reihenfolge ändert sich, (4) eine Zuarbeit entsteht oder ist
  erledigt. Arbeitspakete, Befunde, Messungen und Abnahmen stehen im
  Statusblock des Konzepts und im Prüfdokument (`CLAUDE.md` 2, Punkt 5).
- **Keine Berichtigung im Text.** Wer etwas Falsches findet, ersetzt es an
  Ort und Stelle und schreibt in die Verlaufszeile, was falsch war. Kein Satz,
  der einen früheren Wortlaut zitiert, kein Blockquote, kein Werdegang.
- **Der Kopf hält höchstens 15 Zeilen**; die übrigen Decken misst
  `tools/steuerung/decken.py` im Prüfstand, als Hinweis (die Zahlen stehen dort). Jede Änderung ist eine
  Verlaufszeile mit der nächsten Fassungsnummer; der Kopf trägt die Nummer.
- **Der Stand von `main` wird GEMESSEN, nicht fortgeschrieben:** vor jeder
  Fassung `git fetch origin main`, die drei Versionsnummern **auf
  `origin/main`** ablesen (`server/version.php`, `watch/source/Const.mc`,
  `android/version.properties`), die offenen Pull Requests und
  `git log origin/main --merges` ansehen. Ohne `fetch` ist es eine Vermutung.
- **Status** eines Schritts: die Fahrplanzeile (offen · Konzept · freigegeben
  · Umsetzung · gebaut · gemergt · blockiert, Datum, Verweis); nach der
  Freigabe des Abschlusses eine Zeile in Abschnitt 8, die Reste nach 6, der
  Backlog in die Kopfzeilen — und die Fahrplanzeile geht. **Kein Konzept ohne
  Fahrplanzeile** (E-SD-09).
- **Programmentscheidungen** bekommen die nächste R-Nummer in Abschnitt 7;
  der Statussatz wird ersetzt, nicht ergänzt; die Begründung steht im
  Konzept. Nie umnummerieren. **Die Archive werden nicht fortgeschrieben.**
  Backlog-Nummern, Kennungen und R-Nummern bleiben, wie sie sind.

## 10. Änderungsverlauf

Der Verlauf steht in `Rahmenplan-Verlauf.md` (eine Zeile je Fassung ab 125);
die Fassungen 16 bis 124 in `Rahmenplan-Archiv-2.md` 10, die Fassungen 1
bis 15 in `Rahmenplan-Archiv.md`.
