<?php
/**
 * Plugin Name: Yet Another Download List
 * Description: A modern, AJAX-powered file download manager with category filtering, live search, and multi-language support (Polylang/WPML).
 * Version: 1.0.6
 * Author: Fevka
 * Text Domain: yet-another-download-list
 * Domain Path: /languages
 */

defined('ABSPATH') || exit;

define('YADL_PATH', plugin_dir_path(__FILE__));
define('YADL_URL', plugin_dir_url(__FILE__));
define('YADL_VERSION', '1.0.6');

// Include Core Classes
require_once YADL_PATH . 'includes/class-yadl-helper.php';
require_once YADL_PATH . 'includes/class-yadl-cpt.php';
require_once YADL_PATH . 'admin/class-yadl-admin.php';
require_once YADL_PATH . 'admin/class-yadl-settings.php';
require_once YADL_PATH . 'public/class-yadl-shortcode.php';

class YADL_Main {
    public static function run() {
        add_action('plugins_loaded', array(__CLASS__, 'load_textdomain'));
        // YENİ: İndirme Takip Mekanizması
        add_action('init', array(__CLASS__, 'handle_download_tracking'));
    }

    public static function load_textdomain() {
        load_plugin_textdomain('yet-another-download-list', false, dirname(plugin_basename(__FILE__)) . '/languages');
    }

    /**
     * YENİ: İndirme Sayacı ve Yönlendirme
     * ?yadl_download_id=123 şeklindeki linkleri yakalar.
     */
    public static function handle_download_tracking() {
        if (isset($_GET['yadl_download_id']) && !empty($_GET['yadl_download_id'])) {
            $file_id = intval($_GET['yadl_download_id']);
            
            // Dosyanın URL'sini al
            $file_url = get_post_meta($file_id, '_yadl_file_url', true);

            if ($file_url) {
                // 1. Sayacı Artır
                $current_count = (int) get_post_meta($file_id, '_yadl_download_count', true);
                update_post_meta($file_id, '_yadl_download_count', $current_count + 1);

                // 2. Dosyaya Yönlendir (302 Geçici Yönlendirme)
                wp_redirect($file_url, 302);
                exit;
            }
        }
    }
}

YADL_Main::run();