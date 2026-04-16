<?php
/**
 * Analytics Dashboard - لوحة تحليلات الموقع
 * نظام تتبع شامل للزيارات والإحصائيات
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Create analytics table on activation
 */
function ep_create_analytics_table() {
    global $wpdb;
    
    $table_name = $wpdb->prefix . 'ep_analytics';
    $charset_collate = $wpdb->get_charset_collate();
    
    $sql = "CREATE TABLE IF NOT EXISTS $table_name (
        id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        session_id varchar(255) NOT NULL,
        page_url varchar(500) NOT NULL,
        page_title varchar(500) DEFAULT NULL,
        referrer varchar(500) DEFAULT NULL,
        user_agent text DEFAULT NULL,
        ip_address varchar(45) DEFAULT NULL,
        country varchar(100) DEFAULT NULL,
        city varchar(100) DEFAULT NULL,
        device_type varchar(50) DEFAULT NULL,
        browser varchar(100) DEFAULT NULL,
        os varchar(100) DEFAULT NULL,
        screen_resolution varchar(50) DEFAULT NULL,
        visit_duration int(11) DEFAULT 0,
        page_views int(11) DEFAULT 1,
        is_bounce tinyint(1) DEFAULT 1,
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY session_id (session_id),
        KEY created_at (created_at),
        KEY page_url (page_url(255))
    ) $charset_collate;";
    
    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
}

/**
 * Register admin menu
 */
function ep_add_analytics_dashboard_menu() {
    add_menu_page(
        'لوحة التحليلات',
        'التحليلات',
        'manage_options',
        'ep-analytics-dashboard',
        'ep_render_analytics_dashboard',
        'dashicons-chart-line',
        3
    );
}
add_action('admin_menu', 'ep_add_analytics_dashboard_menu');

/**
 * Enqueue scripts and styles
 */
function ep_enqueue_analytics_dashboard_assets($hook) {
    if ($hook !== 'toplevel_page_ep-analytics-dashboard') {
        return;
    }
    
    wp_enqueue_style('ep-analytics-dashboard', get_template_directory_uri() . '/admin/css/analytics-dashboard.css', array(), '1.0.0');
    wp_enqueue_script('chart-js', 'https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js', array(), '4.4.0', true);
    wp_enqueue_script('ep-analytics-dashboard', get_template_directory_uri() . '/admin/js/analytics-dashboard.js', array('jquery', 'chart-js'), '1.0.0', true);
    
    wp_localize_script('ep-analytics-dashboard', 'epAnalytics', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('ep_analytics_nonce'),
    ));
}
add_action('admin_enqueue_scripts', 'ep_enqueue_analytics_dashboard_assets');

/**
 * Track page visit from frontend
 */
