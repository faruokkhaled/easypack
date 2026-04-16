<?php
/**
 * Page Content Manager Extended - إدارة محتوى جميع الصفحات
 * 
 * نظام إدارة جميع النصوص والفقرات لجميع الصفحات من Dashboard
 */

if (!defined('ABSPATH')) {
    exit;
}

// ============================================
// Home Page Content Manager
// ============================================

/**
 * Home Page Content Meta Box Callback
 */
function ep_home_content_callback($post) {
    wp_nonce_field('ep_home_content_save', 'ep_home_content_nonce');
    
    $content_data = get_post_meta($post->ID, '_ep_home_content', true);
    if (!is_array($content_data)) {
        $content_data = array();
    }
    
    // Default values
    $products_title = isset($content_data['products_title']) ? $content_data['products_title'] : 'اكتشف تشكيلتنا الواسعة';
    $about_subtitle = isset($content_data['about_subtitle']) ? $content_data['about_subtitle'] : 'من نحن';
    $about_title = isset($content_data['about_title']) ? $content_data['about_title'] : 'شريكك الأمثل في حلول التعبئة والتغليف';
    $about_description = isset($content_data['about_description']) ? $content_data['about_description'] : 'منذ عام 2010، نسعى لنكون الشريك الأمثل في توفير حلول التعبئة والتغليف الزجاجية عالية الجودة للصناعات الغذائية والكوزماتيكية. نلتزم بتقديم منتجات تلبي معايير السلامة والصحة العالمية، مع خدمة عملاء مميزة وتوصيل سريع لجميع المحافظات.';
    $about_features = isset($content_data['about_features']) && is_array($content_data['about_features']) ? $content_data['about_features'] : array(
        'شهادات جودة ISO',
        'تشكيلة واسعة',
        'مصنع حديث',
        'خدمة 24/7'
    );
    $industries_title = isset($content_data['industries_title']) ? $content_data['industries_title'] : 'مجالات استخدام البرطمانات الزجاجية';
    $industries_subtitle = isset($content_data['industries_subtitle']) ? $content_data['industries_subtitle'] : 'نخدم مجموعة واسعة من الصناعات والقطاعات. من المنتجات الغذائية إلى المستحضرات التجميلية، لدينا حلول تغليف مناسبة لكل احتياج.';
    
    ?>
    <div class="ep-content-manager" style="padding: 15px;">
        <style>
        .ep-content-section {
            margin-bottom: 30px;
            padding: 20px;
            background: #f9f9f9;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        .ep-content-section h3 {
            margin-top: 0;
            padding-bottom: 10px;
            border-bottom: 2px solid #0073aa;
            color: #23282d;
        }
        .ep-content-field {
            margin-bottom: 20px;
        }
        .ep-content-field label {
            display: block;
            font-weight: 600;
            margin-bottom: 5px;
            color: #23282d;
        }
        .ep-content-field textarea {
            width: 100%;
            min-height: 100px;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-family: inherit;
            font-size: 14px;
        }
        .ep-content-field input[type="text"] {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }
        .ep-feature-list-item {
            background: #fff;
            padding: 10px;
            margin-bottom: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            display: flex;
            gap: 10px;
        }
        .ep-feature-list-item input {
            flex: 1;
        }
        .ep-add-item-btn {
            background: #0073aa;
            color: #fff;
            border: none;
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            margin-top: 10px;
        }
        .ep-add-item-btn:hover {
            background: #005a87;
        }
        .ep-remove-item-btn {
            background: #dc3232;
            color: #fff;
            border: none;
            padding: 5px 10px;
            border-radius: 3px;
            cursor: pointer;
            font-size: 12px;
        }
        .ep-remove-item-btn:hover {
            background: #a00;
        }
        </style>
        
        <!-- Products Section -->
        <div class="ep-content-section">
            <h3>قسم المنتجات (Products Section)</h3>
            <div class="ep-content-field">
                <label for="ep_products_title">عنوان القسم</label>
                <input type="text" id="ep_products_title" name="ep_home_content[products_title]" value="<?php echo esc_attr($products_title); ?>">
            </div>
        </div>
        
        <!-- About Section -->
        <div class="ep-content-section">
            <h3>قسم من نحن (About Section)</h3>
            <div class="ep-content-field">
                <label for="ep_about_subtitle">العنوان الفرعي</label>
                <input type="text" id="ep_about_subtitle" name="ep_home_content[about_subtitle]" value="<?php echo esc_attr($about_subtitle); ?>">
            </div>
            <div class="ep-content-field">
                <label for="ep_about_title">العنوان الرئيسي</label>
                <input type="text" id="ep_about_title" name="ep_home_content[about_title]" value="<?php echo esc_attr($about_title); ?>">
            </div>
            <div class="ep-content-field">
                <label for="ep_about_description">الوصف</label>
                <textarea id="ep_about_description" name="ep_home_content[about_description]" rows="4"><?php echo esc_textarea($about_description); ?></textarea>
            </div>
            <div class="ep-content-field">
                <label>المميزات (Features)</label>
                <div id="ep-about-features-list">
                    <?php foreach ($about_features as $index => $feature): ?>
                        <div class="ep-feature-list-item">
                            <input type="text" name="ep_home_content[about_features][<?php echo $index; ?>]" value="<?php echo esc_attr($feature); ?>" required>
                            <button type="button" class="ep-remove-item-btn" onclick="epRemoveHomeFeature(this)">حذف</button>
                        </div>
                    <?php endforeach; ?>
                </div>
                <button type="button" class="ep-add-item-btn" onclick="epAddHomeFeature()">+ إضافة ميزة جديدة</button>
            </div>
        </div>
        
        <!-- Industries Section -->
        <div class="ep-content-section">
            <h3>قسم مجالات الاستخدام (Industries Section)</h3>
            <div class="ep-content-field">
                <label for="ep_industries_title">عنوان القسم</label>
                <input type="text" id="ep_industries_title" name="ep_home_content[industries_title]" value="<?php echo esc_attr($industries_title); ?>">
            </div>
            <div class="ep-content-field">
                <label for="ep_industries_subtitle">الوصف</label>
                <textarea id="ep_industries_subtitle" name="ep_home_content[industries_subtitle]" rows="3"><?php echo esc_textarea($industries_subtitle); ?></textarea>
            </div>
        </div>
        
        <script>
        let homeFeatureIndex = <?php echo count($about_features); ?>;
        
        function epAddHomeFeature() {
            const wrapper = document.getElementById('ep-about-features-list');
            const item = document.createElement('div');
            item.className = 'ep-feature-list-item';
            item.innerHTML = `
                <input type="text" name="ep_home_content[about_features][${homeFeatureIndex}]" value="" required>
                <button type="button" class="ep-remove-item-btn" onclick="epRemoveHomeFeature(this)">حذف</button>
            `;
            wrapper.appendChild(item);
            homeFeatureIndex++;
        }
        
        function epRemoveHomeFeature(btn) {
            if (confirm('هل أنت متأكد من حذف هذه الميزة؟')) {
                btn.closest('.ep-feature-list-item').remove();
            }
        }
        </script>
    </div>
    <?php
}

