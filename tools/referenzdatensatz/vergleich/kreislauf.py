#!/usr/bin/env python3
"""Kreislauftest: Referenz-Export in ein FRISCHES Konto und wieder heraus.

    Referenz  →  leeres Konto  →  erneut exportieren  →  vergleichen

WARUM EIN FRISCHES KONTO. Ein Rueckspielen in dasselbe Konto beantwortet die
Frage nicht: Die Dublettenerkennung ueberspringt dort alles, und was
herauskaeme, waere der unveraenderte Ausgangsbestand — ein Vergleich mit sich
selbst. Erst ein leeres Konto zwingt jeden Datensatz durch den Einspielweg.

WAS DIESES SKRIPT SELBST TUT: nichts, was es schon gibt. Konto anlegen,
Passwort setzen und Stammdaten fuellen erledigen die vorhandenen, geprueften
Bausteine (einspielen.py, passwort_setzen.mjs). Ein zweiter Weg zum Anlegen
eines Kontos waere ein zweiter Weg, den niemand pflegt.

Aufruf:
    python3 kreislauf.py --art edbak
    python3 kreislauf.py --art csv
    ... [--basis …] [--konto …] [--frisch] [--behalten] [--jobs-token-aus VAR]

--jobs-token-aus braucht, wer gegen eine FERNE Installation misst: Die Jobs
werden dann ueber `jobs.php`, `aktion=pause`, angehalten statt ueber die
Kommandozeile. Ohne den Schalter bleibt es beim lokalen Weg.

GEHEIMNISSE STEHEN NIE AUF DER BEFEHLSZEILE (KA-01, F-KA-37): Die Kette
reicht Kettentoken, Passwort und Zweitfaktor des Pruefkontos ueber
Umgebungsvariablen herein, und die Schalter `--jobs-token-aus`,
`--admin-passwort-aus` und `--admin-totp-aus` nennen nur deren NAMEN. Die
Befehlszeile sieht jeder Prozess desselben Laeufers. `--admin-passwort` und
`--admin-totp` bleiben fuer die Sandbox, deren Werte kein Geheimnis sind.

--frisch loescht ein bereits vorhandenes Umlaufkonto vorher ueber den
Adminbereich. Ohne diesen Schalter bricht der Lauf ab, wenn das Konto schon
besteht — ein Umlauf in ein GEFUELLTES Konto misst nichts.

ZWEI LAEUFE, ZWEI REFERENZEN:

  --art edbak      referenz/*.edbak (Containerfassung 4, Nutzlast 13) — kommt
                   derselbe Bestand nach einem Umlauf unveraendert wieder heraus?
  --art csv        referenz/*.zip

Einen dritten Lauf mit der einteiligen Datei der Nutzlast 7 gibt es nicht:
Der Einspielweg nimmt nur Nutzlast 13.

`neueste()` verweigert die Arbeit, wenn der Ordner mehr als eine Datei je
Format traegt — „sortiert und nimmt die erste" war ein frueherer Fehler.

HTTPS, NICHT HTTP. Das Sitzungs-Cookie traegt `Secure`. Chromium schickt es
auch ueber http://127.0.0.1, Pythons `requests` nicht: Die Anmeldung geht
durch, index.php wirft die Sitzung gleich wieder weg, und die Meldung lautet
„Anmeldung gescheitert: unbekannt". Die Vorgabe ist deshalb Port 8443.
"""
from __future__ import annotations

import argparse
import json
import os
import pathlib
import re
import shutil
import subprocess
import sys

HIER = pathlib.Path(__file__).resolve().parent
sys.path.insert(0, str(HIER.parents[0]))
from demo_zugang import DEMO_PASSWORT  # noqa: E402
WURZEL = HIER.parent
sys.path.insert(0, str(WURZEL / "einspielen"))
sys.path.insert(0, str(HIER))

import sitzung as sitzungsmodul      # noqa: E402
import vergleichen                    # noqa: E402

