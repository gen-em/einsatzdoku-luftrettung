## GPS-Daten {#spuren}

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

### Drei Stufen und die Ausdünnung {#ausduennung}

| Stufe | Inhalt | Wann |
|---|---|---|
| 1 | Stücke, wie das Gerät sie schickt | solange es sendet |
| 2 | zusammengefügt, verlustfrei | nach dem Abschluss |
| 3 | ausgedünnt | sechs Monate nach Einsatzende; das Original ist danach weg |

Stufe 2 und 3 macht der Browser im Wartungslauf (§wartungslauf), der Server sieht die Punkte nicht. „Verlustfrei" gilt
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

### GPX {#gpx}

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

### Schneiden und Löschen {#schneiden}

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

### Wartungslauf im Browser {#wartungslauf}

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
