<?php
declare(strict_types=1);

/**
 * MAILPROBE — die Warteschlange, der Katalog und die Frist, gegen einen
 * echten SMTPS-Gegenpart.
 *
 * Anlass: Nr. 204 — smtp_letzter_fehler() nannte den Grund des vorigen Versuchs
 *
 * DIE EMPFAENGER LIEGEN UNTER `mailprobe.pruefung`, nicht mehr unter
 * `.invalid`: Seit Nr. 450 reiht `mail_einreihen()` die reservierten
 * Domains gar nicht erst ein. Nach draussen geht trotzdem nichts — die
 * Probe stellt den Mailserver auf die Gegenstelle auf 127.0.0.1.
 *
 * Aufruf:  php tools/proben/mail/probe.php
 *
 * WAS SIE MISST UND WARUM SIE NOETIG IST. Riefe jede der zehn
 * Versandstellen `smtp_send()` unmittelbar, waere die Nachricht beim Scheitern
 * weg. Die Warteschlange behauptet, dass das nicht mehr passiert. Eine
 * Behauptung ueber Fehlerfaelle laesst sich nur gegen eine Gegenstelle
 * pruefen, die auf Kommando scheitert — deshalb `gegenstelle.py` und nicht
 * ein echter Mailserver.
 *
 * WAS SIE NICHT MISST:
 *
 * - **Ob eine Mail ankommt.** Die Gegenstelle nimmt an und wirft weg. Ob ein
 *   echter Empfaenger die Nachricht im Postfach findet, sagt nur ein
 *   Postfach.
 * - **Das Aussehen.** Der Rahmen wird auf seine Bestandteile geprueft, nicht
 *   auf seine Wirkung. Wie eine Einladung in einem Mailprogramm aussieht,
 *   sagt nur ein Mailprogramm.
 * - **Namensaufloesung.** Alles laeuft ueber 127.0.0.1. Ein haengender
 *   DNS-Server liegt ausserhalb der Frist von `smtp_send()` — das steht dort
 *   ausgeschrieben und ist hier nicht nachstellbar.
 * - **Nebenlaeufigkeit.** Zwei Jobs, die dieselbe Zeile gleichzeitig
 *   greifen, sind nicht nachgestellt.
 *
 * DIE PROBE TAUSCHT `server/config.php` AUS und stellt sie wieder her —
 * beim regulaeren Ende, bei einer Ausnahme UND bei einem Abbruch
 * (`register_shutdown_function`). Wer sie unterbricht, findet trotzdem die
 * eigene Datei wieder; die Sicherung liegt im Temp-Verzeichnis der Probe
 * (Pfad auf stderr). Laege sie als `config.php.mailprobe` NEBEN
 * der Datei, im Webverzeichnis, stuende sie unter einem Namen, den der
 * Webserver als Text
 */

$wurzel = dirname(__DIR__, 3);
$cfgPfad = $wurzel . '/server/config.php';
$tmp     = sys_get_temp_dir() . '/mailprobe-' . getmypid();
$altUmask = umask(0077);
@mkdir($tmp, 0700, true);
umask($altUmask);
$sicher  = $tmp . '/config.php.mailprobe';

$GLOBALS['__mp_kind'] = null;

function mp_aufraeumen(): void
{
    global $cfgPfad, $sicher;
    if (is_file($sicher)) {
        @copy($sicher, $cfgPfad);
        @unlink($sicher);
    }
    if (!empty($GLOBALS['__mp_kind'])) {
        @exec('kill ' . (int)$GLOBALS['__mp_kind'] . ' 2>/dev/null');
        $GLOBALS['__mp_kind'] = null;
    }
}
register_shutdown_function('mp_aufraeumen');

if (!is_file($cfgPfad)) {
    fwrite(STDERR, "Keine server/config.php — die Probe braucht eine eingerichtete Installation.\n");
    exit(2);
}
copy($cfgPfad, $sicher);
@chmod($sicher, 0600);
fwrite(STDERR, "Mailprobe: Sicherung von config.php unter $sicher\n");

/* ---- Zertifikat: eigene Wurzel, damit verify_peer greift ---------------- */

$zert = $tmp . '/gegenstelle.crt';
$key  = $tmp . '/gegenstelle.key';
$cnf  = $tmp . '/openssl.cnf';
file_put_contents($cnf, "[req]\ndistinguished_name=dn\nx509_extensions=v3\nprompt=no\n"
    . "[dn]\nCN=127.0.0.1\n[v3]\nsubjectAltName=IP:127.0.0.1,DNS:localhost\n"
    . "basicConstraints=critical,CA:TRUE\n");
exec('openssl req -x509 -newkey rsa:2048 -nodes -days 2 -keyout ' . escapeshellarg($key)
     . ' -out ' . escapeshellarg($zert) . ' -config ' . escapeshellarg($cnf) . ' 2>&1', $o, $rc);
if ($rc !== 0) {
    fwrite(STDERR, "openssl gescheitert:\n" . implode("\n", $o) . "\n");
    exit(2);
}
/* `verify_peer => true` prueft gegen die Wurzelliste des Systems. Die eigene
 * Wurzel kommt ueber SSL_CERT_FILE hinzu — das ist der einzige Weg, der ohne
 * Schreibrecht im Systemspeicher auskommt und der EINGEBAUTEN Pruefung nichts
 * nimmt: Ein falsches Zertifikat wuerde weiterhin abgewiesen. */
putenv('SSL_CERT_FILE=' . $zert);
$_ENV['SSL_CERT_FILE'] = $zert;

/* ---- Gegenstelle starten ------------------------------------------------ */

$PORT = 2465;

function mp_gegenstelle(string $art, float $verzug = 0.0): void
{
    global $tmp, $zert, $key, $PORT;
    if (!empty($GLOBALS['__mp_kind'])) {
        exec('kill ' . (int)$GLOBALS['__mp_kind'] . ' 2>/dev/null');
        $GLOBALS['__mp_kind'] = null;
        usleep(250000);
    }
    $log = $tmp . '/gegenstelle.log';
    $cmd = 'python3 ' . escapeshellarg(__DIR__ . '/gegenstelle.py')
         . ' --port ' . $PORT . ' --art ' . escapeshellarg($art)
         . ' --verzug ' . $verzug
         . ' --zert ' . escapeshellarg($zert) . ' --schluessel ' . escapeshellarg($key)
         . ' --mitschnitt ' . escapeshellarg($tmp . '/mitschnitt.eml')
         . ' > ' . escapeshellarg($log) . ' 2>&1 & echo $!';
    $pid = (int)trim((string)shell_exec($cmd));
    $GLOBALS['__mp_kind'] = $pid;
    /* Auf das Horchen warten statt blind zu schlafen. */
    for ($i = 0; $i < 100; $i++) {
        $s = @fsockopen('127.0.0.1', $PORT, $e1, $e2, 0.1);
        if ($s) { fclose($s); return; }
        usleep(50000);
    }
    fwrite(STDERR, "Gegenstelle kam nicht hoch:\n" . (string)@file_get_contents($log) . "\n");
    exit(2);
}

