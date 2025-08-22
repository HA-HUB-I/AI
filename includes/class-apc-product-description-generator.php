<?php

/**
 * AI Product Description Generator
 * 
 * @package AI_Product_Creator
 * @since 1.0.3
 */

if (!defined('ABSPATH')) {
    exit;
}

class APC_Product_Description_Generator
{
    /**
     * AI API endpoints
     */
    const OPENAI_API = 'https://api.openai.com/v1/chat/completions';
    const CLAUDE_API = 'https://api.anthropic.com/v1/messages';

    /**
     * Generate product description based on product name and optional image analysis
     */
    public function generate_description($product_name, $options = array())
    {
        $product_name = sanitize_text_field($product_name);

        if (empty($product_name)) {
            throw new Exception(__('Product name is required for description generation.', 'ai-product-creator'));
        }

        apc_log('Product description generation started', array('product_name' => $product_name));

        // Get AI service preference
        $ai_service = get_option('apc_ai_service', 'openai');
        $description_style = isset($options['style']) ? $options['style'] : get_option('apc_description_style', 'professional');
        $description_length = isset($options['length']) ? $options['length'] : get_option('apc_description_length', 'medium');
        $target_audience = isset($options['target_audience']) ? $options['target_audience'] : get_option('apc_target_audience', 'general');

        // Enhanced prompt with image analysis if available
        $prompt = $this->build_enhanced_prompt($product_name, $options, $description_style, $description_length, $target_audience);

        try {
            switch ($ai_service) {
                case 'openai':
                    $description = $this->generate_with_openai($prompt, $options);
                    break;
                case 'claude':
                    $description = $this->generate_with_claude($prompt, $options);
                    break;
                case 'gemini':
                    $description = $this->generate_with_gemini($prompt, $options);
                    break;
                default:
                    throw new Exception(__('Invalid AI service selected.', 'ai-product-creator'));
            }

            // Post-process the description
            $processed_description = $this->post_process_description($description, $options);

            apc_log('Product description generated successfully', array(
                'length' => strlen($processed_description),
                'service' => $ai_service
            ));

            return $processed_description;

        } catch (Exception $e) {
            apc_error_log('Product description generation failed', array(
                'error' => $e->getMessage(),
                'service' => $ai_service
            ));
            throw $e;
        }
    }

    /**
     * Build enhanced prompt with image analysis and market research
     */
    private function build_enhanced_prompt($product_name, $options, $style, $length, $target_audience)
    {
        // Base product analysis
        $product_analysis = $this->analyze_product_name($product_name);
        
        // Image analysis if images are provided
        $image_insights = '';
        if (isset($options['images']) && !empty($options['images'])) {
            $image_insights = $this->analyze_product_images($options['images']);
        }

        // Market research data
        $market_data = $this->get_market_insights($product_name);

        // Build comprehensive prompt
        $prompt = $this->build_ai_prompt(
            $product_name,
            $product_analysis,
            $image_insights,
            $market_data,
            $style,
            $length,
            $target_audience,
            $options
        );

        return $prompt;
    }

