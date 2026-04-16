<?php
/**
 * Template Name: Jars & Bottles - البرطمانات والزجاجات
 *
 * صفحة عرض البرطمانات والزجاجات مع فلاتر وبحث
 * Professional product gallery page for jars and bottles
 */

get_header();

// ============================================
// Get Product Images from Page Media Meta Box (Same as other pages)
// ============================================
$page_id = get_the_ID();
$products = array();

// Get images from Page Media Meta Box (same as page-buttoned-cover.php)
if ($page_id && function_exists('ep_get_page_media')) {
    $page_media = ep_get_page_media($page_id);
    if (!empty($page_media) && is_array($page_media)) {
        foreach ($page_media as $index => $media) {
            if (isset($media['type']) && $media['type'] === 'image') {
                if (function_exists('ep_get_page_media_url')) {
                    $url = ep_get_page_media_url($media);
                    if ($url) {
                        // Get product info from media metadata
                        $name = !empty($media['title']) ? $media['title'] : 'منتج ' . ($index + 1);
                        $alt = !empty($media['alt']) ? $media['alt'] : $name;
                        
                        // Try to extract size and category from name
                        $size = '';
                        $diameter = '';
                        $category = 'all';
                        $size_category = 'medium';
                        
                        // Extract size (e.g., "250مل", "500ml")
                        if (preg_match('/(\d+)\s*(مل|ml|ML|مليلتر)/i', $name, $matches)) {
                            $size = $matches[1] . 'مل';
                            // Determine size category
                            $size_num = intval($matches[1]);
                            if ($size_num < 200) {
                                $size_category = 'small';
                            } elseif ($size_num < 500) {
                                $size_category = 'medium';
                            } else {
                                $size_category = 'large';
                            }
                        }
                        
                        // Extract diameter (e.g., "38mm", "53mm")
                        if (preg_match('/(\d+(?:\.\d+)?)\s*mm/i', $name, $matches)) {
                            $diameter = $matches[1] . 'mm';
                        }
                        
                        // Extract category from name
                        $name_lower = strtolower($name);
                        if (strpos($name_lower, 'عسل') !== false || strpos($name_lower, 'honey') !== false) {
                            $category = 'honey';
                        } elseif (strpos($name_lower, 'مربى') !== false || strpos($name_lower, 'jam') !== false) {
                            $category = 'jam';
                        } elseif (strpos($name_lower, 'سمن') !== false || strpos($name_lower, 'ghee') !== false) {
                            $category = 'ghee';
                        } elseif (strpos($name_lower, 'مخلل') !== false || strpos($name_lower, 'pickle') !== false) {
                            $category = 'pickles';
                        } elseif (strpos($name_lower, 'زيت') !== false || strpos($name_lower, 'oil') !== false) {
                            $category = 'oil';
                        } elseif (strpos($name_lower, 'عصير') !== false || strpos($name_lower, 'juice') !== false) {
                            $category = 'juice';
                        }
                        
                        $product_id = 'jar-' . sanitize_title($name) . '-' . $index;
                        
                        $products[] = array(
                            'id' => $product_id,
                            'name' => $name,
                            'size' => $size,
                            'diameter' => $diameter,
                            'category' => $category,
                            'size_category' => $size_category,
                            'image' => $url
                        );
                    }
                }
            }
        }
    }
}

// Priority 2: Load images from folders automatically (same as page-buttoned-cover.php)
// This allows adding images directly to folders and they will appear automatically
$folder_products = array();
$jars_folders = array(
    'honey' => 'honey',
    'jam' => 'Sauces',
    'ghee' => 'cheese',
    'pickles' => 'pickle',
    'oil' => 'olive oil',
    'juice' => 'Juices',
    'jars' => 'jars', // General jars folder
    'Jars' => 'Jars',
    'jars-bottles' => 'jars-bottles',
    'Jars Bottles' => 'Jars Bottles'
);

$images_dir = get_template_directory() . '/assets/images';
$images_url = get_template_directory_uri() . '/assets/images';

