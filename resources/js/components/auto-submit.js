/**
 * x-data="autoSubmit" on a <form>; call `submit` from an event (e.g. x-on:change="submit").
 * CSP-safe (works with @alpinejs/csp). Register in resources/js/app.js:
 *
 *   import Alpine from '@alpinejs/csp' // or 'alpinejs'
 *   import autoSubmit from './components/auto-submit'
 *   Alpine.data('autoSubmit', autoSubmit)
 *   Alpine.start()
 */
export default () => ({
    submit() {
        this.$root.requestSubmit()
    },
})
