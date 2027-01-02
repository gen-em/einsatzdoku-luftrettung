#!/usr/bin/env python3
"""Welche versionierten Dateien öffnet eine Probe wirklich? — gegen `zuordnung`.

    python3 tools/pruefstand/lesespur.py fahren ORDNER -- bash tools/pruefstand/pruefen.sh --alles
    python3 tools/pruefstand/lesespur.py auswerten ORDNER
    python3 tools/pruefstand/lesespur.py --selbstprobe

Anlass: Nr. 620 — rund 60 Dateien, von denen Proben abhängen, nannte kein
Muster; gefunden hat sie nur das Lesen. Ein Ergebnis, das erbt, obwohl seine
Probe an einer geänderten Datei hängt, ist ein falsches Grün.

WIE. `fanotify` meldet jedes Öffnen auf dem Dateisystem, gleich welcher
Prozess es tut: auch den Webserver der Anlage, die drei Browser, Java und
deren Kinder. Das kostet fast nichts, anders als `strace`. Der Prüfstand
öffnet vor jeder Probe die Datei `marke-NAME` im ORDNER (Umgebungswert
LESESPUR); sie kommt im selben Strom an, und alles danach gehört dieser Probe.

WAS ES NICHT SIEHT
  - Ob eine Datei nur DA sein muss: `file_exists()` öffnet nichts.
  - Was Git aus seinen Objekten liest (`git show`, `git diff` gegen main).
  - Was vor dem Lauf gelesen wurde: beim Aufbau der Anlage, oder aus einem
    Zwischenspeicher (Gradle). Deshalb auf einer frischen Umgebung fahren.
  - Was ein Docker-Behälter in sich selbst öffnet.
Zwei Umwege rechnet es zurück: `server/doku/` ist eine Kopie aus `docs/`, und
ein Python-Modul aus `__pycache__` ist seine `.py`.

Braucht root. Während des Laufs nichts anderes im Arbeitsbaum öffnen — es
stünde bei der Probe, die gerade läuft.

Rückgabewert 0 = in Ordnung · 1 = Befund · 2 = nicht gelaufen.
"""
import argparse
import ctypes
import json
import os
import re
import signal
import struct
import subprocess
import sys

HIER = os.path.dirname(os.path.abspath(__file__))
sys.path.insert(0, HIER)
from auswahl import ANWENDUNG, FOLGENLOS, OHNE, PROBEN, VOLL, WURZEL, git, lade, passt, zuordnung  # noqa: E402

MARKE = 'marke-'
OHNE_PROBE = '(vor der ersten Probe)'
KOPF = struct.Struct('=IBBHQii')
PYC_RE = re.compile(r'(?:^|(.*)/)__pycache__/([^/]+?)\.cpython-\d+(?:\.opt-\d)?\.pyc(?:\.\d+)?$')


def zurueckgerechnet(pfad):
    """Der versionierte Pfad hinter einer Kopie."""
    m = PYC_RE.match(pfad)
    if m:
        return f'{m[1]}/{m[2]}.py' if m[1] else f'{m[2]}.py'
    if pfad.startswith('server/doku/'):
        return 'docs/' + pfad[len('server/doku/'):]
    return pfad


