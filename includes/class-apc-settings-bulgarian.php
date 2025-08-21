<?php
/**
 * Settings Class for AI Product Creator - Bulgarian Edition
 * 
 * @package AI_Product_Creator
 * @since 1.0.2
 */

if (!defined('ABSPATH')) {
    exit;
}

class APC_Settings_Bulgarian {
    
    public function __construct() {
        add_action('admin_init', array($this, 'register_settings'));
        apc_log('APC_Settings_Bulgarian initialized');
    }
    
    /**
     * Register plugin settings
     */
    public function register_settings() {
        // OpenAI API Key
        register_setting('apc_settings_group', 'apc_openai_api_key', array(
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default' => '',
        ));
        
        // Bulgarian description template
        register_setting('apc_settings_group', 'apc_description_template_bg', array(
            'type' => 'string',
            'sanitize_callback' => 'sanitize_textarea_field',
            'default' => 'Генерирай подробно описание на продукта "{product_name}" на български език. Включи характеристики, предимства и целева аудитория. Описанието трябва да е привлекателно за българските потребители и подходящо за онлайн магазин.',
        ));
        
        // Max description length
        register_setting('apc_settings_group', 'apc_max_description_length', array(
            'type' => 'integer',
            'sanitize_callback' => 'absint',
            'default' => 500,
        ));
        
        // Image sources
        register_setting('apc_settings_group', 'apc_image_sources', array(
            'type' => 'array',
            'sanitize_callback' => array($this, 'sanitize_image_sources'),
            'default' => array('unsplash'),
        ));
        
        // Auto publish
        register_setting('apc_settings_group', 'apc_auto_publish', array(
            'type' => 'boolean',
            'sanitize_callback' => array($this, 'sanitize_checkbox'),
            'default' => false,
        ));
        
        // Enable logging
        register_setting('apc_settings_group', 'apc_enable_logging', array(
            'type' => 'boolean',
            'sanitize_callback' => array($this, 'sanitize_checkbox'),
            'default' => true,
        ));
        
        // Language setting
        register_setting('apc_settings_group', 'apc_language', array(
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default' => 'bg',
        ));
        
        // Use Bulgarian prompts
        register_setting('apc_settings_group', 'apc_use_bulgarian_prompts', array(
            'type' => 'boolean',
            'sanitize_callback' => array($this, 'sanitize_checkbox'),
            'default' => true,
        ));
        
        apc_log('Settings registered');
    }
    
    /**
     * Sanitize image sources
     */
    public function sanitize_image_sources($input) {
        if (!is_array($input)) {
            return array('unsplash');
        }
        
        $valid_sources = array('unsplash', 'pixabay', 'pexels');
        $sanitized = array();
        
        foreach ($input as $source) {
            if (in_array($source, $valid_sources)) {
                $sanitized[] = $source;
            }
        }
        
        return empty($sanitized) ? array('unsplash') : $sanitized;
    }
    
    /**
     * Sanitize checkbox value
     */
    public function sanitize_checkbox($input) {
        return !empty($input) ? true : false;
    }
    
    /**
     * Get all plugin settings
     */
    public static function get_all_settings() {
        return array(
            'openai_api_key' => get_option('apc_openai_api_key', ''),
            'description_template_bg' => get_option('apc_description_template_bg', ''),
            'max_description_length' => get_option('apc_max_description_length', 500),
            'image_sources' => get_option('apc_image_sources', array('unsplash')),
            'auto_publish' => get_option('apc_auto_publish', false),
            'enable_logging' => get_option('apc_enable_logging', true),
            'language' => get_option('apc_language', 'bg'),
            'use_bulgarian_prompts' => get_option('apc_use_bulgarian_prompts', true),
        );
    }
    
    /**
     * Reset all settings to default
     */
    public static function reset_to_defaults() {
        $default_options = array(
            'apc_openai_api_key' => '',
            'apc_description_template_bg' => 'Генерирай подробно описание на продукта "{product_name}" на български език. Включи характеристики, предимства и целева аудитория. Описанието трябва да е привлекателно за българските потребители и подходящо за онлайн магазин.',
            'apc_max_description_length' => 500,
            'apc_image_sources' => array('unsplash'),
            'apc_auto_publish' => false,
            'apc_enable_logging' => true,
            'apc_language' => 'bg',
            'apc_use_bulgarian_prompts' => true,
        );
        
        foreach ($default_options as $option => $value) {
            update_option($option, $value);
        }
        
        apc_log('Settings reset to defaults');
    }
    
