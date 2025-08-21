<?php
/**
 * Hooks and Filters API for extensibility
 * 
 * @package AI_Product_Creator
 * @since 1.0.2
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * AI Product Creator Hooks and Filters Documentation
 * 
 * This file documents all available hooks and filters for extending the plugin
 */

class APC_Hooks_Documentation {
    
    /**
     * ACTION HOOKS
     * 
     * Hooks that allow other plugins to execute code at specific points
     */
    
    /**
     * Fired before AI description generation
     * 
     * @param string $product_name The product name
     * @param array $options Generation options
     * 
     * @example
     * add_action('apc_before_description_generation', function($product_name, $options) {
     *     error_log('Starting description generation for: ' . $product_name);
     * }, 10, 2);
     */
    // do_action('apc_before_description_generation', $product_name, $options);
    
    /**
     * Fired after successful description generation
     * 
     * @param string $description Generated description
     * @param string $product_name Product name
     * @param array $options Generation options
     * 
     * @example
     * add_action('apc_description_generated', function($description, $product_name, $options) {
     *     // Store description in external system
     *     MyPlugin::save_description($product_name, $description);
     * }, 10, 3);
     */
    // do_action('apc_description_generated', $description, $product_name, $options);
    
    /**
     * Fired before API request to OpenAI
     * 
     * @param array $body Request body
     * @param array $headers Request headers
     * @param string $product_name Product name
     * @param array $options Request options
     * 
     * @example
     * add_action('apc_before_api_request', function($body, $headers, $product_name, $options) {
     *     // Log API requests for monitoring
     *     MyMonitoring::log_api_request($product_name, $body);
     * }, 10, 4);
     */
    // do_action('apc_before_api_request', $body, $headers, $product_name, $options);
    
    /**
     * Fired after API response from OpenAI
     * 
     * @param mixed $response API response
     * @param string $product_name Product name
     * @param array $options Request options
     */
    // do_action('apc_after_api_request', $response, $product_name, $options);
    
    /**
     * Fired before product creation
     * 
     * @param array $args Product creation arguments
     * 
     * @example
     * add_action('apc_before_product_creation', function($args) {
     *     // Validate product data before creation
     *     if (empty($args['category'])) {
     *         $args['category'] = 'uncategorized';
     *     }
     * });
     */
    // do_action('apc_before_product_creation', $args);
    
    /**
     * Fired before creating actual WooCommerce product
     * 
     * @param array $args Product arguments
     */
    // do_action('apc_before_create_product', $args);
    
    /**
     * Fired after successful product creation
     * 
     * @param int $product_id Created product ID
     * @param array $args Product creation arguments
     * 
     * @example
     * add_action('apc_product_created', function($product_id, $args) {
     *     // Send notification about new product
     *     MyNotifications::send_new_product_alert($product_id);
     *     
     *     // Add to external inventory system
     *     MyInventory::add_product($product_id, $args);
     * }, 10, 2);
     */
    // do_action('apc_product_created', $product_id, $args);
    
    /**
     * Fired before product update with AI
     * 
     * @param int $product_id Product ID
     * @param array $options Update options
     */
    // do_action('apc_before_product_update', $product_id, $options);
    
    /**
     * Fired after successful product update
     * 
     * @param int $product_id Updated product ID
     * @param array $options Update options
     */
    // do_action('apc_product_updated', $product_id, $options);
    
    /**
     * Fired after description is updated
     * 
     * @param int $product_id Product ID
     * @param string $description New description
     * @param string $short_description New short description
     */
    // do_action('apc_description_updated', $product_id, $description, $short_description);
    
    /**
     * Fired after features are set
     * 
     * @param int $product_id Product ID
     * @param array $features Features array
     * @param array $term_ids Created term IDs
     */
    // do_action('apc_features_set', $product_id, $features, $term_ids);
    
    /**
     * Fired after images are set
     * 
     * @param int $product_id Product ID
     * @param array $attachment_ids Attachment IDs
     * @param array $images Original image data
     */
    // do_action('apc_images_set', $product_id, $attachment_ids, $images);
    