/**
 * Save Home Page Content
 */
function ep_save_home_content($post_id) {
    if (!isset($_POST['ep_home_content_nonce']) || !wp_verify_nonce($_POST['ep_home_content_nonce'], 'ep_home_content_save')) {
        return;
    }
    
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }
    
    if (isset($_POST['ep_home_content'])) {
        $content_data = array();
        
        // Products title
        if (isset($_POST['ep_home_content']['products_title'])) {
            $content_data['products_title'] = sanitize_text_field($_POST['ep_home_content']['products_title']);
        }
        
        // About section
        if (isset($_POST['ep_home_content']['about_subtitle'])) {
            $content_data['about_subtitle'] = sanitize_text_field($_POST['ep_home_content']['about_subtitle']);
        }
        if (isset($_POST['ep_home_content']['about_title'])) {
            $content_data['about_title'] = sanitize_text_field($_POST['ep_home_content']['about_title']);
        }
        if (isset($_POST['ep_home_content']['about_description'])) {
            $content_data['about_description'] = sanitize_textarea_field($_POST['ep_home_content']['about_description']);
        }
        if (isset($_POST['ep_home_content']['about_features']) && is_array($_POST['ep_home_content']['about_features'])) {
            $features = array();
            foreach ($_POST['ep_home_content']['about_features'] as $feature) {
                $feature = sanitize_text_field($feature);
                if (!empty($feature)) {
                    $features[] = $feature;
                }
            }
            $content_data['about_features'] = $features;
        }
        
        // Industries section
        if (isset($_POST['ep_home_content']['industries_title'])) {
            $content_data['industries_title'] = sanitize_text_field($_POST['ep_home_content']['industries_title']);
        }
        if (isset($_POST['ep_home_content']['industries_subtitle'])) {
            $content_data['industries_subtitle'] = sanitize_textarea_field($_POST['ep_home_content']['industries_subtitle']);
        }
        
        update_post_meta($post_id, '_ep_home_content', $content_data);
    }
}
add_action('save_post', 'ep_save_home_content');

