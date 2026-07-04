import './bootstrap';
import './list-clickable-rows';
import { dateToLocalIso, isoToDisplay, localTodayIso, localYesterdayIso } from './date-local';
import { initTheme } from './theme';
import { initFontSize } from './font-size';

window.TesDate = { dateToLocalIso, isoToDisplay, localTodayIso, localYesterdayIso };

// 1. Import Font Awesome CSS
import '@fortawesome/fontawesome-free/css/all.css';

initTheme();
initFontSize();

// 2. Import SweetAlert2
import Swal from 'sweetalert2';
import 'sweetalert2/dist/sweetalert2.min.css';

// ทำให้ Swal พร้อมใช้งานได้ทั่วทั้งโปรเจกต์ (แบบ Global)
window.Swal = Swal;

/** Toast มุมล่างขวา — ไม่บัง header, ปิดด้วยกากบาทได้ */
window.showAppToast = function showAppToast(options = {}) {
    const Toast = Swal.mixin({
        toast: true,
        position: 'bottom-end',
        showConfirmButton: false,
        showCloseButton: true,
        timer: options.timer ?? 4000,
        timerProgressBar: true,
        customClass: {
            popup: 'tes-app-toast',
            closeButton: 'tes-app-toast-close',
        },
        didOpen: (toast) => {
            toast.addEventListener('mouseenter', Swal.stopTimer);
            toast.addEventListener('mouseleave', Swal.resumeTimer);
        },
    });

    return Toast.fire({
        icon: options.icon ?? 'success',
        title: options.title ?? '',
        ...options,
    });
};

// Load page-specific scripts lazily
if (document.getElementById('loginForm')) {
    import('./pages/login');
}
if (document.querySelector('[data-settings-anchor-nav]')) {
    import('./pages/mobile-settings-sections');
}
