<?php
/**
 * Tour Operator Currencies Block Class
 *
 * @package   LSX Currencies
 * @author    LightSpeed
 * @license   GPL3
 * @copyright 2024 LightSpeed
 */

namespace lsx\currencies\classes;

/**
 * Handles block registration and frontend asset enqueueing for price conversion.
 */
class Block {

	/**
	 * Handle of the block's view script, which converts prices.
	 *
	 * @var string
	 */
	const VIEW_SCRIPT = 'lsx-currencies-currency-switcher-view-script';

	/**
	 * Singleton instance.
	 *
	 * @var \lsx\currencies\classes\Block
	 */
	private static $instance;

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'register_block' ) );
		add_filter( 'render_block', array( $this, 'enqueue_for_prices' ), 10, 1 );
	}

	/**
	 * Return singleton instance.
	 *
	 * @return \lsx\currencies\classes\Block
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
		$block_dir = LSX_CURRENCIES_PATH . 'build/blocks/currency-switcher';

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
		$frontend = lsx_currencies()->frontend;

		if ( ! $frontend instanceof Frontend ) {
			return;
		}

		$base_currency    = lsx_currencies()->base_currency;
		$current_currency = $frontend->current_currency ?: $base_currency;

		if ( lsx_currencies()->convert_to_single ) {
			$current_currency = $base_currency;
		}

		$params = apply_filters(
			'lsx_currencies_js_params',
			array(
				'base'              => $base_currency,
				'current'           => $current_currency,
				'rates'             => $frontend->rates ?: array(),
				// The symbols are HTML entities; view.js sets them as text.
				'symbols'           => array_map(
					static function ( $symbol ) {
						return html_entity_decode( $symbol, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
					},
					$frontend->get_available_symbols()
				),
				'removeDecimals'    => lsx_currencies()->remove_decimals,
				'convertToSingle'   => lsx_currencies()->convert_to_single,
				'ratesMessage'      => $frontend->rates_message,
				'i18n'              => array(
					/* translators: %s: Currency code, such as USD. */
					'pricesShownIn' => __( 'Prices are now shown in %s.', 'lsx-currencies' ),
					/* translators: %s: Currency code, such as USD. */
					'submenuLabel'  => __( '%s submenu', 'lsx-currencies' ),
				),
			)
		);

		// money.js and accounting.js are still needed on the page for price conversion.
		$vendor_dir  = LSX_CURRENCIES_PATH . 'assets/js/vendor/';
		$money_path  = $vendor_dir . 'money.min.js';
		$acctg_path  = $vendor_dir . 'accounting.min.js';

		if ( file_exists( $money_path ) ) {
			wp_enqueue_script( 'lsx-moneyjs', LSX_CURRENCIES_URL . 'assets/js/vendor/money.min.js', array(), LSX_CURRENCIES_VER, true );
		} elseif ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			error_log( 'Tour Operator Currencies: vendor file missing — ' . $money_path );
		}

		if ( file_exists( $acctg_path ) ) {
			wp_enqueue_script( 'lsx-accountingjs', LSX_CURRENCIES_URL . 'assets/js/vendor/accounting.min.js', array(), LSX_CURRENCIES_VER, true );
		} elseif ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			error_log( 'Tour Operator Currencies: vendor file missing — ' . $acctg_path );
		}

		// Pass params to the block's view script.
		$handle = self::VIEW_SCRIPT;
		if ( wp_script_is( $handle, 'registered' ) ) {
			wp_add_inline_script(
				$handle,
				'var lsx_currencies_params = ' . wp_json_encode( $params ) . ';',
				'before'
			);
		}
	}

	/**
	 * Load the view script on any page that shows a price, not only pages with a switcher.
	 *
	 * WordPress only loads a block's viewScript where that block renders, so prices
	 * on tour cards elsewhere stayed in their stored currency after a visitor chose
	 * another one. Scripts enqueued while the page renders print in the footer.
	 *
	 * @param string $block_content Rendered block.
	 * @return string
	 */
	public function enqueue_for_prices( $block_content ) {
		if ( is_admin() || ! is_string( $block_content ) || false === strpos( $block_content, 'amount lsx-currencies' ) ) {
			return $block_content;
		}

		if ( ! wp_script_is( self::VIEW_SCRIPT, 'enqueued' ) && wp_script_is( self::VIEW_SCRIPT, 'registered' ) ) {
			wp_enqueue_script( self::VIEW_SCRIPT );
		}

		return $block_content;
	}
}
