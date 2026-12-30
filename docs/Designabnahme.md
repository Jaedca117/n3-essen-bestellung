# N³ Essensbestellung · Designabnahme

**30.12.2026 · N³ Designsystem 1.0 · Lokaler Arbeitsstand auf Basis von `4dfe387`**

Die lokale Fassung hat die unten aufgeführten Prüfungen bestanden. Es erfolgte keine Veröffentlichung. Grundlage sind die [Gestaltungsregeln](../AGENTS.md) und die [Prüfliste](PRUEFUNG.md).

## Umfang und Vorgehen

Mitglieder stimmen vor allem am Smartphone ab und bestellen dort. Orga und Admin verwalten die Sammelbestellung, prüfen Zahlungen und pflegen die Einstellungen. Vor der Umstellung wurden die PHP-Einstiegspunkte, Formularaktionen, Rollen, Tagesphasen, die Datenhaltung und der letzte Stand des Tagesresets abgeglichen.

Die Tests liefen mit einer getrennten Projektkopie, PHP 8.3, MariaDB 10.11 und synthetischen Testdaten. Die Testumgebung bildete die Routen `/`, `/admin` und `/print` mit einem lokalen PHP-Router nach. Sie verwendete weder produktive Zugangsdaten noch eine produktive Datenbank.

## Ergebnisse je Ansicht

Alle folgenden Ansichten bestanden die Layoutprüfung in Hell und Dunkel bei 320, 390, 720, 759, 760, 1023, 1024, 1100 und 1440 CSS-Pixeln. Das ergibt 270 Kombinationen. Geprüft wurden Seitenbreite, Überlauf sichtbarer Inhalte, Bedienelemente einschließlich ihrer Beschriftungen, Mindestzielgröße, Hauptüberschrift, Logo, aktives Navigationsziel und höchstens eine orange Hauptaktion. Die Prüfung umfasste auch aufgeklappte Bereiche.

| Ansicht | Geprüfte Handlung und sichtbares Ergebnis |
| --- | --- |
| Ersteinrichtung | Erstes Konto anlegen führt zur Verwaltung. |
| Anmeldung | Die Druckansicht ohne Anmeldung führt zum Login. Anmeldung und Abmeldung funktionieren. |
| Abstimmung | Ohne Lieferanten erscheint ein Hinweis. Zwei verschiedene Stimmen führen zum Zwischenstand. Ein bereits gewählter Lieferant ist gekennzeichnet. |
| Bestellen | Ein ungültiger Name lässt Gericht, Preis und Bestätigung stehen. Ein schneller Doppelklick erzeugt nur eine Bestellung. Der PayPal-Link erscheint bei entsprechender Bestellung. Ein zweiter Browserkontext sieht die Bestellung nicht. |
| Bearbeiten | Abbrechen erhält das bisherige Gericht. Speichern aktualisiert es. Die Löschbestätigung lässt sich abbrechen oder bestätigen. |
| Bestellphase beendet | Eine Bewertung mit vier Sternen wird gespeichert. Der Bewertungsstatus ersetzt die Auswahl. |
| Deaktivierter Tag | Der konfigurierte Status erscheint ohne Bestellformular. |
| Bestellungen | Preis, Tageshinweis und manueller Gewinner lassen sich ändern. Die Druckansicht zeigt die Änderungen. |
| Lieferanten | Neue Kategorie und neuer Lieferant erscheinen in der Liste. Ein doppelter Kategoriename löst einen Feldfehler aus. Namen mit 120 Zeichen brechen um. |
| Wochenplan | Das Deaktivieren des Tages wirkt auf der Startseite. Ein Orga-Konto mit Montagsrecht kann Montag bearbeiten und Dienstag nur lesen. |
| PayPal | Ein weiterer Link lässt sich anlegen. Die zugehörigen Felder sind beschriftet. |
| Einstellungen | Der Untertitel lässt sich speichern. Der manuelle Reset entfernt Bestellungen und erhält Stimmen und Bewertungen. |
| Benutzerkonten | Fehlende Orga-Tage lösen einen Fehler aus. Das Anlegen mit einem zugewiesenen Tag und die Anmeldung funktionieren. |
| Änderungsprotokoll | Die Kontoanlage wird angezeigt. Ein Orga-Konto erhält auch bei direktem Aufruf keinen Zugriff auf die Tabelle. |
| Druckansicht | Der Bezahlt-Haken aktualisiert die Datenbank. Die Drucksimulation zeigt Bestellverfahren, Tageshinweis, Zahlungsstand und Summen ohne Navigation. |

## Geräte, Bedienung und Barrierefreiheit

