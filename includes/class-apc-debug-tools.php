<?php
/**
 * Debug Tools Class
 * 
 * @package AI_Product_Creator
 * @since 1.0.1
 */

if (!defined('ABSPATH')) {
    exit;
}

class APC_Debug_Tools {
    
    public function __construct() {
        if (defined('APC_DEBUG') && APC_DEBUG) {
            add_action('wp_ajax_apc_debug_info', array($this, 'ajax_debug_info'));
            add_action('wp_ajax_apc_clear_logs', array($this, 'ajax_clear_logs'));
            add_action('wp_ajax_apc_system_check', array($this, 'ajax_system_check'));
            
            // Add debug menu items
            add_action('admin_menu', array($this, 'add_debug_menu'), 100);
        }
    }
    
    /**
     * Add debug submenu
     */
    public function add_debug_menu() {
        add_submenu_page(
            'ai-product-creator',
            __('Debug Tools', 'ai-product-creator'),
            __('Debug', 'ai-product-creator'),
            'manage_options',
            'apc-debug',
            array($this, 'debug_page')
        );
    }
    
    /**
     * Debug page
     */
    public function debug_page() {
        ?>
        <div class="wrap">
            <h1>🔧 AI Product Creator - Debug Tools</h1>
            
            <div style="background: #fff; padding: 20px; margin: 20px 0; border: 1px solid #ccd0d4;">
                <h2>System Information</h2>
                <?php echo $this->get_system_info(); ?>
            </div>
            
            <div style="background: #fff; padding: 20px; margin: 20px 0; border: 1px solid #ccd0d4;">
                <h2>Recent Logs</h2>
                <?php echo $this->get_recent_logs(); ?>
                <p>
                    <button type="button" id="apc-clear-logs" class="button button-secondary">
                        Clear All Logs
                    </button>
                </p>
            </div>
            
            <div style="background: #fff; padding: 20px; margin: 20px 0; border: 1px solid #ccd0d4;">
                <h2>Quick Tests</h2>
                <p>
                    <button type="button" id="apc-test-database" class="button">Test Database</button>
                    <button type="button" id="apc-test-api-connection" class="button">Test API Connection</button>
                    <button type="button" id="apc-test-description" class="button">Test Description Generation</button>
                </p>
                <div id="test-results" style="margin-top: 15px;"></div>
            </div>
            
            <div style="background: #fff; padding: 20px; margin: 20px 0; border: 1px solid #ccd0d4;">
                <h2>Manual Commands</h2>
                <p><strong>Shortcodes:</strong></p>
                <ul>
                    <li><code>[apc_debug]</code> - Display debug information</li>
                    <li><code>[apc_test]</code> - Test API manually</li>
                </ul>
                
                <p><strong>PHP Commands (for wp-cli or custom code):</strong></p>
                <pre style="background: #f0f0f0; padding: 10px; overflow-x: auto;">
// Test API connection
$ai_service = new APC_AI_Service_Fixed();
$result = $ai_service->test_api_connection();
echo "API Test: " . ($result === true ? "SUCCESS" : $result);

// Generate test description
try {
    $description = $ai_service->generate_description('Test Product');
    echo "Generated: " . $description;
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}

// Check database
global $wpdb;
$table = $wpdb->prefix . 'apc_product_generation_log';
$count = $wpdb->get_var("SELECT COUNT(*) FROM {$table}");
echo "Log entries: " . $count;
                </pre>
            </div>
        </div>
        
        <script>
        jQuery(document).ready(function($) {
            $('#apc-clear-logs').on('click', function() {
                if (confirm('Are you sure you want to clear all logs?')) {
                    $.post(ajaxurl, {
                        action: 'apc_clear_logs',
                        nonce: '<?php echo wp_create_nonce('apc_debug'); ?>'
                    }, function(response) {
                        if (response.success) {
                            location.reload();
                        } else {
                            alert('Error: ' + response.data.message);
                        }
                    });
                }
            });
            
            $('#apc-test-database').on('click', function() {
                $('#test-results').html('Testing database...');
                $.post(ajaxurl, {
                    action: 'apc_system_check',
                    test: 'database',
                    nonce: '<?php echo wp_create_nonce('apc_debug'); ?>'
                }, function(response) {
                    $('#test-results').html(response.data.message);
                });
            });
            
            $('#apc-test-api-connection').on('click', function() {
                $('#test-results').html('Testing API connection...');
                $.post(ajaxurl, {
                    action: 'apc_system_check',
                    test: 'api',
                    nonce: '<?php echo wp_create_nonce('apc_debug'); ?>'
                }, function(response) {
                    $('#test-results').html(response.data.message);
                });
            });
            
            $('#apc-test-description').on('click', function() {
                $('#test-results').html('Testing description generation...');
                $.post(ajaxurl, {
                    action: 'apc_system_check',
                    test: 'description',
                    nonce: '<?php echo wp_create_nonce('apc_debug'); ?>'
                }, function(response) {
                    $('#test-results').html(response.data.message);
                });
            });
        });
        </script>
        <?php
    }
    
