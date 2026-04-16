<?php
/****************
 * ✅ إعدادات الثيم الأساسية
 ****************/
function easy_pack_setup()
{
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');

    register_nav_menus(array(
        'header-menu' => 'القائمة الرئيسية',
    ));
}
add_action('after_setup_theme', 'easy_pack_setup');

// منع WordPress من إضافة favicon افتراضي
add_filter('get_site_icon_url', function($url) {
    return get_template_directory_uri() . '/assets/images/logo.jpeg';
}, 10, 3);

/**
 * Enqueue Professional Admin Dashboard Styles
 */
function ep_enqueue_admin_dashboard_styles($hook) {
    // Load on all admin pages
    wp_enqueue_style('ep-admin-dashboard', get_template_directory_uri() . '/admin/css/admin-dashboard.css', array(), '1.0.0');
    
    // Enqueue Font Awesome for icons
    wp_enqueue_style('font-awesome-admin', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css', array(), '6.4.0');
}
add_action('admin_enqueue_scripts', 'ep_enqueue_admin_dashboard_styles');

// Include Media Manager
require_once get_template_directory() . '/admin/media-manager.php';
require_once get_template_directory() . '/admin/media-dashboard.php';
require_once get_template_directory() . '/admin/page-media-manager.php';
require_once get_template_directory() . '/admin/page-media-dashboard.php';
require_once get_template_directory() . '/admin/images-manager.php';
require_once get_template_directory() . '/admin/product-filters-manager.php';
require_once get_template_directory() . '/admin/page-content-manager.php';
require_once get_template_directory() . '/admin/page-content-manager-extended.php';
require_once get_template_directory() . '/admin/content-editor-dashboard.php';
require_once get_template_directory() . '/admin/catalog-manager.php';
require_once get_template_directory() . '/admin/orders-manager.php';
require_once get_template_directory() . '/admin/analytics-dashboard.php';
require_once get_template_directory() . '/admin/custom-header-code.php';



/****************
 * ✅ إنشاء صفحة ووردبريس تلقائياً (مع إمكانية تحديد Template)
 ****************/
function create_generic_page($name, $title, $template_file = '')
{
    $page_template = $template_file ? $template_file : "page-{$name}.php";

    $page_data = array(
        'post_title' => $title,
        'post_content' => '',
        'post_status' => 'publish',
        'post_type' => 'page',
        'post_name' => $name
    );

    $existing_page = get_page_by_path($name);

    if (!$existing_page) {
        $page_id = wp_insert_post($page_data);

        if ($page_id && !is_wp_error($page_id)) {
            update_post_meta($page_id, '_wp_page_template', $page_template);
            
            // Ensure the slug is set correctly
            wp_update_post(array(
                'ID' => $page_id,
                'post_name' => $name
            ));
        }
    } else {
        // Ensure the correct template is assigned even if the page already exists
        update_post_meta($existing_page->ID, '_wp_page_template', $page_template);

        // Update existing page to ensure slug is correct
        wp_update_post(array(
            'ID' => $existing_page->ID,
            'post_name' => $name
        ));
    }
}

/**
 * ✅ Menu fallback: لو مفيش Menu متعين للهيدر، نعرض صفحات الموقع تلقائيًا
 */
function ep_header_menu_items_config()
{
    return array(
        array('type' => 'home', 'label' => 'الرئيسية'),
        array('type' => 'page', 'slug' => 'about', 'label' => 'من نحن'),
        array('type' => 'page', 'slug' => 'contact-us', 'label' => 'تواصل معنا'),
    );
}

/**
 * ✅ روابط أقسام المنتجات (تظهر تحت زر "اكتشف منتجاتنا")
 */
function ep_products_menu_sections()
{
    return array(
        array('template' => 'page-jars.php', 'slug' => 'jars', 'label' => 'البرطمانات'),
        array('template' => 'page-covers-selection.php', 'slug' => 'covers-selection', 'label' => 'الأغطية'),
    );
}

function ep_header_menu_fallback($args)
{
    $menu_class = isset($args['menu_class']) ? $args['menu_class'] : '';
    $items = ep_header_menu_items_config();
    $product_sections = ep_products_menu_sections();

    echo '<ul class="' . esc_attr($menu_class) . '">';

    // Home
    foreach ($items as $it) {
        $label = isset($it['label']) ? $it['label'] : '';
        $url = '#';
        $active = false;

        if (($it['type'] ?? '') === 'home') {
            $url = home_url('/');
            $active = is_front_page();
        } elseif (($it['type'] ?? '') === 'page') {
            $slug = $it['slug'] ?? '';
            $page = $slug ? get_page_by_path($slug) : null;
            $url = ($page && isset($page->ID)) ? get_permalink($page->ID) : home_url('/' . $slug);
            $active = $slug ? is_page($slug) : false;
        }

        $a_class = 'hover:text-gray-700 transition';
        if ($active) {
            $a_class .= ' text-gray-700';
        } else {
            $a_class .= ' text-gray-700';
        }

        // Print all items (not just home)
            echo '<li><a class="' . esc_attr($a_class) . '" href="' . esc_url($url) . '">' . esc_html($label) . '</a></li>';
    }

    // Products dropdown button
    echo '<li class="menu-item-has-children ep-products-dropdown">';
    // Button-only toggle (the link to the catalog exists INSIDE the dropdown as "جميع منتجاتنا")
    echo '<a class="ep-products-btn" href="#" role="button" aria-haspopup="true" aria-expanded="false">اكتشف منتجاتنا</a>';
    echo '<ul class="sub-menu">';
    foreach ($product_sections as $sec) {
        $slug     = isset($sec['slug'])     ? $sec['slug']     : '';
        $label    = isset($sec['label'])    ? $sec['label']    : '';
        $template = isset($sec['template']) ? $sec['template'] : '';

        // Use cached template lookup (ep_find_page_url_by_template has static cache)
        $page_url = '';
        if ($template && function_exists('ep_find_page_url_by_template')) {
            $page_url = ep_find_page_url_by_template($template);
        }
        if (empty($page_url) && $slug) {
            $page = get_page_by_path($slug);
            $page_url = $page ? get_permalink($page->ID) : home_url('/' . $slug);
        }
        if (empty($page_url)) {
            $page_url = home_url('/' . $slug);
        }

        $is_active = $slug ? is_page($slug) : false;
        echo '<li><a class="text-gray-700" href="' . esc_url($page_url) . '">' . esc_html($label) . '</a></li>';
    }
    echo '</ul>';
    echo '</li>';

    echo '</ul>';
}

/**
 * ✅ إنشاء صفحات فولدرات الصور تلقائيًا (مرة واحدة/كل دخول للوحة)
 * - بيعمل Page لكل Folder داخل assets/images لو فيه ملف template جاهز page-{slug}.php
 */
function ep_seed_image_folder_pages()
{
    if (!is_admin()) {
        return;
    }

    $base = get_template_directory() . '/assets/images';
    if (!is_dir($base)) {
        return;
    }

    $folders = glob(trailingslashit($base) . '*', GLOB_ONLYDIR);
    if (!$folders) {
        return;
    }

    foreach ($folders as $path) {
        $folder = basename($path);
        $slug = sanitize_title($folder);
        $template = 'page-' . $slug . '.php';
        $template_abs = get_template_directory() . '/' . $template;

        // لازم يكون فيه template file عشان الصفحة تعرض صح
        if (!file_exists($template_abs)) {
            continue;
        }

        // عنوان افتراضي من اسم الفولدر
        $title = trim(str_replace(array('-', '_'), ' ', $folder));
        if ($title === '') {
            $title = $slug;
        }

        create_generic_page($slug, $title, $template);
    }
}
add_action('admin_init', 'ep_seed_image_folder_pages');


/****************
 * ✅ تسجيل الصفحات المطلوبة تلقائياً
 ****************/
add_action('after_setup_theme', function () {
    create_generic_page("about", "About Us");
    create_generic_page("contact-us", "Contact Us");
    // Products catalog page (uses page-images-catalog.php)
    create_generic_page("images-catalog", "كتالوج المنتجات", "page-images-catalog.php");
    // Main product pages
    create_generic_page("jars", "البرطمانات والزجاجات", "page-jars.php");
    create_generic_page("covers-selection", "اختر نوع الغطاء", "page-covers-selection.php");
    create_generic_page("buttoned-cover", "أغطية بزر أمان", "page-buttoned-cover.php");
    create_generic_page("without-rts-button", "أغطية بدون زر أمان", "page-without-rts-button.php");
    create_generic_page("checkout", "إتمام الطلب", "page-checkout.php");
});

/**
 * ✅ إعدادات التواصل (مكان واحد لكل الأرقام)
 */
function ep_contact_whatsapp_number()
{
    // Country code included (Egypt): 20...
    return '201101115283';
}

function ep_contact_phone_tel()
{
    // Tel link format - using WhatsApp number
    return '+' . ep_contact_whatsapp_number();
}

function ep_quote_recipient_email()
{
    return 'info@easypack-eg.com';
}

/**
 * ✅ SVG Icons Helper Functions
 */
function ep_get_social_icon_svg($type) {
    $icons = array(
        'facebook' => '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>',
        'whatsapp' => '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/></svg>',
        'phone' => '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>'
    );
    return isset($icons[$type]) ? $icons[$type] : '';
}

/**
 * ✅ Render Floating Social Icons (Unified Function)
 * تظهر في كل الصفحات - عائمة على الجانب الأيمن
 */
function ep_render_floating_social_icons($wa_message = '') {
    $wa = ep_contact_whatsapp_number();
    $tel = ep_contact_phone_tel();
    
    if (empty($wa_message)) {
        $wa_message = 'مرحباً، أريد الاستفسار عن منتجاتكم';
    }
    
    $wa_link = 'https://wa.me/' . $wa . '?text=' . urlencode($wa_message);
    
    // Get social media URLs
    $social_media_urls = function_exists('ep_get_social_media_urls') ? ep_get_social_media_urls() : array();
    
    $social_urls = array(
        'facebook' => isset($social_media_urls['facebook']) ? $social_media_urls['facebook'] : 'https://www.facebook.com/easypack10',
        'whatsapp' => isset($social_media_urls['whatsapp']) ? $social_media_urls['whatsapp'] : $wa_link,
        'phone' => 'tel:' . $tel
    );
    ?>
    <div class="floating-social-icons" aria-label="روابط التواصل السريع">
        <a href="<?php echo esc_url($social_urls['facebook']); ?>" target="_blank" rel="noopener noreferrer" class="floating-social-icon floating-social-facebook" aria-label="فيسبوك" title="فيسبوك">
            <?php echo ep_get_social_icon_svg('facebook'); ?>
        </a>
        <a href="<?php echo esc_url($social_urls['whatsapp']); ?>" target="_blank" rel="noopener noreferrer" class="floating-social-icon floating-social-whatsapp" aria-label="واتساب" title="واتساب">
            <?php echo ep_get_social_icon_svg('whatsapp'); ?>
        </a>
        <a href="tel:<?php echo esc_attr($tel); ?>" class="floating-social-icon floating-social-phone" aria-label="اتصل بنا" title="اتصل بنا">
            <?php echo ep_get_social_icon_svg('phone'); ?>
        </a>
    </div>
    <?php
}

/**
 * ✅ الحصول على رابط صفحة الكتالوج
 */
function ep_get_catalog_url()
{
    static $url = null;
    if ($url !== null) return $url;
    $page = get_page_by_path('images-catalog');
    $url = ($page && isset($page->ID)) ? get_permalink($page->ID) : home_url('/images-catalog');
    return $url;
}

/**
 * ✅ الحصول على رابط صفحة Checkout
 */
function ep_get_checkout_url()
{
    static $url = null;
    if ($url !== null) return $url;
    $page = get_page_by_path('checkout');
    $url = ($page && isset($page->ID)) ? get_permalink($page->ID) : home_url('/checkout');
    return $url;
}

/**
 * ✅ الحصول على رابط صفحة Jars
 */
function ep_get_jars_url()
{
    static $url = null;
    if ($url !== null) return $url;
    if (function_exists('ep_find_page_url_by_template')) {
        $url = ep_find_page_url_by_template('page-jars.php');
        if (!empty($url)) return $url;
    }
    $page = get_page_by_path('jars');
    $url = $page ? get_permalink($page->ID) : home_url('/jars');
    return $url;
}

/**
 * ✅ الحصول على رابط WhatsApp مع رسالة اختيارية
 */
function ep_get_whatsapp_url($message = '')
{
    $number = ep_contact_whatsapp_number();
    $url = 'https://wa.me/' . $number;
    if (!empty($message)) {
        $url .= '?text=' . rawurlencode($message);
    }
    return $url;
}

/**
 * ✅ الحصول على عنوان الشركة
 */
function ep_get_company_address()
{
    return 'سنديون - قليوب طريق مصر اسكندريه الزراعي';
}

/**
 * ✅ الحصول على روابط وسائل التواصل الاجتماعي
 */
function ep_get_social_media_urls()
{
    return array(
        'facebook' => 'https://www.facebook.com/easypack10',
        'twitter' => 'https://twitter.com',
        'whatsapp' => ep_get_whatsapp_url('مرحباً، أريد الاستفسار عن منتجاتكم')
    );
}

/**
 * Get product image from local assets folder
 * Used in page-jars.php
 */
function ep_get_product_image($product_id, $category, $size) {
    $theme_uri = get_template_directory_uri();
    $base_path = $theme_uri . '/assets/images/';
    
    // Map categories to folders
    $category_folders = array(
        'honey' => 'honey',
        'jam' => 'Sauces',
        'ghee' => 'cheese',
        'pickles' => 'pickle',
        'oil' => 'olive oil',
        'juice' => 'Juices'
    );
    
    $folder = isset($category_folders[$category]) ? $category_folders[$category] : '';
    
    // Map sizes to image filenames
    $size_images = array(
        '30مل' => '30gram.png',
        '128مل' => '128 ml.png',
        '200مل' => '200ML بيضاوي.png',
        '212مل' => '212ML.png',
        '250مل' => '250 ml.png',
        '275مل' => '250ml.png', // Using 250ml as fallback
        '290مل' => '300ML عدل.png', // Using 300ml as fallback
        '300مل' => '300ML عدل.png',
        '307مل' => '300ML عدل.png', // Using 300ml as fallback
        '330مل' => '330 mll.png',
        '370مل' => '370mll.png',
        '500مل' => '500 ml.png',
        '660مل' => '660 ml بركبتين.png',
        '715مل' => '720ML.png', // Using 720ml as fallback
        '720مل' => '720ML.png',
        '1000مل' => '1000ml.png',
        '1050مل' => '1050ML.png',
    );
    
    // Try to find exact match
    $image_file = isset($size_images[$size]) ? $size_images[$size] : '';
    
    if ($folder && $image_file) {
        $image_path = $base_path . $folder . '/' . $image_file;
        // Check if file exists
        $local_path = get_template_directory() . '/assets/images/' . $folder . '/' . $image_file;
        if (file_exists($local_path)) {
            return $image_path;
        }
    }
    
    // Fallback: try to find any image in the category folder
    if ($folder) {
        $folder_path = get_template_directory() . '/assets/images/' . $folder . '/';
        if (is_dir($folder_path)) {
            $files = glob($folder_path . '*.{png,jpg,jpeg,PNG,JPG,JPEG}', GLOB_BRACE);
            if (!empty($files)) {
                $first_image = basename($files[0]);
                return $base_path . $folder . '/' . $first_image;
            }
        }
    }
    
    // Final fallback: use a default image
    return $base_path . 'home1.jpeg';
}

/**
 * Get first image from folder
 * Used in page-covers-selection.php
 */
function ep_get_first_image_from_folder($folder_name) {
    static $cache = array();
    if (isset($cache[$folder_name])) return $cache[$folder_name];

    $dir = get_template_directory() . '/assets/images/' . $folder_name . '/';
    if (!is_dir($dir)) {
        return $cache[$folder_name] = '';
    }
    $files = glob($dir . '*.{png,jpg,jpeg,PNG,JPG,JPEG}', GLOB_BRACE);
    if (empty($files)) {
        return $cache[$folder_name] = '';
    }
    $base_uri = get_template_directory_uri() . '/assets/images/';
    $cache[$folder_name] = $base_uri . rawurlencode($folder_name) . '/' . rawurlencode(basename($files[0]));
    return $cache[$folder_name];
}

/**
 * Build a safe URL to an asset file
 * Used in template-parts/images-catalog.php
 */
if (!function_exists('ep_assets_images_url')) {
    function ep_assets_images_url($base_uri, $segments) {
        $segments = array_values(array_filter($segments, function($s) { return $s !== ''; }));
        $encoded = array_map('rawurlencode', $segments);
        return rtrim($base_uri, '/') . '/' . implode('/', $encoded);
    }
}

/**
 * Find page URL by template
 * Used in template-parts/images-catalog.php and other pages
 */
if (!function_exists('ep_find_page_url_by_template')) {
    function ep_find_page_url_by_template($template_file) {
        static $cache = array();
        if (isset($cache[$template_file])) {
            return $cache[$template_file];
        }
        $pages = get_pages(array(
            'post_type' => 'page',
            'post_status' => 'publish',
            'number' => 1,
            'meta_key' => '_wp_page_template',
            'meta_value' => $template_file,
        ));
        $url = '';
        if (!empty($pages) && isset($pages[0]->ID)) {
            $url = get_permalink($pages[0]->ID);
        }
        $cache[$template_file] = $url;
        return $url;
    }
}

/**
 * Get product page URL from folder name
 * Maps folder names to their corresponding page templates
 */
if (!function_exists('ep_get_product_page_url_from_folder')) {
    function ep_get_product_page_url_from_folder($folder_name) {
        if (empty($folder_name)) {
            return '';
        }

        static $cache = array();
        if (isset($cache[$folder_name])) {
            return $cache[$folder_name];
        }

        $normalized = strtolower(trim($folder_name));
        $url = '';

        // Map folder names to page templates (exact matches)
        $folder_to_template = array(
            'buttoned cover' => 'page-buttoned-cover.php',
            'buttoned-cover' => 'page-buttoned-cover.php',
            'buttonedcover' => 'page-buttoned-cover.php',
            'without rts button' => 'page-without-rts-button.php',
            'without-rts-button' => 'page-without-rts-button.php',
            'without rts-button' => 'page-without-rts-button.php',
            'without-rts button' => 'page-without-rts-button.php',
            'withoutrtsbutton' => 'page-without-rts-button.php',
            'covers selection' => 'page-covers-selection.php',
            'covers-selection' => 'page-covers-selection.php',
            'coversselection' => 'page-covers-selection.php',
        );

        // Try exact match first
        if (isset($folder_to_template[$normalized])) {
            $url = ep_find_page_url_by_template($folder_to_template[$normalized]);
            if ($url) {
                $cache[$folder_name] = $url;
                return $url;
            }
        }

        // Try variations with spaces, hyphens, and underscores
        $variations = array(
            str_replace(' ', '-', $normalized),
            str_replace('-', ' ', $normalized),
            str_replace('_', '-', $normalized),
            str_replace('_', ' ', $normalized),
            str_replace(' ', '', $normalized),
            str_replace('-', '', $normalized),
            str_replace('_', '', $normalized),
        );

        foreach ($variations as $variation) {
            if (isset($folder_to_template[$variation])) {
                $url = ep_find_page_url_by_template($folder_to_template[$variation]);
                if ($url) {
                    $cache[$folder_name] = $url;
                    return $url;
                }
            }
        }

        // Categories that should link to page-jars.php (case-insensitive)
        $jar_categories = array('jars', 'cheese', 'honey', 'juices', 'juice', 'olive oil', 'olive-oil', 'oliveoil', 'pickle', 'pickles', 'sauces', 'sauce', 'cosmetics', 'cosmetic', 'obesity');
        
        // Check if it's a jar category (using contains check for flexibility)
        foreach ($jar_categories as $category) {
            $category_normalized = strtolower(trim($category));
            if ($normalized === $category_normalized || 
                stripos($normalized, $category_normalized) !== false) {
                $url = ep_find_page_url_by_template('page-jars.php');
                if ($url) {
                    $cache[$folder_name] = $url;
                    return $url;
                }
                break;
            }
        }

        // Try sanitized version
        $sanitized = sanitize_title($folder_name);
        $template_file = 'page-' . $sanitized . '.php';
        $url = ep_find_page_url_by_template($template_file);
        if ($url) {
            $cache[$folder_name] = $url;
            return $url;
        }

        $cache[$folder_name] = '';
        return '';
    }
}

/**
 * ✅ تحديد هل الصفحة من صفحات المنتجات/الكتالوج؟
 */
function ep_is_products_page()
{
    if (!is_page()) {
        return false;
    }

    // Also treat specific page templates as "product pages" even if slug differs.
    $product_templates = array(
        'page-images-catalog.php',
        'page-jars.php',
        'page-covers-selection.php',
        'page-buttoned-cover.php',
        'page-without-rts-button.php',
    );
    foreach ($product_templates as $tpl) {
        if (is_page_template($tpl)) {
            return true;
        }
    }

    return is_page(array(
        'images-catalog',
        'jars',
        'covers-selection',
        'buttoned-cover',
        'without-rts-button',
    ));
}

/**
 * ✅ زرار تواصل سريع يظهر فقط في صفحات المنتجات
 */
function ep_render_products_quick_contact()
{
    if (!ep_is_products_page()) {
        return;
    }

    $wa = ep_contact_whatsapp_number();
    $tel = ep_contact_phone_tel();

    $page_id = get_queried_object_id();
    $title = $page_id ? get_the_title($page_id) : 'المنتجات';
    $url = $page_id ? get_permalink($page_id) : home_url('/');

    $msg = "مرحباً، أريد الاستفسار عن:\n" . $title . "\n\nالرابط:\n" . $url;
    ep_render_floating_social_icons($msg);
    ?>
    <!-- Quote modal -->
    <div id="epQuoteModal" class="ep-quote-modal hidden" role="dialog" aria-modal="true" aria-label="طلب عرض سعر">
        <div class="ep-quote-dialog">
            <div class="ep-quote-head">
                <button type="button" class="ep-quote-close" id="epQuoteClose" aria-label="إغلاق">✕</button>
                <h3>طلب عرض سعر</h3>
            </div>
            <div class="ep-quote-body">
                <form id="epQuoteForm">
                    <!-- Honeypot -->
                    <input type="text" name="website" value="" tabindex="-1" autocomplete="off"
                        style="position:absolute;left:-9999px;opacity:0;height:0;width:0;">

                    <input type="hidden" name="page_title" value="<?php echo esc_attr($title); ?>">
                    <input type="hidden" name="page_url" value="<?php echo esc_url($url); ?>">

                    <label for="epq-name">الاسم / اسم الشركة</label>
                    <input id="epq-name" name="name" type="text" required placeholder="اكتب الاسم">

                    <label for="epq-company">الشركة (اختياري)</label>
                    <input id="epq-company" name="company" type="text" placeholder="اسم الشركة">

                    <label for="epq-phone">رقم الهاتف</label>
                    <input id="epq-phone" name="phone" type="tel" required placeholder="01xxxxxxxxx">

                    <label for="epq-email">البريد الإلكتروني (اختياري)</label>
                    <input id="epq-email" name="email" type="email" placeholder="name@company.com">

                    <label for="epq-message">تفاصيل الطلب</label>
                    <textarea id="epq-message" name="message" rows="3" required
                        placeholder="مثال: أحتاج توريد شهري + المقاسات المطلوبة + نوع الغطاء..."></textarea>

                    <div class="ep-quote-actions">
                        <button id="epQuoteSubmit" type="submit" class="ep-quote-submit">إرسال الطلب</button>
                    </div>
                    <div id="epQuoteStatus" class="ep-quote-status"></div>
                </form>
            </div>
        </div>
    </div>
    <?php
}

/**
 * ✅ تحميل سكربت طلب عرض السعر فقط في صفحات المنتجات
 */
function ep_enqueue_quote_assets()
{
    if (!ep_is_products_page()) {
        return;
    }

    $theme = get_template_directory_uri();
    wp_enqueue_script('ep-quote', $theme . '/assets/js/quote.js', array(), '1.0', true);
    wp_localize_script('ep-quote', 'epQuoteData', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce'    => wp_create_nonce('ep_quote_nonce'),
    ));
}
add_action('wp_enqueue_scripts', 'ep_enqueue_quote_assets');

