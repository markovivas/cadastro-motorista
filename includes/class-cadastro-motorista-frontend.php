<?php
defined('ABSPATH') || exit;

class Cadastro_Motorista_Frontend {
    private $db;

    public function __construct($db) {
        $this->db = $db;
        add_shortcode('cadastro_motorista', array($this, 'render_shortcode'));
        add_action('wp_ajax_cm_front_salvar', array($this, 'ajax_save'));
    }

    public function enqueue_assets() {
        if (!wp_style_is('cadastro-motorista-css', 'enqueued')) {
            wp_enqueue_style(
                'cadastro-motorista-css',
                CADASTRO_MOTORISTA_PLUGIN_URL . 'assets/css/cadastro-motorista.css',
                array(),
                CADASTRO_MOTORISTA_VERSION
            );
        }
        if (!wp_script_is('cadastro-motorista-js', 'enqueued')) {
            wp_enqueue_script(
                'cadastro-motorista-js',
                CADASTRO_MOTORISTA_PLUGIN_URL . 'assets/js/cadastro-motorista.js',
                array(),
                CADASTRO_MOTORISTA_VERSION,
                true
            );
            wp_localize_script('cadastro-motorista-js', 'cadastroMotorista', array(
                'ajaxurl' => admin_url('admin-ajax.php'),
                'nonce'   => wp_create_nonce('cadastro_motorista_front'),
            ));
        }
    }

    public function render_shortcode($atts = array()) {
        $this->enqueue_assets();

        if (!is_user_logged_in()) {
            return '<div class="cm-notice cm-notice-error">Faça login para acessar o cadastro de motorista.</div>';
        }

        $user = wp_get_current_user();
        $defaults = array(
            'data_cadastro'  => wp_date('d/m/Y'),
            'matricula'      => $user->user_login,
            'nome_completo'  => $user->display_name ?: trim($user->first_name . ' ' . $user->last_name),
        );

        $vinculos    = Cadastro_Motorista_DB::get_vinculos();
        $secretarias = Cadastro_Motorista_DB::get_secretarias();
        $categorias  = Cadastro_Motorista_DB::get_categorias_cnh();

        ob_start();
        include CADASTRO_MOTORISTA_PLUGIN_DIR . 'templates/form-cadastro.php';
        return ob_get_clean();
    }

    public function ajax_save() {
        check_ajax_referer('cadastro_motorista_front', 'nonce');

        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => 'Você precisa estar logado para enviar o cadastro.'));
        }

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
            'observacoes'       => $_POST['observacoes'] ?? '',
        );

        // Uploads
        foreach (array('copia_cnh', 'anexo_1', 'anexo_2', 'anexo_3') as $fk) {
            $uploaded = $this->db->handle_upload($fk);
            if (is_wp_error($uploaded)) {
                wp_send_json_error(array('message' => $uploaded->get_error_message()));
            }
            if ($uploaded > 0) {
                $data[$fk . '_id'] = $uploaded;
            }
        }

        $result = $this->db->insert($data);
        if (is_wp_error($result)) {
            wp_send_json_error(array('message' => $result->get_error_message()));
        }

        wp_send_json_success(array(
            'message' => 'Cadastro realizado com sucesso! Seus dados foram enviados.',
            'id'      => (int) $result,
        ));
    }
}
