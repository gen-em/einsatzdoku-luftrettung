### Wie eine Sitzung endet {#sitzung}

Abmelden, Ablauf, gelöschtes Konto und Passwortwechsel laufen alle über `session_lib.php`. Eine bloße Weiterleitung führte
kein Skript aus, und die Schlüssel blieben im Browser liegen. Unter `api/` antwortet `auth_guard.php` mit 401 und JSON.

Rolle und Existenz des Kontos kommen bei **jeder Anfrage** aus der Datenbank, nie aus der Sitzung; ein Rollenentzug wirkt
sofort. Jeder Passwortwechsel erhöht `users.session_epoch` in derselben Transaktion, und jede Sitzung mit einem älteren
Stand ist beendet. Die Sitzung, die den Wechsel auslöst, zieht mit.

`pat_key_check` ist eine Prüfsumme des Inhaltsschlüssels aus dem Browser. Der Server kann die Hüllen nicht öffnen und
merkte sonst nicht, wenn eine neue Hülle einen anderen Schlüssel trägt; dann wäre jeder Datensatz unlesbar. Geprüft wird
beim Passwortwechsel, beim Reset und beim Einspielen eines Backups.

### Passwort setzen {#passwortvergabe}

`pw_handling.php` ist die einzige Stelle, an der ein Passwort über einen Einmal-Link entsteht. Was gilt, liest der Server
aus dem Konto, nie aus der Anfrage:

- **Erstvergabe** (`pat_wrap_rc IS NULL`): Der Browser erzeugt Inhalts- und Wiederherstellungsschlüssel, zeigt letzteren
  einmal und lässt ihn bestätigen.
- **Reset:** verlangt den Wiederherstellungsschlüssel, packt den Inhaltsschlüssel neu und lässt `pat_wrap_rc` stehen.

Hash, Salz und Hüllen werden in einer Transaktion geschrieben; ein anmeldbares Konto ohne Hüllen gibt es nicht. Die
Verwaltung kann nur den Link schicken. Passwort ändern packt im Browser um; gelingt das nicht, ändert sich nichts.

Der Token verschwindet beim ersten Aufruf aus der Adresse in eine eigene Sitzung (`EDPWSESS`), damit eine offene Anmeldung
im selben Browser unberührt bleibt. Ihr Cookie ist `SameSite=Lax`: Der Link kommt aus dem Mailprogramm, `Strict` käme nicht
zurück.

### Adresse ändern {#adresswechsel}

Im Profil verlangt der Wechsel das Passwort. Sonst könnte, wer eine offene Sitzung übernimmt, die Adresse umschreiben und
sich einen Setz-Link schicken. Die Hinweismail geht an die **alte** Adresse.

Ändert die Verwaltung die Adresse, gilt sie sofort, ist aber **sieben Tage unbestätigt** (`ADRESSE_FRIST_S`): Solange geht
kein Setz-Link hinaus, es sei denn, die alte Adresse stimmt zu. Die Mail dorthin führt auf `adresse_verwaltung.php`; der
Aufruf ändert nichts, weil Mailprogramme Links vorab abrufen, erst der Knopf antwortet. Ein Widerspruch setzt zurück,
beendet Sitzungen und offene Links und meldet es jeder BetreiberIn. Bei mehreren Wechseln bleibt die erste alte Adresse
stehen. Gespeichert in `app_state` unter `adresse_offen:<id>` und `adresse_alt:<id>`.

### Formular-Token {#csrf}

Jedes Formular trägt `csrf_field()`, jede JSON-Anfrage den Kopf `X-CSRF`, auch die Anmeldung: Sonst meldete eine fremde
Seite den Browser in ein Konto des Angreifers an, und neue Eingaben landeten dort. Geprüft wird bei der Anmeldung vor allen
Zählern, denn ein abgelaufenes Formular ist kein Fehlversuch. Nach der Anmeldung entsteht ein neues Token.

### Demo-Konto {#demo}

