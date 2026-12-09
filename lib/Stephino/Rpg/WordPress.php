<?php
/**
 * Stephino_Rpg_WordPress
 * 
 * @title      WordPress integration
 * @desc       Handle the plugin's WordPress actions/hooks
 * @copyright  (c) 2021, Stephino
 * @author     Mark Jivko <stephino.team@gmail.com>
 * @package    stephino-rpg
 * @license    GPL v3+, https://gnu.org/licenses/gpl-3.0.txt
 */

class Stephino_Rpg_WordPress {
    
    /**
     * WordPress user meta nickname
     */
    const USER_META_NICKNAME    = 'nickname';
    
    /**
     * WordPress user meta bio
     */
    const USER_META_DESCRIPTION = 'description';
    
    /**
     * WordPress user meta password
     */
    const USER_META_PASSWORD    = 'password';
    
    /**
     * Singleton instance of Stephino_Rpg_WordPress
     * 
     * @var Stephino_Rpg_WordPress
     */
    protected static $_instance = null;
    
    /**
     * Perform all the WordPress integration actions once
     * 
     * @return Stephino_Rpg_WordPress
     */
    public static function init() {
        if (null === self::$_instance) {
            self::$_instance = new self();
        }
        return self::$_instance;
    }
    
    /**
     * Perform all the WordPress integration actions
     */
    protected function __construct() {
        $this->_registerAjax()
            ->_registerPages()
            ->_metaChages()
            ->_registerHooks()
            ->_registerRobotsCron()
            ->_registerWidgets()
            ->_registerRestApi();
    }
    
    /**
     * Perform changes to the page meta data
     * 
     * @return Stephino_Rpg_WordPress
     */
    protected function _metaChages() {
        global $pagenow;
        
        if ('admin.php' === $pagenow) {
            switch (Stephino_Rpg_Utils_Sanitizer::getPage()) {
                case Stephino_Rpg::PLUGIN_SLUG:
                    add_action('admin_head', function() {
                        // Remove all notices
                        remove_all_actions('admin_notices');
                        
                        // Prepare the PWA Manifest and shortcut icon
                        echo '<link rel="manifest" id="stephino_rpg_manifest" />';
                        echo '<link rel="icon" type="image/svg+xml" href="' . esc_attr(Stephino_Rpg_Utils_Media::getPluginsUrl() . '/' . Stephino_Rpg::FOLDER_UI_IMG . '/logo.svg') . '" />';
                    }, 1);

                    // Game Title
                    add_filter('admin_title', function($a, $b){
                        return Stephino_Rpg_Utils_Lingo::getGameName();
                    }, 10, 2);
                    break;
                
                case Stephino_Rpg::PLUGIN_SLUG . '-' . Stephino_Rpg_Renderer_Html::TEMPLATE_THEMES:
                case Stephino_Rpg::PLUGIN_SLUG . '-' . Stephino_Rpg_Renderer_Html::TEMPLATE_OPTIONS:
                case Stephino_Rpg::PLUGIN_SLUG . '-' . Stephino_Rpg_Renderer_Html::TEMPLATE_DASHBOARD:
                    // Metadata
                    add_action('admin_head', function() {
                        echo '<link rel="icon" type="image/svg+xml" href="' . esc_attr(Stephino_Rpg_Utils_Media::getPluginsUrl() . '/' . Stephino_Rpg::FOLDER_UI_IMG . '/logo.svg') . '" />';
                    });
                    break;
            }
        }
        
        return $this;
    }
    
    /**
     * Register activation and deactivation hooks
     * 
     * @return Stephino_Rpg_WordPress
     */
    protected function _registerHooks() {
        register_deactivation_hook(
            STEPHINO_RPG_ROOT . '/wp-rpg.php',
            function() {
                Stephino_Rpg_Cache_Game::get()->purge();
            }
        );
        
        return $this;
    }
    
