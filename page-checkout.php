<?php
/**
 * Template Name: Checkout - إتمام الطلب
 *
 * صفحة إتمام الطلب وعرض المنتجات المختارة
 */

get_header();
?>

<main class="checkout-main" dir="rtl">
    <div class="checkout-container">
        <div class="checkout-wrapper">
            
            <!-- Page Header -->
            <div class="checkout-page-header">
                <div class="checkout-header-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="8" cy="21" r="1"></circle>
                        <circle cx="19" cy="21" r="1"></circle>
                        <path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"></path>
                    </svg>
                </div>
                <h1 class="checkout-page-title">إتمام الطلب</h1>
                <p class="checkout-page-subtitle">راجع منتجاتك وأكمل بياناتك لإتمام الطلب</p>
            </div>

            <!-- Steps Indicator -->
            <div class="checkout-steps mb-8">
                <div class="checkout-step active">
                    <div class="checkout-step-number">1</div>
                    <div class="checkout-step-label">المنتجات</div>
                </div>
                <div class="checkout-step-line"></div>
                <div class="checkout-step">
                    <div class="checkout-step-number">2</div>
                    <div class="checkout-step-label">البيانات</div>
                </div>
                <div class="checkout-step-line"></div>
                <div class="checkout-step">
                    <div class="checkout-step-number">3</div>
                    <div class="checkout-step-label">الإرسال</div>
                </div>
            </div>

            <!-- Cart Items Container -->
            <div id="checkout-items" class="bg-white rounded-2xl shadow-xl border border-gray-100 overflow-hidden mb-6">
                <div class="checkout-section-header">
                    <h2 class="checkout-section-title">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="8" cy="21" r="1"></circle>
                            <circle cx="19" cy="21" r="1"></circle>
                            <path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"></path>
                        </svg>
                        <span>المنتجات المختارة</span>
                    </h2>
                </div>
                
                <div class="checkout-section-body">
                    <div id="empty-cart-message" class="text-center py-16 hidden">
                        <div class="inline-flex items-center justify-center">
                            <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="8" cy="21" r="1"></circle>
                                <circle cx="19" cy="21" r="1"></circle>
                                <path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"></path>
                            </svg>
                        </div>
                        <h2>السلة فارغة</h2>
                        <p>لم تقم بإضافة أي منتجات إلى السلة بعد</p>
                        <a href="<?php echo esc_url(function_exists('ep_get_jars_url') ? ep_get_jars_url() : home_url('/jars')); ?>">
                            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M5 12h14"></path>
                                <path d="M12 5l7 7-7 7"></path>
                            </svg>
                            <span>تصفح المنتجات</span>
                        </a>
                    </div>

                    <div id="cart-items-list"></div>
                </div>
            </div>

            <!-- Order Summary & Customer Form -->
            <div id="order-summary" class="checkout-summary-section hidden">
                
                <!-- Order Summary Card -->
                <div class="checkout-summary-card">
                    <div class="checkout-section-header">
                        <h2 class="checkout-section-title">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path>
                                <rect x="8" y="2" width="8" height="4" rx="1" ry="1"></rect>
                            </svg>
                            <span>ملخص الطلب</span>
                        </h2>
                    </div>
                    
                    <div class="checkout-summary-content">
                        <div class="checkout-summary-item">
                            <div class="flex items-center gap-2">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-gray-500">
                                    <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path>
                                    <rect x="8" y="2" width="8" height="4" rx="1" ry="1"></rect>
                                </svg>
                                <span class="checkout-summary-label">عدد المنتجات:</span>
                            </div>
                            <span class="checkout-summary-value" id="total-items">0</span>
                        </div>
                        <div class="checkout-summary-item checkout-summary-total">
                            <div class="flex items-center gap-2">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-[#EC4899]">
                                    <path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
                                </svg>
                                <span class="checkout-summary-label">المجموع الكلي:</span>
                            </div>
                            <span class="checkout-summary-value-large" id="total-products">0 منتج</span>
                        </div>
                    </div>
                </div>

                <!-- Customer Information Form -->
                <div class="checkout-form-card">
                    <div class="checkout-section-header">
                        <h2 class="checkout-section-title">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                <circle cx="12" cy="7" r="4"></circle>
                            </svg>
                            <span>بيانات العميل</span>
                        </h2>
                        <p class="checkout-section-subtitle">يرجى ملء البيانات التالية لإتمام الطلب</p>
                    </div>
                    
                    <form id="checkout-customer-form" class="checkout-form">
                        <div class="checkout-form-grid">
                            <div class="checkout-form-group">
                                <label for="customer-name" class="checkout-form-label">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                        <circle cx="12" cy="7" r="4"></circle>
                                    </svg>
                                    <span>الاسم الكامل <span class="text-red-500">*</span></span>
                                </label>
                                <input type="text" id="customer-name" name="customer_name" class="checkout-form-input" placeholder="أدخل اسمك الكامل" required>
                            </div>
                            
                            <div class="checkout-form-group">
                                <label for="customer-phone" class="checkout-form-label">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                                    </svg>
                                    <span>رقم الهاتف <span class="text-red-500">*</span></span>
                                </label>
                                <input type="tel" id="customer-phone" name="customer_phone" class="checkout-form-input" placeholder="01XXXXXXXXX" required>
                            </div>
                        </div>
                        
                        <div class="checkout-form-group">
                            <label for="customer-email" class="checkout-form-label">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                                    <polyline points="22,6 12,13 2,6"></polyline>
                                </svg>
                                <span>البريد الإلكتروني</span>
                            </label>
                            <input type="email" id="customer-email" name="customer_email" class="checkout-form-input" placeholder="example@email.com">
                        </div>
                        
                        <div class="checkout-form-group">
                            <label for="customer-address" class="checkout-form-label">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                                    <circle cx="12" cy="10" r="3"></circle>
                                </svg>
                                <span>العنوان</span>
                            </label>
                            <textarea id="customer-address" name="customer_address" class="checkout-form-textarea" rows="3" placeholder="أدخل عنوانك الكامل"></textarea>
                        </div>
                        
                        <div class="checkout-form-group">
                            <label for="customer-notes" class="checkout-form-label">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                    <polyline points="14 2 14 8 20 8"></polyline>
                                    <line x1="16" y1="13" x2="8" y2="13"></line>
                                    <line x1="16" y1="17" x2="8" y2="17"></line>
                                </svg>
                                <span>ملاحظات إضافية</span>
                            </label>
                            <textarea id="customer-notes" name="customer_notes" class="checkout-form-textarea" rows="3" placeholder="أي ملاحظات أو متطلبات خاصة بالطلب"></textarea>
                        </div>
                        
                        <!-- Action Buttons -->
                        <div class="checkout-form-actions">
                            <button type="button" id="send-whatsapp-btn" class="checkout-action-btn checkout-btn-whatsapp">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/>
                                </svg>
                                <span>إرسال عبر واتساب</span>
                            </button>
                            
                            <button type="button" id="send-email-btn" class="checkout-action-btn checkout-btn-email">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                                    <polyline points="22,6 12,13 2,6"></polyline>
                                </svg>
                                <span>إرسال عبر الإيميل</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    if (typeof EasyPack === 'undefined' || !EasyPack.Cart) {
        // EasyPack utilities not loaded
        return;
    }
    
    const customerForm = document.getElementById('checkout-customer-form');
    const sendWhatsAppBtn = document.getElementById('send-whatsapp-btn');
    const sendEmailBtn = document.getElementById('send-email-btn');
    
    // Initial render - get all carts from all page types
    function renderCheckoutPage() {
        EasyPack.Cart.renderCheckoutCart('#cart-items-list', '#empty-cart-message', '#order-summary', 'all');
        updateStepsIndicator();
    }
    
    // Render on page load
    renderCheckoutPage();
    
    // Re-render when storage changes (cart updated from other tabs/pages)
    window.addEventListener('storage', function(e) {
        if (e.key && e.key.includes('_cart')) {
            renderCheckoutPage();
        }
    });

    // Re-render on cart update event
    window.addEventListener('cartUpdated', renderCheckoutPage);
    
    // Update steps indicator
    function updateStepsIndicator() {
        const allCarts = EasyPack.Cart.getAllCarts();
        const steps = document.querySelectorAll('.checkout-step');
        
        if (allCarts.length > 0) {
            steps[0].classList.add('completed');
            steps[1].classList.add('active');
        } else {
            steps[0].classList.remove('completed');
            steps[1].classList.remove('active');
        }
    }
    
    // Validate form
    function validateForm() {
        const name = document.getElementById('customer-name').value.trim();
        const phone = document.getElementById('customer-phone').value.trim();
        
        if (!name) {
            EasyPack.Notification.error('الرجاء إدخال الاسم الكامل');
            document.getElementById('customer-name').focus();
            return false;
        }
        
        if (!phone) {
            EasyPack.Notification.error('الرجاء إدخال رقم الهاتف');
            document.getElementById('customer-phone').focus();
            return false;
        }
        
        // Validate phone format (Egyptian numbers)
        const phoneRegex = /^(01)[0-9]{9}$/;
        if (!phoneRegex.test(phone.replace(/\s/g, ''))) {
            EasyPack.Notification.error('الرجاء إدخال رقم هاتف صحيح (مثال: 01012345678)');
            document.getElementById('customer-phone').focus();
            return false;
        }
        
        return true;
    }
    
    // Get customer data
    function getCustomerData() {
        return {
            name: document.getElementById('customer-name').value.trim(),
            phone: document.getElementById('customer-phone').value.trim(),
            email: document.getElementById('customer-email').value.trim(),
            address: document.getElementById('customer-address').value.trim(),
            notes: document.getElementById('customer-notes').value.trim()
        };
    }
    
    // Generate order message with customer data
    function generateOrderMessage(customerData) {
        const allCarts = EasyPack.Cart.getAllCarts();
        let message = `🛒 *طلب جديد من Easy Pack*\n\n`;
        message += `👤 *بيانات العميل:*\n`;
        message += `الاسم: ${customerData.name}\n`;
        message += `الهاتف: ${customerData.phone}\n`;
        if (customerData.email) {
            message += `البريد الإلكتروني: ${customerData.email}\n`;
        }
        if (customerData.address) {
            message += `العنوان: ${customerData.address}\n`;
        }
        message += `\n📦 *المنتجات المطلوبة:*\n`;
        message += `─────────────────\n`;
        
        let totalQty = 0;
        allCarts.forEach((item, index) => {
            message += `${index + 1}. ${item.name}\n`;
            message += `   الكمية: ${item.quantity} قطعة\n`;
            if (item.size) {
                message += `   المقاس: ${item.size}\n`;
            }
            message += `\n`;
            totalQty += parseInt(item.quantity) || 1;
        });
        
        message += `─────────────────\n`;
        message += `📊 *الإجمالي:* ${totalQty} قطعة\n`;
        
        if (customerData.notes) {
            message += `\n📝 *ملاحظات:*\n${customerData.notes}\n`;
        }
        
        message += `\n─────────────────\n`;
        message += `شكراً لاختيارك Easy Pack! 🎉`;
        
        return message;
    }
    
    // Save order to database (async function that returns promise)
    function saveOrderToDatabase(customerData, allCarts) {
        return new Promise(function(resolve, reject) {
            const items = allCarts.map(item => ({
                title: item.name || item.title || 'منتج',
                qty: item.quantity || item.qty || 1,
                size: item.size || ''
            }));
            
            console.log('Saving order with items:', items);
            console.log('Customer data:', customerData);
            
            const formData = new FormData();
            formData.append('action', 'ep_create_order');
            formData.append('nonce', '<?php echo wp_create_nonce('ep_checkout_nonce'); ?>');
            formData.append('customer_name', customerData.name || '');
            formData.append('customer_phone', customerData.phone || '');
            formData.append('customer_email', customerData.email || '');
            formData.append('customer_address', customerData.address || '');
            formData.append('customer_notes', customerData.notes || '');
            formData.append('items', JSON.stringify(items));
            
            fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                console.log('Response status:', response.status);
                console.log('Response headers:', response.headers);
                return response.text();
            })
            .then(text => {
                console.log('Response text:', text);
                try {
                    const data = JSON.parse(text);
                    if (data.success) {
                        console.log('Order saved successfully:', data);
                        resolve(data);
                    } else {
                        console.error('Failed to save order:', data);
                        const errorMsg = data.data && data.data.message ? data.data.message : 'فشل حفظ الطلب';
                        reject(new Error(errorMsg));
                    }
                } catch (e) {
                    console.error('JSON parse error:', e);
                    console.error('Response was:', text);
                    reject(new Error('خطأ في استجابة السيرفر: ' + text.substring(0, 100)));
                }
            })
            .catch(error => {
                console.error('Network error saving order:', error);
                reject(error);
            });
        });
    }
    
    // Send via WhatsApp
    if (sendWhatsAppBtn) {
        sendWhatsAppBtn.addEventListener('click', function(e) {
            e.preventDefault();
            
            if (!validateForm()) return;
            
            const allCarts = EasyPack.Cart.getAllCarts();
            if (allCarts.length === 0) {
                EasyPack.Notification.error('السلة فارغة');
                return;
            }
            
            const customerData = getCustomerData();
            const message = generateOrderMessage(customerData);
            
            // Disable button to prevent double clicks
            sendWhatsAppBtn.disabled = true;
            sendWhatsAppBtn.innerHTML = '<span class="spinner is-active" style="margin-left: 10px;"></span> جاري الحفظ...';
            
            // Save order to database FIRST, then open WhatsApp
            saveOrderToDatabase(customerData, allCarts)
                .then(function() {
                    // Update steps
                    document.querySelectorAll('.checkout-step')[2].classList.add('active', 'completed');
                    
                    // Open WhatsApp after saving
                    EasyPack.WhatsApp.open(message);
                    
                    // Re-enable button
                    sendWhatsAppBtn.disabled = false;
                    sendWhatsAppBtn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/></svg><span>إرسال عبر واتساب</span>';
                })
                .catch(function(error) {
                    console.error('Error:', error);
                    EasyPack.Notification.error('حدث خطأ أثناء حفظ الطلب. سيتم المحاولة مرة أخرى.');
                    sendWhatsAppBtn.disabled = false;
                    sendWhatsAppBtn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/></svg><span>إرسال عبر واتساب</span>';
                });
        });
    }
    
    // Send via Email
    if (sendEmailBtn) {
        sendEmailBtn.addEventListener('click', function(e) {
            e.preventDefault();
            
            if (!validateForm()) return;
            
            const allCarts = EasyPack.Cart.getAllCarts();
            if (allCarts.length === 0) {
                EasyPack.Notification.error('السلة فارغة');
                return;
            }
            
            const customerData = getCustomerData();
            const orderMessage = generateOrderMessage(customerData);
            
            // Disable button to prevent double clicks
            sendEmailBtn.disabled = true;
            sendEmailBtn.innerHTML = '<span class="spinner is-active" style="margin-left: 10px;"></span> جاري الحفظ...';
            
            // Save order to database FIRST, then open email
            saveOrderToDatabase(customerData, allCarts)
                .then(function() {
                    // Update steps
                    document.querySelectorAll('.checkout-step')[2].classList.add('active', 'completed');
                    
                    // Create mailto link
                    const email = '<?php echo esc_js(ep_quote_recipient_email()); ?>';
                    const subject = encodeURIComponent('طلب جديد من ' + customerData.name);
                    const body = encodeURIComponent(orderMessage.replace(/\*/g, ''));
                    const mailtoLink = `mailto:${email}?subject=${subject}&body=${body}`;
                    
                    // Open email after saving
                    window.location.href = mailtoLink;
                    EasyPack.Notification.success('تم حفظ الطلب بنجاح. سيتم فتح بريدك الإلكتروني لإرسال الطلب');
                    
                    // Re-enable button
                    sendEmailBtn.disabled = false;
                    sendEmailBtn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg><span>إرسال عبر الإيميل</span>';
                })
                .catch(function(error) {
                    console.error('Error:', error);
                    EasyPack.Notification.error('حدث خطأ أثناء حفظ الطلب. سيتم المحاولة مرة أخرى.');
                    sendEmailBtn.disabled = false;
                    sendEmailBtn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg><span>إرسال عبر الإيميل</span>';
                });
        });
    }
    
    // Update steps on cart change
    window.addEventListener('cartUpdated', function() {
        updateStepsIndicator();
    });
    
    // Also listen to storage changes
    window.addEventListener('storage', function(e) {
        if (e.key && e.key.includes('_cart')) {
            renderCheckoutPage();
        }
    });
    
    updateStepsIndicator();
});
</script>


<?php get_footer(); ?>