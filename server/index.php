<?php
declare(strict_types=1);
// Noch nicht eingerichtet? -> Installer starten (erledigt sich nach 1x selbst).
if (!file_exists(__DIR__ . '/config.php')) { header('Location: install.php'); exit; }
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/mission_fields_lib.php';   // Spalten der Tagestabelle
require_once __DIR__ . '/diensttag_lib.php';
require_once __DIR__ . '/format_lib.php';         // datum_zeit_text() fuer die Geraetezeile

/* Stammdaten fuer die Auswahlfelder des Diensttags: die eigenen Standorte und
 * Rettungsmittel — dieselbe Menge, die dt_zuordnen() beim Speichern
 * akzeptiert. Weicht das eine vom anderen ab, wird ein angebotener Eintrag
 * beim Speichern stillschweigend auf NULL zurueckgesetzt. */
$SD_BASES    = dt_bases($userId);
$SD_VEHICLES = dt_vehicles($userId);
$SD_DEFAULTS = dt_standardwerte($userId);

/* Gewaehlter Diensttag: ?d=<Kennung>, sonst der juengste. NICHT ein
 * Datum: Es koennen mehrere Diensttage auf einem Kalendertag liegen, ein
 * Datum bestimmt also keinen Tag. */
$selDayId = (int)($_GET['d'] ?? 0);
if ($selDayId > 0 && dt_laden($userId, $selDayId) === null) { $selDayId = 0; }
if ($selDayId === 0) { $selDayId = dt_neuester($userId) ?? 0; }
$selDay = $selDayId > 0 ? $selDayId : null;


/* Neu hinzugekommene Geraete. Die Startseite ist die Seite, auf der
 * nach der Anmeldung jede/r landet — ein Hinweis, der nur im Geraete-Reiter
 * stuende, erreichte genau die Person nicht, die dort nie hinsieht. Die
 * eigentliche Benachrichtigung ist die E-Mail beim Koppeln (pair.php).
 *
 * Der Hinweis laesst sich bestaetigen — eine Warnung, die man nicht loswird, wird
 * ueberlesen, und dann steht sie unbemerkt da, wenn sie einmal wirklich
 * gemeint ist. Post/Redirect/Get, damit ein Neuladen sie nicht wiederholt. */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'geraete_ok') {
    csrf_check();
    geraete_hinweis_bestaetigen(db(), $userId);
    header('Location: index.php' . ($selDay !== null ? '?d=' . (int)$selDay : ''));
    exit;
}
$neueGeraete = geraete_neu(db(), $userId);

/* ---- Erststart ---------------------
 *
 * ZWEI AUSWEGE IN EINEM FORMULAR. „Spaeter" ist der Knopf, „nicht mehr
 * zeigen" das Haekchen daneben — wer beides setzt, meint das Haekchen. Post/
 * Redirect/Get wie beim Geraetehinweis darueber: Ein Neuladen soll die
 * Entscheidung nicht wiederholen.
 *
 * „SPAETER" SCHREIBT NICHTS IN DIE DATENBANK. Es haelt die Karte bis zur
 * naechsten ANMELDUNG zurueck, und das ist eine Eigenschaft der Sitzung, kein
 * Zustand des Kontos. Wer sich morgen anmeldet, sieht sie wieder — genau so
 * ist es gewollt. */
require_once __DIR__ . '/einstieg_lib.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'erststart') {
    csrf_check();
    if (!empty($_POST['nie'])) {
        erststart_nie_mehr($userId);
    } else {
        $_SESSION['erststart_spaeter'] = true;
    }
    header('Location: index.php' . ($selDay !== null ? '?d=' . (int)$selDay : ''));
    exit;
}

/* Die Karte steht nur, wenn kein Dialog faellig ist: Zwei
 * Aufforderungen auf einmal sind eine zu viel. */
$erststartStand = (einstieg_zustand($userId)['erststart_stand'] ?? 0);
$erststartOffen = erststart_offen((int)$erststartStand);
/* WAS DIESE SITZUNG SCHON GEZEIGT HAT, wird uebergangen — sonst verdeckt
 * eine weggeklickte Frage alle folgenden (siehe `einstieg_faellig()`). */
$einstiegGezeigt = array_values(array_filter([
    !empty($_SESSION['blatt_gezeigt'])      ? 'schluesselblatt' : null,
    !empty($_SESSION['rueckfrage_gezeigt']) ? 'konto'           : null,
    !empty($_SESSION['erststart_spaeter'])  ? 'erststart'       : null,
]));
$einstiegFaellig = einstieg_faellig($userId, ist_betreiberin(), $einstiegGezeigt);
$erststartZeigen = $einstiegFaellig === 'erststart' && $erststartOffen !== [];

/* ---- Konto-Rueckfrage --------------
 *
 * EINMAL JE SITZUNG, NICHT EINMAL JE SEITENAUFRUF. `einstieg_faellig()`
 * haengt an einem DATUM, und das Datum aendert sich erst, wenn jemand
 * geantwortet hat. Wer den Dialog wegklickt, ohne zu antworten — Esc in
 * Abschnitt 1 —, bekaeme ihn sonst beim naechsten Klick auf einen Diensttag
 * wieder. Das Merkmal in der Sitzung macht daraus „bis zur naechsten
 * Anmeldung", genau wie beim „Spaeter" des Erststarts.
 *
 * DAS MERKMAL SETZT DER BROWSER, NICHT DIESE ZEILE. Ich hatte es zuerst beim
 * AUSGEBEN gesetzt — „gezeigt ist gezeigt". Das war aus zwei Gruenden falsch:
 *
 *   Sachlich: Ein Seitenaufruf, der in einem Vorlade-Vorgang oder einem
 *   abgebrochenen Laden endet, haette die Frage fuer die ganze Sitzung
 *   verbraucht, ohne dass sie jemand gesehen haette.
 *
 *   Messbar: Der Bilderlauf oeffnet dieselbe Seite in acht Fensterbreiten.
 *   Mit dem Merkmal am Ausgeben haette genau EIN Bild den Dialog gezeigt und
 *   sieben nicht — und der Lauf haette „8 Bilder, 0 Ueberlauf" gemeldet.
 *
 * Gesetzt wird es von `api/rueckfrage.php`, und zwar bei JEDER Antwort
 * — auch bei `weggeklickt`, das `rueckfrage.js` beim Schliessen ohne Antwort
 * sendet.
 *
 * DAS IST KEINE LUECKE: Die Frist steht weiter auf faellig, die Frage kommt
 * beim naechsten Anmelden wieder, und sie geht nur weg, wenn sie beantwortet
 * oder dreimal geschoben wurde. */
$rueckfrageZeigen = $einstiegFaellig === 'konto';
$rueckfrageStand  = $rueckfrageZeigen ? einstieg_zustand($userId) : null;

/* ---- Betreiber-Rueckfrage zum Schluesselblatt -------
 *
 * Dieselbe Bauart, andere Frage: Sie haengt nicht am Konto, sondern an der
 * INSTALLATION (`app_state schluesselblatt_bestaetigt_am`), und sie steht
 * VOR der Konto-Rueckfrage — `einstieg_faellig()` gibt ohnehin nur eine
 * heraus. */
$blattZeigen = $einstiegFaellig === 'schluesselblatt';

/* Zeitlich ueberschneidende Diensttage. Der Fall:
 * Garmin und Handy gleichzeitig im Dienst legen ZWEI Diensttage an, weil
 * `day_refs` je Geraet geschluesselt ist. Es geht nichts verloren — es ist
 * alles doppelt, und ohne diesen Hinweis fiele das erst in der
 * Jahresstatistik auf.
 *
 * SERVERSEITIG UND NICHT UEBER api/day.php: Die Seite kennt den gewaehlten
 * Tag bereits, die Abfrage kostet einen Index-Zugriff, und der Hinweis steht
 * damit sofort da statt nach dem Nachladen. Der Papierkorb-Hinweis geht den
 * anderen Weg, weil er von einer Angabe abhaengt, die `dt_laden()` hier gar
 * nicht holt (`mitPapierkorb`); diese hier haengt an nichts dergleichen. */
$ueberlappungen = $selDay !== null ? dt_ueberlappungen($userId, $selDay) : [];

/* DIE ANFRAGE BEGINNT SCHON IM KOPF — wie in `einsatz.php`. */
ui_seite_start(['titel' => 'Tagesübersicht', 'karte' => true,
                'kopf' => $selDay !== null
                    ? '<script src="' . ui_e(ui_asset('assets/vorladen.js')) . '"'
                      . ' data-vorladen="api/day.php?d=' . $selDay . '"></script>'
                    : '']);
?>

