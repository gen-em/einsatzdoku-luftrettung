<?php
declare(strict_types=1);
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/validate_lib.php';
require_once __DIR__ . '/tageszuordnung_lib.php';
require_once __DIR__ . '/diensttag_lib.php';
require_once __DIR__ . '/format_lib.php';   // zahl_text() fuer die Umfangszahlen

/**
 * Das Datum eines Diensttages aendern.
 *
 * Der Anwendungsfall ist die FALSCH GESTELLTE UHR: Dabei sind Datum und
 * Uhrzeit gemeinsam falsch, und die Zeitstempel ziehen deshalb mit. Wer
 * nur einen einzelnen Einsatz umhaengen will, dessen Uhrzeiten stimmen, ist
 * bei einsatz_verschieben.php richtig.
 *
 * KEINE KOLLISIONSPRUEFUNG. Mehrere Diensttage je Kalendertag sind der
 * vorgesehene Fall; es gibt nichts zu kollidieren, und die Seite verlangt
 * kein freies Zieldatum. Was sie verlangt, ist die Rueckfrage, die beziffert,
 * was betroffen ist.
 */

$dayId = (int)($_POST['d'] ?? $_GET['d'] ?? 0);
$tag   = $dayId > 0 ? dt_laden($userId, $dayId, true) : null;
if ($tag === null) {
    ui_abbruch(404, 'Diensttag nicht gefunden.');
}
if ($tag['deleted_at'] !== null) {
    ui_abbruch(409, 'Dieser Diensttag liegt im Papierkorb. Bitte ihn zuerst wiederherstellen.');
}

$umfang = tz_tag_umfang($userId, $dayId);

/* DER VERSATZ IM STANDBUCH . Das Umdatieren verschiebt die
 * Klartextzeiten; die Hüllen der Fassung 2 tragen ihre Zeit absolut
 * und gehen danach nur auf, wenn das Standbuch den Versatz BELEGT.
 * Belegen kann ihn nur der Browser: Er merkt sich beim Absenden Tag,
 * altes und neues Datum und die Kennungen aller Datensätze dieses
 * Tages (auch im Papierkorb), und die Startseite trägt den Versatz
 * ein, den er SELBST rechnet (`assets/umdatieren.js`). Der Server
 * nennt hier nur die Kennungen. */
