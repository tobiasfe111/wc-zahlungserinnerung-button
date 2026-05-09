<?php

defined( 'ABSPATH' ) || exit;

class WC_ZE_Email_Payment_Reminder_1 extends WC_ZE_Email_Payment_Reminder_Base {
	protected $stage = '1';

	public function __construct() {
		$this->id             = 'wc_ze_payment_reminder_1';
		$this->title          = __( '1. Zahlungserinnerung', 'wc-zahlungserinnerung-button' );
		$this->description    = __( 'Wird manuell aus der Bestellansicht verschickt (Button) und enthält einen Zahlungslink.', 'wc-zahlungserinnerung-button' );
		$this->email_group    = 'payments';
		$this->template_html  = 'emails/customer-payment-reminder-1.php';
		$this->template_plain = 'emails/plain/customer-payment-reminder-1.php';

		parent::__construct();
	}

	public function get_default_subject() {
		return __( 'Zahlungserinnerung zu Bestellung #{order_number} bei {site_title}', 'wc-zahlungserinnerung-button' );
	}

	public function get_default_heading() {
		return __( 'Zahlungserinnerung', 'wc-zahlungserinnerung-button' );
	}

	public function get_default_additional_content() {
		return __( 'Falls du bereits bezahlt hast, kannst du diese Nachricht ignorieren. Vielen Dank!', 'wc-zahlungserinnerung-button' );
	}
}
