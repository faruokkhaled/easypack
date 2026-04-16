<?php
/**
 * Images Manager - إدارة صور assets/images
 * 
 * نظام إدارة جميع الصور في مجلد assets/images من Dashboard
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Add Images Manager Meta Box to all pages (in sidebar)
 */
function ep_add_images_manager_meta_box($post_type = null, $post = null) {
    // Only add to pages
    if ($post_type && $post_type !== 'page') {
        return;
    }
    
    // Add to all pages - use 'side' for sidebar
    add_meta_box(
        'ep_images_manager',
        '📁 إدارة صور الموقع',
        'ep_images_manager_callback',
        'page',
        'side',
        'default'
    );
}
// Use priority 5 to ensure it loads early
add_action('add_meta_boxes', 'ep_add_images_manager_meta_box', 5);
add_action('add_meta_boxes_page', 'ep_add_images_manager_meta_box', 5);

/**
 * Force show the meta box by default (can't be hidden)
 */
function ep_force_show_images_manager_meta_box() {
    $user_id = get_current_user_id();
    if (!$user_id) {
        return;
    }
    
    $hidden = get_user_meta($user_id, 'metaboxhidden_page', true);
    
    if (!is_array($hidden)) {
        $hidden = array();
    }
    
    // Remove our meta box from hidden list if it exists
    $key = array_search('ep_images_manager', $hidden);
    if ($key !== false) {
        unset($hidden[$key]);
        update_user_meta($user_id, 'metaboxhidden_page', $hidden);
    }
}
add_action('admin_init', 'ep_force_show_images_manager_meta_box');

/**
 * Debug: Add admin notice to confirm meta box is registered
 */
function ep_images_manager_debug_notice() {
    $screen = get_current_screen();
    if ($screen && $screen->id === 'page') {
        // Uncomment the line below to see debug message
        // echo '<div class="notice notice-info"><p>Images Manager Meta Box should be visible in sidebar</p></div>';
    }
}
// Uncomment to enable debug
// add_action('admin_notices', 'ep_images_manager_debug_notice');

/**
 * Enqueue media scripts for images manager
 */
function ep_enqueue_images_manager_scripts($hook) {
    // Only load on post/page edit screens
    if (!in_array($hook, array('post.php', 'post-new.php', 'page.php', 'page-new.php'))) {
        return;
    }
    
    // Enqueue media library
    wp_enqueue_media();
    
    // Register and enqueue our custom script
    wp_register_script('ep-images-manager', '', array('jquery', 'media-upload', 'media-views'), '1.0.0', true);
    wp_enqueue_script('ep-images-manager');
    
    // Add inline script for images manager
    $nonce = wp_create_nonce('ep_upload_image');
    $script = '
    (function($) {
        "use strict";
        
        $(document).ready(function() {
            // Wait for wp.media to be available
            if (typeof wp === "undefined" || typeof wp.media === "undefined") {
                console.error("wp.media is not available");
                return;
            }
            
            var mediaUploader;
            
            $(document).on("click", "#ep-upload-image-btn", function(e) {
                e.preventDefault();
                
                // Check if wp.media is available
                if (typeof wp === "undefined" || typeof wp.media === "undefined") {
                    alert("✗ مكتبة Media غير متاحة. يرجى تحديث الصفحة.");
                    return;
                }
                
                var selectedFolder = $("#ep-upload-folder").val();
                
                if (mediaUploader) {
                    mediaUploader.open();
                    return;
                }
                
                try {
                    mediaUploader = wp.media({
                        title: "اختر صورة للرفع",
                        button: { text: "رفع الصورة" },
                        library: { type: "image" },
                        multiple: false
                    });
                    
                    mediaUploader.on("select", function() {
                        var attachment = mediaUploader.state().get("selection").first().toJSON();
                        
                        // Upload image to selected folder via AJAX
                        $.ajax({
                            url: ajaxurl,
                            type: "POST",
                            data: {
                                action: "ep_upload_image_to_folder",
                                nonce: "' . esc_js($nonce) . '",
                                attachment_id: attachment.id,
                                folder: selectedFolder
                            },
                            success: function(response) {
                                if (response.success) {
                                    alert("✓ تم رفع الصورة بنجاح!");
                                    location.reload();
                                } else {
                                    alert("✗ فشل رفع الصورة: " + (response.data || "خطأ غير معروف"));
                                }
                            },
                            error: function() {
                                alert("✗ حدث خطأ أثناء رفع الصورة");
                            }
                        });
                    });
                    
                    mediaUploader.open();
                } catch (error) {
                    console.error("Error initializing media uploader:", error);
                    alert("✗ حدث خطأ أثناء تهيئة رفع الصورة. يرجى تحديث الصفحة.");
                }
            });
        });
    })(jQuery);
    ';
    
    wp_add_inline_script('ep-images-manager', $script);
}
add_action('admin_enqueue_scripts', 'ep_enqueue_images_manager_scripts');

