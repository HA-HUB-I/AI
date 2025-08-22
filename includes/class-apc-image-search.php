<?php

/**
 * Image Search Service for finding product images (Fixed)
 * 
 * @package AI_Product_Creator
 * @since 1.0.2
 */

if (!defined('ABSPATH')) {
    exit;
}

class APC_Image_Search
{

    /**
     * API endpoints for different services
     */
    const UNSPLASH_API = 'https://api.unsplash.com/search/photos';
    const PIXABAY_API = 'https://pixabay.com/api/';
    const PEXELS_API = 'https://api.pexels.com/v1/search';

    /**
     * Search for images across multiple platforms
     */
public function search_images($product_name, $options = array())
{
    $product_name = sanitize_text_field($product_name);

    if (empty($product_name)) {
        throw new Exception(__('Product name is required for image search.', 'ai-product-creator'));
    }

    apc_log('Enhanced image search started', array('product_name' => $product_name));

    // Get enabled sources from ENHANCED settings (not old settings)
    $enabled_sources = get_option('apc_enhanced_image_sources', array());
    
    // Fallback to old settings if enhanced not set
    if (empty($enabled_sources)) {
        $enabled_sources = get_option('apc_image_sources', array('unsplash'));
        apc_log('Using fallback image sources', array('sources' => $enabled_sources));
    } else {
        apc_log('Using enhanced image sources', array('sources' => $enabled_sources));
    }

    // Ensure we have at least one source
    if (empty($enabled_sources)) {
        $enabled_sources = array('unsplash');
        apc_log('No sources configured, defaulting to Unsplash');
    }

    $all_images = array();
    $per_page = get_option('apc_images_per_source', 6);

    // Enhanced search query
    $enhanced_query = $this->enhance_search_query($product_name);
    apc_log('Enhanced query', array('original' => $product_name, 'enhanced' => $enhanced_query));

    // Search across enabled sources
    foreach ($enabled_sources as $source) {
        try {
            apc_log('Searching source', array('source' => $source, 'query' => $enhanced_query));
            
            switch ($source) {
                case 'unsplash':
                    $images = $this->search_unsplash($enhanced_query, array('per_page' => $per_page));
                    break;
                case 'google':
                    $images = $this->search_google_images($enhanced_query, array('per_page' => $per_page));
                    break;
                case 'bing':
                    $images = $this->search_bing_images($enhanced_query, array('per_page' => $per_page));
                    break;
                case 'pixabay':
                    $images = $this->search_pixabay($enhanced_query, array('per_page' => $per_page));
                    break;
                case 'pexels':
                    $images = $this->search_pexels($enhanced_query, array('per_page' => $per_page));
                    break;
                default:
                    apc_log('Unknown image source', array('source' => $source));
                    continue 2;
            }

            if (!empty($images)) {
                $all_images = array_merge($all_images, $images);
                apc_log('Images found from source', array('source' => $source, 'count' => count($images)));
            } else {
                apc_log('No images from source', array('source' => $source));
            }
        } catch (Exception $e) {
            apc_error_log('Image Search Error (' . $source . ')', array(
                'error' => $e->getMessage(),
                'query' => $enhanced_query
            ));
        }
    }

    // Enhanced filtering and ranking
    $all_images = $this->filter_and_rank_images($all_images, $product_name);

    apc_log('Total images found', array('total' => count($all_images)));
    
    return array_slice($all_images, 0, 18); // Return max 18 images
}

/**
 * Enhanced search query for better product matching
 */
private function enhance_search_query($product_name)
{
    // Remove common stop words and enhance with product-related terms
    $stop_words = array('the', 'a', 'an', 'and', 'or', 'but', 'in', 'on', 'at', 'to', 'for', 'of', 'with', 'by');
    $words = explode(' ', strtolower($product_name));
    $filtered_words = array_diff($words, $stop_words);
    
    $enhanced_query = implode(' ', $filtered_words);
    
    // Add product context if not already present
    if (!preg_match('/\b(product|item|commercial)\b/i', $enhanced_query)) {
        $enhanced_query .= ' product';
    }
    
    return $enhanced_query;
}

/**
 * Search Google Images using Custom Search API (FIXED)
 */
private function search_google_images($query, $options = array())
{
    $api_key = $this->get_google_api_key();
    $search_engine_id = $this->get_google_search_engine_id();

    if (empty($api_key)) {
        apc_error_log('Google API key not configured');
        throw new Exception('Google API key not configured. Please add it in Image Search settings.');
    }
    
    if (empty($search_engine_id)) {
        apc_error_log('Google Search Engine ID not configured');
        throw new Exception('Google Search Engine ID not configured. Please add it in Image Search settings.');
    }

    apc_log('Using Google Custom Search', array(
        'api_key_length' => strlen($api_key),
        'search_engine_id' => $search_engine_id,
        'query' => $query
    ));

    $per_page = isset($options['per_page']) ? min(intval($options['per_page']), 10) : 8;
    
    // Enhanced parameters for better quality and no watermarks
    $params = array(
        'key' => $api_key,
        'cx' => $search_engine_id,
        'q' => urlencode($query . ' -watermark -logo -text'),
        'searchType' => 'image',
        'num' => $per_page,
        'imgSize' => 'large',
        'imgType' => 'photo',
        'safe' => 'high',
        'rights' => 'cc_publicdomain,cc_attribute,cc_sharealike',
        'fileType' => 'jpg,png,webp',
        'imgColorType' => 'color'
    );

    $url = add_query_arg($params, 'https://www.googleapis.com/customsearch/v1');

    apc_log('Making Google Custom Search API request', array('url' => $url));

    $response = wp_remote_get($url, array(
        'timeout' => 20,
        'user-agent' => 'WordPress-AI-Product-Creator/' . APC_PLUGIN_VERSION
    ));

    if (is_wp_error($response)) {
        $error = 'Google Images API error: ' . $response->get_error_message();
        apc_error_log($error);
        throw new Exception($error);
    }

    $response_code = wp_remote_retrieve_response_code($response);
    $response_body = wp_remote_retrieve_body($response);

    apc_log('Google API response', array(
        'code' => $response_code,
        'body_length' => strlen($response_body)
    ));

    if ($response_code !== 200) {
        $error = 'Google Images API returned status: ' . $response_code;
        if ($response_code === 403) {
            $error .= ' (Quota exceeded or invalid API key)';
        } elseif ($response_code === 400) {
            $error .= ' (Bad request - check Search Engine ID)';
        }
        $error .= ' Response: ' . substr($response_body, 0, 200);
        apc_error_log($error);
        throw new Exception($error);
    }

    $data = json_decode($response_body, true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        $error = 'Invalid JSON response from Google: ' . json_last_error_msg();
        apc_error_log($error);
        throw new Exception($error);
    }

    if (!isset($data['items'])) {
        apc_log('No items in Google response', array('response_keys' => array_keys($data)));
        
        // Check for error in response
        if (isset($data['error'])) {
            $error = 'Google API Error: ' . $data['error']['message'];
            apc_error_log($error);
            throw new Exception($error);
        }
        
        return array();
    }

    $images = array();
    foreach ($data['items'] as $item) {
        // Skip images that might have watermarks
        if ($this->likely_has_watermark($item)) {
            continue;
        }

        $images[] = array(
            'id' => 'google_' . md5($item['link']),
            'source' => 'google',
            'url' => $item['link'],
            'thumb' => isset($item['image']['thumbnailLink']) ? $item['image']['thumbnailLink'] : $item['link'],
            'small' => $item['link'],
            'full' => $item['link'],
            'alt' => $item['title'],
            'width' => isset($item['image']['width']) ? intval($item['image']['width']) : 0,
            'height' => isset($item['image']['height']) ? intval($item['image']['height']) : 0,
            'context_url' => isset($item['image']['contextLink']) ? $item['image']['contextLink'] : '',
            'license' => $this->determine_license($item),
            'quality_score' => $this->calculate_quality_score($item, $query),
        );
    }

    apc_log('Google Images processed', array('count' => count($images)));
    return $images;
}

/**
 * Get Google Custom Search API key
 */
private function get_google_api_key()
{
    // Check enhanced settings first
    $api_key = get_option('apc_google_api_key');
    if (!empty($api_key)) {
        return $api_key;
    }
    
    // Check constants
    if (defined('APC_GOOGLE_API_KEY')) {
        return APC_GOOGLE_API_KEY;
    }

    return '';
}

/**
 * Get Google Custom Search Engine ID
 */
private function get_google_search_engine_id()
{
    // Check enhanced settings first
    $search_engine_id = get_option('apc_google_search_engine_id');
    if (!empty($search_engine_id)) {
        return $search_engine_id;
    }
    
    // Check constants
    if (defined('APC_GOOGLE_SEARCH_ENGINE_ID')) {
        return APC_GOOGLE_SEARCH_ENGINE_ID;
    }

    return '';
}

/**
 * Check if image likely has watermark
 */
private function likely_has_watermark($item)
{
    $watermark_indicators = array(
        'watermark', 'logo', 'shutterstock', 'getty', 'alamy', 
        'dreamstime', 'istockphoto', '123rf', 'depositphotos',
        'copyright', '©', 'stock photo', 'preview'
    );

    $text_to_check = '';
    if (isset($item['title'])) {
        $text_to_check .= ' ' . strtolower($item['title']);
    }
    if (isset($item['snippet'])) {
        $text_to_check .= ' ' . strtolower($item['snippet']);
    }

    foreach ($watermark_indicators as $indicator) {
        if (strpos($text_to_check, $indicator) !== false) {
            return true;
        }
    }

    return false;
}

/**
 * Determine license type for Google Images
 */
private function determine_license($item)
{
    return 'Rights May Apply - Check Source';
}
    /**
     * Search Unsplash for images (FIXED)
     */
    private function search_unsplash($query, $options = array())
    {
        // Check for API key in different places (FIXED)
        $access_key = $this->get_unsplash_api_key();

        if (empty($access_key)) {
            apc_error_log('Unsplash API key not found');
            return array();
        }

        apc_log('Using Unsplash API key', array('key_length' => strlen($access_key), 'key_prefix' => substr($access_key, 0, 10) . '...'));

        $per_page = isset($options['per_page']) ? intval($options['per_page']) : 6;

        // Fix orientation parameter - Unsplash accepts: "landscape", "portrait", "squarish" or omit for all
        $orientation = isset($options['orientation']) ? $options['orientation'] : null;

        // Valid orientations for Unsplash API
        $valid_orientations = array('landscape', 'portrait', 'squarish');
        if (!in_array($orientation, $valid_orientations)) {
            $orientation = null; // Don't include orientation parameter for "all"
        }

        $params = array(
            'query' => urlencode($query),
            'per_page' => $per_page,
            'content_filter' => 'high',
        );

        // Only add orientation if it's valid
        if ($orientation) {
            $params['orientation'] = $orientation;
        }

        $url = add_query_arg($params, self::UNSPLASH_API);

        $headers = array(
            'Authorization' => 'Client-ID ' . $access_key,
            'User-Agent' => 'WordPress-AI-Product-Creator/' . APC_PLUGIN_VERSION
        );

        apc_log('Making Unsplash API request', array('url' => $url, 'headers' => array_keys($headers)));

        $response = wp_remote_get($url, array(
            'headers' => $headers,
            'timeout' => 15,
        ));

        if (is_wp_error($response)) {
            $error = 'Unsplash API error: ' . $response->get_error_message();
            apc_error_log($error);
            throw new Exception($error);
        }

        $response_code = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);

