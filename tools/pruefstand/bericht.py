#!/usr/bin/env python3
"""Der Prüfbericht — erzeugen, gegenlesen, als Tabelle ausgeben.

    python3 tools/pruefstand/bericht.py schreiben --stufe neben --konfiguration web \\
        --zahl syntax-php=php:486/0 --zahl bilderlauf=0 --basis origin/main
    python3 tools/pruefstand/bericht.py lesen [--commit HEAD] [--datei -]
    python3 tools/pruefstand/bericht.py lesen --selbstprobe
    python3 tools/pruefstand/bericht.py erzeugen-doku
    python3 tools/pruefstand/bericht.py erzeugen

Rückgabewert 0 = in Ordnung · 1 = der Bericht trägt nicht · 2 = die Probe
selbst kam nicht zum Laufen (fehlende Datei, unbekannter Schalter, kein Git).

MIT EINEM WERKZEUG UND NICHT MIT EINER SHELL-ZEILE: Eine Zeile,
die einen Wert aus Text zieht, ist die Stelle, an der ein Riegel still
durchlässt. Hier ist jede der roten Lagen eine Funktion mit einem
Prüffall in `--selbstprobe`.

Anlass: O9c — gemessen wurde vor der letzten Änderung, gemeldet wurde die
Zahl von davor. Der Baum-Hash fängt genau das.
"""
import argparse
import json
import os
import re
import subprocess
import sys

HIER = os.path.dirname(os.path.abspath(__file__))
WURZEL = os.path.dirname(os.path.dirname(HIER))
ABLAUF = os.path.join(HIER, 'pruefablauf.json')
sys.path.insert(0, HIER)
from auswahl import (ALLE, ANWENDUNG, ERBT, KOPF_RE, MOTOREN_DREI, PAAR_RE, SCHMAL, UMFAENGE,  # noqa: E402, F401 — die EINE Lesestelle
                     UNLESBAR, beruehrte, breiten_aus, drei_aus, erbfehler, fassung, geaendert, mit_voraussetzungen,
                     motoren_aus, seiten_laden, seitenwahl, stand_befund, stil_aus, stufe_aus_fassungen, stufe_aus_version,
                     vorgaenger, zehner, zerlegen)

STUFEN = ['klein', 'neben', 'haupt']
# KOPF_RE, PAAR_RE und zerlegen() stehen in auswahl.py: Der
# Prüfstand liest dort den Bericht des Vorgängers, und zwei Leser
# desselben Blocks wären zwei Grammatiken.

# Die Flächen: die ORDNER, deren Berührung sie verrät, und die PROBE, die
# sie baut. EINE Stelle für Schreiben und Lesen. Der Ordner der Uhr heißt
# `watch`; mit `'uhr': 'uhr'` schlüge Lage 3 für die Uhr nie an. Der
# Uhr-Prüfstand gehört dazu, wie in der alten Bereichserkennung.
FLAECHEN = {'handy': (('android',), 'android-bau'),
            'uhr': (('watch', 'tools/uhr-pruefstand'), 'uhr-stufe1')}


def flaeche_beruehrt(flaeche, dateien):
    ordner = FLAECHEN[flaeche][0]
    return any(d.startswith(o + '/') for o in ordner for d in dateien)

# DER WEG NACH EINEM FREMDEN MERGE. Das Tor ist streng: Der Baum im
# Bericht muss der Baum des geprüften Commits sein. „Update branch" auf GitHub
# schreibt einen Merge-Commit ohne Bericht — also rot, mit diesem Weg.
WEG = ('Weg: `bash tools/pruefstand/pruefen.sh` auf genau diesem Stand fahren und den Bericht in die '
       'Nachricht des Kopf-Commits schreiben. Nach einem fremden Merge vorher örtlich '
       '`git merge --no-commit origin/main` statt „Update branch" (Pruefablauf.md 5.3).')


def melde(t=''):
    # `| head` schliesst die Leitung; ein Werkzeug, das daran abstuerzt,
    # sieht kaputt aus und ist es nicht.
    try:
        print(t, flush=True)
    except BrokenPipeError:
        sys.exit(0)


def git(*args, **kw):
    return subprocess.run(['git', '-C', kw.get('wurzel', WURZEL), *args],
                          capture_output=True, text=True).stdout.strip()


def lade_ablauf():
    with open(ABLAUF, encoding='utf-8') as f:
        return json.load(f)


# --------------------------------------------------------------- schreiben

def baum_hash(commit='HEAD'):
    """Der Baum-Hash des Arbeitsbestands — nicht der des letzten Commits.

    WARUM NICHT `git rev-parse HEAD^{tree}`: Der Bericht soll den Stand
    belegen, der GEMESSEN wurde, und das ist der Arbeitsbestand im Augenblick
    des Laufs. Der Commit entsteht danach. `write-tree` schreibt den Baum des
    Index; damit er den Arbeitsbestand trifft, wird vorher `add -A` in einem
    EIGENEN Index gefahren, der den echten nicht anfasst.

    DER ORT DES INDEX FRAGT GIT. Nicht `WURZEL/.git/…`: In einem
    Worktree ist `.git` eine Datei, `add -A` bräche ab, und der
    Prüfstand meldete trotzdem grün.
    """
    eigener = subprocess.run(['git', '-C', WURZEL, 'rev-parse', '--path-format=absolute',
                              '--git-path', 'pruefstand-index'],
                             capture_output=True, text=True, check=True).stdout.strip()
    umgebung = dict(os.environ, GIT_INDEX_FILE=eigener)
    try:
        subprocess.run(['git', '-C', WURZEL, 'add', '-A'], env=umgebung,
                       capture_output=True, check=True)
        baum = subprocess.run(['git', '-C', WURZEL, 'write-tree'], env=umgebung,
                              capture_output=True, text=True, check=True).stdout.strip()
    finally:
        if os.path.exists(eigener):
            os.unlink(eigener)
    return baum