/**
 * ✅ AJAX: إرسال طلب عرض سعر على الإيميل
 */
function ep_handle_request_quote()
{
    check_ajax_referer('ep_quote_nonce', 'nonce');

    $name = isset($_POST['name']) ? sanitize_text_field($_POST['name']) : '';
    $company = isset($_POST['company']) ? sanitize_text_field($_POST['company']) : '';
    $phone = isset($_POST['phone']) ? sanitize_text_field($_POST['phone']) : '';
    $email = isset($_POST['email']) ? sanitize_email($_POST['email']) : '';
    $message = isset($_POST['message']) ? sanitize_textarea_field($_POST['message']) : '';
    $page_title = isset($_POST['page_title']) ? sanitize_text_field($_POST['page_title']) : '';
    $page_url = isset($_POST['page_url']) ? esc_url_raw($_POST['page_url']) : '';

    // Honeypot
    if (!empty($_POST['website'])) {
        wp_send_json_success(array('message' => 'ok'));
    }

    if ($name === '' || $phone === '' || $message === '') {
        wp_send_json_error(array('message' => 'من فضلك املأ الاسم ورقم الهاتف وتفاصيل الطلب.'));
    }

    $to = ep_quote_recipient_email();
    $subject = 'طلب عرض سعر - ' . ($page_title ?: 'منتجات Easy Pack');

    $body = '<h2>طلب عرض سعر جديد</h2>';
    $body .= '<p><strong>الاسم / الشركة:</strong> ' . esc_html($name) . '</p>';
    if ($company !== '') $body .= '<p><strong>الشركة:</strong> ' . esc_html($company) . '</p>';
    $body .= '<p><strong>الهاتف:</strong> ' . esc_html($phone) . '</p>';
    if ($email !== '') $body .= '<p><strong>الإيميل:</strong> ' . esc_html($email) . '</p>';
    if ($page_title !== '' || $page_url !== '') {
        $body .= '<p><strong>الصفحة:</strong> ' . esc_html($page_title) . '<br>';
        if ($page_url !== '') $body .= '<strong>الرابط:</strong> <a href="' . esc_url($page_url) . '">' . esc_html($page_url) . '</a>';
        $body .= '</p>';
    }
    $body .= '<p><strong>تفاصيل الطلب:</strong><br>' . nl2br(esc_html($message)) . '</p>';

    $headers = array('Content-Type: text/html; charset=UTF-8');
    if ($email !== '') {
        $headers[] = 'Reply-To: ' . $email;
    }

    $sent = wp_mail($to, $subject, $body, $headers);

    if ($sent) {
        wp_send_json_success(array('message' => 'sent'));
    }

    wp_send_json_error(array('message' => 'تعذر إرسال الطلب الآن. حاول مرة أخرى.'));
}
add_action('wp_ajax_ep_request_quote', 'ep_handle_request_quote');
add_action('wp_ajax_nopriv_ep_request_quote', 'ep_handle_request_quote');


