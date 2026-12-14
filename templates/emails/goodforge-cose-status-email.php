<?php
/**
 * Order status email (HTML), sent when an order moves to a custom order status.
 *
 * Override it by copying it to yourtheme/woocommerce/emails/goodforge-cose-status-email.php.
 * When the plugin changes this template, the version below goes up: compare it with your copy.
 *
 * Variables:
 * - WC_Order $order              The order.
 * - string   $email_heading      Email heading.
 * - string   $status_label       Label of the order's new status.
 * - string   $additional_content Additional content from the email settings.
 * - bool     $sent_to_admin      Whether the email goes to the store instead of the customer.
 * - bool     $plain_text         Whether the email is plain text (false here).
 * - WC_Email $email              The email.
 *
 * @package GoodForge\CustomOrderStatusEmails\Templates
 * @version 1.0.0
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

/*
 * @hooked WC_Emails::email_header() Outputs the email header.
 */
do_action( 'woocommerce_email_header', $email_heading, $email ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's hook.
?>

<?php if ( ! $sent_to_admin && '' !== $order->get_billing_first_name() ) : ?>
	<?php /* translators: %s: customer first name. */ ?>
	<p><?php printf( esc_html__( 'Hi %s,', 'goodforge-custom-order-status-emails' ), esc_html( $order->get_billing_first_name() ) ); ?></p>
<?php endif; ?>

<?php if ( $sent_to_admin ) : ?>
	<?php /* translators: 1: order number, 2: customer name, 3: order status label. */ ?>
	<p><?php printf( esc_html__( 'Order #%1$s from %2$s is now %3$s.', 'goodforge-custom-order-status-emails' ), esc_html( $order->get_order_number() ), esc_html( '' !== trim( $order->get_formatted_billing_full_name() ) ? $order->get_formatted_billing_full_name() : $order->get_billing_email() ), esc_html( $status_label ) ); ?></p>
<?php else : ?>
	<?php /* translators: 1: order number, 2: order status label. */ ?>
	<p><?php printf( esc_html__( 'Your order #%1$s is now %2$s.', 'goodforge-custom-order-status-emails' ), esc_html( $order->get_order_number() ), esc_html( $status_label ) ); ?></p>
<?php endif; ?>

<?php
/*
 * @hooked WC_Emails::order_details() Shows the order details table.
 * @hooked WC_Structured_Data::generate_order_data() Generates structured data.
 * @hooked WC_Structured_Data::output_structured_data() Outputs structured data.
 */
do_action( 'woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's hook.

/*
 * @hooked WC_Emails::order_meta() Shows order meta data.
 */
do_action( 'woocommerce_email_order_meta', $order, $sent_to_admin, $plain_text, $email ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's hook.

/*
 * @hooked WC_Emails::customer_details() Shows customer details.
 * @hooked WC_Emails::email_address() Shows the email address.
 */
do_action( 'woocommerce_email_customer_details', $order, $sent_to_admin, $plain_text, $email ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's hook.

// Additional content from the email settings.
if ( $additional_content ) {
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
}

/*
 * @hooked WC_Emails::email_footer() Outputs the email footer.
 */
do_action( 'woocommerce_email_footer', $email ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's hook.
