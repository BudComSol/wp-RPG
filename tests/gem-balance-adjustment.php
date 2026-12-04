<?php

function __($text, $domain) { return $text; }

abstract class Stephino_Rpg_Db_Table {
    private $db;

    public function __construct($db) { $this->db = $db; }
    protected function getDb() { return $this->db; }
    public function getTableName() { return 'users'; }
}

class Stephino_Rpg_Utils_Db {
    public static function escape($value) {
        if (null === $value) {
            return 'NULL';
        }
        return "'" . str_replace("'", "''", (string) $value) . "'";
    }
}

class TestWpdb {
    private $pdo;

    public function __construct() {
        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->exec(
            'CREATE TABLE users (user_id INTEGER PRIMARY KEY, user_resource_gem DECIMAL(24,4) NOT NULL, user_resource_gold DECIMAL(24,4) NOT NULL DEFAULT 0)'
        );
        $this->pdo->exec('INSERT INTO users (user_id, user_resource_gem) VALUES (1, 50.0000)');
    }

    public function prepare($query, $args) {
        if (!is_array($args)) {
            $args = array_slice(func_get_args(), 1);
        }
        foreach ($args as $value) {
            $replacement = is_int($value) ? (string) $value : $this->pdo->quote((string) $value);
            $query = preg_replace('/%[sd]/', $replacement, $query, 1);
        }
        return $query;
    }

    public function query($query) {
        try {
            $this->pdo->exec($query);
            return $this->pdo->query('SELECT changes()')->fetchColumn();
        } catch (PDOException $exception) {
            return false;
        }
    }

    public function get_var($query) {
        $value = $this->pdo->query($query)->fetchColumn();
        return false === $value ? null : $value;
    }

    public function balance() {
        return (float) $this->pdo->query('SELECT user_resource_gem FROM users WHERE user_id = 1')->fetchColumn();
    }

    public function gold() {
        return (float) $this->pdo->query('SELECT user_resource_gold FROM users WHERE user_id = 1')->fetchColumn();
    }
}

class TestDb {
    private $wpdb;
    public function __construct() { $this->wpdb = new TestWpdb(); }
    public function getWpDb() { return $this->wpdb; }
    public function wpdb() { return $this->wpdb; }
}

class Stephino_Rpg_Db {
    public static $db;
    public static function get() { return self::$db; }
}

require dirname(__DIR__) . '/lib/Stephino/Rpg/Db/Table/Users.php';

$db = new TestDb();
$users = new Stephino_Rpg_Db_Table_Users($db);
Stephino_Rpg_Db::$db = $db;

$staleSnapshot = 50;
$users->adjustGems(1, 100);
$users->adjustGems(1, 20);
if (170.0 !== $db->wpdb()->balance()) {
    fwrite(STDERR, "Concurrent credits did not accumulate.\n");
    exit(1);
}

$users->adjustGems(1, -30, array('user_resource_gold' => 12));
if (140.0 !== $db->wpdb()->balance() || 12.0 !== $db->wpdb()->gold()) {
    fwrite(STDERR, "Debit or related field update failed.\n");
    exit(1);
}

try {
    $users->adjustGems(1, -($staleSnapshot + 1000));
    fwrite(STDERR, "Insufficient balance debit was accepted.\n");
    exit(1);
} catch (Exception $exception) {
    if (140.0 !== $db->wpdb()->balance()) {
        fwrite(STDERR, "Rejected debit changed the balance.\n");
        exit(1);
    }
}

echo "Atomic gem-balance adjustment checks passed.\n";
