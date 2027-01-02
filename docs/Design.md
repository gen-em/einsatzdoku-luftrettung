# Design — Gestaltungsrichtlinie von Gen-EM NAdoku

Verbindliche Quelle für alles Sichtbare der Weboberfläche: Farben, Schriften, Maße, Bausteine, Symbole, Seitentypen.
Die Uhr-App hat eigene Regeln in `docs/Uhr-Layout_Regeln.md`; für Marke und Logo gilt Kapitel 2 auch dort.

**Die technische Wahrheit steht im Stylesheet.** Was hier als Wert steht, ist entweder *erzeugt* (Kapitel 4, 7, 8, 9:
`tools/erzeugen/design.py` liest die Quellen, `bestand` ist rot, wenn eine Tabelle nicht mehr stimmt) oder *Herkunft*
(Kapitel 2: woher ein Markenwert stammt). Im Code wird nur über die Token aus `:root` in `server/assets/style.css`
zugegriffen.

---

## 1. Zweck und Freigaberegel

### 1.1 Wofür diese Datei da ist

Damit niemand einen Farbwert rät, eine siebte Knopfart erfindet oder eine Seite baut, die aussieht wie keine andere.

### 1.2 Die Freigaberegel

> **Ein neuer Baustein oder eine neue Darstellung entsteht nur nach ausdrücklicher Freigabe mit Mockup. Bis dahin
> werden vorhandene Bausteine verwendet.**

Die Regel richtet sich nicht gegen neue Ideen, sondern gegen den Normalfall, in dem eine Seite „nur schnell" eine
eigene Kachel bekommt und wenig später vier Kacheln in Abstand, Radius und Schriftgröße auseinanderlaufen.

**Ohne Freigabe geht:** einen vorhandenen Baustein verwenden, ihn um eine Option erweitern, die seiner Bauart
entspricht (ein weiterer Ton, ein weiteres Symbol), oder eine nachweislich falsche Regel korrigieren.

**Eine Freigabe braucht:** ein neues Element mit eigener Klasse, eine neue Farbe, Schriftgröße oder Schwelle, ein
Symbol aus einer anderen Bibliothek, eine Seite, die in keinen Typ aus Kapitel 10 passt.

### 1.3 Was bei jeder Gestaltungsänderung mitläuft

1. **Dieses Dokument**, im selben Arbeitspaket; die erzeugten Tabellen mit `python3 tools/erzeugen/design.py
   schreiben`.
2. **`tools/quelltext/vollstaendigkeit.py`** — keine Hexwerte außerhalb `:root`, keine Schriftgröße außerhalb der
   Skala, keine Klasse ohne Regel.
3. **`tools/screenshots/aufnehmen.mjs`** — die berührten Seiten, mit gemessenem Überlauf und Knopfhöhen.
4. **`tools/screenshots/kontrast.py`**, wenn eine Farbe berührt wurde.
5. **`tools/stilvergleich/`** (Kapitel 11).

---

## 2. Marke

**Die Quelle ist das Branding-Repo** `gen-em/gen-em-branding`. Farben, Tonstufen, Schriftschnitte und die Produktmarke
stehen dort; die Anwendung übernimmt sie und rechnet nichts selbst. Der übernommene Stand steht mit Commit und
Prüfsumme im Kopf von Abschnitt 2 in `server/assets/style.css`. Wer ihn nachzieht, ersetzt dort den Block und lässt
`tools/screenshots/kontrast.py` laufen.

### 2.1 Die Grundtöne

| Name | HEX | Pantone | Token (Repo) | wofür |
|---|---|---|---|---|
| Schnee | `#FFFCFA` | — | `--genem-schnee` | die Seite, Eingabefelder, Schrift auf Dunkelblau |
| Rauch | `#F7F5ED` | — | `--genem-rauch` | Abgesetztes: Tabellenkopf, Hover, gesperrtes Feld |
| Sand | `#D4C7AD` | — | `--genem-sand` | Mechanik: Blattgriff, ausgeschalteter Schalter |
| Asphalt | `#1A0500` | — | `--genem-asphalt` | Fließtext |
| Dunkelblau | `#1A2E4D` | — | `--genem-dunkelblau` | Aktion, Kopfleiste, Überschriften, Grundform der Produktmarke |
| Orange | `#FF8F1F` | 1495 C | `--genem-philipp-orange` | Markenfläche, Status „Aufmerksamkeit" |
| Blau | `#4280E5` | 2727 C | `--genem-max-blau` | Fokusring, Markenfläche |
| Rot | `#D63338` | 1797 C | `--genem-newroz-rot` | Markenfläche, Gefahr |

Dazu führt das Repo **Tonstufen 50 bis 900** je Gründerfarbe und für Neutral (75 Rahmen und Karte ohne Rahmen, 200
Linie, 600 Kleinschrift) sowie **Grün**, nur für Status. Welche Stufe welche Rolle trägt, steht in Kapitel 3.

Weiß auf Dunkel ist in der Marke Schnee. Reines Weiß gibt es nur als Fläche der Karte in der Rahmenkarte (10.1). **Es
gibt genau eine Graustufe**, `--gedaempft` (neutral 600 `#725D49`).

### 2.2 Schriften

Beide quelloffen und **selbst ausgeliefert** aus `server/assets/fonts/`; kein Google Fonts, kein CDN
(`docs/Lizenzen.md`, Abschnitt 2).

| Schrift | Schnitte | Einsatz |
|---|---|---|
| **Bricolage Grotesque** | 500 | Überschriften, Kopfleiste, Knöpfe, Kartentitel, Kennzahlen, Produktname |
| **Open Sans** | 400, 700 | Fließtext, Formularfelder, Tabelleninhalt; 700 für jede Auszeichnung |

- Je Schnitt liegen die Subsets `latin` und `latin-ext` als `.woff2` vor. Ein Schnitt ohne `@font-face`-Eintrag
  existiert nicht; der Browser rechnet ihn nach, und das sieht man.
- Die Ersatzliste bleibt normal breit. Eine schmale Ersatzschrift ließe bei ausgefallenem Download die ganze
  Oberfläche gedrungen wirken.
- Drei Familien-Token: `--schrift-kopf`, `--schrift-text` und `--schrift-fest`. Die Festbreite steht nur dort, wo
  jemand Zeichen einzeln ablesen oder abtippen muss: Wiederherstellungsschlüssel, Kennungen, Adressen zum Kopieren und
  das Eingabefeld des Kopplungscodes (`.feld-fest`).

### 2.3 Produktmarke und Logo-Wahl

Die Kopfleiste trägt das **Zeichen der Produktmarke NAdoku** und rechts daneben, in Bricolage 500, den Kurznamen der
Installation (`ui_instanz_kurz()`, auch im Browsertab und auf der Anmeldeseite): Wer mehrere Anlagen betreibt, erkennt
sie an der Kopfleiste. Es gibt **zwei** gleichrangige Zeichen, Luft- und Bodenrettung; welches erscheint, ist
einstellbar. Grundform Dunkelblau, die drei Federfarben je einmal als Fläche.

| Datei (`server/assets/images/`) | Fassung | Rahmen |
|---|---|---|
| `nadoku-hubschrauber-farbig.svg` | Grundform Dunkelblau — heller Grund | 400,16 × 249,81 |
| `nadoku-hubschrauber-farbig-negativ.svg` | Grundform Schnee, Federfarben bleiben — Kopfleiste, dunkle Flächen | 400,16 × 249,81 |
| `nadoku-hubschrauber-weiss.svg` | ganz weiß — Flächen in Gründerfarben | 400,16 × 249,81 |
| `nadoku-nef-farbig.svg`, `…-farbig-negativ.svg`, `…-weiss.svg` | Fahrzeug (NEF), dieselben drei | 420 × 335 |
| `favicon-nadoku-<zeichen>.svg`, `…-32.png`, `apple-touch-nadoku-<zeichen>.png`; `server/favicon.ico` | Browser-Symbol je Wahl; ICO mit 16, 32, 48 px | — |
| `<stamm>.webmanifest`; `symbol-<stamm>-192.png`, `…-512.png`, `…-maskierbar-512.png` | „NAdoku Web" auf dem Startbildschirm, je Zeichen ein Manifest | — |
| `nadoku-<zeichen>-farbig.png`, `…-farbig-negativ.png` | 500 px breit, Quelle der Bildmarken der Android-App | — |

Die Zeichen-SVG kommen unverändert aus `1 Logos/Produktmarken/NAdoku/` des Repos; alles andere aus einem Lauf von
`node tools/erzeugen/logos.mjs`.

**Der Rahmen ist deckungsgleich mit der Zeichnung.** Skaliert wird über die Höhe; Luft im Rahmen ließe ein Zeichen
kleiner wirken. Bei 34 px Höhe misst der Hubschrauber 54,5 × 34 px, das NEF 42,6 × 34 px.

> **Wer eine dieser SVG anfasst, prüft danach den Rahmen mit `getBBox()`.** Beim Hubschrauber läuft ein blauer
> Streifen rund 156 Einheiten über den Rahmen hinaus; ein Rahmen-Clip hält ihn drinnen. Und XML verbietet `--` im
> Kommentar: Eine solche SVG ist ungültig, und `logos.mjs` bricht dann ab.

**Drei Ebenen der Wahl**, in dieser Reihenfolge:

1. **Das Konto** wählt im Profil: Hubschrauber, Fahrzeug, wechselnd oder „Standard der Installation".
2. **Die Installation** setzt ihren Standard unter Verwaltung → Installation. Er gilt für Anmelde- und Passwortseiten,
   Druckblätter und jedes Konto ohne eigene Wahl.
3. **Der Rückfall** ist der Hubschrauber, auch auf der Wartungsseite, die ohne Datenbank auskommt.

„Wechselnd" wird einmal bei der Anmeldung ausgewürfelt und bleibt in der Sitzung: Die Produktmarke darf nie bei jedem
Seitenaufruf wechseln. Eingebunden wird über `logo_src()`, `favicon_tags()` und `ui_logo()`, nie über einen festen
Pfad.

**Einsatzregeln** (Repo, `Logo.md` und `Produktmarken.md`)

- Auf Dunkelblau **farbig-negativ**, auf hellem, ruhigem Grund **farbig**, auf einer Fläche in Gründerfarbe **weiß**.
- Auf unruhigem Bild steht das Zeichen neben dem Bild, nicht darauf.
- **Schutzzone** 0,53 × Zeichenhöhe; in der Kopfleiste über `.kopf-marke{gap:…}` und das Innenmaß der Leiste
  abgebildet.

Wird ein Zeichen ausgetauscht, ziehen **alle** Fassungen mit: Favicons, die Bildmarken der Android-App
(`android/werkzeuge/bildmarken.sh`) und die Bilder der Uhr-App (`tools/erzeugen/uhr-bilder.sh`).

---

## 3. Farbrollen und abgeleitete Töne

### 3.1 Jede Farbe trägt eine Aussage — und Handeln ist Dunkelblau

Die drei Gründerfarben sind **Markenflächen und Status, keine Aktionsfarbe**.

| Farbe | sagt | wo |
|---|---|---|
| **Dunkelblau** (`--aktion`) | *Hier wird gehandelt* | Primärknopf, gewählte Segmenttaste, eingeschalteter Schalter, Radiopunkt, Fortschritt, Vorbelegungsstern |
| **Philipp-Orange** (`--aktion-haupt`) | *Dafür bist du hier* | die **eine** Hauptaktion einer Seite (Knopfart `haupt`, 9.4); Schrift Asphalt, nie Weiß |
| **Blau 100 / Dunkelblau** (`--auswahl-*`) | *Hier stehst du* | aktiver Menüpunkt und Diensttag, aktive Kennzahl, aktiver Filter, Sprungziel, offener Blattöffner |
| **Blau 600** (`--text-link`) | *Hier geht es weiter* | Textlinks, „+ Anlegen"-Wege, Kartenaktionen |
| **Blau** (Status `info`) | *Zur Auskunft* | Hinweismeldung, Plakette einer **Eigenschaft** |
| **Grün** (Status `erfolg`) | *Es ist in Ordnung* | Vollzugsmeldung, Plakette eines **Zustands**, Ampel |
| **Orange** (Status `warnung`) | *Braucht Aufmerksamkeit, arbeitet aber* | Warnung, Extremwert, Umgebungsetikett, Trefferwort |
| **Rot** (Status `fehler`, `--gefahr`) | *Achtung, arbeitet nicht* | Löschen, Fehler, „nie gesichert", „kein Ende erfasst" |

- **Ein Höchstwert ist kein Fehler.** Extremwerte sind orange; Rot hieße, es gäbe etwas zu beheben.
- **Farbe ist nie der einzige Träger einer Aussage.** Jeder Zustand hat zusätzlich Text, Symbol oder Position.
- **Ein offener Öffner trägt die Auswahl:** Ein Knopf, dessen Blatt offen steht, trägt `--auswahl-flaeche` mit
  `--auswahl-text`. Die Regel hängt am Attribut (`[data-blatt][aria-expanded="true"]`) und gilt für alle Bauarten.

### 3.2 Status: Fläche 100, Schrift 700, Linie 600

| Rolle | Stufe | wofür |
|---|---|---|
| `--<status>-flaeche` | 100 | Fläche unter Schrift: Meldung, Plakette, Kennzahl im Ton |
| `--<status>-text` | 700 | Schrift und Symbol darauf; erreicht 4,5:1 auf der Fläche **und** auf der Karte |
| `--<status>-linie` | 600 | Rahmen, Strich, Balken |

Der Status heißt `info` (blau), `erfolg` (grün), `warnung` (orange), `fehler` (rot). Die Gründerfarbe selbst (Stufe
500) ist Fläche und Strich, nie Schrift: Orange erreicht auf Schnee 2,23:1.

### 3.3 Zwei Linien

| Token | hell | wofür |
|---|---|---|
| `--linie` | neutral 200, 1,31:1 | trennt, schmückt, umrandet Karten — rein zeichnerisch, von WCAG 1.4.11 ausgenommen |
| `--linie-stark` | neutral 600, 6,09:1 | begrenzt **Bedienelemente**: Eingabefeld, neutraler Knopf, Segmentwahl, Kästchen. Dort sagt allein der Rand, wo das Element anfängt, und WCAG verlangt 3:1 |

### 3.4 Kontraste

