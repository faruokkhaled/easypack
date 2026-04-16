<?php
/**
 * Catalog Manager - WordPress Admin Dashboard
 * إدارة الكتالوج من لوحة تحكم WordPress
 */

if (!defined('ABSPATH')) {
    exit;
}

class EP_Catalog_Manager {
    
    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('wp_ajax_ep_get_catalog_sections', array($this, 'ajax_get_sections'));
        add_action('wp_ajax_ep_get_catalog_section', array($this, 'ajax_get_section'));
        add_action('wp_ajax_ep_create_catalog_section', array($this, 'ajax_create_section'));
        add_action('wp_ajax_ep_delete_catalog_section', array($this, 'ajax_delete_section'));
        add_action('wp_ajax_ep_upload_catalog_image', array($this, 'ajax_upload_image'));
        add_action('wp_ajax_ep_delete_catalog_image', array($this, 'ajax_delete_image'));
        add_action('wp_ajax_ep_set_section_bg', array($this, 'ajax_set_section_bg'));
        add_action('wp_ajax_ep_reorder_sections', array($this, 'ajax_reorder_sections'));
        add_action('wp_ajax_ep_rename_section', array($this, 'ajax_rename_section'));
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_menu_page(
            'إدارة الكتالوج',
            'الكتالوج',
            'manage_options',
            'ep-catalog-manager',
            array($this, 'render_page'),
            'dashicons-images-alt2',
            30
        );
    }
    
    /**
     * Enqueue scripts and styles
     */
    public function enqueue_scripts($hook) {
        if ($hook !== 'toplevel_page_ep-catalog-manager') {
            return;
        }
        
        wp_enqueue_style('ep-catalog-manager', get_template_directory_uri() . '/admin/css/catalog-manager.css', array(), '1.0.0');
        wp_enqueue_media(); // For media library
        wp_enqueue_script('ep-catalog-manager', get_template_directory_uri() . '/admin/js/catalog-manager.js', array('jquery'), '1.0.0', true);
        
        wp_localize_script('ep-catalog-manager', 'epCatalog', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('ep_catalog_nonce'),
        ));
        
        // Debug: Check if script is loaded
    }
    
    /**
     * Render admin page
     */
    public function render_page() {
        ?>
        <!-- Scrolling Banner -->
        <div class="ep-scrolling-banner">
            <div class="ep-scrolling-banner-content">
                <span class="ep-scrolling-banner-line">اتحكم ف الكتالوج زي منتا معاوز ي معاذ وتحياتي</span>
                <span class="ep-scrolling-banner-line">Eng : Farooq</span>
            </div>
        </div>
        
        <div class="wrap ep-catalog-manager">
            <h1 class="wp-heading-inline">
                <span class="dashicons dashicons-images-alt2"></span>
                إدارة الكتالوج
            </h1>
            <button class="page-title-action" id="createSectionBtn">
                <span class="dashicons dashicons-plus-alt"></span>
                إضافة قسم جديد
            </button>
            <hr class="wp-header-end">
            
            <div class="catalog-sections-container">
                <div id="catalogSectionsList" class="catalog-sections-grid">
                    <div class="loading-section">
                        <span class="spinner is-active"></span>
                        جاري التحميل...
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Section Images Modal -->
        <div id="sectionImagesModal" class="ep-modal" style="display: none;">
            <div class="ep-modal-content">
                <div class="ep-modal-header">
                    <h2 id="sectionImagesTitle">صور القسم</h2>
                    <button class="ep-modal-close" id="closeSectionModal">
                        <span class="dashicons dashicons-no"></span>
                    </button>
                </div>
                <div class="ep-modal-body">
                    <div class="section-images-header">
                        <input type="file" id="catalogImageUpload" accept="image/*" multiple style="display: none;">
                        <button class="button button-primary" id="addImageBtn">
                            <span class="dashicons dashicons-upload"></span>
                            إضافة صور
                        </button>
                    </div>
                    <div id="sectionImagesGrid" class="section-images-grid">
                        <!-- Images will be loaded here -->
                    </div>
                </div>
            </div>
        </div>
        <?php
    }
    
    /**
     * Get catalog sections (AJAX)
     */
    public function ajax_get_sections() {
        check_ajax_referer('ep_catalog_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'غير مصرح'));
            return;
        }
        
        $base_rel = 'assets/images';
        $base_dir = trailingslashit(get_template_directory()) . $base_rel;
        
        $catalog = array();
        $sections_map = array();
        
        if (is_dir($base_dir)) {
            // Root images
            $root_pattern = trailingslashit($base_dir) . '*.{jpg,jpeg,png,gif,webp,JPG,JPEG,PNG,GIF,WEBP}';
            $root_images = glob($root_pattern, GLOB_BRACE);
            if (!empty($root_images)) {
                sort($root_images, SORT_NATURAL | SORT_FLAG_CASE);
                $bg_image = get_option('ep_catalog_section_bg_general', '');
                
                $sections_map['general'] = array(
                    'key' => 'general',
                    'title' => 'صور عامة',
                    'folder' => '',
                    'image_count' => count($root_images),
                    'bg_image' => $bg_image,
                );
            }
            
            // Sub-folders - include empty folders too
            $folders = glob(trailingslashit($base_dir) . '*', GLOB_ONLYDIR);
            if (!empty($folders)) {
                sort($folders, SORT_NATURAL | SORT_FLAG_CASE);
                foreach ($folders as $folder_path) {
                    $folder_name = basename($folder_path);
                    $pattern = trailingslashit($folder_path) . '*.{jpg,jpeg,png,gif,webp,JPG,JPEG,PNG,GIF,WEBP}';
                    $images = glob($pattern, GLOB_BRACE);
                    // Include folder even if empty (for newly created sections)
                    $key = sanitize_title($folder_name);
                    $bg_image = get_option('ep_catalog_section_bg_' . $key, '');
                    
                    $sections_map[$key] = array(
                        'key' => $key,
                        'title' => str_replace(array('-', '_'), ' ', $folder_name),
                        'folder' => $folder_name,
                        'image_count' => !empty($images) ? count($images) : 0,
                        'bg_image' => $bg_image,
                    );
                }
            }
        }
        
        // Get saved order
        $saved_order = get_option('ep_catalog_sections_order', array());
        
        // Apply order if exists
        if (!empty($saved_order) && is_array($saved_order)) {
            // Add sections in saved order
            foreach ($saved_order as $key) {
                if (isset($sections_map[$key])) {
                    $catalog[] = $sections_map[$key];
                    unset($sections_map[$key]);
                }
            }
            // Add remaining sections (new ones not in order)
            foreach ($sections_map as $section) {
                $catalog[] = $section;
            }
        } else {
            // No saved order, use default order
            $catalog = array_values($sections_map);
        }
        
        wp_send_json_success($catalog);
    }
    
    /**
     * Get catalog section details (AJAX)
     */
    public function ajax_get_section() {
        check_ajax_referer('ep_catalog_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'غير مصرح'));
            return;
        }
        
        // Get and decode the key (it might be URL encoded)
        $key = isset($_POST['key']) ? sanitize_text_field(urldecode($_POST['key'])) : '';
        $base_rel = 'assets/images';
        $base_dir = trailingslashit(get_template_directory()) . $base_rel;
        $base_uri = trailingslashit(get_template_directory_uri()) . $base_rel;
        
        $section = null;
        $images = array();
        $image_paths = array();
        $title = '';
        $folder = '';
        
        if ($key === 'general') {
            $pattern = trailingslashit($base_dir) . '*.{jpg,jpeg,png,gif,webp,JPG,JPEG,PNG,GIF,WEBP}';
            $image_paths = glob($pattern, GLOB_BRACE);
            $title = 'صور عامة';
            $folder = '';
        } else {
            $folders = glob(trailingslashit($base_dir) . '*', GLOB_ONLYDIR);
            $found = false;
            
            // Debug: log all folders
            
            foreach ($folders as $folder_path) {
                $folder_name = basename($folder_path);
                $folder_key = sanitize_title($folder_name);
                
                // Debug: log comparison
                
                // Compare both the sanitized key and the original folder name
                if ($folder_key === $key || $folder_name === $key) {
                    $pattern = trailingslashit($folder_path) . '*.{jpg,jpeg,png,gif,webp,JPG,JPEG,PNG,GIF,WEBP}';
                    $image_paths = glob($pattern, GLOB_BRACE);
                    $title = str_replace(array('-', '_'), ' ', $folder_name);
                    $folder = $folder_name;
                    $found = true;
                    break;
                }
            }
            
            if (!$found) {
                wp_send_json_error(array('message' => 'القسم غير موجود'));
                return;
            }
        }
        
        // Process images if any exist
        if (!empty($image_paths)) {
            sort($image_paths, SORT_NATURAL | SORT_FLAG_CASE);
            foreach ($image_paths as $path) {
                $basename = basename($path);
                $name = pathinfo($basename, PATHINFO_FILENAME);
                $url = empty($folder)
                    ? ep_assets_images_url($base_uri, array($basename))
                    : ep_assets_images_url($base_uri, array($folder, $basename));
                
                $images[] = array(
                    'filename' => $basename,
                    'name' => str_replace(array('-', '_'), ' ', $name),
                    'url' => $url,
                    'size' => filesize($path),
                );
            }
        }
        
        // Get section background image
        $bg_image = get_option('ep_catalog_section_bg_' . $key, '');
        
        // Return section even if empty (for newly created sections)
        $section = array(
            'key' => $key,
            'title' => $title,
            'folder' => $folder,
            'images' => $images,
            'image_count' => count($images),
            'bg_image' => $bg_image,
        );
        
        wp_send_json_success($section);
    }
    
    /**
     * Create catalog section (AJAX)
     */
    public function ajax_create_section() {
        // Verify nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'ep_catalog_nonce')) {
            wp_send_json_error(array('message' => 'خطأ في التحقق من الأمان'));
            return;
        }
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'غير مصرح'));
            return;
        }
        
        $title = isset($_POST['title']) ? sanitize_text_field($_POST['title']) : '';
        
        if (empty($title)) {
            wp_send_json_error(array('message' => 'اسم القسم مطلوب'));
            return;
        }
        
        $folder_name = sanitize_file_name($title);
        $base_dir = trailingslashit(get_template_directory()) . 'assets/images';
        
        // Ensure base directory exists
        if (!is_dir($base_dir)) {
            wp_mkdir_p($base_dir);
        }
        
        $folder_path = trailingslashit($base_dir) . $folder_name;
        
        if (file_exists($folder_path)) {
            wp_send_json_error(array('message' => 'القسم موجود بالفعل'));
            return;
        }
        
        // Create directory
        if (!wp_mkdir_p($folder_path)) {
            wp_send_json_error(array('message' => 'فشل إنشاء القسم. تأكد من صلاحيات الكتابة على المجلد.'));
            return;
        }
        
        // Verify directory was created
        if (!is_dir($folder_path)) {
            wp_send_json_error(array('message' => 'فشل إنشاء القسم'));
            return;
        }
        
        wp_send_json_success(array(
            'key' => sanitize_title($folder_name),
            'title' => $title,
            'folder' => $folder_name,
            'image_count' => 0,
        ));
    }
    
    /**
     * Delete catalog section (AJAX)
     */
    public function ajax_delete_section() {
        check_ajax_referer('ep_catalog_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'غير مصرح'));
            return;
        }
        
        $key = sanitize_text_field($_POST['key'] ?? '');
        
        if ($key === 'general') {
            wp_send_json_error(array('message' => 'لا يمكن حذف قسم الصور العامة'));
            return;
        }
        
        $base_dir = trailingslashit(get_template_directory()) . 'assets/images';
        $folders = glob(trailingslashit($base_dir) . '*', GLOB_ONLYDIR);
        
        foreach ($folders as $folder_path) {
            $folder_name = basename($folder_path);
            if (sanitize_title($folder_name) === $key) {
                // Delete all files in folder
                $files = glob(trailingslashit($folder_path) . '*');
                foreach ($files as $file) {
                    if (is_file($file)) {
                        unlink($file);
                    }
                }
                // Delete folder
                if (rmdir($folder_path)) {
                    wp_send_json_success(array('message' => 'تم حذف القسم بنجاح'));
                    return;
                } else {
                    wp_send_json_error(array('message' => 'فشل حذف القسم'));
                    return;
                }
            }
        }
        
        wp_send_json_error(array('message' => 'القسم غير موجود'));
    }
    
    /**
     * Upload image to section (AJAX)
     */
    public function ajax_upload_image() {
        check_ajax_referer('ep_catalog_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'غير مصرح'));
            return;
        }
        
        // Get and decode the key (it might be URL encoded)
        $key = isset($_POST['key']) ? sanitize_text_field(urldecode($_POST['key'])) : '';
        
        if (empty($_FILES['image'])) {
            wp_send_json_error(array('message' => 'لم يتم اختيار صورة'));
            return;
        }
        
        $file = $_FILES['image'];
        
        // Check for upload errors
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $error_messages = array(
                UPLOAD_ERR_INI_SIZE => 'الملف كبير جداً',
                UPLOAD_ERR_FORM_SIZE => 'الملف كبير جداً',
                UPLOAD_ERR_PARTIAL => 'تم رفع الملف جزئياً فقط',
                UPLOAD_ERR_NO_FILE => 'لم يتم اختيار ملف',
                UPLOAD_ERR_NO_TMP_DIR => 'مجلد مؤقت مفقود',
                UPLOAD_ERR_CANT_WRITE => 'فشل الكتابة على القرص',
                UPLOAD_ERR_EXTENSION => 'تم إيقاف الرفع بواسطة extension',
            );
            $error_msg = isset($error_messages[$file['error']]) ? $error_messages[$file['error']] : 'خطأ غير معروف في الرفع';
            wp_send_json_error(array('message' => $error_msg));
            return;
        }
        
        // Validate file type
        $allowed_types = array('image/jpeg', 'image/png', 'image/gif', 'image/webp');
        $file_type = wp_check_filetype($file['name']);
        
        if (!in_array($file['type'], $allowed_types) && !in_array($file_type['type'], $allowed_types)) {
            wp_send_json_error(array('message' => 'نوع الملف غير مدعوم: ' . $file['type']));
            return;
        }
        
        $base_dir = trailingslashit(get_template_directory()) . 'assets/images';
        
        // Ensure base directory exists
        if (!is_dir($base_dir)) {
            wp_mkdir_p($base_dir);
        }
        
        // Determine target directory
        if ($key === 'general') {
            $target_dir = $base_dir;
        } else {
            $folders = glob(trailingslashit($base_dir) . '*', GLOB_ONLYDIR);
            $target_dir = null;
            foreach ($folders as $folder_path) {
                $folder_name = basename($folder_path);
                $folder_key = sanitize_title($folder_name);
                // Compare both the sanitized key and the original folder name
                if ($folder_key === $key || $folder_name === $key) {
                    $target_dir = $folder_path;
                    break;
                }
            }
            if (!$target_dir) {
                wp_send_json_error(array('message' => 'القسم غير موجود. Key: ' . $key));
                return;
            }
        }
        
        // Sanitize filename
        $filename = sanitize_file_name($file['name']);
        $target_path = trailingslashit($target_dir) . $filename;
        
        // Check if file already exists
        if (file_exists($target_path)) {
            // Add timestamp to filename
            $path_info = pathinfo($filename);
            $filename = $path_info['filename'] . '_' . time() . '.' . $path_info['extension'];
            $target_path = trailingslashit($target_dir) . $filename;
        }
        
        // Move uploaded file
        if (move_uploaded_file($file['tmp_name'], $target_path)) {
            // Verify file was moved
            if (!file_exists($target_path)) {
                wp_send_json_error(array('message' => 'فشل رفع الصورة - الملف غير موجود بعد الرفع'));
                return;
            }
            
            $base_uri = trailingslashit(get_template_directory_uri()) . 'assets/images';
            $url = ($key === 'general')
                ? ep_assets_images_url($base_uri, array(basename($target_path)))
                : ep_assets_images_url($base_uri, array(basename($target_dir), basename($target_path)));
            
            wp_send_json_success(array(
                'filename' => basename($target_path),
                'url' => $url,
            ));
        } else {
            $error_msg = 'فشل رفع الصورة';
            if (!is_writable($target_dir)) {
                $error_msg .= ' - المجلد غير قابل للكتابة';
            }
            wp_send_json_error(array('message' => $error_msg));
        }
    }
    
    /**
     * Delete image from section (AJAX)
     */
    public function ajax_delete_image() {
        check_ajax_referer('ep_catalog_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'غير مصرح'));
            return;
        }
        
        $key = sanitize_text_field($_POST['key'] ?? '');
        $filename = sanitize_file_name($_POST['filename'] ?? '');
        
        $base_dir = trailingslashit(get_template_directory()) . 'assets/images';
        
        // Determine target directory
        if ($key === 'general') {
            $target_path = trailingslashit($base_dir) . $filename;
        } else {
            $folders = glob(trailingslashit($base_dir) . '*', GLOB_ONLYDIR);
            $target_path = null;
            foreach ($folders as $folder_path) {
                $folder_name = basename($folder_path);
                if (sanitize_title($folder_name) === $key) {
                    $target_path = trailingslashit($folder_path) . $filename;
                    break;
                }
            }
            if (!$target_path) {
                wp_send_json_error(array('message' => 'القسم غير موجود'));
                return;
            }
        }
        
        if (file_exists($target_path) && is_file($target_path)) {
            if (unlink($target_path)) {
                wp_send_json_success(array('message' => 'تم حذف الصورة بنجاح'));
            } else {
                wp_send_json_error(array('message' => 'فشل حذف الصورة'));
            }
        } else {
            wp_send_json_error(array('message' => 'الصورة غير موجودة'));
        }
    }
    
    /**
     * Set section background image (AJAX)
     */
    public function ajax_set_section_bg() {
        // Set proper headers
        header('Content-Type: application/json');
        
        // Verify nonce
        $nonce = isset($_POST['nonce']) ? $_POST['nonce'] : '';
        if (empty($nonce) || !wp_verify_nonce($nonce, 'ep_catalog_nonce')) {
            wp_send_json_error(array('message' => 'خطأ في التحقق من الأمان. Nonce: ' . substr($nonce, 0, 10)));
            return;
        }
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'غير مصرح'));
            return;
        }
        
        $key = isset($_POST['key']) ? sanitize_text_field($_POST['key']) : '';
        $image_url = isset($_POST['image_url']) ? esc_url_raw($_POST['image_url']) : '';
        
        // Debug
        
        if (empty($key)) {
            wp_send_json_error(array('message' => 'مفتاح القسم مطلوب'));
            return;
        }
        
        // Validate URL format
        if (!empty($image_url) && !filter_var($image_url, FILTER_VALIDATE_URL)) {
            wp_send_json_error(array('message' => 'رابط الصورة غير صحيح'));
            return;
        }
        
        if (empty($image_url)) {
            // Remove background image
            $deleted = delete_option('ep_catalog_section_bg_' . $key);
            wp_send_json_success(array('message' => 'تم حذف خلفية القسم'));
        } else {
            // Set background image
            $updated = update_option('ep_catalog_section_bg_' . $key, $image_url);
            wp_send_json_success(array('message' => 'تم حفظ خلفية القسم', 'image_url' => $image_url));
        }
    }
    
    /**
     * Reorder catalog sections (AJAX)
     */
    public function ajax_reorder_sections() {
        // Set proper headers
        header('Content-Type: application/json');
        
        // Verify nonce
        $nonce = isset($_POST['nonce']) ? $_POST['nonce'] : '';
        if (empty($nonce) || !wp_verify_nonce($nonce, 'ep_catalog_nonce')) {
            wp_send_json_error(array('message' => 'خطأ في التحقق من الأمان'));
            return;
        }
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'غير مصرح'));
            return;
        }
        
        $order = isset($_POST['order']) ? $_POST['order'] : array();
        
        // Debug
        
        if (empty($order) || !is_array($order)) {
            wp_send_json_error(array('message' => 'ترتيب غير صحيح'));
            return;
        }
        
        // Save order as option
        $sanitized_order = array();
        foreach ($order as $key) {
            $sanitized_order[] = sanitize_text_field($key);
        }
        
        $updated = update_option('ep_catalog_sections_order', $sanitized_order);
        
        wp_send_json_success(array('message' => 'تم حفظ الترتيب بنجاح'));
    }
    
    /**
     * Rename catalog section (AJAX)
     */
    public function ajax_rename_section() {
        // Verify nonce
        $nonce = isset($_POST['nonce']) ? $_POST['nonce'] : '';
        if (empty($nonce) || !wp_verify_nonce($nonce, 'ep_catalog_nonce')) {
            wp_send_json_error(array('message' => 'خطأ في التحقق من الأمان'));
            return;
        }
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'غير مصرح'));
            return;
        }
        
        $key = isset($_POST['key']) ? sanitize_text_field($_POST['key']) : '';
        $new_title = isset($_POST['title']) ? sanitize_text_field($_POST['title']) : '';
        
        
        if (empty($key)) {
            wp_send_json_error(array('message' => 'مفتاح القسم مطلوب'));
            return;
        }
        
        if (empty($new_title)) {
            wp_send_json_error(array('message' => 'اسم القسم مطلوب'));
            return;
        }
        
        if ($key === 'general') {
            wp_send_json_error(array('message' => 'لا يمكن تعديل اسم قسم الصور العامة'));
            return;
        }
        
        $base_dir = trailingslashit(get_template_directory()) . 'assets/images';
        
        if (!is_dir($base_dir)) {
            wp_send_json_error(array('message' => 'مجلد الصور غير موجود'));
            return;
        }
        
        $folders = glob(trailingslashit($base_dir) . '*', GLOB_ONLYDIR);
        
        if (empty($folders)) {
            wp_send_json_error(array('message' => 'لا توجد أقسام'));
            return;
        }
        
        $found = false;
        $old_folder_path = null;
        $old_folder_name = '';
        
        foreach ($folders as $folder_path) {
            $folder_name = basename($folder_path);
            $folder_key = sanitize_title($folder_name);
            
            if ($folder_key === $key || $folder_name === $key) {
                $old_folder_path = $folder_path;
                $old_folder_name = $folder_name;
                $found = true;
                break;
            }
        }
        
        if (!$found) {
            wp_send_json_error(array('message' => 'القسم غير موجود'));
            return;
        }
        
        // Generate new folder name
        $new_folder_name = sanitize_file_name($new_title);
        
        if (empty($new_folder_name)) {
            wp_send_json_error(array('message' => 'اسم القسم غير صحيح'));
            return;
        }
        
        $new_folder_path = trailingslashit($base_dir) . $new_folder_name;
        
        // Check if new name already exists
        if (file_exists($new_folder_path) && $new_folder_name !== $old_folder_name) {
            wp_send_json_error(array('message' => 'اسم القسم موجود بالفعل'));
            return;
        }
        
        // Rename folder
        if ($new_folder_name !== $old_folder_name) {
            // Get old background image BEFORE renaming - try multiple keys
            $old_bg = '';
            $old_bg_option_key = '';
            
            // Try 1: Using the provided key
            $key_option = 'ep_catalog_section_bg_' . $key;
            $old_bg = get_option($key_option, '');
            if (!empty($old_bg)) {
                $old_bg_option_key = $key_option;
            }
            
            // Try 2: Using sanitize_title of old folder name
            if (empty($old_bg)) {
                $old_folder_name_key = sanitize_title($old_folder_name);
                $folder_name_option = 'ep_catalog_section_bg_' . $old_folder_name_key;
                $old_bg = get_option($folder_name_option, '');
                if (!empty($old_bg)) {
                    $old_bg_option_key = $folder_name_option;
                }
            }
            
            // Try 3: Using the exact old folder name (in case it's already sanitized)
            if (empty($old_bg)) {
                $exact_folder_option = 'ep_catalog_section_bg_' . $old_folder_name;
                $old_bg = get_option($exact_folder_option, '');
                if (!empty($old_bg)) {
                    $old_bg_option_key = $exact_folder_option;
                }
            }
            
            
            if (!@rename($old_folder_path, $new_folder_path)) {
                $error = error_get_last();
                wp_send_json_error(array('message' => 'فشل تعديل اسم القسم. تحقق من الصلاحيات.'));
                return;
            }
            
            // Calculate new key from new folder name
            $new_key = sanitize_title($new_folder_name);
            $new_bg_option_key = 'ep_catalog_section_bg_' . $new_key;
            
            
            // Update background image option key if exists
            if (!empty($old_bg) && !empty($old_bg_option_key)) {
                // Save to new key FIRST
                $updated = update_option($new_bg_option_key, $old_bg);
                
                // Only delete old key if it's different from new key
                if ($old_bg_option_key !== $new_bg_option_key) {
                    $deleted = delete_option($old_bg_option_key);
                }
            }
            
            // Update order if exists
            $saved_order = get_option('ep_catalog_sections_order', array());
            if (!empty($saved_order) && is_array($saved_order)) {
                $key_index = array_search($key, $saved_order);
                if ($key_index === false) {
                    // Try searching by old folder name
                    $old_folder_name_key = sanitize_title($old_folder_name);
                    $key_index = array_search($old_folder_name_key, $saved_order);
                }
                if ($key_index !== false) {
                    $saved_order[$key_index] = $new_key;
                    update_option('ep_catalog_sections_order', $saved_order);
                }
            }
            
        }
        
        wp_send_json_success(array(
            'message' => 'تم تعديل اسم القسم بنجاح',
            'new_key' => sanitize_title($new_folder_name),
            'new_title' => $new_title,
        ));
    }
}

new EP_Catalog_Manager();