Ein Konto mit erfundenen Daten und öffentlichen Zugangsdaten. Für dieses **eine** Konto liegt das Schlüsselmaterial auf dem
Server (`server/demo/fixture.json.gz`), damit ein Zurücksetzen den Bestand wieder lesbar macht. Jede Funktion in
`demo_lib.php` arbeitet auf der Kennung aus `app_state.demo_user_id` und nimmt keine von außen an.

- **Zurückgesetzt** wird 30 Minuten nach der ersten Änderung, sonst einmal am Tag, von der nächsten Anfrage des Kontos,
  **bevor** sie ihre Daten liest. Gemerkt wird die Änderung bei jeder gültigen Absendung und jedem Upload;
  `DEMO_POST_OHNE_MARKE` nennt Skripte, die dort sicher nichts schreiben.
- Eingespielt wird über `edbak_restore()` in einer Transaktion samt Konto, Hüllen und Geräten. Orte und GPS-Daten
  verschließt dabei der Server mit dem öffentlichen Schlüssel des Kontos; das tut er für kein anderes.
- **Die Hüllen in der Fixture hängen nicht am Server-Anteil,** und ihre Rundenzahl muss in `KDF_ITER_LISTE` stehen. Beides
  prüfen Erzeuger und Einspieler, weil die Datei reist.
- **Gesperrt ist die Identität:** Profil, Passwort, Zurücksetzen per E-Mail. Sonst fände die nächste BesucherIn ein Konto,
  dessen öffentliche Zugangsdaten nicht stimmen. `reset_request.php` weist still ab.
- Die Töpfe `demo` (20 je Stunde und Adresse) und `demog` (300 je Stunde) zählen **gelungene** Anmeldungen.

Die Fixture erzeugt `tools/referenzdatensatz/fixture/erzeugen.php`.

### Lebenszyklus eines Kontos {#lebenszyklus}

`konto_lib.php` ist der eine Ort, an dem Konten und Setz-Links entstehen. Der Einrichter braucht sie vor der `config.php`;
deshalb lädt sie `db.php` nur, wenn es geht, und nimmt eine Verbindung entgegen. Wer dort eine Funktion aus einer bedingt
geladenen Datei ruft, richtet danach einmal neu ein (`bash tools/sandbox/hochfahren.sh --neu`).

| von | nach |
|---|---|
| `unbestaetigt` | `wartet`, `aktiv`, `gesperrt` |
| `wartet` | `aktiv`, `gesperrt` |
| `aktiv` | `gesperrt` |
| `gesperrt` | `aktiv` |

**Entsperren leert auch `loeschung_am`,** sonst löschte der Job ein Konto, dessen Löschung gerade zurückgenommen wurde.
Geprüft wird der Zustand beim Anmelden, bei jeder Anfrage und in `ingest.php` (403 mit `konto`, nach der Schlüsselprüfung;
das Gerät puffert).

Die Einstellungen dazu hält `konten_einstellungen_lib.php`: Betriebsart (Vorgabe `einladung`, auch bei einem unbekannten
Wert), Fristen, Mengengrenzen, Demo-Anmeldung. **Leer ist ein Wert:** Eine leere Aufbewahrung heißt „unbegrenzt" und darf nicht
auf die Vorgabe zurückfallen.

**Gelöscht wird ein Konto nur über `konto_loeschen()`.** Sie räumt auch, was an keinem Fremdschlüssel hängt: GPS-Daten,
Backup-Ordner, wartende Mails, Sperrliste der Geräte und die Marken in `app_state`. Nach einer Wiederherstellung kann eine
Kontonummer ein zweites Mal vergeben werden; ein Rest träfe dann das falsche Konto.

**Selbstlöschung:** Das Konto wird gesperrt und nach 30 Tagen gelöscht, höchstens fünf je Joblauf. Die Anmeldung nimmt die
Löschung zurück; `login.php` und `auth_guard.php` lassen diesen Sperrgrund deshalb durch.