def flaechen_aus_lauf(zahlen, dateien):
    """„gebaut" NUR nach einem grünen Bau — nicht schon, weil der Ordner berührt war."""
    aus = {}
    for flaeche, (_, probe) in FLAECHEN.items():
        if not flaeche_beruehrt(flaeche, dateien):
            aus[flaeche] = 'nicht-beruehrt'
        elif probe not in zahlen or zahlen[probe] == 'nicht-gemessen':
            aus[flaeche] = 'nicht-gemessen'
        else:
            # Ein geerbter Bau ist ein grüner Bau des Vorgängers, dessen Muster
            # niemand berührt hat — Lage 8 rechnet es nach.
            aus[flaeche] = 'gebaut' if zahlen[probe] == '0' or zahlen[probe].startswith(ERBT) else 'rot'
    return aus


def schreiben(args):
    zahlen = dict(p.split('=', 1) for p in args.zahl)
    flaechen = flaechen_aus_lauf(zahlen, beruehrte(args.basis)) if args.basis else {}
    flaechen.update(dict(p.split('=', 1) for p in args.flaeche))
    baum = args.baum or baum_hash()
    zeilen = [f'Prüfstand: {args.stufe} · Baum {baum} · Konfiguration {args.konfiguration}']
    if zahlen:
        rest = list(zahlen.items())
        while rest:
            teil, rest = rest[:3], rest[3:]
            zeilen.append('  ' + '  '.join(f'{k}={v}' for k, v in teil))
    if flaechen:
        zeilen.append('  ' + '  '.join(f'{k}={v}' for k, v in flaechen.items()))
    melde('\n'.join(zeilen))
    return 0


def stand(args):
    """Der Bericht gilt dem gemessenen Stand. Ohne `--anfang` der Baum des
    Arbeitsbestands; mit ihm der Vergleich am Ende des Laufs. Im Bericht steht
    der Baum vom Ende, weil die Bedienprobe ihre Ausgabe in versionierte
    Dateien schreibt. Rückgabe 1, wenn sich etwas geändert hat, von dem eine
    Probe abhängen kann."""
    ende = baum_hash()
    if not args.anfang:
        melde(ende)
        return 0
    if git('cat-file', '-t', args.anfang) != 'tree':
        melde(f'ROT: der Stand vom Anfang ({args.anfang}) ist nicht lesbar')
        return 1
    rot, hinweis = stand_befund(geaendert(args.anfang, ende), lade_ablauf())
    for d in hinweis:
        melde(f'HINWEIS: {d} hat sich während des Laufs geändert — keine Probe liest sie')
    for d in rot:
        melde(f'ROT: {d} hat sich während des Laufs geändert — die Proben davor haben einen anderen Stand gemessen')
    return 1 if rot else 0


# ------------------------------------------------------------------- lesen

def versionsstufe(basis, commit):
    """Welche Stufe verlangt der Unterschied — die Fassung in
    server/version.php und die Stufenregeln (eine neue Migration
    heißt haupt)? Gelesen in `auswahl.py` — eine Stelle für beide. UNLESBAR,
    wenn eine Seite keine Fassung trägt."""
    return stufe_aus_version(basis, commit)[0]


def beruehrt(basis, commit):
    return geaendert(f'{basis}...{commit}')


# DIE ERGEBNISART „hinweis": gemessen, gemeldet, hält nicht auf. Eine
# Probe mit diesem Wert ist nicht rot (Lage 5), und ein Riegel mit diesem
# Wert passt zu einer 0 im Tor (Lage 4) — der Tor-Schritt endet grün und
# druckt denselben Hinweis.
HINWEIS = 'hinweis'


def gruen_oder_hinweis(wert):
    return wert in ('0', HINWEIS)


MOTOREN = '+'.join(MOTOREN_DREI)


def umfang_verlangt_aus(basis, commit, stufe_verlangt):
    """Voll, wenn die Versionsstufe haupt verlangt oder die Nebennummer
    eine Zehnergrenze erreicht; sonst schmal. Dieselbe Regel wie im
    Prüfstand — `zehner()` steht einmal, in auswahl.py."""
    if stufe_verlangt == 'haupt':
        return 'voll'
    if basis and zehner(fassung(basis), fassung(commit)) is not None:
        return 'voll'
    return SCHMAL


