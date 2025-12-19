<?php
/**
 * Plugin Name: Yet Another Download List
 * Plugin URI:  https://github.com/fevka/yet-another-download-list
 * Description: A modern, responsive, and customizable file download list manager for WordPress.
 * Version:     1.1.0
 * Author:      Fevka
 * Author URI:  https://github.com/fevka
 * Text Domain: yet-another-download-list
 * Domain Path: /languages
 * License:     GPL-2.0+
 */

defined('ABSPATH') || exit;

// Define Constants
define('YADL_VERSION', '1.1.0');
define('YADL_PATH', plugin_dir_path(__FILE__));
define('YADL_URL', plugin_dir_url(__FILE__));

/**
 * Load Text Domain (Dil Dosyalarını Yükle)
 */
function yadl_load_textdomain() {
    load_plugin_textdomain(
        'yet-another-download-list', 
        false, 
        dirname(plugin_basename(__FILE__)) . '/languages' 
    );
}
add_action('plugins_loaded', 'yadl_load_textdomain');

// Include Core Classes
require_once YADL_PATH . 'includes/class-yadl-cpt.php';
require_once YADL_PATH . 'includes/class-yadl-helper.php';

// Include Admin Classes
if (is_admin()) {
    // Ana admin sınıfı (Yeni ekleme sayfası ve liste yönetimi burada)
    require_once YADL_PATH . 'admin/class-yadl-admin.php';
    
    // Ayarlar sayfası
    require_once YADL_PATH . 'admin/class-yadl-settings.php';
    
    // NOT: class-admin-ui.php dosyası artık yüklenmiyor çünkü class-yadl-admin.php ile çakışıyor.
}

// Include Public Classes
require_once YADL_PATH . 'public/class-yadl-shortcode.php';

// Activation Hooks
register_activation_hook(__FILE__, array('YADL_CPT', 'register_post_type'));
register_activation_hook(__FILE__, array('YADL_CPT', 'register_taxonomy'));