/****************
 * ✅ إزالة الـ trailing slash من الروابط
 ****************/
function remove_trailing_slash($url)
{
    return untrailingslashit($url);
}
add_filter('user_trailingslashit', 'remove_trailing_slash');

/****************
 * ✅ Ensure Permalinks Use Slugs Instead of Page IDs
 ****************/
function easy_pack_set_permalink_structure() {
    // Set permalink structure to use post name (slug) if not already set
    $current_structure = get_option('permalink_structure');
    if (empty($current_structure) || $current_structure === '') {
        update_option('permalink_structure', '/%postname%/');
        // Flush rewrite rules only once
        flush_rewrite_rules(false);
    }
}
add_action('after_setup_theme', 'easy_pack_set_permalink_structure', 1);

/****************
 * ✅ Force Page Links to Use Slugs
 ****************/
function easy_pack_page_link($link, $post_id) {
    $post = get_post($post_id);
    if ($post && $post->post_type === 'page') {
        $slug = $post->post_name;
        if ($slug) {
            $link = home_url('/' . $slug . '/');
        }
    }
    return $link;
}
add_filter('page_link', 'easy_pack_page_link', 10, 2);

/****************
 * ✅ Redirect page_id URLs to Slug URLs
 ****************/
function easy_pack_redirect_page_id_to_slug() {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return;
    }
    
    // Redirect old buy-now URLs to contact-us
    $request_uri = $_SERVER['REQUEST_URI'];
    if (strpos($request_uri, '/buy-now') !== false || strpos($request_uri, 'buy-now') !== false) {
        $new_url = home_url('/contact-us/');
        wp_redirect($new_url, 301);
        exit;
    }
    
    // Check if URL contains page_id parameter
    if (isset($_GET['page_id'])) {
        $page_id = intval($_GET['page_id']);
        $page = get_post($page_id);
        
        if ($page && $page->post_type === 'page' && $page->post_status === 'publish') {
            $slug = $page->post_name;
            if ($slug) {
                $new_url = home_url('/' . $slug . '/');
                wp_redirect($new_url, 301);
                exit;
            }
        }
    }
    
    // Check if URL contains p parameter (post/page ID)
    if (isset($_GET['p']) && !isset($_GET['post_type'])) {
        $post_id = intval($_GET['p']);
        $post = get_post($post_id);
        
        if ($post && $post->post_type === 'page' && $post->post_status === 'publish') {
            $slug = $post->post_name;
            if ($slug) {
                $new_url = home_url('/' . $slug . '/');
                wp_redirect($new_url, 301);
                exit;
            }
        }
    }
}
add_action('template_redirect', 'easy_pack_redirect_page_id_to_slug');

/****************
 * ✅ Flush Rewrite Rules on Theme Activation
 ****************/
function easy_pack_flush_rewrite_rules() {
    flush_rewrite_rules();
}
add_action('after_switch_theme', 'easy_pack_flush_rewrite_rules');


/****************
 * ✅ تحميل ملفات CSS و JS بشكل احترافي
 ****************/
/**
 * Theme file versioning for better caching (cache-bust on change).
 */
function ep_theme_file_version($relative_path)
{
    $relative_path = ltrim((string) $relative_path, '/');
    $full_path     = trailingslashit(get_template_directory()) . $relative_path;
    if (file_exists($full_path)) {
        return (string) filemtime($full_path);
    }
    return '1.0';
}

