<?php
/**
 * Orders Manager - إدارة الطلبات والمبيعات
 * نظام إدارة شامل للطلبات من Dashboard
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Enqueue admin styles
 */
function ep_orders_admin_styles($hook) {
    global $post_type;
    
    if ($post_type === 'ep_order' || ($hook === 'edit.php' && isset($_GET['post_type']) && $_GET['post_type'] === 'ep_order')) {
        wp_enqueue_style('ep-orders-manager', get_template_directory_uri() . '/admin/css/orders-manager.css', array(), '1.0.0');
    }
}
add_action('admin_enqueue_scripts', 'ep_orders_admin_styles');

/**
 * Add stats to orders list page
 */
function ep_add_orders_stats() {
    global $typenow;
    
    if ($typenow === 'ep_order') {
        $pending = get_posts(array(
            'post_type' => 'ep_order',
            'post_status' => 'publish',
            'meta_query' => array(
                array('key' => '_ep_order_status', 'value' => 'pending')
            ),
            'posts_per_page' => -1,
            'fields' => 'ids'
        ));
        
        $processing = get_posts(array(
            'post_type' => 'ep_order',
            'post_status' => 'publish',
            'meta_query' => array(
                array('key' => '_ep_order_status', 'value' => 'processing')
            ),
            'posts_per_page' => -1,
            'fields' => 'ids'
        ));
        
        $completed = get_posts(array(
            'post_type' => 'ep_order',
            'post_status' => 'publish',
            'meta_query' => array(
                array('key' => '_ep_order_status', 'value' => 'completed')
            ),
            'posts_per_page' => -1,
            'fields' => 'ids'
        ));
        
        $all_orders = get_posts(array(
            'post_type' => 'ep_order',
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'fields' => 'ids'
        ));
        
        ?>
        <script>
        jQuery(document).ready(function($) {
            var statsHTML = '<div class="ep-orders-stats" style="margin: 20px 0 30px 0;">' +
                '<div class="ep-stat-card total">' +
                '<div class="ep-stat-icon">📊</div>' +
                '<div class="ep-stat-label">إجمالي الطلبات</div>' +
                '<div class="ep-stat-value"><?php echo count($all_orders); ?></div>' +
                '</div>' +
                '<div class="ep-stat-card pending">' +
                '<div class="ep-stat-icon">⏳</div>' +
                '<div class="ep-stat-label">قيد الانتظار</div>' +
                '<div class="ep-stat-value"><?php echo count($pending); ?></div>' +
                '</div>' +
                '<div class="ep-stat-card processing">' +
                '<div class="ep-stat-icon">⚙️</div>' +
                '<div class="ep-stat-label">قيد المعالجة</div>' +
                '<div class="ep-stat-value"><?php echo count($processing); ?></div>' +
                '</div>' +
                '<div class="ep-stat-card completed">' +
                '<div class="ep-stat-icon">✅</div>' +
                '<div class="ep-stat-label">مكتملة</div>' +
                '<div class="ep-stat-value"><?php echo count($completed); ?></div>' +
                '</div>' +
                '</div>';
            
            // Insert after the h1 title
            $('.wrap h1.wp-heading-inline').after(statsHTML);
        });
        </script>
        <?php
    }
}
add_action('admin_footer', 'ep_add_orders_stats');

/**
 * Wrap orders table in styled container
 */
function ep_wrap_orders_table_start() {
    global $typenow;
    if ($typenow === 'ep_order') {
        echo '<div class="ep-orders-table-wrapper">';
    }
}
add_action('admin_footer', 'ep_wrap_orders_table_start', 1);

function ep_wrap_orders_table_end() {
    global $typenow;
    if ($typenow === 'ep_order') {
        echo '</div>';
    }
}
add_action('admin_footer', 'ep_wrap_orders_table_end', 999);

/**
 * Add custom classes to orders table
 */
function ep_orders_table_class($classes) {
    global $typenow;
    if ($typenow === 'ep_order') {
        $classes .= ' ep-orders-table';
    }
    return $classes;
}
add_filter('admin_body_class', 'ep_orders_table_class');

/**
 * Register Custom Post Type for Orders
 */
