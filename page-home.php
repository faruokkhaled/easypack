<?php
/**
 * Template Name: Home – Company Portfolio
 *
 * صفحة رئيسية احترافية منظمة ومنسقة
 */

get_header();

// Get content data from Meta Box
$page_id = get_the_ID();
$home_content = get_post_meta($page_id, '_ep_home_content', true);
if (!is_array($home_content)) {
    $home_content = array();
}

// Products section
$products_title = isset($home_content['products_title']) && !empty($home_content['products_title'])
    ? $home_content['products_title']
    : 'اكتشف تشكيلتنا الواسعة';

// About section
$about_subtitle = isset($home_content['about_subtitle']) && !empty($home_content['about_subtitle'])
    ? $home_content['about_subtitle']
    : 'من نحن';
$about_title = isset($home_content['about_title']) && !empty($home_content['about_title'])
    ? $home_content['about_title']
    : 'شريكك الأمثل في حلول التعبئة والتغليف';
$about_description = isset($home_content['about_description']) && !empty($home_content['about_description'])
    ? $home_content['about_description']
    : 'منذ عام 2010، نسعى لنكون الشريك الأمثل في توفير حلول التعبئة والتغليف الزجاجية عالية الجودة للصناعات الغذائية والكوزماتيكية. نلتزم بتقديم منتجات تلبي معايير السلامة والصحة العالمية، مع خدمة عملاء مميزة وتوصيل سريع لجميع المحافظات.';
$about_features = isset($home_content['about_features']) && is_array($home_content['about_features']) && !empty($home_content['about_features'])
    ? $home_content['about_features']
    : array('شهادات جودة ISO', 'تشكيلة واسعة', 'مصنع حديث', 'خدمة 24/7');

// Industries section
$industries_title = isset($home_content['industries_title']) && !empty($home_content['industries_title'])
    ? $home_content['industries_title']
    : 'مجالات استخدام البرطمانات الزجاجية';
$industries_subtitle = isset($home_content['industries_subtitle']) && !empty($home_content['industries_subtitle'])
    ? $home_content['industries_subtitle']
    : 'نخدم مجموعة واسعة من الصناعات والقطاعات. من المنتجات الغذائية إلى المستحضرات التجميلية، لدينا حلول تغليف مناسبة لكل احتياج.';
?>

