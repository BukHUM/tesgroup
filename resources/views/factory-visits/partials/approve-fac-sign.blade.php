{{-- Shared fac signature fields for factory visit approve (ต.ช.) --}}
@php
    $facSignPrefill = trim((string) (auth()->user()?->full_name ?? auth()->user()?->uname ?? ''));
@endphp
<div class="w-full space-y-3 px-5 pt-4 border-t border-gray-100" data-fac-approve-sign>
    <p class="text-sm font-semibold text-gray-800">
        ลงลายเซ็นต์เจ้าหน้าที่โรงกำจัด
        <span class="font-normal text-gray-500">(ใช้กับทุกรายการที่อนุมัติในรอบนี้ — ต.ช.)</span>
    </p>
    <div>
        <label class="block text-xs font-medium text-gray-600 mb-1">ชื่อตัวบรรจง</label>
        <input type="text" name="sign_name" required maxlength="255"
               value="{{ old('sign_name', $facSignPrefill) }}"
               class="w-full max-w-md rounded-lg border-gray-300 text-sm focus:border-primary-500 focus:ring-primary-500"
               placeholder="กรอกชื่อตัวบรรจง">
    </div>
    <div>
        <label class="block text-xs font-medium text-gray-600 mb-1">ลายเซ็น</label>
        <canvas width="480" height="160"
                class="w-full max-w-md h-40 border border-gray-300 rounded-lg bg-white touch-none cursor-crosshair"
                data-fac-sign-canvas></canvas>
        <input type="hidden" name="base64" value="" data-fac-sign-base64>
        <div class="mt-2 flex gap-2">
            <button type="button" data-fac-sign-clear
                    class="text-xs font-medium text-gray-600 hover:text-gray-900 underline">
                เคลียร์ลายเซ็น
            </button>
        </div>
    </div>
</div>

@once
@push('scripts')
<script>
(function () {
    function initPad(root) {
        var canvas = root.querySelector('[data-fac-sign-canvas]');
        var hidden = root.querySelector('[data-fac-sign-base64]');
        var clearBtn = root.querySelector('[data-fac-sign-clear]');
        if (!canvas || !hidden) return;

        var ctx = canvas.getContext('2d');
        var drawing = false;
        var dirty = false;

        function pos(e) {
            var rect = canvas.getBoundingClientRect();
            var src = e.touches && e.touches[0] ? e.touches[0] : e;
            return {
                x: (src.clientX - rect.left) * (canvas.width / rect.width),
                y: (src.clientY - rect.top) * (canvas.height / rect.height),
            };
        }

        function start(e) {
            drawing = true;
            dirty = true;
            var p = pos(e);
            ctx.beginPath();
            ctx.moveTo(p.x, p.y);
            e.preventDefault();
        }

        function move(e) {
            if (!drawing) return;
            var p = pos(e);
            ctx.lineWidth = 2.5;
            ctx.lineCap = 'round';
            ctx.strokeStyle = '#1565C0';
            ctx.lineTo(p.x, p.y);
            ctx.stroke();
            e.preventDefault();
        }

        function end() {
            drawing = false;
        }

        canvas.addEventListener('mousedown', start);
        canvas.addEventListener('mousemove', move);
        canvas.addEventListener('mouseup', end);
        canvas.addEventListener('mouseleave', end);
        canvas.addEventListener('touchstart', start, { passive: false });
        canvas.addEventListener('touchmove', move, { passive: false });
        canvas.addEventListener('touchend', end);

        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                ctx.clearRect(0, 0, canvas.width, canvas.height);
                dirty = false;
                hidden.value = '';
            });
        }

        root._facSignExport = function () {
            if (!dirty) {
                hidden.value = '';
                return false;
            }
            var dataUrl = canvas.toDataURL('image/png');
            var parts = dataUrl.split(',');
            hidden.value = parts.length > 1 ? parts[1] : '';
            return hidden.value !== '';
        };
    }

    document.querySelectorAll('[data-fac-approve-sign]').forEach(initPad);

    window.tesFactoryApproveConfirm = function (form, message) {
        var root = form.querySelector('[data-fac-approve-sign]');
        var nameInput = form.querySelector('input[name="sign_name"]');
        if (!nameInput || nameInput.value.trim() === '') {
            alert('โปรดกรอกชื่อตัวบรรจงก่อน');
            return false;
        }
        if (!root || typeof root._facSignExport !== 'function' || !root._facSignExport()) {
            alert('โปรดลงลายเซ็นก่อน');
            return false;
        }
        return confirm(message);
    };
})();
</script>
@endpush
@endonce
