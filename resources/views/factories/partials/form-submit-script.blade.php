<x-csp-script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('factory-form');
    if (!form) return;

    const fullNameInput = document.getElementById('full_name');
    const shotNameInput = document.getElementById('shot_name');

    function syncShotName() {
        if (!fullNameInput || !shotNameInput) return;
        shotNameInput.value = fullNameInput.value.trim();
    }

    fullNameInput?.addEventListener('input', syncShotName);
    syncShotName();

    form.addEventListener('submit', async function (e) {
        syncShotName();

        if (typeof window.factoryFormSyncMapCoords === 'function') {
            const raw = document.getElementById('map_coords')?.value?.trim() ?? '';
            if (raw !== '') {
                const ok = await window.factoryFormSyncMapCoords();
                if (!ok) {
                    e.preventDefault();
                }
            }
        }
    });
});
</x-csp-script>
