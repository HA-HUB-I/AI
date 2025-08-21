<?php
/**
 * Admin Interface for AI Product Creator - Bulgarian Edition
 * 
 * @package AI_Product_Creator
 * @since 1.0.2
 */

if (!defined('ABSPATH')) {
    exit;
}

class APC_Admin_Bulgarian {
    
    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        
        // AJAX actions
        add_action('wp_ajax_apc_generate_description', array($this, 'ajax_generate_description'));
        add_action('wp_ajax_apc_test_api', array($this, 'ajax_test_api'));
        add_action('wp_ajax_apc_create_product', array($this, 'ajax_create_product'));
        
        // Meta boxes
        add_action('add_meta_boxes', array($this, 'add_product_meta_boxes'));
        
        apc_log('APC_Admin_Bulgarian initialized');
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_menu_page(
            __('AI Product Creator', 'ai-product-creator'),
            __('AI Products', 'ai-product-creator'),
            'manage_woocommerce',
            'ai-product-creator',
            array($this, 'admin_page'),
            'dashicons-robot',
            56
        );
        
        add_submenu_page(
            'ai-product-creator',
            __('Settings', 'ai-product-creator'),
            __('Settings', 'ai-product-creator'),
            'manage_options',
            'apc-settings',
            array($this, 'settings_page')
        );
    }
    
    /**
     * Enqueue admin scripts
     */
    public function enqueue_admin_scripts($hook) {
        if (strpos($hook, 'ai-product-creator') === false && $hook !== 'post.php' && $hook !== 'post-new.php') {
            return;
        }
        
        // Create assets if they don't exist
        $this->create_admin_assets();
        
        wp_enqueue_script(
            'apc-admin-script',
            APC_PLUGIN_URL . 'assets/js/admin.js',
            array('jquery'),
            APC_PLUGIN_VERSION,
            true
        );
        
        wp_enqueue_style(
            'apc-admin-style',
            APC_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            APC_PLUGIN_VERSION
        );
        
        wp_localize_script('apc-admin-script', 'apc_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('apc_nonce'),
            'strings' => array(
                'generating' => __('Генерира...', 'ai-product-creator'),
                'error' => __('Възникна грешка', 'ai-product-creator'),
                'success' => __('Успешно!', 'ai-product-creator'),
            )
        ));
    }
    
    /**
     * Create admin assets if missing
     */
    private function create_admin_assets() {
        $js_dir = APC_PLUGIN_DIR . 'assets/js/';
        $css_dir = APC_PLUGIN_DIR . 'assets/css/';
        
        // Create directories
        if (!file_exists($js_dir)) {
            wp_mkdir_p($js_dir);
        }
        if (!file_exists($css_dir)) {
            wp_mkdir_p($css_dir);
        }
        
        // Create admin.js
        $js_file = $js_dir . 'admin.js';
        if (!file_exists($js_file)) {
            $js_content = $this->get_default_js();
            file_put_contents($js_file, $js_content);
        }
        
        // Create admin.css
        $css_file = $css_dir . 'admin.css';
        if (!file_exists($css_file)) {
            $css_content = $this->get_default_css();
            file_put_contents($css_file, $css_content);
        }
    }
    
    /**
     * Get default JavaScript content
     */
    private function get_default_js() {
        return 'jQuery(document).ready(function($) {
    "use strict";
    
    // Test API button
    $("#apc-test-api").on("click", function() {
        var $btn = $(this);
        var originalText = $btn.text();
        
        $btn.prop("disabled", true).text("Тества...");
        
        $.post(apc_ajax.ajax_url, {
            action: "apc_test_api",
            nonce: apc_ajax.nonce
        })
        .done(function(response) {
            if (response.success) {
                $("#api-test-result").html("<span style=\"color: green;\">✓ " + response.data.message + "</span>");
            } else {
                $("#api-test-result").html("<span style=\"color: red;\">✗ " + response.data.message + "</span>");
            }
        })
        .fail(function() {
            $("#api-test-result").html("<span style=\"color: red;\">✗ Тестът неуспешен</span>");
        })
        .always(function() {
            $btn.prop("disabled", false).text(originalText);
        });
    });
    
    // Generate description
    $("#apc-generate-description").on("click", function() {
        var $btn = $(this);
        var productName = $("#product_name").val() || $("#title").val();
        
        if (!productName) {
            alert("Името на продукта е задължително");
            return;
        }
        
        $btn.prop("disabled", true).text("Генерира...");
        
        $.post(apc_ajax.ajax_url, {
            action: "apc_generate_description",
            nonce: apc_ajax.nonce,
            product_name: productName
        })
        .done(function(response) {
            if (response.success) {
                $("#description-preview").html("<div style=\"background: #f9f9f9; padding: 15px; border: 1px solid #ddd; margin: 10px 0;\">" + response.data.description + "</div>");
                alert("Описанието е генерирано успешно!");
            } else {
                alert("Грешка: " + response.data.message);
            }
        })
        .fail(function() {
            alert("Неуспешно генериране на описание");
        })
        .always(function() {
            $btn.prop("disabled", false).text("Генерирай описание");
        });
    });
    
    // Create product
    $("#apc-create-product").on("click", function() {
        var $btn = $(this);
        var productName = $("#product_name").val();
        
        if (!productName) {
            alert("Името на продукта е задължително");
            return;
        }
        
        $btn.prop("disabled", true).text("Създава...");
        
        $.post(apc_ajax.ajax_url, {
            action: "apc_create_product",
            nonce: apc_ajax.nonce,
            product_name: productName,
            generate_description: $("#generate_description").is(":checked") ? 1 : 0,
            search_image: $("#search_image").is(":checked") ? 1 : 0,
            auto_publish: $("#auto_publish").is(":checked") ? 1 : 0,
            product_category: $("#product_category").val(),
            product_price: $("#product_price").val()
        })
        .done(function(response) {
            if (response.success) {
                alert("Продуктът е създаден успешно!");
                if (response.data.edit_url) {
                    window.location.href = response.data.edit_url;
                }
            } else {
                alert("Грешка: " + response.data.message);
            }
        })
        .fail(function() {
            alert("Неуспешно създаване на продукт");
        })
        .always(function() {
            $btn.prop("disabled", false).text("Създай продукт");
        });
    });
});';
    }
    
    /**
     * Get default CSS content
     */
    private function get_default_css() {
        return '.apc-admin-container {
    max-width: 1200px;
    margin: 20px 0;
}

