# Klickprobe — Bericht

Lauf gegen `https://127.0.0.1:8443` — 1280 px als Zeigergerät (Sollhöhe 36 px).
**1 von 1 Wegen erfüllt**, 0 verfehlt.

| Weg | Paket | Prüfpunkt | Breite | Soll | Ist | |
|---|---|---|--:|---|---|---|
| `nachtdienst-sortierung-beginn` | R4-16 | Nr. 275 | 1280 px (36) | Am Nachtdienst sortiert „Beginn" chronologisch: aufsteigend in der Folge von start_sort (die Abendeinsätze vor denen nach Mitternacht), absteigend umgekehrt — nicht nach der Uhrzeit als Zeichenkette | **aufsteigend 19:09 · 22:20 · 00:20 · 01:40; absteigend 01:40 · 00:20 · 22:20 · 19:09; start_sort in day/range/suche: 4/4/4 Einsätze, gleich, zwei Ortsdaten** | erfüllt |

## Grenzen dieses Laufs

- Gefahren in chromium; die anderen beiden Engines haben je einen eigenen Lauf
  und Bericht (`ausgabe-firefox/`, `ausgabe-webkit/`). Ein echter Safari ist es nicht.
- Die Adressabfrage lief gegen die Attrappe (`attrappe.mjs`), nicht gegen
  den echten Dienst — der Prüfstand hat dorthin keinen Netzzugang.
- Gemessen wurde bei **1280 px** als **Zeigergerät** — nicht mit Handschuhen und
  nicht an einem echten Gerät.
