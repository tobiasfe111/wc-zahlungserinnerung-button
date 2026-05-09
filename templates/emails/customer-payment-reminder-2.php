<?php
/**
 * 2nd payment reminder (dunning) email (HTML)
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_email_header', $email_heading, $email );

$payment_url = $order->get_checkout_payment_url();
?>
<p><?php echo esc_html__( 'Hallo,', 'wc-zahlungserinnerung-button' ); ?></p>

<p>
	<?php
	echo wp_kses_post(
		sprintf(
			/* translators: %s: order number */
			__( 'leider ist die Bestellung <strong>#%s</strong> weiterhin offen. Bitte begleiche den offenen Betrag zeitnah.', 'wc-zahlungserinnerung-button' ),
			esc_html( $order->get_order_number() )
		)
	);
	?>
</p>

<p><?php echo esc_html__( 'Hier geht es direkt zur Zahlung:', 'wc-zahlungserinnerung-button' ); ?></p>

<p>
	<a class="button" href="<?php echo esc_url( $payment_url ); ?>" target="_blank" rel="noopener noreferrer">
		<?php echo esc_html__( 'Zur Zahlung', 'wc-zahlungserinnerung-button' ); ?>
	</a>
</p>

<?php

do_action( 'woocommerce_email_order_details', $order, false, false, $email );
do_action( 'woocommerce_email_order_meta', $order, false, false, $email );
do_action( 'woocommerce_email_customer_details', $order, false, false, $email );
?>

<?php if ( $email->get_additional_content() ) : ?>
	<p><?php echo wp_kses_post( wpautop( wptexturize( $email->get_additional_content() ) ) ); ?></p>
<?php endif; ?>

<?php do_action( 'woocommerce_email_footer', $email ); ?>
