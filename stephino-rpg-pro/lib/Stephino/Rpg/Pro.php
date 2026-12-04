<?php

class Stephino_Rpg_Pro {
    const PLUGIN_VERSION = '0.2.1';
    const BASE_VERSION = '0.4.5';
    const OPTION_CONFIG = 'stephino_rpg_pro_config';

    protected static $_instance = null;

    public static function get() {
        if (null === self::$_instance) {
            self::$_instance = new self();
        }
        return self::$_instance;
    }

    public function register($pluginFile) {
        // Do not assume either plugin's installation directory or load order.
        add_action('plugins_loaded', function() use ($pluginFile) {
            if (!class_exists('Stephino_Rpg')
                || version_compare(Stephino_Rpg::PLUGIN_VERSION, self::BASE_VERSION, '<')
                || version_compare(self::PLUGIN_VERSION, Stephino_Rpg::PLUGIN_VERSION_PRO, '<')
                || !method_exists('Stephino_Rpg_Config', 'reload')
                || !method_exists('Stephino_Rpg_Config', 'assertNoRemovals')) {
                add_action('admin_notices', function() {
                    echo '<div class="notice notice-error"><p>'
                        . esc_html__('WP RPG PRO requires a compatible, active WP RPG plugin (0.4.5 or newer). Update both plugins.', 'stephino-rpg')
                        . '</p></div>';
                });
                return;
            }

            define('STEPHINO_RPG_PRO_ROOT', dirname($pluginFile));
            require_once __DIR__ . '/Pro/Config.php';
            require_once __DIR__ . '/Pro/PayPal.php';
        }, -100);
    }

    public function purge() {
        if (false !== get_option(self::OPTION_CONFIG, false)
            && !delete_option(self::OPTION_CONFIG)) {
            throw new Exception(__('Could not remove the PRO configuration', 'stephino-rpg'));
        }
    }
}
