<?php
defined('ABSPATH') || exit;

class YADL_Helper {
    /**
     * Sadece görsel ve uzantı bilgisini döner (HIZLI)
     */
    public static function get_file_info($url) {
        $info = array('ext' => 'file', 'icon' => 'f105');
        
        if (empty($url)) return $info;
        
        $parsed_path = parse_url($url, PHP_URL_PATH);
        $ext = $parsed_path ? strtolower(pathinfo($parsed_path, PATHINFO_EXTENSION)) : '';
        $info['ext'] = $ext ? $ext : 'file';
        
        $icons = array(
            'pdf'  => 'fa-solid fa-file-pdf',
            'zip'  => 'f497', 'rar'  => 'f497',
            'doc'  => 'f495', 'docx' => 'f495',
            'xls'  => 'f496', 'xlsx' => 'f496',
            'jpg'  => 'f128', 'jpeg' => 'f128', 'png'  => 'f128',
            'ppt'  => 'f498', 'pptx' => 'f498',
            'mp3'  => 'f127', 'mp4'  => 'f126'
        );
        
        if (isset($icons[$info['ext']])) $info['icon'] = $icons[$info['ext']];
        
        return $info;
    }

    /**
     * Dosya boyutunu çeker (GÜVENLİ: wp_safe_remote_*)
     */
    public static function get_remote_file_size($url) {
        if (empty($url)) return '';

        $uploads = wp_upload_dir();
        
        // 1. Yerel Dosya (En Hızlı)
        if (strpos($url, $uploads['baseurl']) !== false) {
            $path = str_replace($uploads['baseurl'], $uploads['basedir'], $url);
            if (file_exists($path)) {
                return self::format_size(filesize($path));
            }
        } 
        
        // 2. Uzak Dosya (Güvenli İstek)
        // wp_safe_remote_head yerel IP'lere isteği engeller (SSRF Koruması)
        $args = array(
            'timeout'     => 10,
            'redirection' => 5,
            'user-agent'  => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36'
        );

        $response = wp_safe_remote_head($url, $args);

        // HEAD başarısızsa veya içerik uzunluğu yoksa GET (Range) dene
        if (is_wp_error($response) || !wp_remote_retrieve_header($response, 'content-length')) {
            $args['headers'] = array('Range' => 'bytes=0-1'); 
            $response = wp_safe_remote_get($url, $args);
        }

        if (!is_wp_error($response)) {
            $length = wp_remote_retrieve_header($response, 'content-length');
            
            // Content-Range kontrolü (Range isteği cevabı için)
            if (!$length && ($range = wp_remote_retrieve_header($response, 'content-range'))) {
                $parts = explode('/', $range);
                if (isset($parts[1]) && is_numeric($parts[1])) $length = $parts[1];
            }

            if ($length && is_numeric($length) && $length > 0) {
                return self::format_size($length);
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