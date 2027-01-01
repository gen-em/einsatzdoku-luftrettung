## Betrieb {#betrieb}

### E-Mail {#mail}

`mail_lib.php` ist der einzige Versandweg, `smtp_send()` ruft nur sie auf. `mail_einreihen($schluessel, $empfaenger,
$daten, $sofort = true)` prüft gegen den Katalog (`mail_katalog()`), schließt überholte Nachrichten derselben Art, legt
eine Zeile in `mail_warteschlange` an und versucht sofort den Versand. Die Antwort ist `zugestellt`, `wartet`,
`unzustellbar` oder `abgelehnt`. Ohne Sofortversuch läuft die Rundmail: Vierzig Versuche hielten sonst die Seite auf.

- **Wiederholt** wird nach 5 min, 30 min, 2 h, 8 h und 24 h (`MAIL_LEITER`), je ab dem vorigen Versuch. Läge ein Versuch
  hinter der Frist der Nachricht, wird sie `zu_spaet`: lieber keine als ein toter Link.
- **Endgültig** ist nur die Absage an den Empfänger (5xx bei `RCPT TO` oder nach den Daten). Ein falsches Passwort (535)
  bleibt auf der Leiter, sonst verfiele die ganze Warteschlange. 552 (Postfach voll) auch.
- **Reservierte Domains** (`.invalid`, `.test`, `.example`, `.localhost`) werden nicht eingereiht.
- **Adresse, Betreff und Text** fallen weg, sobald die Zeile geschlossen ist; bei `unzustellbar` bleibt die Adresse.
- **Protokolle nennen nie einen Empfänger,** nur eine Kennung, die auch in der Warteschlange steht.
- **Auf der Leitung:** TLS und Anmeldung sind Pflicht, der Text geht quoted-printable hinaus.

Der Job `mail` ist der erste im Katalog und nicht täglich: Hinter einem Job mit Rückstand bekäme er keine Zeit, und ein
einziger Fehlschlag sperrte ihn bis zum nächsten Tag. Er fängt ab 1,5 s Restzeit an (`MAIL_MINDEST_S`), weil der
mitlaufende Weg insgesamt nur 3 s hat.