$refs = [];
foreach (['missions', 'rest_segments'] as $tabelle) {
    $q = db()->prepare("SELECT client_ref FROM `$tabelle` WHERE user_id = ? AND day_id = ?
                         AND client_ref IS NOT NULL AND client_ref <> ''");
    $q->execute([$userId, $dayId]);
    foreach ($q->fetchAll(PDO::FETCH_COLUMN) as $r) { $refs[] = (string)$r; }
}
$fehler = null;
$ziel   = post_datum('ziel');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['confirm'] ?? '') === 'ja') {
    csrf_check();
    if (pruef_kalendertag($ziel, 'Zieldatum') === null) {
        $fehler = 'Bitte ein gültiges Datum wählen.';
    } else {
        $e = tz_tag_datum_aendern($userId, $dayId, $ziel);
        if ($e['ok']) {
            header('Location: index.php?d=' . (int)$dayId . '&umdatiert=1');
            exit;
        }
        $fehler = $e['meldung'];
    }
}
ui_seite_start(['titel' => 'Datum des Diensttags ändern']);
?>
<?php ui_geruest_start(['hilfe' => 'hilfe.php#diensttag-am-falschen-datum', 'aktiv' => 'start', 'leiste' => 'diensttage', 'tag' => $dayId]); ?>

  <?php /* Der Titel nennt den Diensttag NICHT mehr mit — er stand als
           „Datum des Diensttags 21.02.2026 07:30 ändern" in einer Zeile, die
           bei 390 px vierzeilig wurde. Welcher Tag gemeint ist, sagt jetzt der
           Kartentitel darunter, und der Rueckweg fuehrt zu ihm. */ ?>
  <?php ui_titelzeile([
      'titel'   => 'Datum ändern',
      'zurueck' => ['text' => 'Zurück zum Diensttag', 'href' => 'index.php?d=' . $dayId],
  ]); ?>
  <?php ui_meldung(null, $fehler, 'info', '  '); ?>

  <?php /* EIN SATZ (Design.md 6). */ ?>
  <p class="seiten-erklaerung">Für eine <strong>falsch gestellte Uhr</strong>:
     Alle Zeitstempel <strong>wandern um dieselbe Zahl von Tagen mit</strong>,
     die abgelesenen Uhrzeiten bleiben stehen.</p>

  <?php ui_karte_start(['titel' => 'Diensttag ' . dt_lesbar($tag, true)]); ?>

    <?php /* ZEILEN STATT AUFZAEHLUNG — dieselbe Ueberlegung wie in
             diensttag_loeschen.php: Die Zahlen sind der Grund, warum diese
             Seite vor der Aenderung steht, und in einer Aufzaehlung standen sie
             vorn im Fliesstext. */ ?>
    <p>Betroffen sind:</p>
    <?php
      $einsPk = (int)$umfang['einsaetze_papierkorb'];
      $segPk  = (int)$umfang['segmente_papierkorb'];
      ui_zeile([
          'text'  => 'Einsätze',
          'klein' => $einsPk > 0
              ? ($einsPk === 1 ? '1 weiterer im Papierkorb wandert mit'
                               : $einsPk . ' weitere im Papierkorb wandern mit')
              : '',
          'plaketten' => ui_plakette((string)(int)$umfang['einsaetze'], ['ton' => 'orange', 'schlicht' => true]),
      ]);
      ui_zeile([
          'text'  => 'Ruhesegmente',
          'klein' => $segPk > 0
              ? ($segPk === 1 ? '1 weiteres im Papierkorb wandert mit'
                              : $segPk . ' weitere im Papierkorb wandern mit')
              : '',
          'plaketten' => ui_plakette((string)(int)$umfang['segmente'], ['ton' => 'orange', 'schlicht' => true]),
      ]);
      ui_zeile([
          'text' => 'GPS-Trackpunkte',
          'plaketten' => ui_plakette(zahl_text((int)$umfang['punkte']),
                                     ['ton' => 'orange', 'schlicht' => true]),
      ]);
      ui_zeile([
          'text'  => 'Phasenzeiten und Reanimations-Protokolle',
          'klein' => 'der genannten Einsätze',
      ]);
      ui_zeile(['text' => 'Start- und Endzeit des Diensttags selbst']);
    ?>

    <?= ui_meldung_markup('warn', 'Alles davon wird gemeinsam geändert oder gar '
        . 'nicht.') ?>

    <?php /* `data-dirty-track` UND `data-confirm` am selben Formular: Ohne
             Absage fragte der Browser danach ein zweites Mal
             („Änderungen werden möglicherweise nicht gespeichert"), weil
             forms.js vom Absenden nie erfuhr. confirm.js sagt deshalb ab.
             Diese Seite ist die einzige mit beiden Attributen. */ ?>
    <form method="post" action="diensttag_datum.php" id="datumform" data-dirty-track
          data-umdatieren-alt="<?= e((string)$tag['day']) ?>"
          data-umdatieren-tz="<?= e((string)konfig('app.timezone', 'Europe/Berlin')) ?>"
          data-umdatieren-refs="<?= e(json_encode($refs)) ?>"
          data-confirm="Das Datum dieses Diensttags wird geändert. Alle Zeitstempel wandern mit. Fortfahren?"
          data-confirm-titel="Datum des Diensttags ändern"
          data-confirm-ok="Datum ändern" data-confirm-tone="danger">
      <?= csrf_field() ?>
      <input type="hidden" name="d" value="<?= (int)$dayId ?>">
      <input type="hidden" name="confirm" value="ja">
      <?php ui_feld([
          'name' => 'ziel', 'id' => 'zielfeld', 'label' => 'Richtiges Datum',
          'art' => 'date', 'pflicht' => true,
          'wert' => $ziel !== '' ? $ziel : (string)$tag['day'],
      ]); ?>
      <div class="listen-form-fuss">
        <?= ui_knopf(['text' => 'Datum ändern', 'art' => 'gefahr',
                      'symbol' => 'kalender']) ?>
        <?= ui_knopf(['text' => 'Abbrechen', 'art' => 'leise',
                      'href' => 'index.php?d=' . (int)$dayId,
                      'attr' => ' data-cancel-form="datumform"'
                              . ' data-cancel-confirm="Das gewählte Datum geht'
                              . ' verloren. Trotzdem abbrechen?"']) ?>
      </div>
    </form>

  <?php ui_karte_ende(); ?>

  <?php ui_karte_start(['titel' => 'Nur ein einzelner Einsatz?', 'zu' => true]); ?>
    <p>Soll <em>nur ein einzelner Einsatz</em> zu einem anderen Diensttag
       gehören, seine Uhrzeiten aber stimmen, ist das ein anderer Fall: Auf der
       Einsatzseite gibt es dafür <strong>Aktionen → Verschieben</strong>.</p>
    <p class="feld-hinweis">Ein belegtes Zieldatum ist <strong>kein
       Hindernis</strong>: Mehrere Diensttage an einem Kalendertag sind zulässig.
       Sie stehen danach in der Leiste links untereinander, unterschieden durch
       die Uhrzeit des Dienstbeginns.</p>
  <?php ui_karte_ende(true); ?>

<?php ui_geruest_ende(); ?>
<?php ui_seite_ende(['skripte' => ['assets/forms.js', 'assets/umdatieren.js']]); ?>
