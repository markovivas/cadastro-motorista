(function () {
    'use strict';

    function $(sel, ctx) { return (ctx || document).querySelector(sel); }
    function $all(sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); }

    function showFeedback(type, message) {
        var box = $('#cm-feedback');
        if (!box) return;
        box.className = 'cm-feedback cm-feedback-' + type + ' is-visible';
        box.textContent = message;
        var wrap = box.closest('.cm-card') || box;
        wrap.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    function clearFeedback() {
        var box = $('#cm-feedback');
        if (!box) return;
        box.className = 'cm-feedback';
        box.textContent = '';
    }

    function setFileName(input) {
        var nameEl = document.getElementById(input.id + '_name');
        if (!nameEl) return;
        if (input.files && input.files[0]) {
            nameEl.textContent = input.files[0].name;
            nameEl.classList.add('has-file');
        } else {
            nameEl.textContent = 'Nenhum arquivo selecionado';
            nameEl.classList.remove('has-file');
        }
    }

    function resetFileNames(form) {
        $all('input[type="file"]', form).forEach(function (input) { setFileName(input); });
    }

    function maskPhone(value) {
        var d = (value || '').replace(/\D/g, '').slice(0, 11);
        if (d.length <= 2) return d;
        if (d.length <= 6) return '(' + d.slice(0, 2) + ') ' + d.slice(2);
        if (d.length <= 10) return '(' + d.slice(0, 2) + ') ' + d.slice(2, 6) + '-' + d.slice(6);
        return '(' + d.slice(0, 2) + ') ' + d.slice(2, 7) + '-' + d.slice(7);
    }

    document.addEventListener('DOMContentLoaded', function () {
        var form = $('#cm-form');
        if (!form) return;

        // File name labels
        $all('input[type="file"]', form).forEach(function (input) {
            input.addEventListener('change', function () { setFileName(input); });
        });

        // Phone mask
        var phone = $('#cm_telefone');
        if (phone) {
            phone.addEventListener('input', function (e) {
                e.target.value = maskPhone(e.target.value);
            });
        }

        // Cancel/reset
        form.addEventListener('reset', function () {
            window.setTimeout(function () {
                clearFeedback();
                resetFileNames(form);
            }, 0);
        });

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            clearFeedback();

            if (!form.reportValidity()) {
                showFeedback('error', 'Por favor, preencha os campos obrigatórios.');
                return;
            }

            var btn = $('#cm-btn-salvar');
            var label = btn ? btn.querySelector('.cm-btn-label') : null;
            if (btn) btn.disabled = true;
            if (label) label.textContent = 'Salvando...';

            var fd = new FormData(form);
            fd.append('action', 'cm_front_salvar');
            fd.append('nonce', (window.cadastroMotorista && cadastroMotorista.nonce) || '');

            fetch((window.cadastroMotorista && cadastroMotorista.ajaxurl) || '/wp-admin/admin-ajax.php', {
                method: 'POST',
                body: fd,
                credentials: 'same-origin'
            })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (res && res.success) {
                    showFeedback('success', (res.data && res.data.message) || 'Cadastro realizado com sucesso!');
                    form.reset();
                    resetFileNames(form);
                    // preserve auto-filled readonly date/matricula/nome? reset clears them; restore defaults
                    var dataEl = $('#cm_data_cadastro');
                    if (dataEl && dataEl.defaultValue) dataEl.value = dataEl.defaultValue;
                    // For matricula/nome we keep the default values (they were set as value attr)
                    // After reset, browser restores defaultValue, which is what we want.
                } else {
                    var msg = (res && res.data && res.data.message) || 'Não foi possível salvar o cadastro. Verifique os campos.';
                    showFeedback('error', msg);
                }
            })
            .catch(function () {
                showFeedback('error', 'Erro de comunicação. Tente novamente.');
            })
            .finally(function () {
                if (btn) btn.disabled = false;
                if (label) label.textContent = 'Salvar cadastro';
            });
        });
    });
})();