    /**
     * Analyze product name to extract category and features
     */
    private function analyze_product_name($product_name)
    {
        $product_name_lower = strtolower($product_name);
        
        // Product categories
        $categories = array(
            'electronics' => array('phone', 'laptop', 'tablet', 'headphones', 'speaker', 'camera', 'tv', 'smartwatch', 'earbuds'),
            'clothing' => array('shirt', 'pants', 'dress', 'jacket', 'shoes', 'hat', 'socks', 'underwear', 'coat'),
            'home' => array('furniture', 'lamp', 'chair', 'table', 'bed', 'sofa', 'cabinet', 'mirror', 'pillow'),
            'kitchen' => array('pot', 'pan', 'knife', 'blender', 'toaster', 'coffee', 'mug', 'plate', 'bowl'),
            'beauty' => array('cream', 'lotion', 'makeup', 'perfume', 'shampoo', 'soap', 'brush', 'mirror'),
            'sports' => array('ball', 'equipment', 'shoes', 'clothing', 'gear', 'fitness', 'exercise', 'training'),
            'books' => array('book', 'novel', 'guide', 'manual', 'textbook', 'cookbook', 'diary'),
            'toys' => array('toy', 'game', 'puzzle', 'doll', 'action', 'educational', 'building'),
            'automotive' => array('car', 'auto', 'vehicle', 'tire', 'parts', 'accessories', 'motor'),
            'health' => array('vitamin', 'supplement', 'medicine', 'therapy', 'wellness', 'fitness')
        );

        $detected_category = 'general';
        foreach ($categories as $category => $keywords) {
            foreach ($keywords as $keyword) {
                if (strpos($product_name_lower, $keyword) !== false) {
                    $detected_category = $category;
                    break 2;
                }
            }
        }

        // Extract features/attributes
        $features = array();
        $feature_keywords = array(
            'wireless', 'bluetooth', 'smart', 'portable', 'rechargeable', 'waterproof',
            'premium', 'professional', 'ergonomic', 'lightweight', 'durable', 'eco-friendly',
            'organic', 'natural', 'handmade', 'vintage', 'modern', 'classic', 'luxury'
        );

        foreach ($feature_keywords as $feature) {
            if (strpos($product_name_lower, $feature) !== false) {
                $features[] = $feature;
            }
        }

        // Extract size/color indicators
        $sizes = array('small', 'medium', 'large', 'xl', 'mini', 'compact', 'full-size');
        $colors = array('black', 'white', 'red', 'blue', 'green', 'yellow', 'pink', 'purple', 'gray', 'silver', 'gold');

        $extracted_size = '';
        $extracted_color = '';

        foreach ($sizes as $size) {
            if (strpos($product_name_lower, $size) !== false) {
                $extracted_size = $size;
                break;
            }
        }

        foreach ($colors as $color) {
            if (strpos($product_name_lower, $color) !== false) {
                $extracted_color = $color;
                break;
            }
        }

        return array(
            'category' => $detected_category,
            'features' => $features,
            'size' => $extracted_size,
            'color' => $extracted_color,
            'raw_name' => $product_name
        );
    }

    /**
     * Analyze product images to extract visual insights
     */
    private function analyze_product_images($images)
    {
        if (empty($images)) {
            return '';
        }

        $insights = array();
        $image_count = min(3, count($images)); // Analyze up to 3 images

        for ($i = 0; $i < $image_count; $i++) {
            $image = $images[$i];
            
            // Basic image analysis
            $image_analysis = array();
            
            // Aspect ratio analysis
            if (isset($image['width']) && isset($image['height']) && $image['height'] > 0) {
                $ratio = $image['width'] / $image['height'];
                if ($ratio > 1.5) {
                    $image_analysis[] = 'landscape orientation suggesting usage context';
                } elseif ($ratio < 0.7) {
                    $image_analysis[] = 'portrait orientation highlighting product details';
                } else {
                    $image_analysis[] = 'square format emphasizing product focus';
                }
            }

            // Source quality indication
            switch ($image['source']) {
                case 'unsplash':
                case 'pexels':
                    $image_analysis[] = 'professional photography quality';
                    break;
                case 'google':
                    $image_analysis[] = 'real-world usage context';
                    break;
            }

            // Alt text analysis for context
            if (!empty($image['alt'])) {
                $alt_words = explode(' ', strtolower($image['alt']));
                $context_words = array_intersect($alt_words, array(
                    'lifestyle', 'professional', 'modern', 'vintage', 'elegant', 'casual',
                    'indoor', 'outdoor', 'studio', 'natural', 'clean', 'minimalist'
                ));
                
                if (!empty($context_words)) {
                    $image_analysis[] = 'suggests ' . implode(', ', $context_words) . ' aesthetic';
                }
            }

            if (!empty($image_analysis)) {
                $insights[] = 'Image ' . ($i + 1) . ': ' . implode(', ', $image_analysis);
            }
        }

        return !empty($insights) ? "Visual Analysis:\n" . implode("\n", $insights) . "\n" : '';
    }

