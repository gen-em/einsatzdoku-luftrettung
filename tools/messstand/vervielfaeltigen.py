"""Aus einem Referenz-Backup einen Großbestand bauen.

WOFUER. Die Anwendung verspricht, dass 5000 Einsätze in einem Konto tragen. Diese
Zusage lässt sich nur an 5000 Einsätzen prüfen, und die muss jemand herstellen
können — reproduzierbar, ohne Handarbeit und ohne an der Prüfschicht vorbei.

DER WEG. Das Referenz-Backup wird geöffnet, ihre Nutzlast **r-mal** mit
versetzten Zeiten und eigenen Kennungen vervielfältigt und als Folge
mehrteiliger `.edbak`-Dateien (Fassung 4, Nutzlast 13) wieder versiegelt.
Der Einspielweg nimmt nur Nutzlast 13. Eingespielt werden sie über
den **regulären** Wiederherstellungsweg im Browser (`einspielen.mjs`) — kein
SQL, kein Sonderendpunkt. Was dabei entsteht, ist damit ein
Bestand, den die Anwendung selbst so angelegt hätte.

WARUM NICHT EINFACH SQL. Weil ein per SQL erzeugter Bestand die Frage nicht
beantwortet, die der Messstand stellt. Er misst nicht nur „wie schnell ist die
Suche bei 5000 Einsätzen", sondern auch „kommen 5000 Einsätze überhaupt durch
den Einspielweg" — und die zweite Antwort ist die interessantere.

WIE DER VERSATZ GEWAEHLT IST. Jede Runde verschiebt **alle** Zeitangaben um
`-runde × abstand` Tage und zusätzlich um `+runde` Minuten. Beides zusammen
ist nötig:

  * Die Tage sorgen dafür, dass der Bestand in die Vergangenheit wächst. Das
    ist kein Schönheitsgrund: Die Ausdünnung greift sechs Monate
    nach Einsatzende, und ein Bestand, der nur in der Zukunft liegt, ließe
    der Ausdünnung nichts zu tun.
  * Die Minuten sorgen dafür, dass zwei Runden einander nicht auffressen. Die
    Wiedererkennung des Einspielwegs kennt zwei Schritte (`backup_lib.php`):
    Schritt 1 sucht über die Einsatzkennungen — die sind hier je Runde eigen,
    also findet er nichts. Schritt 2 ist ein Fingerabdruck aus **Datum,
    Beginn, Ende, Art, Rettungsmittel und Station**. Landeten zwei Runden auf
    demselben Datum und derselben Uhrzeit, verschmölzen ihre Diensttage zu
    einem — aus 5000 Einsätzen würden stillschweigend weniger. Eine Minute
    Unterschied schließt das aus, ohne die Zeiten unkenntlich zu machen.

Die Referenz spannt vom 17.01. bis zum 27.12.2026, also 344 Tage. Der Abstand
zwischen zwei Runden ist mit drei Tagen bewusst KLEINER: Die Runden sollen
sich überlagern, sonst reichte der Bestand über Jahrzehnte und die
Zeitstempel liefen aus dem Wertebereich der Spurzeiten (`INT UNSIGNED`,
Unix-Epoche; `track_stuecke.ts_von`/`ts_bis`).

WAS NICHT VERVIELFAELTIGT WIRD: die Stammdaten (Standorte, Rettungsmittel,
Besatzungen, Zielkliniken) und die Kontoangaben. Sie stehen in jeder Datei
gleich; der Einspielweg erkennt sie wieder und legt sie genau einmal an. Das
ist gewollt — ein Konto mit 5000 Einsätzen hat nicht 5000 Standorte.

UND DER PAPIERKORB BLEIBT DRAUSSEN. Das war nicht der erste Entwurf, und der
Grund ist eine gemessene Überraschung: Der erste Lauf meldete 5046 Einsätze
und legte 4744 an — 302 fehlten, ab Runde 26 dreizehn je Runde.

Die Ursache ist die Regel D1 des Einspielwegs, und sie ist richtig so: Ein in
der Datei AKTIVER Diensttag, dessen Datum im Zielkonto einen Tag im Papierkorb
trifft, wird übersprungen ("Ablehnen statt Zurückholen", `backup_lib.php`).
Die Referenz trägt einen Diensttag im Papierkorb; vervielfältigt trägt ihn
jede Runde. Bei drei Tagen Versatz landen spätere Runden mit ihren aktiven
Tagen zwangsläufig auf den Papierkorbdaten früherer — und verlieren sie
mitsamt ihren Einsätzen.

Der Papierkorb ist für einen MENGENPRUEFSTAND ohnehin nicht die Frage: Was
er beim Sichern und Zurückspielen bedeutet, prüfen der Kreislauf und
`tools/proben/wiederherstellung/`, und die tun es gründlicher, als ein
58-fach kopierter Papierkorb es je könnte. Hier gilt deshalb: gelöschte Tage,
Einsätze und Ruhesegmente werden NICHT mitvervielfältigt. Damit trägt jede
Runde genau 104 Einsätze, 118 Ruhesegmente und 21 Diensttage (Referenz vom
19.10.2026; mit der vom August waren es 82, 95 und 15) — eine Zahl, die sich
vorher ausrechnen und hinterher nachzählen lässt. Genau das tut
`einspielen.mjs`.

AUFRUF

    python3 vervielfaeltigen.py --einsaetze 5000 --ziel /tmp/messstand
    python3 vervielfaeltigen.py --runden-je-datei 2      # kleinere Pakete

Wie viele Einsätze in eine Datei gehen, entschied bei der einteiligen Datei
`post_max_size` des Zielservers: Sie ging am Stück hinauf
(rund 28 KB je Einsatz, bei 8 MB also rund 280 Einsätze). Seit Fassung 4
schickt der Browser Kopf, Fenster zu 250 Einträgen und Spurteile einzeln;
die Grenze trifft nur noch das einzelne Teil. Der Vorgabewert bleibt bei drei
Runden je Datei, damit eine Datei mehrere Eintragsfenster trägt und das
Einspielen in Fenstern gemessen wird — gemessen am 19.10.2026: 312 Einsätze,
192 303 Punkte, 8 Teile, 2,30 MB.
"""
from __future__ import annotations