function ep_track_visit() {
    // Allow both logged in and non-logged in users
    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'ep_analytics_nonce')) {
        wp_send_json_error(array('message' => 'Invalid nonce'));
        return;
    }
    
    global $wpdb;
    $table_name = $wpdb->prefix . 'ep_analytics';
    
    // Get visitor data
    $session_id = isset($_POST['session_id']) ? sanitize_text_field($_POST['session_id']) : 'ep_' . time() . '_' . wp_generate_password(8, false);
    $page_url = isset($_POST['page_url']) ? esc_url_raw($_POST['page_url']) : '';
    $page_title = isset($_POST['page_title']) ? sanitize_text_field($_POST['page_title']) : '';
    $referrer = isset($_POST['referrer']) ? esc_url_raw($_POST['referrer']) : '';
    $user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field($_SERVER['HTTP_USER_AGENT']) : '';
    $ip_address = ep_get_client_ip();
    
    // Get location info (simplified - can be enhanced with GeoIP API)
    $country = '';
    $city = '';
    if (!empty($ip_address) && $ip_address !== '127.0.0.1' && $ip_address !== '::1') {
        // Try to get location from IP (basic detection)
        $location = ep_get_location_from_ip($ip_address);
        $country = $location['country'] ?? '';
        $city = $location['city'] ?? '';
    }
    
    // Detect device and browser
    $device_type = ep_detect_device_type($user_agent);
    $browser = ep_detect_browser($user_agent);
    $os = ep_detect_os($user_agent);
    $screen_resolution = isset($_POST['screen_resolution']) ? sanitize_text_field($_POST['screen_resolution']) : '';
    $visit_duration = isset($_POST['visit_duration']) ? intval($_POST['visit_duration']) : 0;
    
    // Check if this is a new page view for the same session (within 30 minutes)
    $existing = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM $table_name 
        WHERE session_id = %s 
        AND page_url = %s 
        AND created_at >= DATE_SUB(NOW(), INTERVAL 30 MINUTE)
        ORDER BY id DESC LIMIT 1",
        $session_id,
        $page_url
    ));
    
    if ($existing) {
        // Update existing visit (same page, same session, within 30 min)
        $wpdb->update(
            $table_name,
            array(
                'page_views' => $existing->page_views + 1,
                'visit_duration' => max($existing->visit_duration, $visit_duration),
                'updated_at' => current_time('mysql'),
            ),
            array('id' => $existing->id)
        );
    } else {
        // Check if session exists today (different page)
        $session_exists = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_name 
            WHERE session_id = %s 
            AND DATE(created_at) = CURDATE() 
            ORDER BY id DESC LIMIT 1",
            $session_id
        ));
        
        if ($session_exists) {
            // Same session, different page - update page views count
            $wpdb->update(
                $table_name,
                array(
                    'page_views' => $session_exists->page_views + 1,
                ),
                array('id' => $session_exists->id)
            );
        }
        
        // Insert new visit record
        $wpdb->insert(
            $table_name,
            array(
                'session_id' => $session_id,
                'page_url' => $page_url,
                'page_title' => $page_title,
                'referrer' => $referrer,
                'user_agent' => $user_agent,
                'ip_address' => $ip_address,
                'country' => $country,
                'city' => $city,
                'device_type' => $device_type,
                'browser' => $browser,
                'os' => $os,
                'screen_resolution' => $screen_resolution,
                'visit_duration' => $visit_duration,
                'page_views' => 1,
                'is_bounce' => empty($referrer) ? 1 : 0,
                'created_at' => current_time('mysql'),
                'updated_at' => current_time('mysql'),
            )
        );
    }
    
    wp_send_json_success(array('message' => 'Visit tracked', 'session_id' => $session_id));
}
add_action('wp_ajax_ep_track_visit', 'ep_track_visit');
add_action('wp_ajax_nopriv_ep_track_visit', 'ep_track_visit');

/**
 * Get analytics data via AJAX
 */
function ep_get_analytics_data() {
    check_ajax_referer('ep_analytics_nonce', 'nonce');
    
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => 'Unauthorized'));
    }
    
    $period = isset($_POST['period']) ? sanitize_text_field($_POST['period']) : '7';
    
    global $wpdb;
    $table_name = $wpdb->prefix . 'ep_analytics';
    
    // Get visits data
    $visits = $wpdb->get_results($wpdb->prepare(
        "SELECT DATE(created_at) as date, COUNT(DISTINCT session_id) as unique_visits, COUNT(*) as total_visits, SUM(page_views) as page_views
        FROM $table_name
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL %d DAY)
        GROUP BY DATE(created_at)
        ORDER BY date ASC",
        $period
    ));
    
    // Get top pages
    $top_pages = $wpdb->get_results($wpdb->prepare(
        "SELECT page_url, page_title, COUNT(*) as visits, SUM(page_views) as views
        FROM $table_name
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL %d DAY)
        GROUP BY page_url
        ORDER BY visits DESC
        LIMIT 10",
        $period
    ));
    
    // Get device stats
    $device_stats = $wpdb->get_results($wpdb->prepare(
        "SELECT device_type, COUNT(DISTINCT session_id) as visits
        FROM $table_name
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL %d DAY)
        GROUP BY device_type",
        $period
    ));
    
    // Get browser stats
    $browser_stats = $wpdb->get_results($wpdb->prepare(
        "SELECT browser, COUNT(DISTINCT session_id) as visits
        FROM $table_name
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL %d DAY)
        GROUP BY browser
        ORDER BY visits DESC
        LIMIT 5",
        $period
    ));
    
    // Get today's stats
    $today_stats = $wpdb->get_row(
        "SELECT 
            COUNT(DISTINCT session_id) as unique_visits_today,
            COUNT(*) as total_visits_today,
            SUM(page_views) as page_views_today
        FROM $table_name
        WHERE DATE(created_at) = CURDATE()"
    );
    
    // Get total stats
    $total_stats = $wpdb->get_row(
        "SELECT 
            COUNT(DISTINCT session_id) as total_unique_visits,
            COUNT(*) as total_visits,
            SUM(page_views) as total_page_views
        FROM $table_name"
    );
    
    wp_send_json_success(array(
        'visits' => $visits,
        'top_pages' => $top_pages,
        'device_stats' => $device_stats,
        'browser_stats' => $browser_stats,
        'today_stats' => $today_stats,
        'total_stats' => $total_stats,
    ));
}
add_action('wp_ajax_ep_get_analytics_data', 'ep_get_analytics_data');

