=== Tour Operator Currencies ===
Contributors: feedmymedia, lightspeedwp, eleshar, krugazul, jacquesvdh, ignusvermaak
Tags: tour operator, currency switcher, currencies, currency converter, exchange rates
Requires at least: 7.0
Tested up to: 7.0
Requires PHP: 8.0
Stable tag: 2.0.0
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.en.html

Lets visitors to a Tour Operator site switch the currency that tour and accommodation prices are shown in.

== Description ==

Choose your base currency and the additional currencies you want to offer under Tour Operator's settings, then add the Currency Switcher block to a Navigation block. Prices are converted with live exchange rates.

Tour Operator Currencies works with any block theme and requires the [Tour Operator](https://github.com/lightspeedwp/tour-operator) plugin.

== Exchange rates ==

The plugin offers a free and a paid exchange-rate source:

* Free: https://exchangeratesapi.io/
* Paid: https://openexchangerates.org/ gives more currencies and refreshes the rates more often. Add the API key under Tour Operator's settings.

== Support ==

Contact [LightSpeed](https://lightspeedwp.agency/) for help, or log bugs on the [Tour Operator Currencies GitHub issues](https://github.com/lightspeedwp/to-currencies/issues) page.

== Contributing ==

Found a bug and have a fix, or want to extend the plugin? Open a pull request against the `develop` branch of [Tour Operator Currencies on GitHub](https://github.com/lightspeedwp/to-currencies).


== Screenshots ==


== Frequently Asked Questions ==


== Changelog ==

= 2.0.0 =
* Major rewrite: adopted namespaced class architecture under `lsx\currencies\classes`.
* Replaced Gulp build tooling with wp-scripts.
* Added Currency Switcher Gutenberg block (replaces legacy widget/shortcode).
* Exchange rates now persisted in a regular option so a failed API request never wipes cached values.
* Added WooCommerce and FacetWP integration classes.
* Requires WordPress 7.0+ and PHP 8.0+.

[Full changelog on GitHub](https://github.com/lightspeedwp/to-currencies/blob/develop/changelog.md).
