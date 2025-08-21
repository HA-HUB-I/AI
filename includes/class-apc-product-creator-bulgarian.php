<?php
/**
 * Product Creator Functions - Bulgarian Edition (Fixed)
 * 
 * @package AI_Product_Creator
 * @since 1.0.2
 */

if (!defined('ABSPATH')) {
    exit;
}

class APC_Product_Creator_Bulgarian {
    
    private $ai_service;
    private $image_search;
    
    public function __construct() {
        $this->ai_service = new APC_AI_Service_Bulgarian();
        $this->image_search = class_exists('APC_Image_Search') ? new APC_Image_Search() : null;
    }
    
    /**
     * Create a new WooCommerce product with AI content
     */
    public function create_product($args) {
        // Apply filter for custom args preprocessing
        $args = apply_filters('apc_before_product_creation', $args);
        
        // Validate required arguments
        if (empty($args['name'])) {
            throw new Exception(__('Името на продукта е задължително.', 'ai-product-creator'));
        }
        
        // Set default values
        $defaults = array(
            'name' => '',
            'generate_description' => true,
            'search_image' => false,
            'auto_publish' => false,
            'category' => '',
            'price' => 0,
            'sku' => '',
            'stock_status' => 'instock',
            'featured' => false,
            'target_audience' => '',
            'product_type' => 'simple',
        );
        
        $args = wp_parse_args($args, $defaults);
        
        // Sanitize inputs
        $product_name = sanitize_text_field($args['name']);
        $category = sanitize_text_field($args['category']);
        $price = floatval($args['price']);
        $sku = sanitize_text_field($args['sku']);
        
        apc_log('Започване на създаване на продукт', array(
            'name' => $product_name,
            'category' => $category,
            'price' => $price
        ));
        
        // Hook before product creation
        do_action('apc_before_create_product', $args);
        
        // Start product creation process
        $product_data = array(
            'post_title' => $product_name,
            'post_content' => '',
            'post_excerpt' => '',
            'post_status' => $args['auto_publish'] ? 'publish' : 'draft',
            'post_type' => 'product',
            'meta_input' => array(
                '_visibility' => 'visible',
                '_stock_status' => $args['stock_status'],
                '_manage_stock' => 'no',
                '_featured' => $args['featured'] ? 'yes' : 'no',
                '_virtual' => 'no',
                '_downloadable' => 'no',
                '_sold_individually' => 'no',
                '_purchase_note' => '',
                '_weight' => '',
                '_length' => '',
                '_width' => '',
                '_height' => '',
                '_upsell_ids' => array(),
                '_crosssell_ids' => array(),
                '_default_attributes' => array(),
                '_product_attributes' => array(),
                '_product_image_gallery' => '',
            )
        );
        
        // Apply filter for custom product data
        $product_data = apply_filters('apc_product_data', $product_data, $args);
        
        // Set price if provided
        if ($price > 0) {
            $product_data['meta_input']['_price'] = $price;
            $product_data['meta_input']['_regular_price'] = $price;
        }
        
        // Set SKU if provided
        if (!empty($sku)) {
            // Check if SKU already exists
            if ($this->sku_exists($sku)) {
                throw new Exception(sprintf(__('SKU "%s" вече съществува.', 'ai-product-creator'), $sku));
            }
            $product_data['meta_input']['_sku'] = $sku;
        }
        
        // Create the product
        $product_id = wp_insert_post($product_data);
        
        if (is_wp_error($product_id)) {
            $error = 'Неуспешно създаване на продукт: ' . $product_id->get_error_message();
            apc_error_log($error);
            throw new Exception($error);
        }
        
        apc_log('Продукт създаден с ID', array('product_id' => $product_id));
        
        // Set product type
        wp_set_object_terms($product_id, $args['product_type'], 'product_type');
        
        // Set category if provided
        if (!empty($category)) {
            $this->set_product_category($product_id, $category);
        }
        
        // Generate description if requested
        if ($args['generate_description']) {
            try {
                $description_options = array(
                    'category' => $category,
                    'target_audience' => $args['target_audience'],
                    'product_id' => $product_id,
                );
                
                $description = $this->ai_service->generate_description($product_name, $description_options);
                $this->update_product_description($product_id, $description);
                
                // Generate features as well
                $features = $this->ai_service->generate_features($product_name, $category, $description_options);
                if (!empty($features)) {
                    $this->set_product_features($product_id, $features);
                }
                
                // Generate SEO titles
                $seo_titles = $this->ai_service->generate_seo_titles($product_name, $description_options);
                if (!empty($seo_titles) && count($seo_titles) > 1) {
                    // Store alternative titles as meta for later use
                    update_post_meta($product_id, '_apc_seo_titles', $seo_titles);
                }
                
            } catch (Exception $e) {
                apc_error_log('Грешка при генериране на описание', array('error' => $e->getMessage()));
                // Continue without description
            }
        }
        
        // Search and set image if requested
        if ($args['search_image'] && $this->image_search) {
            try {
                $images = $this->image_search->search_images($product_name);
                if (!empty($images)) {
                    $this->set_product_images($product_id, $images);
                }
            } catch (Exception $e) {
                apc_error_log('Грешка при търсене на изображения', array('error' => $e->getMessage()));
                // Continue without images
            }
        }
        
        // Hook after product creation
        do_action('apc_product_created', $product_id, $args);
        
        apc_log('Продукт създаден успешно', array('product_id' => $product_id));
        
        return $product_id;
    }
    