function easy_pack_assets()
{
    $theme_uri = get_template_directory_uri();

    /* =========================
       ✅ CSS
    ========================= */

    // Core CSS - Load in order
    wp_enqueue_style('fonts-style', $theme_uri . '/assets/css/fonts.css', array(), ep_theme_file_version('assets/css/fonts.css'));
    wp_enqueue_style('variables-style', $theme_uri . '/assets/css/variables.css', array('fonts-style'), ep_theme_file_version('assets/css/variables.css'));
    wp_enqueue_style('normalize-css', $theme_uri . '/assets/css/normalize.css', array('variables-style'), ep_theme_file_version('assets/css/normalize.css'));
    wp_enqueue_style('base-style', $theme_uri . '/assets/css/base.css', array('normalize-css'), ep_theme_file_version('assets/css/base.css'));
    wp_enqueue_style('components-style', $theme_uri . '/assets/css/components.css', array('base-style'), ep_theme_file_version('assets/css/components.css'));
    wp_enqueue_style('animations-style', $theme_uri . '/assets/css/animations.css', array('components-style'), ep_theme_file_version('assets/css/animations.css'));
    wp_enqueue_style('fontawesome', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css', array(), '6.4.0');
    wp_enqueue_style('header-style', $theme_uri . '/assets/css/header.css', array('animations-style'), ep_theme_file_version('assets/css/header.css'));
    wp_enqueue_style('footer-style', $theme_uri . '/assets/css/footer.css', array('header-style'), ep_theme_file_version('assets/css/footer.css'));
    wp_enqueue_style('responsive-css', $theme_uri . '/assets/css/responsive.css', array('footer-style'), ep_theme_file_version('assets/css/responsive.css'));
    wp_enqueue_style('main-style', $theme_uri . '/assets/css/main.css', array('responsive-css'), ep_theme_file_version('assets/css/main.css'));
    wp_enqueue_style('back-to-top-style', $theme_uri . '/assets/css/back-to-top.css', array('main-style'), ep_theme_file_version('assets/css/back-to-top.css'));
    wp_enqueue_style('loading-skeletons-style', $theme_uri . '/assets/css/loading-skeletons.css', array('main-style'), ep_theme_file_version('assets/css/loading-skeletons.css'));
    wp_enqueue_style('floating-cart-style', $theme_uri . '/assets/css/floating-cart.css', array('main-style'), ep_theme_file_version('assets/css/floating-cart.css'));
    
    if (is_front_page() || is_page_template('page-home.php')) {
        wp_enqueue_style('home-style', $theme_uri . '/assets/css/home.css', array('main-style'), ep_theme_file_version('assets/css/home.css'));
    }

    if (is_front_page() || is_page_template('page-home.php')) {
        wp_enqueue_style('slider-style', $theme_uri . '/assets/css/slider.css', array('main-style'), ep_theme_file_version('assets/css/slider.css'));
    }
    if (is_page('about') || is_page_template('page-about.php')) {
        wp_enqueue_style('about-page-style', $theme_uri . '/assets/css/about-page.css', array('main-style', 'variables-style'), ep_theme_file_version('assets/css/about-page.css'));
        wp_enqueue_script('page-about-js', $theme_uri . '/assets/js/page-about.js', array('jquery', 'ep-utils', 'ep-animations'), ep_theme_file_version('assets/js/page-about.js'), true);
    }
    if (is_page('contact-us') || is_page_template('page-contact-us.php')) {
        wp_enqueue_style('contact-page-style', $theme_uri . '/assets/css/contact-page.css', array('main-style', 'variables-style'), ep_theme_file_version('assets/css/contact-page.css'));
    }
    // Product gallery pages - load shared styles once
    $is_product_page = is_page('jars') || is_page_template('page-jars.php') ||
                       is_page('covers-selection') || is_page_template('page-covers-selection.php') ||
                       is_page('without-rts-button') || is_page_template('page-without-rts-button.php') ||
                       is_page('buttoned-cover') || is_page_template('page-buttoned-cover.php');
    
    if ($is_product_page) {
        wp_enqueue_style('product-gallery-style', $theme_uri . '/assets/css/product-gallery.css', array('main-style', 'variables-style'), ep_theme_file_version('assets/css/product-gallery.css'));
    }
    
    if (is_page('jars') || is_page_template('page-jars.php')) {
        wp_enqueue_style('jars-page-style', $theme_uri . '/assets/css/jars-page.css', array('main-style', 'product-gallery-style', 'variables-style'), ep_theme_file_version('assets/css/jars-page.css'));
    }
    if (is_page('covers-selection') || is_page_template('page-covers-selection.php')) {
        wp_enqueue_style('covers-selection-style', $theme_uri . '/assets/css/covers-selection.css', array('main-style', 'product-gallery-style', 'variables-style'), ep_theme_file_version('assets/css/covers-selection.css'));
    }
    if (is_page('without-rts-button') || is_page_template('page-without-rts-button.php')) {
        wp_enqueue_style('jars-page-style', $theme_uri . '/assets/css/jars-page.css', array('main-style', 'product-gallery-style', 'variables-style'), ep_theme_file_version('assets/css/jars-page.css'));
        wp_enqueue_script('without-rts-button-js', $theme_uri . '/assets/js/without-rts-button.js', array('ep-utils'), ep_theme_file_version('assets/js/without-rts-button.js'), true);
    }
    if (is_page('buttoned-cover') || is_page_template('page-buttoned-cover.php')) {
        wp_enqueue_style('jars-page-style', $theme_uri . '/assets/css/jars-page.css', array('main-style', 'product-gallery-style', 'variables-style'), ep_theme_file_version('assets/css/jars-page.css'));
        wp_enqueue_script('buttoned-cover-js', $theme_uri . '/assets/js/buttoned-cover.js', array('ep-utils'), ep_theme_file_version('assets/js/buttoned-cover.js'), true);
    }
    if (is_page('checkout') || is_page_template('page-checkout.php')) {
        wp_enqueue_style('checkout-page-style', $theme_uri . '/assets/css/checkout.css', array('main-style', 'variables-style'), ep_theme_file_version('assets/css/checkout.css'));
    }
    if (is_page('images-catalog') || is_page_template('page-images-catalog.php')) {
        wp_enqueue_style('catalog-page-style', $theme_uri . '/assets/css/catalog-page.css', array('main-style', 'variables-style'), ep_theme_file_version('assets/css/catalog-page.css'));
        wp_enqueue_script('catalog-page-js', $theme_uri . '/assets/js/catalog-page.js', array('ep-utils'), ep_theme_file_version('assets/js/catalog-page.js'), true);
        
        // Add dynamic CSS for section background images
        $custom_css = '';
        $base_dir = trailingslashit(get_template_directory()) . 'assets/images';
        $folders = glob(trailingslashit($base_dir) . '*', GLOB_ONLYDIR);
        
        if (!empty($folders)) {
            foreach ($folders as $folder_path) {
                $folder_name = basename($folder_path);
                $key = sanitize_title($folder_name);
                $bg_image = get_option('ep_catalog_section_bg_' . $key, '');
                
                if (!empty($bg_image)) {
                    $custom_css .= "
                        .catalog-filter-card[data-filter='{$key}'] .catalog-filter-card-image-wrapper {
                            background-image: url('{$bg_image}') !important;
                            background-size: cover !important;
                            background-position: center !important;
                        }
                        .catalog-filter-card[data-filter='{$key}'] .catalog-filter-card-image-wrapper .catalog-filter-card-image,
                        .catalog-filter-card[data-filter='{$key}'] .catalog-filter-card-image-wrapper .catalog-filter-card-image-placeholder {
                            display: none !important;
                        }
                    ";
                }
            }
        }
        
        // Also check general section
        $general_bg = get_option('ep_catalog_section_bg_general', '');
        if (!empty($general_bg)) {
            $custom_css .= "
                .catalog-filter-card[data-filter='all'] .catalog-filter-card-image-wrapper {
                    background-image: url('{$general_bg}') !important;
                    background-size: cover !important;
                    background-position: center !important;
                }
                .catalog-filter-card[data-filter='all'] .catalog-filter-card-image-wrapper .catalog-filter-card-image,
                .catalog-filter-card[data-filter='all'] .catalog-filter-card-image-wrapper .catalog-filter-card-image-placeholder {
                    display: none !important;
                }
            ";
        }
        
        if (!empty($custom_css)) {
            wp_add_inline_style('catalog-page-style', $custom_css);
        }
    }
    
    // Floating buttons CSS merged into components.css


    /* =========================
       ✅ JS
    ========================= */

    // Core JavaScript - Load in order
    wp_deregister_script('jquery');
    wp_enqueue_script('jquery', 'https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.4/jquery.min.js', array(), null, true);
    wp_enqueue_script('ep-utils', $theme_uri . '/assets/js/utils.js', array(), ep_theme_file_version('assets/js/utils.js'), true);
    
    // Localize utils with WordPress data
    wp_localize_script('ep-utils', 'epData', array(
        'whatsapp_number' => ep_contact_whatsapp_number(),
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('ep_nonce')
    ));
    
    // Animations script - lightweight, performance-optimized
    wp_enqueue_script('ep-animations', $theme_uri . '/assets/js/animations.js', array(), ep_theme_file_version('assets/js/animations.js'), true);
    
    // head.js is DOMContentLoaded-based, so it's safe to load in the footer (reduces render blocking).
    wp_enqueue_script('head-js', $theme_uri . '/assets/js/head.js', array('ep-utils'), ep_theme_file_version('assets/js/head.js'), true);
    wp_enqueue_script('main-js', $theme_uri . '/assets/js/main.js', array('jquery', 'ep-utils'), ep_theme_file_version('assets/js/main.js'), true);
    wp_enqueue_script('back-to-top-js', $theme_uri . '/assets/js/back-to-top.js', array(), ep_theme_file_version('assets/js/back-to-top.js'), true);
    // Dark mode disabled - uncomment to enable
    // wp_enqueue_script('dark-mode-js', $theme_uri . '/assets/js/dark-mode.js', array(), ep_theme_file_version('assets/js/dark-mode.js'), true);
    
    // Loading skeletons - only on catalog page
    if (is_page('images-catalog') || is_page_template('page-images-catalog.php')) {
        wp_enqueue_script('loading-skeletons-js', $theme_uri . '/assets/js/loading-skeletons.js', array(), ep_theme_file_version('assets/js/loading-skeletons.js'), true);
    }

    // Load page-specific scripts only where needed (performance).
    // buy-now.js removed - functionality moved to utils.js and main.js
    // page-about-js moved to about page condition above
    if (is_front_page()) {
        wp_enqueue_script('slider-js', $theme_uri . '/assets/js/slider.js', array(), ep_theme_file_version('assets/js/slider.js'), true);
    }
}
add_action('wp_enqueue_scripts', 'easy_pack_assets');

/**
 * Performance: resource hints (preconnect) for third-party origins.
 */
function ep_resource_hints($urls, $relation_type)
{
    if ($relation_type !== 'preconnect') {
        return $urls;
    }

    $urls[] = 'https://fonts.googleapis.com';
    $urls[] = array('href' => 'https://fonts.gstatic.com', 'crossorigin' => 'anonymous');
    $urls[] = 'https://cdnjs.cloudflare.com';
    $urls[] = 'https://cdn.jsdelivr.net';

    return $urls;
}
add_filter('wp_resource_hints', 'ep_resource_hints', 10, 2);

/****************
 * ✅ تسجيل Custom Post Type للمنتجات (car)
 ****************/
function create_car_post_type()
{
    $args = array(
        'labels' => array(
            'name' => 'المنتجات',
            'singular_name' => 'منتج',
            'add_new' => 'إضافة منتج',
            'add_new_item' => 'إضافة منتج جديدة',
            'edit_item' => 'تحرير منتج',
            'new_item' => 'منتج جديدة',
            'view_item' => 'عرض المنتج',
            'not_found_in_trash' => 'لم يتم العثور على سيارات في سلة المهملات',
            'menu_name' => 'المنتجات',
        ),
        'public' => false,
        'has_archive' => false,
        'rewrite' => false,
        'show_in_rest' => false,
        'show_ui' => false,
        'show_in_menu' => false,
        'supports' => array('title', 'editor', 'thumbnail', 'custom-fields'),
    );
    register_post_type('car', $args);
}

add_action('init', 'create_car_post_type');




/********************************************
 * إضافة صندوق ميتا للمنتجات (car)
 ********************************************/
function add_car_meta_boxes()
{
    add_meta_box(
        'car_details',
        'تفاصيل المنتج',
        'car_details_callback',
        'car',
        'normal',
        'high'
    );
}
add_action('add_meta_boxes', 'add_car_meta_boxes');


function car_details_callback($post)
{
    $car_image = get_post_meta($post->ID, '_car_image', true);
    $car_category = get_post_meta($post->ID, '_car_category', true);

    wp_nonce_field('save_car_details', 'car_details_nonce');
    ?>

    <label for="car_image">اختار صورة المنتج:</label>
    <input type="button" class="button" value="اختار صورة" id="upload_car_image" />
    <input type="hidden" name="car_image" id="car_image" value="<?php echo esc_attr($car_image); ?>" />

    <div id="car_image_preview">
        <?php if ($car_image): ?>
            <p><strong>الصورة الحالية:</strong> <img src="<?php echo esc_url($car_image); ?>" style="max-width: 200px;" /></p>
        <?php endif; ?>
    </div>

    <hr>

    <script type="text/javascript">
        jQuery(document).ready(function ($) {
            var mediaUploader;

            $('#upload_car_image').click(function (e) {
                e.preventDefault();

                if (mediaUploader) {
                    mediaUploader.open();
                    return;
                }

                mediaUploader = wp.media.frames.file_frame = wp.media({
                    title: 'اختار صورة المنتج',
                    button: { text: 'اختيار الصورة' },
                    multiple: false
                });

                mediaUploader.on('select', function () {
                    var attachment = mediaUploader.state().get('selection').first().toJSON();
                    $('#car_image').val(attachment.url);

                    $('#car_image_preview').html('<p><strong>الصورة الحالية:</strong> <img src="' + attachment.url + '" style="max-width: 200px;" /></p>');
                });

                mediaUploader.open();
            });
        });
    </script>
    <?php
}

function save_car_meta_box_data($post_id)
{
    if (!isset($_POST['car_details_nonce']) || !wp_verify_nonce($_POST['car_details_nonce'], 'save_car_details')) {
        return;
    }

    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    if (isset($_POST['car_image']) && !empty($_POST['car_image'])) {
        update_post_meta($post_id, '_car_image', sanitize_text_field($_POST['car_image']));
    } else {
        delete_post_meta($post_id, '_car_image');
    }

    if (isset($_POST['car_category'])) {
        $car_category = sanitize_text_field($_POST['car_category']);
        update_post_meta($post_id, '_car_category', $car_category);
    } else {
        delete_post_meta($post_id, '_car_category');
    }
}
add_action('save_post', 'save_car_meta_box_data');

/********************************************
 * إضافة Meta Box للفيديو في الصفحة الرئيسية
 ********************************************/
function add_home_video_meta_box()
{
    global $post;
    if (!$post) {
        return;
    }
    
    $template = get_post_meta($post->ID, '_wp_page_template', true);
    if ($template === 'page-home.php' || is_page_template('page-home.php')) {
        add_meta_box(
            'home_video',
            'فيديو الصفحة الرئيسية',
            'home_video_callback',
            'page',
            'normal',
            'high'
        );
    }
}
add_action('add_meta_boxes', 'add_home_video_meta_box');

// Add Slider Meta Box
function add_home_slider_meta_box()
{
    global $post;
    if (!$post) {
        return;
    }
    
    $template = get_post_meta($post->ID, '_wp_page_template', true);
    if ($template === 'page-home.php' || is_page_template('page-home.php')) {
        add_meta_box(
            'home_slider',
            'صور ونصوص الـ Slider',
            'home_slider_callback',
            'page',
            'normal',
            'high'
        );
    }
}
add_action('add_meta_boxes', 'add_home_slider_meta_box');

function home_slider_callback($post)
{
    wp_nonce_field('save_home_slider', 'home_slider_nonce');
    
    $slides = get_post_meta($post->ID, '_home_slider_slides', true);
    if (!is_array($slides)) {
        $slides = array(
            array('image' => '', 'title' => '', 'subtitle' => ''),
            array('image' => '', 'title' => '', 'subtitle' => '')
        );
    }
    
    // Ensure we have at least 2 slides
    while (count($slides) < 2) {
        $slides[] = array('image' => '', 'title' => '', 'subtitle' => '');
    }
    ?>
    <div id="slider-slides-container">
        <?php foreach ($slides as $index => $slide): ?>
            <div class="slider-slide-item" style="border: 1px solid #ddd; padding: 15px; margin-bottom: 20px; background: #f9f9f9;">
                <h3 style="margin-top: 0;">الشريحة <?php echo $index + 1; ?></h3>
                
                <table class="form-table">
                    <tr>
                        <th><label>الصورة</label></th>
                        <td>
                            <input type="hidden" name="slider_slides[<?php echo $index; ?>][image]" class="slider-image-id" data-index="<?php echo $index; ?>" value="<?php echo esc_attr($slide['image']); ?>">
                            <button type="button" class="button slider-upload-btn" data-index="<?php echo $index; ?>">اختر صورة</button>
                            <button type="button" class="button slider-remove-btn" data-index="<?php echo $index; ?>" style="<?php echo empty($slide['image']) ? 'display:none;' : ''; ?>">إزالة</button>
                            <div style="background: #d1ecf1; border: 1px solid #0c5460; padding: 12px; margin-top: 15px; border-radius: 4px;">
                                <strong style="color: #0c5460;">📋 مواصفات صورة الـ Slider الموصى بها:</strong>
                                <ul style="margin: 8px 0 0 0; padding-right: 20px; color: #0c5460;">
                                    <li><strong>المقاس:</strong> 1920 × 1080 بكسل (Full HD) أو 2560 × 1440 (2K)</li>
                                    <li><strong>الجودة:</strong> 72-96 DPI (للويب)</li>
                                    <li><strong>حجم الملف:</strong> أقل من 800 KB (مضغوط)</li>
                                    <li><strong>نوع الصورة:</strong> JPG (للصور الفوتوغرافية) أو PNG (للرسومات)</li>
                                    <li><strong>التنسيق:</strong> أفقية (Landscape) - عرض أكبر من الارتفاع</li>
                                    <li><strong>النسبة:</strong> 16:9 (مثالية للـ Slider)</li>
                                    <li><strong>الخلفية:</strong> مناسبة للنص الموجود عليها (فاتحة أو داكنة)</li>
                                </ul>
                            </div>
                            <div class="slider-image-preview" data-index="<?php echo $index; ?>" style="margin-top: 10px;">
                                <?php if (!empty($slide['image'])): 
                                    $image_id = is_numeric($slide['image']) ? $slide['image'] : 0;
                                    if ($image_id) {
                                        $image_url = wp_get_attachment_image_url($image_id, 'medium');
                                        if ($image_url):
                                ?>
                                    <img src="<?php echo esc_url($image_url); ?>" style="max-width: 300px; height: auto; display: block;">
                                <?php 
                                        endif;
                                    }
                                    endif; ?>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <th><label>العنوان الرئيسي</label></th>
                        <td>
                            <input type="text" name="slider_slides[<?php echo $index; ?>][title]" value="<?php echo esc_attr($slide['title']); ?>" class="regular-text" style="width: 100%;">
                        </td>
                    </tr>
                    <tr>
                        <th><label>النص الفرعي</label></th>
                        <td>
                            <input type="text" name="slider_slides[<?php echo $index; ?>][subtitle]" value="<?php echo esc_attr($slide['subtitle']); ?>" class="regular-text" style="width: 100%;">
                        </td>
                    </tr>
                </table>
            </div>
        <?php endforeach; ?>
    </div>
    
    <script>
    jQuery(document).ready(function($) {
        var mediaUploader;
        var currentSlideIndex = 0;
        
        $('.slider-upload-btn').on('click', function(e) {
            e.preventDefault();
            currentSlideIndex = $(this).data('index');
            
            if (mediaUploader) {
                mediaUploader.open();
                return;
            }
            
            mediaUploader = wp.media({
                title: 'اختر صورة',
                button: { text: 'استخدم هذه الصورة' },
                library: { type: 'image' },
                multiple: false
            });
            
            mediaUploader.on('select', function() {
                var attachment = mediaUploader.state().get('selection').first().toJSON();
                $('input.slider-image-id[data-index="' + currentSlideIndex + '"]').val(attachment.id);
                $('.slider-image-preview[data-index="' + currentSlideIndex + '"]').html('<img src="' + attachment.url + '" style="max-width: 300px; height: auto; display: block;">');
                $('.slider-remove-btn[data-index="' + currentSlideIndex + '"]').show();
            });
            
            mediaUploader.open();
        });
        
        $('.slider-remove-btn').on('click', function(e) {
            e.preventDefault();
            var index = $(this).data('index');
            $('input.slider-image-id[data-index="' + index + '"]').val('');
            $('.slider-image-preview[data-index="' + index + '"]').html('');
            $(this).hide();
        });
    });
    </script>
    <?php
}

function save_home_slider_meta($post_id)
{
    if (!isset($_POST['home_slider_nonce']) || !wp_verify_nonce($_POST['home_slider_nonce'], 'save_home_slider')) {
        return;
    }
    
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }
    
    if (isset($_POST['slider_slides'])) {
        $slides = array();
        foreach ($_POST['slider_slides'] as $slide) {
            $slides[] = array(
                'image' => sanitize_text_field($slide['image']),
                'title' => sanitize_text_field($slide['title']),
                'subtitle' => sanitize_text_field($slide['subtitle'])
            );
        }
        update_post_meta($post_id, '_home_slider_slides', $slides);
    }
}
add_action('save_post', 'save_home_slider_meta');

