# GV-09, Gruppe 2: geänderte Zeichenketten

Nachweis zum Konzept GV, Paket GV-09. Je Datei jede Zeile, deren Code ohne Kommentare sich ändert (− vorher, + nachher, auf 200 Zeichen gekürzt). Nicht aufgeführt: die drei Fassungsnummern und `tools/zaehlung/register.php` (Texte in `grund`, Feld `paket` entfallen).

```

.github/workflows/ausliefern-lauf.yml
  - description: 'PROBELAUF — nichts ausliefern, nur den Weg messen (E-KH-08).'
  + description: 'PROBELAUF — nichts ausliefern, nur den Weg messen.'
  - echo "::error::Die Variable FTP_ZIELPFAD der Umgebung $UMGEBUNG ist leer. Bis AP6 sprang hier ein Vorgabewert ein (Produktiv './httpdocs/', Staging './staging/') -- er ist absichtlich weg (E-KH-07),
  + echo "::error::Die Variable FTP_ZIELPFAD der Umgebung $UMGEBUNG ist leer. Einen Vorgabewert gibt es absichtlich nicht, weil er eine falsch eingerichtete Anlage nicht auffallen liess. Eintragen unter
  - echo "::error::Die Variable FTP_STATE_PFAD der Umgebung $UMGEBUNG ist leer. Vorgabewert war '../.deploy-state-produktion.json' bzw. '../.deploy-state-staging.json'; er ist weg (E-KH-07). ZWEI NAMEN,
  + echo "::error::Die Variable FTP_STATE_PFAD der Umgebung $UMGEBUNG ist leer. Vorgabewert war '../.deploy-state-produktion.json' bzw. '../.deploy-state-staging.json'; er ist weg. ZWEI NAMEN, NICHT EINE
  - echo 'nur noch vorgefunden (AP4, E-KH-26).'
  + echo 'nur noch vorgefunden.'
  - echo "::error::Die Repositoriums-Variable WACHE_BASIS ist leer. Bis AP6 sprang in der Wache ein Vorgabewert ein; er ist weg (E-KH-07). Ohne sie kann niemand sagen, ob Kette und Wache dieselbe Anlage
  + echo "::error::Die Repositoriums-Variable WACHE_BASIS ist leer. Einen Vorgabewert gibt es nicht. Ohne sie kann niemand sagen, ob Kette und Wache dieselbe Anlage meinen. Eintragen unter Settings -> Se
  - - name: Zustandsdatei der Aktion bereitstellen (AP4, F-KH-U-25)
  + - name: Zustandsdatei der Aktion bereitstellen
  - echo '### Zustandsdatei bereitgestellt (AP4)'
  + echo '### Zustandsdatei bereitgestellt'
  - echo '`basic-ftp` liest `ECONNRESET` auf dem Datensocket (F-KH-U-25).'
  + echo '`basic-ftp` liest `ECONNRESET` auf dem Datensocket.'
  - echo '**Die Wartung schaltet die Kette NICHT von selbst aus** (E-KH-06):'
  + echo '**Die Wartung schaltet die Kette NICHT von selbst aus**:'

.github/workflows/auslieferung.yml
  - PROBELAUF — nichts ausliefern, nur den Weg messen (E-KH-08).
  + PROBELAUF — nichts ausliefern, nur den Weg messen.
  - Auslieferungsaktion stirbt (F-KH-U-23): Sie holt ihre Zustandsdatei
  + Auslieferungsaktion stirbt: Sie holt ihre Zustandsdatei
  - APP-PROBELAUF (PK-08) — `android` oder `uhr` bauen und signieren,
  + APP-PROBELAUF — `android` oder `uhr` bauen und signieren,
  - echo "::error::STAGING_URL fehlt — Stufe 2 kann nicht messen, und ÜBERSPRINGEN IST SEIT AP6 ROT (B5, E-KH-12). Eintragen unter Settings -> Environments -> staging -> Variables."
  + echo "::error::STAGING_URL fehlt — Stufe 2 kann nicht messen, und ÜBERSPRINGEN IST ROT. Eintragen unter Settings -> Environments -> staging -> Variables."
  - echo "::error::Die Anlage ist noch nicht eingerichtet, und install.php liegt nicht oben — sie steht seit Nr. 214 in der Ausnahmeliste und wird bewusst NICHT ausgeliefert. Für eine leere Anlage die Da
  + echo "::error::Die Anlage ist noch nicht eingerichtet, und install.php liegt nicht oben — sie steht in der Ausnahmeliste und wird bewusst NICHT ausgeliefert. Für eine leere Anlage die Datei server/in
  - echo "::error::STAGING_URL fehlt — die Punktdatei-Prüfung kann nicht messen, und ÜBERSPRINGEN IST SEIT AP6 ROT (B5, E-KH-12). Eintragen unter Settings -> Environments -> staging -> Variables."
  + echo "::error::STAGING_URL fehlt — die Punktdatei-Prüfung kann nicht messen, und ÜBERSPRINGEN IST ROT. Eintragen unter Settings -> Environments -> staging -> Variables."
  - echo "::error::Prüfkonto auf Staging fehlt — der Kreislauf kann nicht messen, und ÜBERSPRINGEN IST SEIT AP6 ROT (B5, E-KH-12). Erwartet werden STAGING_KONTO und STAGING_PASS in der Umgebung staging."
  + echo "::error::Prüfkonto auf Staging fehlt — der Kreislauf kann nicht messen, und ÜBERSPRINGEN IST ROT. Erwartet werden STAGING_KONTO und STAGING_PASS in der Umgebung staging."
  - echo "::error::STAGING_TOTP fehlt — das Prüfkonto hat Verwaltungsrechte und damit einen Pflicht-Zweitfaktor (P5c/AP5). Ohne das Geheimnis kommt der Kreislauf nicht über den Code-Schritt, und ÜBERSPRI
  + echo "::error::STAGING_TOTP fehlt — das Prüfkonto hat Verwaltungsrechte und damit einen Pflicht-Zweitfaktor (P5c/AP5). Ohne das Geheimnis kommt der Kreislauf nicht über den Code-Schritt, und ÜBERSPRI
  - echo "::error::JOBS_TOKEN der Umgebung staging fehlt — der Kreislauf kann nicht messen, und ÜBERSPRINGEN IST SEIT AP6 ROT (B5, E-KH-12). Gemeint ist das Kettentoken: auf Staging unter Betrieb -> Hint
  + echo "::error::JOBS_TOKEN der Umgebung staging fehlt — der Kreislauf kann nicht messen, und ÜBERSPRINGEN IST ROT. Gemeint ist das Kettentoken: auf Staging unter Betrieb -> Hintergrundjobs, Karte Ausl
  - echo "::error::Prüfkonto, Passwort oder STAGING_TOTP fehlt — die Rückwegprobe kann nicht messen, und ÜBERSPRINGEN IST ROT (E-KH-12)."
  + echo "::error::Prüfkonto, Passwort oder STAGING_TOTP fehlt — die Rückwegprobe kann nicht messen, und ÜBERSPRINGEN IST ROT."
  - echo 'die Kette setzt nichts aus der Ferne zurück (E-KH-16). Die'
  + echo 'die Kette setzt nichts aus der Ferne zurück. Die'

.github/workflows/pruefung.yml
  - echo "::error::Diese Namen liegen außerhalb der Umgebungen:$gefunden. Damit kann die Geheimnisprüfung der Auslieferungskette nicht mehr fehlschlagen — fehlt der Umgebungswert, greift still der von ob
  - echo "## Ein Umgebungswert liegt eine Ebene höher:$gefunden — unter Repository/Organization secrets löschen, die unter Environments bleiben (E-KH-28)." >> "$GITHUB_STEP_SUMMARY"
  + echo "::error::Diese Namen liegen außerhalb der Umgebungen:$gefunden. Damit kann die Geheimnisprüfung der Auslieferungskette nicht mehr fehlschlagen — fehlt der Umgebungswert, greift still der von ob
  + echo "## Ein Umgebungswert liegt eine Ebene höher:$gefunden — unter Repository/Organization secrets löschen, die unter Environments bleiben." >> "$GITHUB_STEP_SUMMARY"

android/handy/src/test/java/org/genem/nadoku/handy/kopplung/KopplungTest.kt
  - assertEquals("Mit der Kopplung gehen die abgewiesenen Pakete (Nr. 114)", 1, geraeumt)
  + assertEquals("Mit der Kopplung gehen die abgewiesenen Pakete", 1, geraeumt)
  - assertEquals("geräumt wird auch dann (Nr. 114)", 1, geraeumt)
  + assertEquals("geräumt wird auch dann", 1, geraeumt)
  - assertEquals("und nichts geräumt (Nr. 114)", 0, geraeumt)
  + assertEquals("und nichts geräumt", 0, geraeumt)

android/handy/src/test/java/org/genem/nadoku/handy/uhr/UhrannahmeTest.kt
  - assertTrue("Der Dienst trägt die ad-Kennung des HANDYS (E-R45-13)",
  + assertTrue("Der Dienst trägt die ad-Kennung des HANDYS",
  - assertEquals("Aber zwei Phaseneinträge — die zweite Nummer war neu (E-R45-12)",
  + assertEquals("Aber zwei Phaseneinträge — die zweite Nummer war neu",

android/uhr/src/test/java/org/genem/nadoku/uhr/UhrBildTest.kt
  - "Bedienhöhe auf $uhr: %.1f dp statt %.0f dp (E-S4-41). Die Spalte staucht den Knopf."
  + "Bedienhöhe auf $uhr: %.1f dp statt %.0f dp. Die Spalte staucht den Knopf."

server/admin_user.php
  - . 'öffentlich und steht im Handbuch (E-P1-19).';
  + . 'öffentlich und steht im Handbuch.';

server/komplett_lib.php
  - 'sicherheit_ereignisse' => 'IP- und E-Mail-Adressen, verfallen nach 30 Tagen (E-P5a-09)',
  + 'sicherheit_ereignisse' => 'IP- und E-Mail-Adressen, verfallen nach 30 Tagen',
  - '-- E-Mail-Adressen mit eigener, kurzer Frist (E-P5a-09). Nach dem',
  + '-- E-Mail-Adressen mit eigener, kurzer Frist. Nach dem',

server/migration_lib.php
  - 'label' => 'Spurspeicherung: Tabelle track_blobs für SPUR1 (S2/AP1)',
  + 'label' => 'Spurspeicherung: Tabelle track_blobs für SPUR1',
  - 'label' => 'Job-Einstieg: Tabelle jobs mit Fortsetzungszustand (S2/AP2)',
  + 'label' => 'Job-Einstieg: Tabelle jobs mit Fortsetzungszustand',
  - 'label' => 'Verdichtung: Ankunftszeit des letzten Punktes je Spur (S2/AP3)',
  + 'label' => 'Verdichtung: Ankunftszeit des letzten Punktes je Spur',
  - 'label' => 'Backup-Ziele: Tabelle backup_targets für FTP, FTPS und SFTP (S2/AP7)',
  + 'label' => 'Backup-Ziele: Tabelle backup_targets für FTP, FTPS und SFTP',
  - 'label' => 'rest_segments.created_at — der serverseitige Anker des Ersetzfensters (Nr. 134)',
  + 'label' => 'rest_segments.created_at — der serverseitige Anker des Ersetzfensters',
  - 'label' => 'Schalter „Adressvorschläge aus dem Internet" je Konto (E-S9-05, R79)',
  + 'label' => 'Schalter „Adressvorschläge aus dem Internet" je Konto',
  - . 'freiwillig; der Diensttag friert beides ein (E-S9-09)',
  + . 'freiwillig; der Diensttag friert beides ein',
  - 'label' => 'Mengengrenzen und Aufbewahrung je Konto (P5b/AP6, Nr. 37, 48)',
  + 'label' => 'Mengengrenzen und Aufbewahrung je Konto',
  - 'label' => 'Statistik: Indizes auf Beginn und Papierkorb der Einsätze (P5c/AP7, Nr. 191)',
  + 'label' => 'Statistik: Indizes auf Beginn und Papierkorb der Einsätze',
  - 'label' => 'Stammdaten: jeder Eintrag gehört einem Konto, die Tabelle user_bases entfällt (P5c/AP8, R39, Nr. 168)',
  + 'label' => 'Stammdaten: jeder Eintrag gehört einem Konto, die Tabelle user_bases entfällt',
  - 'label' => 'Sicherungsziele: das Protokoll FTP fällt aus dem Schema (P5c/AP8, Nr. 46)',
  + 'label' => 'Sicherungsziele: das Protokoll FTP fällt aus dem Schema',
  - 'label' => 'Diensttage mit anderem Rettungsmittel: Rollen der Betriebsart nachtragen (P5c/AP8, Nr. 169)',
  + 'label' => 'Diensttage mit anderem Rettungsmittel: Rollen der Betriebsart nachtragen',
  - 'label' => 'days.created_at — der Anker, ob Geräte den Zeitraum eines Diensttags noch fortschreiben (Nr. 158)',
  + 'label' => 'days.created_at — der Anker, ob Geräte den Zeitraum eines Diensttags noch fortschreiben',
  - 'label' => 'vertraute_geraete — „Gerät merken" beim Zweitfaktor (Schritt 18, SR-02); dazu der Wert des Notzugangs',
  + 'label' => 'vertraute_geraete — „Gerät merken" beim Zweitfaktor; dazu der Wert des Notzugangs',
  - 'label' => 'passkeys — Passkeys als zweiter Faktor (Schritt 18, SR-09)',
  + 'label' => 'passkeys — Passkeys als zweiter Faktor',
  - 'label' => 'Sperrvermerk ohne Einsatz: ein geloeschtes Stueck (S11-05c, Nr. 161)',
  + 'label' => 'Sperrvermerk ohne Einsatz: ein geloeschtes Stueck',
  - 'label' => 'Darstellung je Konto: System, hell oder dunkel (Schritt 26, MA-07)',
  + 'label' => 'Darstellung je Konto: System, hell oder dunkel',
  - 'label' => 'Standbuch: Abschrift des Zaehlerstands je Konto (Schritt 28, KA-06b-2)',
  + 'label' => 'Standbuch: Abschrift des Zaehlerstands je Konto',
  - 'label' => 'Kopplung mit Vergleichswert: Geraeteschluessel und Zusage (Schritt 28, KA-06d)',
  + 'label' => 'Kopplung mit Vergleichswert: Geraeteschluessel und Zusage',

server/mission_fields_lib.php
  - 'Seit Web 19.0.0 liegt die Einsatznotiz im pat_blob und faellt mit ihm unter die Export-Schranke (S9/AP7). Die Spalte traegt nur noch Altbestand, den api/pat_anheben.php abraeumt.',
  + 'Seit Web 19.0.0 liegt die Einsatznotiz im pat_blob und faellt mit ihm unter die Export-Schranke. Die Spalte traegt nur noch Altbestand, den api/pat_anheben.php abraeumt.',

server/protokoll_archiv_lib.php
  - 'hinweis' => 'Sicherheit ohne merkmal und wer, E-Mail nur Vorlage, Zustand, Zeit (E-P5c-39).',
  + 'hinweis' => 'Sicherheit ohne merkmal und wer, E-Mail nur Vorlage, Zustand, Zeit.',

server/status_lib.php
  - . 'der Liste, bis der Referenzbestand neu gebaut ist (Backlog Nr. 155)';
  + . 'der Liste, bis der Referenzbestand neu gebaut ist';

tools/bedienprobe/probe.mjs
  - + 'Anmeldungen je Fenster und Adresse zu (E-P1-20) und sperrt danach '
  + + 'Anmeldungen je Fenster und Adresse zu und sperrt danach '
  - + `${LEBENSZEICHEN_MS / 1000} s nicht (vor ${weg.name}) — neu angemeldet (Nr. 393)`);
  + + `${LEBENSZEICHEN_MS / 1000} s nicht (vor ${weg.name}) — neu angemeldet`);
  - + `nach dem Fehlschlag von ${weg.name} ${LEBENSZEICHEN_MS / 1000} s nicht — neu angemeldet (Nr. 393)`);
  + + `nach dem Fehlschlag von ${weg.name} ${LEBENSZEICHEN_MS / 1000} s nicht — neu angemeldet`);
  - + (stumm ? ' — danach antwortete die Seite nicht mehr (WebKit, Nr. 393)' : '') };
  + + (stumm ? ' — danach antwortete die Seite nicht mehr (WebKit)' : '') };
  - + `— der erste Versuch: ${erst.slice(0, 160)} (Nr. 393)`);
  + + `— der erste Versuch: ${erst.slice(0, 160)}`);
  - e = { ...e, bemerkung: `zweiter Versuch (WebKit, Nr. 393; der erste: ${erst})`
  + e = { ...e, bemerkung: `zweiter Versuch (WebKit; der erste: ${erst})`

tools/bedienprobe/probekonto.mjs
  - das Ziel (KA-14). Mit Ableitung 1 passte das Token nicht mehr, und
  + das Ziel. Mit Ableitung 1 passte das Token nicht mehr, und

tools/bedienprobe/wege/ap2.mjs
  - ? 'Pfeile gehören nicht in den Auswahldialog (E-S9-06 b)' : '',
  + ? 'Pfeile gehören nicht in den Auswahldialog' : '',

tools/bedienprobe/wege/ap3.mjs
  - was: 'Die Kartenzeichen nach M-S9-01 V1 — Außenmaß einschließlich der Ringe',
  + was: 'Die Kartenzeichen — Außenmaß einschließlich der Ringe',

tools/bedienprobe/wege/ap5.mjs
  - bemerkung: ok ? '' : 'Die Landung nach dem Anlegen stimmt nicht (E-S9-19)',
  + bemerkung: ok ? '' : 'Die Landung nach dem Anlegen stimmt nicht',
  - bemerkung: ok ? '' : 'Die Umschaltung nach Typ stimmt nicht (E-S9-09)',
  + bemerkung: ok ? '' : 'Die Umschaltung nach Typ stimmt nicht',
  - bemerkung: ok ? '' : 'Das Anlegen im Dialog landet nicht auf der Zeile (E-S9-19)',
  + bemerkung: ok ? '' : 'Das Anlegen im Dialog landet nicht auf der Zeile',

tools/bedienprobe/wege/ap6.mjs
  - + 'nicht zurückgestellt, und dieser Weg fände nicht zurück (F-SR-66)');
  + + 'nicht zurückgestellt, und dieser Weg fände nicht zurück');
  - soll: 'Felder auf, ohne Betriebsart 0 Rollenfelder und ein Satz dazu; Veranstaltung → luftgebunden gesperrt, Boden gesetzt, Rollen des Bodens (Nr. 169)',
  + soll: 'Felder auf, ohne Betriebsart 0 Rollenfelder und ein Satz dazu; Veranstaltung → luftgebunden gesperrt, Boden gesetzt, Rollen des Bodens',
  - bemerkung: ok ? '' : 'Die Felder, die Typregel oder die Rollen der Betriebsart greifen nicht (E-S9-10, Nr. 169)',
  + bemerkung: ok ? '' : 'Die Felder, die Typregel oder die Rollen der Betriebsart greifen nicht',
  - soll: 'Nach dem Neuladen: Auswahl „adhoc", Name und Typ zurück, Standortkennung aus dem Treffer, die Rollen des Bodens (Nr. 169); der Name steht in der Tagesliste',
  + soll: 'Nach dem Neuladen: Auswahl „adhoc", Name und Typ zurück, Standortkennung aus dem Treffer, die Rollen des Bodens; der Name steht in der Tagesliste',
  - bemerkung: ok ? '' : 'Der Tag hat das Rettungsmittel nicht behalten (E-S9-10)',
  + bemerkung: ok ? '' : 'Der Tag hat das Rettungsmittel nicht behalten',
  - bemerkung: alle ? '' : 'Der Umweg hat Besatzungsnamen gelöscht (F-S9-U-34)',
  + bemerkung: alle ? '' : 'Der Umweg hat Besatzungsnamen gelöscht',
  - ? 'Der Adhoc-Tag bietet nicht genau die Rollen seiner Art an (Frage 11, Punkt 3b; Nr. 169)'
  + ? 'Der Adhoc-Tag bietet nicht genau die Rollen seiner Art an (Frage 11, Punkt 3b)'
  - bemerkung: ok ? '' : 'Die Rollen der Luft fehlen an mindestens einer der drei Stellen (Nr. 169)',
  + bemerkung: ok ? '' : 'Die Rollen der Luft fehlen an mindestens einer der drei Stellen',

tools/bedienprobe/wege/einstellungen_profil_passkey.mjs
  - bemerkung: 'Ausnahme E-DM-05: gemessen im Chromium-Lauf derselben Probe (CDP WebAuthn)' };
  + bemerkung: 'Ausnahme: gemessen im Chromium-Lauf derselben Probe (CDP WebAuthn)' };

tools/bedienprobe/wege/geraete_buch.mjs
  - SELECT id, '${PROBEGERAET}', 'x', 'Probegerät Nr. 568', 1, 'handy',
  + SELECT id, '${PROBEGERAET}', 'x', 'Probegerät Buch', 1, 'handy',

tools/bedienprobe/wege/ka11.mjs
  - Weg las null (F-KA-134). Die Ablage überlebt den Neuladen. */
  + Weg las null. Die Ablage überlebt den Neuladen. */
  - return { ist: `Meldung ${warn ? 'wie M-KA-03 B' : `ABWEICHEND (${m.klasse}; ${m.knoepfe.join('|')})`}; `
  + return { ist: `Meldung ${warn ? 'wie im Mockup' : `ABWEICHEND (${m.klasse}; ${m.knoepfe.join('|')})`}; `

tools/bedienprobe/wege/zeitraum.mjs
  - : !okSchmal ? 'Auf 390 px ist der Nachladeknopf nicht zu sehen oder lädt nicht nach (F-R4-59)' : '',
  + : !okSchmal ? 'Auf 390 px ist der Nachladeknopf nicht zu sehen oder lädt nicht nach' : '',

tools/integritaetswache/wache.py
  - 'ein; diese Vorgabe ist absichtlich weg (Kette II, E-KH-07),\n'
  + 'ein; diese Vorgabe ist absichtlich weg (Kette II),\n'

tools/kette/appbau.sh
  - fehler "Der Tag sagt $soll, $datei sagt $ist — gebaut wird nicht (E-PK-60)."
  + fehler "Der Tag sagt $soll, $datei sagt $ist — gebaut wird nicht."
  - fehler "In der Umgebung des Bauschritts steht ein APK_-Wert ($(compgen -e | grep '^APK_' | tr '\n' ' ')) — der Bau läuft ohne Schlüssel, im eigenen Job (E-R17-32). Nicht gebaut."
  + fehler "In der Umgebung des Bauschritts steht ein APK_-Wert ($(compgen -e | grep '^APK_' | tr '\n' ' ')) — der Bau läuft ohne Schlüssel, im eigenen Job. Nicht gebaut."
  - [ "$ist" = "$erster" ] || { fehler "Handy und Uhr tragen verschiedene Zertifikate — der Data Layer stellte nichts zu (E-S4-01)."; return 1; }
  + [ "$ist" = "$erster" ] || { fehler "Handy und Uhr tragen verschiedene Zertifikate — der Data Layer stellte nichts zu."; return 1; }
  - pruefe "Tag ungleich Datei → rot (E-PK-60)" '! fassung_pruefen 0.18.0 0.17.0 x 2>/dev/null >/dev/null'
  + pruefe "Tag ungleich Datei → rot" '! fassung_pruefen 0.18.0 0.17.0 x 2>/dev/null >/dev/null'
  - pruefe "Derselbe Wert zweimal → ein Unterzeichner (F-PK-56)" '[ "$(zertifikat_aus "$aus2")" = "$gut" ]'
  + pruefe "Derselbe Wert zweimal → ein Unterzeichner" '[ "$(zertifikat_aus "$aus2")" = "$gut" ]'
  - pruefe "DIE UMGEBUNG DES GRADLE-AUFRUFS ENTHÄLT KEIN APK_ (F-R17-03)" \
  + pruefe "DIE UMGEBUNG DES GRADLE-AUFRUFS ENTHÄLT KEIN APK_" \

tools/kette/baumsuche.py
  - melde('Eigener Baum nicht ermittelt — die Suche trifft nie (E-TB-04).')
  + melde('Eigener Baum nicht ermittelt — die Suche trifft nie.')
  - faelle.append(('gleicher Baum, Job übersprungen — zählt nicht (F-TB-06)', e['erster'] is None))
  + faelle.append(('gleicher Baum, Job übersprungen — zählt nicht', e['erster'] is None))
  - faelle.append(('anderer Baum — keiner, und keine Jobs abgefragt (E-TB-09)',
  + faelle.append(('anderer Baum — keiner, und keine Jobs abgefragt',
  - faelle.append(('leerer eigener Baum trifft nie, auch keinen leeren (E-TB-04)', e['erster'] is None and e['treffer'] == 0))
  + faelle.append(('leerer eigener Baum trifft nie, auch keinen leeren', e['erster'] is None and e['treffer'] == 0))
  - melde('--fenster fehlt: Jeder Aufrufer nennt seine Kostengrenze (E-TB-09).')
  + melde('--fenster fehlt: Jeder Aufrufer nennt seine Kostengrenze.')

tools/kette/freigabe.py
  - "`produktion` abstammt (E-KH-15). Ein übersprungener oder roter "
  + "`produktion` abstammt. Ein übersprungener oder roter "
  - f"Stand (E-R17-33). Erst den Pull Request mergen, dann "
  + f"Stand. Erst den Pull Request mergen, dann "
  - "(F-KH-U-35), und daran ändert auch eine Abstammung nichts")
  + ", und daran ändert auch eine Abstammung nichts")
  - "Ein HANDLAUF auf `hotfix/*` MIT Abstammung zählt (E-KH-15)")
  + "Ein HANDLAUF auf `hotfix/*` MIT Abstammung zählt")
  - "und der ist laut Z4 noch nicht gesetzt (E-KH-29)")
  + "und der ist laut Z4 noch nicht gesetzt")
  - "obwohl seine SHA eine andere ist (E-TB-02, E-TB-03)")
  + "obwohl seine SHA eine andere ist")
  - "(E-TB-05, P-TB-10) — der Verweis-Lauf auf `main` ist keine Messung")
  + " — der Verweis-Lauf auf `main` ist keine Messung")
  - "Anderer Baum, Job grün → zählt NICHT (E-TB-04, P-TB-09)")
  + "Anderer Baum, Job grün → zählt NICHT")
  - "übersprungen) → 1 — ein Verweis öffnet das Tor nie (E-TB-07)")
  + "übersprungen) → 1 — ein Verweis öffnet das Tor nie")
  - pruefe(rc == 1, "app_urteil: …aber Stufe 1 auch im Probelauf (E-R17-33)")
  + pruefe(rc == 1, "app_urteil: …aber Stufe 1 auch im Probelauf")

tools/kette/tor.py
  - f"(F-R17-73: {meldung.strip()[:70]!r})")
  + f"({meldung.strip()[:70]!r})")
  - "--frage komplett gibt den Dateinamen OHNE Zufallsteil und 0 (F-KA-25)")
  + "--frage komplett gibt den Dateinamen OHNE Zufallsteil und 0")

tools/kette/zielprobe.py
  - "(F-KH-U-23). Legt eine Datei an und räumt sie weg.")
  + ". Legt eine Datei an und räumt sie weg.")

tools/kette/zustand.py
  - "nicht gibt, und die Verbindung stirbt (F-KH-U-25).")
  + "nicht gibt, und die Verbindung stirbt.")

tools/kettenaufrufe/pruefen.py
  - f'40-stelligen Commit-SHA (E-KH-10)')
  + f'40-stelligen Commit-SHA')
  - f'EINMAL (E-KH-20 (1)); zwei Listen sind keine zwei Riegel')
  + f'EINMAL; zwei Listen sind keine zwei Riegel')
  - f'Skript — über `env:` hereinreichen (F-KA-14)')
  + f'Skript — über `env:` hereinreichen')
  - f'Digest `@sha256:…` (F-KA-39)')
  + f'Digest `@sha256:…`')
  - f'Geheimnis gehört in die Umgebung, nicht auf die Befehlszeile (F-KA-37)')
  + f'Geheimnis gehört in die Umgebung, nicht auf die Befehlszeile')
  - f'Aktion nähme jedes Zertifikat an (F-KA-02)')
  + f'Aktion nähme jedes Zertifikat an')
  - ('GEGENPROBE: bericht.py lesen braucht --stufe nicht (F-PK-32)', False,
  + ('GEGENPROBE: bericht.py lesen braucht --stufe nicht', False,
  - ('GEGENPROBE: der neunte Name des Quelltextlaeufers (BR-01)', False,
  + ('GEGENPROBE: der neunte Name des Quelltextlaeufers', False,
  - ('GEGENPROBE: der letzte Schalter in einer Befehlsersetzung (BR-03)', False,
  + ('GEGENPROBE: der letzte Schalter in einer Befehlsersetzung', False,
  - ('ein unbekannter Befehl HINTER `&&` (BR-04)', True,
  + ('ein unbekannter Befehl HINTER `&&`', True,
  - ('GEGENPROBE: zwei richtige Aufrufe in einer Kette (BR-04)', False,
  + ('GEGENPROBE: zwei richtige Aufrufe in einer Kette', False,
  - melde(f' [{"ok " if ok else "FEHL"}] {"NAMEN mit Kommentar (Klammer) und NAMEN+= (BR-05)":<52} '
  + melde(f' [{"ok " if ok else "FEHL"}] {"NAMEN mit Kommentar (Klammer) und NAMEN+=":<52} '
  - ('Riegel 2: `install.php` darf in .gitignore FEHLEN (Nr. 214)', False,
  + ('Riegel 2: `install.php` darf in .gitignore FEHLEN', False,
  - ('Riegel 2: `config.php.vor-probe` eingecheckt (F-R17-55)', True,
  + ('Riegel 2: `config.php.vor-probe` eingecheckt', True,
  - ('Riegel 3: freier Text aus einem Eingang im Skript (F-KA-14)', True,
  + ('Riegel 3: freier Text aus einem Eingang im Skript', True,
  - ('Riegel 4: Abbild am Tag (F-KA-39)', True, ' image: mysql:8.4.0'),
  + ('Riegel 4: Abbild am Tag', True, ' image: mysql:8.4.0'),
  - ('Riegel 5: FTP-Passwort auf der Befehlszeile (F-KA-37)', True,
  + ('Riegel 5: FTP-Passwort auf der Befehlszeile', True,
  - ('Riegel 6: FTPS-Schritt ohne `security:` (F-KA-02)', True,
  + ('Riegel 6: FTPS-Schritt ohne `security:`', True,

tools/messstand/browserprobe.mjs
  - throw new Error('500 Tagesverweise, aber kein Hinweis auf ältere Diensttage (Nr. 37)');
  + throw new Error('500 Tagesverweise, aber kein Hinweis auf ältere Diensttage');

tools/messstand/messen.py
  - "ausgelassen und so genannt (Nr. 569)")
  + "ausgelassen und so genannt")

tools/messstand/serverprobe.py
  - /* DER BAU, WIE DIE ANWENDUNG IHN SEIT WEB 11.1.0 GEHT (S2/AP5b): Kopf und
  + /* DER BAU, WIE DIE ANWENDUNG IHN SEIT WEB 11.1.0 GEHT: Kopf und
  - f"(Zielwert E-S2-24 nach Ausdünnung: ≤ 3 MB)")
  + f"(Zielwert nach Ausdünnung: ≤ 3 MB)")

tools/motor.mjs
  - if (cspStumm) { console.error(`WebKit-Screenshot: ${cspStumm} CSP-Berichte örtlich beantwortet (motor.mjs, Nr. 393)`); }
  + if (cspStumm) { console.error(`WebKit-Screenshot: ${cspStumm} CSP-Berichte örtlich beantwortet (motor.mjs)`); }
  - if (abgangStumm) { console.error(`WebKit-Seitenwechsel: ${abgangStumm} abgebrochene Abrufe nicht als Seitenfehler gezählt (motor.mjs, Nr. 393)`); }
  + if (abgangStumm) { console.error(`WebKit-Seitenwechsel: ${abgangStumm} abgebrochene Abrufe nicht als Seitenfehler gezählt (motor.mjs)`); }

tools/proben/anteil/betriebslauf.mjs
  - const PROBETEXT = 'Probeblock des Betriebslaufs — S10/AP3';
  + const PROBETEXT = 'Probeblock des Betriebslaufs';

tools/proben/anteil/probe.php
  - teil('A3. WRAP_RE nimmt nur die gebundenen Fassungen (seit KA-07)');
  + teil('A3. WRAP_RE nimmt nur die gebundenen Fassungen');
  - teil('B. Die fuenf Lagen aus E-S10-09');
  + teil('B. Die fuenf Lagen');
  - teil('F. Anmeldung mit Pfeffer ueber HTTP (R17-20)');
  + teil('F. Anmeldung mit Pfeffer ueber HTTP');

tools/proben/anteil/umstellungslauf.mjs
  - console.log(' (Die Mengenbremse des Demo-Kontos, E-P1-20: 20 Anmeldungen '
  + console.log(' (Die Mengenbremse des Demo-Kontos: 20 Anmeldungen '

tools/proben/csp-browser/browserprobe.mjs
  - ok('Report-Only: ohne frame-ancestors (Nr. 224)', !csp.includes('frame-ancestors'));
  + ok('Report-Only: ohne frame-ancestors', !csp.includes('frame-ancestors'));
  - ok('Notzugang (SR-04): schickt eine CSP, jedes Inline-Skript traegt einen Nonce',
  + ok('Notzugang: schickt eine CSP, jedes Inline-Skript traegt einen Nonce',
  - ok('JSON-Antwort traegt bewusst KEINE CSP (E-P5a-15)',
  + ok('JSON-Antwort traegt bewusst KEINE CSP',

tools/proben/freigabe/probe.mjs
  - pruefe(q.fremd_erlaubt === false, 'Freigabe an ein fremdes Konto ist abgewiesen (R17-20)',
  + pruefe(q.fremd_erlaubt === false, 'Freigabe an ein fremdes Konto ist abgewiesen',
  - 'Freigabe über die Adresse: ohne offene Bestätigung erlaubt, mit offener abgewiesen (KA-03, F-KA-08)',
  + 'Freigabe über die Adresse: ohne offene Bestätigung erlaubt, mit offener abgewiesen',
  - pruefe(q.protokolliert >= 1, 'Die Freigabe steht im Protokoll (R17-20)',
  + pruefe(q.protokolliert >= 1, 'Die Freigabe steht im Protokoll',
  - 'Die Freigabe liefert pat_wrap_rc, aber kein pat_key_check (KA-03, F-KA-08)',
  + 'Die Freigabe liefert pat_wrap_rc, aber kein pat_key_check',

tools/proben/frist/pruefe.mjs
  - console.log(`Fristprobe — Inhaltsschlüssel in der Ablage (R44, R17-25)\n`);
  + console.log(`Fristprobe — Inhaltsschlüssel in der Ablage\n`);

tools/proben/geraete/probe.php
  - pruefe('Handy nach E-S4-28',
  + pruefe('Handy',

tools/proben/huelle/referenz.py
  - "hinweis": "E-KA-70: Der Stand kennt seinen Absender (a). Kleineres oder gleiches z von einem "
  + "hinweis": "Der Stand kennt seinen Absender (a). Kleineres oder gleiches z von einem "
  - fehler.append("2/Übernahme: die Fälle der Übernahme (Fassung 1) gibt es seit KA-07 nicht mehr")
  + fehler.append("2/Übernahme: die Fälle der Übernahme (Fassung 1) gibt es nicht")
  - "// Anlass: entfällt — Erzeuger (E-BR-05)",
  - "// Fassung 2 der Gerätehülle (KG-03a): Fälle aus tools/proben/huelle/vektoren-2.json.",
  + "// Anlass: entfällt — Erzeuger",
  + "// Fassung 2 der Gerätehülle: Fälle aus tools/proben/huelle/vektoren-2.json.",
  - "// Anlass: entfällt — Erzeuger (E-BR-05)",
  - "// Der Selbsttest der Gerätehülle (KG-03a, seit Uhr 6.0.1 der einzige):",
  + "// Anlass: entfällt — Erzeuger",
  + "// Der Selbsttest der Gerätehülle:",
  - faelle.append(("Fehler 2: Zähler steigt beim Verschließen (E-KA-64)", meldet(w, '2/Zähler Schritt 5')))
  + faelle.append(("Fehler 2: Zähler steigt beim Verschließen", meldet(w, '2/Zähler Schritt 5')))
  - faelle.append(("Fehler 2: gleiches z vom anderen Absender geht still auf (F-KA-112)",
  + faelle.append(("Fehler 2: gleiches z vom anderen Absender geht still auf",

tools/proben/ingest/probe.php
  - 'Dasselbe seq_from mit 300 statt 120 Punkten: nichts abgelegt, next_seq 120 (F-KA-07)',
  + 'Dasselbe seq_from mit 300 statt 120 Punkten: nichts abgelegt, next_seq 120',
  - echo "\n Teil 2 — Die Ankunftszeit wird gefuehrt (Grundlage von E-S2-06)\n";
  + echo "\n Teil 2 — Die Ankunftszeit wird gefuehrt\n";
  - echo "\n Teil 3 — Stufe 2: Nachzuegler werden angenommen (E-S2-08)\n";
  + echo "\n Teil 3 — Stufe 2: Nachzuegler werden angenommen\n";
  - echo "\n Teil 4 — Stufe 3: verwerfen, aber quittieren (E-S2-08)\n";
  + echo "\n Teil 4 — Stufe 3: verwerfen, aber quittieren\n";
  - echo "\n Teil 9 — Das Ersetzfenster: 72 h ab dem Anlegen (Nr. 134)\n";
  + echo "\n Teil 9 — Das Ersetzfenster: 72 h ab dem Anlegen\n";
  - pruefe(false, 'Alter Tag ohne Datensaetze (Nr. 158)', 'Spalte days.created_at fehlt — update.php gelaufen?');
  + pruefe(false, 'Alter Tag ohne Datensaetze', 'Spalte days.created_at fehlt — update.php gelaufen?');
  - 'Alter Tag ohne Datensaetze: der Einsatz kommt an, der Zeitraum bleibt (Nr. 158)',
  + 'Alter Tag ohne Datensaetze: der Einsatz kommt an, der Zeitraum bleibt',
  - 'Die Antwort nennt NICHT, welcher Topf gegriffen hat (E-P5a-47)',
  + 'Die Antwort nennt NICHT, welcher Topf gegriffen hat',
  - 'Kopfzeile `Retry-After` liegt auf der ersten Sprosse (900 s, E-P5a-43)',
  + 'Kopfzeile `Retry-After` liegt auf der ersten Sprosse',
  - 'HTTP ' . $zu['code'] . ' — hinnehmbarer Kollateralschaden, in E-P5a-47 benannt');
  + 'HTTP ' . $zu['code'] . ' — hinnehmbarer Kollateralschaden');
  - echo "\nTeil 12 — Der Deadlock: wiederholt, und ohne Doppelungen (Nr. 210)\n";
  + echo "\nTeil 12 — Der Deadlock: wiederholt, und ohne Doppelungen\n";

tools/proben/jobs/probe.php
  - echo "\n Teil 2 — Drei Ausloeser, dieselbe Arbeit (E-S2-17)\n";
  + echo "\n Teil 2 — Drei Ausloeser, dieselbe Arbeit\n";
  - 'Das Token ist 32 Byte lang und liegt nur als Hash (KA-03)',
  + 'Das Token ist 32 Byte lang und liegt nur als Hash',
  - 'Ein Klartextwert von vorher gilt und liegt danach als Hash (KA-03)');
  + 'Ein Klartextwert von vorher gilt und liegt danach als Hash');

tools/proben/komplett/probe.php
  - kopf('Teil 8a — Welcher Dump ist ein eigener? (F-R17-33)');
  + kopf('Teil 8a — Welcher Dump ist ein eigener?');
  - kopf('Teil 11 — Kein Geheimnis im Archiv, aber die Kennung (S10/AP5)');
  + kopf('Teil 11 — Kein Geheimnis im Archiv, aber die Kennung');

tools/proben/kopplung/probe.php
  - '1 api_key_hash ist SHA-256 des Schluessels (E-S5-41)');
  + '1 api_key_hash ist SHA-256 des Schluessels');
  - pruefe(versuche($pdo, 'pair') === 0, '5/6 zaehlen NICHT im Topf pair (E-S5-17)',
  + pruefe(versuche($pdo, 'pair') === 0, '5/6 zaehlen NICHT im Topf pair',
  - 'K1 Konto ohne Schluesselpaar beansprucht ein Geraet mit Schluessel nicht (F-KA-108), Sitzung bleibt');
  + 'K1 Konto ohne Schluesselpaar beansprucht ein Geraet mit Schluessel nicht, Sitzung bleibt');
  - '8 status beansprucht, konto maskiert (E-S5-21)', $st['roh']);
  + '8 status beansprucht, konto maskiert', $st['roh']);
  - '12 ja wiederholt -> 200 ok (Idempotenz, E-S5-15)', $j2['roh']);
  + '12 ja wiederholt -> 200 ok (Idempotenz)', $j2['roh']);
  - 'E48 nein mit Geraetezugang -> 200, Geraet bleibt (E-S5-48)');
  + 'E48 nein mit Geraetezugang -> 200, Geraet bleibt');
  - 'E49 trennen mit schwebenden Zugangsdaten wirkt wie nein (E-S5-49)', $tr['roh']);
  + 'E49 trennen mit schwebenden Zugangsdaten wirkt wie nein', $tr['roh']);
  - pruefe($n2['code'] === 401, '16 status nach dem Nein -> 401 (V-S5-09: verworfen = unbekannt)');
  + pruefe($n2['code'] === 401, '16 status nach dem Nein -> 401 (verworfen = unbekannt)');
  - pruefe($st['dauer'] < 0.30, '17 ... ohne Verzoegerung (E-S5-31)', sprintf('%.3f s', $st['dauer']));
  + pruefe($st['dauer'] < 0.30, '17 ... ohne Verzoegerung', sprintf('%.3f s', $st['dauer']));
  - '17 die verfallene Zeile bleibt bis zum Aufraeumen liegen (E-S5-11)');
  + '17 die verfallene Zeile bleibt bis zum Aufraeumen liegen');
  - pruefe($v2['code'] === 200, '22 dieselben 1000 Zeilen verfallen -> start 200 (E-S5-14)', "HTTP {$v2['code']}");
  + pruefe($v2['code'] === 200, '22 dieselben 1000 Zeilen verfallen -> start 200', "HTTP {$v2['code']}");
  - echo "\n Teil 7 — Vergleichswert (KA-06d)\n";
  + echo "\n Teil 7 — Vergleichswert\n";
  - '48 Konto ohne Paar: Beanspruchen mit Geraeteschluessel scheitert, Sitzung offen; mit Paar beansprucht (F-KA-108)',
  + '48 Konto ohne Paar: Beanspruchen mit Geraeteschluessel scheitert, Sitzung offen; mit Paar beansprucht',
  - '49 Sitzung ohne Geraeteschluessel: Ja -> 409 zustand, kein Geraet (E-KA-102)', "HTTP {$jy['code']} {$jy['roh']}");
  - echo "\n Teil 8 — Fassung 2 am Eingang (KA-06d)\n";
  + '49 Sitzung ohne Geraeteschluessel: Ja -> 409 zustand, kein Geraet', "HTTP {$jy['code']} {$jy['roh']}");
  + echo "\n Teil 8 — Fassung 2 am Eingang\n";

tools/proben/kopplung/rundlauf.mjs
  - { nr: 5, kanal: 'console', soll: 'fehler', grund: 'eigener Server, HTTP 500 (Nr. 178)',
  + { nr: 5, kanal: 'console', soll: 'fehler', grund: 'eigener Server, HTTP 500',
  - { nr: 6, kanal: 'console', soll: 'fehler', grund: 'eigener Server, HTTP 404 (Nr. 178)',
  + { nr: 6, kanal: 'console', soll: 'fehler', grund: 'eigener Server, HTTP 404',
  - 'Ein Code mit „0" -> eigene Meldung, kein Rateversuch (E-S5-17)');
  + 'Ein Code mit „0" -> eigene Meldung, kein Rateversuch');
  - pruefe(true, 'Die Seite lädt von selbst nach (E-S5-53)',
  + pruefe(true, 'Die Seite lädt von selbst nach',

tools/proben/mail/probe.php
  - abschnitt('3a Ohne Benutzer oder Passwort — kein Versuch (R17-22, F-R17-46)');
  + abschnitt('3a Ohne Benutzer oder Passwort — kein Versuch');
  - abschnitt('4a Endgueltige Absage — sofort unzustellbar, nur beim Empfaenger (Nr. 454)');
  + abschnitt('4a Endgueltige Absage — sofort unzustellbar, nur beim Empfaenger');
  - pruef('Die Adresse steht noch da (E-P5a-39)', ($z['empfaenger'] ?? null) === $adr,
  + pruef('Die Adresse steht noch da', ($z['empfaenger'] ?? null) === $adr,
  - abschnitt('10a Reservierte Domains — nicht eingereiht, ein Protokolleintrag (Nr. 450)');
  + abschnitt('10a Reservierte Domains — nicht eingereiht, ein Protokolleintrag');

tools/proben/ortsdaten/probe.mjs
  - '16 Meldung orange, nennt das Feld (Nr. 387)', text16.slice(text16.indexOf('ACHTUNG'), text16.indexOf('ACHTUNG') + 70));
  + '16 Meldung orange, nennt das Feld', text16.slice(text16.indexOf('ACHTUNG'), text16.indexOf('ACHTUNG') + 70));

tools/proben/passkey/probe.php
  - fwrite(STDERR, "Nicht gelaufen: Die Tabelle passkeys fehlt oder ist die Fassung vor H-SR-08 — update.php.\n");
  + fwrite(STDERR, "Nicht gelaufen: Die Tabelle passkeys fehlt oder hat noch die alte Form — update.php.\n");
  - echo "Passkeyprobe (SR-09, H-SR-08) · Ursprung " . ($u['ursprung'] ?? '—') . "\n";
  + echo "Passkeyprobe · Ursprung " . ($u['ursprung'] ?? '—') . "\n";
  - pruefe(cbor_fehler($behaelter(8, "\x01")) === null, 'acht Behaelter mit einem Wert darin gehen (F-SR-34)',
  + pruefe(cbor_fehler($behaelter(8, "\x01")) === null, 'acht Behaelter mit einem Wert darin gehen',
  - pruefe($x === '{"ursprung":"https://beispiel.invalid","rp_id":"beispiel.invalid"}', 'abschliessender Punkt faellt weg (F-SR-40)', $x);
  + pruefe($x === '{"ursprung":"https://beispiel.invalid","rp_id":"beispiel.invalid"}', 'abschliessender Punkt faellt weg', $x);
  - pruefe(!$ohneZf['ok'] && $ohneZf['grund'] === 'zweitfaktor', 'Konto ohne Zweitfaktor: kein Passkey (F-SR-38)', json_encode($ohneZf));
  + pruefe(!$ohneZf['ok'] && $ohneZf['grund'] === 'zweitfaktor', 'Konto ohne Zweitfaktor: kein Passkey', json_encode($ohneZf));
  - $elfter = pk_anlegen($uid, pk_registrierung_pruefen($ablage, $r['antwort']), 'Nr. 11');
  + $elfter = pk_anlegen($uid, pk_registrierung_pruefen($ablage, $r['antwort']), 'Elfter');

tools/proben/protokoll/probe.php
  - kopf('2 — Was im entsiegelten Archiv steht (E-P5c-39)');
  + kopf('2 — Was im entsiegelten Archiv steht');
  - echo " (Verwaltung trägt $verwaltungAdressen Adressen — erlaubt, E-P5c-75)\n";
  + echo " (Verwaltung trägt $verwaltungAdressen Adressen — erlaubt)\n";

tools/proben/raten/probe.php
  - pruef('Die beiden Ingest-Toepfe haben DIESELBE Zahl (E-P5a-47)',
  + pruef('Die beiden Ingest-Toepfe haben DIESELBE Zahl',
  - 'eine laengere Sperre unterbraeche dort einen laufenden Vorgang (E-P5a-48)');
  + 'eine laengere Sperre unterbraeche dort einen laufenden Vorgang');
  - pruef('richtiger Token → 200 mit genau den Feldern aus E-P5c-52',
  + pruef('richtiger Token → 200 mit genau den vereinbarten Feldern',
  - pruef('Übergang: ohne Eintrag gilt der Wert aus config.php, und er wird gehasht abgelegt (R17-26, KA-03)',
  + pruef('Übergang: ohne Eintrag gilt der Wert aus config.php, und er wird gehasht abgelegt',
  - abschnitt('12 Registrierung ueber HTTP — die Rechenaufgabe (SR-08)');
  + abschnitt('12 Registrierung ueber HTTP — die Rechenaufgabe');
  - pruef('nur auf Einladung: kein Sitzungscookie, keine Aufgabe, kein Skript (E-SR-92)',
  + pruef('nur auf Einladung: kein Sitzungscookie, keine Aufgabe, kein Skript',
  - pruef('… sieben Formulare in einer Sitzung: die juengsten fuenf Aufgaben gelten (E-SR-89)',
  + pruef('… sieben Formulare in einer Sitzung: die juengsten fuenf Aufgaben gelten',
  - pruef('die Aufgabe eines aelteren Reiters derselben Sitzung gilt noch (E-SR-89)',
  + pruef('die Aufgabe eines aelteren Reiters derselben Sitzung gilt noch',
  - pruef('email[], name[], website[], zeit[] → je 200, keine Ausnahme, keine Warnung (F-SR-96)',
  + pruef('email[], name[], website[], zeit[] → je 200, keine Ausnahme, keine Warnung',
  - pruef('Dauer: sechs Lagen je fuenfmal, alle Danke, Spanne der Mediane unter 50 ms (E-P5b-13)',
  + pruef('Dauer: sechs Lagen je fuenfmal, alle Danke, Spanne der Mediane unter 50 ms',
  - abschnitt('12a Passwortnachweis an sieben Stellen — ein Topf (R17-20, F-R17-32)');
  + abschnitt('12a Passwortnachweis an sieben Stellen — ein Topf');
  - 'kdf_upgrade (vorher ohne Topf)' => ['api/kdf_upgrade.php',
  + 'kdf_upgrade (eigener Topf)' => ['api/kdf_upgrade.php',
  - 'Adresswechsel (vorher ohne Topf)' => ['einstellungen.php?t=profil',
  + 'Adresswechsel (eigener Topf)' => ['einstellungen.php?t=profil',
  - 'Kontoloeschung (vorher ohne Topf, F-R17-67)' => ['einstellungen.php?t=profil',
  + 'Kontoloeschung (eigener Topf)' => ['einstellungen.php?t=profil',
  - 'Passwortwechsel (vorher ohne Topf)' => ['einstellungen.php?t=profil',
  + 'Passwortwechsel (eigener Topf)' => ['einstellungen.php?t=profil',
  - abschnitt('12b Ein Anschluss, viele Konten — Anmeldung und Notzugang (R17-22, F-R17-36, -37)');
  + abschnitt('12b Ein Anschluss, viele Konten — Anmeldung und Notzugang');

tools/proben/rollen/probe.php
  - fwrite(STDERR, "Die Matrix hat keine Spalte „frischer Code\" (SR-07).\n");
  + fwrite(STDERR, "Die Matrix hat keine Spalte „frischer Code\".\n");
  - echo "\nFrischer Code: der Umweg ohne ihn (SR-07, E-SR-20)\n";
  + echo "\nFrischer Code: der Umweg ohne ihn\n";
  - echo "\nRollenwechsel auf der Kontoseite (E-P5c-38)\n";
  + echo "\nRollenwechsel auf der Kontoseite\n";
  - echo "\nDer Support mit gültigem Token (E-P5c-14, -40)\n";
  + echo "\nDer Support mit gültigem Token\n";
  - Löschen über konto_loeschen() (Nr. 299)
  + Löschen über konto_loeschen()
  - echo "\nUmleiten nach POST (R4-11, Nr. 250)\n";
  + echo "\nUmleiten nach POST\n";
  - echo "\nBackup-Ziele: Speichern und Nachsehen (F-R4-35, -36)\n";
  + echo "\nBackup-Ziele: Speichern und Nachsehen\n";
  - 'Hostwechsel vergisst den Abdruck und sagt es (F-R4-36)',
  + 'Hostwechsel vergisst den Abdruck und sagt es',
  - 'Nachsehen scheitert: „Auf dem Ziel aufräumen" bleibt an (F-R4-35)',
  + 'Nachsehen scheitert: „Auf dem Ziel aufräumen" bleibt an',
  - echo "\nRiegel mit gültigem Token (R17-20)\n";
  + echo "\nRiegel mit gültigem Token\n";
  - echo "\nAdresswechsel durch die Verwaltung (E-R17-45)\n";
  + echo "\nAdresswechsel durch die Verwaltung\n";
  - echo "\nStatistik-CSV: eine Formel als Modellname (R17-22, F-R17-45)\n";
  + echo "\nStatistik-CSV: eine Formel als Modellname\n";
  - echo "\nZeitraum mit Monat 13 (R17-22, F-R17-44)\n";
  + echo "\nZeitraum mit Monat 13\n";
  - echo "\nSchranken der Verwaltung (KA-03)\n";
  + echo "\nSchranken der Verwaltung\n";
  - 'Konto mit Rechten angelegt: Mail „konto_mit_rechten" an die BetreiberInnen (F-KA-03)',
  + 'Konto mit Rechten angelegt: Mail „konto_mit_rechten" an die BetreiberInnen',
  - 'Kontaktadresse geändert: ein Protokolleintrag, eine Mail an die alte Adresse (F-KA-20)',
  + 'Kontaktadresse geändert: ein Protokolleintrag, eine Mail an die alte Adresse',
  - 'Admin spielt in das Konto einer BetreiberIn ein: abgewiesen (F-KA-21)', 'HTTP ' . $r['code']);
  + 'Admin spielt in das Konto einer BetreiberIn ein: abgewiesen', 'HTTP ' . $r['code']);
  - 'Löschen mit selbst geschicktem Sollwert: der Server bildet ihn, nichts bestätigt (F-KA-21)',
  + 'Löschen mit selbst geschicktem Sollwert: der Server bildet ihn, nichts bestätigt',
  - 'Demo-Konto: Schlüssel erneuern abgewiesen (403 demo), Hülle unverändert (F-KA-41)',
  + 'Demo-Konto: Schlüssel erneuern abgewiesen (403 demo), Hülle unverändert',
  - 'Dienstadresse mit Semikolon: die CSP übernimmt nichts davon (F-KA-28)',
  + 'Dienstadresse mit Semikolon: die CSP übernimmt nichts davon',
  - 'Die Prüfung der Eingabe weist dieselbe Adresse ab, die Vorgabe nicht (F-KA-28)');
  + 'Die Prüfung der Eingabe weist dieselbe Adresse ab, die Vorgabe nicht');
  - 'Link per GET: Seite mit Knopf, Adresse unverändert (F-KA-35)', 'HTTP ' . $r['code'] . ', ' . $adr());
  + 'Link per GET: Seite mit Knopf, Adresse unverändert', 'HTTP ' . $r['code'] . ', ' . $adr());
  - echo "\nMengengrenze an den Web-Wegen (KA-05, F-KA-10)\n";
  + echo "\nMengengrenze an den Web-Wegen\n";
  - 'api/range.php: „2026" gilt, „2026" mit Zeilenumbruch nicht (\\z statt $, F-KA-34)',
  + 'api/range.php: „2026" gilt, „2026" mit Zeilenumbruch nicht (\\z statt $)',
  - 'Demo-Konto: feste Grenze 500 Einsätze / 50 MB (E-KA-32)',
  + 'Demo-Konto: feste Grenze 500 Einsätze / 50 MB',
  - echo "\nCSP-Bericht gedeckelt (KA-05, F-KA-40)\n";
  + echo "\nCSP-Bericht gedeckelt\n";

tools/proben/rueckweg/probe.php
  - echo "== A4. Prüfregeln (E-RW-05)\n";
  + echo "== A4. Prüfregeln\n";
  - 'RW_PRIVAT_RE weist das alte Format ab (edk1:, ohne Kennung; seit Web 27.0.0, KA-07)');
  + 'RW_PRIVAT_RE weist das alte Format ab (edk1:, ohne Kennung)');
  - pruefe($abbruch === 'wirft', 'ein anderer Datenbankfehler bricht ab, statt als „spalten" zu gelten (F-P5c-166)', $abbruch);
  - echo "== A8. Kontopaket und Freigabe ohne das Paar (E-RW-09)\n";
  + pruefe($abbruch === 'wirft', 'ein anderer Datenbankfehler bricht ab, statt als „spalten" zu gelten', $abbruch);
  + echo "== A8. Kontopaket und Freigabe ohne das Paar\n";

tools/proben/schluesselwechsel/probe.php
  - teil('1. Inventar aus den Aufrufern (F-SR-01)');
  + teil('1. Inventar aus den Aufrufern');
  - 'ohne Haken: abgewiesen, config.php unverändert (E-SR-63)', $was);
  + 'ohne Haken: abgewiesen, config.php unverändert', $was);
  - 'neben einer Anteil-Rotation: abgewiesen (E-SR-60)', $was);
  + 'neben einer Anteil-Rotation: abgewiesen', $was);
  - pruefe(false, 'neben einer Anteil-Rotation: abgewiesen (E-SR-60)',
  + pruefe(false, 'neben einer Anteil-Rotation: abgewiesen',
  - 'eine stehende Sperre: abgewiesen mit „seit" und „spätestens … frei", config.php unverändert (F-SR-86)',
  + 'eine stehende Sperre: abgewiesen mit „seit" und „spätestens … frei", config.php unverändert',
  - 'Rücknahme eines halben Griffs: ein fremder server_key lässt server_key_alt stehen, der eigene halbe geht (F-SR-86)',
  + 'Rücknahme eines halben Griffs: ein fremder server_key lässt server_key_alt stehen, der eigene halbe geht',
  - 'server_key_alt = server_key: Lage bereit, kein Wechsel mit sich selbst (F-SR-78)', $zw['stand']);
  + 'server_key_alt = server_key: Lage bereit, kein Wechsel mit sich selbst', $zw['stand']);
  - 'Blatt bei server_key_alt = server_key: keine Kachel „bisheriger" (F-SR-86)',
  + 'Blatt bei server_key_alt = server_key: keine Kachel „bisheriger"',
  - 'Blatt-Marke gelöscht, Grund „serverschluessel" (Nr. 233, E-SR-11)');
  + 'Blatt-Marke gelöscht, Grund „serverschluessel"');
  - 'Mail an jede BetreiberIn mit Passwort (E-SR-62)',
  + 'Mail an jede BetreiberIn mit Passwort',
  - 'Anteil wechseln während des Wechsels: abgewiesen (E-SR-60)', $was);
  + 'Anteil wechseln während des Wechsels: abgewiesen', $was);
  - 'Blatt während des Wechsels: ' . count($sollK) . ' Kacheln, der bisherige mit dem Satz aus E-SR-10',
  + 'Blatt während des Wechsels: ' . count($sollK) . ' Kacheln, der bisherige mit seinem Satz',
  - 'umgehüllt — der Nachweis wartet die Frist ab (E-SR-73), Bedingung 1 zu',
  + 'umgehüllt — der Nachweis wartet die Frist ab, Bedingung 1 zu',
  - 'ein Stück, das wirft: genannt, liegt noch unter A, einmal im Reiter System (F-SR-81)',
  + 'ein Stück, das wirft: genannt, liegt noch unter A, einmal im Reiter System',
  - . 'nicht „mit keinem der beiden" (F-SR-85)',
  + . 'nicht „mit keinem der beiden"',
  - 'nach dem Nachweis ist ein Komplett-Stand vorgemerkt (Q-SR-03), nicht vorher',
  + 'nach dem Nachweis ist ein Komplett-Stand vorgemerkt, nicht vorher',
  - 'das fremd versiegelte Stück: gezählt und genannt, nicht angefasst (E-SR-61)', implode(' · ', $verl));
  + 'das fremd versiegelte Stück: gezählt und genannt, nicht angefasst', implode(' · ', $verl));
  - 'Paket mit kaputtem Teil: verloren genannt, unangetastet — und der Wechsel wurde trotzdem fertig (F-SR-81)');
  + 'Paket mit kaputtem Teil: verloren genannt, unangetastet — und der Wechsel wurde trotzdem fertig');
  - 'Archiv mit fremder Kennung im Namen, unter A versiegelt: umgehüllt und umbenannt (F-SR-81)', $archivDrittNeu);
  + 'Archiv mit fremder Kennung im Namen, unter A versiegelt: umgehüllt und umbenannt', $archivDrittNeu);
  - 'Archiv-Manifest: leere „zeilen"/„gekuerzt" bleiben Objekte (F-SR-81)');
  + 'Archiv-Manifest: leere „zeilen"/„gekuerzt" bleiben Objekte');
  - 'Komplett-Stand über den Wechsel: neu versiegelt, Kopf mit B, ganz unter B, derselbe Inhalt (E-SR-72)',
  + 'Komplett-Stand über den Wechsel: neu versiegelt, Kopf mit B, ganz unter B, derselbe Inhalt',
  - . 'dann wieder nachgewiesen (F-SR-80, F-SR-85)',
  + . 'dann wieder nachgewiesen',
  - 'ein Nachweis ohne Stück: einmal fertig, Bedingung 1 offen, kein zweites „umgehüllt" (F-SR-85)',
  + 'ein Nachweis ohne Stück: einmal fertig, Bedingung 1 offen, kein zweites „umgehüllt"',
  - 'Lage „abweichend" im Wechsel: Zustand bleibt, nach der Reparatur kein zweiter Beginn (F-SR-85)',
  + 'Lage „abweichend" im Wechsel: Zustand bleibt, nach der Reparatur kein zweiter Beginn',
  - 'Karte: Zustand eines anderen Schlüsselpaars („fertig") — „nicht begonnen" und der Knopf dazu (F-SR-87)',
  + 'Karte: Zustand eines anderen Schlüsselpaars („fertig") — „nicht begonnen" und der Knopf dazu',
  - 'Karte über der Decke mitten im ersten Durchgang: „und 3 weitere", Plakette 23 (F-SR-88)',
  + 'Karte über der Decke mitten im ersten Durchgang: „und 3 weitere", Plakette 23',
  - 'Karte und Statuszeile ungezählt: „wird gezählt", nicht „noch 0 von 0" (F-SR-88)',
  + 'Karte und Statuszeile ungezählt: „wird gezählt", nicht „noch 0 von 0"',
  - 'Mail zum Abschluss an jede BetreiberIn, eigener Schlüssel — keine Beginn-Mail überholt (F-SR-82)',
  + 'Mail zum Abschluss an jede BetreiberIn, eigener Schlüssel — keine Beginn-Mail überholt',
  - . 'kein Herunterladen, keine Passphrase, kein Absatz (F-SR-82, F-SR-87)',
  + . 'kein Herunterladen, keine Passphrase, kein Absatz',
  - 'Download dieses Stands: abgewiesen, ohne Eintrag „heruntergeladen" (F-SR-82)',
  + 'Download dieses Stands: abgewiesen, ohne Eintrag „heruntergeladen"',
  - teil('7. Freigabe widerrufen ohne gültige Kennung (Nr. 344)');
  + teil('7. Freigabe widerrufen ohne gültige Kennung');
  - . 'Blatt fällig, Mail für den Mailjob; das Häppchen endet nach dem Beginn (E-SR-74, F-SR-85)',
  + . 'Blatt fällig, Mail für den Mailjob; das Häppchen endet nach dem Beginn',

tools/proben/sitzung/probe.php
  - 'mit irgendeinem Cookie → ende=bindung (keine Übernahme, E-SR-04)', (string)$r['code']);
  + 'mit irgendeinem Cookie → ende=bindung (keine Übernahme)', (string)$r['code']);

tools/proben/spur/probe.php
  - echo "\n Teil 1 — Ausduennung: haelt sie ihre Zusage? (E-S2-05)\n";
  + echo "\n Teil 1 — Ausduennung: haelt sie ihre Zusage?\n";
  - 'Der behaltene Anteil liegt im erwarteten Band (E-S2-05: rund 37 %)',
  + 'Der behaltene Anteil liegt im erwarteten Band (rund 37 %)',

tools/proben/verbindung/probe.php
  - '... und dem Satz aus E-P5a-18');
  + '... und dem vereinbarten Satz');
  - pruefe($ok503 - $ausGrenze === 0, 'Kein 503 aus Gedraengel um dieselbe Zeile (Nr. 210)',
  + pruefe($ok503 - $ausGrenze === 0, 'Kein 503 aus Gedraengel um dieselbe Zeile',

tools/proben/versand/probe.php
  - pruef('Ohne gespeicherten Hostschlüssel sendet der Job nichts und sagt warum (F-KA-09)',
  + pruef('Ohne gespeicherten Hostschlüssel sendet der Job nichts und sagt warum',

tools/proben/wartung/probe.php
  - '6 ... und die vier anderen Betriebsseiten ebenso (F-S8-P-04)',
  + '6 ... und die vier anderen Betriebsseiten ebenso',
  - '6a betrieb_schluesselblatt.php mit BetreiberIn-Sitzung -> 200 (S10/AP3)',
  + '6a betrieb_schluesselblatt.php mit BetreiberIn-Sitzung -> 200',
  - '6b Komplett-Backup offen, mit Balken und Ziele-Karte; die Ziele-Seite leitet um (P5c/AP9, OF-06)',
  + '6b Komplett-Backup offen, mit Balken und Ziele-Karte; die Ziele-Seite leitet um',
  - . 'uebernommen (seit KA-03 kein Uebergang mehr)', 'HTTP ' . $a9a['code']);
  + . 'uebernommen', 'HTTP ' . $a9a['code']);
  - '11a zweitfaktor_notweg.php ohne Sitzung: 200 mit Formular (SR-04)',
  + '11a zweitfaktor_notweg.php ohne Sitzung: 200 mit Formular',
  - . 'bei jedem Update rot (Nr. 140)');
  + . 'bei jedem Update rot');
  - '17 Ausnahmeliste ist genau die aus E-S5W-04 + S8/AP2 + S8/AP4 + Nr. 171 + S10 + P5a/AP8 + P5c/AP9 + SR-07 + SR-04',
  + '17 Ausnahmeliste ist genau die vereinbarte',
  - echo "\n Teil 6 — Migrationen: eine Zaehlweise (Nr. 149)\n";
  + echo "\n Teil 6 — Migrationen: eine Zaehlweise\n";
  - echo "\n Teil 7 — der Torwaechter (E-P5a-20, Nr. 54)\n";
  + echo "\n Teil 7 — der Torwaechter\n";
  - '35 ... und die erste Anfrage zieht sie nach .zustand/ um, mit ihrem Inhalt (F-R17-72)',
  + '35 ... und die erste Anfrage zieht sie nach .zustand/ um, mit ihrem Inhalt',

tools/proben/wartungslauf/probe.mjs
  - st = ortsdaten.gepackt_bauen(P, "spur", "r-format", k, 3, 0, 40) # Fassung 2, Absender das Konto, lückenlos ab 0 (seit KA-07; bis dahin ab 7, die Fassung 1 kannte keine Lücke)
  + st = ortsdaten.gepackt_bauen(P, "spur", "r-format", k, 3, 0, 40) # Fassung 2, Absender das Konto, lückenlos ab 0

tools/proben/wiederherstellung/probe.php
  - echo "\n Teil 1 — Papierkorb aus der Datei (E-S1-04 / E-S1-19)\n";
  + echo "\n Teil 1 — Papierkorb aus der Datei\n";
  - $sag('Loeschzeitpunkt stammt aus dem Lauf, nicht aus der Datei (E-S1-03)',
  + $sag('Loeschzeitpunkt stammt aus dem Lauf, nicht aus der Datei',
  - echo "\n Teil 2 — kaputte Datei kostet nur sich selbst (Nr. 31)\n";
  + echo "\n Teil 2 — kaputte Datei kostet nur sich selbst\n";
  - $sag('q-r2 (unbrauchbare Zeit) wurde uebersprungen, nicht geschrieben (Nr. 31)',
  + $sag('q-r2 (unbrauchbare Zeit) wurde uebersprungen, nicht geschrieben',
  - echo "\n Teil 3 — kein Weg mehr zum halb sichtbaren Einsatz (Nr. 33)\n";
  + echo "\n Teil 3 — kein Weg mehr zum halb sichtbaren Einsatz\n";
  - echo "\n Teil 4 — Schritt 1 der Wiedererkennung (Nr. 34)\n";
  + echo "\n Teil 4 — Schritt 1 der Wiedererkennung\n";
  - echo "\n Teil 5 — Nutzlast 8: Spurkarte und Wiederaufnahme (S2/AP5)\n";
  + echo "\n Teil 5 — Nutzlast 8: Spurkarte und Wiederaufnahme\n";
  - echo "\n Teil 6 — Eine Mengengrenze, zwei Orte (S2/AP5)\n";
  + echo "\n Teil 6 — Eine Mengengrenze, zwei Orte\n";
  - echo "\n Teil 8 — Adminpaket Fassung 3: Rundlauf und Siegel (S2/AP6, S10/AP4)\n";
  + echo "\n Teil 8 — Adminpaket Fassung 3: Rundlauf und Siegel\n";
  - $sag('(F-R17-35) Ein Teil ohne Siegel in einem versiegelten Paket wird abgewiesen',
  + $sag(' Ein Teil ohne Siegel in einem versiegelten Paket wird abgewiesen',
  - $sag('(F-R17-35) ...und der Teilweg des Browsers gibt ihn nicht heraus',
  + $sag(' ...und der Teilweg des Browsers gibt ihn nicht heraus',
  - $sag('(F-R17-35) Gegenprobe: derselbe Teil MIT Siegel geht auf',
  + $sag(' Gegenprobe: derselbe Teil MIT Siegel geht auf',
  - echo "\n Teil 9 — Speichergrenze und Schwellen (S2/AP6)\n";
  + echo "\n Teil 9 — Speichergrenze und Schwellen\n";
  - str_contains((string)$grundG, 'NICHTS'), 'E-S2-14: nie still verdraengt');
  + str_contains((string)$grundG, 'NICHTS'), 'nie still verdraengt');
  - 'ohne sie kann E-S2-15 seine zwei Wege nicht auseinanderhalten');
  + 'ohne sie kann der Auftrag seine zwei Wege nicht auseinanderhalten');
  - echo "\n Teil 10 — Der Auftrag \"Alle sichern\" (S2/AP6)\n";
  + echo "\n Teil 10 — Der Auftrag \"Alle sichern\"\n";
  - $offen11 . ' offen, gebraucht werden 2 — Ueberspringen ist rot (E-PK-46)');
  + $offen11 . ' offen, gebraucht werden 2 — Ueberspringen ist rot');
  - echo "\n Teil 11 — Nutzlast 9: Momentaufnahme und Sperrvermerke (R64 / Nr. 63)\n";
  + echo "\n Teil 11 — Nutzlast 9: Momentaufnahme und Sperrvermerke\n";
  - $sag('Nr. 195: eine unbekannte Geraeteart landet als NULL, nicht als Text',
  + $sag('Eine unbekannte Geraeteart landet als NULL, nicht als Text',
  - $sag('Der urspruengliche Zeitpunkt reist mit (E-R64-12)',
  + $sag('Der urspruengliche Zeitpunkt reist mit',
  - echo "\n Teil 12 — Der Rueckweg, wenn der Server-Anteil weg ist (S10/AP5)\n";
  + echo "\n Teil 12 — Der Rueckweg, wenn der Server-Anteil weg ist\n";
  - $sag('(4) Die Wiederherstellungs-Huelle bleibt offen (E-S10-04)',
  + $sag('(4) Die Wiederherstellungs-Huelle bleibt offen',
  - echo "\n Teil 13 — Eine 11er-Datei mit der Standortauswahl (P5c/AP8, Nr. 168)\n";
  + echo "\n Teil 13 — Eine 11er-Datei mit der Standortauswahl\n";
  - $sag('(3) Der Tag mit Tagesrettungsmittel kommt wie in der Datei zurueck (E8, E-P5c-123)',
  + $sag('(3) Der Tag mit Tagesrettungsmittel kommt wie in der Datei zurueck (der Tag gilt)',
  - $sag('(4) Der Loeschvermerk reist mit (F-S11-52)', count($lv[$rid14] ?? []) === 1
  + $sag('(4) Der Loeschvermerk reist mit', count($lv[$rid14] ?? []) === 1
  - echo "\n Teil 15 — Sperrvermerke ueber Fenstergrenzen (Nr. 386, R17-23)\n";
  + echo "\n Teil 15 — Sperrvermerke ueber Fenstergrenzen\n";
  - echo "\n Teil 16 — Stammdaten durch die Pruefschicht (F-R17-34, R17-23)\n";
  + echo "\n Teil 16 — Stammdaten durch die Pruefschicht\n";
  - echo "\n Teil 17 — Katalogspalten durch die Pruefschicht, keine Notiz im Klartext (KA-05, F-KA-22)\n";
  + echo "\n Teil 17 — Katalogspalten durch die Pruefschicht, keine Notiz im Klartext\n";
  - echo "\n Teil 18 — Fassung 2 ist unlesbar (KA-05, F-KA-40, E-KA-31)\n";
  + echo "\n Teil 18 — Fassung 2 ist unlesbar\n";
  - echo "\n Teil 19 — Die Kennung entscheidet, nicht die Fassungsnummer (GV-02, E-GV-11)\n";
  + echo "\n Teil 19 — Die Kennung entscheidet, nicht die Fassungsnummer\n";
  - $sag('(2) Neue Kennung mit Fassung 1.0.0 im Kopf laesst sich einspielen (F-GV-11)',
  + $sag('(2) Neue Kennung mit Fassung 1.0.0 im Kopf laesst sich einspielen',
  - $sag('(3) Ein Paket mit alter Kennung ist lesbar, aber zu alt — nicht beschaedigt (F-GV-13)',
  + $sag('(3) Ein Paket mit alter Kennung ist lesbar, aber zu alt — nicht beschaedigt',
  - $sag('(7) Ohne Vermerk ist der Stand ueberfaellig, auf beiden Wegen (F-GV-05)',
  + $sag('(7) Ohne Vermerk ist der Stand ueberfaellig, auf beiden Wegen',

tools/proben/zweitfaktor/probe.php
  - echo "== 2b. Datenbankfehler: abbrechen statt stumm (F-P5c-166)\n";
  + echo "== 2b. Datenbankfehler: abbrechen statt stumm\n";
  - pruefe(!totp_an($uid), 'angefangen heißt noch nicht eingeschaltet (E-P5c-54)');
  + pruefe(!totp_an($uid), 'angefangen heißt noch nicht eingeschaltet');
  - 'halbe Anmeldung: API → 401 JSON (E-P5c-53)', $b['code'] . ' ' . substr($b['rumpf'], 0, 80));
  + 'halbe Anmeldung: API → 401 JSON', $b['code'] . ' ' . substr($b['rumpf'], 0, 80));
  - echo "== 5b. Gerät merken (SR-02)\n";
  + echo "== 5b. Gerät merken\n";
  - pruefe(!str_contains($s['rumpf'], 'name="merken"'), 'im Formular des Wiederherstellungscodes kein Haken (E-SR-18)');
  + pruefe(!str_contains($s['rumpf'], 'name="merken"'), 'im Formular des Wiederherstellungscodes kein Haken');
  - 'gesperrtes Konto, gemerktes Gerät: angemeldet — die Sperre trifft es nicht (F-KA-42)',
  + 'gesperrtes Konto, gemerktes Gerät: angemeldet — die Sperre trifft es nicht',
  - echo "== 5c. Frischer Code (SR-07)\n";
  + echo "== 5c. Frischer Code\n";
  - echo "== 5d. Passkeys an der Anlage (SR-09)\n";
  + echo "== 5d. Passkeys an der Anlage\n";
  - echo "== 8. Notzugang der einzigen BetreiberIn (SR-04)\n";
  + echo "== 8. Notzugang der einzigen BetreiberIn\n";
  - 'GET: 200, jede Sitzung bekommt ihren eigenen Namen (E-SR-82)',
  + 'GET: 200, jede Sitzung bekommt ihren eigenen Namen',
  - 'GET schreibt keine Datei ins Anwendungsverzeichnis (E-SR-81)');
  + 'GET schreibt keine Datei ins Anwendungsverzeichnis');
  - 'Protokoll „totp_zurueckgesetzt": weg = notweg, Urheber job (E-SR-86), Text nennt den Notzugang',
  + 'Protokoll „totp_zurueckgesetzt": weg = notweg, Urheber job, Text nennt den Notzugang',

tools/pruefstand/auswahl.py
  - return 'voll:zehner', f'Nebennummer {alt[1]} -> {neu[1]} erreicht {z} (Zehnerregel, E-PU-01)'
  + return 'voll:zehner', f'Nebennummer {alt[1]} -> {neu[1]} erreicht {z} (Zehnerregel)'
  - return MOTOREN_DREI, f"berührt: {', '.join(treffer_stil)} (E-PU-02)"
  - return ('chromium',), 'schmaler Lauf, kein Stylesheet und kein ui.php berührt (E-PU-02)'
  - return ('chromium',), 'Stufe klein (R87, E-DM-08)'
  + return MOTOREN_DREI, f"berührt: {', '.join(treffer_stil)}"
  + return ('chromium',), 'schmaler Lauf, kein Stylesheet und kein ui.php berührt'
  + return ('chromium',), 'Stufe klein'
  - return 'drei', 'Stufe klein (E-PK-14)'
  + return 'drei', 'Stufe klein'
  - return 'zehn', f"berührt: {', '.join(treffer_stil)} (E-PU-03)"
  - return 'fuenf', 'schmaler Lauf (E-PU-03, -11)'
  + return 'zehn', f"berührt: {', '.join(treffer_stil)}"
  + return 'fuenf', 'schmaler Lauf'
  - return 'wird nie geerbt (Nr. 267, F-S11-48)'
  + return 'wird nie geerbt'
  - return f'der Prüfstand selbst ist berührt ({t[0]}, E-PU-18)'
  + return f'der Prüfstand selbst ist berührt ({t[0]})'
  - return f'das Werkzeug der Probe ist berührt ({t[0]}, E-PU-18)'
  + return f'das Werkzeug der Probe ist berührt ({t[0]})'
  - ('erbe: Prüfstand berührt -> misst (E-PU-18)', e('jobprobe', ['tools/pruefstand/pruefen.sh']) is not None),
  - ('erbe: Werkzeug aus dem Aufruf berührt -> misst (E-PU-18)',
  + ('erbe: Prüfstand berührt -> misst', e('jobprobe', ['tools/pruefstand/pruefen.sh']) is not None),
  + ('erbe: Werkzeug aus dem Aufruf berührt -> misst',
  - help='schmal oder voll:… mit Grund (E-PU-01); braucht --stufe')
  + help='schmal oder voll:… mit Grund; braucht --stufe')
  - help='die Engines der Browserproben mit Grund (E-PU-02); braucht --stufe und --umfang')
  + help='die Engines der Browserproben mit Grund; braucht --stufe und --umfang')
  - help='welche Proben vom Vorgänger erben (E-PU-13), je Zeile Name und Baum; braucht --stufe und --umfang')
  + help='welche Proben vom Vorgänger erben, je Zeile Name und Baum; braucht --stufe und --umfang')
  - help='Breitensatz und Seiten des Bilderlaufs mit Grund (E-PU-03, -04); braucht --stufe und --umfang')
  + help='Breitensatz und Seiten des Bilderlaufs mit Grund; braucht --stufe und --umfang')

tools/pruefstand/bericht.py
  - f"sagen, ob der Bericht zu diesem Stand gehört (F-KA-24).")
  + f"sagen, ob der Bericht zu diesem Stand gehört.")
  - 'keine lesbare WEB_VERSION — gemessen wird dann gegen nichts (F-PK-30).')
  + 'keine lesbare WEB_VERSION — gemessen wird dann gegen nichts.')
  - schlecht.append(f"Probe „{name}\" ist nicht gemessen — Überspringen ist rot (E-KH-12).")
  + schlecht.append(f"Probe „{name}\" ist nicht gemessen — Überspringen ist rot.")
  - f"(E-PU-04: eine geteilte Datei oder der volle Lauf heißt alle Seiten).")
  + f"(eine geteilte Datei oder der volle Lauf heißt alle Seiten).")
  - schlecht.append('Der Bericht nennt keinen Umfang — „umfang=" fehlt (E-PU-01).')
  + schlecht.append('Der Bericht nennt keinen Umfang — „umfang=" fehlt.')
  - f"— geerbt wird nur vom direkten Vorgänger (E-PU-13).")
  + f"— geerbt wird nur vom direkten Vorgänger.")
  - schlecht.append(f"„{n}\" durfte nicht erben: {f} (E-PU-13).")
  + schlecht.append(f"„{n}\" durfte nicht erben: {f}.")
  - melde(f" Geerbt vom Vorgänger (Lage 8 nachgerechnet): {', '.join(erbe)} (E-PU-13).")
  + melde(f" Geerbt vom Vorgänger (Lage 8 nachgerechnet): {', '.join(erbe)}.")
  - f"Einzelheiten im Lauf des Prüfstands (E-PU-05).")
  + f"Einzelheiten im Lauf des Prüfstands.")
  - faelle.append(('rot (1b) — Baum des Commits nicht ermittelbar (F-KA-24)',
  + faelle.append(('rot (1b) — Baum des Commits nicht ermittelbar',
  - melde(f'HINWEIS: {p} neu erzeugt — die Änderung gehört in den Commit (E-PU-07)')
  + melde(f'HINWEIS: {p} neu erzeugt — die Änderung gehört in den Commit')
  - s.add_argument('--basis', help='Flächen aus Berührung und Bau ableiten (F-PK-34)')
  + s.add_argument('--basis', help='Flächen aus Berührung und Bau ableiten')
  - e = u.add_parser('erzeugen', help='Design.md und Pruefablauf.md 4 neu erzeugen, Änderung als HINWEIS (E-PU-07)')
  + e = u.add_parser('erzeugen', help='Design.md und Pruefablauf.md 4 neu erzeugen, Änderung als HINWEIS')

tools/pruefstand/pruefen.sh
  - && zeile "Server wieder auf $WURZEL_VORHER (Nr. 490)" \
  + && zeile "Server wieder auf $WURZEL_VORHER" \
  - [ "$GEGEN" = staging ] && melde "Gegen die Prüfanlage — NUR LESEND (E-PK-29)"
  + [ "$GEGEN" = staging ] && melde "Gegen die Prüfanlage — NUR LESEND"
  - zeile "erbt $name — grün im Bericht von HEAD, Baum ${ERBE[$name]} (E-PU-13)"
  + zeile "erbt $name — grün im Bericht von HEAD, Baum ${ERBE[$name]}"
  - [ "$WIEDERHOLT" -gt 0 ] && zeile "$WIEDERHOLT Wiederholungen in WebKit (Seitenwechsel oder Neuanmeldung) — im Prüfdokument nennen (E-DM-10)"
  + [ "$WIEDERHOLT" -gt 0 ] && zeile "$WIEDERHOLT Wiederholungen in WebKit (Seitenwechsel oder Neuanmeldung) — im Prüfdokument nennen"

tools/quelltext/bestand.py
  - f'Backlog-Nummer (E-BR-07), keine Befund-Kennung und kein Kürzel')
  + f'Backlog-Nummer, keine Befund-Kennung und kein Kürzel')
  - f'{", ".join(sorted(LOSE_ERLAUBT))} (E-BR-03 (4))'))
  + f'{", ".join(sorted(LOSE_ERLAUBT))}'))
  - f'auswahl.py oder erzeugen-doku stürzt daran ab (F-BR-19)'))
  + f'auswahl.py oder erzeugen-doku stürzt daran ab'))
  - melde(f'HINWEIS: {r} · {t} [{k}] — hält nicht auf (E-PU-07)')
  + melde(f'HINWEIS: {r} · {t} [{k}] — hält nicht auf')
  - ('form — Unteranleitung mit 41 Zeilen (E-BR-04)', 'form-zeilen', _auf('tools/werkzeug/unter/LIESMICH.md', 41)),
  + ('form — Unteranleitung mit 41 Zeilen', 'form-zeilen', _auf('tools/werkzeug/unter/LIESMICH.md', 41)),
  - ('anlass — Befund-Kennung statt Backlog-Nummer (E-BR-07)', 'anlass-keine-nummer',
  + ('anlass — Befund-Kennung statt Backlog-Nummer', 'anlass-keine-nummer',
  - ('selbst — Selbstprobe hinter --probe (wie textprobe bis BR-05)', 'selbst-probe-schalter',
  + ('selbst — Selbstprobe hinter --probe (falsche Reihenfolge)', 'selbst-probe-schalter',
  - ('selbst — PHP-Kommentar zitiert den Schalter (bis BR-05 grün)', 'selbst-ohne-auswertung',
  + ('selbst — PHP-Kommentar zitiert den Schalter (zählt nicht)', 'selbst-ohne-auswertung',
  - ('ablauf — Muster ohne id (der KeyError aus F-BR-19)', 'ablauf-muster-felder', _json(lambda a: a['muster'][1].pop('id'))),
  + ('ablauf — Muster ohne id (KeyError)', 'ablauf-muster-felder', _json(lambda a: a['muster'][1].pop('id'))),

tools/quelltext/csp.php
  - . "laesst sie zu (E-P5a-32). Sie steht da, damit ein Wachsen auffaellt.\n";
  + . "laesst sie zu. Sie steht da, damit ein Wachsen auffaellt.\n";

tools/quelltext/dokumente.py
  - FASSUNGSGESCHICHTE = {'server/version.php', 'android/version.properties'}
  - return sorted(f for f in dateien if f.startswith(CODE) and not f.endswith('.md')
  - and f not in FASSUNGSGESCHICHTE)
  + return sorted(f for f in dateien if f.startswith(CODE) and not f.endswith('.md'))
  - 'server/version.php': '<?php\n// Damals Technik' + '.md 9.9.\n', 'server/sym/a.svg': '', 'server/sym/b.svg': '', 'server/sym/c.svg': '',
  + 'server/sym/a.svg': '', 'server/sym/b.svg': '', 'server/sym/c.svg': '',

tools/quelltext/druckblatt.py
  - 'ein Formular schickt an ein Druckblatt (F-KA-01)'))
  + 'ein Formular schickt an ein Druckblatt'))
  - 'ein Abruf mit einem Druckblatt als Ziel (F-KA-01)'))
  + 'ein Abruf mit einem Druckblatt als Ziel'))
  - befunde.append((rel, 'lesen', f'liest einen Anfragewert ({m.group(0)}) (F-KA-36)'))
  + befunde.append((rel, 'lesen', f'liest einen Anfragewert ({m.group(0)})'))
  - ('ein Formular an notfallblatt.php (F-KA-01)',
  + ('ein Formular an notfallblatt.php',
  - ('notfallblatt.php liest post_text (F-KA-01)',
  + ('notfallblatt.php liest post_text',
  - ('codeblatt.php liest $_POST (F-KA-36)',
  + ('codeblatt.php liest $_POST',

tools/quelltext/fremdsummen.py
  - + (' — passt nur mit Windows-Zeilenenden (F-R17-50)' if crlf else '')))
  + + (' — passt nur mit Windows-Zeilenenden' if crlf else '')))
  - ('die Summe des Originals mit CRLF, abgelegt mit LF (F-R17-50)',
  + ('die Summe des Originals mit CRLF, abgelegt mit LF',
  - ('eine Datei ohne Herkunftskopf (F-R17-51)',
  + ('eine Datei ohne Herkunftskopf',
  - ('server/vendor: eine Datei geändert (F-KA-26)',
  + ('server/vendor: eine Datei geändert',
  - ('Wrapper-JAR getauscht (F-KA-26)', server(**{WRAPPER: jar + b'x'}), 1),
  + ('Wrapper-JAR getauscht', server(**{WRAPPER: jar + b'x'}), 1),

tools/quelltext/pysyntax.py
  - ('eine ungültige Escape-Folge übersetzt nur mit Warnung (Nr. 318)',
  + ('eine ungültige Escape-Folge übersetzt nur mit Warnung',

tools/quelltext/schranken.py
  - befunde.append((rel, 'waechter', 'kein Wächter in den ersten fünf Zeilen (F-KA-23)'))
  + befunde.append((rel, 'waechter', 'kein Wächter in den ersten fünf Zeilen'))
  - befunde.append((f'{rel}:{i}', 'anker', '`$` ohne `D` — `\\z` (F-KA-34)'))
  + befunde.append((f'{rel}:{i}', 'anker', '`$` ohne `D` — `\\z`'))
  - befunde.append(('server/.htaccess', 'htaccess', 'sperrt _lib/_teile/_dialog.php nicht (F-KA-23)'))
  + befunde.append(('server/.htaccess', 'htaccess', 'sperrt _lib/_teile/_dialog.php nicht'))
  - befunde.append(('server/.htaccess', 'htaccess', 'sperrt migrations/ nicht (F-KA-38)'))
  + befunde.append(('server/.htaccess', 'htaccess', 'sperrt migrations/ nicht'))

tools/quelltext/textprobe.py
  - ("Klasse `zusage`: der alte Wortlaut aus F-R17-58 ist rot (beide Muster)",
  + ("Klasse `zusage`: der alte Wortlaut ist rot (beide Muster)",
  - "beschreibung": "Was am Tag der Einfuehrung schon dastand (E-PK-08). "
  + "beschreibung": "Was am Tag der Einfuehrung schon dastand. "

tools/referenzdatensatz/browser/demo_fassung2.mjs
  - + `${nach.geaendert ? 'GESETZT — der Reset käme in 30 Minuten (Nr. 459)' : 'nicht gesetzt'}`);
  + + `${nach.geaendert ? 'GESETZT — der Reset käme in 30 Minuten' : 'nicht gesetzt'}`);

tools/referenzdatensatz/browser/demo_pruefen.mjs
  - + `(wieder ab ${bremseBis} Uhr, E-P1-20). ${erwartungen} Erwartungen `
  + + `(wieder ab ${bremseBis} Uhr). ${erwartungen} Erwartungen `

tools/referenzdatensatz/einspielen/einspielen.py
  - f"Diensttagen ohne Art (E-P1-11).")
  + f"Diensttagen ohne Art.")
  - f"{probe} — erwartet war 409 alles (F-RD-09)")
  + f"{probe} — erwartet war 409 alles")
  - raise RuntimeError(f"{e['ref']}: nach dem Ausblenden kein Punkt (F-RD-08)")
  + raise RuntimeError(f"{e['ref']}: nach dem Ausblenden kein Punkt")

tools/referenzdatensatz/einspielen/messprotokoll.py
  - **Vorarbeit zu R19** (E-P1-14). Bemessungsgrundlage für den P5-Entwurf einer
  + **Vorarbeit zu R19**. Bemessungsgrundlage für den P5-Entwurf einer

tools/referenzdatensatz/fixture/riegelprobe.php
  - echo "Riegelprobe — der Huellen-Riegel in fixture/erzeugen.php (S10/AP5, RD-01)\n\n";
  + echo "Riegelprobe — der Huellen-Riegel in fixture/erzeugen.php\n\n";
  - pruef('4 Auch eine `edka2:`-Wiederherstellungs-Huelle wird abgewiesen (E-S10-04)',
  + pruef('4 Auch eine `edka2:`-Wiederherstellungs-Huelle wird abgewiesen',

tools/referenzdatensatz/quelldaten/pruefen.py
  - ("Spurfälle", "Übungssegment auf Stufe 2 (P-S11-30)", ["uebung-stufe-2"]),
  + ("Spurfälle", "Übungssegment auf Stufe 2", ["uebung-stufe-2"]),
  - f"— eine zweite Wahrheit (E-DA-09)")
  + f"— eine zweite Wahrheit")
  - f"in den Quelldaten stehen (E-DA-11): {auftraege} Auftraege, "
  + f"in den Quelldaten stehen: {auftraege} Auftraege, "
  - f"{wo}: Uebungssegmente liegen auf Stufe 1 oder 2 (E-RD-12)")
  + f"{wo}: Uebungssegmente liegen auf Stufe 1 oder 2")
  - f"realer Name {name!r} kommt in den Quelldaten vor (E-P1-02)")
  + f"realer Name {name!r} kommt in den Quelldaten vor")

tools/referenzdatensatz/vergleich/kreislauf.py
  - f"einen echten Mailserver. Anlass: Nr. 450, KA-06b-3.")
  + f"einen echten Mailserver. Anlass: Nr. 450.")
  - f"--jobs-token (Backlog Nr. 219).")
  + f"--jobs-token.")

tools/referenzdatensatz/vergleich/lesen.py
  - "nicht mehr gelesen (S11-12, E-S11-85)")
  + "nicht mehr gelesen")

tools/sandbox/aufbauen.sh
  - // Geschrieben von tools/sandbox/aufbauen.sh (E-AR-13). Nur Arbeitsumgebung.
  + // Geschrieben von tools/sandbox/aufbauen.sh. Nur Arbeitsumgebung.

tools/sandbox/hochfahren.sh
  - zeile "Der Server bediente $fremd — neu gestartet für $eigen (Nr. 490)."
  + zeile "Der Server bediente $fremd — neu gestartet für $eigen."

tools/schemaprobe/probe.php
  - pruefe('Lauf 1: der Tag mit Tagesrettungsmittel hat die Rollen der Luft (Nr. 169)',
  + pruefe('Lauf 1: der Tag mit Tagesrettungsmittel hat die Rollen der Luft',
  - sag('FALL 6 — days.created_at aus started_at, gekappt (Nr. 158)');
  + sag('FALL 6 — days.created_at aus started_at, gekappt');
  - pruefe('A: ... und Konto und Datensatz (E-S11-83)',
  + pruefe('A: ... und Konto und Datensatz',
  - pruefe('A: eine Protokollzeile haelt die Freigabe fest (E-S11-82)', $prot7 === 1, $prot7 . ' Zeilen');
  + pruefe('A: eine Protokollzeile haelt die Freigabe fest', $prot7 === 1, $prot7 . ' Zeilen');
  - sag('FALL 8 — Liste der faelligen Spuren (Nr. 458)');
  + sag('FALL 8 — Liste der faelligen Spuren');

tools/screenshots/aufnehmen.mjs
  - ? `kein Weg zum Wartungsmodus auf ${BASIS} — --jobs-token fehlt (Nr. 220)`
  + ? `kein Weg zum Wartungsmodus auf ${BASIS} — --jobs-token fehlt`
  - { nr: 3, soll: 'fehler', grund: 'eigener Server, Symbol zurueckgesetzt (Nr. 176)',
  + { nr: 3, soll: 'fehler', grund: 'eigener Server, Symbol zurueckgesetzt',
  - { nr: 4, soll: 'fehler', grund: 'eigener Server, Stylesheet abgeschnitten (Nr. 176)',
  + { nr: 4, soll: 'fehler', grund: 'eigener Server, Stylesheet abgeschnitten',
  - { nr: 5, soll: 'fehler', grund: 'eigener Server, Abruf abgeraeumt (Nr. 176)',
  + { nr: 5, soll: 'fehler', grund: 'eigener Server, Abruf abgeraeumt',
  - { nr: 16, soll: 'rauschen', grund: 'Firefox: Schriftabruf vom nächsten Laden abgebrochen (NS_BINDING_ABORTED, F-DM-08)',
  + { nr: 16, soll: 'rauschen', grund: 'Firefox: Schriftabruf vom nächsten Laden abgebrochen (NS_BINDING_ABORTED)',
  - + `${gesamtAusbruch} außerhalb von main.inhalt (Nr. 225)`);
  + + `${gesamtAusbruch} außerhalb von main.inhalt`);
  - console.log(`Seitenregeln (Nr. 530): ${regelKarten} Karten auf Sätze, ${regelKanten} Aufnahmen auf die rechte Kante geprüft · `
  + console.log(`Seitenregeln: ${regelKarten} Karten auf Sätze, ${regelKanten} Aufnahmen auf die rechte Kante geprüft · `

tools/screenshots/kontrast.py
  - 'nichts allein. Die Spur in Linie ist die freigegebene Form (M-R4-24).'),
  + 'nichts allein. Die Spur in Linie ist die freigegebene Form.'),
  - 'Linie unter der Kopfleiste im Dark Mode (Board MA-03): Sie trennt '
  + 'Linie unter der Kopfleiste im Dark Mode: Sie trennt '
  - 'die bleibt im Dark Mode hell (E-MA-14). Dunkelblau auf blau 100 11,26:1.'),
  + 'die bleibt im Dark Mode hell. Dunkelblau auf blau 100 11,26:1.'),
  - 'Kartenknoepfe, im Dark Mode hell wie die Karte (E-MA-14, E-OF-29).'),
  + 'Kartenknoepfe, im Dark Mode hell wie die Karte.'),

tools/spaltenregister/pruefen.php
  - 'final' => 'Steht im Kopf des Aufrufs: Dateiwert oder Bestandswert (Nr. 28).',
  + 'final' => 'Steht im Kopf des Aufrufs: Dateiwert oder Bestandswert.',
  - . 'Ortszeit), aus started_at — Schritt 15 AP9b, E-ZE-32. '
  + . 'Ortszeit), aus started_at. '

tools/steuerung/nummern.py
  - f'nehmen (Spanne im Kopf von docs/Backlog.md, E-SD-21)')
  + f'nehmen (Spanne im Kopf von docs/Backlog.md)')
  - ('offener Merge: was main mitbringt, ist nicht neu (Nr. 352)', set(),
  + ('offener Merge: was main mitbringt, ist nicht neu', set(),

tools/stilvergleich/stilvergleich.js
  - console.log(ohneBox + ' davon im Inhalt eines geschlossenen <details> — Layoutmaße als „(ohne Box)" verglichen (Nr. 393)');
  + console.log(ohneBox + ' davon im Inhalt eines geschlossenen <details> — Layoutmaße als „(ohne Box)" verglichen');
  - '# (Nr. 330). Die naechste Gestaltungsaenderung schreibt sie neu.', ''];
  + '# Die naechste Gestaltungsaenderung schreibt sie neu.', ''];

tools/uhr-pruefstand/pruefstand.sh
  - [ -n "$soll" ] || fehler "Fuer SDK $SDK_VERSION steht keine Pruefsumme in SDK_SHA256 — ungeprueft wird nicht entpackt (F-R17-20)"
  + [ -n "$soll" ] || fehler "Fuer SDK $SDK_VERSION steht keine Pruefsumme in SDK_SHA256 — ungeprueft wird nicht entpackt"
  - je Geraet laden, Tastenfolge fahren (Nr. 92,
  + je Geraet laden, Tastenfolge fahren (
  - kryptoreihe <liste> Krypto-Probe (S11-02) fuer alle Geraete der Liste uebersetzen
  + kryptoreihe <liste> Krypto-Probe fuer alle Geraete der Liste uebersetzen

tools/uhr-pruefstand/rundlauf/pruefen.php
  - 'Hoehe: 4500,5 m -> 4501 (ueber 3276 m, F-S11-64), -12,5 -> -13, keine -> -32768');
  + 'Hoehe: 4500,5 m -> 4501 (ueber 3276 m), -12,5 -> -13, keine -> -32768');

tools/uhr-pruefstand/rundlauf/rundlauf.sh
  - melde "Schrumpfen (F-R17-52): was meldet die Uhr?"
  + melde "Schrumpfen: was meldet die Uhr?"

tools/uhr-pruefstand/syncseite/syncseite.sh
  - "venu3s|6|Koppeln: Action halten|6|im Bild ganz lesbar; „… halten“ wie ueberall auf der Uhr (E-BR6-17)"
  - "venu3s|7|Koppeln: Action halten|6|im Bild ganz lesbar; „… halten“ wie ueberall auf der Uhr (E-BR6-17)"
  + "venu3s|6|Koppeln: Action halten|6|im Bild ganz lesbar; „… halten“ wie ueberall auf der Uhr"
  + "venu3s|7|Koppeln: Action halten|6|im Bild ganz lesbar; „… halten“ wie ueberall auf der Uhr"

tools/zaehlung/zaehlen.php
  - printf("%-5s %-8s %5s %5s %5s %-6s %s\n", 'Zeile', 'Paket', 'Start', 'Ist', 'Decke', 'Lage', 'Beschreibung');
  + printf("%-5s %5s %5s %5s %-6s %s\n", 'Zeile', 'Start', 'Ist', 'Decke', 'Lage', 'Beschreibung');
  - printf("%-5s %-8s %5d %5d %5d %-7s %s\n",
  - $z['kennung'], $z['paket'], $z['start'], $m['treffer'], $decke, $lage, $z['beschreibung']);
  + printf("%-5s %5d %5d %5d %-7s %s\n",
  + $z['kennung'], $z['start'], $m['treffer'], $decke, $lage, $z['beschreibung']);
  - echo "Eine Decke wird nicht angehoben, ohne dass es im Konzept steht (E-ZE-24).\n";
  + echo "Eine Decke wird nicht angehoben, ohne dass es im Konzept steht.\n";

Geaenderte Zeilen: 454
```
