<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli' && realpath((string)($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) { http_response_code(404); exit; }   // nur eingebunden (KA-05, F-KA-23)
/* Der eine Leser fuer config.php. */
require_once __DIR__ . '/konfig_lib.php';

/**
 * MAIL: EIN KATALOG UND EINE WARTESCHLANGE.
 *
 * ---------------------------------------------------------------------------
 * WARUM ES DIESE DATEI GIBT — zwei Gruende, und der zweite ist der groessere
 * ---------------------------------------------------------------------------
 *
 * 1. NICHTS DARF VERLORENGEHEN, WEIL EIN SMTP-SERVER SCHWEIGT. Bis Web
 *    20.7.0 rief jeder Aufrufer `smtp_send()` unmittelbar. Scheiterte der
 *    Versand, war die Nachricht WEG — der Reset-Link, die Einladung, die
 *    Warnung vor der vollen Platte. `smtp_versand_vermerken(false)` hielt nur
 *    fest, DASS etwas schiefging.
 *
 * 2. DIE TEXTE STANDEN AN ACHT STELLEN. 82 Zeilen Mailtext, verteilt ueber
 *    `admin_users.php`, `admin_user.php`, `email_lib.php`, `pair.php`,
 *    `reset_request.php`, `speicher_lib.php`, `adminbackup_lib.php` und
 *    `betrieb_status.php`. Dass das driftet, ist keine Vermutung: Der Name
 *    im Betreff stand dort in zwei Schreibweisen, und niemandem fiel es auf,
 *    weil man dafuer acht Dateien nebeneinanderlegen muesste.
 *
 *    Das Haus arbeitet ueberall sonst mit Katalogen (`mission_fields.php`,
 *    `RATE_GRENZEN`, `migrationen_katalog()`, `jobs_katalog()`), und
 *    `CLAUDE.md` 4 sagt es als Grundsatz: „Ein neues Feld, das an fuenf
 *    Stellen von Hand eingebaut wird, ist ein Fehler." Mail war die letzte
 *    Ausnahme davon.
 *
 * ---------------------------------------------------------------------------
 * DER ERSTE VERSUCH LAEUFT SOFORT — und das ist keine Bequemlichkeit
 * ---------------------------------------------------------------------------
 *
 * Double-Opt-In, Kopplungsmail und Passwort-Reset warten nicht auf
 * den naechsten Job-Lauf. Und sie duerfen es auch gar nicht: Der Job laeuft
 * huckepack auf einer Web-Anfrage, hoechstens alle fuenf Minuten, und nur
 * wenn ueberhaupt jemand angemeldet eine Seite aufruft. Nachts, am
 * Wochenende oder auf einer stillen Installation laeuft er GAR NICHT. Eine
 * Warteschlange ohne synchronen ersten Versuch waere fuer einen Reset-Link
 * kein Fortschritt, sondern ein Rueckschritt.
 *
 * ---------------------------------------------------------------------------
 * DREI ZUSTAENDE STATT EINES BOOL — aus dem Angriff auf den Entwurf
 * ---------------------------------------------------------------------------
 *
 * `smtp_send()` gab `true`/`false`. Sieben Aufrufer lasen `false` als „geht
 * nie". Mit einer Warteschlange heisst es aber „noch nicht", und das ist
 * etwas anderes:
 *
 *   - `admin_users.php` zeigte bei `false` den Einladungslink IM KLARTEXT am
 *     Bildschirm, damit die Admin ihn von Hand weitergeben kann. Bei „noch
 *     nicht" waere das ein unnoetig offengelegter Token — die Mail geht in
 *     fuenf Minuten ja doch hinaus.
 *   - `adminbackup_lib.php` und `speicher_lib.php` setzen ihre Schwellenmarke
 *     NUR bei Erfolg („DIE MARKE WIRD NACH DEM VERSAND GESETZT, nicht
 *     davor"). Bei „noch nicht" gilt die Schwelle als ungemeldet, und der
 *     naechste taegliche Lauf reiht dieselbe Warnung erneut ein. Eine
 *     dreitaegige Mailstoerung ergaebe drei Zeilen fuer dieselbe Schwelle.
 *
 * Deshalb `MAIL_ZUGESTELLT` | `MAIL_WARTET` | `MAIL_UNZUSTELLBAR` |
 * `MAIL_ABGELEHNT`. Die Markenstellen zaehlen `WARTET` als erledigt;
 * `ABGELEHNT` heisst „gar nicht erst eingereiht" (unbekannter Schluessel,
 * fehlender Pflichtwert, kein SMTP eingerichtet). `UNZUSTELLBAR` heisst
 * „eingereiht, beim ersten Versuch endgueltig gescheitert" — der Mailserver
 * hat den Empfaenger abgelehnt, oder der naechste Versuch laege nach der
 * Frist der Nachricht (Backlog Nr. 481; bis Web 23.7.5 hiess auch das
 * `WARTET`, und die Seite sagte „wird erneut versucht"). In beiden letzten
 * Faellen muss ein Aufrufer einen Ersatzweg anbieten; ob eine Mail
 * unterwegs ist, beantwortet `mail_unterwegs()`.
 *
 * ---------------------------------------------------------------------------
 * WAS BEIM ENDZUSTAND GELEERT WIRD — und warum nicht alles
 * ---------------------------------------------------------------------------
 *
 *   Zustand        empfaenger   betreff   text
 *   offen          bleibt       bleibt    bleibt   (sonst kann nicht gesendet werden)
 *   zugestellt     FAELLT       FAELLT    FAELLT
 *   unzustellbar   bleibt       bleibt    FAELLT
 *   ueberholt      FAELLT       FAELLT    FAELLT
 *   zu_spaet       FAELLT       FAELLT    FAELLT
 *
 * `text` faellt IMMER: Einladung und Reset tragen einen GUELTIGEN Token im
 * Rumpf. Bisher lebte der nur in der Mail; in der Datenbank stand allein sein
 * Hash. Er darf nicht 30 Tage hier liegen und in jeder Komplettsicherung
 * mitfahren.
 *
 * BEI `unzustellbar` BLEIBT DIE ADRESSE, und das ist eine ausdrueckliche
 * Ausnahme von der Zusage in `smtp.php`: „Die Einladung an X kam nie an" ist
 * ohne X wertlos; die Liste steht „mit Empfaenger und Grund".
 * Eine Liste GESCHEITERTER Zustellungen ist kein Protokoll darueber, wer Post
 * BEKOMMEN hat, sondern eine Maengelliste. Die Ausnahme steht im Kopf von
 * `smtp.php` neben der Zusage — nicht davon getrennt.
 *
 * ---------------------------------------------------------------------------
 * DIE LEITER UND DIE LEBENSDAUER — der zweite Angriffsbefund
 * ---------------------------------------------------------------------------
 *
 * Fuenf Versuche ueber 24 h (5 min, 30 min, 2 h, 8 h, 24 h). Ein Reset-Token
 * lebt aber EINE STUNDE. Die Stufen 4 und 5 koennten fuer `passwort_reset`
 * gar nichts anderes mehr zustellen als einen toten Link — samt dem Satz „es
 * gilt immer nur der zuletzt verschickte" im Rumpf.
 *
 * Deshalb traegt jeder Katalogeintrag eine `frist` in Sekunden. Beim
 * Einreihen wird daraus `gueltig_bis`; ein Versuch, der nach diesem Zeitpunkt
 * faellig waere, wird nicht mehr unternommen — die Zeile geht auf `zu_spaet`.
 * Besser gar nichts als ein toter Link.
 *
 * UND: `mail_einreihen()` setzt offene Zeilen mit gleichem Schluessel und
 * gleicher Adresse auf `ueberholt`. Fordert jemand zweimal einen Link an,
 * entwertet der zweite den ersten ohnehin (`password_resets`) — die erste
 * Zeile wuerde sonst Minuten spaeter einen toten Link ausliefern.
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/smtp.php';
require_once __DIR__ . '/instanz_lib.php';

/** Ergebnis von `mail_einreihen()`. Siehe den Kopf, Abschnitt „drei Zustaende". */
const MAIL_ZUGESTELLT = 'zugestellt';
const MAIL_WARTET     = 'wartet';
const MAIL_ABGELEHNT  = 'abgelehnt';
const MAIL_UNZUSTELLBAR = 'unzustellbar';

/**
 * Ist die Nachricht hinaus oder auf dem Weg dorthin?
 *
 * EINE STELLE FUER DIE FRAGE. Bis Web 23.7.5 fragten vier Aufrufer
 * `!== MAIL_ABGELEHNT` — mit dem vierten Ergebnis `UNZUSTELLBAR` haetten sie
 * eine endgueltig abgelehnte Warnmail als gemeldet gezaehlt und nie wieder
 * versucht.
 */
function mail_unterwegs(string $zustellung): bool
{
    return $zustellung === MAIL_ZUGESTELLT || $zustellung === MAIL_WARTET;
}

/**
 * Die Wiederholungsleiter in Sekunden — fuenf Versuche ueber 24 h.
 * Der Abstand ZUM VORIGEN Versuch, nicht zum Einreihen.
 */
const MAIL_LEITER = [300, 1800, 7200, 28800, 86400];

/** Zeitbudget des einzelnen Zustellversuchs, Verbindung UND Senden zusammen. */
const MAIL_BUDGET_S = 5;

