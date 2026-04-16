<?php
/**
 * Content Editor Dashboard - لوحة تحرير المحتوى الموحدة
 * 
 * صفحة Dashboard واحدة لتحرير جميع النصوص والفقرات من مكان واحد
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Add Content Editor Dashboard Page
 */
function ep_add_content_editor_dashboard() {
    add_menu_page(
        'تحرير المحتوى',
        'تحرير المحتوى',
        'manage_options',
        'ep-content-editor',
        'ep_content_editor_dashboard_callback',
        'dashicons-edit',
        30
    );
}
add_action('admin_menu', 'ep_add_content_editor_dashboard');

/**
 * Enqueue scripts for Content Editor Dashboard
 */
function ep_enqueue_content_editor_scripts($hook) {
    if ($hook !== 'toplevel_page_ep-content-editor') {
        return;
    }
    wp_enqueue_media(); // Enable WordPress Media Library
    wp_enqueue_script('jquery');
    wp_localize_script('jquery', 'ajaxurl', admin_url('admin-ajax.php'));
}
add_action('admin_enqueue_scripts', 'ep_enqueue_content_editor_scripts');

/**
 * Content Editor Dashboard Callback
 */
function ep_content_editor_dashboard_callback() {
    if (!current_user_can('manage_options')) {
        wp_die('ليس لديك صلاحية للوصول إلى هذه الصفحة.');
    }
    
    // Get all pages data
    $about_page = get_page_by_path('about');
    $home_page = get_page_by_path('home') ?: (function_exists('get_page_by_title') ? get_page_by_title('Home') : null);
    if (!$home_page) {
        $home_pages = get_pages(array(
            'meta_key' => '_wp_page_template',
            'meta_value' => 'page-home.php',
            'number' => 1
        ));
        $home_page = !empty($home_pages) ? $home_pages[0] : null;
    }
    $contact_page = get_page_by_path('contact-us');
    
    // Get all other pages
    $jars_page = get_page_by_path('jars');
    $covers_selection_page = get_page_by_path('covers-selection');
    $buttoned_cover_page = get_page_by_path('buttoned-cover');
    $without_rts_button_page = get_page_by_path('without-rts-button');
    $checkout_page = get_page_by_path('checkout');
    $images_catalog_page = get_page_by_path('images-catalog');
    
    // Get media data for all pages
    $about_media = array();
    $home_media = array();
    $contact_media = array();
    $jars_media = array();
    $covers_selection_media = array();
    $buttoned_cover_media = array();
    $without_rts_button_media = array();
    $checkout_media = array();
    $images_catalog_media = array();
    
    // Get images directory for folder images
    $images_dir = get_template_directory() . '/assets/images';
    
    // Helper function to merge folder images with media
    $merge_folder_images = function($page, $media_array, $images_dir) {
        if (!$page || !is_object($page)) {
            return $media_array;
        }
        
        // Get deleted media list (images that were explicitly removed from folder images)
        $deleted_media = get_post_meta($page->ID, '_ep_page_media_deleted', true);
        if (!is_array($deleted_media)) {
            $deleted_media = array();
        }
        
        // Get images from assets/images folder (if function exists)
        if (function_exists('ep_get_page_folder_images')) {
            $folder_images = ep_get_page_folder_images($page, $images_dir);
            if (!empty($folder_images)) {
                // Convert folder images to media format
                foreach ($folder_images as $folder_image) {
                    // Skip if this URL was explicitly deleted
                    $is_deleted = false;
                    foreach ($deleted_media as $deleted_url) {
                        if ($deleted_url === $folder_image['url']) {
                            $is_deleted = true;
                            break;
                        }
                    }
                    if ($is_deleted) {
                        continue; // Skip deleted images from folder
                    }
                    
                    // Check if this image is already in media_array (by URL)
                    $exists = false;
                    foreach ($media_array as $existing_media) {
                        if (!empty($existing_media['url']) && $existing_media['url'] === $folder_image['url']) {
                            $exists = true;
                            break;
                        }
                    }
                    
                    if (!$exists) {
                        // Detect file type (video or image)
                        $file_ext = strtolower(pathinfo($folder_image['name'], PATHINFO_EXTENSION));
                        $is_video = in_array($file_ext, array('mp4', 'webm', 'mov', 'ogg', 'ogv', 'avi', 'wmv', 'flv', 'mkv', 'm4v'));
                        
                        $media_array[] = array(
                            'type' => $is_video ? 'video' : 'image',
                            'file_id' => 0,
                            'url' => $folder_image['url'],
                            'title' => $folder_image['name'],
                            'alt' => pathinfo($folder_image['name'], PATHINFO_FILENAME),
                            'order' => 0
                        );
                    }
                }
            }
        }
        
        return $media_array;
    };
    
    if ($about_page) {
        $about_media = get_post_meta($about_page->ID, '_ep_page_media', true);
        if (!is_array($about_media)) $about_media = array();
        // Merge with folder images
        $about_media = $merge_folder_images($about_page, $about_media, $images_dir);
    }
    if ($home_page) {
        $home_media = get_post_meta($home_page->ID, '_ep_page_media', true);
        if (!is_array($home_media)) $home_media = array();
        // Merge with folder images
        $home_media = $merge_folder_images($home_page, $home_media, $images_dir);
    }
    if ($contact_page) {
        $contact_media = get_post_meta($contact_page->ID, '_ep_page_media', true);
        if (!is_array($contact_media)) $contact_media = array();
        // Merge with folder images
        $contact_media = $merge_folder_images($contact_page, $contact_media, $images_dir);
    }
    if ($jars_page) {
        $jars_media = get_post_meta($jars_page->ID, '_ep_page_media', true);
        if (!is_array($jars_media)) $jars_media = array();
        // Merge with folder images
        $jars_media = $merge_folder_images($jars_page, $jars_media, $images_dir);
    }
    if ($covers_selection_page) {
        $covers_selection_media = get_post_meta($covers_selection_page->ID, '_ep_page_media', true);
        if (!is_array($covers_selection_media)) $covers_selection_media = array();
        // Merge with folder images
        $covers_selection_media = $merge_folder_images($covers_selection_page, $covers_selection_media, $images_dir);
    }
    if ($buttoned_cover_page) {
        $buttoned_cover_media = get_post_meta($buttoned_cover_page->ID, '_ep_page_media', true);
        if (!is_array($buttoned_cover_media)) $buttoned_cover_media = array();
        // Merge with folder images
        $buttoned_cover_media = $merge_folder_images($buttoned_cover_page, $buttoned_cover_media, $images_dir);
    }
    if ($without_rts_button_page) {
        $without_rts_button_media = get_post_meta($without_rts_button_page->ID, '_ep_page_media', true);
        if (!is_array($without_rts_button_media)) $without_rts_button_media = array();
        // Merge with folder images
        $without_rts_button_media = $merge_folder_images($without_rts_button_page, $without_rts_button_media, $images_dir);
    }
    if ($checkout_page) {
        $checkout_media = get_post_meta($checkout_page->ID, '_ep_page_media', true);
        if (!is_array($checkout_media)) $checkout_media = array();
        // Merge with folder images
        $checkout_media = $merge_folder_images($checkout_page, $checkout_media, $images_dir);
    }
    if ($images_catalog_page) {
        $images_catalog_media = get_post_meta($images_catalog_page->ID, '_ep_page_media', true);
        if (!is_array($images_catalog_media)) $images_catalog_media = array();
        // Merge with folder images
        $images_catalog_media = $merge_folder_images($images_catalog_page, $images_catalog_media, $images_dir);
    }
    
    ?>
    <div class="wrap ep-content-editor-dashboard">
        <h1 class="wp-heading-inline">
            <span class="dashicons dashicons-edit" style="font-size: 32px; width: 32px; height: 32px; vertical-align: middle;"></span>
            تحرير محتوى الموقع
        </h1>
        <hr class="wp-header-end">
        
        <div id="ep-content-editor-message" class="notice" style="display: none; margin: 20px 0;">
            <p></p>
        </div>
        
        <style>
        .ep-content-editor-dashboard {
            max-width: 1400px;
        }
        .ep-page-section {
            background: #fff;
            border: 1px solid #ccd0d4;
            box-shadow: 0 1px 1px rgba(0,0,0,.04);
            margin-bottom: 30px;
            padding: 0;
        }
        .ep-page-section-header {
            background: #f1f1f1;
            border-bottom: 1px solid #ccd0d4;
            padding: 20px;
            margin: 0;
        }
        .ep-page-section-header h2 {
            margin: 0;
            padding: 0;
            font-size: 20px;
            color: #23282d;
        }
        .ep-page-section-content {
            padding: 20px;
        }
        .ep-content-group {
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid #eee;
        }
        .ep-content-group:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }
        .ep-content-group h3 {
            margin-top: 0;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #0073aa;
            color: #23282d;
            font-size: 16px;
        }
        .ep-content-field {
            margin-bottom: 15px;
        }
        .ep-content-field label {
            display: block;
            font-weight: 600;
            margin-bottom: 5px;
            color: #23282d;
        }
        .ep-content-field input[type="text"],
        .ep-content-field textarea {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-family: inherit;
            font-size: 14px;
        }
        .ep-content-field textarea {
            min-height: 100px;
        }
        .ep-save-all-btn {
            background: #0073aa;
            color: #fff;
            border: none;
            padding: 12px 24px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            margin-top: 20px;
        }
        .ep-save-all-btn:hover {
            background: #005a87;
        }
        .ep-save-all-btn:disabled {
            background: #ccc;
            cursor: not-allowed;
        }
        .ep-item-list {
            background: #f9f9f9;
            padding: 15px;
            border-radius: 4px;
            margin-top: 10px;
        }
        .ep-list-item {
            background: #fff;
            padding: 15px;
            margin-bottom: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            display: flex;
            gap: 10px;
            align-items: flex-start;
        }
        .ep-list-item input,
        .ep-list-item textarea {
            flex: 1;
        }
        .ep-remove-item-btn {
            background: #dc3232;
            color: #fff;
            border: none;
            padding: 8px 12px;
            border-radius: 3px;
            cursor: pointer;
            font-size: 12px;
            white-space: nowrap;
        }
        .ep-remove-item-btn:hover {
            background: #a00;
        }
        .ep-add-item-btn {
            background: #0073aa;
            color: #fff;
            border: none;
            padding: 8px 16px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 13px;
            margin-top: 10px;
        }
        .ep-add-item-btn:hover {
            background: #005a87;
        }
        .ep-media-list {
            margin-top: 15px;
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
        }
        .ep-media-item {
            background: #fff;
            padding: 0;
            border: 1px solid #ddd;
            border-radius: 8px;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            transition: box-shadow 0.3s ease;
            position: relative;
        }
        .ep-media-item:hover {
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
        }
        .ep-media-preview {
            width: 100%;
            height: 200px;
            overflow: hidden;
            background: #f5f5f5;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .ep-media-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .ep-media-preview .ep-video-placeholder {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #e0e0e0;
            color: #666;
            font-size: 48px;
        }
        .ep-media-details {
            padding: 15px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .ep-media-details .ep-content-field {
            margin-bottom: 0;
        }
        .ep-media-details .ep-content-field label {
            font-size: 12px;
            margin-bottom: 4px;
        }
        .ep-media-details .ep-content-field input,
        .ep-media-details .ep-content-field textarea {
            width: 100%;
            padding: 6px;
            font-size: 13px;
        }
        .ep-team-member-item {
            background: #fff;
            padding: 20px;
            margin-bottom: 20px;
            border: 1px solid #ddd;
            border-radius: 8px;
            position: relative;
        }
        .ep-team-member-item h4 {
            margin-top: 0;
            margin-bottom: 15px;
            color: #0073aa;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }
        .ep-team-image-preview img {
            max-width: 150px;
            height: auto;
            border: 1px solid #ddd;
            border-radius: 4px;
            margin-top: 10px;
        }
        .ep-select-image-btn {
            white-space: nowrap;
        }
        .ep-media-item .ep-remove-item-btn {
            position: absolute;
            top: 10px;
            left: 10px;
            z-index: 10;
            padding: 6px 10px;
            font-size: 11px;
        }
        </style>
        
        <form id="ep-content-editor-form">
            <?php wp_nonce_field('ep_content_editor_save', 'ep_content_editor_nonce'); ?>
            
            <!-- About Page Section -->
            <?php if ($about_page): ?>
            <div class="ep-page-section">
                <div class="ep-page-section-header">
                    <h2>📄 صفحة: من نحن (About Us)</h2>
                </div>
                <div class="ep-page-section-content">
                    <input type="hidden" name="about_page_id" value="<?php echo esc_attr($about_page->ID); ?>">
                    
                    <!-- Hero Description -->
                    <div class="ep-content-group">
                        <h3>وصف الصفحة الرئيسية</h3>
                        <div class="ep-content-field">
                            <label>الوصف</label>
                            <?php
                            $about_content = get_post_meta($about_page->ID, '_ep_about_content', true);
                            $hero_desc = isset($about_content['hero_description']) ? $about_content['hero_description'] : 'شركة رائدة في تصنيع وتوريد البرطمانات والأغطية الزجاجية عالية الجودة، نخدم أكثر من 100 عميل في مصر والشرق الأوسط.';
                            ?>
                            <textarea name="about[hero_description]" rows="3"><?php echo esc_textarea($hero_desc); ?></textarea>
                        </div>
                    </div>
                    
                    <!-- Vision & Mission -->
                    <div class="ep-content-group">
                        <h3>الرؤية والرسالة</h3>
                        <div class="ep-content-field">
                            <label>نص الرؤية</label>
                            <?php
                            $vision = isset($about_content['vision_text']) ? $about_content['vision_text'] : 'أن نكون الشريك الأمثل والخيار الأول في توفير حلول التعبئة والتغليف الزجاجية عالية الجودة للصناعات الغذائية والكوزماتيكية في مصر والشرق الأوسط.';
                            ?>
                            <textarea name="about[vision_text]" rows="3"><?php echo esc_textarea($vision); ?></textarea>
                        </div>
                        <div class="ep-content-field">
                            <label>نص الرسالة</label>
                            <?php
                            $mission = isset($about_content['mission_text']) ? $about_content['mission_text'] : 'تقديم منتجات عالية الجودة تلبي معايير السلامة والصحة العالمية، مع التزامنا بخدمة عملاء مميزة وتوصيل سريع وأسعار تنافسية.';
                            ?>
                            <textarea name="about[mission_text]" rows="3"><?php echo esc_textarea($mission); ?></textarea>
                        </div>
                    </div>
                    
                    <!-- Timeline -->
                    <div class="ep-content-group">
                        <h3>مسيرة النجاح (Timeline)</h3>
                        <div class="ep-item-list" id="about-timeline-items">
                            <?php
                            $timeline = isset($about_content['timeline_items']) && is_array($about_content['timeline_items']) ? $about_content['timeline_items'] : array(
                                array('year' => '2010', 'title' => 'البداية', 'text' => 'تأسيس الشركة في العاشر من رمضان'),
                                array('year' => '2013', 'title' => 'التوسع', 'text' => 'افتتاح خط إنتاج جديد للأغطية المعدنية'),
                                array('year' => '2016', 'title' => 'الجودة', 'text' => 'الحصول على شهادة ISO 9001'),
                                array('year' => '2019', 'title' => 'النمو', 'text' => 'تجاوز 100 عميل نشط في مصر والشرق الأوسط'),
                                array('year' => '2022', 'title' => 'التطوير', 'text' => 'تحديث خطوط الإنتاج بأحدث التقنيات'),
                                array('year' => '2025', 'title' => 'الريادة', 'text' => 'نحو قيادة سوق التعبئة والتغليف في المنطقة')
                            );
                            foreach ($timeline as $idx => $item):
                            ?>
                            <div class="ep-list-item" data-index="<?php echo $idx; ?>">
                                <input type="text" name="about[timeline_items][<?php echo $idx; ?>][year]" value="<?php echo esc_attr($item['year']); ?>" placeholder="السنة" style="width: 100px;">
                                <input type="text" name="about[timeline_items][<?php echo $idx; ?>][title]" value="<?php echo esc_attr($item['title']); ?>" placeholder="العنوان" style="flex: 0 0 200px;">
                                <textarea name="about[timeline_items][<?php echo $idx; ?>][text]" rows="2" placeholder="النص"><?php echo esc_textarea($item['text']); ?></textarea>
                                <button type="button" class="ep-remove-item-btn" onclick="epRemoveTimelineItem(this)">حذف</button>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <button type="button" class="ep-add-item-btn" onclick="epAddTimelineItem()">+ إضافة عنصر جديد</button>
                    </div>
                    
                    <!-- Features -->
                    <div class="ep-content-group">
                        <h3>المميزات (Features)</h3>
                        <div class="ep-item-list" id="about-features-items">
                            <?php
                            $features = isset($about_content['features']) && is_array($about_content['features']) ? $about_content['features'] : array(
                                array('title' => 'جودة عالمية', 'text' => 'منتجات معتمدة بشهادات جودة ISO 9001 العالمية'),
                                array('title' => 'مصنع حديث', 'text' => 'خطوط إنتاج متطورة بأحدث التقنيات الأوروبية'),
                                array('title' => 'تشكيلة واسعة', 'text' => 'أحجام وأشكال متنوعة تناسب جميع الاحتياجات'),
                                array('title' => 'خدمة متميزة', 'text' => 'دعم فني وخدمة عملاء على مدار الساعة'),
                                array('title' => 'توصيل سريع', 'text' => 'شحن لجميع محافظات مصر والدول العربية'),
                                array('title' => 'أسعار تنافسية', 'text' => 'أفضل الأسعار مع الحفاظ على أعلى جودة')
                            );
                            foreach ($features as $idx => $feature):
                            ?>
                            <div class="ep-list-item" data-index="<?php echo $idx; ?>">
                                <input type="text" name="about[features][<?php echo $idx; ?>][title]" value="<?php echo esc_attr($feature['title']); ?>" placeholder="العنوان" style="flex: 0 0 200px;">
                                <textarea name="about[features][<?php echo $idx; ?>][text]" rows="2" placeholder="النص"><?php echo esc_textarea($feature['text']); ?></textarea>
                                <button type="button" class="ep-remove-item-btn" onclick="epRemoveFeatureItem(this)">حذف</button>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <button type="button" class="ep-add-item-btn" onclick="epAddFeatureItem()">+ إضافة ميزة جديدة</button>
                    </div>
                    
                    <!-- CTA -->
                    <div class="ep-content-group">
                        <h3>قسم الدعوة للعمل (CTA)</h3>
                        <div class="ep-content-field">
                            <label>الوصف</label>
                            <?php
                            $cta_desc = isset($about_content['cta_description']) ? $about_content['cta_description'] : 'تواصل معنا اليوم واحصل على أفضل العروض والأسعار';
                            ?>
                            <textarea name="about[cta_description]" rows="2"><?php echo esc_textarea($cta_desc); ?></textarea>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Home Page Section -->
            <?php if ($home_page): ?>
            <div class="ep-page-section">
                <div class="ep-page-section-header">
                    <h2>🏠 صفحة: الصفحة الرئيسية (Home)</h2>
                </div>
                <div class="ep-page-section-content">
                    <input type="hidden" name="home_page_id" value="<?php echo esc_attr($home_page->ID); ?>">
                    
                    <?php
                    $home_content = get_post_meta($home_page->ID, '_ep_home_content', true);
                    ?>
                    
                    <!-- Products Section -->
                    <div class="ep-content-group">
                        <h3>قسم المنتجات</h3>
                        <div class="ep-content-field">
                            <label>عنوان القسم</label>
                            <?php $products_title = isset($home_content['products_title']) ? $home_content['products_title'] : 'اكتشف تشكيلتنا الواسعة'; ?>
                            <input type="text" name="home[products_title]" value="<?php echo esc_attr($products_title); ?>">
                        </div>
                    </div>
                    
                    <!-- About Section -->
                    <div class="ep-content-group">
                        <h3>قسم من نحن</h3>
                        <div class="ep-content-field">
                            <label>العنوان الفرعي</label>
                            <?php $about_subtitle = isset($home_content['about_subtitle']) ? $home_content['about_subtitle'] : 'من نحن'; ?>
                            <input type="text" name="home[about_subtitle]" value="<?php echo esc_attr($about_subtitle); ?>">
                        </div>
                        <div class="ep-content-field">
                            <label>العنوان الرئيسي</label>
                            <?php $about_title = isset($home_content['about_title']) ? $home_content['about_title'] : 'شريكك الأمثل في حلول التعبئة والتغليف'; ?>
                            <input type="text" name="home[about_title]" value="<?php echo esc_attr($about_title); ?>">
                        </div>
                        <div class="ep-content-field">
                            <label>الوصف</label>
                            <?php $about_desc = isset($home_content['about_description']) ? $home_content['about_description'] : 'منذ عام 2010، نسعى لنكون الشريك الأمثل في توفير حلول التعبئة والتغليف الزجاجية عالية الجودة للصناعات الغذائية والكوزماتيكية. نلتزم بتقديم منتجات تلبي معايير السلامة والصحة العالمية، مع خدمة عملاء مميزة وتوصيل سريع لجميع المحافظات.'; ?>
                            <textarea name="home[about_description]" rows="4"><?php echo esc_textarea($about_desc); ?></textarea>
                        </div>
                        <div class="ep-content-field">
                            <label>المميزات</label>
                            <div class="ep-item-list" id="home-features-items">
                                <?php
                                $home_features = isset($home_content['about_features']) && is_array($home_content['about_features']) ? $home_content['about_features'] : array('شهادات جودة ISO', 'تشكيلة واسعة', 'مصنع حديث', 'خدمة 24/7');
                                foreach ($home_features as $idx => $feature):
                                ?>
                                <div class="ep-list-item" data-index="<?php echo $idx; ?>">
                                    <input type="text" name="home[about_features][<?php echo $idx; ?>]" value="<?php echo esc_attr($feature); ?>" placeholder="الميزة">
                                    <button type="button" class="ep-remove-item-btn" onclick="epRemoveHomeFeatureItem(this)">حذف</button>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <button type="button" class="ep-add-item-btn" onclick="epAddHomeFeatureItem()">+ إضافة ميزة جديدة</button>
                        </div>
                    </div>
                    
                    <!-- Industries Section -->
                    <div class="ep-content-group">
                        <h3>قسم مجالات الاستخدام</h3>
                        <div class="ep-content-field">
                            <label>عنوان القسم</label>
                            <?php $industries_title = isset($home_content['industries_title']) ? $home_content['industries_title'] : 'مجالات استخدام البرطمانات الزجاجية'; ?>
                            <input type="text" name="home[industries_title]" value="<?php echo esc_attr($industries_title); ?>">
                        </div>
                        <div class="ep-content-field">
                            <label>الوصف</label>
                            <?php $industries_subtitle = isset($home_content['industries_subtitle']) ? $home_content['industries_subtitle'] : 'نخدم مجموعة واسعة من الصناعات والقطاعات. من المنتجات الغذائية إلى المستحضرات التجميلية، لدينا حلول تغليف مناسبة لكل احتياج.'; ?>
                            <textarea name="home[industries_subtitle]" rows="3"><?php echo esc_textarea($industries_subtitle); ?></textarea>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Contact Page Section -->
            <?php if ($contact_page): ?>
            <div class="ep-page-section">
                <div class="ep-page-section-header">
                    <h2>📧 صفحة: تواصل معنا (Contact Us)</h2>
                </div>
                <div class="ep-page-section-content">
                    <input type="hidden" name="contact_page_id" value="<?php echo esc_attr($contact_page->ID); ?>">
                    
                    <?php
                    $contact_content = get_post_meta($contact_page->ID, '_ep_contact_content', true);
                    ?>
                    
                    <!-- Hero Section -->
                    <div class="ep-content-group">
                        <h3>قسم العنوان الرئيسي</h3>
                        <div class="ep-content-field">
                            <label>الوصف</label>
                            <?php $contact_hero = isset($contact_content['hero_description']) ? $contact_content['hero_description'] : 'نحن هنا للإجابة على جميع استفساراتكم ومساعدتكم في اختيار المنتجات المناسبة'; ?>
                            <textarea name="contact[hero_description]" rows="3"><?php echo esc_textarea($contact_hero); ?></textarea>
                        </div>
                    </div>
                    
                    <!-- Form Section -->
                    <div class="ep-content-group">
                        <h3>نموذج التواصل</h3>
                        <div class="ep-content-field">
                            <label>العنوان</label>
                            <?php $form_title = isset($contact_content['form_title']) ? $contact_content['form_title'] : 'أرسل لنا رسالة'; ?>
                            <input type="text" name="contact[form_title]" value="<?php echo esc_attr($form_title); ?>">
                        </div>
                        <div class="ep-content-field">
                            <label>الوصف</label>
                            <?php $form_subtitle = isset($contact_content['form_subtitle']) ? $contact_content['form_subtitle'] : 'سنرد عليك خلال 24 ساعة'; ?>
                            <input type="text" name="contact[form_subtitle]" value="<?php echo esc_attr($form_subtitle); ?>">
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Team Section -->
            <div class="ep-page-section">
                <div class="ep-page-section-header">
                    <h2>👥 قسم: فريق العمل (Team Section)</h2>
                </div>
                <div class="ep-page-section-content">
                    <?php
                    $team_members = get_option('ep_team_members', array(
                        array('name' => 'أحمد علي', 'position' => 'مدير المشروع', 'image' => get_template_directory_uri() . '/assets/images/team1.jpg'),
                        array('name' => 'سارة محمد', 'position' => 'مديرة التسويق', 'image' => get_template_directory_uri() . '/assets/images/team2.jpg'),
                        array('name' => 'محمد حسن', 'position' => 'مهندس تطوير', 'image' => get_template_directory_uri() . '/assets/images/team3.jpg'),
                    ));
                    if (!is_array($team_members)) {
                        $team_members = array();
                    }
                    ?>
                    
                    <div class="ep-content-group">
                        <h3>أعضاء الفريق</h3>
                        <div class="ep-team-members-list" id="ep-team-members-list">
                            <?php foreach ($team_members as $index => $member): ?>
                                <div class="ep-team-member-item" data-index="<?php echo $index; ?>">
                                    <button type="button" class="ep-remove-item-btn" onclick="epRemoveTeamMember(this)">حذف</button>
                                    <h4>عضو <?php echo $index + 1; ?></h4>
                                    <div class="ep-content-field">
                                        <label>الصورة</label>
                                        <div style="display: flex; gap: 10px; align-items: center;">
                                            <input type="text" name="team_members[<?php echo $index; ?>][image]" 
                                                   value="<?php echo esc_attr($member['image'] ?? ''); ?>" 
                                                   class="ep-team-image-url" 
                                                   style="flex: 1;" 
                                                   placeholder="رابط الصورة أو اختر من المكتبة">
                                            <button type="button" class="button ep-select-image-btn" onclick="epSelectTeamImage(this)">اختر صورة</button>
                                        </div>
                                        <?php if (!empty($member['image'])): ?>
                                            <div style="margin-top: 10px;">
                                                <img src="<?php echo esc_url($member['image']); ?>" 
                                                     alt="معاينة" 
                                                     style="max-width: 150px; height: auto; border: 1px solid #ddd; border-radius: 4px;">
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="ep-content-field">
                                        <label>الاسم</label>
                                        <input type="text" name="team_members[<?php echo $index; ?>][name]" 
                                               value="<?php echo esc_attr($member['name'] ?? ''); ?>" 
                                               required>
                                    </div>
                                    <div class="ep-content-field">
                                        <label>المنصب</label>
                                        <input type="text" name="team_members[<?php echo $index; ?>][position]" 
                                               value="<?php echo esc_attr($member['position'] ?? ''); ?>" 
                                               required>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <button type="button" class="ep-add-item-btn" onclick="epAddTeamMember()">+ إضافة عضو جديد</button>
                    </div>
                </div>
            </div>
            
            <button type="submit" class="ep-save-all-btn">💾 حفظ جميع التغييرات</button>
        </form>
        
        <!-- Media Management Sections -->
        <h2 style="margin-top: 40px; padding-bottom: 10px; border-bottom: 2px solid #0073aa;">🖼️ إدارة الصور والفيديوهات</h2>
        
        <form id="ep-media-editor-form">
            <?php wp_nonce_field('ep_media_editor_save', 'ep_media_editor_nonce'); ?>
            
            <!-- About Page Media -->
            <?php if ($about_page): ?>
            <div class="ep-page-section">
                <div class="ep-page-section-header">
                    <h2>📸 صور صفحة: من نحن</h2>
                </div>
                <div class="ep-page-section-content">
                    <input type="hidden" name="about_media_page_id" value="<?php echo esc_attr($about_page->ID); ?>">
                    <div class="ep-media-list" id="about-media-list">
                        <?php if (!empty($about_media) && is_array($about_media)): ?>
                            <?php foreach ($about_media as $index => $media): 
                                // Get media URL
                                $media_url = '';
                                if (!empty($media['file_id'])) {
                                    $media_url = wp_get_attachment_url($media['file_id']);
                                } elseif (!empty($media['url'])) {
                                    $media_url = $media['url'];
                                }
                                if (empty($media_url)) continue;
                                
                                $media_type = isset($media['type']) ? $media['type'] : 'image';
                            ?>
                            <div class="ep-media-item" data-index="<?php echo $index; ?>">
                                <div class="ep-media-preview">
                                    <?php if ($media_type === 'image'): ?>
                                        <img src="<?php echo esc_url($media_url); ?>" alt="<?php echo esc_attr($media['alt'] ?? ''); ?>">
                                    <?php else: ?>
                                        <div class="ep-video-placeholder"><i class="fas fa-video"></i></div>
                                    <?php endif; ?>
                                </div>
                                <div class="ep-media-details">
                                    <input type="hidden" name="about_media[<?php echo $index; ?>][type]" value="<?php echo esc_attr($media_type); ?>">
                                    <input type="hidden" name="about_media[<?php echo $index; ?>][file_id]" value="<?php echo esc_attr($media['file_id'] ?? ''); ?>">
                                    <input type="hidden" name="about_media[<?php echo $index; ?>][url]" value="<?php echo esc_attr($media_url); ?>">
                                    <div class="ep-content-field"><label>العنوان</label><input type="text" name="about_media[<?php echo $index; ?>][title]" value="<?php echo esc_attr($media['title'] ?? ''); ?>" placeholder="عنوان الصورة"></div>
                                    <div class="ep-content-field"><label>Alt Text</label><input type="text" name="about_media[<?php echo $index; ?>][alt]" value="<?php echo esc_attr($media['alt'] ?? ''); ?>" placeholder="نص بديل"></div>
                                    <div class="ep-content-field"><label>الترتيب</label><input type="number" name="about_media[<?php echo $index; ?>][order]" value="<?php echo esc_attr($media['order'] ?? $index); ?>" style="width: 80px;"></div>
                                </div>
                                <button type="button" class="ep-remove-item-btn" onclick="epRemoveMediaItem(this, 'about')">حذف</button>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p style="color: #666; padding: 20px; text-align: center;">لا توجد صور أو فيديوهات مضافة حالياً</p>
                        <?php endif; ?>
                    </div>
                    <button type="button" class="ep-add-item-btn" onclick="epAddMediaItem('about')">+ إضافة صورة/فيديو</button>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Home Page Media -->
            <?php if ($home_page): ?>
            <div class="ep-page-section">
                <div class="ep-page-section-header">
                    <h2>📸 صور صفحة: الصفحة الرئيسية</h2>
                </div>
                <div class="ep-page-section-content">
                    <input type="hidden" name="home_media_page_id" value="<?php echo esc_attr($home_page->ID); ?>">
                    <div class="ep-media-list" id="home-media-list">
                        <?php if (!empty($home_media) && is_array($home_media)): ?>
                            <?php foreach ($home_media as $index => $media): 
                                // Get media URL
                                $media_url = '';
                                if (!empty($media['file_id'])) {
                                    $media_url = wp_get_attachment_url($media['file_id']);
                                } elseif (!empty($media['url'])) {
                                    $media_url = $media['url'];
                                }
                                if (empty($media_url)) continue;
                                
                                $media_type = isset($media['type']) ? $media['type'] : 'image';
                            ?>
                            <div class="ep-media-item" data-index="<?php echo $index; ?>">
                                <div class="ep-media-preview">
                                    <?php if ($media_type === 'image'): ?>
                                        <img src="<?php echo esc_url($media_url); ?>" alt="<?php echo esc_attr($media['alt'] ?? ''); ?>">
                                    <?php else: ?>
                                        <div class="ep-video-placeholder"><i class="fas fa-video"></i></div>
                                    <?php endif; ?>
                                </div>
                                <div class="ep-media-details">
                                    <input type="hidden" name="home_media[<?php echo $index; ?>][type]" value="<?php echo esc_attr($media_type); ?>">
                                    <input type="hidden" name="home_media[<?php echo $index; ?>][file_id]" value="<?php echo esc_attr($media['file_id'] ?? ''); ?>">
                                    <input type="hidden" name="home_media[<?php echo $index; ?>][url]" value="<?php echo esc_attr($media_url); ?>">
                                    <div class="ep-content-field"><label>العنوان</label><input type="text" name="home_media[<?php echo $index; ?>][title]" value="<?php echo esc_attr($media['title'] ?? ''); ?>" placeholder="عنوان الصورة"></div>
                                    <div class="ep-content-field"><label>Alt Text</label><input type="text" name="home_media[<?php echo $index; ?>][alt]" value="<?php echo esc_attr($media['alt'] ?? ''); ?>" placeholder="نص بديل"></div>
                                    <div class="ep-content-field"><label>الترتيب</label><input type="number" name="home_media[<?php echo $index; ?>][order]" value="<?php echo esc_attr($media['order'] ?? $index); ?>" style="width: 80px;"></div>
                                </div>
                                <button type="button" class="ep-remove-item-btn" onclick="epRemoveMediaItem(this, 'home')">حذف</button>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p style="color: #666; padding: 20px; text-align: center;">لا توجد صور أو فيديوهات مضافة حالياً</p>
                        <?php endif; ?>
                    </div>
                    <button type="button" class="ep-add-item-btn" onclick="epAddMediaItem('home')">+ إضافة صورة/فيديو</button>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Contact Page Media -->
            <?php if ($contact_page): ?>
            <div class="ep-page-section">
                <div class="ep-page-section-header">
                    <h2>📸 صور صفحة: تواصل معنا</h2>
                </div>
                <div class="ep-page-section-content">
                    <input type="hidden" name="contact_media_page_id" value="<?php echo esc_attr($contact_page->ID); ?>">
                    <div class="ep-media-list" id="contact-media-list">
                        <?php if (!empty($contact_media) && is_array($contact_media)): ?>
                            <?php foreach ($contact_media as $index => $media): 
                                // Get media URL
                                $media_url = '';
                                if (!empty($media['file_id'])) {
                                    $media_url = wp_get_attachment_url($media['file_id']);
                                } elseif (!empty($media['url'])) {
                                    $media_url = $media['url'];
                                }
                                if (empty($media_url)) continue;
                                
                                $media_type = isset($media['type']) ? $media['type'] : 'image';
                            ?>
                            <div class="ep-media-item" data-index="<?php echo $index; ?>">
                                <div class="ep-media-preview">
                                    <?php if ($media_type === 'image'): ?>
                                        <img src="<?php echo esc_url($media_url); ?>" alt="<?php echo esc_attr($media['alt'] ?? ''); ?>">
                                    <?php else: ?>
                                        <div class="ep-video-placeholder"><i class="fas fa-video"></i></div>
                                    <?php endif; ?>
                                </div>
                                <div class="ep-media-details">
                                    <input type="hidden" name="contact_media[<?php echo $index; ?>][type]" value="<?php echo esc_attr($media_type); ?>">
                                    <input type="hidden" name="contact_media[<?php echo $index; ?>][file_id]" value="<?php echo esc_attr($media['file_id'] ?? ''); ?>">
                                    <input type="hidden" name="contact_media[<?php echo $index; ?>][url]" value="<?php echo esc_attr($media_url); ?>">
                                    <div class="ep-content-field"><label>العنوان</label><input type="text" name="contact_media[<?php echo $index; ?>][title]" value="<?php echo esc_attr($media['title'] ?? ''); ?>" placeholder="عنوان الصورة"></div>
                                    <div class="ep-content-field"><label>Alt Text</label><input type="text" name="contact_media[<?php echo $index; ?>][alt]" value="<?php echo esc_attr($media['alt'] ?? ''); ?>" placeholder="نص بديل"></div>
                                    <div class="ep-content-field"><label>الترتيب</label><input type="number" name="contact_media[<?php echo $index; ?>][order]" value="<?php echo esc_attr($media['order'] ?? $index); ?>" style="width: 80px;"></div>
                                </div>
                                <button type="button" class="ep-remove-item-btn" onclick="epRemoveMediaItem(this, 'contact')">حذف</button>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p style="color: #666; padding: 20px; text-align: center;">لا توجد صور أو فيديوهات مضافة حالياً</p>
                        <?php endif; ?>
                    </div>
                    <button type="button" class="ep-add-item-btn" onclick="epAddMediaItem('contact')">+ إضافة صورة/فيديو</button>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Jars Page Media -->
            <?php if ($jars_page): ?>
            <div class="ep-page-section">
                <div class="ep-page-section-header">
                    <h2>📸 صور صفحة: البرطمانات</h2>
                </div>
                <div class="ep-page-section-content">
                    <input type="hidden" name="jars_media_page_id" value="<?php echo esc_attr($jars_page->ID); ?>">
                    <div class="ep-media-list" id="jars-media-list">
                        <?php if (!empty($jars_media) && is_array($jars_media)): ?>
                            <?php foreach ($jars_media as $index => $media): 
                                $media_url = '';
                                if (!empty($media['file_id'])) {
                                    $media_url = wp_get_attachment_url($media['file_id']);
                                } elseif (!empty($media['url'])) {
                                    $media_url = $media['url'];
                                }
                                if (empty($media_url)) continue;
                                $media_type = isset($media['type']) ? $media['type'] : 'image';
                            ?>
                            <div class="ep-media-item" data-index="<?php echo $index; ?>">
                                <div class="ep-media-preview">
                                    <?php if ($media_type === 'image'): ?>
                                        <img src="<?php echo esc_url($media_url); ?>" alt="<?php echo esc_attr($media['alt'] ?? ''); ?>">
                                    <?php else: ?>
                                        <div class="ep-video-placeholder"><i class="fas fa-video"></i></div>
                                    <?php endif; ?>
                                </div>
                                <div class="ep-media-details">
                                    <input type="hidden" name="jars_media[<?php echo $index; ?>][type]" value="<?php echo esc_attr($media_type); ?>">
                                    <input type="hidden" name="jars_media[<?php echo $index; ?>][file_id]" value="<?php echo esc_attr($media['file_id'] ?? ''); ?>">
                                    <input type="hidden" name="jars_media[<?php echo $index; ?>][url]" value="<?php echo esc_attr($media_url); ?>">
                                    <div class="ep-content-field"><label>العنوان</label><input type="text" name="jars_media[<?php echo $index; ?>][title]" value="<?php echo esc_attr($media['title'] ?? ''); ?>" placeholder="عنوان الصورة"></div>
                                    <div class="ep-content-field"><label>Alt Text</label><input type="text" name="jars_media[<?php echo $index; ?>][alt]" value="<?php echo esc_attr($media['alt'] ?? ''); ?>" placeholder="نص بديل"></div>
                                    <div class="ep-content-field"><label>الترتيب</label><input type="number" name="jars_media[<?php echo $index; ?>][order]" value="<?php echo esc_attr($media['order'] ?? $index); ?>" style="width: 80px;"></div>
                                </div>
                                <button type="button" class="ep-remove-item-btn" onclick="epRemoveMediaItem(this, 'jars')">حذف</button>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p style="color: #666; padding: 20px; text-align: center;">لا توجد صور أو فيديوهات مضافة حالياً</p>
                        <?php endif; ?>
                    </div>
                    <button type="button" class="ep-add-item-btn" onclick="epAddMediaItem('jars')">+ إضافة صورة/فيديو</button>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Covers Selection Page Media -->
            <?php if ($covers_selection_page): ?>
            <div class="ep-page-section">
                <div class="ep-page-section-header">
                    <h2>📸 صور صفحة: اختيار الأغطية</h2>
                </div>
                <div class="ep-page-section-content">
                    <input type="hidden" name="covers_selection_media_page_id" value="<?php echo esc_attr($covers_selection_page->ID); ?>">
                    <div class="ep-media-list" id="covers-selection-media-list">
                        <?php if (!empty($covers_selection_media) && is_array($covers_selection_media)): ?>
                            <?php foreach ($covers_selection_media as $index => $media): 
                                $media_url = '';
                                if (!empty($media['file_id'])) {
                                    $media_url = wp_get_attachment_url($media['file_id']);
                                } elseif (!empty($media['url'])) {
                                    $media_url = $media['url'];
                                }
                                if (empty($media_url)) continue;
                                $media_type = isset($media['type']) ? $media['type'] : 'image';
                            ?>
                            <div class="ep-media-item" data-index="<?php echo $index; ?>">
                                <div class="ep-media-preview">
                                    <?php if ($media_type === 'image'): ?>
                                        <img src="<?php echo esc_url($media_url); ?>" alt="<?php echo esc_attr($media['alt'] ?? ''); ?>">
                                    <?php else: ?>
                                        <div class="ep-video-placeholder"><i class="fas fa-video"></i></div>
                                    <?php endif; ?>
                                </div>
                                <div class="ep-media-details">
                                    <input type="hidden" name="covers_selection_media[<?php echo $index; ?>][type]" value="<?php echo esc_attr($media_type); ?>">
                                    <input type="hidden" name="covers_selection_media[<?php echo $index; ?>][file_id]" value="<?php echo esc_attr($media['file_id'] ?? ''); ?>">
                                    <input type="hidden" name="covers_selection_media[<?php echo $index; ?>][url]" value="<?php echo esc_attr($media_url); ?>">
                                    <div class="ep-content-field"><label>العنوان</label><input type="text" name="covers_selection_media[<?php echo $index; ?>][title]" value="<?php echo esc_attr($media['title'] ?? ''); ?>" placeholder="عنوان الصورة"></div>
                                    <div class="ep-content-field"><label>Alt Text</label><input type="text" name="covers_selection_media[<?php echo $index; ?>][alt]" value="<?php echo esc_attr($media['alt'] ?? ''); ?>" placeholder="نص بديل"></div>
                                    <div class="ep-content-field"><label>الترتيب</label><input type="number" name="covers_selection_media[<?php echo $index; ?>][order]" value="<?php echo esc_attr($media['order'] ?? $index); ?>" style="width: 80px;"></div>
                                </div>
                                <button type="button" class="ep-remove-item-btn" onclick="epRemoveMediaItem(this, 'covers-selection')">حذف</button>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p style="color: #666; padding: 20px; text-align: center;">لا توجد صور أو فيديوهات مضافة حالياً</p>
                        <?php endif; ?>
                    </div>
                    <button type="button" class="ep-add-item-btn" onclick="epAddMediaItem('covers-selection')">+ إضافة صورة/فيديو</button>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Buttoned Cover Page Media -->
            <?php if ($buttoned_cover_page): ?>
            <div class="ep-page-section">
                <div class="ep-page-section-header">
                    <h2>📸 صور صفحة: أغطية بزر أمان</h2>
                </div>
                <div class="ep-page-section-content">
                    <input type="hidden" name="buttoned_cover_media_page_id" value="<?php echo esc_attr($buttoned_cover_page->ID); ?>">
                    <div class="ep-media-list" id="buttoned-cover-media-list">
                        <?php if (!empty($buttoned_cover_media) && is_array($buttoned_cover_media)): ?>
                            <?php foreach ($buttoned_cover_media as $index => $media): 
                                $media_url = '';
                                if (!empty($media['file_id'])) {
                                    $media_url = wp_get_attachment_url($media['file_id']);
                                } elseif (!empty($media['url'])) {
                                    $media_url = $media['url'];
                                }
                                if (empty($media_url)) continue;
                                $media_type = isset($media['type']) ? $media['type'] : 'image';
                            ?>
                            <div class="ep-media-item" data-index="<?php echo $index; ?>">
                                <div class="ep-media-preview">
                                    <?php if ($media_type === 'image'): ?>
                                        <img src="<?php echo esc_url($media_url); ?>" alt="<?php echo esc_attr($media['alt'] ?? ''); ?>">
                                    <?php else: ?>
                                        <div class="ep-video-placeholder"><i class="fas fa-video"></i></div>
                                    <?php endif; ?>
                                </div>
                                <div class="ep-media-details">
                                    <input type="hidden" name="buttoned_cover_media[<?php echo $index; ?>][type]" value="<?php echo esc_attr($media_type); ?>">
                                    <input type="hidden" name="buttoned_cover_media[<?php echo $index; ?>][file_id]" value="<?php echo esc_attr($media['file_id'] ?? ''); ?>">
                                    <input type="hidden" name="buttoned_cover_media[<?php echo $index; ?>][url]" value="<?php echo esc_attr($media_url); ?>">
                                    <div class="ep-content-field"><label>العنوان</label><input type="text" name="buttoned_cover_media[<?php echo $index; ?>][title]" value="<?php echo esc_attr($media['title'] ?? ''); ?>" placeholder="عنوان الصورة"></div>
                                    <div class="ep-content-field"><label>Alt Text</label><input type="text" name="buttoned_cover_media[<?php echo $index; ?>][alt]" value="<?php echo esc_attr($media['alt'] ?? ''); ?>" placeholder="نص بديل"></div>
                                    <div class="ep-content-field"><label>الترتيب</label><input type="number" name="buttoned_cover_media[<?php echo $index; ?>][order]" value="<?php echo esc_attr($media['order'] ?? $index); ?>" style="width: 80px;"></div>
                                </div>
                                <button type="button" class="ep-remove-item-btn" onclick="epRemoveMediaItem(this, 'buttoned-cover')">حذف</button>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p style="color: #666; padding: 20px; text-align: center;">لا توجد صور أو فيديوهات مضافة حالياً</p>
                        <?php endif; ?>
                    </div>
                    <button type="button" class="ep-add-item-btn" onclick="epAddMediaItem('buttoned-cover')">+ إضافة صورة/فيديو</button>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Without RTS Button Page Media -->
            <?php if ($without_rts_button_page): ?>
            <div class="ep-page-section">
                <div class="ep-page-section-header">
                    <h2>📸 صور صفحة: أغطية بدون زر أمان</h2>
                </div>
                <div class="ep-page-section-content">
                    <input type="hidden" name="without_rts_button_media_page_id" value="<?php echo esc_attr($without_rts_button_page->ID); ?>">
                    <div class="ep-media-list" id="without-rts-button-media-list">
                        <?php if (!empty($without_rts_button_media) && is_array($without_rts_button_media)): ?>
                            <?php foreach ($without_rts_button_media as $index => $media): 
                                $media_url = '';
                                if (!empty($media['file_id'])) {
                                    $media_url = wp_get_attachment_url($media['file_id']);
                                } elseif (!empty($media['url'])) {
                                    $media_url = $media['url'];
                                }
                                if (empty($media_url)) continue;
                                $media_type = isset($media['type']) ? $media['type'] : 'image';
                            ?>
                            <div class="ep-media-item" data-index="<?php echo $index; ?>">
                                <div class="ep-media-preview">
                                    <?php if ($media_type === 'image'): ?>
                                        <img src="<?php echo esc_url($media_url); ?>" alt="<?php echo esc_attr($media['alt'] ?? ''); ?>">
                                    <?php else: ?>
                                        <div class="ep-video-placeholder"><i class="fas fa-video"></i></div>
                                    <?php endif; ?>
                                </div>
                                <div class="ep-media-details">
                                    <input type="hidden" name="without_rts_button_media[<?php echo $index; ?>][type]" value="<?php echo esc_attr($media_type); ?>">
                                    <input type="hidden" name="without_rts_button_media[<?php echo $index; ?>][file_id]" value="<?php echo esc_attr($media['file_id'] ?? ''); ?>">
                                    <input type="hidden" name="without_rts_button_media[<?php echo $index; ?>][url]" value="<?php echo esc_attr($media_url); ?>">
                                    <div class="ep-content-field"><label>العنوان</label><input type="text" name="without_rts_button_media[<?php echo $index; ?>][title]" value="<?php echo esc_attr($media['title'] ?? ''); ?>" placeholder="عنوان الصورة"></div>
                                    <div class="ep-content-field"><label>Alt Text</label><input type="text" name="without_rts_button_media[<?php echo $index; ?>][alt]" value="<?php echo esc_attr($media['alt'] ?? ''); ?>" placeholder="نص بديل"></div>
                                    <div class="ep-content-field"><label>الترتيب</label><input type="number" name="without_rts_button_media[<?php echo $index; ?>][order]" value="<?php echo esc_attr($media['order'] ?? $index); ?>" style="width: 80px;"></div>
                                </div>
                                <button type="button" class="ep-remove-item-btn" onclick="epRemoveMediaItem(this, 'without-rts-button')">حذف</button>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p style="color: #666; padding: 20px; text-align: center;">لا توجد صور أو فيديوهات مضافة حالياً</p>
                        <?php endif; ?>
                    </div>
                    <button type="button" class="ep-add-item-btn" onclick="epAddMediaItem('without-rts-button')">+ إضافة صورة/فيديو</button>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Checkout Page Media -->
            <?php if ($checkout_page): ?>
            <div class="ep-page-section">
                <div class="ep-page-section-header">
                    <h2>📸 صور صفحة: إتمام الطلب</h2>
                </div>
                <div class="ep-page-section-content">
                    <input type="hidden" name="checkout_media_page_id" value="<?php echo esc_attr($checkout_page->ID); ?>">
                    <div class="ep-media-list" id="checkout-media-list">
                        <?php if (!empty($checkout_media) && is_array($checkout_media)): ?>
                            <?php foreach ($checkout_media as $index => $media): 
                                $media_url = '';
                                if (!empty($media['file_id'])) {
                                    $media_url = wp_get_attachment_url($media['file_id']);
                                } elseif (!empty($media['url'])) {
                                    $media_url = $media['url'];
                                }
                                if (empty($media_url)) continue;
                                $media_type = isset($media['type']) ? $media['type'] : 'image';
                            ?>
                            <div class="ep-media-item" data-index="<?php echo $index; ?>">
                                <div class="ep-media-preview">
                                    <?php if ($media_type === 'image'): ?>
                                        <img src="<?php echo esc_url($media_url); ?>" alt="<?php echo esc_attr($media['alt'] ?? ''); ?>">
                                    <?php else: ?>
                                        <div class="ep-video-placeholder"><i class="fas fa-video"></i></div>
                                    <?php endif; ?>
                                </div>
                                <div class="ep-media-details">
                                    <input type="hidden" name="checkout_media[<?php echo $index; ?>][type]" value="<?php echo esc_attr($media_type); ?>">
                                    <input type="hidden" name="checkout_media[<?php echo $index; ?>][file_id]" value="<?php echo esc_attr($media['file_id'] ?? ''); ?>">
                                    <input type="hidden" name="checkout_media[<?php echo $index; ?>][url]" value="<?php echo esc_attr($media_url); ?>">
                                    <div class="ep-content-field"><label>العنوان</label><input type="text" name="checkout_media[<?php echo $index; ?>][title]" value="<?php echo esc_attr($media['title'] ?? ''); ?>" placeholder="عنوان الصورة"></div>
                                    <div class="ep-content-field"><label>Alt Text</label><input type="text" name="checkout_media[<?php echo $index; ?>][alt]" value="<?php echo esc_attr($media['alt'] ?? ''); ?>" placeholder="نص بديل"></div>
                                    <div class="ep-content-field"><label>الترتيب</label><input type="number" name="checkout_media[<?php echo $index; ?>][order]" value="<?php echo esc_attr($media['order'] ?? $index); ?>" style="width: 80px;"></div>
                                </div>
                                <button type="button" class="ep-remove-item-btn" onclick="epRemoveMediaItem(this, 'checkout')">حذف</button>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p style="color: #666; padding: 20px; text-align: center;">لا توجد صور أو فيديوهات مضافة حالياً</p>
                        <?php endif; ?>
                    </div>
                    <button type="button" class="ep-add-item-btn" onclick="epAddMediaItem('checkout')">+ إضافة صورة/فيديو</button>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Images Catalog Page Media -->
            <?php if ($images_catalog_page): ?>
            <div class="ep-page-section">
                <div class="ep-page-section-header">
                    <h2>📸 صور صفحة: كتالوج المنتجات</h2>
                </div>
                <div class="ep-page-section-content">
                    <input type="hidden" name="images_catalog_media_page_id" value="<?php echo esc_attr($images_catalog_page->ID); ?>">
                    <div class="ep-media-list" id="images-catalog-media-list">
                        <?php if (!empty($images_catalog_media) && is_array($images_catalog_media)): ?>
                            <?php foreach ($images_catalog_media as $index => $media): 
                                $media_url = '';
                                if (!empty($media['file_id'])) {
                                    $media_url = wp_get_attachment_url($media['file_id']);
                                } elseif (!empty($media['url'])) {
                                    $media_url = $media['url'];
                                }
                                if (empty($media_url)) continue;
                                $media_type = isset($media['type']) ? $media['type'] : 'image';
                            ?>
                            <div class="ep-media-item" data-index="<?php echo $index; ?>">
                                <div class="ep-media-preview">
                                    <?php if ($media_type === 'image'): ?>
                                        <img src="<?php echo esc_url($media_url); ?>" alt="<?php echo esc_attr($media['alt'] ?? ''); ?>">
                                    <?php else: ?>
                                        <div class="ep-video-placeholder"><i class="fas fa-video"></i></div>
                                    <?php endif; ?>
                                </div>
                                <div class="ep-media-details">
                                    <input type="hidden" name="images_catalog_media[<?php echo $index; ?>][type]" value="<?php echo esc_attr($media_type); ?>">
                                    <input type="hidden" name="images_catalog_media[<?php echo $index; ?>][file_id]" value="<?php echo esc_attr($media['file_id'] ?? ''); ?>">
                                    <input type="hidden" name="images_catalog_media[<?php echo $index; ?>][url]" value="<?php echo esc_attr($media_url); ?>">
                                    <div class="ep-content-field"><label>العنوان</label><input type="text" name="images_catalog_media[<?php echo $index; ?>][title]" value="<?php echo esc_attr($media['title'] ?? ''); ?>" placeholder="عنوان الصورة"></div>
                                    <div class="ep-content-field"><label>Alt Text</label><input type="text" name="images_catalog_media[<?php echo $index; ?>][alt]" value="<?php echo esc_attr($media['alt'] ?? ''); ?>" placeholder="نص بديل"></div>
                                    <div class="ep-content-field"><label>الترتيب</label><input type="number" name="images_catalog_media[<?php echo $index; ?>][order]" value="<?php echo esc_attr($media['order'] ?? $index); ?>" style="width: 80px;"></div>
                                </div>
                                <button type="button" class="ep-remove-item-btn" onclick="epRemoveMediaItem(this, 'images-catalog')">حذف</button>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p style="color: #666; padding: 20px; text-align: center;">لا توجد صور أو فيديوهات مضافة حالياً</p>
                        <?php endif; ?>
                    </div>
                    <button type="button" class="ep-add-item-btn" onclick="epAddMediaItem('images-catalog')">+ إضافة صورة/فيديو</button>
                </div>
            </div>
            <?php endif; ?>
            
            <button type="submit" class="ep-save-all-btn">💾 حفظ جميع الصور والفيديوهات</button>
        </form>
        
        <script>
        jQuery(document).ready(function($) {
            // Timeline items
            window.timelineIndex = <?php echo count($timeline ?? array()); ?>;
            window.epAddTimelineItem = function() {
                const wrapper = $('#about-timeline-items');
                const item = $('<div class="ep-list-item" data-index="' + window.timelineIndex + '">' +
                    '<input type="text" name="about[timeline_items][' + window.timelineIndex + '][year]" placeholder="السنة" style="width: 100px;">' +
                    '<input type="text" name="about[timeline_items][' + window.timelineIndex + '][title]" placeholder="العنوان" style="flex: 0 0 200px;">' +
                    '<textarea name="about[timeline_items][' + window.timelineIndex + '][text]" rows="2" placeholder="النص"></textarea>' +
                    '<button type="button" class="ep-remove-item-btn" onclick="epRemoveTimelineItem(this)">حذف</button>' +
                    '</div>');
                wrapper.append(item);
                window.timelineIndex++;
            };
            
            window.epRemoveTimelineItem = function(btn) {
                if (confirm('هل أنت متأكد من حذف هذا العنصر؟')) {
                    $(btn).closest('.ep-list-item').remove();
                }
            };
            
            // Features items (About)
            window.featureIndex = <?php echo count($features ?? array()); ?>;
            window.epAddFeatureItem = function() {
                const wrapper = $('#about-features-items');
                const item = $('<div class="ep-list-item" data-index="' + window.featureIndex + '">' +
                    '<input type="text" name="about[features][' + window.featureIndex + '][title]" placeholder="العنوان" style="flex: 0 0 200px;">' +
                    '<textarea name="about[features][' + window.featureIndex + '][text]" rows="2" placeholder="النص"></textarea>' +
                    '<button type="button" class="ep-remove-item-btn" onclick="epRemoveFeatureItem(this)">حذف</button>' +
                    '</div>');
                wrapper.append(item);
                window.featureIndex++;
            };
            
            window.epRemoveFeatureItem = function(btn) {
                if (confirm('هل أنت متأكد من حذف هذه الميزة؟')) {
                    $(btn).closest('.ep-list-item').remove();
                }
            };
            
            // Home features items
            window.homeFeatureIndex = <?php echo count($home_features ?? array()); ?>;
            window.epAddHomeFeatureItem = function() {
                const wrapper = $('#home-features-items');
                const item = $('<div class="ep-list-item" data-index="' + window.homeFeatureIndex + '">' +
                    '<input type="text" name="home[about_features][' + window.homeFeatureIndex + ']" placeholder="الميزة">' +
                    '<button type="button" class="ep-remove-item-btn" onclick="epRemoveHomeFeatureItem(this)">حذف</button>' +
                    '</div>');
                wrapper.append(item);
                window.homeFeatureIndex++;
            };
            
            window.epRemoveHomeFeatureItem = function(btn) {
                if (confirm('هل أنت متأكد من حذف هذه الميزة؟')) {
                    $(btn).closest('.ep-list-item').remove();
                }
            };
            
            // Team Members Functions
            window.teamMemberIndex = <?php echo count($team_members); ?>;
            
            window.epAddTeamMember = function() {
                const wrapper = $('#ep-team-members-list');
                const index = window.teamMemberIndex;
                const item = $('<div class="ep-team-member-item" data-index="' + index + '">' +
                    '<button type="button" class="ep-remove-item-btn" onclick="epRemoveTeamMember(this)">حذف</button>' +
                    '<h4>عضو ' + (index + 1) + '</h4>' +
                    '<div class="ep-content-field">' +
                    '<label>الصورة</label>' +
                    '<div style="display: flex; gap: 10px; align-items: center;">' +
                    '<input type="text" name="team_members[' + index + '][image]" class="ep-team-image-url" style="flex: 1;" placeholder="رابط الصورة أو اختر من المكتبة">' +
                    '<button type="button" class="button ep-select-image-btn" onclick="epSelectTeamImage(this)">اختر صورة</button>' +
                    '</div>' +
                    '<div class="ep-team-image-preview" style="margin-top: 10px; display: none;"></div>' +
                    '</div>' +
                    '<div class="ep-content-field">' +
                    '<label>الاسم</label>' +
                    '<input type="text" name="team_members[' + index + '][name]" required>' +
                    '</div>' +
                    '<div class="ep-content-field">' +
                    '<label>المنصب</label>' +
                    '<input type="text" name="team_members[' + index + '][position]" required>' +
                    '</div>' +
                    '</div>');
                wrapper.append(item);
                window.teamMemberIndex++;
            };
            
            window.epRemoveTeamMember = function(btn) {
                if (confirm('هل أنت متأكد من حذف هذا العضو؟')) {
                    $(btn).closest('.ep-team-member-item').remove();
                    // Re-index remaining items
                    $('.ep-team-member-item').each(function(index) {
                        $(this).find('h4').text('عضو ' + (index + 1));
                    });
                }
            };
            
            window.epSelectTeamImage = function(btn) {
                const frame = wp.media({
                    title: 'اختر صورة',
                    button: {
                        text: 'استخدم هذه الصورة'
                    },
                    multiple: false
                });
                
                frame.on('select', function() {
                    const attachment = frame.state().get('selection').first().toJSON();
                    const $item = $(btn).closest('.ep-team-member-item');
                    const $input = $item.find('.ep-team-image-url');
                    const $preview = $item.find('.ep-team-image-preview');
                    
                    $input.val(attachment.url);
                    $preview.html('<img src="' + attachment.url + '" alt="معاينة" style="max-width: 150px; height: auto; border: 1px solid #ddd; border-radius: 4px;">').show();
                });
                
                frame.open();
            };
            
            // Update preview when image URL changes
            $(document).on('blur', '.ep-team-image-url', function() {
                const url = $(this).val();
                const $preview = $(this).closest('.ep-content-field').find('.ep-team-image-preview');
                if (url) {
                    $preview.html('<img src="' + url + '" alt="معاينة" style="max-width: 150px; height: auto; border: 1px solid #ddd; border-radius: 4px;">').show();
                } else {
                    $preview.hide();
                }
            });
            
            // Form submit
            $('#ep-content-editor-form').on('submit', function(e) {
                e.preventDefault();
                
                const $btn = $(this).find('.ep-save-all-btn');
                const $msg = $('#ep-content-editor-message');
                
                $btn.prop('disabled', true).text('⏳ جاري الحفظ...');
                $msg.hide();
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'ep_save_content_editor',
                        nonce: $('#ep_content_editor_nonce').val(),
                        form_data: $(this).serialize()
                    },
                    success: function(response) {
                        if (response.success) {
                            $msg.removeClass('notice-error').addClass('notice-success').show().find('p').text('✓ تم حفظ جميع التغييرات بنجاح!');
                            $('html, body').animate({ scrollTop: 0 }, 300);
                            // Force page reload after 1 second to show changes
                            setTimeout(function() {
                                if (confirm('تم الحفظ بنجاح. هل تريد تحديث الصفحة لرؤية التغييرات؟')) {
                                    window.location.reload();
                                }
                            }, 1000);
                        } else {
                            $msg.removeClass('notice-success').addClass('notice-error').show().find('p').text('✗ حدث خطأ: ' + (response.data?.message || 'فشل الحفظ'));
                        }
                    },
                    error: function() {
                        $msg.removeClass('notice-success').addClass('notice-error').show().find('p').text('✗ حدث خطأ في الاتصال. حاول مرة أخرى.');
                    },
                    complete: function() {
                        $btn.prop('disabled', false).text('💾 حفظ جميع التغييرات');
                    }
                });
            });
            
            // ============================================
            // Media Management Functions
            // ============================================
            window.mediaIndexes = {
                about: <?php echo count($about_media); ?>,
                home: <?php echo count($home_media); ?>,
                contact: <?php echo count($contact_media); ?>,
                jars: <?php echo count($jars_media); ?>,
                'covers-selection': <?php echo count($covers_selection_media); ?>,
                'buttoned-cover': <?php echo count($buttoned_cover_media); ?>,
                'without-rts-button': <?php echo count($without_rts_button_media); ?>,
                checkout: <?php echo count($checkout_media); ?>,
                'images-catalog': <?php echo count($images_catalog_media); ?>
            };
            
            // Map page types (with hyphens) to field names (with underscores)
            const pageTypeToFieldMap = {
                'about': 'about',
                'home': 'home',
                'contact': 'contact',
                'jars': 'jars',
                'covers-selection': 'covers_selection',
                'buttoned-cover': 'buttoned_cover',
                'without-rts-button': 'without_rts_button',
                'checkout': 'checkout',
                'images-catalog': 'images_catalog'
            };
            
            window.epAddMediaItem = function(pageType) {
                const frame = wp.media({
                    title: 'اختر صورة أو فيديو',
                    button: {
                        text: 'استخدم هذا الملف'
                    },
                    multiple: false
                });
                
                frame.on('select', function() {
                    const attachment = frame.state().get('selection').first().toJSON();
                    const wrapper = $('#' + pageType + '-media-list');
                    const currentIndex = window.mediaIndexes[pageType];
                    const isImage = attachment.type === 'image';
                    const mediaUrl = attachment.url;
                    const mediaId = attachment.id;
                    
                    // Get field name (with underscores) from page type (with hyphens)
                    const fieldName = pageTypeToFieldMap[pageType] || pageType;
                    
                    const item = $('<div class="ep-media-item" data-index="' + currentIndex + '">' +
                        '<div class="ep-media-preview">' +
                        (isImage ? '<img src="' + mediaUrl + '" alt="">' : '<div class="ep-video-placeholder"><i class="fas fa-video"></i></div>') +
                        '</div>' +
                        '<div class="ep-media-details">' +
                        '<input type="hidden" name="' + fieldName + '_media[' + currentIndex + '][type]" value="' + attachment.type + '">' +
                        '<input type="hidden" name="' + fieldName + '_media[' + currentIndex + '][file_id]" value="' + mediaId + '">' +
                        '<input type="hidden" name="' + fieldName + '_media[' + currentIndex + '][url]" value="' + mediaUrl + '">' +
                        '<div class="ep-content-field">' +
                        '<label>العنوان</label>' +
                        '<input type="text" name="' + fieldName + '_media[' + currentIndex + '][title]" value="' + (attachment.title || '') + '" placeholder="عنوان الصورة">' +
                        '</div>' +
                        '<div class="ep-content-field">' +
                        '<label>Alt Text</label>' +
                        '<input type="text" name="' + fieldName + '_media[' + currentIndex + '][alt]" value="' + (attachment.alt || '') + '" placeholder="نص بديل للصورة">' +
                        '</div>' +
                        '<div class="ep-content-field">' +
                        '<label>الترتيب</label>' +
                        '<input type="number" name="' + fieldName + '_media[' + currentIndex + '][order]" value="' + currentIndex + '" style="width: 80px;">' +
                        '</div>' +
                        '</div>' +
                        '<button type="button" class="ep-remove-item-btn" onclick="epRemoveMediaItem(this, \'' + pageType + '\')">حذف</button>' +
                        '</div>');
                    
                    wrapper.append(item);
                    window.mediaIndexes[pageType]++;
                });
                
                frame.open();
            };
            
            window.epRemoveMediaItem = function(btn, pageType) {
                if (confirm('هل أنت متأكد من حذف هذا العنصر؟')) {
                    $(btn).closest('.ep-media-item').remove();
                }
            };
            
            // Media form submit
            $('#ep-media-editor-form').on('submit', function(e) {
                e.preventDefault();
                
                const $btn = $(this).find('.ep-save-all-btn');
                const $msg = $('#ep-content-editor-message');
                
                $btn.prop('disabled', true).text('⏳ جاري الحفظ...');
                $msg.hide();
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'ep_save_media_editor',
                        nonce: $('#ep_media_editor_nonce').val(),
                        form_data: $(this).serialize()
                    },
                    success: function(response) {
                        if (response.success) {
                            $msg.removeClass('notice-error').addClass('notice-success').show().find('p').text('✓ تم حفظ الصور والفيديوهات بنجاح!');
                            $('html, body').animate({ scrollTop: 0 }, 300);
                        } else {
                            $msg.removeClass('notice-success').addClass('notice-error').show().find('p').text('✗ حدث خطأ: ' + (response.data?.message || 'فشل الحفظ'));
                        }
                    },
                    error: function() {
                        $msg.removeClass('notice-success').addClass('notice-error').show().find('p').text('✗ حدث خطأ في الاتصال. حاول مرة أخرى.');
                    },
                    complete: function() {
                        $btn.prop('disabled', false).text('💾 حفظ جميع الصور والفيديوهات');
                    }
                });
            });
        });
        </script>
    </div>
    <?php
}

