<?php
/**
 * WooCommerce Integration with Action Buttons
 * 
 * @package AI_Product_Creator
 * @since 1.0.2
 */

if (!defined('ABSPATH')) {
    exit;
}

class APC_WooCommerce_Integration {
    
    private $product_creator;
    
    public function __construct() {
        $this->product_creator = new APC_Product_Creator_Bulgarian();
        
        // Add hooks for WooCommerce integration
        add_action('init', array($this, 'init_hooks'));
    }
    
    /**
     * Initialize WooCommerce hooks
     */
    public function init_hooks() {
        if (!class_exists('WooCommerce')) {
            return;
        }
        
        // Add bulk actions to products list
        add_filter('bulk_actions-edit-product', array($this, 'add_bulk_actions'));
        add_filter('handle_bulk_actions-edit-product', array($this, 'handle_bulk_actions'), 10, 3);
        
        // Add individual action buttons to products list
        add_filter('post_row_actions', array($this, 'add_product_row_actions'), 10, 2);
        
        // Add AI actions to product edit page
        add_action('add_meta_boxes', array($this, 'add_product_meta_boxes'));
        
        // Add custom columns to products list
        add_filter('manage_product_posts_columns', array($this, 'add_product_columns'));
        add_action('manage_product_posts_custom_column', array($this, 'render_product_columns'), 10, 2);
        
        // AJAX handlers
        add_action('wp_ajax_apc_generate_single_description', array($this, 'ajax_generate_single_description'));
        add_action('wp_ajax_apc_search_single_image', array($this, 'ajax_search_single_image'));
        add_action('wp_ajax_apc_update_product_ai', array($this, 'ajax_update_product_ai'));
        
        // Add admin notices
        add_action('admin_notices', array($this, 'show_bulk_action_notices'));
        
        // Enqueue scripts for products page
        add_action('admin_enqueue_scripts', array($this, 'enqueue_woocommerce_scripts'));
    }
    
    /**
     * Add bulk actions to products list
     */
    public function add_bulk_actions($bulk_actions) {
        $bulk_actions['apc_generate_descriptions'] = __('🤖 Генерирай AI описания', 'ai-product-creator');
        $bulk_actions['apc_search_images'] = __('🖼️ Търси изображения', 'ai-product-creator');
        $bulk_actions['apc_full_ai_update'] = __('⚡ Пълно AI обновяване', 'ai-product-creator');
        
        return $bulk_actions;
    }
    
    /**
     * Handle bulk actions
     */
    public function handle_bulk_actions($redirect_to, $doaction, $post_ids) {
        if (!in_array($doaction, array('apc_generate_descriptions', 'apc_search_images', 'apc_full_ai_update'))) {
            return $redirect_to;
        }
        
        if (!current_user_can('manage_woocommerce')) {
            return $redirect_to;
        }
        
        $processed = 0;
        $errors = 0;
        
        foreach ($post_ids as $post_id) {
            $product = wc_get_product($post_id);
            if (!$product) {
                $errors++;
                continue;
            }
            
            try {
                $options = array();
                
                switch ($doaction) {
                    case 'apc_generate_descriptions':
                        $options['update_description'] = true;
                        break;
                    case 'apc_search_images':
                        $options['update_images'] = true;
                        break;
                    case 'apc_full_ai_update':
                        $options['update_description'] = true;
                        $options['update_features'] = true;
                        $options['update_images'] = true;
                        break;
                }
                
                $result = $this->product_creator->update_product_with_ai($post_id, $options);
                
                if ($result) {
                    $processed++;
                } else {
                    $errors++;
                }
                
                // Small delay to avoid overwhelming the API
                if ($processed % 3 === 0) {
                    sleep(1);
                }
                
            } catch (Exception $e) {
                $errors++;
                apc_error_log('Bulk action error', array(
                    'product_id' => $post_id,
                    'action' => $doaction,
                    'error' => $e->getMessage()
                ));
            }
        }
        
        $redirect_to = add_query_arg(array(
            'apc_bulk_action' => $doaction,
            'apc_processed' => $processed,
            'apc_errors' => $errors,
        ), $redirect_to);
        
        return $redirect_to;
    }
    
