<?php
/**
 * Nonce helper.
 *
 * @package GoodForge\Foundation
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Security;

use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Plugin\PluginContext;

/**
 * Creates and verifies nonces with plugin-prefixed action and field names.
 *
 * Actions are `goodforge_<short>_<name>` and the form field is `_goodforge_<short>_nonce`.
 */
final class Nonce {

	/**
	 * Creates the helper.
	 *
	 * @param PluginContext $context Plugin context.
	 */
	public function __construct( private readonly PluginContext $context ) {
	}

	/**
	 * Full nonce action name.
	 *
	 * @param string $name Unprefixed action, for example `save`.
	 * @return string For example `goodforge_cose_save`.
	 */
	public function action( string $name ): string {
		return $this->context->prefixed( $name );
	}

	/**
	 * Name of the request field that carries the nonce.
	 *
	 * @return string For example `_goodforge_cose_nonce`.
	 */
	public function field_name(): string {
		return '_' . $this->context->prefix . 'nonce';
	}

	/**
	 * Creates a nonce for an action.
	 *
	 * @param string $name Unprefixed action.
	 * @return string
	 */
	public function create( string $name ): string {
		return wp_create_nonce( $this->action( $name ) );
	}

	/**
	 * Returns the hidden nonce field HTML, without the referer field.
	 *
	 * @param string $name Unprefixed action.
	 * @return string
	 */
	public function field( string $name ): string {
		return wp_nonce_field( $this->action( $name ), $this->field_name(), false, false );
	}

	/**
	 * Verifies a nonce.
	 *
	 * @param string      $name  Unprefixed action.
	 * @param string|null $value Nonce to check. When null, it's read from `$_REQUEST[ field_name() ]`.
	 * @return bool True when the nonce is valid (current or previous tick).
	 */
	public function verify( string $name, ?string $value = null ): bool {
		if ( null === $value ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- This reads the nonce that is verified below.
			$raw = $_REQUEST[ $this->field_name() ] ?? '';
			if ( ! is_string( $raw ) ) {
				return false;
			}

			$value = sanitize_text_field( wp_unslash( $raw ) );
		}

		if ( '' === $value ) {
			return false;
		}

		return false !== wp_verify_nonce( $value, $this->action( $name ) );
	}
}
