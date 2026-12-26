# SecIp2Location

Geolokalisierung über die Besucher-IP für Shopware-6.6-Erlebniswelten: Zwei CMS-Blöcke für einzelne Standorte oder 1–15 Standorte mit individuell konfigurierten Umkreisen, Inhalten und Sichtbarkeit.

## Beschreibung

Der CMS-Block **Einzelne Geolocation** gehört zur gemeinsamen Kategorie **SEC Elements**. Die Kategorie verwendet wie andere SEC-CMS-Erweiterungen die technische Kennung `sec-elements`. Shopware 6.6 zeigt alle registrierten Blöcke dieser Kategorie im nativen Auswahlmenü an. Die Kategoriebezeichnung ist auch ohne weitere SEC-Erweiterung verfügbar.

Der Block bietet drei feste Slots:

- **Einzelne Geolocation – Blockeinstellungen:** Breitengrad (−90 bis 90), Längengrad (−180 bis 180), Radius in Kilometern sowie das Verhalten für „innerhalb“ und „außerhalb“.
- **Innerhalb des Radius:** ein beliebig austauschbares, vom Shopware-CMS unterstütztes Element, wenn für diesen Zweig „Ausgewähltes Element anzeigen“ eingestellt ist.
- **Außerhalb / IP nicht ermittelbar:** ein austauschbares CMS-Element für den anderen Zweig, sofern er auf „Anzeigen“ steht.

**Einstellungen eines Blocks:** Den Block in der Erlebniswelt hinzufügen, in der sichtbar dargestellten oberen Zeile **„Einzelne Geolocation – Blockeinstellungen“** anklicken und das Zahnrad für die Elementkonfiguration öffnen. Dort stehen die Koordinaten, der Radius und zwei Auswahlfelder bereit. Wenn für einen Zweig „Gesamten Block nicht rendern“ eingestellt ist, entfällt dessen Elementauswahl im Blockeditor. Die Konfiguration ist pro Block individuell.

**Globale API-Einstellungen:** Unter **Einstellungen → Erweiterungen → IP2Location** öffnet sich die erweiterte Administrationsseite (`/admin#/sec/ip2location/index`). Hier kann die Geolocation aktiviert werden. Der Dienst ist fest auf `https://de.ipapi.is/` eingestellt. Neben dem **optionalen API-Schlüssel** stehen Debug-Modus, Test-IP, Consent, Timeout und Cache-Dauer zur Verfügung. Die Werte werden in `SecIp2Location.config.*` gespeichert und gelten global. Der native Eintrag **Konfigurieren** in Shopware 6.6 kann weiterhin die generische Seite (`/admin#/sw/extension/config/SecIp2Location`) öffnen. Beide Seiten nutzen dieselbe Systemkonfigurations-Domain; API-Sperrstatus, Reset, AVV-Verlinkung und Anleitung sind nur auf der erweiterten Administrationsseite verfügbar.

**API-Zugriff:** Ohne API-Schlüssel nutzt das Plugin den anonymen Zugang von ipapi.is mit **30 Abfragen täglich je Server-IP**. Mit einem kostenlosen Account-Schlüssel sind **1.000 Abfragen täglich** verfügbar. Ein kostenpflichtiger Tarif kann denselben Schlüssel weiterverwenden. Der Schlüssel wird ausschließlich serverseitig im `Authorization: Bearer`-Header an `de.ipapi.is` übertragen; er gehört weder in die Anfrage-URL noch in die Browserkonsole. Der feste deutsche Endpunkt besitzt keinen automatischen Failover ins Ausland. Bei nicht auflösbarer IP, API-Fehlern und ausgeschöpfter Quote wird die Außenalternative verwendet; bei API-Fehlern wird sie auch dann angezeigt, wenn „Außerhalb“ normalerweise ausgeblendet wird. Die Storefront-Konsole zeigt bei einer Quoteüberschreitung `Geolocation request limit reached.`; bei anderen Anforderungsfehlern `Geolocation request failed.`. Eine zentrale serverseitige Sperre berücksichtigt `Retry-After`, sperrt bei Authentifizierungsfehlern und kann im Backend eingesehen und manuell zurückgesetzt werden.