.apc-form-container {
    background: #fff;
    padding: 20px;
    border: 1px solid #ccd0d4;
    box-shadow: 0 1px 1px rgba(0,0,0,.04);
}

.apc-debug-info {
    background: #fff3cd;
    border: 1px solid #ffeaa7;
    border-radius: 4px;
    padding: 15px;
    margin: 15px 0;
}

#api-test-result {
    margin-top: 10px;
    padding: 10px;
    border-radius: 3px;
}

#description-preview {
    margin-top: 15px;
}

.apc-notice {
    padding: 12px;
    margin: 15px 0;
    border-left: 4px solid #0073aa;
    background: #fff;
}

.apc-notice.error {
    border-left-color: #dc3232;
}

.apc-notice.success {
    border-left-color: #46b450;
}';
    }
    
    /**
     * Main admin page
     */
    public function admin_page() {
        // Handle debug parameter
        if (isset($_GET['debug']) && $_GET['debug'] == '1') {
            echo '<div class="wrap">';
            echo '<h1>AI Product Creator - Debug Information</h1>';
            echo apc_quick_debug_bulgarian();
            echo '</div>';
            return;
        }
        
        echo '<div class="wrap">';
        echo '<h1>' . __('AI Product Creator', 'ai-product-creator') . '</h1>';
        
        if (defined('APC_DEBUG') && APC_DEBUG) {
            echo '<div class="apc-debug-info">';
            echo '<strong>Debug Mode Active</strong> - Проверете логовете в wp-content/debug.log<br>';
            echo '<a href="?page=ai-product-creator&debug=1">Покажи Debug информация</a>';
            echo '</div>';
        }
        
        echo '<div class="apc-admin-container">';
        echo '<div class="apc-form-container">';
        echo '<h2>' . __('Създай нов продукт', 'ai-product-creator') . '</h2>';
        
        echo '<form id="apc-product-form" method="post">';
        wp_nonce_field('apc_create_product', 'apc_nonce');
        
        echo '<table class="form-table">';
        echo '<tr>';
        echo '<th scope="row"><label for="product_name">' . __('Име на продукта', 'ai-product-creator') . '</label></th>';
        echo '<td>';
        echo '<input type="text" id="product_name" name="product_name" class="regular-text" required />';
        echo '<p class="description">' . __('Въведете името на продукта за генериране на описание.', 'ai-product-creator') . '</p>';
        echo '</td>';
        echo '</tr>';
        
        echo '<tr>';
        echo '<th scope="row">' . __('Опции', 'ai-product-creator') . '</th>';
        echo '<td>';
        echo '<fieldset>';
        echo '<label><input type="checkbox" id="generate_description" name="generate_description" value="1" checked /> ' . __('Генерирай AI описание', 'ai-product-creator') . '</label><br />';
        echo '<label><input type="checkbox" id="search_image" name="search_image" value="1" /> ' . __('Търси изображение', 'ai-product-creator') . '</label><br />';
        echo '<label><input type="checkbox" id="auto_publish" name="auto_publish" value="1" /> ' . __('Автоматично публикуване', 'ai-product-creator') . '</label>';
        echo '</fieldset>';
        echo '</td>';
        echo '</tr>';
        
        echo '<tr>';
        echo '<th scope="row"><label for="product_category">' . __('Категория', 'ai-product-creator') . '</label></th>';
        echo '<td>';
        
        $categories = get_terms(array(
            'taxonomy' => 'product_cat',
            'hide_empty' => false,
        ));
        
        if (!empty($categories)) {
            echo '<select name="product_category" id="product_category">';
            echo '<option value="">' . __('Изберете категория', 'ai-product-creator') . '</option>';
            foreach ($categories as $category) {
                echo '<option value="' . esc_attr($category->term_id) . '">' . esc_html($category->name) . '</option>';
            }
            echo '</select>';
        } else {
            echo '<input type="text" name="new_category" placeholder="' . __('Въведете нова категория', 'ai-product-creator') . '" />';
        }
        echo '</td>';
        echo '</tr>';
        
        echo '<tr>';
        echo '<th scope="row"><label for="product_price">' . __('Цена', 'ai-product-creator') . '</label></th>';
        echo '<td>';
        echo '<input type="number" id="product_price" name="product_price" step="0.01" class="small-text" />';
        echo '<p class="description">' . __('Оставете празно за създаване без цена.', 'ai-product-creator') . '</p>';
        echo '</td>';
        echo '</tr>';
        
        echo '</table>';
        
        echo '<div id="description-preview"></div>';
        
        echo '<p class="submit">';
        echo '<button type="button" id="apc-generate-description" class="button button-secondary">' . __('Генерирай описание', 'ai-product-creator') . '</button> ';
        echo '<button type="button" id="apc-create-product" class="button button-primary">' . __('Създай продукт', 'ai-product-creator') . '</button>';
        echo '</p>';
        
        echo '</form>';
        
        // Quick Tests
        echo '<div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #ddd;">';
        echo '<h3>Бързи тестове</h3>';
        echo '<p><button type="button" id="apc-test-api" class="button button-secondary">Тествай OpenAI API</button></p>';
        echo '<div id="api-test-result"></div>';
        
        echo '<p style="margin-top: 15px;"><strong>Shortcuts:</strong><br>';
        echo '• <code>[apc_debug]</code> - Покажи debug информация<br>';
        echo '• <code>[apc_test]</code> - Тествай API ръчно</p>';
        echo '</div>';
        
        echo '</div>';
        echo '</div>';
        echo '</div>';
    }
    
    /**
     * Settings page
     */
    public function settings_page() {
        if (isset($_POST['submit'])) {
            check_admin_referer('apc_settings', 'apc_settings_nonce');
            
            update_option('apc_openai_api_key', sanitize_text_field($_POST['openai_api_key']));
            update_option('apc_description_template_bg', sanitize_textarea_field($_POST['description_template']));
            update_option('apc_max_description_length', intval($_POST['max_description_length']));
            
            echo '<div class="notice notice-success"><p>Настройките са запазени!</p></div>';
        }
        
        $api_key = get_option('apc_openai_api_key', '');
        $template = get_option('apc_description_template_bg', 'Генерирай подробно описание на продукта "{product_name}" на български език. Включи характеристики, предимства и целева аудитория.');
        $max_length = get_option('apc_max_description_length', 500);
        
        echo '<div class="wrap">';
        echo '<h1>' . __('AI Product Creator Настройки', 'ai-product-creator') . '</h1>';
        
        echo '<form method="post" action="">';
        wp_nonce_field('apc_settings', 'apc_settings_nonce');
        
        echo '<table class="form-table">';
        echo '<tr>';
        echo '<th scope="row"><label for="openai_api_key">' . __('OpenAI API ключ', 'ai-product-creator') . '</label></th>';
        echo '<td>';
        echo '<input type="password" id="openai_api_key" name="openai_api_key" value="' . esc_attr($api_key) . '" class="regular-text" />';
        echo '<button type="button" id="apc-test-api" class="button button-secondary" style="margin-left: 10px;">Тествай връзката</button>';
        echo '<p class="description">Вземете API ключ от <a href="https://platform.openai.com/api-keys" target="_blank">OpenAI Platform</a></p>';
        echo '<div id="api-test-result"></div>';
        echo '</td>';
        echo '</tr>';
        
        echo '<tr>';
        echo '<th scope="row"><label for="description_template">' . __('Шаблон за описание', 'ai-product-creator') . '</label></th>';
        echo '<td>';
        echo '<textarea id="description_template" name="description_template" rows="4" class="large-text">' . esc_textarea($template) . '</textarea>';
        echo '<p class="description">Използвайте {product_name} като placeholder за името на продукта.</p>';
        echo '</td>';
        echo '</tr>';
        
        echo '<tr>';
        echo '<th scope="row"><label for="max_description_length">' . __('Максимална дължина на описанието', 'ai-product-creator') . '</label></th>';
        echo '<td>';
        echo '<input type="number" id="max_description_length" name="max_description_length" value="' . esc_attr($max_length) . '" class="small-text" min="100" max="2000" />';
        echo '<p class="description">Максимален брой символи за генерираните описания (100-2000).</p>';
        echo '</td>';
        echo '</tr>';
        
        echo '</table>';
        
        submit_button();
        echo '</form>';
        
        if (defined('APC_DEBUG') && APC_DEBUG) {
            echo '<div style="margin-top: 30px;">';
            echo '<h2>Debug информация</h2>';
            echo apc_quick_debug_bulgarian();
            echo '</div>';
        }
        
        echo '</div>';
    }
    
    /**
     * AJAX: Generate description
     */
    public function ajax_generate_description() {
        apc_log('AJAX generate description called');
        
        if (!check_ajax_referer('apc_nonce', 'nonce', false)) {
            apc_error_log('Invalid nonce in generate description');
            wp_send_json_error(array('message' => 'Security check failed'));
        }
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error(array('message' => 'Insufficient permissions'));
        }
        
        $product_name = isset($_POST['product_name']) ? sanitize_text_field($_POST['product_name']) : '';
        
        if (empty($product_name)) {
            wp_send_json_error(array('message' => 'Product name is required'));
        }
        
        try {
            if (!class_exists('APC_AI_Service_Bulgarian')) {
                wp_send_json_error(array('message' => 'AI Service class not found'));
                return;
            }
            
            $ai_service = new APC_AI_Service_Bulgarian();
            $description = $ai_service->generate_description($product_name);
            
            wp_send_json_success(array(
                'description' => $description,
                'message' => 'Description generated successfully'
            ));
            
        } catch (Exception $e) {
            apc_error_log('Generate description error', array('error' => $e->getMessage()));
            wp_send_json_error(array('message' => $e->getMessage()));
        }
    }
    
    /**
     * AJAX: Test API
     */
    public function ajax_test_api() {
        apc_log('AJAX test API called');
        
        if (!check_ajax_referer('apc_nonce', 'nonce', false)) {
            wp_send_json_error(array('message' => 'Security check failed'));
        }
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'Insufficient permissions'));
        }
        
        try {
            if (!class_exists('APC_AI_Service_Bulgarian')) {
                wp_send_json_error(array('message' => 'AI Service class not found'));
                return;
            }
            
            $ai_service = new APC_AI_Service_Bulgarian();
            $result = $ai_service->test_api_connection();
            
            if ($result === true) {
                wp_send_json_success(array('message' => 'OpenAI API връзката е успешна!'));
            } else {
                wp_send_json_error(array('message' => $result));
            }
        } catch (Exception $e) {
            apc_error_log('Test API error', array('error' => $e->getMessage()));
            wp_send_json_error(array('message' => $e->getMessage()));
        }
    }
    
    /**
     * AJAX: Create product
     */
    public function ajax_create_product() {
        if (!check_ajax_referer('apc_nonce', 'nonce', false)) {
            wp_send_json_error(array('message' => 'Security check failed'));
        }
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error(array('message' => 'Insufficient permissions'));
        }
        
        $product_name = isset($_POST['product_name']) ? sanitize_text_field($_POST['product_name']) : '';
        
        if (empty($product_name)) {
            wp_send_json_error(array('message' => 'Product name is required'));
        }
        
        try {
            if (!class_exists('APC_Product_Creator_Bulgarian')) {
                wp_send_json_error(array('message' => 'Product Creator class not found'));
                return;
            }
            
            $args = array(
                'name' => $product_name,
                'generate_description' => !empty($_POST['generate_description']),
                'search_image' => !empty($_POST['search_image']),
                'auto_publish' => !empty($_POST['auto_publish']),
                'category' => sanitize_text_field($_POST['product_category']),
                'price' => floatval($_POST['product_price']),
            );
            
            $product_creator = new APC_Product_Creator_Bulgarian();
            $product_id = $product_creator->create_product($args);
            
            wp_send_json_success(array(
                'product_id' => $product_id,
                'edit_url' => admin_url('post.php?post=' . $product_id . '&action=edit'),
                'message' => 'Продуктът е създаден успешно!'
            ));
            
        } catch (Exception $e) {
            apc_error_log('Create product error', array('error' => $e->getMessage()));
            wp_send_json_error(array('message' => $e->getMessage()));
        }
    }
    
    /**
     * Add meta boxes
     */
    public function add_product_meta_boxes() {
        add_meta_box(
            'apc-product-actions',
            __('🤖 AI Product Actions', 'ai-product-creator'),
            array($this, 'product_meta_box_callback'),
            'product',
            'side',
            'default'
        );
    }
    
    /**
     * Meta box callback
     */
    public function product_meta_box_callback($post) {
        echo '<div class="apc-meta-box">';
        echo '<p><button type="button" class="button" id="apc-generate-description">Генерирай AI описание</button></p>';
        echo '<div id="description-preview"></div>';
        echo '</div>';
    }
}