function ep_register_orders_post_type() {
    $labels = array(
        'name'                  => 'الطلبات والمبيعات',
        'singular_name'         => 'طلب',
        'menu_name'             => 'المبيعات والطلبات',
        'add_new'               => 'إضافة جديد',
        'add_new_item'          => 'إضافة طلب جديد',
        'edit_item'             => 'تعديل الطلب',
        'new_item'              => 'طلب جديد',
        'view_item'             => 'عرض الطلب',
        'search_items'          => 'بحث',
        'not_found'             => 'لا توجد طلبات',
        'not_found_in_trash'    => 'لا توجد في المهملات',
        'all_items'             => 'جميع الطلبات',
    );

    $args = array(
        'labels'                => $labels,
        'public'                => false,
        'show_ui'               => true,
        'show_in_menu'          => true,
        'menu_icon'             => 'dashicons-cart',
        'menu_position'         => 25,
        'capability_type'       => 'post',
        'hierarchical'          => false,
        'supports'              => array('title'),
        'has_archive'           => false,
        'rewrite'               => false,
        'query_var'             => false,
    );

    register_post_type('ep_order', $args);
}
add_action('init', 'ep_register_orders_post_type');

/**
 * Add Meta Boxes for Orders
 */
function ep_add_order_meta_boxes() {
    add_meta_box(
        'ep_order_details',
        'تفاصيل الطلب',
        'ep_order_details_callback',
        'ep_order',
        'normal',
        'high'
    );
    
    add_meta_box(
        'ep_order_customer',
        'بيانات العميل',
        'ep_order_customer_callback',
        'ep_order',
        'normal',
        'high'
    );
    
    add_meta_box(
        'ep_order_status',
        'حالة الطلب',
        'ep_order_status_callback',
        'ep_order',
        'side',
        'high'
    );
}
add_action('add_meta_boxes', 'ep_add_order_meta_boxes');

/**
 * Order Details Meta Box Callback
 */
function ep_order_details_callback($post) {
    wp_nonce_field('ep_order_save', 'ep_order_nonce');
    
    $order_items = get_post_meta($post->ID, '_ep_order_items', true);
    $order_total = get_post_meta($post->ID, '_ep_order_total', true);
    $order_date = get_post_meta($post->ID, '_ep_order_date', true);
    
    if (!is_array($order_items)) {
        $order_items = array();
    }
    
    ?>
    <div class="ep-order-details-card">
        <div style="margin-bottom: 20px;">
            <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #374151;">تاريخ الطلب</label>
            <input type="datetime-local" name="ep_order_date" value="<?php echo esc_attr($order_date ? date('Y-m-d\TH:i', strtotime($order_date)) : date('Y-m-d\TH:i')); ?>" class="regular-text" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px;">
        </div>
        
        <div style="margin-bottom: 20px;">
            <label style="display: block; margin-bottom: 12px; font-weight: 600; color: #374151;">المنتجات</label>
            <div id="order-items-list">
                <?php if (!empty($order_items)): ?>
                    <ul class="ep-order-items-list">
                        <?php foreach ($order_items as $item): ?>
                            <li class="ep-order-item">
                                <span class="ep-order-item-name"><?php echo esc_html($item['name']); ?></span>
                                <div class="ep-order-item-meta">
                                    <?php if (!empty($item['size'])): ?>
                                        <span class="ep-order-item-size">المقاس: <?php echo esc_html($item['size']); ?></span>
                                    <?php endif; ?>
                                    <span class="ep-order-item-qty"><?php echo esc_html($item['quantity']); ?> قطعة</span>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p style="color: #6b7280; padding: 20px; text-align: center; background: #f9fafb; border-radius: 8px;">لا توجد منتجات في هذا الطلب</p>
                <?php endif; ?>
            </div>
        </div>
        
        <div style="padding: 20px; background: linear-gradient(135deg, #EC4899 0%, #8B5CF6 100%); border-radius: 8px; text-align: center;">
            <label style="display: block; margin-bottom: 8px; font-weight: 600; color: white; font-size: 14px;">المجموع الكلي</label>
            <strong style="font-size: 28px; color: white; font-weight: 700;"><?php echo esc_html($order_total ?: '0'); ?> منتج</strong>
        </div>
    </div>
    <?php
}

/**
 * Order Customer Meta Box Callback
 */
