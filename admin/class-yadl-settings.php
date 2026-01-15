<?php
defined('ABSPATH') || exit;

class YADL_Settings
{

    public static function init()
    {
        add_action('admin_init', array(__CLASS__, 'register_settings'));
        add_action('init', array(__CLASS__, 'register_polylang_strings'), 20);
    }

    public static function register_polylang_strings()
    {
        if (function_exists('pll_register_string')) {
            $options = get_option('yadl_options');
            $text = !empty($options['btn_custom_text']) ? $options['btn_custom_text'] : 'Download';
            pll_register_string('Custom Button Text', $text, 'YADL Plugin', false);
        }
    }

    public static function register_settings()
    {
        register_setting('yadl_opt_group', 'yadl_options');

        // --- TAB 1: GENERAL ---
        add_settings_section('yadl_sec_general', '', null, 'yadl-tab-general');
        self::add_field('show_search', __('Show Search Bar', 'yet-another-download-list'), 'checkbox', 'yadl_sec_general', 'yadl-tab-general');
        self::add_field('show_filter', __('Show Category Filter', 'yet-another-download-list'), 'checkbox', 'yadl_sec_general', 'yadl-tab-general');
        self::add_field('enable_copy_btn', __('Show Copy Link Button', 'yet-another-download-list'), 'checkbox', 'yadl_sec_general', 'yadl-tab-general', '0');
        self::add_field('enable_animation', __('Enable Animations', 'yet-another-download-list'), 'checkbox', 'yadl_sec_general', 'yadl-tab-general', '1');

        // --- TAB 2: APPEARANCE (COLORS) ---
        add_settings_section('yadl_sec_colors_global', '', null, 'yadl-tab-colors');

        // Bölüm 1: Ana Renkler
        self::add_heading('colors_main', __('Main Colors', 'yet-another-download-list'), 'yadl_sec_colors_global', 'yadl-tab-colors', '');
        self::add_field('primary_color', __('Button Color', 'yet-another-download-list'), 'color', 'yadl_sec_colors_global', 'yadl-tab-colors', '#007cba');
        self::add_field('icon_color', __('Icon Color', 'yet-another-download-list'), 'color', 'yadl_sec_colors_global', 'yadl-tab-colors', '#007cba');
        self::add_field('hover_color', __('Button Hover Color', 'yet-another-download-list'), 'color', 'yadl_sec_colors_global', 'yadl-tab-colors', '#005a87');

        // Bölüm 2: Kart ve Metin
        self::add_heading('colors_card', __('Card & Text Colors', 'yet-another-download-list'), 'yadl_sec_colors_global', 'yadl-tab-colors', '');
        self::add_field('card_bg_color', __('Card Background Color', 'yet-another-download-list'), 'color', 'yadl_sec_colors_global', 'yadl-tab-colors', '#ffffff');
        self::add_field('title_color', __('Title Color', 'yet-another-download-list'), 'color', 'yadl_sec_colors_global', 'yadl-tab-colors', '#1e293b');
        self::add_field('text_color', __('Info Text Color', 'yet-another-download-list'), 'color', 'yadl_sec_colors_global', 'yadl-tab-colors', '#64748b');

        // YENİ: Ayırıcı (Divider) Ayarları
        self::add_heading('colors_divider', __('Separator (Divider) Settings', 'yet-another-download-list'), 'yadl_sec_colors_global', 'yadl-tab-colors', '');
        self::add_field('divider_color', __('Divider Color', 'yet-another-download-list'), 'color', 'yadl_sec_colors_global', 'yadl-tab-colors', '#cbd5e1');
        self::add_field('divider_bold', __('Bold Divider', 'yet-another-download-list'), 'checkbox', 'yadl_sec_colors_global', 'yadl-tab-colors', '0');

        // Bölüm 4: Dosya Rozeti
        self::add_heading('colors_badge', __('File Format Badge', 'yet-another-download-list'), 'yadl_sec_colors_global', 'yadl-tab-colors', '');
        self::add_field('badge_bg_color', __('Badge Background', 'yet-another-download-list'), 'color', 'yadl_sec_colors_global', 'yadl-tab-colors', '#f1f5f9');
        self::add_field('badge_bg_transparent', __('Transparent Background', 'yet-another-download-list'), 'checkbox', 'yadl_sec_colors_global', 'yadl-tab-colors', '0');
        self::add_field('badge_text_color', __('Badge Text Color', 'yet-another-download-list'), 'color', 'yadl_sec_colors_global', 'yadl-tab-colors', '#475569');

        // Bölüm 5: Buton Ayarları
        self::add_heading('colors_btn', __('Button Settings', 'yet-another-download-list'), 'yadl_sec_colors_global', 'yadl-tab-colors', '');
        self::add_field('btn_custom_text', __('Custom Button Text', 'yet-another-download-list'), 'text', 'yadl_sec_colors_global', 'yadl-tab-colors', 'Download');
        self::add_field('btn_text_color', __('Button Text Color', 'yet-another-download-list'), 'color', 'yadl_sec_colors_global', 'yadl-tab-colors', '#ffffff');
        self::add_field('btn_text_hover_color', __('Button Text Hover Color', 'yet-another-download-list'), 'color', 'yadl_sec_colors_global', 'yadl-tab-colors', '#ffffff');
        self::add_field('btn_text_bold', __('Button Text Bold', 'yet-another-download-list'), 'checkbox', 'yadl_sec_colors_global', 'yadl-tab-colors', '0');
        self::add_field('btn_text_italic', __('Button Text Italic', 'yet-another-download-list'), 'checkbox', 'yadl_sec_colors_global', 'yadl-tab-colors', '0');
        self::add_field('hover_transition', __('Color Transition Duration (s)', 'yet-another-download-list'), 'number_step', 'yadl_sec_colors_global', 'yadl-tab-colors', '0.3');
        self::add_field('enable_btn_move', __('Button Lift Effect on Hover', 'yet-another-download-list'), 'checkbox', 'yadl_sec_colors_global', 'yadl-tab-colors', '1');

        // --- TAB 3: THEME SELECT ---
        add_settings_section('yadl_sec_theme_select', '', null, 'yadl-tab-theme-select');
        self::add_field('selected_theme', __('Active Theme', 'yet-another-download-list'), 'select', 'yadl_sec_theme_select', 'yadl-tab-theme-select');

        // Modern Theme Options
        add_settings_section('yadl_sec_modern', __('Modern Card Settings', 'yet-another-download-list'), null, 'yadl-tab-theme-options');
        self::add_heading('structure', __('Card Structure & Effects', 'yet-another-download-list'), 'yadl_sec_modern', 'yadl-tab-theme-options', 'modern-group');
        self::add_field('modern_border_color', __('Card Border Color', 'yet-another-download-list'), 'color', 'yadl_sec_modern', 'yadl-tab-theme-options', '#eeeeee', 'modern-group');
        self::add_field('modern_shadow', __('Card Shadow Opacity (0-1)', 'yet-another-download-list'), 'number_step', 'yadl_sec_modern', 'yadl-tab-theme-options', '0.1', 'modern-group');
        self::add_heading('title_typo', __('Main Title Typography', 'yet-another-download-list'), 'yadl_sec_modern', 'yadl-tab-theme-options', 'modern-group');
        self::add_field('modern_font_size', __('Title Font Size (px)', 'yet-another-download-list'), 'number', 'yadl_sec_modern', 'yadl-tab-theme-options', '17', 'modern-group');
        self::add_field('modern_title_bold', __('Title Bold', 'yet-another-download-list'), 'checkbox', 'yadl_sec_modern', 'yadl-tab-theme-options', '1', 'modern-group');
        self::add_field('modern_title_italic', __('Title Italic', 'yet-another-download-list'), 'checkbox', 'yadl_sec_modern', 'yadl-tab-theme-options', '', 'modern-group');
        self::add_heading('sub_typo', __('Subtitle Typography', 'yet-another-download-list'), 'yadl_sec_modern', 'yadl-tab-theme-options', 'modern-group');
        self::add_field('modern_sub_size', __('Subtitle Font Size (px)', 'yet-another-download-list'), 'number', 'yadl_sec_modern', 'yadl-tab-theme-options', '13', 'modern-group');
        self::add_field('modern_sub_bold', __('Subtitle Bold', 'yet-another-download-list'), 'checkbox', 'yadl_sec_modern', 'yadl-tab-theme-options', '', 'modern-group');
        self::add_field('modern_sub_italic', __('Subtitle Italic', 'yet-another-download-list'), 'checkbox', 'yadl_sec_modern', 'yadl-tab-theme-options', '', 'modern-group');
        self::add_heading('btn_style', __('Button Style', 'yet-another-download-list'), 'yadl_sec_modern', 'yadl-tab-theme-options', 'modern-group');
        self::add_field('modern_btn_radius', __('Button Border Radius (px)', 'yet-another-download-list'), 'number', 'yadl_sec_modern', 'yadl-tab-theme-options', '8', 'modern-group');
        self::add_field('modern_btn_padding', __('Button Padding', 'yet-another-download-list'), 'text_small', 'yadl_sec_modern', 'yadl-tab-theme-options', '10px 20px', 'modern-group');

        // Minimal Theme Options
        add_settings_section('yadl_sec_minimal', __('Minimal List Settings', 'yet-another-download-list'), null, 'yadl-tab-theme-options');
        self::add_heading('min_struct', __('List Structure', 'yet-another-download-list'), 'yadl_sec_minimal', 'yadl-tab-theme-options', 'minimal-group');
        self::add_field('minimal_border_color', __('List Separator Color', 'yet-another-download-list'), 'color', 'yadl_sec_minimal', 'yadl-tab-theme-options', '#f0f0f0', 'minimal-group');
        self::add_heading('min_title', __('Main Title Typography', 'yet-another-download-list'), 'yadl_sec_minimal', 'yadl-tab-theme-options', 'minimal-group');
        self::add_field('minimal_font_size', __('Title Font Size (px)', 'yet-another-download-list'), 'number', 'yadl_sec_minimal', 'yadl-tab-theme-options', '16', 'minimal-group');
        self::add_field('minimal_title_bold', __('Title Bold', 'yet-another-download-list'), 'checkbox', 'yadl_sec_minimal', 'yadl-tab-theme-options', '1', 'minimal-group');
        self::add_field('minimal_title_italic', __('Title Italic', 'yet-another-download-list'), 'checkbox', 'yadl_sec_minimal', 'yadl-tab-theme-options', '', 'minimal-group');
        self::add_heading('min_sub', __('Subtitle Typography', 'yet-another-download-list'), 'yadl_sec_minimal', 'yadl-tab-theme-options', 'minimal-group');
        self::add_field('minimal_sub_size', __('Subtitle Font Size (px)', 'yet-another-download-list'), 'number', 'yadl_sec_minimal', 'yadl-tab-theme-options', '13', 'minimal-group');
        self::add_field('minimal_sub_bold', __('Subtitle Bold', 'yet-another-download-list'), 'checkbox', 'yadl_sec_minimal', 'yadl-tab-theme-options', '', 'minimal-group');
        self::add_field('minimal_sub_italic', __('Subtitle Italic', 'yet-another-download-list'), 'checkbox', 'yadl_sec_minimal', 'yadl-tab-theme-options', '', 'minimal-group');
        self::add_heading('min_btn', __('Button Style', 'yet-another-download-list'), 'yadl_sec_minimal', 'yadl-tab-theme-options', 'minimal-group');
        self::add_field('minimal_btn_radius', __('Button Border Radius (px)', 'yet-another-download-list'), 'number', 'yadl_sec_minimal', 'yadl-tab-theme-options', '4', 'minimal-group');
        self::add_field('minimal_btn_border', __('Button Border Thickness (px)', 'yet-another-download-list'), 'number', 'yadl_sec_minimal', 'yadl-tab-theme-options', '1', 'minimal-group');
        self::add_field('minimal_btn_padding', __('Button Padding', 'yet-another-download-list'), 'text_small', 'yadl_sec_minimal', 'yadl-tab-theme-options', '5px 10px', 'minimal-group');

        // Table Theme Options
        add_settings_section('yadl_sec_table', __('Table Style Settings', 'yet-another-download-list'), null, 'yadl-tab-theme-options');
        self::add_heading('tbl_struct', __('Table Structure', 'yet-another-download-list'), 'yadl_sec_table', 'yadl-tab-theme-options', 'table-group');
        self::add_field('table_row_even', __('Even Row Background', 'yet-another-download-list'), 'color', 'yadl_sec_table', 'yadl-tab-theme-options', '#fafafa', 'table-group');
        self::add_heading('tbl_title', __('Main Title Typography', 'yet-another-download-list'), 'yadl_sec_table', 'yadl-tab-theme-options', 'table-group');
        self::add_field('table_font_size', __('Title Font Size (px)', 'yet-another-download-list'), 'number', 'yadl_sec_table', 'yadl-tab-theme-options', '15', 'table-group');
        self::add_field('table_title_bold', __('Title Bold', 'yet-another-download-list'), 'checkbox', 'yadl_sec_table', 'yadl-tab-theme-options', '1', 'table-group');
        self::add_field('table_title_italic', __('Title Italic', 'yet-another-download-list'), 'checkbox', 'yadl_sec_table', 'yadl-tab-theme-options', '', 'table-group');
        self::add_heading('tbl_sub', __('Subtitle Typography', 'yet-another-download-list'), 'yadl_sec_table', 'yadl-tab-theme-options', 'table-group');
        self::add_field('table_sub_size', __('Subtitle Font Size (px)', 'yet-another-download-list'), 'number', 'yadl_sec_table', 'yadl-tab-theme-options', '13', 'table-group');
        self::add_field('table_sub_bold', __('Subtitle Bold', 'yet-another-download-list'), 'checkbox', 'yadl_sec_table', 'yadl-tab-theme-options', '', 'table-group');
        self::add_field('table_sub_italic', __('Subtitle Italic', 'yet-another-download-list'), 'checkbox', 'yadl_sec_table', 'yadl-tab-theme-options', '', 'table-group');
        self::add_heading('tbl_btn', __('Button Style', 'yet-another-download-list'), 'yadl_sec_table', 'yadl-tab-theme-options', 'table-group');
        self::add_field('table_btn_radius', __('Button Border Radius (px)', 'yet-another-download-list'), 'number', 'yadl_sec_table', 'yadl-tab-theme-options', '4', 'table-group');
        self::add_field('table_btn_padding', __('Button Padding', 'yet-another-download-list'), 'text_small', 'yadl_sec_table', 'yadl-tab-theme-options', '6px 15px', 'table-group');

        // --- TAB 4: CSS ---
        add_settings_section('yadl_sec_css', '', null, 'yadl-tab-css');
        self::add_field('custom_css', __('Custom CSS Code', 'yet-another-download-list'), 'textarea', 'yadl_sec_css', 'yadl-tab-css');
    }