    /**
     * Add action links to product rows
     */
    public function add_product_row_actions($actions, $post) {
        if ($post->post_type !== 'product') {
            return $actions;
        }
        
        if (!current_user_can('edit_post', $post->ID)) {
            return $actions;
        }
        
        // Add AI actions
        $ai_actions = array();
        
        $ai_actions['apc_generate_desc'] = sprintf(
            '<a href="#" class="apc-single-action" data-action="generate_description" data-product-id="%d" title="%s">%s</a>',
            $post->ID,
            __('Генерирай AI описание', 'ai-product-creator'),
            __('🤖 AI Описание', 'ai-product-creator')
        );
        
        $ai_actions['apc_search_img'] = sprintf(
            '<a href="#" class="apc-single-action" data-action="search_image" data-product-id="%d" title="%s">%s</a>',
            $post->ID,
            __('Търси изображения', 'ai-product-creator'),
            __('🖼️ Изображения', 'ai-product-creator')
        );
        
        // Insert AI actions after Edit
        $position = array_search('edit', array_keys($actions)) + 1;
        $actions = array_slice($actions, 0, $position, true) + $ai_actions + array_slice($actions, $position, null, true);
        
        return $actions;
    }
    
    /**
     * Add custom columns to products list
     */
    public function add_product_columns($columns) {
        // Insert AI Status column before date
        $position = array_search('date', array_keys($columns));
        
        $new_columns = array_slice($columns, 0, $position, true);
        $new_columns['apc_ai_status'] = __('AI Статус', 'ai-product-creator');
        $new_columns = array_merge($new_columns, array_slice($columns, $position, null, true));
        
        return $new_columns;
    }
    
    /**
     * Render custom columns content
     */
    public function render_product_columns($column, $post_id) {
        if ($column !== 'apc_ai_status') {
            return;
        }
        
        $product = wc_get_product($post_id);
        if (!$product) {
            return;
        }
        
        // Check if product has AI-generated content
        $has_description = !empty($product->get_description());
        $has_image = has_post_thumbnail($post_id);
        $has_features = $this->product_has_ai_features($post_id);
        
        $status_icons = array();
        
        if ($has_description) {
            $status_icons[] = '<span title="' . __('Има описание', 'ai-product-creator') . '">📝</span>';
        }
        
        if ($has_image) {
            $status_icons[] = '<span title="' . __('Има изображение', 'ai-product-creator') . '">🖼️</span>';
        }
        
        if ($has_features) {
            $status_icons[] = '<span title="' . __('Има характеристики', 'ai-product-creator') . '">⚙️</span>';
        }
        
        if (empty($status_icons)) {
            echo '<span style="color: #999;" title="' . __('Няма AI съдържание', 'ai-product-creator') . '">➖</span>';
        } else {
            echo implode(' ', $status_icons);
        }
        
        // Add quick action buttons
        echo '<div class="apc-quick-actions" style="margin-top: 5px;">';
        echo sprintf(
            '<button type="button" class="button button-small apc-quick-generate" data-product-id="%d" title="%s">⚡</button>',
            $post_id,
            __('Бързо AI обновяване', 'ai-product-creator')
        );
        echo '</div>';
    }
    
    /**
     * Check if product has AI-generated features
     */
    private function product_has_ai_features($product_id) {
        $attributes = get_post_meta($product_id, '_product_attributes', true);
        
        if (empty($attributes) || !is_array($attributes)) {
            return false;
        }
        
        // Check if has characteristics attribute
        return isset($attributes['pa_characteristics']);
    }
    
    /**
     * Add meta boxes to product edit page
     */
    public function add_product_meta_boxes() {
        add_meta_box(
            'apc-ai-actions',
            __('🤖 AI Продуктови Действия', 'ai-product-creator'),
            array($this, 'render_ai_actions_meta_box'),
            'product',
            'side',
            'high'
        );
        
        add_meta_box(
            'apc-ai-content',
            __('📊 AI Съдържание', 'ai-product-creator'),
            array($this, 'render_ai_content_meta_box'),
            'product',
            'normal',
            'default'
        );
    }
    
