<?php
/**
 * Talking to Efekto: connection token, configuration (pixel id and which events), ping.
 * The site front end never calls Efekto - it reads the cached configuration from the options table.
 *
 * @package Efekto
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Efekto API client and stored state.
 */
class Efekto_Api {

	const OPT_TOKEN  = 'efekto_token';
	const OPT_CONFIG = 'efekto_config';
	const OPT_SYNC   = 'efekto_synced_at';
	const TOKEN_RE   = '/^efk_wp_[a-z0-9]{40}$/';

	/**
	 * Saved connection token (or empty string).
	 *
	 * @return string
	 */
	public static function token() {
		$t = (string) get_option( self::OPT_TOKEN, '' );
		return preg_match( self::TOKEN_RE, $t ) ? $t : '';
	}

	/**
	 * Cached configuration from Efekto.
	 *
	 * @return array{pixel_id:string,brand:string,lead_events:bool,woocommerce:bool,latest_version:string,download_url:string,google_ads:array,google_site_verification:string}
	 */
	public static function config() {
		$c = get_option( self::OPT_CONFIG, array() );
		$c = is_array( $c ) ? $c : array();
		return array(
			'pixel_id'       => isset( $c['pixel_id'] ) ? preg_replace( '/\D/', '', (string) $c['pixel_id'] ) : '',
			'brand'          => isset( $c['brand'] ) ? (string) $c['brand'] : '',
			'lead_events'    => ! empty( $c['lead_events'] ),
			'woocommerce'    => ! empty( $c['woocommerce'] ),
			'latest_version' => isset( $c['latest_version'] ) ? (string) $c['latest_version'] : '',
			'download_url'   => isset( $c['download_url'] ) ? (string) $c['download_url'] : '',
			'google_ads'     => self::google_ads( isset( $c['google_ads'] ) ? $c['google_ads'] : null ),
			'google_site_verification' => isset( $c['google_site_verification'] ) ? preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $c['google_site_verification'] ) : '',
		);
	}

	/**
	 * Google Ads conversion ids sent by Efekto as plain data (1.2.0): the tag id ("AW-123") and "send to" values
	 * ("AW-123/label") for purchase, cart and checkout. Anything else is dropped; the tracking code itself ships in the plugin.
	 *
	 * @param mixed $g Raw value.
	 * @return array{tag:string,purchase:string,cart:string,checkout:string}
	 */
	public static function google_ads( $g ) {
		$g   = is_array( $g ) ? $g : array();
		$out = array(
			'tag'      => '',
			'purchase' => '',
			'cart'     => '',
			'checkout' => '',
		);
		if ( isset( $g['tag'] ) && preg_match( '/^AW-\d{6,12}$/', (string) $g['tag'] ) ) {
			$out['tag'] = (string) $g['tag'];
		}
		foreach ( array( 'purchase', 'cart', 'checkout' ) as $k ) {
			if ( isset( $g[ $k ] ) && preg_match( '/^AW-\d{6,12}\/[A-Za-z0-9_-]{4,40}$/', (string) $g[ $k ] ) && 0 === strpos( (string) $g[ $k ], $out['tag'] . '/' ) ) {
				$out[ $k ] = (string) $g[ $k ];
			}
		}
		if ( '' === $out['purchase'] ) {
			$out = array(
				'tag'      => '',
				'purchase' => '',
				'cart'     => '',
				'checkout' => '',
			);
		}
		return $out;
	}

	/**
	 * Is the site connected and does it have a pixel to add.
	 *
	 * @return bool
	 */
	public static function active() {
		$c = self::config();
		return '' !== self::token() && strlen( $c['pixel_id'] ) >= 10;
	}

	/**
	 * Save a token, then fetch configuration and ping.
	 *
	 * @param string $token Connection token.
	 * @return true|WP_Error
	 */
	public static function connect( $token ) {
		$token = trim( (string) $token );
		if ( ! preg_match( self::TOKEN_RE, $token ) ) {
			return new WP_Error( 'efekto_code', efekto_t( 'err_code' ) );
		}
		$previous = self::token();
		update_option( self::OPT_TOKEN, $token, false );
		$r = self::refresh();
		if ( is_wp_error( $r ) ) {
			if ( $previous ) {
				update_option( self::OPT_TOKEN, $previous, false );
			} else {
				delete_option( self::OPT_TOKEN );
			}
			return $r;
		}
		self::schedule();
		return true;
	}

	/**
	 * Fetch configuration from Efekto and ping. Called on connect, daily by WP-Cron and by "Refresh now".
	 *
	 * @return true|WP_Error
	 */
	public static function refresh() {
		$token = self::token();
		if ( '' === $token ) {
			return new WP_Error( 'efekto_token', efekto_t( 'err_token' ) );
		}
		$res = wp_remote_get(
			self::url( '/api/wp/config' ),
			array(
				'timeout' => 15,
				'headers' => self::headers( $token ),
			)
		);
		if ( is_wp_error( $res ) ) {
			return new WP_Error( 'efekto_network', efekto_t( 'err_network' ) );
		}
		$code = (int) wp_remote_retrieve_response_code( $res );
		if ( 401 === $code ) {
			return new WP_Error( 'efekto_token', efekto_t( 'err_token' ) );
		}
		$body = json_decode( (string) wp_remote_retrieve_body( $res ), true );
		if ( 200 !== $code || ! is_array( $body ) ) {
			return new WP_Error( 'efekto_network', efekto_t( 'err_network' ) );
		}
		$config = array(
			'pixel_id'       => isset( $body['pixel_id'] ) ? preg_replace( '/\D/', '', (string) $body['pixel_id'] ) : '',
			'brand'          => isset( $body['brand'] ) ? sanitize_text_field( (string) $body['brand'] ) : '',
			'lead_events'    => ! empty( $body['lead_events'] ),
			'woocommerce'    => ! empty( $body['woocommerce'] ),
			'latest_version' => isset( $body['latest_version'] ) ? sanitize_text_field( (string) $body['latest_version'] ) : '',
			'download_url'   => isset( $body['download_url'] ) ? esc_url_raw( (string) $body['download_url'] ) : '',
			'google_ads'     => self::google_ads( isset( $body['google_ads'] ) ? $body['google_ads'] : null ),
			'google_site_verification' => isset( $body['google_site_verification'] ) ? preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $body['google_site_verification'] ) : '',
		);
		update_option( self::OPT_CONFIG, $config, true );
		update_option( self::OPT_SYNC, time(), false );
		self::ping();
		return true;
	}

	/**
	 * Tell Efekto the plugin is installed and working (unlocks publishing in Efekto right away).
	 *
	 * @return void
	 */
	public static function ping() {
		$token = self::token();
		if ( '' === $token ) {
			return;
		}
		$c = self::config();
		wp_remote_post(
			self::url( '/api/wp/ping' ),
			array(
				'timeout' => 10,
				'headers' => array_merge( self::headers( $token ), array( 'Content-Type' => 'application/json' ) ),
				'body'    => wp_json_encode(
					array(
						'site_url'       => home_url( '/' ),
						'pixel_id'       => $c['pixel_id'],
						'plugin_version' => EFEKTO_VERSION,
						'wp_version'     => get_bloginfo( 'version' ),
						'php_version'    => PHP_VERSION,
						'woocommerce'    => class_exists( 'WooCommerce' ),
					)
				),
			)
		);
	}

	/**
	 * Disconnect: tell Efekto (best effort) and forget the token and configuration.
	 *
	 * @return void
	 */
	public static function disconnect() {
		$token = self::token();
		if ( '' !== $token ) {
			wp_remote_post(
				self::url( '/api/wp/disconnect' ),
				array(
					'timeout'  => 5,
					'blocking' => false,
					'headers'  => self::headers( $token ),
				)
			);
		}
		delete_option( self::OPT_TOKEN );
		delete_option( self::OPT_CONFIG );
		delete_option( self::OPT_SYNC );
	}

	/**
	 * Daily refresh (keeps the configuration fresh and pings Efekto).
	 *
	 * @return void
	 */
	public static function schedule() {
		if ( ! wp_next_scheduled( 'efekto_daily_refresh' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'efekto_daily_refresh' );
		}
	}

	/**
	 * Remove the daily refresh.
	 *
	 * @return void
	 */
	public static function unschedule() {
		wp_clear_scheduled_hook( 'efekto_daily_refresh' );
	}

	/**
	 * Address for the browser to start connecting.
	 *
	 * @param string $state One-time state.
	 * @return string
	 */
	public static function connect_url( $state ) {
		return add_query_arg(
			array(
				'site'   => rawurlencode( home_url( '/' ) ),
				'return' => rawurlencode( admin_url( 'admin.php?page=efekto' ) ),
				'state'  => rawurlencode( $state ),
			),
			untrailingslashit( EFEKTO_APP_BASE ) . '/wp/connect'
		);
	}

	/**
	 * API address.
	 *
	 * @param string $path Path starting with a slash.
	 * @return string
	 */
	private static function url( $path ) {
		return untrailingslashit( EFEKTO_API_BASE ) . $path;
	}

	/**
	 * Request headers with the token.
	 *
	 * @param string $token Connection token.
	 * @return array
	 */
	private static function headers( $token ) {
		return array(
			'Authorization' => 'Bearer ' . $token,
			'User-Agent'    => 'EfektoWordPress/' . EFEKTO_VERSION . '; ' . home_url( '/' ),
			'Accept'        => 'application/json',
		);
	}
}