// Add Products Showcase Meta Box
function add_home_products_meta_box()
{
    global $post;
    if (!$post) {
        return;
    }
    
    $template = get_post_meta($post->ID, '_wp_page_template', true);
    if ($template === 'page-home.php' || is_page_template('page-home.php')) {
        add_meta_box(
            'home_products',
            'صور المنتجات - منتجاتنا',
            'home_products_callback',
            'page',
            'normal',
            'high'
        );
    }
}
add_action('add_meta_boxes', 'add_home_products_meta_box');

function home_products_callback($post)
{
    wp_nonce_field('save_home_products', 'home_products_nonce');
    
    $products = get_post_meta($post->ID, '_home_products_data', true);
    if (!is_array($products)) {
        $products = array(
            'glass_jars' => array(
                'image' => '',
                'badge' => '+50 منتج',
                'title' => 'البرطمانات الزجاجية',
                'description' => 'للعسل، المربي، الكوزماتيكس',
                'link' => ''
            ),
            'metal_lids' => array(
                'image' => '',
                'badge' => 'RTS & Safety',
                'title' => 'الأغطية المعدنية',
                'description' => 'جميع المقاسات والألوان',
                'link' => ''
            )
        );
    }
    
    // Ensure both products exist
    if (!isset($products['glass_jars'])) {
        $products['glass_jars'] = array('image' => '', 'badge' => '+50 منتج', 'title' => 'البرطمانات الزجاجية', 'description' => 'للعسل، المربي، الكوزماتيكس', 'link' => '');
    }
    if (!isset($products['metal_lids'])) {
        $products['metal_lids'] = array('image' => '', 'badge' => 'RTS & Safety', 'title' => 'الأغطية المعدنية', 'description' => 'جميع المقاسات والألوان', 'link' => '');
    }
    ?>
    <div id="products-container">
        <!-- Glass Jars Product -->
        <div class="product-item" style="border: 1px solid #ddd; padding: 20px; margin-bottom: 20px; background: #f9f9f9;">
            <h3 style="margin-top: 0;">البرطمانات الزجاجية</h3>
            
            <table class="form-table">
                <tr>
                    <th><label>الصورة</label></th>
                    <td>
                        <input type="hidden" name="products[glass_jars][image]" class="product-image-id" data-product="glass_jars" value="<?php echo esc_attr($products['glass_jars']['image']); ?>">
                        <button type="button" class="button product-upload-btn" data-product="glass_jars">اختر صورة</button>
                        <button type="button" class="button product-remove-btn" data-product="glass_jars" style="<?php echo empty($products['glass_jars']['image']) ? 'display:none;' : ''; ?>">إزالة</button>
                        <div style="background: #fff3cd; border: 1px solid #ffc107; padding: 12px; margin-top: 15px; border-radius: 4px;">
                            <strong style="color: #856404;">📋 مواصفات الصورة الموصى بها:</strong>
                            <ul style="margin: 8px 0 0 0; padding-right: 20px; color: #856404;">
                                <li><strong>المقاس:</strong> 1200 × 800 بكسل (أو نسبة 3:2)</li>
                                <li><strong>الجودة:</strong> 72-96 DPI (للويب)</li>
                                <li><strong>حجم الملف:</strong> أقل من 500 KB (مضغوط)</li>
                                <li><strong>نوع الصورة:</strong> JPG أو PNG</li>
                                <li><strong>الخلفية:</strong> شفافة (PNG) أو بيضاء/فاتحة</li>
                                <li><strong>التنسيق:</strong> أفقية (Landscape) - عرض أكبر من الارتفاع</li>
                            </ul>
                        </div>
                        <div class="product-image-preview" data-product="glass_jars" style="margin-top: 10px;">
                            <?php if (!empty($products['glass_jars']['image'])): 
                                $image_id = is_numeric($products['glass_jars']['image']) ? $products['glass_jars']['image'] : 0;
                                if ($image_id) {
                                    $image_url = wp_get_attachment_image_url($image_id, 'medium');
                                    if ($image_url):
                            ?>
                                <img src="<?php echo esc_url($image_url); ?>" style="max-width: 300px; height: auto; display: block;">
                            <?php 
                                    endif;
                                }
                                endif; ?>
                        </div>
                    </td>
                    </tr>
                        <tr>
                    <th><label>الشارة (Badge)</label></th>
                            <td>
                        <input type="text" name="products[glass_jars][badge]" value="<?php echo esc_attr($products['glass_jars']['badge']); ?>" class="regular-text" style="width: 100%;">
                            </td>
                </tr>
                <tr>
                    <th><label>العنوان</label></th>
                            <td>
                        <input type="text" name="products[glass_jars][title]" value="<?php echo esc_attr($products['glass_jars']['title']); ?>" class="regular-text" style="width: 100%;">
                            </td>
                </tr>
                <tr>
                    <th><label>الوصف</label></th>
                            <td>
                        <input type="text" name="products[glass_jars][description]" value="<?php echo esc_attr($products['glass_jars']['description']); ?>" class="regular-text" style="width: 100%;">
                            </td>
                        </tr>
                <tr>
                    <th><label>رابط الزر (اختياري)</label></th>
                    <td>
                        <input type="url" name="products[glass_jars][link]" value="<?php echo esc_attr($products['glass_jars']['link']); ?>" class="regular-text" style="width: 100%;" placeholder="اتركه فارغاً لاستخدام الرابط الافتراضي">
                    </td>
                </tr>
            </table>
        </div>
        
        <!-- Metal Lids Product -->
        <div class="product-item" style="border: 1px solid #ddd; padding: 20px; margin-bottom: 20px; background: #f9f9f9;">
            <h3 style="margin-top: 0;">الأغطية المعدنية</h3>
            
            <table class="form-table">
                <tr>
                    <th><label>الصورة</label></th>
                    <td>
                        <input type="hidden" name="products[metal_lids][image]" class="product-image-id" data-product="metal_lids" value="<?php echo esc_attr($products['metal_lids']['image']); ?>">
                        <button type="button" class="button product-upload-btn" data-product="metal_lids">اختر صورة</button>
                        <button type="button" class="button product-remove-btn" data-product="metal_lids" style="<?php echo empty($products['metal_lids']['image']) ? 'display:none;' : ''; ?>">إزالة</button>
                        <div style="background: #fff3cd; border: 1px solid #ffc107; padding: 12px; margin-top: 15px; border-radius: 4px;">
                            <strong style="color: #856404;">📋 مواصفات الصورة الموصى بها:</strong>
                            <ul style="margin: 8px 0 0 0; padding-right: 20px; color: #856404;">
                                <li><strong>المقاس:</strong> 1200 × 800 بكسل (أو نسبة 3:2)</li>
                                <li><strong>الجودة:</strong> 72-96 DPI (للويب)</li>
                                <li><strong>حجم الملف:</strong> أقل من 500 KB (مضغوط)</li>
                                <li><strong>نوع الصورة:</strong> JPG أو PNG</li>
                                <li><strong>الخلفية:</strong> شفافة (PNG) أو بيضاء/فاتحة</li>
                                <li><strong>التنسيق:</strong> أفقية (Landscape) - عرض أكبر من الارتفاع</li>
                            </ul>
    </div>
                        <div class="product-image-preview" data-product="metal_lids" style="margin-top: 10px;">
                            <?php if (!empty($products['metal_lids']['image'])): 
                                $image_id = is_numeric($products['metal_lids']['image']) ? $products['metal_lids']['image'] : 0;
                                if ($image_id) {
                                    $image_url = wp_get_attachment_image_url($image_id, 'medium');
                                    if ($image_url):
                            ?>
                                <img src="<?php echo esc_url($image_url); ?>" style="max-width: 300px; height: auto; display: block;">
    <?php
                                    endif;
                                }
                                endif; ?>
                        </div>
                    </td>
                </tr>
                <tr>
                    <th><label>الشارة (Badge)</label></th>
                    <td>
                        <input type="text" name="products[metal_lids][badge]" value="<?php echo esc_attr($products['metal_lids']['badge']); ?>" class="regular-text" style="width: 100%;">
                    </td>
                </tr>
                <tr>
                    <th><label>العنوان</label></th>
                    <td>
                        <input type="text" name="products[metal_lids][title]" value="<?php echo esc_attr($products['metal_lids']['title']); ?>" class="regular-text" style="width: 100%;">
                    </td>
                </tr>
                <tr>
                    <th><label>الوصف</label></th>
                    <td>
                        <input type="text" name="products[metal_lids][description]" value="<?php echo esc_attr($products['metal_lids']['description']); ?>" class="regular-text" style="width: 100%;">
                    </td>
                </tr>
                <tr>
                    <th><label>رابط الزر (اختياري)</label></th>
                    <td>
                        <input type="url" name="products[metal_lids][link]" value="<?php echo esc_attr($products['metal_lids']['link']); ?>" class="regular-text" style="width: 100%;" placeholder="اتركه فارغاً لاستخدام الرابط الافتراضي">
                    </td>
                </tr>
            </table>
        </div>
    </div>
    
    <script>
    jQuery(document).ready(function($) {
        var mediaUploader;
        var currentProduct = '';
        
        $('.product-upload-btn').on('click', function(e) {
            e.preventDefault();
            currentProduct = $(this).data('product');
            
            if (mediaUploader) {
                mediaUploader.open();
                return;
            }
            
            mediaUploader = wp.media({
                title: 'اختر صورة',
                button: { text: 'استخدم هذه الصورة' },
                library: { type: 'image' },
                multiple: false
            });
            
            mediaUploader.on('select', function() {
                var attachment = mediaUploader.state().get('selection').first().toJSON();
                $('input.product-image-id[data-product="' + currentProduct + '"]').val(attachment.id);
                $('.product-image-preview[data-product="' + currentProduct + '"]').html('<img src="' + attachment.url + '" style="max-width: 300px; height: auto; display: block;">');
                $('.product-remove-btn[data-product="' + currentProduct + '"]').show();
            });
            
            mediaUploader.open();
        });
        
        $('.product-remove-btn').on('click', function(e) {
            e.preventDefault();
            var product = $(this).data('product');
            $('input.product-image-id[data-product="' + product + '"]').val('');
            $('.product-image-preview[data-product="' + product + '"]').html('');
            $(this).hide();
        });
    });
    </script>
    <?php
}

