<?php
/**
 * Sends test copies of the status emails.
 *
 * @package GoodForge\CustomOrderStatusEmails
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Internal\Emails;

use GoodForge\CustomOrderStatusEmails\Internal\Statuses\Status;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Plugin\PluginContext;
use WC_Order;
use WC_Order_Item_Product;
use WP_Error;

/**
 * Sends a status email to one address, with the newest order or, in a store without orders,
 * an unsaved sample order. Nothing is written to the database.
 */
final class TestEmailSender {

	/**
	 * Creates the sender.
	 *
	 * @param PluginContext $context Plugin context.
	 */
	public function __construct( private readonly PluginContext $context ) {
	}

	/**
	 * Sends a test copy of a status email.
	 *
	 * @param Status $status    The status.
	 * @param string $type      `customer` or `admin`.
	 * @param string $recipient Email address to send the test to.
	 * @return true|WP_Error
	 */
	public function send( Status $status, string $type, string $recipient ): bool|WP_Error {
		$email = $this->find_email( $status, $type );
		if ( null === $email ) {
			return new WP_Error(
				$this->context->prefixed( 'email_not_found' ),
				__( 'This status email is not registered with WooCommerce.', 'goodforge-custom-order-status-emails' )
			);
		}

		if ( ! $email->send_test( $this->order( $recipient ), $recipient ) ) {
			return new WP_Error(
				$this->context->prefixed( 'email_failed' ),
				__( 'The test email could not be sent. Check the site\'s email settings.', 'goodforge-custom-order-status-emails' )
			);
		}

		return true;
	}

	/**
	 * Finds the email of a status in WooCommerce's mailer.
	 *
	 * @param Status $status The status.
	 * @param string $type   `customer` or `admin`.
	 * @return StatusEmail|null
	 */
	private function find_email( Status $status, string $type ): ?StatusEmail {
		$email_type = EmailType::tryFrom( $type );
		if ( null === $email_type ) {
			return null;
		}

		$id = $email_type->email_id( $this->context, $status->slug );

		foreach ( WC()->mailer()->get_emails() as $email ) {
			if ( $email instanceof StatusEmail && $email->id === $id ) {
				return $email;
			}
		}

		return null;
	}

	/**
	 * The newest order, or an unsaved sample order when the store has none.
	 *
	 * @param string $recipient Test recipient, used as the sample order's billing email.
	 * @return WC_Order
	 */
	private function order( string $recipient ): WC_Order {
		$orders = wc_get_orders(
			[
				'limit'   => 1,
				'orderby' => 'date',
				'order'   => 'DESC',
				'type'    => 'shop_order',
				'status'  => array_keys( wc_get_order_statuses() ),
			]
		);

		if ( is_array( $orders ) && isset( $orders[0] ) && $orders[0] instanceof WC_Order ) {
			return $orders[0];
		}

		return $this->sample_order( $recipient );
	}

	/**
	 * An in-memory order with one line item, addressed to the store's own location.
	 * Never saved: it has no id and leaves no trace in the database.
	 *
	 * @param string $billing_email Billing email of the sample customer.
	 * @return WC_Order
	 */
	private function sample_order( string $billing_email ): WC_Order {
		$order = new WC_Order();
		$order->set_props(
			[
				'currency'           => get_woocommerce_currency(),
				'date_created'       => time(),
				'billing_first_name' => __( 'Sample', 'goodforge-custom-order-status-emails' ),
				'billing_last_name'  => __( 'Customer', 'goodforge-custom-order-status-emails' ),
				'billing_address_1'  => WC()->countries->get_base_address(),
				'billing_city'       => WC()->countries->get_base_city(),
				'billing_state'      => WC()->countries->get_base_state(),
				'billing_postcode'   => WC()->countries->get_base_postcode(),
				'billing_country'    => WC()->countries->get_base_country(),
				'billing_email'      => $billing_email,
			]
		);

		$item = new WC_Order_Item_Product();
		$item->set_props(
			[
				'name'     => __( 'Sample product', 'goodforge-custom-order-status-emails' ),
				'quantity' => 1,
				'subtotal' => '10',
				'total'    => '10',
			]
		);
		$order->add_item( $item );

		// calculate_totals() would save the order, so the totals are set directly.
		$order->set_total( $item->get_total() );

		return $order;
	}
}
