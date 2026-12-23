<?php
defined('ABSPATH') || exit;

class Cadastro_Motorista_Admin {
    private $db;

    public function __construct($db) {
        $this->db = $db;
        add_action('admin_menu', array($this, 'add_menu'));
        add_action('admin_post_cm_salvar_motorista', array($this, 'handle_save'));
        add_action('admin_post_cm_exportar_csv', array($this, 'export_csv'));
        add_action('admin_post_cm_exportar_pdf', array($this, 'export_pdf'));
        add_action('admin_post_cm_exportar_zip', array($this, 'export_zip'));
        add_action('admin_post_cm_salvar_config', array($this, 'handle_save_config'));
        add_action('wp_ajax_cm_listar', array($this, 'ajax_list'));
        add_action('wp_ajax_cm_excluir', array($this, 'ajax_delete'));
        add_action('admin_notices', array($this, 'admin_notices'));
    }

    public function add_menu() {
        add_menu_page(
            'Cadastro de Motoristas',
            'Motoristas',
            'manage_options',
            'cadastro-motorista',
            array($this, 'render_page'),
            'dashicons-id-alt',
            26
        );
    }

    private function get_notice() {
        if (empty($_GET['cm_notice'])) {
            return null;
        }
        $key = sanitize_key(wp_unslash($_GET['cm_notice']));
        $map = array(
            'saved'        => array('success', 'Cadastro salvo com sucesso.'),
            'updated'      => array('success', 'Cadastro atualizado com sucesso.'),
            'deleted'      => array('success', 'Cadastro excluído com sucesso.'),
            'config_saved' => array('success', 'Configurações salvas com sucesso.'),
            'error'        => array('error', 'Não foi possível concluir a operação.'),
        );
        if (!isset($map[$key])) {
            return null;
        }
        $msg = $map[$key][1];
        if (!empty($_GET['cm_msg'])) {
            $msg = sanitize_text_field(wp_unslash($_GET['cm_msg']));
        }
        return array('type' => $map[$key][0], 'msg' => $msg);
    }

    public function admin_notices() {
        $screen = get_current_screen();
        if (!$screen || strpos((string) $screen->id, 'cadastro-motorista') === false) {
            return;
        }
        $notice = $this->get_notice();
        if (!$notice) {
            return;
        }
        printf(
            '<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>',
            esc_attr($notice['type']),
            esc_html($notice['msg'])
        );
    }

