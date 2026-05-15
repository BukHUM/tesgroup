import './bootstrap';
import { initTheme } from './theme';

// 1. Import Font Awesome CSS
import '@fortawesome/fontawesome-free/css/all.css';

initTheme();

// 2. Import SweetAlert2
import Swal from 'sweetalert2';
import 'sweetalert2/dist/sweetalert2.min.css';

// ทำให้ Swal พร้อมใช้งานได้ทั่วทั้งโปรเจกต์ (แบบ Global)
window.Swal = Swal;

// Load page-specific scripts lazily
if (document.getElementById('loginForm')) {
    import('./pages/login');
}
