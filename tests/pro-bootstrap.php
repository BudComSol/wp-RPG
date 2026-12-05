<?php

define('ABSPATH', __DIR__ . '/');
require __DIR__ . '/pro-plugin-path.php';
$proRoot = getProPluginPath();
$mode = isset($argv[1]) ? $argv[1] : 'compatible';
$GLOBALS['actions'] = array();
function add_action($name, $callback, $priority = 10) { $GLOBALS['actions'][$name][$priority][] = $callback; }
function __($message, $domain) { return $message; }
function esc_html__($message, $domain) { return $message; }

if ('missing' !== $mode) {
    define('TEST_BASE_VERSION', 'outdated' === $mode ? '0.4.4' : '0.4.5');
    define('TEST_PRO_VERSION', 'newer-pro-required' === $mode ? '99.0.0' : '0.2.1');
    class Stephino_Rpg {
        const PLUGIN_VERSION = TEST_BASE_VERSION;
        const PLUGIN_VERSION_PRO = TEST_PRO_VERSION;
    }
    if ('missing-backend-hooks' !== $mode) {
        class Stephino_Rpg_Config {
            public static function reload() {}
            public static function assertNoRemovals($data) {}
        }
    } else {
        class Stephino_Rpg_Config {}
    }
}

require $proRoot . '/wp-rpg-pro.php';
ksort($GLOBALS['actions']['plugins_loaded']);
foreach ($GLOBALS['actions']['plugins_loaded'] as $callbacks) {
    foreach ($callbacks as $callback) { $callback(); }
}

if ('compatible' === $mode) {
    if (!defined('STEPHINO_RPG_PRO_ROOT') || !class_exists('Stephino_Rpg_Pro_Config', false)
        || !class_exists('Stephino_Rpg_Pro_PayPal', false)
        || STEPHINO_RPG_PRO_ROOT !== $proRoot) {
        throw new Exception('Compatible companion did not initialize');
    }
} else {
    if (defined('STEPHINO_RPG_PRO_ROOT') || class_exists('Stephino_Rpg_Pro_Config', false)
        || empty($GLOBALS['actions']['admin_notices'])) {
        throw new Exception('Incompatible companion should remain disabled with an admin notice');
    }
}
echo "PRO bootstrap checks passed: $mode.\n";
