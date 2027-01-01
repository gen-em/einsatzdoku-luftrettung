<?php
declare(strict_types=1);
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/mail_lib.php';
require_once __DIR__ . '/smtp.php';
/* AUCH DER SUPPORT BETRITT DIESE SEITE: Er sieht die
 * Konten der Rolle `user` und nichts sonst, und er legt nichts an und sichert
 * nichts — beide Handlungen fragen `ist_admin()` vor dem Token. */
require_support();
$nurSupport = ist_support();
require_once __DIR__ . '/adminbackup_lib.php';
require_once __DIR__ . '/format_lib.php';   // zahl_text(), datum_text()
require_once __DIR__ . '/konto_lib.php';    // konto_anzeigestatus()
require_once __DIR__ . '/demo_lib.php';     // demo_id()

/**
 * NUTZERINNEN — die Liste, ausgelegt auf mehrere hundert Konten.
 *
 * Eine ungefilterte Tabelle ueber ALLE Konten geht bei dreissig Konten; bei
 * dreihundert ist es eine Seite, die man durchscrollt, um eine Zeile zu
 * suchen.
 *
 * Deshalb: vier Statuskacheln, eine Suche nach Name oder Adresse,
 * Filterplaketten mit Zahl, acht Spalten, FUENFZIG Konten je Seite mit
 * Seitenwechsel — und eine Sammelleiste, deren Auswahl ueber die Seiten
 * hinweg gilt. Das Anlegen steht als „+ Anlegen" im Kartenkopf und oeffnet
 * einen Dialog; das LOESCHEN eines Kontos steht nur auf der Kontoseite,
 * wo die Entscheidung ueber die Backups mit dazugehoert.
 *
 * WO DIE ARBEIT LIEGT, UND WARUM SIE DORT VERTRETBAR IST.
 *
 * Der Backup-Stand eines Kontos steht NICHT in der Datenbank, sondern im
 * Dateisystem. Drei Fragen der Seite haengen daran: die beiden roten Kacheln,
 * zwei der Filter und die Spalte „Backup". Ihn je Zeile zu holen
 * hiesse bei 300 Konten 300 Verzeichnisdurchlaeufe.
 *
 * Stattdessen: EIN Durchlauf der Ablagewurzel (edbak_staende(), je Ordner eine
 * kleine JSON-Datei) und EINE Abfrage ueber die Konten. Gemessen an 304 Konten:
 * 3,2 ms fuer die Ablage, 3,3 ms fuer die Abfrage, 3,2 ms fuers Werten.
 *
 * Gesucht, gefiltert und sortiert wird danach IM SPEICHER, nicht in SQL. Der
 * Grund ist nicht Bequemlichkeit: Zwei der Filter und eine der
 * Sortierungen kennen kein SQL, weil ihre Angabe im Dateisystem liegt. Eine
 * halbe Filterung in SQL und eine halbe in PHP waere zwei Wege fuer dieselbe
 * Frage — und der zweite haette die falschen Zahlen. Was der Browser bekommt,
 * sind in jedem Fall hoechstens fuenfzig Zeilen.
 *
 * Die Grenze davon: Bei einigen tausend
 * Konten kippt das Verhaeltnis, und dann braucht der Backup-Stand eine
 * Spalte in der Datenbank statt eines Verzeichnisdurchlaufs.
 */

const KONTEN_JE_SEITE = 50;

/**
 * Zeitbudget einer Sammelaktion in Sekunden.
 *
 * KEINE ZAHL VON KONTEN, SONDERN EINE ZEIT. Ein Backup liest den ganzen
 * Bestand eines Kontos und schreibt eine Datei; gemessen an einem Konto mit
 * 82 Einsaetzen sind das 222 ms, an einem leeren 7 ms. Eine feste Obergrenze
 * von n Konten waere deshalb entweder fuer kleine Bestaende unnoetig streng
 * oder fuer grosse zu grosszuegig — und eine Grenze von genau einer Seite
 * machte die Auswahl UEBER Seiten hinweg gegenstandslos, die diese Liste
 * ausdruecklich zusagt.
 *
 * Zwanzig Sekunden liegen unter der `max_execution_time`, die geteilter
 * Webspace ueblicherweise setzt (30 bis 60 s). Was in dieser Zeit nicht
 * fertig wird, bleibt AUSGEWAEHLT und wird beim naechsten Klick erledigt —
 * die Seite sagt, wie viele das sind. Jedes einzelne Backup ist fuer sich
 * abgeschlossen; ein Halt zwischen zweien hinterlaesst nichts Halbes.
 */
const KONTEN_SAMMELBUDGET = 20.0;

/* DIE NAMEN TRAGEN IHREN ORT. `const FILTER` gibt es in suche.php
 * bereits — dort ist es der Katalog der Suchfilter. Zwei Seiten, zwei
 * Anfragen: heute stossen sie nicht zusammen. Aber eine Konstante auf
 * Dateiebene ist eine GLOBALE Konstante, und der Tag, an dem beide Seiten
 * eine gemeinsame Datei einbinden, ist der Tag mit dem Fatal. Dasselbe gilt
 * fuer die Funktionen weiter unten: `weg()` waere ein Name, den man ein
 * zweites Mal vergibt, ohne nachzusehen. */

/** Die Filter — Schluessel, Beschriftung und die Regel dazu. */
const KONTEN_FILTER = [
    'alle'        => 'Alle',
    'admins'      => 'Admins',
    /* WORTGLEICH MIT DEN KENNZAHLEN, die auf sie zeigen — nicht vier Namen
     * fuer zwei Filter. Und „Backup" allein waere zweideutig: Gemeint ist das
     * Paket der VERWALTUNG, nicht das,
     * was eine NutzerIn sich selbst herunterlaedt. */
    'ueberfaellig'=> 'Konto-Backup überfällig',
    'nie'         => 'nie Konto-Backup',
    'ohne-geraet' => 'Ohne Gerät',
    /* Ohne diesen Filter fuehrte die Sammelmail
     * „Registrierungen warten“ auf eine Liste, in der die Wartenden zwischen
     * allen anderen stehen und an nichts zu erkennen sind. */
    'wartet'      => 'Wartet auf Freischaltung',
    'eingeladen'  => 'Eingeladen',
    'gesperrt'    => 'Gesperrt',
];

/** Die sortierbaren Spalten — Schluessel und Beschriftung des Kopfes. */
const KONTEN_SPALTEN = [
    'konto'      => 'Konto',
    'status'     => 'Status',
    'rolle'      => 'Rolle',
    'seit'       => 'Seit',
    'angemeldet' => 'Zuletzt angemeldet',
    'geraete'    => 'Geräte',
    'sicherung'  => 'Konto-Backup',
];

