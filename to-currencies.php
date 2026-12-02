<?php
/**
 * Plugin Name: Tour Operator Currency Switcher
 * Plugin URI:  https://www.lsdev.biz/product/lsx-currencies
 * Description: Currency switcher for Tour Operator — lets visitors choose their preferred display currency. Requires WordPress 7.0+.
 * Version:     2.0.0
 * Author:      LightSpeed
 * Author URI:  https://www.lsdev.biz/
 * License:     GPL3
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain: to-currencies
 * Domain Path: /languages
 * Requires at least: 7.0
 * Requires PHP: 8.0
 */

// Prevent direct access.
if ( ! defined( 'WPINC' ) ) {
	die;
}

define( 'TO_CURRENCY_PATH', plugin_dir_path( __FILE__ ) );
define( 'TO_CURRENCY_CORE', __FILE__ );
define( 'TO_CURRENCY_URL', plugin_dir_url( __FILE__ ) );
define( 'TO_CURRENCY_VER', '2.0.0' );

require_once TO_CURRENCY_PATH . 'classes/class-currencies.php';

/**
 * Returns the main plugin instance (singleton).
 *
 * @return \to\currency\classes\Currencies
 */
function to_currency() {
	return \to\currency\classes\Currencies::init();
}

to_currency();
