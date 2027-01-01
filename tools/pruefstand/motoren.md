# Register der Browserwerkzeuge — welche Engine, auf welchem Weg

**Jede Browserprobe kann in Chromium, Firefox und WebKit laufen**, und sie
tut es dort, wo die Engines sich unterscheiden können (R89, seit PU-03;
`docs/Pruefablauf.md` 1, Grundsatz 8). Diese Datei sagt je Werkzeug unter
`tools/`, das einen Browser startet, **wie** es dahin kommt. Gelesen wird sie
vom Bestandsriegel, Regel `motoren` (`tools/quelltext/bestand.py`, Stufe 1):
Ein Browserwerkzeug ohne Zeile ist rot, eine Ausnahme ohne Grund auch.

Die Wege:

- **Probe: NAME** — der Prüfstand fährt die Probe `NAME` aus
  `pruefablauf.json` je verlangter Engine (`"motoren": true`,
  `MOTOR=chromium|firefox|webkit`; welche, sagt `auswahl.py --motoren`).
- **Helfer** — kein eigener Lauf; es läuft in der Engine dessen, der es ruft
  (`MOTOR` aus der Umgebung).
- **von Hand** — kann alle drei (`--motor`), aber kein Prüfstand ruft es.
- **nur Chromium** — misst etwas, das es nur in Chromium gibt; der Grund steht daneben.
- **kein Test** — erzeugt etwas, prüft nichts.

Gestartet wird über `starten()` aus `tools/motor.mjs`, das auch die Engine und
ihre Fassung ins Protokoll schreibt (`Motor: firefox 157.0`). Ein eigenes
`.launch(` ist nur bei „nur Chromium" und „kein Test" erlaubt — wer an
`starten()` vorbeigeht, verliert in WebKit auch die drei Eigenheiten, die es
dort zurückhält und am Ende zählt: die Wiederholung bei „internal error"
(E-DM-10), den CSP-Bericht nach einem Screenshot und den abgebrochenen Abruf
beim Seitenwechsel (beide Nr. 393). Eine vierte fängt die Bedienprobe selbst: eine
WebKit-Seite, die stumm wird — Neuanmeldung der Rolle vor dem Weg, einmalige
Wiederholung des Wegs nach einer Zeitüberschreitung (Nr. 393).
`pruefen.sh` nennt die Zahlen je Probe.

| Werkzeug | Weg | Grund |
|---|---|---|
| `tools/bedienprobe/probe.mjs` | Probe: bedienprobe | Zwei Stücke nur in Chromium (E-DM-05), in Firefox und WebKit benannt: der Weg `einstellungen-profil-passkey` (virtueller Authenticator über CDP) und im Weg `betrieb-server-schluesselwechsel` die Seitenzahl des Schlüsselblatts (`page.pdf()`) |
| `tools/barrierefreiheit/probe.mjs` | Probe: barrierefreiheit | alle drei Engines vollständig (seit Schritt 26, Nr. 524) |
| `tools/screenshots/aufnehmen.mjs` | Probe: bilderlauf | dazu `bilderlauf-dunkel`, nur in Chromium: gesucht wird eine Farbe in der falschen Rolle, und die ist in jeder Engine dieselbe (Nr. 521) |
| `tools/stilvergleich/stilvergleich.js` | Probe: stilvergleich | |
| `tools/proben/abmelden/pruefe.mjs` | Probe: abmelde-probe | |
| `tools/proben/container/probe.mjs` | Probe: containerprobe | |
| `tools/proben/csp-browser/browserprobe.mjs` | Probe: browserprobe-csp | |
| `tools/proben/freigabe/probe.mjs` | Probe: freigabeprobe | |
| `tools/proben/frist/pruefe.mjs` | Probe: fristprobe | |
| `tools/proben/gpx/probe.mjs` | Probe: gpxprobe | |
| `tools/proben/huelle/probe.mjs` | Probe: huellenprobe | `--drossel` geht nur in Chromium (CDP, E-DM-05); der Prüfstand fährt ohne |
| `tools/proben/huelle/ortsdaten_probe.mjs` | Probe: huellenprobe | über `probe.sh`, seit KA-10 |
| `tools/proben/kontopaar/probe.mjs` | Probe: kontopaarprobe | |
| `tools/proben/notfallblatt/probe.mjs` | Probe: notfallblattprobe | |
| `tools/proben/ortsdaten/probe.mjs` | Probe: ortsdatenprobe | |
| `tools/proben/rueckweg/probe.mjs` | Probe: rueckwegprobe | |
| `tools/proben/wartungslauf/probe.mjs` | Probe: wartungslaufprobe | |
| `tools/referenzdatensatz/browser/kreislauf_csv.mjs` | Probe: kreislauf-csv | |
| `tools/referenzdatensatz/browser/kreislauf_edbak.mjs` | Probe: kreislauf-edbak | |
| `tools/referenzdatensatz/einspielen/passwort_setzen.mjs` | Helfer | gerufen von `kreislauf.py`, `pruefkonto.py`, `einspielen.py` und `messen.py`; läuft in deren Engine |
| `tools/messstand/browserprobe.mjs` | nur Chromium | Die Grundlinie ist gedrosseltes Chromium, und die CPU-Drossel gibt es nur über CDP (E-DM-06) |
| `tools/messstand/einspielen.mjs` | nur Chromium | wie `browserprobe.mjs` (E-DM-06) |
| `tools/erzeugen/handbuchbilder.mjs` | kein Test | nimmt die Bilder der Weboberfläche für das Handbuch auf |
| `tools/erzeugen/logos.mjs` | kein Test | holt die Favicons aus dem Branding-Repo, rastert die Bildmarke (PNG) |
| `tools/proben/kopplung/rundlauf.mjs` | von Hand | kein Prüfstand ruft ihn (Nr. 391) |
| `tools/proben/anteil/betriebslauf.mjs` | von Hand | kein Prüfstand ruft ihn (Nr. 391) |
| `tools/proben/anteil/umstellungslauf.mjs` | von Hand | kein Prüfstand ruft ihn (Nr. 391) |
| `tools/proben/komplett/klickweg.mjs` | von Hand | kein Prüfstand ruft ihn (Nr. 391) |
| `tools/referenzdatensatz/browser/angriffswerte.mjs` | von Hand | kein Prüfstand ruft ihn (Nr. 391) |
| `tools/referenzdatensatz/browser/csv_import.mjs` | von Hand | kein Prüfstand ruft ihn (Nr. 391) |
| `tools/referenzdatensatz/browser/demo_bremse.mjs` | von Hand | kein Prüfstand ruft ihn (Nr. 391) |
| `tools/referenzdatensatz/browser/demo_fassung2.mjs` | von Hand | kein Prüfstand ruft ihn — misst den Demo-Bestand mit umgelegter Weiche (Nr. 563, KA-13) |
| `tools/referenzdatensatz/browser/demo_pruefen.mjs` | von Hand | kein Prüfstand ruft ihn (Nr. 391) |
| `tools/referenzdatensatz/browser/papierkorb_misch.mjs` | von Hand | kein Prüfstand ruft ihn (Nr. 391) |
| `tools/referenzdatensatz/browser/referenz_export.mjs` | von Hand | kein Prüfstand ruft ihn (Nr. 391) |
| `tools/referenzdatensatz/einspielen/sichtpruefung.mjs` | von Hand | kein Prüfstand ruft ihn (Nr. 391) |