function ep_order_customer_callback($post) {
    $customer_name = get_post_meta($post->ID, '_ep_customer_name', true);
    $customer_phone = get_post_meta($post->ID, '_ep_customer_phone', true);
    $customer_email = get_post_meta($post->ID, '_ep_customer_email', true);
    $customer_address = get_post_meta($post->ID, '_ep_customer_address', true);
    $customer_notes = get_post_meta($post->ID, '_ep_customer_notes', true);
    
    ?>
    <div class="ep-order-details-card">
        <div style="margin-bottom: 20px;">
            <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #374151;">الاسم الكامل</label>
            <input type="text" name="ep_customer_name" value="<?php echo esc_attr($customer_name); ?>" class="regular-text" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px;">
        </div>
        
        <div style="margin-bottom: 20px;">
            <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #374151;">رقم الهاتف</label>
            <div style="display: flex; gap: 10px; align-items: center;">
                <input type="tel" name="ep_customer_phone" value="<?php echo esc_attr($customer_phone); ?>" class="regular-text" style="flex: 1; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px;">
                <?php if ($customer_phone): ?>
                    <a href="tel:<?php echo esc_attr($customer_phone); ?>" class="ep-quick-action-btn phone" target="_blank">
                        <i class="fas fa-phone"></i> اتصل
                    </a>
                    <a href="https://wa.me/<?php echo esc_attr(preg_replace('/[^0-9]/', '', $customer_phone)); ?>" class="ep-quick-action-btn whatsapp" target="_blank">
                        <i class="fab fa-whatsapp"></i> واتساب
                    </a>
                <?php endif; ?>
            </div>
        </div>
        
        <div style="margin-bottom: 20px;">
            <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #374151;">البريد الإلكتروني</label>
            <div style="display: flex; gap: 10px; align-items: center;">
                <input type="email" name="ep_customer_email" value="<?php echo esc_attr($customer_email); ?>" class="regular-text" style="flex: 1; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px;">
                <?php if ($customer_email): ?>
                    <a href="mailto:<?php echo esc_attr($customer_email); ?>" class="ep-quick-action-btn email" target="_blank">
                        <i class="fas fa-envelope"></i> إرسال
                    </a>
                <?php endif; ?>
            </div>
        </div>
        
        <div style="margin-bottom: 20px;">
            <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #374151;">العنوان</label>
            <textarea name="ep_customer_address" rows="3" class="large-text" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px; resize: vertical;"><?php echo esc_textarea($customer_address); ?></textarea>
        </div>
        
        <div>
            <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #374151;">ملاحظات</label>
            <textarea name="ep_customer_notes" rows="3" class="large-text" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px; resize: vertical;"><?php echo esc_textarea($customer_notes); ?></textarea>
        </div>
    </div>
    <?php
}

/**
 * Order Status Meta Box Callback
 */
function ep_order_status_callback($post) {
    $order_status = get_post_meta($post->ID, '_ep_order_status', true);
    if (empty($order_status)) {
        $order_status = 'pending';
    }
    
    $status_colors = array(
        'pending' => '#f59e0b',
        'processing' => '#3b82f6',
        'completed' => '#10b981',
        'cancelled' => '#ef4444',
    );
    
    ?>
    <div style="padding: 15px; background: #f9fafb; border-radius: 8px;">
        <label style="display: block; margin-bottom: 10px; font-weight: 600; color: #374151;">حالة الطلب</label>
        <select name="ep_order_status" style="width: 100%; padding: 12px; border: 2px solid #d1d5db; border-radius: 8px; font-size: 14px; font-weight: 600; background: white; cursor: pointer;">
            <option value="pending" <?php selected($order_status, 'pending'); ?>>⏳ قيد الانتظار</option>
            <option value="processing" <?php selected($order_status, 'processing'); ?>>⚙️ قيد المعالجة</option>
            <option value="completed" <?php selected($order_status, 'completed'); ?>>✅ مكتمل</option>
            <option value="cancelled" <?php selected($order_status, 'cancelled'); ?>>❌ ملغي</option>
        </select>
        <div style="margin-top: 15px; padding: 12px; background: white; border-radius: 8px; border-right: 4px solid <?php echo esc_attr($status_colors[$order_status] ?? '#f59e0b'); ?>;">
            <div style="font-size: 12px; color: #6b7280; margin-bottom: 5px;">الحالة الحالية:</div>
            <div style="font-weight: 700; color: <?php echo esc_attr($status_colors[$order_status] ?? '#f59e0b'); ?>;">
                <?php
                $status_labels = array(
                    'pending' => '⏳ قيد الانتظار',
                    'processing' => '⚙️ قيد المعالجة',
                    'completed' => '✅ مكتمل',
                    'cancelled' => '❌ ملغي',
                );
                echo esc_html($status_labels[$order_status] ?? 'قيد الانتظار');
                ?>
            </div>
        </div>
    </div>
    <?php
}

