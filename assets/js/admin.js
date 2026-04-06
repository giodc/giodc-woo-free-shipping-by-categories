(function($) {
    'use strict';

    $(document).ready(function() {
        
        $('#giodc-wfsbc-rule-form').on('submit', function(e) {
            e.preventDefault();
            
            var $form = $(this);
            var data = $form.serialize();
            data += '&action=giodc_wfsbc_save_rule';
            
            $.ajax({
                url: giodc_wfsbc.ajax_url,
                type: 'POST',
                data: data,
                success: function(response) {
                    if (response.success) {
                        showNotice('Rule saved successfully!', 'success');
                        setTimeout(function() {
                            location.reload();
                        }, 500);
                    } else {
                        showNotice(response.data || 'Error saving rule.', 'error');
                    }
                },
                error: function(xhr, status, error) {
                    showNotice('Server error: ' + error, 'error');
                    console.log(xhr.responseText);
                }
            });
        });

        $('.giodc-wfsbc-edit').on('click', function() {
            var $row = $(this).closest('tr');
            var rule = $row.data('rule');
            
            if (rule) {
                $('#rule_id').val(rule.id);
                $('#shipping_method_id').val(rule.shipping_method_id);
                
                var catIds = JSON.parse(rule.category_ids);
                $('#category_ids').val(catIds);
                
                $('#cart_threshold').val(rule.cart_threshold);
                $('#apply_to_children').prop('checked', rule.apply_to_children == 1);
                $('#active').prop('checked', rule.active == 1);
                
                $('html, body').animate({
                    scrollTop: $('#giodc-wfsbc-rule-form').offset().top - 50
                }, 300);
            }
        });

        $('.giodc-wfsbc-delete').on('click', function() {
            if (!confirm('Are you sure you want to delete this rule?')) {
                return;
            }
            
            var id = $(this).data('id');
            
            $.ajax({
                url: giodc_wfsbc.ajax_url,
                type: 'POST',
                data: {
                    action: 'giodc_wfsbc_delete_rule',
                    id: id,
                    nonce: giodc_wfsbc.nonce
                },
                success: function(response) {
                    if (response.success) {
                        showNotice('Rule deleted successfully!', 'success');
                        setTimeout(function() {
                            location.reload();
                        }, 500);
                    } else {
                        showNotice(response.data || 'Error deleting rule.', 'error');
                    }
                },
                error: function() {
                    showNotice('Server error. Please try again.', 'error');
                }
            });
        });

        $('#giodc-wfsbc-reset').on('click', function() {
            $('#giodc-wfsbc-rule-form')[0].reset();
            $('#rule_id').val('');
        });

        function showNotice(message, type) {
            var $notice = $('<div class="giodc-wfsbc-notice ' + type + '">' + message + '</div>');
            $('.giodc-wfsbc-wrap').prepend($notice);
            
            setTimeout(function() {
                $notice.fadeOut(function() {
                    $(this).remove();
                });
            }, 3000);
        }
    });

})(jQuery);
