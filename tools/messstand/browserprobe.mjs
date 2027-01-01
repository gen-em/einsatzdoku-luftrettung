/* Browserprobe des Messstands — misst die Zielzahlen und die
 * Gerätebudgets.
 *
 * WOFUER. Ein Zielwert wie „Suche erste Anzeige ≤ 5 s auf dem Referenzgerät"
 * ist wertlos, solange ihn niemand nachmisst — und „fühlt sich schnell an" ist
 * keine Zahl. Diese Probe fährt die vier Wege, um die es bei grossen Bestaenden geht, unter
 * gedrosselter CPU und schreibt zu jedem eine Zahl.
 *
 * DAS REFERENZGERAET ist ein fünf Jahre altes Handy. Nachgestellt wird es
 * durch `Emulation.setCPUThrottlingRate` mit Faktor 6. Das ist eine Näherung
 * und keine Messung an echter Hardware — es drosselt die Rechenzeit, nicht den
 * Speicher, nicht die GPU und nicht die Leitung. Wo das Ergebnis knapp ist,
 * gehört es an einem echten Gerät nachgeprüft; das steht auch so im
 * Prüfdokument.
 *
 * WAS GEMESSEN WIRD, und warum genau das:
 *
 *   Zeit          Suche bis zur ersten Trefferanzeige, Tagesansicht,
 *                 Backup erstellen — die drei Wege mit Zielzahl.
 *   JSON-Größe    Die größte Zeichenkette, die durch JSON.parse oder
 *                 JSON.stringify läuft. Das Budget setzt hier 10 MB. Diese Zahl ist
 *                 der eigentliche Grund, aus dem der heutige Backup-Weg
 *                 bricht — sie wird deshalb direkt an der Quelle
 *                 abgegriffen und nicht aus der Übertragungsgröße geschätzt.
 *   Halde         JSHeapUsedSize aus dem Protokoll der Entwicklerwerkzeuge,
 *                 Spitze über den ganzen Schritt. Das Budget setzt 100 MB.
 *   PBKDF2        Wie oft `deriveBits` gerufen wurde. Das Budget lässt EINE Ableitung
 *                 je Vorgang zu; jede weitere kostet auf dem Referenzgerät
 *                 eine halbe bis eine Sekunde.
 *   Übertragung   Antwortbytes je Schritt und die größte POST-Nutzlast.
 *
 * Aufruf:
 *   node browserprobe.mjs [basis] [ausgabe.json] [drossel]
 *
 * Umgebung: MESSSTAND_KONTO, MESSSTAND_PASSWORT, MESSSTAND_BACKUP_PASSWORT
 */
import { writeFileSync, statSync, mkdirSync } from 'node:fs';
import { cpus, totalmem } from 'node:os';
import { DEMO_PASSWORT } from '../referenzdatensatz/demo-zugang.mjs';

const MODUL = process.env.PLAYWRIGHT_MODUL
  || '/opt/node22/lib/node_modules/playwright/index.mjs';
const { chromium } = await import(MODUL.startsWith('/') ? 'file://' + MODUL : MODUL);

const basis   = process.argv[2] || 'https://127.0.0.1:8443';
const ausgabe = process.argv[3] || '/tmp/messstand/browserprobe.json';
const drossel = Number(process.argv[4] || 6);
const konto   = process.env.MESSSTAND_KONTO || 'messstand@example.invalid';
const kontoPw = process.env.MESSSTAND_PASSWORT || 'messstandpruefung2026';
const bpw     = process.env.MESSSTAND_BACKUP_PASSWORT || DEMO_PASSWORT;
/* NUR EINZELNE SCHRITTE (Anlass: Nr. 569). `MESSSTAND_NUR` nennt Teile von
 * Schrittnamen, mit Komma getrennt („Backup,GPX"); alles andere wird
 * AUSGELASSEN UND SO GENANNT — in der Ausgabe und im Protokoll (`nur`,
 * `ausgelassen` je Schritt). Ein solcher Lauf ist kein Messprotokoll des
 * Bestands, sondern ein Vorher-nachher an einem Weg. Die Anmeldung läuft
 * immer. `MESSSTAND_PROFIL` nennt ein Verzeichnis: Je gemessenem Schritt
 * schreibt der Lauf dort ein CPU-Profil (`.cpuprofile`, für die
 * Entwicklerwerkzeuge) und nennt die Funktionen mit der meisten Eigenzeit —
 * „wo liegt die Zeit" statt „wie lange dauert es". Das Profil selbst
 * kostet Zeit; eine Dauer aus einem Profil-Lauf ist keine Vergleichszahl. */
const nur = (process.env.MESSSTAND_NUR || '').split(',').map(t => t.trim()).filter(Boolean);
const profilOrdner = process.env.MESSSTAND_PROFIL || '';
const gewaehlt = name => !nur.length || name === 'Anmelden' || nur.some(t => name.includes(t));

const lokal = /^https:\/\/(127\.0\.0\.1|localhost)(:|\/)/.test(basis);
const browser = await chromium.launch();
const kontext = await browser.newContext({ ignoreHTTPSErrors: lokal, acceptDownloads: true });
/* DER WARTUNGSLAUF BLEIBT AUS: Er packt und dünnt im
   Browser aus, sobald eine Seite ihn anstößt (Startseite, Reiter Backup),
   und das Ausdünnen ändert die Punkte — mitten in einem Vergleich wäre das
   eine Abweichung, die keine ist. Die Antwort sagt „nichts fällig" — ein
     Abbruch schriebe einen Fehler in die Konsole. Gemessen wird er in seiner
     eigenen Probe. */
await kontext.route('**/api/wartungslauf.php', (r) => r.fulfill({ status: 200,
    contentType: 'application/json', body: '{"ok":true,"spuren":[],"aufzeichnungen":0,"diensttage":0}' }));

/* Die Zähler im Browser aufsetzen, BEVOR die erste Seite lädt.
 *
 * `addInitScript` läuft in jedem Dokument vor dem Seitenskript. Damit werden
 * auch die Aufrufe erfasst, die beim Laden passieren — und genau die sind
 * interessant, weil dort das Entsperren liegt. */
