<?php
defined('ABSPATH') || exit;

class YADL_Admin {
    public static function init() {
        add_action('admin_menu', array(__CLASS__, 'modify_menu'), 999);
        add_action('admin_enqueue_scripts', array(__CLASS__, 'enqueue_assets'));
        add_action('admin_post_yadl_save_file', array(__CLASS__, 'handle_save'));
        add_action('wp_ajax_yadl_update_order', array(__CLASS__, 'update_order'));
        add_action('restrict_manage_posts', array(__CLASS__, 'add_list_filter'));
    }

    public static function modify_menu() {
        remove_submenu_page('edit.php?post_type=yadl_download', 'post-new.php?post_type=yadl_download');
        add_submenu_page('edit.php?post_type=yadl_download', 'Yeni Dosya Ekle', 'Yeni Dosya Ekle', 'manage_options', 'yadl-add-new', array(__CLASS__, 'render_add_page'));
    }

    public static function enqueue_assets($hook) {
        wp_enqueue_media();
        wp_enqueue_script('jquery-ui-sortable');
        wp_enqueue_style('yadl-admin-css', YADL_URL . 'assets/css/admin.css', array(), YADL_VERSION);
        wp_enqueue_script('yadl-admin-js', YADL_URL . 'assets/js/admin.js', array('jquery'), YADL_VERSION, true);
    }

    public static function add_list_filter() {
        global $typenow;
        if ($typenow === 'yadl_download') {
            // Sadece üst kategorileri getir
            $parents = get_terms(array('taxonomy' => 'yadl_category', 'parent' => 0, 'hide_empty' => false));
            $selected_parent = $_GET['yadl_parent_cat'] ?? '';
            
            echo '<select name="yadl_parent_cat" id="yadl-admin-parent-filter">';
            echo '<option value="">Tüm Üst Kategoriler</option>';
            foreach($parents as $p) {
                printf('<option value="%s" %s>%s</option>', $p->slug, selected($selected_parent, $p->slug, false), $p->name);
            }
            echo '</select>';

            // Alt kategoriler (Üst kategori seçiliyse göster)
            if ($selected_parent) {
                $p_term = get_term_by('slug', $selected_parent, 'yadl_category');
                wp_dropdown_categories(array(
                    'show_option_all' => 'Tüm Alt Kategoriler',
                    'taxonomy'        => 'yadl_category',
                    'name'            => 'yadl_category',
                    'value_field'     => 'slug',
                    'child_of'        => $p_term->term_id,
                    'selected'        => $_GET['yadl_category'] ?? ''
                ));
            }
        }
    }

    // ... handle_save, render_add_page ve update_order metodları (önceki onaylı haliyle) aynı kalacaktır ...
}
YADL_Admin::init();