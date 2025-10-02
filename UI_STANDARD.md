# TES Group CMS - UI/UX Standards

## ภาพรวม
เอกสารมาตรฐาน UI/UX สำหรับระบบ CMS ของ TES Group เพื่อให้การพัฒนาต่อไปมีความสอดคล้องและเป็นมาตรฐานเดียวกัน

## 🎨 Design System

### Color Palette
```css
/* Primary Colors */
--primary-50: #eff6ff;
--primary-100: #dbeafe;
--primary-200: #bfdbfe;
--primary-300: #93c5fd;
--primary-400: #60a5fa;
--primary-500: #3b82f6;  /* Main Brand Color */
--primary-600: #2563eb;  /* Active/Hover States */
--primary-700: #1d4ed8;
--primary-800: #1e40af;
--primary-900: #1e3a8a;

/* Gray Scale */
--gray-50: #f9fafb;   /* Background */
--gray-100: #f3f4f6;  /* Light Background */
--gray-200: #e5e7eb;  /* Borders */
--gray-300: #d1d5db;  /* Input Borders */
--gray-400: #9ca3af;  /* Placeholder Text */
--gray-500: #6b7280;  /* Secondary Text */
--gray-600: #4b5563;  /* Body Text */
--gray-700: #374151;  /* Headings */
--gray-800: #1f2937;  /* Dark Text */
--gray-900: #111827;  /* Darkest Text */

/* Status Colors */
--success: #10b981;   /* Green */
--warning: #f59e0b;   /* Yellow */
--error: #ef4444;     /* Red */
--info: #3b82f6;      /* Blue */
```

### Typography
- **Font Family**: Prompt (Google Fonts)
- **Weights**: 300, 400, 500, 600, 700
- **Import**: `@import url('https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap');`

### Icon System
- **Library**: FontAwesome 6.4.0
- **CDN**: `https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css`
- **Size**: `text-xl` (1.25rem) for navigation icons

## 🏗️ Layout Structure

### Header Component
```html
<header class="bg-white shadow-sm border-b border-gray-200 fixed top-0 left-0 right-0 z-40">
    <div class="flex items-center justify-between px-4 py-3">
        <!-- Left: Logo + Menu Toggle -->
        <div class="flex items-center space-x-4">
            <button id="sidebarToggle" class="p-2 rounded-lg hover:bg-gray-100 transition-colors">
                <i class="fas fa-bars text-gray-600"></i>
            </button>
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-recycle text-blue-600 text-xl"></i>
                </div>
                <div>
                    <h1 class="text-xl font-semibold text-gray-900">TES Group</h1>
                    <p class="text-sm text-gray-500">[Page Description]</p>
                </div>
            </div>
        </div>
        
        <!-- Right: Search + Notifications + User Menu -->
        <div class="flex items-center space-x-4">
            <!-- Search Bar -->
            <div class="hidden md:block relative">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <i class="fas fa-search text-gray-400"></i>
                </div>
                <input type="text" placeholder="ค้นหา..." 
                       class="w-64 pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors">
            </div>
            
            <!-- Notifications -->
            <div class="relative">
                <button class="p-2 rounded-lg hover:bg-gray-100 transition-colors relative">
                    <i class="fas fa-bell text-yellow-600"></i>
                    <span class="absolute -top-1 -right-1 bg-red-500 text-white text-xs rounded-full h-5 w-5 flex items-center justify-center">3</span>
                </button>
            </div>
            
            <!-- User Menu -->
            <div class="relative">
                <button id="userMenuToggle" class="flex items-center space-x-3 p-2 rounded-lg hover:bg-gray-100 transition-colors">
                    <img src="https://placehold.co/32x32/6366f1/ffffff?text=U" alt="User" class="w-8 h-8 rounded-full">
                    <div class="hidden md:block text-left">
                        <p class="text-sm font-medium text-gray-900" id="currentUser">ผู้ดูแลระบบ</p>
                        <p class="text-xs text-gray-500">admin@tesgroup.com</p>
                    </div>
                    <i class="fas fa-chevron-down text-gray-400"></i>
                </button>
                
                <!-- User Dropdown Menu -->
                <div id="userMenu" class="hidden absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg border border-gray-200 py-1">
                    <a href="#" class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                        <i class="fas fa-user mr-3 text-blue-600"></i>
                        โปรไฟล์
                    </a>
                    <a href="#" class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                        <i class="fas fa-cog mr-3 text-gray-600"></i>
                        ตั้งค่า
                    </a>
                    <hr class="my-1">
                    <a href="#" id="logoutBtn" class="flex items-center px-4 py-2 text-sm text-red-600 hover:bg-red-50">
                        <i class="fas fa-sign-out-alt mr-3 text-red-600"></i>
                        ออกจากระบบ
                    </a>
                </div>
            </div>
        </div>
    </div>
</header>
```

