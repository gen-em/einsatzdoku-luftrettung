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
