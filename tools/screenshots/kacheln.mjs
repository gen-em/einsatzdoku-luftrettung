/* Kartenkacheln aus einer örtlichen Ablage.
 *
 * Der Browser der Arbeitsumgebung erreicht die Kachelserver nicht selbst,
 * Nodes fetch schon. Eine Playwright-Route fängt den Abruf ab und antwortet
 * aus `kacheln/` neben dieser Datei; fehlt eine Kachel dort, holt Node sie
 * einmal und legt sie ab. So zeigen zwei Läufe dieselbe Karte, auch wenn der
 * Anbieter dazwischen neu zeichnet, und der Kachelserver wird je Kachel
 * einmal gefragt. Die Ablage steht in `.gitignore`: Kartenbilder Dritter
 * gehören nicht ins Repositorium. Wer sie löscht, holt den heutigen Stand.
 *
 * Abgelegt wird nur eine Antwort 200; alles andere geht durch und bleibt
 * ein Befund des Laufs. */
import { createHash } from 'node:crypto';
import { existsSync, mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const ABLAGE = join(dirname(fileURLToPath(import.meta.url)), 'kacheln');
const MUSTER = [
  'https://tile.openstreetmap.org/**',
  'https://*.tile.openstreetmap.org/**',
];
const lager = new Map();
export const kachelZahl = { ablage: 0, geholt: 0 };

async function antwort(route) {
  const url = route.request().url();
  try {
    if (!lager.has(url)) {
      const datei = join(ABLAGE, createHash('sha256').update(url).digest('hex').slice(0, 32) + '.png');
      if (existsSync(datei)) {
        kachelZahl.ablage++;
        lager.set(url, { status: 200, ct: 'image/png', body: readFileSync(datei) });
      } else {
        const a = await fetch(url, { headers: { 'User-Agent': 'nadoku-pruefwerkzeug/1.0' } });
        const k = { status: a.status, ct: a.headers.get('content-type') || 'image/png',
                    body: Buffer.from(await a.arrayBuffer()) };
        kachelZahl.geholt++;
        lager.set(url, k);
        if (a.status === 200) {
          mkdirSync(ABLAGE, { recursive: true });
          writeFileSync(datei, k.body);
        }
      }
    }
    const k = lager.get(url);
    await route.fulfill({ status: k.status, contentType: k.ct, body: k.body });
  } catch {
    await route.abort('failed').catch(() => {});
  }
}

export async function kachelnAusAblage(kontext) {
  for (const m of MUSTER) { await kontext.route(m, antwort); }
}
