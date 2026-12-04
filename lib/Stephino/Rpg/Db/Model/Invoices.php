<?php
/**
 * Stephino_Rpg_Db_Model_Invoices
 * 
 * @title     Model:Invoices
 * @desc      Invoices Model
 * @copyright (c) 2021, Stephino
 * @author    Mark Jivko <stephino.team@gmail.com>
 * @package   stephino-rpg
 * @license   GPL v3+, https://gnu.org/licenses/gpl-3.0.txt
 */

class Stephino_Rpg_Db_Model_Invoices extends Stephino_Rpg_Db_Model {

    // Prepare the allowed currencies
    const CURRENCY_AUD = 'AUD';
    const CURRENCY_BRL = 'BRL';
    const CURRENCY_CAD = 'CAD';
    const CURRENCY_CZK = 'CZK';
    const CURRENCY_DKK = 'DKK';
    const CURRENCY_EUR = 'EUR';
    const CURRENCY_HKD = 'HKD';
    const CURRENCY_HUF = 'HUF';
    const CURRENCY_INR = 'INR';
    const CURRENCY_ILS = 'ILS';
    const CURRENCY_JPY = 'JPY';
    const CURRENCY_MYR = 'MYR';
    const CURRENCY_MXN = 'MXN';
    const CURRENCY_TWD = 'TWD';
    const CURRENCY_NZD = 'NZD';
    const CURRENCY_NOK = 'NOK';
    const CURRENCY_PHP = 'PHP';
    const CURRENCY_PLN = 'PLN';
    const CURRENCY_GBP = 'GBP';
    const CURRENCY_RUB = 'RUB';
    const CURRENCY_SGD = 'SGD';
    const CURRENCY_SEK = 'SEK';
    const CURRENCY_CHF = 'CHF';
    const CURRENCY_THB = 'THB';
    const CURRENCY_USD = 'USD';
    
    /**
     * Allowed currencies and their names
     * 
     * @var array
     */
    const CURRENCIES = array(
        self::CURRENCY_AUD => 'Australian dollar',
        self::CURRENCY_BRL => 'Brazilian real',
        self::CURRENCY_CAD => 'Canadian dollar',
        self::CURRENCY_CZK => 'Czech koruna',
        self::CURRENCY_DKK => 'Danish krone',
        self::CURRENCY_EUR => 'Euro',
        self::CURRENCY_HKD => 'Hong Kong dollar',
        self::CURRENCY_HUF => 'Hungarian forint',
        self::CURRENCY_INR => 'Indian rupee',
        self::CURRENCY_ILS => 'Israeli new shekel',
        self::CURRENCY_JPY => 'Japanese yen',
        self::CURRENCY_MYR => 'Malaysian ringgit',
        self::CURRENCY_MXN => 'Mexican peso',
        self::CURRENCY_TWD => 'New Taiwan dollar',
        self::CURRENCY_NZD => 'New Zealand dollar',
        self::CURRENCY_NOK => 'Norwegian krone',
        self::CURRENCY_PHP => 'Philippine peso',
        self::CURRENCY_PLN => 'Polish złoty',
        self::CURRENCY_GBP => 'Pound sterling',
        self::CURRENCY_RUB => 'Russian ruble',
        self::CURRENCY_SGD => 'Singapore dollar',
        self::CURRENCY_SEK => 'Swedish krona',
        self::CURRENCY_CHF => 'Swiss franc',
        self::CURRENCY_THB => 'Thai baht',
        self::CURRENCY_USD => 'United States dollar',
    );
    
    /**
     * Invoice details
     */
    const INVOICE_ID           = 'invoice_id';
    const INVOICE_USER_ID      = 'invoice_user_id';
    const INVOICE_USER_WP_ID   = 'invoice_user_wp_id';
    const INVOICE_USER_WP_NAME = 'invoice_user_wp_name';
    const INVOICE_USER_WP_ICON = 'invoice_user_wp_icon';
    const INVOICE_PAYMENT_ID   = 'invoice_payment_id';
    const INVOICE_PACKAGE_ID   = 'invoice_package_id';
    const INVOICE_PACKAGE_NAME = 'invoice_package_name';
    const INVOICE_VALUE        = 'invoice_value';
    const INVOICE_CURRENCY     = 'invoice_currency';
    const INVOICE_PAID         = 'invoice_paid';
    const INVOICE_DATE         = 'invoice_date';
    