await kontext.addInitScript(() => {
  const z = { pbkdf2: 0, jsonMax: 0, jsonParse: 0, jsonStringify: 0, ersteZeile: null, lang: [],
              dokument: Math.random(), zustand: [] };
  window.__messstand = z;

  /* DIE ZUSTANDSZEILE DES EXPORTS MIT ZEITSTEMPEL: Jeder neue Text
   * unter dem Exportknopf ist ein Abschnitt („Daten werden geladen…",
   * „Tracks 25 / 8174", „Archiv wird … gepackt…"). Daraus zerlegt der
   * GPX-Schritt seine Dauer. */
  new MutationObserver(function () {
    const e = document.getElementById('exp_state');
    if (!e) { return; }
    const t = e.textContent.trim();
    const l = z.zustand[z.zustand.length - 1];
    if (!l || l[1] !== t) { z.zustand.push([performance.now(), t]); }
  }).observe(document, { childList: true, subtree: true, characterData: true });

  /* DIE LANGAUFGABEN DER SEITE: Beginn und Ende jeder Aufgabe über
   * 50 ms. Aus ihnen liest der Zeitraumschritt, wann der Hauptfaden zur
   * Ruhe kommt — die zweite Zahl neben „sichtbar". */
  try {
    new PerformanceObserver(function (liste) {
      for (const e of liste.getEntries()) { z.lang.push([e.startTime, e.startTime + e.duration]); }
    }).observe({ type: 'longtask', buffered: true });
  } catch (e) { /* ohne Langaufgaben bleibt `fertig_s` leer — gesagt, nicht geraten */ }

  /* DIE ERSTE TABELLENZEILE, VON DER SEITE SELBST GEMESSEN. Die
   * Dauer unten ist die Zeit, bis Playwright die Zeile SIEHT — und das kann
   * es erst, wenn der gedrosselte Hauptfaden frei wird. Solange er
   * entschluesselt und das Layout rechnet, steht die Zeile schon da. Am
   * 27.09.2026 gemessen: Zeile im DOM nach 1,9 s, Dauer 9,2 s. Beides ist
   * eine Auskunft („wann sieht man etwas", „wann ist die Seite fertig"),
   * und keine ersetzt die andere. */
  new MutationObserver(function (_, beobachter) {
    const tb = document.getElementById('rangebody');
    if (tb && tb.firstElementChild) {
      z.ersteZeile = performance.now();
      beobachter.disconnect();
    }
  }).observe(document, { childList: true, subtree: true });

  /* GESCHUETZT LESBAR (Anlass: Nr. 381). Suche und Zeitraum zeigen ihre
   * Zeilen, BEVOR sie entschluesseln, und zeichnen die Tabelle danach neu.
   * „Sichtbar" sagt deshalb nicht, wann Diagnose und Ort zu lesen sind.
   * Das sagt der erste Neuaufbau der Tabelle nach dem ersten `decrypt`:
   * `lesbar`, in ms ab Navigationsbeginn. */
  z.decryptVon = null; z.lesbar = null;
  new MutationObserver(function () {
    const tb = document.querySelector('#suchtable tbody, #rangebody');
    if (tb && !tb.__messstand) {
      tb.__messstand = true;
      new MutationObserver(function () {
        if (z.lesbar === null && z.decryptVon !== null) { z.lesbar = performance.now(); }
      }).observe(tb, { childList: true });
    }
  }).observe(document, { childList: true, subtree: true });

  /* DIE KRYPTO-ZEIT: jeder Aufruf von decrypt, encrypt, deriveBits,
   * deriveKey und importKey mit Beginn und Ende. Die Aufrufe laufen
   * nebeneinander; gemeldet wird deshalb die Spanne vom ersten Beginn bis
   * zum letzten Ende und die Zahl, nicht eine Summe. */
  /* JE ART (Anlass: Nr. 569): `art` zählt dieselben Aufrufe nach Verfahren
   * getrennt („importKey ECDH", „deriveBits HKDF") — die Summe ist `n`.
   * `sonst` zählt, was `n` nie gezählt hat (digest, sign, verify,
   * generateKey, exportKey); `n` behält damit seine Bedeutung, und die
   * Zahlen älterer Protokolle bleiben vergleichbar. */
  z.krypto = { n: 0, von: null, bis: null, art: {}, sonst: {} };
  const verfahren = (name, args) => {
    const a = name === 'importKey' ? args[2] : args[0];
    return name + ' ' + ((a && a.name) || a || '?');
  };
  for (const name of ['digest', 'sign', 'verify', 'generateKey', 'exportKey']) {
    const echt = crypto.subtle[name].bind(crypto.subtle);
    crypto.subtle[name] = function (...args) {
      const k = name === 'exportKey' ? name : verfahren(name, args);
      z.krypto.sonst[k] = (z.krypto.sonst[k] || 0) + 1;
      return echt(...args);
    };
  }
  for (const name of ['decrypt', 'encrypt', 'deriveBits', 'deriveKey', 'importKey']) {
    const echt = crypto.subtle[name].bind(crypto.subtle);
    crypto.subtle[name] = function (...args) {
      const t = performance.now();
      z.krypto.n++;
      const k = verfahren(name, args);
      z.krypto.art[k] = (z.krypto.art[k] || 0) + 1;
      if (name === 'decrypt' && z.decryptVon === null) { z.decryptVon = t; }
      if (z.krypto.von === null) { z.krypto.von = t; }
      const fertig = () => { z.krypto.bis = Math.max(z.krypto.bis || 0, performance.now()); };
      return echt(...args).then((r) => { fertig(); return r; }, (e) => { fertig(); throw e; });
    };
  }

  const echtDerive = crypto.subtle.deriveBits.bind(crypto.subtle);
  crypto.subtle.deriveBits = function (alg, ...rest) {
    if (alg && (alg.name === 'PBKDF2' || alg === 'PBKDF2')) { z.pbkdf2++; }
    return echtDerive(alg, ...rest);
  };

  const echtParse = JSON.parse;
  JSON.parse = function (text, ...rest) {
    if (typeof text === 'string' && text.length > z.jsonMax) { z.jsonMax = text.length; }
    z.jsonParse++;
    return echtParse(text, ...rest);
  };
  const echtStringify = JSON.stringify;
  JSON.stringify = function (...args) {
    const s = echtStringify(...args);
    if (typeof s === 'string' && s.length > z.jsonMax) { z.jsonMax = s.length; }
    z.jsonStringify++;
    return s;
  };
});

/* KARTENKACHELN AUSSPERREN — und zwar ausdrücklich, nicht nebenbei.
 *
 * Der erste Lauf maß für die Startseite 25,6 s und für die Tagesansicht
 * 30,7 s. Beides war falsch: `waitUntil: 'load'` wartet auf JEDE Ressource,
 * und in dieser Umgebung laufen die Anfragen an tile.openstreetmap.org in
 * einen Zeitablauf (ERR_CONNECTION_RESET). Dieselbe Seite ist mit
 * `domcontentloaded` in 0,8 s da. Gemessen worden war die Netzsperre des
 * Containers, nicht die Anwendung.
 *
 * Deshalb zwei Änderungen: Die Kacheln werden hier hart abgewiesen — damit
 * hängt die Messung nicht mehr davon ab, ob und wie schnell ein fremder
 * Server antwortet —, und gewartet wird unten auf den INHALT, nicht auf das
 * Ladeereignis.
 *
 * WAS DAMIT NICHT GEMESSEN WIRD: das Zeichnen der Kartenkacheln. Das ist
 * richtig so — an der Karte aendert sich hier nichts, und die Kachelzeit hängt an
 * einer fremden Quelle. Im Prüfdokument steht es als Grenze des
 * Prüfmittels. */
await kontext.route(/(^https?:\/\/[a-z]?\.?tile\.|opentopomap|arcgisonline|basemap\.at)/i,
                    r => r.abort());

const seite = await kontext.newPage();
const cdp = await kontext.newCDPSession(seite);
await cdp.send('Performance.enable');
await cdp.send('Emulation.setCPUThrottlingRate', { rate: drossel });

/* „Failed to load resource" gehört NICHT in die Konsolenfehler.
 *
 * Die Meldung nennt die Adresse nicht — sie lautet nur
 * „Failed to load resource: net::ERR_FAILED" —, und damit ist sie als
 * Konsolenfehler wertlos: Sie stand hier zunächst 20-mal (die blockierten
 * Kacheln), dann 60-mal (dieselben Kacheln, jetzt von uns abgewiesen), ohne
 * dass ein einziger davon die Anwendung betraf. Ein Zähler, der bei jeder
 * Netzsperre hochgeht, misst das Netz und nicht den Code.
 *
 * Gescheiterte Anfragen stehen deshalb getrennt und MIT ADRESSE unter
 * `gescheiterte_anfragen`; hier bleiben die Fehler, die das Skript der Seite
 * selbst erzeugt. Genau die sind gemeint. */
