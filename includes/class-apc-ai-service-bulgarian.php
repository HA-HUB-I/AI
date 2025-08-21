<?php
/**
 * Bulgarian AI Service Class
 * 
 * @package AI_Product_Creator
 * @since 1.0.2
 */

if (!defined('ABSPATH')) {
    exit;
}

class APC_AI_Service_Bulgarian {
    
    const OPENAI_API_ENDPOINT = 'https://api.openai.com/v1/chat/completions';
    
    /**
     * Generate product description in Bulgarian
     */
    public function generate_description($product_name, $options = array()) {
        apc_log('Започване на генериране на описание на български', array('product_name' => $product_name));
        
        // Apply filter for custom preprocessing
        $product_name = apply_filters('apc_before_description_generation', $product_name, $options);
        
        $api_key = get_option('apc_openai_api_key');
        
        if (empty($api_key)) {
            $error = __('OpenAI API ключът не е конфигуриран.', 'ai-product-creator');
            apc_error_log($error);
            throw new Exception($error);
        }
        
        // Validate and clean product name
        $product_name = sanitize_text_field($product_name);
        if (empty($product_name)) {
            $error = __('Името на продукта е задължително.', 'ai-product-creator');
            apc_error_log($error);
            throw new Exception($error);
        }
        
        // Get Bulgarian template
        $template = get_option('apc_description_template_bg', $this->get_default_bulgarian_template());
        $max_length = get_option('apc_max_description_length', 500);
        $product_category = isset($options['category']) ? $options['category'] : '';
        $target_audience = isset($options['target_audience']) ? $options['target_audience'] : '';
        
        // Build Bulgarian prompt
        $prompt = $this->build_bulgarian_prompt($product_name, $template, $product_category, $target_audience, $max_length);
        
        // Apply filter for custom prompt modification
        $prompt = apply_filters('apc_ai_prompt', $prompt, $product_name, $options);
        
        apc_log('Използван промпт на български', array('prompt' => $prompt));
        
        // Prepare API request with Bulgarian instructions
        $body = array(
            'model' => apply_filters('apc_ai_model', 'gpt-3.5-turbo', $options),
            'messages' => array(
                array(
                    'role' => 'system',
                    'content' => $this->get_bulgarian_system_prompt()
                ),
                array(
                    'role' => 'user',
                    'content' => $prompt
                )
            ),
            'max_tokens' => apply_filters('apc_ai_max_tokens', 400, $options),
            'temperature' => apply_filters('apc_ai_temperature', 0.7, $options),
        );
        
        // Apply filter for custom API body
        $body = apply_filters('apc_ai_request_body', $body, $product_name, $options);
        
        $headers = array(
            'Authorization' => 'Bearer ' . $api_key,
            'Content-Type' => 'application/json',
            'User-Agent' => 'WordPress-AI-Product-Creator-BG/' . APC_PLUGIN_VERSION
        );
        
        // Apply filter for custom headers
        $headers = apply_filters('apc_ai_request_headers', $headers, $options);
        
        apc_log('Правене на API заявка');
        
        // Hook before API request
        do_action('apc_before_api_request', $body, $headers, $product_name, $options);
        
        // Make API request
        $response = wp_remote_post(self::OPENAI_API_ENDPOINT, array(
            'headers' => $headers,
            'body' => wp_json_encode($body),
            'timeout' => apply_filters('apc_api_timeout', 60, $options),
            'sslverify' => true,
            'blocking' => true,
        ));
        
        // Hook after API request
        do_action('apc_after_api_request', $response, $product_name, $options);
        
        // Handle response
        if (is_wp_error($response)) {
            $error = 'API заявката неуспешна: ' . $response->get_error_message();
            apc_error_log($error);
            $this->log_generation($product_name, '', 'openai', false, $error);
            throw new Exception($error);
        }
        
        $response_code = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);
        
        apc_log('API отговор получен', array(
            'code' => $response_code,
            'body_length' => strlen($response_body)
        ));
        
