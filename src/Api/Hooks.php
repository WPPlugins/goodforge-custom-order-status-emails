<?php
/**
 * Public hook names.
 *
 * @package GoodForge\CustomOrderStatusEmails
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Api;

/**
 * Every public action and filter of the free plugin (ADR 0004, 0012). See docs/hooks.md.
 */
final class Hooks {

	/**
	 * Action. Fires once the plugin has booted with all requirements met.
	 *
	 * Arguments: Api $api.
	 */
	public const LOADED = 'goodforge_cose_loaded';

	/**
	 * Action. Fires after an order's status changed and the order was saved, for every
	 * transition (core and custom statuses). Doesn't fire for newly created orders.
	 *
	 * Arguments: WC_Order $order, string $from, string $to (unprefixed slugs, for example `in-production`).
	 */
	public const STATUS_CHANGED = 'goodforge_cose_status_changed';

	/**
	 * Filter. Whether the Pro add-on is active. Only hides the Pro tab.
	 *
	 * Arguments: bool $is_active (default false).
	 */
	public const PRO_ACTIVE = 'goodforge_cose_pro_active';

	/**
	 * Filter. Whether an order moves automatically now, when its time in a status with an
	 * automatic transition is up. Return false to keep the order in its status.
	 *
	 * Arguments: bool $apply (default true), WC_Order $order, string $from, string $to (unprefixed slugs).
	 */
	public const AUTO_TRANSITION = 'goodforge_cose_auto_transition';
}