function save_home_products_meta($post_id)
{
    if (!isset($_POST['home_products_nonce']) || !wp_verify_nonce($_POST['home_products_nonce'], 'save_home_products')) {
        return;
    }
    
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }
    
    if (isset($_POST['products'])) {
        $products = array();
        foreach ($_POST['products'] as $key => $product) {
            $products[$key] = array(
                'image' => sanitize_text_field($product['image']),
                'badge' => sanitize_text_field($product['badge']),
                'title' => sanitize_text_field($product['title']),
                'description' => sanitize_text_field($product['description']),
                'link' => esc_url_raw($product['link'])
            );
        }
        update_post_meta($post_id, '_home_products_data', $products);
    }
}
add_action('save_post', 'save_home_products_meta');

// Jars Products Meta Box has been removed - now using Page Media Meta Box instead
// save_jars_products_meta function has been removed - now using Page Media Meta Box instead

function home_video_callback($post)
{
    wp_nonce_field('save_home_video', 'home_video_nonce');
    $video_path = get_post_meta($post->ID, '_home_video_path', true);
    $video_url = '';
    if ($video_path) {
        $video_url = get_template_directory_uri() . '/assets/' . basename($video_path);
    }
    
    // البحث عن فيديوهات في مجلد assets
    $assets_dir = get_template_directory() . '/assets';
    $video_files = array();
    if (is_dir($assets_dir)) {
        $files = scandir($assets_dir);
        foreach ($files as $file) {
            if ($file === '.' || $file === '..' || is_dir($assets_dir . '/' . $file)) {
                continue;
            }
            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            if (in_array($ext, array('mp4', 'webm', 'ogg', 'ogv', 'mov', 'avi', 'wmv', 'flv', 'mkv', 'm4v'))) {
                $video_files[] = $file;
            }
        }
    }
    ?>
    <div style="background: #d4edda; border: 1px solid #28a745; padding: 15px; margin-bottom: 20px; border-radius: 4px;">
        <strong style="color: #155724;">🎬 مواصفات الفيديو الموصى بها:</strong>
        <ul style="margin: 10px 0 0 0; padding-right: 20px; color: #155724;">
            <li><strong>المقاس (Resolution):</strong> 1920 × 1080 بكسل (Full HD) - الأفضل للويب</li>
            <li><strong>النسبة (Aspect Ratio):</strong> 16:9 (أفقية)</li>
            <li><strong>معدل الإطارات (Frame Rate):</strong> 24-30 fps</li>
            <li><strong>حجم الملف:</strong> أقل من 50 MB (للتحميل السريع)</li>
            <li><strong>نوع الملف:</strong> MP4 (الأفضل والأكثر توافقاً)</li>
            <li><strong>التنسيق (Codec):</strong> H.264 (للتوافق مع جميع المتصفحات)</li>
            <li><strong>الصوت:</strong> AAC أو MP3 (اختياري)</li>
            <li><strong>المدة:</strong> 30 ثانية إلى 2 دقيقة (مثالية للويب)</li>
        </ul>
        <p style="margin: 10px 0 0 0; color: #155724; font-weight: bold;">
            💡 نصيحة: استخدم أدوات ضغط الفيديو مثل HandBrake أو Online Video Compressor لتقليل حجم الملف مع الحفاظ على الجودة.
        </p>
    </div>
    
    <table class="form-table">
        <tr>
            <th><label for="home_video_path">اختر فيديو من مجلد assets</label></th>
            <td>
                <select id="home_video_path" name="home_video_path" class="regular-text" style="width: 100%; max-width: 600px;">
                    <option value="">-- اختر فيديو --</option>
                    <?php foreach ($video_files as $file): ?>
                        <option value="<?php echo esc_attr($file); ?>" <?php selected($video_path, $file); ?>>
                            <?php echo esc_html($file); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if ($video_path && $video_url): ?>
                    <div style="margin-top: 10px;">
                        <video controls style="max-width: 100%; height: auto; max-height: 300px;">
                            <source src="<?php echo esc_url($video_url); ?>" type="video/mp4">
                            المتصفح لا يدعم تشغيل الفيديو.
                        </video>
                        <p style="margin-top: 5px; color: #666;">
                            <strong>المسار:</strong> assets/<?php echo esc_html($video_path); ?>
                        </p>
                                    </div>
                                <?php endif; ?>
                <p class="description">
                    اختر فيديو من القائمة أعلاه. الفيديوهات يجب أن تكون في مجلد <code>wp-content/themes/easypack/assets/</code>
                </p>
                            </td>
                        </tr>
            </table>
    <script>
    jQuery(document).ready(function($) {
        var mediaUploader;
        
        $('#home_video_upload_btn').on('click', function(e) {
            e.preventDefault();
            
            if (mediaUploader) {
                mediaUploader.open();
                return;
            }
            
            mediaUploader = wp.media({
                title: 'اختر فيديو',
                button: {
                    text: 'استخدم هذا الفيديو'
                },
                library: {
                    type: 'video'
                },
                multiple: false
            });
            
            mediaUploader.on('select', function() {
                var attachment = mediaUploader.state().get('selection').first().toJSON();
                $('#home_video_id').val(attachment.id);
                $('#home_video_url_display').val(attachment.url);
                $('#home_video_remove_btn').show();
                
                // إعادة تحميل الصفحة لعرض الفيديو
                location.reload();
            });
            
            mediaUploader.open();
        });
        
        $('#home_video_remove_btn').on('click', function(e) {
            e.preventDefault();
            $('#home_video_id').val('');
            $('#home_video_url_display').val('');
            $(this).hide();
            $('video').parent().remove();
        });
    });
    </script>
    <?php
}

