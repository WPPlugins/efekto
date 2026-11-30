<?php
/**
 * REST endpoints for the "Connect WordPress in 2 clicks" flow (17.11, prototype).
 *
 * Efekto receives a WordPress Application Password once (the site owner approves it in wp-admin, core screen
 * authorize-application.php), installs and activates this plugin over the core REST API, calls
 * POST /efekto/v1/connect with a connection token, then deletes its own Application Password.
 * Only an administrator (manage_options) can call these endpoints. Nothing here changes users, passwords or content.
 *
 * @package Efekto
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Efekto REST routes.
 */
class Efekto_Rest {

	/**
	 * Hook routes.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	/**
	 * Register routes.
	 *
	 * @return void
	 */
	public static function routes() {
		register_rest_route(
			'efekto/v1',
			'/connect',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'connect' ),
				'permission_callback' => array( __CLASS__, 'can_manage' ),
				'args'                => array(
					'token' => array(
						'type'     => 'string',
						'required' => true,
					),
				),
			)
		);
		register_rest_route(
			'efekto/v1',
			'/status',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'status' ),
				'permission_callback' => array( __CLASS__, 'can_manage' ),
			)
		);
	}

	/**
	 * Only site administrators.
	 *
	 * @return bool
	 */
	public static function can_manage() {
		return current_user_can( 'manage_options' );
	}

	/**
	 * Save the connection token, fetch configuration from Efekto, ping.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function connect( $request ) {
		$r = Efekto_Api::connect( (string) $request->get_param( 'token' ) );
		if ( is_wp_error( $r ) ) {
			return new WP_Error( $r->get_error_code(), $r->get_error_message(), array( 'status' => 400 ) );
		}
		return rest_ensure_response( self::state() );
	}

	/**
	 * Current state (for the check after connecting).
	 *
	 * @return WP_REST_Response
	 */
	public static function status() {
		return rest_ensure_response( self::state() );
	}

	/**
	 * Plugin state without the token itself.
	 *
	 * @return array
	 */
	private static function state() {
		$c = Efekto_Api::config();
		return array(
			'connected'      => '' !== Efekto_Api::token(),
			'active'         => Efekto_Api::active(),
			'pixel_id'       => $c['pixel_id'],
			'plugin_version' => EFEKTO_VERSION,
			'wp_version'     => get_bloginfo( 'version' ),
			'woocommerce'    => class_exists( 'WooCommerce' ),
			'other_pixel'    => (bool) get_option( 'efekto_other_pixel' ),
		);
	}
}
