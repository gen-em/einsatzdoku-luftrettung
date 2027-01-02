#!/usr/bin/env bash
# Erzeuger — was Dateien HERSTELLT, nicht was prüft.
#
# Aufruf:  bash tools/erzeugen/erzeugen.sh <name> [zusatz…]
#          bash tools/erzeugen/erzeugen.sh --liste
#
# KEIN `alle`, und das ist Absicht: Diese Befehle schreiben in das
# Repositorium — Tabellen in `docs/Design.md`, Favicons, Gerätebilder, eine
# Domänenliste, einen Kontenbestand, Handbuchbilder. Wer sie gesammelt laufen ließe, hätte
# einen Commit mit lauter unzusammenhängenden Änderungen und keine Ahnung,
# welche davon er wollte. Jeder Erzeuger wird einzeln und auf Zuruf gefahren.
set -uo pipefail

WURZEL="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
cd "$WURZEL" || exit 1

declare -A RUF=(
  [design]="python3 tools/erzeugen/design.py"
  [logos]="node tools/erzeugen/logos.mjs"
  [uhr-bilder]="bash tools/erzeugen/uhr-bilder.sh"
  [geraetemodelle]="python3 tools/erzeugen/geraetemodelle.py"
  [nachaufloesen]="php tools/erzeugen/geraetemodelle-nachaufloesen.php"
  [wegwerfdomains]="python3 tools/erzeugen/wegwerfdomains.py"
  [pruefkonten]="php tools/erzeugen/pruefkonten.php"
  [handbuchbilder]="node tools/erzeugen/handbuchbilder.mjs"
  [handbuchbilder-handy]="bash tools/erzeugen/handbuchbilder-handy.sh"
  [handbuchbilder-uhr]="bash tools/erzeugen/handbuchbilder-uhr.sh"
)
declare -A WAS=(
  [design]="die Tabellen in docs/Design.md (Token, Schwellen, Symbole, Bausteine)"
  [logos]="die Favicons aus dem Branding-Repo, die Raster der Bildmarke"
  [uhr-bilder]="die vorgerasterten Bildmarken der Uhr-App"
  [geraetemodelle]="server/geraetemodelle.php aus der Garmin-Geräteliste"
  [nachaufloesen]="Teilenummern nachschlagen, die erzeugen.py offen ließ"
  [wegwerfdomains]="die Liste der Wegwerf-Mailanbieter (schreibt erst auf Zuruf)"
  [handbuchbilder]="die Bilder der Weboberfläche unter docs/bilder/"
  [handbuchbilder-handy]="die Bilder der Handy-App unter docs/bilder/"
  [handbuchbilder-uhr]="die drei Uhrbilder unter docs/bilder/"
  [pruefkonten]="einen Bestand von 300+ Konten in der örtlichen Anlage"
)

fall="${1:-}"
[ -z "$fall" ] && { echo "Name fehlt: bash tools/erzeugen/erzeugen.sh --liste" >&2; exit 2; }

if [ "$fall" = "--liste" ]; then
    for n in $(printf '%s\n' "${!RUF[@]}" | sort); do
        printf '  %-22s %s\n' "$n" "${WAS[$n]}"
        printf '  %-22s   %s\n' "" "${RUF[$n]}"
    done
    exit 0
fi
if [ -z "${RUF[$fall]:-}" ]; then
    echo "Unbekannt: $fall. Namen: bash tools/erzeugen/erzeugen.sh --liste" >&2
    exit 2
fi
shift
exec ${RUF[$fall]} "$@"
