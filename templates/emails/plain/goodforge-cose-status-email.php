<?php
/**
 * Order status email (plain text), sent when an order moves to a custom order status.
 *
 * Override it by copying it to yourtheme/woocommerce/emails/plain/goodforge-cose-status-email.php.
 * When the plugin changes this template, the version below goes up: compare it with your copy.
 *
 * Variables:
 * - WC_Order $order              The order.
 * - string   $email_heading      Email heading.
 * - string   $status_label       Label of the order's new status.
 * - string   $additional_content Additional content from the email settings.
 * - bool     $sent_to_admin      Whether the email goes to the store instead of the customer.
 * - bool     $plain_text         Whether the email is plain text (true here).
 * - WC_Email $email              The email.
 *
 * @package GoodForge\CustomOrderStatusEmails\Templates
 * @version 1.0.0
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

echo "=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=\n";
echo esc_html( wp_strip_all_tags( $email_heading ) );
echo "\n=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=\n\n";

if ( ! $sent_to_admin && '' !== $order->get_billing_first_name() ) {
	/* translators: %s: customer first name. */
	echo sprintf( esc_html__( 'Hi %s,', 'goodforge-custom-order-status-emails' ), esc_html( $order->get_billing_first_name() ) ) . "\n\n";
}

if ( $sent_to_admin ) {
	/* translators: 1: order number, 2: customer name, 3: order status label. */
	echo sprintf( esc_html__( 'Order #%1$s from %2$s is now %3$s.', 'goodforge-custom-order-status-emails' ), esc_html( $order->get_order_number() ), esc_html( '' !== trim( $order->get_formatted_billing_full_name() ) ? $order->get_formatted_billing_full_name() : $order->get_billing_email() ), esc_html( $status_label ) ) . "\n\n";
} else {
	/* translators: 1: order number, 2: order status label. */
	echo sprintf( esc_html__( 'Your order #%1$s is now %2$s.', 'goodforge-custom-order-status-emails' ), esc_html( $order->get_order_number() ), esc_html( $status_label ) ) . "\n\n";
}

/*
 * @hooked WC_Emails::order_details() Shows the order details table.
 * @hooked WC_Structured_Data::generate_order_data() Generates structured data.
 * @hooked WC_Structured_Data::output_structured_data() Outputs structured data.
 */
do_action( 'woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's hook.

echo "\n----------------------------------------\n\n";

/*
 * @hooked WC_Emails::order_meta() Shows order meta data.
 */
do_action( 'woocommerce_email_order_meta', $order, $sent_to_admin, $plain_text, $email ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's hook.

/*
 * @hooked WC_Emails::customer_details() Shows customer details.
 * @hooked WC_Emails::email_address() Shows the email address.
 */
do_action( 'woocommerce_email_customer_details', $order, $sent_to_admin, $plain_text, $email ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's hook.

echo "\n\n----------------------------------------\n\n";

// Additional content from the email settings.
if ( $additional_content ) {
	echo esc_html( wp_strip_all_tags( wptexturize( $additional_content ) ) );
	echo "\n\n----------------------------------------\n\n";
}

echo wp_kses_post( apply_filters( 'woocommerce_email_footer_text', get_option( 'woocommerce_email_footer_text' ) ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's hook.