    /**
     * Invoices Model Name
     */
    const NAME = 'invoices';

    protected function _assertTransactionalTables() {
        $db = $this->getDb()->getWpDb();
        foreach (array($this->getDb()->tableMessages()->getTableName(), $this->getDb()->tableUsers()->getTableName()) as $tableName) {
            $tableStatus = $db->get_row(
                $db->prepare('SHOW TABLE STATUS WHERE Name = %s', $tableName),
                ARRAY_A
            );
            if (!is_array($tableStatus) || !isset($tableStatus['Engine'])
                || 'INNODB' !== strtoupper($tableStatus['Engine'])) {
                throw new Exception(__('PayPal rewards require InnoDB game tables', 'stephino-rpg'));
            }
        }
    }

    /**
     * Create a new invoice using the PayPal API
     * 
     * @return string Approval link
     * @throws Exception
     */
    public function create($userId, Stephino_Rpg_Config_PremiumPackage $packageConfig) {
        if (!class_exists('Stephino_Rpg_Pro_PayPal')) {
            throw new Exception(__('Plugin not activated', 'stephino-rpg'));
        }
        
        // Sanitize the user ID
        $userId = abs((int) $userId);
        if ($userId <= 0) {
            throw new Exception(__('Invalid user ID', 'stephino-rpg'));
        }
        
        // Validate the cost
        if (null === $packageConfig || 0 == $packageConfig->getCostFiat()) {
            throw new Exception(__('Cost not set for this package', 'stephino-rpg'));
        }
        
        // PayPal not enabled
        if (null === Stephino_Rpg_Config::get()->core()->getPayPalClientId() 
            || null === Stephino_Rpg_Config::get()->core()->getPayPalClientSecret()) {
            throw new Exception(__('PayPal not enabled', 'stephino-rpg'));
        }
        $this->_assertTransactionalTables();

        // Remove other pending payments
        $this->getDb()->tableMessages()->deleteInvoicePending($userId);
        
        // Prepare the invoice ID
        $invoiceContent = $userId . '-' . $packageConfig->getId() . '-' . md5(uniqid('', true)) . '-' . round($packageConfig->getCostFiat(), 2) . '-' . Stephino_Rpg_Config::get()->core()->getPayPalCurrency();
        
        // Prepare the return URL
        $returnUrl = Stephino_Rpg_Utils_Media::getAdminUrl(true, false);
        
        $payment = (new Stephino_Rpg_Pro_PayPal())->create($invoiceContent, $packageConfig, $returnUrl);
        
        // Create a pending payment
        $messageId = $this->getDb()->tableMessages()->create(
            $userId, 
            0, 
            Stephino_Rpg_Db_Table_Messages::MESSAGE_TYPE_INVOICE, 
            $payment['id'],
            $invoiceContent
        );
        if (!$messageId) {
            throw new Exception(__('Could not store the payment invoice', 'stephino-rpg'));
        }
        
        // Get the approval link
        return $payment['url'];
    }
    