/**
 * Save Order Meta Boxes
 */
function ep_save_order_meta($post_id) {
    if (!isset($_POST['ep_order_nonce']) || !wp_verify_nonce($_POST['ep_order_nonce'], 'ep_order_save')) {
        return;
    }

    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    if (get_post_type($post_id) !== 'ep_order') {
        return;
    }

    // Save order details
    if (isset($_POST['ep_order_date'])) {
        update_post_meta($post_id, '_ep_order_date', sanitize_text_field($_POST['ep_order_date']));
    }
    
    if (isset($_POST['ep_order_total'])) {
        update_post_meta($post_id, '_ep_order_total', sanitize_text_field($_POST['ep_order_total']));
    }

    // Save customer data
    $fields = array(
        'ep_customer_name' => '_ep_customer_name',
        'ep_customer_phone' => '_ep_customer_phone',
        'ep_customer_email' => '_ep_customer_email',
        'ep_customer_address' => '_ep_customer_address',
        'ep_customer_notes' => '_ep_customer_notes',
        'ep_order_status' => '_ep_order_status',
    );

    foreach ($fields as $field => $meta_key) {
        if (isset($_POST[$field])) {
            if ($field === 'ep_customer_address' || $field === 'ep_customer_notes') {
                update_post_meta($post_id, $meta_key, sanitize_textarea_field($_POST[$field]));
            } else {
                update_post_meta($post_id, $meta_key, sanitize_text_field($_POST[$field]));
            }
        }
    }
}
add_action('save_post', 'ep_save_order_meta');

/**
 * Custom Columns for Orders List
 */
function ep_order_custom_columns($columns) {
    $new_columns = array();
    $new_columns['cb'] = $columns['cb'];
    $new_columns['title'] = 'رقم الطلب';
    $new_columns['customer'] = 'العميل';
    $new_columns['phone'] = 'الهاتف';
    $new_columns['items'] = 'المنتجات';
    $new_columns['total'] = 'المجموع';
    $new_columns['status'] = 'الحالة';
    $new_columns['date'] = 'التاريخ';
    return $new_columns;
}
add_filter('manage_ep_order_posts_columns', 'ep_order_custom_columns');

/**
 * Custom Column Content
 */
function ep_order_custom_column_content($column, $post_id) {
    switch ($column) {
        case 'customer':
            $name = get_post_meta($post_id, '_ep_customer_name', true);
            echo esc_html($name ?: '-');
            break;
            
        case 'phone':
            $phone = get_post_meta($post_id, '_ep_customer_phone', true);
            if ($phone) {
                echo '<a href="tel:' . esc_attr($phone) . '">' . esc_html($phone) . '</a>';
            } else {
                echo '-';
            }
            break;
            
        case 'items':
            $items = get_post_meta($post_id, '_ep_order_items', true);
            if (is_array($items) && !empty($items)) {
                echo count($items) . ' منتج';
            } else {
                echo '0';
            }
            break;
            
        case 'total':
            $total = get_post_meta($post_id, '_ep_order_total', true);
            echo '<strong style="color: #EC4899;">' . esc_html($total ?: '0') . ' منتج</strong>';
            break;
            
        case 'status':
            $status = get_post_meta($post_id, '_ep_order_status', true);
            $status_labels = array(
                'pending' => 'قيد الانتظار',
                'processing' => 'قيد المعالجة',
                'completed' => 'مكتمل',
                'cancelled' => 'ملغي',
            );
            $status_colors = array(
                'pending' => '#f59e0b',
                'processing' => '#3b82f6',
                'completed' => '#10b981',
                'cancelled' => '#ef4444',
            );
            $label = $status_labels[$status] ?? 'قيد الانتظار';
            $color = $status_colors[$status] ?? '#f59e0b';
            echo '<span style="background: ' . esc_attr($color) . '; color: white; padding: 4px 12px; border-radius: 12px; font-size: 12px; font-weight: bold;">' . esc_html($label) . '</span>';
            break;
    }
}
add_action('manage_ep_order_posts_custom_column', 'ep_order_custom_column_content', 10, 2);

