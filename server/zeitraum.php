<?php
declare(strict_types=1);
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/ui.php';   // auth_guard.php laedt sie bereits
require_once __DIR__ . '/diensttag_lib.php';   // dt_art_symbole() fuer die Tabelle

/**
 * Alle Einsaetze eines Jahres oder Monats: Karte, Statistiktabelle und eine
 * Tabelle der Einsaetze — bewusst ohne Farbmarkierung und ohne Tagesnummer,
 * dafuer mit Datum, mit 200 Zeilen je Seite (Karte und
 * Kennzahlen bleiben beim ganzen Zeitraum). Die Daten holt der Browser von api/range.php und
 * entschluesselt die geschuetzten Angaben selbst (wie auf der Tagesuebersicht);
 * die Karten-Pins nutzen dieselben entschluesselten Koordinaten. Die Karte
 * bleibt ausgeblendet, wenn kein Einsatz Koordinaten hat oder der
 * Inhaltsschluessel gesperrt ist.
 */

$jahr  = get_text('y');
$monat = get_text('m');
if (!preg_match('/^\d{4}\z/', $jahr)) { header('Location: index.php'); exit; }
/* NUR 01 BIS 12 — dieselbe Pruefung wie `api/range.php`.
 * Ein ungueltiger Monat (`m=13`, 00 oder 99) gilt als keiner — die Seite
 * zeigt das Jahr. Sonst gaebe es eine Warnung im Reiter System, einen Titel
 * ohne Monat, und `mktime()` rechnete ins naechste Jahr. */
if ($monat !== '' && !preg_match('/^(0[1-9]|1[0-2])\z/', $monat)) { $monat = ''; }

$MONATSNAMEN = ['', 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni',
    'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'];
$titel = $monat !== ''
    ? $MONATSNAMEN[(int)$monat] . ' ' . $jahr
    : 'Jahr ' . $jahr;
/* Spanne des Zeitraums fuer die Unterzeile. Sie steht hier und
   nicht im Skript: Sie folgt aus Jahr und Monat, nicht aus den Daten — die
   Zahl der Diensttage traegt das Skript nach, sobald api/range.php da ist. */
if ($monat !== '') {
    $letzter = (int)date('t', (int)mktime(0, 0, 0, (int)$monat, 1, (int)$jahr));
    $spanne  = sprintf('01.%s. – %02d.%s.%s', $monat, $letzter, $monat, $jahr);
} else {
    $spanne = '01.01. – 31.12.' . $jahr;
}

ui_seite_start(['titel' => $titel, 'karte' => true]);
?>
<?php ui_geruest_start(['hilfe' => 'hilfe.php#4-4-diensttage-leiste-jahres-und-monatsuebersicht', 'aktiv' => 'start', 'leiste' => 'diensttage',
                        'zeitraum' => ['jahr' => $jahr, 'monat' => $monat]]); ?>
    <?php
    /* SEGMENTWAHL NACH ART.
       Sie steht in den Aktionen der Titelzeile — am Desktop rechts neben dem
       Titel, mobil vollbreit darunter. Der Baustein bringt die Bedienung mit:
       Radios in einer Gruppe wandern von sich aus mit den Pfeiltasten. */
    ob_start();
    ui_segment(['name' => 'art', 'id' => 'artwahl', 'wert' => 'mix',
                'label' => 'Ansicht nach Art des Diensttags',
                'klasse' => 'segment-art',
                'optionen' => ['mix' => 'Gemischt', 'air' => 'Luft', 'ground' => 'Boden']]);
    $segment = ob_get_clean();
    ?>
    <?php ui_titelzeile([
        'zurueck' => $monat !== '' ? ['href' => 'zeitraum.php?y=' . $jahr, 'text' => $jahr] : null,
        'titel'   => $titel,
        'unter'   => 'Zeitraum · <span id="untertage">…</span> · ' . ui_e($spanne),
        'aktionen' => $segment,
    ]); ?>

    <div id="loaderror" hidden></div>

    <?php /* Sperrhinweis als Meldungs-Baustein. Er traegt seinen Knopf selbst;
             ohne Inhaltsschluessel bleiben Einsatzort, Alter und Diagnose leer
             — und damit auch die Karte, deren Pins aus dem Ort stammen. */ ?>
    <div id="lockbanner" hidden>
      <?php ui_meldung(
          'Geschützte Angaben sind gesperrt — Einsatzort, Alter und Diagnose bleiben '
        . 'verborgen, bis die Verschlüsselung entsperrt ist.',
          null, 'info', '      ',
          ['knopf' => ui_knopf(['text' => 'Entsperren', 'art' => 'neutral',
                                'typ' => 'button', 'attr' => ' id="unlockbtn"'])]); ?>
    </div>

    <?php /* Der Hinweis auf neutrale Diensttage. Ohne ihn wäre nicht
             erklärbar, warum die Summe der beiden Artenansichten kleiner ist
             als „Gemischt". */ ?>
    <div id="neutralhinweis" hidden></div>

    <?php /* Die Kacheln entstehen im Browser: Welche es gibt und wie sie
             heissen, hängt von der Ansicht ab und bei den
             Windenkacheln zusätzlich vom Bestand. Unter 720 px
             sind VIER sichtbar, der Rest steht hinter „Weitere Statistik". */ ?>
    <div class="kennzahl-raster" id="kennzahlen" hidden></div>
    <button type="button" class="leiser-link kennzahl-mehr-knopf nur-unter-720"
            id="mehrstatistik" aria-expanded="false" aria-controls="kennzahlen" hidden>
      <?= ui_symbol('winkel') ?><span>Weitere Statistik</span>
    </button>

    <div id="rangemap" class="geo" hidden></div>

    <section class="karte karte-treffer">
      <div class="karte-kopf">
        <h2 class="karte-titel">Einsätze</h2>
        <span class="karte-zahl" id="einsatzzahl"></span>
        <?php /* Sortieren über dasselbe Blatt wie auf der Suchseite:
                 auf dem Handy der einzige Weg zu einer anderen Ordnung, am
                 Desktop ein Aufklappmenü neben dem Tabellenkopf. */ ?>
        <div class="aktionen sortieren-aktion">
          <button type="button" class="karte-aktion karte-aktion-blau"
                  data-blatt="sortblatt" aria-expanded="false" aria-controls="sortblatt">
            <?= ui_symbol('sortieren') ?><span id="sortlabel">Datum</span>
          </button>
          <div class="blatt" id="sortblatt" hidden>
            <div class="blatt-griff" aria-hidden="true"></div>
            <h2 class="blatt-titel">Sortieren</h2>
            <div class="blatt-liste" id="sortliste"></div>
            <button type="button" class="knopf knopf-leise blatt-abbrechen" data-blatt-zu>
              <span>Abbrechen</span></button>
          </div>
        </div>
      </div>
      <div class="karte-inhalt">
        <?php /* Solange nach den gezeigten Zeilen der übrige Zeitraum
                 geöffnet wird: Pins der Karte und die Kennzahlen
                 aus geschützten Angaben kommen erst danach. */ ?>
        <?= ui_ladeplatz('Weitere geschützte Angaben werden geöffnet …', ['attr' => ' id="treffer-lade"']) ?>
        <p id="leer" class="feld-hinweis" hidden>In diesem Zeitraum sind keine Einsätze erfasst.</p>
        <?php /* Ab 720 px die Tabelle im eigenen Scrollbehälter, darunter die
                 dreizeilige Kachel mit Artzeichen und Datum — beide aus
                 demselben Zeilenbestand (missiontable.js). */ ?>
        <div class="tabelle-scroll nur-ab-720">
          <table class="tabelle" id="rangetable" hidden>
            <thead></thead>
            <tbody id="rangebody"></tbody>
          </table>
        </div>
        <div class="kachelliste nur-unter-720" id="rangekacheln"></div>
      </div>
    </section>
