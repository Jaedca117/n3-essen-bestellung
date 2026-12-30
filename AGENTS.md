# N³ Designsystem 1.0

Diese Regeln gelten für Oberflächen des Nerd Nexus Nürnberg e.V. Sie beschreiben Aussehen und Bedienung. Die eigentliche Aufgabe der Anwendung bestimmt den Inhalt.

## Vor jeder Änderung

- Bestimme intern die häufigste Aufgabe und das Zielgerät. Beginne mit der nötigen Information oder Eingabe. Übernimm diese Überlegung nicht als Einleitungstext.
- Bei bestehender Software zuerst Funktionen, Daten, Rechte, Zustände, Meldungen und Sonderfälle erfassen. Bei einer Designänderung bleiben Abläufe und Schnittstellen erhalten. Verwende die bestehende Anwendung als Funktionsreferenz. Ihre alten Gestaltungsdetails sind keine Vorgabe.
- Arbeite im vorhandenen technischen Rahmen. Im Web gemeinsame Klassen aus n3.css verwenden. Für andere Oberflächen die Werte aus tokens.json übernehmen. Änderungen gemeinsam genutzter Werte zentral vornehmen.
- Beispielinhalte, Demodaten, der Name „Designsystem“ und die Dokumentationsnavigation gehören ausschließlich zum Katalog.

## Was gleich bleibt

1. **Identität.** Oben eine kompakte anthrazitfarbene Leiste. Einmal das unveränderte N³-Logo, daneben der kurze App-Name. Das dezente W20-Linienmotiv aus assets/facetten.svg ist für freien Platz im Kopf vorgesehen. Bei wenig Platz ausblenden. Keine dekorativen Muster hinter Arbeitsinhalten.
2. **Aufgabe.** Eine Hauptüberschrift. Nennt der App-Name schon die Aufgabe, verwende ihn als Überschrift. Höchstens eine ausgefüllte orange Hauptaktion je aktiver Ansicht. In Listen steht sie beim Titel, in Formularen nach der letzten Eingabe. Reine Anzeigen dürfen ohne Aktion auskommen.
3. **Inhalt.** Nur benötigte Werkzeuge, Filter und Daten anzeigen. Ohne Inhalt entfällt auch der zugehörige Leerraum. Kein vorgeschaltetes Dashboard ohne eigenen Nutzen.
4. **Rückmeldung.** Fehler ans Feld oder an die betroffene Stelle. Ist der Erfolg aus dem Ergebnis ersichtlich, keine zweite sichtbare Bestätigung. Relevante Zustandsänderungen für assistive Technik ankündigen.

## Flexibel navigieren

- Ein Ziel braucht kein Menü. Zwei bis vier gleichrangige Ziele stehen in der Kopfzeile, solange die vollständigen Bezeichnungen in eine Zeile passen.
- Ab fünf Zielen oder mehreren Ebenen eine gruppierte Seitenleiste verwenden. 224 px Breite als Richtwert. Aktiven Eintrag mit einem Strich in N³-Orange, Schriftgewicht und aria-current markieren.
- Unter 760 px die obere Navigation ins aufklappbare Menü verlegen. Die Seitenleiste klappt unter 1024 px ein. Den Wechsel bei langen Namen vorziehen. Das Menü schiebt Inhalte nach unten. Escape schließt es und gibt den Fokus an den Auslöser zurück.
- Die Reihenfolge bleibt auf allen Geräten gleich. Keine zwei gleichzeitig sichtbaren Wege zum selben Ziel. Nur Ziele mit Berechtigung und tatsächlicher Funktion zeigen.

## Die Ansicht aus der Aufgabe ableiten

| Aufgabe | Muster | Verhalten |
|---|---|---|
| Vergleichen | Liste oder Tabelle | Filter nur bei Bedarf. Auswahl und Filter beim Zurückgehen erhalten. Schmal die wichtigsten Werte pro Eintrag gruppieren. Details erreichbar halten. |
| Eingeben | Formular | Kurze Feldnamen über den Eingaben. Pflichtangaben kennzeichnen. Bei Fehlern Werte bewahren. |
| Bearbeiten | Arbeitsfläche | Werkzeug direkt am Inhalt. Bei Platz Eingabe und Ergebnis nebeneinander, sonst nacheinander. |
| Beobachten | Anzeige | Kerninformation groß, Zeitbezug verständlich, Bedienung optional. Zusatzinhalte bekommen eigenen Platz und verdecken keine Daten. |

Die Muster lassen sich kombinieren. Die Anzeige aus der Ferne hat Vorrang vor den Dichtevorgaben. Prüfe Lesbarkeit vom vorgesehenen Standort. Aktualisierungen dürfen keine bediente Schaltfläche verschieben.

