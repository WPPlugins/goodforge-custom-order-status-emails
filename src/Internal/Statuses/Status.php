<?php
/**
 * Custom order status value object.
 *
 * @package GoodForge\CustomOrderStatusEmails
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Internal\Statuses;

/**
 * One custom order status, as stored in StatusStore.
 */
final class Status {

	/**
	 * Icon used when none is set.
	 */
	public const DEFAULT_ICON = 'marker';

	/**
	 * Creates the status.
	 *
	 * @param string      $slug                  Unprefixed slug, for example `in-production` (at most 17 characters).
	 * @param string      $label                 Label shown in the admin.
	 * @param string      $color                 Badge background color, `#rrggbb` in lowercase.
	 * @param string      $icon                  Icon name.
	 * @param bool        $is_paid               Whether WooCommerce treats orders with this status as paid.
	 * @param string|null $deleting_to           Unprefixed slug the status's orders are being moved to before
	 *                                           the status is deleted, or null when it isn't being deleted.
	 * @param string|null $transition_to         Unprefixed slug orders move to automatically, or null for no rule.
	 * @param int|null    $transition_after_days Days an order stays in this status before it moves, or null for no rule.
	 */
	public function __construct(
		public readonly string $slug,
		public readonly string $label,
		public readonly string $color,
		public readonly string $icon = self::DEFAULT_ICON,
		public readonly bool $is_paid = false,
		public readonly ?string $deleting_to = null,
		public readonly ?string $transition_to = null,
		public readonly ?int $transition_after_days = null,
	) {
	}

	/**
	 * Creates a status from stored or request data. Missing optional keys get their defaults.
	 *
	 * @param array<string, mixed> $data Status data.
	 * @return self
	 */
	public static function from_array( array $data ): self {
		$icon = isset( $data['icon'] ) && is_string( $data['icon'] ) && '' !== $data['icon'] ? $data['icon'] : self::DEFAULT_ICON;

		return new self(
			slug: isset( $data['slug'] ) && is_scalar( $data['slug'] ) ? (string) $data['slug'] : '',
			label: isset( $data['label'] ) && is_scalar( $data['label'] ) ? (string) $data['label'] : '',
			color: isset( $data['color'] ) && is_string( $data['color'] ) ? strtolower( $data['color'] ) : '',
			icon: $icon,
			is_paid: (bool) ( $data['is_paid'] ?? false ),
			deleting_to: self::optional_slug( $data['deleting_to'] ?? null ),
			transition_to: self::optional_slug( $data['transition_to'] ?? null ),
			transition_after_days: isset( $data['transition_after_days'] ) && is_numeric( $data['transition_after_days'] ) ? (int) $data['transition_after_days'] : null,
		);
	}

	/**
	 * Returns the status as stored data.
	 *
	 * @return array{slug: string, label: string, color: string, icon: string, is_paid: bool, deleting_to: string|null, transition_to: string|null, transition_after_days: int|null}
	 */
	public function to_array(): array {
		return [
			'slug'                  => $this->slug,
			'label'                 => $this->label,
			'color'                 => $this->color,
			'icon'                  => $this->icon,
			'is_paid'               => $this->is_paid,
			'deleting_to'           => $this->deleting_to,
			'transition_to'         => $this->transition_to,
			'transition_after_days' => $this->transition_after_days,
		];
	}

	/**
	 * Whether orders move on automatically after some days in this status.
	 *
	 * @return bool
	 * @phpstan-assert-if-true !null $this->transition_to
	 * @phpstan-assert-if-true !null $this->transition_after_days
	 */
	public function has_rule(): bool {
		return null !== $this->transition_to && null !== $this->transition_after_days && $this->transition_after_days > 0;
	}

	/**
	 * Identifies the automatic transition rule, for example `delivered:3`, or null without one.
	 * Two statuses with the same signature move orders to the same status after the same time.
	 *
	 * @return string|null
	 */
	public function rule_signature(): ?string {
		return $this->has_rule() ? $this->transition_to . ':' . $this->transition_after_days : null;
	}

	/**
	 * Whether the status's orders are being moved before the status is deleted.
	 *
	 * @return bool
	 */
	public function is_deleting(): bool {
		return null !== $this->deleting_to;
	}

	/**
	 * Reads an optional slug: a non-empty string, or null.
	 *
	 * @param mixed $value Stored value.
	 * @return string|null
	 */
	private static function optional_slug( mixed $value ): ?string {
		return is_string( $value ) && '' !== $value ? $value : null;
	}

	/**
	 * Returns the status key WooCommerce uses, for example `wc-in-production`.
	 * Stored slugs are already lowercase; lowercasing keeps the key valid as a post status.
	 *
	 * @return lowercase-string&non-falsy-string
	 */
	public function wc_key(): string {
		return 'wc-' . strtolower( $this->slug );
	}
}