<?php ui_geruest_ende(); ?>
<?php ui_krypto_bootstrap(); ?>
<script src="<?= asset('assets/patient.js') ?>"></script>
<?php /* Vorspann der Einsatztabelle (Artsymbole, Typsymbole, Katalogspalten)
         — an EINER Stelle, ui_tabellen_bootstrap() in ui.php.
         Er muss VOR assets/missiontable.js stehen. */
      ui_tabellen_bootstrap(); ?>
<script src="<?= asset('assets/missiontable.js') ?>"></script>
<script src="<?= asset('assets/vendor/leaflet/leaflet.js') ?>"></script>
<script src="<?= asset('assets/map_fullscreen.js') ?>"></script>
<script src="<?= asset('assets/map_layers.js') ?>"></script>
<?php /* geo.js liefert das Standort-Haus und die Farben aus den
         Token — dieselbe Quelle wie auf Tages- und Einsatzkarte. */ ?>
<script src="<?= asset('assets/geo.js') ?>"></script>
<script<?= kopf_nonce_attr() ?>>
const JAHR  = <?= json_js($jahr) ?>;
const MONAT = <?= json_js($monat) ?>;

// Karte bleibt ausgeblendet (CSS [hidden]), bis feststeht, dass mindestens
// ein Pin gezeichnet wird — preferCanvas fuer performantes Rendering bei
// mehreren hundert Einsaetzen.
/* Die Karte entsteht ueber EdKarte.anlegen().
 *
 * DER AUSGANGSAUSSCHNITT STEHT, BEVOR EIN PIN DAZUKOMMT — EdKarte setzt ihn
 * als erstes, vor den Ebenen. Ohne ihn gilt die Karte als "noch nicht
 * bereit": Leaflet nimmt eine Ebene dann zwar entgegen, stellt sie aber
 * zurueck (whenReady) und rechnet ihre Bildschirmposition NICHT aus. Ein
 * spaeteres setStyle() auf so einen Pin scheitert mit "this._point is
 * undefined" — genau das stand beim Aufbau der Zeitraumansicht in der
 * Browser-Konsole, weil die Hervorhebung nach jedem Neuzeichnen der Tabelle
 * ueber alle Pins laeuft, waehrend fitBounds() erst danach kommt.
 * Der Ausschnitt ist ein Platzhalter; fitBounds() ueberschreibt ihn, sobald
 * die Pins stehen.
 *
 * `preferCanvas` geht als `leaflet` durch: mehrere hundert Pins. Es ist die
 * einzige Leaflet-Option im ganzen Bestand, und sie gilt nur hier. */
const map = EdKarte.anlegen('rangemap',
  { mitte: [48.5, 10.5], zoom: 7, leaflet: { preferCanvas: true } });

let missions = [];
let bases    = [];        // Standorte der Diensttage des Zeitraums
let fixierteMid = null;   // per Klick festgesetzte Einsatz-ID oder null

/* Diensttage des Zeitraums, gesamt und nach Art (api/range.php). Sie zaehlen
   auch Diensttage OHNE Einsatz mit und sind der Divisor der Durchschnitte —
   deshalb kommen sie aus der Datenbank und nicht aus der Einsatzliste. */
let tageGesamt = 0;
let tageArt = { air: 0, ground: 0, neutral: 0 };
/* Welche Faehigkeiten die LUFT-Diensttage des Zeitraums tragen. Aus
   api/range.php, nicht aus der Einsatzliste gerechnet — der Unterschied
   ist der ganze Punkt: „null Windeneinsaetze" ist etwas anderes als „Winde
   nicht eingerichtet". Vorgabe `false`, damit eine alte Antwort ohne den
   Schluessel die Kacheln versteckt statt sie falsch zu zeigen. */
let faehig = { winch: false, bergwacht: false };

/* Tableiste und gewaehlte Ansicht.
 *
 * `tabsAn` sagt, ob es ueberhaupt etwas zu waehlen gibt: nur wenn im Zeitraum
 * BEIDE Arten vorliegen. `ansicht` ist dann der gewaehlte Tab; ohne Tableiste
 * ist es die eine vorhandene Art und bestimmt allein die BESCHRIFTUNG — die
 * Ansicht zeigt in diesem Fall alles, auch die neutralen Diensttage. */
let tabsAn = false;
let ansicht = 'mix';

/* FARBEN AUS DEN TOKEN. Sie kommen aus :root, wie in geo.js. Die Hervorhebung ist ORANGE,
   nicht ROT: Rot heißt in dieser Oberfläche „Aufmerksamkeit" (Fehler,
   Löschen), und ein Höchstwert ist kein Fehler. */
const _wurzel = getComputedStyle(document.documentElement);
const token = n => _wurzel.getPropertyValue(n).trim();
const FARBE_HERVOR = token('--orange');
const FARBE_NORMAL = token('--blau');

/* Alle Pins in EINER Ebene. Der Tab filtert die Karte mit, und eine
   Ebene laesst sich leeren, ohne die Karte selbst anzufassen. */
const pinLayer = L.layerGroup().addTo(map);

/* Formatierung und Ortsauswertung teilen sich beide Uebersichten; die
 * Definitionen stehen in assets/missiontable.js.
 *
 * WARUM TAG UND DAUER WEITER VON DORT KOMMEN und nicht unmittelbar aus
 * EdFormat: `fmtTag` und `fmtDur` sind dort nur Weiterleitungen -- aber
 * sie tragen den LEERWERT der Tabelle ('' fuer den Tag, 'kein Ende' fuer
 * die Dauer). Wer hier EdFormat.tag/.dauer naehme, muesste ihn ein
 * zweites Mal hinschreiben, und die beiden Uebersichten liefen beim
 * naechsten Mal auseinander.
 *
 * Die vier Zuweisungen lesen `EdMissionTable` zur LADEZEIT. Das traegt:
 * `assets/missiontable.js` steht als <script src> ueber diesem Block, sein
 * `const EdMissionTable = (() => { ... })()` ist beim Auswerten dieser
 * Zeilen also fertig. Nachgesehen nach dem Umbau von missiontable.js --
 * `fmtTag`, `fmtDur`, `esc` und `extractOrt` stehen dort weiterhin in der
 * Rueckgabe. */
const esc        = EdMissionTable.esc;
const fmtTag     = EdMissionTable.fmtTag;
const fmtDur     = EdMissionTable.fmtDur;
const extractOrt = EdMissionTable.extractOrt;
function fmtDe1(n){ return n.toFixed(1).replace('.', ','); }