foreach ($jars_folders as $category_key => $folder_name) {
    $folder_path = $images_dir . '/' . $folder_name;
    if (is_dir($folder_path)) {
        $files = glob($folder_path . '/*.{png,jpg,jpeg,PNG,JPG,JPEG}', GLOB_BRACE);
        if (is_array($files) && !empty($files)) {
            sort($files, SORT_NATURAL | SORT_FLAG_CASE);
            foreach ($files as $index => $file) {
                $basename = basename($file);
                $folder_encoded = rawurlencode($folder_name);
                $file_encoded = rawurlencode($basename);
                $url = $images_url . '/' . $folder_encoded . '/' . $file_encoded;
                $name = pathinfo($basename, PATHINFO_FILENAME);
                
                // Extract info from filename
                $size = '';
                $diameter = '';
                $category = $category_key;
                $size_category = 'medium';
                
                // Extract size (e.g., "250مل", "500ml")
                if (preg_match('/(\d+)\s*(مل|ml|ML|مليلتر)/i', $name, $matches)) {
                    $size = $matches[1] . 'مل';
                    $size_num = intval($matches[1]);
                    if ($size_num < 200) {
                        $size_category = 'small';
                    } elseif ($size_num < 500) {
                        $size_category = 'medium';
                    } else {
                        $size_category = 'large';
                    }
                }
                
                // Extract diameter (e.g., "38mm", "53mm")
                if (preg_match('/(\d+(?:\.\d+)?)\s*mm/i', $name, $matches)) {
                    $diameter = $matches[1] . 'mm';
                }
                
                // Determine category from folder or filename
                if ($category_key === 'jars' || $category_key === 'Jars' || $category_key === 'jars-bottles' || $category_key === 'Jars Bottles') {
                    // For general jars folders, try to extract category from filename
                    $name_lower = strtolower($name);
                    if (strpos($name_lower, 'عسل') !== false || strpos($name_lower, 'honey') !== false) {
                        $category = 'honey';
                    } elseif (strpos($name_lower, 'مربى') !== false || strpos($name_lower, 'jam') !== false) {
                        $category = 'jam';
                    } elseif (strpos($name_lower, 'سمن') !== false || strpos($name_lower, 'ghee') !== false) {
                        $category = 'ghee';
                    } elseif (strpos($name_lower, 'مخلل') !== false || strpos($name_lower, 'pickle') !== false) {
                        $category = 'pickles';
                    } elseif (strpos($name_lower, 'زيت') !== false || strpos($name_lower, 'oil') !== false) {
                        $category = 'oil';
                    } elseif (strpos($name_lower, 'عصير') !== false || strpos($name_lower, 'juice') !== false) {
                        $category = 'juice';
                    } else {
                        $category = 'all';
                    }
                }
                
                // Generate product name from filename or use default
                $product_name = str_replace(array('-', '_'), ' ', $name);
                if (empty($product_name) || $product_name === $name) {
                    // Try to create a better name
                    if (!empty($size)) {
                        $product_name = 'منتج ' . $size;
                    } else {
                        $product_name = 'منتج ' . ($index + 1);
                    }
                }
                
                $product_id = 'jar-folder-' . sanitize_title($name) . '-' . $folder_name . '-' . $index;
                
                $folder_products[] = array(
                    'id' => $product_id,
                    'name' => $product_name,
                    'size' => $size,
                    'diameter' => $diameter,
                    'category' => $category,
                    'size_category' => $size_category,
                    'image' => $url
                );
            }
        }
    }
}

// Merge folder products with Meta Box products (Meta Box products appear first)
$products = array_merge($products, $folder_products);


// ============================================
// Process Products - Ensure Images are URLs
// ============================================
foreach ($products as $index => &$product) {
    // Ensure product has an ID
    if (empty($product['id'])) {
        $product_name = !empty($product['name']) ? sanitize_title($product['name']) : 'product';
        $product['id'] = $product_name . '-' . ($index + 1);
    }
    
    // Process image - handle attachment ID or URL
    $image_url = '';
    if (!empty($product['image'])) {
        if (is_numeric($product['image'])) {
            // It's an attachment ID - get URL
            $image_url = wp_get_attachment_image_url(absint($product['image']), 'full');
            if (!$image_url) {
                $image_url = wp_get_attachment_image_url(absint($product['image']), 'medium');
            }
        } elseif (filter_var($product['image'], FILTER_VALIDATE_URL)) {
            // It's already a URL
            $image_url = esc_url_raw($product['image']);
        }
    }
    
    // Set final image URL
    $product['image'] = $image_url;
    
    // Ensure all required fields exist
    $product['name'] = !empty($product['name']) ? $product['name'] : 'منتج';
    $product['size'] = !empty($product['size']) ? $product['size'] : '';
    $product['diameter'] = !empty($product['diameter']) ? $product['diameter'] : '';
    $product['category'] = !empty($product['category']) ? $product['category'] : 'all';
    $product['size_category'] = !empty($product['size_category']) ? $product['size_category'] : 'medium';
}
unset($product); // Unset reference

