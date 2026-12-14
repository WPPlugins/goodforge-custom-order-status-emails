<?php
/**
 * Base REST controller.
 *
 * @package GoodForge\Foundation
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Rest;

use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Container\Hookable;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Plugin\PluginContext;
use WP_Error;
use WP_REST_Controller;
use WP_REST_Request;

/**
 * Base for every GoodForge REST controller (ADR 0009).
 *
 * - Namespace `goodforge/v1`, route base `<short>/<resource>`.
 * - Every route's permission callback is built from required_capability(), which
 *   subclasses must implement. There's no code path that makes a route public.
 * - Error codes are prefixed: `goodforge_<short>_<reason>`.
 */
abstract class RestController extends WP_REST_Controller implements Hookable {

	/**
	 * Creates the controller.
	 *
	 * @param PluginContext $context Plugin context.
	 */
	public function __construct( protected readonly PluginContext $context ) {
		$this->namespace = PluginContext::REST_NAMESPACE;
		$this->rest_base = $context->rest_base( $this->resource() );
	}

	/**
	 * Resource name, for example `settings`.
	 *
	 * @return string
	 */
	abstract protected function resource(): string;

	/**
	 * Capability required for an HTTP method.
	 *
	 * @param string $method HTTP method, for example `GET` or `POST`.
	 * @return string
	 */
	abstract protected function required_capability( string $method ): string;

	/**
	 * {@inheritDoc}
	 */
	public function register_hooks(): void {
		add_action( 'rest_api_init', [ $this, 'register_routes' ] );
	}

	/**
	 * Permission callback shared by every route of the controller.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return true|WP_Error
	 *
	 * @phpstan-param WP_REST_Request<array<string, mixed>> $request
	 */
	public function check_permission( WP_REST_Request $request ): bool|WP_Error {
		if ( current_user_can( $this->required_capability( $request->get_method() ) ) ) {
			return true;
		}

		return $this->error(
			'forbidden',
			__( 'Sorry, you are not allowed to do that.', 'goodforge-custom-order-status-emails' ),
			rest_authorization_required_code()
		);
	}

	/**
	 * Builds a prefixed REST error.
	 *
	 * @param string $reason  Unprefixed error reason, for example `invalid_status`.
	 * @param string $message Translated message.
	 * @param int    $status  HTTP status code.
	 * @return WP_Error
	 */
	protected function error( string $reason, string $message, int $status ): WP_Error {
		return new WP_Error( $this->context->prefixed( $reason ), $message, [ 'status' => $status ] );
	}
}