        apc_log('Unsplash API response', array(
            'code' => $response_code,
            'body_length' => strlen($response_body),
            'body_preview' => substr($response_body, 0, 200)
        ));

        if ($response_code !== 200) {
            $error = 'Unsplash API returned status: ' . $response_code;
            if ($response_code === 401) {
                $error .= ' (Unauthorized - check API key)';
            }
            $error .= ' Response: ' . $response_body;
            apc_error_log($error);
            throw new Exception($error);
        }

        $data = json_decode($response_body, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            $error = 'Invalid JSON response from Unsplash: ' . json_last_error_msg();
            apc_error_log($error);
            throw new Exception($error);
        }

        if (!isset($data['results'])) {
            apc_log('No results field in Unsplash response', array('data_keys' => array_keys($data)));
            return array();
        }

        $images = array();
        foreach ($data['results'] as $result) {
            $images[] = array(
                'id' => 'unsplash_' . $result['id'],
                'source' => 'unsplash',
                'url' => $result['urls']['regular'],
                'thumb' => $result['urls']['thumb'],
                'small' => $result['urls']['small'],
                'full' => $result['urls']['full'],
                'alt' => $result['alt_description'] ?: $query,
                'width' => $result['width'],
                'height' => $result['height'],
                'photographer' => $result['user']['name'],
                'photographer_url' => $result['user']['links']['html'],
                'download_url' => $result['links']['download'],
                'license' => 'Unsplash License',
                'quality_score' => $this->calculate_quality_score($result, $query),
            );
        }

