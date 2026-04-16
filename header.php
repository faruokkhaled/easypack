<?php
/**
 * ============================================
 * Header Template - Professional & Organized
 * ============================================
 * 
 * Modern, clean header with:
 * - Top bar (contact info)
 * - Main header (logo, navigation, actions)
 * - Mobile menu (slide-in from left)
 * - Desktop dropdown menu
 * 
 * Features:
 * - Fully responsive
 * - Accessible (ARIA labels)
 * - SEO friendly
 * - Performance optimized
 */

// Get contact information
$phone_number = ep_contact_phone_tel();
$whatsapp_url = function_exists('ep_get_whatsapp_url') ? ep_get_whatsapp_url() : 'https://wa.me/' . ep_contact_whatsapp_number();
$company_address = function_exists('ep_get_company_address') ? ep_get_company_address() : 'العاشر من رمضان - المنطقة الصناعية';
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes, viewport-fit=cover">
    <meta name="format-detection" content="telephone=no">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title><?php wp_title('|', true, 'right'); ?><?php bloginfo('name'); ?></title>
    <link rel="icon" type="image/jpeg" href="<?php echo esc_url(get_template_directory_uri() . '/assets/images/logo.jpeg'); ?>">
    <link rel="shortcut icon" type="image/jpeg" href="<?php echo esc_url(get_template_directory_uri() . '/assets/images/logo.jpeg'); ?>">
    <link rel="apple-touch-icon" href="<?php echo esc_url(get_template_directory_uri() . '/assets/images/logo.jpeg'); ?>">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>

<header class="site-header" role="banner">
    <!-- ============================================
         Top Bar - Contact Information
         ============================================ -->
    <div class="header-top-bar">
        <div class="header-top-container">
            <div class="header-top-right">
                <a href="tel:<?php echo esc_attr($phone_number); ?>" class="top-bar-link" aria-label="اتصل بنا">
                    <i class="fas fa-phone"></i>
                    <span><?php echo esc_html($phone_number); ?></span>
                </a>
                <span class="top-bar-separator" aria-hidden="true">|</span>
                <span class="top-bar-text"><?php echo esc_html($company_address); ?></span>
            </div>
            <div class="header-top-left">
                <a href="<?php echo esc_url($whatsapp_url); ?>" target="_blank" rel="noopener" class="top-bar-link" aria-label="تواصل عبر واتساب">
                    <i class="fab fa-whatsapp"></i>
                    <span>واتساب</span>
                </a>
            </div>
        </div>
    </div>

    <!-- ============================================
         Main Header
         ============================================ -->
    <div class="header-main-container">
        <!-- Logo Section -->
        <div class="header-logo">
                <?php if (has_custom_logo()): ?>
                    <?php the_custom_logo(); ?>
                <?php else: ?>
                <a href="<?php echo esc_url(home_url('/')); ?>" class="logo-text" rel="home">
                    <span class="logo-pink">Easy</span><span class="logo-blue-dark">Pack</span>
                    </a>
                <?php endif; ?>
            </div>

        <!-- Navigation Section -->
        <nav class="header-nav site-nav--desktop" role="navigation" aria-label="القائمة الرئيسية">
                <?php
                wp_nav_menu(array(
                    'theme_location' => 'header-menu',
                    'container' => false,
                'menu_class' => 'main-nav-menu',
                    'fallback_cb' => 'ep_header_menu_fallback',
                'depth' => 2,
                ));
                ?>
            </nav>

        <!-- Action Buttons Section -->
        <div class="header-actions">
            <button class="header-action-btn search-btn" id="searchBtn" aria-label="بحث" type="button">
                <i class="fas fa-search"></i>
            </button>
            <a href="<?php echo esc_url(ep_get_catalog_url()); ?>" class="header-action-btn catalog-btn" aria-label="تحميل الكتالوج">
                <i class="fas fa-download"></i>
                <span class="btn-text">الكتالوج</span>
            </a>
            <a href="<?php echo esc_url(ep_get_checkout_url()); ?>" class="header-action-btn cart-btn" id="openCartBtn" aria-label="عرض السلة">
                <i class="fas fa-shopping-cart"></i>
                <span class="btn-text">السلة</span>
            </a>
            <button id="menuBtn" class="mobile-menu-btn" type="button" aria-label="فتح القائمة" aria-expanded="false">
                <i class="fa-solid fa-bars"></i>
            </button>
        </div>
    </div>

    <!-- ============================================
         Mobile Menu Backdrop
         ============================================ -->
    <div id="mobileMenuBackdrop" class="mobile-menu-backdrop" aria-hidden="true"></div>
        
    <!-- ============================================
         Mobile Menu
         ============================================ -->
    <aside id="mobileMenu" class="mobile-menu hidden" role="dialog" aria-modal="true" aria-label="قائمة الموبايل">
        <!-- Mobile Menu Header -->
        <div class="mobile-menu-header">
            <button class="mobile-menu-close" id="closeMobileMenu" aria-label="إغلاق القائمة" type="button">
                <i class="fas fa-times"></i>
            </button>
            <a href="<?php echo esc_url(ep_get_checkout_url()); ?>" class="mobile-menu-cart" id="mobileCartBtn" aria-label="عرض السلة">
                <i class="fas fa-shopping-cart"></i>
                <span class="mobile-cart-badge" aria-hidden="true">0</span>
            </a>
            <div class="mobile-menu-logo">
                <?php if (has_custom_logo()): ?>
                    <?php the_custom_logo(); ?>
                <?php else: ?>
                    <a href="<?php echo esc_url(home_url('/')); ?>" class="logo-text" rel="home">
                        <span class="logo-pink">Easy</span><span class="logo-blue-dark">Pack</span>
                    </a>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Search Bar -->
        <div class="mobile-menu-search">
            <input type="search" placeholder="ابحث عن منتج..." class="mobile-search-input" aria-label="بحث عن منتج">
            <i class="fas fa-search mobile-search-icon" aria-hidden="true"></i>
        </div>
        
        <!-- Navigation Menu -->
        <nav class="mobile-menu-nav" role="navigation" aria-label="قائمة الموبايل">
                <?php
                wp_nav_menu(array(
                    'theme_location' => 'header-menu',
                    'container' => false,
                'menu_class' => 'mobile-menu-list',
                    'fallback_cb' => 'ep_header_menu_fallback',
                'depth' => 2,
                ));
                ?>
        </nav>
        
        <!-- Action Buttons -->
        <div class="mobile-menu-actions">
            <a href="<?php echo esc_url(ep_get_catalog_url()); ?>" class="mobile-action-btn mobile-catalog-btn">
                <i class="fas fa-download"></i>
                <span>تحميل الكتالوج</span>
            </a>
            <a href="<?php echo esc_url($whatsapp_url); ?>" target="_blank" rel="noopener" class="mobile-action-btn mobile-whatsapp-btn">
                <i class="fab fa-whatsapp"></i>
                <span>تواصل واتساب</span>
            </a>
        </div>
    </aside>
    </header>