const RESSOURCENFEHLER = /^Failed to load resource/i;
const konsole = [];
seite.on('console', m => {
  if (m.type() === 'error' && !RESSOURCENFEHLER.test(m.text())) { konsole.push(m.text()); }
});
seite.on('pageerror', e => konsole.push('pageerror: ' + e.message));

let antwortBytes = 0, postGroesste = 0;
seite.on('response', async r => {
  const l = Number(r.headers()['content-length'] || 0);
  if (l) { antwortBytes += l; }
});
seite.on('request', r => {
  const d = r.postData();
  if (d && d.length > postGroesste) { postGroesste = d.length; }
});
/* Gescheiterte Anfragen MIT ADRESSE festhalten. Die Konsolenmeldung dazu
 * lautet nur „Failed to load resource: net::ERR_CONNECTION_RESET" — ohne
 * Adresse, und damit rutschte sie am Kachelfilter vorbei und stand zwanzigmal
 * als Konsolenfehler im Protokoll. */
const gescheitert = [];
seite.on('requestfailed', r => {
  gescheitert.push(`${r.failure()?.errorText || '?'} ${r.url().slice(0, 120)}`);
});

async function halde() {
  const { metrics } = await cdp.send('Performance.getMetrics');
  const m = Object.fromEntries(metrics.map(x => [x.name, x.value]));
  return Math.round((m.JSHeapUsedSize || 0) / 1024 / 1024);
}

async function zaehler() {
  return await seite.evaluate(() => ({ ...window.__messstand })).catch(() => null);
}

/* Ein Schritt misst sich selbst: Zeit, Haldenspitze, Zähler, Übertragung.
 * Die Haldenspitze wird während des Schritts abgetastet — ein Wert nur am
 * Ende verpasst genau die Spitze, um die es geht. */
async function messen(name, tun) {
  if (!gewaehlt(name)) {
    console.log(`  ${name}: AUSGELASSEN (MESSSTAND_NUR=${nur.join(',')})`);
    return { schritt: name, ausgelassen: true, dauer_s: null, halde_spitze_mb: 0, fehler: null };
  }
  antwortBytes = 0; postGroesste = 0;
  const vorher = await zaehler();
  let spitze = await halde();
  const wecker = setInterval(async () => {
    try { const h = await halde(); if (h > spitze) spitze = h; } catch { /* Seite beschäftigt */ }
  }, 500);
  if (profilOrdner) {
    await cdp.send('Profiler.enable');
    await cdp.send('Profiler.setSamplingInterval', { interval: 1000 });
    await cdp.send('Profiler.start');
  }
  const t0 = Date.now();
  let ergebnis = null, fehler = null;
  try { ergebnis = await tun(); } catch (e) { fehler = String(e.message || e).slice(0, 300); }
  const dauer = (Date.now() - t0) / 1000;
  clearInterval(wecker);
  let profil = null;
  if (profilOrdner) {
    try { profil = profilAuswerten(name, (await cdp.send('Profiler.stop')).profile); }
    catch (e) { profil = { fehler: String(e.message || e).slice(0, 200) }; }
  }
  const nachher = await zaehler();
  const messung = {
    schritt: name,
    dauer_s: Math.round(dauer * 100) / 100,
    halde_spitze_mb: Math.max(spitze, await halde()),
    /* Die Zaehler leben je DOKUMENT: Navigiert der Schritt,
     * beginnt die neue Seite bei null, und „nachher − vorher" kam als -1
     * heraus. Hat das Dokument gewechselt, zaehlt allein die neue Seite. */
    pbkdf2: !nachher ? null
      : (vorher && vorher.dokument === nachher.dokument ? nachher.pbkdf2 - vorher.pbkdf2 : nachher.pbkdf2),
    json_groesste_mb: nachher ? Math.round(nachher.jsonMax / 1024 / 1024 * 100) / 100 : null,
    antwort_mb: Math.round(antwortBytes / 1024 / 1024 * 100) / 100,
    post_groesste_mb: Math.round(postGroesste / 1024 / 1024 * 100) / 100,
    fehler,
  };
  if (ergebnis && typeof ergebnis === 'object') { Object.assign(messung, ergebnis); }
  if (profil) { messung.profil = profil; }
  /* DIE ZERLEGUNG: Zeitmarken der zuletzt geladenen Seite, in ms ab
   * ihrem Navigationsbeginn. Wofür: „sichtbar“ ist eine Zahl; wo sie
   * entsteht — Server, Skripte, api/, Entschlüsseln, belegter Hauptfaden —,
   * sagt erst diese Zeile. Gilt für die letzte Navigation des Schritts. */
  messung.zerlegung = await seite.evaluate(() => {
    const r = (x) => (x == null ? null : Math.round(x));
    const nav = performance.getEntriesByType('navigation')[0] || {};
    const res = performance.getEntriesByType('resource');
    const api = res.filter((e) => e.name.includes('/api/'));
    const skripte = res.filter((e) => e.initiatorType === 'script');
    const z = window.__messstand || {};
    const lang = (z.lang || []);
    return {
      server_ms: r(nav.responseStart), html_ms: r(nav.responseEnd),
      /* DIE ERSTE ANTWORT ZERLEGT (Anlass: Nr. 382): bis zum Ende einer
       * Weiterleitung (beim Anmelden das POST samt 302), bis die Anfrage
       * hinausgeht (dazwischen wartet der Browser auf die Vorseite), und
       * was der Server allein braucht. „Server" allein vermischt die drei,
       * und ein Einzellauf mit wartender Vorseite sieht dann aus wie ein
       * langsamer Server. */
      umleitung_ms: nav.redirectCount ? r(nav.redirectEnd) : 0,
      anfrage_ms: r(nav.requestStart),
      server_allein_ms: nav.requestStart ? r(nav.responseStart - nav.requestStart) : null,
      lesbar_ms: r(z.lesbar),
      dom_ms: r(nav.domContentLoadedEventEnd),
      skripte: skripte.length, skripte_ende_ms: r(Math.max(0, ...skripte.map((e) => e.responseEnd))),
      api: api.length, api_ms: r(api.reduce((a, e) => a + e.duration, 0)),
      api_ende_ms: r(Math.max(0, ...api.map((e) => e.responseEnd))),
      api_kb: Math.round(api.reduce((a, e) => a + (e.encodedBodySize || 0), 0) / 1024),
      krypto_n: z.krypto ? z.krypto.n : null,
      krypto_art: z.krypto ? z.krypto.art : null, krypto_sonst: z.krypto ? z.krypto.sonst : null,
      krypto_von_ms: r(z.krypto && z.krypto.von), krypto_bis_ms: r(z.krypto && z.krypto.bis),
      lang_n: lang.length, lang_ms: r(lang.reduce((a, l) => a + (l[1] - l[0]), 0)),
    };
  }).catch(() => null);
  console.log(`  ${name}: ${messung.dauer_s} s · Halde ${messung.halde_spitze_mb} MB`
    + ` · JSON ${messung.json_groesste_mb} MB · PBKDF2 ${messung.pbkdf2}`
    + (fehler ? ` · FEHLER ${fehler}` : ''));
  const zl = messung.zerlegung;
  if (zl) {
    console.log(`    Zerlegung: Server ${zl.server_ms} (Weiterleitung ${zl.umleitung_ms}, Anfrage ab ${zl.anfrage_ms}, allein ${zl.server_allein_ms})`
      + ` · HTML ${zl.html_ms} · DOM ${zl.dom_ms} ms` + (zl.lesbar_ms != null ? ` · lesbar ${zl.lesbar_ms}` : '')
      + ` · ${zl.skripte} Skripte bis ${zl.skripte_ende_ms} · ${zl.api} api/ (${zl.api_kb} kB) bis ${zl.api_ende_ms}`
      + ` · Krypto ${zl.krypto_n}× ${zl.krypto_von_ms}–${zl.krypto_bis_ms} · Hauptfaden ${zl.lang_n} Aufgaben ${zl.lang_ms} ms`);
    const arten = (o) => Object.entries(o || {}).sort((a, b) => b[1] - a[1]).map(([k, v]) => `${k} ${v}`).join(' · ');
    if (zl.krypto_n > 1000) {
      console.log(`    Krypto je Art: ${arten(zl.krypto_art)}`);
      console.log(`    nicht in der Zahl: ${arten(zl.krypto_sonst)}`);
    }
  }
  if (messung.profil && messung.profil.oben) {
    console.log(`    Profil ${messung.profil.datei} — Eigenzeit (gedrosselt), ${messung.profil.gesamt_s} s gesamt:`);
    for (const [wer, sek] of messung.profil.oben) { console.log(`      ${String(sek).padStart(7)} s  ${wer}`); }
  }
  return messung;
}