    private static function add_heading($id, $label, $section, $page, $class_group)
    {
        add_settings_field('heading_' . $id, '', array(__CLASS__, 'render_heading'), $page, $section, array('label' => $label, 'class_group' => $class_group));
    }
    private static function add_field($id, $label, $type, $section, $page, $default = '', $class_group = '')
    {
        add_settings_field($id, $label, array(__CLASS__, 'render_field'), $page, $section, array('id' => $id, 'type' => $type, 'default' => $default, 'class_group' => $class_group));
    }

    public static function render_heading($args)
    {
        $group_class = !empty($args['class_group']) ? 'yadl-dynamic-field ' . $args['class_group'] : '';
        echo '<div class="' . esc_attr($group_class) . ' yadl-section-heading-wrap">';
        echo '<h4 class="yadl-section-title">' . esc_html($args['label']) . '</h4>';
        echo '</div>';
    }

    public static function render_field($args)
    {
        $options = get_option('yadl_options');
        $is_saved = is_array($options);
        $val = ($is_saved && isset($options[$args['id']])) ? $options[$args['id']] : (($is_saved && $args['type'] == 'checkbox') ? '' : $args['default']);
        $name = "yadl_options[{$args['id']}]";
        $group_class = !empty($args['class_group']) ? 'yadl-dynamic-field ' . $args['class_group'] : '';
        echo '<div class="' . esc_attr($group_class) . '">';
        switch ($args['type']) {
            case 'select':
                echo "<select name='$name' id='yadl_theme_selector' class='yadl-input-select'>
                    <option value='modern-card' " . selected($val, 'modern-card', false) . ">" . __('Modern Cards (Default)', 'yet-another-download-list') . "</option>
                    <option value='minimal-list' " . selected($val, 'minimal-list', false) . ">" . __('Minimal List', 'yet-another-download-list') . "</option>
                    <option value='table-style' " . selected($val, 'table-style', false) . ">" . __('Corporate Table', 'yet-another-download-list') . "</option>
                </select>";
                break;
            case 'checkbox':
                echo "<label class='yadl-switch'><input type='checkbox' name='$name' value='1' " . checked(1, $val, false) . "/><span class='slider round'></span></label>";
                break;
            case 'color':
                echo "<input type='color' name='$name' value='$val' class='yadl-color-picker'/>";
                break;
            case 'number':
                echo "<input type='number' name='$name' value='" . esc_attr($val) . "' class='small-text yadl-input'/> px";
                break;
            case 'number_step':
                echo "<input type='number' step='0.1' min='0' name='$name' value='" . esc_attr($val) . "' class='small-text yadl-input'/>";
                break;
            case 'text_small':
                echo "<input type='text' name='$name' value='" . esc_attr($val) . "' class='small-text yadl-input'/>";
                break;
            case 'text':
                echo "<input type='text' name='$name' value='" . esc_attr($val) . "' class='regular-text yadl-input'/>";
                break;
            case 'textarea':
                echo "<textarea name='$name' rows='8' class='large-text code'>" . esc_textarea($val) . "</textarea>";
                break;
            default:
                echo "<input type='text' name='$name' value='" . esc_attr($val) . "' class='regular-text yadl-input'/>";
        }

        // Custom Helper for CSS
        if ($args['id'] === 'custom_css') {
            echo '<p class="description" style="margin-top:10px;">' .
                __('Example usage:', 'yet-another-download-list') . '<br>' .
                '<code style="display:block; margin-top:5px; baseground:#f0f0f1; padding:10px; border-radius:4px;">' .
                "/* Customize list item background */\n" .
                ".yadl-item { background-color: #f9f9f9; }\n\n" .
                "/* Change button color */\n" .
                ".yadl-download-button { background-color: #0073aa !important; color: #fff; }" .
                '</code></p>';
        }

        echo '</div>';
    }

