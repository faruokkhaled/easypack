<?php
/**
 * Page Media Dashboard - لوحة تحكم إدارة الصور والفيديوهات لكل الصفحات
 * 
 * صفحة Dashboard لعرض وإدارة جميع الصور والفيديوهات المضافة للصفحات
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Add Media Dashboard Page
 */
function ep_add_page_media_dashboard() {
    add_menu_page(
        'إدارة صور الصفحات',
        'صور الصفحات',
        'manage_options',
        'ep-page-media-dashboard',
        'ep_page_media_dashboard_callback',
        'dashicons-images-alt2',
        30
    );
}
add_action('admin_menu', 'ep_add_page_media_dashboard');

/**
 * Page Media Dashboard Callback
 */
function ep_page_media_dashboard_callback() {
    if (!current_user_can('manage_options')) {
        wp_die('ليس لديك صلاحية للوصول إلى هذه الصفحة.');
    }

    // Handle delete action for Meta Box media
    if (isset($_GET['ep_delete_media']) && isset($_GET['page_id']) && isset($_GET['media_index']) && wp_verify_nonce($_GET['_wpnonce'], 'ep_delete_page_media')) {
        $page_id = intval($_GET['page_id']);
        $media_index = intval($_GET['media_index']);
        
        $page_media = ep_get_page_media($page_id);
        if (isset($page_media[$media_index])) {
            unset($page_media[$media_index]);
            $page_media = array_values($page_media); // Re-index array
            update_post_meta($page_id, '_ep_page_media', $page_media);
            echo '<div class="notice notice-success"><p>تم حذف الصورة بنجاح.</p></div>';
        }
    }
    
    // Handle delete action for assets/images folder images
    if (isset($_GET['ep_delete_image']) && isset($_GET['ep_nonce']) && wp_verify_nonce($_GET['ep_nonce'], 'ep_delete_image')) {
        $image_path = sanitize_text_field($_GET['ep_delete_image']);
        $images_dir = get_template_directory() . '/assets/images';
        $full_path = $images_dir . '/' . $image_path;
        
        if (file_exists($full_path) && strpos(realpath($full_path), realpath($images_dir)) === 0) {
            if (@unlink($full_path)) {
                echo '<div class="notice notice-success"><p>✓ تم حذف الصورة من المجلد بنجاح!</p></div>';
            } else {
                echo '<div class="notice notice-error"><p>✗ فشل حذف الصورة. تحقق من الصلاحيات.</p></div>';
            }
        }
    }

    // Get filter
    $filter_page_id = isset($_GET['filter_page']) ? intval($_GET['filter_page']) : 0;
    
    // Get all pages
    $all_pages = get_pages(array(
        'post_status' => 'publish,private,draft',
        'number' => -1,
        'sort_column' => 'post_title',
        'sort_order' => 'ASC'
    ));

    // Collect all media from all pages (including images from assets/images folders)
    $all_media = array();
    $pages_with_media = array();
    $images_dir = get_template_directory() . '/assets/images';
    
    foreach ($all_pages as $page) {
        $has_media = false;
        
        // 1. Get media from Meta Box
        $page_media = ep_get_page_media($page->ID);
        if (!empty($page_media)) {
            $has_media = true;
            
            // Only add media if filter matches
            if ($filter_page_id === 0 || $filter_page_id === $page->ID) {
                foreach ($page_media as $index => $media) {
                    $all_media[] = array(
                        'page_id' => $page->ID,
                        'page_title' => $page->post_title,
                        'page_slug' => $page->post_name,
                        'media_index' => $index,
                        'media' => $media,
                        'source' => 'meta_box'
                    );
                }
            }
        }
        
        // 2. Get images from assets/images folder linked to this page
        if (is_dir($images_dir)) {
            $folder_images = ep_get_page_folder_images($page, $images_dir);
            if (!empty($folder_images)) {
                $has_media = true;
                
                // Only add images if filter matches
                if ($filter_page_id === 0 || $filter_page_id === $page->ID) {
                    foreach ($folder_images as $image) {
                        $all_media[] = array(
                            'page_id' => $page->ID,
                            'page_title' => $page->post_title,
                            'page_slug' => $page->post_name,
                            'media_index' => -1, // Not from meta box
                            'media' => array(
                                'type' => 'image',
                                'file_id' => 0,
                                'url' => $image['url'],
                                'title' => $image['name'],
                                'alt' => pathinfo($image['name'], PATHINFO_FILENAME),
                                'order' => 0
                            ),
                            'source' => 'assets_folder',
                            'image_path' => $image['path'],
                            'image_name' => $image['name']
                        );
                    }
                }
            }
        }
        
        if ($has_media) {
            $pages_with_media[] = $page->ID;
        }
    }
    
    // If filter is set but no media found, show message
    if ($filter_page_id > 0 && empty($all_media)) {
        $filtered_page = get_post($filter_page_id);
        if ($filtered_page) {
            echo '<div class="notice notice-info"><p>لا توجد صور أو فيديوهات مضافة لصفحة "<strong>' . esc_html($filtered_page->post_title) . '</strong>". <a href="' . esc_url(get_edit_post_link($filter_page_id)) . '">اذهب إلى الصفحة لإضافة صور</a></p></div>';
        }
    }

    // Sort by page title, then by order (only if we have media)
    if (!empty($all_media)) {
        usort($all_media, function($a, $b) {
            $page_compare = strcmp($a['page_title'], $b['page_title']);
            if ($page_compare !== 0) {
                return $page_compare;
            }
            $order_a = isset($a['media']['order']) ? intval($a['media']['order']) : 0;
            $order_b = isset($b['media']['order']) ? intval($b['media']['order']) : 0;
            return $order_a - $order_b;
        });
    }

    ?>
    <div class="wrap">
        <h1 class="wp-heading-inline">إدارة صور الصفحات</h1>
        <a href="<?php echo admin_url('edit.php?post_type=page'); ?>" class="page-title-action">إدارة الصفحات</a>
        <hr class="wp-header-end">

        <!-- Filter Section -->
        <div class="ep-filter-section" style="background: #fff; padding: 15px; margin: 20px 0; border: 1px solid #ccd0d4; box-shadow: 0 1px 1px rgba(0,0,0,.04);">
            <form method="get" action="">
                <input type="hidden" name="page" value="ep-page-media-dashboard">
                <label for="filter_page" style="font-weight: 600; margin-right: 10px;">فلترة حسب الصفحة:</label>
                <select name="filter_page" id="filter_page" style="min-width: 250px;">
                    <option value="0" <?php selected($filter_page_id, 0); ?>>جميع الصفحات</option>
                    <?php 
                    foreach ($all_pages as $page): 
                        // Show page if: no filter, or has media, or is currently filtered
                        if ($filter_page_id === 0 || in_array($page->ID, $pages_with_media) || $filter_page_id === $page->ID):
                    ?>
                        <option value="<?php echo $page->ID; ?>" <?php selected($filter_page_id, $page->ID); ?>>
                            <?php echo esc_html($page->post_title); ?>
                            <?php if (in_array($page->ID, $pages_with_media)): ?>
                                <?php 
                                $page_meta_count = count(ep_get_page_media($page->ID));
                                $page_folder_count = count(ep_get_page_folder_images($page, $images_dir));
                                $total_count = $page_meta_count + $page_folder_count;
                                ?>
                                (<?php echo $total_count; ?> صورة)
                            <?php endif; ?>
                        </option>
                    <?php 
                        endif;
                    endforeach; 
                    ?>
                </select>
                <button type="submit" class="button" style="margin-right: 10px;">فلترة</button>
                <?php if ($filter_page_id > 0): ?>
                    <a href="<?php echo admin_url('admin.php?page=ep-page-media-dashboard'); ?>" class="button">إلغاء الفلترة</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Stats -->
        <div class="ep-stats" style="display: flex; gap: 15px; margin: 20px 0;">
            <div style="background: #fff; padding: 15px; border: 1px solid #ccd0d4; box-shadow: 0 1px 1px rgba(0,0,0,.04); flex: 1;">
                <strong style="display: block; font-size: 24px; color: #2271b1;">
                    <?php 
                    if ($filter_page_id > 0) {
                        echo count($all_media) . ' (صفحة واحدة)';
                    } else {
                        echo count($all_media);
                    }
                    ?>
                </strong>
                <span style="color: #646970;">
                    <?php echo $filter_page_id > 0 ? 'الصور والفيديوهات في هذه الصفحة' : 'إجمالي الصور والفيديوهات'; ?>
                </span>
            </div>
            <div style="background: #fff; padding: 15px; border: 1px solid #ccd0d4; box-shadow: 0 1px 1px rgba(0,0,0,.04); flex: 1;">
                <strong style="display: block; font-size: 24px; color: #2271b1;">
                    <?php 
                    if (!empty($all_media)) {
                        echo count(array_unique(array_column($all_media, 'page_id')));
                    } else {
                        echo '0';
                    }
                    ?>
                </strong>
                <span style="color: #646970;"><?php echo $filter_page_id > 0 ? 'صفحة واحدة' : 'عدد الصفحات'; ?></span>
            </div>
        </div>

        <!-- Media Grid -->
        <?php if (empty($all_media)): ?>
            <div class="notice notice-info">
                <p>
                    <?php if ($filter_page_id > 0): ?>
                        لا توجد صور أو فيديوهات مضافة لهذه الصفحة. 
                        <?php 
                        $filtered_page = get_post($filter_page_id);
                        if ($filtered_page):
                        ?>
                            <a href="<?php echo esc_url(get_edit_post_link($filter_page_id)); ?>">اذهب إلى صفحة "<?php echo esc_html($filtered_page->post_title); ?>" لإضافة صور</a>
                        <?php endif; ?>
                    <?php else: ?>
                        لا توجد صور أو فيديوهات مضافة بعد. <a href="<?php echo admin_url('edit.php?post_type=page'); ?>">اذهب إلى الصفحات لإضافة صور</a>
                    <?php endif; ?>
                </p>
            </div>
        <?php else: ?>
            <div class="ep-media-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px; margin-top: 20px;">
                <?php 
                $current_page_id = 0;
                foreach ($all_media as $item): 
                    // Add page header if new page (only show if not filtered or showing all pages)
                    if ($current_page_id !== $item['page_id'] && ($filter_page_id === 0 || $filter_page_id === $item['page_id'])):
                        $current_page_id = $item['page_id'];
                        $edit_page_url = get_edit_post_link($item['page_id']);
                        // Count all media for this page (Meta Box + folder images)
                        $page_meta_media = ep_get_page_media($item['page_id']);
                        $current_page_obj = get_post($item['page_id']);
                        $page_folder_images = $current_page_obj ? ep_get_page_folder_images($current_page_obj, $images_dir) : array();
                        $page_media_count = count($page_meta_media) + count($page_folder_images);
                ?>
                    <div style="grid-column: 1 / -1; background: #2271b1; color: #fff; padding: 10px 15px; margin-top: 20px; border-radius: 4px;">
                        <strong style="font-size: 16px;">
                            <a href="<?php echo esc_url($edit_page_url); ?>" style="color: #fff; text-decoration: none;">
                                📄 <?php echo esc_html($item['page_title']); ?>
                                <?php if ($filter_page_id === 0): ?>
                                    <span style="font-size: 14px; opacity: 0.9;">(<?php echo $page_media_count; ?> صورة)</span>
                                <?php endif; ?>
                            </a>
                        </strong>
                        <a href="<?php echo esc_url($edit_page_url); ?>" class="button button-small" style="float: left; margin-top: -2px; background: rgba(255,255,255,0.2); border-color: rgba(255,255,255,0.3); color: #fff;">تعديل الصفحة</a>
                        <?php if ($filter_page_id === 0): ?>
                            <a href="<?php echo esc_url(add_query_arg('filter_page', $item['page_id'], admin_url('admin.php?page=ep-page-media-dashboard'))); ?>" class="button button-small" style="float: left; margin-right: 10px; margin-top: -2px; background: rgba(255,255,255,0.2); border-color: rgba(255,255,255,0.3); color: #fff;">فلترة هذه الصفحة</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                    <div class="ep-media-card" style="background: #fff; border: 1px solid #ccd0d4; box-shadow: 0 1px 1px rgba(0,0,0,.04); border-radius: 4px; overflow: hidden;">
                        <!-- Preview -->
                        <div style="background: #f0f0f1; padding: 15px; text-align: center; min-height: 200px; display: flex; align-items: center; justify-content: center;">
                            <?php 
                            $media_url = ep_get_page_media_url($item['media']);
                            if ($item['media']['type'] === 'video'): 
                            ?>
                                <video controls style="max-width: 100%; max-height: 200px;">
                                    <source src="<?php echo esc_url($media_url); ?>" type="video/mp4">
                                </video>
                            <?php else: ?>
                                <?php if (!empty($item['media']['file_id'])): ?>
                                    <?php echo wp_get_attachment_image($item['media']['file_id'], 'medium', false, array('style' => 'max-width: 100%; height: auto; max-height: 200px;')); ?>
                                <?php elseif ($media_url): ?>
                                    <img src="<?php echo esc_url($media_url); ?>" style="max-width: 100%; height: auto; max-height: 200px;" alt="<?php echo esc_attr($item['media']['alt'] ?? ''); ?>">
                                <?php else: ?>
                                    <span style="color: #999;">لا توجد معاينة</span>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>

                        <!-- Info -->
                        <div style="padding: 15px;">
                            <div style="margin-bottom: 10px;">
                                <strong style="display: block; margin-bottom: 5px;">النوع:</strong>
                                <span style="background: <?php echo $item['media']['type'] === 'video' ? '#d63638' : '#00a32a'; ?>; color: #fff; padding: 3px 8px; border-radius: 3px; font-size: 12px;">
                                    <?php echo $item['media']['type'] === 'video' ? 'فيديو' : 'صورة'; ?>
                                </span>
                                <?php if (isset($item['source']) && $item['source'] === 'assets_folder'): ?>
                                    <span style="background: #2271b1; color: #fff; padding: 3px 8px; border-radius: 3px; font-size: 12px; margin-right: 5px;">
                                        من المجلد
                                    </span>
                                <?php else: ?>
                                    <span style="background: #646970; color: #fff; padding: 3px 8px; border-radius: 3px; font-size: 12px; margin-right: 5px;">
                                        من Meta Box
                                    </span>
                                <?php endif; ?>
                            </div>

                            <?php if (!empty($item['media']['title'])): ?>
                                <div style="margin-bottom: 10px;">
                                    <strong style="display: block; margin-bottom: 5px;">العنوان:</strong>
                                    <span><?php echo esc_html($item['media']['title']); ?></span>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($item['media']['alt'])): ?>
                                <div style="margin-bottom: 10px;">
                                    <strong style="display: block; margin-bottom: 5px;">النص البديل:</strong>
                                    <span><?php echo esc_html($item['media']['alt']); ?></span>
                                </div>
                            <?php endif; ?>

                            <div style="margin-bottom: 10px;">
                                <strong style="display: block; margin-bottom: 5px;">الترتيب:</strong>
                                <span><?php echo isset($item['media']['order']) ? intval($item['media']['order']) : 0; ?></span>
                            </div>

                            <?php if ($media_url): ?>
                                <div style="margin-bottom: 10px;">
                                    <strong style="display: block; margin-bottom: 5px;">الرابط:</strong>
                                    <a href="<?php echo esc_url($media_url); ?>" target="_blank" style="word-break: break-all; font-size: 12px;"><?php echo esc_html($media_url); ?></a>
                                </div>
                            <?php endif; ?>

                            <!-- Actions -->
                            <div style="margin-top: 15px; padding-top: 15px; border-top: 1px solid #ddd; display: flex; gap: 10px;">
                                <?php if (isset($item['source']) && $item['source'] === 'assets_folder'): ?>
                                    <a href="<?php echo esc_url(get_permalink($item['page_id'])); ?>" target="_blank" class="button button-small">
                                        عرض الصفحة
                                    </a>
                                    <a href="<?php echo esc_url(add_query_arg(array(
                                        'page' => 'ep-page-media-dashboard',
                                        'ep_delete_image' => $item['image_path'],
                                        'ep_nonce' => wp_create_nonce('ep_delete_image'),
                                        'filter_page' => $filter_page_id
                                    ), admin_url('admin.php'))); ?>" 
                                       class="button button-small" 
                                       style="color: #b32d2e; border-color: #b32d2e;"
                                       onclick="return confirm('⚠️ هل أنت متأكد من حذف هذه الصورة من المجلد؟\n\n<?php echo esc_js($item['image_name']); ?>');">
                                        حذف من المجلد
                                    </a>
                                <?php else: ?>
                                    <a href="<?php echo esc_url(get_edit_post_link($item['page_id'])); ?>" class="button button-small">
                                        تعديل
                                    </a>
                                    <a href="<?php echo esc_url(wp_nonce_url(add_query_arg(array(
                                        'page' => 'ep-page-media-dashboard',
                                        'ep_delete_media' => '1',
                                        'page_id' => $item['page_id'],
                                        'media_index' => $item['media_index'],
                                        'filter_page' => $filter_page_id
                                    ), admin_url('admin.php')), 'ep_delete_page_media')); ?>" 
                                       class="button button-small" 
                                       style="color: #b32d2e; border-color: #b32d2e;"
                                       onclick="return confirm('هل أنت متأكد من حذف هذه الصورة؟');">
                                        حذف
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <style>
    .ep-media-card {
        transition: transform 0.2s, box-shadow 0.2s;
    }
    .ep-media-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0,0,0,.1);
    }
    </style>
    <?php
}

