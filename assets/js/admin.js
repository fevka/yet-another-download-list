jQuery(document).ready(function($) {
    // Show/Hide Theme Settings based on selection
    function toggleThemeSettings() {
        var theme = $('#yadl_theme_selector').val();
        
        // 1. Temaya özel olan bölümleri gizle (Modern, Minimal, Corporate kelimelerini içerenler)
        var sections = ['Modern', 'Minimal', 'Corporate'];
        
        sections.forEach(function(sec) {
            // Başlıkları bul
            var $headers = $('h2').filter(function() { return $(this).text().indexOf(sec) > -1; });
            $headers.hide();
            // Başlığın altındaki tabloyu gizle
            $headers.next('.form-table').hide();
            // Açıklama paragraflarını da gizle (varsa)
            $headers.nextUntil('h2', '.description').hide();
        });

        // 2. Seçili temanın ayarlarını göster
        var activeLabel = '';
        if (theme === 'modern-card') activeLabel = 'Modern';
        if (theme === 'minimal-list') activeLabel = 'Minimal';
        if (theme === 'table-style') activeLabel = 'Corporate';

        if (activeLabel) {
            var $activeHeader = $('h2').filter(function() { return $(this).text().indexOf(activeLabel) > -1; });
            $activeHeader.show();
            // Tabloyu ve açıklamaları göster
            $activeHeader.nextUntil('h2').show();
        }
    }

    $('#yadl_theme_selector').on('change', toggleThemeSettings);
    // Sayfa yüklendiğinde çalıştır
    toggleThemeSettings();

    // Media Uploader
    $('#yadl_upload_btn').on('click', function(e) {
        e.preventDefault();
        var frame = wp.media({ title: 'Select File', button: { text: 'Use' }, multiple: false });
        frame.on('select', function() {
            var attachment = frame.state().get('selection').first().toJSON();
            $('#yadl_file_url').val(attachment.url);
        });
        frame.open();
    });

    // Auto Submit Filter
    $('#yadl-admin-parent-filter').on('change', function() {
        $(this).closest('form').submit();
    });
});