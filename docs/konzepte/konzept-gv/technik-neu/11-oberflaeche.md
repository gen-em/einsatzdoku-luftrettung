## Oberfläche {#oberflaeche}

Farben, Abstände und Bausteine beschreibt `Design.md`. Hier steht das Verhalten, das beim Ändern bricht.

### Gerüst und Grundlagen {#geruest}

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

### Karten {#karten}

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

### Ortsfeld {#ortsfeld}

Das Feld nimmt Adressen (Photon, §geocoder) und vier Koordinatenschreibweisen (Dezimalgrad, Grad und Dezimalminuten, Grad,
Minuten und Sekunden, Plus-Code). `locparse.js` erkennt sie ohne Netz und bietet sie in derselben Vorschlagsliste an.

Bestätigte Koordinaten stehen als Chip unter dem Feld, die Werte in `#loclat` und `#loclon`. **Tippen leert sie nicht:**
Wer den Koordinaten einen Namen gibt, verlöre sie sonst beim ersten Buchstaben. Entfernt werden sie am Kreuz oder durch
einen anderen Vorschlag; solange sie stehen, laufen weder Erkennung noch Adresssuche.

Die Komponente besteht aus `ui_ortsfeld()` (Markup) und `EdOrtsfeld.init()` (Verhalten), verbunden über ein Präfix. Bei
`getrennteSuche: true` sucht erst der Knopf und der Treffer setzt nur Koordinaten, denn ein Standortname ist keine
Adresse. Vorschläge zeichnet überall `EdVorschlaege`. Der Pin öffnet „Meine Position" oder eine Karte mit Fadenkreuz
(`ortswahl.js`); eine Suche dort verschiebt nur den Ausschnitt, erst „Übernehmen" schreibt ins Formular.

### Adresssuche {#geocoder}

`EdGeocoder` ist der einzige Zugang: 400 ms Wartezeit, mindestens drei Zeichen, höchstens sechs Treffer, überholte
Anfragen werden abgebrochen. Gefragt wird nur, wenn Installation **und** Konto sie erlauben (`geocoder_an()`); fehlen die
Werte auf der Seite, geht nichts hinaus. Der Dienst ist einstellbar, nur `https`, und `kopf_csp()` lässt genau ihn zu. Die
Werte kommen aus `ui_ortsfeld()` selbst, damit keine Seite sie vergisst.

### Luftlinie {#luftlinie}

Ohne GPS-Aufzeichnung zeichnet `luftlinie.js` gestrichelt Abfahrtort, Einsatzort und Ziel. Fehlt der Einsatzort oder die
Koordinate der gewählten Quelle, entsteht keine Linie. Ihre Länge zählt in keiner Summe. `missions.start_src` speichert
nur die **Regel** (`base`, `prev_site`, `prev_dest`, `manual`); alles außer `base` löst der Browser auf.

### Hinweise und Reiter {#hinweise}

`ui_hinweise()` gibt die Streifen über dem Inhalt in fester Reihenfolge aus: Umgebung, Ankündigung, Demo, Datenschutz. Das
Etikett der Umgebung kommt aus `app.umgebung`, nie aus einer Ableitung. Eine Ankündigung, die jemand schließt, merkt sich
die Sitzung; eine neue erscheint wieder. Der Demo-Streifen lässt sich nicht schließen.

`ui_reiter()` wechselt auf dem Server, der Reiter steht in der Adresse; solche Seiten haben keine Unterpunkte in der Leiste.
`ui_krypto_bootstrap()` gibt die Skripte und Werte der Verschlüsselung aus, genau einmal je Seite: Ein zweites `crypto.js`
verwürfe das ganze zweite Skript.

**Passwortgüte** prüft nur der Browser (`pwquality.js`), der Server sieht kein Passwort.

### Menü des Einstellungsbereichs {#menue}

`ui_einstellungen_punkte()` ist die eine Quelle für Leiste und Übersicht, samt Rollenfrage. PHP zeichnet die Vorgabe, welche
Blöcke offen stehen; `menue.js` legt darüber, was in dieser Sitzung geändert wurde. Die Unterpunkte entstehen im Browser
aus den Karten der Seite und brauchen dafür eine `id` mit `k-`. Seiten mit Reitern bekommen keine. Die Menüzähler liegen 60
Sekunden in `app_state`; `status_lib.php` wird erst hinter der Rollenprüfung geladen, weil der Einrichter `ui.php` ohne
Datenbank braucht.

### Handbücher als Seiten {#dokuseiten}

`hilfe.php`, `betreiberhandbuch.php` und `ueber.php` zeigen die Markdown-Dateien aus `docs/`; `doku_pfad()` sucht erst dort,
dann in `server/doku/`, wohin die Kette sie kopiert. **Bilder holt der Browser,** und der sieht `docs/` nicht: Wer selbst
hochlädt, kopiert `docs/bilder/` nach `server/doku/bilder/`.

`DokuMarkdown` lässt kein rohes HTML und nur **relative** Bilder zu; Parsedown prüft auch im sicheren Modus nur das Schema,
nicht die Herkunft. Jede Überschrift bekommt eine Sprungmarke. **Eine gedruckte Marke gilt für immer:** Was auf einem Blatt
steht, hält `DOKU_WEITERE_MARKEN`, und `tools/quelltext/anker.php` prüft es.

### Farben und Dark Mode {#farben}

Die Farbwerte kommen aus dem Branding-Repo. Abschnitt 2 von `style.css` trägt dessen `farben.css` wörtlich, mit Commit und
Prüfsumme; darunter stehen die **Rollen** der Anwendung (`--text`, `--aktion` …). Regeln benutzen nur Rollen, Leitwerte nur,
wo die Marke gemeint ist. Wer die Farben nachzieht, ersetzt beide Blöcke (hell und dunkel) samt Prüfsumme und rechnet
`tools/screenshots/kontrast.py`.

Der Dark Mode ist eine zweite Zuordnung derselben Rollen. Das Attribut `data-theme` setzt der Server, damit nichts
aufblitzt; ohne Anmeldung gilt das Gerät. Der Umschalter in der Kopfleiste gilt bis zur Abmeldung, die Einstellung am Konto
dauerhaft. Hell bleiben Karte, Kopfleiste, Druckblätter und jeder Ausdruck.
