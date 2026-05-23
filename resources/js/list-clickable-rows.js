/** คลิกแถวตารางรายการเพื่อเปิดหน้ารายละเอียด (ยกเว้นปุ่ม/ลิงก์/checkbox) */
function isListRowInteractiveTarget(target) {
    if (!target || !(target instanceof Element)) {
        return false;
    }

    return !!target.closest(
        'a, button, input, select, textarea, label, [data-no-row-nav], .tes-list-row-actions, .tes-list-row-select'
    );
}

function navigateListRow(row) {
    const href = row?.dataset?.href;
    if (href) {
        window.location.assign(href);
    }
}

document.addEventListener('click', (event) => {
    const row = event.target.closest('.tes-list-row[data-href]');
    if (!row || isListRowInteractiveTarget(event.target)) {
        return;
    }
    navigateListRow(row);
});

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Enter' && event.key !== ' ') {
        return;
    }
    const row = event.target.closest('.tes-list-row[data-href]');
    if (!row || isListRowInteractiveTarget(event.target)) {
        return;
    }
    event.preventDefault();
    navigateListRow(row);
});
