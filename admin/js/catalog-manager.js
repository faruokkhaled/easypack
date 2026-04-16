/**
 * Catalog Manager JavaScript
 * WordPress Admin Dashboard
 */

(function($) {
    'use strict';
    
    let currentSection = null;
    
    // Load sections on page load
    $(document).ready(function() {
        // Check if epCatalog is defined
        if (typeof epCatalog === 'undefined') {
            console.error('epCatalog is not defined!');
            $('#catalogSectionsList').html('<div class="error">خطأ في تحميل الإعدادات. يرجى تحديث الصفحة.</div>');
            return;
        }
        
        console.log('epCatalog loaded:', epCatalog);
        
        loadSections();
        
        // Create section button
        $('#createSectionBtn').on('click', function() {
            const title = prompt('أدخل اسم القسم الجديد:');
            if (title && title.trim()) {
                createSection(title.trim());
            }
        });
        
        // Close modal
        $('#closeSectionModal').on('click', function() {
            $('#sectionImagesModal').hide();
            currentSection = null;
        });
        
        // Upload images
        $('#catalogImageUpload').on('change', function(e) {
            if (e.target.files.length > 0 && currentSection) {
                uploadImages(e.target.files);
            }
        });
        
        $('#addImageBtn').on('click', function() {
            $('#catalogImageUpload').click();
        });
        
        // Edit section title on double click
        $(document).on('dblclick', '.section-title-editable', function() {
            const $title = $(this);
            const currentTitle = $title.data('section-title');
            const sectionKey = $title.data('section-key');
            
            if (sectionKey === 'general') {
                alert('لا يمكن تعديل اسم قسم الصور العامة');
                return;
            }
            
            const newTitle = prompt('أدخل الاسم الجديد للقسم:', currentTitle);
            if (newTitle && newTitle.trim() && newTitle.trim() !== currentTitle) {
                renameSection(sectionKey, newTitle.trim());
            }
        });
    });
    
    /**
     * Load catalog sections
     */
    function loadSections() {
        const container = $('#catalogSectionsList');
        container.html('<div class="loading-section"><span class="spinner is-active"></span> جاري التحميل...</div>');
        
        $.ajax({
            url: epCatalog.ajax_url,
            type: 'POST',
            data: {
                action: 'ep_get_catalog_sections',
                nonce: epCatalog.nonce,
            },
            success: function(response) {
                console.log('Load sections response:', response);
                if (response.success) {
                    renderSections(response.data);
                } else {
                    const errorMsg = response.data && response.data.message ? response.data.message : 'فشل التحميل';
                    container.html('<div class="error">خطأ: ' + errorMsg + '</div>');
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', xhr, status, error);
                console.error('Response:', xhr.responseText);
                container.html('<div class="error">حدث خطأ أثناء التحميل: ' + error + '</div>');
            }
        });
    }
    
    /**
     * Render sections
     */
    function renderSections(sections) {
        const container = $('#catalogSectionsList');
        
        console.log('Rendering sections:', sections);
        
        if (!sections || sections.length === 0) {
            container.html('<div class="empty-section"><span class="dashicons dashicons-images-alt"></span><p>لا توجد أقسام</p></div>');
            return;
        }
        
        // Add sortable class
        container.addClass('sortable-sections');
        
        const html = sections.map(function(section) {
            const deleteButton = section.key !== 'general' 
                ? '<button class="button button-link-delete" data-section-key="' + section.key + '" onclick="deleteSection(this.dataset.sectionKey)"><span class="dashicons dashicons-trash"></span> حذف</button>'
                : '';
            
            return '<div class="catalog-section-card sortable-item" data-key="' + section.key + '">' +
                '<div class="section-drag-handle" title="اسحب لإعادة الترتيب">' +
                '<span class="dashicons dashicons-menu"></span>' +
                '</div>' +
                '<div class="section-card-header">' +
                '<h3 class="section-title-editable" data-section-key="' + section.key + '" data-section-title="' + section.title.replace(/"/g, '&quot;') + '">' + section.title + '</h3>' +
                '<span class="section-count">' + (section.image_count || 0) + ' صورة</span>' +
                '</div>' +
                '<div class="section-card-actions">' +
                '<button class="button button-primary" data-section-key="' + section.key + '" onclick="viewSection(this.dataset.sectionKey)">' +
                '<span class="dashicons dashicons-visibility"></span> عرض الصور' +
                '</button>' +
                deleteButton +
                '</div>' +
                '</div>';
        }).join('');
        
        container.html(html);
        
        // Initialize sortable
        if (container.hasClass('sortable-sections')) {
            container.sortable({
                handle: '.section-drag-handle',
                placeholder: 'sortable-placeholder',
                tolerance: 'pointer',
                cursor: 'move',
                opacity: 0.8,
                update: function(event, ui) {
                    saveSectionsOrder();
                }
            });
        }
        
        console.log('Sections rendered, count:', sections.length);
    }
    
    /**
     * Save sections order
     */
    function saveSectionsOrder() {
        const order = [];
        $('.catalog-section-card').each(function() {
            const key = $(this).data('key');
            if (key) {
                order.push(key);
            }
        });
        
        console.log('Saving order:', order);
        
        if (order.length === 0) {
            console.warn('No sections to save order');
            return;
        }
        
        $.ajax({
            url: epCatalog.ajax_url,
            type: 'POST',
            data: {
                action: 'ep_reorder_sections',
                nonce: epCatalog.nonce,
                order: order,
            },
            dataType: 'json',
            success: function(response) {
                console.log('Reorder response:', response);
                if (response && response.success) {
                    // Show success message
                    const notice = $('<div class="notice notice-success is-dismissible"><p>تم حفظ الترتيب بنجاح</p></div>');
                    $('.wrap').prepend(notice);
                    setTimeout(function() {
                        notice.fadeOut(function() {
                            notice.remove();
                        });
                    }, 3000);
                } else {
                    const errorMsg = response && response.data && response.data.message ? response.data.message : 'فشل الحفظ';
                    console.error('Reorder failed:', errorMsg);
                    alert('خطأ: ' + errorMsg);
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', xhr, status, error);
                console.error('Status Code:', xhr.status);
                console.error('Response Text:', xhr.responseText);
                
                let errorMsg = 'حدث خطأ أثناء حفظ الترتيب';
                if (xhr.status === 500) {
                    errorMsg = 'خطأ في السيرفر. تحقق من سجل الأخطاء.';
                } else if (xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) {
                    errorMsg = xhr.responseJSON.data.message;
                }
                
                alert(errorMsg);
            }
        });
    }
    
    /**
     * View section images
     */
    window.viewSection = function(key) {
        console.log('Viewing section:', key);
        
        $.ajax({
            url: epCatalog.ajax_url,
            type: 'POST',
            data: {
                action: 'ep_get_catalog_section',
                nonce: epCatalog.nonce,
                key: key,
            },
            success: function(response) {
                console.log('Get section response:', response);
                if (response.success) {
                    currentSection = response.data;
                    renderSectionImages(response.data);
                    $('#sectionImagesModal').show();
                } else {
                    const errorMsg = response.data && response.data.message ? response.data.message : 'فشل التحميل';
                    console.error('Get section failed:', errorMsg);
                    alert('خطأ: ' + errorMsg);
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', xhr, status, error);
                console.error('Response:', xhr.responseText);
                alert('حدث خطأ أثناء التحميل: ' + error);
            }
        });
    };
    
    /**
     * Render section images
     */
    function renderSectionImages(section) {
        const container = $('#sectionImagesGrid');
        const title = $('#sectionImagesTitle');
        
        if (title) {
            title.text(section.title);
        }
        
        // Section background image selector
        const bgImageUrl = section.bg_image || '';
        const bgImageHtml = `
            <div class="section-bg-selector" style="margin-bottom: 20px; padding: 15px; background: #f0f0f1; border-radius: 4px;">
                <h3 style="margin-top: 0; margin-bottom: 10px;">خلفية القسم في الكتالوج:</h3>
                <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                    ${bgImageUrl ? `
                        <div style="width: 100px; height: 100px; border: 2px solid #2271b1; border-radius: 4px; overflow: hidden; background: #fff;">
                            <img src="${bgImageUrl}" alt="خلفية القسم" style="width: 100%; height: 100%; object-fit: cover;">
                        </div>
                    ` : '<div style="width: 100px; height: 100px; border: 2px dashed #c3c4c7; border-radius: 4px; display: flex; align-items: center; justify-content: center; background: #fff; color: #646970;">لا توجد خلفية</div>'}
                    <div style="flex: 1; min-width: 200px;">
                        ${bgImageUrl ? `
                            <button class="button button-link-delete" onclick="removeSectionBg('${section.key}')">
                                <span class="dashicons dashicons-no"></span>
                                إزالة الخلفية
                            </button>
                        ` : '<span style="color: #646970;">اضغط على زر "خلفية" تحت أي صورة لاستخدامها كخلفية</span>'}
                    </div>
                </div>
            </div>
        `;
        
        if (!section.images || section.images.length === 0) {
            container.html(bgImageHtml + '<div class="empty-section"><span class="dashicons dashicons-images-alt"></span><p>لا توجد صور في هذا القسم</p></div>');
            return;
        }
        
        const imagesHtml = section.images.map(img => {
            const isBgImage = bgImageUrl === img.url;
            return `
            <div class="section-image-item ${isBgImage ? 'is-bg-image' : ''}" data-filename="${img.filename}" data-image-url="${img.url}">
                ${isBgImage ? '<div style="position: absolute; top: 5px; right: 5px; background: #2271b1; color: white; padding: 2px 8px; border-radius: 3px; font-size: 11px; z-index: 10;">خلفية القسم</div>' : ''}
                <img src="${img.url}" alt="${img.name}">
                <div class="image-item-overlay">
                    <button class="button button-small" onclick="setAsSectionBg('${section.key}', '${img.url}')" style="margin-left: 5px;">
                        <span class="dashicons dashicons-format-image"></span>
                        خلفية
                    </button>
                    <button class="button button-small button-link-delete" data-section-key="${section.key}" data-image-filename="${img.filename}" onclick="deleteImage(this.dataset.sectionKey, this.dataset.imageFilename)">
                        <span class="dashicons dashicons-trash"></span>
                        حذف
                    </button>
                </div>
            </div>
        `;
        }).join('');
        
        container.html(bgImageHtml + imagesHtml);
    }
    
    /**
     * Create section
     */
    function createSection(title) {
        if (!title || !title.trim()) {
            return;
        }
        
        // Show loading
        const createBtn = $('#createSectionBtn');
        const originalText = createBtn.html();
        createBtn.prop('disabled', true).html('<span class="spinner is-active"></span> جاري الإنشاء...');
        
        $.ajax({
            url: epCatalog.ajax_url,
            type: 'POST',
            data: {
                action: 'ep_create_catalog_section',
                nonce: epCatalog.nonce,
                title: title.trim(),
            },
            success: function(response) {
                createBtn.prop('disabled', false).html(originalText);
                
                if (response.success) {
                    // Reload sections
                    loadSections();
                } else {
                    alert('خطأ: ' + (response.data && response.data.message ? response.data.message : 'فشل الإنشاء'));
                }
            },
            error: function(xhr, status, error) {
                createBtn.prop('disabled', false).html(originalText);
                console.error('AJAX Error:', xhr, status, error);
                alert('حدث خطأ أثناء الإنشاء: ' + error);
            }
        });
    }
    
    /**
     * Delete section
     */
    window.deleteSection = function(key) {
        if (key === 'general') {
            alert('لا يمكن حذف قسم الصور العامة');
            return;
        }
        
        if (!confirm('هل أنت متأكد من حذف هذا القسم؟ سيتم حذف جميع الصور الموجودة فيه.')) {
            return;
        }
        
        $.ajax({
            url: epCatalog.ajax_url,
            type: 'POST',
            data: {
                action: 'ep_delete_catalog_section',
                nonce: epCatalog.nonce,
                key: key,
            },
            success: function(response) {
                if (response.success) {
                    loadSections();
                    if (currentSection && currentSection.key === key) {
                        $('#sectionImagesModal').hide();
                        currentSection = null;
                    }
                } else {
                    alert('خطأ: ' + (response.data.message || 'فشل الحذف'));
                }
            },
            error: function() {
                alert('حدث خطأ أثناء الحذف');
            }
        });
    };
    
    /**
     * Upload images
     */
    function uploadImages(files) {
        if (!currentSection) return;
        
        const formData = new FormData();
        formData.append('action', 'ep_upload_catalog_image');
        formData.append('nonce', epCatalog.nonce);
        formData.append('key', currentSection.key);
        
        const uploadBtn = $('#addImageBtn');
        const originalText = uploadBtn.html();
        uploadBtn.prop('disabled', true).html('<span class="spinner is-active"></span> جاري الرفع...');
        
        let uploadCount = 0;
        let successCount = 0;
        let failCount = 0;
        
        Array.from(files).forEach((file, index) => {
            const fileFormData = new FormData();
            fileFormData.append('action', 'ep_upload_catalog_image');
            fileFormData.append('nonce', epCatalog.nonce);
            fileFormData.append('key', currentSection.key);
            fileFormData.append('image', file);
            
            $.ajax({
                url: epCatalog.ajax_url,
                type: 'POST',
                data: fileFormData,
                processData: false,
                contentType: false,
                success: function(response) {
                    uploadCount++;
                    console.log('Upload response for file:', file.name, response);
                    
                    if (response.success) {
                        successCount++;
                    } else {
                        failCount++;
                        const errorMsg = response.data && response.data.message ? response.data.message : 'فشل الرفع';
                        console.error('Upload failed:', errorMsg);
                    }
                    
                    if (uploadCount === files.length) {
                        uploadBtn.prop('disabled', false).html(originalText);
                        $('#catalogImageUpload').val('');
                        
                        if (successCount > 0) {
                            viewSection(currentSection.key); // Reload section
                        }
                        
                        if (failCount > 0) {
                            const failMsg = failCount === 1 && response.data && response.data.message 
                                ? response.data.message 
                                : `فشل رفع ${failCount} صورة`;
                            alert(`تم رفع ${successCount} صورة بنجاح. ${failMsg}.`);
                        } else if (successCount > 0) {
                            alert(`تم رفع ${successCount} صورة بنجاح`);
                        }
                    }
                },
                error: function(xhr, status, error) {
                    uploadCount++;
                    failCount++;
                    console.error('AJAX Error:', xhr, status, error);
                    console.error('Response:', xhr.responseText);
                    
                    if (uploadCount === files.length) {
                        uploadBtn.prop('disabled', false).html(originalText);
                        $('#catalogImageUpload').val('');
                        alert(`فشل رفع بعض الصور: ${error}`);
                    }
                }
            });
        });
    }
    
    /**
     * Delete image
     */
    window.deleteImage = function(key, filename) {
        if (!confirm('هل أنت متأكد من حذف هذه الصورة؟')) {
            return;
        }
        
        $.ajax({
            url: epCatalog.ajax_url,
            type: 'POST',
            data: {
                action: 'ep_delete_catalog_image',
                nonce: epCatalog.nonce,
                key: key,
                filename: filename,
            },
            success: function(response) {
                if (response.success) {
                    viewSection(key); // Reload section
                } else {
                    alert('خطأ: ' + (response.data.message || 'فشل الحذف'));
                }
            },
            error: function() {
                alert('حدث خطأ أثناء الحذف');
            }
        });
    };
    
    /**
     * Set image as section background
     */
    window.setAsSectionBg = function(key, imageUrl) {
        console.log('Setting section bg:', key, imageUrl);
        console.log('AJAX URL:', epCatalog.ajax_url);
        console.log('Nonce:', epCatalog.nonce);
        
        // Encode the image URL to handle special characters
        const encodedUrl = encodeURIComponent(imageUrl);
        
        $.ajax({
            url: epCatalog.ajax_url,
            type: 'POST',
            data: {
                action: 'ep_set_section_bg',
                nonce: epCatalog.nonce,
                key: key,
                image_url: imageUrl, // Keep original URL, WordPress will sanitize it
            },
            dataType: 'json',
            success: function(response) {
                console.log('Set bg response:', response);
                if (response && response.success) {
                    viewSection(key); // Reload section
                } else {
                    const errorMsg = response && response.data && response.data.message ? response.data.message : 'فشل الحفظ';
                    console.error('Set bg failed:', errorMsg);
                    alert('خطأ: ' + errorMsg);
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', xhr, status, error);
                console.error('Status Code:', xhr.status);
                console.error('Response Text:', xhr.responseText);
                console.error('Response JSON:', xhr.responseJSON);
                
                let errorMsg = 'حدث خطأ أثناء الحفظ';
                if (xhr.status === 400) {
                    errorMsg = 'خطأ في الطلب. تأكد من صحة البيانات المرسلة.';
                } else if (xhr.status === 403) {
                    errorMsg = 'غير مصرح. تأكد من صلاحياتك.';
                } else if (xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) {
                    errorMsg = xhr.responseJSON.data.message;
                } else if (xhr.responseText) {
                    errorMsg = 'خطأ: ' + xhr.responseText;
                }
                
                alert(errorMsg);
            }
        });
    };
    
    /**
     * Remove section background
     */
    window.removeSectionBg = function(key) {
        if (!confirm('هل أنت متأكد من إزالة خلفية القسم؟')) {
            return;
        }
        
        console.log('Removing section bg:', key);
        
        $.ajax({
            url: epCatalog.ajax_url,
            type: 'POST',
            data: {
                action: 'ep_set_section_bg',
                nonce: epCatalog.nonce,
                key: key,
                image_url: '',
            },
            success: function(response) {
                console.log('Remove bg response:', response);
                if (response.success) {
                    viewSection(key); // Reload section
                } else {
                    const errorMsg = response.data && response.data.message ? response.data.message : 'فشل الحذف';
                    console.error('Remove bg failed:', errorMsg);
                    alert('خطأ: ' + errorMsg);
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', xhr, status, error);
                console.error('Response:', xhr.responseText);
                const errorMsg = xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message 
                    ? xhr.responseJSON.data.message 
                    : 'حدث خطأ أثناء الحذف: ' + error;
                alert(errorMsg);
            }
        });
    };
    
    /**
     * Rename section
     */
    function renameSection(key, newTitle) {
        console.log('Renaming section:', key, newTitle);
        
        $.ajax({
            url: epCatalog.ajax_url,
            type: 'POST',
            data: {
                action: 'ep_rename_section',
                nonce: epCatalog.nonce,
                key: key,
                title: newTitle,
            },
            dataType: 'json',
            success: function(response) {
                console.log('Rename response:', response);
                if (response && response.success) {
                    // Reload sections
                    loadSections();
                } else {
                    const errorMsg = response && response.data && response.data.message ? response.data.message : 'فشل التعديل';
                    console.error('Rename failed:', errorMsg);
                    alert('خطأ: ' + errorMsg);
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', xhr, status, error);
                console.error('Response:', xhr.responseText);
                alert('حدث خطأ أثناء تعديل اسم القسم');
            }
        });
    }
    
    
})(jQuery);
