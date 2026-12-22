<script>
window.__novaPageHandlers = window.__novaPageHandlers || {};
window.__novaPageHandlers['access-control'] = function () {
    const userSelect = document.getElementById('userSelect');

    if (userSelect && userSelect.dataset.novaBound !== 'true') {
        userSelect.dataset.novaBound = 'true';
        userSelect.addEventListener('change', function () {
            if (userSelect.form) {
                userSelect.form.submit();
            }
        });
    }

    const boxes = document.querySelectorAll('.permission-checkbox');
    const checkAll = document.getElementById('checkAll');
    const uncheckAll = document.getElementById('uncheckAll');

    if (checkAll && checkAll.dataset.novaBound !== 'true') {
        checkAll.dataset.novaBound = 'true';
        checkAll.addEventListener('click', function () {
            boxes.forEach(function (box) { box.checked = true; });
        });
    }

    if (uncheckAll && uncheckAll.dataset.novaBound !== 'true') {
        uncheckAll.dataset.novaBound = 'true';
        uncheckAll.addEventListener('click', function () {
            boxes.forEach(function (box) { box.checked = false; });
        });
    }
};
</script>