def pruefen(bericht, basis=None, commit='HEAD', riegel=None, dateien=None, baum=None,
            stufe_verlangt=None, riegel_namen=None, motoren_namen=None, umfang_verlangt=None, stil=None,
            vorg=None, diff_vorg=None):
    """Die roten Lagen (Pruefablauf.md 5.1). Gibt eine Liste von Beanstandungen zurück."""
    schlecht = []
    if bericht is None:
        return ['Kein Prüfbericht in der Nachricht — der Block fehlt ganz.']

    # (1) Baum-Hash
    ist = baum if baum is not None else git('rev-parse', f'{commit}^{{tree}}')
    # LEER IST ROT. Nicht `if ist and …`: Liefert `git rev-parse` nichts
    # — ein flacher Checkout, ein Commit, den es nicht gibt —, entfiele
    # der Vergleich still, und der Bericht gälte für jeden Baum.
    if not ist:
        schlecht.append(
            f"Baum des Commits {commit} nicht ermittelbar — ohne ihn lässt sich nicht "
            f"sagen, ob der Bericht zu diesem Stand gehört.")
    elif not ist.startswith(bericht['baum']) and not bericht['baum'].startswith(ist[:len(bericht['baum'])]):
        schlecht.append(
            f"Baum-Hash passt nicht: Bericht {bericht['baum']}, Commit {ist[:len(bericht['baum'])]} "
            f"— gemessen wurde ein anderer Stand als der eingereichte (O9c).")

    # (1, Fortsetzung) Der Stand während des Laufs. Der Wert 1 ist über Lage 5
    # rot; fehlt er, weiß niemand, ob alle Proben denselben Baum sahen.
    if 'stand' not in bericht['werte']:
        schlecht.append('Der Bericht sagt nicht, ob der Stand während des Laufs gleich blieb — „stand=" fehlt.')

    # (2) Stufe. `stufe_verlangt` setzt die Versionsstufe direkt — die
    # Selbstprobe braucht sie ohne Git, und der Vergleich selbst ist derselbe.
    verlangt = stufe_verlangt or (versionsstufe(basis, commit) if basis else None)
    if verlangt == UNLESBAR:
        schlecht.append('Die Versionsstufe lässt sich nicht bestimmen: server/version.php trägt '
                        'keine lesbare WEB_VERSION — gemessen wird dann gegen nichts.')
    elif verlangt:
        if STUFEN.index(bericht['stufe']) < STUFEN.index(verlangt):
            schlecht.append(
                f"Stufe zu klein: Bericht „{bericht['stufe']}\", die Versionsstufe verlangt "
                f"„{verlangt}\".")

    # (3) Berührte Fläche ohne grünen Bau. Verlangt ist „gebaut" — nicht
    # „alles außer nicht berührt": Ein roter oder nie gelaufener Bau ist
    # kein Bau.
    liste = dateien if dateien is not None else (beruehrt(basis, commit) if basis else [])
    for flaeche, (ordner, _) in FLAECHEN.items():
        wert = bericht['werte'].get(flaeche)
        if flaeche_beruehrt(flaeche, liste) and wert != 'gebaut':
            wo = ' oder '.join(o + '/' for o in ordner)
            schlecht.append(
                f"„{flaeche}={wert or '(fehlt)'}\", aber {wo} ist berührt — ein grüner Bau fehlt.")

    # (4) Billiger Riegel mit anderer Zahl
    for name, zahl in (riegel or {}).items():
        gemeldet = bericht['werte'].get(name)
        if gemeldet is None:
            schlecht.append(f"Riegel „{name}\" fehlt im Bericht (im Tor gemessen: {zahl}).")
        elif gemeldet != str(zahl) and not (gemeldet == HINWEIS and str(zahl) == '0'):
            schlecht.append(
                f"Riegel „{name}\": Bericht {gemeldet}, im Tor gemessen {zahl}.")

    # (5) Eine rote oder nicht gemessene Probe im Bericht. Der
    # Prüfstand druckt den Bericht auch nach einem roten Lauf; ohne diese Lage
    # käme ein Commit mit „kreislauf-edbak=1" durch, solange die billigen
    # Riegel stimmen. Überspringen ist rot. Riegel und Flächen haben
    # ihre eigene Lage.
    eigene = set(riegel_namen if riegel_namen is not None else lade_ablauf()['riegel']['proben'])
    eigene |= set(riegel or {}) | set(FLAECHEN) | {'motoren', 'umfang', 'breiten', 'seiten'}
    for name, wert in bericht['werte'].items():
        if name in eigene or gruen_oder_hinweis(wert) or wert.startswith(ERBT):
            continue                            # ererbt: Lage 8
        if wert == 'nicht-gemessen':
            schlecht.append(f"Probe „{name}\" ist nicht gemessen — Überspringen ist rot.")
        else:
            schlecht.append(f"Probe „{name}\" meldet {wert} — ein roter Lauf ist kein Nachweis.")

    # (6) Eine Browserprobe, aber nicht in den Engines, die Stufe, Umfang
    # und Berührung verlangen. Welche Proben es sind, sagt `"motoren":
    # true` in pruefablauf.json; der Prüfstand schreibt dann `motoren=` mit
    # den Engines, die er gefahren hat. Verlangt rechnet `motoren_aus()`
    # aus auswahl.py — dieselbe Funktion, die der Prüfstand fragt:
    # Chromium, alle drei beim vollen Lauf und ab `neben` bei berührtem
    # Stylesheet oder ui.php. Alle drei passen immer. Fehlt die Zeile oder
    # nennt sie weniger, ist der Bericht kein Nachweis.
    if motoren_namen is None:
        motoren_namen = {n for n, p in lade_ablauf()['proben'].items() if p.get('motoren') is True}
    ablauf = lade_ablauf()
    browser = sorted(n for n in bericht['werte'] if n in motoren_namen)
    u = bericht['werte'].get('umfang', SCHMAL)
    u = u if u in UMFAENGE else SCHMAL
    verlangt_m = '+'.join(motoren_aus(bericht['stufe'], u, liste, stil if stil is not None else drei_aus(ablauf))[0])
    gemeldet_m = bericht['werte'].get('motoren')
    if browser and gemeldet_m not in (verlangt_m, MOTOREN):
        schlecht.append(
            f"Browserproben ({', '.join(browser)}) nicht in den verlangten Engines: "
            f"„motoren={gemeldet_m or '(fehlt)'}\", verlangt „{verlangt_m}\" "
            f"(Stufe {bericht['stufe']}, Umfang {u}; R89, E-PU-02).")

    # (6, Fortsetzung) Breiten und Seiten des Bilderlaufs: mit denselben
    # Funktionen nachgerechnet. Zehn Breiten und alle Seiten passen immer;
    # weniger als verlangt ist rot. Löst nichts den Bilderlauf aus (etwa mit
    # --datei gefahren), verlangt die Lage nichts.
    if 'bilderlauf' in bericht['werte']:
        wahl, _ = seitenwahl('bilderlauf', bericht['stufe'], u, liste, ablauf, seiten_laden())
        if wahl is not None:
            satz = breiten_aus(bericht['stufe'], u, liste, stil if stil is not None else stil_aus(ablauf))[0]
            br, se = bericht['werte'].get('breiten'), bericht['werte'].get('seiten')
            if br not in (satz, 'zehn'):
                schlecht.append(f"Bilderlauf in „breiten={br or '(fehlt)'}\", verlangt „{satz}\" "
                                f"(Stufe {bericht['stufe']}, Umfang {u}; E-PU-03).")
            if se is None or (wahl == ALLE and se != ALLE) or (wahl != ALLE and se not in (ALLE, str(len(wahl)))):
                soll = ALLE if wahl == ALLE else f'{len(wahl)} oder alle'
                schlecht.append(f"Bilderlauf mit „seiten={se or '(fehlt)'}\", verlangt {soll} "
                                f"(eine geteilte Datei oder der volle Lauf heißt alle Seiten).")

    # (7) Der Umfang. Der Bericht nennt ihn immer; voll ist er verlangt
    # in haupt und an einer Zehnergrenze der Nebennummer. Mehr zu messen
    # ist erlaubt (`voll:hand`), weniger nicht.
    umfang = bericht['werte'].get('umfang')
    if umfang_verlangt is None:
        umfang_verlangt = umfang_verlangt_aus(basis, commit, verlangt) if basis else (
            'voll' if verlangt == 'haupt' else SCHMAL)
    if bericht['stufe'] == 'haupt':
        umfang_verlangt = 'voll'
    if umfang is None:
        schlecht.append('Der Bericht nennt keinen Umfang — „umfang=" fehlt.')
    elif umfang not in UMFAENGE:
        schlecht.append(f"Unbekannter Umfang „{umfang}\" — erlaubt sind {', '.join(UMFAENGE)}.")
    elif umfang_verlangt == 'voll' and umfang == SCHMAL:
        schlecht.append('Umfang zu schmal: Der Unterschied verlangt den vollen Lauf (Hauptstufe oder '
                        'Zehnergrenze der Nebennummer, E-PU-01), der Bericht meldet „schmal".')

    # (8) Ererbte Ergebnisse. Das Tor liest den Bericht des Vorgängers — des
    # ersten Elters des Kopfs — nach und rechnet mit derselben Funktion wie
    # der Prüfstand (`erbfehler()` in auswahl.py), ob die Probe erben
    # durfte. Dazu: Der genannte Baum muss der des Vorgängers sein, und wer
    # misst, darf keine Voraussetzung (`nach`) erben.
    erbe = {n: w[len(ERBT):] for n, w in bericht['werte'].items() if w.startswith(ERBT)}
    if erbe:
        if vorg is None:
            vorg = vorgaenger(f'{commit}^1', basis)
        vb, vbaum = vorg
        if diff_vorg is None:
            diff_vorg = geaendert(f'{commit}^1', commit)
        a_ = lade_ablauf()
        u8 = bericht['werte'].get('umfang', SCHMAL)
        for n, h in sorted(erbe.items()):
            if not h or not vbaum.startswith(h):
                schlecht.append(f"„{n}=ererbt:{h}\": Der Vorgänger hat den Baum {vbaum[:12] or '(keinen)'} "
                                f"— geerbt wird nur vom direkten Vorgänger.")
                continue
            f = erbfehler(n, bericht['stufe'], u8, vb, vbaum, diff_vorg, a_,
                          bericht['werte'].get('motoren'), bericht['werte'].get('breiten'),
                          bericht['werte'].get('seiten'))
            if f:
                schlecht.append(f"„{n}\" durfte nicht erben: {f}.")
        messend = [n for n, w in bericht['werte'].items() if n in a_['proben'] and not w.startswith(ERBT)]
        for n in mit_voraussetzungen(messend, a_):
            if n in erbe:
                schlecht.append(f"„{n}\" ist geerbt, aber Voraussetzung einer Probe, die gemessen hat (nach).")
    return schlecht


