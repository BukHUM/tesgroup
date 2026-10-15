{{-- Modal ดู/พิมพ์ QR (ใช้ร่วม index + show) --}}
<div id="employeeQrCodeModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-medium text-gray-900">บัตร QR พนักงาน</h3>
            <button type="button" onclick="closeEmployeeQRCodeModal()" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        <div class="text-center">
            <p id="employeeModalQrSubtitle" class="text-sm text-gray-700 mb-1"></p>
            <p class="text-xs text-gray-500 mb-2">รหัส: <span id="employeeModalQRCode" class="font-mono"></span></p>
            <div id="employeeModalQRDisplay" class="inline-block"></div>
            <div class="mt-6 flex justify-center space-x-3">
                <button type="button" onclick="printEmployeeQRCodeFromModal()" class="bg-primary-600 text-white px-4 py-2 rounded-lg hover:bg-primary-700 transition-colors">
                    <i class="fas fa-print mr-2"></i>พิมพ์
                </button>
                <button type="button" onclick="closeEmployeeQRCodeModal()" class="bg-white text-gray-700 px-4 py-2 rounded-lg border border-gray-300 hover:bg-gray-50 transition-colors">
                    ปิด
                </button>
            </div>
        </div>
    </div>
</div>

<x-csp-script>
(function () {
    var employeeCurrentQRCode = '';
    var employeeCurrentQRSubtitle = '';

    function csrfToken() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    window.showEmployeeQRCodeModal = function (qrcode, subtitle) {
        employeeCurrentQRCode = qrcode || '';
        employeeCurrentQRSubtitle = subtitle || '';
        document.getElementById('employeeModalQRCode').textContent = employeeCurrentQRCode;
        document.getElementById('employeeModalQrSubtitle').textContent = employeeCurrentQRSubtitle;

        var modalDisplay = document.getElementById('employeeModalQRDisplay');
        modalDisplay.innerHTML = '';
        var size = 200;
        var url = 'https://api.qrserver.com/v1/create-qr-code/?size=' + size + 'x' + size + '&data=' + encodeURIComponent(employeeCurrentQRCode);
        var img = document.createElement('img');
        img.src = url;
        img.alt = 'QR Code';
        img.width = size;
        img.height = size;
        img.className = 'rounded-lg mx-auto';
        img.onerror = function () {
            img.src = 'https://chart.googleapis.com/chart?chs=' + size + 'x' + size + '&cht=qr&chl=' + encodeURIComponent(employeeCurrentQRCode);
        };
        modalDisplay.appendChild(img);
        document.getElementById('employeeQrCodeModal').classList.remove('hidden');
    };

    window.closeEmployeeQRCodeModal = function () {
        document.getElementById('employeeQrCodeModal').classList.add('hidden');
    };

    window.printEmployeeQRCode = function (qrcode, subtitle) {
        qrcode = qrcode || employeeCurrentQRCode;
        subtitle = subtitle || employeeCurrentQRSubtitle;
        if (!qrcode) return;
        var qrCodeURL = 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=' + encodeURIComponent(qrcode);
        var w = window.open('', '_blank');
        if (!w) {
            alert('กรุณาอนุญาต popup เพื่อพิมพ์ QR Code');
            return;
        }
        w.document.write(
            '<html><head><title>พิมพ์บัตร QR</title></head><body style="text-align:center;font-family:sans-serif;padding:40px;">' +
            '<h2>' + (subtitle ? String(subtitle).replace(/</g, '') : 'พนักงาน') + '</h2>' +
            '<p style="font-family:monospace">' + qrcode + '</p>' +
            '<img src="' + qrCodeURL + '" style="width:300px;height:300px;" onload="window.print();">' +
            '</body></html>'
        );
        w.document.close();
    };

    window.printEmployeeQRCodeFromModal = function () {
        printEmployeeQRCode(employeeCurrentQRCode, employeeCurrentQRSubtitle);
    };

    window.generateEmployeeQr = function (url, buttonEl) {
        if (!url) return;
        var btn = buttonEl || null;
        if (btn) {
            btn.disabled = true;
        }
        fetch(url, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken(),
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        })
            .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, body: j }; }); })
            .then(function (res) {
                if (!res.ok || !res.body.success) {
                    throw new Error(res.body.message || 'สร้าง QR ไม่สำเร็จ');
                }
                if (typeof Swal !== 'undefined') {
                    Swal.fire({ icon: 'success', title: 'สำเร็จ', text: res.body.message || 'สร้าง QR แล้ว', timer: 2000, showConfirmButton: false })
                        .then(function () { window.location.reload(); });
                } else {
                    alert(res.body.message || 'สร้าง QR แล้ว');
                    window.location.reload();
                }
            })
            .catch(function (err) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({ icon: 'error', title: 'ผิดพลาด', text: err.message || 'เกิดข้อผิดพลาด' });
                } else {
                    alert(err.message || 'เกิดข้อผิดพลาด');
                }
            })
            .finally(function () {
                if (btn) btn.disabled = false;
            });
    };

    window.rotateEmployeeQr = function (url, buttonEl) {
        if (!url) return;
        var run = function () {
            var btn = buttonEl || null;
            if (btn) btn.disabled = true;
            fetch(url, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken(),
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            })
                .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, body: j }; }); })
                .then(function (res) {
                    if (!res.ok || !res.body.success) {
                        throw new Error(res.body.message || 'ออกบัตรใหม่ไม่สำเร็จ');
                    }
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({ icon: 'success', title: 'สำเร็จ', text: res.body.message || 'ออกบัตรใหม่แล้ว', timer: 2000, showConfirmButton: false })
                            .then(function () { window.location.reload(); });
                    } else {
                        alert(res.body.message || 'ออกบัตรใหม่แล้ว');
                        window.location.reload();
                    }
                })
                .catch(function (err) {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({ icon: 'error', title: 'ผิดพลาด', text: err.message || 'เกิดข้อผิดพลาด' });
                    } else {
                        alert(err.message || 'เกิดข้อผิดพลาด');
                    }
                })
                .finally(function () {
                    if (btn) btn.disabled = false;
                });
        };
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'ออกบัตร QR ใหม่?',
                text: 'บัตรเดิมจะสแกนไม่ได้อีก (รหัสใหม่อาจเป็น รหัสพนักงาน-2)',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'ยืนยัน',
                cancelButtonText: 'ยกเลิก',
            }).then(function (result) {
                if (result.isConfirmed) run();
            });
        } else if (confirm('ออกบัตร QR ใหม่? บัตรเดิมใช้ไม่ได้')) {
            run();
        }
    };

    document.addEventListener('click', function (e) {
        var gen = e.target.closest('[data-user-generate-qr]');
        if (gen) {
            e.preventDefault();
            e.stopPropagation();
            generateEmployeeQr(gen.getAttribute('data-url'), gen);
            return;
        }
        var rot = e.target.closest('[data-user-rotate-qr]');
        if (rot) {
            e.preventDefault();
            e.stopPropagation();
            rotateEmployeeQr(rot.getAttribute('data-url'), rot);
        }
    });
})();
</x-csp-script>
