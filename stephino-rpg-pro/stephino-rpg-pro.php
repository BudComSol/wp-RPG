<?php
/**
 * Plugin Name: WP RPG PRO
 * Description: Configuration persistence, custom themes, audio support and PayPal payments for WP RPG.
 * Version: 0.2.1
 * Author: BudComSol
 * Text Domain: stephino-rpg
 * License: GPL v3+
 * License URI: https://gnu.org/licenses/gpl-3.0.txt
 */

!defined('ABSPATH') && exit();

require_once __DIR__ . '/lib/Stephino/Rpg/Pro.php';
Stephino_Rpg_Pro::get()->register(__FILE__);