/* ---- config.php auf die Gegenstelle zeigen lassen ----------------------- */

$cfg = require $sicher;
$cfg['smtp'] = ['host' => '127.0.0.1', 'port' => $PORT,
                'user' => 'probe', 'pass' => 'probe',
                'from' => 'noreply@mailprobe.pruefung', 'from_name' => 'Mailprobe'];
file_put_contents($cfgPfad, "<?php return " . var_export($cfg, true) . ";\n");

require_once $wurzel . '/server/mail_lib.php';
/* DIE VORWERTE MERKEN. Die Probe setzt Instanzname, Kontakt und
 * Betriebsadresse fuer ihre Faelle; am Ende kommt zurueck, was vorher dort
 * stand — nicht ein leerer Wert, der eine eingerichtete Anlage stumm
 * umstellte. */
$mpVorwerte = [];
foreach (['instanz_name', 'instanz_kontakt', 'betrieb_mail'] as $mpK) {
    $mpVorwerte[$mpK] = (string)(app_state_lesen($mpK) ?? '');
}

/* ---- Zaehlwerk ---------------------------------------------------------- */

$GEPRUEFT = 0; $BEFUNDE = [];
function pruef(string $was, bool $ok, string $gemessen = ''): void
{
    global $GEPRUEFT, $BEFUNDE;
    $GEPRUEFT++;
    printf("  %s  %-58s %s\n", $ok ? 'ok  ' : 'FEHL', $was, $gemessen);
    if (!$ok) { $BEFUNDE[] = $was . ($gemessen !== '' ? ' — ' . $gemessen : ''); }
}
function abschnitt(string $t): void { echo "\n" . $t . "\n" . str_repeat('-', strlen($t)) . "\n"; }

$pdo = db();
$pdo->exec('DELETE FROM mail_warteschlange');
$adr = 'probe@mailprobe.pruefung';

function mp_letzte(): ?array
{
    $r = db()->query('SELECT * FROM mail_warteschlange ORDER BY id DESC LIMIT 1')
             ->fetch(PDO::FETCH_ASSOC);
    return $r === false ? null : $r;
}

/* ======================================================================== */
abschnitt('1  Katalog — jeder Eintrag erzeugt Betreff und Text');

$katalog = mail_katalog();
pruef('Katalog hat Eintraege', count($katalog) > 0, count($katalog) . ' Eintraege');

$beispiel = [
    'link'       => 'https://beispiel.invalid/pw_handling.php?token=' . str_repeat('a', 43),
    'kern'       => 'Ein Kern fuer die Betriebsmails.',
    'alt'        => 'alt@beispiel.invalid',
    'neu'        => 'neu@beispiel.invalid',
    'durch'      => 'Die Verwaltung',
    'geraet'     => 'Dienstuhr',
    'geraet_id'  => 'AB3K7Q',
    'zeitpunkt'  => '16.09.2026, 12:00 Uhr',
    'titel'      => 'Backups',
    'prozent'    => 80,
    'belegt'     => '1,2 GB',
    'kontingent' => '1,5 GB',
    'grenze'     => '1,5 GB',
    'pakete'     => 42,
    'ordner'     => 7,
    'rat'        => 'Alte Pakete loeschen.',
    // Loeschantrag (termin) und Kontomenge (einsaetze, speicher).
    // Fehlten sie hier, meldete die Probe rot, ohne dass ein Text falsch war.
    'termin'     => '23.10.2026',
    'einsaetze'  => '1 234 von 1 500',
    'speicher'   => '412 MB von 500 MB',
    // Der Text der Ankuendigung fuer die Rundmail.
    'text'       => 'Wartung am Dienstag, 20:00 bis 21:00.',
    // Der Name eines Passkeys (passkey_angelegt, passkey_entfernt).
    'bezeichnung' => 'Handy',
    // Beginn und Abschluss eines Wechsels des Serverschluessels
    // (serverschluessel_gewechselt, dazu
    // serverschluessel_abgeschlossen; `neu` und `alt` sind dort Kennungen —
    // die Adressen oben rendern genauso). `weg` ist kein Pflichtwert: ohne ihn
    // der Wechsel ueber die Karte, mit 'hand' einer, der von Hand in
    // config.php stand — die Schluesselwechselprobe reiht ihn ein.
    'weg'         => 'oberflaeche',
    // Die Frist eines Adresswechsels durch die Verwaltung
    // (adresswechsel_verwaltung) und das Zielkonto einer Freigabe
    // (kontobackup_freigegeben).
    'bis'         => '02.11.2026 um 07:00 Uhr',
    'ziel'        => 'ziel@beispiel.invalid',
];
$fehlend = [];
foreach ($katalog as $k => $e) {
    foreach ($e['pflicht'] as $p) {
        if (!array_key_exists($p, $beispiel)) { $fehlend[] = $k . '/' . $p; }
    }
}
pruef('Alle Pflichtwerte im Beispielsatz abgedeckt', $fehlend === [],
      $fehlend === [] ? '' : implode(', ', $fehlend));

$leer = [];
foreach ($katalog as $k => $e) {
    $b = ($e['betreff'])($beispiel);
    $t = ($e['text'])($beispiel);
    if (trim($b) === '' || trim($t) === '') { $leer[] = $k; }
}
pruef('Kein Eintrag erzeugt leeren Betreff oder Text', $leer === [],
      count($katalog) . ' Eintraege gerendert');

/* DER NAME, IN JEDER VORLAGE. Betreff oder Rumpf traegt ihn, und nie steht
 * ein Artikel davor: Er ist einstellbar, und „bei der NAdoku" waere die
 * Folge eines Katalogs, der das Geschlecht des Namens zu kennen glaubt. */
