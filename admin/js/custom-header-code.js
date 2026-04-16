/**
 * Custom Header Code Manager JavaScript
 * منطق إدارة الأكواد المخصصة
 */

(function($) {
    'use strict';
    
    $(document).ready(function() {
        const $form = $('#epCustomHeaderCodeForm');
        const $textarea = $('#epHeaderCode');
        const $saveBtn = $('.ep-save-btn');
        const $previewBtn = $('#epPreviewBtn');
        const $clearBtn = $('#epClearBtn');
        
        // Save form
        $form.on('submit', function(e) {
            e.preventDefault();
            
            const code = $textarea.val().trim();
            
            // Show loading state
            const originalText = $saveBtn.html();
            $saveBtn.prop('disabled', true).html('<span class="spinner is-active" style="float: none; margin: 0;"></span> جاري الحفظ...');
            
            $.ajax({
                url: epCustomHeaderCode.ajax_url,
                type: 'POST',
                data: {
                    action: 'ep_save_custom_header_code',
                    nonce: epCustomHeaderCode.nonce,
                    code: code
                },
                success: function(response) {
                    if (response.success) {
                        showSuccessMessage('تم حفظ الكود بنجاح!');
                    } else {
                        showErrorMessage(response.data && response.data.message ? response.data.message : 'حدث خطأ أثناء الحفظ');
                    }
                },
                error: function() {
                    showErrorMessage('حدث خطأ أثناء الحفظ. يرجى المحاولة مرة أخرى.');
                },
                complete: function() {
                    $saveBtn.prop('disabled', false).html(originalText);
                }
            });
        });
        
        // Preview code
        $previewBtn.on('click', function() {
            const code = $textarea.val().trim();
            
            if (!code) {
                alert('لا يوجد كود للمعاينة');
                return;
            }
            
            showPreviewModal(code);
        });
        
        // Clear code
        $clearBtn.on('click', function() {
            if (confirm('هل أنت متأكد من مسح الكود؟')) {
                $textarea.val('');
                showSuccessMessage('تم مسح الكود');
            }
        });
        
        // Copy example buttons
        $('.ep-copy-example-btn').on('click', function() {
            const $btn = $(this);
            const exampleType = $btn.data('example');
            const $pre = $btn.closest('.ep-example-card').find('pre code');
            const code = $pre.text();
            
            // Copy to clipboard
            if (navigator.clipboard) {
                navigator.clipboard.writeText(code).then(function() {
                    const originalText = $btn.text();
                    $btn.text('تم النسخ!');
                    setTimeout(function() {
                        $btn.text(originalText);
                    }, 2000);
                });
            } else {
                // Fallback for older browsers
                const textarea = document.createElement('textarea');
                textarea.value = code;
                textarea.style.position = 'fixed';
                textarea.style.opacity = '0';
                document.body.appendChild(textarea);
                textarea.select();
                document.execCommand('copy');
                document.body.removeChild(textarea);
                
                const originalText = $btn.text();
                $btn.text('تم النسخ!');
                setTimeout(function() {
                    $btn.text(originalText);
                }, 2000);
            }
            
            // Optionally paste into textarea
            if (confirm('هل تريد لصق المثال في حقل الكود؟')) {
                $textarea.val(code).focus();
            }
        });
        
        /**
         * Show success message
         */
        function showSuccessMessage(message) {
            let $message = $('.ep-success-message');
            
            if ($message.length === 0) {
                $message = $('<div class="ep-success-message"></div>');
                $form.before($message);
            }
            
            $message.html('<strong>✓</strong> ' + message).addClass('show');
            
            setTimeout(function() {
                $message.removeClass('show');
            }, 3000);
        }
        
        /**
         * Show error message
         */
        function showErrorMessage(message) {
            alert('❌ ' + message);
        }
        
        /**
         * Show preview modal
         */
        function showPreviewModal(code) {
            let $modal = $('.ep-preview-modal');
            
            if ($modal.length === 0) {
                $modal = $('<div class="ep-preview-modal"><div class="ep-preview-content"><div class="ep-preview-header"><h3>معاينة الكود</h3><button class="ep-preview-close">&times;</button></div><div class="ep-preview-code"></div></div></div>');
                $('body').append($modal);
                
                // Close on button click
                $modal.find('.ep-preview-close').on('click', function() {
                    $modal.removeClass('show');
                });
                
                // Close on background click
                $modal.on('click', function(e) {
                    if ($(e.target).hasClass('ep-preview-modal')) {
                        $modal.removeClass('show');
                    }
                });
                
                // Close on ESC key
                $(document).on('keydown', function(e) {
                    if (e.key === 'Escape' && $modal.hasClass('show')) {
                        $modal.removeClass('show');
                    }
                });
            }
            
            $modal.find('.ep-preview-code').text(code);
            $modal.addClass('show');
        }
    });
    
})(jQuery);
