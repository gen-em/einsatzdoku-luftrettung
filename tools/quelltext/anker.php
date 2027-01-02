<?php
declare(strict_types=1);

/**
 * Ankerprüfung — trifft jeder Verweis auf Handbuch und Betreiberhandbuch eine
 * Stelle, die es gibt?
 *
 * Anlass: Nr. 188 — kein Prüfmittel misst Verweise zwischen Dokumenten
 *
 * WOFUER. Das „?" der Kopfleiste, Meldungen und gedruckte Blätter verweisen auf
 * einen Abschnitt der Hilfe. Die Sprungmarke bildet `doku_marke()` aus dem
 * Überschriftentext, und zwei gleiche Marken bekommen `-2`. Wer eine
 * Überschrift umformuliert, bricht damit still jeden Verweis darauf: Der
 * Browser springt nirgendwohin, und niemand merkt es. Die Linkprobe sieht das
 * nicht — sie prüft Parameter, keine Anker.
 *
 * DREI DINGE WERDEN GEMESSEN:
 *   1. Verweise `hilfe.php#…` und `betreiberhandbuch.php#…` aus `server/`.
 *   2. Verweise in den Dokumenten selbst, im eigenen und in das andere.
 *   3. Die Adressen, die auf Papier stehen (`ANKER_GEDRUCKT`). Ein Blatt an
 *      der Wand zieht niemand nach; die Adresse muss dauerhaft ankommen.
 *
 * WIE GEMESSEN WIRD: mit dem ECHTEN Weg. `doku_seite()` rendert so wie die
 * Seiten der Anwendung, und die Marken werden aus dem HTML gelesen — nicht in
 * einer zweiten Umsetzung nachgerechnet, die bei der nächsten Änderung an
 * `doku_marke()` still auseinanderläuft. Die Verweise aus `server/` kommen
 * bei PHP über den Tokenizer (nur Zeichenketten und HTML-Text, keine
 * Kommentare — dort stehen Beispiele wie `#abschnitt`), bei JavaScript mit
 * entfernten Kommentaren.
 *
 * WAS SIE NICHT SIEHT. Einen Anker, der zur Laufzeit zusammengesetzt wird
 * (`'hilfe.php#' . $marke`) — gezählt als DYNAMISCH und nicht gemeldet. Und ob
 * der Verweis auf die RICHTIGE Stelle zeigt: Sie prüft, dass es das Ziel gibt,
 * nicht, dass es passt.
 *
 * Aufruf:
 *   php tools/quelltext/anker.php
 *   php tools/quelltext/anker.php --selbstprobe
 *
 * Rückgabewert: 0 = jeder Verweis trifft · 1 = Befund · 2 = ein Dokument fehlt.
 */

$wurzel = dirname(__DIR__, 2);
require_once $wurzel . '/server/doku_lib.php';

/** Adressen, die auf gedruckten Blättern stehen und deshalb dauerhaft gelten. */
const ANKER_GEDRUCKT = [
    'Schlüsselblatt'         => 'betreiberhandbuch.php#das-schluesselblatt',
    'Codeblatt'              => 'hilfe.php#zweitfaktor',
    'Notfallblatt'           => 'hilfe.php#verschluesselung',
    'Schlüsselblatt, früher' => 'hilfe.php#das-schluesselblatt',
    'Codeblatt, früher'      => 'hilfe.php#3-1f-zweitfaktor',
    'Notfallblatt, früher'   => 'hilfe.php#5-verschluesselung-der-patientendaten-pflicht',
];

/**
 * Die Marken, die ein Dokument wirklich trägt — aus dem gerenderten HTML:
 * Überschriften und die Zusatzmarken umgezogener Abschnitte.
 */
function anker_marken(string $html): array
{
    preg_match_all('~<(?:h[1-6]|(?:span|p) class="doku-umzug") id="([^"]+)"~', $html, $m);
    return array_fill_keys($m[1], true);
}

