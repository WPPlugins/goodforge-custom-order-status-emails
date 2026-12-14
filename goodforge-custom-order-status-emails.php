<?php
/**
 * Plugin Name:          GoodForge Custom Order Status and Emails for WooCommerce
 * Plugin URI:           https://plugins.aj-ua.com/custom-order-status-emails/
 * Description:          Create custom WooCommerce order statuses with colors, customer emails and automatic transitions. HPOS-ready, no code, no nags.
 * Version:              1.0.2
 * Requires at least:    7.0
 * Requires PHP:         8.1
 * Requires Plugins:     woocommerce
 * Author:               GoodForge
 * Author URI:           https://plugins.aj-ua.com/
 * License:              GPL-2.0-or-later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          goodforge-custom-order-status-emails
 * WC requires at least: 10.0
 * WC tested up to:      11.3
 *
 * @package GoodForge\CustomOrderStatusEmails
 */

declare(strict_types=1);

/*
 * This file must parse on old PHP versions so it can explain the problem instead of
 * crashing the site: no syntax newer than PHP 7.0 here (ADR 0001).
 */

defined( 'ABSPATH' ) || exit;

define( 'GOODFORGE_COSE_FILE', __FILE__ );
define( 'GOODFORGE_COSE_VERSION', '1.0.2' );

if ( version_compare( PHP_VERSION, '8.1', '<' ) ) {
	/**
	 * Explains that the PHP version is too old. The plugin stays active but does nothing.
	 *
	 * @return void
	 */
	function goodforge_cose_php_notice() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html(
				sprintf(
					/* translators: 1: Required PHP version, 2: Installed PHP version. */
					__( 'GoodForge Custom Order Status and Emails for WooCommerce is not running: it requires PHP %1$s or later, and this site runs PHP %2$s.', 'goodforge-custom-order-status-emails' ),
					'8.1',
					PHP_VERSION
				)
			)
		);
	}

	add_action( 'admin_notices', 'goodforge_cose_php_notice' );
	return;
}

if ( ! is_readable( __DIR__ . '/vendor-prefixed/autoload.php' ) || ! is_readable( __DIR__ . '/vendor/autoload.php' ) ) {
	/**
	 * Explains that the plugin's dependencies are missing (a source checkout without `composer install`).
	 *
	 * @return void
	 */
	function goodforge_cose_build_notice() {
		if ( current_user_can( 'activate_plugins' ) ) {
			printf(
				'<div class="notice notice-error"><p>%s</p></div>',
				esc_html__( 'GoodForge Custom Order Status and Emails for WooCommerce is not running: its dependencies are missing. Run "composer install" in the plugin folder.', 'goodforge-custom-order-status-emails' )
			);
		}
	}

	add_action( 'admin_notices', 'goodforge_cose_build_notice' );
	return;
}

require_once __DIR__ . '/vendor-prefixed/autoload.php';
require_once __DIR__ . '/vendor/autoload.php';

\GoodForge\CustomOrderStatusEmails\Bootstrap::run( GOODFORGE_COSE_FILE, GOODFORGE_COSE_VERSION );
