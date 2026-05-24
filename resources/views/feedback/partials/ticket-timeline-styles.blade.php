@push('styles')
<style>
/* เส้น timeline กลางจอ */
.feedback-timeline {
    position: relative;
    padding: 0.25rem 0;
}
.feedback-timeline::before {
    content: '';
    position: absolute;
    left: 50%;
    top: 0;
    bottom: 0;
    width: 2px;
    background: #e5e7eb;
    transform: translateX(-50%);
    pointer-events: none;
    z-index: 0;
}

#feedback-thread {
    min-width: 0;
    overflow-x: hidden;
}

.feedback-timeline-item {
    position: relative;
    padding-bottom: 1.75rem;
    z-index: 1;
    min-width: 0;
}
.feedback-timeline-item:last-child {
    padding-bottom: 0;
}

/* ซ่อนเส้นย่อย — ใช้เส้นกลางแทน */
.feedback-timeline-item .feedback-timeline-line {
    display: none;
}

.feedback-timeline-dot {
    position: absolute;
    left: 50%;
    top: 6px;
    transform: translateX(-50%);
    z-index: 2;
    flex-shrink: 0;
    width: 24px;
    height: 24px;
    border-radius: 9999px;
    border: 3px solid #fff;
    box-shadow: 0 0 0 1px #e5e7eb;
}

.feedback-timeline-card {
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 0.75rem;
    padding: 1rem 1.25rem;
    box-shadow: 0 1px 2px rgb(0 0 0 / 0.04);
    min-width: 0;
    max-width: 100%;
    overflow-wrap: anywhere;
    word-break: break-word;
}

/* ผู้แจ้ง — ชิดซ้าย */
.feedback-timeline-item--reporter {
    padding-right: calc(50% + 1.25rem);
    padding-left: 0;
}
.feedback-timeline-item--reporter .feedback-timeline-card {
    width: 100%;
    max-width: 100%;
}

/* ทีมงาน — ชิดขวา */
.feedback-timeline-item--staff {
    padding-left: calc(50% + 1.25rem);
    padding-right: 0;
}
.feedback-timeline-item--staff .feedback-timeline-card {
    width: 100%;
    max-width: 100%;
    margin-left: auto;
}

.feedback-timeline-dot--amber { background: #fbbf24; }
.feedback-timeline-dot--blue { background: #3b82f6; }
.feedback-timeline-dot--teal { background: #14b8a6; }
.feedback-timeline-dot--gray { background: #9ca3af; }
.feedback-timeline-dot--violet { background: #8b5cf6; }

.feedback-timeline-card--staff {
    border-color: #bfdbfe;
    background: linear-gradient(to bottom, #f8fafc, #fff);
}
.feedback-timeline-card--reporter {
    border-color: #e5e7eb;
}
.feedback-timeline-card--status {
    background: #fafafa;
}

/* เหตุการณ์ระบบ (เปลี่ยนสถานะ ฯลฯ) — การ์ดกึ่งกลาง จุดอยู่บนเส้นกลาง */
.feedback-timeline-item--system {
    display: flex;
    flex-direction: column;
    align-items: center;
    padding-left: 1rem;
    padding-right: 1rem;
}
.feedback-timeline-item--system .feedback-timeline-card {
    width: 100%;
    max-width: 36rem;
    margin-left: auto;
    margin-right: auto;
    margin-top: 0.25rem;
    text-align: left;
}

#feedback-dropzone.is-dragover {
    border-color: #3b82f6;
    background: #eff6ff;
}
.feedback-pending-thumb {
    position: relative;
    width: 88px;
    height: 88px;
    border-radius: 0.5rem;
    overflow: hidden;
    border: 1px solid #e5e7eb;
}
.feedback-pending-thumb img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.feedback-pending-thumb button {
    position: absolute;
    top: 2px;
    right: 2px;
    width: 22px;
    height: 22px;
    border-radius: 9999px;
    background: rgba(0,0,0,.6);
    color: #fff;
    font-size: 12px;
    line-height: 1;
}

@media (max-width: 640px) {
    .feedback-timeline::before {
        left: 12px;
        transform: none;
    }
    .feedback-timeline-dot {
        left: 12px;
        transform: none;
    }
    .feedback-timeline-item--reporter,
    .feedback-timeline-item--staff {
        padding-left: 2.75rem;
        padding-right: 0;
    }
    .feedback-timeline-item--staff .feedback-timeline-card {
        margin-left: 0;
    }
    .feedback-timeline-item--system {
        padding-left: 1rem;
        padding-right: 1rem;
        align-items: stretch;
    }
    .feedback-timeline-item--system .feedback-timeline-card {
        max-width: none;
    }
}
</style>
@endpush