/**
 * Images Manager Meta Box Callback
 */
function ep_images_manager_callback($post) {
    // Ensure post object exists
    if (!$post) {
        return;
    }
    
    // Check if directory exists
    $images_dir = get_template_directory() . '/assets/images';
    $images_url = get_template_directory_uri() . '/assets/images';
    
    if (!is_dir($images_dir)) {
        echo '<div class="notice notice-error inline"><p><strong>⚠️ مجلد الصور غير موجود:</strong> ' . esc_html($images_dir) . '</p></div>';
        return;
    }
    
    wp_nonce_field('ep_images_manager_save', 'ep_images_manager_nonce');
    
    // Get saved image metadata for this page
    $saved_image_meta = get_post_meta($post->ID, '_ep_page_image_metadata', true);
    if (!is_array($saved_image_meta)) {
        $saved_image_meta = array();
    }
    
    // Get images linked to this specific page
    $page_folder_images = ep_get_page_folder_images($post, $images_dir);
    
    // Merge saved metadata with images
    if (!empty($page_folder_images)) {
        foreach ($page_folder_images as &$image) {
            $image_key = md5($image['path']);
            if (isset($saved_image_meta[$image_key])) {
                $image['title'] = $saved_image_meta[$image_key]['title'] ?? $image['name'];
                $image['alt'] = $saved_image_meta[$image_key]['alt'] ?? pathinfo($image['name'], PATHINFO_FILENAME);
                $image['description'] = $saved_image_meta[$image_key]['description'] ?? '';
                $image['order'] = $saved_image_meta[$image_key]['order'] ?? 0;
            } else {
                $image['title'] = $image['name'];
                $image['alt'] = pathinfo($image['name'], PATHINFO_FILENAME);
                $image['description'] = '';
                $image['order'] = 0;
            }
        }
    }
    
    // Group images by folder for display
    $all_images = array();
    if (!empty($page_folder_images)) {
        foreach ($page_folder_images as $image) {
            // Extract folder name from path
            $path_parts = explode('/', $image['path']);
            $folder_name = !empty($path_parts[0]) ? $path_parts[0] : 'root';
            
            if (!isset($all_images[$folder_name])) {
                $all_images[$folder_name] = array();
            }
            
            $all_images[$folder_name][] = $image;
        }
    }
    
    // If no page-specific images found, show all images (fallback)
    if (empty($all_images)) {
        $all_images = ep_get_all_images_recursive($images_dir, $images_url);
        $page_folder_images = array(); // Reset to show fallback message
    }
    
    // Handle delete action
    if (isset($_GET['ep_delete_image']) && isset($_GET['ep_nonce'])) {
        if (wp_verify_nonce($_GET['ep_nonce'], 'ep_delete_image')) {
            $image_path = sanitize_text_field($_GET['ep_delete_image']);
            $full_path = $images_dir . '/' . $image_path;
            
            if (file_exists($full_path) && strpos(realpath($full_path), realpath($images_dir)) === 0) {
                if (@unlink($full_path)) {
                    echo '<div class="notice notice-success inline"><p><strong>✓ تم حذف الصورة بنجاح!</strong></p></div>';
                    // Refresh page to update list
                    echo '<script>setTimeout(function(){ window.location.href = window.location.pathname + window.location.search.replace(/[&?]ep_delete_image=[^&]*/, "").replace(/[&?]ep_nonce=[^&]*/, ""); }, 1000);</script>';
                } else {
                    echo '<div class="notice notice-error inline"><p><strong>✗ فشل حذف الصورة. تحقق من الصلاحيات.</strong></p></div>';
                }
            }
        }
    }
    
    ?>
    <div id="ep-images-manager">
        <style>
            .ep-images-manager-container {
                max-height: 600px;
                overflow-y: auto;
            }
            .ep-image-folder {
                margin-bottom: 20px;
                border: 1px solid #ddd;
                border-radius: 4px;
                padding: 10px;
                background: #f9f9f9;
            }
            .ep-image-folder-title {
                font-weight: bold;
                margin-bottom: 10px;
                color: #2271b1;
                font-size: 14px;
            }
            .ep-images-grid {
                display: grid;
                grid-template-columns: repeat(auto-fill, minmax(80px, 1fr));
                gap: 10px;
                margin-top: 10px;
            }
            .ep-image-item {
                position: relative;
                border: 1px solid #ddd;
                border-radius: 4px;
                overflow: hidden;
                background: #fff;
                cursor: pointer;
                transition: transform 0.2s;
            }
            .ep-image-item .ep-image-edit-modal {
                position: fixed !important;
                top: 0 !important;
                left: 0 !important;
                right: 0 !important;
                bottom: 0 !important;
            }
            .ep-image-item:hover:not(.modal-open) {
                transform: scale(1.05);
                box-shadow: 0 2px 8px rgba(0,0,0,0.2);
            }
            body.ep-modal-open .ep-image-item:hover {
                transform: none !important;
            }
            .ep-image-item a:not(.ep-image-delete) {
                display: block;
                text-decoration: none;
                color: inherit;
            }
            .ep-image-item a:not(.ep-image-delete):hover {
                opacity: 0.9;
            }
            .ep-image-item img {
                width: 100%;
                height: 80px;
                object-fit: cover;
                display: block;
            }
            .ep-image-item .ep-image-name {
                padding: 4px;
                font-size: 10px;
                text-align: center;
                background: #fff;
                color: #333;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }
            .ep-image-edit-modal {
                display: none !important;
                position: fixed !important;
                top: 0 !important;
                left: 0 !important;
                right: 0 !important;
                bottom: 0 !important;
                width: 100vw !important;
                height: 100vh !important;
                background: rgba(0, 0, 0, 0.7) !important;
                z-index: 999999 !important;
                overflow-y: auto;
                padding: 20px;
                margin: 0 !important;
                box-sizing: border-box !important;
                pointer-events: none !important;
                will-change: auto !important;
            }
            .ep-image-edit-modal.active {
                display: flex !important;
                align-items: center;
                justify-content: center;
                pointer-events: auto !important;
            }
            .ep-image-edit-modal-content {
                pointer-events: auto !important;
                background: #fff;
                border-radius: 8px;
                padding: 30px;
                max-width: 600px;
                width: 100%;
                max-height: 90vh;
                overflow-y: auto;
                box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
                position: relative;
                transform: translateZ(0) !important;
                backface-visibility: hidden !important;
                -webkit-backface-visibility: hidden !important;
                will-change: auto !important;
            }
            .ep-image-edit-modal-header {
                display: flex;
                justify-content: space-between;
                align-items: center;
                margin-bottom: 20px;
                padding-bottom: 15px;
                border-bottom: 2px solid #2271b1;
            }
            .ep-image-edit-modal-header h3 {
                margin: 0;
                color: #2271b1;
                font-size: 20px;
            }
            .ep-image-edit-modal-close {
                background: #dc3232;
                color: white;
                border: none;
                border-radius: 50%;
                width: 30px;
                height: 30px;
                cursor: pointer;
                font-size: 18px;
                line-height: 1;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            .ep-image-edit-modal-close:hover {
                background: #a00;
            }
            .ep-image-edit-form {
                display: block;
            }
            .ep-image-edit-form .ep-image-preview {
                text-align: center;
                margin-bottom: 20px;
                padding: 15px;
                background: #f5f5f5;
                border-radius: 4px;
            }
            .ep-image-edit-form .ep-image-preview img {
                max-width: 100%;
                max-height: 200px;
                border-radius: 4px;
                box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            }
            .ep-image-edit-form input,
            .ep-image-edit-form textarea {
                width: 100%;
                margin-bottom: 15px;
                padding: 10px;
                border: 1px solid #ddd;
                border-radius: 4px;
                font-size: 14px;
                box-sizing: border-box;
            }
            .ep-image-edit-form input:focus,
            .ep-image-edit-form textarea:focus {
                border-color: #2271b1;
                outline: none;
                box-shadow: 0 0 0 2px rgba(34, 113, 177, 0.1);
            }
            .ep-image-edit-form label {
                display: block;
                font-weight: bold;
                margin-bottom: 5px;
                font-size: 14px;
                color: #333;
            }
            .ep-image-edit-form .ep-edit-buttons {
                display: flex;
                gap: 10px;
                margin-top: 20px;
                padding-top: 20px;
                border-top: 1px solid #ddd;
            }
            .ep-image-edit-form .ep-edit-buttons button {
                flex: 1;
                padding: 12px 20px;
                border: none;
                border-radius: 4px;
                cursor: pointer;
                font-size: 14px;
                font-weight: bold;
                transition: all 0.3s;
            }
            .ep-image-edit-form .ep-save-btn {
                background: #00a32a;
                color: white;
            }
            .ep-image-edit-form .ep-save-btn:hover {
                background: #008a20;
            }
            .ep-image-edit-form .ep-cancel-btn {
                background: #646970;
                color: white;
            }
            .ep-image-edit-form .ep-cancel-btn:hover {
                background: #50575e;
            }
            .ep-image-edit-btn {
                position: absolute;
                top: 2px;
                left: 2px;
                background: rgba(34, 113, 177, 0.9);
                color: white;
                border: none;
                border-radius: 3px;
                width: 20px;
                height: 20px;
                cursor: pointer;
                font-size: 12px;
                display: none;
                z-index: 5;
            }
            .ep-image-item:hover .ep-image-edit-btn {
                display: block;
            }
            .ep-image-item .ep-image-delete {
                position: absolute;
                top: 2px;
                right: 2px;
                background: rgba(220, 53, 69, 0.9);
                color: white;
                border: none;
                border-radius: 3px;
                width: 20px;
                height: 20px;
                cursor: pointer;
                font-size: 12px;
                line-height: 1;
                display: none;
            }
            .ep-image-item:hover .ep-image-delete {
                display: block;
            }
            .ep-upload-section {
                margin-top: 20px;
                padding-top: 20px;
                border-top: 1px solid #ddd;
            }
            .ep-upload-btn {
                width: 100%;
                padding: 10px;
                background: #2271b1;
                color: white;
                border: none;
                border-radius: 4px;
                cursor: pointer;
                font-size: 14px;
            }
            .ep-upload-btn:hover {
                background: #135e96;
            }
            .ep-folder-select {
                width: 100%;
                margin-bottom: 10px;
                padding: 5px;
            }
        </style>
        
        <div class="ep-images-manager-container">
            <?php if (empty($all_images)): ?>
                <p style="text-align: center; color: #666; padding: 20px;">
                    لا توجد صور مرتبطة بهذه الصفحة في المجلدات.<br>
                    <small style="color: #999;">الصور المرتبطة بالصفحة تظهر هنا بناءً على اسم الصفحة أو القالب.</small>
                </p>
            <?php else: ?>
                <?php if (!empty($page_folder_images)): ?>
                    <div style="background: #e7f5e7; padding: 10px; margin-bottom: 15px; border-radius: 4px; border-left: 4px solid #00a32a;">
                        <strong style="color: #00a32a;">✓ صور هذه الصفحة</strong>
                        <p style="margin: 5px 0 0 0; font-size: 12px; color: #666;">يتم عرض الصور المرتبطة بهذه الصفحة فقط</p>
                    </div>
                <?php endif; ?>
                <?php foreach ($all_images as $folder => $images): ?>
                    <?php if (is_array($images) && !empty($images)): ?>
                        <div class="ep-image-folder">
                            <div class="ep-image-folder-title">📁 <?php echo esc_html($folder); ?> (<?php echo count($images); ?>)</div>
                            <div class="ep-images-grid">
                                <?php foreach ($images as $image): ?>
                                    <?php if (is_array($image) && isset($image['name']) && isset($image['url']) && isset($image['path'])): ?>
                                        <?php
                                        // Get page URL for this image
                                        // Try to find page by folder name first
                                        $page_url = '';
                                        $image_slug = sanitize_title(pathinfo($image['name'], PATHINFO_FILENAME));
                                        
                                        // Try to find page by folder name
                                        $folder_slug = sanitize_title($folder);
                                        $folder_page = get_page_by_path($folder_slug);
                                        
                                        if ($folder_page) {
                                            $page_url = get_permalink($folder_page->ID);
                                        } else {
                                            // Try to find page by image name (without extension)
                                            $image_page = get_page_by_path($image_slug);
                                            if ($image_page) {
                                                $page_url = get_permalink($image_page->ID);
                                            } else {
                                                // Try to find page by template
                                                $template_name = 'page-' . $folder_slug . '.php';
                                                $pages = get_pages(array(
                                                    'meta_key' => '_wp_page_template',
                                                    'meta_value' => $template_name,
                                                    'number' => 1
                                                ));
                                                if (!empty($pages)) {
                                                    $page_url = get_permalink($pages[0]->ID);
                                                }
                                            }
                                        }
                                        $image_key = md5($image['path']);
                                        $image_title = isset($image['title']) ? $image['title'] : $image['name'];
                                        $image_alt = isset($image['alt']) ? $image['alt'] : pathinfo($image['name'], PATHINFO_FILENAME);
                                        $image_description = isset($image['description']) ? $image['description'] : '';
                                        $image_order = isset($image['order']) ? intval($image['order']) : 0;
                                        ?>
                                        <div class="ep-image-item" data-image-key="<?php echo esc_attr($image_key); ?>" data-image-path="<?php echo esc_attr($image['path']); ?>" title="<?php echo esc_attr($image_title); ?>">
                                            <button type="button" class="ep-image-edit-btn" title="تعديل البيانات">✎</button>
                                            
                                            <?php if ($page_url): ?>
                                                <a href="<?php echo esc_url($page_url); ?>" target="_blank" style="display: block; text-decoration: none;">
                                            <?php endif; ?>
                                            <img src="<?php echo esc_url($image['url']); ?>" alt="<?php echo esc_attr($image_alt); ?>" loading="lazy" onerror="this.style.display='none';">
                                            <div class="ep-image-name"><?php echo esc_html($image_title); ?></div>
                                            <?php if ($page_url): ?>
                                                </a>
                                            <?php endif; ?>
                                            
                                            <!-- Edit Form Modal -->
                                            <div class="ep-image-edit-modal" data-image-key="<?php echo esc_attr($image_key); ?>" data-image-path="<?php echo esc_attr($image['path']); ?>">
                                                <div class="ep-image-edit-modal-content">
                                                    <div class="ep-image-edit-modal-header">
                                                        <h3>✎ تعديل بيانات الصورة</h3>
                                                        <button type="button" class="ep-image-edit-modal-close" onclick="epCloseImageModal(this)">×</button>
                                                    </div>
                                                    <div class="ep-image-edit-form">
                                                        <div class="ep-image-preview">
                                                            <img src="<?php echo esc_url($image['url']); ?>" alt="<?php echo esc_attr($image_alt); ?>">
                                                            <p style="margin: 10px 0 0 0; color: #666; font-size: 12px;"><?php echo esc_html($image['name']); ?></p>
                                                        </div>
                                                        
                                                        <label>العنوان:</label>
                                                        <input type="text" name="ep_image_meta[<?php echo esc_attr($image_key); ?>][title]" value="<?php echo esc_attr($image_title); ?>" placeholder="عنوان الصورة">
                                                        
                                                        <label>النص البديل (Alt):</label>
                                                        <input type="text" name="ep_image_meta[<?php echo esc_attr($image_key); ?>][alt]" value="<?php echo esc_attr($image_alt); ?>" placeholder="النص البديل">
                                                        
                                                        <label>الوصف:</label>
                                                        <textarea name="ep_image_meta[<?php echo esc_attr($image_key); ?>][description]" rows="4" placeholder="وصف الصورة"><?php echo esc_textarea($image_description); ?></textarea>
                                                        
                                                        <label>الترتيب:</label>
                                                        <input type="number" name="ep_image_meta[<?php echo esc_attr($image_key); ?>][order]" value="<?php echo esc_attr($image_order); ?>" min="0" step="1">
                                                        
                                                        <input type="hidden" name="ep_image_meta[<?php echo esc_attr($image_key); ?>][path]" value="<?php echo esc_attr($image['path']); ?>">
                                                        
                                                        <div class="ep-edit-buttons">
                                                            <button type="button" class="ep-save-btn" onclick="epSaveImageMeta(this)">💾 حفظ البيانات</button>
                                                            <button type="button" class="ep-cancel-btn" onclick="epCloseImageModal(this)">✕ إلغاء</button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <a href="<?php echo esc_url(add_query_arg(array(
                                                'ep_delete_image' => $image['path'],
                                                'ep_nonce' => wp_create_nonce('ep_delete_image')
                                            ))); ?>" 
                                               class="ep-image-delete" 
                                               onclick="return confirm('⚠️ هل أنت متأكد من حذف هذه الصورة؟\n\n<?php echo esc_js($image['name']); ?>');"
                                               title="حذف">×</a>
                                        </div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <div class="ep-upload-section">
            <h4 style="margin-top: 0;">رفع صورة جديدة</h4>
            <select class="ep-folder-select" id="ep-upload-folder">
                <option value="">المجلد الرئيسي</option>
                <?php
                $folders = ep_get_image_folders($images_dir);
                foreach ($folders as $folder): ?>
                    <option value="<?php echo esc_attr($folder); ?>"><?php echo esc_html($folder); ?></option>
                <?php endforeach; ?>
            </select>
            <button type="button" class="ep-upload-btn" id="ep-upload-image-btn">📤 رفع صورة</button>
        </div>
    </div>
    
    <script type="text/javascript">
    (function($) {
        'use strict';
        
        var modalOpen = false;
        var currentModal = null;
        
        // Edit button click - open modal
        $(document).on('click', '.ep-image-edit-btn', function(e) {
            e.preventDefault();
            e.stopPropagation();
            e.stopImmediatePropagation();
            
            // Close any other open modal first
            if (currentModal && currentModal.length) {
                currentModal.removeClass('active');
                modalOpen = false;
                $('body').removeClass('ep-modal-open');
                $('body').css('overflow', '');
                $('.ep-image-item').removeClass('modal-open');
            }
            
            var $item = $(this).closest('.ep-image-item');
            var $modal = $item.find('.ep-image-edit-modal');
            
            if ($modal.length && !$modal.hasClass('active')) {
                modalOpen = true;
                currentModal = $modal;
                $('body').addClass('ep-modal-open');
                
                // Open modal immediately and keep it open
                $modal.addClass('active');
                $('body').css('overflow', 'hidden');
                
                // Prevent hover effects on image items when modal is open
                $('.ep-image-item').addClass('modal-open');
            }
            
            return false;
        });
        
        // Close modal
        window.epCloseImageModal = function(btn) {
            if (btn && btn.preventDefault) {
                btn.preventDefault();
            }
            var $modal = $(btn).closest('.ep-image-edit-modal');
            if (!$modal.length) {
                $modal = $('.ep-image-edit-modal.active');
            }
            $modal.removeClass('active');
            modalOpen = false;
            currentModal = null;
            $('body').removeClass('ep-modal-open');
            $('body').css('overflow', '');
            $('.ep-image-item').removeClass('modal-open');
            return false;
        };
        
        // Close modal on background click
        $(document).on('click', '.ep-image-edit-modal', function(e) {
            if ($(e.target).hasClass('ep-image-edit-modal')) {
                e.preventDefault();
                e.stopPropagation();
                $(this).removeClass('active');
                modalOpen = false;
                currentModal = null;
                $('body').removeClass('ep-modal-open');
                $('body').css('overflow', '');
                $('.ep-image-item').removeClass('modal-open');
                return false;
            }
        });
        
        // Prevent clicks inside modal content from closing
        $(document).on('click', '.ep-image-edit-modal-content', function(e) {
            e.stopPropagation();
        });
        
        // Close modal on ESC key
        $(document).on('keydown', function(e) {
            if ((e.key === 'Escape' || e.keyCode === 27) && modalOpen) {
                var $activeModal = $('.ep-image-edit-modal.active');
                if ($activeModal.length) {
                    $activeModal.removeClass('active');
                    modalOpen = false;
                    currentModal = null;
                    $('body').removeClass('ep-modal-open');
                    $('body').css('overflow', '');
                    $('.ep-image-item').removeClass('modal-open');
                }
            }
        });
        
        // Save image metadata
        window.epSaveImageMeta = function(btn) {
            var $modal = $(btn).closest('.ep-image-edit-modal');
            var $form = $modal.find('.ep-image-edit-form');
            var imageKey = $modal.data('image-key');
            var imagePath = $modal.data('image-path');
            
            var formData = {
                action: 'ep_save_image_metadata',
                post_id: <?php echo intval($post->ID); ?>,
                image_key: imageKey,
                image_path: imagePath,
                title: $form.find('input[name*="[title]"]').val(),
                alt: $form.find('input[name*="[alt]"]').val(),
                description: $form.find('textarea[name*="[description]"]').val(),
                order: parseInt($form.find('input[name*="[order]"]').val()) || 0,
                nonce: '<?php echo wp_create_nonce('ep_save_image_metadata'); ?>'
            };
            
            // Disable button during save
            var $saveBtn = $(btn);
            $saveBtn.prop('disabled', true).text('جاري الحفظ...');
            
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: formData,
                success: function(response) {
                    if (response.success) {
                        // Find the image item and update it
                        var $item = $('.ep-image-item[data-image-key="' + imageKey + '"]');
                        $item.find('.ep-image-name').text(formData.title);
                        $item.attr('title', formData.title);
                        $item.find('img').attr('alt', formData.alt);
                        
                        // Close modal
                        $modal.removeClass('active');
                        $('body').css('overflow', '');
                        
                        // Show success message
                        var $notice = $('<div class="notice notice-success inline" style="margin: 10px 0; padding: 10px; background: #d4edda; border-left: 4px solid #00a32a; color: #155724;"><p><strong>✓ تم حفظ البيانات بنجاح!</strong></p></div>');
                        $item.closest('.ep-image-folder').prepend($notice);
                        setTimeout(function() {
                            $notice.fadeOut(function() {
                                $(this).remove();
                            });
                        }, 3000);
                    } else {
                        alert('✗ فشل حفظ البيانات: ' + (response.data || 'خطأ غير معروف'));
                        $saveBtn.prop('disabled', false).text('💾 حفظ البيانات');
                    }
                },
                error: function() {
                    alert('✗ حدث خطأ أثناء حفظ البيانات');
                    $saveBtn.prop('disabled', false).text('💾 حفظ البيانات');
                }
            });
        };
    })(jQuery);
    </script>
    <?php
}

