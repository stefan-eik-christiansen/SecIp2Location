# SecIp2Location

Geolokalisierung über die Besucher-IP für Shopware-6.6-Erlebniswelten: Der CMS-Block zeigt je nach Umkreis ein ausgewähltes Element oder rendert den Block nicht.

## Beschreibung

Der CMS-Block **IP-Geolocation** bietet drei feste Slots:

- **IP-Geolocation – Blockeinstellungen:** Breitengrad (−90 bis 90), Längengrad (−180 bis 180), Radius in Kilometern sowie das Verhalten für „innerhalb“ und „außerhalb“.
- **Innerhalb des Radius:** ein beliebig austauschbares, vom Shopware-CMS unterstütztes Element, wenn für diesen Zweig „Ausgewähltes Element anzeigen“ eingestellt ist.
- **Außerhalb / IP nicht ermittelbar:** ein austauschbares CMS-Element für den anderen Zweig, sofern er auf „Anzeigen“ steht.

**Einstellungen eines Blocks:** Den Block in der Erlebniswelt hinzufügen, in der sichtbar dargestellten oberen Zeile **„IP-Geolocation – Blockeinstellungen“** anklicken und das Zahnrad für die Elementkonfiguration öffnen. Dort stehen die Koordinaten, der Radius und zwei Auswahlfelder bereit. Wenn für einen Zweig „Gesamten Block nicht rendern“ eingestellt ist, entfällt dessen Elementauswahl im Blockeditor. Die Konfiguration ist pro Block individuell.

**Globale API-Einstellungen:** **Einstellungen → Erweiterungen → IP2Location**. Dort können die API-Abfragen aktiviert/deaktiviert, die **alternative** Verwendung der kostenlosen oder kostenpflichtigen API gewählt, ein Pro-API-Schlüssel hinterlegt, der Debug-Modus aktiviert, die **optionale Einwilligungsprüfung im Shopware-Cookie-Manager** konfiguriert, die Zeitüberschreitung (Sekunden) und die Cache-Dauer für erfolgreiche und fehlgeschlagene Abfragen festgelegt werden. Shopware speichert diese Werte in `SecIp2Location.config.*`. Die Einstellungen gelten global für alle Verkaufskanäle.

**API-Modus (entweder/oder):** Standardmäßig wird der kostenlose HTTPS-Endpunkt `https://ipwho.is/{IP}` ohne Schlüssel verwendet (laut Anbieter bis zu 1.000 Anfragen pro Tag/Server-IP). Im Modus **Pro** wird ausschließlich `https://ipwhois.pro/{IP}?key=...` verwendet. Ein gültiger kostenpflichtiger Tarif sowie ein im Backend hinterlegter Pro-API-Schlüssel sind erforderlich. Der Schlüssel wird ausschließlich serverseitig verwendet und niemals an den Browser übermittelt; der Anbieter verlangt ihn als URL-Parameter, weshalb die URL in der Server-/HTTP-Client-Protokollierung unter Umständen vorkommen kann. Bei fehlendem/ungültigem Schlüssel wird **nicht** auf den Free-Dienst zurückgefallen. Änderungen des Modus/Schlüssels verwenden getrennte Cache-Bereiche.

**Debug-Modus (Standard: aus):** Bei aktiviertem Debug-Modus liefert der AJAX-Endpunkt die **API-Response (ausgenommen Zugangsdaten)**, den Haversine-Abstand in Kilometern oder `null` bei unbekannter IP, Koordinaten des konfigurierten Mittelpunktes, Radius, Zweig, Cache-Status, Consent-Status und Fehlerstatus. Die Storefront schreibt diese Angaben in die JavaScript-Konsole (`[SecIp2Location] Geolocation`). **`API Response` bleibt bei ausgeführter Diagnose nicht mehr ohne Erläuterung `null`:** Ohne tatsächliche Anfrage wird stattdessen `{status: 'not_requested', reason: 'consent_missing'}` oder ein anderer eindeutiger Grund protokolliert. Bei Transportfehlern erscheinen `status: 'transport_error'` und der Ausnahmetyp, jedoch keine potenziell vertrauliche Fehlermeldung. Nicht als JSON interpretierbare HTTP-Antworten werden mit HTTP-Code und einem auf 500 Zeichen begrenzten, um den API-Schlüssel bereinigten Auszug protokolliert. Echte API-Antworten werden samt Fehlerstatus angezeigt; aus dem Debug-Cache werden sie bei Folgebesuchen gelesen. Der alte Debug-Cache der Version 1.0.5 wird durch einen neuen Cache-Namensraum umgangen. **Achtung:** Besucher können ihre IP-Geodaten in der eigenen Browser-Konsole sehen; Debug nur vorübergehend aktivieren. Bei deaktiviertem Debug-Modus werden API-Rohdaten weder ausgeliefert noch im normalen IP-Cache gespeichert.