/**
 * Die Verweise einer Datei: [[zeile, seite, marke], …]; `null` als Marke
 * heißt dynamisch zusammengesetzt.
 */
function anker_verweise(string $pfad, string $text): array
{
    $aus = [];
    $finde = static function (string $s, int $zeile) use (&$aus): void {
        if (preg_match_all('~\b((?:hilfe|betreiberhandbuch)\.php)#([A-Za-z0-9_-]*)~', $s, $m,
                           PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            foreach ($m as $t) {
                $z = $zeile + substr_count(substr($s, 0, $t[0][1]), "\n");
                $aus[] = [$z, $t[1][0], $t[2][0] === '' ? null : $t[2][0]];
            }
        }
    };
    if (str_ends_with($pfad, '.php')) {
        foreach (token_get_all($text) as $t) {
            if (!is_array($t)) { continue; }
            if (in_array($t[0], [T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE,
                                 T_INLINE_HTML], true)) {
                $finde($t[1], $t[2]);
            }
        }
    } else {
        $ohne = preg_replace_callback('~/\*.*?\*/|//[^\n]*~s',
            static fn(array $m): string => str_repeat("\n", substr_count($m[0], "\n")),
            $text) ?? $text;
        $finde($ohne, 1);
    }
    return $aus;
}

/** Alle Befunde über eine Liste von Dateien; `$marken` ist je Seite eine Menge. */
function anker_pruefen(array $dateien, array $marken): array
{
    $befunde = []; $zahl = 0; $dynamisch = 0;
    foreach ($dateien as $pfad => $text) {
        foreach (anker_verweise($pfad, $text) as [$zeile, $seite, $marke]) {
            if ($marke === null) { $dynamisch++; continue; }
            $zahl++;
            if (!isset($marken[$seite][$marke])) { $befunde[] = "$pfad:$zeile  $seite#$marke"; }
        }
    }
    return ['zahl' => $zahl, 'dynamisch' => $dynamisch, 'befunde' => $befunde];
}

/**
 * Die Verweise IN einem gerenderten Dokument, je `seite#marke`. Ein Ziel, das
 * nur aus `#marke` besteht, meint die eigene Seite; `data-ziel` ist das Ziel
 * eines umgezogenen Abschnitts.
 */
function anker_innen(string $eigene, string $html): array
{
    preg_match_all('~(?:href|data-ziel)="((?:hilfe|betreiberhandbuch)\.php)?#([^"]+)"~', $html, $m, PREG_SET_ORDER);
    return array_map(static fn(array $t): array => [$t[1] !== '' ? $t[1] : $eigene, $t[2]], $m);
}

if (in_array('--selbstprobe', $argv, true)) {
    /* EIN EINGEBAUTER FEHLER, UND ZWEI FALLEN. Die Probe ist erst dann etwas
     * wert, wenn sie einen falschen Anker ROT meldet — und einen Anker im
     * Kommentar sowie einen doppelten Titel richtig behandelt. */
    $html = '<h2 id="12-4-hintergrundjobs">x</h2><h4 id="speicher">a</h4><h4 id="speicher-2">b</h4>';
    $marken = ['hilfe.php' => anker_marken($html),
               'betreiberhandbuch.php' => anker_marken('<h2 id="status">s</h2><p class="doku-umzug" id="alt" data-ziel="x">')];
    $faelle = [
        ['ein treffender Anker ist grün',
         ['a.php' => '<a href="hilfe.php#12-4-hintergrundjobs">x</a>'], 0],
        ['ein falscher Anker ist rot',
         ['a.php' => '<a href="hilfe.php#12-4-hintergrundjob">x</a>'], 1],
        ['der zweite gleiche Titel trägt -2',
         ['a.php' => '<?php $x = "hilfe.php#speicher-2";'], 0],
        ['ein Anker im PHP-Kommentar zählt nicht',
         ['a.php' => "<?php /* hilfe.php#gibt-es-nicht */ \$x = 1;"], 0],
        ['ein Anker im JS-Kommentar zählt nicht',
         ['a.js' => "// hilfe.php#gibt-es-nicht\nvar x = 1;"], 0],
        ['ein Anker in einer JS-Zeichenkette zählt',
         ['a.js' => "var u = 'hilfe.php#gibt-es-nicht';"], 1],
        ['ein Anker ins Betreiberhandbuch zählt dort',
         ['a.php' => '<a href="betreiberhandbuch.php#status">x</a>'], 0],
        ['eine Marke der einen Seite gilt nicht auf der anderen',
         ['a.php' => '<a href="hilfe.php#status">x</a>'], 1],
        ['eine Zusatzmarke gilt',
         ['a.php' => '<a href="betreiberhandbuch.php#alt">x</a>'], 0],
    ];
    $ok = 0;
    foreach ($faelle as [$was, $dateien, $soll]) {
        $ist = count(anker_pruefen($dateien, $marken)['befunde']);
        $gut = $ist === $soll;
        $ok += $gut ? 1 : 0;
        printf("  [%s] %s (%d Befund%s)\n", $gut ? 'ok ' : 'FEHL', $was, $ist, $ist === 1 ? '' : 'e');
    }
    $innen = anker_innen('hilfe.php', '<a href="#a">a</a><a href="betreiberhandbuch.php#b">b</a><p data-ziel="betreiberhandbuch.php#c">');
    $gut = $innen === [['hilfe.php', 'a'], ['betreiberhandbuch.php', 'b'], ['betreiberhandbuch.php', 'c']];
    $ok += $gut ? 1 : 0;
    printf("  [%s] Verweise im Dokument: eigene Seite, andere Seite, umgezogen\n", $gut ? 'ok ' : 'FEHL');
    $alle = count($faelle) + 1;
    printf("Selbstprobe: %d von %d\n", $ok, $alle);
    exit($ok === $alle ? 0 : 1);
}

$html = []; $marken = [];
foreach (['handbuch', 'betreiberhandbuch'] as $name) {
    $seite = doku_seite($name);
    if ($seite === null) { fwrite(STDERR, DOKU_DATEIEN[$name] . " nicht gefunden.\n"); exit(2); }
    $html[DOKU_SEITEN[$name]]   = $seite['html'];
    $marken[DOKU_SEITEN[$name]] = anker_marken($seite['html']);
}

$dateien = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($wurzel . '/server',
          FilesystemIterator::SKIP_DOTS));