$ohneName = []; $mitArtikel = [];
foreach ($katalog as $k => $e) {
    $alles = ($e['betreff'])($beispiel) . "\n" . ($e['text'])($beispiel);
    if (!str_contains($alles, instanz_name())) { $ohneName[] = $k; }
    if (preg_match('/\b(der|die|das|dem|den|zur|zum|beim|im)\s+' . preg_quote(instanz_name(), '/') . '/u',
                   $alles)) { $mitArtikel[] = $k; }
}
pruef('Jede Vorlage traegt den Namen der Installation', $ohneName === [],
      $ohneName === [] ? instanz_name() : implode(', ', $ohneName));
pruef('Vor dem Namen steht nirgends ein Artikel', $mitArtikel === [],
      $mitArtikel === [] ? count($katalog) . ' Eintraege' : implode(', ', $mitArtikel));

/* Die Mail `totp_zurueckgesetzt` hat drei Fassungen
 * — Verwaltung, Wiederherstellungsschluessel, Notzugang. Der Notzugang steht
 * nur offen, wenn es genau eine BetreiberIn gibt; ein Verweis „melde dich
 * bei der Verwaltung" ginge an die Empfaengerin selbst. */
$zr = $katalog['totp_zurueckgesetzt'];
$fassungen = [];
foreach (['verwaltung', 'schluessel', 'notweg'] as $w) {
    $fassungen[$w] = ($zr['text'])(['weg' => $w] + $beispiel);
}
pruef('totp_zurueckgesetzt: drei Wege, drei Fassungen', count(array_unique($fassungen)) === 3, '');
pruef('... der Notzugang nennt Datei, Datenbank und Passwort und schickt nicht zur Verwaltung',
      str_contains($fassungen['notweg'], 'über den' . "\n" . 'Notzugang')
      && str_contains($fassungen['notweg'], 'Datenbank')
      && !str_contains($fassungen['notweg'], 'Verwaltung'), '');

/* ======================================================================== */
abschnitt('2  Rahmen — Name und Kontakt kommen aus den Einstellungen');

/* `instanz_name()`, `instanz_kontakt()` und `betrieb_mail()` merken sich
 * ihren Wert je Anfrage (`static`). Ein Wechsel mitten im Lauf waere deshalb
 * NICHT messbar — die Probe misst ihn in einem EIGENEN Prozess. Das ist
 * keine Umstaendlichkeit, sondern die einzige ehrliche Messung: Genau so
 * verhaelt sich die Anwendung auch, wenn eine Betreiberin den Namen
 * umstellt — die naechste Anfrage sieht ihn, die laufende nicht. */
$messeRahmen = static function (string $name, string $kontakt) use ($wurzel): string {
    $code = 'require "' . $wurzel . '/server/mail_lib.php";'
          . 'app_state_setzen("instanz_name", ' . var_export($name, true) . ');'
          . 'app_state_setzen("instanz_kontakt", ' . var_export($kontakt, true) . ');'
          . 'echo mail_rahmen("Hallo,", "Die Sache.");';
    return (string)shell_exec('php -r ' . escapeshellarg($code) . ' 2>&1');
};

$mit = $messeRahmen('Rettungsdoku Musterkreis', 'kontakt@musterkreis.invalid');
pruef('Der Name aus den Einstellungen steht unter der Grussformel',
      str_contains($mit, "Viele Grüße\nRettungsdoku Musterkreis"),
      'Rahmen ' . strlen($mit) . ' Byte');
pruef('Die Kontaktadresse aus den Einstellungen steht darin',
      str_contains($mit, 'Bei Fragen wende dich an kontakt@musterkreis.invalid.'), '');

$ohne = $messeRahmen('Rettungsdoku Musterkreis', '');
pruef('Ohne Kontaktadresse faellt die Zeile WEG (statt falsch zu verweisen)',
      !str_contains($ohne, 'Bei Fragen'),
      strlen($ohne) . ' Byte, ' . (substr_count($mit, "\n") - substr_count($ohne, "\n"))
      . ' Zeilen weniger');
pruef('In keinem der beiden steht ein fest eingebauter Markenname',
      !preg_match('/gen-em|philipp@|luftrettung/i', $mit . $ohne), '');

/* Zurueck auf die Vorgabe, damit der Rest des Laufs sie sieht. */
shell_exec('php -r ' . escapeshellarg(
    'require "' . $wurzel . '/server/db.php";'
    . 'app_state_setzen("instanz_name", "");app_state_setzen("instanz_kontakt", "");') . ' 2>&1');

/* WER DIE VORGABE SPEICHERT, LEGT NICHTS FEST. Das Formular zeigt den
 * geltenden Namen und schickt ihn mit; als Wert abgelegt, hielte er die
 * Installation bei einer Vorgabe fest, die eine spaetere Fassung aendert. */
$gespeichert = (string)shell_exec('php -r ' . escapeshellarg(
    'require "' . $wurzel . '/server/mail_lib.php";'
    . '[$ok] = instanz_namen_setzen(INSTANZ_NAME_VORGABE, " " . INSTANZ_KURZ_VORGABE);'
    . 'echo json_encode([$ok, app_state_lesen("instanz_name"), app_state_lesen("instanz_kurz")]);') . ' 2>&1');
pruef('Die gespeicherte Vorgabe liegt als leer ab', $gespeichert === '[true,"",""]', $gespeichert);

/* ======================================================================== */
abschnitt('3  Zustellung gegen einen antwortenden Server');

mp_gegenstelle('ok');
$pdo->exec('DELETE FROM mail_warteschlange');
$t0 = microtime(true);
$e  = mail_einreihen('einladung', $adr, ['link' => $beispiel['link']]);
$d  = microtime(true) - $t0;
pruef('mail_einreihen() meldet zugestellt', $e === MAIL_ZUGESTELLT, $e);
$z = mp_letzte();
pruef('Zustand der Zeile ist zugestellt', ($z['zustand'] ?? '') === 'zugestellt',
      (string)($z['zustand'] ?? '-'));
pruef('Empfaenger, Betreff und Rumpf sind geleert',
      $z !== null && $z['empfaenger'] === null && $z['betreff'] === null && $z['text'] === null,
      'empfaenger=' . var_export($z['empfaenger'] ?? null, true));
pruef('Zustellung unter 2 s', $d < 2.0, sprintf('%.2f s', $d));

/* DIE KODIERUNG AUF DER LEITUNG. Frueher
 * gingen Umlaute und Gedankenstriche als rohe 8-Bit-Bytes hinaus, ohne
 * `Content-Transfer-Encoding` — ein strenger Empfaenger darf sie verwerfen.
 * Gemessen an dem, was die Gegenstelle mitgeschnitten hat: die Kopfzeile,
 * jede Zeile 7-Bit und unter 77 Zeichen, und der dekodierte Rumpf ist
 * wieder der Text mit seinen Umlauten. */
