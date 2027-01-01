### Die Apps {#app-auslieferung}

| Tag | Was geschieht |
|---|---|
| `android-vX.Y.Z` | App-Tor, Bau **ohne** Geheimnisse, Pflichtfreigabe, Signatur auf frischem Läufer ohne Gradle, Ablage nach `server/apk/` |
| `uhr-vX.Y.Z` | App-Tor, Store-Paket `.iq` als Artefakt des Laufs; in den Store lädt es die BetreiberIn |

- **App-Tor:** grüne Stufe 1 auf demselben Baum, und der Commit liegt auf `main`. Der Tag muss zur Fassung passen.
- **Bau und Signatur sind zwei Jobs,** weil fremder Build-Code die Umgebung seines Schritts liest und ein
  Hintergrundprozess auch die des nächsten.
- **Geprüft wird nach dem Signieren** (`tools/kette/appbau.sh`): genau ein Zertifikat, das erwartete, beide Apps gleich
  signiert (der Data Layer verlangt es), Paketname und Fassung.
- **Ablage** (`apkablage.py`): hochladen als `.teil`, zurückholen, vergleichen, umbenennen und erst dann die ältere
  Fassung löschen. Je Gerät bleibt nur die neueste.
- Ein Probelauf (`app_probelauf`) baut und signiert, legt aber nichts ab.
- Der App-Signaturschlüssel lässt sich nicht zurücksetzen. Er liegt nur in der Umgebung `produktion`.
