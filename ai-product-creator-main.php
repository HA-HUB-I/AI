<?php
/**
 * Plugin Name: AI Product Creator - Bulgarian Edition
 * Plugin URI: https://yourwebsite.com/ai-product-creator
 * Description: Създавайте WooCommerce продукти с AI-генерирани описания на български език и изображения от интернет базирани на името на продукта.
 * Version: 1.0.3
 * Author: Your Name
 * License: GPL v2 or later
 * Text Domain: ai-product-creator
 * Domain Path: /languages
 * Requires at least: 5.0
 * Tested up to: 6.3
 * WC requires at least: 5.0
 * WC tested up to: 8.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define constants
define('APC_PLUGIN_FILE', __FILE__);
define('APC_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('APC_PLUGIN_URL', plugin_dir_url(__FILE__));
define('APC_PLUGIN_VERSION', '1.0.2');

// Enable debug mode
if (!defined('APC_DEBUG')) {
    define('APC_DEBUG', true);
}

/**
 * CRITICAL: Define helper functions FIRST
 */
if (!function_exists('apc_log')) {
    function apc_log($message, $data = null) {
        if (defined('APC_DEBUG') && APC_DEBUG) {
            $log_message = 'APC Debug: ' . $message;
            if ($data !== null) {
                $log_message .= ' | Data: ' . wp_json_encode($data);
            }
            error_log($log_message);
        }
    }
}

if (!function_exists('apc_error_log')) {
    function apc_error_log($message, $data = null) {
        $log_message = 'APC Error: ' . $message;
        if ($data !== null) {
            $log_message .= ' | Data: ' . wp_json_encode($data);
        }
        error_log($log_message);
    }
}

/**
 * Main AI Product Creator Class
 */
class AI_Product_Creator_Bulgarian_Main {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
        
        add_action('plugins_loaded', array($this, 'init'));
        add_action('init', array($this, 'load_textdomain'));
        add_action('admin_notices', array($this, 'debug_notice'));
        
        add_filter('plugin_action_links_' . plugin_basename(__FILE__), array($this, 'plugin_action_links'));
        
        apc_log('AI Product Creator main class initialized');
    }
    
    public function plugin_action_links($links) {
        $settings_link = '<a href="' . admin_url('admin.php?page=apc-settings') . '">Настройки</a>';
        $create_link = '<a href="' . admin_url('admin.php?page=ai-product-creator') . '">Създай продукт</a>';
        
        array_unshift($links, $settings_link, $create_link);
        return $links;
    }
    
    public function debug_notice() {
        if (!defined('APC_DEBUG') || !APC_DEBUG || !current_user_can('manage_options')) {
            return;
        }
        
        $api_key = get_option('apc_openai_api_key');
        if (empty($api_key)) {
            echo '<div class="notice notice-warning"><p>';
            echo '<strong>🤖 AI Product Creator:</strong> OpenAI API ключът не е настроен. ';
            echo '<a href="' . admin_url('admin.php?page=apc-settings') . '">Настройте го тук</a>';
            echo '</p></div>';
        }
        
        if (!class_exists('WooCommerce')) {
            echo '<div class="notice notice-error"><p>';
            echo '<strong>🤖 AI Product Creator:</strong> WooCommerce не е активен. Плъгинът изисква WooCommerce.';
            echo '</p></div>';
        }
    }
    
    public function init() {
        if (!class_exists('WooCommerce')) {
            add_action('admin_notices', array($this, 'woocommerce_missing_notice'));
            return;
        }
        
        $this->includes();
        $this->init_hooks();
        
        apc_log('Плъгин инициализиран успешно');
    }
    
    public function load_textdomain() {
        load_plugin_textdomain('ai-product-creator', false, dirname(plugin_basename(__FILE__)) . '/languages/');
    }
    
    public function includes() {
        $files = array(
            'includes/class-apc-ai-service-bulgarian.php',
            'includes/class-apc-product-creator-bulgarian.php',
            'includes/class-apc-admin-enhanced.php',
            'includes/class-apc-settings-bulgarian.php',
            'includes/class-apc-woocommerce-integration.php',
        // ✅ НОВИ ФАЙЛОВЕ
        'includes/class-apc-image-search.php',                    // Enhanced версия
        'includes/class-apc-product-description-generator.php',   // Нов
        'includes/class-apc-product-creator-integration.php',     // Нов
            'includes/class-apc-debug-tools.php',
            'includes/apc-hooks-documentation.php'
        );
        
        foreach ($files as $file) {
            $filepath = APC_PLUGIN_DIR . $file;
            if (file_exists($filepath)) {
                require_once $filepath;
                apc_log('Файл зареден', array('file' => $file));
            } else {
                apc_error_log('Липсващ файл', array('file' => $file));
            }
        }
    }
    
