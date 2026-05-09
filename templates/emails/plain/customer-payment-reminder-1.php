<?php
/**
 * 1st payment reminder email (plain)
 */

defined( 'ABSPATH' ) || exit;

$payment_url = $order->get_checkout_payment_url();

echo "\n";
echo sprintf( __( 'Zahlungserinnerung zu Bestellung #%s', 'wc-zahlungserinnerung-button' ), $order->get_order_number() ) . "\n\n";

_e( 'Zu deiner Bestellung ist bei uns noch kein Zahlungseingang verzeichnet.', 'wc-zahlungserinnerung-button' );
echo "\n";
_e( 'Bitte schließe die Zahlung über folgenden Link ab:', 'wc-zahlungserinnerung-button' );
echo "\n";
echo esc_url( $payment_url ) . "\n\n";

// Order details.
do_action( 'woocommerce_email_order_details', $order, false, true, $email );
do_action( 'woocommerce_email_order_meta', $order, false, true, $email );
do_action( 'woocommerce_email_customer_details', $order, false, true, $email );

echo "\n";
if ( $email->get_additional_content() ) {
	echo wp_strip_all_tags( wptexturize( $email->get_additional_content() ) ) . "\n";
}
