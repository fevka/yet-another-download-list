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
        $labels = array(
            'name'               => __('Downloads', 'yet-another-download-list'),
            'singular_name'      => __('Download', 'yet-another-download-list'),
            'add_new'            => __('Add New File', 'yet-another-download-list'),
            'add_new_item'       => __('Add New Download File', 'yet-another-download-list'),
            'edit_item'          => __('Edit File', 'yet-another-download-list'),
            'new_item'           => __('New File', 'yet-another-download-list'),
            'all_items'          => __('All Files', 'yet-another-download-list'),
            'view_item'          => __('View File', 'yet-another-download-list'),
            'search_items'       => __('Search Files', 'yet-another-download-list'),
            'not_found'          => __('No files found', 'yet-another-download-list'),
            'not_found_in_trash' => __('No files found in Trash', 'yet-another-download-list'),
            'menu_name'          => __('YADL Downloads', 'yet-another-download-list')
        );

        register_post_type('yadl_download', array(
            'labels'      => $labels,
            'public'      => false, 
            'show_ui'     => true, 
            'menu_icon'   => 'dashicons-download',
            'supports'    => array('title', 'page-attributes'), 
            // GÜNCELLEME: Eski menüyü gizle, biz kendimiz oluşturacağız.
            'show_in_menu' => false 
        ));
    }

    public static function register_taxonomy() {
        $labels = array(
            'name'              => __('Categories', 'yet-another-download-list'),
            'singular_name'     => __('Category', 'yet-another-download-list'),
            'search_items'      => __('Search Categories', 'yet-another-download-list'),
            'all_items'         => __('All Categories', 'yet-another-download-list'),
            'parent_item'       => __('Parent Category', 'yet-another-download-list'),
            'parent_item_colon' => __('Parent Category:', 'yet-another-download-list'),
            'edit_item'         => __('Edit Category', 'yet-another-download-list'),
            'update_item'       => __('Update Category', 'yet-another-download-list'),
            'add_new_item'      => __('Add New Category', 'yet-another-download-list'),
            'new_item_name'     => __('New Category Name', 'yet-another-download-list'),
            'menu_name'         => __('Categories', 'yet-another-download-list'),
        );

        register_taxonomy('yadl_category', 'yadl_download', array(
            'labels'            => $labels, 
            'hierarchical'      => true, 
            'show_admin_column' => true, 
            'show_ui'           => true,
            // Taxonomy de ana menü kapandığı için manuel ekleyeceğiz
            'show_in_menu'      => false 
        ));
    }

    public static function shortcode_head($columns) {
        $columns['yadl_sc'] = __('Shortcode', 'yet-another-download-list'); 
        return $columns;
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