# Erzeuger

Zehn Befehle, die Dateien **herstellen** — keine Prüfmittel (E-PK-24).
Anlass: entfällt — Erzeuger (E-BR-05)

## Aufruf

```bash
bash tools/erzeugen/erzeugen.sh <name> [zusatz…]   # --liste
```

**Kein `alle`:** Sie schreiben ins Repositorium, jeder einzeln und auf Zuruf.

## Was es misst

Nichts — es erzeugt:

| Name | erzeugt |
|---|---|
| `design` | die Tabellen in `docs/Design.md`; mit `schreiben` ersetzt es sie dort (CLAUDE.md 5) |
| `logos` | Favicons, ICO und die 500-px-PNG **aus** den SVG der Produktmarke |
| `uhr-bilder` | die vorgerasterten Bildmarken der Uhr-App |
| `geraetemodelle` | `server/geraetemodelle.php` (+ `nachaufloesen`) |
| `wegwerfdomains` | die Liste der Wegwerf-Mailanbieter (Nr. 230) |
| `handbuchbilder` | die Bilder der Weboberfläche unter `docs/bilder/`: 1920 × 1080, zwei davon 414 × 896, aus dem Demo-Konto, feste Uhr, fester Bestand, Kacheln aus der örtlichen Ablage (`--nur`, `--ziel`) |
| `handbuchbilder-handy` | vier Bilder der Handy-App aus ihrem Bilderlauf |
| `handbuchbilder-uhr` | drei Uhrbilder aus dem Simulator |
| `pruefkonten` | 300+ Konten in der örtlichen Anlage (P-P3-16) |

## Was es braucht

`design`, `logos`, `uhr-bilder` nur die Quellen, `geraetemodelle` und `wegwerfdomains` **Netz**, `pruefkonten` eine Installation.
`handbuchbilder` eine Installation, `faketime` und `convert`; es **setzt das Demo-Konto der örtlichen Anlage zurück**.
`handbuchbilder-handy` die Ausbaustufe `android`, `handbuchbilder-uhr` die Ausbaustufe `uhr` und `faketime`.

## Erwartete Zahl

Keine — ein Erzeuger meldet, was er geschrieben hat. Die Tabellen von `design` aber
hält `bestand` (Regel `design`, seit R4-25, Nr. 209) an seine Ausgabe: Nach einer Änderung
an `ui.php`, `style.css` oder einem Symbol erzeugt der Prüfstand sie selbst (seit PU-06, Hinweis);
ohne ihn ist Stufe 1 rot. `handbuchbilder` liefert zweimal hintereinander dieselben Bytes; die Uhrbilder nicht, dort laufen Sekunden. `wegwerfdomains` schreibt **erst auf Zuruf**.

## Was es nicht kann

Nichts prüfen — dafür `tools/quelltext/` und `tools/proben/`.