/**
 * AJAX: Save Content Editor
 */
function ep_ajax_save_content_editor() {
    check_ajax_referer('ep_content_editor_save', 'nonce');
    
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => 'ليس لديك صلاحية'));
    }
    
    // Parse form data
    parse_str($_POST['form_data'], $form_data);
    
    // Debug: Log form data
    if (defined('WP_DEBUG') && WP_DEBUG) {
        error_log('EP Content Editor: Team members in form_data: ' . print_r(isset($form_data['team_members']) ? $form_data['team_members'] : 'NOT SET', true));
    }
    
    // Save About Page
    if (isset($form_data['about_page_id']) && !empty($form_data['about'])) {
        $page_id = intval($form_data['about_page_id']);
        $content_data = array();
        
        if (isset($form_data['about']['hero_description'])) {
            $content_data['hero_description'] = sanitize_textarea_field($form_data['about']['hero_description']);
        }
        if (isset($form_data['about']['vision_text'])) {
            $content_data['vision_text'] = sanitize_textarea_field($form_data['about']['vision_text']);
        }
        if (isset($form_data['about']['mission_text'])) {
            $content_data['mission_text'] = sanitize_textarea_field($form_data['about']['mission_text']);
        }
        if (isset($form_data['about']['timeline_items']) && is_array($form_data['about']['timeline_items'])) {
            $timeline = array();
            foreach ($form_data['about']['timeline_items'] as $item) {
                if (!empty($item['year']) && !empty($item['title']) && !empty($item['text'])) {
                    $timeline[] = array(
                        'year' => sanitize_text_field($item['year']),
                        'title' => sanitize_text_field($item['title']),
                        'text' => sanitize_textarea_field($item['text'])
                    );
                }
            }
            $content_data['timeline_items'] = $timeline;
        }
        if (isset($form_data['about']['features']) && is_array($form_data['about']['features'])) {
            $features = array();
            foreach ($form_data['about']['features'] as $feature) {
                if (!empty($feature['title']) && !empty($feature['text'])) {
                    $features[] = array(
                        'title' => sanitize_text_field($feature['title']),
                        'text' => sanitize_textarea_field($feature['text'])
                    );
                }
            }
            $content_data['features'] = $features;
        }
        if (isset($form_data['about']['cta_description'])) {
            $content_data['cta_description'] = sanitize_textarea_field($form_data['about']['cta_description']);
        }
        
        update_post_meta($page_id, '_ep_about_content', $content_data);
    }
    
    // Save Home Page
    if (isset($form_data['home_page_id']) && !empty($form_data['home'])) {
        $page_id = intval($form_data['home_page_id']);
        $content_data = array();
        
        if (isset($form_data['home']['products_title'])) {
            $content_data['products_title'] = sanitize_text_field($form_data['home']['products_title']);
        }
        if (isset($form_data['home']['about_subtitle'])) {
            $content_data['about_subtitle'] = sanitize_text_field($form_data['home']['about_subtitle']);
        }
        if (isset($form_data['home']['about_title'])) {
            $content_data['about_title'] = sanitize_text_field($form_data['home']['about_title']);
        }
        if (isset($form_data['home']['about_description'])) {
            $content_data['about_description'] = sanitize_textarea_field($form_data['home']['about_description']);
        }
        if (isset($form_data['home']['about_features']) && is_array($form_data['home']['about_features'])) {
            $features = array();
            foreach ($form_data['home']['about_features'] as $feature) {
                $feature = sanitize_text_field($feature);
                if (!empty($feature)) {
                    $features[] = $feature;
                }
            }
            $content_data['about_features'] = $features;
        }
        if (isset($form_data['home']['industries_title'])) {
            $content_data['industries_title'] = sanitize_text_field($form_data['home']['industries_title']);
        }
        if (isset($form_data['home']['industries_subtitle'])) {
            $content_data['industries_subtitle'] = sanitize_textarea_field($form_data['home']['industries_subtitle']);
        }
        
        update_post_meta($page_id, '_ep_home_content', $content_data);
    }
    
    // Save Contact Page
    if (isset($form_data['contact_page_id']) && !empty($form_data['contact'])) {
        $page_id = intval($form_data['contact_page_id']);
        $content_data = array();
        
        if (isset($form_data['contact']['hero_description'])) {
            $content_data['hero_description'] = sanitize_textarea_field($form_data['contact']['hero_description']);
        }
        if (isset($form_data['contact']['form_title'])) {
            $content_data['form_title'] = sanitize_text_field($form_data['contact']['form_title']);
        }
        if (isset($form_data['contact']['form_subtitle'])) {
            $content_data['form_subtitle'] = sanitize_text_field($form_data['contact']['form_subtitle']);
        }
        
        update_post_meta($page_id, '_ep_contact_content', $content_data);
    }
    
    // Save Team Members
    if (isset($form_data['team_members']) && is_array($form_data['team_members'])) {
        $team_members = array();
        foreach ($form_data['team_members'] as $member) {
            // Handle both array and object formats
            $name = is_array($member) ? ($member['name'] ?? '') : ($member->name ?? '');
            $position = is_array($member) ? ($member['position'] ?? '') : ($member->position ?? '');
            $image = is_array($member) ? ($member['image'] ?? '') : ($member->image ?? '');
            
            if (!empty($name) && !empty($position)) {
                $team_members[] = array(
                    'name' => sanitize_text_field($name),
                    'position' => sanitize_text_field($position),
                    'image' => esc_url_raw($image)
                );
            }
        }
        
        // Save and clear cache
        update_option('ep_team_members', $team_members, false);
        wp_cache_delete('ep_team_members', 'options');
        wp_cache_flush();
        
        // Debug: Log saved data
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('EP Team Members: Saved ' . count($team_members) . ' members');
            error_log('EP Team Members: Data: ' . print_r($team_members, true));
        }
    }
    
    wp_send_json_success(array('message' => 'تم الحفظ بنجاح'));
}
add_action('wp_ajax_ep_save_content_editor', 'ep_ajax_save_content_editor');