$notice = null; $error = null; $setzLink = null;
$auswahlVerbraucht = false; $auswahlRest = '';

/* EIN WERT AUS DER ADRESSE: `get_text()` (`eingabe_lib.php`, Nr. 355). Bis
 * Web 23.6.4 stand hier dieselbe Huelle als `get_text()`. */

/* UMLEITEN NACH DEM POST. Was ein Konto anlegt
 * oder sichert, endet mit `flash_setzen()` und einer Umleitung auf dieselbe
 * Ansicht — `konten_weg()` behaelt Suche, Filter, Sortierung und Seite. Sonst
 * wiederholt Neuladen die Handlung. Ein Eingabefehler bleibt auf der Seite;
 * ebenso die Anlage mit Setz-Link: Der Link ist ein Geheimnis und gehoert
 * nicht in die Sitzungsdatei. */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post_text('action');
    handlung_erlaubt($action);   // der Support hat hier keine (Rolle vor Token)
    /* EIN KONTO MIT RECHTEN NUR MIT FRISCHEM CODE (seit Web 24.12.0, KA-03,
     * F-KA-03). Der Rollenwechsel eines bestehenden Kontos verlangt ihn seit
     * P5c; das gleichwertige Anlegen war der Nachbarweg, ueber den eine
     * uebernommene Sitzung sich ein dauerhaftes Konto mit Rechten
     * verschaffen konnte. Ein Konto der Rolle `user` braucht ihn nicht. Vor
     * dem Formular-Token, wie in `admin_user.php`. */
    if ($action === 'user_add' && rolle_darf_support(post_text('role', 'user'))) {
        zweitfaktor_frisch_verlangen('konto_mit_rechten');
    }
    csrf_check();

    /* ---- NutzerIn anlegen --------------------------------------
     *
     * DREI FALLEN, ALLE AN DERSELBEN STELLE:
     *
     *  1. DUBLETTE. Bei vorhandener Adresse wirft die Datenbank eine
     *     Ausnahme — ungefangen saehe der Admin eine weisse Seite oder einen
     *     Serverfehler statt einer Auskunft.
     *
     *  2. HALBER ZUSTAND. Entstuenden Konto und Setz-Token in zwei getrennten
     *     Anweisungen und scheiterte die zweite, bliebe ein Konto ohne jeden
     *     Weg zu einem Passwort zurueck — anmelden unmoeglich, und "Passwort
     *     vergessen" heilte es zwar, aber niemand wuesste davon.
     *
     *  3. VERWORFENER RUECKGABEWERT. Die Zustellung liefert ein Ergebnis;
     *     ignoriert, hiesse es in jedem Fall "Setz-Link per E-Mail
     *     verschickt". Bei einem Fehlschlag existierte das Konto,
     *     ein gueltiger Token laege in der Datenbank — nur haette niemand den
     *     Link, und es sagte auch niemand etwas.
     *
     * Der Versand liegt bewusst NACH dem Commit und wird NICHT ueber
     * antwort_abschliessen() entkoppelt: Hier soll das Ergebnis ja gerade
     * angezeigt werden. Eine messbare Antwortzeit ist an dieser Stelle
     * unbedenklich — die Seite ist nur fuer Admins erreichbar und beantwortet
     * keine Frage, die man nicht ohnehin stellen darf.
     */
    if ($action === 'user_add') {
        $email = email_pruefen(post_text('email'));
        /* ROLLE AUS DEM FORMULAR — UND ZWEIMAL GEPRUEFT.
         *
         * rolle_normieren() faengt alles ab, was nicht im Katalog steht; die
         * zweite Pruefung faengt den Fall, der davon nicht erfasst wird: Ein
         * Admin schickt 'betreiberin', obwohl das Auswahlfeld ihm die Option
         * gar nicht angeboten hat. Die Oberflaeche blendet sie aus, aber ein
         * ausgeblendetes Feld ist keine Pruefung — ein POST von Hand kennt
         * das Feld trotzdem. Wer nicht selbst BetreiberIn ist, kann keine
         * anlegen; das Konto entsteht dann als Admin. */
        $role  = rolle_normieren(post_text('role', 'user'));
        if (rolle_ist_betreiberin($role) && !ist_betreiberin()) { $role = 'admin'; }
        $name  = trim(post_text('name'));

        if ($email === null) {
            $error = 'Ungültige E-Mail-Adresse (höchstens 190 Zeichen).';
        } else {
            // Vorab pruefen: Das ergibt die verstaendliche Meldung. Die
            // Ausnahme unten faengt trotzdem — zwischen Pruefung und Einfuegung
            // kann ein zweiter Vorgang dieselbe Adresse anlegen.
            $vorh = db()->prepare('SELECT id FROM users WHERE email = ?');
            $vorh->execute([$email]);
            if ($vorh->fetch()) {
                $error = 'Es gibt bereits ein Konto mit dieser E-Mail-Adresse.';
            } else {
                /* EINE STELLE FUER VIER.
                 *
                 * Konto, Kontokennung und Setz-Token entstehen in
                 * `konto_anlegen()`, in einer Transaktionsklammer — wie
                 * in `install.php` —, und die Laufzeit kommt aus
                 * `TOKEN_EINLADUNG_S` statt aus einem SQL-Literal.
                 *
                 * Die Kontokennung entsteht BEI DER ANLAGE und
                 * nicht spaeter: Sie ist ab dann unveraenderlich und
                 * der Ordnername des Admin-Backups; ein Konto ohne sie waere
                 * eines, das sich nicht sichern laesst. */
                require_once __DIR__ . '/konto_lib.php';
                try {
                    $angelegtes = konto_anlegen($email, $name, $role, 'einladung');
                    $uid   = $angelegtes['id'];
                    $token = $angelegtes['token'];
                    $angelegt = true;
                } catch (PDOException $ex) {
                    $angelegt = false;
                    if (ist_dublettenfehler($ex)) {
                        $error = 'Es gibt bereits ein Konto mit dieser E-Mail-Adresse.';
                    } else {
                        system_melden('user_add', 'Zugang nicht angelegt', $ex);
                        $error = 'Der Zugang konnte nicht angelegt werden. '
                               . 'Es wurde nichts gespeichert.';
                    }
                }

                if ($angelegt && rolle_darf_support($role)) {
                    /* JEDE BETREIBERIN ERFAEHRT VON EINEM NEUEN KONTO MIT
                     * RECHTEN (KA-03) — ohne Adressen im Text, wie der
                     * Widerspruch gegen einen Adresswechsel. Wer es nicht
                     * selbst angelegt hat, sieht hier zuerst davon. */
                    foreach (mail_betreiberinnen() as $an) {
                        mail_einreihen('konto_mit_rechten', $an, [
                            'kern' => 'in der Verwaltung wurde ein neues Konto mit der Rolle „'
                                    . rolle_text($role) . "“ angelegt (Konto Nr. " . $uid . ").\n\n"
                                    . "Wer es angelegt hat, steht im Protokoll (Reiter Verwaltung).\n"
                                    . 'War das nicht beabsichtigt, das Konto sperren oder löschen.',
                            'link' => app_url('/admin_user.php?id=' . $uid)]);
                    }
                }
                if ($angelegt) {
                    $link = app_url('/pw_handling.php?token=' . $token);
                    /* DREI ZUSTAENDE, UND `wartet` GEHOERT AUF DIE SEITE DES SCHEITERNS.
                     *
                     * `wartet` heisst nicht „liegt in der Warteschlange und
                     * geht gleich hinaus", sondern dass der ERSTE VERSUCH
                     * GESCHEITERT IST (`mail_zeile_versuchen()` gibt nur dann
                     * false zurueck) — genau das sagt die Statusseite auch,
                     * wortgleich.
                     *
                     * Den Link dann zu verbergen, waere eine Sackgasse: Auf
                     * einer Installation mit eingetragenem, aber unerreichbarem
                     * SMTP-Server (falsches Passwort, gesperrter Port,
                     * abgelaufenes Zertifikat) kaeme die Einladung nie an, und
                     * der Link waere nirgends mehr zu bekommen. Das Konto
                     * bliebe unbenutzbar. Auch `kreislauf.py` liest den Link
                     * aus dieser Antwort, denn die lokale Installation hat
                     * keinen erreichbaren Mailserver.
                     *
                     * Nur `zugestellt` heisst „die Mail ist raus". */
                    $zustellung = mail_einreihen('einladung', $email, ['link' => $link]);
                    if ($zustellung === MAIL_ZUGESTELLT) {
                        flash_setzen('notice', 'Konto angelegt — Setz-Link per E-Mail verschickt.');
                        header('Location: ' . konten_weg());
                        exit;
                    } elseif ($zustellung === MAIL_WARTET) {
                        $notice = 'Konto angelegt — die E-Mail ist beim ersten Versuch '
                                . 'NICHT hinausgegangen und steht in der Warteschlange. '
                                . 'Sie wird erneut versucht; bis dahin ist der Link unten '
                                . 'der sichere Weg.';
                        $setzLink = $link;
                    } else {
                        // Das Konto steht, nur die Mail kam nicht weg. Den Link
                        // hier zeigen ist der einzige Weg, der die Person noch
                        // erreicht; sonst bliebe ein unbrauchbares Konto stehen.
                        $notice = 'Konto angelegt — die E-Mail konnte NICHT verschickt werden.'
                                . mail_reserviert_satz($email);
                        $setzLink = $link;
                    }
                }
            }
        }
    }

    /* ---- Auswahl sichern (Sammelleiste) ----------------------------------
     *
     * Die Auswahl kommt als EIN Feld mit kommagetrennten Kennungen, nicht als
     * `auswahl[]`: Sie gilt ueber alle Seiten, und die Kaestchen der uebrigen
     * Seiten stehen gar nicht im Formular. Das Skript unten fuehrt die Liste.
     */
    if ($action === 'sichern_auswahl') {
        $ids = array_values(array_unique(array_filter(array_map(
            'intval', explode(',', post_text('auswahl'))),
            static fn(int $i) => $i > 0)));
        if (!$ids) {
            $error = 'Es war kein Konto ausgewählt.';
        } else {
            $t0 = microtime(true);
            $gut = 0; $schlecht = []; $rest = [];
            foreach ($ids as $n => $id) {
                /* Vor jedem WEITEREN Backup pruefen, nicht nach dem
                 * letzten: So bricht die Reihe zwischen zwei Backups ab
                 * und nie mitten in einem. Das erste laeuft immer — sonst
                 * koennte eine Anfrage gar nichts tun und trotzdem melden,
                 * sie sei fertig. */
                if ($n > 0 && microtime(true) - $t0 > KONTEN_SAMMELBUDGET) {
                    $rest = array_slice($ids, $n);
                    break;
                }
                [$ok, $grund, ] = edbak_sicherung_erzeugen($id);
                if ($ok) { $gut++; } else { $schlecht[] = $grund; }
            }
            $notice = $gut . ' ' . ($gut === 1 ? 'Konto-Backup' : 'Konto-Backups')
                    . ' erzeugt.';
            if ($rest) {
                $notice .= ' ' . count($rest) . ' ' . (count($rest) === 1 ? 'Konto ist' : 'Konten sind')
                         . ' noch ausgewählt — die Zeit für eine Anfrage reicht nicht für alle '
                         . 'auf einmal. Noch einmal auf „Auswahl sichern" klicken macht weiter.';
            }
            /* DIE ERLEDIGTEN SIND AUS DER AUSWAHL RAUS. Bliebe sie unveraendert,
             * sagte die Sammelleiste danach weiter „50 ausgewählt", und der
             * naechste Klick sicherte dieselben Konten noch einmal, ohne dass
             * jemand das gemeint haette. Das Skript unten setzt sie auf den
             * Rest — bei vollstaendiger Erledigung also auf leer. */
            $auswahlVerbraucht = true;
            $auswahlRest = implode(',', $rest);
            if ($schlecht) {
                /* Gleichlautende Gruende zusammenfassen: Bei vielen Konten
                 * stuende derselbe Satz sonst dutzendfach untereinander und
                 * verdeckte den einen, der anders lautet. */
                $error = 'Nicht erzeugt: ' . implode(' · ', array_unique($schlecht));
            }
            /* Zahl, Gruende und Restauswahl reisen ueber die Sitzung mit
             * — die Restauswahl setzt das Skript unten wie bisher. */
            flash_setzen('notice', $notice, '',
                         ['fehler' => $error, 'auswahl_rest' => $auswahlRest]);
            header('Location: ' . konten_weg());
            exit;
        }
    }
}