public function init_hooks() {
    // Съществуващи инициализации...
    if (class_exists('APC_Admin_Bulgarian')) {
        new APC_Admin_Bulgarian();
    }
    
    if (class_exists('APC_Settings_Bulgarian')) {
        new APC_Settings_Bulgarian();
    }
    
    // ✅ ДОБАВИ ТЕЗИ НОВИ ИНИЦИАЛИЗАЦИИ
    if (class_exists('APC_Admin_Enhanced')) {
        new APC_Admin_Enhanced();
        apc_log('APC_Admin_Enhanced initialized');
    }
    
    if (class_exists('APC_Product_Creator_Integration')) {
        new APC_Product_Creator_Integration();
        apc_log('APC_Product_Creator_Integration initialized');
    }
    
    // Съществуващи...
    if (class_exists('APC_WooCommerce_Integration')) {
        new APC_WooCommerce_Integration();
    }
    
    $this->init_global_functions();
}
    
    private function init_global_functions() {
        if (!function_exists('apc_generate_description')) {
            function apc_generate_description($product_name, $options = array()) {
                try {
                    if (!class_exists('APC_AI_Service_Bulgarian')) {
                        apc_error_log('APC_AI_Service_Bulgarian class not available');
                        return false;
                    }
                    
                    $ai_service = new APC_AI_Service_Bulgarian();
                    return $ai_service->generate_description($product_name, $options);
                } catch (Exception $e) {
                    apc_error_log('Global description generation error', array('error' => $e->getMessage()));
                    return false;
                }
            }
        }
        
        if (!function_exists('apc_create_product')) {
            function apc_create_product($args) {
                try {
                    if (!class_exists('APC_Product_Creator_Bulgarian')) {
                        apc_error_log('APC_Product_Creator_Bulgarian class not available');
                        return false;
                    }
                    
                    $product_creator = new APC_Product_Creator_Bulgarian();
                    return $product_creator->create_product($args);
                } catch (Exception $e) {
                    apc_error_log('Global product creation error', array('error' => $e->getMessage()));
                    return false;
                }
            }
        }
        
        if (!function_exists('apc_update_product_with_ai')) {
            function apc_update_product_with_ai($product_id, $options = array()) {
                try {
                    if (!class_exists('APC_Product_Creator_Bulgarian')) {
                        apc_error_log('APC_Product_Creator_Bulgarian class not available');
                        return false;
                    }
                    
                    $product_creator = new APC_Product_Creator_Bulgarian();
                    return $product_creator->update_product_with_ai($product_id, $options);
                } catch (Exception $e) {
                    apc_error_log('Global product update error', array('error' => $e->getMessage()));
                    return false;
                }
            }
        }
        
        apc_log('Global functions initialized');
    }
    
    public function activate() {
        apc_log('Започва активиране на плъгин');
        
        $this->create_tables();
        $this->set_default_options();
        $this->check_requirements();
        
        flush_rewrite_rules();
        apc_log('Активиране завършено');
    }
    
    public function deactivate() {
        apc_log('Плъгин деактивиран');
        flush_rewrite_rules();
    }
    
    private function create_tables() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'apc_product_generation_log';
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE $table_name (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            product_id bigint(20) DEFAULT NULL,
            product_name varchar(255) NOT NULL,
            description_generated tinyint(1) DEFAULT 0,
            image_found tinyint(1) DEFAULT 0,
            generation_date datetime DEFAULT CURRENT_TIMESTAMP,
            ai_service varchar(50) DEFAULT NULL,
            image_source varchar(255) DEFAULT NULL,
            status varchar(20) DEFAULT 'pending',
            error_message text DEFAULT NULL,
            PRIMARY KEY (id),
            KEY product_id (product_id),
            KEY generation_date (generation_date),
            KEY status (status),
            KEY product_name (product_name)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
        
        $table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$table_name}'") == $table_name;
        
        if ($table_exists) {
            apc_log('База данни създадена успешно');
        } else {
            apc_error_log('Неуспешно създаване на база данни', array('error' => $wpdb->last_error));
        }
    }
    
    private function set_default_options() {
        $default_options = array(
            'apc_openai_api_key' => '',
            'apc_description_template_bg' => 'Генерирай подробно описание на продукта "{product_name}" на български език. Включи характеристики, предимства и целева аудитория. Описанието трябва да е привлекателно за българските потребители и подходящо за онлайн магазин.',
            'apc_max_description_length' => 500,
            'apc_image_sources' => array('unsplash'),
            'apc_auto_publish' => 'no',
            'apc_enable_logging' => 'yes',
            'apc_language' => 'bg',
            'apc_use_bulgarian_prompts' => 'yes',
        );
        
        foreach ($default_options as $key => $value) {
            if (get_option($key) === false) {
                add_option($key, $value);
                apc_log('Опция зададена', array('option' => $key));
            }
        }
    }
    
    private function check_requirements() {
        $requirements = array(
            'php_version' => version_compare(PHP_VERSION, '7.4', '>='),
            'wp_version' => version_compare(get_bloginfo('version'), '5.0', '>='),
            'woocommerce' => class_exists('WooCommerce'),
            'curl' => function_exists('curl_version'),
            'openssl' => extension_loaded('openssl'),
            'json' => function_exists('json_encode'),
            'mbstring' => extension_loaded('mbstring'),
        );
        
        $failed_requirements = array();
        foreach ($requirements as $req => $met) {
            if (!$met) {
                $failed_requirements[] = $req;
                apc_error_log('Неизпълнено изискване', array('requirement' => $req));
            }
        }
        
        if (!empty($failed_requirements)) {
            update_option('apc_failed_requirements', $failed_requirements);
        } else {
            delete_option('apc_failed_requirements');
        }
        
        apc_log('Проверка на изисквания завършена');
    }
    
    public function woocommerce_missing_notice() {
        echo '<div class="notice notice-error">';
        echo '<p><strong>🤖 AI Product Creator:</strong> Този плъгин изисква WooCommerce да е инсталиран и активен.</p>';
        echo '</div>';
    }
}

