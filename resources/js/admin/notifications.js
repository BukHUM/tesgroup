import { jsonHeaders } from './csrf';

function formatTime(dateString) {
    const date = new Date(dateString);
    const now = new Date();
    const diff = now - date;

    if (diff < 60000) return 'เมื่อสักครู่';
    if (diff < 3600000) return `${Math.floor(diff / 60000)} นาทีที่แล้ว`;
    if (diff < 86400000) return `${Math.floor(diff / 3600000)} ชั่วโมงที่แล้ว`;
    return `${Math.floor(diff / 86400000)} วันที่แล้ว`;
}

function iconForType(type) {
    const map = {
        transaction_created: ['fas fa-plus-circle', 'text-green-500'],
        transaction_checkin: ['fas fa-sign-in-alt', 'text-blue-500'],
        transaction_completed: ['fas fa-check-circle', 'text-green-600'],
        transaction_updated: ['fas fa-edit', 'text-yellow-500'],
        system_update: ['fas fa-sync-alt', 'text-purple-500'],
        maintenance: ['fas fa-tools', 'text-orange-500'],
        user_created: ['fas fa-user-plus', 'text-indigo-500'],
        error: ['fas fa-exclamation-triangle', 'text-red-500'],
        feedback_ticket_created: ['fas fa-inbox', 'text-violet-500'],
        feedback_ticket_status: ['fas fa-flag', 'text-amber-500'],
        feedback_ticket_reply_staff: ['fas fa-headset', 'text-blue-500'],
        feedback_ticket_reply_reporter: ['fas fa-comment-dots', 'text-teal-500'],
        feedback_ticket_assigned: ['fas fa-user-check', 'text-indigo-500'],
        mobile_device_registration_request: ['fas fa-mobile-screen-button', 'text-cyan-600'],
    };
    return map[type] || ['fas fa-bell', 'text-blue-500'];
}

/**
 * Notification API + DOM list rendering. Open/close state is owned by Alpine adminShell.
 */
