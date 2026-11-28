# Changelog

## [1.0.8] - 2026-11-28

- added: plugin icon

## [1.0.7] - 2026-11-28

- Optionales Textfeld „Test-IP-Adresse“ unmittelbar unter dem Debug-Modus in **Einstellungen → Erweiterungen → IP2Location** ergänzt.
- Bei aktivem Debug-Modus wird für die GeoIP-Abfrage und Distanzberechnung anstelle der Client-IP die konfigurierte öffentliche IPv4- oder IPv6-Testadresse verwendet; bei ausgeschaltetem Debug-Modus hat das Feld keine Wirkung.
- Ungültige und private Testadressen werden nicht an den Anbieter übertragen; der Debug-Status `invalid_debug_test_ip` erklärt den übersprungenen Aufruf, ohne auf die reale Besucher-IP zurückzufallen.
- In der Storefront-Debug-Ausgabe wird die IP-Quelle (`debug_test_ip`, `visitor_ip` oder `not_requested`) ausgewiesen.
- Bestehende Consent-Prüfung unverändert beibehalten: Eine erforderliche Einwilligung wird auch bei gesetzter Test-IP verlangt.
- README aktualisiert und Hinweise zu Tests auf `localhost` ergänzt.

## [1.0.6] - 2026-11-28

- Optionales Cookie-Consent-Handling in der Systemkonfiguration unter Einstellungen → Erweiterungen → IP2Location ergänzt; standardmäßig ist die Einwilligung **erforderlich**.
- Einwilligung „IP-Standortbestimmung (IP2Location)“ dynamisch in den Shopware-6.6-Cookie-Manager eingebunden (Deutsch und Englisch, Laufzeit 30 Tage).
- IP-Übermittlung an die Free-/Pro-API bei fehlender Zustimmung **serverseitig** verhindert; ohne Zustimmung gilt der Besucher als „außerhalb“.
- CMS-Blöcke werden beim Akzeptieren oder Widerrufen der Zustimmung neu geladen; laufende Requests werden abgebrochen und zuvor geladene Inhalte bis zur Neuauswertung verborgen.
- Debug-Ausgabe `API Response: null` bei ausgelassener API-Abfrage, HTTP-/JSON-Fehlern und Transportproblemen durch strukturierte Diagnoseobjekte ersetzt; tatsächliche API-Fehlerantworten bleiben sichtbar.
- Debug-Cache auf einen neuen Namensraum umgestellt, damit alte leere Einträge aus Version 1.0.5 die Diagnose nicht verfälschen.
- README und Changelog entsprechend erweitert.

## [1.0.5] - 2026-11-28

- Koordinatenfelder im CMS-Editor von zwei auf sieben darstellbare Nachkommastellen angehoben (Schrittweite 0,0000001 Grad).
- Globalen Debug-Modus ergänzt: Die Storefront-Konsole zeigt API-Antwort, berechnete Distanz, Radius, Positionsergebnis sowie Cache- und Fehlerstatus.
- Alternativen Pro-API-Zugang über `https://ipwhois.pro/` samt Passwortfeld für den API-Schlüssel integriert; Free bleibt Standard.
- Keine automatische Free-Fallback-Abfrage bei Pro-Fehlern; fehlender API-Schlüssel zählt als außerhalb des Radius.
- Cache pro Zugangsmodus, API-Schlüssel und Debug-Status getrennt; API-Rohdaten werden ausschließlich im Debug-Cache gespeichert.
- API-Schlüssel wird aus Debug-Antworten entfernt und nicht an den Browser gesendet.
- README einschließlich Bedienung, Limitierungen und Datenschutzhinweisen aktualisiert.


## [1.0.4] - 2026-11-27

- Registrierung aller CMS-Block- und Elementkomponenten auf das für Shopware 6.6 erforderliche Namensschema `sw-cms-*` korrigiert.
- Block-Rendering im Editor mit offiziellen Vue-Slots statt verschachtelten `sw-cms-slot`-Elementen implementiert.
- Sichtbare Blockvorschau und bearbeitbare Einstellungen-/Inhalts-Slots einschließlich zweier konfigurierbarer Zweige ergänzt.
- Einstellungen-Element für Koordinaten, Radius und Verhaltensmodi mit deutschen und englischen Snippets überarbeitet.
- Eigenen Administrationsbereich unter **Einstellungen → Erweiterungen → IP2Location** mit globaler ipwho.is-Konfiguration hinzugefügt.
- API-Aktivierung, Timeout sowie Erfolgs- und Fehler-Cache-Dauer über Shopwares Systemkonfiguration steuerbar gemacht.
- README für die Aktualisierung von Bestandsinstallationen, Bedienung, Caching und Datenschutz ergänzt.
- Paketversion auf 1.0.4 angehoben.

## [1.0.3] - 2026-11-27

- CMS-Page-Loader-Dependency auf den in Shopware 6.6 registrierten konkreten Service `SalesChannelCmsPageLoader` geändert.
- Constructor-Type-Hint des Controllers entsprechend korrigiert.
- Paketversion auf 1.0.3 angehoben.

## [1.0.2] - 2026-11-27

- Controller-Aktion von `renderBlock()` in `renderLocationBlock()` umbenannt, um eine Kollision mit `AbstractController::renderBlock()` von Symfony zu vermeiden.
- Bestehende AJAX-Route unverändert beibehalten.
- Paketversion auf 1.0.2 angehoben.

## [1.0.1] - 2026-11-27

- PSR-4-Autoloading für den Namespace `Sec\Ip2Location\` korrigiert, damit Shopware die Plugin-Basisklasse und die weiteren PHP-Klassen laden kann.
- Paketversion auf 1.0.1 angehoben.

## [1.0.0] - 2026-11-22

- Erster CMS-Block mit konfigurierbarem Radius und zwei auswählbaren CMS-Element-Slots.
- Kostenlose, kommerziell nutzbare IP-Geolocation über ipwho.is integriert.
- Haversine-Distanzprüfung und Fallback „außerhalb“ bei unbekannter IP implementiert.
- IP-Geolocation-Cache und isolierte, nicht cachebare AJAX-Auslieferung ergänzt.
- Deutsche Dokumentation mit Installations-, Limitierungs- und Datenschutzhinweisen hinzugefügt.
