<?php
/**
 * Template Name: About Page - من نحن
 *
 * صفحة احترافية لعرض معلومات الشركة
 * Professional about page with modern design
 * 
 * كيفية إضافة الصور والفيديو:
 * 1. افتح الصفحة في Dashboard
 * 2. ستجد Meta Box "إدارة الصور والفيديوهات" في القائمة الجانبية
 * 3. أضف فيديو واحد للمصنع (سيظهر في قسم "شاهد مصنعنا")
 * 4. أضف صور فريق العمل (أول 3 صور بعد الفيديو ستظهر في قسم "فريقنا")
 * 5. احفظ الصفحة
 */

get_header();

// Get page media (images and videos)
$page_id = get_the_ID();
$page_media = array();
$about_video_url = '';
$team_images = array();

if ($page_id && function_exists('ep_get_page_media')) {
    $page_media = ep_get_page_media($page_id);
    
    if (!empty($page_media) && is_array($page_media)) {
        foreach ($page_media as $media) {
            if (isset($media['type'])) {
                if ($media['type'] === 'video' && empty($about_video_url)) {
                    // Get first video as factory video
                    if (function_exists('ep_get_page_media_url')) {
                        $about_video_url = ep_get_page_media_url($media);
                    }
                } elseif ($media['type'] === 'image') {
                    // Collect team images (first 3 images after video)
                    if (function_exists('ep_get_page_media_url')) {
                        $image_url = ep_get_page_media_url($media);
                        if ($image_url && count($team_images) < 3) {
                            $team_images[] = array(
                                'url' => $image_url,
                                'name' => !empty($media['title']) ? $media['title'] : '',
                                'alt' => !empty($media['alt']) ? $media['alt'] : (!empty($media['title']) ? $media['title'] : 'عضو الفريق')
                            );
                        }
                    }
                }
            }
        }
    }
}

// Get team members from database (saved from dashboard)
wp_cache_delete('ep_team_members', 'options');
$saved_team_members = get_option('ep_team_members', false);

// Default team members data with professional descriptions (fallback)
$default_team_members = array(
    array(
        'name' => 'أحمد محمد', 
        'role' => 'المدير العام', 
        'position' => 'المدير العام',
        'description' => 'قائد فريق محترف بخبرة 15+ عاماً في إدارة الشركات الصناعية وتطوير الأعمال',
        'default_image' => 'https://images.unsplash.com/photo-1472099645785-5658abf4ff4e?w=400&q=80'
    ),
    array(
        'name' => 'محمد علي', 
        'role' => 'مدير الإنتاج', 
        'position' => 'مدير الإنتاج',
        'description' => 'خبير في إدارة خطوط الإنتاج وضمان معايير الجودة العالمية ISO',
        'default_image' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=400&q=80'
    ),
    array(
        'name' => 'سارة أحمد', 
        'role' => 'مديرة المبيعات', 
        'position' => 'مديرة المبيعات',
        'description' => 'متخصصة في تطوير المبيعات وبناء علاقات عملاء قوية ومستدامة',
        'default_image' => 'https://images.unsplash.com/photo-1494790108377-be9c29b29330?w=400&q=80'
    )
);

// Use saved data if available, otherwise use defaults
if ($saved_team_members !== false && is_array($saved_team_members) && !empty($saved_team_members)) {
    // Convert saved format to page format
    $team_members = array();
    foreach ($saved_team_members as $saved_member) {
        $team_members[] = array(
            'name' => $saved_member['name'] ?? '',
            'role' => $saved_member['position'] ?? '',
            'position' => $saved_member['position'] ?? '',
            'description' => '', // Can be added later if needed
            'image' => $saved_member['image'] ?? '',
            'alt' => $saved_member['name'] ?? ''
        );
    }
} else {
    // Use defaults
    $team_members = $default_team_members;
}

