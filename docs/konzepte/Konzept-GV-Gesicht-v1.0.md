---
kuerzel: GV
titel: Gesicht v1.0 (Namen, Oberfläche, Manifest, Vertrag, Dokumentation)
stand: gebaut, Abnahme offen
freigegeben_am: 2027-01-01
datum: 2026-12-31
gelesen_gegen:
  einsatzdoku-luftrettung: f35c39f
  fassungen: Web 27.0.1, Uhr 6.0.2, Android 0.27.1
gehoert_zu: Rahmenplan Schritt 13 (P7)
voraussetzung: Schritt 28 ohne offene Codearbeit (Gerätetests dürfen parallel laufen)
danach: Schritt 14 (P8) mit Konzept MB
code_enthalten: nein
pakete: [GV-01, GV-02, GV-03, GV-04, GV-05, GV-06, GV-07, GV-08, GV-09, GV-10, GV-11, GV-12, GV-13, GV-14, GV-15]
offene_fragen: []
---

# Konzept GV: Gesicht v1.0

## Statusblock

| | |
|---|---|
| Stand | **Alle Pakete gebaut**, Pull Request am Ende von GV-15. Umsetzung seit 2027-01-01, Zweig `claude/project-thread-e1ml0n`, Backlog-Spanne 600 bis 619. Freigegeben von der BetreiberIn am 2027-01-01, beide Mockups in Variante B |
| In Arbeit | nichts; gemergt am 2027-01-02 (PR #202), auf Staging geprüft; es folgt der Produktiv-Tag (GV-M2) |
| Erledigt | GV-01 (Web 27.1.0), GV-02 (Web 28.0.0), GV-03 (Vertrag 1.0, ohne Fassung), GV-04 (Web 28.0.1), GV-05 (Web 28.1.0), GV-06 (Web 28.2.0), GV-07 (Web 28.3.0), GV-08 (Werkzeuge, ohne Fassung), GV-09 (Web 28.3.1, Android 0.27.2, Uhr 6.0.3), GV-10 (Web 28.4.0), GV-11 (Web 28.4.1), GV-12 (Dokument, ohne Fassung), GV-13 (Web 28.4.2), GV-14 (Web 28.4.3), GV-15 (ohne Fassung) |
| Hakt | nichts |
| Prüfdokument | `Pruefdokument-GV-Gesicht-v1.0.md`, abgeschlossen, 11 Punkte |

Dieses Konzept legt keine Versionsnummern fest. Je Paket steht nur die Stufe.

## 1. Aufgabe

**Auftrag (BetreiberIn, 2026-12-31):** Konzept für Schritt 13, offene Fragen vorab klären, noch kein Code.

**Ergebnis, das erreicht sein muss:**

1. Der alte Name „Einsatzdoku" steht nur noch dort, wo Abschnitt 4 ihn ausdrücklich ausnimmt.
2. Der JSON-Vertrag beschreibt genau das, was Server und Clients tun, und trägt die Fassung 1.0.
3. Die Dokumentation ist nach Zielgruppen geschnitten, auf rund ein Drittel gekürzt und ohne Fassungsgeschichte.
4. NAdoku lässt sich als „NAdoku Web" auf den Startbildschirm legen.
5. Die Backlog-Punkte aus Abschnitt 6 sind erledigt.
6. Schritt 14 kann den Baum übernehmen, ohne Texte oder Namen noch einmal anzufassen. Ausnahme ist das Markenset (Konzept MB).

**Nicht Teil der Aufgabe:**

| Thema | Wo es hingehört |
|---|---|
| Logos, Farben, Token-Namen, Lizenztext der Marke | Konzept MB, Schritt 14 |
| Neues Repo, Umzug, Kette dort, Link auf die Lizenz in der Fußzeile (`ui_fuss_seite()`) | Schritt 14 (R68, F-MB-09) |
| Altformate und Anhebungswege entfernen | Schritt 14 (Nr. 46, 187) |
| Übernahme des eigenen Bestands | Schritt 14 (Nr. 324). Dieses Konzept legt nur fest, wann welches Backup entsteht (Abschnitt 5) |
| Rechtstexte | Schritt 14 (Nr. 400) |

## 2. Bestand (gemessen am 2026-12-31)

| Bereich | Befund |
|---|---|
| Langform | „Gen-EM Einsatzdokumentation Notarzt" ist die Vorgabe `INSTANZ_NAME_VORGABE` in `instanz_lib.php` und steht damit an einer Stelle, nicht mehr an zwanzig. Eine eingestellte Installation überschreibt sie |
| Dateinamen | `einsatzdoku-backup-…`, `einsatzdoku-komplett-…`, `einsatzdokumentation_export_…` |
| Kennungen in Dateien | sieben: `einsatzdoku-backup`, `-backup-manifest`, `-notarzt`, `-adminsicherung`, `-protokollarchiv`, `-demo-fixture`, `-demo-rohbestand` |
| Apps und Uhr | tragen die alten Kennungen nicht |
| Demo-Passwort | steht in 43 Dateien samt Archiv und Konzepten, die meisten unter `tools/` |
| Vertrag | Fassung 2.3, 1 147 Zeilen. Die Fassung wird nicht übertragen |
| Handbuch | 7 278 Zeilen, davon 2 701 zu Verwaltung und Betrieb (Kapitel 11 und 12) |
| `Technik.md` | 15 771 Zeilen, davon 9 419 im Kapitel „Zentrale Abläufe" und 1 382 im Runbook |
| `server/version.php` | 9 030 Zeilen, fast nur Fassungsgeschichte |
| Hilfe | `hilfe.php` und `ueber.php` rendern die Markdown-Dateien zur Laufzeit; die Kette liefert sie mit |
| Hilfe-Verweise | 34 verschiedene Ziele `hilfe.php#…` in `server/`, 13 davon in den Kapiteln 11 und 12 |
| Manifest | keins. Die CSP steht auf `default-src 'none'`, ein Manifest wäre gesperrt |

**Befunde, die den Entwurf bestimmen:**

| Nr. | Befund |
|---|---|
| F-GV-01 | R72 beschreibt das Handbuch als statisches HTML unter `server/hilfe/`. Gebaut ist seit Schritt 10b eine Seite, die zur Laufzeit rendert. Der Zweck (Hilfe passt zur installierten Fassung, keine fremde Quelle) ist erfüllt |
| F-GV-02 | Das Maß „ein Drittel" wurde beschlossen, als das Handbuch 2 700 Zeilen hatte |
| F-GV-03 | Die Einsatztabelle rollt aus zwei Gründen, die Fehler sind: `.tabelle th.sortable` setzt `nowrap` und hebt den gewollten Umbruch von „Sekundär&shy;transport" auf; und im Demo-Bestand macht ein Prüfwert im Feld Alter die Spalte 156 statt rund 53 px breit |
| F-GV-04 | Diese beiden Fehler zu beheben reicht nicht: Bei 1 280 px fehlen in der Suche danach noch 182 px, im Zeitraum 142 px |
| F-GV-05 | Der Stand „aktuell" eines Konto-Backups kommt in der Liste aus `konto.json`, auf der Kontoseite aus dem Zeitpunkt der vorhandenen Dateien. Beides öffnet kein Paket. Nach dem Wechsel der Kennung zeigten nicht mehr lesbare Pakete weiter „aktuell" |
| F-GV-06 | Das Komplett-Backup wird an „Komplett-Backup der Installation" im Kopf erkannt, nicht am Produktnamen. Der Kennungswechsel macht es nicht unlesbar |
| F-GV-07 | Ein eingeladenes Konto hat den Status `aktiv`; erkennbar ist es am fehlenden Passwort (`password_hash` ist NULL) |
| F-GV-08 | Der Vertrag sagt zu 413 „beschrieben, nicht umgesetzt". Das gilt für Garmin; die Handy-App halbiert bereits (`SenderTest`) |
| F-GV-09 | Die Punkte Nr. 521, 541 und 542 standen auf „nächste Backlog-Runde", die vor v1.0 nicht mehr geplant ist |
| F-GV-10 | R11 sagt noch, v1.0 lese die 7.x-Sicherung. Nr. 324 (E-P5c-127) hat das überholt: Quelle ist die letzte Fassung vor 1.0 |
| F-GV-11 | **Zwei Altersschwellen vergleichen die Hauptnummer der Web-Fassung:** `>= 26` beim eigenen Backup (`einstellungen.php`), `>= 27` beim Konto-Backup (`edbak_paket_zu_alt()`). Beginnt die Zählung mit 1.0 neu, weist die Anwendung **jedes selbst erzeugte Backup** als zu alt ab. Gefunden in der Gegenprüfung |
| F-GV-12 | Nach einer Aktualisierung gilt auf einer bestehenden Anlage weiter das alte Demo-Passwort, bis das Demo-Konto zurückgesetzt wird. Den Reset löst nur ein angemeldetes Demo-Konto, ein Demo-Gerät oder die Verwaltung aus |
| F-GV-13 | Ein Backup mit fremder Kennung bekommt heute keinen verständlichen Satz: Das eigene Backup endet mit „abgelehnt (format)", und das erst nach dem Hochladen; das Konto-Backup gilt als beschädigt |
| F-GV-14 | Drei gedruckte Blätter tragen Adressen in die Hilfe, deren Marken die Neufassung bräche: Schlüsselblatt, Codeblatt, Notfallblatt. Sie liegen schon auf Papier vor. Das Schlüsselblatt nennt zusätzlich das Altrepo |
| F-GV-15 | Prüfmittel lesen Inhalte aus den Dokumenten: die Rollenmatrix aus `Technik.md` 4.37 (`proben/rollen`), das Jobregister aus 4.7 (`jobregister.php`), Gliederung und Abschnittsverweise (`dokumente.py`), 26 Ausnahmen der Textprobe für `Technik.md` |
| F-GV-16 | Das Formular unter Verwaltung → Installation zeigt den geltenden Namen und speicherte ihn mit. Wer dort je gespeichert hat, hat die **alte** Vorgabe als eigenen Namen abgelegt, und E-GV-01 greift auf dieser Anlage nicht. Gefunden in GV-01; künftig wird die Vorgabe leer abgelegt, ein Altwert braucht einen Handgriff (Abschnitt 5) |
| F-GV-17 | Die Mailtexte setzten einen weiblichen Artikel vor den einstellbaren Namen („Willkommen bei der …"). Mit „Gen-EM NAdoku" wäre das falsches Deutsch geworden. Gefunden in GV-01 |
| F-GV-18 | **Drei Regeln des Vertrags halten die eigenen Clients nicht ein:** Das Handy kennt `kept_ort` nicht (Nr. 600), die Uhr wertet `rejected` und `kept_*` nicht aus (Nr. 601), die Uhr halbiert bei 413 nicht (Nr. 602). Kein Datenverlust. Gemeldet, nicht behoben; der Vertrag nennt sie in Abschnitt 0 |
| F-GV-19 | Der alte Vertrag war an neun Stellen falsch: Einsatzhülle innen noch Fassung 1, Mindestgröße 130 statt 138 Byte, „vier" statt fünf Anliegen an `pair.php`, der Block `schluessel` fehlte in `start`, 202 und drei 409 fehlten in `bestaetigen`, `klartext` verlangte ein Parken, das kein Client tut, Firmware der Uhr als Zahl statt als Liste, der Fall `id: 0` fehlte, ebenso der Fall `uhr_gesperrt` bei `kept_phases` |
| F-GV-20 | Elf Kommentare unter `server/` verweisen auf „JSON-Vertrag 4.4", vier unter `server/` und `watch/` auf eine „Fassung 1.3". Beides gibt es nicht; gemeint sind 2.1 und 5. Gehört zu GV-09 |
| F-GV-21 | Mehr Plaketten als in Nr. 541 genannt trugen den falschen Ton: „läuft" am Komplett-Backup, „Gerät merken an", „Adresssuche an", „N aktiv" und „nachgewiesen" waren blau statt grün; „keines" bei den Backup-Zielen war orange, auf der Statusseite neutral. Behoben in GV-04 |
| F-GV-22 | Auf 360 px ragt ein langer Name ohne Leerzeichen in der Kontenliste unter die Plakette (gesehen an `umlauf-edbak@example.invalid`); das Warnzeichen macht es deutlicher. Gehört zu GV-05 |
| F-GV-23 | Mit der Spalte „Status" blieben dem Namen in der Kontenliste bei 1 024 px noch rund 50 px. Das Mockup zeigte nur 1 280 px. Behoben in GV-05: „Seit" erscheint erst ab 1 200 px |
| F-GV-24 | Konto-Backups des Demo-Kontos aus der Zeit vor GV-05 bleiben auf der Platte liegen und sind in der Oberfläche nicht erreichbar, weil die Kontoseite die Karte beim Demo-Konto ausblendet. Sie schaden nicht und werden nicht von selbst gelöscht. Wer sie loswerden will, löscht den Kontoordner unter `server/sicherungen/` von Hand |
| F-GV-25 | Die Tageskachel zeigte einen Fehleinsatz nie, obwohl das Handbuch es beschrieb: `api/day.php` lieferte das Feld nicht, weil es kein `day_col` trug. Behoben in GV-06 |
| F-GV-26 | Der Demo-Bestand enthält Einsätze mit Testzeichenketten („<img src=x …"), und die Datenbank setzt Geräteanlage und laufende Nummern mit der echten Uhr. Beides gehört nicht ins Handbuch. Der Bildlauf nimmt deshalb einen festen Diensttag ohne diese Einträge, setzt die Gerätedaten auf feste Werte und zählt die Nummern im Bild neu |
| F-GV-27 | Die Karte der Tagesübersicht passt ihren Ausschnitt mal vor, mal nach dem Wachsen ihres Behälters ein. Sichtbar ist das nicht, die Bilder wichen aber um bis zu 3 400 Bildpunkte an den Linienkanten ab. Der Bildlauf setzt die Karte vor dem Abzug einmal neu; an der Anwendung ist nichts geändert |
| F-GV-28 | Die Wortliste aus Nr. 409 kannte nur eine Schreibweise. Rund 270 weitere Sätze („SEIT WEB …", „nicht mehr", „seit jeher") und rund 130 kurze Kennungen wie „(E8)" oder „(S9/AP6)" fielen erst mit einer zweiten, weiteren Suche auf. Behoben in GV-09 |
| F-GV-29 | Das „?" der Betriebsseiten, die im Wartungsmodus offen sind, führte in der Wartung auf eine 503: `hilfe.php` steht nicht in `WARTUNG_AUSNAHMEN`. Genau dann liest man die Anleitung zum Update. Behoben in GV-10 |
| F-GV-30 | Das alte Handbuch beschrieb eine zehnte Phase „Beendigung", eine Seite „Einsatzübersicht Zeiten" und das Einrichten der Uhr ohne Kopplung. Keines davon gibt es im Code: Es sind neun Phasen, der Abschluss ist eine bestätigte Aktion, und die Uhr kennt nur die Kopplung. Gefunden beim Neuschreiben am Quelltext (GV-11) |
| F-GV-31 | Die Kette kennt das App-Zertifikat an zwei Stellen: als Variable `APK_ZERTIFIKAT_SHA256` und mit Anfang und Ende fest in `tools/kette/appbau.sh`. Wer selbst hostet, muss beide ändern. Ebenso setzt der Bau der Kette keine eigene Serveradresse. Beides steht so in `docs/Installation.md` 7; geändert wird es nicht, weil die Doppelung ein vertauschtes Zertifikat fangen soll (GV-12) |
| F-GV-32 | Die alten Texte sagten an mehreren Stellen etwas Falsches: „Was ist NAdoku?" und README behaupteten, ein Gerät bekomme den Schlüssel ohne zweiten Kanal, obwohl seit Web 25 sechs Ziffern verglichen werden; das Design-Dokument nannte Farben und eine Option, die es nicht mehr gibt. Abschalten lässt sich nur die Adresssuche, nicht die Karte. Berichtigt nach dem Code (GV-14) |
| F-GV-33 | `android/LIESMICH.md` hat 1 571 Zeilen und erzählt wie die alten Dokumente. Es steht in keiner Zeile der Tabelle „Umfang je Dokument" und bleibt deshalb; Übergabe an die Inventur in Schritt 14 (GV-14) |
| F-GV-34 | Der CSV-Kreislauf meldete fünf Abweichungen: GV-14 hat die Feldbeschreibungen in `export.js` bereinigt, das eingecheckte Vergleichsarchiv trug noch die alten. Die Daten selbst stimmten. Archiv neu gezogen; in GV-14 war die Probe nicht nachgefahren (GV-15) |
| F-GV-35 | Der Messstand nahm als Messjahr das Jahr der Uhr. Er las es aus `?d=…`, das längst eine Kennung trägt, und fiel still auf die Uhr zurück; am 1. Januar war das Jahr leer und die Probe rot. Das Jahr kommt jetzt aus den Jahreslinks der Seitenleiste, ohne Ersatz durch die Uhr (GV-15) |
| F-GV-36 | Stufe 2 nach dem Merge war im ersten Anlauf rot: Die Rückwegprobe wartete in Firefox einmal 30 s vergeblich auf „passt aber nicht zu diesem Konto". **Ursache nicht gefunden.** Dieselbe Probe danach auf Staging in Firefox 21/0, die Stelle 250-mal wiederholt (150 örtlich, 100 auf Staging) ohne Fehler, der Neustart des Laufs grün. Tritt es wieder auf, ist es ein Backlog-Punkt |

## 3. Entscheidungen

| Nr. | Entscheidung | Status |
|---|---|---|
| E-GV-01 | E-Mails und alle anderen Stellen tragen „Gen-EM NAdoku". „Einsatzdokumentation Notarzt" bleibt nur als Unterzeile der Anmeldeseiten | BetreiberIn, 2026-12-31 |
| E-GV-02 | Dateinamen **und** innere Kennungen werden auf „nadoku" umgestellt, **ohne Übergangslösung**. Grund: Es gibt nur den eigenen Bestand der BetreiberIn, und davon entsteht ein neues Backup. Löst für diese Kennungen R5 ab | BetreiberIn, 2026-12-31 |
| E-GV-03 | Die Dokumentation wird auf rund ein Drittel des heutigen Umfangs gekürzt, `Technik.md` eingeschlossen | BetreiberIn, 2026-12-31 |
| E-GV-04 | Der JSON-Vertrag beginnt als Fassung 1.0. Die Zählung 2.x endet | BetreiberIn, 2026-12-31 |
| E-GV-05 | Die Web-App nimmt die fertigen Symbole aus dem Branding-Repo, Name „NAdoku Web". Löst die eigene Browser-Marke aus R70 ab | BetreiberIn, 2026-12-31 |
| E-GV-06 | Nr. 521, 541 und 542 kommen in diesen Schritt | BetreiberIn, 2026-12-31 |
| E-GV-07 | `hilfe.php` bleibt, wie es gebaut ist (F-GV-01). Das Betreiberhandbuch bekommt eine eigene Seite, weil die Hilfe-Verweise der Verwaltung dorthin zeigen müssen. Sie ist wie die Hilfe **ohne Anmeldung** lesbar: Beim Wiederanlauf kann sich niemand anmelden. Sie enthält deshalb nichts über die konkrete Anlage | BetreiberIn, mit der Freigabe 2027-01-01 |
| E-GV-08 | Das Changelog beginnt mit v1.0 neu, in Stichpunkten (R15). Die Fassungsgeschichte in `version.php` und `android/version.properties` entfällt. Beides bleibt in der Historie des Altrepos | angekündigt, kein Widerspruch |
| E-GV-09 | Screenshots entstehen vollständig aus Werkzeugen, auch die der Handy-App. Einzige Ausnahme sind Bilder vom Startbildschirm des Geräts (GV-07); dort genügt Text. So lassen sie sich in Schritt 14 im neutralen Aussehen neu erzeugen (Q-MB-04). Ändert R72, das dafür den Gerätetest vorsah | BetreiberIn, mit der Freigabe 2027-01-01 |
| E-GV-10 | Fremde Namen bleiben: Der Titel „Einsatzdokumentation Christoph 17" in `import_profiles.js` gehört zu einer Excel-Vorlage von außen, die der Export nachbildet. Schon am 23.09.2026 so entschieden (`textprobe-ausnahmen.json`) | bestätigt |
| E-GV-11 | Die Altersprüfung eines Backups hängt künftig an der Kennung, nicht an der Fassungsnummer (F-GV-11): Was `nadoku-…` trägt, ist jung genug | BetreiberIn, mit der Freigabe 2027-01-01 |
| E-GV-12 | Das Manifest folgt der Zeichenwahl des Kontos wie das Browser-Symbol: zwei feste Dateien (Hubschrauber, NEF), der Seitenkopf wählt. Ohne Anmeldung gilt der Hubschrauber. Farben und Symbole darin gehören zum Markenset (Konzept MB) | BetreiberIn, mit der Freigabe 2027-01-01 |
| E-GV-13 | Aus R70 und E-PV-6 entfallen das angepasste Launcher-Symbol der Handy-App und die eigene Nadel der Web-App. Handy-App und Web-App unterscheiden sich am Namen | Folge aus E-GV-05 |
| E-GV-14 | Einsatztabellen in Variante B: eine Spalte „Merkmale" statt vier Hakenspalten | BetreiberIn, 2027-01-01 |
| E-GV-15 | Kontenliste in Variante B: eigene Spalte „Status", sortierbar, mit Filtern „eingeladen" und „gesperrt" | BetreiberIn, 2027-01-01 |
| E-GV-16 | Neues Demo-Passwort `teekanne-wanderstock-58` | BetreiberIn, 2027-01-01 |
| E-GV-17 | `betreiberhandbuch.php` steht in `WARTUNG_AUSNAHMEN` (F-GV-29), das Handbuch für NutzerInnen nicht. Die Seite trägt den Wartungsbalken wie die Betriebsseiten | Umsetzung, 2027-01-01 |

## 4. Was „Einsatzdoku" noch tragen darf

Nur diese Stellen, jede andere ist ein Fehler:

1. Changelog, Archive, `Backlog-Erledigt.md`, abgeschlossene Konzepte.
2. Die Unterzeile „Einsatzdokumentation Notarzt" auf den Anmeldeseiten und beschreibender Text wie „Dokumentation von Notarzteinsätzen".
3. Der Name des heutigen Repos, bis Schritt 14 ihn ablöst.
4. Der fremde Blattname (E-GV-10).
5. Der Eintrag in der Liste schwacher Passwortwörter, wo „nadoku" dazukommt.
6. Die Erkennung der alten Kennung, damit die Abweisung sagen kann, was zu tun ist, samt ihrer Probe.
7. Die Probe, dass ein altes Komplett-Backup erkannt wird, und die Köpfe alter Migrationen.

## 5. Backups beim Wechsel der Kennung

**Stichtag T** ist der Augenblick, in dem die Fassung mit GV-02 auf der jeweiligen Anlage läuft. Staging und Produktiv haben je ihren eigenen.

| Was | Vor T erzeugt | Ab T |
|---|---|---|
| Eigenes Backup (`.edbak`) | nicht mehr einspielbar, wird mit klarer Meldung abgewiesen | neu erzeugen |
| Konto-Backup der Verwaltung | nicht mehr einspielbar und nicht freigebbar, zählt nicht mehr als „aktuell" | „Alle sichern" |
| Komplett-Backup | **bleibt einspielbar** (F-GV-06) | normal weiter |
| Protokollarchiv | bleibt lesbar, die Kennung wird nur geschrieben | normal weiter |
| Excel- und CSV-Export | bleibt importierbar, der Import hängt nicht am Dateinamen | neuer Dateiname |

**Reihenfolge auf Produktiv** (nach dem Merge, wenn Staging abgenommen ist):

1. **Vor dem Tag:** ein eigenes Backup herunterladen. Es ist der Rückfall und nur mit der alten Fassung lesbar.
2. **Tag setzen und freigeben.** Die Kette verlangt davor ein frisches Komplett-Backup.
3. **Direkt danach:** neues eigenes Backup herunterladen, dann Verwaltung → Konto-Backups → „Alle sichern". Bis dahin meldet der Status zu Recht fehlende Backups, womöglich auch per Mail.
4. **Direkt danach:** Demo-Konto zurücksetzen (F-GV-12). Dasselbe gilt für Staging nach dem Merge.
5. **Direkt danach:** Verwaltung → Installation ansehen. Steht im Feld „Name" noch „Gen-EM Einsatzdokumentation Notarzt", das Feld leeren und speichern (F-GV-16). Dasselbe gilt für Staging.
6. **Prüfen:** das neue eigene Backup in ein zweites, leeres Konto **auf Produktiv** einspielen, danach dieses Konto löschen. Nicht auf Staging: Das liegt bei einem anderen Hoster, und Zeiten, Besatzung und Diensttag-Notizen stehen im Klartext.
7. **Aufheben:** Alte Backups erst löschen, wenn v1.0 abgenommen ist.

**Zurück auf die alte Fassung:** Ein nach T erzeugtes Backup liest die alte Fassung nicht. Der Rückweg ist der alte Tag mit dem Komplett-Backup aus Punkt 2.

**Übernahme in Schritt 14:** Die Quelle ist **nicht** das Backup aus Punkt 3, sondern ein frisches eigenes Backup unmittelbar vor dem Umzug, aus der dann laufenden Fassung. Backups von vor T kommen in keinem Fall in die v1.0. Daraus folgen zwei **Bedingungen an Schritt 14**:

1. Der Umzug beginnt erst, wenn Produktiv die Fassung aus diesem Konzept fährt und Punkt 6 bestanden ist.
2. Die Altersprüfung hängt an der Kennung (E-GV-11). Sonst weist v1.0 das Backup und danach auch jedes eigene ab.

Hat sich das Format bis dahin nicht geändert, genügt der gewöhnliche Import, und das Einmal-Skript aus Nr. 324 entfällt. Das entscheidet das Konzept zu Schritt 14.

## 6. Fragen und Antworten

| Nr. | Frage | Antwort |
|---|---|---|
| Q-GV-01 bis -06 | Name, Kennungen, Umfang, Vertrag, Symbol, Backlog | beantwortet, E-GV-01 bis -06 |
| Q-GV-07 | Einsatztabellen (Nr. 342), Mockup `konzept-gv/mockups/GV-01-einsatztabellen.png` | **entschieden, E-GV-14.** Empfehlung B: Die vier Hakenspalten werden eine Spalte „Merkmale" mit Plaketten, wie sie die Handykachel schon zeigt. Rollt ab 1 280 px nicht mehr (gemessen: 0 px in Suche und Zeitraum, bei 1 024 px noch 183 und 143). Preis: Sortieren nach „Winde" allein entfällt. Variante A behebt nur F-GV-03 und rollt bei 1 280 px weiter |
| Q-GV-08 | Kontenliste (Nr. 594), Mockup `konzept-gv/mockups/GV-02-kontenliste.png` | **entschieden, E-GV-15.** Empfehlung B: eigene Spalte „Status" (aktiv, eingeladen, wartet, unbestätigt, gesperrt), sortierbar, dazu Filter „eingeladen" und „gesperrt". Variante A setzt die Plakette unter den Namen |
| Q-GV-09 | Neues Demo-Passwort | **entschieden, E-GV-16.** Vorschlag `teekanne-wanderstock-58`. Gemessen mit „nadoku" in der Wortliste: erlaubt, Stufe „stark". Das alte fällt dann durch |

**Backlog in diesem Schritt:** Nr. 23 (GV-03), 541, 542, 523 (GV-04), 594, 595 (GV-05), 342 (GV-06), 521 (GV-08), 409 (GV-09).

## 7. Arbeitspakete

Jedes Paket wird einzeln umgesetzt, geprüft und hier fortgeschrieben. Modell: Opus. Fächerung: keine. Erst Code, dann die Neufassung der Dokumentation, weil sie das Endverhalten beschreibt.

**Doku-Pflicht während GV-01 bis GV-09:** Die heutigen Dokumente werden an der betroffenen Stelle knapp nachgezogen, wie `CLAUDE.md` 2 es verlangt, aber nicht ausgebaut.

**Prüfen:** Ab GV-02 gilt der Zweig als Hauptstufe, ein voller Prüfstand dauert dann rund 2½ Stunden. Je Paket laufen deshalb nur die betroffenen Proben; der volle Prüfstand läuft in GV-15.

**Neue Prüfmittel** (GV-07, GV-08) brauchen eine Backlog-Nummer als Anlass. Sie wird bei Paketbeginn angelegt, die Nummernspanne vorher reserviert.

### GV-01 Namen in Texten und Dateinamen
- **Inhalt:** Vorgabe des langen Namens nach E-GV-01. Dateinamen: `nadoku-backup-…`, `nadoku-komplett-…`, `nadoku_export_…`. Kopf des Komplett-Backups, Verbindungsprobe, Druck- und Exporttitel, Kopfkommentare, Sperrliste der Textprobe. Die Wortfolge „Komplett-Backup der Installation" bleibt stehen, an ihr hängt die Erkennung. Selbst eingestellte Namen bleiben.
- **Fertig, wenn:** eine Testmail und jede Mailvorlage den neuen Namen trägt, ein Export mit neuem und einer mit altem Dateinamen sich importieren lässt und ein Komplett-Backup von vorher erkannt wird.
- **Stufe Web:** Neben

### GV-02 Kennungen und Demo-Passwort
- **Inhalt, Kennungen:** die sieben aus Abschnitt 2 auf `nadoku-…`. Altersprüfung nach E-GV-11 an beiden Stellen. Der Browser prüft die Kennung **vor** dem Entsiegeln und Hochladen; alte Dateien bekommen auf jedem Weg denselben verständlichen Satz und sind von beschädigten zu unterscheiden (F-GV-13). Jeder Eintrag in `konto.json` vermerkt die Kennung seines Pakets; ohne Vermerk zählt es in Liste, Kontoseite, Status und Mail nicht als „aktuell" (F-GV-05). Kein Paket wird automatisch gelöscht.
- **Inhalt, Demo-Passwort:** neues Passwort (Q-GV-09), „nadoku" in die Liste schwacher Wörter. Die Werkzeuge lesen es künftig an einer Stelle statt in jeder Datei. Fixture und Referenz-Backup einmal neu erzeugen, deshalb beides in einem Paket.
- **Zieht nach:** Proben `container`, `wiederherstellung`, `schluesselwechsel`, `spur` (sucht nach dem alten Dateinamen und läuft ohne Treffer leer weiter), dazu `messstand/edbak.py`, `erzeugen/pruefkonten.php`, die Skripte unter `fixture/`; `Backup-Format.md` und die Stellen mit dem Demo-Passwort in `README.md`, Handbuch und Technik.
- **Hängt an:** GV-01, Q-GV-09
- **Fertig, wenn:** beide Kreisläufe (`csv`, `edbak`) ohne unerklärte Abweichung laufen; ein altes `.edbak` und ein altes Konto-Backup mit dem neuen Satz abgewiesen werden und nichts ändern; ein Backup mit neuer Kennung und der Fassung 1.0.0 im Kopf sich auf beiden Wegen einspielen lässt; auf einer aktualisierten, nicht neu eingerichteten Anlage nach dem Reset nur das neue Demo-Passwort gilt; die Suche nach altem Passwort und alten Kennungen nur Archive und Stellen aus Abschnitt 4 findet.
- **Stufe Web:** Haupt (Sicherungsformat bricht)

### GV-03 Vertrag 1.0
- **Inhalt:** `docs/JSON-Vertrag.md` gegen `ingest.php`, `pair.php`, Garmin- und Android-Code lesen. Berichtigen: `beginn` ist kein Ereignis, sondern der Sitzungsbeginn (Nr. 23); 413 je Client richtig beschreiben (F-GV-08); alle Fehlercodes vollständig, darunter 403 und 507. Fassungsgeschichte und die Tabelle „Stand der Durchsetzung" entfallen, sobald jede Zeile zutrifft. **Abschnittsnummern bleiben**, weil Code darauf verweist.
- **Hängt an:** nichts
- **Fertig, wenn:** jede Regel des Vertrags einer Stelle im Code zugeordnet ist und umgekehrt jeder Antwortcode im Vertrag steht. Die Zuordnung steht im Prüfprotokoll. Findet sich eine Abweichung, bei der der Code falsch ist, wird sie gemeldet, nicht nebenbei behoben.
- **Stufe:** keine, sofern kein Code geändert wird

### GV-04 Plaketten und Klassennamen
- **Inhalt:** Zuerst eine Liste aller Plaketten mit Soll-Ton und Soll-Symbol, auch der im Browser gebauten (Einsatztabelle, Import, Schneiden, Rechtstext-Vorschau). Dann die Töne nach Nr. 541. Warn- und Fehlersymbol setzt `ui_plakette()` selbst (Nr. 542), mit einer Ausnahme für Orange und Rot ohne Warnung, etwa Zählwerte, „neu" oder „Winde". Klassennamen nach Nr. 523.
- **Fertig, wenn:** jede Plakette der Liste ihrem Soll entspricht, `vollstaendigkeit.py` ohne Befund ist und die Tabellen in `Design.md` neu erzeugt sind.
- **Stufe Web:** Korrektur

### GV-05 Kontenliste und Demo-Konto
- **Inhalt:** Darstellung nach Q-GV-08, auch in der Ansicht unter 720 px und für den Support. „Eingeladen" nach F-GV-07. Das Demo-Konto wird an den vier Stellen aus Nr. 595 ausgenommen und zeigt „Demo, ohne Backup".
- **Hängt an:** GV-04, Q-GV-08
- **Fertig, wenn:** der Bilderlauf je ein gesperrtes, eingeladenes, wartendes und unbestätigtes Konto zeigt und eine Anlage, in der nur das Demo-Konto ohne Backup ist, null überfällige Konten, keine Mail und kein Paket meldet.
- **Stufe Web:** Neben

### GV-06 Einsatztabellen
- **Inhalt:** Darstellung nach Q-GV-07 für Suche, Zeitraum und Tagesübersicht, weil alle drei denselben Erzeuger nutzen. Der Umbruchfehler aus F-GV-03 wird in jedem Fall behoben, lange Werte im Feld Alter brechen um. Die Spalte folgt weiter dem Feldkatalog.
- **Hängt an:** GV-04, Q-GV-07
- **Fertig, wenn:** im Bilderlauf „Rollt bei" für Suche und Zeitraum ab 1 280 px leer ist.
- **Stufe Web:** Neben

### GV-07 Web-App-Manifest
- **Inhalt:** Manifest nach E-GV-12 mit Name „NAdoku Web", Start auf der Startseite, eigenes Fenster, Symbole 192 und 512 px, dazu maskierbar. `manifest-src 'self'` in der CSP, auch für Anmeldeseite und Einrichter. Verweise in beiden Erzeugern des Seitenkopfs. Kein Service Worker. Die Symbole holt `tools/erzeugen/logos.mjs`, das diese Dateien schon als ausgelassen nennt; keine Handkopie. Lizenz- und Dateiliste ziehen nach.
- **Ausgangslage im Branding-Repo** (nachgesehen am 2026-12-31, Stand `238e561`): Für Hubschrauber und NEF liegen je `icon-192`, `icon-512`, `icon-maskable-512` und ein `site.webmanifest` vor. Dieses nennt den Namen „NAdoku", keine Startseite und Symbole in der Webwurzel. Name, Start und Pfade setzt deshalb die Anwendung, Farben und Symbole übernimmt sie.
- **Hängt an:** nichts
- **Fertig, wenn:** Chromium beide Manifeste ohne Fehler zur Installation anbietet und die CSP-Probe keinen neuen Verstoß meldet. Der Nachweis an S24 und iPhone ist Handprüfung.
- **Stufe Web:** Neben

### GV-08 Bilder aus Werkzeugen
- **Inhalt:** Bilderlauf mit Schalter für die dunkle Darstellung (Nr. 521). Ein eigener Lauf erzeugt die Handbuchbilder mit festen Namen in 1920×1080 und 414×896 aus dem Demo-Konto. Handy-Bilder kommen aus dem Bilderlauf der App, drei Uhrbilder aus dem Simulator. Uhrzeit und Demo-Stand stehen dabei fest, Kartenkacheln kommen aus einer örtlichen Ablage. Im Prüfablauf steht, dass die Bilder vor jeder Hauptfassung neu entstehen (E-PV-8 Nr. 3).
- **Hängt an:** GV-02 (Anmeldung), GV-05, GV-06
- **Fertig, wenn:** zwei Läufe hintereinander bytegleiche Bilder der Weboberfläche liefern und die Gegenprobe aus Nr. 521 im dunklen Lauf auffällt.
- **Stufe:** keine (Werkzeug)

### GV-09 Kommentare und Fassungsgeschichte
- **Inhalt:** Gruppe 1 aus Nr. 409: rund 500 erzählende Sätze in Kommentaren in die Gegenwart umschreiben oder streichen, nach Verzeichnis: `server/`, `tools/`, `.github/`, Apps und Uhr. Gruppe 2 (Kennungen in Zeichenketten) nur dort, wo die Zeichenkette niemanden außerhalb erreicht und kein Format daran hängt. `version.php` und `version.properties` behalten Zählregel und Nummer; Werkzeuge, die die Fassungsgeschichte ausnehmen, verlieren die Ausnahme. Die Regel „Grund ja, Nummer nein" kommt in `CLAUDE.md`, mit der Zeile „Anlass: Nr. …" der Prüfmittel als Ausnahme. Verweise auf Abschnitte der Technik bleiben hier unberührt, sie zieht GV-13 um.
- **Hängt an:** GV-01 bis GV-08
- **Fertig, wenn:** für Gruppe 1 der Code ohne Kommentare vorher und nachher gleich ist, für Gruppe 2 eine Liste jede geänderte Stelle nennt und die Wortsuche aus Nr. 409 null Treffer außerhalb begründeter Ausnahmen hat.
- **Stufe:** Web, Android und Uhr je Korrektur. Apps und Uhr brauchen dafür keine eigene Auslieferung, sie gehen mit v1.0 hinaus

### GV-10 Betreiberhandbuch
- **Reihenfolge im Paket:** (a) Seite, Kettenkopie und Ankerprüfer für zwei Dokumente, (b) Inhalt verschieben und neu fassen, (c) Verweise umziehen. So ist kein Zwischenstand ohne Ziel.
- **Inhalt:** Neues `docs/Betreiberhandbuch.md` aus Kapitel 11 und 12 des Handbuchs und dem Runbook aus `Technik.md` 13. Dazu „Was tun, wenn …" mit den zwölf Fällen aus E-PV-8 und die Vorlage der Betriebsakte. Keine Zugänge, Namen oder Adressen. Eigene Seite nach E-GV-07.
- **Zieht nach:** `doku_lib.php`, `doku_seite.php`, `ui_hilfe_marke()`, `handbuch.py`, `anker.php`, `textprobe.py` samt Ausnahmen, Seitenliste des Bilderlaufs, die Kopie an drei Stellen (`ausliefern-lauf.yml`, `hochfahren.sh`, `lokal_einrichten.sh`).
- **Alte Marken:** Die drei Adressen auf den gedruckten Blättern (F-GV-14) führen dauerhaft zum richtigen Abschnitt; der Ankerprüfer hält sie als Sollliste. Neu gedruckte Blätter bekommen Marken ohne Kapitelnummer; das Schlüsselblatt muss weiter auf eine Seite passen.
- **Umfang:** höchstens 1 400 Zeilen (heute 4 083). Mehr als die angekündigten 900, weil das Runbook dazukommt; dafür sinkt die Grenze der Technik
- **Hängt an:** GV-08
- **Fertig, wenn:** Ankerprüfer und Handbuchprüfung beide Dokumente messen und null Verweise ohne Ziel melden und die drei alten Adressen ankommen.
- **Stufe Web:** Neben

### GV-11 Handbuch
- **Inhalt:** Neu gefasst für NutzerInnen: Web, Uhr, Handy. Je Aufgabe ein Bild und höchstens fünf Schritte, Nachschlageteil im Anhang, Anrede Du, keine Fassungsgeschichte. `Geraete-Eingabe.md` geht darin auf. Neuer Abschnitt „Auf dem Startbildschirm ablegen", ohne Bild (E-GV-09).
- **Umfang:** höchstens 1 500 Zeilen (heute 4 577 ohne Kapitel 11 und 12)
- **Hängt an:** GV-10 (dieselbe Datei)
- **Fertig, wenn:** jede Bedienhandlung des alten Handbuchs entweder im neuen steht oder in einer Streichliste mit Grund, und jeder Hilfe-Verweis ein Ziel hat.
- **Stufe Web:** Korrektur (Verweise ziehen um)

### GV-12 Installation und Selbsthosting
- **Inhalt:** Neues `docs/Installation.md`: Voraussetzungen, Einrichten, Aktualisieren ohne Kette, eigene Kette, eigene App mit eigener Adresse, Uhr-Adresse. Namen des neuen Repos setzt Schritt 14 ein.
- **Umfang:** höchstens 400 Zeilen
- **Fertig, wenn:** eine leere Anlage in der Arbeitsumgebung nur nach diesem Text eingerichtet wurde.

### GV-13 Technik
- **Inhalt:** Architektur, Datenmodell, Abläufe, Sicherheit, Kette, Apps. In drei Teilen: (a) Kapitel „Zentrale Abläufe", (b) Verzeichnisstruktur und Datenmodell, (c) Rest. Jeder Teil behält eine lückenlose Gliederung, sonst ist Stufe 1 rot. Das Bedrohungsmodell bleibt eigenes Dokument und wird verlinkt. `Technik-Gliederung-alt-neu.md` entfällt am Ende.
- **Zieht nach:** alle Verweise mit Abschnittsnummer in Code, Werkzeugen und `CLAUDE.md` (mindestens 78 nennen `Technik.md` direkt), drei davon in Texten, die die Anwendung ausgibt (`db.php`, `install.php`, `komplett_lib.php`). Rollenmatrix und Jobregister bleiben wörtlich; wandern sie, zieht ihr Prüfmittel im selben Commit mit (F-GV-15).
- **Umfang:** höchstens 4 500 Zeilen (heute 15 771)
- **Hängt an:** GV-09, GV-10, GV-12
- **Fertig, wenn:** jeder Abschnitt des alten Textes in einer Zuordnung steht (übernommen, verschoben, gestrichen mit Grund) und `dokumente.py`, `jobregister.php` und die Rollenprobe grün sind.
- **Stufe Web:** Korrektur

### GV-14 Übrige Dokumente und Regeln
- **Inhalt:** nach der Tabelle „Umfang je Dokument". Dazu die Regel für das neue Changelog (Stichpunkte) in `CLAUDE.md` und eine Liste, welche offenen Backlog-Punkte ins neue Repo mitgehen. Beides **ausgeführt** wird in Schritt 14: Dort beginnt die Changelog-Datei neu, dort ziehen die Punkte um.
- **Hängt an:** GV-13
- **Fertig, wenn:** Textprobe und Linkprobe ohne Befund sind, keine Grenze der Tabelle überschritten ist und die Suche nach dem alten Namen nur Stellen aus Abschnitt 4 findet.

| Dokument | Heute | Ziel |
|---|---|---|
| `README.md`, `Was-ist-NAdoku.md` | – | neu gefasst, kurz |
| `Design.md` | 3 883 | höchstens 1 500, ohne Fassungsgeschichte; erzeugte Tabellen bleiben |
| `Backup-Format.md` | 2 258 | höchstens 900, nur das lesbare Format |
| `Export-Format.md` | 970 | höchstens 500 |
| `Lizenzen.md` | 691 | bleibt, Abschnitte 1a und 8 gehören Konzept MB |
| `Pruefablauf.md`, `Sandbox-Setup.md` | 1 347, 656 | nur Fassungsgeschichte heraus; der Umbau der Prüfung gehört zu Schritt 14 |
| `Bedrohungsmodell.md` | – | bleibt, nur Verweise |
| `CLAUDE.md` | – | nur geltende Regeln, die Absätze „bis dahin" heraus |

**Aus E-PV-8 abgewählt:** Design als Anhang der Technik (bleibt eigenes Dokument, Prüfmittel lesen es) und der Bildvergleich in Stufe 2 (die Bilder entstehen auf Abruf, GV-08).

**Welche offenen Backlog-Punkte ins neue Repo mitgehen** (Vorschlag der Umsetzung, ausgeführt in Schritt 14):

| Gruppe | Nummern | Was geschieht |
|---|---|---|
| gehen mit | 37, 50, 55, 80, 202, 230, 232, 261, 264, 430, 565, 592, 596, 600, 601, 602 | Nummer und Text bleiben, der Werdegang im Altrepo fällt weg |
| entscheidet die Inventur (E-BE-04) | 234, 237, 240, 265, 290, 300, 343, 347, 353, 384, 391, 410 | gehen mit ihrem Werkzeug mit oder entfallen mit ihm |
| erledigen sich mit dem Schnitt | 46, 187, 252, 276, 324, 400 | werden in Schritt 14 gebaut und gehen nicht mit |
| vorher zu schließen | 213, 563 | 213: alte Zustandsdatei auf den Anlagen löschen; 563: die Gerätetests aus Schritt 28. Bleibt einer offen, geht er mit |

**Für die Inventur außerdem:** `docs/bilder/s4-rest/` (neun Abzüge eines abgeschlossenen Schritts, genannt in `HandyBildTest.kt` und `Vorbereitung-Play-Console.md`) und `android/LIESMICH.md` (F-GV-33).

### GV-15 Abschluss
- **Inhalt:** voller Prüfstand, Prüfdokument, Rahmenplan (R5, R11, R70 und R72 nachführen), Übergabe an Schritt 14: die zwei Bedingungen aus Abschnitt 5, die Dateien, die Konzept MB und die Inventur noch anfassen, und der Verweis des Schlüsselblatts auf das Altrepo. Teile der Plattformmatrix, die der Prüfstand nicht baut (Nr. 300), werden von Hand gefahren. Pull Request.
- **Hängt an:** alle
- **Fertig, wenn:** Prüfbericht grün, Handprüfliste höchstens 20 Punkte. Der Schritt selbst endet erst mit GV-M2.

**Auslieferung:** ein Pull Request am Ende (K7). Der Schritt ist damit lang; muss vorher etwas auf Produktiv, geht es als eigener kleiner Pull Request von `main` ab.

### Zuarbeiten der BetreiberIn

| Nr. | Was | Vor |
|---|---|---|
| GV-M1 | Zugriff auf `gen-em-branding`: **erledigt**, das Repo ist eingetragen und lesbar | – |
| GV-M2 | Produktiv-Tag mit der Reihenfolge aus Abschnitt 5 (Backup, Tag, neues Backup, Demo zurücksetzen, Einspielprobe) | Beginn von Schritt 14 |
| GV-M3 | „Zum Startbildschirm" an S24 (Chrome, Samsung Internet, Firefox) und iPhone prüfen, auch ob der Name neben der Handy-App zur Unterscheidung genügt | Abschluss |
| GV-M4 | Handbuch und Betreiberhandbuch gegenlesen | Abschluss |

## 8. Risiken

| Risiko | Gegenmittel |
|---|---|
| Beim Kürzen geht Wissen verloren, das nirgends sonst steht | Zuordnung je Abschnitt mit Grund (GV-11, GV-13); der alte Text bleibt in der Historie des Altrepos, das privat erhalten bleibt |
| Ein altes Backup wird für gültig gehalten | Meldung beim Einspielen, Stand zählt es nicht mehr, Reihenfolge in Abschnitt 5 |
| Hilfe-Verweise brechen beim Umbau der Überschriften still | Der Ankerprüfer läuft in jeder Prüfstufe und wird in GV-10 als Erstes erweitert; alte Marken auf Papier bleiben als Ziele erhalten |
| Lange Laufzeit neben anderen Zweigen | Reihenfolge Code vor Doku; `main` vor jedem Prüfstand aufnehmen |
| Doppelte Arbeit mit Konzept MB | Abgrenzung in Abschnitt 1; Bilder und Symbole lassen sich ohne Handarbeit austauschen |

## 9. Prüfprotokoll

Gemessen an der örtlichen Anlage (MariaDB 10.11.14, PHP 8.3.6), Chromium 156, wo nichts anderes steht. Der volle Prüfstand in drei Engines läuft in GV-15.

### GV-01 (2027-01-01)

| Abnahme | Mittel | Ergebnis |
|---|---|---|
| Testmail und jede Mailvorlage tragen den neuen Namen | `proben.sh mail`, zwei neue Prüfungen | 35 Vorlagen: alle mit „Gen-EM NAdoku", keine mit Artikel davor |
| Gespeicherte Vorgabe legt nichts fest (F-GV-16) | `proben.sh mail`, neue Prüfung | beide Werte liegen leer ab |
| Export mit **altem** Dateinamen importierbar | `kreislauf.py --art csv`, Referenz `einsatzdokumentation_export_…` | 106 Einsätze, 11 424 Einzelvergleiche, 0 unerklärte Abweichungen |
| Export mit **neuem** Dateinamen importierbar | derselbe Lauf mit der eben erzeugten `nadoku_export_…` als Quelle | 106 Einsätze, 0 unerklärte Abweichungen |
| Komplett-Backup von vorher wird erkannt | mit Web 27.0.1 erzeugter Dump gegen `komp_dump_eigen()` der neuen Fassung; `proben.sh komplett` mit altem und neuem Kopf | erkannt; Probe ohne Befund |
| Backup heißt `nadoku-backup-…` | `kreislauf.py --art edbak` | 234 Einträge, 0 unerklärte Abweichungen |
| Excel-Titel | Export im Browser, mit Zeitraum und über den ganzen Bestand | beide beginnen mit „Gen-EM NAdoku – Einsätze" |
| Verbindungsprobe | `proben.sh versand` | ohne Befund |
| Riegel | `textprobe`, `vollstaendigkeit`, `linkprobe`, `dokumente`, `anker`, `bestand`, `handbuch`, `kennzeichnung`, `csp`, `schranken`, `zaehlung` | alle 0 Befunde |

### GV-02 (2027-01-01)

| Abnahme | Mittel | Ergebnis |
|---|---|---|
| Kreislauf `csv` und `edbak` mit neuer Referenz | `kreislauf.py --frisch` | 11 424 und 345 356 Einzelvergleiche, je 0 unerklärte Abweichungen |
| Altes `.edbak` wird mit dem Satz abgewiesen | Referenz aus Web 27 im Browser eingespielt, dazu einmal mit falschem Passwort | Satz erscheint, 0 Anfragen an die Einspielwege; falsches Passwort bekommt eine andere Meldung |
| Derselbe Satz am Server | Anfrage mit alter und mit fremder Kennung an `api/backup_restore.php` | `409 kennung_alt` mit Satz, `400 format` |
| Altes Konto-Backup: einspielen, freigeben, Anzeige | `proben.sh wiederherstellung`, neuer Teil 19; dazu ein echtes Paket aus Web 27 auf der Kontoseite | 147 Erwartungen, 0 offen; Plakette „altes Format", kein Knopf „Einspielen" |
| Neue Kennung mit Fassung 1.0.0 im Kopf einspielbar | Konto-Backup: Teil 19. Eigenes Backup: Browser, Fassung auf 1.0.0 gestellt | beide eingespielt |
| Stand ohne Vermerk nicht „aktuell" | Teil 19: Kontoseite, Liste, Mail | „überfällig · altes Format" auf allen drei |
| Nach dem Reset gilt nur das neue Demo-Passwort | aktualisierte Anlage: Anmeldewert gegen den gespeicherten Hash, vor und nach dem Reset | vorher nur das alte, nachher nur das neue |
| Fixture und Referenz tragen denselben Bestand | `abgleich.py --tief` | gleich, 223 Spuren, 67 016 Punkte |
| Übrige Proben | `container`, `spur`, `schluesselwechsel`, `freigabe` | 31, 20, 66, 27 Prüfungen, 0 offen |
| Fixture bleibt erzeugbar | `erzeugen.php` nach `/tmp`, Gegenlesung, `abgleich.py`; `demo_fassung2.mjs` | Rückgabe 0, „Gleich."; ohne Befund |
| Suche nach altem Passwort und alten Kennungen | `git grep` über den ganzen Baum | nur Changelog, Archive, Konzepte, der alte Aufbau in `Backup-Format.md` (Fassung 1) und die Probe der Abweisung |
| Riegel | wie GV-01 | alle 0 Befunde |

### GV-03 (2027-01-01)

Jede Regel des Vertrags und die Stelle, die sie hält:

| Vertrag | Server | Uhr (`watch/source/`) | Handy (`android/handy/…`) |
|---|---|---|---|
| 1 Kopfzeilen, 401 | `ingest.php` (Geräteabfrage, `GERAET_VERGLEICHSWERT`), `pair.php` `abweisen()` | `Uploader.credentials()` | `Sender.sendeLauf()` |
| 1a Anliegen, 400, 405, 429 | `pair.php` Kopf; Töpfe `pair`, `pair_start` in `ratelimit_lib.php` | `Pair.onStart()` | `Kopplungsdienst.artAus()` |
| 1a.1 `start` | `pair.php` Zweig `start`, `pair_sitzung_anlegen()`, `PAIR_*` in `db.php` | `Pair.sitzungStarten()` | `Kopplungsdienst` |
| 1a.2 `status` | `pair.php`, `email_maskieren()` | `Const.PAIR_TAKT_MS` | `ABFRAGETAKT_MS` |
| 1a.3 `bestaetigen` | `pair_abschliessen()`, `MAX_GERAETE` | `Pair.onBestaetigt()` | `Kopplungsdienst` |
| 1a.3a Kontoschlüssel | `kp_fuer_geraet()` | `Pair.schluesselHolen()` | `Sender` (`schluesselHolen`) |
| 1a.4, 1a.5 Block `geraet` | `geraet_block_lesen()` | `Pair._geraeteInfo()` | `Geraeteangabe.alsJson()` |
| 1a.7 Vergleichswert, `huelle` | `pair_schluessel_lesen()`, `pair_offenlegen()`, `pair_huelle_feld()` | `Huelle2`, `Uploader.herkunftFehlt()` | `Geraeteschluessel`, `Sender` (`herkunftFehlt`) |
| 1b Trennen | `pair.php` letzter Zweig | `Pair.start()`, `lokalTrennen()` | `Kopplungsdienst`, `Rueckstandsbindung` |
| 2 Reihenfolge, `null` lässt stehen | `ingest.php` Upsert (`COALESCE`, `GREATEST`) | – | – |
| 2.1 `day_ref` | `dt_zu_dayref()`, `dt_rueckfall()` | `Model.dayRef` | `Dienstklammer` |
| 3, 3.1 Listen | `ingest.php` Phasenblock | `Uploader` Nutzlast | `Sendekoerper.baue()` |
| 3.2 Grenzen | `validate_lib.php` (`LIMIT_*`, `GH_*`, `PHASE_*`, `pruef_*`) | – | `Kennungen.HOECHSTLAENGE` |
| 3.3 neun Arten | `RESUS_LABELS`, `einsatz_form.php` | `Const.RESUS_LABELS` | keine |
| 3.4 Hülle | `pruef_huelle()`, `pruef_huelle_absender()`, `pruef_spurstueck()` | `Huelle2` | `Geraetehuelle` |
| 4 Ruhesegment | `ingest.php` Zweig `rest_segment` | `REST_SYNC_INTERVAL_S` | `Sendekoerper` |
| 5 Erfolg, `kept_*`, Ersetzfenster | `ingest.php`, `INGEST_ERSETZFENSTER_H`, `pruef_zeit_zum_tag()` | `Uploader.onResponse()` | `Sendeantwort.lese()` |
| 5 Fehler, Wartezeiten, 30 Tage | `ingest.php`, `wartung_lib.php`, `konto_anlegen_pruefen()` | `Const.WARTEN_*`, `PARK_FRIST_S` | `WARTEN_*`, `Raeumung.FRIST_TAGE`, `Abmeldefrist` |
| 6 Stückgrößen | `app.max_body_bytes`, `LIMIT_TRACKPUNKTE_ANFRAGE` | `UPLOAD_CHUNK_POINTS` | `CHUNK_PUNKTE` |
| 7 Phasen | `PHASE_LABELS`, `PHASE_MIN`, `PHASE_MAX` | `PHASE_LABELS` | `Phasen.kt` |
| 8 Kennung, Herkunft | `herkunft_ableiten()`, `trash_lib.php` | `Util.newRef()` | `Kennungen.neu()` |

| Abnahme | Mittel | Ergebnis |
|---|---|---|
| Jeder Antwortcode steht im Vertrag | Skript: alle `error`-Werte, HTTP-Codes und Antwortfelder aus `ingest.php`, `pair.php`, `wartung_lib.php` gegen den Text | 20 Fehlerwerte, 12 Codes (dazu 503), 7 Anlassfelder, keiner fehlt |
| Abschnittsnummern blieben | alle Verweise „Vertrag N" in Server, Apps, Werkzeugen und Dokumenten gegen die Überschriften | aufgelöst bis auf die 15 aus F-GV-20, die es vorher schon nicht waren |
| Beispiele sind gültiges JSON | geparst | 9 von 9 |
| Der Server verhält sich wie beschrieben | `proben.sh kopplung`, `ingest`, `geraete` | 107 und 100 Erwartungen, 0 offen; Geräteprobe ohne Befund |
| Riegel | `textprobe` (fünf überflüssige Ausnahmen gestrichen, drei angepasst), `linkprobe`, `dokumente`, `bestand`, `uebersicht`, `decken`, `nummern` | alle 0 Befunde |

Das Verhalten der Apps ist gelesen, nicht gefahren. Ihre Prüffälle laufen im Prüfstand von GV-15.

### GV-04 (2027-01-01)

**Die Liste der Plaketten.** Gelesen sind alle 209 Aufrufe von `ui_plakette()` in 25 Dateien und alle im Browser gebauten. Soll für Ton und Zeichen:

| Gruppe | Soll-Ton | Zeichen | Plaketten |
|---|---|---|---|
| Zustand in Ordnung | grün | keins | aktuell, alles aktuell, läuft, laufen, an, aktiv, N aktiv, bereit, beschreibbar, in Ordnung, ruhig, vollständig, vorhanden, erledigt, nachgewiesen, freigegeben, öffentlich, auf dem Ziel, zuletzt in Ordnung, Hostschlüssel bekannt, Gerät merken an, Adresssuche an, CSP scharf, Übergang läuft |
| Eigenschaft | blau | keins | Sekundär, verschlüsselt, Fassung, jüngster, bisheriger Schlüssel, räumt dort auf, gespeicherter Stand, neu (Ziel, Vertrag), Datum und Art eines Ergebnisses, Zwischenstand des Schlüsselwechsels |
| Zahl ohne Wertung, nicht eingerichtet | neutral | keins | aus, keine, keines, nichts, unbekannt, deaktiviert, abgeschaltet, Größen, Zahlen, Herkunft des Einsatzes, „wird aktualisiert" |
| Warnung | orange | Warndreieck | überfällig, ohne Kennung, altes Format, fällig, keiner, wartet, pausiert, huckepack, Rückstand, steht aus, Hinweis, nie geprüft, anderer Schlüssel, nur lokal, abgewiesen, Stufe N, Kontingent ab Warnschwelle, fremde Dateien, abweichende Crew, ungespeichert, nicht aktuell |
| Arbeitet nicht, geht verloren | rot | Warndreieck | nie gesichert, leer, gesperrt (Konto), Fehler, nie gelaufen, nicht lesbar, abweichend, unvollständig, blockiert, gescheitert, Kontingent voll, kein Ende, nicht zuordenbar, verschwindet danach, wird mitgelöscht |
| Merkmal eines Einsatzes | orange, rot | keins (`schlicht`) | Winde, Bergwacht, Fehleinsatz, geschnitten |
| Umfang eines Vorgangs | orange, rot | keins (`schlicht`) | Zahlen auf den Seiten Diensttag löschen, umdatieren, zusammenführen, Einsatz löschen, Zuordnung nachtragen; Fortschritt der Wiederherstellung; deaktivierte Geräte in der Statistik |
| Neu | orange | keins (`schlicht`) | „neu" am Gerät, „neue Fassung" |
| Nicht passende Art | rot | keins (`schlicht`) | Art eines Diensttags, der sich nicht zusammenführen lässt |

| Abnahme | Mittel | Ergebnis |
|---|---|---|
| Jede Plakette entspricht ihrem Soll | Skript im Browser über 29 Aufrufe von Verwaltung, Betrieb, Tagesübersicht, Suche und Einsatz | 560 Plaketten; 57 orange oder rote mit Zeichen, 52 ohne: 34-mal Bergwacht, 14-mal Winde, 4-mal Fehleinsatz; keine andere Farbe mit Zeichen |
| Dasselbe Wort, derselbe Ton | dasselbe Skript | abweichend waren „keines" (behoben, F-GV-21), „0" und „leer" (verschiedene Sachen: leere Warteschlange gegen leerer Rechtstext) |
| Darstellung | Bilderlauf, 21 Seiten in drei Breiten, Chromium | 63 Bilder, Überlauf 0, Konsolenfehler 0, Knöpfe falscher Höhe 0, 81 Karten, Seitenregeln 0 Befunde |
| Kontrast | `kontrast.py` | 70 Paare je Modus, 0 verfehlt |
| Klassennamen (Nr. 523) | `vollstaendigkeit` | 0 Befunde; zwei überflüssige Ausnahmen gestrichen |
| Klickwege | `bedienprobe --nur admin-rechtstexte`, `ap4a` | 3 von 3, 2 von 2 |
| Stand des Konto-Backups | `proben.sh wiederherstellung` | 147 Erwartungen, 0 offen |
| Riegel | `dokumente`, `textprobe`, `bestand`, `linkprobe`, `zaehlen.php`, Tabellen in `Design.md` neu erzeugt | 0 Befunde, 51 Zeilen im Maß |

Die im Browser gebauten Plaketten der Vorschau beim Import und die Seiten mit seltenen Zuständen (gesperrtes Ziel, blockierte Migration) sind am Code gelesen, nicht gesehen.

### GV-05 (2027-01-01)

| Abnahme | Mittel | Ergebnis |
|---|---|---|
| Je ein gesperrtes, eingeladenes, wartendes, unbestätigtes Konto im Bild | Bilderlauf, 9 Seiten × 5 Breiten, Chromium, Rollen BetreiberIn, Admin, Support | 45 Bilder, Überlauf 0, Konsolenfehler 0, Knopfhöhen 0, Seitenregeln 0 |
| Nur das Demo-Konto ohne Backup: null überfällig, keine Mail, kein Paket | `proben.sh wiederherstellung`, neuer Abschnitt 20 | 151 Erwartungen, 0 nicht erfüllt |
| Filter, Sortierung, Kontoseite | Browserskript an 11 Konten | eingeladen 2, gesperrt 1, wartet 1; Sortierung gesperrt, wartet, unbestätigt, eingeladen, aktiv; vier Kontoseiten mit dem Ton der Liste; am Demo-Konto 0 Knöpfe „Jetzt sichern" |
| Name läuft nicht unter die Plakette | dasselbe Skript, 360 px | 0 Überlappungen |

Firefox und WebKit laufen in GV-15.

### GV-06 (2027-01-01)

| Abnahme | Mittel | Ergebnis |
|---|---|---|
| „Rollt bei" ab 1 280 px leer | Bilderlauf, Suche, drei Zeitraumseiten und Tagesübersicht × 10 Breiten, Chromium | 50 Bilder, Überlauf 0, Konsolenfehler 0; ab 1 280 px rollt nichts. Bei 1 200 px 70 px (Suche) und 30 px (Jahr), bei 1 024 px 206 und 166 |
| Merkmale, Sortierung, Fähigkeit | Browserskript am Demo-Konto | Suche 106 Zeilen, absteigend Winde und Bergwacht, Winde, Bergwacht, Sekundär, Fehleinsatz, ohne; Bodenansicht 65 Zeilen ohne Winde und Bergwacht; alter Link fällt auf Datum zurück; Tag mit Fehleinsatz zeigt ihn in Tabelle und Kachel |
| Nachladen, Nachtdienst | `bedienprobe --nur zeitraum`, `--nur nachtdienst` | je 1 von 1 |

Firefox und WebKit laufen in GV-15.

### GV-07 (2027-01-01)

| Abnahme | Mittel | Ergebnis |
|---|---|---|
| Chromium bietet beide Manifeste zur Installation an | `csp-browser`, unter scharfer CSP, `Page.getAppManifest` und `Page.getInstallabilityErrors` | beide gelesen, 0 Fehler, 0 Hinderungsgründe; 40 von 40 Erwartungen |
| Gegenprobe ohne `manifest-src` | dasselbe | 3 Fehlschläge, beide Manifeste nicht geladen |
| Kein neuer CSP-Verstoß | dasselbe | 4 Meldungen, alle vier absichtlich ausgelöst |

Nicht geprüft: Ablegen auf echten Geräten und der Dateityp auf dem Apache der Anlagen (P-GV-09).

### GV-08 (2027-01-01)

| Abnahme | Mittel | Ergebnis |
|---|---|---|
| Läufe hintereinander liefern gleiche Bytes | `handbuchbilder`, drei volle Läufe, Prüfsummen verglichen | je 43 Bilder, 43 von 43 in allen drei Läufen gleich; 0 Seiten ohne Bild |
| Gegenprobe Nr. 521: falsche Farbrolle am Kartentitel | `aufnehmen.mjs --dunkel` und hell, axe-core `color-contrast` | dunkel rot, 24 von 251 Texten unter Sollwert (1,26 : 1); hell grün, 0 |
| Dunkler Lauf, voller Umfang | 86 Seiten × 3 Breiten, Chromium | 258 Bilder, Überlauf 0, Konsole 0, Seitenregeln 0; 49 055 Texte gemessen, 0 unter Sollwert, 1 254 nicht entscheidbar (Text über Karte oder Verlauf) |
| Umfangswahl des Prüfstands | `auswahl.py --selbstprobe` | 104 Lagen, 0 Fehlschläge |
| Handy- und Uhrbilder | `HandyBildTest`, `UhrBildTest`; Simulator fēnix 7 | 8 und 3 Bilder, angesehen |

Nicht gemessen: ob die 1 254 nicht entscheidbaren Texte dunkel lesbar sind. Firefox und WebKit laufen in GV-15.

### GV-09 (2027-01-01)

| Abnahme | Mittel | Ergebnis |
|---|---|---|
| Code ohne Kommentare vorher und nachher gleich (Gruppe 1) | eigener Vergleich aller Quelldateien ohne Kommentare gegen GV-08, nach jedem Schritt | 447 Dateien, 0 ungleich, gemessen vor Gruppe 2 |
| Gruppe 2: Liste jeder Stelle | `konzept-gv/GV-09-meldungen.md`, aus demselben Vergleich erzeugt | 454 Zeilen; `register.php` der Zählung ist ausgenommen, dort sind alle Begründungen neu geschrieben |
| Wortsuche aus Nr. 409 | dieselbe Wortliste, dazu eine weitere (F-GV-28) | null Treffer außerhalb der Ausnahmen darunter |
| Syntax | `php -l`, `node --check`, `bash -n`, `py_compile`, YAML | 0 Fehler |
| Quelltextprüfungen und ihre Selbstproben | `tools/quelltext/`, Zählung, Kettenaufrufe, Steuerung, Kontrast | 0 Befunde, 16 von 16 Selbstproben |
| Android | `gradlew test` | 954 Testfälle, 0 Fehlschläge |
| Uhr | `pruefstand.sh alle`; Vektoren der Gerätehülle | 3 Zielgeräte übersetzt; 46 Fälle, 52 Gegenlagen, 0 Abweichungen |
| PHP-Proben an der örtlichen Anlage | 19 von 19 Proben grün, darunter ingest 100, kopplung 107, raten 102, rollen 645, wiederherstellung 151, passkey 128, zweitfaktor 142, versand 143 | jeweils 0 nicht erfüllt |
| Wege im Browser, Chromium | `bedienprobe/probe.mjs --nur ap2,ap4,ap5,ap6,zeitraum,nachtdienst,betrieb_server,einstellungen_profil,geraete-buch` | 32 von 32 erfüllt; Firefox und WebKit folgen mit GV-15 |

**Ausnahmen von „Grund ja, Nummer nein":** (1) „Anlass: Nr. …" der Prüfmittel. (2) `paket:` und `punkt:` in den Wegen der Bedienprobe, weil `--nur` danach auswählt. (3) Prüfdaten, die eine Kennung enthalten müssen, etwa in den Selbstproben von `bestand.py`. (4) „Die erste Fassung tat X und übersah Y": Der Satz ist der Grund für die heutige Form und nennt keine Nummer. (5) Zeitwörter im Ablauf („bis dahin", „nicht mehr", „früher als"). (6) Meldungen für NutzerInnen, die eine alte Datei ablehnen („seit Web 22.5.0"); sie entfallen mit den Altformaten in Schritt 14.

Nicht geprüft: die Uhr am Gerät, weil sich nur Kommentare und Nummer ändern.

### GV-10 (2027-01-01)

| Prüfung | Mittel | Ergebnis |
|---|---|---|
| Verweise auf beide Handbücher | `anker.php` | 33 aus der Anwendung, 34 in den Dokumenten, 3 gedruckte Adressen gegen 62 und 78 Marken: 0 ohne Ziel. Selbstprobe 10 von 10 |
| Beide Dokumente und „Was ist NAdoku" rendern | `handbuch.py` | 3 Dokumente, 0 Befunde |
| Alte und neue Adressen der Blätter | Chromium, sechs Aufrufe und ein Markenwechsel auf offener Seite | alle am richtigen Abschnitt; `hilfe.php#das-schluesselblatt` landet im Betreiberhandbuch |
| Schlüsselblatt auf einer Seite | Druck als PDF, dazu alter und neuer Wortlaut mit drei Werten und 62 Zeichen Adresse | 1 Seite; Höhe der geänderten Zeile unverändert (38,7 px) |
| Wartungsmodus | `proben.sh wartung` | 83 Erwartungen, 0 nicht erfüllt, Ausnahmeliste jetzt 19 |
| Seite am Handy | Chromium, 390 px | kein Überlauf, 0 Konsolenfehler |
| Texte | `textprobe.py`, `dokumente.py` | 0 Treffer außerhalb der Ausnahmen, 0 Befunde |
| Übrige Riegel | `bestand`, `linkprobe`, `vollstaendigkeit`, `csp`, `zaehlen`, `kettenaufrufe`, Selbstproben von `auswahl` und `wache` | 0 Befunde |
| Umfang | `wc -l` | 1 136 Zeilen, Grenze 1 400 |

### GV-11 (2027-01-01)

| Prüfung | Mittel | Ergebnis |
|---|---|---|
| Hilfe-Verweise, Querverweise, gedruckte Adressen | `anker.php` | 39 aus der Anwendung, 56 in den Dokumenten, 6 gedruckte Adressen gegen 100 und 78 Marken: 0 ohne Ziel. Selbstprobe 10 von 10 |
| Seite im Browser | Chromium, 1440 und 390 px | 29 Bilder, 0 leer; 0 px Überlauf, 0 Konsolenfehler, 0 tote Sprungmarken |
| Alte Adressen der Blätter | Chromium, drei Aufrufe | alle am richtigen Abschnitt |
| Zitierte Beschriftungen gegen den Code | eigener Abgleich aller „…"-Zitate mit `server/`, `android/`, `watch/` | zwei falsche Beschriftungen berichtigt; übrig sind Platzhalter und Texte von Android, iOS und Browsern |
| Höchstens fünf Schritte | Zählung der Listen | 0 Listen mit sechs oder mehr |
| Bilderzeuger nach der Kürzung | `handbuchbilder --nur …` | 4 Bilder wie erwartet, mobil nur, wo verwendet |
| Texte und Riegel | `textprobe`, `dokumente`, `handbuch`, `bestand`, `linkprobe`, `vollstaendigkeit`, `csp`, `zaehlen`, `decken`, 16 Selbstproben | 0 Befunde, 144 Ausnahmen, alle gegriffen |
| Umfang | `wc -l` | 1 136 Zeilen, Grenze 1 500 |

### GV-12 (2027-01-01)

Gegangen wurde nur nach dem Text, mit einem frischen Auszug des Zweigs und einer leeren Datenbank.

| Prüfung | Mittel | Ergebnis |
|---|---|---|
| Hochladen, Einrichter, Passwort, erste Anmeldung | Apache 2.4 mit PHP-FPM 8.3, MariaDB 10.11, Chromium | eingerichtet im ersten Anlauf, Anmeldung führt zur Pflicht des Zweitfaktors |
| Sperren der `.htaccess` | 15 Abrufe an Apache | 12 gesperrte Adressen mit 403 oder 404, drei Seiten mit 200 |
| nginx-Vorlage des Dokuments | dieselbe Anlage, Vorlage wörtlich übernommen bis auf Adresse und Pfade | dieselben Abrufe, 0 Abweichung bei den Sperren; Manifest mit richtigem Dateityp |
| Aktualisieren mit dem rsync-Befehl | Anlage mit Altdatei, App und Sicherung | Altdatei weg; `config.php`, `apk/`, `sicherungen/`, `install.lock` unverändert; `install.php` kam nicht zurück; `update.php` und `jobs.php` laufen |
| Eigene Android-App | Wegwerfschlüssel, `assembleRelease` mit eigener Adresse | zwei APKs, mit diesem Schlüssel signiert, Adresse im Programm enthalten |
| Umfang und Riegel | `wc -l`, `textprobe`, `dokumente`, `anker`, `handbuch`, `bestand` | 281 Zeilen, Grenze 400; 0 Befunde |

Nicht geprüft: Abschnitt 7 (eigene Kette) an einem fremden Repositorium; die Werte sind gegen die Arbeitsläufe abgeglichen.

### GV-13 (2027-01-01)

| Prüfung | Mittel | Ergebnis |
|---|---|---|
| Jeder alte Abschnitt zugeordnet | `GV-13-zuordnung.md`, gegen die Überschriften gezählt | 124 von 124 |
| Gliederung und Abschnittsverweise | `dokumente` | 128 Überschriften lückenlos; 305 Verweise aus 1 324 Code-Dateien, 0 Befunde |
| Verweise alt nach neu | eigener Lauf mit der Zuordnung, jede Fundstelle gelesen | rund 110 in Code, Werkzeugen und Dokumenten; 14 mit eigener Wahl, weil der alte Abschnitt auf mehrere neue verteilt ist |
| Rollenmatrix und Jobregister | `rollen`-Probe, `jobregister.php` | 645 Erwartungen, 0 nicht erfüllt; 0 Befunde |
| Bezeichner im Text gegen den Code | eigener Abgleich aller Code-Zitate | 1 Name und mit ihm eine überholte Angabe (Größe des Patientenblocks) aus dem alten Text berichtigt, sonst alle vorhanden |
| Zahlen im Text gegen die Konstanten | Fristen, Grenzen, Blockgrößen, gelesen gegen `server/`, Uhr und Handy | rund 60 verglichen, 0 Abweichungen |
| Texte und Riegel | `textprobe`, `kennzeichnung`, `anker`, `linkprobe`, `bestand`, `handbuch`, `vollstaendigkeit` | 0 Befunde; 28 Ausnahmen entfallen, die nur dem alten Text galten |
| Umfang | `wc -l` | 2 294 Zeilen, Grenze 4 500 |

Nicht geprüft: ob jeder Satz des neuen Textes den Code richtig beschreibt. Belegt sind Namen, Tabellen und Verweise; der Sinn ist beim Schreiben am alten Text gelesen, nicht Satz für Satz am Code.

### GV-14 (2027-01-01)

| Prüfung | Mittel | Ergebnis |
|---|---|---|
| Umfang | `wc -l` | Design 1 486 (Grenze 1 500), Backup-Format 715 (900), Export-Format 435 (500) |
| Beide Python-Beispiele des Backup-Formats | wörtlich aus dem Dokument ausgeführt | das Referenz-Backup öffnet mit allen Teilen; ein Komplett-Backup vom selben Tag öffnet, `gunzip -t` in Ordnung |
| Alter Name | `git grep -i einsatzdoku` ohne Changelog, Archive, Konzepte | 28 Stellen, jede in einer der sieben Gruppen aus Abschnitt 4 |
| Texte und Riegel | `pruefen.sh alle`, `decken`, `kettenaufrufe`, `zaehlen` | 0 Befunde; 56 Dokumente, 2 229 Pfadverweise, 304 Abschnittsverweise aus dem Code; 112 Ausnahmen, alle gegriffen |
| Erzeugte Tabellen | `design.py schreiben`, `bericht.py erzeugen` | 0 geändert |

### GV-15 (2027-01-01)

Die Teile der Plattformmatrix, die der Prüfstand nicht baut (Nr. 300), von Hand: dieselbe Anlage mit demselben Bestand unter PHP 8.4.29 (`php:8.4-cli`) und MySQL 8.4.0, also so, wie Staging läuft. Der Prüfstand selbst fährt PHP 8.3 und MariaDB 10.11.

| Prüfung | Mittel | Ergebnis |
|---|---|---|
| Kreislauf `edbak` | `kreislauf.py --art edbak --frisch` | 345 356 Einzelvergleiche, 0 unerklärte Abweichungen, 0 Konsolenfehler |
| Seiten und Rollen | Rollenprobe | 645 Erwartungen, 0 nicht erfüllt |
| Backups und Spuren | Komplett-, Wiederherstellungs-, Spur-, Protokollprobe (Kommandozeile PHP 8.3, Datenbank MySQL 8.4) | 76, 151, 20 und 36 Erwartungen, 0 nicht erfüllt |
| Meldungen von PHP 8.4 | Protokoll des Servers | 0 Warnungen, 0 veraltete Aufrufe |
| Voller Prüfstand, erster Durchgang | `pruefen.sh`, Hauptstufe, drei Engines | 77 grün, 2 rot (F-GV-34, F-GV-35), 1 Hinweis (Zeilenzahl dreier Kurzanleitungen, gekürzt) |
| CSV-Kreislauf nach F-GV-34 | `kreislauf.py --art csv --frisch` | 11 424 Einzelvergleiche, 0 unerklärte Abweichungen |
| Messstand nach F-GV-35 | `messen.py --schritte browser --nur Zeitraum,GPX` | ohne Fehler; Export eines Jahres mit Spuren 117 s, ein Monat mit 599 Einsätzen 1,62 s |
| Voller Prüfstand | `pruefen.sh`, Hauptstufe, drei Engines | steht im Prüfbericht des letzten Commits |

## 9a. Nicht geprüft

- Installation als Web-App an echten Geräten.
- Ob sich die Zeilengrenzen halten lassen. Sie sind Setzungen; reißt eine, wird das hier begründet, nicht Inhalt weggelassen.
- Die Mockups sind veränderte Seiten der örtlichen Anlage, kein umgesetzter Code. Gemessen wurde in Chromium.

## 9b. Übergabe an Schritt 14

1. **Die zwei Bedingungen aus Abschnitt 5:** Der Umzug beginnt erst, wenn Produktiv die Fassung aus diesem Konzept fährt und die Einspielprobe bestanden ist. Die Altersprüfung der Backups hängt an der Kennung, nicht an der Hauptnummer.
2. **Dateien, die Konzept MB noch anfasst:** die sechs Symbole und zwei Manifeste unter `server/assets/images/` samt ihrem Erzeuger `tools/erzeugen/logos.mjs`, `docs/Design.md` Kapitel 2 und 8, `docs/Lizenzen.md` 1a und 8, und alle Bilder unter `docs/bilder/`, die im neutralen Aussehen neu entstehen (drei Erzeuger, `docs/Pruefablauf.md` 6.13).
3. **Dateien, über die die Inventur entscheidet:** die Werkzeug-Punkte und Reste aus der Liste in GV-14.
4. **Name des Altrepos:** Er steht noch im gedruckten Schlüsselblatt (`betrieb_schluesselblatt.php`), im Lizenzlink der Fußzeile (`ui.php`), in `docs/Lizenzen.md`, in `docs/store/garmin/LIESMICH.md` und in einer Ausnahme der Textprobe. Das Schlüsselblatt ist auf Papier; wer es vor dem Umzug druckt, hält danach eine Adresse in der Hand, die privat ist.
5. **Neu beginnen dort:** `docs/CHANGELOG.md` in Stichpunkten (E-GV-08) und das Backlog nach der Liste in GV-14.

## 10. Gegenprüfung des Entwurfs

Fable und ein Opus-Agent, unabhängig voneinander, am 2026-12-31, nur gelesen. Je zwölf Funde, alle eingearbeitet. Ohne eigenen Testlauf: Die Aussagen stammen aus dem Quelltext.

| Schwerpunkt | Gefunden von | Folge |
|---|---|---|
| v1.0 hätte jedes eigene Backup als zu alt abgewiesen | Opus | F-GV-11, E-GV-11, Abnahme in GV-02 |
| Produktiv-Tag und Bedingung an Schritt 14 fehlten | Fable | Abschnitt 5, GV-M2 |
| Neues Demo-Passwort gilt erst nach einem Reset | Opus | F-GV-12, Abschnitt 5 Punkt 4 |
| Unverständliche Abweisung, falscher Stand „aktuell" | beide | F-GV-05, F-GV-13, GV-02 |
| Gedruckte Blätter zeigen auf verschwindende Marken | beide | F-GV-14, GV-10 |
| Handbuch vor Betreiberhandbuch war nicht abnehmbar | Fable | Reihenfolge getauscht |
| Prüfmittel lesen aus den Dokumenten | Opus | F-GV-15, GV-10, GV-13 |
| Echter Bestand wäre auf Staging gelandet | Fable | Probe jetzt in einem zweiten Konto auf Produktiv |
| Manifest ohne Zeichenwahl und Farben | beide | E-GV-12 |
| Plaketten: Orange und Rot sind nicht immer Warnungen | Opus | GV-04 |
| Doku-Pakete ändern Code, Stufen fehlten, Dokumente ohne Grenze | beide | GV-09 bis GV-14 |

## 11. Fortschreibung

| Datum | Paket | Was geschah, Probleme, Lösung |
|---|---|---|
| 2026-12-31 | – | Bestand gemessen, sechs Fragen beantwortet, Mockups an der örtlichen Anlage erzeugt, Entwurf geschrieben, zweifach gegengeprüft und berichtigt |
| 2027-01-01 | – | Freigabe über die Entscheidungskarte. E-GV-14 bis -16 ergänzt, Rahmenplan nachgeführt (Fassung 255) |
| 2027-01-01 | GV-01 | Voraussetzung geprüft: Kein offener Pull Request, kein offener Anwendungscode in Schritt 28. Übrig sind die Gerätetests, die SHA-Pflicht und zwei Handskripte (Nr. 592, 596), die hier nichts berühren. |
| 2027-01-01 | GV-01 | **Erledigt, Web 27.1.0.** Vorgabe des Namens, Dateinamen, Kopf des Komplett-Backups, Verbindungsprobe, Exporttitel, Kopfkommentare, Sperrliste. **Probleme:** (1) Der Artikel vor dem Namen (F-GV-17); gelöst mit artikellosen Wendungen, die jeden eingestellten Namen tragen, und einer Prüfung in der Mailprobe. (2) Die festgeschriebene Vorgabe (F-GV-16); für die Zukunft behoben, für Bestandsanlagen ein Handgriff in Abschnitt 5. Bewusst keine Sonderbehandlung des alten Wortlauts im Code. (3) Der Klickweg des Komplett-Backups verlangte noch „8 Zeichen", die Grenze liegt seit Web 24.13.0 bei 12; die Erwartung nennt jetzt keine Zahl mehr. (4) Eine übersetzte Python-Datei unter `android/werkzeuge/` lag im Repo; entfernt und in `.gitignore`. Stehen bleiben bis GV-09 die Fundstellen in der Fassungsgeschichte von `version.php`, bis GV-14 eine in der Verlaufstabelle von `Design.md` |
| 2027-01-01 | GV-02 | **Erledigt, Web 28.0.0.** Kennungen stehen an einer Stelle (`backup_lib.php`), der Browser bekommt sie von dort. **Probleme:** (1) „Vor dem Entsiegeln" ist beim eigenen Backup nur für die Teile möglich: Auch das Manifest ist verschlüsselt, und einen offenen Träger der Kennung gibt es nicht. Geprüft wird deshalb, sobald das Manifest offen ist, vor jedem Teil und vor dem ersten Senden. (2) Für den Stand ohne Vermerk wurde kein sechstes Wort eingeführt: Das Konto gilt als überfällig, die Plakette nennt den Grund. So bleiben Kacheln, Filter und Mail unverändert. (3) Die Fixture ließ sich nicht einfach neu erzeugen, weil das Werkzeug den Bestand mit dem Demo-Passwort öffnet und nur eines kennt. Gelöst mit einem einmaligen Umhüllen: Passworthülle und Anmeldewert neu, der Bestand blieb Byte für Byte. (4) Das Passwort stand in 30 Prüfmitteln; sie lesen es jetzt aus `demo_lib.php` (`demo-zugang.mjs` und `demo_zugang.py` unter `tools/referenzdatensatz/`) |
| 2027-01-01 | GV-03 | **Erledigt, ohne Fassung** (kein Code geändert). Der Vertrag ist als Fassung 1.0 neu geschrieben, 1 147 auf 715 Zeilen, Nr. 23 erledigt. **Probleme:** (1) Der alte Text war an mehr Stellen falsch als erwartet (F-GV-19); berichtigt nach dem Code. (2) Drei Abweichungen liegen in den Apps (F-GV-18); als Nr. 600 bis 602 aufgenommen, Ziel „nach v1.0" als Vorschlag. (3) Die Tabelle „Stand der Durchsetzung" durfte nur entfallen, wenn jede Zeile zutrifft. Das tut sie für den Server, nicht für die Apps; an ihrer Stelle stehen in Abschnitt 0 nur diese drei Zeilen |
| 2027-01-01 | GV-04 | **Erledigt, Web 28.0.1.** Orange und Rot tragen das Warndreieck von selbst, in `ui_plakette()` und neu in `EdHtml.plakette()`, die fünf Nachbauten im Browser ersetzt. **Entscheidungen:** Rot bekommt dasselbe Zeichen wie Orange, weil auch die Fehlermeldung es trägt; ein neues Symbol wäre eine neue Darstellung. Die Ausnahme heißt `schlicht` und gilt für vier benannte Gruppen. „kein Ende" warnt und behält das Zeichen. `.zaehler-orange` bleibt, weil der Zähler dieselben Tonnamen nutzt wie die Plakette. **Probleme:** Mehr falsche Töne als gemeldet (F-GV-21). Die Mockups der Kontenliste zeigen Plaketten noch ohne Zeichen; es gilt Nr. 542, die die Seite NutzerInnen ausdrücklich nennt |
| 2027-01-01 | GV-05 | **Erledigt, Web 28.1.0.** Spalte „Status" nach Variante B, Worte und Töne einmal in `KONTO_STATUS_ANZEIGE`, auch für die Kontoseite. Das Demo-Konto ist über `edbak_ohne_demo_sql()` aus Zahlen, Mail und Auftrag genommen und wird auch einzeln abgelehnt. **Entscheidungen:** „aktiv" steht als bloßes Wort, damit die Spalte nie leer ist; auf dem Handy entfällt es. Die Kachel „Konten" auf der Seite Konto-Backups heißt „Konten, ohne Demo", solange es ein Demo-Konto gibt. Der Bilderlauf bekommt vier feste Prüfkonten (`pruefkonten.sh`). **Probleme:** F-GV-23, F-GV-24; F-GV-22 behoben |
| 2027-01-01 | GV-06 | **Erledigt, Web 28.2.0.** Eine Spalte „Merkmale" in Suche, Zeitraum und Tagesübersicht; Tabelle und Kachel lesen dieselbe Liste. Ein Haken im Feldkatalog wird von selbst ein Merkmal. **Entscheidungen:** Der Fehleinsatz steht jetzt auch in der Tagesübersicht; er fehlte dort nur, weil eine eigene Spalte fast immer leer war. Winde und Bergwacht folgen in der Tabelle weiter der Fähigkeit (E-ZE-31). Sortiert wird nach der Reihenfolge Winde, Bergwacht, Sekundär, Fehleinsatz; ein alter Suchlink mit einer der vier Spalten fällt auf das Datum zurück. Zwischen 720 und 1 279 px rollen Suche und Zeitraum weiter, wie in Q-GV-07 genannt. **Probleme:** F-GV-25 |
| 2027-01-01 | GV-07 | **Erledigt, Web 28.3.0.** `logos.mjs` holt die Symbole und schreibt beide Manifeste; Farben aus dem Branding-Repo (`238e561`), Name, Start und Pfade aus der Anwendung. **Entscheidungen:** Beide Manifeste haben dieselbe Startadresse, damit ein Zeichenwechsel keine zweite App ergibt. Ohne Anmeldung gilt der Standard der Installation, ab Werk der Hubschrauber, wie beim Browser-Symbol. `.htaccess` nennt den Dateityp, weil viele Hoster die Endung nicht kennen. **Probleme:** Die Probe zuerst gegen die meldende CSP gefahren belegte nichts, das Manifest lädt dort auch ohne Freigabe; sie misst jetzt unter scharfer CSP |
| 2027-01-01 | GV-08 | **Erledigt, nur Werkzeuge.** Der Bilderlauf fährt mit `--dunkel` und misst dort den Kontrast jeder Seite; im vollen Prüfstand läuft er über drei Breiten mit (Nr. 521). Drei Erzeuger schreiben die Handbuchbilder unter festen Namen. **Entscheidungen:** Die Uhr steht auf dem Tag nach dem letzten Demo-Dienst, der Demo-Hinweis ist ausgeblendet, 256 Farben halten ein Bild bei rund 100 KB. Die Kachelablage liegt örtlich und nicht im Repositorium. **Probleme:** Gleiche Bytes verlangten mehr als Uhr und Bestand (F-GV-26, F-GV-27); eine deutsche Beschriftung am Dateifeld zeigt nur der vollständige Chromium. Im Handbuch sind die neuen Bilder erst nach GV-11 eingebunden |
| 2027-01-01 | GV-09 | **Erledigt, Web 28.3.1, Android 0.27.2, Uhr 6.0.3.** Kommentare, Meldungen, Fassungsgeschichten; die Regel steht in `CLAUDE.md` 2. Auch F-GV-20 ist behoben. **Entscheidungen:** Die Zählung (`tools/zaehlung`) verliert die Spalte „Paket", ihre Begründungen stehen in der Gegenwart. `dokumente.py` liest `version.php` jetzt mit. **Probleme:** (1) Statt der geschätzten 500 waren es rund 1 500 Sätze (F-GV-28). (2) Beim Streichen verschwanden in zwei Python-Dateien schließende Anführungszeichen; der Codevergleich fand beide. (3) Kennungen in `HuelleVektor2.mc` sind über `referenz.py` geändert, die Vektoren blieben gleich |
| 2027-01-01 | GV-10 | **Erledigt, Web 28.4.0.** `docs/Betreiberhandbuch.md` mit eigener Seite, zwölf Notfälle, Vorlage der Betriebsakte. Kapitel 11 und 12 des Handbuchs und die Betriebsteile des Runbooks sind entfallen; `Technik.md` 13 behält, was zu Entwicklung und Kette gehört. **Entscheidungen:** E-GV-17. Querverweise stehen in der Schreibweise von GitHub, die Anwendung rechnet sie um, damit sie an beiden Orten tragen. Die Textbausteine sind übernommen, nur „GPS-Spur" heißt wie in der Oberfläche „GPS-Daten". **Probleme:** (1) Die Adresse des Schlüsselblatts zeigt in ein anderes Dokument; eine Zusatzmarke führt von selbst weiter, ohne JavaScript steht dort ein Satz mit Link. (2) Der Ankerprüfer kannte nur Verweise aus `server/`; er misst jetzt auch die Querverweise der Dokumente und die Sollliste der Blätter. (3) Das Handbuch überspringt bis GV-11 die Kapitelnummer 12 |
| 2027-01-01 | GV-11 | **Erledigt, Web 28.4.1.** Handbuch neu: 1 136 statt 4 587 Zeilen, je Aufgabe höchstens fünf Schritte, Nachschlageteil am Ende. Zuordnung alt zu neu und Streichliste in `konzept-gv/GV-11-streichliste.md`. Sechs Seiten bekamen eine eigene Hilfe-Marke. **Entscheidungen:** Nicht jede Aufgabe hat ein Bild, nur die, bei denen eines hilft; 24 unbenutzte Bilder sind gelöscht, die Erzeuger entsprechend gekürzt. `Geraete-Eingabe.md` ging nur mit der Bedienung ins Handbuch; die Messwerte sind Grundlage des Uhr-Codes und liegen jetzt als `tools/uhr-pruefstand/geraete.md` beim Messwerkzeug. Kapitel haben keine Nummern mehr, Verweise nennen den Abschnitt. **Probleme:** (1) Das alte Handbuch beschrieb Dinge, die es nicht gibt (F-GV-30). (2) Auf schon gedruckten Blättern stehen Adressen mit Kapitelnummer; Zusatzmarken halten sie am Leben |
| 2027-01-01 | GV-12 | **Erledigt, nur Dokument.** `docs/Installation.md` mit 281 Zeilen; README, Betreiberhandbuch und `CLAUDE.md` verweisen darauf. Die Probe lief unter Apache und nginx statt unter dem Server der Arbeitsumgebung, weil nur sie die Sperren zeigen. **Entscheidungen:** Für die Garmin-Uhr genügt die Adresse in Garmin Connect, ein eigener Bau ist die Ausnahme. **Probleme:** (1) Die Regeln für nginx standen nirgends; sie sind aus der `.htaccess` übersetzt und gemessen. (2) Die Kette weist fremde App-Zertifikate ab (F-GV-31) |
| 2027-01-01 | GV-13 | **Erledigt, Web 28.4.2.** `docs/Technik.md` neu in 17 Kapiteln, 2 294 statt 15 771 Zeilen; Zuordnung in `konzept-gv/GV-13-zuordnung.md`. **Entscheidungen:** (1) In einem Zug statt in drei Teilen: Die neue Gliederung stellt alles um, eine Zwischenfassung hätte alle Verweise zweimal bewegt. (2) Die Plattformtabelle der eigenen Anlagen entfällt, weil der Inhalt neutral werden soll und Betrieb → Status die Werte zeigt; die Zuarbeit „Plattformvergleich Staging" ist damit gegenstandslos. (3) Die Beschreibung der Jobs ist gekürzt; Namen und Zahlen, die das Prüfmittel liest, stehen wörtlich. **Probleme:** Ein Verweis auf die alte Nummer trifft oft zufällig eine neue und fiele dem Riegel nicht auf; deshalb wurden alle umgeschrieben, nicht nur die gemeldeten |
| 2027-01-01 | GV-14 | **Erledigt, Web 28.4.3** (nur Feldbeschreibungen in `export.js`, sonst Dokumente). Zeilen vorher und nachher: Design 3 874 → 1 486, Backup-Format 2 260 → 715, Export-Format 972 → 435, Prüfablauf 1 367 → 592, Sandbox-Setup 656 → 261, `CLAUDE.md` 760 → 320; README und „Was ist NAdoku?" neu. **Entscheidungen:** (1) Prüfablauf und Sandbox-Setup sind stärker gekürzt als vorgesehen: Die Geschichte steckte in jedem Satz, und ohne sie blieb weniger als die Hälfte. Regeln und Abschnittsnummern sind unverändert, entfallen sind die Kapitel zu Stand und Herkunft. (2) `CLAUDE.md` behält alle Regeln und Zusagen; Einzelheiten der Kette stehen nur noch in `Technik.md` 16. (3) Das Changelog wird ab sofort in Stichpunkten geschrieben, die Datei beginnt erst in Schritt 14 neu. (4) `Lizenzen.md` und `Bedrohungsmodell.md` sind unberührt, ihre Verweise stimmen. **Probleme:** F-GV-32, F-GV-33; die Ausnahmelisten der Prüfmittel trugen acht Einträge für Sätze, die es nicht mehr gibt |
| 2027-01-01 | GV-15 | **Erledigt, ohne Fassung.** Plattformprobe von Hand, Prüfdokument abgeschlossen, Übergabe in 9b, Rahmenplan Fassung 258. **Probleme:** Ein Abzug von MariaDB lässt sich nicht unmittelbar in MySQL 8.4 einspielen (Vorgabewert `utc_timestamp()` ohne Klammern). Das betrifft nur den Abzug mit `mysqldump`; `schema.sql` und das Komplett-Backup sind auf beiden geprüft. Für die Probe kam das Schema deshalb aus `schema.sql`, der Bestand aus dem Abzug |