        apc_log('Unsplash images processed', array('count' => count($images)));
        return $images;
    }

    /**
     * Get Unsplash API key from multiple sources (FIXED)
     */
    private function get_unsplash_api_key()
    {
        // First check environment constant
        if (defined('APC_UNSPLASH_ACCESS_KEY')) {
            apc_log('Using Unsplash API key from constant');
            return APC_UNSPLASH_ACCESS_KEY;
        }

        // Then check wp-config constant
        if (defined('UNSPLASH_ACCESS_KEY')) {
            apc_log('Using Unsplash API key from UNSPLASH_ACCESS_KEY constant');
            return UNSPLASH_ACCESS_KEY;
        }

        // Then check option
        $api_key = get_option('apc_unsplash_access_key');
        if (!empty($api_key)) {
            apc_log('Using Unsplash API key from option');
            return $api_key;
        }

        apc_error_log('No Unsplash API key found in any location');
        return '';
    }

    /**
     * Search Pixabay for images
     */
    private function search_pixabay($query, $options = array())
    {
        $api_key = $this->get_pixabay_api_key();

        if (empty($api_key)) {
            apc_log('Pixabay API key not configured, skipping');
            return array(); // Pixabay requires API key
        }

        $per_page = isset($options['per_page']) ? intval($options['per_page']) : 6;

        $url = add_query_arg(array(
            'key' => $api_key,
            'q' => urlencode($query),
            'image_type' => 'photo',
            'orientation' => 'all',
            'min_width' => 640,
            'min_height' => 480,
            'per_page' => $per_page,
            'safesearch' => 'true',
        ), self::PIXABAY_API);

        $response = wp_remote_get($url, array(
            'timeout' => 15,
        ));

        if (is_wp_error($response)) {
            throw new Exception('Pixabay API error: ' . $response->get_error_message());
        }

        $response_code = wp_remote_retrieve_response_code($response);
        if ($response_code !== 200) {
            throw new Exception('Pixabay API returned status: ' . $response_code);
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (!isset($data['hits'])) {
            return array();
        }

        $images = array();
        foreach ($data['hits'] as $hit) {
            $images[] = array(
                'id' => 'pixabay_' . $hit['id'],
                'source' => 'pixabay',
                'url' => $hit['webformatURL'],
                'thumb' => $hit['previewURL'],
                'small' => $hit['webformatURL'],
                'full' => $hit['largeImageURL'],
                'alt' => $hit['tags'],
                'width' => $hit['imageWidth'],
                'height' => $hit['imageHeight'],
                'photographer' => $hit['user'],
                'license' => 'Pixabay License',
                'quality_score' => $this->calculate_quality_score($hit, $query),
            );
        }

        return $images;
    }

    /**
     * Get Pixabay API key
     */
    private function get_pixabay_api_key()
    {
        if (defined('APC_PIXABAY_API_KEY')) {
            return APC_PIXABAY_API_KEY;
        }

        return get_option('apc_pixabay_api_key', '');
    }

    /**
     * Search Pexels for images
     */
    private function search_pexels($query, $options = array())
    {
        $api_key = $this->get_pexels_api_key();

        if (empty($api_key)) {
            apc_log('Pexels API key not configured, skipping');
            return array(); // Pexels requires API key
        }

        $per_page = isset($options['per_page']) ? intval($options['per_page']) : 6;

        $url = add_query_arg(array(
            'query' => urlencode($query),
            'per_page' => $per_page,
        ), self::PEXELS_API);

        $headers = array(
            'Authorization' => $api_key,
        );

        $response = wp_remote_get($url, array(
            'headers' => $headers,
            'timeout' => 15,
        ));

        if (is_wp_error($response)) {
            throw new Exception('Pexels API error: ' . $response->get_error_message());
        }

        $response_code = wp_remote_retrieve_response_code($response);
        if ($response_code !== 200) {
            throw new Exception('Pexels API returned status: ' . $response_code);
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (!isset($data['photos'])) {
            return array();
        }

        $images = array();
        foreach ($data['photos'] as $photo) {
            $images[] = array(
                'id' => 'pexels_' . $photo['id'],
                'source' => 'pexels',
                'url' => $photo['src']['large'],
                'thumb' => $photo['src']['tiny'],
                'small' => $photo['src']['medium'],
                'full' => $photo['src']['original'],
                'alt' => $photo['alt'] ?: $query,
                'width' => $photo['width'],
                'height' => $photo['height'],
                'photographer' => $photo['photographer'],
                'photographer_url' => $photo['photographer_url'],
                'license' => 'Pexels License',
                'quality_score' => $this->calculate_quality_score($photo, $query),
            );
        }

        return $images;
    }

    /**
     * Get Pexels API key
     */
    private function get_pexels_api_key()
    {
        if (defined('APC_PEXELS_API_KEY')) {
            return APC_PEXELS_API_KEY;
        }

        return get_option('apc_pexels_api_key', '');
    }

    /**
     * Calculate quality score for an image
     */
    private function calculate_quality_score($image_data, $query)
    {
        $score = 0.5; // Base score

        // Resolution scoring
        $width = isset($image_data['width']) ? $image_data['width'] : 0;
        $height = isset($image_data['height']) ? $image_data['height'] : 0;

        if ($width >= 1920 && $height >= 1080) {
            $score += 0.2;
        } elseif ($width >= 1280 && $height >= 720) {
            $score += 0.1;
        }

        // Aspect ratio scoring (favor landscape/square)
        if ($width > 0 && $height > 0) {
            $ratio = $width / $height;
            if ($ratio >= 0.8 && $ratio <= 1.5) {
                $score += 0.1;
            }
        }

        // Tag relevance scoring
        $tags = '';
        if (isset($image_data['tags'])) {
            $tags = $image_data['tags'];
        } elseif (isset($image_data['alt_description'])) {
            $tags = $image_data['alt_description'];
        }

        if (!empty($tags)) {
            $query_words = explode(' ', strtolower($query));
            $tag_words = explode(' ', strtolower($tags));

            $matches = array_intersect($query_words, $tag_words);
            $relevance = count($matches) / count($query_words);
            $score += $relevance * 0.2;
        }

        return min(1.0, $score);
    }

    /**
     * Filter and rank images by quality and relevance
     */
    private function filter_and_rank_images($images, $query)
    {
        // Remove duplicates based on similar URLs or dimensions
        $unique_images = array();
        $seen_signatures = array();

        foreach ($images as $image) {
            $signature = $image['width'] . 'x' . $image['height'] . '_' . substr(md5($image['url']), 0, 8);

            if (!in_array($signature, $seen_signatures)) {
                $seen_signatures[] = $signature;
                $unique_images[] = $image;
            }
        }

        // Sort by quality score (descending)
        usort($unique_images, function ($a, $b) {
            return $b['quality_score'] <=> $a['quality_score'];
        });

        return $unique_images;
    }

    /**
     * Download and save image to WordPress media library
     */
    public function download_and_save_image($image_data, $product_id = 0)
    {
        if (empty($image_data['url'])) {
            return new WP_Error('invalid_image', __('Invalid image data.', 'ai-product-creator'));
        }

        apc_log('Downloading image', array('url' => $image_data['url'], 'product_id' => $product_id));

        // Get the image
        $response = wp_remote_get($image_data['url'], array(
            'timeout' => 30,
        ));

        if (is_wp_error($response)) {
            apc_error_log('Image download failed', array('error' => $response->get_error_message()));
            return $response;
        }

        $image_content = wp_remote_retrieve_body($response);
        $content_type = wp_remote_retrieve_header($response, 'content-type');

        if (empty($image_content)) {
            return new WP_Error('empty_image', __('Downloaded image is empty.', 'ai-product-creator'));
        }

        // Determine file extension
        $extension = 'jpg';
        if (strpos($content_type, 'png') !== false) {
            $extension = 'png';
        } elseif (strpos($content_type, 'gif') !== false) {
            $extension = 'gif';
        } elseif (strpos($content_type, 'webp') !== false) {
            $extension = 'webp';
        }

        // Generate filename
        $filename = sanitize_file_name($image_data['alt']) . '_' . time() . '.' . $extension;

        // Save to uploads directory
        $upload = wp_upload_bits($filename, null, $image_content);

        if ($upload['error']) {
            apc_error_log('Image upload failed', array('error' => $upload['error']));
            return new WP_Error('upload_error', $upload['error']);
        }

        // Create attachment
        $attachment = array(
            'guid' => $upload['url'],
            'post_mime_type' => $content_type,
            'post_title' => $image_data['alt'],
            'post_content' => '',
            'post_status' => 'inherit'
        );

        $attachment_id = wp_insert_attachment($attachment, $upload['file'], $product_id);

        if (is_wp_error($attachment_id)) {
            apc_error_log('Attachment creation failed', array('error' => $attachment_id->get_error_message()));
            return $attachment_id;
        }

        // Generate metadata
        require_once(ABSPATH . 'wp-admin/includes/image.php');
        $attachment_data = wp_generate_attachment_metadata($attachment_id, $upload['file']);
        wp_update_attachment_metadata($attachment_id, $attachment_data);

        // Add source attribution
        update_post_meta($attachment_id, '_apc_image_source', $image_data['source']);
        update_post_meta($attachment_id, '_apc_photographer', $image_data['photographer']);

        if (isset($image_data['photographer_url'])) {
            update_post_meta($attachment_id, '_apc_photographer_url', $image_data['photographer_url']);
        }

        apc_log('Image saved successfully', array('attachment_id' => $attachment_id));
        return $attachment_id;
    }

    /**
     * Get attribution text for an image
     */
    public function get_image_attribution($attachment_id)
    {
        $source = get_post_meta($attachment_id, '_apc_image_source', true);
        $photographer = get_post_meta($attachment_id, '_apc_photographer', true);
        $photographer_url = get_post_meta($attachment_id, '_apc_photographer_url', true);

        if (empty($source)) {
            return '';
        }

        $attribution = sprintf(__('Photo by %s', 'ai-product-creator'), $photographer);

        if (!empty($photographer_url)) {
            $attribution = sprintf(__('Photo by <a href="%s" target="_blank">%s</a>', 'ai-product-creator'), esc_url($photographer_url), esc_html($photographer));
        }

        $attribution .= sprintf(__(' on %s', 'ai-product-creator'), ucfirst($source));

        return $attribution;
    }
}