    public function render_page() {
        if (!current_user_can('manage_options')) {
            return;
        }

        $action = isset($_GET['action']) ? sanitize_key(wp_unslash($_GET['action'])) : 'list';
        $id     = isset($_GET['id']) ? absint($_GET['id']) : 0;
        $editing = null;

        if (($action === 'edit' || $action === 'view') && $id > 0) {
            $editing = $this->db->get($id);
            if (!$editing) {
                echo '<div class="wrap"><h1>Cadastro de Motoristas</h1><div class="notice notice-error"><p>Cadastro não encontrado.</p></div></div>';
                return;
            }
        }

        $vinculos    = Cadastro_Motorista_DB::get_vinculos();
        $secretarias = Cadastro_Motorista_DB::get_secretarias();
        $categorias  = Cadastro_Motorista_DB::get_categorias_cnh();
        $statuses    = Cadastro_Motorista_DB::get_statuses();
        $export_url  = wp_nonce_url(admin_url('admin-post.php?action=cm_exportar_csv'), 'cm_exportar_csv');
        $export_pdf  = wp_nonce_url(admin_url('admin-post.php?action=cm_exportar_pdf'), 'cm_exportar_pdf');
        $export_zip  = wp_nonce_url(admin_url('admin-post.php?action=cm_exportar_zip'), 'cm_exportar_zip');
        $list_url    = admin_url('admin.php?page=cadastro-motorista');
        $new_url     = admin_url('admin.php?page=cadastro-motorista&action=new');
        $config_url  = admin_url('admin.php?page=cadastro-motorista&action=config');
        $is_form     = in_array($action, array('new', 'edit'), true);
        $is_view     = ($action === 'view' && $editing);
        $is_config   = ($action === 'config');

        ?>
        <div class="wrap cm-admin-wrap">
            <h1 class="wp-heading-inline">Cadastro de Motoristas</h1>
            <?php if (!$is_form && !$is_view && !$is_config) : ?>
                <a href="<?php echo esc_url($new_url); ?>" class="page-title-action">Novo cadastro</a>
            <?php endif; ?>
            <a href="<?php echo esc_url($list_url); ?>" class="page-title-action">Lista</a>
            <a href="<?php echo esc_url($config_url); ?>" class="page-title-action">Configurações</a>
            <hr class="wp-header-end">

            <?php if ($is_view) : ?>
                <?php $this->render_view($editing, $list_url); ?>
            <?php elseif ($is_form) : ?>
                <?php $this->render_form($editing, $vinculos, $secretarias, $categorias, $statuses, $list_url); ?>
            <?php elseif ($is_config) : ?>
                <?php $this->render_config($list_url); ?>
            <?php else : ?>
                <div class="cm-toolbar">
                    <div class="cm-toolbar-left">
                        <a href="<?php echo esc_url($export_url); ?>" class="button">
                            <span class="dashicons dashicons-download" style="vertical-align:middle"></span> Exportar CSV
                        </a>
                        <a href="<?php echo esc_url($export_pdf); ?>" class="button" target="_blank" rel="noopener noreferrer">
                            <span class="dashicons dashicons-media-document" style="vertical-align:middle"></span> Exportar PDF
                        </a>
                        <a href="<?php echo esc_url($export_zip); ?>" class="button">
                            <span class="dashicons dashicons-archive" style="vertical-align:middle"></span> Exportar ZIP
                        </a>
                    </div>
                    <div class="cm-toolbar-right">
                        <input type="text" id="cm-search" class="regular-text" placeholder="Buscar por nome, matrícula, cargo ou CNH...">
                        <select id="cm-filter-secretaria">
                            <option value="">Todas as secretarias</option>
                            <?php foreach ($secretarias as $sec) : ?>
                                <option value="<?php echo esc_attr($sec); ?>"><?php echo esc_html($sec); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="button" class="button" id="cm-btn-search">Pesquisar</button>
                        <button type="button" class="button" id="cm-btn-clear">Limpar</button>
                    </div>
                </div>
                <div id="cm-notice"></div>
                <div id="cm-tabela"><p>Carregando...</p></div>
            <?php endif; ?>
        </div>
        <?php
    }

    private function render_view($item, $list_url) {
        $status = sanitize_key((string) ($item['status'] ?? 'pendente'));
        $status_label = Cadastro_Motorista_DB::status_label($status);
        $fields = array(
            'Data do cadastro'      => $this->db->format_date_br($item['data_cadastro'] ?? ''),
            'Matrícula'             => $item['matricula'] ?? '',
            'Nome completo'         => $item['nome_completo'] ?? '',
            'Vínculo funcional'     => $item['vinculo_funcional'] ?? '',
            'Secretaria'            => $item['secretaria'] ?? '',
            'Cargo'                 => $item['cargo'] ?? '',
            'Telefone'              => $item['telefone'] ?? '',
            'Nº registro CNH'       => $item['numero_cnh'] ?? '',
            'Categoria CNH'         => $item['categoria_cnh'] ?? '',
            'Vencimento CNH'        => $this->db->format_date_br($item['vencimento_cnh'] ?? ''),
        );
        $edit_url = admin_url('admin.php?page=cadastro-motorista&action=edit&id=' . (int) $item['id']);
        ?>
        <div class="cm-view-card">
            <div class="cm-view-header">
                <h2><?php echo esc_html($item['nome_completo'] ?? ''); ?></h2>
                <div class="cm-view-actions">
                    <a class="button button-primary" href="<?php echo esc_url($edit_url); ?>">Editar</a>
                    <a class="button" href="<?php echo esc_url($list_url); ?>">Voltar</a>
                </div>
            </div>
            <table class="widefat striped fixed cm-view-table">
                <tbody>
                    <?php foreach ($fields as $label => $value) : ?>
                        <tr>
                            <th style="width:220px;"><?php echo esc_html($label); ?></th>
                            <td><?php echo esc_html((string) $value); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr>
                        <th>Status</th>
                        <td><span class="cm-status cm-status-<?php echo esc_attr($status); ?>"><?php echo esc_html($status_label); ?></span></td>
                    </tr>
                    <tr>
                        <th>Cópia da CNH</th>
                        <td><?php echo $this->render_file_link((int) ($item['copia_cnh_id'] ?? 0)); ?></td>
                    </tr>
                    <tr>
                        <th>Anexo I</th>
                        <td><?php echo $this->render_file_link((int) ($item['anexo_1_id'] ?? 0)); ?></td>
                    </tr>
                    <tr>
                        <th>Anexo II</th>
                        <td><?php echo $this->render_file_link((int) ($item['anexo_2_id'] ?? 0)); ?></td>
                    </tr>
                    <tr>
                        <th>Anexo III</th>
                        <td><?php echo $this->render_file_link((int) ($item['anexo_3_id'] ?? 0)); ?></td>
                    </tr>
                    <?php if (!empty($item['observacoes'])) : ?>
                    <tr>
                        <th>Observações</th>
                        <td><?php echo nl2br(esc_html((string) $item['observacoes'])); ?></td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php
    }

