<?php
/**
 * Custom order status store.
 *
 * @package GoodForge\CustomOrderStatusEmails
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Internal\Statuses;

use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Settings\OptionStore;
use WP_Error;

/**
 * Custom order statuses, stored in `goodforge_cose_statuses` (ADR 0007).
 *
 * Autoloaded, because WooCommerce reads the statuses on every request. The schema holds
 * no translated strings, so it is safe to read before `init`.
 */
final class StatusStore extends OptionStore {

	/**
	 * Maximum slug length: WooCommerce's status column is varchar(20), minus the `wc-` prefix.
	 */
	public const SLUG_MAX_LENGTH = 17;

	/**
	 * Slug pattern: lowercase words joined by single hyphens.
	 */
	public const SLUG_PATTERN = '^[a-z0-9]+(?:-[a-z0-9]+)*$';

	/**
	 * Pattern of a target status (reassignment or automatic transition). Broader than SLUG_PATTERN:
	 * a target can be a status registered by another plugin, which may use underscores.
	 */
	public const TARGET_PATTERN = '^[a-z0-9][a-z0-9_-]*$';

	/**
	 * Most days an automatic transition can wait.
	 */
	public const MAX_TRANSITION_DAYS = 365;

	/**
	 * Slugs that WooCommerce or WordPress use for orders, whether or not they are registered.
	 */
	public const RESERVED_SLUGS = [
		'pending',
		'processing',
		'on-hold',
		'completed',
		'cancelled',
		'refunded',
		'failed',
		'checkout-draft',
		'draft',
		'trash',
		'auto-draft',
	];

	/**
	 * {@inheritDoc}
	 */
	protected function key(): string {
		return 'statuses';
	}

	/**
	 * {@inheritDoc}
	 */
	protected function autoload(): bool {
		return true;
	}

	/**
	 * {@inheritDoc}
	 */
	public function schema(): array {
		return [
			'type'       => 'object',
			'properties' => [
				'statuses' => [
					'type'    => 'array',
					'default' => [],
					'items'   => [
						'type'                 => 'object',
						'additionalProperties' => false,
						'required'             => [ 'slug', 'label', 'color' ],
						'properties'           => self::item_properties(),
					],
				],
			],
		];
	}

	/**
	 * Schema of one status's properties, shared with the REST controller. No translated strings.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function item_properties(): array {
		return [
			'slug'                  => [
				'type'      => 'string',
				'pattern'   => self::SLUG_PATTERN,
				'minLength' => 1,
				'maxLength' => self::SLUG_MAX_LENGTH,
			],
			'label'                 => [
				'type'      => 'string',
				'minLength' => 1,
				'maxLength' => 50,
			],
			'color'                 => [
				'type'    => 'string',
				'pattern' => '^#[0-9a-fA-F]{6}$',
			],
			'icon'                  => [
				'type'    => 'string',
				'pattern' => '^[a-z0-9-]{1,40}$',
				'default' => Status::DEFAULT_ICON,
			],
			'is_paid'               => [
				'type'    => 'boolean',
				'default' => false,
			],
			'deleting_to'           => [
				'type'      => [ 'string', 'null' ],
				'pattern'   => self::TARGET_PATTERN,
				'minLength' => 1,
				'maxLength' => self::SLUG_MAX_LENGTH,
			],
			'transition_to'         => [
				'type'      => [ 'string', 'null' ],
				'pattern'   => self::TARGET_PATTERN,
				'minLength' => 1,
				'maxLength' => self::SLUG_MAX_LENGTH,
			],
			'transition_after_days' => [
				'type'    => [ 'integer', 'null' ],
				'minimum' => 1,
				'maximum' => self::MAX_TRANSITION_DAYS,
			],
		];
	}

	/**
	 * Checks what the schema can't express (unique and unreserved slugs, valid transition rules),
	 * sanitizes, then saves.
	 *
	 * @param array<string, mixed> $values Values to change. Missing keys keep their current value.
	 * @return array<string, mixed>|WP_Error The saved values, or the validation error.
	 */
	public function update( array $values ): array|WP_Error {
		if ( isset( $values['statuses'] ) && is_array( $values['statuses'] ) ) {
			$statuses = array_map( [ $this, 'prepare_item' ], array_values( $values['statuses'] ) );

			$error = $this->check_slugs( $statuses ) ?? $this->check_rules( $statuses );
			if ( null !== $error ) {
				return $error;
			}

			$values['statuses'] = $statuses;
		}

		return parent::update( $values );
	}

	/**
	 * Stored statuses, in their stored order.
	 *
	 * @return list<Status>
	 */
	public function statuses(): array {
		$stored = $this->get()['statuses'] ?? [];
		if ( ! is_array( $stored ) ) {
			return [];
		}

		$statuses = [];
		foreach ( $stored as $item ) {
			if ( is_array( $item ) ) {
				$statuses[] = Status::from_array( $item );
			}
		}

		return $statuses;
	}

