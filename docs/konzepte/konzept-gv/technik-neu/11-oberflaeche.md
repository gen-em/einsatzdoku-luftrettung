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
