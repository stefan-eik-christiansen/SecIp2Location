# Changelog

## [1.1.2] - 2026-12-26

- Native Reiter und Ausrichtung in die gemeinsame Anleitungskomponente verschoben. Modulbezogene IDs, versionsgebundene Styles und Versionsdaten ergänzt.

## [1.1.1] - 2026-12-26

- Zweisprachige Anleitung über native Reiter in die IP2Location-Einstellungen integriert.
- Ungespeicherte Eingaben beim Reiterwechsel erhalten und die bisherige Direktadresse beibehalten.
- Gemeinsame Kapitel-IDs für Deutsch und Englisch einschließlich API-Zugang und Sperre ergänzt.
- Tests für gemeinsame Einstellungsseite, Sprachwechsel und ipapi.is-Hinweise angepasst.

## [1.1.0] - 2026-12-26

- Geolocation-Anbieter vollständig auf ipapi.is mit festem deutschem Endpunkt `de.ipapi.is` umgestellt; API-Schlüssel optional, anonyme Nutzung ohne Konto möglich.
- Zentrale, zugangsbezogene Sperrverwaltung eingeführt, einschließlich `Retry-After` bei HTTP 429 und automatischer Freigabe nach Fristablauf.
- HTTP 401 sowie die dokumentierten Fehlercodes bei HTTP 403 differenziert behandelt: Konfigurationsfehler sperren bis zur Korrektur oder zum manuellen Zurücksetzen, Firewall-/unbekannte Sperren für 24 Stunden.
- API-Sperrstatus, Fehlercode, Ablaufzeit und Rücksetzknopf in den globalen Administrations-Einstellungen ergänzt; die Rücksetzung erlaubt bei erschöpftem anonymen Tagesbudget höchstens eine erneute Prüf-Anfrage.
- Status ohne zusätzliche Zugriffssperre mit „Zur Zeit unlimitiert.“ gekennzeichnet; bestehende Kontingentangaben bleiben erhalten. Nicht verfügbare Statusdaten werden mit einem Diagnosehinweis angezeigt.
- Atomare Reservierung des anonymen Tageskontingents von 30 Anfragen und koordinierte gleichzeitige Abfragen derselben IP über Datenbank-Sperren ergänzt; andere IP-Anfragen bleiben parallel möglich.
- Gemeinsame, kurzlebige Ergebnisweitergabe zwischen Shopservern ergänzt, ohne IP-Adressen oder Zugangsdaten im Klartext in der neuen Status-Tabelle zu speichern.
- Fehler-Caching nach Fehlerart differenziert: 6 Stunden für unbekannte Koordinaten, 60 Sekunden bei vorübergehenden Ausfällen; die bisherige pauschale Fehler-Cache-Einstellung entfernt.
- Einheitliche Außenalternative bei Geolocation-Fehlern und kurze Konsolenwarnungen bei erreichten Limits und sonstigen API-Fehlern für beide CMS-Blöcke ergänzt; Meldungen auf jeweils eine pro Seite begrenzt.
- Cookie-Texte für den deutschen ipapi.is-Endpunkt konkretisiert und den AVV von ipapi.is in den globalen Einstellungen verlinkt; bestehende Einwilligungen werden nicht zurückgesetzt.
- Browser-Diagnose um Endpunkt, verbleibende Cache-Dauer, Sperrfrist und Informationen zu fehlgeschlagenen AJAX-Aufrufen ergänzt; API-Rohantworten werden auch im Debug-Modus nicht mehr im Cache gespeichert.
- Nicht interpretierbare HTTP-Antworttexte aus der Browser-Diagnose entfernt und die Maskierung möglicher Zugangsdaten erweitert.
- API-Status-, Reset- und Storefront-Routen über `SecIp2Location::configureRoutes()` registriert.
- `extensionEntryRoute` für die Plugin-Administrationsseite registriert. Der native „Konfigurieren“-Link in der Erweiterungsliste kann in Shopware 6.6 weiterhin die Standardkonfiguration öffnen.
- Datenbankmigration für die Sperr- und Kontingentverwaltung ergänzt; bestehende CMS-Elemente und deren gespeicherte Inhalte unverändert belassen.
- Dauerhafte Regressionstests für die API-Integration, Sperrverwaltung, Fehler-Caching, Routenregistrierung, Statusanzeige, Debug-Ausgabe und integrierte Anleitung ergänzt; JavaScript- und PHP-Tests über `npm test` gemeinsam ausführbar gemacht.
- README und deutschsprachige Administrationsanleitung abschließend aktualisiert, API-Status und Sperre erläutert, Hinweise zur Diagnose eines HTTP 404 trotz registrierter Route ergänzt und die integrierte HTML-Anleitung neu generiert.

