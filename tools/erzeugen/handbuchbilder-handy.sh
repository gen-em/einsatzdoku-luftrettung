#!/usr/bin/env bash
# Die Bilder der Handy-App für das Handbuch, aus dem Bilderlauf der App.
#
# Fährt `HandyBildTest` (rendert jeden Bildschirm ohne Gerät und ohne
# Emulator) und übernimmt die Auswahl BILDER in heller Darstellung, 360 dp
# breit, als docs/bilder/handy-<name>.png. Dialoge kann dieser Weg nicht
# zeigen; das Handbuch beschreibt sie in Worten.
#
# AUFRUF   bash tools/erzeugen/erzeugen.sh handbuchbilder-handy [ORDNER]
# BRAUCHT  `bash tools/sandbox/aufbauen.sh android` und `convert`
set -euo pipefail

WURZEL="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
ZIEL="${1:-$WURZEL/docs/bilder}"
export ANDROID_HOME="${ANDROID_HOME:-/opt/android-sdk}"
# <Name im Bilderlauf>:<Name im Handbuch>
BILDER="dienst-ruhend:start laufend-ok:dienst laufend-einsatz-phase:einsatz
        sende-gesendet:gesendet kopplung-bereit:koppeln-start kopplung-code:koppeln-code
        kopplung-vergleich:koppeln-vergleich einstellungen:einstellungen"

(cd "$WURZEL/android" && ./gradlew --console=plain -q :handy:testDebugUnitTest --rerun --tests '*HandyBildTest*')
mkdir -p "$ZIEL"
n=0
for paar in $BILDER; do
    quelle="$WURZEL/android/handy/build/bilder/debug/${paar%%:*}-360dp.png"
    [ -f "$quelle" ] || { echo "FEHLER: $quelle fehlt" >&2; exit 1; }
    convert "$quelle" -strip +dither -colors 256 "PNG8:$ZIEL/handy-${paar##*:}.png"
    n=$((n+1))
done
echo "$n Bilder nach $ZIEL"