/**
 * Get all images recursively from directory
 */
function ep_get_all_images_recursive($dir, $base_url, $relative_path = '') {
    $images = array();
    $allowed_extensions = array('jpg', 'jpeg', 'png', 'gif', 'webp', 'svg');
    
    if (!is_dir($dir)) {
        return $images;
    }
    
    $items = scandir($dir);
    
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        
        $full_path = $dir . '/' . $item;
        $current_relative = $relative_path ? $relative_path . '/' . $item : $item;
        
        if (is_dir($full_path)) {
            // This is a folder - collect all images from it and subfolders
            $folder_name = $item;
            $folder_images = ep_collect_images_from_folder($full_path, $base_url, $current_relative, $allowed_extensions);
            
            if (!empty($folder_images)) {
                $images[$folder_name] = $folder_images;
            }
        } else {
            // Check if it's an image file in root
            $ext = strtolower(pathinfo($item, PATHINFO_EXTENSION));
            if (in_array($ext, $allowed_extensions)) {
                $folder_name = 'الجذر';
                
                if (!isset($images[$folder_name])) {
                    $images[$folder_name] = array();
                }
                
                $images[$folder_name][] = array(
                    'name' => $item,
                    'path' => $current_relative,
                    'url' => $base_url . '/' . $current_relative,
                    'size' => filesize($full_path)
                );
            }
        }
    }
    
    // Sort folders
    ksort($images);
    
    return $images;
}