/**
 * Create Order from Checkout (AJAX)
 */
function ep_create_order_from_checkout() {
    // Set proper headers
    header('Content-Type: application/json');
    
    // Verify nonce
    $nonce = isset($_POST['nonce']) ? $_POST['nonce'] : '';
    if (empty($nonce) || !wp_verify_nonce($nonce, 'ep_checkout_nonce')) {
        wp_send_json_error(array('message' => 'خطأ في التحقق من الأمان'));
        return;
    }
    
    $customer_name = isset($_POST['customer_name']) ? sanitize_text_field($_POST['customer_name']) : '';
    $customer_phone = isset($_POST['customer_phone']) ? sanitize_text_field($_POST['customer_phone']) : '';
    $customer_email = isset($_POST['customer_email']) ? sanitize_email($_POST['customer_email']) : '';
    $customer_address = isset($_POST['customer_address']) ? sanitize_textarea_field($_POST['customer_address']) : '';
    $customer_notes = isset($_POST['customer_notes']) ? sanitize_textarea_field($_POST['customer_notes']) : '';
    
    // Get items - can be JSON string or array
    $order_items_raw = isset($_POST['items']) ? $_POST['items'] : '';
    $order_items = array();
    
    if (is_string($order_items_raw)) {
        $order_items = json_decode(stripslashes($order_items_raw), true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $order_items = array();
        }
    } elseif (is_array($order_items_raw)) {
        $order_items = $order_items_raw;
    }
    
    
    if (empty($customer_name) || empty($customer_phone)) {
        wp_send_json_error(array('message' => 'الاسم ورقم الهاتف مطلوبان'));
        return;
    }
    
    if (empty($order_items) || !is_array($order_items)) {
        wp_send_json_error(array('message' => 'لا توجد منتجات في الطلب'));
        return;
    }
    
    // Calculate total
    $total = 0;
    $sanitized_items = array();
    foreach ($order_items as $item) {
        $qty = isset($item['qty']) ? intval($item['qty']) : (isset($item['quantity']) ? intval($item['quantity']) : 1);
        $total += $qty;
        $sanitized_items[] = array(
            'name' => isset($item['title']) ? sanitize_text_field($item['title']) : (isset($item['name']) ? sanitize_text_field($item['name']) : 'منتج'),
            'quantity' => $qty,
            'size' => isset($item['size']) ? sanitize_text_field($item['size']) : '',
        );
    }
    
    // Create order post
    $order_title = 'طلب من ' . $customer_name . ' - ' . date('Y-m-d H:i');
    $order_data = array(
        'post_title' => $order_title,
        'post_status' => 'publish',
        'post_type' => 'ep_order',
    );
    
    $order_id = wp_insert_post($order_data);
    
    if (is_wp_error($order_id)) {
        wp_send_json_error(array('message' => 'فشل إنشاء الطلب: ' . $order_id->get_error_message()));
        return;
    }
    
    if (!$order_id) {
        wp_send_json_error(array('message' => 'فشل إنشاء الطلب'));
        return;
    }
    
    // Save order meta
    update_post_meta($order_id, '_ep_customer_name', $customer_name);
    update_post_meta($order_id, '_ep_customer_phone', $customer_phone);
    update_post_meta($order_id, '_ep_customer_email', $customer_email);
    update_post_meta($order_id, '_ep_customer_address', $customer_address);
    update_post_meta($order_id, '_ep_customer_notes', $customer_notes);
    update_post_meta($order_id, '_ep_order_items', $sanitized_items);
    update_post_meta($order_id, '_ep_order_total', $total);
    update_post_meta($order_id, '_ep_order_date', current_time('mysql'));
    update_post_meta($order_id, '_ep_order_status', 'pending');
    
    
    wp_send_json_success(array(
        'message' => 'تم حفظ الطلب بنجاح',
        'order_id' => $order_id,
    ));
}
add_action('wp_ajax_ep_create_order', 'ep_create_order_from_checkout');
add_action('wp_ajax_nopriv_ep_create_order', 'ep_create_order_from_checkout');