/* EIN CPU-PROFIL ZU ZAHLEN (Anlass: Nr. 569): Eigenzeit je Funktion aus den
 * Stichproben, die fünfzehn größten. „(program)" und „(idle)" sind der
 * Browser selbst bzw. Warten — bei einem Weg voller `crypto.subtle` ist
 * „(program)" die Arbeit hinter den Versprechen. */
function profilAuswerten(name, profil) {
  mkdirSync(profilOrdner, { recursive: true });
  const datei = `${profilOrdner}/${name.replace(/[^A-Za-z0-9]+/g, '_').slice(0, 60)}.cpuprofile`;
  writeFileSync(datei, JSON.stringify(profil));
  const nach = new Map(profil.nodes.map(n => [n.id, n]));
  const zeit = new Map();
  profil.samples.forEach((id, i) => {
    const f = nach.get(id).callFrame;
    const wer = `${f.functionName || '(anonym)'} ${f.url ? f.url.replace(/^.*\//, '').replace(/\?.*$/, '') + ':' + (f.lineNumber + 1) : ''}`.trim();
    zeit.set(wer, (zeit.get(wer) || 0) + (profil.timeDeltas[i] || 0));
  });
  const sek = (us) => Math.round(us / 1e4) / 100;
  return { datei, gesamt_s: sek(profil.endTime - profil.startTime),
           oben: [...zeit.entries()].sort((a, b) => b[1] - a[1]).slice(0, 15).map(([w, us]) => [w, sek(us)]) };
}

/* ENTSPERREN, OHNE DIE MESSUNG ZU VERFAELSCHEN.
 *
 * DIESE FUNKTION HAT VIER MESSWERTE VERDORBEN, und zwar lautlos. Sie wartete
 * VIER SEKUNDEN auf einen Entsperr-Dialog. Ist die Sitzung bereits entsperrt
 * — der Regelfall, wenn die Anmeldung unmittelbar davor lag —, kommt der
 * Dialog nie, und die vier Sekunden liefen JEDES MAL vollstaendig ab. Sie
 * standen mitten im gemessenen Abschnitt.
 *
 * Die erste Ausgangsmessung nannte „Suche 4,53 s" und „Tagesansicht 4,81 s".
 * Beide liegen dicht ueber vier Sekunden, und das ist kein Zufall: Gemessen
 * wurde `max(4 s Wartezeit, tatsaechliche Dauer)`. Nachgemessen mit dieser
 * Fassung liegt die Suche bei 3,77 s — der wahre Wert lag die ganze Zeit
 * UNTER dem, was das Protokoll auswies, und niemand konnte es sehen.
 *
 * DIE LEHRE steht in CLAUDE.md, Abschnitt 6, und gilt hier gegen das
 * Pruefmittel selbst: Eine Zahl ist erst dann ein Beleg, wenn sie benennt,
 * was sie gemessen hat. Ein Zeitlimit im gemessenen Abschnitt misst sich
 * selbst.
 *
 * JETZT: Der Dialog wird gegen die ABSCHLUSSBEDINGUNG des Schritts gerennt.
 * Kommt er zuerst, wird entsperrt; ist der Schritt zuerst fertig, war kein
 * Entsperren noetig und es wurde keine Sekunde dafuer verbraucht.
 *
 * @param {Promise} fertig  die Bedingung, auf die der Schritt ohnehin wartet
 * @returns {Promise<boolean>} ob entsperrt wurde
 */
async function entsperren(fertig) {
  const d = seite.locator('dialog.dialog:has-text("entsperren")');
  const sichtbar = d.waitFor({ state: 'visible', timeout: 300000 })
                    .then(() => 'dialog', () => 'nichts');
  const wer = fertig
    ? await Promise.race([sichtbar, Promise.resolve(fertig).then(() => 'fertig', () => 'fertig')])
    : await Promise.race([sichtbar,
        new Promise((r) => setTimeout(() => r('nichts'), 4000))]);
  if (wer !== 'dialog') { return false; }
  await d.locator('input[type="password"]').fill(kontoPw);
  await d.locator('[data-act="yes"]').click();
  await d.waitFor({ state: 'hidden', timeout: 120000 });
  return true;
}

// ---------------------------------------------------------------- Ablauf
console.log(`Browserprobe gegen ${basis}, Drossel ${drossel}×, Konto ${konto}, `
  + `Prozessor ${cpus()[0]?.model || '?'} (${cpus().length} Kerne)`);
const messungen = [];

/* DER EICHLAUF: eine feste Rechenaufgabe im Browser unter
 * derselben Drossel, dreimal, gezählt der Median. Wofür: Am 11. und
 * 13.10.2026 lieferte derselbe Code auf einem Prozessor desselben Namens
 * 1,33 und 2,11 s für dieselbe Seite — der Container lief nach einem
 * Neustart offenbar auf einem anderen Wirt. Ohne eine feste Aufgabe daneben
 * ist nicht zu sagen, ob die Anwendung langsamer wurde oder die Maschine.
 * Die Aufgabe: 100 Mio. Runden Ganzzahlrechnung, ohne Speicher und Netz
 * (gemessen 146–153 ms ungedrosselt, 898–987 ms bei 6×; 2 Mio. ergaben 5 ms,
 * zu kurz fuer eine Zahl). */
await seite.goto(`${basis}/login.php`, { waitUntil: 'domcontentloaded' });
const eichzeiten = [];
for (let i = 0; i < 3; i++) {
  eichzeiten.push(await seite.evaluate(() => {
    const t = performance.now();
    let h = 2166136261;
    for (let k = 0; k < 100000000; k++) { h = Math.imul(h ^ (k & 0xff), 16777619) >>> 0; }
    window.__eich = h;
    return performance.now() - t;
  }));
}
const eichung_ms = Math.round(eichzeiten.sort((a, b) => a - b)[1]);
console.log(`  Eichlauf: ${eichung_ms} ms (Median aus 3, Drossel ${drossel}×)`);

messungen.push(await messen('Anmelden', async () => {
  await seite.goto(`${basis}/logout.php`, { waitUntil: 'domcontentloaded' }).catch(() => {});
  await seite.goto(`${basis}/login.php`, { waitUntil: 'domcontentloaded' });
  await seite.fill('input[name="email"]', konto);
  await seite.fill('input[name="password"]', kontoPw);
  await Promise.all([
    seite.waitForNavigation({ waitUntil: 'domcontentloaded', timeout: 120000 }),
    seite.click('#loginform button[type="submit"]'),
  ]);
  if (seite.url().includes('login.php')) { throw new Error('Anmeldung gescheitert'); }
  return {};
}));