function save_home_video_meta($post_id)
{
    if (!isset($_POST['home_video_nonce']) || !wp_verify_nonce($_POST['home_video_nonce'], 'save_home_video')) {
        return;
    }

    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    // التحقق من أن هذه الصفحة تستخدم template page-home.php
    $template = get_post_meta($post_id, '_wp_page_template', true);
    if ($template !== 'page-home.php') {
        return;
    }

    if (isset($_POST['home_video_path']) && !empty($_POST['home_video_path'])) {
        $video_path = sanitize_file_name($_POST['home_video_path']);
        $assets_dir = get_template_directory() . '/assets';
        $full_path = $assets_dir . '/' . $video_path;
        
        // التحقق من وجود الملف
        if (file_exists($full_path)) {
            update_post_meta($post_id, '_home_video_path', $video_path);
        }
    } else {
        delete_post_meta($post_id, '_home_video_path');
    }
}
add_action('save_post', 'save_home_video_meta');

// إضافة أنواع ملفات الفيديو المسموح بها
function allow_video_upload_mime_types($mimes)
{
    // إضافة جميع أنواع الفيديو الشائعة
    $mimes['mp4'] = 'video/mp4';
    $mimes['m4v'] = 'video/mp4';
    $mimes['webm'] = 'video/webm';
    $mimes['ogg'] = 'video/ogg';
    $mimes['ogv'] = 'video/ogg';
    $mimes['mov'] = 'video/quicktime';
    $mimes['avi'] = 'video/x-msvideo';
    $mimes['wmv'] = 'video/x-ms-wmv';
    $mimes['flv'] = 'video/x-flv';
    $mimes['mkv'] = 'video/x-matroska';
    $mimes['3gp'] = 'video/3gpp';
    $mimes['3g2'] = 'video/3gpp2';
    return $mimes;
}
add_filter('upload_mimes', 'allow_video_upload_mime_types', 1, 1);

// إزالة قيود الأنواع الملفات للفيديوهات
function allow_all_video_types($data, $file, $filename, $mimes)
{
    $wp_filetype = wp_check_filetype($filename, $mimes);
    
    $ext = $wp_filetype['ext'];
    $type = $wp_filetype['type'];
    
    // إذا كان الملف فيديو
    if (in_array($ext, array('mp4', 'm4v', 'webm', 'ogg', 'ogv', 'mov', 'avi', 'wmv', 'flv', 'mkv', '3gp', '3g2'))) {
        $data['ext'] = $ext;
        $data['type'] = $type ? $type : 'video/' . $ext;
    }
    
    return $data;
}
add_filter('wp_check_filetype_and_ext', 'allow_all_video_types', 10, 4);

// إزالة قيود حجم الملفات للفيديوهات
function allow_large_video_uploads($file)
{
    $filetype = wp_check_filetype($file['name']);
    $video_extensions = array('mp4', 'm4v', 'webm', 'ogg', 'ogv', 'mov', 'avi', 'wmv', 'flv', 'mkv', '3gp', '3g2');
    if (in_array(strtolower($filetype['ext']), $video_extensions)) {
        $file['error'] = 0; // إزالة أي أخطاء متعلقة بالحجم
    }
    return $file;
}
add_filter('wp_handle_upload_prefilter', 'allow_large_video_uploads');

// السماح بجميع أنواع الفيديو بغض النظر عن القيود
function force_allow_video_uploads($caps, $cap, $user_id, $args)
{
    if ($cap === 'upload_files') {
        $caps['upload_files'] = true;
    }
    return $caps;
}
add_filter('user_has_cap', 'force_allow_video_uploads', 10, 4);

// تجاوز فحص نوع الملف للفيديوهات
function override_filetype_check($file, $filename, $mimes)
{
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    $video_extensions = array('mp4', 'm4v', 'webm', 'ogg', 'ogv', 'mov', 'avi', 'wmv', 'flv', 'mkv', '3gp', '3g2');
    
    if (in_array($ext, $video_extensions)) {
        $file['ext'] = $ext;
        $file['type'] = 'video/' . $ext;
    }
    
    return $file;
}
add_filter('wp_check_filetype_and_ext', 'override_filetype_check', 10, 4);

// إزالة قيود رفع الفيديو تماماً
function remove_video_upload_restrictions($file)
{
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $video_extensions = array('mp4', 'm4v', 'webm', 'ogg', 'ogv', 'mov', 'avi', 'wmv', 'flv', 'mkv', '3gp', '3g2');
    
    if (in_array($ext, $video_extensions)) {
        // إزالة أي أخطاء
        unset($file['error']);
        $file['error'] = 0;
    }
    
    return $file;
}
add_filter('wp_handle_upload_prefilter', 'remove_video_upload_restrictions', 999);