<?php ui_geruest_start(['hilfe' => 'hilfe.php#4-1-tagesuebersicht', 'aktiv' => 'start', 'leiste' => 'diensttage', 'tag' => $selDay]); ?>
    <?php /* DER ERSTSTART STEHT GANZ OBEN — vor dem Geraetehinweis und vor
             der Tagesuebersicht. Wer gerade erst ein Konto hat, hat noch
             keine neuen Geraete und keine Diensttage; die Karte steht dann
             allein da, und das ist die Absicht. */ ?>
    <?php if ($erststartZeigen): require __DIR__ . '/erststart_karte.php'; endif; ?>
    <?php /* „GERÄTE NEU VERBINDEN“ (Backlog Nr. 568, E-KA-92, M-KA-04 B): Hat
             dieser Browser ein unlesbares Gerätebuch durch ein leeres ersetzt,
             steht hier der kurze Hinweis, bis die Geräteseite keinen
             Rückstand mehr sieht. Gefüllt vom Skript am Seitenende. */ ?>
    <div id="geraete-neu-verbinden" hidden></div>
    <?php if ($neueGeraete): ?>
      <?php /* Warnmeldung: Symbol, Text, Ausweg als Knopf IM
               Rahmen. Der Hinweis bleibt bestaetigbar — eine Warnung,
               die man nicht loswird, wird ueberlesen. */ ?>
      <div class="meldung meldung-warn" role="status">
        <?= ui_symbol('warnung', 'symbol-gross') ?>
        <p>
          <?= count($neueGeraete) === 1 ? 'Ein neues Gerät wurde' : count($neueGeraete) . ' neue Geräte wurden' ?>
          mit deinem Konto verbunden:
          <?php /* Die Geraeteart steht dabei: Der
                   Hinweis stellt die Frage „war ich das?", und „Uhr · Venu 3S"
                   beantwortet sie besser als die frei waehlbare Bezeichnung
                   allein — die lautet bei einer frischen Kopplung schlicht
                   „Uhr" oder „Handy". Meldet das Geraet nichts ueber sich,
                   bleibt es beim Namen; „Gerät unbekannt" waere hier eine
                   Beunruhigung ohne Inhalt. */ ?>
          <?php $teile = [];
                foreach ($neueGeraete as $g) {
                    $name = (string)($g['label'] ?? '') !== ''
                          ? (string)$g['label'] : (string)$g['device_id'];
                    $was  = ($g['geraet_modell'] ?? $g['geraet_teil']) ?? null;
                    $teile[] = $name
                             . ($was !== null ? ' · ' . $was : '')
                             . ' (' . datum_zeit_text($g['created_at']) . ')';
                }
                echo e(implode(', ', $teile)); ?>.
          Warst du das nicht, entferne
          <?= count($neueGeraete) === 1 ? 'das Gerät' : 'die Geräte' ?> unter
          <a href="einstellungen.php?t=geraete">Einstellungen → Geräte</a>.
        </p>
        <div class="meldung-aktion">
          <form method="post" action="index.php">
            <?= csrf_field() ?><input type="hidden" name="action" value="geraete_ok">
            <?= ui_knopf(['text' => 'Verstanden, das war ich', 'art' => 'neutral']) ?>
          </form>
        </div>
      </div>
    <?php endif; ?>
    <?php if ($ueberlappungen): ?>
      <?php /* Ein HINWEIS, keine Automatik. Die beiden Tage
               bleiben stehen — sie sind zwei vollstaendige Aufzeichnungen,
               und ein stiller Automatismus muesste raten, welche gilt.

               NICHT BESTAETIGBAR, anders als der Geraete-Hinweis darueber.
               Der Unterschied ist kein Versehen: Jener beschreibt ein
               EREIGNIS („ein Gerät kam dazu"), das vorbei ist, sobald man es
               zur Kenntnis genommen hat. Dieser beschreibt einen ZUSTAND, der
               weiterbesteht — er endet von selbst, sobald die Tage
               zusammengefuehrt sind oder einer im Papierkorb liegt. Ein
               Bestaetigen brauchte eine Merkspalte je Tagespaar, also
               Datenmodell fuer einen Hinweis.

               Ton „warn", nicht „fehler": Es ist nichts kaputt, und es geht
               nichts verloren. Es ist nur alles doppelt. */ ?>
      <div class="meldung meldung-warn" role="status">
        <?= ui_symbol('warnung', 'symbol-gross') ?>
        <p>
          <?php if (count($ueberlappungen) === 1): ?>
            Dieser Diensttag <strong>überschneidet sich zeitlich mit einem
            zweiten</strong>.
            Das entsteht, wenn zwei Geräte denselben Dienst aufzeichnen: Beide
            legen einen eigenen Diensttag an, und dann steht alles doppelt —
            derselbe Einsatz zweimal, dieselben GPS-Daten zweimal.
          <?php else: ?>
            Dieser Diensttag überschneidet sich zeitlich mit
            <strong><?= count($ueberlappungen) ?> weiteren</strong>. Das
            entsteht, wenn mehrere Geräte denselben Dienst aufzeichnen: Jedes
            legt einen eigenen Diensttag an, und dann steht alles mehrfach.
          <?php endif; ?>
        </p>
        <p>
          <?php /* DIE TAGE STEHEN ALS FLIESSTEXT, nicht als Liste — wie beim
                   Geraete-Hinweis darueber, der seine Geraete genauso
                   aufzaehlt. Eine <ul> haette hier eine eigene Klasse
                   gebraucht, und die gaebe es im Stylesheet nicht: Was
                   entstuende, waere ein ungestalteter Kasten ohne jede
                   Fehlermeldung — genau der Fall, den ui_meldung_markup() in
                   seinem Kopf beschreibt.

                   Rettungsmittel und Standort stehen dabei, weil sie die
                   Frage beantworten, die als Naechstes kommt: WELCHES Geraet
                   war das? Beide sind eingefrorene Angaben am Tag und kosten
                   keine zusaetzliche Abfrage. */ ?>
          <?php foreach ($ueberlappungen as $i => $u): ?>
            <?= $i > 0 ? ' · ' : '' ?>
            <a href="index.php?d=<?= (int)$u['id'] ?>"><?= e(dt_lesbar($u, true)) ?></a><?php
              /* WAS DEN TAG UNTERSCHEIDBAR MACHT, in dieser Reihenfolge:
                 Rettungsmittel und Standort, wenn es sie gibt — sonst die
                 Zahl der Einsätze und Ruhesegmente. Ohne das zweite standen
                 zwei Tage aus demselben Dienst wortgleich da (im Bilderlauf
                 gesehen): dieselbe Zeit, keine Zuordnung, kein Unterschied.
                 Ein frisch gekoppeltes Gerät hat weder Rettungsmittel noch
                 Standort — also gerade im Auslöserfall. */
              $ort = array_filter([(string)($u['vehicle_name'] ?? ''),
                                   (string)($u['base_name'] ?? '')]);
              if ($ort) { echo ' (' . e(implode(' · ', $ort)) . ')'; }
              ?>, <?= e(dt_dauer_lesbar((int)$u['minuten'])) ?> Überschneidung, <?php
              $e = (int)$u['einsaetze']; $s = (int)$u['segmente'];
              echo e($e . ($e === 1 ? ' Einsatz' : ' Einsätze') . ' · '
                     . $s . ($s === 1 ? ' Ruhesegment' : ' Ruhesegmente'));
              if ($u['laeuft']) { echo ', läuft noch'; } ?>.
          <?php endforeach; ?>
        </p>
        <div class="meldung-aktion">
          <?php /* DER AUSWEG STEHT IM RAHMEN. Er fuehrt auf die
                   Seite, auf der ein MENSCH entscheidet — sie zeigt eine
                   Vorschau und fuehrt den Vorgang erst nach Bestaetigung aus
                   (nicht umkehrbar). Von hier geht also kein Klick
                   unmittelbar in eine Zusammenfuehrung. */ ?>
          <?php /* `?d=` UND NICHT `?ziel=`. Die Zielseite
                   liest `$_GET['d']` — wie die beiden anderen Wege dorthin
                   (Aktionsmenue oben und `daymergelink` in `loadDay()`). Mit
                   `?ziel=` blieb `$zielId` auf 0, `dt_laden()` lieferte null,
                   und die Seite endete in `ui_abbruch()` mit 404: genau der
                   Fall, fuer den diese Warnung gebaut ist, fuehrte auf eine
                   Fehlerseite. Der geoeffnete Tag ist der ZIELtag — das ist
                   die Zusage der Seite, und `$selDay` ist er. */ ?>
          <?= ui_knopf(['text' => 'Diensttage zusammenführen', 'art' => 'neutral',
                        'href' => 'diensttag_zusammenfuehren.php?d=' . (int)$selDay]) ?>
        </div>
      </div>
    <?php endif; ?>
    <?php /* TITELZEILE: kein Rueckweg (das hier IST die
             Startseite), Titel „Samstag, 22.08.2026" — mobil kurz „Sa" —,
             Unterzeile Rettungsmittel · Standort, rechts das Aktionsmenue:
             mobil „⋯" und ein Blatt von unten, am Desktop
             „Aktionen" als Aufklappmenue. Der Anlegen-Weg steht als erste
             Zeile auch dort; „Tag loeschen" ist rot und abgesetzt.

             Titel und Unterzeile fuellt loadDay() — die Seite kennt ihren
             Tag erst aus api/day.php. Das Menue bleibt verborgen, solange
             kein Tag gewaehlt ist: Beide Eintraege brauchen einen. */ ?>
    <div class="titelzeile">
      <div class="titelzeile-haupt">
        <div class="titelzeile-text">
          <h1 id="daytitle">–</h1>
        </div>
        <div class="titelzeile-aktionen" id="dayaktionen" <?= $selDay ? '' : 'hidden' ?>>
          <?= ui_aktionen(['titel' => 'Diensttag', 'id' => 'dayblatt', 'eintraege' => [
            ['text' => 'Einsatz nachtragen', 'symbol' => 'plus', 'anlegen' => true,
             'href' => 'einsatz_form.php', 'attr' => 'id="addmission-menu"'],
            /* DER WEG ZUM SCHNITT (E-OF-05, Konzept OF, OF-07). Bis Web 24
             * stand die Segmentliste als eigene Karte „Ruhesegmente" immer
             * unter der Einsatzliste — an jedem Tag, auch an dem, an dem
             * nichts zu schneiden war. Jetzt ist sie ein Weg aus dem Menue:
             * Der Eintrag blendet DIESELBE Karte ein (`#ruheliste`, gebaut von
             * `assets/schneiden.js`) und rollt zu ihr; ist es genau ein
             * Segment mit Punkten, klappt er dessen Schneide-Bereich gleich
             * auf. Neben „Einsatz nachtragen", weil beide einen Einsatz
             * anlegen. Verborgen, solange der Tag kein Segment hat —
             * `loadDay()` entscheidet das, wie die Karte es vorher tat. */
            ['text' => 'Einsatz aus GPS-Daten ausschneiden', 'symbol' => 'karte',
             'href' => '#ruheliste', 'attr' => 'id="dayschneiden" hidden'],
            ['text' => 'Diensttag-Daten bearbeiten', 'symbol' => 'stift',
             'href' => '#tagdaten', 'attr' => 'data-tagdaten-bearbeiten'],
            ['text' => 'Datum ändern', 'symbol' => 'kalender',
             'href' => 'diensttag_datum.php?d=' . (int)$selDay, 'attr' => 'id="daydatelink"'],
            ['text' => 'Anderen Diensttag aufnehmen', 'symbol' => 'ordner-plus',
             'href' => 'diensttag_zusammenfuehren.php?d=' . (int)$selDay, 'attr' => 'id="daymergelink"'],
            /* SPUREN DES TAGES. Der Weg zu den GPX-Dateien fuehrt
             * ueber eine eigene Seite und nicht ueber je einen Knopf an der
             * Linie: Ruhesegmente haben in der Tagesansicht keine Zeile und
             * kein Popup, ein Knopf haette dort nirgendwo hingekonnt. Das
             * Zeichen ist seit OF-07 `herunterladen` (E-OF-11); bis dahin
             * stand hier `karte`, weil es keines gab. */
            ['text' => 'GPS-Daten als GPX', 'symbol' => 'herunterladen',
             'href' => 'tag_spuren.php?d=' . (int)$selDay, 'attr' => 'id="dayspurenlink"'],
            /* GPX HEREIN. Es steht neben „GPS-Daten als GPX" —
             * hinaus und herein sind dieselbe Sache in zwei Richtungen, und
             * wer den einen Weg sucht, sucht dort auch den anderen. Kein
             * Verweis, sondern ein Knopf: Der Import ist ein Dialog auf
             * dieser Seite (zwei Angaben, eine Handlung, Design.md 9.11) und
             * kein Seitenwechsel. Zeichen `hochladen`, das Gegenstueck zum
             * Abruf (E-OF-11, seit OF-07; bis dahin `karte` wie dort). */
            ['text' => 'GPX importieren', 'symbol' => 'hochladen',
             'href' => '#', 'attr' => 'id="daygpximport"'],
            ['text' => 'Tag löschen', 'symbol' => 'korb', 'gefahr' => true,
             'href' => 'diensttag_loeschen.php?d=' . (int)$selDay, 'attr' => 'id="daydellink"'],
          ]]) ?>
          <?php /* DIE HAUPTAKTION DER SEITE (E-MA-27, Mockup MA-02): rechts
                   neben „Aktionen", Orange. Der Eintrag im Menue und „+
                   Nachtragen" an der Einsatzkarte bleiben — das Menue ist der
                   vollstaendige Katalog, der Link steht dort, wo man die Liste
                   liest. Die Adresse setzt loadDay() wie bei den anderen. */ ?>
          <?= ui_knopf(['text' => 'Einsatz nachtragen', 'art' => 'haupt', 'symbol' => 'plus',
                        'href' => 'einsatz_form.php', 'attr' => ' id="addmission-haupt"']) ?>
        </div>
      </div>
      <p class="titelzeile-unter" id="dayunter" hidden></p>
    </div>
    <div class="meldung meldung-fehler" id="loaderrorbox" role="alert" hidden>
      <?= ui_symbol('warnung', 'symbol-gross') ?><p id="loaderror"></p>
    </div>
    <div class="tag-raster">
    <?php /* DIENSTTAG-DATEN ALS KARTE MIT LESEZUSTAND.
             Kein <details>-Aufklapper, dessen summary die eingefrorenen
             Namen UND die Notizen als gesperrte Versalzeile truege, sondern
             eine Karte, die LIEST — Standort, Rettungsmittel, Besatzung, Notizen; am Desktop
             zweispaltig, mobil ohne Standort und Rettungsmittel (die stehen
             dort schon in der Unterzeile des Titels). „Bearbeiten" klappt
             das Formular in der Karte auf, mitsamt Dirty-Tracking. */ ?>
    <section class="karte karte-daten" id="tagdaten">
      <div class="karte-kopf">
        <h2 class="karte-titel">Diensttag-Daten</h2>
        <a class="karte-aktion karte-aktion-blau" href="#tagdaten"
           id="tagdatenknopf" data-tagdaten-bearbeiten aria-expanded="false">
          <?= ui_symbol('stift') ?><span>Bearbeiten</span>
        </a>
      </div>
      <div class="karte-inhalt">
        <?php /* EIN <dl>, KEIN <div>: Die Felder sind dt/dd-Paare, und ohne
                 umgebende Liste sind sie fuer einen Screenreader keine
                 Paare (axe `dlitem`, F-MA-22). Auch der Leerzustand ist ein
                 Paar, damit die Liste gueltig bleibt. */ ?>
        <dl class="tag-lese" id="taglese"></dl>
        <form id="dayform" class="tag-form" hidden data-dirty-track data-submit-on-ctrl-enter>
        <label id="basefeld">Standort
          <select name="base_id" id="basesel">
            <option value="">–</option>
            <?php foreach ($SD_BASES as $b): ?>
              <option value="<?= (int)$b['id'] ?>"><?= e($b['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Rettungsmittel
          <?php /* Das Rettungsmittel entscheidet über Art, Rollen und Felder
                   (Abschnitt 3.2). Die Liste nennt deshalb den Standort mit:
                   Zwei Standorte können ein gleichnamiges NEF führen, und die
                   Auswahl muss ohne Nachdenken eindeutig sein. */ ?>
          <select name="vehicle_id" id="vehsel">
            <option value="">–</option>
            <?php foreach ($SD_VEHICLES as $v):
                  $sym = dt_art_symbol((string)$v['kind']); ?>
              <option value="<?= (int)$v['id'] ?>"
                      data-base="<?= (int)($v['base_id'] ?? 0) ?>"
                      data-kind="<?= e((string)$v['kind']) ?>">
                <?= e($v['name']) ?><?php
                  echo $v['base_name'] !== null ? ' · ' . e((string)$v['base_name']) : ''; ?></option>
            <?php endforeach; ?>
            <?php /* DER LETZTE EINTRAG IST KEIN STAMMDATENSATZ. Er klappt
                     die drei Felder darunter auf und
                     speichert NUR am Tag: Wer einmal auf einem fremden
                     Fahrzeug Dienst tut, soll dafür keinen Stammdatensatz
                     anlegen müssen, den er danach nie wieder braucht. Steht
                     ganz unten, weil er die Ausnahme ist. */ ?>
            <option value="adhoc">Anderes Rettungsmittel …</option>
          </select>
        </label>
        <?php /* EINE EBENE TIEFER ALS DIE AUSWAHL: derselbe
                 Baustein, mit dem abhängige Felder unter einem Schalter
                 aufklappen (`.schalter-abhaengig`) — eingerückt
                 hinter einem Randstrich in `--linie-stark`. Die Felder gehören zur
                 Auswahl darüber und stehen deshalb nicht auf gleicher Höhe
                 mit ihr. */ ?>
        <div class="schalter-abhaengig" id="adhocfelder" hidden>
          <label>Bezeichnung
            <input type="text" name="adhoc_name" id="adhoc-name" maxlength="64"
                   autocomplete="off" placeholder="z. B. RTW Aushilfe 12/1"></label>
          <label>Typ
            <select name="adhoc_typ" id="adhoc-typ">
              <?php foreach (VEHICLE_TYPEN as $tk => $tr): ?>
                <option value="<?= e($tk) ?>"><?= e($tr['label']) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <div class="vehkind" id="adhoc-kind">
            <span class="feld-label">Betriebsart
              <span class="feld-klein-inline" data-adhoc-fest hidden>bei diesem Typ fest</span></span>
            <label><input type="radio" name="adhoc_kind" value="air" class="vehkind-radio">
              luftgebunden</label>
            <label><input type="radio" name="adhoc_kind" value="ground" class="vehkind-radio">
              bodengebunden</label>
          </div>
          <?php /* STANDORT: AUSWAHL ODER FREITEXT. Ein Treffer aus
                   der Vorschlagsliste übernimmt den Standort samt Koordinate
                   (die verborgene Kennung daneben); wer etwas anderes tippt,
                   behält den Text — dann friert der Tag den Namen ein und
                   keine Koordinate. */ ?>
          <label class="feld-vorschlag" id="adhoc-basefeld">Standort
            <input type="text" name="adhoc_base_name" id="adhoc-base" maxlength="120"
                   autocomplete="off" placeholder="Auswahl oder freier Text">
            <input type="hidden" name="adhoc_base_id" id="adhoc-base-id" value=""></label>
          <?php /* EIN SATZ (Design.md 6, OF-07): Er traegt jetzt auch, was
                   bis Web 24 der Hinweis unter den Besatzungsfeldern sagte —
                   die Rollen folgen der Betriebsart. Beide zusammen waren am
                   Ad-hoc-Tag drei Saetze in einer Karte. */ ?>
          <p class="feld-hinweis">Gilt nur an diesem Diensttag, ohne
            Stammdatensatz; die Besatzungsrollen folgen der gewählten
            Betriebsart.</p>
        </div>
        <?php /* Die Besatzungsfelder entstehen im Browser aus dem EINGEFRORENEN
                 Rollensatz des Diensttags (`day_crew`), den api/day.php
                 mitliefert — nicht aus einer festen Liste von fünf Flugrollen.
                 Ein bodengebundener Dienst zeigt damit Fahrer, Praktikant und
                 Sonstige, ein neutraler keine. */ ?>
        <div id="crewfields"></div>
        <p class="feld-hinweis" id="crewhint" hidden></p>
        <p class="feld-hinweis" id="sd-hint" <?= ($SD_VEHICLES || $SD_BASES) ? 'hidden' : '' ?>>
          Noch keine Standorte hinterlegt — unter
          <a href="einstellungen.php?t=standorte">Einstellungen → Standorte</a> anlegen.</p>
        <?php /* DIE KLEINZEILE AUCH HIER. Die
                 Notizen des DIENSTTAGS bleiben Klartext — sie sind
                 Betriebsnotizen, nicht Patientendaten (Antwort 1 vom
                 06.09.2026). Damit stehen im Formular des Diensttags und im
                 Formular des Einsatzes zwei Felder mit derselben Beschriftung
                 „Notizen" und entgegengesetzter Behandlung: Das eine traegt das
                 Schloss, dieses die Kleinzeile. Ohne sie waere der Unterschied
                 nicht zu sehen — und genau dann schreibt jemand hier hinein,
                 was er dort haette schreiben sollen. Der Satz steht wortgleich
                 im Katalog (mission_fields.php); er ist hier ausgeschrieben,
                 weil dieses Feld kein Katalogfeld ist. */ ?>
        <label>Notizen <span class="feld-klein-inline">Klartext — keine Patientendaten</span>
          <textarea name="notes" rows="3" maxlength="2000"></textarea></label>
        <div class="tag-form-fuss">
          <?= ui_knopf(['text' => 'Speichern', 'art' => 'primaer']) ?>
          <span id="savestate" class="feld-klein-inline" role="status"></span>
        </div>
      </form>
      </div>
    </section>
    <?php /* Rueckmeldung nach dem Zusammenfuehren. Sie gehoert hierher und
             nicht auf die Zwischenseite: Die ist nach dem Vorgang
             verschwunden, und die Bestaetigung soll an dem Tag stehen, der
             jetzt alles traegt. Vollzug = blau mit Haken. */ ?>
    <?php if (($_GET['aufgenommen'] ?? '') === '1' && $selDay): ?>
      <?= ui_meldung_markup('ok', 'Einsätze, Ruhesegmente und Uhr-Kennungen hängen '
            . 'jetzt an diesem Tag; der aufgenommene ist verschwunden.',
            'Die beiden Diensttage sind zusammengeführt.') ?>
    <?php endif; ?>
    <?php if (($_GET['umdatiert'] ?? '') === '1' && $selDay): ?>
      <?= ui_meldung_markup('ok', 'Alle Zeitstempel sind mitgewandert; die '
            . 'Uhrzeiten stehen unverändert da.', 'Der Diensttag ist umdatiert.') ?>
    <?php endif; ?>

    <?php /* Die Karte. Mobil 160 px ueber der Liste, ab 720 px 220, ab 1200
             300; ab 1600 rueckt sie in die rechte Spalte des Rasters und
             laeuft von der Hoehe der Diensttag-Daten bis unter die Tabelle
             (Anlage G).
             ES GIBT EINEN DRITTEN ZUSTAND:
             Der Knopf unter „Vollbild" macht sie hoeher — und ab 1600 px, wo
             sie ohnehin hoch ist, stattdessen breit; dann faellt das Raster
             auf eine Spalte und die Karte steht wieder zwischen Daten und
             Liste. Die Klasse `.geo-gross` traegt beides, das Stylesheet
             entscheidet je Breite (Abschnitt 30). */ ?>
    <div class="geo-spalte"><div id="map" class="geo"><?= ui_ladeplatz('GPS-Daten des Tages werden geladen …', ['attr' => ' id="spuren-lade"']) ?></div></div>

    <section class="karte karte-einsaetze" id="einsatzliste">
      <div class="karte-kopf">
        <h2 class="karte-titel">Einsätze</h2>
        <span class="karte-zahl" id="mzahl"></span>
        <?php /* Sortieren mobil: Die Kachel hat keine Spaltenkoepfe — der
                 leise Link oeffnet das Blatt mit den Spalten. Er
                 ist bewusst KEINE zweite Kopfaktion: Die eine Handlung der
                 Karte bleibt „+ Nachtragen". */ ?>
        <?php /* Der Name am Knopf selbst: Den <title> im Symbol nimmt
                 WebKit nicht als Namen des Knopfs (axe `button-name`, nur
                 dort gemeldet, F-MA-22). */ ?>
        <button type="button" class="karte-sortieren nur-unter-720" aria-label="Sortieren"
                data-blatt="sortblatt" aria-expanded="false" aria-controls="sortblatt">
          <?= ui_symbol('sortieren') ?>
        </button>
        <a class="karte-aktion karte-aktion-anlegen" id="addmission" href="einsatz_form.php">
          <?= ui_symbol('plus') ?><span>Nachtragen</span>
        </a>
      </div>
      <div class="karte-inhalt">
        <?php /* Sperrhinweis als Meldung mit Schloss und „Entsperren".
                 Der Knopf steht IN der Meldung, mittig rechts. */ ?>
        <div class="meldung meldung-info" id="lockbanner" role="status" hidden>
          <?= ui_symbol('schloss', 'symbol-gross') ?>
          <p>Geschützte Angaben sind gesperrt — Einsatzort, Alter und Diagnose
             bleiben verborgen, bis die Verschlüsselung entsperrt ist.</p>
          <div class="meldung-aktion">
            <?= ui_knopf(['text' => 'Entsperren', 'art' => 'neutral',
                          'typ' => 'button', 'attr' => ' id="unlockbtn"']) ?>
          </div>
        </div>

        <?php /* Ab 720 px die Tabelle im eigenen Scrollbehaelter; darunter
                 die dreizeilige Kachel. Beide entstehen aus
                 demselben Zeilenbestand in renderMissionTable(). */ ?>
        <div class="tabelle-scroll nur-ab-720">
          <?php /* Kopf UND Zeilen entstehen im Browser, aus
                   assets/missiontable.js. Hier stand ein
                   handgeschriebener <thead> mit sieben festen Spalten und
                   einer Schleife ueber den Feldkatalog — eine zweite
                   Spaltenliste neben der des Moduls, das Suche und
                   Zeitraumuebersicht schon bediente. Beide Tabellen tun es
                   jetzt gleich: leerer Kopf, leerer Rumpf, das Modul
                   fuellt. */ ?>
          <table class="tabelle" id="missions">
            <thead></thead>
            <tbody></tbody>
          </table>
        </div>
        <div class="kachelliste nur-unter-720" id="missionskacheln"></div>
        <p id="empty" class="feld-hinweis" hidden>Für diesen Tag sind keine Einsätze dokumentiert.</p>
      </div>
    </section>
    </div><?php /* .tag-raster */ ?>

    <?php /* ---- Ruhesegmente ---------------------------
             Die Segmente sind nicht nur eine graue Linie auf der
             Karte. Sie sind der Ort, an dem
             die Spur eines vergessenen Einsatzes liegt — wer waehrend des
             Einsatzes keinen Knopf gedrueckt hat, findet sie hier und
             nirgends sonst.
             Die Zeilen baut `assets/schneiden.js` (`zeichnen()`).

             KEINE STAENDIGE KACHEL MEHR (E-OF-05, OF-07). Die Karte steht
             nur noch auf Abruf da: Der Eintrag „Einsatz aus GPS-Daten
             ausschneiden" im Aktionsmenue blendet sie ein (`schneidenAuf()`
             unten), ebenso die Adresse `index.php?d=…#ruheliste` und eine
             Rueckmeldung des Schnitts oder des GPX-Imports, die in ihr
             steht. `schneiden.js` setzt `hidden` nach jedem Laden aus der
             Zahl der Segmente; `loadDay()` nimmt das danach zurueck, solange
             niemand den Weg gewaehlt hat. */ ?>
    <section class="karte" id="ruheliste" hidden>
      <div class="karte-kopf">
        <h2 class="karte-titel">Ruhesegmente</h2>
        <span class="karte-zahl" id="rzahl"></span>
      </div>
      <div class="karte-inhalt">
        <p class="feld-hinweis">Wurde während eines Einsatzes kein Knopf
           gedrückt, schneide ihn hier aus der Aufzeichnung zwischen den
           Einsätzen heraus.</p>
        <div id="ruhezeilen"></div>
      </div>
    </section>

    <?php /* Das Sortierblatt: dieselben Spalten wie der
             Tabellenkopf, mobil als Blatt von unten. Die Eintraege baut
             renderMissionTable() aus den Koepfen — eine zweite Spaltenliste
             gaebe es sonst hier. */ ?>
    <?php /* ---- GPX-Import ---------------------------------------
             Ein Dialog und keine Seite: zwei Angaben (Datei, Ziel), eine
             Handlung — die Aufstellungs-Regel aus Design.md 9.11 greift
             nicht. Nach dem Import steht man wieder in der Tagesansicht, wo
             das neue Segment bzw. der Einsatz an seiner Stelle liegt. */ ?>
    <dialog class="dialog" id="gpxdialog" aria-labelledby="gpx-titel">
      <div class="dialog-kopf"><h2 id="gpx-titel">GPX importieren</h2></div>
      <div class="dialog-inhalt">
        <p id="gpx-tagsatz"></p>
        <div class="feld">
          <label class="feld-label" for="gpx-datei">GPX-Datei</label>
          <input class="feld-eingabe" type="file" id="gpx-datei" accept=".gpx,application/gpx+xml">
          <p class="feld-klein">GPX mit Zeitstempeln je Punkt. Eine Datei ohne
             Zeiten wird abgelehnt — ohne sie gibt es keine Reihenfolge und
             kein Schneiden.</p>
        </div>
        <div class="feld">
          <span class="feld-label">Übernehmen als</span>
          <div class="wahlliste" role="radiogroup" aria-label="Übernehmen als">
            <input type="radio" class="wahl-box" id="gpx-ruhe" name="gpx-ziel" value="ruhe" checked>
            <label class="wahl-zeile" for="gpx-ruhe">
              <span class="wahl-punkt" aria-hidden="true"></span>
              <span class="wahl-text">Ruhesegment</span>
              <span class="wahl-zusatz">die ganze Aufzeichnung; Einsätze danach herausschneiden</span>
            </label>
            <input type="radio" class="wahl-box" id="gpx-einsatz" name="gpx-ziel" value="einsatz">
            <label class="wahl-zeile" for="gpx-einsatz">
              <span class="wahl-punkt" aria-hidden="true"></span>
              <span class="wahl-text">Einsatz</span>
              <span class="wahl-zusatz">die Datei ist genau ein Einsatz; Phasenzeiten danach im Einsatz</span>
            </label>
          </div>
        </div>
        <div class="meldung meldung-fehler" id="gpx-fehler" role="alert" hidden>
          <?= ui_symbol('warnung', 'symbol-gross') ?><p></p>
        </div>
      </div>
      <div class="dialog-fuss">
        <button class="knopf knopf-leise" type="button" id="gpx-abbrechen">
          <span>Abbrechen</span></button>
        <button class="knopf knopf-primaer" type="button" id="gpx-los" disabled>
          <span>Importieren</span></button>
      </div>
    </dialog>

    <div class="blatt" id="sortblatt" hidden>
      <div class="blatt-griff" aria-hidden="true"></div>
      <h2 class="blatt-titel">Sortieren</h2>
      <div class="blatt-liste" id="sortliste"></div>
      <button type="button" class="knopf knopf-leise blatt-abbrechen" data-blatt-zu>
        <span>Abbrechen</span></button>
    </div>

<?php if ($rueckfrageZeigen): require __DIR__ . '/rueckfrage_dialog.php'; endif; ?>
<?php if ($blattZeigen):      require __DIR__ . '/blatt_dialog.php';      endif; ?>

<?php ui_geruest_ende(); ?>
<?php /* `keycheck` NUR FUER DEN DIALOG: `PAT_KEY_CHECK` ist die Wache der
         Schluesselerneuerung (siehe `assets/schluessel.js`). Ohne sie
         verweigert die Komponente den Dienst — das ist gewollt, aber auf
         dieser Seite dann eine Verweigerung ohne Grund. Auf allen anderen
         Aufrufen bleibt die Konstante weg; sie wird nicht gebraucht. */ ?>
<?php ui_krypto_bootstrap(['csrf' => true, 'keycheck' => $rueckfrageZeigen]); ?>
<script src="<?= asset('assets/ortsdaten.js') ?>"></script>
<script src="<?= asset('assets/wartungslauf.js') ?>"></script>
<?php /* Nach dem Umdatieren eines Diensttags den Versatz ins Standbuch
         (06e, F-KA-129) — nur mit dem Merker dieses Tabs. */ ?>
<script src="<?= asset('assets/umdatieren.js') ?>"></script>
<script<?= kopf_nonce_attr() ?>>
/* Nr. 568: der Merker aus `EdStandbuch.buchReparieren()` — nur dieser Browser
 * weiß, dass er ein leeres Gerätebuch angelegt hat. Still: ohne Schlüssel
 * keine Meldung. */
(async () => {
  const platz = document.getElementById('geraete-neu-verbinden');
  if (!platz || typeof EdStandbuch === 'undefined' || typeof PAT_WRAP === 'undefined') { return; }
  try {
    const ck = await EdKeyGuard.contentKey(PAT_WRAP);
    if (!ck || !(await EdStandbuch.neuVerbinden(ck))) { return; }
    platz.innerHTML = EdHtml.meldung('warn', 'Uhr und Handy müssen einmal neu gekoppelt werden.',
      { auftakt: 'Geräte neu verbinden.',
        knopf: '<a class="knopf knopf-primaer" href="einstellungen.php?t=geraete"><span>Zu den Geräten</span></a>' });
    platz.hidden = false;
  } catch (e) { /* still */ }
})();
</script>
<script src="<?= asset('assets/gpx.js') ?>"></script>
<?php /* Steht `vorladen.js` schon im Kopf (ein Tag ist gewaehlt), braucht
         der Rumpf es nicht ein zweites Mal. */ ?>
<?php if ($selDay === null): ?>
<script src="<?= asset('assets/vorladen.js') ?>"></script>
<?php endif; ?>
<?php if ($blattZeigen): ?>
<?php /* Die Betreiber-Rueckfrage rechnet NICHT — sie holt Positionen und
         schickt vier Gruppen. Deshalb kein `schluessel.js` daneben. */ ?>
<script src="<?= asset('assets/schluesselblatt.js') ?>"></script>
<?php endif; ?>
<?php if ($rueckfrageZeigen): ?>
<?php /* NACH ui_krypto_bootstrap(): `schluessel.js` benutzt `EdCrypto`, und
         `rueckfrage.js` benutzt `EdSchluessel` — beide beim Laden noch nicht,
         aber beim ersten Klick, und die Reihenfolge hier ist die
         nachvollziehbare. */ ?>
<script src="<?= asset('assets/schluessel.js') ?>"></script>
<script src="<?= asset('assets/rueckfrage.js') ?>"></script>
<?php /* Das Notfallblatt der Rückfrage: Übergabe von Fenster zu Fenster (KA-02). */ ?>
<script src="<?= asset('assets/blatt-uebergabe.js') ?>"></script>
<?php endif; ?>
<?php /* Die eine Vorschlagsliste. Sie steht an den
         Besatzungsfeldern des Diensttags statt der nativen <datalist>, die auf
         dem Handy oft gar nichts zeigt. Sie braucht EdHtml.escape;
         html.js steht im Kopf jeder Seite. */ ?>
<script src="<?= asset('assets/vorschlagsliste.js') ?>"></script>
<script src="<?= asset('assets/patient.js') ?>"></script>
<?php /* Vorspann der Einsatztabelle (Artsymbole, Typsymbole,
         Katalogspalten) — dieselbe Stelle wie in suche.php und
         zeitraum.php. */
      ui_tabellen_bootstrap(); ?>
<?php /* missiontable.js liefert die gemeinsamen Bausteine der drei
         Einsatztabellen. Sie liest EdHtml schon beim Laden — html.js steht
         dafuer im Kopf. */ ?>
<script src="<?= asset('assets/missiontable.js') ?>"></script>
<script src="<?= asset('assets/forms.js') ?>"></script>
<script src="<?= asset('assets/vendor/leaflet/leaflet.js') ?>"></script>
<script src="<?= asset('assets/map_fullscreen.js') ?>"></script>
<script src="<?= asset('assets/map_layers.js') ?>"></script>
<script src="<?= asset('assets/geo.js') ?>"></script>
<script src="<?= asset('assets/luftlinie.js') ?>"></script>
<?php /* Der Schnitt. Er liest EdHtml (html.js, im Kopf) und steht
         VOR dem Block unten, der `EdSchnitt.starten()` ruft. `zeitfeld.js`
         ruestet die Felder des Schneide-Bereichs nach — es beobachtet das
         Dokument und erfasst auch spaeter erzeugte Felder, die erzeugende
         Stelle muss davon nichts wissen. */ ?>
<script src="<?= asset('assets/schneiden.js') ?>"></script>
<script src="<?= asset('assets/zeitfeld.js') ?>"></script>
<script<?= kopf_nonce_attr() ?>>
const SEL_DAY_ID = <?= json_js($selDay) ?>;
const DEF_VEHICLE = <?= (int)($SD_DEFAULTS['vehicle_id'] ?? 0) ?>;
/* Für „Anderes Rettungsmittel" (S9/AP6, E-S9-10): die Typregeln aus
   `VEHICLE_TYPEN` — dieselbe Quelle wie im Stammdatendialog, keine zweite
   abgetippte Aufzählung — und die Standorte für die Vorschlagsliste. */
const TYP_REGELN = <?= json_js(VEHICLE_TYPEN) ?>;
const BASIS_LISTE = <?= json_js(array_map(
    static fn(array $b): array => ['id' => (int)$b['id'], 'name' => (string)$b['name']],
    $SD_BASES)) ?>;
const DEF_BASE = <?= (int)($SD_DEFAULTS['base_id'] ?? 0) ?>;
/* Die Spurfarben kommen aus den Token (--spur-1..8, EdGeo.spurFarbe) — hier
   stand eine COLORS-Liste mit fuenf markenfremden Werten (F-P3-H). */
let currentDayId = null;
let currentDay = null;      // Datum des Diensttags, fuer die Altersberechnung
/* Standortkoordinate DIESES Diensttags, eingefroren (E8). Quelle des
   Abfahrtorts „Standort"; null, solange kein Standort zugeordnet oder keine
   Koordinate hinterlegt ist — dann entsteht für diese Regel keine Linie (A13i). */
let currentBase = null;

/* Die Karte entsteht ueber EdKarte.anlegen() (Schritt 15 AP8).
 *
 * `groesse: true` haengt den dritten Kartenknopf an. Den gibt es NUR hier
 * (Backlog Nr. 45): Diese Seite ist die einzige mit einer Liste unter der
 * Karte, die vom Hoeherwerden etwas hat. Einsatzansicht, Spurenseite und
 * Zeitraumuebersicht bekommen ihn ausdruecklich nicht — deshalb ist die
 * Vorgabe des Schalters false.
 *
 * REIHENFOLGE GEAENDERT: Bis Schritt 15 kam setView() hier ZULETZT, nach den
 * drei Anbauten. Jetzt kommt es zuerst, wie auf den drei anderen Karten.
 * Der Grund steht in map_layers.js; kurz: eine Karte ohne festen Ausschnitt
 * gilt Leaflet als nicht bereit und rechnet Pin-Positionen nicht aus. */
const map = EdKarte.anlegen('map',
  { mitte: [48.5, 10.5], zoom: 7, groesse: true }); // Fallback, bis Daten da sind

let layerGroup = L.layerGroup().addTo(map);
const trackLines = [];
/* Die Marker kommen aus dem gemeinsamen Satz (assets/geo.js, E-P3-40) — hier
   stand ein Inline-SVG-Pin, wortgleich noch einmal in einsatz.php. */

let mapHasBounds = false;
function trackWeight(){
  // Duenne Linien: bei kleinem Massstab wirkten dicke Striche wie Balken.
  const z = map.getZoom();
  return z >= 14 ? 3 : z >= 10 ? 4 : 5;
}
map.on('zoomend', () => {
  const w = trackWeight();
  trackLines.forEach(l => l.setStyle({ weight: w }));
});

let dayMissions = [];
let dayRest = [];

/* ---- DER SCHNEIDE-BEREICH AUF ABRUF (E-OF-05, OF-07) ------------------
 *
 * Die Karte „Ruhesegmente" steht nicht mehr an jedem Tag da. Offen ist sie
 * fuer den Tag in `schneidenTag`; wechselt der Tag, ist sie wieder zu.
 * `schneiden.js` bleibt unveraendert und setzt `hidden` nach jedem Laden
 * aus der Zahl der Segmente — `schneidenNachLaden()` laeuft danach und hat
 * das letzte Wort. WARUM NICHT IN schneiden.js: Die Datei baut Liste und
 * Bereich, und beides ist gleich geblieben; neu ist nur, WANN die Karte
 * sichtbar ist, und das entscheidet die Seite, die das Menue traegt. */
let schneidenTag = null;
let schneidenBeimLaden = location.hash === '#ruheliste';

function schneidenNachLaden(){
  if (schneidenTag !== currentDayId) { schneidenTag = null; }
  const hat = dayRest.length > 0;
  const eintrag = document.getElementById('dayschneiden');
  if (eintrag) { eintrag.hidden = !hat; }
  document.getElementById('ruheliste').hidden = !(hat && schneidenTag !== null);
  if (schneidenBeimLaden) { schneidenBeimLaden = false; schneidenAuf(); }
}

/* Einblenden, bei genau einem schneidbaren Segment dessen Bereich
   aufklappen, hinrollen. Der Klick auf den vorhandenen Knopf „Schneiden"
   ist Absicht: Er ist der eine Weg in den Bereich (Fokus, aria-expanded,
   „immer nur einer offen"), und hier entsteht kein zweiter. */
function schneidenAuf(aufklappen = true){
  const karte = document.getElementById('ruheliste');
  if (!currentDayId || !dayRest.length) { return; }
  schneidenTag = currentDayId;
  karte.hidden = false;
  const knoepfe = karte.querySelectorAll('.zeile-knoepfe [data-schnitt-auf]');
  if (aufklappen && knoepfe.length === 1
      && knoepfe[0].getAttribute('aria-expanded') !== 'true') {
    knoepfe[0].click();
  }
  karte.scrollIntoView({ block: 'start' });
}
/* ---- DIE TAGESTABELLE ENTSTEHT AUS DEM GEMEINSAMEN ERZEUGER ----------
 *
 * Schritt 15 AP9b (Backlog Nr. 57, E-ZE-01/-08). Hier standen bis dahin
 * eine eigene Zeilenerzeugung, eine eigene Sortierfunktion, ein eigener
 * Sortierpfeil und ein eigenes Sortierblatt -- alles ein zweites Mal
 * neben `assets/missiontable.js`, das Suche und Zeitraumuebersicht schon
 * seit Web 5.2.0 bedient. Der Kommentar an der Dauerspalte sagte es
 * ausdruecklich: „Dass es zwei Aufbauten fuer dieselbe Tabelle gibt, ist
 * der eigentliche Fund" (F-S3-A). Jetzt gibt es einen.
 *
 * DREI DINGE SEHEN DADURCH ANDERS AUS, und alle drei sind entschieden
 * (E-ZE-34, Nr. 57):
 *
 *   - Der Kopf heisst „Sekundär&shy;transport" mit weichem Trennzeichen
 *     statt „Sekundär<br>Transport" mit hartem Umbruch. „Sekundaertransport"
 *     ist EIN Wort; der harte Umbruch trennte es ohne Bindestrich.
 *   - Alter steht rechtsbuendig statt mittig -- wie in den beiden anderen
 *     Tabellen.
 *   - Die Haken stehen in der Reihenfolge Winde, Bergwacht,
 *     Sekundaertransport statt umgekehrt.
 *
 * WAS DAS MODUL DAFUER GELERNT HAT, steht dort und nicht hier: die Spalte
 * „Nr." (E-ZE-33), die chronologische Sortierung nach `start_sort`
 * (E-ZE-32), den Gleichstand nach der Einsatznummer und ein Sortierblatt,
 * das nach dem Umstellen auch neu zeichnet.
 *
 * `ohne` nennt die zwei Spalten, die diese Seite nicht fuehrt:
 *
 *   'fehl'  Den Fehleinsatz zeigt die Tagesuebersicht bewusst nicht -- er
 *           steht im Einsatz selbst und auf der Kachel (Handbuch 4.1).
 *   'day'   Das Datum steht im Seitentitel; eine Spalte, die in jeder Zeile
 *           denselben Tag wiederholt, ist die breiteste Auskunft ohne
 *           Inhalt.
 *
 * DASS 'day' HIER STEHT UND NICHT ALS `nurWenn` IM MODUL, ist eine
 * Korrektur aus dem Bildvergleich: „nur zeigen, wenn es mehrere Tage gibt"
 * nahm der ZEITRAUMUEBERSICHT die Spalte, sobald alle Treffer eines Monats
 * auf einen Tag fielen — waehrend sie weiter nach ihr sortierte. Eine
 * Seite, die eine Spalte nicht will, sagt es; das Modul raet es nicht.
 *
 * Die Artspalte faellt dagegen von selbst weg: Ein Diensttag hat eine Art,
 * und ein Zeichen, das sich nie aendert, sagt nichts.
 */
let tabelle = null;

function tabelleAnlegen(){
  tabelle = EdMissionTable.erzeuge({
    table:   document.getElementById('missions'),
    kacheln: document.getElementById('missionskacheln'),
    sortKey: 'start',
    sortAsc: true,
    ohne:    ['fehl', 'day'],
    /* Das mobile Sortierblatt baut seit Schritt 15 AP9b das Modul — unter
       720 px zeigt diese Seite Kacheln, und die haben keine Spaltenkoepfe.
       Ein `sortlabel` hat sie nicht: Die Kartenzeile traegt bereits Zahl und
       km-Summe, eine zweite Beschriftung daneben waere eine Wiederholung. */
    sortblatt: document.getElementById('sortliste'),
    /* Zahl und km-Summe im Kartenkopf: „4 · 140 km" (Mockup 02). Gerechnet
       ueber die VOLLSTAENDIGE Liste, nicht ueber die gezeichneten Zeilen --
       diese Seite kennt zwar keine Seitengrenze, aber die Suche schon, und
       der dritte Wert ist genau dafuer da. */
    onAfterDraw: (gesamt, gezeigt, zeilen) => {
      const km = zeilen.reduce((s, m) => s + (m.distance_m || 0), 0);
      document.getElementById('mzahl').textContent = gesamt
        ? gesamt + (km > 0 ? ' · ' + EdFormat.kmSumme(km) + ' km' : '')
        : '';
    },
  });
}

/* WELCHE FAEHIGKEITEN DIESER DIENSTTAG AUSWERTEN LAESST (E-ZE-31).
 *
 * Winde und Bergwacht erscheinen in der Tagesuebersicht nur, wenn der Tag
 * LUFTGEBUNDEN ist UND die Faehigkeit traegt. Bodengebunden steht keine der
 * beiden Spalten, auch mit Faehigkeit -- so entschieden am 22.09.2026 nach
 * Vorlage der Zahlen. Der Haken bleibt eintragbar und in der
 * Einsatzbearbeitung sichtbar; nur die Auswertung folgt der Betriebsart.
 *
 * Die Faehigkeiten kommen aus dem KATALOG und nicht aus einer Liste hier:
 * Ein weiteres Feld mit 'cap_gate' und 'day_col' zieht von selbst nach. */
function tabelleFaehigkeiten(meta){
  const luft = !!(meta && meta.kind === 'air');
  const hat  = new Set((meta && meta.capabilities) || []);
  const f = {};
  (typeof KATALOG_SPALTEN !== 'undefined' ? KATALOG_SPALTEN : []).forEach(dc => {
    if (dc.cap) { f[dc.cap] = luft && hat.has(dc.cap); }
  });
  tabelle.setFaehigkeiten(f);
}

function renderMissionTable(){
  if (!tabelle) { return; }
  /* Bestand und Trefferliste sind hier dasselbe -- die Tagesuebersicht
     filtert nicht. Der Aufruf steht trotzdem da, weil er sonst der einzige
     der drei Seiten waere, der ihn auslaesst. */
  tabelle.setSpaltenBestand(dayMissions);
  tabelle.setData(dayMissions);
}


/* GEMEINSAME BAUSTEINE STATT EIGENER FASSUNGEN (A6, E-A6-07).
 *
 * Hier standen eigene Umsetzungen von extractOrt(), fmtDur() und fmtKm() —
 * und die erste war bereits auseinandergelaufen: Ihr fehlte die Pruefung auf
 * Buchstaben, die assets/missiontable.js seit E11 hat. Ein Altdatensatz mit
 * Koordinatentext im Ortsfeld zeigte deshalb AUF DER STARTSEITE das
 * Bruchstueck „10.31600", in Suche und Zeitraum-Uebersicht dagegen die ganze
 * Koordinate „47.72800, 10.31600".
 *
 * zeitraum.php holt dieselben Bausteine seit jeher so. Seit Schritt 15 AP9b
 * holt diese Seite auch die SPALTEN-Mechanik dort — hier stand bis dahin,
 * sie uebernehme sie „bewusst NICHT", weil sie die Katalogspalten aus
 * DAY_COLS fuehre, die die anderen beiden Tabellen nicht haetten. Das Modul
 * kennt den Katalog jetzt selbst, und damit ist der Grund entfallen.
 *
 * UEBRIG BLEIBT EINE EINZIGE BINDUNG. `fmtDur` und `zelleGeschuetzt` standen
 * hier mit, solange diese Seite ihre Zellen selbst baute; sie tut es nicht
 * mehr. `fmtKm` war schon vor AP8d unbenutzt und ist dort entfallen — die
 * Bindung hier waere danach still `undefined` geworden. Genau die Sorte
 * Rest, die bleibt, wenn man eine Loeschung nur in ihrer eigenen Datei zu
 * Ende denkt; gefunden beim Gegenlesen. */
const { extractOrt } = EdMissionTable;

// Maskierung: Baustein B7 (assets/html.js). Hier stand eine eigene Fassung
// ueber ein Hilfselement — sie maskierte drei Zeichen statt fuenf (M6-03).
const esc = EdHtml.escape;

function showLoadError(msg){
  document.getElementById('loaderror').textContent =
    'Die Tagesdaten konnten nicht geladen werden: ' + msg;
  document.getElementById('loaderrorbox').hidden = false;
}

async function loadDay(dayId){
  let d;
  try {
    const res = await EdVorladen.holen('api/day.php?d='+encodeURIComponent(dayId));
    const txt = await res.text();
    try { d = JSON.parse(txt); }
    catch (e) {
      // Kein JSON: meist ein Server-/SQL-Fehler. Anfang der Antwort zeigen,
      // damit die Ursache sofort sichtbar ist statt einer leeren Seite.
      showLoadError(txt.replace(/<[^>]*>/g, ' ').trim().slice(0, 300) || ('HTTP ' + res.status));
      return;
    }
    if (d.error) { showLoadError(d.error + (d.meldung ? ': ' + d.meldung : '')); return; }
  } catch (e) { showLoadError(e.message); return; }
  document.getElementById('loaderrorbox').hidden = true;

  /* Liegt der Tag im Papierkorb, steht das jetzt in der Antwort. Ohne diesen
   * Hinweis wären fehlende Diensttagangaben nicht von "noch nichts eingetragen"
   * zu unterscheiden — wer seine Eingaben vermisst, sucht den Fehler bei sich. */
  {
    let hinweis = document.getElementById('daytrash');
    if (d.day_deleted_at) {
      if (!hinweis) {
        /* Ein leerer Behaelter, gefuellt vom Meldungs-Baustein (Nr. 346) —
         * bis Web 23.7.0 ein `<p class="meldung …">` ohne Symbol. */
        hinweis = document.createElement('div');
        hinweis.id = 'daytrash';
        const main = document.querySelector('main.inhalt');
        main.insertBefore(hinweis, main.firstChild);
      }
      hinweis.innerHTML = EdHtml.meldung('warn', 'Dieser Diensttag liegt im Papierkorb. Angaben zu '
        + 'Rettungsmittel, Standort und Besatzung werden nicht angezeigt und können '
        + 'nicht gespeichert werden, solange er dort liegt. Wiederherstellen unter '
        + 'Einstellungen → Papierkorb.');
    } else if (hinweis) {
      hinweis.remove();
    }
  }
  currentDayId = d.day_id;
  currentDay = d.day;
  /* Titel nach E-P3-31: „Samstag, 22.08.2026", mobil „Sa, 22.08.2026" — beide
     Fassungen stehen im Markup, das Stylesheet waehlt. Die Art steckt nicht
     mehr im Titel: Sie traegt das Rettungsmittel in der Unterzeile, und in
     der Leiste steht ihr Zeichen. Die Uhrzeit des Dienstbeginns steht in der
     Unterzeile — seit E9 koennen zwei Dienste auf einem Kalendertag liegen,
     und ohne sie saehen beide Seiten gleich aus. */
  {
    const [y, mo, dd] = d.day.split('-').map(Number);
    const wt = new Date(y, mo - 1, dd).getDay();
    const LANG = ['Sonntag','Montag','Dienstag','Mittwoch','Donnerstag','Freitag','Samstag'];
    const KURZ = ['So','Mo','Di','Mi','Do','Fr','Sa'];
    document.getElementById('daytitle').innerHTML =
      '<span class="wtag-lang">' + LANG[wt] + '</span>'
      + '<span class="wtag-kurz">' + KURZ[wt] + '</span>, ' + EdFormat.tag(d.day);

    const unter = document.getElementById('dayunter');
    const teile = [];
    if (d.meta && d.meta.vehicle_name) { teile.push(d.meta.vehicle_name); }
    if (d.meta && d.meta.base_name)    { teile.push(d.meta.base_name); }
    if (!teile.length && d.meta && d.meta.art_text) { teile.push(d.meta.art_text); }
    if (d.meta && d.meta.started_at)   { teile.push('Dienstbeginn ' + d.meta.started_at); }
    unter.textContent = teile.join(' · ');
    unter.hidden = !teile.length;

    const blattTitel = document.querySelector('#dayblatt .blatt-titel');
    if (blattTitel) { blattTitel.textContent = 'Diensttag ' + EdFormat.tag(d.day); }
  }
  document.getElementById('daydellink').href = 'diensttag_loeschen.php?d=' + d.day_id;
  document.getElementById('daydatelink').href = 'diensttag_datum.php?d=' + d.day_id;
  document.getElementById('daymergelink').href = 'diensttag_zusammenfuehren.php?d=' + d.day_id;
  document.getElementById('dayspurenlink').href = 'tag_spuren.php?d=' + d.day_id;
  document.getElementById('addmission-menu').href = 'einsatz_form.php?d=' + d.day_id;
  document.getElementById('addmission-haupt').href = 'einsatz_form.php?d=' + d.day_id;
  // Das Menü als Ganzes wird sichtbar, nicht die einzelnen Einträge: Ein
  // aufklappbarer Kopf mit leerer Liste wäre ein Angebot ohne Inhalt.
  document.getElementById('dayaktionen').hidden = false;

  // Diensttag-Felder befuellen
  const f = document.getElementById('dayform');
  /* Vorbelegung: ohne gespeicherten Wert greifen Standard-Rettungsmittel und
     -Standort. Sie sind ein VORSCHLAG im Formular und werden erst beim
     Speichern wirksam — eingefroren wird nur, was tatsächlich gespeichert
     wurde (E8). */
  /* EIN RETTUNGSMITTEL NUR FUER DIESEN TAG hat keine Kennung, aber einen
     Namen (E-S9-10). Ohne diesen Zweig stünde beim nächsten Öffnen ein leeres
     Auswahlfeld über einer Momentaufnahme, die sehr wohl ein Rettungsmittel
     nennt — und ein Speichern hätte sie gelöscht. */
  const istAdhoc = !!(d.meta && !d.meta.vehicle_id && d.meta.vehicle_name);
  f.elements['vehicle_id'].value = istAdhoc
    ? 'adhoc'
    : ((d.meta && d.meta.vehicle_id) ? d.meta.vehicle_id : (DEF_VEHICLE || ''));
  f.elements['base_id'].value = (d.meta && d.meta.base_id)
    ? d.meta.base_id : (istAdhoc ? '' : (DEF_BASE || ''));
  f.elements['adhoc_name'].value = istAdhoc ? d.meta.vehicle_name : '';
  f.elements['adhoc_typ'].value  = (istAdhoc && d.meta.vehicle_typ) ? d.meta.vehicle_typ : 'standard';
  f.querySelectorAll('#adhocfelder .vehkind-radio').forEach(r => {
    r.checked = istAdhoc && d.meta.kind === r.value;
  });
  f.elements['adhoc_base_name'].value = (istAdhoc && d.meta.base_name) ? d.meta.base_name : '';
  f.elements['adhoc_base_id'].value   = (istAdhoc && d.meta.base_id) ? String(d.meta.base_id) : '';
  adhocAnpassen();
  f.elements['notes'].value = (d.meta && d.meta.notes) ? d.meta.notes : '';
  /* Die Merkliste kommt aus DER ANTWORT, nicht aus den Feldern: Sie soll auch
     die Rollen kennen, die das Formular gerade nicht zeichnet. */
  GESPEICHERTE_CREW = {};
  ((d.meta && d.meta.crew) || []).forEach(c => {
    if (c.name) { GESPEICHERTE_CREW[c.role] = c.name; }
  });
  /* EIN ADHOC-TAG ZEIGT DIE ROLLEN SEINER BETRIEBSART (Nr. 169, E-P5c-47,
     seit Web 21.0.0) — genau diese, auch wenn in `day_crew` noch Namen aus
     einer frueheren Zuordnung stehen. Die Zeilen bleiben in der Tabelle und
     in der Merkliste: Ein Name, den jemand eingetragen hat, wird nicht
     geloescht, weil das Rettungsmittel gewechselt hat. Die Menge liefert die
     Vorschau, dieselbe Frage wie beim Waehlen; vorher werden die Felder des
     vorigen Tags geleert, sonst nahme sie deren Namen mit. */
  if (istAdhoc) {
    renderCrewFields({ vehicle_id: null, adhoc: true, crew: [], presets: {} });
    rollenVorschau();
  } else {
    renderCrewFields(d.meta);
  }
  zeigeTagLese(d.meta);
  document.getElementById('savestate').textContent = '';
  document.getElementById('addmission').href = 'einsatz_form.php?d=' + d.day_id;

  layerGroup.clearLayers();
  trackLines.length = 0;
  const bounds = [];

  /* Ruhe-Track: schwarz, dezent.
     Seit Web 12.6.0 liefert die API je Segment ein OBJEKT (Kennung, Zeiten,
     Punktzahl, Schnitte) statt der blossen Punktliste — die Karte
     „Ruhesegmente" braucht mehr als Linien. Fuer die Karte selbst aendert
     das nur `seg` zu `seg.track`. */
  dayRest = d.rest_segments;
  /* Seit S11-04c kommt die Spur verschlossen; `spurenOeffnen()` füllt
     `track` nach dem Öffnen. Bis dahin zeichnet diese Schleife nichts. */
  dayRest.forEach(seg => { seg.track = []; });
  d.missions.forEach(m => { m.track = []; });
  dayRest.forEach(seg => {
    if (seg.track.length > 1) {
      const rl = L.polyline(seg.track, { color: EdGeo.ruheFarbe(),
        weight: Math.max(3, trackWeight() - 1), opacity:0.9, smoothFactor:0 });
      layerGroup.addLayer(rl);
      trackLines.push(rl);
      seg.track.forEach(p => bounds.push(p));
    }
  });
  EdSchnitt.setzen(dayRest, { tag: d.day, tz: d.zeitzone });
  schneidenNachLaden();

  /* Welche Faehigkeiten dieser Tag auswerten laesst -- VOR
     renderMissionTable(), weil das Modul sie beim Zeichnen liest. */
  tabelleFaehigkeiten(d.meta);

  // Einsaetze: je eigene Farbe
  // Einsaetze: Nummer + Farbe stabil nach Alarmierungszeit vergeben
  // (API liefert aufsteigend nach Beginn), danach frei sortierbar.
  dayMissions = d.missions.map((m, i) => {
    m._no = i + 1;
    m._col = EdGeo.spurFarbe(i);
    return m;
  });
  currentBase = (d.meta && d.meta.base_lat != null && d.meta.base_lon != null)
    ? { lat: d.meta.base_lat, lon: d.meta.base_lon } : null;
  /* Standort-Haus (E-P3-40): immer sichtbar, sobald der Diensttag eine
     eingefrorene Standortkoordinate traegt — mit Namensschild. */
  if (currentBase) {
    layerGroup.addLayer(EdGeo.markerStandort([currentBase.lat, currentBase.lon],
      (d.meta && d.meta.base_name) || 'Standort'));
    bounds.push([currentBase.lat, currentBase.lon]);
  }
  d.missions.forEach(m => {
    if (m.track.length > 1) {
      const line = L.polyline(m.track, { color: m._col, weight: trackWeight(), smoothFactor: 0 });
      layerGroup.addLayer(line);
      trackLines.push(line);
      /* Richtungspfeile ab einer Zoomstufe, bei der sie nicht gedraengt
         stehen (E-P3-40) — die Verteilung rechnet assets/geo.js. */
      EdGeo.pfeile(map, layerGroup, m.track);
      m.track.forEach(p => bounds.push(p));
    }
    /* KEINE ZIELKLINIKEN AUF DER TAGESUEBERSICHT (S3/AP7, E-S3-10). Bis
       Web 12.3.1 stand hier je Einsatz ein Klinik-Schild. Auf einer Karte,
       die den GANZEN Tag zeigt, sind das bei acht Einsaetzen acht Schilder
       zwischen acht Spuren — und die Frage, die diese Karte beantwortet, ist
       „wo war das Rettungsmittel unterwegs", nicht „welche Kliniken gibt es".
       Die Zielklinik steht weiterhin in der Einsatzansicht, wo sie zu EINEM
       Einsatz gehoert. Die Koordinate bleibt im Bestand unberuehrt. */
  });
  renderMissionTable();
  if (PAT_WRAP) { entschluesselePat(); }
  /* Die GPS-Daten des Tages öffnen — im Hintergrund wie die geschützten
     Angaben; die Karte steht mit dem Standort schon da (S11-04c). */
  spurenOeffnen(d, bounds.slice());

  document.getElementById('empty').hidden = d.missions.length > 0;
  document.getElementById('missions').hidden = d.missions.length === 0;

  // Auto-Zoom: Track soll ca. 75 % der Karte einnehmen -> ~12.5 % Rand je Seite
  if (bounds.length) {
    mapHasBounds = true;
    const px = map.getSize();
    /* PADDING IST (x, y) — hier stand [px.y…, px.x…], also die Achsen
       vertauscht (Bestandsfehler, F-P3-Z). Bei der alten 380-px-Karte fiel
       das nicht auf; bei 300 px frass das vertauschte y-Padding 287 der
       300 Pixel, und der Zoom blieb auf der Fallback-Stufe haengen. */
    map.fitBounds(L.latLngBounds(bounds),
      { padding: L.point(px.x * 0.125, px.y * 0.125), maxZoom: 15 });
  }
}

/* ---- GPS-Daten des Tages öffnen (S11-04c, E-S11-35) ----------------------
 *
 * Seit Web 22 liefert `api/day.php` je Einsatz und Ruhesegment verschlossene
 * Stücke statt Punkten. `EdOrtsdaten.spur()` öffnet sie mit dem privaten
 * Schlüssel des Kontos; gesperrte Zeiträume eines Segments (`schnitte`)
 * fallen dabei weg (E-S11-37). Erst danach entstehen die Linien — mit
 * denselben Farben und Pfeilen wie bisher, und der Ausschnitt rückt nach.
 * Wechselt der Tag, während geöffnet wird, verwirft `tagLauf` das Ergebnis. */
/* ---- Der Wartungslauf, still (S11-07, Mockup M-S11-02, E-S11-68) ---------
 *
 * Ein Durchgang je Aufruf der Startseite, höchstens 20 Aufzeichnungen,
 * unsichtbar — und erst, wenn die Seite steht: Er soll die Ansicht des Tages
 * nicht verlangsamen. Ohne Schlüssel (nicht entsperrt) geschieht nichts; er
 * fragt nie nach dem Passwort. Was fällig ist und wie weit er ist, zeigt die
 * Karte „GPS-Daten verdichten" im Reiter Backup. */
window.addEventListener('load', () => {
  if (window.EdWartungslauf && PAT_WRAP) {
    setTimeout(() => EdWartungslauf.still(PAT_WRAP), 1500);
  }
});

const LADE_SPUREN = EdHtml.ladeplatz(document.getElementById('spuren-lade'));
let tagLauf = 0;
async function spurenOeffnen(d, bounds){
  const lauf = ++tagLauf;
  const hat = (x) => x.spur_stuecke && x.spur_stuecke.length;
  if (!d.missions.some(hat) && !d.rest_segments.some(hat)) { LADE_SPUREN.weg(); return; }
  LADE_SPUREN.zeige('Wartet auf dein Passwort', true);
  const ck = PAT_WRAP ? await EdUnlock.ensureContentKey(PAT_WRAP, KDF_SALT, KDF_ITER) : null;
  if (lauf !== tagLauf) { return; }
  if (!ck) { LADE_SPUREN.weg(); return; }
  LADE_SPUREN.zeige('GPS-Daten des Tages werden geöffnet …');
  let jetzt = null;   // was gerade geöffnet wird — für die Meldung, wenn es nicht aufgeht
  try {
    const k = await EdOrtsdaten.schluessel(ck);
    for (const seg of d.rest_segments) {
      jetzt = ['ruhe', seg.id];
      const sperren = (seg.schnitte || []).map(c => ({ von: c.von_ts, bis: c.bis_ts }));
      seg.track = (await EdOrtsdaten.spur(seg.spur_stuecke, 'ruhe', seg.client_ref, sperren, k))
        .map(p => [p.lat, p.lon]);
    }
    for (const m of d.missions) {
      jetzt = ['spur', m.id];
      m.track = (await EdOrtsdaten.spur(m.spur_stuecke, 'spur', m.client_ref, [], k))
        .map(p => [p.lat, p.lon]);
    }
  } catch (e) {
    LADE_SPUREN.weg();
    if (jetzt) { EdOrtsdaten.melden(e, jetzt[0], jetzt[1]); }
    if (lauf !== tagLauf) { return; }
    const box = document.createElement('div');
    box.dataset.ortsdaten = 'fehler';
    box.innerHTML = EdHtml.meldung('fehler', e && e.grund === 'kein_paar'
      ? 'Für dieses Konto ist noch kein Schlüssel für Uhr und Handy eingerichtet — die GPS-Daten lassen sich nicht öffnen. Einrichten: Einstellungen → Geräte.'
      : 'Die GPS-Daten dieses Tages lassen sich nicht öffnen. Die übrigen Angaben stimmen.');
    document.getElementById('map').appendChild(box);
    return;
  }
  if (lauf !== tagLauf) { return; }
  LADE_SPUREN.weg();
  d.rest_segments.forEach(seg => {
    if (seg.track.length > 1) {
      const rl = L.polyline(seg.track, { color: EdGeo.ruheFarbe(),
        weight: Math.max(3, trackWeight() - 1), opacity:0.9, smoothFactor:0 });
      layerGroup.addLayer(rl);
      trackLines.push(rl);
      seg.track.forEach(p => bounds.push(p));
    }
  });
  d.missions.forEach(m => {
    if (m.track.length > 1) {
      const line = L.polyline(m.track, { color: m._col, weight: trackWeight(), smoothFactor: 0 });
      layerGroup.addLayer(line);
      trackLines.push(line);
      EdGeo.pfeile(map, layerGroup, m.track);
      m.track.forEach(p => bounds.push(p));
    }
  });
  renderMissionTable();
  if (bounds.length) {
    mapHasBounds = true;
    const px = map.getSize();
    map.fitBounds(L.latLngBounds(bounds),
      { padding: L.point(px.x * 0.125, px.y * 0.125), maxZoom: 15 });
  }
}

/* Geschuetzte Angaben nachtragen. Ist der Inhaltsschluessel gesperrt, bietet
 * EdUnlock den Entsperrdialog an; bei Abbruch bleibt es beim Sperrhinweis.
 * Bewusst ohne await aufgerufen — der Kartenausschnitt unten soll nicht auf
 * die Entschluesselung warten. Ein erneuter Aufruf ueber den Entsperrknopf
 * ist gefahrlos: ohne Schluessel wurde vorher kein Pin gezeichnet. */
async function entschluesselePat(){
  /* Schluessel, Banner, Entschluesseln und Zaehlen kommen aus
     EdPat.listeLaden() (Schritt 15 AP8f). Was DANACH geschieht, bleibt
     hier: Diese Seite zeichnet Marker, Luftlinien und einen Ausschnitt,
     und sie fuehrt als einzige Buch darueber, ob sich etwas geaendert hat
     (`changed`) — nur dann wird die Tabelle neu gezeichnet. */
  const { ck, zahl } = await EdPat.listeLaden(dayMissions, {
    wrap: PAT_WRAP, salt: KDF_SALT, iter: KDF_ITER,
    banner: document.getElementById('lockbanner'),
  });
  if (!ck) { return; }
  let changed = false;
  const pinBounds = [];
  /* ENTSCHLUESSELN UND ZAEHLEN GESCHIEHT AN EINER STELLE (M6-06, Baustein B8).
   *
   * Hier stand die Schleife ausgeschrieben — eine von fuenf fast gleichen im
   * Projekt. Sie unterschieden sich in Kleinigkeiten (welcher Zaehler wann
   * hochgeht, ob _pat gesetzt wird), und genau solche Kleinigkeiten sind es,
   * die beim naechsten Mal auseinanderlaufen. Was ANZUZEIGEN ist, bleibt
   * Sache der Seite; was ein Fehlschlag BEDEUTET, entscheidet EdPat. */
  for (let i = 0; i < dayMissions.length; i++) {
    const m = dayMissions[i];
    if (m._patState === 'unlesbar') { changed = true; continue; }
    if (m._patState !== 'ok') { continue; }
    const o = m._pat;
    if (o.dx != null) { m._dx = o.dx; changed = true; }
    // Alter: aus dem Geburtsdatum zum Einsatztag, sonst der eingetragene
    // Wert. Name und Geburtsdatum bleiben bewusst aus der Uebersicht.
    const alter = EdPat.alterAnzeige(o, currentDay);
    if (alter != null) { m._age = alter; changed = true; }
    if (o.loc && o.loc.addr) {
      m._ort = extractOrt(o.loc.addr);
      changed = true;
      if (o.loc.lat != null) {
        /* Einsatzort: dunkelblauer Kreis mit Pin (E-P3-40, seit Schritt 26
           dunkelblau statt orange) — einheitlich fuer
           alle Einsaetze; welcher zu welchem gehoert, sagen Spurfarbe und
           Popup. */
        layerGroup.addLayer(EdGeo.markerEinsatzort([o.loc.lat, o.loc.lon],
          `Einsatz ${m._no}<br>` + esc(o.loc.addr)));
        pinBounds.push([o.loc.lat, o.loc.lon]);
      }
    }

    /* ---- Luftlinie je Einsatz ohne Track (E34/E35) ---------------------
     *
     * Hier — anders als in der Einsatzansicht — sind die beiden
     * Vorgänger-Quellen ohne Zusatzabfrage zu haben: Die Einsätze des Tages
     * liegen gemeinsam vor, aufsteigend nach Alarmierungszeit, und sind an
     * dieser Stelle bereits entschlüsselt (Konzept 4.6.1). Der VORHERIGE
     * Einsatz ist schlicht der davor in der Liste; Papierkorbeinträge sind gar
     * nicht erst dabei (A13q).
     *
     * Die Linie trägt die Farbe IHRES Einsatzes, nicht die einheitliche
     * Luftlinienfarbe: Bei acht Einsätzen an einem Tag wäre sonst nicht mehr
     * zu erkennen, welche zu welchem gehört. Gestrichelt bleibt sie überall —
     * das ist die Unterscheidung zum aufgezeichneten Track. */
    const vor = i > 0 ? dayMissions[i - 1] : null;
    /* DAS TRANSPORTZIEL AUS DEM BLOB (S11-05b): bis dahin `dest_lat`/`dest_lon`
       im Klartext aus `api/day.php`. Jetzt liegt es als {addr, lat, lon} im
       `pat_blob`, der hier ohnehin entschluesselt vorliegt — fuer diesen
       Einsatz (`o`) wie fuer den Vorgaenger. */
    const zielAus = (p) => (p && p.transport_dest && p.transport_dest.lat != null && p.transport_dest.lon != null)
      ? { lat: Number(p.transport_dest.lat), lon: Number(p.transport_dest.lon) } : null;
    const abfahrt = EdLuftlinie.abfahrt(m.start_src, {
      base: currentBase,
      prevDest: (vor && vor._patState === 'ok') ? zielAus(vor._pat) : null,
      prevSite: (vor && vor._patState === 'ok' && vor._pat && vor._pat.loc)
        ? vor._pat.loc : null,
      manual: o.start
    });
    const punkte = EdLuftlinie.punkte({
      hatTrack: m.track.length > 1,
      abfahrt: abfahrt,
      ort: o.loc,
      ziel: zielAus(o)
    });
    if (punkte.length) {
      EdLuftlinie.zeichne(map, punkte,
        { ziel: layerGroup, farbe: m._col, titel: `Einsatz ${m._no}` });
      punkte.forEach(p => pinBounds.push([p.lat, p.lon]));
      if (abfahrt) {
        /* Der Abfahrtort ist kein Mitglied des Marker-Satzes — er ist die
           gerechnete Gegenstelle der Luftlinie und bleibt ein leiser Punkt
           in der Spurfarbe seines Einsatzes. */
        layerGroup.addLayer(EdGeo.markerPunkt([abfahrt.lat, abfahrt.lon], m._col,
          `Einsatz ${m._no}<br>Abfahrtort`
            + (abfahrt.text ? '<br>' + esc(abfahrt.text) : '')));
      }
    }
  }
  EdPat.zeigeUnlesbar(zahl);
  if (changed) renderMissionTable();
  if (pinBounds.length && !mapHasBounds) { map.fitBounds(pinBounds, { padding: [30, 30], maxZoom: 15 }); }
}

/* BESATZUNGSFELDER AUS DEM EINGEFRORENEN ROLLENSATZ (E8, A3, A7a/A7b).
 *
 * Bis Web 5.10.0 standen hier fünf Auswahlfelder im Markup, und ein Skript
 * blendete sie nach den Rollen der gewählten Maschine ein und aus. Beides ist
 * jetzt falsch: Die Rollen hängen am DIENSTTAG (`day_crew`), nicht am
 * Rettungsmittel, und es sind je nach Art andere. Die Felder entstehen deshalb
 * aus der Antwort von api/day.php.
 *
 * Textfelder mit Vorschlagsliste statt Auswahlfelder — dieselbe Entscheidung
 * wie beim Einsatzformular (Web 5.5.0, E8): Wer aushilft, steht oft nicht in
 * den Stammdaten. Die Vorbelegungen des Standorts bleiben als Vorschlag.
 *
 * DIE LISTE IST SEIT S9/AP1 DER BAUSTEIN (assets/vorschlagsliste.js,
 * E-S9-07). Bis Web 15.5.2 stand hier eine native <datalist> je Rolle — der
 * Browser zeichnete sie ueber dem Feld, und auf dem Handy zeigte sie oft
 * nichts (Backlog 68). Damit war das einzige Vorschlagsangebot des
 * Zuordnungsformulars genau dort blind, wo es gebraucht wird. Jetzt ist es
 * dieselbe Liste wie im Einsatzformular: unter dem Feld, mit Gruppenzeile,
 * Tastatur und Uebernahme auf `mousedown`.
 *
 * Ein neutraler Diensttag hat keine Rollen (E26). Dann steht dort ein Satz, der
 * sagt, WARUM nichts zu sehen ist, und verlinkt die Zuordnung — eine leere
 * Fläche wäre nicht von einem Fehler zu unterscheiden.
 */
function renderCrewFields(meta){
  const box = document.getElementById('crewfields');
  const hint = document.getElementById('crewhint');
  box.innerHTML = '';
  const crew = (meta && meta.crew) ? meta.crew : [];
  const presets = (meta && meta.presets) ? meta.presets : {};

  if (!crew.length) {
    /* AM AD-HOC-TAG SCHWEIGT DIESER HINWEIS (OF-07, ein Satz je Karte): Der
       Satz unter den Ad-hoc-Feldern sagt schon, dass die Rollen der
       Betriebsart folgen; hier stand derselbe Gedanke ein zweites Mal. */
    if (meta && meta.adhoc) { hint.hidden = true; return; }
    hint.hidden = false;
    /* DER SATZ HAT EINMAL ZU VIEL VERSPROCHEN (Web 18.1.1). Er verwies auf
       die abweichende Besatzung am einzelnen Einsatz — dort greift aber
       DASSELBE Tor: Das Einsatzformular fragt den Rollensatz des Diensttags
       (`role_gate`), und der war an einem Tagesrettungsmittel bis Web 20.47.0
       leer; seit 21.0.0 trägt der Tag die Rollen seiner Art, leer ist er nur
       ohne gewählte Art. Wer dem
       Satz folgte, fand die Felder nicht. Jetzt sagt er, was gilt. */
    hint.textContent = (meta && meta.vehicle_id)
      ? 'Für dieses Rettungsmittel sind keine Besatzungsrollen angehakt — '
        + 'nachzutragen unter Einstellungen → Rettungsmittel.'
      : 'Ohne Rettungsmittel ist der Diensttag neutral und zeigt keine '
        + 'Besatzungsrollen; Zeiten, Phasen, GPS-Daten und Reanimation werden '
        + 'trotzdem vollständig erfasst.';
    return;
  }
  hint.hidden = true;

  crew.forEach(c => {
    const lab = document.createElement('label');
    lab.dataset.role = c.role;
    lab.textContent = c.label;
    const inp = document.createElement('input');
    inp.type = 'text';
    inp.name = 'crew_' + c.role;
    inp.maxLength = 120;
    inp.autocomplete = 'off';
    inp.value = c.name || '';
    lab.appendChild(inp);
    box.appendChild(lab);

    const vorlagen = presets[c.role] || [];
    if (!vorlagen.length) { return; }
    /* Der Behaelter traegt `position:relative`, sonst haengt die Liste am
       Seitenanfang statt unter dem Feld. */
    lab.classList.add('feld-vorschlag');
    const steuer = EdVorschlaege.init({
      feld: inp, behaelter: lab,
      /* `input` von Hand feuern: Ein programmatisch gesetzter Wert loest
         kein Ereignis aus, und ohne eines merkt die Aenderungsverfolgung
         (assets/forms.js) nichts — die Speichern-Leiste bliebe aus. */
      beiWahl: e => {
        inp.value = e.wert;
        inp.dispatchEvent(new Event('input', { bubbles: true }));
        inp.focus();
      }
    });
    if (!steuer) { return; }
    inp.addEventListener('input', () => {
      const q = inp.value.trim().toLowerCase();
      if (q === '') { steuer.verstecke(); return; }
      const treffer = vorlagen
        .filter(n => String(n).toLowerCase().includes(q))
        .filter(n => String(n).toLowerCase() !== q)
        .slice(0, 6);
      /* MIT GRUPPENZEILE, auch als einzige Gruppe: Sie sagt, woher die Namen
         kommen — und damit, dass ein Name daneben erlaubt ist. Ohne sie saehe
         die Liste wie eine Auswahl aus, und genau das ist sie nicht (E8). */
      steuer.zeige([{ titel: 'Vorlagen des Standorts', eintraege: treffer.map(n => ({
        haupt: n, symbol: 'profil', art: 'vorlage', wert: n
      })) }], inp.value.trim());
    });
  });
}

/* Standort und Rettungsmittel gehören zusammen (E15): Ein Rettungsmittel eines
 * anderen Standorts wäre eine Zuordnung, die es nicht geben kann. Die Auswahl
 * zieht den Standort deshalb nach, statt eine falsche Kombination zuzulassen —
 * ohne Standort am Rettungsmittel (Bestandsdaten vor der Nachbearbeitung)
 * bleibt der gewählte stehen. */
function vehicleBaseSync(){
  const veh = document.getElementById('vehsel');
  const base = document.getElementById('basesel');
  const opt = veh.options[veh.selectedIndex];
  const bid = (opt && opt.dataset.base) ? parseInt(opt.dataset.base, 10) : 0;
  if (bid > 0) { base.value = String(bid); return; }
  /* EIN RETTUNGSMITTEL OHNE STANDORT LEERT DAS STANDORTFELD (Web 16.0.0,
     E-S9-09). Bis dahin hatte jedes Rettungsmittel einen, und `bid > 0` traf
     immer zu; die Zeile darunter gab es deshalb nicht. Jetzt gibt es
     Bergwacht, Veranstaltung und Sonstiges ohne Standort — und ohne dieses
     Leeren bliebe stehen, was vorher im Feld stand: bei einem frischen Tag
     die VORBELEGUNG (DEF_BASE). Der Diensttag friere dann einen Standort ein,
     den sein Rettungsmittel gar nicht hat, und niemand hätte ihn gewählt.
     Wer trotzdem einen will, wählt ihn — sichtbar. Das eigene Standortfeld
     des Tages kommt mit AP6 (E-S9-10). */
  if (veh.value !== '') { base.value = ''; }
}

/* ---- DIE ROLLEN ERSCHEINEN SOFORT (S9/AP6, E-S9-11) ---------------------
 *
 * Bis Web 18.0.0 entstanden die Besatzungsfelder ausschliesslich aus der
 * Tagesantwort, also aus dem eingefrorenen `day_crew`. Wer hier ein anderes
 * Rettungsmittel waehlte, sah weiter die Rollen des alten — und bekam die
 * neuen erst nach dem Speichern zu Gesicht. Das kostete ZWEI Speichervorgaenge
 * fuer eine Handlung, und dazwischen zeigte das Formular etwas anderes an, als
 * darueber ausgewaehlt war.
 *
 * `api/day.php?vorschau=` beantwortet dieselbe Frage fuer eine noch nicht
 * gespeicherte Wahl und schreibt nichts. Eingefroren wird weiterhin erst beim
 * Speichern (`dt_zuordnen()`, E8).
 *
 * GETIPPTE NAMEN BLEIBEN, wo die Rolle bleibt. Wer „Pilot 1" ausgefuellt hat
 * und dann das Rettungsmittel wechselt, verliert den Namen nicht, solange das
 * neue dieselbe Rolle fuehrt. Fuer Rollen, die es dort nicht gibt, verschwindet
 * das Feld — und der Name mit ihm; genau das tut auch `dt_zuordnen()` beim
 * Speichern, seit jeher. Ohne dieses Uebernehmen waere jede versehentliche
 * Auswahl ein Datenverlust.
 *
 * EINE ANTWORT, DIE ZU SPAET KOMMT, WIRD VERWORFEN. Zwei schnelle Wechsel
 * ergeben zwei Anfragen, und die Reihenfolge der Antworten ist nicht zugesagt.
 * Ohne den Zaehler zeichnete die langsamere die Felder der vorletzten Wahl.
 */
/* Die zuletzt GELADENEN Namen je Rolle — die Wahrheit aus `day_crew`.
 *
 * WOZU EINE ZWEITE QUELLE. Die Vorschau kennt nur, was gerade im Formular
 * steht, und das Formular zeichnet nur die Rollen des GEWAEHLTEN
 * Rettungsmittels. `day_crew` haelt aber auch Namen von Rollen, die dieses
 * Rettungsmittel nicht fuehrt — `dt_zuordnen()` loescht seit jeher nur LEERE
 * Zeilen. Ohne diese Merkliste rendert die Vorschau ein LEERES Feld fuer eine
 * Rolle, die gespeichert einen Namen hat, und das Speichern schreibt die Leere
 * zurueck: stiller Verlust.
 *
 * GEMESSEN am 09.09.2026 an Diensttag 399: Alpenfalke 2 mit Pilot 1 „Marion
 * Aschenbrenner", HEMS-TC „Kerstin Obermeier", Flugretter „Nele Brugger" →
 * auf „Anderes Rettungsmittel" wechseln (0 Felder) → zurueck auf Alpenfalke 2
 * → drei leere Felder → speichern → drei Namen weg. Der Weg ueber ein zweites
 * Rettungsmittel mit anderem Rollensatz und zurueck tut dasselbe. */
let GESPEICHERTE_CREW = {};

/* ALLE gerenderten Felder, auch die LEEREN. Ein geleertes Feld ist eine
   Eingabe: Es muss die Merkliste ueberschreiben, sonst kaeme der geloeschte
   Name beim naechsten Wechsel zurueck. */
function crewWerte(){
  const werte = {};
  document.querySelectorAll('#crewfields input[name^="crew_"]').forEach(i => {
    werte[i.name.slice(5)] = i.value;
  });
  return werte;
}

let vorschauLauf = 0;
async function rollenVorschau(){
  const veh  = document.getElementById('vehsel');
  const base = document.getElementById('basesel');
  /* Erst die gespeicherten Namen, dann die gerade sichtbaren daruebergelegt:
     Was im Formular steht, gilt; was dort nicht steht, kommt aus `day_crew`. */
  const behalten = Object.assign({}, GESPEICHERTE_CREW, crewWerte());

  let p;
  if (veh.value === 'adhoc') {
    /* Ein Rettungsmittel nur für den Tag führt die Rollen seiner Betriebsart
       (Nr. 169, E-P5c-47). Ohne gewählte Art gibt es keinen Satz — dann kein
       Feld, sondern der Satz, was fehlt. Die Vorlagen hängen am Standort, und
       der ist hier das Feld des Tagesfahrzeugs: nur ein Treffer aus der Liste
       trägt eine Kennung, Freitext bekommt keine Vorschläge. */
    const art = document.querySelector('#adhocfelder .vehkind-radio:checked');
    if (!art) {
      vorschauLauf++;
      renderCrewFields({ vehicle_id: null, adhoc: true, crew: [], presets: {} });
      return;
    }
    p = new URLSearchParams({ vorschau: 'adhoc', art: art.value });
    const adhocBase = document.getElementById('adhoc-base-id').value;
    if (adhocBase !== '') { p.set('base', adhocBase); }
  } else if (veh.value === '') {
    renderCrewFields({ vehicle_id: null, crew: [], presets: {} });
    return;
  } else {
    p = new URLSearchParams({ vorschau: veh.value });
    if (base.value !== '') { p.set('base', base.value); }
  }
  const lauf = ++vorschauLauf;
  try {
    const res = await fetch('api/day.php?' + p.toString());
    if (!res.ok) { return; }
    const d = await res.json();
    /* Eine neuere Wahl ist unterwegs — diese Antwort ist ueberholt. */
    if (lauf !== vorschauLauf) { return; }
    d.crew = (d.crew || []).map(c => Object.assign({}, c, {
      name: Object.prototype.hasOwnProperty.call(behalten, c.role) ? behalten[c.role] : null
    }));
    renderCrewFields(d);
  } catch (e) {
    /* Netzfehler: Die Felder bleiben stehen, wie sie sind. Sie hier zu leeren
       hiesse, wegen einer misslungenen Abfrage eine Eingabe wegzuwerfen. */
  }
}

/* ---- „ANDERES RETTUNGSMITTEL" (S9/AP6, E-S9-10) -------------------------
 *
 * Die drei Felder klappen auf, wenn der letzte Eintrag der Auswahl gewählt
 * ist, und die Betriebsart folgt dem Typ — nach denselben Regeln wie im
 * Stammdatendialog, aus derselben Quelle (`VEHICLE_TYPEN`). Was zulässig ist,
 * entscheidet der Server über `pruef_tagesrettungsmittel()`; diese Zeilen
 * nehmen der Ablehnung nur die Überraschung.
 *
 * DAS STANDORTFELD IST BEIDES: Auswahl und Freitext. Ein Treffer aus der
 * Vorschlagsliste setzt die verborgene Kennung — dann friert der Tag Name UND
 * Koordinate aus den Stammdaten ein. Jede Tastatureingabe danach löscht die
 * Kennung wieder: Sonst stünde im Feld „Talwang Süd" und gespeichert würde
 * „Talwang", weil die Kennung von vorhin liegen blieb.
 */
function adhocAnpassen(){
  const box = document.getElementById('adhocfelder');
  const an  = document.getElementById('vehsel').value === 'adhoc';
  box.hidden = !an;
  /* DAS ÄUSSERE STANDORTFELD GEHT MIT, solange das Tagesfahrzeug gewählt ist.
     Sonst stünden zwei Felder „Standort" untereinander: das Auswahlfeld des
     Diensttags und das des Tagesfahrzeugs. Nur das zweite wirkt — der Weg
     `adhoc` schickt `base_id` gar nicht mit —, und ein Feld, das man bedienen
     kann, ohne dass etwas geschieht, ist genau das leere Versprechen, das
     Web 18.0.0 an anderer Stelle weggenommen hat. Gefunden am Bild des
     Bilderlaufs (S9/AP6), nicht von einer Zahl. */
  document.getElementById('basefeld').hidden = an;
  if (!an) { return; }

  const regel = TYP_REGELN[document.getElementById('adhoc-typ').value] || TYP_REGELN.standard;
  const fest  = regel.betriebsart;
  box.querySelectorAll('.vehkind-radio').forEach(r => {
    r.disabled = (fest !== null && r.value !== fest);
    if (fest !== null) { r.checked = (r.value === fest); }
  });
  box.querySelector('[data-adhoc-fest]').hidden = (fest === null);
}

function adhocStandortListe(){
  const feld = document.getElementById('adhoc-base');
  const kennung = document.getElementById('adhoc-base-id');
  const behaelter = document.getElementById('adhoc-basefeld');
  if (!feld || typeof EdVorschlaege === 'undefined') { return; }
  const steuer = EdVorschlaege.init({
    feld: feld, behaelter: behaelter,
    beiWahl: e => {
      feld.value = e.wert;
      /* REIHENFOLGE IST HIER ALLES. Das `input`-Ereignis muss fallen, damit
         die Änderungsverfolgung (assets/forms.js) die Speichern-Leiste zeigt —
         ein programmatisch gesetzter Wert löst keines aus. Es trifft aber den
         Zuhörer darunter, und der löscht die Kennung, weil Tippen Freitext
         bedeutet. Wird die Kennung VOR dem Ereignis gesetzt, ist sie danach
         wieder weg: Der Treffer sähe aus wie ein Treffer und würde als
         Freitext gespeichert — ohne Koordinate und ohne dass es auffiele.
         Deshalb erst das Ereignis, dann die Kennung. */
      feld.dispatchEvent(new Event('input', { bubbles: true }));
      kennung.value = e.kennung || '';
      feld.focus();
      /* Die Vorlagen der Besatzung hängen am Standort (E15, Nr. 169). */
      rollenVorschau();
    }
  });
  if (!steuer) { return; }
  feld.addEventListener('input', () => {
    /* Getippt heisst Freitext — die Kennung von vorhin gilt nicht mehr. Sie
       wird gleich wieder gesetzt, wenn jemand einen Treffer wählt. */
    const hatte = kennung.value !== '';
    kennung.value = '';
    /* Ohne Kennung keine Vorlagen mehr — die Vorschau sagt es den Feldern. */
    if (hatte) { rollenVorschau(); }
    const q = feld.value.trim().toLowerCase();
    if (q === '') { steuer.verstecke(); return; }
    const treffer = BASIS_LISTE
      .filter(b => b.name.toLowerCase().includes(q))
      .filter(b => b.name.toLowerCase() !== q)
      .slice(0, 6)
      .map(b => ({ haupt: b.name, symbol: 'standort', art: 'vorlage',
                   wert: b.name, kennung: String(b.id) }));
    if (!treffer.length) { steuer.verstecke(); return; }
    /* MIT GRUPPENZEILE: Sie sagt, woher die Namen kommen — und damit, dass ein
       Ort daneben erlaubt ist. Ohne sie sähe die Liste wie eine geschlossene
       Auswahl aus, und genau das ist dieses Feld nicht (M-S9-03). */
    steuer.zeige([{ titel: 'Standorte', eintraege: treffer }], feld.value.trim());
  });
}

/* Lesezustand der Diensttag-Daten (E-P3-31): Standort, Rettungsmittel,
   Besatzung, Notizen — die EINGEFRORENEN Bezeichnungen aus dem Diensttag
   (E8), nie die heutigen Stammdaten. Mobil entfallen Standort und
   Rettungsmittel: Sie stehen dort schon in der Unterzeile des Titels
   (Mockup 02). Leere Felder erscheinen nicht (E-P3-33 sinngemaess). */
function zeigeTagLese(meta){
  const lese = document.getElementById('taglese');
  const zeilen = [];
  /* `doppelt` = mobil ausblenden (steht schon in der Unterzeile des Titels).
     `breit`   = ab 720 px ueber BEIDE Rasterspalten (F-N1-E): Die Besatzung
                 ist eine Aufzaehlung aus bis zu sieben Rollen und brach in
                 der halben Breite um, obwohl daneben nichts stand. */
  const zeile = (dt, dd, doppelt, breit) => zeilen.push(
    '<div class="tagfeld' + (doppelt ? ' tagfeld-doppelt' : '')
    + (breit ? ' tagfeld-breit' : '') + '"><dt>'
    + esc(dt) + '</dt><dd>' + esc(dd) + '</dd></div>');
  if (meta) {
    if (meta.base_name)    { zeile('Standort', meta.base_name, true, false); }
    if (meta.vehicle_name) { zeile('Rettungsmittel', meta.vehicle_name, true, false); }
    const crew = (meta.crew || []).filter(c => c.name)
      .map(c => c.label + ' ' + c.name).join(' · ');
    if (crew)        { zeile('Besatzung', crew, false, true); }
    if (meta.notes)  { zeile('Notizen', meta.notes, false, true); }
  }
  lese.innerHTML = zeilen.length ? zeilen.join('')
    : '<div class="tagfeld tagfeld-breit"><dt class="nur-vorlesen">Diensttag-Daten</dt>'
      + '<dd class="tag-lese-leer">Noch keine Angaben — über „Bearbeiten" nachtragen.</dd></div>';
}

/* „Bearbeiten" klappt dasselbe Formular in der Karte auf (E-P3-31); der
   zweite Klick — oder Speichern — klappt zurueck in den Lesezustand. */
function tagdatenBearbeiten(auf){
  const form = document.getElementById('dayform');
  const lese = document.getElementById('taglese');
  const knopf = document.getElementById('tagdatenknopf');
  form.hidden = !auf;
  lese.hidden = auf;
  knopf.setAttribute('aria-expanded', auf ? 'true' : 'false');
  if (auf) {
    const erstes = form.querySelector('select, input, textarea');
    if (erstes) { erstes.focus(); }
  }
}

async function init(){
  /* Die Tabelle VOR allem anderen: `loadDay()` fuellt sie, und der
     Sortierpfeil des Blattes haengt an ihr. */
  tabelleAnlegen();
  /* Der Schnitt bekommt den Weg zum Neuladen — nicht umgekehrt. Nach einem
     Schnitt aendern sich Einsatztabelle, Karte, Segmentliste und
     Diensttag-Zeitraum; vier Stellen von Hand fortzuschreiben waeren vier
     Gelegenheiten, an denen die Anzeige von der Datenbank abweicht. */
  EdSchnitt.starten(() => loadDay(currentDayId));
  /* ZUERST DEN STANDORT NACHZIEHEN, DANN DIE ROLLEN HOLEN: Die Vorschau
     nimmt den Standort aus dem Formular mit, und `vehicleBaseSync()` setzt
     ihn gerade erst. In der anderen Reihenfolge fragte sie mit dem alten. */
  document.getElementById('vehsel').addEventListener('change', () => {
    vehicleBaseSync();
    adhocAnpassen();
    rollenVorschau();
  });
  /* Der Typ kann die Betriebsart festlegen — und die Art bestimmt die Rollen
     (Nr. 169). Deshalb erst anpassen, dann fragen. */
  document.getElementById('adhoc-typ').addEventListener('change', () => {
    adhocAnpassen();
    rollenVorschau();
  });
  document.querySelectorAll('#adhocfelder .vehkind-radio').forEach(r => {
    r.addEventListener('change', rollenVorschau);
  });
  adhocStandortListe();
  /* Auch am Standort: Die VORLAGEN haengen an ihm (E15), nicht am
     Rettungsmittel. Wer den Standort von Hand wechselt, bekommt die Namen des
     neuen angeboten. */
  document.getElementById('basesel').addEventListener('change', rollenVorschau);
  document.getElementById('unlockbtn').addEventListener('click', () => entschluesselePat());
  document.getElementById('tagdatenknopf').addEventListener('click', ev => {
    ev.preventDefault();
    tagdatenBearbeiten(document.getElementById('dayform').hidden);
  });
  /* Derselbe Weg aus dem Aktionsmenue: Blatt schliessen, Formular oeffnen,
     zur Karte rollen. */
  /* Der GPX-Import: Blatt schliessen, Dialog auf. Der Diensttag steht erst
     nach `loadDay()` fest — deshalb wird er beim Klick gelesen und nicht
     beim Verdrahten. */
  document.getElementById('daygpximport')?.addEventListener('click', ev => {
    ev.preventDefault();
    if (window.edBlatt) { edBlatt.zu(); }
    if (!currentDayId) { return; }
    /* Das DATUM und nicht der Titel: Der trägt den Wochentag zweimal (lang
       und kurz, eine der beiden Fassungen ist per CSS ausgeblendet), und
       `textContent` sieht beide — „DonnerstagDo, 16.07.2026". */
    EdSchnitt.gpxStarten(currentDayId, EdFormat.tag(currentDay));
  });
  /* Ein Sprung auf `#ruheliste` innerhalb der Seite laedt nicht neu — er
     oeffnet die Karte wie beim Laden (dieselbe Lehre wie die Wahlkarten,
     E-OF-70 (5)). */
  window.addEventListener('hashchange', () => {
    if (location.hash === '#ruheliste') { schneidenAuf(); }
  });
  /* „Einsatz aus GPS-Daten ausschneiden": Blatt schliessen, Karte auf. */
  document.getElementById('dayschneiden')?.addEventListener('click', ev => {
    ev.preventDefault();
    if (window.edBlatt) { edBlatt.zu(); }
    schneidenAuf();
  });
  /* EINE RUECKMELDUNG OEFFNET DIE KARTE. `schneiden.js` schreibt Erfolg und
     Grund eines Schnitts, einer Ruecknahme und des GPX-Imports als Meldung
     IN die Karte (`melde()`, Anker `data-schnittmeldung`). Nach dem Import
     ist sie noch zu — ohne das hier stuende „Einsätze schneidest du jetzt
     heraus." in einer verborgenen Karte, und der Import saehe stumm aus.
     Ohne Aufklappen: Die Meldung soll gelesen werden, nicht ein Zeitfeld
     den Fokus nehmen. */
  new MutationObserver(liste => {
    const neu = liste.some(m => [...m.addedNodes].some(n =>
      n.nodeType === 1 && n.hasAttribute('data-schnittmeldung')));
    const karte = document.getElementById('ruheliste');
    if (neu && karte.hidden) { schneidenAuf(false); }
  }).observe(document.querySelector('#ruheliste .karte-inhalt'), { childList: true });
  document.querySelector('#dayblatt [data-tagdaten-bearbeiten]')
    ?.addEventListener('click', ev => {
      ev.preventDefault();
      if (window.edBlatt) { edBlatt.zu(); }
      tagdatenBearbeiten(true);
      document.getElementById('tagdaten').scrollIntoView({ block: 'start' });
    });
  document.getElementById('dayform').addEventListener('submit', async ev => {
    ev.preventDefault();
    if (!currentDayId) return;
    const f = ev.target;
    /* „ANDERES RETTUNGSMITTEL" GEHT ALS EIGENES FELD, NICHT ALS KENNUNG
       (S9/AP6, E-S9-10). `vehicle_id` bleibt dann leer — es gibt keinen
       Stammdatensatz, auf den sie zeigen könnte —, und `adhoc` trägt, was der
       Tag einfrieren soll. Die Prüfung läuft auf dem Server über
       `pruef_tagesrettungsmittel()`; hier steht keine zweite Fassung davon. */
    const adhocAn = f.elements['vehicle_id'].value === 'adhoc';
    const body = { day_id: currentDayId,
      vehicle_id: adhocAn ? null : (f.elements['vehicle_id'].value || null),
      base_id: adhocAn ? null : (f.elements['base_id'].value || null),
      notes: f.elements['notes'].value,
      crew: {} };
    if (adhocAn) {
      const gewaehlt = f.elements['adhoc_kind'];
      body.adhoc = {
        name: f.elements['adhoc_name'].value,
        typ:  f.elements['adhoc_typ'].value,
        kind: (gewaehlt && gewaehlt.value) || '',
        base_id:   f.elements['adhoc_base_id'].value || null,
        base_name: f.elements['adhoc_base_name'].value
      };
    }
    // Nur die Rollen, die dieser Diensttag anbietet — die Felder sind aus
    // seinem Rollensatz entstanden, also sind es genau sie.
    document.querySelectorAll('#crewfields input[name^="crew_"]').forEach(i => {
      body.crew[i.name.slice(5)] = i.value;
    });
    const state = document.getElementById('savestate');
    state.textContent = 'Speichern…';
    const a = await EdApi.postJson('api/day.php', body,
                                   { vorgang: 'Das Speichern' });
    if (a.ok) {
      state.textContent = 'Gespeichert.';
      tagdatenBearbeiten(false);
      loadDay(currentDayId);
    } else {
      /* Den GRUND zeigen, nicht nur "Fehler".
       * Der wichtigste Fall ist ein Diensttag im Papierkorb: Die Angaben
       * wurden dann NICHT gespeichert, und das muss dastehen — vorher
       * meldete diese Stelle Erfolg für einen Vorgang, der nichts tat.
       * Den Satz baut jetzt EdApi (Schritt 15 AP8b). Hier landet seit dem
       * Umbau AUCH der Netzabbruch: Er kommt als ok:false mit status:0
       * zurueck, statt als unbehandelte Ablehnung zu enden und
       * #savestate auf "Speichern..." stehen zu lassen. */
      let grund = a.meldung;
      /* Die Prüfschicht meldet je FELD (S9/AP6). Ihre Sätze sind die
         gleichen, die das Stammdatenformular zeigt — sie zu einem einzigen
         Satz zusammenzufassen hiesse, die Arbeit der Prüfschicht
         wegzuwerfen. Diese Antwort (422, error 'adhoc') traegt KEIN Feld
         `meldung`; EdApi kann die Saetze also nicht kennen, und nur deshalb
         steht der Griff in `a.daten` hier noch. */
      const d = a.daten;
      if (d && d.error === 'adhoc' && d.felder) {
        const saetze = Object.values(d.felder);
        if (saetze.length) { grund = saetze.join(' '); }
      }
      state.textContent = grund;
    }
  });
  if (SEL_DAY_ID) { loadDay(SEL_DAY_ID); }
  else document.getElementById('daytitle').textContent = 'Noch keine Daten';
}
init();
</script>
<?php ui_seite_ende(); ?>
