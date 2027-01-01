# Eingabeverhalten der Zielgeräte

Was jedes Gerät an Tasten und Gesten wirklich hergibt. Wer die Tastenbelegung oder die Seiten der Uhr-App ändert,
prüft hier zuerst. Die Werte stammen aus Messungen mit `eingabe-probe/` im Connect-IQ-Simulator, nicht aus
Datenblättern. ⚠️ heißt: nur am echten Gerät zu klären. Zur Darstellung: `docs/Uhr-Layout_Regeln.md`.
Für die Bedienung aus Sicht der NutzerIn: `docs/Handbuch.md`, „Tasten je Uhr".

Abschnitte 1 bis 6 gelten der Garmin-Uhr, Abschnitt 7 der Wear-OS-App.

## 1. Überblick

| Gerät | Teilenummer | Auflösung | Tasten | Touch | CIQ | Launcher-Icon |
|---|---|---|---|---|---|---|
| Fenix 6 Pro (`fenix6pro`) | `006-B3290-00` | 260 × 260 | 5 | nein | 3.4.5 | 40 × 40 |
| Forerunner 945 (`fr945`) | `006-B3113-00` | 240 × 240 | 5 | nein | 3.3.1 | 40 × 40 |
| Venu 3s (`venu3s`) | `006-B4261-00` | 390 × 390 | 3 (2 nutzbar) | ja | 5.2.0 | 70 × 70 |

- Die Teilenummer sendet die Uhr beim Koppeln statt eines Modellnamens; der Server löst sie über
  `server/geraetemodelle.php` auf (`docs/JSON-Vertrag.md`).
- Alle drei sind rund. `Menu2` und `Confirmation` gibt es auf allen dreien.
- Verworfen: Epix Gen 1. Sie bleibt auf CIQ 1.2.1 und erfüllt `minApiLevel 3.1.0` nicht.

## 2. Fenix 6 Pro — `fenix6pro`

| Taste | Lage | Code | kurz | lang (~1,5 s) |
|---|---|---|---|---|
| LIGHT | oben links | — | nicht zugestellt | nicht zugestellt |
| UP | Mitte links | 13 | `onPreviousPage` | `onMenu` |
| DOWN | unten links | 8 | `onNextPage` | `onNextPage` |
| START | oben rechts | 4 | `onSelect` | `onSelect` |
| BACK | unten rechts | 5 | `onBack` | `onBack` |

- `KeyPressed` und `KeyReleased` kommen bei allen vier nutzbaren Tasten an; ein Halten über 3 s fängt niemand ab.
- **Lang UP erzeugt zusätzlich `onMenu`.** Dafür gibt es die Absicherung in `ActionDelegate.onMenu`, sonst zählte eine
  Adrenalingabe doppelt.

Am Gerät beobachtet, nicht im Simulator:

- Die App vibriert auch, wenn sie nicht im Vordergrund ist.
- **Ein neuer Vibrationsaufruf bricht den laufenden ab.** Zwei Muster hintereinander gehören in **einen** Aufruf,
  höchstens acht Abschnitte. ⚠️ Offen ist, ob ein Abschnitt von 2 s gehalten oder gekürzt wird.
- Ein Seitenwechsel beim Drücken lässt das Loslassen bei der neuen Seite ankommen. Der Halte-Timer der alten Seite
  muss dabei enden (`halteAbbrechen()`), sonst bucht er dort ein Ereignis.

## 3. Forerunner 945 — `fr945`

In allen gemessenen Punkten wie die Fenix 6 Pro, auch `onMenu` bei lang UP. Anders sind nur Auflösung und
CIQ-Fassung.

## 4. Venu 3s — `venu3s`

### 4.1 Tasten

| Taste (rechts) | Lage | Code | kurz | lang (~1,5 s) |
|---|---|---|---|---|
| Action / Start-Stopp | oben | 4 | `onSelect` | `onSelect` (beim Drücken) |
| Sprachassistent | Mitte | — | liefert nichts | liefert nichts |
| Zurück | unten | 5 | `onBack` (beim Loslassen) | `onMenu` nach 1000 ms, kein `onBack` |

- Die Mitteltaste gehört dem System. Ohne Touch ist die Venu 3s deshalb nicht bedienbar.
- ⚠️ Laut Garmin öffnet langes Halten der Action-Taste nach 2 s ein Steuerungsmenü; der Simulator zeigt das nicht.
  Deshalb liegt `SELECT_LONG` zusätzlich auf dem langen Zurück-Druck.
- `ActionDelegate.onKeyPressed` gibt `true` zurück und schluckt damit `onSelect`. Darum bleibt eine Berührung auf den
  Hauptseiten wirkungslos.

### 4.2 Touch

| Geste | Ergebnis |
|---|---|
| Wischen hoch, runter | `onNextPage`, `onPreviousPage` |
| Wischen rechts | `onBack` |
| Wischen links | `SWIPE dir=3`, kein Behavior, also frei |
| Tippen, Halten | `onSelect` oder `HOLD` + `RELEASE` |

- **Wo es ein Behavior gibt, kommt das Roh-Ereignis nicht an.** Wischen lässt sich deshalb nicht über `onSwipe`
  abfangen; auf der Venu blättert es immer.
- Eine Berührung erzeugt **kein** Tastenereignis. Darauf baut der Schalter „Touchbedienung verwenden": Kommt ein
  Behavior ohne Taste in der letzten Sekunde, verwirft die App es (`Input.beruehrungVerwerfen()`). Das gilt nur mit
  Touch **und** UP/DOWN; auf der Venu nähme es der Uhr die Bedienung. Gemessen an der Fenix 7. ⚠️ Am Gerät
  ungeprüft.