    /**
     * Render AI Actions meta box
     */
    public function render_ai_actions_meta_box($post) {
        $product = wc_get_product($post->ID);
        if (!$product) {
            return;
        }
        
        wp_nonce_field('apc_product_actions', 'apc_product_nonce');
        
        ?>
        <div class="apc-ai-actions">
            <div class="apc-action-group">
                <h4><?php _e('Генериране на съдържание', 'ai-product-creator'); ?></h4>
                
                <p>
                    <button type="button" class="button button-primary apc-generate-description" data-product-id="<?php echo $post->ID; ?>">
                        📝 <?php _e('Генерирай описание', 'ai-product-creator'); ?>
                    </button>
                </p>
                
                <p>
                    <button type="button" class="button apc-generate-features" data-product-id="<?php echo $post->ID; ?>">
                        ⚙️ <?php _e('Генерирай характеристики', 'ai-product-creator'); ?>
                    </button>
                </p>
                
                <p>
                    <button type="button" class="button apc-search-images" data-product-id="<?php echo $post->ID; ?>">
                        🖼️ <?php _e('Търси изображения', 'ai-product-creator'); ?>
                    </button>
                </p>
            </div>
            
            <div class="apc-action-group" style="margin-top: 20px; padding-top: 15px; border-top: 1px solid #ddd;">
                <h4><?php _e('Бързи действия', 'ai-product-creator'); ?></h4>
                
                <p>
                    <button type="button" class="button button-secondary apc-full-update" data-product-id="<?php echo $post->ID; ?>">
                        ⚡ <?php _e('Пълно AI обновяване', 'ai-product-creator'); ?>
                    </button>
                </p>
                
                <p class="description">
                    <?php _e('Генерира описание, характеристики и търси изображения наведнъж.', 'ai-product-creator'); ?>
                </p>
            </div>
            
            <div class="apc-action-status" id="apc-action-status-<?php echo $post->ID; ?>" style="margin-top: 15px;"></div>
        </div>
        
        <style>
        .apc-ai-actions .button {
            width: 100%;
            margin-bottom: 5px;
        }
        .apc-action-group h4 {
            margin-bottom: 10px;
            color: #1d2327;
        }
        .apc-action-status {
            padding: 10px;
            border-radius: 3px;
            display: none;
        }
        .apc-action-status.success {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
        }
        .apc-action-status.error {
            background: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
        }
        </style>
        <?php
    }
    
