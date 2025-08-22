jQuery(document).ready(function($) {
    "use strict";
    
    // Test API button
    $("#apc-test-api").on("click", function() {
        var $btn = $(this);
        var originalText = $btn.text();
        
        $btn.prop("disabled", true).text("Тества...");
        
        $.post(apc_ajax.ajax_url, {
            action: "apc_test_api",
            nonce: apc_ajax.nonce
        })
        .done(function(response) {
            if (response.success) {
                $("#api-test-result").html("<span style=\"color: green;\">✓ " + response.data.message + "</span>");
            } else {
                $("#api-test-result").html("<span style=\"color: red;\">✗ " + response.data.message + "</span>");
            }
        })
        .fail(function() {
            $("#api-test-result").html("<span style=\"color: red;\">✗ Тестът неуспешен</span>");
        })
        .always(function() {
            $btn.prop("disabled", false).text(originalText);
        });
    });
    
    // Generate description
    $("#apc-generate-description").on("click", function() {
        var $btn = $(this);
        var productName = $("#product_name").val() || $("#title").val();
        
        if (!productName) {
            alert("Името на продукта е задължително");
            return;
        }
        
        $btn.prop("disabled", true).text("Генерира...");
        
        $.post(apc_ajax.ajax_url, {
            action: "apc_generate_description",
            nonce: apc_ajax.nonce,
            product_name: productName
        })
        .done(function(response) {
            if (response.success) {
                $("#description-preview").html("<div style=\"background: #f9f9f9; padding: 15px; border: 1px solid #ddd; margin: 10px 0;\">" + response.data.description + "</div>");
                alert("Описанието е генерирано успешно!");
            } else {
                alert("Грешка: " + response.data.message);
            }
        })
        .fail(function() {
            alert("Неуспешно генериране на описание");
        })
        .always(function() {
            $btn.prop("disabled", false).text("Генерирай описание");
        });
    });
    
    // Create product
    $("#apc-create-product").on("click", function() {
        var $btn = $(this);
        var productName = $("#product_name").val();
        
        if (!productName) {
            alert("Името на продукта е задължително");
            return;
        }
        
        $btn.prop("disabled", true).text("Създава...");
        
        $.post(apc_ajax.ajax_url, {
            action: "apc_create_product",
            nonce: apc_ajax.nonce,
            product_name: productName,
            generate_description: $("#generate_description").is(":checked") ? 1 : 0,
            search_image: $("#search_image").is(":checked") ? 1 : 0,
            auto_publish: $("#auto_publish").is(":checked") ? 1 : 0,
            product_category: $("#product_category").val(),
            product_price: $("#product_price").val()
        })
        .done(function(response) {
            if (response.success) {
                alert("Продуктът е създаден успешно!");
                if (response.data.edit_url) {
                    window.location.href = response.data.edit_url;
                }
            } else {
                alert("Грешка: " + response.data.message);
            }
        })
        .fail(function() {
            alert("Неуспешно създаване на продукт");
        })
        .always(function() {
            $btn.prop("disabled", false).text("Създай продукт");
        });
    });
});