def aufzeichnen(ordner, bereit):
    """Läuft als eigener Prozess bis SIGTERM und schreibt dann spur.json."""
    libc = ctypes.CDLL(None, use_errno=True)
    fd = libc.fanotify_init(0x10 | 0x20 | 0x2, os.O_RDONLY)     # unbegrenzte Schlange, nicht blockierend
    if fd < 0 or libc.fanotify_mark(fd, 0x1 | 0x10, ctypes.c_uint64(0x20), -100, WURZEL.encode()) != 0:
        print(f'fanotify geht hier nicht: {os.strerror(ctypes.get_errno())} (root?)', file=sys.stderr)
        return 2
    wurzel, marke = WURZEL + '/', os.path.join(ordner, MARKE)
    spur, jetzt, namen, ende = {}, OHNE_PROBE, {}, []
    signal.signal(signal.SIGTERM, lambda *_: ende.append(1))
    os.write(bereit, b'1')
    os.close(bereit)
    import select
    while True:
        da, _, _ = select.select([fd], [], [], 0.2)
        if not da:
            if ende:
                break
            continue
        try:
            puffer = os.read(fd, 1 << 18)
        except BlockingIOError:
            continue
        ab = 0
        while ab + KOPF.size <= len(puffer):
            laenge, _, _, _, maske, f, pid = KOPF.unpack_from(puffer, ab)
            ab += laenge
            if maske & 0x4000:                                  # Überlauf: dann ist die Spur lückenhaft
                spur.setdefault('(Überlauf)', {})
            if f < 0:
                continue
            try:
                pfad = os.readlink(f'/proc/self/fd/{f}')
            except OSError:
                pfad = ''
            os.close(f)
            if pfad.startswith(marke):
                jetzt = pfad[len(marke):].removesuffix(' (deleted)')
                spur.setdefault(jetzt, {})
                continue
            if not pfad.startswith(wurzel) or pfad.startswith(wurzel + '.git/'):
                continue
            try:
                with open(f'/proc/{pid}/comm', encoding='utf-8') as c:
                    namen[pid] = c.read().strip()
            except OSError:
                pass
            wer = spur.setdefault(jetzt, {}).setdefault(pfad[len(wurzel):], [])
            n = namen.get(pid, '?')
            if n not in wer:
                wer.append(n)
    with open(os.path.join(ordner, 'spur.json'), 'w', encoding='utf-8') as aus:
        json.dump(spur, aus, ensure_ascii=False, indent=1, sort_keys=True)
    return 0


def fahren(ordner, befehl):
    ordner = os.path.realpath(ordner)
    os.makedirs(ordner, exist_ok=True)
    if os.path.commonpath([ordner, WURZEL]) == WURZEL:
        print('Der ORDNER liegt im Arbeitsbaum — der Lauf änderte ihn selbst.', file=sys.stderr)
        return 2
    if os.stat(ordner).st_dev != os.stat(WURZEL).st_dev:
        print('Der ORDNER liegt auf einem anderen Dateisystem — seine Marken kämen nicht an.', file=sys.stderr)
        return 2
    lesen, schreiben = os.pipe()
    kind = os.fork()
    if kind == 0:
        os.close(lesen)
        os.setsid()
        os._exit(aufzeichnen(ordner, schreiben))
    os.close(schreiben)
    if os.read(lesen, 1) != b'1':
        os.waitpid(kind, 0)
        return 2
    rc = subprocess.run(befehl, cwd=WURZEL, env=dict(os.environ, LESESPUR=ordner)).returncode
    os.kill(kind, signal.SIGTERM)
    _, status = os.waitpid(kind, 0)
    if status != 0 or not os.path.isfile(os.path.join(ordner, 'spur.json')):
        print('Die Aufzeichnung endete ohne spur.json.', file=sys.stderr)
        return 2
    print(f'Spur: {ordner}/spur.json', file=sys.stderr)
    return rc


def abgleich(spur, a, versioniert):
    """(befunde, nie) — befunde: (probe, datei, klasse, prozesse) für jede
    gelesene Datei ohne passenden Eintrag; nie: (probe, datei) eingetragen und
    nicht geöffnet. Riegel zählen nicht: Das Tor misst sie selbst."""
    befunde, nie = [], []
    for probe in sorted(spur):
        if probe not in a['proben'] or probe in a['riegel']['proben']:
            continue
        gelesen = {}
        for pfad, wer in spur[probe].items():
            pfad = zurueckgerechnet(pfad)
            if pfad in versioniert and not passt(pfad, ANWENDUNG):
                gelesen.setdefault(pfad, set()).update(wer)
        for pfad in sorted(gelesen):
            klasse, einig, nicht = zuordnung(pfad, a)
            if klasse != VOLL and probe not in einig + nicht:
                befunde.append((probe, pfad, klasse, sorted(gelesen[pfad])))
        for pfad, e in a['zuordnung']['proben'].items():
            if probe in e.get('einig', []) + e.get('nicht_einig', []) and pfad not in gelesen:
                nie.append((probe, pfad))
    return befunde, nie


