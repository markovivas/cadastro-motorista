(function ($) {
    'use strict';

    function notify(type, msg) {
        var cls = type === 'success' ? 'notice notice-success' : 'notice notice-error';
        $('#cm-notice').html('<div class="' + cls + ' is-dismissible"><p>' + $('<div>').text(msg).html() + '</p></div>');
    }

    function loadTable(page) {
        var $wrap = $('#cm-tabela');
        if (!$wrap.length) return;
        $wrap.html('<p>Carregando...</p>');
        $.post(cadastroMotoristaAdmin.ajaxurl, {
            action: 'cm_listar',
            nonce: cadastroMotoristaAdmin.nonce,
            page: page || 1,
            search: $('#cm-search').val() || '',
            secretaria: $('#cm-filter-secretaria').val() || ''
        }).done(function (res) {
            if (res && res.success && res.data && res.data.html) {
                $wrap.html(res.data.html);
            } else {
                $wrap.html('<p>Erro ao carregar a lista.</p>');
            }
        }).fail(function () {
            $wrap.html('<p>Erro ao carregar a lista.</p>');
        });
    }

    $(function () {
        loadTable(1);

        $('#cm-btn-search').on('click', function () { loadTable(1); });
        $('#cm-btn-clear').on('click', function () {
            $('#cm-search').val('');
            $('#cm-filter-secretaria').val('');
            loadTable(1);
        });
        $('#cm-search').on('keydown', function (e) {
            if (e.key === 'Enter') { e.preventDefault(); loadTable(1); }
        });
        $('#cm-filter-secretaria').on('change', function () { loadTable(1); });

        $(document).on('click', '.cm-page-btn', function () {
            loadTable(parseInt($(this).data('page'), 10) || 1);
        });

        $(document).on('click', '.cm-btn-delete', function () {
            var id = parseInt($(this).data('id'), 10);
            var name = $(this).data('name') || 'este cadastro';
            if (!id) return;
            if (!window.confirm('Excluir o cadastro de "' + name + '"? Esta ação não pode ser desfeita.')) return;

            $.post(cadastroMotoristaAdmin.ajaxurl, {
                action: 'cm_excluir',
                nonce: cadastroMotoristaAdmin.nonce,
                id: id
            }).done(function (res) {
                if (res && res.success) {
                    notify('success', (res.data && res.data.message) || 'Cadastro excluído.');
                    loadTable(1);
                } else {
                    notify('error', (res.data && res.data.message) || 'Erro ao excluir.');
                }
            }).fail(function () {
                notify('error', 'Erro de comunicação ao excluir.');
            });
        });
    });
})(jQuery);