import argparse
import datetime as dt
import json
import pathlib
import re
import sys

HIER = pathlib.Path(__file__).resolve().parent
sys.path.insert(0, str(HIER.parents[0] / "referenzdatensatz"))
from demo_zugang import DEMO_PASSWORT  # noqa: E402
sys.path.insert(0, str(HIER))
from edbak import lesen_edbak, schreiben_edbak_v4, rundlauf_pruefen_v4  # noqa: E402

# Wie im Browser (`einstellungen.php`): 250 Eintraege je Eintragsteil, ein
# Spurteil schliesst nach rund 50 000 Punkten.
EINTRAEGE_JE_TEIL = 250
PUNKTE_JE_SPURTEIL = 50_000

# Zeitangaben der Nutzlast. AUSDRUECKLICH AUFGEZAEHLT und nicht geraten:
# Ein Werkzeug, das jede Zeichenkette verschiebt, die nach einem Datum
# aussieht, verschiebt irgendwann auch ein Geburtsdatum (`pat.dob`) oder
# einen Freitext — und das fiele niemandem auf.
ZEITFELDER_TAG = ("started_at", "ended_at", "deleted_at")
ZEITFELDER_EINSATZ = ("started_at", "ended_at", "created_at", "deleted_at")
ZEITFELDER_RUHE = ("started_at", "ended_at", "deleted_at")

_DT = "%Y-%m-%d %H:%M:%S"
_TAG = "%Y-%m-%d"


def _verschieben(wert, delta: dt.timedelta):
    """Eine Zeitangabe verschieben. `None` bleibt `None`."""
    if wert is None or wert == "":
        return wert
    text = str(wert)
    for form in (_DT, _TAG):
        try:
            neu = dt.datetime.strptime(text, form) + delta
            return neu.strftime(form)
        except ValueError:
            continue
    raise ValueError(f"Unerwartete Zeitangabe: {text!r}")


def _kennung(alt: str, runde: int) -> str:
    """Kennung je Runde eindeutig machen, ohne ihre Form zu verlieren.

    Die Kennungen der Uhr haben die Form `m-<geraet>-<zahl>` bzw.
    `r-…`, `d-…` (JSON-Vertrag). Der Rundenzusatz hängt sich hinten an, damit
    Präfix und Gerätenummer lesbar bleiben — wer im Bestand sucht, soll noch
    erkennen, woher ein Datensatz stammt. `validate_lib` prüft die Länge
    (64 Zeichen), nicht die Form.
    """
    return f"{alt}-v{runde:03d}"