    /**
     * Update existing product with AI-generated content
     */
    public function update_product_with_ai($product_id, $options = array()) {
        $product = wc_get_product($product_id);
        
        if (!$product) {
            throw new Exception(__('Продуктът не е намерен.', 'ai-product-creator'));
        }
        
        $product_name = $product->get_name();
        $updated = false;
        
        apc_log('Започване на обновяване на продукт с AI', array(
            'product_id' => $product_id,
            'product_name' => $product_name
        ));
        
        // Hook before update
        do_action('apc_before_product_update', $product_id, $options);
        
        // Update description if requested
        if (!empty($options['update_description'])) {
            try {
                $category = '';
                $categories = wp_get_post_terms($product_id, 'product_cat');
                if (!empty($categories)) {
                    $category = $categories[0]->name;
                }
                
                $description_options = array(
                    'category' => $category,
                    'product_id' => $product_id,
                    'update_mode' => true,
                );
                
                $description = $this->ai_service->generate_description($product_name, $description_options);
                $this->update_product_description($product_id, $description);
                $updated = true;
                
                apc_log('Описанието е обновено', array('product_id' => $product_id));
                
            } catch (Exception $e) {
                apc_error_log('Грешка при обновяване на описание', array('error' => $e->getMessage()));
            }
        }
        
        // Update features if requested
        if (!empty($options['update_features'])) {
            try {
                $category = '';
                $categories = wp_get_post_terms($product_id, 'product_cat');
                if (!empty($categories)) {
                    $category = $categories[0]->name;
                }
                
                $features = $this->ai_service->generate_features($product_name, $category);
                if (!empty($features)) {
                    $this->set_product_features($product_id, $features);
                    $updated = true;
                    apc_log('Характеристиките са обновени', array('product_id' => $product_id));
                }
                
            } catch (Exception $e) {
                apc_error_log('Грешка при обновяване на характеристики', array('error' => $e->getMessage()));
            }
        }
        
        // Update images if requested
        if (!empty($options['update_images']) && $this->image_search) {
            try {
                $images = $this->image_search->search_images($product_name);
                if (!empty($images)) {
                    // Remove existing images if requested
                    if (!empty($options['replace_images'])) {
                        $this->remove_product_images($product_id);
                    }
                    
                    $this->set_product_images($product_id, $images);
                    $updated = true;
                    apc_log('Изображенията са обновени', array('product_id' => $product_id));
                }
            } catch (Exception $e) {
                apc_error_log('Грешка при обновяване на изображения', array('error' => $e->getMessage()));
            }
        }
        
        if ($updated) {
            // Hook after successful update
            do_action('apc_product_updated', $product_id, $options);
            apc_log('Продукт обновен успешно', array('product_id' => $product_id));
        }
        
        return $updated;
    }
    
