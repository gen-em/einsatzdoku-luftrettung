## Uhr-App (Garmin) {#uhr}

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

### Tasten und Gesten {#uhr-tasten}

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

### Reanimation {#uhr-rea}

Aus, laufend oder angehalten. Anhalten stoppt nur den Countdown, **nicht die Gesamtdauer**; übertragen wird es nicht, aber
gespeichert, damit ein Neustart nichts entscheidet. `buchen()` ist der eine Weg für Tasten und Menü und sperrt dieselbe
Ereignisart fünf Sekunden lang.

### Senden und Absagen {#uhr-senden}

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

### Geräteprofile {#uhr-profile}

`monkey.jungle` weist jedem Gerät Quell- und Ressourcenpfad **vollständig** zu. `$(<gerät>.sourcePath)` sammelt alle
`source*`-Ordner ein, und der Bau scheitert an `Redefinition of 'HAS_UP_DOWN'`. `resources-icon<N>` hält nur das
Launcher-Symbol, `resources-marke<K>` nur die Bildmarke; beide Größen laufen nicht miteinander. Bilder erzeugt
`tools/erzeugen/uhr-bilder.sh`, die Zeilen `tools/uhr-pruefstand/geraeteklassen.py --bloecke`.

Bevor ein Gerät ins Manifest kommt, misst `tools/uhr-pruefstand/eingabe-probe/`, welche Tasten ankommen; Datenblätter sagen es
nicht. Ergebnisse stehen in `tools/uhr-pruefstand/geraete.md`.

### Bauen und prüfen ohne Arbeitsplatz {#uhr-pruefstand}

`tools/uhr-pruefstand/pruefstand.sh` richtet SDK und Simulator auf einem Linux-Rechner ein (Anleitung dort). Gerätedateien und
Schriften gehören Garmin und kommen aus einer eigenen Ablage (`CIQ_GERAETE_URL`); ihre Prüfsummen stehen in
`geraetedateien.sha256` im Repository, nicht neben den Archiven. Wer sie neu packt, trägt die Summen im selben Commit ein.

- Der Simulator behält Einstellungen und Speicher über einen neuen Bau hinweg; `einstellungen-leeren` und `speicher-leeren`
  räumen sie.
- Über blankes HTTP meldet er einen Fehler, obwohl der Server die Anfrage **ausgeführt** hat. Nötig ist HTTPS mit eigener CA
  (`lokal_starten.sh`).
- `rundlauf/` koppelt, sendet und öffnet das Ergebnis mit dem Demo-Schlüssel. Echte Uhr, GPS und Zeiten ersetzt er nicht.
