<?php
/**
 * Template Name: Buttoned Cover – Product Gallery
 *
 * كتالوج الأغطية بزر أمان (Safety Button)
 * صفحة عرض المنتجات مع إمكانية البحث والفلترة والإضافة للسلة
 */

get_header();

// ============================================
// Get Product Images - Folder-Based System
// ============================================
$page_id = get_the_ID();
$buttoned_images = array();

// Load images from size-based folder structure
$base_folder = 'Buttoned cover';
$base_dir = get_template_directory() . '/assets/images/' . $base_folder . '/';
$base_uri = get_template_directory_uri() . '/assets/images/';
$folder_encoded = rawurlencode($base_folder);

// DEBUG: Output base directory
echo "<!-- DEBUG: Base Dir = " . $base_dir . " -->";
echo "<!-- DEBUG: Template Dir = " . get_template_directory() . " -->";

// Available product sizes (in order: largest to smallest)
$available_sizes = array('82mm', '63mm', '53mm', '48mm', '43mm', '38mm', '33mm', '28mm');

// Scan each size folder for images
foreach ($available_sizes as $size) {
    $size_dir = $base_dir . $size . '/';
    
    // DEBUG: Check each folder
    echo "<!-- DEBUG: Checking " . $size_dir . " exists: " . (is_dir($size_dir) ? 'YES' : 'NO') . " -->";
    
    // Check if size folder exists
    if (!is_dir($size_dir)) {
        continue;
    }
    
    // Get all image files from this size folder
    $image_files = glob($size_dir . '*.{png,jpg,jpeg,PNG,JPG,JPEG}', GLOB_BRACE);
    
    // DEBUG: Output file count
    echo "<!-- DEBUG: " . $size . " folder has " . (is_array($image_files) ? count($image_files) : 0) . " files -->";
    
    if (!is_array($image_files) || empty($image_files)) {
        continue;
    }
    
    // Sort files naturally (1, 2, 10 instead of 1, 10, 2)
    sort($image_files, SORT_NATURAL | SORT_FLAG_CASE);
    
    // Process each image file
    foreach ($image_files as $file_path) {
        $filename = basename($file_path);
        $name_without_ext = pathinfo($filename, PATHINFO_FILENAME);
        
        // Build image data
        $buttoned_images[] = array(
            'url' => $base_uri . $folder_encoded . '/' . rawurlencode($size) . '/' . rawurlencode($filename),
            'name' => $size . '-' . $name_without_ext,
            'alt' => str_replace(array('-', '_'), ' ', $name_without_ext),
            'size' => $size  // CRITICAL: Used for grouping into carousel cards
        );
    }
}

// DEBUG: Output total images loaded from folders
echo "<!-- DEBUG: Total images from folders = " . count($buttoned_images) . " -->";

// TEMPORARILY DISABLED: Meta Box fallback (for testing)
/*
if (empty($buttoned_images) && $page_id && function_exists('ep_get_page_media')) {
    $page_media = ep_get_page_media($page_id);
    if (!empty($page_media) && is_array($page_media)) {
        foreach ($page_media as $media) {
            if (isset($media['type']) && $media['type'] === 'image') {
                if (function_exists('ep_get_page_media_url')) {
                    $url = ep_get_page_media_url($media);
                    if ($url) {
                        $buttoned_images[] = array(
                            'url' => $url,
                            'name' => !empty($media['title']) ? $media['title'] : 'صورة',
                            'alt' => !empty($media['alt']) ? $media['alt'] : (!empty($media['title']) ? $media['title'] : 'صورة')
                        );
                    }
                }
            }
        }
    }
}
*/

$total_products = count($buttoned_images);

// ============================================
// Get URLs
// ============================================
$jars_page_url = function_exists('ep_get_jars_url') ? ep_get_jars_url() : home_url('/jars');
$catalog_url = function_exists('ep_get_catalog_url') ? ep_get_catalog_url() : home_url('/images-catalog');
?>

<script>
// Pass PHP data to JavaScript
window.buttonedCoverConfig = {
    jarsUrl: '<?php echo esc_js($jars_page_url); ?>',
    catalogUrl: '<?php echo esc_js($catalog_url); ?>'
};
</script>

