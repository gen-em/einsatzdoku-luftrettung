## Verschlüsselung {#verschluesselung}

Gegen wen das hält und gegen wen nicht, steht in `Bedrohungsmodell.md`. Hier steht, wie es gebaut ist.

### Schlüssel und Hüllen {#schluessel}

Der Browser leitet beim Anmelden per PBKDF2-SHA256 aus Passwort und `kdf_salt` 64 Byte ab: eine **Hälfte** für den
Datenschlüssel und ein **Anmelde-Token**, das den Server statt des Passworts erreicht. Weniger als 310 000 Runden oder
ein Salz, das nicht aus 32 Hexzeichen besteht, nimmt er nicht an.

```
kontoAnteil    = HMAC-SHA256( kdf_anteil, "konto:"   + users.id )
Datenschlüssel = HKDF-SHA256( ikm = Hälfte, salt = kontoAnteil, info = "edka1|dk" )
pfeffer        = HMAC-SHA256( kdf_anteil, "pfeffer:" + users.id )
password_hash  = "pf1:" + Kennung des Anteils + ":" + bcrypt( HMAC-SHA256( pfeffer, Token ) als Hex )
```

- **Inhaltsschlüssel:** 256 Bit Zufall je Konto, nicht vom Passwort abgeleitet. Ein Passwortwechsel erneuert nur die
  Hülle, kein Datensatz wird neu verschlossen.
- **Zwei Hüllen in `users`:** `pat_wrap_pw` unter dem Datenschlüssel (`edka2:<Kennung des Anteils>:…`), `pat_wrap_rc`
  unter dem Wiederherstellungsschlüssel (`edk2:…`, **ohne** Anteil).
- **Server-Anteil** `kdf_anteil` steht in `config.php`, nie in der Datenbank. Ein Abzug allein reicht damit weder zum
  Öffnen der Hülle noch zum Raten am Anmelde-Hash. Der Server kann mit dem Anteil nichts öffnen.
- **Der Pfeffer ist nicht der Konto-Anteil:** Den bekommt jede angemeldete Sitzung, und mit ihm ließe sich am Hash
  weiterraten.
- **Warum aus der Kontonummer:** Beim Passwortwechsel entsteht das neue Salz im Browser; ein davon abgeleiteter Anteil
  wäre genau dann unbekannt.
- **`pat_wrap_rc`, `kp_privat` und `rw_privat` hängen nie am Anteil** (`WRAP_RC_RE`, `KP_PRIVAT_RE`, `RW_PRIVAT_RE`).
  Geht er verloren, ist das ein Passwort-Reset für alle, kein Datenverlust.
- **Das Demo-Konto bekommt keinen Anteil;** seine Hülle stammt aus der Fixture und muss überall aufgehen.

Jeder Schreib- und Prüfweg des Hashes geht über `anmeldehash_bilden()`, `anmeldehash_pruefen()` (`ok`, `falsch`,
`anteil_fehlt`) und `anmeldehash_veraltet()`. Fehlt der Anteil zu einem Hash, kommt niemand hinein, auch die BetreiberIn
nicht; die Anmeldung sagt „Server-Anteil fehlt". Der Weg zurück steht im Betreiberhandbuch.

**Hüllen gehen nur über `datenschluessel()`, `huelleOeffnen()` und `huelleBauen()`** in `crypto.js`. Geöffnet wird nach
dem Präfix der Hülle, nicht nach dem Zustand der Installation: Während eines Wechsels gilt beides, je für einen Teil der
Konten. Gebaut wird immer mit dem aktuellen Anteil; so stellt jeder Schreibweg nebenbei um. Ausgeliefert wird nur der
eigene Anteil an die angemeldete Sitzung (`ui_krypto_bootstrap()`) und an das Konto eines eingelösten Setz-Links.

Jeder Chiffretext beginnt mit einer lesbaren Kennung (`edk2:`, `edka2:`, `edsk1:`, Gerätehülle §geraetehuelle). Ein
Doppelpunkt kommt in base64 nicht vor, deshalb ist das Format in der Datenbank ohne Öffnen erkennbar. Eine unbekannte
Kennung meldet der Browser mit Grund, nicht als „Schlüssel passt nicht".

### Zustand und Wechsel des Server-Anteils {#anteil}

`anteil_zustand()` vergleicht `config.php` mit der Marke `app_state.kdf_anteil_kennung` (acht Hexzeichen aus SHA-256,
ein Vergleichsmerkmal):

| Lage | Bedingung | Verhalten |
|---|---|---|
| `fehlt` | kein Wert, keine Marke | keine Auslieferung, Hüllen ohne Anteil |
| `bereit` | Wert gleich Marke | Auslieferung, stille Umstellung |
| `rotation` | dazu `kdf_anteil_alt` | beide werden ausgeliefert; Umstellung je Konto beim Anmelden |
| `abweichend` | Wert ungleich Marke oder Wert fehlt | **keine Auslieferung**, die Seite nennt die erwartete Kennung |

Dass im Zweifel nichts ausgeliefert wird, ist Absicht: Ein falscher Anteil sähe für alle gleichzeitig wie ein falsches
Passwort aus. Bedient wird das unter Betrieb → Servereinstellungen → „Schlüssel des Servers" (`serverkrypto_lib.php`):

