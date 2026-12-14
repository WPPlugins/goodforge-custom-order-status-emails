<?php
/**
 * Asset loader for @wordpress/scripts builds.
 *
 * @package GoodForge\Foundation
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Admin;

use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Plugin\PluginContext;

/**
 * Enqueues a build entry using the `build/<entry>.asset.php` file that @wordpress/scripts generates (ADR 0008).
 */
final class AssetLoader {

	/**
	 * Creates the loader.
	 *
	 * @param PluginContext $context Plugin context.
	 */
	public function __construct( private readonly PluginContext $context ) {
	}

	/**
	 * Enqueues the script, its translations and its stylesheet if one was built.
	 *
	 * @param string $entry Build entry name, for example `admin`.
	 * @return string|null The script handle, or null when the build is missing.
	 */
	public function enqueue( string $entry ): ?string {
		$asset = $this->asset( $entry );
		if ( null === $asset ) {
			wp_trigger_error(
				__METHOD__,
				sprintf( 'The "%s" build is missing in %s. Run "npm run build".', $entry, $this->context->slug ),
				E_USER_WARNING
			);
			return null;
		}

		$handle = $this->context->handle( $entry );

		wp_enqueue_script(
			$handle,
			$this->context->url( "build/{$entry}.js" ),
			$asset['dependencies'],
			$asset['version'],
			[ 'in_footer' => true ]
		);
		wp_set_script_translations( $handle, $this->context->slug );

		if ( is_readable( $this->context->path( "build/{$entry}.css" ) ) ) {
			wp_enqueue_style( $handle, $this->context->url( "build/{$entry}.css" ), [ 'wp-components' ], $asset['version'] );
			wp_style_add_data( $handle, 'rtl', 'replace' );
		}

		return $handle;
	}

	/**
	 * Reads the asset file of an entry.
	 *
	 * @param string $entry Build entry name.
	 * @return array{dependencies: list<non-empty-string>, version: string}|null
	 */
	private function asset( string $entry ): ?array {
		$file = $this->context->path( "build/{$entry}.asset.php" );
		if ( ! is_readable( $file ) ) {
			return null;
		}

		$asset = require $file;
		if ( ! is_array( $asset ) ) {
			return null;
		}

		$dependencies = isset( $asset['dependencies'] ) && is_array( $asset['dependencies'] )
			? array_values( array_filter( $asset['dependencies'], static fn ( mixed $dependency ): bool => is_string( $dependency ) && '' !== $dependency ) )
			: [];
		$version      = isset( $asset['version'] ) && is_string( $asset['version'] ) ? $asset['version'] : $this->context->version;

		return [
			'dependencies' => $dependencies,
			'version'      => $version,
		];
	}
}
