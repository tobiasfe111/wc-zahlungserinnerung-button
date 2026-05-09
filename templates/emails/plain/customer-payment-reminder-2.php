<?php
/**
 * 2nd payment reminder (dunning) email (plain)
 */

defined( 'ABSPATH' ) || exit;

$payment_url = $order->get_checkout_payment_url();

echo "\n";
echo sprintf( __( '2. Mahnung zu Bestellung #%s', 'wc-zahlungserinnerung-button' ), $order->get_order_number() ) . "\n\n";

_e( 'Leider ist die Bestellung weiterhin offen. Bitte begleiche den offenen Betrag zeitnah.', 'wc-zahlungserinnerung-button' );
echo "\n";
_e( 'Zahlungslink:', 'wc-zahlungserinnerung-button' );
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
