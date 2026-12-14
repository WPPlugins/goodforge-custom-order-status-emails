<?php
/**
 * Customer email for a custom order status.
 *
 * @package GoodForge\CustomOrderStatusEmails
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Internal\Emails;

use WC_Order;

/**
 * Tells the customer that their order moved to a custom status. Enabled by default.
 */
final class CustomerStatusEmail extends StatusEmail {

	/**
	 * {@inheritDoc}
	 */
	public static function type(): EmailType {
		return EmailType::Customer;
	}

	/**
	 * {@inheritDoc}
	 */
	protected function build_title(): string {
		/* translators: %s: order status label. */
		return sprintf( __( 'Order status: %s (customer)', 'goodforge-custom-order-status-emails' ), $this->order_status->label );
	}

	/**
	 * {@inheritDoc}
	 */
	protected function build_description(): string {
		/* translators: %s: order status label. */
		return sprintf( __( 'Sent to the customer when an order moves to the "%s" status.', 'goodforge-custom-order-status-emails' ), $this->order_status->label );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param WC_Order $order The order.
	 * @return void
	 */
	protected function prepare( WC_Order $order ): void {
		parent::prepare( $order );

		$this->recipient = $order->get_billing_email();
	}

	/**
	 * {@inheritDoc}
	 *
	 * @return string
	 */
	public function get_default_subject(): string {
		return __( '[{site_title}]: Your order #{order_number} is now {status_label}', 'goodforge-custom-order-status-emails' );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @return string
	 */
	public function get_default_heading(): string {
		return __( 'Your order is now {status_label}', 'goodforge-custom-order-status-emails' );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @return string
	 */
	public function get_default_additional_content(): string {
		return __( 'If you have any questions about your order, contact us at {store_email}.', 'goodforge-custom-order-status-emails' );
	}
}