        if ($response_code !== 200) {
            $error_data = json_decode($response_body, true);
            $error_message = 'HTTP ' . $response_code . ': ';
            
            if (isset($error_data['error']['message'])) {
                $error_message .= $error_data['error']['message'];
            } else {
                $error_message .= 'Неизвестна API грешка';
            }
            
            apc_error_log($error_message, array('response_body' => $response_body));
            $this->log_generation($product_name, '', 'openai', false, $error_message);
            throw new Exception($error_message);
        }
        
        $data = json_decode($response_body, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            $error = 'Невалиден JSON отговор: ' . json_last_error_msg();
            apc_error_log($error, array('response_body' => $response_body));
            $this->log_generation($product_name, '', 'openai', false, $error);
            throw new Exception($error);
        }
        
        if (!isset($data['choices'][0]['message']['content'])) {
            $error = 'AI не генерира описание.';
            apc_error_log($error, array('api_response' => $data));
            $this->log_generation($product_name, '', 'openai', false, $error);
            throw new Exception($error);
        }
        
        $description = trim($data['choices'][0]['message']['content']);
        
        // Clean and format description
        $description = $this->clean_bulgarian_description($description);
        
        // Apply filter for custom post-processing
        $description = apply_filters('apc_generated_description', $description, $product_name, $options);
        
        // Log success
        $this->log_generation($product_name, $description, 'openai', true);
        
        // Hook after successful generation
        do_action('apc_description_generated', $description, $product_name, $options);
        
        apc_log('Описанието е генерирано успешно', array(
            'length' => strlen($description),
            'preview' => mb_substr($description, 0, 100, 'UTF-8') . '...'
        ));
        
