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