$roh = (string)@file_get_contents($tmp . '/mitschnitt.eml');
[$kopf, $rumpf] = array_pad(explode("\r\n\r\n", $roh, 2), 2, '');
pruef('Kopfzeile Content-Transfer-Encoding: quoted-printable',
      preg_match('/^Content-Transfer-Encoding: quoted-printable\r?$/mi', $kopf) === 1,
      preg_match('/^Content-Transfer-Encoding:.*$/mi', $kopf, $cte) ? trim($cte[0]) : 'keine');
$zeilen = $rumpf === '' ? [] : explode("\r\n", rtrim($rumpf, "\r\n"));
$lang = array_filter($zeilen, static fn ($z) => strlen($z) > 76);
pruef('Rumpf: jede Zeile 7-Bit und hoechstens 76 Zeichen',
      $zeilen !== [] && preg_match('/[\x80-\xff]/', $rumpf) === 0 && $lang === [],
      count($zeilen) . ' Zeilen, ' . count($lang) . ' zu lang, 8-Bit: '
      . (preg_match('/[\x80-\xff]/', $rumpf) ? 'ja' : 'nein'));
$klar = quoted_printable_decode(str_replace("\r\n..", "\r\n.", $rumpf));
pruef('… und dekodiert wieder UTF-8 mit Umlauten und dem Link',
      mb_check_encoding($klar, 'UTF-8') && preg_match('/[äöüß–„]/u', $klar) === 1
      && str_contains($klar, $beispiel['link']),
      mb_substr(preg_replace('/\s+/', ' ', $klar), 0, 60));

/* ======================================================================== */
abschnitt('3a  Ohne Benutzer oder Passwort — kein Versuch (R17-22, F-R17-46)');
/* Frueher galt ein Mailserver ohne Anmeldedaten als eingerichtet,
 * `smtp_send()` schickte trotzdem `AUTH LOGIN` mit zwei Warnungen und
 * scheiterte. Die Betreiberin hat entschieden: Die Anmeldung ist Pflicht.
 * Also: nicht eingerichtet, die Probe sagt warum, und `smtp_send()` baut
 * gar keine Verbindung auf. */
$ohne = $cfg;
$ohne['smtp']['user'] = '';
file_put_contents($cfgPfad, "<?php return " . var_export($ohne, true) . ";\n");
konfig_verwerfen();
$vorVerb = substr_count((string)@file_get_contents($tmp . '/gegenstelle.log'), 'Verbindung');
try {
    pruef('smtp_eingerichtet() ohne Benutzer: nein', smtp_eingerichtet() === false, '');
    $pr = smtp_probe(3);
    pruef('smtp_probe() sagt, was fehlt', !$pr['ok'] && str_contains((string)$pr['grund'], 'Benutzername oder Passwort'),
          (string)$pr['grund']);
    $ok = smtp_send($adr, 'Probe', "Text\n", 3);
    $f  = smtp_letzter_fehler();
    $nachVerb = substr_count((string)@file_get_contents($tmp . '/gegenstelle.log'), 'Verbindung');
    pruef('smtp_send() scheitert mit Kennung ANMELDUNG, ohne zu verbinden',
          $ok === false && ($f['kennung'] ?? '') === 'ANMELDUNG' && $nachVerb === $vorVerb,
          'Kennung ' . ($f['kennung'] ?? '—') . ', Verbindungen ' . $vorVerb . ' → ' . $nachVerb);
} finally {
    file_put_contents($cfgPfad, "<?php return " . var_export($cfg, true) . ";\n");
    konfig_verwerfen();
}
pruef('mit Benutzer und Passwort wieder eingerichtet', smtp_eingerichtet() === true, '');

/* ======================================================================== */
abschnitt('4  Vorlaeufige Absage — Leiter, Grund, Kennung');

/* 450 STATT 550 seit Nr. 454: Eine 5xx beim Empfaenger ist endgueltig und
 * geht nicht mehr auf die Leiter (Abschnitt 4a). */
mp_gegenstelle('aufschub');
$pdo->exec('DELETE FROM mail_warteschlange');
$e = mail_einreihen('passwort_reset', $adr, ['link' => $beispiel['link']]);
pruef('mail_einreihen() meldet wartet', $e === MAIL_WARTET, $e);
$z = mp_letzte();
pruef('Zeile bleibt offen', ($z['zustand'] ?? '') === 'offen', (string)($z['zustand'] ?? '-'));
pruef('Ein Versuch gezaehlt', (int)($z['versuche'] ?? 0) === 1, (string)($z['versuche'] ?? '-'));
pruef('Grund nennt den Antwortcode', str_contains((string)($z['fehler'] ?? ''), '450'),
      (string)($z['fehler'] ?? '-'));
pruef('Grund nennt eine Kennung',
      (bool)preg_match('/Kennung [0-9A-F]{8}/', (string)($z['fehler'] ?? '')), '');
pruef('Grund nennt KEINE Empfaengeradresse',
      !str_contains((string)($z['fehler'] ?? ''), '@'),
      'Die Gegenstelle haengt bewusst eine an ihre 450-Zeile.');
$abstand = strtotime((string)$z['naechster_versuch'] . ' UTC') - strtotime((string)$z['erstellt'] . ' UTC');
pruef('Naechster Versuch nach 300 s (erste Sprosse)', abs($abstand - 300) <= 2,
      $abstand . ' s');

/* ======================================================================== */
abschnitt('4a  Endgueltige Absage — sofort unzustellbar, nur beim Empfaenger (Nr. 454)');

/* Anlass: Nr. 454 — eine 550 lief 24 Stunden lang die ganze Leiter durch.
 * Endgueltig ist nur, was den EMPFAENGER ablehnt: 5xx beim RCPT TO und nach
 * dem Ende der Daten, ausser 552. Eine 535 beim Anmelden ist ein Fehler der
 * Einstellungen und darf die Warteschlange nicht verfallen lassen. */
