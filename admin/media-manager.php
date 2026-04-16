<?php
/**
 * Media Manager - إدارة الصور والفيديوهات
 * 
 * نظام إدارة شامل للصور والفيديوهات من Dashboard
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Register Custom Post Type for Media
 */
function ep_register_media_post_type() {
    $labels = array(
        'name'                  => 'إدارة الصور والفيديوهات',
        'singular_name'         => 'صورة/فيديو',
        'menu_name'             => 'إدارة الوسائط',
        'add_new'               => 'إضافة جديد',
        'add_new_item'          => 'إضافة صورة/فيديو جديد',
        'edit_item'             => 'تعديل',
        'new_item'              => 'جديد',
        'view_item'             => 'عرض',
        'search_items'          => 'بحث',
        'not_found'             => 'لا توجد نتائج',
        'not_found_in_trash'    => 'لا توجد في المهملات',
    );

    $args = array(
        'labels'                => $labels,
        'public'                => false,
        'show_ui'               => false,
        'show_in_menu'          => false,
        'menu_icon'             => 'dashicons-images-alt2',
        'menu_position'         => 30,
        'capability_type'       => 'post',
        'hierarchical'          => false,
        'supports'              => array('title', 'thumbnail'),
        'has_archive'           => false,
        'rewrite'               => false,
        'query_var'             => false,
    );

    register_post_type('ep_media', $args);
}
add_action('init', 'ep_register_media_post_type');

/**
 * Add Meta Boxes for Media
 */
function ep_add_media_meta_boxes() {
    add_meta_box(
        'ep_media_details',
        'تفاصيل الوسائط',
        'ep_media_details_callback',
        'ep_media',
        'normal',
        'high'
    );

    add_meta_box(
        'ep_media_file',
        'الملف',
        'ep_media_file_callback',
        'ep_media',
        'side',
        'high'
    );

    add_meta_box(
        'ep_media_category',
        'التصنيف والموقع',
        'ep_media_category_callback',
        'ep_media',
        'side',
        'default'
    );
}
add_action('add_meta_boxes', 'ep_add_media_meta_boxes');

/**
 * Media Details Meta Box Callback
 */