# DIE UMGEBUNG DARF DEN PFAD SETZEN (16.09.2026).
#
# Bis dahin stand hier eine KONSTANTE, die unten in drei Kindprozesse
# fest durchgereicht wurde (env=…, "PLAYWRIGHT_MODUL": PLAYWRIGHT). Sie
# ueberschrieb damit ein von aussen gesetztes PLAYWRIGHT_MODUL — der Pfad
# war nicht einmal ueber die Umgebung zu heilen. Der Vorgabewert ist der
# der Arbeitsumgebung dieses Projekts; auf einem GitHub-Laeufer gibt es
# ihn nicht, und die Kette konnte den Lauf deshalb nirgends hinbiegen.
#
# `or` und nicht `.get(k, default)`: Damit faengt es auch ein LEER
# gesetztes PLAYWRIGHT_MODUL= ab. Dieselbe Form wie in
# tools/messstand/messen.py und den zehn .mjs-Bausteinen.
PLAYWRIGHT = (os.environ.get("PLAYWRIGHT_MODUL")
              or "/opt/node22/lib/node_modules/playwright/index.mjs")


def melde(t: str) -> None:
    print(t, flush=True)


def aus_umgebung(variable: str, schalter: str) -> str:
    """Den Wert der Umgebungsvariablen, die ein `--…-aus`-Schalter nennt.

    Leer oder nicht gesetzt ist ein Bedienfehler (Rückgabewert 2), keine
    stille Vorgabe: Wer den Schalter gibt, meint ein Geheimnis, und ein
    fehlendes Geheimnis soll laut scheitern (KA-01, F-KA-37).
    """
    wert = os.environ.get(variable, "")
    if not wert.strip():
        print(f"{schalter} {variable}: die Umgebungsvariable ist leer oder nicht gesetzt.",
              file=sys.stderr)
        raise SystemExit(2)
    return wert


def lauf(befehl: list[str], **kw) -> subprocess.CompletedProcess:
    e = subprocess.run(befehl, capture_output=True, text=True, **kw)
    if e.returncode != 0:
        melde(e.stdout[-3000:])
        melde(e.stderr[-3000:])
        raise RuntimeError(f"Fehlgeschlagen: {' '.join(befehl[:3])} … (rc={e.returncode})")
    return e


# ------------------------------------------------------- Konto vorbereiten

# Nur Konten mit diesem Praefix darf dieses Werkzeug loeschen.
#
# WARUM ES DEN RIEGEL GIBT: Die erste Fassung von konto_loeschen() suchte die
# Kennung mit einem Regex, der VOR der E-Mail-Adresse nach `name="id"` sah.
# Im Markup steht die Adresse aber in der ERSTEN Zelle der Zeile und das
# Loeschformular in der letzten — der Ausdruck fand damit die Kennung der
# VORHERGEHENDEN Zeile. Beim ersten Lauf hat er das Referenzkonto geloescht
# statt des Umlaufkontos.
#
# Die Kennung wird jetzt eindeutig aus dem Verweis derselben Zeile gelesen
# (`admin_user.php?id=N`). Der Riegel steht trotzdem da: Ein Werkzeug, das
# loeschen kann, braucht eine Grenze, die nicht davon abhaengt, dass sein
# Parser stimmt.
UMLAUF_PRAEFIX = "umlauf-"

# Die Vorgaben der OERTLICHEN Pruefanlage — eine Stelle, damit Proben, die ein
# Umlaufkonto benutzen (Wegprobe, Freigabeprobe), sie hier lesen statt
# sie abzuschreiben. Zugaenge einer fernen Anlage kommen nie hierher.
UMLAUF_PASSWORT = "umlaufpruefung2026"
ADMIN_VORGABE = ("admin@example.invalid", "pruefstandzugang2026")

