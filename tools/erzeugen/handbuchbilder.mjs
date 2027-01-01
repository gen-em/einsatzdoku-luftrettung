/* Die Bilder der Weboberfläche für das Handbuch.
 *
 * Nimmt die Seiten aus BILDER im Demo-Konto auf und legt sie mit festen Namen
 * unter docs/bilder/ ab: `<name>-desktop.png` (Fenster 1920 × 1080), und wo
 * ein Dokument es zeigt, `<name>-mobil.png` (Fenster 414 × 896, doppelte
 * Auflösung; `auchMobil` oder `nur: 'mobil'`). Zwei Läufe liefern dieselben Bytes; dafür stehen fest:
 *   - die Uhrzeit: Der Lauf startet einen eigenen PHP-Server unter faketime
 *     und stellt auch die Uhr der Seite (`ZEIT`, der Tag nach dem letzten
 *     Diensttag des Demo-Bestands);
 *   - der Bestand: Das Demo-Konto wird vorher auf seinen Ausgangsstand gesetzt;
 *   - die Karte: Kacheln aus der örtlichen Ablage (tools/screenshots/kacheln.mjs).
 * Der Demo-Hinweis ist ausgeblendet, weil ihn kein anderes Konto sieht.
 *
 * AUFRUF   bash tools/erzeugen/erzeugen.sh handbuchbilder [--nur name,…] [--ziel ORDNER]
 * BRAUCHT  die örtliche Anlage (hochfahren.sh), `faketime` und `convert`
 *          (apt-get install -y faketime imagemagick).
 * SCHREIBT in das Demo-Konto der örtlichen Anlage: es wird zurückgesetzt. */
