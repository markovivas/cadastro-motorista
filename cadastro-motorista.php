<?php
/**
 * Plugin Name: Cadastro de Motorista
 * Description: Cadastro e gestão de motoristas com dados funcionais, CNH e documentação. Shortcode: [cadastro_motorista]
 * Version: 1.0.0
 * Author: Marco Antonio Vivas
 * Text Domain: cadastro-motorista
 */

defined('ABSPATH') || exit;

define('CADASTRO_MOTORISTA_VERSION', '1.0.0');
define('CADASTRO_MOTORISTA_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('CADASTRO_MOTORISTA_PLUGIN_URL', plugin_dir_url(__FILE__));

require_once CADASTRO_MOTORISTA_PLUGIN_DIR . 'includes/class-cadastro-motorista-db.php';
require_once CADASTRO_MOTORISTA_PLUGIN_DIR . 'includes/class-cadastro-motorista-admin.php';
require_once CADASTRO_MOTORISTA_PLUGIN_DIR . 'includes/class-cadastro-motorista-frontend.php';

class Cadastro_Motorista {
    private static $instance = null;
    public $db;
    public $admin;
    public $frontend;

    private function __construct() {
        $this->db       = new Cadastro_Motorista_DB();
        $this->admin    = new Cadastro_Motorista_Admin($this->db);
        $this->frontend = new Cadastro_Motorista_Frontend($this->db);

        add_action('plugins_loaded', array($this, 'load_textdomain'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_assets'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
        register_activation_hook(__FILE__, array($this->db, 'create_table'));
    }

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function load_textdomain() {
        load_plugin_textdomain('cadastro-motorista', false, dirname(plugin_basename(__FILE__)) . '/languages/');
    }

    public function enqueue_assets() {
        global $post;
        if (is_singular() && $post instanceof WP_Post && has_shortcode($post->post_content, 'cadastro_motorista')) {
            $this->frontend->enqueue_assets();
        }
    }

    public function enqueue_admin_assets($hook) {
        if (strpos((string) $hook, 'cadastro-motorista') === false) {
            return;
        }
        wp_enqueue_style(
            'cadastro-motorista-admin-css',
            CADASTRO_MOTORISTA_PLUGIN_URL . 'assets/css/admin-cadastro-motorista.css',
            array(),
            CADASTRO_MOTORISTA_VERSION
        );
        wp_enqueue_script(
            'cadastro-motorista-admin-js',
            CADASTRO_MOTORISTA_PLUGIN_URL . 'assets/js/admin-cadastro-motorista.js',
            array('jquery'),
            CADASTRO_MOTORISTA_VERSION,
            true
        );
        wp_localize_script('cadastro-motorista-admin-js', 'cadastroMotoristaAdmin', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce'   => wp_create_nonce('cadastro_motorista_admin'),
        ));
    }
}

Cadastro_Motorista::get_instance();