### Sidebar Component
```html
<aside id="sidebar" class="sidebar-transition sidebar-expanded fixed left-0 top-16 h-screen bg-white shadow-lg border-r border-gray-200 z-30">
    <div class="h-full flex flex-col">
        <!-- Navigation Menu -->
        <nav class="flex-1 px-4 py-6 space-y-2">
            <!-- Active Menu Item -->
            <a href="dashboard.html" class="flex items-center px-3 py-2 text-sm font-medium text-white bg-primary-600 rounded-lg" data-tooltip="แดชบอร์ด">
                <i class="fas fa-tachometer-alt mr-3 text-white"></i>
                <span class="sidebar-text">แดชบอร์ด</span>
            </a>
            
            <!-- Regular Menu Items -->
            <a href="users.html" class="flex items-center px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 rounded-lg" data-tooltip="จัดการผู้ใช้">
                <i class="fas fa-users mr-3 text-blue-600"></i>
                <span class="sidebar-text">จัดการผู้ใช้</span>
            </a>
        </nav>
        
        <!-- Sidebar Footer -->
        <div class="p-4 border-t border-gray-200">
            <div class="flex items-center space-x-3">
                <div class="w-8 h-8 bg-primary-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-info-circle text-primary-600"></i>
                </div>
                <div class="sidebar-text">
                    <p class="text-xs text-gray-500">เวอร์ชัน 1.0.0</p>
                    <p class="text-xs text-gray-400">© 2024 TES Group</p>
                </div>
            </div>
        </div>
    </div>
</aside>
```

### Main Content Area
```html
<main id="mainContent" class="main-content-transition ml-64 pt-16 min-h-screen">
    <div class="p-6">
        <!-- Page Header -->
        <div class="mb-8">
            <div class="flex justify-between items-center">
                <div>
                    <h2 class="text-2xl font-bold text-gray-900 mb-2">[Page Title]</h2>
                    <p class="text-gray-600">[Page Description]</p>
                </div>
                <button class="bg-primary-600 text-white px-4 py-2 rounded-lg hover:bg-primary-700 transition-colors">
                    <i class="fas fa-plus mr-2"></i>
                    [Action Button]
                </button>
            </div>
        </div>
        
        <!-- Page Content -->
        <!-- ... -->
    </div>
</main>
```

## 📱 Responsive Design

### Breakpoints
- **Mobile**: < 768px
- **Tablet**: 768px - 1024px
- **Desktop**: > 1024px

### Mobile Adaptations
```css
@media (max-width: 768px) {
    /* Hide hamburger menu */
    #sidebarToggle {
        display: none !important;
    }
    
    /* Force sidebar to be collapsed */
    #sidebar {
        width: 4rem !important;
    }
    
    /* Adjust main content margin */
    #mainContent {
        margin-left: 4rem !important;
    }
    
    /* Hide sidebar text */
    .sidebar-text {
        display: none !important;
    }
    
    /* Hide search bar */
    .search-bar {
        display: none;
    }
    
    /* Hide user info */
    .user-info {
        display: none;
    }
}
```

## 🎯 Component Standards

### Cards
```html
<div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
    <!-- Card Content -->
</div>
```

### Stats Cards
```html
<div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
    <div class="flex items-center justify-between">
        <div>
            <p class="text-sm font-medium text-gray-600">[Stat Label]</p>
            <p class="text-2xl font-bold text-gray-900">[Stat Value]</p>
            <p class="text-xs text-gray-500 mt-1">[Unit]</p>
        </div>
        <div class="w-12 h-12 bg-[color]-100 rounded-lg flex items-center justify-center">
            <i class="fas fa-[icon] text-[color]-600 text-xl"></i>
        </div>
    </div>
    <div class="mt-4 flex items-center text-sm text-[color]-600">
        <i class="fas fa-[icon] mr-1"></i>
        <span>[Status Text]</span>
    </div>
</div>
```

