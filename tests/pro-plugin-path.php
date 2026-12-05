<?php

function getProPluginPath() {
    $path = getenv('WP_RPG_PRO_PATH');
    if (false === $path || '' === $path) {
        $path = dirname(__DIR__) . '/../wp-RPG-PRO-plugin';
    }

    $path = realpath($path);
    if (false === $path || !is_file($path . '/wp-rpg-pro.php')) {
        throw new Exception('Set WP_RPG_PRO_PATH to the wp-RPG-PRO-plugin repository directory');
    }

    return $path;
}