### Registrierung {#registrierung}

1. `registrieren.php` nimmt Adresse, Name und die Zustimmungen, kein Passwort: Der Datenschlüssel hängt am Server-Anteil und
   der an der Kontonummer, also muss das Konto zuerst da sein.
2. Das Konto entsteht als `unbestaetigt`, der Link gilt 48 Stunden.
3. `pw_handling.php` setzt Passwort und Schlüssel; danach ist das Konto `aktiv` oder `wartet` auf Freischaltung.
4. Unbestätigte Konten löscht `konto_verfall` nach 48 Stunden, wartende nach der eingestellten Frist.

**Die Antwort ist in jedem Fall dieselbe,** in Text und Dauer, auch bei belegter Adresse oder einer Wegwerfadresse. Was los
ist, sagt nur die Mail, und die geht erst nach der Antwort hinaus. Auch keine Bremse meldet sich, sonst läse ein Skript
darin, woran es scheitert:

| Bremse | Was |
|---|---|
| Rechenaufgabe | SHA-256 mit 16 Nullbits (`POW_BITS`), im Worker gelöst, einmal gültig, zwei Stunden lang; verteuert Masse, hält niemanden auf |
| Honigtopf, Mindestdauer | verstecktes Feld; signierter Zeitstempel, mindestens 4 Sekunden |
| Töpfe | 10 je Stunde und IP, 100 je Stunde insgesamt, 3 je Tag und **Zieladresse** (als Hash) |
| Wegwerfliste | `server/wegwerfdomains.txt`, prüft auch Unterdomains, wird nie zur Laufzeit geholt |

### Einwilligungen {#einwilligung}

| Text | Zustimmung | neue Fassung |
|---|---|---|
| Nutzungsbedingungen, AVV | angenommen | sperrt bis zur Annahme |
| Datenschutz | zur Kenntnis genommen | Streifen auf jeder Seite |
| Impressum | keine | nichts |

Verglichen werden `rechtstexte.stand_am` und `konto_einwilligungen.stand_am`. **Ein Text ohne Stand verlangt nichts,** sonst
sperrte ein leerer Platzhalter alle aus. Das Tor in `auth_guard.php` lässt Abmelden, Export und Löschen offen; Endpunkte
und Geräte betrifft es nicht. Wer wann was annahm, steht im Protokoll.

### Mengengrenze {#mengengrenze}

Je Konto gelten eine Grenze für Einsätze und eine für Speicher; der größere Anteil zählt. `NULL` in der Kontozeile heißt
„die Vorgabe gilt". Jeder **anlegende** Weg fragt `konto_anlegen_pruefen()` und antwortet mit `507`; Bearbeiten und Löschen
bleiben frei, und der Papierkorb zählt nicht, sonst käme niemand mehr unter die Grenze. Der Stand liegt als `mengen:<id>` in
`app_state`, wird bei jedem Upload geschätzt und nachts gemessen. Das Demo-Konto hat feste, kleine Grenzen.

### Einstiege nach der Anmeldung {#einstiege}

Es erscheint höchstens einer, in dieser Reihenfolge (`einstieg_faellig()`):

1. Einwilligung, eine eigene Seite.
2. Rückfrage zum Schlüsselblatt, nur BetreiberIn: alle drei Monate und sofort nach einem Schlüsselwechsel. Der Server nennt
   je Wert zwei Gruppen, die vom Blatt abzutippen sind, und vergleicht alle vier, damit die Dauer nichts verrät.
3. Rückfrage zum Notfallblatt: nach 30 Tagen, 6 Monaten, dann jährlich. Die Uhr startet bei der Anmeldung.
4. Erste Schritte, eine Karte und kein Dialog. „Brauche ich nicht" ist eine Antwort und wird gemerkt.