**Test-IP-Adresse (nur Debug-Modus):** Direkt unter dem Debug-Schalter befindet sich das optionale Textfeld **„Test-IP-Adresse“** (`debugTestIp`). Für Tests auf `localhost` kann eine öffentliche IPv4- oder IPv6-Adresse eingetragen werden, z. B. `8.8.8.8`. Solange Debug aktiviert ist und das Feld eine gültige öffentliche Adresse enthält, verwendet der Geolocation-Service **ausschließlich diese IP** für API-Abfrage, Cache-Schlüssel und Radiusberechnung. Die Browser-Konsole weist `ipSource: 'debug_test_ip'` aus. Bei leerem Feld wird die echte Besucher-IP verwendet (`ipSource: 'visitor_ip'`). Bei ungültigen oder privaten Testadressen unterbleibt die API-Abfrage mit `reason: 'invalid_debug_test_ip'`; es gibt **keinen stillen Rückfall** auf die Besucher-IP. Beim Ausschalten des Debug-Modus wird das gespeicherte Testfeld vollständig ignoriert. Die Einwilligungsprüfung bleibt unabhängig davon aktiv. Das Feld ist eine **globale Einstellung**; aktiver Debug-Modus und Test-IP beeinflussen deshalb auch echte Besucher und sollten nach dem Test deaktiviert bzw. geleert werden.

**Cookie-Einwilligung (Standard: erforderlich):** Unter **Einstellungen → Erweiterungen → IP2Location → Einwilligung zur IP-Übermittlung** ist die Einwilligungsprüfung standardmäßig **aktiviert**; dies gilt auch direkt nach dem Update, solange noch kein Wert gespeichert ist. Das Plugin ergänzt Shopwares nativen Cookie-Manager um die **optionale**, standardmäßig nicht ausgewählte Zustimmung **„IP-Standortbestimmung (IP2Location)“**. Erst wenn der Besucher die Option aktiv akzeptiert, setzt Shopware das Cookie `sec-ip2location-consent=1` (Laufzeit 30 Tage). Der Plugin-Controller prüft dieses Cookie **auf dem Server vor jeder möglichen HTTP-Anfrage**. Bei fehlender oder widerrufener Zustimmung wird **keine IP an ipwho.is/ipwhois.pro übermittelt**; der Besucher wird ohne Geolocation wie „außerhalb des Radius“ behandelt. Bei Annahme oder Widerruf aktualisiert die Storefront den CMS-Block erneut; ausgeblendete Bereiche bleiben im DOM ohne sichtbaren Inhalt. Die Zustimmung wird nicht durch das generische `cookie-preference`-Cookie ersetzt.

Die Option kann durch den Shopbetreiber deaktiviert werden; **dann verwendet das Plugin die API auch ohne eigene Cookie-Einwilligung**, sofern die übrigen Einstellungen es zulassen. Das ist eine bewusste Betreiberentscheidung und keine rechtliche Freigabe. Der native Cookie-Manager muss zur Einwilligung aktiv sein. Bei Verwendung eines alternativen Consent-Managers muss dieser dieselbe Zustimmung korrekt setzen/löschen, oder es bleibt bei der Außendarstellung. Cookies werden vom Plugin nicht unabhängig vom Consent-Manager gesetzt.

**Koordinaten-Genauigkeit:** Breiten- und Längengrad können im CMS-Editor mit **sieben Nachkommastellen** eingegeben werden (`digits=7`, `step=0.0000001`). Die Distanzberechnung verwendet die gespeicherten Float-Werte; die tatsächliche Genauigkeit der IP-Geolocation ist deutlich geringer.

