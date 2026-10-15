{{-- Optimized JavaScript for Suppliers --}}
<x-csp-script>
// Performance-optimized shared functionality for all supplier pages
window.SupplierUtils = {
    // Debounced function for performance
    debounce: function(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    },

    // Throttled function for scroll/resize events
    throttle: function(func, limit) {
        let inThrottle;
        return function() {
            const args = arguments;
            const context = this;
            if (!inThrottle) {
                func.apply(context, args);
                inThrottle = true;
                setTimeout(() => inThrottle = false, limit);
            }
        };
    },

    // Optimized DOM queries with caching
    cache: new Map(),
    
    getElement: function(id) {
        if (!this.cache.has(id)) {
            this.cache.set(id, document.getElementById(id));
        }
        return this.cache.get(id);
    },

    // Show SweetAlert messages with performance optimization
    showMessage: function(type, title, text) {
        // Cancel any existing alerts
        if (window.swalInstance) {
            window.swalInstance.close();
        }
        
        const config = {
            title: title,
            text: text,
            confirmButtonText: 'ตกลง',
            confirmButtonColor: '#2563eb',
            allowOutsideClick: false,
            allowEscapeKey: false
        };
        
        if (type === 'success') {
            config.icon = 'success';
            config.timer = 3000;
            config.timerProgressBar = true;
        } else if (type === 'error') {
            config.icon = 'error';
        } else if (type === 'warning') {
            config.icon = 'warning';
        }
        
        window.swalInstance = Swal.fire(config);
    },

    // Optimized form validation with early returns
    validateForm: function(formElement) {
        const requiredFields = formElement.querySelectorAll('[required]');
        const errors = [];
        
        requiredFields.forEach(field => {
            if (!field.value.trim()) {
                errors.push(field);
                field.classList.add('border-red-500', 'supplier-error');
            } else {
                field.classList.remove('border-red-500', 'supplier-error');
            }
        });
        
        // Focus first error field
        if (errors.length > 0) {
            errors[0].focus();
            return false;
        }
        
        return true;
    },

    // Optimized loading state with cleanup
    showLoading: function(buttonElement, text = 'กำลังบันทึก...') {
        const originalContent = buttonElement.innerHTML;
        const originalDisabled = buttonElement.disabled;
        
        buttonElement.innerHTML = `<i class="fas fa-spinner fa-spin mr-2"></i>${text}`;
        buttonElement.disabled = true;
        buttonElement.classList.add('supplier-loading');
        
        return function() {
            buttonElement.innerHTML = originalContent;
            buttonElement.disabled = originalDisabled;
            buttonElement.classList.remove('supplier-loading');
        };
    },

    // Optimized clear form with better UX
    clearForm: function(formElement, fields) {
        Swal.fire({
            title: 'ยืนยันการล้างฟอร์ม',
            text: 'คุณต้องการล้างข้อมูลทั้งหมดในฟอร์มหรือไม่?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'ล้าง',
            cancelButtonText: 'ยกเลิก',
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#6b7280',
            focusCancel: true
        }).then((result) => {
            if (result.isConfirmed) {
                fields.forEach(fieldId => {
                    const field = this.getElement(fieldId);
                    if (field) {
                        field.value = '';
                        field.classList.remove('border-red-500', 'supplier-error');
                    }
                });
                
                this.showMessage('success', 'ล้างฟอร์มแล้ว!', 'ข้อมูลในฟอร์มถูกล้างเรียบร้อย');
            }
        });
    },

    // Optimized preview update with debouncing
    updatePreview: function(inputElements, previewElements) {
        const updateFunction = () => {
            inputElements.forEach((input, index) => {
                const preview = previewElements[index];
                if (preview) {
                    if (input.type === 'select-one') {
                        const statusValue = input.value;
                        const statusText = statusValue === '0' ? 'ใช้งาน' : 'หยุดใช้งาน';
                        const statusClass = statusValue === '0' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800';
                        
                        preview.textContent = statusText;
                        preview.className = `px-2 py-1 text-xs font-semibold rounded-full ${statusClass}`;
                    } else {
                        preview.textContent = input.value || '-';
                    }
                }
            });
        };
        
        return this.debounce(updateFunction, 100);
    },

    // Optimized intersection observer for lazy loading
    observeElements: function(selector, callback) {
        if ('IntersectionObserver' in window) {
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        callback(entry.target);
                        observer.unobserve(entry.target);
                    }
                });
            }, {
                rootMargin: '50px'
            });
            
            document.querySelectorAll(selector).forEach(el => {
                observer.observe(el);
            });
        } else {
            // Fallback for older browsers
            document.querySelectorAll(selector).forEach(callback);
        }
    }
};

// Optimized initialization with performance monitoring
document.addEventListener('DOMContentLoaded', function() {
    const startTime = performance.now();
    
    // Auto-hide alerts with optimized timing
    const alerts = document.querySelectorAll('.bg-green-50, .bg-red-50');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'opacity 0.5s ease-out';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 500);
        }, 5000);
    });
    
    // Add animation classes for better UX
    document.querySelectorAll('.supplier-card').forEach(card => {
        card.classList.add('supplier-animate');
    });
    
    // Performance monitoring
    const endTime = performance.now();
    if (endTime - startTime > 100) {
        console.warn('Supplier initialization took longer than expected:', endTime - startTime, 'ms');
    }
});

// Optimized error handling
window.addEventListener('error', function(e) {
    console.error('Supplier error:', e.error);
    SupplierUtils.showMessage('error', 'เกิดข้อผิดพลาด!', 'กรุณารีเฟรชหน้าเว็บและลองใหม่');
});

// Optimized unload cleanup
window.addEventListener('beforeunload', function() {
    // Clear caches
    if (window.SupplierUtils && window.SupplierUtils.cache) {
        window.SupplierUtils.cache.clear();
    }
});
</x-csp-script>
