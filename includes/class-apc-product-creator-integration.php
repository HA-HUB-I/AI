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
                                   placeholder="<?php _e('bluetooth, wireless, noise-canceling', 'ai-product-creator'); ?>" />
                            <p class="description"><?php _e('Comma-separated keywords to include in the description', 'ai-product-creator'); ?></p>
                        </div>

                        <button type="button" id="search-images-btn" class="button button-primary">
                            <?php _e('Search for Images', 'ai-product-creator'); ?>
                        </button>
                    </div>

                    <!-- Step 2: Image Selection -->
                    <div class="apc-step" id="step-2" style="display: none;">
                        <h2><?php _e('Step 2: Select Images', 'ai-product-creator'); ?></h2>
                        <p class="description"><?php _e('Select the best images for your product. You can choose multiple images and reorder them.', 'ai-product-creator'); ?></p>
                        
                        <div class="apc-image-filters">
                            <label>
                                <input type="checkbox" id="filter-free-only" checked>
                                <?php _e('Free license only', 'ai-product-creator'); ?>
                            </label>
                            <label>
                                <input type="checkbox" id="filter-high-quality" checked>
                                <?php _e('High quality only (800x600+)', 'ai-product-creator'); ?>
                            </label>
                            <select id="source-filter">
                                <option value=""><?php _e('All sources', 'ai-product-creator'); ?></option>
                                <option value="unsplash"><?php _e('Unsplash', 'ai-product-creator'); ?></option>
                                <option value="google"><?php _e('Google Images', 'ai-product-creator'); ?></option>
                                <option value="pixabay"><?php _e('Pixabay', 'ai-product-creator'); ?></option>
                                <option value="pexels"><?php _e('Pexels', 'ai-product-creator'); ?></option>
                            </select>
                        </div>

                        <div id="image-results" class="apc-image-grid">
                            <!-- Images will be populated here -->
                        </div>

                        <div class="apc-step-actions">
                            <button type="button" id="back-to-step-1" class="button">
                                <?php _e('← Back', 'ai-product-creator'); ?>
                            </button>
                            <button type="button" id="generate-description-btn" class="button button-primary" disabled>
                                <?php _e('Generate Description', 'ai-product-creator'); ?>
                            </button>
                        </div>
                    </div>

                    <!-- Step 3: Description Generation -->
                    <div class="apc-step" id="step-3" style="display: none;">
                        <h2><?php _e('Step 3: Customize Description', 'ai-product-creator'); ?></h2>
                        
                        <div class="apc-description-settings">
                            <div class="apc-settings-row">
                                <div class="apc-setting">
                                    <label for="description-style"><?php _e('Writing Style', 'ai-product-creator'); ?></label>
                                    <select id="description-style">
                                        <option value="professional"><?php _e('Professional', 'ai-product-creator'); ?></option>
                                        <option value="casual"><?php _e('Casual & Friendly', 'ai-product-creator'); ?></option>
                                        <option value="persuasive"><?php _e('Persuasive & Sales-focused', 'ai-product-creator'); ?></option>
                                        <option value="minimalist"><?php _e('Minimalist', 'ai-product-creator'); ?></option>
                                        <option value="luxury"><?php _e('Luxury & Premium', 'ai-product-creator'); ?></option>
                                    </select>
                                </div>

                                <div class="apc-setting">
                                    <label for="description-length"><?php _e('Length', 'ai-product-creator'); ?></label>
                                    <select id="description-length">
                                        <option value="short"><?php _e('Short (50-100 words)', 'ai-product-creator'); ?></option>
                                        <option value="medium" selected><?php _e('Medium (150-250 words)', 'ai-product-creator'); ?></option>
                                        <option value="long"><?php _e('Long (300-500 words)', 'ai-product-creator'); ?></option>
                                    </select>
                                </div>

                                <div class="apc-setting">
                                    <label for="target-audience"><?php _e('Target Audience', 'ai-product-creator'); ?></label>
                                    <select id="target-audience">
                                        <option value="general" selected><?php _e('General Public', 'ai-product-creator'); ?></option>
                                        <option value="professionals"><?php _e('Professionals', 'ai-product-creator'); ?></option>
                                        <option value="enthusiasts"><?php _e('Enthusiasts', 'ai-product-creator'); ?></option>
                                        <option value="beginners"><?php _e('Beginners', 'ai-product-creator'); ?></option>
                                        <option value="families"><?php _e('Families', 'ai-product-creator'); ?></option>
                                    </select>
                                </div>
                            </div>

                            <div class="apc-settings-row">
                                <div class="apc-setting">
                                    <label>
                                        <input type="checkbox" id="include-benefits" checked>
                                        <?php _e('Include key benefits', 'ai-product-creator'); ?>
                                    </label>
                                </div>
                                <div class="apc-setting">
                                    <label>
                                        <input type="checkbox" id="include-features" checked>
                                        <?php _e('Highlight features', 'ai-product-creator'); ?>
                                    </label>
                                </div>
                                <div class="apc-setting">
                                    <label>
                                        <input type="checkbox" id="include-uses">
                                        <?php _e('Describe use cases', 'ai-product-creator'); ?>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="apc-generated-description">
                            <h3><?php _e('Generated Description', 'ai-product-creator'); ?></h3>
                            <div id="description-preview" class="apc-description-preview">
                                <p class="placeholder"><?php _e('Description will appear here...', 'ai-product-creator'); ?></p>
                            </div>
                            <div class="apc-description-actions">
                                <button type="button" id="regenerate-description" class="button">
                                    <?php _e('Regenerate', 'ai-product-creator'); ?>
                                </button>
                                <button type="button" id="generate-variations" class="button">
                                    <?php _e('Generate Variations', 'ai-product-creator'); ?>
                                </button>
                            </div>
                        </div>

                        <div class="apc-step-actions">
                            <button type="button" id="back-to-step-2" class="button">
                                <?php _e('← Back to Images', 'ai-product-creator'); ?>
                            </button>
                            <button type="button" id="create-product-btn" class="button button-primary" disabled>
                                <?php _e('Create Product', 'ai-product-creator'); ?>
                            </button>
                        </div>
                    </div>

                    <!-- Step 4: Final Product Creation -->
                    <div class="apc-step" id="step-4" style="display: none;">
                        <h2><?php _e('Step 4: Final Product Details', 'ai-product-creator'); ?></h2>
                        
                        <div class="apc-product-settings">
                            <div class="apc-form-group">
                                <label for="post-type"><?php _e('Create as', 'ai-product-creator'); ?></label>
                                <select id="post-type">
                                    <?php if (function_exists('wc_get_product')): ?>
                                        <option value="product"><?php _e('WooCommerce Product', 'ai-product-creator'); ?></option>
                                    <?php endif; ?>
                                    <option value="post"><?php _e('Blog Post', 'ai-product-creator'); ?></option>
                                    <option value="page"><?php _e('Page', 'ai-product-creator'); ?></option>
                                </select>
                            </div>

                            <div class="apc-form-group">
                                <label for="post-status"><?php _e('Status', 'ai-product-creator'); ?></label>
                                <select id="post-status">
                                    <option value="draft"><?php _e('Draft', 'ai-product-creator'); ?></option>
                                    <option value="publish"><?php _e('Published', 'ai-product-creator'); ?></option>
                                </select>
                            </div>

                            <div class="apc-form-group woocommerce-only" style="display: none;">
                                <label for="product-price"><?php _e('Price ($)', 'ai-product-creator'); ?></label>
                                <input type="number" id="product-price" step="0.01" min="0" />
                            </div>

                            <div class="apc-form-group woocommerce-only" style="display: none;">
                                <label for="product-sku"><?php _e('SKU', 'ai-product-creator'); ?></label>
                                <input type="text" id="product-sku" />
                            </div>
                        </div>

                        <div class="apc-step-actions">
                            <button type="button" id="back-to-step-3" class="button">
                                <?php _e('← Back', 'ai-product-creator'); ?>
                            </button>
                            <button type="button" id="final-create-btn" class="button button-primary">
                                <?php _e('Create Product Now', 'ai-product-creator'); ?>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Progress Indicator -->
                <div class="apc-progress">
                    <div class="apc-progress-step active" data-step="1">1</div>
                    <div class="apc-progress-step" data-step="2">2</div>
                    <div class="apc-progress-step" data-step="3">3</div>
                    <div class="apc-progress-step" data-step="4">4</div>
                </div>
            </div>

            <!-- Selected Images Preview -->
            <div id="selected-images-preview" class="apc-selected-images" style="display: none;">
                <h3><?php _e('Selected Images', 'ai-product-creator'); ?></h3>
                <div id="selected-images-list" class="apc-sortable-images">
                    <!-- Selected images will appear here -->
                </div>
            </div>
        </div>

        <style>
        .apc-main-page {
            max-width: 1200px;
        }
        .apc-container {
            display: flex;
            gap: 30px;
        }
        .apc-step-container {
            flex: 1;
        }
        .apc-step {
            background: #fff;
            padding: 20px;
            margin: 20px 0;
            border: 1px solid #ccd0d4;
            border-radius: 4px;
        }
        .apc-progress {
            position: fixed;
            right: 30px;
            top: 50%;
            transform: translateY(-50%);
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        .apc-progress-step {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #ddd;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            color: #666;
        }
        .apc-progress-step.active {
            background: #007cba;
            color: white;
        }
        .apc-progress-step.completed {
            background: #46b450;
            color: white;
        }
        .apc-form-group {
            margin: 20px 0;
        }
        .apc-form-group label {
            display: block;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .apc-image-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 15px;
            margin: 20px 0;
        }
        .apc-image-item {
            border: 2px solid #ddd;
            border-radius: 8px;
            overflow: hidden;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .apc-image-item:hover {
            border-color: #007cba;
            transform: translateY(-2px);
        }
        .apc-image-item.selected {
            border-color: #007cba;
            background: #f0f8ff;
        }
        .apc-image-item img {
            width: 100%;
            height: 150px;
            object-fit: cover;
        }
        .apc-image-info {
            padding: 10px;
            font-size: 12px;
        }
        .apc-description-settings {
            background: #f9f9f9;
            padding: 20px;
            border-radius: 4px;
            margin: 20px 0;
        }
        .apc-settings-row {
            display: flex;
            gap: 20px;
            margin: 15px 0;
        }
        .apc-setting {
            flex: 1;
        }
        .apc-description-preview {
            background: #fff;
            border: 1px solid #ddd;
            border-radius: 4px;
            padding: 20px;
            min-height: 200px;
            margin: 15px 0;
        }
        .apc-description-preview.loading {
            background: #f9f9f9;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .apc-step-actions {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #eee;
            display: flex;
            justify-content: space-between;
        }
        .apc-selected-images {
            background: #fff;
            padding: 20px;
            border: 1px solid #ccd0d4;
            border-radius: 4px;
            margin-top: 20px;
        }
        .apc-sortable-images {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        .apc-selected-image {
            width: 100px;
            height: 100px;
            border: 2px solid #007cba;
            border-radius: 4px;
            overflow: hidden;
            position: relative;
            cursor: move;
        }
        .apc-selected-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .apc-selected-image .remove-image {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #dc3232;
            color: white;
            border: none;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            cursor: pointer;
            font-size: 12px;
        }
        .required {
            color: #dc3232;
        }
        .apc-image-filters {
            margin: 15px 0;
            padding: 15px;
            background: #f9f9f9;
            border-radius: 4px;
        }
        .apc-image-filters label {
            margin-right: 20px;
        }
        </style>
        <?php
    }

    /**
     * Render bulk creation page
     */
    public function render_bulk_page()
    {
        ?>
        <div class="wrap">
            <h1><?php _e('Bulk Product Creator', 'ai-product-creator'); ?></h1>
            
            <div class="notice notice-info">
                <p><?php _e('Create multiple products at once by uploading a CSV file with product names or entering them manually.', 'ai-product-creator'); ?></p>
            </div>

            <div class="apc-bulk-container">
                <div class="apc-bulk-input">
                    <h2><?php _e('Method 1: CSV Upload', 'ai-product-creator'); ?></h2>
                    <input type="file" id="csv-upload" accept=".csv" />
                    <p class="description"><?php _e('Upload a CSV file with "product_name" column', 'ai-product-creator'); ?></p>
                    
                    <h2><?php _e('Method 2: Manual Entry', 'ai-product-creator'); ?></h2>
                    <textarea id="bulk-products" rows="10" class="large-text" 
                              placeholder="<?php _e('Enter product names, one per line', 'ai-product-creator'); ?>"></textarea>
                    
                    <h3><?php _e('Bulk Settings', 'ai-product-creator'); ?></h3>
                    <table class="form-table">
                        <tr>
                            <td><?php _e('Description Style:', 'ai-product-creator'); ?></td>
                            <td>
                                <select id="bulk-style">
                                    <option value="professional"><?php _e('Professional', 'ai-product-creator'); ?></option>
                                    <option value="casual"><?php _e('Casual', 'ai-product-creator'); ?></option>
                                    <option value="persuasive"><?php _e('Persuasive', 'ai-product-creator'); ?></option>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <td><?php _e('Target Audience:', 'ai-product-creator'); ?></td>
                            <td>
                                <select id="bulk-audience">
                                    <option value="general"><?php _e('General', 'ai-product-creator'); ?></option>
                                    <option value="professionals"><?php _e('Professionals', 'ai-product-creator'); ?></option>
                                    <option value="families"><?php _e('Families', 'ai-product-creator'); ?></option>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <td><?php _e('Images per Product:', 'ai-product-creator'); ?></td>
                            <td>
                                <input type="number" id="bulk-images" min="1" max="5" value="3" />
                            </td>
                        </tr>
                        <tr>
                            <td><?php _e('Post Status:', 'ai-product-creator'); ?></td>
                            <td>
                                <select id="bulk-status">
                                    <option value="draft"><?php _e('Draft', 'ai-product-creator'); ?></option>
                                    <option value="publish"><?php _e('Published', 'ai-product-creator'); ?></option>
                                </select>
                            </td>
                        </tr>
                    </table>
                    
                    <button id="start-bulk-creation" class="button button-primary">
                        <?php _e('Start Bulk Creation', 'ai-product-creator'); ?>
                    </button>
                </div>

                <div class="apc-bulk-progress" style="display: none;">
                    <h2><?php _e('Bulk Creation Progress', 'ai-product-creator'); ?></h2>
                    <div class="progress-bar">
                        <div class="progress-fill"></div>
                    </div>
                    <div id="bulk-status-text"></div>
                    <div id="bulk-results"></div>
                </div>
            </div>
        </div>

        <style>
        .apc-bulk-container {
            max-width: 800px;
        }
        .progress-bar {
            width: 100%;
            height: 20px;
            background: #ddd;
            border-radius: 10px;
            overflow: hidden;
            margin: 20px 0;
        }
        .progress-fill {
            height: 100%;
            background: #007cba;
            width: 0%;
            transition: width 0.3s ease;
        }
        </style>
        <?php
    }

    /**
     * AJAX handler for searching images
     */
    public function ajax_search_images()
    {
        check_ajax_referer('apc_integration_nonce', 'nonce');

        $product_name = sanitize_text_field($_POST['product_name']);
        $options = array();

        if (isset($_POST['per_page'])) {
            $options['per_page'] = intval($_POST['per_page']);
        }

        try {
            $images = $this->image_search->search_images($product_name, $options);
            wp_send_json_success($images);
        } catch (Exception $e) {
            wp_send_json_error($e->getMessage());
        }
    }

    /**
     * AJAX handler for generating description
     */
    public function ajax_generate_description()
    {
        check_ajax_referer('apc_integration_nonce', 'nonce');

        $product_name = sanitize_text_field($_POST['product_name']);
        $options = array();

        // Parse options from request
        if (isset($_POST['style'])) {
            $options['style'] = sanitize_text_field($_POST['style']);
        }
        if (isset($_POST['length'])) {
            $options['length'] = sanitize_text_field($_POST['length']);
        }
        if (isset($_POST['target_audience'])) {
            $options['target_audience'] = sanitize_text_field($_POST['target_audience']);
        }
        if (isset($_POST['include_benefits'])) {
            $options['include_benefits'] = (bool) $_POST['include_benefits'];
        }
        if (isset($_POST['include_features'])) {
            $options['include_features'] = (bool) $_POST['include_features'];
        }
        if (isset($_POST['include_uses'])) {
            $options['include_uses'] = (bool) $_POST['include_uses'];
        }
        if (isset($_POST['seo_keywords'])) {
            $keywords = sanitize_text_field($_POST['seo_keywords']);
            $options['seo_keywords'] = array_map('trim', explode(',', $keywords));
        }
        if (isset($_POST['images']) && is_array($_POST['images'])) {
            $options['images'] = array_map(function($img) {
                return array(
                    'url' => esc_url_raw($img['url']),
                    'alt' => sanitize_text_field($img['alt']),
                    'source' => sanitize_text_field($img['source']),
                    'width' => intval($img['width']),
                    'height' => intval($img['height'])
                );
            }, $_POST['images']);
        }

        try {
            $description = $this->description_generator->generate_description($product_name, $options);
            $analysis = $this->description_generator->analyze_description_quality($description);
            
            wp_send_json_success(array(
                'description' => $description,
                'analysis' => $analysis
            ));
        } catch (Exception $e) {
            wp_send_json_error($e->getMessage());
        }
    }

    /**
     * AJAX handler for creating complete product
     */
    public function ajax_create_complete_product()
    {
        check_ajax_referer('apc_integration_nonce', 'nonce');

        if (!current_user_can('edit_posts')) {
            wp_send_json_error(__('Insufficient permissions', 'ai-product-creator'));
        }

        $product_name = sanitize_text_field($_POST['product_name']);
        $description = wp_kses_post($_POST['description']);
        $post_type = sanitize_text_field($_POST['post_type']);
        $post_status = sanitize_text_field($_POST['post_status']);
        $images = isset($_POST['images']) ? $_POST['images'] : array();

        try {
            $product_id = $this->create_complete_product(array(
                'name' => $product_name,
                'description' => $description,
                'post_type' => $post_type,
                'post_status' => $post_status,
                'images' => $images,
                'price' => isset($_POST['price']) ? floatval($_POST['price']) : null,
                'sku' => isset($_POST['sku']) ? sanitize_text_field($_POST['sku']) : null,
            ));

            wp_send_json_success(array(
                'product_id' => $product_id,
                'edit_url' => get_edit_post_link($product_id),
                'view_url' => get_permalink($product_id)
            ));
        } catch (Exception $e) {
            wp_send_json_error($e->getMessage());
        }
    }

    /**
     * Create complete product with all data
     */
    public function create_complete_product($data)
    {
        $post_data = array(
            'post_title' => $data['name'],
            'post_content' => $data['description'],
            'post_type' => $data['post_type'],
            'post_status' => $data['post_status'],
            'meta_input' => array(
                '_apc_generated_description' => $data['description'],
                '_apc_source_images' => $data['images'],
                '_apc_generation_settings' => array(
                    'timestamp' => current_time('mysql'),
                    'version' => APC_PLUGIN_VERSION
                )
            )
        );

        $product_id = wp_insert_post($post_data);

        if (is_wp_error($product_id)) {
            throw new Exception('Failed to create product: ' . $product_id->get_error_message());
        }

        // Handle images
        if (!empty($data['images'])) {
            $this->attach_images_to_product($product_id, $data['images']);
        }

        // Handle WooCommerce specific data
        if ($data['post_type'] === 'product' && function_exists('wc_get_product')) {
            $this->setup_woocommerce_product($product_id, $data);
        }

        apc_log('Product created successfully', array(
            'product_id' => $product_id,
            'name' => $data['name'],
            'image_count' => count($data['images'])
        ));

        return $product_id;
    }

    /**
     * Attach images to product
     */
    private function attach_images_to_product($product_id, $images)
    {
        $attachment_ids = array();

        foreach ($images as $index => $image_data) {
            try {
                $attachment_id = $this->image_search->download_and_save_image($image_data, $product_id);
                
                if (!is_wp_error($attachment_id)) {
                    $attachment_ids[] = $attachment_id;
                    
                    // Set first image as featured image
                    if ($index === 0) {
                        set_post_thumbnail($product_id, $attachment_id);
                    }
                }
            } catch (Exception $e) {
                apc_error_log('Failed to attach image', array(
                    'product_id' => $product_id,
                    'image_url' => $image_data['url'],
                    'error' => $e->getMessage()
                ));
            }
        }

        // Store attachment IDs for reference
        update_post_meta($product_id, '_apc_attached_images', $attachment_ids);

        return $attachment_ids;
    }

    /**
     * Setup WooCommerce product specifics
     */
    private function setup_woocommerce_product($product_id, $data)
    {
        if (!function_exists('wc_get_product')) {
            return;
        }

        $product = wc_get_product($product_id);
        
        if (!$product) {
            return;
        }

        // Set price if provided
        if (isset($data['price']) && $data['price'] > 0) {
            $product->set_regular_price($data['price']);
            $product->set_price($data['price']);
        }

        // Set SKU if provided
        if (isset($data['sku']) && !empty($data['sku'])) {
            $product->set_sku($data['sku']);
        }

        // Set basic product data
        $product->set_catalog_visibility('visible');
        $product->set_status($data['post_status']);
        $product->set_manage_stock(false);
        $product->set_stock_status('instock');

        $product->save();
    }

    /**
     * Add WooCommerce meta boxes
     */
    public function add_woocommerce_meta_boxes()
    {
        add_meta_box(
            'apc-product-generator',
            __('AI Product Generator', 'ai-product-creator'),
            array($this, 'render_woocommerce_meta_box'),
            'product',
            'side',
            'default'
        );
    }

    /**
     * Render WooCommerce meta box
     */
    public function render_woocommerce_meta_box($post)
    {
        $generated_description = get_post_meta($post->ID, '_apc_generated_description', true);
        $source_images = get_post_meta($post->ID, '_apc_source_images', true);
        ?>
        <div class="apc-woo-meta-box">
            <?php if ($generated_description): ?>
                <p><strong><?php _e('AI Generated:', 'ai-product-creator'); ?></strong> <?php _e('Yes', 'ai-product-creator'); ?></p>
                <button type="button" class="button regenerate-description" data-product-id="<?php echo $post->ID; ?>">
                    <?php _e('Regenerate Description', 'ai-product-creator'); ?>
                </button>
            <?php else: ?>
                <p><?php _e('This product was not created with AI.', 'ai-product-creator'); ?></p>
                <button type="button" class="button generate-description" data-product-id="<?php echo $post->ID; ?>">
                    <?php _e('Generate AI Description', 'ai-product-creator'); ?>
                </button>
            <?php endif; ?>
            
            <?php if ($source_images): ?>
                <hr>
                <p><strong><?php _e('Source Images:', 'ai-product-creator'); ?></strong> <?php echo count($source_images); ?></p>
                <button type="button" class="button search-more-images" data-product-id="<?php echo $post->ID; ?>">
                    <?php _e('Find More Images', 'ai-product-creator'); ?>
                </button>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Save WooCommerce meta
     */
    public function save_woocommerce_meta($post_id)
    {
        if (get_post_type($post_id) !== 'product') {
            return;
        }

        // Additional processing for WooCommerce products can be added here
    }

    /**
     * Bulk product creation handler
     */
    public function ajax_bulk_create_products()
    {
        check_ajax_referer('apc_integration_nonce', 'nonce');

        if (!current_user_can('edit_posts')) {
            wp_send_json_error(__('Insufficient permissions', 'ai-product-creator'));
        }

        $products = isset($_POST['products']) ? $_POST['products'] : array();
        $settings = isset($_POST['settings']) ? $_POST['settings'] : array();

        if (empty($products)) {
            wp_send_json_error(__('No products provided', 'ai-product-creator'));
        }

        $results = array();
        $total = count($products);

        foreach ($products as $index => $product_name) {
            $product_name = sanitize_text_field($product_name);
            
            try {
                // Search for images
                $images = $this->image_search->search_images($product_name, array(
                    'per_page' => intval($settings['images_per_product'])
                ));

                // Generate description
                $description_options = array(
                    'style' => $settings['style'],
                    'target_audience' => $settings['audience'],
                    'length' => 'medium',
                    'images' => array_slice($images, 0, 3) // Use top 3 images for context
                );

                $description = $this->description_generator->generate_description($product_name, $description_options);

                // Create product
                $product_id = $this->create_complete_product(array(
                    'name' => $product_name,
                    'description' => $description,
                    'post_type' => isset($settings['post_type']) ? $settings['post_type'] : 'post',
                    'post_status' => $settings['status'],
                    'images' => array_slice($images, 0, intval($settings['images_per_product']))
                ));

                $results[] = array(
                    'success' => true,
                    'product_name' => $product_name,
                    'product_id' => $product_id,
                    'edit_url' => get_edit_post_link($product_id)
                );

            } catch (Exception $e) {
                $results[] = array(
                    'success' => false,
                    'product_name' => $product_name,
                    'error' => $e->getMessage()
                );
            }

            // Send progress update
            $progress = (($index + 1) / $total) * 100;
            wp_send_json_success(array(
                'progress' => $progress,
                'current' => $index + 1,
                'total' => $total,
                'results' => $results,
                'completed' => $index + 1 === $total
            ));
        }
    }

    /**
     * Get product creation statistics
     */
    public function get_creation_statistics()
    {
        global $wpdb;

        $stats = array();

        // Total AI-generated products
        $ai_products = $wpdb->get_var("
            SELECT COUNT(*) 
            FROM {$wpdb->postmeta} 
            WHERE meta_key = '_apc_generated_description' 
            AND meta_value != ''
        ");

        $stats['ai_products'] = intval($ai_products);

        // Products created this month
        $this_month = $wpdb->get_var($wpdb->prepare("
            SELECT COUNT(DISTINCT p.ID) 
            FROM {$wpdb->posts} p
            JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
            WHERE pm.meta_key = '_apc_generated_description'
            AND p.post_date >= %s
        ", date('Y-m-01')));

        $stats['this_month'] = intval($this_month);

        // Most used image sources
        $image_sources = $wpdb->get_results("
            SELECT pm.meta_value as images
            FROM {$wpdb->postmeta} pm
            WHERE pm.meta_key = '_apc_source_images'
            AND pm.meta_value != ''
        ");

        $source_counts = array();
        foreach ($image_sources as $row) {
            $images = maybe_unserialize($row->images);
            if (is_array($images)) {
                foreach ($images as $image) {
                    if (isset($image['source'])) {
                        $source = $image['source'];
                        $source_counts[$source] = isset($source_counts[$source]) ? $source_counts[$source] + 1 : 1;
                    }
                }
            }
        }

        $stats['image_sources'] = $source_counts;

        return $stats;
    }

    /**
     * Export products as CSV
     */
    public function export_ai_products_csv()
    {
        if (!current_user_can('manage_options')) {
            wp_die(__('Insufficient permissions', 'ai-product-creator'));
        }

        global $wpdb;

        $products = $wpdb->get_results("
            SELECT p.ID, p.post_title, p.post_content, p.post_date, p.post_status
            FROM {$wpdb->posts} p
            JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
            WHERE pm.meta_key = '_apc_generated_description'
            AND pm.meta_value != ''
            ORDER BY p.post_date DESC
        ");

        $filename = 'ai-products-export-' . date('Y-m-d') . '.csv';

        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $output = fopen('php://output', 'w');

        // CSV headers
        fputcsv($output, array(
            'ID',
            'Title',
            'Description',
            'Status',
            'Created Date',
            'Image Count',
            'Edit URL'
        ));

        foreach ($products as $product) {
            $source_images = get_post_meta($product->ID, '_apc_source_images', true);
            $image_count = is_array($source_images) ? count($source_images) : 0;

            fputcsv($output, array(
                $product->ID,
                $product->post_title,
                wp_strip_all_tags($product->post_content),
                $product->post_status,
                $product->post_date,
                $image_count,
                get_edit_post_link($product->ID)
            ));
        }

        fclose($output);
        exit;
    }

    /**
     * Add dashboard widget
     */
    public function add_dashboard_widget()
    {
        wp_add_dashboard_widget(
            'apc_dashboard_widget',
            __('AI Product Creator Stats', 'ai-product-creator'),
            array($this, 'render_dashboard_widget')
        );
    }

    /**
     * Render dashboard widget
     */
    public function render_dashboard_widget()
    {
        $stats = $this->get_creation_statistics();
        ?>
        <div class="apc-dashboard-widget">
            <div class="apc-stats-grid">
                <div class="apc-stat">
                    <h3><?php echo esc_html($stats['ai_products']); ?></h3>
                    <p><?php _e('Total AI Products', 'ai-product-creator'); ?></p>
                </div>
                <div class="apc-stat">
                    <h3><?php echo esc_html($stats['this_month']); ?></h3>
                    <p><?php _e('Created This Month', 'ai-product-creator'); ?></p>
                </div>
            </div>

            <?php if (!empty($stats['image_sources'])): ?>
                <div class="apc-sources">
                    <h4><?php _e('Popular Image Sources', 'ai-product-creator'); ?></h4>
                    <?php
                    arsort($stats['image_sources']);
                    foreach (array_slice($stats['image_sources'], 0, 3) as $source => $count):
                    ?>
                        <div class="apc-source-stat">
                            <span class="source-name"><?php echo esc_html(ucfirst($source)); ?></span>
                            <span class="source-count"><?php echo esc_html($count); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="apc-widget-actions">
                <a href="<?php echo admin_url('admin.php?page=ai-product-creator'); ?>" class="button button-primary">
                    <?php _e('Create New Product', 'ai-product-creator'); ?>
                </a>
                <a href="<?php echo admin_url('admin.php?page=apc-bulk-creator'); ?>" class="button">
                    <?php _e('Bulk Creator', 'ai-product-creator'); ?>
                </a>
            </div>
        </div>

        <style>
        .apc-dashboard-widget {
            font-family: -apple-system,BlinkMacSystemFont,Segoe UI,Roboto,Oxygen-Sans,Ubuntu,Cantarell,Helvetica Neue,sans-serif;
        }
        .apc-stats-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 20px;
        }
        .apc-stat {
            text-align: center;
            padding: 15px;
            background: #f9f9f9;
            border-radius: 4px;
        }
        .apc-stat h3 {
            font-size: 28px;
            margin: 0 0 5px 0;
            color: #007cba;
        }
        .apc-stat p {
            margin: 0;
            color: #666;
            font-size: 12px;
        }
        .apc-sources {
            margin-bottom: 20px;
        }
        .apc-sources h4 {
            margin: 0 0 10px 0;
            font-size: 14px;
        }
        .apc-source-stat {
            display: flex;
            justify-content: space-between;
            padding: 5px 0;
            border-bottom: 1px solid #eee;
        }
        .apc-widget-actions {
            display: flex;
            gap: 10px;
        }
        .apc-widget-actions .button {
            flex: 1;
            justify-content: center;
        }
        </style>
        <?php
    }

    /**
     * Add admin notices for configuration
     */
    public function admin_notices()
    {
        // Check if AI service is configured
        $ai_service = get_option('apc_ai_service');
        $has_ai_key = false;

        switch ($ai_service) {
            case 'openai':
                $has_ai_key = !empty(get_option('apc_openai_api_key'));
                break;
            case 'claude':
                $has_ai_key = !empty(get_option('apc_claude_api_key'));
                break;
            case 'gemini':
                $has_ai_key = !empty(get_option('apc_gemini_api_key'));
                break;
        }

        if (!$has_ai_key) {
            ?>
            <div class="notice notice-warning">
                <p>
                    <?php _e('AI Product Creator: Please configure your AI service API key to start generating product descriptions.', 'ai-product-creator'); ?>
                    <a href="<?php echo admin_url('admin.php?page=apc-settings'); ?>"><?php _e('Configure now', 'ai-product-creator'); ?></a>
                </p>
            </div>
            <?php
        }

        // Check if any image sources are configured
        $image_sources = get_option('apc_image_sources', array());
        $has_image_source = false;

        foreach ($image_sources as $source) {
            switch ($source) {
                case 'unsplash':
                    if (!empty(get_option('apc_unsplash_access_key'))) {
                        $has_image_source = true;
                    }
                    break;
                case 'google':
                    if (!empty(get_option('apc_google_api_key')) && !empty(get_option('apc_google_search_engine_id'))) {
                        $has_image_source = true;
                    }
                    break;
                case 'pixabay':
                    if (!empty(get_option('apc_pixabay_api_key'))) {
                        $has_image_source = true;
                    }
                    break;
                case 'pexels':
                    if (!empty(get_option('apc_pexels_api_key'))) {
                        $has_image_source = true;
                    }
                    break;
                case 'bing':
                    if (!empty(get_option('apc_bing_api_key'))) {
                        $has_image_source = true;
                    }
                    break;
            }
            if ($has_image_source) break;
        }

        if (!$has_image_source) {
            ?>
            <div class="notice notice-warning">
                <p>
                    <?php _e('AI Product Creator: Please configure at least one image source to enable image searching.', 'ai-product-creator'); ?>
                    <a href="<?php echo admin_url('admin.php?page=apc-image-search'); ?>"><?php _e('Configure now', 'ai-product-creator'); ?></a>
                </p>
            </div>
            <?php
        }
    }
}

// Initialize the integration
add_action('plugins_loaded', function() {
    new APC_Product_Creator_Integration();
});

// Add AJAX handlers for bulk operations
add_action('wp_ajax_apc_bulk_create_products', array('APC_Product_Creator_Integration', 'ajax_bulk_create_products'));

// Add dashboard widget
add_action('wp_dashboard_setup', function() {
    $integration = new APC_Product_Creator_Integration();
    $integration->add_dashboard_widget();
});

// Add admin notices
add_action('admin_notices', function() {
    $integration = new APC_Product_Creator_Integration();
    $integration->admin_notices();
});