function ep_media_details_callback($post) {
    wp_nonce_field('ep_media_save', 'ep_media_nonce');
    
    $media_type = get_post_meta($post->ID, '_ep_media_type', true);
    $media_url = get_post_meta($post->ID, '_ep_media_url', true);
    $media_file = get_post_meta($post->ID, '_ep_media_file', true);
    $description = get_post_meta($post->ID, '_ep_media_description', true);
    $alt_text = get_post_meta($post->ID, '_ep_media_alt', true);
    $media_folder = get_post_meta($post->ID, '_ep_media_folder', true);
    $copy_success = get_post_meta($post->ID, '_ep_media_copy_success', true);
    
    // Show success message if file was copied
    if ($copy_success === 'yes') {
        echo '<div class="notice notice-success inline" style="margin: 10px 0;"><p><strong>✓ تم نسخ الملف إلى المجلد بنجاح!</strong></p></div>';
        delete_post_meta($post->ID, '_ep_media_copy_success');
    }
    
    // Show current file location
    if ($media_folder && $media_url) {
        $file_path = get_template_directory() . '/assets/images/' . $media_folder . '/' . basename(parse_url($media_url, PHP_URL_PATH));
        if (file_exists($file_path)) {
            echo '<div class="notice notice-info inline" style="margin: 10px 0;"><p><strong>موقع الملف:</strong> assets/images/' . esc_html($media_folder) . '/</p></div>';
        }
    }
    
    ?>
    <table class="form-table">
        <tr>
            <th><label for="ep_media_type">نوع الوسائط</label></th>
            <td>
                <select name="ep_media_type" id="ep_media_type" style="width: 100%;">
                    <option value="image" <?php selected($media_type, 'image'); ?>>صورة</option>
                    <option value="video" <?php selected($media_type, 'video'); ?>>فيديو</option>
                </select>
            </td>
        </tr>
        <tr>
            <th><label for="ep_media_file">رفع ملف</label></th>
            <td>
                <input type="hidden" name="ep_media_file" id="ep_media_file" value="<?php echo esc_attr($media_file); ?>">
                <button type="button" class="button" id="ep_upload_media_btn">اختر ملف</button>
                <button type="button" class="button" id="ep_remove_media_btn" style="display: <?php echo $media_file ? 'inline-block' : 'none'; ?>;">إزالة</button>
                <div id="ep_media_preview" style="margin-top: 15px;">
                    <?php if ($media_file): ?>
                        <?php if ($media_type === 'video'): ?>
                            <video controls style="max-width: 100%; max-height: 300px;">
                                <source src="<?php echo esc_url(wp_get_attachment_url($media_file)); ?>" type="video/mp4">
                            </video>
                        <?php else: ?>
                            <?php echo wp_get_attachment_image($media_file, 'medium'); ?>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </td>
        </tr>
        <tr>
            <th><label for="ep_media_url">أو رابط URL</label></th>
            <td>
                <input type="url" name="ep_media_url" id="ep_media_url" value="<?php echo esc_attr($media_url); ?>" class="regular-text" placeholder="https://example.com/image.jpg">
                <p class="description">يمكنك إدخال رابط مباشر للصورة أو الفيديو</p>
            </td>
        </tr>
        <tr>
            <th><label for="ep_media_alt">نص بديل (Alt Text)</label></th>
            <td>
                <input type="text" name="ep_media_alt" id="ep_media_alt" value="<?php echo esc_attr($alt_text); ?>" class="regular-text" placeholder="وصف الصورة">
            </td>
        </tr>
        <tr>
            <th><label for="ep_media_description">الوصف</label></th>
            <td>
                <textarea name="ep_media_description" id="ep_media_description" rows="4" class="large-text"><?php echo esc_textarea($description); ?></textarea>
            </td>
        </tr>
    </table>
    
    <script>
    jQuery(document).ready(function($) {
        var mediaUploader;
        
        $('#ep_upload_media_btn').on('click', function(e) {
            e.preventDefault();
            
            if (mediaUploader) {
                mediaUploader.open();
                return;
            }
            
            mediaUploader = wp.media({
                title: 'اختر ملف',
                button: {
                    text: 'استخدام هذا الملف'
                },
                multiple: false,
                library: {
                    type: $('#ep_media_type').val() === 'video' ? 'video' : 'image'
                }
            });
            
            mediaUploader.on('select', function() {
                var attachment = mediaUploader.state().get('selection').first().toJSON();
                $('#ep_media_file').val(attachment.id);
                $('#ep_media_url').val(attachment.url);
                $('#ep_remove_media_btn').show();
                
                var preview = '';
                if (attachment.type === 'video') {
                    preview = '<video controls style="max-width: 100%; max-height: 300px;"><source src="' + attachment.url + '" type="video/mp4"></video>';
                } else {
                    preview = '<img src="' + attachment.url + '" style="max-width: 100%; max-height: 300px;">';
                }
                $('#ep_media_preview').html(preview);
            });
            
            mediaUploader.open();
        });
        
        $('#ep_remove_media_btn').on('click', function() {
            $('#ep_media_file').val('');
            $('#ep_media_url').val('');
            $('#ep_media_preview').html('');
            $(this).hide();
        });
        
        $('#ep_media_type').on('change', function() {
            if ($(this).val() === 'video') {
                $('#ep_media_preview video').show();
                $('#ep_media_preview img').hide();
            } else {
                $('#ep_media_preview video').hide();
                $('#ep_media_preview img').show();
            }
        });
    });
    </script>
    <?php
}

/**
 * Media File Meta Box Callback
 */
function ep_media_file_callback($post) {
    $media_file = get_post_meta($post->ID, '_ep_media_file', true);
    $media_url = get_post_meta($post->ID, '_ep_media_url', true);
    
    if ($media_file) {
        $file_url = wp_get_attachment_url($media_file);
        echo '<p><strong>الملف المرفوع:</strong></p>';
        echo '<p><a href="' . esc_url($file_url) . '" target="_blank">عرض الملف</a></p>';
    } elseif ($media_url) {
        echo '<p><strong>الرابط:</strong></p>';
        echo '<p><a href="' . esc_url($media_url) . '" target="_blank">' . esc_html($media_url) . '</a></p>';
    } else {
        echo '<p>لم يتم رفع ملف بعد</p>';
    }
}

/**
 * Media Category Meta Box Callback
 */
