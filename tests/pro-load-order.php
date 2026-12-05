<?php

define('ABSPATH', __DIR__ . '/');
require __DIR__ . '/pro-plugin-path.php';
$proRoot = getProPluginPath();
$GLOBALS['actions'] = array();
function add_action($name, $callback, $priority = 10) { $GLOBALS['actions'][$name][$priority][] = $callback; }
class Stephino_Rpg_WordPress { public static function init() {} }

$base = dirname(__DIR__) . '/stephino-rpg.php';
$pro = $proRoot . '/wp-rpg-pro.php';
$mode = isset($argv[1]) ? $argv[1] : 'base-first';
if ('base-first' === $mode) {
    require $base;
    if (Stephino_Rpg::get()->isPro()) { throw new Exception('Inactive PRO was detected'); }
    require $pro;
} else {
    require $pro;
    require $base;
}
if (Stephino_Rpg::get()->isPro()) { throw new Exception('PRO initialized before dependencies were checked'); }
ksort($GLOBALS['actions']['plugins_loaded']);
foreach ($GLOBALS['actions']['plugins_loaded'] as $callbacks) {
    foreach ($callbacks as $callback) { $callback(); }
}
if (!Stephino_Rpg::get()->isPro() || !class_exists('Stephino_Rpg_Pro_Config', false)) {
    throw new Exception('PRO did not initialize after checking dependencies');
}
echo "PRO load order checks passed: $mode.\n";
