jQuery(document).ready(function($){
    
    // --- 1. GÖRÜNÜM TERCİHİ (HAFILAZA - localStorage) ---
    // Daha önce seçilmiş bir tercih var mı? Yoksa varsayılan 'grid' olsun.
    var savedView = localStorage.getItem('yadl_view_pref') || 'grid';
    
    var currentPage = 1;
    var currentCat = 0; 

    // Sayfa ilk açıldığında kaydedilen görünümü uygula
    applyView(savedView);

    // Eğer sayfa file manager ise dosyaları yükle
    if($('#yadl-file-container').length > 0) {
        fetchFiles();
    }

    // Görünüm Değiştirme Butonlarına Tıklayınca
    $('.yadl-view-btn').on('click', function() {
        var viewType = $(this).data('view');
        applyView(viewType);
        // Tercihi tarayıcıya kaydet
        localStorage.setItem('yadl_view_pref', viewType);
    });

    // Görünümü Uygulayan Fonksiyon
    function applyView(viewType) {
        // Butonların aktiflik durumunu güncelle
        $('.yadl-view-btn').removeClass('active');
        $('.yadl-view-btn[data-view="'+viewType+'"]').addClass('active');
        
        // Konteyner sınıfını değiştir
        $('#yadl-file-container')
            .removeClass('yadl-view-grid yadl-view-list')
            .addClass('yadl-view-' + viewType);
    }

    // --- 2. KATEGORİ FİLTRELEME ---
    $('#yadl-filter-parent').on('change', function() {
        var parentId = $(this).val();
        currentCat = parentId; 
        currentPage = 1;
        fetchFiles();

        if(parentId > 0) {
            $.post(ajaxurl, {
                action: 'yadl_get_subcats',
                security: yadl_vars.nonce,
                parent_id: parentId
            }, function(response) {
                if(response.success && response.data.has_terms) {
                    $('#yadl-filter-sub').html(response.data.html).show().css('display', 'inline-block');
                } else {
                    $('#yadl-filter-sub').hide().val(0);
                }
            });
        } else {
            $('#yadl-filter-sub').hide().val(0);
        }
    });

    $('#yadl-filter-sub').on('change', function() {
        var subId = $(this).val();
        var parentId = $('#yadl-filter-parent').val();
        currentCat = (subId > 0) ? subId : parentId;
        currentPage = 1;
        fetchFiles();
    });

    // --- 3. TEMEL İŞLEVLER (Arama, Sayfalama) ---
    var searchTimer;
    $('#yadl-manager-search').on('keyup', function() {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function(){
            currentPage = 1;
            fetchFiles();
        }, 500);
    });

    $(document).on('click', '.yadl-page-btn', function() {
        if($(this).attr('disabled')) return;
        currentPage = $(this).data('page');
        fetchFiles();
    });

    function fetchFiles() {
        var search = $('#yadl-manager-search').val();
        $('#yadl-file-container').html('<div class="yadl-loading"><span class="spinner is-active"></span> ' + (yadl_vars.loading || 'Loading...') + '</div>');

        $.post(ajaxurl, {
            action: 'yadl_fetch_files',
            security: yadl_vars.nonce,
            paged: currentPage,
            search: search,
            category: currentCat 
        }, function(response) {
            if(response.success) {
                $('#yadl-file-container').html(response.data.html);
                renderPagination(response.data.current_page, response.data.max_pages);
                updateBulkUI();
            } else {
                $('#yadl-file-container').html('<div class="yadl-no-results">Error loading files.</div>');
            }
        });
    }

    function renderPagination(current, max) {
        var html = '';
        if(max > 1) {
            for(var i=1; i<=max; i++) {
                var active = (i == current) ? 'active' : '';
                var disabled = (i == current) ? 'disabled' : '';
                html += '<button type="button" class="yadl-page-btn '+active+'" data-page="'+i+'" '+disabled+'>'+i+'</button>';
            }
        }
        $('#yadl-pagination').html(html);
    }

    // --- 4. SEÇME, SİLME, EKLEME ---
    $(document).on('click', '.yadl-item', function(e) {
        if($(e.target).closest('button').length === 0) {
            $(this).toggleClass('selected');
            updateBulkUI();
        }
    });

    function updateBulkUI() {
        var count = $('.yadl-item.selected').length;
        if(count > 0) {
            $('.yadl-bulk-actions').fadeIn();
            $('.count-selected').text(count + ' selected');
        } else {
            $('.yadl-bulk-actions').fadeOut();
        }
    }

    $('#yadl-bulk-delete').click(function() {
        if(!confirm(yadl_vars.confirm_delete)) return;
        var ids = [];
        $('.yadl-item.selected').each(function() { ids.push($(this).data('id')); });

        $.post(ajaxurl, {
            action: 'yadl_delete_files',
            security: yadl_vars.nonce,
            ids: ids
        }, function(res) {
            if(res.success) { fetchFiles(); $('.yadl-bulk-actions').hide(); }
        });
    });

    $(document).on('click', '[data-target]', function() {
        var target = $(this).data('target');
        if($(this).hasClass('yadl-modal-close') || $(this).text() === 'Cancel') {
            $('#' + target).fadeOut();
        } 
    });
    
    $('#yadl-open-add-modal').click(function(){ $('#yadl-add-modal').css('display', 'flex').hide().fadeIn(); });

    $('#yadl-save-new').click(function() {
        var btn = $(this);
        var originalText = btn.text();
        btn.text(yadl_vars.publishing).prop('disabled', true);
        var data = {
            action: 'yadl_add_file',
            security: yadl_vars.nonce,
            title: $('#new_file_title').val(),
            url: $('#new_file_url').val(),
            cat: $('#new_file_cat').val(),
            lang: $('#new_file_lang').val()
        };
        $.post(ajaxurl, data, function(res) {
            btn.text(originalText).prop('disabled', false);
            if(res.success) {
                $('#yadl-add-modal').fadeOut();
                $('#yadl-add-form')[0].reset();
                fetchFiles();
            } else { alert(res.data || 'Error'); }
        });
    });

    $(document).on('click', '.edit-file', function(e) {
        e.stopPropagation();
        var item = $(this).closest('.yadl-item');
        $('#qe_post_id').val(item.data('id'));
        $('#qe_title').val(item.data('title'));
        $('#qe_url').val(item.data('url'));
        $('#qe_lang').val(item.data('lang'));
        $('#qe_category').val(item.data('cat'));
        $('#yadl-edit-modal').css('display', 'flex').hide().fadeIn();
    });

    $('#yadl-save-edit').click(function() {
        var btn = $(this);
        btn.text(yadl_vars.saving).prop('disabled', true);
        $.post(ajaxurl, {
            action: 'yadl_quick_save',
            security: yadl_vars.nonce,
            id: $('#qe_post_id').val(),
            title: $('#qe_title').val(),
            url: $('#qe_url').val(),
            lang: $('#qe_lang').val(),
            cat: $('#qe_category').val()
        }, function(res) {
            btn.text(yadl_vars.save_btn).prop('disabled', false);
            if(res.success) { $('#yadl-edit-modal').fadeOut(); fetchFiles(); }
        });
    });

    $(document).on('click', '.copy-shortcode', function(e) {
        e.stopPropagation();
        var sc = $(this).data('sc');
        var $temp = $("<input>");
        $("body").append($temp);
        $temp.val(sc).select();
        document.execCommand("copy");
        $temp.remove();
        var originalIcon = $(this).html();
        var btn = $(this);
        btn.html('<span class="dashicons dashicons-yes"></span>');
        setTimeout(function(){ btn.html(originalIcon); }, 1500);
    });

    // --- 5. AYARLAR SAYFASI (Tab & Tema) ---
    $('.yadl-nav-tabs a').click(function(e) {
        e.preventDefault();
        $('.yadl-nav-tabs a').removeClass('nav-tab-active');
        $(this).addClass('nav-tab-active');
        $('.yadl-tab-content').removeClass('active');
        var target = $(this).data('tab');
        $('#' + target).addClass('active');
    });

    // TEMA AYARLARI GÖSTERİMİ
    var $themeSelect = $('#yadl_theme_selector');

    function updateThemeSettings() {
        var selected = $themeSelect.val(); 
        
        // Önce tüm dinamik alanları içeren SATIRLARI (TR) gizle
        $('.yadl-dynamic-field').closest('tr').hide();
        
        // Seçilen grubu belirle
        var groupClass = '';
        if(selected === 'modern-card') groupClass = '.modern-group';
        else if(selected === 'minimal-list') groupClass = '.minimal-group';
        else if(selected === 'table-style') groupClass = '.table-group';
        
        // İlgili grubu göster
        if(groupClass) {
            $(groupClass).closest('tr').fadeIn(200);
        }
    }

    if($themeSelect.length) {
        $themeSelect.on('change', updateThemeSettings);
        // Sayfa yüklendiğinde hemen çalıştır
        updateThemeSettings(); 
        // Bazen WP DOM geç oluşur, garanti olsun diye tekrar tetikle
        setTimeout(updateThemeSettings, 100); 
    }

});