def _aktiv(eintrag: dict) -> bool:
    """Steht der Eintrag im Papierkorb? Siehe Kopfkommentar, Abschnitt
    „UND DER PAPIERKORB BLEIBT DRAUSSEN"."""
    return (eintrag.get("deleted_at") or None) is None


def runde_bauen(quelle: dict, runde: int, abstand_tage: int) -> dict:
    """Eine verschobene Kopie von Tagen, Einsätzen und Ruhesegmenten.

    Gelöschte Einträge bleiben draußen; welche Tagesnummern damit wegfallen,
    merkt sich `entfallene_tage`, damit auch die daran hängenden Einsätze und
    Ruhesegmente gehen — ein Einsatz ohne Diensttag wäre verwaist, und der
    Einspielweg würde ihn ohnehin ablehnen.
    """
    delta = dt.timedelta(days=-runde * abstand_tage, minutes=runde)
    tage, einsaetze, ruhe = [], [], []
    entfallene_tage = {int(t["id"]) for t in quelle["days"] if not _aktiv(t)}

    for t in quelle["days"]:
        if not _aktiv(t):
            continue
        n = json.loads(json.dumps(t))          # tiefe Kopie, ohne copy-Import
        n["day"] = _verschieben(n["day"], delta)
        for f in ZEITFELDER_TAG:
            if f in n:
                n[f] = _verschieben(n[f], delta)
        # Die Dienstkennungen der Uhr müssen je Runde eigen sein, sonst
        # ordnet der Einspielweg die Runde einem fremden Tag zu.
        for ref in (n.get("refs") or []):
            if ref.get("day_ref"):
                ref["day_ref"] = _kennung(ref["day_ref"], runde)
        # Die Tagesnummer ist der Anker, über den die Einsätze der Datei auf
        # ihren Tag zeigen. Sie muss innerhalb der DATEI eindeutig sein.
        n["id"] = runde * 100000 + int(n["id"])
        tage.append(n)

    for m in quelle["missions"]:
        if not _aktiv(m) or int(m.get("day_id") or 0) in entfallene_tage:
            continue
        n = json.loads(json.dumps(m))
        n["client_ref"] = _kennung(n["client_ref"], runde)
        n["day_id"] = runde * 100000 + int(n["day_id"])
        for f in ZEITFELDER_EINSATZ:
            if f in n:
                n[f] = _verschieben(n[f], delta)
        for p in (n.get("phases") or []):
            p["occurred_at"] = _verschieben(p.get("occurred_at"), delta)
        for rea in (n.get("resus") or []):
            rea["started_at"] = _verschieben(rea.get("started_at"), delta)
            for e in (rea.get("events") or []):
                e["occurred_at"] = _verschieben(e.get("occurred_at"), delta)
        # Spurpunkte: [seq, lat, lon, ele, ts] — nur der Zeitstempel wandert.
        # Die Koordinaten bleiben, wo sie sind: Ein Bestand, der über die
        # halbe Alpenkette verstreut wäre, misst nichts Besseres, und die
        # Ausduennung rechnet dann an einer Geometrie, die es nicht gibt.
        sek = int(delta.total_seconds())
        for pt in (n.get("track") or []):
            pt[4] = int(pt[4]) + sek
        # Sperrvermerke des Schnitts (Nutzlast 9). Sie kämen über die
        # tiefe Kopie oben unverändert mit — mit der `quelle_ref` der Runde 0
        # und einem Zeitfenster, das um `delta` danebenläge, während die Spur
        # wandert. Beim Einspielen zeigten dann alle Runden auf DIESELBE
        # Quelle oder es würde alles verworfen; beides verfälscht genau die
        # Zahlen, für die dieser Bestand da ist.
        for c in (n.get("schnitte") or []):
            c["quelle_ref"] = _kennung(c["quelle_ref"], runde)
            c["von_ts"] = int(c["von_ts"]) + sek
            c["bis_ts"] = int(c["bis_ts"]) + sek
        einsaetze.append(n)

    for r in quelle["rest_segments"]:
        if not _aktiv(r) or int(r.get("day_id") or 0) in entfallene_tage:
            continue
        n = json.loads(json.dumps(r))
        n["client_ref"] = _kennung(n["client_ref"], runde)
        n["day_id"] = runde * 100000 + int(n["day_id"])
        for f in ZEITFELDER_RUHE:
            if f in n:
                n[f] = _verschieben(n[f], delta)
        sek = int(delta.total_seconds())
        for pt in (n.get("track") or []):
            pt[4] = int(pt[4]) + sek
        # Die Loeschvermerke (Nutzlast 13) wandern mit der Spur, aus demselben
        # Grund wie die Schnitte oben. Bis KA-14 blieben sie in der Zeit der
        # Runde 0 stehen; das fiel erst auf, als die Weiche umlag: Eine Spur
        # mit Luecke gilt in Fassung 2 nur mit einem Vermerk, der die Luecke
        # deckt, und das Einspielen lehnt sie sonst ab (F-KA-122).
        for lv in (n.get("loeschungen") or []):
            lv["von_ts"] = int(lv["von_ts"]) + sek
            lv["bis_ts"] = int(lv["bis_ts"]) + sek
        ruhe.append(n)

    return {"days": tage, "missions": einsaetze, "rest_segments": ruhe}