    /**
     * Fired before bulk product creation
     * 
     * @param array $product_names Array of product names
     * @param array $default_options Default options for all products
     */
    // do_action('apc_before_bulk_create', $product_names, $default_options);
    
    /**
     * Fired after individual product in bulk creation
     * 
     * @param int $product_id Created product ID
     * @param string $product_name Product name
     * @param int $index Product index in the batch
     */
    // do_action('apc_bulk_product_created', $product_id, $product_name, $index);
    
    /**
     * Fired after bulk creation is complete
     * 
     * @param array $results Bulk creation results
     */
    // do_action('apc_after_bulk_create', $results);
    
    /**
     * Fired before logging generation activity
     * 
     * @param array $log_data Log data to be inserted
     * @param string $product_name Product name
     * @param bool $success Whether generation was successful
     */
    // do_action('apc_before_log_generation', $log_data, $product_name, $success);
    
    /**
     * Fired after logging generation activity
     * 
     * @param int $log_id Inserted log ID
     * @param array $log_data Log data that was inserted
     * @param bool $success Whether generation was successful
     */
    // do_action('apc_after_log_generation', $log_id, $log_data, $success);
    
    
    /**
     * FILTER HOOKS
     * 
     * Filters that allow other plugins to modify data
     */
    
    /**
     * Filter product name before description generation
     * 
     * @param string $product_name Product name
     * @param array $options Generation options
     * @return string Modified product name
     * 
     * @example
     * add_filter('apc_before_description_generation', function($product_name, $options) {
     *     // Clean up product name
     *     return trim(str_replace(array('[', ']'), '', $product_name));
     * }, 10, 2);
     */
    // apply_filters('apc_before_description_generation', $product_name, $options);
    
    /**
     * Filter AI prompt before sending to OpenAI
     * 
     * @param string $prompt Generated prompt
     * @param string $product_name Product name
     * @param array $options Generation options
     * @return string Modified prompt
     * 
     * @example
     * add_filter('apc_ai_prompt', function($prompt, $product_name, $options) {
     *     // Add custom instructions
     *     $prompt .= ' Включи информация за безплатна доставка.';
     *     return $prompt;
     * }, 10, 3);
     */
    // apply_filters('apc_ai_prompt', $prompt, $product_name, $options);
    
    /**
     * Filter Bulgarian prompt specifically
     * 
     * @param string $prompt Bulgarian prompt
     * @param string $product_name Product name
     * @param string $category Product category
     * @param string $target_audience Target audience
     * @return string Modified prompt
     */
    // apply_filters('apc_bulgarian_prompt', $prompt, $product_name, $category, $target_audience);
    
    /**
     * Filter system prompt for AI
     * 
     * @param string $system_prompt System prompt
     * @return string Modified system prompt
     * 
     * @example
     * add_filter('apc_system_prompt', function($system_prompt) {
     *     return $system_prompt . ' Винаги споменавай екологичните предимства на продуктите.';
     * });
     */
    // apply_filters('apc_system_prompt', $system_prompt);
    
    /**
     * Filter AI model to use
     * 
     * @param string $model Default model (gpt-3.5-turbo)
     * @param array $options Generation options
     * @return string Model to use
     * 
     * @example
     * add_filter('apc_ai_model', function($model, $options) {
     *     // Use GPT-4 for premium products
     *     if (isset($options['premium']) && $options['premium']) {
     *         return 'gpt-4';
     *     }
     *     return $model;
     * }, 10, 2);
     */
    // apply_filters('apc_ai_model', $model, $options);
    
    /**
     * Filter AI max tokens
     * 
     * @param int $max_tokens Default max tokens (400)
     * @param array $options Generation options
     * @return int Max tokens to use
     */
    // apply_filters('apc_ai_max_tokens', $max_tokens, $options);
    
    /**
     * Filter AI temperature
     * 
     * @param float $temperature Default temperature (0.7)
     * @param array $options Generation options
     * @return float Temperature to use
     */
    // apply_filters('apc_ai_temperature', $temperature, $options);
    
