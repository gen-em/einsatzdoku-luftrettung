# Gen-EM NAdoku — Betreiberhandbuch

Für alle, die eine Installation von Gen-EM NAdoku verwalten oder betreiben: **Support**, **Admin** und
**BetreiberIn**. Wie man Dienste und Einsätze dokumentiert, steht im [Handbuch](Handbuch.md).

- **Verwaltung** kümmert sich um Konten, **Betrieb** um die Anlage selbst. Wer den Betrieb sieht, sieht auch die
  Verwaltung. Beides liegt unter dem Zahnrad.
- **Es brennt?** Dann lies zuerst [Was tun, wenn …](#was-tun-wenn).
- Diese Seite ist ohne Anmeldung lesbar, auch im Wartungsmodus und mit leerer Datenbank. Sie enthält deshalb
  nichts über eine bestimmte Anlage. Solche Angaben gehören in deine
  [Betriebsakte](#vorlage-für-die-betriebsakte).

Wie man eine Anlage aufsetzt, steht im Repositorium in `docs/Installation.md`, wie sie innen gebaut ist, in
`docs/Technik.md`.

## Nach der Einrichtung

Einmal für jede neue Anlage, in dieser Reihenfolge:

1. Zweitfaktor einrichten und Notfallblatt ausdrucken. Die Anwendung verlangt beides von selbst.
2. Unter **Betrieb → Status** nachsehen, was unter „Braucht Aufmerksamkeit" steht, und im Bereich **E-Mail** die
   Testmail schicken.
3. **Betrieb → Servereinstellungen**, Karte „Schlüssel des Servers": fehlende Schlüssel anlegen, dann das
   [Schlüsselblatt](#das-schlüsselblatt) zweimal drucken.
4. Ein [Backup-Ziel](#backup-ziele) und einen Zeitplan für das [Komplett-Backup](#komplett-backup) einrichten.
5. Einen Zeitgeber für die [Hintergrundjobs](#hintergrundjobs) einrichten.
6. **Verwaltung → Installation**: Name, Kontaktadresse und Betreiberadresse eintragen.
7. **Verwaltung → Rechtstexte**: Impressum und Datenschutzerklärung hinterlegen.
8. Eine **zweite BetreiberIn** anlegen. Fällt die einzige aus, kommt sonst niemand mehr an den Betrieb.
9. [Betriebsakte](#vorlage-für-die-betriebsakte) und [Wiederanlaufpaket](#das-wiederanlaufpaket) anlegen.

---

## Konten

### Vier Rollen

Die Rollen stecken ineinander: Wer betreibt, darf alles, was ein Admin darf, und so weiter.

| Rolle | Was sie darf |
|---|---|
| **NutzerIn** | eigene Dienste und Einsätze dokumentieren, eigene Stammdaten, Geräte, Backups, Import und Export |
| **Support** | dazu, nur bei Konten der Rolle NutzerIn: Liste und Kontoseite ansehen, Setz-Link senden (ohne ihn zu sehen), Bestätigung erneut senden, ein Gerät deaktivieren; im Protokoll die Reiter Verwaltung und E-Mail |
| **Admin** | dazu: Konten anlegen, ändern und löschen, den Zweitfaktor von NutzerInnen zurücksetzen, Konto-Backups, Installation, Rechtstexte, Demo-Konto, vier Reiter des Protokolls |
| **BetreiberIn** | dazu: alles unter **Betrieb** und das ganze Protokoll samt Archiv |

- **Wer vergibt was:** NutzerIn, Support und Admin vergibt jeder Admin. Die Rolle BetreiberIn vergibt und entzieht
  nur eine BetreiberIn; ein Admin sieht sie im Auswahlfeld nicht.
- **Das Konto einer BetreiberIn** ändert nur eine BetreiberIn. Ein Admin sieht die Seite mit gesperrten Feldern.
- **Der letzten BetreiberIn** lässt sich die Rolle nicht nehmen, und ihr Konto lässt sich nicht löschen oder
  sperren. Lege vorher eine zweite an. Die eigenen Verwaltungsrechte kann sich niemand selbst entziehen.
- **Der Zweitfaktor ist Pflicht** für Support, Admin und BetreiberIn. Wer eine dieser Rollen bekommt, richtet ihn
  beim nächsten Seitenaufruf ein.
- **Was der Support nicht darf, sieht er nicht.** Konten mit eigenen Rechten stehen nicht in seiner Liste. Ein
  Gerät, das er abgeschaltet hat, schaltet nur die Verwaltung wieder ein.

Ein Rollenwechsel wirkt beim nächsten Klick, auch bei jemandem, der gerade angemeldet ist.

### Der frische Code

Folgenreiche Handlungen verlangen einen Code des Zweitfaktors, der höchstens **15 Minuten** alt ist. Ist er älter,
führt der Knopf auf „Code bestätigen"; danach steht die Seite wieder da, und du löst die Handlung noch einmal aus.
Das betrifft: Rolle oder Adresse eines Kontos ändern, Zweitfaktor zurücksetzen, Setz-Link senden, Konto löschen,
Backups freigeben, ein Konto mit Rechten anlegen, jeden Griff an den Schlüsseln des Servers, das Schlüsselblatt und
neue Tokens.

### Die Liste der NutzerInnen

**Verwaltung → NutzerInnen.** Oben stehen vier Zahlen über den ganzen Bestand: Konten, Admins, Konto-Backup
überfällig, nie Konto-Backup. Ein Klick öffnet die Liste dazu.

- **Suchen** nach Name oder E-Mail-Adresse, **filtern** über den Knopf „Filter", **sortieren** über die
  Spaltenköpfe. Alles wirkt auf alle Konten, nicht nur auf die angezeigte Seite (50 je Seite).
- **Die Spalte Status** nennt *aktiv*, *eingeladen*, *unbestätigt*, *wartet* oder *gesperrt*.
- **Die Spalte Konto-Backup** nennt *aktuell*, *überfällig · n Tage*, *überfällig · altes Format*, *nie gesichert*,
  *ohne Kennung* (ein Update steht aus) oder *Stand unbekannt* (die Begleitdatei ist nicht lesbar).
- **Mehrere auf einmal sichern:** Zeilen ankreuzen, auch über Seiten hinweg, dann „Auswahl sichern".

**Die Zahlen zu Backups meinen nur die Konto-Backups der Verwaltung.** Ob jemand selbst ein Backup gezogen hat,
weiß die Anwendung nicht: Es entsteht im Browser, und eine Aufzeichnung darüber gibt es mit Absicht nicht.

### Ein Konto anlegen

1. **Verwaltung → NutzerInnen**, Knopf **„+ Anlegen"**.
2. E-Mail-Adresse, Name und Rolle eintragen und speichern.
3. Die Person bekommt einen Link, mit dem sie ihr Passwort selbst setzt. Er gilt 24 Stunden.

Die Antwort der Seite sagt, was geschehen ist: *Konto angelegt*, *Es gibt bereits ein Konto mit dieser Adresse*
oder *die E-Mail konnte NICHT verschickt werden*. Im letzten Fall steht der Link einmal auf der Seite. **Gib ihn
nur der Person selbst**: Wer ihn hat, kann das Passwort setzen. Entsteht ein Konto mit Rechten, bekommt jede
BetreiberIn eine E-Mail.

### Die Kontoseite

Ein Klick auf eine Zeile der Liste öffnet alles zu einem Konto.

| Karte | Was du dort tust |
|---|---|
| **Konto** | Name, Rolle und Adresse in einem Formular. „Im Protokoll" zeigt, was mit diesem Konto geschehen ist |
| **Status** | [sperren, entsperren, freischalten](#sperren-entsperren-freischalten) |
| **Zweitfaktor** | sehen, ob er an ist, wie viele Codes offen sind und wie viele Passkeys es gibt; **zurücksetzen** |
| **Mengen und Grenzen** | sehen, wie voll das Konto ist, und [eigene Grenzen](#mengen-und-grenzen-je-konto) setzen |
| **Geräte** | deaktivieren oder entkoppeln; hochgeladene Daten bleiben in beiden Fällen |
| **Konto-Backups** | die Pakete dieses Kontos: sichern, [einspielen, freigeben, löschen](#konto-backups) |
| **Konto löschen** | das Konto endgültig entfernen |

Oben rechts stehen **„Jetzt sichern"** und das Menü mit Freigeben, Setz-Link senden und Konto löschen.

**Den Zweitfaktor zurücksetzen** nimmt Geheimnis, Codes, gemerkte Geräte und Passkeys weg. Die Person meldet sich
danach nur mit dem Passwort an und richtet ihn neu ein. Die BetreiberIn darf das für alle Rollen, ein Admin nur für
NutzerInnen, niemand für das eigene Konto. Wer sein Notfallblatt hat, kann es an der Anmeldung selbst.

### Ein Passwort zurücksetzen

**Setzen kannst du ein Passwort nicht**, denn die Daten sind mit dem Passwort der Person verschlüsselt. Du kannst
ihr nur den Link schicken.

1. Kontoseite, Menü oben rechts, **„Setz-Link senden"**. Der Link gilt eine Stunde und macht frühere ungültig.
2. Die Person öffnet ihn, gibt ihren Wiederherstellungsschlüssel vom Notfallblatt ein und setzt ein neues Passwort.
3. Kommt die E-Mail nicht weg, zeigt die Seite den Link an. Gib ihn nur der Person selbst. Dem Support zeigt sie
   ihn nie.

**Ohne Passwort und ohne Wiederherstellungsschlüssel sind die verschlüsselten Angaben verloren.** Daran kann auch
die BetreiberIn nichts ändern. Zeiten, Rettungsmittel und Besatzung bleiben.

**„Bestätigung erneut senden"** steht nur bei einem unbestätigten Konto und schickt den Bestätigungslink neu. Läuft
die Registrierung ab, muss sich die Person neu registrieren.

### Die Adresse eines Kontos ändern

Die neue Adresse gilt sofort für die Anmeldung, aber **sieben Tage lang als unbestätigt**. In dieser Zeit geht kein
Setz-Link hinaus, auch nicht über „Passwort vergessen". An die alte Adresse geht eine E-Mail, in der die Person den
Wechsel bestätigen oder ihm widersprechen kann. Bei einem Widerspruch gilt wieder die alte Adresse, alle Sitzungen
des Kontos enden, und jede BetreiberIn bekommt eine E-Mail.

Der Grund: Sonst wäre „Adresse ändern, dann Setz-Link" der kürzeste Weg, ein fremdes Konto zu übernehmen. Eine
Abkürzung gibt es nicht, auch nicht für die BetreiberIn.

### Sperren, entsperren, freischalten

| Zustand | heißt |
|---|---|
| **aktiv** | der Normalfall |
| **eingeladen** | aktiv, aber die Person hat noch kein Passwort gesetzt |
| **unbestätigt** | registriert, Adresse nicht bestätigt; verfällt nach 48 Stunden |
| **wartet** | Adresse bestätigt, wartet auf deinen Knopf „Freischalten" |
| **gesperrt** | von der Verwaltung gesperrt, oder die Person hat selbst die Löschung beantragt |

- **Eine Sperre** beendet laufende Sitzungen beim nächsten Seitenaufruf und verhindert neue. Deinen Grund sieht die
  Person nicht; er steht im Protokoll.
- **Geräte verlieren nichts.** Uhr und Handy bekommen eine Absage, behalten ihre Daten und senden nach dem
  Entsperren alles nach.
- **Der Bestand bleibt unberührt.** Eine Sperre löscht nichts.
- **Beim Entsperren** verschwindet auch ein beantragter Löschtermin.
- **Nicht sperrbar** sind das eigene Konto und die letzte BetreiberIn.

### Mengen und Grenzen je Konto

Die Karte setzt für dieses eine Konto, wie viele Einsätze und wie viel Speicher es haben darf und wie viele
Konto-Backups von ihm aufgehoben werden. **Leer heißt: Es gilt die Vorgabe der Installation**
([Servereinstellungen](#konten-und-registrierung)). Eine Zahl gilt statt der Vorgabe, auch wenn du die Vorgabe
später anhebst. Änderst du eine Grenze, wird die 80-%-Meldung zurückgesetzt.

Einsätze verschwinden nie von selbst. Eine Aufbewahrungsfrist für Einsatzdaten gibt es mit Absicht nicht.

### Ein Konto löschen

Löschen entfernt Konto, Diensttage, Einsätze, GPS-Daten, Reanimationen und Geräte **endgültig, ohne Papierkorb**.

1. Kontoseite, unterste Karte.
2. Entscheiden, ob die Konto-Backups mitgelöscht werden. Bleiben sie, stehen sie danach unter Konto-Backups als
   „Backup ohne Konto".
3. Die E-Mail-Adresse des Kontos abtippen und bestätigen.

---

## Konto-Backups

Es gibt drei Arten von Backups, und sie heißen verschieden, weil sie gegen Verschiedenes helfen:

| Name | Wer, wo | Hilft gegen |
|---|---|---|
| **Backup** | jede NutzerIn im eigenen Browser, unter Einstellungen → Backup | „Ich will meine Daten selbst haben" |
| **Konto-Backup** | die Verwaltung je Konto, auf dem Server | „Jemand hat sich vertan" |
| **Komplett-Backup** | die BetreiberIn für die ganze Installation | „Der Server ist weg" |

**Was verschlüsselt ist, bleibt es auch im Konto-Backup.** Öffnen kann es nur die NutzerIn.

### Regeln für alle Konten

**Verwaltung → Konto-Backups.** Drei Einstellungen und ein Speichern:

- **Erinnerung nach** so vielen Tagen gilt ein Konto als überfällig (Vorgabe 30).
- **Aufbewahrung je Konto**: so viele Pakete bleiben liegen (Vorgabe 2). Ältere löscht der nächste Lauf; das
  jüngste und ein freigegebenes nie. Nach Alter wird nichts entfernt.
- **Erinnerung an Admins per E-Mail**, von Haus aus aus. Sie nennt Adressen und das Alter des letzten Backups, kommt
  höchstens einmal je Woche und hängt am Zeitgeber der [Hintergrundjobs](#hintergrundjobs).

**„Alle sichern"** sichert alle Konten mit Kennung. Nach rund 20 Sekunden hört die Reihe auf und sagt, wie viele
übrig sind; der Hintergrundjob macht dort weiter, ein zweiter Klick auch. Von selbst entsteht kein Konto-Backup.
Das Demo-Konto zählt nirgends mit.

Ist die Speichergrenze erreicht, wird **nicht mehr gesichert**. Gelöscht oder überschrieben wird dafür nichts.

### Ein Paket einspielen

1. Kontoseite, Karte „Konto-Backups", beim gewünschten Paket **„Einspielen"**.
2. Die E-Mail-Adresse des Kontos abtippen.
3. Den Bericht lesen. Ist er orange, hat die Prüfung Werte verworfen; er nennt Feld und Anzahl.

Eingespielt wird **ergänzend**: Vorhandenes bleibt stehen, nichts wird überschrieben. Ein Paket mit der Plakette
*altes Format* lässt sich weder einspielen noch freigeben, nur löschen.

### Ein Paket freigeben

Gehört ein Paket zu einem gelöschten und neu angelegten Konto, kann nur die NutzerIn selbst es einspielen, denn
nur sie hat den Wiederherstellungsschlüssel dazu.

1. **Verwaltung → Konto-Backups**, Karte „Backups ohne Konto", beim Ordner **„Freigeben"**. Gibt es das alte Konto
   noch, steht der Knopf auf der Kontoseite.
2. Paket und Zielkonto wählen. Angeboten werden nur Konten mit **derselben E-Mail-Adresse** wie das Backup.
3. Die Person spielt es unter Einstellungen → Backup mit ihrem alten Wiederherstellungsschlüssel ein.

Hat sie sich mit einer neuen Adresse registriert, ändere zuerst die Adresse des neuen Kontos auf die alte; die
sieben Tage Frist gelten auch hier. Eine laufende Freigabe steht als blaue Zeile auf der Kontoseite und lässt sich
widerrufen. Jede Freigabe steht im Protokoll, und an die Adresse geht eine E-Mail.

### Backups ohne Konto

Ordner, zu deren Konto es keine Zeile mehr gibt. Sie überleben eine Kontolöschung mit Absicht. Je Ordner eine Zeile
mit Einspielen und Freigeben, im **⋯** das Löschen eines Pakets oder des ganzen Ordners.

---

## Die Installation nach außen

### Name, Adressen, Logo

**Verwaltung → Installation.**

- **Name** steht in Betreff und Gruß jeder E-Mail, **Kurzname** im Browsertab, in der Kopfleiste und an der
  Anmeldung. Leer lassen setzt auf die Vorgabe zurück. Die Fußzeile „© Gen-EM · Open Source" bleibt: Sie nennt, wer
  die Software geschrieben hat.
- **Kontaktadresse** steht in jeder E-Mail und auf der Fehlerseite als Ansprechstelle. Bleibt sie leer, fällt die
  Zeile weg. Sie ist nicht der Absender; der steht in der `config.php`.
- **Betreiberadresse** bekommt die Betriebsmeldungen. Bleibt sie leer, gehen sie an alle mit Verwaltungsrecht.
- **Logo**: Hubschrauber (RTH), Fahrzeug (NEF) oder wechselnd. Es gilt für die Anmeldung und für jedes Konto ohne
  eigene Wahl.

Beide Adressen ändert nur die BetreiberIn. Die bisherige Adresse bekommt dann eine E-Mail.

### Rechtstexte

**Verwaltung → Rechtstexte.** Vier Texte, je ein Reiter: Impressum, Datenschutzerklärung, Nutzungsbedingungen und
die Vereinbarung zur Auftragsverarbeitung (AVV). Links das Feld, rechts die Vorschau, die beim Tippen mitläuft.

**Die Anwendung liefert keinen Text mit.** Entwürfe für Datenschutz, Nutzungsbedingungen und AVV liegen im
Repositorium unter `docs/rechtstexte/`. Sie sind nicht anwaltlich geprüft und als Vorlage gedacht.

1. Text eintragen. Erlaubt sind `## Überschrift`, Leerzeile für einen Absatz, `- Punkt` oder `1. Punkt` und
   `[Text](https://…)`. HTML wird angezeigt, nicht ausgeführt; Bilder gibt es nicht.
2. Vorschau lesen und speichern. Gespeichert wird der Text des offenen Reiters.
3. **Standdatum** setzen. Es erscheint am Ende der Seite und wird nie von selbst gesetzt.

| Dokument | Was die Person bestätigt | Was ein neues Standdatum bewirkt |
|---|---|---|
| Nutzungsbedingungen, AVV | „angenommen" | **sperrt für jedes Konto die nächste Anmeldung**, bis angenommen ist |
| Datenschutzerklärung | „zur Kenntnis genommen" | Hinweis auf jeder Seite, sperrt nichts |
| Impressum | nichts | nichts |

Ohne Standdatum verlangt ein Text nichts; so kannst du in Ruhe entwerfen. Wer nicht annimmt, kann sich abmelden,
seine Daten ausleiten und sein Konto löschen. Uhr und Handy laden weiter hoch.

### Textbausteine für die Datenschutzerklärung

Unter dem Reiter Datenschutzerklärung liegt die Karte **„Textbausteine"** zum Kopieren: „Adresssuche" (nur solange
sie eingeschaltet ist; nach einem Wechsel des Dienstes neu übernehmen) und „Schutz vor unbefugten
Anmeldeversuchen".

Dazu kommen drei Absätze, die technische Tatsachen über diese Software nennen. Der erste sollte in keiner
Datenschutzerklärung fehlen. Ob die beiden anderen hineingehören, entscheidest du. Der vollständige Entwurf in
`docs/rechtstexte/Datenschutzerklaerung.md` enthält alle drei schon.

```
## Welche Daten verschlüsselt gespeichert werden — und welche nicht

Name, Geburtsdatum, Alter, Diagnose, Einsatznummer, Adresse, Koordinate
und Beschreibung des Einsatzorts, ein von Hand eingetragener Abfahrtort,
die Notizen eines Einsatzes, das Transportziel samt Koordinate, die Höhe
des Einsatzorts, die GPS-Daten, die Orte der Einsatzphasen und der Verlauf
einer Reanimation werden auf Uhr, Handy oder im Browser verschlüsselt.
Der Server speichert sie ausschließlich verschlüsselt und kann sie nicht
lesen; öffnen kann sie nur der Browser des Kontos.

Nicht verschlüsselt gespeichert werden: alle Zeiten, die Nummern der
Einsatzphasen, Strecke und Anstieg, Rettungsmittel und Standort, die Namen
der Besatzung und die Notizen eines Diensttags.

Daraus folgt: Wer weiß, wann ein Einsatz stattfand, kann ihn über die
Zeiten finden; Ort, GPS-Daten, Klinik und Reanimation sieht er nicht. Bis zum
Senden liegen Aufzeichnungen unverschlüsselt auf Uhr und Handy.
```

```
## Welche Cookies diese Anwendung setzt

Die Anwendung setzt nur Cookies, die für die Anmeldung nötig sind, und
keine zur Analyse oder Werbung. Das Sitzungscookie hält die Anmeldung,
ein zweites bindet sie an diesen Browser; beide enden, wenn der Browser
geschlossen oder man abgemeldet wird. Wer beim Zweitfaktor „Dieses Gerät
merken" wählt, bekommt ein drittes Cookie, das so viele Tage gilt, wie die
BetreiberIn eingestellt hat; auf dem Server liegt davon nur ein Prüfwert,
kein Gerätename und kein Browsertyp. Beim Setzen eines Passworts kommt für
diesen einen Vorgang ein eigenes Sitzungscookie dazu. Steht die
Registrierung offen, setzt auch die Registrierungsseite das Sitzungscookie:
Es hält die kleine Rechenaufgabe, die der Browser gegen Massenanmeldungen
löst, bis das Formular abgeschickt ist.
```

```
## Passkeys

Wer beim Zweitfaktor einen Passkey hinzufügt, hinterlegt auf dem Server
dessen öffentlichen Schlüssel, eine vom Gerät vergebene Kennung, die
Adresse des Dienstes, für die er gilt, eine selbst gewählte Bezeichnung
und die Zeitpunkte des Anlegens und der letzten Benutzung. Der geheime Teil des Schlüssels verlässt das Gerät
nicht. Gerätename, Hersteller und Modell werden nicht erhoben. Die
Angaben werden gelöscht, wenn der Passkey entfernt, der Zweitfaktor
ausgeschaltet oder das Konto gelöscht wird. Das Gerät oder ein
Schlüsselbund (etwa bei Apple oder Google) kann dazu die Adresse des
Dienstes, die E-Mail-Adresse als Namen und die Kontonummer als
Nutzerkennung speichern; darauf hat der Dienst keinen Zugriff.
```

Beim ersten Absatz sollte der letzte Satz stehen bleiben: Er ist der Grund, warum die anderen dastehen.

### Demo-Konto

**Verwaltung → Installation**, Karte „Demo-Konto". Dort legst du es an, setzt es auf Standard zurück oder entfernst
es. Was BesucherInnen darin tun können, steht im [Handbuch](Handbuch.md).

- **Es setzt sich selbst zurück**: 30 Minuten nach der ersten Änderung, sonst einen Tag nach dem letzten Mal,
  angestoßen von der nächsten Anfrage. Ersetzt werden Dienste, Einsätze, Stammdaten, Geräte, Papierkorb, E-Mail,
  Passwort und Schlüssel, alles in einem Vorgang oder gar nicht.
- **„Demo-Anmeldung zulassen" aus** behandelt die Demo-Adresse wie eine unbekannte. Der Bestand bleibt liegen.
- **Sieht es falsch aus**, hilft „Auf Standard zurücksetzen". Nach einem Update zeigt es bis zu einem Tag den alten
  Bestand; Zurücksetzen holt den neuen sofort.
- **Die Kontrollzahlen** stehen unter Betrieb → Status, Bereich „Konten". Steht eine Papierkorbzahl auf null, hat
  das Einspielen etwas übersprungen.
- Es wird nicht gesichert und zählt in keiner Statistik.

---

## Protokoll

**Verwaltung → Protokoll** sagt, wer wann was an Konten und Anlage getan hat. **Wer welchen Einsatz angesehen hat,
steht mit Absicht nirgends.** Löschen kann niemand etwas, auch die BetreiberIn nicht.

| Reiter | Was darin steht | Support | Admin | BetreiberIn |
|---|---|:-:|:-:|:-:|
| **Verwaltung** | Handlungen an Konten und Anlage | ja | ja | ja |
| **E-Mail** | jede Nachricht mit Vorlage und Zustand, nie Empfänger, Betreff oder Inhalt | ja | ja | ja |
| **Jobs** | jeder Lauf eines Hintergrundjobs | — | ja | ja |
| **Sicherung** | Backups erzeugt, geladen, eingespielt, gelöscht; Wechsel des Serverschlüssels | — | ja | ja |
| **Sicherheit** | Sperren, Verlangsamungen, blockierte Inhalte, mit IP-Adressen | — | — | ja |
| **Ziele** | was auf ein Backup-Ziel ging und was dort gelöscht wurde | — | — | ja |
| **System** | Fehler und Störungen, je mit Kennung | — | — | ja |
| **Archiv** | die versiegelten Archive | — | — | ja |

- **Farben:** grau ein gewöhnlicher Vorgang, grün etwas Erledigtes, orange ein Eingriff oder eine Sperre, rot ein
  Fehler. Zeilen mit Winkel lassen sich aufklappen.
- **Suchen** nach Text, Konto und Art. Eine achtstellige Kennung von einer Fehlerseite führt in den Reiter System.
  Zeitraum und Art stehen hinter „Filter". Ein Wechsel des Reiters beginnt neu.
- **Der Reiter System** enthält keine Eingaben, Sitzungen oder Adressen; sie sind durch „…", „[Adresse]" und „[IP]"
  ersetzt. Antwortet die Datenbank nicht, steht die Meldung mit derselben Kennung im Fehlerprotokoll des Webspace.
- **„Unvollständig."** über der Liste heißt meist: Ein Update steht aus.
- **Fristen:** Verwaltung 365 Tage (einstellbar 90 bis 1095), alle übrigen Reiter 30 Tage.

### Das Archiv

Alle 7 Tage (einstellbar) legt der Job „Protokoll archivieren" die Einträge versiegelt als Datei ab. Sie liegen
365 Tage (einstellbar) auf dem Server und gehen auf das Backup-Ziel, wo sie bleiben. IP-Adressen und Adressen aus
gescheiterten Anmeldungen gehen nicht hinein; aus Sicherheit und E-Mail nur Art und Zeit.

Die Plakette sagt, wo ein Archiv liegt: *auf dem Ziel*, *nur lokal*, *bisheriger Schlüssel* (wird während eines
Schlüsselwechsels noch umgehüllt) oder *anderer Schlüssel* (öffnen lässt es sich nur mit dem Wert vom alten
Schlüsselblatt). **„Herunterladen"** gibt ein ZIP mit einer Datei je Reiter heraus. **Es ist danach Klartext** und
gehört nicht dorthin, wo andere mitlesen.

---

## Status

**Betrieb → Status** ist die Seite, die du ansiehst und danach weißt, ob etwas zu tun ist. Oben steht „Braucht
Aufmerksamkeit" mit allem, was nicht grün ist, oder „Alles läuft.". Darunter liegen die Bereiche Server, Konten,
E-Mail, Hintergrundjobs, Backups, Plattform und Konfiguration.

| Farbe | heißt |
|---|---|
| **grün** | in Ordnung |
| **orange** | braucht Aufmerksamkeit, arbeitet aber |
| **rot** | arbeitet nicht, oder es geht etwas verloren |
| grau | nicht eingerichtet, oder eine Zahl ohne Wertung |

Jede Zeile führt dorthin, wo sich etwas ändern lässt. Die Größen von Datenbank und Dateien werden einmal am Tag
gemessen, alles andere bei jedem Aufruf.

| Zeile | Was sie meint | Was zu tun ist |
|---|---|---|
| **Verwaltungskonten** | weniger als zwei BetreiberInnen, die angemeldet handeln können | eine zweite anlegen; sie braucht einen eingerichteten Zweitfaktor |
| **Adresse der Anlage** | `app.base_url` in der `config.php` weicht von der Adresse ab, unter der du gerade bist | Links in E-Mails, Passkeys und Blätter hängen daran; die Zeile per FTP berichtigen. Passkeys danach neu anlegen |
| **Umgebung** | die `config.php` widerspricht sich bei der [Testanlage](#eine-testanlage-kennzeichnen) | Eintrag berichtigen |
| **Schlüsselableitung** | Konten ziehen auf den neuen Wert nach | nichts, das geschieht beim nächsten Anmelden; rot heißt: ein Wert fehlt in der Liste der Anwendung |
| **Verbindungen** | die Datenbank hat in der letzten Zeit Verbindungen abgelehnt | beim Hoster `max_user_connections` anheben lassen |
| **Rückweg-Prüfung** | der Rückweg mit dem Notfallblatt ist abgeschaltet | [siehe unten](#rückweg-prüfung-steht-orange) |
| **Betriebsprotokoll** | Einträge ließen sich nicht schreiben | meist steht ein Update aus; sonst das Serverprotokoll des Hosters unter `protokoll:` |
| **Sitzungsablage** | das eigene Verzeichnis für Sitzungen greift nicht | [siehe unten](#sitzungsablage-steht-rot) |
| **Warteschlange** | E-Mails warten (orange) oder sind unzustellbar (rot, mit Adresse und Grund) | warten; bei rot Adresse prüfen und den Vorgang wiederholen |
| **Aufbewahrung am Ziel** | ein Backup-Ziel wächst, ohne dass dort je etwas entfernt wurde | dort aufräumen oder die Regel am [Ziel](#backup-ziele) einschalten |

**Plattform** zeigt dieselbe Liste wie die Einrichtung: **Muss** steht rot, wenn es fehlt, **Empfohlen** färbt die
Ampel nicht. **Konfiguration** zeigt die Werte der `config.php` nur lesend; Passwörter und Schlüssel nur als
„gesetzt" oder „leer".

### Testmail und Warteschlange

**„Testmail an mich"** im Bereich E-Mail schickt eine Nachricht über den echten Versandweg an dich, höchstens
dreimal je Stunde.

| Antwort | heißt |
|---|---|
| *hinausgegangen* | Der Mailserver hat sie angenommen. Ob sie ankommt, sagt erst das Postfach. |
| *Der erste Versuch ist gescheitert* | Sie steht in der Warteschlange und wird über 24 Stunden bis zu fünfmal versucht. |
| *endgültig abgelehnt* | Der Mailserver hat die Adresse abgewiesen. Es wird nicht erneut versucht. |
| *nicht eingereiht* | Es wurde nichts versucht: Adresse unbrauchbar oder Warteschlange nicht erreichbar. |

Erledigte Zeilen verfallen nach 30 Tagen; Adresse, Betreff und Text werden schon beim Zustellen gelöscht. Bei einer
unzustellbaren bleibt die Adresse stehen. Kommt eine angenommene E-Mail später zurück, landet der Rückläufer im
Postfach der Absenderadresse. Nimm dafür ein Postfach, das jemand liest.

---

## Sicherheit und Sperren

### Wie der Ratenschutz arbeitet

- **Je Konto 10, je Anschluss 50 Fehlversuche**, dann eine Sperre: 15, 20, 30, dann 60 Minuten. Nach 24 Stunden ohne
  Fehlversuch beginnt die Leiter von vorn. Die Dauern stellst du unter Servereinstellungen, Karte „Ratenschutz", ein.
- **Gezählt wird der eingetippte Name**, nicht das Konto. Eine Sperre verrät deshalb nicht, ob es das Konto gibt.
- **Verlangsamung** statt globaler Sperre: Ab 200 Fehlversuchen je Viertelstunde in der ganzen Installation antwortet
  jede **gescheiterte** Anmeldung 1 bis 8 Sekunden später. Mit richtigem Passwort geht es ohne Wartezeit.
- **Geräte:** 30 gescheiterte Anmeldungen je Viertelstunde, dann dieselbe Leiter. Gelungene Uploads zählen nicht.
  Trifft es ein echtes Gerät, ist sein Schlüssel veraltet: neu koppeln. Verloren geht nichts.
- **Eine Sammelmeldung** an die Betreiberadresse, höchstens eine je Stunde, wenn eine Sperre die letzte Stufe oder
  die Verlangsamung ihre vierte erreicht. Sie heißt: Jemand versucht es. Nicht: Jemand ist drin.

### Jemanden wieder hereinlassen

1. **Betrieb → Status**, Knopf **„Sicherheit"** neben dem Titel. Die Seite geht auch im Wartungsmodus.
2. Karte „Aktive Sperren", beim Konto oder Anschluss **„Aufheben"**.

Nötig ist das selten: Eine Sperre läuft von selbst ab, und wer sein Passwort neu setzt, ist sofort wieder drin. Dein
Name steht danach im Protokoll.

Die Seite zeigt außerdem Verlangsamungen, abgewiesene Geräte, alle Ereignisse der letzten 30 Tage und Löschungen auf
Backup-Zielen. **Hier stehen IP- und E-Mail-Adressen im Klartext**, ohne sie wüsste man nicht, welche Sperre
aufzuheben ist. Nach 30 Tagen löscht der Aufräumjob sie. In ein Komplett-Backup gehen sie nicht mit.

---

## Statistik

**Betrieb → Statistik** zählt, was die Installation trägt. Rein lesend und ohne das Demo-Konto.

- Oben vier Kennzahlen, darunter der **Zeitraum** (7 Tage, 30 Tage, 6 Monate, 1 Jahr oder Von und Bis) und die
  Reiter **NutzerInnen**, **Einsätze** und **Geräte**, je mit Diagramm und Tabelle.
- **Aktiv** heißt: angemeldet oder eines der Geräte hat sich gemeldet.
- **„—" bei Aktiv, Angemeldet und Zuletzt gemeldet** in einem vergangenen Zeitraum: Die Anwendung merkt sich nur die
  letzte Anmeldung und die letzte Meldung, nicht jede.
- **Einsätze zählen ab ihrem Beginn.** Die Zahlen können deshalb um einzelne Einsätze von der Statistik eines Kontos
  abweichen, die nach Diensttag zählt.
- **Herkunft** nennt Garmin-Uhr, Android-Handy, Wear-OS-Uhr, Formular, Import und Schnitt. Unter Geräte fehlt die
  Wear-OS-Uhr: Gekoppelt ist das Handy, das für sie sendet.
- **Gerätemodelle** lassen sich „Als CSV" herunterladen. Der Hersteller ist abgeleitet, keine gespeicherte Angabe.
  Steht dort eine Teilenummer statt eines Namens, kennt die Modelltabelle das Gerät noch nicht; nach einem Update,
  das sie kennt, zieht ein Hintergrundjob den Namen nach.

---

## Updates und Wartungsmodus

### Ein Update einspielen

**Betrieb → Updates** hält beides zusammen: den Wartungsmodus und die ausstehenden Datenbank-Updates.

1. **Vorher sichern:** Betrieb → Komplett-Backup, „Jetzt sichern". Es soll den Stand vor dem Update festhalten.
2. **„Wartungsmodus einschalten".** Alle sehen die Wartungsseite; Uhr und Handy behalten ihre Daten und liefern nach.
3. **Dateien einspielen:** mit der Auslieferungskette durch Tag und Freigabe, ohne sie `server/` per FTPS, SFTP oder
   rsync hochladen. Was dabei nicht gelöscht werden darf, steht in `docs/Installation.md`, Abschnitt 3.
4. **Betrieb → Updates neu laden** und **„Ausstehende ausführen"**. Danach muss „Alles aktuell" dastehen.
5. **Die Startseite in einem zweiten Reiter aufrufen:** Es muss die Wartungsseite kommen. Kommt die normale Seite,
   stand der Wartungsmodus nicht.
6. **„Wartungsmodus ausschalten".** Die Startseite antwortet, und in der Fußzeile steht die neue Fassung.
7. **Betrieb → Status** ansehen. Erwartet wird „Alles läuft.".

**Mit der Auslieferungskette** nimmt dir der Lauf die Schritte 1 bis 3 ab und schaltet die Wartung hinterher aus,
außer es steht ein Datenbank-Update aus. Dann bleibt sie an, und du machst bei Schritt 4 weiter.

### Was die Plaketten sagen

| Plakette | heißt |
|---|---|
| **steht aus** | „Ausstehende ausführen" erledigt es |
| **nicht nötig** | Die Datenbank stimmt schon, nur der Vermerk fehlt. Derselbe Knopf trägt ihn nach. |
| **blockiert** | Entweder ginge eine Spalte mit Daten verloren: Dann bestätigt das Kästchen in der Zeile, dass **die Daten gesichert sind**. Oder es fehlt eine Vorbedingung: Die Zeile nennt sie, ein Kästchen gibt es nicht. |
| **Fehler** | Die Kette hält an; was dahinter steht, bleibt unangetastet. Ursache beheben und erneut ausführen. |

Der Zähler am Menüpunkt hängt bis zu einer Minute nach. Ausgeführte Updates stehen zugeklappt unter „Ausgeführt".
Auf der Kommandozeile geht es mit `php update.php`, auch ohne Anmeldung.

### Der Wartungsmodus

- **Offen bleiben** die Anmeldung für Admin und BetreiberIn, alle Seiten unter Betrieb, das Schlüsselblatt, der
  Abruf der Hintergrundjobs und dieses Handbuch. Alles andere antwortet mit der Wartungsseite (HTTP 503).
- **Wer sich anmeldet, aber nicht verwaltet**, wird gleich wieder abgemeldet.
- **Ein laufendes Komplett-Backup läuft weiter.**
- **Die Anwendung schaltet ihn selbst ein**, wenn nach einem Update ein Datenbank-Update aussteht. Die Wartungsseite
  sagt es dann dazu.
- **Aus geht er nie von selbst.** Solange er steht, tragen die Seiten unter Betrieb und die Anmeldung oben einen
  orangen Balken mit Zeitpunkt und Konto.

**Ausgesperrt?** Melde dich an der Anmeldung an; auf der Wartungsseite führt „Zur Verwaltung" zum Schalter. Geht das
nicht, lösche auf dem Webspace die Datei `.zustand/wartung.lock` neben den Serverdateien. Mehr ist der Schalter
nicht:

```bash
mkdir -p .zustand                                                            # einmal
echo '{"seit":"2027-01-01T08:00:00Z","von":"SSH"}' > .zustand/wartung.lock   # ein
rm -f .zustand/wartung.lock wartung.lock                                     # aus
```

---

## Hintergrundjobs

**Betrieb → Hintergrundjobs.** Je Job steht dort, wann er zuletzt lief, wer ihn anstieß, was aussteht und woran er
scheiterte. Ein **Rückstand** ist kein Fehler. Steht dort **„Fehler"**, wird unter anderem der Papierkorb nicht mehr
geleert; der Grund steht daneben. Den Job „Verwaiste GPS-Daten" erkennst du an einem wachsenden Rückstand: Dann
reicht der Huckepack-Weg nicht, und du brauchst einen Zeitgeber.

### Einen Zeitgeber einrichten

Ohne Zeitgeber läuft die Arbeit auf den Anfragen mit, höchstens 3 Sekunden je Anfrage. Für mehr als einen kleinen
Bestand richte einen ein. Befehl und Adresse stehen fertig in der Karte **„Auslöser"**:

- **Kommandozeile (empfohlen):** `* * * * * php /pfad/zur/installation/jobs.php`. Jede Minute ist unbedenklich.
  Unter Plesk den Aufgabentyp „PHP-Skript ausführen" wählen, mit derselben PHP-Fassung wie die Website; „Befehl
  ausführen" findet `php` nur mit vollem Pfad.
- **Abruf über die Adresse**, wenn es keinen Cron gibt: `https://…/jobs.php?token=…`. Die Adresse enthält ein
  Geheimnis und gehört nicht in eine E-Mail oder ein Ticket.

Antwortet der Abruf mit **429**, stimmt das Token nicht, und die Adresse ist für zehn Minuten gesperrt. Adresse neu
eintragen und zehn Minuten warten.

### Jobs pausieren

Karte „Jobs vorübergehend pausieren": 15 Minuten bis 2 Stunden, für ein großes Backup oder wenn etwas schiefläuft.
In der Pause wird nichts aufgeräumt, gesichert oder versendet. Sie endet von selbst. Auf der Kommandozeile:
`php jobs.php --pause 1800`, aufheben mit `--pause 0`.

### Die drei Tokens

Jedes Token steht **nur einmal da**, direkt nach „Neues Token erzeugen". Kopiere es sofort. Verloren heißt: neu
erzeugen und überall eintragen, wo das alte stand.

| Token | Wofür | Wo es eingetragen wird |
|---|---|---|
| **Job-Token** (Karte „Auslöser") | startet nur den Lauf der Jobs | „Cronjob per URL" beim Hoster |
| **Kettentoken** (Karte „Auslieferungskette") | Komplett-Backup anstoßen, Wartung schalten | Geheimnis `JOBS_TOKEN` der GitHub-Umgebung dieser Anlage; bis es dort steht, scheitert jede Auslieferung |
| **Health-Token** (Karte „Monitoring") | fragt nur den Zustand ab | dein [Monitoring](#monitoring) |

---

## Servereinstellungen

**Betrieb → Servereinstellungen.** Jede Karte ist zugeklappt und zeigt im Kopf, was gerade gilt.

### Speicher

Zwei Balken: **Backups** gegen die Speichergrenze und **Installation gesamt** gegen den Webspace.

- **Die Speichergrenze** gilt für Konto-Backups und Komplett-Backups zusammen. Ist sie erreicht, wird nicht mehr
  gesichert; gelöscht wird nichts. Die Datenbank wird nie angehalten.
- **Webspace laut Hosting** und **Kontingent der Datenbank** sind Angaben aus deinem Tarif; messen lassen sie sich
  nicht. Ohne Angabe zeigt der Balken nur die Summe; für die Datenbank sind 10 GB vorgegeben.
- **Warnschwellen** (Vorgabe 70 und 90 %) melden je Schwelle einmal, auch per E-Mail. Wer sie ändert, setzt die
  Meldungen zurück.
- Was auf einem Backup-Ziel liegt, zählt nirgends mit.

### Adresssuche

Beim Tippen in einem Ortsfeld fragt die Anwendung einen Adressdienst. **Der getippte Text und die gewählte Koordinate
verlassen dabei das Haus.**

- Der Schalter **„Adresssuche im Internet"** gilt für die ganze Installation. Aus heißt aus, für alle Konten.
- **Dienst** ist die Adresse eines Photon-Dienstes mit `https://`, Vorgabe `https://photon.komoot.io`. Betreibst du
  einen eigenen, trag ihn hier ein; dann bleiben die Anfragen bei dir.
- Nach einem Wechsel den Textbaustein in der Datenschutzerklärung erneuern.

### Konten und Registrierung

| Registrierung | heißt |
|---|---|
| **nur auf Einladung** (Vorgabe) | Konten legst nur du an |
| **offen mit Freischaltung** | Wer sich registriert, wartet auf deinen Knopf; du bekommst eine Sammelmail |
| **offen** | Nach der Bestätigung per E-Mail ist das Konto sofort nutzbar |

- **Wartende Registrierungen** verfallen nach der eingetragenen Zahl (Vorgabe 30 Tage), unbestätigte nach 48 Stunden.
- **Wegwerfadressen** weist die Anwendung anhand einer mitgelieferten Liste ab; eigene Domains trägst du dazu ein.
  Die Antwort ist dieselbe wie sonst und verrät nichts.
- **Grenzen je Konto:** Zahl der Einsätze und Speicher. Ab 80 % gibt es einen Hinweis, bei 100 % nimmt der Server
  keine Gerätedaten und keinen Import mehr an. Bearbeiten und Löschen bleiben frei.

### Anmeldung

Wie lange „Dieses Gerät merken" beim Zweitfaktor gilt: für NutzerInnen (Vorgabe 30 Tage) und für Rollen mit Rechten
(7 Tage). Kürzer stellen wirkt sofort, „aus" meldet alle gemerkten Geräte der Gruppe ab.

### Protokollfristen

Karte „Protokoll": wie lange Verwaltungseinträge bleiben (90 bis 1095 Tage), wie lang ein Archiv reicht (1 bis 31
Tage), wie lange Archive liegen (90 bis 1095 Tage) und ob sie auf das Backup-Ziel gehen. Jede Änderung steht selbst
im Protokoll.

### Sicherheitskopfzeilen

**CSP scharf schalten.** Die *Content-Security-Policy* sagt dem Browser, was er laden darf. Sie schützt die Daten,
die im Browser entschlüsselt werden. Eine neue Anlage beobachtet nur:

1. Zwei Wochen im normalen Betrieb laufen lassen.
2. Die Liste unter dem Schalter ansehen. **Leer ist das Ziel.** Jede Zeile ist etwas, das nach dem Umlegen ohne
   Fehlermeldung nicht mehr geht. Kläre sie vorher.
3. **„CSP scharf schalten"** umlegen.
4. Durchklicken, was du benutzt: Karte mit allen Anbietern, Einsatzformular mit Adresssuche, Import, Export, Druck.

Zurückschalten geht jederzeit. Die Meldungen enthalten keine IP und kein Konto und verfallen nach 30 Tagen.

**HSTS** sagt dem Browser, diese Adresse nur noch verschlüsselt aufzurufen, für 1 Tag, 7 Tage oder 1 Jahr. Solange die
Adresse nicht endgültig ist, lass es bei 1 Tag: Fällt das Zertifikat weg, sperrt ein langer Wert die Adresse für die
ganze Dauer. Läuft die Anlage dauerhaft unter ihrer Domain, stell 1 Jahr ein.

---

## Die Schlüssel des Servers

In der `config.php` stehen zwei Geheimnisse, nicht in der Datenbank:

| Schlüssel | Wofür | Was sein Verlust kostet |
|---|---|---|
| **Serverschlüssel** (`server_key`) | versiegelt Komplett-Backups, Konto-Backups, Protokollarchive, Zugänge der Backup-Ziele, Geheimnisse des Zweitfaktors | versiegelte Backups sind **nicht mehr zu öffnen** |
| **Server-Anteil** (`kdf_anteil`) | geht in das Passwort jedes Kontos ein, damit ein Datenbankabzug allein zum Raten nicht reicht | niemand meldet sich an, bis jede Person ihr Passwort mit dem Wiederherstellungsschlüssel neu setzt; **kein Datenverlust** |

**Betrieb → Servereinstellungen**, Karte „Schlüssel des Servers", zeigt nie den Wert, sondern eine **Kennung** aus acht
Zeichen zum Vergleichen mit dem Blatt.

| Lage | Was zu tun ist |
|---|---|
| **nicht eingerichtet** | anlegen und das Blatt drucken |
| **bereit** | nichts |
| **Rotation läuft** (Anteil) | warten, bis kein Konto mehr auf dem alten steht, dann „Alten Anteil entfernen" |
| **Wechsel** (Serverschlüssel) | den drei Punkten der Karte folgen, dann „Alten Schlüssel entfernen" |
| **abweichend** | den richtigen Wert mit **„Nachtragen vom Blatt"** eintragen |

**Nachtragen ist sicher:** Geschrieben wird nur, wenn die Kennung stimmt. Leerzeichen, Bindestriche und Groß- oder
Kleinschreibung sind egal. Meldet die Karte, dass ein Job die Sperre hält, warte; spätestens nach einer Stunde ist
sie frei.

### Das Schlüsselblatt

Der Knopf **„Schlüsselblatt drucken"** in derselben Karte zeigt als einzige Seite die Werte, auf genau einer
A4-Seite, je Wert sechzehn nummerierte Vierergruppen.

- **Zweimal drucken, zwei getrennte Orte:** Betriebsakte und Passwortmanager. Nicht neben den Server, nicht in
  dasselbe Backup. Es soll überleben, was die `config.php` nicht überlebt.
- **Neu drucken** nach jedem Anlegen und jedem Wechsel.
- **Alle drei Monate** und nach jedem Wechsel fragt die Anwendung bei der Anmeldung nach vier Gruppen vom Blatt. Eine
  richtige Antwort gilt für alle BetreiberInnen. „Später" verschiebt sie bis zur nächsten Anmeldung. Ist das Blatt
  verlegt, druck es neu; das ändert keinen Schlüssel.

### Den Server-Anteil wechseln

1. Karte „Schlüssel des Servers", **„Server-Anteil wechseln"**.
2. Blatt neu drucken, sobald kein Konto mehr auf dem alten steht, und **das alte vernichten**. Jedes Konto stellt
   beim nächsten Anmelden von selbst um.
3. **„Alten Anteil entfernen"** und eine frische `config.php` ins Wiederanlaufpaket legen.

Anteil und Serverschlüssel wechseln nur nacheinander.

### Den Serverschlüssel wechseln

Bei Verdacht, dass Blatt oder `config.php` in falsche Hände kamen.

1. Abschnitt *Serverschlüssel wechseln*, den Haken setzen und bestätigen. Jede BetreiberIn bekommt eine E-Mail.
2. **Sofort das Blatt neu drucken.** Es trägt jetzt beide Werte.
3. Warten, bis die Umhüllung fertig ist. Sie beginnt ihren Nachweis zehn Minuten nach dem Wechsel. Ohne Zeitgeber
   treibt nur *Jetzt weiterarbeiten* sie voran. Steht ein Stück unter „Ließen sich nicht umhüllen", nennt die Zeile
   den Grund; ein kaputtes Konto-Backup darfst du löschen und neu erzeugen.
4. Ein Komplett-Backup unter dem neuen Schlüssel abwarten, ohne Zeitgeber selbst *Jetzt sichern*, und die Rückfrage zum
   Blatt beantworten.
5. **„Alten Schlüssel entfernen"** und eine frische `config.php` ins Wiederanlaufpaket legen, die alte als
   „bisherig" kennzeichnen.

**Das bisherige Blatt NICHT vernichten**, solange auf dem Backup-Ziel oder in der Liste der Stände etwas liegt, das nur
es öffnet. Solche Stücke tragen „anderer Schlüssel". Was sich mit keinem der beiden Werte öffnen ließ, war schon vorher
verloren und hält den Wechsel nicht auf.

**Einen Stand von vor dem Wechsel auf der laufenden Anlage einspielen:** den bisherigen Wert als `server_key_alt` in
die `config.php` eintragen, `server_key` lassen, einspielen und danach den Wechsel **über die Karte** zu Ende bringen.
Trag ihn nicht von Hand wieder aus: Sonst bleiben Zweitfaktoren und Zugänge der Ziele aus dem Stand unlesbar.

---

## Komplett-Backup

**Betrieb → Komplett-Backup** sichert die ganze Installation in eine Datei: jede Tabelle, alle Konten.

1. Unter **„Regeln"** einen Zeitplan (täglich, wöchentlich, monatlich) und die Zahl der Stände setzen (Vorgabe 2).
2. Ein [Backup-Ziel](#backup-ziele) einrichten. Ein Backup auf dem Server, der ausfällt, hilft nicht.
3. **Einmal im Halbjahr ausprobieren:** einen Stand vom Ziel holen und in eine leere Testanlage einspielen. Ein
   Backup, das nie zurückgespielt wurde, ist eine Vermutung.

- **Herunterladen** gibt die Datei unverschlüsselt als `.sql.gz` heraus. **Versiegelt herunterladen** verschließt sie
  mit einer Passphrase (mindestens 12 Zeichen), die nirgends gespeichert wird. Auf ein Ziel geht immer die versiegelte
  Fassung.
- **Nicht enthalten** ist die `config.php`. Ohne sie nützt das Backup nichts, und zusammen aufbewahrt klebte der
  Schlüssel am Schloss. Sie gehört ins [Wiederanlaufpaket](#das-wiederanlaufpaket).
- **Leer enthalten** sind Sperrereignisse und Zähler des Ratenschutzes, weil sie IP-Adressen führen.
- **Kein scharfer Schnappschuss:** Was während des Laufs entsteht, kann fehlen. Wer es genauer braucht, sichert nachts.
- Ein zweites Backup über den Hoster oder `mysqldump` ist trotzdem sinnvoll: Es fällt nicht mit demselben Fehler aus.

### Backup-Ziele

Die Karte „Backup-Ziele" steht unter Servereinstellungen und beim Komplett-Backup; es ist dieselbe.

1. **„Ziel anlegen"** und **SFTP** wählen, wenn die Gegenstelle es kann. Nur SFTP erkennt den Server wieder. FTPS
   verschlüsselt die Leitung, prüft aber das Zertifikat nicht.
2. **„Verbindung prüfen"**: schreibt, liest und löscht eine Probedatei und merkt sich den Schlüssel der Gegenstelle.
   Vorher sendet ein SFTP-Ziel nichts.
3. **„Backups automatisch versenden"** einschalten. Wie oft, bestimmt der Zeitgeber.

- **Verschickt wird, was am Ziel fehlt**: Konto-Backups, Komplett-Backups und Protokollarchive. Eine abgebrochene
  Übertragung wird wiederholt.
- **Gelöscht wird am Ziel nur**, wenn du beim Ziel „Auf dem Ziel aufräumen" einschaltest. Dann bleiben so viele Stände,
  wie du angibst. Fremde Dateien und Protokollarchive fasst die Anwendung nie an, und nach einem gescheiterten Versand
  räumt sie nicht auf. Ohne den Haken überlebt dein Ziel auch einen Fehler, der hier zu viel löscht.
- **Die Zugangsdaten** liegen versiegelt in der Datenbank. Lassen sie sich nicht entschlüsseln, steht ein anderer
  Serverschlüssel in der `config.php`: den alten eintragen oder die Zugangsdaten neu erfassen.
- **„ANDERER Hostschlüssel":** Die Verbindung wurde abgebrochen, bevor ein Passwort hinausging. Kläre bei der
  Gegenstelle, ob der Schlüssel gewechselt hat, und vergleiche ihn (`ssh-keyscan <host> | ssh-keygen -lf -`). Erst dann
  „Hostschlüssel vergessen" und neu prüfen.

### Das Wiederanlaufpaket

Vier Stücke, getrennt vom Server aufbewahrt und nicht im selben Backup:

1. die Datei **`config.php`**, frisch nach jedem Schlüsselwechsel,
2. der **Serverschlüssel** darin; ohne ihn ist kein versiegeltes Backup zu öffnen,
3. der **Server-Anteil** darin; ohne ihn brauchen alle ein neues Passwort,
4. der **Zugang zum Backup-Ziel**: Rechner, Nutzername, Passwort oder Schlüssel.

Die Stücke 2 und 3 stehen zusätzlich auf dem [Schlüsselblatt](#das-schlüsselblatt).

### Der Wiederanlauf

Wenn alles weg ist. Jeder Schritt setzt den vorigen voraus.

1. **Leere Datenbank** anlegen (utf8mb4) und die **Anwendungsdateien** hochladen.
2. Die **`config.php`** aus dem Wiederanlaufpaket daneben legen. Nur den Datenbankzugang anpassen, den `server_key`
   nicht. Stammt der Stand aus der Zeit vor einem Schlüsselwechsel, gehört der Wert vom bisherigen Blatt hinein;
   stammt er aus der Zeit während eines Wechsels, gehören beide hinein.
3. Die **Backup-Datei** vom Ziel nach `sicherungen/eingang/` legen, am besten die versiegelte `.edk`. Ein Dump des
   Hosters (`.sql.gz`, `.sql`) ist der Notweg.
4. **`wiederherstellen.php`** aufrufen. Die Seite nennt eine Nachweisdatei im Anwendungsverzeichnis; deren Kennung
   eintragen, *Auspacken und prüfen*, dann *Einspielen*, bis 100 % erreicht sind.
5. **Anmelden.** Die Passwörter sind dieselben wie vorher. Steht der Server-Anteil auf „abweichend", ist das der
   Regelfall, wenn eine frische `config.php` verwendet wurde: unter Servereinstellungen vom Blatt nachtragen.
6. **Betrieb → Updates** und „Ausstehende ausführen".
7. **Aufräumen** auf `wiederherstellen.php`. Der Knopf löscht den ausgepackten Klartext, die Nachweisdatei und die
   Backup-Datei.

Uhr und Handy liefern danach nach, was sie noch haben. Der Ratenschutz beginnt von vorn.

| Meldung | Ursache | Behebung |
|---|---|---|
| „Diese Installation ist noch nicht eingerichtet" | keine `config.php` | Schritt 2 |
| „Die Datenbank antwortet nicht" | Zugangsdaten passen nicht, oder es gibt sie nicht | Schritt 1 und 2 |
| „Diese Installation ist in Betrieb" | es gibt schon Konten | Datenbank beim Hoster leeren, oder einzelne Konten über Konto-Backups holen |
| „falscher Schlüssel, falsche Passphrase …" | `server_key` ist nicht der, mit dem versiegelt wurde | den Wert vom Blatt mit der Kennung, die der Stand nennt |
| „… die Endmarke fehlt" | das Backup ist unvollständig | einen älteren Stand nehmen |
| „gescheitert an Anweisung *n*" | halb eingespielt, **nichts wird zurückgenommen** | Datenbank leeren und von vorn |
| „Der Server-Anteil … fehlt oder ist nicht der …" | ein anderer `kdf_anteil` | vom Blatt nachtragen |

---

## Ankündigung und Rundmail

**Betrieb → Servereinstellungen**, Karte „Ankündigung", stellt einen Satz über jede Seite, auch über die Anmeldung.

1. **Text** eintragen, höchstens 190 Byte (ein „ü" zählt zwei). Der erste Satz steht fett.
2. **Ton** wählen (Hinweis oder Warnung) und **Sichtbar bis** setzen. Danach verschwindet der Streifen von selbst.
3. Speichern, oder **„Als Rundmail senden …"**: Das speichert zuerst und schickt den Text an alle aktiven Konten mit
   gesetztem Passwort, ohne das Demo-Konto.

Wer den Streifen schließt, sieht ihn bis zur nächsten Anmeldung nicht mehr. **Eine Rundmail je Kalendertag.** Sie geht
über die Warteschlange, zehn je Durchgang der Hintergrundjobs; ohne Zeitgeber kann das einige Minuten dauern. Im
Protokoll steht, wer sie wann an wie viele Konten geschickt hat, nicht an wen.

---

## Monitoring

Ein Überwachungsdienst kann die Anlage fragen, ob sie läuft. Von selbst meldet sie nichts nach draußen.

1. **Betrieb → Hintergrundjobs**, Karte „Monitoring", **„Health-Token erzeugen"** und kopieren.
2. Im Monitoring `https://<anlage>/api/health.php` mit der Kopfzeile `X-Health-Token: <Wert>` eintragen, einmal je
   Minute. Geht keine Kopfzeile, hängt man `?token=<Wert>` an; dann steht der Wert im Zugriffsprotokoll des Hosters.
3. Probe: `curl -s -H 'X-Health-Token: <Wert>' https://<anlage>/api/health.php` enthält `"ok":true`.

| Antwort | heißt |
|---|---|
| **200** | läuft, Datenbank antwortet, kein Update steht aus |
| **503**, `"db": false` | die Datenbank antwortet nicht |
| **503**, `"migration_ausstehend": true` | Betrieb → Updates ausführen |
| **503**, `"error": "maintenance"` | Wartungsmodus ist an |
| **503**, `"error": "ausgelastet"` | keine Datenbankverbindung frei |
| **403** | Token fehlt, ist falsch oder abgeschaltet |
| **429** | mehr als 60 Abrufe je Minute |

Der Rumpf nennt außerdem `jobs_alter_s` (Sekunden seit dem letzten Lauf), `system_24h` (Einträge im Reiter System),
`protokoll_fehler` und `speicher_pct`. Wer je Feld einen Monitor anlegen will, zum Beispiel in Uptime Kuma als
*Json Query*: `db` gleich `true`, `migration_ausstehend` gleich `false`, `jobs_alter_s < 900` (nur mit Zeitgeber),
`system_24h < 5`, `protokoll_fehler` gleich `0`, `speicher_pct = null or speicher_pct < 85`. Diese Monitore müssen auch
503 annehmen; Code und Zertifikat überwacht ein eigener auf `"ok":true`. In der Wartung fehlen die Felder.

---

## Besondere Einrichtungen

### Hinter einem Reverse Proxy

Steht die Anwendung hinter einem Proxy oder Loadbalancer, sieht sie nur dessen Adresse, und der Ratenschutz sperrt alle
gemeinsam aus. Trag den Proxy in die `config.php` ein:

```php
'netz' => ['vertrauenswuerdige_proxys' => ['10.0.0.8', '192.168.1.0/24', '2001:db8::/32']],
```

Nur wer hier steht, darf `X-Forwarded-For` und `X-Forwarded-Proto` setzen. Hängt die Anwendung direkt am Netz, bleibt
die Liste leer.

### Eine Testanlage kennzeichnen

Nur in der `config.php` der **Testanlage**:

```php
'app'  => [ /* … */ 'umgebung' => ['name' => 'Staging', 'farbe' => 'orange'] ],
'mail' => ['betreff_praefix' => '[Staging]'],
```

Danach trägt jede Seite „[Staging]" im Titel, eine orange Kopfleiste und einen Streifen, die gedruckten Blätter eine
umrandete Zeile und jede E-Mail den Vorsatz. Spiele in eine Testanlage nie einen echten Bestand ein.

### Sitzungsablage steht rot

Die Anwendung legt ihre Sitzungen in `.sitzungen/` neben den Serverdateien ab. Der Satz in der Zeile sagt, woran es
hängt:

| Satz | Handgriff |
|---|---|
| „ließ sich nicht anlegen", „ist nicht beschreibbar" | Schreibrechte prüfen |
| „die Anlage übernimmt den gesetzten Pfad aber nicht" | eine Datei `.user.ini` neben `index.php` legen mit `session.save_path = "<voller Pfad>/.sitzungen"`, fünf Minuten warten |
| „lief bereits eine Sitzung" | beim Hoster `session.auto_start` oder `auto_prepend_file` abstellen lassen |

### Rückweg-Prüfung steht orange

Der Selbsttest für den Rückweg mit dem Notfallblatt ist gescheitert; der Weg wird nicht angeboten. Neu testen lassen:

```sql
DELETE FROM app_state WHERE k = 'rw_selbsttest';
```

Bleibt es orange, ist `vendor/phpseclib3/` unvollständig hochgeladen. `sha256sum -c phpseclib3.sha256` im Ordner
`vendor` nennt die Datei.

### Karte, Uhr und alte Dateien

- **„Access blocked" in der Karte:** Die Referrer-Policy muss `strict-origin-when-cross-origin` sein; dann die Seite
  hart neu laden.
- **Eine Änderung wirkt nicht:** Zuerst die Fassung in der Fußzeile ansehen. Meist liegen noch alte Dateien.
- **Die Uhr lädt nicht hoch:** Einstellungen → Geräte, „Zuletzt gesehen". Ist das Gerät aktiv? Ist die Uhr online?
  Stimmen Adresse, Kennung und Schlüssel der Uhr-App? Bei Garmin stehen sie in Garmin Connect.
- **„Gerät unbekannt" in der Geräteliste** ist kein Fehler: Angaben zum Gerät entstehen nur beim Koppeln.

### Die Kopplung klappt nicht

Das Gerät holt einen Code, ein Mensch gibt ihn im Web ein, das Gerät bestätigt. Zusammen haben sie **zehn Minuten**.
Prüfe der Reihe nach, im Datenbankwerkzeug des Hosters:

1. **Steht ein Update aus?** Betrieb → Updates. Das ist der häufigste Grund, wenn gar nichts geht.
2. **Kommt der Code beim Server an, und läuft die Frist noch?**

   ```sql
   SELECT id, code, device_id, user_id, erstellt_am,
          TIMESTAMPDIFF(SECOND, NOW(), DATE_ADD(erstellt_am, INTERVAL 10 MINUTE)) AS rest_s
     FROM pair_sessions ORDER BY id DESC LIMIT 5;
   ```

   Keine neue Zeile: Die Anfrage kam nicht an (Adresse, TLS, Netz) oder wurde abgewiesen. `rest_s` unter null: Das
   Gerät holt einen neuen Code.
3. **Greift eine Sperre?** `pair_start` sperrt das Holen eines Codes (20 je 10 Minuten und Adresse), `pair_code` das
   Eingeben (10), `pair` die Bestätigung und auch einen Zeitplan mit falschem Token (10).

   ```sql
   SELECT topf, merkmal, versuche, gesperrt_bis FROM rate_limits
    WHERE topf IN ('pair','pair_start','pair_code') AND (gesperrt_bis > NOW() OR versuche > 0);
   ```

   Eine Sperre läuft von selbst ab; wer nicht warten will, löscht die Zeile.
4. **Ist das Konto voll?** Fünf Geräte sind die Grenze, auch deaktivierte zählen. Eines löschen und von vorn beginnen.
5. **„Server ausgelastet"** heißt: 1000 offene Kopplungen in zehn Minuten. Das ist ein Angriff, kein Betrieb; die
   Abfrage aus Punkt 3 zeigt die Adressen.
6. **„Uhr-App aktualisieren"** oder eine Abweisung trotz Kopplung: App aktualisieren und neu koppeln.

---

## Was tun, wenn …

Je Fall: **Erkennen**, **Sofort**, **Beheben**, **Danach**. Zuerst immer: nichts löschen, nichts überschreiben.

### … der Server nicht erreichbar ist

- **Erkennen:** Die Seite lädt nicht, der Browser warnt vor dem Zertifikat, oder das Monitoring meldet sich.
- **Sofort:** Ruhe bewahren. Uhr und Handy speichern weiter und liefern nach, sobald der Server antwortet.
- **Beheben:** Beim Hoster den Zustand prüfen, dann Domain und DNS, dann das Zertifikat. Zeigt die Anwendung selbst
  eine Meldung, nennt sie den Grund. Ist der Server verloren: [Wiederanlauf](#der-wiederanlauf).
- **Danach:** NutzerInnen informieren, dass nichts nachzutragen ist. Fiel das Zertifikat aus, seine Erneuerung prüfen.

### … ein Update fehlgeschlagen ist

- **Erkennen:** Seiten zeigen Fehler, oder Betrieb → Status ist nach dem Update rot.
- **Sofort:** Wartungsmodus einschalten.
- **Beheben:** Dieselbe Fassung noch einmal vollständig einspielen; oft fehlen nur Dateien. Hilft das nicht, zurück:
  die vorige Fassung einspielen. Liefen schon Datenbank-Updates, gehört das Komplett-Backup von vor dem Update dazu:
  Datenbank leeren und [wiederherstellen](#der-wiederanlauf).
- **Danach:** Status ansehen, Wartungsmodus ausschalten, den Fehler aus dem Protokoll, Reiter System, melden.

### … ein Datenbank-Update hängt oder abbricht

- **Erkennen:** Betrieb → Updates zeigt „Fehler" oder „blockiert".
- **Sofort:** Den Wartungsmodus anlassen.
- **Beheben:** Die Ursache in der Zeile lesen, beheben und erneut ausführen. Kommst du nicht auf die Seite, geht
  `php update.php` auf der Kommandozeile. Gibt es keine, führst du die Anweisungen der Migration aus
  `migration_lib.php` im Datenbankwerkzeug aus, in ihrer Reihenfolge. **Den Vermerk nicht von Hand setzen**: Betrieb →
  Updates zeigt sie danach als „nicht nötig" und trägt ihn nach.
- **Danach:** „Alles aktuell" abwarten, dann den Wartungsmodus ausschalten.

### … etwas versehentlich gelöscht wurde

- **Erkennen:** Ein Einsatz, ein Diensttag oder ein Konto fehlt.
- **Sofort:** Nichts neu anlegen, bevor klar ist, woher die Daten kommen.
- **Beheben:** Einsätze und Diensttage liegen 90 Tage im Papierkorb des Kontos. Danach hilft ein Backup der Person
  oder ein [Konto-Backup](#ein-paket-einspielen). War es das ganze Konto: neu anlegen mit derselben Adresse und das
  Paket [freigeben](#ein-paket-freigeben).
- **Danach:** Grenze kennen: Verschlüsselte Angaben öffnet nur der Wiederherstellungsschlüssel der Person.

### … jemand das Passwort verloren hat

- **Erkennen:** Die Anmeldung scheitert, und „Passwort vergessen" führt zur Frage nach dem Schlüssel.
- **Sofort:** Nach dem **Notfallblatt** suchen lassen.
- **Beheben:** Mit dem Wiederherstellungsschlüssel setzt die Person das Passwort selbst neu. Kommt die E-Mail nicht an,
  schickst du einen [Setz-Link](#ein-passwort-zurücksetzen).
- **Danach:** Ohne Passwort und ohne Schlüssel sind die verschlüsselten Angaben verloren. Sag das klar und früh. Nach
  dem Zurücksetzen gilt nur noch das neue Notfallblatt.

### … die einzige BetreiberIn nicht mehr hineinkommt

- **Erkennen:** Zweitgerät, Codes oder Passwort sind weg, und es gibt keine zweite BetreiberIn.
- **Sofort:** Die Wege in dieser Reihenfolge versuchen; der erste, der geht, ist der richtige.
- **Beheben:**
  1. **Rückweg:** am Code-Schritt „Gerät und Codes verloren?" mit Passwort und Notfallblatt.
  2. **Eine zweite BetreiberIn** setzt den Zweitfaktor auf der Kontoseite zurück.
  3. **Notzugang**, nur bei genau einer BetreiberIn: [siehe unten](#der-notzugang-zum-zweitfaktor).
  4. **Datenbankwerkzeug**, als letzter Weg, an der Anwendung vorbei:

     ```sql
     UPDATE users SET totp_geheimnis = NULL, totp_seit = NULL, totp_schritt = NULL WHERE id = <Kennung>;
     DELETE FROM totp_codes        WHERE user_id = <Kennung>;
     DELETE FROM vertraute_geraete WHERE user_id = <Kennung>;
     DELETE FROM passkeys          WHERE user_id = <Kennung>;
     ```

- **Danach:** Zweitfaktor neu einrichten, Notfallblatt drucken, eine zweite BetreiberIn anlegen. Weg 4 steht in keinem
  Protokoll; trag ihn in die Betriebsakte ein. Ist auch der Zugang zur Datenbank weg, führt der Weg über den Hoster.

### … eine Uhr oder ein Handy verloren ging

- **Erkennen:** Jemand meldet den Verlust.
- **Sofort:** Kontoseite oder Einstellungen → Geräte, **„Deaktivieren"**. Das wirkt sofort und lässt alles andere stehen.
- **Beheben:** Taucht das Gerät wieder auf, einschalten; es sendet nach. Sonst entkoppeln und ein neues koppeln.
  Entkopple nicht, solange noch ungesendete Einsätze zu erwarten sind.
- **Danach:** Auf einer Garmin-Uhr und dem Handy liegen ungesendete Aufzeichnungen und der Geräteschlüssel, lesbar für jemanden,
  der das Gerät öffnen kann; prüfe, ob das ein Fall für die nächste Überschrift ist. Eine Wear-OS-Uhr hat keinen
  Zugang zum Server. War jemand auf dem Handy im Browser angemeldet, soll er das Passwort ändern.

### … der Verdacht auf eine Datenpanne besteht

- **Erkennen:** Fremde Anmeldungen, ein verändertes Programm, ein offenes Backup, ein verlorenes Schlüsselblatt.
- **Sofort:** Wartungsmodus einschalten. Uhrzeit notieren. Das Protokoll je Reiter und das Zugriffsprotokoll des Hosters
  sichern. Veränderte Dateien **herunterladen, bevor** du etwas überschreibst.
- **Beheben:** Umfang klären: welche Konten, welcher Zeitraum, was im Klartext lag (Zeiten, Besatzung, Notizen der
  Diensttage, Adressen). Passwörter von Hoster, FTP, Datenbank und E-Mail wechseln, dann den
  [Serverschlüssel](#den-serverschlüssel-wechseln) und den Anteil. Betroffene Geräte neu koppeln.
- **Danach:** Bist du verantwortlich, geht eine Meldung **binnen 72 Stunden** an die Aufsichtsbehörde, wenn ein Risiko
  für Betroffene besteht (Art. 33 DSGVO), bei hohem Risiko auch an sie selbst (Art. 34). Verarbeitest du im Auftrag,
  meldest du unverzüglich an die Verantwortlichen. Hol dir dafür rechtlichen Rat; dieses Handbuch ersetzt ihn nicht.

### … der Speicher voll ist oder die Jobs stehen

- **Erkennen:** Status rot unter Backups oder Hintergrundjobs; Backups entstehen nicht mehr.
- **Sofort:** Servereinstellungen, Karte „Speicher": Welcher Balken ist voll?
- **Beheben:** Bei vollen Backups alte Stände löschen, die Aufbewahrung senken oder die Grenze anheben. Ist der Webspace
  voll, beim Hoster mehr buchen. Stehen die Jobs, den Grund in der Karte „Zustand" lesen und den
  [Zeitgeber](#einen-zeitgeber-einrichten) prüfen. Läuft eine Pause? Sie endet von selbst.
- **Danach:** Ein Komplett-Backup von Hand anstoßen und prüfen, dass es auf dem Ziel ankommt.

### … E-Mails nicht ankommen

- **Erkennen:** Einladungen oder Links fehlen; Status, Bereich E-Mail, ist orange oder rot.
- **Sofort:** Testmail schicken und die Antwort lesen.
- **Beheben:** „Hinausgegangen", aber nicht da: Spamordner, SPF und DKIM der Domain. „Gescheitert": SMTP-Zugang in der
  `config.php` prüfen. „Endgültig abgelehnt": Die Adresse ist falsch.
- **Danach:** Wartende Nachrichten gehen von selbst hinaus. Setz-Links, die inzwischen abgelaufen sind, neu senden. Bis
  dahin gibst du einen Link auf einem anderen sicheren Weg weiter.

### … die Anmeldung „Server-Anteil fehlt" sagt

- **Erkennen:** Niemand kommt hinein, auch du nicht. Die Meldung nennt den Server-Anteil statt „Passwort falsch".
- **Sofort:** Prüfen, ob die richtige `config.php` auf dem Server liegt (Wiederanlaufpaket).
- **Beheben:** Fehlt nur der Anteil: Setz dein Passwort über „Passwort vergessen?" mit deinem Wiederherstellungsschlüssel
  neu, melde dich an und trag den Anteil mit „Nachtragen vom Blatt" ein. Danach kommen alle anderen ohne Zutun wieder
  hinein. Geht keine E-Mail hinaus, trag die Zeile `'kdf_anteil' => '…'` vom Blatt von Hand in die `config.php` ein.
- **Danach:** Gibt es kein Blatt mehr, bleibt „Server-Anteil neu erzeugen": Dann setzt jede Person ihr Passwort mit dem
  Wiederherstellungsschlüssel neu. Kein Datenverlust, aber ein Vorgang für alle.

### … die BetreiberIn dauerhaft ausfällt

- **Erkennen:** Todesfall, schwere Krankheit oder Aufgabe des Dienstes.
- **Sofort:** Die zweite BetreiberIn übernimmt mit Betriebsakte und Wiederanlaufpaket. Domain, Hosting und
  Zertifikat laufen weiter, solange jemand sie bezahlt; prüfe, wann sie enden.
- **Beheben:** Betreiberadresse, Kontaktadresse und Impressum ändern, die Zugänge bei Hoster, Domain, E-Mail und
  Backup-Ziel übernehmen und neu setzen.
- **Danach:** Soll die Anlage enden: per Rundmail ankündigen, allen Zeit geben, ihr Backup oder einen Export zu ziehen
  (das kann nur jede Person selbst), die Registrierung schließen und erst nach der Frist löschen, auch auf dem
  Backup-Ziel. Was ohne die Passwörter der NutzerInnen nicht geht, kann auch eine Nachfolge nicht: verschlüsselte
  Angaben lesen.

### Der Notzugang zum Zweitfaktor

Die Seite `zweitfaktor_notweg.php` deiner Anlage ist ohne Anmeldung erreichbar, auch im Wartungsmodus. Sie hilft nur
der **einzigen** BetreiberIn und verlangt drei Dinge:

1. **Eine Datei.** Die Seite nennt einen Namen wie `zweitfaktor-notweg-3f9c….txt`. Lege per FTP eine leere Datei genau
   dieses Namens neben die `config.php`. Der Name gehört zu diesem Browserfenster; lass es offen.
2. **Den Wert aus der Datenbank**, im Werkzeug des Hosters:
   `SELECT v FROM app_state WHERE k = 'notzugang_geheim';`
3. **Deine Adresse und dein Passwort.**

Nach **„Zweitfaktor zurücksetzen"** ist er aus, Datei und Wert sind verbraucht, und eine E-Mail geht an deine Adresse.
Melde dich mit dem Passwort an und richte ihn sofort neu ein.

Stimmt etwas nicht, sagt die Seite nur: „Der Notzugang steht für dieses Konto nicht bereit." Sonst könnte jeder
ausprobieren, wie deine Anlage aussieht. Nach fünf Versuchen in einer Stunde ist die Adresse gesperrt. **Wer auf deinem
Webspace schreiben kann, hat ohnehin alles**; halte die Zugänge beim Hoster so sicher wie dein Passwort.

Nach einem Wiederanlauf mit **anderem Serverschlüssel** sind alle Zweitfaktor-Geheimnisse unlesbar. Codes, Passkeys und
der Rückweg mit dem Notfallblatt gehen weiter; danach jeweils neu einrichten.

### Die Integritätswache ist rot

Nur für Anlagen, die die Integritätswache aus dem Repositorium benutzen. Sie vergleicht täglich, ob auf dem Server liegt,
was ausgeliefert wurde, und meldet sich nur über GitHub. Schalte dort die Benachrichtigung für fehlgeschlagene Läufe
ein, sonst bleibt Rot unbemerkt. Lies das Protokoll in dieser Reihenfolge:

1. **„NICHT ERREICHBAR":** Anlage oder Netz haben nicht geantwortet. Nach einer Stunde von Hand neu starten. Bleibt es,
   beim Hoster fragen, ob er die Adresse des Läufers sperrt.
2. **Punktpfade:** 404 statt 403 heißt, der Server liest `.htaccess` nicht mehr. 403 bei `.well-known/` heißt, das
   Zertifikat wird sich nicht erneuern. **Eine Kopie der `config.php` mit 200 ist ein Ernstfall:** löschen und alles darin
   als offen behandeln.
3. **Dateien oder Anmeldeseite weichen ab:** Wurde gerade ausgeliefert, und war der Lauf grün? Wenn nicht, dieselbe Fassung
   noch einmal ausliefern.
4. **Passt beides nicht, ist es eine Manipulation.** Die Datei zuerst herunterladen, dann weiter wie bei einer
   [Datenpanne](#-der-verdacht-auf-eine-datenpanne-besteht). Passwörter, die seither eingegeben wurden, gelten als
   mitgelesen.

---

## Vorlage für die Betriebsakte

Alles, was nur für **deine** Anlage gilt. Kopiere die Tabelle, fülle sie aus und bewahre sie **außerhalb des
Repositoriums und nicht auf dem Server** auf, getrennt vom Wiederanlaufpaket. Passwörter gehören in einen
Passwortmanager; hier steht nur, wo sie liegen. Prüfe sie einmal im Halbjahr.

| Angabe | Eintrag | geprüft am |
|---|---|---|
| Adresse der Anlage, Adresse der Testanlage | | |
| BetreiberIn, erreichbar unter | | |
| zweite BetreiberIn, erreichbar unter | | |
| Hoster, Tarif, Kundennummer, Notfallnummer | | |
| Ende der Laufzeit, wer bezahlt | | |
| Domain: Anbieter, Ablaufdatum | | |
| Zertifikat: Aussteller, erneuert sich selbst? | | |
| Datenbank: Name, Werkzeug, Grenze der Verbindungen | | |
| Kontingente: Webspace, Datenbank | | |
| E-Mail: Anbieter, Absenderadresse, wer das Postfach liest | | |
| Backup-Ziel: Rechner, Ort, Anbieter | | |
| Ablageort der Zugänge (Passwortmanager) | | |
| Ablageort des Wiederanlaufpakets | | |
| Ablageorte der zwei Schlüsselblätter, Kennungen darauf | | |
| bisherige Schlüsselblätter, die noch gebraucht werden | | |
| letzte Probe der Wiederherstellung, Ergebnis | | |
| Zeitgeber: wo eingerichtet, Takt | | |
| Monitoring: Dienst, wen es benachrichtigt | | |
| Auslieferung: Repositorium, wer freigibt | | |
| eigene Apps: Zugänge der Stores, Ort der Signaturschlüssel | | |
| zuständige Aufsichtsbehörde, Meldeweg | | |
| Datenschutzbeauftragte Person, Rechtsbeistand | | |
| Eingriffe von Hand (Datum, was, warum) | | |
