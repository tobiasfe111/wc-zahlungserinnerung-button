<?php

defined( 'ABSPATH' ) || exit;

class WC_ZE_Email_Payment_Reminder_2 extends WC_ZE_Email_Payment_Reminder_Base {
	protected $stage = '2';

	public function __construct() {
		$this->id             = 'wc_ze_payment_reminder_2';
		$this->title          = __( '2. Mahnung', 'wc-zahlungserinnerung-button' );
		$this->description    = __( 'Wird manuell aus der Bestellansicht verschickt (Button) und enthält einen Zahlungslink.', 'wc-zahlungserinnerung-button' );
		$this->email_group    = 'payments';
		$this->template_html  = 'emails/customer-payment-reminder-2.php';
		$this->template_plain = 'emails/plain/customer-payment-reminder-2.php';

		parent::__construct();
	}

	public function get_default_subject() {
		return __( '2. Mahnung: Bitte Zahlung zu Bestellung #{order_number} bei {site_title}', 'wc-zahlungserinnerung-button' );
	}

	public function get_default_heading() {
		return __( '2. Mahnung', 'wc-zahlungserinnerung-button' );
	}

	public function get_default_additional_content() {
		return __( 'Sollte die Zahlung sich mit dieser E-Mail überschnitten haben, betrachten bitte diese Mahnung als gegenstandslos.', 'wc-zahlungserinnerung-button' );
	}
}