/* ====================================================================
 * KACHELN JE TAB.
 *
 * Die Beschriftungen sind tababhaengig: Der Luftrettungs-Tab behaelt die
 * gewohnte Flugterminologie, die uebrigen sprechen neutral. Fuer eine rein
 * luftgebundene Nutzung aendert sich an der Auswertung damit nichts — genau
 * das ist der Zweck.
 *
 * Ein Eintrag je Kachel:
 *   id       Kennung, nur fuer die Hervorhebung und zum Wiederfinden
 *   label    Beschriftung (tababhaengig — deshalb steht sie HIER und nicht
 *            einmal im HTML)
 *   text     (k) => Anzeigewert; `k` sind die einmal gerechneten Kennzahlen
 *   extrem   Name des Extremwerts in `k`; macht die Kachel anklickbar und
 *            verknuepft sie mit ihrem Traeger-Einsatz
 *   nurWenn  (liste, faehig) => bool, datengetriebene Sichtbarkeit.
 *            `liste` ist die GEFILTERTE Einsatzliste der Ansicht, `faehig`
 *            die Faehigkeiten der Luft-Diensttage des GANZEN Zeitraums.
 *            Wer ueber Vorhandensein statt ueber Zaehlung entscheidet,
 *            nimmt das zweite — es steht auch dann, wenn kein Einsatz die
 *            Sache je ausgeloest hat.
 * ================================================================== */

/* Ein Eintrag je Kachel — mit GETRENNTER EINHEIT:
     wert     (k) => Zahl als Text, OHNE Einheit
     einheit  (k) => "km" | "h" | "m" | "" — sie wird kleiner gesetzt
   Der Baustein (ui_kennzahl / .kennzahl-einheit) setzt die Einheit
   kleiner, und das geht nur, wenn sie ein eigenes Element ist. */

/* SUMMEN OHNE NACHKOMMA, EINZELWERTE MIT („486 km" für die Summe,
   „61,0 km" für die längste Strecke). Eine Summe über Dutzende Einsätze auf
   100 m genau anzugeben behauptet eine Genauigkeit, die die Einzelwerte nicht
   haben — dieselbe Regel wie im Kopf der Trefferliste.

   DIE RECHNUNG STEHT IN DER ZENTRALE `EdFormat`
   (assets/format.js), nicht hier: `EdFormat.km(m, { einheit: false })`
   fuer den Einzelwert, `EdFormat.kmSumme(m)` fuer die Summe. Den
   Tausenderpunkt bringt `kmSumme()` mit, damit „1.633" nicht als Kommazahl
   gelesen wird.

   OHNE LEERWERT, und das ist nachgesehen statt angenommen: Die Einzelwerte
   stehen hinter `k.maxKm.wert != null`, die Summe rechnet auf `k.km`, das
   bei 0 beginnt und eine Zahl bleibt. Ein Leerwert waere hier eine Antwort
   auf einen Fall, den es nicht gibt. */
function wertGanz(n){ return Number(n).toLocaleString('de-DE'); }

/* Die acht Kacheln des bodengebundenen Rettungsdienstes. Höchster Einsatzort
   und Windenzahlen fehlen hier, weil sie sich über beide Arten nicht sinnvoll
   addieren lassen.

   MOBIL SICHTBAR sind die vier mit `mobil: true` — und das sind NICHT
   einfach die ersten vier: Für den Boden zählen Einsätze, Diensttage,
   Einsatzkilometer und die längste Einsatzdauer, für die Luft die
   Winden-Cycles statt des Durchschnitts. Die Auswahl steht deshalb an der
   Kachel und nicht als Positionsregel im Erzeuger. */
const KACHELN_BODEN = [
  { id: 'missioncount', label: 'Einsätze',   mobil: true,      wert: k => String(k.n) },
  { id: 'tage',         label: 'Diensttage', mobil: true,      wert: k => String(k.tage) },
  { id: 'avgmissions',  label: 'Ø Einsätze / Diensttag',       wert: k => k.tage > 0 ? fmtDe1(k.n / k.tage) : '–' },
  { id: 'secondary',    label: 'Sekundärtransporte',           wert: k => String(k.sek) },
  /* Die einzige Kachel, die es in der Luftansicht NICHT gibt,
     obwohl der Haken auch luftgebunden zur Verfügung steht. */
  { id: 'fehl',         label: 'Fehleinsätze',                 wert: k => String(k.fehl) },
  { id: 'totalkm',      label: 'Einsatzkilometer gesamt', mobil: true,
    wert: k => EdFormat.kmSumme(k.km), einheit: 'km' },
  { id: 'maxkm',        label: 'Längste Einsatzstrecke',  extrem: 'maxKm',
    wert: k => k.maxKm.wert != null ? EdFormat.km(k.maxKm.wert, { einheit: false }) : '–',
    einheit: k => k.maxKm.wert != null ? 'km' : '' },
  /* OHNE Einheit: fmtDur() liefert „1h 28min" — die Einheit steckt schon im
     Wert. Das Mockup schreibt „0:58 h"; die Anwendung schreibt Dauern
     als „52min" / „1h 28min", und diese Schreibweise gilt (dieselbe
     dokumentierte Abweichung wie auf der Einsatzansicht). */
  { id: 'maxdauer',     label: 'Längste Einsatzdauer',    extrem: 'maxDauer', mobil: true,
    wert: k => k.maxDauer.wert != null ? fmtDur(k.maxDauer.wert) : '–' }
];

/* GEMISCHT ZEIGT VIER — das ist die Funktionsänderung dieses Pakets.
   „Gemischt" teilt den Bodensatz mit acht nicht; über beide Arten hinweg
   sind Kilometer, Dauern und Fehleinsätze aber Äpfel und Birnen: Eine
   Flugstrecke von 61 km und eine Fahrstrecke von 12 km stehen für ganz
   verschiedene Einsätze, und ihre Summe beantwortet keine Frage, die jemand
   stellt. Was über beide Arten trägt, sind Anzahl, Diensttage, ihr
   Verhältnis und die Sekundärtransporte. Die übrigen Zahlen stehen
   unverändert in den beiden Artenansichten. */
const KACHELN_GEMISCHT = KACHELN_BODEN.slice(0, 4).map(d => ({ ...d, mobil: true }));

/* Die zehn Kacheln der Luftrettung — unverändert in Beschriftung und Umfang. Die beiden Windenkacheln stehen am ENDE, weil sie als einzige
   verschwinden können: eine Lücke mitten im Raster wäre schwerer zu lesen als
   eine kürzere letzte Reihe. */
