/**
 * x-data="transferForward({ drafts, payloads, autoForward, autoBatch, old, batchAction })" — หน้า "รายการส่งต่อ" แท็บรอขึ้นรถ
 *  - ติ๊กเลือกหลายแถว (เฉพาะศูนย์พักเดียวกัน) + แถบ "ส่งต่อที่เลือก"
 *  - modal เดียว: ทีละรายการ (แก้ศูนย์พักได้) หรือหลายรายการ (รถ/คนขับ/ปลายทางชุดเดียว ทุกรายการเข้าเที่ยวเดียวกัน)
 *  - พรีวิวว่าจะเปิดเที่ยวใหม่หรือรวมเข้าเที่ยวร่าง (กฎเดียวกับ TransferHubService::findMergeableDraft)
 *  - ตรวจฟอร์มก่อนส่ง กันกดซ้ำ
 *
 *   import transferForward from './components/transfer-forward'
 *   Alpine.data('transferForward', transferForward)
 */
export default ({ drafts = [], payloads = {}, autoForward = null, autoBatch = null, old = null, batchAction = '' } = {}) => ({
    open: false,
    batch: false,
    submitting: false,
    selected: [],
    items: [],
    tx: emptyTx(),
    hubId: '',
    editHub: false,
    trailerId: '',
    headId: '',
    weight: '',
    driverId: '',
    destinationId: '',
    photoName: '',
    errors: { car: '', weight: '' },
    lastFocus: null,

    init() {
        if (autoBatch) {
            this.openBatch(autoBatch.items, autoBatch.form)
        } else if (autoForward) {
            this.openForward(autoForward, old)
        }
    },

    // ---------- เลือกหลายแถว ----------
    payload(id) {
        return payloads[id] ?? payloads[String(id)] ?? null
    },

    isSelected(id) {
        return this.selected.includes(Number(id))
    },

    get selectedHub() {
        const first = this.payload(this.selected[0])
        return first ? String(first.hubId) : ''
    },

    /** แถวที่ศูนย์พักไม่ตรงกับที่เลือกไว้ ติ๊กไม่ได้ (เที่ยวหนึ่งส่งได้จากศูนย์พักเดียว) */
    isBlocked(id) {
        return this.selected.length > 0 && !this.isSelected(id) && String(this.payload(id)?.hubId) !== this.selectedHub
    },

    toggle(id) {
        id = Number(id)
        if (this.isBlocked(id)) return
        this.selected = this.isSelected(id) ? this.selected.filter((i) => i !== id) : [...this.selected, id]
    },

    get pageIds() {
        return Object.keys(payloads).map(Number)
    },

    get selectableIds() {
        const hub = this.selected.length ? this.selectedHub : String(this.payload(this.pageIds[0])?.hubId ?? '')
        return this.pageIds.filter((id) => String(this.payload(id)?.hubId) === hub).slice(0, 50)
    },

    get allSelected() {
        return this.selectableIds.length > 0 && this.selectableIds.every((id) => this.isSelected(id))
    },

    get someSelected() {
        return this.selected.length > 0 && !this.allSelected
    },

    toggleAll(checked) {
        this.selected = checked ? [...this.selectableIds] : []
    },

    clearSelection() {
        this.selected = []
    },

    get selectedKg() {
        return this.selected.reduce((sum, id) => sum + this.itemKg(this.payload(id)), 0)
    },

    selectedHubName() {
        const option = this.$root.querySelector(`#forward_hub_id option[value="${this.selectedHub}"]`)
        return option?.textContent.trim() || ''
    },

    openSelected() {
        if (this.selected.length === 0) return
        if (this.selected.length === 1) {
            this.openForward(this.payload(this.selected[0]))
            return
        }
        this.openBatch(this.selected.map((id) => this.payload(id)))
    },

    // ---------- เปิด modal ----------
    openForward(tx, restore = null) {
        this.lastFocus = document.activeElement
        this.batch = false
        this.items = []
        this.tx = { ...emptyTx(), ...tx }
        this.hubId = restore?.transfer_factory_id ?? tx.hubId ?? ''
        this.editHub = !this.hubId || (restore !== null && String(this.hubId) !== String(tx.hubId))
        this.trailerId = restore?.trailer_car_id ?? ''
        this.headId = restore?.head_car_id ?? ''
        this.weight = restore?.weight_kg ?? tx.weightKg ?? ''
        this.driverId = restore?.driver_id ?? ''
        this.destinationId = restore?.destination_factory_id ?? ''
        this.resetForm()
    },

    openBatch(items, restore = null) {
        this.lastFocus = document.activeElement
        this.batch = true
        this.tx = emptyTx()
        this.items = items.map((item) => ({
            ...emptyTx(),
            ...item,
            weight: item.weight ?? (item.hasPending ? '' : item.weightKg ?? ''),
            error: item.error ?? '',
            weightError: '',
        }))
        this.hubId = String(restore?.transfer_factory_id ?? this.items[0]?.hubId ?? '')
        this.editHub = false
        this.trailerId = restore?.trailer_car_id ? String(restore.trailer_car_id) : ''
        this.headId = restore?.head_car_id ? String(restore.head_car_id) : ''
        this.driverId = restore?.driver_id ? String(restore.driver_id) : ''
        this.destinationId = restore?.destination_factory_id ? String(restore.destination_factory_id) : ''
        this.weight = ''
        this.resetForm()
    },

    resetForm() {
        this.photoName = ''
        this.errors = { car: '', weight: '' }
        this.submitting = false
        if (this.$refs.photo) this.$refs.photo.value = ''
        this.open = true
        this.$nextTick(() => this.focusFirst())
    },

    close() {
        if (this.submitting) return
        this.open = false
        this.$nextTick(() => this.lastFocus?.focus?.())
    },

    focusFirst() {
        const target = !this.batch && this.tx.hasPending ? this.$refs.driver : this.$refs.trailer
        target?.focus()
    },

    /** Keep Tab inside the dialog while it is open. */
    trapFocus(event) {
        if (!this.open) return
        const nodes = [...this.$refs.dialog.querySelectorAll('button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])')]
            .filter((el) => !el.disabled && el.offsetParent !== null)
        if (!nodes.length) return
        const first = nodes[0]
        const last = nodes[nodes.length - 1]
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault()
            last.focus()
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault()
            first.focus()
        }
    },

    // ---------- แสดงผลใน modal ----------
    get formAction() {
        return this.batch ? batchAction : this.tx.action
    },

    get title() {
        return this.batch ? 'ส่งต่อ ' + this.items.length + ' รายการ' : 'ส่งต่อรายการ ' + this.tx.refNo
    },

    get remaining() {
        return parseFloat(this.tx.remainingKg) || 0
    },

    itemKg(item) {
        if (!item) return 0
        return item.hasPending ? parseFloat(item.pendingKg) || 0 : parseFloat(item.remainingKg) || 0
    },

    get totalKg() {
        return this.items.reduce((sum, item) => sum + (item.hasPending ? parseFloat(item.pendingKg) || 0 : parseFloat(item.weight) || 0), 0)
    },

    get allPending() {
        return this.items.length > 0 && this.items.every((item) => item.hasPending)
    },

    get carsOptional() {
        return this.batch ? this.allPending : this.tx.hasPending
    },

    /** Car that will receive the load: trailer first, else head (pending load keeps its car). */
    get carSummary() {
        if (this.batch) {
            if (this.trailerId) return this.carLabel(this.trailerId, 'พ่วง')
            if (this.headId) return this.carLabel(this.headId, 'หัวรถ')
            return this.allPending ? 'รถ ' + (this.items[0].pendingCarNo || this.items[0].pendingCarId) : ''
        }
        if (this.tx.hasPending) return 'รถ ' + (this.tx.pendingCarNo || this.tx.pendingCarId)
        if (this.trailerId) return this.carLabel(this.trailerId, 'พ่วง')
        if (this.headId) return this.carLabel(this.headId, 'หัวรถ')
        return ''
    },

    get trip() {
        const pendingCar = this.batch ? (this.allPending ? this.items[0].pendingCarId : '') : (this.tx.hasPending ? this.tx.pendingCarId : '')
        const trailer = this.trailerId || pendingCar
        const head = this.headId
        if (!trailer && !head) return { kind: 'none' }
        const draft = drafts.find((d) => String(d.hubId) === String(this.hubId) && (
            trailer ? String(d.trailerCarId) === String(trailer) : (String(d.headCarId) === String(head) && !d.trailerCarId)
        ))
        return draft ? { kind: 'merge', draft } : { kind: 'new' }
    },

    get submitLabel() {
        if (this.submitting) return 'กำลังบันทึก…'
        if (this.batch) return 'ส่งต่อ ' + this.items.length + ' รายการ'
        if (this.trip.kind === 'merge') return 'ส่งต่อ · รวมเข้า ' + this.trip.draft.label
        if (this.trip.kind === 'new') return 'ส่งต่อ · เปิดเที่ยวใหม่'
        return 'บันทึกส่งต่อ'
    },

    get footerSummary() {
        if (this.batch) {
            const head = this.items.length + ' รายการ · ' + formatKg(this.totalKg) + ' กก.'
            return this.carSummary ? head + ' → ' + this.carSummary : head + ' · ยังไม่ได้เลือกรถ'
        }
        if (!this.carSummary) return 'ยังไม่ได้เลือกรถ'
        const kg = this.tx.hasPending ? '' : (this.weight ? formatKg(this.weight) + ' กก. → ' : '')
        return kg + this.carSummary
    },

    carLabel(id, prefix) {
        const option = this.$root.querySelector(`#forward_trailer option[value="${id}"], #forward_head option[value="${id}"]`)
        return prefix + ' ' + (option?.textContent.trim() || id)
    },

    hubName() {
        const option = this.$refs.hub?.querySelector(`option[value="${this.hubId}"]`)
        return option?.textContent.trim() || '—'
    },

    useRemaining() {
        this.weight = this.tx.remainingKg
        this.errors.weight = ''
    },

    removeItem(id) {
        this.items = this.items.filter((item) => item.id !== id)
        this.selected = this.selected.filter((i) => i !== id)
        if (this.items.length === 0) this.open = false
    },

    pickPhoto(event) {
        this.photoName = event.target.files[0]?.name || ''
    },

    clearPhoto() {
        this.photoName = ''
        this.$refs.photo.value = ''
    },

    // ---------- ตรวจฟอร์มก่อนส่ง ----------
    validate() {
        this.errors = { car: '', weight: '' }
        if (!this.hubId) {
            this.editHub = true
        }
        if (this.batch) return this.validateBatch()
        if (this.tx.hasPending) return !!this.hubId

        if (!this.trailerId && !this.headId) {
            this.errors.car = 'กรุณาเลือกพ่วงหรือหัวรถอย่างน้อย 1 คัน'
        }
        const kg = parseFloat(this.weight)
        if (!kg || kg <= 0) {
            this.errors.weight = 'กรุณาใส่น้ำหนักมากกว่า 0'
        } else if (this.remaining > 0 && kg - this.remaining > 0.009) {
            this.errors.weight = 'เกินยอดคงเหลือ — ใส่ได้ไม่เกิน ' + formatKg(this.remaining) + ' กก.'
        }
        return !!this.hubId && !this.errors.car && !this.errors.weight
    },

    validateBatch() {
        let valid = !!this.hubId
        if (!this.carsOptional && !this.trailerId && !this.headId) {
            this.errors.car = 'กรุณาเลือกพ่วงหรือหัวรถอย่างน้อย 1 คัน'
            valid = false
        }
        this.items.forEach((item) => {
            item.weightError = ''
            if (item.hasPending) return
            const kg = parseFloat(item.weight)
            const remaining = parseFloat(item.remainingKg) || 0
            if (!kg || kg <= 0) {
                item.weightError = 'ใส่น้ำหนักมากกว่า 0'
            } else if (remaining > 0 && kg - remaining > 0.009) {
                item.weightError = 'เกินยอดคงเหลือ (ไม่เกิน ' + formatKg(remaining) + ' กก.)'
            }
            if (item.weightError) valid = false
        })
        return valid
    },

    submit(event) {
        if (this.submitting) {
            event.preventDefault()
            return
        }
        if (!this.validate()) {
            event.preventDefault()
            this.$nextTick(() => this.$refs.dialog.querySelector('[aria-invalid="true"]')?.focus())
            return
        }
        this.submitting = true
    },
})

function emptyTx() {
    return {
        id: 0, action: '', refNo: '', hospital: '', carNo: '', hubId: '', hubReceivedAt: '',
        remainingKg: '', weightKg: '', hasPending: false, pendingCarId: '', pendingCarNo: '', pendingKg: '', pendingText: '',
    }
}

function formatKg(value) {
    return (parseFloat(value) || 0).toLocaleString('th-TH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
}
