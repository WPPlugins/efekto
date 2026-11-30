<?php
/**
 * WooCommerce events: ViewContent (product page), AddToCart (classic and AJAX/block add-to-cart), InitiateCheckout
 * (checkout page) and Purchase (order received page, with value and currency, once per order, with event id
 * `efk-order-<id>` so a later server-side copy is counted once).
 *
 * @package Efekto
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WooCommerce tracking.
 */
class Efekto_Woo {

	/**
	 * Queue for Google events until the Efekto loader is ready (same stub as the pasted store code).
	 */
	const GOOGLE_STUB = 'window.efkG=window.efkG||function(k,v){(window.efkGq=window.efkGq||[]).push([k,v]);};';

	/**
	 * Google Ads event for a Facebook event (1.0.2): AddToCart -> cart, InitiateCheckout -> checkout, Purchase -> purchase.
	 *
	 * @param array $c Event: name, data, event id.
	 * @return string
	 */
	private static function google_call( $c ) {
		$map = array( 'AddToCart' => 'cart', 'InitiateCheckout' => 'checkout', 'Purchase' => 'purchase' );
		if ( ! isset( $map[ $c[0] ] ) || '' === Efekto_Api::config()['google_ads']['purchase'] ) {
			return '';
		}
		$d = array(
			'value'    => isset( $c[1]['value'] ) ? $c[1]['value'] : null,
			'currency' => isset( $c[1]['currency'] ) ? $c[1]['currency'] : null,
		);
		if ( 'Purchase' === $c[0] && $c[2] ) {
			$d['transaction_id'] = preg_replace( '/^efk-order-/', '', (string) $c[2] );
		}
		return 'window.efkG&&efkG(' . wp_json_encode( $map[ $c[0] ] ) . ',' . wp_json_encode( $d ) . ');';
	}

