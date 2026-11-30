<?php
/**
 * Settings screen: "Connect to Efekto" button (with a one-time state), connection code as a fallback,
 * status, refresh and disconnect.
 *
 * @package Efekto
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin screen.
 */
class Efekto_Admin {

	const CAP = 'manage_options';

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function init() {
		if ( ! is_admin() ) {
			return;
		}
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'handle_return' ) );
		add_action( 'admin_post_efekto_connect', array( __CLASS__, 'start_connect' ) );
		add_action( 'admin_post_efekto_code', array( __CLASS__, 'save_code' ) );
		add_action( 'admin_post_efekto_refresh', array( __CLASS__, 'refresh' ) );
		add_action( 'admin_post_efekto_disconnect', array( __CLASS__, 'disconnect' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( EFEKTO_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Menu entry.
	 *
	 * @return void
	 */
	public static function menu() {
		add_menu_page( efekto_t( 'title' ), efekto_t( 'menu' ), self::CAP, 'efekto', array( __CLASS__, 'render' ), 'dashicons-chart-line', 81 );
	}

	/**
	 * "Settings" link on the plugins list.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=efekto' ) ) . '">' . esc_html( efekto_t( 'settings' ) ) . '</a>' );
		return $links;
	}

	/**
	 * Start connecting: remember a one-time state for this user, send the browser to Efekto.
	 *
	 * @return void
	 */
	public static function start_connect() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( '', 403 );
		}
		check_admin_referer( 'efekto_connect' );
		$state = wp_generate_password( 32, false, false );
		set_transient( 'efekto_state_' . get_current_user_id(), $state, 30 * MINUTE_IN_SECONDS );
		// External address on purpose (efekto.ai), so wp_redirect, not wp_safe_redirect.
		wp_redirect( Efekto_Api::connect_url( $state ) ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect
		exit;
	}

	/**
	 * Back from Efekto with a token: check the state, save the token.
	 *
	 * @return void
	 */
	public static function handle_return() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- the one-time state replaces the nonce here.
		if ( ! isset( $_GET['page'], $_GET['efekto_token'], $_GET['efekto_state'] ) || 'efekto' !== $_GET['page'] ) {
			return;
		}
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		$token    = sanitize_text_field( wp_unslash( $_GET['efekto_token'] ) );
		$state    = sanitize_text_field( wp_unslash( $_GET['efekto_state'] ) );
		// phpcs:enable
		$expected = (string) get_transient( 'efekto_state_' . get_current_user_id() );
		delete_transient( 'efekto_state_' . get_current_user_id() );
		if ( '' === $expected || ! hash_equals( $expected, $state ) ) {
			self::back( 'err_state' );
		}
		$r = Efekto_Api::connect( $token );
		self::back( is_wp_error( $r ) ? $r->get_error_code() : 'msg_connected' );
	}

	/**
	 * Save a pasted connection code.
	 *
	 * @return void
	 */
	public static function save_code() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( '', 403 );
		}
		check_admin_referer( 'efekto_code' );
		$code = isset( $_POST['efekto_code'] ) ? sanitize_text_field( wp_unslash( $_POST['efekto_code'] ) ) : '';
		$r    = Efekto_Api::connect( $code );
		self::back( is_wp_error( $r ) ? $r->get_error_code() : 'msg_connected' );
	}

	/**
	 * Refresh configuration now.
	 *
	 * @return void
	 */
	public static function refresh() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( '', 403 );
		}
		check_admin_referer( 'efekto_refresh' );
		$r = Efekto_Api::refresh();
		self::back( is_wp_error( $r ) ? $r->get_error_code() : 'msg_refreshed' );
	}

	/**
	 * Disconnect.
	 *
	 * @return void
	 */
	public static function disconnect() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( '', 403 );
		}
		check_admin_referer( 'efekto_disconnect' );
		Efekto_Api::disconnect();
		self::back( 'msg_disconnected' );
	}

	/**
	 * Back to the settings screen with a message key.
	 *
	 * @param string $msg Message or error code.
	 * @return void
	 */
	private static function back( $msg ) {
		$map = array(
			'efekto_code'    => 'err_code',
			'efekto_token'   => 'err_token',
			'efekto_network' => 'err_network',
		);
		$msg = isset( $map[ $msg ] ) ? $map[ $msg ] : $msg;
		wp_safe_redirect( add_query_arg( 'efekto_msg', rawurlencode( $msg ), admin_url( 'admin.php?page=efekto' ) ) );
		exit;
	}

	/**
	 * Settings screen.
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		$token  = Efekto_Api::token();
		$config = Efekto_Api::config();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		$msg    = isset( $_GET['efekto_msg'] ) ? sanitize_key( wp_unslash( $_GET['efekto_msg'] ) ) : '';
		$allowed_msgs = array( 'msg_connected', 'msg_refreshed', 'msg_disconnected', 'err_state', 'err_code', 'err_token', 'err_network' );
		$post   = admin_url( 'admin-post.php' );
		?>
		<div class="wrap efekto-wrap">
			<h1><?php echo esc_html( efekto_t( 'title' ) ); ?></h1>
			<?php if ( in_array( $msg, $allowed_msgs, true ) ) : ?>
				<div class="notice <?php echo 0 === strpos( $msg, 'err_' ) ? 'notice-error' : 'notice-success'; ?> is-dismissible"><p><?php echo esc_html( efekto_t( $msg ) ); ?></p></div>
			<?php endif; ?>

			<p style="max-width:64em"><?php echo esc_html( efekto_t( 'intro' ) ); ?></p>

			<?php if ( '' === $token ) : ?>
				<form method="post" action="<?php echo esc_url( $post ); ?>">
					<input type="hidden" name="action" value="efekto_connect" />
					<?php wp_nonce_field( 'efekto_connect' ); ?>
					<p><button type="submit" class="button button-primary button-hero"><?php echo esc_html( efekto_t( 'connect' ) ); ?></button></p>
					<p class="description"><?php echo esc_html( efekto_t( 'connect_hint' ) ); ?></p>
				</form>
				<hr />
				<form method="post" action="<?php echo esc_url( $post ); ?>">
					<input type="hidden" name="action" value="efekto_code" />
					<?php wp_nonce_field( 'efekto_code' ); ?>
					<p>
						<label for="efekto_code"><strong><?php echo esc_html( efekto_t( 'code_label' ) ); ?></strong></label><br />
						<input type="text" id="efekto_code" name="efekto_code" class="regular-text code" autocomplete="off" placeholder="efk_wp_…" />
						<button type="submit" class="button"><?php echo esc_html( efekto_t( 'code_save' ) ); ?></button>
					</p>
					<p class="description"><?php echo esc_html( efekto_t( 'code_hint' ) ); ?></p>
				</form>
			<?php else : ?>
				<h2><?php echo esc_html( efekto_t( 'connected' ) ); ?></h2>
				<table class="form-table" role="presentation">
					<tr><th scope="row"><?php echo esc_html( efekto_t( 'brand' ) ); ?></th><td><?php echo esc_html( $config['brand'] ? $config['brand'] : '-' ); ?></td></tr>
					<tr><th scope="row"><?php echo esc_html( efekto_t( 'pixel' ) ); ?></th><td>
						<?php if ( $config['pixel_id'] ) : ?>
							<code><?php echo esc_html( $config['pixel_id'] ); ?></code> - <?php echo esc_html( efekto_t( 'pixel_on' ) ); ?>
							<?php if ( get_option( 'efekto_other_pixel' ) ) : ?>
								<p class="description"><?php echo esc_html( efekto_t( 'pixel_other' ) ); ?></p>
							<?php endif; ?>
						<?php else : ?>
							<?php echo esc_html( efekto_t( 'pixel_wait' ) ); ?>
						<?php endif; ?>
					</td></tr>
					<?php if ( class_exists( 'WooCommerce' ) && $config['woocommerce'] ) : ?>
						<tr><th scope="row"><?php echo esc_html( efekto_t( 'woo' ) ); ?></th><td><?php echo esc_html( efekto_t( 'woo_on' ) ); ?></td></tr>
					<?php endif; ?>
					<tr><th scope="row"><?php echo esc_html( efekto_t( 'last_sync' ) ); ?></th><td>
						<?php
						$synced = (int) get_option( Efekto_Api::OPT_SYNC, 0 );
						echo esc_html( $synced ? wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $synced ) : '-' );
						?>
					</td></tr>
				</table>
				<form method="post" action="<?php echo esc_url( $post ); ?>" style="display:inline-block;margin-right:8px">
					<input type="hidden" name="action" value="efekto_refresh" />
					<?php wp_nonce_field( 'efekto_refresh' ); ?>
					<button type="submit" class="button"><?php echo esc_html( efekto_t( 'refresh' ) ); ?></button>
				</form>
				<form method="post" action="<?php echo esc_url( $post ); ?>" style="display:inline-block" onsubmit="return window.confirm(<?php echo esc_attr( wp_json_encode( efekto_t( 'disconnect_ask' ) ) ); ?>);">
					<input type="hidden" name="action" value="efekto_disconnect" />
					<?php wp_nonce_field( 'efekto_disconnect' ); ?>
					<button type="submit" class="button button-link-delete"><?php echo esc_html( efekto_t( 'disconnect' ) ); ?></button>
				</form>
			<?php endif; ?>
		</div>
		<?php
	}
}