const KACHELN_LUFT = [
  { id: 'missioncount', label: 'Einsätze',  mobil: true,       wert: k => String(k.n) },
  { id: 'tage',         label: 'Flugtage',  mobil: true,       wert: k => String(k.tage) },
  { id: 'avgmissions',  label: 'Ø Einsätze / Flugtag',         wert: k => k.tage > 0 ? fmtDe1(k.n / k.tage) : '–' },
  { id: 'secondary',    label: 'Sekundärtransporte',           wert: k => String(k.sek) },
  { id: 'totalkm',      label: 'Flugkilometer gesamt', mobil: true,
    wert: k => EdFormat.kmSumme(k.km), einheit: 'km' },
  { id: 'maxkm',        label: 'Längste Flugstrecke',   extrem: 'maxKm',
    wert: k => k.maxKm.wert != null ? EdFormat.km(k.maxKm.wert, { einheit: false }) : '–',
    einheit: k => k.maxKm.wert != null ? 'km' : '' },
  { id: 'maxdauer',     label: 'Längste Einsatzdauer',  extrem: 'maxDauer',
    wert: k => k.maxDauer.wert != null ? fmtDur(k.maxDauer.wert) : '–' },
  { id: 'maxhoehe',     label: 'Höchster Einsatzort',   extrem: 'maxHoehe',
    wert: k => k.maxHoehe.wert != null ? wertGanz(k.maxHoehe.wert) : '–',
    einheit: k => k.maxHoehe.wert != null ? 'm' : '' },
  /* NACH FAEHIGKEIT, NICHT NACH ZAEHLUNG.
     Mit `liste.some(m => m.winch)` hieße es: keine Winde geflogen, keine
     Kachel — und damit wäre „null Windeneinsätze" von „Winde nicht
     eingerichtet" nicht zu unterscheiden. Das eine ist eine Aussage über
     den Dienst, das andere eine über die Stammdaten, und der Auftraggeber
     will die erste. Trägt ein Luft-Diensttag des Zeitraums die Fähigkeit,
     steht die Kachel — auch mit dem Wert 0. Trägt keiner sie, fehlt sie.

     Die Fähigkeit ist am Diensttag EINGEFROREN; ein später
     abgewähltes Windenrettungsmittel nimmt einem vergangenen Zeitraum seine
     Kachel deshalb nicht weg. */
  { id: 'winchcycles',  label: 'Winden-Cycles', mobil: true,   wert: k => String(k.winden),
    nurWenn: (liste, f) => f.winch },
  { id: 'avgwinch',     label: 'Ø Winden-Cycles / Flugtag',
    wert: k => k.tage > 0 ? fmtDe1(k.winden / k.tage) : '–',
    nurWenn: (liste, f) => f.winch }
];

const KACHELSATZ = { air: KACHELN_LUFT, ground: KACHELN_BODEN, mix: KACHELN_GEMISCHT };

/* Spalten je Satz („Spaltenzahl folgt dem Satz"). Vier Kacheln in vier
   Spalten, acht in zwei Reihen zu vier, zehn in zwei Reihen zu fünf — so
   bleibt keine Reihe halb leer. Gilt erst ab 720 px; darunter sind es
   immer zwei. */
const SPALTEN_JE_SATZ = { air: 5, ground: 4, mix: 4 };

/* Alle Kennzahlen in EINEM Durchlauf. Fast alle kommen unverschluesselt aus
 * api/range.php, sind also sofort verfuegbar — unabhaengig von der lokalen
 * Entschluesselung der geschuetzten Felder (Ort/Alter/Diagnose). Die
 * Ausnahme ist die hoechste Ortshoehe: Sie liegt im pat_blob und steht erst
 * nach dem Entschluesseln in `site_ele_m`; vorher bleibt sie leer.
 *
 * Gleichstand bei den Extremwerten: Es gewinnt der zuerst gefundene Einsatz —
 * api/range.php liefert ORDER BY started_at, also der zeitlich frueheste.
 * Deshalb strikt "grösser als" statt "grösser gleich" vergleichen. */
function rechne(liste, tage){
  const k = { n: liste.length, tage: tage, winden: 0, km: 0, sek: 0, fehl: 0,
              maxKm:    { mid: null, wert: null },
              maxDauer: { mid: null, wert: null },
              maxHoehe: { mid: null, wert: null } };
  liste.forEach(m => {
    k.winden += m.winch_cycles || 0;
    k.km     += m.distance_m || 0;
    if (m.secondary)   { k.sek++; }
    if (m.false_alarm) { k.fehl++; }
    if (m.distance_m != null && (k.maxKm.wert == null || m.distance_m > k.maxKm.wert)) {
      k.maxKm = { mid: m.id, wert: m.distance_m };
    }
    if (m.duration_s != null && (k.maxDauer.wert == null || m.duration_s > k.maxDauer.wert)) {
      k.maxDauer = { mid: m.id, wert: m.duration_s };
    }
    if (m.site_ele_m != null && (k.maxHoehe.wert == null || m.site_ele_m > k.maxHoehe.wert)) {
      k.maxHoehe = { mid: m.id, wert: m.site_ele_m };
    }
  });
  return k;
}

/* Baut das Kachelraster neu auf. NEU AUFBAUEN statt beschriften: Welche
 * Kacheln es gibt, hängt an der Ansicht und am Bestand — ein fester Satz im
 * HTML müsste dieselbe Entscheidung ein zweites Mal treffen, und die
 * Ereignisse der Extremwert-Kacheln hängen an Elementen, die es je nach
 * Ansicht gar nicht gibt. Die Ereignisse werden deshalb hier vergeben, beim
 * Erzeugen.
 *
 * Das Markup ist dasselbe wie in ui_kennzahl() (ui.php) — hier von Hand
 * nachgebaut, weil die Kacheln erst im Browser entstehen. Wer den Baustein
 * ändert, ändert BEIDE Stellen.
 */
function zeichneStatistik(liste, tage){
  const k    = rechne(liste, tage);
  const grid = document.getElementById('kennzahlen');
  grid.innerHTML = '';
  grid.className = 'kennzahl-raster kennzahl-raster-' + SPALTEN_JE_SATZ[ansicht];

  const satz = KACHELSATZ[ansicht].filter(def => !def.nurWenn || def.nurWenn(liste, faehig));

  /* MOBIL VIER. Welche vier, sagt die Kachel selbst (`mobil`). Fällt eine
     davon am Bestand weg — die Winden-Cycles in einem Zeitraum, dessen
     Luft-Diensttage die Winde gar nicht tragen —, rückt die nächste des
     Satzes nach: Vier Kacheln füllen zwei Reihen zu zweit, drei ließen
     eine halbe Reihe leer. Das steht so nicht im Konzept; dort ist der
     Fall „Luftansicht ohne Winde" nicht bedacht. */
  const vorn = satz.filter(d => d.mobil);
  while (vorn.length < 4 && vorn.length < satz.length) {
    const naechste = satz.find(d => !vorn.includes(d));
    if (!naechste) { break; }
    vorn.push(naechste);
  }
  const mobilSatz = vorn.slice(0, 4);

  satz.forEach(def => {
    const tile = document.createElement('div');
    tile.className = 'kennzahl' + (mobilSatz.includes(def) ? '' : ' kennzahl-mehr');
    tile.dataset.kachel = def.id;

    const wert = document.createElement('p');
    wert.className = 'kennzahl-wert';
    wert.textContent = def.wert(k);
    const einheit = typeof def.einheit === 'function' ? def.einheit(k) : (def.einheit || '');
    if (einheit) {
      const e = document.createElement('span');
      e.className = 'kennzahl-einheit';
      e.textContent = einheit;
      wert.appendChild(e);
    }

    const lab = document.createElement('p');
    lab.className = 'kennzahl-label';
    lab.textContent = def.label;

    tile.appendChild(wert);
    tile.appendChild(lab);

    /* Extremwert-Kacheln behalten ein eigenes Verhalten: OHNE Kandidat
       bleiben sie stumm statt zu verschwinden — sie zeigen
       einen Gedankenstrich und sind nicht anklickbar. MIT Kandidat tragen
       sie den Punkt oben rechts und den TAG in der Beschriftung:
       „Längste Flugstrecke · 14.08." beantwortet die Frage „welcher
       Einsatz war das?" schon vor dem Klick. */
    if (def.extrem && k[def.extrem].mid != null) {
      const traeger = missions.find(m => m.id === k[def.extrem].mid);
      if (traeger) {
        const tag = document.createElement('span');
        tag.className = 'kennzahl-tag';
        /* Kurz: „14.08." — das Jahr steht im Seitentitel. OHNE Leerwert,
           weil keiner ankommt: `day` stammt aus api/range.php und damit aus
           `days.day` (DATE NOT NULL), ist also immer ein gueltiger ISO-Tag. */
        tag.textContent = ' · ' + EdFormat.tagKurz(traeger.day);
        lab.appendChild(tag);
      }
      tile.dataset.mid = k[def.extrem].mid;
      tile.classList.add('kennzahl-extrem');
      if (k[def.extrem].mid === fixierteMid) { tile.classList.add('aktiv'); }
      verdrahteExtremKachel(tile);
    }
    grid.appendChild(tile);
  });
  grid.hidden = satz.length === 0;

  /* „Weitere Statistik (n)" — nur mobil, und nur wenn es etwas zu zeigen gibt.
     In der gemischten Ansicht sind es vier von vier, der Knopf entfällt. */
  const knopf   = document.getElementById('mehrstatistik');
  const verdeckt = satz.length - mobilSatz.length;
  knopf.hidden = verdeckt <= 0;
  knopf.querySelector('span').textContent = 'Weitere Statistik (' + verdeckt + ')';
  setzeMehrStatistik(mehrOffen);
}