<main class="bg-gray-50">

    <!-- 1. HERO SLIDER -->
    <section class="hero-slider">
        <div class="slider-container">
            <div class="slider-wrapper">
                <?php
                $slides = get_post_meta(get_the_ID(), '_home_slider_slides', true);
                if (!is_array($slides) || empty($slides)) {
                    // Default slides if no data
                    $slides = array(
                        array(
                            'image' => get_template_directory_uri() . '/assets/images/home1.jpeg',
                            'title' => 'غطية معدنية بمعايير أوروبية',
                            'subtitle' => 'و Safety Button بجميع المقاسات والألوان'
                        ),
                        array(
                            'image' => get_template_directory_uri() . '/assets/images/ho1.jpeg',
                            'title' => '',
                            'subtitle' => ''
                        )
                    );
                }
                
                foreach ($slides as $index => $slide):
                    $image_url = '';
                    if (!empty($slide['image'])) {
                        if (is_numeric($slide['image'])) {
                            $image_url = wp_get_attachment_image_url($slide['image'], 'full');
                        } else {
                            $image_url = $slide['image'];
                        }
                    }
                    if (empty($image_url)) {
                        continue;
                    }
                ?>
                <div class="slide <?php echo $index === 0 ? 'active' : ''; ?>">
                    <div class="slide-image" style="background-image: url('<?php echo esc_url($image_url); ?>');" role="img" aria-label="<?php echo esc_attr($slide['title'] ?? ''); ?>"></div>
                    <div class="slide-content">
                        <?php if (!empty($slide['title']) || !empty($slide['subtitle'])): ?>
                        <div class="slide-text-overlay">
                            <?php if (!empty($slide['title'])): ?>
                                <h2 class="slide-main-text"><?php echo esc_html($slide['title']); ?></h2>
                            <?php endif; ?>
                            <?php if (!empty($slide['subtitle'])): ?>
                                <p class="slide-sub-text"><?php echo esc_html($slide['subtitle']); ?></p>
                            <?php endif; ?>
                    </div>
                        <?php endif; ?>
                        
                        <!-- Fixed Buttons (Inside slide-content, always visible) -->
                        <div class="slide-buttons-group-fixed">
                            <a href="<?php echo esc_url(ep_get_catalog_url()); ?>" class="slide-btn slide-btn-catalog">
                                <i class="fas fa-download"></i>
                                <span>الكتالوج</span>
                            </a>
                            <a href="<?php echo esc_url(function_exists('ep_get_jars_url') ? ep_get_jars_url() : home_url('/jars')); ?>" class="slide-btn slide-btn-products">
                                <i class="fas fa-arrow-left"></i>
                                <span>المنتجات</span>
                            </a>
                </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Navigation Arrows -->
            <button class="slider-nav prev" aria-label="السابق">
                <i class="fas fa-chevron-right"></i>
            </button>
            <button class="slider-nav next" aria-label="التالي">
                <i class="fas fa-chevron-left"></i>
            </button>

            <!-- Slider Dots -->
            <div class="slider-dots">
                <?php foreach ($slides as $index => $slide): 
                    if (empty($slide['image'])) continue;
                ?>
                <span class="dot <?php echo $index === 0 ? 'active' : ''; ?>" aria-label="الشريحة <?php echo $index + 1; ?>" data-slide="<?php echo $index; ?>"></span>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- 2. SERVICES - منتجاتنا -->
    <section id="services" class="products-showcase-section">
        <!-- Top Bar -->
        <div class="products-top-bar">
            <span>منتجاتنا</span>
                </div>

        <!-- Main Title -->
        <div class="products-main-title">
            <h2><?php echo esc_html($products_title); ?></h2>
                    </div>

        <!-- Products Cards -->
        <div class="products-cards-container">
            <div class="products-grid">
                <?php
                $products_data = get_post_meta(get_the_ID(), '_home_products_data', true);
                
                // Default values if no data exists
                if (!is_array($products_data)) {
                    $products_data = array(
                        'glass_jars' => array(
                            'image' => get_template_directory_uri() . '/assets/images/honey/1.png',
                            'badge' => '+50 منتج',
                            'title' => 'البرطمانات الزجاجية',
                            'description' => 'للعسل، المربي، الكوزماتيكس',
                            'link' => ''
                        ),
                        'metal_lids' => array(
                            'image' => get_template_directory_uri() . '/assets/images/Buttoned cover/1.jpg',
                            'badge' => 'RTS & Safety',
                            'title' => 'الأغطية المعدنية',
                            'description' => 'جميع المقاسات والألوان',
                            'link' => ''
                        )
                    );
                }
                
                // Glass Jars Product
                $glass_jars = $products_data['glass_jars'] ?? array();
                $glass_jars_image = '';
                if (!empty($glass_jars['image'])) {
                    $glass_jars_image = is_numeric($glass_jars['image']) 
                        ? wp_get_attachment_image_url($glass_jars['image'], 'full')
                        : $glass_jars['image'];
                }
                if (empty($glass_jars_image)) {
                    $glass_jars_image = get_template_directory_uri() . '/assets/images/honey/1.png';
                }
                // Get Jars page URL
                $glass_jars_link = '';
                if (!empty($glass_jars['link'])) {
                    $glass_jars_link = esc_url($glass_jars['link']);
                } else {
                    $glass_jars_link = esc_url(ep_get_jars_url());
                }
                
                // Metal Lids Product
                $metal_lids = $products_data['metal_lids'] ?? array();
                $metal_lids_image = '';
                if (!empty($metal_lids['image'])) {
                    $metal_lids_image = is_numeric($metal_lids['image']) 
                        ? wp_get_attachment_image_url($metal_lids['image'], 'full')
                        : $metal_lids['image'];
                }
                if (empty($metal_lids_image)) {
                    $metal_lids_image = get_template_directory_uri() . '/assets/images/Buttoned cover/1.jpg';
                }
                
                // Get Covers Selection page URL
                $metal_lids_link = '';
                if (!empty($metal_lids['link'])) {
                    $metal_lids_link = esc_url($metal_lids['link']);
                } else {
                    $metal_lids_link = esc_url(ep_find_page_url_by_template('page-covers-selection.php') ?: home_url('/covers-selection'));
                }
                ?>
                
                <!-- أغطية معدنية -->
                <a href="<?php echo esc_url($metal_lids_link); ?>" class="product-card metal-lids-card">
                    <div class="product-card-image">
                        <img src="<?php echo esc_url($metal_lids_image); ?>"
                            alt="<?php echo esc_attr($metal_lids['title']); ?>">
                        <?php if (!empty($metal_lids['badge'])): ?>
                        <span class="product-badge"><?php echo esc_html($metal_lids['badge']); ?></span>
                        <?php endif; ?>
                        <div class="product-card-content-overlay">
                            <h3 class="product-card-title"><?php echo esc_html($metal_lids['title']); ?></h3>
                            <p class="product-card-description"><?php echo esc_html($metal_lids['description']); ?></p>
                            <div class="product-card-btn">
                                <span>عرض المنتجات</span>
                                <i class="fas fa-arrow-left"></i>
                            </div>
                        </div>
                    </div>
                </a>

                <!-- برطمانات زجاجية -->
                <a href="<?php echo esc_url($glass_jars_link); ?>" class="product-card glass-jars-card">
                    <div class="product-card-image">
                        <img src="<?php echo esc_url($glass_jars_image); ?>"
                            alt="<?php echo esc_attr($glass_jars['title']); ?>">
                        <?php if (!empty($glass_jars['badge'])): ?>
                        <span class="product-badge"><?php echo esc_html($glass_jars['badge']); ?></span>
                        <?php endif; ?>
                        <div class="product-card-content-overlay">
                            <h3 class="product-card-title"><?php echo esc_html($glass_jars['title']); ?></h3>
                            <p class="product-card-description"><?php echo esc_html($glass_jars['description']); ?></p>
                            <div class="product-card-btn">
                                <span>عرض المنتجات</span>
                                <i class="fas fa-arrow-left"></i>
                            </div>
                        </div>
                    </div>
                </a>
                    </div>
                </div>

        <!-- Video Section -->
        <?php
        $home_video_path = get_post_meta(get_the_ID(), '_home_video_path', true);
        if (!empty($home_video_path)):
            $video_url = get_template_directory_uri() . '/assets/' . basename($home_video_path);
            $video_ext = strtolower(pathinfo($home_video_path, PATHINFO_EXTENSION));
        ?>
        <section class="home-video-section">
            <div class="video-container">
                <div class="video-wrapper">
                    <video controls playsinline autoplay muted loop>
                        <?php if ($video_ext === 'mp4' || $video_ext === 'm4v'): ?>
                            <source src="<?php echo esc_url($video_url); ?>" type="video/mp4">
                        <?php elseif ($video_ext === 'webm'): ?>
                            <source src="<?php echo esc_url($video_url); ?>" type="video/webm">
                        <?php elseif ($video_ext === 'ogg' || $video_ext === 'ogv'): ?>
                            <source src="<?php echo esc_url($video_url); ?>" type="video/ogg">
                        <?php else: ?>
                            <source src="<?php echo esc_url($video_url); ?>" type="video/mp4">
                        <?php endif; ?>
                        المتصفح لا يدعم تشغيل الفيديو.
                    </video>
                </div>
            </div>
        </section>
        <?php endif; ?>
    </section>

    <!-- 3. ABOUT - من نحن -->
    <section id="about" class="about-section-new">
        <div class="about-container">
            <!-- Content Section -->
            <div class="about-content">
                <div class="about-subtitle"><?php echo esc_html($about_subtitle); ?></div>
                <h2 class="about-title"><?php echo esc_html($about_title); ?></h2>
                <p class="about-description">
                    <?php echo esc_html($about_description); ?>
                </p>

                <div class="about-features">
                    <?php foreach ($about_features as $index => $feature): ?>
                        <?php 
                        $is_checked = ($index >= 2); // First 2 without check, rest with check
                        ?>
                        <div class="feature-item <?php echo $is_checked ? 'feature-item-checked' : ''; ?>">
                            <?php if ($is_checked): ?>
                                <i class="fas fa-check feature-check-icon"></i>
                            <?php endif; ?>
                            <span class="feature-text"><?php echo esc_html($feature); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="about-buttons">
                    <?php
                    $contact_url = function_exists('ep_find_page_url_by_template') ? ep_find_page_url_by_template('page-contact-us.php') : home_url('/contact-us');
                    ?>
                    <a href="<?php echo esc_url($contact_url); ?>" class="about-btn about-btn-outline">
                        تواصل معنا
                    </a>
                    <a href="<?php echo esc_url(home_url('/about')); ?>" class="about-btn about-btn-primary">
                        <span>المزيد عنا</span>
                        <i class="fas fa-arrow-left"></i>
                    </a>
        </div>
            </div>

            <!-- Statistics Grid -->
            <div class="about-stats">
                <div class="stats-grid">
                    <!-- Card 1: خط إنتاج -->
                    <div class="stat-card">
                        <div class="stat-icon stat-icon-green">
                            <i class="fas fa-box"></i>
                        </div>
                        <div class="stat-number">+4000</div>
                        <div class="stat-label">خط إنتاج</div>
                    </div>

                    <!-- Card 2: سنة خبرة -->
                    <div class="stat-card">
                        <div class="stat-icon stat-icon-blue">
                            <i class="fas fa-industry"></i>
                        </div>
                        <div class="stat-number">+15</div>
                        <div class="stat-label">سنة خبرة</div>
                    </div>

                    <!-- Card 3: ISO -->
                    <div class="stat-card">
                        <div class="stat-icon stat-icon-orange">
                            <i class="fas fa-award"></i>
                        </div>
                        <div class="stat-number">ISO</div>
                        <div class="stat-label">شهادة جودة</div>
                    </div>

                    <!-- Card 4: عميل نشط -->
                    <div class="stat-card">
                        <div class="stat-icon stat-icon-purple">
                            <i class="fas fa-users"></i>
                </div>
                        <div class="stat-number">+100</div>
                        <div class="stat-label">عميل نشط</div>
                </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 5. INDUSTRIES - هل ينفعني؟ -->
    <section id="industries" class="home-section industries-section">
        <div class="section-container">
            <div class="section-header">
                <h2 class="section-title"><?php echo esc_html($industries_title); ?></h2>
                <p class="section-subtitle">
                    <?php echo esc_html($industries_subtitle); ?>
                </p>
            </div>

            <div class="industries-grid">
                <article class="industry-card">
                    <div class="industry-image-wrapper">
                        <img src="<?php echo esc_url(get_template_directory_uri() . '/assets/images/honey/1.png'); ?>"
                            alt="برطمانات عسل" class="industry-image">
                    </div>
                    <h3 class="industry-title">عسل ومواد غذائية طبيعية</h3>
                    <p class="industry-description">
                        برطمانات عسل بغطاء محكم تحفظ الجودة والنضارة.
                    </p>
                </article>

                <article class="industry-card">
                    <div class="industry-image-wrapper">
                        <img src="<?php echo esc_url(get_template_directory_uri() . '/assets/images/Juices/250ml.png'); ?>"
                            alt="برطمانات عصائر" class="industry-image">
                    </div>
                    <h3 class="industry-title">عصائر ومشروبات</h3>
                    <p class="industry-description">
                        عبوات زجاجية للعصائر والمشروبات بأحجام تناسب خطوط الإنتاج.
                    </p>
                </article>

                <article class="industry-card">
                    <div class="industry-image-wrapper">
                        <img src="<?php echo esc_url(get_template_directory_uri() . '/assets/images/pickle/1.png'); ?>"
                            alt="برطمانات مخللات" class="industry-image">
                    </div>
                    <h3 class="industry-title">مخللات وخضروات محفوظة</h3>
                    <p class="industry-description">
                        أحجام متنوعة للمخللات والخضروات مع إغلاق محكم.
                    </p>
                </article>

                <article class="industry-card">
                    <div class="industry-image-wrapper">
                        <img src="<?php echo esc_url(get_template_directory_uri() . '/assets/images/Cosmetics/1.png'); ?>"
                            alt="عبوات تجميل" class="industry-image">
                    </div>
                    <h3 class="industry-title">مستحضرات تجميل وعناية شخصية</h3>
                    <p class="industry-description">
                        عبوات أنيقة للكريمات والزيوت ومنتجات العناية.
                    </p>
                </article>
            </div>
        </div>
    </section>

    <!-- 7. CONTACT - موقعنا -->
    <section id="contact" class="location-section">
        <div class="location-container">
            <div class="location-header">
                <h2 class="location-title-small">موقعنا</h2>
                <h3 class="location-title-large">زورونا في مصنعنا</h3>
            </div>

            <div class="location-content">
                    <?php
                $ep_wa_number = ep_contact_whatsapp_number();
                $ep_tel_number = ep_contact_phone_tel();
                    $ep_wa_link_simple = 'https://wa.me/' . $ep_wa_number;
                $ep_map_coords = '30.2525278,31.2127222';
                        $ep_map_link  = 'https://www.google.com/maps/search/?api=1&query=' . $ep_map_coords;
                $ep_map_embed = 'https://www.google.com/maps?q=' . $ep_map_coords . '&output=embed';
                $ep_facebook_url = 'https://www.facebook.com/easypack';
                ?>

                <!-- Left Column - Contact Info -->
                <div class="location-info">
                    <!-- Address Card -->
                    <div class="info-card">
                        <div class="info-card-header">
                            <div class="info-card-icon address-icon">
                                <i class="fas fa-map-marker-alt"></i>
                            </div>
                            <h4 class="info-card-title">العنوان</h4>
                </div>
                        <div class="info-card-address-wrapper">
                            <p class="info-card-text info-card-address-primary"><?php echo esc_html(ep_get_company_address()); ?></p>
                    </div>
            </div>

                    <!-- Phone Card -->
                    <div class="info-card">
                        <div class="info-card-header">
                            <div class="info-card-icon phone-icon">
                                <i class="fas fa-phone"></i>
                            </div>
                            <h4 class="info-card-title">الهاتف</h4>
                    </div>
                        <p class="info-card-text">
                            <a href="tel:<?php echo esc_attr($ep_tel_number); ?>" class="info-card-link">
                                <?php echo esc_html($ep_tel_number); ?>
                            </a>
                        </p>
                    </div>

                    <!-- Facebook Button -->
                    <a href="<?php echo esc_url($ep_facebook_url); ?>" target="_blank" rel="noopener" class="contact-btn facebook-btn">
                        <div class="contact-btn-content">
                            <div class="contact-btn-icon">
                                <i class="fab fa-facebook-f"></i>
                            </div>
                            <div class="contact-btn-text">
                                <span class="contact-btn-main">صفحتنا على فيسبوك</span>
                                <span class="contact-btn-sub">تابعنا</span>
                            </div>
                        </div>
                    </a>


                    <!-- Phone Button -->
                    <a href="tel:<?php echo esc_attr($ep_tel_number); ?>" class="contact-btn phone-btn">
                        <div class="contact-btn-content">
                            <div class="contact-btn-icon">
                                <i class="fas fa-phone"></i>
                            </div>
                            <div class="contact-btn-text">
                                <span class="contact-btn-main">اتصل بنا</span>
                                <span class="contact-btn-sub"><?php echo esc_html($ep_tel_number); ?></span>
                            </div>
                        </div>
                    </a>
                    </div>

                <!-- Right Column - Map -->
                <div class="location-map">
                    <iframe
                        title="خريطة الموقع"
                        src="<?php echo esc_url($ep_map_embed); ?>"
                        class="location-map-iframe"
                        style="border:0;"
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade"
                        allowfullscreen>
                    </iframe>
                </div>
            </div>
        </div>
    </section>

</main>

<script>
// Auto-play video on page load
document.addEventListener('DOMContentLoaded', function() {
    const video = document.querySelector('.home-video-section video');
    if (video) {
        // Try to play automatically
        const playPromise = video.play();
        
        if (playPromise !== undefined) {
            playPromise.then(() => {
                // Video is playing
                console.log('Video is playing');
            }).catch(error => {
                // Auto-play was prevented, try again when user interacts
                console.log('Auto-play prevented, will play on interaction');
                document.addEventListener('click', function playOnClick() {
                    video.play().catch(() => {});
                    document.removeEventListener('click', playOnClick);
                }, { once: true });
            });
        }
        
        // Allow user to unmute by clicking
        video.addEventListener('click', function() {
            if (video.muted) {
                video.muted = false;
            }
        });
    }
});
</script>

<?php get_footer(); ?>