    /**
     * Validate and execute a PayPal transaction, marking the associated invoice message as "read"
     * 
     * @param in     $userId    User ID
     * @param string $paymentId Payment ID
     * @param string $payerId   Payer ID
     * @return Stephino_Rpg_Config_PremiumPackage Premium package configuration
     * @throws Exception
     */
    public function execute($userId, $paymentId, $payerId) {
        if (!class_exists('Stephino_Rpg_Pro_PayPal')) {
            throw new Exception(__('Plugin not activated', 'stephino-rpg'));
        }
        
        // PayPal not enabled
        if (null === Stephino_Rpg_Config::get()->core()->getPayPalClientId() 
            || null === Stephino_Rpg_Config::get()->core()->getPayPalClientSecret()) {
            throw new Exception(__('PayPal not enabled', 'stephino-rpg'));
        }
        
        // Invoice not found
        if (null === $invoiceData = $this->getDb()->tableMessages()->getInvoice($userId, $paymentId)) {
            throw new Exception(__('Payment not found', 'stephino-rpg'));
        }
        
        // Already processed
        if (0 != $invoiceData[Stephino_Rpg_Db_Table_Messages::COL_MESSAGE_READ]) {
            throw new Exception(__('Payment already processed', 'stephino-rpg'));
        }
        
        // Get the package config
        $packageId = preg_replace('%^\d+\-(\d+)\-.*?$%i', '$1', $invoiceData[Stephino_Rpg_Db_Table_Messages::COL_MESSAGE_CONTENT]);
        $packageConfig = Stephino_Rpg_Config::get()->premiumPackages()->getById($packageId);

        // Invalid Premium Package
        if (null === $packageConfig) {
            $this->getDb()->tableMessages()->deleteById($invoiceData[Stephino_Rpg_Db_Table_Messages::COL_ID]);
            throw new Exception(__('Invalid premium package', 'stephino-rpg'));
        }
        
        $this->_assertTransactionalTables();
        $payment = (new Stephino_Rpg_Pro_PayPal())->execute($paymentId, $payerId);
        
        // Approval alone does not mean that the sale has completed.
        $transactions = isset($payment['transactions']) ? $payment['transactions'] : null;
        $sale = null;
        if (isset($payment['state']) && 'approved' === $payment['state'] && is_array($transactions) && 1 === count($transactions)) {
            $transaction = current($transactions);
            $resources = isset($transaction['related_resources']) ? $transaction['related_resources'] : null;
            if (is_array($resources) && 1 === count($resources)) {
                $resource = current($resources);
                if (isset($resource['sale'])) {
                    $sale = $resource['sale'];
                }
            }
        }
        if (!isset($sale['state']) || 'completed' !== $sale['state']) {
            throw new Exception(__('PayPal payment has not completed', 'stephino-rpg'));
        }

        if (!preg_match(
            '%^\d+\-(\d+)\-[^\-]+\-(\d+(?:\.\d+)?)\-([A-Z]{3})$%i',
            $invoiceData[Stephino_Rpg_Db_Table_Messages::COL_MESSAGE_CONTENT],
            $invoiceParts
        )) {
            throw new Exception(__('Invalid payment invoice', 'stephino-rpg'));
        }
        $amount = isset($sale['amount']) ? $sale['amount'] : null;
        if (!isset($amount['total'], $amount['currency']) || !is_numeric($amount['total']) || !is_string($amount['currency'])
            || number_format((float) $amount['total'], 2, '.', '') !== number_format((float) $invoiceParts[2], 2, '.', '')
            || strtoupper($amount['currency']) !== strtoupper($invoiceParts[3])) {
            throw new Exception(__('PayPal payment amount does not match the invoice', 'stephino-rpg'));
        }

        $db = $this->getDb()->getWpDb();
        $messagesTable = $this->getDb()->tableMessages()->getTableName();
        if (false === $db->query('START TRANSACTION')) {
            throw new Exception(__('Could not start payment transaction', 'stephino-rpg'));
        }
        try {
            $updated = $db->update(
                $messagesTable,
                array(
                    Stephino_Rpg_Db_Table_Messages::COL_MESSAGE_READ => 1,
                    Stephino_Rpg_Db_Table_Messages::COL_MESSAGE_TIME => time(),
                ),
                array(
                    Stephino_Rpg_Db_Table_Messages::COL_ID => (int) $invoiceData[Stephino_Rpg_Db_Table_Messages::COL_ID],
                    Stephino_Rpg_Db_Table_Messages::COL_MESSAGE_READ => 0,
                ),
                array('%d', '%d'),
                array('%d', '%d')
            );
            if (1 !== $updated) {
                throw new Exception(__('Payment already processed', 'stephino-rpg'));
            }

            $gemBalance = $this->getDb()->tableUsers()->adjustGems($userId, $packageConfig->getGem());
            if (false === $db->query('COMMIT')) {
                throw new Exception(__('Could not commit payment transaction', 'stephino-rpg'));
            }
        } catch (Exception $exception) {
            $db->query('ROLLBACK');
            throw $exception;
        }

        $resourcesWorker = Stephino_Rpg_TimeLapse::get()->worker(Stephino_Rpg_TimeLapse_Resources::KEY);
        if (null !== $resourcesWorker) {
            $resourcesWorker->updateRef(
                Stephino_Rpg_Db_Table_Users::COL_ID,
                $userId,
                Stephino_Rpg_Db_Table_Users::COL_USER_RESOURCE_GEM,
                $gemBalance
            );
            $resourcesWorker->updateRef(
                Stephino_Rpg_Db_Table_Users::COL_ID,
                $userId,
                Stephino_Rpg_Db_Table_Users::COL_USER_RESOURCE_GEM,
                $gemBalance,
                true
            );
        }
        
        // Remove other pending payments
        $this->getDb()->tableMessages()->deleteInvoicePending($userId);
        
        // Get the bought premium package configuration
        return $packageConfig;
    }
    