# DER ADMIN-ZUGANG IST EIN TUPEL AUS ZWEI ODER DREI STUECKEN:
# Adresse, Passwort und -- wahlweise -- das Geheimnis des Zweitfaktors in
# Base32. Er wird unveraendert an `Sitzung.anmelden(*admin)`
# weitergereicht; fehlt das dritte Stueck oder ist es leer, rechnet der
# Code-Rechner mit `NADOKU_TOTP` oder dem Geheimnis der Sandbox. So bleibt
# ein Aufrufer, der nur Adresse und Passwort kennt, gueltig, und es entsteht
# keine zweite Signatur neben der ersten.
AdminZugang = tuple[str, ...]


def umlauf_konto(art: str) -> str:
    return f"{UMLAUF_PRAEFIX}{art}@example.invalid"


def konto_loeschen(basis: str, admin: AdminZugang, konto: str,
                   praefix: str = UMLAUF_PRAEFIX) -> bool:
    """Loescht ein PRUEFKONTO ueber den Adminbereich, falls es besteht.

    `praefix` ist der Riegel und hat den Umlauf-Vorgabewert. Ein zweites
    Werkzeug mit eigenen Pruefkonten (der Messstand) benennt hier sein
    eigenes Praefix, statt sich einen zweiten Loeschweg zu schreiben — der
    waere ein zweiter Weg, den niemand pflegt, und ausgerechnet einer, der
    Konten loescht. Weggelassen werden darf das Praefix nicht: Ein leerer
    Riegel ist keiner.
    """
    if len(praefix) < 4:
        raise RuntimeError(
            f"Das Loeschpraefix '{praefix}' ist zu kurz, um ein Riegel zu sein.")
    if not konto.startswith(praefix):
        raise RuntimeError(
            f"Dieses Werkzeug loescht nur Konten mit dem Praefix "
            f"'{praefix}'. Angefragt war '{konto}'.")
    s = sitzungsmodul.Sitzung(basis).anmelden(*admin)
    html = s.get("admin_users.php").text
    if konto not in html:
        return False

    # DIE KENNUNG STEHT VOR DER ADRESSE, NICHT DARIN.
    #
    # Frueher war die Kontenzeile <a href="admin_user.php?id=N">adresse</a>,
    # und der Ausdruck `id=(\d+)"[^>]*>([^<]+)</a>` holte beides in einem Griff.
    # Mit dem Umbau der Liste stimmt das nicht mehr: Ab 720 px ist sie
    # eine Tabelle, deren Zeile die Kennung in `data-ziel` traegt und deren
    # Verweis „Öffnen" heisst; darunter ist sie eine `.zeile`, deren Verweis den
    # Text in ein <span class="zeile-haupt"> wickelt. In beiden Faellen findet
    # `>([^<]+)</a>` die Adresse nicht — der Ausdruck lieferte NULL Paare.
    #
    # Aufgefallen ist es erst spaet, weil `--frisch` nur dann hier hereinlaeuft,
    # wenn das Umlaufkonto schon besteht; beim ersten Lauf auf einer frischen
    # Datenbank endet die Funktion eine Zeile hoeher mit `return False`.
    #
    # Statt eines neuen, ebenso zerbrechlichen Musters wird jetzt die STELLE
    # gesucht: Die Kennung steht in beiden Fassungen VOR der Adresse — als
    # `data-ziel` der Tabellenzeile bzw. als `href` des Zeilenverweises. Also
    # die letzte Kennung vor dem Vorkommen der Adresse.
    stelle = html.find(konto)
    treffer = [m for m in re.finditer(r'admin_user\.php\?id=(\d+)', html)
               if m.start() < stelle]
    if not treffer:
        raise RuntimeError(f"Kennung von {konto} nicht gefunden")
    kennung = treffer[-1].group(1)

    # DAS LOESCHEN LIEGT AUF DER KONTOSEITE, NICHT IN DER LISTE.
    #
    # Frueher nahm `admin_users.php` ein `action=user_del` mit der
    # Kennung entgegen. Seit die Kontoseite die Drehscheibe ist, steht die
    # Loeschung dort — `admin_user.php?id=N` mit `action=user_delete` — und sie
    # verlangt eine ZWEITE STUFE: Die E-Mail-Adresse muss abgetippt werden,
    # serverseitig geprueft. Der alte Aufruf lief ins Leere und meldete nichts;
    # die Funktion merkte es erst an der Gegenprobe unten.
    #
    # `sicherungen_mit=1` ist die Vorbelegung der Oberflaeche: Zum Umlaufkonto
    # gehoerende Admin-Backups gehen mit. Genau das ist hier richtig — ein
    # Pruefkonto soll keine verwaisten Backups hinterlassen.
    seite = f"admin_user.php?id={kennung}"
    s.csrf_auffrischen(seite)
    s.post(seite, {"csrf": s.csrf, "action": "user_delete",
                   "confirm_email": konto, "sicherungen_mit": "1"})
    nachher = s.get("admin_users.php").text
    if konto in nachher:
        raise RuntimeError(f"{konto} liess sich nicht loeschen")
    return True


