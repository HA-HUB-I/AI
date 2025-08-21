/**
 * Admin JavaScript for AI Product Creator
 * 
 * @package AI_Product_Creator
 * @since 1.0.0
 */

jQuery(document).ready(function($) {
    'use strict';
    
    // Preview functionality
    $('#apc-preview-btn').on('click', function(e) {
        e.preventDefault();
        
        const productName = $('#product_name').val().trim();
        
        if (!productName) {
            alert(apc_ajax.strings.error + ': Product name is required');
            return;
        }
        
        const generateDescription = $('input[name="generate_description"]').is(':checked');
        const searchImage = $('input[name="search_image"]').is(':checked');
        
        // Show preview section
        $('#apc-preview').show();
        
        // Clear previous results
        $('#description-preview').html('<div class="spinner is-active"></div>');
        $('#image-gallery').html('<div class="spinner is-active"></div>');
        
        // Generate description if requested
        if (generateDescription) {
            generateDescriptionPreview(productName);
        } else {
            $('#description-preview').html('<p>Description generation disabled</p>');
        }
        
        // Search images if requested
        if (searchImage) {
            searchImagesPreview(productName);
        } else {
            $('#image-gallery').html('<p>Image search disabled</p>');
        }
    });
    
    // Create product functionality
    $('#apc-product-form').on('submit', function(e) {
        e.preventDefault();
        
        const $form = $(this);
        const $submitBtn = $('#apc-create-btn');
        const originalText = $submitBtn.text();
        
        // Validate form
        if (!$('#product_name').val().trim()) {
            alert('Product name is required');
            return;
        }
        
        // Disable submit button
        $submitBtn.prop('disabled', true).text(apc_ajax.strings.generating);
        
        const formData = {
            action: 'apc_create_product',
            nonce: apc_ajax.nonce,
            product_name: $('#product_name').val(),
            generate_description: $('input[name="generate_description"]').is(':checked') ? 1 : 0,
            search_image: $('input[name="search_image"]').is(':checked') ? 1 : 0,
            auto_publish: $('input[name="auto_publish"]').is(':checked') ? 1 : 0,
            product_category: $('#product_category').val(),
            product_price: $('#product_price').val(),
        };
        
        $.post(apc_ajax.ajax_url, formData)
            .done(function(response) {
                if (response.success) {
                    // Show success message
                    showNotice(response.data.message, 'success');
                    
                    // Redirect to edit product or reset form
                    if (confirm('Product created successfully! Would you like to edit it now?')) {
                        window.location.href = response.data.edit_url;
                    } else {
                        // Reset form
                        $form[0].reset();
                        $('#apc-preview').hide();
                    }
                } else {
                    showNotice(response.data.message, 'error');
                }
            })
            .fail(function() {
                showNotice('An error occurred while creating the product', 'error');
            })
            .always(function() {
                $submitBtn.prop('disabled', false).text(originalText);
            });
    });
    
    // Test API connection
    $('#apc-test-openai').on('click', function() {
        const $btn = $(this);
        const originalText = $btn.text();
        
        $btn.prop('disabled', true).text('Testing...');
        
        $.post(apc_ajax.ajax_url, {
            action: 'apc_test_api',
            nonce: apc_ajax.nonce
        })
        .done(function(response) {
            const $result = $('#openai-test-result');
            
            if (response.success) {
                $result.html('<span style="color: green;">✓ ' + response.data.message + '</span>');
            } else {
                $result.html('<span style="color: red;">✗ ' + response.data.message + '</span>');
            }
        })
        .fail(function() {
            $('#openai-test-result').html('<span style="color: red;">✗ Connection test failed</span>');
        })
        .always(function() {
            $btn.prop('disabled', false).text(originalText);
        });
    });
    
    // Regenerate description for existing products
    $('#apc-regenerate-description').on('click', function() {
        if (!confirm('Are you sure you want to regenerate the description? This will replace the current content.')) {
            return;
        }
        
        const productName = $('#title').val();
        const postId = $('#post_ID').val();
        
        if (!productName) {
            alert('Product name is required');
            return;
        }
        
        const $btn = $(this);
        $btn.prop('disabled', true).text('Generating...');
        
        $.post(apc_ajax.ajax_url, {
            action: 'apc_generate_description',
            nonce: apc_ajax.nonce,
            product_name: productName
        })
        .done(function(response) {
            if (response.success) {
                // Update description in editor
                if (typeof tinymce !== 'undefined' && tinymce.get('content')) {
                    tinymce.get('content').setContent(response.data.description);
                } else {
                    $('#content').val(response.data.description);
                }
                
                showNotice('Description regenerated successfully!', 'success');
            } else {
                showNotice(response.data.message, 'error');
            }
        })
        .fail(function() {
            showNotice('Failed to regenerate description', 'error');
        })
        .always(function() {
            $btn.prop('disabled', false).text('Regenerate Description');
        });
    });
    
    // Search new images for existing products
    $('#apc-search-new-image').on('click', function() {
        const productName = $('#title').val();
        const postId = $('#post_ID').val();
        
        if (!productName) {
            alert('Product name is required');
            return;
        }
        
        const $btn = $(this);
        $btn.prop('disabled', true).text('Searching...');
        
        $.post(apc_ajax.ajax_url, {
            action: 'apc_search_image',
            nonce: apc_ajax.nonce,
            product_name: productName
        })
        .done(function(response) {
            if (response.success && response.data.images.length > 0) {
                // Show image selection modal
                showImageSelectionModal(response.data.images, postId);
            } else {
                showNotice('No suitable images found', 'warning');
            }
        })
        .fail(function() {
            showNotice('Failed to search for images', 'error');
        })
        .always(function() {
            $btn.prop('disabled', false).text('Search New Image');
        });
    });
    
    // Image gallery selection
    $(document).on('click', '.apc-image-select', function() {
        const $img = $(this);
        const imageData = $img.data('image');
        
        // Remove previous selections
        $('.apc-image-select').removeClass('selected');
        
        // Mark as selected
        $img.addClass('selected');
        
        // Store selected image data
        $('#apc-selected-image').val(JSON.stringify(imageData));
    });
    
    /**
     * Generate description preview
     */
    function generateDescriptionPreview(productName) {
        $.post(apc_ajax.ajax_url, {
            action: 'apc_generate_description',
            nonce: apc_ajax.nonce,
            product_name: productName
        })
        .done(function(response) {
            if (response.success) {
                $('#description-preview').html('<div class="apc-description-content">' + response.data.description + '</div>');
            } else {
                $('#description-preview').html('<div class="error">Error: ' + response.data.message + '</div>');
            }
        })
        .fail(function() {
            $('#description-preview').html('<div class="error">Failed to generate description</div>');
        });
    }
    
    /**
     * Search images preview
     */
    function searchImagesPreview(productName) {
        $.post(apc_ajax.ajax_url, {
            action: 'apc_search_image',
            nonce: apc_ajax.nonce,
            product_name: productName
        })
        .done(function(response) {
            if (response.success && response.data.images.length > 0) {
                let gallery = '<div class="apc-image-grid">';
                
                response.data.images.forEach(function(image, index) {
                    gallery += '<div class="apc-image-item">';
                    gallery += '<img src="' + image.thumb + '" alt="' + image.alt + '" class="apc-image-select" data-image=\'' + JSON.stringify(image) + '\' />';
                    gallery += '<div class="apc-image-info">';
                    gallery += '<small>' + image.source + '</small>';
                    gallery += '<br><small>' + image.width + 'x' + image.height + '</small>';
                    gallery += '</div>';
                    gallery += '</div>';
                });
                
                gallery += '</div>';
                gallery += '<input type="hidden" id="apc-selected-image" name="selected_image" />';
                
                $('#image-gallery').html(gallery);
            } else {
                $('#image-gallery').html('<div class="notice notice-warning"><p>No images found for this product</p></div>');
            }
        })
        .fail(function() {
            $('#image-gallery').html('<div class="error">Failed to search for images</div>');
        });
    }
    
    /**
     * Show image selection modal
     */
    function showImageSelectionModal(images, postId) {
        let modal = '<div id="apc-image-modal" class="apc-modal">';
        modal += '<div class="apc-modal-content">';
        modal += '<span class="apc-modal-close">&times;</span>';
        modal += '<h2>Select Product Image</h2>';
        modal += '<div class="apc-modal-gallery">';
        
        images.forEach(function(image) {
            modal += '<div class="apc-modal-image">';
            modal += '<img src="' + image.small + '" alt="' + image.alt + '" data-image=\'' + JSON.stringify(image) + '\' />';
            modal += '<div class="apc-image-details">';
            modal += '<p><strong>Source:</strong> ' + image.source + '</p>';
            modal += '<p><strong>Size:</strong> ' + image.width + 'x' + image.height + '</p>';
            modal += '<p><strong>Photographer:</strong> ' + image.photographer + '</p>';
            modal += '<button class="button button-primary apc-use-image">Use This Image</button>';
            modal += '</div>';
            modal += '</div>';
        });
        
        modal += '</div>';
        modal += '</div>';
        modal += '</div>';
        
        $('body').append(modal);
        $('#apc-image-modal').show();
    }
    
    // Modal close functionality
    $(document).on('click', '.apc-modal-close, .apc-modal', function(e) {
        if (e.target === this) {
            $('#apc-image-modal').remove();
        }
    });
    
    // Use selected image
    $(document).on('click', '.apc-use-image', function() {
        const $btn = $(this);
        const imageData = $btn.closest('.apc-modal-image').find('img').data('image');
        
        $btn.prop('disabled', true).text('Setting Image...');
        
        // Here you would implement the actual image setting logic
        // This would typically involve uploading the image and setting it as featured
        
        showNotice('Image functionality would be implemented here', 'info');
        $('#apc-image-modal').remove();
    });
    
    /**
     * Show admin notice
     */
    function showNotice(message, type) {
        type = type || 'info';
        
        const notice = '<div class="notice notice-' + type + ' is-dismissible"><p>' + message + '</p></div>';
        
        if ($('.wrap > .notice').length) {
            $('.wrap > .notice').first().replaceWith(notice);
        } else {
            $('.wrap > h1').after(notice);
        }
        
        // Auto dismiss after 5 seconds
        setTimeout(function() {
            $('.notice.is-dismissible').fadeOut();
        }, 5000);
    }
    
    /**
     * Auto-save functionality for long forms
     */
    let autoSaveTimer;
    
    $('#product_name, #product_category, #product_price').on('input change', function() {
        clearTimeout(autoSaveTimer);
        autoSaveTimer = setTimeout(function() {
            // Save form data to localStorage for recovery
            const formData = {
                product_name: $('#product_name').val(),
                product_category: $('#product_category').val(),
                product_price: $('#product_price').val(),
                generate_description: $('input[name="generate_description"]').is(':checked'),
                search_image: $('input[name="search_image"]').is(':checked'),
                auto_publish: $('input[name="auto_publish"]').is(':checked'),
                timestamp: Date.now()
            };
            
            try {
                localStorage.setItem('apc_form_backup', JSON.stringify(formData));
            } catch (e) {
                // localStorage not available
            }
        }, 2000);
    });
    
    /**
     * Restore form data on page load
     */
    function restoreFormData() {
        try {
            const backup = localStorage.getItem('apc_form_backup');
            if (backup) {
                const formData = JSON.parse(backup);
                
                // Only restore if backup is less than 1 hour old
                if (Date.now() - formData.timestamp < 3600000) {
                    $('#product_name').val(formData.product_name);
                    $('#product_category').val(formData.product_category);
                    $('#product_price').val(formData.product_price);
                    $('input[name="generate_description"]').prop('checked', formData.generate_description);
                    $('input[name="search_image"]').prop('checked', formData.search_image);
                    $('input[name="auto_publish"]').prop('checked', formData.auto_publish);
                }
            }
        } catch (e) {
            // Ignore errors
        }
    }
    
    // Restore form data if available
    restoreFormData();
    
    // Clear backup when form is successfully submitted
    $(document).on('apc_product_created', function() {
        try {
            localStorage.removeItem('apc_form_backup');
        } catch (e) {
            // Ignore errors
        }
    });
    
    /**
     * Keyboard shortcuts
     */
    $(document).on('keydown', function(e) {
        // Ctrl/Cmd + Enter to submit form
        if ((e.ctrlKey || e.metaKey) && e.keyCode === 13) {
            if ($('#apc-product-form').is(':visible')) {
                e.preventDefault();
                $('#apc-create-btn').click();
            }
        }
        
        // Ctrl/Cmd + Shift + P for preview
        if ((e.ctrlKey || e.metaKey) && e.shiftKey && e.keyCode === 80) {
            if ($('#apc-product-form').is(':visible')) {
                e.preventDefault();
                $('#apc-preview-btn').click();
            }
        }
    });
});