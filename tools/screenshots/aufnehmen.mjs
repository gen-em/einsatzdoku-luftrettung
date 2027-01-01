/* Bildaufnahme aller Seiten in zehn Breiten.
 * ===========================================================================
 *
 * WOFUER. Baut ein Redesign die Oberfläche neu, ist die Frage nach jedem Schritt
 * immer dieselbe: Sieht die Seite in ALLEN Breiten so aus, wie sie soll —
 * und ist unterwegs nichts verlorengegangen? Diese Frage beantwortet kein
 * Kaskadenvergleich; sie beantwortet nur ein Bild.
 *
 * Der Stilvergleich (tools/stilvergleich/) misst berechnete Werte und ist auf
 * „nichts hat sich geändert" gebaut. In einem beabsichtigten Redesign liefert
 * er Tausende Abweichungen, die niemand gegen einen Plan hält. Während eines
 * Redesigns ruht er und wird danach neu geeicht. Dieses Werkzeug tritt an seine Stelle — mit
 * einer anderen Frage: nicht „was hat sich geändert?", sondern „stimmt es?"
 *
 * WAS ES MISST (und damit belegt, statt zu behaupten):
 *   - waagerechter Überlauf   scrollWidth > innerWidth  je Seite und Breite
 *   - Konsolenfehler          je Seite und Breite
 *   - Knopfhöhen              ZWEI Sollwerte:
 *                             44 px am Fingergerät und unter 1024 px,
 *                             36 px am Zeigergerät ab 1024 px. Benannte
 *                             Ausnahme: der Filterknopf neben dem
 *                             48-px-Suchfeld der Suche
 *   - Textkontrast            nur mit `--dunkel`: jeder Text gegen die Fläche,
 *                             auf der er steht (axe-core, `color-contrast`)
 *
 * AUFRUF
 *   sh tools/referenzdatensatz/einspielen/lokal_starten.sh    (einmal)
 *   node tools/screenshots/aufnehmen.mjs
 *   node tools/screenshots/aufnehmen.mjs --nur 10-,12-        (Teilmenge)
 *   node tools/screenshots/aufnehmen.mjs --breiten fuenf       (Breitensatz)
 *   node tools/screenshots/aufnehmen.mjs --klein              (1x statt 2x)
 *   node tools/screenshots/aufnehmen.mjs --finger             (Fingergerät)
 *   node tools/screenshots/aufnehmen.mjs --dunkel             (dunkle Darstellung)
 *
 * ZEIGER ODER FINGER. Ohne `--finger` laeuft der Browser als Zeigergeraet
 * (`hasTouch:false`) — das ist der Regelfall an einem Bildschirm ab 1024 px
 * und damit das, was die Bilder zeigen sollen. Mit `--finger` laeuft
 * derselbe Lauf als Fingergeraet; dort gelten ueberall 44 px. Ein frueherer Entwurf
 * beschrieb es andersherum (Finger als Regel, Zeiger als Zugabe); gedreht
 * wurde es, weil ein Bildschirm ab 1024 px in aller Regel eine Maus hat und
 * die Bilder den Regelfall zeigen sollen. Beide Laeufe messen, nur der
 * Sollwert unterscheidet sich.
 *
 * HELL ODER DUNKEL. `--dunkel` stellt `prefers-color-scheme: dark` am Kontext
 * ein und schreibt nach `ausgabe-dunkel/`. Ein Text in der falschen Rolle
 * läuft nicht über und wirft keinen Fehler; er ist nur nicht zu lesen.
 * Deshalb misst dieser Lauf zusätzlich den Textkontrast je Seite und Breite
 * (Anlass: Nr. 521). Hell misst ihn die Barrierefreiheitsprobe.
 *
 * AUSGABE unter tools/screenshots/ausgabe/ (steht in .gitignore):
 *   einzeln/<seite>-<breite>.png      die Einzelbilder
 *   texte/<seite>-<breite>.txt        der SICHTBARE Text derselben Seite
 *                                     (document.body.innerText) — die Grundlage
 *                                     des Textvergleichs in vergleichen.py
 *   bogen/<seite>.png                 der Kontaktbogen, alle Breiten nebeneinander
 *   bericht.md, bericht.json          Zahlen und Befunde
 *
 * SEITENLISTE seiten.json: je Zeile Name, Gruppe, Rolle (`aus` = abgemeldet,
 *   `demo`, `admin`) und Pfad; `status` nennt einen erwarteten Code, wenn es
 *   nicht 200 ist; `karte: true` wartet zusaetzlich auf Leaflet; `vorher`
 *   fuehrt Bedienschritte vor der Aufnahme aus (die bekannten stehen in
 *   `vorher()`); `vervielfachen: n` gibt die Einsatzliste aus
 *   `api/range.php` n-fach in den Browser (`einsaetzeVervielfachen()`
 *   in `tools/motor.mjs`) — fuer Zustaende, die erst ab 200 Einsaetzen
 *   entstehen. Platzhalter in `__GROSSBUCHSTABEN__` loest der Lauf aus dem
 *   Bestand auf — Kennungen gehoeren zu EINER Installation und stehen in
 *   keiner eingecheckten Datei.
 *
 * GRENZEN. Gemessen wird in der Engine, die der Lauf wählt (`--motor`,
 * `tools/motor.mjs`); ein echter Safari ist WebKit nicht. Bedienzustände sind
 * nur so weit erfasst, wie die Seitenliste sie als `vorher`-Schritte führt.
 */
import { mkdirSync, writeFileSync, readFileSync, rmSync, existsSync } from 'node:fs';
import { spawnSync } from 'node:child_process';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { createHash } from 'node:crypto';
import { DEMO_PASSWORT } from '../referenzdatensatz/demo-zugang.mjs';
import { kachelnAusAblage } from './kacheln.mjs';

/* Hinter einem HTTPS_PROXY (etwa in der Claude-Umgebung) braucht Nodes
 * eingebautes fetch die Variable NODE_USE_ENV_PROXY — und die wird nur beim
 * Prozessstart gelesen. Nachtraeglich gesetzt gehen die Abrufe am Proxy
 * vorbei und laufen in die Egress-Sperre. Deshalb startet sich das Skript
 * einmal selbst neu, wenn die Variable fehlt. Ohne Proxy: kein Neustart. */
if ((process.env.HTTPS_PROXY || process.env.https_proxy) && !process.env.NODE_USE_ENV_PROXY) {
  const { spawnSync } = await import('node:child_process');
  const kind = spawnSync(process.execPath, process.argv.slice(1), {
    stdio: 'inherit', env: { ...process.env, NODE_USE_ENV_PROXY: '1' },
  });
  process.exit(kind.status ?? 1);
}

const MODUL = process.env.PLAYWRIGHT_MODUL
  || '/opt/node22/lib/node_modules/playwright/index.mjs';
const PW = await import(MODUL.startsWith('/') ? 'file://' + MODUL : MODUL);
const { motorWahl, starten, codeSchritt, istEinrichtungstor, EINRICHTUNGSTOR_MELDUNG,
        einsaetzeVervielfachen, abgebrochenerSchriftabruf, harmloserResizeHinweis,
        abgangBeobachten, istOertlich } =
  await import(new URL('../motor.mjs', import.meta.url).href);

const HIER   = dirname(fileURLToPath(import.meta.url));
const WURZEL = join(HIER, '..', '..');

const argv = process.argv.slice(2);
const flag = (n) => argv.includes(n);
const wert = (n, s) => { const i = argv.indexOf(n); return i >= 0 ? argv[i + 1] : s; };

const BASIS  = wert('--basis', 'https://127.0.0.1:8443');
const DEMO   = { email: wert('--demo', 'demo@gen-em.org'),  pw: wert('--demo-pw', DEMO_PASSWORT) };
const ADMIN  = { email: wert('--admin', 'admin@example.invalid'), pw: wert('--admin-pw', 'pruefstandzugang2026') };
/* DIE ROLLEN ADMIN UND SUPPORT. `--admin` bleibt das Konto
 * der Rolle `betreiberin` — so hiess der Schalter schon, als das Konto
 * admin@example.invalid BetreiberIn wurde, und die Kette kennt ihn. Die reine
 * Admin- und die Support-Sicht haben eigene Pruefkonten, angelegt von
 * `tools/referenzdatensatz/einspielen/pruefkonten.sh`. */
const ROLLE_ADMIN   = { email: wert('--rolle-admin', 'bilderlauf-admin@probe.invalid'),
                        pw: wert('--rolle-admin-pw', 'pruefstandadminsicht2026') };
const ROLLE_SUPPORT = { email: wert('--rolle-support', 'bilderlauf-support@probe.invalid'),
                        pw: wert('--rolle-support-pw', 'pruefstandsupportsicht2026') };
const KONTEN = { demo: DEMO, betreiberin: ADMIN, admin: ROLLE_ADMIN, support: ROLLE_SUPPORT };
const SKALA  = flag('--klein') ? 1 : 2;
const FINGER = flag('--finger');
const DUNKEL = flag('--dunkel');
const FILTER = (wert('--nur', '') || '').split(',').filter(Boolean);
const MOTOR  = motorWahl(argv);
/* JE ENGINE EIN ORDNER: Der Prüfstand fährt den Lauf dreimal
 * hintereinander, und jeder Lauf leert seinen Ordner zuerst. Mit einem Ordner
 * für alle stand nach dem Prüfstand nur der Bericht von WebKit da — der von
 * Firefox mit seinem Konsolenfehler war weg. Chromium bleibt bei `ausgabe/`,
 * weil Kontrast und Vergleich dort lesen. */
const AUSGABE = join(HIER, 'ausgabe' + (DUNKEL ? '-dunkel' : '') + (MOTOR === 'chromium' ? '' : `-${MOTOR}`));

/* Der Textkontrast kommt aus derselben vendorierten axe-core wie die
 * Barrierefreiheitsprobe; sie prüft dort auch die Summe der Datei. */
const AXE = DUNKEL ? readFileSync(join(HIER, '..', 'barrierefreiheit', 'vendor', 'axe.min.js'), 'utf8') : '';

/* Fuer den Wartungsmodus einer FERNEN Installation — siehe den Block bei
 * `wartungAn()`. Ohne Token bleibt es beim lokalen Weg. */
const JOBS_TOKEN = wert('--jobs-token', '');

/* DAS UMGEBUNGSETIKETT. Mit `--etikett Staging` misst
 * der Lauf auf JEDER Seite, ob der Titel mit „[Staging] " beginnt und ob die
 * Kopfleiste — wo es eine gibt — `kopf-umgebung` traegt. Ohne den Schalter
 * misst er die Gegenrichtung: kein Vorsatz, keine farbige Leiste (seit Schritt 26 orange 800, bis dahin rot). Anlass: Die
 * Abnahme verlangt „Praefix auf allen Seiten, Kopfleiste rot auf
 * allen Seiten mit Kopfleiste" — ein Bild zeigt die Farbe, aber keines den
 * Seitentitel, und 58 Seiten von Hand aufzurufen ist keine Messung.
 * Die Lage selbst stellt der Aufrufer her (`app.umgebung` in `config.php`);
 * dieser Lauf schreibt nichts. */
const ETIKETT = wert('--etikett', '');

/* UNBEKANNTE SCHALTER SIND EIN FEHLER, KEIN SCHWEIGEN (16.09.2026).
 *
 * `wert()` sucht sich seine Kennzeichnung aus argv und laesst alles andere
 * liegen. Das ist bequem und war jahrelang folgenlos — bis die
 * Auslieferungskette diesen Lauf mit `--konto`/`--passwort` aufrief, die es
 * hier nie gab. Beide wurden STILL verworfen; der Lauf nahm die eingebauten
 * Vorgaben, meldete sich mit `demo@gen-em.org` bei STAGING an und scheiterte
 * eine Ebene spaeter mit "Anmeldung gescheitert" — einer Meldung, die den
 * wahren Grund nicht nennt und an der falschen Stelle suchen laesst.
 *
 * Die Pruefung kostet zehn Zeilen und faengt jeden kuenftigen Tippfehler an
 * der Stelle, an der er entsteht. `--motor` und sein Wert stehen in der
 * Liste, weil motorWahl() sie aus demselben argv liest. */
const BEKANNT = new Set(['--basis', '--demo', '--demo-pw', '--admin', '--admin-pw',
                         '--rolle-admin', '--rolle-admin-pw', '--rolle-support', '--rolle-support-pw',
                         '--klein', '--finger', '--dunkel', '--nur', '--stufe', '--breiten', '--selbstprobe',
                         '--motor', '--jobs-token', '--etikett']);
const MIT_WERT = new Set(['--basis', '--demo', '--demo-pw', '--admin', '--admin-pw',
                          '--rolle-admin', '--rolle-admin-pw', '--rolle-support', '--rolle-support-pw',
                          '--nur', '--motor', '--jobs-token', '--stufe', '--breiten', '--etikett']);
for (let i = 0; i < argv.length; i++) {
  const a = argv[i];
  if (!a.startsWith('--')) continue;
  if (!BEKANNT.has(a)) {
    console.error(`Unbekannter Schalter: ${a}`);
    console.error(`Bekannt sind: ${[...BEKANNT].join(' ')}`);
    process.exit(2);
  }
  if (MIT_WERT.has(a)) i++;          // den Wert ueberspringen
}

/* Zehn Breiten, je mit einer realistischen Höhe. Die Höhe entscheidet nur
 * darüber, wie viel ohne Scrollen sichtbar ist — aufgenommen wird die ganze
 * Seite; sie steuert aber, was `position:sticky` und `100vh` tun.
 * 1200 UND 1600: die zwei Schwellen aus
 * Design.md 7, die lange niemand knapp darüber gemessen hat. */
const ALLE_BREITEN = [
  { b:  360, h:  800, art: 'Handy'   },
  { b:  390, h:  844, art: 'Handy'   },
  { b:  420, h:  900, art: 'Handy'   },
  { b:  768, h: 1024, art: 'Tablet'  },
  { b: 1024, h:  768, art: 'Tablet'  },
  { b: 1200, h:  900, art: 'Desktop' },
  { b: 1280, h:  900, art: 'Desktop' },
  { b: 1440, h:  900, art: 'Desktop' },
  { b: 1600, h:  900, art: 'Desktop' },
  { b: 1920, h: 1080, art: 'Desktop' },
];

/* ---- Die Breitensätze (--breiten, --stufe) --------------------------------
 *
 * drei   360, 1024, 1920                    `klein` (E-PK-14)
 * fuenf  390, 768, 1024, 1200, 1600         der schmale Lauf ab `neben`:
 *                                           eine Handybreite unter der ersten
 *                                           Schwelle, je eine knapp über den
 *                                           Schwellen aus Design.md 7 (E-PU-11)
 * zehn   alle                               der volle Lauf, und ab `neben` bei
 *                                           berührtem Stylesheet oder ui.php
 *                                           (E-PU-03)
 *
 * WELCHER SATZ, ENTSCHEIDET DER PRÜFSTAND (`auswahl.py --bilderlauf`) und
 * übergibt ihn mit `--breiten`; Seiten wählt er mit `--nur`. Ohne
 * `--breiten` gilt der alte Weg: `--stufe klein` heißt drei, sonst zehn —
 * so ruft die Kette das Werkzeug.
 *
 * DIE RISIKOLISTE IST WEG, und das ist eine Entscheidung mit Preis. Sie
 * nannte zehn Seiten mit Container-Abfragen, `:has()`, `dvh` und `sticky`
 * und ließ Firefox und WebKit nur diese fahren — eine von Hand gepflegte
 * Liste, die in eine Richtung altert: Wer ein solches Merkmal neu einbaut,
 * muss daran denken. Der EINZIGE WebKit-Fund des Projekts lag auf
 * einer Seite, die NICHT darauf stand. */
const STUFE = wert('--stufe', '');
if (STUFE && !['klein', 'neben', 'haupt'].includes(STUFE)) {
  console.error(`Unbekannte Stufe: ${STUFE} (klein, neben, haupt)`);
  process.exit(2);
}
const BREITEN_SAETZE = {
  drei:  [360, 1024, 1920],
  fuenf: [390, 768, 1024, 1200, 1600],
  zehn:  ALLE_BREITEN.map(x => x.b),
};
const SATZ = wert('--breiten', '') || (STUFE === 'klein' ? 'drei' : 'zehn');
if (!BREITEN_SAETZE[SATZ]) {
  console.error(`Unbekannter Breitensatz: ${SATZ} (${Object.keys(BREITEN_SAETZE).join(', ')})`);
  process.exit(2);
}
const BREITEN = ALLE_BREITEN.filter(x => BREITEN_SAETZE[SATZ].includes(x.b));
if (BREITEN.length !== BREITEN_SAETZE[SATZ].length) {
  console.error(`Breitensatz ${SATZ} nennt eine Breite, die ALLE_BREITEN nicht kennt.`);
  process.exit(2);
}

const { seiten } = JSON.parse(readFileSync(join(HIER, 'seiten.json'), 'utf-8'));
/* Seiten, deren Verstoss gegen eine Seitenregel bekannt und einem Paket
   zugeordnet ist (Nr. 530) — `ausnahmen.json`, Schluessel `seitenregeln`. */
const AUSNAHMEN_SEITENREGELN =
  (JSON.parse(readFileSync(join(HIER, 'ausnahmen.json'), 'utf-8')).seitenregeln) || {};

const liste = (() => {
  // WELCHE SEITEN. `--nur` filtert nach Namensanfang; ohne Filter alle.
  // Die Risikoliste und `--risiko` sind entfallen (Begründung
  // oben bei den Stufen).
  return FILTER.length
    ? seiten.filter(s => FILTER.some(f => s.name.startsWith(f)))
    : seiten;
})();

/* DER RIEGEL GEGEN EIN STILLES DURCHLAUFEN.
 *
 * Ein Eintrag mit `"wartung": true` braucht gegen eine FERNE Installation ein
 * `--jobs-token` — die lokale Datei wirkt dort nicht. Ohne den Riegel liefe
 * der Lauf weiter und legte acht Bilder der ANMELDESEITE ab, mit acht
 * Konsolenfehlern; genau so ist es am 17.09.2026 passiert. Eine Zahl, die
 * dabei entsteht, misst nicht die Wartungsseite, sondern das Misslingen.
 *
 * Geprueft wird die GEFILTERTE Liste: `--nur 05-datenschutz` gegen ein fernes
 * Staging braucht kein Token, weil dort kein solcher Eintrag steht. */