    /**
     * Export settings (without sensitive data)
     */
    public static function export_settings() {
        $settings = self::get_all_settings();
        
        // Remove sensitive information from export
        unset($settings['openai_api_key']);
        
        return $settings;
    }
    
    /**
     * Import settings
     */
    public static function import_settings($settings) {
        if (!is_array($settings)) {
            return false;
        }
        
        $valid_keys = array(
            'description_template_bg',
            'max_description_length',
            'image_sources',
            'auto_publish',
            'enable_logging',
            'language',
            'use_bulgarian_prompts',
        );
        
        $imported = 0;
        foreach ($settings as $key => $value) {
            if (in_array($key, $valid_keys)) {
                $option_name = 'apc_' . $key;
                update_option($option_name, $value);
                $imported++;
            }
        }
        
        apc_log('Settings imported', array('count' => $imported));
        return $imported > 0;
    }
    
    /**
     * Validate API key format
     */
    public static function validate_api_key($api_key) {
        if (empty($api_key)) {
            return false;
        }
        
        // OpenAI keys should start with 'sk-'
        if (strpos($api_key, 'sk-') !== 0) {
            return false;
        }
        
        // Should be reasonable length
        if (strlen($api_key) < 20) {
            return false;
        }
        
        return true;
    }
    
    /**
     * Get setting with default fallback
     */
    public static function get_setting($key, $default = null) {
        $option_name = 'apc_' . $key;
        return get_option($option_name, $default);
    }
    
    /**
     * Update a single setting
     */
    public static function update_setting($key, $value) {
        $option_name = 'apc_' . $key;
        $result = update_option($option_name, $value);
        
        if ($result) {
            apc_log('Setting updated', array('key' => $key));
        }
        
        return $result;
    }
    
    /**
     * Delete a setting
     */
    public static function delete_setting($key) {
        $option_name = 'apc_' . $key;
        $result = delete_option($option_name);
        
        if ($result) {
            apc_log('Setting deleted', array('key' => $key));
        }
        
        return $result;
    }
    
    /**
     * Check if Bulgarian prompts are enabled
     */
    public static function use_bulgarian_prompts() {
        return self::get_setting('use_bulgarian_prompts', true);
    }
    
    /**
     * Get current language setting
     */
    public static function get_language() {
        return self::get_setting('language', 'bg');
    }
    
    /**
     * Check if logging is enabled
     */
    public static function is_logging_enabled() {
        return self::get_setting('enable_logging', true);
    }
    
    /**
     * Get maximum description length
     */
    public static function get_max_description_length() {
        return intval(self::get_setting('max_description_length', 500));
    }
    
    /**
     * Get Bulgarian description template
     */
    public static function get_bulgarian_template() {
        return self::get_setting('description_template_bg', 
            'Генерирай подробно описание на продукта "{product_name}" на български език. Включи характеристики, предимства и целева аудитория. Описанието трябва да е привлекателно за българските потребители и подходящо за онлайн магазин.'
        );
    }
    
    /**
     * Get enabled image sources
     */
    public static function get_image_sources() {
        return self::get_setting('image_sources', array('unsplash'));
    }
    
    /**
     * Check if auto-publish is enabled
     */
    public static function is_auto_publish_enabled() {
        return self::get_setting('auto_publish', false);
    }
    
    /**
     * Get OpenAI API key (if set)
     */
    public static function get_api_key() {
        return self::get_setting('openai_api_key', '');
    }
    
    /**
     * Check if API key is configured and valid
     */
    public static function is_api_key_configured() {
        $api_key = self::get_api_key();
        return !empty($api_key) && self::validate_api_key($api_key);
    }
    
    /**
     * Get settings summary for debug
     */
    public static function get_settings_summary() {
        $settings = self::get_all_settings();
        
        return array(
            'api_key_configured' => !empty($settings['openai_api_key']),
            'api_key_valid' => self::validate_api_key($settings['openai_api_key']),
            'language' => $settings['language'],
            'bulgarian_prompts' => $settings['use_bulgarian_prompts'],
            'max_length' => $settings['max_description_length'],
            'auto_publish' => $settings['auto_publish'],
            'logging_enabled' => $settings['enable_logging'],
            'image_sources_count' => count($settings['image_sources']),
        );
    }
}