# Tour Operator Currencies

Lets visitors to a [Tour Operator](https://github.com/lightspeedwp/tour-operator) site switch the currency that tour and accommodation prices are shown in.

## Features

- **Currency Switcher block** (`lsx-currencies/currency-switcher`) for the Navigation block, built on the Interactivity API.
- Base and additional currencies, set in Tour Operator's settings.
- Live exchange rates from [exchangeratesapi.io](https://exchangeratesapi.io/) (free) or [Open Exchange Rates](https://openexchangerates.org/) (API key), cached so a failed request keeps the last good rates.
- Optional per-currency prices on tours, conversion to a single currency, and rounding.
- WooCommerce and FacetWP integrations.

## Requirements

- WordPress 7.0+
- PHP 8.0+
- Tour Operator

## Development

```bash
composer install
npm install
npm run build
```

Work on a branch from `develop` and open a pull request against `develop`. Record changes under `## [Unreleased]` in `changelog.md`.

The plugin was called LSX Currencies. Its slug (`lsx-currencies`), text domain, PHP namespace, function names, hooks, block name and option keys keep the old prefix, so sites that already use it keep working.

## Support

Log bugs on the [GitHub issues](https://github.com/lightspeedwp/to-currencies/issues) page, or contact [LightSpeed](https://lightspeedwp.agency/).

## License

GPL-3.0-or-later. Copyright © LightSpeed.
