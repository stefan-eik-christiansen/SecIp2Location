# SecIp2Location – Anleitung für Shopware 6.6

**Version 1.1.1 · Stand: 26.12.2026**

Mit SecIp2Location kannst du Inhalte einer Erlebniswelt abhängig vom ungefähren Standort eines Shopbesuchers anzeigen. Du kannst einen einzelnen Standort oder bis zu 15 Filialen bzw. Verkaufsstellen in einem CMS-Block konfigurieren.

## 1. Geokoordinaten einer Filiale ermitteln

Du benötigst den **Breitengrad (Latitude)** und den **Längengrad (Longitude)**. Ein API-Schlüssel ist für die manuelle Koordinatensuche nicht erforderlich.

### Mit Google Maps

1. Öffne [Google Maps](https://www.google.com/maps).
2. Suche nach dem Namen oder der Adresse der Filiale.
3. Vergrößere die Karte und prüfe die genaue Lage des Gebäudes beziehungsweise Eingangs.
4. Klicke mit der **rechten Maustaste** auf den gewünschten Punkt.
5. Klicke im Kontextmenü auf die oben angezeigten Koordinaten, um sie zu kopieren.
6. Übernimm die **erste Zahl als Breitengrad** und die **zweite als Längengrad**.

### Mit OpenStreetMap

1. Öffne [OpenStreetMap](https://www.openstreetmap.org/).
2. Suche nach der Filiale oder ihrer Adresse und vergrößere die Karte.
3. Klicke mit der **rechten Maustaste** auf den gewünschten Punkt.
4. Wähle **„Adresse anzeigen“** (*Show address*).
5. Lies die Koordinaten in der geöffneten Seitenleiste beziehungsweise dem angezeigten Standort-Link ab.
6. Übernimm die **erste Zahl als Breitengrad** und die **zweite als Längengrad**.

**Beispielwerte (keine konkrete Filiale):**

| Feld | Wert |
| --- | --- |
| Breitengrad (Latitude) | `53.5500000` |
| Längengrad (Longitude) | `10.0000000` |
| Radius | `25` km |

Die Koordinaten werden als Dezimalzahlen eingegeben und unterstützen bis zu **sieben Nachkommastellen**. Das konkrete Dezimaltrennzeichen im Eingabefeld kann von der Spracheinstellung der Administration abhängen.

## 2. Globale IP2Location-Einstellungen prüfen

Öffne **Einstellungen → Erweiterungen → IP2Location**.

1. Aktiviere **„IP-Geolocation aktivieren“**.
2. Lass das Feld **„ipapi.is API-Schlüssel (optional)“** leer, um ohne Konto zu testen (30 Abfragen täglich je Server-IP), oder trage den Schlüssel eines kostenlosen Kontos ein (1.000 Abfragen täglich). Die Abfrage erfolgt ausschließlich über den deutschen Endpunkt `de.ipapi.is`.
3. Lass **„Einwilligung vor Übermittlung der Besucher-IP verlangen“** aktiviert, wenn die Standortabfrage von der Zustimmung im Shopware-Cookie-Manager abhängig sein soll. Diese Option ist standardmäßig aktiv.
4. Belasse Timeout und Cache-Dauer zunächst auf den Standardwerten, sofern kein besonderer Bedarf besteht.
5. Speichere die Einstellungen.

**Wichtig:** Ohne die erforderliche Cookie-Einwilligung wird keine IP an die externe API übermittelt. Das Plugin behandelt den Besucher dann wie „Außerhalb des Radius / IP unbekannt“.

### API-Zugang und Sperre

Auf der erweiterten Einstellungsseite findest du unter **API-Zugang und Sperre** den aktuellen Zugangsstatus und die Kontingentinformationen.

- **„Zur Zeit unlimitiert.“** bedeutet, dass keine zusätzliche lokale Zugriffssperre aktiv ist. Die Tageskontingente des Anbieters gelten trotzdem.
- Ohne API-Schlüssel siehst du die heute reservierten Anfragen im Verhältnis zur lokalen Tagesgrenze. Mit Schlüssel kann das zuletzt vom Anbieter gemeldete Restkontingent angezeigt werden.
- Bei nicht verfügbarem Status prüfe, ob die Plugin-Migrationen ausgeführt wurden und die Tabelle `sec_ip2location_api_state` vorhanden ist.
- Bei einer Sperre erscheinen Sperrgrund und, soweit verfügbar, HTTP-Status, API-Fehlercode und Ablaufzeit.
- Über **„Status aktualisieren“** kannst du den aktuellen Status erneut abfragen.
- **„Sperre zurücksetzen“** entfernt nur die lokale Sperre. Eine Sperre des API-Anbieters bleibt bestehen. Ist das anonyme Tagesbudget erschöpft, wird höchstens eine erneute Prüf-Anfrage zugelassen.

Bei API-Fehlern oder ausgeschöpftem Kontingent verwenden beide CMS-Blöcke den Alternativinhalt für „Außerhalb des Radius / IP unbekannt“, auch wenn der reguläre Außenzweig ausgeblendet wäre. Die Browser-Konsole meldet bei erreichtem Limit `Geolocation request limit reached.` und bei anderen Anforderungsfehlern `Geolocation request failed.`.

**Hinweis:** Über **Einstellungen → Erweiterungen → IP2Location** erreichst du die vollständige Einstellungsseite mit Sperrstatus, AVV und Anleitung.

## 3. Einzelne Geolocation einrichten

1. Öffne **Inhalte → Erlebniswelten** und bearbeite eine Erlebniswelt.
2. Öffne **Blöcke hinzufügen** und wähle im Shopware-Kategoriefeld **„SEC Elements“**.
3. Ziehe **„Einzelne Geolocation“** aus der angezeigten Blockliste in die Erlebniswelt.
4. Klicke auf **„Einzelne Geolocation – Blockeinstellungen“** und öffne das Zahnrad zur Elementkonfiguration.
5. Trage Breitengrad, Längengrad und **„Radius (Kilometer)“** ein.
6. Lege für **„Innerhalb des Radius“** und **„Außerhalb des Radius / IP unbekannt“** jeweils fest, ob das ausgewählte CMS-Element angezeigt oder der gesamte Block nicht gerendert werden soll.
7. Bearbeite die gewünschten CMS-Elemente der beiden Zweige und speichere die Erlebniswelt.

Bei **„Gesamten Block nicht rendern“** wird der entsprechende Inhalt nicht ausgegeben.

## 4. Mehrere Geolocations einrichten

1. Öffne **Inhalte → Erlebniswelten** und ziehe aus **SEC Elements** den Block **„Mehrere Geolocations“** in dein Layout.
2. In der linken Spalte findest du mindestens **Standort 1**. Klicke auf seinen Bereich **„Standort – Koordinaten und Verhalten“** und öffne die Einstellungen über das Zahnrad.
3. Hinterlege für diesen Standort **Breitengrad, Längengrad, Radius** sowie **„Verhalten für diesen Standort“**.
4. Konfiguriere im zugehörigen Inhaltsbereich ein CMS-Element, zum Beispiel Text mit Filialanschrift und Link zur Anfahrt.
5. Klicke direkt im CMS-Block auf **„Standort hinzufügen“**, um weitere Standorte anzulegen. Wiederhole die Konfiguration. Erlaubt sind **1 bis 15 Standorte**.
6. Rechts konfigurierst du den gemeinsamen Alternativinhalt **„Außerhalb des Radius / IP unbekannt“**. Dieser kann beispielsweise auf einen allgemeinen Filialfinder verweisen.
7. Öffne **„Mehrere Geolocations – Einstellungen“**, um die Trefferauswahl und gegebenenfalls eine Platzhalterhöhe festzulegen.
8. Speichere die Erlebniswelt.

### Standorte direkt im CMS verwalten

- **Hinzufügen:** „Standort hinzufügen“ legt einen weiteren Standort an, solange weniger als 15 vorhanden sind.
- **Entfernen:** „Standort entfernen“ löscht den betreffenden Standort aus der aktiven Liste; nachfolgende Standorte rücken samt Inhalten auf. Bei nur einem Standort ist das Entfernen deaktiviert.
- **Nach oben verschieben (↑):** Tauscht den Standort mit dem vorherigen. Beim ersten Standort deaktiviert.
- **Nach unten verschieben (↓):** Tauscht den Standort mit dem folgenden. Beim letzten Standort deaktiviert.

Beim Verschieben werden **Koordinaten, Radius, Verhalten und CMS-Inhalt zusammen** verschoben. Die Änderung der Reihenfolge wird beim Speichern der Erlebniswelt übernommen.

### Verhalten bei mehreren passenden Standorten

Unter **„Mehrere Geolocations – Einstellungen“ → „Treffer bei überlappenden Radien“** kannst du wählen:

| Einstellung | Ergebnis |
| --- | --- |
| **Alle passenden Standorte** | Alle passenden Standorte mit aktiviertem Inhalt erscheinen in CMS-Reihenfolge. |
| **Nur den nächstgelegenen Standort** | Der Standort mit dem geringsten berechneten Luftlinienabstand wird ausgewählt. |
| **Nur den ersten Standort in CMS-Reihenfolge** | Der erste passende Standort gemäß der Reihenfolge im CMS wird ausgewählt. |

Die Pfeiltasten sind besonders für **„Nur den ersten Standort in CMS-Reihenfolge“** relevant: Sie ändern, welcher Standort bei überlappenden Radien Vorrang hat.

Ein Standort, dessen Verhalten auf **„Diesen Standort nicht rendern“** steht, zählt bei der Trefferauswahl trotzdem als Treffer. Er wird nicht automatisch durch den Alternativinhalt ersetzt. Die Alternative wird nur verwendet, wenn **kein** Standort passt oder die IP nicht ermittelt werden kann.

Optional kann eine **Platzhalterhöhe während des Ladens** eingestellt werden, um sichtbare Layoutverschiebungen beim asynchronen Nachladen zu verringern.

## 5. Standortzuordnung testen

1. Öffne **Einstellungen → Erweiterungen → IP2Location**.
2. Aktiviere den **„Debug-Modus (Browser-Konsole)“**.
3. Für Tests auf `localhost` trage optional eine **öffentliche Test-IP-Adresse** ein. Lokale Adressen wie `127.0.0.1` oder `::1` können nicht geolokalisiert werden.
4. Stelle sicher, dass die erforderliche Zustimmung zur IP-Standortbestimmung im Shopware-Cookie-Manager erteilt wurde.
5. Öffne die Storefront-Seite und die Entwicklerwerkzeuge des Browsers (Konsole).
6. Suche nach **`[SecIp2Location] Geolocation`**. Prüfe API-Antwort, Entfernung und ausgewählten Zweig. Bei aktiviertem Debug-Modus erscheint bereits vor dem AJAX-Aufruf der Hinweis „CMS-Block wird geladen.“; bei einem fehlgeschlagenen HTTP-Aufruf wird dessen Status ausgegeben.
7. Deaktiviere nach dem Test den Debug-Modus und leere das Test-IP-Feld.

**Achtung:** Debug-Modus und Test-IP gelten global; die Debug-Ausgabe kann auch von Shopbesuchern in deren Browser-Konsole gesehen werden. Bei einem Cache-Treffer zeigt `API Response` den Status `cached_without_api_response`, da API-Rohantworten aus Datenschutzgründen nicht zwischengespeichert werden. Die Standortauswahl, HTTP-/Fehlerdiagnose und verbleibende Cache-/Sperrzeit bleiben verfügbar.

**Datenschutz:** Die IP-Abfrage erfolgt ausschließlich serverseitig über `https://de.ipapi.is/`. Bei aktivierter Einwilligungsprüfung wird vor der Übermittlung die Zustimmung aus dem Shopware-Cookie-Manager kontrolliert. Der [Auftragsverarbeitungsvertrag von ipapi.is](https://ipapi.is/dpa.html) ist über die globalen Einstellungen verlinkt. Die rechtliche Prüfung der Verarbeitung liegt beim Shopbetreiber.

## 6. Hinweise zur Genauigkeit und Ausgabe

- Die IP-Geolocation liefert eine **ungefähre Besucherposition**, keine GPS-Ortung. Kleine Radien können zu Fehlzuordnungen führen.
- Der Abstand zwischen Besucherposition und Filiale wird als **Luftlinie**, nicht als Straßenentfernung, berechnet.
- Standortabhängige Inhalte werden nach dem Laden der Seite **asynchron** eingefügt. Ohne Storefront-JavaScript bleiben sie verborgen.
- Die Seite selbst kann weiterhin über Shopwares HTTP-Cache ausgeliefert werden; die standortabhängige Ausgabe wird individuell ermittelt.
- Die manuelle Koordinatensuche über Google Maps oder OpenStreetMap ist **unabhängig** von der späteren Besucherortung über ipapi.is.

---

**Gültig für:** SecIp2Location 1.1.1 · Shopware 6.6.x