    private function render_file_link($attachment_id) {
        $url = Cadastro_Motorista_DB::get_attachment_link($attachment_id);
        if (!$url) {
            return '<span class="cm-muted">â€”</span>';
        }
        $name = Cadastro_Motorista_DB::get_attachment_name($attachment_id);
        return '<a href="' . esc_url($url) . '" target="_blank" rel="noopener noreferrer">' . esc_html($name ?: 'Abrir arquivo') . '</a>';
    }

    private function render_form($editing, $vinculos, $secretarias, $categorias, $statuses, $list_url) {
        $is_edit = !empty($editing);
        $val = function ($key, $default = '') use ($editing) {
            if (!$editing) return $default;
            return $editing[$key] ?? $default;
        };
        $data_cadastro = $is_edit ? $this->db->format_date_br($val('data_cadastro')) : wp_date('d/m/Y');
        $action_url = admin_url('admin-post.php');
        $current_status = sanitize_key((string) $val('status', 'pendente'));
        if ($current_status === 'ativo' || $current_status === '') {
            $current_status = 'pendente';
        }
        ?>
        <div class="cm-form-card">
            <div class="cm-form-card-header">
                <div>
                    <h2><?php echo $is_edit ? 'Editar cadastro' : 'Novo cadastro'; ?></h2>
                    <p class="description">Preencha os dados funcionais, informações da CNH e documentação complementar.</p>
                </div>
            </div>

            <form method="post" action="<?php echo esc_url($action_url); ?>" enctype="multipart/form-data" class="cm-form">
                <input type="hidden" name="action" value="cm_salvar_motorista">
                <input type="hidden" name="id" value="<?php echo esc_attr((string) ($editing['id'] ?? 0)); ?>">
                <?php wp_nonce_field('cm_salvar_motorista'); ?>

                <div class="cm-section">
                    <div class="cm-section-title">
                        <span class="cm-section-num">01</span>
                        <span>Identificação do cadastro</span>
                    </div>
                    <div class="cm-grid cm-grid-3">
                        <div class="cm-field">
                            <label for="cm_data_cadastro">Data do cadastro <span class="req">*</span></label>
                            <input type="text" id="cm_data_cadastro" name="data_cadastro_display" value="<?php echo esc_attr($data_cadastro); ?>" readonly class="cm-input cm-input-readonly">
                            <p class="description">Preenchida automaticamente pelo sistema.</p>
                        </div>
                        <div class="cm-field">
                            <label for="cm_matricula">Matrícula <span class="req">*</span></label>
                            <input type="text" id="cm_matricula" name="matricula" value="<?php echo esc_attr((string) $val('matricula')); ?>" class="cm-input" required placeholder="Digite a matrícula">
                        </div>
                        <div class="cm-field">
                            <label for="cm_nome_completo">Nome completo <span class="req">*</span></label>
                            <input type="text" id="cm_nome_completo" name="nome_completo" value="<?php echo esc_attr((string) $val('nome_completo')); ?>" class="cm-input" required placeholder="Nome completo do motorista">
                        </div>
                        <div class="cm-field">
                            <label for="cm_status">Status do cadastro</label>
                            <select id="cm_status" name="status" class="cm-input">
                                <?php foreach ($statuses as $status_key => $status_label) : ?>
                                    <option value="<?php echo esc_attr($status_key); ?>" <?php selected($current_status, $status_key); ?>><?php echo esc_html($status_label); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="cm-section">
                    <div class="cm-section-title">
                        <span class="cm-section-num">02</span>
                        <span>Dados funcionais e de contato</span>
                    </div>
                    <div class="cm-grid cm-grid-2">
                        <div class="cm-field">
                            <label for="cm_vinculo_funcional">Vínculo funcional <span class="req">*</span></label>
                            <select id="cm_vinculo_funcional" name="vinculo_funcional" class="cm-input" required>
                                <option value="">Selecione...</option>
                                <?php foreach ($vinculos as $v) : ?>
                                    <option value="<?php echo esc_attr($v); ?>" <?php selected((string) $val('vinculo_funcional'), $v); ?>><?php echo esc_html($v); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="cm-field">
                            <label for="cm_secretaria">Secretaria <span class="req">*</span></label>
                            <select id="cm_secretaria" name="secretaria" class="cm-input" required>
                                <option value="">Selecione...</option>
                                <?php foreach ($secretarias as $s) : ?>
                                    <option value="<?php echo esc_attr($s); ?>" <?php selected((string) $val('secretaria'), $s); ?>><?php echo esc_html($s); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="cm-field">
                            <label for="cm_cargo">Cargo ocupado <span class="req">*</span></label>
                            <input type="text" id="cm_cargo" name="cargo" value="<?php echo esc_attr((string) $val('cargo')); ?>" class="cm-input" required placeholder="Digite o cargo">
                        </div>
                        <div class="cm-field">
                            <label for="cm_telefone">Telefone <span class="req">*</span></label>
                            <input type="text" id="cm_telefone" name="telefone" value="<?php echo esc_attr((string) $val('telefone')); ?>" class="cm-input" required placeholder="(00) 00000-0000">
                        </div>
                    </div>
                </div>

                <div class="cm-section">
                    <div class="cm-section-title">
                        <span class="cm-section-num">03</span>
                        <span>Informações da CNH</span>
                    </div>
                    <div class="cm-grid cm-grid-3">
                        <div class="cm-field">
                            <label for="cm_numero_cnh">Número de registro da CNH <span class="req">*</span></label>
                            <input type="text" id="cm_numero_cnh" name="numero_cnh" value="<?php echo esc_attr((string) $val('numero_cnh')); ?>" class="cm-input" required placeholder="Número de registro">
                        </div>
                        <div class="cm-field">
                            <label for="cm_categoria_cnh">Categoria <span class="req">*</span></label>
                            <select id="cm_categoria_cnh" name="categoria_cnh" class="cm-input" required>
                                <option value="">Selecione...</option>
                                <?php foreach ($categorias as $cat) : ?>
                                    <option value="<?php echo esc_attr($cat); ?>" <?php selected((string) $val('categoria_cnh'), $cat); ?>><?php echo esc_html($cat); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="cm-field">
                            <label for="cm_vencimento_cnh">Vencimento <span class="req">*</span></label>
                            <input type="date" id="cm_vencimento_cnh" name="vencimento_cnh" value="<?php echo esc_attr((string) $val('vencimento_cnh')); ?>" class="cm-input" required>
                        </div>
                    </div>
                    <div class="cm-grid cm-grid-1" style="margin-top:16px;">
                        <div class="cm-field">
                            <label for="cm_copia_cnh">Cópia digitalizada da CNH <span class="req">*</span></label>
                            <?php $cnh_url = Cadastro_Motorista_DB::get_attachment_link((int) $val('copia_cnh_id')); ?>
                            <?php if ($cnh_url) : ?>
                                <div class="cm-current-file">Arquivo atual: <a href="<?php echo esc_url($cnh_url); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html(Cadastro_Motorista_DB::get_attachment_name((int) $val('copia_cnh_id')) ?: 'Abrir arquivo'); ?></a></div>
                            <?php endif; ?>
                            <input type="file" id="cm_copia_cnh" name="copia_cnh" class="cm-input-file" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" <?php echo $is_edit && $cnh_url ? '' : 'required'; ?>>
                            <p class="description">PDF, JPG ou PNG (máx. 5MB).<?php echo $is_edit ? ' Envie outro arquivo apenas se quiser substituir.' : ''; ?></p>
                        </div>
                    </div>
                </div>

                <div class="cm-section">
                    <div class="cm-section-title">
                        <span class="cm-section-num">04</span>
                        <span>Documentação complementar</span>
                    </div>
                    <div class="cm-grid cm-grid-3">
                        <?php
                        $anexos = array(
                            'anexo_1' => 'Anexo I',
                            'anexo_2' => 'Anexo II',
                            'anexo_3' => 'Anexo III',
                        );
                        foreach ($anexos as $key => $label) :
                            $aid = (int) $val($key . '_id');
                            $aurl = Cadastro_Motorista_DB::get_attachment_link($aid);
                        ?>
                        <div class="cm-field">
                            <label for="cm_<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?> <span class="cm-optional">Opcional</span></label>
                            <?php if ($aurl) : ?>
                                <div class="cm-current-file">Atual: <a href="<?php echo esc_url($aurl); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html(Cadastro_Motorista_DB::get_attachment_name($aid) ?: 'Abrir'); ?></a></div>
                                <label class="cm-remove-file"><input type="checkbox" name="remove_<?php echo esc_attr($key); ?>" value="1"> Remover arquivo atual</label>
                            <?php endif; ?>
                            <input type="file" id="cm_<?php echo esc_attr($key); ?>" name="<?php echo esc_attr($key); ?>" class="cm-input-file" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png">
                            <p class="description">Selecionar documento</p>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="cm-form-actions">
                    <a href="<?php echo esc_url($list_url); ?>" class="button button-secondary">Cancelar</a>
                    <button type="submit" class="button button-primary">Salvar cadastro</button>
                </div>
            </form>
        </div>
        <?php
    }

