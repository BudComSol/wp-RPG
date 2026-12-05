<?php

/**
 * WordPress HTTP transport for the Payments API used by existing RPG invoices.
 */
class Stephino_Rpg_Pro_PayPal {
    protected $_url;
    protected $_token;

    public function __construct() {
        $core = Stephino_Rpg_Config::get()->core();
        if (!$core->getPayPalClientId() || !$core->getPayPalClientSecret()) {
            throw new Exception(__('PayPal not enabled', 'stephino-rpg'));
        }
        $this->_url = $core->getPayPalSandbox()
            ? 'https://api-m.sandbox.paypal.com'
            : 'https://api-m.paypal.com';
        $auth = $this->_request('POST', '/v1/oauth2/token', array(
            'headers' => array(
                'Authorization' => 'Basic ' . base64_encode($core->getPayPalClientId() . ':' . $core->getPayPalClientSecret()),
                'Content-Type' => 'application/x-www-form-urlencoded',
            ),
            'body' => 'grant_type=client_credentials',
        ));
        if (empty($auth['access_token']) || !is_string($auth['access_token'])) {
            throw new Exception(__('PayPal did not return an access token', 'stephino-rpg'));
        }
        $this->_token = $auth['access_token'];
    }

    protected function _request($method, $path, $args = array()) {
        $response = wp_remote_request($this->_url . $path, array_merge(array(
            'method' => $method,
            'timeout' => 30,
            'redirection' => 0,
            'headers' => array('Authorization' => 'Bearer ' . $this->_token, 'Content-Type' => 'application/json'),
        ), $args));
        if (is_wp_error($response)) {
            throw new Exception(__('Could not connect to PayPal', 'stephino-rpg'));
        }
        $code = wp_remote_retrieve_response_code($response);
        $data = json_decode(wp_remote_retrieve_body($response), true);
        if ($code < 200 || $code >= 300 || !is_array($data)) {
            throw new Exception(sprintf(__('PayPal request failed (HTTP %d)', 'stephino-rpg'), $code));
        }
        return $data;
    }

    public function create($invoice, Stephino_Rpg_Config_PremiumPackage $package, $returnUrl) {
        $payment = $this->_request('POST', '/v1/payments/payment', array(
            'body' => wp_json_encode(array(
                'intent' => 'sale',
                'payer' => array('payment_method' => 'paypal'),
                'transactions' => array(array(
                    'amount' => array(
                        'total' => number_format($package->getCostFiat(), 2, '.', ''),
                        'currency' => Stephino_Rpg_Config::get()->core()->getPayPalCurrency(),
                    ),
                    'description' => $package->getName(),
                    'invoice_number' => $invoice,
                )),
                'redirect_urls' => array('return_url' => $returnUrl, 'cancel_url' => $returnUrl),
            )),
        ));
        if (empty($payment['id']) || !is_string($payment['id']) || empty($payment['links']) || !is_array($payment['links'])) {
            throw new Exception(__('Invalid PayPal payment response', 'stephino-rpg'));
        }
        foreach ($payment['links'] as $link) {
            if (isset($link['rel'], $link['href']) && 'approval_url' === $link['rel'] && is_string($link['href'])) {
                $host = wp_parse_url($link['href'], PHP_URL_HOST);
                $expected = Stephino_Rpg_Config::get()->core()->getPayPalSandbox() ? 'www.sandbox.paypal.com' : 'www.paypal.com';
                if ('https' === wp_parse_url($link['href'], PHP_URL_SCHEME) && $expected === $host) {
                    return array('id' => $payment['id'], 'url' => $link['href']);
                }
            }
        }
        throw new Exception(__('PayPal did not return a valid approval link', 'stephino-rpg'));
    }

    public function execute($paymentId, $payerId) {
        if (!is_string($paymentId) || !preg_match('/^PAY[A-Z0-9-]+$/', $paymentId)
            || !is_string($payerId) || !preg_match('/^[A-Z0-9]+$/', $payerId)) {
            throw new Exception(__('Invalid PayPal payment or payer ID', 'stephino-rpg'));
        }
        $path = '/v1/payments/payment/' . rawurlencode($paymentId);
        $payment = $this->_request('GET', $path);
        // A retry after successful capture must still be able to award the unpaid local invoice.
        if (!isset($payment['state']) || 'approved' !== $payment['state']) {
            $this->_request('POST', $path . '/execute', array(
                'body' => wp_json_encode(array('payer_id' => $payerId)),
            ));
            $payment = $this->_request('GET', $path);
        }
        if (!isset($payment['id']) || $paymentId !== $payment['id']) {
            throw new Exception(__('PayPal returned a different payment', 'stephino-rpg'));
        }
        return $payment;
    }
}
