<?php
/**
 * Tour Operator Currency Switcher Frontend Class
 *
 * @package   Tour Operator Currency Switcher
 * @author    LightSpeed
 * @license   GPL3
 * @copyright 2024 LightSpeed
 */

namespace to\currency\classes;

/**
 * Handles frontend price-wrapping and exchange-rate fetching.
 * Currency switching UI is now provided by the currency-switcher block (view.js).
 */
class Frontend {

	/**
	 * Singleton instance.
	 *
	 * @var \to\currency\classes\Frontend
	 */
	private static $instance;

	/**
	 * Live exchange rates object fetched from the API (base = USD).
	 *
	 * @var object|false
	 */
	public $rates = false;

	/**
	 * Human-readable status message for the last rate fetch.
	 *
	 * @var string
	 */
	public $rates_message = '';

	/**
	 * Currently selected currency (uppercased ISO 4217 code).
	 *
	 * @var string
	 */
	public $current_currency = '';

	/**
	 * Constructor.
	 */
	public function __construct() {
		if ( ! is_admin() ) {
			add_action( 'init', array( $this, 'set_defaults' ), 11 );
			add_filter( 'lsx_to_custom_field_query', array( $this, 'price_filter' ), 20, 5 );
			add_filter( 'wp_kses_allowed_html', array( $this, 'wp_kses_allowed_html' ), 10, 2 );
			add_filter( 'get_post_metadata', array( $this, 'filter_post_meta' ), 100, 4 );
		}
	}