    /**
     * Filter API request body
     * 
     * @param array $body Request body
     * @param string $product_name Product name
     * @param array $options Generation options
     * @return array Modified request body
     * 
     * @example
     * add_filter('apc_ai_request_body', function($body, $product_name, $options) {
     *     // Add custom parameters
     *     $body['frequency_penalty'] = 0.2;
     *     $body['presence_penalty'] = 0.1;
     *     return $body;
     * }, 10, 3);
     */
    // apply_filters('apc_ai_request_body', $body, $product_name, $options);
    
    /**
     * Filter API request headers
     * 
     * @param array $headers Request headers
     * @param array $options Generation options
     * @return array Modified headers
     */
    // apply_filters('apc_ai_request_headers', $headers, $options);
    
    /**
     * Filter API timeout
     * 
     * @param int $timeout Default timeout (60 seconds)
     * @param array $options Request options
     * @return int Timeout in seconds
     */
    // apply_filters('apc_api_timeout', $timeout, $options);
    
    /**
     * Filter generated description
     * 
     * @param string $description Generated description
     * @param string $product_name Product name
     * @param array $options Generation options
     * @return string Modified description
     * 
     * @example
     * add_filter('apc_generated_description', function($description, $product_name, $options) {
     *     // Add custom footer to all descriptions
     *     $description .= "\n\nБезплатна доставка за поръчки над 50 лв.";
     *     return $description;
     * }, 10, 3);
     */
    // apply_filters('apc_generated_description', $description, $product_name, $options);
    
    /**
     * Filter short description
     * 
     * @param string $short_description Generated short description
     * @param string $full_description Full description
     * @return string Modified short description
     */
    // apply_filters('apc_short_description', $short_description, $full_description);
    
    /**
     * Filter generated features
     * 
     * @param array $features Generated features
     * @param string $product_name Product name
     * @param string $category Product category
     * @return array Modified features
     * 
     * @example
     * add_filter('apc_generated_features', function($features, $product_name, $category) {
     *     // Always add eco-friendly feature
     *     $features[] = 'Екологично чист продукт';
     *     return $features;
     * }, 10, 3);
     */
    // apply_filters('apc_generated_features', $features, $product_name, $category);
    
    /**
     * Filter features prompt
     * 
     * @param string $prompt Features generation prompt
     * @param string $product_name Product name
     * @param string $category Product category
     * @param array $options Generation options
     * @return string Modified prompt
     */
    // apply_filters('apc_features_prompt', $prompt, $product_name, $category, $options);
    
    /**
     * Filter generated SEO titles
     * 
     * @param array $titles Generated SEO titles
     * @param string $product_name Product name
     * @param array $options Generation options
     * @return array Modified titles
     */
    // apply_filters('apc_generated_seo_titles', $titles, $product_name, $options);
    
    /**
     * Filter SEO titles prompt
     * 
     * @param string $prompt SEO titles generation prompt
     * @param string $product_name Product name
     * @param array $options Generation options
     * @return string Modified prompt
     */
    // apply_filters('apc_seo_titles_prompt', $prompt, $product_name, $options);
    
    /**
     * Filter product data before creation
     * 
     * @param array $product_data WordPress post data
     * @param array $args Original creation arguments
     * @return array Modified product data
     * 
     * @example
     * add_filter('apc_product_data', function($product_data, $args) {
     *     // Set custom post status based on category
     *     if ($args['category'] === 'draft-products') {
     *         $product_data['post_status'] = 'draft';
     *     }
     *     return $product_data;
     * }, 10, 2);
     */
    // apply_filters('apc_product_data', $product_data, $args);
    
    /**
     * Filter product data before description update
     * 
     * @param array $updated_product Product update data
     * @param int $product_id Product ID
     * @param string $description New description
     * @return array Modified update data
     */
    // apply_filters('apc_before_description_update', $updated_product, $product_id, $description);
    
    /**
     * Filter maximum images per product
     * 
     * @param int $max_images Default maximum (5)
     * @param int $product_id Product ID
     * @return int Maximum images to download
     */
    // apply_filters('apc_max_product_images', $max_images, $product_id);
    
