<script>
(function () {
    function forceUppercase(el) {
        if (!el) return;
        el.addEventListener('input', function () {
            var start = el.selectionStart;
            var end = el.selectionEnd;
            el.value = el.value.toUpperCase();
            if (start !== null && end !== null) {
                el.setSelectionRange(start, end);
            }
        });
        el.value = el.value.toUpperCase();
    }

    document.addEventListener('DOMContentLoaded', function () {
        forceUppercase(document.getElementById('uname'));
        forceUppercase(document.getElementById('user_code'));
    });
})();
</script>