# Die reservierten Endungen aus RFC 2606 und 6761 — dieselben wie
# `MAIL_RESERVIERTE_DOMAINS` in server/mail_lib.php. An sie verschickt die
# Anlage nichts (Nr. 450).
RESERVIERTE_ENDUNGEN = ("invalid", "test", "example", "localhost")


def pruefkonto_reserviert(konto: str) -> None:
    """Ein Pruefkonto liegt unter einer reservierten Domain — sonst Abbruch.

    WARUM (Konzept KA, KA-06b-3): Ein Handlauf gegen Staging mit
    `UMLAUF_KONTO=umlauf-edbak@gen-em.org` legte Konten unter einer echten
    Domain an. Jede Einladung ging an den Mailserver, kam mit 550 zurueck und
    stand danach wochenlang als „2 unzustellbar" auf der Statusseite. Unter
    `.invalid` reiht die Anlage gar nicht erst ein. Eine Zeile hier haelt
    jeden Anlegeweg der Pruefwerkzeuge, weil sie alle hierher fuehren
    (`konto_anlegen()`, `pruefkonto.py`, der Messstand).
    """
    domain = konto.rpartition("@")[2].rstrip(".").lower()
    if "@" not in konto or domain.rpartition(".")[2] not in RESERVIERTE_ENDUNGEN:
        raise RuntimeError(
            f"Pruefkonto '{konto}' liegt nicht unter einer reservierten Domain "
            f"(.invalid, .test, .example, .localhost) — die Einladung ginge an "
            f"einen echten Mailserver. Anlass: Nr. 450, KA-06b-3.")


def konto_einladen(basis: str, admin: AdminZugang, konto: str, rolle: str = "user") -> str:
    """Konto ueber den Einladungsweg anlegen; gibt den Link zum Passwortsetzen.

    Eigene Funktion seit KA-02: Die Notfallblattprobe setzt das Passwort
    selbst im Browser, damit sie die Erstvergabe mitschneiden kann."""
    pruefkonto_reserviert(konto)
    s = sitzungsmodul.Sitzung(basis).anmelden(*admin)
    s.csrf_auffrischen("admin_users.php")
    antwort = s.post("admin_users.php", {"csrf": s.csrf, "action": "user_add",
                                         "email": konto, "role": rolle})
    m = re.search(r"pw_handling\.php\?token=([0-9a-f]{64})", antwort.text)
    if not m:
        # DIE SEITENKENNUNG GEHOERT DAZU: Fuenfmal stand hier nur
        # „unbekannt", und niemand wusste, ob die Antwort eine Wartungsseite,
        # die Anmeldung oder die Liste ohne Meldung war.
        raise RuntimeError("Kontoanlage ohne Einrichtungslink: "
                           + (sitzungsmodul.fehlertext(antwort.text) or "unbekannt")
                           + " \u2014 " + sitzungsmodul.seitenkennung(antwort))
    link = f"{basis}/pw_handling.php?token={m.group(1)}"
    melde(f"  Konto {konto} angelegt.")
    return link