`python3 tools/screenshots/kontrast.py` rechnet alle Paare aus dem Stylesheet, hell und dunkel, und gibt die Tabelle
mit Werten aus; hier steht sie nicht noch einmal. Zielwert ist WCAG AA: **4,5:1** für Text, **3:1** für großen Text,
Ränder und Bedienelemente. Geprüft wird gegen die **tatsächliche Fläche** (Karte, Seite, Abgesetztes), nicht gegen
Weiß, und die Paare heißen nach Rollen: Die Rollen sind in beiden Modi dieselben, ihre Werte nicht.

Das Werkzeug leitet die Paare außerdem aus den Regeln ab und meldet jedes, das weder in seiner Liste noch unter den
Ausnahmen steht. **Was die Ableitung nicht sieht:** eine bekannte Schrift auf einer neuen Fläche, die eine Elternregel
setzt.

**Ausnahmen, jede mit Grund** (sie stehen im Werkzeug):

- **Linie** auf Karte, auf Rauch, im Feld: Zierrat (3.3).
- **Mechanik auf Karte:** Der Winkel des Akkordeons ist Mechanik, die Zeile daneben beschriftet. Wer die Ausnahme
  weiterreicht, prüft zuerst, ob der Text gelesen werden soll.
- **Spurfarbe als Farbschlüssel:** Die Bedeutung sagt die Beschriftung daneben.
- **Säule als Balken auf Linie, Speicherbalken:** Die Zahl steht in derselben Zeile.
- **Radiopunkt gewählt:** Der Ring in `--flaeche-feld` macht den Punkt.
- **Karte:** Ladering, Fläche vor den Kacheln und Kartenzeichen; die Karte bleibt in beiden Modi hell.
- **Kante der Kopfleiste im Dunkeln:** Zierrat zwischen zwei dunklen Flächen.

---

## 3a. Dark Mode

**Eine zweite Zuordnung derselben Rollen, kein zweites Farbsystem.** Jede Rolle bekommt im Dunkeln eine andere Stufe
derselben Tonreihen; die Bausteine wissen davon nichts.

| Rolle | hell | dunkel |
|---|---|---|
| Seite, Karte, Abgesetztes | Schnee, neutral 75, Rauch | blau 900, Dunkelblau, blau 700 |
| Rahmenkarte, Karte darin, ihr Schatten | neutral 75, Weiß, `--schatten` | blau 900, Dunkelblau, `--schatten-dunkel` |
| Text, Titel, Gedämpft | Asphalt, Dunkelblau, neutral 600 | Schnee, blau 100, blau 200 |
| Link (unter dem Zeiger) | blau 600 (blau 600) | blau 300 (blau 200) |
| Linie, Linie stark | neutral 200, neutral 600 | blau 700, blau 300 |
| Aktion, Schrift darauf | Dunkelblau, Schnee | blau 300, Dunkelblau |
| Auswahl: Fläche, Schrift | blau 100, Dunkelblau | blau 700, Schnee |
| Status: Fläche, Schrift, Linie | 100, 700, 600 | 800, 200, 400 (Info: 700, 100, 400) |
| Gefahrknopf: Linie, Schrift, Fläche unter dem Zeiger | rot 600, rot 700, rot 100 | rot 400, rot 200, rot 800 |
| Zähler offener Fehler, Schrift darauf | rot 700, Schnee | rot 300, rot 900 |
| Fokus | blau 500 | blau 100 |

Die Blau-Reihe und kein warmes Schwarz, weil Dunkelblau die dunkle Markenfarbe ist; ein Schwarz aus der Neutral-Reihe
kippte die Marke ins Beige.

**Zwei Auslöser, dieselben Werte.** Ohne Wahl folgt die Oberfläche dem Gerät (`prefers-color-scheme`). Im Profil lässt
sich über eine Wahlliste (9.7) „Immer hell" oder „Immer dunkel" festlegen; `ui_seite_start()` setzt dann `data-theme`
am `<html>`, serverseitig, damit nichts aufblitzt.

**Mond und Sonne:** Bei „Umschalter" (Vorgabe) und „Folgt System" steht in der Kopfleiste ein Symbolknopf
(`.kopf-darstellung`). Er zeigt, wohin ein Klick führt: hell der Mond, dunkel die Sonne. Ein Klick gilt bis zur
Abmeldung.

**Was nicht umschaltet:**

- **Die Kopfleiste** bleibt Dunkelblau und bekommt im Dunkeln unten eine Kante in blau 700.
- **Die Karte** (Leaflet) bleibt hell, samt Kartenzeichen und Spurfarben, mit einem Rahmen in `--linie-stark`. Ein
  dunkler Kacheldienst wäre ein weiterer Dritter, der den Ausschnitt sähe (Bedrohungsmodell, Lage G). Die Spurstreifen
  der Tabelle bekommen im Dunkeln einen Rand, damit `--spur-4` sichtbar bleibt.
- **Druckblätter** (`--papier-*`) und **jeder Druck** bleiben hell.
- **Das Logo** steht in der Kopfleiste ohnehin farbig-negativ; die Anmeldeseiten wählen mit `<picture>` nach dem
  Gerät.

---

## 4. Token

**Diese Tabelle ist erzeugt.** `tools/erzeugen/design.py` liest sie aus `:root` in `server/assets/style.css` und
übernimmt die Gliederung aus den Kommentarzeilen der Form `---- Flächen ----`.

<!-- ERZEUGT von tools/erzeugen/design.py — nicht von Hand ändern. -->

150 Token in 16 Gruppen, alle aus `:root` in `server/assets/style.css`. Die Spalte **benutzt** zählt die `var()`-Verweise im übrigen Stylesheet.

**Leitwerte**

| Token | Wert | benutzt | |
|---|---|--:|---|
| `--schnee` | `var(--genem-schnee)` | 15 |  |
| `--rauch` | `var(--genem-rauch)` | 1 |  |
| `--sand` | `var(--genem-sand)` | 1 |  |
| `--asphalt` | `var(--genem-asphalt)` | 1 |  |
| `--dunkelblau` | `var(--genem-dunkelblau)` | 14 |  |
| `--orange` | `var(--genem-philipp-orange)` | 0 |  |
| `--blau` | `var(--genem-max-blau)` | 4 |  |
| `--rot` | `var(--genem-newroz-rot)` | 4 |  |
| `--flaeche-seite` | `var(--genem-flaeche-standard)` | 1 |  |
| `--flaeche-karte` | `var(--genem-flaeche-karte)` | 19 |  |
| `--flaeche-abgesetzt` | `var(--genem-flaeche-abgesetzt)` | 35 |  |
| `--flaeche-feld` | `var(--genem-flaeche-standard)` | 6 |  |
| `--flaeche-innenkarte` | `var(--genem-flaeche-innenkarte)` | 1 |  |
| `--flaeche-rahmen` | `var(--genem-flaeche-rahmen)` | 2 |  |
| `--flaeche-marke` | `var(--genem-dunkelblau)` | 1 |  |

**Schrift**

| Token | Wert | benutzt | |
|---|---|--:|---|
| `--text` | `var(--genem-text-standard)` | 21 |  |
| `--text-titel` | `var(--genem-text-alternativ)` | 36 |  |
| `--gedaempft` | `var(--genem-text-sekundaer)` | 69 |  |
| `--text-link` | `var(--genem-text-blau)` | 18 |  |
| `--text-link-hover` | `var(--genem-text-blau)` | 4 |  |
| `--auf-dunkel` | `var(--genem-schnee)` | 7 | Schrift auf Dunkelblau, 13,33:1 |

**Linien**

| Token | Wert | benutzt | |
|---|---|--:|---|
| `--linie` | `var(--genem-linie)` | 48 |  |
| `--linie-stark` | `var(--genem-linie-stark)` | 22 |  |
| `--mechanik` | `var(--genem-sand)` | 11 |  |
| `--aktion` | `var(--genem-aktion)` | 16 |  |
| `--aktion-hover` | `var(--genem-aktion-hover)` | 2 |  |
| `--auf-aktion` | `var(--genem-text-auf-aktion)` | 6 |  |
| `--aktion-haupt` | `var(--genem-aktion-haupt)` | 2 |  |
| `--aktion-haupt-hover` | `var(--genem-aktion-haupt-hover)` | 2 |  |
| `--auf-aktion-haupt` | `var(--genem-text-auf-aktion-haupt)` | 2 |  |

**Auswahl — „hier bin ich"**

| Token | Wert | benutzt | |
|---|---|--:|---|
| `--auswahl-flaeche` | `var(--genem-blau-100)` | 19 |  |
| `--auswahl-text` | `var(--genem-dunkelblau)` | 9 |  |
| `--auswahl-linie` | `var(--genem-aktion)` | 9 |  |
| `--kopf-aktiv` | `var(--genem-blau-300)` | 1 |  |

**Status**

| Token | Wert | benutzt | |
|---|---|--:|---|
| `--info-flaeche` | `var(--genem-status-info-flaeche)` | 4 |  |
| `--info-text` | `var(--genem-status-info-text)` | 4 |  |
| `--info-linie` | `var(--genem-status-info-linie)` | 1 |  |
| `--erfolg-flaeche` | `var(--genem-status-erfolg-flaeche)` | 2 |  |
| `--erfolg-text` | `var(--genem-status-erfolg-text)` | 3 |  |
| `--erfolg-linie` | `var(--genem-status-erfolg-linie)` | 2 |  |
| `--warnung-flaeche` | `var(--genem-status-warnung-flaeche)` | 8 |  |
| `--warnung-text` | `var(--genem-status-warnung-text)` | 9 |  |
| `--warnung-linie` | `var(--genem-status-warnung-linie)` | 3 |  |
| `--fehler-flaeche` | `var(--genem-status-fehler-flaeche)` | 6 |  |
| `--fehler-text` | `var(--genem-status-fehler-text)` | 20 |  |
| `--fehler-linie` | `var(--genem-status-fehler-linie)` | 4 |  |

**Gefahr**

| Token | Wert | benutzt | |
|---|---|--:|---|
| `--gefahr` | `var(--genem-rot-700)` | 1 |  |
| `--auf-gefahr` | `var(--genem-schnee)` | 1 |  |

**Fokus**

| Token | Wert | benutzt | |
|---|---|--:|---|
| `--fokus` | `var(--genem-max-blau)` | 6 |  |
| `--umgebung-flaeche` | `var(--genem-orange-800)` | 1 |  |
| `--umgebung-text` | `var(--genem-orange-200)` | 2 |  |

**Diagramme**

| Token | Wert | benutzt | |
|---|---|--:|---|
| `--diagramm-wert` | `var(--genem-max-blau)` | 2 |  |
| `--diagramm-wert-hover` | `var(--genem-blau-600)` | 1 |  |
| `--diagramm-hoechst` | `var(--genem-orange-600)` | 2 |  |
| `--diagramm-1` | `var(--genem-max-blau)` | 1 |  |
| `--diagramm-2` | `var(--genem-dunkelblau)` | 1 |  |
| `--diagramm-3` | `var(--genem-philipp-orange)` | 1 |  |
| `--diagramm-4` | `var(--genem-sand)` | 1 |  |

**Papier**

| Token | Wert | benutzt | |
|---|---|--:|---|
| `--papier` | `var(--genem-schnee)` | 1 |  |
| `--papier-abgesetzt` | `var(--genem-rauch)` | 1 |  |
| `--papier-text` | `var(--genem-asphalt)` | 1 |  |
| `--papier-titel` | `var(--genem-dunkelblau)` | 4 |  |
| `--papier-leise` | `var(--genem-neutral-600)` | 5 |  |
| `--papier-warnung` | `var(--genem-rot-700)` | 2 |  |

**Schriftskala**

| Token | Wert | benutzt | |
|---|---|--:|---|
| `--groesse-2` | `13px` | 71 |  |
| `--groesse-3` | `15px` | 17 |  |
| `--groesse-4` | `16px` | 15 |  |
| `--groesse-5` | `19px` | 13 |  |
| `--groesse-6` | `24px` | 5 |  |
| `--groesse-titel` | `28px` | 2 |  |
| `--zeile-eng` | `1.3` | 5 | Titel, Kacheln |
| `--zeile` | `1.55` | 4 | Oberfläche |
| `--zeile-lesen` | `1.6` | 4 | Fließtext in der Lesespalte |

**Abstände**

| Token | Wert | benutzt | |
|---|---|--:|---|
| `--abstand-1` | `4px` | 91 |  |
| `--abstand-2` | `8px` | 137 |  |
| `--abstand-3` | `12px` | 173 |  |
| `--abstand-4` | `16px` | 77 |  |
| `--abstand-5` | `24px` | 39 |  |

**Radien**

| Token | Wert | benutzt | |
|---|---|--:|---|
| `--radius-klein` | `6px` | 29 | Plakette, Kästchen, Eingabefeld |
| `--radius` | `10px` | 23 | Knopf, Meldung |
| `--radius-gross` | `12px` | 8 | Karte, Blatt, Dialog |

**Maße**

