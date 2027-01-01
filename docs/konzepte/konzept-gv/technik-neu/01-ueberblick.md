## Architekturüberblick {#ueberblick}

```
Garmin-Uhr (Monkey C) ──┐
Handy (Kotlin) ─────────┼─ HTTPS, JSON ──► ingest.php, pair.php ──┐
  ▲ Data Layer          │  X-Device-Id, X-Api-Key                 │
Wear-OS-Uhr (Kotlin) ───┘                                         ├─► MySQL / MariaDB
                                                                  │   sicherungen/ (Dateien)
Browser ─── HTTPS, Sitzung ──► *.php (Seiten), api/… (JSON) ──────┘
  Ver- und Entschlüsselung, Karten, Import, Export
```

- **Der Server ist geräteneutral.** Er kennt nur den Vertrag (`JSON-Vertrag.md`), keine Gerätetypen.
- **Geschütztes wird auf dem Gerät oder im Browser verschlossen.** Der Server prüft Form und Größe, nie den Inhalt.
  Was verschlossen ist und was nicht: §katalog. Gegen wen das hält: `Bedrohungsmodell.md`; bei Widerspruch gilt jenes.
- **Zeiten** liegen in UTC und werden in der Zeitzone der Installation angezeigt (Vorgabe Europe/Berlin).
- **Jede Abfrage ist nach `user_id` getrennt.** Eine fremde Kennung ergibt 404, nicht 403.
- **Ein Gerät löscht lokale Daten erst, wenn der Server sie bestätigt hat.**
- **Kein Framework, kein Bauschritt, keine fremde Quelle zur Laufzeit.** PHP 8.2, JavaScript ohne Übersetzer,
  Bibliotheken und Schriften liegen im Repositorium (`Lizenzen.md`).

Wer etwas ändert, beginnt bei `CLAUDE.md` (Regeln), dann Kapitel §entwickeln (Rezepte).