    /**
     * Check if SKU exists
     */
    private function sku_exists($sku) {
        global $wpdb;
        
        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_sku' AND meta_value = %s",
            $sku
        ));
        
        return !empty($existing);
    }
    
    /**
     * Set product category
     */
    private function set_product_category($product_id, $category) {
        if (is_numeric($category)) {
            // Category ID provided
            wp_set_object_terms($product_id, intval($category), 'product_cat');
        } else {
            // Category name provided - find or create
            $term = get_term_by('name', $category, 'product_cat');
            
            if (!$term) {
                // Create new category
                $term = wp_insert_term($category, 'product_cat');
                if (!is_wp_error($term)) {
                    wp_set_object_terms($product_id, $term['term_id'], 'product_cat');
                    apc_log('Нова категория създадена', array('category' => $category, 'term_id' => $term['term_id']));
                }
            } else {
                wp_set_object_terms($product_id, $term->term_id, 'product_cat');
                apc_log('Категория зададена', array('category' => $category, 'term_id' => $term->term_id));
            }
        }
    }
    
    /**
     * Update product description
     */
    private function update_product_description($product_id, $description) {
        // Generate short description (excerpt)
        $short_description = $this->generate_short_description($description);
        
        $updated_product = array(
            'ID' => $product_id,
            'post_content' => $description,
            'post_excerpt' => $short_description,
        );
        
        // Apply filter for custom description processing
        $updated_product = apply_filters('apc_before_description_update', $updated_product, $product_id, $description);
        
        $result = wp_update_post($updated_product);
        
        if ($result) {
            // Hook after description update
            do_action('apc_description_updated', $product_id, $description, $short_description);
            apc_log('Описание обновено', array('product_id' => $product_id, 'length' => strlen($description)));
        }
        
        return $result;
    }
    
    /**
     * Generate short description from full description
     */
    private function generate_short_description($description) {
        // Remove HTML tags
        $short = wp_strip_all_tags($description);
        
        // Try to get first sentence
        $sentences = preg_split('/[.!?]/', $short);
        if (!empty($sentences[0]) && strlen(trim($sentences[0])) <= 160) {
            $short = trim($sentences[0]) . '.';
        } else {
            // Fallback to character limit
            if (mb_strlen($short, 'UTF-8') > 160) {
                $short = mb_substr($short, 0, 157, 'UTF-8') . '...';
            }
        }
        
        // Apply filter for custom short description
        return apply_filters('apc_short_description', $short, $description);
    }
    
    /**
     * Set product features as attributes
     */
    private function set_product_features($product_id, $features) {
        if (empty($features)) {
            return;
        }
        
        // Create or get "Характеристики" attribute
        $attribute_name = 'pa_characteristics';
        $attribute_label = __('Характеристики', 'ai-product-creator');
        
        // Register attribute taxonomy if it doesn't exist
        if (!taxonomy_exists($attribute_name)) {
            $this->create_product_attribute($attribute_name, $attribute_label);
        }
        
        // Add terms for each feature
        $term_ids = array();
        foreach ($features as $feature) {
            $feature = trim($feature);
            if (empty($feature)) continue;
            
            $term = wp_insert_term($feature, $attribute_name);
            if (!is_wp_error($term)) {
                $term_ids[] = $term['term_id'];
            } elseif ($term->get_error_code() === 'term_exists') {
                $existing_term = get_term_by('name', $feature, $attribute_name);
                if ($existing_term) {
                    $term_ids[] = $existing_term->term_id;
                }
            }
        }
        
        // Set terms for product
        if (!empty($term_ids)) {
            wp_set_object_terms($product_id, $term_ids, $attribute_name);
            
            // Update product attributes meta
            $product_attributes = get_post_meta($product_id, '_product_attributes', true);
            if (!is_array($product_attributes)) {
                $product_attributes = array();
            }
            
            $product_attributes[$attribute_name] = array(
                'name' => $attribute_name,
                'value' => '',
                'position' => count($product_attributes),
                'is_visible' => 1,
                'is_variation' => 0,
                'is_taxonomy' => 1,
            );
            
            update_post_meta($product_id, '_product_attributes', $product_attributes);
            
            // Hook after features set
            do_action('apc_features_set', $product_id, $features, $term_ids);
            
            apc_log('Характеристики зададени', array(
                'product_id' => $product_id,
                'features_count' => count($features),
                'term_ids' => $term_ids
            ));
        }
    }
    
    /**
     * Create product attribute taxonomy
     */
    private function create_product_attribute($attribute_name, $attribute_label) {
        // Check if WooCommerce function exists
        if (!function_exists('wc_create_attribute')) {
            apc_error_log('wc_create_attribute функцията не съществува');
            return;
        }
        
        $attribute_id = wc_create_attribute(array(
            'name' => $attribute_label,
            'slug' => $attribute_name,
            'type' => 'select',
            'order_by' => 'menu_order',
            'has_archives' => false,
        ));
        
        if (!is_wp_error($attribute_id)) {
            register_taxonomy(
                $attribute_name,
                apply_filters('woocommerce_taxonomy_objects_' . $attribute_name, array('product')),
                array(
                    'labels' => array(
                        'name' => $attribute_label,
                    ),
                    'hierarchical' => false,
                    'show_ui' => false,
                    'query_var' => true,
                    'rewrite' => false,
                )
            );
            
            apc_log('Атрибут създаден', array(
                'attribute_name' => $attribute_name,
                'attribute_id' => $attribute_id
            ));
        } else {
            apc_error_log('Грешка при създаване на атрибут', array(
                'error' => $attribute_id->get_error_message()
            ));
        }
    }
    
    /**
     * Set product images
     */
    private function set_product_images($product_id, $images) {
        if (empty($images) || !$this->image_search) {
            return;
        }
        
        $attachment_ids = array();
        $featured_set = false;
        $max_images = apply_filters('apc_max_product_images', 5, $product_id);
        
        // Download and save images
        foreach (array_slice($images, 0, $max_images) as $index => $image) {
            try {
                $attachment_id = $this->image_search->download_and_save_image($image, $product_id);
                
                if (!is_wp_error($attachment_id)) {
                    $attachment_ids[] = $attachment_id;
                    
                    // Set first image as featured
                    if (!$featured_set) {
                        set_post_thumbnail($product_id, $attachment_id);
                        $featured_set = true;
                        apc_log('Главно изображение зададено', array(
                            'product_id' => $product_id,
                            'attachment_id' => $attachment_id
                        ));
                    }
                }
            } catch (Exception $e) {
                apc_error_log('Грешка при изтегляне на изображение', array('error' => $e->getMessage()));
                continue;
            }
        }
        
        // Set gallery images (excluding featured image)
        if (count($attachment_ids) > 1) {
            $gallery_ids = array_slice($attachment_ids, 1);
            update_post_meta($product_id, '_product_image_gallery', implode(',', $gallery_ids));
            
            apc_log('Галерия зададена', array(
                'product_id' => $product_id,
                'gallery_count' => count($gallery_ids)
            ));
        }
        
        // Hook after images set
        do_action('apc_images_set', $product_id, $attachment_ids, $images);
    }
    
    /**
     * Remove existing product images
     */
    private function remove_product_images($product_id) {
        // Remove featured image
        $featured_id = get_post_thumbnail_id($product_id);
        if ($featured_id) {
            wp_delete_attachment($featured_id, true);
            delete_post_thumbnail($product_id);
        }
        
        // Remove gallery images
        $gallery = get_post_meta($product_id, '_product_image_gallery', true);
        if (!empty($gallery)) {
            $gallery_ids = explode(',', $gallery);
            foreach ($gallery_ids as $attachment_id) {
                wp_delete_attachment(intval($attachment_id), true);
            }
            delete_post_meta($product_id, '_product_image_gallery');
        }
        
        apc_log('Изображения премахнати', array('product_id' => $product_id));
    }
    
    /**
     * Bulk create products from a list
     */
    public function bulk_create_products($product_names, $default_options = array()) {
        $results = array(
            'success' => array(),
            'errors' => array(),
            'total' => count($product_names),
        );
        
        apc_log('Започване на масово създаване на продукти', array('count' => count($product_names)));
        
        // Hook before bulk creation
        do_action('apc_before_bulk_create', $product_names, $default_options);
        
        foreach ($product_names as $index => $name) {
            try {
                $options = array_merge($default_options, array('name' => $name));
                
                // Apply filter for individual product options
                $options = apply_filters('apc_bulk_product_options', $options, $name, $index);
                
                $product_id = $this->create_product($options);
                
                $results['success'][] = array(
                    'name' => $name,
                    'product_id' => $product_id,
                    'edit_url' => admin_url('post.php?post=' . $product_id . '&action=edit'),
                );
                
                // Hook after individual product creation
                do_action('apc_bulk_product_created', $product_id, $name, $index);
                
            } catch (Exception $e) {
                $results['errors'][] = array(
                    'name' => $name,
                    'error' => $e->getMessage(),
                );
                
                apc_error_log('Грешка при масово създаване на продукт', array(
                    'name' => $name,
                    'error' => $e->getMessage()
                ));
            }
            
            // Small delay to avoid overwhelming the API
            if (($index + 1) % 3 === 0) {
                sleep(1);
            }
        }
        
        // Hook after bulk creation
        do_action('apc_after_bulk_create', $results);
        
        apc_log('Масово създаване завършено', array(
            'total' => $results['total'],
            'success' => count($results['success']),
            'errors' => count($results['errors'])
        ));
        
        return $results;
    }
    
    /**
     * Get product creation statistics
     */
    public function get_creation_stats($days = 30) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'apc_product_generation_log';
        $date_from = date('Y-m-d H:i:s', strtotime("-{$days} days"));
        
        $stats = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT 
                    COUNT(*) as total_products,
                    SUM(description_generated) as descriptions_generated,
                    SUM(image_found) as images_found,
                    COUNT(CASE WHEN status = 'completed' THEN 1 END) as successful,
                    COUNT(CASE WHEN status = 'failed' THEN 1 END) as failed
                FROM {$table_name} 
                WHERE generation_date >= %s",
                $date_from
            ),
            ARRAY_A
        );
        
        return $stats ?: array(
            'total_products' => 0,
            'descriptions_generated' => 0,
            'images_found' => 0,
            'successful' => 0,
            'failed' => 0,
        );
    }
}