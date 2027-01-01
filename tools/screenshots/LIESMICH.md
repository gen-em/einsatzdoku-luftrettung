# Bilderlauf

Nimmt jede Seite in mehreren Breiten auf und misst, was ein Bild nicht zeigt.
**Anlass: Nr. 185, 225, 297, 116, 530, 521** — ein Überlauf nur in WebKit, eine Seite außerhalb ihres Gerüsts, eine Rolle unter falschem Namen, ein Farbpaar ohne Listeneintrag, drei Seitenregeln, die nur beim Ansehen auffielen, eine Darstellung, die niemand aufnahm.

## Aufruf

```bash
node tools/screenshots/aufnehmen.mjs --breiten drei|fuenf|zehn  # --stufe · --nur · --finger · --dunkel · --etikett · --jobs-token · --rolle-admin · --rolle-support · --selbstprobe
python3 tools/screenshots/kontrast.py                 # Kontrast der Token gegen die Fläche · --selbstprobe
python3 tools/screenshots/vergleichen.py <vorher>     # --nur-text · --erwartet <seite> · --selbstprobe
```

## Was es misst

Überlauf, **Konsolenfehler**, Knopfhöhen gegen 44 und 36 px (`CLAUDE.md` 5), Karten außerhalb von `main.inhalt`,
die **drei Seitenregeln** (seit Konzept OF, Nr. 530: kein Knopf zwischen zwei Abschnitten, eine rechte Kante in den Einstellungen ab 1024 px, höchstens ein Satz je Karte und je Seitenerklärung, Leerzustände („Noch keine …“) ausgenommen — bekannte Verstöße mit ihrem Paket unter `seitenregeln` in `ausnahmen.json`, eine Ausnahme ohne Befund ist selbst einer),
das **Umgebungsetikett** (P5c/AP1: `--etikett Staging` misst Titelvorsatz und Kopfleiste mit Etikett (seit Schritt 26 orange 800), ohne den Schalter die Gegenrichtung)
und die **Bildgleichheit** über die Breiten; **rollende Behälter** nennt der Bericht, sie halten nicht auf. Fünf Rollen: aus, demo, betreiberin, admin, support (Prüfkonten: `pruefkonten.sh`). Breiten und Seiten wählt der Prüfstand (`auswahl.py --bilderlauf`, E-PU-03, -04): drei Breiten in klein, fünf im schmalen
Lauf ab neben, zehn beim vollen Lauf und bei Stylesheet/`ui.php`; Seiten über ihre eigene Datei (`--nur`), alle bei einer geteilten. Engines: Grundsatz 8 (R89, `MOTOR=`). `kontrast.py` leitet die Farbpaare aus dem Stylesheet ab; ein Paar ohne Listeneintrag ist rot. `vergleichen.py` hält zwei Läufe gegeneinander — Bild, Zeile und **Form**;
nur die Form ist ein Befund. Seiten und Bedienschritte: `seiten.json`.
**`--dunkel`** nimmt die dunkle Darstellung auf (`ausgabe-dunkel/`) und misst dazu jeden Text gegen seine Fläche (axe-core); im vollen Prüfstand läuft er in Chromium über drei Breiten. Hell misst den Kontrast die Barrierefreiheitsprobe.
Kartenkacheln kommen aus `kacheln/` (örtliche Ablage, `kacheln.mjs`); eine fehlende holt der Lauf einmal.

## Was es braucht

Eine Installation, die drei Engines (`aufbauen.sh web`) und für die
Wartungsseiten `--jobs-token`. **Ohne Token bricht der Lauf ab.**

## Erwartete Zahl

Voller Lauf: **870 Einzelbilder, 87 Kontaktbögen, Überlauf 0, Knöpfe falscher Höhe 0, Karten außerhalb 0**, Seitenregeln **0 Befunde**. Rollende Behälter nennt der Bericht.
Dunkler Lauf: **258 Bilder, 49 055 Texte, 0 unter dem Sollwert, 1 254 nicht entscheidbar** (Text über einem Bild oder Verlauf). `kontrast.py` **58 Paare je Modus, 0 verfehlt, 0 ohne Eintrag**.
Selbstproben: `aufnehmen.mjs` **33 von 33** (braucht Chromium), `vergleichen.py` **14 von 14**, `kontrast.py` **4 von 4**.

## Was es nicht kann

Es bedient nichts (dafür `tools/bedienprobe/`), sieht nur die Bedienzustände aus `seiten.json`, und ein Bild sagt nicht, ob es **richtig** ist.
**Jeder Lauf löscht den vorigen**; wer vergleichen will, sichert `ausgabe/` vorher. Über eine Fassung hinweg gilt `--nur-text`, denn sie steht in jeder Fußzeile.
