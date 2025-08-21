<?php
/**
 * Image Search Service for finding product images
 * 
 * @package AI_Product_Creator
 * @since 1.0.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class APC_Image_Search {
    
    /**
     * API endpoints for different services
     */
    const UNSPLASH_API = 'https://api.unsplash.com/search/photos';
    const PIXABAY_API = 'https://pixabay.com/api/';
    const PEXELS_API = 'https://api.pexels.com/v1/search';
    
    /**
     * Search for images across multiple platforms
     * 
     * @param string $product_name Product name to search for
     * @param array $options Search options
     * @return array Array of found images
     */
    public function search_images($product_name, $options = array()) {
        $product_name = sanitize_text_field($product_name);
        
        if (empty($product_name)) {
            throw new Exception(__('Product name is required for image search.', 'ai-product-creator'));
        }
        
        $enabled_sources = get_option('apc_image_sources', array('unsplash'));
        $all_images = array();
        
        // Search across enabled sources
        foreach ($enabled_sources as $source) {
            try {
                switch ($source) {
                    case 'unsplash':
                        $images = $this->search_unsplash($product_name, $options);
                        break;
                    case 'pixabay':
                        $images = $this->search_pixabay($product_name, $options);
                        break;
                    case 'pexels':
                        $images = $this->search_pexels($product_name, $options);
                        break;
                    default:
                        continue 2;
                }
                
                if (!empty($images)) {
                    $all_images = array_merge($all_images, $images);
                }
            } catch (Exception $e) {
                error_log('APC Image Search Error (' . $source . '): ' . $e->getMessage());
            }
        }
        
        // Remove duplicates and limit results
        $all_images = $this->filter_and_rank_images($all_images, $product_name);
        
        return array_slice($all_images, 0, 12); // Return max 12 images
    }
    
    /**
     * Search Unsplash for images
     * 
     * @param string $query Search query
     * @param array $options Search options
     * @return array Array of image data
     */
    private function search_unsplash($query, $options = array()) {
        $access_key = get_option('apc_unsplash_access_key');
        
        if (empty($access_key)) {
            // Use demo access key (limited requests)
            $access_key = 'demo';
        }
        
        $per_page = isset($options['per_page']) ? intval($options['per_page']) : 6;
        $orientation = isset($options['orientation']) ? $options['orientation'] : 'all';
        
        $url = add_query_arg(array(
            'query' => urlencode($query),
            'per_page' => $per_page,
            'orientation' => $orientation,
            'content_filter' => 'high',
        ), self::UNSPLASH_API);
        
        $headers = array(
            'Authorization' => 'Client-ID ' . $access_key,
        );
        
        $response = wp_remote_get($url, array(
            'headers' => $headers,
            'timeout' => 15,
        ));
        
        if (is_wp_error($response)) {
            throw new Exception('Unsplash API error: ' . $response->get_error_message());
        }
        
        $response_code = wp_remote_retrieve_response_code($response);
        if ($response_code !== 200) {
            throw new Exception('Unsplash API returned status: ' . $response_code);
        }
        
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if (!isset($data['results'])) {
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
        
        return $images;
    }
    
    /**
     * Search Pixabay for images
     * 
     * @param string $query Search query
     * @param array $options Search options
     * @return array Array of image data
     */
    private function search_pixabay($query, $options = array()) {
        $api_key = get_option('apc_pixabay_api_key');
        
        if (empty($api_key)) {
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
     * Search Pexels for images
     * 
     * @param string $query Search query
     * @param array $options Search options
     * @return array Array of image data
     */
    private function search_pexels($query, $options = array()) {
        $api_key = get_option('apc_pexels_api_key');
        
        if (empty($api_key)) {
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
     * Calculate quality score for an image
     * 
     * @param array $image_data Image data from API
     * @param string $query Original search query
     * @return float Quality score (0-1)
     */
    private function calculate_quality_score($image_data, $query) {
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
     * 
     * @param array $images Array of all images
     * @param string $query Original search query
     * @return array Filtered and sorted images
     */
    private function filter_and_rank_images($images, $query) {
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
        usort($unique_images, function($a, $b) {
            return $b['quality_score'] <=> $a['quality_score'];
        });
        
        return $unique_images;
    }
    
    /**
     * Download and save image to WordPress media library
     * 
     * @param array $image_data Image data
     * @param int $product_id Product ID to attach image to
     * @return int|WP_Error Attachment ID or error
     */
    public function download_and_save_image($image_data, $product_id = 0) {
        if (empty($image_data['url'])) {
            return new WP_Error('invalid_image', __('Invalid image data.', 'ai-product-creator'));
        }
        
        // Get the image
        $response = wp_remote_get($image_data['url'], array(
            'timeout' => 30,
        ));
        
        if (is_wp_error($response)) {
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
        
        return $attachment_id;
    }
    
    /**
     * Get attribution text for an image
     * 
     * @param int $attachment_id Attachment ID
     * @return string Attribution text
     */
    public function get_image_attribution($attachment_id) {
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