/**
 * Collect all images from a folder recursively
 */
function ep_collect_images_from_folder($dir, $base_url, $relative_path, $allowed_extensions) {
    $images = array();
    
    if (!is_dir($dir)) {
        return $images;
    }
    
    $items = scandir($dir);
    
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        
        $full_path = $dir . '/' . $item;
        $current_relative = $relative_path . '/' . $item;
        
        if (is_dir($full_path)) {
            // Recursively get images from subdirectory
            $sub_images = ep_collect_images_from_folder($full_path, $base_url, $current_relative, $allowed_extensions);
            $images = array_merge($images, $sub_images);
        } else {
            // Check if it's an image file
            $ext = strtolower(pathinfo($item, PATHINFO_EXTENSION));
            if (in_array($ext, $allowed_extensions)) {
                $images[] = array(
                    'name' => $item,
                    'path' => $current_relative,
                    'url' => $base_url . '/' . $current_relative,
                    'size' => filesize($full_path)
                );
            }
        }
    }
    
    return $images;
}

/**
 * Get list of image folders
 */
function ep_get_image_folders($base_dir) {
    $folders = array();
    
    if (!is_dir($base_dir)) {
        return $folders;
    }
    
    $items = scandir($base_dir);
    
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        
        $full_path = $base_dir . '/' . $item;
        if (is_dir($full_path)) {
            $folders[] = $item;
        }
    }
    
    sort($folders);
    
    return $folders;
}

