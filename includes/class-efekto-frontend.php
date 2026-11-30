<?php
/**
 * Site front end: the Facebook tracking code of the connected brand (base code + PageView) and the automatic
 * events file (sent forms, phone/email/WhatsApp taps, calendar bookings). The automatic events are the same
 * code Efekto gives for pasting by hand (assets/efekto-events.js is generated from it).
 *
 * No double pixel: when another plugin already prints the same pixel id, our base code is removed from the page
 * (the automatic events stay - they only call the existing fbq). Done on the WordPress 6.9+ template enhancement
 * output buffer (filter `wp_template_enhancement_output_buffer`), so the plugin opens no output buffer itself.
 *
 * @package Efekto
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Front-end output.
 */
class Efekto_Frontend {

	const START = '<!--efekto-pixel-start-->';
	const END   = '<!--efekto-pixel-end-->';

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function init() {
		if ( is_admin() || ! Efekto_Api::active() ) {
			return;
		}
		add_action( 'wp_head', array( __CLASS__, 'print_site_verification' ), 1 );
		add_action( 'wp_head', array( __CLASS__, 'print_pixel' ), 2 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		// Duplicate guard on the WordPress 6.9+ template enhancement output buffer (core opens and closes the buffer,
		// the plugin opens none). Older WordPress: no guard, the base code always stays.
		if ( function_exists( 'wp_should_output_buffer_template_for_enhancement' ) ) {
			add_filter( 'wp_template_enhancement_output_buffer', array( __CLASS__, 'dedupe' ) );
		}
	}

	/**
	 * Google Merchant Center: domain verification meta tag (Google Shopping). Set by Efekto when the shop sends products to Google.
	 *
	 * @return void
	 */
	public static function print_site_verification() {
		$v = Efekto_Api::config()['google_site_verification'];
		if ( '' !== $v ) {
			echo '<meta name="google-site-verification" content="' . esc_attr( $v ) . '" />' . "\n";
		}
	}

	/**
	 * Base code + PageView, between markers (so the duplicate guard can remove exactly this block).
	 *
	 * @return void
	 */
	public static function print_pixel() {
		$id = Efekto_Api::config()['pixel_id'];
		$js = "!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?\n"
			. "n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;\n"
			. "n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;\n"
			. "t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,\n"
			. "document,'script','https://connect.facebook.net/en_US/fbevents.js');\n"
			. "fbq('init','" . $id . "');fbq('track','PageView');";
		echo "\n<!--efekto-pixel-start-->\n<!-- Efekto: Facebook tracking code (WordPress plugin " . esc_html( EFEKTO_VERSION ) . ") -->\n"; // Literal = self::START.
		wp_print_inline_script_tag( $js, array( 'id' => 'efekto-pixel' ) );
		echo '<noscript><img height="1" width="1" style="display:none" alt="" src="' . esc_url( 'https://www.facebook.com/tr?id=' . $id . '&ev=PageView&noscript=1' ) . '"/></noscript>' . "\n<!--efekto-pixel-end-->\n"; // Literal = self::END.
	}

	/**
	 * Automatic events (services brands). Loaded in the head, like the pasted code.
	 *
	 * @return void
	 */
	public static function enqueue() {
		if ( ! Efekto_Api::config()['lead_events'] ) {
			return;
		}
		wp_enqueue_script( 'efekto-events', EFEKTO_URL . 'assets/efekto-events.js', array(), EFEKTO_VERSION, false );
	}

	/**
	 * Remove our base code when another plugin prints the same pixel id.
	 *
	 * @param string $html Page HTML.
	 * @return string
	 */
	public static function dedupe( $html ) {
		if ( ! is_string( $html ) || false === strpos( $html, self::START ) ) {
			return $html;
		}
		$id      = Efekto_Api::config()['pixel_id'];
		$block   = '/' . preg_quote( self::START, '/' ) . '.*?' . preg_quote( self::END, '/' ) . '\s*/s';
		$outside = preg_replace( $block, '', $html );
		$other   = is_string( $outside ) && self::has_pixel( $outside, $id );
		if ( (bool) get_option( 'efekto_other_pixel' ) !== $other ) {
			update_option( 'efekto_other_pixel', $other ? 1 : 0, false );
		}
		if ( ! $other ) {
			return $html;
		}
		$clean = preg_replace( $block, "<!-- Efekto: tracking code already on the page, only automatic events added -->\n", $html, 1 );
		return is_string( $clean ) ? $clean : $html;
	}

	/**
	 * Same patterns Efekto uses to find a pixel in a page (fbq init, noscript image, plugin JSON configs).
	 *
	 * @param string $html HTML without our block.
	 * @param string $id   Pixel id.
	 * @return bool
	 */
	public static function has_pixel( $html, $id ) {
		if ( '' === $id ) {
			return false;
		}
		$q = preg_quote( $id, '/' );
		return (bool) preg_match( '/fbq\(\s*[\'"]init[\'"]\s*,\s*[\'"]?' . $q . '\b|facebook\.com\/tr\/?\?id=' . $q . '\b|["\'](?:pixel_?id|pixelIds?|fb_pixel_id)["\']\s*:\s*\[?\s*["\']' . $q . '["\']/i', $html );
	}
}