def main() -> int:
    p = argparse.ArgumentParser(description=__doc__,
                                formatter_class=argparse.RawDescriptionHelpFormatter)
    p.add_argument("--quelle", default=None,
                   help="Referenz-.edbak (Vorgabe: die eine in referenzdatensatz/referenz/)")
    p.add_argument("--passwort", default=DEMO_PASSWORT)
    p.add_argument("--einsaetze", type=int, default=5000,
                   help="Zielzahl der Einsätze (Vorgabe 5000, Zielmaß Z1)")
    p.add_argument("--runden-je-datei", type=int, default=3,
                   help="Runden je .edbak. 3 Runden = 312 Einsätze, "
                        "≈ 2,3 MB in 8 Teilen (Fassung 4).")
    p.add_argument("--abstand-tage", type=int, default=3,
                   help="Um wie viele Tage jede Runde nach hinten rückt")
    p.add_argument("--ziel", default="/tmp/messstand/bestand")
    a = p.parse_args()

    quelle = a.quelle
    if quelle is None:
        ordner = HIER.parents[0] / "referenzdatensatz" / "referenz"
        treffer = sorted(ordner.glob("*.edbak"))
        if len(treffer) != 1:
            print(f"In {ordner} liegen {len(treffer)} .edbak-Dateien — "
                  "erwartet wird genau eine. Pfad mit --quelle angeben.",
                  file=sys.stderr)
            return 2
        quelle = str(treffer[0])

    print(f"Quelle: {quelle}")
    ref = lesen_edbak(quelle, a.passwort)
    ref.pop("$container", None)

    # Die Rundenzahl rechnet mit dem, was eine Runde WIRKLICH trägt.
    # Der erste Entwurf nahm `len(ref["missions"])` = 87 — die Zahl VOR dem
    # Aussortieren des Papierkorbs. Bestellt waren 5000 Einsätze, geliefert
    # wurden 4756: 58 Runden zu 82 statt zu 87. Eine Zielzahl, die um 5 %
    # danebenliegt, ist keine Zielzahl.
    probe = runde_bauen(ref, 0, a.abstand_tage)
    je_runde = len(probe["missions"])
    punkte_je_runde = (sum(len(m.get("track") or []) for m in probe["missions"])
                       + sum(len(r.get("track") or []) for r in probe["rest_segments"]))
    runden = -(-a.einsaetze // je_runde)          # aufrunden
    print(f"  {je_runde} Einsätze, {len(probe['rest_segments'])} Ruhesegmente, "
          f"{punkte_je_runde} Spurpunkte je Runde (Papierkorb aussortiert)")
    print(f"  {runden} Runden für {a.einsaetze} Einsätze "
          f"→ {runden * je_runde} Einsätze, {runden * punkte_je_runde} Spurpunkte")

    ziel = pathlib.Path(a.ziel)
    ziel.mkdir(parents=True, exist_ok=True)
    for alt in ziel.glob("bestand-*.edbak"):
        alt.unlink()

    verzeichnis = []
    datei_nr = 0
    for anfang in range(0, runden, a.runden_je_datei):
        gruppe = range(anfang, min(anfang + a.runden_je_datei, runden))
        kopf = {k: v for k, v in ref.items()
                if k not in ("days", "missions", "rest_segments")}
        kopf["version"] = 13
        kopf["days"], einsaetze, ruhe = [], [], []
        for r in gruppe:
            teil = runde_bauen(ref, r, a.abstand_tage)
            kopf["days"] += teil["days"]
            einsaetze += teil["missions"]
            ruhe += teil["rest_segments"]

        # SPUREN IN EIGENE TEILE (Nutzlast 13). Jeder Eintrag mit Punkten
        # bekommt eine `spur_ref`; seine Punkte wandern als Punktliste in ein
        # Spurteil, Stufe und Originalzahl aus dem Eintrag mit. Ein Eintrag
        # ohne Punkte traegt keinen Verweis — wie im Browser.
        spurteile, laufend, laufende_punkte, ref_nr, punkte_ges = [], [], 0, 0, 0
        for obj in einsaetze + ruhe:
            punkte = obj.pop("track", None) or []
            obj.pop("spur_ref", None)
            if not punkte:
                continue
            ref_nr += 1
            obj["spur_ref"] = ref_nr
            obj["n"] = len(punkte)
            laufend.append({"spur_ref": ref_nr, "punkte": punkte, "stufe": obj.get("stufe"),
                            "n_original": obj.get("n_original"), "n": len(punkte)})
            laufende_punkte += len(punkte)
            punkte_ges += len(punkte)
            if laufende_punkte >= PUNKTE_JE_SPURTEIL:
                spurteile.append({"spuren": laufend})
                laufend, laufende_punkte = [], 0
        if laufend:
            spurteile.append({"spuren": laufend})
        eintraege = [("missions", m) for m in einsaetze] + [("rest_segments", x) for x in ruhe]
        kopf["eintraege_gesamt"] = len(eintraege)
        eintragsteile = []
        for ab in range(0, len(eintraege), EINTRAEGE_JE_TEIL):
            fenster = {"missions": [], "rest_segments": []}
            for art, obj in eintraege[ab:ab + EINTRAEGE_JE_TEIL]:
                fenster[art].append(obj)
            eintragsteile.append(fenster)

        datei_nr += 1
        name = f"bestand-{datei_nr:03d}.edbak"
        roh = schreiben_edbak_v4(kopf, eintragsteile, spurteile, a.passwort)
        # Erst pruefen, dann ablegen: der unabhaengige Leser oeffnet die
        # Datei und zaehlt Einsaetze, Ruhesegmente und Punkte nach.
        rundlauf_pruefen_v4(roh, a.passwort, len(einsaetze), len(ruhe), punkte_ges)
        (ziel / name).write_bytes(roh)
        eintrag = {"datei": name, "runden": list(gruppe),
                   "einsaetze": len(einsaetze),
                   "ruhesegmente": len(ruhe),
                   "diensttage": len(kopf["days"]),
                   "spurpunkte": punkte_ges,
                   "teile": 1 + len(eintragsteile) + len(spurteile),
                   "dateigroesse": len(roh)}
        verzeichnis.append(eintrag)
        print(f"  {name}: {eintrag['einsaetze']} Einsätze, "
              f"{eintrag['spurpunkte']} Punkte, {len(roh)/1024/1024:.2f} MB")

    (ziel / "verzeichnis.json").write_text(
        json.dumps({"quelle": quelle, "passwort_hinweis": "wie die Referenz",
                    "abstand_tage": a.abstand_tage,
                    "einsaetze_gesamt": sum(v["einsaetze"] for v in verzeichnis),
                    "spurpunkte_gesamt": sum(v["spurpunkte"] for v in verzeichnis),
                    "dateien": verzeichnis}, ensure_ascii=False, indent=2) + "\n",
        "utf-8")
    print(f"\n{len(verzeichnis)} Dateien in {ziel}, "
          f"{sum(v['einsaetze'] for v in verzeichnis)} Einsätze, "
          f"{sum(v['spurpunkte'] for v in verzeichnis)} Spurpunkte.")
    return 0


if __name__ == "__main__":
    sys.exit(main())
