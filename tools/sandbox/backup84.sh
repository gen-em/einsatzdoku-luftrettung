#!/bin/bash
# Komplett-Backup und Backup-Kreislauf gegen MySQL 8.4 statt MariaDB.
#
# Aufruf:  bash tools/sandbox/backup84.sh komplett    Komplettprobe mit Rückspielung
#          bash tools/sandbox/backup84.sh kreislauf   Kreislauf edbak, Chromium
#          bash tools/sandbox/backup84.sh zurueck     nach einem harten Abbruch:
#                                                     die Anlage wieder auf MariaDB
#
# Anlass: Nr. 597 — das Komplett-Backup war auf MySQL 8 leer, und der
# Prüfstand sah es nicht, weil er nur gegen MariaDB fuhr.
#
# WEG. Das Schema kommt aus `schema.sql`, der Bestand nur als Daten aus der
# örtlichen MariaDB. Ein vollständiger Abzug lässt sich nicht einspielen:
# MariaDB schreibt Vorgabewerte wie `utc_timestamp()` ohne die Klammern, die
# MySQL 8.4 verlangt. Dann zeigt `config.php` für die Dauer der Probe auf
# den Behälter `pk-mysql84` (tools/sandbox/plattform.sh), und die Anwendung
# läuft unverändert, nur auf der anderen Datenbank.
#
# DIE ANLAGE STEHT DANACH WIEDER AUF MARIADB, auch nach einem Abbruch. Nach
# einem `kill -9` liegt die Sicherung noch; der nächste Aufruf und
# `hochfahren.sh` legen sie zuerst zurück.
set -uo pipefail

WURZEL=${WURZEL:-$(cd "$(dirname "$0")/../.." && pwd)}
KONFIG="$WURZEL/server/config.php"
SICHER="${TMPDIR:-/tmp}/nadoku-konfig-vor-mysql84-$(printf '%s' "$KONFIG" | sha256sum | cut -c1-16).php"
BEHAELTER=pk-mysql84; PORT=3308
DB=nadoku_backup; PRUEFDB=nadoku_probe_backup

melde() { printf '\033[1m==\033[0m %s\n' "$*" >&2; }
zeile() { printf '   %s\n' "$*" >&2; }
my()    { docker exec -i "$BEHAELTER" mysql -uroot -pprobe "$@" 2> >(grep -v 'Using a password' >&2); }

zurueck() {
    [ -f "$SICHER" ] || return 0
    cat "$SICHER" > "$KONFIG" && rm -f "$SICHER"
    # Der Webserver liest die Datei erst nach seinem OPcache-Intervall neu.
    # Eine Anmeldung davor träfe die falsche Datenbank.
    sleep 3
    zeile "config.php zurückgelegt: $(dsn)"
}
dsn() { php -r '$c = require $argv[1]; echo $c["db"]["dsn"];' "$KONFIG"; }

ART=${1:-}
case "$ART" in
    zurueck) zurueck; exit 0 ;;
    komplett|kreislauf) ;;
    *) echo "Unbekannt: ${ART:-(nichts)} (komplett, kreislauf, zurueck)" >&2; exit 2 ;;
esac

zurueck                                       # Rest eines harten Abbruchs
[ -f "$KONFIG" ] || { zeile "Keine Installation: server/config.php fehlt."; exit 2; }
fassung=$(my -N -e 'SELECT VERSION();' | tail -1)
case "$fassung" in
    8.4.*) ;;
    *) zeile "$BEHAELTER antwortet nicht mit MySQL 8.4 (${fassung:-keine Antwort}) — erst: bash tools/sandbox/plattform.sh mysql84"
       exit 2 ;;
esac

melde "Bestand nach MySQL $fassung"
quelle=$(php -r '$c = require $argv[1]; preg_match("/dbname=([^;]+)/", $c["db"]["dsn"], $t); echo $t[1];' "$KONFIG")
my -e "DROP DATABASE IF EXISTS \`$DB\`; CREATE DATABASE \`$DB\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;" || exit 1
my "$DB" < "$WURZEL/server/schema.sql" || { zeile "schema.sql läuft nicht auf MySQL $fassung."; exit 1; }
# Die Vorgabezeilen aus schema.sql gehen vorher: Der Bestand bringt seine mit.
{ echo 'SET FOREIGN_KEY_CHECKS=0;'
  my -N "$DB" -e 'SHOW TABLES' | sed 's/.*/DELETE FROM `&`;/'; } | my "$DB" || exit 1
mariadb-dump --no-create-info --complete-insert --skip-triggers --hex-blob --skip-tz-utc "$quelle" \
    | sed '/^\/\*M\?!999999/d' | my "$DB" || { zeile "Der Bestand ließ sich nicht einspielen."; exit 1; }
zaehle() { echo 'SELECT (SELECT COUNT(*) FROM missions), (SELECT COUNT(*) FROM users), (SELECT COUNT(*) FROM track_stuecke);'; }
hier=$(zaehle | mariadb -N "$quelle"); dort=$(zaehle | my -N "$DB")
[ -n "$hier" ] && [ "$hier" = "$dort" ] || { zeile "Bestand ungleich: MariaDB [$hier], MySQL [$dort]"; exit 1; }
zeile "Einsätze, Konten, Spurstücke: $(echo $dort)"

melde "Anlage auf MySQL stellen"
trap zurueck EXIT
trap 'exit 130' INT TERM HUP
( umask 077; cat "$KONFIG" > "$SICHER" )
php -r '[$_, $p, $port, $db] = $argv; $c = require $p;
    $c["db"] = ["dsn" => "mysql:host=127.0.0.1;port=$port;dbname=$db;charset=utf8mb4", "user" => "root", "pass" => "probe"] + $c["db"];
    file_put_contents($p, "<?php\nreturn " . var_export($c, true) . ";\n");' "$KONFIG" "$PORT" "$DB" || exit 1
sleep 3
# NACHSEHEN, NICHT GLAUBEN: Die Anwendung selbst nennt ihre Datenbank.
ist=$(cd "$WURZEL/server" && php -r 'require "db.php"; echo db()->query("SELECT VERSION()")->fetchColumn();')
[ "$ist" = "$fassung" ] || { zeile "Die Anwendung steht auf $ist, nicht auf $fassung."; exit 1; }
zeile "die Anwendung antwortet von $ist"

melde "$ART"
if [ "$ART" = komplett ]; then
    php "$WURZEL/tools/proben/komplett/probe.php" --pruefdb="$PRUEFDB"
else
    MOTOR=chromium python3 "$WURZEL/tools/referenzdatensatz/vergleich/kreislauf.py" \
        --art edbak --frisch --ausgabe /tmp/kreislauf-mysql84
fi
rc=$?
melde "$ART auf MySQL $fassung: $([ $rc = 0 ] && echo grün || echo "ROT, rc $rc")"
exit $rc
