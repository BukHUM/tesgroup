{{-- Optimized CSS for Suppliers --}}
<style>
/* Performance optimizations */
.supplier-form {
    contain: layout style;
}

.supplier-card {
    contain: layout style paint;
    will-change: transform;
}

.supplier-card:hover {
    transform: translateY(-1px);
    transition: transform 0.2s ease-in-out;
}

/* Optimized animations */
@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.supplier-animate {
    animation: fadeInUp 0.2s ease-out;
}

/* Reduced motion for accessibility */
@media (prefers-reduced-motion: reduce) {
    .supplier-card,
    .supplier-animate {
        animation: none;
        transition: none;
    }
}

/* Performance-optimized loading states */
.supplier-loading {
    position: relative;
    overflow: hidden;
}

.supplier-loading::after {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.4), transparent);
    animation: loading 1.5s infinite;
}

@keyframes loading {
    0% { left: -100%; }
    100% { left: 100%; }
}

/* Optimized form validation */
.supplier-error {
    animation: shake 0.3s ease-in-out;
}

@keyframes shake {
    0%, 100% { transform: translateX(0); }
    25% { transform: translateX(-3px); }
    75% { transform: translateX(3px); }
}
</style>