def lesen(args):
    if args.selbstprobe:
        return selbstprobe()
    if args.datei == '-':
        text = sys.stdin.read()
    elif args.datei:
        text = open(args.datei, encoding='utf-8').read()
    else:
        text = git('log', '-1', '--format=%B', args.commit)
    bericht = zerlegen(text)
    riegel = dict(p.split('=', 1) for p in args.riegel)
    schlecht = []
    if args.alle_riegel:
        # JEDER RIEGEL AUS pruefablauf.json LÄUFT AUCH IM TOR — sonst gäbe es zwei
        # Listen, und die im Tor würde still kürzer.
        for r in lade_ablauf()['riegel']['proben']:
            if r not in riegel:
                schlecht.append(f'Riegel „{r}" steht in pruefablauf.json, läuft aber nicht im Tor.')
    schlecht += pruefen(bericht, basis=args.basis, commit=args.commit, riegel=riegel)
    if schlecht:
        melde('Der Prüfbericht trägt nicht:')
        for s in schlecht:
            melde(f'  ! {s}')
        melde(WEG)
        return 1
    melde(f"Prüfbericht in Ordnung: Stufe {bericht['stufe']}, Baum {bericht['baum']}, "
          f"Konfiguration {bericht['konfiguration']}, {len(bericht['werte'])} Zahlen.")
    erbe = sorted(n for n, w in bericht['werte'].items() if w.startswith(ERBT))
    if erbe:
        melde(f"  Geerbt vom Vorgänger (Lage 8 nachgerechnet): {', '.join(erbe)}.")
    hinweise = sorted(n for n, w in bericht['werte'].items() if w == HINWEIS)
    if hinweise:
        melde(f"  Hinweise (halten nicht auf): {', '.join(hinweise)} — gemessen und gemeldet, "
              f"Einzelheiten im Lauf des Prüfstands.")
    return 0


# ------------------------------------------------------------ Selbstprobe

