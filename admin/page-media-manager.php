<?php
/**
 * Page Media Manager - إدارة الصور والفيديوهات لكل صفحة
 * 
 * نظام إدارة الصور والفيديوهات لكل صفحة على حدة من Dashboard
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Add Media Meta Box to all pages
 */
function ep_add_page_media_meta_box() {
    add_meta_box(
        'ep_page_media',
        'إدارة الصور والفيديوهات',
        'ep_page_media_callback',
        'page',
        'normal',
        'high'
    );
}
add_action('add_meta_boxes', 'ep_add_page_media_meta_box');

/**
 * Page Media Meta Box Callback
 */
function ep_page_media_callback($post) {
    // Use post ID from global if available (for new posts)
    $current_post_id = isset($post->ID) ? $post->ID : (isset($_GET['post']) ? intval($_GET['post']) : 0);
    
    wp_nonce_field('ep_page_media_save', 'ep_page_media_nonce');
    
    $page_media = get_post_meta($current_post_id, '_ep_page_media', true);
    if (!is_array($page_media)) {
        $page_media = array();
    }
    
    ?>
    <div id="ep-page-media-manager">
        <p class="description">أضف الصور والفيديوهات الخاصة بهذه الصفحة. يمكنك رفع ملفات أو إدخال روابط URL.</p>
        
        <div id="ep-media-list" style="margin-top: 20px;">
            <?php if (!empty($page_media)): ?>
                <?php foreach ($page_media as $index => $media): ?>
                    <div class="ep-media-item" data-index="<?php echo $index; ?>" style="border: 1px solid #ddd; padding: 15px; margin-bottom: 15px; border-radius: 8px; background: #f9f9f9;">
                        <div style="display: flex; gap: 15px; align-items: flex-start;">
                            <div style="flex: 0 0 150px;">
                                <?php if ($media['type'] === 'video'): ?>
                                    <?php if ($media['file_id']): ?>
                                        <video controls style="width: 100%; max-height: 150px;">
                                            <source src="<?php echo esc_url(wp_get_attachment_url($media['file_id'])); ?>" type="video/mp4">
                                        </video>
                                    <?php elseif ($media['url']): ?>
                                        <video controls style="width: 100%; max-height: 150px;">
                                            <source src="<?php echo esc_url($media['url']); ?>" type="video/mp4">
                                        </video>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <?php if ($media['file_id']): ?>
                                        <?php echo wp_get_attachment_image($media['file_id'], 'medium', false, array('style' => 'max-width: 100%; height: auto;')); ?>
                                    <?php elseif ($media['url']): ?>
                                        <img src="<?php echo esc_url($media['url']); ?>" style="max-width: 100%; height: auto; max-height: 150px;" alt="">
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                            
                            <div style="flex: 1;">
                                <table class="form-table" style="margin: 0;">
                                    <tr>
                                        <th style="width: 120px;"><label>النوع</label></th>
                                        <td>
                                            <select name="ep_page_media[<?php echo $index; ?>][type]" class="ep-media-type" style="width: 200px;">
                                                <option value="image" <?php selected($media['type'], 'image'); ?>>صورة</option>
                                                <option value="video" <?php selected($media['type'], 'video'); ?>>فيديو</option>
                                            </select>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th><label>رفع ملف</label></th>
                                        <td>
                                            <input type="hidden" name="ep_page_media[<?php echo $index; ?>][file_id]" class="ep-media-file-id" value="<?php echo esc_attr($media['file_id'] ?? ''); ?>">
                                            <button type="button" class="button ep-upload-media-btn">اختر ملف</button>
                                            <button type="button" class="button ep-remove-media-btn" style="display: <?php echo !empty($media['file_id']) ? 'inline-block' : 'none'; ?>;">إزالة</button>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th><label>أو رابط URL</label></th>
                                        <td>
                                            <input type="url" name="ep_page_media[<?php echo $index; ?>][url]" class="regular-text ep-media-url" value="<?php echo esc_attr($media['url'] ?? ''); ?>" placeholder="https://example.com/image.jpg">
                                        </td>
                                    </tr>
                                    <tr>
                                        <th><label>العنوان</label></th>
                                        <td>
                                            <input type="text" name="ep_page_media[<?php echo $index; ?>][title]" class="regular-text" value="<?php echo esc_attr($media['title'] ?? ''); ?>" placeholder="عنوان الصورة">
                                        </td>
                                    </tr>
                                    <tr>
                                        <th><label>النص البديل</label></th>
                                        <td>
                                            <input type="text" name="ep_page_media[<?php echo $index; ?>][alt]" class="regular-text" value="<?php echo esc_attr($media['alt'] ?? ''); ?>" placeholder="وصف الصورة">
                                        </td>
                                    </tr>
                                    <tr>
                                        <th><label>الترتيب</label></th>
                                        <td>
                                            <input type="number" name="ep_page_media[<?php echo $index; ?>][order]" class="small-text" value="<?php echo esc_attr($media['order'] ?? $index); ?>" min="0">
                                        </td>
                                    </tr>
                                </table>
                            </div>
                            
                            <div style="flex: 0 0 auto;">
                                <button type="button" class="button ep-remove-item-btn" style="color: #b32d2e;">حذف</button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <button type="button" id="ep-add-media-item" class="button button-primary" style="margin-top: 15px;">+ إضافة صورة/فيديو جديد</button>
    </div>
    
    <script>
    jQuery(document).ready(function($) {
        var mediaUploader;
        var mediaIndex = <?php echo count($page_media); ?>;
        
        // Add new media item
        $('#ep-add-media-item').on('click', function() {
            var html = '<div class="ep-media-item" data-index="' + mediaIndex + '" style="border: 1px solid #ddd; padding: 15px; margin-bottom: 15px; border-radius: 8px; background: #f9f9f9;">' +
                '<div style="display: flex; gap: 15px; align-items: flex-start;">' +
                '<div style="flex: 0 0 150px; min-height: 150px; background: #f0f0f0; display: flex; align-items: center; justify-content: center; border-radius: 4px;">' +
                '<span style="color: #999;">معاينة</span>' +
                '</div>' +
                '<div style="flex: 1;">' +
                '<table class="form-table" style="margin: 0;">' +
                '<tr><th style="width: 120px;"><label>النوع</label></th>' +
                '<td><select name="ep_page_media[' + mediaIndex + '][type]" class="ep-media-type" style="width: 200px;">' +
                '<option value="image">صورة</option>' +
                '<option value="video">فيديو</option>' +
                '</select></td></tr>' +
                '<tr><th><label>رفع ملف</label></th>' +
                '<td><input type="hidden" name="ep_page_media[' + mediaIndex + '][file_id]" class="ep-media-file-id" value="">' +
                '<button type="button" class="button ep-upload-media-btn">اختر ملف</button> ' +
                '<button type="button" class="button ep-remove-media-btn" style="display: none;">إزالة</button></td></tr>' +
                '<tr><th><label>أو رابط URL</label></th>' +
                '<td><input type="url" name="ep_page_media[' + mediaIndex + '][url]" class="regular-text ep-media-url" value="" placeholder="https://example.com/image.jpg"></td></tr>' +
                '<tr><th><label>العنوان</label></th>' +
                '<td><input type="text" name="ep_page_media[' + mediaIndex + '][title]" class="regular-text" value="" placeholder="عنوان الصورة"></td></tr>' +
                '<tr><th><label>النص البديل</label></th>' +
                '<td><input type="text" name="ep_page_media[' + mediaIndex + '][alt]" class="regular-text" value="" placeholder="وصف الصورة"></td></tr>' +
                '<tr><th><label>الترتيب</label></th>' +
                '<td><input type="number" name="ep_page_media[' + mediaIndex + '][order]" class="small-text" value="' + mediaIndex + '" min="0"></td></tr>' +
                '</table></div>' +
                '<div style="flex: 0 0 auto;"><button type="button" class="button ep-remove-item-btn" style="color: #b32d2e;">حذف</button></div>' +
                '</div></div>';
            
            $('#ep-media-list').append(html);
            mediaIndex++;
        });
        
        // Upload media
        $(document).on('click', '.ep-upload-media-btn', function(e) {
            e.preventDefault();
            var $button = $(this);
            var $item = $button.closest('.ep-media-item');
            var $fileInput = $item.find('.ep-media-file-id');
            var $preview = $item.find('div[style*="flex: 0 0 150px"]');
            var mediaType = $item.find('.ep-media-type').val();
            
            if (mediaUploader) {
                mediaUploader.open();
                return;
            }
            
            mediaUploader = wp.media({
                title: 'اختر ملف',
                button: { text: 'استخدام هذا الملف' },
                multiple: false,
                library: {
                    type: mediaType === 'video' ? 'video' : 'image'
                }
            });
            
            mediaUploader.on('select', function() {
                var attachment = mediaUploader.state().get('selection').first().toJSON();
                $fileInput.val(attachment.id);
                $button.next('.ep-remove-media-btn').show();
                
                var preview = '';
                if (attachment.type === 'video') {
                    preview = '<video controls style="width: 100%; max-height: 150px;"><source src="' + attachment.url + '" type="video/mp4"></video>';
                } else {
                    preview = '<img src="' + attachment.url + '" style="max-width: 100%; height: auto; max-height: 150px;" alt="">';
                }
                $preview.html(preview);
            });
            
            mediaUploader.open();
        });
        
        // Remove media
        $(document).on('click', '.ep-remove-media-btn', function() {
            var $item = $(this).closest('.ep-media-item');
            $item.find('.ep-media-file-id').val('');
            $item.find('.ep-media-url').val('');
            $item.find('div[style*="flex: 0 0 150px"]').html('<span style="color: #999;">معاينة</span>');
            $(this).hide();
        });
        
        // Remove item
        $(document).on('click', '.ep-remove-item-btn', function() {
            if (confirm('هل أنت متأكد من حذف هذا العنصر؟')) {
                $(this).closest('.ep-media-item').remove();
            }
        });
        
        // Update preview when URL changes
        $(document).on('input', '.ep-media-url', function() {
            var $item = $(this).closest('.ep-media-item');
            var $preview = $item.find('div[style*="flex: 0 0 150px"]');
            var url = $(this).val();
            var mediaType = $item.find('.ep-media-type').val();
            
            if (url) {
                var preview = '';
                if (mediaType === 'video') {
                    preview = '<video controls style="width: 100%; max-height: 150px;"><source src="' + url + '" type="video/mp4"></video>';
                } else {
                    preview = '<img src="' + url + '" style="max-width: 100%; height: auto; max-height: 150px;" alt="" onerror="this.parentElement.innerHTML=\'<span style=\\\'color: #999;\\\'>خطأ في تحميل الصورة</span>\'">';
                }
                $preview.html(preview);
            } else {
                $preview.html('<span style="color: #999;">معاينة</span>');
            }
        });
    });
    </script>
    
    <style>
    .ep-media-item {
        transition: all 0.3s ease;
    }
    .ep-media-item:hover {
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }
    </style>
    <?php
}