/**
 * AJAX handler for uploading images to folder
 */
function ep_upload_image_to_folder() {
    check_ajax_referer('ep_upload_image', 'nonce');
    
    if (!current_user_can('upload_files')) {
        wp_send_json_error('ليس لديك صلاحية لرفع الملفات');
        return;
    }
    
    $attachment_id = isset($_POST['attachment_id']) ? intval($_POST['attachment_id']) : 0;
    $folder = isset($_POST['folder']) ? sanitize_text_field($_POST['folder']) : '';
    
    if (!$attachment_id) {
        wp_send_json_error('معرف المرفق غير صحيح');
        return;
    }
    
    $attachment_path = get_attached_file($attachment_id);
    if (!$attachment_path || !file_exists($attachment_path)) {
        wp_send_json_error('الملف المرفق غير موجود');
        return;
    }
    
    $images_dir = get_template_directory() . '/assets/images';
    $target_dir = $folder ? $images_dir . '/' . $folder : $images_dir;
    
    // Create folder if it doesn't exist
    if ($folder && !is_dir($target_dir)) {
        wp_mkdir_p($target_dir);
    }
    
    // Get file name
    $file_name = basename($attachment_path);
    $target_path = $target_dir . '/' . $file_name;
    
    // If file exists, add timestamp
    if (file_exists($target_path)) {
        $path_info = pathinfo($file_name);
        $file_name = $path_info['filename'] . '-' . time() . '.' . $path_info['extension'];
        $target_path = $target_dir . '/' . $file_name;
    }
    
    // Copy file
    if (copy($attachment_path, $target_path)) {
        wp_send_json_success(array(
            'message' => 'تم رفع الصورة بنجاح',
            'file_name' => $file_name
        ));
    } else {
        wp_send_json_error('فشل نسخ الملف');
    }
}
add_action('wp_ajax_ep_upload_image_to_folder', 'ep_upload_image_to_folder');

