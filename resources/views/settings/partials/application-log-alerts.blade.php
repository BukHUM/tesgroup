@php
    $levelStyles = [
        'emergency' => 'bg-red-200 text-red-950',
        'alert' => 'bg-red-100 text-red-900',
        'critical' => 'bg-red-100 text-red-900',
        'error' => 'bg-orange-100 text-orange-900',
        'warning' => 'bg-amber-100 text-amber-900',
    ];
    $levelLabels = [
        'emergency' => 'Emergency',
        'alert' => 'Alert',
        'critical' => 'Critical',
        'error' => 'Error',
        'warning' => 'Warning',
    ];
@endphp

<div class="bg-white rounded-lg shadow-sm border border-gray-200 mb-6">
    <div class="p-6 border-b border-gray-200 flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
        <div>
            <h3 class="text-lg font-semibold text-gray-900 flex items-center gap-2">
                <i class="fas fa-triangle-exclamation text-amber-600"></i>
                ปัญหาล่าสุดจาก Log แอป
            </h3>
            <p class="text-sm text-gray-600 mt-1">
                แสดง {{ count($recentLogAlerts) }} รายการล่าสุดระดับ
                <span class="font-medium">Warning / Error / Critical</span>
                จาก <code class="text-xs bg-gray-100 px-1 rounded">storage/logs/*.log</code>
            </p>
        </div>
        @if(!empty($recentLogAlerts))
            <button type="button"
                    class="js-app-log-file-tail shrink-0 text-sm text-primary-600 hover:text-primary-700 font-medium"
                    data-log-file="{{ $recentLogAlerts[0]['file'] ?? 'laravel.log' }}"
                    data-log-tail-kb="2048">
                เปิดไฟล์ log เต็ม <i class="fas fa-arrow-right text-xs ml-0.5"></i>
            </button>
        @endif
    </div>

    <div class="p-6">
        @if(empty($recentLogAlerts))
            <div class="flex items-center gap-3 text-sm text-gray-600 rounded-lg bg-green-50 border border-green-100 px-4 py-3">
                <i class="fas fa-circle-check text-green-600"></i>
                <span>ไม่พบ Warning / Error / Critical ในส่วนท้ายของไฟล์ log ที่อ่านได้ — ระบบดูปกติในช่วงล่าสุด</span>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs font-medium text-gray-500 uppercase tracking-wide border-b border-gray-200">
                            <th class="pb-2 pr-4 whitespace-nowrap">เวลา</th>
                            <th class="pb-2 pr-4 whitespace-nowrap">ระดับ</th>
                            <th class="pb-2 pr-4 whitespace-nowrap">ไฟล์</th>
                            <th class="pb-2">ข้อความ</th>
                            <th class="pb-2 pl-2 whitespace-nowrap"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($recentLogAlerts as $alert)
                            @php
                                $level = $alert['level'] ?? 'warning';
                                $badgeClass = $levelStyles[$level] ?? 'bg-gray-100 text-gray-800';
                                $badgeLabel = $levelLabels[$level] ?? strtoupper($level);
                            @endphp
                            <tr class="align-top hover:bg-gray-50/80">
                                <td class="py-3 pr-4 whitespace-nowrap text-gray-700 font-mono text-xs">
                                    {{ $alert['at'] }}
                                </td>
                                <td class="py-3 pr-4 whitespace-nowrap">
                                    <span class="inline-flex px-2 py-0.5 rounded text-xs font-semibold {{ $badgeClass }}">
                                        {{ $badgeLabel }}
                                    </span>
                                </td>
                                <td class="py-3 pr-4 whitespace-nowrap text-gray-600 font-mono text-xs">
                                    {{ $alert['file'] }}
                                </td>
                                <td class="py-3 text-gray-900 break-words">
                                    {{ $alert['summary'] }}
                                </td>
                                <td class="py-3 pl-2 whitespace-nowrap">
                                    <button type="button"
                                            class="js-app-log-entry-view text-primary-600 hover:text-primary-700 text-xs font-medium inline-flex items-center gap-1"
                                            data-log-file="{{ $alert['file'] }}"
                                            data-log-at="{{ $alert['at'] }}"
                                            data-log-level="{{ $level }}"
                                            data-log-summary="{{ $alert['summary'] }}">
                                        <i class="fas fa-magnifying-glass"></i>
                                        ดู log
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

{{-- Modal: รายละเอียด log รายการเดียว --}}
<div id="appLogEntryModal" class="fixed inset-0 z-50 hidden" aria-hidden="true" role="dialog" aria-labelledby="appLogEntryModalTitle">
    <div class="absolute inset-0 bg-gray-900/50" data-close-app-log-modal></div>
    <div class="absolute inset-x-4 top-12 bottom-12 md:inset-x-auto md:left-1/2 md:-translate-x-1/2 md:w-full md:max-w-4xl min-w-0 flex flex-col bg-white rounded-xl shadow-xl overflow-hidden">
        <div class="flex items-start justify-between gap-3 px-5 py-4 border-b border-gray-200 flex-shrink-0">
            <div class="min-w-0">
                <h4 id="appLogEntryModalTitle" class="font-semibold text-gray-900 text-sm">รายละเอียด Log</h4>
                <p id="appLogEntryModalMeta" class="text-xs text-gray-500 mt-1 font-mono truncate"></p>
            </div>
            <button type="button" data-close-app-log-modal class="p-2 rounded-lg text-gray-500 hover:bg-gray-100 shrink-0" aria-label="ปิด">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div id="appLogEntryModalLoading" class="hidden flex-1 flex items-center justify-center p-8 text-sm text-gray-500">
            <i class="fas fa-spinner fa-spin mr-2"></i> กำลังโหลด…
        </div>
        <div id="appLogEntryModalError" class="hidden p-4 m-4 rounded-lg bg-red-50 text-red-800 text-sm border border-red-100"></div>
        <div id="appLogEntryModalToolbar" class="hidden flex-shrink-0 px-4 py-2 border-b border-gray-100 bg-white flex flex-wrap items-center justify-between gap-2">
            <p id="appLogViewHint" class="text-xs text-gray-500">แถวเต็มความกว้าง · แบ่งตามวัน · ไฮไลต์ระดับ log</p>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" id="appLogCopyBtn"
                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-gray-300 bg-white px-3 py-1 text-xs font-medium text-gray-700 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-50"
                        disabled>
                    <i class="fas fa-copy" aria-hidden="true"></i>
                    <span id="appLogCopyBtnLabel">คัดลอก</span>
                </button>
                <div class="flex rounded-lg border border-gray-200 p-0.5 text-xs" role="group" aria-label="รูปแบบการแสดง">
                    <button type="button" id="appLogViewFormatted" class="app-log-view-mode px-3 py-1 rounded-md bg-primary-600 text-white font-medium">จัดรูปแบบ</button>
                    <button type="button" id="appLogViewRaw" class="app-log-view-mode px-3 py-1 rounded-md text-gray-600 hover:bg-gray-50">ข้อความเดิม</button>
                </div>
            </div>
        </div>
        <div id="appLogEntryModalContent" class="hidden flex-1 min-h-0 min-w-0 overflow-y-auto overflow-x-hidden bg-gray-50 font-mono text-xs leading-relaxed"></div>
        <pre id="appLogEntryModalContentRaw" class="hidden flex-1 min-h-0 min-w-0 overflow-y-auto overflow-x-hidden p-4 text-xs text-gray-800 bg-gray-50 font-mono leading-relaxed whitespace-pre-wrap break-all [overflow-wrap:anywhere]"></pre>
        <div class="px-5 py-3 border-t border-gray-200 bg-gray-50 flex justify-end gap-2 flex-shrink-0">
            <button type="button" id="appLogCopyBtnFooter"
                    class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-50"
                    disabled>
                <i class="fas fa-copy" aria-hidden="true"></i>
                <span>คัดลอก</span>
            </button>
            <button type="button" data-close-app-log-modal class="cursor-pointer rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                ปิด
            </button>
        </div>
    </div>
</div>

@push('styles')
<style>
    #appLogEntryModalContent:not(.hidden) {
        display: block;
        width: 100%;
    }
    .app-log-day {
        display: block;
        width: 100%;
    }
    .app-log-day-header {
        position: sticky;
        top: 0;
        z-index: 2;
        display: block;
        width: 100%;
        padding: 0.5rem 1rem;
        font-family: ui-sans-serif, system-ui, sans-serif;
        font-size: 0.75rem;
        font-weight: 600;
        color: #1e40af;
        background: #dbeafe;
        border-bottom: 2px solid #93c5fd;
        box-shadow: 0 1px 0 #fff;
    }
    .app-log-day + .app-log-day .app-log-day-header {
        border-top: 3px solid #9ca3af;
    }
    .app-log-row {
        display: block;
        width: 100%;
        padding: 0.35rem 1rem;
        border-bottom: 1px solid #e5e7eb;
        background: #fff;
        white-space: pre-wrap;
        word-break: break-word;
        overflow-wrap: anywhere;
        color: #1f2937;
    }
    .app-log-row:nth-child(even) { background: #fafafa; }
    .app-log-row--emergency, .app-log-row--alert, .app-log-row--critical { background: #fef2f2; }
    .app-log-row--error { background: #fff7ed; }
    .app-log-row--warning { background: #fffbeb; }
    .app-log-row--info { background: #eff6ff; }
    .app-log-row--debug { background: #f9fafb; }
    .app-log-row-level {
        display: inline;
        font-weight: 700;
        text-transform: uppercase;
    }
    .app-log-row-level--emergency, .app-log-row-level--alert, .app-log-row-level--critical { color: #b91c1c; }
    .app-log-row-level--error { color: #c2410c; }
    .app-log-row-level--warning { color: #b45309; }
    .app-log-row-level--notice { color: #a16207; }
    .app-log-row-level--info { color: #1d4ed8; }
    .app-log-row-level--debug { color: #4b5563; }
    .app-log-row-detail {
        display: block;
        margin-top: 0.25rem;
        padding-left: 0.5rem;
        color: #374151;
        white-space: pre-wrap;
        word-break: break-word;
        overflow-wrap: anywhere;
    }
    .app-log-unparsed {
        display: block;
        width: 100%;
        padding: 0.5rem 1rem;
        color: #6b7280;
        background: #f3f4f6;
        border-bottom: 1px solid #e5e7eb;
        white-space: pre-wrap;
        word-break: break-word;
        overflow-wrap: anywhere;
    }
</style>
@endpush

@push('scripts')
<script>
(function () {
    const modal = document.getElementById('appLogEntryModal');
    if (!modal) return;

    const titleEl = document.getElementById('appLogEntryModalTitle');
    const metaEl = document.getElementById('appLogEntryModalMeta');
    const loadingEl = document.getElementById('appLogEntryModalLoading');
    const errorEl = document.getElementById('appLogEntryModalError');
    const toolbarEl = document.getElementById('appLogEntryModalToolbar');
    const contentEl = document.getElementById('appLogEntryModalContent');
    const contentRawEl = document.getElementById('appLogEntryModalContentRaw');
    const viewFormattedBtn = document.getElementById('appLogViewFormatted');
    const viewRawBtn = document.getElementById('appLogViewRaw');
    const viewHintEl = document.getElementById('appLogViewHint');
    const copyBtn = document.getElementById('appLogCopyBtn');
    const copyBtnFooter = document.getElementById('appLogCopyBtnFooter');
    const copyBtnLabel = document.getElementById('appLogCopyBtnLabel');
    const entryUrl = @json(route('settings.audit-log.log-entry'));
    const tailUrl = @json(route('settings.audit-log.log-tail'));

    let lastRawContent = '';
    let viewMode = 'formatted';
    let copyFeedbackTimer = null;

    function updateCopyButtonsState() {
        const hasContent = Boolean(lastRawContent && lastRawContent.trim());
        [copyBtn, copyBtnFooter].forEach(function (btn) {
            if (btn) {
                btn.disabled = !hasContent;
            }
        });
    }

    function setCopyFeedback(success) {
        if (copyFeedbackTimer) {
            clearTimeout(copyFeedbackTimer);
            copyFeedbackTimer = null;
        }
        if (copyBtnLabel) {
            copyBtnLabel.textContent = success ? 'คัดลอกแล้ว' : 'คัดลอกไม่สำเร็จ';
        }
        copyFeedbackTimer = setTimeout(function () {
            if (copyBtnLabel) {
                copyBtnLabel.textContent = 'คัดลอก';
            }
            copyFeedbackTimer = null;
        }, 2000);
    }

    async function copyLogToClipboard() {
        const text = lastRawContent || '';
        if (!text.trim()) {
            return;
        }

        try {
            if (navigator.clipboard && window.isSecureContext) {
                await navigator.clipboard.writeText(text);
            } else {
                const ta = document.createElement('textarea');
                ta.value = text;
                ta.setAttribute('readonly', '');
                ta.style.position = 'fixed';
                ta.style.left = '-9999px';
                document.body.appendChild(ta);
                ta.select();
                const ok = document.execCommand('copy');
                document.body.removeChild(ta);
                if (!ok) {
                    throw new Error('execCommand failed');
                }
            }
            setCopyFeedback(true);
        } catch (e) {
            setCopyFeedback(false);
        }
    }

    const thDayFormatter = typeof Intl !== 'undefined'
        ? new Intl.DateTimeFormat('th-TH', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })
        : null;

    const LOG_LINE_RE = /^\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\]\s+(\S+)\.(\w+):\s*(.*)$/s;

    function setVisible(el, show) {
        if (!el) return;
        el.classList.toggle('hidden', !show);
        if (el === contentRawEl || el === loadingEl) {
            el.classList.toggle('flex', show);
        }
    }

    function setViewMode(mode) {
        viewMode = mode === 'raw' ? 'raw' : 'formatted';
        const isFormatted = viewMode === 'formatted';
        setVisible(contentEl, isFormatted);
        setVisible(contentRawEl, !isFormatted);
        if (viewHintEl) {
            viewHintEl.classList.toggle('hidden', !isFormatted);
        }
        if (viewFormattedBtn) {
            viewFormattedBtn.classList.toggle('bg-primary-600', isFormatted);
            viewFormattedBtn.classList.toggle('text-white', isFormatted);
            viewFormattedBtn.classList.toggle('font-medium', isFormatted);
            viewFormattedBtn.classList.toggle('text-gray-600', !isFormatted);
            viewFormattedBtn.classList.toggle('hover:bg-gray-50', !isFormatted);
        }
        if (viewRawBtn) {
            viewRawBtn.classList.toggle('bg-primary-600', !isFormatted);
            viewRawBtn.classList.toggle('text-white', !isFormatted);
            viewRawBtn.classList.toggle('font-medium', !isFormatted);
            viewRawBtn.classList.toggle('text-gray-600', isFormatted);
            viewRawBtn.classList.toggle('hover:bg-gray-50', isFormatted);
        }
    }

    function parseLogChunks(raw) {
        const text = (raw || '').replace(/^\uFEFF/, '').trim();
        if (!text) {
            return [];
        }
        return text.split(/\r?\n(?=\[\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\])/).map(function (c) { return c.trim(); }).filter(Boolean);
    }

    function tryParseJson(str) {
        if (!str || str[0] !== '{') {
            return null;
        }
        try {
            return JSON.parse(str);
        } catch (e) {
            const m = str.match(/\{[\s\S]*\}/);
            if (!m) {
                return null;
            }
            try {
                return JSON.parse(m[0]);
            } catch (e2) {
                return null;
            }
        }
    }

    function splitBody(body) {
        const lines = body.split(/\r?\n/);
        const first = lines[0] || '';
        let tail = lines.slice(1).join('\n').trim();
        const brace = first.indexOf('{');
        let message = first;
        let json = null;
        let jsonRaw = null;
        if (brace !== -1) {
            message = first.slice(0, brace).trim();
            const jsonPart = first.slice(brace).trim() + (tail ? '\n' + tail : '');
            json = tryParseJson(jsonPart);
            jsonRaw = json ? null : jsonPart;
            tail = '';
        } else if (tail) {
            json = tryParseJson(tail);
            if (json) {
                jsonRaw = null;
                tail = '';
            } else if (tail.indexOf('{') !== -1) {
                jsonRaw = tail;
                tail = '';
            }
        }
        const continuation = !json && !jsonRaw && tail ? tail : '';
        return { message: message, json: json, jsonRaw: jsonRaw, continuation: continuation };
    }

    function formatDayLabel(dateStr) {
        if (!dateStr) {
            return 'ไม่ระบุวันที่';
        }
        if (thDayFormatter) {
            const d = new Date(dateStr + 'T12:00:00');
            if (!isNaN(d.getTime())) {
                return thDayFormatter.format(d) + ' (' + dateStr + ')';
            }
        }
        return dateStr;
    }

    function renderFormattedLog(container, raw) {
        if (!container) {
            return;
        }
        container.replaceChildren();
        const chunks = parseLogChunks(raw);
        if (!chunks.length) {
            const empty = document.createElement('p');
            empty.className = 'p-6 text-sm text-gray-500 text-center';
            empty.textContent = 'ไม่มีข้อมูล log';
            container.appendChild(empty);
            return;
        }

        const byDay = new Map();
        const unparsed = [];

        chunks.forEach(function (chunk) {
            const m = chunk.match(LOG_LINE_RE);
            if (!m) {
                unparsed.push(chunk);
                return;
            }
            const at = m[1];
            const day = at.slice(0, 10);
            const time = at.slice(11);
            const channel = m[2];
            const level = m[3].toLowerCase();
            const parts = splitBody(m[4]);
            const entry = {
                at: at,
                time: time,
                channel: channel,
                level: level,
                message: parts.message,
                json: parts.json,
                jsonRaw: parts.jsonRaw,
                continuation: parts.continuation,
                raw: chunk,
            };
            if (!byDay.has(day)) {
                byDay.set(day, []);
            }
            byDay.get(day).push(entry);
        });

        const days = Array.from(byDay.keys()).sort();
        days.forEach(function (day) {
            const section = document.createElement('section');
            section.className = 'app-log-day';

            const header = document.createElement('div');
            header.className = 'app-log-day-header';
            header.textContent = formatDayLabel(day);
            section.appendChild(header);

            byDay.get(day).forEach(function (entry) {
                const row = document.createElement('div');
                row.className = 'app-log-row app-log-row--' + entry.level;

                const line = document.createElement('div');
                const levelSpan = document.createElement('span');
                levelSpan.className = 'app-log-row-level app-log-row-level--' + entry.level;
                levelSpan.textContent = entry.level.toUpperCase();
                line.appendChild(document.createTextNode('[' + entry.at + '] ' + entry.channel + '.'));
                line.appendChild(levelSpan);
                line.appendChild(document.createTextNode(': ' + (entry.message || '')));
                row.appendChild(line);

                if (entry.json) {
                    const detail = document.createElement('span');
                    detail.className = 'app-log-row-detail';
                    detail.textContent = JSON.stringify(entry.json, null, 2);
                    row.appendChild(detail);
                } else if (entry.jsonRaw) {
                    const detail = document.createElement('span');
                    detail.className = 'app-log-row-detail';
                    detail.textContent = entry.jsonRaw;
                    row.appendChild(detail);
                }

                if (entry.continuation) {
                    const detail = document.createElement('span');
                    detail.className = 'app-log-row-detail';
                    detail.textContent = entry.continuation;
                    row.appendChild(detail);
                }

                section.appendChild(row);
            });

            container.appendChild(section);
        });

        unparsed.forEach(function (chunk) {
            const pre = document.createElement('pre');
            pre.className = 'app-log-unparsed';
            pre.textContent = chunk;
            container.appendChild(pre);
        });
    }

    function showLogContent(raw) {
        lastRawContent = raw || '';
        if (contentRawEl) {
            contentRawEl.textContent = lastRawContent;
        }
        renderFormattedLog(contentEl, lastRawContent);
        setViewMode(viewMode);
        setVisible(toolbarEl, true);
        setVisible(contentEl, viewMode === 'formatted');
        setVisible(contentRawEl, viewMode === 'raw');
        updateCopyButtonsState();
    }

    function closeModal() {
        modal.classList.add('hidden');
        modal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('overflow-hidden');
        setVisible(toolbarEl, false);
        setVisible(contentEl, false);
        setVisible(contentRawEl, false);
        lastRawContent = '';
        updateCopyButtonsState();
    }

    function openModal() {
        modal.classList.remove('hidden');
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('overflow-hidden');
    }

    async function openLogFileTail(file, tailKb) {
        if (!file) {
            alert('กรุณาเลือกไฟล์ log');
            return;
        }

        openModal();
        if (titleEl) {
            titleEl.textContent = 'ไฟล์ Log';
        }
        if (metaEl) {
            metaEl.textContent = file + ' · ท้ายไฟล์ ' + tailKb + ' KB';
        }
        setVisible(loadingEl, true);
        setVisible(errorEl, false);
        setVisible(toolbarEl, false);
        setVisible(contentEl, false);
        setVisible(contentRawEl, false);

        const params = new URLSearchParams({ log_file: file, log_tail_kb: String(tailKb || 512) });

        try {
            const res = await fetch(tailUrl + '?' + params.toString(), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            const data = await res.json();
            setVisible(loadingEl, false);

            if (!res.ok || !data.success) {
                if (errorEl) {
                    errorEl.textContent = data.message || 'โหลดไม่สำเร็จ';
                    setVisible(errorEl, true);
                }
                return;
            }

            if (metaEl && data.truncated) {
                metaEl.textContent = file + ' · ท้ายไฟล์ ' + tailKb + ' KB (ตัดเฉพาะส่วนท้าย)';
            }
            showLogContent(data.content || '');
        } catch (e) {
            setVisible(loadingEl, false);
            if (errorEl) {
                errorEl.textContent = 'เกิดข้อผิดพลาดในการเชื่อมต่อ';
                setVisible(errorEl, true);
            }
        }
    }

    async function openLogEntry(btn) {
        const file = btn.getAttribute('data-log-file') || '';
        const at = btn.getAttribute('data-log-at') || '';
        const level = btn.getAttribute('data-log-level') || '';
        const summary = btn.getAttribute('data-log-summary') || '';

        openModal();
        if (titleEl) {
            titleEl.textContent = 'รายละเอียด Log';
        }
        if (metaEl) {
            metaEl.textContent = '[' + at + '] ' + level.toUpperCase() + ' · ' + file;
        }
        setVisible(loadingEl, true);
        setVisible(errorEl, false);
        setVisible(toolbarEl, false);
        setVisible(contentEl, false);
        setVisible(contentRawEl, false);

        const params = new URLSearchParams({ log_file: file, at: at, level: level, summary: summary });

        try {
            const res = await fetch(entryUrl + '?' + params.toString(), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            const data = await res.json();
            setVisible(loadingEl, false);

            if (!res.ok || !data.success) {
                if (errorEl) {
                    errorEl.textContent = data.message || 'โหลดไม่สำเร็จ';
                    setVisible(errorEl, true);
                }
                return;
            }

            showLogContent(data.entry.content || data.entry.summary || '');
        } catch (e) {
            setVisible(loadingEl, false);
            if (errorEl) {
                errorEl.textContent = 'เกิดข้อผิดพลาดในการเชื่อมต่อ';
                setVisible(errorEl, true);
            }
        }
    }

    document.querySelectorAll('.js-app-log-entry-view').forEach(function (btn) {
        btn.addEventListener('click', function () {
            openLogEntry(btn);
        });
    });

    document.querySelectorAll('.js-app-log-file-tail').forEach(function (btn) {
        btn.addEventListener('click', function () {
            openLogFileTail(btn.getAttribute('data-log-file') || '', btn.getAttribute('data-log-tail-kb') || '2048');
        });
    });

    const appLogFileForm = document.getElementById('appLogFileViewForm');
    if (appLogFileForm) {
        appLogFileForm.addEventListener('submit', function (e) {
            e.preventDefault();
            const fileEl = appLogFileForm.querySelector('[name="log_file"]');
            const tailEl = appLogFileForm.querySelector('[name="log_tail_kb"]');
            openLogFileTail(fileEl ? fileEl.value : '', tailEl ? tailEl.value : '512');
        });
    }

    const appLogFileReset = document.getElementById('appLogFileViewReset');
    if (appLogFileReset && appLogFileForm) {
        appLogFileReset.addEventListener('click', function () {
            const fileEl = appLogFileForm.querySelector('[name="log_file"]');
            const tailEl = appLogFileForm.querySelector('[name="log_tail_kb"]');
            if (fileEl) {
                fileEl.value = '';
            }
            if (tailEl) {
                tailEl.value = '512';
            }
        });
    }

    if (viewFormattedBtn) {
        viewFormattedBtn.addEventListener('click', function () {
            setViewMode('formatted');
        });
    }
    if (viewRawBtn) {
        viewRawBtn.addEventListener('click', function () {
            if (contentRawEl && lastRawContent !== '') {
                contentRawEl.textContent = lastRawContent;
            }
            setViewMode('raw');
        });
    }

    [copyBtn, copyBtnFooter].forEach(function (btn) {
        if (!btn) {
            return;
        }
        btn.addEventListener('click', function () {
            copyLogToClipboard();
        });
    });

    window.AppLogModal = { openLogFileTail: openLogFileTail, close: closeModal };

    modal.querySelectorAll('[data-close-app-log-modal]').forEach(function (el) {
        el.addEventListener('click', closeModal);
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
            closeModal();
        }
    });
})();
</script>
@endpush
