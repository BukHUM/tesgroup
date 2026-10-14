/** x-data="copyValue" — copies x-ref="source" to the clipboard (used by <x-ui.copy-field>). */
export default () => ({
    label: 'คัดลอก',

    async copy() {
        try {
            await navigator.clipboard.writeText(this.$refs.source.value)
            this.label = 'คัดลอกแล้ว'
        } catch {
            this.$refs.source.select()
            this.label = 'กด Ctrl+C'
        }
        setTimeout(() => { this.label = 'คัดลอก' }, 1500)
    },
})
