<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>ประเมินบริการเก็บขน — TES</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: system-ui, -apple-system, 'Segoe UI', sans-serif;
            background: #f3f4f6;
            color: #111827;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }
        .card {
            width: 100%;
            max-width: 440px;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 24px rgba(0,0,0,.08);
            overflow: hidden;
        }
        .head {
            background: #1e40af;
            color: #fff;
            padding: 16px 20px;
            font-size: 16px;
            font-weight: 600;
        }
        .body { padding: 20px; }
        .muted { color: #6b7280; font-size: 14px; line-height: 1.5; }
        .rating-block { margin: 16px 0 8px; }
        .rating-labels {
            display: flex;
            justify-content: space-between;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 8px;
        }
        .rating-labels .bad { color: #b91c1c; }
        .rating-labels .good { color: #047857; }
        .stars {
            display: flex;
            gap: 6px;
            justify-content: space-between;
        }
        .star-btn {
            flex: 1;
            min-width: 0;
            height: 48px;
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            background: #fff;
            font-size: 17px;
            font-weight: 700;
            cursor: pointer;
            color: #6b7280;
            transition: all .15s;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 2px;
            padding: 4px 2px;
        }
        .star-btn .sub {
            font-size: 9px;
            font-weight: 500;
            line-height: 1.1;
            opacity: .85;
        }
        .star-btn[data-score="1"].active, .star-btn[data-score="1"]:hover { border-color: #ef4444; background: #fef2f2; color: #b91c1c; }
        .star-btn[data-score="2"].active, .star-btn[data-score="2"]:hover { border-color: #f97316; background: #fff7ed; color: #c2410c; }
        .star-btn[data-score="3"].active, .star-btn[data-score="3"]:hover { border-color: #eab308; background: #fefce8; color: #a16207; }
        .star-btn[data-score="4"].active, .star-btn[data-score="4"]:hover { border-color: #84cc16; background: #f7fee7; color: #4d7c0f; }
        .star-btn[data-score="5"].active, .star-btn[data-score="5"]:hover { border-color: #22c55e; background: #ecfdf5; color: #047857; }
        .star-btn.active { transform: scale(1.03); box-shadow: 0 2px 8px rgba(0,0,0,.08); }
        .scale-legend {
            text-align: center;
            font-size: 12px;
            color: #9ca3af;
            margin-top: 8px;
        }
        textarea {
            width: 100%;
            min-height: 88px;
            padding: 10px 12px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-family: inherit;
            font-size: 14px;
            resize: vertical;
        }
        .media-section {
            margin-top: 16px;
            padding-top: 16px;
            border-top: 1px solid #f3f4f6;
        }
        .media-drop {
            border: 2px dashed #d1d5db;
            border-radius: 10px;
            padding: 16px 12px;
            text-align: center;
            background: #fafafa;
            cursor: pointer;
        }
        .media-drop:hover { border-color: #93c5fd; background: #eff6ff; }
        .media-preview {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
            margin-top: 10px;
        }
        .media-item {
            position: relative;
            aspect-ratio: 1;
            border-radius: 8px;
            overflow: hidden;
            background: #f3f4f6;
            border: 1px solid #e5e7eb;
        }
        .media-item img, .media-item video {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .media-item .badge {
            position: absolute;
            left: 4px;
            top: 4px;
            font-size: 9px;
            padding: 2px 5px;
            border-radius: 4px;
            background: rgba(0,0,0,.55);
            color: #fff;
        }
        .media-item button.remove {
            position: absolute;
            right: 4px;
            top: 4px;
            width: 22px;
            height: 22px;
            border: none;
            border-radius: 50%;
            background: rgba(0,0,0,.6);
            color: #fff;
            font-size: 14px;
            line-height: 1;
            cursor: pointer;
        }
        .btn {
            width: 100%;
            margin-top: 16px;
            padding: 12px;
            border: none;
            border-radius: 8px;
            background: #2563eb;
            color: #fff;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
        }
        .btn:disabled { opacity: .5; cursor: not-allowed; }
        .msg { text-align: center; padding: 12px 0; }
        .err { color: #b91c1c; font-size: 13px; margin-top: 8px; text-align: center; }
        .ok { color: #047857; }
        .hidden-input { display: none; }
    </style>
</head>
<body>
    <div class="card">
        <div class="head">ประเมินความพึงพอใจ — TES</div>
        <div class="body">
            @if(($state ?? '') === 'not_found')
                <p class="msg muted">ไม่พบลิงก์ประเมิน หรือลิงก์ไม่ถูกต้อง</p>
            @elseif(($state ?? '') === 'expired')
                <p class="msg muted">ลิงก์ประเมินหมดอายุแล้ว</p>
            @elseif(($state ?? '') === 'submitted')
                <p class="msg ok" style="font-weight:600">ดำเนินการประเมินแล้ว</p>
                <p class="muted" style="text-align:center;margin:8px 0 0">ไม่สามารถส่งแบบประเมินซ้ำได้</p>
                @if(!empty($hospitalName))
                    <p class="muted" style="text-align:center;margin-top:12px">{{ $hospitalName }}</p>
                @endif
                @if(!empty($refNo))
                    <p class="muted" style="text-align:center;font-size:12px">รหัสงาน {{ $refNo }}</p>
                @endif
                @if(!empty($submittedScore))
                    <p class="muted" style="text-align:center;margin-top:12px">
                        คะแนนที่ให้: <strong>{{ $submittedScore }}</strong>/{{ (int) config('line.survey.score_max', 5) }}
                    </p>
                @endif
                @if(!empty($submittedAt))
                    <p class="muted" style="text-align:center;font-size:12px">
                        เมื่อ {{ $submittedAt->timezone(config('app.timezone'))->format('d/m/Y H:i') }} น.
                    </p>
                @endif
                @if(!empty($mediaCount))
                    <p class="muted" style="text-align:center;font-size:12px;margin-top:8px">
                        แนบหลักฐาน {{ $mediaCount }} ไฟล์
                    </p>
                @endif
            @elseif(($state ?? '') === 'form')
                <p class="muted" style="text-align:center;margin:0 0 4px">
                    {{ $hospitalName ?? 'โรงพยาบาล' }}
                    @if(!empty($refNo))<br><span style="font-size:12px">รหัสงาน {{ $refNo }}</span>@endif
                </p>

                <div class="rating-block">
                    <div class="rating-labels">
                        <span class="bad">ไม่พอใจ</span>
                        <span class="good">พอใจมาก</span>
                    </div>
                    <div class="stars" id="stars">
                        @for($i = $scoreMin; $i <= $scoreMax; $i++)
                            @php
                                $sub = match($i) {
                                    1 => 'แย่มาก',
                                    2 => 'แย่',
                                    3 => 'ปานกลาง',
                                    4 => 'ดี',
                                    5 => 'ดีมาก',
                                    default => '',
                                };
                            @endphp
                            <button type="button" class="star-btn" data-score="{{ $i }}">
                                {{ $i }}
                                @if($sub)<span class="sub">{{ $sub }}</span>@endif
                            </button>
                        @endfor
                    </div>
                    <p class="scale-legend">เลขน้อย = ไม่พอใจ · เลขมาก = พอใจมาก</p>
                </div>

                <label class="muted" for="comment">ข้อเสนอแนะ (ไม่บังคับ)</label>
                <textarea id="comment" maxlength="2000" placeholder="ความคิดเห็นเพิ่มเติม…" style="margin-top:6px"></textarea>

                <div class="media-section">
                    <p class="muted" style="margin:0 0 8px;font-weight:600;color:#374151">
                        แนบรูปหรือวิดีโอ (ไม่บังคับ)
                    </p>
                    <p class="muted" style="margin:0 0 10px;font-size:12px">
                        รวมไม่เกิน {{ $maxMedia ?? 6 }} ไฟล์ · รูปบีบอัตโนมัติไม่เกิน 1 MB · วิดีโอไม่เกิน 12 MB
                    </p>
                    <div class="media-drop" id="media-drop" role="button" tabindex="0">
                        <span style="font-size:22px">📷</span>
                        <p class="muted" style="margin:6px 0 0;font-size:13px">แตะเพื่อเลือกรูปหรือวิดีโอ</p>
                    </div>
                    <input type="file" id="media-input" class="hidden-input" accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/quicktime,video/webm,video/3gpp" multiple>
                    <p class="muted" id="media-count" style="text-align:center;margin-top:8px;font-size:12px">0 / {{ $maxMedia ?? 6 }} ไฟล์</p>
                    <div class="media-preview" id="media-preview"></div>
                </div>

                <button type="button" class="btn" id="submit-btn" disabled>ส่งแบบประเมิน</button>
                <p class="err" id="err" hidden></p>

                <x-csp-script>
                (function () {
                    const token = @json($token);
                    const submitUrl = @json(route('survey.submit', $token, false));
                    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
                    const maxItems = {{ (int) ($maxMedia ?? 6) }};
                    const maxImageBytes = 1024 * 1024;
                    const maxVideoBytes = 12 * 1024 * 1024;

                    let score = 0;
                    const stars = document.querySelectorAll('.star-btn');
                    const btn = document.getElementById('submit-btn');
                    const errEl = document.getElementById('err');
                    const mediaInput = document.getElementById('media-input');
                    const mediaDrop = document.getElementById('media-drop');
                    const mediaPreview = document.getElementById('media-preview');
                    const mediaCountEl = document.getElementById('media-count');

                    /** @type {{id: string, file: File, url: string, type: string}[]} */
                    let mediaItems = [];

                    stars.forEach(function (el) {
                        el.addEventListener('click', function () {
                            score = parseInt(el.dataset.score, 10);
                            stars.forEach(function (s) {
                                const sScore = parseInt(s.dataset.score, 10);
                                s.classList.toggle('active', sScore === score);
                            });
                            btn.disabled = false;
                        });
                    });

                    mediaDrop.addEventListener('click', function () {
                        if (mediaItems.length >= maxItems) return;
                        mediaInput.click();
                    });

                    mediaInput.addEventListener('change', async function () {
                        errEl.hidden = true;
                        const files = Array.from(mediaInput.files || []);
                        mediaInput.value = '';
                        for (const file of files) {
                            if (mediaItems.length >= maxItems) break;
                            try {
                                const processed = await prepareMediaFile(file);
                                mediaItems.push(processed);
                            } catch (e) {
                                errEl.textContent = e.message || 'ไม่สามารถเพิ่มไฟล์ได้';
                                errEl.hidden = false;
                            }
                        }
                        renderMediaPreview();
                    });

                    function renderMediaPreview() {
                        mediaPreview.innerHTML = '';
                        mediaCountEl.textContent = mediaItems.length + ' / ' + maxItems + ' ไฟล์';
                        mediaItems.forEach(function (item, index) {
                            const wrap = document.createElement('div');
                            wrap.className = 'media-item';
                            const badge = document.createElement('span');
                            badge.className = 'badge';
                            badge.textContent = item.type === 'video' ? 'วิดีโอ' : 'รูป';
                            const remove = document.createElement('button');
                            remove.type = 'button';
                            remove.className = 'remove';
                            remove.textContent = '×';
                            remove.addEventListener('click', function () {
                                URL.revokeObjectURL(item.url);
                                mediaItems.splice(index, 1);
                                renderMediaPreview();
                            });
                            if (item.type === 'video') {
                                const vid = document.createElement('video');
                                vid.src = item.url;
                                vid.muted = true;
                                wrap.appendChild(vid);
                            } else {
                                const img = document.createElement('img');
                                img.src = item.url;
                                img.alt = '';
                                wrap.appendChild(img);
                            }
                            wrap.appendChild(badge);
                            wrap.appendChild(remove);
                            mediaPreview.appendChild(wrap);
                        });
                    }

                    async function prepareMediaFile(file) {
                        const isImage = file.type.startsWith('image/');
                        const isVideo = file.type.startsWith('video/');
                        if (!isImage && !isVideo) {
                            throw new Error('รองรับเฉพาะรูปภาพหรือวิดีโอ');
                        }
                        if (isVideo) {
                            if (file.size > maxVideoBytes) {
                                throw new Error('วิดีโอต้องไม่เกิน 12 MB — ลองตัดคลิปให้สั้นลง');
                            }
                            return {
                                id: crypto.randomUUID(),
                                file: file,
                                url: URL.createObjectURL(file),
                                type: 'video',
                            };
                        }
                        const blob = await compressImage(file, maxImageBytes);
                        const outFile = new File([blob], renameAsJpeg(file.name), { type: 'image/jpeg' });
                        return {
                            id: crypto.randomUUID(),
                            file: outFile,
                            url: URL.createObjectURL(outFile),
                            type: 'image',
                        };
                    }

                    function renameAsJpeg(name) {
                        const base = name.replace(/\.[^.]+$/, '') || 'photo';
                        return base + '.jpg';
                    }

                    async function compressImage(file, maxBytes) {
                        if (file.size <= maxBytes && file.type === 'image/jpeg') {
                            return file;
                        }
                        const bitmap = await createImageBitmap(file);
                        let w = bitmap.width;
                        let h = bitmap.height;
                        let quality = 0.82;
                        let maxSide = 1600;
                        let blob = null;
                        for (let attempt = 0; attempt < 30; attempt++) {
                            const scale = Math.min(1, maxSide / Math.max(w, h));
                            const cw = Math.max(1, Math.round(w * scale));
                            const ch = Math.max(1, Math.round(h * scale));
                            const canvas = document.createElement('canvas');
                            canvas.width = cw;
                            canvas.height = ch;
                            const ctx = canvas.getContext('2d');
                            ctx.fillStyle = '#fff';
                            ctx.fillRect(0, 0, cw, ch);
                            ctx.drawImage(bitmap, 0, 0, cw, ch);
                            blob = await new Promise(function (resolve) {
                                canvas.toBlob(resolve, 'image/jpeg', quality);
                            });
                            if (blob && blob.size <= maxBytes) {
                                bitmap.close();
                                return blob;
                            }
                            if (quality > 0.5) {
                                quality -= 0.08;
                            } else {
                                maxSide = Math.floor(maxSide * 0.85);
                                quality = 0.78;
                            }
                        }
                        bitmap.close();
                        if (blob && blob.size <= maxBytes * 1.05) {
                            return blob;
                        }
                        throw new Error('ไม่สามารถบีบรูปให้ไม่เกิน 1 MB ได้');
                    }

                    btn.addEventListener('click', async function () {
                        errEl.hidden = true;
                        btn.disabled = true;
                        btn.textContent = 'กำลังส่ง…';
                        try {
                            const fd = new FormData();
                            fd.append('score', String(score));
                            const comment = document.getElementById('comment').value.trim();
                            if (comment) fd.append('comment', comment);
                            mediaItems.forEach(function (item) {
                                fd.append('media[]', item.file, item.file.name);
                            });

                            const res = await fetch(submitUrl, {
                                method: 'POST',
                                body: fd,
                                redirect: 'manual',
                                credentials: 'same-origin',
                                headers: {
                                    'Accept': 'application/json',
                                    'X-Requested-With': 'XMLHttpRequest',
                                    'X-CSRF-TOKEN': csrfToken,
                                },
                            });
                            if (res.type === 'opaqueredirect' || (res.status >= 300 && res.status < 400)) {
                                errEl.textContent = 'เซิร์ฟเวอร์เปลี่ยนเส้นทางคำขอ — กรุณารีเฟรชหน้าแล้วลองใหม่';
                                errEl.hidden = false;
                                btn.disabled = false;
                                btn.textContent = 'ส่งแบบประเมิน';
                                return;
                            }
                            const data = await res.json().catch(function () {
                                return {};
                            });
                            if (!res.ok || !data.ok) {
                                if (res.status === 409) {
                                    showSubmitted();
                                    return;
                                }
                                errEl.textContent = data.message || 'ส่งไม่สำเร็จ';
                                errEl.hidden = false;
                                btn.disabled = false;
                                btn.textContent = 'ส่งแบบประเมิน';
                                return;
                            }
                            showSubmitted(data.message);
                        } catch (e) {
                            errEl.textContent = 'ไม่สามารถส่งได้ — ลองใหม่';
                            errEl.hidden = false;
                            btn.disabled = false;
                            btn.textContent = 'ส่งแบบประเมิน';
                        }
                    });

                    function showSubmitted(msg) {
                        document.querySelector('.body').innerHTML =
                            '<p class="msg ok" style="font-weight:600">ดำเนินการประเมินแล้ว</p>' +
                            '<p class="muted" style="text-align:center">' + (msg || 'ขอบคุณสำหรับการประเมิน') + '</p>';
                    }
                })();
                </x-csp-script>
            @endif
        </div>
    </div>
</body>
</html>
