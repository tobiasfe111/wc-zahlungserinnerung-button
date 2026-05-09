<?php
/**
 * Base class for payment reminders.
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WC_Email', false ) ) {
	return;
}

abstract class WC_ZE_Email_Payment_Reminder_Base extends WC_Email {
	/** @var string */
	protected $stage = '1';

	public function __construct() {
		$this->customer_email = true;
		$this->manual         = true;
		$this->template_base  = WC_ZE_TEMPLATES_PATH;

		parent::__construct();
	}

	/**
	 * Trigger the email.
	 *
	 * @param int            $order_id
	 * @param WC_Order|false $order
	 * @return bool
	 */
	public function trigger( $order_id, $order = false ) {
		$this->setup_locale();

		if ( $order_id && ! $order ) {
			$order = wc_get_order( $order_id );
		}

		if ( ! $order || ! $order instanceof WC_Order ) {
			$this->restore_locale();
			return false;
		}

		$this->object    = $order;
		$this->recipient = $order->get_billing_email();

		$this->placeholders['{order_date}']   = wc_format_datetime( $order->get_date_created() );
		$this->placeholders['{order_number}'] = $order->get_order_number();
		$this->placeholders['{payment_url}']  = $order->get_checkout_payment_url();

		$sent = false;
		if ( $this->is_enabled() && $this->get_recipient() ) {
			$sent = (bool) $this->send( $this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );
		}

		$this->restore_locale();
		return $sent;
	}

	public function get_content_html() {
		return wc_get_template_html(
			$this->template_html,
			array(
				'order'         => $this->object,
				'email_heading' => $this->get_heading(),
				'sent_to_admin' => false,
				'plain_text'    => false,
				'email'         => $this,
			),
			'',
			$this->template_base
		);
	}

	public function get_content_plain() {
		return wc_get_template_html(
			$this->template_plain,
			array(
				'order'         => $this->object,
				'email_heading' => $this->get_heading(),
				'sent_to_admin' => false,
				'plain_text'    => true,
				'email'         => $this,
			),
			'',
			$this->template_base
		);
	}
}
