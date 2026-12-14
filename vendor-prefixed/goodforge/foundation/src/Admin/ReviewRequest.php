<?php
/**
 * WordPress.org review request.
 *
 * @package GoodForge\Foundation
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Admin;

use Closure;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Container\Hookable;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Plugin\PluginContext;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Security\Nonce;
use InvalidArgumentException;

/**
 * Asks for a WordPress.org review once, on the plugin's own screens only (ADR 0008).
 *
 * The request shows when all of these hold, cheapest check first:
 *
 * - the user has the capability (`manage_options` by default);
 * - the current screen belongs to the plugin (`Notices::is_own_screen()`);
 * - the install's first version (`goodforge_<short>_first_version`, stored by the lifecycle
 *   manager on fresh install) is at least `$since_version`, so sites that updated from an
 *   older release never see it;
 * - the user hasn't answered "Leave a review" or "Don't ask again", and no "Maybe later" is pending;
 * - the plugin-defined usage threshold is reached.
 *
 * Answers are stored per user in user meta: `goodforge_<short>_review_request` (`reviewed` or
 * `never`) and `goodforge_<short>_review_request_later` (timestamp until which it stays hidden,
 * 30 days). The form posts to `admin-post.php` with the action `goodforge_<short>_review_request`.
 *
 * On uninstall, pass `meta_keys()` to `Uninstaller::uninstall()` as its user meta keys.
 */
final class ReviewRequest implements Hookable {

	/**
	 * Answers the user can give.
	 */
	public const CHOICES = [ 'review', 'later', 'never' ];

	/**
	 * Days a "Maybe later" answer hides the request for.
	 */
	private const LATER_DAYS = 30;

	/**
	 * Creates the request.
	 *
	 * @param PluginContext $context       Plugin context.
	 * @param Notices       $notices       Notices service, which knows the plugin's own screens.
	 * @param Nonce         $nonce         Nonce helper.
	 * @param string        $review_url    WordPress.org review URL of the plugin.
	 * @param Closure       $usage_reached Returns true once the plugin-defined usage threshold is reached: `fn(): bool`.
	 * @param string        $since_version Lowest first-installed version that may see the request.
	 * @param string        $capability    Capability required to see and answer the request.
	 */
	public function __construct(
		private readonly PluginContext $context,
		private readonly Notices $notices,
		private readonly Nonce $nonce,
		private readonly string $review_url,
		private readonly Closure $usage_reached,
		private readonly string $since_version,
		private readonly string $capability = 'manage_options',
	) {
	}

	/**
	 * {@inheritDoc}
	 */
	public function register_hooks(): void {
		add_action( 'admin_notices', [ $this, 'render' ] );
		add_action( 'admin_post_' . $this->action(), [ $this, 'handle' ] );
	}

	/**
	 * Whether the request should show to the current user on the current screen.
	 *
	 * @return bool
	 */
	public function should_show(): bool {
		if ( ! current_user_can( $this->capability ) || ! $this->notices->is_own_screen() ) {
			return false;
		}

		$first_version = get_option( $this->context->prefixed( 'first_version' ) );
		if ( ! is_string( $first_version ) || '' === $first_version || ! version_compare( $first_version, $this->since_version, '>=' ) ) {
			return false;
		}

		if ( ! $this->user_allows( get_current_user_id() ) ) {
			return false;
		}

		return true === ( $this->usage_reached )();
	}

	/**
	 * Prints the request notice when it should show.
	 *
	 * @return void
	 */
	public function render(): void {
		if ( ! $this->should_show() ) {
			return;
		}

		$message = sprintf(
			/* translators: %s: plugin name. */
			__( 'Enjoying %s? A short review on WordPress.org helps other store owners find it.', 'goodforge-custom-order-status-emails' ),
			$this->context->name
		);

		printf(
			'<div class="notice notice-info"><p>%1$s</p><form method="post" action="%2$s"><input type="hidden" name="action" value="%3$s" />%4$s<p><button type="submit" name="choice" value="review" class="button button-primary">%5$s</button> <button type="submit" name="choice" value="later" class="button">%6$s</button> <button type="submit" name="choice" value="never" class="button-link">%7$s</button></p></form></div>',
			esc_html( $message ),
			esc_url( admin_url( 'admin-post.php' ) ),
			esc_attr( $this->action() ),
			wp_kses(
				$this->nonce->field( 'review_request' ),
				[
					'input' => [
						'type'  => true,
						'id'    => true,
						'name'  => true,
						'value' => true,
					],
				]
			),
			esc_html__( 'Leave a review', 'goodforge-custom-order-status-emails' ),
			esc_html__( 'Maybe later', 'goodforge-custom-order-status-emails' ),
			esc_html__( "Don't ask again", 'goodforge-custom-order-status-emails' )
		);
	}