/**
 * Unter so vielen Sekunden Restzeit wird gar nicht erst angefangen.
 *
 * DIE ERSTE FASSUNG VERLANGTE DIE VOLLEN 5 s, und das war ein stiller
 * Totalausfall: Am Huckepack-Weg stehen 3,0 s fuer ALLE Jobs zur Verfuegung,
 * also war `$zeitLinks() <= 5` beim ersten Durchgang immer wahr — der Job
 * brach ab, bevor er eine einzige Nachricht versuchte. Gemessen: „erledigt 0"
 * bei drei faelligen Zeilen. Auf einer Installation ohne Cron waere die
 * Warteschlange nie geleert worden, und nichts haette es gemeldet.
 *
 * Richtig ist, mit dem zu arbeiten, was da ist: Der Versuch bekommt die
 * RESTZEIT als Budget, hoechstens MAIL_BUDGET_S. Ein gesunder Mailserver
 * antwortet in Millisekunden (gemessen: 0,05 s) — 1,5 s reichen dafuer
 * reichlich. Ein haengender wird dafuer frueher abgeschnitten, und das ist
 * genau der Zweck.
 */
const MAIL_MINDEST_S = 1.5;

/** Hoechstens so viele Zeilen je Job-Lauf — der Huckepack-Weg hat 3 s. */
const MAIL_JE_LAUF = 10;

/**
 * DER NACHRICHTENKATALOG.
 *
 * Je Eintrag:
 *   art       Fuer die Liste und spaeter den Reiter im Protokoll.
 *   frist     Sekunden, die die Nachricht sinnvoll bleibt. `null` = unbegrenzt.
 *             Ein Versuch nach Ablauf wird nicht mehr unternommen.
 *   pflicht   Werte, die `$daten` tragen MUSS. Fehlt einer, wirft die
 *             Funktion — statt „Hallo, , dein Link: " zu verschicken.
 *   betreff   fn(array $daten): string
 *   text      fn(array $daten): string
 *
 * DER NAME KOMMT AUS `instanz_name()`, nicht aus einer Zeichenkette. Sonst
 * haette der Katalog den Fehler, den er beseitigen soll — nur an einer
 * Stelle statt an acht.
 *
 * KEIN ARTIKEL VOR DEM NAMEN. Er ist einstellbar, und sein Geschlecht kennt
 * der Katalog nicht: „bei …", „zu …", „von …" tragen jeden Namen, „bei der …"
 * nur einen weiblichen.
 */