## [1.0.16] - 2026-12-24

- Geolocation-Anbieter von ipwho.is/ipwhois.pro auf ipapi.is umgestellt, mit festem deutschem Endpunkt `de.ipapi.is`.
- Optionales API-Schlüsselfeld ergänzt: anonyme Abfragen funktionieren ohne Konto, mit Schlüssel wird das höhere kostenlose Kontingent genutzt.
- Vorherige Free-/Pro-Umschaltung entfernt und das globale Aktivierungsfeld anbieterneutral belassen.
- Neue Antworten mit flachen `lat`/`lon`-Feldern (anonym) und verschachtelten `location.latitude`/`location.longitude`-Feldern (mit Schlüssel) unterstützt.
- Bestehenden Cache von früheren Anbieterantworten getrennt; die bisherigen Cache-Zeiten unverändert belassen.
- Einheitliche Außenalternative bei Geolocation-Fehlern (auch wenn die reguläre Außenanzeige ausgeblendet wäre) und kurze Konsolenhinweise bei API-Fehlern und Limitüberschreitungen für beide CMS-Blöcke ergänzt.
- API-, Datenschutz- und Anwenderdokumentation auf ipapi.is umgestellt und bestehende Geolocation-Tests erweitert.

## [1.0.15] - 2026-12-22

- Eigenen Override der CMS-Sidebar entfernt, der bei Kombination mit anderen Erweiterungen die Blockauswahl beeinträchtigen konnte.
- Blockkategorie „SEC Elements“ wieder über die native dynamische Kategorieauswahl von Shopware 6.6 bereitgestellt; beide Geolocation-Blöcke und die Blöcke anderer Erweiterungen bleiben in derselben Kategorie verfügbar.
- Nicht mehr benötigte Sidebar-Vorlage und CSS-Regeln entfernt; die CMS-Blockvorschauen und die normale Drag-and-drop-Auswahl bleiben bestehen.
- README und Anleitung an die native Auswahl angepasst und Regressionstests zur Sidebar-Kompatibilität ergänzt.

## [1.0.14] - 2026-12-19

- Webpack-Buildfehler bei der Administration behoben: Die unnötige globale ES-Modul-Konfiguration in `package.json` entfernt, damit Shopwares vorhandene Importpfade wieder aufgelöst werden.
- Markdown-Build über `scripts/build-manual.mjs` unverändert erhalten und Regressionstest für die Modulkonfiguration ergänzt.
- Versionsangaben in der Anleitung und dem generierten HTML-Inhalt auf 1.0.14 aktualisiert.

## [1.0.13] - 2026-12-19

- Neue Administrationsseite `/admin#/sec/ip2location/manual` mit der deutschsprachigen Anleitung als gerendertem HTML ergänzt.
- Schaltfläche „Anleitung“ in den globalen IP2Location-Einstellungen und Rücknavigation zur Einstellungsseite ergänzt.
- `docs/de-DE/manual.md` als zentrale Markdown-Quelle und `scripts/build-manual.mjs` zum Erzeugen des eingebundenen HTML-Moduls hinzugefügt.
- Deutsch- und englischsprachige Beschriftungen, Formatierung für die Anleitung und Regressionstests ergänzt.

## [1.0.12] - 2026-12-19

