/* Betriebslauf — die Karte, das Blatt und die Zustände im ECHTEN Browser
 * ===========================================================================
 *
 * WAS HIER GEMESSEN WIRD UND SONST NIRGENDS. `probe.php` prüft die
 * Zustandsmaschine als Funktion, `endpunkt.py` den Endpunkt, `umstellungslauf.mjs`
 * die stille Umstellung. Keiner von ihnen sieht die OBERFLÄCHE — und die
 * Zustände `abweichend` und `Rotation` sind genau die, die niemand je zu sehen
 * bekommt, bis sie eintreten. Ohne diesen Lauf stünden sie unter „nicht
 * geprüft"; hier werden sie hergestellt, bedient und wieder zurückgestellt.
 *
 * SIE FASST `config.php` UND `app_state` AN und legt beides im `finally`
 * zurück, mit byteweisem Vergleich. **Gegen eine Testinstallation fahren,
 * nicht gegen den Produktivserver** — dieselbe Ansage wie bei den übrigen
 * Teilen der Anteilprobe.
 *
 * Aufruf:
 *   node tools/proben/anteil/betriebslauf.mjs
 *   node tools/proben/anteil/betriebslauf.mjs --motor firefox|webkit
 *
 * Rückgabewert: 0 = alle Erwartungen erfüllt, 1 = mindestens eine nicht.
 */
import { spawnSync } from 'node:child_process';
import { readFileSync, writeFileSync, copyFileSync, unlinkSync, existsSync } from 'node:fs';

const MODUL = process.env.PLAYWRIGHT_MODUL
  || '/opt/node22/lib/node_modules/playwright/index.mjs';
const PW = await import('file://' + MODUL);
const pw = PW.default ?? PW;
const { motorWahl, starten, nachDemPasswort, codeSchritt, istOertlich } = await import(
  new URL('../../motor.mjs', import.meta.url).href);

/* Die Wurzel aus dem Ort dieser Datei, nicht ein fester Containerpfad. */
const WURZEL = decodeURIComponent(new URL('../../../', import.meta.url).pathname).replace(/\/$/, '');
const CONFIG = WURZEL + '/server/config.php';
const SICHER = CONFIG + '.betriebslauf';
const BASIS = 'https://127.0.0.1:8443';
const ADMIN = 'admin@example.invalid', ADMIN_PW = 'pruefstandzugang2026';
/* Das Wegwerfkonto, dessen Anmeldung in Abschnitt 6b die Zahl wandern lässt.
 * Der Lauf legt es selbst an und löscht es am Ende: Ein Konto aus dem
 * Kreislauf gibt es auf einer frisch hochgefahrenen Anlage nicht. Einsätze
 * braucht es nicht, gemessen wird seine Hülle. */
const UMLAUF = 'umlauf-betriebslauf@example.invalid', UMLAUF_PW = 'umlaufpruefung2026-betriebslauf';
function pruefkonto(befehl) {
  const r = spawnSync('python3', [WURZEL + '/tools/referenzdatensatz/vergleich/pruefkonto.py',
    befehl, UMLAUF, '--passwort', UMLAUF_PW, '--basis', BASIS], { encoding: 'utf8' });
  if (r.status !== 0) { throw new Error(`Prüfkonto ${befehl}: ` + (r.stderr || r.stdout).slice(-300)); }
}
/* Der Wiederherstellungsschlüssel des Admin-Kontos. Er entsteht beim
 * Einrichten der Testinstallation (`lokal_einrichten.sh`) und liegt
 * danach in dieser Datei. OHNE IHN entfällt Abschnitt 8b — als
 * *nicht gemessen, mit Grund*, nicht als roter Haken. */
const RC_DATEI = process.env.ADMIN_RC || '/tmp/admin-rc.json';
const NEU_PW = 'Neuanfangprobe!2026';
const motor = motorWahl(process.argv.slice(2));

let ok = 0, offen = 0, nichtGemessen = 0;
const pruefe = (was, ist, soll) => {
  const gleich = JSON.stringify(ist) === JSON.stringify(soll);
  gleich ? ok++ : offen++;
  console.log(`  ${gleich ? 'ok  ' : 'FEHL'} ${was.padEnd(54)} ${JSON.stringify(ist)}`
    + (gleich ? '' : `  erwartet: ${JSON.stringify(soll)}`));
};
const teil = (n) => console.log(`\n${n}`);

/** Ein Wert als PHP-Literal in EINFACHEN Anführungszeichen.
 *
 * DER TEURE FUND DIESES PAKETS. Abschnitt 8b legt sechs Felder
 * des Admin-Kontos zurück, und die Werte standen als `JSON.stringify(...)` im
 * PHP-Code — also in DOPPELTEN Anführungszeichen. PHP ersetzt darin jede
 * Zeichenfolge, die wie eine Variable aussieht. Ein bcrypt-Hash sieht so aus:
 * `$2y$12$xdD.DxofamuKzHNEvq…` — daraus wurde `$2y$12.`, sieben Zeichen. Das
 * Konto war danach **mit keinem Passwort mehr erreichbar**, und der nächste
 * Lauf blieb schon an der Anmeldung stehen, ohne zu sagen, warum. Wer aus
 * JavaScript PHP-Quelltext baut, nimmt einfache Anführungszeichen — immer,
 * auch wenn der Wert heute harmlos aussieht. */
