<?php
/**
 * React admin page.
 *
 * @package GoodForge\Foundation
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Admin;

use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Container\Hookable;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Plugin\PluginContext;

/**
 * A submenu page that mounts the plugin's React app (ADR 0008).
 *
 * The page renders one mount element whose `data-config` attribute carries the app's
 * boot data, so no global JavaScript variables are needed. Assets load only on this page.
 */
abstract class AdminPage implements Hookable {

	/**
	 * Hook suffix returned by add_submenu_page(), also the screen id.
	 *
	 * @var string
	 */
	private string $hook_suffix = '';

	/**
	 * Creates the page.
	 *
	 * @param PluginContext $context Plugin context.
	 * @param AssetLoader   $assets  Asset loader.
	 * @param Notices       $notices Notices service.
	 */
	public function __construct(
		protected readonly PluginContext $context,
		private readonly AssetLoader $assets,
		private readonly Notices $notices,
	) {
	}

	/**
	 * Parent menu slug, for example `woocommerce`. GoodForge never adds a top-level menu.
	 *
	 * @return string
	 */
	abstract protected function parent_slug(): string;

	/**
	 * Translated page title (browser title).
	 *
	 * @return string
	 */
	abstract protected function page_title(): string;

	/**
	 * Translated menu label.
	 *
	 * @return string
	 */
	abstract protected function menu_title(): string;

	/**
	 * Capability required to see the page.
	 *
	 * @return string
	 */
	abstract protected function capability(): string;

	/**
	 * Menu slug, for example `goodforge-cose`.
	 *
	 * @return non-falsy-string
	 */
	protected function menu_slug(): string {
		return 'goodforge-' . $this->context->short_code;
	}

	/**
	 * Build entry to enqueue.
	 *
	 * @return string
	 */
	protected function entry(): string {
		return 'admin';
	}

	/**
	 * Boot data for the React app. Must be JSON-serializable and contain no secrets.
	 *
	 * @return array<string, mixed>
	 */
	protected function config(): array {
		return [];
	}

	/**
	 * {@inheritDoc}
	 */
	public function register_hooks(): void {
		add_action( 'admin_menu', [ $this, 'add_page' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_assets' ] );
	}

	/**
	 * Registers the submenu page.
	 *
	 * @return void
	 */
	public function add_page(): void {
		$hook_suffix = add_submenu_page(
			$this->parent_slug(),
			$this->page_title(),
			$this->menu_title(),
			$this->capability(),
			$this->menu_slug(),
			[ $this, 'render' ]
		);

		if ( false === $hook_suffix ) {
			return;
		}

		$this->hook_suffix = $hook_suffix;
		$this->notices->add_screen( $hook_suffix );
	}

	/**
	 * Enqueues the app on this page only.
	 *
	 * @param string $hook_suffix Current admin page hook suffix.
	 * @return void
	 */
	public function enqueue_assets( string $hook_suffix ): void {
		if ( '' === $this->hook_suffix || $hook_suffix !== $this->hook_suffix ) {
			return;
		}

		$this->assets->enqueue( $this->entry() );
	}

	/**
	 * Prints the mount element.
	 *
	 * @return void
	 */
	public function render(): void {
		printf(
			'<div class="wrap"><div id="%1$s" class="goodforge-admin" data-config="%2$s"></div></div>',
			esc_attr( $this->mount_id() ),
			esc_attr( (string) wp_json_encode( $this->config() ) )
		);
	}

	/**
	 * Id of the mount element, for example `goodforge-cose-admin-root`.
	 *
	 * @return string
	 */
	public function mount_id(): string {
		return $this->context->handle( $this->entry() . '-root' );
	}

	/**
	 * Screen id of the page, or an empty string before `admin_menu`.
	 *
	 * @return string
	 */
	public function screen_id(): string {
		return $this->hook_suffix;
	}
}