/**
 * Save Page Media
 */
function ep_save_page_media($post_id) {
    // Skip autosave and revisions
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (wp_is_post_revision($post_id)) return;
    if (wp_is_post_autosave($post_id)) return;

    // Only for pages
    if (get_post_type($post_id) !== 'page') return;

    // Check nonce - if not present, this save wasn't from our meta box, preserve existing data
    if (!isset($_POST['ep_page_media_nonce']) || !wp_verify_nonce($_POST['ep_page_media_nonce'], 'ep_page_media_save')) {
        return;
    }

    // Check permissions
    if (!current_user_can('edit_post', $post_id)) return;

    // Process media data
    if (!isset($_POST['ep_page_media']) || !is_array($_POST['ep_page_media'])) {
        // Nonce verified but no media field = user cleared all items
        update_post_meta($post_id, '_ep_page_media', array());
        return;
    }

    $media = array();
    foreach ($_POST['ep_page_media'] as $item) {
        if (!is_array($item)) continue;

        $file_id = isset($item['file_id']) ? intval($item['file_id']) : 0;
        $url     = isset($item['url'])     ? esc_url_raw($item['url']) : '';

        // Skip empty items
        if (!$file_id && empty($url)) continue;

        $media[] = array(
            'type'    => sanitize_text_field($item['type']  ?? 'image'),
            'file_id' => $file_id,
            'url'     => $url,
            'title'   => sanitize_text_field($item['title'] ?? ''),
            'alt'     => sanitize_text_field($item['alt']   ?? ''),
            'order'   => isset($item['order']) ? intval($item['order']) : 0,
        );
    }

    // Sort by order
    usort($media, function($a, $b) { return $a['order'] - $b['order']; });

    update_post_meta($post_id, '_ep_page_media', $media);
}
add_action('save_post', 'ep_save_page_media', 10, 1);

/**
 * Helper function to get page media
 */
function ep_get_page_media($page_id) {
    $media = get_post_meta($page_id, '_ep_page_media', true);
    if (!is_array($media)) {
        return array();
    }
    return $media;
}

/**
 * Helper function to get page media URL
 */
function ep_get_page_media_url($media_item) {
    if (!empty($media_item['file_id'])) {
        return wp_get_attachment_url($media_item['file_id']);
    } elseif (!empty($media_item['url'])) {
        return $media_item['url'];
    }
    return '';
}