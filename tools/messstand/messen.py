"""Der Messstand — Klammer über alle Schritte.

WOFUER. Der Messstand hat Zielzahlen: Suche unter 5 s, Tagesansicht unter
3 s, Backup unter 5 min, Wiederherstellung unter 15 min, Backup-Datei
unter 25 MB, Spuren unter 3 MB je 1000 Einsätzen. Diese Zahlen brauchen zwei
Dinge: einen Bestand, an dem sie gemessen werden können, und einen
Ausgangswert, gegen den sich die Verbesserung halten lässt. Beides stellt
dieses Werkzeug her — reproduzierbar, ohne Handarbeit.

DIE SCHRITTE

  konto        Messstandkonto anlegen (bzw. mit --frisch neu anlegen)
  bestand      Großbestand erzeugen (vervielfaeltigen.py)
  einspielen   Bestand über den REGULAEREN Weg einspielen (einspielen.mjs)
  browser      Browserprobe unter CPU-Drossel (browserprobe.mjs)
  server       Serverprobe: Tabellengrößen, Speicherspitzen (serverprobe.py)
  statistik    Betrieb -> Statistik bei vollem Bestand: drei Reiter, EXPLAIN
  protokoll    Alles zu einem Messprotokoll zusammenfassen

    python3 messen.py                       # alle Schritte
    python3 messen.py --schritte server     # einzeln
    python3 messen.py --frisch              # Konto vorher leeren
    python3 messen.py --frisch --danach-loeschen    # der Prüfstand

KEINE EIGENEN WEGE. Konto anlegen und löschen erledigen die geprüften
Bausteine des Referenzdatensatzes (`einspielen/passwort_setzen.mjs`,
`vergleich/kreislauf.py`). Der Messstand schreibt sich dafür nichts Eigenes —
ein zweiter Weg, der Konten anlegt oder löscht, ist genau der, den niemand
pflegt.

DER RIEGEL LIEGT IN DEN TEILWERKZEUGEN, nicht hier. `einspielen.mjs` weigert
sich, ein anderes als das Messstandkonto zu füllen, und `konto_loeschen()`
weigert sich, ein Konto ohne das Messstand-Präfix zu löschen. Beides schließt
nach innen: Wer nicht positiv feststellen kann, dass nichts kaputtgeht,
bricht ab.
"""
from __future__ import annotations

import argparse
import json
import os
import pathlib
import subprocess
import sys
import time

HIER = pathlib.Path(__file__).resolve().parent
sys.path.insert(0, str(HIER.parents[0] / "referenzdatensatz"))
from demo_zugang import DEMO_PASSWORT  # noqa: E402
WERKZEUGE = HIER.parent
sys.path.insert(0, str(WERKZEUGE / "referenzdatensatz" / "vergleich"))
sys.path.insert(0, str(WERKZEUGE / "referenzdatensatz" / "einspielen"))

PLAYWRIGHT = os.environ.get(
    "PLAYWRIGHT_MODUL", "/opt/node22/lib/node_modules/playwright/index.mjs")

KONTO = os.environ.get("MESSSTAND_KONTO", "messstand@example.invalid")
KONTO_PW = os.environ.get("MESSSTAND_PASSWORT", "messstandpruefung2026")
BACKUP_PW = os.environ.get("MESSSTAND_BACKUP_PASSWORT", DEMO_PASSWORT)
PRAEFIX = "messstand"

ALLE_SCHRITTE = ["konto", "bestand", "einspielen", "browser", "server", "statistik",
                 "protokoll"]


def melde(t: str) -> None:
    print(t, flush=True)


def lauf(befehl: list[str], **kw) -> subprocess.CompletedProcess:
    e = subprocess.run(befehl, text=True, **kw)
    if e.returncode != 0:
        raise RuntimeError(f"{' '.join(befehl[:2])} endete mit {e.returncode}")
    return e


# ------------------------------------------------------------------ Schritte