def selbstprobe():
    """Die roten Lagen und drei grüne — jede einzeln, mit Namen.

    EINE SELBSTPROBE, DIE NUR DEN GRÜNEN FALL FÄHRT, BELEGT NICHTS: Sie
    würde auch dann grün melden, wenn `pruefen()` immer eine leere Liste
    zurückgibt. Deshalb ist jede rote Lage ein eigener Fall, und der Lauf
    ist erst grün, wenn jede von ihnen WIRKLICH rot wird.
    """
    guter = ('Prüfstand: neben · Baum abc1234 · Konfiguration web\n'
             '  syntax-php=php:486/0  wortliste=0  vollstaendigkeit=0\n'
             '  spurprobe=0  kreislauf-edbak=0  bilderlauf=0\n'
             '  handy=nicht-beruehrt  uhr=nicht-beruehrt\n'
             '  motoren=chromium+firefox+webkit  umfang=schmal  breiten=fuenf  seiten=alle  stand=0\n')
    gebaut = guter.replace('handy=nicht-beruehrt', 'handy=gebaut') + '  android-bau=0\n'
    namen = ['syntax-php', 'wortliste', 'vollstaendigkeit']
    faelle = []
    drei = {'kreislauf-edbak', 'bilderlauf'}

    faelle.append(('grün — Bericht passt zu allem',
                   zerlegen(guter), dict(baum='abc1234', dateien=['server/index.php'],
                                         riegel={'vollstaendigkeit': '0'}, riegel_namen=namen), 0))
    faelle.append(('grün (3) — Handy berührt und grün gebaut',
                   zerlegen(gebaut), dict(baum='abc1234', dateien=['android/handy/src/Main.kt'],
                                          riegel={}, riegel_namen=namen), 0))
    faelle.append(('rot (1) — Baum-Hash passt nicht',
                   zerlegen(guter), dict(baum='9999999', dateien=[], riegel={}, riegel_namen=namen), 1))
    faelle.append(('rot (1b) — Baum des Commits nicht ermittelbar',
                   zerlegen(guter), dict(baum='', dateien=[], riegel={}, riegel_namen=namen), 1))
    faelle.append(('rot (1c) — der Stand änderte sich während des Laufs',
                   zerlegen(guter.replace('stand=0', 'stand=1')),
                   dict(baum='abc1234', dateien=[], riegel={}, riegel_namen=namen), 1))
    faelle.append(('rot (1d) — der Bericht sagt nichts über den Stand',
                   zerlegen(guter.replace('  stand=0', '')),
                   dict(baum='abc1234', dateien=[], riegel={}, riegel_namen=namen), 1))
    faelle.append(('rot (2) — Stufe kleiner als verlangt',
                   zerlegen(guter.replace('neben', 'klein')),
                   dict(baum='abc1234', dateien=[], riegel={}, stufe_verlangt='haupt',
                        riegel_namen=namen), 1))
    faelle.append(('rot (3) — berührte Fläche als „nicht berührt" gemeldet',
                   zerlegen(guter), dict(baum='abc1234', dateien=['android/handy/src/Main.kt'],
                                         riegel={}, riegel_namen=namen), 1))
    faelle.append(('rot (3b) — die Uhr berührt und als „nicht berührt" gemeldet',
                   zerlegen(guter), dict(baum='abc1234', dateien=['watch/source/App.mc'],
                                         riegel={}, riegel_namen=namen), 1))
    faelle.append(('rot (3c) — Handy berührt, Bau rot',
                   zerlegen(gebaut.replace('handy=gebaut', 'handy=rot')),
                   dict(baum='abc1234', dateien=['android/handy/src/Main.kt'], riegel={},
                        riegel_namen=namen), 1))
    faelle.append(('rot (3d) — Uhr-Prüfstand berührt, Bau nicht gemessen',
                   zerlegen(guter.replace('uhr=nicht-beruehrt', 'uhr=nicht-gemessen')),
                   dict(baum='abc1234', dateien=['tools/uhr-pruefstand/pruefstand.sh'], riegel={},
                        riegel_namen=namen), 1))
    faelle.append(('rot (4) — Riegel meldet eine andere Zahl',
                   zerlegen(guter), dict(baum='abc1234', dateien=[],
                                         riegel={'vollstaendigkeit': '1'}, riegel_namen=namen), 1))
    faelle.append(('rot (5) — eine rote Probe im Bericht',
                   zerlegen(guter.replace('kreislauf-edbak=0', 'kreislauf-edbak=1')),
                   dict(baum='abc1234', dateien=[], riegel={}, riegel_namen=namen), 1))
    faelle.append(('rot (5b) — eine nicht gemessene Probe im Bericht',
                   zerlegen(guter.replace('spurprobe=0', 'spurprobe=nicht-gemessen')),
                   dict(baum='abc1234', dateien=[], riegel={}, riegel_namen=namen), 1))
    faelle.append(('rot (2b) — Versionsstufe nicht lesbar',
                   zerlegen(guter), dict(baum='abc1234', dateien=[], riegel={},
                                         stufe_verlangt=UNLESBAR, riegel_namen=namen), 1))
    faelle.append(('rot (6) — Browserproben, aber keine Zeile motoren=',
                   zerlegen(guter.replace('motoren=chromium+firefox+webkit  ', '')),
                   dict(baum='abc1234', dateien=[], riegel={}, riegel_namen=namen), 1))
    faelle.append(('rot (6b) — Browserproben nur in zwei Engines',
                   zerlegen(guter.replace('chromium+firefox+webkit', 'chromium+firefox')),
                   dict(baum='abc1234', dateien=[], riegel={}, riegel_namen=namen), 1))
    faelle.append(('grün (6c) — Stufe klein mit motoren=chromium',
                   zerlegen(guter.replace('neben', 'klein').replace('chromium+firefox+webkit', 'chromium')),
                   dict(baum='abc1234', dateien=[], riegel={}, riegel_namen=namen), 0))
    faelle.append(('rot (6d) — neben, Stylesheet berührt, motoren=chromium',
                   zerlegen(guter.replace('chromium+firefox+webkit', 'chromium')),
                   dict(baum='abc1234', dateien=['server/assets/style.css'], riegel={}, riegel_namen=namen), 1))
    faelle.append(('grün (6e) — neben schmal, nichts Stilistisches berührt, motoren=chromium',
                   zerlegen(guter.replace('chromium+firefox+webkit', 'chromium')),
                   dict(baum='abc1234', dateien=['server/index.php'], riegel={}, riegel_namen=namen), 0))
    faelle.append(('rot (6f) — neben voll:zehner, motoren=chromium',
                   zerlegen(guter.replace('chromium+firefox+webkit', 'chromium')
                            .replace('umfang=schmal', 'umfang=voll:zehner')),
                   dict(baum='abc1234', dateien=[], riegel={}, riegel_namen=namen), 1))
    faelle.append(('rot (6g) — klein mit --voll, motoren=chromium',
                   zerlegen(guter.replace('neben', 'klein').replace('chromium+firefox+webkit', 'chromium')
                            .replace('umfang=schmal', 'umfang=voll:hand')),
                   dict(baum='abc1234', dateien=[], riegel={}, riegel_namen=namen), 1))
    faelle.append(('grün (6h) — klein, Stylesheet berührt, motoren=chromium, drei Breiten',
                   zerlegen(guter.replace('neben', 'klein').replace('chromium+firefox+webkit', 'chromium')
                            .replace('breiten=fuenf', 'breiten=drei')),
                   dict(baum='abc1234', dateien=['server/assets/style.css'], riegel={}, riegel_namen=namen), 0))
    faelle.append(('rot (6i) — neben, ui.php berührt, motoren=chromium+firefox',
                   zerlegen(guter.replace('chromium+firefox+webkit', 'chromium+firefox')),
                   dict(baum='abc1234', dateien=['server/ui.php'], riegel={}, riegel_namen=namen), 1))
    faelle.append(('grün (6) — keine Browserprobe, keine Zeile motoren=',
                   zerlegen(guter.replace('  spurprobe=0  kreislauf-edbak=0  bilderlauf=0\n', '  spurprobe=0\n')
                            .replace('motoren=chromium+firefox+webkit  ', '')),
                   dict(baum='abc1234', dateien=[], riegel={}, riegel_namen=namen), 0))
    faelle.append(('grün (5c) — eine Probe meldet hinweis',
                   zerlegen(guter.replace('spurprobe=0', 'spurprobe=hinweis')),
                   dict(baum='abc1234', dateien=[], riegel={}, riegel_namen=namen), 0))
    faelle.append(('grün (4b) — Riegel meldet hinweis, das Tor misst 0',
                   zerlegen(guter.replace('vollstaendigkeit=0', 'vollstaendigkeit=hinweis')),
                   dict(baum='abc1234', dateien=[], riegel={'vollstaendigkeit': '0'}, riegel_namen=namen), 0))
    faelle.append(('rot (4c) — Riegel meldet hinweis, im Tor nicht gelaufen',
                   zerlegen(guter.replace('vollstaendigkeit=0', 'vollstaendigkeit=hinweis')),
                   dict(baum='abc1234', dateien=[], riegel={'vollstaendigkeit': 'nicht-gelaufen'},
                        riegel_namen=namen), 1))
    faelle.append(('rot (5d) — „hinweis" mit Zusatz ist kein Hinweis',
                   zerlegen(guter.replace('spurprobe=0', 'spurprobe=hinweis:x')),
                   dict(baum='abc1234', dateien=[], riegel={}, riegel_namen=namen), 1))
    faelle.append(('grün (6j) — neben schmal, index.php berührt, fünf Breiten, 11 Seiten',
                   zerlegen(guter.replace('seiten=alle', 'seiten=11')),
                   dict(baum='abc1234', dateien=['server/index.php'], riegel={}, riegel_namen=namen), 0))
    faelle.append(('rot (6k) — Stylesheet berührt, aber fünf Breiten',
                   zerlegen(guter), dict(baum='abc1234', dateien=['server/assets/style.css'], riegel={},
                                         riegel_namen=namen), 1))
    faelle.append(('rot (6l) — ui.php berührt (geteilt), aber nur 3 Seiten',
                   zerlegen(guter.replace('breiten=fuenf', 'breiten=zehn').replace('seiten=alle', 'seiten=3')),
                   dict(baum='abc1234', dateien=['server/ui.php'], riegel={}, riegel_namen=namen), 1))
    faelle.append(('rot (6m) — Bilderlauf ohne Zeile breiten=',
                   zerlegen(guter.replace('  breiten=fuenf', '')),
                   dict(baum='abc1234', dateien=['server/index.php'], riegel={}, riegel_namen=namen), 1))
    faelle.append(('grün (6n) — voll:zehner, zehn Breiten, alle Seiten, drei Engines',
                   zerlegen(guter.replace('umfang=schmal', 'umfang=voll:zehner').replace('breiten=fuenf', 'breiten=zehn')),
                   dict(baum='abc1234', dateien=['server/index.php'], riegel={}, riegel_namen=namen), 0))
    faelle.append(('rot (6o) — voll:zehner, aber fünf Breiten',
                   zerlegen(guter.replace('umfang=schmal', 'umfang=voll:zehner')),
                   dict(baum='abc1234', dateien=['server/index.php'], riegel={}, riegel_namen=namen), 1))
    faelle.append(('rot (7) — der Bericht nennt keinen Umfang',
                   zerlegen(guter.replace('  umfang=schmal', '')),
                   dict(baum='abc1234', dateien=[], riegel={}, riegel_namen=namen), 1))
    faelle.append(('rot (7b) — Zehnergrenze verlangt voll, Bericht schmal',
                   zerlegen(guter), dict(baum='abc1234', dateien=[], riegel={}, riegel_namen=namen,
                                         umfang_verlangt='voll'), 1))
    faelle.append(('grün (7c) — Zehnergrenze verlangt voll, Bericht voll:hand',
                   zerlegen(guter.replace('umfang=schmal', 'umfang=voll:hand').replace('breiten=fuenf', 'breiten=zehn')),
                   dict(baum='abc1234', dateien=[], riegel={}, riegel_namen=namen, umfang_verlangt='voll'), 0))
    faelle.append(('grün (7g) — Zehnergrenze verlangt voll, Bericht voll:alles',
                   zerlegen(guter.replace('umfang=schmal', 'umfang=voll:alles').replace('breiten=fuenf', 'breiten=zehn')),
                   dict(baum='abc1234', dateien=[], riegel={}, riegel_namen=namen, umfang_verlangt='voll'), 0))
    faelle.append(('rot (7d) — Stufe haupt, Bericht schmal',
                   zerlegen(guter.replace('neben', 'haupt')),
                   dict(baum='abc1234', dateien=[], riegel={}, riegel_namen=namen), 1))
    faelle.append(('rot (7e) — unbekannter Umfang',
                   zerlegen(guter.replace('umfang=schmal', 'umfang=breit')),
                   dict(baum='abc1234', dateien=[], riegel={}, riegel_namen=namen), 1))
    faelle.append(('grün (7f) — mehr als verlangt: schmal verlangt, voll:zehner gemeldet',
                   zerlegen(guter.replace('umfang=schmal', 'umfang=voll:zehner').replace('breiten=fuenf', 'breiten=zehn')),
                   dict(baum='abc1234', dateien=[], riegel={}, riegel_namen=namen, umfang_verlangt='schmal'), 0))
    # Lage 8 — der Vorgänger als Text, ohne Git.
    vtext = ('Prüfstand: neben · Baum aaaa1111bbbb2222 · Konfiguration web\n'
             '  syntax-php=php:486/0  spurprobe=0  jobprobe=0  ingestprobe=1\n'
             '  motoren=chromium+firefox+webkit  umfang=schmal  breiten=fuenf  seiten=alle\n')
    vbaum = 'aaaa1111bbbb2222cccc3333'
    erbend = guter.replace('spurprobe=0', 'spurprobe=ererbt:aaaa1111bbbb')
    v = dict(baum='abc1234', dateien=[], riegel={}, riegel_namen=namen, vorg=(zerlegen(vtext), vbaum))
    faelle.append(('grün (8) — spurprobe vom Vorgänger geerbt, nichts berührt',
                   zerlegen(erbend), dict(v, diff_vorg=['docs/Handbuch.md']), 0))
    faelle.append(('rot (8b) — geerbt, aber ihr Muster ist berührt',
                   zerlegen(erbend), dict(v, diff_vorg=['server/spur_lib.php']), 1))
    faelle.append(('rot (8c) — geerbt von einem anderen Baum als dem des Vorgängers',
                   zerlegen(guter.replace('spurprobe=0', 'spurprobe=ererbt:ffff0000')), dict(v, diff_vorg=[]), 1))
    faelle.append(('rot (8d) — geerbt, beim Vorgänger rot',
                   zerlegen(guter.replace('spurprobe=0', 'ingestprobe=ererbt:aaaa1111bbbb')), dict(v, diff_vorg=[]), 1))
    faelle.append(('rot (8e) — der Vorgänger erbt selbst',
                   zerlegen(erbend), dict(v, vorg=(zerlegen(vtext.replace('jobprobe=0', 'jobprobe=ererbt:9')), vbaum),
                                          diff_vorg=[]), 1))
    faelle.append(('rot (8f) — kein Vorgänger-Bericht',
                   zerlegen(erbend), dict(v, vorg=(None, vbaum), diff_vorg=[]), 1))
    faelle.append(('rot (8g) — Kreislauf edbak geerbt',
                   zerlegen(guter.replace('kreislauf-edbak=0', 'kreislauf-edbak=ererbt:aaaa1111bbbb')),
                   dict(v, vorg=(zerlegen(vtext.replace('jobprobe=0', 'kreislauf-edbak=0')), vbaum), diff_vorg=[]), 1))
    faelle.append(('rot (8h) — ein Riegel geerbt',
                   zerlegen(guter.replace('wortliste=0', 'wortliste=ererbt:aaaa1111bbbb')),
                   dict(v, vorg=(zerlegen(vtext.replace('jobprobe=0', 'wortliste=0')), vbaum), diff_vorg=[]), 1))
    faelle.append(('rot (8i) — geerbt im vollen Lauf',
                   zerlegen(erbend.replace('umfang=schmal', 'umfang=voll:hand').replace('breiten=fuenf', 'breiten=zehn')),
                   dict(v, diff_vorg=[]), 1))
    faelle.append(('rot (0) — gar kein Bericht in der Nachricht',
                   zerlegen('Ein Commit ganz ohne Block.\n'),
                   dict(baum='abc1234', dateien=[], riegel={}, riegel_namen=namen), 1))

    # Die Fläche aus einem geerbten Bau: Der erste echte Erbe-Lauf schrieb
    # `handy=rot`, weil hier nur „0" als grün galt.
    flaeche_faelle = [
        ('Fläche: Bau geerbt -> gebaut',
         flaechen_aus_lauf({'android-bau': 'ererbt:abc123'}, ['android/LIESMICH.md'])['handy'] == 'gebaut'),
        ('Fläche: Bau rot -> rot',
         flaechen_aus_lauf({'android-bau': '1'}, ['android/LIESMICH.md'])['handy'] == 'rot'),
        ('Fläche: Bau nicht gemessen -> nicht-gemessen',
         flaechen_aus_lauf({'android-bau': 'nicht-gemessen'}, ['android/LIESMICH.md'])['handy'] == 'nicht-gemessen'),
    ]
    fehl = 0
    for name, ok in flaeche_faelle:
        melde(f"  [{'ok  ' if ok else 'FEHL'}] {name}")
        fehl += 0 if ok else 1
    for name, bericht, kw, erwartet in faelle:
        # JEDER FALL GEHT DURCH pruefen() — auch der mit der Stufe. Eine
        # Selbstprobe, die den Fall daneben nachbaut, prueft ihren Nachbau.
        schlecht = pruefen(bericht, motoren_namen=drei, **kw)
        ist = 1 if schlecht else 0
        ok = (ist == erwartet)
        melde(f"  [{'ok  ' if ok else 'FEHL'}] {name}"
              + ('' if ok else f'  — erwartet {erwartet}, gemessen {ist}'))
        if schlecht and erwartet == 1:
            melde(f"           {schlecht[0]}")
        if not ok:
            fehl += 1

    melde()
    gruen = sum(1 for f in faelle if f[3] == 0)
    melde(f'{len(faelle) + len(flaeche_faelle)} Lagen, {fehl} Fehlschlaege.  '
          f'({len(faelle) - gruen} rote, {gruen} gruene)')
    return 1 if fehl else 0


