<?php

define('STEPHINO_RPG_ROOT', dirname(__DIR__));

function plugins_url($path, $file) {
    $GLOBALS['plugin_file'] = $file;
    return 'https://example.test/plugins/' . basename(dirname($file)) . $path;
}

require STEPHINO_RPG_ROOT . '/lib/Stephino/Rpg.php';
require STEPHINO_RPG_ROOT . '/lib/Stephino/Rpg/Utils/Media.php';

$url = Stephino_Rpg_Utils_Media::getPluginsUrl(true);
$expectedFile = dirname(STEPHINO_RPG_ROOT) . '/wp-rpg-pro/wp-rpg-pro.php';
if ('https://example.test/plugins/wp-rpg-pro' !== $url || $expectedFile !== $GLOBALS['plugin_file']) {
    throw new Exception('PRO plugin URL fallback did not resolve the renamed companion directory');
}

echo "PRO media URL fallback checks passed.\n";