<main class="product-gallery-page" dir="rtl">
    <!-- ============================================
         Hero Section
         ============================================ -->
    <section class="pg-hero-section ep-animate-on-scroll">
        <div class="pg-hero-container">
            <div class="pg-hero-content">
                <div class="pg-hero-badge">منتجاتنا</div>
                <h1 class="pg-hero-title">أغطية Safety Button</h1>
                <p class="pg-hero-description">أغطية معدنية عالية الجودة بزر أمان - للمنتجات الحساسة وبمعايير أوروبية</p>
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

    <!-- ============================================
         Filters Section
         ============================================ -->
    <section class="pg-filters-section">
        <div class="pg-filters-container">
            <div class="pg-filters-content">
                <!-- Search Input -->
                <div class="pg-search-wrapper">
                    <i class="fas fa-search pg-search-icon"></i>
                    <input type="text" 
                           id="buttoned-search-input" 
                           class="pg-search-input" 
                           placeholder="ابحث عن منتج...">
                </div>
                
                <!-- Product Count & View Toggle -->
                <div class="pg-filters-actions">
                    <span class="pg-product-count" id="buttoned-product-count"><?php echo $total_products; ?> منتج</span>
                    <div class="pg-view-toggle">
                        <button class="pg-view-btn pg-view-btn-active" 
                                id="buttoned-grid-view-btn" 
                                aria-label="عرض الشبكة">
                            <i class="fas fa-th"></i>
                        </button>
                        <button class="pg-view-btn" 
                                id="buttoned-list-view-btn" 
                                aria-label="عرض القائمة">
                            <i class="fas fa-list"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ============================================
         Color & Size Filters Section
         ============================================ -->
    <?php
    // Collect all available sizes from products
    $available_sizes = array();
    $filters_data = get_post_meta($page_id, '_ep_product_filters', true);
    if (!is_array($filters_data)) {
        $filters_data = array();
    }
    
    foreach ($buttoned_images as $index => $image) {
        $product_key = !empty($image['name']) ? sanitize_key($image['name']) : 'product-' . $index;
        
        // Get size
        $size = '';
        if (!empty($filters_data[$product_key]['size'])) {
            $size = $filters_data[$product_key]['size'];
        } else {
            $size = preg_match('/(\d+)mm/i', $image['name'], $matches) 
                ? $matches[1] . 'mm' 
                : (preg_match('/(\d+)/', $image['name'], $m) ? $m[1] . 'mm' : '');
        }
        if (!empty($size) && !in_array($size, $available_sizes)) {
            $available_sizes[] = $size;
        }
    }
    
    // Sort sizes numerically
    usort($available_sizes, function($a, $b) {
        $a_num = intval(preg_replace('/[^0-9]/', '', $a));
        $b_num = intval(preg_replace('/[^0-9]/', '', $b));
        return $b_num - $a_num; // Descending order
    });
    
    // Get URLs
    $covers_selection_url = function_exists('ep_find_page_url_by_template')
        ? ep_find_page_url_by_template('page-covers-selection.php')
        : home_url('/covers-selection');
    ?>
    <div class="jars-advanced-filters-section ep-animate-on-scroll">
        <div class="jars-advanced-filters-container">
            <div class="jars-advanced-filters-content">
                <!-- Product Count -->
                <div class="jars-advanced-filter-group">
                    <span class="jars-advanced-product-count" id="buttoned-advanced-product-count">
                        <i class="fas fa-box" style="margin-left: 8px; color: var(--color-purple-600);"></i>
                        <?php echo esc_html($total_products); ?> منتج
                    </span>
                </div>

                <!-- Size Filter (Diameter) -->
                <?php if (!empty($available_sizes)): ?>
                <div class="jars-advanced-filter-group">
                    <label class="jars-advanced-filter-label">
                        <i class="fas fa-ruler-horizontal" style="margin-left: 5px;"></i>
                        المقاس
                    </label>
                    <div class="jars-size-filter">
                        <button class="jars-size-filter-btn jars-size-filter-btn-active" data-size="all" type="button">
                            <i class="fas fa-list" style="margin-left: 5px;"></i>
                            جميع المقاسات
                        </button>
                        <div class="jars-size-buttons">
                            <?php foreach ($available_sizes as $size): ?>
                                <button class="jars-size-btn" 
                                        data-size="<?php echo esc_attr($size); ?>" 
                                        type="button"
                                        title="فلترة حسب المقاس <?php echo esc_attr($size); ?>">
                                    <?php echo esc_html($size); ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Navigation Links -->
                <div class="jars-advanced-filter-group jars-advanced-filter-nav">
                    <a href="<?php echo esc_url($covers_selection_url); ?>" class="jars-nav-link jars-nav-link-back">
                        <i class="fas fa-arrow-right"></i>
                        <span>العودة للفئات</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- ============================================
         Products Grid
         ============================================ -->
    <section class="pg-products-section">
        <div class="pg-products-container">
            <div class="pg-products-grid" id="buttoned-products-grid">
                <?php 
                // Get filters data from Meta Box
                $filters_data = get_post_meta($page_id, '_ep_product_filters', true);
                if (!is_array($filters_data)) {
                    $filters_data = array();
                }
                
                // Group images by size
                $products_by_size = array();
                foreach ($buttoned_images as $index => $image) {
                    // Get size - prioritize the 'size' field from folder structure
                    if (!empty($image['size'])) {
                        $size = $image['size'];
                    } else {
                        // Fallback: extract from name or Meta Box
                        $product_key = !empty($image['name']) ? sanitize_key($image['name']) : 'product-' . $index;
                        if (!empty($filters_data[$product_key]['size'])) {
                            $size = $filters_data[$product_key]['size'];
                        } else {
                            $size = preg_match('/(\d+)mm/i', $image['name'], $matches) 
                                ? $matches[1] . 'mm' 
                                : (preg_match('/(\d+)/', $image['name'], $m) ? $m[1] . 'mm' : 'other');
                        }
                    }
                    
                    if (!isset($products_by_size[$size])) {
                        $products_by_size[$size] = array();
                    }
                    
                    $products_by_size[$size][] = $image;
                }
                
                // Sort sizes numerically
                uksort($products_by_size, function($a, $b) {
                    $a_num = intval(preg_replace('/[^0-9]/', '', $a));
                    $b_num = intval(preg_replace('/[^0-9]/', '', $b));
                    return $b_num - $a_num;
                });
                
                // Render one card per size with carousel
                $card_index = 0;
                foreach ($products_by_size as $size => $images): 
                    $product_id = 'buttoned-' . sanitize_key($size);
                    $image_count = count($images);
                    
                    // Get colors from first image
                    $first_image = $images[0];
                    $product_key = !empty($first_image['name']) ? sanitize_key($first_image['name']) : 'product-0';
                    
                    if (!empty($filters_data[$product_key]['colors']) && is_array($filters_data[$product_key]['colors'])) {
                        $colors = $filters_data[$product_key]['colors'];
                    } else {
                        $color_sets = array(
                            array('#D1D5DB', '#FFFFFF', '#000000', '#FCD34D'),
                            array('#000000', '#FCD34D'),
                            array('#FFFFFF', '#000000', '#FCD34D'),
                            array('#D1D5DB', '#000000', '#FCD34D'),
                        );
                        $colors = $color_sets[$card_index % count($color_sets)];
                    }
                    
                    $colors_string = implode(',', array_map(function($color) {
                        return strtolower(str_replace('#', '', $color));
                    }, $colors));
                ?>
                    <div class="pg-product-card ep-animate-on-scroll" 
                         data-name="<?php echo esc_attr(strtolower($size)); ?>"
                         data-size="<?php echo esc_attr($size); ?>"
                         data-colors="<?php echo esc_attr($colors_string); ?>">
                        <!-- Product Image Carousel -->
                        <div class="pg-product-image-wrapper pg-product-carousel">
                            <div class="pg-carousel-container">
                                <?php foreach ($images as $img_idx => $image): ?>
                                    <div class="pg-carousel-slide <?php echo $img_idx === 0 ? 'pg-carousel-slide-active' : ''; ?>"
                                         data-product-id="<?php echo esc_attr($product_id); ?>" 
                                         data-product-name="<?php echo esc_attr($image['alt']); ?>" 
                                         data-product-image="<?php echo esc_url($image['url']); ?>"
                                         data-product-size="<?php echo esc_attr($size); ?>"
                                         style="cursor: pointer;">
                                        <img src="<?php echo esc_url($image['url']); ?>" 
                                             alt="<?php echo esc_attr($image['alt']); ?>" 
                                             class="pg-product-image"
                                             loading="<?php echo ($card_index === 0 && $img_idx === 0) ? 'eager' : 'lazy'; ?>"
                                             <?php echo ($card_index === 0 && $img_idx === 0) ? 'fetchpriority="high"' : ''; ?>>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <!-- Carousel Navigation Dots -->
                            <div class="pg-product-dots">
                                <?php for ($i = 0; $i < $image_count; $i++): ?>
                                    <span class="pg-product-dot <?php echo $i === 0 ? 'pg-product-dot-active' : ''; ?>" 
                                          data-slide-index="<?php echo $i; ?>"></span>
                                <?php endfor; ?>
                            </div>
                        </div>
                        
                        <!-- Product Info -->
                        <div class="pg-product-info">
                            <!-- Size Button -->
                            <button class="pg-product-size-btn add-to-cart-btn" 
                                    data-product-id="<?php echo esc_attr($product_id); ?>" 
                                    data-product-name="<?php echo esc_attr($first_image['alt']); ?>" 
                                    data-product-image="<?php echo esc_url($first_image['url']); ?>"
                                    data-product-size="<?php echo esc_attr($size); ?>">
                                <?php echo esc_html($size); ?>
                            </button>
                            
                            <!-- Color Swatches -->
                            <div class="pg-product-colors">
                                <?php foreach ($colors as $color_idx => $color): ?>
                                    <button class="pg-color-swatch <?php echo $color_idx === 0 ? 'pg-color-swatch-selected' : ''; ?>" 
                                            style="background-color: <?php echo esc_attr($color); ?>;"
                                            aria-label="Color swatch">
                                    </button>
                                <?php endforeach; ?>
                            </div>
                            
                            <!-- View and Add Button -->
                            <button class="pg-product-view-btn open-product-modal-btn" 
                                    data-product-id="<?php echo esc_attr($product_id); ?>" 
                                    data-product-name="<?php echo esc_attr($first_image['alt']); ?>" 
                                    data-product-image="<?php echo esc_url($first_image['url']); ?>"
                                    data-product-size="<?php echo esc_attr($size); ?>">
                                <span>عرض وإضافة</span>
                                <i class="fas fa-plus"></i>
                            </button>
                        </div>
                    </div>
                <?php 
                    $card_index++;
                endforeach; 
                ?>
            </div>
        </div>
    </section>

    <!-- ============================================
         Product Modal
         ============================================ -->
    <div id="buttoned-product-modal" class="pg-modal-overlay" style="display: none;">
        <div class="pg-modal-container" dir="rtl">
            <!-- Modal Header -->
            <div class="pg-modal-header">
                <div class="pg-modal-header-content">
                    <h2 id="buttoned-modal-product-title" class="pg-modal-title"></h2>
                    <button id="buttoned-close-modal" class="pg-modal-close-btn" aria-label="إغلاق">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
            
            <!-- Modal Content -->
            <div class="pg-modal-content">
                <div class="pg-modal-grid">
                    <!-- Product Image Section -->
                    <div class="pg-modal-image-section">
                        <div class="pg-modal-image-wrapper">
                            <img id="buttoned-modal-product-image" src="" alt="" class="pg-modal-image">
                            <div class="pg-modal-size-badge" id="buttoned-modal-image-size-badge"></div>
                        </div>
                    </div>
                    
                    <!-- Product Info Section -->
                    <div class="pg-modal-info-section">
                        <!-- Product Name & Description -->
                        <div class="pg-modal-name-section">
                            <h3 id="buttoned-modal-product-name" class="pg-modal-name"></h3>
                            <p id="buttoned-modal-product-description" class="pg-modal-description">
                                غطاء Safety Button بزر أمان - للمنتجات الحساسة
                            </p>
                        </div>
                        
                        <!-- Color Selection -->
                        <div class="pg-modal-section">
                            <h4 class="pg-modal-section-title">
                                <i class="fas fa-palette"></i>
                                <span>اختر اللون</span>
                            </h4>
                            <div id="buttoned-modal-color-options" class="pg-modal-colors">
                                <!-- Colors will be inserted here by JavaScript -->
                            </div>
                        </div>
                        
                        <!-- Specifications -->
                        <div class="pg-modal-section">
                            <h4 class="pg-modal-section-title">
                                <i class="fas fa-clipboard-list"></i>
                                <span>المواصفات</span>
                            </h4>
                            <div class="pg-modal-specs">
                                <div class="pg-modal-spec-item">
                                    <span class="pg-modal-spec-label">المقاس</span>
                                    <span id="buttoned-modal-spec-size" class="pg-modal-spec-value"></span>
                                </div>
                                <div class="pg-modal-spec-item">
                                    <span class="pg-modal-spec-label">النوع</span>
                                    <span class="pg-modal-spec-value">Safety Button</span>
                                </div>
                                <div class="pg-modal-spec-item">
                                    <span class="pg-modal-spec-label">الألوان المتاحة</span>
                                    <span id="buttoned-modal-spec-colors" class="pg-modal-spec-value">3 ألوان</span>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Quantity -->
                        <div class="pg-modal-section">
                            <h4 class="pg-modal-section-title">
                                <i class="fas fa-sort-numeric-up"></i>
                                <span>الكمية (قطعة)</span>
                            </h4>
                            <div class="pg-modal-quantity">
                                <button id="buttoned-decrease-qty" class="pg-modal-qty-btn" aria-label="تقليل الكمية">
                                    <i class="fas fa-minus"></i>
                                </button>
                                <input type="number" 
                                       id="buttoned-product-quantity" 
                                       value="1000" 
                                       min="1000" 
                                       step="1000" 
                                       class="pg-modal-qty-input">
                                <button id="buttoned-increase-qty" class="pg-modal-qty-btn" aria-label="زيادة الكمية">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </div>
                            <p class="pg-modal-qty-note">الحد الأدنى للطلب: 1000 قطعة</p>
                        </div>
                        
                        <!-- Action Buttons -->
                        <div class="pg-modal-actions">
                            <button id="buttoned-modal-add-to-cart" class="pg-modal-btn pg-modal-btn-primary">
                                <i class="fas fa-shopping-cart"></i>
                                <span>أضف للسلة</span>
                            </button>
                            
                            <button id="buttoned-modal-whatsapp-inquiry" class="pg-modal-btn pg-modal-btn-whatsapp">
                                <i class="fab fa-whatsapp"></i>
                                <span>استفسر عبر واتساب</span>
                            </button>
                            
                            <button id="buttoned-modal-select-jar" class="pg-modal-btn pg-modal-btn-secondary">
                                <i class="fas fa-box"></i>
                                <span>اختر برطمان</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ============================================
         Floating Buttons
         ============================================ -->
    <div class="floating-buttons-container">
        <a href="<?php echo esc_url(function_exists('ep_get_checkout_url') ? ep_get_checkout_url() : home_url('/checkout')); ?>" 
           class="floating-button floating-button-cart" 
           title="السلة">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="8" cy="21" r="1"></circle>
                <circle cx="19" cy="21" r="1"></circle>
                <path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"></path>
            </svg>
        </a>
        <a href="<?php echo esc_url('https://wa.me/' . ep_contact_whatsapp_number() . '?text=' . urlencode('مرحباً، أريد الاستفسار عن منتجاتكم')); ?>" 
           target="_blank" 
           rel="noopener noreferrer" 
           class="floating-button floating-button-whatsapp" 
           title="تواصل معنا عبر واتساب">
            <?php echo ep_get_social_icon_svg('whatsapp'); ?>
        </a>
    </div>
