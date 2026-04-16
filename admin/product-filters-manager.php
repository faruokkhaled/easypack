<?php
/**
 * Product Filters Manager - إدارة الألوان والمقاسات للمنتجات
 * 
 * نظام إدارة الألوان والمقاسات المتاحة لكل منتج من Dashboard
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Add Product Filters Meta Box to specific pages
 */
function ep_add_product_filters_meta_box() {
    $screen = get_current_screen();
    if (!$screen) {
        return;
    }
    
    // Only add to specific page templates
    $post_id = isset($_GET['post']) ? intval($_GET['post']) : (isset($_POST['post_ID']) ? intval($_POST['post_ID']) : 0);
    
    if ($post_id) {
        $template = get_page_template_slug($post_id);
        $allowed_templates = array(
            'page-without-rts-button.php',
            'page-buttoned-cover.php'
        );
        
        if (in_array($template, $allowed_templates)) {
            add_meta_box(
                'ep_product_filters',
                '🎨 إدارة الألوان والمقاسات',
                'ep_product_filters_callback',
                'page',
                'normal',
                'high'
            );
        }
    }
}
add_action('add_meta_boxes', 'ep_add_product_filters_meta_box');

/**
 * Product Filters Meta Box Callback
 */
function ep_product_filters_callback($post) {
    $post_id = isset($post->ID) ? $post->ID : (isset($_GET['post']) ? intval($_GET['post']) : 0);
    
    wp_nonce_field('ep_product_filters_save', 'ep_product_filters_nonce');
    
    // Get existing filters data
    $filters_data = get_post_meta($post_id, '_ep_product_filters', true);
    if (!is_array($filters_data)) {
        $filters_data = array();
    }
    
    // Get page media to show products
    $page_media = array();
    
    // ALWAYS read from folder structure (not Meta Box)
    $folder_name = '';
    $template = get_page_template_slug($post_id);
    if ($template === 'page-without-rts-button.php') {
        $folder_name = 'Without RTS button';
    } elseif ($template === 'page-buttoned-cover.php') {
        $folder_name = 'Buttoned cover';
    }
    
    if ($folder_name) {
        $base_dir = get_template_directory() . '/assets/images/' . $folder_name . '/';
        $base_uri = get_template_directory_uri() . '/assets/images/';
        $folder_encoded = rawurlencode($folder_name);
        
        // DEBUG
        echo "<!-- DEBUG: Base Dir = " . $base_dir . " -->";
        echo "<!-- DEBUG: Folder exists = " . (is_dir($base_dir) ? 'YES' : 'NO') . " -->";
        
        // Available product sizes (in order: largest to smallest)
        $available_sizes = array('82mm', '63mm', '53mm', '48mm', '43mm', '38mm', '33mm', '28mm');
        
        // Scan each size folder for images
        foreach ($available_sizes as $size) {
            $size_dir = $base_dir . $size . '/';
            
            echo "<!-- DEBUG: Checking " . $size_dir . " exists: " . (is_dir($size_dir) ? 'YES' : 'NO') . " -->";
            
            // Check if size folder exists
            if (!is_dir($size_dir)) {
                continue;
            }
            
            // Get all image files from this size folder
            $image_files = glob($size_dir . '*.{png,jpg,jpeg,PNG,JPG,JPEG}', GLOB_BRACE);
            
            echo "<!-- DEBUG: " . $size . " folder has " . (is_array($image_files) ? count($image_files) : 0) . " files -->";
            
            if (!is_array($image_files) || empty($image_files)) {
                continue;
            }
            
            // Sort files naturally
            sort($image_files, SORT_NATURAL | SORT_FLAG_CASE);
            
            // Process each image file
            foreach ($image_files as $file_path) {
                $filename = basename($file_path);
                $name_without_ext = pathinfo($filename, PATHINFO_FILENAME);
                
                $page_media[] = array(
                    'type' => 'image',
                    'url' => $base_uri . $folder_encoded . '/' . rawurlencode($size) . '/' . rawurlencode($filename),
                    'title' => $size . '-' . $name_without_ext,
                    'alt' => str_replace(array('-', '_'), ' ', $name_without_ext),
                    'size' => $size  // Store size for easier access
                );
            }
        }
        
        echo "<!-- DEBUG: Total images loaded = " . count($page_media) . " -->";
    }
    
    ?>
    <div id="ep-product-filters-manager">
        <p class="description">قم بتعديل الألوان والمقاسات المتاحة لكل منتج. إذا تركت الحقول فارغة، سيتم استخدام القيم الافتراضية.</p>
        
        <?php if (!empty($page_media)): ?>
            <div style="background: #d4edda; border: 1px solid #c3e6cb; padding: 15px; margin-bottom: 20px; border-radius: 4px;">
                <strong>✅ تم تحميل <?php echo count($page_media); ?> صورة من المجلدات</strong>
                <details style="margin-top: 10px;">
                    <summary style="cursor: pointer; color: #155724;">عرض تفاصيل الصور المحملة</summary>
                    <ul style="margin: 10px 0; padding-right: 20px; font-size: 12px; font-family: monospace;">
                        <?php foreach ($page_media as $idx => $img): ?>
                            <li><?php echo esc_html($img['title']); ?> → <?php echo esc_html($img['url']); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </details>
            </div>
        <?php endif; ?>
        
        <div id="ep-filters-list" style="margin-top: 20px;">
            <?php if (!empty($page_media)): ?>
                <?php foreach ($page_media as $index => $media): 
                    if ($media['type'] !== 'image') continue;
                    
                    $product_key = !empty($media['title']) ? sanitize_key($media['title']) : 'product-' . $index;
                    $product_filters = isset($filters_data[$product_key]) ? $filters_data[$product_key] : array();
                    
                    // Default colors
                    $default_colors = array('#D1D5DB', '#FFFFFF', '#000000', '#FCD34D');
                    $product_colors = !empty($product_filters['colors']) ? $product_filters['colors'] : $default_colors;
                    
                    // Extract size from name
                    $size = '';
                    if (preg_match('/(\d+)mm/i', $media['title'], $matches)) {
                        $size = $matches[1] . 'mm';
                    } elseif (preg_match('/(\d+)/', $media['title'], $m)) {
                        $size = $m[1] . 'mm';
                    }
                    $product_size = !empty($product_filters['size']) ? $product_filters['size'] : $size;
                ?>
                    <div class="ep-filter-item" data-index="<?php echo $index; ?>" style="border: 1px solid #ddd; padding: 20px; margin-bottom: 20px; border-radius: 8px; background: #fff;">
                        <div style="display: flex; gap: 20px; align-items: flex-start;">
                            <!-- Product Image -->
                            <div style="flex: 0 0 150px;">
                                <?php if (!empty($media['url'])): ?>
                                    <img src="<?php echo esc_url($media['url']); ?>" style="max-width: 100%; height: auto; max-height: 150px; border: 1px solid #ddd; border-radius: 4px;" alt="<?php echo esc_attr($media['alt']); ?>">
                                <?php endif; ?>
                            </div>
                            
                            <!-- Product Info -->
                            <div style="flex: 1;">
                                <h3 style="margin-top: 0; margin-bottom: 15px;">
                                    <?php echo esc_html(!empty($media['title']) ? $media['title'] : 'منتج ' . ($index + 1)); ?>
                                </h3>
                                
                                <input type="hidden" name="ep_product_filters[<?php echo esc_attr($product_key); ?>][product_key]" value="<?php echo esc_attr($product_key); ?>">
                                
                                <!-- Size -->
                                <div style="margin-bottom: 15px;">
                                    <label style="display: block; font-weight: bold; margin-bottom: 5px;">المقاس (mm)</label>
                                    <input type="text" 
                                           name="ep_product_filters[<?php echo esc_attr($product_key); ?>][size]" 
                                           value="<?php echo esc_attr($product_size); ?>" 
                                           placeholder="مثال: 82mm"
                                           style="width: 200px; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                                    <p class="description" style="margin: 5px 0 0 0; font-size: 12px;">اتركه فارغاً لاستخدام القيمة المستخرجة من اسم الصورة</p>
                                </div>
                                
                                <!-- Colors -->
                                <div style="margin-bottom: 15px;">
                                    <label style="display: block; font-weight: bold; margin-bottom: 10px;">الألوان المتاحة</label>
                                    <div id="colors-<?php echo esc_attr($product_key); ?>" style="display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 10px;">
                                        <?php foreach ($product_colors as $color_index => $color): ?>
                                            <div class="color-item" style="display: flex; align-items: center; gap: 5px;">
                                                <input type="color" 
                                                       name="ep_product_filters[<?php echo esc_attr($product_key); ?>][colors][<?php echo $color_index; ?>]" 
                                                       value="<?php echo esc_attr($color); ?>" 
                                                       style="width: 50px; height: 40px; border: 1px solid #ddd; border-radius: 4px; cursor: pointer;">
                                                <button type="button" class="button button-small ep-remove-color-btn" style="display: <?php echo count($product_colors) > 1 ? 'inline-block' : 'none'; ?>;">×</button>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <button type="button" class="button ep-add-color-btn" data-product-key="<?php echo esc_attr($product_key); ?>">+ إضافة لون</button>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="padding: 20px; background: #fff3cd; border: 1px solid #ffc107; border-radius: 4px; color: #856404;">
                    ⚠️ لا توجد صور في هذه الصفحة. يرجى إضافة الصور أولاً من Meta Box "إدارة الصور والفيديوهات".
                </p>
            <?php endif; ?>
        </div>
    </div>
    
    <style>
        .ep-filter-item {
            transition: box-shadow 0.3s ease;
        }
        .ep-filter-item:hover {
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .color-item {
            position: relative;
        }
        .ep-remove-color-btn {
            background: #dc3545;
            color: white;
            border: none;
            border-radius: 50%;
            width: 24px;
            height: 24px;
            line-height: 1;
            cursor: pointer;
            font-size: 18px;
            padding: 0;
        }
        .ep-remove-color-btn:hover {
            background: #c82333;
        }
    </style>
    
    <script>
    (function($) {
        'use strict';
        
        $(document).ready(function() {
            // Add color
            $(document).on('click', '.ep-add-color-btn', function() {
                var productKey = $(this).data('product-key');
                var colorsContainer = $('#colors-' + productKey);
                var colorIndex = colorsContainer.find('.color-item').length;
                
                var colorItem = $('<div class="color-item" style="display: flex; align-items: center; gap: 5px;">' +
                    '<input type="color" name="ep_product_filters[' + productKey + '][colors][' + colorIndex + ']" value="#D1D5DB" style="width: 50px; height: 40px; border: 1px solid #ddd; border-radius: 4px; cursor: pointer;">' +
                    '<button type="button" class="button button-small ep-remove-color-btn">×</button>' +
                    '</div>');
                
                colorsContainer.append(colorItem);
                
                // Show remove buttons if more than 1 color
                if (colorsContainer.find('.color-item').length > 1) {
                    colorsContainer.find('.ep-remove-color-btn').show();
                }
            });
            
            // Remove color
            $(document).on('click', '.ep-remove-color-btn', function() {
                var colorsContainer = $(this).closest('#colors-' + $(this).closest('.ep-filter-item').find('.ep-add-color-btn').data('product-key'));
                $(this).closest('.color-item').remove();
                
                // Hide remove buttons if only 1 color left
                if (colorsContainer.find('.color-item').length <= 1) {
                    colorsContainer.find('.ep-remove-color-btn').hide();
                }
            });
        });
    })(jQuery);
    </script>
    <?php
}

/**
 * Save Product Filters
 */
function ep_save_product_filters($post_id) {
    // Check autosave
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    
    // Check permissions
    if (!current_user_can('edit_page', $post_id)) {
        return;
    }
    
    // Verify nonce
    if (!isset($_POST['ep_product_filters_nonce']) || !wp_verify_nonce($_POST['ep_product_filters_nonce'], 'ep_product_filters_save')) {
        return;
    }
    
    // Check if this is the right template
    $template = get_page_template_slug($post_id);
    $allowed_templates = array(
        'page-without-rts-button.php',
        'page-buttoned-cover.php'
    );
    
    if (!in_array($template, $allowed_templates)) {
        return;
    }
    
    // Save filters data
    if (isset($_POST['ep_product_filters']) && is_array($_POST['ep_product_filters'])) {
        $filters_data = array();
        
        foreach ($_POST['ep_product_filters'] as $product_key => $filters) {
            $product_key = sanitize_key($product_key);
            
            $filters_data[$product_key] = array(
                'size' => !empty($filters['size']) ? sanitize_text_field($filters['size']) : '',
                'colors' => array()
            );
            
            // Process colors
            if (!empty($filters['colors']) && is_array($filters['colors'])) {
                foreach ($filters['colors'] as $color) {
                    $color = sanitize_hex_color($color);
                    if ($color) {
                        $filters_data[$product_key]['colors'][] = $color;
                    }
                }
            }
            
            // If no colors, remove this product from data
            if (empty($filters_data[$product_key]['colors'])) {
                unset($filters_data[$product_key]);
            }
        }
        
        update_post_meta($post_id, '_ep_product_filters', $filters_data);
    } else {
        // If no data, delete the meta
        delete_post_meta($post_id, '_ep_product_filters');
    }
}
add_action('save_post', 'ep_save_product_filters');

/**
 * Get product filters for a specific product
 */
function ep_get_product_filters($post_id, $product_key) {
    $filters_data = get_post_meta($post_id, '_ep_product_filters', true);
    if (!is_array($filters_data)) {
        return array();
    }
    
    return isset($filters_data[$product_key]) ? $filters_data[$product_key] : array();
}


