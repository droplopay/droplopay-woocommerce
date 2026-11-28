<?php
/**
 * Plugin Name: Droplo Pay for WooCommerce
 * Description: Accept bKash, Nagad, Rocket, bank and other payments through your Droplo Pay panel.
 * Version: 1.0.0
 * Author: Droplo Pay
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * WC requires at least: 6.0
 * License: GPLv2 or later
 */

if (!defined('ABSPATH')) exit;

// HPOS (নতুন অর্ডার টেবিল) সাপোর্ট
add_action('before_woocommerce_init', function () {
    if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
    }
});

add_filter('woocommerce_payment_gateways', function ($gateways) {
    $gateways[] = 'WC_Gateway_DroploPay';
    return $gateways;
});

add_filter('plugin_action_links_' . plugin_basename(__FILE__), function ($links) {
    array_unshift($links, '<a href="' . esc_url(admin_url('admin.php?page=wc-settings&tab=checkout&section=droplopay')) . '">Settings</a>');
    return $links;
});

add_action('plugins_loaded', function () {
    if (!class_exists('WC_Payment_Gateway')) return;

    class WC_Gateway_DroploPay extends WC_Payment_Gateway
    {
        public function __construct()
        {
            $this->id                 = 'droplopay';
            $this->method_title       = 'Droplo Pay';
            $this->method_description = 'Customers pay with bKash, Nagad, Rocket, bank transfer and more on your Droplo Pay checkout page.';
            $this->has_fields         = false;
            $this->supports           = ['products'];

            $this->init_form_fields();
            $this->init_settings();

            $this->title       = $this->get_option('title');
            $this->description = $this->get_option('description');
            $this->enabled     = $this->get_option('enabled');

            add_action('woocommerce_update_options_payment_gateways_' . $this->id, [$this, 'process_admin_options']);
            add_action('woocommerce_api_droplopay', [$this, 'handle_callback']);
        }

        public function init_form_fields()
        {
            $this->form_fields = [
                'enabled' => ['title' => 'Enable/Disable', 'type' => 'checkbox', 'label' => 'Enable Droplo Pay', 'default' => 'no'],
                'title' => ['title' => 'Title', 'type' => 'text', 'default' => 'bKash / Nagad / Rocket', 'description' => 'Shown to customers at checkout.'],
                'description' => ['title' => 'Description', 'type' => 'textarea', 'default' => 'Pay securely with bKash, Nagad, Rocket or bank transfer.'],
                'base_url' => ['title' => 'Panel URL', 'type' => 'text', 'placeholder' => 'https://yourname.droplo.online', 'description' => 'Your Droplo Pay panel address, without /api.'],
                'api_key' => ['title' => 'API Key', 'type' => 'password', 'description' => 'Create one in your panel: Developers → API Keys (needs payment:checkout and payment:verify).'],
                'exchange_rate' => ['title' => 'Exchange rate to BDT', 'type' => 'text', 'default' => '1', 'description' => 'Only if your store currency is not BDT. Example: 1 USD = 120 BDT → enter 120.'],
                'paid_status' => ['title' => 'Order status after payment', 'type' => 'select', 'default' => 'processing', 'options' => ['processing' => 'Processing', 'completed' => 'Completed']],
                'debug' => ['title' => 'Debug log', 'type' => 'checkbox', 'label' => 'Log API requests (WooCommerce → Status → Logs)', 'default' => 'no'],
            ];
        }

        private function log($msg)
        {
            if ($this->get_option('debug') === 'yes') wc_get_logger()->info($msg, ['source' => 'droplopay']);
        }

        /** API কল: [ডাটা অথবা null, এরর মেসেজ] */
        private function api($endpoint, array $body)
        {
            $url = rtrim($this->get_option('base_url'), '/') . '/api/' . $endpoint;
            $res = wp_remote_post($url, [
                'timeout' => 30,
                'headers' => ['Content-Type' => 'application/json', 'Accept' => 'application/json', 'DROPLOPAY-API-KEY' => $this->get_option('api_key')],
                'body'    => wp_json_encode($body),
            ]);
            if (is_wp_error($res)) return [null, $res->get_error_message()];
            $data = json_decode(wp_remote_retrieve_body($res), true);
            $this->log($endpoint . ' → HTTP ' . wp_remote_retrieve_response_code($res) . ' ' . wp_remote_retrieve_body($res));
            if (!is_array($data)) return [null, 'Invalid response from payment server.'];
            return [$data, null];
        }

        private function rate()
        {
            $r = (float)$this->get_option('exchange_rate', '1');
            return $r > 0 ? $r : 1;
        }

        public function process_payment($order_id)
        {
            $order = wc_get_order($order_id);
            $amount = round((float)$order->get_total() * ($order->get_currency() === 'BDT' ? 1 : $this->rate()), 2);
            $back = add_query_arg('order_id', $order_id, WC()->api_request_url('droplopay'));

            [$data, $err] = $this->api('checkout-v2', [
                'full_name'    => trim($order->get_billing_first_name() . ' ' . $order->get_billing_last_name()) ?: 'Customer',
                'email'        => $order->get_billing_email(),
                'amount'       => (string)$amount,
                'metadata'     => ['order_id' => (string)$order_id, 'order_key' => $order->get_order_key()],
                'redirect_url' => $back,
                'return_type'  => 'GET',
                'cancel_url'   => $order->get_cancel_order_url_raw(),
                'webhook_url'  => add_query_arg('webhook', '1', $back),
            ]);

            if ($err || empty($data['payment_url'])) {
                wc_add_notice('Payment could not be started: ' . esc_html($err ?: ($data['message'] ?? 'Unknown error')), 'error');
                return ['result' => 'failure'];
            }
            $order->update_status('pending', 'Customer sent to Droplo Pay.');
            return ['result' => 'success', 'redirect' => $data['payment_url']];
        }

        /** কাস্টমার ফেরত এলে বা webhook এলে: সবসময় API দিয়ে আবার যাচাই করি */
        public function handle_callback()
        {
            $isWebhook = isset($_GET['webhook']);
            $invoiceId = sanitize_text_field(wp_unslash($_GET['invoice_id'] ?? ''));
            if ($isWebhook) {
                $payload = json_decode(file_get_contents('php://input'), true);
                $invoiceId = sanitize_text_field($payload['invoice_id'] ?? $invoiceId);
            }
            $order = wc_get_order(absint($_GET['order_id'] ?? 0));

            if (!$order || $invoiceId === '') {
                if ($isWebhook) { status_header(400); exit('Bad request'); }
                wp_safe_redirect(wc_get_checkout_url());
                exit;
            }

            [$data, $err] = $this->api('verify-payment', ['invoice_id' => $invoiceId]);
            $meta = (array)($data['metadata'] ?? []);
            $ok = !$err && (string)($meta['order_id'] ?? '') === (string)$order->get_id()
                && hash_equals($order->get_order_key(), (string)($meta['order_key'] ?? ''));

            if ($ok && !$order->is_paid()) {
                $expected = round((float)$order->get_total() * ($order->get_currency() === 'BDT' ? 1 : $this->rate()), 2);
                $paid = (float)($data['amount'] ?? 0);
                $status = strtoupper((string)($data['status'] ?? ''));
                $note = sprintf('Droplo Pay: %s via %s, TrxID %s, invoice %s.', $paid, $data['payment_method'] ?? '-', $data['transaction_id'] ?? '-', $invoiceId);

                if ($status === 'COMPLETED' && $paid + 0.01 >= $expected) {
                    $order->payment_complete(sanitize_text_field($data['transaction_id'] ?? $invoiceId));
                    if ($this->get_option('paid_status') === 'completed') $order->update_status('completed');
                    $order->add_order_note($note);
                } elseif ($status === 'COMPLETED') {
                    $order->update_status('on-hold', 'Paid amount is less than the order total. ' . $note);
                } elseif ($status === 'PENDING') {
                    $order->update_status('on-hold', 'Payment is pending review. ' . $note);
                }
            }

            if ($isWebhook) { status_header($ok ? 200 : 400); exit($ok ? 'OK' : 'Invalid'); }
            if ($ok && ($order->is_paid() || $order->has_status('on-hold'))) {
                WC()->cart && WC()->cart->empty_cart();
                wp_safe_redirect($this->get_return_url($order));
            } else {
                wc_add_notice('Payment was not completed. Please try again.', 'error');
                wp_safe_redirect(wc_get_checkout_url());
            }
            exit;
        }
    }
});