## Farbmodi und Maße

- Standard ist „System“. Folge der Geräteeinstellung einschließlich laufender Wechsel. Falls Nutzer den Modus festlegen können, gelten „Hell“ und „Dunkel“ bis zur Rückkehr zu „System“. Bei fehlendem Speicher funktioniert die Auswahl für die laufende Seite.
- Verwende semantische Farbrollen. Kopf #1B1B1B, Aktion #F09B19 mit #1B1B1B als Beschriftung in beiden Modi. Hintergrund, Fläche, Text in Hell #F5F5F3, #FFFFFF, #1B1B1B. In Dunkel #151617, #222426, #F5F5F3. Keine App-spezifische Ersatzpalette.
- Grün steht für Erfolg, Graublau für neutral, warme Brauntöne für ausstehende Vorgänge. Rot ist Fehlern und destruktiven Aktionen vorbehalten. Einen normalen geschlossenen Zustand neutral darstellen. Status mit verständlichem Text und bei Bedarf Symbol kennzeichnen.
- Roboto lokal, Systemschrift als Rückfall. Titel 28/36 px, mobil 24/32. Abschnitt 20/28. Text 16/24, Zusatz 14/20. Gewichte 400, 500, 700. Zahlenkolonnen rechtsbündig und mit tabellarischen Ziffern. Deutsch, 24-Stunden-Uhr, lokale Zahlen- und Datumsformate.
- Abstände in px aus 4, 8, 12, 16, 24, 32. Standard 8 zwischen Symbol und Text, 16 zwischen Gruppen, außen 24 und mobil 16. Kopf 64 px, mobil 56 px. Inhalte bis 1200 px, Formulare bis 640 px. Anzeigen können breiter sein.
- 8 px Radius an Feldern und Tasten, 12 px an zusammenhängenden Flächen. Linien statt Kartenstapel. Einheitliche Symbole im 24er-Raster, Strichstärke 1,8. Keine Emojis als Schaltflächen, keine Leuchteffekte, keine Verläufe.
- Bedienflächen mindestens 44 × 44 px. Tastaturfokus sichtbar halten. Normale Schrift mindestens 4,5 zu 1 Kontrast, notwendige grafische Merkmale mindestens 3 zu 1. Kein Zustand nur durch Farbe.

## Textprüfung vor der Abgabe

Prüfe jeden sichtbaren Text im Zusammenhang mit der ganzen Ansicht.

1. Welche Entscheidung ermöglicht er oder welchen Fehler verhindert er? Bleiben Aufgabe, Orientierung und Folgen ohne ihn klar, streiche ihn.
2. Steht die Information schon in Titel, Feldname, Wert, Status oder Aktion? Behalte sie an der hilfreichsten Stelle. Benenne dieselbe Funktion überall gleich.
3. Sprich Mitglieder locker mit „du“ an. Nutze direkte Hilfen wie „Gib deinen Namen ein.“ oder „Du kannst diesen Eintrag nur lesen.“ Für Feldnamen und Tasten genügen „Name“ und „Speichern“.
4. Streiche Begrüßungen, Klickanweisungen, „jetzt“, „erfolgreich“, Werbeformulierungen und erzwungene Nerd-Witze. Erkläre eine Taste nicht noch einmal im Satz darüber.
5. Erhalte notwendige Angaben, Rechte, Folgen, Fristen, Kosten und erforderliche Hinweise. Zeige zeitabhängige Angaben nur im passenden Zustand. Ergänze keine unbestätigten Angaben.

## Zustände und Abnahme

- Unterscheide Laden, keine Daten, keine Treffer, deaktiviert, veraltet, Fehler und Erfolg, soweit fachlich vorhanden. Während des Ladens keine scheinbaren Nullwerte. Bei fehlenden Daten eine passende Meldung pro Zusammenhang.
- Nenne bekannte Ursache und nächste mögliche Handlung. Fehler mit dem betroffenen Feld verknüpfen. Während einer laufenden Aktion versehentliche Doppeleingaben verhindern. Bei unumkehrbaren Aktionen Objekt und Konsequenz benennen.
- Nur wenn die Anwendung selbst KI-Ausgaben zeigt, Vorschläge kennzeichnen und Korrekturen zulassen. Fehlendes offenlassen. Keine KI-Symbole wegen der Art der Entwicklung.
- Vor der Abgabe PRUEFUNG.md auf die betroffenen Ansichten anwenden. Nenne nur ausgeführte Tests als bestanden. Begründe Abweichungen kurz außerhalb der Oberfläche.
