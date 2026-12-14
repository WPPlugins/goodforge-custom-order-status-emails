<?php
/**
 * Picks the right status email for WooCommerce's email preview.
 *
 * @package GoodForge\CustomOrderStatusEmails
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Internal\Emails;

use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Container\Hookable;
use WC_Order;

/**
 * Corrects which status email WooCommerce previews.
 *
 * WooCommerce's email preview (Settings > Emails > an email > Email preview) identifies the email
 * by its PHP class name. Every customer status email shares one class (and every admin one
 * another), so WooCommerce always previews the last registered status, whatever email is open.
 *
 * The preview requests come from the open email's settings screen,
 * `admin.php?page=wc-settings&tab=email&section=<email id>`, so the referer names the email.
 * Through `woocommerce_prepare_email_for_preview` this swaps in the status email with that id and
 * moves the preview's dummy order and placeholders over to it. When the referer is missing or
 * names another screen, the preview stays as WooCommerce prepared it.
 */
final class EmailPreviewSelector implements Hookable {

	/**
	 * Registers the preview filter.
	 *
	 * @return void
	 */
	public function register_hooks(): void {
		add_filter( 'woocommerce_prepare_email_for_preview', [ $this, 'select' ] );
	}

	/**
	 * Returns the status email the preview was opened for.
	 *
	 * @param mixed $email The email WooCommerce picked by class name.
	 * @return mixed
	 */
	public function select( mixed $email ): mixed {
		if ( ! $email instanceof StatusEmail || ! function_exists( 'WC' ) ) {
			return $email;
		}

		$section = $this->section_from_referer();
		if ( '' === $section || strtolower( $email->id ) === $section ) {
			return $email;
		}

		foreach ( WC()->mailer()->get_emails() as $candidate ) {
			if ( ! $candidate instanceof StatusEmail || get_class( $candidate ) !== get_class( $email ) || strtolower( $candidate->id ) !== $section ) {
				continue;
			}

			return $this->take_over( $email, $candidate );
		}

		return $email;
	}

	/**
	 * Moves the preview's dummy order and placeholders to the right email.
	 *
	 * @param StatusEmail $from Email WooCommerce prepared.
	 * @param StatusEmail $to   Email of the open settings screen.
	 * @return StatusEmail
	 */
	private function take_over( StatusEmail $from, StatusEmail $to ): StatusEmail {
		if ( $from->object instanceof WC_Order ) {
			$to->set_object( $from->object );
		}

		$to->placeholders = array_merge(
			$from->placeholders,
			[ '{status_label}' => $to->order_status->label ]
		);

		return $to;
	}

	/**
	 * Email id from the referring WooCommerce email settings screen, lowercased.
	 *
	 * @return string Empty when the request didn't come from an email's settings screen.
	 */
	private function section_from_referer(): string {
		$referer = wp_get_raw_referer();
		if ( false === $referer || '' === $referer ) {
			return '';
		}

		$query = wp_parse_url( $referer, PHP_URL_QUERY );
		if ( ! is_string( $query ) || '' === $query ) {
			return '';
		}

		parse_str( $query, $args );

		if ( 'wc-settings' !== ( $args['page'] ?? '' ) || 'email' !== ( $args['tab'] ?? '' ) || ! isset( $args['section'] ) || ! is_string( $args['section'] ) ) {
			return '';
		}

		return sanitize_key( $args['section'] );
	}
}
