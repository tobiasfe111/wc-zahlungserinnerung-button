<?php
/**
 * 1st payment reminder email (HTML)
 *
 * Variables:
 * @var WC_Order $order
 * @var WC_Email $email
 * @var string   $email_heading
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
			__( 'zu deiner Bestellung <strong>#%s</strong> ist bei uns noch kein Zahlungseingang verzeichnet.', 'wc-zahlungserinnerung-button' ),
			esc_html( $order->get_order_number() )
		)
	);
	?>
</p>

<p><?php echo esc_html__( 'Du kannst die Zahlung bequem über folgenden Link abschließen:', 'wc-zahlungserinnerung-button' ); ?></p>

<p>
	<a class="button" href="<?php echo esc_url( $payment_url ); ?>" target="_blank" rel="noopener noreferrer">
		<?php echo esc_html__( 'Jetzt bezahlen', 'wc-zahlungserinnerung-button' ); ?>
	</a>
</p>

<?php
// Standard WooCommerce order details + addresses.
do_action( 'woocommerce_email_order_details', $order, false, false, $email );
do_action( 'woocommerce_email_order_meta', $order, false, false, $email );
do_action( 'woocommerce_email_customer_details', $order, false, false, $email );
?>

<?php if ( $email->get_additional_content() ) : ?>
	<p><?php echo wp_kses_post( wpautop( wptexturize( $email->get_additional_content() ) ) ); ?></p>
<?php endif; ?>

<?php do_action( 'woocommerce_email_footer', $email ); ?>