    /**
     * Filter bulk product options for individual products
     * 
     * @param array $options Product options
     * @param string $product_name Product name
     * @param int $index Product index in batch
     * @return array Modified options
     * 
     * @example
     * add_filter('apc_bulk_product_options', function($options, $product_name, $index) {
     *     // Set different categories based on product name patterns
     *     if (strpos($product_name, 'Laptop') !== false) {
     *         $options['category'] = 'electronics';
     *     }
     *     return $options;
     * }, 10, 3);
     */
    // apply_filters('apc_bulk_product_options', $options, $product_name, $index);
}

/**
 * PRACTICAL EXAMPLES FOR DEVELOPERS
 */

/**
 * Example 1: Custom product template based on category
 */
function my_custom_product_templates() {
    add_filter('apc_ai_prompt', function($prompt, $product_name, $options) {
        $category = $options['category'] ?? '';
        
        switch ($category) {
            case 'electronics':
                $prompt .= ' Включи технически спецификации, гаранция и съвместимост.';
                break;
            case 'clothing':
                $prompt .= ' Опиши материала, размери, инструкции за поддръжка.';
                break;
            case 'food':
                $prompt .= ' Включи съставки, хранителна стойност, срок на годност.';
                break;
        }
        
        return $prompt;
    }, 10, 3);
}
add_action('init', 'my_custom_product_templates');

/**
 * Example 2: Integration with external inventory system
 */
function my_inventory_integration() {
    // Sync new products to external system
    add_action('apc_product_created', function($product_id, $args) {
        $external_id = MyInventoryAPI::create_product(array(
            'name' => $args['name'],
            'category' => $args['category'],
            'price' => $args['price'],
            'wp_product_id' => $product_id
        ));
        
        // Store external ID for future reference
        update_post_meta($product_id, '_external_inventory_id', $external_id);
    }, 10, 2);
    
    // Update external system when product is updated
    add_action('apc_product_updated', function($product_id, $options) {
        $external_id = get_post_meta($product_id, '_external_inventory_id', true);
        if ($external_id) {
            $product = wc_get_product($product_id);
            MyInventoryAPI::update_product($external_id, array(
                'description' => $product->get_description(),
                'updated_date' => current_time('mysql')
            ));
        }
    }, 10, 2);
}
add_action('init', 'my_inventory_integration');

/**
 * Example 3: Custom AI provider integration
 */
function my_custom_ai_provider() {
    // Override OpenAI with custom provider
    add_filter('apc_ai_request_body', function($body, $product_name, $options) {
        // If custom provider is enabled
        if (get_option('my_use_custom_ai') === 'yes') {
            // Modify request for custom provider
            $body['provider'] = 'custom';
            $body['custom_model'] = get_option('my_custom_ai_model');
        }
        return $body;
    }, 10, 3);
    
    // Hook into API request to use custom endpoint
    add_action('apc_before_api_request', function($body, $headers, $product_name, $options) {
        if (isset($body['provider']) && $body['provider'] === 'custom') {
            // Use custom API endpoint
            add_filter('pre_http_request', 'my_custom_ai_request_handler', 10, 3);
        }
    }, 10, 4);
}

function my_custom_ai_request_handler($response, $args, $url) {
    // Handle request to custom AI provider
    $custom_response = MyCustomAI::generate_description($args['body']);
    
    return array(
        'response' => array('code' => 200),
        'body' => wp_json_encode($custom_response)
    );
}

/**
 * Example 4: Quality control and approval workflow
 */
function my_quality_control_workflow() {
    // Set all AI-generated products as pending review
    add_filter('apc_product_data', function($product_data, $args) {
        if ($args['generate_description']) {
            $product_data['post_status'] = 'pending';
            $product_data['meta_input']['_apc_needs_review'] = 'yes';
        }
        return $product_data;
    }, 10, 2);
    
    // Add quality score to descriptions
    add_filter('apc_generated_description', function($description, $product_name, $options) {
        $quality_score = my_calculate_quality_score($description);
        
        if ($quality_score < 0.7) {
            // Flag for manual review
            update_option('apc_low_quality_products', 
                array_merge(get_option('apc_low_quality_products', array()), array($product_name))
            );
        }
        
        return $description;
    }, 10, 3);
}

