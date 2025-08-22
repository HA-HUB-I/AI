
jQuery(document).ready(function($) {
    "use strict";
    
    // Single action handlers (for row actions)
    $(document).on("click", ".apc-single-action", function(e) {
        e.preventDefault();
        
        var $btn = $(this);
        var action = $btn.data("action");
        var productId = $btn.data("product-id");
        var originalText = $btn.text();
        
        $btn.text(apc_wc.strings.generating).css("pointer-events", "none");
        
        var ajaxAction = "apc_" + action.replace("_", "_single_");
        
        $.post(apc_wc.ajax_url, {
            action: ajaxAction,
            nonce: apc_wc.nonce,
            product_id: productId
        })
        .done(function(response) {
            if (response.success) {
                $btn.text(apc_wc.strings.success).css("color", "#46b450");
                setTimeout(function() {
                    location.reload();
                }, 1500);
            } else {
                $btn.text(apc_wc.strings.error).css("color", "#dc3232");
                alert("Грешка: " + response.data.message);
            }
        })
        .fail(function() {
            $btn.text(apc_wc.strings.error).css("color", "#dc3232");
            alert("Възникна грешка при заявката.");
        })
        .always(function() {
            setTimeout(function() {
                $btn.text(originalText).css({"pointer-events": "", "color": ""});
            }, 2000);
        });
    });
    
    // Quick action buttons in products list
    $(document).on("click", ".apc-quick-generate", function(e) {
        e.preventDefault();
        
        var $btn = $(this);
        var productId = $btn.data("product-id");
        
        if (!confirm("Искате ли да направите бързо AI обновяване на този продукт?")) {
            return;
        }
        
        $btn.prop("disabled", true).text("⏳");
        
        $.post(apc_wc.ajax_url, {
            action: "apc_update_product_ai",
            nonce: apc_wc.nonce,
            product_id: productId,
            update_description: 1,
            update_features: 1
        })
        .done(function(response) {
            if (response.success) {
                $btn.text("✅").css("color", "#46b450");
                setTimeout(function() {
                    location.reload();
                }, 1000);
            } else {
                $btn.text("❌").css("color", "#dc3232");
                console.error("AI Update Error:", response.data.message);
            }
        })
        .fail(function() {
            $btn.text("❌").css("color", "#dc3232");
        })
        .always(function() {
            setTimeout(function() {
                $btn.prop("disabled", false).text("⚡").css("color", "");
            }, 3000);
        });
    });
    
    // Meta box action handlers
    $(".apc-generate-description").on("click", function() {
        handleMetaBoxAction($(this), "generate_description");
    });
    
    $(".apc-generate-features").on("click", function() {
        handleMetaBoxAction($(this), "generate_features");
    });
    
    $(".apc-search-images").on("click", function() {
        handleMetaBoxAction($(this), "search_images");
    });
    
    $(".apc-full-update").on("click", function() {
        if (!confirm(apc_wc.strings.confirm_full_update)) {
            return;
        }
        handleMetaBoxAction($(this), "full_update");
    });
    
    // Use SEO title handler
    $(".apc-use-title").on("click", function() {
        var newTitle = $(this).data("title");
        $("#title").val(newTitle);
        alert("Заглавието е зададено! Не забравяйте да запазите продукта.");
    });
    
    function handleMetaBoxAction($btn, action) {
        var productId = $btn.data("product-id");
        var originalText = $btn.text();
        var $status = $("#apc-action-status-" + productId);
        
        $btn.prop("disabled", true).text(apc_wc.strings.generating);
        $status.removeClass("success error").hide();
        
        var ajaxData = {
            action: "apc_update_product_ai",
            nonce: apc_wc.nonce,
            product_id: productId
        };
        
        // Set specific options based on action
        switch (action) {
            case "generate_description":
                ajaxData.update_description = 1;
                break;
            case "generate_features":
                ajaxData.update_features = 1;
                break;
            case "search_images":
                ajaxData.update_images = 1;
                break;
            case "full_update":
                ajaxData.update_description = 1;
                ajaxData.update_features = 1;
                ajaxData.update_images = 1;
                break;
        }
        
        $.post(apc_wc.ajax_url, ajaxData)
        .done(function(response) {
            if (response.success) {
                $status.addClass("success").html("✅ " + response.data.message).show();
                
                // Reload specific content if needed
                if (action === "generate_description" && response.data.description) {
                    if (typeof tinymce !== "undefined" && tinymce.get("content")) {
                        tinymce.get("content").setContent(response.data.description);
                    }
                }
                
                // Reload page after 2 seconds for full update
                if (action === "full_update") {
                    setTimeout(function() {
                        location.reload();
                    }, 2000);
                }
                
            } else {
                $status.addClass("error").html("❌ " + response.data.message).show();
            }
        })
        .fail(function() {
            $status.addClass("error").html("❌ Възникна грешка при заявката").show();
        })
        .always(function() {
            $btn.prop("disabled", false).text(originalText);
        });
    }
    
    // Add loading overlay for bulk actions
    $("select[name=action], select[name=action2]").on("change", function() {
        var action = $(this).val();
        if (action.startsWith("apc_")) {
            $(this).closest("form").on("submit", function() {
                $("body").append("<div id=\"apc-loading-overlay\" style=\"position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 9999; display: flex; align-items: center; justify-content: center; color: white; font-size: 18px;\">🤖 Обработка на продукти с AI...</div>");
            });
        }
    });
});
        