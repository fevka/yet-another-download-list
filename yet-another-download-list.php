<?php
/**
 * Plugin Name: Yet Another Download List
 * Description: A modern, AJAX-powered file download manager with category filtering, live search, and multi-language support.
 * Version: 1.1.0
 * Author: Fevka
 * Text Domain: yet-another-download-list
 * Domain Path: /languages
 */

defined('ABSPATH') || exit;

define('YADL_PATH', plugin_dir_path(__FILE__));
define('YADL_URL', plugin_dir_url(__FILE__));
define('YADL_VERSION', '1.1.0');

// Include Core Classes
require_once YADL_PATH . 'includes/class-yadl-helper.php';
require_once YADL_PATH . 'includes/class-yadl-cpt.php';
require_once YADL_PATH . 'admin/class-yadl-admin.php';
require_once YADL_PATH . 'admin/class-yadl-settings.php';
// Shortcode (Frontend) dosyasının yüklendiğinden emin oluyoruz
require_once YADL_PATH . 'public/class-yadl-shortcode.php';

class YADL_Main
{
    public static function run()
    {
        add_action('plugins_loaded', array(__CLASS__, 'load_textdomain'));
        // İndirme Takip Mekanizması
        add_action('init', array(__CLASS__, 'handle_download_tracking'));
    }

    public static function load_textdomain()
    {
        load_plugin_textdomain('yet-another-download-list', false, dirname(plugin_basename(__FILE__)) . '/languages');
    }

    public static function handle_download_tracking()
    {
        if (isset($_GET['yadl_download_id']) && !empty($_GET['yadl_download_id'])) {
            $file_id = intval($_GET['yadl_download_id']);
            $file_url = get_post_meta($file_id, '_yadl_file_url', true);

            if ($file_url) {
                // Sayacı artır ve yönlendir
                $current_count = (int) get_post_meta($file_id, '_yadl_download_count', true);
                update_post_meta($file_id, '_yadl_download_count', $current_count + 1);

                // Clear dashboard cache so stats update immediately
                delete_transient('yadl_dashboard_stats');

                wp_redirect($file_url, 302);
                exit;
            }
        }
    }
}

YADL_Main::run();