<?php
declare(strict_types=1);
/**
 * Gemeinsame Layout-Bausteine: SEITENHUELLE, Topbar, Einsatztage-Leiste,
 * Fusszeile.
 *
 * Voraussetzung fuer alles ausser der Huelle: auth_guard.php ist geladen
 * ($userId, $userEmail, $userName) samt ist_admin() — die eine Rollenpruefung.
 * 
 *
 * DIESE DATEI HAT AUF OBERSTER EBENE KEINE ABHAENGIGKEIT, und das muss so
 * bleiben: install.php laedt sie VOR der Ersteinrichtung, zu einem Zeitpunkt,
 * an dem es weder config.php noch db.php gibt. Was eine Datenbank oder die
 * Konfiguration braucht, wird deshalb erst INNERHALB der jeweiligen Funktion
 * geladen (so wie ui_days_sidebar() es mit diensttag_lib.php haelt).
 */

/* ---------------------------------------------------------------------------
 * SEITENHUELLE
 *
 * WARUM ES SIE GIBT. Baute JEDE Seite ihren Kopf selbst, gaebe es
 * Dutzende Bloecke aus Doctype, <html>, <head> und der Eroeffnung des <body>,
 * nahezu gleich und doch uneinheitlich. Eine Aenderung am Viewport, an den
 * Stylesheets oder am Mobile-Menue waere damit eine vielfache Aenderung.
 * Hier ist sie eine einzige.
 *
 * ENTSCHIEDENE SCHREIBWEISEN (am Bestand ausgezaehlt):
 *   Viewport      "width=device-width,initial-scale=1" ohne Leerzeichen
 *                 (15 Seiten so, 10 mit Leerzeichen)
 *   Titeltrenner  Gedankenstrich "—" (15 Seiten so, 10 mit "·"). Das Konzept
 *                 hatte "·" vorgeschlagen und die Bestaetigung in der
 *                 Umsetzung verlangt — die Auszaehlung sagt das Gegenteil,
 *                 also gilt der Gedankenstrich.
 *
 * REIHENFOLGE IM KOPF (unveraendert gegenueber dem Bestand):
 *   charset · viewport · Titel · 'kopf' · Leaflet-CSS · style.css · Favicon
 * Leaflet-CSS steht VOR style.css, damit eigene Regeln die des Kartenwerks
 * ueberschreiben, und nur auf Kartenseiten.
 *
 * Schluessel von $o:
 *   titel    Pflicht. Der Wortlaut VOR dem Trenner; " — Gen-EM NAdoku" haengt
 *            diese Funktion an. Der Text wird hier maskiert — Aufrufer
 *            uebergeben Klartext, kein Markup.
 *   klasse   Klasse am <body> (z. B. 'anmeldung-body'); fehlt sie, hat das
 *            <body>-Element kein Attribut.
 *   karte    true  -> Leaflet-CSS zusaetzlich einbinden (nur Kartenseiten)
 *   stil     false -> style.css NICHT einbinden. Genau ein Aufrufer: der
 *            Einrichter, der seine Gestaltung im Kopf mitbringt (s. u.).
 *   kopf     Fertiges Markup, das unmittelbar nach dem Titel in den Kopf
 *            gehoert — <noscript>-Weiterleitung, eigenes <style>. Wird NICHT
 *            maskiert; der Aufrufer verantwortet den Inhalt.
 * ------------------------------------------------------------------------- */
function ui_seite_start(array $o): void
{
    /* DIE KOPFZEILEN STEHEN VOR DER ERSTEN AUSGABEZEILE.
     *
     * Hier und nicht in jeder Seite: Diese Huelle ist die eine Stelle, durch
     * die jede Seite laeuft. Drei Stellen erzeugen
     * eine eigene Huelle (`wartung_lib.php`, `betrieb_schluesselblatt.php`,
     * `apk.php`); die rufen `kopfzeilen_seite()` selbst.
     *
     * `headers_sent()` faengt den Fall ab, dass ein Aufrufer schon etwas
     * ausgegeben hat — dann waere ein `header()` eine Warnung im Protokoll
     * und sonst nichts. */
    require_once __DIR__ . '/kopfzeilen_lib.php';
    kopfzeilen_seite();

    /* Zeilenweise zusammengesetzt statt als Vorlage mit eingestreutem PHP:
       Bedingte Zeilen in einer Vorlage bringen ein Durcheinander aus
       geschluckten Zeilenumbruechen mit sich (PHP frisst den Umbruch direkt
       nach jedem "?>"). So steht hier, was ausgegeben wird, und zwar genau
       einmal je Zeile. */
    $zeilen = [
        '<!doctype html>',
        /* data-webversion traegt den Erkennungswert fuer die Symbolverweise
         * in den Browser: ui_symbol() in PHP und edSymbol() in
         * assets/symbol.js muessen dieselbe Zeichenkette erzeugen, und im
         * Browser gibt es keine Aenderungszeit einer Datei. Steht die
         * Konstante nicht bereit (der Einrichter laeuft vor config.php),
         * bleibt das Attribut leer und die Verweise laufen ohne
         * Erkennungswert — richtig, denn der Einrichter laeuft genau einmal. */
        '<html lang="de" data-webversion="'
            . (defined('WEB_VERSION') ? ui_e(WEB_VERSION) : '') . '"'
            /* DIE DARSTELLUNG DES KONTOS (MA-07): `data-theme="light"` oder
             * `"dark"`, wenn das Konto im Profil eine Wahl getroffen hat —
             * serverseitig, damit nichts hell aufblitzt. Ohne Wahl und ohne
             * Sitzung kein Attribut; dann folgt das Stylesheet dem Geraet. */
            . (function_exists('darstellung_attribut') && darstellung_attribut() !== ''
                ? ' data-theme="' . darstellung_attribut() . '"' : '')
            . '>',
        '<head>',
        '<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">',
        /* DER VORSATZ „[Staging] ": Der Reiter im Browser
         * ist oft das Einzige, was man von einer Seite sieht, und zwei Reiter
         * mit derselben Beschriftung sind zwei Anlagen, die man verwechselt. */
        '<title>' . ui_e(ui_umgebung_praefix() . (string)$o['titel']) . ' — '
            . ui_e(ui_instanz_kurz()) . '</title>',
    ];
    if (!empty($o['kopf'])) {
        $zeilen[] = rtrim((string)$o['kopf'], "\n");
    }
    if (!empty($o['karte'])) {
        $zeilen[] = '<link rel="stylesheet" href="' . ui_asset('assets/vendor/leaflet/leaflet.css') . '">';
    }
    if (($o['stil'] ?? true) !== false) {
        $zeilen[] = '<link rel="stylesheet" href="' . ui_asset('assets/style.css') . '">';
    }
    $zeilen[] = ui_favicon();

    /* `assets/api.js` (EdApi) STEHT IM KOPF, und zwar auf JEDER Seite.
     *
     * ES STAND ZUERST IN DER IMMER-LISTE von ui_geruest_ende(), mit dem
     * Kommentar, das trage schon, weil jeder EdApi-Aufruf in einem Zuhoerer
     * stecke. DIESE ANNAHME WAR FALSCH, und ein Gegenleser hat sie mit
     * Zeilennummern widerlegt: Auf `einstellungen.php` und `import.php`
     * steht `ui_geruest_ende()` NACH den Seitenskripten (Z. 4672 bzw. 354),
     * und auf genau diesen beiden laeuft `unlock.js` seinen Sendeweg zur
     * LADEZEIT — `ck()` bzw. `sperrstatus()` fuehren ueber
     * `ensureContentKey()` nach `loeseVormerkung()`. `EdApi` waere dort
     * undefiniert gewesen, und der ReferenceError waere in einen
     * ABSICHTLICH STILLEN catch gefallen: Die KDF-Anhebung haette auf zwei
     * Seiten aufgehoert zu laufen, ohne dass irgendwo etwas erschienen
     * waere.
     *
     * Im Kopf gibt es die Frage nicht mehr. Die Datei haengt an nichts
     * (kein DOM, kein anderes Skript), legt nur `window.EdApi` an und ist
     * klein genug, dass ihr Abruf den Seitenaufbau nicht aufhaelt.
     *
     * WER EINEN WEITEREN BAUSTEIN HIERHER ZIEHT, pruefe beides nach: Haengt
     * er wirklich an nichts, und braucht ihn wirklich jede Seite? Der Kopf
     * ist kein Ablageplatz, sondern die Antwort auf eine Reihenfolgefrage. */
    $zeilen[] = '<script src="' . ui_asset('assets/api.js') . '"></script>';

    /* `assets/format.js` (EdFormat) STEHT AUS DEMSELBEN GRUND HIER.
     * Es setzt `window.EdFormat` und haengt an nichts.
     * Seine Verbraucher sind ueber die Seiten verstreut -- die
     * Einsatztabelle (`missiontable.js`, auf Suche und Zeitraum), die
     * Einsatzansicht, die Startseite, der Export --, und
     * `missiontable.js` liest seine Abhaengigkeiten zur LADEZEIT.
     * Dieselbe Falle also wie bei `api.js`, nur eine Datei weiter; im Kopf
     * gibt es sie nicht.
     *
     * DIE REGEL, nach der beide hier stehen: Wer `window.X` setzt, an
     * nichts haengt und von mehr als einer Seite gebraucht wird, gehoert
     * in den Kopf. Alles andere in die Immer-Liste oder zur Seite. */
    $zeilen[] = '<script src="' . ui_asset('assets/format.js') . '"></script>';

    /* `assets/html.js` (EdHtml: Maskierung und das Meldungs-Markup) NACH
     * DERSELBEN REGEL: Es setzt `window.EdHtml`, haengt
     * an nichts — `edSymbol()` liest es erst beim Aufruf — und wird von mehr
     * als einer Seite gebraucht. Sonst hinge `unlock.js`, das ueber
     * `EdHtml.meldung()` meldet, an einer Zeile, die jede Seite mit
     * `ui_krypto_bootstrap()` von Hand setzen muesste — eine neue Seite
     * vergaesse es still. */
    $zeilen[] = '<script src="' . ui_asset('assets/html.js') . '"></script>';
    $zeilen[] = '</head>';

    $klasse = (string)($o['klasse'] ?? '');
    $zeilen[] = '<body' . ($klasse !== '' ? ' class="' . ui_e($klasse) . '"' : '') . '>';
    /* Der Symbolvorrat steht als ERSTES im <body>, damit jedes ui_symbol()
     * danach auf ihn verweisen kann (`ui_symbolvorrat()`). */
    $zeilen[] = ui_symbolvorrat();

    echo implode("\n", $zeilen), "\n";
}

/**
 * Gegenstueck zu ui_seite_start(): Seitenabschluss.
 *
 * Es ist bewusst wenig: Die Fusszeile hat mit ui_footer() ihren eigenen
 * Baustein, und der steht auf den meisten Seiten INNERHALB des Inhalts — er
 * laesst sich hier nicht mit erledigen, ohne die Seiten umzubauen. Was bleibt,
 * ist der Abschluss selbst und eine Ablage fuer Skripte, die ganz zuletzt
 * kommen.
 *
 * Schluessel von $o:
 *   skripte  Liste von Asset-Pfaden, die als <script src> vor </body> stehen.
 *            Fuer alles Weitere (defer, Modul, Inline-Code) schreibt die Seite
 *            ihr Markup weiterhin selbst — vor dem Aufruf.
 */
function ui_seite_ende(array $o = []): void
{
    $zeilen = [];
    foreach ((array)($o['skripte'] ?? []) as $s) {
        $zeilen[] = '<script src="' . ui_asset((string)$s) . '"></script>';
    }
    $zeilen[] = '</body>';
    $zeilen[] = '</html>';
    echo implode("\n", $zeilen), "\n";
}

/**
 * Adresse einer statischen Datei — mit Erkennungswert, wenn es einen gibt.
 *
 * asset() und favicon_tags() stehen in db.php, und db.php laedt die
 * config.php. Der Einrichter laeuft aber VOR der Ersteinrichtung: Dort gibt es
 * beides noch nicht. Die Huelle darf an dieser Stelle also nichts voraussetzen.
 * Ohne asset() fehlt nur der Erkennungswert an der
 * Adresse — der Verweis stimmt trotzdem, und der Einrichter laeuft genau
 * einmal, hat also nichts zwischenzuspeichern.
 */
function ui_asset(string $pfad): string
{
    return function_exists('asset') ? asset($pfad) : $pfad;
}