foreach ($it as $f) {
    $p = $f->getPathname();
    if (!preg_match('~\.(php|js)$~', $p)) { continue; }
    if (str_contains($p, '/vendor/') || str_contains($p, '/assets/fonts/')) { continue; }
    $dateien[substr($p, strlen($wurzel) + 1)] = (string)file_get_contents($p);
}
ksort($dateien);

$e = anker_pruefen($dateien, $marken);
$innen = 0;
foreach ($html as $eigene => $text) {
    foreach (anker_innen($eigene, $text) as [$seite, $marke]) {
        $innen++;
        if (!isset($marken[$seite][$marke])) { $e['befunde'][] = "im Dokument $eigene  $seite#$marke"; }
    }
}
foreach (ANKER_GEDRUCKT as $blatt => $adresse) {
    [$seite, $marke] = explode('#', $adresse);
    if (!isset($marken[$seite][$marke])) { $e['befunde'][] = "gedruckt auf $blatt  $adresse"; }
}
foreach ($e['befunde'] as $b) { echo "  FEHLT  $b\n"; }
printf("%d Verweise aus der Anwendung und %d in den Dokumenten, %d gedruckte Adressen, "
     . "gegen %d Marken im Handbuch und %d im Betreiberhandbuch: %d ohne Ziel, %d dynamisch\n",
       $e['zahl'], $innen, count(ANKER_GEDRUCKT), count($marken['hilfe.php']),
       count($marken['betreiberhandbuch.php']), count($e['befunde']), $e['dynamisch']);
exit($e['befunde'] === [] ? 0 : 1);