// Meldung, Gruende und Restauswahl aus der Umleitung uebernehmen
$flash = flash_holen();
if ($flash !== null) {
    if ($flash['ton'] === 'error') { $error = $flash['text']; }
    else                           { $notice = $flash['text']; }
    if (is_string($flash['daten']['fehler'] ?? null)) { $error = $flash['daten']['fehler']; }
    if (is_string($flash['daten']['auswahl_rest'] ?? null)) {
        $auswahlVerbraucht = true;
        $auswahlRest = $flash['daten']['auswahl_rest'];
    }
}

/* ---- Bestand einmal lesen ------------------------------------------------
 *
 * Eine Abfrage, ein Verzeichnisdurchlauf. Die Geraetezahl kommt als JOIN und
 * nicht als Unterabfrage je Zeile — sonst waeren es so viele Abfragen wie
 * Konten. `manual-%` bleibt draussen: Das ist der Platzhalter fuer von Hand
 * nachgetragene Einsaetze, kein Geraet.
 *
 * Die GROUP-BY-Liste nennt alle nicht aggregierten Spalten ausdruecklich.
 * MariaDB liesse `GROUP BY u.id` zu, MySQL mit ONLY_FULL_GROUP_BY nicht in
 * jeder Fassung — und eine Abfrage, die auf der einen Datenbank laeuft und
 * auf der anderen abbricht, faellt erst beim Umzug auf.
 */
