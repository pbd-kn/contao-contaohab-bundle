# KI-Sensorabfragen in Contao

Die Vorschau zeigt die tatsächlichen Sensor-IDs, Operationen und Zeiträume. Die KI wählt diese aus dem Katalog aktiver Sensoren beim Senden der Frage. Sie liefert keine ausführbaren SQL-Anweisungen. Eine Antwort ohne Messplan ist eine Rückfrage und erhält keine Ausführungsfreigabe. Bei ungültigen Plänen sind bis zu zwei Korrekturanfragen an das Modell möglich.

Nur angemeldete Contao-Frontend-Mitglieder sehen den Chat und können Fragen stellen. Eine reine Backend-Anmeldung reicht nicht aus. Bereits die Vorschau kann OpenAI-Kosten verursachen.

Für Messwertabruf, JSON-Feldsuche und KI-Auswertung in der jeweiligen Contao-Installation in `.env.local` die Zeile `COH_KI_EXECUTION_ENABLED=true` ergänzen und den Contao-Cache leeren. Ohne Eintrag oder mit `false` bleiben nur Fragen und Vorschau verfügbar. Das gilt auch lokal.

Das Contao-Element bindet den Plan standardmäßig für 15 Minuten an Frage, Sitzung und Element. Vor dem bestätigten Abruf baut es den Plan mit derselben Bezugszeit aus dem aktuellen Katalog erneut auf. Ein geänderter Plan benötigt eine neue Anfrage.

## Konfiguration im Inhaltselement

Im Backend unter **Artikel** das KI-Inhaltselement bearbeiten. Die Palette speichert die Einstellungen je Element in `tl_content`. Die vorhandene Überschrift dient als Titel des Chats. Bei leerem Modellfeld wird weiterhin `OPENAI_MODEL` verwendet. Der OpenAI-Schlüssel und die Raspberry-Verbindung bleiben in der bestehenden Serverkonfiguration.

