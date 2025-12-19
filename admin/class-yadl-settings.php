<?php
defined('ABSPATH') || exit;

class YADL_Settings {
    public static function init() {
        add_action('admin_menu', array(__CLASS__, 'add_settings_page'));
        add_action('admin_init', array(__CLASS__, 'register_settings'));
    }

    public static function add_settings_page() {
        add_submenu_page('edit.php?post_type=yadl_download', 'Appearance Settings', 'Settings', 'manage_options', 'yadl-settings', array(__CLASS__, 'render_page'));
    }

    public static function register_settings() {
        register_setting('yadl_opt_group', 'yadl_options');

        // --- 1. GLOBAL SETTINGS ---
        add_settings_section('yadl_sec_genel', '1. General Setup & Theme', array(__CLASS__, 'sec_general_desc'), 'yadl-settings');
        self::add_field('selected_theme', 'Active Theme', 'select', 'yadl_sec_genel');
        self::add_field('enable_animation', 'Enable Animations', 'checkbox', 'yadl_sec_genel', '1');
        self::add_field('show_search', 'Show Search Bar', 'checkbox', 'yadl_sec_genel');
        self::add_field('show_filter', 'Show Hierarchical Filter', 'checkbox', 'yadl_sec_genel');

        // --- 2. GLOBAL COLORS ---
        add_settings_section('yadl_sec_colors', '2. Global Color Palette', array(__CLASS__, 'sec_color_desc'), 'yadl-settings');
        self::add_field('primary_color', 'Primary Color (Btn/Icon)', 'color', 'yadl_sec_colors', '#007cba');
        self::add_field('hover_color', 'Hover Color', 'color', 'yadl_sec_colors', '#005a87');
        self::add_field('btn_text_color', 'Button Text Color', 'color', 'yadl_sec_colors', '#ffffff');
        self::add_field('btn_text_hover_color', 'Button Text Hover Color', 'color', 'yadl_sec_colors', '#ffffff');

        // --- 3. MODERN THEME SPECIFIC ---
        add_settings_section('yadl_sec_modern', '3. Modern Theme Options', array(__CLASS__, 'sec_modern_desc'), 'yadl-settings');
        self::add_field('modern_font_size', 'Title Font Size (px)', 'number', 'yadl_sec_modern', '17');
        self::add_field('modern_btn_radius', 'Button Radius (px)', 'number', 'yadl_sec_modern', '8');
        self::add_field('modern_btn_padding', 'Button Padding', 'text', 'yadl_sec_modern', '10px 20px');
        self::add_field('modern_shadow', 'Card Shadow (0-1)', 'text', 'yadl_sec_modern', '0.1');

        // --- 4. MINIMAL THEME SPECIFIC ---
        add_settings_section('yadl_sec_minimal', '3. Minimal Theme Options', array(__CLASS__, 'sec_minimal_desc'), 'yadl-settings');
        self::add_field('minimal_font_size', 'Title Font Size (px)', 'number', 'yadl_sec_minimal', '16');
        self::add_field('minimal_btn_radius', 'Button Radius (px)', 'number', 'yadl_sec_minimal', '4');
        self::add_field('minimal_btn_border', 'Border Thickness (px)', 'number', 'yadl_sec_minimal', '1'); // YENİ
        self::add_field('minimal_btn_padding', 'Button Padding', 'text', 'yadl_sec_minimal', '5px 10px');

        // --- 5. TABLE THEME SPECIFIC ---
        add_settings_section('yadl_sec_table', '3. Corporate Table Options', array(__CLASS__, 'sec_table_desc'), 'yadl-settings');
        self::add_field('table_font_size', 'Title Font Size (px)', 'number', 'yadl_sec_table', '15');
        self::add_field('table_btn_radius', 'Button Radius (px)', 'number', 'yadl_sec_table', '4');
        self::add_field('table_btn_padding', 'Button Padding', 'text', 'yadl_sec_table', '6px 15px');

        // --- 6. CSS ---
        add_settings_section('yadl_sec_css', '4. Advanced Customization', null, 'yadl-settings');
        self::add_field('custom_css', 'Custom CSS', 'textarea', 'yadl_sec_css');
    }

    // Bölüm Açıklamaları
    public static function sec_general_desc() { echo '<p class="description">Select the main layout and toggle core features.</p>'; }
    public static function sec_color_desc() { echo '<p class="description">These colors apply to all themes to ensure brand consistency.</p>'; }
    public static function sec_modern_desc() { echo '<p class="description">Customize the "Card" look.</p>'; }
    public static function sec_minimal_desc() { echo '<p class="description">Customize the "List" look. Note: Buttons here use an Outline style.</p>'; }
    public static function sec_table_desc() { echo '<p class="description">Customize the "Table" look.</p>'; }

    private static function add_field($id, $label, $type, $section, $default = '') {
        add_settings_field($id, $label, array(__CLASS__, 'render_field'), 'yadl-settings', $section, array('id' => $id, 'type' => $type, 'default' => $default));
    }

    public static function render_field($args) {
        $options = get_option('yadl_options');
        $val = isset($options[$args['id']]) ? $options[$args['id']] : $args['default'];
        $name = "yadl_options[{$args['id']}]";

        switch ($args['type']) {
            case 'select':
                echo "<select name='$name' id='yadl_theme_selector'>
                    <option value='modern-card' ".selected($val,'modern-card',false).">Modern Cards</option>
                    <option value='minimal-list' ".selected($val,'minimal-list',false).">Minimal List</option>
                    <option value='table-style' ".selected($val,'table-style',false).">Corporate Table</option>
                </select>";
                break;
            case 'checkbox':
                echo "<input type='checkbox' name='$name' value='1' ".checked(1, $val, false)."/>";
                break;
            case 'color':
                echo "<input type='color' name='$name' value='$val'/>";
                break;
            case 'number':
                echo "<input type='number' name='$name' value='".esc_attr($val)."' class='small-text'/> px";
                break;
            case 'textarea':
                echo "<textarea name='$name' rows='5' style='width:100%'>".esc_textarea($val)."</textarea>";
                break;
            default: // text
                echo "<input type='text' name='$name' value='".esc_attr($val)."' class='regular-text'/>";
        }
        
        if(strpos($args['id'], 'padding') !== false) {
            echo '<p class="description">Format: vertical horizontal (e.g., 10px 20px)</p>';
        }
    }

    public static function render_page() {
        echo '<div class="wrap"><h1>Appearance Settings</h1><hr><form action="options.php" method="post">';
        settings_fields('yadl_opt_group'); do_settings_sections('yadl-settings'); submit_button();
        echo '</form></div>';
    }
}
YADL_Settings::init();