$alle = db()->query(
    'SELECT u.id, u.email, u.name, u.role, u.created_at, u.last_login, u.account_key,
            u.status, u.bestaetigt_am, (u.password_hash IS NOT NULL) AS pw_da,
            COUNT(d.id) AS geraete
       FROM users u
       LEFT JOIN devices d ON d.user_id = u.id AND ' . geraete_echt_sql('d') . '
      ' . ($nurSupport ? 'WHERE ' . rollen_ohne_rechte_sql('u') : '') . '
      GROUP BY u.id, u.email, u.name, u.role, u.created_at, u.last_login, u.account_key,
               u.status, u.bestaetigt_am, u.password_hash'
)->fetchAll();

$staende = edbak_staende();
$demoId  = demo_id();
foreach ($alle as &$k) {
    $k['geraete'] = (int)$k['geraete'];
    /* Das Demo-Konto wird nicht gesichert und traegt deshalb einen eigenen
     * Stand, den weder Kachel noch Filter zaehlt. */
    $k['stand'] = (int)$k['id'] === $demoId
        ? ['stand' => 'demo', 'letzte' => null, 'tage' => null]
        : edbak_stand_aus_karte($k['account_key'], $staende);
    $k['status'] = konto_anzeigestatus($k['status'] ?? null, (bool)$k['pw_da']);
}
unset($k);

/* ---- Die Kacheln zaehlen den GANZEN Bestand ------------------------------
 *
 * Sie stehen ueber der Suche und sagen, wie es um die Installation steht —
 * nicht, wie es um das aussieht, was gerade im Suchfeld steht. Die Zahlen an
 * den Filterplaketten dagegen beziehen sich auf die laufende Suche: Sie
 * beantworten „was bringt mir dieser Filter jetzt?".
 *
 * SIE STEHEN STATT EINER BACKUP-ERINNERUNG. Ein Hinweis gehoert HIER hin
 * und nicht nur auf die Backup-Seite, weil ein Hinweis auf einer Seite, die
 * man erst oeffnet, wenn man ohnehin sichern will, niemandem etwas meldet.
 *
 * edbak_erinnerung() taugt dafuer nicht: Es liest EINE Marke, wann zuletzt
 * IRGENDEIN Konto gesichert wurde. Wer ein Konto taeglich sichert und
 * dreihundert nie, bekaeme damit „alles in Ordnung" gemeldet. Die beiden
 * rechten Kacheln zaehlen dagegen Konten — und sie fuehren mit einem Klick
 * in genau die Liste, um die es geht. Die Marke traegt die Regelseite
 * (admin_sicherungen.php).
 */
$gesamt = [
    'konten'       => count($alle),
    'admins'       => 0,
    'ueberfaellig' => 0,
    'nie'          => 0,
];
foreach ($alle as $k) {
    /* „Admins" zaehlt JEDES Konto mit Verwaltungsrechten, also auch die
     * BetreiberInnen. Die Kennzahl beantwortet die Frage „wie viele
     * koennen hier verwalten?" — und darauf ist eine BetreiberIn ein Ja.
     * Wer wissen will, wer betreibt, sieht die Rollenspalte: Sie nennt drei
     * Werte, die Kennzahl fasst zwei davon zusammen. */
    if (rolle_darf_verwalten($k['role'])) { $gesamt['admins']++; }
    if ($k['stand']['stand'] === 'ueberfaellig') { $gesamt['ueberfaellig']++; }
    if ($k['stand']['stand'] === 'nie') { $gesamt['nie']++; }
}

/* ---- Suche --------------------------------------------------------------- */
$q = trim(get_text('q'));
$gesucht = $alle;
if ($q !== '') {
    /* mb_stripos, nicht stripos: Namen tragen Umlaute, und `stripos` kennt
     * bei UTF-8 kein Ö als Grossbuchstaben von ö. */
    $gesucht = array_values(array_filter($alle, static function (array $k) use ($q): bool {
        return mb_stripos((string)$k['email'], $q) !== false
            || mb_stripos((string)($k['name'] ?? ''), $q) !== false;
    }));
}

/**
 * Die Statusplakette eines Kontos — leer bei `aktiv`.
 *
 * `aktiv` bekommt keine: Der Normalfall braucht kein Etikett, und eine
 * Plakette an jeder Zeile traegt keine Auskunft mehr. Die Tabelle schreibt
 * dort das blosse Wort, damit die Spalte nie leer ist.
 */
function konto_status_plakette(string $status): string
{
    if ($status === 'aktiv') { return ''; }
    [$text, $ton] = KONTO_STATUS_ANZEIGE[$status];
    return ui_plakette($text, ['ton' => $ton]);
}

/** Trifft ein Konto den Filter? Die eine Stelle, an der die Regeln stehen. */
function konten_trifft(array $k, string $f): bool
{
    return match ($f) {
        'admins'       => rolle_darf_verwalten($k['role']),
        'ueberfaellig' => $k['stand']['stand'] === 'ueberfaellig',
        'nie'          => $k['stand']['stand'] === 'nie',
        'ohne-geraet'  => $k['geraete'] === 0,
        'wartet', 'eingeladen', 'gesperrt' => $k['status'] === $f,
        default        => true,
    };
}

$zahlen = [];
foreach (array_keys(KONTEN_FILTER) as $f) {
    $zahlen[$f] = count(array_filter($gesucht, static fn($k) => konten_trifft($k, $f)));
}

$filter = get_text('f', 'alle');
if (!isset(KONTEN_FILTER[$filter])) { $filter = 'alle'; }
$gefiltert = array_values(array_filter($gesucht,
    static fn($k) => konten_trifft($k, $filter)));

/* ---- Sortieren -----------------------------------------------------------
 *
 * Serverseitig, nicht im Browser: Bei fuenfzig Zeilen je Seite waere eine
 * Sortierung im Browser eine Sortierung der SEITE — sie schoebe die Zeilen
 * innerhalb der ersten fuenfzig um und liesse die uebrigen 250 unberuehrt.
 * Das sieht aus wie eine Sortierung und ist keine.
 */
