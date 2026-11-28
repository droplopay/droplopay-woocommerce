<?php
/**
 * Plugin Name:          DroploPay for WooCommerce
 * Plugin URI:           https://github.com/droplopay/droplopay-woocommerce
 * Description:          Accept bKash, Nagad, Rocket, Upay, bank transfer and more through your DroploPay panel, with automatic SMS verification.
 * Version:              1.1.0
 * Author:               DroploPay
 * Author URI:           https://droplopay.com
 * License:              GPLv2 or later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          droplopay-for-woocommerce
 * Requires at least:    5.8
 * Requires PHP:         7.4
 * Requires Plugins:     woocommerce
 * WC requires at least: 6.0
 * WC tested up to:      11.2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'DROPLOPAY_WC_VERSION', '1.1.0' );
define( 'DROPLOPAY_WC_FILE', __FILE__ );

// HPOS (নতুন অর্ডার টেবিল) আর Block Checkout সাপোর্ট
add_action( 'before_woocommerce_init', function () {
	if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
	}
} );

add_filter( 'woocommerce_payment_gateways', function ( $gateways ) {
	$gateways[] = 'DroploPay_WC_Gateway';
	return $gateways;
} );

add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), function ( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=wc-settings&tab=checkout&section=droplopay' ) ) . '">' . esc_html__( 'Settings', 'droplopay-for-woocommerce' ) . '</a>' );
	return $links;
} );

// নতুন Block Checkout-এ পেমেন্ট অপশন দেখানো
add_action( 'woocommerce_blocks_payment_method_type_registration', function ( $registry ) {
	if ( ! class_exists( \Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType::class ) ) {
		return;
	}
	require_once __DIR__ . '/includes/class-droplopay-wc-blocks.php';
	$registry->register( new DroploPay_WC_Blocks() );
} );

add_action( 'plugins_loaded', function () {
	if ( ! class_exists( 'WC_Payment_Gateway' ) ) {
		return;
	}
	require_once __DIR__ . '/includes/class-droplopay-wc-gateway.php';
} );