/**
 * Render analytics dashboard page
 */
function ep_render_analytics_dashboard() {
    // Create table if not exists
    ep_create_analytics_table();
    
    global $wpdb;
    $table_name = $wpdb->prefix . 'ep_analytics';
    
    // Get today's stats
    $today_stats = $wpdb->get_row(
        "SELECT 
            COUNT(DISTINCT session_id) as unique_visits,
            COUNT(*) as total_visits,
            SUM(page_views) as page_views
        FROM $table_name
        WHERE DATE(created_at) = CURDATE()"
    );
    
    // Get yesterday's stats
    $yesterday_stats = $wpdb->get_row(
        "SELECT 
            COUNT(DISTINCT session_id) as unique_visits,
            COUNT(*) as total_visits,
            SUM(page_views) as page_views
        FROM $table_name
        WHERE DATE(created_at) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)"
    );
    
    // Get total stats
    $total_stats = $wpdb->get_row(
        "SELECT 
            COUNT(DISTINCT session_id) as total_unique_visits,
            COUNT(*) as total_visits,
            SUM(page_views) as total_page_views
        FROM $table_name"
    );
    
    // Get recent visits with full details
    $recent_visits = $wpdb->get_results(
        "SELECT * FROM $table_name ORDER BY created_at DESC LIMIT 50"
    );
    
    ?>
    <div class="wrap ep-analytics-dashboard">
        <h1>
            <span class="dashicons dashicons-chart-line"></span>
            لوحة التحليلات
        </h1>
        
        <!-- Stats Cards -->
        <div class="ep-stats-grid">
            <div class="ep-stat-card">
                <div class="ep-stat-icon">👥</div>
                <div class="ep-stat-content">
                    <div class="ep-stat-label">الزوار اليوم</div>
                    <div class="ep-stat-value"><?php echo esc_html($today_stats->unique_visits ?? 0); ?></div>
                    <?php if ($yesterday_stats): ?>
                        <div class="ep-stat-change <?php echo ($today_stats->unique_visits ?? 0) >= ($yesterday_stats->unique_visits ?? 0) ? 'positive' : 'negative'; ?>">
                            <?php 
                            $change = ($yesterday_stats->unique_visits ?? 0) > 0 
                                ? round((($today_stats->unique_visits ?? 0) - ($yesterday_stats->unique_visits ?? 0)) / ($yesterday_stats->unique_visits ?? 0) * 100)
                                : 0;
                            echo $change > 0 ? '+' : '';
                            echo esc_html($change);
                            ?>% من أمس
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="ep-stat-card">
                <div class="ep-stat-icon">📊</div>
                <div class="ep-stat-content">
                    <div class="ep-stat-label">الزيارات اليوم</div>
                    <div class="ep-stat-value"><?php echo esc_html($today_stats->total_visits ?? 0); ?></div>
                    <?php if ($yesterday_stats): ?>
                        <div class="ep-stat-change <?php echo ($today_stats->total_visits ?? 0) >= ($yesterday_stats->total_visits ?? 0) ? 'positive' : 'negative'; ?>">
                            <?php 
                            $change = ($yesterday_stats->total_visits ?? 0) > 0 
                                ? round((($today_stats->total_visits ?? 0) - ($yesterday_stats->total_visits ?? 0)) / ($yesterday_stats->total_visits ?? 0) * 100)
                                : 0;
                            echo $change > 0 ? '+' : '';
                            echo esc_html($change);
                            ?>% من أمس
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="ep-stat-card">
                <div class="ep-stat-icon">👁️</div>
                <div class="ep-stat-content">
                    <div class="ep-stat-label">مشاهدات الصفحات اليوم</div>
                    <div class="ep-stat-value"><?php echo esc_html($today_stats->page_views ?? 0); ?></div>
                    <?php if ($yesterday_stats): ?>
                        <div class="ep-stat-change <?php echo ($today_stats->page_views ?? 0) >= ($yesterday_stats->page_views ?? 0) ? 'positive' : 'negative'; ?>">
                            <?php 
                            $change = ($yesterday_stats->page_views ?? 0) > 0 
                                ? round((($today_stats->page_views ?? 0) - ($yesterday_stats->page_views ?? 0)) / ($yesterday_stats->page_views ?? 0) * 100)
                                : 0;
                            echo $change > 0 ? '+' : '';
                            echo esc_html($change);
                            ?>% من أمس
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="ep-stat-card">
                <div class="ep-stat-icon">🌐</div>
                <div class="ep-stat-content">
                    <div class="ep-stat-label">إجمالي الزوار</div>
                    <div class="ep-stat-value"><?php echo esc_html($total_stats->total_unique_visits ?? 0); ?></div>
                    <div class="ep-stat-subtitle">منذ البداية</div>
                </div>
            </div>
        </div>
        
        <!-- Period Filter -->
        <div class="ep-period-filter">
            <button class="ep-period-btn active" data-period="7">7 أيام</button>
            <button class="ep-period-btn" data-period="30">30 يوم</button>
            <button class="ep-period-btn" data-period="90">90 يوم</button>
            <button class="ep-period-btn" data-period="365">سنة</button>
        </div>
        
        <!-- Charts Section -->
        <div class="ep-charts-grid">
            <div class="ep-chart-card">
                <h2>الزيارات اليومية</h2>
                <canvas id="visitsChart"></canvas>
            </div>
            
            <div class="ep-chart-card">
                <h2>الأجهزة</h2>
                <canvas id="devicesChart"></canvas>
            </div>
        </div>
        
        <!-- Top Pages & Recent Visits -->
        <div class="ep-data-grid">
            <div class="ep-data-card">
                <h2>الصفحات الأكثر زيارة</h2>
                <div id="topPagesList" class="ep-list">
                    <div class="ep-loading">جاري التحميل...</div>
                </div>
            </div>
            
            <div class="ep-data-card">
                <h2>الزيارات الأخيرة</h2>
                <div class="ep-recent-visits">
                    <?php if ($recent_visits): ?>
                        <table class="ep-visits-table">
                            <thead>
                                <tr>
                                    <th>الصفحة</th>
                                    <th>الجهاز / OS</th>
                                    <th>المتصفح</th>
                                    <th>الموقع</th>
                                    <th>IP</th>
                                    <th>المصدر</th>
                                    <th>المشاهدات</th>
                                    <th>الوقت الفعلي</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_visits as $visit): ?>
                                    <tr>
                                        <td>
                                            <div class="ep-visit-page">
                                                <strong><?php echo esc_html($visit->page_title ?: 'بدون عنوان'); ?></strong>
                                                <small title="<?php echo esc_attr($visit->page_url); ?>">
                                                    <?php 
                                                    $url_display = esc_html($visit->page_url);
                                                    if (strlen($url_display) > 50) {
                                                        $url_display = substr($url_display, 0, 50) . '...';
                                                    }
                                                    echo $url_display;
                                                    ?>
                                                </small>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="ep-visit-device">
                                                <strong><?php echo esc_html($visit->device_type ?: 'غير معروف'); ?></strong>
                                                <small><?php echo esc_html($visit->os ?: 'غير معروف'); ?></small>
                                                <?php if ($visit->screen_resolution): ?>
                                                    <small class="ep-resolution"><?php echo esc_html($visit->screen_resolution); ?></small>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td><?php echo esc_html($visit->browser ?: 'غير معروف'); ?></td>
                                        <td>
                                            <?php if ($visit->country): ?>
                                                <strong><?php echo esc_html($visit->country); ?></strong>
                                                <?php if ($visit->city): ?>
                                                    <small><?php echo esc_html($visit->city); ?></small>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="ep-unknown">غير معروف</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <code class="ep-ip-address"><?php echo esc_html($visit->ip_address ?: 'غير معروف'); ?></code>
                                        </td>
                                        <td>
                                            <?php if ($visit->referrer): ?>
                                                <a href="<?php echo esc_url($visit->referrer); ?>" target="_blank" class="ep-referrer-link" title="<?php echo esc_attr($visit->referrer); ?>">
                                                    <?php 
                                                    $ref_display = esc_html(parse_url($visit->referrer, PHP_URL_HOST) ?: $visit->referrer);
                                                    if (strlen($ref_display) > 30) {
                                                        $ref_display = substr($ref_display, 0, 30) . '...';
                                                    }
                                                    echo $ref_display;
                                                    ?>
                                                </a>
                                            <?php else: ?>
                                                <span class="ep-direct">مباشر</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="ep-page-views"><?php echo esc_html($visit->page_views); ?></span>
                                        </td>
                                        <td>
                                            <div class="ep-visit-time">
                                                <strong><?php echo date_i18n('H:i', strtotime($visit->created_at)); ?></strong>
                                                <small><?php echo date_i18n('Y/m/d', strtotime($visit->created_at)); ?></small>
                                                <small class="ep-time-ago"><?php echo human_time_diff(strtotime($visit->created_at), current_time('timestamp')) . ' مضت'; ?></small>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p class="ep-no-data">لا توجد زيارات حتى الآن</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php
}