$sort = get_text('sort', 'konto');
if (!isset(KONTEN_SPALTEN[$sort])) { $sort = 'konto'; }
$ab = get_text('dir', 'auf') === 'ab';

/**
 * Ein Name wird zu einem Sortierschluessel.
 *
 * OHNE DAS STEHT „Özdemir" HINTER „Zeller". `mb_strtolower` macht aus Ö ein ö,
 * und ö liegt in der Byte-Reihenfolge hinter z — in einer Namensliste heisst
 * das: Wer einen Namen mit Umlaut sucht, findet ihn am Ende, nach allem
 * anderen. Gemessen am Pruefbestand: „Ömer Sommer" stand vor der Aenderung an
 * erster Stelle der absteigenden Sortierung.
 *
 * Die deutsche Lesart (ae/oe/ue/ss) ist dieselbe wie in `slug()`
 * (assets/export.js) — eine Regel im Haus, nicht zwei. Uebrige Akzente gehen
 * auf den Grundbuchstaben zurueck.
 *
 * KEIN `Collator` (intl): Die Erweiterung ist auf geteiltem Webspace nicht
 * verlaesslich da, und eine Sortierung, die je nach Installation anders
 * ausfaellt, ist schlimmer als eine, die ueberall gleich naeherungsweise ist.
 */