- In Menüs wählt ein Tippen den markierten Eintrag, gleich wo getippt wurde.

## 5. Ein Gerät ergänzen

1. Gerät in `eingabe-probe/manifest.xml` unter `<iq:products>` eintragen.
2. Messfolge aus `eingabe-probe/LIESMICH.md` durchgehen und hier einen Abschnitt samt Tabellenzeile anlegen.
3. Größe des Launcher-Icons aus der Compiler-Warnung übernehmen, Icon unter `watch/resources-<gerät>/drawables/`.
4. Erst danach das Gerät in `watch/manifest.xml` aufnehmen.
5. Steht die Teilenummer in `server/geraetemodelle.php`? Sonst `tools/erzeugen/geraetemodelle.py` neu laufen lassen;
   sonst erscheint das Gerät in der Liste dauerhaft als Nummer, und nichts schlägt fehl.

Vorher zu klären: Kommen `KeyPressed` **und** `KeyReleased` an, und feuert der Halte-Timer vor dem Loslassen? Welche
Tasten und Wischgesten fängt das System ab?

## 6. Was der Simulator nicht kann

- **Systemverhalten** außerhalb der App: Steuerungsmenüs, Tastensperren, Displaydimmung.
- **Die Dauer eines Drucks.** `xdotool` drückt und löst in derselben Millisekunde aus. Fehler, die an der Reihenfolge
  von Tastenereignis und Seitenwechsel hängen, zeigt er nicht. Dass er einen Fehler nicht zeigt, heißt nicht, dass es
  ihn nicht gibt.
- **Langer START und das Menü:** Im Simulator geht das Loslassen an das eben geöffnete Menü und wählt dort aus, auch
  über `onSelect`. Das Menü verwirft beides (`auswahlVerwerfen()`). Der Merker dafür verfällt nach 5 s, und ein
  Loslassen ohne angenommenes `onSelect` wählt trotzdem; ohne diese zwei Rückfallwege wählte START auf der Fenix 6 im
  Menü gar nichts.
- `true` aus `onKeyPressed` unterdrückt `onSelect` in einem `TastenDelegate` nicht, anders als im `ActionDelegate`.

## 7. Wear OS — `android/uhr/`

> ⚠️ Blind gebaut: Es lag keine Wear-OS-Uhr vor. Die Angaben stammen aus der Android-Dokumentation und aus
> gerenderten Bildern (Robolectric), nicht aus einer Messung am Gerät.

### 7.1 Bedienung

Es gibt keine feste Tastenzahl, ihre Belegung gehört dem System. Die App bedient sich mit Tippen und senkrechtem
Rollen und fängt keine Systemgeste ab; der Wisch von links bleibt „zurück". Eine Geräteliste ist nicht zu pflegen,
Größe und Form liefert Wear OS zur Laufzeit.

### 7.2 Was aus dem Bild bekannt ist

Gerendert bei 192 dp und 227 dp: Bedienknöpfe **48 dp** hoch, Knopfflächen vollständig im runden Glas, die laufende
Ansicht mit 221 dp höher als das kleine Glas und deshalb rollbar.

### 7.3 Was am Gerät nachzumessen ist

| Prüfen | Erwartet | Scheitern erkennbar an |
|---|---|---|
| **Zustellung**: Dienst auf der Uhr beginnen, Handy in Reichweite | das Handy zeigt den Dienst binnen Sekunden | „wartet aufs Handy · keine Aufzeichnung", „gepuffert" steigt |
| **Gleiche Signatur**: beide Module aus demselben Baulauf | wie oben | Zustellung schlägt dauerhaft fehl, der wahrscheinlichste Fehler |
| **Funkloch**: Handy aus, drei Ereignisse, Handy an | alle drei, in Reihenfolge | eines fehlt oder liegt doppelt |
| **Uhr aus dem Netz** (`Tasks.await`) | die Bedienung friert nicht ein | die Uhr reagiert sekundenlang nicht |
| **Neustart der Uhr mit gefülltem Puffer** | Nachrichten sind da, die nächste Nummer ist nicht 1 | das Handy legt einen zweiten Dienst an |
| **Rollen** in der laufenden Ansicht | der Abschlussknopf ist erreichbar | er liegt unter dem Rand |
| **Knopfhöhe mit Handschuh** | 48 dp sind treffbar | Fehlgriffe |
| **Always-on-Display** | die Ansicht überlebt den Ambient-Modus | die App startet neu oder verliert den Dienst |
| **Dauerlauf** zwölf Stunden | Akku hält, Dienst läuft durch | der Dienst bricht ohne Meldung ab |
| **Ortungszustand**: im Dienst den Standort des Handys ausschalten, Uhr nicht anfassen | binnen Sekunden oben „keine Ortung · keine Aufzeichnung", nach dem Einschalten wieder Phase und Zeit | die Uhr ändert sich erst auf Knopfdruck oder gar nicht (Feld `ortung`) |
| **Kein Funkfeuer**: zwischen „Standort aus" und „kein Signal" wechseln | dieselbe Anzeige, kein zweiter „Ortungsstand an die Uhr" im `logcat` | eine Meldung je Wechsel |
| **Dienststart bei ausgeschaltetem Standort** | der Dienst beginnt, das Handy vibriert, die Uhr zeigt „keine Ortung" | „Dienst läuft" ohne Hinweis |
| **Dienststart bei ungekoppeltem Handy** | kein Dienst, „Handy nicht gekoppelt · Dienst nicht begonnen" | ein Dienst beginnt, oder der Hinweis fehlt (Feld `gekoppelt`) |
