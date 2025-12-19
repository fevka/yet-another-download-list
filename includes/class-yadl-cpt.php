<?php
defined('ABSPATH') || exit;

class YADL_CPT {
    public static function init() {
        add_action('init', array(__CLASS__, 'register_post_type'));
        add_action('init', array(__CLASS__, 'register_taxonomy'));
        add_filter('manage_edit-yadl_category_columns', array(__CLASS__, 'shortcode_head'));
        add_action('manage_yadl_category_custom_column', array(__CLASS__, 'shortcode_content'), 10, 3);
    }

    public static function register_post_type() {
        register_post_type('yadl_download', array(
            'labels' => array('name' => 'İndirmeler', 'singular_name' => 'İndirme'),
            'public' => false, 'show_ui' => true, 'menu_icon' => 'dashicons-download',
            'supports' => array('title', 'page-attributes'), 'show_in_menu' => true
        ));
    }

    public static function register_taxonomy() {
        register_taxonomy('yadl_category', 'yadl_download', array(
            'label' => 'Kategoriler', 'hierarchical' => true, 'show_admin_column' => true, 'show_ui' => true
        ));
    }

    public static function shortcode_head($columns) {
        $columns['yadl_sc'] = 'Shortcode'; return $columns;
    }

    public static function shortcode_content($content, $column, $term_id) {
        if ($column === 'yadl_sc') {
            $term = get_term($term_id, 'yadl_category');
            $path = $term->slug; $pid = $term->parent;
            while($pid != 0) { $p = get_term($pid, 'yadl_category'); $path = $p->slug . '-' . $path; $pid = $p->parent; }
            return '<code style="background:#eee; padding:5px; border-radius:4px;">[indir_listesi kategori="' . $path . '"]</code>';
        }
        return $content;
    }
}
YADL_CPT::init();