/* Gewartet wird auf den INHALT, nicht auf das Ladeereignis: Die Tagesliste
 * der Seitenleiste ist das, was die Seite benutzbar macht. Die Leiste
 * deckelt sie bei 500 Einträgen — auch bei 1029 Diensttagen stehen also
 * höchstens 500 im Markup.
 *
 * SEIT WEB 21.4.0 SAGT SIE ES, und das misst dieser Schritt
 * mit: Stehen 500 Verweise da, muss der Hinweis „… 500 jüngsten
 * Diensttage …" darunter stehen. Der Messstandbestand hat über 1000 Tage;
 * genau 500 (dann ohne Hinweis richtig) kommen hier nicht vor. Mehr als
 * 500 hieße, der Deckel ist fort. */
messungen.push(await messen('Startseite (Tagesliste)', async () => {
  await seite.goto(`${basis}/index.php`, { waitUntil: 'domcontentloaded', timeout: 180000 });
  await seite.locator('aside a[href*="?d="]').first().waitFor({ state: 'attached', timeout: 180000 });
  const tage = await seite.locator('aside a[href*="?d="]').count();
  const hinweis = await seite.locator('aside .leiste-liste .leiste-leer')
    .filter({ hasText: 'jüngsten' }).count();
  if (tage > 500) { throw new Error(`${tage} Tagesverweise — der Deckel der Leiste fehlt`); }
  if (tage === 500 && hinweis !== 1) {
    throw new Error('500 Tagesverweise, aber kein Hinweis auf ältere Diensttage (Nr. 37)');
  }
  return { tagesverweise: tage, leistenhinweis: hinweis === 1 };
}));

/* Die Tagesansicht ist erst fertig, wenn die Spur auf der Karte liegt — sie
 * kommt aus api/day.php und ist genau der Weg, um den es hier geht. Auf das
 * Seitenladen zu warten hieße, auf die Kacheln zu warten. */
messungen.push(await messen('Tagesansicht (Spur gezeichnet)', async () => {
  const verweis = seite.locator('aside a[href*="?d="]').first();
  const ziel = await verweis.getAttribute('href').catch(() => null);
  await seite.goto(ziel ? new URL(ziel, `${basis}/`).href : `${basis}/index.php`,
                   { waitUntil: 'domcontentloaded', timeout: 180000 });
  const spurDa = seite.locator('.leaflet-overlay-pane path').first()
                      .waitFor({ state: 'attached', timeout: 180000 })
                      .catch(() => { /* ein Tag ohne Spur — dann zählt die Seite selbst */ });
  if (await entsperren(spurDa)) { await spurDa; }
  await spurDa;
  const spuren = await seite.locator('.leaflet-overlay-pane path').count();
  return { adresse: seite.url().replace(basis, ''), spurlinien: spuren };
}));

const suche = await messen('Suche — erste Trefferanzeige', async () => {
  await seite.goto(`${basis}/suche.php`, { waitUntil: 'domcontentloaded', timeout: 300000 });
  // Auf die erste gefüllte Trefferzeile warten. Nicht auf ein Netzereignis:
  // Die Zeit, um die es geht, ist die bis zur SICHTBAREN Anzeige, und die
  // liegt hinter dem Entschlüsseln.
  const trefferDa = seite.locator('#suchtable tbody tr, #suchkacheln > *').first()
                         .waitFor({ state: 'attached', timeout: 300000 });
  if (await entsperren(trefferDa)) { await trefferDa; }
  await trefferDa;
  const zahl = (await seite.locator('#trefferzahl').textContent().catch(() => '') || '').trim();
  return { trefferzahl: zahl };
});
/* „GESCHUETZT LESBAR" NACH DER MESSUNG ABWARTEN, nicht in ihr: Gewartet im
 * gemessenen Abschnitt, stiege „sichtbar" um die Zeit bis dahin — und um die,
 * die Playwright braucht, um auf dem belegten Hauptfaden nachzufragen. Die
 * Marke selbst setzt die Seite; sie wird hier nur abgeholt. */
if (!suche.ausgelassen) { try {
  await seite.waitForFunction(() => window.__messstand && window.__messstand.lesbar !== null,
                              null, { timeout: 300000, polling: 500 });
  const lesbar = await seite.evaluate(() => window.__messstand.lesbar);
  suche.lesbar_s = Math.round(lesbar / 10) / 100;
  if (suche.zerlegung) { suche.zerlegung.lesbar_ms = Math.round(lesbar); }
  console.log(`    geschützt lesbar ${suche.lesbar_s} s`);
} catch (e) {
  suche.fehler = suche.fehler || 'geschützt lesbar nicht erreicht: ' + String(e.message || e).slice(0, 200);
} }
messungen.push(suche);

/* ---- DIE BEIDEN LANGE OFFENEN MESSUNGEN ---------------------------------
 *
 * AUCH DIE ZEITRAUMUEBERSICHT HAT IHREN DECKEL: 200
 * Zeilen wie die Suche. Gemessen vorher, am 27.09.2026 im Pruefstand:
 * 88,11 s bei 4071 Einsaetzen und 4071 Zeilen (am 16.09.2026 auf einem
 * anderen Rechner 42,61 s bei 3983). Der Schritt unten ist seither auch
 * ein Riegel: Mehr als 200 Zeilen sind ein Fehler.
 *
 *
 * Lange offen geblieben waren die
 * Zeitraumuebersicht und die Nachbearbeitung bei 5000 Einsaetzen. Beide
 * fehlten dieser Probe, und deshalb blieben sie unbeantwortet — nicht
 * weil der Bestand fehlte, sondern weil niemand hingesehen hat.
 *
 * WARUM SIE INTERESSANT SIND. Eine Sondierung hat gemessen, dass
 * `zeitraum.php` `EdMissionTable.erzeuge` OHNE `seite` aufruft: Es entstehen
 * so viele `<tr>`, wie der Zeitraum Einsaetze hat — bei 3500 waren es 854 ms
 * gegen 191 ms bei 82. Die Suche daneben ist bei 200 Zeilen gedeckelt und
 * skaliert deshalb sublinear. Die Zeitraumuebersicht ist die eine Ansicht
 * ohne diesen Deckel.
 *
 * DAS JAHR WIRD NICHT GERATEN. Der Messstandbestand liegt ueber mehrere
 * Jahre verteilt (jede Runde schiebt drei Tage zurueck); ein festes Jahr
 * traefe mal viel und mal nichts. Genommen wird das Jahr des NEUESTEN
 * Diensttags — dort liegt der dichteste Teil —, und die gemessene
 * Einsatzzahl steht mit im Protokoll. Eine Zeit ohne die Zahl daneben waere
 * keine Auskunft (CLAUDE.md 6).
 */