def schritt_konto(a) -> None:
    import kreislauf
    # Drei Stuecke: Adresse, Passwort, Geheimnis des Zweitfaktors (leer =
    # Umgebung/Sandbox) -- die Form, die `kreislauf.py` erwartet.
    admin = (a.admin_email, a.admin_passwort, a.admin_totp)
    if a.frisch:
        weg = kreislauf.konto_loeschen(a.basis, admin, KONTO, praefix=PRAEFIX)
        melde(f"  Vorhandenes Messstandkonto {'entfernt' if weg else 'nicht vorhanden'}.")
    import sitzung as sitzungsmodul
    s = sitzungsmodul.Sitzung(a.basis).anmelden(*admin)
    if KONTO in s.get("admin_users.php").text:
        melde(f"  Konto {KONTO} besteht bereits.")
    else:
        kreislauf.konto_anlegen(a.basis, admin, KONTO, KONTO_PW)
    grenze_heben()


def konto_entfernen(a) -> None:
    import kreislauf
    melde("[aufräumen]")
    t0 = time.monotonic()
    weg = kreislauf.konto_loeschen(a.basis, (a.admin_email, a.admin_passwort, a.admin_totp),
                                   KONTO, praefix=PRAEFIX)
    melde(f"  Messstandkonto {'entfernt' if weg else 'nicht vorhanden'}. ({time.monotonic() - t0:.1f} s)")


def grenze_heben() -> None:
    """Die Mengengrenze des Messkontos aufheben.

    Der Messstand misst den UNGÜNSTIGSTEN Bestand, nicht einen typischen —
    16 Dateien wachsen über die 5 000 Einsätze der Vorgabe hinaus. Auch
    die Wiederherstellungswege achten die Grenze, und die 16. Datei bekam
    `507 kontingent`. Das Konto bekommt deshalb eine eigene, sehr hohe
    Grenze; gemessen wird weiter die Anlage, nicht die Grenze.
    """
    skript = (
        '$w = getenv("EDOKU_WURZEL"); require_once $w . "/db.php";'
        ' require_once $w . "/konten_einstellungen_lib.php";'
        ' $q = db()->prepare("SELECT id FROM users WHERE email = ?"); $q->execute([getenv("EDOKU_KONTO")]);'
        ' $id = (int)$q->fetchColumn(); if (!$id) { fwrite(STDERR, "Messstandkonto fehlt\\n"); exit(1); }'
        ' db()->prepare("UPDATE users SET grenze_einsaetze = 1000000, grenze_mb = 1000000 WHERE id = ?")->execute([$id]);'
        ' konto_mengen_verwerfen($id);')
    server = WERKZEUGE.parent / "server"
    lauf(["php", "-r", skript],
         env={**os.environ, "EDOKU_WURZEL": str(server), "EDOKU_KONTO": KONTO})
    melde("  Mengengrenze des Messkontos aufgehoben (1 000 000 / 1 000 000 MB).")


def schritt_bestand(a) -> None:
    lauf([sys.executable, str(HIER / "vervielfaeltigen.py"),
          "--einsaetze", str(a.einsaetze),
          "--runden-je-datei", str(a.runden_je_datei),
          "--passwort", BACKUP_PW,
          "--ziel", str(pathlib.Path(a.ausgabe) / "bestand")])


def schritt_einspielen(a) -> None:
    ordner = str(pathlib.Path(a.ausgabe) / "bestand")
    lauf(["node", str(HIER / "einspielen.mjs"), a.basis, ordner,
          str(pathlib.Path(a.ausgabe) / "einspielprotokoll.json")],
         env={**os.environ, "PLAYWRIGHT_MODUL": PLAYWRIGHT,
              "MESSSTAND_KONTO": KONTO, "MESSSTAND_PASSWORT": KONTO_PW,
              "MESSSTAND_BACKUP_PASSWORT": BACKUP_PW})


