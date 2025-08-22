<?php
/**
 * Enhanced Admin Integration for AI Product Creator
 * 
 * @package AI_Product_Creator
 * @since 1.0.3
 */

if (!defined('ABSPATH')) {
    exit;
}

class APC_Admin_Enhanced {
    
    public function __construct() {
        add_action('admin_menu', array($this, 'add_enhanced_menu'), 20);
        add_action('admin_init', array($this, 'register_enhanced_settings'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_enhanced_scripts'));
        
        // Add AJAX handlers
        add_action('wp_ajax_apc_test_enhanced', array($this, 'ajax_test_enhanced'));
        add_action('wp_ajax_apc_search_images', array($this, 'ajax_search_images'));
        add_action('wp_ajax_apc_generate_description', array($this, 'ajax_generate_description'));
        add_action('wp_ajax_apc_create_complete_product', array($this, 'ajax_create_complete_product'));
        add_action('wp_ajax_apc_test_image_search', array($this, 'ajax_test_image_search'));
        
        apc_log('APC_Admin_Enhanced initialized');
    }
    
    /**
     * Add enhanced admin menu
     */
    public function add_enhanced_menu() {
        // Добави enhanced creator като подменю
        add_submenu_page(
            'ai-product-creator',
            __('Enhanced Creator', 'ai-product-creator'),
            __('🚀 Enhanced Creator', 'ai-product-creator'),
            'manage_woocommerce',
            'apc-enhanced-creator',
            array($this, 'render_enhanced_creator_page')
        );
        
        // Добави настройки за изображения
        add_submenu_page(
            'ai-product-creator',
            __('Image Search Settings', 'ai-product-creator'),
            __('🖼️ Image Search', 'ai-product-creator'),
            'manage_options',
            'apc-image-settings',
            array($this, 'render_image_settings_page')
        );
    }
    
    /**
     * Register enhanced settings
     */
    public function register_enhanced_settings() {
        // Google Images API settings
        register_setting('apc_enhanced_settings', 'apc_google_api_key', array(
            'sanitize_callback' => 'sanitize_text_field'
        ));
        
        register_setting('apc_enhanced_settings', 'apc_google_search_engine_id', array(
            'sanitize_callback' => 'sanitize_text_field'
        ));
        
        // Bing Images API settings
        register_setting('apc_enhanced_settings', 'apc_bing_api_key', array(
            'sanitize_callback' => 'sanitize_text_field'
        ));
        
        // Enhanced image search options
        register_setting('apc_enhanced_settings', 'apc_enhanced_image_sources', array(
            'sanitize_callback' => array($this, 'sanitize_image_sources'),
            'default' => array('unsplash', 'google')
        ));
        
        register_setting('apc_enhanced_settings', 'apc_images_per_source', array(
            'sanitize_callback' => 'absint',
            'default' => 6
        ));
        
        register_setting('apc_enhanced_settings', 'apc_prefer_free_license', array(
            'sanitize_callback' => array($this, 'sanitize_boolean'),
            'default' => true
        ));
        
        register_setting('apc_enhanced_settings', 'apc_enable_watermark_detection', array(
            'sanitize_callback' => array($this, 'sanitize_boolean'),
            'default' => true
        ));
        
        // AI Description settings
        register_setting('apc_enhanced_settings', 'apc_ai_service', array(
            'sanitize_callback' => 'sanitize_text_field',
            'default' => 'openai'
        ));
        
        register_setting('apc_enhanced_settings', 'apc_claude_api_key', array(
            'sanitize_callback' => 'sanitize_text_field'
        ));
        
        register_setting('apc_enhanced_settings', 'apc_gemini_api_key', array(
            'sanitize_callback' => 'sanitize_text_field'
        ));
    }
    
    /**
     * Sanitize image sources
     */
    public function sanitize_image_sources($sources) {
        if (!is_array($sources)) {
            return array('unsplash');
        }
        
        $valid_sources = array('unsplash', 'google', 'bing', 'pixabay', 'pexels');
        return array_intersect($sources, $valid_sources);
    }
    
    /**
     * Sanitize boolean
     */
    public function sanitize_boolean($value) {
        return !empty($value);
    }
    
    /**
     * Enqueue enhanced scripts
     */
    public function enqueue_enhanced_scripts($hook) {
        if (strpos($hook, 'apc-enhanced') === false) {
            return;
        }
        
        // Create files if they don't exist
        $this->ensure_assets_exist();
        
        wp_enqueue_script(
            'apc-enhanced-admin',
            APC_PLUGIN_URL . 'assets/js/integration.js',
            array('jquery'),
            APC_PLUGIN_VERSION . '-' . time(), // Force reload during development
            true
        );
        
        wp_enqueue_style(
            'apc-enhanced-admin',
            APC_PLUGIN_URL . 'assets/css/integration.css',
            array(),
            APC_PLUGIN_VERSION . '-' . time(), // Force reload during development
        );
        
        wp_localize_script('apc-enhanced-admin', 'apcEnhanced', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('apc_enhanced_nonce'),
            'strings' => array(
                'searching_images' => __('Търсене на изображения...', 'ai-product-creator'),
                'generating_description' => __('Генериране на описание...', 'ai-product-creator'),
                'creating_product' => __('Създаване на продукт...', 'ai-product-creator'),
                'success' => __('Успешно!', 'ai-product-creator'),
                'error' => __('Грешка!', 'ai-product-creator'),
            )
        ));
        
        // Debug info
        apc_log('Enhanced scripts enqueued', array(
            'js_url' => APC_PLUGIN_URL . 'assets/js/integration.js',
            'css_url' => APC_PLUGIN_URL . 'assets/css/integration.css',
            'js_exists' => file_exists(APC_PLUGIN_DIR . 'assets/js/integration.js'),
            'css_exists' => file_exists(APC_PLUGIN_DIR . 'assets/css/integration.css')
        ));
    }
    
    /**
     * Ensure asset files exist
     */
    private function ensure_assets_exist() {
        $js_dir = APC_PLUGIN_DIR . 'assets/js/';
        $css_dir = APC_PLUGIN_DIR . 'assets/css/';
        
        // Create directories
        if (!file_exists($js_dir)) {
            wp_mkdir_p($js_dir);
        }
        if (!file_exists($css_dir)) {
            wp_mkdir_p($css_dir);
        }
        
        // Create integration.js if missing
        $js_file = $js_dir . 'integration.js';
        if (!file_exists($js_file)) {
            file_put_contents($js_file, $this->get_integration_js_content());
            apc_log('Created integration.js file');
        }
        
        // Create integration.css if missing  
        $css_file = $css_dir . 'integration.css';
        if (!file_exists($css_file)) {
            file_put_contents($css_file, $this->get_integration_css_content());
            apc_log('Created integration.css file');
        }
    }
    
    /**
     * Get integration.js content
     */
    private function get_integration_js_content() {
        return '
console.log("APC Integration JS Loaded");

var APC = {
    init: function() {
        console.log("APC Enhanced Creator Initialized");
        this.renderInterface();
        this.bindEvents();
    },
    
    renderInterface: function() {
        var container = jQuery("#apc-enhanced-creator-container");
        if (container.length === 0) return;
        
        container.html(`
            <div class="apc-creator-interface">
                <h3>✨ Enhanced Creator Ready</h3>
                <div class="apc-form-group">
                    <label for="product-name">Име на продукта:</label>
                    <input type="text" id="product-name" class="apc-input" placeholder="напр. Безжични слушалки">
                </div>
                <button type="button" id="search-images-btn" class="apc-btn apc-btn-primary">🔍 Търси изображения</button>
                <div id="results-area" style="margin-top: 20px;"></div>
            </div>
        `);
    },
    
    bindEvents: function() {
        jQuery(document).on("click", "#search-images-btn", function() {
            var productName = jQuery("#product-name").val();
            if (!productName) {
                alert("Моля въведете име на продукта");
                return;
            }
            
            jQuery("#results-area").html("<p>🔍 Търсене...</p>");
            
            // Test AJAX call
            jQuery.post(apcEnhanced.ajax_url, {
                action: "apc_test_enhanced",
                product_name: productName,
                nonce: apcEnhanced.nonce
            })
            .done(function(response) {
                if (response.success) {
                    jQuery("#results-area").html("<p style=\"color: green;\">✅ Връзката работи! " + response.data.message + "</p>");
                } else {
                    jQuery("#results-area").html("<p style=\"color: red;\">❌ Грешка: " + response.data.message + "</p>");
                }
            })
            .fail(function() {
                jQuery("#results-area").html("<p style=\"color: red;\">❌ AJAX грешка</p>");
            });
        });
    }
};

jQuery(document).ready(function() {
    if (jQuery("#apc-enhanced-creator-container").length > 0) {
        APC.init();
    }
});
        ';
    }
    
    /**
     * Get integration.css content
     */
    private function get_integration_css_content() {
        return '
.apc-creator-interface {
    background: white;
    padding: 20px;
    border: 1px solid #ddd;
    border-radius: 8px;
    max-width: 600px;
}

.apc-form-group {
    margin-bottom: 15px;
}

.apc-form-group label {
    display: block;
    font-weight: bold;
    margin-bottom: 5px;
}

.apc-input {
    width: 100%;
    padding: 10px;
    border: 2px solid #ddd;
    border-radius: 4px;
    font-size: 14px;
}

.apc-input:focus {
    border-color: #007cba;
    outline: none;
}

.apc-btn {
    padding: 12px 20px;
    border: none;
    border-radius: 4px;
    font-weight: bold;
    cursor: pointer;
    transition: all 0.3s ease;
}

.apc-btn-primary {
    background: #007cba;
    color: white;
}

.apc-btn-primary:hover {
    background: #005a8b;
}
        ';
    }
    
    /**
     * Render enhanced creator page
     */
    public function render_enhanced_creator_page() {
        ?>
        <div class="wrap">
            <h1><?php _e('🚀 Enhanced AI Product Creator', 'ai-product-creator'); ?></h1>
            
            <div class="notice notice-info">
                <p><?php _e('Усъвършенствана версия с подобрено търсене на изображения и AI възможности.', 'ai-product-creator'); ?></p>
            </div>
            
            <!-- Debug Info -->
            <?php if (defined('APC_DEBUG') && APC_DEBUG): ?>
            <div class="notice notice-warning">
                <p><strong>Debug Info:</strong></p>
                <ul>
                    <li>JS файл съществува: <?php echo file_exists(APC_PLUGIN_DIR . 'assets/js/integration.js') ? '✅' : '❌'; ?></li>
                    <li>CSS файл съществува: <?php echo file_exists(APC_PLUGIN_DIR . 'assets/css/integration.css') ? '✅' : '❌'; ?></li>
                    <li>JS URL: <?php echo APC_PLUGIN_URL . 'assets/js/integration.js'; ?></li>
                    <li>CSS URL: <?php echo APC_PLUGIN_URL . 'assets/css/integration.css'; ?></li>
                </ul>
            </div>
            <?php endif; ?>
            
            <!-- Enhanced Creator Container -->
            <div id="apc-enhanced-creator-container">
                <div class="apc-loading-placeholder">
                    <p><?php _e('Зарежда enhanced creator...', 'ai-product-creator'); ?></p>
                    <div class="spinner" style="visibility: visible; float: none; margin: 10px auto;"></div>
                </div>
            </div>
        </div>
        
        <style>
        .apc-loading-placeholder {
            text-align: center;
            padding: 50px;
            color: #666;
            background: #f9f9f9;
            border: 1px solid #ddd;
            border-radius: 8px;
        }
        </style>
        
        <script>
        console.log('Enhanced Creator Page Loaded');
        console.log('apcEnhanced object:', typeof apcEnhanced !== 'undefined' ? apcEnhanced : 'NOT DEFINED');
        console.log('APC object:', typeof APC !== 'undefined' ? APC : 'NOT DEFINED');
        
        jQuery(document).ready(function($) {
            console.log('Document ready, checking APC object...');
            
            // Wait a bit for scripts to load
            setTimeout(function() {
                if (typeof APC !== 'undefined' && APC.init) {
                    console.log('Initializing APC...');
                    APC.init();
                } else {
                    console.error('APC object not found, showing fallback interface');
                    $('#apc-enhanced-creator-container').html(`
                        <div class="notice notice-error">
                            <p><strong>Грешка при зареждането:</strong></p>
                            <ul>
                                <li>integration.js файлът не се зарежда правилно</li>
                                <li>APC обектът не е дефиниран</li>
                                <li>Моля проверете файловите права и пътищата</li>
                            </ul>
                            <p><strong>Файлове за проверка:</strong></p>
                            <ul>
                                <li><?php echo APC_PLUGIN_DIR . 'assets/js/integration.js'; ?></li>
                                <li><?php echo APC_PLUGIN_DIR . 'assets/css/integration.css'; ?></li>
                            </ul>
                        </div>
                        
                        <div style="background: white; padding: 20px; border: 1px solid #ddd; margin-top: 20px;">
                            <h3>Fallback Interface</h3>
                            <p>Тестване на AJAX връзката:</p>
                            <button type="button" id="test-ajax-btn" class="button button-primary">Test AJAX</button>
                            <div id="test-result" style="margin-top: 10px;"></div>
                        </div>
                    `);
                    
                    // Fallback AJAX test
                    $('#test-ajax-btn').on('click', function() {
                        $('#test-result').html('Testing...');
                        $.post(ajaxurl, {
                            action: 'apc_test_enhanced',
                            product_name: 'Test Product',
                            nonce: '<?php echo wp_create_nonce('apc_enhanced_nonce'); ?>'
                        })
                        .done(function(response) {
                            if (response.success) {
                                $('#test-result').html('<span style="color: green;">✅ AJAX работи: ' + response.data.message + '</span>');
                            } else {
                                $('#test-result').html('<span style="color: red;">❌ AJAX грешка: ' + response.data.message + '</span>');
                            }
                        })
                        .fail(function() {
                            $('#test-result').html('<span style="color: red;">❌ Network error</span>');
                        });
                    });
                }
            }, 1000);
        });
        </script>
        <?php
    }
    
    /**
     * Render image settings page
     */
    public function render_image_settings_page() {
        if (isset($_POST['submit'])) {
            // Запази настройките
            $this->save_image_settings();
            echo '<div class="notice notice-success"><p>' . __('Настройките са запазени!', 'ai-product-creator') . '</p></div>';
        }
        
        ?>
        <div class="wrap">
            <h1><?php _e('🖼️ Настройки за търсене на изображения', 'ai-product-creator'); ?></h1>
            
            <form method="post" action="">
                <?php wp_nonce_field('apc_image_settings', 'apc_image_settings_nonce'); ?>
                
                <h2><?php _e('API ключове за изображения', 'ai-product-creator'); ?></h2>
                <table class="form-table">
                    <tr>
                        <th scope="row"><?php _e('Google Custom Search API Key', 'ai-product-creator'); ?></th>
                        <td>
                            <input type="password" name="apc_google_api_key" 
                                   value="<?php echo esc_attr(get_option('apc_google_api_key')); ?>" 
                                   class="regular-text" />
                            <p class="description">
                                <?php _e('Вземете ключ от', 'ai-product-creator'); ?> 
                                <a href="https://console.developers.google.com/" target="_blank">Google Cloud Console</a>
                            </p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row"><?php _e('Google Search Engine ID', 'ai-product-creator'); ?></th>
                        <td>
                            <input type="text" name="apc_google_search_engine_id" 
                                   value="<?php echo esc_attr(get_option('apc_google_search_engine_id')); ?>" 
                                   class="regular-text" />
                            <p class="description">
                                <?php _e('Създайте search engine в', 'ai-product-creator'); ?> 
                                <a href="https://cse.google.com/" target="_blank">Google Custom Search</a>
                            </p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row"><?php _e('Bing Search API Key', 'ai-product-creator'); ?></th>
                        <td>
                            <input type="password" name="apc_bing_api_key" 
                                   value="<?php echo esc_attr(get_option('apc_bing_api_key')); ?>" 
                                   class="regular-text" />
                            <p class="description">
                                <?php _e('Вземете ключ от', 'ai-product-creator'); ?> 
                                <a href="https://azure.microsoft.com/services/cognitive-services/bing-image-search-api/" target="_blank">Azure Cognitive Services</a>
                            </p>
                        </td>
                    </tr>
                </table>
                
                <h2><?php _e('Настройки за търсене', 'ai-product-creator'); ?></h2>
                <table class="form-table">
                    <tr>
                        <th scope="row"><?php _e('Източници на изображения', 'ai-product-creator'); ?></th>
                        <td>
                            <?php 
                            $enabled_sources = get_option('apc_enhanced_image_sources', array('unsplash', 'google'));
                            $sources = array(
                                'unsplash' => 'Unsplash (безплатен)',
                                'google' => 'Google Images (най-добро съвпадение)',
                                'bing' => 'Bing Images',
                                'pixabay' => 'Pixabay',
                                'pexels' => 'Pexels'
                            );
                            ?>
                            
                            <?php foreach ($sources as $source_id => $source_name): ?>
                                <label>
                                    <input type="checkbox" name="apc_enhanced_image_sources[]" 
                                           value="<?php echo esc_attr($source_id); ?>"
                                           <?php checked(in_array($source_id, $enabled_sources)); ?> />
                                    <?php echo esc_html($source_name); ?>
                                </label><br>
                            <?php endforeach; ?>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row"><?php _e('Изображения на източник', 'ai-product-creator'); ?></th>
                        <td>
                            <input type="number" name="apc_images_per_source" 
                                   value="<?php echo esc_attr(get_option('apc_images_per_source', 6)); ?>" 
                                   min="1" max="20" class="small-text" />
                            <p class="description"><?php _e('Брой изображения за търсене от всеки източник', 'ai-product-creator'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row"><?php _e('Предпочитания', 'ai-product-creator'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="apc_prefer_free_license" 
                                       value="1" <?php checked(get_option('apc_prefer_free_license', true)); ?> />
                                <?php _e('Предпочитай безплатни лицензи', 'ai-product-creator'); ?>
                            </label><br>
                            
                            <label>
                                <input type="checkbox" name="apc_enable_watermark_detection" 
                                       value="1" <?php checked(get_option('apc_enable_watermark_detection', true)); ?> />
                                <?php _e('Включи откриване на водни знаци', 'ai-product-creator'); ?>
                            </label>
                        </td>
                    </tr>
                </table>
                
                <?php submit_button(); ?>
            </form>
            
            <!-- Test Section -->
            <div style="margin-top: 40px; padding: 20px; background: #f9f9f9; border: 1px solid #ddd;">
                <h3><?php _e('Тестване на настройките', 'ai-product-creator'); ?></h3>
                <p>
                    <input type="text" id="test-search-query" placeholder="<?php _e('Въведете продукт за тест', 'ai-product-creator'); ?>" class="regular-text" />
                    <button type="button" id="test-image-search" class="button"><?php _e('Тествай търсенето', 'ai-product-creator'); ?></button>
                </p>
                <div id="test-results"></div>
            </div>
        </div>
        
        <script>
        jQuery(document).ready(function($) {
            $('#test-image-search').on('click', function() {
                var query = $('#test-search-query').val();
                if (!query) {
                    alert('<?php _e('Моля въведете продукт за тест', 'ai-product-creator'); ?>');
                    return;
                }
                
                $('#test-results').html('<p><?php _e('Търсене...', 'ai-product-creator'); ?></p>');
                
                $.post(ajaxurl, {
                    action: 'apc_test_image_search',
                    query: query,
                    nonce: '<?php echo wp_create_nonce('apc_test'); ?>'
                }, function(response) {
                    if (response.success && response.data.length > 0) {
                        var html = '<h4>' + response.data.length + ' <?php _e('изображения намерени', 'ai-product-creator'); ?></h4>';
                        html += '<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 10px;">';
                        
                        response.data.slice(0, 6).forEach(function(image) {
                            html += '<div style="border: 1px solid #ddd; padding: 10px; text-align: center;">';
                            html += '<img src="' + image.thumb + '" style="width: 100%; height: 100px; object-fit: cover;">';
                            html += '<small>' + image.source + '</small>';
                            html += '</div>';
                        });
                        
                        html += '</div>';
                        $('#test-results').html(html);
                    } else {
                        $('#test-results').html('<p style="color: red;"><?php _e('Няма намерени изображения или възникна грешка', 'ai-product-creator'); ?></p>');
                    }
                });
            });
        });
        </script>
        <?php
    }
    
    /**
     * Save image settings
     */
    private function save_image_settings() {
        if (!wp_verify_nonce($_POST['apc_image_settings_nonce'], 'apc_image_settings')) {
            return;
        }
        
        update_option('apc_google_api_key', sanitize_text_field($_POST['apc_google_api_key'] ?? ''));
        update_option('apc_google_search_engine_id', sanitize_text_field($_POST['apc_google_search_engine_id'] ?? ''));
        update_option('apc_bing_api_key', sanitize_text_field($_POST['apc_bing_api_key'] ?? ''));
        
        $sources = $_POST['apc_enhanced_image_sources'] ?? array();
        update_option('apc_enhanced_image_sources', $this->sanitize_image_sources($sources));
        
        update_option('apc_images_per_source', absint($_POST['apc_images_per_source'] ?? 6));
        update_option('apc_prefer_free_license', !empty($_POST['apc_prefer_free_license']));
        update_option('apc_enable_watermark_detection', !empty($_POST['apc_enable_watermark_detection']));
    }
    
    /**
     * AJAX: Test enhanced functionality
     */
    public function ajax_test_enhanced() {
        check_ajax_referer('apc_enhanced_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'Insufficient permissions'));
        }
        
        $product_name = sanitize_text_field($_POST['product_name'] ?? '');
        
        if (empty($product_name)) {
            wp_send_json_error(array('message' => 'Product name is required'));
        }
        
        // Test response
        wp_send_json_success(array(
            'message' => 'Enhanced creator работи правилно за продукт: ' . $product_name,
            'timestamp' => current_time('mysql')
        ));
    }
    
    /**
     * AJAX: Search images
     */
    public function ajax_search_images() {
        check_ajax_referer('apc_enhanced_nonce', 'nonce');
        
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(array('message' => 'Insufficient permissions'));
        }
        
        $product_name = sanitize_text_field($_POST['product_name'] ?? '');
        
        if (empty($product_name)) {
            wp_send_json_error(array('message' => 'Product name is required'));
        }
        
        // Debug: Log current settings
        $enabled_sources = get_option('apc_enhanced_image_sources', array());
        $google_api_key = get_option('apc_google_api_key');
        $google_engine_id = get_option('apc_google_search_engine_id');
        
        apc_log('AJAX Image Search Debug', array(
            'product_name' => $product_name,
            'enabled_sources' => $enabled_sources,
            'google_api_configured' => !empty($google_api_key),
            'google_engine_configured' => !empty($google_engine_id)
        ));
        
        // If no enhanced sources configured, show helpful error
        if (empty($enabled_sources)) {
            wp_send_json_error(array(
                'message' => 'Няма конфигурирани източници за изображения. Отидете на AI Products → 🖼️ Image Search за да конфигурирате.'
            ));
        }
        
        // Check if Google is selected but not configured
        if (in_array('google', $enabled_sources)) {
            if (empty($google_api_key)) {
                wp_send_json_error(array(
                    'message' => 'Google Images е избран но API ключът не е конфигуриран. Отидете на AI Products → 🖼️ Image Search за да добавите Google API Key.'
                ));
            }
            
            if (empty($google_engine_id)) {
                wp_send_json_error(array(
                    'message' => 'Google Images е избран но Search Engine ID не е конфигуриран. Отидете на AI Products → 🖼️ Image Search за да добавите Search Engine ID.'
                ));
            }
        }
        
        try {
            // Use enhanced image search if available
            if (class_exists('APC_Image_Search')) {
                $image_search = new APC_Image_Search();
                
                $search_options = array(
                    'per_page' => get_option('apc_images_per_source', 6)
                );
                
                $images = $image_search->search_images($product_name, $search_options);
                
                if (empty($images)) {
                    // Provide more specific error message
                    $error_msg = 'Няма намерени изображения за "' . $product_name . '". ';
                    
                    if (in_array('google', $enabled_sources)) {
                        $error_msg .= 'Проверете Google API настройките. ';
                    }
                    
                    $error_msg .= 'Активни източници: ' . implode(', ', $enabled_sources);
                    
                    wp_send_json_error(array('message' => $error_msg));
                }
                
                // Add debug info to successful response
                $response_data = array(
                    'images' => $images,
                    'debug' => array(
                        'total_found' => count($images),
                        'sources_used' => $enabled_sources,
                        'search_query' => $product_name
                    )
                );
                
                wp_send_json_success($images);
            } else {
                wp_send_json_error(array('message' => 'Image search class not available'));
            }
        } catch (Exception $e) {
            apc_error_log('AJAX Image Search Exception', array(
                'error' => $e->getMessage(),
                'product_name' => $product_name,
                'enabled_sources' => $enabled_sources
            ));
            
            wp_send_json_error(array('message' => $e->getMessage()));
        }
    }
    
    /**
     * AJAX: Generate description
     */
    public function ajax_generate_description() {
        check_ajax_referer('apc_enhanced_nonce', 'nonce');
        
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(array('message' => 'Insufficient permissions'));
        }
        
        $product_name = sanitize_text_field($_POST['product_name'] ?? '');
        
        if (empty($product_name)) {
            wp_send_json_error(array('message' => 'Product name is required'));
        }
        
        try {
            // Try enhanced generator first, fallback to original
            if (class_exists('APC_Product_Description_Generator')) {
                $generator = new APC_Product_Description_Generator();
                
                $options = array(
                    'style' => sanitize_text_field($_POST['style'] ?? 'professional'),
                    'length' => sanitize_text_field($_POST['length'] ?? 'medium'),
                    'images' => $_POST['images'] ?? array()
                );
                
                $description = $generator->generate_description($product_name, $options);
                
                wp_send_json_success(array(
                    'description' => $description,
                    'message' => 'Description generated successfully'
                ));
            } elseif (class_exists('APC_AI_Service_Bulgarian')) {
                // Fallback to original service
                $ai_service = new APC_AI_Service_Bulgarian();
                $description = $ai_service->generate_description($product_name);
                
                wp_send_json_success(array(
                    'description' => $description,
                    'message' => 'Description generated successfully (fallback)'
                ));
            } else {
                wp_send_json_error(array('message' => 'No AI service available'));
            }
        } catch (Exception $e) {
            wp_send_json_error(array('message' => $e->getMessage()));
        }
    }
    