    public function handle_save() {
        if (!current_user_can('manage_options')) {
            wp_die('Sem permissão.');
        }
        check_admin_referer('cm_salvar_motorista');

        $id = isset($_POST['id']) ? absint($_POST['id']) : 0;
        $is_edit = $id > 0;

        $data = array(
            'matricula'         => $_POST['matricula'] ?? '',
            'nome_completo'     => $_POST['nome_completo'] ?? '',
            'vinculo_funcional' => $_POST['vinculo_funcional'] ?? '',
            'secretaria'        => $_POST['secretaria'] ?? '',
            'cargo'             => $_POST['cargo'] ?? '',
            'telefone'          => $_POST['telefone'] ?? '',
            'numero_cnh'        => $_POST['numero_cnh'] ?? '',
            'categoria_cnh'     => $_POST['categoria_cnh'] ?? '',
            'vencimento_cnh'    => $_POST['vencimento_cnh'] ?? '',
            'status'            => $_POST['status'] ?? 'pendente',
        );

        // Uploads
        $file_keys = array('copia_cnh', 'anexo_1', 'anexo_2', 'anexo_3');
        foreach ($file_keys as $fk) {
            $uploaded = $this->db->handle_upload($fk);
            if (is_wp_error($uploaded)) {
                $this->redirect_with_notice('error', $uploaded->get_error_message(), $id);
            }
            if ($uploaded > 0) {
                $data[$fk . '_id'] = $uploaded;
            }
        }

        // Remoções explícitas (anexos opcionais)
        foreach (array('anexo_1', 'anexo_2', 'anexo_3') as $fk) {
            if (!empty($_POST['remove_' . $fk]) && empty($data[$fk . '_id'])) {
                $data[$fk . '_id'] = 0;
            }
        }

        if ($is_edit) {
            $result = $this->db->update($id, $data);
            if (is_wp_error($result)) {
                $this->redirect_with_notice('error', $result->get_error_message(), $id);
            }
            $this->redirect_with_notice('updated', '', $id);
        } else {
            $result = $this->db->insert($data);
            if (is_wp_error($result)) {
                $this->redirect_with_notice('error', $result->get_error_message(), 0);
            }
            wp_safe_redirect(admin_url('admin.php?page=cadastro-motorista&cm_notice=saved'));
            exit;
        }
    }

