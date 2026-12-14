<?php
/**
 * Base WooCommerce email for a custom order status.
 *
 * @package GoodForge\CustomOrderStatusEmails
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Internal\Emails;

use GoodForge\CustomOrderStatusEmails\Internal\Statuses\Status;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Plugin\PluginContext;
use WC_Email;
use WC_Order;

/**
 * A real WooCommerce email for one custom status, listed under WooCommerce > Settings > Emails.
 *
 * WooCommerce fires `woocommerce_order_status_<slug>_notification` after an order moves to the
 * status (EmailRegistrar adds the action to `woocommerce_email_actions`), and trigger() sends
 * the email. Only construct instances inside the `woocommerce_email_classes` filter: every
 * instance hooks its own trigger, so a second instance would send the email twice.
 */
abstract class StatusEmail extends WC_Email {

	/**
	 * HTML template, relative to the template base. Themes override it in `woocommerce/emails/`.
	 */
	public const TEMPLATE_HTML = 'emails/goodforge-cose-status-email.php';

	/**
	 * Plain text template, relative to the template base.
	 */
	public const TEMPLATE_PLAIN = 'emails/plain/goodforge-cose-status-email.php';

	/**
	 * Creates the email.
	 *
	 * @param Status        $order_status The custom status the email belongs to.
	 * @param PluginContext $context      Plugin context, for the email id and the templates directory.
	 */
	public function __construct(
		public readonly Status $order_status,
		PluginContext $context,
	) {
		$this->id             = static::type()->email_id( $context, $order_status->slug );
		$this->customer_email = EmailType::Customer === static::type();
		$this->title          = $this->build_title();
		$this->description    = $this->build_description();
		$this->email_group    = $this->customer_email ? 'order-updates' : 'orders';
		$this->template_html  = self::TEMPLATE_HTML;
		$this->template_plain = self::TEMPLATE_PLAIN;
		$this->template_base  = $context->path( 'templates/' );
		$this->placeholders   = [
			'{order_date}'   => '',
			'{order_number}' => '',
			'{status_label}' => $order_status->label,
		];

		add_action( 'woocommerce_order_status_' . $order_status->slug . '_notification', [ $this, 'trigger' ], 10, 2 );

		parent::__construct();
	}

	/**
	 * Who the email goes to.
	 *
	 * @return EmailType
	 */
	abstract public static function type(): EmailType;

	/**
	 * Title shown in the email settings list.
	 *
	 * @return string
	 */
	abstract protected function build_title(): string;

	/**
	 * Description shown in the email settings.
	 *
	 * @return string
	 */
	abstract protected function build_description(): string;

	/**
	 * Sends the email for an order that just moved to the status.
	 *
	 * @param int|string     $order_id Order id.
	 * @param WC_Order|false $order    The order, when WooCommerce passes it.
	 * @return void
	 */
	public function trigger( int|string $order_id, mixed $order = false ): void {
		$this->setup_locale();

		if ( $order_id && ! $order instanceof WC_Order ) {
			$order = wc_get_order( $order_id );
		}

		if ( $order instanceof WC_Order ) {
			$this->prepare( $order );

			$recipient = $this->get_recipient();
			if ( $this->is_enabled() && '' !== $recipient ) {
				$this->send( $recipient, $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );
			}
		}

		$this->restore_locale();
	}

	/**
	 * Sends a test copy of the email, even when it is disabled.
	 *
	 * Only the given recipient gets it (no Cc or Bcc), with "[Test]" before the subject. The email's
	 * order, recipient and placeholders are restored afterward, so a later real send is unaffected.
	 *
	 * @param WC_Order $order     Order shown in the email. May be an unsaved sample order.
	 * @param string   $recipient Email address to send the test to.
	 * @return bool Whether WordPress accepted the email for delivery.
	 */
	public function send_test( WC_Order $order, string $recipient ): bool {
		$previous = [
			'object'       => $this->object,
			'recipient'    => $this->recipient,
			'placeholders' => $this->placeholders,
		];

		// Cc and Bcc (WooCommerce 11.2+) go through these filters: blank them for the test only.
		$cc_filters = [ 'woocommerce_email_cc_recipient_' . $this->id, 'woocommerce_email_bcc_recipient_' . $this->id ];
		foreach ( $cc_filters as $filter ) {
			add_filter( $filter, '__return_empty_string', PHP_INT_MAX );
		}

		$this->setup_locale();

		try {
			$this->prepare( $order );
			$this->recipient = $recipient;

			$subject = sprintf(
				/* translators: %s: email subject. */
				__( '[Test] %s', 'goodforge-custom-order-status-emails' ),
				$this->get_subject()
			);

			return $this->send( $recipient, $subject, $this->get_content(), $this->get_headers(), $this->get_attachments() );
		} finally {
			$this->object       = $previous['object'];
			$this->recipient    = $previous['recipient'];
			$this->placeholders = $previous['placeholders'];

			foreach ( $cc_filters as $filter ) {
				remove_filter( $filter, '__return_empty_string', PHP_INT_MAX );
			}

			$this->restore_locale();
		}
	}

	/**
	 * Points the email at an order: sets the object and the order placeholders.
	 *
	 * @param WC_Order $order The order.
	 * @return void
	 */
	protected function prepare( WC_Order $order ): void {
		$this->object = $order;

		$date_created = $order->get_date_created();

		$this->placeholders['{order_date}']   = null !== $date_created ? wc_format_datetime( $date_created ) : '';
		$this->placeholders['{order_number}'] = $order->get_order_number();
		$this->placeholders['{status_label}'] = $this->order_status->label;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @return string
	 */
	public function get_content_html(): string {
		return $this->render( $this->template_html, false );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @return string
	 */
	public function get_content_plain(): string {
		return $this->render( $this->template_plain, true );
	}

	/**
	 * Renders a template. A copy in the theme's `woocommerce/` folder wins over the plugin's.
	 *
	 * @param string $template   Template path relative to the template base.
	 * @param bool   $plain_text Whether the template is the plain text one.
	 * @return string
	 */
	private function render( string $template, bool $plain_text ): string {
		return wc_get_template_html(
			$template,
			[
				'order'              => $this->object,
				'email_heading'      => $this->get_heading(),
				'status_label'       => $this->order_status->label,
				'additional_content' => $this->get_additional_content(),
				'sent_to_admin'      => ! $this->is_customer_email(),
				'plain_text'         => $plain_text,
				'email'              => $this,
			],
			'',
			$this->template_base
		);
	}
}
