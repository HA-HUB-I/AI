/**
 * AI Product Creator Integration JavaScript
 * Simplified version for immediate use
 */

var APC = {
    currentStep: 1,
    searchedImages: [],
    selectedImages: [],
    generatedDescription: '',

    init: function() {
        console.log('APC Integration initialized');
        this.bindEvents();
        this.renderInitialInterface();
    },

    bindEvents: function() {
        // Search images button
        jQuery(document).on('click', '#search-images-btn', this.searchImages);
        
        // Image selection - FIXED to work with dynamically created elements
        jQuery(document).on('click', '.apc-image-item', function(e) {
            e.preventDefault();
            APC.toggleImageSelection.call(this);
        });
        
        // Generate description
        jQuery(document).on('click', '#generate-description-btn', this.generateDescription);
        
        // Create product
        jQuery(document).on('click', '#create-product-btn', this.createProduct);
        
        // Step navigation
        jQuery(document).on('click', '.apc-step-nav', this.navigateStep);
        
        // Settings change handlers
        jQuery(document).on('change', '#description-style, #description-length', function() {
            // Auto-regenerate if description exists
            if (APC.generatedDescription) {
                APC.generateDescription();
            }
        });
    },

    renderInitialInterface: function() {
        var container = jQuery('#apc-enhanced-creator-container');
        if (container.length === 0) return;

        var html = `
            <div class="apc-creator-interface">
                <div class="apc-progress-bar">
                    <div class="apc-step-indicator active" data-step="1">1. Продукт</div>
                    <div class="apc-step-indicator" data-step="2">2. Изображения</div>
                    <div class="apc-step-indicator" data-step="3">3. Описание</div>
                    <div class="apc-step-indicator" data-step="4">4. Създаване</div>
                </div>

                <div class="apc-step-content" id="apc-step-content">
                    ${this.getStepContent(1)}
                </div>
            </div>
        `;

        container.html(html);
    },

    getStepContent: function(step) {
        switch(step) {
            case 1:
                return `
                    <div class="apc-step" id="step-1">
                        <h2>Стъпка 1: Информация за продукта</h2>
                        <div class="apc-form-group">
                            <label for="product-name">Име на продукта <span class="required">*</span></label>
                            <input type="text" id="product-name" class="apc-input" 
                                   placeholder="напр. Безжични Bluetooth слушалки" />
                        </div>
                        
                        <div class="apc-form-group">
                            <label for="product-category">Категория</label>
                            <select id="product-category" class="apc-select">
                                <option value="">Автоматично</option>
                                <option value="electronics">Електроника</option>
                                <option value="clothing">Дрехи</option>
                                <option value="home">Дом и градина</option>
                                <option value="sports">Спорт</option>
                            </select>
                        </div>
                        
                        <div class="apc-form-group">
                            <label for="seo-keywords">SEO ключови думи</label>
                            <input type="text" id="seo-keywords" class="apc-input" 
                                   placeholder="bluetooth, безжични, слушалки" />
                        </div>
                        
                        <button type="button" id="search-images-btn" class="apc-btn apc-btn-primary">
                            🔍 Търси изображения
                        </button>
                    </div>
                `;
            
            case 2:
                return `
                    <div class="apc-step" id="step-2">
                        <h2>Стъпка 2: Избор на изображения</h2>
                        <div class="apc-loading" id="images-loading" style="display: none;">
                            <p>🔍 Търсене на изображения...</p>
                        </div>
                        
                        <div id="image-results" class="apc-image-grid">
                            <!-- Images will be loaded here -->
                        </div>
                        
                        <div class="apc-step-actions">
                            <button type="button" class="apc-btn apc-step-nav" data-step="1">← Назад</button>
                            <button type="button" id="generate-description-btn" class="apc-btn apc-btn-primary" disabled>
                                📝 Генерирай описание
                            </button>
                        </div>
                    </div>
                `;
            
            case 3:
                return `
                    <div class="apc-step" id="step-3">
                        <h2>Стъпка 3: Персонализация на описанието</h2>
                        
                        <div class="apc-description-settings">
                            <div class="apc-settings-row">
                                <div class="apc-setting">
                                    <label for="description-style">Стил на писане</label>
                                    <select id="description-style" class="apc-select">
                                        <option value="professional">Професионален</option>
                                        <option value="casual">Приятелски</option>
                                        <option value="persuasive">Убедителен</option>
                                    </select>
                                </div>
                                
                                <div class="apc-setting">
                                    <label for="description-length">Дължина</label>
                                    <select id="description-length" class="apc-select">
                                        <option value="short">Кратко (50-100 думи)</option>
                                        <option value="medium" selected>Средно (150-250 думи)</option>
                                        <option value="long">Дълго (300-500 думи)</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="apc-description-preview" id="description-preview">
                            <p class="placeholder">Описанието ще се появи тук...</p>
                        </div>
                        
                        <div class="apc-step-actions">
                            <button type="button" class="apc-btn apc-step-nav" data-step="2">← Назад</button>
                            <button type="button" id="create-product-btn" class="apc-btn apc-btn-primary" disabled>
                                🚀 Създай продукт
                            </button>
                        </div>
                    </div>
                `;
            
            case 4:
                return `
                    <div class="apc-step" id="step-4">
                        <h2>✅ Продуктът е създаден успешно!</h2>
                        <div class="apc-success-message">
                            <p>Вашият продукт е създаден и готов за използване.</p>
                            <div class="apc-success-actions">
                                <button type="button" class="apc-btn apc-btn-primary" onclick="location.reload()">
                                    Създай нов продукт
                                </button>
                            </div>
                        </div>
                    </div>
                `;
        }
    },

    searchImages: function() {
        var productName = jQuery('#product-name').val().trim();
        
        if (!productName) {
            alert('Моля въведете име на продукта');
            return;
        }

        console.log('Searching images for:', productName);
        
        // Show loading
        APC.goToStep(2);
        jQuery('#images-loading').show();
        
        // AJAX call
        jQuery.post(apcEnhanced.ajax_url, {
            action: 'apc_search_images',
            product_name: productName,
            nonce: apcEnhanced.nonce
        })
        .done(function(response) {
            console.log('Search response:', response);
            
            if (response.success && response.data) {
                APC.searchedImages = response.data;
                APC.displayImages(response.data);
            } else {
                jQuery('#image-results').html('<p>Няма намерени изображения. Моля проверете API настройките.</p>');
            }
        })
        .fail(function() {
            jQuery('#image-results').html('<p>Грешка при търсенето на изображения.</p>');
        })
        .always(function() {
            jQuery('#images-loading').hide();
        });
    },

    displayImages: function(images) {
        var container = jQuery('#image-results');
        
        if (!images || images.length === 0) {
            container.html('<p>Няма намерени изображения.</p>');
            return;
        }

        var html = '<div class="apc-image-selection-info">';
        html += '<p><strong>Намерени ' + images.length + ' изображения</strong> - Кликнете върху изображение за избор (максимум 5)</p>';
        html += '<p class="selected-count">Избрани: <span id="selected-count">0</span>/5</p>';
        html += '</div>';
        
        html += '<div class="apc-image-grid">';
        
        images.forEach(function(image, index) {
            html += '<div class="apc-image-item" data-image-id="' + image.id + '" data-index="' + index + '">';
            html += '<div class="image-wrapper">';
            html += '<img src="' + image.thumb + '" alt="' + image.alt + '" loading="lazy">';
            html += '<div class="image-overlay">';
            html += '<div class="selection-indicator">✓</div>';
            html += '</div>';
            html += '</div>';
            html += '<div class="apc-image-info">';
            html += '<div class="image-source">' + image.source + '</div>';
            html += '<div class="image-quality">Качество: ' + Math.round((image.quality_score || 0.5) * 100) + '%</div>';
            html += '<div class="image-dimensions">' + (image.width || 'N/A') + 'x' + (image.height || 'N/A') + '</div>';
            html += '</div>';
            html += '</div>';
        });
        
        html += '</div>';
        
        container.html(html);
        
        console.log('Images displayed:', images.length);
        
        // Reset selection state
        APC.selectedImages = [];
        APC.updateSelectionCount();
    },

    toggleImageSelection: function() {
        var $item = jQuery(this);
        var imageId = $item.data('image-id');
        var imageIndex = $item.data('index');
        
        console.log('Image clicked:', imageId, 'Selected images:', APC.selectedImages.length);
        
        if ($item.hasClass('selected')) {
            // Remove selection
            $item.removeClass('selected');
            APC.selectedImages = APC.selectedImages.filter(function(img) {
                return img.id !== imageId;
            });
            console.log('Image deselected:', imageId);
        } else {
            // Add selection (max 5)
            if (APC.selectedImages.length >= 5) {
                alert('Максимум 5 изображения могат да бъдат избрани');
                return;
            }
            
            $item.addClass('selected');
            
            // Find the image in our searched images array
            var image = APC.searchedImages.find(function(img) {
                return img.id === imageId;
            });
            
            if (image) {
                APC.selectedImages.push(image);
                console.log('Image selected:', imageId, 'Total selected:', APC.selectedImages.length);
            } else {
                console.error('Image not found in searchedImages:', imageId);
            }
        }
        
        // Update UI
        APC.updateSelectionCount();
        APC.updateGenerateButton();
        APC.updateSelectedImagesPreview();
    },

    updateSelectionCount: function() {
        jQuery('#selected-count').text(APC.selectedImages.length);
    },

    updateGenerateButton: function() {
        var $btn = jQuery('#generate-description-btn');
        var hasSelection = APC.selectedImages.length > 0;
        
        $btn.prop('disabled', !hasSelection);
        
        if (hasSelection) {
            $btn.text('📝 Генерирай описание (' + APC.selectedImages.length + ' изображения)');
        } else {
            $btn.text('📝 Генерирай описание');
        }
    },

    updateSelectedImagesPreview: function() {
        var $preview = jQuery('#selected-images-preview');
        
        if (APC.selectedImages.length === 0) {
            $preview.hide();
            return;
        }

        if ($preview.length === 0) {
            // Create preview container if it doesn't exist
            jQuery('#step-2').append('<div id="selected-images-preview" class="selected-images-preview"></div>');
            $preview = jQuery('#selected-images-preview');
        }

        var html = '<h4>Избрани изображения (' + APC.selectedImages.length + ')</h4>';
        html += '<div class="selected-images-grid">';
        
        APC.selectedImages.forEach(function(image, index) {
            html += '<div class="selected-image-item" data-image-id="' + image.id + '">';
            html += '<img src="' + image.thumb + '" alt="' + image.alt + '">';
            html += '<button type="button" class="remove-selected" data-image-id="' + image.id + '">×</button>';
            html += '<div class="image-order">' + (index + 1) + '</div>';
            html += '</div>';
        });
        
        html += '</div>';
        
        $preview.html(html).show();
        
        // Bind remove handlers
        jQuery(document).off('click', '.remove-selected').on('click', '.remove-selected', function(e) {
            e.stopPropagation();
            var imageId = jQuery(this).data('image-id');
            APC.removeSelectedImage(imageId);
        });
    },

    removeSelectedImage: function(imageId) {
        // Remove from selected array
        APC.selectedImages = APC.selectedImages.filter(function(img) {
            return img.id !== imageId;
        });
        
        // Remove selection visual state
        jQuery('.apc-image-item[data-image-id="' + imageId + '"]').removeClass('selected');
        
        // Update UI
        APC.updateSelectionCount();
        APC.updateGenerateButton();
        APC.updateSelectedImagesPreview();
        
        console.log('Image removed:', imageId, 'Remaining:', APC.selectedImages.length);
    },

    generateDescription: function() {
        if (APC.selectedImages.length === 0) {
            alert('Моля изберете поне едно изображение');
            return;
        }

        APC.goToStep(3);
        
        var productName = jQuery('#product-name').val();
        var $preview = jQuery('#description-preview');
        
        $preview.html('<div class="apc-loading-text">📝 Генериране на описание...</div>');
        
        // AJAX call
        jQuery.post(apcEnhanced.ajax_url, {
            action: 'apc_generate_description',
            product_name: productName,
            style: jQuery('#description-style').val(),
            length: jQuery('#description-length').val(),
            images: APC.selectedImages.slice(0, 3),
            nonce: apcEnhanced.nonce
        })
        .done(function(response) {
            if (response.success) {
                APC.generatedDescription = response.data.description;
                $preview.html(`<div class="description-content">${response.data.description}</div>`);
                jQuery('#create-product-btn').prop('disabled', false);
            } else {
                $preview.html(`<p class="error">Грешка: ${response.data.message || 'Неуспешно генериране'}</p>`);
            }
        })
        .fail(function() {
            $preview.html('<p class="error">Мрежова грешка при генерирането</p>');
        });
    },

    createProduct: function() {
        if (!APC.generatedDescription) {
            alert('Няма генерирано описание');
            return;
        }

        var productData = {
            product_name: jQuery('#product-name').val(),
            description: APC.generatedDescription,
            images: APC.selectedImages,
            category: jQuery('#product-category').val(),
            post_status: 'draft'
        };

        var $btn = jQuery('#create-product-btn');
        $btn.prop('disabled', true).text('🚀 Създава...');

        // AJAX call
        jQuery.post(apcEnhanced.ajax_url, {
            action: 'apc_create_complete_product',
            nonce: apcEnhanced.nonce,
            ...productData
        })
        .done(function(response) {
            if (response.success) {
                APC.goToStep(4);
                // Show success with edit link
                jQuery('#step-4 .apc-success-message').append(`
                    <p><a href="${response.data.edit_url}" class="apc-btn apc-btn-primary">Редактирай продукта</a></p>
                `);
            } else {
                alert('Грешка: ' + (response.data.message || 'Неуспешно създаване'));
                $btn.prop('disabled', false).text('🚀 Създай продукт');
            }
        })
        .fail(function() {
            alert('Мрежова грешка при създаването');
            $btn.prop('disabled', false).text('🚀 Създай продукт');
        });
    },

    navigateStep: function() {
        var step = parseInt(jQuery(this).data('step'));
        APC.goToStep(step);
    },

    goToStep: function(step) {
        APC.currentStep = step;
        
        // Update progress indicators
        jQuery('.apc-step-indicator').removeClass('active completed');
        for (var i = 1; i < step; i++) {
            jQuery(`.apc-step-indicator[data-step="${i}"]`).addClass('completed');
        }
        jQuery(`.apc-step-indicator[data-step="${step}"]`).addClass('active');
        
        // Update content
        jQuery('#apc-step-content').html(APC.getStepContent(step));
    }
};

// Initialize when document is ready
jQuery(document).ready(function() {
    // Check if we're on the enhanced creator page
    if (jQuery('#apc-enhanced-creator-container').length > 0) {
        console.log('Initializing APC Enhanced Creator');
        APC.init();
    }
});