/** Maskierung — e() aus db.php, wo es sie gibt (s. ui_asset()). */
function ui_e(string $s): string
{
    return function_exists('e') ? e($s) : htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

/**
 * Der Kurzname dieser Installation — instanz_kurz(), wo es sie gibt.
 *
 * Dasselbe Muster wie ui_asset(): `install.php` laedt diese Datei VOR der
 * Ersteinrichtung, und dann gibt es weder Datenbank noch `app_state`. Der
 * Rueckfall ist die Vorgabe, nicht ein leerer Titel.
 */
function ui_instanz_kurz(): string
{
    if (function_exists('instanz_kurz')) { return instanz_kurz(); }
    return defined('INSTANZ_KURZ_VORGABE') ? INSTANZ_KURZ_VORGABE : 'Gen-EM NAdoku';
}

/**
 * Das Etikett dieser Anlage — `umgebung()`, oder `null`.
 *
 * `umgebung_lib.php` laedt nur `konfig_lib.php`, und die laedt nichts; beide
 * vertragen den Einrichter vor `config.php` (dann gibt es kein Etikett). Das
 * `require_once` steht trotzdem HIER und nicht oben in der Datei: Diese Datei
 * hat auf oberster Ebene keine Abhaengigkeit, und das bleibt so.
 */
function ui_umgebung(): ?array
{
    require_once __DIR__ . '/umgebung_lib.php';
    return umgebung();
}

/** „[Staging] " oder leer — siehe `umgebung_praefix()`. */
function ui_umgebung_praefix(): string
{
    require_once __DIR__ . '/umgebung_lib.php';
    return umgebung_praefix();
}

/** Favicon-Verweise — favicon_tags() aus db.php, wo es sie gibt (s. ui_asset()). */
function ui_favicon(): string
{
    if (function_exists('favicon_tags')) { return favicon_tags(); }
    // Rueckfall ohne config.php: seitenrelativ. Der Einrichter liegt im selben
    // Verzeichnis wie die Anwendung, damit zeigen die Pfade richtig.
    return '<link rel="icon" type="image/svg+xml" href="assets/images/favicon-nadoku-hubschrauber.svg">' . "\n"
         . '<link rel="icon" type="image/png" sizes="32x32" href="assets/images/favicon-nadoku-hubschrauber-32.png">' . "\n"
         . '<link rel="icon" href="favicon.ico">'
         . '<link rel="apple-touch-icon" href="assets/images/apple-touch-nadoku-hubschrauber.png">' . "\n"
         . '<link rel="manifest" href="assets/images/nadoku-hubschrauber.webmanifest">';
}

/**
 * SYMBOLE — ein Zeichen, eine Datei, ein Aufruf.
 *
 * WARUM ES SIE GIBT. Der Bestand trug seine Zeichen an vier
 * verschiedenen Orten: fuenf Inline-SVG mit Pfaddaten mitten im PHP und JS
 * (das Zahnrad zweimal, der Karten-Pin sogar wortgleich in zwei Dateien), rund
 * zwoelf Unicode-Zeichen als Symbol (▸ ▾ ✓ ⚠ ★ ◌ ← + –) und die Emoji 🚁 und
 * 🚑 als Artkennzeichen. Die Emoji waren dabei das Schlimmste: Sie werden je
 * Betriebssystem in anderer Zeichnung, Farbe und Groesse gerendert, lassen
 * sich weder faerben noch auf Kontrast pruefen — und in der Tagesleiste, den
 * Tabellen und der Rettungsmittel-Auswahl waren sie die einzige Artauskunft
 * neben dem Tooltip.
 *
 * Jetzt liegt jedes Zeichen als eigene Datei unter assets/images/symbole/,
 * 24 x 24, Strich 2 px, Farbe ueber currentColor. Grundlage ist Tabler Icons
 * (MIT, Lizenztext liegt daneben); ein Zeichen (Luftlinie) ist ein eigener
 * Entwurf im selben Stil. Die Zuordnung Datei -> Tabler-Name -> Verwendung
 * steht in LIESMICH.md im selben Ordner.
 *
 * EINBINDUNG PER VERWEIS AUF DEN VORRAT DER SEITE. Steht der Symbolvorrat
 * (`ui_symbolvorrat()`, das erste Element im <body> jeder Seite aus
 * `ui_seite_start()`), zeigt das <use> auf `#sym-name` in derselben Seite.
 * Sonst — Seiten mit eigener Huelle, Bruchstuecke — holt es wie zuvor das
 * <g id="i"> aus der Datei. Die Dateien bleiben einzeln am PC zu oeffnen
 * und zu aendern, und es gibt keinen Bauschritt: Der Vorrat entsteht bei
 * jeder Anfrage aus ihnen. Warum nicht der Dateiverweis allein: Fuer
 * JEDES <use> auf eine fremde Datei baut der Browser ein eigenes
 * SVG-Dokument, und die Tagesleiste traegt rund 500 davon. Gemessen bei
 * Drossel 6×: die Nachbearbeitung 1,78 s → 0,85 s bis
 * `DOMContentLoaded`, Einsatz und Diensttag rund 20 % schneller.
 *
 * DIE STRICHATTRIBUTE STEHEN IM STYLESHEET (.symbol), nicht hier: Der Verweis
 * holt das <g>, nicht das <svg> darum, und die Attribute fill/stroke stehen in
 * der Datei am <svg>. Ohne den Ersatz in .symbol malte der Browser schwarze
 * Klumpen. Details im Stylesheet, Abschnitt 3.
 *
 * DER ERKENNUNGSWERT IST WEB_VERSION, nicht die Aenderungszeit der Datei —
 * anders als bei asset(). Grund: edSymbol() in assets/symbol.js muss dieselbe
 * Zeichenkette erzeugen wie diese Funktion, und im Browser gibt es keine
 * Aenderungszeit. WEB_VERSION steigt bei jeder Auslieferung ohnehin (CLAUDE.md
 * Abschnitt 2), damit ist der Zwischenspeicher zuverlaessig erneuert.
 *
 * @param string      $name     Dateiname ohne Endung, z. B. 'haus'
 * @param string      $klassen  zusaetzliche Klassen: 'symbol-gross',
 *                              'symbol-links' …
 * @param string|null $titel    Wenn gesetzt, ist das Symbol fuer Screenreader
 *                              sichtbar und traegt diesen Namen. Ohne Titel
 *                              gilt es als Schmuck (aria-hidden) — richtig
 *                              ueberall dort, wo daneben Text steht.
 */
function ui_symbol(string $name, string $klassen = '', ?string $titel = null): string
{
    if (ui_symbolvorrat_steht() && isset(ui_symbolvorrat_inhalt()[$name])) {
        $pfad = '#sym-' . $name;
    } else {
        $v = defined('WEB_VERSION') ? WEB_VERSION : '';
        $pfad = 'assets/images/symbole/' . $name . '.svg' . ($v !== '' ? '?v=' . $v : '') . '#i';
    }
    $k = 'symbol' . ($klassen !== '' ? ' ' . $klassen : '');

    $a = '<svg class="' . ui_e($k) . '" viewBox="0 0 24 24" focusable="false"';
    $a .= $titel === null
        ? ' aria-hidden="true">'
        : ' role="img"><title>' . ui_e($titel) . '</title>';
    return $a . '<use href="' . ui_e($pfad) . '"></use></svg>';
}

/**
 * Die Symbole als Vorrat: Name => Inhalt des <g id="i"> der Datei.
 *
 * Gelesen einmal je Anfrage aus `assets/images/symbole/*.svg`. Eine Datei,
 * die das <g id="i"> nicht traegt, fehlt im Vorrat; ihr Symbol nimmt dann
 * den Dateiverweis (`ui_symbol()`), statt leer zu bleiben.
 *
 * @return array<string,string>
 */
function ui_symbolvorrat_inhalt(): array
{
    static $vorrat = null;
    if ($vorrat !== null) { return $vorrat; }
    $vorrat = [];
    foreach (glob(__DIR__ . '/assets/images/symbole/*.svg') ?: [] as $datei) {
        $name = basename($datei, '.svg');
        if (!preg_match('/^[a-z0-9-]+\z/', $name)) { continue; }
        $text = (string)@file_get_contents($datei);
        if (preg_match('~<g id="i">(.*?)</g>\s*</svg>~s', $text, $m)) {
            $vorrat[$name] = trim($m[1]);
        }
    }
    ksort($vorrat);
    return $vorrat;
}

/**
 * Steht der Vorrat in dieser Seite? Gesetzt von `ui_symbolvorrat()`.
 */
function ui_symbolvorrat_steht(bool $setzen = false): bool
{
    static $steht = false;
    if ($setzen) { $steht = true; }
    return $steht;
}

/**
 * Der Symbolvorrat der Seite: ein unsichtbares <svg> mit je einem <symbol>
 * je Datei, `id="sym-name"`.
 *
 * WARUM ALLE UND NICHT NUR DIE GEBRAUCHTEN: `edSymbol()` in
 * `assets/symbol.js` baut Symbole auch nachtraeglich im Browser, und welche,
 * weiss die Seite beim Ausgeben nicht. Alle 58 sind rund 17 kB, gepackt ein
 * Bruchteil davon.
 *
 * DAS <symbol> TRAEGT KEINE STRICHATTRIBUTE, ebenso wenig wie das <g> in
 * der Datei: Sie kommen aus `.symbol` im Stylesheet und fliessen ueber das
 * <use> hinein. Stuenden sie hier, gewaennen sie gegen das Stylesheet.
 *
 * VERBORGEN UEBER DAS SVG-ATTRIBUT `display="none"`, nicht ueber eine Regel
 * im Stylesheet: Ein <symbol> wird nur ueber das <use> gezeichnet, und das
 * tun Chromium, Firefox und WebKit auch aus einem verborgenen Vorrat
 * (gemessen: alle Symbole mit Flaeche, Bilder pixelgleich). Ein absolut
 * gesetzter Vorrat statt dessen verschob in Chromium die Kantenglaettung
 * einer Knopfecke um drei Pixel.
 *
 * Einmal je Seite; ein zweiter Aufruf gibt nichts aus.
 */
function ui_symbolvorrat(): string
{
    if (ui_symbolvorrat_steht()) { return ''; }
    $vorrat = ui_symbolvorrat_inhalt();
    if ($vorrat === []) { return ''; }
    ui_symbolvorrat_steht(true);
    $teile = [];
    foreach ($vorrat as $name => $inhalt) {
        $teile[] = '<symbol id="sym-' . $name . '" viewBox="0 0 24 24">' . $inhalt . '</symbol>';
    }
    return '<svg display="none" aria-hidden="true" focusable="false">'
         . implode('', $teile) . '</svg>';
}

/* ===========================================================================
 * BAUSTEINE
 *
 * Ab hier steht das Gerüst der Oberfläche und der Vorrat, aus dem jede Seite
 * gebaut wird. Die Regel dazu ist knapp und gilt ohne Ausnahme:
 *
 *   Eine Seite setzt vorhandene Bausteine zusammen und definiert nichts
 *   Eigenes. Ein neuer Baustein wird vorher beschrieben, mit Mockup
 *   vorgelegt, freigegeben und in docs/Design.md aufgenommen
 *   (CLAUDE.md Abschnitt 9).
 *
 * WARUM DAS HIER STEHT UND NICHT IN DEN SEITEN. Baute jede Seite ihre
 * Karten, Zeilen, Knöpfe und Meldungen selbst, waere das Ergebnis — so war
 * es gemessen —
 * sechs Schaltflächenvarianten für vier Bedeutungen, zwei Farben für dieselbe
 * Handlung („Bearbeiten" orange in der Einsatzansicht, gelb in den
 * Stammdaten) und eine Mindesttrefferfläche, die keine Zeilenaktion erreichte.
 * Nicht aus Nachlässigkeit — sondern weil es keine Stelle gab, an der ein Knopf
 * EINMAL beschrieben waere.
 *
 * DIE JS-ERZEUGER BENUTZEN DIESELBEN KLASSEN. Große Teile der Oberfläche
 * entstehen erst im Browser (missiontable.js, die Reiter der Einstellungen,
 * die Feldliste der Einsatzansicht). Wer hier eine Klasse ändert, ändert sie
 * dort mit; die Vollständigkeitsprüfung meldet jede Klasse, die nur an einer
 * der beiden Stellen vorkommt.
 * ======================================================================== */

/**
 * Merkzettel: Steht auf dieser Seite die Diensttage-Leiste?
 *
 * ui_geruest_start() trägt es ein, ui_geruest_ende() liest es — damit
 * daylist.js nur dort mitkommt, wo es ein Akkordeon zu verkoppeln gibt.
 */
function ui_hat_tagesleiste(?bool $setzen = null): bool
{
    static $ja = false;
    if ($setzen !== null) { $ja = $setzen; }
    return $ja;
}

/**
 * Dasselbe für die Einstellungsleiste — sie braucht `assets/menue.js`
 * (Akkordeonzustand der drei Blöcke).
 */
/**
 * Merkt sich, ob das Gerüst eine Rahmenkarte geöffnet hat (Konzept OF,
 * NV-02) — `ui_leiste_ende()` schließt dann die Leistenspalte mit,
 * `ui_geruest_ende()` die Karte. Eine Seite ohne Leiste hat keine.
 */
function ui_hat_rahmenkarte(?bool $setzen = null): bool
{
    static $hat = false;
    if ($setzen !== null) { $hat = $setzen; }
    return $hat;
}

function ui_hat_menueleiste(?bool $setzen = null): bool
{
    static $ja = false;
    if ($setzen !== null) { $ja = $setzen; }
    return $ja;
}

/** Anzeigename der angemeldeten Person — Name, sonst E-Mail. */
function ui_user_label(): string {
    global $userName, $userEmail;
    return ($userName !== null && $userName !== '') ? $userName : (string)$userEmail;
}

/**
 * Pfad zur Produktmarke: auf dunkler Fläche (Kopfleiste) die Fassung
 * „farbig-negativ" (Grundform Schnee, Federfarben bleiben), auf heller die
 * farbige (Grundform Dunkelblau). Bis Schritt 26 hieß die dunkle Fassung
 * „weiß" und war es ganz; die weiße gibt es weiter, für Flächen in
 * Gründerfarben, und die Anwendung braucht sie nicht.
 *
 * Die Wahl je Profil (Standard / Hubschrauber / Fahrzeug /
 * wechselnd) steht in `users.logo_wahl` und wird bei der
 * Anmeldung EINMAL aufgelöst (session_lib.php). Diese Funktion liest nur
 * das Ergebnis — eine Zuweisung und keine Suche über 25 Seiten.
 */
function ui_logo(bool $aufDunkel = false): string
{
    /* Es entscheidet logo_stamm() (session_lib.php) — dieselbe
     * Stelle, die auch favicon_tags() fragt. So können Kopfleiste und
     * Browser-Symbol nicht auseinanderlaufen. Ohne Sitzung
     * (Anmeldung, Einrichter) liefert sie den Standard. */
    $stamm = function_exists('logo_stamm') ? logo_stamm() : 'nadoku-hubschrauber';
    return ui_asset('assets/images/' . $stamm . ($aufDunkel ? '-farbig-negativ' : '-farbig') . '.svg');
}


/**
 * Bildmasse des gewaehlten Logos bei gegebener Hoehe: ['breite' => …, 'hoehe' => …].
 *
 * WARUM DIE BREITE NICHT FEST STEHEN DARF. Ein festes `width="54"
 * height="34"` fuer BEIDE Logos passt nur zum Luftlogo (54:34); das
 * Bodenlogo ist 420:335 und damit nur 42,6 px breit. Der Browser
 * reservierte einen Kasten, in den das Bild nicht passt, und rueckte beim
 * Laden nach: ein Layoutsprung, den man nur sieht,
 * wenn man darauf wartet.
 *
 * Die Verhaeltnisse stehen HIER als Zahlen und nicht im Stylesheet: Sie sind
 * eine Eigenschaft der DATEI, nicht der Gestaltung, und `width`/`height` am
 * Bild-Tag sind das einzige, was der Browser VOR dem Laden kennt.
 */
function ui_logo_masse(int $hoehe): array
{
    $stamm = function_exists('logo_stamm') ? logo_stamm() : 'nadoku-hubschrauber';
    /* Rahmen der SVG, nach dem Beschnitt deckungsgleich mit der
     * Zeichnung: Luft 400,16 x 249,81 · Boden 420 x 335. */
    $verhaeltnis = str_contains($stamm, 'nef') ? 420 / 335 : 400.16 / 249.81;
    return ['breite' => (int)round($hoehe * $verhaeltnis), 'hoehe' => $hoehe];
}


/**
 * Artzeichen eines Diensttags — Symbol mit Textalternative.
 *
 * Die EINE Stelle, an der aus `days.kind` ein sichtbares Zeichen wird. Die
 * Zeichnung kommt aus dem Symbolvorrat.
 * 
 *
 * WO KEIN SVG HINEINPASST — in einem <option> etwa —, nimmt man nicht dieses
 * Markup, sondern das WORT aus dt_art_symbol()['text'].
 */
function ui_artzeichen(?string $kind, string $klassen = '', ?string $typ = null): string
{
    require_once __DIR__ . '/diensttag_lib.php';
    /* DER TYP STEHT AN DRITTER STELLE, nicht an zweiter. `$klassen` ist die
     * dokumentierte zweite Stelle (`docs/Design.md` 9.15) — wer den Typ dorthin
     * schoebe, braeche jeden kuenftigen Aufruf mit Klassen, ohne dass etwas
     * meldet. Alle sechs Aufrufer uebergeben ihn:
     * Leiste, Papierkorb, Diensttag loeschen, Zusammenfuehren, Nachbearbeitung
     * und die Stammdatenliste. NULL bleibt zulaessig und bedeutet „kein Typ
     * bekannt" — dann zeichnet die Betriebsart. */
    $sym = dt_art_symbol($kind, $typ);
    /* OHNE DIE KLASSE `artzeichen`. Sie stammt aus der Zeit, als das
     * Artzeichen ein EMOJI war, und war dessen Korsett:
     * `width:1.4em;text-align:center;font-size:1.05em;cursor:help`. Heute
     * kommt das Zeichen aus dem Symbolvorrat und bringt seine Groesse
     * selbst mit; im neuen Stylesheet hatte die Klasse folgerichtig keine Regel
     * mehr. Eine Klasse ohne Regel im Markup ist kein Schaden, aber auch keine
     * Auskunft — und die naechste, die sie wieder mit Leben fuellt, baut das
     * Korsett um ein SVG. Auf der Streichliste. */
    return ui_symbol($sym['symbol'], trim($klassen), $sym['text']);
}


/* ---------------------------------------------------------------------------
 * KOPFLEISTE  (.kopf)
 *
 * Mobil: Menüknopf links, Logo und Name in der Mitte, Zahnrad rechts.
 * Ab 1024: Logo, Name und Nutzername links; rechts „Startseite" und „Suche"
 * mit Symbol (aktiv mit Strich in blau 300) und das Zahnrad.
 *
 * Der Menüpunkt heißt STARTSEITE, nicht „Übersicht" — im Suchmenü
 * daneben war „Übersicht" missverständlich. Der Seitentitel bleibt
 * „Tagesübersicht", wie das Handbuch ihn nennt.
 *
 * Die Kopfleiste bleibt voll breit; ihr Inhalt sitzt auf demselben Raster wie
 * Leiste und Inhalt darunter.
 *
 * $o: aktiv   'start' | 'suche' | 'einstellungen' | ''
 *     menue   false = kein Menüknopf und kein Zahnrad (öffentliche Hülle)
 *     zurueck ['text' => …, 'href' => …] statt der Hauptpunkte (öffentlich)
 * ------------------------------------------------------------------------ */
/**
 * Die Handbuchmarke eines Menüpunkts der Einstellungen (Konzept OF, E-OF-56).
 *
 * DAS „?" DER KOPFLEISTE ÖFFNET DAS KAPITEL DER SEITE, nicht das ganze
 * Handbuch — und deshalb steht in den Seiten kein „Handbuch: …" mehr
 * (E-OF-02). Die Marken stehen hier als ganzer Verweis `hilfe.php#…`, damit
 * der Riegel `anker` sie findet und jedes Ziel hält. Die Schlüssel sind die
 * des Menüs (`ui_einstellungen_punkte()`); eine Seite mit eigenem Kapitel
 * (Kontoseite, Sicherheit) gibt ihre Marke selbst an `ui_geruest_start()`.
 * Ohne Marke führt das „?" auf das ganze Handbuch.
 */
function ui_hilfe_marke(string $menue): ?string
{
    $marken = [
        ''                        => 'hilfe.php#3-die-web-oberflaeche-ueberblick',
        'profil'                  => 'hilfe.php#3-1a-profil-name-adresse-logo-und-darstellung',
        'geraete'                 => 'hilfe.php#10-geraete',
        'standorte'               => 'hilfe.php#9-stammdaten-standorte-und-rettungsmittel',
        'backup'                  => 'hilfe.php#6-backup',
        'import'                  => 'hilfe.php#7-import-und-export',
        'admin'                   => 'hilfe.php#11-2-die-liste-der-nutzerinnen',
        'admin_sicherungen'       => 'hilfe.php#11-4-konto-backups',
        'admin_installation'      => 'hilfe.php#11-5-installation',
        'admin_rechtstexte'       => 'hilfe.php#11-5a-rechtstexte',
        'admin_protokoll'         => 'hilfe.php#11-7-protokoll',
        'betrieb_status'          => 'hilfe.php#12-1-status',
        'betrieb_statistik'       => 'hilfe.php#12-2-statistik',
        'betrieb_updates'         => 'hilfe.php#12-3-updates',
        'betrieb_jobs'            => 'hilfe.php#12-4-hintergrundjobs',
        'betrieb_server'          => 'hilfe.php#12-5-servereinstellungen',
        'admin_komplettsicherung' => 'hilfe.php#12-6-komplett-backup',
    ];
    return $marken[$menue] ?? null;
}

function ui_kopf(array $o = []): void
{
    $aktiv  = (string)($o['aktiv'] ?? '');
    $hilfe  = (string)($o['hilfe'] ?? '') !== '' ? (string)$o['hilfe'] : 'hilfe.php';
    $menue  = ($o['menue'] ?? true) !== false;
    $zurueck = $o['zurueck'] ?? null;
    /* DIE FARBE DER UMGEBUNG. Eine Stelle fuer
     * jede Seite mit Kopfleiste. `farbe` ist eine geschlossene Liste, und
     * heute steht darin nur `rot` — ein unbekannter Wert kommt aus
     * `umgebung()` schon als `rot` zurueck und steht auf der Statusseite. */
    $umgebung = ui_umgebung();
    $kopfKlasse = 'kopf' . ($umgebung !== null ? ' kopf-umgebung' : '');
    ?>
<header class="<?= $kopfKlasse ?>">
  <div class="kopf-innen">
    <?php if ($menue): ?>
    <button type="button" class="knopf knopf-symbol kopf-menue" data-schublade="auf"
            aria-expanded="false" aria-controls="leiste" aria-label="Menü öffnen">
      <?= ui_symbol('menu', 'symbol-gross') ?>
    </button>
    <?php endif; ?>

    <a class="kopf-marke" href="index.php">
      <?php $lm = ui_logo_masse(34); ?>
      <img src="<?= ui_e(ui_logo(true)) ?>" alt=""
           width="<?= $lm['breite'] ?>" height="<?= $lm['hoehe'] ?>">
      <span class="kopf-name"><?= ui_e(ui_instanz_kurz()) ?></span>
      <?php if ($menue): ?><span class="kopf-nutzer"><?= ui_e(ui_user_label()) ?></span><?php endif; ?>
    </a>

    <nav class="kopf-punkte" aria-label="Hauptbereiche">
      <?php if ($zurueck !== null): ?>
        <a class="kopf-punkt kopf-zurueck" href="<?= ui_e((string)$zurueck['href']) ?>">
          <?= ui_symbol('zurueck') ?><span><?= ui_e((string)$zurueck['text']) ?></span>
        </a>
      <?php elseif ($menue): ?>
        <a class="kopf-punkt<?= $aktiv === 'start' ? ' aktiv' : '' ?>" href="index.php"
           <?= $aktiv === 'start' ? 'aria-current="page"' : '' ?>>
          <?= ui_symbol('kalender') ?><span>Startseite</span>
        </a>
        <a class="kopf-punkt<?= $aktiv === 'suche' ? ' aktiv' : '' ?>" href="suche.php"
           <?= $aktiv === 'suche' ? 'aria-current="page"' : '' ?>>
          <?= ui_symbol('lupe') ?><span>Suche</span>
        </a>
        <?php /* HILFE LINKS VOM ZAHNRAD. Auf dem Handy
                 bleibt er stehen — anders als „Startseite" und „Suche", die
                 dort in die Schublade wandern: Ein Fragezeichen ist 24 px
                 breit und der eine Knopf, den jemand sucht, der gerade nicht
                 weiterweiss. Genau dann will man nicht erst ein Menue
                 aufziehen. */ ?>
        <a class="knopf knopf-symbol kopf-hilfe<?= $aktiv === 'hilfe' ? ' aktiv' : '' ?>"
           href="<?= ui_e($hilfe) ?>" aria-label="Hilfe und Handbuch"
           <?= $aktiv === 'hilfe' ? 'aria-current="page"' : '' ?>>
          <?= ui_symbol('hilfe', 'symbol-gross') ?>
        </a>
        <?php /* MOND UND SONNE (Konzept OF, OF-08, E-OF-09): zwischen „?" und
                 Zahnrad, nur angemeldet und nur bei Umschalter oder Folgt
                 System (`darstellung_umschalter()`). Beide Zeichen stehen im
                 Knopf, das Stylesheet zeigt das passende — so stimmt das Bild
                 schon vor jedem Skript, auch wenn das Geraet entscheidet.
                 Name und `aria-pressed` setzt `assets/darstellung.js`, weil
                 nur der Browser weiss, was das Geraet will. */
              if (function_exists('darstellung_umschalter') && darstellung_umschalter()):
                  $dunkel = darstellung_attribut() === 'dark'; ?>
        <button type="button" class="knopf knopf-symbol kopf-darstellung" data-darstellung
                aria-pressed="<?= $dunkel ? 'true' : 'false' ?>"
                aria-label="<?= $dunkel ? 'Dunkel aus' : 'Dunkel ein' ?>">
          <?= ui_symbol('mond', 'symbol-gross symbol-mond') ?>
          <?= ui_symbol('sonne', 'symbol-gross symbol-sonne') ?>
        </button>
        <?php endif; ?>
        <a class="knopf knopf-symbol kopf-zahnrad<?= $aktiv === 'einstellungen' ? ' aktiv' : '' ?>"
           href="einstellungen.php" aria-label="Einstellungen"
           <?= $aktiv === 'einstellungen' ? 'aria-current="page"' : '' ?>>
          <?= ui_symbol('zahnrad', 'symbol-gross') ?>
        </a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<?php }


/* ---------------------------------------------------------------------------
 * SEITENGERÜST  (.rahmen, .leiste, .inhalt)
 *
 * EINE Markup-Fassung für Leiste und Schublade. Unter 1024 px liegt dieselbe
 * `<aside class="leiste">` als Schublade über dem Inhalt, darüber steht sie
 * fest daneben — der Unterschied ist ausschließlich CSS.
 *
 * Die Regel dahinter: „Wird die
 * Seitenleiste zur Schublade, muss der Mechanismus an der KLASSE hängen und
 * nicht an ui_days_sidebar() — sonst bleibt die Suchseite als einzige ohne
 * Mobile-Menü." Genau deshalb kennt dieses Gerüst drei Leisteninhalte und
 * behandelt sie gleich.
 *
 * $o: aktiv    Hauptpunkt in der Kopfleiste ('start' | 'suche' | 'einstellungen')
 *     leiste   'diensttage' | 'einstellungen' | 'filter' | null
 *     tag      Kennung des gewählten Diensttags (nur bei 'diensttage')
 *     zeitraum ['jahr'=>'2026','monat'=>'08'] — markiert Jahres- bzw.
 *              Monatszeile der Leiste (nur bei 'diensttage')
 *     menue    aktiver Eintrag des Einstellungsmenüs (nur bei 'einstellungen')
 *     lesespalte  true = Inhaltsspalte auf Lesebreite (760 px) begrenzen
 *     titel    Überschrift der Leiste bei 'filter'
 *     hilfe    Ziel des „?" (`hilfe.php#…`), Vorgabe die Marke des
 *              Menüpunkts (ui_hilfe_marke()) bzw. das ganze Handbuch
 *
 * Bei 'filter' gibt diese Funktion die Leiste NICHT aus: Die Suchseite füllt
 * sie selbst und ruft danach ui_leiste_ende(). Bei allen anderen Werten ist
 * nach diesem Aufruf `<main class="inhalt">` offen.
 * ------------------------------------------------------------------------ */
function ui_geruest_start(array $o = []): void
{
    $leiste = (string)($o['leiste'] ?? '');
    ui_hat_tagesleiste($leiste === 'diensttage');
    ui_hat_menueleiste($leiste === 'einstellungen');
    /* DAS „?" FÜHRT INS KAPITEL DER SEITE (E-OF-56): eine Marke, die die
     * Seite selbst angibt (`hilfe`), sonst die des Menüpunkts. */
    $hilfe = (string)($o['hilfe'] ?? '');
    if ($hilfe === '' && $leiste === 'einstellungen') {
        $hilfe = (string)ui_hilfe_marke((string)($o['menue'] ?? ''));
    }
    ui_kopf(['aktiv' => (string)($o['aktiv'] ?? ''), 'hilfe' => $hilfe]);
    /* DIE BEREICHSZEILE steht nur im Einstellungsbereich, zwischen Kopfleiste
     * und Rahmen (Konzept OF, NV-01). Der Rahmen erfaehrt davon, damit die
     * Leiste ab 1024 px unter BEIDEN klebt. */
    $bereiche = $leiste === 'einstellungen';
    if ($bereiche) { ui_bereichszeile((string)($o['menue'] ?? '')); }
    /* LESESPALTE: Eine Seite mit wenigen Karten und viel
     * Erklärtext liest sich auf 760 px besser als über die volle Breite eines
     * 1920er Bildschirms. Die Regel `.rahmen-lesespalte` gab es längst — sie
     * war nur für Seiten OHNE Leiste gebaut (Anmeldung, Rechtstexte,
     * Wiederherstellung) und über das Gerüst nicht erreichbar. */
    $rahmen = 'rahmen' . (!empty($o['lesespalte']) ? ' rahmen-lesespalte' : '')
            . ($bereiche ? ' rahmen-bereiche' : '');
    /* DIE RAHMENKARTE (Konzept OF, NV-02, E-NV-01, E-OF-36, -38): Leiste und
     * Inhalt in EINER Fläche, für alle drei Leistentypen. Im Bereich
     * Einstellungen sind die Karten darin Abschnitte mit Trennlinie
     * (`.rahmenkarte-abschnitte`, E-NV-03 — reines CSS, ui_karte_start()
     * bleibt); auf Startseite und Suche bleiben Karten Karten. Ohne Leiste
     * (404 von apk.php) keine: Ein Rahmen um eine einzelne Karte wäre eine
     * Karte in der Karte. */
    $karte = in_array($leiste, ['diensttage', 'einstellungen', 'filter'], true);
    ui_hat_rahmenkarte($karte);
    ?>
<div class="schleier" data-schublade="zu" hidden></div>
<div class="<?= ui_e($rahmen) ?>">
<?php if ($karte): ?>
<div class="rahmenkarte<?= $bereiche ? ' rahmenkarte-abschnitte' : '' ?>">
  <?php /* Die Spalte trägt Fläche und Linie bis zum Kartenboden; die
           Leiste darin klebt und rollt in sich (E-OF-37). Unter 1024 px
           ist sie ohne eigene Box (`display: contents`), die Leiste dort
           die Schublade wie bisher. */ ?>
  <div class="leiste-spalte">
<?php endif; ?>
  <?php /* tabindex="-1": Beim Öffnen der Schublade fokussiert schublade.js
           die Leiste SELBST, nicht ihr erstes Bedienelement — sonst trüge
           das X beim Öffnen einen Fokusring, den niemand bestellt hat.
           Per Tab ist die Leiste dadurch nicht erreichbar; ihre
           Einträge sind es. */ ?>
  <?php /* DIE FILTERLEISTE DER SUCHE IST BREITER. Sie traegt
           Auswahlfelder und Zahlenpaare, die Diensttage-Leiste nur Zeilen;
           deshalb 240 px (1024–1199) und 280 px (ab 1200) statt 220/260,
           ueber die beiden Token in :root. */ ?>
  <aside class="leiste<?= $leiste === 'filter' ? ' leiste-filter' : '' ?>"
         id="leiste" aria-label="Bereichsmenü" tabindex="-1">
    <div class="leiste-kopf nur-schublade">
      <button type="button" class="knopf knopf-symbol" data-schublade="zu" aria-label="Menü schließen">
        <?= ui_symbol('schliessen', 'symbol-gross') ?>
      </button>
      <span class="kopf-name"><?= ui_e(ui_instanz_kurz()) ?></span>
    </div>
    <?php /* EIN ZWEITER NAME, nicht derselbe wie die Kopfleiste: Bei
             schmaler Breite stehen beide Navigationen im Baum, und zwei
             „Hauptbereiche" sind fuer einen Screenreader nicht zu
             unterscheiden (axe `landmark-unique`, F-MA-22). */ ?>
    <nav class="leiste-haupt nur-schublade" aria-label="Hauptbereiche im Menü">
      <a class="eintrag<?= ($o['aktiv'] ?? '') === 'start' ? ' aktiv' : '' ?>" href="index.php">
        <?= ui_symbol('kalender') ?><span class="eintrag-text">Startseite</span>
      </a>
      <a class="eintrag<?= ($o['aktiv'] ?? '') === 'suche' ? ' aktiv' : '' ?>" href="suche.php">
        <?= ui_symbol('lupe') ?><span class="eintrag-text">Suche</span>
      </a>
    </nav>
<?php
    if ($leiste === 'diensttage') {
        ui_leiste_diensttage(isset($o['tag']) ? (int)$o['tag'] : null,
                             (array)($o['zeitraum'] ?? []));
        ui_leiste_ende();
    } elseif ($leiste === 'einstellungen') {
        ui_leiste_einstellungen((string)($o['menue'] ?? ''));
        ui_leiste_ende();
        /* „‹ Einstellungen" über dem Titel jeder Unterseite. Nur unter 1024 px
         * sichtbar — am Desktop steht das Menü
         * daneben, und ein Rückweg auf eine Seite, die man sieht, wäre
         * Rauschen. Auf der Übersicht selbst (menue = '') entfällt er. */
        if ((string)($o['menue'] ?? '') !== '') {
            echo '    <a class="rueckweg nur-schublade" href="einstellungen.php">'
               . ui_symbol('winkel', 'symbol-links')
               . "<span>Einstellungen</span></a>\n";
        }
    } elseif ($leiste === '') {
        ui_leiste_ende();
    } else {
        // 'filter' — die Seite füllt die Leiste selbst.
        echo '    <h2 class="leiste-kopfzeile">' . ui_e((string)($o['titel'] ?? 'Filter')) . "</h2>\n";
    }
}

/** Schließt die Leiste und öffnet den Inhalt. Siehe ui_geruest_start(). */
function ui_leiste_ende(): void
{
    echo "  </aside>\n";
    if (ui_hat_rahmenkarte()) { echo "  </div>\n"; }
    echo '  <main class="inhalt" id="inhalt">' . "\n";
    ui_hinweise();
}



/**
 * Schließt Inhalt und Rahmen, setzt die Fußzeile darunter und lädt die
 * Skripte des Gerüsts.
 *
 * DIE SKRIPTE DES GERÜSTS stehen hier und nicht auf den Seiten: Sie
 * gehören zur Hülle, und eine Seite, die eines davon zu laden vergisst, fällt
 * nicht auf — sie verhält sich nur an einer Stelle anders als alle anderen.
 * So ging es einmal mit confirm.js, das auf drei Seiten zweimal und auf
 * drei anderen gar nicht eingebunden war.
 *
 * daylist.js kommt nur mit, wo es eine Diensttage-Leiste gibt: Auf
 * Einstellungen, Import, Administration und Wartung sucht es sein Akkordeon,
 * findet nichts und kehrt zurück — eine Anfrage und ein Parse-Durchgang für
 * nichts.
 */
function ui_geruest_ende(array $o = []): void
{
    echo "  </main>\n" . (ui_hat_rahmenkarte() ? "</div>\n" : '') . "</div>\n";
    ui_fuss_seite($o);

    /* `api.js` STAND HIER EINEN NACHMITTAG LANG und gehoert nicht hierher —
     * es steht jetzt im <head> (ui_seite_start()). Warum, sagt der Kommentar
     * dort. Kurz: Diese Liste kommt auf zwei Seiten NACH den Seitenskripten,
     * und auf genau diesen beiden ruft `unlock.js` seinen Sendeweg zur
     * LADEZEIT. */
    $skripte = ['assets/symbol.js', 'assets/schublade.js', 'assets/blatt.js',
                'assets/confirm.js', 'assets/klappkarte.js'];
    /* Mond und Sonne der Kopfleiste (OF-08) — nur, wenn es den Knopf gibt. */
    if (function_exists('darstellung_umschalter') && darstellung_umschalter()) {
        $skripte[] = 'assets/darstellung.js';
    }
    if (ui_hat_tagesleiste()) { $skripte[] = 'assets/daylist.js'; }
    if (ui_hat_menueleiste()) { $skripte[] = 'assets/menue.js'; }
    foreach ($skripte as $s) {
        echo '<script src="' . ui_e(ui_asset($s)) . '"></script>' . "\n";
    }
}


/* ---------------------------------------------------------------------------
 * LEISTENINHALT: DIENSTTAGE
 *
 * SIE LISTET DIENSTTAGE, NICHT KALENDERTAGE: Jeder Einsatz
 * hängt an einer Zeile in `days`, und diese Zeile IST der Eintrag. Zwei
 * Dienste an einem Kalendertag stehen als zwei Zeilen untereinander;
 * auseinandergehalten werden sie durch die Uhrzeit des Dienstbeginns — aber
 * nur dann, denn im Regelfall kostet sie nur Breite.
 *
 * DREI ÄNDERUNGEN GEGENÜBER DEM BESTAND:
 *
 *  1  Die ganze Zeile klappt das Akkordeon, nicht nur das Dreieck. Bisher war
 *     der TEXT der Link auf die Jahres-/Monatsübersicht und nur das Dreieck
 *     der Schalter — auf einem Touchgerät nicht zu unterscheiden. Jetzt
 *     klappt die Zeile, und der Weg in die Übersicht ist ein eigenes Symbol
 *     rechts (Balken).
 *  2  Der Winkel steht in Sand: Er ist Mechanik, keine Botschaft.
 *  3  Lange Rettungsmittelnamen werden mit Ellipse abgeschnitten; der volle
 *     Name steht im Tooltip und im Seitentitel. Im Band 1024 bis 1199 px ist
 *     die Leiste 220 px schmal: Dort steht nur noch, was auch hineinpasst —
 *     ein gesetzter KURZNAME (Klasse `kurz`), sonst nichts. Unterhalb von
 *     1024 px liegt die Leiste als Schublade und ist mit 320 px wieder breit
 *     genug für den vollen Namen; sie zeigt ihn seit jeher und behält ihn.
 *     Das Artzeichen bleibt in jeder
 *     Breite.
 *
 * Das Artzeichen kommt aus dem Symbolvorrat statt als Emoji — es
 * lässt sich damit färben und auf Kontrast prüfen, und es sieht auf jedem
 * Betriebssystem gleich aus.
 * ------------------------------------------------------------------------ */
function ui_leiste_diensttage(?int $currentDayId, array $zeitraum = []): void
{
    global $userId;
    require_once __DIR__ . '/diensttag_lib.php';
    /* HOECHSTENS 500 DIENSTTAGE — UND DIE LEISTE SAGT ES. Kappte sie still,
     * saehe ein Konto mit 1029 Diensttagen (Messstand) 500, und nichts
     * deutete an, dass es aeltere gibt. Eine
     * Dokumentation, die Zeilen verschweigt, ist falsch, nicht nur knapp.
     * Gefragt wird nach EINEM MEHR, als gezeigt wird: So weiss die Leiste,
     * ob es aeltere gibt, statt es aus „genau 500" zu schliessen — bei
     * genau 500 Tagen fehlt keiner. Die Grenze selbst bleibt; 500 Tage sind
     * bei einem Dienst je Woche fast zehn Jahre. */
    $grenze = 500;
    $tage = dt_liste($userId, $grenze + 1);
    $gekappt = count($tage) > $grenze;
    if ($gekappt) { $tage = array_slice($tage, 0, $grenze); }

    $monatsnamen = ['', 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni',
        'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'];
    $baum = [];
    foreach ($tage as $t) {
        $d = (string)$t['day'];
        $baum[substr($d, 0, 4)][substr($d, 5, 2)][] = $t;
    }

    // Welches Jahr und welcher Monat sollen offen sein? Der gewählte Diensttag
    // hat Vorrang, sonst der jüngste vorhandene.
    $aktuellesDatum = null;
    foreach ($tage as $t) {
        if ($currentDayId !== null && (int)$t['id'] === $currentDayId) {
            $aktuellesDatum = (string)$t['day'];
            break;
        }
    }
    $offenesJahr = null; $offenerMonat = null;
    if ($aktuellesDatum !== null) {
        $offenesJahr  = substr($aktuellesDatum, 0, 4);
        $offenerMonat = substr($aktuellesDatum, 5, 2);
    } elseif ($tage) {
        $offenesJahr  = substr((string)$tage[0]['day'], 0, 4);
        $offenerMonat = substr((string)$tage[0]['day'], 5, 2);
    }

    /* DER ANGEZEIGTE ZEITRAUM WIRD MARKIERT. Wer auf der
       Jahres- oder Monatsübersicht steht, sah in der Leiste bisher nichts
       davon — der aktive Eintrag war stets ein Diensttag, und den gibt es
       dort nicht. Jetzt trägt die Jahres- bzw. Monatszeile die Markierung,
       und der Zweig wird dafür aufgeklappt. */
    $aktivesJahr  = isset($zeitraum['jahr'])  ? (string)$zeitraum['jahr']  : '';
    $aktiverMonat = isset($zeitraum['monat']) ? (string)$zeitraum['monat'] : '';
    if ($aktivesJahr !== '') {
        $offenesJahr = $aktivesJahr;
        if ($aktiverMonat !== '') { $offenerMonat = $aktiverMonat; }
    }
    ?>
    <h2 class="leiste-kopfzeile">Diensttage</h2>
    <div class="leiste-liste">
      <?php if (!$baum): ?><p class="leiste-leer">noch keine</p><?php endif; ?>
      <?php foreach ($baum as $jahr => $monate):
          /* PHP macht aus numerischen Array-Schlüsseln Integer ("2026" -> 2026,
             "07" bleibt String). Deshalb überall ausdrücklich nach String
             wandeln — sonst bricht ui_e() unter strict_types ab und
             Monatsvergleiche schlagen ab Oktober fehl. */
          $jahrS = (string)$jahr; ?>
        <?php /* Aktiv ist die JAHRESzeile nur bei der Jahresübersicht — steht
                 ein Monat an, trägt der Monat die Markierung. */
              $jahrAktiv = $aktivesJahr === $jahrS && $aktiverMonat === ''; ?>
        <?php /* DER BALKEN-LINK STEHT NEBEN DEM <details>, IN EINEM RAHMEN.
                 Als Kind des <details> waere er an jeder zugeklappten Zeile
                 unsichtbar (der Inhalt eines geschlossenen <details> wird
                 nicht gerendert, F-P3-R); im <summary> war er bis Web 23.11.1
                 ein Bedienelement im Bedienelement — ein Screenreader las die
                 Zeile als einen Schalter, und axe meldete es an jeder Seite
                 mit Leiste (`nested-interactive`, F-MA-22). Der Rahmen legt
                 ihn per CSS rechts ueber die Kopfzeile. Im Markup steht er
                 VOR dem <details>, damit die Tabfolge nicht erst durch alle
                 Monate des Jahres laeuft. */ ?>
        <div class="akkordeon-rahmen">
          <a class="akkordeon-uebersicht" href="zeitraum.php?y=<?= ui_e($jahrS) ?>"
             <?= $jahrAktiv ? 'aria-current="page"' : '' ?>
             aria-label="Jahresübersicht <?= ui_e($jahrS) ?>" title="Jahresübersicht">
            <?= ui_symbol('balken') ?>
          </a>
        <details class="akkordeon<?= $jahrAktiv ? ' aktiv' : '' ?>"
                 <?= $jahrS === $offenesJahr ? 'open' : '' ?>>
          <summary class="akkordeon-zeile">
            <?= ui_symbol('winkel', 'akkordeon-winkel') ?>
            <span class="akkordeon-text"><?= ui_e($jahrS) ?></span>
          </summary>
          <div class="akkordeon-inhalt">
          <?php foreach ($monate as $monat => $monatsTage):
              $monatS = str_pad((string)$monat, 2, '0', STR_PAD_LEFT); ?>
            <?php $monatAktiv = $aktivesJahr === $jahrS && $aktiverMonat === $monatS; ?>
            <div class="akkordeon-rahmen">
              <a class="akkordeon-uebersicht"
                 href="zeitraum.php?y=<?= ui_e($jahrS) ?>&amp;m=<?= ui_e($monatS) ?>"
                 <?= $monatAktiv ? 'aria-current="page"' : '' ?>
                 aria-label="Monatsübersicht <?= ui_e($monatsnamen[(int)$monatS]) ?>"
                 title="Monatsübersicht"><?= ui_symbol('balken') ?></a>
            <details class="akkordeon akkordeon-monat<?= $monatAktiv ? ' aktiv' : '' ?>"
                     <?= ($jahrS === $offenesJahr && $monatS === $offenerMonat) ? 'open' : '' ?>>
              <summary class="akkordeon-zeile">
                <?= ui_symbol('winkel', 'akkordeon-winkel') ?>
                <span class="akkordeon-text"><?= ui_e($monatsnamen[(int)$monatS]) ?></span>
              </summary>
              <div class="akkordeon-inhalt">
              <?php foreach ($monatsTage as $t):
                  $kind = $t['kind'] === null ? null : (string)$t['kind'];
                  $typ  = $t['vehicle_typ'] === null ? null : (string)$t['vehicle_typ'];
                  $sym  = dt_art_symbol($kind, $typ);
                  /* DIE LEISTE ZEIGT DEN KURZNAMEN: Sie ist
                     die schmalste Stelle der Anwendung, und „AF1" statt
                     „Alpenfalke 1" ist genau dafuer gedacht. Der TITEL nennt
                     weiterhin die volle Bezeichnung — wer den Kurznamen nicht
                     zuordnen kann, findet sie im Tooltip. */
                  $name = dt_rm_kurz($t);
                  $voll = trim((string)($t['vehicle_name'] ?? ''));
                  /* NUR EIN ECHTER KURZNAME TRAEGT DIE KLASSE. `dt_rm_kurz()`
                     faellt auf die volle Bezeichnung zurueck, sein Ergebnis
                     sagt also nicht, ob ein Kurzname gesetzt ist — dafuer die
                     Spalte selbst lesen. Sonst stuende im schmalen Band genau
                     das wieder da, was die Regel dort ausblendet: ein voller
                     Name als Ellipse.
                     UND NICHT AM MEHRFACHEN TAG. Teilen sich zwei Diensttage
                     ein Datum, traegt die Zeile Datum UND Uhrzeit
                     („28.03.2026 06:30" statt „28.03.2026"); `.eintrag-text`
                     schrumpft nicht (`flex:1 0 auto`), also geht der Platz
                     vom Nebentext ab. Gemessen bei 1024, 1100 und 1199 px:
                     3 px fuer einen Kurznamen, der 55 braucht — eine Ellipse
                     ohne Buchstaben. Die ist schlechter als kein Nebentext,
                     also bleibt er dort aus, wie ohne Typ. */
                  $mehrfach = (bool)$t['mehrfach'];
                  $hatKurz = !$mehrfach
                          && trim((string)($t['vehicle_kurz'] ?? '')) !== '';
                  $titel = $voll !== '' ? $voll . ' — ' . $sym['text'] : $sym['text'];
                  $ist = (int)$t['id'] === $currentDayId; ?>
                <a class="eintrag<?= $ist ? ' aktiv' : '' ?>"
                   href="index.php?d=<?= (int)$t['id'] ?>"
                   <?= $ist ? 'aria-current="page"' : '' ?> title="<?= ui_e($titel) ?>">
                  <?= ui_artzeichen($kind, '', $typ) ?>
                  <span class="eintrag-text"><?= ui_e(dt_lesbar($t, $mehrfach)) ?></span>
                  <?php if ($name !== ''): ?>
                    <span class="eintrag-neben<?= $hatKurz ? ' kurz' : '' ?>"><?= ui_e($name) ?></span>
                  <?php else: ?>
                    <span class="eintrag-neben">—</span>
                  <?php endif; ?>
                </a>
              <?php endforeach; ?>
              </div>
            </details>
            </div>
          <?php endforeach; ?>
          </div>
        </details>
        </div>
      <?php endforeach; ?>
      <?php /* Dieselbe gedaempfte Zeile wie „noch keine" oben — ein Hinweis,
               kein Fehler. Der Weg zu den aelteren Tagen ist die Suche: Sie
               geht ueber den ganzen Bestand. */ ?>
      <?php if ($gekappt): ?>
        <p class="leiste-leer">Die Leiste zeigt die <?= (int)$grenze ?> jüngsten
          Diensttage; ältere findest du über die Suche.</p>
      <?php endif; ?>
    </div>
    <?php
      require_once __DIR__ . '/trash_lib.php';
      $trashLeer = !trash_list_days($userId) && !trash_list_missions($userId);
      require_once __DIR__ . '/nachbearbeitung_lib.php';
      $nbOffen = nb_offen_gesamt($userId);
    ?>
    <div class="leiste-fuss">
      <?php /* Die Nachbearbeitung erscheint NUR, solange etwas offen ist. Ein dauerhafter Eintrag für eine
               einmalige Aufgabe wäre genau der Hinweis, den man nicht
               loswird. */ ?>
      <?php if ($nbOffen > 0): ?>
        <a class="eintrag eintrag-offen" href="nachbearbeitung.php">
          <?= ui_symbol('warnung') ?>
          <span class="eintrag-text">Zuordnung offen</span>
          <span class="zaehler"><?= (int)$nbOffen ?></span>
        </a>
      <?php endif; ?>
      <a class="eintrag eintrag-anlegen" href="diensttag_neu.php">
        <?= ui_symbol('plus') ?><span class="eintrag-text">Diensttag anlegen</span>
      </a>
      <a class="eintrag eintrag-leise" href="papierkorb.php"
         title="<?= $trashLeer ? 'Papierkorb ist leer' : 'Papierkorb' ?>">
        <?= ui_symbol('korb') ?><span class="eintrag-text">Papierkorb</span>
      </a>
    </div>
<?php }


/* ---------------------------------------------------------------------------
 * DAS MENÜ DER EINSTELLUNGEN — EINE QUELLE
 *
 * DIESE LISTE STEHT EINMAL. Die Seitenleiste (`ui_leiste_einstellungen()`)
 * und die Übersichtsseite (`ui_einstellungen_uebersicht()`) zeigen dieselben
 * Einträge mit denselben Symbolen; zwei Listen liefen auseinander — ein
 * Punkt in der einen, in der anderen nicht, eine andere Reihenfolge —, und
 * wer einen Punkt hinzufügt, merkte es nie.
 *
 * `ui_einstellungen_punkte()` ist die eine Quelle. Beide Darstellungen
 * lesen daraus; ein neuer Punkt kostet eine Zeile.
 *
 * DREI BLÖCKE NACH ROLLE (Zielbild 5.1):
 *
 *   Einstellungen   alle             das eigene Konto und seine Daten
 *   Verwaltung      Admin +          andere Konten und was die Anlage zeigt
 *   Betrieb         BetreiberIn      der Server selbst
 *
 * Die Reihenfolge ist die der Zuständigkeit, nicht die der Häufigkeit: Wer
 * den dritten Block sieht, sieht auch die ersten beiden, und wer nur den
 * ersten sieht, soll nicht raten müssen, ob es weitere gibt.
 *
 * „STAMMDATEN SYSTEMWEIT" GIBT ES NICHT. Es gibt keinen zentralen Standort,
 * und es soll keinen geben können. Standorte pflegt jedes Konto selbst unter
 * „Standorte". Wer hier einen Eintrag vermisst, sucht eine Seite, die es
 * nicht gibt — nicht einen vergessenen Menüpunkt.
 * ------------------------------------------------------------------------ */

/**
 * Die Menüpunkte der Einstellungen, nach Blöcken.
 *
 * Rückgabe: Liste von Blöcken, je
 *   ['schluessel' => 'einstellungen'|'verwaltung'|'betrieb',
 *    'titel' => string,          // '' beim ersten Block: er braucht keine Überschrift
 *    'punkte' => [ ['key','href','text','symbol','zaehler'] … ] ]
 *
 * `zaehler` ist null oder ['n' => int, 'ton' => 'rot'|'orange'|'neutral'] —
 * die Zahl am Menüpunkt. Sie kommt aus
 * `status_lib.php` und steht nur da, wo sie über null steht; welche vier
 * Punkte eine tragen und warum, steht dort.
 *
 * WER WAS SIEHT, entscheidet diese Funktion und niemand sonst — die Wächter
 * der Seiten prüfen es ein zweites Mal (`require_admin()`,
 * `require_betreiberin()`). Ein Menü, das mehr zeigt als erreichbar ist,
 * führt ins 403; eines, das weniger zeigt, verschweigt eine Funktion.
 */
/**
 * Die Zahl an einem Menüpunkt — oder nichts.
 *
 * `$z` ist ['n' => int, 'ton' => 'rot'|'orange'|'neutral'] oder null.
 * Sie steht NUR, wenn es etwas zu tun gibt: Eine „0" am Menüpunkt ist keine
 * Auskunft, sondern eine Verzierung, und sie nimmt dem Fall, in dem wirklich
 * etwas ansteht, die Aufmerksamkeit.
 *
 * `aria-label` statt der nackten Zahl: Ein Vorleseprogramm sagt sonst
 * „Status 3" und lässt offen, was die Drei zählt.
 */
function ui_zaehler(?array $z): string
{
    if ($z === null || (int)$z['n'] < 1) { return ''; }
    $ton = (string)($z['ton'] ?? 'rot');
    $wort = $ton === 'neutral' ? 'ausstehend' : 'offen';
    return '<span class="zaehler' . ($ton === 'rot' ? '' : ' zaehler-' . ui_e($ton)) . '"'
         . ' aria-label="' . (int)$z['n'] . ' ' . $wort . '">' . (int)$z['n'] . '</span>';
}


function ui_einstellungen_punkte(): array
{
    $bloecke = [[
        'schluessel' => 'einstellungen',
        'titel'      => '',
        'punkte'     => [
            ['profil',         'einstellungen.php?t=profil',         'Profil',          'profil'],
            /* GERÄTE VOR DEN STAMMDATEN (Zielbild 5.1): Das Koppeln ist der
             * erste Schritt jeder neuen NutzerIn; Standorte und
             * Rettungsmittel werden einmal gepflegt. */
            ['geraete',        'einstellungen.php?t=geraete',        'Geräte',          'uhr'],
            /* NUR NOCH EIN PUNKT FUER DIE STAMMDATEN.
             * „Rettungsmittel" stand hier daneben; der Schnitt
             * nach Taetigkeit hat sich nicht bewaehrt, weil beide Reiter
             * DENSELBEN Bestand luden und man zwischen ihnen hin und her
             * ging, um einen Standort einzurichten. Jetzt fuehrt „Standorte"
             * auf die Liste und die Liste auf je eine Standortseite, die
             * alles traegt, was an diesem Standort haengt. Der alte Reiter
             * bleibt als Weiche in `einstellungen.php` erreichbar. */
            ['standorte',      'einstellungen.php?t=standorte',      'Standorte',       'standort'],
            ['backup',         'einstellungen.php?t=backup',         'Backup',          'sicherung'],
            ['import',         'import.php',                         'Import / Export', 'tausch'],
        ],
    ]];

    /* DIE ZAEHLER KOSTEN NUR, WO SIE STEHEN. `status_lib.php` wird erst
     * geladen, wenn die Rolle den Block ueberhaupt sieht — `install.php`
     * laedt `ui.php` ohne Datenbank, und ein `require` auf oberster Ebene
     * haette den Einrichter mitgerissen. */
    $zaehler = [];
    if (function_exists('ist_admin') && ist_admin()) {
        require_once __DIR__ . '/status_lib.php';
        $zaehler = menue_zaehler_konto();
        if (function_exists('ist_betreiberin') && ist_betreiberin()) {
            $zaehler += menue_zaehler_betrieb();
        }
    }
    $z = static fn(string $key): ?array => $zaehler[$key] ?? null;

    if (function_exists('ist_admin') && ist_admin()) {
        $bloecke[] = [
            'schluessel' => 'verwaltung',
            'titel'      => 'Verwaltung',
            'punkte'     => [
                ['admin',              'admin_users.php',        'NutzerInnen',   'gruppe'],
                ['admin_sicherungen',  'admin_sicherungen.php',  'Konto-Backups', 'sicherung',
                                                                  $z('admin_sicherungen')],
                /* `haus` fuer „Installation" (freigegeben), und eine eigene
                 * Seite „Rechtstexte" mit ihrem Zeichen aus dem Vorrat.
                 * „Demo-Konto" ist seit Web 24.6 eine Karte unter
                 * Installation (Konzept OF, E-OF-46, F-OF-07). */
                ['admin_installation', 'admin_installation.php', 'Installation',  'haus'],
                ['admin_rechtstexte',  'admin_rechtstexte.php',  'Rechtstexte',   'rechtstexte'],
                /* PROTOKOLL UNTER VERWALTUNG, nicht unter Betrieb: Der Admin
                 * sieht vier seiner Reiter, und ein
                 * Admin sieht Betrieb nicht. Menueeintrag und Zeichen kommen
                 * mit der Seite — ohne Eintrag waere „keine
                 * Unterpunkte in der Leiste" gruen, ohne gemessen zu haben. */
                ['admin_protokoll',    'admin_protokoll.php',    'Protokoll',     'protokoll'],
            ],
        ];
    } elseif (function_exists('ist_support') && ist_support()) {
        /* DER SUPPORT: unter Verwaltung genau die zwei
         * Seiten, die er betritt — NutzerInnen (nur Konten der Rolle `user`)
         * und Protokoll (Verwaltung und E-Mail). Keine Zaehler: Sie zaehlen
         * Konto-Backups, und die sind nicht seine Sache. */
        $bloecke[] = [
            'schluessel' => 'verwaltung',
            'titel'      => 'Verwaltung',
            'punkte'     => [
                ['admin',           'admin_users.php',     'NutzerInnen', 'gruppe'],
                ['admin_protokoll', 'admin_protokoll.php', 'Protokoll',   'protokoll'],
            ],
        ];
    }

    if (function_exists('ist_betreiberin') && ist_betreiberin()) {
        $bloecke[] = [
            'schluessel' => 'betrieb',
            'titel'      => 'Betrieb',
            'punkte'     => [
                /* EIGENE ZEICHEN FÜR DIE BETRIEBSSEITEN (freigegeben). Aus dem
                 * Vorrat geliehen, gaebe es Doppelbelegungen, und in einer
                 * Leiste mit siebzehn Einträgen untereinander ist das keine
                 * Sparsamkeit, sondern eine Verwechslungsgefahr.
                 * Alle fünf sind unveränderte Tabler Icons (MIT), wie die
                 * übrigen 44. Der Zylinder (`datenbank`) bleibt dem
                 * Komplett-Backup: dort wird wirklich die Datenbank
                 * gesichert. */
                ['betrieb_status',    'betrieb_status.php',    'Status',              'status',
                                                                      $z('betrieb_status')],
                ['betrieb_statistik', 'betrieb_statistik.php', 'Statistik',           'balken'],
                ['betrieb_updates',   'betrieb_updates.php',   'Updates',             'aktualisieren',
                                                                      $z('betrieb_updates')],
                ['betrieb_jobs',      'betrieb_jobs.php',      'Hintergrundjobs',     'uhrzeit',
                                                                      $z('betrieb_jobs')],
                ['betrieb_server',    'betrieb_server.php',    'Servereinstellungen', 'server'],
                ['admin_komplettsicherung', 'admin_komplettsicherung.php',
                                                               'Komplett-Backup',     'datenbank'],
                /* „Backup-Ziele" ist seit Web 24.7 eine Karte in den
                 * Servereinstellungen und im Komplett-Backup (Konzept OF,
                 * E-OF-24, -45, F-OF-07); die Seite leitet um. */
            ],
        ];
    }

    return $bloecke;
}

/**
 * Die Seitenleiste des Einstellungsbereichs.
 *
 * Sie zeigt dieselben Punkte wie die Übersichtsseite, in derselben
 * Reihenfolge, mit denselben Symbolen — beide lesen aus
 * `ui_einstellungen_punkte()`.
 *
 * FETTDRUCK NUR FÜR DEN AKTIVEN EINTRAG. Bis Web
 * 15.3.0 waren in der Administration ALLE Einträge fett, weil `.leiste-liste`
 * dort eine eigene Regel trug; der aktive war damit nicht mehr zu erkennen.
 *
 * DIE BLÖCKE KLAPPEN. Für eine BetreiberIn stehen
 * siebzehn Einträge untereinander, und das passt in kein übliches
 * Browserfenster: Gemessen am 05.09.2026 bei 1280 × 900 waren **14 von 17**
 * ohne Rollen erreichbar, bei 720 px Fensterhöhe noch **10 von 17** — die
 * Liste ist 883 px hoch, die Leiste bot 603. Wer „Backup-Ziele" sucht, sieht
 * nicht, dass es den Eintrag gibt.
 *
 * Gebaut aus dem vorhandenen Akkordeon-Baustein (`.akkordeon-zeile`,
 * `-winkel`, `-inhalt`) — demselben, den die Diensttage-Leiste benutzt.
 * DER WINKEL STEHT RECHTS (Variante „Linie"): Links stuende er genau dort,
 * wo die Einträge ihr Symbol tragen, und die Überschrift laese sich wie ein
 * Eintrag. Die
 * Regeln an `.leiste-gruppe` setzen Winkel, Schriftstufe, Farbe und
 * Trennlinie. Die Diensttage-Leiste trägt die Klasse nicht und bleibt, wie
 * sie war.
 *
 * OFFEN IST: „Einstellungen" und der Block der aktiven Seite — in JEDER
 * Breite. Ab 1024 px alle Blöcke offen hiesse bei 1280 × 900 14 von 17
 * erreichbaren Einträgen, also genau der Zustand, gegen den das Akkordeon
 * gebaut wurde. So waren es 17 von 17.
 *
 * NACHGEMESSEN mit 18 Einträgen: bei 1280 × 900 auf
 * 13 von 14 Seiten alle erreichbar (die Servereinstellungen mit acht
 * Sprungmarken 16), bei 1280 × 720 auf 6 von 14. Deshalb fallen die
 * Sprungmarken unter einer Fensterhöhe weg (style.css) — unter 950 px, und
 * bei jeder gemessenen
 * Höhe sind es 14 von 14. Gezählt wird ein Eintrag, wenn er im Bild steht oder der Kopf
 * seiner zugeklappten Gruppe; nach der Box allein zu fragen zählt die Einträge
 * zugeklappter Gruppen mit, denn Chromium gibt ihnen eine.
 */
function ui_leiste_einstellungen(string $aktiv): void
{
    $bloecke = ui_einstellungen_punkte();
    ?>
    <div class="leiste-liste" data-menue>
      <?php foreach ($bloecke as $b): ?>
        <?php
        /* JEDER BLOCK IST EIN <details>, UND DER SERVER RENDERT DIE VORGABE:
         * „Einstellungen" ist offen, dazu der Block der aktiven Seite; die
         * uebrigen sind zu.
         *
         * DIESELBE VORGABE IN JEDER BREITE. Das Konzept sah ab 1024 px alle
         * Bloecke offen vor; gemessen loest das den Grund fuer das Akkordeon
         * nicht: Bei 1280 x 900 blieben mit allen offenen Bloecken 14 von 17
         * Eintraegen erreichbar — genau der Zustand, gegen den das Akkordeon
         * gebaut wurde. Mit dieser Vorgabe waren es 17 von 17 (bei 17 Einträgen;
         * nachgemessen, siehe Kopf). Entschieden auf Nachfrage.
         *
         * WARUM PHP UND NICHT DAS SKRIPT. Der Serverzustand ist damit schon
         * der Zielzustand — in jeder Breite, ohne Skript. `menue.js` legt nur
         * noch darueber, was in dieser Sitzung von Hand geaendert wurde. Ein
         * Skript, das die Vorgabe selbst herstellt, laesst am Schreibtisch
         * bei jedem Seitenaufruf kurz den anderen Zustand aufblitzen.
         *
         * `data-gruppe` ist der Schluessel im sessionStorage. */
        $titel  = $b['titel'] !== '' ? $b['titel'] : 'Einstellungen';
        $hatAkt = false;
        foreach ($b['punkte'] as $pk) { if ($aktiv === $pk[0]) { $hatAkt = true; } }
        $offen  = $hatAkt || $b['schluessel'] === 'einstellungen';
        /* DER AKTIVE BEREICH (Konzept OF, NV-03, E-NV-02): Ab 1024 px zeigt
         * die Leiste nur ihn, ohne Kopfzeile — die Bereiche stehen in der
         * Bereichszeile. Auf der Uebersicht ist es „Einstellungen". In der
         * Schublade bleiben alle drei als Akkordeon. */
        $istBereich = $hatAkt || ($aktiv === '' && $b['schluessel'] === 'einstellungen');
        ?>
        <details class="akkordeon leiste-gruppe<?= $istBereich ? ' leiste-gruppe-aktiv' : '' ?>"<?= $offen ? ' open' : '' ?>
                 data-gruppe="<?= ui_e($b['schluessel']) ?>">
          <summary class="akkordeon-zeile">
            <?= ui_symbol('winkel', 'akkordeon-winkel') ?>
            <span class="akkordeon-text"><?= ui_e($titel) ?><span
              class="gruppen-zahl" aria-hidden="true"> · <?= count($b['punkte']) ?></span></span>
          </summary>
          <div class="akkordeon-inhalt">
            <?php foreach ($b['punkte'] as $punkt): ?>
              <?php [$key, $href, $text, $sym] = $punkt; $zz = $punkt[4] ?? null; ?>
              <a class="eintrag<?= $aktiv === $key ? ' aktiv' : '' ?>" href="<?= ui_e($href) ?>"
                 <?= $aktiv === $key ? 'aria-current="page"' : '' ?>>
                <?= ui_symbol($sym) ?><span class="eintrag-text"><?= ui_e($text) ?></span>
                <?= ui_zaehler($zz) ?>
              </a>
            <?php endforeach; ?>
          </div>
        </details>
      <?php endforeach; ?>
    </div>
    <div class="leiste-fuss">
      <a class="eintrag eintrag-leise" href="logout.php"
         data-confirm="Wirklich abmelden?" data-confirm-ok="Abmelden"
         data-confirm-tone="normal">
        <?= ui_symbol('abmelden') ?><span class="eintrag-text">Abmelden</span>
      </a>
    </div>
<?php }


/**
 * Einstellungs-Übersicht — die Eingangsseite des Bereichs.
 *
 * Sie führt dieselben Punkte wie die Leiste, aber als Liste im Inhalt: Symbol,
 * Text, Winkel. Auf dem Handy ist sie der einzige Weg, der zeigt, WAS es
 * gibt — dort ist die Leiste eine Schublade, und ein Zahnrad, das ungefragt
 * auf „Profil" landet, verschweigt die übrigen sechzehn Punkte.
 *
 * Jeder Bereich ist eine Bereichskarte. „Abmelden" steht seit Web 24.1
 * nur noch in der Leiste (E-OF-27).
 */
function ui_einstellungen_uebersicht(): void
{
    $bloecke = ui_einstellungen_punkte();

    ui_seite_start(['titel' => 'Einstellungen']);
    ui_geruest_start(['aktiv' => 'einstellungen', 'leiste' => 'einstellungen', 'menue' => '']);
    ui_titelzeile(['titel' => 'Einstellungen', 'unter' => ui_e(ui_user_label())]);

    /* AM SCHREIBTISCH DREI SPALTEN. Gestapelt sind es für
     * eine BetreiberIn drei Karten mit achtzehn Zeilen — anderthalb
     * Bildschirme, auf denen nur die erste Karte ohne Rollen zu sehen ist.
     * Nebeneinander passt der ganze Bereich auf einen Blick. Das Raster
     * füllt sich nach Rolle von selbst: eine Spalte für eine NutzerIn, zwei
     * für eine Admin, drei für eine BetreiberIn. */
    echo '  <div class="uebersicht-raster">' . "\n";
    foreach ($bloecke as $b) {
        /* JE BEREICH EINE BEREICHSKARTE. Der Name ist der Kartentitel, mit
         * Zeichen und Zahl der Einträge, mittig auf Rauch. Ein Kartentitel
         * ist etwas anderes als eine zweite Überschrift darüber: Er benennt
         * die Karte, nicht die Seite — deshalb braucht der erste Block keine
         * Sonderregel.
         *
         * DIE ZEICHEN gehören zur Freigabe: `profil` (Einstellungen — ich),
         * `gruppe` (Verwaltung — die Konten), `server` (Betrieb — die Anlage).
         * Sie doppeln je einen Eintrag darunter; das ist in Kauf genommen.
         *
         * DIE KARTE IST SELBST DAS KIND DES RASTERS — ohne Behälter darum. */
        $zeichen = ['einstellungen' => 'profil', 'verwaltung' => 'gruppe',
                    'betrieb' => 'server'][$b['schluessel']] ?? 'zahnrad';
        ui_karte_start(['titel' => $b['titel'] !== '' ? $b['titel'] : 'Einstellungen',
                        'zahl' => (string)count($b['punkte']),
                        'klasse' => 'karte-bereich', 'symbol' => $zeichen]);
        foreach ($b['punkte'] as $punkt) {
            [$key, $href, $text, $sym] = $punkt;
            echo '    <a class="uebersicht-zeile" href="' . ui_e($href) . '">'
               . ui_symbol($sym, 'symbol-gross')
               . '<span class="uebersicht-text">' . ui_e($text) . '</span>'
               . ui_zaehler($punkt[4] ?? null)
               . ui_symbol('winkel', 'symbol-rechts uebersicht-winkel') . "</a>\n";
        }
        ui_karte_ende();
    }
    echo '  </div>' . "\n";
    /* „ABMELDEN" STEHT NUR IN DER LEISTE (Konzept OF, E-OF-27): am
     * Schreibtisch unten in der Leiste, auf dem Handy in der Schublade. Bis
     * Web 24.0 stand hier zusaetzlich ein breiter Knopf in eigener Karte. */
    ui_geruest_ende();
    ui_seite_ende();
}


/* ---------------------------------------------------------------------------
 * FUSSZEILE  (.fuss-seite)
 *
 * Zweizeilig und zentriert, auf JEDER Seite — auch auf Anmeldung, Passwort
 * zurücksetzen, Abbruchseite und Einrichter.
 *
 * Sie steht AUSSERHALB von <main>. Mitten im Inhalt waere für ein Gerüst mit
 * klebender Leiste unten der falsche Ort — und sie fehlte auf Seiten ohne
 * Inhalt.
 *
 * DIE VERWEISE STEHEN IMMER. Ein is_file() je Seite waere tote Logik: zwei
 * Dateisystemzugriffe je Seitenaufruf für eine Frage, deren Antwort feststeht.
 *
 * Sie sagte auch die falsche Sache. „Die Datei ist da" heißt nicht „ein Text
 * ist hinterlegt" — der Leerzustand ist eine gültige Antwort und gehört
 * erreichbar, gerade weil er der Administration sagt, dass noch etwas fehlt.
 *
 * AUSNAHME EINRICHTER ('rechtslinks' => false). Er läuft VOR der
 * Ersteinrichtung, die beiden Seiten brauchen aber eine Datenbank. Der
 * Verweis führte dort in eine Weiterleitung zurück auf den Einrichter — eine
 * Schleife auf der einen Seite, auf der niemand eine gebrauchen kann.
 *
 * $o: dunkel       true = helle Schrift auf Dunkelblau (Anmeldung)
 *     rechtslinks  false = zweite Zeile weglassen (nur der Einrichter)
 * ------------------------------------------------------------------------ */
function ui_fuss_seite(array $o = []): void
{
    $lizenz = 'https://github.com/gen-em/einsatzdoku-luftrettung/blob/main/LICENSE';
    $rechts = ($o['rechtslinks'] ?? true)
        ? ['<a href="impressum.php">Impressum</a>',
           '<a href="datenschutz.php">Datenschutz</a>']
        : [];
    ?>
<footer class="fuss-seite<?= !empty($o['dunkel']) ? ' fuss-dunkel' : '' ?>">
  <p class="fuss-zeile">© Gen-EM · Open Source
    <a href="<?= ui_e($lizenz) ?>" target="_blank" rel="noopener">AGPL-3.0</a>
    <?php /* OHNE VERSION KEIN „v". Im Einrichter ist WEB_VERSION nicht
             definiert — version.php kommt über db.php, und das braucht die
             config.php, die es dort noch nicht gibt. Die Fußzeile zeigte
             deshalb ein nacktes „v" ohne Zahl: eine Auskunft, die keine ist. */ ?>
    <?php if (defined('WEB_VERSION')): ?>
    <span class="fuss-version">v<?= ui_e(WEB_VERSION) ?></span><?php endif; ?></p>
  <?php if ($rechts): ?>
  <p class="fuss-zeile fuss-rechts"><?= implode("\n    ", $rechts) ?></p>
  <?php endif; ?>
</footer>
<?php }


/* ---------------------------------------------------------------------------
 * DIE HINWEISE ÜBER DEM INHALT  (.hinweise)
 *
 * VIER STREIFEN, IN DIESER REIHENFOLGE: Umgebung → Ankündigung → Demo →
 * Datenschutz. Vom Allgemeinen zum Eigenen: welche Anlage, was auf ihr
 * geschieht, was für dieses Konto gilt.
 *
 * EIN BEHÄLTER STATT VIER AUSSENABSTÄNDEN. `.demo-hinweis` und `.meldung`
 * bringen je einen Abstand nach unten mit; gestapelt ergäbe das Lücken
 * zwischen Zeilen, die zusammengehören. Die Reihe setzt ihren eigenen
 * Abstand und nimmt den der Kinder zurück (style.css).
 *
 * AN DER STELLE DES DEMO-HINWEISES, nicht unter der Kopfleiste: Dort
 * verschoebe ein Streifen die klebende Leiste. Die rote Kopfleiste kennzeichnet
 * jede Seite mit Kopfleiste
 * ohnehin; die Zeile sagt, was Rot heißt.
 *
 * DIE SEITEN OHNE GERÜST rufen diese Funktion selbst, als erstes Kind ihres
 * `<main>` — die Anmeldeseiten über der Karte, die übrigen über
 * dem Text. Ohne Streifen gibt sie nichts aus, auch keinen leeren Behälter.
 *
 * `$datenschutz = false` nur auf `einwilligung.php`: Die Seite ist das Ziel,
 * auf das der Datenschutz-Streifen zeigt.
 * ------------------------------------------------------------------------ */
function ui_hinweise(bool $datenschutz = true): void
{
    ob_start();
    ui_umgebung_hinweis();
    $kreuz = ui_ankuendigung();
    ui_demo_hinweis();
    if ($datenschutz) { ui_datenschutz_hinweis(); }
    $innen = (string)ob_get_clean();
    if (trim($innen) === '') { return; }
    echo '<div class="hinweise">' . "\n" . $innen . "</div>\n";
    /* DAS SKRIPT STEHT HINTER DER REIHE, nicht darin: `ankuendigung.js`
     * nimmt die Reihe mit ihrem letzten Streifen weg und zaehlt dafuer ihre
     * Kinder. Ein <script> darin waere ein Kind, das nie verschwindet — die
     * leere Reihe bliebe mit ihrem Aussenabstand stehen (gemessen beim
     * ersten Lauf). */
    if ($kreuz) {
        echo '<script src="' . ui_e(ui_asset('assets/ankuendigung.js')) . '" defer></script>' . "\n";
    }
}

/**
 * DER UMGEBUNGSSTREIFEN  (.demo-hinweis.hinweis-umgebung)
 *
 * Eine Variante des Hinweisstreifens im Ton der Fehlermeldung (Rot-tief auf
 * Rosa, 6,27 : 1) — kein neuer Baustein. Nicht
 * wegklickbar, aus demselben Grund wie der Demo-Hinweis: Wer eine Pause
 * macht und zurückkommt, soll wieder sehen, wo er ist.
 */
function ui_umgebung_hinweis(): void
{
    $u = ui_umgebung();
    if ($u === null) { return; }
    ?>
<div class="demo-hinweis hinweis-umgebung" role="status">
  <?= ui_symbol('server', 'symbol-gross') ?>
  <p><strong><?= ui_e($u['name']) ?></strong> — Testdaten, kein Echtbetrieb.</p>
</div>
<?php }

/**
 * DIE ANKÜNDIGUNG  (.meldung.meldung-ankuendigung)
 *
 * Gibt zurück, ob ein Kreuz dasteht — dann braucht die Seite das Skript
 * (ui_hinweise() bindet es hinter der Reihe ein).
 *
 * Die vorhandene Meldung in ihrem Ton (info/warn), mit einem Kreuz in der
 * Aktionsspalte. Das Kreuz ist ein FORMULAR und kein Knopf mit Skript: Es
 * geht damit auch dort, wo kein Skript das Token kennt (Anmeldeseite);
 * `assets/ankuendigung.js` macht daraus, wo es kann, ein Schließen ohne
 * Neuladen.
 *
 * KEIN KREUZ OHNE SITZUNG. Die lesenden Seiten (Handbuch, Rechtstexte)
 * starten ohne Cookie keine, und die Setzseite hat eine eigene
 * (`sitzung_starten('passwort')`) — ein Kreuz dort schlösse in
 * einer Sitzung, die die nächste Seite nicht liest. Der Streifen steht dann
 * ohne Kreuz da; schließen lässt er sich auf jeder anderen Seite.
 *
 * DER ERSTE SATZ WIRD FETT, wie im freigegebenen Bild: „Wartung am Dienstag,
 * 30.09.2026, 20:00 bis 21:00." ist der Satz, den man beim Vorbeiscrollen
 * lesen soll. Erkannt wird er an einem Satzzeichen mit Leerzeichen und
 * Großbuchstaben dahinter, frühestens nach zwölf Zeichen — sonst bräche
 * „z. B. Wartung" hinter dem „z.". Ein einziger Satz bleibt ganz normal.
 */
function ui_ankuendigung(): bool
{
    if (!function_exists('app_state_mehrere')) { return false; }   // Einrichter: keine Datenbank
    require_once __DIR__ . '/ankuendigung_lib.php';
    $a = ankuendigung();
    if ($a === null || ankuendigung_weggeklickt($a)) { return false; }

    $auftakt = '';
    $text = $a['text'];
    if (preg_match('/^(.{12,}?[.!?])\s+(?=\p{Lu})(.+)\z/su', $text, $m)) {
        $auftakt = $m[1];
        $text = $m[2];
    }

    $kreuz = '';
    $sitzungApp = session_status() === PHP_SESSION_ACTIVE
        && !(defined('PW_SESSION_NAME') && session_name() === PW_SESSION_NAME)
        && function_exists('csrf_field');
    if ($sitzungApp) {
        $seite = basename((string)($_SERVER['SCRIPT_NAME'] ?? 'index.php'));
        $abfrage = (string)($_SERVER['QUERY_STRING'] ?? '');
        $kreuz = '<form method="post" action="ankuendigung.php" data-ankuendigung-weg>'
               . csrf_field()
               . '<input type="hidden" name="zurueck" value="'
               . ui_e($seite . ($abfrage !== '' ? '?' . $abfrage : '')) . '">'
               . ui_knopf(['art' => 'symbol', 'symbol' => 'schliessen',
                           'titel' => 'Ankündigung ausblenden'])
               . '</form>';
    }
    echo ui_meldung_markup($a['ton'], $text, $auftakt, $kreuz, 'meldung-ankuendigung'), "\n";
    return $kreuz !== '';
}


/* ---------------------------------------------------------------------------
 * DEMO-HINWEIS  (.demo-hinweis)
 *
 * DAUERHAFT, nicht wegklickbar. Ein Hinweis, den man einmal schließt, ist beim
 * zweiten Besuch nicht mehr da — und genau dann wäre er nötig: Wer nach einer
 * Pause wiederkommt, findet seine Eingaben nicht mehr vor und soll wissen,
 * warum.
 *
 * Er nennt VIER Dinge, und alle vier sind nötig: dass die Daten erfunden sind
 * (sonst liest jemand sie als echte Fälle), dass Ausprobieren erwünscht ist
 * (sonst traut sich niemand), dass alles regelmäßig verworfen wird (sonst ist
 * die Überraschung groß) und dass hier keine echten Daten hineingehören — das
 * ist der Punkt, an dem es ernst wird: Das Schlüsselmaterial dieses Kontos
 * liegt auf dem Server.
 *
 * Er steht INNERHALB des Inhalts, nicht zwischen Kopfleiste und Gerüst.
 * Dort verschoebe er die klebende Leiste um seine eigene Höhe, und im
 * Demo-Konto rutschte sie unter der Kopfleiste hervor.
 * ------------------------------------------------------------------------ */
function ui_demo_hinweis(): void
{
    /* ERST DIE SITZUNG, DANN DIE BIBLIOTHEK. Seit die
     * Streifen auch auf den Seiten ohne Gerüst stehen, läuft diese Funktion
     * im Einrichter — dort gibt es noch keine `config.php`, und
     * `demo_lib.php` zieht `db.php`, das ohne sie wirft. Ohne Anmeldung gibt
     * es kein Demo-Konto; die Frage braucht dann keine Datenbank. Die zweite
     * Wache ist dieselbe wie in `ui_ankuendigung()`: keine Datenbank geladen,
     * kein Streifen, der eine braucht. */
    $uid = $_SESSION['user_id'] ?? null;
    if ($uid === null || !function_exists('db')) { return; }
    if (!function_exists('demo_ist_demo')) {
        if (!is_file(__DIR__ . '/demo_lib.php')) { return; }
        require_once __DIR__ . '/demo_lib.php';
    }
    if (!demo_ist_demo((int)$uid)) { return; }
    /* DIE FRIST NUR MIT MARKE: Ohne Aenderung
     * ist kein Reset in Sicht ausser dem taeglichen — „in etwa 1380 Minuten"
     * hiesse nichts. Die Zahl erscheint, sobald etwas geaendert wurde. */
    $rest = demo_geaendert_seit() > 0 ? demo_reset_in() : 0;
    ?>
<div class="demo-hinweis" role="status">
  <?= ui_symbol('kolben', 'symbol-gross') ?>
  <p><strong>Demo-Konto.</strong> Alle Daten hier sind <strong>frei
  erfunden</strong>. Ausprobieren ist ausdrücklich erwünscht — ändern,
  anlegen, löschen, Gerät koppeln. Der Bestand wird
  <strong>30&nbsp;Minuten nach der ersten Änderung</strong> auf den
  Ausgangsstand zurückgesetzt<?= $rest > 0 ? ', das nächste Mal in etwa '
      . (int)ceil($rest / 60) . '&nbsp;Minuten' : '' ?>.
  <strong>Bitte niemals echte Patienten- oder Einsatzdaten erfassen.</strong></p>
</div>
<?php }


/**
 * DER HINWEIS AUF EINE NEUE DATENSCHUTZERKLAERUNG.
 *
 * WARUM HIER UND NICHT ALS TOR. Eine Datenschutzerklaerung wird nicht
 * angenommen, sondern zur Kenntnis genommen — Widerspruch dagegen ist kein
 * Vertragsschluss, sondern ein Recht. Sie darf deshalb NICHT den Zugang
 * sperren; sie muss aber auffallen, sonst ist die Kenntnisnahme eine
 * Behauptung.
 *
 * DERSELBE PLATZ WIE DER DEMO-HINWEIS, und das ist kein Zufall: Beide sind
 * Aussagen ueber den Zustand dieses Kontos, die auf JEDER Seite gelten und
 * keine Handlung der Seite betreffen. Ein `ui_meldung()` waere falsch — das
 * gehoert zur Handlung, die die Seite gerade ausfuehrt.
 *
 * `$einwilligungOffen` KOMMT AUS `auth_guard.php` und wird hier nicht neu
 * gelesen: Die Abfrage liefe sonst zweimal je Seitenaufbau. Steht die
 * Variable nicht (Seiten ohne Wache, oder ein API-Aufruf), zeigt die
 * Funktion nichts — richtig so, denn dann gibt es auch keine Sitzung.
 */
function ui_datenschutz_hinweis(): void
{
    $offen = $GLOBALS['einwilligungOffen']['hinweis'] ?? [];
    if (!$offen) { return; }
    ?>
<div class="demo-hinweis" role="status">
  <?= ui_symbol('hinweis', 'symbol-gross') ?>
  <p><strong>Die Datenschutzerklärung hat eine neue Fassung.</strong> Sie sagt,
  was mit deinen Daten geschieht — was verschlüsselt liegt, was im Klartext,
  wie lange und warum. <a href="einwilligung.php">Ansehen und bestätigen</a>;
  bis dahin bleibt dieser Hinweis stehen. <strong>Gesperrt wird dafür
  nichts</strong> — eine Kenntnisnahme ist keine Zustimmung.</p>
</div>
<?php }


/* ---------------------------------------------------------------------------
 * MELDUNG  (.meldung)
 *
 * VIER TÖNE, jeder mit Symbol und optionalem fettem Auftakt:
 *
 *   fehler   rot 100    Dreieck    „Nicht gespeichert."
 *   info     blau 100   Kreis-i    Erklärung, Zustand
 *   ok       grün 100   Haken      Vollzug: „Backup erstellt." (bis Schritt 26 blau)
 *   warn     orange 100 Dreieck    Warnung, die kein Fehler ist
 *
 * KEIN GRÜN — eine Farbe, die es in der Marke nicht gibt. Die
 * Vollzugsmeldung ist blau wie der Hinweis und unterscheidet sich durch das
 * SYMBOL: Haken gegen Kreis-i.
 *
 * Farbe ist nie der einzige Träger (Grundregel 3) — deshalb trägt jede
 * Meldung ein Symbol.
 *
 * Signatur wie im Bestand, damit die 21 Aufrufstellen unverändert bleiben:
 *   $hinweis, $fehler, $ton, $einzug
 * $o ergänzt sie um:
 *   auftakt         fetter Auftakt der Hinweiszeile
 *   auftakt_fehler  fetter Auftakt der Fehlerzeile (Vorgabe „Nicht gespeichert.")
 *   knopf           Markup rechts in der Meldung (z. B. „Entsperren")
 * ------------------------------------------------------------------------ */
function ui_meldung(?string $hinweis, ?string $fehler = null,
                    string $ton = 'info', string $einzug = '',
                    array $o = []): void
{
    $zeilen = [];
    if ($hinweis !== null && $hinweis !== '') {
        $zeilen[] = ui_meldung_markup($ton, $hinweis,
            (string)($o['auftakt'] ?? ''), (string)($o['knopf'] ?? ''));
    }
    if ($fehler !== null && $fehler !== '') {
        $zeilen[] = ui_meldung_markup('fehler', $fehler,
            (string)($o['auftakt_fehler'] ?? ''), '');
    }
    if ($zeilen === []) { return; }
    echo implode("\n" . $einzug, $zeilen), "\n";
}

/**
 * Markup einer einzelnen Meldung. Auch von den JS-Erzeugern nachgebaut.
 *
 * `$klasse` BENENNT EINEN VERWENDER, keine Variante: Die
 * Ankündigung trägt `meldung-ankuendigung`, damit ihr Kreuz oben rechts
 * stehen bleibt, statt beim Umbruch allein in eine Zeile zu fallen
 * (style.css). Ton und Symbol bleiben die geschlossene Liste unten.
 */
function ui_meldung_markup(string $ton, string $text, string $auftakt = '',
                           string $knopf = '', string $klasse = ''): string
{
    /* FUENF TOENE, UND DIE LISTE IST GESCHLOSSEN (Design.md 9.5). Ein Ton,
     * den es nicht gibt, ergaebe eine Klasse ohne Regel im Stylesheet —
     * also einen ungestalteten Kasten, und zwar ohne jede Fehlermeldung. Weil
     * die Klasse hier
     * ZUSAMMENGESETZT wird, sieht die Vollstaendigkeitspruefung sie nicht;
     * das kann nur diese Stelle selbst pruefen. */
    $symbole = ['fehler' => 'warnung', 'warn' => 'warnung',
                'ok' => 'haken', 'info' => 'hinweis', 'schutz' => 'schloss'];
    if (!isset($symbole[$ton])) {
        throw new InvalidArgumentException(
            'Unbekannter Meldungston „' . $ton . '". Erlaubt: '
            . implode(', ', array_keys($symbole)) . '.');
    }
    $sym = $symbole[$ton];
    $m = '<div class="meldung meldung-' . ui_e($ton) . ($klasse !== '' ? ' ' . ui_e($klasse) : '')
       . '" role="' . ($ton === 'fehler' ? 'alert' : 'status') . '">';
    $m .= ui_symbol($sym, 'symbol-gross');
    $m .= '<p>';
    if ($auftakt !== '') { $m .= '<strong>' . ui_e($auftakt) . '</strong> '; }
    $m .= ui_e($text) . '</p>';
    if ($knopf !== '') { $m .= '<div class="meldung-aktion">' . $knopf . '</div>'; }
    return $m . '</div>';
}


/* ---------------------------------------------------------------------------
 * KNOPF  (.knopf)
 *
 * EINE HÖHE: 44 px, mobil wie Desktop, auch für Zeilenaktionen. Es gibt keine
 * Kompaktvariante — was kleiner ist, ist kein Knopf, sondern ein Link mit
 * Symbol. Der Bestand hatte sechs Varianten und sechs
 * ortsgebundene Größen; `.btn-primary` trug global `width:100%` und wurde an
 * zehn Stellen zurückgenommen.
 *
 * VIER ARTEN, nach Bedeutung und nicht nach Aussehen:
 *   primaer   Dunkelblau, Schrift Schnee — die eine Haupthandlung
 *   neutral   Rahmen — alles Übrige, auch „Bearbeiten"
 *   gefahr    rot 700, Schrift Schnee — Löschen (bis Schritt 26 roter Rahmen)
 *   leise     nur Schrift — Abbrechen, Nebenwege
 *   symbol    44 x 44, nur ein Zeichen (braucht 'titel')
 *
 * $o: text, href, symbol, art, titel, klasse, typ, name, wert, attr, breit
 * ------------------------------------------------------------------------ */
function ui_knopf(array $o): string
{
    $art  = (string)($o['art'] ?? 'neutral');
    $text = (string)($o['text'] ?? '');
    $k = 'knopf knopf-' . $art;
    if ($art === 'symbol') { $k = 'knopf knopf-symbol'; }
    if (!empty($o['breit']))  { $k .= ' knopf-breit'; }
    if (!empty($o['klasse'])) { $k .= ' ' . (string)$o['klasse']; }

    $inneres = '';
    if (!empty($o['symbol'])) { $inneres .= ui_symbol((string)$o['symbol'], 'symbol-gross'); }
    if ($text !== '') {
        $inneres .= '<span>' . ui_e($text) . '</span>';
    } elseif (!empty($o['titel'])) {
        $inneres .= '<span class="nur-vorlesen">' . ui_e((string)$o['titel']) . '</span>';
    }

    $attr = (string)($o['attr'] ?? '');
    if (!empty($o['titel'])) { $attr .= ' title="' . ui_e((string)$o['titel']) . '"'; }

    if (!empty($o['href'])) {
        return '<a class="' . $k . '" href="' . ui_e((string)$o['href']) . '"' . $attr . '>'
             . $inneres . '</a>';
    }
    $b = '<button class="' . $k . '" type="' . ui_e((string)($o['typ'] ?? 'submit')) . '"';
    if (!empty($o['name'])) { $b .= ' name="' . ui_e((string)$o['name']) . '"'; }
    if (isset($o['wert']))  { $b .= ' value="' . ui_e((string)$o['wert']) . '"'; }
    return $b . $attr . '>' . $inneres . '</button>';
}


/* ---------------------------------------------------------------------------
 * WERTEKASTEN, KLEINE STUFE  (.codeblock.codeblock-lang)
 *
 * Fuer LANGE Werte: Cron-Zeile, Token-Adresse, Setz-Link,
 * Serverschluessel-Zeile, Geraete-ID und API-Schluessel. Die grosse Stufe
 * (`.codeblock-wert`) ist fuer sechs Zeichen gemacht und sperrt sie zusaetzlich
 * — bei hundert Zeichen ergibt das drei Zeilen in Plakatgroesse.
 *
 * DER KNOPF IST TEIL DES BAUSTEINS und nicht Sache der Seite: Ein Wert, den man
 * kopieren soll, und ein Knopf, der ihn kopiert, gehoeren zusammen — sonst
 * baut ihn die naechste Seite anders. Er braucht `assets/kopieren.js`; wer
 * diesen Baustein benutzt, nimmt das Skript in `ui_seite_ende(['skripte' =>
 * …])` mit.
 *
 * OHNE JAVASCRIPT bleibt der Wert lesbar und markierbar — der Knopf verschwindet
 * dann (das Skript blendet ihn ein). Ein Knopf, der nichts tut, waere schlechter
 * als keiner.
 *
 * $wert  der Wert selbst (wird maskiert)
 * $titel optionale Kleinzeile darueber ("Adresse")
 * ------------------------------------------------------------------------ */
function ui_codeblock_lang(string $wert, string $titel = ''): string
{
    $h  = '<div class="codeblock codeblock-lang">' . "\n";
    $h .= '  <div class="codeblock-text">' . "\n";
    if ($titel !== '') {
        $h .= '    <p class="codeblock-titel">' . ui_e($titel) . "</p>\n";
    }
    $h .= '    <p class="codeblock-wert-lang" data-kopierwert>' . ui_e($wert) . "</p>\n";
    $h .= "  </div>\n";
    $h .= '  ' . ui_knopf(['text' => 'Kopieren', 'art' => 'leise', 'typ' => 'button',
                            'attr' => ' data-kopieren hidden']) . "\n";
    return $h . "</div>\n";
}


/* ---------------------------------------------------------------------------
 * PLAKETTE  (.plakette)
 *
 * Plaketten tragen KEIN Häkchen: Ihr Vorhandensein ist das Häkchen. Und sie
 * sind KEINE Bedienelemente — wer eine anklickbar braucht, nimmt einen Knopf.
 * 
 *
 * Töne: neutral (Zahl ohne Wertung) · gruen (Zustand in Ordnung: aktuell,
 * freigegeben, an, läuft) · blau (Eigenschaft: Sekundär, verschlüsselt,
 * Fassung) · orange (Aufmerksamkeit: überfällig) · rot (arbeitet nicht: nie
 * gesichert, leer).
 *
 * ORANGE UND ROT TRAGEN DAS WARNZEICHEN VON SELBST. Die Marke verlangt es an
 * jeder Warnung, und wer es an der Aufrufstelle setzt, vergisst es.
 * `'schlicht' => true` lässt es weg, wo die Farbe NICHT warnt: Merkmale eines
 * Einsatzes (Winde, Bergwacht, Fehleinsatz), der Umfang eines Vorgangs
 * (Zählwerte einer Vorschau) und „neu". Im Browser baut dieselbe Plakette
 * `EdHtml.plakette()` (assets/html.js); wer hier etwas ändert, ändert es dort.
 * ------------------------------------------------------------------------ */
function ui_plakette(string $text, array $o = []): string
{
    $ton = (string)($o['ton'] ?? 'neutral');
    $p = '<span class="plakette plakette-' . ui_e($ton) . '">';
    $symbol = (string)($o['symbol'] ?? '');
    if ($symbol === '' && empty($o['schlicht']) && in_array($ton, ['orange', 'rot'], true)) {
        $symbol = 'warnung';
    }
    if ($symbol !== '') { $p .= ui_symbol($symbol); }
    $p .= ui_e($text);
    if (!empty($o['entfernen'])) {
        $p .= '<button type="button" class="plakette-weg" '
            . 'aria-label="' . ui_e($text . ' entfernen') . '" '
            . (string)($o['entfernen_attr'] ?? '') . '>' . ui_symbol('schliessen') . '</button>';
    }
    return $p . '</span>';
}


/* ---------------------------------------------------------------------------
 * LADEPLATZ  (.ladeplatz)
 *
 * Ring und Satz an der Stelle eines Inhalts, den der Browser noch holt oder
 * oeffnet. Ausgegeben wird er VERBORGEN; `EdHtml.ladeplatz()` zeigt ihn
 * nach 300 ms, wechselt den Satz (lädt · wartet auf das Passwort · öffnet)
 * und nimmt ihn wieder weg. `role="status"` und `aria-live="polite"` sagen
 * den Satz an, der Ring ist Schmuck.
 *
 * Optionen: `still` (Ring steht, Zustand „wartet"), `sichtbar` (sofort
 * zeigen), `attr` (rohe Attribute, z. B. eine id).
 * ------------------------------------------------------------------------ */
function ui_ladeplatz(string $text, array $o = []): string
{
    return '<div class="ladeplatz' . (!empty($o['still']) ? ' ladeplatz-still' : '') . '"'
        . ' role="status" aria-live="polite"' . (string)($o['attr'] ?? '')
        . (empty($o['sichtbar']) ? ' hidden' : '') . '>'
        . '<span class="ladeplatz-ring" aria-hidden="true"></span>'
        . '<span class="ladeplatz-text">' . ui_e($text) . '</span></div>';
}


/* ---------------------------------------------------------------------------
 * KARTE  (.karte) — der Inhaltsblock
 *
 * Jeder Inhaltsblock ist eine Karte mit Titel in Bricolage, optionaler Zahl
 * (gedämpft) und GENAU EINER Kopfaktion rechts als Link mit Symbol:
 * „Bearbeiten" oder ein Anlegen-Weg („+ Nachtragen"), beide in der Linkfarbe.
 * Eine zweite Kopfaktion gibt es nicht — was mehr braucht, bekommt ein
 * Aktionsmenü.
 *
 * Zugeklappte Karten tragen den Winkel links im Kopf, rechts den STAND
 * („keine", „vom Diensttag", „kein Streifen") und die Plakette (Konzept OF,
 * OF-02, E-OF-42). Bis Web 24.2 hiess der Stand `vorschau`, und die Plakette
 * fiel im zugeklappten Zweig still weg — Status, Hintergrundjobs,
 * Servereinstellungen und Komplett-Backup brauchen beides im Kopf. Eine
 * KOPFAKTION traegt die Klappkarte weiter nicht: Sie stuende im <summary>,
 * ein Knopf im Knopf. Steht der Anker der Adresse auf der Karte oder in
 * ihr, klappt `assets/klappkarte.js` sie auf — so ist sie nach dem
 * Speichern offen und die Meldung zu sehen.
 *
 * $o: titel, zahl, aktion ['text','href','symbol','art','form','attr'],
 *     zu (bool), stand, offen (bool), klasse, id, plakette, geschuetzt (bool),
 *     symbol (Bereichszeichen vor dem Titel — nur mit 'klasse' => 'karte-bereich')
 *
 * DIE BEREICHSKARTE. `symbol` setzt ein
 * rundes Zeichen in Dunkelblau vor den Titel; zusammen mit der Klasse
 * `.karte-bereich` steht der Kopf auf Rauch und die Gruppe aus Zeichen, Titel
 * und Zahl MITTIG. Gedacht für die Einstellungen-Übersicht; ein zweiter
 * Verwender braucht einen Grund (Design.md 9.1). Eine Bereichskarte trägt
 * KEINE Kopfaktion — mittig gesetzt hätte sie keinen Platz. Das Zeichen ist
 * `aria-hidden` wie jedes Symbol; der Titel daneben sagt, was es meint.
 *
 * DIE KOPFAKTION KANN AUCH EIN ABSENDEKNOPF SEIN. „Jetzt sichern"
 * auf der Kontoseite ist ein POST, kein Link — mit `form` wird aus dem <a>
 * ein <button type="submit" form="…">, gleiche Klasse, gleiches Aussehen.
 * Ein <form> um den Knopf ginge nicht: Der Kartenkopf steht bereits in einem
 * Formular, und verschachtelte Formulare gibt es in HTML nicht.
 * ------------------------------------------------------------------------ */
function ui_karte_start(array $o = []): void
{
    $zu = !empty($o['zu']) || isset($o['stand']);

    /* 'geschuetzt' => true haengt das SCHLOSS an den Kartentitel.
     *
     * Gedacht ist es fuer eine Karte, deren Inhalt vollstaendig im `pat_blob`
     * liegt, ohne dass ein einzelnes Feld das Zeichen tragen KANN: Die Karte
     * „Notizen" enthaelt genau ein Feld, und dessen Beschriftung heisst wie die
     * Karte — $labelSichtbar() blendet sie deshalb aus (sie stuende zweimal
     * da), und mit ihr verschwand das Schloss. Uebrig blieb die Kleinzeile
     * „Ende-zu-Ende-verschluesselt", also ein Text, wo die Karte „PatientIn"
     * daneben acht Schloesser zeigt. Wer das nebeneinander sieht, liest den
     * Unterschied als Aussage ueber die Sache — und liest falsch.
     *
     * DAS ZEICHEN STEHT IM <h2>, nicht daneben. `.karte-kopf` ist ein
     * Flex-Kasten mit `gap`; ein eigenes Flex-Kind bekaeme den Abstand zweimal
     * (gap plus das `margin-left` von `.symbol-schutz`). Im Titel verhaelt es
     * sich genau wie in einer Feldbeschriftung: Wort, dann Symbol. Keine neue
     * CSS-Regel, keine neue Darstellung — derselbe Baustein an einer weiteren
     * Stelle. */
    $titel = ui_e((string)($o['titel'] ?? ''))
           . (!empty($o['geschuetzt'])
               ? ui_symbol('schloss', 'symbol-schutz', 'Ende-zu-Ende-verschlüsselt')
               : '');
    $k  = 'karte' . (!empty($o['klasse']) ? ' ' . (string)$o['klasse'] : '');
    $id = !empty($o['id']) ? ' id="' . ui_e((string)$o['id']) . '"' : '';

    if ($zu) {
        echo '<details class="' . $k . ' karte-klappbar"' . $id
           . (!empty($o['offen']) ? ' open' : '') . ">\n";
        echo '  <summary class="karte-kopf">' . "\n";
        echo '    ' . ui_symbol('winkel', 'akkordeon-winkel') . "\n";
        echo '    <h2 class="karte-titel">' . $titel . "</h2>\n";
        if (isset($o['zahl'])) {
            echo '    <span class="karte-zahl">' . ui_e((string)$o['zahl']) . "</span>\n";
        }
        /* STAND UND PLAKETTE SIND EINE GRUPPE: Bricht der Kopf am Handy um,
           gehen beide zusammen rechtsbuendig in die zweite Zeile. Bis Web
           24.6 waren es zwei Geschwister, und die Plakette stand dann allein
           links unter dem Titel (OF-06, Servereinstellungen bei 390 px). */
        if (isset($o['stand']) || !empty($o['plakette'])) {
            echo '    <span class="karte-stand-gruppe">';
            if (isset($o['stand'])) {
                echo '<span class="karte-stand">' . ui_e((string)$o['stand']) . '</span>';
            }
            if (!empty($o['plakette'])) {
                echo (string)$o['plakette'];
            }
            echo "</span>\n";
        }
        echo "  </summary>\n";
        echo '  <div class="karte-inhalt">' . "\n";
        return;
    }

    echo '<section class="' . $k . '"' . $id . ">\n";
    if (isset($o['titel'])) {
        echo '  <div class="karte-kopf">' . "\n";
        if (!empty($o['symbol'])) {
            echo '    <span class="bereich-zeichen">' . ui_symbol((string)$o['symbol'])
               . "</span>\n";
        }
        echo '    <h2 class="karte-titel">' . $titel . "</h2>\n";
        if (isset($o['zahl'])) {
            echo '    <span class="karte-zahl">' . ui_e((string)$o['zahl']) . "</span>\n";
        }
        /* Eine Plakette neben Titel und Zahl („Backups 3
         * [überfällig · 23 Tage]"). Sie sagt den ZUSTAND des Karteninhalts —
         * und gehört deshalb dorthin, wo man den Titel liest, nicht in die
         * erste Zeile darunter. Fertiges Markup aus ui_plakette(). */
        if (!empty($o['plakette'])) {
            echo '    ' . (string)$o['plakette'] . "\n";
        }
        if (!empty($o['aktion'])) {
            $a = $o['aktion'];
            $art = (string)($a['art'] ?? 'blau');
            $k   = 'karte-aktion karte-aktion-' . ui_e($art);
            $inhalt = (!empty($a['symbol']) ? ui_symbol((string)$a['symbol']) : '')
                    . '<span>' . ui_e((string)($a['text'] ?? '')) . '</span>';
            $extra = !empty($a['attr']) ? ' ' . (string)$a['attr'] : '';
            if (!empty($a['form'])) {
                echo '    <button type="submit" class="' . $k . '" form="'
                   . ui_e((string)$a['form']) . '"' . $extra . '>' . $inhalt . "</button>\n";
            } else {
                echo '    <a class="' . $k . '" href="'
                   . ui_e((string)($a['href'] ?? '#')) . '"' . $extra . '>'
                   . $inhalt . "</a>\n";
            }
        }
        echo "  </div>\n";
    }
    echo '  <div class="karte-inhalt">' . "\n";
}

function ui_karte_ende(bool $klappbar = false): void
{
    echo "  </div>\n" . ($klappbar ? "</details>\n" : "</section>\n");
}


/* ---------------------------------------------------------------------------
 * ZUM ANFANG  (.nach-oben)
 *
 * Der Rueckweg am Ende eines langen Abschnitts. Eine Standortseite mit zehn
 * Rettungsmitteln und drei Dutzend Zielkliniken ist mehrere Bildschirme lang;
 * wer unten ankommt, will nicht dorthin zurueckwischen, wo das
 * Inhaltsverzeichnis steht.
 *
 * EIGENE FUNKTION UND KEINE OPTION AN `ui_karte_ende()`: Die hat als einziger
 * Baustein kein `array $o`, dafuer 115 Aufrufstellen — eine Signaturaenderung
 * kostete 115 Zeilen fuer eine Zeile Gewinn. Und so steht sie in der
 * erzeugten Bausteintabelle.
 *
 * `.knopf knopf-leise` GIBT ES SCHON, und die Klasse ist hier kein Zierrat:
 * Der Bilderlauf misst Bedienhoehen an `.knopf`. Ein eigener Klassenname
 * waere aus seiner Messung gefallen, und ein ungestalteter Knopf fiele
 * niemandem auf.
 *
 * KEIN `scroll-margin-top`: `html` traegt bereits `scroll-padding-top`; die
 * zweite Angabe war schon einmal gebaut und wieder ausgebaut, weil sie sich
 * addierte (gemessen 140 statt 72 px).
 *
 * DAS ZIEL IST `#inhalt` — die Kennung, die `ui_leiste_ende()` ohnehin an das
 * `<main>` haengt. Zuerst stand hier `#seitenanfang`, eine Kennung, die es in
 * dieser Anwendung nirgends gibt: Der Knopf sprang nach nirgendwo, und weil
 * ein Verweis auf ein fehlendes Ziel weder Fehler noch Meldung erzeugt, waere
 * das erst jemandem aufgefallen, der ihn drueckt. Eine zweite Kennung
 * anzulegen hiesse, dieselbe Stelle zweimal zu benennen.
 * ------------------------------------------------------------------------ */
function ui_nach_oben(string $ziel = '#inhalt'): void
{
    echo '  <p class="nach-oben">'
       . ui_knopf(['text' => 'Zum Anfang', 'symbol' => 'pfeil-hoch',
                   'art' => 'leise', 'href' => $ziel])
       . "</p>\n";
}


/* ---------------------------------------------------------------------------
 * SPRUNGLISTE  (.sprungliste / .sprungziel)
 *
 * Eine umbrechende Zeile runder Marken ueber einer langen Liste: Artzeichen
 * plus Name, ein Klick springt zur Zeile. Sie ersetzt kein Inhaltsverzeichnis
 * der SEITE (das sind die Kennzahlen am Kopf und die Unterpunkte der Leiste),
 * sondern fuehrt INNERHALB einer Liste — deshalb steht sie in der Karte und
 * nicht darueber.
 *
 * AB SECHS EINTRAEGEN (`SD_HILFE_AB`, stammdaten_ui.php). Darunter sieht man
 * die ganze Liste ohne zu rollen, und eine Sprungliste waere eine zweite
 * Aufzaehlung derselben Namen.
 *
 * SIE IST EIN `<nav>` MIT `<a>`, KEIN KNOPF. Ein Sprungziel ist Navigation:
 * Es aendert nichts, es steht im Verlauf, und der Rueckwaertsknopf bringt
 * einen zurueck. Dieselbe Ueberlegung traegt `.listenfilter` auf der
 * Suchseite, die ebenfalls als `<a>` gebaut ist.
 *
 * DIE PILLE HEISST IM ZIELZUSTAND `.aktiv` UND NICHT `.ziel`. Das Mockup
 * schreibt `.ziel`, aber `.aktiv` ist in dieser Anwendung seit Langem das
 * Wort fuer „hier stehst du" — Kopfleiste, Leiste, Kennzahl, Listenfilter,
 * Blattzeile und Seitenknopf tragen es, und `.kennzahl.aktiv` ist Zeichen
 * fuer Zeichen dieselbe Deklaration. Ein zweiter Name fuer denselben Zustand
 * ist eine zweite Sprache.
 *
 * KEIN `scroll-margin-top` AN DEN ZIELEN: `html` traegt
 * `scroll-padding-top` (style.css), und das gilt fuer jedes Sprungziel der
 * Seite. Die zweite Angabe war einmal gebaut und addierte sich (gemessen
 * 140 statt 72 px).
 *
 * $o: eintraege [ ['text', 'href', 'vorn' (fertiges Markup, meist ein
 *     Artzeichen)] ], label (Beschriftung fuer die Vorlesesoftware)
 * ------------------------------------------------------------------------ */
function ui_sprungliste(array $o): void
{
    $eintraege = (array)($o['eintraege'] ?? []);
    if (!$eintraege) { return; }
    echo '  <nav class="sprungliste" aria-label="'
       . ui_e((string)($o['label'] ?? 'Zu einem Eintrag springen')) . '">' . "\n";
    foreach ($eintraege as $e) {
        echo '    <a class="sprungziel" href="' . ui_e((string)$e['href']) . '">'
           . (string)($e['vorn'] ?? '')
           . '<span class="sprungziel-text">' . ui_e((string)$e['text']) . '</span>'
           . "</a>\n";
    }
    echo "  </nav>\n";
}


/* ---------------------------------------------------------------------------
 * KARTENFILTER  (.kartenfilter)
 *
 * Ein Feld mit Lupe ueber einer langen Liste in einer Karte: Tippen blendet
 * aus, was nicht passt — im Browser, ohne Anfrage. Erst ab `SD_HILFE_AB`
 * Eintraegen; darunter ist die Liste kuerzer als das Feld darueber.
 *
 * ER HEISST NICHT `.filterfeld`. Das Stylesheet fuehrt
 * `.filterfelder` (Mehrzahl) als Innenabstand einer aufgeklappten
 * Filtergruppe der Suchseite. Zwei Klassen, die sich um ein `r`
 * unterscheiden und Verschiedenes meinen, sind derselbe Fehler, den
 * `.listenfilter-zahl` einmal ausdruecklich umgangen hat („SIE HEISST NICHT
 * `.filterzahl`. Diese Klasse ist vergeben", style.css). `.kartenfilter`
 * sagt zugleich, wo er steht — in einer Karte, nicht am Seitenkopf.
 *
 * ER IST NICHT DAS GROSSE SUCHFELD. `.suchfeld` ist 48 px hoch
 * (`--suchfeld`), und das ist die eine benannte Ausnahme von der
 * 44/36-Regel: Es ist die Haupthandlung SEINER Seite. Ein Filter in einer
 * von sechs Karten ist das nicht — hier gilt die Regel, nicht die Ausnahme.
 * Uebernommen ist von dort, was dort schon richtig ist: die Lupe absolut
 * links mit `pointer-events:none` in einem `align-items:center`-Behaelter
 * (also OHNE `top`, das sich in der zweiten Bedienhoehe verrechnete), das
 * Loeschkreuz rechts und die Beschriftung fuer die Vorlesesoftware.
 *
 * DER LEERZUSTAND STEHT IM MARKUP, nicht im Skript. Weder Mockup noch
 * Konzept sagen, was in der Karte steht, wenn nichts uebrig bleibt; ohne
 * Antwort sieht eine gefilterte Liste ohne Treffer aus wie eine leere Liste.
 * Der Absatz steht deshalb hier, verborgen, und das Skript blendet ihn ein.
 *
 * $o: id (Kennung des Eingabefelds), ziel (Kennung des Listenbehaelters),
 *     label (Beschriftung fuer die Vorlesesoftware), platzhalter
 * ------------------------------------------------------------------------ */
function ui_kartenfilter(array $o): void
{
    $id   = (string)$o['id'];
    $ziel = (string)$o['ziel'];
    echo '  <div class="kartenfilter" data-kartenfilter="' . ui_e($ziel) . '">' . "\n";
    echo '    ' . ui_symbol('lupe', 'kartenfilter-lupe') . "\n";
    echo '    <label class="nur-vorlesen" for="' . ui_e($id) . '">'
       . ui_e((string)($o['label'] ?? 'Liste filtern')) . "</label>\n";
    /* `type="search"` und NICHT `type="text"`: Die Tastatur des Handys zeigt
       dann eine Suchtaste statt einer Zeilenschaltung, und Vorlesesoftware
       nennt das Feld ein Suchfeld. Das browsereigene Kreuz stellt `style.css`
       ab — es sitzt je nach Browser woanders, und daneben stuende unseres. */
    echo '    <input type="search" id="' . ui_e($id) . '" autocomplete="off"'
       . ' spellcheck="false" placeholder="'
       . ui_e((string)($o['platzhalter'] ?? 'Filtern')) . '">' . "\n";
    echo '    <button type="button" class="kartenfilter-x" hidden title="Filter leeren">'
       . ui_symbol('schliessen', '', 'Filter leeren') . "</button>\n";
    echo "  </div>\n";
    /* DER ZWEITE SATZ SAGT, WAS DER FILTER VERDECKT — alles Uebrige.
       Angelegt wird im Dialog, und dessen Oeffner steht im KARTENKOPF, also
       ausserhalb der gefilterten Liste: „Anlegen" ist auch bei null Treffern
       da. „Leere den Filter, um etwas anzulegen" waere eine Sackgasse, die
       es nicht gibt. */
    echo '  <p class="kartenfilter-leer feld-hinweis" data-leer-fuer="' . ui_e($ziel)
       . '" hidden>Kein Eintrag passt dazu. Leere den Filter, um wieder alle'
       . ' zu sehen.</p>' . "\n";
}


/* ---------------------------------------------------------------------------
 * ZEILE  (.zeile)
 *
 * Text links (fett plus Kleinzeile), Plaketten, Aktionen rechts. Am Desktop
 * sind die Aktionen Knöpfe zu 44 px, mobil ein einziges „⋯" je Zeile, das
 * dasselbe Aktionsblatt öffnet.
 *
 * DIE GANZE ZEILE ALS VERWEIS (`href_ganz`). Die
 * Standortliste fuehrt auf je eine Seite; dort ist nicht der Name der Link,
 * sondern die Zeile, und rechts steht ein Winkel statt eines Knopfes. Zwei
 * Dinge folgen daraus:
 *   - Der Behaelter ist dann ein `<a>`, kein `<div>`. Ein `<a>` DARF keine
 *     Knoepfe oder Links enthalten; `aktionen` und `href` bleiben deshalb in
 *     dieser Form leer, und wer sie doch mitgibt, bekommt sie nicht
 *     gerendert — lieber eine fehlende Schaltflaeche als verschachteltes
 *     Markup, das je nach Browser anders zerfaellt.
 *   - Der Winkel steht in `zeile-aktionen`, also am selben Platz wie sonst
 *     die Knoepfe. Er ist Zierde und traegt keinen eigenen Namen: Was die
 *     Zeile tut, sagt ihr Text.
 *
 * DIE AUFKLAPPBARE ZEILE (`daten`). Hat eine
 * Zeile Angaben, die nicht in den Satz passen (die `daten` eines
 * Protokolleintrags), wird sie ein `<details class="zeile-mehr">`, dessen
 * `<summary>` die Zeile IST; die Angaben stehen darunter als Liste. Der
 * Winkel steht in der Aktionsspalte. Kein „⋯"-Blatt auf dem Handy:
 * Aufklappen ist keine Handlung, sondern Lesen. `aktionsspalte => true`
 * haelt die leere Spalte in Zeilen OHNE Angaben, damit alle Plaketten einer
 * Liste auf einer Kante enden (Vorgabe 17.09.2026).
 *
 * $o: vorn (Markup), text, klein, plaketten (Markup), aktionen (Markup),
 *     href, href_ganz, klasse, attr, daten (Liste von [Schluessel, Wert]),
 *     aktionsspalte (bool)
 * ------------------------------------------------------------------------ */
function ui_zeile(array $o): void
{
    $daten = (array)($o['daten'] ?? []);
    if ($daten !== []) {
        ui_zeile_mehr($o, $daten);
        return;
    }
    $ganz = trim((string)($o['href_ganz'] ?? ''));
    $k = 'zeile' . (!empty($o['klasse']) ? ' ' . (string)$o['klasse'] : '');
    /* `attr` wie bei ui_knopf() und ui_aktionen(): fertige Attribute, die der
     * Aufrufer anhaengt — etwa `data-…` und `tabindex` fuer eine Zeile, die
     * mit etwas anderem auf der Seite verknuepft ist (tag_spuren.php).
     * Keine neue Darstellung, nur dieselbe Zusatzoption an einem dritten
     * Baustein. */
    echo ($ganz !== ''
        ? '<a class="' . $k . '" href="' . ui_e($ganz) . '"'
        : '<div class="' . $k . '"') . (string)($o['attr'] ?? '') . '>' . "\n";
    /* VORN steht, was VOR dem Text gehört: in der NutzerInnen-Liste das
     * Auswahlkästchen. Es gehört nicht zu den Aktionen rechts — es wählt die
     * Zeile aus, statt an ihr zu handeln, und in der Tabellenfassung derselben
     * Liste steht es ebenfalls in der ersten Spalte. Fertiges Markup. */
    if (!empty($o['vorn'])) {
        echo '  <div class="zeile-vorn">' . (string)$o['vorn'] . "</div>\n";
    }
    echo '  <div class="zeile-text">' . "\n";
    $t = '<span class="zeile-haupt">' . ui_e((string)($o['text'] ?? '')) . '</span>';
    echo '    ' . (!empty($o['href']) && $ganz === ''
        ? '<a href="' . ui_e((string)$o['href']) . '">' . $t . '</a>'
        : $t) . "\n";
    if (!empty($o['klein'])) {
        echo '    <span class="zeile-klein">' . ui_e((string)$o['klein']) . "</span>\n";
    }
    echo "  </div>\n";
    if (!empty($o['plaketten'])) {
        echo '  <div class="zeile-plaketten">' . (string)$o['plaketten'] . "</div>\n";
    }
    if ($ganz !== '') {
        echo '  <div class="zeile-aktionen">'
           . ui_symbol('winkel', 'symbol-rechts zeile-weiter') . "</div>\n";
    } elseif (!empty($o['aktionen'])) {
        echo '  <div class="zeile-aktionen">' . (string)$o['aktionen'] . "</div>\n";
    } elseif (!empty($o['aktionsspalte'])) {
        echo '  <div class="zeile-aktionen"></div>' . "\n";
    }
    echo ($ganz !== '' ? "</a>\n" : "</div>\n");
}

/**
 * Die aufklappbare Fassung von `ui_zeile()` — siehe dort.
 *
 * DAS `<summary>` IST IMMER ERSTES KIND seines `<details>`. `.zeile:first-child`
 * naehme ihm deshalb den oberen Innenabstand, und aufklappbare Zeilen waeren
 * 13 px niedriger als die uebrigen (gemessen).
 * `style.css` setzt die Gegenregel an `.zeile-mehr > summary.zeile`.
 */
function ui_zeile_mehr(array $o, array $daten): void
{
    $k = 'zeile' . (!empty($o['klasse']) ? ' ' . (string)$o['klasse'] : '');
    echo '<details class="zeile-mehr"' . (string)($o['attr'] ?? '') . '>'
       . '<summary class="' . $k . '">' . "\n";
    echo '  <div class="zeile-text">' . "\n";
    echo '    <span class="zeile-haupt">' . ui_e((string)($o['text'] ?? '')) . "</span>\n";
    if (!empty($o['klein'])) {
        echo '    <span class="zeile-klein">' . ui_e((string)$o['klein']) . "</span>\n";
    }
    echo "  </div>\n";
    if (!empty($o['plaketten'])) {
        echo '  <div class="zeile-plaketten">' . (string)$o['plaketten'] . "</div>\n";
    }
    echo '  <div class="zeile-aktionen">' . ui_symbol('winkel', 'zeile-winkel') . "</div>\n";
    echo "</summary>\n" . '<dl class="zeile-daten">';
    foreach ($daten as [$schluessel, $wert]) {
        echo '<dt>' . ui_e((string)$schluessel) . '</dt><dd>' . ui_e((string)$wert) . '</dd>';
    }
    echo "</dl></details>\n";
}


/* ---------------------------------------------------------------------------
 * REITER  (.reiter-rahmen, .reiter, .reiter-punkt, .reiter-abgesetzt)
 *
 * Wechsel zwischen gleichrangigen Sichten EINER Seite — serverseitig, jeder
 * Reiter ist ein Verweis. Dunkelblau unterstrichen wie der aktive Punkt der
 * Kopfleiste: „hier stehst du". Drei Verwender sind geplant: Protokoll (hier
 * entstanden), Statistik, Rechtstexte.
 *
 * WARUM NICHT DAS SEGMENT UND NICHT DIE FILTERPILLEN (geprüft und
 * verworfen): Das Segment ist fuer wenige kurze Moeglichkeiten, sieben Woerter
 * passen bei 400 px nicht. Die Pillen stehen eine Zeile tiefer als
 * Zeitraumfilter — zwei Reihen gleich aussehender Pillen mit verschiedener
 * Bedeutung waeren die Verwechslung.
 *
 * UNTER 720 px ROLLT DIE REIHE IN IHREM EIGENEN BEHAELTER; die Seite laeuft
 * nie waagerecht aus dem Bild. `assets/reiter.js` holt den aktiven Reiter ins
 * Bild und setzt den Verlauf am Rand — ohne Skript rollt die Reihe trotzdem.
 *
 * SEITEN MIT REITERN TRAGEN KEINE UNTERPUNKTE IN DER LEISTE: `menue.js` baut
 * keine, wenn `#inhalt` eine `.reiter`-Reihe enthaelt.
 *
 * EIN BAUSTEIN FUER ZWEI EBENEN (Konzept OF, E-OF-17, -40). Die
 * Bereichszeile der Einstellungen (`ui_bereichszeile()`) ist dieselbe Reihe
 * in einer zweiten LAGE (`klasse` => 'reiter-bereiche'): gleiche Schrift,
 * gleiche Hoehe, gleicher Unterstrich. Zwei Formen fuer zwei Reihen
 * uebereinander waeren zwei Bausteine gewesen.
 *
 * $o: label (fuer die Vorlesesoftware), klasse (Lagevariante am Rahmen),
 *     punkte [ ['text', 'href',
 *     'aktiv' => bool, 'abgesetzt' => bool (am rechten Rand, fuer eine
 *     Ablage wie „Archiv"), 'attr' => fertige Attribute,
 *     'zahl' => ?int (leise hinter dem Namen, z. B. Zahl der Punkte),
 *     'zaehler' => ?array (Plakette wie `ui_zaehler()`)] ]
 * ------------------------------------------------------------------------ */
function ui_reiter(array $o): void
{
    static $skriptGeladen = false;
    $punkte = (array)($o['punkte'] ?? []);
    if (!$punkte) { return; }
    $rahmen = 'reiter-rahmen' . (isset($o['klasse']) ? ' ' . (string)$o['klasse'] : '');
    echo '<div class="' . ui_e($rahmen) . '"><nav class="reiter" aria-label="'
       . ui_e((string)($o['label'] ?? 'Bereiche dieser Seite')) . '">';
    foreach ($punkte as $p) {
        $k = 'reiter-punkt' . (!empty($p['abgesetzt']) ? ' reiter-abgesetzt' : '')
           . (!empty($p['aktiv']) ? ' aktiv' : '');
        $zahl = isset($p['zahl'])
              ? '<span class="bereich-zahl" aria-hidden="true">' . (int)$p['zahl'] . '</span>' : '';
        echo '<a class="' . $k . '" href="' . ui_e((string)$p['href']) . '"'
           . (!empty($p['aktiv']) ? ' aria-current="page"' : '')
           . (string)($p['attr'] ?? '') . '><span>' . ui_e((string)$p['text']) . '</span>'
           . $zahl . ui_zaehler($p['zaehler'] ?? null) . '</a>';
    }
    echo "</nav></div>\n";
    /* EINMAL JE SEITE. Seit es die Bereichszeile gibt, stehen auf Protokoll,
     * Statistik und Rechtstexte zwei Reihen — das Skript zweimal geladen
     * haengte jeder Reihe zwei Horcher an. */
    if (!$skriptGeladen) {
        $skriptGeladen = true;
        echo '<script src="' . ui_e(ui_asset('assets/reiter.js')) . '" defer></script>' . "\n";
    }
}


/**
 * Die Bereichszeile der Einstellungen (Konzept OF, NV-01) — Einstellungen ·
 * Verwaltung · Betrieb als Reiter unter der Kopfleiste.
 *
 * Sie baut nur die Punkte und ruft `ui_reiter()` (E-OF-40). Jeder Reiter
 * fuehrt auf den ERSTEN Punkt seines Blocks, ohne Sonderregel (E-OF-51);
 * dahinter steht leise die Zahl der Punkte, und der Aufmerksamkeitszaehler
 * ist die Summe ueber den Block (E-OF-14). Ist einer der Zaehler rot, ist es
 * die Summe auch — sonst traegt sie den Ton des ersten.
 *
 * Aktiv ist der Block, der `$aktiv` enthaelt; auf der Uebersicht (`''`)
 * ist es „Einstellungen". Rollen, die einen Bereich nicht sehen, sehen
 * seinen Reiter nicht — `ui_einstellungen_punkte()` liefert ihn gar nicht.
 */
function ui_bereichszeile(string $aktiv): void
{
    $punkte = [];
    foreach (ui_einstellungen_punkte() as $b) {
        if (!$b['punkte']) { continue; }
        $hatAkt = false;
        $n = 0; $ton = null;
        foreach ($b['punkte'] as $pk) {
            if ($aktiv === $pk[0]) { $hatAkt = true; }
            $z = $pk[4] ?? null;
            if ($z !== null && (int)$z['n'] > 0) {
                $n += (int)$z['n'];
                $zt = (string)($z['ton'] ?? 'rot');
                $ton = ($ton === null || $zt === 'rot') ? $zt : $ton;
            }
        }
        if ($aktiv === '' && $b['schluessel'] === 'einstellungen') { $hatAkt = true; }
        $punkte[] = [
            'text'    => $b['titel'] !== '' ? $b['titel'] : 'Einstellungen',
            'href'    => $b['punkte'][0][1],
            'aktiv'   => $hatAkt,
            'zahl'    => count($b['punkte']),
            'zaehler' => $n > 0 ? ['n' => $n, 'ton' => $ton] : null,
        ];
    }
    ui_reiter(['label' => 'Bereiche der Einstellungen', 'klasse' => 'reiter-bereiche',
               'punkte' => $punkte]);
}


/* ---------------------------------------------------------------------------
 * LISTENKOPF UND LISTENFUSS  (.listenkopf, .listensuche, .filterreihe,
 * .listenfilter · .listenfuss, .listenzahl, .seitenwahl, .seitenknopf)
 *
 * OHNE DIESE BAUSTEINE STUENDEN SUCHFELD, FILTERPILLEN UND SEITENWAHL ALS
 * HANDGESCHRIEBENES MARKUP IN `admin_users.php`. Die Protokollseite waere die
 * zweite Kopie gewesen — und zwei Kopien derselben Seitenwahl laufen
 * auseinander, sobald eine von beiden eine Ellipse mehr bekommt. Jetzt ist
 * es EIN Weg; das Register zaehlt die Klassen ausserhalb dieser Datei und
 * haelt die Zahl auf null.
 *
 * ui_listenkopf($o):
 *   form_id    Kennung des Suchformulars (fuer `form=` am Auswahlfeld)
 *   suche      ['name' => 'q', 'wert', 'label', 'platzhalter']
 *   versteckt  [Name => Wert] — was die Suche mitnehmen soll (Filter,
 *              Sortierung); leere Werte fallen weg
 *   filter     [ ['text', 'href', 'aktiv' => bool, 'zahl' => ?int,
 *              'kreuz' => bool] ] — `kreuz` fuer einen Filter aus der
 *              Adresse, der sich zuruecknehmen laesst (Kontofilter der
 *              Protokollseite): aktive Pille mit Kreuz, der Verweis nimmt
 *              ihn weg
 *   auswahl    optional ['name', 'label', 'wert', 'optionen' => [Wert =>
 *              Text], 'kurz' (Name auf der Pille), 'weg' (Verweis ohne die
 *              Auswahl)] — ein Auswahlfeld in der Filterreihe; mit Skript
 *              (`assets/listenkopf.js`) schickt es sofort ab, ohne steht
 *              ein Knopf „Filtern" daneben
 *   filter[]   dazu 'vorgabe' => true (kein gesetzter Filter, z. B. „Alle")
 *              und 'weg' (Verweis, der den aktiven Filter zuruecknimmt)
 *   treffer    optional, fertiger Text neben den gesetzten Filtern
 *              („18 von 2.580")
 * ------------------------------------------------------------------------ */
function ui_listenkopf(array $o): void
{
    $id = (string)($o['form_id'] ?? 'f-suche');
    $s  = (array)($o['suche'] ?? []);
    $name = (string)($s['name'] ?? 'q');
    /* Die Kennung des Feldes ist sein Name, wie in `admin_users.php` bis Web
     * 20.38.0 — eine andere Kennung braeche jeden Verweis darauf, still. */
    $fid0 = (string)($s['id'] ?? $name);
    echo '<div class="listenkopf">' . "\n";
    echo '  <form method="get" class="listensuche" role="search" id="' . ui_e($id) . '">' . "\n";
    foreach ((array)($o['versteckt'] ?? []) as $n => $v) {
        if ((string)$v === '') { continue; }
        echo '    <input type="hidden" name="' . ui_e((string)$n) . '" value="'
           . ui_e((string)$v) . '">' . "\n";
    }
    echo '    <label class="nur-vorlesen" for="' . ui_e($fid0) . '">'
       . ui_e((string)($s['label'] ?? 'Suchen')) . "</label>\n";
    echo '    <div class="suchfeld">' . ui_symbol('lupe', 'suchfeld-lupe')
       . '<input type="search" id="' . ui_e($fid0) . '" name="' . ui_e($name)
       . '" value="' . ui_e((string)($s['wert'] ?? '')) . '" placeholder="'
       . ui_e((string)($s['platzhalter'] ?? '')) . '" autocomplete="off"></div>' . "\n";
    echo '    <button class="knopf knopf-neutral nur-vorlesen" type="submit">Suchen</button>' . "\n";

    $filter = (array)($o['filter'] ?? []);
    $auswahl = $o['auswahl'] ?? null;
    /* DER FILTERKNOPF (Konzept OF, OF-03, E-OF-18, Bild OF-P22-B). Neben dem
     * Suchfeld, so hoch wie es, mit der Zahl der GESETZTEN Filter; er klappt
     * die Filterreihe auf. Gesetzt ist ein aktiver Filter, der nicht die
     * Vorgabe ist (`vorgabe` => true, etwa „Alle"), und eine Auswahl mit
     * Wert. Die gesetzten stehen darunter als Pillen mit Kreuz — ihr Verweis
     * (`weg`, sonst `href`) nimmt sie zurueck —, daneben die Trefferzahl.
     * OHNE SKRIPT ist der Knopf verborgen und die Reihe offen;
     * `assets/listenkopf.js` dreht das um. Er merkt sich nichts: Wer
     * filtert, sieht seine Filter als Pillen. */
    $gesetzt = [];
    foreach ($filter as $f) {
        if (!empty($f['aktiv']) && empty($f['vorgabe'])) {
            $gesetzt[] = ['text' => (string)$f['text'], 'href' => (string)($f['weg'] ?? $f['href'])];
        }
    }
    if (is_array($auswahl) && (string)($auswahl['wert'] ?? '') !== '' && isset($auswahl['weg'])) {
        $gesetzt[] = ['text' => (string)($auswahl['kurz'] ?? $auswahl['label'] ?? '') . ': '
                              . (string)($auswahl['optionen'][$auswahl['wert']] ?? $auswahl['wert']),
                      'href' => (string)$auswahl['weg']];
    }
    $reiheId = $id . '-filter';
    if ($filter || $auswahl) {
        echo '    <button type="button" class="knopf knopf-neutral filterknopf" hidden'
           . ' data-filterknopf aria-expanded="true" aria-controls="' . ui_e($reiheId) . '">'
           . ui_symbol('filter') . '<span>Filter</span>'
           . ($gesetzt ? '<span class="plakette plakette-blau">' . count($gesetzt) . '</span>' : '')
           . "</button>\n";
    }
    echo "  </form>\n";
    if ($gesetzt || !empty($o['treffer'])) {
        echo '  <div class="filtergesetzt">' . "\n";
        foreach ($gesetzt as $g) {
            echo '    <a class="listenfilter aktiv" href="' . ui_e($g['href']) . '"><span>'
               . ui_e($g['text']) . '</span>' . ui_symbol('schliessen', '', 'Filter entfernen') . "</a>\n";
        }
        if (!empty($o['treffer'])) {
            echo '    <span class="listenzahl">' . ui_e((string)$o['treffer']) . "</span>\n";
        }
        echo "  </div>\n";
    }

    if ($filter || $auswahl) {
        echo '  <div class="filterreihe" id="' . ui_e($reiheId) . '" data-filterreihe>' . "\n";
        foreach ($filter as $f) {
            $aktiv = !empty($f['aktiv']);
            echo '    <a class="listenfilter' . ($aktiv ? ' aktiv' : '') . '" href="'
               . ui_e((string)$f['href']) . '"' . ($aktiv ? ' aria-current="true"' : '')
               . '><span>' . ui_e((string)$f['text']) . '</span>'
               . (isset($f['zahl']) && $f['zahl'] !== null
                   ? '<span class="listenfilter-zahl">' . (int)$f['zahl'] . '</span>' : '')
               . (!empty($f['kreuz']) ? ui_symbol('schliessen', '', 'Filter entfernen') : '')
               . "</a>\n";
        }
        if (is_array($auswahl)) {
            $an = (string)$auswahl['name'];
            $fid = $id . '-' . $an;
            echo '    <label class="nur-vorlesen" for="' . ui_e($fid) . '">'
               . ui_e((string)($auswahl['label'] ?? '')) . "</label>\n";
            echo '    <select id="' . ui_e($fid) . '" name="' . ui_e($an) . '" form="'
               . ui_e($id) . '" class="feld-eingabe" data-absenden>';
            foreach ((array)$auswahl['optionen'] as $w => $t) {
                echo '<option value="' . ui_e((string)$w) . '"'
                   . ((string)$w === (string)($auswahl['wert'] ?? '') ? ' selected' : '') . '>'
                   . ui_e((string)$t) . '</option>';
            }
            echo "</select>\n";
            echo '    ' . ui_knopf(['text' => 'Filtern', 'art' => 'neutral', 'typ' => 'submit',
                                   'attr' => ' form="' . ui_e($id) . '" data-absenden-knopf'])
               . "\n";
        }
        echo "  </div>\n";
        echo '  <script src="' . ui_e(ui_asset('assets/listenkopf.js')) . '" defer></script>' . "\n";
    }
    echo "</div>\n";
}

/**
 * Der Fuss einer langen Liste: die Zaehlung und, ab zwei Seiten, die
 * Seitenwahl.
 *
 * ERSTE, LETZTE UND DIE NACHBARN DER AKTUELLEN SEITE; dazwischen eine
 * Ellipse. Bei sieben Seiten stehen alle da, bei siebzig nicht — eine
 * Leiste, die mit dem Bestand waechst, ist keine Leiste.
 *
 * $o: zahl (fertiger Satz, z. B. „Konten 1–50 von 312"), seite, seiten,
 *     weg (callable: int $seite => Adresse)
 */
function ui_listenfuss(array $o): void
{
    $seite  = max(1, (int)($o['seite'] ?? 1));
    $seiten = max(1, (int)($o['seiten'] ?? 1));
    $weg    = $o['weg'];
    echo '<div class="listenfuss">' . "\n";
    echo '  <p class="listenzahl">' . ui_e((string)($o['zahl'] ?? '')) . "</p>\n";
    if ($seiten > 1) {
        echo '  <nav class="seitenwahl" aria-label="Seiten">' . "\n";
        echo '    <a class="seitenknopf' . ($seite <= 1 ? ' aus' : '') . '" '
           /* Ohne href hat ein <a> keine Rolle, und an einem Element ohne
            * Rolle ist aria-label verboten (axe `aria-prohibited-attr`,
            * F-MA-22): Der gesperrte Knopf traegt sie ausdruecklich. */
           . ($seite > 1 ? 'href="' . ui_e($weg($seite - 1)) . '"' : 'role="link" aria-disabled="true"')
           . ' aria-label="Vorige Seite">' . ui_symbol('winkel', 'symbol-links') . "</a>\n";
        $zeigen = [1, $seiten, $seite, $seite - 1, $seite + 1];
        $zeigen = array_values(array_unique(array_filter($zeigen,
            static fn($n) => $n >= 1 && $n <= $seiten)));
        sort($zeigen);
        $vorher = 0;
        foreach ($zeigen as $n) {
            if ($vorher && $n > $vorher + 1) {
                echo '    <span class="seitenluecke" aria-hidden="true">…</span>' . "\n";
            }
            $vorher = $n;
            echo '    <a class="seitenknopf' . ($n === $seite ? ' aktiv' : '') . '" href="'
               . ui_e($weg($n)) . '"' . ($n === $seite ? ' aria-current="page"' : '') . '>'
               . $n . "</a>\n";
        }
        echo '    <a class="seitenknopf' . ($seite >= $seiten ? ' aus' : '') . '" '
           . ($seite < $seiten ? 'href="' . ui_e($weg($seite + 1)) . '"' : 'role="link" aria-disabled="true"')
           . ' aria-label="Nächste Seite">' . ui_symbol('winkel', 'symbol-rechts') . "</a>\n";
        echo "  </nav>\n";
    }
    echo "</div>\n";
}

/**
 * Die Zeitraumwahl (`.zeitraumwahl`, Design.md 9.18b): feste Fenster als
 * Pillen, daneben Von/Bis und
 * „Anwenden"; ein eigener Zeitraum steht als aktive Pille mit Kreuz, deren
 * Verweis ihn wegnimmt.
 *
 * KEIN NEUER BAUSTEIN, EINE ANORDNUNG: die Pillen der Filterreihe (9.18a),
 * zwei Datumsfelder (`.feld-eingabe`), ein neutraler Knopf. Sie steht hier
 * und nicht in der Seite, weil das Register (`tools/zaehlung/register.php`,
 * Zeile „Listenkopf und Reiter") die Klassen der Filterreihe außerhalb
 * dieser Datei auf null hält.
 *
 * MIT SKRIPT (`assets/listenkopf.js`) geht der Zeitraum ab, sobald der
 * Fokus das Paar der Felder verlässt und beide gefüllt sind, und der Knopf
 * ist fort; ohne Skript steht er da. Nicht bei jeder Änderung: Ein
 * Datumsfeld meldet `change` schon beim Tippen der Jahreszahl.
 *
 * $o: label, form_id, versteckt [name => wert], pillen [[text, href,
 *     aktiv]], von, bis (JJJJ-MM-TT oder ''), max (JJJJ-MM-TT),
 *     eigen [text, href] oder null
 */
function ui_zeitraumwahl(array $o): void
{
    $id = (string)($o['form_id'] ?? 'f-zeitraum');
    echo '<form method="get" class="zeitraumwahl" id="' . ui_e($id) . '" aria-label="'
       . ui_e((string)($o['label'] ?? 'Zeitraum')) . '">' . "\n";
    foreach ((array)($o['versteckt'] ?? []) as $n => $v) {
        if ((string)$v === '') { continue; }
        echo '  <input type="hidden" name="' . ui_e((string)$n) . '" value="'
           . ui_e((string)$v) . '">' . "\n";
    }
    echo '  <div class="filterreihe">' . "\n";
    foreach ((array)($o['pillen'] ?? []) as $p) {
        $aktiv = !empty($p['aktiv']);
        echo '    <a class="listenfilter' . ($aktiv ? ' aktiv' : '') . '" href="'
           . ui_e((string)$p['href']) . '"' . ($aktiv ? ' aria-current="true"' : '')
           . '><span>' . ui_e((string)$p['text']) . "</span></a>\n";
    }
    echo "  </div>\n";
    echo '  <div class="zeitraumwahl-felder" data-zeitraum>' . "\n";
    foreach (['von' => 'Von', 'bis' => 'Bis'] as $name => $text) {
        $fid = $id . '-' . $name;
        /* TT.MM.JJJJ (Konzept OF, E-OF-54); `statistik_zeitraum()` liest
         * beide Formen. */
        echo '    <div class="feld"><label class="feld-label" for="' . ui_e($fid) . '">' . $text
           . '</label>' . ui_datum_eingabe(['id' => $fid, 'name' => $name,
                                           'wert' => (string)($o[$name] ?? ''),
                                           'max' => $o['max'] ?? null]) . "</div>\n";
    }
    echo '    ' . ui_knopf(['text' => 'Anwenden', 'art' => 'neutral', 'typ' => 'submit',
                           'attr' => ' data-absenden-knopf']) . "\n";
    if (!empty($o['eigen'])) {
        echo '    <a class="listenfilter aktiv" href="' . ui_e((string)$o['eigen']['href'])
           . '" aria-current="true"><span>' . ui_e((string)$o['eigen']['text']) . '</span>'
           . ui_symbol('schliessen', '', 'Zeitraum entfernen') . "</a>\n";
    }
    echo "  </div>\n";
    echo '  <script src="' . ui_e(ui_asset('assets/listenkopf.js')) . '" defer></script>' . "\n";
    echo "</form>\n";
}

/**
 * Die Skala eines Diagramms: ein runder Schritt (1, 2 oder 5 mal einer
 * Zehnerpotenz) und höchstens fünf Gitterlinien, die den Höchstwert fassen.
 * Bei 41 sind das 10, 20 … 50 — nicht 20, 40 … 80, bei denen die Säulen nur
 * die halbe Fläche nutzten, und nicht 10,25er-Schritte, die niemand liest.
 *
 * @return array{0:int,1:int} [Schritt, Zahl der Gitterlinien]
 */
function ui_diagramm_skala(int $hoechst): array
{
    if ($hoechst <= 0) { return [1, 4]; }
    for ($p = 1; ; $p *= 10) {
        foreach ([1, 2, 5] as $f) {
            $linien = (int)ceil($hoechst / ($f * $p));
            if ($linien <= 5) { return [$f * $p, max(1, $linien)]; }
        }
    }
}

/**
 * Das Diagramm „Säulen" (`.diagramm-saeulen`, Design.md 9.40): eine Reihe über
 * die Zeit als Inline-SVG, aus
 * PHP, ohne Bibliothek und ohne Skript.
 *
 * EINE FARBE, DER HÖCHSTWERT HERVORGEHOBEN UND BESCHRIFTET: Blau erklärt,
 * Orange 600 hebt hervor — und die Zahl darüber sagt es noch
 * einmal, weil Farbe nie der einzige Träger ist. Jede andere Säule zeigt ihre
 * Zahl beim Überfahren (`:hover`) und trägt sie als `<title>`.
 *
 * DIE SCHRIFT WÄCHST NICHT MIT: Das SVG hat keine `viewBox`, sondern eine
 * feste Höhe und Positionen in Prozent der Breite. Mit einer `viewBox`
 * skalierte der Browser die Beschriftung mit dem Bild — auf dem Handy auf
 * sechs Pixel, am breiten Schirm auf das Doppelte.
 *
 * DIE TABELLE BLEIBT daneben (Design.md 9.40): Sie ist die Tabellensicht und
 * die Auskunft für alle, die das Bild nicht sehen; `aria-label` fasst nur
 * zusammen.
 *
 * $o: werte list<[text, wert]>, beschreibung (aria-label), klein (ohne
 *     Achse und Gitterbeschriftung, für die kleinen Vielfachen),
 *     unter (Satz unter dem Bild, optional)
 */
function ui_diagramm_saeulen(array $o): string
{
    $werte = array_values((array)($o['werte'] ?? []));
    $n = count($werte);
    $klein = !empty($o['klein']);
    $hoechst = 0; $hi = -1;
    foreach ($werte as $i => [, $w]) { if ((int)$w > $hoechst) { $hoechst = (int)$w; $hi = $i; } }
    [$schrittWert, $linien] = ui_diagramm_skala($hoechst);
    $skala = $schrittWert * $linien;
    $oben = 18; $flaeche = $klein ? 80 : 150; $unten = $klein ? 4 : 22;
    $hoehe = $oben + $flaeche + $unten;
    $links = $klein ? 0.0 : 6.0;                       /* Prozent für die Skala */
    $schritt = $n > 0 ? (100.0 - $links) / $n : 0.0;
    $breite = $schritt * 0.78;
    $pz = static fn(float $x): string => rtrim(rtrim(number_format($x, 3, '.', ''), '0'), '.') . '%';
    $y = static fn(int $w): float => round($oben + $flaeche - ($skala > 0 ? $flaeche * $w / $skala : 0), 1);

    $svg = '<svg class="diagramm-saeulen' . ($klein ? ' diagramm-klein' : '') . '" width="100%" height="'
         . $hoehe . '" role="img" aria-label="' . ui_e((string)($o['beschreibung'] ?? '')) . '">';
    if (!$klein) {
        for ($g = 1; $g <= $linien; $g++) {
            $wert = $schrittWert * $g;
            $gy = $y($wert);
            $svg .= '<line class="gitter" x1="' . $pz($links) . '" y1="' . $gy . '" x2="100%" y2="' . $gy . '"/>'
                  . '<text class="achse" x="0" y="' . ($gy + 4) . '">' . ui_e(zahl_text($wert)) . '</text>';
        }
    }
    $svg .= '<line class="nulllinie" x1="' . $pz($links) . '" y1="' . ($oben + $flaeche)
          . '" x2="100%" y2="' . ($oben + $flaeche) . '"/>';
    /* Höchstens acht Achsenbeschriftungen, unter 480 px vier (`achse-breit`). */
    $jede = max(1, (int)ceil($n / 8));
    foreach ($werte as $i => [$text, $w]) {
        $w = (int)$w;
        $x = $links + $i * $schritt + ($schritt - $breite) / 2;
        $mitte = $x + $breite / 2;
        $sy = $y($w);
        $svg .= '<g class="saeule' . ($i === $hi ? ' hoechst' : '') . '">'
              . '<title>' . ui_e((string)$text . ': ' . zahl_text($w)) . '</title>'
              . '<rect class="saeule-flaeche" x="' . $pz($links + $i * $schritt) . '" y="0" width="'
              . $pz($schritt) . '" height="' . ($oben + $flaeche) . '"/>'
              . '<rect class="saeule-wert" x="' . $pz($x) . '" y="' . $sy . '" width="' . $pz($breite)
              . '" height="' . ($oben + $flaeche - $sy) . '" rx="2"/>'
              . '<text class="saeule-zahl" x="' . $pz($mitte) . '" y="' . ($sy - 5) . '">'
              . ui_e(zahl_text($w)) . '</text></g>';
        if (!$klein && $i % $jede === 0) {
            $svg .= '<text class="achse achse-x' . (intdiv($i, $jede) % 2 === 1 ? ' achse-breit' : '')
                  . '" x="' . $pz($mitte) . '" y="' . ($hoehe - 6) . '">' . ui_e((string)$text) . '</text>';
        }
    }
    $svg .= '</svg>';
    $unter = (string)($o['unter'] ?? '');
    return '<figure class="diagramm">' . $svg
         . ($unter !== '' ? '<figcaption class="feld-klein">' . ui_e($unter) . '</figcaption>' : '')
         . '</figure>';
}

/**
 * Das Diagramm „Balken" (`.diagramm-balken`): Anteile
 * — je Zeile Beschriftung mit Anteil, ein Balken, die Zahl. Kein Kreis:
 * Anteile nebeneinander liest das Auge an einer gemeinsamen Linie genauer
 * als an Winkeln.
 *
 * DER BALKEN IST EIN KLEINES SVG, KEIN DIV MIT STILATTRIBUT FÜR DIE BREITE:
 * Ein Stilattribut im PHP-Markup fiele unter `style-src` der CSP, und die
 * Seite hat keins mehr (`kopfzeilen_lib.php`; die
 * Vollständigkeitsprüfung zählt jedes, auch in einem Kommentar). `width="53%"` an einem
 * `<rect>` ist ein Attribut der Grafik, kein Stil — und der Balken steht
 * damit auch ohne Skript.
 *
 * $o: zeilen list<[text, wert]>, bezug (die Summe, auf die sich der Anteil
 *     bezieht)
 */
function ui_diagramm_balken(array $o): string
{
    $bezug = (int)($o['bezug'] ?? 0);
    $m = '<div class="diagramm-balken">';
    foreach ((array)($o['zeilen'] ?? []) as [$text, $w]) {
        $w = (int)$w;
        $anteil = $bezug > 0 ? min(100, max(0, prozent_wert($w, $bezug, 'kauf'))) : 0;
        $m .= '<div class="balken-zeile"><div class="balken-text">' . ui_e((string)$text)
            . '<span class="zeile-klein">' . ui_e(prozent_text($w, $bezug)) . '</span></div>'
            . '<svg class="balken-spur" width="100%" height="12" aria-hidden="true">'
            . '<rect class="balken-grund" width="100%" height="12" rx="4"/>'
            . '<rect class="balken-fuellung" width="' . $anteil . '%" height="12" rx="4"/></svg>'
            . '<div class="balken-zahl">' . ui_e(zahl_text($w)) . '</div></div>';
    }
    return $m . '</div>';
}

/* ---------------------------------------------------------------------------
 * TITELZEILE  (.titelzeile)
 *
 * Rückweg, Titel, Unterzeile, Aktionen rechts — der Kopf fast jeder Seite.
 *
 * $o: zurueck ['text','href'], titel, titel_mobil, unter, aktionen (Markup)
 * ------------------------------------------------------------------------ */
function ui_titelzeile(array $o): void
{
    ?>
<div class="titelzeile">
  <?php if (!empty($o['zurueck'])): ?>
    <a class="rueckweg" href="<?= ui_e((string)$o['zurueck']['href']) ?>">
      <?= ui_symbol('winkel', 'symbol-links') ?><span><?= ui_e((string)$o['zurueck']['text']) ?></span>
    </a>
  <?php endif; ?>
  <?php /* Die Unterzeile steht NACH der Hauptzeile, nicht im Flex-Block:
           Sonst bestimmt ihre Breite die des Titelblocks, und die Aktionen
           brechen unter einen kurzen Titel („Einsatz 1"), obwohl neben ihm
           Platz ist. */ ?>
  <div class="titelzeile-haupt">
    <div class="titelzeile-text">
      <h1<?= !empty($o['titel_mobil']) ? ' data-mobil="' . ui_e((string)$o['titel_mobil']) . '"' : '' ?>><?= ui_e((string)($o['titel'] ?? '')) ?></h1>
    </div>
    <?php if (!empty($o['aktionen'])): ?>
      <div class="titelzeile-aktionen"><?= (string)$o['aktionen'] ?></div>
    <?php endif; ?>
  </div>
  <?php if (!empty($o['unter'])): ?>
    <p class="titelzeile-unter"><?= (string)$o['unter'] ?></p>
  <?php endif; ?>
</div>
<?php }


/* ---------------------------------------------------------------------------
 * AKTIONSMENÜ  (.aktionen) und BLATT  (.blatt)
 *
 * Mobil ein „⋯" neben dem Titel, das ein Blatt von unten öffnet: Griff,
 * Titel, große Zeilen zu 50 px, „Löschen" rot und durch eine Linie
 * abgesetzt, „Abbrechen". Am Desktop derselbe Vorrat als „Aktionen ▾" in
 * einem Aufklappmenü. Der Anlegen-Weg steht auch dort als erste Zeile.
 * 
 *
 * EIN Markup für beide Formen; assets/blatt.js entscheidet nichts, es öffnet
 * und schließt nur. Welche Form erscheint, sagt das Stylesheet.
 *
 * $o: titel, eintraege [ ['text','href','symbol','gefahr'=>bool,'attr'] ]
 * ------------------------------------------------------------------------ */
function ui_aktionen(array $o): string
{
    /* Eine feste Kennung ('id'), wenn die Seite das Blatt ansprechen will —
     * etwa um seinen Titel nachzutragen („Diensttag 22.08.2026"). Sonst eine
     * aus dem Inhalt abgeleitete. */
    $id = (string)($o['id'] ?? ('aktionen-' . substr(sha1((string)($o['titel'] ?? '')
        . count((array)($o['eintraege'] ?? []))), 0, 8)));
    $m  = '<div class="aktionen">';
    /* DER NAME STEHT AM KNOPF, nicht nur im Text: Unter 720 px ist
     * „Aktionen" ausgeblendet (`nur-breit`), und uebrig blieb ein Knopf ohne
     * Namen — ein Screenreader sagte nur „Taste" (axe `button-name`,
     * F-MA-22). Breit stimmen Beschriftung und Name ueberein. */
    $m .= '<button type="button" class="knopf knopf-neutral aktionen-knopf" aria-label="Aktionen" '
        . 'aria-expanded="false" aria-controls="' . $id . '" data-blatt="' . $id . '">'
        . ui_symbol('punkte', 'symbol-gross nur-schmal')
        . '<span class="nur-breit">Aktionen</span>'
        . ui_symbol('winkel', 'nur-breit') . '</button>';
    $m .= '<div class="blatt" id="' . $id . '" hidden>';
    $m .= '<div class="blatt-griff" aria-hidden="true"></div>';
    $m .= '<h2 class="blatt-titel">' . ui_e((string)($o['titel'] ?? 'Aktionen')) . '</h2>';
    $m .= '<div class="blatt-liste">';
    foreach ((array)($o['eintraege'] ?? []) as $e) {
        $k = 'blatt-zeile' . (!empty($e['gefahr']) ? ' blatt-gefahr' : '')
           . (!empty($e['anlegen']) ? ' blatt-anlegen' : '');
        $inhalt = (!empty($e['symbol']) ? ui_symbol((string)$e['symbol']) : '')
                . '<span>' . ui_e((string)($e['text'] ?? '')) . '</span>';
        $attr = !empty($e['attr']) ? ' ' . (string)$e['attr'] : '';
        /* EIN EINTRAG KANN AUCH EINE HANDLUNG SEIN, nicht nur ein Weg.
         * „Setz-Link senden" auf der Kontoseite ist ein POST — als
         * <a href> wäre es entweder wirkungslos oder ein Zustandswechsel auf
         * einen GET hin, und genau das ist an anderer Stelle schon einmal
         * teuer geworden (update.php, Kopf „Zweistufiger Ablauf").
         *
         * Der Knopf verweist über `form` auf ein Formular an anderer Stelle
         * der Seite — dasselbe Verfahren wie in ui_zeilenaktionen(): Ein
         * <form> um den Eintrag herum ginge nicht, weil das Blatt selbst in
         * einem Formular stehen kann. `button.blatt-zeile` trägt
         * dieselbe Gestalt wie der Verweis (Stylesheet, Abschnitt 23). */
        if (!empty($e['form'])) {
            $m .= '<button type="submit" class="' . $k . '" form="'
                . ui_e((string)$e['form']) . '"' . $attr . '>' . $inhalt . '</button>';
            continue;
        }
        $m .= '<a class="' . $k . '" href="' . ui_e((string)($e['href'] ?? '#')) . '"'
            . $attr . '>' . $inhalt . '</a>';
    }
    $m .= '</div>';
    $m .= '<button type="button" class="knopf knopf-leise blatt-abbrechen" data-blatt-zu>'
        . '<span>Abbrechen</span></button>';
    $m .= '</div></div>';
    return $m;
}


/* ---------------------------------------------------------------------------
 * FELD  (.feld)
 *
 * Beschriftung oben, Eingabe 44 px hoch, blauer Fokusring, optionale
 * Kleinzeile darunter.
 *
 * Die Beschriftung steht in NORMALSCHRIFT. Im Bestand waren Feldnamen,
 * Tabellenköpfe und Legenden gesperrte Versalien — das prägende Stilmittel
 * und zugleich das, was auf 360 px am meisten Breite kostete.
 *
 * $o: name, label, wert, art (text|date|number|email|password|file|select|
 *     textarea), optionen, klein, pflicht, attr, klasse, platzhalter
 *
 * Die vollständige Liste der Schlüssel steht unten in der Funktion; diese
 * hier nennt die häufigen. Beide führen dieselben Arten — sie sind schon
 * einmal auseinandergelaufen: `file` fehlte, `time` stand da, ohne dass es
 * irgendwo benutzt wird.
 * ------------------------------------------------------------------------ */
/**
 * Das Datumsfeld (Konzept OF, OF-03, E-OF-06, -44): ein Textfeld mit der
 * Maske `TT.MM.JJJJ`, ohne Kalender, `--feld-datum` breit. Nimmt den Wert
 * als 'JJJJ-MM-TT' und zeigt ihn deutsch; `min` und `max` (ISO) gehen als
 * `data-min` / `data-max` an `assets/datumsfeld.js`. Gelesen wird der Wert
 * mit `post_datum()` / `get_datum()` (Server) bzw. `EdFormat.datumLesen()`
 * (Browser). Ohne Skript prüft `pattern` die Form.
 *
 * EINE STELLE FÜR ALLE ACHT: `ui_feld(['art' => 'date'])`, die Zeitraumwahl
 * und die Felder, die eine Seite von Hand setzt (Suche, Geburtsdatum),
 * holen ihr Markup hier.
 *
 * $o: id, name, wert (ISO), min, max, pflicht (bool), attr, klasse
 */
function ui_datum_eingabe(array $o): string
{
    static $skriptGeladen = false;
    $attr = (string)($o['attr'] ?? '');
    if (!empty($o['pflicht'])) { $attr .= ' required'; }
    foreach (['min', 'max'] as $g) {
        if (!empty($o[$g])) { $attr .= ' data-' . $g . '="' . ui_e((string)$o[$g]) . '"'; }
    }
    $html = '<input class="feld-eingabe feld-datum' . (!empty($o['klasse']) ? ' ' . ui_e((string)$o['klasse']) : '')
          . '" type="text" inputmode="numeric" autocomplete="off" maxlength="10"'
          . ' placeholder="TT.MM.JJJJ" pattern="\d{1,2}\.\d{1,2}\.\d{4}"'
          . ' title="Datum als TT.MM.JJJJ"'
          . (!empty($o['id']) ? ' id="' . ui_e((string)$o['id']) . '"' : '')
          . (!empty($o['name']) ? ' name="' . ui_e((string)$o['name']) . '"' : '')
          . ' value="' . ui_e(datum_de((string)($o['wert'] ?? '')) ?: (string)($o['wert'] ?? '')) . '"'
          . $attr . '>';
    if (!$skriptGeladen) {
        $skriptGeladen = true;
        $html .= '<script src="' . ui_e(ui_asset('assets/datumsfeld.js')) . '" defer></script>';
    }
    return $html;
}

function ui_feld(array $o): void
{
    /* $o: name, id, label, label_zusatz (gedämpft, in der Beschriftung),
     *     art (text|email|number|date|password|file|select|textarea), wert,
     *     min, max (nur date, ISO — seit Web 24.4 ein Textfeld TT.MM.JJJJ,
     *     ui_datum_eingabe()),
     *     optionen, zeilen (nur textarea, Vorgabe 3), platzhalter, pflicht,
     *     klein, klasse (an der HÜLLE .feld, nicht am Eingabefeld), attr
     *
     * `password` und `file` fehlten in dieser Aufzählung, obwohl beide seit
     * Langem benutzt werden (14- bzw. 2-mal). Eine Liste, die sich für
     * vollständig ausgibt und es nicht ist, ist schlechter als keine.
     * `file` trägt zusätzlich eine eigene Regel im Stylesheet
     * (input[type=file].feld-eingabe) — ohne sie hängt der native Knopf
     * am oberen Feldrand. */
    $name = (string)($o['name'] ?? '');
    $id   = (string)($o['id'] ?? ($name !== '' ? 'f-' . preg_replace('/[^\w-]/', '-', $name) : ''));
    $art  = (string)($o['art'] ?? 'text');
    $attr = (string)($o['attr'] ?? '');
    if (!empty($o['pflicht'])) { $attr .= ' required'; }
    if (!empty($o['platzhalter'])) { $attr .= ' placeholder="' . ui_e((string)$o['platzhalter']) . '"'; }
    ?>
<div class="feld<?= !empty($o['klasse']) ? ' ' . ui_e((string)$o['klasse']) : '' ?>">
  <?php if (isset($o['label'])): ?>
    <label class="feld-label" for="<?= ui_e($id) ?>"><?= ui_e((string)$o['label']) ?><?php
      if (!empty($o['pflicht'])): ?> <span class="feld-pflicht" aria-hidden="true">*</span><?php endif;
      /* EIN GEDAEMPFTER ZUSATZ IN DER BESCHRIFTUNG:
         „Text (Markdown: Überschriften, Absätze, Listen, Links)". Er gehört
         zur Beschriftung, nicht unter das Feld — dort steht schon `klein`.
         Als eigener Schlüssel und nicht als Markup in `label`: Der Wert
         geht durch ui_e(), und das soll so bleiben. */
      if (!empty($o['label_zusatz'])): ?> <span class="feld-klein-inline"><?= ui_e((string)$o['label_zusatz']) ?></span><?php endif; ?></label>
  <?php endif; ?>
  <?php if ($art === 'select'): ?>
    <select class="feld-eingabe" id="<?= ui_e($id) ?>" name="<?= ui_e($name) ?>"<?= $attr ?>>
      <?php foreach ((array)($o['optionen'] ?? []) as $wert => $text): ?>
        <option value="<?= ui_e((string)$wert) ?>"
          <?= (string)$wert === (string)($o['wert'] ?? '') ? 'selected' : '' ?>><?= ui_e((string)$text) ?></option>
      <?php endforeach; ?>
    </select>
  <?php elseif ($art === 'textarea'): ?>
    <textarea class="feld-eingabe feld-mehrzeilig" id="<?= ui_e($id) ?>"
              name="<?= ui_e($name) ?>" rows="<?= (int)($o['zeilen'] ?? 3) ?>"<?= $attr ?>><?= ui_e((string)($o['wert'] ?? '')) ?></textarea>
  <?php elseif ($art === 'date'): ?>
    <?= ui_datum_eingabe(['id' => $id, 'name' => $name, 'wert' => (string)($o['wert'] ?? ''),
                          'min' => $o['min'] ?? null, 'max' => $o['max'] ?? null,
                          'attr' => $attr]) ?>
  <?php else: ?>
    <input class="feld-eingabe" type="<?= ui_e($art) ?>" id="<?= ui_e($id) ?>"
           name="<?= ui_e($name) ?>" value="<?= ui_e((string)($o['wert'] ?? '')) ?>"<?= $attr ?>>
  <?php endif; ?>
  <?php if (!empty($o['klein'])): ?>
    <p class="feld-klein"><?= ui_e((string)$o['klein']) ?></p>
  <?php endif; ?>
</div>
<?php }


/* ---------------------------------------------------------------------------
 * SCHALTER  (.schalter)
 *
 * Ja/Nein-Felder werden Schalter in 44-px-Zeilen: Beschriftung links, an in
 * Dunkelblau. Abhängige Felder klappen darunter auf, eingerückt mit einem
 * Randstrich in `--linie-stark`.
 *
 * Gebaut aus einer echten Checkbox — die Tastaturbedienung, der
 * Vorlesezustand und das Absenden im Formular kommen damit vom Browser und
 * nicht aus einem Skript.
 *
 * $o: name, label, an (bool), klein, wert, attr, id
 * ------------------------------------------------------------------------ */
function ui_schalter(array $o): void
{
    $name = (string)($o['name'] ?? '');
    $id   = (string)($o['id'] ?? 'sw-' . preg_replace('/[^\w-]/', '-', $name));
    ?>
<div class="schalter">
  <input type="checkbox" class="schalter-box" id="<?= ui_e($id) ?>"
         name="<?= ui_e($name) ?>" value="<?= ui_e((string)($o['wert'] ?? '1')) ?>"
         <?= !empty($o['an']) ? 'checked' : '' ?><?= (string)($o['attr'] ?? '') ?>>
  <label class="schalter-label" for="<?= ui_e($id) ?>">
    <span class="schalter-text"><?= ui_e((string)($o['label'] ?? '')) ?>
      <?php if (!empty($o['klein'])): ?><span class="schalter-klein"><?= ui_e((string)$o['klein']) ?></span><?php endif; ?>
    </span>
    <span class="schalter-griff" aria-hidden="true"></span>
  </label>
</div>
<?php }


/* ---------------------------------------------------------------------------
 * SEGMENTWAHL  (.segment)
 *
 * Tastenreihe mit dunkelblauem Aktivzustand — für Gemischt/Luft/Boden,
 * egal/ja/nein und die Wochentage. Mobil vollbreit.
 *
 * Als Radiogruppe gebaut, nicht als Knopfreihe mit Skript: Pfeiltasten,
 * Vorlesezustand und Absenden kommen damit vom Browser.
 *
 * $o: name, wert, optionen [wert => text], klasse, attr
 * ------------------------------------------------------------------------ */
function ui_segment(array $o): void
{
    echo ui_segment_markup($o);
}

/**
 * Dieselbe Segmentwahl als Zeichenkette.
 *
 * WARUM BEIDES: `ui_segment()` gibt aus und passt damit ueberall dorthin, wo
 * ein Formular Zeile fuer Zeile geschrieben wird. Die Titelzeile
 * (`ui_titelzeile`) dagegen NIMMT Markup entgegen — sie setzt es zwischen
 * Ueberschrift und Aktionen. Wie bei `ui_meldung` / `ui_meldung_markup` ist
 * die ausgebende Fassung die kurze, und das Markup entsteht an einer Stelle.
 */
function ui_segment_markup(array $o): string
{
    /* ABWAEHLBAR (Konzept OF, OF-02, E-OF-33): Ein zweiter Klick auf das
     * gewaehlte Feld nimmt die Wahl zurueck — „keines" ist dann ein Zustand,
     * kein viertes Feld. Getragen wird er von einem verborgenen Radio ohne
     * Wert, das vorn in der Gruppe steht und gewaehlt ist, wenn `wert` leer
     * ist. Ohne Skript bleibt das Formular gueltig: Es sendet die letzte
     * Wahl oder den leeren Wert. `assets/segment.js` macht das Abwaehlen,
     * einmal je Seite geladen. */
    static $skriptGeladen = false;
    $abwaehlbar = !empty($o['abwaehlbar']);
    ob_start();
    $name = (string)($o['name'] ?? '');
    ?>
<div class="segment<?= !empty($o['klasse']) ? ' ' . ui_e((string)$o['klasse']) : '' ?><?= $abwaehlbar ? ' segment-abwaehlbar' : '' ?>"
     <?= !empty($o['id']) ? 'id="' . ui_e((string)$o['id']) . '" ' : '' ?>role="group"<?=
        !empty($o['label']) ? ' aria-label="' . ui_e((string)$o['label']) . '"' : '' ?>>
  <?php if ($abwaehlbar): ?>
    <input type="radio" class="segment-box segment-leer" name="<?= ui_e($name) ?>" value=""
           aria-hidden="true" tabindex="-1" hidden
           <?= (string)($o['wert'] ?? '') === '' ? 'checked' : '' ?>>
  <?php endif; ?>
  <?php $i = 0; foreach ((array)($o['optionen'] ?? []) as $wert => $text):
      $id = 'sg-' . preg_replace('/[^\w-]/', '-', $name . '-' . $wert . '-' . $i++); ?>
    <input type="radio" class="segment-box" id="<?= ui_e($id) ?>" name="<?= ui_e($name) ?>"
           value="<?= ui_e((string)$wert) ?>"
           <?= (string)$wert === (string)($o['wert'] ?? '') ? 'checked' : '' ?><?= (string)($o['attr'] ?? '') ?>>
    <label class="segment-taste" for="<?= ui_e($id) ?>"><?= ui_e((string)$text) ?></label>
  <?php endforeach; ?>
</div>
<?php if ($abwaehlbar && !$skriptGeladen): $skriptGeladen = true; ?>
<script src="<?= ui_e(ui_asset('assets/segment.js')) ?>" defer></script>
<?php endif;
    return (string)ob_get_clean();
}


/* ---------------------------------------------------------------------------
 * SPEICHERN-LEISTE  (.speichern)
 *
 * Klebt am unteren Rand und erscheint, sobald das Formular schmutzig ist —
 * das Dirty-Tracking dafür liegt in assets/forms.js
 * (`data-dirty-track`). Mobil ein breiter Primärknopf; am Desktop der Knopf
 * links plus der Hinweis „Es gibt ungespeicherte Änderungen · Strg + Enter
 * speichert".
 *
 * KEIN „VERWERFEN". Der Rückweg oben genügt, und ein Verwerfen-Knopf neben
 * einem Speichern-Knopf ist die Stelle, an der man sich vergreift.
 *
 * $o: text, hinweis, name, wert, attr
 * ------------------------------------------------------------------------ */
/* ---------------------------------------------------------------------------
 * WAHLLISTE  (.wahlliste)
 *
 * Eine Reihe großer Auswahlzeilen mit Radio links, Beschriftung und einem
 * gedämpften Zusatz rechts; die gewählte Zeile trägt die Auswahlfläche mit
 * dunkelblauem Rahmen. Freigegeben mit Mockup.
 *
 * WARUM NICHT DIE SEGMENTWAHL: Ein Segment trägt kurze Wörter nebeneinander
 * („Gemischt / Luft / Boden"). Hier stehen vier Zeilen mit Erklärung
 * daneben („Standard der Installation — zurzeit Hubschrauber"), und die
 * längste ist breiter als ein Viertel des Bildschirms. Untereinander mit
 * 44 px Höhe ist das auf jedem Gerät zu treffen.
 *
 * WARUM NICHT DER SCHALTER: Der schaltet EINES ein oder aus. Hier ist eine
 * aus vieren zu wählen — das ist eine Radiogruppe, und der Browser bringt
 * die Pfeiltastenbedienung dafür mit.
 *
 * $o: name, wert, optionen [ wert => ['text', 'zusatz'] ], label, attr
 * ------------------------------------------------------------------------ */
function ui_wahlliste(array $o): void
{
    $name = (string)($o['name'] ?? '');
    ?>
<div class="wahlliste" role="radiogroup"<?=
    !empty($o['label']) ? ' aria-label="' . ui_e((string)$o['label']) . '"' : '' ?>>
  <?php $i = 0; foreach ((array)($o['optionen'] ?? []) as $wert => $eintrag):
      $text   = is_array($eintrag) ? (string)($eintrag['text'] ?? '') : (string)$eintrag;
      $zusatz = is_array($eintrag) ? (string)($eintrag['zusatz'] ?? '') : '';
      $id     = 'wl-' . preg_replace('/[^\w-]/', '-', $name . '-' . $wert . '-' . $i++);
      $an     = (string)$wert === (string)($o['wert'] ?? ''); ?>
    <input type="radio" class="wahl-box" id="<?= ui_e($id) ?>" name="<?= ui_e($name) ?>"
           value="<?= ui_e((string)$wert) ?>"<?= $an ? ' checked' : '' ?><?= (string)($o['attr'] ?? '') ?>>
    <label class="wahl-zeile" for="<?= ui_e($id) ?>">
      <span class="wahl-punkt" aria-hidden="true"></span>
      <span class="wahl-text"><?= ui_e($text) ?></span>
      <?php if ($zusatz !== ''): ?>
        <span class="wahl-zusatz"><?= ui_e($zusatz) ?></span>
      <?php endif; ?>
    </label>
  <?php endforeach; ?>
</div>
<?php }


/* ---------------------------------------------------------------------------
 * ZEILENAKTIONEN  (.zeile-aktionen)
 *
 * Am Schreibtisch stehen die Handlungen einer Zeile als Knöpfe nebeneinander;
 * unter 720 px steht dort EIN „⋯", das ein Aktionsblatt öffnet. Ein Dutzend
 * Knöpfe untereinander wäre auf dem Handy eine
 * Bildschirmlänge je Zeile.
 *
 * FORMULARE STEHEN NUR EINMAL IM MARKUP. Die meisten Zeilenaktionen sind
 * POSTs mit Token (löschen, Vorbelegung setzen) — sie zweimal auszugeben,
 * einmal für den Knopf und einmal für das Blatt, wäre dieselbe Handlung an
 * zwei Stellen, und die nächste Änderung käme nur an einer an. Stattdessen
 * trägt der Eintrag die `form`-Kennung: HTML erlaubt einem Knopf, ein
 * Formular abzusenden, in dem er gar nicht steht. Die Seite gibt das
 * Formular einmal versteckt aus, beide Knöpfe zeigen darauf.
 *
 * $o: titel (für das Blatt), eintraege [ ['text','symbol','art','href'|'form','attr'] ]
 *     art: 'neutral' (Vorgabe) | 'gefahr' | 'leise' | 'leise-hervor'
 * ------------------------------------------------------------------------ */
function ui_zeilenaktionen(array $o): string
{
    $eintraege = (array)($o['eintraege'] ?? []);
    if ($eintraege === []) { return ''; }

    /* Ein Knopf oder Link je Eintrag — dieselbe Bauart für beide Formen,
     * damit Blatt und Knopfreihe nicht auseinanderlaufen können. */
    $knopf = static function (array $e, string $klasse) : string {
        $art  = (string)($e['art'] ?? 'neutral');
        /* ZWEI VOKABELN FÜR DIESELBE SACHE, und sie sind nicht austauschbar.
         * Die Knopfreihe am Desktop kennt `knopf-gefahr`, das Blatt
         * kennt `blatt-gefahr` — und die Blattzeile setzt ihre Schriftfarbe
         * SELBST (`.blatt-zeile{color:var(--asphalt)}`, Stylesheet
         * Abschnitt 11). Beide Regeln haben Spezifität (0,1,0); die spätere
         * gewinnt, und das ist `.blatt-zeile`.
         *
         * Mit `knopf-gefahr` allein saehe die Blattzeile deshalb aus wie jede
         * andere: kein Rot, dunkelblaues Symbol statt rotem,
         * keine abgesetzte Trennlinie. Gemessen an „Löschen" in der
         * Stammdatenliste: rgb(26,5,0) — dieselbe Farbe wie „Bearbeiten".
         *
         * Betroffen waren sechs abgenommene Aufrufstellen, darunter
         * „Gerät entkoppeln" und „Konto löschen". Am Schreibtisch stimmte
         * alles, weil `.knopf` keine Farbe setzt; mobil sah die
         * unumkehrbarste Handlung der Anwendung harmlos aus. Aufgefallen
         * ist es niemandem, weil die Bildaufnahme kein Blatt öffnet. */
        $blatt = str_contains($klasse, 'blatt-zeile');
        $k   = $klasse . ' ' . match ($art) {
            'gefahr'       => $blatt ? 'blatt-gefahr' : 'knopf-gefahr',
            'leise'        => $blatt ? '' : 'knopf-leise',
            'leise-hervor' => $blatt ? 'blatt-anlegen' : 'knopf-leise knopf-leise-hervor',
            default        => $blatt ? '' : 'knopf-neutral',
        };
        $k = rtrim($k);
        $inhalt = (!empty($e['symbol']) ? ui_symbol((string)$e['symbol']) : '')
                . '<span>' . ui_e((string)($e['text'] ?? '')) . '</span>';
        $attr = (string)($e['attr'] ?? '');
        if (!empty($e['href'])) {
            return '<a class="' . $k . '" href="' . ui_e((string)$e['href']) . '"' . $attr . '>'
                 . $inhalt . '</a>';
        }
        /* `form` statt eines eigenen <form> um den Knopf: siehe Kopf. */
        return '<button type="submit" class="' . $k . '"'
             . (!empty($e['form']) ? ' form="' . ui_e((string)$e['form']) . '"' : '')
             . $attr . '>' . $inhalt . '</button>';
    };

    /* LAUFENDE NUMMER, KEIN HASH AUS DEM INHALT. Ein Hash über Titel und
     * Aktionstexte kollidiert, sobald zwei Zeilen dasselbe heißen und
     * dieselben Handlungen tragen — und genau das ist in einer
     * Stammdatenliste der Normalfall, nicht die Ausnahme (zwei Standorte mit
     * einer gleichnamigen Zielklinik). Zwei Blätter mit derselben Kennung
     * öffnet `data-blatt` beide oder keines.
     *
     * `id` von außen setzen kann jede Aufrufstelle weiterhin; die Nummer ist
     * nur der Rückfall. */
    static $lfd = 0;
    $id = (string)($o['id'] ?? ('za-' . (++$lfd)));

    /* Desktop: die Knöpfe. Mobil: das „⋯" und dasselbe wieder im Blatt.
     *
     * `blatt_immer` LÄSST DIE KNOPFREIHE WEG (freigegeben):
     * Dann steht der Punkte-Knopf in jeder Breite, und ab 1024 px klappt
     * daran das Aufklappmenü auf — dasselbe Markup, das Stylesheet entscheidet.
     *
     * WOFÜR. Die Geräteliste trägt drei Handlungen, von denen eine
     * unumkehrbar ist. Als Knopfreihe stünde „Entkoppeln" in Rot unmittelbar
     * neben „Deaktivieren", und zwar in jeder Zeile — drei Knöpfe mal drei
     * Geräte sind neun Ziele für drei Wege. Im Menü liegt die gefährliche
     * Handlung eine Ebene tiefer, abgesetzt und rot.
     *
     * Es bleibt die Ausnahme: Wo die Handlungen harmlos und häufig sind
     * (Stammdaten, Papierkorb), ist die Knopfreihe der schnellere Weg. */
    $m = '';
    if (empty($o['blatt_immer'])) {
        $m .= '<div class="zeile-knoepfe nur-ab-720">';
        foreach ($eintraege as $e) { $m .= $knopf($e, 'knopf'); }
        $m .= '</div>';
    }

    $m .= '<div class="aktionen' . (empty($o['blatt_immer']) ? ' nur-unter-720' : '') . '">';
    $m .= '<button type="button" class="knopf knopf-symbol" data-blatt="' . $id . '"'
        . ' aria-expanded="false" aria-controls="' . $id . '"'
        . ' title="Weitere Handlungen">' . ui_symbol('punkte', '', 'Weitere Handlungen') . '</button>';
    $m .= '<div class="blatt" id="' . $id . '" hidden>';
    $m .= '<div class="blatt-griff" aria-hidden="true"></div>';
    if (!empty($o['titel'])) {
        $m .= '<h2 class="blatt-titel">' . ui_e((string)$o['titel']) . '</h2>';
    }
    $m .= '<div class="blatt-liste">';
    foreach ($eintraege as $e) { $m .= $knopf($e, 'blatt-zeile'); }
    $m .= '</div>';
    $m .= '<button type="button" class="knopf knopf-leise blatt-abbrechen" data-blatt-zu>'
        . '<span>Abbrechen</span></button>';
    $m .= '</div></div>';
    return $m;
}


function ui_speichern_leiste(array $o = []): void
{
    /* ZWEI VERWENDUNGEN, EIN BAUSTEIN. Die Leiste ist ursprünglich die
     * Speichern-Leiste eines schmutzigen Formulars (forms.js hängt an
     * `data-speichern`). Die Sammelleiste der NutzerInnen-Liste ist derselbe
     * Baustein mit anderem Inhalt: unten klebend, ein Hauptknopf, ein Text
     * daneben — nur wird sie nicht von forms.js geschaltet, sondern von der
     * Auswahl, und ihr Text ist die Zahl der ausgewählten Konten und deshalb
     * IMMER sichtbar (der Hinweis eines Formulars erscheint erst ab 720 px).
     *
     * $o: text, symbol, name, wert, attr, hinweis, id, form, zahl (Hinweis
     *     immer sichtbar), kein_haken (nicht an forms.js hängen),
     *     hinweis_vorlage (forms.js ersetzt den Hinweis dann durch
     *     „<Vorlage>: Karte A und Karte B" — die Titel der Karten, in denen
     *     etwas geändert wurde), haupt (der Knopf ist die Hauptaktion der
     *     Seite, Orange statt Dunkelblau — nur dort, wo das Formular der
     *     Zweck der Seite ist, E-MA-27) */
    $id = !empty($o['id']) ? ' id="' . ui_e((string)$o['id']) . '"' : '';
    /* „GEÄNDERT: …" IST DIE VORGABE (Konzept OF, E-OF-32, -41): Eine
     * Formularleiste nennt die Abschnitte, in denen etwas geändert ist; nur
     * die Sammelleiste (`kein_haken`) zählt stattdessen ihre Auswahl. */
    if (empty($o['kein_haken']) && !isset($o['hinweis_vorlage'])) {
        $o['hinweis_vorlage'] = 'Geändert';
    }
    ?>
<div class="speichern"<?= $id ?><?= empty($o['kein_haken']) ? ' data-speichern' : '' ?><?=
     /* Formularleiste fuer ein Formular weiter oben (forms.js, `leisteVon()`). */
     empty($o['kein_haken']) && !empty($o['form']) ? ' data-fuer="' . ui_e((string)$o['form']) . '"' : '' ?> hidden>
  <?php /* HINWEIS ZUERST, KNOPF DANACH. Stuende der Knopf im Markup vorn und
           damit links, die Zaehlung rechts davon, waere es umgekehrt zu allem
           anderen in dieser Oberflaeche, wo die Haupthandlung rechts sitzt. Die
           Reihenfolge im Markup ist zugleich
           die Vorlesereihenfolge: erst „12 ausgewaehlt", dann „Auswahl
           sichern". Ausgerichtet wird ueber `justify-content:flex-end` an
           `.speichern-innen`, nicht ueber `order` — sonst liefen Seh- und
           Vorlesereihenfolge auseinander. */ ?>
  <div class="speichern-innen">
    <p class="speichern-hinweis<?= !empty($o['zahl']) ? ' speichern-zahl' : '' ?>"
       <?= !empty($o['hinweis_vorlage']) ? 'data-hinweis-vorlage="' . ui_e((string)$o['hinweis_vorlage']) . '"' : '' ?>
       <?= !empty($o['zahl']) ? 'id="' . ui_e((string)$o['zahl']) . '"' : '' ?>><?= ui_e((string)($o['hinweis']
        ?? 'Es gibt ungespeicherte Änderungen · Strg + Enter speichert')) ?></p>
    <?= ui_knopf([
        'text' => (string)($o['text'] ?? 'Speichern'),
        'art' => !empty($o['haupt']) ? 'haupt' : 'primaer',
        'symbol' => (string)($o['symbol'] ?? 'haken'),
        /* MIT ZAHL IST DER KNOPF NICHT BREIT. `knopf-breit` (width:100%) wird
         * erst ab 720 px zurueckgenommen (`.speichern .knopf-breit{width:auto}`)
         * — passend zum Hinweis, der genau dort erscheint. Die Zahl steht in
         * JEDER Breite; ein 100 % breiter Knopf daneben drueckt sie auf zwei
         * Zeilen und die Leiste auf die doppelte Hoehe. */
        'breit' => empty($o['zahl']),
        'name' => (string)($o['name'] ?? ''), 'wert' => (string)($o['wert'] ?? ''),
        'attr' => (string)($o['attr'] ?? '')
                . (!empty($o['form']) ? ' form="' . ui_e((string)$o['form']) . '"' : ''),
    ]) ?>
  </div>
</div>
<?php }


/* ---------------------------------------------------------------------------
 * KENNZAHL  (.kennzahl)
 *
 * Wert in Bricolage mit Einheit, darunter die Beschriftung. Extremwerte
 * tragen einen Punkt oben rechts und den Tag in der Beschriftung; die aktive
 * Kachel trägt die Auswahlfläche mit dunkelblauem Rahmen.
 *
 * Die Hervorhebung war rot und ist jetzt orange: Rot heißt in dieser
 * Oberfläche „Fehler" (und Löschen), und ein Höchstwert ist kein Fehler.
 *
 * $o: wert, einheit, label, extrem (Text des Tages), aktiv, attr
 * ------------------------------------------------------------------------ */
function ui_kennzahl(array $o): string
{
    /* TON UND VERWEIS. Eine Statuskachel sagt nicht nur eine
     * Zahl, sondern auch, ob sie in Ordnung ist („27 Backup überfällig" in
     * Orange, „9 nie gesichert" in Rot) — und sie ist ein WEG: Ein Klick
     * öffnet die Liste, auf die sie sich bezieht. Ein <a> statt eines <div>,
     * weil ein Klickziel, das kein Link ist, weder Tastatur noch Kontextmenü
     * bedient. Die Töne heissen wie die der Plakette (neutral/orange/rot). */
    $k = 'kennzahl' . (!empty($o['aktiv']) ? ' aktiv' : '')
       . (!empty($o['extrem']) ? ' kennzahl-extrem' : '')
       . (!empty($o['ton']) ? ' kennzahl-' . ui_e((string)$o['ton']) : '');
    $tag = !empty($o['href']) ? 'a' : 'div';
    $m  = '<' . $tag . ' class="' . $k . '"'
        . (!empty($o['href']) ? ' href="' . ui_e((string)$o['href']) . '"' : '')
        . (string)($o['attr'] ?? '') . '>';
    $m .= '<p class="kennzahl-wert">' . ui_e((string)($o['wert'] ?? '–'));
    if (!empty($o['einheit'])) {
        $m .= '<span class="kennzahl-einheit">' . ui_e((string)$o['einheit']) . '</span>';
    }
    $m .= '</p>';
    $m .= '<p class="kennzahl-label">' . ui_e((string)($o['label'] ?? ''));
    if (!empty($o['extrem'])) {
        $m .= '<span class="kennzahl-tag">' . ui_e((string)$o['extrem']) . '</span>';
    }
    $m .= '</p></' . $tag . '>';
    return $m;
}


/* ---------------------------------------------------------------------------
 * ABBRUCHSEITE
 *
 * Der aufgerufene Datensatz existiert nicht, gehört einem anderen Konto oder
 * liegt im Papierkorb — hier ist Schluss.
 *
 * An 16 Stellen stand dafür einmal `exit('Einsatz nicht gefunden.')`: nackter
 * Text ohne Zeichensatzangabe, ohne Kopfleiste, ohne Weg zurück. Der HTTP-Code
 * stimmte, die Seite war trotzdem eine Sackgasse.
 *
 * $o: titel, zurueck, zurueck_text
 * ------------------------------------------------------------------------ */
function ui_abbruch(int $code, string $text, array $o = []): never
{
    http_response_code($code);
    $titel = (string)($o['titel'] ?? match ($code) {
        404     => 'Nicht gefunden',
        403     => 'Kein Zugriff',
        default => 'Nicht möglich',
    });
    $ziel = (string)($o['zurueck'] ?? 'index.php');
    $wort = (string)($o['zurueck_text'] ?? 'Zur Startseite');

    ui_seite_start(['titel' => $titel]);
    ui_kopf(['menue' => false, 'zurueck' => ['text' => $wort, 'href' => $ziel]]);
    echo '<div class="rahmen rahmen-lesespalte">' . "\n";
    echo '  <main class="inhalt">' . "\n";
    ui_hinweise();
    echo '    <div class="text">' . "\n";
    echo '      <h1>' . ui_e($titel) . "</h1>\n";
    echo '      ' . ui_meldung_markup('fehler', $text) . "\n";
    echo '      <p>' . ui_knopf(['text' => $wort, 'href' => $ziel, 'art' => 'neutral',
                                 'symbol' => 'zurueck']) . "</p>\n";
    echo "    </div>\n  </main>\n</div>\n";
    ui_fuss_seite();
    ui_seite_ende();
    exit;
}
/**
 * Markup eines ORTSFELDES — Bezeichnung plus optionale Koordinaten.
 *
 * Gegenstueck zu assets/ortsfeld.js: Diese Funktion erzeugt die Elemente, das
 * Skript belebt sie. Beide bilden die Kennungen aus demselben PRAEFIX; wer eine
 * siebte Verwendung braucht, schreibt einen Aufruf hier und ein
 * EdOrtsfeld.init() dort — und nicht wieder 250 Zeilen.
 *
 * ZWEI FORMEN, gesteuert ueber 'feld':
 *
 *   feld = true   Vollstaendiges Widget mit eigener Beschriftung und
 *                 Textfeld. So steht es im Einsatzformular.
 *   feld = false  NUR das Zubehoer — Suchfeld, Vorschlagsliste, Zustandszeile,
 *                 Chip und die versteckten Koordinatenfelder. Das
 *                 Bezeichnungsfeld existiert dann bereits und traegt lediglich
 *                 die Kennung `<praefix>addr`. Gebraucht in den
 *                 Stammdatenformularen: Dort ist der Name ein gewachsenes
 *                 Eingabefeld einer Flex-Zeile, und es einzufassen haette das
 *                 Layout gebrochen, ohne etwas zu gewinnen.
 *
 * Schluessel:
 *   praefix     Pflicht. Bildet `<p>addr`, `<p>such`, `<p>lat`, `<p>lon`,
 *               `<p>suggest`, `<p>state`, `<p>chips`.
 *   such        eigenes Suchfeld erzeugen (getrennte Suche, siehe ortsfeld.js)
 *   such_hinweis / such_platzhalter
 *   label, hinweis, platzhalter, max, wert           (nur bei feld = true)
 *   name        POST-Name des Bezeichnungsfeldes; null = keiner (der Wert
 *               wandert dann verschluesselt in den pat_blob)
 *   lat_name / lon_name, lat / lon                   Koordinatenfelder
 *   ortswahl    Pin-Knopf mit dem Blatt „Meine Position / Auf der Karte" —
 *               in BEIDEN Fassungen
 *   klasse      zusaetzliche Klasse am Rahmen (z. B. 'loc-inline')
 *
 * KEINE `<datalist>`. Eine native Vorschlagsliste am Feld ergaebe ZWEI
 * Listen uebereinander — die native, vom Browser ueber dem Feld gezeichnet,
 * und die eigene darunter; mobil zeigte die native nichts. Die
 * Stammdaten kommen als GRUPPE in die eine Liste; uebergeben werden sie
 * dem Skript (`EdOrtsfeld.init({vorschlaege: […]})`), nicht dem Markup.
 */
/**
 * DAS TOKEN FUER `EdApi` AUF SEITEN OHNE VERSCHLUESSELUNG.
 *
 * `EdApi.postJson()` und `.postForm()` lesen die Konstante `CSRF`. Bis Web
 * 21.1.0 schrieb sie nur `ui_krypto_bootstrap()` — und der bringt Salz,
 * Rundenzahl und den Server-Anteil des Kontos mit. Die Seite „Rechtstexte"
 * braucht nichts davon, aber `EdApi` fuer ihre Vorschau; das ganze Ruestzeug
 * dafuer zu laden hiesse, einer Verwaltungsseite Schluesselmaterial zu geben,
 * nur um ein Token zu bekommen.
 *
 * EINE STELLE, ZWEI EINGAENGE: `ui_csrf_zeile()` baut die Zeile, und zwar
 * EINMAL je Seitenaufbau; der Krypto-Baustein und `ui_csrf_bootstrap()` holen
 * sie beide dort. Ein zweites `const CSRF` auf derselben Seite waere ein
 * SyntaxError im zweiten Skript — und der fiele erst auf, wenn eine Seite
 * beide Wege nimmt. Deshalb liefert der zweite Abruf eine leere Zeile.
 *
 * NICHT von Hand ein verstecktes Feld an `EdApi` vorbei reichen (Register
 * Z29): Das waere ein zweiter Transport.
 */
function ui_csrf_zeile(): string
{
    static $schon = false;
    if ($schon) { return ''; }
    $schon = true;
    return 'const CSRF = ' . json_js(csrf_token()) . ';';
}

function ui_csrf_bootstrap(): void
{
    $zeile = ui_csrf_zeile();
    if ($zeile !== '') {
        echo '<script' . kopf_nonce_attr() . '>' . $zeile . "</script>\n";
    }
}

/**
 * Die Einstellungen der Adresssuche fuer den Browser.
 *
 * WARUM NICHT IM KRYPTO-BOOTSTRAP. Dort stehen
 * schon Konstanten fuer den Browser, und der Gedanke war richtig — nur haengt
 * die Adresssuche nicht an der Verschluesselung: Eine Seite kann Ortsfelder
 * tragen, ohne `ui_krypto_bootstrap()` zu rufen, und die Adresssuche stuende
 * dort ohne Einstellung da und fiele auf den Rueckfall. Also ein eigener,
 * kleiner Bootstrap — und er wird nicht
 * von den Seiten gerufen, sondern von `ui_ortsfeld()` selbst: Wo ein Ortsfeld
 * steht, stehen seine Einstellungen, und keine Seite kann sie vergessen.
 *
 * EINMAL JE SEITENAUFBAU. Merkzettel wie beim Krypto-Bootstrap: Sieben
 * Ortsfelder auf einer Seite sind der Regelfall, nicht die Ausnahme, und
 * siebenmal dasselbe Skript ist siebenmal Ballast.
 *
 * `window.` UND NICHT `const`. Der
 * Krypto-Bootstrap schreibt `const PAT_WRAP = …`, und das geht dort gut, weil
 * seine Leser INLINE-Skripte derselben Seite sind: Ein `const` auf oberster
 * Ebene liegt im globalen LEXIKALISCHEN Bereich, den ein Skript sieht — aber
 * es wird KEINE Eigenschaft von `window`. `assets/geocoder.js` ist eine
 * eigene Datei und liest `global.GEO_DIENST`; mit `const` stuende die auf
 * `undefined`, `EdGeocoder.an()` lieferte `false`, und der Kartendialog kaeme
 * ohne Suchfeld — auf einer Seite, deren Hinweiszeile daneben sagt, die
 * Suche sei an. In der Konsole waere nichts zu sehen: Wer dort `GEO_DIENST`
 * eintippt, bekommt den lexikalischen Wert und damit die Antwort, die er
 * erwartet. Eine Zuweisung an
 * `window` ist ausserdem beim zweiten Mal harmlos — der Merkzettel bleibt
 * trotzdem, denn zweimal dasselbe auszugeben ist auch dann falsch.
 */
function ui_geocoder_bootstrap(): void
{
    static $schon = false;
    if ($schon) { return; }
    $schon = true;

    require_once __DIR__ . '/geocoder_lib.php';
    echo '<script' . kopf_nonce_attr() . '>window.GEO_AN = ' . json_encode(geocoder_an())
       . '; window.GEO_DIENST = ' . json_encode(geocoder_dienst(),
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)
       . ";</script>\n";
}

/**
 * Der Hinweis am Ortsfeld — EINMAL je Seite, seit Web 24.4 als Zeichen neben
 * der Lupe (Markup zurück, nicht ausgegeben).
 *
 * WARUM NUR EINMAL. „Ein Hinweis am Ortsfeld" heisst es im Auftrag, und beim
 * Einsatzformular waeren das drei gleiche Saetze auf einer Seite. Auf
 * `einstellungen.php?t=standorte` waeren es zehn und mehr: Dort steht ein
 * Ortsfeld je Standort UND je Zielklinik. Zehnmal derselbe Datenschutzhinweis
 * ist keine Auskunft mehr, sondern Tapete — und Tapete liest niemand.
 *
 * Er steht deshalb am ERSTEN Ortsfeld der Seite, und sein Satz ist auf die
 * Seite bezogen formuliert, nicht auf das Feld. Die vollstaendige Erklaerung
 * mit dem Schalter steht in der Karte „Datenschutz" im Profil, der Absatz mit
 * der Dienstadresse im Datenschutztext.
 *
 * Ist die Suche aus, erscheint er GAR NICHT: Er sagt aus, dass etwas das
 * Geraet verlaesst — und dann verlaesst nichts das Geraet.
 */
function ui_geocoder_hinweis(): string
{
    /* EIN ZEICHEN STATT EINES SATZES (Konzept OF, OF-03, E-OF-07). Bis Web
     * 24.3 stand der Satz zur Adresssuche als Kleinzeile unter dem ersten
     * Ortsfeld einer Seite — auf dem Einsatzformular mitten zwischen zwei
     * Feldern, bei jedem Einsatz. Jetzt steht neben der Lupe dieses Feldes ein
     * Zeichen `hinweis`; der Satz erscheint als Meldung darunter beim
     * Darüberfahren, beim Fokus und beim Antippen (`assets/ortsfeld.js`) und
     * hängt per `aria-describedby` am Knopf, liest sich also auch ohne
     * Öffnen vor. Weiter EINMAL je Seite, am ersten Ortsfeld; ist die
     * Adresssuche aus, fehlt das Zeichen wie vorher der Satz. Kein `title`
     * am Knopf: Er stuende ein zweites Mal im Vorlesetext. */
    static $schon = false;
    if ($schon) { return ''; }
    require_once __DIR__ . '/geocoder_lib.php';
    if (!geocoder_an()) { return ''; }
    $schon = true;
    $satz = 'Vorschläge und Umkehrsuche kommen von ' . geocoder_host()
          . '; getippter Text verlässt das Gerät. '
          . 'Abschalten: Einstellungen → Profil, Karte „Datenschutz".';
    return '<div class="ortsfeld-hinweis">'
         . '<button type="button" class="knopf knopf-symbol ortsfeld-hinweis-knopf"'
         . ' aria-describedby="geo-hinweis" aria-expanded="false">'
         . ui_symbol('hinweis', 'symbol-gross')
         . '<span class="nur-vorlesen">Hinweis zur Adresssuche</span></button>'
         . '<div class="ortsfeld-hinweis-text loc-datenschutz" id="geo-hinweis" role="tooltip" hidden>'
         . ui_meldung_markup('info', $satz) . '</div></div>';
}

function ui_ortsfeld(array $o): void
{
    $p = (string)$o['praefix'];
    $mitFeld = ($o['feld'] ?? true) !== false;

    $versteckt = !empty($o['versteckt']) ? ' hidden' : '';

    /* ES GIBT KEIN ZWEITES SUCHFELD: Statt seiner gibt es den Lupen-Knopf neben
     * dem Feld — er sucht mit dem, was im Feld
     * steht (bei getrennter Suche uebernimmt der Treffer weiterhin NUR die
     * Koordinaten, assets/ortsfeld.js). 'ortswahl' ergaenzt den Pin-Knopf mit
     * dem Blatt „Meine Position uebernehmen / Auf der Karte waehlen"
     * (assets/ortswahl.js). */
    $mitWahl = !empty($o['ortswahl']);

    /* DIE EINSTELLUNGEN DER ADRESSSUCHE gehen mit dem ersten Ortsfeld der
     * Seite in den Browser — nicht die Seite bestellt sie, sondern das Feld
     * bringt sie mit. */
    ui_geocoder_bootstrap();

    /* DER PIN-KNOPF STEHT IN BEIDEN FASSUNGEN — sonst haette die
     * Nur-Lage-Fassung der Stammdaten keine Karte. Der Block steht einmal
     * hier und wird zweimal ausgegeben. */
    $pinKnopf = static function () use ($o, $p): void {
        ?>
            <span class="aktionen ortsfeld-aktionen">
              <button type="button" class="knopf knopf-symbol" title="Ort setzen"
                      aria-expanded="false" aria-controls="<?= e($p) ?>ortsblatt"
                      data-blatt="<?= e($p) ?>ortsblatt"><?= ui_symbol('position', 'symbol-gross') ?><span
                      class="nur-vorlesen">Ort setzen</span></button>
              <div class="blatt" id="<?= e($p) ?>ortsblatt" hidden>
                <div class="blatt-griff" aria-hidden="true"></div>
                <h2 class="blatt-titel"><?= e((string)($o['label'] ?? $o['such_hinweis'] ?? 'Ort')) ?> setzen</h2>
                <div class="blatt-liste">
                  <button type="button" class="blatt-zeile"
                          data-ortswahl="position" data-praefix="<?= e($p) ?>">
                    <?= ui_symbol('position') ?><span>Meine Position übernehmen</span></button>
                  <button type="button" class="blatt-zeile"
                          data-ortswahl="karte" data-praefix="<?= e($p) ?>">
                    <?= ui_symbol('karte') ?><span>Auf der Karte wählen</span></button>
                </div>
                <button type="button" class="knopf knopf-leise blatt-abbrechen"
                        data-blatt-zu>Abbrechen</button>
              </div>
            </span>
        <?php
    };

    if ($mitFeld): ?>
      <div class="loc-widget <?= e((string)($o['klasse'] ?? '')) ?>"<?= $versteckt ?>>
        <?php /* 'geschuetzt' => true haengt das Schloss an die Beschriftung.
                 Der Einsatzort und der manuelle Abfahrtort
                 liegen im `pat_blob`, das Transportziel und der Standort eines
                 Rettungsmittels nicht — und man sieht es einem Ortsfeld sonst
                 nicht an. Ein eigener Schluessel und kein HTML im 'label':
                 Jenes wird escaped, und das soll es bleiben. */ ?>
        <label for="<?= e($p) ?>addr"><?= e((string)($o['label'] ?? '')) ?><?=
            !empty($o['geschuetzt'])
              ? ui_symbol('schloss', 'symbol-schutz', 'Ende-zu-Ende-verschlüsselt')
              : '' ?>
          <?php if (!empty($o['hinweis'])): ?>
            <span class="feld-klein-inline"><?= e((string)$o['hinweis']) ?></span>
          <?php endif; ?>
        </label>
        <div class="ortsfeld-zeile">
          <input type="text" id="<?= e($p) ?>addr" autocomplete="off"
                 <?= isset($o['name']) && $o['name'] !== null ? 'name="' . e((string)$o['name']) . '"' : '' ?>
                 <?= isset($o['max']) ? 'maxlength="' . (int)$o['max'] . '"' : '' ?>
                 placeholder="<?= e((string)($o['platzhalter'] ?? '')) ?>"
                 value="<?= e((string)($o['wert'] ?? '')) ?>">
          <button type="button" class="knopf knopf-symbol" id="<?= e($p) ?>lupe"
                  title="Suchen"><?= ui_symbol('lupe', 'symbol-gross') ?><span
                  class="nur-vorlesen">Suchen</span></button>
          <?= ui_geocoder_hinweis() ?>
          <?php if ($mitWahl) { $pinKnopf(); } ?>
        </div>
    <?php else: ?>
      <?php /* NUR-LAGE-FASSUNG (feld = false): ein Suchfeld ohne Namensfeld.
               Die Verwaltungslisten führen den Namen in einem EIGENEN Feld
               („Standort Talwang"); hier wird nur die Lage gesucht, und ein
               Treffer setzt ausschließlich die Koordinaten (ortsfeld.js,
               `getrennteSuche`).

               DIESE FASSUNG TRAEGT IHR FELD SELBST. Gaebe sie nur das Zubehör
               aus — Vorschlagsliste, Zustandszeile, Chips, die versteckten
               Koordinatenfelder —, liesse sich die Lage eines Standorts oder
               einer Zielklinik nicht eingeben, nur behalten. */ ?>
      <div class="loc-widget <?= e((string)($o['klasse'] ?? '')) ?>"<?= $versteckt ?>>
        <?php if (!empty($o['such_hinweis'])): ?>
          <label class="feld-label" for="<?= e($p) ?>addr"><?= e((string)$o['such_hinweis']) ?></label>
        <?php endif; ?>
        <div class="ortsfeld-zeile">
          <input type="text" id="<?= e($p) ?>addr" autocomplete="off"
                 placeholder="<?= e((string)($o['platzhalter'] ?? 'Adresse oder Ort suchen')) ?>">
          <button type="button" class="knopf knopf-symbol" id="<?= e($p) ?>lupe"
                  title="Suchen"><?= ui_symbol('lupe', 'symbol-gross') ?><span
                  class="nur-vorlesen">Suchen</span></button>
          <?= ui_geocoder_hinweis() ?>
          <?php if ($mitWahl) { $pinKnopf(); } ?>
        </div>
    <?php endif; ?>

      <?php /* Die Trefferliste — EIN Baustein fuer Stammdaten, Adressen und
               erkannte Koordinaten (assets/vorschlagsliste.js). Das
               Markup ist leer; gefuellt wird es beim Tippen. */ ?>
      <ul id="<?= e($p) ?>suggest" class="vorschlaege" hidden></ul>
      <?php /* Meldungszeile unmittelbar unter dem Feld: Sie sagt etwas über
               DIESES Eingabefeld aus („Koordinaten gesetzt — dieses Feld ist
               die Bezeichnung", „Bezeichnung fehlt"), nicht über den Chip
               darunter. */ ?>
      <p class="locstate" id="<?= e($p) ?>state"></p>
      <?php /* Bestätigte Koordinaten stehen als Chip UNTER dem Textfeld, nicht
               darin — sonst vernichtet die erste getippte Bezeichnung sie. */ ?>
      <div class="rmchips" id="<?= e($p) ?>chips"></div>
      <input type="hidden" id="<?= e($p) ?>lat"
             <?= isset($o['lat_name']) ? 'name="' . e((string)$o['lat_name']) . '"' : '' ?>
             value="<?= e((string)($o['lat'] ?? '')) ?>">
      <input type="hidden" id="<?= e($p) ?>lon"
             <?= isset($o['lon_name']) ? 'name="' . e((string)$o['lon_name']) . '"' : '' ?>
             value="<?= e((string)($o['lon'] ?? '')) ?>">
      </div>
<?php }

/**
 * Die Vorgaben, die `assets/missiontable.js` braucht — EINMAL, fuer alle
 * drei Seiten mit einer Einsatztabelle.
 *
 * Bis dahin standen `ART_SYMBOLE` und `TYP_SYMBOLE` wortgleich in
 * `suche.php` und `zeitraum.php`, und `index.php` hatte statt dessen seine
 * eigene Liste `DAY_COLS`. Drei Seiten, drei Vorspaenne, eine Tabelle —
 * genau die Bauform, die die eine Stelle je Sache abschafft.
 *
 * `KATALOG_SPALTEN` ist `mf_tagesspalten()`, also die Felder mit 'day_col'
 * aus `mission_fields.php`. Das Modul gleicht seine Merkmale dagegen ab:
 * Der Katalog bestimmt, WELCHE es gibt, das Modul, wie sie aussehen und in
 * welcher Reihenfolge sie stehen. `label` darf Auszeichnung
 * tragen und geht deshalb unmaskiert hinaus — der Wert stammt aus einer
 * Datei des Projekts, nie aus einer Eingabe.
 *
 * MUSS VOR `assets/missiontable.js` STEHEN. Das Modul fragt die drei Namen
 * erst beim Zeichnen ab und traegt fuer jeden einen benannten Rueckfall,
 * aber ein Vorspann, der nach dem Modul kommt, ist ein Vorspann, der beim
 * ersten Zeichnen fehlt.
 */
function ui_tabellen_bootstrap(): void
{
    /* Die Funktion holt sich, was sie braucht -- wie ui_days_sidebar() mit
     * diensttag_lib.php. `zeitraum.php` bindet mission_fields_lib.php nicht
     * ein und muss es auch nicht: Wer einen Baustein ruft, soll nicht dessen
     * Abhaengigkeiten kennen muessen. */
    require_once __DIR__ . '/diensttag_lib.php';
    require_once __DIR__ . '/mission_fields_lib.php';

    $spalten = array_map(
        static fn(array $dc): array => ['col' => $dc['col'], 'art' => $dc['art'],
                                        'label' => $dc['label'], 'klasse' => $dc['klasse'],
                                        'cap' => $dc['cap']],
        mf_tagesspalten());
    ?>
<script<?= kopf_nonce_attr() ?>>const ART_SYMBOLE = <?= json_js(dt_art_symbole(), JSON_UNESCAPED_UNICODE) ?>;
        /* Die Zeichen der Diensttag-TYPEN daneben (E-S9-13, Web 16.0.0) — sonst
           zeichnet diese Tabelle die Betriebsart, waehrend die Leiste den Typ
           zeichnet. Dieselbe Quelle wie auf der Serverseite. */
        const TYP_SYMBOLE = <?= json_js(dt_typ_symbole(), JSON_UNESCAPED_UNICODE) ?>;
        const KATALOG_SPALTEN = <?= json_js($spalten, JSON_UNESCAPED_UNICODE) ?>;</script>
<?php
}

/**
 * Ruestzeug der Ende-zu-Ende-Verschluesselung: die Skripte und die Werte,
 * die sie aus der Nutzerzeile brauchen.
 *
 * WARUM ES SIE GIBT. Acht Stellen in sieben
 * Dateien schrieben denselben Block: drei <script>-Verweise und vier
 * Konstanten, dazu jedes Mal derselbe achtzeilige Kommentar. Zwei Folgen
 * hatte das schon:
 *
 *   1. NAMENSDRIFT. einstellungen.php nannte die Huelle im Profilreiter
 *      WRAP_PW, ueberall sonst heisst sie PAT_WRAP. Ein Baustein, der aus
 *      diesem Reiter etwas uebernimmt, greift ins Leere.
 *   2. DOPPELTE EINBINDUNG. Dieselbe Datei band crypto.js zweimal ein
 *      und pwquality.js ebenfalls — einmal je Reiter. Beide Dateien
 *      deklarieren auf oberster Ebene ein `const`; eine zweite Deklaration im
 *      selben Dokument ist ein SyntaxError, der das GANZE zweite Skript
 *      verwirft. Dass nichts geschah, hing allein daran, dass die Reiter
 *      einander ausschliessen — eine nirgends aufgeschriebene Bedingung in
 *      einer Datei mit ueber 2000 Zeilen.
 *
 * Gegen (2) haelt diese Funktion einen Merkzettel: Ein zweiter Aufruf im
 * selben Seitenaufbau gibt NICHTS aus und schreibt eine Zeile ins Fehlerlog.
 * Aus der stillen Bedingung wird damit eine, die sich meldet.
 *
 * REIHENFOLGE. Die Konstanten stehen in einem EIGENEN <script>-Block, direkt
 * hinter den Verweisen und damit vor dem Seitenskript. Das ist unbedenklich:
 * Klassische Skripte teilen sich eine gemeinsame oberste Bindungsebene, und
 * gelesen werden die Werte erst in Funktionen, die spaeter laufen — keine
 * Datei greift beim Laden darauf zu (nachgesehen in crypto.js, keyguard.js,
 * unlock.js, patient.js, export.js, import_ui.js).
 *
 * VORAUSSETZUNG: auth_guard.php ist geladen. Von dort kommen $patWrapPw,
 * $patKeyCheck, $kdfSalt, $kdfIter, $kontoAnteile,
 * $anteilKennung und $anteilStand; KDF_ITER_ZIEL kommt aus db.php. Dazu
 * $userId, für RW_STAND.
 *
 * DIE DREI KONSTANTEN DES SERVER-ANTEILS STEHEN IMMER, wie CSRF und aus demselben Grund:
 * Ein Schalter, den drei von sieben Seiten
 * nicht stellen, nimmt der stillen Umstellung die Grundlage — und zwar
 * dauerhaft, weil `loeseVormerkung()` das Vormerkfach danach verwirft. Die
 * Lehre von damals kostet hier drei Zeilen Markup.
 *
 * $o: skripte  Liste der Verweise. Vorgabe: crypto.js, keyguard.js, unlock.js;
 *              hinter `crypto.js` kommen inhalt2.js, huelle2.js und
 *              standbuch.js von selbst dazu.
 *              Ein leeres Feld gibt keinen Verweis aus (fuer Seiten, die ihre
 *              Verweise aus anderem Grund selbst setzen muessen).
 *     guete    true  -> zusaetzlich pwquality.js (Passwortguete)
 *     wrap     false -> KEIN PAT_WRAP. Genau ein Aufrufer: einsatz.php, das
 *              die Huelle aus der API-Antwort bezieht (m.pat_wrap).
 *     keycheck true  -> zusaetzlich PAT_KEY_CHECK (Herkunftsabgleich beim
 *              Einspielen eines Backups)
 *     csrf     ohne Wirkung — CSRF steht immer (siehe
 *              unten). Das Feld wird noch angenommen, damit die Aufrufer
 *              nicht angefasst werden muessen.
 *     einzug   Einrueckung der ausgegebenen Zeilen
 */
function ui_krypto_bootstrap(array $o = []): void
{
    global $patWrapPw, $patKeyCheck, $kdfSalt, $kdfIter;
    global $kontoAnteile, $anteilKennung, $anteilStand;

    static $schon = false;
    if ($schon) {
        /* `ui.php` laeuft auch in `install.php`, ohne `db.php` — deshalb
         * holt die Stelle den Helfer selbst; er laedt nichts. */
        require_once __DIR__ . '/systemmeldung_lib.php';
        system_melden('ui', 'ui_krypto_bootstrap() zweimal aufgerufen — der zweite Aufruf '
                    . 'wurde übergangen. Beide Zweige einer Seite dürfen das '
                    . 'Rüstzeug nur EINMAL anfordern.');
        return;
    }
    $schon = true;

    $ein = (string)($o['einzug'] ?? '');
    $skripte = $o['skripte'] ?? ['assets/crypto.js', 'assets/keyguard.js', 'assets/unlock.js'];
    if (!empty($o['guete'])) { $skripte[] = 'assets/pwquality.js'; }

    /* DER KERN DES NEUEN FORMATS GEHT MIT `crypto.js`, wo immer es steht
     * (KA-06b, Web 24.14.0): `inhalt2.js` (`edk2:`), `huelle2.js`
     * (Gerätehülle Fassung 2) und `standbuch.js` (Zählerstand). Ohne
     * `inhalt2.js` wirft `EdCrypto.huelleOeffnen()` bei einer Hülle im neuen
     * Format. Eingefügt wird hier und nicht in jeder Liste von Hand, weil zwei
     * Reiter von `einstellungen.php` eine eigene Liste übergeben — eine
     * Liste, die die Zeile vergisst, läse das neue Format nicht. */
    $kryptoAn = array_search('assets/crypto.js', $skripte, true);
    if ($kryptoAn !== false) {
        $kern = array_values(array_diff(
            ['assets/inhalt2.js', 'assets/huelle2.js', 'assets/standbuch.js'], $skripte));
        array_splice($skripte, (int)$kryptoAn + 1, 0, $kern);
    }

    /* DER STAND DES PAARS FÜR DEN RÜCKWEG: 'da', 'fehlt', 'spalten' oder
     * 'demo'. Nur bei 'fehlt' legt
     * `unlock.js` nach der Anmeldung still eins an — und nur dann kommt
     * `rueckweg.js` mit, vor `unlock.js`.
     *
     * HIER GEFRAGT UND NICHT IN `auth_guard.php`: Die Wache läuft
     * bei jeder Anfrage, auch bei jedem API-Aufruf; gebraucht wird der Wert
     * nur auf den Seiten, die dieses Rüstzeug anfordern. */
    global $userId;
    require_once __DIR__ . '/rueckweg_lib.php';
    $rwStand = isset($userId) ? rw_zustand((int)$userId)['stand'] : 'spalten';
    $unlockAn = array_search('assets/unlock.js', $skripte, true);
    if ($rwStand === 'fehlt' && $unlockAn !== false) {
        array_splice($skripte, (int)$unlockAn, 0, ['assets/rueckweg.js']);
    }

    /* DAS SCHLÜSSELPAAR DES KONTOS: 'da', 'fehlt',
     * 'spalten' oder 'siegel' (das Siegel geht nicht auf — dann wird der
     * öffentliche Teil nicht ausgegeben, `kp_oeffentlich_lesen()` meldet es).
     * `kontopaar.js` kommt mit, sobald es etwas zu tun gibt: anlegen bei
     * 'fehlt', abgleichen bei 'da' — vor `unlock.js`, das beides ruft.
     * KP_PRIVAT ist Chiffretext unter dem Inhaltsschlüssel, wie PAT_WRAP. */
    require_once __DIR__ . '/kontopaar_lib.php';
    $kp = isset($userId) ? kp_zustand((int)$userId)
                         : ['stand' => 'spalten', 'oeffentlich' => null, 'privat' => null];
    $unlockAn = array_search('assets/unlock.js', $skripte, true);
    if (in_array($kp['stand'], ['da', 'fehlt'], true) && $unlockAn !== false) {
        array_splice($skripte, (int)$unlockAn, 0, ['assets/kontopaar.js']);
    }

    $zeilen = [];
    foreach ($skripte as $s) {
        $zeilen[] = '<script src="' . ui_asset((string)$s) . '"></script>';
    }
    $zeilen[] = '<script' . kopf_nonce_attr() . '>';
    if (($o['wrap'] ?? true) !== false) {
        $zeilen[] = 'const PAT_WRAP = ' . json_js($patWrapPw) . ';';
    }
    if (!empty($o['keycheck'])) {
        $zeilen[] = 'const PAT_KEY_CHECK = ' . json_js($patKeyCheck) . ';';
    }
    $zeilen[] = 'const KDF_SALT = ' . json_js($kdfSalt) . ';';
    /* Rundenzahl dieses Kontos und Zielwert. Salz und Rundenzahl
       gehoeren zusammen — wer mit dem einen rechnet und das andere raet,
       bekommt einen anderen Schluessel. */
    $zeilen[] = 'const KDF_ITER      = ' . json_js($kdfIter) . ';';
    $zeilen[] = 'const KDF_ITER_ZIEL = ' . json_js(KDF_ITER_ZIEL) . ';';
    /* Der Server-Anteil dieses Kontos. KONTO_ANTEILE ist ein
       Objekt `{ kennung: 64 hex }` — waehrend einer Rotation zwei Eintraege —,
       oder `null` fuer das Demo-Konto. ANTEIL_KENNUNG nennt den aktuellen;
       mit ihm werden NEUE Huellen gebaut. ANTEIL_STAND ist 'bereit', 'fehlt',
       'abweichend' oder 'demo' und entscheidet, welche Meldung erscheint,
       wenn sich eine Huelle nicht oeffnen laesst. */
    $zeilen[] = 'const KONTO_ANTEILE  = ' . json_js($kontoAnteile ?? null) . ';';
    $zeilen[] = 'const ANTEIL_KENNUNG = ' . json_js($anteilKennung ?? null) . ';';
    $zeilen[] = 'const ANTEIL_STAND   = ' . json_js($anteilStand ?? 'fehlt') . ';';
    $zeilen[] = 'const RW_STAND       = ' . json_js($rwStand) . ';';
    $zeilen[] = 'const KP_STAND       = ' . json_js($kp['stand']) . ';';
    /* DIE ANLEGEMARKE (Nr. 392): ob diese Sitzung ein fehlendes Paar oder
       einen fehlenden Rueckweg ohne Token anlegen darf. Ohne sie klopfte jede
       spaetere Seite vergeblich an; mit ihr versucht es `unlock.js` nur,
       solange der Server es annimmt (`sitzung_lib.php`). */
    $uidM = isset($userId) ? (int)$userId : 0;
    $zeilen[] = 'const ANLEGE_MARKE   = ' . json_js([
        'kontopaar' => $kp['stand'] === 'fehlt' && anlege_marke_gilt($uidM, 'kontopaar'),
        'rueckweg'  => $rwStand === 'fehlt' && anlege_marke_gilt($uidM, 'rueckweg'),
    ]) . ';';
    $zeilen[] = 'const KP_OEFFENTLICH = ' . json_js($kp['oeffentlich']) . ';';
    $zeilen[] = 'const KP_PRIVAT      = ' . json_js($kp['privat']) . ';';
    /* CSRF IMMER, NICHT AUF ANFRAGE.
     *
     * Bis zum Sofortpaket Sicherheit war das ein Schalter, und drei von sieben
     * Seiten stellten ihn. Das war folgenlos, solange KDF_ITER_LISTE nur einen
     * Eintrag hatte — mit dem Sprung auf 600 000 wurde daraus ein Fehler:
     *
     * Die stille Anhebung (unlock.js, loeseVormerkung) verlangt CSRF, weil sie
     * `api/kdf_upgrade.php` ruft. Fehlt die Konstante, laeuft sie nicht — und
     * schlimmer: `loeseVormerkung()` VERWIRFT danach das Vormerkfach. Die erste
     * Seite nach dem Anmelden, die den Inhaltsschluessel braucht und kein CSRF
     * traegt (`suche.php`, `zeitraum.php`, `einsatz.php`, `einsatz_form.php`),
     * nimmt der Anhebung damit dauerhaft die Grundlage. Gemessen am
     * Referenzbestand: Konto auf 320 000, Anmeldung, `suche.php` — Vormerkfach
     * weg, Rundenzahl unveraendert, und beim naechsten Anmelden dasselbe.
     *
     * Der Schalter kostete also eine Sicherheitsmassnahme und sparte eine
     * Zeile Markup. Das Feld `csrf` wird weiterhin angenommen und ignoriert;
     * die Aufrufer nennen es teils noch.
     */
    $csrf = ui_csrf_zeile();
    if ($csrf !== '') { $zeilen[] = $csrf; }
    $zeilen[] = '</script>';

    echo $ein, implode("\n" . $ein, $zeilen), "\n";
}

