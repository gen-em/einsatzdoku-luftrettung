## Plattform und Name der Installation {#plattform}

`plattform_pruefen()` ist die eine Liste dessen, was eine Installation braucht. `install.php` fragt sie vor der Einrichtung, die
Statusseite im Betrieb, weil ein Hoster Fassung und Grenzen jederzeit ändert.

| Stufe | Wirkung | Punkte |
|---|---|---|
| **Muss** | hält die Einrichtung an, Status rot | PHP ab 8.2 mit `pdo_mysql`, `openssl`, `mbstring`, `zip`, `zlib`; `memory_limit` 64 MB, Laufzeit 30 s, Upload 2 MB; Schreibrechte; Platz für ein Komplett-Backup; HTTPS; MySQL ab 8.0 oder MariaDB ab 10.6 mit InnoDB und `utf8mb4`; 10 Verbindungen; Kontingent der Datenbank; SMTP; Sitzungsablage |
| **Empfohlen** | Hinweis, färbt nichts | PHP ab 8.3, OPcache, gepflegte Datenbankfassung, 50 Verbindungen, `config.php` beschreibbar, eigene Sitzungsablage |

- Jeder Punkt antwortet mit erfüllt, nicht erfüllt oder **nicht feststellbar**; nur „nicht erfüllt" hält an.
- **Schreibrechte misst eine Probedatei**, weil `is_writable()` bei ACLs und `open_basedir` irrt.
- Für Versionen gilt: vom Hersteller noch gepflegt. Die Zahlen stehen als Konstanten in `plattform_lib.php`, die PHP-Grenze
  in `php_mindest.php`.
- **`install.php` muss auf PHP 7.4 lesbar bleiben,** sonst sieht eine zu alte Fassung einen Parse Error statt der Erklärung;
  `tools/quelltext/` zählt es nach.
- Webspace und Datenbankkontingent sind Angaben der BetreiberIn, kein Hoster macht sie abfragbar. Gewarnt wird bei 70 und 90 %.

### Sitzungsablage {#sitzungsablage}

Die Anwendung legt ihre Sitzungen in `server/.sitzungen/` ab (0700). Geprüft wird der **wirksame** Pfad, nicht der gewünschte;
rot wird er, sobald andere ihn lesen können. `sitzung_ablage_stand()` benennt die Lage, `sitzung_ablage_satz()` hat je Lage
einen Satz.

**Ob der Pfad greift, zeigt nur das Zurücklesen:** Sperrt `open_basedir` ihn aus, gibt `session_save_path()` den alten Pfad
zurück, und das sieht aus wie Erfolg. Gibt der Hoster den Pfad vor, hilft eine `.user.ini` neben `index.php`
(Betreiberhandbuch). Kein Weg aus `sitzung_lib.php` oder `plattform_lib.php` darf `db.php` laden, der Zyklus bräche still.

### Name und Adressen {#name}

`instanz_lib.php` ist die eine Stelle für den Namen: `instanz_kurz()` auf Seiten, `instanz_name()` in Mails. Gepflegt wird er
unter Verwaltung → Installation; ein leeres Feld folgt der Vorgabe. Die Datei lädt nichts, weil Einrichter, Wartungsseite und
HTTPS-Tor ohne Datenbank auskommen. Die Wartungsseite bekommt den Namen beim Einschalten in die Schalterdatei;
`wartung_daten()` liest nur bekannte Schlüssel. Zeilenumbrüche weist der Server ab, der Name geht in einen Mailbetreff.

- **Fest bleiben** die Urheberzeile im Fuß und `creator` in GPX-Dateien: Sie nennen die Software, nicht den Betrieb.
- `instanz_kontakt()` steht in jeder Mail; leer entfällt die Zeile. `betrieb_mail()` bekommt Betriebspost; leer geht sie an
  die Verwaltung, damit keine Warnung verschwindet. Ändern darf beide nur die BetreiberIn, und die alte Adresse erfährt es.
- **`app_url()`** baut jede Adresse; einen doppelten Schrägstrich gibt es so nicht.
- In den Apps ist `nadoku.gen-em.org` die Vorgabe der Serveradresse. Wer eine eigene Installation betreibt, baut eigene Apps.
  Der Paketname `org.genem.nadoku` bleibt, sonst bräche jede installierte App.

### Logo der Installation {#logo}

Drei Ebenen: `LOGO_STANDARD_VORGABE` im Code, `app_state.logo_standard` für die Installation, `users.logo_wahl` für ein Konto.
In der Sitzung steht die **Wahl**, nicht ihr Ergebnis; so wirkt ein neuer Standard sofort bei allen, die ihm folgen. Nur
„wechselnd" wird bei der Anmeldung ausgewürfelt. `logo_src()` bedient die Seiten ohne Sitzung; `app.logo_path` gewinnt nur
mit einer fremden Datei.