export function createNotificationController(getEls) {
    let notifications = [];
    let unreadCount = 0;

    function updateNotificationUI() {
        const { badge, markAllBtn, list } = getEls();
        if (!badge || !markAllBtn || !list) return;

        if (unreadCount > 0) {
            badge.textContent = String(unreadCount);
            badge.classList.remove('hidden');
            markAllBtn.classList.remove('hidden');
        } else {
            badge.classList.add('hidden');
            markAllBtn.classList.add('hidden');
        }

        if (notifications.length === 0) {
            list.innerHTML = `
                <div class="p-4 text-center text-gray-500">
                    <div class="w-16 h-16 rounded-full bg-gray-100 flex items-center justify-center mx-auto mb-3">
                        <i class="fas fa-bell-slash text-2xl text-gray-400"></i>
                    </div>
                    <p class="text-gray-600 font-medium">ไม่มีการแจ้งเตือน</p>
                    <p class="text-sm text-gray-400 mt-1">เมื่อมีการอัพเดตใหม่จะแสดงที่นี่</p>
                </div>`;
            return;
        }

        list.innerHTML = notifications.map((notification) => {
            const [iconClass, iconColor] = iconForType(notification.type);
            return `
                <div class="p-4 border-b border-blue-200 hover:bg-blue-50 cursor-pointer overflow-hidden ${!notification.is_read ? 'bg-blue-50' : ''}"
                     data-notification-id="${notification.id}">
                    <div class="flex items-start gap-3 min-w-0">
                        <div class="flex-shrink-0">
                            <div class="w-8 h-8 rounded-full bg-white flex items-center justify-center shadow-sm">
                                <i class="${iconClass} ${iconColor} text-sm"></i>
                            </div>
                        </div>
                        <div class="flex-1 min-w-0 overflow-hidden">
                            <p class="text-sm font-medium text-gray-900 break-words">${notification.title}</p>
                            <p class="text-sm text-gray-600 mt-1 break-words line-clamp-3">${notification.message}</p>
                            <p class="text-xs text-gray-400 mt-1">${formatTime(notification.created_at)}</p>
                        </div>
                        <div class="flex flex-shrink-0 items-center gap-1.5">
                            ${!notification.is_read ? '<div class="w-2 h-2 rounded-full bg-blue-500 animate-pulse"></div>' : ''}
                            <button type="button" data-notification-delete="${notification.id}" class="text-gray-400 hover:text-red-500 p-1 rounded-full hover:bg-red-50 transition-colors" title="ลบการแจ้งเตือน">
                                <i class="fas fa-trash-alt text-xs"></i>
                            </button>
                        </div>
                    </div>
                </div>`;
        }).join('');
    }

    async function loadNotifications() {
        try {
            const response = await fetch('/api/notifications', {
                method: 'GET',
                headers: jsonHeaders(),
                credentials: 'same-origin',
            });
            if (response.ok) {
                const data = await response.json();
                notifications = data.notifications || [];
                unreadCount = data.unread_count || 0;
            } else {
                notifications = [];
                unreadCount = 0;
            }
        } catch (error) {
            console.warn('Error loading notifications:', error);
            notifications = [];
            unreadCount = 0;
        }
        updateNotificationUI();
    }

    async function markAsRead(notificationId) {
        try {
            const response = await fetch(`/api/notifications/${notificationId}/mark-read`, {
                method: 'POST',
                headers: jsonHeaders(),
                credentials: 'same-origin',
            });
            if (!response.ok) return;
            const notification = notifications.find((n) => n.id === notificationId);
            if (notification && !notification.is_read) {
                notification.is_read = true;
                notification.read_at = new Date().toISOString();
                unreadCount--;
                updateNotificationUI();
            }
            const targetUrl = notification?.data?.url;
            if (targetUrl) {
                window.location.href = targetUrl;
            }
        } catch (error) {
            console.error('Error marking notification as read:', error);
        }
    }

    async function deleteNotification(notificationId) {
        if (!confirm('คุณต้องการลบการแจ้งเตือนนี้หรือไม่?')) return;
        try {
            const response = await fetch(`/api/notifications/${notificationId}`, {
                method: 'DELETE',
                headers: jsonHeaders(),
                credentials: 'same-origin',
            });
            if (!response.ok) return;
            const notification = notifications.find((n) => n.id === notificationId);
            if (notification && !notification.is_read) unreadCount--;
            notifications = notifications.filter((n) => n.id !== notificationId);
            updateNotificationUI();
        } catch (error) {
            console.error('Error deleting notification:', error);
        }
    }

    async function markAllAsRead() {
        try {
            const response = await fetch('/api/notifications/mark-all-read', {
                method: 'POST',
                headers: jsonHeaders(),
                credentials: 'same-origin',
            });
            if (!response.ok) return;
            notifications.forEach((n) => {
                n.is_read = true;
                n.read_at = new Date().toISOString();
            });
            unreadCount = 0;
            updateNotificationUI();
        } catch (error) {
            console.error('Error marking all as read:', error);
        }
    }

    function bindListClicks() {
        const { list } = getEls();
        if (!list || list.dataset.bound === '1') return;
        list.dataset.bound = '1';
        list.addEventListener('click', (e) => {
            const del = e.target.closest('[data-notification-delete]');
            if (del) {
                e.stopPropagation();
                deleteNotification(Number(del.getAttribute('data-notification-delete')));
                return;
            }
            const row = e.target.closest('[data-notification-id]');
            if (row) {
                markAsRead(Number(row.getAttribute('data-notification-id')));
            }
        });
    }

    bindListClicks();
    loadNotifications();
    setInterval(loadNotifications, 30000);

    window.loadNotifications = loadNotifications;
    window.markAsRead = markAsRead;
    window.deleteNotification = (id, event) => {
        event?.stopPropagation?.();
        deleteNotification(id);
    };
    window.markAllAsRead = markAllAsRead;

    return { loadNotifications, markAllAsRead, updateNotificationUI };
}