### Buttons
```html
<!-- Primary Button -->
<button class="bg-primary-600 text-white px-4 py-2 rounded-lg hover:bg-primary-700 transition-colors">
    <i class="fas fa-[icon] mr-2"></i>
    [Button Text]
</button>

<!-- Secondary Button -->
<button class="bg-white text-gray-700 px-4 py-2 rounded-lg border border-gray-300 hover:bg-gray-50 transition-colors">
    <i class="fas fa-[icon] mr-2"></i>
    [Button Text]
</button>
```

### Form Elements
```html
<!-- Input Field -->
<div>
    <label for="field" class="block text-sm font-semibold text-gray-700 mb-3">
        <i class="fas fa-[icon] mr-2 text-blue-600"></i>
        [Label Text]
    </label>
    <input type="text" 
           id="field" 
           name="field"
           class="w-full px-4 py-4 border border-gray-300 rounded-xl text-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
           placeholder="[Placeholder]">
</div>

<!-- Select Field -->
<div>
    <label for="select" class="block text-sm font-semibold text-gray-700 mb-3">
        <i class="fas fa-[icon] mr-2 text-blue-600"></i>
        [Label Text]
    </label>
    <select id="select" 
            name="select"
            class="w-full px-4 py-4 border border-gray-300 rounded-xl text-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors">
        <option value="">[Default Option]</option>
        <option value="1">[Option 1]</option>
    </select>
</div>
```

### Focus States Standards
```css
/* Standard Focus Classes */
focus:outline-none          /* Remove browser default outline */
focus:ring-2               /* Add ring effect (2px) */
focus:ring-blue-500        /* Blue ring color */
focus:border-blue-500      /* Blue border color */
transition-colors          /* Smooth color transitions */

/* Search Bar Focus */
class="w-64 pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"

/* Form Input Focus */
class="w-full px-4 py-4 border border-gray-300 rounded-xl text-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"

/* Small Form Input Focus */
class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 transition-colors"
```

**Important Notes:**
- Always use `focus:outline-none` to prevent browser default outline
- Use `focus:ring-blue-500` for consistent blue focus color
- Use `focus:border-blue-500` for border color change
- Include `transition-colors` for smooth animations
- Ring size: `focus:ring-2` for large inputs, `focus:ring-1` for small inputs

### Input Height and Border Standards
```css
/* Standard Input Heights */
py-2          /* 8px padding - Standard height for most inputs */
py-3          /* 12px padding - Medium height for special inputs */
py-4          /* 16px padding - Large height for important inputs */

/* Standard Border Thickness */
border        /* 1px border - Standard thickness */
border-2      /* 2px border - Thick border for emphasis */

/* Standard Input Classes */
/* Small Input (py-2) */
class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 transition-colors"

/* Medium Input (py-3) */
class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"

/* Large Input (py-4) */
class="w-full px-4 py-4 border border-gray-300 rounded-xl text-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
```

**Height Guidelines:**
- **py-2**: Use for search bars, filter inputs, and standard form fields
- **py-3**: Use for important form fields that need more visual weight
- **py-4**: Use for critical input fields like passwords, main data entry

**Border Guidelines:**
- **border**: Standard 1px border for all inputs
- **border-2**: Use only for special emphasis or error states

### Tables
```html
<div class="bg-white rounded-lg shadow-sm border border-gray-200">
    <div class="p-6 border-b border-gray-200">
        <div class="flex justify-between items-center">
            <h3 class="text-lg font-semibold text-gray-900">[Table Title]</h3>
            <div class="flex space-x-2">
                <button class="px-3 py-1 text-sm border border-gray-300 rounded-lg hover:bg-gray-50">
                    <i class="fas fa-download mr-1"></i>
                    ส่งออก
                </button>
                <button class="px-3 py-1 text-sm border border-gray-300 rounded-lg hover:bg-gray-50">
                    <i class="fas fa-filter mr-1"></i>
                    กรอง
                </button>
            </div>
        </div>
    </div>
    
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">[Column 1]</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">[Column 2]</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <tr class="hover:bg-gray-50">
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">[Data 1]</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">[Data 2]</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
```

## 🎨 Animation Standards

### Transitions
```css
/* Standard Transition */
transition: all 0.3s ease-in-out;

/* Sidebar Transition */
transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);

/* Button Hover */
transition: all 0.2s ease-in-out;
```