/**
 * Helper: Get client IP address
 */
function ep_get_client_ip() {
    $ip_keys = array('HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'REMOTE_ADDR');
    foreach ($ip_keys as $key) {
        if (array_key_exists($key, $_SERVER) === true) {
            foreach (explode(',', $_SERVER[$key]) as $ip) {
                $ip = trim($ip);
                if (filter_var($ip, FILTER_VALIDATE_IP) !== false) {
                    // For local development, return as is
                    if ($ip === '127.0.0.1' || $ip === '::1') {
                        return $ip;
                    }
                    // For production, prefer public IPs
                    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
                        return $ip;
                    }
                }
            }
        }
    }
    return isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '0.0.0.0';
}

/**
 * Helper: Get location from IP (basic - can be enhanced with GeoIP service)
 */
function ep_get_location_from_ip($ip) {
    // Skip local IPs
    if ($ip === '127.0.0.1' || $ip === '::1' || strpos($ip, '192.168.') === 0 || strpos($ip, '10.') === 0) {
        return array('country' => 'Local', 'city' => 'Local');
    }
    
    // Try to get location using free API (ip-api.com - free tier)
    $url = "http://ip-api.com/json/{$ip}?fields=status,country,countryCode,city,region";
    $response = wp_remote_get($url, array('timeout' => 2));
    
    if (!is_wp_error($response) && wp_remote_retrieve_response_code($response) === 200) {
        $body = json_decode(wp_remote_retrieve_body($response), true);
        if (isset($body['status']) && $body['status'] === 'success') {
            return array(
                'country' => $body['country'] ?? '',
                'city' => $body['city'] ?? '',
            );
        }
    }
    
    return array('country' => '', 'city' => '');
}

