<?php
/**
 * Registers the status emails with WooCommerce.
 *
 * @package GoodForge\CustomOrderStatusEmails
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Internal\Emails;

use GoodForge\CustomOrderStatusEmails\Internal\Statuses\StatusRegistry;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Container\Hookable;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Plugin\PluginContext;

/**
 * Adds a customer and an admin email per custom status, and the status actions that send them.
 */
final class EmailRegistrar implements Hookable {

	/**
	 * Creates the registrar.
	 *
	 * @param StatusRegistry $registry Custom statuses.
	 * @param PluginContext  $context  Plugin context.
	 */
	public function __construct(
		private readonly StatusRegistry $registry,
		private readonly PluginContext $context,
	) {
	}

	/**
	 * {@inheritDoc}
	 */
	public function register_hooks(): void {
		add_filter( 'woocommerce_email_classes', [ $this, 'add_emails' ] );
		add_filter( 'woocommerce_email_actions', [ $this, 'add_email_actions' ] );
	}

	/**
	 * Adds the status emails, keyed by email id. WooCommerce uses the lowercased key as the
	 * email's settings section (`wc-settings&tab=email&section=<key>`).
	 *
	 * The emails are created here, and only here: each one hooks its trigger when constructed,
	 * and WooCommerce runs this filter once per request.
	 *
	 * @param mixed $emails Email instances, keyed by class name or id.
	 * @return mixed
	 */
	public function add_emails( mixed $emails ): mixed {
		if ( ! is_array( $emails ) ) {
			return $emails;
		}

		foreach ( $this->registry->all() as $status ) {
			if ( '' === $status->slug ) {
				continue;
			}

			$customer = new CustomerStatusEmail( $status, $this->context );
			$admin    = new AdminStatusEmail( $status, $this->context );

			$emails[ $customer->id ] = $customer;
			$emails[ $admin->id ]    = $admin;
		}

		return $emails;
	}

	/**
	 * Adds `woocommerce_order_status_<slug>` per status. WooCommerce then fires
	 * `woocommerce_order_status_<slug>_notification`, now or deferred, which sends the emails.
	 *
	 * @param mixed $actions Action names.
	 * @return mixed
	 */
	public function add_email_actions( mixed $actions ): mixed {
		if ( ! is_array( $actions ) ) {
			return $actions;
		}

		foreach ( $this->registry->slugs() as $slug ) {
			if ( '' !== $slug ) {
				$actions[] = 'woocommerce_order_status_' . $slug;
			}
		}

		return array_values( array_unique( $actions ) );
	}
}