    /**
     * Render AI Content meta box
     */
    public function render_ai_content_meta_box($post) {
        global $wpdb;
        
        // Get AI generation history for this product
        $table_name = $wpdb->prefix . 'apc_product_generation_log';
        $logs = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$table_name} WHERE product_id = %d ORDER BY generation_date DESC LIMIT 10",
            $post->ID
        ));
        
        // Get alternative SEO titles if available
        $seo_titles = get_post_meta($post->ID, '_apc_seo_titles', true);
        
        ?>
        <div class="apc-ai-content">
            <?php if (!empty($seo_titles) && is_array($seo_titles)): ?>
            <div class="apc-seo-titles" style="margin-bottom: 20px;">
                <h4><?php _e('AI предложени SEO заглавия', 'ai-product-creator'); ?></h4>
                <ul>
                    <?php foreach ($seo_titles as $title): ?>
                        <li>
                            <code><?php echo esc_html($title); ?></code>
                            <button type="button" class="button button-small apc-use-title" data-title="<?php echo esc_attr($title); ?>">
                                <?php _e('Използвай', 'ai-product-creator'); ?>
                            </button>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>
            
            <?php if (!empty($logs)): ?>
            <div class="apc-generation-history">
                <h4><?php _e('История на AI генериране', 'ai-product-creator'); ?></h4>
                <table class="widefat">
                    <thead>
                        <tr>
                            <th><?php _e('Дата', 'ai-product-creator'); ?></th>
                            <th><?php _e('Действие', 'ai-product-creator'); ?></th>
                            <th><?php _e('Статус', 'ai-product-creator'); ?></th>
                            <th><?php _e('Детайли', 'ai-product-creator'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $log): ?>
                        <tr>
                            <td><?php echo esc_html(mysql2date('d.m.Y H:i', $log->generation_date)); ?></td>
                            <td>
                                <?php if ($log->description_generated): ?>
                                    📝 <?php _e('Описание', 'ai-product-creator'); ?>
                                <?php endif; ?>
                                <?php if ($log->image_found): ?>
                                    🖼️ <?php _e('Изображение', 'ai-product-creator'); ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($log->status === 'completed'): ?>
                                    <span style="color: #46b450;">✅ <?php _e('Успешно', 'ai-product-creator'); ?></span>
                                <?php else: ?>
                                    <span style="color: #dc3232;">❌ <?php _e('Грешка', 'ai-product-creator'); ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($log->error_message)): ?>
                                    <span title="<?php echo esc_attr($log->error_message); ?>" style="color: #dc3232;">
                                        <?php echo esc_html(substr($log->error_message, 0, 50)) . '...'; ?>
                                    </span>
                                <?php else: ?>
                                    <span style="color: #46b450;"><?php _e('Без грешки', 'ai-product-creator'); ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <p><?php _e('Няма AI активност за този продукт.', 'ai-product-creator'); ?></p>
            <?php endif; ?>
        </div>
        
        <style>
        .apc-ai-content h4 {
            margin-bottom: 10px;
            color: #1d2327;
        }
        .apc-seo-titles ul {
            list-style: none;
            padding: 0;
        }
        .apc-seo-titles li {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px;
            border: 1px solid #ddd;
            margin-bottom: 5px;
            background: #f9f9f9;
        }
        .apc-seo-titles code {
            flex: 1;
            margin-right: 10px;
        }
        .apc-generation-history table {
            margin-top: 10px;
        }
        .apc-generation-history td {
            padding: 8px;
            border-bottom: 1px solid #ddd;
        }
        </style>
        <?php
    }
    
    /**
     * Show bulk action notices
     */
    public function show_bulk_action_notices() {
        if (!isset($_GET['apc_bulk_action'])) {
            return;
        }
        
        $action = sanitize_text_field($_GET['apc_bulk_action']);
        $processed = intval($_GET['apc_processed'] ?? 0);
        $errors = intval($_GET['apc_errors'] ?? 0);
        
        $action_names = array(
            'apc_generate_descriptions' => __('генериране на описания', 'ai-product-creator'),
            'apc_search_images' => __('търсене на изображения', 'ai-product-creator'),
            'apc_full_ai_update' => __('пълно AI обновяване', 'ai-product-creator'),
        );
        
        $action_name = isset($action_names[$action]) ? $action_names[$action] : $action;
        
        if ($processed > 0) {
            echo '<div class="notice notice-success is-dismissible">';
            echo '<p>' . sprintf(
                __('Успешно завършено %s за %d продукта.', 'ai-product-creator'),
                $action_name,
                $processed
            ) . '</p>';
            echo '</div>';
        }
        
        if ($errors > 0) {
            echo '<div class="notice notice-warning is-dismissible">';
            echo '<p>' . sprintf(
                __('Възникнаха грешки при %d продукта по време на %s.', 'ai-product-creator'),
                $errors,
                $action_name
            ) . '</p>';
            echo '</div>';
        }
    }
    
    /**
     * Enqueue scripts for WooCommerce pages
     */
    public function enqueue_woocommerce_scripts($hook) {
        global $post_type;
        
        if ($post_type !== 'product') {
            return;
        }
        
        wp_enqueue_script(
            'apc-woocommerce-integration',
            APC_PLUGIN_URL . 'assets/js/woocommerce-integration.js',
            array('jquery'),
            APC_PLUGIN_VERSION,
            true
        );
        
        wp_localize_script('apc-woocommerce-integration', 'apc_wc', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('apc_wc_nonce'),
            'strings' => array(
                'generating' => __('Генерира...', 'ai-product-creator'),
                'success' => __('Успешно!', 'ai-product-creator'),
                'error' => __('Грешка!', 'ai-product-creator'),
                'confirm_full_update' => __('Сигурни ли сте, че искате да направите пълно AI обновяване? Това ще замени съществуващото съдържание.', 'ai-product-creator'),
            )
        ));
        
        // Create the JS file if it doesn't exist
        $this->create_woocommerce_js_file();
    }
    
    /**
     * Create WooCommerce integration JavaScript file
     */
    private function create_woocommerce_js_file() {
        $js_file = APC_PLUGIN_DIR . 'assets/js/woocommerce-integration.js';
        
        if (file_exists($js_file)) {
            return;
        }
        
        $js_dir = dirname($js_file);
        if (!file_exists($js_dir)) {
            wp_mkdir_p($js_dir);
        }
        
        $js_content = $this->get_woocommerce_js_content();
        file_put_contents($js_file, $js_content);
    }
    
    /**
     * Get WooCommerce JavaScript content
     */
    private function get_woocommerce_js_content() {
        return '
jQuery(document).ready(function($) {
    "use strict";
    
    // Single action handlers (for row actions)
    $(document).on("click", ".apc-single-action", function(e) {
        e.preventDefault();
        
        var $btn = $(this);
        var action = $btn.data("action");
        var productId = $btn.data("product-id");
        var originalText = $btn.text();
        
        $btn.text(apc_wc.strings.generating).css("pointer-events", "none");
        
        var ajaxAction = "apc_" + action.replace("_", "_single_");
        
        $.post(apc_wc.ajax_url, {
            action: ajaxAction,
            nonce: apc_wc.nonce,
            product_id: productId
        })
        .done(function(response) {
            if (response.success) {
                $btn.text(apc_wc.strings.success).css("color", "#46b450");
                setTimeout(function() {
                    location.reload();
                }, 1500);
            } else {
                $btn.text(apc_wc.strings.error).css("color", "#dc3232");
                alert("Грешка: " + response.data.message);
            }
        })
        .fail(function() {
            $btn.text(apc_wc.strings.error).css("color", "#dc3232");
            alert("Възникна грешка при заявката.");
        })
        .always(function() {
            setTimeout(function() {
                $btn.text(originalText).css({"pointer-events": "", "color": ""});
            }, 2000);
        });
    });
    
    // Quick action buttons in products list
    $(document).on("click", ".apc-quick-generate", function(e) {
        e.preventDefault();
        
        var $btn = $(this);
        var productId = $btn.data("product-id");
        
        if (!confirm("Искате ли да направите бързо AI обновяване на този продукт?")) {
            return;
        }
        
        $btn.prop("disabled", true).text("⏳");
        
        $.post(apc_wc.ajax_url, {
            action: "apc_update_product_ai",
            nonce: apc_wc.nonce,
            product_id: productId,
            update_description: 1,
            update_features: 1
        })
        .done(function(response) {
            if (response.success) {
                $btn.text("✅").css("color", "#46b450");
                setTimeout(function() {
                    location.reload();
                }, 1000);
            } else {
                $btn.text("❌").css("color", "#dc3232");
                console.error("AI Update Error:", response.data.message);
            }
        })
        .fail(function() {
            $btn.text("❌").css("color", "#dc3232");
        })
        .always(function() {
            setTimeout(function() {
                $btn.prop("disabled", false).text("⚡").css("color", "");
            }, 3000);
        });
    });
    
    // Meta box action handlers
    $(".apc-generate-description").on("click", function() {
        handleMetaBoxAction($(this), "generate_description");
    });
    
    $(".apc-generate-features").on("click", function() {
        handleMetaBoxAction($(this), "generate_features");
    });
    
    $(".apc-search-images").on("click", function() {
        handleMetaBoxAction($(this), "search_images");
    });
    
    $(".apc-full-update").on("click", function() {
        if (!confirm(apc_wc.strings.confirm_full_update)) {
            return;
        }
        handleMetaBoxAction($(this), "full_update");
    });
    
    // Use SEO title handler
    $(".apc-use-title").on("click", function() {
        var newTitle = $(this).data("title");
        $("#title").val(newTitle);
        alert("Заглавието е зададено! Не забравяйте да запазите продукта.");
    });
    
    function handleMetaBoxAction($btn, action) {
        var productId = $btn.data("product-id");
        var originalText = $btn.text();
        var $status = $("#apc-action-status-" + productId);
        
        $btn.prop("disabled", true).text(apc_wc.strings.generating);
        $status.removeClass("success error").hide();
        
        var ajaxData = {
            action: "apc_update_product_ai",
            nonce: apc_wc.nonce,
            product_id: productId
        };
        
        // Set specific options based on action
        switch (action) {
            case "generate_description":
                ajaxData.update_description = 1;
                break;
            case "generate_features":
                ajaxData.update_features = 1;
                break;
            case "search_images":
                ajaxData.update_images = 1;
                break;
            case "full_update":
                ajaxData.update_description = 1;
                ajaxData.update_features = 1;
                ajaxData.update_images = 1;
                break;
        }
        
        $.post(apc_wc.ajax_url, ajaxData)
        .done(function(response) {
            if (response.success) {
                $status.addClass("success").html("✅ " + response.data.message).show();
                
                // Reload specific content if needed
                if (action === "generate_description" && response.data.description) {
                    if (typeof tinymce !== "undefined" && tinymce.get("content")) {
                        tinymce.get("content").setContent(response.data.description);
                    }
                }
                
                // Reload page after 2 seconds for full update
                if (action === "full_update") {
                    setTimeout(function() {
                        location.reload();
                    }, 2000);
                }
                
            } else {
                $status.addClass("error").html("❌ " + response.data.message).show();
            }
        })
        .fail(function() {
            $status.addClass("error").html("❌ Възникна грешка при заявката").show();
        })
        .always(function() {
            $btn.prop("disabled", false).text(originalText);
        });
    }
    
    // Add loading overlay for bulk actions
    $("select[name=action], select[name=action2]").on("change", function() {
        var action = $(this).val();
        if (action.startsWith("apc_")) {
            $(this).closest("form").on("submit", function() {
                $("body").append("<div id=\\"apc-loading-overlay\\" style=\\"position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 9999; display: flex; align-items: center; justify-content: center; color: white; font-size: 18px;\\">🤖 Обработка на продукти с AI...</div>");
            });
        }
    });
});
        ';
    }
    
    /**
     * AJAX: Generate single description
     */
    public function ajax_generate_single_description() {
        check_ajax_referer('apc_wc_nonce', 'nonce');
        
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(array('message' => 'Няма права за редактиране'));
        }
        
        $product_id = intval($_POST['product_id'] ?? 0);
        
        if (!$product_id) {
            wp_send_json_error(array('message' => 'Невалиден продукт ID'));
        }
        
        try {
            $result = $this->product_creator->update_product_with_ai($product_id, array(
                'update_description' => true
            ));
            
            if ($result) {
                wp_send_json_success(array('message' => 'Описанието е генерирано успешно'));
            } else {
                wp_send_json_error(array('message' => 'Неуспешно генериране на описание'));
            }
        } catch (Exception $e) {
            wp_send_json_error(array('message' => $e->getMessage()));
        }
    }
    
    /**
     * AJAX: Search single image
     */
    public function ajax_search_single_image() {
        check_ajax_referer('apc_wc_nonce', 'nonce');
        
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(array('message' => 'Няма права за редактиране'));
        }
        
        $product_id = intval($_POST['product_id'] ?? 0);
        
        if (!$product_id) {
            wp_send_json_error(array('message' => 'Невалиден продукт ID'));
        }
        
        try {
            $result = $this->product_creator->update_product_with_ai($product_id, array(
                'update_images' => true
            ));
            
            if ($result) {
                wp_send_json_success(array('message' => 'Изображенията са намерени успешно'));
            } else {
                wp_send_json_error(array('message' => 'Неуспешно търсене на изображения'));
            }
        } catch (Exception $e) {
            wp_send_json_error(array('message' => $e->getMessage()));
        }
    }
    
    /**
     * AJAX: Update product with AI
     */
    public function ajax_update_product_ai() {
        check_ajax_referer('apc_wc_nonce', 'nonce');
        
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(array('message' => 'Няма права за редактиране'));
        }
        
        $product_id = intval($_POST['product_id'] ?? 0);
        
        if (!$product_id) {
            wp_send_json_error(array('message' => 'Невалиден продукт ID'));
        }
        
        $options = array();
        
        if (!empty($_POST['update_description'])) {
            $options['update_description'] = true;
        }
        
        if (!empty($_POST['update_features'])) {
            $options['update_features'] = true;
        }
        
        if (!empty($_POST['update_images'])) {
            $options['update_images'] = true;
        }
        
        if (empty($options)) {
            wp_send_json_error(array('message' => 'Няма избрани опции за обновяване'));
        }
        
        try {
            $result = $this->product_creator->update_product_with_ai($product_id, $options);
            
            if ($result) {
                $message = 'Продуктът е обновен успешно с AI съдържание';
                
                // Get updated description if requested
                $response_data = array('message' => $message);
                if (!empty($options['update_description'])) {
                    $product = wc_get_product($product_id);
                    if ($product) {
                        $response_data['description'] = $product->get_description();
                    }
                }
                
                wp_send_json_success($response_data);
            } else {
                wp_send_json_error(array('message' => 'Неуспешно обновяване на продукта'));
            }
        } catch (Exception $e) {
            wp_send_json_error(array('message' => $e->getMessage()));
        }
    }
}