    /**
     * Get market insights for the product category
     */
    private function get_market_insights($product_name)
    {
        // This could be enhanced with real market data APIs
        // For now, we'll use basic category-based insights
        
        $product_analysis = $this->analyze_product_name($product_name);
        $category = $product_analysis['category'];

        $market_insights = array(
            'electronics' => 'Fast-moving tech market with emphasis on innovation, connectivity, and user experience',
            'clothing' => 'Fashion-conscious market valuing style, comfort, and quality materials',
            'home' => 'Home improvement market focused on functionality, aesthetics, and value',
            'kitchen' => 'Culinary market emphasizing convenience, quality, and cooking experience',
            'beauty' => 'Personal care market prioritizing natural ingredients, effectiveness, and self-care',
            'sports' => 'Fitness market valuing performance, durability, and health benefits',
            'books' => 'Educational and entertainment market focusing on knowledge and engagement',
            'toys' => 'Children\'s market emphasizing safety, education, and fun',
            'automotive' => 'Vehicle market prioritizing safety, performance, and reliability',
            'health' => 'Wellness market focusing on natural solutions and health benefits',
            'general' => 'Consumer market valuing quality, value, and customer satisfaction'
        );

        return isset($market_insights[$category]) ? $market_insights[$category] : $market_insights['general'];
    }

    /**
     * Build comprehensive AI prompt
     */
    private function build_ai_prompt($product_name, $product_analysis, $image_insights, $market_data, $style, $length, $target_audience, $options)
    {
        $length_guidelines = array(
            'short' => '50-100 words, concise and punchy',
            'medium' => '150-250 words, comprehensive yet readable',
            'long' => '300-500 words, detailed and thorough'
        );

        $style_guidelines = array(
            'professional' => 'formal, authoritative tone with technical accuracy',
            'casual' => 'friendly, conversational tone that\'s easy to understand',
            'persuasive' => 'compelling, sales-oriented with strong call-to-action elements',
            'minimalist' => 'clean, simple language focusing on key benefits',
            'luxury' => 'sophisticated, premium language emphasizing exclusivity'
        );

        $audience_guidelines = array(
            'general' => 'broad consumer appeal with universal benefits',
            'professionals' => 'business-focused with productivity and efficiency emphasis',
            'enthusiasts' => 'detailed features for knowledgeable consumers',
            'beginners' => 'simple explanations with educational value',
            'families' => 'safety, value, and family-friendly benefits'
        );

        $prompt = "Create a product description for: {$product_name}\n\n";

        $prompt .= "PRODUCT ANALYSIS:\n";
        $prompt .= "Category: {$product_analysis['category']}\n";
        if (!empty($product_analysis['features'])) {
            $prompt .= "Key Features: " . implode(', ', $product_analysis['features']) . "\n";
        }
        if (!empty($product_analysis['color'])) {
            $prompt .= "Color: {$product_analysis['color']}\n";
        }
        if (!empty($product_analysis['size'])) {
            $prompt .= "Size: {$product_analysis['size']}\n";
        }

        if (!empty($image_insights)) {
            $prompt .= "\n{$image_insights}";
        }

        $prompt .= "\nMARKET CONTEXT:\n{$market_data}\n";

        $prompt .= "\nWRITING REQUIREMENTS:\n";
        $prompt .= "Length: " . $length_guidelines[$length] . "\n";
        $prompt .= "Style: " . $style_guidelines[$style] . "\n";
        $prompt .= "Target Audience: " . $audience_guidelines[$target_audience] . "\n";

        // Add specific requirements from options
        if (isset($options['include_benefits']) && $options['include_benefits']) {
            $prompt .= "Include key benefits and value propositions\n";
        }

        if (isset($options['include_features']) && $options['include_features']) {
            $prompt .= "Highlight main features and specifications\n";
        }

        if (isset($options['include_uses']) && $options['include_uses']) {
            $prompt .= "Describe primary use cases and applications\n";
        }

        if (isset($options['seo_keywords']) && !empty($options['seo_keywords'])) {
            $prompt .= "Naturally incorporate these keywords: " . implode(', ', $options['seo_keywords']) . "\n";
        }

        $prompt .= "\nFORMAT REQUIREMENTS:\n";
        $prompt .= "- Write in engaging, scannable paragraphs\n";
        $prompt .= "- Use active voice and compelling language\n";
        $prompt .= "- Focus on customer benefits over features\n";
        $prompt .= "- Include emotional appeal appropriate to the product\n";
        $prompt .= "- End with a subtle call-to-action if appropriate\n";
        $prompt .= "- Ensure accuracy and avoid exaggerated claims\n";

        return $prompt;
    }

