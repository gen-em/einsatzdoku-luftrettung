/* Mengenbremse des Demo-Kontos.
 *
 * Sie zählt GELUNGENE Anmeldungen, nicht Fehlversuche. Geprüft wird deshalb
 * nicht, wie oft ein falsches Passwort durchgeht, sondern wie oft ein
 * richtiges — und ab wann nicht mehr.
 *
 * Die Gegenprobe gehört dazu: Ein anderes Konto darf von der Sperre NICHT
 * betroffen sein. Ohne sie hieße „gesperrt" nur „irgendetwas ist kaputt".
 */
/* Der Code-Schritt des Zweitfaktors steht EINMAL, in motor.mjs. */
import { codeSchritt, motorWahl, starten, istOertlich } from '../../motor.mjs';
import { DEMO_PASSWORT } from '../demo-zugang.mjs';

const MODUL = process.env.PLAYWRIGHT_MODUL
  || '/opt/node22/lib/node_modules/playwright/index.mjs';
const PW = (m => m.default ?? m)(await import(MODUL.startsWith('/') ? 'file://' + MODUL : MODUL));
/* Die Engine wählt der Läufer (MOTOR=… oder --motor). */
const MOTOR = motorWahl(process.argv);
const basis = process.argv[2] || 'https://127.0.0.1:8443';
const grenze = parseInt(process.argv[3] || '20', 10);

const browser = await starten(PW, MOTOR);
const kontext = await browser.newContext({ ignoreHTTPSErrors: istOertlich(basis) });
const seite = await kontext.newPage();
const befunde = [];

async function versuch(mail, pw) {
  await seite.goto(`${basis}/logout.php`, { waitUntil: 'domcontentloaded' }).catch(() => {});
  await seite.goto(`${basis}/login.php`, { waitUntil: 'domcontentloaded' });
  await seite.fill('input[name="email"]', mail);
  await seite.fill('input[name="password"]', pw);
  await Promise.all([
    seite.waitForNavigation({ waitUntil: 'domcontentloaded', timeout: 90000 }).catch(() => {}),
    seite.click('#loginform button[type="submit"]'),
  ]);
  /* DER ZWEITFAKTOR. Die Gegenprobe meldet sich als
   * BetreiberIn an, und die hat einen: Ohne diesen Schritt stünde sie nach
   * dem Passwort im Code-Schritt unter `login.php`, und der Lauf meldete
   * „Die Demo-Sperre trifft auch ein anderes Konto" — einen Befund, der
   * keiner ist. Das Demo-Konto kostet `codeSchritt()` nichts: Ohne
   * `#codeform` bleibt es bei einem Blick auf die Adresse. */
  const zf = await codeSchritt(seite);
  const drin = zf.ok && !seite.url().includes('login.php');
  const text = drin ? '' : (zf.meldung
    || (await seite.locator('body').innerText()).replace(/\s+/g, ' '));
  return { drin, text };
}

let ersteSperre = null;
for (let i = 1; i <= grenze + 3; i++) {
  const r = await versuch('demo@gen-em.org', DEMO_PASSWORT);
  if (!r.drin && ersteSperre === null) {
    ersteSperre = i;
    console.log(`  Anmeldung ${i}: abgewiesen — ${r.text.slice(0, 120)}`);
    if (!/sehr häufig genutzt/i.test(r.text)) {
      befunde.push(`Abweisung nennt nicht die Menge als Grund: ${r.text.slice(0, 120)}`);
    }
    break;
  }
  if (i % 5 === 0) console.log(`  Anmeldung ${i}: gelungen`);
}
console.log(`\nErste Abweisung bei Anmeldung: ${ersteSperre ?? 'keine'} (Grenze ${grenze})`);
if (ersteSperre === null) { befunde.push(`Bremse griff bis ${grenze + 3} nicht`); }
else if (ersteSperre !== grenze + 1) {
  befunde.push(`Bremse griff bei ${ersteSperre}, erwartet ${grenze + 1}`);
}

// Gegenprobe: ein anderes Konto bleibt unberührt.
const andere = await versuch('admin@example.invalid', 'pruefstandzugang2026');
/* Mit Grund, seit es den Zweitfaktor gibt: Ein Code-Schritt oder
 * Einrichtungstor, das scheitert, ist etwas anderes als die Demo-Sperre —
 * der Befund darunter nennt nur die eine Deutung. */
console.log(`Gegenprobe admin@example.invalid: ${andere.drin ? 'kommt herein'
  : 'ABGEWIESEN — ' + andere.text.slice(0, 160)}`);
if (!andere.drin) { befunde.push('Die Demo-Sperre trifft auch ein anderes Konto'); }

console.log(befunde.length ? `\nBEFUNDE (${befunde.length})\n  ` + befunde.join('\n  ')
                           : '\nKeine Befunde.');
await browser.close();
process.exit(befunde.length === 0 ? 0 : 1);