function mail_katalog(): array
{
    $n = instanz_name();

    return [
        'einladung' => [
            'art' => 'konto', 'frist' => 86400, 'pflicht' => ['link'],
            'betreff' => fn(array $d): string => 'Willkommen bei ' . $n,
            'text' => fn(array $d): string => mail_rahmen('Hallo,',
                "für dich wurde ein Zugang zu " . $n . " angelegt.\n"
                . "Über den folgenden Link legst du dein persönliches Passwort fest — der Link ist\n"
                . "24 Stunden gültig:\n\n"
                . $d['link'],
                "Dabei wird auch dein Wiederherstellungsschlüssel angezeigt. Bitte notiere ihn dir\n"
                . "sicher — ohne ihn lassen sich die verschlüsselten Angaben nach einem späteren\n"
                . "Passwort-Reset von niemandem mehr öffnen."),
        ],

        /* ZWEI EINTRAEGE FUER DENSELBEN LINK, und das ist kein Versehen:
         * `admin_user.php` (Verwaltung loest aus) und `reset_request.php`
         * (die Nutzerin selbst) schicken fast denselben Text
         * — die Selbstbedienung aber MIT dem Satz „Falls du das nicht
         * angefordert hast, kannst du diese E-Mail einfach ignorieren".
         * Der gehoert dorthin und nur dorthin: Wer die Verwaltung gebeten
         * hat zurueckzusetzen, hat es angefordert. Beim Zusammenlegen waere
         * dieser Unterschied verlorengegangen, ohne dass es auffiele. */
        'passwort_neu' => [
            'art' => 'konto', 'frist' => 3600, 'pflicht' => ['link'],
            'betreff' => fn(array $d): string => 'Neues Passwort — ' . $n,
            'text' => fn(array $d): string => mail_rahmen('Hallo,',
                "für deinen Zugang zu " . $n . " wurde ein neues\n"
                . "Passwort angefordert. Über den folgenden Link kannst du es setzen — der Link ist\n"
                . "eine Stunde gültig:\n\n"
                . $d['link'],
                "Dafür brauchst du deinen Wiederherstellungsschlüssel, den du bei der Einrichtung\n"
                . "erhalten hast.\n\n"
                . "Ein zuvor angeforderter Link ist damit ungültig geworden — es gilt immer nur der\n"
                . "zuletzt verschickte."),
        ],
        'passwort_reset' => [
            'art' => 'konto', 'frist' => 3600, 'pflicht' => ['link'],
            'betreff' => fn(array $d): string => 'Neues Passwort — ' . $n,
            'text' => fn(array $d): string => mail_rahmen('Hallo,',
                "für deinen Zugang zu " . $n . " wurde ein neues\n"
                . "Passwort angefordert. Über den folgenden Link kannst du es setzen — der Link ist\n"
                . "eine Stunde gültig:\n\n"
                . $d['link'],
                "Dafür brauchst du deinen Wiederherstellungsschlüssel, den du bei der Einrichtung\n"
                . "erhalten hast.\n\n"
                . "Ein zuvor angeforderter Link ist damit ungültig geworden — es gilt immer nur der\n"
                . "zuletzt verschickte.\n\n"
                . "Falls du das nicht angefordert hast, kannst du diese E-Mail einfach ignorieren —\n"
                . "es wurde nichts geändert."),
        ],

        'adresswechsel' => [
            'art' => 'konto', 'frist' => null, 'pflicht' => ['alt', 'neu', 'durch'],
            'betreff' => fn(array $d): string => 'Anmeldeadresse geändert — ' . $n,
            'text' => fn(array $d): string => mail_rahmen('Hallo,',
                "die Anmeldeadresse deines Zugangs zu " . $n . "\n"
                . "wurde geändert:\n\n"
                . "  bisher: " . $d['alt'] . "\n"
                . "  jetzt:  " . $d['neu'] . "\n\n"
                . $d['durch'],
                "WARST DU DAS NICHT, handle bitte sofort: Melde dich mit deinem Passwort an\n"
                . "und setze die Adresse zurück, oder wende dich an die Verwaltung deiner\n"
                . "Installation. Diese Nachricht geht bewusst an die ALTE Adresse — sie ist die\n"
                . "einzige, die im Missbrauchsfall noch dir gehört."),
        ],

        /* DIE DREI NACHRICHTEN DES KONTO-LEBENSZYKLUS. */

        'adresse_bestaetigen' => [
            'art' => 'konto', 'frist' => 86400, 'pflicht' => ['link', 'alt'],
            'betreff' => fn(array $d): string => 'Neue Anmeldeadresse bestätigen — ' . $n,
            'text' => fn(array $d): string => mail_rahmen('Hallo,',
                "für deinen Zugang zu " . $n . " soll diese Adresse die neue\n"
                . "Anmeldeadresse werden. Bisher ist es " . $d['alt'] . ".\n\n"
                . "Bestätige den Wechsel hier:\n\n"
                . "  " . $d['link'] . "\n\n"
                . "Der Link gilt 24 Stunden. Bis zum Klick bleibt die bisherige Adresse\n"
                . "die gültige — du kannst dich also weiter wie gewohnt anmelden.",
                "HAST DU DAS NICHT VERANLASST, tu nichts. Ohne Klick ändert sich nichts,\n"
                . "und ohne Zugang zu diesem Postfach kommt niemand an deinen Zugang.")
        ],

        'loeschung_beantragt' => [
            'art' => 'konto', 'frist' => null, 'pflicht' => ['termin', 'link'],
            'betreff' => fn(array $d): string => 'Löschung deines Zugangs — ' . $n,
            'text' => fn(array $d): string => mail_rahmen('Hallo,',
                "du hast die Löschung deines Zugangs zu " . $n . " beantragt.\n\n"
                . "  Endgültig gelöscht wird am: " . $d['termin'] . "\n\n"
                . "Bis dahin ist der Zugang gesperrt, aber nichts ist fort. **Melde dich\n"
                . "einfach an, und die Löschung ist zurückgenommen** — ein eigener Knopf\n"
                . "dafür ist nicht nötig:\n\n"
                . "  " . $d['link'] . "\n\n"
                . "Nach dem Termin sind deine Einsätze, GPS-Daten und Stammdaten endgültig\n"
                . "fort. Es gibt danach keinen Weg zurück — auch nicht über die\n"
                . "Verwaltung, denn deine Daten sind mit deinem Passwort verschlüsselt.",
                "WOLLTEST DU DAS NICHT, melde dich an. Das genügt.")
        ],

        'konto_menge' => [
            'art' => 'konto', 'frist' => null,
            'pflicht' => ['prozent', 'einsaetze', 'speicher'],
            'betreff' => fn(array $d): string => 'Dein Konto ist zu ' . $d['prozent']
                                               . ' % voll — ' . $n,
            'text' => fn(array $d): string => mail_rahmen('Hallo,',
                "dein Zugang zu " . $n . " nähert sich seiner Grenze:\n\n"
                . "  Einsätze: " . $d['einsaetze'] . "\n"
                . "  Speicher: " . $d['speicher'] . "\n\n"
                . "Ist eine der beiden Grenzen erreicht, nimmt der Server keine\n"
                . "Gerätedaten mehr an — Uhr und Handy behalten sie dann und senden\n"
                . "später, es geht nichts verloren. **Bearbeiten und Löschen bleiben\n"
                . "in jedem Fall möglich.**\n\n"
                . "Was hilft: alte Diensttage löschen, oder die Verwaltung um eine\n"
                . "höhere Grenze bitten. Vorher ausleiten kannst du alles unter\n"
                . "Import / Export.",
                "Diese Nachricht kommt einmal, wenn die Marke überschritten wird — nicht\n"
                . "täglich.")
        ],

        'geraet_gekoppelt' => [
            'art' => 'geraet', 'frist' => null,
            'pflicht' => ['geraet', 'geraet_id', 'zeitpunkt'],
            'betreff' => fn(array $d): string => 'Neues Gerät gekoppelt — ' . $n,
            'text' => fn(array $d): string => mail_rahmen('Hallo,',
                "mit deinem Konto bei " . $n . " wurde soeben ein\n"
                . "neues Gerät gekoppelt. Das Gerät hat den Code gezeigt, du hast ihn im Web\n"
                . "eingegeben und am Gerät mit Ja bestätigt:\n\n"
                . "  Gerät:     " . $d['geraet'] . "\n"
                . "  Geräte-ID: " . $d['geraet_id'] . "\n"
                . "  Zeitpunkt: " . $d['zeitpunkt'] . " Uhr",
                "War das dein Gerät, ist alles in Ordnung — du musst nichts tun.\n\n"
                . "War es das nicht, deaktiviere oder lösche das Gerät bitte umgehend unter\n"
                . "Einstellungen, Bereich Geräte. Ab diesem Moment kann es keine Daten mehr\n"
                . "hochladen.\n"
                . app_url('/einstellungen.php?t=geraete')),
        ],
        'geraet_getrennt' => [
            'art' => 'geraet', 'frist' => null, 'pflicht' => ['geraet_id', 'zeitpunkt'],
            'betreff' => fn(array $d): string => 'Gerät getrennt — ' . $n,
            'text' => fn(array $d): string => mail_rahmen('Hallo,',
                "ein Gerät hat seine Verbindung zu deinem Konto bei\n"
                . $n . " soeben selbst getrennt:\n\n"
                . "  Geräte-ID: " . $d['geraet_id'] . "\n"
                . "  Zeitpunkt: " . $d['zeitpunkt'] . " Uhr",
                "Das geschieht, wenn jemand das Gerät an sein Konto koppelt. Bereits\n"
                . "hochgeladene Einsätze bleiben vollständig erhalten.\n\n"
                . "War das nicht beabsichtigt, verbinde es einfach wieder: Starte die\n"
                . "Kopplung auf dem Gerät (Sync-Seite, Punkt „Gerät koppeln\") und gib den\n"
                . "Code, den es zeigt, hier ein:\n"
                . app_url('/einstellungen.php?t=geraete')),
        ],

        'speicher_kontingent' => [
            'art' => 'betrieb', 'frist' => null,
            'pflicht' => ['titel', 'prozent', 'belegt', 'kontingent', 'rat'],
            'betreff' => fn(array $d): string =>
                $d['titel'] . ': ' . $d['prozent'] . ' % des Kontingents erreicht',
            'text' => fn(array $d): string => mail_rahmen('Hallo,',
                'das Kontingent „' . $d['titel'] . '" hat ' . $d['prozent'] . " % erreicht.\n\n"
                . 'Belegt:     ' . $d['belegt'] . "\n"
                . 'Kontingent: ' . $d['kontingent'],
                $d['rat'] . "\n\n"
                . 'Die Schwellen stehen unter Betrieb, Seite Servereinstellungen.'),
        ],
        'backup_grenze' => [
            'art' => 'betrieb', 'frist' => null,
            'pflicht' => ['prozent', 'belegt', 'grenze', 'pakete', 'ordner'],
            'betreff' => fn(array $d): string =>
                'Backups: ' . $d['prozent'] . ' % der Speichergrenze erreicht',
            'text' => fn(array $d): string => mail_rahmen('Hallo,',
                'die Ablage der Backups hat ' . $d['prozent'] . " % der Speichergrenze erreicht.\n\n"
                . 'Belegt:  ' . $d['belegt'] . "\n"
                . 'Grenze:  ' . $d['grenze'] . "\n"
                . 'Pakete:  ' . $d['pakete'] . ' in ' . $d['ordner'] . ' Konten',
                'Ist die Grenze erreicht, wird nicht mehr gesichert — es wird nichts still '
                . 'verdrängt. Bitte alte Backups entfernen, die Aufbewahrung senken oder die '
                . 'Grenze erhöhen.'),
        ],
        /* DER WECHSEL DES SERVERSCHLUESSELS: bei Beginn und bei Abschluss an JEDES Konto der Rolle
         * BetreiberIn (`mail_betreiberinnen()`), nur Kennungen, nie Werte. Wer
         * den Wechsel nicht ausgeloest hat, erfaehrt so, dass an den
         * Sicherungen der Anlage etwas geschehen ist — und die Regel zum
         * bisherigen Blatt steht dort, wo sie gelesen wird, bevor
         * jemand Papier vernichtet.
         *
         * ZWEI SCHLUESSEL: Eine offene
         * Mail desselben Schluessels an dieselbe Adresse gilt beim
         * Einreihen als ueberholt. Mit einem gemeinsamen verschwaende eine
         * Beginn-Mail, die noch auf ihren naechsten Versuch wartet, mit dem
         * Abschluss — gerade die mit „Warst du das nicht". `weg` sagt, ob
         * der Wechsel ueber die Karte kam oder von Hand in config.php stand.
         * */
        'serverschluessel_gewechselt' => [
            'art' => 'betrieb', 'frist' => 86400, 'pflicht' => ['neu', 'alt', 'link'],
            'betreff' => fn(array $d): string => (($d['weg'] ?? 'oberflaeche') === 'hand'
                ? 'Serverschlüssel-Wechsel in config.php vorgefunden — '
                : 'Serverschlüssel gewechselt — ') . $n,
            'text' => fn(array $d): string => mail_rahmen('Hallo,',
                (($d['weg'] ?? 'oberflaeche') === 'hand'
                    ? "in der Konfiguration von " . $n . " steht ein Wechsel des Serverschlüssels,\n"
                      . "dessen Beginn nicht über die Karte vermerkt ist: neu Kennung " . $d['neu'] . ",\n"
                      . "bisher " . $d['alt'] . ". Entweder hat ihn jemand von Hand in config.php\n"
                      . "eingetragen, oder der Beginn über die Karte ist gescheitert — dann steht es\n"
                      . "im Reiter System.\n"
                    : "der Serverschlüssel von " . $n . " ist gewechselt worden: neu Kennung\n"
                      . $d['neu'] . ", bisher " . $d['alt'] . ".\n")
                . "Die Anlage hüllt jetzt in Häppchen um, was sie erreicht, und weist jedes\n"
                . "Stück mit dem neuen nach.\n\n"
                . "Was auf dem Backup-Ziel liegt, bleibt unter dem bisherigen. Das bisherige\n"
                . "Schlüsselblatt NICHT vernichten, sondern als „bisheriger Serverschlüssel,\n"
                . "Kennung " . $d['alt'] . "“ in der Betriebsakte behalten. Das Blatt gehört neu\n"
                . "gedruckt; die Rückfrage dazu kommt bei der nächsten Anmeldung.\n\n"
                . $d['link'],
                "Warst du das nicht, sieh bitte sofort unter Betrieb → Servereinstellungen nach."),
        ],
        'serverschluessel_abgeschlossen' => [
            'art' => 'betrieb', 'frist' => 86400, 'pflicht' => ['neu', 'alt', 'link'],
            'betreff' => fn(array $d): string => 'Serverschlüssel-Wechsel abgeschlossen — ' . $n,
            'text' => fn(array $d): string => mail_rahmen('Hallo,',
                "der Wechsel des Serverschlüssels von " . $n . " ist abgeschlossen: Der\n"
                . "bisherige (Kennung " . $d['alt'] . ") steht nicht mehr in der Konfiguration, alles\n"
                . "auf dem Server liegt unter dem neuen (Kennung " . $d['neu'] . ").\n\n"
                . "Was auf dem Backup-Ziel liegt, öffnet weiterhin nur der bisherige. Das\n"
                . "bisherige Schlüsselblatt bleibt deshalb in der Betriebsakte — als „bisheriger\n"
                . "Serverschlüssel, Kennung " . $d['alt'] . "“ —, bis das Ziel nichts mehr unter\n"
                . "ihm trägt.\n\n"
                . "Das Wiederanlaufpaket gehört erneuert: Die config.php darin trägt noch den\n"
                . "bisherigen Schlüssel. Eine frische hineinlegen und die alte als „bisherig“\n"
                . "kennzeichnen.\n\n"
                . $d['link']),
        ],
        'backup_faellig' => [
            'art' => 'betrieb', 'frist' => 86400, 'pflicht' => ['kern'],
            'betreff' => fn(array $d): string => 'Backups fällig — ' . $n,
            'text' => fn(array $d): string => mail_rahmen('Hallo,', $d['kern']),
        ],

        /* DIE ADRESSEN DER INSTALLATION GEAENDERT (KA-03, F-KA-20) — an die
         * bisherige Adresse, damit ein Umlenken der Betriebspost auffaellt. */
        'installation_adresse' => [
            'art' => 'betrieb', 'frist' => 86400, 'pflicht' => ['kern'],
            'betreff' => fn(array $d): string => 'Adresse der Installation geändert — ' . $n,
            'text' => fn(array $d): string => mail_rahmen('Hallo,', $d['kern']),
        ],

        /* EIN NEUES KONTO MIT RECHTEN (KA-03, F-KA-03) — an jede BetreiberIn,
         * ohne Adressen. */
        'konto_mit_rechten' => [
            'art' => 'betrieb', 'frist' => 86400, 'pflicht' => ['kern', 'link'],
            'betreff' => fn(array $d): string => 'Neues Konto mit Rechten — ' . $n,
            'text' => fn(array $d): string => mail_rahmen('Hallo,', $d['kern'] . "\n\n" . $d['link']),
        ],

        /* WIDERSPRUCH GEGEN EINEN ADRESSWECHSEL DURCH DIE VERWALTUNG — an jede
         * BetreiberIn, ohne Adressen. */
        'adresse_widerspruch' => [
            'art' => 'betrieb', 'frist' => 86400, 'pflicht' => ['kern', 'link'],
            'betreff' => fn(array $d): string => 'Widerspruch gegen einen Adresswechsel — ' . $n,
            'text' => fn(array $d): string => mail_rahmen('Hallo,', $d['kern'] . "\n\n" . $d['link']),
        ],

        'sicherheit_sammel' => [
            'art' => 'betrieb', 'frist' => 7200, 'pflicht' => ['kern'],
            /* FRIST ZWEI STUNDEN. Eine Sicherheitsmeldung, die drei Tage
             * spaeter ankommt, weil der Mailserver so lange stillstand, ist
             * keine Meldung mehr, sondern eine Verwirrung — die Lage, ueber
             * die sie berichtet, ist laengst vorbei. Zwei Stunden decken die
             * ersten drei Sprossen der Wiederholungsleiter ab. */
            'betreff' => fn(array $d): string => 'Auffällige Anmeldeversuche — ' . $n,
            'text' => fn(array $d): string => mail_rahmen('Hallo,', $d['kern']),
        ],

        /* ---- Selbstregistrierung ------------
         *
         * VIER EINTRAEGE, UND ZWEI DAVON GEHEN AN JEMANDEN, DER VIELLEICHT
         * GAR KEIN KONTO WILL. Die Registrierungsseite antwortet jedem
         * gleich; welche der beiden Mails geht, ist die einzige Stelle, an
         * der sich freie und belegte Adresse unterscheiden — und sie liegt
         * im Postfach des Besitzers, nicht auf dem Bildschirm des
         * Absenders. Beide muessen deshalb auch dann verstaendlich sein,
         * wenn der Empfaenger die Registrierung NICHT ausgeloest hat.
         */
        'registrierung' => [
            'art' => 'konto', 'frist' => 172800, 'pflicht' => ['link'],
            'betreff' => fn(array $d): string => 'Adresse bestätigen — ' . $n,
            'text' => fn(array $d): string => mail_rahmen('Hallo,',
                "mit dieser Adresse wurde ein Zugang zu " . $n . " angefordert.\n"
                . "Über den folgenden Link bestätigst du die Adresse und legst dein Passwort fest —\n"
                . "der Link ist 48 Stunden gültig:\n\n"
                . $d['link'],
                "Dabei wird auch dein Wiederherstellungsschlüssel angezeigt. Bitte notiere ihn dir\n"
                . "sicher — ohne ihn lassen sich die verschlüsselten Angaben nach einem späteren\n"
                . "Passwort-Reset von niemandem mehr öffnen.\n\n"
                . "Falls du das nicht warst, ignoriere diese E-Mail einfach. Ohne den Link passiert\n"
                . "nichts, und nach 48 Stunden wird die Anfrage von selbst gelöscht."),
        ],

        /* DIESE MAIL IST DER PREIS DER NEUTRALEN ANTWORT. Die
         * Seite darf nicht sagen „diese Adresse hat schon ein Konto" — das
         * waere eine Kontoauskunft an jeden, der Adressen durchprobiert.
         * Also sagt sie nichts, und die Auskunft geht an den, den sie
         * angeht. Muster ist `reset_request.php`. */
        'registrierung_bekannt' => [
            'art' => 'konto', 'frist' => 172800, 'pflicht' => [],
            'betreff' => fn(array $d): string => 'Du hast hier schon ein Konto — ' . $n,
            'text' => fn(array $d): string => mail_rahmen('Hallo,',
                "mit dieser Adresse wurde gerade ein Zugang zu " . $n . "\n"
                . "angefordert — es gibt hier aber schon ein Konto dafür.\n\n"
                . "Es wurde deshalb nichts angelegt und nichts geändert. Melde dich wie gewohnt an;\n"
                . "wenn du dein Passwort nicht mehr weißt, nimm auf der Anmeldeseite\n"
                . "„Passwort vergessen“.",
                "Falls du das nicht warst, kannst du diese E-Mail ignorieren. Jemand hat deine\n"
                . "Adresse eingetippt; Zugang zu deinem Konto bekommt er dadurch nicht."),
        ],

        'freigeschaltet' => [
            'art' => 'konto', 'frist' => 86400, 'pflicht' => ['link'],
            'betreff' => fn(array $d): string => 'Dein Zugang ist frei — ' . $n,
            'text' => fn(array $d): string => mail_rahmen('Hallo,',
                "dein Zugang zu " . $n . " ist jetzt freigeschaltet.\n"
                . "Du kannst dich ab sofort anmelden:\n\n"
                . $d['link']),
        ],

        /* EINE LETZTE MAIL BEIM VERFALL, und sie ist ausdruecklich
         * gewuenscht. Ohne sie waere der Verfall das, was jede
         * Warteschlange schlecht macht: Man wartet, und irgendwann merkt
         * man, dass nichts mehr kommt. Der Satz „du kannst sie neu stellen"
         * ist der Zweck der Mail — nicht die Absage. */
        /* DIESELBE BESTAETIGUNG, NOCH EINMAL. Verwaltung
         * oder Support haben sie angestossen, weil die erste nicht ankam oder
         * untergegangen ist. Eigener Eintrag, weil die Frist eine andere ist:
         * Der Link gilt nicht 48 Stunden ab jetzt, sondern bis zu dem
         * Zeitpunkt, an dem die Registrierung ohnehin verfaellt — und der
         * Text muss das sagen, sonst verspricht er Zeit, die es nicht gibt. */
        'registrierung_erneut' => [
            'art' => 'konto', 'frist' => 172800, 'pflicht' => ['link', 'zeitpunkt'],
            'betreff' => fn(array $d): string => 'Adresse bestätigen — ' . $n,
            'text' => fn(array $d): string => mail_rahmen('Hallo,',
                "hier ist noch einmal der Link, mit dem du deine Adresse bei " . $n . "\n"
                . "bestätigst und dein Passwort festlegst. Er gilt bis " . $d['zeitpunkt'] . ";\n"
                . "ein früher verschickter Link gilt nicht mehr:\n\n"
                . $d['link'],
                "Dabei wird auch dein Wiederherstellungsschlüssel angezeigt. Bitte notiere ihn dir\n"
                . "sicher — ohne ihn lassen sich die verschlüsselten Angaben nach einem späteren\n"
                . "Passwort-Reset von niemandem mehr öffnen.\n\n"
                . "Falls du dich nicht registriert hast, ignoriere diese E-Mail einfach. Ohne den\n"
                . "Link passiert nichts, und zum genannten Zeitpunkt wird die Anfrage gelöscht."),
        ],

        /* DER ZWEITFAKTOR IST ZURUECKGESETZT. Die Mail
         * geht an die Kontoadresse, und zwar IMMER — auch dann, wenn die
         * Person selbst darum gebeten hat. Wer sie NICHT erbeten hat, erfaehrt
         * so, dass an seinem Konto die zweite Schranke gefallen ist; das ist
         * der Zweck, nicht die Bestaetigung. */
        'totp_zurueckgesetzt' => [
            'art' => 'konto', 'frist' => 86400, 'pflicht' => ['link'],
            'betreff' => fn(array $d): string => 'Zweitfaktor zurückgesetzt — ' . $n,
            /* DER ERSTE SATZ HÄNGT AM WEG: Die
             * Verwaltung, der Wiederherstellungsschlüssel am
             * Code-Schritt oder der Notzugang der
             * einzigen BetreiberIn. `weg` ist kein Pflichtwert — fehlt er,
             * bleibt der Satz der Verwaltung stehen. Der Notzugang nennt, was
             * er verlangt hat: Wer die
             * Mail bekommt, ohne es gewesen zu sein, weiß dann, dass jemand
             * Webspace, Datenbank UND Passwort hatte. */
            'text' => fn(array $d): string => mail_rahmen('Hallo,',
                match ($d['weg'] ?? '') {
                    'schluessel' => "der Zweitfaktor deines Kontos bei " . $n . " ist mit dem\n"
                        . "Wiederherstellungsschlüssel vom Notfallblatt zurückgesetzt worden. Die Anmeldung\n"
                        . "fragt ab jetzt nur nach dem Passwort; deine\n",
                    'notweg'     => "der Zweitfaktor deines Kontos bei " . $n . " ist über den\n"
                        . "Notzugang zurückgesetzt worden — mit einer Datei im Anwendungsverzeichnis,\n"
                        . "dem Wert aus der Datenbank und deinem Passwort. Die Anmeldung fragt ab\n"
                        . "jetzt nur nach dem Passwort; deine\n",
                    default      => "die Verwaltung von " . $n . " hat den Zweitfaktor deines Kontos\n"
                        . "zurückgesetzt. Die Anmeldung fragt ab jetzt nur nach dem Passwort; deine\n",
                }
                . "Wiederherstellungscodes, ein gedrucktes Codeblatt und deine Passkeys gelten\n"
                . "nicht mehr.\n\n"
                . "Richte ihn nach der nächsten Anmeldung unter Einstellungen → Profil neu ein —\n"
                . "für Support, Admin und BetreiberIn geschieht das beim Anmelden von selbst:\n\n"
                . $d['link'],
                /* BEIM NOTZUGANG GIBT ES KEINE VERWALTUNG, BEI DER MAN SICH
                 * MELDEN KOENNTE — er steht nur offen, wenn es genau eine
                 * BetreiberIn gibt, und das ist die Empfaengerin. Wer die Mail
                 * bekommt, ohne es gewesen zu sein, muss stattdessen wissen,
                 * welche drei Zugaenge offen lagen. */
                match ($d['weg'] ?? '') {
                    'notweg'     => "Falls du das nicht warst: Jemand hatte Zugang zum Webspace, zur\n"
                        . "Datenbank und zu deinem Passwort. Ändere sofort dein Passwort und die\n"
                        . "Zugänge beim Hoster.",
                    'schluessel' => "Falls du das nicht warst, melde dich bitte umgehend bei der Verwaltung\n"
                        . "und ändere dein Passwort.",
                    default      => "Falls du darum nicht gebeten hast, melde dich bitte umgehend bei der Verwaltung\n"
                        . "und ändere dein Passwort.",
                }),
        ],

        /* DER RÜCKWEG IST ERNEUERT. Nur beim
         * ERSETZEN, nicht beim ersten Anlegen nach der Anmeldung: Wer den
         * Rückweg eines Kontos an sich nähme, hinterlässt damit eine Spur im
         * Postfach. Das erste Anlegen geschieht still bei einer gewöhnlichen
         * Anmeldung, einmal je Konto — eine Mail dazu hätte nichts zu
         * melden, was die Person nicht gerade selbst getan hat. */
        'rueckweg_erneuert' => [
            'art' => 'konto', 'frist' => 86400, 'pflicht' => ['link'],
            'betreff' => fn(array $d): string => 'Rückweg beim Zweitfaktor erneuert — ' . $n,
            'text' => fn(array $d): string => mail_rahmen('Hallo,',
                "an deinem Konto bei " . $n . " ist der Rückweg mit dem\n"
                . "Wiederherstellungsschlüssel erneuert worden — dafür wurde dein Passwort\n"
                . "eingegeben. Dein Notfallblatt bleibt gültig.\n\n"
                . $d['link'],
                "Falls du das nicht warst, ändere bitte umgehend dein Passwort und melde dich\n"
                . "bei der Verwaltung."),
        ],

        /* ADRESSWECHSEL DURCH DIE VERWALTUNG —
         * an die ALTE Adresse, mit dem Link zur Entscheidung. Ersetzt fuer
         * diesen Weg die blosse Hinweismail `adresswechsel`: Die konnte nur
         * berichten, diese kann aufhalten. Der Link fuehrt auf eine Seite mit
         * zwei Knoepfen und tut beim Aufruf selbst nichts — ein Mailprogramm,
         * das Links vorab abruft, loest damit keinen Widerspruch aus. */
        'adresswechsel_verwaltung' => [
            'art' => 'konto', 'frist' => 86400, 'pflicht' => ['alt', 'neu', 'link', 'bis'],
            'betreff' => fn(array $d): string => 'Deine Anmeldeadresse wurde geändert — ' . $n,
            'text' => fn(array $d): string => mail_rahmen('Hallo,',
                "die Verwaltung von " . $n . " hat die Anmeldeadresse deines Kontos\n"
                . "geändert:\n\n"
                . "  bisher: " . $d['alt'] . "\n"
                . "  neu:    " . $d['neu'] . "\n\n"
                . "Bis zum " . $d['bis'] . " gilt die neue Adresse als unbestätigt.\n"
                . "Bis dahin geht kein Link zum Setzen eines Passworts hinaus. Über den\n"
                . "Link unten bestätigst du den Wechsel oder widersprichst ihm:\n\n"
                . $d['link'],
                "Falls du um diesen Wechsel nicht gebeten hast, widersprich bitte über den\n"
                . "Link — deine bisherige Adresse gilt dann wieder, und alle Sitzungen deines\n"
                . "Kontos werden beendet."),
        ],

        /* NEUE WIEDERHERSTELLUNGSCODES. Die Codes sind ein
         * dauerhafter zweiter Faktor; wer sie mit einer erbeuteten Sitzung neu
         * erzeugt, entwertet die alten — die rechtmaessige Person merkte es
         * sonst erst, wenn ihre Codes nicht mehr gelten. Muster
         * `passkey_entfernt`. */
        'zf_codes_erneuert' => [
            'art' => 'konto', 'frist' => 86400, 'pflicht' => ['link'],
            'betreff' => fn(array $d): string => 'Neue Wiederherstellungscodes — ' . $n,
            'text' => fn(array $d): string => mail_rahmen('Hallo,',
                "an deinem Konto bei " . $n . " sind neue Wiederherstellungscodes für den\n"
                . "Zweitfaktor erzeugt worden. Die bisherigen Codes und ein gedrucktes Codeblatt\n"
                . "gelten ab jetzt nicht mehr.\n\n"
                . $d['link'],
                "Falls du das nicht warst, ändere bitte umgehend dein Passwort, erzeuge dort\n"
                . "neue Codes und melde dich bei der Verwaltung."),
        ],

        /* DER WIEDERHERSTELLUNGSSCHLUESSEL IST ERNEUERT.
         * Wer Passwort und Sitzung hat, ersetzt damit `pat_wrap_rc` durch eine
         * eigene Huelle; das Protokoll allein
         * sieht die Rolle user nicht. Dasselbe Muster wie `rueckweg_erneuert`. */
        'schluessel_erneuert' => [
            'art' => 'konto', 'frist' => 86400, 'pflicht' => ['link'],
            'betreff' => fn(array $d): string => 'Wiederherstellungsschlüssel erneuert — ' . $n,
            'text' => fn(array $d): string => mail_rahmen('Hallo,',
                "an deinem Konto bei " . $n . " ist der Wiederherstellungsschlüssel\n"
                . "erneuert worden — dafür wurde dein Passwort eingegeben. Der bisherige\n"
                . "Schlüssel auf deinem Notfallblatt gilt ab jetzt nicht mehr.\n\n"
                . $d['link'],
                "Falls du das nicht warst, ändere bitte umgehend dein Passwort, erneuere dort\n"
                . "den Schlüssel und melde dich bei der Verwaltung."),
        ],

        /* EIN KONTO-BACKUP IST FREIGEGEBEN. An Herkunfts-
         * und Zieladresse — in aller Regel dieselbe, dann eine Mail. Bis Web
         * 23.1.0 geschah eine Freigabe still; das Zielkonto bekam beim
         * Einloesen den entsiegelten Bestand des Herkunftskontos. */
        'kontobackup_freigegeben' => [
            'art' => 'konto', 'frist' => 86400, 'pflicht' => ['link', 'ziel'],
            'betreff' => fn(array $d): string => 'Konto-Backup zum Einspielen freigegeben — ' . $n,
            'text' => fn(array $d): string => mail_rahmen('Hallo,',
                "die Verwaltung von " . $n . " hat ein Konto-Backup zum Einspielen\n"
                . "freigegeben, und zwar für das Konto " . $d['ziel'] . ". Eingespielt wird es\n"
                . "dort unter Einstellungen → Backup, mit dem Wiederherstellungsschlüssel.\n\n"
                . $d['link'],
                "Falls du darum nicht gebeten hast, melde dich bitte umgehend bei der\n"
                . "Verwaltung — sie kann die Freigabe widerrufen, solange sie nicht\n"
                . "eingespielt ist."),
        ],

        /* PASSKEYS — nach dem Muster
         * `rueckweg_erneuert`: Ein neuer zweiter Faktor an einem erbeuteten
         * Konto bliebe sonst still. Die Anmeldung mit Passkey schreibt keine
         * Mail (je Anmeldung waere Rauschen). */
        'passkey_angelegt' => [
            'art' => 'konto', 'frist' => 86400, 'pflicht' => ['link', 'bezeichnung'],
            'betreff' => fn(array $d): string => 'Passkey hinzugefügt — ' . $n,
            'text' => fn(array $d): string => mail_rahmen('Hallo,',
                "an deinem Konto bei " . $n . " ist ein Passkey hinzugefügt worden:\n"
                . "„" . $d['bezeichnung'] . "“. Er ersetzt bei der Anmeldung den Code aus der App.\n\n"
                . $d['link'],
                "Falls du das nicht warst, entferne ihn dort, ändere umgehend dein Passwort\n"
                . "und melde dich bei der Verwaltung."),
        ],

        'passkey_entfernt' => [
            'art' => 'konto', 'frist' => 86400, 'pflicht' => ['link', 'bezeichnung'],
            'betreff' => fn(array $d): string => 'Passkey entfernt — ' . $n,
            'text' => fn(array $d): string => mail_rahmen('Hallo,',
                "an deinem Konto bei " . $n . " ist ein Passkey entfernt worden:\n"
                . "„" . $d['bezeichnung'] . "“. Die Anmeldung fragt dort wieder nach dem Code.\n\n"
                . $d['link'],
                "Falls du das nicht warst, ändere bitte umgehend dein Passwort und melde dich\n"
                . "bei der Verwaltung."),
        ],

        /* EIN PASSKEY MIT ZURUECKGELAUFENEM ZAEHLER. Ausloesen kann das nur,
         * wer einen gueltigen Schluessel hat
         * und im Code-Schritt vorher das Passwort — das staerkste Zeichen fuer
         * ein erbeutetes Konto, das die Anlage kennt. Den Reiter Verwaltung
         * sieht die Rolle `user` nicht; ohne diese Mail erfuehre sie davon
         * nichts. Hoechstens eine je Passkey und Tag (`gewarnt_am`). */
        'passkey_zaehler' => [
            'art' => 'konto', 'frist' => 86400, 'pflicht' => ['link', 'bezeichnung'],
            'betreff' => fn(array $d): string => 'Passkey abgewiesen — ' . $n,
            'text' => fn(array $d): string => mail_rahmen('Hallo,',
                "an deinem Konto bei " . $n . " ist eine Anmeldung mit dem Passkey\n"
                . "„" . $d['bezeichnung'] . "“ abgewiesen worden: Sein Zähler lag nicht über dem\n"
                . "zuletzt gesehenen. Das heißt, dieser Passkey wurde zuletzt auf einem anderen\n"
                . "Gerät benutzt — es gibt eine Kopie, oder ein Gerät wurde aus einer Sicherung\n"
                . "zurückgespielt. Wer das war, kannte dein Passwort oder war schon angemeldet.\n\n"
                . "Warst du das nicht: Entferne den Passkey unter Einstellungen → Profil, ändere\n"
                . "umgehend dein Passwort und melde dich bei der Verwaltung. Hast du ein Gerät\n"
                . "zurückgespielt: Entferne ihn und lege ihn neu an.\n\n"
                . $d['link'],
                "Bis dahin geht die Anmeldung mit dem Code aus der App."),
        ],

        'registrierung_verfallen' => [
            'art' => 'konto', 'frist' => 86400, 'pflicht' => ['link'],
            'betreff' => fn(array $d): string => 'Registrierung verfallen — ' . $n,
            'text' => fn(array $d): string => mail_rahmen('Hallo,',
                "deine Registrierung bei " . $n . " ist verfallen —\n"
                . "sie wurde nicht innerhalb der Frist freigeschaltet und deshalb gelöscht.\n\n"
                . "Es liegt nicht an dir, und es ist nichts verloren: Du kannst dich jederzeit\n"
                . "neu registrieren.\n\n"
                . $d['link']),
        ],

        /* DIE SAMMELMAIL AN DIE VERWALTUNG. Muster ist
         * `sicherheit_sammel`: EIN Eintrag mit fertigem Kern,
         * nicht eine Mail je Registrierung. Ohne diese Bauform bekaeme die
         * Verwaltung bei einer Anmeldewelle hundert Einzelmails und laese
         * keine davon. Die Drossel auf eine Mail je Stunde sitzt beim
         * Aufrufer, nicht hier — der Katalog kennt keine Zeit. */
        'registrierungen_warten' => [
            'art' => 'betrieb', 'frist' => 86400, 'pflicht' => ['kern', 'link'],
            'betreff' => fn(array $d): string => 'Registrierungen warten — ' . $n,
            'text' => fn(array $d): string => mail_rahmen('Hallo,',
                $d['kern'] . "\n\n" . $d['link'],
                "Diese Nachricht kommt höchstens einmal je Stunde, auch wenn in der Zwischenzeit\n"
                . "mehrere Registrierungen eingehen."),
        ],

        /* DIE RUNDMAIL. Der Kern ist der Text der
         * Ankuendigung, woertlich — die BetreiberIn hat ihn geschrieben, und
         * der Streifen zeigt denselben. Die FRIST IST EIN TAG: Die Rundmail
         * wird nur eingereiht (`$sofort = false`), und auf einer Anlage ohne
         * Cron traegt der Huckepack-Job sie erst hinaus, wenn jemand eine
         * Seite aufruft. Eine Wartungsankuendigung, die zwei Tage spaeter
         * ankommt, ist keine mehr. Art `konto`: Sie geht an die Konten, nicht
         * an die Verwaltung. */
        'rundmail' => [
            'art' => 'konto', 'frist' => 86400, 'pflicht' => ['text'],
            'betreff' => fn(array $d): string => 'Ankündigung — ' . $n,
            'text' => fn(array $d): string => mail_rahmen('Hallo,',
                wordwrap((string)$d['text'], 78),
                "Diese Nachricht ging an alle Konten von " . $n . ",\n"
                . "die sich anmelden können. Dieselbe Ankündigung steht bis zu ihrem Ablauf\n"
                . "über jeder Seite der Anwendung."),
        ],

        'testmail' => [
            'art' => 'betrieb', 'frist' => 3600, 'pflicht' => [],
            /* DIE TESTMAIL BEKOMMT DENSELBEN RAHMEN wie jede andere, und das
             * ist der Punkt: Anrede, Kontaktzeile, Grussformel und
             * Betreff-Praefix wie jede. Wer den Versand prueft, soll sehen,
             * wie eine ECHTE Mail dieser Anlage aussieht. */
            'betreff' => fn(array $d): string => 'Testmail — ' . $n,
            'text' => fn(array $d): string => mail_rahmen('Hallo,',
                "diese Nachricht wurde auf der Seite Betrieb, Bereich Status, ausgelöst.\n"
                . "Kommt sie an, funktioniert der Versand dieser Installation."),
        ],
    ];
}