function ep_media_category_callback($post) {
    // nonce already added in ep_media_details_callback - don't add again
    
    $category = get_post_meta($post->ID, '_ep_media_category', true);
    $folder = get_post_meta($post->ID, '_ep_media_folder', true);
    $page_assignment = get_post_meta($post->ID, '_ep_media_page_assignment', true);
    $display_order = get_post_meta($post->ID, '_ep_media_display_order', true);
    
    // Get available folders
    $base_dir = get_template_directory() . '/assets/images/';
    $folders = array();
    if (is_dir($base_dir)) {
        $dirs = glob($base_dir . '*', GLOB_ONLYDIR);
        foreach ($dirs as $dir) {
            $folders[] = basename($dir);
        }
    }
    
    ?>
    <table class="form-table">
        <tr>
            <th><label for="ep_media_category">التصنيف</label></th>
            <td>
                <select name="ep_media_category" id="ep_media_category" style="width: 100%;">
                    <option value="">-- اختر --</option>
                    <option value="jars" <?php selected($category, 'jars'); ?>>البرطمانات</option>
                    <option value="covers" <?php selected($category, 'covers'); ?>>الأغطية</option>
                    <option value="slider" <?php selected($category, 'slider'); ?>>السلايدر</option>
                    <option value="products" <?php selected($category, 'products'); ?>>المنتجات</option>
                    <option value="general" <?php selected($category, 'general'); ?>>عام</option>
                </select>
            </td>
        </tr>
        <tr>
            <th><label for="ep_media_folder">المجلد</label></th>
            <td>
                <select name="ep_media_folder" id="ep_media_folder" style="width: 100%;">
                    <option value="">-- اختر --</option>
                    <?php foreach ($folders as $folder_name): ?>
                        <option value="<?php echo esc_attr($folder_name); ?>" <?php selected($folder, $folder_name); ?>>
                            <?php echo esc_html($folder_name); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <p class="description">المجلد داخل assets/images/</p>
            </td>
        </tr>
        <tr>
            <th><label for="ep_media_page_assignment">الصفحة</label></th>
            <td>
                <?php
                $pages = get_pages();
                ?>
                <select name="ep_media_page_assignment" id="ep_media_page_assignment" style="width: 100%;">
                    <option value="">-- جميع الصفحات --</option>
                    <?php foreach ($pages as $page): ?>
                        <option value="<?php echo esc_attr($page->ID); ?>" <?php selected($page_assignment, $page->ID); ?>>
                            <?php echo esc_html($page->post_title); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </td>
        </tr>
        <tr>
            <th><label for="ep_media_display_order">ترتيب العرض</label></th>
            <td>
                <input type="number" name="ep_media_display_order" id="ep_media_display_order" value="<?php echo esc_attr($display_order ?: 0); ?>" min="0" style="width: 100%;">
                <p class="description">رقم أقل = يظهر أولاً</p>
            </td>
        </tr>
    </table>
    <?php
}

/**
 * Save Media Meta Data
 */
function ep_save_media_meta($post_id) {
    if (!isset($_POST['ep_media_nonce']) || !wp_verify_nonce($_POST['ep_media_nonce'], 'ep_media_save')) {
        return;
    }

    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    if (get_post_type($post_id) !== 'ep_media') {
        return;
    }

    // Save meta fields
    $fields = array(
        '_ep_media_type',
        '_ep_media_file',
        '_ep_media_url',
        '_ep_media_alt',
        '_ep_media_description',
        '_ep_media_category',
        '_ep_media_folder',
        '_ep_media_page_assignment',
        '_ep_media_display_order',
    );

    $old_folder = get_post_meta($post_id, '_ep_media_folder', true);
    $old_file = get_post_meta($post_id, '_ep_media_file', true);
    $old_url = get_post_meta($post_id, '_ep_media_url', true);
    
    foreach ($fields as $field) {
        if (isset($_POST[$field])) {
            $value = sanitize_text_field($_POST[$field]);
            if ($field === '_ep_media_url') {
                $value = esc_url_raw($_POST[$field]);
            } elseif ($field === '_ep_media_description') {
                $value = sanitize_textarea_field($_POST[$field]);
            }
            update_post_meta($post_id, $field, $value);
        } else {
            delete_post_meta($post_id, $field);
        }
    }
    
    // Get new values
    $new_folder = isset($_POST['ep_media_folder']) ? sanitize_text_field($_POST['ep_media_folder']) : '';
    $new_file = isset($_POST['ep_media_file']) ? intval($_POST['ep_media_file']) : 0;
    $new_url = isset($_POST['ep_media_url']) ? esc_url_raw($_POST['ep_media_url']) : '';
    
    // Set featured image if media file is set
    if ($new_file) {
        set_post_thumbnail($post_id, $new_file);
    }
    
    // Copy file to specified folder if folder is set and file is uploaded
    if (!empty($new_folder) && $new_file) {
        $copied = ep_copy_media_to_folder($post_id, $new_file, $new_folder);
        if ($copied) {
            // Store success message
            add_post_meta($post_id, '_ep_media_copy_success', 'yes', true);
        }
    }
    
    // Also handle URL uploads - download and save to folder
    if (!empty($new_folder) && !empty($new_url) && !$new_file) {
        $downloaded = ep_download_media_to_folder($post_id, $new_url, $new_folder);
        if ($downloaded) {
            add_post_meta($post_id, '_ep_media_copy_success', 'yes', true);
        }
    }
    
    // If folder changed, copy file to new folder (old file remains)
    if (!empty($new_folder) && $old_folder !== $new_folder && ($new_file || !empty($new_url))) {
        // Copy to new folder (old file remains in old folder)
        if ($new_file) {
            ep_copy_media_to_folder($post_id, $new_file, $new_folder);
        } elseif (!empty($new_url)) {
            ep_download_media_to_folder($post_id, $new_url, $new_folder);
        }
    }
}
add_action('save_post', 'ep_save_media_meta');

