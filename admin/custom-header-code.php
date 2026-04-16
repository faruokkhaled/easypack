<?php
/**
 * Custom Header Code Manager
 * إدارة الأكواد المخصصة في الهيدر
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Register admin menu
 */
function ep_add_custom_header_code_menu() {
    add_submenu_page(
        'options-general.php',
        'أكواد الهيدر المخصصة',
        'أكواد الهيدر',
        'manage_options',
        'ep-custom-header-code',
        'ep_render_custom_header_code_page'
    );
}
add_action('admin_menu', 'ep_add_custom_header_code_menu');

/**
 * Enqueue scripts and styles
 */
function ep_enqueue_custom_header_code_assets($hook) {
    if ($hook !== 'settings_page_ep-custom-header-code') {
        return;
    }
    
    wp_enqueue_style('ep-custom-header-code', get_template_directory_uri() . '/admin/css/custom-header-code.css', array(), '1.0.0');
    wp_enqueue_script('ep-custom-header-code', get_template_directory_uri() . '/admin/js/custom-header-code.js', array('jquery'), '1.0.0', true);
}
add_action('admin_enqueue_scripts', 'ep_enqueue_custom_header_code_assets');

/**
 * Save custom header code
 */
function ep_save_custom_header_code() {
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => 'Unauthorized'));
    }
    
    check_ajax_referer('ep_custom_header_code_nonce', 'nonce');
    
    $code = isset($_POST['code']) ? wp_unslash($_POST['code']) : '';
    
    // Remove slashes if added by WordPress
    $code = stripslashes($code);
    
    // Basic validation - check for dangerous patterns before saving
    
    // Basic validation - check for common malicious patterns
    $dangerous_patterns = array(
        '/eval\s*\(/i',
        '/javascript:/i',
        '/onerror\s*=/i',
        '/onload\s*=/i',
    );
    
    foreach ($dangerous_patterns as $pattern) {
        if (preg_match($pattern, $code)) {
            wp_send_json_error(array('message' => 'الكود يحتوي على أنماط غير آمنة'));
            return;
        }
    }
    
    update_option('ep_custom_header_code', $code);
    
    wp_send_json_success(array('message' => 'تم حفظ الكود بنجاح'));
}
add_action('wp_ajax_ep_save_custom_header_code', 'ep_save_custom_header_code');

/**
 * Render custom header code page
 */
function ep_render_custom_header_code_page() {
    $saved_code = get_option('ep_custom_header_code', '');
    
    ?>
    <div class="wrap ep-custom-header-code-page">
        <h1>
            <span class="dashicons dashicons-editor-code"></span>
            أكواد الهيدر المخصصة
        </h1>
        
        <div class="ep-header-code-info">
            <div class="ep-info-card">
                <h2>📝 معلومات مهمة</h2>
                <ul>
                    <li>يمكنك إضافة أكواد Google Analytics أو Google Tag Manager هنا</li>
                    <li>سيتم إضافة الكود تلقائياً في <code>&lt;head&gt;</code> من الموقع</li>
                    <li>الكود سيظهر في جميع صفحات الموقع</li>
                    <li>تأكد من نسخ الكود بشكل صحيح من Google</li>
                </ul>
            </div>
        </div>
        
        <form id="epCustomHeaderCodeForm" class="ep-code-form">
            <div class="ep-form-section">
                <label for="epHeaderCode">
                    <strong>الكود المخصص للهيدر</strong>
                    <span class="ep-label-hint">أضف أكواد Google Analytics، Google Tag Manager، أو أي كود آخر</span>
                </label>
                <textarea 
                    id="epHeaderCode" 
                    name="ep_header_code" 
                    rows="15" 
                    class="ep-code-textarea"
                    placeholder="<!-- مثال: Google Analytics -->
<script async src='https://www.googletagmanager.com/gtag/js?id=GA_MEASUREMENT_ID'></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());
  gtag('config', 'GA_MEASUREMENT_ID');