/**
 * Save image metadata (title, alt, description, order)
 */
function ep_save_image_metadata_handler() {
    check_ajax_referer('ep_save_image_metadata', 'nonce');
    
    if (!current_user_can('edit_posts')) {
        wp_send_json_error('ليس لديك صلاحية للتعديل');
    }
    
    $post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;
    $image_key = isset($_POST['image_key']) ? sanitize_text_field($_POST['image_key']) : '';
    $image_path = isset($_POST['image_path']) ? sanitize_text_field($_POST['image_path']) : '';
    
    if (!$post_id || !$image_key || !$image_path) {
        wp_send_json_error('بيانات غير صحيحة');
    }
    
    // Get existing metadata
    $saved_meta = get_post_meta($post_id, '_ep_page_image_metadata', true);
    if (!is_array($saved_meta)) {
        $saved_meta = array();
    }
    
    // Update metadata for this image
    $saved_meta[$image_key] = array(
        'path' => $image_path,
        'title' => isset($_POST['title']) ? sanitize_text_field($_POST['title']) : '',
        'alt' => isset($_POST['alt']) ? sanitize_text_field($_POST['alt']) : '',
        'description' => isset($_POST['description']) ? sanitize_textarea_field($_POST['description']) : '',
        'order' => isset($_POST['order']) ? intval($_POST['order']) : 0,
    );
    
    // Save metadata
    update_post_meta($post_id, '_ep_page_image_metadata', $saved_meta);
    
    wp_send_json_success(array(
        'message' => 'تم حفظ البيانات بنجاح',
        'metadata' => $saved_meta[$image_key]
    ));
}
add_action('wp_ajax_ep_save_image_metadata', 'ep_save_image_metadata_handler');

