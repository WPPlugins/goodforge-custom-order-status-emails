<?php
/**
 * Status timeline meta box.
 *
 * @package GoodForge\CustomOrderStatusEmails
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Internal\Timeline;

use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Container\Conditional;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Container\Hookable;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\WooCommerce\OrderScreens;
use WC_DateTime;
use WC_Order;
use WP_Post;

/**
 * Shows the recorded status changes, newest first, in a side meta box on the order edit
 * screen (HPOS and legacy). Status names use WooCommerce's badge markup, so BadgeStyles
 * colors them.
 */
final class TimelineMetaBox implements Hookable, Conditional {

	/**
	 * Meta box id.
	 */
	public const ID = 'goodforge-cose-status-timeline';

	/**
	 * WooCommerce's admin stylesheet handle.
	 */
	private const STYLE_HANDLE = 'woocommerce_admin_styles';

	/**
	 * Layout of the timeline list.
	 */
	private const CSS = '.goodforge-cose-timeline{margin:0;padding:0;list-style:none}'
		. '.goodforge-cose-timeline__entry{margin:0;padding:8px 0;border-bottom:1px solid #f0f0f1}'
		. '.goodforge-cose-timeline__entry:last-child{border-bottom:0}'
		. '.goodforge-cose-timeline__change{display:flex;flex-wrap:wrap;align-items:center;gap:4px;margin:0 0 4px}'
		. '.goodforge-cose-timeline__meta{margin:0;color:#646970}';

	/**
	 * Creates the service.
	 *
	 * @param StatusHistory $history Recorded status changes.
	 * @param OrderScreens  $screens Order screen ids.
	 */
	public function __construct(
		private readonly StatusHistory $history,
		private readonly OrderScreens $screens,
	) {
	}

	/**
	 * {@inheritDoc}
	 */
	public static function is_needed(): bool {
		return is_admin();
	}

	/**
	 * {@inheritDoc}
	 */
	public function register_hooks(): void {
		add_action( 'add_meta_boxes', [ $this, 'add' ] );
		// After WooCommerce registers its stylesheet (priority 10).
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue' ], 20 );
	}

	/**
	 * Adds the meta box to the order edit screen.
	 *
	 * @param string $screen_id Screen id (WordPress passes the post type on legacy screens).
	 * @return void
	 */
	public function add( string $screen_id ): void {
		$edit_screen = $this->screens->edit_screen_id();
		if ( $screen_id !== $edit_screen ) {
			return;
		}

		add_meta_box(
			self::ID,
			__( 'Status timeline', 'goodforge-custom-order-status-emails' ),
			[ $this, 'render' ],
			$edit_screen,
			'side'
		);
	}

	/**
	 * Adds the timeline layout on the order screens.
	 *
	 * @return void
	 */
	public function enqueue(): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( null === $screen || $screen->id !== $this->screens->edit_screen_id() ) {
			return;
		}

		wp_add_inline_style( self::STYLE_HANDLE, self::CSS );
	}

	/**
	 * Prints the meta box.
	 *
	 * @param mixed $order_or_post The order (HPOS) or its post (legacy).
	 * @return void
	 */
	public function render( mixed $order_or_post ): void {
		$order = $order_or_post instanceof WP_Post ? wc_get_order( $order_or_post->ID ) : $order_or_post;
		$items = $order instanceof WC_Order ? array_reverse( $this->history->entries( $order ) ) : [];

		if ( [] === $items ) {
			printf(
				'<p class="goodforge-cose-timeline__empty">%s</p>',
				esc_html__( 'No status changes recorded yet. Changes are recorded from the moment the plugin is active.', 'goodforge-custom-order-status-emails' )
			);

			return;
		}

		echo '<ol class="goodforge-cose-timeline">';
		foreach ( $items as $entry ) {
			$this->render_entry( $entry );
		}
		echo '</ol>';
	}

	/**
	 * Prints one change.
	 *
	 * @param array{from: string, to: string, time: int, user_id: int, source: string|null} $entry Change.
	 * @return void
	 */
	private function render_entry( array $entry ): void {
		$from = wc_get_order_status_name( $entry['from'] );
		$to   = wc_get_order_status_name( $entry['to'] );
		$date = new WC_DateTime( '@' . $entry['time'] );
		$date->setTimezone( wp_timezone() );

		echo '<li class="goodforge-cose-timeline__entry">';

		// The badges and arrow are visual; screen readers get the sentence instead.
		printf(
			'<p class="goodforge-cose-timeline__change"><span aria-hidden="true">%1$s <span class="goodforge-cose-timeline__arrow">&rarr;</span> %2$s</span><span class="screen-reader-text">%3$s</span></p>',
			$this->badge( $entry['from'], $from ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in badge().
			$this->badge( $entry['to'], $to ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in badge().
			esc_html(
				sprintf(
					/* translators: 1: previous order status, 2: new order status. */
					__( 'Changed from %1$s to %2$s', 'goodforge-custom-order-status-emails' ),
					$from,
					$to
				)
			)
		);

		printf(
			'<p class="goodforge-cose-timeline__meta">%1$s<br><time datetime="%2$s">%3$s</time></p>',
			esc_html( $this->author( $entry ) ),
			esc_attr( $date->format( DATE_ATOM ) ),
			esc_html(
				sprintf(
					/* translators: 1: date, 2: time. */
					__( '%1$s at %2$s', 'goodforge-custom-order-status-emails' ),
					wc_format_datetime( $date, wc_date_format() ),
					wc_format_datetime( $date, wc_time_format() )
				)
			)
		);

		echo '</li>';
	}

	/**
	 * WooCommerce's status badge markup, escaped.
	 *
	 * @param string $slug  Unprefixed status slug.
	 * @param string $label Status label.
	 * @return string
	 */
	private function badge( string $slug, string $label ): string {
		return sprintf(
			'<mark class="order-status status-%1$s"><span>%2$s</span></mark>',
			esc_attr( sanitize_html_class( $slug ) ),
			esc_html( $label )
		);
	}

	/**
	 * Who made the change.
	 *
	 * @param array{from: string, to: string, time: int, user_id: int, source: string|null} $entry Change.
	 * @return string
	 */
	private function author( array $entry ): string {
		$source = null !== $entry['source'] ? ChangeSource::tryFrom( $entry['source'] ) : null;

		if ( ChangeSource::Automatic === $source ) {
			return __( 'Automatic change', 'goodforge-custom-order-status-emails' );
		}

		if ( ChangeSource::Reassigned === $source ) {
			return __( 'Moved when a status was deleted', 'goodforge-custom-order-status-emails' );
		}

		if ( $entry['user_id'] > 0 ) {
			$user = get_userdata( $entry['user_id'] );

			return false !== $user ? $user->display_name : __( 'Deleted user', 'goodforge-custom-order-status-emails' );
		}

		return __( 'System or customer', 'goodforge-custom-order-status-emails' );
	}
}