**Debug-Modus (Standard: aus):** Bei aktiviertem Debug-Modus liefert der AJAX-Endpunkt die **API-Response (ausgenommen Zugangsdaten)**, den Haversine-Abstand in Kilometern oder `null` bei unbekannter IP, Koordinaten des konfigurierten Mittelpunktes, Radius, Zweig, Cache-Status, Consent-Status und Fehlerstatus. Die Storefront schreibt diese Angaben in die JavaScript-Konsole (`[SecIp2Location] Geolocation`). **`API Response` bleibt bei ausgeführter Diagnose nicht mehr ohne Erläuterung `null`:** Ohne tatsächliche Anfrage wird stattdessen `{status: 'not_requested', reason: 'consent_missing'}` oder ein anderer eindeutiger Grund protokolliert. Bei Transportfehlern erscheinen `status: 'transport_error'` und der Ausnahmetyp, jedoch keine potenziell vertrauliche Fehlermeldung. Nicht als JSON interpretierbare HTTP-Antworten werden nur mit HTTP-Code und einer Diagnose ausgegeben; unbekannte Antworttexte werden aus Sicherheitsgründen nicht an Besucher übertragen. Echte API-Antworten werden bereinigt um Zugangsdaten nur bei Live-Debug-Abfragen angezeigt. **API-Rohantworten werden weder im Cache noch in der Sperr-Tabelle gespeichert.** Bei einem Cache-Treffer erscheint stattdessen `cached_without_api_response` mit dem Grund `provider_response_not_persisted`. Die Koordinaten, der Fehlerstatus und gegebenenfalls die verbleibende Cache-/Sperrzeit bleiben sichtbar. Ein neuer Cache-Namensraum verhindert die Übernahme älterer Debug-Caches mit API-Rohantworten. **Achtung:** Besucher können ihre IP-Geodaten in der eigenen Browser-Konsole sehen; Debug nur vorübergehend aktivieren. Bei deaktiviertem Debug-Modus werden API-Rohdaten weder ausgeliefert noch im normalen IP-Cache gespeichert.

**Test-IP-Adresse (nur Debug-Modus):** Direkt unter dem Debug-Schalter befindet sich das optionale Textfeld **„Test-IP-Adresse“** (`debugTestIp`). Für Tests auf `localhost` kann eine öffentliche IPv4- oder IPv6-Adresse eingetragen werden, z. B. `8.8.8.8`. Solange Debug aktiviert ist und das Feld eine gültige öffentliche Adresse enthält, verwendet der Geolocation-Service **ausschließlich diese IP** für API-Abfrage, Cache-Schlüssel und Radiusberechnung. Die Browser-Konsole weist `ipSource: 'debug_test_ip'` aus. Bei leerem Feld wird die echte Besucher-IP verwendet (`ipSource: 'visitor_ip'`). Bei ungültigen oder privaten Testadressen unterbleibt die API-Abfrage mit `reason: 'invalid_debug_test_ip'`; es gibt **keinen stillen Rückfall** auf die Besucher-IP. Beim Ausschalten des Debug-Modus wird das gespeicherte Testfeld vollständig ignoriert. Die Einwilligungsprüfung bleibt unabhängig davon aktiv. Das Feld ist eine **globale Einstellung**; aktiver Debug-Modus und Test-IP beeinflussen deshalb auch echte Besucher und sollten nach dem Test deaktiviert bzw. geleert werden.

**Cookie-Einwilligung (Standard: erforderlich):** Unter **Einstellungen → Erweiterungen → IP2Location → Einwilligung zur IP-Übermittlung** ist die Einwilligungsprüfung standardmäßig **aktiviert**; dies gilt auch direkt nach dem Update, solange noch kein Wert gespeichert ist. Das Plugin ergänzt Shopwares nativen Cookie-Manager um die **optionale**, standardmäßig nicht ausgewählte Zustimmung **„IP-Standortbestimmung (IP2Location)“**. Erst wenn der Besucher die Option aktiv akzeptiert, setzt Shopware das Cookie `sec-ip2location-consent=1` (Laufzeit 30 Tage). Der Plugin-Controller prüft dieses Cookie **auf dem Server vor jeder möglichen HTTP-Anfrage**. Bei fehlender oder widerrufener Zustimmung wird **keine IP an ipapi.is (deutscher Endpunkt) übermittelt**; der Besucher wird ohne Geolocation wie „außerhalb des Radius“ behandelt. Bei Annahme oder Widerruf aktualisiert die Storefront den CMS-Block erneut; ausgeblendete Bereiche bleiben im DOM ohne sichtbaren Inhalt. Die Zustimmung wird nicht durch das generische `cookie-preference`-Cookie ersetzt.