    /**
     * Register the plugin pages plus:
     * <ul>
     *     <li>i18n</li>
     *     <li>Nickname and Bio sanitization</li>
     *     <li>Login Redirect</li>
     *     <li>Registration Auto Login</li>
     *     <li>Admin Menu</li>
     *     <li>Remove other plugin notices</li>
     *     <li>Plugin Links</li>
     *     <li>Login Form</li>
     * </ul>
     * 
     * @return Stephino_Rpg_WordPress
     */
    protected function _registerPages() {
        add_action('plugins_loaded', array(Stephino_Rpg_Utils_Lingo::class, 'loadTranslations'));

        add_action('admin_init', function() {
            $page = Stephino_Rpg_Utils_Sanitizer::getPage();
            if (isset($_GET['page']) && in_array($page, array(
                Stephino_Rpg::PLUGIN_SLUG,
                Stephino_Rpg::PLUGIN_SLUG . '-' . Stephino_Rpg_Renderer_Html::TEMPLATE_DASHBOARD,
                Stephino_Rpg::PLUGIN_SLUG . '-' . Stephino_Rpg_Renderer_Html::TEMPLATE_THEMES,
                Stephino_Rpg::PLUGIN_SLUG . '-' . Stephino_Rpg_Renderer_Html::TEMPLATE_OPTIONS,
            ), true) && 0 === strpos($_GET['page'], Stephino_Rpg::LEGACY_SLUG)) {
                wp_safe_redirect(add_query_arg('page', $page));
                exit();
            }
        });
        
        // Sanitize the nick-name and bio
        add_filter('sanitize_user_meta_nickname', function($metaValue) {return Stephino_Rpg_Utils_Lingo::cleanup(preg_replace('%\W+%i', '', $metaValue));}, 10, 5);
        add_filter('sanitize_user_meta_description', function($metaValue) {return Stephino_Rpg_Utils_Lingo::cleanup($metaValue);}, 10, 5);
        
        // Login Redirect
        add_filter('login_redirect', function ($redirectTo, $request, $user) {
            if (Stephino_Rpg_Utils_Sanitizer::getLogin()) {
                $redirectTo = Stephino_Rpg_Utils_Media::getAdminUrl(true, false);
            }

            return $redirectTo;
        }, 10, 3);
        
        // Register Auto Login
        add_action('user_register', function($userId) {
            if (Stephino_Rpg_Utils_Sanitizer::getLogin()) {
                // Log in
                wp_set_current_user($userId);
                wp_set_auth_cookie($userId);
                
                // Redirect the user
                wp_new_user_notification($userId, null, 'both');
                wp_redirect(Stephino_Rpg_Utils_Media::getAdminUrl(true, false));
                exit();
            }
        });

        // Prepare the menu
        $addMenu = function() {
            // Game
            add_menu_page(
                Stephino_Rpg::PLUGIN_NAME, 
                'wp-RPG',
                'read', // Subscriber
                Stephino_Rpg::PLUGIN_SLUG, 
                array(Stephino_Rpg_Renderer::class, Stephino_Rpg_Renderer::INTERFACE_HTML),
                'data:image/svg+xml;base64,' . base64_encode(
                    file_get_contents(STEPHINO_RPG_ROOT . '/' . Stephino_Rpg::FOLDER_UI_IMG . '/admin-menu.svg')
                )
            );

            // Play game
            add_submenu_page(
                Stephino_Rpg::PLUGIN_SLUG, 
                Stephino_Rpg_Utils_Lingo::getGameName(),
                esc_html__('Play', 'wp-rpg') . ' <span>' . esc_html(Stephino_Rpg_Utils_Lingo::getGameName()) . '</span>',
                'read', // Subscriber
                Stephino_Rpg::PLUGIN_SLUG, 
                array(Stephino_Rpg_Renderer::class, Stephino_Rpg_Renderer::INTERFACE_HTML)
            );

            // Dashboard
            add_submenu_page(
                Stephino_Rpg::PLUGIN_SLUG, 
                Stephino_Rpg_Utils_Lingo::getGameName() . ' - ' . esc_html__('Dashboard', 'wp-rpg'),
                esc_html__('Dashboard', 'wp-rpg'),
                'activate_plugins', // Super-Admin
                Stephino_Rpg::PLUGIN_SLUG . '-' . Stephino_Rpg_Renderer_Html::TEMPLATE_DASHBOARD, 
                array(Stephino_Rpg_Renderer::class, Stephino_Rpg_Renderer::INTERFACE_HTML)
            );
            
            // Themes
            add_submenu_page(
                Stephino_Rpg::PLUGIN_SLUG, 
                Stephino_Rpg_Utils_Lingo::getGameName() . ' - ' . esc_html__('Themes', 'wp-rpg'),
                esc_html__('Themes', 'wp-rpg'),
                'activate_plugins', // Super-Admin
                Stephino_Rpg::PLUGIN_SLUG . '-' . Stephino_Rpg_Renderer_Html::TEMPLATE_THEMES, 
                array(Stephino_Rpg_Renderer::class, Stephino_Rpg_Renderer::INTERFACE_HTML)
            );

            // Game Mechanics
            add_submenu_page(
                Stephino_Rpg::PLUGIN_SLUG, 
                Stephino_Rpg_Utils_Lingo::getGameName() . ' - ' . Stephino_Rpg_Utils_Lingo::getOptionsLabel(),
                Stephino_Rpg_Utils_Lingo::getOptionsLabel(false, true),
                Stephino_Rpg::get()->isDemo() ? 'read' : 'activate_plugins', // Subscriber OR Super-Admin
                Stephino_Rpg::PLUGIN_SLUG . '-' . Stephino_Rpg_Renderer_Html::TEMPLATE_OPTIONS, 
                array(Stephino_Rpg_Renderer::class, Stephino_Rpg_Renderer::INTERFACE_HTML)
            );
        };
        
        // Admin Menu
        add_action('admin_menu', $addMenu);
        
        // Admin Menu - Multisite Network Admin
        add_action('network_admin_menu', function () use(&$addMenu) {
            if (is_multisite()) {
                $pluginKey = plugin_basename(STEPHINO_RPG_ROOT . '/wp-rpg.php');
                if (is_plugin_active_for_network($pluginKey) || is_network_only_plugin($pluginKey)) {
                    $addMenu();
                }
            }
        });
        
        // Admin Bar Menu
        add_action('wp_before_admin_bar_render', function () {
            global $wp_admin_bar;
            if (is_admin_bar_showing()) {
                // Game
                $wp_admin_bar->add_node(array(
                    'id'    => Stephino_Rpg::PLUGIN_SLUG,
                    'title' => '<img class="ab-icon" style="width: 20px; height: 20px; margin-top: 2px;" src="' . esc_url(Stephino_Rpg_Utils_Media::getPluginsUrl() . '/' . Stephino_Rpg::FOLDER_UI_IMG . '/logo.svg') . '" alt=""/>'
                        . esc_html__('Play', 'wp-rpg') . ' <span>' . esc_html(Stephino_Rpg_Utils_Lingo::getGameName()) . '</span>',
                    'href'  => Stephino_Rpg_Utils_Media::getAdminUrl(!is_user_logged_in()),
                ));

                if (Stephino_Rpg_Cache_User::get()->isGameAdmin()) {
                    // Dashboard
                    $wp_admin_bar->add_node(array(
                        'id'     => Stephino_Rpg::PLUGIN_SLUG . '-' . Stephino_Rpg_Renderer_Html::TEMPLATE_DASHBOARD,
                        'title'  => esc_html__('Dashboard', 'wp-rpg'),
                        'href'   => Stephino_Rpg_Utils_Media::getAdminUrl() . '-' . Stephino_Rpg_Renderer_Html::TEMPLATE_DASHBOARD,
                        'parent' => Stephino_Rpg::PLUGIN_SLUG,
                    ));
                    
                    // Themes
                    $wp_admin_bar->add_node(array(
                        'id'     => Stephino_Rpg::PLUGIN_SLUG . '-' . Stephino_Rpg_Renderer_Html::TEMPLATE_THEMES,
                        'title'  => esc_html__('Themes', 'wp-rpg'),
                        'href'   => Stephino_Rpg_Utils_Media::getAdminUrl() . '-' . Stephino_Rpg_Renderer_Html::TEMPLATE_THEMES,
                        'parent' => Stephino_Rpg::PLUGIN_SLUG,
                    ));
                    
                    // Game Mechanics
                    $wp_admin_bar->add_node(array(
                        'id'     => Stephino_Rpg::PLUGIN_SLUG . '-' . Stephino_Rpg_Renderer_Html::TEMPLATE_OPTIONS,
                        'title'  => Stephino_Rpg_Utils_Lingo::getOptionsLabel(false, true),
                        'href'   => Stephino_Rpg_Utils_Media::getAdminUrl() . '-' . Stephino_Rpg_Renderer_Html::TEMPLATE_OPTIONS,
                        'parent' => Stephino_Rpg::PLUGIN_SLUG,
                    ));
                }
            }
        }, 999);
        
        // Notices
        add_action('admin_notices', function() {
            do {
                // The PRO link is missing
                if (!strlen(Stephino_Rpg::PLUGIN_URL_PRO)) {
                    break;
                }

                // Get the cookie version
                $unlockNoticeVersion = isset($_COOKIE) && isset($_COOKIE['stephino-rpg-unlock-notice']) 
                    ? sanitize_text_field(wp_unslash($_COOKIE['stephino-rpg-unlock-notice'])) 
                    : '';

                // Notification shown in the last 28 days for the latest version
                if (!empty($unlockNoticeVersion) && version_compare($unlockNoticeVersion, Stephino_Rpg::PLUGIN_VERSION, '>=' )) {
                    break;
                }

                // Cannot install plugins or plugin unlocked
                if (!current_user_can('install_plugins') || Stephino_Rpg::get()->isPro()) {
                    break;
                }

                // Show the notice
                require_once STEPHINO_RPG_ROOT . '/' . Stephino_Rpg::FOLDER_UI_TPL . '/wordpress/wp-notice.php';
            } while(false);
        });
        
        // Plugin links
        add_filter('plugin_action_links_' . plugin_basename(STEPHINO_RPG_ROOT . '/wp-rpg.php'), function($links) {
            do {
                // Cannot install plugins or plugin unlocked
                if (!current_user_can('install_plugins') || Stephino_Rpg::get()->isPro()) {
                    break;
                }
                
                if (strlen(Stephino_Rpg::PLUGIN_URL_PRO)) {
                    // Prepare the unlock text
                    $unlockText = class_exists('Stephino_Rpg_Pro') && version_compare(Stephino_Rpg_Pro::PLUGIN_VERSION, Stephino_Rpg::PLUGIN_VERSION_PRO) < 0
                        ? sprintf(/* translators: %s: minimum required Pro version. */
                        esc_html__('Upgrade Pro to version %s', 'wp-rpg'), Stephino_Rpg::PLUGIN_VERSION_PRO . '+')
                        : esc_html__('Unlock Game', 'wp-rpg');

                    // Append the install URL
                    $links[] =  '<a target="_blank" href="' . esc_url(Stephino_Rpg::PLUGIN_URL_PRO) . '"><b>' . esc_html($unlockText) . '</b></a>';
                }
            } while(false);
            
            return $links;
        }, 10, 5);
        
        // Login form
        add_action('login_enqueue_scripts', function() {
            if (Stephino_Rpg_Utils_Sanitizer::getLogin()) {
                wp_enqueue_style(
                    Stephino_Rpg::PLUGIN_SLUG . '-wp-login', 
                    Stephino_Rpg_Utils_Media::getPluginsUrl() . '/' . Stephino_Rpg::FOLDER_UI_CSS . '/wordpress/wp-login.css',
                    array(),
                    Stephino_Rpg::PLUGIN_VERSION
                );
                wp_enqueue_script(
                    Stephino_Rpg::PLUGIN_SLUG . '-wp-login', 
                    Stephino_Rpg_Utils_Media::getPluginsUrl() . '/' . Stephino_Rpg::FOLDER_UI_JS . '/wordpress/wp-login.js',
                    array('jquery'),
                    Stephino_Rpg::PLUGIN_VERSION
                );
                wp_localize_script(
                    Stephino_Rpg::PLUGIN_SLUG . '-wp-login', 
                    Stephino_Rpg::PLUGIN_VARNAME . '_data', array(
                        'wp_url'     => esc_url(Stephino_Rpg::PLUGIN_URL_WORDPRESS),
                        'res_url'    => Stephino_Rpg_Utils_Media::getPluginsUrl(),
                        'ajax_url'   => Stephino_Rpg_Utils_Media::getAdminUrl(true, false),
                        'theme_slug' => Stephino_Rpg_Utils_Themes::getActive()->getThemeSlug(),
                        'game_url'   => Stephino_Rpg_Utils_Media::getAdminUrl(),
                        'game_ver'   => Stephino_Rpg_Utils_Media::getPwaVersion(false, false),
                        'game_desc'  => Stephino_Rpg_Config::get()->core()->getDescription(),
                        'game_name'  => Stephino_Rpg_Config::get()->core()->getName(true),
                        'game_lang'  => Stephino_Rpg_Config::lang(),
                        'app_name'   => Stephino_Rpg_Utils_Lingo::getGameName(),
                        'is_demo'    => Stephino_Rpg::get()->isDemo(),
                        'is_pro'     => Stephino_Rpg::get()->isPro(),
                        'i18n'       => array(
                            'label_log_in' => esc_html__('Log In', 'wp-rpg'),
                            'label_or'     => strtoupper(esc_html__('or', 'wp-rpg')),
                        )
                    )
                );
            }
        }, 999);
        
        return $this;
    }
    
