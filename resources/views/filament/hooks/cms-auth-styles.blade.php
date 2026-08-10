<style>
    /* ===== Login (simple layout) ===== */
    .fi-simple-layout {
        background-color: #f5fafd !important;
        font-family: 'Prompt', ui-sans-serif, system-ui, sans-serif;
    }

    .fi-simple-main {
        border: 1px solid #bdbdbd !important;
        box-shadow: 0 8px 24px rgb(66 165 245 / 0.12) !important;
        border-radius: 1rem !important;
    }

    .fi-logo {
        margin-inline: auto;
    }

    .fi-simple-header {
        margin-bottom: 1.5rem;
    }

    .fi-cms-login-form .fi-btn-primary,
    .fi-simple-main .fi-btn.fi-color-primary {
        --c-400: 66, 165, 245;
        --c-500: 66, 165, 245;
        --c-600: 30, 136, 229;
    }

    /* ===== Panel shell: smooth sidebar + full-width main ===== */
    .fi-layout {
        font-family: 'Prompt', ui-sans-serif, system-ui, sans-serif;
    }

    /* Override Filament's lg:transition-none so collapse/expand animates on desktop */
    .fi-sidebar.fi-main-sidebar {
        transition-property: width, min-width, max-width, padding, transform, box-shadow, background-color !important;
        transition-duration: 300ms !important;
        transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1) !important;
        will-change: width;
    }

    .fi-main-ctn {
        transition-property: margin, padding, width, flex-basis, opacity !important;
        transition-duration: 300ms !important;
        transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1) !important;
    }

    @media (min-width: 1024px) {
        .fi-sidebar.fi-main-sidebar.fi-sidebar-open {
            width: var(--sidebar-width, 16rem) !important;
        }

        /* Icon-rail when collapsed — keeps layout stable while animating width */
        .fi-sidebar.fi-main-sidebar:not(.fi-sidebar-open) {
            width: 4.5rem !important;
        }

        .fi-sidebar.fi-main-sidebar:not(.fi-sidebar-open) .fi-sidebar-nav {
            padding-left: 0.75rem;
            padding-right: 0.75rem;
            transition: padding 300ms cubic-bezier(0.4, 0, 0.2, 1);
        }
    }

    /* Main content uses full available width (no max-w-7xl empty gutters) */
    .fi-main {
        max-width: 100% !important;
        width: 100% !important;
    }

    .fi-page > section,
    .fi-ta-ctn,
    .fi-section {
        width: 100%;
    }

    /* Page title lives in the topbar (between sidebar toggle and user menu) */
    .fi-topbar > nav > .fi-topbar-open-sidebar-btn,
    .fi-topbar > nav > .fi-topbar-close-sidebar-btn {
        order: 1;
    }

    .fi-cms-topbar-title {
        order: 2;
        display: flex;
        min-width: 0;
        flex: 1 1 auto;
        align-items: center;
    }

    .fi-cms-topbar-title-text {
        margin: 0;
        font-size: 1.125rem;
        font-weight: 600;
        line-height: 1.4;
        letter-spacing: -0.01em;
        color: #111827;
    }

    .fi-topbar > nav > .ms-auto {
        order: 3;
    }

    /* Hide duplicate heading in page body; keep header actions / breadcrumbs */
    .fi-header-heading {
        display: none !important;
    }

    .fi-header > div:first-child:not(:has(.fi-breadcrumbs)):not(:has(.fi-header-subheading)) {
        display: none;
    }

    .fi-header:not(:has(.fi-breadcrumbs)):not(:has(.fi-header-subheading)):not(:has(.fi-ac)) {
        display: none;
    }

    /*
     * Pin the topbar; scroll only <main>. Sticky toolbars then use top:0 and
     * sit flush under the navbar — never overlap or slide underneath it.
     * Scoped to .fi-layout so the simple login layout is unaffected.
     */
    .fi-panel-cms .fi-layout {
        height: 100vh;
        max-height: 100vh;
        overflow: hidden;
    }

    .fi-panel-cms .fi-main-ctn {
        min-height: 0 !important;
        height: 100vh;
        max-height: 100vh;
        overflow: hidden !important;
        display: flex !important;
        flex-direction: column;
    }

    .fi-panel-cms .fi-topbar {
        position: relative !important;
        top: auto !important;
        flex-shrink: 0;
        z-index: 30 !important;
    }

    .fi-panel-cms .fi-main {
        flex: 1 1 auto;
        min-height: 0;
        overflow-x: hidden;
        overflow-y: auto !important;
    }

    .fi-panel-cms .corp-cms-settings-tabbar {
        top: 0 !important;
        z-index: 20;
    }
</style>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap" rel="stylesheet">
