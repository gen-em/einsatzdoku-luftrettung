# GV-13: Zuordnung der alten Technik-Abschnitte

Der alte Text steht in der Historie (`docs/Technik.md@93e8137`, 15 771 Zeilen), der neue hat rund 2 300. „Gekürzt" heißt:
Aussage und Grund sind übernommen; Fassungs-, Paket- und Messgeschichte ist gestrichen. Namen in der letzten Spalte sind
Abschnitte des neuen Textes.

| Alt | Titel | Neu | Was |
|---|---|---|---|
| 1 | Architekturüberblick | 1 Architekturüberblick | übernommen |
| 2 | Verzeichnisstruktur | 2 Verzeichnisstruktur | gekürzt: Dateibeschreibungen stehen im Kopf jeder Datei, Werkzeuge in ihrer LIESMICH |
| 2.1 | Die Arbeitsumgebung — und was ihre Motoren messen | 2.4 Werkzeuge | gestrichen: Motoren und Zahlen stehen in Pruefablauf 1 und 6, tools/motor.mjs und tools/pruefstand/motoren.md |
| 3 | Datenmodell | 3 Datenmodell | gekürzt: Spaltengeschichte weg, gefallene Tabellen weg |
| 4 | Zentrale Abläufe | 5.1 Schlüssel und Hüllen | verteilt auf 5.1, 5.2, 5.3, 5.4, 4.2, 4.3, besatzung, 6.2, 6.3, 11.1, karten, 11.3, konto-backup; Werdegang gestrichen |
| 4.1 | Die Antwortzeit als Auskunft | 12.1 Gleiche Antwort, gleiche Dauer | gekürzt |
| 4.2 | Der Mailweg — Katalog, Warteschlange, Job | 10.1 E-Mail | gekürzt: Werdegang, Zahlen des Katalogs und Probennachweise gestrichen |
| 4.3 | Was ein Gerät beim Koppeln über sich meldet — seit Web 12.9.0 gespeichert | 8.1 Was ein Gerät über sich meldet | gekürzt |
| 4.4 | Geräte je Konto | 8.2 Geräte je Konto | gekürzt; Sitzung, JSON-Kopf und Prüfsumme nach 4.1, 12.3 |
| 4.5 | Der Eingang der Endpunkte | 12.3 Eingang und Antwort der JSON-Endpunkte | gekürzt; Sitzungsende nach 4.1, Kennungen stehen in JSON-Vertrag 8 |
| 4.6 | Spurspeicherung: drei Stufen und ein Format | 7 GPS-Daten | gekürzt: SPUR1, Zeilen und Blob gestrichen (gibt es nicht mehr), Messreihen gestrichen |
| 4.7 | Hintergrundjobs: drei Auslöser, ein Katalog | 10.2 Hintergrundjobs | gekürzt: Werdegang der Tabelle, Messreihen, Nachlöse-Job nach 8.1; Katalog und Schrittnamen unverändert |
| 4.8 | GPX-Abruf je Spur und je Auswahl | 7.2 GPX | gekürzt: Umzug vom Server gestrichen |
| 4.9 | Backup-Ziele: das Backup verlässt das Haus | 9.4 Backup-Ziele | gekürzt; Serverschlüssel und Wechsel nach 5.10 |
| 4.10 | Komplett-Backup der Installation | 9.2 Komplett-Backup | gekürzt: Messreihen, Format steht in Backup-Format |
| 4.11 | Schneiden: ein Zeitbereich wandert | 7.3 Schneiden und Löschen | gekürzt: Weg bis Web 22.1 und Nachweise gestrichen |
| 4.12 | GPX herein: der Weg zurück | 7.2 GPX | gekürzt |
| 4.13 | Die Android-App verteilen | 8.3 Die Android-Apps verteilen | gekürzt; Auslieferung nach 16.10, Sperren nach 12.4 |
| 4.14 | Was im verschlüsselten Block liegt — und was nicht | 5.5 Was verschlossen ist und was nicht | übernommen, Werdegang gestrichen |
| 4.15 | Ortsfeld und Luftlinie | 11.3 Ortsfeld | gekürzt; dazu 11.4, 11.5 |
| 4.16 | Sichtbarkeit von Einsatzfeldern | 11.11 Was Speichern leert und was es behält | gekürzt |
| 4.17 | Gruppen des Einsatzformulars | 11.10 Der Feldkatalog | gekürzt |
| 4.18 | Der Anhebelauf für Altbestand | 5.6 Altbestand verschließen | gekürzt |
| 4.19 | Eine Stelle je Sache — und das Register, das es nachzählt | 11.13 Eine Stelle je Sache | gekürzt: Vorher-Spalte gestrichen |
| 4.20 | Gemeinsame Bausteine | 11.13 Eine Stelle je Sache | gekürzt auf Weg und Falle; Einzelheiten stehen in den Dateiköpfen |
| 4.21 | Demo-Konto | 4.5 Demo-Konto | gekürzt: Formatgeschichte und Messungen gestrichen |
| 4.22 | Das Ersetzfenster der Geräte | 8.5 Das Ersetzfenster | gekürzt |
| 4.23 | Bedrohungsmodell der Kopplung | 8.4 Kopplung | gekürzt: zwölf Angriffe auf die, deren Gegenmittel man beim Ändern bricht |
| 4.24 | Wartungsmodus | 10.3 Wartungsmodus | gekürzt |
| 4.25 | Betrieb: drei Seiten statt einer Wartungsseite | 10.4 Migrationen | gekürzt; Speicher unter status, Kopierknopf in Design.md 9.18 |
| 4.26 | Status und Statistik: bewerten und zählen | 10.5 Status und Statistik | gekürzt |
| 4.27 | Menü und Leiste des Einstellungsbereichs | 11.7 Menü des Einstellungsbereichs | gekürzt; Status-Teile unter status |
| 4.28 | Das Betriebsprotokoll: Schreibweg, Seite, Archiv | 10.6 Protokoll | gekürzt |
| 4.29 | Die Einstellungen rund um Konten | 4.6 Lebenszyklus eines Kontos | gekürzt |
| 4.30 | Der Lebenszyklus eines Kontos | 4.6 Lebenszyklus eines Kontos | gekürzt: Vergleich der vier alten Fassungen gestrichen |
| 4.31 | Einwilligungen | 4.8 Einwilligungen | gekürzt |
| 4.32 | Selbstlöschung und Adresswechsel | 4.3 Adresse ändern | gekürzt; Selbstlöschung unter 4.6 |
| 4.33 | Mengengrenze je Konto | 4.9 Mengengrenze | gekürzt; Löschen unter 4.6 |
| 4.34 | Die Selbstregistrierung | 4.7 Registrierung | gekürzt |
| 4.35 | Handbücher und „Was ist NAdoku" als Seiten | 11.8 Handbücher als Seiten | gekürzt |
| 4.36 | Einstiege nach der Anmeldung | 4.10 Einstiege nach der Anmeldung | gekürzt |
| 4.37 | Die Berechtigungsmatrix | 4.11 Wer darf was | Matrix wörtlich, Text gekürzt |
| 4.38 | Der Zweitfaktor | 4.12 Zweitfaktor | gekürzt; Rückweg unter 4.13 |
| 4.39 | Der Health-Endpunkt | 10.7 Health-Endpunkt | gekürzt |
| 4.40 | Das Schlüsselpaar des Kontos und die Gerätehülle | 5.7 Schlüsselpaar des Kontos | gekürzt; dazu 5.8, 7.4; Einmalwerkzeug und Aufräumauslieferung gestrichen (abgeschlossen) |
| 4.41 | Farben aus dem Branding-Repo und der Dark Mode | 11.9 Farben und Dark Mode | gekürzt |
| 4.42 | Bindung und Herkunft — das neue Format | 5.9 Bindung und Herkunft | gekürzt; Anhebelauf, Übernahme und Stichtag gestrichen (entfallen) |
| 5 | Uhr-App | 14 Uhr-App (Garmin) | gekürzt: je Datei die Aufgabe, Fassungsgeschichte gestrichen |
| 5.1 | Tastenbelegung je Geräteprofil | 14.1 Tasten und Gesten | gekürzt |
| 5.2 | Pausenzustand der Reanimation | 14.2 Reanimation | gekürzt |
| 5.3 | Geräteprofile im Jungle | 14.4 Geräteprofile | gekürzt |
| 5.4 | Was die Uhr mit einer Absage anfängt | 14.3 Senden und Absagen | gekürzt |
| 5.5 | Neue Zielgeräte prüfen — `tools/uhr-pruefstand/eingabe-probe` | 14.4 Geräteprofile | gekürzt |
| 5.6 | Uhr-App ohne Arbeitsplatz prüfen — `tools/uhr-pruefstand` | 14.5 Bauen und prüfen ohne Arbeitsplatz | gekürzt |
| 6 | Android-Apps | 15 Android-Apps | gekürzt |
| 6.1 | Zwei Module, ein Quelltext | 15 Android-Apps | gekürzt |
| 6.2 | Der Weg zwischen Uhr und Handy | 15.1 Zwischen Uhr und Handy | gekürzt |
| 6.3 | Ortungswächter und Nachsenden | 15.2 Ortung | gekürzt |
| 6.4 | Dienstende und Nachsenden | 15.3 Senden und Nachsenden | gekürzt |
| 6.5 | Der Uhr-Spiegel | 15.3 Senden und Nachsenden | gekürzt |
| 6.6 | Was die App an den Server schickt | 15.3 Senden und Nachsenden | gekürzt |
| 6.7 | Prüfen ohne Gerät | 15.4 Prüfen ohne Gerät | gekürzt |
| 7 | Plattformprofil | 13 Plattform und Name der Installation | gekürzt |
| 7.1 | Eine Funktion, zwei Leser | 13 Plattform und Name der Installation | gekürzt |
| 7.2 | Die Prüfpunkte | 13 Plattform und Name der Installation | gekürzt |
| 7.3 | Der Rückfall nennt seine Lage, er rät sie nicht | 13.1 Sitzungsablage | gekürzt |
| 7.4 | Warum die Untergrenze bei PHP 8.2 liegt | 13 Plattform und Name der Installation | gekürzt |
| 7.5 | Die Weiche in `install.php` — und ihre Grenze | 13 Plattform und Name der Installation | gekürzt |
| 7.6 | Schreibrechte werden mit einer Probedatei geprüft | 13 Plattform und Name der Installation | gekürzt |
| 7.7 | Die zwei Kontingente und ihre Warnung | 13 Plattform und Name der Installation | gekürzt |
| 8 | Sicherheitskopfzeilen, CSP und die Client-Adresse | 12.5 Kopfzeilen und CSP | gekürzt |
| 8.1 | Eine Stelle schreibt sie: `kopfzeilen_lib.php` | 12.5 Kopfzeilen und CSP | gekürzt; Sitzungsstart unter 4.1 |
| 8.2 | Die Richtlinie | 12.5 Kopfzeilen und CSP | gekürzt |
| 8.3 | Zwei Stufen: Report-Only, dann scharf | 12.5 Kopfzeilen und CSP | gekürzt |
| 8.4 | HSTS ist eine Einstellung — und `.htaccess` hat die Zeile verloren | 12.5 Kopfzeilen und CSP | gekürzt |
| 8.5 | Die Client-Adresse: `netz_lib.php` | 12.5 Kopfzeilen und CSP | gekürzt |
| 8.6 | CSRF als Kopfzeile | 4.4 Formular-Token | gekürzt |
| 8.7 | Nachweis: `tools/proben/csp-browser/` | 12.5 Kopfzeilen und CSP | gestrichen: steht in tools/quelltext/LIESMICH.md |
| 9 | Der Name dieser Installation | 13.2 Name und Adressen | gekürzt |
| 9.1 | Zwei Werte, zwei Gebrauchslagen | 13.2 Name und Adressen | gekürzt |
| 9.2 | Die Datei lädt nichts — und das ist der Kniff | 13.2 Name und Adressen | gekürzt |
| 9.3 | Die Wartungsseite bekommt den Namen aus dem Schalter | 13.2 Name und Adressen | gekürzt |
| 9.4 | Der Name wird geprüft, weil er in einen Mailbetreff geht | 13.2 Name und Adressen | gekürzt |
| 9.5 | Zwei Stellen bleiben ausdrücklich fest | 13.2 Name und Adressen | gekürzt |
| 9.6 | Zwei Adressen der Installation | 13.2 Name und Adressen | gekürzt |
| 9.7 | `app_url()` — eine Basisadresse statt sieben Verkettungen | 13.2 Name und Adressen | gekürzt |
| 9.8 | Was von „Gen-EM" im Quelltext bleibt | 13.2 Name und Adressen | gekürzt |
| 10 | Der Ratenschutz — Leiter, Schwellen, Verlangsamung, Mengenbremse, Sicherheitsseite | 12.6 Ratenschutz | gekürzt |
| 10.1 | Die Leiter | 12.6 Ratenschutz | gekürzt: Werte stehen in RATE_GRENZEN |
| 10.2 | Zwei Schwellen, zwei Töpfe | 12.6 Ratenschutz | gekürzt |
| 10.3 | Die Verlangsamung — und wo sie ansetzt | 12.6 Ratenschutz | gekürzt |
| 10.4 | Zwei Fehler, die ohne Meldung durchgegangen wären | 12.6 Ratenschutz | gekürzt |
| 10.5 | Der Weg zurück | 12.6 Ratenschutz | gekürzt |
| 10.6 | Das Fenster zwischen Deploy und `update.php` | 12.6 Ratenschutz | gekürzt |
| 10.7 | Die Mengenbremse von `ingest.php` | 12.7 Mengenbremse der Geräte | gekürzt: Messreihen gestrichen, sie stehen bei der Probe |
| 10.8 | Die Sicherheitsseite | 12.6 Ratenschutz | gekürzt; Textbaustein Datenschutz steht im Betreiberhandbuch |
| 11 | Die Verbindungsgrenze | 12.8 Ausgelastet | gekürzt |
| 11.1 | Gedrängel: 1213 und 1205 | 12.8 Ausgelastet | gekürzt: Messreihen gestrichen |
| 12 | Deployment — die Auslieferungskette | 16 Auslieferungskette | gekürzt |
| 12.1 | Zwei Wege, drei Tore | 16.1 Ablauf einer Auslieferung | gekürzt; dazu 16.4, 16.7 |
| 12.2 | Der Läufer — ein festes Abbild statt `ubuntu-latest` | 16.4 Die Tore | gekürzt: Vergleich zweier Abbilder gestrichen, Vorgehen in Pruefablauf.md |
| 12.3 | Stufe 1 — was ohne Installation messbar ist | 16.4 Die Tore | gekürzt: Schrittliste steht in pruefung.yml und Pruefablauf.md |
| 12.4 | Stufe 2 — was eine Installation braucht | 16.4 Die Tore | gekürzt |
| 12.5 | Staging und Produktiv sind zwei Plattformen | 16.5 Staging und Produktiv | gekürzt: Plattformtabelle der eigenen Anlagen gestrichen, sie zeigt Betrieb → Status |
| 12.6 | Das Backup-Tor | 16.1 Ablauf einer Auslieferung | gekürzt |
| 12.7 | Was auf dem Server liegt | 16.2 Was nur auf dem Server liegt | gekürzt; Tabelle der Geheimnisse in Installation.md 7 |
| 12.8 | Zielprobe und Probelauf — die Kette misst, statt zu glauben | 16.5 Staging und Produktiv | gekürzt; Zielprobe unter 16.1 |
| 12.9 | Warum die Zustandsdatei der Auslieferungsaktion da sein muss | 16.3 Die Zustandsdatei | gekürzt |
| 12.10 | Die Integritätswache hängt am Namen | 16.6 Zeiger und Integritätswache | gekürzt |
| 12.11 | Der Zeiger `produktion` — wogegen die Wache vergleicht | 16.6 Zeiger und Integritätswache | gekürzt |
| 12.12 | Der Hotfix-Weg — Runbook | 16.9 Hotfix | gekürzt |
| 12.13 | Selbst hosten — der Weg ohne GitHub bleibt vollständig | 16 Auslieferungskette | gekürzt |
| 12.14 | Gehärtet nach dem Audit — was die Kette seit KA-01 zusätzlich hält | 16.7 Regeln für die Arbeitsläufe | gekürzt |
| 13 | Betrieb | 17 Entwickeln | gekürzt; dazu 16.8, 17.1, 17.2, 17.3, 17.4, 17.5, 17.6; Neukoppeln nach 25.0.0 gestrichen (erledigt); Rollen unter rollen |
| 14 | Konto-Backups | 9.3 Konto-Backups der Verwaltung | gekürzt |
| 14.1 | Aufbewahrung und Verdrängung | 9.3 Konto-Backups der Verwaltung | gekürzt |
| 14.2 | Der Auftrag „Alle sichern" | 9.3 Konto-Backups der Verwaltung | gekürzt |
| 14.3 | Die NutzerInnen-Liste | 9.3 Konto-Backups der Verwaltung | gekürzt |
| 14.4 | Die Kontoseite | 9.3 Konto-Backups der Verwaltung | gekürzt |
| 14.5 | Die Regelseite | 9.3 Konto-Backups der Verwaltung | gekürzt |
| 14.6 | Die wöchentliche Erinnerung an die Verwaltung | 9.3 Konto-Backups der Verwaltung | gekürzt |
| 14.7 | Das Logo der Installation | 13.3 Logo der Installation | gekürzt |
| 14.8 | Installation und Rechtstexte | 12.9 Rechtstexte ausgeben | gekürzt; Editor in Design.md und Betreiberhandbuch |
| 15 | Backlog | 17 Entwickeln | Verweis im ersten Absatz |