def ziele_ermitteln() -> dict:
    """Die Gegenstaende der vier S11-Messungen (S11-01). Anlass: Nr. 43.

    WAS. Fuer „Einsatz mit Spur oeffnen" der Einsatz des Messstandkontos mit
    den MEISTEN Spurpunkten; fuer „Diensttag mit Ruhe-Spuren oeffnen" der
    Diensttag mit den meisten Punkten in Ruhe-Segmenten. Beides ist der
    ungünstigste Fall des Bestands, nicht ein typischer: Die Leistungsgrenze
    der Geraetehuellen gilt fuer JEDE Einzelansicht, also muss die teuerste sie
    halten. Die Punktzahl steht mit im Protokoll — eine Zeit ohne den
    Gegenstand daneben waere keine Auskunft (CLAUDE.md 6).

    WARUM HIER UND NICHT IM BROWSER. Die Wahl braucht Punktzahlen ueber den
    ganzen Bestand, und die gibt es nur ueber `spur_zahlen()` — Spuren nur
    ueber `spur_lib.php` (CLAUDE.md 4), auch im Pruefmittel. Dieselbe Funktion
    zaehlt Klartextzahlen je Stueck; die Wahl bleibt dieselbe, und damit
    vergleicht die Messung vorher und nachher denselben Einsatz und denselben Tag.

    ROT, NICHT LEER. Findet sich kein Einsatz mit Spur oder kein Tag mit
    Ruhe-Spur, bricht der Schritt ab, statt die Messung auszulassen.
    """
    skript = r"""
$wurzel = getenv("EDOKU_WURZEL");
require_once $wurzel . "/db.php";
require_once $wurzel . "/spur_lib.php";
$pdo = db();
$q = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$q->execute([getenv("EDOKU_KONTO")]);
$uid = (int)$q->fetchColumn();
if (!$uid) { fwrite(STDERR, "Messstandkonto fehlt\n"); exit(1); }
$m = $pdo->prepare("SELECT id, day_id FROM missions WHERE user_id = ? AND deleted_at IS NULL");
$m->execute([$uid]);
$einsaetze = $m->fetchAll(PDO::FETCH_KEY_PAIR);
$mz = spur_zahlen($pdo, "mission", array_keys($einsaetze));
arsort($mz);
$r = $pdo->prepare("SELECT id, day_id FROM rest_segments
                     WHERE user_id = ? AND deleted_at IS NULL AND day_id IS NOT NULL");
$r->execute([$uid]);
$ruhe = $r->fetchAll(PDO::FETCH_KEY_PAIR);
$rz = spur_zahlen($pdo, "rest", array_keys($ruhe));
$tage = [];
foreach ($rz as $id => $n) {
    $d = (int)$ruhe[$id];
    $tage[$d] = $tage[$d] ?? ["ruhe_punkte" => 0, "ruhe_segmente" => 0];
    $tage[$d]["ruhe_punkte"] += $n;
    $tage[$d]["ruhe_segmente"]++;
}
uasort($tage, fn($a, $b) => $b["ruhe_punkte"] <=> $a["ruhe_punkte"]);
$aus = ["einsaetze_mit_spur" => count(array_filter($mz)), "tage_mit_ruhe" => count($tage)];
if ($mz) {
    $id = (int)array_key_first($mz);
    $aus["einsatz"] = ["id" => $id, "punkte" => (int)$mz[$id]];
    $alle = array_values(array_filter($mz));
    sort($alle);
    $aus["punkte_je_spur_median"] = $alle[intdiv(count($alle), 2)];
}
if ($tage) {
    $d = (int)array_key_first($tage);
    $ids = array_keys(array_filter($einsaetze, fn($t) => (int)$t === $d));
    $aus["tag"] = ["id" => $d] + $tage[$d]
        + ["einsaetze" => count($ids),
           "einsatz_punkte" => array_sum(array_intersect_key($mz, array_flip($ids)))];
}
/* Der Monat mit den meisten Einsaetzen im Jahr des neuesten Diensttags —
 * dasselbe Jahr, das die Browserprobe fuer die Zeitraumuebersicht nimmt. */
$j = $pdo->prepare("SELECT YEAR(MAX(day)) FROM days WHERE user_id = ?");
$j->execute([$uid]);
$jahr = (int)$j->fetchColumn();
$mo = $pdo->prepare("SELECT MONTH(started_at) m, COUNT(*) n FROM missions
                      WHERE user_id = ? AND deleted_at IS NULL AND YEAR(started_at) = ?
                      GROUP BY m ORDER BY n DESC, m LIMIT 1");
$mo->execute([$uid, $jahr]);
if ($zeile = $mo->fetch(PDO::FETCH_ASSOC)) {
    $aus["monat"] = ["jahr" => $jahr, "monat" => (int)$zeile["m"], "einsaetze" => (int)$zeile["n"]];
}
echo json_encode($aus), "\n";
"""
    server = WERKZEUGE.parent / "server"
    e = subprocess.run(["php", "-r", skript], capture_output=True, text=True,
                       env={**os.environ, "EDOKU_WURZEL": str(server), "EDOKU_KONTO": KONTO})
    if e.returncode != 0:
        raise RuntimeError(f"Ziele der S11-Messungen: {e.stderr.strip()[:400]}")
    ziele = json.loads(e.stdout)
    if "einsatz" not in ziele or "tag" not in ziele or "monat" not in ziele:
        raise RuntimeError(f"Ziele der S11-Messungen unvollstaendig: {ziele}")
    melde(f"  Einsatz {ziele['einsatz']['id']} ({ziele['einsatz']['punkte']} Punkte, "
          f"Median aller Spuren {ziele['punkte_je_spur_median']}); "
          f"Diensttag {ziele['tag']['id']} ({ziele['tag']['ruhe_segmente']} Ruhe-Segmente, "
          f"{ziele['tag']['ruhe_punkte']} Ruhe-Punkte, {ziele['tag']['einsaetze']} Einsaetze); "
          f"Monat {ziele['monat']['monat']:02d}/{ziele['monat']['jahr']} ({ziele['monat']['einsaetze']} Einsaetze)")
    return ziele


