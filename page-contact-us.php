<?php
/* Template Name: Contact Us */
get_header();

$ep_wa_number = ep_contact_whatsapp_number();
$ep_tel_number = ep_contact_phone_tel();
$ep_wa_link_simple = 'https://wa.me/' . $ep_wa_number;
$ep_wa_link_message = 'https://wa.me/' . $ep_wa_number . '?text=' . rawurlencode('مرحباً، أريد الاستفسار عن منتجاتكم');
$ep_email = ep_quote_recipient_email();
$ep_map_coords = '30.2525278,31.2127222';
$ep_map_embed = 'https://www.google.com/maps?q=' . $ep_map_coords . '&output=embed';
$ep_facebook_url = 'https://www.facebook.com/easypack10';

// Get content data from Meta Box
$page_id = get_the_ID();
$contact_content = get_post_meta($page_id, '_ep_contact_content', true);
if (!is_array($contact_content)) {
    $contact_content = array();
}

// Hero description
$contact_hero_description = isset($contact_content['hero_description']) && !empty($contact_content['hero_description'])
    ? $contact_content['hero_description']
    : 'نحن هنا للإجابة على جميع استفساراتكم ومساعدتكم في اختيار المنتجات المناسبة';

// Form title and subtitle
$contact_form_title = isset($contact_content['form_title']) && !empty($contact_content['form_title'])
    ? $contact_content['form_title']
    : 'أرسل لنا رسالة';
$contact_form_subtitle = isset($contact_content['form_subtitle']) && !empty($contact_content['form_subtitle'])
    ? $contact_content['form_subtitle']
    : 'سنرد عليك خلال 24 ساعة';
?>

