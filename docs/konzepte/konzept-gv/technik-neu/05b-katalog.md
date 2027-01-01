### Was verschlossen ist und was nicht {#katalog}

Diese Liste ist die vollständige Auskunft darüber, was ein Datenbankabzug zeigt. Wer ein Feld verschließt, ergänzt sie,
`CLAUDE.md` Abschnitt 4 und `tools/quelltext/kennzeichnung-soll.md`; der Riegel `kennzeichnung` prüft das Schloss an jeder
Stelle.

**Im `pat_blob`** (Inhaltsschlüssel, nur im Browser):

| Schlüssel | Inhalt |
|---|---|
| `last`, `first`, `dob` | Name, Geburtsdatum |
| `age` | Alter, nur wenn es nicht aus `dob` folgt |
| `dx`, `mission_no` | Diagnose, Einsatznummer |
| `loc.addr`, `.lat`, `.lon` | Einsatzort |
| `site_desc` | Beschreibung des Einsatzorts |
| `start.addr`, `.lat`, `.lon` | manueller Abfahrtort |
| `transport_dest.addr`, `.lat`, `.lon` | Transportziel |
| `ortshoehe` | Höhe des Einsatzorts, im Browser gerechnet |
| `notes` | Notizen des Einsatzes |

Ein fehlender Schlüssel heißt „keine Angabe"; `__CLEAR__` löscht den Block. Über den Feldkatalog (`'store' => 'pat'`)
kommen `notes` und `transport_dest`, die übrigen stehen fest in `einsatz_form.php`.

**In der Gerätehülle** (öffentlicher Kontoschlüssel, §geraetehuelle): GPS-Punkte (`track_stuecke.huelle`), dazu in
`missions.ort_huelle` die Koordinate jeder Phase und der Reanimationsverlauf.

**Im Klartext,** weil der Server damit filtert, sortiert und zählt:

- Zeiten und Nummern der Phasen; von den GPS-Stücken Nummern, Punktzahl, Zeitraum und Stufe; Strecke und Anstieg,
- Notizen des Diensttags (`days.notes`), Besatzungsnamen, Rettungsmittel, Standort,
- Schockraum, Transportart, Winde und die übrigen Merkmale,
- die Freitexte „Namen / Infos" der Bergwacht (`bw_info`), „Weitere NotärztIn" (`other_ema`), „Weitere Rettungsmittel",
- Koordinaten der Stammdaten (Standorte, Transportziele) und ihre Kopie am Diensttag.

Jedes Freitextfeld davon trägt „Klartext — keine Patientendaten". Über die Zeiten findet einen Einsatz, wer weiß, wann er
war; Ort, Aufzeichnung, Klinik und Reanimation findet er nicht.

**An Dritte** geht beim Tippen die Adresse und beim Wählen auf der Karte die Koordinate (Adresssuche, §geocoder), außerdem
der Kartenausschnitt an die Kartendienste. Der Dienst sieht Ort, Zeit und IP-Adresse, aber keine Person.

**Klartext außerhalb der Datenbank** gibt es an drei Stellen: der Dump, während ein Komplett-Backup entsteht
(`sicherungen/komplett/.bau-…`; ein Abbruch räumt ihn, spätestens der nächste Aufräumlauf), der Setz-Link im Zugriffslog
und in der Sitzungsdatei bis zur Einlösung, und derselbe Link auf der Kontoseite, wenn die Mail nicht hinausging.

### Altbestand verschließen {#anheben}

Wandert ein Feld aus einer Klartextspalte in den Block, kann nur der Browser es umziehen. `api/pat_anheben.php` ist das
Muster: GET liefert bis zu 200 Einsätze mit Klartext, POST nimmt die neuen Blöcke und leert die Spalte; `unlock.js` stößt
es nach jedem Entsperren im Hintergrund an. Dabei gilt:

- Das `UPDATE` verlangt, dass der Block noch der gelesene ist (`pat_blob <=> ?`), sonst überschriebe ein zweites Fenster
  eine frische Änderung.
- `uhr_gesperrt` und `edited` bleiben unberührt, sonst nähme der Lauf keinem Gerät mehr Daten ab.
- Steht im Block schon ein Wert, gewinnt er. Ein Block, der nicht aufgeht, bleibt samt Klartext, wie er ist.
- Ein Merker „erledigt" wird nicht gespeichert; er wäre falsch, sobald wieder Klartext hereinkommt.

**Größe des Blocks:** 40 bis 60 000 Zeichen (`PAT_BLOB_MIN`, `PAT_BLOB_MAX`). Kürzer kann ein gültiger nicht sein; ohne
Obergrenze schnitte die Spalte ihn ab, und er wäre für immer unlesbar.