let mehrOffen = false;
function setzeMehrStatistik(offen){
  mehrOffen = offen;
  const grid  = document.getElementById('kennzahlen');
  const knopf = document.getElementById('mehrstatistik');
  grid.classList.toggle('kennzahl-raster-offen', offen);
  knopf.setAttribute('aria-expanded', offen ? 'true' : 'false');
  knopf.classList.toggle('offen', offen);
}
document.getElementById('mehrstatistik')
        .addEventListener('click', () => setzeMehrStatistik(!mehrOffen));

/* Hervorhebung des Traeger-Einsatzes: ueberfahren zeigt, klicken setzt fest.
 * Die Kacheln entstehen bei jedem Zeichnen neu, die Ereignisse also auch —
 * eine Delegation am Raster koennte `mouseenter` nicht nutzen (es steigt
 * nicht auf), und `mouseover` feuert zusaetzlich bei jedem Wechsel zwischen
 * Wert und Beschriftung innerhalb derselben Kachel. */
function verdrahteExtremKachel(tile){
  const mid = Number(tile.dataset.mid);
  tile.addEventListener('mouseenter', () => wendeHervorhebungAn(mid));
  tile.addEventListener('mouseleave', () => wendeHervorhebungAn(fixierteMid));
  tile.addEventListener('click', () => {
    if (fixierteMid === mid) { loeseFixierung(); return; }
    document.querySelectorAll('.kennzahl.aktiv').forEach(t => t.classList.remove('aktiv'));
    fixierteMid = mid;
    tile.classList.add('aktiv');
    /* Die Zeile erst in die Anzeige holen: Wegen der Seitengrenze steht
       sie nicht sicher da. zeigeEinsatz() zeichnet dafür neu, und
       onAfterDraw wendet die Festsetzung von oben an. */
    tabelle.zeigeEinsatz(mid);
    wendeHervorhebungAn(mid);
    const zeile = document.querySelector(`#rangebody tr[data-mid="${mid}"]`);
    if (zeile) { zeile.scrollIntoView({ block: 'center', behavior: 'smooth' }); }
  });
}

// Wendet den zur angegebenen Einsatz-ID gehoerenden Hervorhebungszustand auf
// Tabellenzeile und Karten-Pin an (mid === null loescht jede Hervorhebung).
// Einzige Stelle, die Hervorhebung anwendet — kein Aufaddieren von Klassen.
function wendeHervorhebungAn(mid){
  /* Tabelle UND Kacheln: Unter 720 px steht dieselbe Liste als Kachelsatz,
     und eine Hervorhebung, die nur die Tabelle kennt, ginge dort ins Leere. */
  document.querySelectorAll('.hl-extrem').forEach(el => el.classList.remove('hl-extrem'));
  if (mid != null) {
    document.querySelectorAll(`#rangebody tr[data-mid="${mid}"], #rangekacheln [data-mid="${mid}"]`)
            .forEach(el => el.classList.add('hl-extrem'));
  }
  missions.forEach(m => {
    if (!m._marker) return;   // regulaer: keine Koordinaten oder Inhaltsschluessel gesperrt
    if (mid != null && m.id === mid) {
      m._marker.setStyle({ fillColor: FARBE_HERVOR, radius: 9 });
      m._marker.bringToFront();
    } else {
      m._marker.setStyle({ fillColor: FARBE_NORMAL, radius: 6, weight: 2, color: '#fff' });
    }
  });
}

function loeseFixierung(){
  if (fixierteMid == null) return;
  fixierteMid = null;
  document.querySelectorAll('.kennzahl.aktiv').forEach(t => t.classList.remove('aktiv'));
  wendeHervorhebungAn(null);
}

document.addEventListener('click', ev => {
  if (ev.target.closest('.kennzahl')) { return; }    // Kacheln haben eigene Logik
  if (ev.target.closest('.leaflet-marker-icon, .leaflet-interactive')) { return; }
  loeseFixierung();
});

/* Die Trefferliste selbst (Spalten, Sortierung, Zeilenaufbau, Klick auf die
 * Zeile) steckt in assets/missiontable.js und wird mit suche.php geteilt.
 * Hier bleibt nur, was zu dieser Seite gehoert: das Ein-/Ausblenden von
 * Tabelle und Leermeldung sowie die Hervorhebung aus den Extremwert-Kacheln,
 * die nach jedem Neuzeichnen erneut angewendet werden muss — die Zeilen sind
 * dann neu und haetten ihre Markierung sonst verloren.
 */