// Quick debug function for shortcode
function apc_quick_debug_bulgarian() {
    if (!current_user_can('manage_options')) {
        return 'Няма права за достъп';
    }
    
    $output = '<div style="background: #f9f9f9; padding: 20px; margin: 20px 0; border: 1px solid #ddd; font-family: monospace;">';
    $output .= '<h2>🤖 AI Product Creator - Debug</h2>';
    
    // System info
    $output .= '<h3>Система:</h3>';
    $output .= 'PHP: ' . PHP_VERSION . '<br>';
    $output .= 'WordPress: ' . get_bloginfo('version') . '<br>';
    $output .= 'WooCommerce: ' . (defined('WC_VERSION') ? WC_VERSION : 'Не е инсталиран') . '<br>';
    
    // API Key
    $api_key = get_option('apc_openai_api_key');
    $output .= '<h3>API:</h3>';
    $output .= 'OpenAI ключ: ' . (empty($api_key) ? 'Не е настроен' : 'Настроен (' . strlen($api_key) . ' символа)') . '<br>';
    
    // Classes
    $output .= '<h3>Класове:</h3>';
    $classes = array('APC_AI_Service_Bulgarian', 'APC_Product_Creator_Bulgarian', 'APC_Admin_Bulgarian');
    foreach ($classes as $class) {
        $output .= $class . ': ' . (class_exists($class) ? '✅' : '❌') . '<br>';
    }
    
    // Functions
    $output .= '<h3>Функции:</h3>';
    $functions = array('apc_generate_description', 'apc_create_product', 'apc_update_product_with_ai');
    foreach ($functions as $function) {
        $output .= $function . ': ' . (function_exists($function) ? '✅' : '❌') . '<br>';
    }
    
    $output .= '</div>';
    return $output;
}

// Manual test function
function apc_manual_test_bulgarian() {
    if (!current_user_can('manage_options')) {
        return 'Няма права';
    }
    
    try {
        if (class_exists('APC_AI_Service_Bulgarian')) {
            $ai_service = new APC_AI_Service_Bulgarian();
            $description = $ai_service->generate_description('Тестов продукт');
            return 'УСПЕХ: ' . $description;
        } else {
            return 'ГРЕШКА: Класът не е намерен';
        }
    } catch (Exception $e) {
        return 'ГРЕШКА: ' . $e->getMessage();
    }
}

// Add shortcodes
add_shortcode('apc_debug', 'apc_quick_debug_bulgarian');
add_shortcode('apc_test', 'apc_manual_test_bulgarian');

// Get plugin stats
function apc_get_plugin_stats() {
    global $wpdb;
    
    $table_name = $wpdb->prefix . 'apc_product_generation_log';
    $table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$table_name}'") == $table_name;
    
    if (!$table_exists) {
        return array('total_generations' => 0, 'successful' => 0, 'failed' => 0, 'today' => 0);
    }
    
    $stats = $wpdb->get_row("
        SELECT 
            COUNT(*) as total_generations,
            SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as successful,
            SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed,
            SUM(CASE WHEN DATE(generation_date) = CURDATE() THEN 1 ELSE 0 END) as today
        FROM {$table_name}
    ", ARRAY_A);
    
    return $stats ?: array('total_generations' => 0, 'successful' => 0, 'failed' => 0, 'today' => 0);
}

