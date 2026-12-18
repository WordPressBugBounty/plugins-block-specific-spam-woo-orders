<?php
/**
 * Plugin Name: Block Specific Spam Woo Orders
 * Description: Block spam orders by billing email address, domain or first name in classic WooCommerce checkout and the Checkout block.
 * Author: guwii
 * Author URI: https://guwii.com
 * Version: 0.81
 * Requires at least: 5.2
 * Requires PHP: 7.0
 * Requires Plugins: woocommerce
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: block-specific-spam-woo-orders
 * WC requires at least: 4.3
 * WC tested up to: 11.4.1
 *
 * @package BlockSpecificSpamWooOrders
 */

use Automattic\WooCommerce\StoreApi\Exceptions\RouteException;
use Automattic\WooCommerce\Utilities\FeaturesUtil;

defined( 'ABSPATH' ) || exit;

add_action( 'woocommerce_after_checkout_validation', 'bssorders_validate_classic_checkout', 10, 2 );
add_action( 'before_woocommerce_init', 'bssorders_init_woocommerce' );

/**
 * Let WooCommerce load the integration regardless of plugin location or network activation.
 */
function bssorders_init_woocommerce() {
	if ( class_exists( FeaturesUtil::class ) ) {
		FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
	}

	// Check the customer before draft creation where possible. Older Store APIs expose the order instead.
	$hook = version_compare( WC_VERSION, '8.2', '>=' )
		? 'woocommerce_store_api_checkout_update_customer_from_request'
		: 'woocommerce_store_api_checkout_update_order_from_request';

	add_action( $hook, 'bssorders_validate_store_api_checkout', 10, 2 );
}

/**
 * Accept a hostname with an optional leading @. Ignore malformed filter entries.
 *
 * @param mixed $domain Domain supplied by a filter or the built-in list.
 * @return string
 */
function bssorders_normalize_domain( $domain ) {
	if ( ! is_string( $domain ) ) {
		return '';
	}

	$domain = strtolower( trim( $domain ) );
	if ( 0 === strpos( $domain, '@' ) ) {
		$domain = substr( $domain, 1 );
	}

	if ( ! preg_match( '/\.(?:[a-z]{2,63}|xn--[a-z0-9-]+)\z/', $domain ) || ! filter_var( $domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME ) ) {
		return '';
	}

	return $domain;
}

/**
 * Match the whole email domain or one of its subdomains.
 *
 * @param string $billing_email        Customer's billing email.
 * @param string $blocked_email_domain Domain to block.
 * @return bool
 */
function bssorders_is_blocked_email_domain( $billing_email, $blocked_email_domain ) {
	$domain = bssorders_normalize_domain( $blocked_email_domain );
	$at     = strrpos( $billing_email, '@' );
	if ( '' === $domain || false === $at ) {
		return false;
	}

	$email_domain = strtolower( substr( $billing_email, $at + 1 ) );
	$suffix       = '.' . $domain;

	return $email_domain === $domain || substr( $email_domain, -strlen( $suffix ) ) === $suffix;
}

/**
 * Check billing domains first, then any individual addresses supplied by the shop.
 *
 * @param string $email Billing email.
 * @return bool
 */
function bssorders_is_blocked_email( $email ) {
	/** Filter the additional email domains to block, including their subdomains. */
	$extra_domains = apply_filters( 'BSSO_extra_domains', array() );
	$domains       = array( 'abbuzz.com', 'fakemail.com' );

	if ( is_array( $extra_domains ) && $extra_domains ) {
		$domains = array_merge( $domains, $extra_domains );
	}

	foreach ( $domains as $domain ) {
		if ( bssorders_is_blocked_email_domain( $email, $domain ) ) {
			return true;
		}
	}

	/** Filter the individual billing addresses to block. Keep plus tags and dots literal. */
	$emails = apply_filters( 'BSSO_extra_emails', array() );
	if ( is_array( $emails ) ) {
		foreach ( $emails as $blocked ) {
			if ( is_string( $blocked ) && 0 === strcasecmp( $email, trim( $blocked ) ) ) {
				return true;
			}
		}
	}

	return false;
}

/**
 * Apply the same rules to both WooCommerce checkout flows.
 *
 * @param array $fields Billing fields in classic checkout format.
 * @return bool
 */
function bssorders_is_a_spam_order( $fields ) {
	$email = isset( $fields['billing_email'] ) && is_string( $fields['billing_email'] ) ? sanitize_email( $fields['billing_email'] ) : '';
	if ( '' !== $email && bssorders_is_blocked_email( $email ) ) {
		return true;
	}

	$name = isset( $fields['billing_first_name'] ) && is_string( $fields['billing_first_name'] ) ? sanitize_text_field( $fields['billing_first_name'] ) : '';
	if ( '' === $name ) {
		return false;
	}

	if ( false !== stripos( $name, 'aaaaa' ) || false !== stripos( $name, 'bbbbb' ) ) {
		return true;
	}

	/** Filter the additional text to match anywhere in a billing first name. */
	$names = apply_filters( 'BSSO_extra_names', array() );
	if ( ! is_array( $names ) || ! $names ) {
		return false;
	}

	$multibyte = function_exists( 'mb_stripos' );
	foreach ( $names as $pattern ) {
		$pattern = is_string( $pattern ) ? sanitize_text_field( $pattern ) : '';
		if ( '' === $pattern ) {
			continue;
		}

		$position = $multibyte ? mb_stripos( $name, $pattern, 0, 'UTF-8' ) : stripos( $name, $pattern );
		if ( false !== $position ) {
			return true;
		}
	}

	return false;
}

/**
 * Give shoppers a way to resolve a false positive without disclosing the matching rule.
 *
 * @return string
 */
function bssorders_checkout_message() {
	return __( 'Please check your billing details or contact the store for help placing your order.', 'block-specific-spam-woo-orders' );
}

/**
 * Validate classic checkout before WooCommerce creates a customer or order.
 *
 * @param array    $fields Checkout data.
 * @param WP_Error $errors Checkout validation errors.
 */
function bssorders_validate_classic_checkout( $fields, $errors ) {
	if ( bssorders_is_a_spam_order( $fields ) ) {
		$errors->add( 'bssorders_blocked_checkout', esc_html( bssorders_checkout_message() ) );
	}
}

/**
 * Validate a Store API submission using the billing data WooCommerce has resolved.
 *
 * @param WC_Customer|WC_Order $customer_or_order Customer or draft order containing the billing details.
 * @param WP_REST_Request      $request           Checkout request.
 * @throws RouteException When the checkout matches a blocked domain or name.
 */
function bssorders_validate_store_api_checkout( $customer_or_order, $request ) {
	// Allow draft updates while the shopper is still editing the form.
	if ( 'POST' !== $request->get_method() ) {
		return;
	}

	$fields = array(
		'billing_email'      => $customer_or_order->get_billing_email( 'edit' ),
		'billing_first_name' => $customer_or_order->get_billing_first_name( 'edit' ),
	);

	if ( bssorders_is_a_spam_order( $fields ) ) {
		throw new RouteException( 'bssorders_blocked_checkout', esc_html( bssorders_checkout_message() ), 400 );
	}
}