const tabelle = EdMissionTable.erzeuge({
  table: document.getElementById('rangetable'),
  /* Unter 720 px die Kachel statt der Tabelle — mit Artzeichen und Datum,
     weil die Einsätze aus verschiedenen Tagen kommen. Beide Formen
     entstehen aus demselben Zeilenbestand; welche zu sehen ist, sagt das
     Stylesheet. */
  kacheln: document.getElementById('rangekacheln'),
  kachelOpts: { artDatum: true, knapp: true },
  sortKey: 'day', sortAsc: true,
  /* HOECHSTENS 200 ZEILEN AUF EINMAL — dieselbe Grenze wie in der Suche.
     Bis hierher zeichnete diese Seite jede Zeile des Zeitraums: Der
     Messstand brauchte für ein Jahr mit rund 4000 Einsätzen 42 s bis 88 s
     bis zur ersten Zeile, je nach Rechner, und die Suche über den ganzen
     Bestand daneben keine 6 s. Begrenzt ist nur die TABELLE (und unter 720
     px die Kacheln). Die Kopfzahl, die km-Summe, die Statistik-Kacheln und
     die Karte rechnen weiter über den ganzen Zeitraum — die Karte zeichnet
     alle Pins, auch die der Zeilen, die noch nicht dastehen. Das ist
     Absicht: Der Zeitraum ist der Rahmen, die Tabelle nur seine Liste. */
  seite: 200,
  /* Das mobile Sortierblatt und seine Beschriftung baut das Modul. Ein
     Klick darin muss zeichnen; setSort() allein zeichnet nicht. */
  sortblatt: document.getElementById('sortliste'),
  sortlabel: document.getElementById('sortlabel'),
  onAfterDraw: (gesamt, gezeigt, zeilen) => {
    document.getElementById('leer').hidden = gesamt > 0;
    document.getElementById('rangetable').hidden = gesamt === 0;

    /* Kopf der Einsatzkarte: Zahl und km-Summe. Anders als
       auf der Suchseite steht hier NIE „n von m": Der Zeitraum ist der
       Rahmen, nicht ein Filter über einem größeren Bestand — die Artenwahl
       daneben sagt schon, welcher Ausschnitt gemeint ist. Wegen der
       Seitengrenze steht wie dort „200 angezeigt" dahinter, sobald die
       Tabelle weniger zeigt, als der Zeitraum hat: Zahl und Summe bleiben
       die des ganzen Zeitraums, und das soll man nicht raten müssen. */
    const km = zeilen.reduce((sum, m) => sum + (m.distance_m || 0), 0);
    const teile = [String(gesamt)];
    /* Ganze Kilometer, wie in der Suche: Die Summe über Dutzende Einsätze auf
       100 m genau anzugeben behauptet eine Genauigkeit, die keine Aussage
       trägt. Gerechnet wird in `EdFormat.kmSumme()`; die Einheit bleibt
       hier, weil die Zentrale die nackte Zahl liefert. Kein Leerwert: `km`
       ist eine Summe und steht hinter `km > 0`. */
    if (km > 0) { teile.push(EdFormat.kmSumme(km) + ' km'); }
    if (gezeigt < gesamt) { teile.push(`${gezeigt} angezeigt`); }
    document.getElementById('einsatzzahl').textContent = teile.join(' · ');

    wendeHervorhebungAn(fixierteMid);
  }
});


/* ====================================================================
 * Tabs nach Art (Abschnitt 3.7.1).
 *
 * Die Tableiste erscheint NUR, wenn im Zeitraum beide Arten vorliegen —
 * ein einzelner Tab waere eine Wahl ohne Alternative. Liegt nur eine Art vor,
 * bestimmt sie allein die Beschriftung der Kacheln; gezeigt wird trotzdem
 * ALLES, einschliesslich der Einsaetze neutraler Diensttage. Sonst fehlten sie
 * in der einzigen Ansicht, die es dann gibt.
 * ================================================================== */

/** Die Einsaetze der gewaehlten Ansicht (Kacheln, Tabelle und Karte). */
function gefiltert(){
  if (!tabsAn) { return missions; }
  if (ansicht === 'air')    { return missions.filter(m => m.kind === 'air'); }
  if (ansicht === 'ground') { return missions.filter(m => m.kind === 'ground'); }
  return missions;   // „Gemischt" enthaelt auch die neutralen Diensttage
}

/** Divisor der Durchschnitte: die Diensttage der gewaehlten Ansicht. */
function tageDerAnsicht(){
  if (!tabsAn) { return tageGesamt; }
  if (ansicht === 'air')    { return tageArt.air; }
  if (ansicht === 'ground') { return tageArt.ground; }
  return tageGesamt;
}

/* Der Hinweis auf neutrale Diensttage. Er steht ueberall dort, wo
 * neutrale Diensttage MITGEZAEHLT werden — in „Gemischt" und in einer Ansicht
 * ohne Tableiste. In den beiden Artentabs nicht: Dort sind sie nicht dabei,
 * und ein Hinweis auf etwas Nichtgezaehltes verwirrt mehr, als er erklaert. */
function zeigeNeutralHinweis(){
  const box   = document.getElementById('neutralhinweis');
  const dabei = !tabsAn || ansicht === 'mix';
  if (!dabei || tageArt.neutral === 0) { box.hidden = true; box.innerHTML = ''; return; }
  const n = tageArt.neutral;
  const text = (n === 1
      ? 'Ein Diensttag dieses Zeitraums ist mitgezählt, aber noch keiner Art zugeordnet'
      : `${n} Diensttage dieses Zeitraums sind mitgezählt, aber noch keiner Art zugeordnet`)
    + ' — ihnen fehlt Standort oder Rettungsmittel.';
  /* Gebaut wird er hier, weil erst die Antwort weiss, ob der Hinweis noetig
     ist. Der Knopf bleibt von Hand geschrieben: Zu ui_knopf() gibt es kein
     JS-Gegenstueck. Er geht unmaskiert durch, genau wie beim PHP-Baustein.
     */
  box.innerHTML = EdHtml.meldung('warn', text, {
    knopf: '<a class="knopf knopf-neutral" href="nachbearbeitung.php">'
         + '<span>Zuordnung nachtragen</span></a>'
  });
  box.hidden = false;
}

/** Segmentwahl anzeigen und den aktiven Punkt setzen. */
function zeichneSegment(){
  const wahl = document.getElementById('artwahl');
  /* Die Wahl erscheint NUR, wenn im Zeitraum beide Arten vorliegen —
     ein einzelnes Segment wäre eine Wahl ohne Alternative. */
  wahl.hidden = !tabsAn;
  if (!tabsAn) { return; }
  wahl.querySelectorAll('input[type="radio"]').forEach(r => {
    r.checked = r.value === ansicht;
  });
}

/* IN STUECKEN ZEICHNEN. Ein Jahr mit 4071 Einsaetzen war EINE Aufgabe von 2,7
 * bis 3,8 s (Messstand, Drossel 6×): erste Zeichnung, Entschluesseln aller
 * Einsaetze, zweite Zeichnung mit Tabelle, Statistik und 4071 Pins. So lange
 * stand die Seite — die erste Zeile war laengst im DOM, aber nicht zu sehen,
 * und kein Klick kam an. Deshalb darf der Browser vor und nach dem
 * Entschluesseln ein Bild zeichnen, und die Karte kommt jedes Mal ein Bild
 * nach der Tabelle. Keine Aufgabe dauert mehr laenger als rund 0,7 s, und die
 * Tabelle ist nach 3,7 s statt 5,8 s zu sehen (Median aus fuenf Laeufen). DER
 * PREIS: Fertig ist die Seite rund 0,7 s spaeter (7,0 statt 6,3 s) — die
 * Bilder dazwischen kosten Zeit. Das ist gewollt: Wer die Seite oeffnet, will
 * zuerst die Liste.
 *
 * Das Abwarten eines Bildes steht in `EdHtml.naechstesBild()`,
 * weil die Suche es ebenso braucht. */

/* DIE KARTE EIN BILD SPAETER — und nur die letzte, die bestellt ist. Wechselt
 * der Tab in der Luecke, zeichnet zeichne() die Karte der neuen Ansicht
 * sofort; die bestellte kaeme danach und legte die Pins der alten darueber.
 * Der Zaehler verwirft sie. Die Hervorhebung einer Extremwert-Kachel geht
 * auf die neuen Pins mit: onAfterDraw hat sie auf die alten gelegt. */
let kartenLauf = 0;
async function karteNachBild(liste){
  const lauf = ++kartenLauf;
  await EdHtml.naechstesBild();
  if (lauf !== kartenLauf) { return; }
  zeichneKarte(liste);
  if (fixierteMid != null) { wendeHervorhebungAn(fixierteMid); }
}

/** Alles neu zeichnen, was am Tab haengt: Kacheln, Tabelle, Karte, Hinweis.
 *  `{ karteDanach: true }`: die Karte erst nach dem naechsten Bild. */
