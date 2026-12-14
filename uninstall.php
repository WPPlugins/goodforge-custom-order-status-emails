<?php
/**
 * Removes the plugin's data on deletion, unless the "keep data" setting is on (ADR 0011).
 *
 * Deletes every goodforge_cose_* option and transient and cancels the plugin's scheduled
 * actions. Orders are never changed: orders in a custom status keep that status value and
 * get their status back if the plugin is installed again.
 *
 * @package GoodForge\CustomOrderStatusEmails
 */

declare(strict_types=1);

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( ! is_readable( __DIR__ . '/vendor-prefixed/autoload.php' ) || ! is_readable( __DIR__ . '/vendor/autoload.php' ) ) {
	return;
}

require_once __DIR__ . '/vendor-prefixed/autoload.php';
require_once __DIR__ . '/vendor/autoload.php';

$goodforge_cose_settings = get_option( 'goodforge_cose_settings', [] );
$goodforge_cose_keep     = is_array( $goodforge_cose_settings ) && ! empty( $goodforge_cose_settings['keep_data_on_uninstall'] );

$goodforge_cose_context = \GoodForge\CustomOrderStatusEmails\Bootstrap::context( __DIR__ . '/goodforge-custom-order-status-emails.php', '0.0.0' );

// WooCommerce's settings of the status emails (woocommerce_<email id>_settings). Read before the
// Uninstaller deletes goodforge_cose_statuses, which holds the slugs the email ids are built from.
if ( ! $goodforge_cose_keep ) {
	$goodforge_cose_statuses = get_option( 'goodforge_cose_statuses', [] );
	$goodforge_cose_statuses = is_array( $goodforge_cose_statuses ) && isset( $goodforge_cose_statuses['statuses'] ) && is_array( $goodforge_cose_statuses['statuses'] ) ? $goodforge_cose_statuses['statuses'] : [];

	foreach ( $goodforge_cose_statuses as $goodforge_cose_status ) {
		if ( ! is_array( $goodforge_cose_status ) || ! isset( $goodforge_cose_status['slug'] ) || ! is_string( $goodforge_cose_status['slug'] ) || '' === $goodforge_cose_status['slug'] ) {
			continue;
		}

		foreach ( \GoodForge\CustomOrderStatusEmails\Internal\Emails\EmailType::cases() as $goodforge_cose_type ) {
			delete_option( 'woocommerce_' . $goodforge_cose_type->email_id( $goodforge_cose_context, $goodforge_cose_status['slug'] ) . '_settings' );
		}
	}
}

( new \GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Lifecycle\Uninstaller( $goodforge_cose_context ) )->uninstall(
	$goodforge_cose_keep,
	[],
	// Review request answers (foundation ReviewRequest::meta_keys()).
	[ $goodforge_cose_context->prefixed( 'review_request' ), $goodforge_cose_context->prefixed( 'review_request_later' ) ]
);