function konten_sortschluessel(string $text): string
{
    $s = mb_strtolower($text, 'UTF-8');
    $s = strtr($s, ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss']);
    $s = strtr($s, [
        'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'å' => 'a', 'ā' => 'a',
        'ç' => 'c', 'ć' => 'c', 'č' => 'c',
        'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'ē' => 'e',
        'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i', 'ı' => 'i', 'ī' => 'i',
        'ğ' => 'g', 'ñ' => 'n', 'ń' => 'n',
        'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ø' => 'o', 'ō' => 'o',
        'ś' => 's', 'š' => 's', 'ş' => 's',
        'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ū' => 'u',
        'ý' => 'y', 'ÿ' => 'y', 'ź' => 'z', 'ż' => 'z', 'ž' => 'z', 'ł' => 'l',
    ]);
    /* Was danach noch als kombinierendes Zeichen uebrig ist (etwa das
     * nachgestellte Punkt-oben aus dem tuerkischen İ), faellt weg. */
    return (string)preg_replace('/\p{Mn}/u', '', $s);
}

/** Der Wert, nach dem eine Spalte sortiert. */
function konten_sortwert(array $k, string $sort): string
{
    return match ($sort) {
        /* Vier Stufen, absteigend nach Rechten: BetreiberIn, Admin,
         * Support, NutzerIn. Aufsteigend steht damit oben, wer am meisten
         * darf. Die Reihenfolge ist die von `ROLLEN`, rueckwaerts — aus dem
         * Katalog gelesen, damit eine fuenfte Rolle hier nicht vergessen wird.
         * */
        'rolle'      => (string)(count(ROLLEN) - 1
                        - (int)array_search(rolle_normieren($k['role']), array_keys(ROLLEN), true)),
        /* Aufsteigend zuerst, was Aufmerksamkeit braucht. */
        'status'     => (string)(int)array_search($k['status'],
                                                  array_keys(KONTO_STATUS_ANZEIGE), true),
        'seit'       => (string)($k['created_at'] ?? ''),
        /* Nie angemeldet sortiert ans ENDE der aufsteigenden Reihenfolge und
         * nicht an den Anfang: Ein leerer Wert ist kein frueher Zeitpunkt. */
        'angemeldet' => (string)($k['last_login'] ?? '9999'),
        'geraete'    => str_pad((string)$k['geraete'], 6, '0', STR_PAD_LEFT),
        /* Backup: die Zahl der Tage seit der letzten. Was nie gesichert
         * wurde oder keine Kennung hat, gilt als unendlich alt — aufsteigend
         * steht das Frischeste oben, absteigend das Dringlichste. */
        /* max(0, …): Ein Paket mit einem Zeitpunkt in der Zukunft ergaebe
         * negative Tage, und „-5" mit Nullen aufgefuellt („0000-5")
         * sortierte irgendwohin. Kommt nicht vor — kostet aber nichts. */
        'sicherung'  => str_pad((string)max(0, (int)($k['stand']['tage'] ?? 99999)), 6, '0', STR_PAD_LEFT),
        default      => konten_sortschluessel(($k['name'] ?? '') !== ''
                            ? (string)$k['name'] : (string)$k['email']),
    };
}
usort($gefiltert, static function (array $a, array $b) use ($sort, $ab): int {
    $r = konten_sortwert($a, $sort) <=> konten_sortwert($b, $sort);
    /* Zweiter Schluessel ist immer die Adresse: Ohne ihn stuenden gleiche
     * Werte (etwa „1 Gerät") in einer Reihenfolge, die sich von Aufruf zu
     * Aufruf aendern kann — und ein Seitenwechsel zeigte dann Zeilen doppelt
     * oder gar nicht. */
    if ($r === 0) { $r = strcmp((string)$a['email'], (string)$b['email']); }
    return $ab ? -$r : $r;
});

/* ---- Seite --------------------------------------------------------------- */
$treffer = count($gefiltert);
$seiten  = max(1, (int)ceil($treffer / KONTEN_JE_SEITE));
$seite   = max(1, min($seiten, (int)get_text('s', '1')));
$zeilen  = array_slice($gefiltert, ($seite - 1) * KONTEN_JE_SEITE, KONTEN_JE_SEITE);
$von     = $treffer === 0 ? 0 : ($seite - 1) * KONTEN_JE_SEITE + 1;
$bis     = min($treffer, $seite * KONTEN_JE_SEITE);

/** Eine Adresse dieser Seite mit geaenderten Parametern. */
function konten_weg(array $neu = []): string
{
    $p = array_merge([
        'q'    => get_text('q'),
        'f'    => get_text('f'),
        'sort' => get_text('sort'),
        'dir'  => get_text('dir'),
        's'    => get_text('s'),
    ], $neu);
    $p = array_filter($p, static fn($v) => (string)$v !== '');
    return 'admin_users.php' . ($p ? '?' . http_build_query($p) : '');
}

ui_seite_start(['titel' => 'NutzerInnen']);
?>

<?php ui_geruest_start(['aktiv' => 'einstellungen', 'leiste' => 'einstellungen', 'menue' => 'admin']); ?>

  <?php ui_titelzeile(['titel' => 'NutzerInnen']); ?>
  <?php /* NICHT „MIT KONTODATEN, GERÄTEN UND KONTO-BACKUPS" —
           der Support und das Demo-Konto haben keine Karte Konto-Backups.
           Welche Karten eine Kontoseite trägt, sagt
           das Handbuch. */ ?>
  <p class="seiten-erklaerung">Jedes Konto hat eine eigene Seite — ein Klick auf
     eine Zeile öffnet sie.</p>

  <?php ui_meldung($notice, $error, 'info', '  '); ?>

  <?php if ($setzLink !== null): ?>
    <?= ui_meldung_markup('warn',
        'Der Einladungslink konnte nicht per E-Mail zugestellt werden. Das Konto '
        . 'ist angelegt, der Link 24 Stunden gültig — bitte auf einem anderen Weg '
        . 'an die Person selbst weitergeben. Wer ihn hat, kann das Passwort des '
        . 'neuen Kontos setzen. Die Ursache findet die BetreiberIn im Protokoll unter System.') ?>
    <?php /* KLEINE STUFE MIT „KOPIEREN". Der Link
             ist über hundert Zeichen lang; in der grossen Stufe stand er
             gesperrt in Plakatgrösse über drei Zeilen — und ohne Knopf,
             obwohl er zum Weitergeben da ist. */ ?>
    <?= ui_codeblock_lang((string)$setzLink, 'Einladungslink') ?>
  <?php endif; ?>

  <?php /* ---- Die vier Statuskacheln ---------------------------------------
       Jede ist ein Weg in die Liste, die sie meint. Die beiden linken tragen
       keinen Ton — sie sind Bestandszahlen, keine Befunde. */ ?>
  <?php /* NULL IST KEIN BEFUND. Der Ton haengt an der Zahl, nicht an der
           Kachel: „0 Konto-Backup überfällig" in Warnorange behauptete ein
           Problem, wo gerade keines ist — und wer das ein paarmal gesehen
           hat, sieht die Farbe nicht mehr, wenn sie einmal etwas bedeutet.
           Bei 0 ist die Kachel eine gewoehnliche Bestandszahl.

           Die linke Kachel ist NICHT „aktiv": Sie zaehlt den Bestand, sie
           ist kein Filterzustand. Welcher Filter gilt, sagt die Plakettenreihe
           in der Karte darunter.

           JEDE KACHEL LOESCHT DIE SUCHE MIT. Sie nennt eine Zahl aus dem
           GANZEN Bestand — bliebe beim Klick ein Suchbegriff stehen, führte
           „7 Admins" auf eine Liste mit dreien, und die Kachel hätte gelogen.
           Die Filterplaketten darunter machen es umgekehrt richtig: Sie
           zählen innerhalb der Suche und behalten sie deshalb. */ ?>
  <?php /* DER SUPPORT SIEHT DREI KACHELN, NICHT VIER: Admins
           stehen nicht in seiner Liste, eine Kachel „Admins" zaehlte Konten,
           die er nicht oeffnen darf. Die Zahlen kommen aus derselben
           gefilterten Liste — „Konten" heisst bei ihm: Konten von
           NutzerInnen. */ ?>
  <div class="kennzahl-raster <?= $nurSupport ? 'kennzahl-raster-3' : 'kennzahl-raster-4' ?>">
    <?= ui_kennzahl(['wert' => zahl_text($gesamt['konten']),
                     'label' => 'Konten',
                     'href' => konten_weg(['f' => '', 'q' => '', 's' => ''])]) ?>
    <?php if (!$nurSupport): ?>
    <?= ui_kennzahl(['wert' => (string)$gesamt['admins'], 'label' => 'Admins',
                     'href' => konten_weg(['f' => 'admins', 'q' => '', 's' => ''])]) ?>
    <?php endif; ?>
    <?= ui_kennzahl(['wert' => (string)$gesamt['ueberfaellig'],
                     'label' => 'Konto-Backup überfällig',
                     'ton' => $gesamt['ueberfaellig'] > 0 ? 'orange' : '',
                     'href' => konten_weg(['f' => 'ueberfaellig', 'q' => '', 's' => ''])]) ?>
    <?= ui_kennzahl(['wert' => (string)$gesamt['nie'], 'label' => 'nie Konto-Backup',
                     'ton' => $gesamt['nie'] > 0 ? 'rot' : '',
                     'href' => konten_weg(['f' => 'nie', 'q' => '', 's' => ''])]) ?>
  </div>

  <?php ui_karte_start([
      'titel' => 'Konten', 'id' => 'k-konten',
      'zahl' => zahl_text($treffer),
      'aktion' => $nurSupport ? null
                : ['text' => 'Anlegen', 'symbol' => 'plus', 'art' => 'orange',
                   'href' => '#', 'attr' => 'data-dialog="dlg-anlegen"'],
  ]); ?>

    <?php /* ---- Suche und Filter ----------------------------------------
         Ein Baustein (`ui_listenkopf()`): Die
         Protokollseite ist der zweite Verbraucher. */
    $pillen = [];
    foreach (KONTEN_FILTER as $key => $text) {
        /* Der Support sieht nur Konten der Rolle `user` — ein Filter
         * „Admins" fuehrte ihn auf eine leere Liste. Die Filter
         * nach Konto-Backups bleiben: Sehen darf er den Stand. */
        if ($nurSupport && $key === 'admins') { continue; }
        $pillen[] = ['text' => $text, 'aktiv' => $filter === $key, 'zahl' => (int)$zahlen[$key],
                     'href' => konten_weg(['f' => $key === 'alle' ? '' : $key, 's' => '']),
                     /* „Alle" ist kein gesetzter Filter; die anderen nimmt
                      * das Kreuz ihrer Pille zurück (Filterknopf, E-OF-18). */
                     'vorgabe' => $key === 'alle',
                     'weg' => konten_weg(['f' => '', 's' => ''])];
    }
    ui_listenkopf([
        'form_id' => 'f-kontensuche',
        'suche' => ['name' => 'q', 'wert' => $q, 'label' => 'Name oder E-Mail suchen',
                    'platzhalter' => 'Name oder E-Mail'],
        'versteckt' => ['f' => $filter !== 'alle' ? $filter : '',
                        'sort' => $sort !== 'konto' ? $sort : '',
                        'dir' => $ab ? 'ab' : ''],
        'filter' => $pillen,
        'treffer' => ($q !== '' || $filter !== 'alle')
            ? zahl_text($treffer) . ' von ' . zahl_text($gesamt['konten']) : '',
    ]); ?>

    <?php if (!$zeilen): ?>
      <p class="feld-hinweis"><?= $q !== '' || $filter !== 'alle'
          ? 'Kein Konto passt zu Suche und Filter.'
          : 'Es gibt noch kein Konto.' ?></p>
    <?php else: ?>

    <?php /* ---- Ab 720 px die Tabelle ------------------------------------ */ ?>
    <div class="tabelle-scroll nur-ab-720">
      <table class="tabelle tabelle-konten">
        <thead><tr>
          <th class="wahl-spalte"><span class="nur-vorlesen">Auswahl</span></th>
          <?php foreach (KONTEN_SPALTEN as $key => $text):
            $istAktiv = $sort === $key;
            $neuAb = $istAktiv && !$ab; ?>
            <th class="sortable<?= $key === 'seit' ? ' seit-spalte' : '' ?>"
                <?= $istAktiv ? 'aria-sort="' . ($ab ? 'descending' : 'ascending') . '"' : '' ?>>
              <a href="<?= e(konten_weg(['sort' => $key === 'konto' ? '' : $key,
                                  'dir' => $neuAb ? 'ab' : '', 's' => ''])) ?>"><?= e($text) ?><?php
                if ($istAktiv): ?><span class="arrow"><?= ui_symbol('pfeil-hoch',
                    $ab ? 'symbol-oben' : '', $ab ? 'absteigend' : 'aufsteigend') ?></span><?php
                endif; ?></a>
            </th>
          <?php endforeach; ?>
        </tr></thead>
        <tbody>
        <?php foreach ($zeilen as $k):
          [$standText, $standTon] = edbak_stand_plakette($k['stand']);
          $ziel = 'admin_user.php?id=' . (int)$k['id']; ?>
          <tr class="clickable" data-ziel="<?= e($ziel) ?>">
            <td class="wahl-spalte"><?php if (!$nurSupport && $k['stand']['stand'] !== 'demo'): ?><input type="checkbox" data-kontowahl
                value="<?= (int)$k['id'] ?>"
                aria-label="<?= e((string)($k['name'] ?: $k['email'])) ?> auswählen"><?php endif; ?></td>
            <?php /* DER NAME IST DER VERWEIS (E-OF-53). Bis Web 24.5 stand
                     rechts eine Spalte „Öffnen" — bei 1024 px angeschnitten
                     (Nr. 342). Ein Verweis je Zeile, für die Tastatur; der
                     Vorlesetext sagt „Konto … öffnen". Ohne Namen trägt die
                     Adresse den Verweis und steht nicht zweimal da. */ ?>
            <td>
              <a class="konto-name" href="<?= e($ziel) ?>"><span class="nur-vorlesen">Konto </span><?=
                e((string)($k['name'] ?: $k['email'])) ?><span class="nur-vorlesen"> öffnen</span></a>
              <?php if ($k['name']): ?><span class="konto-mail"><?= e((string)$k['email']) ?></span><?php endif; ?>
            </td>
            <?php /* SECHS SPALTEN MITTIG. Status, Rolle, Seit,
                     Zuletzt angemeldet, Geraete und Backup stehen unter
                     mittigen Titeln — links stuende die Ueberschrift
                     ueber nichts. Keiner dieser Werte ist Flietext oder eine
                     Groesse zum Vergleichen; mittig stehen sie unter ihrem
                     Titel. KONTO bleibt linksbuendig: Name und Adresse sind
                     Text und werden gelesen, nicht verglichen. */ ?>
            <td class="mitte-spalte"><?= konto_status_plakette($k['status']) ?: 'aktiv' ?></td>
            <td class="mitte-spalte"><?= e(rolle_text($k['role'])) ?></td>
            <td class="mitte-spalte seit-spalte"><?= e($k['created_at'] ? datum_text($k['created_at']) : '—') ?></td>
            <td class="mitte-spalte"><?= e($k['last_login'] ? datum_text($k['last_login']) : '—') ?></td>
            <td class="mitte-spalte"><?= (int)$k['geraete'] ?></td>
            <td class="mitte-spalte"><?= ui_plakette($standText, ['ton' => $standTon]) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <?php /* ---- Unter 720 px die Zeilen ----------------------------------
         Dieselben Angaben, andere Form: Name und Adresse untereinander, der
         Stand als Plakette, das Kaestchen davor. Eine Tabelle mit neun
         Spalten auf 360 px waere dasselbe wie in der Einsatzliste:
         Sie gibt den wichtigen Spalten null Pixel und behaelt die Zahlen. */ ?>
    <div class="nur-unter-720">
      <?php foreach ($zeilen as $k):
        [$standText, $standTon] = edbak_stand_plakette($k['stand']);
        $klein = [rolle_text($k['role'])];
        $klein[] = (int)$k['geraete'] . ($k['geraete'] === 1 ? ' Gerät' : ' Geräte');
        $klein[] = 'zuletzt ' . ($k['last_login'] ? datum_text($k['last_login']) : '—');
        ui_zeile([
          'vorn'  => $nurSupport || $k['stand']['stand'] === 'demo' ? '' : '<input type="checkbox" data-kontowahl value="' . (int)$k['id']
                   . '" aria-label="' . e((string)($k['name'] ?: $k['email'])) . ' auswählen">',
          'text'  => (string)($k['name'] ?: $k['email']),
          'klein' => ($k['name'] ? $k['email'] . ' · ' : '') . implode(' · ', $klein),
          'href'  => 'admin_user.php?id=' . (int)$k['id'],
          'plaketten' => konto_status_plakette($k['status'])
                       . ui_plakette($standText, ['ton' => $standTon]),
        ]);
      endforeach; ?>
    </div>

    <?php /* ---- Fuss: Zaehlung und Seitenwechsel -------------------------- */
    ui_listenfuss(['zahl' => 'Konten ' . $von . '–' . $bis . ' von ' . zahl_text($treffer),
                   'seite' => $seite, 'seiten' => $seiten,
                   'weg' => static fn(int $n): string
                       => konten_weg(['s' => $n === 1 ? '' : (string)$n])]); ?>
    <?php endif; ?>

  <?php ui_karte_ende(); ?>

  <?php /* ---- Sammelleiste: gilt ueber alle Seiten ----------------------- */ ?>
  <?php if (!$nurSupport): ?>
  <form method="post" id="f-auswahl" hidden>
    <?= csrf_field() ?><input type="hidden" name="action" value="sichern_auswahl">
    <input type="hidden" name="auswahl" id="auswahlfeld" value="">
  </form>
  <?php ui_speichern_leiste([
      'id' => 'sammelleiste', 'kein_haken' => true, 'form' => 'f-auswahl',
      'text' => 'Auswahl sichern', 'symbol' => 'sicherung',
      'zahl' => 'auswahlzahl', 'hinweis' => '0 ausgewählt',
  ]); ?>
  <?php endif; ?>

