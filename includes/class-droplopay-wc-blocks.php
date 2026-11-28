<?php
/**
 * DroploPay for the WooCommerce Cart & Checkout blocks.
 *
 * @package DroploPay_For_WooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

final class DroploPay_WC_Blocks extends AbstractPaymentMethodType {

	protected $name = 'droplopay';

	public function initialize() {
		$this->settings = get_option( 'woocommerce_droplopay_settings', array() );
	}

	public function is_active() {
		return isset( $this->settings['enabled'] ) && 'yes' === $this->settings['enabled'];
	}

	public function get_payment_method_script_handles() {
		wp_register_script(
			'droplopay-wc-blocks',
			plugins_url( 'assets/js/blocks.js', DROPLOPAY_WC_FILE ),
			array( 'wc-blocks-registry', 'wc-settings', 'wp-element', 'wp-html-entities' ),
			DROPLOPAY_WC_VERSION,
			true
		);
		return array( 'droplopay-wc-blocks' );
	}

	public function get_payment_method_data() {
		return array(
			'title'       => isset( $this->settings['title'] ) ? $this->settings['title'] : __( 'bKash / Nagad / Rocket', 'droplopay-for-woocommerce' ),
			'description' => isset( $this->settings['description'] ) ? $this->settings['description'] : '',
			'supports'    => array( 'products' ),
		);
	}
}
