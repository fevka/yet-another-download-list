<?php
defined('ABSPATH') || exit;

class YADL_Settings {
    public static function init() {
        add_action('admin_menu', array(__CLASS__, 'add_settings_page'));
        add_action('admin_init', array(__CLASS__, 'register_settings'));
    }

    public static function add_settings_page() {
        add_submenu_page('edit.php?post_type=yadl_download', 'Görünüm Ayarları', 'Ayarlar', 'manage_options', 'yadl-settings', array(__CLASS__, 'render_page'));
    }

    public static function register_settings() {
        register_setting('yadl_opt_group', 'yadl_options');

        add_settings_section('yadl_sec_genel', 'Genel ve Tema', null, 'yadl-settings');
        self::add_field('selected_theme', 'Aktif Tema', 'select', 'yadl_sec_genel');
        self::add_field('enable_animation', 'Animasyonları Etkinleştir', 'checkbox', 'yadl_sec_genel', '1');
        self::add_field('show_search', 'Arama Çubuğunu Göster', 'checkbox', 'yadl_sec_genel');
        self::add_field('show_filter', 'Kategori Filtresini Göster', 'checkbox', 'yadl_sec_genel');

        add_settings_section('yadl_sec_colors', 'Renk Ayarları', null, 'yadl-settings');
        self::add_field('primary_color', 'Ana Renk', 'color', 'yadl_sec_colors', '#007cba');
        self::add_field('hover_color', 'Hover Rengi', 'color', 'yadl_sec_colors', '#005a87');
        self::add_field('text_color', 'Buton Yazı Rengi', 'color', 'yadl_sec_colors', '#ffffff');

        add_settings_section('yadl_sec_modern', 'Modern Tema Özelleştirme', null, 'yadl-settings');
        self::add_field('modern_shadow', 'Gölge Derinliği (0-1)', 'text', 'yadl_sec_modern', '0.1');

        add_settings_section('yadl_sec_css', 'Custom CSS', null, 'yadl-settings');
        self::add_field('custom_css', 'Özel Kodlar', 'textarea', 'yadl_sec_css');
    }

    private static function add_field($id, $label, $type, $section, $default = '') {
        add_settings_field($id, $label, array(__CLASS__, 'render_field'), 'yadl-settings', $section, array('id' => $id, 'type' => $type, 'default' => $default));
    }

    public static function render_field($args) {
        $options = get_option('yadl_options');
        $val = isset($options[$args['id']]) ? $options[$args['id']] : $args['default'];
        if ($args['type'] === 'select') {
            echo '<select name="yadl_options[selected_theme]" id="yadl_selected_theme">
                <option value="modern-card" '.selected($val, 'modern-card', false).'>Modern Kartlar</option>
                <option value="minimal-list" '.selected($val, 'minimal-list', false).'>Sade Liste</option>
                <option value="table-style" '.selected($val, 'table-style', false).'>Kurumsal Tablo</option>
            </select>';
        } elseif ($args['type'] === 'textarea') {
            echo '<textarea name="yadl_options['.$args['id'].']" rows="5" style="width:100%;">'.esc_textarea($val).'</textarea>';
            echo '<p class="description">Rehber: .yadl-card, .yadl-title, .yadl-modern-btn</p>';
        } elseif ($args['type'] === 'checkbox') {
            echo '<input type="checkbox" name="yadl_options['.$args['id'].']" value="1" '.checked(1, $val, false).'/>';
        } elseif ($args['type'] === 'color') {
            echo '<input type="color" name="yadl_options['.$args['id'].']" value="'.$val.'"/>';
        } else {
            echo '<input type="'.$args['type'].'" name="yadl_options['.$args['id'].']" value="'.$val.'" class="regular-text"/>';
        }
    }

    public static function render_page() {
        echo '<div class="wrap"><h1>Görünüm Ayarları</h1><form action="options.php" method="post">';
        settings_fields('yadl_opt_group'); do_settings_sections('yadl-settings'); submit_button();
        echo '</form></div>';
    }
}
YADL_Settings::init();