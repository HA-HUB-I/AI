<?php
/**
 * Test Integration File
 * Добави в root на плъгина за тестване
 */

// Test enhanced image search
function test_enhanced_image_search() {
    if (class_exists('APC_Image_Search')) {
        $image_search = new APC_Image_Search();
        
        try {
            $images = $image_search->search_images('test product');
            echo "✅ Enhanced Image Search: " . count($images) . " images found\n";
        } catch (Exception $e) {
            echo "❌ Enhanced Image Search Error: " . $e->getMessage() . "\n";
        }
    } else {
        echo "❌ APC_Image_Search class not found\n";
    }
}

// Test product description generator  
function test_description_generator() {
    if (class_exists('APC_Product_Description_Generator')) {
        $generator = new APC_Product_Description_Generator();
        
        try {
            $description = $generator->generate_description('test product');
            echo "✅ Description Generator: " . strlen($description) . " characters generated\n";
        } catch (Exception $e) {
            echo "❌ Description Generator Error: " . $e->getMessage() . "\n";
        }
    } else {
        echo "❌ APC_Product_Description_Generator class not found\n";
    }
}

// Shortcode за тестване
add_shortcode('apc_test_integration', function() {
    ob_start();
    test_enhanced_image_search();
    test_description_generator();
    return '<pre>' . ob_get_clean() . '</pre>';
});