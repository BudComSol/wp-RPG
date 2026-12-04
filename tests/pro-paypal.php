<?php

function __($message, $domain) { return $message; }
function wp_json_encode($value) { return json_encode($value); }
function wp_parse_url($url, $component) { return parse_url($url, $component); }
function is_wp_error($value) { return $value instanceof WP_Error; }
function wp_remote_retrieve_response_code($value) { return $value['response']['code']; }
function wp_remote_retrieve_body($value) { return $value['body']; }
class WP_Error {}
class Stephino_Rpg_Config {
    public static $sandbox = true;
    public static function get() { return new self(); }
    public function core() { return $this; }
    public function getPayPalClientId() { return 'test-id'; }
    public function getPayPalClientSecret() { return 'test-secret'; }
    public function getPayPalCurrency() { return 'USD'; }
    public function getPayPalSandbox() { return self::$sandbox; }
}
class Stephino_Rpg_Config_PremiumPackage {
    public function getCostFiat() { return 10; }
    public function getName() { return 'Gem pack'; }
}
function wp_remote_request($url, $args) {
    $next = array_shift($GLOBALS['responses']);
    if (!$next || $next[0] !== $args['method'] || false === strpos($url, $next[1])) {
        throw new Exception('Unexpected PayPal HTTP request: ' . $url);
    }
    if (0 !== $args['redirection'] || 30 !== $args['timeout']) {
        throw new Exception('Unexpected HTTP transport options');
    }
    $GLOBALS['requests'][] = array($url, $args);
    return $next[2];
}
function response($data, $code = 200) { return array('response' => array('code' => $code), 'body' => json_encode($data)); }
function queueAuth() {
    $GLOBALS['requests'] = array();
    $GLOBALS['responses'] = array(array('POST', '/v1/oauth2/token', response(array('access_token' => 'test-access-token'))));
}
function expectFailure($callback, $message) {
    try { $callback(); } catch (Exception $exception) {
        if (false === strpos($exception->getMessage(), $message)) { throw $exception; }
        return;
    }
    throw new Exception('Expected failure: ' . $message);
}
function check($condition, $message) { if (!$condition) { throw new Exception($message); } }

require dirname(__DIR__) . '/stephino-rpg-pro/lib/Stephino/Rpg/Pro/PayPal.php';

queueAuth();
$GLOBALS['responses'][] = array('POST', '/v1/payments/payment', response(array(
    'id' => 'PAY-123',
    'links' => array(array('rel' => 'approval_url', 'href' => 'https://www.sandbox.paypal.com/checkoutnow?token=123')),
), 201));
$client = new Stephino_Rpg_Pro_PayPal();
$payment = $client->create('invoice-123', new Stephino_Rpg_Config_PremiumPackage(), 'https://example.test/return');
check('PAY-123' === $payment['id'], 'Payment ID was not returned');
check(0 === strpos($GLOBALS['requests'][0][0], 'https://api-m.sandbox.paypal.com/'), 'Sandbox endpoint not used');
$request = $GLOBALS['requests'][1][1];
$payload = json_decode($request['body'], true);
check('Bearer test-access-token' === $request['headers']['Authorization'], 'Missing bearer token');
check('10.00' === $payload['transactions'][0]['amount']['total']
    && 'invoice-123' === $payload['transactions'][0]['invoice_number'], 'Invoice payload changed');

$approved = array('id' => 'PAY-123', 'state' => 'approved');
$GLOBALS['responses'] = array(
    array('GET', '/v1/payments/payment/PAY-123', response(array('id' => 'PAY-123', 'state' => 'created'))),
    array('POST', '/v1/payments/payment/PAY-123/execute', response($approved)),
    array('GET', '/v1/payments/payment/PAY-123', response($approved)),
);
check($approved === $client->execute('PAY-123', 'PAYER123'), 'Payment execution failed');
check('PAYER123' === json_decode($GLOBALS['requests'][3][1]['body'], true)['payer_id'], 'Payer ID was not sent');
check(empty($GLOBALS['responses']), 'Capture flow did not finish');

$GLOBALS['responses'] = array(array('GET', '/v1/payments/payment/PAY-123', response($approved)));
check($approved === $client->execute('PAY-123', 'PAYER123'), 'Approved payment retry failed');
check(empty($GLOBALS['responses']), 'Approved retry should not capture again');
expectFailure(function() use ($client) { $client->execute('../bad', 'PAYER123'); }, 'Invalid PayPal');
$GLOBALS['responses'] = array(array('GET', '/v1/payments/payment/PAY-123', response(array('id' => 'PAY-OTHER', 'state' => 'approved'))));
expectFailure(function() use ($client) { $client->execute('PAY-123', 'PAYER123'); }, 'different payment');

$GLOBALS['responses'] = array(array('POST', '/v1/oauth2/token', new WP_Error()));
expectFailure(function() { new Stephino_Rpg_Pro_PayPal(); }, 'Could not connect');
$GLOBALS['responses'] = array(array('POST', '/v1/oauth2/token', response(array('error' => 'invalid_client'), 401)));
expectFailure(function() { new Stephino_Rpg_Pro_PayPal(); }, 'HTTP 401');

Stephino_Rpg_Config::$sandbox = false;
queueAuth();
$client = new Stephino_Rpg_Pro_PayPal();
check(0 === strpos($GLOBALS['requests'][0][0], 'https://api-m.paypal.com/'), 'Live endpoint not used');
$GLOBALS['responses'][] = array('POST', '/v1/payments/payment', response(array(
    'id' => 'PAY-123', 'links' => array(array('rel' => 'approval_url', 'href' => 'https://example.test/fake-paypal')),
)));
expectFailure(function() use ($client) {
    $client->create('invoice-123', new Stephino_Rpg_Config_PremiumPackage(), 'https://example.test/return');
}, 'valid approval link');
echo "PRO PayPal HTTP checks passed.\n";