/**
 * Helper: Detect device type
 */
function ep_detect_device_type($user_agent) {
    $user_agent = strtolower($user_agent);
    
    if (preg_match('/mobile|android|iphone|ipad|ipod|blackberry|iemobile|opera mini/i', $user_agent)) {
        if (preg_match('/tablet|ipad|playbook|silk/i', $user_agent)) {
            return 'Tablet';
        }
        return 'Mobile';
    }
    
    return 'Desktop';
}

/**
 * Helper: Detect browser
 */
function ep_detect_browser($user_agent) {
    $user_agent = strtolower($user_agent);
    
    if (strpos($user_agent, 'chrome') !== false && strpos($user_agent, 'edg') === false) {
        return 'Chrome';
    } elseif (strpos($user_agent, 'firefox') !== false) {
        return 'Firefox';
    } elseif (strpos($user_agent, 'safari') !== false && strpos($user_agent, 'chrome') === false) {
        return 'Safari';
    } elseif (strpos($user_agent, 'edg') !== false) {
        return 'Edge';
    } elseif (strpos($user_agent, 'opera') !== false || strpos($user_agent, 'opr') !== false) {
        return 'Opera';
    }
    
    return 'Other';
}

/**
 * Helper: Detect OS
 */
function ep_detect_os($user_agent) {
    $user_agent = strtolower($user_agent);
    
    if (strpos($user_agent, 'windows') !== false) {
        return 'Windows';
    } elseif (strpos($user_agent, 'mac') !== false) {
        return 'macOS';
    } elseif (strpos($user_agent, 'linux') !== false) {
        return 'Linux';
    } elseif (strpos($user_agent, 'android') !== false) {
        return 'Android';
    } elseif (strpos($user_agent, 'iphone') !== false || strpos($user_agent, 'ipad') !== false) {
        return 'iOS';
    }
    
    return 'Other';
}

/**
 * Add tracking script to frontend
 */
