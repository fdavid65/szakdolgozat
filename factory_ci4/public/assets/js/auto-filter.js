(function () {
    function debounce(fn, wait) {
        var timeoutId = null;

        return function () {
            var context = this;
            var args = arguments;

            if (timeoutId) {
                clearTimeout(timeoutId);
            }

            timeoutId = setTimeout(function () {
                fn.apply(context, args);
            }, wait);
        };
    }

    function submitForm(form) {
        if (!form) {
            return;
        }

        if (typeof form.requestSubmit === 'function') {
            form.requestSubmit();
            return;
        }

        form.submit();
    }

    function initAutoFilterForm(form) {
        if (!form || form.dataset.autoFilterBound === '1') {
            return;
        }

        form.dataset.autoFilterBound = '1';

        var debounceMs = parseInt(form.getAttribute('data-auto-filter-debounce') || '300', 10);
        if (!Number.isFinite(debounceMs) || debounceMs < 0) {
            debounceMs = 300;
        }

        var debouncedSubmit = debounce(function () {
            submitForm(form);
        }, debounceMs);

        var controls = form.querySelectorAll('select, input, textarea');
        controls.forEach(function (control) {
            var tag = (control.tagName || '').toLowerCase();
            var type = ((control.getAttribute('type') || '').toLowerCase());

            if (tag === 'select') {
                control.addEventListener('change', function () {
                    submitForm(form);
                });
                return;
            }

            if (type === 'checkbox' || type === 'radio' || type === 'date') {
                control.addEventListener('change', function () {
                    submitForm(form);
                });
                return;
            }

            if (type === 'button' || type === 'submit' || type === 'reset' || type === 'hidden') {
                return;
            }

            control.addEventListener('input', debouncedSubmit);
        });
    }

    function initAll() {
        document.querySelectorAll('form[data-auto-filter="true"]').forEach(function (form) {
            initAutoFilterForm(form);
        });
    }

    window.initAutoFilterForm = initAutoFilterForm;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAll);
    } else {
        initAll();
    }
})();