<?php if (!$nurSupport): ?>
  <?php /* ---- Anlegen als Dialog (assets/dialog.js) ---------------------- */ ?>
  <dialog class="dialog" id="dlg-anlegen">
    <form method="post">
      <?= csrf_field() ?><input type="hidden" name="action" value="user_add">
      <div class="dialog-kopf"><h2>Konto anlegen</h2></div>
      <div class="dialog-inhalt">
        <p>Das Konto entsteht ohne Passwort; die Person bekommt einen Link, mit dem
           sie es selbst setzt. Der Link ist 24 Stunden gültig.</p>
        <?php ui_feld(['name' => 'email', 'label' => 'E-Mail (Anmeldung)', 'art' => 'email',
                       'pflicht' => true, 'attr' => 'placeholder="neue@example.invalid"']); ?>
        <div class="fld-reihe">
          <?php ui_feld(['name' => 'name', 'label' => 'Name',
                         'attr' => 'maxlength="120" placeholder="z. B. Vorname Nachname"',
                         'klein' => 'Kann später ergänzt werden.']); ?>
          <?php /* Die Option „BetreiberIn" sieht nur, wer selbst eine ist.
                   Geprueft wird sie oben im Schreibweg noch einmal —
                   das Ausblenden ist die Anzeige der Regel, nicht die
                   Regel. */ ?>
          <?php ui_feld(['name' => 'role', 'label' => 'Rolle', 'art' => 'select',
                         'optionen' => rollen_auswahl(),
                         'klein'    => ist_betreiberin()
                             ? 'BetreiberIn kann zusätzlich den Bereich Betrieb.'
                             : null]); ?>
        </div>
      </div>
      <div class="dialog-fuss">
        <?= ui_knopf(['text' => 'Abbrechen', 'art' => 'leise', 'typ' => 'button',
                      'attr' => ' data-dialog-zu']) ?>
        <?= ui_knopf(['text' => 'Anlegen', 'art' => 'primaer', 'symbol' => 'plus']) ?>
      </div>
    </form>
  </dialog>
  <?php endif; ?>