def konto_anlegen(basis: str, admin: AdminZugang, konto: str,
                  passwort: str, rolle: str = "user", rc_datei: str | None = None) -> None:
    """Konto ueber den Einladungsweg anlegen und das Passwort im Browser setzen.

    `rolle` und `rc_datei`: Die Rueckwegprobe braucht
    auch eine BetreiberIn, und sie braucht den Wiederherstellungsschluessel,
    den `passwort_setzen.mjs` von der Seite liest — ohne ihn gibt es den
    Rueckweg nicht zu gehen. `rc_datei` ist die Ausgabedatei dieses
    Skripts (JSON, Feld `recovery_code`)."""
    link = konto_einladen(basis, admin, konto, rolle)
    lauf(["node", str(WURZEL / "einspielen" / "passwort_setzen.mjs"), link, passwort]
         + ([rc_datei] if rc_datei else []),
         env={**os.environ, "PLAYWRIGHT_MODUL": PLAYWRIGHT})
    melde("  Passwort im Browser gesetzt (dort entsteht das Schlüsselmaterial).")


# ---------------------------------------------------------------- Umlaeufe

def umlauf_edbak(a) -> tuple[str, str]:
    """Backup -> frisches Konto -> Backup: Fassung 4 hinein, Fassung 4
    heraus, ein echter Rundlauf."""
    quelle = neueste(a.referenz, "*.edbak")
    melde(f"[Backup] Referenz: {quelle.name}")
    ordner = pathlib.Path(a.ausgabe) / a.art
    ordner.mkdir(parents=True, exist_ok=True)
    e = lauf(["node", str(WURZEL / "browser" / "kreislauf_edbak.mjs"),
              a.basis, str(quelle), a.backup_passwort, str(ordner)],
             env={**os.environ, "PLAYWRIGHT_MODUL": PLAYWRIGHT,
                  "UMLAUF_KONTO": a.konto, "UMLAUF_PASSWORT": a.konto_passwort})
    melde(e.stdout.rstrip())
    ergebnis = json.loads((ordner / "lauf.json").read_text("utf-8"))
    return str(quelle), ergebnis["ergebnisdatei"]


def umlauf_csv(a) -> tuple[str, str]:
    quelle = neueste(a.referenz, "*.zip")
    melde(f"[CSV] Referenz: {quelle.name}")
    ordner = pathlib.Path(a.ausgabe) / "csv"
    ordner.mkdir(parents=True, exist_ok=True)
    melde("  Stammdaten im frischen Konto anlegen (die Importseite verlangt "
          "ein Rettungsmittel und einen Standort).")
    lauf([sys.executable, str(WURZEL / "einspielen" / "einspielen.py"),
          "--basis", a.basis, "--stufen", "stammdaten",
          "--konto", a.konto, "--konto-passwort", a.konto_passwort,
          "--zustand", str(ordner / "einspiellauf.json")])
    e = lauf(["node", str(WURZEL / "browser" / "kreislauf_csv.mjs"),
              a.basis, str(quelle), str(ordner)],
             env={**os.environ, "PLAYWRIGHT_MODUL": PLAYWRIGHT,
                  "UMLAUF_KONTO": a.konto, "UMLAUF_PASSWORT": a.konto_passwort})
    melde(e.stdout.rstrip())
    ergebnis = json.loads((ordner / "lauf.json").read_text("utf-8"))
    return str(quelle), ergebnis["ergebnisdatei"]


