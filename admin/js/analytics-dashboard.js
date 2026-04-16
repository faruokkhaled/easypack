/**
 * Analytics Dashboard JavaScript
 * منطق عرض البيانات والرسوم البيانية
 */

(function($) {
    'use strict';
    
    let visitsChart = null;
    let devicesChart = null;
    let currentPeriod = 7;
    
    $(document).ready(function() {
        // Initialize
        loadAnalyticsData();
        
        // Period filter buttons
        $('.ep-period-btn').on('click', function() {
            $('.ep-period-btn').removeClass('active');
            $(this).addClass('active');
            currentPeriod = $(this).data('period');
            loadAnalyticsData();
        });
        
        // Auto refresh every 60 seconds
        setInterval(function() {
            loadAnalyticsData();
        }, 60000);
    });
    
    /**
     * Load analytics data
     */
    function loadAnalyticsData() {
        $.ajax({
            url: epAnalytics.ajax_url,
            type: 'POST',
            data: {
                action: 'ep_get_analytics_data',
                nonce: epAnalytics.nonce,
                period: currentPeriod
            },
            success: function(response) {
                if (response.success) {
                    renderCharts(response.data);
                    renderTopPages(response.data.top_pages);
                }
            },
            error: function() {
                console.error('Failed to load analytics data');
            }
        });
    }
    
    /**
     * Render charts
     */
    function renderCharts(data) {
        // Visits Chart
        const visitsCtx = document.getElementById('visitsChart');
        if (visitsCtx) {
            const visitsLabels = data.visits.map(item => {
                const date = new Date(item.date);
                return date.toLocaleDateString('ar-EG', { month: 'short', day: 'numeric' });
            });
            const visitsData = data.visits.map(item => parseInt(item.unique_visits));
            const pageViewsData = data.visits.map(item => parseInt(item.page_views));
            
            if (visitsChart) {
                visitsChart.destroy();
            }
            
            visitsChart = new Chart(visitsCtx, {
                type: 'line',
                data: {
                    labels: visitsLabels,
                    datasets: [
                        {
                            label: 'الزوار الفريدين',
                            data: visitsData,
                            borderColor: '#EC4899',
                            backgroundColor: 'rgba(236, 72, 153, 0.1)',
                            tension: 0.4,
                            fill: true
                        },
                        {
                            label: 'مشاهدات الصفحات',
                            data: pageViewsData,
                            borderColor: '#8B5CF6',
                            backgroundColor: 'rgba(139, 92, 246, 0.1)',
                            tension: 0.4,
                            fill: true
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: {
                            position: 'top',
                            rtl: true
                        },
                        tooltip: {
                            rtl: true
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1
                            }
                        }
                    }
                }
            });
        }
        
        // Devices Chart
        const devicesCtx = document.getElementById('devicesChart');
        if (devicesCtx && data.device_stats) {
            const deviceLabels = data.device_stats.map(item => item.device_type || 'غير معروف');
            const deviceData = data.device_stats.map(item => parseInt(item.visits));
            
            if (devicesChart) {
                devicesChart.destroy();
            }
            
            devicesChart = new Chart(devicesCtx, {
                type: 'doughnut',
                data: {
                    labels: deviceLabels,
                    datasets: [{
                        data: deviceData,
                        backgroundColor: [
                            '#EC4899',
                            '#8B5CF6',
                            '#10b981',
                            '#f59e0b',
                            '#3b82f6'
                        ]
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            rtl: true
                        },
                        tooltip: {
                            rtl: true
                        }
                    }
                }
            });
        }
    }
    
    /**
     * Render top pages list
     */
    function renderTopPages(pages) {
        const container = $('#topPagesList');
        
        if (!pages || pages.length === 0) {
            container.html('<p class="ep-no-data">لا توجد بيانات</p>');
            return;
        }
        
        let html = '<ul class="ep-list">';
        pages.forEach(function(page, index) {
            html += `
                <li class="ep-list-item">
                    <div class="ep-list-item-page">
                        <strong>${page.page_title || 'بدون عنوان'}</strong>
                        <small>${page.page_url}</small>
                    </div>
                    <div class="ep-list-item-stats">
                        <div class="ep-stat-number">${page.visits}</div>
                        <div class="ep-stat-label">زيارة</div>
                    </div>
                </li>
            `;
        });
        html += '</ul>';
        
        container.html(html);
    }
    
})(jQuery);