import { spawn, spawnSync } from 'node:child_process';
import { existsSync, mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { DEMO_PASSWORT } from '../referenzdatensatz/demo-zugang.mjs';

/* Node liest NODE_USE_ENV_PROXY nur beim Start; ohne sie gehen die
 * Kachelabrufe am Proxy der Arbeitsumgebung vorbei. */
if ((process.env.HTTPS_PROXY || process.env.https_proxy) && !process.env.NODE_USE_ENV_PROXY) {
  process.exit(spawnSync(process.execPath, process.argv.slice(1), {
    stdio: 'inherit', env: { ...process.env, NODE_USE_ENV_PROXY: '1' } }).status ?? 1);
}
const MODUL = process.env.PLAYWRIGHT_MODUL || '/opt/node22/lib/node_modules/playwright/index.mjs';
const PW = await import(MODUL.startsWith('/') ? 'file://' + MODUL : MODUL);
const { starten, anmelden } = await import(new URL('../motor.mjs', import.meta.url).href);
const { kachelnAusAblage, kachelZahl } = await import(new URL('../screenshots/kacheln.mjs', import.meta.url).href);

const WURZEL = join(dirname(fileURLToPath(import.meta.url)), '..', '..');
const argv = process.argv.slice(2);
const wert = (n, s) => { const i = argv.indexOf(n); return i >= 0 ? argv[i + 1] : s; };
const ZIEL = wert('--ziel', join(WURZEL, 'docs', 'bilder'));
const NUR = (wert('--nur', '') || '').split(',').filter(Boolean);

const ZEIT = '2026-12-28 09:00:00';            // UTC, 10:00 Uhr in der Anwendung
const HTTP = 8091, TLS = 8444, BASIS = `https://127.0.0.1:${TLS}`;
const LUFTTAG = '2026-05-10';
const GROESSEN = {
  desktop: { viewport: { width: 1920, height: 1080 }, deviceScaleFactor: 1 },
  mobil:   { viewport: { width: 414, height: 896 }, deviceScaleFactor: 2, hasTouch: true },
};

/* ---- Was aufgenommen wird --------------------------------------------------
 * `pfad` ist eine Adresse oder eine Funktion, die sie aus dem Bestand sucht —
 * Kennungen gehören zu einer Installation und stehen nicht hier. `tun` bedient
 * die Seite vor dem Bild, `zu` rollt ein Element an den oberen Rand. */
const BILDER = [
  { name: 'anmeldung', aus: true, pfad: 'login.php' },
  { name: 'tagesuebersicht', auchMobil: true, pfad: (b) => `index.php?d=${b.luft}`, karte: true },
  { name: 'tagesuebersicht-einsaetze', pfad: (b) => `index.php?d=${b.luft}`, karte: true, zu: '#missions, .kachel' },
  { name: 'schublade', nur: 'mobil', pfad: (b) => `index.php?d=${b.luft}`, karte: true,
    tun: async (s) => { await s.locator('[data-schublade="auf"]').first().click(); } },
  { name: 'diensttag-daten', pfad: (b) => `index.php?d=${b.luft}`, karte: true, zu: '#dayform',
    tun: async (s) => { await s.click('#tagdatenknopf'); } },
  { name: 'einsatz-schneiden', pfad: (b) => `index.php?d=${b.schnitt}#ruheliste`, karte: true, zu: '[data-ruhezeile]',
    tun: schneiden },
  { name: 'einsatzansicht', pfad: (b) => `einsatz.php?id=${b.einsatz}`, karte: true },
  { name: 'einsatzformular', pfad: (b) => `einsatz_form.php?id=${b.einsatz}` },
  { name: 'einsatz-verschieben', pfad: (b) => `einsatz_verschieben.php?id=${b.einsatz}` },
  { name: 'diensttag-anlegen', pfad: 'diensttag_neu.php' },
  { name: 'diensttag-zusammenfuehren', pfad: (b) => `diensttag_zusammenfuehren.php?d=${b.doppelt}` },
  { name: 'gps-daten', pfad: (b) => `tag_spuren.php?d=${b.luft}`, karte: true },
  { name: 'zeitraum', pfad: 'zeitraum.php?y=2026', karte: true },
  { name: 'suche', pfad: 'suche.php',
    tun: async (s) => { await s.locator('input[type="search"]').locator('visible=true').first().fill('Absturz'); await s.waitForTimeout(800); } },
  { name: 'papierkorb', pfad: 'papierkorb.php' },
  { name: 'profil', pfad: 'einstellungen.php?t=profil' },
  { name: 'standorte', pfad: 'einstellungen.php?t=standorte' },
  { name: 'standort', pfad: (b) => b.standort },
  { name: 'geraete', pfad: 'einstellungen.php?t=geraete' },
  { name: 'geraet-koppeln', pfad: 'einstellungen.php?t=geraete',
    tun: async (s) => { await s.locator('[data-dialog="koppeln"]').first().click();
                        await s.locator('dialog#koppeln[open]').waitFor({ timeout: 5000 }); } },
  { name: 'backup', pfad: 'einstellungen.php?t=backup' },
  { name: 'import-export', pfad: 'import.php' },
];

async function schneiden(s) {
  const zeile = s.locator('[data-ruhezeile]').filter({ has: s.locator('[data-schnitt-auf]') }).first();
  await zeile.waitFor({ timeout: 15000 });
  const knopf = zeile.locator('.zeile-knoepfe [data-schnitt-auf]');
  /* Hat der Tag nur ein Segment, öffnet die Adresse den Bereich schon
   * selbst — ein Klick schlösse ihn wieder. */
  if (await s.locator('[data-schnitt-fuer]').count()) { /* offen */ }
  else if (await knopf.isVisible()) { await knopf.click(); } else {
    await zeile.locator('[data-blatt]').click();
    await zeile.locator('.blatt [data-schnitt-auf]').click();
  }
  const bereich = s.locator('[data-schnitt-fuer]').first();
  await bereich.waitFor({ timeout: 5000 });
  const [h, m] = (await bereich.locator('input[id^="s-beg-"]').inputValue()).split(':').map(Number);
  const min = (h * 60 + m + 66) % 1440;
  const ende = bereich.locator('input[id^="s-end-"]');
  await ende.fill(`${String(Math.floor(min / 60)).padStart(2, '0')}:${String(min % 60).padStart(2, '0')}`);
  await ende.dispatchEvent('input');
}

/* ---- Server unter fester Uhr --------------------------------------------- */
const php = (code) => spawnSync('faketime', ['-f', '@' + ZEIT, 'php', '-r',
  `require '${WURZEL}/server/db.php'; require '${WURZEL}/server/demo_lib.php'; require_once '${WURZEL}/server/einstieg_lib.php'; ${code}`],
  { encoding: 'utf8', env: { ...process.env, TZ: 'UTC', FAKETIME_DONT_FAKE_MONOTONIC: '1' }, timeout: 60000 });
const FAKE = { ...process.env, TZ: 'UTC', FAKETIME_DONT_FAKE_MONOTONIC: '1', PHP_CLI_SERVER_WORKERS: '4' };
const ZERT = join(process.env.TLS_DIR || '/tmp/lokal-tls', 'beides.pem');
for (const [was, da] of [['faketime', spawnSync('which', ['faketime']).status === 0],
                         ['convert', spawnSync('which', ['convert']).status === 0],
                         [ZERT, existsSync(ZERT)]]) {
  if (!da) { console.error(`Fehlt: ${was} — siehe Kopf von handbuchbilder.mjs`); process.exit(2); }
}
const kinder = [
  spawn('faketime', ['-f', '@' + ZEIT, 'php', '-S', `127.0.0.1:${HTTP}`, '-t', join(WURZEL, 'server')],
        { env: FAKE, stdio: 'ignore', detached: true }),
  spawn('socat', [`OPENSSL-LISTEN:${TLS},cert=${ZERT},verify=0,reuseaddr,fork`, `TCP:127.0.0.1:${HTTP}`],
        { stdio: 'ignore', detached: true }),
];
const aufraeumen = () => { for (const k of kinder) { try { process.kill(-k.pid); } catch { /* schon weg */ } } };
process.on('exit', aufraeumen);
for (const sig of ['SIGINT', 'SIGTERM']) { process.on(sig, () => process.exit(130)); }

/* `created_at` und `last_seen` der Geräte setzt die Datenbank mit ihrer
 * eigenen Uhr; im Bild stünde der Tag des Laufs und der Hinweis auf neue
 * Geräte. Sie bekommen das Datum des ersten Diensttags. Die drei ersten
 * Schritte gelten als erledigt. */
const ruecksetz = php(`demo_zuruecksetzen();
  db()->prepare("UPDATE devices SET created_at='2026-01-17 05:00:00', last_seen='2026-12-27 18:00:00' WHERE user_id=?")->execute([demo_id()]);
  erststart_nie_mehr(demo_id());
  echo "ok";`);
if (!ruecksetz.stdout.includes('ok')) {
  console.error('Demo-Konto nicht zurückgesetzt: ' + (ruecksetz.stderr || ruecksetz.stdout)); process.exit(1);
}

/* ---- Aufnehmen ------------------------------------------------------------ */
/* Die Sprache des Browsers steht sonst in „Choose File" am Dateifeld. */
/* Nur der vollständige Chromium liest sie aus LANGUAGE; die kleine
 * Kopflos-Ausgabe, die Playwright sonst nimmt, bleibt englisch. */
process.env.LANGUAGE = 'de';
const browser = await starten(PW, 'chromium', { optionen: { channel: 'chromium', args: [
  '--disable-gpu', '--disable-partial-raster', '--num-raster-threads=1', '--force-color-profile=srgb'] } });
const fehler = [];
let zahl = 0;
mkdirSync(ZIEL, { recursive: true });

async function seiteMachen(groesse) {
  const k = await browser.newContext({ ...GROESSEN[groesse], ignoreHTTPSErrors: true,
    reducedMotion: 'reduce', colorScheme: 'light', locale: 'de-DE', timezoneId: 'Europe/Berlin' });
  await k.route('**/api/wartungslauf.php', (r) => r.fulfill({ status: 200, contentType: 'application/json',
    body: '{"ok":true,"spuren":[],"aufzeichnungen":0,"diensttage":0}' }));
  await kachelnAusAblage(k);
  /* Leaflet setzt Kacheln und Linien sonst über `translate3d` in eigene
   * Ebenen, und deren Kanten glättet der Browser mal so, mal so — im Bild
   * unsichtbar, in den Bytes nicht. Mit diesem Schalter der Bibliothek
   * liegen sie über `left`/`top` in der Seite. */
  await k.addInitScript(() => { window.L_DISABLE_3D = true;
    /* Die Karten der Seite und ihren letzten Ausschnitt merken, für
     * `kartenSetzen()`. */
    let l; window.__karten = [];
    const merken = (M) => M.addInitHook(function () {
      const eintrag = { karte: this, grenzen: null, weit: 15 };
      window.__karten.push(eintrag);
      const echt = this.fitBounds;
      this.fitBounds = function (g, o) { eintrag.grenzen = g; eintrag.weit = (o && o.maxZoom) || 15;
        return echt.call(this, g, o); };
    });
    Object.defineProperty(window, 'L', { configurable: true, get: () => l, set: (v) => {
      l = v;
      if (!v) { return; }
      if (v.Map) { merken(v.Map); return; }
      let m;
      Object.defineProperty(v, 'Map', { configurable: true, enumerable: true,
        get: () => m, set: (x) => { m = x; merken(x); } });
    } });
  });
  const s = await k.newPage();
  await s.clock.install({ time: new Date(ZEIT.replace(' ', 'T') + 'Z') });
  return s;
}

async function bestand(s) {
  await s.goto(`${BASIS}/index.php`, { waitUntil: 'networkidle' });
  const tage = await s.evaluate(async () => (await (await fetch('api/day.php')).json()).days || []);
  const tag = (d) => s.evaluate(async (x) => (await fetch('api/day.php?d=' + x)).json(), d);
  const b = {};
  for (const t of tage) {
    const i = await tag(t.id);
    const m = i.missions || [];
    /* Ein Tag ohne die Testeinträge des Bestands (Namen mit Markup). */
    if (!b.luft && (t.day || t.date) === LUFTTAG) { b.luft = t.id; b.einsatz = m[0].id; }
    const r = (i.rest_segments || []).filter((x) => x.n > 0)[0];
    if (!b.schnitt && r && r.bis_ts - r.von_ts >= 70 * 60 && !(r.schnitte || []).length) { b.schnitt = t.id; }
    const datum = t.day || t.date;
    if (!b.doppelt && tage.some((x) => x.id !== t.id && (x.day || x.date) === datum)) { b.doppelt = t.id; }
    if (b.luft && b.schnitt && b.doppelt) { break; }
  }
  await s.goto(`${BASIS}/einstellungen.php?t=standorte`, { waitUntil: 'networkidle' });
  b.standort = await s.locator('a.zeile[href*="t=standort&s="]')
    .filter({ hasText: 'Hochkreuth' }).first().getAttribute('href').catch(() => null);
  return b;
}

async function aufnehmen(s, bild, groesse, b) {
  const pfad = typeof bild.pfad === 'function' ? bild.pfad(b) : bild.pfad;
  if (!pfad || /undefined|null/.test(pfad)) { throw new Error('im Bestand nicht gefunden'); }
  await s.clock.setSystemTime(new Date(ZEIT.replace(' ', 'T') + 'Z'));
  await s.goto('about:blank');
  const a = await s.goto(`${BASIS}/${pfad}`, { waitUntil: 'networkidle' });
  if (a && a.status() !== 200) { throw new Error(`Status ${a.status()}`); }
  if (!bild.aus && await s.locator('input[name="password"]').count() && /login\.php/.test(s.url())) {
    throw new Error('Seite zeigt die Anmeldung');
  }
  await s.addStyleTag({ content: '.demo-hinweis{display:none!important} *{caret-color:transparent!important}' });
  if (bild.tun) { await bild.tun(s); }
  if (bild.zu) {
    await s.locator(bild.zu).locator('visible=true').first().evaluate((el) => {
      const kopf = document.querySelector('header.kopf');
      window.scrollBy(0, el.getBoundingClientRect().top - (kopf ? kopf.offsetHeight : 0) - 16);
    });
  }
  await s.evaluate(() => document.fonts.ready);
  if (bild.karte) {
    /* Ob die Karte erst wächst und dann einpasst oder umgekehrt, entscheidet
     * sich je Lauf; der Ausschnitt ist derselbe, der Nullpunkt der Linien
     * nicht. Hier wird sie einmal in ihrer endgültigen Größe neu gesetzt. */
    await s.waitForTimeout(300);
    await s.evaluate(() => { for (const { karte: m, grenzen, weit } of window.__karten) {
      m.invalidateSize({ animate: false });
      const g = m.getSize();
      if (!grenzen || !g.x || !g.y) { continue; }
      const z = m._getBoundsCenterZoom(grenzen, { padding: window.L.point(g.x * 0.125, g.y * 0.125), maxZoom: weit });
      m._resetView(z.center, z.zoom);
    } });
    await s.waitForFunction(() => {
      const k = [...document.querySelectorAll('.leaflet-tile')];
      return !document.querySelector('.leaflet-container')
        || (k.length > 0 && k.every((x) => x.complete && getComputedStyle(x).opacity === '1'));
    }, null, { timeout: 20000 });
  }
  /* Die laufende Nummer aus der Datenbank wechselt mit jedem Zurücksetzen
   * und gehört nicht ins Bild; sie wird der Reihe nach neu gezählt. */
  await s.evaluate(() => {
    const w = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
    const neu = new Map();
    while (w.nextNode()) {
      const n = w.currentNode;
      if (/\bNr\. \d{2,}/.test(n.data)) {
        n.data = n.data.replace(/(\S*) Nr\. (\d{2,})/g, (_, wort, nr) => {
          /* Einsatz und Ruhesegment zählen getrennt und können dieselbe
           * Nummer tragen. */
          const z = wort + nr;
          if (!neu.has(z)) { neu.set(z, 101 + neu.size); }
          return `${wort} Nr. ${neu.get(z)}`;
        });
      }
    }
  });
  /* Erst zwei gleiche Abzüge hintereinander sind ein Bild: Was noch
   * nachlädt oder nachzeichnet, ist dann fertig. */
  let roh = null;
  for (let i = 0, davor = null; i < 20 && !roh; i++) {
    await s.waitForTimeout(300);
    const jetzt = await s.screenshot({ animations: 'disabled' });
    if (davor && davor.equals(jetzt)) { roh = jetzt; }
    davor = jetzt;
  }
  if (!roh) { throw new Error('die Seite kommt nicht zur Ruhe'); }
  if (process.env.HB_ROH) { writeFileSync(join(process.env.HB_ROH, `${bild.name}-${groesse}.png`), roh); }
  /* 256 Farben: ein Viertel der Dateigröße, im Text kein sichtbarer
   * Unterschied. Ohne Zeitstempel, sonst wären die Bytes nie gleich. */
  const datei = join(ZIEL, `${bild.name}-${groesse}.png`);
  const r = spawnSync('convert', ['png:-', '-strip', '+dither', '-colors', '256',
    '-define', 'png:exclude-chunks=date,time', 'PNG8:-'], { input: roh, maxBuffer: 1 << 26 });
  if (r.status !== 0) { throw new Error('convert: ' + r.stderr); }
  writeFileSync(datei, r.stdout);
  zahl++;
}

/* Beide Größen zugleich, jede in ihrem Kontext. */
await Promise.all(Object.keys(GROESSEN).map(async (groesse) => {
  const liste = BILDER.filter((x) => (x.nur === groesse || (!x.nur && (groesse === 'desktop' || x.auchMobil))) && (!NUR.length || NUR.includes(x.name)));
  const aus = liste.filter((x) => x.aus), an = liste.filter((x) => !x.aus);
  const s = await seiteMachen(groesse);
  for (const bild of aus) {
    await aufnehmen(s, bild, groesse, {}).catch((e) => fehler.push(`${bild.name}-${groesse}: ${e.message.split('\n')[0]}`));
  }
  if (an.length) {
    const r = await anmelden(s, { basis: BASIS, konto: 'demo@gen-em.org', pass: DEMO_PASSWORT });
    if (!r.angemeldet) { fehler.push(`Anmeldung (${groesse}): ${r.meldung}`); await s.context().close(); return; }
    const b = await bestand(s);
    for (const bild of an) {
      await aufnehmen(s, bild, groesse, b).catch((e) => fehler.push(`${bild.name}-${groesse}: ${e.message.split('\n')[0]}`));
    }
  }
  await s.context().close();
}));
await browser.close();

for (const f of fehler) { console.log('OHNE BILD  ' + f); }
console.log(`${zahl} Bilder nach ${ZIEL}, ${fehler.length} ohne Bild · Kacheln: `
  + `${kachelZahl.ablage} aus der Ablage, ${kachelZahl.geholt} geholt · Uhr: ${ZEIT} UTC`);
process.exit(fehler.length || !zahl ? 1 : 0);
