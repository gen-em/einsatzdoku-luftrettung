## Android-Apps {#android}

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

### Zwischen Uhr und Handy {#wear}

Drei Pfade über den Wear Data Layer: `/nadoku/ereignis` zum Handy, `/nadoku/quittung` und `/nadoku/stand` zurück. Gesendet
wird nur über die Schnittstelle `Nachrichtenweg`; den Empfang stellt das System den zwei Horchern zu.

- **Gegen doppelte Zustellung:** fortlaufende Nummern, quittiert bis zur höchsten **lückenlosen**, und dazu die Kennung des
  Einsatzes, falls die Nummern neu beginnen.
- **Gegen fremde Absender:** Paket und Signatur prüft Wear, den verbundenen Knoten die App. Die Zeit darf höchstens fünf
  Minuten in der Zukunft und vor dem Dienst liegen, ohne laufenden Dienst höchstens zwölf Stunden zurück; außerhalb wird
  quittiert und nichts getan.
- Ist das Handy nicht gekoppelt, beginnt die Uhr keinen Dienst.
- Die Hauptansicht liest den Puffer nur nach Änderungen, nicht im Sekundentakt.

### Ortung {#ortung}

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

### Senden und Nachsenden {#android-senden}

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

### Prüfen ohne Gerät {#android-pruefen}

JUnit und Robolectric, Bilder im NATIVE-Modus, dazu instrumentierte Prüffälle im Emulator am Gradle-Lauf vorbei (`adb shell am
instrument`). Nicht prüfbar ist die **Zustellung** zwischen echter Uhr und echtem Handy: Zwei Emulatoren zu koppeln verlangt
eine App aus dem Play Store. Einzelheiten: `android/LIESMICH.md`.