const OERTLICH = /^https?:\/\/(127\.0\.0\.1|localhost|\[::1\])([:/]|$)/i.test(BASIS);
const WARTUNGSEITEN = liste.filter(s => s.wartung).map(s => s.name);
/* NICHT ABBRECHEN, SONDERN DIESE SEITEN AUSFALLEN LASSEN. Ein Abbruch waere
 * die bequemere Zeile und die schlechtere: Von fuenfzig Seiten haengen zwei am
 * Wartungsmodus, und die anderen achtundvierzig sind messbar. Der Lauf misst
 * also, was er messen kann, nennt die zwei beim Namen und wird am Ende
 * trotzdem ROT — `ausgefallen` geht in den Rueckgabewert. Gesagt wird es
 * ausserdem hier, VOR den zwoelf Minuten Laufzeit. */
const OHNE_WARTUNGSWEG = (WARTUNGSEITEN.length && !OERTLICH && !JOBS_TOKEN)
  ? `kein Weg zum Wartungsmodus auf ${BASIS} — --jobs-token fehlt (Nr. 220)`
  : null;
if (OHNE_WARTUNGSWEG) {
  console.error(`WARNUNG: ${WARTUNGSEITEN.join(', ')} brauchen den `
    + `Wartungsmodus, und ${BASIS} liegt nicht auf diesem Rechner — die Datei `
    + `server/.zustand/wartung.lock wirkt dort nicht. Diese Seiten FALLEN AUS; der `
    + `Lauf misst die uebrigen und endet rot. Mit --jobs-token <Token> `
    + `(Betrieb → Hintergrundjobs) werden sie gemessen.`);
}

/* WAS NICHT ALS KONSOLENFEHLER ZAEHLT — und warum die Unterscheidung noetig
 * ist: Ein Bericht, der jede rote Zeile meldet, wird nach zwei Laeufen
 * weggeklickt, und dann geht der echte Fehler mit unter.
 *
 * 1  Kartenkacheln und Ortssuche sind bewusste Laufzeitquellen (map_layers.js
 *    und ortsfeld.js nennen Herkunft und Lizenz). Ein gescheiterter Abruf sagt
 *    ueber die Anwendung nichts. Erkannt am NAMEN der Quelle, gleich mit
 *    welchem Fehler sie scheitert.
 * 2  Der Statuscode der SEITE SELBST. Die Abbruchseite antwortet mit 404 oder
 *    409 — das ist ihre Aufgabe, nicht ihr Fehler. Chromium meldet trotzdem
 *    "Failed to load resource". Erkannt wird das daran, dass die Fundstelle
 *    der Meldung die Seitenadresse selbst ist.
 * 3  Verbindungsfehler auf einer FREMDEN Adresse. Hier liegt der Grund, warum
 *    es diese dritte Klasse ueberhaupt gibt: Der Pruef-Browser kommt in dieser
 *    Umgebung nicht an die Kachelserver, und die Egress-Sperre setzt die
 *    Verbindung zurueck — der Fehlercode steht dann in der Meldung, ohne dass
 *    der Gastgebername ueberall mitkaeme (Erklaerung im Absatz zu
 *    kacheln.mjs).
 *
 * ---- WARUM KLASSE 3 AN DIE FUNDSTELLE GEBUNDEN IST -------------------------
 *
 * Frueher stand Klasse 3 in DEMSELBEN Muster wie Klasse 1, und geprueft
 * wurde es gegen den Meldungstext. Damit fiel jeder Abruf auf dem EIGENEN
 * Server unter das Kartenrauschen, sobald er mit einem der Codes scheiterte:
 * ERR_CONNECTION_RESET, ERR_CONNECTION_CLOSED und ERR_ABORTED. Der Bericht
 * konnte "0 Konsolenfehler" melden fuer eine Seite, auf der das Stylesheet
 * nicht angekommen ist.
 *
 * GEMESSEN, in zwei Schritten. Der Fund: von fuenf gebauten Faellen mit
 * lokaler Fundstelle verschluckte das alte Muster DREI (die drei Codes) und
 * zaehlte zwei (ERR_CONNECTION_REFUSED und einen HTTP-Status). Der Nachweis:
 * die ERSTEN ZEHN Faelle der Selbstprobe unten, woertlich durch die alte
 * Funktion geschickt
 * (`git show origin/main:… | sed -n '/^const KACHELRAUSCHEN =/,/^}/p'`)
 * — SECHS von zehn richtig, vier falsch: die drei lokalen Abbrueche und der
 * Fall ohne Fundstelle. Dieselben zehn durch die neue Funktion: zehn von zehn;
 * die Probe hat seit der Gegenpruefung FUENFZEHN Faelle und meldet 15 von 15.
 * Und am laufenden Browser, mit angehaltenem PHP-Server: zwei Konsolenfehler
 * auf der eigenen Basis, davon verwarf der alte Filter EINEN, der neue KEINEN.
 *
 * Seither gilt Klasse 3 nur, wenn die Fundstelle NICHT die eigene Basis ist.
 * Die Hostliste (Klasse 1) ist unveraendert; ein Kachelabruf traegt seinen
 * Gastgeber in der Fundstelle und faellt weiter heraus.
 *
 * ZWEI ENTSCHEIDUNGEN DABEI, beide bewusst zur lauten Seite hin:
 *
 *   - OHNE ZUORDENBARE FUNDSTELLE WIRD GEZAEHLT. Eine Meldung ohne
 *     `location().url`, mit einer Fundstelle, die keine Adresse ist
 *     (`<anonymous>`), oder mit undurchsichtiger Herkunft (`data:`, `blob:`)
 *     laesst sich nicht zuordnen. Lieber eine Zeile zu viel im Bericht als
 *     eine stille Luecke; wer sie erklaert, erklaert sie mit Zahl.
 *   - DER CODE WIRD NUR IM TEXT GESUCHT, nicht mehr auch in der Fundstelle.
 *     Ein Fehlercode kommt in keiner URL vor; die zweite Suche war ohne
 *     Wirkung und verdeckte nur, worauf es ankommt.
 *
 * Was diese Klasse WEITERHIN verschweigt: einen Verbindungsfehler auf einer
 * fremden Adresse, die gar nicht abgerufen werden duerfte. Hier stand zuerst,
 * das messe tools/quelltext/ (vollstaendigkeit) — das war FALSCH, als es hier stand:
 * Dessen Gruppe 5 kannte zwei Zusagen, und kein Werkzeug zaehlte "keine fremde
 * Quelle zur Laufzeit" nach. Seit dem 14.09.2026 tut es das (Pruefung
 * `fremde Quelle`) — aber AM QUELLTEXT, nicht zur Laufzeit: Es
 * meldet jede absolute Adresse in eigenem Code gegen eine Ausnahmeliste mit
 * Grund. Was zur Laufzeit dazukommt, sieht weiterhin niemand; eine
 * Content-Security-Policy schickt die Anwendung nicht.
 *
 * SELBSTPROBE: `node tools/screenshots/aufnehmen.mjs --selbstprobe` haelt
 * diese Funktion gegen fuenfzehn gebaute Faelle und nennt die Zahl. Sie laeuft
 * ohne Browser und ohne Server und loescht die Ausgabe des letzten Laufs
 * nicht.
 *
 * JEDE DER DREI KLASSEN TRAEGT MINDESTENS EINEN FALL — und das ist nicht
 * selbstverstaendlich, sondern der zweite Anlauf. Der erste Entwurf hatte zehn
 * Faelle und meldete 10 von 10 AUCH DANN, wenn man Klasse 1 oder Klasse 3
 * loeschte: Alle verwerfenden Faelle trugen einen Kachelgastgeber in der URL,
 * also fing sie Klasse 1 — und fiel die weg, fing sie Klasse 3. Die Probe
 * belegte damit die Richtung, um die es ging, ueberhaupt nicht. Die drei
 * Faelle, die das aufloesen, sind Nr. 11 bis 13; Nr. 14 und 15 halten den
 * Grundsatz "nicht zuordenbar wird gezaehlt"; die Gegenprobe dazu steht in
 * der LIESMICH ("Traegt jede Klasse einen Fall?") und wird von Hand gefahren:
 * Wer eine Klassenzeile loescht, muss die Probe rot sehen.
 */
const FREMDE_QUELLEN =
  /tile\.|openstreetmap|opentopomap|arcgisonline|photon\.komoot/i;
const VERBINDUNGSCODES =
  /ERR_TUNNEL_CONNECTION_FAILED|ERR_NAME_NOT_RESOLVED|ERR_INTERNET_DISCONNECTED|ERR_CONNECTION_RESET|ERR_CONNECTION_CLOSED|ERR_ABORTED/i;

/* DREI Antworten, nicht zwei: 'eigen', 'fremd' oder 'keine'.
 *
 * Verglichen wird ueber `URL.origin`, nicht ueber startsWith: das vertraegt
 * einen abschliessenden Schraegstrich in --basis und rechnet Vorgabeports mit.
 *
 * WARUM DREI. Der erste Entwurf hatte ein `istEigeneHerkunft()`, das bei einer
 * Fundstelle wie `<anonymous>` `false` lieferte — Klasse 3 las das als "fremd"
 * und verwarf die Meldung. Damit wurde eine LEERE Fundstelle gezaehlt und eine
 * UNLESBARE verworfen, genau entgegen dem Grundsatz zwei Absaetze weiter oben.
 * 'keine' fasst beide Faelle zusammen und wird gezaehlt. Dazu gehoert auch die
 * undurchsichtige Herkunft (`data:`, `blob:`): `URL.origin` liefert dort die
 * Zeichenkette "null", und die ist keine Auskunft. */
function herkunft(ort) {
  if (!ort) return 'keine';
  let o;
  try {
    o = new URL(ort).origin;
  } catch {
    return 'keine';
  }
  if (!o || o === 'null') return 'keine';
  return o === new URL(BASIS).origin ? 'eigen' : 'fremd';
}

function istRauschen(meldung, seitenAdresse) {
  const text = meldung.text();
  const ort = (meldung.location && meldung.location().url) || '';
  // 1 Fremde Laufzeitquellen, am Namen erkannt.
  if (FREMDE_QUELLEN.test(text) || FREMDE_QUELLEN.test(ort)) return true;
  // 2 Der Statuscode der Seite selbst — und WIRKLICH nur ein Statuscode.
  if (ort && seitenAdresse && ort.split('#')[0] === seitenAdresse.split('#')[0]
      && !VERBINDUNGSCODES.test(text)) return true;
  // 3 Verbindungsfehler — aber nur auf einer NACHWEISBAR fremden Fundstelle.
  //   'keine' zaehlt, siehe herkunft().
  if (VERBINDUNGSCODES.test(text) && herkunft(ort) === 'fremd') return true;
  // 4 Ein Schriftabruf, den das nächste Laden abbrach (Firefox).
  if (abgebrochenerSchriftabruf(text)) return true;
  return false;
}

/* ---- Selbstprobe der Rauschunterscheidung -------------------------------
 *
 * Zehn Faelle, je mit Sollwert. Der Punkt der Sache sind die Faelle 3 bis 5:
 * Um sie geht es, und sie waren am alten Muster stumm. Fall 10
 * haelt die Gegenrichtung fest — ein Kachelabruf bleibt Rauschen. */
const SELBSTPROBE = [
  { nr:  1, soll: 'rauschen', grund: 'Kachelserver, Verbindung zurueckgesetzt',
    text: 'Failed to load resource: net::ERR_CONNECTION_RESET',
    ort:  'https://tile.openstreetmap.org/12/2200/1400.png' },
  { nr:  2, soll: 'rauschen', grund: 'Ortssuche, Verbindung zurueckgesetzt',
    text: 'Failed to load resource: net::ERR_CONNECTION_RESET',
    ort:  'https://photon.komoot.io/api/?q=Tal' },
  { nr:  3, soll: 'fehler',   grund: 'eigener Server, Symbol zurueckgesetzt (Nr. 176)',
    text: 'Failed to load resource: net::ERR_CONNECTION_RESET',
    ort:  'EIGEN/assets/images/symbole/haus.svg?v=19.3.1' },
  { nr:  4, soll: 'fehler',   grund: 'eigener Server, Stylesheet abgeschnitten (Nr. 176)',
    text: 'Failed to load resource: net::ERR_CONNECTION_CLOSED',
    ort:  'EIGEN/assets/style.css' },
  { nr:  5, soll: 'fehler',   grund: 'eigener Server, Abruf abgeraeumt (Nr. 176)',
    text: 'Failed to load resource: net::ERR_ABORTED',
    ort:  'EIGEN/api/day.php?d=32' },
  { nr:  6, soll: 'fehler',   grund: 'eigener Server, Verbindung abgelehnt',
    text: 'Failed to load resource: net::ERR_CONNECTION_REFUSED',
    ort:  'EIGEN/assets/symbol.js' },
  { nr:  7, soll: 'fehler',   grund: 'eigener Server, HTTP 500',
    text: 'Failed to load resource: the server responded with a status of 500 (Internal Server Error)',
    ort:  'EIGEN/api/day.php?d=32' },
  { nr:  8, soll: 'rauschen', grund: 'die Seite selbst antwortet mit 404 (Abbruchseite)',
    text: 'Failed to load resource: the server responded with a status of 404 (Not Found)',
    ort:  'SEITE' },
  { nr:  9, soll: 'fehler',   grund: 'Verbindungsfehler ohne Fundstelle — wird gezaehlt',
    text: 'Failed to load resource: net::ERR_CONNECTION_RESET',
    ort:  '' },
  { nr: 10, soll: 'rauschen', grund: 'Unterbereich eines Kachelservers',
    text: 'Failed to load resource: net::ERR_CONNECTION_CLOSED',
    ort:  'https://a.tile.openstreetmap.org/12/2200/1400.png' },
  /* 11 bis 13 halten je EINE Klasse. Ohne sie bliebe die Probe gruen, wenn man
   * eine Klassenzeile loescht — siehe den Kopfkommentar. */
  { nr: 11, soll: 'rauschen', grund: 'NUR Klasse 1: Kachelserver ohne Verbindungscode (HTTP 500)',
    text: 'Failed to load resource: the server responded with a status of 500 (Internal Server Error)',
    ort:  'https://tile.openstreetmap.org/12/2200/1400.png' },
  { nr: 12, soll: 'rauschen', grund: 'NUR Klasse 3: fremde Herkunft ausserhalb der Gastgeberliste',
    text: 'Failed to load resource: net::ERR_CONNECTION_RESET',
    ort:  'https://beispiel.example/irgendwas.js' },
  { nr: 13, soll: 'fehler',   grund: 'NUR die Schranke an Klasse 2: die Seite selbst verliert die Verbindung',
    text: 'Failed to load resource: net::ERR_CONNECTION_RESET',
    ort:  'SEITE' },
  /* 14 und 15: eine Fundstelle, die sich nicht zuordnen laesst, wird GEZAEHLT
   * — wie die leere in Fall 9. Der erste Entwurf verwarf sie. */
  { nr: 14, soll: 'fehler',   grund: 'Fundstelle ist keine Adresse (<anonymous>)',
    text: 'Failed to load resource: net::ERR_CONNECTION_RESET',
    ort:  '<anonymous>' },
  { nr: 15, soll: 'fehler',   grund: 'undurchsichtige Herkunft (data:) — URL.origin sagt "null"',
    text: 'Failed to load resource: net::ERR_CONNECTION_CLOSED',
    ort:  'data:text/html,<p>x' },
  { nr: 16, soll: 'rauschen', grund: 'Firefox: Schriftabruf vom nächsten Laden abgebrochen (NS_BINDING_ABORTED, F-DM-08)',
    text: 'downloadable font: download failed (font-family: "Open Sans" style:normal weight:400 stretch:100 src index:0): status=2152398850 source: EIGEN/assets/fonts/x.woff2',
    ort:  'EIGEN/x.php' },
  { nr: 17, soll: 'fehler',   grund: 'Firefox: Schrift fehlt wirklich (anderer Status) — bleibt ein Fehler',
    text: 'downloadable font: download failed (font-family: "Open Sans" style:normal weight:400 stretch:100 src index:0): status=2147746065 source: EIGEN/assets/fonts/x.woff2',
    ort:  'EIGEN/x.php' },
];

