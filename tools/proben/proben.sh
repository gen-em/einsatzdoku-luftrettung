#!/usr/bin/env bash
# Proben gegen die örtliche Installation — ein Läufer für die Prüfungen,
# die eine Bibliothek oder einen Endpunkt messen. Wie viele es
# sind, sagt die Liste `RUF` unten; `alle` fährt jede.
#
# Aufruf:  bash tools/proben/proben.sh <name> [zusatz…]
#          bash tools/proben/proben.sh alle
#          bash tools/proben/proben.sh --liste
#
# Ein Aufruf fuer alle Proben, statt je Ordner eine eigene Anleitung
# und Aufrufkonvention. Die Messungen darunter sind unverändert; die
# Abnahme steht im Prüfdokument.
set -uo pipefail

WURZEL="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
cd "$WURZEL" || exit 1

# Die Versandprobe braucht laufende Gegenstellen. Mit einem Wurzelpfad als
# Argument misst sie gegen das, was dort läuft (auch die echten Server aus
# `echte_gegenstellen.sh`); ohne startet dieser Läufer die Nachbauten aus
# `gegenstellen.py` und hält sie danach an.
versand_mit_nachbau() {
    if [ $# -gt 0 ]; then php tools/proben/versand/probe.php "$@"; return; fi
    local ordner pid rc=0 i
    ordner=$(mktemp -d)
    # Eigene Prozessgruppe: gegenstellen.py startet Kindprozesse, und ein
    # `kill` auf den Elternprozess allein ließ sie weiterhorchen.
    PYTHONUNBUFFERED=1 setsid python3 tools/proben/versand/gegenstellen.py "$ordner" > "$ordner.log" 2>&1 &
    pid=$!
    for i in $(seq 1 60); do grep -qE 'BEREIT|FEHLER' "$ordner.log" && break; sleep 1; done
    if ! grep -q BEREIT "$ordner.log"; then
        echo "Die Gegenstellen kamen nicht hoch (siehe $ordner.log) — gemessen wurde nichts." >&2
        tail -3 "$ordner.log" >&2
        kill -- -"$pid" 2>/dev/null; return 2
    fi
    php tools/proben/versand/probe.php "$ordner" || rc=$?
    kill -- -"$pid" 2>/dev/null; wait "$pid" 2>/dev/null
    rm -rf "$ordner" "$ordner.log"
    return "$rc"
}

# Die Komplettprobe spielt ihr Backup in eine zweite, leere Datenbank zurück;
# ohne sie fiele der Teil weg, der ein leeres Backup zeigt. Der Zugang der
# Anlage darf keine Datenbank anlegen, deshalb bekommt er genau diese eine.
komplett_mit_rueckspielung() {
    if [ $# -gt 0 ]; then php tools/proben/komplett/probe.php "$@"; return; fi
    local nutzer; nutzer=$(php -r '$c = require "server/config.php"; echo $c["db"]["user"];') || return 2
    mariadb -e "GRANT ALL ON nadoku_probe_backup.* TO '$nutzer'@'127.0.0.1';" || return 2
    php tools/proben/komplett/probe.php --pruefdb=nadoku_probe_backup
}

# Name -> Aufruf. DIE EINE STELLE, an der steht, womit eine Probe gefahren
# wird; `tools/pruefstand/pruefablauf.json` zeigt nur noch auf den Namen.
declare -A RUF=(
  [ingest]="php tools/proben/ingest/probe.php"
  [spur]="php tools/proben/spur/probe.php"
  [jobs]="php tools/proben/jobs/probe.php"
  [kopplung]="php tools/proben/kopplung/probe.php"
  [wartung]="php tools/proben/wartung/probe.php"
  [raten]="php tools/proben/raten/probe.php"
  [mail]="php tools/proben/mail/probe.php"
  [versand]="versand_mit_nachbau"
  [komplett]="komplett_mit_rueckspielung"
  [rollen]="php tools/proben/rollen/probe.php"
  [protokoll]="php tools/proben/protokoll/probe.php"
  [wiederherstellung]="php tools/proben/wiederherstellung/probe.php"
  [gpx]="node tools/proben/gpx/probe.mjs"
  [geraete]="php tools/proben/geraete/probe.php"
  [zweitfaktor]="php tools/proben/zweitfaktor/probe.php"
  [rueckweg]="bash tools/proben/rueckweg/probe.sh"
  [sitzung]="php tools/proben/sitzung/probe.php"
  [passkey]="php tools/proben/passkey/probe.php"
  [schluesselwechsel]="php tools/proben/schluesselwechsel/probe.php"
  [verbindung]="php tools/proben/verbindung/probe.php"
  [anteil]="php tools/proben/anteil/probe.php"
  [rechtstexte]="php tools/proben/rechtstexte/pruefen.php"
  [freigabe]="node tools/proben/freigabe/probe.mjs"
  [container]="node tools/proben/container/probe.mjs"
  [frist]="node tools/proben/frist/pruefe.mjs"
  [abmelden]="node tools/proben/abmelden/pruefe.mjs"
  [csp-browser]="node tools/proben/csp-browser/browserprobe.mjs"
  [huelle]="bash tools/proben/huelle/probe.sh"
  [kontopaar]="node tools/proben/kontopaar/probe.mjs"
  [notfallblatt]="node tools/proben/notfallblatt/probe.mjs"
  [ortsdaten]="node tools/proben/ortsdaten/probe.mjs"
  [wartungslauf]="bash tools/proben/wartungslauf/probe.sh"
)

# Proben, die `alle` NICHT fährt, mit dem Grund daneben. Kein stilles
# Auslassen (Grundsatz 7): Wer `alle` fährt, liest hier, was fehlt.
declare -A NICHT_IN_ALLE=()

melde() { printf '\033[1m==\033[0m %s\n' "$*" >&2; }

fall="${1:-}"
[ -z "$fall" ] && { echo "Name fehlt. Namen: bash tools/proben/proben.sh --liste" >&2; exit 2; }

case "$fall" in
  --liste)
    for n in $(printf '%s\n' "${!RUF[@]}" | sort); do
        printf '  %-20s %s%s\n' "$n" "${RUF[$n]}" \
               "${NICHT_IN_ALLE[$n]:+   (nicht in »alle«: ${NICHT_IN_ALLE[$n]})}"
    done
    ;;
  alle)
    fehl=0; gefahren=0
    for n in $(printf '%s\n' "${!RUF[@]}" | sort); do
        if [ -n "${NICHT_IN_ALLE[$n]:-}" ]; then
            melde "$n — ausgelassen: ${NICHT_IN_ALLE[$n]}"
            continue
        fi
        melde "$n"
        gefahren=$((gefahren+1))
        ${RUF[$n]} || fehl=$((fehl+1))
    done
    melde "$(( gefahren - fehl )) von $gefahren Proben grün · $(( ${#RUF[@]} - gefahren )) ausgelassen"
    [ "$fehl" -eq 0 ]
    ;;
  *)
    if [ -z "${RUF[$fall]:-}" ]; then
        echo "Unbekannt: $fall. Namen: bash tools/proben/proben.sh --liste" >&2
        exit 2
    fi
    shift
    ${RUF[$fall]} "$@"
    ;;
esac
