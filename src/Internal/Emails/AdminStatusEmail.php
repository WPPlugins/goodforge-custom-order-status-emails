<?php
/**
 * Admin email for a custom order status.
 *
 * @package GoodForge\CustomOrderStatusEmails
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Internal\Emails;

use GoodForge\CustomOrderStatusEmails\Internal\Statuses\Status;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Plugin\PluginContext;

/**
 * Tells the store (the chosen recipients) that an order moved to a custom status. Disabled by default.
 */
final class AdminStatusEmail extends StatusEmail {

	/**
	 * Creates the email.
	 *
	 * @param Status        $order_status The custom status the email belongs to.
	 * @param PluginContext $context      Plugin context.
	 */
	public function __construct( Status $order_status, PluginContext $context ) {
		parent::__construct( $order_status, $context );

		// Same as WooCommerce's own admin emails: an empty setting means the site's admin email.
		$recipient       = $this->get_option( 'recipient', get_option( 'admin_email' ) );
		$this->recipient = is_string( $recipient ) ? $recipient : '';
	}

	/**
	 * {@inheritDoc}
	 */
	public static function type(): EmailType {
		return EmailType::Admin;
	}

	/**
	 * {@inheritDoc}
	 */
	protected function build_title(): string {
		/* translators: %s: order status label. */
		return sprintf( __( 'Order status: %s (admin)', 'goodforge-custom-order-status-emails' ), $this->order_status->label );
	}

	/**
	 * {@inheritDoc}
	 */
	protected function build_description(): string {
		/* translators: %s: order status label. */
		return sprintf( __( 'Sent to the chosen recipients when an order moves to the "%s" status.', 'goodforge-custom-order-status-emails' ), $this->order_status->label );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @return string
	 */
	public function get_default_subject(): string {
		return __( '[{site_title}]: Order #{order_number} is now {status_label}', 'goodforge-custom-order-status-emails' );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @return string
	 */
	public function get_default_heading(): string {
		return __( 'Order #{order_number}: {status_label}', 'goodforge-custom-order-status-emails' );
	}

	/**
	 * WooCommerce's standard email fields plus a recipient field, and disabled by default.
	 *
	 * @return void
	 */
	public function init_form_fields(): void {
		parent::init_form_fields();

		$fields                       = $this->form_fields;
		$fields['enabled']['default'] = 'no';

		$recipient = [
			'recipient' => [
				'title'       => __( 'Recipient(s)', 'goodforge-custom-order-status-emails' ),
				'type'        => 'text',
				'description' => sprintf(
					/* translators: %s: site admin email address. */
					__( 'Enter recipients (comma separated) for this email. Defaults to %s.', 'goodforge-custom-order-status-emails' ),
					'<code>' . esc_html( (string) get_option( 'admin_email' ) ) . '</code>'
				),
				'placeholder' => '',
				'default'     => '',
				'desc_tip'    => true,
			],
		];

		// Right after "Enable/Disable", where WooCommerce puts it in its own admin emails.
		$this->form_fields = array_slice( $fields, 0, 1, true ) + $recipient + array_slice( $fields, 1, null, true );
	}
}
