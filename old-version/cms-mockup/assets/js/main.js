// TES Group CMS - Main JavaScript

class CMSSystem {
    constructor() {
        this.sidebarCollapsed = false;
        this.userMenuOpen = false;
        this.init();
    }

    init() {
        this.bindEvents();
        this.handleResize();
        this.initializeTooltips();
        this.initializeAnimations();
    }

    bindEvents() {
        // Sidebar Toggle
        const sidebarToggle = document.getElementById('sidebarToggle');
        if (sidebarToggle) {
            sidebarToggle.addEventListener('click', () => this.toggleSidebar());
        }

        // User Menu Toggle
        const userMenuToggle = document.getElementById('userMenuToggle');
        const userMenu = document.getElementById('userMenu');
        
        if (userMenuToggle && userMenu) {
            userMenuToggle.addEventListener('click', (e) => {
                e.stopPropagation();
                this.toggleUserMenu();
            });
        }

        // Close user menu when clicking outside
        document.addEventListener('click', (e) => {
            if (userMenu && !userMenuToggle.contains(e.target) && !userMenu.contains(e.target)) {
                this.closeUserMenu();
            }
        });

        // Window resize handler
        window.addEventListener('resize', () => this.handleResize());

        // Navigation menu handlers
        this.initializeNavigation();

        // Search functionality
        this.initializeSearch();

        // Notification handlers
        this.initializeNotifications();
    }

    toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        const mainContent = document.getElementById('mainContent');
        const sidebarTexts = document.querySelectorAll('.sidebar-text');

        this.sidebarCollapsed = !this.sidebarCollapsed;
        
        if (this.sidebarCollapsed) {
            sidebar.classList.remove('sidebar-expanded');
            sidebar.classList.add('sidebar-collapsed');
            mainContent.classList.remove('ml-64');
            mainContent.classList.add('ml-16');
            sidebarTexts.forEach(text => text.style.display = 'none');
        } else {
            sidebar.classList.remove('sidebar-collapsed');
            sidebar.classList.add('sidebar-expanded');
            mainContent.classList.remove('ml-16');
            mainContent.classList.add('ml-64');
            sidebarTexts.forEach(text => text.style.display = 'block');
        }