| Token | Wert | benutzt | |
|---|---|--:|---|
| `--kopf` | `56px` | 20 |  |
| `--knopf` | `44px` | 51 |  |
| `--bereiche` | `48px` | 5 |  |
| `--leiste` | `260px` | 2 | Seitenleiste ab 1200 |
| `--leiste-schmal` | `220px` | 2 | Seitenleiste 1024–1199 |
| `--leiste-filter` | `280px` | 1 | Filterleiste der Suche ab 1200 |
| `--leiste-filter-schmal` | `240px` | 1 | Filterleiste 1024–1199 |
| `--rahmen` | `1680px` | 4 | Leiste und Inhalt als Einheit |
| `--lesespalte` | `760px` | 5 | Fließtext |
| `--schublade` | `320px` | 1 | Höchstbreite der mobilen Schublade |
| `--blatt-zeile` | `50px` | 1 | Zeilenhöhe im Aktionsblatt |
| `--unterpunkt` | `28px` | 2 | Sprungmarke unter dem Menüpunkt |
| `--feld-breit` | `36rem` | 4 | Höchstbreite eines Felds: Listensuche, Felder der Einstellungen |
| `--lese-beschriftung` | `14rem` | 1 | Beschriftungsspalte der Einsatzansicht ab 720 px (Bild OF-P34) |
| `--feld-datum` | `calc(11ch + 2 * var(--abstand-3) + 2 * var(--strich))` | 1 |  |
| `--uebersicht-spalte` | `240px` | 1 | schmalste Spalte der Einstellungs-Übersicht |
| `--suchfeld` | `48px` | 2 | das große Suchfeld |
| `--symbol-klein` | `16px` | 14 | Zusatzzeichen an einer Beschriftung |
| `--symbol-winzig` | `calc(var(--symbol-klein) - var(--abstand-1))` | 4 | 12 px, im Chip |
| `--ziel-chip` | `calc(var(--symbol-gross) + var(--abstand-1))` | 2 | 28 px, Treffziel |
| `--symbol-text` | `1em` | 2 | Symbol im Fliesstext |
| `--symbol` | `20px` | 14 | Symbolgröße in der Zeile |
| `--symbol-gross` | `24px` | 14 | Symbolgröße im Knopf und Kartenkopf |
| `--strich` | `1px` | 74 | Haarlinie |
| `--strich-stark` | `2px` | 37 | Aktivstrich, Randstrich, Fokus |
| `--strich-reiter` | `calc(var(--strich-stark) + var(--strich))` | 1 | 3 px |
| `--radius-rund` | `999px` | 20 | Zähler, Griff, Punkt — voll rund |
| `--schalter-breit` | `46px` | 2 | der Schalter, 46 breit … |
| `--schalter-hoch` | `26px` | 4 | … 26 hoch, damit er in eine |
| `--schalter-punkt` | `20px` | 4 | 44-px-Zeile passt und greifbar bleibt |
| `--geo-kreis` | `28px` | 2 | Einsatzort-Kreis auf der Karte |
| `--geo-schild` | `30px` | 2 | Kästchen für Standort und Zielklinik |
| `--geo-ring` | `3px` | 6 | Randstärke des Farbrands Start/Ende |
| `--geo-ringpunkt` | `calc(var(--abstand-4) - var(--strich-stark))` | 2 | Ring ohne Schild (14 px) |
| `--geo-symbol` | `calc(var(--symbol) - var(--strich-stark))` | 2 | Symbol im Kartenschild (18 px) |
| `--balken` | `8px` | 1 | Höhe des Speicherbalkens |
| `--logo-kachel` | `var(--kopf)` | 2 | Vorschau-Kachel der Installation … |
| `--balken-punkt` | `10px` | 2 | Farbpunkt in seiner Legende |
| `--anmeldekarte` | `400px` | 3 | Karte der Anmeldung |
| `--zeile-frei` | `1.4em` | 1 | Mindesthöhe der Zustandszeile |
| `--balken-glied` | `28px` | 1 | ein Segment des Passwortstärke- … |
| `--strich-balken` | `6px` | 3 | … balkens, vier davon |
| `--karte-neben-breit` | `400px` | 3 | Kartenspalte ab 1600 px |

**Karte (Leaflet)**

| Token | Wert | benutzt | |
|---|---|--:|---|
| `--karte-mobil` | `160px` | 1 |  |
| `--karte-tablet` | `220px` | 1 |  |
| `--karte-desktop` | `300px` | 4 |  |
| `--karte-gross` | `min(60vh, 520px)` | 2 |  |
| `--spur-1` | `var(--genem-philipp-orange)` | 1 |  |
| `--spur-2` | `var(--genem-max-blau)` | 0 |  |
| `--spur-3` | `var(--genem-newroz-rot)` | 0 |  |
| `--spur-4` | `var(--genem-dunkelblau)` | 0 |  |
| `--spur-5` | `var(--genem-orange-600)` | 0 |  |
| `--spur-6` | `var(--genem-blau-600)` | 0 |  |
| `--spur-7` | `var(--genem-rot-600)` | 0 |  |
| `--spur-8` | `var(--genem-neutral-500)` | 0 |  |
| `--spur-ruhe` | `var(--genem-neutral-600)` | 0 |  |

**Schwellen**

| Token | Wert | benutzt | |
|---|---|--:|---|
| `--s-handy` | `720px` | 0 |  |
| `--s-leiste` | `1024px` | 0 |  |
| `--s-zwei` | `1200px` | 0 |  |
| `--s-karte-neben` | `1600px` | 0 |  |

**Bewegung**

| Token | Wert | benutzt | |
|---|---|--:|---|
| `--dauer` | `.24s` | 9 |  |
| `--schleier` | `rgba(26,46,77,.55)` | 2 | Dunkelblau, halbdurchsichtig |
| `--schatten` | `0 2px 8px rgba(26,5,0,.10)` | 8 |  |
| `--schatten-hoch` | `0 8px 28px rgba(26,5,0,.22)` | 3 |  |
| `--schatten-karte` | `var(--schatten)` | 1 | ruhende Karte im Rahmen; dunkel --schatten-dunkel |
| `--schatten-dunkel` | `0 2px 8px rgba(0,0,0,.35)` | 2 |  |
| `--auf-dunkel-leise` | `rgba(255,255,255,.55)` | 2 |  |
| `--auf-dunkel-flaeche` | `rgba(255,255,255,.14)` | 3 |  |
| `--auf-dunkel-strich` | `rgba(255,255,255,.35)` | 1 |  |

**Ungenutzt:** `--orange`, `--spur-2`, `--spur-3`, `--spur-4`, `--spur-5`, `--spur-6`, `--spur-7`, `--spur-8`, `--spur-ruhe`, `--s-handy`, `--s-leiste`, `--s-zwei`, `--s-karte-neben`.

## 5. Schriftskala

Sechs Stufen, in Pixeln, ohne Zwischenwerte. Die Skala ist **geschlossen**; die Vollständigkeitsprüfung meldet jede
andere Größe.

| Token | Wert | wofür |
|---|---|---|
| `--groesse-2` | 13 px | Kleinzeile, Hinweis, Tabelleninhalt, Plakette, Zähler — das Minimum der Marke |
| `--groesse-3` | 15 px | Fließtext der Oberfläche, Leistenüberschrift |
| `--groesse-4` | 16 px | Kartentitel, Knopf |
| `--groesse-5` | 19 px | Abschnittsüberschrift |
| `--groesse-6` | 24 px | Seitentitel |
| `--groesse-titel` | 28 px | Titel der Lesespalte |

Die Grundgröße 15 px weicht von der Reihe der Marke (ab 16 px) ab und ist im Branding-Repo als Ausnahme für dichte
Fachanwendungen festgehalten.

Zeilenabstand, je größer der Text, desto enger: `--zeile-eng` 1,3 (Titel, Kacheln), `--zeile` 1,55 (Oberfläche),
`--zeile-lesen` 1,6 (Lesespalte).

---

## 6. Grundregeln

Was für **jede** Seite gilt, unabhängig vom Baustein.

**Zwei Höhen für Bedienelemente** (`--knopf`):

| | Höhe | wann |
|---|--:|---|
| Finger | **44 px** | überall, wo getippt wird — und überall unter 1024 px |
| Zeiger | **36 px** | `(hover: hover) and (pointer: fine) and (min-width: 1024px)` |

Alle drei Bedingungen müssen gelten: Ein Touch-Laptop mit 1920 px ist ein Fingergerät, ein iPad im Querformat meldet
1024 px, und an einem schmalen Fenster sind die Zeilen ohnehin knapp. Eigene Token und keine zweite Höhe haben
Kopfleiste (`--kopf`, 56), Schalter (`--schalter-*`), Blattzeile (`--blatt-zeile`, 50, nur unter 1024 px), großes
Suchfeld (`--suchfeld`, 48) und Sprungmarke der Leiste (`--unterpunkt`, 28). Eine Kompaktvariante gibt es nicht; was
kleiner ist, ist ein Link mit Symbol. Der Bilderlauf misst jedes `.knopf` gegen den Sollwert der emulierten
Eingabeart.

**Der Fokusring ist sichtbar und liegt an der richtigen Stelle:** zwei Pixel Blau mit Abstand. Wo ein Bedienelement
aus einem ausgeblendeten Eingabefeld und einer sichtbaren Beschriftung besteht (Schalter, Segment, Wahlliste), gehört
er an die Beschriftung.

**Nichts läuft waagerecht aus dem Bild.** In keiner Breite gilt `scrollWidth > innerWidth`. Was breit ist, rollt in
seinem eigenen Behälter (`.tabelle-scroll`) oder wird zur Kachel.

**Links im Fließtext sind unterstrichen:** ein Link ohne eigene Klasse in Absatz, Listenpunkt, `dd`, Feldhinweis,
Unterzeile oder Seitenerklärung. Blau 600 gegen Asphalt sind 1,05:1, die Farbe allein trägt die Aussage nicht (WCAG
1.4.1). Links mit eigener Form und Links in Tabellenzellen bleiben ohne.

**Jeder Knopf hat einen Namen**, auch wenn sein Text schmal ausgeblendet wird. `tools/barrierefreiheit/` fährt
axe-core (WCAG 2.0 bis 2.2, A und AA) über die Seiten und findet fehlende Namen, Bedienelemente ineinander, `dt`/`dd`
ohne `dl` und leere Kopfzellen.

**Bewegung ist kurz und einheitlich** (`--dauer`), und bei `prefers-reduced-motion` entfällt sie. Ein zweiter Wert für
einen einzelnen Baustein wäre der Anfang verschiedener Geschwindigkeiten.

**Symbole kommen aus dem Vorrat** (Kapitel 8), **Farben nur über Token**: kein Inline-Pfad, kein Unicode-Zeichen, kein
Hexwert, kein `rgb()` mit festen Zahlen außerhalb von `:root`.

**Spaltenbreiten nie über `:nth-child`.** Sie zählen Spalten ab und rutschen beim Streichen einer Spalte still auf die
falsche. Die Spalte bekommt eine Klasse.

**Die Grundformen** (Stylesheet, Abschnitt 17) gelten `input`, `select`, `textarea`, Kästchen, Radios, `<label>Text
<input></label>`, `summary`, `code`, `kbd`, `pre`. Dort stehen ausschließlich Elementnamen.

> **Die Spezifitätsfalle:** `input[type=checkbox]` hat (0,1,1) und schlägt jede bloße Klasse. Wer ein Kästchen über
> eine Klasse ausblendet, schreibt `input[type=checkbox].meine-klasse`; sonst bleibt es 20 × 20 px groß und fängt
> Klicks ab.

### Erklärtext: ein Satz je Karte, ohne Verweis — das „?" führt ins Handbuch

Wer eine Seite zum zehnten Mal öffnet, liest den Text darauf nicht mehr und muss trotzdem daran vorbei. Deshalb gilt
auf jeder Seite:

- **Je Karte höchstens ein Satz**, der sagt, was hier passiert, als `<p class="feld-hinweis">` und ohne Verweis ins
  Handbuch.
- **Der Weg ins Handbuch ist das „?" der Kopfleiste**, und es öffnet das Kapitel der Seite: Einstellungsseiten über
  `ui_hilfe_marke()`, andere über `ui_geruest_start(['hilfe' => 'hilfe.php#…'])`. Verwaltung und Betrieb führen ins
  Betreiberhandbuch. Der Riegel `anker` hält jedes Ziel.
- **Der Seitenkopf** trägt höchstens einen Satz, **eine Kleinzeile** ebenso.
- **Warnungen bleiben Meldungen** (`ui_meldung()`). Wo der eine Satz nicht reicht, steht das Wesentliche als Meldung.

Ausgenommen sind, weil sie Zustand und keine Erklärung sind: der Satz eines Leerzustands, die Befundzeilen der
Statusseite, Meldungen, Dialoge und Kopierwerte. Den Verweis behalten die Druckblätter und die öffentlichen Seiten
ohne Kopfmenü (Wiederherstellung, Notzugang zum Zweitfaktor).

**Gezählt wird so:** S = fester Kartentext in Sätzen, Sb_max = die meisten bedingten Sätze, die gleichzeitig sichtbar
sind; Soll **S + Sb_max ≤ 1**. Ein Satz endet mit `.`, `!` oder `?`; ein Stück ohne Satzzeichen zählt ab vier Wörtern.
Titel, Beschriftungen, Link- und Knopftexte sind nie Sätze. Der Bilderlauf misst es.

### Text, den niemand im Repositorium kontrolliert, bricht selbst um

Ein Baustein, dessen Inhalt aus der Datenbank oder aus Markdown kommt, bringt seinen Umbruch mit. Die BetreiberIn soll
in ihre Datenschutzerklärung eine lange Adresse schreiben dürfen, ohne zu wissen, wie breit ein Handy ist.

| Baustein | Inhalt kommt aus | Regel |
|---|---|---|
| `.text` | `rechtstexte` (Datenbank) | `overflow-wrap:break-word` |
| `.doku-text code` | `docs/*.md` | `overflow-wrap:anywhere` |
| `.doku-text table` | dieselbe | rollt waagerecht in sich |

`anywhere` senkt zusätzlich die intrinsische Mindestbreite; Fließtext bräche damit auch dort, wo er es nicht müsste.
Für Festbreite ist es richtig.

### Der vertikale Rhythmus

**Bindung ist kleiner als Trennung.** Was zusammengehört, steht enger als das, was sich voneinander absetzt.

| Beziehung | Stufe |
|---|---|
| Beschriftung → ihr Feld; Listenpunkt → Listenpunkt im Fließtext | `--abstand-1` (4 px) |
| Überschrift → ihr Inhalt | `--abstand-2` (8 px) |
| Element → Element derselben Gruppe (Feld → Feld, Zeile → Zeile) | `--abstand-3` (12 px) |
| Gruppe → nächste Gruppe in einer Karte; Formular → Formularfuß; Formular → nächstes Formular; Überschrift **mit Bedienelementen** (Titelzeile) → Inhalt | `--abstand-4` (16 px) |
| Karte → Karte; Inhalt → nächste Abschnittsüberschrift | `--abstand-5` (24 px) |

- Die Frage ist immer dieselbe: Gehört das Nächste noch zu mir? Dann steht es enger.
- Die Regel gilt dem **Zwischenraum** (senkrechte `margin`, `row-gap`), nicht der Polsterung (`padding`); die gehört
  zur Form des Bausteins.
- Der Abstand hängt am Baustein, nie an der Seite. Eine Beziehung, die in keine Zeile passt, ist eine Rückfrage, keine
  sechste Stufe.

---

## 7. Schwellen

**Vier Schwellen, und nur vier.** Sie stehen als Literale in den `@media`-Blöcken, weil Custom Properties dort nicht
wirken, und zum Nachlesen als `--s-*` in `:root`.