// Merge team images: Priority is Saved images (from dashboard) > Media library images > Default images
foreach ($team_members as $index => &$member) {
    // Priority 1: Use saved image from dashboard if exists and is not a default/placeholder
    $is_saved_image = !empty($member['image']) && 
                      strpos($member['image'], 'unsplash.com') === false && 
                      strpos($member['image'], 'default_image') === false;
    
    if ($is_saved_image) {
        // Use saved image from dashboard (highest priority) - keep it as is
        $member['alt'] = !empty($member['alt']) ? $member['alt'] : $member['name'];
    } 
    // Priority 2: Use image from media library if no saved image
    elseif (isset($team_images[$index]) && !empty($team_images[$index]['url'])) {
        $member['image'] = $team_images[$index]['url'];
        $member['alt'] = !empty($team_images[$index]['alt']) ? $team_images[$index]['alt'] : $member['name'];
        // Use title from media if available as description
        if (!empty($team_images[$index]['name']) && empty($member['description'])) {
            $member['description'] = $team_images[$index]['name'];
        }
    } 
    // Priority 3: Use default image if no saved image and no media library image
    else {
        if (empty($member['image']) || strpos($member['image'], 'unsplash.com') !== false) {
            $member['image'] = isset($member['default_image']) ? $member['default_image'] : get_template_directory_uri() . '/assets/images/team1.jpg';
        }
        $member['alt'] = $member['name'];
    }
    
    // Ensure image URL is valid
    if (empty($member['image'])) {
        $member['image'] = get_template_directory_uri() . '/assets/images/team1.jpg';
    }
    
    // Ensure description exists
    if (empty($member['description'])) {
        $member['description'] = 'عضو فريق محترف في ' . $member['role'];
    }
}
unset($member);

// Get URLs
$contact_url = function_exists('ep_find_page_url_by_template') 
    ? ep_find_page_url_by_template('page-contact-us.php') 
    : home_url('/contact-us');
$products_url = function_exists('ep_get_jars_url') 
    ? ep_get_jars_url() 
    : home_url('/jars');

// Get content data from Meta Box
$content_data = get_post_meta($page_id, '_ep_about_content', true);
if (!is_array($content_data)) {
    $content_data = array();
}

// Hero description
$hero_description = isset($content_data['hero_description']) && !empty($content_data['hero_description']) 
    ? $content_data['hero_description'] 
    : 'شركة رائدة في تصنيع وتوريد البرطمانات والأغطية الزجاجية عالية الجودة، نخدم أكثر من 100 عميل في مصر والشرق الأوسط.';

// Vision & Mission
$vision_text = isset($content_data['vision_text']) && !empty($content_data['vision_text'])
    ? $content_data['vision_text']
    : 'أن نكون الشريك الأمثل والخيار الأول في توفير حلول التعبئة والتغليف الزجاجية عالية الجودة للصناعات الغذائية والكوزماتيكية في مصر والشرق الأوسط.';

$mission_text = isset($content_data['mission_text']) && !empty($content_data['mission_text'])
    ? $content_data['mission_text']
    : 'تقديم منتجات عالية الجودة تلبي معايير السلامة والصحة العالمية، مع التزامنا بخدمة عملاء مميزة وتوصيل سريع وأسعار تنافسية.';

// Timeline items
$timeline_items = isset($content_data['timeline_items']) && is_array($content_data['timeline_items']) && !empty($content_data['timeline_items'])
    ? $content_data['timeline_items']
    : array(
        array('year' => '2010', 'title' => 'البداية', 'text' => 'تأسيس الشركة في العاشر من رمضان'),
        array('year' => '2013', 'title' => 'التوسع', 'text' => 'افتتاح خط إنتاج جديد للأغطية المعدنية'),
        array('year' => '2016', 'title' => 'الجودة', 'text' => 'الحصول على شهادة ISO 9001'),
        array('year' => '2019', 'title' => 'النمو', 'text' => 'تجاوز 100 عميل نشط في مصر والشرق الأوسط'),
        array('year' => '2022', 'title' => 'التطوير', 'text' => 'تحديث خطوط الإنتاج بأحدث التقنيات'),
        array('year' => '2025', 'title' => 'الريادة', 'text' => 'نحو قيادة سوق التعبئة والتغليف في المنطقة')
    );

// Features
$features = isset($content_data['features']) && is_array($content_data['features']) && !empty($content_data['features'])
    ? $content_data['features']
    : array(
        array('title' => 'جودة عالمية', 'text' => 'منتجات معتمدة بشهادات جودة ISO 9001 العالمية'),
        array('title' => 'مصنع حديث', 'text' => 'خطوط إنتاج متطورة بأحدث التقنيات الأوروبية'),
        array('title' => 'تشكيلة واسعة', 'text' => 'أحجام وأشكال متنوعة تناسب جميع الاحتياجات'),
        array('title' => 'خدمة متميزة', 'text' => 'دعم فني وخدمة عملاء على مدار الساعة'),
        array('title' => 'توصيل سريع', 'text' => 'شحن لجميع محافظات مصر والدول العربية'),
        array('title' => 'أسعار تنافسية', 'text' => 'أفضل الأسعار مع الحفاظ على أعلى جودة')
    );