    public static function render_page()
    {
        ?>
        <div class="wrap yadl-admin-page-wrap">
            <div class="yadl-settings-wrap">
                <h1><?php _e('YADL Configuration', 'yet-another-download-list'); ?></h1>

                <h2 class="nav-tab-wrapper yadl-nav-tabs">
                    <a href="#general" class="nav-tab nav-tab-active"
                        data-tab="yadl-tab-general"><?php _e('General', 'yet-another-download-list'); ?></a>
                    <a href="#colors" class="nav-tab"
                        data-tab="yadl-tab-colors"><?php _e('Appearance', 'yet-another-download-list'); ?></a>
                    <a href="#theme" class="nav-tab"
                        data-tab="yadl-tab-theme"><?php _e('Theme Settings', 'yet-another-download-list'); ?></a>
                    <a href="#css" class="nav-tab"
                        data-tab="yadl-tab-css"><?php _e('Advanced', 'yet-another-download-list'); ?></a>
                    <a href="#tools" class="nav-tab"
                        data-tab="yadl-tab-tools"><?php _e('Tools', 'yet-another-download-list'); ?></a>
                </h2>

                <form action="options.php" method="post" class="yadl-settings-form">
                    <?php settings_fields('yadl_opt_group'); ?>

                    <div id="yadl-tab-general" class="yadl-tab-content active">
                        <?php do_settings_sections('yadl-tab-general'); ?>
                    </div>
                    <div id="yadl-tab-colors" class="yadl-tab-content" style="display:none;">
                        <?php do_settings_sections('yadl-tab-colors'); ?>
                    </div>
                    <div id="yadl-tab-theme" class="yadl-tab-content" style="display:none;">
                        <div class="yadl-theme-selection-area"><?php do_settings_sections('yadl-tab-theme-select'); ?></div>
                        <div id="yadl-dynamic-settings-container"><?php do_settings_sections('yadl-tab-theme-options'); ?></div>
                    </div>
                    <div id="yadl-tab-css" class="yadl-tab-content" style="display:none;">
                        <?php do_settings_sections('yadl-tab-css'); ?>
                    </div>
                    <div id="yadl-tab-tools" class="yadl-tab-content" style="display:none;">
                        <!-- Tools Wrapper -->
                        <div class="yadl-tools-wrapper">

                            <!-- Card 1: File Maintenance (Scanner) -->
                            <div class="yadl-tool-card">
                                <div
                                    style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
                                    <div>
                                        <h3 style="margin:0;"><?php _e('File Maintenance', 'yet-another-download-list'); ?></h3>
                                        <p class="description" style="margin:5px 0 0 0;">
                                            <?php _e('Scan all files to update their size metadata automatically.', 'yet-another-download-list'); ?>
                                        </p>
                                    </div>
                                    <button type="button" id="yadl-start-scan"
                                        class="button button-primary"><?php _e('Scan & Update All Files', 'yet-another-download-list'); ?></button>
                                </div>

                                <div id="yadl-scan-progress" style="margin-top:10px; display:none;">
                                    <div class="yadl-progress-bar-bg">
                                        <div id="yadl-scan-bar" class="yadl-progress-bar-fill" style="width:0%"></div>
                                    </div>
                                    <span id="yadl-scan-status" class="yadl-status-text"></span>
                                </div>
                            </div>

                            <!-- Card 2: Configuration Backup -->
                            <div class="yadl-tool-card">
                                <h3><?php _e('Settings Backup', 'yet-another-download-list'); ?></h3>
                                <p class="description">
                                    <?php _e('Backup or restore your plugin configuration settings.', 'yet-another-download-list'); ?>
                                </p>

                                <!-- Export -->
                                <div class="yadl-action-row">
                                    <strong
                                        style="margin-right:auto;"><?php _e('Export Settings', 'yet-another-download-list'); ?></strong>
                                    <a href="<?php echo admin_url('admin-post.php?action=yadl_export_settings'); ?>"
                                        class="button button-primary">
                                        <?php _e('Download JSON', 'yet-another-download-list'); ?>
                                    </a>
                                </div>

                                <!-- Import -->
                                <div class="yadl-action-row">
                                    <strong
                                        style="width:100%; display:block; margin-bottom:5px;"><?php _e('Import Settings', 'yet-another-download-list'); ?></strong>
                                    <div class="yadl-file-input-wrapper"
                                        style="width:100%; display:flex; align-items:center; gap:5px;">
                                        <input type="file" id="yadl-import-settings-file" accept=".json" style="display:none;">
                                        <!-- Filename Display (Left, Fills space) -->
                                        <span class="yadl-file-name" id="yadl-import-settings-filename"
                                            style="flex-grow:1; font-style:italic; color:#888; border:1px solid #ddd; background:#fff; padding:5px 10px; border-radius:4px; height:28px; line-height:28px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">No
                                            file selected</span>

                                        <!-- Select Button (Icon Only) -->
                                        <button type="button" class="button button-primary yadl-file-label"
                                            data-for="yadl-import-settings-file"
                                            title="<?php esc_attr_e('Select File', 'yet-another-download-list'); ?>"
                                            style="padding: 0 10px; display:flex; align-items:center; justify-content:center;">
                                            <span class="dashicons dashicons-upload" style="margin:0;"></span>
                                        </button>

                                        <!-- Import Button -->
                                        <button type="button" id="yadl-import-settings-btn"
                                            class="button button-primary"><?php _e('Import', 'yet-another-download-list'); ?></button>
                                    </div>
                                    <!-- Inline Feedback -->
                                    <div id="yadl-import-settings-progress" class="yadl-progress-container">
                                        <div class="yadl-progress-bar-bg">
                                            <div class="yadl-progress-bar-fill" style="width:100%"></div>
                                        </div>
                                        <span
                                            class="yadl-status-text"><?php _e('Importing settings...', 'yet-another-download-list'); ?></span>
                                    </div>
                                    <div id="yadl-import-settings-msg" class="yadl-status-message"></div>
                                </div>

                                <!-- Reset -->
                                <div class="yadl-action-row"
                                    style="border-bottom:none; margin-top:20px; background:#fcf0f1; padding:15px; border-radius:4px; border:1px solid #f8d7da;">
                                    <strong
                                        style="color:#d63638; display:block; width:100%; margin-bottom:10px;"><?php _e('Danger Zone', 'yet-another-download-list'); ?></strong>
                                    <div class="yadl-danger-row">
                                        <p class="yadl-danger-description">
                                            <?php _e('Reset all plugin settings to defaults. Content is safe.', 'yet-another-download-list'); ?>
                                        </p>
                                        <div class="yadl-danger-actions">
                                            <button type="button" id="yadl-reset-settings-btn" class="button button-large">
                                                <?php _e('Reset All Settings', 'yet-another-download-list'); ?>
                                            </button>
                                        </div>
                                    </div>
                                    <!-- Reset Inline Feedback -->
                                    <div id="yadl-reset-settings-progress" class="yadl-progress-container">
                                        <div class="yadl-progress-bar-bg">
                                            <div class="yadl-progress-bar-fill" style="width:100%"></div>
                                        </div>
                                        <span
                                            class="yadl-status-text"><?php _e('Resetting...', 'yet-another-download-list'); ?></span>
                                    </div>
                                    <div id="yadl-reset-settings-msg" class="yadl-status-message"></div>
                                </div>
                            </div>

                            <!-- Card 3: Content Migration -->
                            <div class="yadl-tool-card">
                                <h3><?php _e('Content Migration', 'yet-another-download-list'); ?></h3>
                                <p class="description">
                                    <?php _e('Transfer categories and file metadata between sites.', 'yet-another-download-list'); ?>
                                </p>

                                <!-- Export -->
                                <div class="yadl-action-row">
                                    <strong
                                        style="margin-right:auto;"><?php _e('Export Content', 'yet-another-download-list'); ?></strong>
                                    <a href="<?php echo admin_url('admin-post.php?action=yadl_export_content'); ?>"
                                        class="button button-primary">
                                        <?php _e('Download JSON', 'yet-another-download-list'); ?>
                                    </a>
                                </div>

                                <!-- Import -->
                                <div class="yadl-action-row" style="border-bottom:none;">
                                    <strong
                                        style="width:100%; display:block; margin-bottom:8px;"><?php _e('Import Content', 'yet-another-download-list'); ?></strong>

                                    <!-- Overwrite Option Row -->
                                    <div
                                        style="display:flex; align-items:center; gap:10px; margin-bottom:12px; flex-wrap:wrap;">
                                        <strong><?php _e('Overwrite content', 'yet-another-download-list'); ?></strong>
                                        <label class="yadl-toggle-switch">
                                            <input type="checkbox" id="yadl-import-overwrite" value="1">
                                            <span class="yadl-toggle-slider"></span>
                                        </label>
                                        <span style="font-size:12px; color:#d63638; font-weight:600;">
                                            <?php _e('When enabled, existing categories and files will be updated instead of skipped.', 'yet-another-download-list'); ?>
                                        </span>
                                    </div>

                                    <div class="yadl-file-input-wrapper"
                                        style="width:100%; display:flex; align-items:center; gap:5px;">
                                        <input type="file" id="yadl-import-content-file" accept=".json" style="display:none;">
                                        <!-- Filename Display (Left, Fills space) -->
                                        <span class="yadl-file-name" id="yadl-import-content-filename"
                                            style="flex-grow:1; font-style:italic; color:#888; border:1px solid #ddd; background:#fff; padding:5px 10px; border-radius:4px; height:28px; line-height:28px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">No
                                            file selected</span>

                                        <!-- Select Button (Icon Only) -->
                                        <button type="button" class="button button-primary yadl-file-label"
                                            data-for="yadl-import-content-file"
                                            title="<?php esc_attr_e('Select File', 'yet-another-download-list'); ?>"
                                            style="padding: 0 10px; display:flex; align-items:center; justify-content:center;">
                                            <span class="dashicons dashicons-upload" style="margin:0;"></span>
                                        </button>

                                        <button type="button" class="button button-primary" id="yadl-import-content-btn">
                                            <?php _e('Import', 'yet-another-download-list'); ?>
                                        </button>
                                    </div>
                                    <!-- Inline Feedback -->
                                    <div id="yadl-import-content-progress" class="yadl-progress-container">
                                        <div class="yadl-progress-bar-bg">
                                            <div class="yadl-progress-bar-fill" style="width:100%"></div>
                                        </div>
                                        <span
                                            class="yadl-status-text"><?php _e('Importing content structure...', 'yet-another-download-list'); ?></span>
                                    </div>
                                    <div id="yadl-import-content-msg" class="yadl-status-message"></div>
                                </div>
                            </div>

                        </div>
                    </div>

                    <div class="yadl-submit-area">
                        <?php submit_button(__('Save Changes', 'yet-another-download-list'), 'primary large'); ?>
                    </div>
                </form>
            </div>
        </div>
        <script>
            jQuery(document).ready(function ($) {
                // Restore saved tab on page load
                var savedTab = localStorage.getItem('yadl_active_tab');
                if (savedTab && $('[data-tab="' + savedTab + '"]').length) {
                    $('.yadl-nav-tabs a').removeClass('nav-tab-active');
                    $('[data-tab="' + savedTab + '"]').addClass('nav-tab-active');
                    $('.yadl-tab-content').hide().removeClass('active');
                    $('#' + savedTab).show().addClass('active');

                    // Hide Save button for Tools tab
                    if (savedTab === 'yadl-tab-tools') {
                        $('.yadl-submit-area').hide();
                    }
                }

                $('.yadl-nav-tabs a').click(function (e) {
                    e.preventDefault();
                    $('.yadl-nav-tabs a').removeClass('nav-tab-active');
                    $(this).addClass('nav-tab-active');
                    $('.yadl-tab-content').hide();
                    var activeTab = $(this).data('tab');
                    $('#' + activeTab).show();

                    // Save active tab to localStorage
                    localStorage.setItem('yadl_active_tab', activeTab);

                    // Hide Save button for Tools tab
                    if (activeTab === 'yadl-tab-tools') {
                        $('.yadl-submit-area').hide();
                    } else {
                        $('.yadl-submit-area').show();
                    }
                });

                // Initial check
                if ($('.yadl-nav-tabs a.nav-tab-active').data('tab') === 'yadl-tab-tools') {
                    $('.yadl-submit-area').hide();
                }
                $('#yadl_theme_selector').change(function () {
                    var theme = $(this).val();
                    $('.yadl-dynamic-field').closest('tr').hide();
                    if (theme === 'modern-card') $('.modern-group').closest('tr').show();
                    else if (theme === 'minimal-list') $('.minimal-group').closest('tr').show();
                    else if (theme === 'table-style') $('.table-group').closest('tr').show();
                }).change();
            });
        </script>
        <?php
    }
}
YADL_Settings::init();