<?php ui_geruest_ende(); ?>
<script<?= kopf_nonce_attr() ?>>
  document.body.dataset.konto = <?= json_js((string)$userId) ?>;
<?php if ($auswahlVerbraucht): ?>
  document.body.dataset.auswahlRest = <?= json_js($auswahlRest) ?>;
<?php endif; ?>
</script>
<script<?= kopf_nonce_attr() ?>>
/* AUSWAHL UEBER SEITEN HINWEG (E-P3-41).
 *
 * Die Sammelleiste soll „n ausgewählt" auch dann noch sagen, wenn man auf
 * Seite 3 weitergeblättert hat. Die Kaestchen der uebrigen Seiten stehen aber
 * gar nicht im Markup — es sind hoechstens fuenfzig.
 *
 * Die Liste steht deshalb im sessionStorage und nicht in der Adresse: Eine
 * Adresse mit dreihundert Kennungen waere unbrauchbar lang und stuende im
 * Verlauf, im Protokoll des Servers und im Verweis auf die naechste Seite.
 * sessionStorage gilt fuer diesen Tab und endet mit ihm — genau die
 * Lebensdauer, die eine Auswahl hat.
 *
 * Beim Absenden wandert die Liste in ein verstecktes Feld; der Server
 * bekommt sie als eine kommagetrennte Zeichenkette.
 */
(function () {
  'use strict';
  /* DER SCHLUESSEL TRAEGT DIE KENNUNG DER ANGEMELDETEN PERSON. sessionStorage
     gilt fuer den TAB, nicht fuer die Anmeldung: Meldet sich in demselben Tab
     eine andere AdministratorIn an, saehe sie sonst die Auswahl ihrer
     Vorgaengerin — angehakte Kaestchen, die sie nie gesetzt hat, an einer
     Leiste, die zum Sichern einlaedt. Verschiedene Installationen trennt der
     Browser ohnehin: sessionStorage haengt am Ursprung. */
  var SCHLUESSEL = 'ed-konten-auswahl-' + document.body.dataset.konto;
  var leiste = document.getElementById('sammelleiste');
  var zahl   = document.getElementById('auswahlzahl');
  var feld   = document.getElementById('auswahlfeld');
  var kaesten = document.querySelectorAll('[data-kontowahl]');

  function lesen() {
    try {
      var roh = sessionStorage.getItem(SCHLUESSEL);
      return roh ? roh.split(',').filter(Boolean) : [];
    } catch (e) { return []; }
  }
  function schreiben(liste) {
    try { sessionStorage.setItem(SCHLUESSEL, liste.join(',')); } catch (e) { /* egal */ }
  }

  /* Nach einer ausgefuehrten Sammelaktion bleibt genau das ausgewaehlt, was
     die Anfrage nicht mehr geschafft hat — meistens nichts. */
  if (document.body.dataset.auswahlRest !== undefined) {
    try { sessionStorage.setItem(SCHLUESSEL, document.body.dataset.auswahlRest); }
    catch (e) { /* egal */ }
  }

  var auswahl = lesen();

  function zeichne() {
    var n = auswahl.length;
    if (zahl) { zahl.textContent = n === 1 ? '1 ausgewählt' : n + ' ausgewählt'; }
    if (feld) { feld.value = auswahl.join(','); }
    if (leiste) { leiste.hidden = n === 0; }
  }

  /* JEDES KONTO STEHT ZWEIMAL IM MARKUP: einmal als Tabellenzeile (ab 720 px)
     und einmal als Kachelzeile (darunter). Sichtbar ist immer nur eine — aber
     im DOM sind es zwei Kaestchen mit derselben Kennung. Wer nur das
     angeklickte nachfuehrt, hat nach einem Wechsel der Fensterbreite ein
     Kaestchen, das leer aussieht, obwohl das Konto ausgewaehlt ist. Also
     immer beide setzen. */
  function setzeAlle(wert, an) {
    kaesten.forEach(function (b) { if (b.value === wert) { b.checked = an; } });
  }

  kaesten.forEach(function (box) {
    if (auswahl.indexOf(box.value) >= 0) { box.checked = true; }
    box.addEventListener('change', function () {
      var i = auswahl.indexOf(box.value);
      if (box.checked && i < 0) { auswahl.push(box.value); }
      if (!box.checked && i >= 0) { auswahl.splice(i, 1); }
      setzeAlle(box.value, box.checked);
      schreiben(auswahl);
      zeichne();
    });
  });
  zeichne();

  /* Eine Zeile ist anklickbar — aber nicht dort, wo schon etwas anderes auf
     den Klick wartet (Kaestchen, Verweis). */
  document.querySelectorAll('tr.clickable[data-ziel]').forEach(function (tr) {
    tr.addEventListener('click', function (ev) {
      if (ev.target.closest('input,a,label,button')) { return; }
      location.href = tr.getAttribute('data-ziel');
    });
  });
})();
</script>
<?php ui_seite_ende(['skripte' => ['assets/dialog.js', 'assets/kopieren.js']]); ?>