</main>

<script>
// Product Carousel Functionality
document.addEventListener('DOMContentLoaded', function() {
    const carousels = document.querySelectorAll('.pg-product-carousel');
    
    carousels.forEach(carousel => {
        const slides = carousel.querySelectorAll('.pg-carousel-slide');
        const dots = carousel.querySelectorAll('.pg-product-dot');
        let currentSlide = 0;
        let autoPlayInterval;
        
        if (slides.length <= 1) return; // Skip if only one image
        
        function showSlide(index) {
            // Remove active class from all slides and dots
            slides.forEach(slide => slide.classList.remove('pg-carousel-slide-active'));
            dots.forEach(dot => dot.classList.remove('pg-product-dot-active'));
            
            // Add active class to current slide and dot
            slides[index].classList.add('pg-carousel-slide-active');
            dots[index].classList.add('pg-product-dot-active');
        }
        
        function nextSlide() {
            currentSlide = (currentSlide + 1) % slides.length;
            showSlide(currentSlide);
        }
        
        function goToSlide(index) {
            currentSlide = index;
            showSlide(currentSlide);
            resetAutoPlay();
        }
        
        function startAutoPlay() {
            autoPlayInterval = setInterval(nextSlide, 3000); // Change slide every 3 seconds
        }
        
        function stopAutoPlay() {
            clearInterval(autoPlayInterval);
        }
        
        function resetAutoPlay() {
            stopAutoPlay();
            startAutoPlay();
        }
        
        // Dot click handlers
        dots.forEach((dot, index) => {
            dot.addEventListener('click', (e) => {
                e.stopPropagation();
                goToSlide(index);
            });
        });
        
        // Pause on hover
        carousel.addEventListener('mouseenter', stopAutoPlay);
        carousel.addEventListener('mouseleave', startAutoPlay);
        
        // Start auto-play
        startAutoPlay();
    });
});
</script>

<?php get_footer(); ?>