**Das Notfallblatt füllt der Browser.** `notfallblatt.php` liefert ein leeres Blatt, `blatt-uebergabe.js` reicht den Schlüssel
per `postMessage` hinüber und prüft Ursprung und Fenster. In der Adresse stünde er im Verlauf. Später lässt es sich deshalb
nicht noch einmal drucken; wer es verliert, erzeugt einen neuen Schlüssel.

**Einen neuen Wiederherstellungsschlüssel** rechnet `schluessel.js`. Vor dem Verpacken hält es den Inhaltsschlüssel gegen
`pat_key_check`; ein falscher würde sonst verpackt und der alte Rückweg überschrieben. Das Passwort wird verlangt, damit
niemand mit einer fremden Sitzung den Zettel entwertet.

### Wer darf was {#rollen}

Die Tabelle ist die **Vorgabe**: `tools/proben/rollen/probe.php` liest sie zwischen den zwei Markierungen und fährt jede
Zelle. Wer ein Tor ändert, ändert die Zeile; wer eine Handlung ergänzt, ergänzt eine.

- **Zahl:** der Statuscode. `403` ist das Rollentor.
- **`durch`:** Die Probe schickt ein falsches Formular-Token, und die Ablehnung kommt vom Token, nicht von der Rolle. So
  belegt sie den Weg, ohne etwas auszuführen.
- **Frischer Code:** Die Handlung steht in `ZF_FRISCH_HANDLUNGEN` und verlangt einen Code, der höchstens 15 Minuten alt ist.
- `{ziel}`, `{admin}`, `{support}` und `{betreiberin}` sind Konten, die die Probe anlegt und wieder löscht.
- **Nach oben kein Griff:** Ein Admin sieht das Konto einer BetreiberIn und ändert nichts daran. Support betreut nur Konten
  ohne Rolle.

@@MATRIX@@

Daneben misst die Probe **Wirkungen** mit gültigem Token: genau ein Protokolleintrag je Rollenwechsel, und die Grenzen des
Supports.

### Zweitfaktor {#zweitfaktor}

Code aus einer App (TOTP, sechs Ziffern, 30 Sekunden, ein Schritt Toleranz) oder Passkey. **Pflicht** für Support, Admin und
BetreiberIn, **Angebot** für alle anderen, gesperrt im Demo-Konto.

**Die Abfrage steht vor der Sitzung.** Nach dem Passwort gibt es nur einen halben Stand (`totp_halb`, fünf Minuten);
`user_id` entsteht erst mit dem Code. Für jede andere Seite ist die halbe Anmeldung deshalb „nicht angemeldet". Danach wird
das Konto noch einmal gelesen, es kann inzwischen gesperrt sein.

- **Kein Code gilt zweimal:** Angenommen wird nur ein späterer Zeitschritt als `totp_schritt`, in der Bedingung des `UPDATE`.
- Zehn Wiederherstellungscodes, gehasht, je einmal gültig.
- Der Topf `totp` zählt je Konto: fünf Versuche in 15 Minuten.
- **`totp_abschalten()` nimmt Passkeys und gemerkte Geräte in derselben Transaktion mit.**

**Das Einrichtungstor** schickt eine Pflichtrolle ohne Zweitfaktor auf `zweitfaktor.php`. Es schweigt, solange die Spalten
fehlen, die Wartung an ist oder kein Serverschlüssel da ist; sonst sperrte es die BetreiberIn vor der Tür aus, durch die sie
den Fehler behebt.

**Sitzungsbindung.** Der Dateiname allein ist keine Sitzung: Das Cookie `EDBIND` trägt 32 Zufallsbyte, in der Sitzungsdatei
steht nur ihr Hash. Wer Dateien oder ein Backup des Webspace liest, kommt damit nicht hinein. Wer das Cookie selbst
abgreift, schon.