// ============================================
// Contact Page Content Manager
// ============================================

/**
 * Add Content Meta Box to Contact Page
 */
function ep_add_contact_content_meta_box() {
    global $post;
    if (!$post) {
        return;
    }
    
    $template = get_post_meta($post->ID, '_wp_page_template', true);
    if ($template === 'page-contact-us.php' || is_page_template('page-contact-us.php')) {
        add_meta_box(
            'ep_contact_content',
            '📝 إدارة محتوى الفقرات - صفحة تواصل معنا',
            'ep_contact_content_callback',
            'page',
            'normal',
            'high'
        );
    }
}
add_action('add_meta_boxes', 'ep_add_contact_content_meta_box');

/**
 * Contact Page Content Meta Box Callback
 */
function ep_contact_content_callback($post) {
    wp_nonce_field('ep_contact_content_save', 'ep_contact_content_nonce');
    
    $content_data = get_post_meta($post->ID, '_ep_contact_content', true);
    if (!is_array($content_data)) {
        $content_data = array();
    }
    
    // Default values
    $hero_description = isset($content_data['hero_description']) ? $content_data['hero_description'] : 'نحن هنا للإجابة على جميع استفساراتكم ومساعدتكم في اختيار المنتجات المناسبة';
    $form_title = isset($content_data['form_title']) ? $content_data['form_title'] : 'أرسل لنا رسالة';
    $form_subtitle = isset($content_data['form_subtitle']) ? $content_data['form_subtitle'] : 'سنرد عليك خلال 24 ساعة';
    
    ?>
    <div class="ep-content-manager" style="padding: 15px;">
        <style>
        .ep-content-section {
            margin-bottom: 30px;
            padding: 20px;
            background: #f9f9f9;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        .ep-content-section h3 {
            margin-top: 0;
            padding-bottom: 10px;
            border-bottom: 2px solid #0073aa;
            color: #23282d;
        }
        .ep-content-field {
            margin-bottom: 20px;
        }
        .ep-content-field label {
            display: block;
            font-weight: 600;
            margin-bottom: 5px;
            color: #23282d;
        }
        .ep-content-field textarea {
            width: 100%;
            min-height: 100px;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-family: inherit;
            font-size: 14px;
        }
        .ep-content-field input[type="text"] {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }
        </style>
        
        <!-- Hero Section -->
        <div class="ep-content-section">
            <h3>قسم العنوان الرئيسي (Hero Section)</h3>
            <div class="ep-content-field">
                <label for="ep_contact_hero_description">الوصف</label>
                <textarea id="ep_contact_hero_description" name="ep_contact_content[hero_description]" rows="3"><?php echo esc_textarea($hero_description); ?></textarea>
            </div>
        </div>
        
        <!-- Form Section -->
        <div class="ep-content-section">
            <h3>نموذج التواصل (Contact Form)</h3>
            <div class="ep-content-field">
                <label for="ep_contact_form_title">العنوان</label>
                <input type="text" id="ep_contact_form_title" name="ep_contact_content[form_title]" value="<?php echo esc_attr($form_title); ?>">
            </div>
            <div class="ep-content-field">
                <label for="ep_contact_form_subtitle">الوصف</label>
                <input type="text" id="ep_contact_form_subtitle" name="ep_contact_content[form_subtitle]" value="<?php echo esc_attr($form_subtitle); ?>">
            </div>
        </div>
    </div>
    <?php
}

/**
 * Save Contact Page Content
 */
function ep_save_contact_content($post_id) {
    if (!isset($_POST['ep_contact_content_nonce']) || !wp_verify_nonce($_POST['ep_contact_content_nonce'], 'ep_contact_content_save')) {
        return;
    }
    
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }
    
    if (isset($_POST['ep_contact_content'])) {
        $content_data = array();
        
        // Hero description
        if (isset($_POST['ep_contact_content']['hero_description'])) {
            $content_data['hero_description'] = sanitize_textarea_field($_POST['ep_contact_content']['hero_description']);
        }
        
        // Form title and subtitle
        if (isset($_POST['ep_contact_content']['form_title'])) {
            $content_data['form_title'] = sanitize_text_field($_POST['ep_contact_content']['form_title']);
        }
        if (isset($_POST['ep_contact_content']['form_subtitle'])) {
            $content_data['form_subtitle'] = sanitize_text_field($_POST['ep_contact_content']['form_subtitle']);
        }
        
        update_post_meta($post_id, '_ep_contact_content', $content_data);
    }
}
add_action('save_post', 'ep_save_contact_content');