// Dashboard widget
function apc_add_dashboard_widget() {
    if (current_user_can('manage_woocommerce')) {
        wp_add_dashboard_widget(
            'apc_stats_widget',
            '🤖 AI Product Creator - Статистики',
            'apc_dashboard_widget_display'
        );
    }
}

function apc_dashboard_widget_display() {
    $stats = apc_get_plugin_stats();
    
    echo '<div class="apc-dashboard-widget">';
    echo '<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">';
    echo '<div style="text-align: center; padding: 10px; background: #f0f6fc; border-radius: 4px;">';
    echo '<div style="font-size: 24px; font-weight: bold; color: #0073aa;">' . $stats['total_generations'] . '</div>';
    echo '<div style="font-size: 12px; color: #666;">Общо генерирани</div>';
    echo '</div>';
    echo '<div style="text-align: center; padding: 10px; background: #f0f6fc; border-radius: 4px;">';
    echo '<div style="font-size: 24px; font-weight: bold; color: #00a32a;">' . $stats['successful'] . '</div>';
    echo '<div style="font-size: 12px; color: #666;">Успешни</div>';
    echo '</div>';
    echo '</div>';
    
    echo '<div style="text-align: center; margin-bottom: 15px;">';
    echo '<strong>Днес: ' . $stats['today'] . ' генерирани</strong>';
    echo '</div>';
    
    echo '<div>';
    echo '<a href="' . admin_url('admin.php?page=ai-product-creator') . '" class="button button-primary" style="margin-right: 5px;">📝 Създай продукт</a>';
    echo '<a href="' . admin_url('admin.php?page=apc-settings') . '" class="button button-secondary">⚙️ Настройки</a>';
    echo '</div>';
    
    if ($stats['failed'] > 0) {
        echo '<div style="margin-top: 10px; padding: 8px; background: #fcf2f2; border-left: 4px solid #dc3232; font-size: 12px;">';
        echo '<strong>Внимание:</strong> ' . $stats['failed'] . ' неуспешни генерирания.';
        echo '</div>';
    }
    
    echo '</div>';
}

// Admin bar menu
function apc_add_admin_bar_menu($wp_admin_bar) {
    if (!current_user_can('manage_woocommerce')) {
        return;
    }
    
    $wp_admin_bar->add_node(array(
        'id' => 'apc-menu',
        'title' => '🤖 AI Products',
        'href' => admin_url('admin.php?page=ai-product-creator'),
    ));
    
    $wp_admin_bar->add_node(array(
        'id' => 'apc-create',
        'parent' => 'apc-menu',
        'title' => '📝 Създай продукт',
        'href' => admin_url('admin.php?page=ai-product-creator'),
    ));
    
    $wp_admin_bar->add_node(array(
        'id' => 'apc-settings',
        'parent' => 'apc-menu',
        'title' => '⚙️ Настройки',
        'href' => admin_url('admin.php?page=apc-settings'),
    ));
}

// AJAX test endpoint
function apc_ajax_quick_test() {
    if (!check_ajax_referer('apc_nonce', 'nonce', false)) {
        wp_send_json_error('Невалиден nonce');
        return;
    }
    
    if (!current_user_can('manage_options')) {
        wp_send_json_error('Няма права');
        return;
    }
    
    try {
        if (class_exists('APC_AI_Service_Bulgarian')) {
            $ai_service = new APC_AI_Service_Bulgarian();
            $result = $ai_service->test_api_connection();
            
            if ($result === true) {
                wp_send_json_success('API връзка успешна!');
            } else {
                wp_send_json_error('API тест неуспешен: ' . $result);
            }
        } else {
            wp_send_json_error('Класът не е намерен');
        }
    } catch (Exception $e) {
        wp_send_json_error($e->getMessage());
    }
}

// Hook everything
add_action('wp_dashboard_setup', 'apc_add_dashboard_widget');
add_action('admin_bar_menu', 'apc_add_admin_bar_menu', 100);
add_action('wp_ajax_apc_quick_test_bg', 'apc_ajax_quick_test');

// Initialize the plugin
try {
    AI_Product_Creator_Bulgarian_Main::get_instance();
    apc_log('Plugin main instance created successfully');
} catch (Exception $e) {
    apc_error_log('Failed to initialize plugin', array('error' => $e->getMessage()));
    
    add_action('admin_notices', function() use ($e) {
        echo '<div class="notice notice-error">';
        echo '<p><strong>🤖 AI Product Creator Грешка:</strong> ' . esc_html($e->getMessage()) . '</p>';
        echo '</div>';
    });
}