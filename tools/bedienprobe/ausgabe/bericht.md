# Klickprobe — Bericht

Lauf gegen `https://127.0.0.1:8443` — 1280 px als Zeigergerät (Sollhöhe 36 px).
**2 von 2 Wegen erfüllt**, 0 verfehlt.

| Weg | Paket | Prüfpunkt | Breite | Soll | Ist | |
|---|---|---|--:|---|---|---|
| `ap4a-kurzname-im-band` | AP4a | M-S9-08 V2 | 1280 px (36) | je Breite: <1024 alle · 1024–1199 nur der Kurzname (4 px) · ≥1200 alle (12 px); die freie Breite wird gemeldet, nicht verlangt | **21 von 21 Nebentexten sichtbar, davon 4 von 4 mit Kurznamen („BW Hoch", „BW-NA", „VEF", „BW-NA"), Datum 109 px, frei 55 px für 55 nötige (0 Ellipsen), 0 Kurznamen an einem mehrfachen Tag, Einrückung 12px** | erfüllt |
| `ap4a-typ-beim-zusammenfuehren` | AP4a | M-S9-09 Vc | 1280 px (36) | Zeile „Typ" nennt BEIDE Typen und die Kleinzeile · Zusatz der Quelle nennt „Bergwacht" und „BW Hoch" | **Zeile „Typ" = „Standard oder Bergwacht" (Kleinzeile: „Folgt dem Rettungsmittel, das du unten wählst."), Zeile „Art" = „luftgebunden", 4 Wahlzeilen, 1 nennen den Typ, 1 den Kurznamen** | erfüllt |

## Grenzen dieses Laufs

- Gefahren in chromium; die anderen beiden Engines haben je einen eigenen Lauf
  und Bericht (`ausgabe-firefox/`, `ausgabe-webkit/`). Ein echter Safari ist es nicht.
- Die Adressabfrage lief gegen die Attrappe (`attrappe.mjs`), nicht gegen
  den echten Dienst — der Prüfstand hat dorthin keinen Netzzugang.
- Gemessen wurde bei **1280 px** als **Zeigergerät** — nicht mit Handschuhen und
  nicht an einem echten Gerät.