**Gerät merken.** Nach App-Code oder Passkey, nicht nach einem Wiederherstellungscode. Das Cookie `EDGERAET` verweist über
seinen Hash auf `vertraute_geraete`. Die Dauer je Rollengruppe wird **beim Prüfen** gerechnet; wer sie verkürzt, meldet ältere
Geräte sofort ab. Passwortwechsel und Zurücksetzen vergessen alle. Auf einem gemerkten Gerät gilt die Kontosperre nach
Fehlversuchen nicht, sonst könnte jeder ein Konto aussperren.

**Frischer Code.** Vor den Handlungen in `ZF_FRISCH_HANDLUNGEN` muss der letzte Code jünger als 15 Minuten sein, sonst führt
der Weg über `zweitfaktor.php?bestaetigen=1`. Die Handlung wird danach nicht nachgespielt. Der Rücksprung geht nur auf
Seiten der Liste, sonst wäre die Seite ein offener Umleiter.

**Passkeys** (`passkey_lib.php`) sind ein weiteres Verfahren desselben Faktors und setzen ihn voraus; Codes bleiben der
Notweg. Was die Prüfung verlangt:

- Herausforderung einmal gültig und an das Konto gebunden; Ursprung und `rp.id` kommen aus `app.base_url`. Ein Passkey gilt
  deshalb nur für **eine** Adresse; Staging und Produktiv sind zwei. Auf einer IP-Adresse oder ohne HTTPS gibt es keine.
- Nur P-256 oder RSA von 2 048 bis 4 096 Bit mit begrenztem Exponenten. Die Form von Schlüssel und Signatur wird vor der
  Bibliothek geprüft: Ohne Obergrenze kostete eine Prüfung Minuten oder Hunderte Megabyte.
- Ein Zähler, der zurückläuft, wird abgelehnt und gemeldet; der Passkey bleibt, sonst sperrte ein Verdacht die Betroffene
  aus. Zweimal null ist gültig, synchronisierte Passkeys melden nichts anderes.
- Eine Ablehnung nennt nach außen keinen Grund; er steht im Protokoll.
- Kein Passkey leitet einen Schlüssel ab: Das Geheimnis läge sonst bei einem Plattformanbieter.

### Rückwege ohne Zweitfaktor {#rueckweg}

1. **Wiederherstellungscode.**
2. **Wiederherstellungsschlüssel.** Der Browser signiert eine Herausforderung des Servers mit dem privaten Teil eines eigenen
   Paars (`users.rw_*`, P-256). Der liegt unter dem Inhaltsschlüssel, geöffnet wird er mit dem Notfallblatt. **Wer nur die
   Datenbank hat, kann prüfen und nicht signieren.** Gegen `pat_key_check` zu vergleichen genügte nicht, denn den enthält
   jeder Abzug. Das Paar entsteht still nach der Anmeldung, nie beim Einschalten des Zweitfaktors, weil dort kein Passwort
   nachgewiesen wird. Abgeschaltet wird der Zweitfaktor erst, wenn die Anmeldung wirklich gelungen ist.
3. **Verwaltung:** BetreiberIn für alle, Admin nur für Konten ohne Rolle.
4. **Notzugang** (`zweitfaktor_notweg.php`), nur für die **einzige** BetreiberIn. Er verlangt eine Datei, deren Namen die Seite
   nennt, den Wert `app_state.notzugang_geheim` aus der Datenbank und das Passwort. Jede andere Lage bekommt dieselbe
   Antwort in derselben Zeit. Er meldet niemanden an; danach wartet das Einrichtungstor. Wer auf dem Webspace schreiben
   kann, den hält er nicht auf, und das gilt für jeden solchen Weg.

`rw_verfuegbar()` prüft die Signaturrechnung einmal je Fassung gegen einen festen Vektor; die Statusseite zeigt das
Ergebnis. Wer je einen Weg baut, den Inhaltsschlüssel zu wechseln, verpackt `rw_privat` und `kp_privat` mit.

**Ein Datenbankfehler ist kein Nein.** Nur eine fehlende Spalte heißt „noch kein Zweitfaktor"; jeder andere Fehler bricht ab,
sonst meldete `login.php` ohne Code an.
