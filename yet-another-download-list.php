<?php
/**
 * Plugin Name: Yet Another Download List
 * Description: Profesyonel, Sıfır Çöp Kayıt, Modern Temalı Dosya Yöneticisi.
 * Version: 1.1.0
 * Text Domain: yet-another-download-list
 */

defined('ABSPATH') || exit;

define('YADL_VERSION', '1.1.0');
define('YADL_PATH', plugin_dir_path(__FILE__));
define('YADL_URL', plugin_dir_url(__FILE__));

class Yet_Another_Download_List {
    private static $instance = null;
    public static function get_instance() {
        if (null === self::$instance) self::$instance = new self();
        return self::$instance;
    }

    private function __construct() {
        $this->load_modules();
        add_action('plugins_loaded', array($this, 'load_textdomain'));
    }

    private function load_modules() {
        require_once YADL_PATH . 'includes/class-yadl-helper.php';
        require_once YADL_PATH . 'includes/class-yadl-cpt.php';
        require_once YADL_PATH . 'public/class-yadl-shortcode.php';
        if (is_admin()) {
            require_once YADL_PATH . 'admin/class-yadl-admin.php';
            require_once YADL_PATH . 'admin/class-yadl-settings.php';
        }
    }

    public function load_textdomain() {
        load_plugin_textdomain('yet-another-download-list', false, dirname(plugin_basename(__FILE__)) . '/languages');
    }
}
function yadl_init() { return Yet_Another_Download_List::get_instance(); }
add_action('plugins_loaded', 'yadl_init');

register_activation_hook(__FILE__, 'yadl_activate');
function yadl_activate() {
    require_once YADL_PATH . 'includes/class-yadl-cpt.php';
    YADL_CPT::register_post_type();
    YADL_CPT::register_taxonomy();
    flush_rewrite_rules();
}