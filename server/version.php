<?php
declare(strict_types=1);

/**
 * Version der Weboberflaeche.
 *
 * Bei jeder Auslieferung erhoehen — die Nummer erscheint in der Fusszeile,
 * und die Integritaetswache prueft nach dem Abgleich, ob die Anlage sie
 * meldet. Was eine Fassung brachte, steht im Changelog, nicht hier.
 *
 * An den Stylesheet- und Skript-Adressen haengt sie NICHT: asset() (db.php)
 * nimmt dafuer den Zeitstempel der jeweiligen Datei, damit eine
 * Versionserhoehung nur die tatsaechlich geaenderten Dateien neu laden
 * laesst. WEB_VERSION bleibt dort der Rueckfall, wenn eine Datei nicht
 * gefunden wird.
 *
 * Zaehlweise "Haupt.Neben.Korrektur":
 *   Haupt      grundlegende Umbauten, die ein bewusstes Vorgehen verlangen
 *              (Datenmodell, Verschluesselung, Migrationen) oder spuerbar
 *              veraenderte Wege durch die Anwendung
 *   Neben      neue Funktionen und Felder
 *   Korrektur  Fehlerbehebungen und Feinschliff
 *
 * Die Garmin-Uhr zaehlt getrennt (watch/source/Const.mc), die Android-Apps
 * ebenso (android/version.properties) — deshalb im Changelog die Praefixe
 * "Web", "Uhr" und "Android".
 */
const WEB_VERSION = '28.4.2';
