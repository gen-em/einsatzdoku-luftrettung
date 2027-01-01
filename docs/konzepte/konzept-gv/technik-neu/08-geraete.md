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
