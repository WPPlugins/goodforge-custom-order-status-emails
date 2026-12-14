<?php
/**
 * Custom order statuses REST controller.
 *
 * @package GoodForge\CustomOrderStatusEmails
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Internal\Rest;

use GoodForge\CustomOrderStatusEmails\Internal\Statuses\OrderStatuses;
use GoodForge\CustomOrderStatusEmails\Internal\Statuses\ReassignOrdersJob;
use GoodForge\CustomOrderStatusEmails\Internal\Statuses\Status;
use GoodForge\CustomOrderStatusEmails\Internal\Statuses\StatusRegistry;
use GoodForge\CustomOrderStatusEmails\Internal\Statuses\StatusRemover;
use GoodForge\CustomOrderStatusEmails\Internal\Statuses\StatusStore;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Plugin\PluginContext;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Rest\RestController;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

/**
 * `/goodforge/v1/cose/statuses`: list, create, read, update and delete custom statuses (ADR 0009).
 *
 * Every write goes through StatusStore::update(), so the REST layer and the store share one validation.
 */
final class StatusesController extends RestController {

	/**
	 * Capability for every method.
	 */
	public const CAPABILITY = 'manage_woocommerce';

	/**
	 * Fields of the automatic transition rule. Both null means no rule.
	 */
	private const RULE_FIELDS = [ 'transition_to', 'transition_after_days' ];

	/**
	 * Creates the controller.
	 *
	 * @param PluginContext     $context  Plugin context.
	 * @param StatusStore       $store    Status store.
	 * @param StatusRegistry    $registry Custom statuses.
	 * @param StatusRemover     $remover  Removes unused statuses.
	 * @param ReassignOrdersJob $reassign Moves the orders of a status before it is removed.
	 */
	public function __construct(
		PluginContext $context,
		private readonly StatusStore $store,
		private readonly StatusRegistry $registry,
		private readonly StatusRemover $remover,
		private readonly ReassignOrdersJob $reassign,
	) {
		parent::__construct( $context );
	}

	/**
	 * {@inheritDoc}
	 */
	protected function resource(): string {
		return 'statuses';
	}