def jobs_pause(sekunden: int, basis: str = "", token: str = "") -> None:
    """Die Hintergrundjobs anhalten oder wieder freigeben.

    Über die Anwendung, nicht per SQL: `jobs_pause()` ist der eine Weg, und er
    gilt für alle Auslöser. Es gibt ihn über ZWEI Zugänge, und welcher passt,
    hängt daran, wo die Installation steht:

    MIT TOKEN: über `jobs.php`, `aktion=pause` (per POST mit dem
    Kettentoken), gefahren von `tools/kette/tor.py`
    — dem einen Client dieser Schnittstelle. Das ist der Weg für eine FERNE
    Installation.

    OHNE TOKEN: über die Kommandozeile, `php server/jobs.php --pause`. Das
    setzt voraus, dass die Installation auf DIESEM Rechner liegt.

    WARUM ES DEN ERSTEN WEG SEIT WEB 20.16.0 GIBT. Es gab nur den zweiten, und
    Stufe 2 der Auslieferungskette läuft auf einem GitHub-Läufer gegen ein
    fernes Staging. Dort gibt es keine `config.php`, und der Lauf brach ab mit
    „require_once(.../server/config.php): Failed to open stream". Der Aufruf
    war nicht falsch geschrieben — das Werkzeug nahm an, `--basis` sei
    derselbe Rechner (17.09.2026).
    """
    if token:
        tor = WURZEL.parents[1] / "tools" / "kette" / "tor.py"
        # Das Token geht über die Umgebung, nicht über die Befehlszeile
        # (KA-01, F-KA-37) — `tor.py` liest es aus `JOBS_TOKEN`.
        e = lauf([sys.executable, str(tor), "pause", "--basis", basis,
                  "--sekunden", str(sekunden)],
                 env={**os.environ, "JOBS_TOKEN": token})
        melde("  " + e.stdout.strip()[:300])
        return

    php = WURZEL.parents[1] / "server" / "jobs.php"
    e = subprocess.run([shutil.which("php") or "php", str(php), "--pause", str(sekunden)],
                       text=True, capture_output=True)
    if e.returncode != 0:
        raise RuntimeError(
            f"jobs.php --pause {sekunden} fehlgeschlagen: "
            f"{e.stderr.strip() or e.stdout.strip()}\n"
            f"HINWEIS: Ohne --jobs-token läuft dieser Schritt über die "
            f"KOMMANDOZEILE und setzt eine Installation auf DIESEM Rechner "
            f"voraus. Gegen ein fernes {basis or '--basis'} braucht es "
            f"--jobs-token (Backlog Nr. 219).")
    melde("  " + e.stdout.strip())


def neueste(ordner: str, muster: str) -> pathlib.Path:
    treffer = sorted(pathlib.Path(ordner).glob(muster))
    if not treffer:
        raise RuntimeError(f"Keine Datei {muster} in {ordner}")
    if len(treffer) > 1:
        raise RuntimeError(f"Mehrdeutig: {len(treffer)} Dateien {muster} in {ordner}. "
                           f"Der Referenzordner traegt genau EINE je Format.")
    return treffer[0]