        return $description;
    }
    
    /**
     * Get default Bulgarian template
     */
    private function get_default_bulgarian_template() {
        return 'Генерирай подробно описание на продукта "{product_name}" на български език. ' .
               'Включи характеристики, предимства и целева аудитория. ' .
               'Описанието трябва да е привлекателно за българските потребители и подходящо за онлайн магазин.';
    }
    
    /**
     * Get Bulgarian system prompt
     */
    private function get_bulgarian_system_prompt() {
        $system_prompt = 'Ти си професионален копирайтър, специализиран в създаването на описания на продукти за български онлайн магазини. ' .
                        'Създавай убедителни, точни и SEO-оптимизирани описания на български език. ' .
                        'Използвай естествен български език, подходящ за електронна търговия. ' .
                        'Фокусирай се върху предимствата за потребителя и качеството на продукта.';
        
        // Allow customization via filter
        return apply_filters('apc_system_prompt', $system_prompt);
    }
    
    /**
     * Build Bulgarian prompt
     */
    private function build_bulgarian_prompt($product_name, $template, $category = '', $target_audience = '', $max_length = 500) {
        // Replace product name placeholder
        $prompt = str_replace('{product_name}', $product_name, $template);
        
        // Add category context if provided
        if (!empty($category)) {
            $prompt .= " Продуктът е от категория: {$category}.";
        }
        
        // Add target audience if provided
        if (!empty($target_audience)) {
            $prompt .= " Целевата аудитория е: {$target_audience}.";
        }
        
        // Add length constraint
        $prompt .= "\n\nМоля, ограничи описанието до {$max_length} символа. ";
        $prompt .= "Описанието трябва да е на чист български език, без грешки, и да звучи естествено и професионално.";
        
        // Apply filter for prompt customization
        return apply_filters('apc_bulgarian_prompt', $prompt, $product_name, $category, $target_audience);
    }
    
    /**
     * Clean Bulgarian description
     */
    private function clean_bulgarian_description($description) {
        // Remove HTML tags
        $description = wp_strip_all_tags($description);
        
        // Fix multiple spaces
        $description = preg_replace('/\s+/', ' ', $description);
        
        // Remove quotes if the whole text is wrapped in them
        $description = trim($description, '"\'');
        
        // Apply length limit
        $max_length = get_option('apc_max_description_length', 500);
        if (mb_strlen($description, 'UTF-8') > $max_length) {
            $description = mb_substr($description, 0, $max_length, 'UTF-8');
            
            // Try to end at a sentence
            $last_period = mb_strrpos($description, '.', 0, 'UTF-8');
            $last_exclamation = mb_strrpos($description, '!', 0, 'UTF-8');
            $last_question = mb_strrpos($description, '?', 0, 'UTF-8');
            
            $last_sentence = max($last_period, $last_exclamation, $last_question);
            
            if ($last_sentence !== false && $last_sentence > ($max_length * 0.8)) {
                $description = mb_substr($description, 0, $last_sentence + 1, 'UTF-8');
            } else {
                $description = rtrim($description, '.,!?;') . '...';
            }
        }
        
        return trim($description);
    }
    
    /**
     * Generate product features in Bulgarian
     */
    public function generate_features($product_name, $category = '', $options = array()) {
        apc_log('Генериране на характеристики на български', array('product_name' => $product_name));
        
        $api_key = get_option('apc_openai_api_key');
        
        if (empty($api_key)) {
            return array();
        }
        
        $prompt = "Създай списък от 5-8 ключови характеристики за продукта '{$product_name}' на български език.";
        if (!empty($category)) {
            $prompt .= " Продуктът е от категория: {$category}.";
        }
        $prompt .= " Върни само характеристиките, всяка на нов ред, без номерация или тирета.";
        
        // Apply filter
        $prompt = apply_filters('apc_features_prompt', $prompt, $product_name, $category, $options);
        
        try {
            $body = array(
                'model' => 'gpt-3.5-turbo',
                'messages' => array(
                    array(
                        'role' => 'user',
                        'content' => $prompt
                    )
                ),
                'max_tokens' => 200,
                'temperature' => 0.6,
            );
            
            $headers = array(
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type' => 'application/json',
            );
            
            $response = wp_remote_post(self::OPENAI_API_ENDPOINT, array(
                'headers' => $headers,
                'body' => wp_json_encode($body),
                'timeout' => 30,
            ));
            
            if (!is_wp_error($response) && wp_remote_retrieve_response_code($response) === 200) {
                $response_body = wp_remote_retrieve_body($response);
                $data = json_decode($response_body, true);
                
                if (isset($data['choices'][0]['message']['content'])) {
                    $features_text = trim($data['choices'][0]['message']['content']);
                    $features = explode("\n", $features_text);
                    $features = array_map('trim', $features);
                    $features = array_filter($features);
                    
                    // Clean up features
                    $features = array_map(function($feature) {
                        return preg_replace('/^[-•*\d+\.\)\s]+/', '', $feature);
                    }, $features);
                    
                    // Apply filter
                    $features = apply_filters('apc_generated_features', $features, $product_name, $category);
                    
                    apc_log('Характеристики генерирани', array('count' => count($features)));
                    
                    return $features;
                }
            }
        } catch (Exception $e) {
            apc_error_log('Грешка при генериране на характеристики', array('error' => $e->getMessage()));
        }
        
        return array();
    }
    
    /**
     * Generate SEO title variations in Bulgarian
     */
    public function generate_seo_titles($product_name, $options = array()) {
        $api_key = get_option('apc_openai_api_key');
        
        if (empty($api_key)) {
            return array($product_name);
        }
        
        $prompt = "Генерирай 3 SEO-оптимизирани заглавия за продукта '{$product_name}' на български език. " .
                 "Заглавията трябва да са привлекателни за онлайн магазин и под 60 символа. " .
                 "Върни само заглавията, всяко на нов ред.";
        
        // Apply filter
        $prompt = apply_filters('apc_seo_titles_prompt', $prompt, $product_name, $options);
        
        try {
            $body = array(
                'model' => 'gpt-3.5-turbo',
                'messages' => array(
                    array(
                        'role' => 'user',
                        'content' => $prompt
                    )
                ),
                'max_tokens' => 150,
                'temperature' => 0.8,
            );
            
            $headers = array(
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type' => 'application/json',
            );
            
            $response = wp_remote_post(self::OPENAI_API_ENDPOINT, array(
                'headers' => $headers,
                'body' => wp_json_encode($body),
                'timeout' => 30,
            ));
            
            if (!is_wp_error($response) && wp_remote_retrieve_response_code($response) === 200) {
                $response_body = wp_remote_retrieve_body($response);
                $data = json_decode($response_body, true);
                
                if (isset($data['choices'][0]['message']['content'])) {
                    $titles_text = trim($data['choices'][0]['message']['content']);
                    $titles = explode("\n", $titles_text);
                    $titles = array_map('trim', $titles);
                    $titles = array_filter($titles);
                    
                    // Clean up titles
                    $titles = array_map(function($title) {
                        return trim($title, '"\'');
                    }, $titles);
                    
                    // Add original as first option
                    array_unshift($titles, $product_name);
                    
                    // Apply filter
                    $titles = apply_filters('apc_generated_seo_titles', $titles, $product_name, $options);
                    
                    return array_slice(array_unique($titles), 0, 4);
                }
            }
        } catch (Exception $e) {
            apc_error_log('Грешка при генериране на SEO заглавия', array('error' => $e->getMessage()));
        }
        
        return array($product_name);
    }
    
    /**
     * Test API connection
     */
    public function test_api_connection() {
        $api_key = get_option('apc_openai_api_key');
        
        if (empty($api_key)) {
            return 'API ключът не е конфигуриран.';
        }
        
        apc_log('Тестване на API връзката');
        
        try {
            $body = array(
                'model' => 'gpt-3.5-turbo',
                'messages' => array(
                    array(
                        'role' => 'user',
                        'content' => 'Тест на връзката. Моля отговори с "Връзката е успешна" на български.'
                    )
                ),
                'max_tokens' => 10,
            );
            
            $headers = array(
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type' => 'application/json',
                'User-Agent' => 'WordPress-AI-Product-Creator-BG/' . APC_PLUGIN_VERSION
            );
            
            $response = wp_remote_post(self::OPENAI_API_ENDPOINT, array(
                'headers' => $headers,
                'body' => wp_json_encode($body),
                'timeout' => 30,
                'sslverify' => true,
            ));
            
            if (is_wp_error($response)) {
                $error = 'Грешка във връзката: ' . $response->get_error_message();
                apc_error_log($error);
                return $error;
            }
            
            $response_code = wp_remote_retrieve_response_code($response);
            
            apc_log('API тест отговор', array('code' => $response_code));
            
            if ($response_code !== 200) {
                $error_body = wp_remote_retrieve_body($response);
                $error_data = json_decode($error_body, true);
                $error_msg = isset($error_data['error']['message']) ? $error_data['error']['message'] : 'HTTP ' . $response_code;
                
                apc_error_log('API тест неуспешен', array('error' => $error_msg));
                return 'API грешка: ' . $error_msg;
            }
            
            apc_log('API тест успешен');
            return true;
            
        } catch (Exception $e) {
            apc_error_log('API тест изключение', array('message' => $e->getMessage()));
            return 'Изключение: ' . $e->getMessage();
        }
    }
    
    /**
     * Log generation activity
     */
    private function log_generation($product_name, $description, $service, $success, $error_message = '') {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'apc_product_generation_log';
        
        // Check if table exists
        $table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$table_name}'") == $table_name;
        
        if (!$table_exists) {
            apc_error_log('Таблицата за логове не съществува', array('table' => $table_name));
            return false;
        }
        
        $log_data = array(
            'product_name' => $product_name,
            'description_generated' => $success ? 1 : 0,
            'ai_service' => $service,
            'status' => $success ? 'completed' : 'failed',
            'error_message' => $error_message,
            'generation_date' => current_time('mysql'),
        );
        
        // Hook before logging
        do_action('apc_before_log_generation', $log_data, $product_name, $success);
        
        $result = $wpdb->insert($table_name, $log_data, array('%s', '%d', '%s', '%s', '%s', '%s'));
        
        if ($result === false) {
            apc_error_log('Неуспешно записване в лога', array('error' => $wpdb->last_error));
            return false;
        }
        
        // Hook after logging
        do_action('apc_after_log_generation', $wpdb->insert_id, $log_data, $success);
        
        apc_log('Лог запис създаден', array('id' => $wpdb->insert_id));
        return $wpdb->insert_id;
    }
}