	/**
	 * Return singleton instance.
	 *
	 * @return \to\currency\classes\Frontend
	 */
	public static function init() {
		if ( ! isset( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Fetch exchange rates and resolve current currency.
	 *
	 * Rates are persisted in a regular option (not a transient) so a failed
	 * API request can never wipe out the last known good values — we only
	 * ever overwrite them on a successful response. A separate "updated at"
	 * option gates how often we attempt a refresh (every 24 hours).
	 */
	public function set_defaults() {
		$this->rates  = get_option( 'to_currency_rates', false );
		$last_updated = (int) get_option( 'to_currency_rates_updated', 0 );
		$needs_refresh = ( false === $this->rates ) || ( ( time() - $last_updated ) >= DAY_IN_SECONDS );

		if ( $needs_refresh ) {
			$api_url  = esc_url_raw( to_currency()->api_url );
			$response = wp_safe_remote_get( $api_url, array( 'timeout' => 10 ) );

			if ( is_wp_error( $response ) ) {
				$this->rates_message = $response->get_error_message();
			} else {
				$body    = wp_remote_retrieve_body( $response );
				$decoded = json_decode( $body );

				if ( ! empty( $decoded->error ) ) {
					$this->rates_message = sanitize_text_field( $decoded->description );
				} elseif ( empty( $body ) ) {
					$this->rates_message = esc_html__( 'Error: API response is empty.', 'to-currencies' );
				} elseif ( is_object( $decoded ) && isset( $decoded->rates ) ) {
					$this->rates         = $decoded->rates;
					$this->rates_message = esc_html__( 'Success (new request).', 'to-currencies' );
					update_option( 'to_currency_rates', $this->rates, false );
					update_option( 'to_currency_rates_updated', time(), false );
					do_action( 'to_currency_rates_refreshed' );
				} else {
					$this->rates_message = esc_html__( 'Error: Invalid API response format.', 'to-currencies' );
				}
			}
		} else {
			$this->rates_message = esc_html__( 'Success (from cache).', 'to-currencies' );
		}

		// Resolve current currency from cookie.
		$cookie = isset( $_COOKIE['to_currency_choice'] ) ? sanitize_key( $_COOKIE['to_currency_choice'] ) : '';
		if ( '' !== $cookie ) {
			$uppercased         = strtoupper( $cookie );
			$available          = to_currency()->available_currencies;
			$this->current_currency = ( is_array( $available ) && array_key_exists( $uppercased, $available ) )
				? $uppercased
				: to_currency()->base_currency;
		} else {
			$this->current_currency = to_currency()->base_currency;
		}

		if ( to_currency()->convert_to_single ) {
			$this->current_currency = to_currency()->base_currency;
		}
	}

	/**
	 * Returns the symbols array for enabled additional currencies.
	 *
	 * @return array<string,string>
	 */
	public function get_available_symbols() {
		$symbols             = array();
		$additional_currencies = to_currency()->additional_currencies;
		$all_symbols           = to_currency()->currency_symbols;

		if ( ! empty( $additional_currencies ) ) {
			foreach ( array_keys( $additional_currencies ) as $code ) {
				$code = strtoupper( sanitize_key( $code ) );
				if ( isset( $all_symbols[ $code ] ) ) {
					$symbols[ $code ] = $all_symbols[ $code ];
				}
			}
		}

		return $symbols;
	}

	/**
	 * Wraps tour `price` field values in currency-conversion markup.
	 * Hooked on `lsx_to_custom_field_query` from the Tour Operator plugin.
	 *
	 * @param string $return_html Existing field HTML.
	 * @param string $meta_key    Meta key being rendered.
	 * @param string $value       Raw meta value.
	 * @param string $before      HTML prepended before the field.
	 * @param string $after       HTML appended after the field.
	 * @return string
	 */
	public function price_filter( $return_html, $meta_key, $value, $before, $after ) {
		if ( 'price' !== $meta_key ) {
			return $return_html;
		}

		// Strip non-numeric characters (except decimal point).
		$value = preg_replace( '/[^0-9.]+/', '', $value );

		// Handle values with multiple decimal points.
		$decimal_count = substr_count( $value, '.' );
		if ( $decimal_count > 1 ) {
			$value = preg_replace( '/' . preg_quote( '.', '/' ) . '/', '', $value, $decimal_count - 1 );
		}

		$money_format = to_currency()->remove_decimals ? 0 : 2;

		// Determine currency for this specific post.
		$currency      = to_currency()->base_currency;
		$tour_currency = get_post_meta( get_the_ID(), 'currency', true );
		if ( ! empty( $tour_currency ) ) {
			$currency = strtoupper( sanitize_key( $tour_currency ) );
		}

		// Build additional data attributes for per-currency prices.
		$additional_html    = '';
		$additional_prices  = get_post_meta( get_the_ID(), 'additional_prices', true );
		if ( to_currency()->multi_prices && is_array( $additional_prices ) && ! empty( $additional_prices ) ) {
			$allowed_codes = array_keys( to_currency()->available_currencies );
			foreach ( $additional_prices as $a_price ) {
				if ( empty( $a_price['currency'] ) || empty( $a_price['amount'] ) ) {
					continue;
				}
				$a_code = strtoupper( sanitize_key( $a_price['currency'] ) );
				if ( ! in_array( $a_code, $allowed_codes, true ) ) {
					continue;
				}
				$a_amount         = (float) $a_price['amount'];
				$additional_html .= ' data-price-' . esc_attr( $a_code ) . '="' . esc_attr( $a_amount ) . '"';
			}
		}

		// Price value span.
		$price_attr = (float) $value;
		$formatted  = number_format( $price_attr, $money_format );

		$currency_span = '<span class="currency-icon ' . esc_attr( strtolower( $currency ) ) . '">' . esc_html( $currency ) . '</span>';

		$amount_span = '<span class="value" data-price-' . esc_attr( $currency ) . '="' . esc_attr( $price_attr ) . '"' . $additional_html . '>'
			. esc_html( $formatted )
			. '</span>';

		// Optionally append price type label.
		$price_type = get_post_meta( get_the_ID(), 'price_type', true );
		switch ( $price_type ) {
			case 'per_person_per_night':
			case 'per_person_sharing':
			case 'per_person_sharing_per_night':
				$amount = $currency_span . $amount_span . ' ' . esc_html( ucwords( str_replace( '_', ' ', $price_type ) ) );
				break;

			case 'total_percentage':
				$amount = $amount_span . '%&nbsp;' . esc_html__( 'Off', 'to-currencies' );
				$before = str_replace( 'from', '', $before );
				break;

			case 'none':
			default:
				$amount = $currency_span . $amount_span;
				break;
		}

		$wrapper     = '<span class="amount to-currencies">' . $amount . '</span>';
		$return_html = $before . $wrapper . $after;

		return $return_html;
	}

	/**
	 * Extends the wp_kses allowed HTML list to include data-price-* attributes
	 * on span elements so price HTML is not stripped when passed through wp_kses_post().
	 *
	 * @param array        $allowedtags Allowed tags array.
	 * @param string|array $context     Context string or 'post'.
	 * @return array
	 */
	public function wp_kses_allowed_html( $allowedtags, $context ) {
		if ( ! isset( $allowedtags['span'] ) ) {
			$allowedtags['span'] = array();
		}

		$codes = array_keys( to_currency()->available_currencies );
		foreach ( $codes as $code ) {
			$code = strtoupper( sanitize_key( $code ) );
			$allowedtags['span'][ 'data-price-' . $code ] = true;
		}

		return $allowedtags;
	}

	/**
	 * Returns '0' for empty price meta when convert_to_single is enabled,
	 * so that price blocks still render something to convert.
	 *
	 * @param mixed  $metadata  Existing metadata (null = not intercepted).
	 * @param int    $object_id Post ID.
	 * @param string $meta_key  Meta key.
	 * @param bool   $single    Whether to return a single value.
	 * @return mixed
	 */
	public function filter_post_meta( $metadata, $object_id, $meta_key, $single ) {
		if ( to_currency()->convert_to_single && 'price' === $meta_key ) {
			$meta_cache = wp_cache_get( $object_id, 'post_meta' );
			if ( ! is_array( $meta_cache ) || ! isset( $meta_cache[ $meta_key ] ) || '' === $meta_cache[ $meta_key ] ) {
				return '0';
			}
		}
		return $metadata;
	}
}