/**
 * Helper function to save page media and track deleted folder images
 */
function ep_save_page_media_with_deletion_tracking($page_id, $form_media_array) {
    $media = array();
    
    // Get previous media to track deleted items from folder images
    $previous_media = get_post_meta($page_id, '_ep_page_media', true);
    if (!is_array($previous_media)) {
        $previous_media = array();
    }
    $previous_urls = array();
    foreach ($previous_media as $prev_item) {
        if (!empty($prev_item['url']) && empty($prev_item['file_id'])) {
            // Only track folder images (file_id = 0)
            $previous_urls[] = $prev_item['url'];
        }
    }
    
    if (is_array($form_media_array)) {
        foreach ($form_media_array as $item) {
            if (!is_array($item)) continue;
            
            $media_item = array(
                'type' => sanitize_text_field($item['type'] ?? 'image'),
                'file_id' => isset($item['file_id']) ? intval($item['file_id']) : 0,
                'url' => isset($item['url']) ? esc_url_raw($item['url']) : '',
                'title' => sanitize_text_field($item['title'] ?? ''),
                'alt' => sanitize_text_field($item['alt'] ?? ''),
                'order' => isset($item['order']) ? intval($item['order']) : 0,
            );
            
            if ($media_item['file_id'] || $media_item['url']) {
                $media[] = $media_item;
            }
        }
        
        // Sort by order
        if (!empty($media)) {
            usort($media, function($a, $b) {
                return ($a['order'] ?? 0) - ($b['order'] ?? 0);
            });
        }
    }
    
    // Track deleted folder images (items that were in previous_media but not in current media)
    $current_urls = array();
    foreach ($media as $item) {
        if (!empty($item['url']) && empty($item['file_id'])) {
            $current_urls[] = $item['url'];
        }
    }
    $deleted_urls = array_diff($previous_urls, $current_urls);
    
    // Get existing deleted list and merge
    $existing_deleted = get_post_meta($page_id, '_ep_page_media_deleted', true);
    if (!is_array($existing_deleted)) {
        $existing_deleted = array();
    }
    $all_deleted = array_unique(array_merge($existing_deleted, $deleted_urls));
    update_post_meta($page_id, '_ep_page_media_deleted', $all_deleted);
    
    update_post_meta($page_id, '_ep_page_media', $media);
}