// CTA description
$cta_description = isset($content_data['cta_description']) && !empty($content_data['cta_description'])
    ? $content_data['cta_description']
    : 'تواصل معنا اليوم واحصل على أفضل العروض والأسعار';
?>

<main class="about-page" dir="rtl">
    <!-- ============================================
         Hero Section
         ============================================ -->
    <section class="about-hero ep-animate-on-scroll">
        <div class="about-hero-overlay"></div>
        <div class="about-hero-container">
            <div class="about-hero-content">
                <div class="about-hero-badge">
                    <i class="fas fa-industry"></i>
                    <span>منذ 2010</span>
                </div>
                <h1 class="about-hero-title">
                    من نحن
                    <span class="about-hero-title-accent">Easy Pack</span>
                </h1>
                <p class="about-hero-description">
                    <?php echo esc_html($hero_description); ?>
            </p>
        </div>
        </div>
    </section>

    <!-- ============================================
         Statistics Section
         ============================================ -->
    <section class="about-stats">
        <div class="about-stats-container">
            <div class="about-stats-grid">
                <div class="about-stat-card ep-animate-on-scroll">
                    <div class="about-stat-icon about-stat-icon-blue">
                        <i class="fas fa-industry"></i>
                    </div>
                    <div class="about-stat-number" data-target="15">0</div>
                    <div class="about-stat-label">سنة خبرة</div>
                </div>
                <div class="about-stat-card ep-animate-on-scroll">
                    <div class="about-stat-icon about-stat-icon-green">
                        <i class="fas fa-box"></i>
                    </div>
                    <div class="about-stat-number" data-target="4000">0</div>
                    <div class="about-stat-label">خط إنتاج</div>
                </div>
                <div class="about-stat-card ep-animate-on-scroll">
                    <div class="about-stat-icon about-stat-icon-purple">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="about-stat-number" data-target="100">0</div>
                    <div class="about-stat-label">عميل نشط</div>
                </div>
                <div class="about-stat-card ep-animate-on-scroll">
                    <div class="about-stat-icon about-stat-icon-orange">
                        <i class="fas fa-award"></i>
                    </div>
                    <div class="about-stat-number">ISO</div>
                    <div class="about-stat-label">شهادة جودة</div>
            </div>
            </div>
        </div>
    </section>

    <!-- ============================================
         Vision & Mission Section
         ============================================ -->
    <section class="about-section">
        <div class="about-section-container">
            <div class="about-vision-grid">
                <div class="about-card about-card-hover ep-animate-on-scroll">
                    <div class="about-card-icon about-card-icon-blue">
                        <i class="fas fa-eye"></i>
                    </div>
                    <h2 class="about-card-title">رؤيتنا</h2>
                    <p class="about-card-text">
                        <?php echo esc_html($vision_text); ?>
                </p>
            </div>
                <div class="about-card about-card-hover ep-animate-on-scroll">
                    <div class="about-card-icon about-card-icon-green">
                        <i class="fas fa-bullseye"></i>
                    </div>
                    <h2 class="about-card-title">رسالتنا</h2>
                    <p class="about-card-text">
                        <?php echo esc_html($mission_text); ?>
                </p>
            </div>
        </div>
        </div>
    </section>

    <!-- ============================================
         Timeline Section
         ============================================ -->
    <section class="about-section about-section-alt">
        <div class="about-section-container">
            <div class="about-section-header">
                <span class="about-section-label">رحلتنا</span>
                <h2 class="about-section-title">مسيرة النجاح</h2>
            </div>
            <div class="about-timeline">
                <div class="about-timeline-line"></div>
                <div class="about-timeline-items">
                    <?php foreach ($timeline_items as $index => $item): ?>
                        <?php $is_right = ($index % 2 === 0); ?>
                        <div class="about-timeline-item <?php echo $is_right ? 'about-timeline-item-right' : 'about-timeline-item-left'; ?> ep-animate-on-scroll">
                            <?php if (!$is_right): ?>
                                <div class="about-timeline-empty"></div>
                                <div class="about-timeline-dot"></div>
                            <?php endif; ?>
                            <div class="about-timeline-card">
                                <div class="about-timeline-year"><?php echo esc_html($item['year']); ?></div>
                                <h3 class="about-timeline-title"><?php echo esc_html($item['title']); ?></h3>
                                <p class="about-timeline-text"><?php echo esc_html($item['text']); ?></p>
                            </div>
                            <?php if ($is_right): ?>
                                <div class="about-timeline-dot"></div>
                                <div class="about-timeline-empty"></div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- ============================================
         Features Section
         ============================================ -->
    <section class="about-section">
        <div class="about-section-container">
            <div class="about-section-header">
                <span class="about-section-label">لماذا نحن؟</span>
                <h2 class="about-section-title">مميزاتنا</h2>
            </div>
            <div class="about-features-grid">
                <?php foreach ($features as $index => $feature): ?>
                <div class="about-feature-card ep-animate-on-scroll">
                    <div class="about-feature-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <h3 class="about-feature-title"><?php echo esc_html($feature['title']); ?></h3>
                    <p class="about-feature-text"><?php echo esc_html($feature['text']); ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ============================================
         Video Section
         ============================================ -->
    <section class="about-section about-section-alt">
        <div class="about-section-container">
            <div class="about-section-header">
                <span class="about-section-label">جولة افتراضية</span>
                <h2 class="about-section-title">شاهد مصنعنا</h2>
            </div>
            <div class="about-video-container">
                <?php if (!empty($about_video_url)): ?>
                <div class="about-video-wrapper">
                    <video class="about-video" autoplay loop playsinline muted>
                        <source src="<?php echo esc_url($about_video_url); ?>" type="video/mp4">
                        المتصفح لا يدعم تشغيل الفيديو.
                    </video>
                </div>
                <?php else: ?>
                <div class="about-video-placeholder">
                    <div class="about-video-placeholder-icon">
                        <i class="fas fa-video"></i>
                    </div>
                    <p class="about-video-placeholder-text">أضف فيديو المصنع من القائمة الجانبية في Dashboard</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- ============================================
         Team Section
         ============================================ -->
    <section class="about-section">
        <div class="about-section-container">
            <div class="about-section-header">
                <span class="about-section-label">فريقنا</span>
                <h2 class="about-section-title">القيادة</h2>
            </div>
            <div class="about-team-grid">
                <?php foreach ($team_members as $index => $member): ?>
                <div class="about-team-card ep-animate-on-scroll">
                    <div class="about-team-image">
                        <img src="<?php echo esc_url($member['image']); ?>" 
                             alt="<?php echo esc_attr($member['alt']); ?>" 
                             loading="<?php echo $index === 0 ? 'eager' : 'lazy'; ?>"
                             <?php echo $index === 0 ? 'fetchpriority="high"' : ''; ?>>
                        <div class="about-team-overlay"></div>
                    </div>
                    <div class="about-team-info">
                        <h3 class="about-team-name"><?php echo esc_html($member['name']); ?></h3>
                        <p class="about-team-role"><?php echo esc_html($member['role']); ?></p>
                        <?php if (!empty($member['description'])): ?>
                        <p class="about-team-description"><?php echo esc_html($member['description']); ?></p>
                        <?php endif; ?>
            </div>
        </div>
                <?php endforeach; ?>
        </div>
    </div>
</section>

    <!-- ============================================
         CTA Section
         ============================================ -->
    <section class="about-cta">
        <div class="about-cta-container">
            <h2 class="about-cta-title">هل أنت مستعد للبدء؟</h2>
            <p class="about-cta-description">
                <?php echo esc_html($cta_description); ?>
            </p>
            <div class="about-cta-buttons">
                <a href="<?php echo esc_url($contact_url); ?>" class="about-cta-btn about-cta-btn-primary">
                    <span>تواصل معنا</span>
                    <i class="fas fa-arrow-left"></i>
                </a>
                <a href="<?php echo esc_url($products_url); ?>" class="about-cta-btn about-cta-btn-secondary">
                    <span>تصفح المنتجات</span>
                    <i class="fas fa-box"></i>
                </a>
            </div>
        </div>
    </section>
</main>

<?php get_footer(); ?>