/* DIE UHR LAEUFT NUR UEBER DAS, WAS DIE ABNAHME MEINT. Frueher begann sie mit dem Laden der STARTSEITE — die brauchte
 * der Schritt nur, um das Jahr zu finden, und sie hat ihren eigenen Schritt
 * (rund 1,1 s) — und endete erst nach dem Zaehlen der Zeilen, das wartet,
 * bis der gedrosselte Hauptfaden frei wird. Am 28.09.2026 gemessen: 1,1 s
 * Startseite, 4,4 s bis zur Zeile, dann noch 0,9 s fuer zwei Abfragen.
 *
 * Jetzt: das Jahr VOR der Uhr; die Dauer von `zeitraum.php` bis Playwright
 * die erste Zeile SIEHT; danach, ohne Uhr, der Riegel und die zweite Zahl
 * `fertig_s` — wann der Hauptfaden zur Ruhe kommt (Ende der letzten
 * Langaufgabe, von der Seite selbst ab ihrer Navigation gemessen). Die
 * erste ist die Abnahme, die zweite wird genannt, nicht gehalten: Die Seite
 * zeichnet in Stuecken, und dadurch ist sie frueher zu sehen
 * (Median 3,7 statt 5,8 s), aber rund 0,7 s spaeter fertig (7,0 statt
 * 6,3 s) — gemessen am 28.09.2026 mit genau diesem Schritt, je fuenf Laeufe. */
await seite.goto(`${basis}/index.php`, { waitUntil: 'domcontentloaded', timeout: 180000 });
const zeitraumZiel = await seite.locator('aside a[href*="?d="]').first()
                                .getAttribute('href').catch(() => null);
const zeitraumJahr = (zeitraumZiel && /d=(\d{4})-/.exec(zeitraumZiel)?.[1])
  || String(new Date().getUTCFullYear());
/* EINE FUNKTION FUER JAHR UND MONAT — derselbe Weg, dieselben
 * zwei Zahlen (sichtbar, fertig); der Monat kommt in den Messungen der
 * Geraetehuellen dazu. */
async function zeitraumMessen(name, abfrage, zusatz) {
const zeitraum = await messen(name, async () => {
  await seite.goto(`${basis}/zeitraum.php?${abfrage}`,
                   { waitUntil: 'domcontentloaded', timeout: 300000 });
  /* Gewartet wird auf die erste ENTSCHLUESSELTE Zeile, nicht auf das
     Seitenladen: Die Tabelle entsteht im Browser aus `api/range.php`, und
     genau dieser Weg ist der Prüfling. */
  const zeileDa = seite.locator('#rangetable tbody tr, #rangekacheln > *').first()
                       .waitFor({ state: 'attached', timeout: 300000 })
                       .catch(() => { /* ein Jahr ohne Einsätze — dann zählt die Seite selbst */ });
  if (await entsperren(zeileDa)) { await zeileDa; }
  await zeileDa;
  return { ...zusatz };
});
if (zeitraum.ausgelassen) { return zeitraum; }
try {
  const zeilen = await seite.locator('#rangetable tbody tr').count();
  const zahl = (await seite.locator('#einsatzzahl').textContent().catch(() => '') || '').trim();
  /* RUHE: eine Sekunde ohne neue Langaufgabe, hoechstens 60 s gewartet. */
  const stand = await seite.evaluate(() => new Promise((fertig) => {
    const z = window.__messstand;
    const bis = performance.now() + 60000;
    let zuletzt = -1;
    const pruefe = () => {
      if (z.lang.length === zuletzt || performance.now() > bis) {
        const ende = z.lang.reduce((m, l) => Math.max(m, l[1]), 0);
        fertig({ ersteZeile: z.ersteZeile, lesbar: z.lesbar,
                 ende: z.lang.length ? Math.max(ende, z.ersteZeile || 0) : null });
        return;
      }
      zuletzt = z.lang.length;
      setTimeout(pruefe, 1000);
    };
    pruefe();
  }));
  Object.assign(zeitraum, {
    tabellenzeilen: zeilen, einsatzzahl: zahl,
    erste_zeile_im_dom_s: stand.ersteZeile == null ? null : Math.round(stand.ersteZeile / 10) / 100,
    lesbar_s: stand.lesbar == null ? null : Math.round(stand.lesbar / 10) / 100,
    fertig_s: stand.ende == null ? null : Math.round(stand.ende / 10) / 100,
  });
  if (zeilen > 200) {
    zeitraum.fehler = zeitraum.fehler || `${zeilen} Tabellenzeilen — die Seitengrenze der Zeitraumübersicht fehlt`;
  }
} catch (e) {
  zeitraum.fehler = zeitraum.fehler || String(e.message || e).slice(0, 300);
}
console.log(`    sichtbar ${zeitraum.dauer_s} s · erste Zeile im DOM ${zeitraum.erste_zeile_im_dom_s} s`
  + ` · geschützt lesbar ${zeitraum.lesbar_s} s`
  + ` · fertig ${zeitraum.fertig_s} s · ${zeitraum.einsatzzahl || '—'}`
  + (zeitraum.fehler ? ` · FEHLER ${zeitraum.fehler}` : ''));
return zeitraum;
}
messungen.push(await zeitraumMessen('Zeitraumübersicht (ganzes Jahr)', `y=${zeitraumJahr}`,
                                    { jahr: zeitraumJahr }));

/* Die Nachbearbeitung („Zuordnung nachtragen") ist das Gegenstueck: Sie
 * entsteht vollstaendig auf dem SERVER und laedt kein JSON nach. Was hier
 * waechst, ist die Abfrage ueber alle Diensttage ohne Zuordnung — und ihre
 * Zahl haengt am Bestand, nicht an einer Seitengrenze. */
messungen.push(await messen('Nachbearbeitung (Zuordnung nachtragen)', async () => {
  await seite.goto(`${basis}/nachbearbeitung.php`,
                   { waitUntil: 'domcontentloaded', timeout: 300000 });
  await seite.locator('h1, .titelzeile').first().waitFor({ state: 'attached', timeout: 300000 });
  const karten = await seite.locator('.karte').count();
  const formulare = await seite.locator('.listen-form-titel').count();
  return { karten, offene_zuordnungen: formulare };
}));

messungen.push(await messen('Backup erstellen', async () => {
  await seite.goto(`${basis}/einstellungen.php?t=backup`, { waitUntil: 'domcontentloaded', timeout: 180000 });
  await seite.waitForTimeout(800);
  await seite.fill('#bpw1', bpw);
  await seite.fill('#bpw2', bpw);
  const warten = seite.waitForEvent('download', { timeout: 1800000 });
  await seite.click('#expbtn');
  for (let i = 0; i < 8; i++) {
    const ja = seite.locator('dialog[open] button[data-act="yes"]');
    try { await ja.first().waitFor({ state: 'visible', timeout: 5000 }); } catch { break; }
    await ja.first().click();
    await seite.waitForTimeout(400);
  }
  const dl = await warten;
  const ziel = `/tmp/messstand/${dl.suggestedFilename()}`;
  await dl.saveAs(ziel);
  return { datei: ziel,
           datei_mb: Math.round(statSync(ziel).size / 1024 / 1024 * 100) / 100 };
}));