/**
 * WER BETRIEBSPOST BEKOMMT — an einer Stelle.
 *
 * DREI STELLEN BRAUCHEN DIESELBE LISTE: `speicher_lib.php` (Kontingente),
 * `adminbackup_lib.php` zweimal (Speichergrenze, faellige Sicherungen). Drei
 * Verbraucher sind zwei mehr als der eine, ab dem „eine Stelle je Sache"
 * (CLAUDE.md 4) das Zentralisieren verlangt — und drei Abschriften laufen
 * auseinander, etwa in Sortierung (`ORDER BY email` statt `ORDER BY id`)
 * oder einer zusaetzlichen Bedingung.
 *
 * STEHT EINE BETREIBERADRESSE IN DEN EINSTELLUNGEN, GEHT DIE POST NUR DORTHIN.
 * Sonst an alle Konten mit Verwaltungsrecht, wie bisher. Die Richtung ist
 * bewusst die vorsichtige: Eine leere Einstellung darf keine Warnung
 * verschlucken, und deshalb ist „leer" der Rueckfall auf die alte Liste und
 * nicht auf „niemand".
 *
 * @param bool $nurAngemeldete Nur Konten mit gesetztem Passwort. Die
 *        Sicherungserinnerung will keine Post an ein Konto schicken, das noch
 *        nie angemeldet war — die Einladung dorthin ist noch offen.
 * @return string[] Adressen; leer heisst „es gibt niemanden".
 */