# -------------------------------------------------------- erzeugen-doku

def erzeugen_doku(args):
    """Die Tabelle Berührung -> Probe für docs/Pruefablauf.md 4.

    ERZEUGT, NICHT GEPFLEGT: Wer sie von Hand ändert, ändert sie an der
    falschen Stelle (wie die Tabellen in Design.md).
    """
    melde(doku_tabelle().rstrip('\n'))
    return 0


PRUEFABLAUF_MD = os.path.join(WURZEL, 'docs', 'Pruefablauf.md')
DESIGN_MD = os.path.join(WURZEL, 'docs', 'Design.md')
TABELLE_ANFANG = '<!-- ERZEUGT von tools/pruefstand/bericht.py erzeugen-doku'
TABELLE_ENDE = '\n---\n\n## 5. '


def tabelle_einsetzen(text, tabelle):
    """Ersetzt in Pruefablauf.md den erzeugten Block — von der Marke bis vor
    die Trennlinie zu Abschnitt 5. Fehlt eine Grenze, ValueError."""
    a = text.index(TABELLE_ANFANG)
    e = text.index(TABELLE_ENDE, a)
    return text[:a] + tabelle.rstrip('\n') + '\n' + text[e:]


def erzeugen(args):
    """DIE ERZEUGTEN TABELLEN, VOR DEM RIEGEL ERZEUGT. Neun von fünfzehn
    roten Läufen des Bestandsriegels waren eine Tabelle, die niemand neu
    erzeugt hatte: erzeugen, committen, Prüfstand noch einmal. Deshalb
    erzeugt der Prüfstand sie selbst — `design.py schreiben` für Design.md,
    `doku_tabelle()` für Pruefablauf.md 4 — und meldet als HINWEIS, was sich
    geändert hat; die Änderung gehört in den Commit. Im Tor bleibt `bestand`
    rot, wenn jemand ohne Prüfstand committet. Rückgabe 0 = erzeugt
    (geändert oder nicht), 1 = ein Erzeuger scheiterte."""
    def lies(p):
        with open(p, encoding='utf-8') as f:
            return f.read()
    vorher = {p: lies(p) for p in (DESIGN_MD, PRUEFABLAUF_MD)}
    r = subprocess.run([sys.executable, os.path.join(WURZEL, 'tools', 'erzeugen', 'design.py'), 'schreiben'],
                       capture_output=True, text=True)
    if r.returncode != 0:
        melde(f'design.py schreiben endete mit rc {r.returncode}: {(r.stderr or r.stdout).strip()[-300:]}')
        return 1
    try:
        neu = tabelle_einsetzen(lies(PRUEFABLAUF_MD), doku_tabelle())
    except ValueError:
        melde(f'docs/Pruefablauf.md: die Grenzen des erzeugten Blocks fehlen ({TABELLE_ANFANG!r} … {TABELLE_ENDE!r}).')
        return 1
    if neu != vorher[PRUEFABLAUF_MD]:
        with open(PRUEFABLAUF_MD, 'w', encoding='utf-8') as f:
            f.write(neu)
    geaendert = [os.path.relpath(p, WURZEL) for p in vorher if lies(p) != vorher[p]]
    for p in geaendert:
        melde(f'HINWEIS: {p} neu erzeugt — die Änderung gehört in den Commit')
    melde(f'Erzeugt: Design.md (4 Tabellen), Pruefablauf.md 4 — {len(geaendert)} geändert.')
    return 0