    /**
     * Register the AJAX handler
     * 
     * @return Stephino_Rpg_WordPress
     */
    protected function _registerAjax() {
        // AJAX form
        add_action('wp_ajax_nopriv_' . Stephino_Rpg::PLUGIN_VARNAME, array(Stephino_Rpg_Renderer::class, Stephino_Rpg_Renderer::INTERFACE_AJAX));
        add_action('wp_ajax_' . Stephino_Rpg::PLUGIN_VARNAME, array(Stephino_Rpg_Renderer::class, Stephino_Rpg_Renderer::INTERFACE_AJAX));
        
        return $this;
    }
    
    /**
     * Register the Cron actions for Robots
     * 
     * @return Stephino_Rpg_WordPress
     */
    protected function _registerRobotsCron() {
        // Init action
        add_action('init', function() {
            do {
                // Not an AJAX thread
                if (!Stephino_Rpg_Utils_Sanitizer::isAjax()) {
                    break;
                }
                
                // A dialog AJAX request
                if (0 === strpos(strtolower(Stephino_Rpg_Utils_Sanitizer::getMethod()), 'dialog')) {
                    break;
                }
            
                // Run the time-lapse for robots
                Stephino_Rpg_Task_Cron::robots();
                    
                // Store hourly stats
                Stephino_Rpg_Task_Cron::statistics();
            } while(false);
        });
        
        return $this;
    }
    
    
    /**
     * Register shortcodes/Gutenberg blocks/widgets
     * 
     * @return Stephino_Rpg_WordPress
     */
    protected function _registerWidgets() {
        add_action('init', function() {
            /**
             * Embedded game
             */
            $gameRender = function() {
                return '<div data-role="stephino-rpg-embed" style="position:relative;overflow:hidden;">'
                    . '<svg viewBox="0 0 1920 1000" style="display:block;width:100%;position:relative;z-index:0;"></svg>'
                    . sprintf(
                        '<%1$s src="%2$s" allowfullscreen="true" referrerpolicy="same-origin" style="%3$s"></%1$s>',
                            'iframe', 
                            esc_attr(Stephino_Rpg_Utils_Media::getAdminUrl(true, false)),
                            'position:absolute;top:0;left:0;width:100%;height:100%;border:none;z-index:1;background:#23282d;'
                    )
                . '</div>';
            };

            // Register the Gutenberg Script
            wp_register_script(
                'gutenberg-wp-rpg',
                Stephino_Rpg_Utils_Media::getPluginsUrl() . '/' . Stephino_Rpg::FOLDER_UI_JS . '/wordpress/wp-gutenberg.js', 
                array('wp-blocks', 'wp-element', 'wp-editor', 'wp-i18n'),
                Stephino_Rpg::PLUGIN_VERSION
            );
            wp_set_script_translations('gutenberg-wp-rpg', 'wp-rpg');

            // Define the Gutenberg Block
            foreach (array(Stephino_Rpg::PLUGIN_SLUG, Stephino_Rpg::LEGACY_SLUG) as $slug) {
                register_block_type($slug . '/game', array(
                    'editor_script'   => 'gutenberg-wp-rpg',
                    'render_callback' => $gameRender
                ));

                add_shortcode($slug, $gameRender);
            }
        });
        
        return $this;
    }
    
    /**
     * Register the REST API endpoints for this plugin
     * 
     * @return Stephino_Rpg_WordPress
     */
    protected function _registerRestApi() {
        add_action('rest_api_init', function () {
            (new Stephino_Rpg_WordPress_RestApi())->register_routes();
        });
        
        return $this;
    }
}

/*EOF*/