function mail_betriebsziele(bool $nurAngemeldete = false): array
{
    $b = betrieb_mail();
    if ($b !== '') { return [$b]; }

    $sql = 'SELECT email FROM users WHERE ' . ROLLEN_VERWALTUNG_SQL
         . ($nurAngemeldete ? ' AND password_hash IS NOT NULL' : '')
         . ' ORDER BY id';
    $ziele = [];
    foreach (db()->query($sql)->fetchAll(PDO::FETCH_COLUMN) as $m) {
        if (is_string($m) && $m !== '') { $ziele[] = $m; }
    }
    return $ziele;
}

/**
 * JEDES KONTO DER ROLLE BETREIBERIN — fuer die Post, die genau sie betrifft.
 * 
 *
 * NICHT `mail_betriebsziele()`. Jene geht an die Betriebsadresse, wenn eine
 * eingetragen ist, sonst an alle Verwaltungskonten (auch Admin). Der Wechsel
 * des Serverschluessels ist eine Sache der BetreiberInnen: Sie halten das
 * Blatt, und eine, die den Wechsel nicht ausgeloest hat, soll davon
 * erfahren — auch wenn Betriebspost sonst an ein Sammelpostfach geht. Eine
 * zweite Liste mit anderer Frage ist keine Doppelung (das Register zaehlt Wege
 * zur selben Sache).
 *
 * Nur Konten mit gesetztem Passwort — eines, das noch nie angemeldet war,
 * hat die Einladung noch offen.
 *
 * @return string[] Adressen
 */
