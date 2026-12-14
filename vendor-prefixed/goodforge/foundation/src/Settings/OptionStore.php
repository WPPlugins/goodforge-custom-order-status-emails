<?php
/**
 * Schema-validated option store.
 *
 * @package GoodForge\Foundation
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Settings;

use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Plugin\PluginContext;
use WP_Error;

/**
 * One option holding an object, validated against a JSON schema on every write (ADR 0007).
 *
 * The schema uses the WordPress REST schema dialect and is shared by the store,
 * the REST endpoint and the React form. Subclasses define the key, the schema and autoload.
 */
abstract class OptionStore {

	/**
	 * Creates the store.
	 *
	 * @param PluginContext $context Plugin context.
	 */
	public function __construct( protected readonly PluginContext $context ) {
	}

	/**
	 * Unprefixed option key, for example `settings`.
	 *
	 * @return string
	 */
	abstract protected function key(): string;

	/**
	 * Object schema. Every property must define a `default`.
	 *
	 * @return array{type: 'object', properties: array<string, array<string, mixed>>}
	 */
	abstract public function schema(): array;

	/**
	 * Whether the option is autoloaded. Only data read on every request should be.
	 *
	 * @return bool
	 */
	protected function autoload(): bool {
		return false;
	}

	/**
	 * Full option name, for example `goodforge_cose_settings`.
	 *
	 * @return string
	 */
	public function name(): string {
		return $this->context->prefixed( $this->key() );
	}

	/**
	 * Default values, taken from the schema.
	 *
	 * @return array<string, mixed>
	 */
	public function defaults(): array {
		$defaults = [];

		foreach ( $this->schema()['properties'] as $property => $definition ) {
			$defaults[ $property ] = $definition['default'] ?? null;
		}

		return $defaults;
	}

	/**
	 * Stored values merged over the defaults. Keys that aren't in the schema are dropped.
	 *
	 * @return array<string, mixed>
	 */
	public function get(): array {
		$defaults = $this->defaults();
		$stored   = get_option( $this->name(), [] );

		if ( ! is_array( $stored ) ) {
			return $defaults;
		}

		return array_replace( $defaults, array_intersect_key( $stored, $defaults ) );
	}

	/**
	 * Validates, sanitizes and saves a full or partial set of values.
	 *
	 * @param array<string, mixed> $values Values to change. Missing keys keep their current value.
	 * @return array<string, mixed>|WP_Error The saved values, or the validation error.
	 */
	public function update( array $values ): array|WP_Error {
		$schema = $this->schema() + [ 'additionalProperties' => false ];
		$merged = array_replace( $this->get(), $values );

		$valid = rest_validate_value_from_schema( $merged, $schema, $this->name() );
		if ( is_wp_error( $valid ) ) {
			return $valid;
		}

		$clean = rest_sanitize_value_from_schema( $merged, $schema, $this->name() );
		if ( is_wp_error( $clean ) ) {
			return $clean;
		}

		update_option( $this->name(), $clean, $this->autoload() );

		return $this->get();
	}

	/**
	 * Deletes the option.
	 *
	 * @return void
	 */
	public function delete(): void {
		delete_option( $this->name() );
	}
}