/**
 * Get images from assets/images folder linked to a page
 */
function ep_get_page_folder_images($page, $images_dir) {
    $images = array();
    
    // Handle page ID instead of object
    if (is_numeric($page)) {
        $page = get_post($page);
    }
    
    if (!is_dir($images_dir) || !$page || !is_object($page)) {
        return $images;
    }
    
    // Get page slug and template
    $page_slug = $page->post_name;
    $page_template = get_post_meta($page->ID, '_wp_page_template', true);
    
    // Try to find matching folder by:
    // 1. Page slug matches folder name
    // 2. Template name matches page-{folder}.php
    $possible_folders = array();
    
    // Add page slug as possible folder
    if ($page_slug) {
        $possible_folders[] = $page_slug;
    }
    
    // Extract folder name from template
    if ($page_template && strpos($page_template, 'page-') === 0) {
        $template_folder = str_replace(array('page-', '.php'), '', $page_template);
        if ($template_folder && $template_folder !== $page_slug) {
            $possible_folders[] = $template_folder;
        }
    }
    
    // Also check folder names that match page title (sanitized)
    $page_title_slug = sanitize_title($page->post_title);
    if ($page_title_slug && !in_array($page_title_slug, $possible_folders)) {
        $possible_folders[] = $page_title_slug;
    }
    
    // Manual mapping for special cases (folder names in assets/images to page slugs)
    $special_mappings = array(
        'buttoned-cover' => array('Buttoned cover', 'buttoned-cover', 'buttoned_cover', 'buttonedcover'),
        'without-rts-button' => array('Without RTS button', 'Without-RTS-button', 'without-rts-button', 'without_rts_button', 'withoutrtsbutton'),
        'covers-selection' => array('covers-selection', 'covers_selection', 'Covers selection', 'coversselection'),
        'images-catalog' => array('images-catalog', 'images_catalog', 'Images catalog'),
        'jars' => array('jars', 'jar', 'Jars', 'cheese', 'honey', 'olive oil', 'pickle', 'Sauces', 'Juices', 'Cosmetics', 'Obesity'),
        'home' => array('home', 'Home'), // Root images and videos for home page
        'about' => array('about', 'About'),
        'contact-us' => array('contact-us', 'contact_us', 'Contact us'),
    );
    
        // Add special mappings to possible folders
        if (isset($special_mappings[$page_slug])) {
            foreach ($special_mappings[$page_slug] as $mapped_folder) {
                if (!in_array($mapped_folder, $possible_folders)) {
                    $possible_folders[] = $mapped_folder;
                }
            }
        }
        
        // Also check template-based mappings
        if ($page_template) {
            $template_key = str_replace(array('page-', '.php'), '', $page_template);
            if (isset($special_mappings[$template_key])) {
                foreach ($special_mappings[$template_key] as $mapped_folder) {
                    if (!in_array($mapped_folder, $possible_folders)) {
                        $possible_folders[] = $mapped_folder;
                    }
                }
            }
        }
    
    // Scan all folders and find matches
    $items = scandir($images_dir);
    $matched_folders = array();
    
    foreach ($items as $item) {
        if ($item === '.' || $item === '..' || !is_dir($images_dir . '/' . $item)) {
            continue;
        }
        
        $folder_slug = sanitize_title($item);
        $folder_lower = strtolower($item);
        
        // Check if this folder matches any possible folder
        foreach ($possible_folders as $possible) {
            $possible_slug = sanitize_title($possible);
            $possible_lower = strtolower($possible);
            
            // Multiple matching strategies
            if ($folder_slug === $possible_slug || 
                $item === $possible || 
                $folder_lower === $possible_lower ||
                str_replace(array(' ', '-', '_'), '', $folder_lower) === str_replace(array(' ', '-', '_'), '', $possible_lower) ||
                $folder_slug === str_replace(array(' ', '-', '_'), '', $possible_lower) ||
                str_replace(array(' ', '-', '_'), '', $folder_lower) === $possible_slug) {
                if (!in_array($item, $matched_folders)) {
                    $matched_folders[] = $item;
                }
                break;
            }
        }
    }
    
    // Collect images from matched folders
    $images_url = get_template_directory_uri() . '/assets/images';
    $allowed_extensions = array('jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'mp4', 'webm', 'mov');
    
    foreach ($matched_folders as $folder) {
        $folder_path = $images_dir . '/' . $folder;
        $folder_images = ep_collect_images_from_folder_for_dashboard($folder_path, $images_url, $folder, $allowed_extensions);
        $images = array_merge($images, $folder_images);
    }
    
    // For home page, also include root level images (for slider: home1.jpeg, ho1.jpeg, him1.jpeg)
    if ($page_slug === 'home' || $page_template === 'page-home.php') {
        $root_pattern = $images_dir . '/*.{jpg,jpeg,png,gif,webp,JPG,JPEG,PNG,GIF,WEBP}';
        $root_files = glob($root_pattern, GLOB_BRACE);
        if (!empty($root_files)) {
            foreach ($root_files as $file_path) {
                $filename = basename($file_path);
                $images[] = array(
                    'name' => $filename,
                    'path' => $filename,
                    'url' => $images_url . '/' . rawurlencode($filename),
                    'size' => filesize($file_path)
                );
            }
        }
        
        // Also include video from assets folder (for video section)
        $assets_dir = get_template_directory() . '/assets';
        $video_pattern = $assets_dir . '/*.{mp4,webm,mov,ogg,ogv,MP4,WEBM,MOV,OGG,OGV}';
        $video_files = glob($video_pattern, GLOB_BRACE);
        if (!empty($video_files)) {
            $assets_url = get_template_directory_uri() . '/assets';
            foreach ($video_files as $file_path) {
                $filename = basename($file_path);
                $images[] = array(
                    'name' => $filename,
                    'path' => '../' . $filename, // Relative path from images to assets
                    'url' => $assets_url . '/' . rawurlencode($filename),
                    'size' => filesize($file_path)
                );
            }
        }
    }
    
    // For about page, also include root level images (always, like home page)
    if ($page_slug === 'about' || $page_template === 'page-about.php') {
        $root_pattern = $images_dir . '/*.{jpg,jpeg,png,gif,webp,JPG,JPEG,PNG,GIF,WEBP}';
        $root_files = glob($root_pattern, GLOB_BRACE);
        if (!empty($root_files)) {
            foreach ($root_files as $file_path) {
                $filename = basename($file_path);
                // Check if already added from matched folders
                $already_added = false;
                foreach ($images as $existing_image) {
                    if ($existing_image['name'] === $filename) {
                        $already_added = true;
                        break;
                    }
                }
                if (!$already_added) {
                    $images[] = array(
                        'name' => $filename,
                        'path' => $filename,
                        'url' => $images_url . '/' . rawurlencode($filename),
                        'size' => filesize($file_path)
                    );
                }
            }
        }
    }
    
    return $images;
}

/**
 * Collect images from a folder for dashboard display
 */
function ep_collect_images_from_folder_for_dashboard($dir, $base_url, $folder_name, $allowed_extensions) {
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
        
        if (is_dir($full_path)) {
            // Recursively get images from subdirectory
            $sub_images = ep_collect_images_from_folder_for_dashboard($full_path, $base_url, $folder_name, $allowed_extensions);
            $images = array_merge($images, $sub_images);
        } else {
            // Check if it's an image file
            $ext = strtolower(pathinfo($item, PATHINFO_EXTENSION));
            if (in_array($ext, $allowed_extensions)) {
                $relative_path = $folder_name . '/' . $item;
                $images[] = array(
                    'name' => $item,
                    'path' => $relative_path,
                    'url' => $base_url . '/' . rawurlencode($folder_name) . '/' . rawurlencode($item),
                    'size' => filesize($full_path)
                );
            }
        }
    }
    
    return $images;
}