| Prüfung | Beobachtung |
| --- | --- |
| Navigation | Die obere Navigation wechselt zwischen 759 und 760 px, die Seitenleiste zwischen 1023 und 1024 px. Geöffnete Menüs schieben den Inhalt nach unten. |
| 200 % Zoom | Chromium mit 1440 px Fensterbreite meldete 720 CSS-Pixel. Startseite, Bestellungen, Wochenplan, Konten und Druckansicht blieben ohne horizontales Scrollen nutzbar. |
| Tastatur | Tab, Umschalt-Tab und Eingabe bewegen den Fokus und öffnen das Menü. Escape schließt es und gibt den Fokus zurück. |
| Touch | Bei 390 px mit Touch-Emulation ließen sich Menü und Verwaltung antippen. Die vermessenen Ziele waren mindestens 44 × 44 px groß, bei Checkboxen einschließlich zugehöriger Beschriftung. |
| Farbmodus | Systemwechsel wirkt sofort. Eine feste Wahl bleibt nach Neuladen und Seitenwechsel erhalten. Zurück auf System gilt der aktuelle Gerätemodus. Bei blockiertem Speicher gilt die Wahl auf der laufenden Seite. |
| Kontraste | 1.720 Messungen anhand berechneter Browserfarben in beiden Modi, einschließlich Stichproben bei Hover, gedrückter Hauptaktion, Fokus und Fehler. Keine Unterschreitung der geprüften Grenzen von 4,5 zu 1 für Text und 3 zu 1 für Symbole, Feldränder und Fokus. |
| Screenreader | Orca mit Chromium auf einem isolierten virtuellen Bildschirm. Im Protokoll der Sprachausgabe wurden aktive Seite, Pflichtfeld, ungültiger Name mit Korrekturhinweis, gespeicherte Bestellung und die Zuordnung der Bezahlt-Checkbox zu Person und Gericht geprüft. |
| Technik | PHP-Syntax aller 14 Dateien, JavaScript-Syntax und Git-Differenzprüfung bestanden. Die gemeinsamen Dateien einschließlich Schriften, Lizenzen und Symbole stimmen mit dem Archiv überein. |

## Befunde und Grenzen

- Ein langer Lieferantenname drängte die Überschrift „Stimmen“ auf mehrere Zeilen. Die Zahlenspalte behält jetzt ihre Breite. Die abschließende Layoutprüfung ergab keinen sichtbaren Überlauf.
- Orca kündigte die aktive Seite und das Speichern nach einer Weiterleitung zunächst unzureichend an. Die ergänzten Seitennamen und die dynamische Statusmeldung wurden im Wiederholungstest erkannt.
- Der Textdurchgang umfasste Überschriften, Navigation, Formulare, Rückmeldungen, Fristen, Zahlungsarten, Löschfolgen und Datenschutzhinweis. Konfigurierbare Inhalte der Verantwortlichen wurden beibehalten.
- Die Anwendung rendert serverseitig. Es gibt keine eigene Suchtrefferliste, Ladeansicht oder Anzeige für entfernte Großbildschirme. Diese Punkte entfallen.
- Die Freigabe bezieht sich auf den geprüften lokalen Stand in Chromium. Physische Mobilgeräte, weitere Browser, Papierausdruck und die produktive Apache-Konfiguration wurden nicht geprüft. Die Prüfung ist kein vollständiger Test sämtlicher Datenbankmigrationen oder Zeitgrenzen.

## Nachprüfung der Kategorieabstimmung am 30.12.2026

- Bei vier und drei Stimmen für zwei italienische Restaurants und sechs für ein Burgerrestaurant gewinnt Italienisch mit sieben Stimmen. Zwischenstand, Bestellseite und Druckansicht zeigen das italienische Restaurant mit vier Stimmen als Gewinner.
- Geprüft wurden Gleichstände auf beiden Ebenen, fehlende Stimmen, eine einzige verfügbare Kategorie, mehrere Öffnungstage, Wochenrotation, manuelle Auswahl sowie bereits vorhandene Doppelstimmen innerhalb einer Kategorie.
- Nach der ersten Stimme bleiben die anderen Restaurants dieser Kategorie sichtbar, ohne weitere Abstimmknöpfe. Ein älterer Tab und parallele Anfragen konnten weder eine zweite Stimme in derselben Kategorie noch eine dritte Stimme speichern.
- Die erneute Prüfung aller 270 Layoutkombinationen und 1.728 Kontrastmessungen in Chromium ergab keine Auffälligkeiten. Orca kündigte die Abstimmknöpfe, die Ergebnistabelle und beide gespeicherten Stimmen an. Die laufende Docker-Instanz wurde zusätzlich bei sieben Breiten von 320 bis 1440 px lesend geprüft.
