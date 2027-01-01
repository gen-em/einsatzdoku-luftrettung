# Gen-EM NAdoku — Handbuch

Gen-EM NAdoku dokumentiert Notarzteinsätze. Uhr oder Handy halten unterwegs Zeiten und Orte fest, im Browser siehst
und ergänzt du alles andere. Dieses Handbuch ist für alle, die Dienste und Einsätze dokumentieren.

- **Neu hier?** Fang mit [Erste Schritte](#erste-schritte) an.
- **Nur kurz etwas nachsehen?** Das **Fragezeichen** oben rechts öffnet immer die Stelle zur Seite, auf der du
  gerade bist. Tabellen und Meldungen stehen im [Anhang](#nachschlagen).
- **Du verwaltest oder betreibst eine Installation?** Dann lies das [Betreiberhandbuch](Betreiberhandbuch.md).

**Patientendaten gehören nur in Felder mit einem Schloss.** Sie werden in deinem Browser verschlüsselt; der Server
kann sie nicht lesen. Felder mit der Zeile „Klartext — keine Patientendaten" sind nicht geschützt. Mehr dazu unter
[Verschlüsselung](#verschlüsselung).

---

## Erste Schritte

### Ein Konto bekommen

![Die Anmeldeseite](bilder/anmeldung-desktop.png)

1. Öffne die Einladungsmail, oder wähle auf der Anmeldeseite **„Neu hier? Konto anlegen"**. Den Verweis gibt es nur,
   wenn die Installation offen für neue Konten ist.
2. Klicke auf den Link in der E-Mail. Der Link zur Registrierung gilt 48 Stunden.
3. Vergib ein Passwort mit mindestens zwölf Zeichen. Gut sind vier zufällige Wörter, die nichts miteinander
   und nichts mit deinem Standort zu tun haben.
4. Die Seite zeigt deinen **Wiederherstellungsschlüssel**, und zwar nur dieses eine Mal. Drucke das Notfallblatt
   oder schreib ihn ab.
5. Melde dich an. Muss die BetreiberIn dein Konto erst freischalten, bekommst du dazu eine E-Mail.

**Ohne Wiederherstellungsschlüssel sind deine verschlüsselten Angaben verloren, wenn du das Passwort vergisst.**
Niemand sonst kann sie öffnen. Bewahre ihn getrennt von Handy und Rechner auf.

Kommt keine E-Mail an, sieh im Spam-Ordner nach und prüfe die Schreibweise. An dieselbe Adresse gehen höchstens drei
Mails am Tag, und Wegwerfadressen nimmt die Anwendung nicht an.

### Die Willkommenskarte

Nach der ersten Anmeldung führt dich eine Karte über der Tagesübersicht durch drei Schritte:

1. **Standort anlegen**: deine Wache oder Klinik.
2. **Rettungsmittel anlegen**: womit du fährst oder fliegst.
3. **Uhr oder Handy koppeln**: siehe [Geräte koppeln](#geräte-koppeln).

Mit **„Später"** verschwindet die Karte bis zur nächsten Anmeldung, mit **„nicht mehr zeigen"** ganz. Arbeiten kannst
du auch ohne sie.

### Auf dem Startbildschirm ablegen

Die Webseite lässt sich wie eine App ablegen. Sie heißt dort **„NAdoku Web"**.

1. **Android (Chrome):** Menü mit den drei Punkten, dann **„Zum Startbildschirm hinzufügen"** und
   **„Installieren"**.
2. **iPhone und iPad (Safari):** **„Teilen"**, dann **„Zum Home-Bildschirm"**. Dort meldest du dich einmal neu an.
3. **Rechner (Chrome, Edge):** das Zeichen zum Installieren rechts in der Adresszeile.

Es bleibt dieselbe Webseite und braucht Internet. Unterwegs erfassen die Uhr und die Handy-App „NAdoku", nicht sie.
Das Symbol folgt dem Zeichen in deinem Profil; nach einem Wechsel legst du sie am besten neu ab.

### Gefahrlos ausprobieren

Im Demo-Konto darfst du alles ändern und löschen. Alle Daten darin sind erfunden.

1. Melde dich an mit `demo@gen-em.org` und dem Passwort `teekanne-wanderstock-58`.
2. Probiere, was du willst: Einsätze ändern, ausschneiden, eine Uhr koppeln.

**Trag dort niemals echte Daten ein.** Das Konto ist öffentlich und nicht geschützt. 30 Minuten nach der ersten
Änderung setzt es sich selbst zurück, ein Streifen oben nennt die Uhrzeit. Adresse, Passwort und Profil lassen sich
dort nicht ändern.

---

## Sich zurechtfinden

![Die Tagesübersicht am Schreibtisch](bilder/tagesuebersicht-desktop.png)

- **Kopfleiste:** links das Zeichen, rechts Startseite, Suche, Fragezeichen für dieses Handbuch, Mond oder Sonne für
  dunkel und hell und das **Zahnrad** für die Einstellungen.
- **Leiste links:** deine Diensttage nach Jahr und Monat. Unten stehen **„Diensttag anlegen"** und
  **„Papierkorb"**.
- **Nach 30 Minuten** ohne Aktivität wirst du abgemeldet.

### Am Handy

![Dieselbe Seite am Handy mit geöffneter Schublade](bilder/schublade-mobil.png)

- Der Knopf mit den **drei Strichen** öffnet die Leiste als Schublade. Ein Tipp daneben schließt sie.
- Der Knopf mit den **drei Punkten** an einer Zeile öffnet, was du mit ihr tun kannst: bearbeiten, verschieben,
  löschen. Am Schreibtisch stehen dieselben Knöpfe offen in der Zeile.

### Einstellungen

Das Zahnrad führt zu **Profil, Geräte, Standorte, Backup** und **Import / Export**. Wer verwaltet oder betreibt,
sieht dort zusätzlich die Blöcke **Verwaltung** und **Betrieb**. Eine Zahl an einem Menüpunkt heißt: Hier ist etwas
zu tun. **Abmelden** steht unten in der Leiste.

### Streifen über dem Inhalt

| Streifen | Bedeutung |
|---|---|
| **Staging — Testdaten**, dazu eine orange Kopfleiste | eine Testanlage: hier keine echten Einsätze eintragen |
| **Ankündigung** | eine Nachricht der BetreiberIn, mit × bis zur nächsten Anmeldung ausblendbar |
| **Demo-Hinweis** | du bist im Demo-Konto |
| **Neue Datenschutzerklärung** | bleibt, bis du sie geöffnet hast |

---
## Geräte koppeln

Ein Gerät sendet erst, wenn es zu deinem Konto gehört. Du koppelst es einmal; danach läuft alles von selbst. Die
Geräte stehen unter **Einstellungen → Geräte**, getrennt nach „Garmin-Uhr" und „Android-Handy und Wear-OS-Uhr".
Höchstens **fünf Geräte** je Konto sind möglich.

### Eine Garmin-Uhr koppeln

![Eine Uhr koppeln: der Dialog mit dem Feld „Code vom Gerät"](bilder/geraet-koppeln-desktop.png)

1. Installiere **„NAdoku"** aus dem Connect IQ Store auf der Uhr. Nutzt du nicht `nadoku.gen-em.org`, trag in der
   Garmin-Connect-App unter den Einstellungen der App deine Server-Adresse ein.
2. Öffne die App, drücke auf dem Startbild kurz **DOWN** und halte dann **START**. Die Uhr zeigt sechs Zeichen.
3. Öffne im Browser **Einstellungen → Geräte → „Weitere Uhr koppeln"**, tippe den Code ein und bestätige mit
   **„Verbinden"**.
4. Uhr und Browser zeigen jetzt eine sechsstellige Zahl, den **Vergleichswert**. Ist sie gleich, tippe im Browser
   **„Wert stimmt"** und drücke an der Uhr **START**, dann **Ja**.
5. Die Uhr meldet „Gekoppelt". Du bekommst eine E-Mail über das neue Gerät.

Für alles zusammen hast du zehn Minuten. Bei der Venu 3s heißen die Tasten anders, siehe
[Tasten je Uhr](#tasten-je-uhr).

### Ein Android-Handy koppeln

![Der Vergleichswert am Handy](bilder/handy-koppeln-vergleich.png)

1. Installiere die App: aus dem Play Store oder über **Einstellungen → Geräte → „Weiteres Gerät koppeln"** als
   Datei. Nötig ist **Android 12** oder neuer.
2. Tippe in der App auf **„Kopplung starten"**. Das Handy zeigt sechs Zeichen.
3. Trag sie im Browser unter **Einstellungen → Geräte → „Weiteres Gerät koppeln"** ein und bestätige mit
   **„Verbinden"**.
4. Vergleiche die sechsstellige Zahl. Ist sie gleich, tippe im Browser **„Wert stimmt"** und am Handy **„Ja,
   gleiche Zahl"**. Die Reihenfolge ist egal.
5. Auf der Startseite der App steht „Gekoppelt" und darunter „Herkunft gesichert".

Eine **Wear-OS-Uhr** koppelst du nicht selbst. Sie gehört zum Handy und sendet über dieses; es genügt, die App auch
auf der Uhr zu installieren (Wear OS 3 oder neuer).

### Die Zahl ist anders

Tippe **„Wert ist anders"**. Die Kopplung bricht ab. Dann hat sich gerade ein fremdes Gerät gemeldet, oder jemand
steht zwischen Browser und Gerät. Hol einen neuen Code und versuche es noch einmal; passiert es wieder, sag der
BetreiberIn Bescheid. Gib einen Code nie an andere weiter, und prüfe auf dem Gerät, ob **deine** E-Mail-Adresse
dort steht.

### Ein Gerät umbenennen, sperren oder entkoppeln

![Die Geräteliste](bilder/geraete-desktop.png)

1. Öffne **Einstellungen → Geräte**.
2. Öffne am Gerät das Menü mit den drei Punkten.
3. Wähle **„Bezeichnung ändern"**, **„Deaktivieren"** oder **„Entkoppeln"**.

- **Deaktivieren** sperrt das Senden sofort. Mit „Aktivieren" geht es weiter. Der Platz bleibt belegt.
- **Entkoppeln** nimmt dem Gerät den Zugang und gibt den Platz frei.
- Was schon auf dem Server ist, bleibt in beiden Fällen erhalten.

### Uhr oder Handy verloren

1. Öffne sofort **Einstellungen → Geräte**.
2. Wähle am Gerät **„Deaktivieren"** oder **„Entkoppeln"**.

Lesen kann ein Finder auf dem Server nichts. Ohne die Sperre könnte er aber weiter hochladen. **Was noch nicht
gesendet war, liegt auf der Garmin-Uhr und auf dem Handy lesbar.** Erfährt das Gerät beim nächsten Sendeversuch von
der Sperre, löscht es diese Daten nach 30 Tagen selbst; kommt es nie wieder ins Netz, bleiben sie liegen. Eine
Wear-OS-Uhr hat keinen Zugang zum Server.

### Eine geteilte Uhr weitergeben

1. Beende deinen Dienst und warte, bis die Uhr „Sync vollständig" zeigt.
2. Halte auf der Sync-Seite **START** und bestätige mit **Ja**. Die Uhr meldet „Getrennt".
3. Die nächste Person hält wieder **START** und koppelt mit ihrem Konto.

Hatte die Uhr beim Trennen keine Verbindung, steht dort „Altes Gerät im Web löschen". Dann entkopple sie zusätzlich
unter **Einstellungen → Geräte**.

---

## Mit der Garmin-Uhr dokumentieren

Uhr und Handy zeichnen beide Dienst, Phasen und GPS auf. Du brauchst nur eines von beiden. Die Tastennamen hier gelten
für Fenix und Forerunner; was bei der Venu anders ist, steht unter [Tasten je Uhr](#tasten-je-uhr).

### Einen Dienst beginnen und beenden

![Das Startbild der Uhr](bilder/uhr-start.png)

1. Öffne NAdoku. Die Uhr fragt „Dienst beginnen?".
2. Drücke **START**. Ab jetzt zeichnet sie GPS auf. Steht dort „Nicht gekoppelt", kopple die Uhr zuerst.
3. Am Dienstende halte **START** eine Sekunde. Das Schnellmenü geht auf.
4. Wähle **„Einsatztag beenden"** und bestätige.
5. Lass die Uhr in der Nähe des Telefons, bis die Sync-Seite „Sync vollständig" zeigt.

Jeder Beginn legt einen eigenen Diensttag an. Geht ein Dienst über Mitternacht, zählt der Tag, an dem er begann.
Startet die Uhr zwischendurch neu, läuft der Dienst weiter.

### Einen Einsatz mitschreiben

![Ein laufender Einsatz auf der Uhr](bilder/uhr-einsatz.png)

1. Drücke bei der Alarmierung **START**. Die Uhr hält Zeit und Ort fest und zeigt die Phase.
2. Drücke bei jeder weiteren Phase wieder **START**.
3. Nach „Einsatzende" fragt die nächste Betätigung nach dem Abschluss. Bestätige mit **Ja**, dann wird der Einsatz
   gesendet.

Eine Phase auslassen oder noch einmal setzen: **START** eine Sekunde halten und die Phase im Schnellmenü wählen.
Vertippt? Korrigiere die Zeit später im Browser, siehe
[Einen Einsatz bearbeiten](#einen-einsatz-bearbeiten). Die Phasen stehen unter
[Einsatzphasen](#einsatzphasen).

### Eine Reanimation mitschreiben

![Die Reanimationsanzeige mit dem Zwei-Minuten-Zähler](bilder/uhr-reanimation.png)

1. Drücke auf der Hauptanzeige kurz **UP**, dann **START**. Gesamtdauer und Zwei-Minuten-Zähler laufen.
2. Halte die Maßnahmen fest: **UP** für Adrenalin, **DOWN** für Defibrillation.
3. Drücke **START** bei der Rhythmuskontrolle. Sie und die Defibrillation starten den Zähler neu.
4. Alles andere steht im Menü: **START** halten, zum Beispiel für Amiodaron, Zugang, Intubation oder ROSC.
5. Wähle zum Schluss im Menü **„Rea BEENDEN"** und danach **„Rea beenden"**.

Die Uhr vibriert vor Ablauf der zwei Minuten, siehe [Vibration](#vibration-bei-der-reanimation). Auf der Venu stehen
Adrenalin und Defibrillation nur im Menü. Alle Tasten: [Tasten in der Reanimation](#tasten-in-der-reanimation).

### Prüfen, ob alles gesendet ist

1. Blättere zur **Sync-Seite**. Vom Startbild aus genügt kurz **DOWN**.
2. Lies die Zeile: Grün „Sync vollständig" heißt fertig, Orange nennt die Zahl der offenen Pakete, Rot nennt ein
   Problem.

Die Uhr sendet beim Abschluss eines Einsatzes, dazwischen etwa stündlich und am Ende des Dienstes. Sie löscht erst,
wenn der Server den Empfang bestätigt hat. Was die roten Meldungen bedeuten, steht unter
[Meldungen der Uhr](#meldungen-der-uhr).

---

## Mit dem Handy dokumentieren

Die App gibt es für Android. Mit einer Wear-OS-Uhr bedienst du sie auch vom Handgelenk.

### Einen Dienst mit dem Handy führen

![Die Startseite der App](bilder/handy-start.png)

1. Wähle **„Mit Phasenknöpfen"** oder **„Nur aufzeichnen"**. Umschalten kannst du jederzeit.
2. Tippe auf **„Dienst beginnen"**. Der Standort muss eingeschaltet sein.
3. Arbeite normal weiter. Die App zeichnet auch bei ausgeschaltetem Bildschirm auf.
4. Tippe am Ende auf **„Dienst beenden"**.
5. Warte, bis auf der Startseite „Alles gesendet" steht.

### Einen Einsatz mit dem Handy mitschreiben

![Ein laufender Einsatz in der App](bilder/handy-einsatz.png)

1. Tippe bei der Alarmierung auf **„2 · Alarmierung"**.
2. Tippe bei jeder weiteren Phase auf den blauen Knopf.
3. Tippe am Ende auf **„Einsatz abschließen"**.

Unter **„Alle Phasen zeigen"** springst du zu jeder Phase. Tippst du eine gesetzte Phase noch einmal an, kommt eine
zweite Zeit dazu. Eine Reanimation hält nur die Garmin-Uhr fest; am Handy
dokumentierte Einsätze ergänzt du dafür im Browser.

### Mit der Wear-OS-Uhr

1. Installiere die App auf Handy und Uhr und kopple das Handy.
2. Beginne den Dienst an der Uhr oder am Handy. Beide zeigen denselben Stand.
3. Setze die Phasen an der Uhr oder am Handy.

GPS und Senden übernimmt das Handy. Zeigt die Uhr „keine Ortung", schalte am Handy den Standort ein. Ist das Handy
nicht gekoppelt, beginnt die Uhr keinen Dienst. War das Handy länger als zwölf Stunden nicht erreichbar, verfällt ein
an der Uhr begonnener Dienst.

### Wenn die App sich meldet

![Alles gesendet](bilder/handy-gesendet.png)

- **Vibration alle zehn Minuten:** Der Dienst läuft, aber es wird nichts aufgezeichnet. Die Startseite nennt den
  Grund. Bei „Nicht stören" kommt die Vibration unter Umständen nicht durch.
- **Akku bei 25, 15 und 10 Prozent:** Die App bietet an, den Dienst zu beenden. Von selbst beendet sie ihn nie.
- **Nach einem Neustart des Telefons** musst du es einmal entsperren, bevor die App weitersendet.
- Alle Zeilen der Startseite stehen unter [Meldungen der Handy-App](#meldungen-der-handy-app).

---
## Diensttage und Einsätze im Browser

Ein **Diensttag** ist ein Dienst mit Standort, Rettungsmittel und Besatzung. Darin liegen die **Einsätze** und
dazwischen die **Ruhesegmente**, also das, was das Gerät ohne laufenden Einsatz aufgezeichnet hat.

### Die Tagesübersicht

![Die Einsatztabelle des Tages](bilder/tagesuebersicht-einsaetze-desktop.png)

Nach der Anmeldung siehst du den neuesten Diensttag.

- **Tag wechseln:** links in der Leiste. Liegen zwei Dienste auf einem Datum, steht die Uhrzeit des Beginns dabei.
- **Einsatz öffnen:** auf die Zeile klicken. Ein Klick auf eine Spaltenüberschrift sortiert; am Handy sortierst du
  mit dem Pfeilsymbol.
- **Alles Weitere zum Tag:** der Knopf mit den drei Punkten neben dem Datum.
- **Karte:** jeder Einsatz in einer eigenen Farbe, das Ruhesegment in Graublau. Eine gestrichelte Linie ist eine
  Luftlinie, kein aufgezeichneter Weg. Die Knöpfe stehen unter [Die Karte bedienen](#die-karte-bedienen).

### Standort, Rettungsmittel und Besatzung eintragen

![Die Diensttag-Daten im Formular](bilder/diensttag-daten-desktop.png)

1. Öffne den Diensttag und wähle an der Karte **„Diensttag-Daten"** den Knopf **„Bearbeiten"**.
2. Wähle Standort und Rettungsmittel. Die passenden Besatzungsfelder erscheinen sofort.
3. Trag die Namen ein und **speichere**.

Fährst du einmalig auf einem fremden Fahrzeug, wähle **„Anderes Rettungsmittel …"** und gib Bezeichnung, Typ,
Betriebsart und Standort ein. Es gilt nur für diesen Tag und kommt nicht in deine Stammdaten. Notizen des Diensttags
sind Klartext: Dort gehören keine Patientendaten hinein.

### Einen Diensttag von Hand anlegen

![Diensttag anlegen](bilder/diensttag-anlegen-desktop.png)

Für Tage, an denen kein Gerät mitlief.

1. Wähle unten in der Leiste **„Diensttag anlegen"**.
2. Gib Datum und Uhrzeit des Dienstbeginns ein.
3. Wähle Standort und Rettungsmittel. Beides geht auch später.
4. Wähle **„Diensttag anlegen"** und trag danach die Einsätze nach.

### Einen Einsatz ansehen

![Die Einsatzansicht](bilder/einsatzansicht-desktop.png)

1. Klicke in der Tagesübersicht auf den Einsatz.
2. Steht oben eine blaue Meldung, wähle **„Entsperren"** und gib dein Passwort ein. Danach sind die geschützten
   Angaben bis zur Abmeldung sichtbar.

Zeigst du auf eine Zeile der **Einsatzphasen**, färbt sich das zugehörige Stück Weg auf der Karte. Über
**„Aktionen"** verschiebst oder löschst du den Einsatz oder lädst seine GPS-Daten herunter. Was die Plaketten neben
der Uhrzeit bedeuten, steht unter [Woher ein Einsatz stammt](#woher-ein-einsatz-stammt).

### Einen Einsatz bearbeiten

![Das Einsatzformular](bilder/einsatzformular-desktop.png)

1. Öffne den Einsatz und wähle **„Bearbeiten"**.
2. Ergänze PatientIn, Einsatzort, Transport und was sonst dazugehört.
3. Prüfe unten die Phasen und die Uhrzeiten.
4. Wähle **„Speichern"** in der Leiste am unteren Rand. Sie erscheint, sobald du etwas geändert hast. Strg-Enter geht
   auch.

Ab dem Speichern ändert dein Gerät diesen Einsatz nicht mehr, es ergänzt nur noch GPS-Daten. **„Abbrechen"** verwirft
deine Eingaben nach einer Rückfrage. Wie Uhrzeiten, Datum und Orte einzugeben sind, steht unter
[Felder im Einsatzformular](#felder-im-einsatzformular).

### Einen Einsatz nachtragen

1. Öffne den Diensttag und wähle **„Einsatz nachtragen"**.
2. Trag Phasen mit Uhrzeit ein. Zeiten nach Mitternacht erkennt die Anwendung.
3. Fülle den Rest aus und **speichere**.

Mit **„Weiteren Einsatz nachtragen"** geht es gleich weiter. Hat dein Gerät die Fahrt aufgezeichnet und nur niemand
einen Knopf gedrückt, schneide den Einsatz stattdessen aus den GPS-Daten aus.

### Einen vergessenen Einsatz ausschneiden

![Einen Einsatz aus dem Ruhesegment ausschneiden](bilder/einsatz-schneiden-desktop.png)

1. Öffne am Diensttag das Menü mit den drei Punkten und wähle **„Einsatz aus GPS-Daten ausschneiden"**.
2. Wähle am richtigen Ruhesegment **„Schneiden"**.
3. Trag Beginn und Ende ein, wenn du magst auch Phasenzeiten. Darunter steht, was entsteht.
4. Wähle **„Einsatz erzeugen"**.
5. Öffne den neuen Einsatz und ergänze Einsatzort, Diagnose und alles Übrige.

Der Weg gehört danach zum Einsatz und nicht mehr zum Ruhesegment. **„Schnitt zurücknehmen"** macht es rückgängig,
solange du am Einsatz nichts ergänzt hast und die Aufzeichnung noch nicht verdichtet ist. Sonst lösche den Einsatz.

### Ein Stück Aufzeichnung löschen

Lief der Dienst nach Feierabend weiter, lösche nur diesen Teil.

1. Öffne wie eben **„Einsatz aus GPS-Daten ausschneiden"** und dort **„Schneiden"**.
2. Trag Beginn und Ende des Stücks ein.
3. Wähle **„Zeitraum löschen"** und bestätige.

Die Punkte sind **endgültig** weg und kommen auch vom Gerät nicht zurück. Die ganze Aufzeichnung löschst du mit dem
Diensttag.

### Einsatz beim falschen Diensttag

![Einen Einsatz verschieben](bilder/einsatz-verschieben-desktop.png)

1. Öffne den Einsatz und wähle **„Aktionen" → „Verschieben"**.
2. Wähle den richtigen Diensttag und bestätige.

Die Uhrzeiten bleiben, wie sie sind.

### Diensttag am falschen Datum

Das passiert, wenn die Uhr des Geräts falsch ging.

1. Öffne am Diensttag das Menü mit den drei Punkten und wähle **„Datum ändern"**.
2. Gib das richtige Datum ein. Die Seite zeigt, was mitwandert.
3. Bestätige und **lass den Tab offen**, bis die Karte des Tages wieder da ist.

Alle Einsätze, Phasen und GPS-Daten wandern mit, die Uhrzeiten bleiben. Hast du den Tab zu früh geschlossen und die
Ortsdaten öffnen sich nicht, ändere das Datum zurück und noch einmal vor.

### Zwei Diensttage zusammenführen

![Zwei Diensttage zusammenführen](bilder/diensttag-zusammenfuehren-desktop.png)

Nötig, wenn die App im selben Dienst zweimal gestartet wurde oder Uhr **und** Handy mitliefen. Überschneiden sich
zwei Tage um mehr als eine Viertelstunde, weist die Tagesübersicht darauf hin.

1. Öffne den Diensttag, der **bleiben** soll.
2. Öffne das Menü mit den drei Punkten und wähle **„Anderen Diensttag aufnehmen"**.
3. Wähle den zweiten Tag. Zur Wahl stehen drei Tage davor und danach.
4. Prüfe die Vorschau und entscheide, welche Angaben gelten, wenn sich beide widersprechen.
5. Bestätige.

**Das lässt sich nicht rückgängig machen.** Haben zwei Geräte denselben Einsatz aufgezeichnet, steht er danach doppelt
im Tag; lösche einen davon. Ein luftgebundener und ein bodengebundener Tag lassen sich nicht zusammenführen. Waren es
zwei echte Dienste, lass beide stehen.

### GPS-Daten herunterladen

![Die GPS-Daten eines Diensttags](bilder/gps-daten-desktop.png)

1. Öffne am Diensttag das Menü mit den drei Punkten und wähle **„GPS-Daten als GPX"**.
2. Wähle an einer Zeile **„GPX"**, oder kreuze mehrere an und wähle **„Auswahl als GPX"**.

**Die Datei ist nicht verschlüsselt und verrät den Einsatzort.** Geh mit ihr um wie mit Patientendaten.

### Eine GPX-Datei hinzufügen

1. Öffne am Diensttag das Menü mit den drei Punkten und wähle **„GPX importieren"**.
2. Wähle die Datei und was sie ist: **„Ruhesegment"** für einen ganzen Dienst, **„Einsatz"** für genau einen Einsatz.
3. Starte den Import. Aus einem Ruhesegment schneidest du danach die Einsätze aus.

Die Datei braucht einen Track mit Zeitangaben, höchstens 50 000 Punkte und 12 MB. Lehnt der Dialog sie ab, steht der
Grund dabei und nichts wurde geändert.

### Ein Jahr oder einen Monat auswerten

![Die Übersicht eines Zeitraums](bilder/zeitraum-desktop.png)

1. Wähle in der Leiste das **Balkensymbol** neben dem Jahr oder Monat.
2. Stell oben **Gemischt**, **Luft** oder **Boden** ein. Das gilt für Kacheln, Tabelle und Karte.
3. Klicke auf eine Kachel mit Punkt, etwa „Längste Einsatzdauer", um den Einsatz in Tabelle und Karte zu sehen.

Durchschnitte rechnen mit allen Diensttagen, auch mit einsatzfreien. Ein Dienst über Mitternacht zählt ganz zu dem
Tag, an dem er begann. Welche Kachel was zählt, steht unter [Kacheln der Übersicht](#kacheln-der-übersicht).

### Einsätze suchen

![Die Suche](bilder/suche-desktop.png)

1. Wähle **Suche** in der Kopfleiste. Steht oben ein Hinweis, **entsperre** zuerst; sonst fehlen Treffer.
2. Gib einen oder mehrere Begriffe ein. Alle müssen vorkommen, aber nicht im selben Feld.
3. Grenze links mit den Filtern ein. Am Handy stehen sie hinter **„Filter"**.
4. Klicke auf eine Zeile, um den Einsatz zu öffnen.

Gesetzte Filter stehen als Plaketten über den Treffern, das Kreuz entfernt sie. Die Adresse der Seite enthält deine
Suche; du kannst sie als Lesezeichen ablegen. Gib sie nicht weiter, wenn ein Name darin steht. Für verknüpfte Begriffe
siehe [Suchbegriffe verknüpfen](#suchbegriffe-verknüpfen).

---
## Löschen und Papierkorb

![Der Papierkorb](bilder/papierkorb-desktop.png)

### Einen Einsatz oder Diensttag löschen

1. Einsatz: Öffne ihn und wähle **„Aktionen" → „Löschen"**. Diensttag: Wähle im Menü mit den drei Punkten **„Tag
   löschen"**.
2. Prüfe, was mitgeht. Ein Diensttag nimmt **alle** seine Einsätze und GPS-Daten mit.
3. Bestätige.

Gelöschtes bleibt **90 Tage** im Papierkorb und verschwindet danach endgültig.

### Etwas zurückholen

1. Öffne den **Papierkorb** unten in der Leiste.
2. Wähle an der Zeile **„Wiederherstellen"**.

Ein Einsatz lässt sich erst zurückholen, wenn sein Diensttag wieder da ist. **„Endgültig löschen"** lässt sich nicht
rückgängig machen. Steht dort „Aktives an diesem Diensttag", verschiebe zuerst, was du behalten willst.

### Wenn das Gerät noch nachliefert

Für einen gelöschten Einsatz nimmt der Server nichts mehr an. Liegt ein ganzer Diensttag im Papierkorb und sendet das
Gerät noch etwas dazu, entsteht ein neuer Diensttag, damit nichts verloren geht. Lösche ihn oder führe ihn mit einem
anderen zusammen.

---

## Standorte und Rettungsmittel

Hier legst du an, was du immer wieder brauchst: deinen Standort, seine Fahrzeuge, die Besatzung und die Zielkliniken.
Die Formulare schlagen es dann vor. Für einen einzelnen Dienst auf einem fremden Fahrzeug brauchst du das nicht.

### Einen Standort anlegen

![Die Liste der Standorte](bilder/standorte-desktop.png)

1. Öffne **Einstellungen → Standorte** und wähle **„Anlegen"**.
2. Gib den Namen ein und, wenn du magst, die **Lage**. Sie erscheint auf der Karte.
3. Speichere. Du landest auf der Seite des Standorts.

### Ein Rettungsmittel anlegen

![Die Seite eines Standorts](bilder/standort-desktop.png)

1. Öffne den Standort und wähle in der Karte **„Rettungsmittel"** den Knopf **„Anlegen"**.
2. Gib Bezeichnung, Typ und Art ein: **luftgebunden** oder **bodengebunden**.
3. Hake die Rollen an, die besetzt werden, und falls vorhanden **Winde** und **Bergwacht**. Die NotärztIn bist du und
   stehst nicht in der Liste.
4. Trag einen **Kurznamen** ein, wenn die Bezeichnung lang ist. Er steht in der Leiste links.
5. Speichere.

Welcher Typ was kann, steht unter [Typen von Rettungsmitteln](#typen-von-rettungsmitteln).

### Besatzung, Zielkliniken und weitere Einträge

1. Öffne den Standort und die passende Karte: **Besatzung, Zielkliniken, Weitere Rettungsmittel** oder
   **Bergwacht**.
2. Wähle **„Anlegen"**, fülle den Dialog aus und speichere.

Jeder Eintrag gehört zu genau einem Standort. Eine Klinik, die du von zwei Standorten anfährst, legst du zweimal an.
Mit Koordinaten erscheint sie auf der Karte. In den Formularen kannst du immer auch etwas eintippen, das hier nicht
steht.

### Vorbelegen, ändern, löschen

- **„Als Vorbelegung"** setzt einen Stern. Neue Diensttage beginnen mit diesem Standort oder Rettungsmittel.
- **Änderungen gelten nur für neue Diensttage.** Was du schon dokumentiert hast, bleibt, wie es war.
- **Löschen** geht ohne Papierkorb, nach einer Rückfrage. Mit einem Standort gehen seine Einträge. Rettungsmittel vom
  Typ Bergwacht, Veranstaltung und Sonstiges bleiben und stehen danach unter **„Ohne Standort"**.

---
## Verschlüsselung

Angaben zu PatientIn und Ort verschlüsselt dein Browser mit einem Schlüssel, der aus deinem Passwort entsteht. Uhr und
Handy verschlüsseln GPS-Daten, Orte und Reanimation, bevor sie senden. Der Server speichert nur, was er nicht lesen
kann. Die Verschlüsselung ist immer an. Einzige Ausnahme ist das Demo-Konto.

### Entsperren

1. Steht auf einer Seite **„gesperrt"**, wähle **„Entsperren"**.
2. Gib dein Kontopasswort ein. Es bleibt in deinem Browser.

Danach ist alles lesbar, in allen Tabs, bis du dich abmeldest oder eine halbe Stunde nichts tust. Nach einer Anmeldung
mit Passkey und in manchen privaten Fenstern musst du öfter entsperren. **Melde dich an fremden oder geteilten
Rechnern immer ab.** Den Browser nur zu schließen genügt nicht.

### Das Notfallblatt

Auf dem Notfallblatt steht dein Wiederherstellungsschlüssel. Du brauchst ihn, wenn du dein Passwort vergisst oder dein
Zweitfaktor verloren ist.

1. Drucke es, sobald der Schlüssel angezeigt wird, mit **„Notfallblatt drucken"**. Später geht das nicht mehr.
2. Lege es dorthin, wo du es in fünf Jahren noch findest und sonst niemand: Dokumentenordner, Bankschließfach oder
   Passwortmanager.

Öffnet sich kein Druckfenster, erlaube Pop-ups für diese Seite. NAdoku fragt nach 30 Tagen, nach sechs Monaten und
dann jährlich, ob du das Blatt noch hast.

### Einen neuen Schlüssel erzeugen

Wenn das Blatt verlegt ist oder jemand es gesehen haben könnte:

1. Öffne **Einstellungen → Profil**, Karte **„Wiederherstellungsschlüssel"**.
2. Wähle **„Neuen Schlüssel erzeugen"** und gib dein Passwort ein.
3. Drucke das neue Notfallblatt und vernichte das alte. Es gilt nicht mehr.

Deine Daten bleiben unverändert.

### Passwort und Schlüssel verloren

Dann sind die verschlüsselten Angaben **unwiederbringlich verloren**. Auch Verwaltung und BetreiberIn können sie nicht
öffnen. Prüfe vorher, ob du irgendwo noch angemeldet bist: Dort kannst du mit deinem Passwort einen neuen Schlüssel
erzeugen oder ein Backup anlegen. Auch ein eigenes Backup mit bekanntem Backup-Passwort rettet die Daten.

---

## Backup, Import und Export

Ein **Backup** sichert dein ganzes Konto und lässt sich wieder einspielen. Ein **Export** ist eine Liste zum
Weiterverarbeiten und ersetzt kein Backup.

### Ein Backup erstellen

![Die Seite Backup](bilder/backup-desktop.png)

1. Öffne **Einstellungen → Backup** und entsperre, falls nötig.
2. Vergib ein Backup-Passwort mit mindestens zwölf Zeichen, oder setz den Haken **„Mein Kontopasswort verwenden"**.
3. Starte das Backup und warte auf die Abschlussmeldung. Sie nennt den Dateinamen.
4. Lege die Datei (`.edbak`) und das Passwort getrennt voneinander ab.

Die Datei enthält alle Einsätze, GPS-Daten, Stammdaten und den Papierkorb. **Geschützt ist sie nur durch das
Backup-Passwort**, und niemand kann es wiederherstellen.

### Ein Backup einspielen

1. Öffne **Einstellungen → Backup** und entsperre.
2. Wähle die Datei und gib das Backup-Passwort ein. Die Seite zeigt, aus welchem Konto und von wann sie stammt.
3. Starte das Einspielen und lies die Abschlussmeldung.

Es wird nur ergänzt, was fehlt. Vorhandenes bleibt, und zweimal einspielen schadet nicht. Die Datei geht auch in ein
anderes Konto. Eintragungen aus dem Papierkorb kommen in den Papierkorb zurück, mit neuer Frist. Farben und Meldungen
stehen unter [Meldungen beim Backup](#meldungen-beim-backup).

### Ein Konto-Backup der Verwaltung

Die Verwaltung kann zusätzlich Backups deines Kontos anlegen. Lesen kann sie deine geschützten Angaben darin nicht.
Besteht dein Konto weiter, spielt sie das Backup selbst ein. Wurde dein Konto neu angelegt, gibt sie es für dich frei:

1. Öffne **Einstellungen → Backup**, Abschnitt **„Für dich freigegebenes Backup"**.
2. Gib den **Wiederherstellungsschlüssel des alten Kontos** ein und bestätige.

Ohne diesen Schlüssel geht es nicht. Verlass dich deshalb nicht allein darauf und lege eigene Backups an.

### Eine Einsatzliste übernehmen

![Import und Export](bilder/import-export-desktop.png)

1. Öffne **Einstellungen → Import / Export**, wähle **„Liste übernehmen"** und entsperre, falls nötig.
2. Wähle die Datei (Excel, CSV oder ein Archiv aus dem Export). Ergänze, was die Seite fragt, zum Beispiel das Jahr.
3. Prüfe die Tabelle. Gelb ist ein Hinweis, Rot ein Fehler: korrigiere ihn in der Zelle oder hake „überspringen" an.
4. Entscheide bei Dubletten: überspringen, überschreiben oder trotzdem anlegen.
5. Wähle **„Übernehmen"**. Entweder kommen alle Zeilen an oder keine.

Die Datei bleibt in deinem Browser. „Überschreiben" löscht nichts, wozu die Datei keine Angabe enthält.

### Eine Einsatzliste ausgeben

1. Öffne **Einstellungen → Import / Export** und wähle **„Liste ausgeben"**.
2. Wähle den Zeitraum und das [Format](#exportformate).
3. Entscheide, ob **personenbezogene Angaben** mitgehen. Ohne den Haken fehlen PatientIn, Orte, Besatzung, Notizen,
   Transportziel und Reanimation.
4. Lass **„Mit Passwort schützen"** eingeschaltet und vergib ein Passwort.
5. Starte den Export und bestätige die Rückfrage.

**Ab dem Speichern schützt NAdoku die Datei nicht mehr.** Das Passwort steht nirgends und lässt sich nicht
zurücksetzen. Zum Öffnen brauchst du 7-Zip (Windows), Keka oder The Unarchiver (macOS).

---
## Dein Konto

### Anmelden

1. Gib E-Mail-Adresse und Passwort ein. Groß- und Kleinschreibung der Adresse ist egal.
2. Mit Zweitfaktor: Gib den Code aus deiner App ein oder wähle **„Mit Passkey bestätigen"**.

Nach mehreren Fehlversuchen ist das Konto für eine Weile gesperrt; die Meldung nennt, bis wann. Ein Gerät, das du dir
gemerkt hast, ist davon ausgenommen. Weitere Meldungen stehen unter
[Meldungen bei der Anmeldung](#meldungen-bei-der-anmeldung).

### Passwort vergessen

1. Wähle auf der Anmeldeseite **„Passwort vergessen oder erstmalig setzen"**.
2. Öffne den Link aus der E-Mail. Er gilt eine Stunde, und immer nur der neueste.
3. Gib deinen **Wiederherstellungsschlüssel** vom Notfallblatt ein und vergib ein neues Passwort.

Fehlt dir der Schlüssel, lies [Passwort und Schlüssel verloren](#passwort-und-schlüssel-verloren).

### Passwort ändern

1. Öffne **Einstellungen → Profil**.
2. Gib das aktuelle und zweimal das neue Passwort ein und speichere.

Alle anderen Geräte und Browser werden dabei abgemeldet, gemerkte Geräte vergessen. Hast du den Verdacht, dass jemand
mitliest, ist das der richtige Schritt. Der Balken unter dem Feld zeigt, wie stark das Passwort ist. Abgelehnt werden
geläufige Wörter und Muster; darunter steht, welche.

### Name, Adresse und Zeichen ändern

![Das Profil](bilder/profil-desktop.png)

1. Öffne **Einstellungen → Profil**.
2. Ändere Name oder Logo und speichere. Für eine neue **E-Mail-Adresse** brauchst du zusätzlich dein Passwort.
3. Neue Adresse: Öffne die E-Mail an die **neue** Adresse und klicke auf der Seite **„Adresse bestätigen"**. Der Link
   gilt 24 Stunden.

Bis zum Klick gilt die alte Adresse. An sie geht außerdem eine Warnung. Beim Logo hast du die Wahl zwischen
Hubschrauber, Fahrzeug, wechselnd je Anmeldung und dem Standard der Installation. Es steht in der Kopfleiste und im
Symbol des Browser-Tabs.

### Hell, dunkel und Adresssuche

- **Karte „Darstellung":** „Umschalter" und „Folgt System" richten sich nach deinem Gerät und zeigen Mond oder Sonne
  in der Kopfleiste; ein Klick darauf gilt bis zur Abmeldung. „Immer hell" und „Immer dunkel" sind fest. Landkarte
  und Ausdrucke bleiben hell.
- **Karte „Datenschutz":** Der Schalter **„Adressvorschläge aus dem Internet"** bestimmt, ob dein Browser getippte
  Adressen und gewählte Koordinaten an den dort genannten Dienst schickt. Ausgeschaltet gibt es keine Vorschläge;
  Koordinaten, Plus Codes und die Karte funktionieren weiter.

### Zweitfaktor

Zusätzlich zum Passwort brauchst du dann einen sechsstelligen Code aus einer Authenticator-App. Für Support, Admin und
BetreiberIn ist das Pflicht, für alle anderen empfohlen.

1. Öffne **Einstellungen → Profil**, Karte **„Zweitfaktor"**, und wähle **„Einrichten"**.
2. Scanne den QR-Code mit der App. Am Handy tippst du stattdessen auf **„In der Authenticator-App öffnen"**.
3. Gib den Code aus der App ein und wähle **„Einschalten"**.
4. Drucke die zehn **Wiederherstellungscodes** mit **„Codeblatt drucken"**. Sie erscheinen nur einmal.

Jeder dieser Codes ersetzt einmal das Handy. Bewahre das Blatt getrennt vom Handy auf. Unter **„Verwalten"** kannst du
neue Codes erzeugen, gemerkte Geräte vergessen, Passkeys pflegen und den Zweitfaktor ausschalten. Mit einer
Pflichtrolle fehlt der Knopf zum Ausschalten.

### Ein Gerät merken oder einen Passkey nutzen

- **„Dieses Gerät n Tage merken":** Setz den Haken beim Code, dann fragt dieser Browser so lange nur noch nach dem
  Passwort. Tu das nicht an einem Rechner, den andere mitbenutzen.
- **Passkey:** Statt den Code abzutippen, bestätigst du mit Fingerabdruck, Gesicht, PIN oder Sicherheitsschlüssel. Du
  legst ihn unter **Profil → Zweitfaktor → „Verwalten" → „Passkey hinzufügen"** an. Möglich sind zehn. Die App
  bleibt daneben nötig.
- **„Code bestätigen":** Vor einigen Handlungen fragt die Seite noch einmal nach einem Code, der höchstens 15 Minuten
  alt ist, zum Beispiel vor einem neuen Passkey oder neuen Wiederherstellungscodes. Löse die Handlung danach noch
  einmal aus.

### Handy mit dem Zweitfaktor verloren

1. Melde dich mit deinem Passwort an.
2. Wähle **„Wiederherstellungscode verwenden"** und gib einen Code vom Codeblatt ein.
3. Ist auch das Blatt weg: Wähle **„Gerät und Codes verloren? Wiederherstellungsschlüssel verwenden"**, gib den
   Schlüssel vom Notfallblatt ein und wähle **„Zweitfaktor zurücksetzen"**.
4. Richte den Zweitfaktor mit dem neuen Handy wieder ein.

Fehlt alles, setzt die Verwaltung den Zweitfaktor zurück. Passkeys gehen dabei mit verloren und müssen neu angelegt
werden.

### Wie voll ist dein Konto?

Unter **Einstellungen → Profil** stehen Einsätze und Speicher mit ihrer Grenze. Ab 80 Prozent bekommst du eine
Nachricht. Bei 100 Prozent kommt nichts Neues mehr hinein; ansehen, bearbeiten und löschen geht weiter, und Uhr und
Handy behalten ihre Daten, bis wieder Platz ist. Dann lösche alte Diensttage oder bitte die Verwaltung um mehr. Was im
Papierkorb liegt, zählt nicht mit.

### Konto löschen

1. Willst du deine Daten behalten, sichere sie zuerst, siehe [Ein Backup erstellen](#ein-backup-erstellen).
2. Öffne **Einstellungen → Profil** und geh ganz nach unten.
3. Gib dein Passwort ein und bestätige.

Das Konto ist sofort gesperrt und wird nach **30 Tagen** endgültig gelöscht. Meldest du dich vorher noch einmal
vollständig an, ist die Löschung zurückgenommen. Danach holt niemand die Daten zurück, auch die Verwaltung nicht.

---
## Nachschlagen

### Tasten je Uhr

Die App läuft auf rund hundert Garmin-Modellen. Geprüft ist sie an Fenix 6 Pro, Forerunner 945 und Venu 3s.

| Handlung | Fenix, Forerunner | Venu 3s |
|---|---|---|
| Nächste oder vorige Seite | kurz **DOWN** oder **UP** | nach oben oder unten wischen |
| Auslösen, nächste Phase | kurz **START** | kurz **Action** (oben rechts) |
| Schnellmenü, Kopplung | lang **START** | lang **Action** oder lang **Zurück** |
| Zurück | kurz **BACK** | kurz **Zurück** oder nach rechts wischen |
| Adrenalin, Defibrillation | **UP**, **DOWN** | nur im Menü |

- Tippen auf den Hauptseiten bewirkt nichts, damit Handschuhe und Regen keine Phase auslösen. Rückfragen, Menüs und
  die Übersicht der Zeiten lassen sich antippen.
- In Garmin Connect gibt es in den Einstellungen der App den Schalter **„Touchbedienung verwenden"**. Ist er aus,
  gelten nur die Tasten. Für die Venu gibt es ihn nicht.
- Hältst du neben START eine weitere Taste, sperrt die Uhr ihre Tasten. Das Schnellmenü bleibt dann zu.

### Seiten der Uhr-App

| Seite | Inhalt |
|---|---|
| Uhr | Uhrzeit, Datum, laufende Phase. Ein roter Ring heißt: Eine Reanimation läuft. Blau: Sie ist angehalten |
| Tempo | Geschwindigkeit und Kilometer des Einsatzes |
| Statistik | Kennzahlen des Dienstes |
| Sync | was gesendet ist, GPS-Empfang, Kopplung, Fassung der App |
| Reanimation | Zähler und Maßnahmen |

Mit **BACK** verlässt du die App erst nach einer Rückfrage. Im Schnellmenü stehen die Phasen, **„Einsatzübersicht"**
mit allen Zeiten, **„Einsatz abschließen"** und **„Einsatztag beenden"**. Die Uhr kennt die Art des Einsatzes nicht
und zeigt deshalb für alle dieselben Phasen.

### Einsatzphasen

| Nr. | Phase | Nr. | Phase |
|---|---|---|---|
| 1 | Frei | 6 | Transportbeginn |
| 2 | Alarmierung | 7 | Ankunft Klinik |
| 3 | Ausrücken | 8 | Übergabe (im Browser „Übergabezeit") |
| 4 | Ankunft Einsatzort | 9 | Einsatzende (im Browser „Endzeit des Einsatzes") |
| 5 | Ankunft PatientIn | | |

Danach schließt du den Einsatz ab. Das geht auch früher, über **„Einsatz abschließen"**.

### Tasten in der Reanimation

| Taste | Wirkung |
|---|---|
| kurz **START** | Reanimation beginnen, danach Rhythmuskontrolle |
| lang **START** | Menü mit allen Maßnahmen |
| **UP** | Adrenalin |
| **DOWN** | Defibrillation |
| **BACK** | zurück zur Hauptanzeige, die Reanimation läuft weiter |

- Das Menü enthält Rhythmuskontrolle, Defibrillation, Adrenalin, Amiodaron, Zugang, Intubation, Sonographie, ROSC,
  Tod, „Rea BEENDEN" und die Übersicht. Es öffnet auf Amiodaron.
- Dasselbe Ereignis zählt innerhalb von fünf Sekunden nur einmal.
- „Rea BEENDEN" hält zuerst nur den Zähler an und zeigt alle Zeiten; die Gesamtdauer läuft weiter. Dort wählst du
  „Rea fortsetzen" oder „Rea beenden". Gehst du zurück, bleibt sie angehalten; **START** führt wieder dorthin.
- Während einer Reanimation blättern UP und DOWN nicht. **BACK** führt zur Hauptanzeige, von dort **UP** zurück.
- Mehrere Reanimationen je Einsatz sind möglich. Endet der Einsatz, endet auch die Reanimation.

### Vibration bei der Reanimation

| Zeichen | Bedeutung |
|---|---|
| einmal kurz | Maßnahme gespeichert |
| zweimal kurz | gespeichert, und der Zähler läuft neu: Beginn, Rhythmuskontrolle, Defibrillation, Fortsetzen |
| einmal zwei Sekunden | noch 30 Sekunden |
| zweimal zwei Sekunden | noch 10 Sekunden |
| dreimal zwei Sekunden | zwei Minuten um, Rhythmuskontrolle |

### Meldungen der Uhr

| Anzeige | Was du tust |
|---|---|
| **Nicht eingerichtet** | Uhr koppeln; bei „Erst Server-Adresse setzen" zuerst die Adresse in Garmin Connect eintragen |
| **n Pakete offen** | Telefon in die Nähe bringen und warten |
| **Abgemeldet, Daten bis …** | neu koppeln; die Pakete gehen dann mit hinaus. Nach dem genannten Tag löscht die Uhr sie |
| **Pakete altes Konto** | mit dem bisherigen Konto koppeln, oder mit kurz START verwerfen |
| **Gerät im Web deaktiviert** | unter Einstellungen → Geräte aktivieren, danach die Sync-Seite neu öffnen |
| **Konto gesperrt**, **wartet auf Freigabe** | bei der Verwaltung melden |
| **Adresse nicht bestätigt** | den Link aus der Bestätigungsmail öffnen |
| **Konto voll** | im Browser Platz schaffen; die Uhr versucht es stündlich |
| **Server bremst bis …** | nichts, sie sendet danach weiter |
| **n abgewiesen** | der Server nimmt das Paket nicht an. Mit kurz START verwerfen; nach 30 Tagen verschwindet es selbst |
| **Kein Schlüssel** | START halten. Hilft das nicht, melde dich einmal im Browser an |
| **Neu koppeln** | START zweimal halten: erst trennen, dann koppeln |
| **Verschlüsseln geht nicht** | der BetreiberIn melden |

Beim Koppeln:

| Anzeige | Was du tust |
|---|---|
| **Code abgelaufen** | neuen Code holen |
| **Zu viele Geräte** | im Browser eines entkoppeln |
| **Zu viele Versuche**, **Server ausgelastet** | kurz warten, neu versuchen |
| **Keine Verbindung**, **Server antwortet nicht** | Telefon und Internet prüfen, dann die Server-Adresse in Garmin Connect |
| **Gerät unbekannt** | neu koppeln |
| **Uhr-App aktualisieren** | neue Fassung aus dem Connect IQ Store laden |
| **Im Web abgelehnt**, **Kopplung abgebrochen** | neuen Code holen, Vergleichswert genau lesen |
| **Konto ohne Schlüssel** | im Browser ab- und wieder anmelden, dann neu koppeln |
| **Kopplung fehlgeschlagen** | neu versuchen; die Zahl in der Klammer der BetreiberIn nennen |

Der GPS-Empfang steht als „gut", „ausreichend", „zu schwach" oder „aus" daneben.

### Meldungen der Handy-App

| Anzeige | Was du tust |
|---|---|
| **Rückstand n Pakete** | auf Netz warten oder „Jetzt senden" tippen |
| **Abgewiesen** | neu koppeln, wenn der Schlüssel nicht mehr gilt; sonst „Abgewiesene verwerfen …" |
| **Ungesendete Pakete bleiben bis …** | bis dahin neu koppeln, sonst löscht das Handy sie |
| **Herkunft fehlt — neu koppeln** | nach dem Dienst „Neu koppeln" tippen; der Rückstand geht danach hinaus |
| **Konto noch ohne Schlüssel** | im Browser ab- und wieder anmelden |
| **Im Browser abgelehnt** | neuen Code holen, Vergleichswert genau lesen |
| **Gerät deaktiviert**, **Konto gesperrt** | im Browser klären |
| **Konto voll** | im Browser Platz schaffen |
| **Server bremst** | nichts, die App sendet danach weiter |
| **Nicht alles übernommen** | den Einsatz im Browser ansehen und ergänzen |

- Hotel- und Klinik-WLAN mit Anmeldeseite: Melde dich dort erst an. Die App verwirft dabei nichts.
- Beim Trennen bleiben ungesendete Pakete dem bisherigen Konto zugeordnet. Wechselst du das Konto, kannst du sie mit
  „Pakete des bisherigen Kontos verwerfen …" löschen.
- Datenschutzerklärung und Impressum öffnet die App im Browser.

### Anzeigen in der Geräteliste

| Anzeige | Bedeutung |
|---|---|
| **neu** | in den letzten sieben Tagen gekoppelt |
| **deaktiviert** | darf nicht senden, belegt aber einen Platz |
| **abgewiesen** | der Server lehnt das Gerät ab, fast immer wegen eines alten Schlüssels: neu koppeln |
| eine Nummer statt des Modells | das Modell ist neuer als die Liste des Servers, das Gerät arbeitet normal |

- Art und Modell meldet das Gerät selbst beim Koppeln. An jedem Einsatz bleibt stehen, womit er aufgezeichnet wurde;
  sichtbar ist das im CSV-Export.
- **„Geräte neu verbinden":** Dein Browser erkennt die Geräte nicht mehr. Entkopple jedes, an dem „neu verbinden"
  steht, und kopple es neu. Was es vorher an Ortsdaten gesendet hat, lässt sich nicht mehr öffnen.
- **„Schlüsselpaar einrichten":** Steht diese Karte oben, tippe darauf und gib dein Passwort ein. Vorher kann kein
  Gerät koppeln.
- Ein Gerät darf einen vorhandenen Einsatz nur **72 Stunden** lang ändern, gerechnet ab dem ersten Empfang. Neue
  Einsätze nimmt der Server auch später an.
### Meldungen bei der Anmeldung

| Meldung | Was du tust |
|---|---|
| **Link ungültig** | den Link aus der neuesten E-Mail nehmen oder einen neuen anfordern |
| **Cookie nötig** | Cookies für diese Seite erlauben; ein neuer Link hilft nicht |
| **Die Sitzung ließ sich diesem Browser nicht zuordnen** | neu anmelden, es ist nichts verloren |
| **Das Passwort dieses Kontos wurde geändert** | mit dem neuen Passwort anmelden. Warst du es nicht, setz es zurück |
| **Dieser Installation fehlt der Server-Anteil** | dein Passwort kann stimmen, der Server ist falsch eingerichtet. Melde es der BetreiberIn |
| **Sicherheitsprüfung läuft …** | kurz warten, das Formular geht von selbst ab |
| eine **Kennung aus acht Zeichen** | notieren und an die genannte Adresse weitergeben; nur damit findet die BetreiberIn den Fehler |
| **Einsatz nicht gefunden** | der Link führt ins Leere, meist liegt der Eintrag im Papierkorb |

### Zweitfaktor und Passkeys: Einzelheiten

- Nach dem Passwort hast du fünf Minuten für den Code. Jeder Code gilt nur einmal; melde dich notfalls mit dem
  nächsten an. Fünf falsche Codes sperren die Anmeldung für eine Viertelstunde.
- Ohne QR-Code: Trag das Geheimnis aus **„Oder von Hand eintragen"** in die App ein, zeitbasiert, sechs Ziffern, 30
  Sekunden.
- Wie lange ein Gerät gemerkt bleibt, legt die BetreiberIn fest. Mit einem Wiederherstellungscode gibt es keinen
  Haken. Vergessen werden alle gemerkten Geräte, wenn du das Passwort wechselst oder der Zweitfaktor endet.
- **„Rückweg"** unter „Verwalten" ist das, womit der Wiederherstellungsschlüssel den Zweitfaktor zurücksetzen kann.
  Er entsteht von selbst bei der Anmeldung; „Erneuern" brauchst du nur bei Verdacht auf Missbrauch.
- Bei jeder Änderung am Zweitfaktor, an Codes, Rückweg oder Passkeys bekommst du eine E-Mail. Kennst du den Anlass
  nicht, wechsle dein Passwort.
- Ein Passkey gilt nur für die Adresse, unter der du ihn angelegt hast. **„Andere Adresse"** heißt: hier nicht
  nutzbar, du kannst ihn entfernen.
- **„Der Passkey wurde abgewiesen":** Womöglich gibt es eine Kopie. Melde dich mit dem Code an. Warst du es nicht,
  entferne den Passkey und wechsle das Passwort.
- **„Bitte die Seite neu laden"** nach dem Hinzufügen: Lade neu und sieh in der Liste nach, bevor du es noch einmal
  versuchst.
- Nach einem Umzug der Anlage nimmt die Anmeldung unter Umständen nur noch Wiederherstellungscodes und Passkeys.
  Schalte den Zweitfaktor dann aus oder lass ihn zurücksetzen und richte ihn neu ein.
- Auch ein Passkey schützt nicht, wenn du den Code auf einer nachgemachten Seite eintippst. Achte auf die Adresse.

### Die Karte bedienen

- **Vollbild** oben links, Esc beendet es. Darunter **vergrößern**: Die Karte wird höher oder breiter und bleibt so.
- **Kartenart** oben rechts: Standard, Wanderkarte, Topografisch, Satellitenbild.
- **Zeichen:** Haus für den Standort, Kreis für den Einsatzort, Klinik für das Transportziel. Ein blauer Rand markiert
  den Anfang der Aufzeichnung, ein roter das Ende. Pfeile zeigen die Fahrtrichtung.
- **„Einsatzphasen anzeigen"** in der Einsatzansicht blendet die Nummern der Phasen ein.

### Zeichen und Plaketten der Listen

| Zeichen | Bedeutung |
|---|---|
| Hubschrauber, Rettungswagen | luftgebunden, bodengebunden |
| Berg, Eintrittskarte, Kreis mit drei Punkten | Rettungsmittel vom Typ Bergwacht, Veranstaltung, Sonstiges |
| gestrichelter Kreis | Diensttag noch ohne Rettungsmittel |
| **Winde**, **Bergwacht**, **Sekundär**, **Fehleinsatz** | Merkmale des Einsatzes. Winde und Bergwacht zeigt die Tabelle nur an luftgebundenen Diensten |
| **kein Ende** | der Einsatz ist noch nicht abgeschlossen |

### Woher ein Einsatz stammt

| Plakette | Bedeutung |
|---|---|
| **Uhr** | mit der Uhr-App aufgezeichnet |
| **Handy** | mit der Handy-App aufgezeichnet |
| **Wear** | an der Wear-OS-Uhr begonnen, vom Handy gesendet |
| **manuell** | von Hand nachgetragen |
| **importiert** | über Import / Export eingespielt |
| **Schnitt** | aus einem Ruhesegment ausgeschnitten |
| **editiert** | nachträglich bearbeitet, steht zusätzlich da |
| **GPS-Daten** | eine Aufzeichnung ist vorhanden |

### Hinweise an der Karte eines Einsatzes

| Hinweis | Was du tust |
|---|---|
| **Wartet auf dein Passwort** | entsperren |
| **Nach dem Abschluss kam noch ein offener Stand** | Phasen und GPS-Daten prüfen und den Einsatz noch einmal speichern |
| **Uhrzeit von … prüfen** | Zwei Geräte haben am Einsatz gearbeitet, und die Uhr des einen geht wohl falsch. Ist der gezeigte Stand richtig, „Diesen Stand übernehmen", sonst „Nicht jetzt" |
| **Die Ortsdaten sind älter als der Stand, den dieser Browser kennt** | der BetreiberIn melden; der Server hat einen alten Stand geliefert |
| **Diese Ortsdaten tragen keinen Herkunftsnachweis** | das Gerät neu koppeln |
| **Vom Browser übernommen am …** | nichts. Die Daten kamen von einer alten App, deren Herkunft sich nicht belegen lässt |
| Die Ortsdaten lassen sich nicht öffnen | die übrigen Angaben stimmen; die BetreiberIn wird von selbst informiert |

### Felder im Einsatzformular

**Uhrzeit und Datum.** Tippe nur Ziffern: Aus `930` wird `09:30`, aus `07112026` wird `07.11.2026`. Beim Geburtsdatum
genügt ein zweistelliges Jahr. Rot heißt ungültig.

**Phasen.** Die Zeilen sortieren sich nach der Uhrzeit. Dieselbe Phase darf mehrfach vorkommen. Liegt die erste Phase
vor dem Dienstbeginn, zählt der Einsatz zum Folgetag.

**Einsatzort und andere Ortsfelder.**

- **Adresse:** Ab drei Buchstaben kommen Vorschläge. Mit den Pfeiltasten wählen, Enter übernimmt, Esc schließt.
- **Koordinaten:** Erkannt werden Dezimalgrad `47.7261, 10.3170`, Grad und Minuten `47°43.57'N 010°19.02'E`, Grad,
  Minuten und Sekunden `47°39'11.6"N 10°21'34.3"E` und vollständige Plus Codes `8FWH4HJM+7Q`. Gib dem Ort danach
  einen Namen.
- **Lupe:** sucht ausdrücklich. **Pin:** „Meine Position übernehmen" oder „Auf der Karte wählen". Verschiebe dort die
  Karte, bis das Kreuz auf dem Ort steht, und wähle „Übernehmen".
- Gesetzte Koordinaten stehen unter dem Feld. Solange sie dort stehen, schlägt das Feld nichts mehr vor; das Kreuz
  entfernt sie.
- Ein Ort ohne Koordinaten ist erlaubt, erscheint aber nicht auf der Karte.
- Das **Infozeichen** neben der Lupe nennt den Dienst, der deine Suche beantwortet.

**Abfahrtort.** Das Feld gibt es nur an Einsätzen ohne GPS-Daten. Wähle Standort, letzten Einsatzort, letzte
Zielklinik oder einen eigenen Ort; die Karte zeichnet dann eine gestrichelte Luftlinie. Sie zählt nicht als Strecke.

**Einsatz und Transport.** Ein zweiter Klick auf die gewählte Transportart nimmt sie zurück. Bei „Luft" ist die
NA-Begleitung vorbelegt. Bei „Ambulant" entfallen Ziel, Begleitung und Schockraum. Winde und Bergwacht erscheinen,
wenn das Rettungsmittel sie führt.

**Abweichende Besatzung.** Nur nötig, wenn während des Dienstes jemand gewechselt hat. Setz den Haken und fülle nur
die Rollen aus, die abweichen. Jeder Name ist erlaubt, die Vorschläge kommen vom Standort.

**Reanimation.** „+ Reanimation hinzufügen" legt Beginn und Ereignisse mit Uhrzeit an, auch mehrfach je Einsatz.
Zeilen ohne Uhrzeit werden nicht gespeichert.

**Gesperrt.** Ohne Entsperren kannst du nicht speichern, weil dein Browser die geschützten Angaben beim Speichern neu
verschlüsselt.

### Schloss und Klartext

| Zeichen | Bedeutung | Felder |
|---|---|---|
| **Schloss** | Dein Browser verschlüsselt das Feld, der Server kann es nicht lesen. | Einsatznummer, Name, Geburtsdatum, Alter, Diagnose, Einsatzort mit Beschreibung und Höhe, Abfahrtort von Hand, Transportziel, Notizen des Einsatzes, Reanimation |
| **Klartext — keine Patientendaten** | Der Server kann das Feld lesen. | Notizen des **Diensttags**, Besatzung, weitere NotärztIn, Angaben zur Bergwacht |

Die Notizen gibt es also zweimal, am Einsatz geschützt und am Diensttag nicht. Ebenfalls geschützt sind GPS-Daten und
die Orte der Phasen. Was sonst noch lesbar ist, steht unter
[Was verschlüsselt ist und was nicht](#was-verschlüsselt-ist-und-was-nicht).

### Suchbegriffe verknüpfen

| Eingabe | Findet |
|---|---|
| `sturz fraktur` | beide Begriffe |
| `sturz ODER fraktur` | mindestens einen |
| `bergwacht -winde` | den ersten, aber nicht den zweiten |
| `"zwei wörter"` | genau diese Folge |
| `(sturz ODER fraktur) sonnenau` | Klammern gehören zusammen |

- Groß- und Kleinschreibung ist egal, Wortteile genügen. Ein Geburtsdatum findest du als `12.03.1985`.
- Gesucht wird in allen Textfeldern, auch in Notizen und Besatzung. Deshalb kann eine Zeile ohne gelbe Markierung
  trotzdem richtig sein.
- Die Alarmzeit darf über Mitternacht gehen: `22:00` bis `06:00` findet die Nachteinsätze.
- Die Suche ordnet Einsätze nach ihrem **echten Datum**, die Jahres- und Monatsübersicht nach dem **Dienstbeginn**.
  Bei Nachtdiensten können die Zahlen deshalb abweichen.
- Ein Filter erscheint nur, wenn es in deinen Daten etwas dazu gibt.
- Listen zeigen zuerst 200 Zeilen, **„Alle … anzeigen"** lädt den Rest. Gezählt wird immer alles. Die Leiste zeigt die
  500 jüngsten Diensttage, ältere findest du über die Suche.

### Kacheln der Übersicht

| Ansicht | Kacheln |
|---|---|
| **Gemischt** | Einsätze, Diensttage, Einsätze je Diensttag, Sekundärtransporte |
| **Luft** | dazu Flugkilometer, längste Flugstrecke, längste Einsatzdauer, höchster Einsatzort; mit Winde auch Windeneinsätze und Cycles |
| **Boden** | dazu Fehleinsätze, Einsatzkilometer, längste Einsatzstrecke, längste Einsatzdauer |

Diensttage ohne Rettungsmittel zählen nur in „Gemischt". Am Handy steht ein Teil hinter „Weitere Statistik".

### Was verschlüsselt ist und was nicht

| Nur für dich lesbar | Für den Server lesbar |
|---|---|
| Name, Geburtsdatum, Alter, Diagnose, Einsatznummer | Notizen des Diensttags |
| Einsatzort mit Koordinate, Höhe und Beschreibung | Zeiten und Nummern der Phasen |
| Abfahrtort von Hand, Transportziel | Strecke, Anstieg, Zeitraum und Punktzahl der GPS-Daten |
| Notizen des Einsatzes | Standort, Rettungsmittel, Besatzung, weitere Kräfte |
| GPS-Daten und Orte der Phasen | Transportart, Fehleinsatz und andere Merkmale |
| Verlauf einer Reanimation | Angaben zur Bergwacht |

Diese Grenzen solltest du kennen:

- Uhr und Handy speichern Aufzeichnungen unverschlüsselt, bis sie gesendet sind.
- Wer weiß, wann ein Einsatz war, findet ihn auf dem Server über die Zeit, aber ohne Ort und ohne PatientIn.
- Adresssuche und Karte fragen fremde Dienste. Diese sehen die getippte Adresse und den Kartenausschnitt.
- Gegen einen Server, den jemand vollständig übernommen hat, schützt die Verschlüsselung nicht.

| Meldung | Was du tust |
|---|---|
| **Der Server-Anteil … fehlt** | der BetreiberIn melden und das Passwort **nicht** zurücksetzen. Es ist nichts verloren |
| **Der Server-Anteil wurde erneuert** | das Passwort mit dem Wiederherstellungsschlüssel neu setzen |
| **Der Schlüssel, mit dem Uhr und Handy … verschlüsseln, passt nicht** | kein Gerät koppeln und der BetreiberIn melden |
| Der Wiederherstellungsschlüssel passt nicht | 0, 1, I, L, O und U kommen darin nicht vor. Ist er vollständig, gehört er zu einem anderen Konto oder ist ersetzt worden |

Das **Alter** rechnet die Anwendung aus dem Geburtsdatum, bezogen auf den Tag des Einsatzes. Ohne Geburtsdatum trägst du
es von Hand ein.

### Meldungen beim Backup

| Anzeige | Bedeutung |
|---|---|
| **grün** | fertig |
| **orange** beim Sichern | die Datei ist vollständig, einzelne Angaben öffnen sich aber nur wieder in diesem Konto |
| **orange** beim Einspielen | einzelne Werte oder Aufzeichnungen wurden nicht übernommen; die Meldung nennt sie |
| **rot** | nichts wurde geändert, der Grund steht dabei |

- Sehr alte Backups nimmt die Anwendung nicht an; die Seite sagt es und ändert nichts. Lege nach jedem größeren
  Update ein neues an.
- Nennt die Meldung den Browser, ist er zu alt. Nimm einen aktuellen.
- **„GPS-Daten verdichten":** Dein Browser fasst ältere Aufzeichnungen von selbst zusammen, damit sie weniger Platz
  brauchen. Steht die Karte auf der Backup-Seite, lass die Seite offen, bis sie fertig ist.
- **„Hast du dein Notfallblatt noch?":** „Später" verschiebt die Frage um sieben Tage, höchstens dreimal.

### Exportformate

| Format | Inhalt | Wofür |
|---|---|---|
| **CSV (Standard)** | alle Felder, Diensttage, Ruhezeiten, Feldbeschreibung, auf Wunsch GPX | Auswertung und Rückweg in NAdoku |
| **Excel (Standard)** | eine Zeile je Einsatz, Zeiten in Ortszeit | ansehen, sortieren, filtern |
| **Excel (GuteSeele)** | das Layout der Christoph-17-Jahresliste | wer genau diese Liste erwartet |

- Der Dateiname nennt Tag, Format, `mit-pers` oder `ohne-pers`, `verschl` oder `unverschl` und dein Konto.
- Auch ohne personenbezogene Angaben enthält die Datei Betriebsangaben wie Zeiten, Phasen und Rettungsmittel.
- Fragt der Export wegen Angaben nach, die sich nicht entschlüsseln lassen, brich ab und kläre das zuerst. Die Spalten
  blieben sonst leer.
- Alle Formate lassen sich wieder einlesen. Vollständig ist nur das CSV mit personenbezogenen Angaben, und auch dort
  fehlen die GPS-Daten. Zum Wiederherstellen nimm ein Backup.
- Im CSV steht vor Text, der mit `=`, `+`, `-` oder `@` beginnt, ein Apostroph, damit Excel ihn nicht als Formel
  ausführt.
- Ein Einsatz aus einer fremden Liste hat meist nur die Alarmzeit. Er lässt sich wie jeder andere bearbeiten.

### Typen von Rettungsmitteln

| Typ | Art | Besatzungsrollen | Winde und Bergwacht | Standort |
|---|---|---|---|---|
| **Standard** | Luft oder Boden | ja | nur Luft | Pflicht |
| **Bergwacht** | Luft oder Boden | keine | Luft und Boden | freiwillig |
| **Veranstaltung** | immer Boden | keine | keine | freiwillig |
| **Sonstiges** | Luft oder Boden | keine | nur Luft | freiwillig |

Rollen in der Luft sind Pilot 1, Pilot 2, HEMS-TC, Flugretter und Sonstige, am Boden Fahrer, Praktikant und Sonstige.
Ein Rettungsmittel ohne Standort legst du mit dem Haken **„Ohne Standort"** im selben Formular an.

### Zuordnung offen

Der orange Eintrag **„Zuordnung offen"** in der Leiste erscheint nur, wenn es Diensttage oder Stammdaten ohne
Standort gibt, die einen brauchen. Öffne ihn und wähle je Zeile Standort und Rettungsmittel. Eilig ist das nicht, die
Aufzeichnungen sind vollständig. „Standortbezug verbindlich machen" ist Sache der Verwaltung.

---

*Noch Fragen? Was Verwaltung und Betrieb tun, steht im [Betreiberhandbuch](Betreiberhandbuch.md).*
