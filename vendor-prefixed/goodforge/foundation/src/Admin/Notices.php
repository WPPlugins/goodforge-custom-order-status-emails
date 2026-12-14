<?php
/**
 * Admin notices on the plugin's own screens.
 *
 * @package GoodForge\Foundation
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Admin;

use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Container\Hookable;
use InvalidArgumentException;

/**
 * Queues notices and renders them only on screens the plugin registered (ADR 0008).
 * GoodForge plugins never show notices on the dashboard or on other plugins' screens.
 */
final class Notices implements Hookable {

	private const TYPES = [ 'info', 'success', 'warning', 'error' ];

	/**
	 * Screen ids that belong to the plugin.
	 *
	 * @var list<string>
	 */
	private array $screens = [];

	/**
	 * Queued notices.
	 *
	 * @var list<array{message: string, type: string, dismissible: bool}>
	 */
	private array $queue = [];

	/**
	 * {@inheritDoc}
	 */
	public function register_hooks(): void {
		add_action( 'admin_notices', [ $this, 'render' ] );
	}

	/**
	 * Marks a screen as one of the plugin's own.
	 *
	 * @param string $screen_id Screen id (for submenu pages, the hook suffix).
	 * @return void
	 */
	public function add_screen( string $screen_id ): void {
		if ( ! in_array( $screen_id, $this->screens, true ) ) {
			$this->screens[] = $screen_id;
		}
	}

	/**
	 * Queues a notice for the current request.
	 *
	 * @param string $message     Message. Limited HTML is allowed (wp_kses_post).
	 * @param string $type        One of info, success, warning, error.
	 * @param bool   $dismissible Whether the notice can be closed.
	 * @return void
	 *
	 * @throws InvalidArgumentException When the type is unknown.
	 */
	public function add( string $message, string $type = 'info', bool $dismissible = true ): void {
		if ( ! in_array( $type, self::TYPES, true ) ) {
			throw new InvalidArgumentException( 'Unknown notice type.' );
		}

		$this->queue[] = [
			'message'     => $message,
			'type'        => $type,
			'dismissible' => $dismissible,
		];
	}

	/**
	 * Whether the current admin screen belongs to the plugin.
	 *
	 * @return bool
	 */
	public function is_own_screen(): bool {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		return null !== $screen && in_array( $screen->id, $this->screens, true );
	}

	/**
	 * Prints the queued notices on the plugin's own screens.
	 *
	 * @return void
	 */
	public function render(): void {
		if ( [] === $this->queue || ! $this->is_own_screen() ) {
			return;
		}

		foreach ( $this->queue as $notice ) {
			$classes = 'notice notice-' . $notice['type'] . ( $notice['dismissible'] ? ' is-dismissible' : '' );
			printf( '<div class="%1$s"><p>%2$s</p></div>', esc_attr( $classes ), wp_kses_post( $notice['message'] ) );
		}
	}
}