- Pfeiltasten zum Verschieben bereits angelegter Standorte im CMS-Editor ergänzt; die nicht mögliche Richtung am Anfang beziehungsweise Ende ist deaktiviert.
- Koordinaten, Radius, Anzeigemodus und CMS-Inhalt werden beim Verschieben gemeinsam mit dem Standort getauscht; die technischen CMS-Slot-IDs bleiben erhalten.
- Deutsche und englische Beschriftungen sowie Regressionstests zur Standortreihenfolge ergänzt.

## [1.0.11] - 2026-12-18

- Standortverwaltung des Mehrfachblocks direkt in der CMS-Arbeitsfläche ergänzt: Hinzufügen bis zu 15 und Entfernen beliebiger aktiver Standorte ab mindestens einem Standort.
- Beim Entfernen eines Standorts rücken die folgenden Koordinaten, Einstellungen und CMS-Inhalte in der Standortreihenfolge nach.
- Die gemeinsame Kategorie SEC Elements als aufklappbare Struktur mit direkt per Drag-and-drop auswählbaren Blöcken im CMS-Menü dargestellt.
- Blöcke anderer Erweiterungen mit derselben Kategorie bleiben im Strukturbaum sichtbar; die regulären Kategorien behalten ihre bisherige Auswahl.

## [1.0.10] - 2026-12-18

- Fehler beim Speichern von Erlebniswelten mit „Mehrere Geolocations“ behoben: Alle 15 Standort- und Inhalts-Slots bleiben im CMS-Editor initialisiert, auch wenn sie aktuell ausgeblendet sind.
- Allen CMS-Slots schon beim Anlegen eines Blocks eine eigene Standardkonfiguration zugewiesen, damit Shopwares Slot-Validierung nicht auf `undefined` trifft.
- Im CMS-Editor bedingtes Entfernen von Slots (`v-if`) durch reine Sichtbarkeitssteuerung (`v-show`) ersetzt, damit auch in Bestandsblöcken ausgeblendete Slots initialisiert bleiben.
- Dieselbe Absicherung für ausgeblendete Inhalts-Slots des bestehenden Blocks „Einzelne Geolocation“ umgesetzt.
- Vier neue Administration-Regressionstests für die 32 Mehrfach-Slots, den Einzelblock und die Sichtbarkeit ergänzt.
- Technische Slot-Namen, Standortkonfiguration und Storefront-Ausgabe unverändert beibehalten.

## [1.0.9] - 2026-12-17

- Zweiten CMS-Block „Mehrere Geolocations“ in der gemeinsamen Kategorie „SEC Elements“ ergänzt; der bisherige Einzelblock und seine gespeicherten Slots bleiben unverändert.
- Bis zu 15 nummerierte Standortbereiche mit eigenen Koordinaten, Radius, Anzeigemodus und austauschbarem CMS-Element sowie einem gemeinsamen Außenzweig rechts eingerichtet.
- Globale Trefferauswahl „Alle“, „Nächstgelegener“ oder „Erster in CMS-Reihenfolge“ für überschneidende Radien hinzugefügt; Standortanzahl zwischen 1 und 15 einstellbar.
- Gebündelte Standortauswertung mit einer AJAX-Anfrage und einer gemeinsamen IP-Geolokalisierung realisiert; nur anzuzeigende CMS-Slots werden serverseitig aufgelöst und ausgeliefert.
- Optionale Platzhalterhöhe zur Verringerung von Layoutverschiebungen während des Nachladens ergänzt.
- Deutsche und englische Administration-Texte, Debug-Informationen und README erweitert.

## [1.0.8] - 2026-12-17

- CMS-Block im deutschen Backend in „Einzelne Geolocation“ und im englischen Backend in „Single Geolocation“ umbenannt; Vorschau und Blockeinstellungs-Element entsprechend angepasst.
- CMS-Block von „Text“ in die gemeinsame Kategorie „SEC Elements“ (`sec-elements`) verschoben; bereits vorhandene CMS-Blöcke anderer Erweiterungen werden nicht verändert.
- Deutsch- und englischsprachigen Kategorienamen unabhängig von anderen Plugins registriert.
- README mit aktualisiertem Kategoriepfad und Blocknamen ergänzt.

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