if (flag('--selbstprobe')) {
  const seitenAdresse = BASIS + '/einsatz.php?id=1';
  let erfuellt = 0;
  console.log('Selbstprobe istRauschen() — Basis ' + BASIS + '\n');
  for (const f of SELBSTPROBE) {
    const ort = f.ort === 'SEITE' ? seitenAdresse : f.ort.replace('EIGEN', BASIS);
    const meldung = { text: () => f.text, location: () => ({ url: ort }) };
    const ist = istRauschen(meldung, seitenAdresse) ? 'rauschen' : 'fehler';
    const ok = ist === f.soll;
    if (ok) erfuellt++;
    console.log(`${ok ? ' ok ' : 'FEHL'}  ${String(f.nr).padStart(2)}  `
      + `soll ${f.soll.padEnd(8)} ist ${ist.padEnd(8)}  ${f.grund}`);
  }
  /* 18 bis 23: der abgebrochene Abruf beim Verlassen der Seite (WebKit).
   * Er haengt an einem ZUSTAND — laeuft gerade eine Navigation? —,
   * deshalb eine nachgebaute Seite mit eigener Uhr statt eines Browsers. */
  const ABGANG = [
    { nr: 18, soll: 'rauschen', grund: 'WebKit: Abruf waehrend laufender Navigation abgebrochen',
      schritte: ['nav'], text: 'EIGEN_HOST/api/wartungslauf.php due to access control checks.' },
    { nr: 19, soll: 'rauschen', grund: 'dasselbe, Meldung kurz (< 1 s) nach dem Dokumentwechsel',
      schritte: ['nav', 'fertig', '+500'], text: 'EIGEN_HOST/api/kontopaar.php due to access control checks.' },
    { nr: 20, soll: 'fehler',   grund: 'dieselbe Meldung OHNE Seitenwechsel — bleibt ein Fehler',
      schritte: [], text: 'EIGEN_HOST/api/wartungslauf.php due to access control checks.' },
    { nr: 21, soll: 'fehler',   grund: 'dieselbe Meldung 2 s nach dem Wechsel — bleibt ein Fehler',
      schritte: ['nav', 'fertig', '+2000'], text: 'EIGEN_HOST/api/wartungslauf.php due to access control checks.' },
    { nr: 22, soll: 'fehler',   grund: 'fremde Herkunft waehrend der Navigation — bleibt ein Fehler',
      schritte: ['nav'], text: '/beispiel.example/api/x due to access control checks.' },
    { nr: 23, soll: 'fehler',   grund: 'anderer Wortlaut waehrend der Navigation — bleibt ein Fehler',
      schritte: ['nav'], text: 'TypeError: Load failed' },
    { nr: 24, soll: 'fehler',   grund: 'Navigation vor 31 s begonnen und nie fertig — bleibt ein Fehler',
      schritte: ['nav', '+31000'], text: 'EIGEN_HOST/api/wartungslauf.php due to access control checks.' },
  ];
  const host = new URL(BASIS).host;
  for (const f of ABGANG) {
    let uhr = 1000000;
    const hoerer = {};
    const rahmen = {};
    const seite = { on: (n, fn) => { hoerer[n] = fn; }, mainFrame: () => rahmen, url: () => BASIS + '/index.php' };
    const pruefe = abgangBeobachten(seite, { jetzt: () => uhr });
    for (const x of f.schritte) {
      if (x === 'nav') hoerer.request({ isNavigationRequest: () => true, frame: () => rahmen });
      else if (x === 'fertig') hoerer.framenavigated(rahmen);
      else uhr += Number(x);
    }
    const ist = pruefe(f.text.replace('EIGEN_HOST', '/' + host)) ? 'rauschen' : 'fehler';
    const ok = ist === f.soll;
    if (ok) erfuellt++;
    console.log(`${ok ? ' ok ' : 'FEHL'}  ${String(f.nr).padStart(2)}  `
      + `soll ${f.soll.padEnd(8)} ist ${ist.padEnd(8)}  ${f.grund}`);
  }
  /* 25 bis 32: DIE DREI SEITENREGELN (Nr. 530) an einer nachgebauten Seite
   * im Browser — die Abnahme von Nr. 530: Knopf zwischen Abschnitten,
   * Lesespalte auf einer Einstellungsseite und ein zweiter Satz sind je ein
   * Befund; ihre Gegenstuecke sind keiner. */
  const SEITE = (inhalt, breit = 'none') => `<!doctype html><meta charset="utf-8">
    <style>body{margin:0}.inhalt{padding:16px 24px}.karte{display:block;max-width:${breit}}
    .knopf{display:inline-block;height:36px}</style>
    <div class="rahmenkarte rahmenkarte-abschnitte"><main class="inhalt" id="inhalt">${inhalt}</main></div>`;
  const K = (titel, text = '') => `<section class="karte"><h2 class="karte-titel">${titel}</h2>`
                                + `<div class="karte-inhalt">${text}</div></section>`;
  const REGELN = [
    { nr: 25, grund: 'Knopf zwischen zwei Abschnitten ist ein Befund', was: 'knopf', soll: 1,
      html: SEITE(K('A') + '<button class="knopf">Speichern</button>' + K('B')) },
    { nr: 26, grund: 'Knopf als letztes Element im Abschnitt ist keiner', was: 'knopf', soll: 0,
      html: SEITE(K('A', '<button class="knopf">Speichern</button>') + K('B')) },
    { nr: 27, grund: 'Lesespalte auf einer Einstellungsseite: rechte Kante verfehlt', was: 'kante', soll: 1,
      html: SEITE(K('A') + K('B'), '760px') },
    { nr: 28, grund: 'Abschnitte bis an den Rand: rechte Kante gehalten', was: 'kante', soll: 0,
      html: SEITE(K('A') + K('B')) },
    { nr: 29, grund: 'zwei Saetze in einer Karte sind ein Befund', was: 'saetze', soll: 1,
      html: SEITE(K('A', '<p class="feld-hinweis">Erster Satz. Zweiter Satz.</p>')) },
    { nr: 30, grund: 'ein Satz mit Abkuerzung und Fassungsnummer ist einer', was: 'saetze', soll: 0,
      html: SEITE(K('A', '<p class="feld-hinweis">Gilt z. B. ab Web 24.2 fuer Nr. 5 jedes Konto.</p>')) },
    { nr: 31, grund: 'Saetze in einer Meldung zaehlen nicht', was: 'saetze', soll: 0,
      html: SEITE(K('A', '<div class="meldung"><p class="feld-hinweis">Eins. Zwei. Drei.</p></div>')) },
    { nr: 32, grund: 'ein Rest ohne Satzzeichen ab vier Woertern zaehlt mit', was: 'saetze', soll: 1,
      html: SEITE(K('A', '<p class="feld-hinweis">Ein Satz. Und hier noch vier Woerter</p>')) },
    { nr: 33, grund: 'ein Leerzustand neben dem Erklaersatz zaehlt nicht', was: 'saetze', soll: 0,
      html: SEITE(K('A', '<p class="feld-hinweis">Vorschlaege je Rolle.</p><p class="feld-hinweis">Noch keine Eintraege.</p>')) },
  ];
  const probeBrowser = await starten(PW, MOTOR, {});
  const probe = await probeBrowser.newPage({ viewport: { width: 1280, height: 800 } });
  for (const f of REGELN) {
    await probe.setContent(f.html);
    const r = await probe.evaluate(seitenregelnMessen);
    const ist = f.was === 'knopf' ? r.knopf.length
              : f.was === 'saetze' ? r.saetze.length
              : (Math.abs(r.kante) > 1 ? 1 : 0);
    const ok = ist === f.soll;
    if (ok) erfuellt++;
    console.log(`${ok ? ' ok ' : 'FEHL'}  ${String(f.nr).padStart(2)}  `
      + `soll ${String(f.soll).padEnd(8)} ist ${String(ist).padEnd(8)}  ${f.grund}`);
  }
  await probeBrowser.close();
  const alle = SELBSTPROBE.length + ABGANG.length + REGELN.length;
  console.log(`\n${erfuellt} von ${alle} Faellen erwartungsgemaess, `
    + `${alle - erfuellt} nicht.`);
  process.exit(erfuellt === alle ? 0 : 1);
}

/* ---- Die drei Seitenregeln ------------------------------------------------
 *
 * DREI SEITENREGELN (Konzept OF, OF-01, E-OF-49; Anlass: Nr. 530).
 * Sie gelten fuer jede Seite und standen bis Web 24.1 nur als
 * Handregel in Design.md 6 — ein Knopf zwischen zwei Abschnitten oder
 * ein zweiter Satz in einer Karte fiel nur beim Ansehen auf.
 *
 * (1) KNOPF ZWISCHEN ABSCHNITTEN: ein sichtbarer `.knopf` im Inhalt,
 * der in keiner Karte, keiner Titelzeile, keiner Speicherleiste,
 * keiner Meldung und keinem Dialog steht und vor UND hinter dem
 * eine sichtbare Karte liegt. Er gehoert optisch zur falschen.
 * (2) EINE RECHTE KANTE: In `.rahmenkarte-abschnitte` reicht die
 * rechteste Karte an die Inhaltskante (Innenkante von `.inhalt`,
 * 1 px Spiel). Gemessen ab 1024 px — darunter gibt es keine
 * Rahmenkarte.
 * (3) EIN SATZ JE KARTE: Saetze in `.feld-hinweis` je Karte, ohne
 * Meldungen, Zeilen (Befundzeilen der Statusseite), Dialoge und
 * Kopierwerte; dazu `.seiten-erklaerung` je Seite. Gezaehlt nach
 * Design.md 6 (E-P5c-128): Ein Satz endet mit `.`, `!` oder `?`
 * vor Grossbuchstaben oder am Ende; ein Rest ohne Satzzeichen
 * zaehlt ab vier Woertern. Nur was sichtbar ist — ein bedingter
 * Satz zaehlt, wenn er dasteht.
 *
 * EINE EIGENE FUNKTION, im Browser ausgewertet (`seite.evaluate`), damit die
 * Selbstprobe sie an einer nachgebauten Seite fahren kann — eine Messung, die
 * nur an echten Seiten liefe, haette nie bewiesen, dass sie anschlaegt. */