$total_products = count($products);

// ============================================
// Get URLs
// ============================================
$contact_page = get_page_by_path('contact-us');
$contact_url = $contact_page ? get_permalink($contact_page->ID) : home_url('/contact-us');
$catalog_url = function_exists('ep_get_catalog_url') ? ep_get_catalog_url() : home_url('/images-catalog');
$checkout_url = function_exists('ep_get_checkout_url') ? ep_get_checkout_url() : home_url('/checkout');

// Find covers selection page
$covers_page = get_page_by_path('covers-selection');
if (!$covers_page) {
    $pages = get_pages(array(
        'meta_key' => '_wp_page_template',
        'meta_value' => 'page-covers-selection.php'
    ));
    if (!empty($pages)) {
        $covers_page = $pages[0];
    }
}
$covers_url = $covers_page ? get_permalink($covers_page->ID) : home_url('/covers-selection');
?>

<main class="product-gallery-page" dir="rtl">
    <!-- ============================================
         Hero Section
         ============================================ -->
    <section class="pg-hero-section ep-animate-on-scroll">
        <div class="pg-hero-container">
            <div class="pg-hero-content">
                <div class="pg-hero-badge">منتجاتنا</div>
                <h1 class="pg-hero-title">البرطمانات والزجاجات</h1>
                <p class="pg-hero-description">اكتشف مجموعتنا الواسعة من البرطمانات الزجاجية عالية الجودة لجميع الاستخدامات</p>
                <div class="pg-hero-buttons">
                    <a href="<?php echo esc_url($contact_url); ?>" class="pg-hero-btn pg-hero-btn-primary">
                        <i class="fas fa-file-invoice"></i>
                        <span>طلب عرض سعر</span>
                    </a>
                    <a href="<?php echo esc_url($catalog_url); ?>" class="pg-hero-btn pg-hero-btn-secondary">
                        <i class="fas fa-download"></i>
                        <span>تحميل الكتالوج</span>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- ============================================
         Filters Section
         ============================================ -->
    <div class="jars-filters-section ep-animate-on-scroll">
        <div class="jars-filters-container">
            <div class="jars-filters-wrapper">
                <!-- Search -->
                <div class="jars-search-wrapper">
                    <i class="fas fa-search jars-search-icon"></i>
                    <input placeholder="ابحث عن منتج..." class="jars-search-input" type="text" id="search-input">
                </div>
                
                <!-- Category Filter -->
                <div class="jars-filter-select-wrapper">
                    <select class="jars-filter-select" id="category-filter">
                        <option value="all">📦 الكل</option>
                        <option value="honey">🍯 عسل</option>
                        <option value="jam">🍓 مربى</option>
                        <option value="ghee">🧈 سمن</option>
                        <option value="pickles">🥒 مخللات</option>
                        <option value="oil">🫒 زيوت</option>
                        <option value="juice">🧃 عصائر</option>
                    </select>
                </div>
                
                <!-- Size Filter -->
                <div class="jars-filter-select-wrapper">
                    <select class="jars-filter-select" id="size-filter">
                        <option value="all">جميع الأحجام</option>
                        <option value="small">صغير (30-200مل)</option>
                        <option value="medium">متوسط (200-500مل)</option>
                        <option value="large">كبير (500مل+)</option>
                    </select>
                </div>
                
                <!-- Product Count & View Toggle -->
                <div class="jars-filters-right">
                    <span class="jars-product-count" id="product-count"><?php echo esc_html($total_products); ?> منتج</span>
                    <div class="jars-view-toggle">
                        <button class="jars-view-btn jars-view-btn-active" id="grid-view-btn" title="عرض الشبكة">
                            <i class="fas fa-th"></i>
                        </button>
                        <button class="jars-view-btn" id="list-view-btn" title="عرض القائمة">
                            <i class="fas fa-list"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ============================================
         Color & Size Filters Section
         ============================================ -->
    <div class="jars-advanced-filters-section ep-animate-on-scroll">
        <div class="jars-advanced-filters-container">
            <div class="jars-advanced-filters-content">
                <!-- Product Count -->
                <div class="jars-advanced-filter-group">
                    <span class="jars-advanced-product-count" id="advanced-product-count"><?php echo esc_html($total_products); ?> منتج</span>
                </div>

                <!-- Color Filter -->
            

                <!-- Size Filter (Diameter) -->
             

                <!-- Navigation Links -->
                <div class="jars-advanced-filter-group jars-advanced-filter-nav">
                    <?php
                    // Get covers selection page URL
                    $covers_selection_url = function_exists('ep_find_page_url_by_template')
                        ? ep_find_page_url_by_template('page-covers-selection.php')
                        : home_url('/covers-selection');
                    
                    // Get RTS covers page URL
                    $rts_covers_url = function_exists('ep_find_page_url_by_template')
                        ? ep_find_page_url_by_template('page-without-rts-button.php')
                        : home_url('/without-rts-button');
                    ?>
                    <a href="<?php echo esc_url($rts_covers_url); ?>" class="jars-nav-link jars-nav-link-rts">
                        <i class="fas fa-circle jars-nav-icon"></i>
                        <span>أغطية RTS</span>
                    </a>
                    <a href="<?php echo esc_url($covers_selection_url); ?>" class="jars-nav-link jars-nav-link-back">
                        <i class="fas fa-arrow-right"></i>
                        <span>العودة للفئات</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- ============================================
         Filter Chips
         ============================================ -->
    <div class="jars-filter-chips-container ep-animate-on-scroll">
        <div class="jars-filter-chips" id="filter-chips">
            <button class="jars-filter-chip jars-filter-chip-active" data-filter="all">
                <span class="jars-filter-chip-icon">📦</span>
                <span class="jars-filter-chip-text">الكل</span>
            </button>
            <button class="jars-filter-chip" data-filter="honey">
                <span class="jars-filter-chip-icon">🍯</span>
                <span class="jars-filter-chip-text">عسل</span>
            </button>
            <button class="jars-filter-chip" data-filter="jam">
                <span class="jars-filter-chip-icon">🍓</span>
                <span class="jars-filter-chip-text">مربى</span>
            </button>
            <button class="jars-filter-chip" data-filter="ghee">
                <span class="jars-filter-chip-icon">🧈</span>
                <span class="jars-filter-chip-text">سمن</span>
            </button>
            <button class="jars-filter-chip" data-filter="pickles">
                <span class="jars-filter-chip-icon">🥒</span>
                <span class="jars-filter-chip-text">مخللات</span>
            </button>
            <button class="jars-filter-chip" data-filter="oil">
                <span class="jars-filter-chip-icon">🫒</span>
                <span class="jars-filter-chip-text">زيوت</span>
            </button>
            <button class="jars-filter-chip" data-filter="juice">
                <span class="jars-filter-chip-icon">🧃</span>
                <span class="jars-filter-chip-text">عصائر</span>
            </button>
        </div>
    </div>

    <!-- ============================================
         Products Grid
         ============================================ -->
    <div class="jars-products-container">
        <div class="jars-products-grid" id="products-grid">
            <?php if (!empty($products)): ?>
                <?php foreach ($products as $index => $product): ?>
                    <?php
                    // Ensure all required fields
                    $product_id = !empty($product['id']) ? $product['id'] : 'product-' . ($index + 1);
                    $product_name = !empty($product['name']) ? $product['name'] : 'منتج';
                    $product_category = !empty($product['category']) ? $product['category'] : 'all';
                    $product_size_category = !empty($product['size_category']) ? $product['size_category'] : 'medium';
                    $product_size = !empty($product['size']) ? $product['size'] : '';
                    $product_diameter = !empty($product['diameter']) ? $product['diameter'] : '';
                    $product_image = !empty($product['image']) ? $product['image'] : '';
                    ?>
                    <div class="jars-product-card ep-animate-on-scroll" 
                         data-category="<?php echo esc_attr($product_category); ?>" 
                         data-size="<?php echo esc_attr($product_size_category); ?>"
                         data-name="<?php echo esc_attr(strtolower($product_name)); ?>"
                         data-diameter="<?php echo esc_attr($product_diameter); ?>"
                         data-product-id="<?php echo esc_attr($product_id); ?>">
                        <div class="jars-product-image-wrapper">
                            <?php if (!empty($product_image)): ?>
                                <img alt="<?php echo esc_attr($product_name); ?>" 
                                     class="jars-product-image" 
                                     src="<?php echo esc_url($product_image); ?>" 
                                     loading="lazy"
                                     onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                <div class="jars-product-image-placeholder" style="display: none; width: 100%; height: 100%; align-items: center; justify-content: center; background: var(--bg-tertiary); color: var(--text-tertiary);">
                                    <i class="fas fa-image" style="font-size: 3rem;"></i>
                                </div>
                            <?php else: ?>
                                <div class="jars-product-image-placeholder" style="display: flex; width: 100%; height: 100%; align-items: center; justify-content: center; background: var(--bg-tertiary); color: var(--text-tertiary);">
                                    <i class="fas fa-image" style="font-size: 3rem;"></i>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($product_diameter)): ?>
                                <div class="jars-product-diameter-badge">
                                    <span><?php echo esc_html($product_diameter); ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="jars-product-content">
                            <?php if (!empty($product_size)): ?>
                                <div class="jars-product-size-badge">
                                    <span><?php echo esc_html($product_size); ?></span>
                                </div>
                            <?php endif; ?>
                            <div class="jars-product-actions">
                                <button class="jars-product-btn jars-product-btn-cart add-to-cart-btn" 
                                        data-product-id="<?php echo esc_attr($product_id); ?>"
                                        data-product-name="<?php echo esc_attr($product_name); ?>"
                                        data-product-size="<?php echo esc_attr($product_size); ?>"
                                        data-product-image="<?php echo esc_attr($product_image); ?>">
                                    <i class="fas fa-shopping-cart"></i>
                                    <span>أضف للسلة</span>
                                </button>
                                <a href="<?php echo esc_url($covers_url); ?>" class="jars-product-btn jars-product-btn-cover">
                                    <i class="fas fa-box"></i>
                                    <span>اختر غطاء</span>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="jars-empty-state" style="grid-column: 1 / -1; text-align: center; padding: 60px 20px;">
                    <i class="fas fa-box-open" style="font-size: 4rem; color: var(--text-tertiary); margin-bottom: 20px;"></i>
                    <h3 style="color: var(--text-secondary); margin-bottom: 10px;">لا توجد منتجات</h3>
                    <p style="color: var(--text-tertiary);">يرجى إضافة منتجات من لوحة التحكم</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ============================================
         Floating Buttons
         ============================================ -->
    <div class="floating-buttons-container">
        <a href="<?php echo esc_url($checkout_url); ?>" class="floating-button floating-button-cart" title="السلة">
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
document.addEventListener('DOMContentLoaded', function() {
    if (typeof EasyPack === 'undefined' || !EasyPack.Cart) {
        console.error('EasyPack utilities not loaded');
        return;
    }
    
    const pageType = 'jars';
    const searchInput = document.getElementById('search-input');
    const categoryFilter = document.getElementById('category-filter');
    const sizeFilter = document.getElementById('size-filter');
    const filterChips = document.querySelectorAll('.jars-filter-chip');
    const productCards = document.querySelectorAll('.jars-product-card');
    const productCount = document.getElementById('product-count');
    const cartBtn = document.querySelector('.floating-button-cart');
    const gridViewBtn = document.getElementById('grid-view-btn');
    const listViewBtn = document.getElementById('list-view-btn');
    const productsGrid = document.getElementById('products-grid');

    // ============================================
    // Advanced Filters (Color & Size)
    // ============================================
    const colorFilterBtn = document.querySelector('.jars-color-filter-btn');
    const colorSwatches = document.querySelectorAll('.jars-color-swatch');
    const sizeFilterBtn = document.querySelector('.jars-size-filter-btn');
    const sizeButtons = document.querySelectorAll('.jars-size-btn');
    const advancedProductCount = document.getElementById('advanced-product-count');
    
    let selectedColor = 'all';
    let selectedDiameter = 'all';

    // Color filter
    if (colorFilterBtn) {
        colorFilterBtn.addEventListener('click', function() {
            selectedColor = 'all';
            colorSwatches.forEach(swatch => swatch.classList.remove('jars-color-swatch-selected'));
            colorFilterBtn.classList.add('jars-color-filter-btn-active');
            filterProducts();
        });
    }

    colorSwatches.forEach(swatch => {
        swatch.addEventListener('click', function() {
            selectedColor = this.dataset.color || 'all';
            colorSwatches.forEach(s => s.classList.remove('jars-color-swatch-selected'));
            this.classList.add('jars-color-swatch-selected');
            if (colorFilterBtn) colorFilterBtn.classList.remove('jars-color-filter-btn-active');
            filterProducts();
        });
    });

    // Size (Diameter) filter
    if (sizeFilterBtn) {
        sizeFilterBtn.addEventListener('click', function() {
            selectedDiameter = 'all';
            sizeButtons.forEach(btn => btn.classList.remove('jars-size-btn-active'));
            sizeFilterBtn.classList.add('jars-size-filter-btn-active');
            filterProducts();
        });
    }

    sizeButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            selectedDiameter = this.dataset.size || 'all';
            sizeButtons.forEach(b => b.classList.remove('jars-size-btn-active'));
            this.classList.add('jars-size-btn-active');
            if (sizeFilterBtn) sizeFilterBtn.classList.remove('jars-size-filter-btn-active');
            filterProducts();
        });
    });

    // ============================================
    // Product Filtering
    // ============================================
    function filterProducts() {
        const searchTerm = searchInput ? searchInput.value.toLowerCase() : '';
        const selectedCategory = categoryFilter ? categoryFilter.value : 'all';
        const selectedSize = sizeFilter ? sizeFilter.value : 'all';
        let visibleCount = 0;

        productCards.forEach(card => {
            const cardCategory = card.dataset.category || 'all';
            const cardSize = card.dataset.size || 'medium';
            const cardName = card.dataset.name || '';
            const cardDiameter = card.dataset.diameter || '';
            
            const matchesSearch = !searchTerm || cardName.includes(searchTerm);
            const matchesCategory = selectedCategory === 'all' || cardCategory === selectedCategory;
            const matchesSize = selectedSize === 'all' || cardSize === selectedSize;
            const matchesColor = selectedColor === 'all' || true; // Color filtering can be extended later
            const matchesDiameter = selectedDiameter === 'all' || cardDiameter === selectedDiameter || cardDiameter.includes(selectedDiameter.replace('mm', ''));

            if (matchesSearch && matchesCategory && matchesSize && matchesColor && matchesDiameter) {
                card.style.display = '';
                visibleCount++;
            } else {
                card.style.display = 'none';
            }
        });

        if (productCount) {
            productCount.textContent = visibleCount + ' منتج';
        }
        
        if (advancedProductCount) {
            advancedProductCount.textContent = visibleCount + ' منتج';
        }
    }

    // Event listeners for filtering
    if (searchInput) searchInput.addEventListener('input', filterProducts);
    if (categoryFilter) categoryFilter.addEventListener('change', filterProducts);
    if (sizeFilter) sizeFilter.addEventListener('change', filterProducts);

    // Filter chips
    filterChips.forEach(chip => {
        chip.addEventListener('click', function() {
            const filterValue = this.dataset.filter;
            if (categoryFilter) categoryFilter.value = filterValue;
            
            filterChips.forEach(c => c.classList.remove('jars-filter-chip-active'));
            this.classList.add('jars-filter-chip-active');
            
            filterProducts();
        });
    });

    // ============================================
    // View Toggle (Grid/List)
    // ============================================
    if (gridViewBtn && listViewBtn && productsGrid) {
        gridViewBtn.addEventListener('click', function() {
            productsGrid.classList.remove('jars-products-grid-list');
            gridViewBtn.classList.add('jars-view-btn-active');
            listViewBtn.classList.remove('jars-view-btn-active');
        });
        
        listViewBtn.addEventListener('click', function() {
            productsGrid.classList.add('jars-products-grid-list');
            listViewBtn.classList.add('jars-view-btn-active');
            gridViewBtn.classList.remove('jars-view-btn-active');
        });
    }

    // ============================================
    // Add to Cart Functionality
    // ============================================
    function initAddToCartButtons() {
        const addToCartButtons = document.querySelectorAll('.add-to-cart-btn, .jars-product-btn-cart');
        
        if (addToCartButtons.length === 0) {
            return;
        }
        
        addToCartButtons.forEach((btn) => {
            if (btn.hasAttribute('data-listener-attached')) {
                return;
            }
            
            btn.setAttribute('data-listener-attached', 'true');
            
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                const productId = this.getAttribute('data-product-id') || 
                                 this.dataset.productId ||
                                 this.closest('.jars-product-card')?.dataset.productId;
                
                const productName = this.getAttribute('data-product-name') || 
                                   this.dataset.productName ||
                                   this.closest('.jars-product-card')?.querySelector('.jars-product-size-badge span')?.textContent ||
                                   'منتج';
                
                const productSize = this.getAttribute('data-product-size') || 
                                   this.dataset.productSize ||
                                   this.closest('.jars-product-card')?.querySelector('.jars-product-size-badge span')?.textContent ||
                                   '';
                
                const productImage = this.getAttribute('data-product-image') || 
                                    this.dataset.productImage ||
                                    this.closest('.jars-product-card')?.querySelector('.jars-product-image')?.src ||
                                    '';
                
                if (!productId) {
                    if (EasyPack && EasyPack.Notification) {
                        EasyPack.Notification.error('خطأ: لم يتم العثور على معرف المنتج');
                    } else {
                        alert('خطأ: لم يتم العثور على معرف المنتج');
                    }
                    return;
                }
                
                if (!EasyPack || !EasyPack.Cart) {
                    alert('خطأ: نظام السلة غير متاح. يرجى تحديث الصفحة.');
                    return;
                }
                
                try {
                    EasyPack.Cart.addItem(productId, productName, productImage, 1, pageType);
                    
                    // Update all badges (header + floating button)
                    EasyPack.Cart.updateBadge('.floating-button-cart .cart-badge', pageType);
                    EasyPack.Cart.updateBadge('.mobile-cart-badge', 'all');
                    
                    if (productSize) {
                        const cart = EasyPack.Cart.getCart(pageType);
                        const item = cart.find(i => i.id === productId);
                        if (item) {
                            item.size = productSize;
                            EasyPack.Cart.saveCart(cart, pageType);
                        }
                    }
                    
                    // Update all badges (header + floating button)
                    EasyPack.Cart.updateBadge('.floating-button-cart .cart-badge', pageType);
                    EasyPack.Cart.updateBadge('.mobile-cart-badge', 'all');
                    
                    if (EasyPack.Notification) {
                        EasyPack.Notification.success('تم إضافة المنتج إلى السلة');
                    } else {
                        alert('تم إضافة المنتج إلى السلة');
                    }
                    
                    this.style.transform = 'scale(0.95)';
                    this.style.opacity = '0.8';
                    setTimeout(() => {
                        this.style.transform = '';
                        this.style.opacity = '';
                    }, 200);
                } catch (error) {
                    console.error('Error adding to cart:', error);
                    if (EasyPack.Notification) {
                        EasyPack.Notification.error('حدث خطأ أثناء إضافة المنتج');
                    } else {
                        alert('حدث خطأ أثناء إضافة المنتج');
                    }
                }
            });
        });
    }
    
    initAddToCartButtons();
    
    // Re-initialize if content is dynamically loaded
    if (typeof MutationObserver !== 'undefined') {
        const observer = new MutationObserver(function(mutations) {
            let shouldReinit = false;
            mutations.forEach(mutation => {
                if (mutation.addedNodes.length > 0) {
                    shouldReinit = true;
                }
            });
            if (shouldReinit) {
                setTimeout(initAddToCartButtons, 100);
            }
        });
        
        if (productsGrid) {
            observer.observe(productsGrid, { childList: true, subtree: true });
        }
    }
    
    // Open cart modal
    if (cartBtn) {
        cartBtn.addEventListener('click', function(e) {
            e.preventDefault();
            EasyPack.Cart.renderCartModal(pageType);
        });
    }
    
    // Initialize cart badge
    EasyPack.Cart.updateBadge('.floating-button-cart .cart-badge', pageType);
});
</script>

<?php get_footer(); ?>