	/**
	 * Statuses are store configuration: reading and writing both need `manage_woocommerce`.
	 *
	 * @param string $method HTTP method.
	 * @return string
	 */
	protected function required_capability( string $method ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- Signature defined by RestController.
		return self::CAPABILITY;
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
					'callback'            => [ $this, 'get_items' ],
					'permission_callback' => [ $this, 'check_permission' ],
					'args'                => [ 'context' => $this->get_context_param( [ 'default' => 'view' ] ) ],
				],
				[
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => [ $this, 'create_item' ],
					'permission_callback' => [ $this, 'check_permission' ],
					'args'                => $this->get_endpoint_args_for_item_schema( WP_REST_Server::CREATABLE ),
				],
				[
					// The new order is a property of the collection, so it's a PUT on the collection
					// route: a `/statuses/reorder` route would collide with a status slugged "reorder".
					'methods'             => 'PUT',
					'callback'            => [ $this, 'reorder_items' ],
					'permission_callback' => [ $this, 'check_permission' ],
					'args'                => [
						'slugs' => [
							'description' => __( 'Every status slug, in the new order.', 'goodforge-custom-order-status-emails' ),
							'type'        => 'array',
							'required'    => true,
							'items'       => [
								'type'    => 'string',
								'pattern' => StatusStore::SLUG_PATTERN,
							],
						],
					],
				],
				'schema' => [ $this, 'get_public_item_schema' ],
			]
		);

		register_rest_route(
			PluginContext::REST_NAMESPACE,
			'/' . $this->rest_base . '/(?P<slug>[a-z0-9-]{1,' . StatusStore::SLUG_MAX_LENGTH . '})',
			[
				'args'   => [
					'slug' => [
						'description' => __( 'Unprefixed status slug.', 'goodforge-custom-order-status-emails' ),
						'type'        => 'string',
					],
				],
				[
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => [ $this, 'get_item' ],
					'permission_callback' => [ $this, 'check_permission' ],
					'args'                => [ 'context' => $this->get_context_param( [ 'default' => 'view' ] ) ],
				],
				[
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => [ $this, 'update_item' ],
					'permission_callback' => [ $this, 'check_permission' ],
					'args'                => $this->get_endpoint_args_for_item_schema( WP_REST_Server::EDITABLE ),
				],
				[
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => [ $this, 'delete_item' ],
					'permission_callback' => [ $this, 'check_permission' ],
					'args'                => [
						'reassign_to' => [
							'description' => __( 'Status the orders move to before the status is deleted, without the wc- prefix. Needed when orders use the status.', 'goodforge-custom-order-status-emails' ),
							'type'        => 'string',
						],
					],
				],
				'schema' => [ $this, 'get_public_item_schema' ],
			]
		);
	}

	/**
	 * Lists every custom status, in stored order.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 *
	 * @phpstan-param WP_REST_Request<array<string, mixed>> $request
	 */
	public function get_items( $request ): WP_REST_Response {
		$items = [];
		foreach ( $this->registry->all() as $status ) {
			$items[] = $this->prepare_response_for_collection( $this->prepare_item_for_response( $status, $request ) );
		}

		return new WP_REST_Response( $items );
	}

	/**
	 * Returns one custom status.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 *
	 * @phpstan-param WP_REST_Request<array<string, mixed>> $request
	 */
	public function get_item( $request ): WP_REST_Response|WP_Error {
		$status = $this->find( $request );
		if ( $status instanceof WP_Error ) {
			return $status;
		}

		return $this->prepare_item_for_response( $status, $request );
	}

	/**
	 * Creates a custom status, appended after the existing ones.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 *
	 * @phpstan-param WP_REST_Request<array<string, mixed>> $request
	 */
	public function create_item( $request ): WP_REST_Response|WP_Error {
		$item = [
			'slug'    => (string) $request->get_param( 'slug' ),
			'label'   => (string) $request->get_param( 'label' ),
			'color'   => (string) $request->get_param( 'color' ),
			'icon'    => (string) ( $request->get_param( 'icon' ) ?? Status::DEFAULT_ICON ),
			'is_paid' => (bool) $request->get_param( 'is_paid' ),
		];
		foreach ( self::RULE_FIELDS as $field ) {
			$item[ $field ] = $request->get_param( $field );
		}

		$items   = array_map( static fn ( Status $status ): array => $status->to_array(), $this->registry->all() );
		$items[] = $item;

		$saved = $this->save( $items );
		if ( $saved instanceof WP_Error ) {
			return $saved;
		}

		$status = $this->registry->get( $item['slug'] );
		if ( null === $status ) {
			return $this->not_found();
		}

		$response = $this->prepare_item_for_response( $status, $request );
		$response->set_status( 201 );
		$response->header( 'Location', rest_url( $this->namespace . '/' . $this->rest_base . '/' . $status->slug ) );

		return $response;
	}

	/**
	 * Updates a custom status. The slug can't change: it is stored on every order that uses it.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 *
	 * @phpstan-param WP_REST_Request<array<string, mixed>> $request
	 */
	public function update_item( $request ): WP_REST_Response|WP_Error {
		$current = $this->find( $request );
		if ( $current instanceof WP_Error ) {
			return $current;
		}

		if ( $current->is_deleting() ) {
			return $this->deleting_error();
		}

		$body = array_merge( $request->get_body_params(), (array) $request->get_json_params() );
		if ( isset( $body['slug'] ) && $body['slug'] !== $current->slug ) {
			return $this->error( 'slug_immutable', __( 'A status slug can\'t be changed after the status is created.', 'goodforge-custom-order-status-emails' ), 400 );
		}

		$changed = $current->to_array();
		foreach ( [ 'label', 'color', 'icon', 'is_paid' ] as $field ) {
			if ( $request->has_param( $field ) && null !== $request->get_param( $field ) ) {
				$changed[ $field ] = $request->get_param( $field );
			}
		}

		// Null clears the rule, so these are copied whenever they are sent.
		foreach ( self::RULE_FIELDS as $field ) {
			if ( $request->has_param( $field ) ) {
				$changed[ $field ] = $request->get_param( $field );
			}
		}

		$items = array_map(
			static fn ( Status $status ): array => $status->slug === $current->slug ? $changed : $status->to_array(),
			$this->registry->all()
		);

		$saved = $this->save( $items );
		if ( $saved instanceof WP_Error ) {
			return $saved;
		}

		$status = $this->registry->get( $current->slug );
		if ( null === $status ) {
			return $this->not_found();
		}

		return $this->prepare_item_for_response( $status, $request );
	}

	/**
	 * Deletes a custom status.
	 *
	 * - No order uses it: it is deleted at once (200, the status with `"deleted": true`).
	 * - Orders use it and no `reassign_to` is sent: 409 `goodforge_cose_status_in_use` with `order_count`.
	 * - Orders use it and `reassign_to` names a valid status: the orders move in the background and
	 *   the status is deleted when they're done (202, the status with `deleting_to` set).
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 *
	 * @phpstan-param WP_REST_Request<array<string, mixed>> $request
	 */
	public function delete_item( $request ): WP_REST_Response|WP_Error {
		$current = $this->find( $request );
		if ( $current instanceof WP_Error ) {
			return $current;
		}

		if ( $current->is_deleting() ) {
			return $this->deleting_error();
		}

		$reassign_to = $request->get_param( 'reassign_to' );
		$reassign_to = is_string( $reassign_to ) && '' !== $reassign_to ? $reassign_to : null;

		if ( null !== $reassign_to && ! $this->is_valid_reassign_target( $current, $reassign_to ) ) {
			return new WP_Error(
				$this->context->prefixed( 'invalid_reassign_target' ),
				__( 'Choose another existing status that isn\'t being deleted for the orders.', 'goodforge-custom-order-status-emails' ),
				[
					'status' => 400,
					'params' => [ 'reassign_to' => $reassign_to ],
				]
			);
		}

		$order_count = $this->order_count( $current );

		if ( $order_count > 0 && null === $reassign_to ) {
			return new WP_Error(
				$this->context->prefixed( 'status_in_use' ),
				__( 'This status is still used by orders. Move those orders to another status first.', 'goodforge-custom-order-status-emails' ),
				[
					'status'      => 409,
					'order_count' => $order_count,
				]
			);
		}

		if ( $order_count > 0 && null !== $reassign_to ) {
			$items = array_map(
				static function ( Status $status ) use ( $current, $reassign_to ): array {
					$data = $status->to_array();
					if ( $status->slug === $current->slug ) {
						$data['deleting_to'] = $reassign_to;
					}

					return $data;
				},
				$this->registry->all()
			);

			$saved = $this->save( $items );
			if ( $saved instanceof WP_Error ) {
				return $saved;
			}

			$this->reassign->start_for( $current->slug, $reassign_to );

			$status   = $this->registry->get( $current->slug ) ?? $current;
			$response = $this->prepare_item_for_response( $status, $request );
			$response->set_status( 202 );

			return $response;
		}

		$previous = $this->prepare_item_for_response( $current, $request );

		$removed = $this->remover->remove( $current->slug );
		if ( $removed instanceof WP_Error ) {
			return $this->with_status( $removed, 400 );
		}

		$data = $previous->get_data();

		return new WP_REST_Response( array_merge( is_array( $data ) ? $data : [], [ 'deleted' => true ] ) );
	}

	/**
	 * Saves a new order of the statuses. The request must name every status exactly once.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error The statuses in their new order.
	 *
	 * @phpstan-param WP_REST_Request<array<string, mixed>> $request
	 */
	public function reorder_items( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$slugs = $request->get_param( 'slugs' );
		$slugs = is_array( $slugs ) ? array_values( array_filter( $slugs, 'is_string' ) ) : [];

		$by_slug = [];
		foreach ( $this->registry->all() as $status ) {
			$by_slug[ $status->slug ] = $status;
		}

		$current = array_keys( $by_slug );
		$sorted  = $slugs;
		sort( $current );
		sort( $sorted );

		if ( $current !== $sorted ) {
			return $this->error(
				'invalid_order',
				__( 'The new order must list every status exactly once. Reload the page and try again.', 'goodforge-custom-order-status-emails' ),
				400
			);
		}

		$saved = $this->save( array_map( static fn ( string $slug ): array => $by_slug[ $slug ]->to_array(), $slugs ) );
		if ( $saved instanceof WP_Error ) {
			return $saved;
		}

		return $this->get_items( $request );
	}

	/**
	 * Prepares one status for the response.
	 *
	 * @param mixed           $item    Status.
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 *
	 * @phpstan-param WP_REST_Request<array<string, mixed>> $request
	 */
	public function prepare_item_for_response( $item, $request ): WP_REST_Response {
		$data = $item instanceof Status ? $item->to_array() : [];

		$context = $request->get_param( 'context' );
		$context = is_string( $context ) && '' !== $context ? $context : 'view';

		$data = $this->add_additional_fields_to_object( $data, $request );
		$data = $this->filter_response_by_context( $data, $context );

		return new WP_REST_Response( $data );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @return array<string, mixed>
	 */
	public function get_item_schema(): array {
		if ( null === $this->schema ) {
			$descriptions = [
				'slug'                  => __( 'Unique slug without the wc- prefix, at most 17 characters. Can\'t be changed after creation.', 'goodforge-custom-order-status-emails' ),
				'label'                 => __( 'Label shown in the admin and to customers.', 'goodforge-custom-order-status-emails' ),
				'color'                 => __( 'Badge background color as #rrggbb.', 'goodforge-custom-order-status-emails' ),
				'icon'                  => __( 'Icon name.', 'goodforge-custom-order-status-emails' ),
				'is_paid'               => __( 'Whether WooCommerce treats orders with this status as paid.', 'goodforge-custom-order-status-emails' ),
				'deleting_to'           => __( 'While the status is being deleted: the status its orders move to. Null otherwise.', 'goodforge-custom-order-status-emails' ),
				'transition_to'         => __( 'Status orders move to automatically, without the wc- prefix. Null for no automatic transition.', 'goodforge-custom-order-status-emails' ),
				'transition_after_days' => __( 'Days an order stays in this status before it moves automatically, 1-365. Null for no automatic transition.', 'goodforge-custom-order-status-emails' ),
			];
			$required     = [ 'slug', 'label', 'color' ];
			$readonly     = [ 'deleting_to' ];

			$properties = [];
			foreach ( StatusStore::item_properties() as $name => $definition ) {
				$properties[ $name ] = array_merge(
					$definition,
					[
						'description' => $descriptions[ $name ] ?? '',
						'context'     => [ 'view', 'edit' ],
						'required'    => in_array( $name, $required, true ),
						'readonly'    => in_array( $name, $readonly, true ),
					]
				);
			}

			$this->schema = [
				'$schema'    => 'http://json-schema.org/draft-04/schema#',
				'title'      => $this->context->prefixed( 'status' ),
				'type'       => 'object',
				'properties' => $properties,
			];
		}

		return $this->add_additional_fields_schema( $this->schema );
	}

	/**
	 * Finds the status named in the URL.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return Status|WP_Error
	 *
	 * @phpstan-param WP_REST_Request<array<string, mixed>> $request
	 */
	private function find( WP_REST_Request $request ): Status|WP_Error {
		$url_params = $request->get_url_params();
		$slug       = isset( $url_params['slug'] ) && is_string( $url_params['slug'] ) ? $url_params['slug'] : '';

		return $this->registry->get( $slug ) ?? $this->not_found();
	}

	/**
	 * Number of orders with the status.
	 *
	 * Queried through WooCommerce CRUD (HPOS-safe) instead of wc_orders_count(), whose cache can
	 * miss a status that was added after the cache was built. Paginated with one order per page,
	 * so only the total is counted, not every id loaded.
	 *
	 * @param Status $status Status.
	 * @return int
	 */
	private function order_count( Status $status ): int {
		$result = wc_get_orders(
			[
				'status'   => [ $status->slug ],
				'type'     => wc_get_order_types( 'view-orders' ),
				'limit'    => 1,
				'paginate' => true,
				'return'   => 'ids',
			]
		);

		return is_object( $result ) && isset( $result->total ) && is_numeric( $result->total ) ? (int) $result->total : 0;
	}

	/**
	 * Whether orders of a status can move to another status: a registered order status that
	 * isn't the status itself and isn't being deleted.
	 *
	 * @param Status $status Status being deleted.
	 * @param string $target Unprefixed target slug.
	 * @return bool
	 */
	private function is_valid_reassign_target( Status $status, string $target ): bool {
		if ( $target === $status->slug || ! OrderStatuses::exists( $target ) ) {
			return false;
		}

		$custom = $this->registry->get( $target );

		return null === $custom || ! $custom->is_deleting();
	}

	/**
	 * Error for a change to a status whose orders are being moved before it is deleted.
	 *
	 * @return WP_Error
	 */
	private function deleting_error(): WP_Error {
		return $this->error(
			'status_deleting',
			__( 'This status is being deleted. Its orders are moving to another status in the background.', 'goodforge-custom-order-status-emails' ),
			409
		);
	}

	/**
	 * Adds an HTTP status to an error's data.
	 *
	 * @param WP_Error $error  Error.
	 * @param int      $status HTTP status.
	 * @return WP_Error
	 */
	private function with_status( WP_Error $error, int $status ): WP_Error {
		$data = $error->get_error_data();
		$error->add_data( array_merge( is_array( $data ) ? $data : [], [ 'status' => $status ] ) );

		return $error;
	}

	/**
	 * Saves the full status list through the store.
	 *
	 * @param list<array<string, mixed>> $items Status data.
	 * @return true|WP_Error
	 */
	private function save( array $items ): bool|WP_Error {
		$saved = $this->store->update( [ 'statuses' => $items ] );

		if ( $saved instanceof WP_Error ) {
			return $this->with_status( $saved, 400 );
		}

		return true;
	}

	/**
	 * Error for an unknown status.
	 *
	 * @return WP_Error
	 */
	private function not_found(): WP_Error {
		return $this->error( 'status_not_found', __( 'Status not found.', 'goodforge-custom-order-status-emails' ), 404 );
	}
}