    /**
     * Get the invoices for the specified month
     * 
     * @param int $year  Reporting year
     * @param int $month Reporting month
     * @return array List of invoices; each item is an array with the following keys:<ul>
     * <li>self::INVOICE_ID         => (string) PayPal Invoice ID</li>
     * <li>self::INVOICE_USER_ID    => (int) User ID</li>
     * <li>self::INVOICE_PAYMENT_ID => (string) PayPal Payment ID</li>
     * <li>self::INVOICE_PACKAGE_ID => (int) Premium Package Configuration ID</li>
     * <li>self::INVOICE_VALUE      => (float) Fiat currency value</li>
     * <li>self::INVOICE_CURRENCY   => (string) Fiat currency </li>
     * <li>self::INVOICE_PAID       => (boolean) Invoice was paid</li>
     * <li>self::INVOICE_DATE       => (string) Date in "YYYY-MM-DD HH:mm:ss" format</li>
     * </ul>
     */
    public function getList($year, $month) {
        // Prepare the result
        $result = array();
        
        // Prepare the interval
        $startTime = strtotime($year . '-' . str_pad($month, 2, '0', STR_PAD_LEFT) . '-01');
        $endTime = strtotime('+1 month', $startTime) - 1;
        
        // Get the invoices
        if (is_array($invoices = $this->getDb()->tableMessages()->getAllInvoices($startTime, $endTime))) {
            foreach ($invoices as $dbRow) {
                // Get the package config
                if (preg_match('%^(\d+)\-(\d+)\-[^\-]*?(?:\-(.*?)\-(\w+))?$%i', $dbRow[Stephino_Rpg_Db_Table_Messages::COL_MESSAGE_CONTENT], $matches)) {
                    list(, $invoiceUserId, $invoicePackageId) = $matches;
                    
                    // Prepare the invoice value
                    $invoiceValue = 0;
                    if (isset($matches[3])) {
                        $invoiceValue = $matches[3];
                    } else {
                        // Older entry, fallback to the configuration value (may not be accurate)
                        if (null !== $packageConfig = Stephino_Rpg_Config::get()->premiumPackages()->getById($invoicePackageId)) {
                            $invoiceValue = $packageConfig->getCostFiat();
                        }
                    }
                    
                    // Prepare the invoice currency
                    $invoiceCurrency = Stephino_Rpg_Config::get()->core()->getPayPalCurrency();
                    if (isset($matches[4])) {
                        $invoiceCurrency = $matches[4];
                    }
                    
                    // Append the invoice
                    $result[] = array(
                        self::INVOICE_ID         => trim($dbRow[Stephino_Rpg_Db_Table_Messages::COL_MESSAGE_CONTENT]),
                        self::INVOICE_USER_ID    => (int) $invoiceUserId,
                        self::INVOICE_PAYMENT_ID => trim($dbRow[Stephino_Rpg_Db_Table_Messages::COL_MESSAGE_SUBJECT]),
                        self::INVOICE_PACKAGE_ID => (int) $invoicePackageId,
                        self::INVOICE_VALUE      => (float) $invoiceValue,
                        self::INVOICE_CURRENCY   => trim($invoiceCurrency),
                        self::INVOICE_PAID       => 1 === (int) $dbRow[Stephino_Rpg_Db_Table_Messages::COL_MESSAGE_READ],
                        self::INVOICE_DATE       => date('Y-m-d H:i:s', $dbRow[Stephino_Rpg_Db_Table_Messages::COL_MESSAGE_TIME]),
                    );
                }
            }
        }
        return $result;
    }
}

/* EOF */