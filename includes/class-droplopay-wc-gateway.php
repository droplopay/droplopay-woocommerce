<?php
/**
 * DroploPay payment gateway for WooCommerce.
 *
 * @package DroploPay_For_WooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DroploPay_WC_Gateway extends WC_Payment_Gateway {

	public function __construct() {
		$this->id                 = 'droplopay';
		$this->method_title       = __( 'DroploPay', 'droplopay-for-woocommerce' );
		$this->method_description = __( 'Customers pay with bKash, Nagad, Rocket, bank transfer and more on your DroploPay checkout page.', 'droplopay-for-woocommerce' );
		$this->has_fields         = false;
		$this->supports           = array( 'products' );

		$this->init_form_fields();
		$this->init_settings();

		$this->title       = $this->get_option( 'title' );
		$this->description = $this->get_option( 'description' );
		$this->enabled     = $this->get_option( 'enabled' );

		add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
		add_action( 'woocommerce_api_droplopay', array( $this, 'handle_callback' ) );
	}

	public function init_form_fields() {
		$this->form_fields = array(
			'enabled'       => array(
				'title'   => __( 'Enable/Disable', 'droplopay-for-woocommerce' ),
				'type'    => 'checkbox',
				'label'   => __( 'Enable DroploPay', 'droplopay-for-woocommerce' ),
				'default' => 'no',
			),
			'title'         => array(
				'title'       => __( 'Title', 'droplopay-for-woocommerce' ),
				'type'        => 'text',
				'default'     => __( 'bKash / Nagad / Rocket', 'droplopay-for-woocommerce' ),
				'description' => __( 'Shown to customers at checkout.', 'droplopay-for-woocommerce' ),
			),
			'description'   => array(
				'title'   => __( 'Description', 'droplopay-for-woocommerce' ),
				'type'    => 'textarea',
				'default' => __( 'Pay securely with bKash, Nagad, Rocket or bank transfer.', 'droplopay-for-woocommerce' ),
			),
			'base_url'      => array(
				'title'       => __( 'Panel URL', 'droplopay-for-woocommerce' ),
				'type'        => 'text',
				'placeholder' => 'https://yourname.droplo.online',
				'description' => __( 'Your DroploPay panel address, without /api.', 'droplopay-for-woocommerce' ),
			),
			'api_key'       => array(
				'title'       => __( 'API Key', 'droplopay-for-woocommerce' ),
				'type'        => 'password',
				'description' => __( 'Create one in your panel: API Keys (needs payment:checkout and payment:verify).', 'droplopay-for-woocommerce' ),
			),
			'exchange_rate' => array(
				'title'       => __( 'Exchange rate to BDT', 'droplopay-for-woocommerce' ),
				'type'        => 'text',
				'default'     => '1',
				'description' => __( 'Only if your store currency is not BDT. Example: 1 USD = 120 BDT, enter 120.', 'droplopay-for-woocommerce' ),
			),
			'paid_status'   => array(
				'title'   => __( 'Order status after payment', 'droplopay-for-woocommerce' ),
				'type'    => 'select',
				'default' => 'processing',
				'options' => array(
					'processing' => __( 'Processing', 'droplopay-for-woocommerce' ),
					'completed'  => __( 'Completed', 'droplopay-for-woocommerce' ),
				),
			),
			'debug'         => array(
				'title'   => __( 'Debug log', 'droplopay-for-woocommerce' ),
				'type'    => 'checkbox',
				'label'   => __( 'Log API requests (WooCommerce > Status > Logs)', 'droplopay-for-woocommerce' ),
				'default' => 'no',
			),
		);
	}

	private function log( $msg ) {
		if ( 'yes' === $this->get_option( 'debug' ) ) {
			wc_get_logger()->info( $msg, array( 'source' => 'droplopay' ) );
		}
	}

	/** API call: returns [data|null, error|null] */
	private function api( $endpoint, array $body ) {
		$url = rtrim( (string) $this->get_option( 'base_url' ), '/' ) . '/api/' . $endpoint;
		$res = wp_remote_post(
			$url,
			array(
				'timeout' => 30,
				'headers' => array(
					'Content-Type'      => 'application/json',
					'Accept'            => 'application/json',
					'DROPLOPAY-API-KEY' => $this->get_option( 'api_key' ),
				),
				'body'    => wp_json_encode( $body ),
			)
		);
		if ( is_wp_error( $res ) ) {
			return array( null, $res->get_error_message() );
		}
		$raw  = wp_remote_retrieve_body( $res );
		$data = json_decode( $raw, true );
		$this->log( $endpoint . ' -> HTTP ' . wp_remote_retrieve_response_code( $res ) . ' ' . $raw );
		if ( ! is_array( $data ) ) {
			return array( null, __( 'Invalid response from payment server.', 'droplopay-for-woocommerce' ) );
		}
		return array( $data, null );
	}

	private function rate() {
		$r = (float) $this->get_option( 'exchange_rate', '1' );
		return $r > 0 ? $r : 1;
	}

	private function bdt_amount( $order ) {
		return round( (float) $order->get_total() * ( 'BDT' === $order->get_currency() ? 1 : $this->rate() ), 2 );
	}

	public function process_payment( $order_id ) {
		$order = wc_get_order( $order_id );
		$back  = add_query_arg( 'order_id', $order_id, WC()->api_request_url( 'droplopay' ) );

		list( $data, $err ) = $this->api(
			'checkout-v2',
			array(
				'full_name'    => trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ) ? trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ) : 'Customer',
				'email'        => $order->get_billing_email(),
				'amount'       => (string) $this->bdt_amount( $order ),
				'metadata'     => array(
					'order_id'  => (string) $order_id,
					'order_key' => $order->get_order_key(),
				),
				'redirect_url' => $back,
				'return_type'  => 'GET',
				'cancel_url'   => $order->get_cancel_order_url_raw(),
				'webhook_url'  => add_query_arg( 'webhook', '1', $back ),
			)
		);

		if ( $err || empty( $data['payment_url'] ) ) {
			$msg = $err ? $err : ( isset( $data['message'] ) ? $data['message'] : __( 'Unknown error', 'droplopay-for-woocommerce' ) );
			/* translators: %s: error message */
			wc_add_notice( sprintf( __( 'Payment could not be started: %s', 'droplopay-for-woocommerce' ), esc_html( $msg ) ), 'error' );
			return array( 'result' => 'failure' );
		}
		$order->update_status( 'pending', __( 'Customer sent to DroploPay.', 'droplopay-for-woocommerce' ) );
		return array(
			'result'   => 'success',
			'redirect' => $data['payment_url'],
		);
	}

	/** Customer return or webhook: always verify again with the API. */
	public function handle_callback() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- external payment callback, verified with the API below.
		$is_webhook = isset( $_GET['webhook'] );
		$invoice_id = isset( $_GET['invoice_id'] ) ? sanitize_text_field( wp_unslash( $_GET['invoice_id'] ) ) : '';
		$order      = wc_get_order( isset( $_GET['order_id'] ) ? absint( $_GET['order_id'] ) : 0 );
		// phpcs:enable
		if ( $is_webhook ) {
			$payload = json_decode( (string) file_get_contents( 'php://input' ), true );
			if ( is_array( $payload ) && ! empty( $payload['invoice_id'] ) ) {
				$invoice_id = sanitize_text_field( (string) $payload['invoice_id'] );
			}
		}

		if ( ! $order || '' === $invoice_id ) {
			if ( $is_webhook ) {
				status_header( 400 );
				exit( 'Bad request' );
			}
			wp_safe_redirect( wc_get_checkout_url() );
			exit;
		}

		list( $data, $err ) = $this->api( 'verify-payment', array( 'invoice_id' => $invoice_id ) );
		$meta = isset( $data['metadata'] ) ? (array) $data['metadata'] : array();
		$ok   = ! $err && isset( $meta['order_id'] ) && (string) $meta['order_id'] === (string) $order->get_id()
			&& hash_equals( $order->get_order_key(), isset( $meta['order_key'] ) ? (string) $meta['order_key'] : '' );

		if ( $ok && ! $order->is_paid() ) {
			$expected = $this->bdt_amount( $order );
			$paid     = isset( $data['amount'] ) ? (float) $data['amount'] : 0;
			$status   = isset( $data['status'] ) ? strtoupper( (string) $data['status'] ) : '';
			$trx      = isset( $data['transaction_id'] ) ? sanitize_text_field( (string) $data['transaction_id'] ) : '';
			$method   = isset( $data['payment_method'] ) ? sanitize_text_field( (string) $data['payment_method'] ) : '-';
			/* translators: 1: amount, 2: payment method, 3: transaction ID, 4: invoice ID */
			$note = sprintf( __( 'DroploPay: %1$s via %2$s, TrxID %3$s, invoice %4$s.', 'droplopay-for-woocommerce' ), $paid, $method, $trx ? $trx : '-', $invoice_id );

			if ( 'COMPLETED' === $status && $paid + 0.01 >= $expected ) {
				$order->payment_complete( $trx ? $trx : $invoice_id );
				if ( 'completed' === $this->get_option( 'paid_status' ) ) {
					$order->update_status( 'completed' );
				}
				$order->add_order_note( $note );
			} elseif ( 'COMPLETED' === $status ) {
				$order->update_status( 'on-hold', __( 'Paid amount is less than the order total.', 'droplopay-for-woocommerce' ) . ' ' . $note );
			} elseif ( 'PENDING' === $status ) {
				$order->update_status( 'on-hold', __( 'Payment is pending review.', 'droplopay-for-woocommerce' ) . ' ' . $note );
			}
		}

		if ( $is_webhook ) {
			status_header( $ok ? 200 : 400 );
			exit( $ok ? 'OK' : 'Invalid' );
		}
		if ( $ok && ( $order->is_paid() || $order->has_status( 'on-hold' ) ) ) {
			if ( WC()->cart ) {
				WC()->cart->empty_cart();
			}
			wp_safe_redirect( $this->get_return_url( $order ) );
		} else {
			wc_add_notice( __( 'Payment was not completed. Please try again.', 'droplopay-for-woocommerce' ), 'error' );
			wp_safe_redirect( wc_get_checkout_url() );
		}
		exit;
	}
}