    private function redirect_with_notice($type, $msg, $id = 0) {
        $url = admin_url('admin.php?page=cadastro-motorista');
        $args = array('cm_notice' => $type);
        if ($msg) {
            $args['cm_msg'] = rawurlencode($msg);
        }
        if ($type === 'error' && $id > 0) {
            $url = admin_url('admin.php?page=cadastro-motorista&action=edit&id=' . (int) $id);
        } elseif ($type === 'error' && $id === 0) {
            $url = admin_url('admin.php?page=cadastro-motorista&action=new');
        } elseif ($type === 'updated' && $id > 0) {
            $url = admin_url('admin.php?page=cadastro-motorista&action=edit&id=' . (int) $id);
        }
        wp_safe_redirect(add_query_arg($args, $url));
        exit;
    }

    public function ajax_list() {
        check_ajax_referer('cadastro_motorista_admin', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'Permissão negada.'));
        }

        $page = isset($_POST['page']) ? max(1, absint($_POST['page'])) : 1;
        $search = isset($_POST['search']) ? sanitize_text_field(wp_unslash($_POST['search'])) : '';
        $secretaria = isset($_POST['secretaria']) ? sanitize_text_field(wp_unslash($_POST['secretaria'])) : '';

        $result = $this->db->list(array(
            'page'       => $page,
            'per_page'   => 20,
            'search'     => $search,
            'secretaria' => $secretaria,
        ));

        $items = $result['items'];
        $total = $result['total'];
        $pages = $result['pages'];
        $current_page = $result['current_page'];
        $db = $this->db;

        ob_start();
        include CADASTRO_MOTORISTA_PLUGIN_DIR . 'templates/admin-tabela.php';
        $html = ob_get_clean();

        wp_send_json_success(array('html' => $html));
    }

    public function ajax_delete() {
        check_ajax_referer('cadastro_motorista_admin', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'Permissão negada.'));
        }
        $id = isset($_POST['id']) ? absint($_POST['id']) : 0;
        if ($id <= 0) {
            wp_send_json_error(array('message' => 'Registro inválido.'));
        }
        $ok = $this->db->delete($id);
        if (!$ok) {
            wp_send_json_error(array('message' => 'Erro ao excluir o cadastro.'));
        }
        wp_send_json_success(array('message' => 'Cadastro excluído com sucesso.'));
    }

    public function export_csv() {
        if (!current_user_can('manage_options')) {
            wp_die('Sem permissão para exportar.', 403);
        }
        check_admin_referer('cm_exportar_csv');

        $rows = $this->db->list(array('page' => 1, 'per_page' => 10000));
        $items = $rows['items'];

        $filename = 'motoristas-' . gmdate('Y-m-d') . '.csv';
        nocache_headers();
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename=' . $filename);

        $out = fopen('php://output', 'w');
        fprintf($out, "\xEF\xBB\xBF"); // BOM for Excel
        fputcsv($out, array('ID', 'Data cadastro', 'Matrícula', 'Nome completo', 'Vínculo', 'Secretaria', 'Cargo', 'Telefone', 'Nº CNH', 'Categoria', 'Vencimento CNH', 'Status'), ';');
        foreach ($items as $r) {
            fputcsv($out, array(
                $r['id'],
                $this->db->format_date_br($r['data_cadastro'] ?? ''),
                $r['matricula'],
                $r['nome_completo'],
                $r['vinculo_funcional'],
                $r['secretaria'],
                $r['cargo'],
                $r['telefone'],
                $r['numero_cnh'],
                $r['categoria_cnh'],
                $this->db->format_date_br($r['vencimento_cnh'] ?? ''),
                $r['status'],
            ), ';');
        }
        fclose($out);
        exit;
    }

    public function export_pdf() {
        if (!current_user_can('manage_options')) {
            wp_die('Sem permissão para exportar.', 403);
        }
        check_admin_referer('cm_exportar_pdf');

        $rows = $this->db->list(array('page' => 1, 'per_page' => 10000));
        $items = $rows['items'];
        $total = count($items);
        $title = 'Cadastro de Motoristas';
        $generated = wp_date('d/m/Y H:i');
        ?>
        <!doctype html>
        <html lang="pt-BR">
        <head>
            <meta charset="utf-8">
            <title><?php echo esc_html($title); ?></title>
            <style>
                body { font-family: Arial, sans-serif; margin: 24px; color: #111; }
                h1 { margin: 0 0 4px; font-size: 22px; }
                .meta { margin: 0 0 16px; color: #555; font-size: 12px; }
                table { width: 100%; border-collapse: collapse; table-layout: fixed; font-size: 11px; }
                th, td { border: 1px solid #999; padding: 6px 6px; vertical-align: top; word-wrap: break-word; }
                th { background: #f2f2f2; text-align: left; }
                .status-aprovado { color: #1a7f37; font-weight: 700; }
                .status-reprovado { color: #c62828; font-weight: 700; }
                .status-pendente { color: #8a6100; font-weight: 700; }
                .actions { margin-top: 16px; }
                .actions button { padding: 8px 14px; font-size: 14px; cursor: pointer; }
                @page { size: A4 landscape; margin: 12mm; }
                @media print { .actions { display: none; } body { margin: 0; } }
            </style>
        </head>
        <body>
            <h1><?php echo esc_html($title); ?></h1>
            <p class="meta">Gerado em: <?php echo esc_html($generated); ?> | Total: <?php echo esc_html((string) $total); ?></p>
            <table>
                <thead>
                    <tr>
                        <th style="width:7%">Data</th>
                        <th style="width:7%">Matrícula</th>
                        <th style="width:16%">Nome</th>
                        <th style="width:14%">Secretaria</th>
                        <th style="width:10%">Cargo</th>
                        <th style="width:9%">Telefone</th>
                        <th style="width:8%">CNH</th>
                        <th style="width:5%">Cat.</th>
                        <th style="width:8%">Venc. CNH</th>
                        <th style="width:8%">Vínculo</th>
                        <th style="width:8%">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($items)) : ?>
                        <tr><td colspan="11">Nenhum cadastro encontrado.</td></tr>
                    <?php else : ?>
                        <?php foreach ($items as $r) : ?>
                            <?php
                                $status = sanitize_key((string) ($r['status'] ?? 'pendente'));
                                $status_label = Cadastro_Motorista_DB::status_label($status);
                                $status_class = 'status-' . $status;
                            ?>
                            <tr>
                                <td><?php echo esc_html($this->db->format_date_br($r['data_cadastro'] ?? '')); ?></td>
                                <td><?php echo esc_html((string) ($r['matricula'] ?? '')); ?></td>
                                <td><?php echo esc_html((string) ($r['nome_completo'] ?? '')); ?></td>
                                <td><?php echo esc_html((string) ($r['secretaria'] ?? '')); ?></td>
                                <td><?php echo esc_html((string) ($r['cargo'] ?? '')); ?></td>
                                <td><?php echo esc_html((string) ($r['telefone'] ?? '')); ?></td>
                                <td><?php echo esc_html((string) ($r['numero_cnh'] ?? '')); ?></td>
                                <td><?php echo esc_html((string) ($r['categoria_cnh'] ?? '')); ?></td>
                                <td><?php echo esc_html($this->db->format_date_br($r['vencimento_cnh'] ?? '')); ?></td>
                                <td><?php echo esc_html((string) ($r['vinculo_funcional'] ?? '')); ?></td>
                                <td class="<?php echo esc_attr($status_class); ?>"><?php echo esc_html($status_label); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
            <div class="actions">
                <button onclick="window.print()">Salvar / Imprimir em PDF</button>
            </div>
            <script>window.onload = function(){ window.print(); };</script>
        </body>
        </html>
        <?php
        exit;
    }

    public function export_zip() {
        if (!current_user_can('manage_options')) {
            wp_die('Sem permissão para exportar.', 403);
        }
        check_admin_referer('cm_exportar_zip');

        if (!class_exists('ZipArchive')) {
            wp_die('A extensão ZipArchive não está disponível no servidor.');
        }

        $rows = $this->db->list(array('page' => 1, 'per_page' => 10000));
        $items = $rows['items'];

        $upload_dir = wp_upload_dir();
        $tmp = trailingslashit($upload_dir['basedir']) . 'cadastro-motoristas-' . wp_generate_password(8, false) . '.zip';

        $zip = new ZipArchive();
        if ($zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            wp_die('Não foi possível criar o arquivo ZIP.');
        }

        // CSV resumo
        $csv = fopen('php://temp', 'r+');
        fprintf($csv, "\xEF\xBB\xBF");
        fputcsv($csv, array('ID','Data cadastro','Matrícula','Nome completo','Vínculo','Secretaria','Cargo','Telefone','Nº CNH','Categoria','Vencimento CNH','Status'), ';');
        foreach ($items as $r) {
            fputcsv($csv, array(
                $r['id'],
                $this->db->format_date_br($r['data_cadastro'] ?? ''),
                $r['matricula'],
                $r['nome_completo'],
                $r['vinculo_funcional'],
                $r['secretaria'],
                $r['cargo'],
                $r['telefone'],
                $r['numero_cnh'],
                $r['categoria_cnh'],
                $this->db->format_date_br($r['vencimento_cnh'] ?? ''),
                Cadastro_Motorista_DB::status_label($r['status'] ?? 'pendente'),
            ), ';');
        }
        rewind($csv);
        $csv_content = stream_get_contents($csv);
        fclose($csv);
        $zip->addFromString('motoristas.csv', $csv_content);

        // Anexos
        foreach ($items as $r) {
            $id = (int) $r['id'];
            $base = sanitize_file_name(($r['matricula'] ?: 'sem-matricula') . '-' . ($r['nome_completo'] ?: 'motorista') . '-' . $id);
            $map = array(
                'copia_cnh_id' => 'cnh',
                'anexo_1_id'   => 'anexo-1',
                'anexo_2_id'   => 'anexo-2',
                'anexo_3_id'   => 'anexo-3',
            );
            foreach ($map as $field => $label) {
                $att_id = (int) ($r[$field] ?? 0);
                if ($att_id <= 0) continue;
                $file = get_attached_file($att_id);
                if ($file && file_exists($file)) {
                    $ext = pathinfo($file, PATHINFO_EXTENSION);
                    $name = $base . '/' . $label . ($ext ? '.' . $ext : '');
                    $zip->addFile($file, $name);
                }
            }
        }

        $zip->close();

        if (!file_exists($tmp)) {
            wp_die('Erro ao gerar o ZIP.');
        }

        $filename = 'motoristas-' . gmdate('Y-m-d') . '.zip';
        nocache_headers();
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename=' . $filename);
        header('Content-Length: ' . filesize($tmp));
        readfile($tmp);
        @unlink($tmp);
        exit;
    }

    private function render_config($list_url) {
        $vinculos = get_option('cadastro_motorista_vinculos', null);
        $secretarias = get_option('cadastro_motorista_secretarias', null);
        if (!is_array($vinculos)) $vinculos = Cadastro_Motorista_DB::get_vinculos();
        if (!is_array($secretarias)) $secretarias = Cadastro_Motorista_DB::get_secretarias();
        $vinculos_text = implode("\n", array_map('strval', $vinculos));
        $secretarias_text = implode("\n", array_map('strval', $secretarias));
        ?>
        <div class="cm-form-card" style="max-width:980px;">
            <div class="cm-form-card-header">
                <h2>Configurações</h2>
                <p class="description">Personalize as opções exibidas no formulário. Informe <strong>um item por linha</strong>.</p>
            </div>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="cm-form">
                <input type="hidden" name="action" value="cm_salvar_config">
                <?php wp_nonce_field('cm_salvar_config'); ?>

                <div class="cm-section">
                    <div class="cm-section-title">
                        <span class="cm-section-num">A</span>
                        <span>Vínculo funcional</span>
                    </div>
                    <div class="cm-field">
                        <label for="cm_cfg_vinculos">Opções de vínculo funcional (uma por linha)</label>
                        <textarea id="cm_cfg_vinculos" name="vinculos" rows="8" class="large-text code"><?php echo esc_textarea($vinculos_text); ?></textarea>
                    </div>
                </div>

                <div class="cm-section">
                    <div class="cm-section-title">
                        <span class="cm-section-num">B</span>
                        <span>Secretarias</span>
                    </div>
                    <div class="cm-field">
                        <label for="cm_cfg_secretarias">Opções de secretaria (uma por linha)</label>
                        <textarea id="cm_cfg_secretarias" name="secretarias" rows="14" class="large-text code"><?php echo esc_textarea($secretarias_text); ?></textarea>
                    </div>
                </div>

                <div class="cm-form-actions">
                    <a href="<?php echo esc_url($list_url); ?>" class="button button-secondary">Voltar</a>
                    <button type="submit" class="button button-primary">Salvar configurações</button>
                </div>
            </form>
        </div>
        <?php
    }

    public function handle_save_config() {
        if (!current_user_can('manage_options')) {
            wp_die('Sem permissão.');
        }
        check_admin_referer('cm_salvar_config');

        $vinculos_raw = isset($_POST['vinculos']) ? wp_unslash((string) $_POST['vinculos']) : '';
        $secretarias_raw = isset($_POST['secretarias']) ? wp_unslash((string) $_POST['secretarias']) : '';

        $vinculos = Cadastro_Motorista_DB::normalize_option_list(preg_split('/\r\n|\r|\n/', $vinculos_raw));
        $secretarias = Cadastro_Motorista_DB::normalize_option_list(preg_split('/\r\n|\r|\n/', $secretarias_raw));

        update_option('cadastro_motorista_vinculos', $vinculos);
        update_option('cadastro_motorista_secretarias', $secretarias);

        wp_safe_redirect(admin_url('admin.php?page=cadastro-motorista&action=config&cm_notice=config_saved'));
        exit;
    }
}

