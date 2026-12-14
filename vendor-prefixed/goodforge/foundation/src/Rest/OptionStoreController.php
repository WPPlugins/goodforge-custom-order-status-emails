<?php
/**
 * REST controller for an option store.
 *
 * @package GoodForge\Foundation
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Rest;

use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Plugin\PluginContext;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Settings\OptionStore;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

/**
 * `GET` and `POST` `/goodforge/v1/<short>/<resource>` for one OptionStore (ADR 0007, 0009).
 *
 * Bind it in a provider with a factory, because the store, resource and capability vary per plugin.
 */
final class OptionStoreController extends RestController {

	/**
	 * Creates the controller.
	 *
	 * @param PluginContext $context       Plugin context.
	 * @param OptionStore   $store         Store to expose.
	 * @param string        $resource_name Resource name, for example `settings`.
	 * @param string        $capability    Capability for reading and writing, for example `manage_woocommerce`.
	 */
	public function __construct(
		PluginContext $context,
		private readonly OptionStore $store,
		private readonly string $resource_name,
		private readonly string $capability,
	) {
		parent::__construct( $context );
	}

	/**
	 * {@inheritDoc}
	 */
	protected function resource(): string {
		return $this->resource_name;
	}

	/**
	 * Every method uses the same capability: the settings are private in both directions.
	 *
	 * @param string $method HTTP method.
	 * @return string
	 */
	protected function required_capability( string $method ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- Signature defined by RestController.
		return $this->capability;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register_routes(): void {
		register_rest_route(
			PluginContext::REST_NAMESPACE,
			'/' . $this->rest_base,
			[
				[
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => [ $this, 'get_item' ],
					'permission_callback' => [ $this, 'check_permission' ],
				],
				[
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => [ $this, 'update_item' ],
					'permission_callback' => [ $this, 'check_permission' ],
					'args'                => $this->get_endpoint_args_for_item_schema( WP_REST_Server::EDITABLE ),
				],
				'schema' => [ $this, 'get_public_item_schema' ],
			]
		);
	}

	/**
	 * Returns the stored values.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 *
	 * @phpstan-param WP_REST_Request<array<string, mixed>> $request
	 */
	public function get_item( $request ): WP_REST_Response { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- Signature defined by WP_REST_Controller.
		return new WP_REST_Response( $this->store->get() );
	}

	/**
	 * Validates and saves the values sent in the request body.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 *
	 * @phpstan-param WP_REST_Request<array<string, mixed>> $request
	 */
	public function update_item( $request ): WP_REST_Response|WP_Error {
		$params = $request->get_json_params();
		$values = array_intersect_key( is_array( $params ) ? $params : [], $this->store->defaults() );

		$saved = $this->store->update( $values );
		if ( is_wp_error( $saved ) ) {
			$saved->add_data( [ 'status' => 400 ] );
			return $saved;
		}

		return new WP_REST_Response( $saved );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @return array<string, mixed>
	 */
	public function get_item_schema(): array {
		if ( null === $this->schema ) {
			$this->schema = [
				'$schema'    => 'http://json-schema.org/draft-04/schema#',
				'title'      => $this->context->prefixed( $this->resource_name ),
				'type'       => 'object',
				'properties' => $this->store->schema()['properties'],
			];
		}

		return $this->add_additional_fields_schema( $this->schema );
	}
}