	/**
	 * Hooks (only with WooCommerce active and a connected pixel).
	 *
	 * @return void
	 */
	public static function init() {
		if ( ! class_exists( 'WooCommerce' ) || ! Efekto_Api::active() || ! Efekto_Api::config()['woocommerce'] ) {
			return;
		}
		add_action( 'woocommerce_add_to_cart', array( __CLASS__, 'remember_add_to_cart' ), 10, 4 );
		if ( is_admin() ) {
			return;
		}
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'wp_footer', array( __CLASS__, 'print_events' ), 20 );
	}

	/**
	 * Classic (page reload) add-to-cart: remember it and send on the next page view.
	 * AJAX and block add-to-carts are sent by assets/efekto-woo.js instead.
	 *
	 * @param string $key        Cart item key.
	 * @param int    $product_id Product id.
	 * @param int    $quantity   Quantity.
	 * @param int    $variation  Variation id.
	 * @return void
	 */
	public static function remember_add_to_cart( $key, $product_id, $quantity, $variation ) {
		if ( wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ! function_exists( 'WC' ) || ! WC()->session ) {
			return;
		}
		$product = wc_get_product( $variation ? $variation : $product_id );
		if ( ! $product ) {
			return;
		}
		$list   = (array) WC()->session->get( 'efekto_atc', array() );
		$list[] = array(
			'id'    => self::content_id( $product ),
			'name'  => $product->get_name(),
			'value' => (float) wc_get_price_to_display( $product ) * max( 1, (int) $quantity ),
		);
		WC()->session->set( 'efekto_atc', array_slice( $list, -5 ) );
	}

	/**
	 * AJAX/block add-to-cart listener.
	 *
	 * @return void
	 */
	public static function enqueue() {
		wp_enqueue_script( 'efekto-woo', EFEKTO_URL . 'assets/efekto-woo.js', array(), EFEKTO_VERSION, true );
		wp_add_inline_script( 'efekto-woo', 'window.efektoWoo=' . wp_json_encode( array( 'currency' => get_woocommerce_currency() ) ) . ';' . self::GOOGLE_STUB, 'before' );
		// 1.2.0: Google Ads conversions - the code ships in the plugin, Efekto only sends the conversion ids (data).
		$g = Efekto_Api::config()['google_ads'];
		if ( '' !== $g['purchase'] ) {
			wp_enqueue_script( 'efekto-google', EFEKTO_URL . 'assets/efekto-google.js', array( 'efekto-woo' ), EFEKTO_VERSION, true );
			wp_add_inline_script( 'efekto-google', 'window.efektoGoogle=' . wp_json_encode( $g ) . ';', 'before' );
		}
	}

	/**
	 * Page events.
	 *
	 * @return void
	 */
	public static function print_events() {
		$currency = get_woocommerce_currency();
		$calls    = array();

		if ( function_exists( 'WC' ) && WC()->session ) {
			$pending = (array) WC()->session->get( 'efekto_atc', array() );
			if ( $pending ) {
				WC()->session->set( 'efekto_atc', array() );
				foreach ( $pending as $p ) {
					$calls[] = array(
						'AddToCart',
						array(
							'content_ids'  => array( (string) $p['id'] ),
							'content_name' => (string) $p['name'],
							'content_type' => 'product',
							'value'        => round( (float) $p['value'], 2 ),
							'currency'     => $currency,
						),
						null,
					);
				}
			}
		}

		if ( is_product() ) {
			$product = wc_get_product( get_queried_object_id() );
			if ( $product ) {
				$calls[] = array(
					'ViewContent',
					array(
						'content_ids'  => array( self::content_id( $product ) ),
						'content_name' => $product->get_name(),
						'content_type' => 'product',
						'value'        => round( (float) wc_get_price_to_display( $product ), 2 ),
						'currency'     => $currency,
					),
					null,
				);
			}
		} elseif ( is_checkout() && ! is_wc_endpoint_url( 'order-received' ) && WC()->cart ) {
			$ids = array();
			foreach ( WC()->cart->get_cart() as $item ) {
				if ( isset( $item['data'] ) && $item['data'] instanceof WC_Product ) {
					$ids[] = self::content_id( $item['data'] );
				}
			}
			$calls[] = array(
				'InitiateCheckout',
				array(
					'content_ids'  => $ids,
					'content_type' => 'product',
					'num_items'    => (int) WC()->cart->get_cart_contents_count(),
					'value'        => round( (float) WC()->cart->get_total( 'edit' ), 2 ),
					'currency'     => $currency,
				),
				null,
			);
		} elseif ( is_wc_endpoint_url( 'order-received' ) ) {
			$purchase = self::purchase();
			if ( $purchase ) {
				$calls[] = $purchase;
			}
		}

		if ( ! $calls ) {
			return;
		}
		// 1.0.1 (5.11, Profibra): a cookie banner (SureCookie, Complianz, CookieYes...) keeps the tracking code as text/plain
		// and turns it on after consent - often only after this footer script has run. Wait for fbq (up to 60 s) instead of
		// giving up, otherwise ViewContent / InitiateCheckout / Purchase are lost while PageView and AddToCart still arrive.
		$js = self::GOOGLE_STUB . '(function(){var n=0;function go(){if(!window.fbq){if(n++<120)setTimeout(go,500);return;}';
		foreach ( $calls as $c ) {
			$js .= 'fbq("track",' . wp_json_encode( $c[0] ) . ',' . wp_json_encode( $c[1] ) . ( $c[2] ? ',' . wp_json_encode( array( 'eventID' => $c[2] ) ) : '' ) . ');';
			$js .= self::google_call( $c );
		}
		$js .= '}go();})();';
		wp_print_inline_script_tag( $js, array( 'id' => 'efekto-woo-events' ) );
	}

	/**
	 * Purchase for the order on the "order received" page - only with the right order key and only once.
	 *
	 * @return array|null
	 */
	private static function purchase() {
		$order_id = absint( get_query_var( 'order-received' ) );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- WooCommerce's own order key check.
		$key   = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : '';
		$order = $order_id ? wc_get_order( $order_id ) : null;
		if ( ! $order || ! $key || ! hash_equals( (string) $order->get_order_key(), (string) $key ) ) {
			return null;
		}
		if ( $order->get_meta( '_efekto_purchase_sent' ) || $order->has_status( array( 'failed', 'cancelled' ) ) ) {
			return null;
		}
		$order->update_meta_data( '_efekto_purchase_sent', time() );
		$order->save();
		$ids = array();
		$num = 0;
		foreach ( $order->get_items() as $item ) {
			if ( $item instanceof WC_Order_Item_Product ) {
				$product = $item->get_product();
				if ( $product ) {
					$ids[] = self::content_id( $product );
				}
				$num += (int) $item->get_quantity();
			}
		}
		return array(
			'Purchase',
			array(
				'content_ids'  => $ids,
				'content_type' => 'product',
				'num_items'    => $num,
				'value'        => round( (float) $order->get_total(), 2 ),
				'currency'     => $order->get_currency(),
			),
			'efk-order-' . $order->get_id(),
		);
	}

	/**
	 * Product id sent to Facebook: SKU when set, otherwise the WooCommerce id.
	 *
	 * @param WC_Product $product Product.
	 * @return string
	 */
	private static function content_id( $product ) {
		$sku = (string) $product->get_sku();
		return '' !== $sku ? $sku : (string) $product->get_id();
	}
}