const phpStr = (s) => "'" + String(s).replace(/\\/g, '\\\\').replace(/'/g, "\\'") + "'";

/** Ein Stück PHP gegen dieselbe Installation — kein zweiter Datenbankzugang. */
function php(code) {
  const r = spawnSync('php', ['-r', `require ${JSON.stringify(WURZEL + '/server/db.php')};` + code],
                      { encoding: 'utf8' });
  if (r.status !== 0) { throw new Error('php: ' + (r.stderr || '').slice(0, 300)); }
  return r.stdout;
}
const marke = (k) => php(`$s=db()->prepare("SELECT v FROM app_state WHERE k=?");`
  + `$s->execute([${JSON.stringify(k)}]); echo (string)$s->fetchColumn();`).trim();
const markeSetzen = (k, v) => php(
  `$s=db()->prepare("INSERT INTO app_state (k,v) VALUES (?,?) `
  + `ON DUPLICATE KEY UPDATE v=VALUES(v)"); $s->execute([${JSON.stringify(k)},${JSON.stringify(v)}]);`);
const markeWeg = (k) => php(
  `$s=db()->prepare("DELETE FROM app_state WHERE k=?"); $s->execute([${JSON.stringify(k)}]);`);

/** Einen Eintrag in config.php setzen oder entfernen — am Prüfstand, von Hand.
 *
 * WARUM HIER GEWARTET WIRD. Die Anwendung verwirft nach jedem Schreiben den
 * Bytecode-Zwischenspeicher (`opcache_invalidate()` in
 * `config_eintrag_schreiben()`). Dieser Prüfstand
 * schreibt an der Anwendung VORBEI und kann das nicht — er sitzt in einem
 * anderen Prozess. OPcache prüft den Zeitstempel aber nur alle
 * `opcache.revalidate_freq` Sekunden (Vorgabe 2), und `php -S` läuft mit
 * eingeschaltetem OPcache: `opcache.enable_cli` gilt für die SAPI `cli`, der
 * eingebaute Server heißt `cli-server`. Ohne die Wartezeit liest die nächste
 * Anfrage die ALTE config.php — der Lauf stand in Abschnitt 5 vor einer Karte
 * im Zustand `bereit` und wartete 30 Sekunden auf ein Eingabefeld, das es in
 * dieser Lage nicht gibt. Das ist ein Fehler DIESES Werkzeugs,
 * nicht der Anwendung. */
const OPCACHE_RUHE = 2200;
async function cfg(name, hex) {
  let t = readFileSync(CONFIG, 'utf8');
  const zeile = new RegExp(`^[ \\t]*(['"])${name}\\1\\s*=>.*\\r?\\n`, 'm');
  if (hex === null) { t = t.replace(zeile, ''); }
  else if (zeile.test(t)) { t = t.replace(zeile, `  '${name}' => '${hex}',\n`); }
  else { t = t.replace(/(return\s*(?:\[|array\s*\()\s*\r?\n)/, `$1  '${name}' => '${hex}',\n`); }
  writeFileSync(CONFIG, t);
  await new Promise(r => setTimeout(r, OPCACHE_RUHE));
}
const cfgLesen = (name) => {
  const m = new RegExp(`['"]${name}['"]\\s*=>\\s*'([0-9a-f]{64})'`).exec(readFileSync(CONFIG, 'utf8'));
  return m ? m[1] : null;
};

const browser = await starten(pw, motor, {});
const ctx = await browser.newContext({ ignoreHTTPSErrors: istOertlich(BASIS) });
const fehler = [];
ctx.on('pageerror', e => fehler.push('JS: ' + e.message));
/* Playwright setzt für ein Bild in WebKit ein Inline-Stylesheet, und WebKit
 * meldet es an der CSP (Kopf von `motor.mjs`). Übergangen wird die Meldung
 * nur, solange das Bild entsteht — sonst bliebe ein echter Verstoß liegen. */
let aufnahme = false;
ctx.on('console', m => {
  const t = m.text();
  if (m.type() !== 'error') { return; }
  if (/openstreetmap|ERR_ABORTED|Load request cancelled|NS_BINDING_ABORTED|status=2152398850|Failed to load resource/.test(t)) { return; }
  if (aufnahme && motor === 'webkit' && /^\[Report Only\] Refused to apply a stylesheet/.test(t)) { return; }
  fehler.push('KONSOLE: ' + t.slice(0, 160));
});
const p = await ctx.newPage();

/* DER FRISCHE CODE. Das Blatt und jeder
 * Schluesselgriff verlangen einen Code, der hoechstens 15 Minuten alt ist.
 * Der Lauf meldet sich mit Code an und ist in der Regel frueher fertig; wird
 * er einmal langsamer, fuehrt das Blatt auf die Bestaetigung. `oeffne()` geht
 * sie wie den Code-Schritt und laedt die Seite neu; ein GRIFF, der dort
 * landet, bricht ab (`handlung()`), statt still eine Karte zu messen, die
 * sich nie geaendert hat. */
const aufBestaetigung = () => /\/zweitfaktor\.php\?bestaetigen=1/.test(p.url());
async function oeffne(pfad) {
  await p.goto(BASIS + pfad, { waitUntil: 'domcontentloaded' });
  if (aufBestaetigung() && !pfad.startsWith('/zweitfaktor.php')) {
    const zf = await codeSchritt(p);
    if (!zf.ok) { throw new Error('Code bestätigen gescheitert — ' + zf.meldung); }
    await p.goto(BASIS + pfad, { waitUntil: 'domcontentloaded' });
  }
  await p.waitForTimeout(350);
}
/** Eine zugeklappte Karte öffnen, wie eine Betreiberin es tut: am Kopf.
 *
 * Servereinstellungen und Status stehen in Klappkarten (`ui_karte_start()`
 * mit `zu`). `innerText` liest den zugeklappten Inhalt nicht, und ein Feld
 * darin lässt sich nicht ausfüllen. Gefunden wird die Karte über eine Zeile,
 * die in ihr steht, nicht über ihren Platz auf der Seite. */
async function karteAuf(zeile) {
  const k = p.locator('details.karte-klappbar')
    .filter({ has: p.locator('.zeile', { hasText: zeile }) }).first();
  if (!await k.count()) { throw new Error(`keine Karte mit der Zeile „${zeile}" auf ${p.url()}`); }
  if (!await k.evaluate(d => d.open)) { await k.locator(':scope > summary').click(); }
  await k.locator('.karte-inhalt').first().waitFor({ state: 'visible', timeout: 10000 });
}
const text = () => p.evaluate(() => document.body.innerText.replace(/\s+/g, ' '));

/** Einen Knopf der Karte DRÜCKEN — und, wo eine Rückfrage hängt, sie bejahen.
 *
 * NICHT `form.requestSubmit()` UND NICHT `form.submit()`. `requestSubmit()`
 * löst das Ereignis `submit` aus, und `confirm.js` fängt es ab: Der Aufruf
 * kehrt zurück, es passiert nichts, und der Lauf misst danach eine Seite, die
 * sich nie geändert hat — so gelesen in Abschnitt 6.
 * `form.submit()` ginge am Zuhörer vorbei, misst dann aber einen Weg, den
 * niemand geht. Der Prüfstand drückt deshalb den Knopf und beantwortet den
 * Dialog, wie es eine Betreiberin täte. */
/** Nach dem Absenden des Passworts: warten, den Code-Schritt des
 * Zweitfaktors gehen und bei einem Fehlschlag ABBRECHEN.
 *
 * `waitForURL(… !login.php)` genügt nicht. Seit dem Zweitfaktor steht
 * die Seite nach dem Passwort des Admin-Kontos WIEDER unter `login.php`
 * und fragt nach dem Code — das Warten liefe 120 Sekunden ins Leere. Und
 * das Einrichtungstor (`zweitfaktor.php`) hätte es durchgelassen, obwohl
 * von dort keine Seite erreichbar ist, die dieser Lauf messen will.
 * `nachDemPasswort()` (motor.mjs) kennt beide.
 *
 * ES WIRFT, WIE VORHER DIE ZEITGRENZE. Ein Fehlschlag soll den Lauf beenden
 * und das `finally` `config.php` zurücklegen lassen — nur jetzt mit einem
 * Grund statt „Timeout 120000ms exceeded". */
async function angemeldetOderAbbruch(tab, konto) {
  const a = await nachDemPasswort(tab, { frist: 120000 });
  if (!a.angemeldet) { throw new Error(`Anmeldung als ${konto} gescheitert — ${a.meldung}`); }
}

/** In einer EIGENEN SITZUNG anmelden und auf eine Seite gehen, die den
 * Inhaltsschlüssel braucht.
 *
 * EIN EIGENER KONTEXT, KEIN ZWEITER TAB. Der Hauptkontext ist als
 * Betreiberin angemeldet; `/login.php` leitet dort sofort weiter, und der
 * Lauf wartete 30 Sekunden auf ein Anmeldefeld, das es auf der Zielseite
 * nicht gibt. Ein eigener Kontext hat eigene Cookies — und
 * bildet zugleich ab, was gemeint ist: ein anderer Mensch, ein anderer
 * Browser.
 *
 * `/suche.php` UND NICHT DIE STARTSEITE: `EdUnlock`, `EdCrypto` und die
 * Konstanten `PAT_WRAP`/`KDF_SALT`/`KDF_ITER` stehen nur auf einer Seite mit
 * geschützten Angaben. Auf einer Seite ohne sie misst man, dass nichts
 * passiert — und hält es für einen Beleg. */
const nebenkontexte = [];
async function tabAnmelden(konto, passwort) {
  const k = await browser.newContext({ ignoreHTTPSErrors: istOertlich(BASIS) });
  nebenkontexte.push(k);
  k.on('pageerror', e => fehler.push('JS: ' + e.message));
  const tab = await k.newPage();
  await tab.goto(BASIS + '/login.php', { waitUntil: 'domcontentloaded' });
  await tab.fill('input[name="email"]', konto);
  await tab.fill('input[name="password"]', passwort);
  await tab.click('#loginform button[type="submit"]');
  await angemeldetOderAbbruch(tab, konto);
  await tab.goto(BASIS + '/suche.php', { waitUntil: 'domcontentloaded' });
  await tab.waitForFunction(
    () => typeof EdCrypto !== 'undefined' && typeof EdUnlock !== 'undefined',
    { timeout: 60000 }).catch(() => {});
  await tab.waitForTimeout(1500);
  return tab;
}

/** Ein Fingerabdruck des Inhaltsschlüssels, in der Seite gerechnet.
 *
 * Der Schlüssel ist ein nicht extrahierbarer `CryptoKey`; aus der Seite
 * herausgereicht wird daraus `{}`, und zwei `{}` sind immer gleich. AES-GCM
 * über festen Text mit festem Zufallswert ergibt dagegen nur unter demselben
 * Schlüssel dieselben Bytes. Der feste Zufallswert ist hier zulässig, weil
 * das Ergebnis die Probe nicht verlässt und der Text nichts verrät. */
const ckAbdruck = (tab) => tab.evaluate(async () => {
  const ck = await EdUnlock.ensureContentKey(PAT_WRAP, KDF_SALT, KDF_ITER);
  if (!ck) { return null; }
  const T = EdCrypto.teile;
  const key = await T.aesSchluessel(ck, ['encrypt']);
  return T.toHex(new Uint8Array(await crypto.subtle.encrypt(
    { name: 'AES-GCM', iv: new Uint8Array(12) }, key, new TextEncoder().encode('betriebslauf'))));
});

async function handlung(aktion, rueckfrage) {
  await p.evaluate((a) => {
    const f = [...document.querySelectorAll('form')]
      .find(x => x.querySelector('[name="action"]')?.value === a);
    if (!f) { throw new Error('Formular fehlt: ' + a); }
    f.querySelector('button[type="submit"]').click();
  }, aktion);
  if (rueckfrage) {
    await p.waitForSelector('dialog[open] [data-act="yes"]', { timeout: 15000 });
    await p.click('dialog[open] [data-act="yes"]');
  }
  await p.waitForTimeout(1500);
  if (aufBestaetigung()) {
    throw new Error(`Griff ${aktion}: der Code ist nicht mehr frisch — der Lauf dauerte länger als 15 Minuten`);
  }
}

/* VOR dem Schnappschuss der Hüllen: Das Konto gehört dazu. */
pruefkonto('anlegen');

copyFileSync(CONFIG, SICHER);
const cfgVorher = readFileSync(CONFIG);
/* DIE SECHS FELDER DES ADMIN-KONTOS, bevor irgendetwas geschieht.
 * Abschnitt 8 stellt seine Hülle um und Abschnitt 8b setzt sein Passwort neu;
 * zurückgelegt wird auf DIESEN Stand — nicht auf den von vor 8b, denn der
 * hängt an einem Anteil, den das `finally` gleich wieder aus `config.php`
 * nimmt. Ein Konto halb zurückzulegen ist schlimmer, als es zu verstellen. */
const U_FELDER = ['password_hash', 'kdf_salt', 'kdf_iter',
                  'pat_wrap_pw', 'pat_wrap_rc', 'pat_key_check'];
const adminId = php(`$s=db()->prepare("SELECT id FROM users WHERE email=?");`
  + `$s->execute([${JSON.stringify(ADMIN)}]); echo (string)$s->fetchColumn();`).trim();
const adminVorher = JSON.parse(php(`$s=db()->prepare("SELECT ${U_FELDER.join(',')} `
  + `FROM users WHERE id=?"); $s->execute([${adminId}]);`
  + `echo json_encode($s->fetch(PDO::FETCH_ASSOC));`));
const adminHuelle = () => php(`$s=db()->prepare("SELECT LEFT(pat_wrap_pw,15) FROM users `
  + `WHERE id=?"); $s->execute([${adminId}]); echo (string)$s->fetchColumn();`).trim();
const adminFeld = (f) => php(`$s=db()->prepare("SELECT ${f} FROM users WHERE id=?");`
  + `$s->execute([${adminId}]); echo (string)$s->fetchColumn();`).trim();

/* DIE HÜLLEN UND ANMELDE-HASHES ALLER KONTEN, bevor irgendetwas geschieht.
 *
 * BEIDE SPALTEN: Auch der Anmelde-Hash hängt am Anteil (`pf1:<Kennung>:`),
 * und die Umstellung baut ihn mit neu. Wer nur die Hülle zurücklegt, lässt
 * einen Hash stehen, dessen Anteil fort ist — das Konto käme nicht mehr
 * herein.
 *
 * WARUM AM ANFANG UND NICHT IN ABSCHNITT 7. Abschnitt 6b meldet ein Konto an
 * und lässt die stille Umstellung laufen — die packt den Inhaltsschlüssel mit
 * dem Datenschlüssel des NEUEN Anteils neu ein. Das ist nicht rückrechenbar:
 * Steht die alte Hülle nicht mehr zur Verfügung und ist der Anteil, mit dem
 * die neue gebaut wurde, aus `config.php` verschwunden, kommt das Konto an
 * seine geschützten Angaben NIE WIEDER heran — außer über seinen
 * Wiederherstellungsschlüssel.
 *
 * Stünde der Schnappschuss in Abschnitt 7, also NACH 6b, legte das `finally`
 * auf einen schon umgestellten Stand zurück und nähme den zugehörigen Anteil
 * danach aus `config.php` — das Konto wäre ausgesperrt. Er gehört an den
 * Anfang, und die alte Hülle ist der einzige Rückweg, weil sie mit dem Anteil
 * aufgeht, den dasselbe `finally` wiederherstellt. */
const huellenLesen = () => JSON.parse(php(`$r=db()->query("SELECT id,pat_wrap_pw,password_hash `
  + `FROM users WHERE pat_wrap_pw IS NOT NULL ORDER BY id"); `
  + `echo json_encode($r->fetchAll(PDO::FETCH_ASSOC));`));
const huellenLegen = (zeilen) => php(`$d=json_decode(${phpStr(JSON.stringify(zeilen))}, true);`
  + `$s=db()->prepare("UPDATE users SET pat_wrap_pw=?, password_hash=? WHERE id=?");`
  + `foreach($d as $z){ $s->execute([$z["pat_wrap_pw"], $z["password_hash"], $z["id"]]); }`);
const huellenVorher = huellenLesen();
const markeAnVorher = marke('kdf_anteil_kennung');
const markeSkVorher = marke('server_key_kennung');
const anteilEcht = cfgLesen('kdf_anteil');

console.log(`Betriebslauf — Motor ${motor}`);
console.log(`  config.php gesichert · app_state kdf_anteil_kennung=${markeAnVorher || '(leer)'}`);

try {
  await p.goto(BASIS + '/login.php', { waitUntil: 'domcontentloaded' });
  await p.fill('input[name="email"]', ADMIN);
  await p.fill('input[name="password"]', ADMIN_PW);
  await p.click('#loginform button[type="submit"]');
  await angemeldetOderAbbruch(p, ADMIN);

  /* ---- 1. Der Regelfall: bereit ---------------------------------------- */
  teil('1. Zustand „bereit" — Karte, Status und Blatt nennen DIESELBE Kennung');
  await oeffne('/betrieb_server.php');
  await karteAuf('Server-Anteil');
  const kennung = marke('kdf_anteil_kennung');
  const karte = await text();
  pruefe('die Karte steht auf der Seite', /Schlüssel des Servers/.test(karte), true);
  pruefe('sie nennt die Kennung aus app_state',
         new RegExp('Kennung ' + kennung).test(karte), true);
  pruefe('sie zeigt den WERT nicht',
         karte.includes(anteilEcht) || karte.includes(anteilEcht.toUpperCase()), false);

  await oeffne('/betrieb_status.php');
  await karteAuf('Server-Anteil');
  const status = await text();
  pruefe('die Statuszeile „Server-Anteil" steht da', /Server-Anteil/.test(status), true);
  pruefe('und nennt dieselbe Kennung',
         new RegExp('Server-Anteil Kennung ' + kennung).test(status), true);

  await oeffne('/betrieb_schluesselblatt.php');
  const blatt = await text();
  pruefe('das Blatt nennt dieselbe Kennung',
         new RegExp('Kennung ' + kennung).test(blatt), true);
  /* DIE EINE STELLE, AN DER DER WERT STEHEN MUSS — in Vierergruppen.
   *
   * JE GRUPPE EIN ELEMENT (`.blatt-druck-gruppe`, mit Nummer darüber).
   * Der Wert steht nicht als ein Absatz mit Leerzeichen (`.blatt-wert`);
   * der Seitentext enthält ihn deshalb nicht am Stück. Deshalb steht
   * zwischen den Gruppen ein Zeilenwechsel des Seitentexts; gelesen wird
   * deshalb die Kachel des Anteils, Gruppe für Gruppe. */
  const gruppiert = (anteilEcht.match(/..../g) || []).join(' ');
  const blattWert = await p.evaluate(() => {
    const k = [...document.querySelectorAll('.blatt-kachel')]
      .find(x => /\bkdf_anteil\b/.test(x.querySelector('.blatt-kachel-neben')?.textContent || ''));
    return k ? [...k.querySelectorAll('.blatt-druck-gruppe')].map(g => g.textContent.trim()).join(' ') : '';
  });
  pruefe('und den Wert in Vierergruppen', blattWert.toLowerCase() === gruppiert.toLowerCase(), true);
  pruefe('drei Kennungen gleich (Karte = Status = Blatt)',
         [new RegExp('Kennung ' + kennung).test(karte),
          new RegExp('Kennung ' + kennung).test(status),
          new RegExp('Kennung ' + kennung).test(blatt)], [true, true, true]);

  /* ---- 2. Das Blatt im Druck, auf 210 mm -------------------------------- */
  teil('2. Das Blatt im DRUCK, Papierbreite 210 mm');
  /* 210 mm bei 96 dpi = 793,7 px; abzüglich 2 × 10 mm Rand des Druckers
   * bleiben rund 718 px. Gemessen wird in `media: print` — sonst misst man
   * den Bildschirm und nennt es Druck. */
  await p.emulateMedia({ media: 'print' });
  await p.setViewportSize({ width: 718, height: 1123 });
  await oeffne('/betrieb_schluesselblatt.php');
  const druck = await p.evaluate(() => {
    /* JE WERT EINE KACHEL MIT SECHZEHN GRUPPEN (`.blatt-druck`).
     * Deshalb ist jede Gruppe ein eigenes Element; zerschnitten ist
     * eine Gruppe, deren TEXT auf zwei Zeilen liegt. */
    const kacheln = [...document.querySelectorAll('.blatt-kachel')];
    if (!kacheln.length) { return { da: false }; }
    let zerschnitten = 0, gruppenMin = Infinity;
    for (const k of kacheln) {
      const gs = [...k.querySelectorAll('.blatt-druck-gruppe')];
      gruppenMin = Math.min(gruppenMin, gs.length);
      for (const g of gs) {
        const bereich = document.createRange();
        bereich.selectNodeContents(g);
        const oben = new Set([...bereich.getClientRects()].map(r2 => Math.round(r2.top)));
        if (oben.size > 1) { zerschnitten++; }
      }
    }
    const blatt = document.querySelector('.blatt-druck');
    return {
      da: true,
      gruppen: gruppenMin,
      zerschnitten,
      zeilen: kacheln.length,
      ueberlauf: Math.max(0, blatt.scrollWidth - blatt.clientWidth),
      knoepfe: [...document.querySelectorAll('.nur-bildschirm')]
        .filter(e => getComputedStyle(e).display !== 'none').length,
      flaeche: getComputedStyle(document.body).backgroundColor,
    };
  });
  pruefe('das Blatt trägt den Wert', druck.da, true);
  pruefe('16 Vierergruppen', druck.gruppen, 16);
  pruefe('keine Gruppe über zwei Zeilen zerschnitten', druck.zerschnitten, 0);
  pruefe('kein waagerechter Überlauf', druck.ueberlauf, 0);
  pruefe('die Bildschirmknöpfe werden nicht mitgedruckt', druck.knoepfe, 0);
  console.log(`  gemessen: ${druck.zeilen} Kachel(n) bei 718 px Papierbreite`);
  aufnahme = true;
  await p.screenshot({ path: WURZEL + '/tools/proben/anteil/ausgabe-blatt-druck.png',
                       fullPage: true });
  await p.waitForTimeout(300);
  aufnahme = false;
  await p.emulateMedia({ media: 'screen' });
  await p.setViewportSize({ width: 1280, height: 900 });

  /* ---- 3. Zustand „abweichend" ------------------------------------------ */
  teil('3. Zustand „abweichend" — die Marke wird verstellt');
  markeSetzen('kdf_anteil_kennung', 'deadbeef');
  await oeffne('/betrieb_status.php');
  await karteAuf('Server-Anteil');
  const st2 = await text();
  pruefe('Status nennt die ERWARTETE Kennung',
         /gebaut wurden die Hüllen mit deadbeef/.test(st2), true);
  await oeffne('/betrieb_server.php');
  await karteAuf('Server-Anteil');
  const ka2 = await text();
  pruefe('die Karte bietet „Nachtragen vom Blatt" an',
         /Nachtragen vom Blatt/.test(ka2), true);
  pruefe('und den Neuanfang', /Server-Anteil neu erzeugen/.test(ka2), true);

  /* ---- 4. Nachtragen mit FALSCHEM Wert ---------------------------------- */
  teil('4. Nachtragen mit falschem Wert — es darf nichts geschrieben werden');
  const vorher = readFileSync(CONFIG);
  await p.fill('input[name="wert"]', 'f'.repeat(64));
  await p.evaluate(() => {
    const f = [...document.querySelectorAll('form')]
      .find(x => x.querySelector('[name="action"]')?.value === 'schluessel_anteil_nachtragen');
    const s = f.querySelector('[name="ersetzen"]'); if (s) { s.checked = true; }
  });
  await handlung('schluessel_anteil_nachtragen', false);
  const ka3 = await text();
  pruefe('die Meldung nennt BEIDE Kennungen',
         /Die Kennung dieses Werts ist [0-9a-f]{8}, erwartet ist deadbeef/.test(ka3), true);
  pruefe('config.php ist byte-gleich geblieben',
         readFileSync(CONFIG).equals(vorher), true);

  /* ---- 5. Nachtragen mit RICHTIGEM Wert ---------------------------------- */
  teil('5. Nachtragen mit richtigem Wert');
  /* Hergestellt wird die Lage so, wie sie im Ernstfall entsteht: Die Marke
   * nennt den echten Wert, in config.php steht ein anderer. */
  markeSetzen('kdf_anteil_kennung', markeAnVorher);
  await cfg('kdf_anteil', 'a'.repeat(64));
  await oeffne('/betrieb_server.php');
  await karteAuf('Server-Anteil');
  await p.fill('input[name="wert"]', (anteilEcht.match(/..../g) || []).join(' '));
  await p.evaluate(() => {
    const f = [...document.querySelectorAll('form')]
      .find(x => x.querySelector('[name="action"]')?.value === 'schluessel_anteil_nachtragen');
    const s = f.querySelector('[name="ersetzen"]'); if (s) { s.checked = true; }
  });
  await handlung('schluessel_anteil_nachtragen', false);
  const ka4 = await text();
  pruefe('die Meldung bestätigt das Nachtragen',
         /Der Server-Anteil ist nachgetragen/.test(ka4), true);
  pruefe('config.php trägt wieder den echten Wert', cfgLesen('kdf_anteil'), anteilEcht);
  pruefe('die Gruppierung aus dem Blatt hat nicht gestört',
         /Kennung /.test(ka4), true);

  /* ---- 6. Rotation ------------------------------------------------------ */
  teil('6. Rotation — zwei Einträge, drei Zahlen, und der alte geht erst am Ende');
  await oeffne('/betrieb_server.php');
  await karteAuf('Server-Anteil');
  await handlung('schluessel_anteil_wechseln', true);
  const neu = cfgLesen('kdf_anteil'), alt = cfgLesen('kdf_anteil_alt');
  pruefe('config.php trägt jetzt BEIDE Einträge',
         [neu !== null, alt !== null, neu !== alt], [true, true, true]);
  pruefe('der alte Eintrag ist der vorherige Wert', alt, anteilEcht);
  pruefe('app_state ist auf die NEUE Kennung gewandert',
         marke('kdf_anteil_kennung') !== markeAnVorher, true);
  const neuKennung = marke('kdf_anteil_kennung');
  const ka5 = await text();
  pruefe('die Karte meldet die Rotation', /Rotation läuft/.test(ka5), true);
  pruefe('„alten Anteil entfernen" wird NICHT angeboten, solange Konten offen sind',
         /Alten Anteil entfernen/.test(ka5), false);

  await oeffne('/betrieb_status.php');
  await karteAuf('Server-Anteil');
  const st3 = await text();
  pruefe('Status zählt neu und alt getrennt',
         /auf dem aktuellen Anteil.*noch auf dem alten/.test(st3), true);

  /* ---- 6b. Die Zahl wandert, wenn sich ein Konto anmeldet --------------- */
  teil('6b. Eine echte Anmeldung schiebt ein Konto auf den neuen Anteil');
  /* DIE ABNAHME VERLANGT DIESE ZAHL AUSDRÜCKLICH — „nach Anmeldung eines
   * Kontos wandert eine Zahl (vorher/nachher genannt)". Abschnitt 7 stellt
   * die Lage gleich per SQL her, weil er nicht auf vier Anmeldungen warten
   * kann; HIER wird der Weg gegangen, den eine NutzerIn geht. Gemessen wird
   * an der Karte, nicht an der Datenbank: Die Frage ist, ob die BetreiberIn
   * den Fortschritt SIEHT. */
  const zahlen = (t) => {
    const m = /(\d+) auf dem aktuellen Anteil · (\d+) (?:noch )?auf dem alten/.exec(t);
    return m ? [Number(m[1]), Number(m[2])] : null;
  };
  const vorZahl = zahlen(ka5);
  pruefe('die Karte nennt zwei Zahlen', vorZahl !== null, true);

  const tabU = await tabAnmelden(UMLAUF, UMLAUF_PW);
  /* Die Umstellung läuft im Hintergrund; gewartet wird auf ihr Ergebnis in
   * der Datenbank, nicht auf eine feste Zahl von Millisekunden. */
  const uid = php(`$s=db()->prepare("SELECT id FROM users WHERE email=?");`
    + `$s->execute([${JSON.stringify(UMLAUF)}]); echo (string)$s->fetchColumn();`).trim();
  const huelle = () => php(`$s=db()->prepare("SELECT LEFT(pat_wrap_pw,15) FROM users `
    + `WHERE id=?"); $s->execute([${uid}]); echo (string)$s->fetchColumn();`).trim();
  let gewartet = 0;
  while (huelle() !== 'edka2:' + neuKennung + ':' && gewartet < 30000) {
    await tabU.waitForTimeout(500); gewartet += 500;
  }
  const huelleNachher = huelle();
  await tabU.close(); await tabU.context().close();

  await oeffne('/betrieb_server.php');
  await karteAuf('Server-Anteil');
  const nachZahl = zahlen(await text());
  console.log(`  gemessen: ${JSON.stringify(vorZahl)} → ${JSON.stringify(nachZahl)}`
    + `  (Hülle des Kontos: ${huelleNachher}, nach ${gewartet} ms)`);
  pruefe('die Hülle des Kontos trägt jetzt die neue Kennung',
         huelleNachher, 'edka2:' + neuKennung + ':');
  pruefe('eine Zahl ist von alt nach neu gewandert',
         nachZahl && vorZahl
           && nachZahl[0] === vorZahl[0] + 1 && nachZahl[1] === vorZahl[1] - 1, true);

  /* DAS ADMIN-KONTO GEHT DENSELBEN WEG, und zwar echt. Abschnitt 7 entfernt
   * den alten Anteil; danach kommt nur noch herein, wessen Hülle und
   * Anmelde-Hash am neuen hängen. Abschnitt 8 meldet sich als Admin an. */
  const tabA = await tabAnmelden(ADMIN, ADMIN_PW);
  for (let w = 0; adminHuelle() !== 'edka2:' + neuKennung + ':' && w < 30000; w += 500) {
    await tabA.waitForTimeout(500);
  }
  await tabA.close(); await tabA.context().close();
  pruefe('das Admin-Konto steht mit Hülle UND Anmelde-Hash auf dem neuen Anteil',
         [adminHuelle(), adminFeld('password_hash').slice(0, 13)],
         ['edka2:' + neuKennung + ':', 'pf1:' + neuKennung + ':']);

  /* ---- 7. Der alte Anteil geht, sobald niemand mehr auf ihm steht -------- */
  teil('7. „Alten Anteil entfernen" — erst bei null');
  /* Hergestellt, indem Hüllen und Anmelde-Hashes der übrigen Konten die neue
   * Kennung bekommen — nur die Kennung, der Inhalt geht damit nicht auf. Die
   * Zählung liest beide Spalten (`anteil_zaehlung()`): Ein Konto mit neuer
   * Hülle und altem Hash zählt als alt. */
  const huellenSieben = huellenLesen();
  php(`db()->exec("UPDATE users SET pat_wrap_pw = CONCAT('edka2:${neuKennung}:', `
    + `SUBSTRING(pat_wrap_pw, 16)) WHERE pat_wrap_pw LIKE 'edka2:%'");`
    + `db()->exec("UPDATE users SET password_hash = CONCAT('pf1:${neuKennung}:', `
    + `SUBSTRING(password_hash, 14)) WHERE password_hash LIKE 'pf1:%'");`);
  await oeffne('/betrieb_server.php');
  await karteAuf('Server-Anteil');
  const ka6 = await text();
  pruefe('jetzt wird „Alten Anteil entfernen" angeboten',
         /Alten Anteil entfernen/.test(ka6), true);
  await handlung('schluessel_anteil_alt_entfernen', true);
  pruefe('kdf_anteil_alt ist aus config.php entfernt', cfgLesen('kdf_anteil_alt'), null);
  /* Die erfundenen Kennungen zurücknehmen. */
  huellenLegen(huellenSieben);

  /* ---- 8. Der Neuanfang lässt sich nicht versehentlich wiederholen ------- */
  teil('8. Neuanfang — nur aus der Lage „abweichend", und nur einmal');
  const nachRotation = cfgLesen('kdf_anteil');

  /* VORBEREITUNG FÜR 8b, und sie muss VOR dem Neuanfang geschehen: Nur ein
   * Konto, dessen Hülle am JETZIGEN Anteil hängt, ist vom Neuanfang
   * betroffen. Das Admin-Konto steht nach `endpunkt.py` auf `edk2:` — und
   * eine `edk2:`-Hülle hängt an keinem Anteil und merkt vom Neuanfang
   * nichts. Gemessen wird an ihm und nicht am Wegwerfkonto, weil nur von
   * ihm der Wiederherstellungsschlüssel bekannt ist. */
  const rcDa = existsSync(RC_DATEI);
  let ckVorher = null, probe = null, tabV = null;
  const PROBETEXT = 'Probeblock des Betriebslaufs';
  if (rcDa) {
    spawnSync('python3', [WURZEL + '/tools/proben/anteil/huelle_stellen.py',
                          ADMIN, ADMIN_PW, 'edka2'], { encoding: 'utf8' });
    tabV = await tabAnmelden(ADMIN, ADMIN_PW);
    /* EIN ECHTER CHIFFRETEXT, gebaut mit demselben `EdInhalt.schreiben()`, das
     * jeden `pat_blob` baut. Nach dem Reset wird er wieder geöffnet — das ist
     * die Zusage „kein Datenverlust", als Zahl statt als Satz. */
    const v = await tabV.evaluate(async (txt) => {
      const ck = await EdUnlock.ensureContentKey(PAT_WRAP, KDF_SALT, KDF_ITER);
      if (!ck) { return null; }
      return { chiffre: await EdInhalt.schreiben(ck, 'pat', 'betriebslauf', txt, 1) };
    }, PROBETEXT);
    if (v) { ckVorher = await ckAbdruck(tabV); probe = v.chiffre; }
    /* Der Tab bleibt offen: Abschnitt 8b braucht eine Sitzung von VOR dem
     * Neuanfang. */
    pruefe('Vorbereitung 8b: Hülle des Admin-Kontos auf edka2: gestellt',
           adminHuelle().slice(0, 6), 'edka2:');
    pruefe('Vorbereitung 8b: Inhaltsschlüssel und Probeblock geholt',
           ckVorher !== null && probe !== null, true);
  } else {
    console.log(`  NICHT GEMESSEN: ${RC_DATEI} fehlt — ohne den `
      + `Wiederherstellungsschlüssel des Admin-Kontos entfällt Abschnitt 8b.`);
  }

  markeSetzen('kdf_anteil_kennung', 'deadbeef');
  await oeffne('/betrieb_server.php');
  await karteAuf('Server-Anteil');
  await handlung('schluessel_anteil_neuanfang', true);
  const ka7 = await text();
  pruefe('der Neuanfang gelingt', /Ein neuer Server-Anteil ist eingetragen/.test(ka7), true);
  const nachNeu = cfgLesen('kdf_anteil');
  pruefe('config.php trägt einen anderen Wert', nachNeu !== nachRotation, true);
  pruefe('app_state nennt jetzt diesen Wert',
         marke('kdf_anteil_kennung') !== 'deadbeef', true);
  /* Der zweite Versuch — genau das, was ein F5 nach dem Absenden täte. */
  await p.evaluate(async () => {
    const k = document.querySelector('meta[name="csrf"]');
    const daten = new URLSearchParams();
    daten.set('action', 'schluessel_anteil_neuanfang');
    const t = document.querySelector('input[name="csrf"]');
    if (t) { daten.set('csrf', t.value); }
    const r = await fetch('betrieb_server.php', { method: 'POST', body: daten });
    window.__zweiter = await r.text();
  });
  const zweiter = await p.evaluate(() => String(window.__zweiter || ''));
  pruefe('ein zweiter Versuch wird abgewiesen',
         /Ein Neuanfang ist nur nötig/.test(zweiter), true);
  pruefe('und ändert nichts', cfgLesen('kdf_anteil'), nachNeu);

  /* ---- 8b. Nach dem Neuanfang: Meldung, Reset, Daten -------------------- */
  teil('8b. Nach dem Neuanfang — Meldung, Reset über den Wiederherstellungs'
       + 'schlüssel, Daten');
  /* DAS IST DIE ZUSAGE DES GANZEN VORGANGS: „kein Datenverlust — aber ein
   * Vorgang für alle." Sie steht im Handbuch, auf dem Schlüsselblatt und in
   * der Rückfrage vor dem Knopf. Ungemessen wäre sie ein Versprechen.
   *
   * Drei Schritte, und der dritte ist der eigentliche:
   *   1. Die Anmeldung wird abgewiesen und nennt den Server-Anteil — der
   *      Anmelde-Hash hängt am alten (`pf1:`). Wer noch angemeldet IST und
   *      entsperren muss, liest dasselbe im Entsperrdialog. Beide sagen NICHT
   *      „Passwort falsch": Diese Auskunft schickt die NutzerIn auf die
   *      falsche Fährte und die Verwaltung hinterher.
   *   2. Der Reset über den Wiederherstellungsschlüssel gelingt.
   *   3. Der Inhaltsschlüssel danach ist DERSELBE, und ein vorher gebauter
   *      Chiffretext geht wieder auf. Ein Reset, der die Daten verliert,
   *      gelingt auch. */
  if (!rcDa || ckVorher === null) {
    /* NICHT GEMESSEN IST NICHT ERFUELLT. Nur ein `console.log` ließe die
     * Schlusszeile „40 von 40 erfüllt, 0 offen" melden — eine Zahl, die
     * grün aussieht und zehn Erwartungen verschweigt. Der Zähler trägt sie
     * jetzt bis in die Schlusszeile, wie es `umstellungslauf.mjs` tut. */
    nichtGemessen += 12;
    console.log('  übersprungen (siehe Abschnitt 8) — 12 Erwartungen NICHT gemessen');
  } else {
    const ctxN = await browser.newContext({ ignoreHTTPSErrors: istOertlich(BASIS) });
    nebenkontexte.push(ctxN);
    const tabL = await ctxN.newPage();
    await tabL.goto(BASIS + '/login.php', { waitUntil: 'domcontentloaded' });
    await tabL.fill('input[name="email"]', ADMIN);
    await tabL.fill('input[name="password"]', ADMIN_PW);
    await tabL.click('#loginform button[type="submit"]');
    await tabL.waitForSelector('.meldung-fehler', { timeout: 30000 });
    const anm = (await tabL.locator('.meldung-fehler').first().innerText()).replace(/\s+/g, ' ');
    console.log('  Anmeldung: ' + anm.slice(0, 200));
    pruefe('die Anmeldung nennt den fehlenden Server-Anteil', /Server-Anteil/.test(anm), true);
    pruefe('und verweist auf den Wiederherstellungsschlüssel',
           /Wiederherstellungsschlüssel/.test(anm), true);
    pruefe('und sagt NICHT „E-Mail oder Passwort prüfen"',
           /Passwort prüfen|[Pp]asswort .{0,20}(falsch|stimmt nicht)/.test(anm), false);
    await ctxN.close();

    /* Die Sitzung von vor dem Neuanfang, deren Schlüssel abgelaufen ist. */
    const tabN = tabV;
    await tabN.goto(BASIS + '/suche.php', { waitUntil: 'domcontentloaded' });
    await tabN.waitForFunction(
      () => typeof EdCrypto !== 'undefined' && typeof EdUnlock !== 'undefined', { timeout: 60000 });
    await tabN.waitForTimeout(1500);
    await tabN.evaluate(async () => { await EdCrypto.clearSession(); });
    /* DER DIALOG WIRD ABSICHTLICH GERUFEN. Das Admin-Konto hat keine
     * geschützten Angaben — also fragt keine Seite von selbst danach, und
     * ein Lauf, der auf den Dialog wartet, wartet vergebens und nennt es
     * einen Befund (so gelesen im ersten Durchgang).
     * `ensureContentKey()` ist derselbe Aufruf, den jede Seite mit
     * geschützten Angaben macht.
     *
     * UND DIE MELDUNG STEHT ERST NACH DER EINGABE. Der Dialog fragt zuerst
     * nach dem Passwort; erst wenn die Ableitung am fehlenden Anteil
     * scheitert, sagt er, woran. Das ist der Weg einer NutzerIn, und genau
     * der wird hier gegangen — Passwort eintragen, „Entsperren" drücken,
     * lesen, was dasteht. */
    await tabN.evaluate(() => {
      window.__ck = EdUnlock.ensureContentKey(PAT_WRAP, KDF_SALT, KDF_ITER);
    });
    await tabN.waitForSelector('dialog[open] input[type="password"]', { timeout: 30000 });
    await tabN.fill('dialog[open] input[type="password"]', ADMIN_PW);
    await tabN.click('dialog[open] [data-act="yes"]');
    /* 600 000 PBKDF2-Runden; der Dialog sagt so lange „Schlüssel wird
     * abgeleitet …". Gewartet wird auf die FERTIGE Meldung, nicht auf eine
     * Anzahl Millisekunden. */
    await tabN.waitForFunction(() => {
      const m = document.querySelector('dialog[open] [data-msg]');
      return m && !m.hidden && !/abgeleitet/.test(m.textContent);
    }, { timeout: 60000 }).catch(() => {});
    const dlg = await tabN.evaluate(() =>
      (document.querySelector('dialog[open]')?.innerText || '').replace(/\s+/g, ' '));
    console.log('  Dialog: ' + dlg.slice(-180));
    pruefe('der Entsperrdialog nennt den ERNEUERTEN Anteil',
           /Server-Anteil wurde erneuert/.test(dlg), true);
    pruefe('und verweist auf den Wiederherstellungsschlüssel',
           /Wiederherstellungsschlüssel/.test(dlg), true);
    pruefe('und sagt NICHT „Passwort falsch"',
           /[Pp]asswort .{0,20}(falsch|stimmt nicht)/.test(dlg), false);
    await tabN.close(); await tabN.context().close();

    /* Schritt 2 — der Reset. Der Setz-Link entsteht so, wie ihn die
     * Verwaltung erzeugt (`admin_user.php`): eine Zeile in
     * `password_resets`. Gegangen wird der Weg danach IM BROWSER, weil dort
     * Salz, Hülle und Prüfsumme entstehen; ein Skript, das das nachbaut,
     * prüfte den Weg nicht mehr, den eine NutzerIn geht. */
    const jeton = php('echo bin2hex(random_bytes(32));').trim();
    php(`db()->prepare("UPDATE password_resets SET used_at=NOW() `
      + `WHERE user_id=? AND used_at IS NULL")->execute([${adminId}]);`
      + `db()->prepare("INSERT INTO password_resets (user_id, token_hash, expires_at) `
      + `VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))")`
      + `->execute([${adminId}, hash("sha256", ${JSON.stringify(jeton)})]);`);
    const rc = JSON.parse(readFileSync(RC_DATEI, 'utf8')).recovery_code;

    const tabR = await ctx.newPage();
    await tabR.goto(BASIS + '/pw_handling.php?token=' + jeton,
                    { waitUntil: 'domcontentloaded' });
    await tabR.waitForSelector('#rc', { timeout: 30000 });
    await tabR.fill('#rc', rc);
    await tabR.fill('#pw1', NEU_PW);
    await tabR.fill('#pw2', NEU_PW);
    await tabR.click('#pwform button[type="submit"]');
    await tabR.waitForTimeout(8000);
    const seiteNach = (await tabR.evaluate(
      () => document.body.innerText.replace(/\s+/g, ' '))).slice(0, 300);
    await tabR.close();
    const huelleNach = adminHuelle();
    pruefe('die neue Hülle hängt am NEUEN Anteil',
           huelleNach, 'edka2:' + marke('kdf_anteil_kennung') + ':');
    pruefe('pat_key_check ist UNVERÄNDERT',
           adminFeld('pat_key_check'), String(adminVorher.pat_key_check));
    if (huelleNach !== 'edka2:' + marke('kdf_anteil_kennung') + ':') {
      console.log('  Seite nach dem Reset: ' + seiteNach);
    }

    /* Schritt 3 — die Daten. Gemessen wird der Inhaltsschlüssel selbst und
     * ein echter Chiffretext, nicht die Zahl der Zeilen einer Liste: Eine
     * Liste erscheint auch dann, wenn jedes geschützte Feld leer bleibt
     * (`CLAUDE.md` 6 — eine grüne Zahl, die das Falsche misst). */
    const tabD = await tabAnmelden(ADMIN, NEU_PW);
    const nach = await tabD.evaluate(async (c) => {
      const ck = await EdUnlock.ensureContentKey(PAT_WRAP, KDF_SALT, KDF_ITER);
      if (!ck) { return { klar: null }; }
      let klar = null;
      try { klar = (await EdInhalt.lesen(ck, c, 'pat', 'betriebslauf')).text; } catch (e) { klar = 'FEHLER: ' + (e.grund || e.message); }
      return { klar, dialoge: document.querySelectorAll('dialog[open]').length };
    }, probe);
    nach.ck = await ckAbdruck(tabD);
    await tabD.close(); await tabD.context().close();
    pruefe('die Anmeldung mit dem NEUEN Passwort gelingt', nach.ck !== null, true);
    pruefe('kein Entsperrdialog mehr', nach.dialoge, 0);
    pruefe('der Inhaltsschlüssel ist DERSELBE wie vor dem Neuanfang',
           nach.ck, ckVorher);
    pruefe('der vorher gebaute Chiffretext geht wieder auf', nach.klar, PROBETEXT);
    console.log(`  gemessen: Inhaltsschlüssel ${String(ckVorher).slice(0, 16)}… `
      + `vorher und nachher gleich · 1 von 1 Chiffretext geöffnet`);
  }

  teil('9. Keine Fehler aus der Anwendung');
  pruefe('0 Fehler', fehler, []);

} finally {
  copyFileSync(SICHER, CONFIG);
  try { unlinkSync(SICHER); } catch (e) { /* egal */ }
  /* ERST RUHE, DANN DIE DATENBANK. Solange der OPcache die alte config.php
   * ausliefert, baut jede Anmeldung den Hash mit dem Anteil um, der gerade
   * verschwunden ist, und die Anlage setzt die Marke auf dessen Kennung —
   * nach dem Zurücklegen. Das Konto käme danach nicht mehr herein. */
  await browser.close();
  await new Promise(w => setTimeout(w, OPCACHE_RUHE));
  if (markeAnVorher) { markeSetzen('kdf_anteil_kennung', markeAnVorher); } else { markeWeg('kdf_anteil_kennung'); }
  if (markeSkVorher) { markeSetzen('server_key_kennung', markeSkVorher); } else { markeWeg('server_key_kennung'); }
  php(`$w = json_decode(${phpStr(JSON.stringify(
        U_FELDER.map(f => adminVorher[f]).concat([Number(adminId)])))}, true);`
    + `$s=db()->prepare("UPDATE users SET ${U_FELDER.map(f => f + '=?').join(',')} `
    + `WHERE id=?"); $s->execute($w);`);
  huellenLegen(huellenVorher);
  /* Ein misslungenes Zurücklegen zählt mit — sonst endete der Lauf grün und
   * hinterließe eine Anlage, in die niemand mehr hineinkommt. */
  const huellenGleich = JSON.stringify(huellenLesen()) === JSON.stringify(huellenVorher);
  console.log(`Schlüsselhüllen und Anmelde-Hashes zurückgelegt: `
    + (huellenGleich ? `alle ${huellenVorher.length} byte-gleich` : 'ABWEICHUNG'));

  /* NACHGEZÄHLT, NICHT ANGENOMMEN: alle sechs Felder gegen den Stand vom
   * Anfang. Ein halb zurückgelegtes Konto ist schlimmer als ein verstelltes,
   * denn der nächste Lauf bleibt an der Anmeldung stehen und sucht den Grund
   * an der Anwendung. */
  const abweichend = U_FELDER.filter(f => adminFeld(f) !== String(adminVorher[f] ?? ''));
  console.log(`Konto ${ADMIN} zurückgelegt: `
    + (abweichend.length === 0
       ? `alle ${U_FELDER.length} Felder gleich`
       : `ABWEICHUNG in ${JSON.stringify(abweichend)}`));
  const gleich = readFileSync(CONFIG).equals(cfgVorher);
  offen += [!huellenGleich, abweichend.length > 0, !gleich].filter(Boolean).length;
  console.log(`\nconfig.php zurückgelegt: ${gleich ? 'byte-gleich' : 'ABWEICHUNG'}`);
  console.log(`app_state zurückgestellt auf: ${markeAnVorher || '(nicht gesetzt)'}`);
  /* Zuletzt, wenn Hüllen und `config.php` wieder zusammenpassen: Gelöscht
   * wird über die Verwaltung, also mit einer Anmeldung. Kein Wurf — er verdeckte den Fehler,
   * der den Lauf beendet hat. */
  try { pruefkonto('loeschen'); console.log(`Wegwerfkonto ${UMLAUF} gelöscht`); }
  catch (e) { offen++; console.log('FEHL ' + e.message); }
}

console.log(`\nErgebnis (${motor}): ${ok} von ${ok + offen} erfüllt, ${offen} offen`
  + (nichtGemessen ? `, ${nichtGemessen} NICHT gemessen (Grund oben).` : '.'));
process.exit(offen === 0 ? 0 : 1);