function seitenregelnMessen() {
        const sichtbar = el => el.getClientRects().length > 0 && !el.closest('[hidden]');
        const inhalt = document.getElementById('inhalt');
        const ergebnis = { knopf: [], kante: null, saetze: [], gezaehlt: 0 };
        if (!inhalt) { return ergebnis; }
        const name = el => ((el.querySelector('.karte-titel, h2, h3') || {}).textContent || '(ohne Titel)')
                            .trim().replace(/\s+/g, ' ').slice(0, 40);
        const karten = Array.from(inhalt.querySelectorAll('section.karte, details.karte')).filter(sichtbar);
        const VOR = Node.DOCUMENT_POSITION_PRECEDING, NACH = Node.DOCUMENT_POSITION_FOLLOWING;
        for (const k of Array.from(inhalt.querySelectorAll('.knopf')).filter(sichtbar)) {
          if (k.closest('.karte, .titelzeile, .speichern, .meldung, dialog, .blatt, .reiter, .listenkopf, .listenfuss, .hinweise')) { continue; }
          const davor  = karten.some(x => k.compareDocumentPosition(x) & VOR);
          const danach = karten.some(x => k.compareDocumentPosition(x) & NACH);
          if (davor && danach) { ergebnis.knopf.push((k.textContent || '').trim().replace(/\s+/g, ' ').slice(0, 30)); }
        }
        const rk = document.querySelector('.rahmenkarte-abschnitte');
        if (rk && window.innerWidth >= 1024 && karten.length) {
          const st = getComputedStyle(inhalt);
          const kante = inhalt.getBoundingClientRect().right - parseFloat(st.paddingRight);
          const rechts = Math.max(...karten.map(x => x.getBoundingClientRect().right));
          ergebnis.kante = Math.round(kante - rechts);
        }
        const saetze = t => {
          const s = t.replace(/\b(z|d|u|o)\.\s?(B|h|a|ä)\./g, '$1$2')
                     .replace(/\b(Nr|bzw|ca|vgl|ggf|inkl|max|min|Min|Std|etc)\./g, '$1')
                     .replace(/(\d)\.(\d)/g, '$1$2').trim();
          if (!s) { return 0; }
          const teile = s.split(/[.!?…](?=\s+[A-ZÄÖÜ„"»(]|\s*$)/).map(x => x.trim()).filter(Boolean);
          let n = (s.match(/[.!?…](?=\s+[A-ZÄÖÜ„"»(]|\s*$)/g) || []).length;
          const rest = /[.!?…]\s*$/.test(s) ? '' : teile[teile.length - 1] || '';
          if (rest && rest.split(/\s+/).length >= 4) { n++; }
          return n;
        };
        for (const k of karten) {
          let n = 0;
          for (const h of Array.from(k.querySelectorAll('.feld-hinweis')).filter(sichtbar)) {
            if (h.closest('.meldung, .zeile, dialog, .blatt, .codeblock') || h.closest('.karte') !== k) { continue; }
            /* LEERZUSTAENDE ZAEHLEN NICHT (Design.md 6): „Noch keine
               Einträge.", „Zurzeit keine." sind Zustand, keine Erklärung. Sie
               tragen keine eigene Klasse; erkannt werden sie am Anfang. */
            if (/^\s*(Noch kein|Zurzeit kein|Kein[e]? )/.test(h.innerText || '')) { continue; }
            n += saetze(h.innerText || '');
          }
          ergebnis.gezaehlt++;
          if (n > 1) { ergebnis.saetze.push(name(k) + ' (' + n + ')'); }
        }
        let seite = 0;
        for (const h of Array.from(inhalt.querySelectorAll('.seiten-erklaerung')).filter(sichtbar)) {
          seite += saetze(h.innerText || '');
        }
        if (seite > 1) { ergebnis.saetze.push('Seitenerklärung (' + seite + ')'); }
        return ergebnis;
}

/* ---- Der Textkontrast (`--dunkel`, Anlass: Nr. 521) -----------------------
 *
 * axe-core rechnet je Text die Farbe gegen die Flächen, die wirklich darunter
 * liegen, mit 4,5 : 1 und 3 : 1 für große Schrift. Was es nicht entscheiden
 * kann (Text über einem Bild), zählt es als `unklar`; die Zahl steht im
 * Bericht und hält nicht auf. `geprueft` zählt die Textknoten, damit null
 * Befunde nicht dasselbe heißen wie nichts gemessen. */
async function kontrastMessen() {
  const r = await window.axe.run(document, { runOnly: ['color-contrast'] });
  const knoten = (l) => l.reduce((n, x) => n + x.nodes.length, 0);
  return {
    geprueft: knoten(r.passes) + knoten(r.violations),
    unklar: knoten(r.incomplete),
    funde: r.violations.flatMap((v) => v.nodes).map((n) => {
      const d = (n.any[0] || {}).data || {};
      return { wo: n.target.join(' '), vorn: d.fgColor, grund: d.bgColor,
               ist: d.contrastRatio, soll: d.expectedContrastRatio };
    }),
  };
}

rmSync(AUSGABE, { recursive: true, force: true });
mkdirSync(join(AUSGABE, 'einzeln'), { recursive: true });
mkdirSync(join(AUSGABE, 'bogen'), { recursive: true });
mkdirSync(join(AUSGABE, 'texte'), { recursive: true });

const browser = await starten(PW, MOTOR, { finger: FINGER });

/* EINE Seite je Rolle, nicht eine je Aufnahme.
 *
 * Der Inhaltsschluessel liegt nach der Anmeldung im sessionStorage — und der
 * ist an die REGISTERKARTE gebunden, nicht an den Browserkontext. Der erste
 * Entwurf oeffnete je Aufnahme eine neue Seite; jede davon startete mit
 * leerem sessionStorage, und auf jedem Bild stand der Entsperrdialog statt
 * des Inhalts. Genau die Angaben, um die es geht (Einsatzort, Diagnose,
 * Alter), waren auf keinem der 232 Bilder zu sehen.
 *
 * Also: anmelden, die Seite behalten, fuer jede Breite nur die Fenstergroesse
 * aendern. Das haelt den Schluessel und ist nebenbei erheblich schneller. */
/* Die eigentliche Anmeldung — als eigener Schritt, weil sie MITTEN IM LAUF
 * wiederholt werden muss (siehe `sitzungHalten`).
 *
 * Rueckgabe `{ ok, grund }` und nicht mehr nur ein Wahrheitswert:
 * Scheitert der Zweitfaktor, steht der Grund nicht auf der Seite, die danach
 * zu lesen ist — im Einrichtungstor steht gar keiner. `grund` ist leer, wenn
 * die Seite selbst ihn traegt; `anmelden()` liest ihn dann wie bisher dort. */
async function anmeldenAuf(seite, rolle) {
  if (rolle === 'aus') { return { ok: true }; }
  const konto = KONTEN[rolle];
  await seite.goto(`${BASIS}/login.php`, { waitUntil: 'domcontentloaded' });
  await seite.fill('input[name="email"]', konto.email);
  await seite.fill('input[name="password"]', konto.pw);
  await Promise.all([
    seite.waitForNavigation({ waitUntil: 'domcontentloaded', timeout: 90000 }),
    seite.click('#loginform button[type="submit"]'),
  ]);

  /* DER CODE-SCHRITT DES ZWEITFAKTORS.
   *
   * Das Pruefkonto `admin@example.invalid` ist eine BetreiberIn und hat einen
   * Zweitfaktor. Nach dem Passwort steht die Seite deshalb WIEDER unter
   * `login.php` und fragt nach dem Code; die Adresspruefung darunter hielte
   * das zu Recht fuer gescheitert, und der Lauf kaeme ohne Admin-Bilder
   * zurueck. `codeSchritt()` (motor.mjs) rechnet den Code und schickt ihn ab.
   *
   * DAS EINRICHTUNGSTOR MELDET ER ALS SCHEITERN, und das ist hier der
   * wichtigere Teil. Eine Pflichtrolle ohne Zweitfaktor landet auf
   * `zweitfaktor.php` — eine Adresse OHNE `login.php`. Die Pruefung darunter
   * liesse sie durch, und der Lauf fotografierte das Tor unter dem Namen
   * jeder Admin-Seite: die Falle der verlorenen Sitzung, diesmal mit einem Tor statt
   * der Anmeldeseite. */
  const zf = await codeSchritt(seite);
  if (!zf.ok) { return { ok: false, grund: zf.meldung }; }
  if (seite.url().includes('login.php')) { return { ok: false, grund: '' }; }

  /* DAS EINWILLIGUNGSTOR DURCHKLICKEN.
   *
   * Hat die Installation Nutzungsbedingungen oder eine Vereinbarung zur
   * Auftragsverarbeitung in Kraft, landet JEDES angemeldete Konto auf
   * `einwilligung.php`, bis es angenommen hat. Für den Bilderlauf heißt
   * das: Jede Aufnahme zeigt das Tor statt der Seite, die gemessen werden
   * soll.
   *
   * Gefunden am 16.09.2026, und der Lauf hat es selbst gemeldet — „OHNE
   * BILD: 32 Aufnahmen — 32× Seite leitete auf die Anmeldung um". Ohne
   * diesen Block stünde die nächste Instanz vor 52 Konsolenfehlern und
   * einer Zahl, die nichts misst.
   *
   * ES WIRD GEKLICKT UND NICHT ÜBERGANGEN: Das Tor ist echtes Verhalten der
   * Anwendung, kein Hindernis des Prüfstands. Ein Bilderlauf, der es
   * aushebelte, misste eine Anwendung, die es so nicht gibt. */
  if (seite.url().includes('einwilligung.php')) {
    /* HAEKCHEN, NICHT SCHALTER. Bis dahin stand hier
     * `.schalter-box`; das Tor fuehrte Schiebeschalter, und die sind durch
     * gewoehnliche Kontrollkaestchen ersetzt worden — eine
     * Willenserklaerung kennt nur eine Richtung.
     *
     * DER AUSWAHLPFAD IST ABSICHTLICH ALLGEMEIN (`input[type=checkbox]`
     * innerhalb des Formulars) und nicht an einer Klasse aufgehaengt: Diese
     * Stelle ist beim Umbau umgefallen, weil sie eine Klasse kannte, die
     * die Anwendung geaendert hat. Der Fehler war gut zu sehen, weil die
     * Anmeldung die Meldung der Seite mitgibt — ohne sie
     * stuende hier nur „Anmeldung gescheitert". */
    const boxen = await seite.locator('form input[type=checkbox]').count();
    for (let i = 0; i < boxen; i++) {
      await seite.locator('form input[type=checkbox]').nth(i)
                 .evaluate(el => { el.checked = true; });
    }
    await Promise.all([
      seite.waitForNavigation({ waitUntil: 'domcontentloaded', timeout: 30000 }).catch(() => {}),
      seite.click('form:not([data-ankuendigung-weg]) button[type="submit"]'),
    ]);
    if (seite.url().includes('einwilligung.php')) { return { ok: false, grund: '' }; }
  }
  return { ok: true };
}

async function anmelden(rolle) {
  const kontext = await browser.newContext({
    ignoreHTTPSErrors: istOertlich(BASIS), deviceScaleFactor: SKALA,
    viewport: { width: 1280, height: 900 },
    hasTouch: FINGER,
    colorScheme: DUNKEL ? 'dark' : 'light',
  });
  /* DER WARTUNGSLAUF BLEIBT AUS: Er packt und dünnt im
     Browser aus, sobald eine Seite ihn anstößt (Startseite, Reiter Backup),
     und das Ausdünnen ändert die Punkte — mitten in einem Vergleich wäre das
     eine Abweichung, die keine ist. Die Antwort sagt „nichts fällig" — ein
     Abbruch schriebe einen Fehler in die Konsole. Gemessen wird er in seiner
     eigenen Probe. */
  await kontext.route('**/api/wartungslauf.php', (r) => r.fulfill({ status: 200,
    contentType: 'application/json', body: '{"ok":true,"spuren":[],"aufzeichnungen":0,"diensttage":0}' }));
  await kachelnAusAblage(kontext);
  const seite = await kontext.newPage();
  const drin = await anmeldenAuf(seite, rolle);
  if (!drin.ok) {
    const konto = KONTEN[rolle];
    /* DIE MELDUNG DER SEITE MITNEHMEN. „Anmeldung gescheitert" allein laesst
     * raten; der haeufigste Grund ist kein falsches Passwort, sondern der
     * Ratenschutz: Wer den Lauf mehrmals hintereinander startet, stolpert
     * ueber den Demo-Topf („vorübergehend gesperrt — wieder ab HH:MM").
     * Das ist richtiges Verhalten der Anwendung und kein Fehler des
     * Pruefstands — man muss es nur lesen koennen.
     *
     * DER GRUND DES ZWEITFAKTORS GEHT VOR: Im Einrichtungstor
     * steht keine Meldung, und „zweimal abgewiesen" steht nirgends auf der
     * Seite. */
    if (drin.grund) {
      throw new Error(`Anmeldung als ${konto.email} gescheitert — ${drin.grund}`);
    }
    const grund = await seite.locator('.meldung, .hinweis, .warnung')
      .allTextContents().then(t => t.join(' · ').replace(/\s+/g, ' ').trim())
      .catch(() => '');
    throw new Error(`Anmeldung als ${konto.email} gescheitert`
      + (grund ? ` — die Seite sagt: ${grund.slice(0, 200)}` : ''));
  }

  /* Die Fehlersammlung haengt an der Seite und wird je Aufnahme geleert. */
  const fehler = [];
  let adresse = '';
  seite.on('console', m => {
    if (m.type() === 'error' && !istRauschen(m, adresse)) {
      const ort = (m.location && m.location().url) || '';
      fehler.push(m.text() + (ort ? '  [' + ort + ']' : ''));
    }
  });
  /* Seitenfehler zählen alle — außer dem einen Hinweis, den nur WebKit als
   * Fehler wirft (`harmloserResizeHinweis()` in motor.mjs). */
  /* Ein Abruf, den das Verlassen der Seite abbrach, kommt hier gar nicht erst
   * an — den hält `starten()` für alle Werkzeuge zurück (motor.mjs). */
  seite.on('pageerror', e => { if (!harmloserResizeHinweis(e.message)) { fehler.push('pageerror: ' + e.message); } });

  /* ---- Die Eingabeart haelt nicht von selbst -----------------------------
   *
   * `hasTouch` am Kontext setzt sie richtig — aber nur bis zum ersten
   * VOLLSEITEN-SCREENSHOT. Danach meldet der Browser wieder `hover: hover`
   * und `pointer: fine`, und ab 1024 px misst der Lauf 36 statt der
   * erwarteten 44 px. Gemessen im ersten `--finger`-Lauf: bei 360 px
   * `hover:false fine:false`, ab 390 px `true`/`true` — der Lauf meldete
   * daraufhin 28 „falsche" Knopfhoehen, die keine waren. Ein Pruefmittel,
   * das seine eigene Emulation verliert, misst etwas anderes, als es sagt.
   *
   * `Emulation.setEmulatedMedia` HILFT HIER NICHT: Es kennt `prefers-*` und
   * `forced-colors`, nicht `hover` und `pointer` — der Aufruf laeuft durch
   * und aendert nichts (gemessen). Was hilft, ist
   * `Emulation.setTouchEmulationEnabled`; die beiden Medienmerkmale folgen
   * daraus. Es wird deshalb vor JEDER Breite erneut gesendet. */
  /* NUR CHROMIUM HAT CDP. Der Lauf faehrt auch Firefox und WebKit;
   * `newCDPSession` wirft dort. Der Aufruf haengt ohnehin am
   * Fingerlauf — der Zeigerlauf braucht ihn nicht (siehe unten). */
  const cdp = (FINGER && MOTOR === 'chromium') ? await kontext.newCDPSession(seite) : null;
  const eingabeart = async () => {
    /* NUR IM FINGERLAUF SENDEN. `setTouchEmulationEnabled {enabled:false}`
     * ist NICHT das Gegenteil von `{enabled:true}`: Gemessen an einem
     * Kontext mit `hasTouch:false` (also bereits Zeigergeraet) kippte der
     * Aufruf `hover` und `pointer` auf `none`/`coarse` — der Zeigerlauf mass
     * daraufhin 44 px, wo 36 stehen sollten, also denselben Fehler
     * spiegelverkehrt. Der Zeigerlauf braucht ihn ohnehin nicht: Sein
     * Zustand ist der Grundzustand des Browsers und geht nicht verloren. */
    if (!FINGER || !cdp) { return; }
    await cdp.send('Emulation.setTouchEmulationEnabled',
      { enabled: true, maxTouchPoints: 5 }).catch(() => {});
  };
  await eingabeart();

  return { kontext, seite, fehler, rolle, eingabeart, setzeAdresse: (a) => { adresse = a; } };
}

/* FUENF ROLLEN. Drei davon sind Pflichtrollen mit
 * Zweitfaktor und teilen das Geheimnis der Sandbox; weil kein Code zweimal
 * gilt, wartet der Rechner zwischen ihren Anmeldungen bis zu einem
 * Zeitschritt (tools/zweitfaktor/totp.php). */
const rollen = { aus: await anmelden('aus'), demo: await anmelden('demo'),
                 betreiberin: await anmelden('betreiberin'),
                 admin: await anmelden('admin'), support: await anmelden('support') };

/* ---- Platzhalter auflösen -------------------------------------------------
 *
 * Die Seitenliste kann keine Kennungen enthalten: Sie gehört ins
 * Repositorium, die Kennungen gehören zu EINER Installation. Sie werden
 * deshalb zur Laufzeit aus dem Bestand geholt — über dieselben Wege, die eine
 * NutzerIn ginge. */
async function platzhalter() {
  const s = rollen.demo.seite;
  /* UEBER DIE SITZUNGSWACHE. Diese Funktion laeuft als erste im
     Lauf und ist damit die erste, die einen faelligen Demo-Reset ausloest.
     Landete sie auf der Anmeldeseite, fand sie keine Einsatzzeile, lieferte
     ein leeres Verzeichnis — und alle vier Einsatzseiten wurden mit ihrem
     eigenen Platzhalter als Adresse aufgerufen. Der lokale Server antwortet
     darauf mit 200 und der Startseite; acht Bilder je Seite, alle falsch,
     kein Fehler. Genau die Falle der Seite ohne Parameter, eine Ebene tiefer. */
  await gehZu(rollen.demo, `${BASIS}/index.php`, 'index.php');

  /* Auf die ERSTE Einsatzzeile warten, nicht auf eine feste Zeit. Die
   * Tagesübersicht holt ihre Einsätze über api/day.php nach; eine Wartezeit
   * ist geraten, ein Selektor nicht. Der erste Anlauf wartete 1,5 s und lief
   * in einen Timeout beim Klick — die Tabelle war noch leer. */
  await s.waitForSelector('#missions tbody tr, .kachel', { timeout: 30000 }).catch(() => {});
  await s.waitForTimeout(300);

  /* Kennungen aus dem Seitenzustand lesen statt aus einem Klick: Ein Klick
   * prüft den Bedienweg, und der wird anderswo geprüft — hier soll er nur
   * eine Adresse liefern, und dabei darf er nicht die Aufnahme aufhalten. */
  const kennung = await s.evaluate(() => ({
    tag: (typeof currentDayId !== 'undefined' && currentDayId) || null,
    einsatz: (typeof dayMissions !== 'undefined' && dayMissions[0]) ? dayMissions[0].id : null,
  })).catch(() => ({ tag: null, einsatz: null }));

  let { tag, einsatz } = kennung;
  if (!einsatz) {                       // Rückfall: über den Klick
    await Promise.all([
      s.waitForNavigation({ waitUntil: 'domcontentloaded', timeout: 30000 }),
      s.locator('#missions tbody tr').first().click(),
    ]).catch(() => {});
    einsatz = new URL(s.url()).searchParams.get('id');
  }

  /* NULL STATT EINES RUECKFALLS. Frueher lieferte ein nicht
     aufloesbarer Platzhalter entweder 'index.php' (Tag-Seiten) oder gar
     keinen Eintrag (Einsatz-Seiten). Beides endete in einem Bild der
     falschen Seite unter dem richtigen Namen: einmal die Startseite als
     „Diensttag Datum aendern", einmal die Startseite als „Einsatzformular".
     Ein fehlender Wert ist jetzt ausdruecklich `null` und fuehrt dazu, dass
     die Seite NICHT fotografiert wird. */
  const p = {
    '__EINSATZ__':     einsatz ? `einsatz.php?id=${einsatz}`            : null,
    '__FORMULAR__':    einsatz ? `einsatz_form.php?id=${einsatz}`       : null,
    '__VERSCHIEBEN__': einsatz ? `einsatz_verschieben.php?id=${einsatz}`: null,
    '__LOESCHEN__':    einsatz ? `einsatz_loeschen.php?id=${einsatz}`   : null,
    '__TAG_DATUM__':    tag ? `diensttag_datum.php?d=${tag}`    : null,
    '__TAG_LOESCHEN__': tag ? `diensttag_loeschen.php?d=${tag}` : null,
    /* Die Zusammenfuehrung braucht ihren Zieltag genauso — sie stand einmal
       OHNE Parameter in der Seitenliste und lieferte deshalb 404 mit der
       Abbruchseite. Acht Bilder, alle von der falschen Seite, und der Lauf
       meldete „kein Ueberlauf". Dieselbe Falle, ein drittes Mal. */
    '__TAG_ZUSAMMEN__': tag ? `diensttag_zusammenfuehren.php?d=${tag}` : null,
    '__TAG_SPUREN__':   tag ? `tag_spuren.php?d=${tag}`               : null,
  };

  /* DIE STANDORTSEITE BRAUCHT IHREN STANDORT. Sie ersetzt den
     Reiter „Rettungsmittel", und dessen Adresse gibt es nicht mehr. Die
     Kennung kommt aus der Liste — ueber denselben Weg, den eine NutzerIn
     geht —, und ein nicht aufgeloester Platzhalter ist `null` und fuehrt
     dazu, dass die Seite NICHT fotografiert wird. Ein Ruecklauf auf die
     Liste ergaebe zwei Namen fuer dasselbe Bild; genau davor warnt der
     Kommentar darueber. */
  const d = rollen.demo.seite;
  await gehZu(rollen.demo, `${BASIS}/einstellungen.php?t=standorte`,
              'einstellungen.php?t=standorte');
  const sHref = await d.locator('a.zeile[href*="t=standort&s="]').first()
                       .getAttribute('href').catch(() => null);
  p['__STANDORT__'] = sHref || null;

  /* `__ADMIN_STANDORT__` GIBT ES NICHT MEHR. Der Platzhalter zeigte auf
     die Standortseite der systemweiten Stammdatenpflege; sie ist mit dem
     Modell gestrichen. Er war ohnehin nie aufloesbar — der
     Referenzbestand hat keinen zentralen Standort, und die acht Aufnahmen
     fielen jedes Mal aus. */
  const a = rollen.betreiberin.seite;
  await gehZu(rollen.betreiberin, `${BASIS}/admin_users.php`, 'admin_users.php');
  const href = await a.locator('a[href*="admin_user.php?id="]').first()
                      .getAttribute('href').catch(() => null);
  p['__KONTO__'] = href || null;
  /* EIN KONTO, DAS AUCH DER SUPPORT OEFFNEN DARF. Seine Liste zeigt
     keine Konten mit Rechten — der erste Eintrag dort ist also
     eine NutzerIn, und die Kontoseite laesst sich in allen drei Rollen
     aufnehmen. `__KONTO__` bleibt, wie es war: das erste Konto der Liste der
     BetreiberIn. */
  await gehZu(rollen.support, `${BASIS}/admin_users.php`, 'admin_users.php');
  const hrefN = await rollen.support.seite.locator('a[href*="admin_user.php?id="]').first()
                      .getAttribute('href').catch(() => null);
  p['__KONTO_NUTZERIN__'] = hrefN || null;

  /* ---- DREI SEITEN, DIE ES ERST SEIT DEM DEMO-AUSBAU GIBT ----------------
   *
   * Die Platzhalter darueber nehmen den ERSTEN Diensttag der Uebersicht und
   * seinen ersten Einsatz. Das ist fuer die meisten Seiten richtig — sie
   * sollen irgendeinen befuellten Tag zeigen — und fuer drei Faelle falsch:
   * Der erste Tag hat einen Standort, eine Spur und keine Winde, und genau
   * die drei Gegenteile sind seit dem Demo-Ausbau im Bestand.
   *
   *   __TAG_OHNE_STANDORT__  Tagesuebersicht eines Diensttags OHNE Standort
   *                          (D20) — kein Standortfeld, keine Rollen
   *   __EINSATZ_WINDE__      Einsatzansicht eines BODEN-Bergwachteinsatzes
   *                          mit Winde (D19) — die Windenkacheln, die es vor
   *                          einmal am Boden nicht geben konnte
   *   __TAG_LUFTLINIE__      Tageskarte eines Diensttags, dessen Einsaetze
   *                          Koordinaten, aber KEINE Spur haben (D21) — die
   *                          gestrichelten Luftlinien aus `start_src`,
   *                          dem Transportziel im `pat_blob`
   *
   * GESUCHT WIRD UEBER DEN INHALT, NICHT UEBER EINEN NAMEN ODER EINE NUMMER.
   * Kennungen wandern bei jedem Neubau des Referenzbestands, und ein Name
   * („Boxkampf …") waere ein zweiter Ort, an dem die Quelldaten stehen. Der
   * Bestand wird deshalb gefragt: ein Tag ohne `base_name`, ein Einsatz mit
   * `winch` an einem bodengebundenen Bergwachttag, ein Tag ohne Spurpunkte.
   * Findet sich keiner, bleibt der Platzhalter `null` — die Seite wird dann
   * NICHT fotografiert und steht im Bericht als nicht aufgeloest. Das ist die
   * richtige Antwort: Ein Bestand ohne diese Faelle soll keine Bilder
   * liefern, die so aussehen, als haette er sie.
   *
   * ZWEI GEZIELTE ABFRAGEN STATT EINUNDZWANZIG. `api/day.php?d=` liefert die
   * Spur mit; ueber alle Diensttage zu gehen waere ein paar Megabyte JSON bei
   * jedem Lauf. Die Liste sagt schon, welche Tage ueberhaupt in Frage kommen:
   * `base_name === null` fuer die beiden Veranstaltungstage, `art_symbol ===
   * 'bergwacht'` mit `kind === 'ground'` fuer die Windenkacheln. */
  const tagListe = await s.evaluate(async (b) => {
    const r = await fetch(b + '/api/day.php', { credentials: 'same-origin' });
    return (await r.json()).days || [];
  }, BASIS).catch(() => []);

  const tagInhalt = (id) => s.evaluate(async ([b, d]) => {
    const r = await fetch(b + '/api/day.php?d=' + d, { credentials: 'same-origin' });
    return await r.json();
  }, [BASIS, id]).catch(() => null);

  p['__TAG_OHNE_STANDORT__'] = null;
  p['__TAG_LUFTLINIE__']     = null;
  p['__EINSATZ_WINDE__']     = null;

  for (const t of tagListe.filter((x) => x.base_name === null)) {
    const i = await tagInhalt(t.id);
    const m = (i && i.missions) || [];
    if (!m.length) { continue; }
    /* Die Punkte heissen `spur_stuecke` (verschlossen) und nicht mehr
       `track`; bis zum 18.10.2026 fand die Suche deshalb keinen
       Tag mit Spur, und zehn Aufnahmen blieben ohne Bild. */
    const mitSpur = m.filter((x) => (x.spur_stuecke || x.track || []).length > 0).length;
    if (!p['__TAG_OHNE_STANDORT__'] && mitSpur > 0) {
      p['__TAG_OHNE_STANDORT__'] = `index.php?d=${t.id}`;
    }
    if (!p['__TAG_LUFTLINIE__'] && mitSpur === 0
        /* Das Transportziel liegt im `pat_blob`; `dest_lat`
           steht nicht mehr in der Antwort, und `undefined !== null` war
           immer wahr — jeder Tag ohne Spur galt als Luftlinientag. */
        && m.some((x) => x.pat_blob != null || x.start_src != null)) {
      p['__TAG_LUFTLINIE__'] = `index.php?d=${t.id}`;
    }
  }

  for (const t of tagListe.filter((x) => x.art_symbol === 'bergwacht'
                                      && x.kind === 'ground')) {
    const i = await tagInhalt(t.id);
    const m = ((i && i.missions) || []).find((x) => x.winch === true);
    if (m) { p['__EINSATZ_WINDE__'] = `einsatz.php?id=${m.id}`; break; }
  }

  /* __TAG_SCHNITT__: ein Diensttag, dessen ERSTES Ruhesegment mit Punkten
     mindestens 70 Minuten dauert. Die Bedienschritte
     `schnitt-grund` und `schnitt-vorschau` oeffnen dessen Schneide-Bereich —
     das erste „Schneiden" auf der Seite — und brauchen Platz fuer eine
     Auswahl von 66 Minuten. Gesucht ueber den Inhalt, wie oben. */
  p['__TAG_SCHNITT__'] = null;
  for (const t of tagListe) {
    const i = await tagInhalt(t.id);
    const segs = ((i && i.rest_segments) || []).filter((r) => r.n > 0);
    const erstes = segs[0];
    if (erstes && erstes.bis_ts != null && erstes.bis_ts - erstes.von_ts >= 70 * 60
        && !(erstes.schnitte || []).length) {
      /* MIT `#ruheliste` (seit Web 24.8.0, E-OF-05): Die Karte steht nicht
         mehr von selbst da, die Adresse oeffnet sie wie der Menueeintrag
         „Einsatz aus GPS-Daten ausschneiden". */
      p['__TAG_SCHNITT__'] = `index.php?d=${t.id}#ruheliste`;
      break;
    }
  }

  /* __TAG_NACHT__: ein LUFTdienst, dessen Einsaetze an zwei Ortsdaten
     beginnen (D22). Die Tagesansicht zeigt dann die Liste
     ueber Mitternacht; sortiert sie „Beginn" ueber die Uhrzeit allein, steht
     01:40 vor 23:50. `start_sort` traegt Datum UND Uhrzeit in Ortszeit. */
  p['__TAG_NACHT__'] = null;
  for (const t of tagListe.filter((x) => x.kind === 'air')) {
    const i = await tagInhalt(t.id);
    const daten = new Set(((i && i.missions) || []).map((x) => String(x.start_sort || '').slice(0, 10)));
    if (daten.size > 1) { p['__TAG_NACHT__'] = `index.php?d=${t.id}`; break; }
  }

  const fehlend = Object.entries(p).filter(([, v]) => v === null).map(([k]) => k);
  if (fehlend.length) {
    console.log('NICHT AUFGELÖST (diese Seiten werden nicht fotografiert): '
                + fehlend.join(', '));
  }
  return p;
}

const PLATZ = await platzhalter();

/* ---- Bedienschritte vor der Aufnahme -------------------------------------- */
/* EIN UNBEKANNTER SCHRITT IST EIN FEHLER, kein Achselzucken.
 *
 * Diese Funktion hatte kein `else`: Wer `"vorher": ["dialog"]` in die
 * Seitenliste schrieb, bekam anstandslos acht Bilder OHNE Dialog und einen
 * Bericht „0 Ueberlauf, 0 Konsolenfehler". Dieselbe Falle wie die
 * Seite ohne Parameter, die verlorene Sitzung und der falsche
 * Statuscode — zum vierten Mal, und jedes Mal ist das Muster dasselbe: Das
 * Werkzeug tut etwas anderes als bestellt und meldet Erfolg.
 *
 * Rueckgabe: null bei Erfolg, sonst der Fehlertext. */
/* ---- Die Kopplungskarte braucht ein GERAET auf der anderen Seite ----------
 *
 * Zwei ihrer drei Zustaende entstehen erst, wenn jemand einen Code eingibt,
 * den ein Geraet gezeigt hat. Die Probe ist dieses Geraet: Sie holt sich ueber
 * `pair.php` mit `aktion=start` eine Kopplungssitzung — genau so, wie eine Uhr
 * es tut, ueber echtes HTTP aus dem Seitenkontext. Keine Attrappe, kein
 * SQL-Handgriff; was fotografiert wird, ist der Zustand, den die Anwendung
 * wirklich zeigt.
 *
 * DER CODE WIRD JE SCHRITT EINMAL GEHOLT und ueber alle Breiten
 * wiederverwendet. Das ist kein Geiz, sondern noetig: Der Ratenschutz-Topf
 * `pair_start` laesst 20 Aufrufe je zehn Minuten und Adresse zu.
 * Ein Lauf mit einer Sitzung je Breite braeuchte sechzehn und stuende damit
 * knapp vor der Sperre — zusammen mit `tools/proben/kopplung/rundlauf.mjs` im
 * selben Zeitfenster darueber.
 *
 * Der Wartezustand braucht ueberhaupt nur EINEN Durchgang: Er haengt an der
 * PHP-Sitzung des Browsers, und die ueberlebt den Wechsel der Fensterbreite.
 * Ab der zweiten Breite steht die Karte schon richtig da.
 *
 * WAS ZURUECKBLEIBT: eine Kopplungssitzung, die nach zehn Minuten verfaellt,
 * und keine Geraetezeile — das Geraet sagt in diesem Lauf nie Ja. */
const kopplungsSitzungen = new Map();

async function kopplungSitzung(seite, schluessel, fehlerSammler) {
  if (kopplungsSitzungen.has(schluessel)) { return kopplungsSitzungen.get(schluessel); }
  const a = await seite.evaluate(async () => {
    try {
      const r = await fetch('pair.php', {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ aktion: 'start', geraet: { art: 'uhr', teil: '006-B4261-00' },
                               schluessel: await (async () => {
                                 /* Seit Web 26.0.0 verlangt `start` den Geräteschlüssel (SPK und
                                    Zusage, KA-17); ohne ihn 400 `schluessel`. Ein frisches Paar —
                                    das Gerät sagt in diesem Lauf nie Ja. */
                                 const kp = await crypto.subtle.generateKey({ name: 'ECDH', namedCurve: 'P-256' }, true, ['deriveBits']);
                                 const b64 = (u) => btoa(String.fromCharCode(...u));
                                 return { spk: b64(new Uint8Array(await crypto.subtle.exportKey('raw', kp.publicKey))),
                                          zusage: b64(crypto.getRandomValues(new Uint8Array(32))) };
                               })() }) });
      return { status: r.status, ...(await r.json()) };
    } catch (e) { return { status: 0, error: String(e) }; }
  });
  if (a.status !== 200 || !a.code) {
    fehlerSammler.push(`Kopplungssitzung nicht bekommen (HTTP ${a.status}, `
      + `${a.error || '—'}) — steht der Topf \`pair_start\` voll? Er lässt 20 Aufrufe `
      + 'je 10 Minuten und Adresse zu; ein Lauf von tools/proben/kopplung/rundlauf.mjs '
      + 'im selben Zeitfenster kann ihn gefüllt haben.');
    return null;
  }
  kopplungsSitzungen.set(schluessel, a);
  return a;
}

async function vorher(seite, schritte, fehlerSammler) {
  const BEKANNT = ['schublade', 'kopplung-dialog', 'kopplung-rueckfrage', 'kopplung-warten', 'tagdaten-adhoc',
                   'notfallblatt', 'code-schritt', 'codeblatt',
                   'schnitt-grund', 'schnitt-vorschau', 'nachladezeile'];
  for (const schritt of schritte || []) {
    if (!BEKANNT.includes(schritt)) {
      fehlerSammler.push(`Unbekannter Bedienschritt „${schritt}" — bekannt sind: `
                       + BEKANNT.join(', '));
      continue;
    }
    if (schritt === 'kopplung-dialog') {
      /* DER KOPPEL-DIALOG OFFEN, vor jeder Eingabe (Konzept OF, OF-09: seit
         Web 24.5 koppelt man im Dialog, E-OF-25). Der Schritt schreibt nichts.
         Die Seite steht in `seiten.json` VOR `33a`: Danach haelt die Sitzung
         eine angefangene Kopplung, und dann gibt die Seite keinen Dialog aus. */
      const auf = seite.locator('[data-dialog="koppeln"]').first();
      if (!(await auf.count())) {
        fehlerSammler.push('Kein Knopf zum Koppeln auf der Seite — Gerätelimit erreicht?');
        continue;
      }
      if (!(await seite.locator('dialog#koppeln[open]').count())) { await auf.click(); }
      await seite.locator('dialog#koppeln[open]').waitFor({ timeout: 5000 })
        .catch(() => fehlerSammler.push('Der Koppel-Dialog ging nicht auf.'));
      continue;
    }
    if (schritt === 'kopplung-rueckfrage' || schritt === 'kopplung-warten') {
      /* Steht die Karte schon im Wartezustand, ist nichts mehr zu tun — die
         PHP-Sitzung traegt ihn ueber die Breiten hinweg. */
      if (await seite.locator('#kopplung-warten').count()) { continue; }
      const sitzung = await kopplungSitzung(seite, schritt, fehlerSammler);
      if (!sitzung) { continue; }
      const feld = seite.locator('#koppeln input[name="code"]');
      if (!(await feld.count())) {
        fehlerSammler.push('Kein Feld „Code vom Gerät" auf der Seite — steht die '
                         + 'Kopplungskarte in einem anderen Zustand (Gerätelimit erreicht)?');
        continue;
      }
      /* Seit Web 24.5 steht das Feld im Koppel-Dialog (E-OF-25) — öffnen. */
      if (!(await seite.locator('dialog#koppeln[open]').count())
          && await seite.locator('[data-dialog="koppeln"]').count()) {
        await seite.locator('[data-dialog="koppeln"]').click();
      }
      await feld.fill(sitzung.code);
      await Promise.all([seite.waitForNavigation({ timeout: 30000 }),
                         seite.locator('#koppeln .knopf-primaer').click()]);
      if (schritt === 'kopplung-warten') {
        await Promise.all([seite.waitForNavigation({ timeout: 30000 }),
                           seite.locator('#koppeln .knopf-primaer').click()]);
      }
      await seite.waitForLoadState('networkidle');
      continue;
    }
    if (schritt === 'tagdaten-adhoc') {
      /* DAS FORMULAR „DIENSTTAG-DATEN" MIT AUFGEKLAPPTEM „ANDEREM
         RETTUNGSMITTEL". Das Konzept verlangt fuer diesen
         Zustand ein Bild und kein Mockup — die Felder sind vorhandene
         Bausteine, zu sehen ist nur, wie sie zusammenstehen.

         DER SCHRITT SCHREIBT NICHTS. Er oeffnet das Formular und waehlt den
         letzten Eintrag der Auswahl; gespeichert wird erst durch „Speichern",
         und das drueckt hier niemand. Der Diensttag bleibt also, wie er ist —
         wichtig, weil der Bilderlauf am Referenzbestand faehrt. */
      const knopf = seite.locator('#tagdatenknopf');
      if (!(await knopf.count())) { continue; }
      if ((await seite.locator('#dayform').getAttribute('hidden')) !== null) {
        await knopf.click();
        await seite.waitForTimeout(400);
      }
      const wahl = seite.locator('#vehsel');
      if (await wahl.count()) {
        await wahl.selectOption('adhoc');
        await seite.waitForTimeout(450);
      }
      continue;
    }
    if (schritt === 'notfallblatt') {
      /* DAS NOTFALLBLATT MIT SCHLUESSEL.
         Seit Web 24.11.0 (KA-02) nimmt `notfallblatt.php` nichts mehr an:
         Das Blatt holt Schluessel und Adresse per `postMessage` von dem
         Fenster, das es geoeffnet hat. Der Bilderlauf geht denselben Weg
         (`blattUeberFenster()`) und uebernimmt das gefuellte Blatt in die
         Seite, die er aufnimmt.

         DER CODE IST ERFUNDEN und entspricht nur dem Format (20 Zeichen aus
         dem Alphabet ohne 0/1/I/L/O/U, fuenf Vierergruppen). Er oeffnet
         nichts — das Blatt prueft ihn gegen das Muster, nicht gegen ein
         Konto, und mehr braucht ein Bild nicht. */
      await blattUeberFenster(seite, 'notfallblatt.php',
                              { code: 'K7MQ-3RXP-9TWB-2FHZ-VNJ4', konto: 'probe@example.org' });
      if ((await seite.locator('.blatt-druck-gruppe').filter({ hasText: /\S/ }).count()) !== 5) {
        fehlerSammler.push('Notfallblatt ohne Schlüsselblock — die Übergabe von Fenster '
                         + 'zu Fenster kam nicht an, oder der Code wurde abgewiesen (Format?).');
      }
      continue;
    }
    if (schritt === 'code-schritt') {
      /* DER CODE-SCHRITT DER ANMELDUNG. Er steht
         nur nach einem richtigen Passwort da, und zwar fuer ein Konto MIT
         Zweitfaktor — also das Pruefkonto. Der Schritt meldet es bis zum
         Code an und haelt dort an; den Code gibt er nicht ein.

         DER HALBE STAND LEBT FUENF MINUTEN in der Sitzung der Rolle „aus".
         Steht der Code-Schritt schon da (die vorige Breite hat ihn
         hergestellt), ist nichts zu tun. Die Seiten dieser Rolle danach
         zeigen keine Anmeldemaske, und `01-anmeldung` steht in der Liste
         davor — der halbe Stand faerbt kein anderes Bild. */
      if (await seite.locator('#codeform').count()) { continue; }
      await seite.fill('input[name="email"]', ADMIN.email);
      await seite.fill('input[name="password"]', ADMIN.pw);
      await seite.click('#loginform button[type="submit"]');
      try {
        await seite.waitForSelector('#codeform', { timeout: 90000 });
        await seite.waitForLoadState('networkidle');
      } catch {
        fehlerSammler.push('Kein Code-Schritt nach dem Passwort des Pruefkontos — hat '
                         + 'es keinen Zweitfaktor? `php tools/zweitfaktor/pruefkonto.php`');
      }
      continue;
    }
    if (schritt === 'codeblatt') {
      /* DAS CODEBLATT. Wie beim Notfallblatt: Seit Web 24.11.0 holt das
         Blatt die Codes per `postMessage` vom Ursprungsfenster (KA-02). Die
         Codes sind die festen des Pruefkontos (`tools/zweitfaktor/
         pruefkonto.php`); das Blatt prueft nur ihr Format, und die Adresse
         kommt aus der Sitzung. */
      await blattUeberFenster(seite, 'codeblatt.php', {
        codes: ['PRFA2345', 'PRFB2345', 'PRFC2345', 'PRFD2345', 'PRFE2345',
                'PRFF2345', 'PRFG2345', 'PRFH2345', 'PRFJ2345', 'PRFK2345'] });
      if ((await seite.locator('.blatt-codes li').count()) !== 10) {
        fehlerSammler.push('Codeblatt ohne zehn Codes — nicht angemeldet, oder die '
                         + 'Übergabe kam nicht an.');
      }
      continue;
    }
    if (schritt === 'schnitt-grund' || schritt === 'schnitt-vorschau') {
      /* DER SCHNEIDE-BEREICH MIT SEINER MELDUNG.
         `schnitt-grund`: Ende gleich Beginn — der Grund „Das Ende liegt vor
         dem Beginn." muss als rote Meldung mit Symbol stehen.
         `schnitt-vorschau`: Beginn des Segments bis 66 Minuten danach — der
         Erklaertext nennt die Dauer, „1h 06min".
         DER SCHRITT SCHREIBT NICHTS: „Einsatz erzeugen" drueckt niemand. Die
         Seite zeichnet die Segmentliste nach dem Laden; gewartet wird auf den
         Knopf, nicht auf eine Zeit. */
      /* ZWEI FORMEN SEIT WEB 23.8.0 (Design 9.3, Konzept RD, F-RD-24): ab
         720 px der Knopf in der Zeile, darunter das „⋯" mit Blatt, in dem
         „Schneiden" steht. Gewartet wird auf die ZEILE, dann je nach Breite. */
      const zeile = seite.locator('[data-ruhezeile]')
        .filter({ has: seite.locator('[data-schnitt-auf]') }).first();
      try { await zeile.waitFor({ state: 'visible', timeout: 10000 }); } catch {
        fehlerSammler.push('Kein „Schneiden" auf der Seite — hat der Tag aus '
                         + '__TAG_SCHNITT__ kein Ruhesegment mit Punkten mehr?');
        continue;
      }
      if (!(await seite.locator('[data-schnitt-fuer]').count())) {
        const knopf = zeile.locator('.zeile-knoepfe [data-schnitt-auf]');
        if (await knopf.isVisible()) {
          await knopf.click();
        } else {
          await zeile.locator('[data-blatt]').click();
          const imBlatt = zeile.locator('.blatt [data-schnitt-auf]');
          await imBlatt.waitFor({ state: 'visible', timeout: 5000 });
          await imBlatt.click();
        }
      }
      const bereich = seite.locator('[data-schnitt-fuer]').first();
      await bereich.waitFor({ state: 'visible', timeout: 5000 });
      const beg = bereich.locator('input[id^="s-beg-"]');
      const end = bereich.locator('input[id^="s-end-"]');
      const start = await beg.inputValue();
      let ziel = start;
      if (schritt === 'schnitt-vorschau') {
        const [h, m] = start.split(':').map(Number);
        const min = (h * 60 + m + 66) % 1440;
        ziel = String(Math.floor(min / 60)).padStart(2, '0') + ':'
             + String(min % 60).padStart(2, '0');
      }
      await end.fill(ziel);
      await end.dispatchEvent('input');
      await seite.waitForTimeout(300);
      continue;
    }
    if (schritt === 'nachladezeile') {
      /* DIE NACHLADEZEILE MUSS IN JEDER BREITE SICHTBAR SEIN.
         Frueher hing sie im Scrollbehaelter der Tabelle, und der ist
         unter 720 px ausgeblendet: Auf dem Handy gab es 200 Kacheln und
         keinen Knopf. „Da" (im DOM, nicht `hidden`) genuegte also nicht —
         gewartet wird auf SICHTBAR, und dann wird sie in den Ausschnitt
         gerollt, den das Bild zeigt (`"ganzseitig": false`). */
      const zeile = seite.locator('.mehrzeile:not([hidden])').first();
      try { await zeile.waitFor({ state: 'visible', timeout: 15000 }); } catch {
        fehlerSammler.push('Nachladezeile nicht sichtbar — unter 720 px im '
                         + 'ausgeblendeten Scrollbehälter der Tabelle?');
        continue;
      }
      await zeile.evaluate((el) => el.scrollIntoView({ block: 'center' }));
      await seite.waitForTimeout(200);
      continue;
    }
    if (schritt === 'schublade') {
      /* Die Schublade gibt es nur unter 1024 px — darueber steht die Leiste
         fest daneben, und der Menueknopf ist ausgeblendet. Ein Klick darauf
         lief in einen Timeout und meldete einen Fehler, den es nicht gibt.
         Deshalb: erst fragen, ob es das Bedienelement gerade gibt. */
      const knopf = seite.locator('[data-schublade="auf"]').first();
      if (await knopf.count() && await knopf.isVisible()) {
        await knopf.click();
        await seite.waitForTimeout(350);
      }
    }
  }
}

/* ---- DIE SITZUNGSWACHE ----------------------------------------------------
 *
 * WAS HIER SCHIEFGING, UND WARUM ES NIEMAND SAH.
 *
 * Der Lauf meldete „31 Seiten, 0 Ueberlauf, 0 Konsolenfehler" — und 22 der
 * 31 Seiten waren Bilder der ANMELDESEITE. 176 von 248 Einzelbildern. Sie
 * waren byteweise identisch; nachgewiesen mit `md5sum`, 23 Dateien je Breite
 * mit derselben Pruefsumme.
 *
 * Die Ursache steht nicht in diesem Werkzeug, sondern in der Anwendung:
 * Das Demo-Konto setzt sich 30 Minuten nach der ersten Aenderung zurueck, und dabei erhoeht
 * `demo_zuruecksetzen()` die Sitzungs-Epoche (server/demo_lib.php,
 * `session_epoch = session_epoch + 1`). `auth_guard.php` beendet daraufhin
 * jede offene Sitzung dieses Kontos — auch unsere. Der Lauf braucht
 * mehrere Minuten und loest den faelligen Reset durch seine EIGENEN
 * Anfragen aus; ab da fotografiert er die Anmeldeseite.
 *
 * Die alte Pruefung (`if (seite.url().includes('login.php')) throw`) stand
 * EINMAL, unmittelbar nach dem Anmelden. Danach hat nichts mehr hingesehen.
 *
 * ZWEI DINGE SIND NOETIG, UND BEIDE STEHEN HIER:
 *
 *   1. Bemerken. Nach jedem `goto` wird geprueft, ob die Seite noch die
 *      gemeinte ist. Eine Umleitung auf die Anmeldung ist kein Bild wert.
 *   2. Weitermachen. Ein Sitzungsverlust ist im Demo-Betrieb NORMAL, nicht
 *      aussergewoehnlich — der Reset gehoert zum Konto. Also wird neu
 *      angemeldet und die Aufnahme einmal wiederholt.
 *
 * Hilft auch das nicht, wird NICHT fotografiert, sondern ein Fehler
 * vermerkt. Ein fehlendes Bild ist eine Auskunft; ein falsches ist eine
 * Luege, die durch jede weitere Pruefung durchmarschiert.
 *
 * DER CODE-SCHRITT DES ZWEITFAKTORS steht ebenfalls unter
 * `login.php` und faellt damit unter diese Pruefung, ohne dass sie etwas
 * dazulernen muesste. DAS EINRICHTUNGSTOR (`zweitfaktor.php`) nicht — es
 * hat seine eigene Pruefung in `gehZu()`.
 */
function istAnmeldung(seite) {
  return seite.url().includes('login.php');
}

/* Bringt die Seite auf `adresse` und stellt sicher, dass sie auch dort ist.
 * Rueckgabe: { status, verloren, abbruch?, grund? } — `verloren` sagt, dass
 * die Sitzung neu aufgebaut werden musste (fuer den Bericht), `grund`, warum
 * eine Aufnahme ausfiel, wenn es nicht die Anmeldeseite war. Wirft nicht;
 * Fehler landen in `rolle.fehler`. */
async function gehZu(rolle, adresse, zielPfad) {
  const seite = rolle.seite;
  let status = 0, verloren = false;
  for (let versuch = 0; versuch < 2; versuch++) {
    try {
      const antwort = await seite.goto(adresse, { waitUntil: 'domcontentloaded', timeout: 45000 });
      status = antwort ? antwort.status() : 0;
    } catch (e) {
      rolle.fehler.push('laden: ' + e.message);
      return { status, verloren };
    }
    /* DER FRISCHE CODE. Der Lauf dauert laenger
       als die 15 Minuten, die ein Code frisch bleibt, und das
       Schluesselblatt schickt danach auf die Bestaetigung. Sie hat dasselbe
       Formular wie der Code-Schritt der Anmeldung; `codeSchritt()` geht sie,
       danach wird die gemeinte Seite neu geladen. Ohne diese Zeilen hiesse
       das Bild „Schluesselblatt" und zeigte die Bestaetigung. */
    if (/\/zweitfaktor\.php\?bestaetigen=1/.test(seite.url()) && !zielPfad.startsWith('zweitfaktor.php')) {
      const zf = await codeSchritt(seite);
      if (!zf.ok) {
        rolle.fehler.push(`Code bestätigen: ${zf.meldung} — kein Bild aufgenommen`);
        return { status, verloren, abbruch: true, grund: 'Bestätigung des frischen Codes gescheitert' };
      }
      try {
        const antwort = await seite.goto(adresse, { waitUntil: 'domcontentloaded', timeout: 45000 });
        status = antwort ? antwort.status() : 0;
      } catch (e) {
        rolle.fehler.push('laden nach der Bestätigung: ' + e.message);
        return { status, verloren };
      }
    }
    /* DAS EINRICHTUNGSTOR DES ZWEITFAKTORS. Eine
       Pflichtrolle ohne Zweitfaktor kommt auf keine andere Seite, und die
       Adresse enthaelt `login.php` nicht — `istAnmeldung()` sieht es also
       nicht, und ohne diese Zeilen hiesse jedes Bild der Rolle nach seiner
       Seite und zeigte das Tor. Eine Neuanmeldung hilft nicht (sie fuehrt
       genau hierher zurueck), deshalb sofort ab. Gemeint sein kann das Tor
       nur, wenn die Seitenliste es selbst nennt. */
    if (istEinrichtungstor(seite) && !zielPfad.startsWith('zweitfaktor.php')) {
      rolle.fehler.push(`${EINRICHTUNGSTOR_MELDUNG} — kein Bild aufgenommen`);
      return { status, verloren, abbruch: true,
               grund: 'Seite leitete auf das Einrichtungstor des Zweitfaktors um' };
    }
    /* Die Anmeldeseite ist nur dann die richtige Antwort, wenn sie auch
       gemeint war (01-anmeldung, Rolle „aus"). */
    if (!istAnmeldung(seite) || zielPfad.startsWith('login.php')) {
      return { status, verloren };
    }
    if (versuch === 1) { break; }
    verloren = true;
    const neu = await anmeldenAuf(seite, rolle.rolle);
    if (!neu.ok) {
      /* ABBRUCH, NICHT NUR EIN VERMERK. Bis dahin kehrte dieser
         Zweig ohne `abbruch` zurueck; die Seite stand dann auf der Anmeldung,
         lieferte 200, und der Lauf fotografierte sie unter dem Namen der
         gemeinten Seite — mit dem Fehler nur als Konsolenzeile daneben. Mit
         dem Code-Schritt kann eine Neuanmeldung des Admin-Kontos auch am
         Code scheitern; das darf erst recht kein Bild ergeben. */
      rolle.fehler.push('Sitzung verloren und Neuanmeldung gescheitert'
                      + (neu.grund ? ` — ${neu.grund}` : '') + ' — kein Bild aufgenommen');
      return { status, verloren, abbruch: true };
    }
  }
  rolle.fehler.push('Sitzung verloren: die Seite leitet auf die Anmeldung um '
                  + '(auch nach Neuanmeldung) — kein Bild aufgenommen');
  return { status, verloren, abbruch: true };
}

/* ---- Eine Aufnahme --------------------------------------------------------- */
const bericht = { basis: BASIS, skala: SKALA, seiten: [], knopf: [], etikett: [],
                  etikettGeprueft: { titel: 0, kopf: 0 }, kontrast: [], kontrastGeprueft: 0, kontrastUnklar: 0,
                  stand: new Date().toISOString() };
/* Aufnahmen, bei denen die Sitzung mitten im Lauf neu aufgebaut werden
 * musste (Demo-Reset), und solche, die deshalb GAR NICHT entstanden. */
const verlorene = [];
/* AUSGEFALLENE AUFNAHMEN, JE MIT GRUND. Vorher stand hier eine
   Liste aus Zeichenketten, und der Bericht schrieb darueber pauschal „die
   Seite leitete auch nach einer Neuanmeldung auf die Anmeldung um". Es gibt
   aber ZWEI Gruende, und der zweite ist ein ganz anderer Befund: Ein
   Platzhalter, der sich nicht aufloesen laesst, heisst „diese Seite gibt es
   im Bestand nicht" — nicht „die Sitzung ging verloren". Bei einem Lauf
   meldete der Bericht acht verlorene Sitzungen, wo in Wahrheit acht Bilder
   einer Seite fehlten, die es ohne systemweiten Standort gar nicht gab (die
   Seite ist gefallen).
   Ein Pruefmittel, das den falschen Grund nennt, schickt die naechste Suche
   in die falsche Richtung. */
const ausgefallen = [];

/* ---- Der Wartungsmodus als Zustand der Installation ----------------------
 *
 * KEIN BEDIENSCHRITT IM BROWSER, deshalb nicht in vorher(): Die Wartungsseite
 * entsteht nicht dadurch, dass jemand etwas klickt, sondern dadurch, dass eine
 * DATEI auf dem Server liegt.
 *
 * DER SATZ, DER HIER STAND, WAR EINE ANNAHME — UND SIE IST GEPLATZT.
 * „Der Bilderlauf laeuft auf derselben Maschine wie die Installation und legt
 * sie deshalb selbst an." Das stimmte, solange von Hand gemessen wurde. Seit
 * Stufe 2 der Auslieferungskette laeuft der Lauf auf einem GitHub-Laeufer
 * gegen ein fernes Staging: Die Datei entsteht dann im CHECKOUT, Staging
 * bleibt offen, `index.php` leitet den nicht angemeldeten Aufruf zur Anmeldung
 * um — acht Aufnahmen ohne Bild und acht Konsolenfehler, gemessen am
 * 17.09.2026.
 *
 * ES IST DER DRITTE FALL DERSELBEN ANNAHME. `kreislauf.py` hielt die Jobs
 * ueber die lokale Kommandozeile an, `demo_kennzeichnen.php`
 * braucht `db()` auf dem Server — und hier der Wartungsschalter. Wer ein
 * Werkzeug gegen `--basis` misst und dabei in `server/` schreibt, baut diese
 * Annahme ein, ohne sie hinzuschreiben.
 *
 * ZWEI WEGE, und welcher passt, haengt an `--jobs-token`:
 *
 *   MIT TOKEN ueber `jobs.php` (`aktion=wartung_an`, per POST
 *   mit dem Kettentoken), gefahren von
 *   `tools/kette/tor.py` — dem einen Client dieser Schnittstelle. Derselbe
 *   Weg, den `kreislauf.py` fuer die Job-Pause geht.
 *
 *   OHNE TOKEN ueber die Datei, wie bisher. Wer auf seinem Rechner misst,
 *   merkt von der Aenderung nichts.
 *
 * Ein Eintrag mit "wartung": true schaltet vor seinen Breiten ein und
 * danach wieder aus. Zusaetzlich haengt das Ausschalten am Prozessende:
 * Bliebe die Datei nach einem Abbruch liegen, waere JEDE weitere Aufnahme
 * ein Bild der Wartungsseite, und der Bericht meldete „0 Ueberlauf" fuer
 * zweihundert Bilder desselben Textes — genau die Falle der verlorenen Sitzung, wo 176
 * von 248 Bildern die Anmeldeseite zeigten.
 *
 * EINE FREMDE WARTUNG WIRD NICHT ANGEFASST. Liegt beim Einschalten schon
 * eine Datei, ruehrt der Lauf sie nicht an und loescht sie am Ende auch
 * nicht — sonst oeffnete ein Bilderlauf eine Installation, die jemand
 * ausdruecklich geschlossen hat. */
// Liegt in `server/.zustand/`; der alte Ort im
// Webroot gilt dort nur noch als Uebergang und wird hier nicht beschrieben.
const WARTUNGSDATEI = join(WURZEL, 'server', '.zustand', 'wartung.lock');
const WARTUNGSDATEI_ALT = join(WURZEL, 'server', 'wartung.lock');
const TOR = join(WURZEL, 'tools', 'kette', 'tor.py');
let wartungVonUns = false;

/* EIN DRUCKBLATT UEBER DEN WEG DER ANWENDUNG FUELLEN (seit KA-02).
 * Ein Helferfenster derselben Sitzung oeffnet das Blatt und beantwortet
 * seine Meldung „bereit" mit den Werten — genau wie der Druckknopf in
 * `assets/blatt-uebergabe.js`. Aufgenommen wird aber `seite`, und die hat
 * kein Ursprungsfenster: Deshalb wird das gefuellte `<main>` danach in
 * `seite` uebernommen, die schon auf derselben Adresse steht. Das Bild zeigt
 * so, was die Uebergabe tatsaechlich erzeugt hat. */
async function blattUeberFenster(seite, ziel, werte) {
  const kontext = seite.context();
  const helfer = await kontext.newPage();
  try {
    await helfer.goto(new URL(ziel, seite.url()).href, { waitUntil: 'domcontentloaded' });
    const [blatt] = await Promise.all([
      kontext.waitForEvent('page', { timeout: 30000 }),
      helfer.evaluate(({ ziel, werte }) => {
        window.addEventListener('message', ev => {
          if (ev.origin !== location.origin || !ev.data || ev.data.art !== 'nadoku-blatt-bereit') { return; }
          ev.source.postMessage(Object.assign({ art: 'nadoku-blatt-daten' }, werte), location.origin);
        });
        window.open(ziel, '_blank');
      }, { ziel, werte }),
    ]);
    await blatt.waitForSelector('main > [data-blatt-mit]:not([hidden])', { timeout: 30000 }).catch(() => null);
    const inhalt = await blatt.evaluate(() => document.querySelector('main').outerHTML);
    await blatt.close();
    await seite.evaluate(html => { document.querySelector('main').outerHTML = html; }, inhalt);
  } finally {
    await helfer.close().catch(() => null);
  }
}

/* Ein Aufruf an tor.py, synchron. SYNCHRON IST PFLICHT, nicht Geschmack:
 * `wartungAus()` haengt an `process.on('exit')`, und dort laeuft nichts
 * Asynchrones mehr. */
function tor(befehl) {
  // Das Token über die Umgebung, nicht über die Befehlszeile (KA-01, F-KA-37).
  const e = spawnSync('python3', [TOR, befehl, '--basis', BASIS],
                      { encoding: 'utf8', env: { ...process.env, JOBS_TOKEN } });
  if (e.status !== 0) {
    const grund = (e.stderr || e.stdout || `Rückgabewert ${e.status}`).trim();
    throw new Error(`tor.py ${befehl} gegen ${BASIS} fehlgeschlagen: ${grund}`);
  }
  try { return JSON.parse(e.stdout); } catch { return {}; }
}

/* Das Ausschalten ist MISSLUNGEN und die Anlage steht noch zu. Geht in den
 * Rueckgabewert und in den Bericht — siehe den Block darueber. */
let wartungHaengt = false;

/* Gibt bei Erfolg null zurueck, sonst den GRUND als Text. Wirft NICHT:
 * Ein Schluckauf der Leitung darf nicht den ganzen Lauf wegwerfen, samt
 * Bericht ueber die 48 Seiten, die gelungen sind. Die Aufnahme, die daran
 * haengt, faellt aus — und das ist etwas, das gezaehlt wird. */
function wartungAn() {
  if (JOBS_TOKEN) {
    let zustand;
    try { zustand = tor('zustand'); }
    catch (ex) { return `Zustand nicht abfragbar: ${ex.message}`; }
    /* Fremde Wartung nicht anfassen — dieselbe Regel wie unten, nur ueber die
     * Leitung gefragt statt am Dateisystem. */
    if (zustand?.wartung?.aktiv) { return null; }

    /* DIE FLAGGE STEHT VOR DEM AUFRUF, und das ist der Unterschied zwischen
     * einer Datei und einer Leitung: `writeFileSync` schreibt oder wirft.
     * Ein HTTP-Aufruf hat einen DRITTEN Ausgang — ausgefuehrt, aber nicht
     * bestaetigt. Bliebe die Flagge dann falsch, schaltete niemand mehr aus,
     * und die Anlage stuende zu, weil eine Antwort verlorenging. */
    wartungVonUns = true;
    try { tor('wartung-an'); }
    catch (ex) { return `Wartungsmodus nicht einschaltbar: ${ex.message}`; }
    return null;
  }
  if (existsSync(WARTUNGSDATEI) || existsSync(WARTUNGSDATEI_ALT)) { return null; }   // fremde Wartung nicht anfassen
  wartungVonUns = true;
  try {
    mkdirSync(dirname(WARTUNGSDATEI), { recursive: true });
    writeFileSync(WARTUNGSDATEI, JSON.stringify({
      seit: new Date().toISOString().replace(/\.\d+Z$/, 'Z'), von: 'Bilderlauf' }) + '\n');
  } catch (ex) { return `wartung.lock nicht schreibbar: ${ex.message}`; }
  return null;
}
function wartungAus() {
  if (!wartungVonUns) { return; }
  if (JOBS_TOKEN) {
    /* IM AUSSCHALTEN WIRD NICHT GEWORFEN. Diese Funktion haengt an
     * `process.on('exit')`; eine Ausnahme dort verdeckt den eigentlichen
     * Grund des Abbruchs.
     *
     * UND DIE FLAGGE BLEIBT STEHEN. Sie hier zurueckzusetzen hiesse, jeden
     * weiteren Versuch zu entwaffnen: `wartungAus()` laeuft nach JEDEM
     * Eintrag und noch einmal am Prozessende. Ein einmaliger Schluckauf des
     * Servers heilt sich so von selbst; ohne das Stehenbleiben bliebe die
     * Anlage zu, und der Lauf meldete trotzdem gruen. */
    try { tor('wartung-aus'); } catch (ex) {
      wartungHaengt = true;
      console.error(`ACHTUNG: Der Wartungsmodus auf ${BASIS} liess sich NICHT `
                    + `ausschalten (${ex.message}). Die Installation ist noch `
                    + `geschlossen — von Hand nachsehen: Betrieb → Updates.`);
      return;                      // Flagge bleibt: der naechste Versuch kommt
    }
    wartungHaengt = false;
    wartungVonUns = false;
    return;
  }
  if (existsSync(WARTUNGSDATEI)) { rmSync(WARTUNGSDATEI); }
  wartungVonUns = false;
}
process.on('exit', wartungAus);
for (const sig of ['SIGINT', 'SIGTERM']) {
  process.on(sig, () => { wartungAus(); process.exit(1); });
}

for (const eintrag of liste) {
  /* Ein Platzhalter, der in PLATZ steht, MUSS einen Wert haben — sonst gibt
     es diese Seite im Bestand nicht, und ein Bild waere geraten. */
  const aufgeloest = Object.prototype.hasOwnProperty.call(PLATZ, eintrag.pfad)
    ? PLATZ[eintrag.pfad] : eintrag.pfad;
  if (aufgeloest === null) {
    for (const { b } of BREITEN) {
      ausgefallen.push({ was: `${eintrag.name} @ ${b}`,
                         grund: `Platzhalter ${eintrag.pfad} nicht auflösbar` });
    }
    console.log(`${eintrag.name.padEnd(34)} OHNE BILD — Platzhalter ${eintrag.pfad} nicht auflösbar`);
    continue;
  }
  let pfad = aufgeloest;
  /* Ob dieser Eintrag von einer im Lauf ermittelten Kennung abhaengt —
     davon haengt ab, ob ein 404 heilbar ist (siehe unten). */
  const ausPlatzhalter = Object.prototype.hasOwnProperty.call(PLATZ, eintrag.pfad);
  let nachgeloest = false;
  /* EINE UNBEKANNTE ROLLE SAGT ES, statt drei Zeilen weiter an `undefined`
   * zu scheitern. Am 17.09.2026 stand `"rolle": "user"` in `seiten.json` —
   * die gibt es nicht (`aus`, `demo`, `admin`), und der Lauf brach mit
   * „Cannot read properties of undefined (reading 'seite')" ab: eine Meldung,
   * die den Dateinamen nicht nennt und die Ursache erst recht nicht. */
  const rolle = rollen[eintrag.rolle || 'demo'];
  if (!rolle) {
    throw new Error(`Seite "${eintrag.name}": Rolle "${eintrag.rolle}" gibt es nicht. `
                  + `Erlaubt sind: ${Object.keys(rollen).join(', ')}.`);
  }
  const seite = rolle.seite;
  const zeile = { name: eintrag.name, gruppe: eintrag.gruppe, pfad, breiten: [] };
  const bilder = [];

  if (eintrag.wartung) {
    /* Ein Fehlschlag hier ist eine NICHT GEMESSENE Seite, kein Abbruch des
     * Laufs: Die uebrigen 48 sind gemessen, und der Bericht soll sie nennen.
     * `ausgefallen` geht in den Bericht UND in den Rueckgabewert. */
    const grund = OHNE_WARTUNGSWEG || wartungAn();
    if (grund) {
      for (const { b } of BREITEN) {
        ausgefallen.push({ was: `${eintrag.name} @ ${b}`, grund });
      }
      console.log(`${eintrag.name.padEnd(34)} OHNE BILD — ${grund}`);
      continue;
    }
  }

  /* DIE EINSATZLISTE VERVIELFACHEN, wo die Seitenliste es verlangt:
   * nur fuer diesen Eintrag, ueber alle Breiten, danach wieder
   * weg. Die uebrigen Seiten sehen den echten Bestand. */
  const aufheben = eintrag.vervielfachen
    ? await einsaetzeVervielfachen(seite, '**/api/range.php*', eintrag.vervielfachen)
    : null;

  for (const { b, h, art } of BREITEN) {
    let adresse = `${BASIS}/${pfad}`;
    rolle.fehler.length = 0;
    rolle.setzeAdresse(adresse);
    await seite.setViewportSize({ width: b, height: h });
    /* DIE EINGABEART WIRD VOR JEDER BREITE NEU GESETZT. Warum, steht in
     * `anmelden()`: Der Vollseiten-Screenshot der vorigen Breite hat sie
     * verloren. */
    await rolle.eingabeart();

    let hin = await gehZu(rolle, adresse, pfad);
    let status = hin.status;

    /* ---- 404 NACH EINEM DEMO-RESET: KENNUNGEN NEU HOLEN -----------------
     *
     * `platzhalter()` laeuft einmal, zu Beginn. Das Demo-Konto setzt sich
     * 30 Minuten nach der ersten Aenderung zurueck, ein voller Lauf dauert laenger als das — und
     * danach zeigen `?d=` und `?id=` auf Zeilen, die es nicht mehr gibt.
     * Gemessen am 06.09.2026: Die Einsatzseiten (frueh im Lauf) standen, die
     * sechs Tag- und Aktionsseiten dahinter antworteten mit 404; 48 von 368
     * Aufnahmen fielen aus. Kein Fehler der Anwendung, sondern eine Kennung,
     * die dem Bestand davongelaufen ist.
     *
     * Deshalb: EINMAL JE SEITE neu aufloesen und denselben Aufruf
     * wiederholen. Nicht oefter — ein 404, der auch mit frischen Kennungen
     * bleibt, ist ein echter, und den soll der Bericht zeigen. */
    if (ausPlatzhalter && status === 404 && (eintrag.status || 200) !== 404
        && !nachgeloest) {
      nachgeloest = true;
      Object.assign(PLATZ, await platzhalter());
      if (PLATZ[eintrag.pfad]) {
        pfad = PLATZ[eintrag.pfad];
        zeile.pfad = pfad;
        adresse = `${BASIS}/${pfad}`;
        await seite.setViewportSize({ width: b, height: h });
        await rolle.eingabeart();
        rolle.fehler.length = 0;
        rolle.setzeAdresse(adresse);
        hin = await gehZu(rolle, adresse, pfad);
        status = hin.status;
        console.log(`${''.padEnd(34)} Kennung erneuert (Demo-Reset): ${eintrag.name} → ${pfad}`);
      }
    }
    /* DER STATUS MUSS STIMMEN. Eine Seite, die 404 liefert, zeigt die
       Abbruchseite — ein Bild davon unter dem Namen einer anderen Seite ist
       so wertlos wie ein Bild der Anmeldung. Erwartet wird 200; eine Seite,
       die es anders meint (03-abbruchseite), sagt das in der Seitenliste
       ausdruecklich mit "status". */
    const sollStatus = eintrag.status || 200;
    if (status && status !== sollStatus && !hin.abbruch) {
      rolle.fehler.push(`Status ${status}, erwartet ${sollStatus} — kein Bild aufgenommen`);
      hin.abbruch = true;
    }
    if (hin.verloren && !hin.abbruch) {
      /* Kein Fehler, aber eine Auskunft: Der Reset des Demo-Kontos ist im
         Lauf normal, und wer den Bericht liest, soll wissen, dass hier neu
         angemeldet wurde. */
      verlorene.push(`${eintrag.name} @ ${b}`);
    }
    if (!hin.abbruch) {
      try {
        await seite.waitForTimeout(eintrag.karte ? 900 : 400);
        await vorher(seite, eintrag.vorher, rolle.fehler);
        await seite.waitForTimeout(150);
      } catch (e) {
        rolle.fehler.push('laden: ' + e.message);
      }
    }

    /* ---- ERST MESSEN, WENN DAS STYLESHEET GREIFT ------------------------
     *
     * `domcontentloaded` heisst nicht, dass `style.css` angewendet ist.
     * Gemessen an der Abbruchseite bei 1024 px: `getComputedStyle` lieferte
     * fuer den Knopf `height: auto`, `font-family: Times New Roman`,
     * `border-width: 0` — die ungestaltete Seite, Hoehe 35 px statt 36. Der
     * Lauf meldete das als „Knopf mit falscher Hoehe", und es war keiner.
     *
     * Gefaehrlicher ist die Gegenrichtung: Eine ungestaltete Seite laeuft
     * nicht ueber und wirft keinen Konsolenfehler — sie meldet zweimal
     * Null. Das Token `--knopf` steht nur in `:root` von `style.css`; ist es
     * da, ist das Stylesheet da. */
    await seite.waitForFunction(
      () => getComputedStyle(document.documentElement)
              .getPropertyValue('--knopf').trim() !== '',
      null, { timeout: 5000 })
      .catch(async () => {
        /* WAS STATTDESSEN DA STAND. Am 20.10.2026 kam diese Zeile
           einmal in Firefox, an einer Breite einer Seite ohne Vorschritte;
           fünf Läufe derselben Seite danach waren grün. Ohne Zustand ist
           sie nicht zu erklären — jetzt nennt sie ihn. */
        const z = await seite.evaluate(() => ({
          url: location.pathname + location.search, bereit: document.readyState,
          blaetter: [...document.styleSheets].map(b => (b.href || 'inline').split('/').pop()).join(','),
        })).catch(e => ({ fehler: String(e.message || e).slice(0, 80) }));
        rolle.fehler.push('Stylesheet nach 5 s nicht angewendet — gemessen wurde die ungestaltete Seite'
          + ` (Zustand: ${JSON.stringify(z)})`);
      });

    const mass = await seite.evaluate(() => ({
      scrollWidth: document.documentElement.scrollWidth,
      innerWidth: window.innerWidth,
      /* WER ueberlaeuft? Ohne diese Auskunft ist „Ueberlauf bei 360" eine
         Zahl, mit der niemand etwas anfangen kann: Man weiss, DASS die Seite
         zu breit ist, nicht WOVON. Gesucht wird das Element, das am weitesten
         nach rechts reicht und dessen Elternteil das nicht auch tut — also
         der Verursacher, nicht die Kette darueber. */
      taeter: (function () {
        var grenze = window.innerWidth, bester = null, weiteste = grenze;
        var alle = document.querySelectorAll('body *');
        for (var i = 0; i < alle.length; i++) {
          var el = alle[i];
          var r = el.getBoundingClientRect();
          if (r.width === 0 || r.right <= grenze + 1) { continue; }
          var pr = el.parentElement ? el.parentElement.getBoundingClientRect() : null;
          if (pr && pr.right > grenze + 1) { continue; }   // Elternteil laeuft auch ueber

          /* WER IN EINEM SCROLLENDEN KASTEN STECKT, IST KEIN TAETER.
           * Ein `<code>` in einem `<pre class="overflow-x:auto">`
           * reicht weit ueber den Rand hinaus — und wird von seinem
           * Elternteil abgeschnitten, also schiebt es die SEITE nicht. Beide
           * Bedingungen oben treffen trotzdem zu: Es laeuft ueber, und sein
           * Elternteil tut es nicht.
           *
           * Am 17.09.2026 nannte der Bericht deshalb `code (626 px)` als
           * Verursacher des Ueberlaufs auf `hilfe.php`. Der wirkliche
           * Verursacher waren die 43 TABELLEN des Handbuchs (368 px bei
           * 360 px Breite). Ich habe zuerst den Code umbrechen lassen, was
           * nichts aenderte — die Zahl blieb bei +124 px, weil sie nie von
           * dort kam. Eine Messung, die auf den Falschen zeigt, kostet mehr
           * als eine, die gar nichts sagt. */
          var klemmt = false;
          for (var a = el.parentElement; a && a !== document.body; a = a.parentElement) {
            var ox = getComputedStyle(a).overflowX;
            if (ox === 'auto' || ox === 'scroll' || ox === 'hidden') { klemmt = true; break; }
          }
          if (klemmt) { continue; }
          if (r.right > weiteste) {
            weiteste = r.right;
            bester = el.tagName.toLowerCase()
                   + (el.id ? '#' + el.id : '')
                   + (el.className && typeof el.className === 'string'
                      ? '.' + el.className.trim().split(/\s+/).join('.') : '');
          }
        }
        return bester ? bester + '  (' + Math.round(weiteste) + ' px)' : null;
      })(),
      /* NUR SICHTBARE KNOEPFE messen. Der erste Entwurf mass alle und meldete
         Dutzende mit Hoehe 0: den X-Knopf der Schublade, der ab 1024 px
         `display:none` ist, und die Eintraege in einem geschlossenen
         Aktionsblatt. Ein Knopf, den es gerade nicht gibt, ist nicht zu hoch
         und nicht zu niedrig — er ist nicht da. */
      /* `.sprungziel` MISST MIT. Die Pille der Sprungliste ist
         `height:var(--knopf)` hoch, also 44/36 — aber sie traegt nicht
         `.knopf`, und eine Auswahl, die nur `.knopf` kennt, haette diese
         Zusage nie gemessen. Genau so ist `.listenfilter` lange ungemessen
         geblieben und der Export-Knopf vier Monate ungestaltet.
         Wer ein neues Bedienelement baut, traegt es hier ein. */
      /* KARTEN, DIE AUS DEM SEITENGERUEST AUSGEBROCHEN SIND.
         Eine Karte gehoert in `main.inhalt`. Haengt sie daneben — weil ein
         `ui_karte_ende()` zu viel `div.rahmen` mitgeschlossen hat —, liegt
         sie ueber die volle Fensterbreite unter der Seitenleiste hindurch.

         DIE DREI ANDEREN ZAHLEN SEHEN DAS NICHT, und das ist der Grund, warum
         diese hier steht: `scrollWidth` bleibt gleich `innerWidth` (es laeuft
         nichts ueber, es liegt nur falsch), die Konsole bleibt still, die
         Knopfhoehen stimmen. Die Profilseite meldete zehn Tage lang drei
         Nullen und war kaputt; gefunden wurde es beim ANSEHEN eines Bildes. */
      titel: document.title,
      kopf: (document.querySelector('header.kopf') || {}).className || null,
      ausbruch: Array.from(document.querySelectorAll('section.karte, details.karte'))
        .filter(el => !el.closest('main.inhalt'))
        .map(el => ((el.querySelector('h2, h3') || {}).textContent || '(ohne Titel)')
                    .trim().replace(/\s+/g, ' ').slice(0, 40)),
      karten: document.querySelectorAll('section.karte, details.karte').length,
      /* BEHAELTER, DIE SELBST ROLLEN. `scrollWidth` des
         Dokuments sieht sie nicht: Eine Tabelle in `.tabelle-scroll` laeuft
         ueber und wird von ihrem Behaelter aufgefangen — die Seite bleibt
         schmal. Das ist oft gewollt (eine breite Tabelle am Handy), aber es
         ist eine Aussage ueber die Seite, und bis hierhin stand sie nirgends:
         Einmal wurde sie mit einem Skript im Arbeitsordner gemessen. Gezaehlt
         wird jeder sichtbare Behaelter mit `overflow-x: auto|scroll`, der
         mehr als 1 px rollt; genannt wird er mit seinem Mass. Er haelt den
         Lauf NICHT auf — ein Behaelter, der rollen soll, rollt. */
      rollen: Array.from(document.querySelectorAll('body *'))
        .filter(el => {
          const ox = getComputedStyle(el).overflowX;
          return (ox === 'auto' || ox === 'scroll') && el.getClientRects().length > 0
                 && el.scrollWidth - el.clientWidth > 1;
        })
        .map(el => el.tagName.toLowerCase()
             + (el.className && typeof el.className === 'string'
                ? '.' + el.className.trim().split(/\s+/).join('.') : '')
             + ' +' + (el.scrollWidth - el.clientWidth)),
      knoepfe: Array.from(document.querySelectorAll('.knopf, .sprungziel'))
        .filter(el => el.offsetParent !== null || el.getClientRects().length > 0)
        .map(el => ({
          text: (el.textContent || '').trim().replace(/\s+/g, ' ').slice(0, 24)
                || el.getAttribute('aria-label') || '(ohne Text)',
          hoehe: Math.round(el.getBoundingClientRect().height),
          /* Zwilling des grossen Suchfeldes: Der Filterknopf steht daneben
           * und ist so hoch wie es — 48 statt 44 px. Die Regel
           * sichert eine MINDESTflaeche; groesser ist kein Verstoss, nur
           * ungleich. Damit die Zahl im Bericht trotzdem etwas heisst, wird
           * dieser eine Fall benannt statt stillschweigend geduldet. */
          /* Seit Web 24.4 auch der Filterknopf im Listenkopf (E-OF-18) —
           * nur er, nicht der verborgene Suchknopf daneben. */
          suchzwilling: !!el.closest('.suchzeile') || el.matches('.listensuche .filterknopf'),
        })),
    })).catch(() => ({ scrollWidth: 0, innerWidth: b, knoepfe: [], taeter: null,
                       ausbruch: [], karten: 0, rollen: [] }));
    mass.regeln = await seite.evaluate(seitenregelnMessen).catch(() => null);
    if (DUNKEL && !hin.abbruch) {
      await seite.evaluate(AXE);
      const k = await seite.evaluate(kontrastMessen);
      bericht.kontrastGeprueft += k.geprueft;
      bericht.kontrastUnklar += k.unklar;
      for (const f of k.funde) { bericht.kontrast.push({ seite: eintrag.name, breite: b, ...f }); }
    }

    const datei = join(AUSGABE, 'einzeln', `${eintrag.name}-${b}.png`);
    if (hin.abbruch) {
      /* KEIN BILD. Ein Bild der Anmeldeseite unter dem Namen einer anderen
         Seite ist schlimmer als gar keines: Es sieht wie ein Beleg aus.
         Das Einrichtungstor bringt seinen eigenen Grund mit —
         „Anmeldung" waere dort die falsche Spur. */
      ausgefallen.push({ was: `${eintrag.name} @ ${b}`,
                         grund: hin.grund || 'Seite leitete auf die Anmeldung um' });
      rmSync(datei, { force: true });
    } else {
      /* GANZSEITIG IST DIE REGEL UND NICHT DAS GESETZ.
       *
       * `hilfe.php` zeigt das ganze Handbuch auf einer Seite: 305 KB HTML,
       * als Abzug 19 MB je Breite — und ab 1024 px scheiterte
       * `fullPage:true` ganz, weil Chromium eine Hoechsthoehe hat. Eine
       * Seite, die laenger ist als diese Grenze, kann man nicht in einem
       * Bild fotografieren; das ist keine Einstellung, sondern Physik.
       *
       * Fuer solche Seiten steht `"ganzseitig": false` in `seiten.json`:
       * Dann wird der SICHTBARE Ausschnitt abgezogen. Was dabei verloren
       * geht, ist nur das Bild — die Messungen (Ueberlauf, Konsolenfehler,
       * Knopfhoehen, Karten ausserhalb) laufen ueber das ganze Dokument und
       * bleiben unveraendert.
       *
       * UND DAS SCHEITERN SPRICHT JETZT. Hier stand `.catch(() => {})`: Der
       * Abzug misslang still, die Datei entstand nicht, und der
       * Kontaktbogen stuerzte eine Funktion spaeter mit `ENOENT` ab — auf
       * einen Dateinamen, der nie erklaerte, warum er fehlt. Eine
       * verschluckte Ausnahme kostet immer genau so viel Zeit wie die
       * Strecke zwischen ihr und dem Ort, an dem es auffaellt. */
      const ganz = eintrag.ganzseitig !== false;
      try {
        await seite.screenshot({ path: datei, fullPage: ganz });
        bilder.push({ datei, b, art });
        /* DER SICHTBARE TEXT DANEBEN.
         *
         * WARUM DAS BILD NICHT REICHT: Ein Umbau, der nur die Formatierung
         * zentralisiert, darf keinen Buchstaben aendern — und genau das
         * belegt ein Bild nicht. Ueberlauf, Konsolenfehler und Knopfhoehen
         * melden 0, auch wenn aus „2,00 GB" ein „2 GB" geworden ist.
         *
         * WARUM NICHT DER PIXELVERGLEICH: Er ist gefahren worden und hat
         * auf UNVERAENDERTEM Code 303 von 496 Bildern als abweichend
         * gemeldet. Ursache ist der Countdown im Demo-Banner („in etwa
         * 43 188 Minuten"), der auf jeder Seite des Demo-Kontos steht und
         * sich zwischen zwei Laeufen zwangslaeufig aendert. Ein
         * Textvergleich kann solche Zeilen benennen und ausnehmen; ein
         * Pixelvergleich kann es nicht.
         *
         * `innerText` und nicht `textContent`: Ersteres gibt den Text so
         * wieder, wie er DARGESTELLT wird — ohne ausgeblendete Elemente,
         * mit den Umbruechen der Darstellung. Das ist die Frage, die hier
         * gestellt wird. */
        const text = await seite.evaluate(() => document.body.innerText)
                                .catch(() => null);
        if (text !== null) {
          writeFileSync(join(AUSGABE, 'texte', `${eintrag.name}-${b}.txt`), text);
        }
      } catch (e) {
        ausgefallen.push({ was: `${eintrag.name} @ ${b}`,
                           grund: `Abzug misslang (${ganz ? 'ganzseitig' : 'Ausschnitt'}): `
                                + String(e && e.message || e).split('\n')[0] });
        rmSync(datei, { force: true });
      }
    }

    zeile.breiten.push({
      breite: b, status,
      ueberlauf: mass.scrollWidth > mass.innerWidth ? mass.scrollWidth - mass.innerWidth : 0,
      taeter: mass.taeter || null,
      ausbruch: mass.ausbruch || [],
      karten: mass.karten || 0,
      regeln: mass.regeln || { knopf: [], kante: null, saetze: [], gezaehlt: 0 },
      rollen: mass.rollen || [],
      konsole: rolle.fehler.slice(),
    });
    /* DAS ETIKETT — je Seite und Breite, in beiden Richtungen (s. `ETIKETT`).
     * Eine Seite, die auf die Anmeldung umleitete, hat kein Bild und zaehlt
     * hier auch nicht: Ihr Titel waere der der Anmeldeseite. */
    if (!hin.abbruch && typeof mass.titel === 'string') {
      const vorsatz = ETIKETT ? `[${ETIKETT}] ` : '';
      bericht.etikettGeprueft.titel++;
      const titelOk = ETIKETT ? mass.titel.startsWith(vorsatz) : !mass.titel.startsWith('[');
      if (!titelOk) {
        bericht.etikett.push({ seite: eintrag.name, breite: b, was: 'Titel', ist: mass.titel });
      }
      if (mass.kopf !== null) {
        bericht.etikettGeprueft.kopf++;
        const rot = /\bkopf-umgebung\b/.test(mass.kopf);
        if (rot !== !!ETIKETT) {
          bericht.etikett.push({ seite: eintrag.name, breite: b, was: 'Kopfleiste', ist: mass.kopf });
        }
      }
    }
    for (const k of mass.knoepfe) {
      /* ZWEI SOLLWERTE. 36 px gilt nur, wo beides zutrifft:
       * Zeigergeraet UND mindestens 1024 px — dieselbe Bedingung wie im
       * Stylesheet. Eine Zahl hier, die dort nicht steht, machte den
       * Pruefstand zur zweiten Quelle. */
      const soll = k.suchzwilling ? 48 : ((!FINGER && b >= 1024) ? 36 : 44);
      if (k.hoehe !== soll) bericht.knopf.push({ seite: eintrag.name, breite: b, soll, ...k });
    }
  }

  if (aufheben) { await aufheben(); }
  wartungAus();

  await kontaktbogen(eintrag.name, bilder);
  bericht.seiten.push(zeile);
  const ueber = zeile.breiten.filter(x => x.ueberlauf).map(x => x.breite);
  const kons  = zeile.breiten.reduce((n, x) => n + x.konsole.length, 0);
  /* Der Ausbruch haengt am Markup, nicht an der Breite — er steht bei allen
     acht gleich. Einmal nennen, nicht achtmal. */
  const raus  = (zeile.breiten.find(x => x.ausbruch.length) || {}).ausbruch || [];
  console.log(`${eintrag.name.padEnd(34)} ${ueber.length ? 'Überlauf bei ' + ueber.join(', ') : 'kein Überlauf'}` +
              `${kons ? '  ·  ' + kons + ' Konsolenfehler' : ''}` +
              `${raus.length ? '  ·  ' + raus.length + ' Karte(n) außerhalb von main.inhalt: '
                             + raus.join(', ') : ''}`);
}

/* ---- Kontaktbogen ---------------------------------------------------------
 *
 * Acht Bilder nebeneinander, jedes mit seiner Breite beschriftet, auf einem
 * Blatt. Gebaut wird er im Browser selbst: Die Einzelbilder gehen als
 * data:-Adressen in eine Seite, die anschliessend fotografiert wird. Ein
 * Bildbearbeitungswerkzeug als weitere Abhängigkeit wäre für diese eine
 * Aufgabe zu viel. */
async function kontaktbogen(name, bilder) {
  const SPALTE = 300;
  const teile = bilder.map(({ datei, b, art }) => {
    const daten = 'data:image/png;base64,' + readFileSync(datei).toString('base64');
    return `<figure style="margin:0;width:${SPALTE}px">
      <figcaption style="font:600 13px/1.4 system-ui;color:#1A2E4D;padding:6px 0">
        ${b} px <span style="color:#6E6459;font-weight:400">· ${art}</span></figcaption>
      <img src="${daten}" style="width:100%;display:block;border:1px solid #E3DAC6;background:#fff">
    </figure>`;
  });
  const seite = await rollen.aus.kontext.newPage();
  await seite.setViewportSize({ width: SPALTE * 8 + 9 * 12, height: 800 });
  await seite.setContent(`<body style="margin:0;padding:12px;background:#F7F5ED">
    <h1 style="font:600 18px/1.4 system-ui;color:#1A2E4D;margin:0 0 10px">${name}</h1>
    <div style="display:flex;gap:12px;align-items:flex-start">${teile.join('')}</div></body>`);
  await seite.waitForTimeout(250);
  await seite.screenshot({ path: join(AUSGABE, 'bogen', `${name}.png`), fullPage: true });
  await seite.close();
}

/* ---- Bericht --------------------------------------------------------------- */
const gesamtUeberlauf = bericht.seiten.reduce((n, s) => n + s.breiten.filter(b => b.ueberlauf).length, 0);
const gesamtKonsole   = bericht.seiten.reduce((n, s) => n + s.breiten.reduce((m, b) => m + b.konsole.length, 0), 0);
const bilderZahl      = bericht.seiten.length * BREITEN.length;
const gesamtRollen    = bericht.seiten.reduce((n, s) => n + s.breiten.filter(b => b.rollen.length).length, 0);

let md = `# Bildaufnahme — Bericht\n\n`;
md += `Stand ${bericht.stand} · Basis ${BASIS} · Maßstab ${SKALA}× · `
   + `Eingabe **${FINGER ? 'Finger' : 'Zeiger'}** (Sollhöhe ${FINGER ? '44 px überall' : '44 px unter 1024, 36 px ab 1024'})\n\n`;
md += `| | |\n|---|---|\n`;
md += `| Seiten | ${bericht.seiten.length} |\n`;
md += `| Breiten | ${BREITEN.map(x => x.b).join(', ')} |\n`;
md += `| Einzelbilder | ${bilderZahl} |\n`;
md += `| Waagerechter Überlauf | **${gesamtUeberlauf}** von ${bilderZahl} |\n`;
md += `| Konsolenfehler | **${gesamtKonsole}** |\n`;
md += `| Knöpfe mit falscher Höhe | **${bericht.knopf.length}** |\n`;
md += `| Bilder mit rollendem Behälter (hält nicht auf) | ${gesamtRollen} von ${bilderZahl} |\n`;
md += `| Etikett ${ETIKETT ? '„' + ETIKETT + '“' : '(keins erwartet)'} | **${bericht.etikett.length}** Abweichungen `
   + `(${bericht.etikettGeprueft.titel} Titel, ${bericht.etikettGeprueft.kopf} Kopfleisten geprüft) |\n\n`;
md += `## Je Seite\n\n| Seite | Gruppe | Überlauf bei | Verursacher | Rollt bei | Konsole |\n|---|---|---|---|---|---|\n`;
for (const s of bericht.seiten) {
  const breit = s.breiten.filter(x => x.ueberlauf);
  const u = breit.map(x => `${x.breite} (+${x.ueberlauf})`).join(', ') || '—';
  const t = [...new Set(breit.map(x => x.taeter).filter(Boolean))].join('<br>') || '—';
  const k = s.breiten.reduce((n, x) => n + x.konsole.length, 0);
  const rollt = s.breiten.filter(x => x.rollen.length)
    .map(x => `${x.breite}: ${[...new Set(x.rollen)].slice(0, 2).join(', ')}`).join('<br>') || '—';
  md += `| ${s.name} | ${s.gruppe} | ${u} | ${t} | ${rollt} | ${k || '—'} |\n`;
}
if (gesamtKonsole) {
  md += `\n## Konsolenfehler im Wortlaut\n\n`;
  for (const s of bericht.seiten) {
    for (const b of s.breiten) {
      for (const f of b.konsole) md += `- \`${s.name}\` @ ${b.breite}: ${f}\n`;
    }
  }
}
if (bericht.knopf.length) {
  md += `\n## Knöpfe mit falscher Höhe\n\n| Seite | Breite | Knopf | Höhe |\n|---|---|---|---|\n`;
  for (const k of bericht.knopf) {
    md += `| ${k.seite} | ${k.breite} | ${k.text} | ${k.hoehe} px (soll ${k.soll}) |\n`;
  }
}
/* DIE SITZUNG STEHT IM BERICHT, nicht nur in der Konsole. Wer den Bericht
 * spaeter liest, muss sehen koennen, ob die Bilder ueberhaupt die gemeinten
 * Seiten zeigen — genau das war einmal nicht der Fall. */
bericht.sitzung = { neu_angemeldet: verlorene, ohne_bild: ausgefallen };
if (verlorene.length || ausgefallen.length) {
  md += `\n## Sitzung\n\n`;
  if (verlorene.length) {
    md += `Bei ${verlorene.length} Aufnahmen war die Sitzung fort und wurde neu `
       +  `aufgebaut; das Bild entstand danach. Im Demo-Konto ist das normal — `
       +  `sein Reset (30 Minuten nach der ersten Änderung) erhöht die Sitzungs-Epoche.\n\n`;
    for (const v of verlorene) md += `- ${v}\n`;
  }
  if (ausgefallen.length) {
    md += `\n**${ausgefallen.length} Aufnahmen sind AUSGEFALLEN.** Für sie gibt `
       +  `es kein Bild; das ist Absicht — ein Bild der falschen Seite unter dem `
       +  `Namen einer anderen sieht wie ein Beleg aus. Der Grund steht je `
       +  `Zeile.\n\n`;
    for (const a of ausgefallen) md += `- ${a.was} — ${a.grund}\n`;
  }
}

if (DUNKEL) {
  md += `\n## Textkontrast\n\n${bericht.kontrastGeprueft} Texte geprüft, `
     +  `**${bericht.kontrast.length}** unter dem Sollwert, ${bericht.kontrastUnklar} nicht entscheidbar.\n\n`;
  for (const k of bericht.kontrast) {
    md += `- \`${k.seite}\` @ ${k.breite}: ${k.wo} — ${k.vorn} auf ${k.grund}, ${k.ist} : 1 (soll ${k.soll})\n`;
  }
}

writeFileSync(join(AUSGABE, 'bericht.md'), md);
writeFileSync(join(AUSGABE, 'bericht.json'), JSON.stringify(bericht, null, 2) + '\n');

console.log(`\n${bilderZahl} Einzelbilder, ${bericht.seiten.length} Kontaktbögen.`);
console.log(`Überlauf: ${gesamtUeberlauf} · Konsolenfehler: ${gesamtKonsole}`
  + ` · Knöpfe falscher Höhe: ${bericht.knopf.length}`  + ` (${FINGER ? 'Finger, 44 px' : 'Zeiger, 44/36 px'})`);
console.log(`Rollende Behälter: ${gesamtRollen} von ${bilderZahl} Bildern (halten nicht auf)`);
/* DIE ZAHL NENNT, WAS SIE GEMESSEN HAT (CLAUDE.md 6): nicht „0 Ausbrüche",
   sondern „n Karten geprüft, 0 außerhalb". Eine Seite ohne Karten meldete
   sonst dieselbe Null wie eine geprüfte. */
const gesamtKarten   = bericht.seiten.reduce((n, z) =>
  n + ((z.breiten.find(x => x.karten) || {}).karten || 0), 0);
const gesamtAusbruch = bericht.seiten.reduce((n, z) =>
  n + ((z.breiten.find(x => x.ausbruch && x.ausbruch.length) || {}).ausbruch || []).length, 0);
console.log(`Karten im Seitengerüst: ${gesamtKarten} geprüft · `
  + `${gesamtAusbruch} außerhalb von main.inhalt (Nr. 225)`);
/* DIE DREI SEITENREGELN (Nr. 530). Der Knopf und die Saetze haengen am
   Markup und stehen in jeder Breite gleich — je Seite einmal genannt, aus
   der breitesten Aufnahme. Die Kante gilt je Breite ab 1024 px. Eine
   Seite mit Befund, die in `ausnahmen.json` unter `seitenregeln` steht,
   haelt nicht auf; eine Ausnahme ohne Befund ist selbst einer. */
const regelAus = (AUSNAHMEN_SEITENREGELN || {});
const regelBefund = [];
let regelKarten = 0, regelKanten = 0;
const regelAusGetroffen = new Set();
for (const z of bericht.seiten) {
  const breiteste = z.breiten.filter(x => x.regeln).slice(-1)[0];
  if (!breiteste) { continue; }
  regelKarten += breiteste.regeln.gezaehlt || 0;
  const funde = [];
  if (breiteste.regeln.knopf.length) { funde.push(['knopf', 'Knopf zwischen Abschnitten: ' + breiteste.regeln.knopf.join(', ')]); }
  if (breiteste.regeln.saetze.length) { funde.push(['saetze', 'mehr als ein Satz: ' + breiteste.regeln.saetze.join(', ')]); }
  for (const x of z.breiten) {
    if (x.regeln && x.regeln.kante !== null) {
      regelKanten++;
      if (Math.abs(x.regeln.kante) > 1) { funde.push(['kante', `rechte Kante ${x.regeln.kante} px vor dem Rand bei ${x.breite}`]); break; }
    }
  }
  for (const [regel, text] of funde) {
    const aus = regelAus[z.name] && regelAus[z.name][regel];
    if (aus) { regelAusGetroffen.add(z.name + '/' + regel); continue; }
    regelBefund.push(`${z.name}: ${text}`);
  }
}
for (const [seite, regeln] of Object.entries(regelAus)) {
  for (const regel of Object.keys(regeln)) {
    if (regel.startsWith('_')) { continue; }
    if (!regelAusGetroffen.has(seite + '/' + regel) && bericht.seiten.some(z => z.name === seite)) {
      regelBefund.push(`${seite}: Ausnahme „${regel}" ohne Befund — aus ausnahmen.json streichen`);
    }
  }
}
bericht.seitenregeln = regelBefund;
console.log(`Seitenregeln (Nr. 530): ${regelKarten} Karten auf Sätze, ${regelKanten} Aufnahmen auf die rechte Kante geprüft · `
  + `${regelBefund.length} Befunde, ${regelAusGetroffen.size} ausgenommen`);
for (const b of regelBefund.slice(0, 30)) { console.log('  ' + b); }
if (verlorene.length)   { console.log(`Sitzung neu aufgebaut: ${verlorene.length}× (Demo-Reset, normal)`); }
if (ausgefallen.length) {
  /* NACH GRUND GEZAEHLT, nicht in einen Topf: „8 ohne Bild" sagt nichts, „8
     ohne Bild, Grund: Platzhalter nicht auflösbar" sagt, wo man nachsieht. */
  const nachGrund = {};
  for (const a of ausgefallen) { nachGrund[a.grund] = (nachGrund[a.grund] || 0) + 1; }
  const teile = Object.entries(nachGrund).map(([g, n]) => `${n}× ${g}`).join(' · ');
  console.log(`OHNE BILD: ${ausgefallen.length} Aufnahmen — ${teile}`);
}
/* ---- Gegenprobe gegen doppelte Bilder -----------------------------------
 *
 * WOZU. Acht Breiten je Seite sind acht Dateien — und wenn das Werkzeug
 * die Breite nicht wirklich umstellt, sind es acht IDENTISCHE Dateien, bei
 * denen alles grün meldet: kein Überlauf, keine Konsolenfehler, die richtige
 * Zahl Bilder. Eine Zahl, die entsteht, ohne gemessen zu haben — genau der
 * Fall, gegen den Grundsatz 7 geschrieben ist.
 *
 * GEZAEHLT WIRD JE SEITE, nicht über den ganzen Ordner: Zwei Seiten dürfen
 * gleich aussehen (eine Rückfrage über derselben Seite), alle Breiten
 * DERSELBEN Seite nicht. */
const doppelte = [];
let gelesen = 0;
for (const z of bericht.seiten) {
  const summen = new Map();
  for (const { b } of BREITEN) {
    const datei = join(AUSGABE, 'einzeln', `${z.name}-${b}.png`);
    if (!existsSync(datei)) continue;
    gelesen++;
    const summe = createHash('md5').update(readFileSync(datei)).digest('hex');
    if (!summen.has(summe)) summen.set(summe, []);
    summen.get(summe).push(b);
  }
  for (const [, breiten] of summen) {
    if (breiten.length > 1) doppelte.push(`${z.name}: ${breiten.join(', ')} px`);
  }
}
/* DIE ZAHL NENNT, WAS SIE GELESEN HAT — und das ist hier keine Förmlichkeit:
   Die erste Fassung dieser Prüfung sah im Ordner `seiten/` nach, der Ordner
   heißt aber `einzeln/`. Sie meldete „0 mit gleichen Bildern", ohne eine
   einzige Datei geöffnet zu haben. Gefunden beim Gegenprobieren, nicht beim
   Lesen. */
console.log(`Bildgleichheit: ${gelesen} Bilder aus ${bericht.seiten.length} Seiten `
  + `gelesen · ${doppelte.length} mit gleichen Bildern über mehrere Breiten`);
if (gelesen === 0 && bilderZahl > 0) {
  console.log('  ACHTUNG: kein Bild gelesen, obwohl welche entstanden sind — '
    + 'die Prüfung hat nichts gemessen.');
}
for (const d of doppelte) console.log(`  ${d}`);

console.log(`Etikett ${ETIKETT ? '„' + ETIKETT + '“' : '(keins erwartet)'}: `
  + `${bericht.etikettGeprueft.titel} Titel und ${bericht.etikettGeprueft.kopf} Kopfleisten geprüft · `
  + `${bericht.etikett.length} Abweichungen`);
for (const e of bericht.etikett.slice(0, 20)) {
  console.log(`  ${e.seite} @ ${e.breite}: ${e.was} „${e.ist}“`);
}
if (bericht.etikett.length > 20) console.log(`  … und ${bericht.etikett.length - 20} weitere`);

if (DUNKEL) {
  console.log(`Textkontrast dunkel: ${bericht.kontrastGeprueft} Texte geprüft · `
    + `${bericht.kontrast.length} unter dem Sollwert · ${bericht.kontrastUnklar} nicht entscheidbar`);
  for (const k of bericht.kontrast.slice(0, 30)) {
    console.log(`  ${k.seite} @ ${k.breite}: ${k.wo} — ${k.vorn} auf ${k.grund}, ${k.ist} : 1 (soll ${k.soll})`);
  }
  if (!bericht.kontrastGeprueft) { console.log('  ACHTUNG: kein Text geprüft.'); }
}

console.log(`Bericht: ${join(AUSGABE, 'bericht.md')}`);

await browser.close();
/* Eine ausgefallene Aufnahme ist ein Fehlschlag: Der Lauf hat seine Frage
   nicht beantwortet. */
if (wartungHaengt) {
  console.error(`ACHTUNG: ${BASIS} steht noch im Wartungsmodus — das `
    + `Ausschalten ist misslungen. Von Hand: Betrieb → Updates.`);
}
process.exit(gesamtUeberlauf === 0 && gesamtKonsole === 0
             && bericht.knopf.length === 0 && ausgefallen.length === 0
             && bericht.etikett.length === 0 && regelBefund.length === 0
             && bericht.kontrast.length === 0 && (!DUNKEL || bericht.kontrastGeprueft > 0)
             && !wartungHaengt ? 0 : 1);