| Schwelle | was sich ändert |
|---|---|
| **720** | Handy → Tablet: Einsatzkachel wird Tabelle, Zeilenaktionen werden Knopfreihe statt Blatt |
| **1024** | Schublade → feste Leiste; die Hauptpunkte wandern in die Kopfleiste; das Aktionsblatt wird ein Aufklappmenü |
| **1200** | breitere Leiste, zwei Spalten in Einsatzansicht, Formular und Konto |
| **1600** | Die Karte steht neben Diensttag-Daten und Tabelle |

Zwei Ausnahmen: **479 px** nach unten, wo der Zusatz der Wahlliste („zurzeit Hubschrauber (RTH)") unter den Text
rutscht, die Datumsfelder der Zeitraumwahl schmaler werden und die Säulenachse vier statt acht Beschriftungen trägt;
und **949 px Höhe**, unter der die Sprungmarken in der festen Leiste wegfallen (9.25).

<!-- ERZEUGT von tools/erzeugen/design.py — nicht von Hand ändern. -->

| Abfrage | Regelblöcke |
|---|--:|
| `@media (min-width:1600px)` | 2 |
| `@media (min-width:1200px)` | 6 |
| `@media (hover: hover) and (pointer: fine) and (min-width:1024px)` | 1 |
| `@media (min-width:1024px) and (max-height:949px)` | 1 |
| `@media (min-width:1024px)` | 4 |
| `@media (min-width:720px)` | 18 |
| `@media screen and (min-width:720px)` | 1 |
| `@media (max-width:719px)` | 1 |
| `@media (max-width:479px)` | 3 |
| `@media screen and (max-width:479px)` | 1 |

Zusammen 38 Medienblöcke über 6 verschiedene Breiten: 479 px, 719 px, 720 px, 1024 px, 1200 px, 1600 px.

### Verhalten je Baustein

| Baustein | < 720 | 720–1023 | 1024–1199 | 1200–1599 | ≥ 1600 |
|---|---|---|---|---|---|
| Kopfleiste | Menüknopf, Logo, Zahnrad | wie < 720 | Hauptpunkte sichtbar | wie 1024 | wie 1024 |
| Leiste / Schublade | Schublade | Schublade | Leiste 220 | Leiste 260 | Leiste 260 |
| Nebentext der Leiste | jeder Name | jeder Name | nur Kurznamen | jeder Name | jeder Name |
| Akkordeon-Einrückung je Ebene | 12 px | 12 px | 4 px | 12 px | 12 px |
| Abstand in der Diensttagszeile | 8 px | 8 px | 4 px | 8 px | 8 px |
| Filterleiste (Suche) | Schublade + Knopf | Schublade + Knopf | 240 | 280 | 280 |
| Einsätze | Kachel | Tabelle | Tabelle | Tabelle | Tabelle |
| Zeilenaktionen | „⋯" + Blatt von unten | Knopfreihe | Knopfreihe, Blatt wird Aufklappmenü | wie 1024 | wie 1024 |
| Karte Startseite | 160 px über der Liste | 220 px oben | 220 px oben | 300 px oben | neben Daten + Tabelle, 400 px breit |
| Karte Einsatz | 160 zwischen Angaben und Phasen | 240 oben | 240 oben | rechts oben klebend | wie 1200 |
| Karte Zeitraum | 160 | 220 | 220 | 260 | 260 |
| Einsatzansicht, Formularkarten, Kontoseite | 1 Spalte | 1 | 1 | 2 | 2 |
| Kennzahlen | 2 Spalten, 4 + Aufklapper | 4/5 Spalten | 4/5 | 4/5 | 4/5 |
| Kennzahlen `.kennzahl-raster-3` | 3 | 3 | 3 | 3 | 3 |
| Diensttag-Daten | 1 Spalte | 2 Spalten | 2 | 2 | schmal (Tabellenbreite) |
| Verwaltungslisten | Zeilen mit „⋯" | Zeilen mit Knopfreihe | wie 720 | wie 720 | wie 720 |
| Rahmen | — | — | — | — | max 1680, zentriert |
| Lesespalte | volle Breite | 760 | 760 | 760 | 760 |

---

## 8. Symbole

Je Zeichen eine SVG-Datei unter `server/assets/images/symbole/`: 24 × 24, Strich 2 px, runde Enden, Farbe über
`currentColor`. Grundlage ist **Tabler Icons** (MIT, Lizenztext in `LICENSE-tabler-icons.txt` daneben,
`docs/Lizenzen.md`). Jede Datei nennt im Kommentar Verwendung und Quelle und trägt `<g id="i">` als Anker; die
Zuordnung steht in `LIESMICH.md` im Ordner.

**Einbindung:** `ui_symbol('haus')` in PHP, `edSymbol('haus')` in JS. Beide verweisen auf den Vorrat, den
`ui_seite_start()` als unsichtbares `<svg>` an den Anfang des `<body>` stellt (`ui_symbolvorrat()`): Für jedes `<use>`
auf eine fremde Datei baute der Browser ein eigenes SVG-Dokument, und die Tagesleiste trägt rund 500 Zeichen. Seiten
mit eigener Hülle verweisen auf die Datei. Der Winkel liegt einmal vor und wird per Klasse gedreht, der Stern per
Klasse gefüllt.

**Ein neues Zeichen:** (1) bei Tabler suchen, Outline-Variante; (2) Datei übernehmen, deutsch benennen, Kommentar und
`<g id="i">` ergänzen; (3) Zeile in `LIESMICH.md`; (4) Freigabe wie für jeden Baustein. Nur wenn Tabler nichts hat,
entsteht ein „eigener Entwurf" im selben Stil. Andere Bibliotheken werden nicht gemischt.

### Der Vorrat

<!-- ERZEUGT von tools/erzeugen/design.py — nicht von Hand ändern. -->

| Datei | Herkunft (Tabler-Name) | Nennungen im Code |
|---|---|--:|
| `abmelden.svg` | Tabler Icons „logout" (MIT) | 1 |
| `aktualisieren.svg` | Tabler Icons „refresh" (MIT) | 1 |
| `balken.svg` | Tabler Icons „chart-bar" (MIT) | 4 |
| `bergwacht.svg` | Tabler Icons „mountain" (MIT) | 31 |
| `datenbank.svg` | Tabler Icons „database" (MIT) | 10 |
| `drucken.svg` | Tabler Icons „printer" (MIT) | 3 |
| `einsatzort.svg` | Tabler Icons „map-pin-plus" (MIT) | 1 |
| `fahrzeug.svg` | Tabler Icons „ambulance" (MIT) | 20 |
| `filter.svg` | Tabler Icons „filter" (MIT) | 12 |
| `geraet-entkoppeln.svg` | Tabler Icons „link-off" (MIT) | 1 |
| `gruppe.svg` | Tabler Icons „users" (MIT) | 21 |
| `haken.svg` | Tabler Icons „check" (MIT) | 41 |
| `haus.svg` | Tabler Icons „home" (MIT) | 4 |
| `herunterladen.svg` | Tabler Icons „download" (MIT) | 7 |
| `hilfe.svg` | Tabler Icons „help-circle" (MIT) | 23 |
| `hinweis.svg` | Tabler Icons „info-circle" (MIT) | 38 |
| `hochladen.svg` | Tabler Icons „upload" (MIT) | 1 |
| `hubschrauber.svg` | Tabler Icons „helicopter" (MIT) | 23 |
| `kalender.svg` | Tabler Icons „calendar" (MIT) | 4 |
| `karte-breit.svg` | Tabler Icons „arrows-horizontal" (MIT) | 1 |
| `karte-gross.svg` | Tabler Icons „arrows-vertical" (MIT) | 1 |
| `karte.svg` | Tabler Icons „map-2" (MIT) | 19 |
| `klinik.svg` | Tabler Icons „building-hospital" (MIT) | 3 |
| `kolben.svg` | Tabler Icons „flask" (MIT) | 2 |
| `korb.svg` | Tabler Icons „trash" (MIT) | 23 |
| `luftlinie.svg` | — | 0 |
| `lupe.svg` | Tabler Icons „search" (MIT) | 13 |
| `mail.svg` | Tabler Icons „mail" (MIT) | 15 |
| `menu.svg` | Tabler Icons „menu-2" (MIT) | 1 |
| `mond.svg` | Tabler Icons „moon" (MIT) | 1 |
| `ohne-zuordnung.svg` | Tabler Icons „circle-dashed" (MIT) | 2 |
| `ordner-plus.svg` | Tabler Icons „folder-plus" (MIT) | 1 |
| `pfeil-hoch.svg` | Tabler Icons „arrow-up" (MIT) | 6 |
| `plus.svg` | Tabler Icons „plus" (MIT) | 26 |
| `position.svg` | Tabler Icons „current-location" (MIT) | 5 |
| `profil.svg` | Tabler Icons „user" (MIT) | 18 |
| `protokoll.svg` | Tabler Icons „list" (MIT) | 24 |
| `punkte.svg` | Tabler Icons „dots" (MIT) | 66 |
| `reanimation.svg` | Tabler Icons „activity" (MIT) | 0 |
| `rechtstexte.svg` | Tabler Icons „file-text" (MIT) | 2 |
| `schliessen.svg` | Tabler Icons „x" (MIT) | 16 |
| `schloss-offen.svg` | Tabler Icons „lock-open" (MIT) | 5 |
| `schloss.svg` | Tabler Icons „lock" (MIT) | 21 |
| `server.svg` | Tabler Icons „server" (MIT) | 11 |
| `sicherung.svg` | Tabler Icons „archive" (MIT) | 25 |
| `sonne.svg` | Tabler Icons „sun" (MIT) | 2 |
| `sonstiges.svg` | Tabler Icons „dots-circle-horizontal" (MIT) | 78 |
| `sortieren.svg` | Tabler Icons „arrows-sort" (MIT) | 4 |
| `standort.svg` | Tabler Icons „map-pin" (MIT) | 25 |
| `status.svg` | Tabler Icons „activity" (MIT) | 53 |
| `stern.svg` | Tabler Icons „star" (MIT) | 7 |
| `stift.svg` | Tabler Icons „pencil" (MIT) | 9 |
| `tausch.svg` | Tabler Icons „arrows-exchange" (MIT) | 16 |
| `uhr.svg` | Tabler Icons „device-watch" (MIT) | 281 |
| `uhrzeit.svg` | Tabler Icons „clock" (MIT) | 4 |
| `veranstaltung.svg` | Tabler Icons „ticket" (MIT) | 9 |
| `vollbild.svg` | Tabler Icons „maximize" (MIT) | 1 |
| `warnung.svg` | Tabler Icons „alert-triangle" (MIT) | 31 |
| `werkzeug.svg` | Tabler Icons „tool" (MIT) | 0 |
| `wiederherstellen.svg` | Tabler Icons „restore" (MIT) | 4 |
| `winkel.svg` | Tabler Icons „chevron-down" (MIT) | 18 |
| `zahnrad.svg` | Tabler Icons „settings" (MIT) | 3 |
| `ziel-fern.svg` | Tabler Icons „cloud-upload" (MIT) | 0 |
| `zurueck.svg` | Tabler Icons „arrow-left" (MIT) | 36 |

64 Dateien in `server/assets/images/symbole/`, dazu `LICENSE-tabler-icons.txt` und `LIESMICH.md`.
**Nirgends genannt:** `luftlinie`, `reanimation`, `werkzeug`, `ziel-fern`.

## 9. Bausteine

Alle in `server/ui.php`, soweit nichts anderes dabeisteht. **Der Vorrat ist die Antwort auf die Freigaberegel:** Wer
eine Seite baut, sucht hier, statt etwas Neues zu erfinden.

### 9.0 Wenn du X willst, nimm Y

Steht dein Fall nicht in der Tabelle, ist das der Moment für eine Rückfrage.

| Ich will … | nimm | nicht |
|---|---|---|
| einen Inhaltsblock mit Überschrift | `ui_karte_start()` / `ui_karte_ende()` | ein `<div>` mit eigener Klasse |
| einen Block, der zugeklappt anfängt | `ui_karte_start(['zu' => true, 'stand' => '…'])` | `<details>` von Hand |
| eine Liste von Einträgen | je Eintrag `ui_zeile()` in einer Karte | eine `<table>` |
| eine Liste **mit Handlungen** je Eintrag | `ui_zeile(['aktionen' => ui_zeilenaktionen([…])])` | Knöpfe direkt in die Zeile |
| Zahlen nebeneinander vergleichen | die drei Einsatztabellen (`.tabelle`) | eine neue Tabelle |
| Handlungen **der ganzen Seite** | `ui_aktionen()` neben dem Titel | eine Knopfreihe unter dem Titel |
| die **eine** Hauptaktion der Seite; sonst eine Handlung, die weiterbringt | `ui_knopf(['art' => 'haupt'])`; `'primaer'` (9.4) | zwei Hauptaktionen |
| eine Handlung, die löscht | `ui_knopf(['art' => 'gefahr'])`, im Blatt `blatt-gefahr` | roten Text |
| eine Rückfrage in **einem Satz** | `data-confirm="…"` (`assets/confirm.js`) | ein eigener Dialog |
| eine Rückfrage, die **zwei oder drei kurze Absätze** braucht | `edConfirm([absatz, …], ok, ton, titel)` — jeder Absatz als Text | mehrere Rückfragen hintereinander; ein Absatz Fließtext |
| eine Rückfrage mit **Aufstellung** | eine eigene Seite mit Karte und Zeilen | einen Dialog mit viel Text |
| der NutzerIn etwas sagen | `ui_meldung()` / `ui_meldung_markup($ton, …)` | ein `<p>` in Rot |
| einen Zustand an einer Zeile zeigen | `ui_plakette($text, ['ton' => …])` | ein farbiges Wort |
| eine Zahl groß zeigen | `ui_kennzahl()` | eine Überschrift mit Zahl |
| ein Eingabefeld mit Beschriftung | `ui_feld()` | `<label>Text <input></label>` |
| ein Ja/Nein | `ui_schalter()` | ein Kästchen |
| eine aus **wenigen kurzen** Möglichkeiten | `ui_segment()` | ein `<select>` |
| eine aus mehreren **mit Erklärung** | `ui_wahlliste()` | Radios von Hand |
| eine Adresse mit Koordinaten | `ui_ortsfeld()` | ein Textfeld |
| **Vorschläge zu einem Textfeld** | `EdVorschlaege.init()` (9.28) | eine `<datalist>` — der Browser zeichnet sie über dem Feld, mobil oft gar nicht |
| einen Seitenkopf mit Rückweg | `ui_titelzeile()` | ein `<h1>` |
| „gibt es nicht" / „kein Zugriff" | `ui_abbruch($code, $text)` | `exit('… nicht gefunden.')` |
| ein Zeichen | `ui_symbol('name')` / `edSymbol('name')` | ein Emoji, ein Unicode-Zeichen, ein Inline-Pfad |
| die Art eines Diensttags zeigen | `ui_artzeichen($kind)` | ein Wort oder ein Emoji |
| einen Hinweis unter einem Feld | `<p class="feld-klein">` | `<small>` |
| einen Hinweis vor einem Feld | `<p class="feld-hinweis">` | dasselbe wie oben |
| einen Zusatz **in** einer Beschriftung | `<span class="feld-klein-inline">` | Klammern im Beschriftungstext |
| einen Satz oben auf der Seite | `ui_titelzeile(['unter' => …])` oder `<p class="seiten-erklaerung">` — **höchstens einen Satz** (Kapitel 6, Erklärtext) | zwei Absätze Vorrede |
| erklären, **wie** etwas funktioniert | ein Absatz im Handbuch am Kapitelende; in der Karte ein Satz **ohne** Verweis, das „?" der Kopfleiste öffnet das Kapitel (Kapitel 6, Erklärtext) | eine Karte „Was hier gilt", mehrere Absätze in der Karte, „Handbuch: …" |
| einen Knopf am Ende eines Formulars | `ui_knopf()` in `<div class="listen-form-fuss">` | einen blanken `<button>` |
| einen **Wert zum Abschreiben oder Kopieren** (Kennung, Schlüssel, Prüfsumme, Adresse) | `ui_codeblock_lang()` — beide Stufen und wann welche: 9.18 | ein `<code>` im Fließtext |
| eine **Liste von Einmalcodes** zeigen oder einen **Code eintippen** lassen | `.codeblock-liste` im Codeblock, `ui_feld([… 'klasse' => 'feld-code'])`: 9.38 | eine Tabelle, ein Feld in Normalschrift |
| eine Seite, die **gedruckt** wird (genau eine A4-Seite) | `.blatt-druck`: 9.39 | das Gerüst mit `@media print` |
| eine **Füllung gegen eine Grenze** zeigen | `.speicher-balken` mit seinen drei Schwellen (9.19) | ein `<progress>` oder ein eigener Balken |
| eine **Zahl an einem Menüpunkt** („hier ist etwas zu tun") | `ui_zaehler()` — drei Töne wie die Ampel (9.25) | eine Zahl in Klammern hinter dem Text |
| mehrere Karten **nebeneinander** | einen der Wege aus 9.26 | ein eigenes Raster je Seite |
| **Sprungmarken** von Karte zu Karte | die Unterpunkte der Einstellungsleiste; sie entstehen von selbst aus den Karten mit `id` (9.25) | ein Inhaltsverzeichnis von Hand |
| ein **Inhaltsverzeichnis am Seitenkopf**, wo es keine Leiste gibt (Handy) | `ui_kennzahl(['href' => '#k-…'])` in `.kennzahl-raster-3` (9.10) | Pillen, Knöpfe oder eine eigene Liste |
| in eine **lange Liste** hineinspringen | `ui_sprungliste()` — ab sechs Einträgen, und nur wo die Einträge ein Zeichen tragen (9.31) | dieselben Namen ein zweites Mal aufzählen |
| eine **lange Liste durchsuchen** | `ui_kartenfilter()` — ab sechs Einträgen, filtert im Browser (9.32) | ein zweites `.suchfeld` (das ist 48 px hoch und gehört der Seitensuche) |
| an das **Ende eines langen Abschnitts** einen Rückweg | `ui_nach_oben()` (9.33) | einen gedämpften Textverweis ohne `.knopf` |
| einen **Streifen über dem Inhalt**, der auf jeder Seite gilt (Umgebung, Ankündigung, Demo, Datenschutz) | `ui_hinweise()` — die eine Reihe mit fester Reihenfolge (9.36) | einen weiteren Streifen unter der Kopfleiste oder einen eigenen Aufruf in der Seite |
| zwischen **gleichrangigen Sichten einer Seite** wechseln | `ui_reiter()` — serverseitig, jeder Reiter ein Verweis (9.37) | ein Segment mit sieben Wörtern oder eine zweite Reihe Filterpillen |
| **Angaben zu einem Listeneintrag**, die nicht in den Satz passen | `ui_zeile(['daten' => [[Schlüssel, Wert], …]])` — die Zeile klappt auf (9.2) | ein Blatt mit „⋯“ oder eine zweite Zeile darunter |
| **Suche, Filter und Seitenwahl** einer langen Liste | `ui_listenkopf()` und `ui_listenfuss()` (9.18a) | dasselbe Markup ein zweites Mal von Hand |
| den **Zeitraum einer Auswertung** wählen — feste Fenster und Von/Bis | `ui_zeitraumwahl()` (9.18b) | Datumsfelder und Pillen von Hand, oder ein Auswahlfeld mit Monaten |
| eine **Reihe über die Zeit** oder **Anteile** zeigen | `ui_diagramm_saeulen()`, `ui_diagramm_balken()` (9.40) — die Tabelle bleibt daneben | eine Diagrammbibliothek, ein Kreis, zwei Achsen |
| sagen, dass der Browser **noch holt oder öffnet** | `ui_ladeplatz()` (9.41), gesteuert über `EdHtml.ladeplatz()` | eine leere Fläche, ein eigener Kreisel, ein Ladetext ohne Ring |

<!-- ERZEUGT von tools/erzeugen/design.py — nicht von Hand ändern. -->

| Baustein | Klasse | Regel im Stylesheet | `ui.php` |
|---|---|---|--:|
| `ui_seite_start()` | — | Hüllenfunktion, kein eigenes Element | 53 |
| `ui_seite_ende()` | — | Hüllenfunktion, kein eigenes Element | 182 |
| `ui_favicon()` | — | Hüllenfunktion, kein eigenes Element | 249 |
| `ui_symbol()` | `.symbol` | ja (+14 Unterklassen) | 311 |
| `ui_logo_masse()` | `.logo-masse` | **keine** | 505 |
| `ui_kopf()` | `.kopf` | ja (+30 Unterklassen) | 601 |
| `ui_geruest_start()` | `.inhalt` | ja | 712 |
| `ui_leiste_ende()` | `.leiste` | ja (+28 Unterklassen) | 810 |
| `ui_geruest_ende()` | `.inhalt` | ja | 835 |
| `ui_leiste_diensttage()` | `.leiste-liste` | ja | 886 |
| `ui_zaehler()` | `.zaehler` | ja (+2 Unterklassen) | 1129 |
| `ui_leiste_einstellungen()` | `.leiste-liste` | ja | 1288 |
| `ui_einstellungen_uebersicht()` | `.uebersicht-raster` | ja | 1364 |
| `ui_fuss_seite()` | `.fuss-seite` | ja | 1439 |
| `ui_hinweise()` | `.hinweise` | ja | 1487 |
| `ui_umgebung_hinweis()` | `.hinweis-umgebung` | ja | 1515 |
| `ui_ankuendigung()` | `.meldung-ankuendigung` | ja | 1550 |
| `ui_demo_hinweis()` | `.demo-hinweis` | ja | 1603 |
| `ui_datenschutz_hinweis()` | `.datenschutz-hinweis` | **keine** | 1656 |
| `ui_meldung_markup()` | `.meldung` | ja (+19 Unterklassen) | 1721 |
| `ui_knopf()` | `.knopf` | ja (+19 Unterklassen) | 1766 |
| `ui_codeblock_lang()` | `.codeblock-lang` | ja | 1818 |
| `ui_plakette()` | `.plakette` | ja (+6 Unterklassen) | 1852 |
| `ui_ladeplatz()` | `.ladeplatz` | ja (+3 Unterklassen) | 1883 |
| `ui_karte_start()` | `.karte` | ja (+44 Unterklassen) | 1929 |
| `ui_karte_ende()` | `.karte` | ja (+44 Unterklassen) | 2024 |
| `ui_nach_oben()` | `.nach-oben` | ja | 2059 |
| `ui_sprungliste()` | `.sprungliste` | ja | 2101 |
| `ui_kartenfilter()` | `.kartenfilter` | ja (+4 Unterklassen) | 2149 |
| `ui_zeile()` | `.zeile` | ja (+40 Unterklassen) | 2211 |
| `ui_zeile_mehr()` | `.zeile-mehr` | ja | 2266 |
| `ui_reiter()` | `.reiter` | ja (+18 Unterklassen) | 2323 |
| `ui_listenkopf()` | `.listenkopf` | ja | 2427 |
| `ui_listenfuss()` | `.listenfuss` | ja | 2539 |
| `ui_zeitraumwahl()` | `.zeitraumwahl` | ja (+5 Unterklassen) | 2598 |
| `ui_diagramm_skala()` | `.diagramm-skala` | **keine** | 2645 |
| `ui_diagramm_saeulen()` | `.diagramm-saeulen` | ja | 2679 |
| `ui_diagramm_balken()` | `.diagramm-balken` | ja | 2751 |
| `ui_titelzeile()` | `.titelzeile` | ja (+7 Unterklassen) | 2775 |
| `ui_aktionen()` | `.aktionen` | ja (+2 Unterklassen) | 2817 |
| `ui_datum_eingabe()` | `.datum-eingabe` | **keine** | 2904 |
| `ui_feld()` | `.feld` | ja (+31 Unterklassen) | 2927 |
| `ui_schalter()` | `.schalter` | ja (+27 Unterklassen) | 2998 |
| `ui_segment_markup()` | `.segment` | ja (+23 Unterklassen) | 3042 |
| `ui_wahlliste()` | `.wahlliste` | ja | 3111 |
| `ui_zeilenaktionen()` | `.zeile-aktionen` | ja | 3155 |
| `ui_speichern_leiste()` | `.speichern` | ja (+4 Unterklassen) | 3254 |
| `ui_kennzahl()` | `.kennzahl` | ja (+20 Unterklassen) | 3326 |
| `ui_abbruch()` | `.rahmen` | ja (+3 Unterklassen) | 3367 |
| `ui_csrf_bootstrap()` | `.csrf-bootstrap` | **keine** | 3459 |
| `ui_geocoder_bootstrap()` | `.geocoder-bootstrap` | **keine** | 3497 |
| `ui_geocoder_hinweis()` | `.geocoder-hinweis` | **keine** | 3528 |
| `ui_ortsfeld()` | `.ortsfeld-zeile` | ja | 3557 |
| `ui_tabellen_bootstrap()` | `.tabellen-bootstrap` | **keine** | 3699 |
| `ui_krypto_bootstrap()` | — | Hüllenfunktion, kein eigenes Element | 3780 |

55 Funktionen mit Markup in `server/ui.php`, davon 4 Hüllenfunktionen ohne eigenes Element.
**Ohne Regel im Stylesheet:** `ui_logo_masse()`, `ui_datenschutz_hinweis()`, `ui_diagramm_skala()`, `ui_datum_eingabe()`, `ui_csrf_bootstrap()`, `ui_geocoder_bootstrap()`, `ui_geocoder_hinweis()`, `ui_tabellen_bootstrap()` — jede davon ist zu prüfen: entweder ein Behälter, der zu Recht keine Gestaltung braucht, oder eine Lücke.

### 9.1 Karte — der Inhaltsblock

`ui_karte_start()` … `ui_karte_ende()`. Titel in Bricolage, optional eine Zahl (gedämpft) und eine Plakette, genau
**eine** Kopfaktion rechts. Was mehr braucht, bekommt ein Aktionsmenü (9.12).

- **Klappbar** (`'zu' => true`): ein `<details>` mit Winkel links, rechts **Stand** (`'stand'`, ersetzt den Inhalt)
  und **Plakette** (sagt den Zustand), die beim Umbruch zusammenbleiben. Eine Kopfaktion trägt sie nicht, im
  `<summary>` wäre das ein Knopf im Knopf. Steht der Anker der Adresse in ihr, klappt `assets/klappkarte.js` sie auf.
- **Schloss am Titel** (`'geschuetzt' => true`) für eine Karte, deren Inhalt vollständig Ende-zu-Ende-verschlüsselt
  ist, ohne dass ein einzelnes Feld das Zeichen tragen kann (Karte „Notizen", deren Beschriftung ausgeblendet ist). Es
  steht im `<h2>`, rechts vom Wort.
- **Bereichskarte** (`'klasse' => 'karte-bereich', 'symbol' => …`): Kopf auf Rauch, rundes Bereichszeichen in
  `--aktion`, Titel und Zahl als Gruppe mittig. Nur offen, ohne Aktion und Plakette; einziger Verwender ist die
  Einstellungs-Übersicht (9.27).

### 9.2 Zeile — der Listeneintrag

`ui_zeile()`: Text links (fett plus Kleinzeile), Plaketten, Aktionen rechts.

```html
<div class="zeile">
  <div class="zeile-vorn">…</div>        <!-- Auswahlkästchen, optional -->
  <div class="zeile-text">
    <span class="zeile-haupt">Alpenfalke 2</span>
    <span class="zeile-klein">Luftrettungsstation Hochkreuth · 4 Einsätze</span>
  </div>
  <div class="zeile-plaketten">…</div>
  <div class="zeile-aktionen">…</div>
</div>
```

- **`vorn` wählt die Zeile aus, `aktionen` handelt an ihr.** Wo es nichts auszuwählen gibt, steht ein abgeschaltetes
  Kästchen; ein fehlendes ließe die Zeile verrutschen.
- **`'klasse' => 'zeile-umbruch'`** für mehrere Plaketten oder Plakette und Knopf: nebeneinander statt gestapelt,
  unter 720 px steht der Satz darüber.
- **`attr`** hängt fertige Attribute an. **`.zeile-hervor`** (Rauch plus Strich links in `--auswahl-linie`) hebt
  hervor, *worauf gerade gezeigt wird*; für einen Zustand ist die Plakette da.
- **`'aktionsspalte' => true`** hält die leere Aktionsspalte, damit alle Plaketten einer Liste auf einer Kante enden.
- **Aufklappbar** (`'daten' => [[Schlüssel, Wert], …]`): ein `<details class="zeile-mehr">`, dessen `<summary>` die
  Zeile ist; darunter die Angaben als `<dl class="zeile-daten">`. Aufklappen ist Lesen, keine Handlung, und gehört
  deshalb nicht ins „⋯". Die Gegenregel `.zeile-mehr > summary.zeile` ist Pflicht: Das `<summary>` ist immer erstes
  Kind, und ohne sie wäre die Zeile 13 px niedriger als feste.

### 9.3 Zeilenaktionen — dieselben Handlungen, zwei Formen

`ui_zeilenaktionen()`: am Schreibtisch Knöpfe nebeneinander, unter 720 px **ein** „⋯", das ein Blatt von unten öffnet.

- **Zwei Vokabeln, nicht austauschbar:** Die Knopfreihe kennt `knopf-gefahr`, das Blatt `blatt-gefahr`; `.blatt-zeile`
  setzt seine Schriftfarbe selbst und gewönne.
- **Formulare stehen nur einmal im Markup**, versteckt; beide Knöpfe zeigen über `form="…"` darauf. Zweimal ausgegeben
  wäre es eine Handlung an zwei Stellen.

### 9.4 Knopf

**Sechs Arten nach Bedeutung, nicht nach Aussehen** (`ui_knopf()`):

| Art | Aussehen | wofür |
|---|---|---|
| `haupt` | Philipp-Orange, Schrift Asphalt | die **eine** Hauptaktion der Seite, höchstens einmal: Tagesübersicht „Einsatz nachtragen", Einsatz „Bearbeiten", Einsatzformular „Speichern", Diensttag anlegen, Anmelden, Konto anlegen |
| `primaer` | Dunkelblau, Schrift Schnee | eine Handlung, die die Seite weiterbringt |
| `neutral` | Umriss `--linie-stark`, Schrift Dunkelblau | alles Übrige |
| `gefahr` | Umriss rot 600, Schrift rot 700 | Löschen |
| `leise` | nur Schrift `--gedaempft` | Abbrechen, Nebenwege |
| `symbol` | quadratisch, nur ein Zeichen | braucht `titel` fürs Vorlesen |

Die Höhe folgt der Eingabeart (Kapitel 6), nie dem Ort.

### 9.5 Meldung

`ui_meldung()` / `ui_meldung_markup()`, im Browser `EdHtml.meldung()`. **Fünf Töne, und die Liste ist geschlossen**;
ein unbekannter Ton wirft.

| Ton | Farben | Symbol | `role` | wofür |
|---|---|---|---|---|
| `info` | `--info-*` | Hinweis | `status` | Auskunft |
| `ok` | `--erfolg-*` | Haken | `status` | Vollzug |
| `warn` | `--warnung-*` | Warnung | `status` | Vorsicht |
| `fehler` | `--fehler-*` | Warnung | `alert` | etwas ist schiefgegangen |
| `schutz` | `--fehler-*` | Schloss | `status` | schutzbedürftige Daten, dauerhaft |

`schutz` ist für den einen Fall da, in dem eine Meldung dauerhaft steht und trotzdem die Farbe des Ernstfalls braucht;
`role="status"`, damit sie einen Vorleser nicht bei jedem Aufruf unterbricht. Der Text hat eine Mindestbreite, unter
der die Aktion (`.meldung-aktion`) umbricht.

### 9.6 Plakette

`ui_plakette()`, im Browser `EdHtml.plakette()`: ein Zustand an einer Zeile oder in einem Kartenkopf. **Genau fünf
Töne.** Ein sechster Wert ergäbe eine Klasse ohne Regel, also bloßen Text; `vollstaendigkeit` hält jeden übergebenen
Ton gegen das Stylesheet.

| Ton | heißt | Beispiele |
|---|---|---|
| `neutral` | eine Zahl ohne Wertung, nicht eingerichtet | „0", „aus" |
| `gruen` | ein **Zustand** ist in Ordnung | aktuell, freigegeben, aktiv, läuft, erledigt, an |
| `blau` | eine **Eigenschaft** | Sekundär, verschlüsselt, Fassung, „N Einträge" |
| `orange` | braucht Aufmerksamkeit, arbeitet aber | Winde, Bergwacht, überfällig |
| `rot` | arbeitet nicht | Fehleinsatz, kein Ende, nie gesichert, leer |

- **Dasselbe Wort trägt auf jeder Seite denselben Ton.**
- **Orange und Rot tragen das Warnzeichen von selbst.** `'schlicht' => true` lässt es dort weg, wo die Farbe nicht
  warnt: Merkmale eines Einsatzes, der Umfang eines Vorgangs in Vorschau oder Statistik, „neu", die Art eines
  Diensttags, der sich nicht zusammenführen lässt.
- **Kein Häkchen und kein Bedienelement:** Ihr Vorhandensein ist das Häkchen; wer eine anklickbare braucht, nimmt
  einen Knopf.
- **Plakette und Schloss gelten nebeneinander:** Die Plakette sagt „hier stehen verschlüsselte Angaben", das Schloss
  „diese hier". In der Einsatzansicht steht das Schloss vor dem Wort in eigener Spalte (`.lese-schloss`), im Formular
  hinter dem Wort.

### 9.7 Feld, Schalter, Segment, Wahlliste

| Baustein | wann |
|---|---|
| **`.feld`** (`ui_feld()`) | Beschriftung in Normalschrift plus Eingabe |
| **`.schalter`** (`ui_schalter()`) | **eines** an oder aus. Abhängige Felder klappen darunter auf, eingerückt mit Randstrich |
| **`.segment`** (`ui_segment()`) | **eine aus wenigen** kurzen Möglichkeiten nebeneinander. `'abwaehlbar' => true`: Ein zweiter Klick nimmt die Wahl zurück (`assets/segment.js`) |
| **`.wahlliste`** (`ui_wahlliste()`) | **eine aus mehreren** mit Erklärung daneben; eine schlichte Liste ohne Rahmen je Zeile |

Alle vier sind aus **echten** `<input>` gebaut: Tastatur, Vorlesen und Absenden kommen vom Browser.

**Das Datumsfeld ist ein Textfeld `TT.MM.JJJJ`** (`'art' => 'date'` bzw. `ui_datum_eingabe()`), weil `<input
type="date">` sein Format nach dem Browser richtet. `assets/datumsfeld.js` setzt die Punkte, füllt auf, versteht ein
eingefügtes ISO-Datum und markiert einen Tag, den es nicht gibt. Umgerechnet wird an einer Stelle: `datum_de()`,
`post_datum()` und `get_datum()` auf dem Server, `EdFormat.tag()` und `.datumLesen()` im Browser.

**Zeitfelder sind Textfelder mit `.zeitfeld`**, nie `<input type="time">`: Das zeigt bei einer 12-Stunden-Region
„01:30 PM", und in einer Notfalldokumentation ist das eine Fehlerquelle.

**Platzhalter tragen ausschließlich Phantasienamen**, erkennbar erfunden. Der Name einer echten Station läse sich als
erwartete Antwort oder als Aussage darüber, wer die Anwendung betreibt.

**Gesperrt:** `.feld-eingabe:disabled` trägt Seitenfläche, gedämpfte Schrift und `cursor:not-allowed`; eine ganze
Gruppe steht in `.feldsatz-gesperrt`.

**Zwei Sonderfälle im Stylesheet:** `<select>` trägt `contain: paint`, weil WebKit den längsten Eintrag in den
Überlauf der Seite rechnet. Für `input[type=file]` setzt eine Regel die Zeilenhöhe auf den Innenraum, weil der native
Knopf sonst oben klebt und `align-items` dort nicht wirkt.

### 9.8 Titelzeile

`ui_titelzeile()`: Rückweg, Titel, Aktionen rechts, darunter die Unterzeile. Sie steht **nach** der Hauptzeile und
nicht im Flex-Block, sonst bestimmt ihre Breite, wann die Aktionen umbrechen. Der Abstand darunter ist `--abstand-4`
(Kapitel 6).

### 9.9 Speichern-Leiste

`ui_speichern_leiste()` erscheint mit der ersten Änderung eines Formulars (`data-dirty-track`, `assets/forms.js`) und
klebt unten. Links steht, **was** geändert ist, rechts der Knopf. Sie ist eine Fläche in `--auswahl-flaeche` und der
untere Rand der Rahmenkarte.

- **Kein „Verwerfen":** Der Rückweg oben genügt; neben „Speichern" vergriffe man sich.
- **Welcher Knopf wohin:** Speichert ein Knopf **einen** Abschnitt, steht er als letztes Element darin; speichert er
  **mehrere**, erscheint die Leiste. Wo der Knopf das Ziel des Weges ist („Diensttag anlegen"), steht er in
  `.listen-form-fuss`; `data-dirty-track` bleibt für die Verlassen-Warnung.
- **Außerhalb ihres Formulars** trägt sie `data-fuer` und der Knopf `form=`.
- **Als Sammelleiste** (`kein_haken`, `form`, `zahl`) blendet eine Auswahl sie ein, und ihr Text ist deren Zahl
  („Auswahl sichern", „Auswahl als GPX").
- Ausgerichtet wird über `justify-content`, nicht über `order`: Sehen und Vorlesen behalten dieselbe Reihenfolge.

### 9.10 Kennzahl

`ui_kennzahl()`: Wert in Bricolage mit Einheit, darunter die Beschriftung. Sie öffnet die Liste, auf die sie sich
bezieht, und ist deshalb ein `<a>`. Töne: ohne, `orange`, `rot`; die aktive trägt die Auswahlfläche mit Rahmen.
`.kennzahl-raster` folgt den Schwellen; **`.kennzahl-raster-3`** steht in jeder Breite auf drei Spalten und dient mit
`href` auf Karten-Kennungen als Inhaltsverzeichnis, wo es am Handy keine Leiste gibt.

### 9.11 Dialog und Blatt

**Der Dialog ist eine Karte im Schleier, in jeder Breite.** Das Blatt (`.blatt`, 9.3 und 9.12) ist ein eigener
Baustein und nicht seine mobile Form.

- **Schließen** mit Knopf, Esc oder Klick daneben (`confirm.js`). Dialoge, die etwas Einmaliges zeigen, tragen
  `data-dialog-fest`; `data-ohne-feldfokus` lässt den Fokus auf dem ersten Knopf.
- **Der Kopf** trägt Titel und, wo nötig, eine `.unterzeile`, die sagt, worauf sich der Dialog bezieht.
- **Eine Rückfrage** passt in einen Satz (`data-confirm`) oder in zwei bis drei kurze Absätze (`edConfirm([…])`). Eine
  **Aufstellung** bekommt eine eigene Seite; die hat auch eine Adresse, die man zurückgehen kann.
- **Ein Formulardialog rollt in sich:** Kopf und Fuß fest, `.dialog-inhalt` mit `overflow-y:auto`, Höhe `100dvh` minus
  24 px.
- **`display` steht an `.dialog[open]`, nie an `.dialog`.** Sonst verliert die Browserregel, die geschlossene Dialoge
  versteckt, und alle stehen offen am Seitenende.
- Ein Dialog darf einen zweiten öffnen; der Browser trägt das.

### 9.12 Aktionsmenü der Seite

`ui_aktionen()` gehört zur **ganzen Seite** und steht neben dem Titel: mobil „⋯" mit Blatt von unten, am Schreibtisch
„Aktionen ▾" als Aufklappmenü.

- Der Anlegen-Weg steht zuerst (`'anlegen' => true`), „Löschen" unten, rot und abgesetzt (`'gefahr' => true`).
- Ist ein Eintrag ein POST, nimmt er `'form' => 'kennung'`; das Formular steht einmal versteckt auf der Seite.
- **Wer `blatt.js` anfasst:** Beim Öffnen erst `hidden=false`, die Klasse `.blatt-auf` im nächsten Frame; beim
  Schließen erst die Klasse weg, `hidden` nach der Rückfahrt. Das Skript fragt die gerechnete `transition-duration`.
  Ein hängengebliebenes Blatt wäre unsichtbar, aber klickbar.

### 9.13 Ortsfeld

`ui_ortsfeld()` erzeugt Bezeichnung, Adresssuche, Vorschlagsliste (9.28), Kartenwahl (9.29) und Koordinaten;
`assets/ortsfeld.js` belebt sie. Beide bilden ihre Kennungen aus demselben Präfix. `feld => false` baut nur das
Zubehör für ein vorhandenes Feld; **die Kennung `<praefix>addr` gehört dem Feld, in dem gesucht wird**, und steht nur
einmal.

- **Es sucht beim Tippen**, mit drei Grenzen (`assets/geocoder.js`): 400 ms Ruhe, ab drei Zeichen, höchstens eine
  offene Anfrage. Stammdaten stehen sofort da. Stehen schon Koordinaten, ruht die Suche.
- **Das ist eine Auskunft an Dritte** (`docs/Lizenzen.md` 6.2). Das Zeichen `hinweis` neben der Lupe nennt den Dienst
  im Tooltip, einmal je Seite am ersten Ortsfeld; ist die Suche aus, fehlt es.

### 9.14 Abbruchseite

`ui_abbruch(404, 'Einsatz nicht gefunden.', ['zurueck' => …])` gibt Statuscode, Kopfleiste, Meldung, Rückweg und
Fußzeile aus und beendet das Skript. Für Datensätze, die es nicht gibt, die einem anderen Konto gehören oder im
Papierkorb liegen.

### 9.15 Symbol und Artzeichen

`ui_symbol('korb')`, gedreht mit Klasse, zum Vorlesen mit drittem Parameter (`<title>`, `role="img"`); ohne ihn ist
das Zeichen `aria-hidden`. `ui_artzeichen($tag['kind'])` zeigt luft- oder bodengebunden. **Kein `<title>`, wo der Text
daneben steht:** Ein Vorleser läse das Wort doppelt, und im Bild sieht man es nicht.

### 9.16 Anti-Muster

| Anti-Muster | was passiert | richtig |
|---|---|---|
| `.meine-klasse` auf einem Kästchen | verliert gegen `input[type=checkbox]` | `input[type=checkbox].meine-klasse` |
| `knopf-gefahr` im Aktionsblatt | „Löschen" ist nicht rot | `blatt-gefahr` |
| ein Baustein auf einem `<label>` ohne `margin:0` | `label` bringt `--abstand-3` mit: ein toter Streifen | `margin:0` im Baustein |
| `inset` nach `top` in derselben Regel | setzt das `top` zurück | `inset` zuerst |
| eine Regel, die den Wert der Grundform wiederholt | schlägt mit höherer Spezifität einen anderen Baustein | löschen |
| ein `z-index` aus einem anderen Zustand | die Leiste malt über die Kopfleiste | in jedem Zustand den nötigen Wert setzen |
| `ui_speichern_leiste()` ohne `assets/forms.js` | erscheint nie, ohne Fehlermeldung | Skript in `ui_seite_ende()` |
| eine Klasse ohne Regel im Stylesheet | das Element ist ungestaltet | Vollständigkeitsprüfung lesen, nicht nur zählen |
| Spaltenbreite über `:nth-child` | rutscht beim Streichen auf die falsche Spalte | eine Klasse |
| ein Unicode-Zeichen als Symbol (✔ ● ⚠) | sieht auf jedem System anders aus | `ui_symbol()` |
| ein Token, das niemand benutzt | sieht aus wie eine Zusage | erzeugte Tabelle lesen |
| zwei primäre Knöpfe auf einer Seite | keiner ist mehr die Haupthandlung | einer `primaer`, der Rest `neutral` |
| ein Absendeknopf nackt im `<form>` | bekommt einen zufälligen Abstand | `<div class="listen-form-fuss">` |
| ein Abstand an der Seite statt am Baustein | fehlt beim nächsten Baustein | die Stufe am Baustein (Kapitel 6) |

### 9.17 Schneide-Bereich und Zeitleiste

`assets/schneiden.js` baut unter einer Segmentzeile `.schnitt-bereich`: eine Zeitleiste (`.schnitt-leiste`) mit Bahn,
schon geschnittenem Teil, gewähltem Bereich und zwei Kanten, darunter Zeitfelder. Die Karte öffnet sich auf Abruf aus
dem Aktionsmenü des Diensttags oder über `#ruheliste`.

- **Die Leiste ist HTML mit Prozentbreiten, kein SVG mit `viewBox`**; das skalierte die Beschriftung mit.
- **Sie ist Anzeige, keine Bedienung.** Geführt wird über die Zeitfelder; zwei Eingaben für dieselbe Zahl liefen
  auseinander.

### 9.18 Wertekasten, zwei Stufen

| Stufe | Klasse | wofür | Schrift |
|---|---|---|---|
| groß | `.codeblock-wert` | Werte, die jemand **abschreibt** | `--groesse-5`, 700, gesperrt |
| klein | `.codeblock-wert-lang` | Werte, die jemand **kopiert**: Cron-Zeile, Adressen, Kennungen, API-Schlüssel, Prüfsummen | `--groesse-2`, `word-break:break-all` |

Die kleine Stufe baut `ui_codeblock_lang($wert, $titel)` samt Knopf „Kopieren" (`assets/kopieren.js`). Der Knopf steht
auf `hidden`, bis das Skript ihn zeigt; ohne Berechtigung markiert er den Wert. Die Rückmeldung steht im Knopf.

### 9.18a Kopf einer langen Liste: Suche über den Filtern

`ui_listenkopf()` und `ui_listenfuss()`, serverseitig, ohne Skript bedienbar.

- `.listenkopf` ist in jeder Breite eine Spalte: oben die Suche, darunter die Filterreihe, die am Ende umbricht.
- Hat die Liste Filter, steht neben der Suche der Knopf „Filter" mit der Zahl der gesetzten; er klappt die Reihe auf
  (`assets/listenkopf.js`). Gesetzte Filter stehen als Pillen mit Kreuz unter der Suche, daneben die Trefferzahl.
- Ein Auswahlfeld in der Reihe schickt mit Skript sofort ab; ohne steht der Knopf „Filtern" da.
- Der Fuß trägt die Zählung und ab zwei Seiten die Seitenwahl.

Das Register in `tools/zaehlung/` hält die Klassen außerhalb von `ui.php` auf null. Eine bereits gerenderte Liste
dünnt der Kartenfilter aus (9.32).

### 9.18b Zeitraumwahl (`.zeitraumwahl`)

`ui_zeitraumwahl()`: links feste Fenster als Filterpillen, rechts Von und Bis als Datumsfelder mit „Anwenden". Ein
eigener Zeitraum steht als aktive Pille mit Kreuz. Mit Skript geht er ab, sobald der Fokus das Paar verlässt und beide
Felder einen gültigen Tag tragen. Die Pillen heißen wie die Spaltenköpfe.

### 9.19 Speicherbalken (`.speicher-balken`)

Wie voll ist es, und woraus besteht das? Ein Balken (8 px) mit einem Segment je Art (`.sb-konto`, `.sb-komplett`,
`.sb-db`, `.sb-dateien`), Schwellenstrich und Legende.

- Die Breite steht inline (gerechnet), die Farbe kommt aus der Klasse; dieselbe Art hat in jedem Balken dieselbe
  Farbe.
- Ohne Bezugsgröße zeigt er nur die Zusammensetzung, nicht die Füllung.
- Der Ton der Plakette kommt aus `speicher_ton()`, damit Balken und Statusseite dasselbe sagen.

### 9.20 Lesespalte im Gerüst

`ui_geruest_start(['lesespalte' => true])` begrenzt den Inhalt auf `--lesespalte` (760 px), für Seiten mit wenigen
Karten und viel Text.

### 9.21 Logo-Vorschau der Installation (`.logo-vorschau`)

Eine Kachel in Dunkelblau, so hoch wie die Kopfleiste, mit dem Logo in 34 px Höhe und einem Satz daneben. Sie zeigt
das **aufgelöste** Logo, bei „wechselnd" also das dieser Sitzung. Die Breite steht am `<img>` (`ui_logo_masse(34)`),
weil sie eine Eigenschaft der Datei ist.

### 9.22 Kopfaktion als Absendeknopf

`ui_karte_start(['aktion' => [… 'form' => 'f-sichern']])` gibt die Kopfaktion als `<button type="submit" form="…">`
aus. Nötig, wenn sie ein POST ist und der Kartenkopf schon in einem Formular steht.

### 9.23 Die Ampel: was die Plakettentöne auf einer Statusseite heißen

| Ton | heißt | Beispiel |
|---|---|---|
| **grün** | Es ist in Ordnung. | der Normalzustand |
| **orange** | Es braucht Aufmerksamkeit, **arbeitet aber**. | Wartungsmodus an, Job mit Rückstand, Backup überfällig |
| **rot** | Es **arbeitet nicht**, oder es geht etwas verloren. | Serverschlüssel fehlt, Job mit Fehler, Ablage nicht beschreibbar |
| neutral | nicht eingerichtet, oder eine Zahl ohne Wertung | kein Backup-Ziel, PHP-Fassung |

Zwischen orange und rot entscheidet nicht die Schwere, sondern die Frage „läuft es noch?". Eine Null bekommt den
neutralen Ton. Eine Statusseite bewertet, eine Statistik zählt und trägt keine Ampel.

### 9.24 Zeilenkopf in einer Kennzahlentabelle

`.tabelle th[scope="row"]` steht links, nicht mittig. Der Anteil unter einer Zahl ist `zeile-klein`.

### 9.25 Die Einstellungsleiste: drei Blöcke, Zähler, Unterpunkte

`ui_leiste_einstellungen()` und `assets/menue.js`. Ab 1024 px zeigt die Leiste nur den aktiven Block, die Bereiche
stehen in der Bereichszeile (9.37); in der Schublade stehen alle drei als Akkordeon. Der aktive Eintrag trägt nur die
Auswahlfläche, keinen Strich.

- **Block:** Winkel rechts, Überschrift `--groesse-4` in Dunkelblau, Trennlinie davor; zugeklappt zeigt er die Zahl
  seiner Einträge. Die Diensttage-Leiste hat den Winkel links und keine Trennlinie.
- **Zähler** (`ui_zaehler()`) rechts im Eintrag, nur über null, Töne wie die Ampel: rot, `.zaehler-orange`,
  `.zaehler-neutral`.
- **Unterpunkte** sind Sprungmarken zu den sichtbaren Karten der Seite und entstehen im Browser aus Karten mit einer
  `id` im Vorsatz `k-`. Die oberste sichtbare Karte ist fett markiert, auf einer zweispaltigen Seite je Spalte eine.
  Unter 950 px Fensterhöhe fallen sie in der festen Leiste weg, damit alle Einträge ohne Rollen erreichbar bleiben.
  Seiten mit Reitern tragen keine.

### 9.26 Zwei Kartenspalten — welcher Weg wann

Beide ab 1200 px.

| Klasse | wer teilt auf | wofür |
|---|---|---|
| `.form-raster` + `.form-spalte` | die Seite, im Markup | Karten mit thematischer Ordnung |
| dazu `.form-raster-links-breit` | die Seite, 3 : 2 | links eine breite Tabelle (Statistik) |
| dazu `.form-raster-einspaltig` | — | eine Spalte, wo die zweite für die Rolle leer bliebe |
| `.karten-raster` | der Browser (Mehrspaltensatz) | gleichrangige Karten ohne Ordnung, ab etwa vier |

`.form-spalte` hat keine Regel im Stylesheet und ist trotzdem Pflicht: `menue.js` liest die Klasse. In
`.karten-raster` ist jede Karte ein `inline-block`, weil WebKit eine Klappkarte im Mehrspaltensatz sonst falsch setzt.

### 9.27 Die Einstellungs-Übersicht

`.uebersicht-raster` mit einer Bereichskarte (9.1) je Block, ab 1024 px als Raster mit `auto-fit`. Die Zahl der
Spalten folgt damit aus der Rolle, ohne dass das Stylesheet sie kennt. Darin `.uebersicht-zeile`: Symbol, Text,
Zähler, Winkel.

### 9.28 Vorschlagsliste (`.vorschlaege`)

`EdVorschlaege.init({ feld, behaelter, liste, beiWahl })` in `assets/vorschlagsliste.js`: Treffer unter einem
Eingabefeld, aus mehreren Quellen, in Gruppen, mit Tastatur. Sie ersetzt jede `<datalist>`.

- **Übernommen wird auf `mousedown` mit `preventDefault()`, nie auf `click`.** Wer die Taste länger hält als der
  Blur-Aufschub, verlöre sonst die Wahl.
- **Sie schwebt** mit `z-index:35`, zwischen Speichern-Leiste (30) und Kopfleiste (40). Der Behälter braucht
  `position:relative`.
- Eine Markierung für Zeiger und Pfeiltaste: `--auswahl-flaeche`. Die Zeile ist mindestens `--knopf` hoch.
- Ob eine Gruppenzeile erscheint, entscheidet der Aufrufer über `titel`. Die freie Eingabe (`.vorschlag-neu`) ist eine
  Handlung und steht in `--text-link`.

### 9.29 Kartendialog (`.dialog-karte`)

`assets/ortswahl.js`: einen Punkt auf der Karte wählen, das Kreuz steht fest, die Karte fährt darunter. Ein Dialog für
alle Einbauorte.

- **Das Suchfeld steht im Kopf**, sonst schöbe die Trefferliste die Karte unter dem Finger weg.
- **Ein Treffer setzt das Kreuz, mehr nicht.** Erst „Übernehmen" schreibt ins Formular.
- **Gezeichnet wird nur die aufgezeichnete Spur** mit Anfang und Ende, keine Luftlinie, keine Schilder. Eingepasst
  wird sie nur bei leerem Feld und solange niemand die Karte geschoben hat.

### 9.30 Kartenzeichen (`.geo-*`)

`assets/geo.js` als Leaflet-`divIcon`, gezeichnet vom Stylesheet.

| Zeichen | Klasse | Außenmaß |
|---|---|---|
| Schild, auch mit Start **oder** Ende | `.geo-schild-kasten`, `.geo-ring-start` / `-ende` | 32 px |
| Schild mit beidem | `.geo-ring-beide` | 38 px |
| Einsatzort | `.geo-kreis` | 28 px |
| Ring ohne Schild; mit beidem | `.geo-ringpunkt`; `.geo-ringpunkt-beide` | 14 px; 20 px |
| Abfahrtort | `.geo-punkt` | 12 px |
| Richtungspfeil | `.geo-pfeil` | 20 px |

- Der Farbring **ist** der Rand; außen liegt am Schild 1 px Schnee.
- Ein Kartenzeichen ist eine Zeichnung, kein Bedienelement; was ein Popup öffnet, hat trotzdem mindestens 24 px
  Trefferfläche (WCAG 2.5.8).
- **Die Maße stehen zweimal**, als Token und als Zahl für Leaflet (`--geo-schild` / `SCHILD_PX`, `--geo-kreis` /
  `KREIS_PX`, `--geo-ringpunkt` / `RINGPUNKT_PX`). Wer eines ändert, ändert beide, sonst wandert der Anker ohne
  Fehlermeldung.
- Ein `<span>` ohne `display` ist kein Kasten: `transform`, `width` und `height` wirken nicht, und `getComputedStyle`
  verrät es nicht.
- **Die Bedienelemente der Karte** tragen `--knopf`, Kartenfläche und `--linie-stark`. Ihre Regeln haben eine Klasse
  mehr als Leaflets eigene, weil `leaflet.css` auf einer Seite später lädt.

### 9.31 Sprungliste (`.sprungliste` / `.sprungziel`)

`ui_sprungliste()`: runde Pillen über einer langen Liste, jede ein `<a>` mit Artzeichen und Namen. **Ab sechs
Einträgen** (`SD_HILFE_AB`) und nur, wo die Einträge ein Zeichen tragen; ohne wäre es eine zweite Liste. Die
angesprungene Zeile färbt sich über `.zeile:target`, ohne Skript. Kein `scroll-margin-top`: `html` trägt
`scroll-padding-top`, beides addierte sich.

### 9.32 Kartenfilter (`.kartenfilter`)

`ui_kartenfilter()`: ein Feld über einer langen Liste **in einer Karte**, filtert im Browser, ohne Zustand in der
Adresse, ab sechs Einträgen. Steht der Bestand nicht vollständig im Dokument, filtert der Server (9.18a).
`assets/kartenfilter.js` fasst nur `.zeile` an (die versteckten Formulare stehen daneben), nimmt einen Zwischentitel
mit seiner Gruppe weg, verbirgt Anlegen-Formulare und zeigt einen Leerzustand, der im Markup steht.

### 9.33 „Zum Anfang" (`.nach-oben`)

`ui_nach_oben()` am Ende jeder Karte einer langen Seite, rechtsbündig, Ziel `#inhalt`. Ein `.knopf knopf-leise` und
kein Textverweis, damit der Bilderlauf seine Höhe misst.

### 9.34 Kopfzeile einer Tagesgruppe (`.imp-daygroup`)

Überschrift über einer Gruppe von Zeilen **innerhalb** einer Tabelle (Importvorschau). Kopfschrift, Rauch, kräftige
Oberlinie; ein Zustand ist eine Plakette, die hier umbrechen darf. Der Rollbereich trägt `container-type: inline-size`
(`.imp-roll`), die Kopfzeile `width:100cqi` und klebt links; mit `width:100%` wäre sie so breit wie die Tabelle und
liefe aus dem Bild. `container-type` gehört nicht an `.tabelle-scroll`, die Klasse trägt viele Seiten.

### 9.35 Kartengröße (`.geo-gross`)

Der Zustand zwischen normal und Vollbild, nur auf der Tagesübersicht. Bis 1599 px wird die Karte höher
(`--karte-gross`), ab 1600 px breit über die volle Inhaltsbreite; das entscheidet das Stylesheet, und der Knopf trägt
beide Symbole. Gemerkt wird je Gerät (`localStorage`). Nach dem Umschalten braucht Leaflet `map.invalidateSize()`,
sonst bleibt die neue Fläche grau.

### 9.36 Streifen über dem Inhalt und Kopfleiste mit Etikett

`ui_hinweise()` gibt bis zu vier Streifen in fester Reihenfolge als erstes Kind von `main.inhalt` aus (`.hinweise`):

| Streifen | Klasse | Ton | wegklickbar |
|---|---|---|---|
| Umgebung | `.demo-hinweis.hinweis-umgebung` | Warnung | nein |
| Ankündigung | `.meldung` + `.meldung-ankuendigung` | wie die Meldung | ja, je Sitzung |
| Demo, Datenschutz | `.demo-hinweis` | Info | nein |

Eine Anlage mit Etikett trägt die Kopfleiste `.kopf-umgebung` in `--umgebung-flaeche` (orange 800), Name und aktiver
Punkt in `--umgebung-text`. Die Farbliste `UMGEBUNG_FARBEN` ist geschlossen.

### 9.37 Reiter (`.reiter`)

`ui_reiter()`: Wechsel zwischen gleichrangigen Sichten **einer** Seite. Jeder Reiter ist ein Verweis mit Parameter in
der Adresse, ohne Skript bedienbar. Verwender: Protokoll, Statistik, Rechtstexte und, als `.reiter-bereiche`, die
Bereichszeile der Einstellungen (`ui_bereichszeile()`), die ab 1024 px unter der Kopfleiste klebt.

- Open Sans 700, 48 px hoch in jeder Breite (`--bereiche`), nie umbrechend. Der aktive trägt einen Strich in
  `--auswahl-linie` und `aria-current="page"`.
- `'abgesetzt' => true` stellt die Ablage („Archiv") an den rechten Rand.
- Schmal rollt die Reihe in sich; `assets/reiter.js` holt den aktiven ins Bild und setzt einen Verlauf an den Rand.
- Nicht das Segment (wenige kurze Wörter) und nicht die Filterpillen (die stehen eine Zeile tiefer und heißen Filter).

**Rechtstexte:** unter den Reitern `.form-raster` mit Feld links und der Karte „Vorschau" rechts, deren Plakette den
Zustand sagt; `.vorschau-rollt` rollt in sich.

### 9.38 Zweitfaktor: QR-Code, Einrichtung, Codefeld, Codeliste

Die Karte im Profil und das Einrichtungstor `zweitfaktor.php` teilen ihre Teile über `zweitfaktor_teile.php`: scannen,
am Handy öffnen, abtippen.

| Teil | Darstellung |
|---|---|
| `.qr` | SVG aus `assets/qr.js`, 200 px, Module in Asphalt auf Schnee, in beiden Modi; ohne Skript verborgen |
| `.zweitfaktor-einrichtung` | QR links, Text rechts ab 720 px, sonst gestapelt |
| `.feld-code` | Eingabe in Festbreite, gesperrt wie der Codeblock |
| `.codeblock-liste` | zehn nummerierte Codes in zwei Spalten |
| `.anmeldung-schritt` | Zwischenüberschrift in der Anmeldekarte |

„Weiter" sperrt erst das Skript, bis „Ich habe die Codes gesichert." angehakt ist; im Markup gesperrt wäre das Tor
ohne Skript eine Sackgasse.

### 9.39 Druckblatt (`.blatt-druck`)

Eine Seite, die gedruckt wird: **genau eine A4-Seite**. Codeblatt, Schlüssel- und Notfallblatt. Eigene Hülle (`<body
class="blatt-seite">`), Kopf mit Marke und Druckzeit, Kacheln, Fuß. Werte stehen in nummerierten Vierergruppen
(`.blatt-druck-gruppen`), die Nummer darüber, weil die Rückfrage nach „Gruppe 11" fragt; Einmalcodes haben ein
Kästchen zum Abhaken.

- Immer hell (`--papier-*`, `.blatt-seite` setzt jede Rolle zurück); keine Flächen, weil der Browser sie nicht druckt.
  `.nur-bildschirm` nimmt Knöpfe vom Papier.
- `@page` (A4, 14/18 mm) gilt für jede gedruckte Seite; sie lässt sich nicht an eine Klasse binden.
- **Das Schlüsselblatt ist knapp:** mit drei Werten, langem Namen und Umgebungszeile bleiben 4 px. Wer eine Zeile
  hinzufügt, misst diesen Fall neu, und zwar ohne vorher `emulateMedia('screen')` zu setzen.

### 9.40 Diagramm (`.diagramm-saeulen`, `.diagramm-balken`, `.kleinvielfach`)

Aus PHP, ohne Bibliothek und ohne Skript. **Die Tabelle bleibt daneben**; sie ist die Auskunft am Fingergerät und für
alle, die das Bild nicht sehen.

- **Säulen über die Zeit** (`ui_diagramm_saeulen()`): SVG mit Positionen in Prozent und **ohne `viewBox`**, sonst
  skaliert die Beschriftung mit. Höchstens fünf Gitterlinien auf runden Werten, acht Achsenbeschriftungen, unter 480
  px vier.
- **Anteile** (`ui_diagramm_balken()`): je Zeile Beschriftung, Balken als `<rect>`, Zahl. Kein `style`-Attribut, das
  verbietet die CSP; kein Kreis.
- **Kleine Vielfache** (`.kleinvielfach`): zwei Reihen verschiedener Größe als zwei Diagramme, nie zwei Achsen in
  einem.
- **Farbe:** `--diagramm-wert` (Blau), der Höchstwert `--diagramm-hoechst` (orange 600) mit Zahl. Schrift nur in
  Asphalt und Gedämpft.

### 9.41 Ladeplatz (`.ladeplatz`) und Balken (`.balken`)

`ui_ladeplatz()`, gesteuert über `EdHtml.ladeplatz()`: sagt, dass der Browser Ortsdaten holt oder öffnet; eine leere
Karte läse sich als „keine GPS-Daten". Ring und Satz, in der Kartenfläche mittig auf einem Kästchen, sonst als Zeile.

- Vier Zustände an derselben Stelle: lädt, wartet auf das Passwort (`.ladeplatz-still`, der Ring steht), öffnet,
  Fehler (die Meldung).
- Erst nach 300 ms, damit eine schnelle Ansicht nicht flackert.
- Der Balken mit Zahl steht bei langen Läufen in der `.zustandszeile` unter dem Ladeplatz, `role="progressbar"` (Karte
  „GPS-Daten verdichten").

### 9.42 Wahlkarten (`.wahlkarten`)

Eine Seite mit zwei Wegen zeigt erst die Wahl und dann nur das Formular dazu (Import / Export): zwei Radios in
Kartenform mit Zeichen, Titel und **einem** Satz. Die Teile der Seite tragen `data-wahl-zu` und `data-wahl`;
`assets/wahlkarten.js` blendet aus, ohne Skript stehen alle da. Nicht das Segment, weil hier zu jeder Wahl ein Satz
gehört.

**Kein Baustein** ist der Koppel-Dialog: ein Formulardialog (9.11) mit nummerierter Schrittliste `.koppel-schritte`.

---

## 10. Seitentypen und das Rezept für eine neue Seite

### 10.1 Sechs Typen

| Typ | Hülle | Leiste | Beispiele |
|---|---|---|---|
| **Inhaltsseite** | `ui_geruest_start(['leiste' => 'diensttage'])` | Diensttage | Tagesübersicht, Einsatzansicht, Formular, Papierkorb, Zeitraum |
| **Einstellungsseite** | `ui_geruest_start(['leiste' => 'einstellungen'])` | Einstellungsmenü | Profil, Standorte, Geräte, Installation, Betrieb |
| **Suchseite** | `ui_geruest_start(['leiste' => 'filter'])` | Filter | Suche |
| **Öffentliche Lesespalte** | `ui_kopf(['menue' => false])` + `.rahmen rahmen-lesespalte` | keine | Impressum, Datenschutz, Abbruchseite, Einrichter, Wiederherstellung, Notzugang |
| **Anmeldehülle** | `.anmeldung-body` + `<main class="anmeldung">` | keine | Anmeldung, Passwort, Registrierung, Abmeldeseite |
| **Druckseite** | `.blatt-seite` + `.blatt-druck` (9.39) | keine | Schlüssel-, Notfall- und Codeblatt |

- **Es gibt eine Leiste.** Unter 1024 px liegt sie als Schublade über dem Inhalt, darüber steht sie fest daneben; der
  Unterschied ist nur CSS.
- **Rahmenkarte:** Inhalts-, Einstellungs- und Suchseite stehen mit ihrer Leiste in einer `.rahmenkarte` (`overflow:
  clip`; `hidden` bräche das Kleben der Leiste). Auf Startseite und Suche liegen darin Karten, hell Weiß mit
  `--schatten-karte`, dunkel Dunkelblau auf blau 900. In den Einstellungen sind Karten **Abschnitte**
  (`.rahmenkarte-abschnitte`): ohne Rand und Fläche, mit einer Linie darüber. Unter 1024 px entfällt die Rahmenkarte.
- **Ein Schatten an einer ruhenden Karte** ist die zweite Verwendung neben schwebenden Elementen (`--schatten-hoch`);
  weitere gibt es nicht.
- **Jede Seite hat eine Fußzeile:** ein dunkelblauer Streifen am Fensterboden mit Lizenz, Version, Impressum und
  Datenschutz. Ausnahmen sind der Einrichter und die Störungsseiten.

> **Wartungs-, Auslastungs- und Fehlerseite** benutzen die Lesespalte, aber nicht `ui.php`: Dessen Hülle braucht die
> Datenbank, und die ist gerade das Problem. Ihr Markup kommt aus `stoerung_seite_html()` (`wartung_lib.php`) bzw.
> `system_fehlerseite()` (`systemmeldung_lib.php`), ohne Skript und ohne Fußzeile. Wer Lesespalte oder Meldung ändert,
> ändert sie mit.

### 10.2 Rezept: eine neue Inhaltsseite

1. `ui_seite_start(['titel' => '…'])`
2. `ui_geruest_start(['aktiv' => 'start', 'leiste' => 'diensttage'])`
3. `ui_titelzeile(['titel' => '…', 'zurueck' => […]])`, kein blankes `<h1>`.
4. `ui_meldung($hinweis, $fehler)` direkt darunter.
5. Höchstens ein Satz Erklärung (Kapitel 6).
6. Inhalt in Karten; Listen als `ui_zeile()` mit `ui_zeilenaktionen()`, Formulare aus `ui_feld()` und Geschwistern.
7. Der Hauptknopf: `ui_speichern_leiste()`, wenn man an der Seite arbeitet; sonst `ui_knopf()` in `.listen-form-fuss`.
8. `ui_geruest_ende()` und `ui_seite_ende(['skripte' => [...]])`.

> **`ui_geruest_ende()` bringt `forms.js` nicht mit.** Wer eine Speichern-Leiste oder `data-dirty-track` benutzt,
> trägt es in `ui_seite_ende()` ein; sonst erscheint die Leiste nie, ohne jede Fehlermeldung.

### 10.3 Danach

Die Prüfmittel (1.3) laufen **zuletzt**, nach Code und Dokumentation.

---

## 11. Prüfmittel

| Werkzeug | beantwortet |
|---|---|
| `tools/quelltext/vollstaendigkeit.py` | Steht jeder Wert an der einen Stelle? Gibt es Klassen ohne Regel? |
| `tools/screenshots/aufnehmen.mjs` | Sieht es in allen Breiten so aus, wie es soll? Überlauf, Konsolenfehler, Knopfhöhen, Seitenregeln. |
| `tools/screenshots/kontrast.py` | Erreicht jedes Farbpaar seinen Sollwert? |
| `tools/erzeugen/design.py` | Erzeugt die Tabellen dieses Dokuments; ob sie stimmen, misst `bestand`. |
| `tools/quelltext/textprobe.py` | Sprechen Oberfläche und Dokumentation die vereinbarte Sprache? |
| `tools/stilvergleich/` | Hat sich etwas geändert, das nicht geplant war? |
| `tools/bedienprobe/probe.mjs` | Tut ein Bedienelement, was es soll, wenn man es **bedient**? |
| `tools/barrierefreiheit/` | Namen, Rollen und Verschachtelung nach WCAG |

- **Beim Stilvergleich ist das Ergebnis einer beabsichtigten Änderung keine Null, sondern eine Liste.** Jede
  Abweichung, die nicht geplant war, wird vor dem Commit geklärt.
- **Die Prüfmittel sichern die Untergrenze, nicht die Gestalt.** Dafür braucht es einen Menschen, der hinsieht.
- **Eine grüne Zahl ist erst ein Beleg, wenn sie das Gemessene benennt.** Die Knopfhöhenmessung sucht `.knopf`; ein
  Knopf ohne diese Klasse fällt ihr nicht auf.

### Die Hilfslisten der Vollständigkeitsprüfung

Ein Eintrag ohne Begründung ist ein weggedrücktes Ergebnis. Wer eine Klasse ohne Regel einführt, trägt sie im selben
Paket ein; ungenutzte Einträge meldet die Prüfung selbst.

| Liste (`tools/quelltext/`) | wofür | Vermerke |
|---|---|---|
| `vollstaendigkeit-streichliste.md` | entfallene Klassen mit ihrem Ersatz | `[bleibt]` für Skriptanker im Markup |
| `vollstaendigkeit-ausnahmen.md` | Werte außerhalb der Token | — |
| `vollstaendigkeit-ohne-regel.md` | Klassen im Markup, die keine Regel brauchen | `[bleibt]` = kein Befund · `[offen]` = bleibt Befund |
