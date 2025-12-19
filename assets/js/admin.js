jQuery(document).ready(function($) {
    
    // --- 1. TAB YÖNETİMİ ---
    $('.yadl-nav-tabs a').on('click', function(e) {
        e.preventDefault();
        
        // Aktif tab sınıfını değiştir
        $('.yadl-nav-tabs a').removeClass('nav-tab-active');
        $(this).addClass('nav-tab-active');
        
        // İçerikleri gizle/göster
        $('.yadl-tab-content').removeClass('active').hide();
        var target = $(this).data('tab');
        $('#' + target).fadeIn(200).addClass('active');

        return false;
    });

    // --- 2. DİNAMİK TEMA AYARLARI ---
    function updateThemeOptions() {
        var selectedTheme = $('#yadl_theme_selector').val();
        var targetClass = '';

        // Hangi grup gösterilecek?
        if (selectedTheme === 'modern-card') targetClass = 'modern-group';
        else if (selectedTheme === 'minimal-list') targetClass = 'minimal-group';
        else if (selectedTheme === 'table-style') targetClass = 'table-group';

        // 1. Önce tüm dinamik satırları gizle
        var $container = $('#yadl-dynamic-settings-container');
        $container.find('.yadl-dynamic-field').closest('tr').hide();

        // 2. Sadece seçilen sınıfı taşıyan satırları göster
        if (targetClass) {
            $('.' + targetClass).closest('tr').fadeIn(200);
        }
    }

    // Tema değiştiğinde tetikle
    $('#yadl_theme_selector').on('change', updateThemeOptions);
    
    // Sayfa yüklendiğinde çalıştır
    updateThemeOptions();


    // --- 3. DOSYA YÜKLEME ---
    $('#yadl_upload_btn').on('click', function(e) {
        e.preventDefault();
        var frame = wp.media({ title: 'Select File', button: { text: 'Use File' }, multiple: false });
        frame.on('select', function() {
            var attachment = frame.state().get('selection').first().toJSON();
            $('#yadl_file_url').val(attachment.url);
        });
        frame.open();
    });

    // --- 4. SIRALAMA (SORTABLE) DÜZELTMESİ ---
    // Sadece "Dosyalar" sayfasında (edit.php) çalışsın. 
    // "Kategoriler" sayfasında (edit-tags.php) ÇALIŞMASIN.
    if ($('body.post-type-yadl_download.edit-php .wp-list-table tbody').length) {
        $('body.post-type-yadl_download.edit-php .wp-list-table tbody').sortable({
            // Sürükleme sırasında satır genişliklerinin bozulmaması için helper
            helper: function(e, ui) {
                ui.children().each(function() {
                    $(this).width($(this).width());
                });
                return ui;
            },
            // Kod blokları, inputlar ve linkler üzerinde sürüklemeyi iptal et (Metin seçimine izin ver)
            cancel: 'a, button, input, textarea, code', 
            
            update: function(event, ui) {
                var order = [];
                $('body.post-type-yadl_download.edit-php .wp-list-table tbody tr').each(function() {
                    var id = $(this).attr('id');
                    if(id) {
                        order.push(id.replace('post-', ''));
                    }
                });
                
                var nonce = (typeof yadl_i18n !== 'undefined') ? yadl_i18n.nonce : '';

                $.post(ajaxurl, {
                    action: 'yadl_update_order',
                    order: order,
                    security: nonce
                }, function(response) {
                    // console.log('Order updated');
                });
            }
        });
    }

    // Filtre Otomatik Submit
    $('#yadl-admin-parent-filter').on('change', function() {
        $(this).closest('form').submit();
    });
});