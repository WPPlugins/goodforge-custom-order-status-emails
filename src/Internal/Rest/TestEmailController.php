<?php
/**
 * Test email REST controller.
 *
 * @package GoodForge\CustomOrderStatusEmails
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Internal\Rest;

use GoodForge\CustomOrderStatusEmails\Internal\Emails\EmailType;
use GoodForge\CustomOrderStatusEmails\Internal\Emails\TestEmailSender;
use GoodForge\CustomOrderStatusEmails\Internal\Statuses\StatusRegistry;
use GoodForge\CustomOrderStatusEmails\Internal\Statuses\StatusStore;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Plugin\PluginContext;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Rest\RestController;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

/**
 * `POST /goodforge/v1/cose/statuses/<slug>/test-email`: sends a status email to the current user.
 */
final class TestEmailController extends RestController {

	/**
	 * Capability for the route.
	 */
	public const CAPABILITY = 'manage_woocommerce';

	/**
	 * Creates the controller.
	 *
	 * @param PluginContext   $context  Plugin context.
	 * @param StatusRegistry  $registry Custom statuses.
	 * @param TestEmailSender $sender   Test email sender.
	 */
	public function __construct(
		PluginContext $context,
		private readonly StatusRegistry $registry,
		private readonly TestEmailSender $sender,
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
	 * Sending a test email is store configuration: it needs `manage_woocommerce`.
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
			'/' . $this->rest_base . '/(?P<slug>[a-z0-9-]{1,' . StatusStore::SLUG_MAX_LENGTH . '})/test-email',
			[
				'args' => [
					'slug' => [
						'description' => __( 'Unprefixed status slug.', 'goodforge-custom-order-status-emails' ),
						'type'        => 'string',
					],
				],
				[
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => [ $this, 'send_test_email' ],
					'permission_callback' => [ $this, 'check_permission' ],
					'args'                => [
						'type' => [
							'description' => __( 'Which email to send: the customer email or the admin email.', 'goodforge-custom-order-status-emails' ),
							'type'        => 'string',
							'enum'        => array_map( static fn ( EmailType $type ): string => $type->value, EmailType::cases() ),
							'required'    => true,
						],
					],
				],
			]
		);
	}

	/**
	 * Sends the status email to the current user's email address.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 *
	 * @phpstan-param WP_REST_Request<array<string, mixed>> $request
	 */
	public function send_test_email( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$url_params = $request->get_url_params();
		$slug       = isset( $url_params['slug'] ) && is_string( $url_params['slug'] ) ? $url_params['slug'] : '';

		$status = $this->registry->get( $slug );
		if ( null === $status ) {
			return $this->error( 'status_not_found', __( 'Status not found.', 'goodforge-custom-order-status-emails' ), 404 );
		}

		$recipient = is_email( wp_get_current_user()->user_email );
		if ( ! is_string( $recipient ) || '' === $recipient ) {
			return $this->error(
				'invalid_recipient',
				__( 'Your user account has no valid email address to send the test email to.', 'goodforge-custom-order-status-emails' ),
				400
			);
		}

		$type = $request->get_param( 'type' );
		$sent = $this->sender->send( $status, is_string( $type ) ? $type : '', $recipient );

		if ( $sent instanceof WP_Error ) {
			$data = $sent->get_error_data();
			$sent->add_data( array_merge( is_array( $data ) ? $data : [], [ 'status' => 500 ] ) );

			return $sent;
		}

		return new WP_REST_Response(
			[
				'sent'      => true,
				'recipient' => $recipient,
			]
		);
	}
}