function mail_betreiberinnen(): array
{
    $ziele = [];
    foreach (db()->query("SELECT email FROM users WHERE role = 'betreiberin'
                           AND password_hash IS NOT NULL ORDER BY id")
                 ->fetchAll(PDO::FETCH_COLUMN) as $m) {
        if (is_string($m) && $m !== '') { $ziele[] = $m; }
    }
    return $ziele;
}

/**
 * Betreff-Praefix aus `config.php` — Staging traegt „[Staging]".
 *
 * AN EINER STELLE, und das ist der Punkt: Sonst muesste man ihn in
 * zehn Betreffzeilen einsetzen, und die zehnte vergaesse ihn.
 */
function mail_praefix(): string
{
    static $p = null;
    if ($p === null) {
        $roh = trim((string)konfig('mail.betreff_praefix', ''));
        $p = $roh === '' ? '' : $roh . ' ';
    }
    return $p;
}

/** Die reservierten Namen aus RFC 2606 und 6761, die nie Post annehmen. */
const MAIL_RESERVIERTE_DOMAINS = ['invalid', 'test', 'example', 'localhost'];

/**
 * Liegt die Adresse unter einer reservierten Domain? Dann die Endung
 * (`.invalid` …), sonst `null`. Backlog Nr. 450.
 */
function mail_domain_reserviert(string $adresse): ?string
{
    $domain = strtolower(rtrim((string)substr(strrchr($adresse, '@') ?: '', 1), '.'));
    $endung = (string)substr(strrchr('.' . $domain, '.') ?: '', 1);
    return in_array($endung, MAIL_RESERVIERTE_DOMAINS, true) ? '.' . $endung : null;
}

/**
 * Der Nachsatz fuer eine Seite, die „nicht verschickt" meldet — leer, wenn
 * die Adresse nicht unter einer reservierten Domain liegt (Nr. 450,
 * E-BR5-12). Ohne ihn saehe eine Einladung an `…@example.invalid` aus wie ein
 * kaputter Mailserver.
 */
function mail_reserviert_satz(string $adresse): string
{
    $d = mail_domain_reserviert($adresse);
    return $d === null ? '' : ' Die Adresse liegt unter der reservierten Domain ' . $d
        . ', die nie Post annimmt.';
}

/**
 * Eine Nachricht einreihen UND sofort versuchen — oder nur einreihen.
 *
 * @param string $schluessel Eintrag aus `mail_katalog()`
 * @param string $empfaenger Eine Adresse
 * @param array  $daten      Die Pflichtwerte des Eintrags
 * @param bool   $sofort     `false` = nur einreihen; der Job traegt sie hinaus
 * @return string MAIL_ZUGESTELLT | MAIL_WARTET | MAIL_UNZUSTELLBAR | MAIL_ABGELEHNT
 *
 * NUR EINREIHEN gibt es fuer die Rundmail: Der sofortige
 * Versuch kostet bis zu MAIL_BUDGET_S je Nachricht, und vierzig Empfaenger
 * in einem Seitenaufruf waeren bis zu 200 s. Es ist EIN Parameter an DIESER
 * Funktion und keine zweite: Pruefung, Praefix, Frist und das Schliessen
 * ueberholter Zeilen muessen fuer beide Wege dieselben sein. Mit `false`
 * ist die Antwort `MAIL_WARTET` oder `MAIL_ABGELEHNT`, nie `ZUGESTELLT` —
 * und auch der Rueckfall ohne Warteschlange versucht dann nicht (die Zeile
 * fehlt, also `ABGELEHNT`).
 *
 * WIRFT NICHT BEI EINEM FEHLENDEN PFLICHTWERT, sondern schreibt ins
 * Fehlerprotokoll und gibt `MAIL_ABGELEHNT` zurueck. Eine Ausnahme mitten im
 * Anlegen eines Kontos riesse den ganzen Vorgang mit — und die Mail ist
 * nicht der Vorgang. Der Fehler ist trotzdem einer und steht als solcher da.
 */
function mail_einreihen(string $schluessel, string $empfaenger, array $daten = [],
                        bool $sofort = true): string
{
    $katalog = mail_katalog();
    if (!isset($katalog[$schluessel])) {
        system_melden('mail', 'unbekannter Schlüssel „' . $schluessel . '"');
        return MAIL_ABGELEHNT;
    }
    $e = $katalog[$schluessel];

    /* DIE ADRESSE WIRD HIER GEPRUEFT, nicht erst beim Senden: Eine Zeile mit
     * unbrauchbarer Adresse wuerde fuenfmal versucht und fuenfmal scheitern. */
    if ($empfaenger === '' || strcspn($empfaenger, "\r\n") !== strlen($empfaenger)
        || !filter_var($empfaenger, FILTER_VALIDATE_EMAIL)) {
        system_melden('mail', 'unzulässige Empfängeradresse abgewiesen (' . $schluessel . ')');
        return MAIL_ABGELEHNT;
    }

    foreach ($e['pflicht'] as $k) {
        if (!array_key_exists($k, $daten) || (string)$daten[$k] === '') {
            system_melden('mail', '„' . $schluessel . '" ohne Pflichtwert „' . $k . '" — nicht eingereiht');
            return MAIL_ABGELEHNT;
        }
    }

    if (!smtp_eingerichtet()) {
        /* OHNE SMTP GAR NICHT ERST EINREIHEN. Sonst fuellte sich die
         * Warteschlange auf einer Installation, die nie Post verschicken
         * wird, mit Zeilen, die fuenfmal scheitern und dann als
         * „unzustellbar" stehen bleiben — lauter rote Zeilen fuer einen
         * Zustand, der gewollt ist. Die Statusseite sagt bereits „SMTP nicht
         * eingerichtet"; das ist die richtige Auskunft. */
        return MAIL_ABGELEHNT;
    }

    /* RESERVIERTE DOMAINS GAR NICHT ERST (Backlog Nr. 450, E-BR5-12) — hinter
     * der SMTP-Frage, damit eine Anlage ohne Mailserver keinen Eintrag fuer
     * eine Mail schreibt, die ohnehin nie ginge. Unter
     * `.invalid`, `.test`, `.example` und `.localhost` (RFC 2606, 6761)
     * nimmt nirgends ein Mailserver Post an; `filter_var()` haelt sie
     * trotzdem fuer gueltig. Stufe 2 legt je Lauf Konten unter
     * `…@example.invalid` an, und jede Einladung lief auf Staging die
     * ganze Leiter durch und fuellte den Reiter System mit Mailfehlern.
     * Statt einer Stoerung ein Eintrag im Reiter E-Mail — OHNE die
     * Adresse, wie jede Zeile dort (`protokoll_quellen()`). Die Rueckgabe
     * bleibt `MAIL_ABGELEHNT`: Fuer jeden Aufrufer heisst das schon
     * „nicht verschickt", und die Einladungsseite zeigt dann den Link. */
    $reserviert = mail_domain_reserviert($empfaenger);
    if ($reserviert !== null) {
        require_once __DIR__ . '/protokoll_lib.php';
        protokoll('email', 'mail_reserviert',
                  'Nicht eingereiht: Adresse unter der reservierten Domain ' . $reserviert,
                  ['vorlage' => $schluessel, 'domain' => $reserviert]);
        return MAIL_ABGELEHNT;
    }

    $betreff = mail_praefix() . ($e['betreff'])($daten);
    $text    = ($e['text'])($daten);
    $frist   = $e['frist'] === null ? null : gmdate('Y-m-d H:i:s', time() + (int)$e['frist']);

    try {
        $pdo = db();

        /* UEBERHOLTE ZEILEN SCHLIESSEN. Fordert jemand zweimal einen
         * Reset-Link an, entwertet der zweite den ersten ohnehin
         * (`password_resets`). Die erste Zeile wuerde sonst Minuten spaeter
         * einen toten Link ausliefern — samt dem Satz „es gilt immer nur der
         * zuletzt verschickte" im Rumpf. */
        $pdo->prepare('UPDATE mail_warteschlange
                          SET zustand = \'ueberholt\', beendet = UTC_TIMESTAMP(),
                              empfaenger = NULL, betreff = NULL, text = NULL
                        WHERE zustand = \'offen\' AND schluessel = ? AND empfaenger = ?')
            ->execute([$schluessel, $empfaenger]);

        $pdo->prepare('INSERT INTO mail_warteschlange
                         (schluessel, art, empfaenger, betreff, text, zustand,
                          versuche, erstellt, naechster_versuch, gueltig_bis)
                       VALUES (?, ?, ?, ?, ?, \'offen\', 0, UTC_TIMESTAMP(), UTC_TIMESTAMP(), ?)')
            ->execute([$schluessel, $e['art'], $empfaenger, $betreff, $text, $frist]);
        $id = (int)$pdo->lastInsertId();
    } catch (Throwable $ex) {
        /* Die Tabelle fehlt (Migration steht aus) oder die Datenbank ist weg.
         * DANN WIRD TROTZDEM VERSUCHT — ohne Warteschlange, wie vor Web
         * 20.8.0. Eine Einladung, die hinausgeht, ist besser als eine, die
         * an der fehlenden Warteschlange scheitert. */
        system_melden('mail', 'Warteschlange nicht verfügbar — es wird ohne sie versucht', $ex);
        if (!$sofort) { return MAIL_ABGELEHNT; }
        return smtp_send($empfaenger, $betreff, $text, MAIL_BUDGET_S)
            ? MAIL_ZUGESTELLT : MAIL_ABGELEHNT;
    }

    if (!$sofort) { return MAIL_WARTET; }
    if (mail_zeile_versuchen($id)) { return MAIL_ZUGESTELLT; }
    /* WAS DER ERSTE VERSUCH HINTERLASSEN HAT, nicht „wartet" auf Verdacht
     * (Backlog Nr. 481). `mail_zeile_versuchen()` schliesst die Zeile bei
     * einer endgueltigen Absage (`unzustellbar`) und wenn der naechste
     * Versuch nach der Frist laege (`zu_spaet`); nur `offen` wird wirklich
     * erneut versucht. */
    try {
        $st = $pdo->prepare('SELECT zustand FROM mail_warteschlange WHERE id = ?');
        $st->execute([$id]);
        $zustand = (string)$st->fetchColumn();
    } catch (Throwable $ex) {
        $zustand = 'offen';
    }
    return $zustand === 'offen' ? MAIL_WARTET : MAIL_UNZUSTELLBAR;
}

/**
 * Hat der Mailserver den Empfaenger endgueltig abgelehnt? (Nr. 454)
 *
 * @param array|null $f `smtp_letzter_fehler()`
 */
function mail_absage_endgueltig(?array $f): bool
{
    $code = (string)($f['code'] ?? '');
    return in_array($f['schritt'] ?? null, ['empfaenger', 'daten'], true)
        && preg_match('/^5\d\d\z/', $code) === 1
        && $code !== '552';
}

/**
 * Eine Zeile versuchen und ihren Zustand fortschreiben.
 *
 * DER ZUSTAND WIRD SOFORT GESCHRIEBEN, nicht im Jobzustand gesammelt:
 * `jobs_einen_lauf()` schreibt bei einer Ausnahme den ALTEN Zustand zurueck
 * (`jobs_lib.php`). Eine Mail, die schon hinausging, bevor die naechste eine
 * Ausnahme warf, ginge sonst beim naechsten Lauf ERNEUT hinaus.
 */
function mail_zeile_versuchen(int $id, ?float $budget = null): bool
{
    $pdo = db();
    $budget = $budget === null ? (float)MAIL_BUDGET_S
                               : max(MAIL_MINDEST_S, min((float)MAIL_BUDGET_S, $budget));
    $st = $pdo->prepare('SELECT * FROM mail_warteschlange WHERE id = ? AND zustand = \'offen\'');
    $st->execute([$id]);
    $z = $st->fetch(PDO::FETCH_ASSOC);
    if (!$z) { return false; }

    $versuche = (int)$z['versuche'] + 1;
    $ok = smtp_send((string)$z['empfaenger'], (string)$z['betreff'],
                    (string)$z['text'], (int)ceil($budget));

    if ($ok) {
        /* ZUGESTELLT: Adresse, Betreff und Rumpf fallen. Was bleibt, ist die
         * Auskunft „eine Nachricht dieser Art ging zu dieser Zeit hinaus". */
        $pdo->prepare('UPDATE mail_warteschlange
                          SET zustand = \'zugestellt\', versuche = ?, beendet = UTC_TIMESTAMP(),
                              naechster_versuch = NULL, fehler = NULL,
                              empfaenger = NULL, betreff = NULL, text = NULL
                        WHERE id = ?')->execute([$versuche, $id]);
        return true;
    }

    /* DER GRUND SAMT KENNUNG — siehe `smtp_letzter_fehler()`. Das
     * Fehlerprotokoll nennt keinen Empfaenger; die
     * Kennung ist der Faden, an dem sich beides wieder zusammenfuehren
     * laesst. Ohne sie waere die Unzustellbar-Liste eine Aussage ohne
     * Ursache und das Protokoll eine Ursache ohne Adressat. */
    $f = smtp_letzter_fehler();
    $grund = $f === null
        ? 'Der Mailserver hat die Nachricht nicht angenommen.'
        : $f['grund'] . ' (Kennung ' . $f['kennung'] . ')';

    /* KEINE STUFE MEHR? Dann endgueltig unzustellbar — und DIE ADRESSE
     * BLEIBT STEHEN: „Die Einladung an X kam nie an" ist ohne X
     * wertlos. Der Rumpf faellt trotzdem, wegen des Tokens.
     *
     * ODER EINE ENDGUELTIGE ABSAGE (Backlog Nr. 454, E-BR5-11): Ein 5xx ist
     * nach RFC 5321 endgueltig, und jeder weitere Versuch waere bis zu 24 h
     * lang eine neue Stoerung im Reiter System. Endgueltig heisst hier: der
     * Mailserver hat den EMPFAENGER abgelehnt (`RCPT TO`) oder die
     * Nachricht nach dem Ende der Daten. 552 (Postfach voll) loest sich meist
     * von selbst und bleibt auf der Leiter; eine Absage bei Anmeldung oder
     * Absender ist ein Fehler der Einstellungen und ebenfalls (F-BR5-10). */
    if ($versuche >= count(MAIL_LEITER) || mail_absage_endgueltig($f)) {
        $pdo->prepare('UPDATE mail_warteschlange
                          SET zustand = \'unzustellbar\', versuche = ?, beendet = UTC_TIMESTAMP(),
                              naechster_versuch = NULL, fehler = ?, text = NULL
                        WHERE id = ?')->execute([$versuche, $grund, $id]);
        return false;
    }

    $wartet  = MAIL_LEITER[$versuche - 1];
    $naechst = time() + $wartet;

    /* ZU SPAET? Ein Reset-Token lebt eine Stunde, die Leiter geht bis 24 h.
     * Ein Versuch, der erst nach Ablauf faellig waere, wird nicht mehr
     * unternommen — besser gar nichts als ein toter Link. */
    if ($z['gueltig_bis'] !== null && $naechst > strtotime((string)$z['gueltig_bis'] . ' UTC')) {
        $pdo->prepare('UPDATE mail_warteschlange
                          SET zustand = \'zu_spaet\', versuche = ?, beendet = UTC_TIMESTAMP(),
                              naechster_versuch = NULL, fehler = ?,
                              empfaenger = NULL, betreff = NULL, text = NULL
                        WHERE id = ?')
            ->execute([$versuche,
                       'Der nächste Versuch läge nach dem Ablauf dieser Nachricht.', $id]);
        return false;
    }

    $pdo->prepare('UPDATE mail_warteschlange
                      SET versuche = ?, naechster_versuch = ?, fehler = ?
                    WHERE id = ?')
        ->execute([$versuche, gmdate('Y-m-d H:i:s', $naechst), $grund, $id]);
    return false;
}

/**
 * Faellige Zeilen abarbeiten — der Job `mail`.
 *
 * NIMMT `$zeitLinks` ENTGEGEN, und zwar zwingend: Am Huckepack-Weg stehen
 * 3 s fuer ALLE Jobs zusammen zur Verfuegung (`jobs_lib.php`). Ein Versuch
 * kostet bis zu MAIL_BUDGET_S. Ohne diese Bremse riesse ein einziger
 * haengender Mailserver das Budget aller Jobs.
 *
 * @return array{zustand: array, erledigt: int, fertig: bool}
 */
function mail_job(PDO $pdo, array $zustand, callable $zeitLinks): array
{
    $erledigt = 0;
    try {
        $st = $pdo->prepare('SELECT id FROM mail_warteschlange
                              WHERE zustand = \'offen\' AND naechster_versuch <= UTC_TIMESTAMP()
                              ORDER BY naechster_versuch LIMIT ' . MAIL_JE_LAUF);
        $st->execute();
        $ids = $st->fetchAll(PDO::FETCH_COLUMN);
    } catch (Throwable $ex) {
        /* Tabelle fehlt — Migration steht aus. Kein Grund fuer einen Fehler. */
        return ['zustand' => $zustand, 'erledigt' => 0, 'fertig' => true];
    }

    foreach ($ids as $id) {
        /* Vor JEDEM Versuch, nicht nur am Anfang: Der vorige kann die Zeit
         * schon aufgebraucht haben.
         *
         * DER VERSUCH BEKOMMT DIE RESTZEIT, nicht die vollen 5 s — sonst
         * liefe der Job am Huckepack-Weg (3,0 s fuer alle Jobs) nie an. Ein
         * halber Sicherheitsabstand bleibt fuer das Schreiben des Zustands. */
        $rest = $zeitLinks() - 0.5;
        if ($rest < MAIL_MINDEST_S) { break; }
        mail_zeile_versuchen((int)$id, $rest);
        $erledigt++;
    }
    return ['zustand' => $zustand, 'erledigt' => $erledigt,
            'fertig'  => $erledigt >= count($ids)];
}

/**
 * DIE LAGE DER WARTESCHLANGE — fuer die eine Zeile auf der Statusseite.
 *
 * KEINE EIGENE SEITE UND KEIN KNOPF, und das ist eine Entscheidung:
 * Eine Liste ist eine neue Darstellung und braucht nach
 * `CLAUDE.md` 5 eine Freigabe mit Mockup. Was eine BetreiberIn hier braucht,
 * ist zudem keine Liste, sondern eine Antwort auf eine Frage — „ist etwas
 * liegengeblieben?" —, und die passt in eine Zeile. Den vollen Bereich mit
 * Reitern hat das Protokoll (Reiter E-Mail).
 *
 * DIE ADRESSEN STEHEN IN DER ZEILE, hoechstens drei. „2 unzustellbar" ohne
 * Adresse ist eine Aussage, mit der niemand etwas anfangen kann — und der
 * Grund, aus dem die Adresse beim Endzustand `unzustellbar`
 * ueberhaupt stehen bleibt.
 *
 * @return array{offen:int, unzustellbar:int, zuspaet:int, adressen:string[],
 *               grund:?string}|null  `null` = die Tabelle gibt es nicht
 */
function mail_lage(): ?array
{
    try {
        $pdo = db();
        $z = $pdo->query("SELECT
                 SUM(zustand = 'offen')        AS offen,
                 SUM(zustand = 'unzustellbar') AS unzustellbar,
                 SUM(zustand = 'zu_spaet')     AS zuspaet
               FROM mail_warteschlange")->fetch(PDO::FETCH_ASSOC);
        $st = $pdo->query("SELECT empfaenger, fehler FROM mail_warteschlange
                            WHERE zustand = 'unzustellbar' AND empfaenger IS NOT NULL
                         ORDER BY beendet DESC LIMIT 3");
        $adressen = []; $grund = null;
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $adressen[] = (string)$r['empfaenger'];
            if ($grund === null) { $grund = (string)$r['fehler']; }
        }
        return ['offen'        => (int)($z['offen'] ?? 0),
                'unzustellbar' => (int)($z['unzustellbar'] ?? 0),
                'zuspaet'      => (int)($z['zuspaet'] ?? 0),
                'adressen'     => $adressen,
                'grund'        => $grund];
    } catch (Throwable $ex) {
        return null;
    }
}

/** Wie viele Zeilen warten noch? Fuer die Rueckstandsanzeige. */
function mail_rueckstand(PDO $pdo, array $zustand): ?int
{
    try {
        return (int)$pdo->query('SELECT COUNT(*) FROM mail_warteschlange
                                  WHERE zustand = \'offen\'')->fetchColumn();
    } catch (Throwable $ex) {
        return null;
    }
}

/**
 * Alle Zeilen einer Adresse entfernen — beim Loeschen eines Kontos.
 *
 * DIE TABELLE HAENGT AN KEINEM FREMDSCHLUESSEL, und zwar aus demselben Grund
 * wie die Spuren und die Sperrvermerke: Nicht jede Nachricht gehoert zu einem
 * Konto (`speicher_kontingent` und `backup_grenze` gehen an alle
 * Verwaltungsadressen, `adresswechsel` an eine Adresse, die danach keinem
 * Konto mehr gehoert). Deshalb steht sie in derselben Handlaufliste wie
 * jene — wer ein Konto loescht, ruft das hier mit auf. Sonst ueberlebte die
 * Adresse ihr Konto, in der Datenbank und in jeder Komplettsicherung.
 */
function mail_konto_entfernen(PDO $pdo, string $empfaenger): int
{
    if ($empfaenger === '') { return 0; }
    try {
        $st = $pdo->prepare('DELETE FROM mail_warteschlange WHERE empfaenger = ?');
        $st->execute([$empfaenger]);
        return $st->rowCount();
    } catch (Throwable $ex) {
        return 0;
    }
}