/* ---- DIE VIER MESSUNGEN VON S11 (S11-01, E-S11-15) — Anlass: Nr. 43 ------
 *
 * WOFUER. Die Anwendung verschliesst Spur, Phasenkoordinaten und Reanimation in
 * Geraetehuellen, die nur der Browser oeffnet. Damit wandert Arbeit vom
 * Server in den Browser, und es gilt eine Grenze: keine Einzelansicht
 * mehr als 1,5-mal langsamer als vorher und keine ueber 1 s; die Massenwege
 * werden gemessen und benannt. Eine Grenze „gegen vorher" braucht ein
 * Vorher — gemessen auf dem Code vor dem Verschliessen, und danach mit
 * genau diesen Schritten auf derselben Maschine noch einmal.
 *
 * DIE VIERTE MESSUNG, „Backup erzeugen", steht nicht hier: Es ist der
 * Schritt „Backup erstellen" darueber im Messstand, und dazu die
 * Speicherspitzen von `edbak_build()` in der Serverprobe. Ein zweiter
 * Schritt fuer dasselbe waere eine zweite Stelle fuer eine Pruefung
 * (Pruefablauf.md 1, Grundsatz 1).
 *
 * WELCHER EINSATZ, WELCHER TAG. Nicht geraten und nicht der erste der
 * Liste: `messen.py` waehlt den Einsatz mit den meisten Spurpunkten und den
 * Diensttag mit den meisten Ruhe-Punkten (`MESSSTAND_ZIELE`). Fehlt die
 * Angabe, ist der Schritt ROT — ein uebersprungener Schritt meldete gruen,
 * ohne gemessen zu haben (CLAUDE.md 6).
 *
 * WIEDERHOLT. Die Einzelansichten laufen `MESSSTAND_WIEDERHOLUNGEN`-mal
 * (Vorgabe 5); gezaehlt wird der Median, die Spanne steht daneben. Der
 * Vergleich „1,5-mal" an einem einzelnen Lauf waere ein Vergleich zweier
 * Zufaelle — die Streuung der Zeitraumuebersicht lag am 28.09.2026 bei
 * 3,4 bis 4,7 s fuer denselben Stand.
 *
 * WANN „FERTIG". Einsatz: die Spur liegt auf der Karte UND die Phasenzeilen
 * stehen. Diensttag: eine Spur liegt auf der Karte (alle Linien eines Tages
 * entstehen in derselben Aufgabe). Beide kommen erst nach dem
 * Oeffnen der Huelle — das ist die Mehrarbeit, die gemessen werden soll.
 * Das Entsperren selbst rennt gegen die Abschlussbedingung (`entsperren()`),
 * zaehlt also nur, wenn es wirklich noetig ist. */
const ziele = (() => {
  try { return JSON.parse(process.env.MESSSTAND_ZIELE || ''); } catch { return null; }
})();
const wiederholungen = Math.max(1, Number(process.env.MESSSTAND_WIEDERHOLUNGEN || 5));

async function wiederholt(name, tun) {
  const laeufe = [];
  for (let i = 0; i < wiederholungen; i++) { laeufe.push(await messen(`${name} [${i + 1}]`, tun)); }
  const zeiten = laeufe.map(l => l.dauer_s).sort((a, b) => a - b);
  const zusammen = {
    schritt: name,
    dauer_s: zeiten[Math.floor(zeiten.length / 2)],
    dauer_min_s: zeiten[0], dauer_max_s: zeiten[zeiten.length - 1],
    laeufe: laeufe.length,
    halde_spitze_mb: Math.max(...laeufe.map(l => l.halde_spitze_mb)),
    json_groesste_mb: Math.max(...laeufe.map(l => l.json_groesste_mb || 0)),
    antwort_mb: laeufe[laeufe.length - 1].antwort_mb,
    pbkdf2: laeufe.reduce((s, l) => s + (l.pbkdf2 || 0), 0),
    fehler: laeufe.map(l => l.fehler).find(Boolean) || null,
    einzeln: laeufe,
  };
  for (const k of ['adresse', 'spurlinien', 'phasenzeilen']) {
    if (laeufe[0][k] !== undefined) { zusammen[k] = laeufe[0][k]; }
  }
  console.log(`  ${name}: Median ${zusammen.dauer_s} s (${zusammen.dauer_min_s}–${zusammen.dauer_max_s} s,`
    + ` ${laeufe.length} Läufe)` + (zusammen.fehler ? ` · FEHLER ${zusammen.fehler}` : ''));
  return zusammen;
}