function zeichne(o){
  const liste = gefiltert();
  zeichneSegment();
  zeigeNeutralHinweis();
  /* Die Spaltensichtbarkeit der Tabelle richtet sich nach DIESER Liste — mit EINER Ausnahme: Winde und Bergwacht folgen der
     FAEHIGKEIT, nicht dem Bestand. Die Kacheln oben machen es genauso;
     `liste.some(m => m.winch)` zeigte auf derselben Seite die Kachel
     „Winden-Cycles" und keine Windenspalte, sobald im Zeitraum niemand
     gewindet hat.

     IM BODENGEBUNDENEN TAB BLEIBEN BEIDE SPALTEN WEG, auch wenn ein
     bodengebundener Diensttag die Faehigkeit traegt. `faehig` zaehlt ohnehin
     nur die LUFT-Tage (api/range.php filtert auf `d.kind = 'air'`) — die
     ausdrueckliche Null hier sagt es trotzdem, damit der Tab nicht von einer
     Eigenschaft der Abfrage abhaengt, die man ihm nicht ansieht. */
  tabelle.setSpaltenBestand(liste);
  tabelle.setFaehigkeiten(ansicht === 'ground'
    ? { winch: false, bergwacht: false } : faehig);
  tabelle.setData(liste);
  zeichneStatistik(liste, tageDerAnsicht());
  if (o && o.karteDanach) { karteNachBild(liste); }
  else { zeichneKarte(liste); }
}

/* Karte neu bestuecken. Die Pins entstehen erst nach dem Entschluesseln —
 * vorher hat kein Einsatz Koordinaten, und die Karte bleibt ausgeblendet.
 * Beim Tabwechsel werden sie verworfen und neu gesetzt, statt sie zu
 * verstecken: Ein Pin, der nicht auf der Karte liegt, hat keine
 * Bildschirmposition, und ein spaeteres setStyle() aus der Hervorhebung
 * scheiterte daran ("this._point is undefined"). */
function zeichneKarte(liste){
  kartenLauf++;               // eine noch bestellte Karte ist damit ueberholt
  pinLayer.clearLayers();
  missions.forEach(m => { m._marker = null; });
  const bounds = [];

  /* DAS STANDORT-HAUS. Es steht auf jeder Karte, sobald Koordinaten vorliegen
     — und anders als die Einsatzorte braucht es dafür KEINEN
     Inhaltsschlüssel: Der Standort des Diensttags ist Klartext
     (api/range.php). Die Karte kann damit auch im gesperrten Zustand etwas
     zeigen; nur die Einsatzorte bleiben dann aus.

     In den beiden Artenansichten stehen nur die Standorte dieser Art: Eine
     Wache, an der in diesem Monat kein Hubschrauber stand, gehört nicht auf
     die Luftkarte. Standorte OHNE Art (neutrale Diensttage) bleiben immer
     stehen — sie könnten zu beidem gehören. */
  bases.forEach(b => {
    if (tabsAn && ansicht !== 'mix' && b.kind !== null && b.kind !== ansicht) { return; }
    EdGeo.markerStandort([b.lat, b.lon], b.name).addTo(pinLayer);
    bounds.push([b.lat, b.lon]);
  });

  liste.forEach(m => {
    if (m._lat == null) { return; }
    /* Der Einsatzort bleibt ein Kreis und wird kein Pin-Symbol: Auf einer
       Jahreskarte liegen Dutzende beieinander, und der Kreis lässt sich für
       die Hervorhebung aus einer Extremwert-Kachel einfärben und vergrößern —
       ein divIcon müsste dafür neu gebaut werden. */
    m._marker = L.circleMarker([m._lat, m._lon], {
      radius: 6, weight: 2, color: '#fff', fillColor: FARBE_NORMAL, fillOpacity: 1
    }).addTo(pinLayer).bindPopup(`${fmtTag(m.day)}<br>${esc(m._addr || '')}`);
    bounds.push([m._lat, m._lon]);
  });
  const karte = document.getElementById('rangemap');
  karte.hidden = bounds.length === 0;
  if (bounds.length) {
    // Die Karte war bis hierhin ausgeblendet (display:none) -> ihre Groesse
    // war beim Initialisieren unbekannt; invalidateSize() vor fitBounds ist
    // Pflicht, sonst bleiben die Kacheln grau oder falsch zugeschnitten.
    map.invalidateSize();
    /* PADDING NACH DER KARTENGROESSE, nicht als feste 30 px (Muster aus O3,
       index.php). Das Standort-Schild ist breiter als sein Anker: Liegt der
       Standort am Rand des Ausschnitts, ragte das Schild bei 390 px aus der
       Karte und legte sich über die Bedienknöpfe. Ein Achtel der Kantenlänge
       je Seite hält es drin — und bleibt bei jeder Breite verhältnismäßig.
       Leaflet erwartet L.point(x, y); ein vertauschtes Paar fraß in O3 fast
       die ganze Kartenhöhe (F-P3-Z). */
    const px = map.getSize();
    map.fitBounds(L.latLngBounds(bounds),
      { padding: L.point(px.x * 0.125, px.y * 0.125), maxZoom: 15 });
  }
}

/* Tabwechsel. Die Festsetzung aus einer Extremwert-Kachel wird dabei gelöst —
 * sie zeigte auf einen Einsatz, den der neue Tab womoeglich gar nicht
 * enthaelt. */
function setzeAnsicht(neu){
  if (!tabsAn || neu === ansicht) { return; }
  ansicht = neu;
  fixierteMid = null;
  zeichne();
  fragmentSchreiben();
}

/* DER TAB STEHT IM URL-FRAGMENT, nicht als Abfrageparameter — wie der
 * gesamte Filterzustand der Suche. Fragmente werden nicht an den Server
 * gesendet und landen damit nicht im Zugriffsprotokoll; ausserdem ist der Tab
 * eine Frage der Ansicht, nicht der Daten, die api/range.php liefert.
 * replaceState statt location.hash: sonst waechst die Chronik mit jedem
 * Tabwechsel. */
function fragmentSchreiben(){
  if (!tabsAn) { return; }
  history.replaceState(null, '', location.pathname + location.search + '#t=' + ansicht);
}

