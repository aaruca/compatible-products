/**
 * Compatible Products Admin JavaScript
 */

(function($) {
    'use strict';

    // Test compatibility
    $('#compat-products-test-btn').on('click', function() {
        var $btn = $(this);
        var $results = $('#compat-products-test-results');
        var productId = $('#test-product-id').val();
        var limit = $('#test-limit').val();

        if (!productId) {
            alert('Please enter a product ID');
            return;
        }

        $btn.prop('disabled', true).text(compatProductsAdmin.strings.testing);
        $results.addClass('loading').html('');

        $.ajax({
            url: compatProductsAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'compat_products_test',
                nonce: compatProductsAdmin.nonce,
                product_id: productId,
                limit: limit
            },
            success: function(response) {
                $btn.prop('disabled', false).text('Test Compatibility');
                $results.removeClass('loading');

                if (response.success) {
                    renderTestResults(response.data, $results);
                } else {
                    $results.html('<div class="notice notice-error"><p>' + response.data.message + '</p></div>');
                }
            },
            error: function() {
                $btn.prop('disabled', false).text('Test Compatibility');
                $results.removeClass('loading').html('<div class="notice notice-error"><p>' + compatProductsAdmin.strings.error + '</p></div>');
            }
        });
    });

    // Render test results
    function renderTestResults(data, $container) {
        var html = '';

        // Source info
        html += '<div class="compat-products-source-info">';
        html += '<h4>Source Product: ' + escapeHtml(data.source.name) + ' (ID: ' + data.source.id + ')</h4>';
        html += '<p class="meta">';
        html += '<strong>Class:</strong> ' + data.source.class;
        if (data.source.caliber) {
            html += ' | <strong>Caliber:</strong> ' + data.source.caliber;
        }
        if (data.source.model) {
            html += ' | <strong>Model:</strong> ' + data.source.model;
        }
        html += '</p></div>';

        // Results
        if (data.results.length > 0) {
            html += '<table class="compat-products-results-table">';
            html += '<thead><tr>';
            html += '<th>ID</th>';
            html += '<th>Product Name</th>';
            html += '<th>Type</th>';
            html += '<th>Score</th>';
            html += '<th>Actions</th>';
            html += '</tr></thead><tbody>';

            data.results.forEach(function(item) {
                html += '<tr>';
                html += '<td>' + item.id + '</td>';
                html += '<td>' + escapeHtml(item.name) + '</td>';
                html += '<td><span class="compat-products-type-badge">' + item.type + '</span></td>';
                html += '<td><span class="compat-products-score">' + item.score + '</span></td>';
                html += '<td><a href="' + item.edit_url + '" target="_blank">Edit</a></td>';
                html += '</tr>';
            });

            html += '</tbody></table>';
        } else {
            html += '<div class="compat-products-no-results">';
            html += '<p>No compatible products found for this item.</p>';
            html += '<p><small>This could mean the product has no matching attributes, or all compatible products are out of stock.</small></p>';
            html += '</div>';
        }

        $container.html(html);
    }

    // Clear cache
    $('#compat-products-clear-cache').on('click', function() {
        var $btn = $(this);
        var $status = $('#compat-products-cache-status');

        $btn.prop('disabled', true).text(compatProductsAdmin.strings.clearing);

        $.ajax({
            url: compatProductsAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'compat_products_clear_cache',
                nonce: compatProductsAdmin.nonce
            },
            success: function(response) {
                $btn.prop('disabled', false).text('Clear All Cache');
                if (response.success) {
                    $status.text(response.data.message);
                    setTimeout(function() {
                        $status.text('');
                    }, 3000);
                } else {
                    $status.text(compatProductsAdmin.strings.error);
                }
            },
            error: function() {
                $btn.prop('disabled', false).text('Clear All Cache');
                $status.text(compatProductsAdmin.strings.error);
            }
        });
    });

    // Helper: Escape HTML
    function escapeHtml(text) {
        var div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

})(jQuery);