function ep_add_tracking_script() {
    $nonce = wp_create_nonce('ep_analytics_nonce');
    $ajax_url = admin_url('admin-ajax.php');
    ?>
    <script>
    (function() {
        'use strict';
        
        // Generate or get session ID (persist across page loads)
        let sessionId = localStorage.getItem('ep_session_id');
        if (!sessionId) {
            sessionId = 'ep_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
            localStorage.setItem('ep_session_id', sessionId);
        }
        
        let visitStartTime = Date.now();
        let pageViewTracked = false;
        
        // Track page view
        function trackVisit() {
            // Prevent duplicate tracking
            if (pageViewTracked && location.href === (trackVisit.lastUrl || '')) {
                return;
            }
            
            const visitDuration = Math.floor((Date.now() - visitStartTime) / 1000);
            const data = {
                action: 'ep_track_visit',
                nonce: '<?php echo esc_js($nonce); ?>',
                session_id: sessionId,
                page_url: window.location.href,
                page_title: document.title || '',
                referrer: document.referrer || '',
                screen_resolution: window.innerWidth + 'x' + window.innerHeight,
                visit_duration: visitDuration
            };
            
            // Use sendBeacon for better reliability
            const formData = new URLSearchParams(data);
            
            if (navigator.sendBeacon) {
                const blob = new Blob([formData.toString()], { type: 'application/x-www-form-urlencoded' });
                navigator.sendBeacon('<?php echo esc_url($ajax_url); ?>', blob);
            } else {
                // Fallback to fetch
                fetch('<?php echo esc_url($ajax_url); ?>', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: formData,
                    keepalive: true
                }).then(function(response) {
                    return response.json();
                }).then(function(result) {
                    if (result.success && result.data && result.data.session_id) {
                        sessionId = result.data.session_id;
                        localStorage.setItem('ep_session_id', sessionId);
                    }
                }).catch(function() {
                    // Silent fail - don't break user experience
                });
            }
            
            pageViewTracked = true;
            trackVisit.lastUrl = location.href;
            visitStartTime = Date.now();
        }
        
        // Track on page load
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', function() {
                setTimeout(trackVisit, 100);
            });
        } else {
            setTimeout(trackVisit, 100);
        }
        
        // Track when user leaves page
        window.addEventListener('beforeunload', function() {
            const visitDuration = Math.floor((Date.now() - visitStartTime) / 1000);
            const data = {
                action: 'ep_track_visit',
                nonce: '<?php echo esc_js($nonce); ?>',
                session_id: sessionId,
                page_url: window.location.href,
                page_title: document.title || '',
                referrer: document.referrer || '',
                screen_resolution: window.innerWidth + 'x' + window.innerHeight,
                visit_duration: visitDuration
            };
            
            const formData = new URLSearchParams(data);
            const blob = new Blob([formData.toString()], { type: 'application/x-www-form-urlencoded' });
            navigator.sendBeacon('<?php echo esc_url($ajax_url); ?>', blob);
        });
        
        // Track page views on navigation (for SPA or hash changes)
        let lastUrl = location.href;
        let urlCheckInterval = setInterval(function() {
            const currentUrl = location.href;
            if (currentUrl !== lastUrl) {
                lastUrl = currentUrl;
                pageViewTracked = false;
                visitStartTime = Date.now();
                setTimeout(trackVisit, 500);
            }
        }, 1000);
        
        // Track visibility changes (user switches tabs)
        document.addEventListener('visibilitychange', function() {
            if (document.hidden) {
                // User left the page
                const visitDuration = Math.floor((Date.now() - visitStartTime) / 1000);
                if (visitDuration > 0) {
                    const data = {
                        action: 'ep_track_visit',
                        nonce: '<?php echo esc_js($nonce); ?>',
                        session_id: sessionId,
                        page_url: window.location.href,
                        page_title: document.title || '',
                        referrer: document.referrer || '',
                        screen_resolution: window.innerWidth + 'x' + window.innerHeight,
                        visit_duration: visitDuration
                    };
                    const formData = new URLSearchParams(data);
                    const blob = new Blob([formData.toString()], { type: 'application/x-www-form-urlencoded' });
                    navigator.sendBeacon('<?php echo esc_url($ajax_url); ?>', blob);
                }
            } else {
                // User returned to the page
                visitStartTime = Date.now();
            }
        });
    })();
    </script>
    <?php
}
add_action('wp_footer', 'ep_add_tracking_script');