function fragmentLesen(){
  const p = new URLSearchParams(location.hash.replace(/^#/, ''));
  const t = p.get('t');
  // Ein Tab, den es in diesem Zeitraum nicht gibt, wird still verworfen —
  // ein geteilter Link kann aus einem Zeitraum mit beiden Arten stammen.
  if (tabsAn && (t === 'mix' || t === 'air' || t === 'ground')) { ansicht = t; }
}

/* Ein von Hand geaendertes oder eingefuegtes Fragment gilt auch dann, wenn die
 * Seite schon offen ist: Ein Wechsel von `#t=ground` auf `#t=air` ist fuer den
 * Browser KEINE neue Seite, es wird also nicht neu geladen. Ohne diese Zeile
 * stuende in der Adresszeile ein anderer Tab als auf dem Bildschirm. */
window.addEventListener('hashchange', () => {
  const vorher = ansicht;
  fragmentLesen();
  if (ansicht !== vorher) { fixierteMid = null; zeichne(); }
});

/* Die Segmentwahl ist eine Radiogruppe: Der Wechsel mit den Pfeiltasten
   kommt vom Browser. Gehorcht wird `change`, nicht `click` — sonst löste die
   Tastaturbedienung nichts aus. */
document.getElementById('artwahl').addEventListener('change', ev => {
  if (ev.target.name === 'art') { setzeAnsicht(ev.target.value); }
});

function zeigeFehler(msg){
  const box = document.getElementById('loaderror');
  /* Auftakt und Grund gehen durch EdHtml.meldung() -- dasselbe Markup wie
     ui_meldung_markup(). Der Auftakt wird dort maskiert; am Literal
     'Nicht geladen.' aendert das nichts. Und die Wortwahl bleibt: PHPs
     Vorgabe heisst 'Nicht gespeichert.', hier geht es ums Laden. */
  box.innerHTML = EdHtml.meldung('fehler', msg, { auftakt: 'Nicht geladen.' });
  box.hidden = false;
}

(async () => {
  let d;
  try {
    const url = 'api/range.php?y=' + encodeURIComponent(JAHR)
              + (MONAT ? '&m=' + encodeURIComponent(MONAT) : '');
    const res = await fetch(url);
    const txt = await res.text();
    try { d = JSON.parse(txt); }
    catch (e) {
      zeigeFehler(txt.replace(/<[^>]*>/g, ' ').trim().slice(0, 300) || ('HTTP ' + res.status));
      return;
    }
    if (d.error) { zeigeFehler(d.error + (d.meldung ? ': ' + d.meldung : '')); return; }
  } catch (e) { zeigeFehler(e.message); return; }

  missions = d.missions;
  bases      = d.bases || [];
  tageGesamt = d.tage || 0;
  tageArt = d.tage_art || { air: 0, ground: 0, neutral: 0 };
  faehig  = Object.assign({ winch: false, bergwacht: false }, d.faehigkeiten || {});

  /* Welche Ansicht es gibt, entscheiden die DIENSTTAGE des Zeitraums, nicht
     die Einsaetze: Ein bodengebundener Dienst ohne einen einzigen
     Einsatz ist trotzdem ein bodengebundener Dienst, und die Kachel
     „Diensttage" zaehlt ihn. */
  if (tageArt.air > 0 && tageArt.ground > 0) { tabsAn = true; ansicht = 'mix'; }
  else if (tageArt.air > 0)    { ansicht = 'air'; }
  else if (tageArt.ground > 0) { ansicht = 'ground'; }
  else { ansicht = 'mix'; }   // nur neutrale Diensttage oder gar keine
  fragmentLesen();

  /* Die Unterzeile trägt die Zahl der Diensttage nach — sie steht erst mit
     der Antwort fest (PHP kennt nur die Spanne). Die Zahl gilt für den
     ganzen Zeitraum und wechselt NICHT mit der Ansicht: Sie beschreibt den
     Zeitraum, nicht den Ausschnitt; wie viele Tage auf eine Art entfallen,
     sagt die Kachel „Diensttage". */
  document.getElementById('untertage').textContent =
    tageGesamt === 1 ? '1 Diensttag' : tageGesamt + ' Diensttage';

  zeichne({ karteDanach: true });
  // Die Ansicht von Anfang an ins Fragment schreiben, nicht erst beim ersten
  // Wechsel: Sonst zeigte ein sofort kopierter Link auf keine bestimmte.

  if (PAT_WRAP) {
    await EdHtml.naechstesBild();   // die Tabelle erscheint, bevor alles entschluesselt wird
    await entschluesselePat();
  }
})();

/* Geschuetzte Angaben nachtragen. Ist der Inhaltsschluessel gesperrt, bietet
 * EdUnlock den Entsperrdialog an; bei Abbruch bleibt es beim Sperrhinweis,
 * dessen Knopf diese Funktion erneut aufruft. Ein zweiter Durchlauf ist
 * gefahrlos: ohne Schluessel ist noch kein Pin gezeichnet. */
async function entschluesselePat(){
  /* Schluessel, Banner, Entschluesseln und Zaehlen: EdPat.listeLaden(). Der Nachlauf bleibt hier — diese Seite vermerkt
     die Koordinate nur und ueberlaesst das Zeichnen dem Tab. */
  /* DIE GEZEIGTEN ZEILEN ZUERST: erst die 200 der
     Tabelle, die neu gezeichnet wird, dann der Rest; danach wie zuvor
     Tabelle, Kennzahlen und Karte. Sortiert die Tabelle nach einer
     geschuetzten Spalte, steht nicht fest, welche Zeilen oben stehen — dann
     alles am Stueck. */
  const lade = EdHtml.ladeplatz(document.getElementById('treffer-lade'));
  const zuerst = tabelle.sortGeschuetzt() ? [] : tabelle.gezeigt();
  const { ck, zahl } = await EdPat.listeLaden(missions, {
    wrap: PAT_WRAP, salt: KDF_SALT, iter: KDF_ITER,
    banner: document.getElementById('lockbanner'),
    zuerst: zuerst,
    nachZuerst: async () => {
      zuerst.forEach(patUebernehmen);
      tabelle.zeichne();
      lade.zeige('Weitere geschützte Angaben werden geöffnet …');
      await EdHtml.naechstesBild();
    },
  });
  lade.weg();
  if (!ck) { return; }
  missions.forEach(patUebernehmen);
  EdPat.zeigeUnlesbar(zahl);
  /* Immer neu zeichnen: Die Tabelle hat jetzt Ort, Alter und Diagnose, und
     die Karte ihre Pins. Ein „nur wenn sich etwas geaendert hat" waere hier
     eine zweite Buchfuehrung ueber dieselbe Schleife — die Ersparnis ist ein
     Neuaufbau der Tabelle, den niemand bemerkt. Zwischen Entschluesseln,
     Tabelle und Karte zeichnet der Browser je ein Bild (EdHtml.naechstesBild()). */
  await EdHtml.naechstesBild();
  zeichne({ karteDanach: true });
}

/* Was der Zeitraum aus einem geoeffneten Block liest. Einmal je Einsatz;
   fuer die zuerst gezeigten laeuft es schon nach der ersten Stufe, und ein
   zweiter Lauf schreibt dieselben Werte. */
function patUebernehmen(m) {
  if (m._patState !== 'ok') { return; }
  const o = m._pat;
  if (o.dx != null) { m._dx = o.dx; }
  const alter = EdPat.alterAnzeige(o, m.day);   // Alter zum jeweiligen Einsatztag
  if (alter != null) { m._age = alter; }
  if (o.loc && o.loc.addr) { m._ort = extractOrt(o.loc.addr); }
  /* Die Koordinate wird am Einsatz VERMERKT, der Pin aber erst in
     zeichneKarte() gesetzt: Welche Pins auf der Karte liegen, entscheidet
     der Tab, und der kann nach dem Entschluesseln noch wechseln. */
  if (o.loc && o.loc.lat != null) {
    m._lat = o.loc.lat; m._lon = o.loc.lon; m._addr = o.loc.addr;
  }
  /* Die Hoehe des Einsatzorts (Kachel „Hoechster Einsatzort") liegt im
     Blob; gesperrt bleibt die Kachel leer. */
  if (o.ortshoehe != null) { m.site_ele_m = Number(o.ortshoehe); }
}

document.getElementById('unlockbtn').addEventListener('click', () => entschluesselePat());
</script>
<?php ui_seite_ende(); ?>
