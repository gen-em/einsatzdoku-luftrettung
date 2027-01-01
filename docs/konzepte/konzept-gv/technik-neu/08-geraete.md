## Geräte {#geraete}

### Was ein Gerät über sich meldet {#geraeteangaben}

Beim Koppeln schickt das Gerät den Block `geraet` (Felder: `JSON-Vertrag.md` 1a.4). Gespeichert werden nur Art, Modell und
Rohangabe. Die Garmin-Uhr kennt ihren Modellnamen nicht und sendet die Teilenummer; `server/geraetemodelle.php` löst sie
auf. Diese Tabelle ist erzeugt (`tools/erzeugen/geraetemodelle.py`) und braucht Garmins Gerätedateien über
`CIQ_GERAETE_URL`; ohne sie bleibt die Teilenummer stehen.

- **Bei der Art schlägt die Tabelle die Selbstauskunft:** Auch ein Radcomputer meldet sich als Uhr.
- **Eine Kopplung scheitert nie an diesen Angaben.** `geraete_lib.php` schneidet zu und verwirft Unbekanntes.
- **Dauerhafte Kennungen werden nicht gesendet** (Seriennummer, IMEI, `ANDROID_ID`, `uniqueIdentifier`).
- Kommt eine neue Modelltabelle, trägt der Job `nachaufloesen` nach. Auslöser ist ein Hash ihres Inhalts, weil ein Deploy
  jedes Dateidatum ändert; geschrieben wird er erst am Ende, sonst gälte ein halber Durchlauf als fertig.

### Geräte je Konto {#geraetegrenze}

Höchstens fünf (`MAX_GERAETE`), abgeschaltete zählen mit, das virtuelle Gerät nicht. Geprüft wird beim Eingeben des Codes
**und** beim Ja am Gerät, weil dazwischen eine zweite Kopplung fertig werden kann; dann antwortet `pair.php` mit 409
`device_limit` und löscht die Sitzung. Jede neue Kopplung löst eine E-Mail und einen Hinweis auf der Startseite aus: Die
Mail erreicht auch, wer zur Eingabe eines fremden Codes bewegt wurde.

### Die Android-Apps verteilen {#apk}

Die Karte „NAdoku für Android" zeigt, was in `server/apk/` liegt: Fassung aus dem Dateinamen, Größe, Datum und die bei jedem
Aufruf gerechnete SHA-256. Ausgeliefert wird angemeldet über `apk.php`, das einen Namen nicht prüft, sondern in der
gelesenen Liste sucht; ein Pfad von außen erreicht `fopen()` nie. Wie die Dateien dorthin kommen: §app-auslieferung.

### Kopplung {#kopplung}

Das Gerät zeigt einen Code, ein Mensch gibt ihn im Browser ein, und das Gerät hat das letzte Wort. Der Ablauf im Wortlaut
steht in `JSON-Vertrag.md` 1a.

1. `start`: Das Gerät bekommt Code, Kennung und Schlüssel. Sie liegen in `pair_sessions`, zehn Minuten lang; ein Gerät gibt
   es noch nicht, und `ingest.php` weist sie ab.
2. Im Browser zeigt die Karte „Dieses Gerät koppeln?" Art und Modell, erst der zweite Knopf bindet die Sitzung ans Konto.
3. Gerät und Browser zeigen den Vergleichswert (§bindung), das Gerät dazu die maskierte Adresse des Kontos.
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

### Das Ersetzfenster {#ersetzfenster}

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
