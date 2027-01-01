### Schlüsselpaar des Kontos {#kontopaar}

Uhr und Handy müssen verschließen können, ohne lesen zu können. Dafür hat jedes Konto ein Paar auf P-256.

| Teil | Ablage |
|---|---|
| öffentlich | `users.kp_oeffentlich`, **versiegelt** mit dem Serverschlüssel, damit ihn niemand in der Datenbank austauscht |
| privat | `users.kp_privat`, unter dem Inhaltsschlüssel |

Es entsteht still nach der Anmeldung (`kontopaar.js`, `api/kontopaar.php`) und verlangt den Nachweis des Passworts, denn wer es
ablegt, bestimmt, für wen die Geräte verschließen. Auf späteren Seiten gilt zehn Minuten lang eine Marke der Sitzung. Ersetzt
wird es nie, sonst wäre alles darunter verloren. Geht das Siegel nicht auf, bekommt kein Gerät den Schlüssel. Der Browser
vergleicht beim Entsperren beide Teile und meldet eine Abweichung im Protokoll, ebenso eine Hülle, die nicht aufgeht, mit
Art und Grund, nie mit Inhalt.

### Gerätehülle {#geraetehuelle}

GPS-Daten, Orte der Phasen und Reanimation verschließt das Gerät vor dem Senden. Format, Prüfvektoren und Begründung stehen
im Kopf von `tools/proben/huelle/referenz.py` **und nur dort**, der Transport in `JSON-Vertrag.md` 3.4.

| Was | Spalte | Klartext daneben |
|---|---|---|
| Stück der GPS-Daten | `track_stuecke.huelle` | Nummern, Punktzahl, Zeitraum, Stufe |
| Einsatzhülle (Orte, Reanimation) | `missions.ort_huelle` | Nummer und Zeit der Phasen |

- `ingest.php` weist Ortsdaten im Klartext ganz ab (`400 klartext`). Was er quittiert, löscht das Gerät.
- **Der Server kann weder öffnen noch verschließen**; die Bibliothek dafür liegt nur bei den Proben.
- Die Einsatzhülle geht mit der Phasenliste und wird mit ihr ersetzt.
- Geöffnet wird nur über `EdOrtsdaten` (`ortsdaten.js`). Das Einsatzformular verschließt die Hülle bei jedem Speichern neu und
  verweigert, wenn es die alte nicht öffnen kann, sonst gingen Orte und Reanimation verloren. Weichen die Phasenzeiten des
  Browsers von denen des Servers ab, wird nichts gespeichert.
- Zielklinik und Ortshöhe liegen im `pat_blob`; die Ortshöhe rechnet der Browser aus der Spur.

### Bindung und Herkunft {#bindung}

Verschlüsselt allein reicht nicht: Wer die Datenbank beschreibt, könnte Blöcke zwischen Einsätzen tauschen, alte Stände
zurücklegen oder Gerätedaten erfinden. Dagegen stehen drei Dinge (Format: `referenz_inhalt.py`, `referenz.py`):

- **Bindung.** `edk2:` trägt Konto, Datensatz und Zweck als Zusatzdaten (`inhalt2.js`).
- **Standbuch.** `standbuch.js` führt je Datensatz den Zähler, verschlüsselt in 16 Blättern (`stand_blaetter`, dazu
  IndexedDB). Ein Block mit kleinerem Zähler ist zurückgelegt. Datensatz und Blatt gehen in **einer** Anfrage und
  Transaktion, sonst `409 blatt`. Eine Wiederherstellung liest ohne Standbuch und schreibt mit neuem Zähler.
- **Herkunft.** Eine Hülle weist nach, welches Gerät sie schrieb (`huelle2.js`). Beim Umdatieren eines Tags rechnet der Browser
  den Versatz selbst und trägt ihn ein, sonst passten die gebundenen Zeiten nicht mehr.

Befunde zeigt die Einsatzansicht: `zurueckgelegt` und `ohne-herkunft` rot, `offen-nach-schluss` und `uhrzeit-pruefen` gelb. Ob
eine Fassung verlangt wird, steht im Skript und kommt nicht vom Server.

**Der Vergleichswert der Kopplung** schließt die Lücke, dass der öffentliche Schlüssel vom Server kommt. Das Gerät schickt beim
`start` seinen Schlüssel und eine Zusage; erst danach zieht der Browser seine Zufallszahl. Beide rechnen sechs Ziffern, und
ein Mensch vergleicht sie. Abgeschlossen wird, wenn beide Seiten zugestimmt haben; „Wert ist anders" bricht ab.

- **Das Gerätebuch** führt der Browser. Er trägt ein Gerät ein, **bevor** er „Wert stimmt" an den Server meldet; erst dann
  nimmt der Eingang dessen Hüllen an. Geht das Buch nicht auf, holt er nichts vom Server, sondern legt die eigene Fassung
  zurück oder beginnt ein leeres und bittet, die Geräte neu zu verbinden.
- **Eine Lücke in der Spur braucht einen Vermerk im Standbuch.** Schneiden, Löschen und Einspielen tragen ihn ein, sonst gilt die
  Spur als beschädigt. Ein Vermerk erklärt eine Lücke, er blendet nichts aus.
- Viele Hüllen auf einmal (Export, Backup) öffnet `EdOrtsdaten.fuerViele()`; das Standbuch schreibt dabei gesammelt.
