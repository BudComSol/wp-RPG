<?php

namespace Stephino\PayPal\Api {
    class Payment {
        public static $state;
        public static $saleStates;
        public static $total = '10.00';
        public static $currency = 'USD';

        public static function get($id, $context) {
            return new self();
        }

        public function execute($execution, $context) {}
        public function getState() { return self::$state; }
        public function getTransactions() { return array(new Transaction()); }
    }

    class Transaction {
        public function getRelatedResources() {
            return array_map(function ($state) {
                return new RelatedResource($state);
            }, Payment::$saleStates);
        }
    }

    class RelatedResource {
        private $state;

        public function __construct($state) { $this->state = $state; }
        public function getSale() { return new Sale($this->state); }
    }

    class Sale {
        private $state;

        public function __construct($state) { $this->state = $state; }
        public function getState() { return $this->state; }
        public function getAmount() { return new Amount(); }
    }

    class Amount {
        public function getTotal() { return Payment::$total; }
        public function getCurrency() { return Payment::$currency; }
    }

    class PaymentExecution {
        public function setPayerId($id) { return $this; }
    }
}

namespace Stephino\PayPal\Rest {
    class ApiContext {
        public function __construct($credential) {}
        public function setConfig($config) { return $this; }
    }
}

namespace Stephino\PayPal\Auth {
    class OAuthTokenCredential {
        public function __construct($id, $secret) {}
    }
}

namespace {
    define('ARRAY_A', 'ARRAY_A');

    function __($text, $domain) { return $text; }

    class Stephino_Rpg_Db_Model {
        public function getDb() { return new TestDb(); }
    }

    class Stephino_Rpg_Db_Table_Messages {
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

        public function getTableName() { return 'wp_game_messages'; }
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

    class Stephino_Rpg_Config {
        public static function get() { return new self(); }
        public function core() { return $this; }
        public function premiumPackages() { return $this; }
        public function getPayPalClientId() { return 'id'; }
        public function getPayPalClientSecret() { return 'secret'; }
        public function getPayPalSandbox() { return true; }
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
