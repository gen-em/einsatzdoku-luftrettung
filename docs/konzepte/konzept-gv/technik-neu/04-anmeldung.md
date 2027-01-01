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
