<?php

/**
 * AI Product Creator Integration Class
 * Combines enhanced image search with AI description generation
 * 
 * @package AI_Product_Creator
 * @since 1.0.3
 */

if (!defined('ABSPATH')) {
    exit;
}

class APC_Product_Creator_Integration
{
    private $image_search;
    private $description_generator;

    public function __construct()
    {
        $this->image_search = new APC_Image_Search();
        $this->description_generator = new APC_Product_Description_Generator();
        
        // Hook into WordPress
        add_action('init', array($this, 'init'));
        add_action('wp_ajax_apc_create_product', array($this, 'ajax_create_product'));
        add_action('wp_ajax_apc_search_images', array($this, 'ajax_search_images'));
        add_action('wp_ajax_apc_generate_description', array($this, 'ajax_generate_description'));
        add_action('wp_ajax_apc_create_complete_product', array($this, 'ajax_create_complete_product'));
        
        // Add admin menu
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_scripts'));
    }

    /**
     * Initialize the integration
     */
    public function init()
    {
        // Register any necessary post types, taxonomies, etc.
        $this->register_product_meta();
    }

    /**
     * Register product meta fields
     */
    private function register_product_meta()
    {
        if (function_exists('wc_get_product')) {
            // WooCommerce integration
            add_action('add_meta_boxes', array($this, 'add_woocommerce_meta_boxes'));
            add_action('save_post', array($this, 'save_woocommerce_meta'));
        }

        // General post meta for any post type
        register_meta('post', '_apc_generated_description', array(
            'type' => 'string',
            'description' => 'AI generated product description',
            'single' => true,
            'show_in_rest' => true,
        ));

        register_meta('post', '_apc_source_images', array(
            'type' => 'array',
            'description' => 'Source images from AI search',
            'single' => true,
            'show_in_rest' => true,
        ));

        register_meta('post', '_apc_generation_settings', array(
            'type' => 'array',
            'description' => 'Settings used for AI generation',
            'single' => true,
            'show_in_rest' => true,
        ));
    }

    /**
     * Add admin menu
     */
    public function add_admin_menu()
    {
        add_menu_page(
            __('AI Product Creator', 'ai-product-creator'),
            __('AI Products', 'ai-product-creator'),
            'manage_options',
            'ai-product-creator',
            array($this, 'render_main_page'),
            'dashicons-lightbulb',
            30
        );

        add_submenu_page(
            'ai-product-creator',
            __('Create Product', 'ai-product-creator'),
            __('Create Product', 'ai-product-creator'),
            'manage_options',
            'ai-product-creator',
            array($this, 'render_main_page')
        );

        add_submenu_page(
            'ai-product-creator',
            __('Bulk Creator', 'ai-product-creator'),
            __('Bulk Creator', 'ai-product-creator'),
            'manage_options',
            'apc-bulk-creator',
            array($this, 'render_bulk_page')
        );
    }

    /**
     * Enqueue admin scripts
     */
    public function enqueue_scripts($hook)
    {
        if (strpos($hook, 'ai-product-creator') === false) {
            return;
        }

        wp_enqueue_script('jquery');
        wp_enqueue_script('jquery-ui-sortable');
        
        wp_enqueue_script(
            'apc-integration',
            plugin_dir_url(__FILE__) . 'assets/js/integration.js',
            array('jquery', 'jquery-ui-sortable'),
            APC_PLUGIN_VERSION,
            true
        );

        wp_localize_script('apc-integration', 'apcIntegration', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('apc_integration_nonce'),
            'strings' => array(
                'searching_images' => __('Searching for images...', 'ai-product-creator'),
                'generating_description' => __('Generating description...', 'ai-product-creator'),
                'creating_product' => __('Creating product...', 'ai-product-creator'),
                'success' => __('Product created successfully!', 'ai-product-creator'),
                'error' => __('An error occurred:', 'ai-product-creator'),
                'select_images' => __('Please select at least one image', 'ai-product-creator'),
                'enter_product_name' => __('Please enter a product name', 'ai-product-creator'),
            )
        ));

        wp_enqueue_style(
            'apc-integration',
            plugin_dir_url(__FILE__) . 'assets/css/integration.css',
            array(),
            APC_PLUGIN_VERSION
        );
    }

    /**
     * Render main product creation page
     */
    public function render_main_page()
    {
        ?>
        <div class="wrap apc-main-page">
            <h1><?php _e('AI Product Creator', 'ai-product-creator'); ?></h1>
            
            <div class="apc-container">
                <div class="apc-step-container">
                    <!-- Step 1: Product Name -->
                    <div class="apc-step" id="step-1">
                        <h2><?php _e('Step 1: Product Information', 'ai-product-creator'); ?></h2>
                        <div class="apc-form-group">
                            <label for="product-name">
                                <?php _e('Product Name', 'ai-product-creator'); ?> <span class="required">*</span>
                            </label>
                            <input type="text" id="product-name" class="large-text" 
                                   placeholder="<?php _e('e.g., Wireless Bluetooth Headphones', 'ai-product-creator'); ?>" />
                            <p class="description"><?php _e('Enter a descriptive product name. This will be used to search for images and generate the description.', 'ai-product-creator'); ?></p>
                        </div>

                        <div class="apc-form-group">
                            <label for="product-category"><?php _e('Category (Optional)', 'ai-product-creator'); ?></label>
                            <select id="product-category">
                                <option value=""><?php _e('Auto-detect', 'ai-product-creator'); ?></option>
                                <option value="electronics"><?php _e('Electronics', 'ai-product-creator'); ?></option>
                                <option value="clothing"><?php _e('Clothing', 'ai-product-creator'); ?></option>
                                <option value="home"><?php _e('Home & Garden', 'ai-product-creator'); ?></option>
                                <option value="kitchen"><?php _e('Kitchen', 'ai-product-creator'); ?></option>
                                <option value="beauty"><?php _e('Beauty & Personal Care', 'ai-product-creator'); ?></option>
                                <option value="sports"><?php _e('Sports & Outdoors', 'ai-product-creator'); ?></option>
                                <option value="books"><?php _e('Books', 'ai-product-creator'); ?></option>
                                <option value="toys"><?php _e('Toys & Games', 'ai-product-creator'); ?></option>
                                <option value="automotive"><?php _e('Automotive', 'ai-product-creator'); ?></option>
                                <option value="health"><?php _e('Health & Wellness', 'ai-product-creator'); ?></option>
                            </select>
                        </div>

                        <div class="apc-form-group">
                            <label for="seo-keywords"><?php _e('SEO Keywords (Optional)', 'ai-product-creator'); ?></label>
                            <input type="text" id="seo-keywords" class="large-text" 
                                   placeholder="<?php _e('bluetooth, wireless, noise-canc