// تحميل scripts في admin area لتحسين رفع الملفات
function enqueue_admin_video_upload_scripts($hook)
{
    global $post;
    if ($hook == 'post.php' || $hook == 'post-new.php') {
        if ($post && get_post_meta($post->ID, '_wp_page_template', true) === 'page-home.php') {
            wp_enqueue_media();
            wp_add_inline_script('jquery', '
                jQuery(document).ready(function($) {
                    // زيادة timeout للرفع
                    if (typeof wp !== "undefined" && wp.media) {
                        wp.media.controller.Uploader.prototype.options = {
                            ...wp.media.controller.Uploader.prototype.options,
                            chunk_size: 5 * 1024 * 1024, // 5MB chunks
                            max_retries: 3,
                            timeout: 600000 // 10 minutes
                        };
                    }
                });
            ');
        }
    }
}
add_action('admin_enqueue_scripts', 'enqueue_admin_video_upload_scripts');

/********************************************
 * زيادة حد رفع الملفات للفيديو
 ********************************************/
function increase_upload_limit_for_videos()
{
    // زيادة حد رفع الملفات إلى 1GB
    @ini_set('upload_max_filesize', '1024M');
    @ini_set('post_max_size', '1024M');
    @ini_set('max_execution_time', '600');
    @ini_set('max_input_time', '600');
    @ini_set('memory_limit', '512M');
}
add_action('admin_init', 'increase_upload_limit_for_videos');
add_action('wp_ajax_upload-attachment', 'increase_upload_limit_for_videos', 1);

// زيادة حد رفع الملفات في WordPress
function custom_upload_size_limit()
{
    return 1024 * 1024 * 1024; // 1GB
}
add_filter('upload_size_limit', 'custom_upload_size_limit');

// زيادة timeout للرفع
function increase_upload_timeout($timeout)
{
    return 600; // 10 minutes
}
add_filter('upload_timeout', 'increase_upload_timeout');

// إضافة chunk upload support للفيديوهات الكبيرة
function enable_chunk_upload($chunk_size)
{
    return 5 * 1024 * 1024; // 5MB chunks
}
add_filter('plupload_default_settings', function($settings) {
    $settings['chunk_size'] = 5 * 1024 * 1024; // 5MB
    $settings['max_retries'] = 3;
    return $settings;
});





/****************
 * ✅ Cart functionality now handled by utils.js
 * All pages use unified EasyPack.Cart utilities
 * cart.js removed - functionality consolidated
 ****************/


/****************
 * ✅ AJAX handler لإرسال طلبات السلة عبر الإيميل
 ****************/
function easy_pack_handle_order()
{
    check_ajax_referer('easy_pack_order_nonce', 'nonce');

    $items = isset($_POST['items']) ? $_POST['items'] : array();
    $name = isset($_POST['customer_name']) ? sanitize_text_field($_POST['customer_name']) : '';
    $phone = isset($_POST['customer_phone']) ? sanitize_text_field($_POST['customer_phone']) : '';
    $address = isset($_POST['customer_address']) ? sanitize_text_field($_POST['customer_address']) : '';
    $notes = isset($_POST['customer_notes']) ? sanitize_textarea_field($_POST['customer_notes']) : '';

    $to = get_option('admin_email');
    $subject = "طلب جديد من الموقع - Easy Pack";
    $body = "<h2>طلب جديد</h2>";
    $body .= "<p><strong>الاسم:</strong> {$name}<br>";
    $body .= "<strong>الهاتف:</strong> {$phone}<br>";
    if ($address)
        $body .= "<strong>العنوان:</strong> {$address}<br>";
    if ($notes)
        $body .= "<strong>ملاحظات:</strong> {$notes}<br>";
    $body .= "</p>";
    $body .= "<h3>المنتجات:</h3><ul>";
    if (is_array($items)) {
        foreach ($items as $it) {
            $title = isset($it['title']) ? esc_html($it['title']) : '';
            $qty = isset($it['qty']) ? intval($it['qty']) : 0;
            $body .= "<li>{$title} × {$qty}</li>";
        }
    }
    $body .= "</ul>";

    $headers = array('Content-Type: text/html; charset=UTF-8');

    $sent = wp_mail($to, $subject, $body, $headers);

    if ($sent) {
        wp_send_json_success(array('message' => 'Email sent'));
    } else {
        wp_send_json_error(array('message' => 'Email failed'));
    }
}
add_action('wp_ajax_easy_pack_send_order', 'easy_pack_handle_order');
add_action('wp_ajax_nopriv_easy_pack_send_order', 'easy_pack_handle_order');

/**
 * ============================================
 * ✅ SEO - Meta Tags & Structured Data
 * ============================================
 * يستهدف كلمات: برطمانات، أغطية زجاجية، تعبئة وتغليف، مصر
 */

/**
 * SEO data per page template
 */
function ep_get_seo_data() {
    $site_name = 'Easy Pack';
    $base_title = 'Easy Pack - برطمانات وأغطية زجاجية عالية الجودة';

    $pages = array(
        'front_page' => array(
            'title'       => 'Easy Pack | برطمانات وأغطية زجاجية للبيع في مصر',
            'description' => 'Easy Pack - شركة متخصصة في تصنيع وتوريد البرطمانات والأغطية الزجاجية عالية الجودة. برطمانات عسل، مربى، مخللات، زيت زيتون، مستحضرات تجميل. توصيل لجميع محافظات مصر.',
            'keywords'    => 'برطمانات زجاجية, برطمانات للبيع, برطمانات عسل, برطمانات مربى, برطمانات مخللات, أغطية زجاجية, تعبئة وتغليف, برطمانات مصر, Easy Pack',
        ),
        'jars' => array(
            'title'       => 'برطمانات زجاجية بالجملة | Easy Pack مصر',
            'description' => 'تشكيلة واسعة من البرطمانات الزجاجية بأحجام مختلفة: 30مل حتى 1050مل. برطمانات عسل، مربى، مخللات، زيت زيتون، عصائر، جبن. جودة ISO - توصيل لجميع محافظات مصر.',
            'keywords'    => 'برطمانات زجاجية, برطمانات بالجملة, برطمانات عسل, برطمانات مربى, برطمانات مخللات, برطمانات زيت زيتون, برطمانات عصير, برطمانات جبن, برطمانات مصر, Easy Pack',
        ),
        'covers-selection' => array(
            'title'       => 'أغطية برطمانات زجاجية | Easy Pack مصر',
            'description' => 'أغطية معدنية للبرطمانات الزجاجية بأحجام 43mm حتى 82mm. أغطية بزر أمان وبدون زر. جودة عالية وأسعار تنافسية.',
            'keywords'    => 'أغطية برطمانات, أغطية زجاجية, أغطية معدنية, أغطية بزر أمان, تعبئة وتغليف, Easy Pack',
        ),
        'buttoned-cover' => array(
            'title'       => 'أغطية بزر أمان للبرطمانات | Easy Pack',
            'description' => 'أغطية معدنية بزر أمان للبرطمانات الزجاجية. متوفرة بأحجام 43mm, 48mm, 53mm, 63mm, 82mm. ضمان الجودة وسلامة المنتج.',
            'keywords'    => 'أغطية بزر أمان, أغطية برطمانات, أغطية معدنية, تعبئة وتغليف, Easy Pack',
        ),
        'without-rts-button' => array(
            'title'       => 'أغطية بدون زر أمان للبرطمانات | Easy Pack',
            'description' => 'أغطية معدنية بدون زر أمان للبرطمانات الزجاجية. متوفرة بأحجام متعددة وألوان مختلفة.',
            'keywords'    => 'أغطية بدون زر, أغطية برطمانات, أغطية معدنية, تعبئة وتغليف, Easy Pack',
        ),
        'about' => array(
            'title'       => 'من نحن | Easy Pack - مصنع برطمانات زجاجية مصر',
            'description' => 'Easy Pack شركة مصرية رائدة في تصنيع وتوريد البرطمانات والأغطية الزجاجية منذ 2010. خبرة 15+ عاماً، شهادة ISO 9001، أكثر من 100 عميل في مصر والشرق الأوسط.',
            'keywords'    => 'Easy Pack, مصنع برطمانات, برطمانات زجاجية مصر, تعبئة وتغليف, من نحن',
        ),
        'contact-us' => array(
            'title'       => 'تواصل معنا | Easy Pack - برطمانات زجاجية مصر',
            'description' => 'تواصل مع Easy Pack للاستفسار عن البرطمانات والأغطية الزجاجية. اتصل بنا أو راسلنا على واتساب. سنديون - قليوب، مصر.',
            'keywords'    => 'تواصل Easy Pack, برطمانات زجاجية, طلب عرض سعر, Easy Pack مصر',
        ),
        'images-catalog' => array(
            'title'       => 'كتالوج البرطمانات والأغطية الزجاجية | Easy Pack',
            'description' => 'تصفح كتالوج Easy Pack الكامل للبرطمانات والأغطية الزجاجية. برطمانات عسل، مربى، مخللات، زيت زيتون، عصائر، مستحضرات تجميل.',
            'keywords'    => 'كتالوج برطمانات, برطمانات زجاجية, أغطية زجاجية, Easy Pack كتالوج',
        ),
    );

    // Detect current page
    if (is_front_page() || is_page_template('page-home.php')) {
        return $pages['front_page'];
    }
    foreach (array('jars', 'covers-selection', 'buttoned-cover', 'without-rts-button', 'about', 'contact-us', 'images-catalog') as $slug) {
        if (is_page($slug) || is_page_template('page-' . $slug . '.php')) {
            return $pages[$slug];
        }
    }

    // Default fallback
    return array(
        'title'       => $base_title,
        'description' => 'Easy Pack - برطمانات وأغطية زجاجية عالية الجودة في مصر.',
        'keywords'    => 'برطمانات زجاجية, أغطية زجاجية, تعبئة وتغليف, Easy Pack, مصر',
    );
}

/**
 * Output SEO meta tags in <head>
 */
function ep_output_seo_meta() {
    $seo    = ep_get_seo_data();
    $url    = esc_url((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']);
    $logo   = get_template_directory_uri() . '/assets/images/logo.jpeg';

    // Canonical
    echo '<link rel="canonical" href="' . $url . '" />' . "\n";

    // Meta description & keywords
    echo '<meta name="description" content="' . esc_attr($seo['description']) . '" />' . "\n";
    echo '<meta name="keywords" content="' . esc_attr($seo['keywords']) . '" />' . "\n";
    echo '<meta name="robots" content="index, follow" />' . "\n";
    echo '<meta name="author" content="Easy Pack" />' . "\n";

    // Open Graph
    echo '<meta property="og:type" content="website" />' . "\n";
    echo '<meta property="og:title" content="' . esc_attr($seo['title']) . '" />' . "\n";
    echo '<meta property="og:description" content="' . esc_attr($seo['description']) . '" />' . "\n";
    echo '<meta property="og:url" content="' . $url . '" />' . "\n";
    echo '<meta property="og:image" content="' . esc_url($logo) . '" />' . "\n";
    echo '<meta property="og:site_name" content="Easy Pack" />' . "\n";
    echo '<meta property="og:locale" content="ar_EG" />' . "\n";

    // Twitter Card
    echo '<meta name="twitter:card" content="summary_large_image" />' . "\n";
    echo '<meta name="twitter:title" content="' . esc_attr($seo['title']) . '" />' . "\n";
    echo '<meta name="twitter:description" content="' . esc_attr($seo['description']) . '" />' . "\n";
    echo '<meta name="twitter:image" content="' . esc_url($logo) . '" />' . "\n";
}
add_action('wp_head', 'ep_output_seo_meta', 1);

/**
 * Override <title> tag with SEO-optimized title
 */
function ep_seo_title($title) {
    if (is_admin()) return $title;
    $seo = ep_get_seo_data();
    return $seo['title'];
}
add_filter('pre_get_document_title', 'ep_seo_title');

/**
 * Output LocalBusiness + Product Schema.org structured data
 */
function ep_output_schema() {
    // LocalBusiness schema - on all pages
    $local_business = array(
        '@context'        => 'https://schema.org',
        '@type'           => 'LocalBusiness',
        'name'            => 'Easy Pack',
        'description'     => 'شركة متخصصة في تصنيع وتوريد البرطمانات والأغطية الزجاجية عالية الجودة في مصر',
        'url'             => home_url('/'),
        'logo'            => get_template_directory_uri() . '/assets/images/logo.jpeg',
        'telephone'       => ep_contact_phone_tel(),
        'email'           => ep_quote_recipient_email(),
        'address'         => array(
            '@type'           => 'PostalAddress',
            'streetAddress'   => 'سنديون - قليوب، طريق مصر اسكندريه الزراعي',
            'addressLocality' => 'قليوب',
            'addressRegion'   => 'القليوبية',
            'addressCountry'  => 'EG',
        ),
        'geo' => array(
            '@type'     => 'GeoCoordinates',
            'latitude'  => '30.2525278',
            'longitude' => '31.2127222',
        ),
        'openingHoursSpecification' => array(
            array(
                '@type'     => 'OpeningHoursSpecification',
                'dayOfWeek' => array('Saturday','Sunday','Monday','Tuesday','Wednesday','Thursday'),
                'opens'     => '09:00',
                'closes'    => '18:00',
            ),
        ),
        'sameAs' => array(
            'https://www.facebook.com/easypack10',
        ),
        'priceRange'      => '$$',
        'currenciesAccepted' => 'EGP',
        'paymentAccepted' => 'Cash, Bank Transfer',
        'areaServed'      => 'Egypt',
    );
    echo '<script type="application/ld+json">' . wp_json_encode($local_business, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>' . "\n";

    // Product catalog schema - on jars/catalog pages
    if (is_page('jars') || is_page_template('page-jars.php') ||
        is_page('images-catalog') || is_page_template('page-images-catalog.php')) {

        $product_schema = array(
            '@context'    => 'https://schema.org',
            '@type'       => 'ItemList',
            'name'        => 'برطمانات زجاجية - Easy Pack',
            'description' => 'تشكيلة برطمانات زجاجية بأحجام مختلفة للصناعات الغذائية والتجميلية',
            'url'         => home_url('/jars'),
            'itemListElement' => array(
                array('@type' => 'ListItem', 'position' => 1, 'name' => 'برطمانات عسل زجاجية'),
                array('@type' => 'ListItem', 'position' => 2, 'name' => 'برطمانات مربى زجاجية'),
                array('@type' => 'ListItem', 'position' => 3, 'name' => 'برطمانات مخللات زجاجية'),
                array('@type' => 'ListItem', 'position' => 4, 'name' => 'برطمانات زيت زيتون'),
                array('@type' => 'ListItem', 'position' => 5, 'name' => 'برطمانات عصائر زجاجية'),
                array('@type' => 'ListItem', 'position' => 6, 'name' => 'برطمانات مستحضرات تجميل'),
            ),
        );
        echo '<script type="application/ld+json">' . wp_json_encode($product_schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>' . "\n";
    }
}
add_action('wp_head', 'ep_output_schema', 2);
