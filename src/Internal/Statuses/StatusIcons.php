<?php
/**
 * Icons a status can use.
 *
 * @package GoodForge\CustomOrderStatusEmails
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Internal\Statuses;

/**
 * The Dashicons offered in the icon picker, with their font code points.
 *
 * Dashicons ship with WordPress and load on every admin screen, so the order-list badge can
 * show the icon with CSS alone. The code points come from `wp-includes/css/dashicons.css`.
 */
final class StatusIcons {

	/**
	 * Icon name (without the `dashicons-` prefix) to its code point, in picker order.
	 */
	private const ICONS = [
		'marker'         => 'f159',
		'flag'           => 'f227',
		'star-filled'    => 'f155',
		'clock'          => 'f469',
		'hourglass'      => 'f18c',
		'calendar-alt'   => 'f508',
		'controls-pause' => 'f523',
		'update'         => 'f463',
		'backup'         => 'f321',
		'hammer'         => 'f308',
		'admin-tools'    => 'f107',
		'products'       => 'f312',
		'archive'        => 'f480',
		'clipboard'      => 'f481',
		'printer'        => 'f193',
		'car'            => 'f16b',
		'airplane'       => 'f15f',
		'location'       => 'f230',
		'store'          => 'f513',
		'cart'           => 'f174',
		'money-alt'      => 'f18e',
		'bank'           => 'f16a',
		'yes'            => 'f147',
		'yes-alt'        => 'f12a',
		'no-alt'         => 'f335',
		'warning'        => 'f534',
		'info'           => 'f348',
		'lock'           => 'f160',
		'unlock'         => 'f528',
		'email'          => 'f465',
		'phone'          => 'f525',
		'businessperson' => 'f12e',
		'thumbs-up'      => 'f529',
		'thumbs-down'    => 'f542',
		'heart'          => 'f487',
		'awards'         => 'f313',
	];

	/**
	 * Icon names, in picker order.
	 *
	 * @return list<string>
	 */
	public static function names(): array {
		return array_keys( self::ICONS );
	}

	/**
	 * Code point of an icon, for example `f159`, or null for an icon that isn't offered.
	 *
	 * @param string $name Icon name.
	 * @return string|null
	 */
	public static function code_point( string $name ): ?string {
		return self::ICONS[ $name ] ?? null;
	}
}