def main() -> int:
    import os
    p = argparse.ArgumentParser(description=__doc__,
                                formatter_class=argparse.RawDescriptionHelpFormatter)
    p.add_argument("--art", choices=["csv", "edbak"], required=True)
    p.add_argument("--basis", default="https://127.0.0.1:8443")
    p.add_argument("--referenz", default=str(WURZEL / "referenz"))
    p.add_argument("--ausgabe", default="/tmp/kreislauf")
    p.add_argument("--konto", default=None)
    p.add_argument("--konto-passwort", default=UMLAUF_PASSWORT)
    p.add_argument("--backup-passwort", default=DEMO_PASSWORT)
    p.add_argument("--admin-email", default=ADMIN_VORGABE[0])
    p.add_argument("--admin-passwort", default=ADMIN_VORGABE[1])
    # DAS GEHEIMNIS DES ZWEITFAKTORS. Das
    # Pruefkonto ist eine BetreiberIn, und fuer sie ist der Zweitfaktor
    # Pflicht; ohne Code kaeme der Kreislauf nicht ueber die Anmeldung. Die
    # Kette gibt `STAGING_TOTP` hierher.
    #
    # ANDERS ALS BEIM JOB-TOKEN (unten) DARF HIER DIE UMGEBUNG EINSPRINGEN,
    # und das ist Absicht, keine Nachlaessigkeit: Das Token schickte den Lauf
    # still an eine andere Installation. Ein Geheimnis der falschen Anlage
    # dagegen scheitert laut -- der Server weist den Code ab, und
    # `sitzung.py` sagt, mit welchem Geheimnis gerechnet wurde. Die Wahl
    # zwischen `NADOKU_TOTP` und der Sandbox trifft der Code-Rechner
    # (`tools/zweitfaktor/totp.py`), nicht jedes Werkzeug fuer sich.
    p.add_argument("--admin-totp", default="",
                   help="Geheimnis des Zweitfaktors des Admin-Kontos (Base32). "
                        "Ohne den Schalter oder leer: NADOKU_TOTP, sonst das "
                        "der Sandbox.")
    p.add_argument("--admin-passwort-aus", default="", metavar="VAR",
                   help="Passwort des Admin-Kontos aus dieser Umgebungsvariablen "
                        "(die Kette; geht vor --admin-passwort)")
    p.add_argument("--admin-totp-aus", default="", metavar="VAR",
                   help="Geheimnis des Zweitfaktors aus dieser Umgebungsvariablen "
                        "(die Kette; geht vor --admin-totp)")
    p.add_argument("--ausnahmen", default=None)
    p.add_argument("--frisch", action="store_true",
                   help="vorhandenes Umlaufkonto vorher löschen")
    # KEINE VORGABE AUS DER UMGEBUNG, und das ist eine Berichtigung: Die
    # erste Fassung las ersatzweise `JOBS_TOKEN` aus der Umgebung. Damit
    # stimmte der Satz „ohne Token bleibt alles beim lokalen Weg" nicht mehr —
    # wer für Handarbeit an der Kette ein `export JOBS_TOKEN=…` gesetzt hatte,
    # schickte den nächsten Kreislauf gegen die LOKALE Installation über HTTP,
    # mit einem Token, das einer anderen gehört. Der Schalter wird jetzt
    # ausdrücklich gegeben oder gar nicht; die Kette gibt ihn (17.09.2026).
    #
    # SEIT KA-01 NENNT DER SCHALTER DIE VARIABLE, NICHT DEN WERT (F-KA-37). Die
    # Regel darüber gilt weiter: Ohne den Schalter liest das Werkzeug KEIN
    # Token, auch wenn `JOBS_TOKEN` gesetzt ist. Bis KA-01 hieß er
    # `--jobs-token` und trug das Token auf die Befehlszeile.
    p.add_argument("--jobs-token-aus", default="", metavar="VAR",
                   help="Name der Umgebungsvariablen mit dem Kettentoken der "
                        "Installation; nötig, wenn --basis NICHT auf diesem "
                        "Rechner liegt (sonst läuft die Job-Pause über die "
                        "Kommandozeile).")
    a = p.parse_args()
    a.jobs_token = (aus_umgebung(a.jobs_token_aus, "--jobs-token-aus")
                    if a.jobs_token_aus else "")
    if a.admin_passwort_aus:
        a.admin_passwort = aus_umgebung(a.admin_passwort_aus, "--admin-passwort-aus")
    if a.admin_totp_aus:
        a.admin_totp = aus_umgebung(a.admin_totp_aus, "--admin-totp-aus")
    a.konto = a.konto or umlauf_konto(a.art)
    pruefkonto_reserviert(a.konto)          # vor jedem Zugriff auf die Anlage
    a.ausnahmen = a.ausnahmen or str(HIER / "ausnahmen" / f"{a.art}_umlauf.json")
    # LEER HEISST „KEIN SCHALTER". Die Kette reicht `"$STAGING_TOTP"` in
    # Anfuehrungszeichen durch; fehlt das Secret, kommt eine leere
    # Zeichenkette an, und `Sitzung.anmelden()` behandelt sie wie `None`.
    admin = (a.admin_email, a.admin_passwort, a.admin_totp)

    melde(f"Kreislauf {a.art} — Zielkonto {a.konto}")

    # DIE HINTERGRUNDJOBS ANHALTEN.
    #
    # Die Jobs verdichten und dünnen Spuren aus — sie LÖSCHEN
    # Zeilen und ERSETZEN Blobs. Der Kreislauf spielt ein Backup in ein
    # frisches Konto und exportiert sie sofort wieder; die wiederhergestellten
    # Einsätze sind alt, der Verdichtungsjob hält sie für reif, und was älter
    # als sechs Monate ist, wird ausgedünnt. Der Vergleich misst dann nicht
    # mehr „kommt zurück, was hineinging", sondern „hat der Job dazwischen
    # zugeschlagen".
    #
    # Beim ersten Lauf ging es gut — aber nur, weil der
    # Mindestabstand des Huckepack-Wegs zufällig gerade griff. Nachgemessen:
    # ein Lauf ohne Pause verdichtete 125 Spuren des Umlaufkontos.
    #
    # Die Pause läuft von selbst ab (jobs_lib.php, JOB_PAUSE_MAX_S); sie wird
    # unten trotzdem ausdrücklich aufgehoben, damit ein abgebrochener Lauf die
    # Installation nicht bis zum Ablauf lahmlegt.
    #
    # ÜBER WELCHEN ZUGANG, entscheidet `--jobs-token-aus`:
    # mit Token über `jobs.php` (`aktion=pause`), ohne Token über die
    # Kommandozeile. Der zweite Weg setzt eine Installation auf DIESER
    # Rechner voraus — gegen ein fernes Staging scheitert er.
    jobs_pause(1800, a.basis, a.jobs_token)
    try:
        if a.frisch and konto_loeschen(a.basis, admin, a.konto):
            melde(f"  Vorhandenes Konto {a.konto} gelöscht.")
        konto_anlegen(a.basis, admin, a.konto, a.konto_passwort)

        quelle, ergebnis = umlauf_csv(a) if a.art == "csv" else umlauf_edbak(a)
    finally:
        # DAS AUFHEBEN DARF DEN EIGENTLICHEN FEHLER NICHT VERDECKEN. Wirft
        # dieser Aufruf im `finally`, ersetzt seine Ausnahme die des Laufs —
        # man läse dann „Pause liess sich nicht aufheben" und nicht, woran
        # der Kreislauf gescheitert ist. Über das Netz ist das kein
        # Randfall mehr, sondern ein abgerissener Aufruf.
        #
        # Verloren geht dabei nichts: Die Pause läuft nach spätestens
        # JOB_PAUSE_MAX_S von selbst ab, hier nach 1800 s. Sie bleibt also
        # nicht stehen — sie steht nur länger, und das steht dann laut da.
        try:
            jobs_pause(0, a.basis, a.jobs_token)
        except Exception as ex:                    # noqa: BLE001 — siehe oben
            melde(f"  WARNUNG: Die Job-Pause liess sich nicht aufheben ({ex}). "
                  f"Sie läuft von selbst ab (spätestens 1800 s nach dem Anhalten).")

    melde(f"\n[Vergleich] {pathlib.Path(quelle).name} ↔ {pathlib.Path(ergebnis).name}")
    vergleichsart = a.art
    befehl = [sys.executable, str(HIER / "vergleichen.py"), "--art", vergleichsart,
              quelle, ergebnis, "--bericht",
              str(pathlib.Path(a.ausgabe) / a.art / "bericht")]
    if pathlib.Path(a.ausnahmen).exists():
        befehl += ["--ausnahmen", a.ausnahmen]
    else:
        melde(f"  (noch keine Ausnahmeliste unter {a.ausnahmen})")
    if vergleichsart == "edbak":
        befehl += ["--passwort", a.backup_passwort]
    e = subprocess.run(befehl, text=True)
    return e.returncode


if __name__ == "__main__":
    sys.exit(main())