def schritt_browser(a) -> None:
    ziele = ziele_ermitteln()
    lauf(["node", str(HIER / "browserprobe.mjs"), a.basis,
          str(pathlib.Path(a.ausgabe) / "browserprobe.json"), str(a.drossel)],
         env={**os.environ, "PLAYWRIGHT_MODUL": PLAYWRIGHT,
              "MESSSTAND_KONTO": KONTO, "MESSSTAND_PASSWORT": KONTO_PW,
              "MESSSTAND_BACKUP_PASSWORT": BACKUP_PW,
              "MESSSTAND_ZIELE": json.dumps(ziele),
              "MESSSTAND_WIEDERHOLUNGEN": str(a.wiederholungen),
              # Anlass: Nr. 569 -- einzelne Browserschritte, auf Wunsch mit
              # CPU-Profil; was ausgelassen wird, sagt die Probe selbst.
              "MESSSTAND_NUR": a.nur, "MESSSTAND_PROFIL": a.profil})


def schritt_server(a) -> None:
    lauf([sys.executable, str(HIER / "serverprobe.py"),
          "--ausgabe", str(pathlib.Path(a.ausgabe) / "serverprobe.json")])


# Ziel des Schritts `statistik`.
STATISTIK_ZIEL_S = 1.0


def schritt_statistik(a) -> None:
    """Betrieb -> Statistik bei vollem Bestand (P5c/AP7). Anlass: Nr. 295.

    WAS. Die drei Reiter der Seite, je dreimal abgerufen als BetreiberIn;
    gezaehlt wird der Median. Ziel: jeder unter einer Sekunde bei 5000
    Einsaetzen. Dazu `EXPLAIN` fuer die beiden Abfragen,
    die ueber alle Konten laufen -- aus `statistik_lib.php`, also GENAU die
    der Seite, nicht eine nachgeschriebene.

    WARUM HIER UND NICHT IN DER SERVERPROBE. Die Seite zaehlt ueber ALLE
    Konten; erst der Grossbestand des Messstandkontos macht aus ihr eine
    Frage nach den Kosten. Ohne ihn misst der Schritt 200 Einsaetze.

    ROT, NICHT NUR NOTIERT. Ein Reiter ueber der Zielzahl, ein Reiter, der
    nicht der verlangte ist (Anmeldeseite statt Statistik), oder ein Plan
    ohne den Index `idx_missions_started` bricht ab -- sonst stuende eine
    gruene Zahl ohne Gegenstand im Bericht.

    WELCHER PLAN VERLANGT WIRD, HAENGT AM ANTEIL. Die Herkunft
    liest 30 Tage -- dort MUSS der Index gewaehlt sein. Die Fensterabfrage
    liest ein ganzes Jahr, und der Messstandbestand liegt fast ganz darin
    (gemessen 24.09.2026: 4832 von 5366, 90 %); ein Tabellenscan ist dann
    billiger, und MariaDB waehlt ihn zu Recht. Verlangt wird dort nur, dass
    der Index zur Wahl steht (`possible_keys`); der Anteil steht im Bericht.

    AUCH DER EIGENE ZEITRAUM. Die drei Reiter noch
    einmal mit `von`/`bis` ueber die letzten 90 Tage -- dieselbe Zielzahl --,
    und `EXPLAIN` fuer die zwei Abfragen, die dann laufen
    (`statistik_zeitraum_sql()`, `statistik_herkunft_sql()` mit Grenzen). Dort
    MUSS der Index gewaehlt sein: 90 Tage sind ein Viertel des Jahres, und
    ein Tabellenscan waere der Fehler, den der Index verhindern soll.
    Dazu die Abfrage der Diagramme (`statistik_stunden_sql()`),
    ebenfalls mit gewaehltem Index.
    """
    import sitzung as sitzungsmodul
    s = sitzungsmodul.Sitzung(a.basis).anmelden(a.admin_email, a.admin_passwort,
                                                a.admin_totp)
    aus: dict = {"ziel_s": STATISTIK_ZIEL_S, "reiter": {}, "explain": {}}
    fehler: list[str] = []
    heute = time.strftime("%Y-%m-%d")
    von = time.strftime("%Y-%m-%d", time.localtime(time.time() - 89 * 86400))
    eigen = f"&von={von}&bis={heute}"
    for r, text in (("nutzer", "NutzerInnen"), ("einsaetze", "Einsätze"),
                    ("geraete", "Geräte")):
        for name, zusatz in ((r, ""), (f"{r}+zeitraum", eigen)):
            zeiten = []
            for _ in range(3):
                t0 = time.monotonic()
                antwort = s.get(f"betrieb_statistik.php?r={r}{zusatz}")
                zeiten.append(time.monotonic() - t0)
                # Der Reiter traegt den Zeitraum in seiner Adresse.
                kopf = (f'class="reiter-punkt aktiv" href="?r={r}{zusatz.replace("&", "&amp;")}"'
                        f' aria-current="page">')
                ist_aktiv = (kopf + text + '<') in antwort.text \
                    or (kopf + '<span>' + text + '</span>') in antwort.text
                gemeint = not zusatz or 'Einsätze im Zeitraum' in antwort.text
                if antwort.status_code != 200 or not ist_aktiv or not gemeint:
                    fehler.append(f"Reiter {name}: HTTP {antwort.status_code}, "
                                  f"{'Reiter aktiv' if ist_aktiv else 'nicht der Reiter'}"
                                  f"{'' if gemeint else ', kein eigener Zeitraum'}")
                    break
            median = sorted(zeiten)[len(zeiten) // 2]
            aus["reiter"][name] = {"median_s": round(median, 3),
                                   "zeiten_s": [round(z, 3) for z in zeiten]}
            melde(f"  Reiter {name}: {median:.3f} s (Median aus {len(zeiten)})")
            if median >= STATISTIK_ZIEL_S:
                fehler.append(f"Reiter {name}: {median:.3f} s, Ziel unter {STATISTIK_ZIEL_S} s")

    skript = r"""
$wurzel = getenv("EDOKU_WURZEL");
require_once $wurzel . "/db.php";
require_once $wurzel . "/demo_lib.php";
require_once $wurzel . "/statistik_lib.php";
$pdo = db();
$demo = (int)(demo_id() ?? 0);
$aus = ["einsaetze_im_bestand" => (int)$pdo->query("SELECT COUNT(*) FROM missions")->fetchColumn(),
        "im_laengsten_fenster" => (int)$pdo->query("SELECT COUNT(*) FROM missions
            WHERE started_at >= UTC_TIMESTAMP() - INTERVAL " . max(array_keys(STAT_FENSTER_EINSAETZE)) . " DAY
              AND started_at <= UTC_TIMESTAMP()")->fetchColumn()];
$fest = statistik_zeitraum([]);
$eigen = statistik_zeitraum(["von" => getenv("EDOKU_VON"), "bis" => getenv("EDOKU_BIS")]);
if ($eigen["art"] !== "eigen") { fwrite(STDERR, "Zeitraum ungueltig\n"); exit(1); }
foreach (["fenster" => [statistik_einsaetze_sql(), $fest],
          "herkunft" => [statistik_herkunft_sql($fest), $fest],
          "zeitraum" => [statistik_zeitraum_sql($eigen), $eigen],
          "herkunft_zeitraum" => [statistik_herkunft_sql($eigen), $eigen],
          "stunden_zeitraum" => [statistik_stunden_sql($eigen), $eigen]] as $n => [$sql, $z]) {
    $st = $pdo->prepare("EXPLAIN " . $sql);
    $st->execute(array_merge([$demo], statistik_bedingung_werte($z)));
    $aus[$n] = $st->fetchAll(PDO::FETCH_ASSOC);
}
echo json_encode($aus, JSON_UNESCAPED_UNICODE), "\n";
"""
    server = WERKZEUGE.parent / "server"
    e = subprocess.run(["php", "-r", skript], capture_output=True, text=True,
                       env={**os.environ, "EDOKU_WURZEL": str(server),
                            "EDOKU_VON": von, "EDOKU_BIS": heute})
    if e.returncode != 0:
        raise RuntimeError(f"EXPLAIN gescheitert: {e.stderr.strip()[:400]}")
    erkl = json.loads(e.stdout)
    aus["einsaetze_im_bestand"] = erkl["einsaetze_im_bestand"]
    aus["im_laengsten_fenster"] = erkl["im_laengsten_fenster"]
    # Herkunft und eigener Zeitraum: der Index muss GEWAEHLT sein; Fenster:
    # er muss zur Wahl stehen (siehe oben).
    for name, feld in (("fenster", "possible_keys"), ("herkunft", "key"),
                       ("zeitraum", "key"), ("herkunft_zeitraum", "key"),
                       ("stunden_zeitraum", "key")):
        zeilen = erkl[name]
        schluessel = [str(z.get("key") or "") for z in zeilen]
        moeglich = ",".join(str(z.get("possible_keys") or "") for z in zeilen)
        aus["explain"][name] = zeilen
        melde(f"  EXPLAIN {name}: key={','.join(schluessel) or '—'}, "
              f"rows={','.join(str(z.get('rows')) for z in zeilen)}, possible_keys={moeglich or '—'}")
        gefunden = ",".join(str(z.get(feld) or "") for z in zeilen)
        if "idx_missions_started" not in gefunden:
            fehler.append(f"EXPLAIN {name}: idx_missions_started nicht in {feld} ({gefunden or 'leer'})")
    anteil = aus["im_laengsten_fenster"] * 100 // max(1, aus["einsaetze_im_bestand"])
    melde(f"  Bestand: {aus['einsaetze_im_bestand']} Einsätze in der Anlage, "
          f"{aus['im_laengsten_fenster']} im längsten Fenster ({anteil} %)")
    ziel = pathlib.Path(a.ausgabe) / "statistik.json"
    ziel.write_text(json.dumps(aus, ensure_ascii=False, indent=2) + "\n", "utf-8")
    if fehler:
        raise RuntimeError("Statistik: " + "; ".join(fehler))


def schritt_protokoll(a) -> None:
    ordner = pathlib.Path(a.ausgabe)
    zusammen: dict = {"gemessen_am": time.strftime("%Y-%m-%dT%H:%M:%S%z"),
                      "basis": a.basis, "konto": KONTO, "drossel": a.drossel}
    for name, datei in (("bestand", "bestand/verzeichnis.json"),
                        ("einspielen", "einspielprotokoll.json"),
                        ("browser", "browserprobe.json"),
                        ("server", "serverprobe.json"),
                        ("statistik", "statistik.json")):
        p = ordner / datei
        zusammen[name] = json.loads(p.read_text("utf-8")) if p.exists() else None
        if zusammen[name] is None:
            melde(f"  {datei} fehlt — dieser Teil steht im Protokoll als null.")
    ziel = ordner / "messprotokoll.json"
    ziel.write_text(json.dumps(zusammen, ensure_ascii=False, indent=2) + "\n", "utf-8")
    melde(f"  Messprotokoll: {ziel}")


def main() -> int:
    p = argparse.ArgumentParser(description=__doc__,
                                formatter_class=argparse.RawDescriptionHelpFormatter)
    p.add_argument("--basis", default="https://127.0.0.1:8443")
    p.add_argument("--schritte", default=",".join(ALLE_SCHRITTE))
    p.add_argument("--ausgabe", default="/tmp/messstand")
    p.add_argument("--einsaetze", type=int, default=5000)
    p.add_argument("--runden-je-datei", type=int, default=3)
    p.add_argument("--drossel", type=int, default=6)
    # Laeufe je Einzelansicht der Huellen-Messungen; gezaehlt wird der Median.
    # Die Massenwege laufen einmal.
    p.add_argument("--wiederholungen", type=int, default=5)
    p.add_argument("--nur", default="",
                   help="Schritt browser: nur Schritte, deren Name einen dieser "
                        "Teile trägt (Komma), z. B. 'Backup,GPX' -- der Rest wird "
                        "ausgelassen und so genannt")
    p.add_argument("--profil", default="",
                   help="Schritt browser: Verzeichnis für ein CPU-Profil je Schritt "
                        "(kostet Zeit -- keine Vergleichszahl)")
    p.add_argument("--frisch", action="store_true",
                   help="Messstandkonto vorher löschen (nur mit Präfix "
                        f"'{PRAEFIX}')")
    # DER PRÜFSTAND RÄUMT AUF: Nach dem Messstand laufen Bildproben, und mit
    # dem Konto stünden 5 000 Einsätze auf den Seiten der Verwaltung.
    p.add_argument("--danach-loeschen", action="store_true",
                   help="Messstandkonto am Ende löschen, auch nach einem Fehler")
    p.add_argument("--admin-email", default="admin@example.invalid")
    p.add_argument("--admin-passwort", default="pruefstandzugang2026")
    # Das Geheimnis des Zweitfaktors -- derselbe Schalter
    # wie in `kreislauf.py`: leer heisst `NADOKU_TOTP`, sonst das der Sandbox.
    # Der Schritt `konto` meldet sich bis zu dreimal als Admin an; jede
    # Anmeldung verbraucht einen Zeitschritt, die dritte wartet deshalb
    # womoeglich bis zu 30 s (Kopf von `tools/zweitfaktor/totp.php`).
    p.add_argument("--admin-totp", default="",
                   help="Geheimnis des Zweitfaktors des Admin-Kontos (Base32)")
    a = p.parse_args()

    pathlib.Path(a.ausgabe).mkdir(parents=True, exist_ok=True)
    schritte = [x.strip() for x in a.schritte.split(",") if x.strip()]
    unbekannt = [x for x in schritte if x not in ALLE_SCHRITTE]
    if unbekannt:
        p.error(f"Unbekannte(r) Schritt(e): {', '.join(unbekannt)}")

    funktionen = {"konto": schritt_konto, "bestand": schritt_bestand,
                  "einspielen": schritt_einspielen, "browser": schritt_browser,
                  "server": schritt_server, "statistik": schritt_statistik,
                  "protokoll": schritt_protokoll}
    try:
        for name in schritte:
            melde(f"[{name}]")
            t0 = time.monotonic()
            funktionen[name](a)
            melde(f"  ({time.monotonic() - t0:.1f} s)")
    finally:
        if a.danach_loeschen:
            konto_entfernen(a)
    return 0


if __name__ == "__main__":
    sys.exit(main())