def doku_tabelle():
    """Der erzeugte Block für Pruefablauf.md 4, als Text."""
    zeilen = []

    def melde(z=''):                            # sammeln statt drucken
        zeilen.append(z)
    a = lade_ablauf()
    melde('<!-- ERZEUGT von tools/pruefstand/bericht.py erzeugen-doku — nicht von Hand ändern. -->')
    melde()
    melde('| Berührung | ab Stufe | Proben | Anlass |')
    melde('|---|---|---|---|')
    for m in a['muster']:
        pfade = ', '.join(f'`{p}`' for p in m['pfade'])
        proben = ', '.join(f'`{p}`' for p in m['proben']) or '— (nur die Riegel)'
        melde(f"| {pfade} | {m['ab']} | {proben} | {m['anlass']} |")
    melde()
    melde('**Die billigen Riegel laufen in jeder Stufe, ohne Muster:** '
          + ', '.join(f"`{p}`" for p in a['riegel']['proben']) + '.')
    melde()
    melde('**Außerhalb von `server/`, `android/` und `watch/` kann an diesen Dateien jede Probe hängen** '
          '(`zuordnung.voll`): ' + ', '.join(f'`{p}`' for p in a['zuordnung']['voll'] if p not in ANWENDUNG) + '.')
    for r in a.get('stufenregeln', []):
        melde()
        melde(f"**Stufenregel `{r['id']}`:** eine neue Kennung in `{r['datei']}` "
              f"heißt mindestens **{r['stufe']}** — {r['anlass']}")
    return '\n'.join(zeilen) + '\n'