    /**
     * AJAX: Test image search (for settings page)
     */
    public function ajax_test_image_search() {
        check_ajax_referer('apc_test', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'Insufficient permissions'));
        }
        
        $query = sanitize_text_field($_POST['query'] ?? '');
        
        if (empty($query)) {
            wp_send_json_error(array('message' => 'Query is required'));
        }
        
        try {
            // Get current settings
            $enabled_sources = get_option('apc_enhanced_image_sources', array());
            $google_api_key = get_option('apc_google_api_key');
            $google_engine_id = get_option('apc_google_search_engine_id');
            
            $debug_info = array(
                'query' => $query,
                'enabled_sources' => $enabled_sources,
                'google_api_configured' => !empty($google_api_key),
                'google_engine_configured' => !empty($google_engine_id)
            );
            
            apc_log('Test image search', $debug_info);
            
            if (class_exists('APC_Image_Search')) {
                $image_search = new APC_Image_Search();
                $images = $image_search->search_images($query, array('per_page' => 6));
                
                $response_data = array_map(function($image) {
                    return array(
                        'id' => $image['id'],
                        'source' => $image['source'],
                        'thumb' => $image['thumb'],
                        'alt' => $image['alt'],
                        'width' => $image['width'],
                        'height' => $image['height'],
                        'quality_score' => $image['quality_score']
                    );
                }, $images);
                
                wp_send_json_success($response_data);
            } else {
                wp_send_json_error(array('message' => 'Image search class not available'));
            }
        } catch (Exception $e) {
            apc_error_log('Test image search error', array(
                'error' => $e->getMessage(),
                'query' => $query
            ));
            
            wp_send_json_error(array('message' => $e->getMessage()));
        }
    }
    
    /**
     * AJAX: Create complete product
     */
    public function ajax_create_complete_product() {
        check_ajax_referer('apc_enhanced_nonce', 'nonce');
        
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(array('message' => 'Insufficient permissions'));
        }
        
        $product_name = sanitize_text_field($_POST['product_name'] ?? '');
        $description = wp_kses_post($_POST['description'] ?? '');
        
        if (empty($product_name) || empty($description)) {
            wp_send_json_error(array('message' => 'Product name and description are required'));
        }
        
        try {
            // Use enhanced creator if available
            if (class_exists('APC_Product_Creator_Integration')) {
                $creator = new APC_Product_Creator_Integration();
                
                $data = array(
                    'name' => $product_name,
                    'description' => $description,
                    'post_type' => sanitize_text_field($_POST['post_type'] ?? 'product'),
                    'post_status' => sanitize_text_field($_POST['post_status'] ?? 'draft'),
                    'images' => $_POST['images'] ?? array(),
                    'category' => sanitize_text_field($_POST['category'] ?? ''),
                );
                
                $product_id = $creator->create_complete_product($data);
                
                wp_send_json_success(array(
                    'product_id' => $product_id,
                    'edit_url' => admin_url('post.php?post=' . $product_id . '&action=edit'),
                    'view_url' => get_permalink($product_id),
                    'message' => 'Product created successfully'
                ));
            } elseif (class_exists('APC_Product_Creator_Bulgarian')) {
                // Fallback to original creator
                $creator = new APC_Product_Creator_Bulgarian();
                
                $args = array(
                    'name' => $product_name,
                    'generate_description' => false, // Already have description
                    'search_image' => !empty($_POST['images']),
                    'auto_publish' => false,
                    'category' => sanitize_text_field($_POST['category'] ?? ''),
                );
                
                $product_id = $creator->create_product($args);
                
                // Update with provided description
                wp_update_post(array(
                    'ID' => $product_id,
                    'post_content' => $description
                ));
                
                wp_send_json_success(array(
                    'product_id' => $product_id,
                    'edit_url' => admin_url('post.php?post=' . $product_id . '&action=edit'),
                    'view_url' => get_permalink($product_id),
                    'message' => 'Product created successfully (fallback)'
                ));
            } else {
                wp_send_json_error(array('message' => 'No product creator available'));
            }
        } catch (Exception $e) {
            wp_send_json_error(array('message' => $e->getMessage()));
        }
    }
}

// Initialize if not already done
if (!class_exists('APC_Admin_Enhanced')) {
    new APC_Admin_Enhanced();
}