<main class="min-h-screen bg-slate-50" style="direction: rtl;">
    <!-- Hero Section -->
    <div class="contact-hero-section">
        <div class="contact-hero-overlay"></div>
        <div class="container relative z-10 text-center">
            <h1 class="contact-hero-title">تواصل معنا</h1>
            <p class="contact-hero-description">
                <?php echo esc_html($contact_hero_description); ?>
            </p>
        </div>
    </div>

    <!-- Quick Contact Cards -->
    <div class="container contact-quick-cards">
        <div class="contact-quick-grid">
            <a href="tel:<?php echo esc_attr($ep_tel_number); ?>" class="contact-quick-card contact-quick-card-hover">
                <div class="contact-quick-icon contact-quick-icon-blue">
                    <i class="fas fa-phone"></i>
                </div>
                <div class="contact-quick-content">
                    <div class="contact-quick-label">اتصل بنا</div>
                    <div class="contact-quick-value"><?php echo esc_html($ep_tel_number); ?></div>
                </div>
            </a>
            <a href="<?php echo esc_url($ep_wa_link_message); ?>" target="_blank" rel="noopener noreferrer" class="contact-quick-card contact-quick-card-hover">
                <div class="contact-quick-icon contact-quick-icon-green">
                    <i class="fab fa-whatsapp"></i>
                </div>
                <div class="contact-quick-content">
                    <div class="contact-quick-label">واتساب</div>
                    <div class="contact-quick-value">تواصل فوري</div>
                </div>
            </a>
            <a href="mailto:<?php echo esc_attr($ep_email); ?>" class="contact-quick-card contact-quick-card-hover">
                <div class="contact-quick-icon contact-quick-icon-red">
                    <i class="fas fa-envelope"></i>
                </div>
                <div class="contact-quick-content">
                    <div class="contact-quick-label">البريد الإلكتروني</div>
                    <div class="contact-quick-value"><?php echo esc_html($ep_email); ?></div>
                </div>
            </a>
        </div>
    </div>

    <!-- Main Content Section -->
    <section class="contact-section">
        <div class="container">
            <div class="contact-main-grid">
                <!-- Left: Contact Form -->
                <div>
                    <div class="contact-card">
                        <h2 class="contact-card-title"><?php echo esc_html($contact_form_title); ?></h2>
                        <p class="contact-card-subtitle"><?php echo esc_html($contact_form_subtitle); ?></p>
                        <form class="contact-form" id="contactForm" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                            <?php wp_nonce_field('contact_form_nonce', 'contact_nonce'); ?>
                            <input type="hidden" name="action" value="contact_form_submit">
                            <div class="contact-form-row">
                                <div class="contact-form-group">
                                    <label class="contact-form-label">الاسم *</label>
                                    <input type="text" name="name" class="contact-form-input" placeholder="اسمك الكريم" required>
                                </div>
                                <div class="contact-form-group">
                                    <label class="contact-form-label">رقم الهاتف *</label>
                                    <input type="tel" name="phone" class="contact-form-input" placeholder="01xxxxxxxxx" required>
                                </div>
                            </div>
                            <div class="contact-form-row">
                                <div class="contact-form-group">
                                    <label class="contact-form-label">البريد الإلكتروني</label>
                                    <input type="email" name="email" class="contact-form-input" placeholder="email@example.com">
                                </div>
                                <div class="contact-form-group">
                                    <label class="contact-form-label">اسم الشركة</label>
                                    <input type="text" name="company" class="contact-form-input" placeholder="اسم شركتك (اختياري)">
                                </div>
                            </div>
                            <div class="contact-form-group">
                                <label class="contact-form-label">الموضوع *</label>
                                <select name="subject" class="contact-form-select" required>
                                    <option value="">اختر الموضوع</option>
                                    <option value="استفسار عن المنتجات">استفسار عن المنتجات</option>
                                    <option value="طلب عرض سعر">طلب عرض سعر</option>
                                    <option value="طلب كتالوج">طلب كتالوج</option>
                                    <option value="شكوى أو اقتراح">شكوى أو اقتراح</option>
                                    <option value="أخرى">أخرى</option>
                                </select>
                            </div>
                            <div class="contact-form-group">
                                <label class="contact-form-label">الرسالة *</label>
                                <textarea name="message" rows="4" class="contact-form-textarea" placeholder="اكتب رسالتك هنا..." required></textarea>
                            </div>
                            <button type="submit" class="contact-form-submit">
                                <i class="fas fa-paper-plane"></i>
                                إرسال الرسالة
                            </button>
                        </form>
                    </div>
                    <!-- WhatsApp Card -->
                    <div class="contact-whatsapp-card">
                        <div class="contact-whatsapp-content">
                            <div class="contact-whatsapp-icon">
                                <i class="fab fa-whatsapp"></i>
                            </div>
                            <div class="contact-whatsapp-text">
                                <h3 class="contact-whatsapp-title">تفضل التواصل السريع؟</h3>
                                <p class="contact-whatsapp-subtitle">راسلنا على واتساب للرد الفوري</p>
                            </div>
                        </div>
                        <a href="<?php echo esc_url($ep_wa_link_message); ?>" target="_blank" rel="noopener noreferrer" class="contact-whatsapp-btn">
                            واتساب
                        </a>
                    </div>
                </div>

                <!-- Right: Contact Info -->
                <div class="contact-info-sidebar">
                    <!-- Address & Hours -->
                    <div class="contact-info-grid">
                        <div class="contact-info-card">
                            <div class="contact-info-icon contact-info-icon-blue">
                                <i class="fas fa-map-marker-alt"></i>
                            </div>
                            <h3 class="contact-info-title">العنوان</h3>
                            <p class="contact-info-text">
                                سنديون - قليوب<br>
                                طريق مصر اسكندريه الزراعي<br>
                                مصر
                            </p>
                        </div>
                        <div class="contact-info-card">
                            <div class="contact-info-icon contact-info-icon-green">
                                <i class="fas fa-clock"></i>
                            </div>
                            <h3 class="contact-info-title">ساعات العمل</h3>
                            <p class="contact-info-text">
                                السبت - الخميس<br>
                                9:00 ص - 6:00 م<br>
                                <span class="contact-info-red">الجمعة: عطلة</span>
                            </p>
                        </div>
                    </div>

                    <!-- Phone Numbers -->
                    <div class="contact-card">
                        <h3 class="contact-phone-header">
                            <i class="fas fa-phone contact-phone-icon"></i>
                            أرقام الهاتف
                        </h3>
                        <div class="contact-phone-grid">
                            <a href="tel:<?php echo esc_attr($ep_tel_number); ?>" class="contact-phone-link">
                                <i class="fas fa-phone"></i>
                                <?php echo esc_html($ep_tel_number); ?>
                            </a>
                        </div>
                    </div>

                    <!-- Map -->
                    <div class="contact-card contact-map-card">
                        <div class="contact-map-header">
                            <h3 class="contact-map-title">
                                <i class="fas fa-map-marker-alt contact-map-icon"></i>
                                موقعنا على الخريطة
                            </h3>
                        </div>
                        <div class="contact-map-container">
                            <iframe 
                                src="<?php echo esc_url($ep_map_embed); ?>" 
                                width="100%" 
                                height="350" 
                                style="border:0;" 
                                allowfullscreen="" 
                                loading="lazy" 
                                referrerpolicy="no-referrer-when-downgrade"
                                title="موقع Easy Pack">
                            </iframe>
                        </div>
                    </div>

                    <!-- Social Media -->
                    <div class="contact-card">
                        <h3 class="contact-social-title">تابعنا على</h3>
                        <div class="contact-social-grid">
                            <a href="<?php echo esc_url($ep_facebook_url); ?>" target="_blank" rel="noopener noreferrer" class="contact-social-link contact-social-facebook">
                                <i class="fab fa-facebook-f"></i>
                            </a>
                            <a href="#" class="contact-social-link contact-social-youtube">
                                <i class="fab fa-youtube"></i>
                            </a>
                            <a href="<?php echo esc_url($ep_wa_link_simple); ?>" target="_blank" rel="noopener noreferrer" class="contact-social-link contact-social-whatsapp">
                                <i class="fab fa-whatsapp"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<?php get_footer(); ?>