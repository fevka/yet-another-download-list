<?php
defined('ABSPATH') || exit;

class YADL_Helper {
    /**
     * Sadece görsel ve uzantı bilgisini döner (HIZLI - Listeleme için)
     */
    public static function get_file_info($url) {
        $info = array('ext' => 'file', 'icon' => 'f105');
        
        if (empty($url)) return $info;
        
        // Uzantı belirleme
        $parsed_path = parse_url($url, PHP_URL_PATH);
        $ext = $parsed_path ? strtolower(pathinfo($parsed_path, PATHINFO_EXTENSION)) : '';
        $info['ext'] = $ext ? $ext : 'file';
        
        // İkon Eşleştirmeleri
        $icons = array(
            'pdf'  => 'fa-solid fa-file-pdf',
            'zip'  => 'f497',
            'rar'  => 'f497',
            'doc'  => 'f495',
            'docx' => 'f495',
            'xls'  => 'f496',
            'xlsx' => 'f496',
            'jpg'  => 'f128', 
            'jpeg' => 'f128', 
            'png'  => 'f128',
            'ppt'  => 'f498',
            'pptx' => 'f498',
            'mp3'  => 'f127',
            'mp4'  => 'f126'
        );
        
        if (isset($icons[$info['ext']])) $info['icon'] = $icons[$info['ext']];
        
        return $info;
    }

    /**
     * Dosya boyutunu sunucudan veya uzaktan çeker (YAVAŞ - Sadece Kayıtta Kullanılmalı)
     */
    public static function get_remote_file_size($url) {
        if (empty($url)) return '';

        $uploads = wp_upload_dir();
        
        // 1. Yerel Dosya
        if (strpos($url, $uploads['baseurl']) !== false) {
            $path = str_replace($uploads['baseurl'], $uploads['basedir'], $url);
            if (file_exists($path)) {
                return self::format_size(filesize($path));
            }
        } 
        // 2. Harici Dosya (HTTP İsteği - Maliyetli İşlem)
        else {
            $response = wp_remote_head($url, array('timeout' => 5));
            if (!is_wp_error($response)) {
                $headers = wp_remote_retrieve_headers($response);
                if (isset($headers['content-length'])) {
                    return self::format_size($headers['content-length']);
                }
            }
        }
        return '';
    }

    private static function format_size($bytes) {
        if ($bytes >= 1073741824) return number_format($bytes / 1073741824, 2) . ' GB';
        if ($bytes >= 1048576) return number_format($bytes / 1048576, 2) . ' MB';
        if ($bytes >= 1024) return number_format($bytes / 1024, 0) . ' KB';
        return $bytes . ' B';
    }
}