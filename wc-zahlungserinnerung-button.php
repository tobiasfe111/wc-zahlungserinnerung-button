<?php
/**
 * Plugin Name:       WooCommerce Zahlungserinnerung & Mahnung (Admin)
 * Description:       Fügt in der WooCommerce-Bestellansicht unterhalb der Versandadresse Buttons zum Senden einer 1. Zahlungserinnerung und 2. Mahnung hinzu (nur Status: pending, on-hold). Versendet eigene WooCommerce E-Mails mit eigenen Betreff/Texts und Templates.
 * Version:           1.2.1
 * Author:            Tobias Fendt
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wc-zahlungserinnerung-button
 * Domain Path:       /languages
 * Requires at least: 6.0
 * Requires PHP:      7.4
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'WC_ZE_PLUGIN_FILE' ) ) {
	define( 'WC_ZE_PLUGIN_FILE', __FILE__ );
}
if ( ! defined( 'WC_ZE_PLUGIN_PATH' ) ) {
	define( 'WC_ZE_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );
}
if ( ! defined( 'WC_ZE_TEMPLATES_PATH' ) ) {
	define( 'WC_ZE_TEMPLATES_PATH', WC_ZE_PLUGIN_PATH . 'templates/' );
}

final class WC_Zahlungserinnerung_Button {
	const VERSION = '1.2.1';

	// Admin-post action + nonce.
	const ACTION = 'wc_ze_send_payment_reminder';
	const NONCE  = 'wc_ze_send_payment_reminder_nonce';

	// Meta Keys (pro Stufe).
	const META_LAST_SENT_AT_1 = '_wc_ze_reminder1_last_sent_at';
	const META_LAST_SENT_BY_1 = '_wc_ze_reminder1_last_sent_by';
	const META_SENT_COUNT_1   = '_wc_ze_reminder1_sent_count';

	const META_LAST_SENT_AT_2 = '_wc_ze_reminder2_last_sent_at';
	const META_LAST_SENT_BY_2 = '_wc_ze_reminder2_last_sent_by';
	const META_SENT_COUNT_2   = '_wc_ze_reminder2_sent_count';

	// Default throttle between sends (per stage).
	const DEFAULT_THROTTLE_SECONDS = 300; // 5 minutes.

	public static function init(): void {
		add_action( 'plugins_loaded', array( __CLASS__, 'on_plugins_loaded' ) );
	}

	public static function on_plugins_loaded(): void {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}

		load_plugin_textdomain( 'wc-zahlungserinnerung-button', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );

		// Register custom WooCommerce emails.
		add_filter( 'woocommerce_email_classes', array( __CLASS__, 'register_emails' ) );

		// Buttons under shipping address.
		add_action( 'woocommerce_admin_order_data_after_shipping_address', array( __CLASS__, 'render_buttons' ), 10, 1 );

		// Handler.
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle_send' ) );

		// Notices.
		add_action( 'admin_notices', array( __CLASS__, 'admin_notice' ) );
	}

	/**
	 * Register our custom email classes so they appear under WooCommerce > Settings > Emails.
	 *
	 * @param array $email_classes
	 * @return array
	 */
	public static function register_emails( array $email_classes ): array {
		require_once WC_ZE_PLUGIN_PATH . 'includes/emails/class-wc-ze-email-payment-reminder-base.php';
		require_once WC_ZE_PLUGIN_PATH . 'includes/emails/class-wc-ze-email-payment-reminder-1.php';
		require_once WC_ZE_PLUGIN_PATH . 'includes/emails/class-wc-ze-email-payment-reminder-2.php';

		$email_classes['WC_ZE_Email_Payment_Reminder_1'] = new WC_ZE_Email_Payment_Reminder_1();
		$email_classes['WC_ZE_Email_Payment_Reminder_2'] = new WC_ZE_Email_Payment_Reminder_2();

		return $email_classes;
	}

	/**
	 * Render buttons within the order edit screen under the shipping address.
	 *
	 * @param WC_Order $order
	 */
	public static function render_buttons( $order ): void {
		if ( ! $order instanceof WC_Order ) {
			return;
		}

		if ( 'shop_order' !== $order->get_type() ) {
			return;
		}

		if ( ! current_user_can( 'edit_shop_orders' ) ) {
			return;
		}

		// Only for pending + on-hold.
		$allowed_statuses = (array) apply_filters( 'wc_ze_allowed_statuses', array( 'pending', 'on-hold' ), $order );
		if ( ! $order->has_status( $allowed_statuses ) ) {
			return;
		}

		$order_id = $order->get_id();

		$btn1 = self::build_action_url( $order_id, 1 );
		$btn2 = self::build_action_url( $order_id, 2 );

		$info1 = self::format_last_sent_info( $order, 1 );
		$info2 = self::format_last_sent_info( $order, 2 );

		echo '<div style="margin-top:12px; display:flex; flex-direction:column; gap:10px;">';

		echo '<div>';
		echo '<a class="button button-secondary" href="' . esc_url( $btn1 ) . '">';
		echo esc_html__( 'Zahlungserinnerung senden', 'wc-zahlungserinnerung-button' );
		echo '</a>';
		if ( $info1 ) {
			echo '<br><span style="opacity:.8; font-size:12px;">' . esc_html( $info1 ) . '</span>';
		}
		echo '</div>';

		echo '<div>';
		echo '<a class="button button-secondary" href="' . esc_url( $btn2 ) . '">';
		echo esc_html__( '2. Mahnung senden', 'wc-zahlungserinnerung-button' );
		echo '</a>';
		if ( $info2 ) {
			echo '<br><span style="opacity:.8; font-size:12px;">' . esc_html( $info2 ) . '</span>';
		}
		echo '</div>';

		echo '</div>';
	}

	private static function build_action_url( int $order_id, int $stage ): string {
		$url = add_query_arg(
			array(
				'action'   => self::ACTION,
				'order_id' => $order_id,
				'stage'    => $stage,
			),
			admin_url( 'admin-post.php' )
		);

		return wp_nonce_url( $url, self::NONCE, '_wpnonce' );
	}

	private static function format_last_sent_info( WC_Order $order, int $stage ): string {
		$meta_key  = 1 === $stage ? self::META_LAST_SENT_AT_1 : self::META_LAST_SENT_AT_2;
		$last_sent = (int) $order->get_meta( $meta_key );
		if ( $last_sent <= 0 ) {
			return '';
		}

		/* translators: 1: date, 2: time */
		return sprintf(
			esc_html__( 'Zuletzt gesendet am %1$s um %2$s', 'wc-zahlungserinnerung-button' ),
			wp_date( get_option( 'date_format' ), $last_sent ),
			wp_date( get_option( 'time_format' ), $last_sent )
		);
	}

	public static function handle_send(): void {
		if ( ! current_user_can( 'edit_shop_orders' ) ) {
			wp_die( esc_html__( 'Keine Berechtigung.', 'wc-zahlungserinnerung-button' ) );
		}

		check_admin_referer( self::NONCE );

		$order_id = isset( $_GET['order_id'] ) ? absint( $_GET['order_id'] ) : 0;
		$stage    = isset( $_GET['stage'] ) ? absint( $_GET['stage'] ) : 0;

		if ( $order_id <= 0 || ! in_array( $stage, array( 1, 2 ), true ) ) {
			self::redirect_with_flag( $order_id, 'invalid_request' );
		}

		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			self::redirect_with_flag( $order_id, 'not_found' );
		}

		// Only pending + on-hold.
		$allowed_statuses = (array) apply_filters( 'wc_ze_allowed_statuses', array( 'pending', 'on-hold' ), $order );
		if ( ! $order->has_status( $allowed_statuses ) ) {
			self::redirect_with_flag( $order_id, 'status_not_allowed' );
		}

		// Throttle per stage.
		$throttle      = (int) apply_filters( 'wc_ze_throttle_seconds', self::DEFAULT_THROTTLE_SECONDS, $order, $stage );
		$last_sent_key = 1 === $stage ? self::META_LAST_SENT_AT_1 : self::META_LAST_SENT_AT_2;
		$last_sent     = (int) $order->get_meta( $last_sent_key );
		if ( $throttle > 0 && $last_sent > 0 && ( time() - $last_sent ) < $throttle ) {
			self::redirect_with_flag( $order_id, 'throttled_' . $stage );
		}

		$result = self::send_email( $order, $stage );
		if ( is_wp_error( $result ) ) {
			set_transient( 'wc_ze_error_' . get_current_user_id(), $result->get_error_message(), 60 );
			self::redirect_with_flag( $order_id, 'error_' . $stage );
		}

		// Tracking meta.
		if ( 1 === $stage ) {
			$order->update_meta_data( self::META_LAST_SENT_AT_1, time() );
			$order->update_meta_data( self::META_LAST_SENT_BY_1, get_current_user_id() );
			$cnt = (int) $order->get_meta( self::META_SENT_COUNT_1 );
			$order->update_meta_data( self::META_SENT_COUNT_1, $cnt + 1 );
		} else {
			$order->update_meta_data( self::META_LAST_SENT_AT_2, time() );
			$order->update_meta_data( self::META_LAST_SENT_BY_2, get_current_user_id() );
			$cnt = (int) $order->get_meta( self::META_SENT_COUNT_2 );
			$order->update_meta_data( self::META_SENT_COUNT_2, $cnt + 1 );
		}
		$order->save();

		// Internal order note (NOT visible to customer).
		if ( 1 === $stage ) {
			/* translators: %s: current user display name */
			$note = sprintf( __( '1. Zahlungserinnerung gesendet durch %s.', 'wc-zahlungserinnerung-button' ), wp_get_current_user()->display_name );
		} else {
			/* translators: %s: current user display name */
			$note = sprintf( __( '2. Mahnung gesendet durch %s.', 'wc-zahlungserinnerung-button' ), wp_get_current_user()->display_name );
		}
		$order->add_order_note( $note, 0 );

		self::redirect_with_flag( $order_id, 'sent_' . $stage );
	}

	/**
	 * Send stage-specific email using our custom WC_Email classes.
	 *
	 * @param WC_Order $order
	 * @param int      $stage
	 * @return true|WP_Error
	 */
	private static function send_email( WC_Order $order, int $stage ) {
		$mailer = WC()->mailer();
		$emails = $mailer->get_emails();

		$class = 1 === $stage ? 'WC_ZE_Email_Payment_Reminder_1' : 'WC_ZE_Email_Payment_Reminder_2';

		if ( empty( $emails[ $class ] ) ) {
			return new WP_Error( 'missing_email', __( 'E-Mail-Klasse konnte nicht geladen werden.', 'wc-zahlungserinnerung-button' ) );
		}

		$email = $emails[ $class ];

		if ( method_exists( $email, 'is_enabled' ) && ! $email->is_enabled() ) {
			return new WP_Error( 'email_disabled', __( 'Diese E-Mail ist in den WooCommerce E-Mail-Einstellungen deaktiviert.', 'wc-zahlungserinnerung-button' ) );
		}

		if ( ! method_exists( $email, 'trigger' ) ) {
			return new WP_Error( 'invalid_email', __( 'E-Mail-Klasse ist ungültig.', 'wc-zahlungserinnerung-button' ) );
		}

		$sent = (bool) $email->trigger( $order->get_id(), $order );
		if ( ! $sent ) {
			return new WP_Error( 'send_failed', __( 'E-Mail konnte nicht versendet werden (wp_mail lieferte false oder kein Empfänger). Bitte Mail-Log/SMTP prüfen.', 'wc-zahlungserinnerung-button' ) );
		}

		return true;
	}

	private static function redirect_with_flag( int $order_id, string $flag ): void {
		$redirect = add_query_arg(
			array(
				'post'   => $order_id,
				'action' => 'edit',
				'wc_ze'  => $flag,
			),
			admin_url( 'post.php' )
		);
		wp_safe_redirect( $redirect );
		exit;
	}

	public static function admin_notice(): void {
		if ( empty( $_GET['wc_ze'] ) ) {
			return;
		}

		$flag = sanitize_text_field( wp_unslash( $_GET['wc_ze'] ) );

		$messages = array(
			'sent_1'             => array( 'success', __( '1. Zahlungserinnerung wurde versendet.', 'wc-zahlungserinnerung-button' ) ),
			'sent_2'             => array( 'success', __( '2. Mahnung wurde versendet.', 'wc-zahlungserinnerung-button' ) ),
			'status_not_allowed' => array( 'warning', __( 'Erinnerung/Mahnung nur bei Status "Zahlung ausstehend" oder "Wartend" möglich.', 'wc-zahlungserinnerung-button' ) ),
			'invalid_request'    => array( 'error', __( 'Ungültige Anfrage.', 'wc-zahlungserinnerung-button' ) ),
			'not_found'          => array( 'error', __( 'Bestellung nicht gefunden.', 'wc-zahlungserinnerung-button' ) ),
			'error_1'            => array( 'error', __( 'Fehler beim Versenden der 1. Zahlungserinnerung:', 'wc-zahlungserinnerung-button' ) ),
			'error_2'            => array( 'error', __( 'Fehler beim Versenden der 2. Mahnung:', 'wc-zahlungserinnerung-button' ) ),
			'throttled_1'        => array( 'warning', __( '1. Zahlungserinnerung wurde kürzlich bereits gesendet. Bitte später erneut versuchen.', 'wc-zahlungserinnerung-button' ) ),
			'throttled_2'        => array( 'warning', __( '2. Mahnung wurde kürzlich bereits gesendet. Bitte später erneut versuchen.', 'wc-zahlungserinnerung-button' ) ),
		);

		if ( empty( $messages[ $flag ] ) ) {
			return;
		}

		list( $type, $message ) = $messages[ $flag ];

		// Append concrete error msg if present.
		if ( 0 === strpos( $flag, 'error_' ) ) {
			$err = get_transient( 'wc_ze_error_' . get_current_user_id() );
			if ( $err ) {
				delete_transient( 'wc_ze_error_' . get_current_user_id() );
				$message .= ' ' . $err;
			}
		}

		echo '<div class="notice notice-' . esc_attr( $type ) . ' is-dismissible"><p>' . esc_html( $message ) . '</p></div>';
	}
}

WC_Zahlungserinnerung_Button::init();