**Geolocation:** [ipwho.is](https://ipwho.is/), kostenlos, kommerziell nutzbar. Der Free-Endpunkt erlaubt derzeit 1.000 Anfragen pro Tag je aufrufender Server-IP, bietet aber keine Verfügbarkeitsgarantie. IP-Koordinaten sind Näherungswerte auf Stadt-/Regionalebene, keine GPS-Standorte. Bei unbekannter, privater oder nicht auflösbarer IP – ebenso bei deaktivierter API – gilt der Besucher als außerhalb. Das schließt beim lokalen Test ohne konfigurierte Test-IP insbesondere `127.0.0.1` und `::1` ein.

**Cache und Rendering:** Die Seite selbst darf im Shopware-HTTP-Cache verbleiben. Ein JavaScript ruft über einen POST-Endpunkt individuell den zugehörigen, serverseitig nach IP ausgewerteten CMS-Inhalt ab. Die Antwort liefert ausschließlich das tatsächlich ausgewählte CMS-Element, niemals den ausgeblendeten Zweig. Im Modus „Nicht rendern“ bleibt der Block vollständig unsichtbar und ohne CMS-Inhalt. Für Consent-Änderungen wird der technisch notwendige, versteckte Platzhalter im DOM beibehalten, damit der Block ohne Seitenwechsel erneut nachgeladen werden kann. Die IP-Abfrage wird global über `cache.app` zwischengespeichert: standardmäßig 24 Stunden bei Erfolg, fünf Minuten bei Fehlern. Cache-Einträge sind nach Provider-Modus und Debug-Modus getrennt. Nach dem Update auf 1.0.6 werden ältere Debug-Cache-Einträge nicht mehr verwendet. Der Cache-Schlüssel enthält einen SHA-256-Hash statt der Klartext-IP.

Die Geolokalisierung ist eine Näherung und eignet sich nicht für strikt sicherheitsrelevante Zugriffsbeschränkungen. Content erscheint nach dem AJAX-Abruf, deshalb bleibt der Block ohne JavaScript verborgen. Standard-CMS-Typen wie Text, Bild oder HTML sind vorgesehen; komplexe kontextabhängige CMS-Elemente (z. B. Produktdaten und Formulare) müssen im Zielshop gesondert getestet werden. Das Plugin verhindert nicht, dass Inhalte an anderen Stellen oder über anderweitige APIs sichtbar sind.

## Installation

1. ZIP in `custom/plugins/` entpacken; das Verzeichnis muss `custom/plugins/SecIp2Location` heißen.
2. `bin/console plugin:refresh` ausführen.
3. Bei Neuinstallation: `bin/console plugin:install --activate SecIp2Location`. Bei bereits installierter Vorversion: `bin/console plugin:update SecIp2Location` (anschließend bei Bedarf `plugin:activate`). **Nicht deinstallieren**, damit bestehende CMS-Blöcke erhalten bleiben.
4. Administration- und Storefront-Bundles erstellen: `bin/build-js.sh` beziehungsweise `bin/build-administration.sh` und `bin/build-storefront.sh`.
5. `bin/console theme:compile` und `bin/console cache:clear` ausführen.
6. Administration im Browser vollständig neu laden (Hard Reload).
7. Unter **Einstellungen → Erweiterungen → IP2Location** die globalen API-Einstellungen prüfen und speichern.
8. Beim standardmäßig aktiven Cookie-Handling im Shopware-Cookie-Manager die Zustimmung **IP-Standortbestimmung (IP2Location)** aktivieren, um innerhalb des Radius liegende Inhalte zu testen. Ohne Zustimmung wird nur der Außenzweig verwendet.
9. Unter **Inhalte → Erlebniswelten → Block hinzufügen → Text** den Block **IP-Geolocation** auswählen und anschließend das oben angezeigte Einstellungen-Element sowie die beiden Inhalts-Slots bearbeiten.
10. Die korrekte Trusted-Proxy-Konfiguration sicherstellen, damit `Request::getClientIp()` die echte Besucher-IP erhält.

## Voraussetzungen

Shopware **6.6.x**, PHP 8.2 oder neuer, serverseitiger HTTPS-Zugriff auf `ipwho.is` (Free) bzw. `ipwhois.pro` (Pro), funktionierender Administration- und Storefront-Build, JavaScript auf der Storefront.

## Datenschutz

Die IP wird **nur bei vorhandener Zustimmung oder bewusst ausgeschalteter Einwilligungsprüfung** vom Shopserver an ipwho.is (Free) oder ipwhois.pro (Pro) übertragen. Die serverseitige Übermittlung ist **keine Anonymisierung**. Die Einwilligung und Drittlandübermittlung sowie Datenschutzhinweise sind vor Produktivbetrieb rechtlich zu prüfen; das Plugin ist keine vollständige CMP- oder DSGVO-Compliance-Garantie. Das Plugin schreibt selbst keine IP-Adressen im Klartext in Logs. Der reguläre Zugriffsschutz und Server-Log-Betrieb bleiben unberührt. Der Pro-Schlüssel wird entsprechend der ipwhois.pro-Dokumentation als Query-Parameter an die API übertragen (HTTPS, ausschließlich serverseitig); durch Logging von ausgehenden Request-URLs könnte er serverseitig sichtbar werden. Die Debug-Ausgabe darf keine Zugangsdaten enthalten.

## Lizenz

MIT
