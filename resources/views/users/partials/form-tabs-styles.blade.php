@push('styles')
<style>
    .user-form-page {
        background: rgb(241 245 249);
        min-height: calc(100vh - 4rem);
        padding-bottom: 4.75rem;
    }
    .user-form-shell {
        background: transparent;
        border: none;
        box-shadow: none;
    }
    .user-form-card__title {
        letter-spacing: -0.01em;
        text-transform: none;
    }
    .user-form-layout {
        display: grid;
        grid-template-columns: 1fr;
        gap: 1.25rem;
    }
    @media (min-width: 1280px) {
        .user-form-layout {
            grid-template-columns: repeat(12, minmax(0, 1fr));
            gap: 1.25rem;
        }
        .user-form-layout__main {
            grid-column: span 8 / span 8;
        }
        .user-form-layout__sidebar {
            grid-column: span 4 / span 4;
        }
    }
    /* มือถือ: รูป/แถบข้างก่อน เนื้อหาหลักทีหลัง */
    .user-form-layout__sidebar {
        order: 1;
    }
    .user-form-layout__main {
        order: 2;
    }
    @media (min-width: 1280px) {
        .user-form-layout__sidebar,
        .user-form-layout__main {
            order: unset;
        }
    }
    .user-page-header {
        display: flex;
        flex-direction: column;
        gap: 0.75rem;
        margin-bottom: 1rem;
    }
    @media (min-width: 640px) {
        .user-page-header {
            flex-direction: row;
            align-items: center;
            justify-content: space-between;
        }
    }
    .user-page-actions {
        display: flex;
        flex-wrap: nowrap;
        align-items: center;
        gap: 0.5rem;
        max-width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: none;
        padding-bottom: 1px;
    }
    .user-page-actions::-webkit-scrollbar {
        display: none;
    }
    .user-page-actions > * {
        flex-shrink: 0;
    }
    .user-form-tabs__panel {
        display: flex;
        flex-direction: column;
        gap: 1.25rem;
    }
    .user-form-sidebar-stack {
        display: flex;
        flex-direction: column;
        gap: 1.25rem;
    }
    .user-form-tabs__nav {
        display: flex;
        flex-wrap: nowrap;
        gap: 0.35rem;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: none;
        position: sticky;
        top: 0;
        z-index: 20;
        margin: 0 0 1.25rem;
        padding: 0.3rem;
        border-radius: 0.75rem;
        border: 1px solid rgb(226 232 240);
        background: rgb(255 255 255);
        box-shadow: 0 1px 3px rgb(15 23 42 / 0.05);
    }
    .user-form-tabs__nav::-webkit-scrollbar {
        display: none;
    }
    .user-form-tabs__btn {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        border-radius: 0.5rem;
        padding: 0.5rem 0.85rem;
        font-size: 0.8125rem;
        font-weight: 500;
        color: rgb(100 116 139);
        transition: background-color 0.15s, color 0.15s, border-color 0.15s;
        white-space: nowrap;
        border: 1px solid transparent;
        flex-shrink: 0;
    }
    .user-form-tabs__btn:hover {
        color: rgb(15 23 42);
        background: rgb(248 250 252);
    }
    .user-form-tabs__btn.is-active {
        color: rgb(30 64 175);
        font-weight: 600;
        background: rgb(239 246 255);
        border-color: rgb(191 219 254);
    }
    .user-form-tabs__btn .tab-icon {
        font-size: 0.75rem;
        color: rgb(148 163 184);
    }
    .user-form-tabs__btn.is-active .tab-icon {
        color: rgb(37 99 235);
    }
    .user-form-tabs__panel[hidden] {
        display: none !important;
    }
    .user-form-sticky-actions {
        position: fixed;
        bottom: 0;
        left: 0;
        right: 0;
        z-index: 45;
        border-top: 1px solid rgb(226 232 240);
        background: rgb(255 255 255 / 0.97);
        backdrop-filter: blur(10px);
        box-shadow: 0 -4px 20px rgb(15 23 42 / 0.08);
        padding: 0.65rem 0.75rem;
    }
    .user-form-sticky-actions__inner {
        display: flex;
        flex-direction: row;
        flex-wrap: nowrap;
        align-items: stretch;
        gap: 0.5rem;
        max-width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: none;
    }
    .user-form-sticky-actions__inner::-webkit-scrollbar {
        display: none;
    }
    .user-form-sticky-actions__inner > * {
        flex: 1 1 auto;
        min-width: max-content;
        white-space: nowrap;
    }
    @media (min-width: 640px) {
        .user-form-sticky-actions {
            padding: 0.75rem 1rem;
        }
        .user-form-sticky-actions__inner {
            justify-content: flex-end;
            overflow-x: visible;
        }
        .user-form-sticky-actions__inner > * {
            flex: 0 0 auto;
            min-width: 0;
        }
    }
    @media (min-width: 768px) {
        .tes-main-content.ml-64 .user-form-sticky-actions {
            left: 16rem;
        }
        .tes-main-content.ml-16 .user-form-sticky-actions {
            left: 4rem;
        }
    }
    @media (min-width: 1280px) {
        .user-form-sticky-actions {
            padding-left: 1.5rem;
            padding-right: 1.5rem;
        }
        .user-form-sidebar-stack {
            position: sticky;
            top: 1rem;
            align-self: start;
        }
    }
    @media (max-width: 639px) {
        .user-form-page {
            padding-left: 0.75rem;
            padding-right: 0.75rem;
        }
        .user-form-layout--padded {
            padding-left: 0;
            padding-right: 0;
        }
        .user-form-card {
            border-radius: 0.625rem;
        }
    }
</style>
@endpush