**Datenschutzdokumente:** Der Geolocation-Dienst wird ausschließlich über den deutschen API-Endpunkt `de.ipapi.is` angesprochen. Der [AVV/DPA von ipapi.is](https://ipapi.is/dpa.html) kann im Backend direkt aufgerufen werden. Der Betreiber muss die Anwendbarkeit des Vertrags, insbesondere beim anonymen Zugang ohne API-Schlüssel, und die eigene Rechtsgrundlage prüfen. Beim Update werden vorhandene Einwilligungen nicht automatisch zurückgesetzt. Wer das Plugin bereits einsetzt, muss prüfen, ob eine Anpassung der Datenschutzhinweise und eine erneute Einwilligung erforderlich sind.

Die Option kann durch den Shopbetreiber deaktiviert werden; **dann verwendet das Plugin die API auch ohne eigene Cookie-Einwilligung**, sofern die übrigen Einstellungen es zulassen. Das ist eine bewusste Betreiberentscheidung und keine rechtliche Freigabe. Der native Cookie-Manager muss zur Einwilligung aktiv sein. Bei Verwendung eines alternativen Consent-Managers muss dieser dieselbe Zustimmung korrekt setzen/löschen, oder es bleibt bei der Außendarstellung. Cookies werden vom Plugin nicht unabhängig vom Consent-Manager gesetzt.

**Koordinaten-Genauigkeit:** Breiten- und Längengrad können im CMS-Editor mit **sieben Nachkommastellen** eingegeben werden (`digits=7`, `step=0.0000001`). Die Distanzberechnung verwendet die gespeicherten Float-Werte; die tatsächliche Genauigkeit der IP-Geolocation ist deutlich geringer.

**Geolocation:** [ipapi.is](https://ipapi.is/developers.html) über `de.ipapi.is`, mit oder ohne optionalen API-Schlüssel. Die Standortkoordinaten sind Näherungswerte auf Stadt-/Regionalebene, keine GPS-Standorte. Bei unbekannter, privater oder nicht auflösbarer IP oder API-Fehlern gilt der Besucher als außerhalb. Beim lokalen Test ohne konfigurierte Test-IP gehören `127.0.0.1` und `::1` dazu.

**Cache und Rendering:** Die Seite selbst darf im Shopware-HTTP-Cache verbleiben. Ein JavaScript ruft über einen POST-Endpunkt individuell den zugehörigen, serverseitig nach IP ausgewerteten CMS-Inhalt ab. Die Antwort enthält nur die ausgewählten CMS-Inhaltsslots (einen beim Einzelblock, einen oder mehrere beim Mehrfachblock), niemals ausgeblendete Zweige. Im Modus „Nicht rendern“ bleibt der Block vollständig unsichtbar und ohne CMS-Inhalt. Für Consent-Änderungen wird der technisch notwendige, versteckte Platzhalter im DOM beibehalten, damit der Block ohne Seitenwechsel erneut nachgeladen werden kann. Die IP-Abfrage wird global über `cache.app` zwischengespeichert: standardmäßig 24 Stunden bei Erfolg, sechs Stunden bei gültigen Antworten ohne Koordinaten und 60 Sekunden bei temporären Fehlern. Cache-Einträge sind nach anonymem/schlüsselbasiertem Zugang und Debug-Modus getrennt. Es werden nur Koordinaten und technische Fehler-/Ablaufdaten zwischengespeichert, keine vollständigen API-Antworten oder Besucher-IP-Adressen im Klartext. Die frühere einheitliche Einstellung `errorTtlMinutes` entfällt; der gespeicherte Wert wird ignoriert. Der neue ipapi.is-Cache-Namensraum übernimmt keine früheren Anbieterantworten. Seit Version 1.1.0 werden ältere Debug-Cache-Einträge mit API-Rohantworten nicht mehr verwendet. Der Cache-Schlüssel enthält einen SHA-256-Hash statt der Klartext-IP.

Die Geolokalisierung ist eine Näherung und eignet sich nicht für strikt sicherheitsrelevante Zugriffsbeschränkungen. Content erscheint nach dem AJAX-Abruf, deshalb bleibt der Block ohne JavaScript verborgen. Standard-CMS-Typen wie Text, Bild oder HTML sind vorgesehen; komplexe kontextabhängige CMS-Elemente (z. B. Produktdaten und Formulare) müssen im Zielshop gesondert getestet werden. Das Plugin verhindert nicht, dass Inhalte an anderen Stellen oder über anderweitige APIs sichtbar sind.

## Mehrere Geolocations (ab 1.0.9)

Unter **Inhalte → Erlebniswelten → SEC Elements → Mehrere Geolocations** steht ein zweiter Block zur Verfügung. **Einzelne Geolocation** behält seine bestehenden Slots und Einstellungen und bleibt mit gespeicherten CMS-Seiten kompatibel.

Der Mehrfachblock besitzt links 1–15 nummerierte Standorte (jeweils einen Settings-Slot für **Breitengrad, Längengrad, Radius und Verhalten** sowie einen frei austauschbaren CMS-Inhalts-Slot). Rechts befindet sich genau ein gemeinsamer Slot **„Außerhalb des Radius / IP unbekannt“**. Die zentrale Blockkonfiguration bietet das Hinzufügen und Entfernen des letzten Standorts, das Verhalten des Außenzweigs sowie die Auswahl für überschneidende Radien:

- **Alle passenden Standorte:** alle Treffer in der Reihenfolge ihrer nummerierten CMS-Slots anzeigen, sofern sie nicht auf „Nicht rendern“ stehen.
- **Nur der nächstgelegene:** innerhalb der jeweiligen Radien den geografisch nächstgelegenen Treffer auswählen; bei identischem Abstand gewinnt die frühere CMS-Position.
- **Nur der erste:** den ersten Treffer gemäß nummerierter CMS-Reihenfolge auswählen.

**Wichtig:** Ein Treffer gilt unabhängig davon als passend, ob dessen Verhalten „Anzeigen“ oder „Diesen Standort nicht rendern“ ist. Trifft beispielsweise die nächstgelegene Filiale auf „Nicht rendern“, wird der gesamte Block verborgen. Die Außenseite wird nur verwendet, wenn überhaupt kein Radius trifft oder die IP nicht ermittelt werden kann. Bei „Alle“ können auch mehrere Inhalte gleichzeitig erscheinen; dabei blendet „Diesen Standort nicht rendern“ nur den betreffenden Standort aus. Beim Reduzieren der Anzahl werden inaktive Slots nicht ausgegeben; deren gespeicherte Daten bleiben für später erhalten. Die CMS-Reihenfolge ergibt sich aus den festen Standortnummern 1–15 (Reihenfolge im CMS-Editor per Pfeiltasten veränderbar).

**Standorte direkt im Editor verwalten (ab 1.0.11):** In der linken Spalte des Mehrfachblocks gibt es eine Schaltfläche „Standort hinzufügen“ und an jedem aktiven Standort „Standort entfernen“. Möglich sind mindestens einer und höchstens 15 Standorte. Wird ein Standort in der Mitte entfernt, werden die nachfolgenden Einstellungen und Inhalts-Slots aufgerückt und der letzte freigewordene Standort zurückgesetzt. Die bestehende Einstellung für die Standortanzahl bleibt ebenfalls verfügbar. Das Entfernen eines Standorts im Editor ist im Gegensatz zur bloßen Reduktion der Anzahl in den Einstellungen mit einem Löschen seiner gespeicherten Inhalte verbunden; vor dem Speichern kann die CMS-Änderung verworfen werden.

**Blockauswahl (ab 1.0.15):** Unter **Inhalte → Erlebniswelten → Blöcke hinzufügen** im vorhandenen Shopware-Kategoriefeld **„SEC Elements“** auswählen. Danach erscheinen die Vorschauen für **„Einzelne Geolocation“** und **„Mehrere Geolocations“** in der normalen Shopware-Blockliste und können per Drag-and-drop eingefügt werden. Die Kategorie `sec-elements` wird von Shopware 6.6 automatisch aus der Blockregistrierung ermittelt. Es wird keine CMS-Sidebar-Komponente überschrieben; Blöcke anderer Erweiterungen mit derselben Kategorie bleiben auswählbar. Der in Version 1.0.11 eingeführte separate aufklappbare Kategorienbaum entfällt zugunsten der kompatiblen nativen Auswahl.

**Standortreihenfolge anpassen (ab 1.0.12):** In der Überschrift jedes aktiven Standorts stehen die Pfeiltasten **↑** und **↓**. Die Aufwärtstaste des ersten und die Abwärtstaste des letzten Standorts sind deaktiviert. Ein Klick vertauscht den Standort mit dem direkten Nachbarn einschließlich Koordinaten, Radius, Verhalten und zugehörigem CMS-Inhalt. Die Reihenfolge für „Erster Treffer“ ändert sich entsprechend. Die Standortanzahl, die technische Slot-ID und der gemeinsame Außenzweig bleiben unverändert. Änderungen werden mit der Erlebniswelt gespeichert.

**Speichern im CMS-Editor (ab 1.0.10):** Alle 32 technischen Slots des Mehrfachblocks erhalten beim Anlegen eine gültige Konfiguration. Standorte oberhalb der eingestellten Standortanzahl und Inhalts-Slots mit dem Modus „Nicht rendern“ bleiben im Administration-Editor technisch initialisiert, werden dort jedoch ausgeblendet. Dadurch kann Shopwares CMS-Validierung auch diese Slots prüfen, ohne dass das Speichern fehlschlägt. Bereits angelegte Inhalte und Standortnummern bleiben erhalten. Die Storefront-Ausgabe ist von dieser Editor-Anpassung nicht betroffen.

**Performance:** Pro Mehrfachblock erfolgt genau eine asynchrone Anfrage an den Plugin-Endpunkt und höchstens eine externe IP-Abfrage bei Cache-Miss. Es werden höchstens 15 einfache Haversine-Distanzen berechnet. Anders als beim bisherigen Einzelblock lädt der Mehrfachblock die CMS-Seite ohne vollständige Slot-Auflösung und reichert nur die tatsächlich anzuzeigenden Inhalts-Slots mit Shopwares CMS-Resolver an. Bei keiner Freigabe greift weiterhin die globale Consent-Sperre. Optional lässt sich eine **Platzhalterhöhe** (0–1.000 px, Standard 0) für eine geringere Layoutverschiebung beim Nachladen einstellen. Die Startseite und Reverse Proxies bleiben unabhängig davon HTTP-cachebar, während die standortabhängige Antwort `private, no-store` bleibt. 

Bei 15 Standorten werden intern bis zu 32 feste CMS-Slots registriert. Dadurch sind insbesondere im CMS-Editor mehr Strukturdaten vorhanden, auch wenn nur ein Standort aktiv ist. Für Shopware-6.6-Elementtypen mit komplexer kontextabhängiger Auflösung bleibt ein Integrationstest erforderlich. Der Inhalt wird erst mit aktivem Storefront-JavaScript geladen.

## Anleitung in der Administration (ab 1.0.13)

Unter **Einstellungen → Erweiterungen → IP2Location → Anleitung** steht die integrierte Anleitung unter der Route `/admin#/sec/ip2location/manual` zur Verfügung. Ein Rücklink führt zu den globalen Einstellungen. Der Dokumentationsinhalt liegt ausschließlich auf Deutsch in `docs/de-DE/manual.md`; bis zur Ergänzung weiterer Lokalisierungen erscheint er auch bei englischer Administrationssprache auf Deutsch. Navigation und Bedienelemente sind deutsch und englisch lokalisiert.

Die Markdown-Datei ist die redaktionelle Quelle. Das Node.js-Skript `scripts/build-manual.mjs` erzeugt daraus `src/Resources/app/administration/src/sec-ip2location/manual-content.generated.js`, das bereits im Plugin-Paket enthalten ist. Damit ist beim Update **kein `npm install`** nötig. Nur nach Änderungen an der Anleitung im Quellcode wird vor dem Administration-Build ausgeführt:

```bash
npm install
npm run build:manual
npm run check:manual
```

Die `.mjs`-Dateiendung aktiviert die ES-Modul-Syntax des Build-Skripts unabhängig von der `package.json`. Auf eine globale Einstellung `"type": "module"` wird bewusst verzichtet, damit der Shopware-6.6-Administration-Build weiterhin bestehende JavaScript-Importpfade auflösen kann.

Das Skript verwendet `markdown-it` ausschließlich während der Entwicklung, rendert kein rohes HTML aus Markdown und öffnet die enthaltenen Links mit `rel="noopener noreferrer"`. Es erfolgt kein externer Zugriff beim Öffnen der Administrationsanleitung. Die erzeugte JavaScript-Datei sollte nie manuell editiert werden. Sie muss bei Änderungen an der Markdown-Quelle neu generiert und eingecheckt werden. Der reguläre `bin/build-js.sh` führt `build:manual` **nicht** automatisch aus.

## API-Sperren, Quoten und gleichzeitige Anfragen (ab 1.1.0)

Bei HTTP 429 wird die API zentral für den jeweiligen Zugang gesperrt. Die Sperrfrist folgt `Retry-After` (Sekunden oder HTTP-Datum); ohne gültigen Wert gilt die nächste Mitternacht UTC. Bei HTTP 401 und bekannten 403-Konfigurationsfehlern bleibt die Sperre bis zum Wechsel des API-Schlüssels oder bis zum manuellen Zurücksetzen bestehen. Ein leerer oder nicht zuordenbarer HTTP 403 führt zu einer lokalen 24-Stunden-Sperre. Es erfolgt **kein automatischer Wechsel** vom schlüsselbasierten zum anonymen Zugang.

Unter **Einstellungen → Erweiterungen → IP2Location → API-Zugang und Sperre** siehst du die Zugangsart, eine aktive Sperre, den Grund, HTTP-Status, gegebenenfalls den API-Fehlercode und die Ablaufzeit. Die Schaltfläche **„Sperre zurücksetzen“** entfernt nur die **lokale** Sperre. Eine providerseitige Sperre wird damit nicht aufgehoben. Nach Ausschöpfung des anonymen Tagesbudgets werden bei einem Zurücksetzen höchstens **eine** neue Prüf-Anfrage und danach gegebenenfalls erneut eine Sperre zugelassen.

Anonyme Abfragen sind zusätzlich durch eine atomare Datenbank-Reservierung auf maximal **30 neue API-Anfragen pro UTC-Tag** begrenzt; bei einem API-Schlüssel gilt diese lokale Grenze nicht (gekaufte Credits sind möglich). Der Zähler umfasst vorsorglich auch reservierte Anfragen, die später mit einem Fehler enden. Bei parallelen Cache-Misses derselben IP wird eine MySQL-/MariaDB-Sperre (`GET_LOCK`) verwendet. Andere Besucher können parallel abgefragt werden. Ein kurzlebiger gemeinsamer Zwischeneintrag verhindert doppelte Abfragen auch bei getrennten Anwendungs-Caches auf mehreren Shopservern.

Für die zentrale Sperrverwaltung legt eine Shopware-Migration die Tabelle `sec_ip2location_api_state` an. Dort werden **keine Besucher-IPs im Klartext** und keine API-Schlüssel gespeichert; kurzlebige gemeinsame Ergebnisse sind über einen HMAC-Schlüssel referenziert. Für diese Implementierung sind eine gemeinsame MySQL-/MariaDB-Datenbank und die regulären Shopware-Migrationen erforderlich. Wenn die zentrale Koordination ausfällt, wird **keine** ungeschützte API-Anfrage ausgeführt: Der Alternativinhalt erscheint.

Die Erfolgs-Cache-Dauer bleibt über die Administration konfigurierbar. Fehler-Caching ist nun fest vorgegeben: **6 Stunden** für valide Ergebnisse ohne Koordinaten, **60 Sekunden** für temporäre Transport-, Server- oder JSON-Fehler. Dauerhafte Zugangssperren werden nicht als bloße IP-Fehler zwischengespeichert, sondern zentral geprüft. Bei allen Geolocation-Fehlern wird in beiden CMS-Blöcken der alternative Zweig ausgeliefert.

**Hinweis:** Die Anzeige der Sperre wird beim Öffnen der IP2Location-Einstellungen und über „Status aktualisieren“ abgefragt, nicht kontinuierlich im Hintergrund. Die Freigabe durch den API-Anbieter selbst lässt sich durch den lokalen Reset nicht erzwingen. „Zur Zeit unlimitiert.“ bedeutet, dass keine zusätzliche lokale Zugriffssperre aktiv ist; die täglichen Kontingente gelten weiterhin.

Falls der Statusspeicher nicht verfügbar ist, prüfe, ob die Plugin-Migration ausgeführt wurde und die Tabelle `sec_ip2location_api_state` existiert. Das Plugin führt bei reinen Lesezugriffen bewusst keine Datenbank-Schemaänderungen aus.

## Installation

1. ZIP in `custom/plugins/` entpacken; das Verzeichnis muss `custom/plugins/SecIp2Location` heißen.
2. `bin/console plugin:refresh` ausführen.
3. Bei Neuinstallation: `bin/console plugin:install --activate SecIp2Location`. Bei bereits installierter Vorversion: `bin/console plugin:update SecIp2Location` (anschließend bei Bedarf `plugin:activate`). **Nicht deinstallieren**, damit bestehende CMS-Blöcke erhalten bleiben.
4. Administration- und Storefront-Bundles erstellen: `bin/build-js.sh` beziehungsweise `bin/build-administration.sh` und `bin/build-storefront.sh`.
5. `bin/console theme:compile` und `bin/console cache:clear` ausführen.
6. Administration im Browser vollständig neu laden (Hard Reload).
7. Unter **Einstellungen → Erweiterungen → IP2Location** die globalen API-Einstellungen prüfen und speichern.
8. Beim standardmäßig aktiven Cookie-Handling im Shopware-Cookie-Manager die Zustimmung **IP-Standortbestimmung (IP2Location)** aktivieren, um innerhalb des Radius liegende Inhalte zu testen. Ohne Zustimmung wird nur der Außenzweig verwendet.
9. Unter **Inhalte → Erlebniswelten → Block hinzufügen → SEC Elements** **Einzelne Geolocation** oder **Mehrere Geolocations** auswählen. Beim Einzelblock die Einstellungszeile und zwei Inhalts-Slots konfigurieren; beim Mehrfachblock die globale Einstellungszeile, die Standort-Einstellungen und deren Inhalts-Slots sowie rechts den gemeinsamen Außenzweig.
10. Die korrekte Trusted-Proxy-Konfiguration sicherstellen, damit `Request::getClientIp()` die echte Besucher-IP erhält.

## Voraussetzungen

Shopware **6.6.x**, PHP 8.2 oder neuer, serverseitiger HTTPS-Zugriff auf `de.ipapi.is`, funktionierender Administration- und Storefront-Build und JavaScript auf der Storefront.

## Datenschutz

Die IP wird **nur bei vorhandener Zustimmung oder bewusst ausgeschalteter Einwilligungsprüfung** vom Shopserver an den deutschen ipapi.is-Endpunkt übertragen. Die serverseitige Übermittlung ist **keine Anonymisierung**. Der Anbieter stellt einen [Auftragsverarbeitungsvertrag](https://ipapi.is/dpa.html) bereit; die Einbindung, Rechtsgrundlage und Datenschutzhinweise sind vor Produktivbetrieb zu prüfen. Der feste deutsche Endpunkt hat laut Anbieter keinen automatischen Failover ins Ausland. Das Plugin schreibt selbst keine IP-Adressen im Klartext in Logs. Der reguläre Server-Log-Betrieb bleibt unberührt. Der optionale API-Schlüssel wird nur als HTTP-Header an den Anbieter übertragen und nicht in der Debug-Ausgabe gezeigt.

## Automatisierte Tests

Im Plugin-Hauptverzeichnis führt `npm test` sämtliche dauerhaften JavaScript-Administrationstests und isolierten PHP-Tests aus. Der Testlauf setzt Node.js und PHP voraus, benötigt jedoch keine laufende Shopware-Installation oder externe API-Abfragen. Tests für die Administrationsrouten und die Registrierung des eigenen Einstellungseinstiegs, die Geolocation-Auswertung, die lokale API-Kontingentverwaltung, Fehler-Cache-Zeiten, Sperrklassifikationen sowie die Bereinigung von Debug-Daten sind enthalten.

Zusätzliche Integrationstests in einer Shopware-6.6-Installation sind weiterhin erforderlich, insbesondere für den tatsächlichen „Konfigurieren“-Link, die Datenbanktransaktionen bei konkurrierenden Anfragen, die CMS-Speicherung, den JavaScript-Build und den Storefront-AJAX-Endpunkt mit aktiviertem HTTP-/Reverse-Proxy-Cache.

## Teststatus

Die isolierten Regressionstests prüfen die CMS-Standortverwaltung, die ipapi.is-Antwortverarbeitung, die zentrale Sperr- und Kontingentverwaltung, differenzierte Fehler-Cache-Zeiten, API-Statusrechte, die datensparsame Debug-Ausgabe und die Modulanmeldung. Die PHP-Routentests verwenden einen simulierten Routing-Konfigurator; die tatsächliche Registrierung muss zusätzlich in Shopware geprüft werden.

Für das Release-Paket 1.1.0 sind 30 JavaScript-Tests und 144 einzelne PHP-Prüfungen in fünf Testskripten erfolgreich durchgelaufen (PHP 8.5.13 in einer isolierten WebAssembly-Laufzeit). Die PHP- und JavaScript-Syntax, die XML- und JSON-Strukturen und der aktuelle Stand der generierten Anleitung wurden ebenfalls geprüft.

In der Shopware-6.6-Entwicklungsinstallation wurden die drei Plugin-Routen mit `debug:router`, die GET-Statusroute mit `router:match` und der API-Controller mit `debug:container` geprüft. Nach Cache-Leerung und Neustart des Webservers wurden die erweiterte Administrationsseite und die Storefront-Geolocation mit Debug-Modus durch den Entwickler im Browser erfolgreich gegengeprüft.

Nicht als Integrationstests abgedeckt sind insbesondere gleichzeitig konkurrierende Datenbankzugriffe, alle Varianten der CMS-Speicherung, sämtliche Administrationssprachen, die native „Konfigurieren“-Verlinkung sowie AJAX-Ausgabe und Cache-Invalidierung hinter einem Reverse Proxy.

## API-Routen prüfen

Die Administrationsseite verwendet für den Sperrstatus und die Rücksetzung zwei serverseitige API-Routen. Die beiden Administrationsrouten werden direkt in `src/SecIp2Location.php` über die Shopware-6.6-Methode `configureRoutes()` registriert. Der Storefront-Controller wird in derselben Methode über seine PHP-Attribute eingebunden. Separate `routes.php`-/`routes.xml`-Dateien sind nicht erforderlich.

Bei HTTP 404 auf der Statusabfrage sollte zuerst die Routenregistrierung geprüft werden:

```bash
bin/console cache:clear
bin/console debug:router api.action.sec-ip2location.api-status
bin/console debug:router api.action.sec-ip2location.api-status.reset
bin/console debug:router frontend.sec.ip2location.render
```

Falls eine dieser Routen weiterhin fehlt, zunächst sicherstellen, dass `SecIp2Location` aktiv ist und Shopware die aktuelle Plugin-Klasse lädt. Ist die GET-Route in der CLI registriert, liefert aber im Browser weiterhin HTTP 404, prüfe, ob CLI und Webserver dieselbe Shopware-Installation und Laufzeitumgebung verwenden. Leere den Symfony-Cache der tatsächlich verwendeten Umgebung und starte gegebenenfalls den PHP/Webserver-Prozess neu, damit dauerhaft laufende Worker oder ein veralteter PHP-OPcache den neuen Routenstand laden. Ein nicht authentifizierter HTTP-Aufruf der Statusroute kann anschließend erwartungsgemäß HTTP 401 liefern; der eigentliche Funktionstest erfolgt in der angemeldeten Administration. Ein JavaScript-Build allein behebt keinen fehlenden serverseitigen Routeneintrag.

Ist die API-Route vorhanden, aber der Status meldet einen nicht verfügbaren Zustandsspeicher, sind als Nächstes die Plugin-Migrationen und die Tabelle `sec_ip2location_api_state` zu prüfen. Ein HTTP 404 der Route selbst wird nicht durch diese Tabelle verursacht.

Bei aktiviertem Debug-Modus gibt das Storefront-Skript bereits beim Beginn des AJAX-Nachladens einen Hinweis in der Konsole aus. Fehlt auch diese Meldung, prüfe den Debug-Schalter, ob der betreffende CMS-Block gerendert wurde und ob die aktuellen Storefront-Assets eingebunden sind.

## Lizenz

MIT