        // Save preference to localStorage
        localStorage.setItem('sidebarCollapsed', this.sidebarCollapsed);
    }

    toggleUserMenu() {
        const userMenu = document.getElementById('userMenu');
        this.userMenuOpen = !this.userMenuOpen;
        
        if (this.userMenuOpen) {
            userMenu.classList.remove('hidden');
        } else {
            userMenu.classList.add('hidden');
        }
    }

    closeUserMenu() {
        const userMenu = document.getElementById('userMenu');
        this.userMenuOpen = false;
        userMenu.classList.add('hidden');
    }

    handleResize() {
        const sidebar = document.getElementById('sidebar');
        const mainContent = document.getElementById('mainContent');
        const sidebarTexts = document.querySelectorAll('.sidebar-text');

        if (window.innerWidth < 768) {
            // Mobile view - always collapsed
            sidebar.classList.add('sidebar-collapsed');
            sidebar.classList.remove('sidebar-expanded');
            mainContent.classList.remove('ml-64');
            mainContent.classList.add('ml-16');
            sidebarTexts.forEach(text => text.style.display = 'none');
            this.sidebarCollapsed = true;
        } else {
            // Desktop view - restore saved preference
            const savedState = localStorage.getItem('sidebarCollapsed');
            if (savedState === 'true') {
                sidebar.classList.add('sidebar-collapsed');
                sidebar.classList.remove('sidebar-expanded');
                mainContent.classList.remove('ml-64');
                mainContent.classList.add('ml-16');
                sidebarTexts.forEach(text => text.style.display = 'none');
                this.sidebarCollapsed = true;
            } else {
                sidebar.classList.remove('sidebar-collapsed');
                sidebar.classList.add('sidebar-expanded');
                mainContent.classList.remove('ml-16');
                mainContent.classList.add('ml-64');
                sidebarTexts.forEach(text => text.style.display = 'block');
                this.sidebarCollapsed = false;
            }
        }
    }

    initializeNavigation() {
        // Handle navigation menu dropdowns
        const navButtons = document.querySelectorAll('nav button');
        
        navButtons.forEach(button => {
            button.addEventListener('click', (e) => {
                e.preventDefault();
                const dropdown = button.nextElementSibling;
                const chevron = button.querySelector('.fa-chevron-down');
                
                if (dropdown && chevron) {
                    const isOpen = !dropdown.classList.contains('hidden');
                    
                    if (isOpen) {
                        dropdown.classList.add('hidden');
                        chevron.style.transform = 'rotate(0deg)';
                    } else {
                        dropdown.classList.remove('hidden');
                        chevron.style.transform = 'rotate(180deg)';
                    }
                }
            });
        });

        // Handle active navigation items
        const navItems = document.querySelectorAll('.nav-item');
        navItems.forEach(item => {
            item.addEventListener('click', (e) => {
                // Remove active class from all items
                navItems.forEach(navItem => navItem.classList.remove('active'));
                // Add active class to clicked item
                item.classList.add('active');
            });
        });
    }

    initializeSearch() {
        const searchInput = document.querySelector('input[type="text"]');
        if (searchInput) {
            let searchTimeout;
            
            searchInput.addEventListener('input', (e) => {
                clearTimeout(searchTimeout);
                const query = e.target.value.trim();
                
                if (query.length > 2) {
                    searchTimeout = setTimeout(() => {
                        this.performSearch(query);
                    }, 300);
                }
            });
        }
    }

    performSearch(query) {
        // Simulate search functionality
        console.log('Searching for:', query);
        
        // You can implement actual search logic here
        // For now, we'll just show a simple alert
        if (query.length > 0) {
            this.showNotification(`ค้นหา: "${query}"`, 'info');
        }
    }

    initializeNotifications() {
        const notificationButton = document.querySelector('.fa-bell').parentElement;
        if (notificationButton) {
            notificationButton.addEventListener('click', () => {
                this.showNotification('คุณมีการแจ้งเตือน 3 รายการ', 'info');
            });
        }
    }

    initializeTooltips() {
        // Initialize tooltips for collapsed sidebar
        const tooltipElements = document.querySelectorAll('[data-tooltip]');
        tooltipElements.forEach(element => {
            element.addEventListener('mouseenter', (e) => {
                if (this.sidebarCollapsed) {
                    this.showTooltip(e.target, e.target.dataset.tooltip);
                }
            });
            
            element.addEventListener('mouseleave', () => {
                this.hideTooltip();
            });
        });
    }

    showTooltip(element, text) {
        const tooltip = document.createElement('div');
        tooltip.className = 'absolute bg-gray-900 text-white text-sm px-2 py-1 rounded shadow-lg z-50';
        tooltip.textContent = text;
        tooltip.id = 'tooltip';
        
        const rect = element.getBoundingClientRect();
        tooltip.style.left = `${rect.right + 10}px`;
        tooltip.style.top = `${rect.top + rect.height / 2 - 10}px`;
        
        document.body.appendChild(tooltip);
    }

    hideTooltip() {
        const tooltip = document.getElementById('tooltip');
        if (tooltip) {
            tooltip.remove();
        }
    }

    initializeAnimations() {
        // Add fade-in animation to cards
        const cards = document.querySelectorAll('.card, .stats-card');
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('fade-in');
                }
            });
        }, { threshold: 0.1 });

        cards.forEach(card => {
            observer.observe(card);
        });
    }

    showNotification(message, type = 'info') {
        const notification = document.createElement('div');
        notification.className = `fixed top-20 right-4 p-4 rounded-lg shadow-lg z-50 ${
            type === 'info' ? 'bg-blue-500 text-white' :
            type === 'success' ? 'bg-green-500 text-white' :
            type === 'warning' ? 'bg-yellow-500 text-white' :
            'bg-red-500 text-white'
        }`;
        notification.textContent = message;
        
        document.body.appendChild(notification);
        
        // Auto remove after 3 seconds
        setTimeout(() => {
            notification.remove();
        }, 3000);
    }

    // Utility methods
    formatNumber(num) {
        return new Intl.NumberFormat('th-TH').format(num);
    }

    formatDate(date) {
        return new Intl.DateTimeFormat('th-TH', {
            year: 'numeric',
            month: 'long',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        }).format(new Date(date));
    }

    // API methods (placeholder)
    async fetchData(endpoint) {
        try {
            const response = await fetch(`/api/${endpoint}`);
            return await response.json();
        } catch (error) {
            console.error('API Error:', error);
            this.showNotification('เกิดข้อผิดพลาดในการโหลดข้อมูล', 'error');
        }
    }

    async postData(endpoint, data) {
        try {
            const response = await fetch(`/api/${endpoint}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(data)
            });
            return await response.json();
        } catch (error) {
            console.error('API Error:', error);
            this.showNotification('เกิดข้อผิดพลาดในการบันทึกข้อมูล', 'error');
        }
    }
}

// Initialize CMS System when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.cms = new CMSSystem();
});

// Export for use in other modules
if (typeof module !== 'undefined' && module.exports) {
    module.exports = CMSSystem;
}
