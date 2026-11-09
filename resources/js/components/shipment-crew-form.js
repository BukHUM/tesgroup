/**
 * x-data="shipmentCrewForm({ destRoutes, destRegions, drivers, heads, trailers })" — ฟอร์มทีมขนส่งของรายการส่งต่อ
 * ใช้ร่วมหน้า "เพิ่มรายการส่งต่อ" และโหมดแก้ไขในหน้ารายละเอียด
 *  - เลือกโรงกำจัดปลายทางก่อน แล้วคนขับ/หัวรถ/พ่วงถูกกรองตามสายงานในภูมิภาคของปลายทาง
 *  - ช่องค้นหาพิมพ์ได้ หรือคลิกเลือกจากรายการ (ค่าที่ยังเลือกอยู่แต่ไม่ตรงสายงานจะถูกล้างเมื่อเปลี่ยนปลายทาง)
 * markup: [data-crew-select="driver|head|trailer"] ที่มี input[type=text], input[type=hidden], .crew-dropdown, .crew-suggestions, .crew-clear
 *
 *   import shipmentCrewForm from './components/shipment-crew-form'
 *   Alpine.data('shipmentCrewForm', shipmentCrewForm)
 *
 * scheduleUrl + exceptId: โหลดคนขับ/รถที่ไม่ว่างในวันที่ส่งต่อ แล้วกันไม่ให้เลือก
 * initialDate: ใช้เมื่อหน้าแก้ไขล็อกวันที่ไว้ (ไม่มีช่อง shipment_date)
 */
export default ({ destRoutes = {}, destRegions = {}, drivers = [], heads = [], trailers = [], scheduleUrl = '', exceptId = null, initialDate = '' } = {}) => ({
    destId: '',
    regionLabel: '—',
    searches: [],
    busyDriverIds: [],
    busyCarIds: [],

    init() {
        this.destId = this.$refs.destination?.value ?? ''
        this.searches = [
            this.setupSearch('driver', drivers),
            this.setupSearch('head', heads),
            this.setupSearch('trailer', trailers),
        ].filter(Boolean)
        this.applyFilter()
        const dateInput = document.getElementById('shipment_date')
        dateInput?.addEventListener('change', () => this.refreshSchedule())
        this.refreshSchedule()
    },

    async refreshSchedule() {
        const date = document.getElementById('shipment_date')?.value || initialDate
        if (!scheduleUrl || !date) return
        const url = new URL(scheduleUrl, window.location.origin)
        url.searchParams.set('date', date)
        if (exceptId) url.searchParams.set('except', String(exceptId))
        try {
            const response = await fetch(url, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            if (!response.ok) return
            const data = await response.json()
            this.busyDriverIds = (data.driver_ids || []).map(String)
            this.busyCarIds = (data.car_ids || []).map(String)
            this.searches.forEach((search) => search.applyBusy())
        } catch (_) {
            // เซิร์ฟเวอร์ยังตรวจซ้ำตอนบันทึก ถ้ารายการไม่ว่างโหลดไม่ได้จึงไม่ล็อกฟอร์ม
        }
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
        const component = this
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

        const isBusy = (item) => {
            const ids = key === 'driver' ? component.busyDriverIds : component.busyCarIds
            return ids.includes(String(item.id))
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
                const busy = isBusy(item)
                const btn = document.createElement('button')
                btn.type = 'button'
                btn.disabled = busy
                btn.className = 'block w-full px-3 py-2 text-left text-sm transition-colors '
                    + (busy
                        ? 'cursor-not-allowed text-gray-400'
                        : 'text-gray-800 hover:bg-primary-50' + (String(item.id) === hidden.value ? ' bg-primary-50 font-medium' : ''))
                btn.textContent = busy ? `${item.label} — มีคิววันนี้แล้ว` : item.label
                if (!busy) {
                    btn.addEventListener('click', () => {
                        hidden.value = item.id
                        selectedLabel = item.label
                        input.value = item.label
                        close()
                    })
                }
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

        const applyBusy = () => {
            if (hidden.value && isBusy({ id: hidden.value })) {
                hidden.value = ''
                selectedLabel = ''
                input.value = ''
            }
            if (!dropdown.classList.contains('hidden')) render()
        }

        return { setAllowed, applyBusy }
    },
})
