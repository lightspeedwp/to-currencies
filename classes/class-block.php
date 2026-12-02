<?php
/**
 * Tour Operator Currency Switcher Block Class
 *
 * @package   Tour Operator Currency Switcher
 * @author    LightSpeed
 * @license   GPL3
 * @copyright 2024 LightSpeed
 */

namespace to\currency\classes;

/**
 * Handles block registration and frontend asset enqueueing for price conversion.
 */
class Block {

	/**
	 * Singleton instance.
	 *
	 * @var \to\currency\classes\Block
	 */
	private static $instance;

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'register_block' ) );
	}

	/**
	 * Return singleton instance.
	 *
	 * @return \to\currency\classes\Block
	 */
	public static function init() {
		if ( ! isset( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Register the currency-switcher block type from its block.json.
	 */
	public function register_block() {
		$block_dir = TO_CURRENCY_PATH . 'build/blocks/currency-switcher';

		if ( ! file_exists( $block_dir . '/block.json' ) ) {
			return;
		}

		register_block_type( $block_dir );

		// Pass runtime data to view.js via script module (available after build).
		add_action( 'wp_enqueue_scripts', array( $this, 'pass_params_to_view' ), 20 );
	}

	/**
	 * Localise the JS params that view.js needs for currency conversion.
	 * Hooked at priority 20 so Frontend::set_defaults() has already populated rates.
	 */
	public function pass_params_to_view() {
		$frontend = to_currency()->frontend;

		if ( ! $frontend instanceof Frontend ) {
			return;
		}

		$base_currency    = to_currency()->base_currency;
		$current_currency = $frontend->current_currency ?: $base_currency;

		if ( to_currency()->convert_to_single ) {
			$current_currency = $base_currency;
		}

		$params = apply_filters(
			'to_currency_js_params',
			array(
				'base'              => $base_currency,
				'current'           => $current_currency,
				'rates'             => $frontend->rates ?: array(),
				'symbols'           => $frontend->get_available_symbols(),
				'removeDecimals'    => to_currency()->remove_decimals,
				'convertToSingle'   => to_currency()->convert_to_single,
				'ratesMessage'      => $frontend->rates_message,
			)
		);

		// money.js and accounting.js are still needed on the page for price conversion.
		$vendor_dir  = TO_CURRENCY_PATH . 'assets/js/vendor/';
		$money_path  = $vendor_dir . 'money.min.js';
		$acctg_path  = $vendor_dir . 'accounting.min.js';

		if ( file_exists( $money_path ) ) {
			wp_enqueue_script( 'to-currencies-moneyjs', TO_CURRENCY_URL . 'assets/js/vendor/money.min.js', array(), TO_CURRENCY_VER, true );
		} elseif ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			error_log( 'Tour Operator Currency Switcher: vendor file missing — ' . $money_path );
		}

		if ( file_exists( $acctg_path ) ) {
			wp_enqueue_script( 'to-currencies-accountingjs', TO_CURRENCY_URL . 'assets/js/vendor/accounting.min.js', array(), TO_CURRENCY_VER, true );
		} elseif ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			error_log( 'Tour Operator Currency Switcher: vendor file missing — ' . $acctg_path );
		}

		// Pass params to the block's view script.
		$handle = 'to-currencies-currency-switcher-view-script';
		if ( wp_script_is( $handle, 'registered' ) ) {
			wp_add_inline_script(
				$handle,
				'var to_currency_params = ' . wp_json_encode( $params ) . ';',
				'before'
			);
		}
	}
}
