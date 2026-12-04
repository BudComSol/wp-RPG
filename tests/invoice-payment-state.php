<?php

namespace Stephino\PayPal\Api {
    class Payment {
        public static $state;
        public static $saleStates;
        public static $total = '10.00';
        public static $currency = 'USD';

    }
}

namespace {
    class Stephino_Rpg_Pro_PayPal {
        public static $executions = 0;
        public function create($invoice, $package, $returnUrl) {
            return array('id' => 'PAY-TEST', 'url' => 'https://www.sandbox.paypal.com/approve');
        }
        public function execute($paymentId, $payerId) {
            self::$executions++;
            return array(
                'state' => \Stephino\PayPal\Api\Payment::$state,
                'transactions' => array(array(
                    'related_resources' => array_map(function($state) {
                        return array('sale' => array(
                            'state' => $state,
                            'amount' => array(
                                'total' => \Stephino\PayPal\Api\Payment::$total,
                                'currency' => \Stephino\PayPal\Api\Payment::$currency,
                            ),
                        ));
                    }, \Stephino\PayPal\Api\Payment::$saleStates),
                )),
            );
        }
    }

    define('ARRAY_A', 'ARRAY_A');

    function __($text, $domain) { return $text; }

    class Stephino_Rpg_Db_Model {
        public function getDb() { return new TestDb(); }
    }

    class Stephino_Rpg_Db_Table_Messages {
        const MESSAGE_TYPE_INVOICE = 'invoice';
        const COL_MESSAGE_READ = 'read';
        const COL_MESSAGE_CONTENT = 'content';
        const COL_MESSAGE_TIME = 'time';
        const COL_ID = 'id';
    }

    class Stephino_Rpg_Db_Table_Users {
        const COL_ID = 'user_id';
        const COL_USER_RESOURCE_GEM = 'gems';
    }

    class TestDatabase {
        public static $paid = false;
        public static $gems = 50;
        public static $engine = 'InnoDB';
        public static $transaction = false;
        public static $snapshot = array();
        public static $failCredit = false;

        public function get_row($query, $format) {
            return array('Engine' => self::$engine);
        }

        public function prepare($query, $value) {
            return str_replace('%s', "'" . $value . "'", $query);
        }

        public function update($table, $values, $where, $formats, $whereFormats) {
            if (self::$paid || 1 !== $where['id'] || 0 !== $where['read']) {
                return 0;
            }
            self::$paid = 1 === $values['read'];
            return 1;
        }

        public function query($query) {
            if ('START TRANSACTION' === $query) {
                self::$snapshot = array(self::$paid, self::$gems);
                self::$transaction = true;
                return 0;
            }
            if ('COMMIT' === $query) {
                self::$transaction = false;
                return 0;
            }
            if ('ROLLBACK' === $query) {
                list(self::$paid, self::$gems) = self::$snapshot;
                self::$transaction = false;
                return 0;
            }
            return false;
        }
    }

    class TestMessages {
        public static $alwaysPending = false;
        public static $created;
        public static $failCreate = false;

        public function getTableName() { return 'wp_game_messages'; }
        public function create($userId, $from, $type, $subject, $content) {
            self::$created = array($userId, $type, $subject, $content);
            return self::$failCreate ? null : 1;
        }
        public function getInvoice($userId, $paymentId) {
            return array(
                'read' => TestDatabase::$paid && !self::$alwaysPending ? 1 : 0,
                'content' => '1-1-test-10.00-USD',
                'id' => 1,
            );
        }
        public function deleteInvoicePending($userId) {}
    }

    class TestUsers {
        public function getTableName() { return 'wp_game_users'; }
        public function adjustGems($userId, $amount) {
            if (!TestDatabase::$transaction) {
                throw new \Exception('Gem credit was not transactional');
            }
            if (TestDatabase::$failCredit) {
                throw new \Exception('Simulated credit failure');
            }
            TestDatabase::$gems += $amount;
            return TestDatabase::$gems;
        }
    }

    class TestDb {
        private $database;
        public function __construct() { $this->database = new TestDatabase(); }
        public function getWpDb() { return $this->database; }
        public function tableMessages() { return new TestMessages(); }
        public function tableUsers() { return new TestUsers(); }
    }

    class TestPackage {
        public function getGem() { return 100; }
    }
    class Stephino_Rpg_Config_PremiumPackage extends TestPackage {
        public function getId() { return 1; }
        public function getCostFiat() { return 10; }
    }
    class Stephino_Rpg_Utils_Media {
        public static function getAdminUrl($ajax, $relative) { return 'https://example.test/return'; }
    }

    class Stephino_Rpg_Config {
        public static function get() { return new self(); }
        public function core() { return $this; }
        public function premiumPackages() { return $this; }
        public function getPayPalClientId() { return 'id'; }
        public function getPayPalClientSecret() { return 'secret'; }
        public function getPayPalSandbox() { return true; }
        public function getPayPalCurrency() { return 'USD'; }
        public function getById($id) { return new TestPackage(); }
    }