### Hover Effects
```css
/* Card Hover */
hover:shadow-md transition-shadow

/* Button Hover */
hover:bg-primary-700 transition-colors

/* Scale Effect */
hover:scale-105 transition-transform
```

### Loading States
```css
.loading {
    position: relative;
    overflow: hidden;
}

.loading::after {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.4), transparent);
    animation: loading 1.5s infinite;
}
```

## 🔧 JavaScript Standards

### Sidebar Management
```javascript
const sidebarToggle = document.getElementById('sidebarToggle');
const sidebar = document.getElementById('sidebar');
const mainContent = document.getElementById('mainContent');
const sidebarTexts = document.querySelectorAll('.sidebar-text');
let sidebarCollapsed = false;

sidebarToggle.addEventListener('click', () => {
    if (window.innerWidth < 768) return;
    
    sidebarCollapsed = !sidebarCollapsed;
    
    if (sidebarCollapsed) {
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
});
```

### User Menu Management
```javascript
const userMenuToggle = document.getElementById('userMenuToggle');
const userMenu = document.getElementById('userMenu');

userMenuToggle.addEventListener('click', () => {
    userMenu.classList.toggle('hidden');
});

// Close user menu when clicking outside
document.addEventListener('click', (e) => {
    if (!userMenuToggle.contains(e.target) && !userMenu.contains(e.target)) {
        userMenu.classList.add('hidden');
    }
});
```

### Authentication Check
```javascript
// Check authentication
if (sessionStorage.getItem('isLoggedIn') !== 'true') {
    sessionStorage.setItem('isLoggedIn', 'true');
    sessionStorage.setItem('currentUser', 'admin');
}

// Set current user
const currentUser = sessionStorage.getItem('currentUser') || 'ผู้ดูแลระบบ';
document.getElementById('currentUser').textContent = currentUser;
```

## 📋 Navigation Menu Structure

### Standard Menu Items
```html
<!-- Dashboard -->
<a href="dashboard.html" class="flex items-center px-3 py-2 text-sm font-medium text-white bg-primary-600 rounded-lg" data-tooltip="แดชบอร์ด">
    <i class="fas fa-tachometer-alt mr-3 text-white"></i>
    <span class="sidebar-text">แดชบอร์ด</span>
</a>

<!-- User Management -->
<a href="users.html" class="flex items-center px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 rounded-lg" data-tooltip="จัดการผู้ใช้">
    <i class="fas fa-users mr-3 text-blue-600"></i>
    <span class="sidebar-text">จัดการผู้ใช้</span>
</a>

<!-- Hospital Management -->
<a href="hospitals.html" class="flex items-center px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 rounded-lg" data-tooltip="โรงพยาบาล">
    <i class="fas fa-hospital mr-3 text-green-600"></i>
    <span class="sidebar-text">โรงพยาบาล</span>
</a>

<!-- Factory Management -->
<a href="factories.html" class="flex items-center px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 rounded-lg" data-tooltip="โรงกำจัดมูลฝอย">
    <i class="fas fa-industry mr-3 text-orange-600"></i>
    <span class="sidebar-text">โรงกำจัดมูลฝอย</span>
</a>

<!-- Waste Type Management -->
<a href="waste-types.html" class="flex items-center px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 rounded-lg" data-tooltip="ประเภทมูลฝอย">
    <i class="fas fa-trash mr-3 text-red-600"></i>
    <span class="sidebar-text">ประเภทมูลฝอย</span>
</a>

<!-- Transaction Management -->
<a href="transactions.html" class="flex items-center px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 rounded-lg" data-tooltip="บันทึกรายการ">
    <i class="fas fa-clipboard-list mr-3 text-purple-600"></i>
    <span class="sidebar-text">บันทึกรายการ</span>
</a>

<!-- QR Code Management -->
<a href="qr-codes.html" class="flex items-center px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 rounded-lg" data-tooltip="QR Code">
    <i class="fas fa-qrcode mr-3 text-indigo-600"></i>
    <span class="sidebar-text">QR Code</span>
</a>

<!-- Reports -->
<a href="reports.html" class="flex items-center px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 rounded-lg" data-tooltip="รายงาน">
    <i class="fas fa-chart-bar mr-3 text-teal-600"></i>
    <span class="sidebar-text">รายงาน</span>
</a>

<!-- Help -->
<a href="help.html" class="flex items-center px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 rounded-lg" data-tooltip="ช่วยเหลือ">
    <i class="fas fa-question-circle mr-3 text-gray-600"></i>
    <span class="sidebar-text">ช่วยเหลือ</span>
</a>
```

