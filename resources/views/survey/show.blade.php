<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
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
            max-width: 420px;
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
        .stars {
            display: flex;
            gap: 8px;
            justify-content: center;
            margin: 20px 0;
        }
        .star-btn {
            width: 44px;
            height: 44px;
            border: 2px solid #d1d5db;
            border-radius: 50%;
            background: #fff;
            font-size: 18px;
            font-weight: 700;
            cursor: pointer;
            color: #6b7280;
            transition: all .15s;
        }
        .star-btn:hover, .star-btn.active {
            border-color: #f59e0b;
            background: #fffbeb;
            color: #b45309;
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
            @elseif(($state ?? '') === 'form')
                <p class="muted" style="text-align:center;margin:0 0 8px">
                    {{ $hospitalName ?? 'โรงพยาบาล' }}
                    @if(!empty($refNo))<br><span style="font-size:12px">รหัสงาน {{ $refNo }}</span>@endif
                </p>
                <p class="muted" style="text-align:center;margin:0 0 4px">ให้คะแนนความพึงพอใจ ({{ $scoreMin }}–{{ $scoreMax }})</p>
                <div class="stars" id="stars">
                    @for($i = $scoreMin; $i <= $scoreMax; $i++)
                        <button type="button" class="star-btn" data-score="{{ $i }}">{{ $i }}</button>
                    @endfor
                </div>
                <label class="muted" for="comment">ข้อเสนอแนะ (ไม่บังคับ)</label>
                <textarea id="comment" maxlength="2000" placeholder="ความคิดเห็นเพิ่มเติม…"></textarea>
                <button type="button" class="btn" id="submit-btn" disabled>ส่งแบบประเมิน</button>
                <p class="err" id="err" hidden></p>
                <script>
                    (function () {
                        const token = @json($token);
                        const submitUrl = @json(url('/api/public/survey/'.$token));
                        let score = 0;
                        const stars = document.querySelectorAll('.star-btn');
                        const btn = document.getElementById('submit-btn');
                        const errEl = document.getElementById('err');

                        stars.forEach(function (el) {
                            el.addEventListener('click', function () {
                                score = parseInt(el.dataset.score, 10);
                                stars.forEach(function (s) {
                                    s.classList.toggle('active', parseInt(s.dataset.score, 10) <= score);
                                });
                                btn.disabled = false;
                            });
                        });

                        btn.addEventListener('click', async function () {
                            errEl.hidden = true;
                            btn.disabled = true;
                            try {
                                const res = await fetch(submitUrl, {
                                    method: 'POST',
                                    headers: {
                                        'Content-Type': 'application/json',
                                        'Accept': 'application/json',
                                    },
                                    body: JSON.stringify({
                                        score: score,
                                        comment: document.getElementById('comment').value.trim() || null,
                                    }),
                                });
                                const data = await res.json();
                                if (!res.ok || !data.ok) {
                                    if (res.status === 409) {
                                        document.querySelector('.body').innerHTML =
                                            '<p class="msg ok" style="font-weight:600">ดำเนินการประเมินแล้ว</p>' +
                                            '<p class="muted" style="text-align:center">ไม่สามารถส่งแบบประเมินซ้ำได้</p>';
                                        return;
                                    }
                                    errEl.textContent = data.message || 'ส่งไม่สำเร็จ';
                                    errEl.hidden = false;
                                    btn.disabled = false;
                                    return;
                                }
                                document.querySelector('.body').innerHTML =
                                    '<p class="msg ok">' + (data.message || 'ขอบคุณ') + '</p>';
                            } catch (e) {
                                errEl.textContent = 'ไม่สามารถส่งได้ — ลองใหม่';
                                errEl.hidden = false;
                                btn.disabled = false;
                            }
                        });
                    })();
                </script>
            @endif
        </div>
    </div>
</body>
</html>
