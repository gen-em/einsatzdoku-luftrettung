/* Das Passwort des Demo-Kontos — gelesen, nicht abgeschrieben.
 *
 * Es steht einmal, in `server/demo_lib.php` (`DEMO_PASSWORT`). Bis Web 27
 * stand es in rund dreißig Prüfmitteln als Vorgabe; der Wechsel in GV-02 hätte
 * jede vergessene Stelle als „Anmeldung gescheitert" gemeldet. Die Prüfmittel
 * nehmen es auch als Passwort ihrer eigenen Backups.
 * Die Geschwister: `demo_zugang.py`; in der Shell dieselbe `sed`-Zeile wie in
 * `einspielen/lokal_einrichten.sh`. */
import { readFileSync } from 'node:fs';

const quelle = new URL('../../server/demo_lib.php', import.meta.url);
const treffer = /^const DEMO_PASSWORT = '([^']+)';/m.exec(readFileSync(quelle, 'utf8'));
if (!treffer) { throw new Error('`DEMO_PASSWORT` steht nicht in server/demo_lib.php.'); }

export const DEMO_PASSWORT = treffer[1];