</script>"
                ><?php echo esc_textarea($saved_code); ?></textarea>
                <p class="ep-field-description">
                    💡 <strong>نصيحة:</strong> يمكنك نسخ الكود مباشرة من Google Analytics أو Google Tag Manager ولصقه هنا.
                </p>
            </div>
            
            <div class="ep-form-actions">
                <button type="submit" class="button button-primary ep-save-btn">
                    <span class="dashicons dashicons-yes"></span>
                    حفظ الكود
                </button>
                <button type="button" class="button ep-preview-btn" id="epPreviewBtn">
                    <span class="dashicons dashicons-visibility"></span>
                    معاينة الكود
                </button>
                <button type="button" class="button ep-clear-btn" id="epClearBtn">
                    <span class="dashicons dashicons-trash"></span>
                    مسح الكود
                </button>
            </div>
        </form>
        
        <div class="ep-code-examples">
            <h2>📚 أمثلة على الأكواد</h2>
            
            <div class="ep-example-card">
                <h3>Google Analytics 4 (GA4)</h3>
                <pre><code>&lt;script async src="https://www.googletagmanager.com/gtag/js?id=G-XXXXXXXXXX"&gt;&lt;/script&gt;
&lt;script&gt;
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());
  gtag('config', 'G-XXXXXXXXXX');
&lt;/script&gt;</code></pre>
                <button type="button" class="button ep-copy-example-btn" data-example="ga4">نسخ المثال</button>
            </div>
            
            <div class="ep-example-card">
                <h3>Google Tag Manager</h3>
                <pre><code>&lt;!-- Google Tag Manager --&gt;
&lt;script&gt;(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
j=d.createElement(s),dl=l!='dataLayer'?'&amp;l='+l:'';j.async=true;j.src=
'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
})(window,document,'script','dataLayer','GTM-XXXXXXX');&lt;/script&gt;
&lt;!-- End Google Tag Manager --&gt;</code></pre>
                <button type="button" class="button ep-copy-example-btn" data-example="gtm">نسخ المثال</button>
            </div>
            
            <div class="ep-example-card">
                <h3>Meta Pixel (Facebook)</h3>
                <pre><code>&lt;script&gt;
  !function(f,b,e,v,n,t,s)
  {if(f.fbq)return;n=f.fbq=function(){n.callMethod?
  n.callMethod.apply(n,arguments):n.queue.push(arguments)};
  if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
  n.queue=[];t=b.createElement(e);t.async=!0;
  t.src=v;s=b.getElementsByTagName(e)[0];
  s.parentNode.insertBefore(t,s)}(window, document,'script',
  'https://connect.facebook.net/en_US/fbevents.js');
  fbq('init', 'YOUR_PIXEL_ID');
  fbq('track', 'PageView');
&lt;/script&gt;
&lt;noscript&gt;&lt;img height="1" width="1" style="display:none"
  src="https://www.facebook.com/tr?id=YOUR_PIXEL_ID&amp;ev=PageView&amp;noscript=1"
/&gt;&lt;/noscript&gt;</code></pre>
                <button type="button" class="button ep-copy-example-btn" data-example="pixel">نسخ المثال</button>
            </div>
        </div>
    </div>
    
    <script type="text/javascript">
    var epCustomHeaderCode = {
        ajax_url: '<?php echo admin_url('admin-ajax.php'); ?>',
        nonce: '<?php echo wp_create_nonce('ep_custom_header_code_nonce'); ?>'
    };
    </script>
    <?php
}

/**
 * Add custom header code to site head
 */
function ep_add_custom_header_code_to_head() {
    $code = get_option('ep_custom_header_code', '');
    
    if (!empty($code)) {
        // Output the code directly (it's already sanitized when saved)
        echo "\n<!-- Custom Header Code -->\n";
        echo $code;
        echo "\n<!-- End Custom Header Code -->\n";
    }
}
add_action('wp_head', 'ep_add_custom_header_code_to_head', 1);