	/**
	 * Handles the form post on `admin-post.php`, then redirects.
	 *
	 * @return void
	 */
	public function handle(): void {
		if ( ! current_user_can( $this->capability ) ) {
			wp_die(
				esc_html__( 'Sorry, you are not allowed to do that.', 'goodforge-custom-order-status-emails' ),
				'',
				[ 'response' => 403 ]
			);
		}

		if ( ! $this->nonce->verify( 'review_request' ) ) {
			wp_die(
				esc_html__( 'The link you followed has expired. Please try again.', 'goodforge-custom-order-status-emails' ),
				'',
				[ 'response' => 403 ]
			);
		}

		$raw    = $_POST['choice'] ?? ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above through Nonce::verify().
		$choice = is_string( $raw ) ? sanitize_key( wp_unslash( $raw ) ) : '';

		if ( ! in_array( $choice, self::CHOICES, true ) ) {
			wp_die(
				esc_html__( 'Unknown answer.', 'goodforge-custom-order-status-emails' ),
				'',
				[ 'response' => 400 ]
			);
		}

		$this->record( get_current_user_id(), $choice );

		if ( 'review' === $choice ) {
			add_filter( 'allowed_redirect_hosts', [ $this, 'allow_review_host' ] );
			wp_safe_redirect( $this->review_url );
		} else {
			$referer = wp_get_referer();
			wp_safe_redirect( false !== $referer && '' !== $referer ? $referer : admin_url() );
		}

		$this->stop();
	}

	/**
	 * Stores a user's answer.
	 *
	 * @param int    $user_id User id.
	 * @param string $choice  One of `review`, `later`, `never`.
	 * @return void
	 *
	 * @throws InvalidArgumentException When the choice is unknown.
	 */
	public function record( int $user_id, string $choice ): void {
		match ( $choice ) {
			'review' => update_user_meta( $user_id, $this->state_key(), 'reviewed' ),
			'never'  => update_user_meta( $user_id, $this->state_key(), 'never' ),
			'later'  => update_user_meta( $user_id, $this->later_key(), time() + self::LATER_DAYS * DAY_IN_SECONDS ),
			default  => throw new InvalidArgumentException( 'Unknown review request choice.' ),
		};
	}

	/**
	 * Adds the review URL's host to the hosts `wp_safe_redirect()` accepts.
	 *
	 * @param mixed $hosts Allowed hosts.
	 * @return list<string>|mixed
	 */
	public function allow_review_host( mixed $hosts ): mixed {
		$host = wp_parse_url( $this->review_url, PHP_URL_HOST );
		if ( ! is_array( $hosts ) || ! is_string( $host ) || '' === $host ) {
			return $hosts;
		}

		$hosts[] = $host;

		return array_values( array_unique( array_filter( $hosts, 'is_string' ) ) );
	}

	/**
	 * User meta keys the request stores, for the uninstaller.
	 *
	 * @return list<string>
	 */
	public function meta_keys(): array {
		return [ $this->state_key(), $this->later_key() ];
	}

	/**
	 * Whether the user's stored answers allow the request.
	 *
	 * @param int $user_id User id.
	 * @return bool
	 */
	private function user_allows( int $user_id ): bool {
		if ( $user_id <= 0 ) {
			return false;
		}

		$state = get_user_meta( $user_id, $this->state_key(), true );
		if ( 'reviewed' === $state || 'never' === $state ) {
			return false;
		}

		$later = get_user_meta( $user_id, $this->later_key(), true );

		return ! is_numeric( $later ) || (int) $later <= time();
	}

	/**
	 * Admin-post action, also the user meta key of the answer.
	 *
	 * @return string
	 */
	private function action(): string {
		return $this->context->prefixed( 'review_request' );
	}

	/**
	 * User meta key of the final answer.
	 *
	 * @return string
	 */
	private function state_key(): string {
		return $this->context->prefixed( 'review_request' );
	}

	/**
	 * User meta key of the "Maybe later" timestamp.
	 *
	 * @return string
	 */
	private function later_key(): string {
		return $this->context->prefixed( 'review_request_later' );
	}

	/**
	 * Ends the request after a redirect.
	 *
	 * @return never
	 */
	private function stop(): never {
		exit;
	}
}