    /**
     * Get system information
     */
    private function get_system_info() {
        $info = array(
            'PHP Version' => PHP_VERSION,
            'WordPress Version' => get_bloginfo('version'),
            'WooCommerce Version' => defined('WC_VERSION') ? WC_VERSION : 'Not installed',
            'Plugin Version' => APC_PLUGIN_VERSION,
            'Memory Limit' => ini_get('memory_limit'),
            'Max Execution Time' => ini_get('max_execution_time') . 's',
            'cURL Available' => function_exists('curl_version') ? 'Yes' : 'No',
            'OpenSSL Available' => extension_loaded('openssl') ? 'Yes' : 'No',
            'JSON Available' => function_exists('json_encode') ? 'Yes' : 'No',
            'WP Debug' => defined('WP_DEBUG') && WP_DEBUG ? 'Enabled' : 'Disabled',
            'WP Debug Log' => defined('WP_DEBUG_LOG') && WP_DEBUG_LOG ? 'Enabled' : 'Disabled',
            'APC Debug' => defined('APC_DEBUG') && APC_DEBUG ? 'Enabled' : 'Disabled',
        );
        
        // API Key status
        $api_key = get_option('apc_openai_api_key');
        $info['API Key Status'] = empty($api_key) ? 'Not configured' : 'Configured (' . strlen($api_key) . ' chars)';
        
        // Database status
        global $wpdb;
        $table_name = $wpdb->prefix . 'apc_product_generation_log';
        $table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$table_name}'") == $table_name;
        $info['Database Table'] = $table_exists ? 'Exists' : 'Missing';
        
        if ($table_exists) {
            $count = $wpdb->get_var("SELECT COUNT(*) FROM {$table_name}");
            $info['Log Entries'] = $count;
        }
        
        $output = '<table class="widefat" style="max-width: 800px;">';
        foreach ($info as $key => $value) {
            $style = '';
            if (strpos($value, 'Not') !== false || strpos($value, 'Missing') !== false || strpos($value, 'Disabled') !== false) {
                $style = 'color: #dc3232;';
            } elseif (strpos($value, 'Yes') !== false || strpos($value, 'Enabled') !== false || strpos($value, 'Exists') !== false) {
                $style = 'color: #46b450;';
            }
            
            $output .= sprintf(
                '<tr><td><strong>%s</strong></td><td style="%s">%s</td></tr>',
                esc_html($key),
                $style,
                esc_html($value)
            );
        }
        $output .= '</table>';
        
