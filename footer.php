<!-- تواصل سريع (يظهر فقط في صفحات المنتجات) -->
<?php if (function_exists('ep_render_products_quick_contact')): ?>
    <?php ep_render_products_quick_contact(); ?>
<?php endif; ?>

<footer class="site-footer">
    <div class="footer-main">
        <div class="footer-container">
            <div class="footer-grid">
                <!-- معلومات الشركة -->
                <div class="footer-col footer-about">
                    <h3 class="footer-title">Easy Pack</h3>
                    <p class="footer-description">
                        شريكك الموثوق في حلول التغليف الزجاجي للمصانع والشركات. نقدم برطمانات زجاجية عالية الجودة وأغطية محكمة لتلبية جميع احتياجاتك.
                    </p>
                    <div class="footer-social">
                        <?php
                        $social_urls = function_exists('ep_get_social_media_urls') ? ep_get_social_media_urls() : array(
                            'facebook' => 'https://www.facebook.com/easypack10',
                            'twitter' => 'https://twitter.com',
                            'whatsapp' => function_exists('ep_get_whatsapp_url') ? ep_get_whatsapp_url() : 'https://wa.me/' . ep_contact_whatsapp_number()
                        );
                        ?>
                        <a href="<?php echo esc_url($social_urls['facebook']); ?>" target="_blank" rel="noopener" class="social-icon" aria-label="فيسبوك">
                            <?php echo ep_get_social_icon_svg('facebook'); ?>
                        </a>
                        <a href="<?php echo esc_url($social_urls['twitter']); ?>" target="_blank" rel="noopener" class="social-icon" aria-label="تويتر">
                            <i class="fab fa-twitter"></i>
                        </a>
                        <a href="<?php echo esc_url($social_urls['whatsapp']); ?>" target="_blank" rel="noopener" class="social-icon" aria-label="واتساب">
                            <?php echo ep_get_social_icon_svg('whatsapp'); ?>
                        </a>
                    </div>
                </div>

                <!-- روابط سريعة -->
                <div class="footer-col footer-links">
                    <h3 class="footer-title">روابط سريعة</h3>
                    <ul class="footer-menu">
                        <?php
                        $about_url = function_exists('ep_find_page_url_by_template') ? ep_find_page_url_by_template('page-about.php') : home_url('/#about');
                        $contact_url = function_exists('ep_find_page_url_by_template') ? ep_find_page_url_by_template('page-contact-us.php') : home_url('/#contact');
                        ?>
                        <li><a href="<?php echo esc_url(home_url('/')); ?>">الرئيسية</a></li>
                        <li><a href="<?php echo esc_url($about_url); ?>">من نحن</a></li>
                        <li><a href="<?php echo esc_url(home_url('/#services')); ?>">خدماتنا</a></li>
                        <li><a href="<?php echo esc_url(ep_get_catalog_url()); ?>">المنتجات</a></li>
                        <li><a href="<?php echo esc_url($contact_url); ?>">اتصل بنا</a></li>
                    </ul>
                </div>

                <!-- معلومات التواصل -->
                <div class="footer-col footer-contact">
                    <h3 class="footer-title">تواصل معنا</h3>
                    <ul class="footer-contact-list">
                        <?php
                        $company_address = function_exists('ep_get_company_address') ? ep_get_company_address() : 'العاشر من رمضان - المنطقة الصناعية - مصر';
                        $phone_numbers = array(
                            '01101115282',
                            '01101115283',
                            '01101115284',
                            '01101115287'
                        );
                        $whatsapp_url = function_exists('ep_get_whatsapp_url') ? ep_get_whatsapp_url('مرحباً، أريد الاستفسار عن منتجاتكم') : 'https://wa.me/' . ep_contact_whatsapp_number();
                        $email = function_exists('ep_quote_recipient_email') ? ep_quote_recipient_email() : 'info@easypack-eg.com';
                        ?>
                        <li>
                            <i class="fas fa-map-marker-alt"></i>
                            <div class="footer-address-wrapper">
                                <span class="footer-address-primary"><?php echo esc_html($company_address); ?></span>
                                <span class="footer-address-secondary">طريق شبرمنت الرئيسي - أمام مستشفي شبرامنت - الهرم - الجيزة</span>
                            </div>
                        </li>
                        <?php foreach ($phone_numbers as $phone): ?>
                        <li>
                            <i class="fas fa-phone"></i>
                            <a href="tel:<?php echo esc_attr($phone); ?>"><?php echo esc_html($phone); ?></a>
                        </li>
                        <?php endforeach; ?>
                        <li>
                            <i class="fab fa-whatsapp"></i>
                            <a href="<?php echo esc_url($whatsapp_url); ?>" target="_blank" rel="noopener">تواصل عبر واتساب</a>
                        </li>
                        <li>
                            <i class="fas fa-envelope"></i>
                            <a href="mailto:<?php echo esc_attr($email); ?>"><?php echo esc_html($email); ?></a>
                        </li>
                    </ul>
                </div>

                <!-- ساعات العمل -->
                <div class="footer-col footer-hours">
                    <h3 class="footer-title">ساعات العمل</h3>
                    <ul class="footer-hours-list">
                        <li>
                            <span class="day">السبت - الخميس</span>
                            <span class="time">9:00 ص - 6:00 م</span>
                        </li>
                        <li>
                            <span class="day">الجمعة</span>
                            <span class="time">مغلق</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- حقوق النشر -->
    <div class="footer-bottom">
        <div class="footer-container">
            <div class="footer-copyright">
                <p>&copy; <?php echo date('Y'); ?> Easy Pack. جميع الحقوق محفوظة.</p>
                <p class="footer-designed">صمم بـ ❤️ للتميز</p>
            </div>
        </div>
    </div>
</footer>

    <!-- Floating Cart Button -->
    <button class="floating-cart-button" id="floatingCartBtn" aria-label="عرض السلة" onclick="window.location.href='<?php echo esc_url(ep_get_checkout_url()); ?>'">
        <i class="fas fa-shopping-cart"></i>
        <span class="floating-cart-badge" id="floatingCartBadge"></span>
    </button>
    
    <script>
    (function() {
        var badge = document.getElementById('floatingCartBadge');

        function updateFloatingCartBadge() {
            if (!badge || typeof EasyPack === 'undefined' || !EasyPack.Cart) return;
            var total = EasyPack.Cart.getTotalItems('all');
            if (total > 0) {
                badge.textContent = total > 99 ? '99+' : total;
                badge.style.display = 'flex';
            } else {
                badge.textContent = '';
                badge.style.display = 'none';
            }
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', updateFloatingCartBadge);
        } else {
            updateFloatingCartBadge();
        }

        window.addEventListener('storage', function(e) {
            if (e.key && e.key.includes('_cart')) updateFloatingCartBadge();
        });
        window.addEventListener('cartUpdated', updateFloatingCartBadge);
    })();
    </script>

<?php wp_footer(); ?>

<!-- ============================================
     Floating Social Icons - تظهر في كل الصفحات
     ============================================ -->
<?php if (function_exists('ep_render_floating_social_icons')): ?>
    <?php ep_render_floating_social_icons(); ?>
<?php endif; ?>

</body>

</html>