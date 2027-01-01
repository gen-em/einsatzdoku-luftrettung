#!/usr/bin/env bash
# Die drei Uhrbilder des Handbuchs, aus dem Connect-IQ-Simulator.
#
# Schreibt docs/bilder/uhr-start.png, uhr-einsatz.png und uhr-reanimation.png:
# die fēnix 7 mit Gehäuse, 600 × 600 px. Gebaut wird eine KOPIE von watch/, der
# die Kopplung vorgetäuscht ist und deren Server `bildstrecke.invalid` heißt —
# so fehlt der rote Hinweis, und die App erreicht keinen Server. Der Simulator
# läuft unter faketime ab ZEIT, damit die Uhrzeit im Bild immer dieselbe Lage
# hat. Bytegleich sind zwei Läufe NICHT: Die App zählt Sekunden.
#
# AUFRUF   bash tools/erzeugen/erzeugen.sh handbuchbilder-uhr [ORDNER]
# BRAUCHT  `bash tools/sandbox/aufbauen.sh uhr` und `faketime`
set -euo pipefail

WURZEL="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
ZIEL="${1:-$WURZEL/docs/bilder}"
GERAET=fenix7
ZEIT='2026-12-28 10:00:20'
BASIS="${CIQ_BASIS:-$HOME/.ciq-pruefstand}"
P="$WURZEL/tools/uhr-pruefstand/pruefstand.sh"
APP="$BASIS/handbuch-app"
export DISPLAY="${CIQ_DISPLAY:-:99}"
fehler() { printf 'FEHLER: %s\n' "$*" >&2; exit 1; }
command -v faketime >/dev/null || fehler "faketime fehlt (apt-get install -y faketime)"

rm -rf "$APP"; cp -r "$WURZEL/watch" "$APP"
sed -i 's|>nadoku.gen-em.org<|>bildstrecke.invalid<|' "$APP/resources/settings/properties.xml"
sed -i 's|^        var c = Storage.getValue("cred");$|        var c = { "d" => "demo", "k" => "demo" };|' "$APP/source/Uploader.mc"
grep -q 'bildstrecke.invalid' "$APP/resources/settings/properties.xml" || fehler "Serveradresse nicht ersetzt"
grep -q '"d" => "demo"' "$APP/source/Uploader.mc" || fehler "Kopplung nicht vorgetäuscht"
bau=$(bash "$P" bauen "$GERAET" "$APP/monkey.jungle" 2>&1) || true
case "$bau" in *"BUILD SUCCESSFUL"*) ;; *) printf '%s\n' "$bau" | tail -20; fehler "Übersetzen gescheitert" ;; esac

bash "$P" beenden >/dev/null 2>&1 || true
bash "$P" einstellungen-leeren >/dev/null
bash "$P" speicher-leeren >/dev/null
# Ein Versatz statt eines festen Zeitpunkts: Die feste Form hält die Uhr an,
# und dann laufen die Zeitgeber der App nicht.
versatz=$(( $(date -d "$ZEIT" +%s) - $(date +%s) - 45 ))
export FAKETIME_DONT_FAKE_MONOTONIC=1
timeout 60 faketime -f "${versatz}s" bash "$P" starten "$GERAET" 22 >/dev/null 2>&1 || true
unset FAKETIME_DONT_FAKE_MONOTONIC

WID=$(xdotool search --onlyvisible --name "CIQ Simulator" | head -1)
[ -n "$WID" ] || fehler "Kein Simulatorfenster"
druck() { xdotool windowfocus "$WID"; sleep 0.3; xdotool keydown "$1"; sleep "${2:-0.15}"; xdotool keyup "$1"; sleep 1.2; }
bild() {
    # Nur das Gerätebild: ohne Menüleiste, Statusleiste und Fensterrand.
    xwd -root | convert xwd:- -crop 408x557+1+27 +repage -resize x560 \
        -gravity center -background white -extent 600x600 -strip +dither -colors 256 "PNG8:$ZIEL/uhr-$1.png"
    printf 'uhr-%s.png\n' "$1"
}

mkdir -p "$ZIEL"
# `starten` kehrt mit laufender App nicht zurück, daher oben die Frist.
# Der erste Tastendruck nach dem Laden geht verloren: einmal hin und zurück.
druck Down; druck Up
bild start
druck Return                                  # Dienst beginnen
for _ in 1 2 3 4; do druck Return; done       # bis Phase 5, Ankunft PatientIn
bild einsatz
druck Up                                      # eine Seite zurück: Reanimation
druck Return                                  # Reanimation beginnen
sleep 8
bild reanimation
bash "$P" beenden >/dev/null 2>&1 || true
