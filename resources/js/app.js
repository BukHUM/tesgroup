import './bootstrap';
import './list-clickable-rows';
import { dateToLocalIso, isoToDisplay, localTodayIso, localYesterdayIso } from './date-local';
import {
    initTimeHhmmMask,
    maskHhmmPartial,
    normalizeHhmm,
    applyHhmmMask,
} from './time-hhmm-mask';
import { initTheme } from './theme';
import { initFontSize } from './font-size';

window.TesDate = { dateToLocalIso, isoToDisplay, localTodayIso, localYesterdayIso };
window.TesTimeHhmm = { mask: maskHhmmPartial, normalize: normalizeHhmm, applyMask: applyHhmmMask };
window.tesNormalizeTimeInput = normalizeHhmm;
initTimeHhmmMask();

import '@fortawesome/fontawesome-free/css/all.css';
import '@fontsource/prompt/300.css';
import '@fontsource/prompt/400.css';
import '@fontsource/prompt/500.css';
import '@fontsource/prompt/600.css';
import '@fontsource/prompt/700.css';

initTheme();
initFontSize();

import Swal from 'sweetalert2';
import 'sweetalert2/dist/sweetalert2.min.css';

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

import './admin/shell';
import { attachDropdownKeyboardNav } from './admin/dropdown-keyboard-nav';

window.tesAttachDropdownKeyboardNav = attachDropdownKeyboardNav;

if (document.getElementById('loginForm')) {
    import('./pages/login');
}
if (document.querySelector('[data-settings-anchor-nav]')) {
    import('./pages/mobile-settings-sections');
}