$faelle = [
    ['ablehnen',   'unzustellbar', '550 beim Empfaenger'],
    ['nach_daten', 'unzustellbar', '554 nach den Daten'],
    ['voll',       'offen',        '552 Postfach voll'],
    ['anmeldung',  'offen',        '535 beim Anmelden'],
];
foreach ($faelle as [$art, $soll, $was]) {
    mp_gegenstelle($art);
    $pdo->exec('DELETE FROM mail_warteschlange');
    $sysVor = (int)$pdo->query('SELECT COALESCE(MAX(id), 0) FROM protokoll_ereignisse')->fetchColumn();
    $e = mail_einreihen('adresswechsel', $adr, ['alt' => $beispiel['alt'],
                                                'neu' => $beispiel['neu'],
                                                'durch' => $beispiel['durch']]);
    $z = mp_letzte();
    /* DIE RUECKGABE PASST ZUR ZEILE (Nr. 481): Bis Web 23.7.5 hiess jeder
     * gescheiterte erste Versuch `wartet`, und die Seite sagte „wird erneut
     * versucht" — auch bei einer Zeile, die schon `unzustellbar` stand. */
    $eSoll = $soll === 'unzustellbar' ? MAIL_UNZUSTELLBAR : MAIL_WARTET;
    pruef($was . ': mail_einreihen() meldet ' . $eSoll, $e === $eSoll, $e);
    $st = $pdo->prepare("SELECT COUNT(*) FROM protokoll_ereignisse
                          WHERE reiter = 'system' AND id > ? AND text LIKE 'smtp:%'");
    $st->execute([$sysVor]);
    $sys = (int)$st->fetchColumn();
    pruef($was . ': nach dem ersten Versuch ' . $soll,
          ($z['zustand'] ?? '') === $soll && (int)($z['versuche'] ?? 0) === 1,
          (string)($z['zustand'] ?? '-') . ', versuche=' . (int)($z['versuche'] ?? 0));
    pruef($was . ': genau eine Stoerung im Reiter System', $sys === 1, (string)$sys);
    if ($soll === 'unzustellbar') {
        pruef($was . ': Adresse bleibt, Rumpf ist weg',
              ($z['empfaenger'] ?? null) === $adr && ($z['text'] ?? null) === null, '');
    }
}

/* ======================================================================== */
abschnitt('5  Fuenf Sprossen, dann unzustellbar — Adresse bleibt stehen');

/* GEMESSEN AN EINEM EINTRAG OHNE FRIST, und das ist der Punkt: Die erste
 * Fassung dieser Probe nahm `passwort_reset` und erwartete fuenf Versuche.
 * Gekommen sind drei — voellig richtig, denn dessen Frist ist eine Stunde und
 * die dritte Sprosse liegt bei 300+1800+7200 s. Der Reset-Link stirbt also an
 * seiner Frist, nicht an der Leiter. Beides wird gemessen, jedes an dem
 * Eintrag, fuer den es gilt. */
mp_gegenstelle('aufschub');      // vorlaeufig: die Leiter (Nr. 454)
$pdo->exec('DELETE FROM mail_warteschlange');
mail_einreihen('adresswechsel', $adr, ['alt' => $beispiel['alt'],
                                       'neu' => $beispiel['neu'],
                                       'durch' => $beispiel['durch']]);
$z  = mp_letzte();
$id = (int)$z['id'];
pruef('Eintrag ohne Frist hat kein gueltig_bis', ($z['gueltig_bis'] ?? null) === null, '');
for ($i = 2; $i <= 5; $i++) {
    $pdo->prepare('UPDATE mail_warteschlange SET naechster_versuch = UTC_TIMESTAMP() WHERE id = ?')
        ->execute([$id]);
    mail_zeile_versuchen($id);
}
$z = mp_letzte();
pruef('Nach fuenf Versuchen unzustellbar', ($z['zustand'] ?? '') === 'unzustellbar',
      (string)($z['zustand'] ?? '-') . ', versuche=' . (int)($z['versuche'] ?? 0));
pruef('Die Adresse steht noch da (E-P5a-39)', ($z['empfaenger'] ?? null) === $adr,
      var_export($z['empfaenger'] ?? null, true));
pruef('Der Rumpf ist weg (Token!)', ($z['text'] ?? null) === null, '');

/* Und die Gegenprobe am kurzlebigen Eintrag: Der Reset-Link laeuft an der
 * Frist aus, bevor die Leiter zu Ende ist. */
$pdo->exec('DELETE FROM mail_warteschlange');
mail_einreihen('passwort_reset', $adr, ['link' => $beispiel['link']]);
$kid = (int)mp_letzte()['id'];
for ($i = 2; $i <= 5; $i++) {
    $pdo->prepare('UPDATE mail_warteschlange SET naechster_versuch = UTC_TIMESTAMP() WHERE id = ?')
        ->execute([$kid]);
    mail_zeile_versuchen($kid);
}
$z = mp_letzte();
pruef('Ein Reset-Link stirbt an seiner Frist, nicht an der Leiter',
      ($z['zustand'] ?? '') === 'zu_spaet' && (int)($z['versuche'] ?? 0) < 5,
      (string)($z['zustand'] ?? '-') . ' nach ' . (int)($z['versuche'] ?? 0)
      . ' von 5 Versuchen (Frist 3600 s, dritte Sprosse bei 9300 s)');

/* ======================================================================== */
abschnitt('6  Ueberholte Zeilen — der zweite Link entwertet den ersten');

mp_gegenstelle('aufschub');
$pdo->exec('DELETE FROM mail_warteschlange');
mail_einreihen('passwort_reset', $adr, ['link' => $beispiel['link']]);
$erste = (int)mp_letzte()['id'];
mail_einreihen('passwort_reset', $adr, ['link' => $beispiel['link'] . 'x']);
$st = $pdo->prepare('SELECT * FROM mail_warteschlange WHERE id = ?');
$st->execute([$erste]);
$alt = $st->fetch(PDO::FETCH_ASSOC);
pruef('Die erste Zeile ist ueberholt', ($alt['zustand'] ?? '') === 'ueberholt',
      (string)($alt['zustand'] ?? '-'));
pruef('Ihr Rumpf ist geleert', ($alt['text'] ?? null) === null, '');

/* ======================================================================== */
abschnitt('7  Frist statt Dauer — ein schweigender Server');

mp_gegenstelle('stumm');
$pdo->exec('DELETE FROM mail_warteschlange');
$t0 = microtime(true);
$e  = mail_einreihen('testmail', $adr);
$d  = microtime(true) - $t0;
pruef('Ein schweigender Server haelt hoechstens MAIL_BUDGET_S + 1 s auf',
      $d < MAIL_BUDGET_S + 1.0, sprintf('%.2f s bei Budget %d s', $d, MAIL_BUDGET_S));
pruef('Die Zeile wartet, sie ist nicht verloren', $e === MAIL_WARTET, $e);

abschnitt('8  Frist statt Dauer — zwoelf Fortsetzungszeilen je 1 s');

mp_gegenstelle('vielzeilig', 1.0);
$pdo->exec('DELETE FROM mail_warteschlange');
$t0 = microtime(true);
mail_einreihen('testmail', $adr);
$d = microtime(true) - $t0;
pruef('Vielzeilige Antwort sprengt die Frist nicht',
      $d < MAIL_BUDGET_S + 1.0,
      sprintf('%.2f s; ohne Frist waeren es ueber 13 s', $d));

/* ======================================================================== */
abschnitt('9  Gueltigkeitsfrist — kein Versuch nach Ablauf');

mp_gegenstelle('aufschub');
$pdo->exec('DELETE FROM mail_warteschlange');
mail_einreihen('passwort_reset', $adr, ['link' => $beispiel['link']]);
$id = (int)mp_letzte()['id'];
$pdo->prepare('UPDATE mail_warteschlange
                  SET gueltig_bis = DATE_ADD(UTC_TIMESTAMP(), INTERVAL 60 SECOND),
                      naechster_versuch = UTC_TIMESTAMP() WHERE id = ?')->execute([$id]);
mail_zeile_versuchen($id);
$z = mp_letzte();
pruef('Zeile wird zu_spaet statt weiterversucht', ($z['zustand'] ?? '') === 'zu_spaet',
      (string)($z['zustand'] ?? '-'));
pruef('Adresse und Rumpf sind geleert',
      ($z['empfaenger'] ?? null) === null && ($z['text'] ?? null) === null, '');

/* ======================================================================== */
abschnitt('10  Abgewiesen — gar nicht erst eingereiht');

$pdo->exec('DELETE FROM mail_warteschlange');
$vorher = (int)$pdo->query('SELECT COUNT(*) FROM mail_warteschlange')->fetchColumn();
$e1 = mail_einreihen('einladung', 'kein\ntext@x', ['link' => 'x']);
$e2 = mail_einreihen('einladung', $adr, []);            // Pflichtwert fehlt
$e3 = mail_einreihen('gibtesnicht', $adr, []);
$nachher = (int)$pdo->query('SELECT COUNT(*) FROM mail_warteschlange')->fetchColumn();
pruef('Adresse mit Zeilenumbruch abgelehnt', $e1 === MAIL_ABGELEHNT, $e1);
pruef('Fehlender Pflichtwert abgelehnt', $e2 === MAIL_ABGELEHNT, $e2);
pruef('Unbekannter Schluessel abgelehnt', $e3 === MAIL_ABGELEHNT, $e3);
pruef('Keine dieser drei hat eine Zeile hinterlassen', $nachher === $vorher,
      $vorher . ' -> ' . $nachher);

/* ======================================================================== */
abschnitt('10a  Reservierte Domains — nicht eingereiht, ein Protokolleintrag (Nr. 450)');

/* Anlass: Nr. 450 — Stufe 2 legt Konten unter `…@example.invalid` an, und
 * jede Einladung lief auf Staging die Leiter durch. */
mp_gegenstelle('ok');
$pdo->exec('DELETE FROM mail_warteschlange');
$peVor = (int)$pdo->query('SELECT COALESCE(MAX(id), 0) FROM protokoll_ereignisse')->fetchColumn();
$reserviert = ['a@x.example.invalid', 'b@pruef.test', 'c@beispiel.example',
               'd@host.localhost', 'e@GROSS.INVALID'];
$alleAbgelehnt = true;
foreach ($reserviert as $r) {
    $alleAbgelehnt = $alleAbgelehnt && mail_einreihen('einladung', $r, ['link' => 'x']) === MAIL_ABGELEHNT;
}
$zeilen = (int)$pdo->query('SELECT COUNT(*) FROM mail_warteschlange')->fetchColumn();
$st = $pdo->prepare("SELECT art, text, daten FROM protokoll_ereignisse WHERE id > ? AND reiter = 'email'");
$st->execute([$peVor]);
$pe = $st->fetchAll(PDO::FETCH_ASSOC);
$st = $pdo->prepare("SELECT COUNT(*) FROM protokoll_ereignisse WHERE id > ? AND reiter = 'system'");
$st->execute([$peVor]);
$sys = (int)$st->fetchColumn();
pruef('Fuenf reservierte Adressen abgelehnt (.invalid, .test, .example, .localhost, gross)',
      $alleAbgelehnt, '');
pruef('Keine Zeile in der Warteschlange', $zeilen === 0, (string)$zeilen);
pruef('Fuenf Eintraege mail_reserviert im Reiter E-Mail',
      count($pe) === 5 && count(array_filter($pe, static fn($z) => $z['art'] === 'mail_reserviert')) === 5,
      (string)count($pe));
pruef('Keine Adresse darin', !str_contains(implode(' ', array_map(
          static fn($z) => $z['text'] . ' ' . $z['daten'], $pe)), '@'), '');
pruef('Kein Eintrag im Reiter System', $sys === 0, (string)$sys);
$e = mail_einreihen('testmail', 'f@invalid.de');
pruef('Eine Domain, die nur „invalid" heisst, geht hinaus', $e === MAIL_ZUGESTELLT, $e);
$pdo->prepare("DELETE FROM protokoll_ereignisse WHERE id > ? AND art = 'mail_reserviert'")->execute([$peVor]);

/* ======================================================================== */
abschnitt('11  Der Job — Budget und Menge');

mp_gegenstelle('ok');
$pdo->exec('DELETE FROM mail_warteschlange');
for ($i = 0; $i < 4; $i++) {
    $pdo->prepare('INSERT INTO mail_warteschlange
                     (schluessel, art, empfaenger, betreff, text, zustand, versuche,
                      erstellt, naechster_versuch)
                   VALUES (?,?,?,?,?,\'offen\',0, UTC_TIMESTAMP(), UTC_TIMESTAMP())')
        ->execute(['testmail', 'betrieb', 'j' . $i . '@mailprobe.pruefung',
                   'Betreff ' . $i, 'Rumpf']);
}
$t0 = microtime(true);
$erg = mail_job($pdo, [], static fn(): float => 3.0 - (microtime(true) - $t0));
$d = microtime(true) - $t0;
pruef('Der Job arbeitet am Huckepack-Budget', (int)$erg['erledigt'] === 4,
      'erledigt=' . (int)$erg['erledigt'] . ' in ' . sprintf('%.2f s', $d));
$offen = (int)$pdo->query('SELECT COUNT(*) FROM mail_warteschlange WHERE zustand = \'offen\'')
                  ->fetchColumn();
pruef('Keine Zeile bleibt offen', $offen === 0, (string)$offen);

mp_gegenstelle('stumm');
$pdo->exec('DELETE FROM mail_warteschlange');
for ($i = 0; $i < 6; $i++) {
    $pdo->prepare('INSERT INTO mail_warteschlange
                     (schluessel, art, empfaenger, betreff, text, zustand, versuche,
                      erstellt, naechster_versuch)
                   VALUES (?,?,?,?,?,\'offen\',0, UTC_TIMESTAMP(), UTC_TIMESTAMP())')
        ->execute(['testmail', 'betrieb', 's' . $i . '@mailprobe.pruefung', 'B', 'R']);
}
$t0 = microtime(true);
$erg = mail_job($pdo, [], static fn(): float => 3.0 - (microtime(true) - $t0));
$d = microtime(true) - $t0;
pruef('Ein haengender Server reisst das Budget nicht', $d < 4.0,
      sprintf('%.2f s bei 3,0 s Vorgabe, erledigt=%d', $d, (int)$erg['erledigt']));

/* ======================================================================== */
abschnitt('12  Betriebsziele — Einstellung schlaegt Rollenliste');

app_state_setzen('betrieb_mail', '');
$ohneEinstellung = mail_betriebsziele();
$pdo->prepare('INSERT INTO app_state (k, v) VALUES (?, ?)
               ON DUPLICATE KEY UPDATE v = VALUES(v)')
    ->execute(['betrieb_mail', 'betrieb@musterkreis.invalid']);
/* `betrieb_mail()` haelt statisch — deshalb in einem eigenen Lauf messen. */
$cmd = 'php -r ' . escapeshellarg(
    'require "' . $wurzel . '/server/mail_lib.php"; print_r(mail_betriebsziele());');
$mitEinstellung = (string)shell_exec($cmd . ' 2>&1');
pruef('Ohne Einstellung: die Rollenliste', count($ohneEinstellung) >= 1,
      count($ohneEinstellung) . ' Adressen');
pruef('Mit Einstellung: genau diese eine',
      substr_count($mitEinstellung, '=>') === 1
      && str_contains($mitEinstellung, 'betrieb@musterkreis.invalid'),
      trim(preg_replace('/\s+/', ' ', $mitEinstellung)));

/* ======================================================================== */
abschnitt('13  Das Fehlerprotokoll nennt keinen Empfaenger');

/* DIE MELDUNG STEHT IM REITER SYSTEM (`system_melden()`), nicht
 * in der Datei von `error_log`. Frueher las dieser Abschnitt die
 * Datei — und waere danach blind gewesen: 0 Byte, also auch 0 Adressen,
 * und die erste Pruefung gruen. Jetzt verlangt er einen Eintrag,
 * bevor er ihn nach der Adresse absucht, und haelt dessen Kennung gegen die
 * Fehlerspalte der Warteschlange — die Kennung ist der Faden zwischen
 * Ursache und Adressat. */
$sysVorher = (int)$pdo->query('SELECT COALESCE(MAX(id), 0) FROM protokoll_ereignisse')->fetchColumn();
mp_gegenstelle('ablehnen');
$pdo->exec('DELETE FROM mail_warteschlange');
mail_einreihen('einladung', 'geheimer.empfaenger@mailprobe.pruefung',
               ['link' => $beispiel['link']]);
$st = $pdo->prepare("SELECT id, text, daten FROM protokoll_ereignisse
                      WHERE reiter = 'system' AND id > ? AND text LIKE 'smtp:%' ORDER BY id");
$st->execute([$sysVorher]);
$smtpZeilen = $st->fetchAll(PDO::FETCH_ASSOC);
$roh = implode("\n", array_map(static fn($z) => $z['text'] . ' ' . $z['daten'], $smtpZeilen));
$kSys = $smtpZeilen === [] ? '' : (string)(json_decode((string)$smtpZeilen[0]['daten'], true)['kennung'] ?? '');
$fehlerSpalte = (string)$pdo->query('SELECT fehler FROM mail_warteschlange ORDER BY id DESC LIMIT 1')->fetchColumn();
pruef('Ein Eintrag im Reiter System, mit Kennung', $smtpZeilen !== [] && preg_match('/^[0-9A-F]{8}$/', $kSys) === 1,
      count($smtpZeilen) . ' Eintrag, Kennung ' . ($kSys ?: '—'));
pruef('Kein Empfaenger darin', $smtpZeilen !== [] && !str_contains($roh, 'geheimer.empfaenger')
      && !str_contains($roh, '@mailprobe'), mb_substr($roh, 0, 70));
pruef('Dieselbe Kennung in der Warteschlange', $kSys !== '' && str_contains($fehlerSpalte, $kSys),
      mb_substr($fehlerSpalte, 0, 70));
foreach ($smtpZeilen as $z) {
    $pdo->prepare('DELETE FROM protokoll_ereignisse WHERE id = ?')->execute([(int)$z['id']]);
}

/* ======================================================================== */
abschnitt('14  Rundmail — nur einreihen, an alle erreichbaren, einmal je Tag');

/* `mail_einreihen()` versuchte jede Nachricht
 * sofort, bis zu MAIL_BUDGET_S je Stueck; eine Rundmail an vierzig Konten
 * haette den Seitenaufruf bis zu 200 s aufgehalten. Gemessen wird deshalb
 * GEGEN EINEN SCHWEIGENDEN SERVER: Versuchte die Rundmail doch sofort, hinge
 * dieser Abschnitt je Empfaenger fuenf Sekunden. */
require_once $wurzel . '/server/konto_lib.php';
require_once $wurzel . '/server/ankuendigung_lib.php';
require_once $wurzel . '/server/demo_lib.php';

$probeKonten = [];
$neuesKonto = static function (string $mail, string $status, bool $passwort) use (&$probeKonten): int {
    $k = konto_anlegen($mail, '', 'user', 'einladung', $status);
    if ($passwort) {
        db()->prepare("UPDATE users SET password_hash = 'probe' WHERE id = ?")->execute([$k['id']]);
    }
    $probeKonten[] = $k['id'];
    return $k['id'];
};
try {
    foreach (['rund-1', 'rund-2', 'rund-3'] as $n) {
        $neuesKonto($n . '@mailprobe.pruefung', 'aktiv', true);
    }
    $neuesKonto('rund-ohne-passwort@mailprobe.pruefung', 'aktiv', false);
    $neuesKonto('rund-unbestaetigt@mailprobe.pruefung', 'unbestaetigt', true);
    $gesperrt = $neuesKonto('rund-gesperrt@mailprobe.pruefung', 'aktiv', true);
    $pdo->prepare("UPDATE users SET status = 'gesperrt' WHERE id = ?")->execute([$gesperrt]);

    $ziele = rundmail_empfaenger();
    /* Konten der Anlage unter reservierten Domains (`…@example.invalid`,
     * die Pruefkonten) reiht `mail_einreihen()` seit Nr. 450 nicht mehr
     * ein — sie zaehlen nicht zu den Erreichbaren der Rundmail. */
    $N = count(array_filter($ziele, static fn($m) => mail_domain_reserviert($m) === null));
    $drin = array_values(array_filter($ziele, static fn($m) => str_starts_with($m, 'rund-')));
    sort($drin);
    pruef('Erreichbar: die drei aktiven mit Passwort, sonst keins der Probe',
          $drin === ['rund-1@mailprobe.pruefung', 'rund-2@mailprobe.pruefung', 'rund-3@mailprobe.pruefung'],
          implode(', ', $drin));
    $demoId = demo_id();
    $demoMail = null;
    if ($demoId !== null) {
        $st = $pdo->prepare('SELECT email FROM users WHERE id = ?');
        $st->execute([$demoId]);
        $demoMail = (string)$st->fetchColumn();
    }
    pruef('Das Demo-Konto ist nicht darunter',
          $demoMail === null || !in_array($demoMail, $ziele, true),
          $demoMail === null ? 'kein Demo-Konto auf dieser Anlage' : $demoMail);

    app_state_loeschen(RUNDMAIL_K_ZULETZT);
    ankuendigung_setzen('Mailprobe: Wartung am Dienstag. Die Anwendung ist kurz nicht erreichbar.',
                        'warn', time() + 3600);
    $protokollVorher = (int)$pdo->query("SELECT COUNT(*) FROM protokoll_ereignisse
                                         WHERE art = 'rundmail'")->fetchColumn();

    mp_gegenstelle('stumm');
    $pdo->exec('DELETE FROM mail_warteschlange');
    $t0 = microtime(true);
    $r  = rundmail_senden();
    $d  = microtime(true) - $t0;
    pruef('Rundmail meldet Erfolg mit der Zahl der Erreichbaren',
          $r['ok'] && $r['zahl'] === $N, $r['zahl'] . ' von ' . $N . ' — ' . $r['meldung']);
    pruef('Nur eingereiht: gegen einen schweigenden Server unter 1 s',
          $d < 1.0, sprintf('%.2f s fuer %d Empfaenger (sofort versucht: bis %d s)',
                            $d, $N, $N * MAIL_BUDGET_S));
    $zeilen = $pdo->query("SELECT zustand, versuche, art, betreff, text FROM mail_warteschlange
                           WHERE schluessel = 'rundmail'")->fetchAll(PDO::FETCH_ASSOC);
    $offenOhneVersuch = count(array_filter($zeilen,
        static fn($z) => $z['zustand'] === 'offen' && (int)$z['versuche'] === 0));
    pruef('N Zeilen, alle offen und unversucht', count($zeilen) === $N && $offenOhneVersuch === $N,
          count($zeilen) . ' Zeilen, ' . $offenOhneVersuch . ' offen ohne Versuch');
    pruef('Betreff und Rumpf tragen die Ankuendigung',
          $zeilen !== [] && str_contains((string)$zeilen[0]['betreff'], 'Ankündigung')
          && str_contains((string)$zeilen[0]['text'], 'Mailprobe: Wartung am Dienstag'),
          (string)($zeilen[0]['betreff'] ?? '-'));

    /* Der Job traegt sie hinaus — zehn je Lauf, also so oft, bis nichts
     * mehr offen ist (hoechstens N/10 + 2 Laeufe, sonst haengt etwas). */
    mp_gegenstelle('ok');
    $pdo->exec("UPDATE mail_warteschlange SET naechster_versuch = UTC_TIMESTAMP()
                WHERE schluessel = 'rundmail'");
    $laeufe = 0;
    do {
        $laeufe++;
        $tj = microtime(true);
        mail_job($pdo, [], static fn(): float => 30.0 - (microtime(true) - $tj));
        $offen = (int)$pdo->query("SELECT COUNT(*) FROM mail_warteschlange
                                   WHERE schluessel = 'rundmail' AND zustand = 'offen'")->fetchColumn();
    } while ($offen > 0 && $laeufe <= intdiv($N, MAIL_JE_LAUF) + 2);
    $zu = (int)$pdo->query("SELECT COUNT(*) FROM mail_warteschlange
                            WHERE schluessel = 'rundmail' AND zustand = 'zugestellt'")->fetchColumn();
    pruef('Die Gegenstelle hat alle N angenommen', $zu === $N,
          $zu . ' von ' . $N . ' zugestellt in ' . $laeufe . ' Joblaeufen');

    $zweite = rundmail_senden();
    $danach = (int)$pdo->query("SELECT COUNT(*) FROM mail_warteschlange
                                WHERE schluessel = 'rundmail'")->fetchColumn();
    pruef('Eine zweite Rundmail am selben Tag wird abgewiesen',
          !$zweite['ok'] && $danach === $N, $zweite['meldung']);
    $protokollNachher = (int)$pdo->query("SELECT COUNT(*) FROM protokoll_ereignisse
                                          WHERE art = 'rundmail'")->fetchColumn();
    pruef('Genau ein Protokolleintrag', $protokollNachher - $protokollVorher === 1,
          $protokollVorher . ' -> ' . $protokollNachher);
} finally {
    foreach ($probeKonten as $id) { konto_loeschen($id, true, 'probe'); }
    ankuendigung_entfernen();
    app_state_loeschen(RUNDMAIL_K_ZULETZT);
}

/* ======================================================================== */
$pdo->exec('DELETE FROM mail_warteschlange');
foreach ($mpVorwerte as $mpK => $mpW) { app_state_setzen($mpK, $mpW); }
mp_aufraeumen();

echo "\n" . str_repeat('=', 74) . "\n";
printf("Mailprobe: %d Pruefungen, %d Befunde\n", $GEPRUEFT, count($BEFUNDE));
foreach ($BEFUNDE as $b) { echo "  - " . $b . "\n"; }
exit($BEFUNDE === [] ? 0 : 1);