        return $output;
    }
    
    /**
     * Get recent logs
     */
    private function get_recent_logs() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'apc_product_generation_log';
        $table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$table_name}'") == $table_name;
        
        if (!$table_exists) {
            return '<p style="color: #dc3232;">Log table does not exist.</p>';
        }
        
        $logs = $wpdb->get_results(
            "SELECT * FROM {$table_name} ORDER BY generation_date DESC LIMIT 10"
        );
        
        if (empty($logs)) {
            return '<p>No logs found.</p>';
        }
        
        $output = '<table class="widefat">';
        $output .= '<thead><tr>';
        $output .= '<th>Date</th><th>Product</th><th>Status</th><th>Service</th><th>Error</th>';
        $output .= '</tr></thead><tbody>';
        
        foreach ($logs as $log) {
            $status_color = $log->status === 'completed' ? '#46b450' : '#dc3232';
            $output .= '<tr>';
            $output .= '<td>' . esc_html($log->generation_date) . '</td>';
            $output .= '<td>' . esc_html($log->product_name) . '</td>';
            $output .= '<td style="color: ' . $status_color . ';">' . esc_html($log->status) . '</td>';
            $output .= '<td>' . esc_html($log->ai_service) . '</td>';
            $output .= '<td>' . esc_html(substr($log->error_message, 0, 100)) . '</td>';
            $output .= '</tr>';
        }
        
        $output .= '</tbody></table>';
        
        return $output;
    }
    
    /**
     * AJAX: Clear logs
     */
    public function ajax_clear_logs() {
        if (!check_ajax_referer('apc_debug', 'nonce', false)) {
            wp_send_json_error(array('message' => 'Security check failed'));
        }
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'Insufficient permissions'));
        }
        
        global $wpdb;
        $table_name = $wpdb->prefix . 'apc_product_generation_log';
        
        $result = $wpdb->query("TRUNCATE TABLE {$table_name}");
        
        if ($result !== false) {
            wp_send_json_success(array('message' => 'Logs cleared successfully'));
        } else {
            wp_send_json_error(array('message' => 'Failed to clear logs'));
        }
    }
    
    /**
     * AJAX: System check
     */
    public function ajax_system_check() {
        if (!check_ajax_referer('apc_debug', 'nonce', false)) {
            wp_send_json_error(array('message' => 'Security check failed'));
        }
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'Insufficient permissions'));
        }
        
        $test = isset($_POST['test']) ? sanitize_text_field($_POST['test']) : '';
        
        switch ($test) {
            case 'database':
                $result = $this->test_database();
                break;
            case 'api':
                $result = $this->test_api();
                break;
            case 'description':
                $result = $this->test_description();
                break;
            default:
                $result = 'Unknown test type';
        }
        
        wp_send_json_success(array('message' => $result));
    }
    
    /**
     * Test database
     */
    private function test_database() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'apc_product_generation_log';
        $table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$table_name}'") == $table_name;
        
        if (!$table_exists) {
            return '<span style="color: #dc3232;">❌ Database table does not exist</span>';
        }
        
        // Test insert
        $test_data = array(
            'product_name' => 'Database Test Product',
            'description_generated' => 1,
            'ai_service' => 'test',
            'status' => 'test',
            'generation_date' => current_time('mysql'),
        );
        
        $result = $wpdb->insert($table_name, $test_data);
        
        if ($result === false) {
            return '<span style="color: #dc3232;">❌ Cannot insert into database: ' . $wpdb->last_error . '</span>';
        }
        
        // Clean up test data
        $wpdb->delete($table_name, array('status' => 'test'));
        
        return '<span style="color: #46b450;">✅ Database test successful</span>';
    }
    
    /**
     * Test API
     */
    private function test_api() {
        try {
            $ai_service = new APC_AI_Service_Fixed();
            $result = $ai_service->test_api_connection();
            
            if ($result === true) {
                return '<span style="color: #46b450;">✅ API connection successful</span>';
            } else {
                return '<span style="color: #dc3232;">❌ API test failed: ' . esc_html($result) . '</span>';
            }
        } catch (Exception $e) {
            return '<span style="color: #dc3232;">❌ API test error: ' . esc_html($e->getMessage()) . '</span>';
        }
    }
    
    /**
     * Test description generation
     */
    private function test_description() {
        try {
            $ai_service = new APC_AI_Service_Fixed();
            $description = $ai_service->generate_description('Test Product for Debug');
            
            return '<span style="color: #46b450;">✅ Description generated successfully</span><br>' .
                   '<div style="background: #f9f9f9; padding: 10px; margin: 10px 0; border: 1px solid #ddd; max-width: 500px;">' .
                   esc_html(substr($description, 0, 200)) . '...</div>';
        } catch (Exception $e) {
            return '<span style="color: #dc3232;">❌ Description generation failed: ' . esc_html($e->getMessage()) . '</span>';
        }
    }
}