	/**
	 * Fills optional defaults, sanitizes the label and lowercases the color of one status.
	 * Values of the wrong type are left for the schema validation to reject.
	 *
	 * @param mixed $item Status data.
	 * @return mixed
	 */
	private function prepare_item( mixed $item ): mixed {
		if ( ! is_array( $item ) ) {
			return $item;
		}

		$item += [
			'icon'                  => Status::DEFAULT_ICON,
			'is_paid'               => false,
			'deleting_to'           => null,
			'transition_to'         => null,
			'transition_after_days' => null,
		];

		if ( isset( $item['label'] ) && is_string( $item['label'] ) ) {
			$item['label'] = sanitize_text_field( $item['label'] );
		}

		if ( isset( $item['color'] ) && is_string( $item['color'] ) ) {
			$item['color'] = strtolower( $item['color'] );
		}

		return $item;
	}

	/**
	 * Rejects duplicate slugs and slugs that belong to WooCommerce, WordPress or another plugin.
	 *
	 * @param array<int, mixed> $statuses Status data.
	 * @return WP_Error|null
	 */
	private function check_slugs( array $statuses ): ?WP_Error {
		$reserved = $this->reserved_slugs();
		$seen     = [];

		foreach ( $statuses as $item ) {
			if ( ! is_array( $item ) || ! isset( $item['slug'] ) || ! is_string( $item['slug'] ) ) {
				continue;
			}

			$slug = $item['slug'];

			if ( isset( $seen[ $slug ] ) ) {
				return new WP_Error(
					$this->context->prefixed( 'duplicate_status' ),
					/* translators: %s: status slug. */
					sprintf( __( 'The status slug "%s" is used more than once.', 'goodforge-custom-order-status-emails' ), $slug ),
					[ 'slug' => $slug ]
				);
			}

			if ( in_array( $slug, $reserved, true ) ) {
				return new WP_Error(
					$this->context->prefixed( 'reserved_status' ),
					/* translators: %s: status slug. */
					sprintf( __( 'The status slug "%s" is already used by WooCommerce or another plugin.', 'goodforge-custom-order-status-emails' ), $slug ),
					[ 'slug' => $slug ]
				);
			}

			$seen[ $slug ] = true;
		}

		return null;
	}

	/**
	 * Checks the automatic transition rules: target and days are set together, the target isn't
	 * the status itself, and a new or changed target is a registered order status. Custom statuses
	 * count as registered when they are part of this save.
	 *
	 * Unchanged targets aren't checked again, so a status registered by a plugin that was since
	 * deactivated doesn't block unrelated saves.
	 *
	 * @param array<int, mixed> $statuses Status data.
	 * @return WP_Error|null
	 */
	private function check_rules( array $statuses ): ?WP_Error {
		$stored = [];
		foreach ( $this->statuses() as $status ) {
			$stored[ $status->slug ] = $status;
		}

		$saved_slugs = [];
		foreach ( $statuses as $item ) {
			if ( is_array( $item ) && isset( $item['slug'] ) && is_string( $item['slug'] ) ) {
				$saved_slugs[] = $item['slug'];
			}
		}

		// Registered statuses, minus our stored ones (they may be removed by this save), plus the saved ones.
		$targets = [ ...array_diff( OrderStatuses::slugs(), array_keys( $stored ) ), ...$saved_slugs ];

		foreach ( $statuses as $item ) {
			if ( ! is_array( $item ) || ! isset( $item['slug'] ) || ! is_string( $item['slug'] ) ) {
				continue;
			}

			$slug = $item['slug'];
			$to   = $item['transition_to'] ?? null;
			$days = $item['transition_after_days'] ?? null;

			if ( ( null === $to ) !== ( null === $days ) ) {
				return new WP_Error(
					$this->context->prefixed( 'invalid_transition' ),
					__( 'An automatic transition needs both a target status and a number of days.', 'goodforge-custom-order-status-emails' ),
					[ 'slug' => $slug ]
				);
			}

			// No rule, or a value of the wrong type that the schema validation rejects.
			if ( ! is_string( $to ) ) {
				continue;
			}

			if ( $to === $slug ) {
				return new WP_Error(
					$this->context->prefixed( 'invalid_transition' ),
					__( 'A status can\'t move orders to itself.', 'goodforge-custom-order-status-emails' ),
					[ 'slug' => $slug ]
				);
			}

			$unchanged = isset( $stored[ $slug ] ) && $stored[ $slug ]->transition_to === $to;

			if ( ! $unchanged && ! in_array( $to, $targets, true ) ) {
				return new WP_Error(
					$this->context->prefixed( 'invalid_transition' ),
					/* translators: %s: status slug. */
					sprintf( __( 'Orders can\'t move to "%s": no order status has that slug.', 'goodforge-custom-order-status-emails' ), $to ),
					[ 'slug' => $slug ]
				);
			}
		}

		return null;
	}

	/**
	 * Core order slugs plus every registered order status that isn't one of ours.
	 *
	 * @return list<string>
	 */
	private function reserved_slugs(): array {
		$reserved = self::RESERVED_SLUGS;

		$own = array_map( static fn ( Status $status ): string => $status->slug, $this->statuses() );

		foreach ( OrderStatuses::slugs() as $slug ) {
			if ( ! in_array( $slug, $own, true ) ) {
				$reserved[] = $slug;
			}
		}

		return array_values( array_unique( $reserved ) );
	}
}