| Bereich | Einstellung | Vorgabe |
|---|---|---|
| KI-Modell und Anfragen | [OpenAI-Verarbeitungstarif](https://developers.openai.com/api/reference/resources/responses/methods/create) für Planung und Auswertung | `auto` (Projekteinstellung) |
| | Zeitlimit je Modellanfrage | 120 Sekunden |
| | Ausgabetokens für Planung und Auswertung | 8.000 und 2.000 |
| | Korrekturversuche | 2 |
| Fragen und Gesprächsverlauf | Maximale Fragelänge | 2.000 Zeichen |
| | Gesprächsrunden | 10 |
| | Kontextlänge je früherer Antwort | 1.500 Zeichen |
| | Inaktivität und Freigabefrist | 30 und 15 Minuten |

Beim Update die zehn neuen Felder `coh_ki_*` über die Contao-Datenbankaktualisierung anlegen und den Cache erneuern. Für Redakteure mit eingeschränkten Rechten die gewünschten Felder in den Contao-Berechtigungen freigeben. Änderungen am Inhaltselement gelten beim nächsten Aufruf.

## Daten und Berechnungen

* Ein neuer aktiver Einzelsensor mit aussagekräftigem Titel und passender Wertdarstellung wird automatisch im Katalog berücksichtigt. Historische Abfragen setzen aktivierte History und bereits erfasste Messwerte voraus. Bei Änderungen die Konfiguration wie bisher an den Collector übertragen.
* Aktuelle Werte verwenden die vorhandene Latest-API. Für den letzten bekannten Wert zu einem Zeitpunkt und die Basis eines Zählers verwendet PHP eine feste Leseabfrage auf dem vorhandenen SQL-Endpunkt. Ein widersprüchlicher Stand zum selben Zeitstempel führt zum Abbruch.
* Die History wird ohne Mittelung in aufsteigender Reihenfolge gelesen. Die Rohdaten-API begrenzt eine Antwort auf 20.000 Zeilen. Eine volle Seite wird ab ihrem letzten Zeitstempel erneut angesetzt, damit gleiche Zeitstempel zusammenbleiben. Bei einem nicht auflösbaren Seitenwechsel oder ausgeschöpftem Seitenbudget gibt es kein Teilergebnis.
* Minimum, Maximum und arithmetisches Mittel beziehen sich auf gespeicherte Messpunkte ab Beginn bis ausschließlich Ende. Das Mittel ist nicht zeitgewichtet. Aus Leistung in Watt entsteht keine Energie in Wattstunden. Anzahl zählt Messpunkte. Erster und letzter Wert sind auch für Textzustände möglich.
* Zählerdifferenzen folgen [der History-Konvention](zaehler-history.md). Die Basis gilt bis einschließlich Beginn. Der Endzeitpunkt schließt das Intervall ab. Ein Rücksprung zählt als Rücksetzung auf null. Ohne Basis ist der Wert unbekannt. Ohne neue Messung wird ein bekannter Stand fortgeschrieben. Eine Summe über mehrere Intervalle setzt bekannte Werte mit derselben bekannten Einheit voraus. Für getrennte Bereiche wird die Basis separat ermittelt.
* Messwerte mit fehlender Einheit verwenden, soweit vorhanden, die konfigurierte Sensoreinheit. Bei einem Einheitenwechsel innerhalb eines Rechenintervalls bricht die Abfrage ab.

### JSON-Felder abfragen

Bei freigeschalteter Ausführung im Chat für jede gewünschte Frage **JSON-Felder einbeziehen** aktivieren. Dann liest Contao bereits beim Senden die aktuellen Werte aktiver Sensoren außer Zählern. OpenAI erhält für die Planung nur die erkannten Feldpfade zusätzlich zum üblichen Katalog. Auch Feldnamen können sensible Angaben enthalten. Ohne Häkchen bleibt die Vorschau ohne Raspberry-Abruf.

Beispielfragen sind „Wie hoch ist der Ladezustand battery.soc?“ und „Wie hoch waren gestern Minimum, Maximum und Mittelwert von cells.0.value?“. Der Index 0 bezeichnet das erste Array-Element. Den Pfad in der Vorschau prüfen und die Abfrage bestätigen. Mehrere aktuelle Felder desselben Sensors stammen aus demselben Abruf.

Auswählbar sind bis zu 512 einfache Felder pro aktuellem Datensatz mit bis zu zwölf Ebenen. Schlüssel mit Punkten und typische Zugangsdatenfelder werden ausgelassen. Nur historisch vorhandene Pfade sind nicht auswählbar. Fehlende oder ungültige Daten ergeben bei Einzelabfragen „unbekannt“. Zeitraumberechnungen berücksichtigen nur vorhandene Feldwerte. Zählerdifferenzen sind für JSON ausgeschlossen.

Einheiten kommen aus Begleitfeldern wie `powerUnit`, `power_unit` oder `unit` neben `value`. Ohne Angabe verwendet Contao für `soc` und `socSummary` Prozent und erkennt Endungen wie `_W` oder `_kWh`. Sonst bleibt die Einheit leer. Es erfolgt keine Umrechnung.
* Zeiträume verwenden die Contao-Zeitzone. Gruppierung ist stündlich, täglich, wöchentlich ab Montag, monatlich oder jährlich möglich. Laufende Perioden enden zum Bezugszeitpunkt. Für die doppelte Stunde bei Winterzeit zeigt die Tabelle den UTC-Offset.
* Grenzen je Frage sind zehn Serien, 32 angegebene Zeitbereiche, 500 Ausgabezeilen und 64 Rohdatenseiten. Bei längeren Zeitreihen größere Intervalle oder kürzere Zeiträume verwenden.

## Prüfung und Betrieb

Die Tabelle ist das berechnete Ergebnis. Die freiwillige sprachliche Zusammenfassung ist Modelltext. Eine Fehlinterpretation der Frage oder ein falscher Sensor trotz gültigem Plan ist weiterhin möglich. Sensor, Rechenart und Zeitfenster in der Vorschau prüfen. Insbesondere komplexe Bedingungen, beliebige Formeln, Korrelationen und freie JSON-Pfade sind keine unterstützten Rechenarten.

## Gesprächsverlauf

Pro Sitzung, angemeldetem Benutzer und Inhaltselement bleibt die konfigurierte Anzahl Gesprächsrunden erhalten. „Neues Gespräch“ löscht den Verlauf und die letzte Freigabe. Nach Ablauf der Inaktivitätsfrist verwirft der Controller den Verlauf beim nächsten Aufruf. Eine früher ablaufende Symfony-Sitzung beendet das Gespräch ebenfalls. Die Ausführungsfreigabe gilt nur für die neueste Frage.

Zur Planung erhält OpenAI Frage, Katalog mit Kommentaren, Kalenderdaten und bisherigen Kontext mit Bezugszeiten, Messplänen, Rückfragen und gekürzten Antworten. Messwerttabellen bleiben dabei in der Sitzung. Die freiwillige Auswertung übermittelt Frage, Messplan, Bezugszeit und die aktuellen Ergebnisdaten mit Sensorbezeichnung. Texte aus bestätigten Auswertungen können Zahlen enthalten und werden bei Folgefragen als Kontext verwendet. Keine Zugangsdaten in Sensorkommentare eintragen.

Bei einer unspezifischen Verbrauchsfrage kann das Element anhand der Titel aktiver historischer Zähler lokal eine Auswahl anbieten. Bei „Beides“ prüft es dann Sensor-IDs und übereinstimmende Zeitfenster. Eine neue Frage ersetzt die letzte Freigabe. Das Element stellt selbst keine öffentliche Benutzerverwaltung oder Kostenbegrenzung bereit.

Der neue Test verwendet eine SQLite-Datenbank im Arbeitsspeicher und simuliert OpenAI und Raspberry über den Symfony MockHttpClient. Er benötigt den Composer-Autoloader einer Contao-Installation mit diesem Bundle und PDO SQLite. Er verwendet keine Schlüssel und verursacht keine API-Kosten.

```sh
php tests/SensorHistoryEvaluationTest.php /pfad/zur/contao-installation/vendor/autoload.php
php tests/SensorConversationTest.php /pfad/zur/contao-installation/vendor/autoload.php
php tests/SensorSqlProposalTest.php
```

Der Dialogtest prüft die Formularschritte, die Trennung von Sitzungen und die Ablaufzeiten. Der letzte Test prüft die vorhandenen SQL-Hilfsfunktionen. Die frühere sprachabhängige Zweitagesprüfung und die freie SQL-Generierung werden vom Frontend nicht mehr aufgerufen.

Bei Installation des Bundle-Stands den Contao-Cache leeren und den Composer-Autoloader bei Bedarf aktualisieren. Keine neue Raspberry-Datei, kein Neustart und keine Änderungen an den Assets oder am Datenbankschema erforderlich. Voraussetzung sind die bereits verwendeten Endpunkte sensorvalues.php und sqlquery.php.