    class Stephino_Rpg_TimeLapse {
        public static function get() { return new self(); }
        public function worker($key) { return null; }
    }

    class Stephino_Rpg_TimeLapse_Resources {
        const KEY = 'resources';
    }

    require dirname(__DIR__) . '/lib/Stephino/Rpg/Db/Model/Invoices.php';

    function resetPayment($engine = 'InnoDB') {
        TestDatabase::$paid = false;
        TestDatabase::$gems = 50;
        TestDatabase::$engine = $engine;
        TestDatabase::$transaction = false;
        TestDatabase::$failCredit = false;
        TestMessages::$alwaysPending = false;
        Stephino_Rpg_Pro_PayPal::$executions = 0;
        \Stephino\PayPal\Api\Payment::$state = 'approved';
        \Stephino\PayPal\Api\Payment::$saleStates = array('completed');
        \Stephino\PayPal\Api\Payment::$total = '10.00';
        \Stephino\PayPal\Api\Payment::$currency = 'USD';
    }

    function expectFailure($label) {
        try {
            (new Stephino_Rpg_Db_Model_Invoices())->execute(1, 'payment', 'payer');
            fwrite(STDERR, "Expected failure: $label\n");
            exit(1);
        } catch (\Exception $exception) {
            if (TestDatabase::$transaction) {
                fwrite(STDERR, "Transaction left open: $label\n");
                exit(1);
            }
        }
    }

    $invalidPayments = array(
        array('failed', array('completed')),
        array('created', array('completed')),
        array('approved', array('pending')),
        array('approved', array()),
        array('approved', array('pending', 'completed')),
        array('approved', array('completed', 'completed')),
    );
    foreach ($invalidPayments as $case) {
        resetPayment();
        list(\Stephino\PayPal\Api\Payment::$state, \Stephino\PayPal\Api\Payment::$saleStates) = $case;
        expectFailure('incomplete or ambiguous PayPal sale');
        if (TestDatabase::$paid || 50 !== TestDatabase::$gems) {
            fwrite(STDERR, "Invalid payment changed invoice or balance.\n");
            exit(1);
        }
    }

    resetPayment();
    \Stephino\PayPal\Api\Payment::$total = '11.00';
    expectFailure('amount mismatch');
    resetPayment();
    \Stephino\PayPal\Api\Payment::$currency = 'EUR';
    expectFailure('currency mismatch');
    resetPayment('MyISAM');
    expectFailure('non-transactional tables');
    if (0 !== Stephino_Rpg_Pro_PayPal::$executions) {
        throw new \Exception('Payment was captured before validating storage requirements');
    }
    if (TestDatabase::$paid || 50 !== TestDatabase::$gems) {
        fwrite(STDERR, "Rejected payment changed invoice or balance.\n");
        exit(1);
    }

    resetPayment();
    TestDatabase::$failCredit = true;
    expectFailure('credit failure rolls payment back');
    if (TestDatabase::$paid || 50 !== TestDatabase::$gems) {
        fwrite(STDERR, "Failed credit did not roll back invoice state.\n");
        exit(1);
    }

    resetPayment();
    $approval = (new Stephino_Rpg_Db_Model_Invoices())->create(1, new Stephino_Rpg_Config_PremiumPackage());
    if ('https://www.sandbox.paypal.com/approve' !== $approval
        || 'PAY-TEST' !== TestMessages::$created[2]
        || !preg_match('/^1-1-[a-f0-9]{32}-10-USD$/', TestMessages::$created[3])) {
        throw new \Exception('Payment approval was not associated with a persisted invoice');
    }
    TestMessages::$failCreate = true;
    try {
        (new Stephino_Rpg_Db_Model_Invoices())->create(1, new Stephino_Rpg_Config_PremiumPackage());
        throw new \Exception('Expected invoice persistence to fail');
    } catch (\Exception $exception) {
        if ('Could not store the payment invoice' !== $exception->getMessage()) { throw $exception; }
    }
    TestMessages::$failCreate = false;

    resetPayment();
    (new Stephino_Rpg_Db_Model_Invoices())->execute(1, 'payment', 'payer');
    if (!TestDatabase::$paid || 150 !== TestDatabase::$gems) {
        fwrite(STDERR, "Completed payment was not credited exactly once.\n");
        exit(1);
    }
    TestMessages::$alwaysPending = true;
    expectFailure('duplicate confirmation with stale invoice read');
    TestMessages::$alwaysPending = false;
    if (150 !== TestDatabase::$gems) {
        fwrite(STDERR, "Duplicate confirmation credited gems twice.\n");
        exit(1);
    }

    echo "Invoice payment-state and exactly-once checks passed.\n";
}
