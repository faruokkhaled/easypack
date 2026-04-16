<?php
/**
 * Template Name: Covers Selection - اختر نوع الغطاء
 *
 * صفحة اختيار نوع الغطاء (Safety Button أو RTS)
 */

get_header();

// Get jars page URL
$jars_page_url = function_exists('ep_get_jars_url') ? ep_get_jars_url() : home_url('/jars');

// Get catalog URL
$catalog_url = function_exists('ep_get_catalog_url') ? ep_get_catalog_url() : home_url('/images-catalog');

// Get cover pages URLs
$safety_url = function_exists('ep_find_page_url_by_template')
    ? ep_find_page_url_by_template('page-buttoned-cover.php')
    : home_url('/buttoned-cover');

$rts_url = function_exists('ep_find_page_url_by_template')
    ? ep_find_page_url_by_template('page-without-rts-button.php')
    : home_url('/without-rts-button');

// Get images from page media Meta Box
$page_id = get_the_ID();
$rts_image_url = '';
$safety_image_url = '';

if ($page_id && function_exists('ep_get_page_media')) {
    $page_media = ep_get_page_media($page_id);
    if (!empty($page_media) && is_array($page_media)) {
        $image_count = 0;
        foreach ($page_media as $media) {
            if (isset($media['type']) && $media['type'] === 'image') {
                if (function_exists('ep_get_page_media_url')) {
                    $url = ep_get_page_media_url($media);
                    if ($url) {
                        // First image = RTS, Second image = Safety
                        if ($image_count === 0) {
                            $rts_image_url = $url;
                        } elseif ($image_count === 1) {
                            $safety_image_url = $url;
                        }
                        $image_count++;
                    }
                }
            }
        }
    }
}

// Fallback: if no images from Meta Box, use folder
if (empty($rts_image_url)) {
    $rts_image_url = ep_get_first_image_from_folder('Without RTS button');
}
if (empty($safety_image_url)) {
    $safety_image_url = ep_get_first_image_from_folder('Buttoned cover');
}
?>

<main class="product-gallery-page" dir="rtl">
    <!-- Hero Section -->
    <section class="pg-hero-section ep-animate-on-scroll">
        <div class="pg-hero-container">
            <div class="pg-hero-content">
                <div class="pg-hero-badge">منتجاتنا</div>
                <h1 class="pg-hero-title">الأغطية المعدنية</h1>
                <p class="pg-hero-description">أغطية معدنية عالية الجودة بمعايير أوروبية - RTS و Safety Button</p>
                <div class="pg-hero-buttons">
                    <a href="<?php echo esc_url($catalog_url); ?>" class="pg-hero-btn pg-hero-btn-primary">
                        <i class="fas fa-download"></i>
                        <span>تحميل الكتالوج</span>
                    </a>
                    <a href="<?php echo esc_url($jars_page_url); ?>" class="pg-hero-btn pg-hero-btn-secondary">
                        <i class="fas fa-box"></i>
                        <span>عرض البرطمانات</span>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Selection Cards Section -->
    <section class="covers-selection-section ep-animate-on-scroll">
        <div class="covers-selection-container">
            <div class="covers-selection-header">
                <h2 class="covers-selection-title">اختر نوع الغطاء</h2>
                <p class="covers-selection-subtitle">اختر النوع المناسب لمنتجك</p>
            </div>
            
            <div class="covers-selection-grid">
                <!-- RTS Cover Card -->
                <a href="<?php echo esc_url($rts_url); ?>" class="covers-card covers-card-rts ep-animate-on-scroll">
                    <div class="covers-card-image-wrapper">
                        <img src="<?php echo esc_url($rts_image_url); ?>" alt="أغطية RTS" class="covers-card-image" loading="lazy">
                        <div class="covers-card-overlay"></div>
                        <div class="covers-card-icon-wrapper">
                            <div class="covers-card-icon covers-card-icon-rts">
                                <i class="far fa-clock"></i>
                            </div>
                        </div>
                    </div>
                    <div class="covers-card-content">
                        <h3 class="covers-card-title">أغطية RTS</h3>
                        <p class="covers-card-description">أغطية بدون زر أمان - سهلة الفتح</p>
                        <div class="covers-card-arrow">
                            <i class="fas fa-arrow-left"></i>
                        </div>
                    </div>
                </a>

                <!-- Safety Button Cover Card -->
                <a href="<?php echo esc_url($safety_url); ?>" class="covers-card covers-card-safety ep-animate-on-scroll">
                    <div class="covers-card-image-wrapper">
                        <img src="<?php echo esc_url($safety_image_url); ?>" alt="أغطية Safety Button" class="covers-card-image" loading="lazy">
                        <div class="covers-card-overlay"></div>
                        <div class="covers-card-icon-wrapper">
                            <div class="covers-card-icon covers-card-icon-safety">
                                <i class="fas fa-shield-alt"></i>
                            </div>
                        </div>
                    </div>
                    <div class="covers-card-content">
                        <h3 class="covers-card-title">Safety Button</h3>
                        <p class="covers-card-description">أغطية بزر الأمان - للمنتجات الحساسة</p>
                        <div class="covers-card-arrow">
                            <i class="fas fa-arrow-left"></i>
                        </div>
                    </div>
                </a>
            </div>
        </div>
    </section>

    <!-- Floating Buttons -->
    <div class="floating-buttons-container">
        <a href="<?php echo esc_url(function_exists('ep_get_checkout_url') ? ep_get_checkout_url() : home_url('/checkout')); ?>" class="floating-button floating-button-cart" title="السلة">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="8" cy="21" r="1"></circle>
                <circle cx="19" cy="21" r="1"></circle>
                <path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"></path>
            </svg>
        </a>
        <a href="<?php echo esc_url('https://wa.me/' . ep_contact_whatsapp_number() . '?text=' . urlencode('مرحباً، أريد الاستفسار عن منتجاتكم')); ?>" target="_blank" rel="noopener noreferrer" class="floating-button floating-button-whatsapp" title="تواصل معنا عبر واتساب">
            <?php echo ep_get_social_icon_svg('whatsapp'); ?>
        </a>
    </div>
</main>

<?php get_footer(); ?>