def auswerten(ordner):
    with open(os.path.join(ordner, 'spur.json'), encoding='utf-8') as f:
        spur = json.load(f)
    a = lade()
    befunde, nie = abgleich(spur, a, set(git('ls-files').splitlines()))
    soll = [p for p in a['proben'] if p not in a['riegel']['proben']]
    fehlt = [p for p in soll if not spur.get(p)]
    for probe, pfad, klasse, wer in befunde:
        print(f'  ! {probe}  {pfad}  ({klasse})  [{", ".join(wer)}]')
    for p in fehlt:
        print(f'  ? {p} — keine Aufzeichnung')
    if '(Überlauf)' in spur:
        print('  ? die Schlange lief über — die Spur ist lückenhaft')
    print(f'{len(soll) - len(fehlt)} von {len(soll)} Proben aufgezeichnet · {len(befunde)} gelesen ohne Eintrag · '
          f'{len(nie)} eingetragen und nicht geöffnet (bleibt stehen: kostet Zeit, nicht Schutz)')
    with open(os.path.join(ordner, 'auswertung.json'), 'w', encoding='utf-8') as f:
        json.dump({'befunde': befunde, 'nie': nie, 'fehlt': fehlt}, f, ensure_ascii=False, indent=1)
    return 1 if befunde or fehlt or '(Überlauf)' in spur else 0


def selbstprobe():
    a = {'proben': {'p': {}, 'r': {}}, 'riegel': {'proben': ['r']},
         'zuordnung': {'folgenlos': ['docs/konzepte/**'], 'voll': ['tools/motor.mjs', 'server/**'],
                       'proben': {'docs/H.md': {'einig': ['p']}, 'tools/x.py': {'einig': ['q'], 'nicht_einig': ['p']},
                                  'tools/y.py': {'einig': ['q']}}}}
    vers = {'docs/H.md', 'docs/konzepte/k.md', 'tools/motor.mjs', 'tools/x.py', 'tools/y.py', 'tools/neu.py',
            'server/a.php', 'tools/u/m.py'}
    f = lambda *pf, probe='p': [(b[1], b[2]) for b in abgleich({probe: {x: ['n'] for x in pf}}, a, vers)[0]]
    faelle = [
        ('eingetragen, auch als nicht_einig -> kein Befund', f('docs/H.md', 'tools/x.py') == []),
        ('Klasse voll und server/ -> kein Befund', f('tools/motor.mjs', 'server/a.php') == []),
        ('folgenlos gelesen -> Befund', f('docs/konzepte/k.md') == [('docs/konzepte/k.md', FOLGENLOS)]),
        ('nur für eine andere Probe eingetragen -> Befund', f('tools/y.py') == [('tools/y.py', PROBEN)]),
        ('ohne Eintrag -> Befund', f('tools/neu.py') == [('tools/neu.py', OHNE)]),
        ('nicht versioniert -> kein Befund', f('tools/tmp.txt') == []),
        ('ein Riegel zählt nicht', f('tools/neu.py', probe='r') == []),
        ('die Kopie unter server/doku/ ist docs/', f('server/doku/konzepte/k.md') == [('docs/konzepte/k.md', FOLGENLOS)]),
        ('ein Modul aus __pycache__ ist seine .py',
         f('tools/u/__pycache__/m.cpython-313.pyc') == [('tools/u/m.py', OHNE)]),
        ('eingetragen und nicht geöffnet wird genannt', ('p', 'docs/H.md') in abgleich({'p': {}}, a, vers)[1]),
    ]
    fehl = 0
    for name, ok in faelle:
        print(f"  [{'ok  ' if ok else 'FEHL'}] {name}")
        fehl += not ok
    print(f'\n{len(faelle)} Fälle, {fehl} Fehlschläge.')
    return 1 if fehl else 0


def main():
    p = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    p.add_argument('was', nargs='?', choices=['fahren', 'auswerten'])
    p.add_argument('ordner', nargs='?')
    p.add_argument('befehl', nargs=argparse.REMAINDER)
    p.add_argument('--selbstprobe', action='store_true')
    args = p.parse_args()
    if args.selbstprobe:
        return selbstprobe()
    befehl = args.befehl[1:] if args.befehl[:1] == ['--'] else args.befehl
    if not args.was or not args.ordner or (args.was == 'fahren' and not befehl):
        p.error('fahren ORDNER -- BEFEHL oder auswerten ORDNER')
    return fahren(args.ordner, befehl) if args.was == 'fahren' else auswerten(args.ordner)


if __name__ == '__main__':
    sys.exit(main())