    /**
     * Generate description using OpenAI
     */
    private function generate_with_openai($prompt, $options = array())
    {
        $api_key = $this->get_openai_api_key();
        
        if (empty($api_key)) {
            throw new Exception(__('OpenAI API key not configured.', 'ai-product-creator'));
        }

        $model = get_option('apc_openai_model', 'gpt-4');
        $temperature = get_option('apc_openai_temperature', 0.7);
        $max_tokens = get_option('apc_openai_max_tokens', 600);

        $data = array(
            'model' => $model,
            'messages' => array(
                array(
                    'role' => 'system',
                    'content' => 'You are an expert product copywriter who creates compelling, accurate, and SEO-friendly product descriptions. Focus on benefits over features and write for the target audience.'
                ),
                array(
                    'role' => 'user',
                    'content' => $prompt
                )
            ),
            'temperature' => floatval($temperature),
            'max_tokens' => intval($max_tokens),
            'top_p' => 1.0,
            'frequency_penalty' => 0.1,
            'presence_penalty' => 0.1
        );

        $response = wp_remote_post(self::OPENAI_API, array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type' => 'application/json',
            ),
            'body' => wp_json_encode($data),
            'timeout' => 60,
        ));

        if (is_wp_error($response)) {
            throw new Exception('OpenAI API error: ' . $response->get_error_message());
        }

        $response_code = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);

        if ($response_code !== 200) {
            $error_data = json_decode($response_body, true);
            $error_message = isset($error_data['error']['message']) ? $error_data['error']['message'] : 'Unknown error';
            throw new Exception('OpenAI API returned status ' . $response_code . ': ' . $error_message);
        }

        $data = json_decode($response_body, true);

        if (!isset($data['choices'][0]['message']['content'])) {
            throw new Exception('Invalid response from OpenAI API');
        }

        return trim($data['choices'][0]['message']['content']);
    }

    /**
     * Generate description using Claude (Anthropic)
     */
    private function generate_with_claude($prompt, $options = array())
    {
        $api_key = $this->get_claude_api_key();
        
        if (empty($api_key)) {
            throw new Exception(__('Claude API key not configured.', 'ai-product-creator'));
        }

        $model = get_option('apc_claude_model', 'claude-3-sonnet-20240229');
        $max_tokens = get_option('apc_claude_max_tokens', 600);

        $data = array(
            'model' => $model,
            'max_tokens' => intval($max_tokens),
            'messages' => array(
                array(
                    'role' => 'user',
                    'content' => $prompt
                )
            ),
            'system' => 'You are an expert product copywriter who creates compelling, accurate, and SEO-friendly product descriptions. Focus on benefits over features and write for the target audience.'
        );

        $response = wp_remote_post(self::CLAUDE_API, array(
            'headers' => array(
                'x-api-key' => $api_key,
                'Content-Type' => 'application/json',
                'anthropic-version' => '2023-06-01'
            ),
            'body' => wp_json_encode($data),
            'timeout' => 60,
        ));

        if (is_wp_error($response)) {
            throw new Exception('Claude API error: ' . $response->get_error_message());
        }

        $response_code = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);

        if ($response_code !== 200) {
            $error_data = json_decode($response_body, true);
            $error_message = isset($error_data['error']['message']) ? $error_data['error']['message'] : 'Unknown error';
            throw new Exception('Claude API returned status ' . $response_code . ': ' . $error_message);
        }

        $data = json_decode($response_body, true);

        if (!isset($data['content'][0]['text'])) {
            throw new Exception('Invalid response from Claude API');
        }

        return trim($data['content'][0]['text']);
    }

    /**
     * Generate description using Google Gemini
     */
    private function generate_with_gemini($prompt, $options = array())
    {
        $api_key = $this->get_gemini_api_key();
        
        if (empty($api_key)) {
            throw new Exception(__('Gemini API key not configured.', 'ai-product-creator'));
        }

        $model = get_option('apc_gemini_model', 'gemini-pro');
        
        $data = array(
            'contents' => array(
                array(
                    'parts' => array(
                        array('text' => $prompt)
                    )
                )
            ),
            'generationConfig' => array(
                'temperature' => 0.7,
                'topK' => 40,
                'topP' => 0.95,
                'maxOutputTokens' => 600,
                'stopSequences' => array()
            ),
            'safetySettings' => array(
                array(
                    'category' => 'HARM_CATEGORY_HARASSMENT',
                    'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'
                ),
                array(
                    'category' => 'HARM_CATEGORY_HATE_SPEECH',
                    'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'
                ),
                array(
                    'category' => 'HARM_CATEGORY_SEXUALLY_EXPLICIT',
                    'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'
                ),
                array(
                    'category' => 'HARM_CATEGORY_DANGEROUS_CONTENT',
                    'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'
                )
            )
        );

        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$api_key}";

        $response = wp_remote_post($url, array(
            'headers' => array(
                'Content-Type' => 'application/json',
            ),
            'body' => wp_json_encode($data),
            'timeout' => 60,
        ));

        if (is_wp_error($response)) {
            throw new Exception('Gemini API error: ' . $response->get_error_message());
        }

        $response_code = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);

        if ($response_code !== 200) {
            $error_data = json_decode($response_body, true);
            $error_message = isset($error_data['error']['message']) ? $error_data['error']['message'] : 'Unknown error';
            throw new Exception('Gemini API returned status ' . $response_code . ': ' . $error_message);
        }

        $data = json_decode($response_body, true);

        if (!isset($data['candidates'][0]['content']['parts'][0]['text'])) {
            throw new Exception('Invalid response from Gemini API');
        }

        return trim($data['candidates'][0]['content']['parts'][0]['text']);
    }

    /**
     * Post-process the generated description
     */
    private function post_process_description($description, $options = array())
    {
        // Remove any potential markdown formatting
        $description = preg_replace('/\*\*(.*?)\*\*/', '$1', $description);
        $description = preg_replace('/\*(.*?)\*/', '$1', $description);
        
        // Clean up extra whitespace
        $description = preg_replace('/\s+/', ' ', $description);
        $description = trim($description);

        // Ensure proper sentence structure
        $description = preg_replace('/([.!?])\s*([a-z])/', '$1 ' . strtoupper('$2'), $description);

        // Add HTML formatting if requested
        if (isset($options['html_format']) && $options['html_format']) {
            $description = $this->format_as_html($description);
        }

        // Apply any custom filters
        $description = apply_filters('apc_product_description_generated', $description, $options);

        return $description;
    }

    /**
     * Format description as HTML
     */
    private function format_as_html($description)
    {
        // Split into paragraphs
        $paragraphs = explode("\n\n", $description);
        $html = '';

        foreach ($paragraphs as $paragraph) {
            $paragraph = trim($paragraph);
            if (!empty($paragraph)) {
                $html .= '<p>' . esc_html($paragraph) . '</p>' . "\n";
            }
        }

        return $html;
    }

    /**
     * Generate multiple description variations
     */
    public function generate_variations($product_name, $count = 3, $options = array())
    {
        $variations = array();
        
        $styles = array('professional', 'casual', 'persuasive');
        $lengths = array('short', 'medium', 'long');
        
        for ($i = 0; $i < $count; $i++) {
            $variation_options = $options;
            $variation_options['style'] = $styles[$i % count($styles)];
            $variation_options['length'] = $lengths[$i % count($lengths)];
            
            try {
                $description = $this->generate_description($product_name, $variation_options);
                $variations[] = array(
                    'style' => $variation_options['style'],
                    'length' => $variation_options['length'],
                    'description' => $description,
                    'word_count' => str_word_count($description)
                );
            } catch (Exception $e) {
                apc_error_log('Failed to generate variation', array(
                    'variation' => $i,
                    'error' => $e->getMessage()
                ));
            }
        }

        return $variations;
    }

    /**
     * Get API keys
     */
    private function get_openai_api_key()
    {
        if (defined('APC_OPENAI_API_KEY')) {
            return APC_OPENAI_API_KEY;
        }
        return get_option('apc_openai_api_key', '');
    }

    private function get_claude_api_key()
    {
        if (defined('APC_CLAUDE_API_KEY')) {
            return APC_CLAUDE_API_KEY;
        }
        return get_option('apc_claude_api_key', '');
    }

    private function get_gemini_api_key()
    {
        if (defined('APC_GEMINI_API_KEY')) {
            return APC_GEMINI_API_KEY;
        }
        return get_option('apc_gemini_api_key', '');
    }

    /**
     * Analyze description quality
     */
    public function analyze_description_quality($description)
    {
        $analysis = array(
            'word_count' => str_word_count($description),
            'character_count' => strlen($description),
            'sentence_count' => substr_count($description, '.') + substr_count($description, '!') + substr_count($description, '?'),
            'readability_score' => $this->calculate_readability_score($description),
            'keyword_density' => array(),
            'sentiment_score' => $this->analyze_sentiment($description),
            'structure_score' => $this->analyze_structure($description)
        );

        // Calculate overall quality score
        $quality_factors = array(
            'readability' => $analysis['readability_score'] / 100,
            'length' => min(1.0, $analysis['word_count'] / 200), // Optimal around 200 words
            'sentiment' => $analysis['sentiment_score'],
            'structure' => $analysis['structure_score']
        );

        $analysis['overall_score'] = array_sum($quality_factors) / count($quality_factors);

        return $analysis;
    }

    /**
     * Calculate readability score (simplified Flesch Reading Ease)
     */
    private function calculate_readability_score($text)
    {
        $sentences = substr_count($text, '.') + substr_count($text, '!') + substr_count($text, '?');
        $words = str_word_count($text);
        $syllables = $this->count_syllables($text);

        if ($sentences == 0 || $words == 0) {
            return 0;
        }

        $avg_sentence_length = $words / $sentences;
        $avg_syllables_per_word = $syllables / $words;

        $score = 206.835 - (1.015 * $avg_sentence_length) - (84.6 * $avg_syllables_per_word);

        return max(0, min(100, $score));
    }

    /**
     * Count syllables in text (simplified)
     */
    private function count_syllables($text)
    {
        $words = str_word_count(strtolower($text), 1);
        $syllable_count = 0;

        foreach ($words as $word) {
            $syllable_count += max(1, preg_match_all('/[aeiouy]+/', $word));
        }

        return $syllable_count;
    }

    /**
     * Analyze sentiment (simplified)
     */
    private function analyze_sentiment($text)
    {
        $positive_words = array('amazing', 'excellent', 'great', 'perfect', 'outstanding', 'superior', 'premium', 'quality', 'best', 'innovative');
        $negative_words = array('bad', 'poor', 'terrible', 'awful', 'cheap', 'inferior', 'problematic', 'difficult');

        $text_lower = strtolower($text);
        $positive_count = 0;
        $negative_count = 0;

        foreach ($positive_words as $word) {
            $positive_count += substr_count($text_lower, $word);
        }

        foreach ($negative_words as $word) {
            $negative_count += substr_count($text_lower, $word);
        }

        $total_words = str_word_count($text);
        if ($total_words == 0) return 0.5;

        $sentiment = 0.5 + (($positive_count - $negative_count) / $total_words);
        return max(0, min(1, $sentiment));
    }

    /**
     * Analyze structure quality
     */
    private function analyze_structure($text)
    {
        $score = 0.5; // Base score

        // Check for good paragraph structure
        $paragraphs = explode("\n\n", trim($text));
        if (count($paragraphs) > 1) {
            $score += 0.2;
        }

        // Check for varied sentence length
        $sentences = preg_split('/[.!?]+/', $text);
        $sentence_lengths = array();
        foreach ($sentences as $sentence) {
            $length = str_word_count(trim($sentence));
            if ($length > 0) {
                $sentence_lengths[] = $length;
            }
        }

        if (count($sentence_lengths) > 1) {
            $variance = $this->calculate_variance($sentence_lengths);
            if ($variance > 10) { // Good sentence variety
                $score += 0.2;
            }
        }

        // Check for call-to-action or conclusion
        $cta_indicators = array('discover', 'experience', 'get', 'buy', 'order', 'try', 'choose', 'perfect for');
        $text_lower = strtolower($text);
        foreach ($cta_indicators as $indicator) {
            if (strpos($text_lower, $indicator) !== false) {
                $score += 0.1;
                break;
            }
        }

        return min(1.0, $score);
    }

    /**
     * Calculate variance for sentence length analysis
     */
    private function calculate_variance($numbers)
    {
        $mean = array_sum($numbers) / count($numbers);
        $variance = 0;

        foreach ($numbers as $number) {
            $variance += pow($number - $mean, 2);
        }

        return $variance / count($numbers);
    }
}