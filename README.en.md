# SecIp2Location

Display CMS content based on the approximate location of a visitor’s IP address. Configure one location or up to 15 locations in a Shopping Experience block. See the [English manual](docs/en-GB/manual.md) for setup, consent and debugging.

## Installation

Install and activate SecIp2Location in a Shopware 6.6.x development shop. Build the Administration and storefront using the project’s standard tools. The generated manual modules are included.

## Administration

Open **Settings → Extensions → IP2Location → Manual**. Unsaved fields survive tab changes. Save before leaving or reloading the page. Open `/admin#/sec/ip2location/manual?chapter=api-status` for API limits and local locks. The server uses `de.ipapi.is` with an optional key. See the [provider agreement](https://ipapi.is/dpa.html) and check consent settings before deployment.

Choose a language in the table of contents. Automatic selection follows the Administration language with German as the fallback. The extension embeds reference implementation 0.1.7 for specification 0.1.0.

After editing Markdown or the manifest, run these commands from the plugin root before building the Administration. Commit the generated modules with the sources.

```bash
npm ci --include=dev --ignore-scripts &&
npm run build:manual &&
npm run check:manual &&
npm test
```

## License

MIT
