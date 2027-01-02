# Einspiellauf des Referenzdatensatzes

Spielt den erzeugten Datensatz über die **regulären Wege** ein — kein SQL (R4).

## Aufruf

```bash
sh lokal_einrichten.sh     # von Null: Datenbank, install.php, Admin, Demo-Konto aus der Fixture (vor `--stufen konto` entfernen)
sh lokal_starten.sh        # nur hochfahren: MariaDB, PHP-Server, TLS davor
sh pruefkonten.sh          # Prüfkonten admin und support, dazu je ein eingeladenes, wartendes, unbestätigtes und gesperrtes Konto (wiederholbar)
python3 einspielen.py --stufen konto
php  demo_kennzeichnen.php                     # zwingend vor der ersten Anmeldung
node passwort_setzen.mjs '<Einrichtungslink>' "$DEMOPW" rc.json   # DEMO_PASSWORT aus server/demo_lib.php
python3 ../generator/erzeugen.py               # schreibt generator/ausgabe/ — die Stufe ingest liest sendeplan.json daraus
python3 einspielen.py --stufen stammdaten,geraet,ingest,zuordnen,nachtragen,manuell,papierkorb,sperrliste,schneiden,loeschen,verdichten
node ../browser/csv_import.mjs && python3 messprotokoll.py && node sichtpruefung.mjs   # CSV-Import nur im Browser
```

## Was es misst

Sieben Wege: `pair.php`, `ingest.php`, `api/day.php`, `einsatz_form.php`,
`api/schneiden.php`, `api/wartungslauf.php` und die Oberfläche — seit S11-06e wie ein Browser ab Web 22:
Hülle, Blob und Schnitt verschließt es selbst, in Fassung 2 als Konto, Gerätedaten als zwei Demo-Geräte mit dem festen Schlüssel aus
`fixture/verschliessen.py`, gekoppelt mit Vergleichswert und Gerätebuch (`ortsdaten.py`, F-S11-43, -53). Stand der Stufen in `lauf.json`; warum die Reihenfolge so ist, steht an der Stufe in `einspielen.py`; `messprotokoll.py` misst das Sendeverhalten einer Uhr (E-P1-14).

## Was es braucht

Eine Installation hinter TLS auf `127.0.0.1:8443` — das Sitzungs-Cookie
trägt `secure`. Vorgaben: `admin@example.invalid` / `pruefstandzugang2026`,
`demo@gen-em.org` / `DEMO_PASSWORT` aus `server/demo_lib.php`, dazu `bilderlauf-admin@` und `bilderlauf-support@probe.invalid` (Passwörter in `pruefkonten.sh`). `lauf.json` und `rc.json` gehören
**einer** Installation und stehen in `.gitignore`; `rc.json` öffnet ohne Passwort.

## Erwartete Zahl

Alle Stufen ohne Abbruch, so viele Schnitte, Löschungen und Verdichtungen wie in den Quelldaten (19.11.2026: 5, 2, 20; `verdichten` hebt die Demo-Kennzeichnung dafür kurz auf, Nr. 459), **0** Klartext-Ortsdaten im Zielkonto, `sitzungsprobe.py` **2 von 2**, `sichtpruefung.mjs` ohne Befund — in rund fünf Minuten.

## Was es nicht kann

Den Browserschritt nachbauen (E-P1-10), auf `edka2:` umstellen (E-S10-15) oder einen Menschen vergleichen lassen: Den Vergleichswert
rechnet es auf beiden Seiten selbst. Kacheln und Mail sieht es nicht, die Sperrliste geht je Installation einmal.
