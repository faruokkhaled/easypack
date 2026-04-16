<?php
/**
 * Page Content Manager - إدارة محتوى الفقرات لكل صفحة
 * 
 * نظام إدارة جميع النصوص والفقرات لكل صفحة من Dashboard
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Add Content Meta Box to About Page
 */
function ep_add_about_content_meta_box() {
    global $post;
    if (!$post) {
        return;
    }
    
    $template = get_post_meta($post->ID, '_wp_page_template', true);
    if ($template === 'page-about.php' || is_page_template('page-about.php')) {
        add_meta_box(
            'ep_about_content',
            '📝 إدارة محتوى الفقرات - صفحة من نحن',
            'ep_about_content_callback',
            'page',
            'normal',
            'high'
        );
    }
}
add_action('add_meta_boxes', 'ep_add_about_content_meta_box');

/**
 * About Page Content Meta Box Callback
 */
function ep_about_content_callback($post) {
    wp_nonce_field('ep_about_content_save', 'ep_about_content_nonce');
    
    $content_data = get_post_meta($post->ID, '_ep_about_content', true);
    if (!is_array($content_data)) {
        $content_data = array();
    }
    
    // Default values
    $hero_description = isset($content_data['hero_description']) ? $content_data['hero_description'] : 'شركة رائدة في تصنيع وتوريد البرطمانات والأغطية الزجاجية عالية الجودة، نخدم أكثر من 100 عميل في مصر والشرق الأوسط.';
    $vision_text = isset($content_data['vision_text']) ? $content_data['vision_text'] : 'أن نكون الشريك الأمثل والخيار الأول في توفير حلول التعبئة والتغليف الزجاجية عالية الجودة للصناعات الغذائية والكوزماتيكية في مصر والشرق الأوسط.';
    $mission_text = isset($content_data['mission_text']) ? $content_data['mission_text'] : 'تقديم منتجات عالية الجودة تلبي معايير السلامة والصحة العالمية، مع التزامنا بخدمة عملاء مميزة وتوصيل سريع وأسعار تنافسية.';
    $timeline_items = isset($content_data['timeline_items']) && is_array($content_data['timeline_items']) ? $content_data['timeline_items'] : array(
        array('year' => '2010', 'title' => 'البداية', 'text' => 'تأسيس الشركة في العاشر من رمضان'),
        array('year' => '2013', 'title' => 'التوسع', 'text' => 'افتتاح خط إنتاج جديد للأغطية المعدنية'),
        array('year' => '2016', 'title' => 'الجودة', 'text' => 'الحصول على شهادة ISO 9001'),
        array('year' => '2019', 'title' => 'النمو', 'text' => 'تجاوز 100 عميل نشط في مصر والشرق الأوسط'),
        array('year' => '2022', 'title' => 'التطوير', 'text' => 'تحديث خطوط الإنتاج بأحدث التقنيات'),
        array('year' => '2025', 'title' => 'الريادة', 'text' => 'نحو قيادة سوق التعبئة والتغليف في المنطقة')
    );
    $features = isset($content_data['features']) && is_array($content_data['features']) ? $content_data['features'] : array(
        array('title' => 'جودة عالمية', 'text' => 'منتجات معتمدة بشهادات جودة ISO 9001 العالمية'),
        array('title' => 'مصنع حديث', 'text' => 'خطوط إنتاج متطورة بأحدث التقنيات الأوروبية'),
        array('title' => 'تشكيلة واسعة', 'text' => 'أحجام وأشكال متنوعة تناسب جميع الاحتياجات'),
        array('title' => 'خدمة متميزة', 'text' => 'دعم فني وخدمة عملاء على مدار الساعة'),
        array('title' => 'توصيل سريع', 'text' => 'شحن لجميع محافظات مصر والدول العربية'),
        array('title' => 'أسعار تنافسية', 'text' => 'أفضل الأسعار مع الحفاظ على أعلى جودة')
    );
    $cta_description = isset($content_data['cta_description']) ? $content_data['cta_description'] : 'تواصل معنا اليوم واحصل على أفضل العروض والأسعار';
    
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
        .ep-timeline-item, .ep-feature-item {
            background: #fff;
            padding: 15px;
            margin-bottom: 15px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        .ep-timeline-item h4, .ep-feature-item h4 {
            margin-top: 0;
            margin-bottom: 15px;
            color: #0073aa;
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
            float: left;
        }
        .ep-remove-item-btn:hover {
            background: #a00;
        }
        .ep-timeline-items-wrapper, .ep-features-wrapper {
            margin-top: 15px;
        }
        </style>
        
        <!-- Hero Description -->
        <div class="ep-content-section">
            <h3>وصف الصفحة الرئيسية (Hero Description)</h3>
            <div class="ep-content-field">
                <label for="ep_hero_description">الوصف</label>
                <textarea id="ep_hero_description" name="ep_about_content[hero_description]" rows="3"><?php echo esc_textarea($hero_description); ?></textarea>
            </div>
        </div>
        
        <!-- Vision & Mission -->
        <div class="ep-content-section">
            <h3>الرؤية والرسالة</h3>
            <div class="ep-content-field">
                <label for="ep_vision_text">نص الرؤية</label>
                <textarea id="ep_vision_text" name="ep_about_content[vision_text]" rows="3"><?php echo esc_textarea($vision_text); ?></textarea>
            </div>
            <div class="ep-content-field">
                <label for="ep_mission_text">نص الرسالة</label>
                <textarea id="ep_mission_text" name="ep_about_content[mission_text]" rows="3"><?php echo esc_textarea($mission_text); ?></textarea>
            </div>
        </div>
        
        <!-- Timeline -->
        <div class="ep-content-section">
            <h3>مسيرة النجاح (Timeline)</h3>
            <div class="ep-timeline-items-wrapper" id="ep-timeline-items">
                <?php foreach ($timeline_items as $index => $item): ?>
                    <div class="ep-timeline-item" data-index="<?php echo $index; ?>">
                        <button type="button" class="ep-remove-item-btn" onclick="epRemoveTimelineItem(this)">حذف</button>
                        <h4>عنصر <?php echo $index + 1; ?></h4>
                        <div class="ep-content-field">
                            <label>السنة</label>
                            <input type="text" name="ep_about_content[timeline_items][<?php echo $index; ?>][year]" value="<?php echo esc_attr($item['year']); ?>" required>
                        </div>
                        <div class="ep-content-field">
                            <label>العنوان</label>
                            <input type="text" name="ep_about_content[timeline_items][<?php echo $index; ?>][title]" value="<?php echo esc_attr($item['title']); ?>" required>
                        </div>
                        <div class="ep-content-field">
                            <label>النص</label>
                            <textarea name="ep_about_content[timeline_items][<?php echo $index; ?>][text]" rows="2" required><?php echo esc_textarea($item['text']); ?></textarea>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <button type="button" class="ep-add-item-btn" onclick="epAddTimelineItem()">+ إضافة عنصر جديد</button>
        </div>
        
        <!-- Features -->
        <div class="ep-content-section">
            <h3>المميزات (Features)</h3>
            <div class="ep-features-wrapper" id="ep-features">
                <?php foreach ($features as $index => $feature): ?>
                    <div class="ep-feature-item" data-index="<?php echo $index; ?>">
                        <button type="button" class="ep-remove-item-btn" onclick="epRemoveFeatureItem(this)">حذف</button>
                        <h4>ميزة <?php echo $index + 1; ?></h4>
                        <div class="ep-content-field">
                            <label>العنوان</label>
                            <input type="text" name="ep_about_content[features][<?php echo $index; ?>][title]" value="<?php echo esc_attr($feature['title']); ?>" required>
                        </div>
                        <div class="ep-content-field">
                            <label>النص</label>
                            <textarea name="ep_about_content[features][<?php echo $index; ?>][text]" rows="2" required><?php echo esc_textarea($feature['text']); ?></textarea>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <button type="button" class="ep-add-item-btn" onclick="epAddFeatureItem()">+ إضافة ميزة جديدة</button>
        </div>
        
        <!-- CTA -->
        <div class="ep-content-section">
            <h3>قسم الدعوة للعمل (CTA)</h3>
            <div class="ep-content-field">
                <label for="ep_cta_description">الوصف</label>
                <textarea id="ep_cta_description" name="ep_about_content[cta_description]" rows="2"><?php echo esc_textarea($cta_description); ?></textarea>
            </div>
        </div>
        
        <script>
        let timelineIndex = <?php echo count($timeline_items); ?>;
        let featureIndex = <?php echo count($features); ?>;
        
        function epAddTimelineItem() {
            const wrapper = document.getElementById('ep-timeline-items');
            const item = document.createElement('div');
            item.className = 'ep-timeline-item';
            item.setAttribute('data-index', timelineIndex);
            item.innerHTML = `
                <button type="button" class="ep-remove-item-btn" onclick="epRemoveTimelineItem(this)">حذف</button>
                <h4>عنصر ${timelineIndex + 1}</h4>
                <div class="ep-content-field">
                    <label>السنة</label>
                    <input type="text" name="ep_about_content[timeline_items][${timelineIndex}][year]" value="" required>
                </div>
                <div class="ep-content-field">
                    <label>العنوان</label>
                    <input type="text" name="ep_about_content[timeline_items][${timelineIndex}][title]" value="" required>
                </div>
                <div class="ep-content-field">
                    <label>النص</label>
                    <textarea name="ep_about_content[timeline_items][${timelineIndex}][text]" rows="2" required></textarea>
                </div>
            `;
            wrapper.appendChild(item);
            timelineIndex++;
        }
        
        function epRemoveTimelineItem(btn) {
            if (confirm('هل أنت متأكد من حذف هذا العنصر؟')) {
                btn.closest('.ep-timeline-item').remove();
                // Re-index remaining items
                const items = document.querySelectorAll('.ep-timeline-item');
                items.forEach((item, index) => {
                    const h4 = item.querySelector('h4');
                    if (h4) h4.textContent = 'عنصر ' + (index + 1);
                });
            }
        }
        
        function epAddFeatureItem() {
            const wrapper = document.getElementById('ep-features');
            const item = document.createElement('div');
            item.className = 'ep-feature-item';
            item.setAttribute('data-index', featureIndex);
            item.innerHTML = `
                <button type="button" class="ep-remove-item-btn" onclick="epRemoveFeatureItem(this)">حذف</button>
                <h4>ميزة ${featureIndex + 1}</h4>
                <div class="ep-content-field">
                    <label>العنوان</label>
                    <input type="text" name="ep_about_content[features][${featureIndex}][title]" value="" required>
                </div>
                <div class="ep-content-field">
                    <label>النص</label>
                    <textarea name="ep_about_content[features][${featureIndex}][text]" rows="2" required></textarea>
                </div>
            `;
            wrapper.appendChild(item);
            featureIndex++;
        }
        
        function epRemoveFeatureItem(btn) {
            if (confirm('هل أنت متأكد من حذف هذه الميزة؟')) {
                btn.closest('.ep-feature-item').remove();
                // Re-index remaining items
                const items = document.querySelectorAll('.ep-feature-item');
                items.forEach((item, index) => {
                    const h4 = item.querySelector('h4');
                    if (h4) h4.textContent = 'ميزة ' + (index + 1);
                });
            }
        }
        </script>
    </div>
    <?php
}

/**
 * Save About Page Content
 */
function ep_save_about_content($post_id) {
    if (!isset($_POST['ep_about_content_nonce']) || !wp_verify_nonce($_POST['ep_about_content_nonce'], 'ep_about_content_save')) {
        return;
    }
    
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }
    
    if (isset($_POST['ep_about_content'])) {
        $content_data = array();
        
        // Hero description
        if (isset($_POST['ep_about_content']['hero_description'])) {
            $content_data['hero_description'] = sanitize_textarea_field($_POST['ep_about_content']['hero_description']);
        }
        
        // Vision & Mission
        if (isset($_POST['ep_about_content']['vision_text'])) {
            $content_data['vision_text'] = sanitize_textarea_field($_POST['ep_about_content']['vision_text']);
        }
        if (isset($_POST['ep_about_content']['mission_text'])) {
            $content_data['mission_text'] = sanitize_textarea_field($_POST['ep_about_content']['mission_text']);
        }
        
        // Timeline items
        if (isset($_POST['ep_about_content']['timeline_items']) && is_array($_POST['ep_about_content']['timeline_items'])) {
            $timeline_items = array();
            foreach ($_POST['ep_about_content']['timeline_items'] as $item) {
                if (!empty($item['year']) && !empty($item['title']) && !empty($item['text'])) {
                    $timeline_items[] = array(
                        'year' => sanitize_text_field($item['year']),
                        'title' => sanitize_text_field($item['title']),
                        'text' => sanitize_textarea_field($item['text'])
                    );
                }
            }
            $content_data['timeline_items'] = $timeline_items;
        }
        
        // Features
        if (isset($_POST['ep_about_content']['features']) && is_array($_POST['ep_about_content']['features'])) {
            $features = array();
            foreach ($_POST['ep_about_content']['features'] as $feature) {
                if (!empty($feature['title']) && !empty($feature['text'])) {
                    $features[] = array(
                        'title' => sanitize_text_field($feature['title']),
                        'text' => sanitize_textarea_field($feature['text'])
                    );
                }
            }
            $content_data['features'] = $features;
        }
        
        // CTA description
        if (isset($_POST['ep_about_content']['cta_description'])) {
            $content_data['cta_description'] = sanitize_textarea_field($_POST['ep_about_content']['cta_description']);
        }
        
        update_post_meta($post_id, '_ep_about_content', $content_data);
    }
}
add_action('save_post', 'ep_save_about_content');