/**
 * Add custom columns to Media list
 */
function ep_media_custom_columns($columns) {
    $new_columns = array();
    $new_columns['cb'] = $columns['cb'];
    $new_columns['title'] = 'العنوان';
    $new_columns['ep_media_type'] = 'النوع';
    $new_columns['ep_media_category'] = 'التصنيف';
    $new_columns['ep_media_folder'] = 'المجلد';
    $new_columns['ep_media_preview'] = 'معاينة';
    $new_columns['date'] = $columns['date'];
    return $new_columns;
}
add_filter('manage_ep_media_posts_columns', 'ep_media_custom_columns');

/**
 * Display custom column content
 */
function ep_media_custom_column_content($column, $post_id) {
    switch ($column) {
        case 'ep_media_type':
            $type = get_post_meta($post_id, '_ep_media_type', true);
            echo esc_html($type === 'video' ? 'فيديو' : 'صورة');
            break;
            
        case 'ep_media_category':
            $category = get_post_meta($post_id, '_ep_media_category', true);
            echo esc_html($category ?: '—');
            break;
            
        case 'ep_media_folder':
            $folder = get_post_meta($post_id, '_ep_media_folder', true);
            echo esc_html($folder ?: '—');
            break;
            
        case 'ep_media_preview':
            $media_file = get_post_meta($post_id, '_ep_media_file', true);
            $media_url = get_post_meta($post_id, '_ep_media_url', true);
            $media_type = get_post_meta($post_id, '_ep_media_type', true);
            
            if ($media_file) {
                if ($media_type === 'video') {
                    $url = wp_get_attachment_url($media_file);
                    echo '<video width="100" height="60" controls><source src="' . esc_url($url) . '"></video>';
                } else {
                    echo get_the_post_thumbnail($post_id, array(100, 60));
                }
            } elseif ($media_url) {
                if ($media_type === 'video') {
                    echo '<video width="100" height="60" controls><source src="' . esc_url($media_url) . '"></video>';
                } else {
                    echo '<img src="' . esc_url($media_url) . '" width="100" height="60" style="object-fit: cover;">';
                }
            } else {
                echo '—';
            }
            break;
    }
}
add_action('manage_ep_media_posts_custom_column', 'ep_media_custom_column_content', 10, 2);

/**
 * Make columns sortable
 */
function ep_media_sortable_columns($columns) {
    $columns['ep_media_type'] = 'ep_media_type';
    $columns['ep_media_category'] = 'ep_media_category';
    return $columns;
}
add_filter('manage_edit-ep_media_sortable_columns', 'ep_media_sortable_columns');

/**
 * Helper function to get media by category
 */
function ep_get_media_by_category($category, $limit = -1) {
    $args = array(
        'post_type' => 'ep_media',
        'posts_per_page' => $limit,
        'meta_query' => array(
            array(
                'key' => '_ep_media_category',
                'value' => $category,
                'compare' => '='
            )
        ),
        'meta_key' => '_ep_media_display_order',
        'orderby' => 'meta_value_num',
        'order' => 'ASC'
    );
    
    return get_posts($args);
}

/**
 * Helper function to get media URL
 */
function ep_get_media_url($post_id) {
    $media_file = get_post_meta($post_id, '_ep_media_file', true);
    $media_url = get_post_meta($post_id, '_ep_media_url', true);
    
    if ($media_file) {
        return wp_get_attachment_url($media_file);
    } elseif ($media_url) {
        return $media_url;
    }
    
    return '';
}