function my_calculate_quality_score($description) {
    $score = 1.0;
    
    // Deduct points for various issues
    if (strlen($description) < 100) $score -= 0.3;
    if (substr_count($description, '.') < 2) $score -= 0.2;
    if (strpos($description, 'TODO') !== false) $score -= 0.5;
    
    return max(0, $score);
}

/**
 * Example 5: Multi-language support
 */
function my_multilingual_support() {
    add_filter('apc_system_prompt', function($system_prompt) {
        $current_language = get_locale();
        
        switch ($current_language) {
            case 'en_US':
                return 'You are a professional copywriter specializing in e-commerce product descriptions in English.';
            case 'de_DE':
                return 'Du bist ein professioneller Werbetexter, der sich auf deutsche E-Commerce-Produktbeschreibungen spezialisiert hat.';
            case 'bg_BG':
            default:
                return $system_prompt; // Keep Bulgarian default
        }
    });
    
    add_filter('apc_bulgarian_prompt', function($prompt, $product_name, $category, $target_audience) {
        $current_language = get_locale();
        
        if ($current_language === 'en_US') {
            return "Generate a detailed product description for '{$product_name}' in English. Include features, benefits, and target audience.";
        } elseif ($current_language === 'de_DE') {
            return "Erstelle eine detaillierte Produktbeschreibung für '{$product_name}' auf Deutsch. Füge Eigenschaften, Vorteile und Zielgruppe hinzu.";
        }
        
        return $prompt; // Keep Bulgarian default
    }, 10, 4);
}

/**
 * Example 6: Analytics and reporting
 */
function my_ai_analytics() {
    // Track generation performance
    add_action('apc_description_generated', function($description, $product_name, $options) {
        $analytics_data = array(
            'product_name' => $product_name,
            'description_length' => strlen($description),
            'generation_time' => microtime(true) - ($_SERVER['REQUEST_TIME_FLOAT'] ?? 0),
            'category' => $options['category'] ?? '',
            'timestamp' => current_time('mysql')
        );
        
        // Store in custom analytics table
        global $wpdb;
        $wpdb->insert(
            $wpdb->prefix . 'apc_analytics',
            $analytics_data,
            array('%s', '%d', '%f', '%s', '%s')
        );
    }, 10, 3);
    
    // Generate analytics reports
    add_action('wp_ajax_apc_analytics_report', function() {
        global $wpdb;
        
        $report = $wpdb->get_results("
            SELECT 
                DATE(timestamp) as date,
                COUNT(*) as generations,
                AVG(description_length) as avg_length,
                AVG(generation_time) as avg_time
            FROM {$wpdb->prefix}apc_analytics 
            WHERE timestamp >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            GROUP BY DATE(timestamp)
            ORDER BY date DESC
        ");
        
        wp_send_json_success($report);
    });
}

/**
 * Example 7: Custom image providers
 */
function my_custom_image_providers() {
    // Add custom image source
    add_filter('apc_image_search_sources', function($sources) {
        $sources['my_custom_api'] = 'My Custom Image API';
        return $sources;
    });
    
    // Handle custom image search
    add_action('apc_search_my_custom_api_images', function($query, $options) {
        $images = MyCustomImageAPI::search($query);
        
        // Format images to match expected structure
        $formatted_images = array();
        foreach ($images as $image) {
            $formatted_images[] = array(
                'id' => 'custom_' . $image['id'],
                'source' => 'my_custom_api',
                'url' => $image['url'],
                'thumb' => $image['thumbnail'],
                'alt' => $image['title'],
                'width' => $image['width'],
                'height' => $image['height'],
                'quality_score' => $image['quality'] / 10,
            );
        }
        
        return $formatted_images;
    }, 10, 2);
}

// Initialize all examples (comment out what you don't need)
// my_custom_product_templates();
// my_inventory_integration();
// my_custom_ai_provider();
// my_quality_control_workflow();
// my_multilingual_support();
// my_ai_analytics();
// my_custom_image_providers();