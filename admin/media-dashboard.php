<?php
/**
 * Media Dashboard - لوحة تحكم إدارة الوسائط
 * 
 * صفحة Dashboard لعرض وإدارة جميع الصور والفيديوهات
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Add Media Dashboard Page
 */
function ep_add_media_dashboard_page() {
    add_submenu_page(
        'edit.php?post_type=ep_media',
        'لوحة تحكم الوسائط',
        'لوحة التحكم',
        'manage_options',
        'ep-media-dashboard',
        'ep_media_dashboard_callback'
    );
}
add_action('admin_menu', 'ep_add_media_dashboard_page');

/**
 * Media Dashboard Callback
 */
function ep_media_dashboard_callback() {
    if (!current_user_can('manage_options')) {
        wp_die('ليس لديك صلاحية للوصول إلى هذه الصفحة');
    }
    
    // Handle actions
    if (isset($_POST['ep_bulk_action']) && isset($_POST['ep_media_ids'])) {
        $action = sanitize_text_field($_POST['ep_bulk_action']);
        $ids = array_map('intval', $_POST['ep_media_ids']);
        
        foreach ($ids as $id) {
            if ($action === 'delete') {
                // Delete post only - files remain in folders
                wp_delete_post($id, true);
            } elseif ($action === 'trash') {
                wp_trash_post($id);
            }
        }
        
        echo '<div class="notice notice-success"><p>تم تنفيذ العملية بنجاح</p></div>';
    }
    
    // Handle single delete
    if (isset($_GET['ep_delete_file']) && isset($_GET['post_id']) && isset($_GET['_wpnonce'])) {
        if (wp_verify_nonce($_GET['_wpnonce'], 'ep_delete_file_' . $_GET['post_id'])) {
            $post_id = intval($_GET['post_id']);
            $delete_file = sanitize_text_field($_GET['ep_delete_file']);
            
            if ($delete_file === 'yes') {
                // Delete physical file
                ep_delete_media_physical_file($post_id);
                echo '<div class="notice notice-success"><p>تم حذف الملف بنجاح</p></div>';
            }
        }
    }
    
    // File deletion is disabled - files are not deleted from folders
    
    // Get filter values
    $filter_category = isset($_GET['category']) ? sanitize_text_field($_GET['category']) : '';
    $filter_type = isset($_GET['type']) ? sanitize_text_field($_GET['type']) : '';
    $filter_folder = isset($_GET['folder']) ? sanitize_text_field($_GET['folder']) : '';
    $filter_page = isset($_GET['page_id']) ? intval($_GET['page_id']) : 0;
    $search = isset($_GET['s']) ? sanitize_text_field($_GET['s']) : '';
    
    // Build query args
    $args = array(
        'post_type' => 'ep_media',
        'posts_per_page' => 50,
        'paged' => isset($_GET['paged']) ? intval($_GET['paged']) : 1,
        's' => $search,
        'meta_key' => '_ep_media_display_order',
        'orderby' => 'meta_value_num',
        'order' => 'ASC'
    );
    
    $meta_query = array();
    
    if ($filter_category) {
        $meta_query[] = array(
            'key' => '_ep_media_category',
            'value' => $filter_category,
            'compare' => '='
        );
    }
    
    if ($filter_type) {
        $meta_query[] = array(
            'key' => '_ep_media_type',
            'value' => $filter_type,
            'compare' => '='
        );
    }
    
    if ($filter_folder) {
        $meta_query[] = array(
            'key' => '_ep_media_folder',
            'value' => $filter_folder,
            'compare' => '='
        );
    }
    
    if ($filter_page) {
        $meta_query[] = array(
            'key' => '_ep_media_page_assignment',
            'value' => $filter_page,
            'compare' => '='
        );
    }
    
    if (!empty($meta_query)) {
        $args['meta_query'] = $meta_query;
    }
    
    $media_query = new WP_Query($args);
    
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
    <div class="wrap">
        <h1 class="wp-heading-inline">لوحة تحكم الوسائط</h1>
        <a href="<?php echo admin_url('post-new.php?post_type=ep_media'); ?>" class="page-title-action">إضافة جديد</a>
        <hr class="wp-header-end">
        
        <!-- Filters -->
        <div class="tablenav top">
            <form method="get" action="" style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                <input type="hidden" name="post_type" value="ep_media">
                <input type="hidden" name="page" value="ep-media-dashboard">
                
                <input type="search" name="s" value="<?php echo esc_attr($search); ?>" placeholder="بحث..." style="width: 200px;">
                
                <select name="type" style="width: 150px;">
                    <option value="">جميع الأنواع</option>
                    <option value="image" <?php selected($filter_type, 'image'); ?>>صور</option>
                    <option value="video" <?php selected($filter_type, 'video'); ?>>فيديوهات</option>
                </select>
                
                <select name="category" style="width: 150px;">
                    <option value="">جميع التصنيفات</option>
                    <option value="jars" <?php selected($filter_category, 'jars'); ?>>البرطمانات</option>
                    <option value="covers" <?php selected($filter_category, 'covers'); ?>>الأغطية</option>
                    <option value="slider" <?php selected($filter_category, 'slider'); ?>>السلايدر</option>
                    <option value="products" <?php selected($filter_category, 'products'); ?>>المنتجات</option>
                    <option value="general" <?php selected($filter_category, 'general'); ?>>عام</option>
                </select>
                
                <?php if (!empty($folders)): ?>
                <select name="folder" style="width: 150px;">
                    <option value="">جميع المجلدات</option>
                    <?php foreach ($folders as $folder_name): ?>
                        <option value="<?php echo esc_attr($folder_name); ?>" <?php selected($filter_folder, $folder_name); ?>>
                            <?php echo esc_html($folder_name); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php endif; ?>
                
                <?php
                $pages = get_pages();
                if (!empty($pages)):
                ?>
                <select name="page_id" style="width: 200px;">
                    <option value="">جميع الصفحات</option>
                    <?php foreach ($pages as $page): ?>
                        <option value="<?php echo esc_attr($page->ID); ?>" <?php selected($filter_page, $page->ID); ?>>
                            <?php echo esc_html($page->post_title); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php endif; ?>
                
                <button type="submit" class="button">تصفية</button>
                <a href="<?php echo admin_url('admin.php?page=ep-media-dashboard'); ?>" class="button">إعادة تعيين</a>
            </form>
        </div>
        
        <!-- Bulk Actions Form -->
        <form method="post" action="" id="ep-bulk-form">
            <div class="tablenav top">
                <div class="alignleft actions bulkactions">
                    <select name="ep_bulk_action" id="ep-bulk-action-selector">
                        <option value="">إجراءات جماعية</option>
                        <option value="delete">حذف</option>
                        <option value="trash">نقل للمهملات</option>
                    </select>
                    <button type="submit" class="button action" id="ep-do-bulk-action">تطبيق</button>
                </div>
            </div>
            
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <td class="manage-column column-cb check-column">
                            <input type="checkbox" id="ep-select-all">
                        </td>
                        <th class="manage-column column-title column-primary">المعاينة</th>
                        <th class="manage-column">العنوان</th>
                        <th class="manage-column">النوع</th>
                        <th class="manage-column">التصنيف</th>
                        <th class="manage-column">المجلد</th>
                        <th class="manage-column">الصفحة</th>
                        <th class="manage-column">الترتيب</th>
                        <th class="manage-column">الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($media_query->have_posts()): ?>
                        <?php while ($media_query->have_posts()): $media_query->the_post(); ?>
                            <?php
                            $post_id = get_the_ID();
                            $media_type = get_post_meta($post_id, '_ep_media_type', true);
                            $media_category = get_post_meta($post_id, '_ep_media_category', true);
                            $media_folder = get_post_meta($post_id, '_ep_media_folder', true);
                            $page_assignment = get_post_meta($post_id, '_ep_media_page_assignment', true);
                            $display_order = get_post_meta($post_id, '_ep_media_display_order', true);
                            $media_url = ep_get_media_url($post_id);
                            $page_title = '';
                            if ($page_assignment) {
                                $page = get_post($page_assignment);
                                $page_title = $page ? $page->post_title : '';
                            }
                            ?>
                            <tr>
                                <th scope="row" class="check-column">
                                    <input type="checkbox" name="ep_media_ids[]" value="<?php echo $post_id; ?>">
                                </th>
                                <td class="column-title column-primary">
                                    <?php if ($media_url): ?>
                                        <?php if ($media_type === 'video'): ?>
                                            <video width="100" height="60" controls style="max-width: 100px;">
                                                <source src="<?php echo esc_url($media_url); ?>" type="video/mp4">
                                            </video>
                                        <?php else: ?>
                                            <?php echo get_the_post_thumbnail($post_id, array(100, 60)); ?>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span style="color: #999;">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong>
                                        <a href="<?php echo get_edit_post_link($post_id); ?>">
                                            <?php echo get_the_title(); ?>
                                        </a>
                                    </strong>
                                </td>
                                <td><?php echo esc_html($media_type === 'video' ? 'فيديو' : 'صورة'); ?></td>
                                <td><?php echo esc_html($media_category ?: '—'); ?></td>
                                <td><?php echo esc_html($media_folder ?: '—'); ?></td>
                                <td>
                                    <?php if ($page_title): ?>
                                        <a href="<?php echo get_edit_post_link($page_assignment); ?>" target="_blank">
                                            <?php echo esc_html($page_title); ?>
                                        </a>
                                    <?php else: ?>
                                        <span style="color: #999;">جميع الصفحات</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo esc_html($display_order ?: 0); ?></td>
                                <td>
                                    <a href="<?php echo get_edit_post_link($post_id); ?>" class="button button-small">تعديل</a>
                                    <a href="<?php echo get_delete_post_link($post_id, '', true); ?>" class="button button-small" onclick="return confirm('هل أنت متأكد من حذف العنصر من قاعدة البيانات؟\n\nملاحظة: الملفات الفعلية لن تُحذف من المجلدات.');">حذف العنصر</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" style="text-align: center; padding: 20px;">
                                <p>لا توجد وسائط</p>
                                <a href="<?php echo admin_url('post-new.php?post_type=ep_media'); ?>" class="button">إضافة وسائط جديدة</a>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </form>
        
        <!-- Pagination -->
        <?php if ($media_query->max_num_pages > 1): ?>
            <div class="tablenav bottom">
                <div class="tablenav-pages">
                    <?php
                    echo paginate_links(array(
                        'base' => add_query_arg('paged', '%#%'),
                        'format' => '',
                        'prev_text' => '&laquo;',
                        'next_text' => '&raquo;',
                        'total' => $media_query->max_num_pages,
                        'current' => isset($_GET['paged']) ? intval($_GET['paged']) : 1
                    ));
                    ?>
                </div>
            </div>
        <?php endif; ?>
        
        <?php wp_reset_postdata(); ?>
    </div>
    
    <style>
    .wp-list-table th.column-title {
        width: 120px;
    }
    .wp-list-table td {
        vertical-align: middle;
    }
    .wp-list-table img {
        max-width: 100px;
        height: auto;
        border-radius: 4px;
    }
    .wp-list-table video {
        max-width: 100px;
        border-radius: 4px;
    }
    </style>
    
    <script>
    jQuery(document).ready(function($) {
        $('#ep-select-all').on('change', function() {
            $('input[name="ep_media_ids[]"]').prop('checked', this.checked);
        });
        
        $('#ep-do-bulk-action').on('click', function(e) {
            var action = $('#ep-bulk-action-selector').val();
            if (!action) {
                e.preventDefault();
                alert('يرجى اختيار إجراء');
                return false;
            }
            
            var checked = $('input[name="ep_media_ids[]"]:checked').length;
            if (checked === 0) {
                e.preventDefault();
                alert('يرجى اختيار عنصر واحد على الأقل');
                return false;
            }
            
            if (action === 'delete') {
                if (!confirm('هل أنت متأكد من حذف العناصر المحددة؟')) {
                    e.preventDefault();
                    return false;
                }
            }
        });
    });
    </script>
    <?php
}