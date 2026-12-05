import Alpine from 'alpinejs';

const onlyDigits = (val) => String(val ?? '').replace(/\D/g, '');

const formatRupiahDigits = (val) => {
    const raw = onlyDigits(val);
    if (raw === '') {
        return '';
    }
    const normalized = raw.replace(/^0+(?=\d)/, '');
    return normalized.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
};

function applyFormattedValue(el, nextValue) {
    const prevValue = el.value;
    const caret = el.selectionStart ?? prevValue.length;
    const digitsRight = prevValue.slice(caret).replace(/\D/g, '').length;

    el.value = nextValue;

    if (document.activeElement === el && typeof el.setSelectionRange === 'function') {
        let pos = nextValue.length;
        if (digitsRight > 0) {
            let seenDigits = 0;
            for (let i = nextValue.length - 1; i >= 0; i--) {
                if (/\d/.test(nextValue[i])) {
                    seenDigits++;
                }
                if (seenDigits === digitsRight) {
                    pos = i;
                    break;
                }
            }
        }
        el.setSelectionRange(pos, pos);
    }
}

Alpine.directive('rupiah', (el, { expression }, { evaluateLater, effect, cleanup }) => {
    const getVal = evaluateLater(expression);
    const setVal = evaluateLater(`${expression} = __rupiahVal`);
    let isFocused = false;

    const onFocus = () => {
        if (el.readOnly || el.disabled) {
            return;
        }
        isFocused = true;
        if (onlyDigits(el.value) === '0') {
            el.value = '';
        }
    };

    const onInput = () => {
        const raw = onlyDigits(el.value);
        const num = raw === '' ? 0 : Number(raw);
        setVal(() => {}, { scope: { __rupiahVal: num } });
        applyFormattedValue(el, formatRupiahDigits(raw));
    };

    const onBlur = () => {
        isFocused = false;
        if (onlyDigits(el.value) === '') {
            const restoreZero = !el.hasAttribute('required') || el.dataset.zeroOnBlur === '1';
            if (restoreZero) {
                setVal(() => {}, { scope: { __rupiahVal: 0 } });
                el.value = '0';
            }
        } else {
            el.value = formatRupiahDigits(el.value);
        }
    };

    el.addEventListener('focus', onFocus);
    el.addEventListener('input', onInput);
    el.addEventListener('blur', onBlur);

    effect(() => {
        getVal((val) => {
            if (isFocused) {
                return;
            }
            if (val === '' || val === null || val === undefined) {
                const restoreZero = !el.hasAttribute('required') || el.dataset.zeroOnBlur === '1';
                el.value = restoreZero ? '0' : '';
                return;
            }
            el.value = formatRupiahDigits(String(Math.max(0, Math.round(Number(val) || 0))));
        });
    });

    cleanup(() => {
        el.removeEventListener('focus', onFocus);
        el.removeEventListener('input', onInput);
        el.removeEventListener('blur', onBlur);
    });
});

function initRupiahInputs() {
    document.querySelectorAll('input[data-rupiah]').forEach((el) => {
        if (el.dataset.rupiahReady === '1') {
            return;
        }
        el.dataset.rupiahReady = '1';

        let hidden = null;
        if (el.name) {
            hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = el.name;
            el.removeAttribute('name');
            el.insertAdjacentElement('afterend', hidden);
        }

        const syncHidden = (rawDigits) => {
            if (!hidden) {
                return;
            }
            if (rawDigits === '') {
                hidden.value = (!el.required || el.dataset.zeroOnBlur === '1') ? '0' : '';
            } else {
                hidden.value = String(Number(rawDigits));
            }
        };

        const syncDisplayFromRaw = () => {
            const raw = onlyDigits(el.value);
            syncHidden(raw);
            if (document.activeElement === el && raw === '0') {
                el.value = '';
            } else {
                el.value = formatRupiahDigits(raw);
            }
        };

        syncDisplayFromRaw();

        el.addEventListener('focus', () => {
            if (el.readOnly || el.disabled) {
                return;
            }
            if (onlyDigits(el.value) === '0') {
                el.value = '';
            }
        });

        el.addEventListener('input', () => {
            const raw = onlyDigits(el.value);
            syncHidden(raw);
            applyFormattedValue(el, formatRupiahDigits(raw));
        });

        el.addEventListener('blur', () => {
            const raw = onlyDigits(el.value);
            if (raw === '' && (!el.required || el.dataset.zeroOnBlur === '1')) {
                el.value = '0';
                syncHidden('0');
            } else {
                el.value = formatRupiahDigits(raw);
                syncHidden(raw);
            }
        });

        el.addEventListener('rupiah:sync', syncDisplayFromRaw);

        if (el.form && hidden) {
            el.form.addEventListener('submit', () => {
                syncHidden(onlyDigits(el.value));
            });
        }
    });
}

window.Alpine = Alpine;
Alpine.start();

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initRupiahInputs);
} else {
    initRupiahInputs();
}
