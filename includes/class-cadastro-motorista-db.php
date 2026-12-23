<?php
defined('ABSPATH') || exit;

class Cadastro_Motorista_DB {
    const DB_VERSION = '1.0.0';
    const TABLE = 'cadastro_motoristas';

    private $table_name;

    public function __construct() {
        global $wpdb;
        $this->table_name = $wpdb->prefix . self::TABLE;
        $this->maybe_create_table();
    }

    public function get_table_name() {
        return $this->table_name;
    }

    private function maybe_create_table() {
        if (get_option('cadastro_motorista_db_version') !== self::DB_VERSION) {
            $this->create_table();
        }
    }

    public function create_table() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE {$this->table_name} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            data_cadastro date NOT NULL,
            matricula varchar(60) NOT NULL DEFAULT '',
            nome_completo varchar(191) NOT NULL DEFAULT '',
            vinculo_funcional varchar(120) NOT NULL DEFAULT '',
            secretaria varchar(191) NOT NULL DEFAULT '',
            cargo varchar(191) NOT NULL DEFAULT '',
            telefone varchar(40) NOT NULL DEFAULT '',
            numero_cnh varchar(40) NOT NULL DEFAULT '',
            categoria_cnh varchar(20) NOT NULL DEFAULT '',
            vencimento_cnh date NULL,
            copia_cnh_id bigint(20) unsigned NOT NULL DEFAULT 0,
            anexo_1_id bigint(20) unsigned NOT NULL DEFAULT 0,
            anexo_2_id bigint(20) unsigned NOT NULL DEFAULT 0,
            anexo_3_id bigint(20) unsigned NOT NULL DEFAULT 0,
            user_id bigint(20) unsigned NOT NULL DEFAULT 0,
            status varchar(30) NOT NULL DEFAULT 'ativo',
            observacoes text NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY idx_matricula (matricula),
            KEY idx_nome (nome_completo),
            KEY idx_secretaria (secretaria),
            KEY idx_vencimento (vencimento_cnh),
            KEY idx_user_id (user_id)
        ) {$charset_collate};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
        update_option('cadastro_motorista_db_version', self::DB_VERSION);
    }

    public static function get_vinculos() {
        $defaults = array(
            'Efetivo',
            'Comissionado',
            'Contratado',
            'Terceirizado',
            'Estagiário',
            'Outro',
        );
        $saved = get_option('cadastro_motorista_vinculos', null);
        $vinculos = is_array($saved) ? self::normalize_option_list($saved) : $defaults;
        if (empty($vinculos)) {
            $vinculos = $defaults;
        }
        return apply_filters('cadastro_motorista_vinculos', $vinculos);
    }

    public static function get_secretarias() {
        $defaults = array(
            'Gabinete do Prefeito',
            'SARH - Superintendência de Administração e Recursos Humanos',
            'SEFIN - Secretaria Municipal de Finanças',
            'SEPLAN - Secretaria Municipal de Planejamento',
            'SEDUC - Secretaria Municipal de Educação',
            'SEMS - Secretaria Municipal de Saúde',
            'SEMOSP - Secretaria Municipal de Obras e Serviços Públicos',
            'SEMAP - Secretaria Municipal de Agricultura e Pecuária',
            'SEDEC - Secretaria Municipal de Desenvolvimento Econômico',
            'SEDESO - Secretaria Municipal de Desenvolvimento Social',
            'SEMMADA - Secretaria Municipal de Meio Ambiente e Defesa Animal',
            'SEMOB - Secretaria Municipal de Mobilidade',
            'SEGOV - Secretaria Municipal de Governo',
            'SECOM - Secretaria Municipal de Comunicação',
            'SELTC - Secretaria Municipal de Licitações e Contratos',
            'SEMCI - Secretaria Municipal de Cultura e Igualdade',
            'SESP - Secretaria Municipal de Esporte',
            'Outra',
        );
        $saved = get_option('cadastro_motorista_secretarias', null);
        $secretarias = is_array($saved) ? self::normalize_option_list($saved) : $defaults;
        if (empty($secretarias)) {
            $secretarias = $defaults;
        }
        return apply_filters('cadastro_motorista_secretarias', $secretarias);
    }

    public static function normalize_option_list($items) {
        $out = array();
        foreach ((array) $items as $item) {
            $item = sanitize_text_field(wp_unslash((string) $item));
            $item = trim($item);
            if ($item === '') {
                continue;
            }
            $out[$item] = $item;
        }
        return array_values($out);
    }

    public static function get_statuses() {
        return array(
            'pendente'  => 'Pendente',
            'aprovado'  => 'Aprovado',
            'reprovado' => 'Reprovado',
        );
    }

    public static function status_label($status) {
        $statuses = self::get_statuses();
        $status = sanitize_key((string) $status);
        if (isset($statuses[$status])) {
            return $statuses[$status];
        }
        if ($status === 'ativo') {
            return 'Pendente';
        }
        return ucfirst($status ?: 'Pendente');
    }

    public static function get_categorias_cnh() {
        return array('ACC', 'A', 'B', 'AB', 'AC', 'AD', 'AE', 'C', 'D', 'E');
    }

    public function sanitize_text($value) {
        return sanitize_text_field(wp_unslash((string) $value));
    }

    public function sanitize_date($value) {
        $value = $this->sanitize_text($value);
        if ($value === '') {
            return '';
        }
        if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $value, $m)) {
            $value = $m[3] . '-' . $m[2] . '-' . $m[1];
        }
        $dt = DateTime::createFromFormat('Y-m-d', $value);
        if ($dt && $dt->format('Y-m-d') === $value) {
            return $value;
        }
        return '';
    }

    public function format_date_br($value) {
        if (empty($value) || $value === '0000-00-00') {
            return '';
        }
        $dt = DateTime::createFromFormat('Y-m-d', substr((string) $value, 0, 10));
        return $dt ? $dt->format('d/m/Y') : '';
    }

    public function insert($data) {
        global $wpdb;
        $row = $this->prepare_row($data, true);
        if (is_wp_error($row)) {
            return $row;
        }
        $ok = $wpdb->insert($this->table_name, $row, $this->formats_for_row($row));
        if ($ok === false) {
            return new WP_Error('db_insert_error', 'Erro ao salvar o cadastro.');
        }
        return (int) $wpdb->insert_id;
    }

    public function update($id, $data) {
        global $wpdb;
        $id = (int) $id;
        if ($id <= 0) {
            return new WP_Error('invalid_id', 'Registro inválido.');
        }
        $current = $this->get($id);
        if (!$current) {
            return new WP_Error('not_found', 'Cadastro não encontrado.');
        }
        $row = $this->prepare_row($data, false, $current);
        if (is_wp_error($row)) {
            return $row;
        }
        $ok = $wpdb->update($this->table_name, $row, array('id' => $id), $this->formats_for_row($row), array('%d'));
        if ($ok === false) {
            return new WP_Error('db_update_error', 'Erro ao atualizar o cadastro.');
        }
        return true;
    }

    public function delete($id) {
        global $wpdb;
        $id = (int) $id;
        if ($id <= 0) {
            return false;
        }
        $row = $this->get($id);
        if ($row) {
            foreach (array('copia_cnh_id', 'anexo_1_id', 'anexo_2_id', 'anexo_3_id') as $file_key) {
                $att_id = (int) ($row[$file_key] ?? 0);
                if ($att_id > 0) {
                    wp_delete_attachment($att_id, true);
                }
            }
        }
        $deleted = $wpdb->delete($this->table_name, array('id' => $id), array('%d'));
        return $deleted !== false;
    }

    public function get($id) {
        global $wpdb;
        $id = (int) $id;
        if ($id <= 0) {
            return null;
        }
        $sql = $wpdb->prepare("SELECT * FROM {$this->table_name} WHERE id = %d LIMIT 1", $id);
        $row = $wpdb->get_row($sql, ARRAY_A);
        return $row ?: null;
    }

    public function list($args = array()) {
        global $wpdb;

        $page       = max(1, (int) ($args['page'] ?? 1));
        $per_page   = max(1, min(100, (int) ($args['per_page'] ?? 20)));
        $offset     = ($page - 1) * $per_page;
        $search     = trim((string) ($args['search'] ?? ''));
        $secretaria = trim((string) ($args['secretaria'] ?? ''));

        $where = array('1=1');
        $params = array();

        if ($search !== '') {
            $like = '%' . $wpdb->esc_like($search) . '%';
            $where[] = '(nome_completo LIKE %s OR matricula LIKE %s OR cargo LIKE %s OR numero_cnh LIKE %s OR telefone LIKE %s)';
            array_push($params, $like, $like, $like, $like, $like);
        }
        if ($secretaria !== '') {
            $where[] = 'secretaria = %s';
            $params[] = $secretaria;
        }

        $where_sql = implode(' AND ', $where);

        $count_sql = "SELECT COUNT(*) FROM {$this->table_name} WHERE {$where_sql}";
        $total = (int) ($params ? $wpdb->get_var($wpdb->prepare($count_sql, $params)) : $wpdb->get_var($count_sql));

        $sql = "SELECT * FROM {$this->table_name} WHERE {$where_sql} ORDER BY created_at DESC LIMIT %d OFFSET %d";
        $query_params = array_merge($params, array($per_page, $offset));
        $rows = $wpdb->get_results($wpdb->prepare($sql, $query_params), ARRAY_A);

        $pages = max(1, (int) ceil($total / $per_page));
        return array(
            'items'        => is_array($rows) ? $rows : array(),
            'total'        => $total,
            'pages'        => $pages,
            'current_page' => min($page, $pages),
            'per_page'     => $per_page,
        );
    }

    private function prepare_row($data, $is_new, $current = array()) {
        $get = function ($key, $default = '') use ($data, $current, $is_new) {
            if (array_key_exists($key, $data)) {
                return $data[$key];
            }
            if (!$is_new && array_key_exists($key, $current)) {
                return $current[$key];
            }
            return $default;
        };

        $data_cadastro = $is_new
            ? current_time('Y-m-d')
            : $this->sanitize_date($get('data_cadastro', $current['data_cadastro'] ?? ''));
        if ($data_cadastro === '') {
            $data_cadastro = current_time('Y-m-d');
        }

        $matricula  = $this->sanitize_text($get('matricula'));
        $nome       = $this->sanitize_text($get('nome_completo'));
        $vinculo    = $this->sanitize_text($get('vinculo_funcional'));
        $secretaria = $this->sanitize_text($get('secretaria'));
        $cargo      = $this->sanitize_text($get('cargo'));
        $telefone   = $this->sanitize_text($get('telefone'));
        $numero_cnh = $this->sanitize_text($get('numero_cnh'));
        $categoria  = strtoupper($this->sanitize_text($get('categoria_cnh')));
        $vencimento = $this->sanitize_date($get('vencimento_cnh'));

        $errors = array();
        if ($matricula === '') $errors[] = 'Matrícula é obrigatória.';
        if ($nome === '') $errors[] = 'Nome completo é obrigatório.';
        if ($vinculo === '') $errors[] = 'Vínculo funcional é obrigatório.';
        if ($secretaria === '') $errors[] = 'Secretaria é obrigatória.';
        if ($cargo === '') $errors[] = 'Cargo é obrigatório.';
        if ($telefone === '') $errors[] = 'Telefone é obrigatório.';
        if ($numero_cnh === '') $errors[] = 'Número de registro da CNH é obrigatório.';
        if ($categoria === '') $errors[] = 'Categoria da CNH é obrigatória.';
        if ($vencimento === '') $errors[] = 'Vencimento da CNH é obrigatório.';

        $valid_categorias = self::get_categorias_cnh();
        if ($categoria !== '' && !in_array($categoria, $valid_categorias, true)) {
            $errors[] = 'Categoria da CNH inválida.';
        }

        $cnh_id = $this->resolve_file_id($data, 'copia_cnh', $current);
        if ($is_new && $cnh_id <= 0) {
            $errors[] = 'A cópia digitalizada da CNH é obrigatória.';
        }
        if (!$is_new && $cnh_id <= 0 && !empty($current['copia_cnh_id'])) {
            $cnh_id = (int) $current['copia_cnh_id'];
        }
        if (!$is_new && $cnh_id <= 0) {
            $errors[] = 'A cópia digitalizada da CNH é obrigatória.';
        }

        if (!empty($errors)) {
            return new WP_Error('validation_error', implode(' ', $errors), array('errors' => $errors));
        }

        $status = sanitize_key((string) $get('status', $current['status'] ?? 'pendente'));
        $allowed_statuses = array_keys(self::get_statuses());
        if (!in_array($status, $allowed_statuses, true)) {
            $status = $is_new ? 'pendente' : sanitize_key((string) ($current['status'] ?? 'pendente'));
            if (!in_array($status, $allowed_statuses, true)) {
                $status = 'pendente';
            }
        }

        $row = array(
            'data_cadastro'     => $data_cadastro,
            'matricula'         => $matricula,
            'nome_completo'     => $nome,
            'vinculo_funcional' => $vinculo,
            'secretaria'        => $secretaria,
            'cargo'             => $cargo,
            'telefone'          => $telefone,
            'numero_cnh'        => $numero_cnh,
            'categoria_cnh'     => $categoria,
            'vencimento_cnh'    => $vencimento,
            'copia_cnh_id'      => (int) $cnh_id,
            'anexo_1_id'        => (int) $this->resolve_file_id($data, 'anexo_1', $current),
            'anexo_2_id'        => (int) $this->resolve_file_id($data, 'anexo_2', $current),
            'anexo_3_id'        => (int) $this->resolve_file_id($data, 'anexo_3', $current),
            'status'            => $status,
            'observacoes'       => sanitize_textarea_field(wp_unslash((string) $get('observacoes', $current['observacoes'] ?? ''))),
            'user_id'           => $is_new ? (int) get_current_user_id() : (int) ($current['user_id'] ?? 0),
        );

        return $row;
    }

    private function resolve_file_id($data, $key, $current = array()) {
        $id_key = $key . '_id';
        if (isset($data[$id_key]) && (int) $data[$id_key] > 0) {
            return (int) $data[$id_key];
        }
        if (array_key_exists($id_key, $data) && (int) $data[$id_key] === 0 && !$this->is_new_context($current)) {
            // explicit removal
            return 0;
        }
        if (!empty($current[$id_key])) {
            return (int) $current[$id_key];
        }
        return 0;
    }

    private function is_new_context($current) {
        return empty($current);
    }

    private function formats_for_row($row) {
        $map = array(
            'data_cadastro' => '%s',
            'matricula' => '%s',
            'nome_completo' => '%s',
            'vinculo_funcional' => '%s',
            'secretaria' => '%s',
            'cargo' => '%s',
            'telefone' => '%s',
            'numero_cnh' => '%s',
            'categoria_cnh' => '%s',
            'vencimento_cnh' => '%s',
            'copia_cnh_id' => '%d',
            'anexo_1_id' => '%d',
            'anexo_2_id' => '%d',
            'anexo_3_id' => '%d',
            'status' => '%s',
            'observacoes' => '%s',
            'user_id' => '%d',
        );
        $formats = array();
        foreach ($row as $key => $value) {
            $formats[] = $map[$key] ?? '%s';
        }
        return $formats;
    }

    public function handle_upload($file_key) {
        if (empty($_FILES[$file_key]) || !isset($_FILES[$file_key]['error'])) {
            return 0;
        }
        if ((int) $_FILES[$file_key]['error'] === UPLOAD_ERR_NO_FILE) {
            return 0;
        }
        if ((int) $_FILES[$file_key]['error'] !== UPLOAD_ERR_OK) {
            return new WP_Error('upload_error', 'Falha no envio do arquivo. Tente novamente.');
        }

        $file = $_FILES[$file_key];
        $max_size = 5 * 1024 * 1024; // 5MB
        if (!empty($file['size']) && (int) $file['size'] > $max_size) {
            return new WP_Error('upload_size', 'O arquivo excede o limite de 5MB.');
        }

        $allowed_mimes = array(
            'jpg|jpeg|jpe' => 'image/jpeg',
            'png'          => 'image/png',
            'pdf'          => 'application/pdf',
        );

        $check = wp_check_filetype_and_ext($file['tmp_name'], $file['name'], $allowed_mimes);
        if (empty($check['ext']) || empty($check['type'])) {
            return new WP_Error('upload_type', 'Tipo de arquivo inválido. Use PDF, JPG ou PNG.');
        }

        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';

        $attachment_id = media_handle_upload($file_key, 0);
        if (is_wp_error($attachment_id)) {
            return $attachment_id;
        }
        return (int) $attachment_id;
    }

    public static function get_attachment_link($attachment_id) {
        $attachment_id = (int) $attachment_id;
        if ($attachment_id <= 0) {
            return '';
        }
        return wp_get_attachment_url($attachment_id) ?: '';
    }

    public static function get_attachment_name($attachment_id) {
        $attachment_id = (int) $attachment_id;
        if ($attachment_id <= 0) {
            return '';
        }
        return basename((string) get_attached_file($attachment_id));
    }
}