# ------------------------------------------------------------------- Lauf

def main():
    p = argparse.ArgumentParser(add_help=True, description=__doc__)
    u = p.add_subparsers(dest='befehl', required=True)

    s = u.add_parser('schreiben')
    s.add_argument('--stufe', required=True, choices=STUFEN)
    s.add_argument('--konfiguration', default='web')
    s.add_argument('--baum')
    s.add_argument('--zahl', action='append', default=[], metavar='name=wert')
    s.add_argument('--flaeche', action='append', default=[], metavar='name=wert')
    s.add_argument('--basis', help='Flächen aus Berührung und Bau ableiten')
    s.set_defaults(fn=schreiben)

    b = u.add_parser('stand', help='der Baum des Arbeitsbestands; mit --anfang: was sich seither geändert hat')
    b.add_argument('--anfang')
    b.set_defaults(fn=stand)

    l = u.add_parser('lesen')
    l.add_argument('--commit', default='HEAD')
    l.add_argument('--basis')
    l.add_argument('--datei')
    l.add_argument('--selbstprobe', action='store_true')
    l.add_argument('--riegel', action='append', default=[], metavar='name=wert',
                   help='eine Zahl, die das Tor selbst gemessen hat (Lage 4)')
    l.add_argument('--alle-riegel', action='store_true',
                   help='jeder Riegel aus pruefablauf.json muss als --riegel kommen')
    l.set_defaults(fn=lesen)

    d = u.add_parser('erzeugen-doku')
    d.set_defaults(fn=erzeugen_doku)

    e = u.add_parser('erzeugen', help='Design.md und Pruefablauf.md 4 neu erzeugen, Änderung als HINWEIS')
    e.set_defaults(fn=erzeugen)

    args = p.parse_args()
    try:
        return args.fn(args)
    except FileNotFoundError as e:
        melde(f'Datei fehlt: {e}')
        return 2


if __name__ == '__main__':
    sys.exit(main())
