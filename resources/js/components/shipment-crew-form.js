/**
 * x-data="shipmentCrewForm({ destRoutes, destRegions, drivers, heads, trailers })" — ฟอร์มทีมขนส่งของรายการส่งต่อ
 * ใช้ร่วมหน้า "เพิ่มรายการส่งต่อ" และโหมดแก้ไขในหน้ารายละเอียด
 *  - เลือกโรงกำจัดปลายทางก่อน แล้วคนขับ/หัวรถ/พ่วงถูกกรองตามสายงานในภูมิภาคของปลายทาง
 *  - ช่องค้นหาพิมพ์ได้ หรือคลิกเลือกจากรายการ (ค่าที่ยังเลือกอยู่แต่ไม่ตรงสายงานจะถูกล้างเมื่อเปลี่ยนปลายทาง)
 * markup: [data-crew-select="driver|head|trailer"] ที่มี input[type=text], input[type=hidden], .crew-dropdown, .crew-suggestions, .crew-clear
 *
 *   import shipmentCrewForm from './components/shipment-crew-form'
 *   Alpine.data('shipmentCrewForm', shipmentCrewForm)
 */
export default ({ destRoutes = {}, destRegions = {}, drivers = [], heads = [], trailers = [] } = {}) => ({
    destId: '',
    regionLabel: '—',
    searches: [],

    init() {
        this.destId = this.$refs.destination?.value ?? ''
        this.searches = [
            this.setupSearch('driver', drivers),
            this.setupSearch('head', heads),
            this.setupSearch('trailer', trailers),
        ].filter(Boolean)
        this.applyFilter()
    },

    /** เรียกเมื่อเปลี่ยนปลายทาง */
    destinationChanged() {
        this.destId = this.$refs.destination.value
        this.applyFilter()
    },

    applyFilter() {
        // undefined = ยังไม่เลือกปลายทาง (ปิดช่อง), null = ปลายทางรับทุกภูมิภาค
        const allowed = this.destId ? (destRoutes[this.destId] ?? null) : undefined
        this.regionLabel = this.destId ? (destRegions[this.destId] || 'ทุกภูมิภาค') : '—'
        this.searches.forEach((search) => search.setAllowed(allowed))
    },

    setupSearch(key, items) {
        const wrap = this.$root.querySelector(`[data-crew-select="${key}"]`)
        if (!wrap) return null
        const input = wrap.querySelector('input[type="text"]')
        const hidden = wrap.querySelector('input[type="hidden"]')
        const dropdown = wrap.querySelector('.crew-dropdown')
        const list = wrap.querySelector('.crew-suggestions')
        const clearBtn = wrap.querySelector('.crew-clear')
        let allowed
        let selectedLabel = ''

        const matchesRoute = (item) => {
            if (allowed === null) return true
            if (allowed === undefined) return false
            return (item.route_ids || []).some((id) => allowed.includes(Number(id)))
        }

        const close = () => dropdown.classList.add('hidden')

        const render = () => {
            const query = input.value.trim() === selectedLabel ? '' : input.value.trim().toLowerCase()
            const visible = items.filter((item) => matchesRoute(item) && (query === '' || item.label.toLowerCase().includes(query)))
            list.replaceChildren()
            if (visible.length === 0) {
                const empty = document.createElement('p')
                empty.className = 'px-3 py-2 text-sm text-gray-500'
                empty.textContent = 'ไม่พบรายการที่ตรงกัน'
                list.appendChild(empty)
                return
            }
            let lastGroup
            visible.forEach((item) => {
                if (item.group && item.group !== lastGroup) {
                    lastGroup = item.group
                    const header = document.createElement('p')
                    header.className = 'sticky top-9 bg-white px-3 pb-1 pt-2 text-[11px] font-semibold uppercase tracking-wide text-gray-400'
                    header.textContent = item.group
                    list.appendChild(header)
                }
                const btn = document.createElement('button')
                btn.type = 'button'
                btn.className = 'block w-full px-3 py-2 text-left text-sm text-gray-800 transition-colors hover:bg-primary-50'
                    + (String(item.id) === hidden.value ? ' bg-primary-50 font-medium' : '')
                btn.textContent = item.label
                btn.addEventListener('click', () => {
                    hidden.value = item.id
                    selectedLabel = item.label
                    input.value = item.label
                    close()
                })
                list.appendChild(btn)
            })
        }

        const open = () => {
            if (input.disabled) return
            render()
            dropdown.classList.remove('hidden')
        }

        const setAllowed = (routeIds) => {
            allowed = routeIds
            input.disabled = routeIds === undefined
            if (hidden.value) {
                const current = items.find((item) => String(item.id) === hidden.value)
                if (!current || !matchesRoute(current)) {
                    hidden.value = ''
                    selectedLabel = ''
                    input.value = ''
                }
            }
            if (!dropdown.classList.contains('hidden')) render()
        }

        // ค่าเดิม (แก้ไข / validation ไม่ผ่าน)
        if (hidden.value) {
            const current = items.find((item) => String(item.id) === hidden.value)
            if (current) {
                selectedLabel = current.label
                input.value = current.label
            }
        }

        input.addEventListener('focus', open)
        input.addEventListener('click', open)
        input.addEventListener('input', () => {
            if (input.value.trim() !== selectedLabel) {
                hidden.value = ''
                selectedLabel = ''
            }
            open()
        })
        input.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') close()
        })
        clearBtn.addEventListener('click', () => {
            hidden.value = ''
            selectedLabel = ''
            input.value = ''
            render()
            input.focus()
        })
        document.addEventListener('click', (event) => {
            if (!wrap.contains(event.target)) close()
        })

        return { setAllowed }
    },
})