if (!ziele || !ziele.einsatz || !ziele.tag) {
  messungen.push({ schritt: 'S11-Messungen', fehler: 'MESSSTAND_ZIELE fehlt — '
    + 'die Probe wird über messen.py gerufen, nicht allein (S11-01)' });
} else {
  const einsatz = await wiederholt('Einsatz mit Spur öffnen', async () => {
    await seite.goto(`${basis}/einsatz.php?id=${ziele.einsatz.id}`,
                     { waitUntil: 'domcontentloaded', timeout: 180000 });
    const fertig = Promise.all([
      seite.locator('.leaflet-overlay-pane path').first().waitFor({ state: 'attached', timeout: 180000 }),
      seite.locator('#phasebody .phasen-zeile').first().waitFor({ state: 'attached', timeout: 180000 }),
    ]);
    if (await entsperren(fertig)) { await fertig; }
    await fertig;
    return { adresse: seite.url().replace(basis, ''),
             spurlinien: await seite.locator('.leaflet-overlay-pane path').count(),
             phasenzeilen: await seite.locator('#phasebody .phasen-zeile').count() };
  });
  Object.assign(einsatz, { einsatz_id: ziele.einsatz.id, spurpunkte: ziele.einsatz.punkte,
                           punkte_je_spur_median: ziele.punkte_je_spur_median });
  messungen.push(einsatz);

  const tag = await wiederholt('Diensttag mit Ruhe-Spuren öffnen', async () => {
    await seite.goto(`${basis}/index.php?d=${ziele.tag.id}`,
                     { waitUntil: 'domcontentloaded', timeout: 180000 });
    const fertig = seite.locator('.leaflet-overlay-pane path').first()
                        .waitFor({ state: 'attached', timeout: 180000 });
    if (await entsperren(fertig)) { await fertig; }
    await fertig;
    return { adresse: seite.url().replace(basis, ''),
             spurlinien: await seite.locator('.leaflet-overlay-pane path').count() };
  });
  Object.assign(tag, { tag_id: ziele.tag.id, ruhe_segmente: ziele.tag.ruhe_segmente,
                       ruhe_punkte: ziele.tag.ruhe_punkte, einsaetze: ziele.tag.einsaetze,
                       einsatz_punkte: ziele.tag.einsatz_punkte });
  messungen.push(tag);

  /* GPX UEBER EINEN ZEITRAUM — der Export (Import/Export → Export, Profil B
   * „CSV" mit „GPX-Tracks einschließen"). Er ist heute der einzige Weg, der
   * die Spuren eines Zeitraums in EINER Datei liefert; der Spur-Download
   * (`assets/gpx.js`) kennt nur eine Spur oder die Auswahl eines Diensttags. Zeitraum: das ganze Jahr
   * des neuesten Diensttags, wie die Zeitraumuebersicht. Personenbezogene
   * Angaben an (sonst gibt es keine Spuren), Passwortschutz wie
   * vorbelegt an — gemessen wird der Weg, den eine NutzerIn geht. */
  /* Zweimal: mit Passwort (vorbelegt, der Weg einer NutzerIn) und ohne —
   * der Unterschied ist die AES-Verschlüsselung des Archivs. */
  for (const pwOn of [true, false]) {
  const gpx = await messen(`GPX über einen Zeitraum (Export Profil B, Passwort ${pwOn ? 'an' : 'aus'})`, async () => {
    await seite.goto(`${basis}/import.php`, { waitUntil: 'domcontentloaded', timeout: 180000 });
    /* Seit Web 24.5.0 (Konzept OF, E-OF-26) steht das Exportformular hinter
       der Wahlkarte „Liste ausgeben" — erst waehlen, dann fuellen. */
    await seite.evaluate(() => {
      const r = document.querySelector('input[name="iewahl"][value="export"]');
      if (r && !r.checked) { r.click(); }
    });
    await seite.locator('#exp_go').waitFor({ state: 'visible', timeout: 180000 });
    await seite.fill('#exp_von', `${zeitraumJahr}-01-01`);
    await seite.fill('#exp_bis', `${zeitraumJahr}-12-31`);
    await seite.selectOption('#exp_fmt', 'b');
    /* Die Schalter (`ui_schalter()`) tragen ein verborgenes Kaestchen; geklickt
     * wird, wie eine NutzerIn klickt, auf das Etikett. */
    const schalten = async (id) => {
      if (!(await seite.locator(`#${id}`).isChecked())) {
        await seite.click(`label[for="${id}"]`);
      }
      if (!(await seite.locator(`#${id}`).isChecked())) { throw new Error(`Schalter ${id} bleibt aus`); }
    };
    await schalten('exp_pat');
    await seite.locator('#exp_gpx_row').waitFor({ state: 'visible', timeout: 10000 });
    await schalten('exp_gpx');
    if (pwOn) { await schalten('exp_pw'); }
    else if (await seite.locator('#exp_pw').isChecked()) { await seite.click('label[for="exp_pw"]'); }
    if (pwOn) { await seite.fill('#exp_pw1', bpw); await seite.fill('#exp_pw2', bpw); }
    const warten = seite.waitForEvent('download', { timeout: 1800000 });
    await seite.click('#exp_go');
    for (let i = 0; i < 8; i++) {
      const ja = seite.locator('dialog[open] button[data-act="yes"]');
      try { await ja.first().waitFor({ state: 'visible', timeout: 5000 }); } catch { break; }
      await ja.first().click();
      await seite.waitForTimeout(400);
    }
    const dl = await warten;
    const ziel = `/tmp/messstand/${dl.suggestedFilename()}`;
    await dl.saveAs(ziel);
    const meldung = (await seite.locator('#exp_state').textContent().catch(() => '') || '').trim();
    const spuren = Number(/(\d+) GPX-Tracks enthalten/.exec(meldung)?.[1] || 0);
    /* Abschnitte: ab „Daten werden geladen…" bis „Fertig". Die
     * Zeilen „Tracks n / m" zählen zusammen. SEIT NR. 569 GEHT JEDE
     * GPX-DATEI SOFORT INS ARCHIV: Das Packen der Spuren liegt seither in
     * diesem Abschnitt und nicht mehr in „Archiv packen" (dort bleiben die
     * fünf Tabellen und der Abschluss) — die Namen sagen es, und die
     * Abschnitte älterer Protokolle sind damit nicht vergleichbar, die
     * Summe ist es. Wie schon zuvor zählt das Bauen der CSV-Tabellen zum
     * Abschnitt davor: Es läuft im selben Zug wie der Textwechsel. */
    const zustand = await seite.evaluate(() => window.__messstand.zustand);
    const abschnitte = {};
    const beginn = zustand.findIndex(z => z[1].startsWith('Daten werden geladen'));
    for (let i = Math.max(0, beginn); i < zustand.length - 1; i++) {
      const t = zustand[i][1];
      const n = t.startsWith('Tracks') ? 'Spuren laden, GPX bauen und packen'
        : t.startsWith('Daten werden geladen') ? 'Daten laden'
        : t.startsWith('Geschützte Angaben') ? 'Patientendaten entschlüsseln'
        : t.startsWith('Archiv') ? 'Tabellen packen, Archiv abschließen' + (pwOn ? ' (mit AES)' : '')
        : t.startsWith('Einsätze werden aufbereitet') ? 'Einsätze aufbereiten' : t.slice(0, 40);
      abschnitte[n] = Math.round(((abschnitte[n] || 0) + (zustand[i + 1][0] - zustand[i][0]) / 1000) * 100) / 100;
    }
    console.log('    Abschnitte: ' + Object.entries(abschnitte).map(([k, v]) => `${k} ${v} s`).join(' · '));
    if (!spuren) { throw new Error(`Export ohne GPX-Tracks: „${meldung.slice(0, 160)}"`); }
    return { jahr: zeitraumJahr, datei: ziel, gpx_spuren: spuren, meldung: meldung.slice(0, 200),
             abschnitte_s: abschnitte,
             datei_mb: Math.round(statSync(ziel).size / 1024 / 1024 * 100) / 100 };
  });
  messungen.push(gpx);
  }

  /* DER MONAT IN DER ZEITRAUMUEBERSICHT: der Monat mit den meisten
   * Einsaetzen im Jahr des neuesten Diensttags, gewaehlt von `messen.py`.
   * Wiederholt wie die Einzelansichten; Median von „sichtbar", „geschützt
   * lesbar" und „fertig". */
  if (ziele.monat) {
    const laeufe = [];
    const q = `y=${ziele.monat.jahr}&m=${String(ziele.monat.monat).padStart(2, '0')}`;
    for (let i = 0; i < wiederholungen; i++) {
      laeufe.push(await zeitraumMessen(`Zeitraumübersicht (ein Monat) [${i + 1}]`, q, {}));
    }
    const med = (k) => { const a = laeufe.map(l => l[k]).filter(x => x != null).sort((x, y) => x - y);
                         return a.length ? a[Math.floor(a.length / 2)] : null; };
    const monat = { schritt: 'Zeitraumübersicht (ein Monat)', dauer_s: med('dauer_s'),
                    fertig_s: med('fertig_s'), lesbar_s: med('lesbar_s'), laeufe: laeufe.length,
                    dauer_min_s: Math.min(...laeufe.map(l => l.dauer_s)),
                    dauer_max_s: Math.max(...laeufe.map(l => l.dauer_s)),
                    halde_spitze_mb: Math.max(...laeufe.map(l => l.halde_spitze_mb)),
                    einsatzzahl: laeufe[0].einsatzzahl, monat: ziele.monat,
                    fehler: laeufe.map(l => l.fehler).find(Boolean) || null, einzeln: laeufe };
    console.log(`  ${monat.schritt}: Median sichtbar ${monat.dauer_s} s, geschützt lesbar ${monat.lesbar_s} s, fertig ${monat.fertig_s} s`);
    messungen.push(monat);
  } else {
    messungen.push({ schritt: 'Zeitraumübersicht (ein Monat)', fehler: 'MESSSTAND_ZIELE ohne Monat' });
  }
}

const bestand = await seite.evaluate(() => document.title).catch(() => '');
const ergebnis = {
  basis, konto, drossel, gemessen_am: new Date().toISOString(),
  /* DIE MASCHINE: Die Drossel bremst relativ zum Prozessor, auf dem
   * die Probe laeuft. Ein Vorher-nachher-Vergleich gilt nur bei gleichem
   * Prozessor — deshalb steht er in jedem Protokoll. */
  maschine: { prozessor: cpus()[0]?.model || '?', kerne: cpus().length, eichung_ms,
              speicher_gb: Math.round(totalmem() / 1024 ** 3) },
  nur: nur.length ? nur : null,
  messungen, konsolenfehler: konsole, titel: bestand,
  gescheiterte_anfragen: [...new Set(gescheitert)],
  budgets_z3: { json_mb: 10, halde_mb: 100, pbkdf2_je_vorgang: 1, post_mb: 2 },
};
writeFileSync(ausgabe, JSON.stringify(ergebnis, null, 2) + '\n');
console.log(`\nProtokoll: ${ausgabe}`);
if (konsole.length) { console.log(`Konsolenfehler: ${konsole.length}`); }
await browser.close();
process.exit(messungen.some(m => m.fehler) ? 1 : 0);