/**
 * AJAX: Save Media Editor
 */
function ep_ajax_save_media_editor() {
    check_ajax_referer('ep_media_editor_save', 'nonce');
    
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => 'ليس لديك صلاحية'));
    }
    
    parse_str($_POST['form_data'], $form_data);
    
    // Save About Page Media
    if (isset($form_data['about_media_page_id'])) {
        $page_id = intval($form_data['about_media_page_id']);
        $media_array = isset($form_data['about_media']) && is_array($form_data['about_media']) ? $form_data['about_media'] : array();
        ep_save_page_media_with_deletion_tracking($page_id, $media_array);
    }
    
    // Save Home Page Media
    if (isset($form_data['home_media_page_id'])) {
        $page_id = intval($form_data['home_media_page_id']);
        $media_array = isset($form_data['home_media']) && is_array($form_data['home_media']) ? $form_data['home_media'] : array();
        ep_save_page_media_with_deletion_tracking($page_id, $media_array);
    }
    
    // Save Contact Page Media
    if (isset($form_data['contact_media_page_id'])) {
        $page_id = intval($form_data['contact_media_page_id']);
        $media_array = isset($form_data['contact_media']) && is_array($form_data['contact_media']) ? $form_data['contact_media'] : array();
        ep_save_page_media_with_deletion_tracking($page_id, $media_array);
    }
    
    // Save Jars Page Media
    if (isset($form_data['jars_media_page_id'])) {
        $page_id = intval($form_data['jars_media_page_id']);
        $media_array = isset($form_data['jars_media']) && is_array($form_data['jars_media']) ? $form_data['jars_media'] : array();
        ep_save_page_media_with_deletion_tracking($page_id, $media_array);
    }
    
    // Save Covers Selection Page Media
    if (isset($form_data['covers_selection_media_page_id'])) {
        $page_id = intval($form_data['covers_selection_media_page_id']);
        $media_array = isset($form_data['covers_selection_media']) && is_array($form_data['covers_selection_media']) ? $form_data['covers_selection_media'] : array();
        ep_save_page_media_with_deletion_tracking($page_id, $media_array);
    }
    
    // Save Buttoned Cover Page Media
    if (isset($form_data['buttoned_cover_media_page_id'])) {
        $page_id = intval($form_data['buttoned_cover_media_page_id']);
        $media_array = isset($form_data['buttoned_cover_media']) && is_array($form_data['buttoned_cover_media']) ? $form_data['buttoned_cover_media'] : array();
        ep_save_page_media_with_deletion_tracking($page_id, $media_array);
    }
    
    // Save Without RTS Button Page Media
    if (isset($form_data['without_rts_button_media_page_id'])) {
        $page_id = intval($form_data['without_rts_button_media_page_id']);
        $media_array = isset($form_data['without_rts_button_media']) && is_array($form_data['without_rts_button_media']) ? $form_data['without_rts_button_media'] : array();
        ep_save_page_media_with_deletion_tracking($page_id, $media_array);
    }
    
    // Save Checkout Page Media
    if (isset($form_data['checkout_media_page_id'])) {
        $page_id = intval($form_data['checkout_media_page_id']);
        $media_array = isset($form_data['checkout_media']) && is_array($form_data['checkout_media']) ? $form_data['checkout_media'] : array();
        ep_save_page_media_with_deletion_tracking($page_id, $media_array);
    }
    
    // Save Images Catalog Page Media
    if (isset($form_data['images_catalog_media_page_id'])) {
        $page_id = intval($form_data['images_catalog_media_page_id']);
        $media_array = isset($form_data['images_catalog_media']) && is_array($form_data['images_catalog_media']) ? $form_data['images_catalog_media'] : array();
        ep_save_page_media_with_deletion_tracking($page_id, $media_array);
    }
    
    wp_send_json_success(array('message' => 'تم حفظ الصور والفيديوهات بنجاح'));
}
add_action('wp_ajax_ep_save_media_editor', 'ep_ajax_save_media_editor');