/**
 * Copy media file to specified folder
 */
function ep_copy_media_to_folder($post_id, $attachment_id, $folder_name) {
    if (!$attachment_id || !$folder_name) {
        return false;
    }
    
    $file_path = get_attached_file($attachment_id);
    if (!file_exists($file_path)) {
        return false;
    }
    
    // Sanitize folder name
    $folder_name = sanitize_file_name($folder_name);
    
    // Create folder if doesn't exist
    $target_dir = get_template_directory() . '/assets/images/' . $folder_name . '/';
    if (!is_dir($target_dir)) {
        if (!wp_mkdir_p($target_dir)) {
            return false;
        }
    }
    
    // Check if directory is writable
    if (!is_writable($target_dir)) {
        @chmod($target_dir, 0755);
        if (!is_writable($target_dir)) {
            return false;
        }
    }
    
    // Get file name and sanitize it
    $filename = basename($file_path);
    $filename = sanitize_file_name($filename);
    
    // Check if file already exists
    $target_path = $target_dir . $filename;
    if (file_exists($target_path)) {
        // Add timestamp to make it unique
        $path_info = pathinfo($filename);
        $extension = isset($path_info['extension']) ? $path_info['extension'] : 'jpg';
        $filename = $path_info['filename'] . '_' . time() . '.' . $extension;
        $target_path = $target_dir . $filename;
    }
    
    // Copy file
    if (@copy($file_path, $target_path)) {
        // Update URL to point to new location
        $new_url = get_template_directory_uri() . '/assets/images/' . rawurlencode($folder_name) . '/' . rawurlencode($filename);
        update_post_meta($post_id, '_ep_media_url', $new_url);
        update_post_meta($post_id, '_ep_media_file', $attachment_id); // Keep attachment ID for reference
        
        return true;
    }
    
    return false;
}

/**
 * Download media from URL and save to folder
 */
function ep_download_media_to_folder($post_id, $url, $folder_name) {
    if (!$url || !$folder_name) {
        return false;
    }
    
    // Validate URL
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return false;
    }
    
    // Sanitize folder name
    $folder_name = sanitize_file_name($folder_name);
    
    // Create folder if doesn't exist
    $target_dir = get_template_directory() . '/assets/images/' . $folder_name . '/';
    if (!is_dir($target_dir)) {
        if (!wp_mkdir_p($target_dir)) {
            return false;
        }
    }
    
    // Check if directory is writable
    if (!is_writable($target_dir)) {
        @chmod($target_dir, 0755);
        if (!is_writable($target_dir)) {
            return false;
        }
    }
    
    // Get file name from URL
    $url_path = parse_url($url, PHP_URL_PATH);
    $filename = basename($url_path);
    $filename = sanitize_file_name($filename);
    
    // If no filename in URL, generate one
    if (empty($filename) || !preg_match('/\.(jpg|jpeg|png|gif|webp|mp4|mov|avi)$/i', $filename)) {
        $extension = 'jpg';
        if (stripos($url, '.png') !== false) $extension = 'png';
        elseif (stripos($url, '.gif') !== false) $extension = 'gif';
        elseif (stripos($url, '.webp') !== false) $extension = 'webp';
        elseif (stripos($url, '.mp4') !== false) $extension = 'mp4';
        $filename = 'image_' . time() . '.' . $extension;
    }
    
    // Check if file already exists
    $target_path = $target_dir . $filename;
    if (file_exists($target_path)) {
        $path_info = pathinfo($filename);
        $extension = isset($path_info['extension']) ? $path_info['extension'] : 'jpg';
        $filename = $path_info['filename'] . '_' . time() . '.' . $extension;
        $target_path = $target_dir . $filename;
    }
    
    // Download file
    $response = wp_remote_get($url, array(
        'timeout' => 30,
        'sslverify' => false,
        'redirection' => 5
    ));
    
    if (is_wp_error($response)) {
        return false;
    }
    
    $file_content = wp_remote_retrieve_body($response);
    if (empty($file_content)) {
        return false;
    }
    
    // Save file
    if (@file_put_contents($target_path, $file_content)) {
        // Update URL to point to new location
        $new_url = get_template_directory_uri() . '/assets/images/' . rawurlencode($folder_name) . '/' . rawurlencode($filename);
        update_post_meta($post_id, '_ep_media_url', $new_url);
        
        return true;
    }
    
    return false;
}