## 🎯 Icon Color Standards

### Navigation Icons
- **Dashboard**: `text-white` (when active)
- **Users**: `text-blue-600`
- **Hospitals**: `text-green-600`
- **Factories**: `text-orange-600`
- **Waste Types**: `text-red-600`
- **Transactions**: `text-purple-600`
- **QR Codes**: `text-indigo-600`
- **Reports**: `text-teal-600`
- **Help**: `text-gray-600`

### Status Icons
- **Success/Online**: `text-green-600`
- **Warning**: `text-yellow-600`
- **Error/Offline**: `text-red-600`
- **Info**: `text-blue-600`

## 📱 Mobile Responsive Standards

### Sidebar Behavior
- **Desktop**: Full sidebar (16rem/256px)
- **Tablet**: Collapsed sidebar (4rem/64px)
- **Mobile**: Collapsed sidebar + hidden text

### Header Adaptations
- **Desktop**: Full header with search
- **Tablet**: Header without search
- **Mobile**: Minimal header

### Content Layout
- **Desktop**: Multi-column grids
- **Tablet**: Two-column grids
- **Mobile**: Single-column layout

## 🔍 Accessibility Standards

### Keyboard Navigation
- All interactive elements must be keyboard accessible
- Use `tabindex` for custom elements
- Provide focus indicators

### Screen Reader Support
- Use semantic HTML elements
- Provide `alt` text for images
- Use `aria-label` for icon-only buttons

### Color Contrast
- Minimum contrast ratio: 4.5:1 for normal text
- Minimum contrast ratio: 3:1 for large text

## 📝 File Naming Conventions

### HTML Files
- **Login**: `index.html`
- **Pages**: `pages/[page-name].html`
- **Examples**: `example-local.html`

### CSS Files
- **Main Styles**: `assets/css/style.css`
- **Tailwind**: `assets/css/tailwind.css`
- **Source**: `src/input.css`

### JavaScript Files
- **Main Script**: `assets/js/main.js`

## 🚀 Performance Standards

### Loading Times
- **Initial Load**: < 3 seconds
- **Page Transitions**: < 1 second
- **Image Loading**: Lazy loading for images

### Bundle Size
- **CSS**: < 100KB (minified)
- **JavaScript**: < 50KB (minified)
- **Images**: Optimized formats (WebP, AVIF)

## 🔧 Development Tools

### Required Dependencies
```json
{
  "devDependencies": {
    "tailwindcss": "^4.1.13"
  }
}
```

### Build Scripts
```json
{
  "scripts": {
    "build-css": "tailwindcss -i ./src/input.css -o ./assets/css/tailwind.css --watch",
    "build": "tailwindcss -i ./src/input.css -o ./assets/css/tailwind.css --minify",
    "dev": "tailwindcss -i ./src/input.css -o ./assets/css/tailwind.css --watch"
  }
}
```

## 📋 Checklist for New Pages

### Required Elements
- [ ] Header with logo and navigation
- [ ] Sidebar with proper menu structure
- [ ] Main content area with proper spacing
- [ ] Page title and description
- [ ] Responsive design implementation
- [ ] Proper color scheme usage
- [ ] FontAwesome icons
- [ ] Prompt font family
- [ ] JavaScript functionality
- [ ] Authentication check
- [ ] Mobile responsive behavior

### Optional Elements
- [ ] Stats cards
- [ ] Data tables
- [ ] Action buttons
- [ ] Search functionality
- [ ] Filter options
- [ ] Pagination
- [ ] Loading states
- [ ] Error handling

## 📚 Resources

### External Dependencies
- **Tailwind CSS**: https://tailwindcss.com/
- **FontAwesome**: https://fontawesome.com/
- **Google Fonts**: https://fonts.google.com/

### Documentation
- **Tailwind Docs**: https://tailwindcss.com/docs
- **FontAwesome Docs**: https://fontawesome.com/docs
- **Prompt Font**: https://fonts.google.com/specimen/Prompt

---

**Version**: 1.0.0  
**Last Updated**: 2025  
**Maintained by**: TES Group Development Team
