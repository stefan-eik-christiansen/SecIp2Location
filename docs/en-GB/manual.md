# SecIp2Location for Shopware 6.6

**Version 1.1.2 · 26 December 2026**

Show different Shopping Experience content based on a visitor’s approximate location. Use one location or set up to 15 branches in one block.

## 1. Find a branch’s coordinates

You need latitude and longitude. Looking them up manually requires no API key.

### Google Maps

1. Search for the branch or its address in [Google Maps](https://www.google.com/maps).
2. Zoom in and right-click the building or entrance.
3. Click the coordinates at the top of the menu to copy them. The first number is latitude and the second is longitude.

### OpenStreetMap

1. Search for the branch in [OpenStreetMap](https://www.openstreetmap.org/) and zoom in.
2. Right-click the entrance and select **Show address**.
3. Read the coordinates in the sidebar or location link. Latitude comes first.

| Example field | Value |
| --- | --- |
| Latitude | `53.5500000` |
| Longitude | `10.0000000` |
| Radius | 25 km |

Coordinates support up to seven decimal places. The decimal separator can depend on the Administration language.

## 2. Check global settings

Open **Settings → Extensions → IP2Location**.

1. Enable IP geolocation.
2. Leave the optional ipapi.is API key blank for anonymous use (30 requests per day per server IP). A free account with a key allows 1,000 daily requests. The plugin sends lookups to the German endpoint `de.ipapi.is`.
3. Leave the default consent requirement enabled to make lookups depend on the Shopware cookie manager. Without the required consent, the extension sends no IP address to the provider and uses the outside or unknown branch.
4. Start with the default timeout and cache duration.
5. Save your changes.

### API access and lock

Open **Settings → Extensions → IP2Location** for the full settings page, including the status panel, data processing agreement and manual.

- **Currently unrestricted.** means no local lock is active. Provider quotas still apply.
- Without a key, check the number of requests reserved today against the local daily budget. With a key, the last remaining quota reported by the provider may be displayed.
- For a blocked request, check the reason, HTTP status, API error code and expiry time when available. Choose **Refresh status** to check again.
- **Reset lock** clears only the local lock. Provider restrictions remain in effect. Once the anonymous daily budget is exhausted, resetting allows at most one probe request.
- An unavailable status is different from unrestricted access. Check that the plugin migrations have run and that the `sec_ip2location_api_state` table exists.

Both CMS blocks use the outside or unknown fallback for API errors and exhausted quotas, even if the normal outside branch is hidden. The browser console reports `Geolocation request limit reached.` or `Geolocation request failed.` respectively for limits and other request failures.

## 3. Set up a single location

1. Edit a layout under **Content → Shopping Experiences**.
2. Open the block selector, choose **SEC Elements** and drag the single geolocation block into the layout.
3. Select the block settings element and click the gear icon.
4. Enter latitude, longitude and radius in kilometres.
5. For each branch (inside and outside or unknown), choose whether to display its CMS element or hide the entire block.
6. Edit the content for both branches and save the layout.

## 4. Set up multiple locations

1. Drag the multiple geolocations block from **SEC Elements** into the layout.
2. Open the coordinates and behaviour settings for the first location using the gear icon.
3. Enter latitude, longitude and radius. Choose how this location should behave and edit its CMS content.
4. Add more locations as needed. Each block supports 1 to 15 locations.
5. On the right, configure the shared fallback for visitors outside every radius or with an unknown IP location. For example, link to your store finder.
6. Open the multiple geolocations settings, choose how to handle overlapping areas and optionally reserve space while loading. Save the layout.

### Manage locations in the editor

Use **Add location** until you reach 15. **Remove location** moves the remaining entries up and is unavailable for the last remaining entry. The up and down arrows move coordinates, radius, behaviour and content together. The first entry cannot move up and the last cannot move down. Save the layout to keep your changes.

### Handle overlapping areas

| Selection | Result |
| --- | --- |
| All matches | Display enabled matches in layout order. |
| Nearest | Select the shortest straight-line distance. |
| First in layout order | Select the first matching location. Use the arrows to change priority. |

A location set to **Do not render this location** still counts as a match. The fallback appears only when no location matches or the visitor’s location is unknown. A placeholder height can reduce layout shifts during loading.

## 5. Test location matching

1. In **Settings → Extensions → IP2Location**, enable debug mode.
2. For local testing, enter a public test IP address. Loopback addresses such as `127.0.0.1` and `::1` cannot be located.
3. Save the settings and grant consent in the cookie manager if required.
4. Open the storefront and search the browser console for `[SecIp2Location] Geolocation`. Check the provider response, distance and selected branch.
5. Disable debugging, clear the test IP and save again.

**Important:** Both settings apply globally. Visitors can see debug output in their own browser consoles.

In debug mode, the console logs the start of the CMS request and the HTTP status of failed requests. On a cache hit, `API Response` shows `cached_without_api_response`. Raw provider responses are not cached. The selected location, HTTP and error diagnostics and remaining cache or lock time remain available.

**Privacy:** Lookups run on the server via `https://de.ipapi.is/`. When consent checks are enabled, the plugin checks the cookie manager before sending the IP address. Review the [ipapi.is Data Processing Agreement](https://ipapi.is/dpa.html) linked in the settings and assess the processing for your shop.

## 6. Accuracy and rendering

IP location is approximate. A small radius may exclude nearby visitors. Distances are straight-line distances, not driving distances.

Location-specific content loads asynchronously and stays hidden without storefront JavaScript. The surrounding page can still use Shopware’s HTTP cache. The map used to find the branch coordinates is independent of the visitor lookup service.
