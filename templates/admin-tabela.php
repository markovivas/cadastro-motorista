<?php
defined('ABSPATH') || exit;
/** @var array $items */
/** @var int $total */
/** @var int $pages */
/** @var int $current_page */
/** @var Cadastro_Motorista_DB $db */
?>
<div class="cm-table-meta">
    <strong><?php echo esc_html((string) $total); ?></strong> cadastro(s) encontrado(s)
</div>
<table class="widefat striped hover cm-table">
    <thead>
        <tr>
            <th>Nome</th>
            <th>Matrícula</th>
            <th>Secretaria</th>
            <th>Cargo</th>
            <th>CNH</th>
            <th>Vencimento</th>
            <th>Status</th>
            <th style="width:170px;">Ações</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($items)) : ?>
            <tr><td colspan="8">Nenhum motorista cadastrado.</td></tr>
        <?php else : ?>
            <?php foreach ($items as $item) : ?>
                <?php
                    $id = (int) $item['id'];
                    $view_url = admin_url('admin.php?page=cadastro-motorista&action=view&id=' . $id);
                    $edit_url = admin_url('admin.php?page=cadastro-motorista&action=edit&id=' . $id);
                    $venc = $db->format_date_br($item['vencimento_cnh'] ?? '');
                    $is_vencida = false;
                    if (!empty($item['vencimento_cnh']) && $item['vencimento_cnh'] !== '0000-00-00') {
                        $is_vencida = (strtotime((string) $item['vencimento_cnh']) < strtotime(current_time('Y-m-d')));
                    }
                    $status = sanitize_key((string) ($item['status'] ?? 'pendente'));
                    $status_label = Cadastro_Motorista_DB::status_label($status);
                ?>
                <tr>
                    <td>
                        <strong><a href="<?php echo esc_url($view_url); ?>"><?php echo esc_html((string) $item['nome_completo']); ?></a></strong>
                        <div class="cm-muted"><?php echo esc_html((string) ($item['telefone'] ?? '')); ?></div>
                    </td>
                    <td><?php echo esc_html((string) $item['matricula']); ?></td>
                    <td><?php echo esc_html((string) $item['secretaria']); ?></td>
                    <td><?php echo esc_html((string) $item['cargo']); ?></td>
                    <td><?php echo esc_html((string) $item['categoria_cnh']); ?> <span class="cm-muted">(<?php echo esc_html((string) $item['numero_cnh']); ?>)</span></td>
                    <td>
                        <?php if ($venc) : ?>
                            <span class="<?php echo $is_vencida ? 'cm-badge cm-badge-danger' : 'cm-badge cm-badge-ok'; ?>">
                                <?php echo esc_html($venc); ?><?php echo $is_vencida ? ' (vencida)' : ''; ?>
                            </span>
                        <?php else : ?>
                            <span class="cm-muted">—</span>
                        <?php endif; ?>
                    </td>
                    <td><span class="cm-status cm-status-<?php echo esc_attr($status); ?>"><?php echo esc_html($status_label); ?></span></td>
                    <td>
                        <a class="button button-small" href="<?php echo esc_url($view_url); ?>">Ver</a>
                        <a class="button button-small" href="<?php echo esc_url($edit_url); ?>">Editar</a>
                        <button type="button" class="button button-small button-link-delete cm-btn-delete" data-id="<?php echo esc_attr((string) $id); ?>" data-name="<?php echo esc_attr((string) $item['nome_completo']); ?>">Excluir</button>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<?php if ($pages > 1) : ?>
    <div class="cm-pagination">
        <?php for ($p = 1; $p <= $pages; $p++) : ?>
            <button type="button" class="button <?php echo $p === (int) $current_page ? 'button-primary' : ''; ?> cm-page-btn" data-page="<?php echo esc_attr((string) $p); ?>"><?php echo esc_html((string) $p); ?></button>
        <?php endfor; ?>
    </div>
<?php endif; ?>