| Handlung | Funktion | Bedingung |
|---|---|---|
| anlegen | `anteil_anlegen()`, `serverschluessel_eintragen()` | fehlt |
| wechseln | `anteil_wechseln()` | kein alter Anteil mehr da |
| alten entfernen | `anteil_alt_entfernen()` | `anteil_zaehlung()['alt'] === 0` |
| nachtragen | `anteil_nachtragen()`, `serverschluessel_nachtragen()` | abweichend, und die Kennung der Eingabe passt |
| neu erzeugen | `anteil_neuanfang()` | nur abweichend; alle setzen ihr Passwort über den Wiederherstellungsschlüssel neu |

Die Karte zeigt nur Kennungen; der Wert steht allein auf dem **Schlüsselblatt** (`betrieb_schluesselblatt.php`, `no-store`,
auch im Wartungsmodus erreichbar). `anteil_wechseln()` sichert zuerst den alten Wert und nimmt ihn bei einem Fehlschlag
zurück.

### Der Schlüssel im Browser {#entsperren}

| Was | Wo | Wie lange |
|---|---|---|
| Inhaltsschlüssel | IndexedDB `nadoku-schluessel`, `CryptoKey` mit `extractable: false`, für alle Tabs | bis Abmelden, Anmelden oder 30 Minuten ohne Gebrauch |
| Datenschlüssel | nur in der Funktion, die die Hülle öffnet | bis zu deren Ende |
| Standbuch | IndexedDB `nadoku-stand`, je Konto verschlossen | übersteht das Abmelden (§bindung) |
| Vormerkfach `edkvor` | `sessionStorage` | bis zur ersten angemeldeten Seite, höchstens sechs Minuten |

Das **Vormerkfach** gibt es, weil beim Anmelden das Passwort da ist, aber die Hülle fehlt, und danach umgekehrt.
`login.php` legt dort die Hälften ab, die erste Seite mit `unlock.js` löst sie auf.

- **Bindung:** `EdKeyGuard.contentKey(wrap)` gibt den Schlüssel nur heraus, wenn die Kennung der Hülle dazu passt. Ist
  die Hülle fremd, bleibt der Eintrag stehen, sonst sperrte ein Tab von vor dem Passwortwechsel alle anderen mit.
- **Frist:** Sitzung und Schlüssel messen beide die Inaktivität. Liefen sie verschieden, entstünde mitten in der Arbeit
  „angemeldet, aber gesperrt".
- **Räumen ist asynchron.** Ein Seitenwechsel kann es abbrechen; deshalb löscht `login.php` die Ablage beim Laden noch
  einmal, auf einer Seite, die stehen bleibt.
- **Grenze:** Nicht extrahierbar ist der Inhaltsschlüssel, nicht alles, was er öffnet. Den privaten Teil des Kontopaars
  und `rw_privat` kann ein Skript in der Seite auspacken. Erste Linie dagegen ist die Richtlinie der Seite (§kopfzeilen).

`EdUnlock.ensureContentKey(wrap, salt, iter)` liefert den Schlüssel oder fragt in einem Dialog nach dem Passwort; bei
Abbruch `null`. Beim Ändern beachten:

- Nur ein Dialog gleichzeitig; weitere Aufrufe hängen sich an dasselbe Versprechen.
- Escape ist während der Ableitung gesperrt, sonst hielte die Seite sie für abgebrochen.
- Kein `window.prompt` als Rückfall, es zeigte das Passwort im Klartext.
- Was hinter dem Entsperr-Knopf läuft, muss ein zweites Mal aufrufbar sein, ohne doppelt zu zeichnen.
- **Gesperrt speichern lässt den Block unangetastet:** Ohne Schlüssel baut `einsatz_form.php` keinen `pat_blob`. Fiele das
  weg, löschte ein Speichern die Patientendaten. `#missionform` trägt `data-pat-geladen` (`offen`, `gesperrt`), sobald das
  Entschlüsseln fertig ist.

### Rundenzahl anheben {#kdf}

`KDF_ITER_ZIEL` ist der Zielwert, `KDF_ITER_LISTE` nennt alle, die vorkommen dürfen. `auth_salt.php` verrät nicht, welche
für ein Konto gilt; der Browser leitet für jede ab, der Server wählt das passende Token. Steht ein Konto darunter, packt
die erste angemeldete Seite die Hülle um und schickt sie mit altem und neuem Token an `api/kdf_upgrade.php`. Der Endpunkt
verlangt das alte Token, sonst wäre er ein Weg, aus einer übernommenen Sitzung ein Passwort zu setzen; er lehnt Senkungen
ab und lässt `session_epoch` stehen. Ein Fehlschlag bleibt still und wird beim nächsten Anmelden wiederholt. Derselbe Weg
stellt auf einen neuen Server-Anteil um.

Ein Altwert darf erst aus der Liste, wenn Betrieb → Status, Zeile „Schlüsselableitung" kein Konto mehr darunter nennt.
Das Demo-Konto zählt dort nicht mit; es folgt seiner Fixture.
