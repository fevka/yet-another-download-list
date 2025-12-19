jQuery(document).ready(function($) {
    
    if ($('#yadl-file-container').length) {
        var currentPage = 1;
        var currentView = localStorage.getItem('yadl_view') || 'grid';
        var searchTimer;

        setView(currentView);

        $('.yadl-view-btn').on('click', function() {
            var view = $(this).data('view');
            setView(view);
        });

        function setView(view) {
            currentView = view;
            localStorage.setItem('yadl_view', view);
            $('.yadl-view-btn').removeClass('active');
            $('.yadl-view-btn[data-view="'+view+'"]').addClass('active');
            $('#yadl-file-container').removeClass('yadl-view-grid yadl-view-list').addClass('yadl-view-' + view);
        }

        // LOAD FILES (GÜNCELLENDİ: Hata Yönetimi Eklendi)
        function loadFiles(page = 1, search = '', category = 0) {
            $('#yadl-file-container').html('<div class="yadl-loading"><span class="spinner is-active" style="float:none;"></span> Loading...</div>');
            
            if (category === 0) {
                category = $('#yadl-filter-cat').val();
            }

            $.post(ajaxurl, {
                action: 'yadl_fetch_files',
                security: yadl_vars.nonce,
                paged: page,
                search: search,
                category: category
            }, function(res) {
                if (res.success) {
                    $('#yadl-file-container').html(res.data.html);
                    renderPagination(res.data.current_page, res.data.max_pages);
                    updateBulkState();
                } else {
                    // Sunucudan success:false dönerse
                    $('#yadl-file-container').html('<div class="yadl-no-results" style="color:#d63638;">' + (res.data || 'Error loading files.') + '</div>');
                }
            })
            .fail(function(xhr, status, error) {
                // Sunucu hatası (500, 404 vb.) veya bağlantı hatası
                console.error("YADL Ajax Error:", error);
                $('#yadl-file-container').html('<div class="yadl-no-results" style="color:#d63638;">Server connection error. Please try again later.</div>');
            });
        }

        function renderPagination(current, max) {
            var html = '';
            if (max > 1) {
                for(var i=1; i<=max; i++) {
                    var cls = (i == current) ? 'active' : '';
                    html += '<button class="yadl-page-btn '+cls+'" data-page="'+i+'">'+i+'</button>';
                }
            }
            $('#yadl-pagination').html(html);
        }

        loadFiles();

        // SEARCH EVENT
        $('#yadl-manager-search').on('keyup', function() {
            clearTimeout(searchTimer);
            var val = $(this).val();
            var cat = $('#yadl-filter-cat').val();
            searchTimer = setTimeout(function() { currentPage = 1; loadFiles(1, val, cat); }, 500);
        });

        // FILTER EVENT
        $('#yadl-filter-cat').on('change', function() {
            currentPage = 1;
            var searchVal = $('#yadl-manager-search').val();
            var catVal = $(this).val();
            loadFiles(1, searchVal, catVal);
        });

        // PAGE CHANGE
        $(document).on('click', '.yadl-page-btn', function() {
            currentPage = $(this).data('page');
            var searchVal = $('#yadl-manager-search').val();
            var catVal = $('#yadl-filter-cat').val();
            loadFiles(currentPage, searchVal, catVal);
        });

        // ITEM SELECT
        $(document).on('click', '.yadl-item', function(e) {
            if ($(e.target).closest('button').length) return;
            $(this).toggleClass('selected');
            updateBulkState();
        });

        function updateBulkState() {
            var count = $('.yadl-item.selected').length;
            if (count > 0) { $('.yadl-bulk-actions').fadeIn(200); $('.count-selected').text(count + ' selected'); }
            else { $('.yadl-bulk-actions').fadeOut(200); }
        }

        $('#yadl-bulk-delete').on('click', function() {
            if (!confirm(yadl_vars.confirm_delete)) return;
            var ids = [];
            $('.yadl-item.selected').each(function() { ids.push($(this).data('id')); });
            $.post(ajaxurl, { action: 'yadl_delete_files', security: yadl_vars.nonce, ids: ids }, function(res) {
                loadFiles(currentPage, $('#yadl-manager-search').val(), $('#yadl-filter-cat').val());
            });
        });

        // MODALS
        $('#yadl-open-add-modal').on('click', function() {
            $('#yadl-add-form')[0].reset();
            $('#yadl-add-modal').fadeIn(200).css('display', 'flex');
        });

        $(document).on('click', '.edit-file', function(e) {
            e.stopPropagation();
            var item = $(this).closest('.yadl-item');
            $('#qe_post_id').val(item.data('id'));
            $('#qe_title').val(item.data('title'));
            $('#qe_url').val(item.data('url'));
            $('#qe_lang').val(item.data('lang'));
            $('#qe_category').val(item.data('cat'));
            $('#yadl-edit-modal').fadeIn(200).css('display', 'flex');
        });

        $('.yadl-modal-close, .yadl-modal-footer button:first-child').on('click', function() {
            var target = $(this).data('target') || $(this).closest('.yadl-modal-overlay').attr('id');
            $('#' + target).fadeOut(200);
        });

        $('#yadl-save-new').on('click', function() {
            var btn = $(this);
            var title = $('#new_file_title').val();
            if(!title) { alert('Title is required'); return; }
            btn.text(yadl_vars.publishing).prop('disabled', true);
            $.post(ajaxurl, {
                action: 'yadl_add_file',
                security: yadl_vars.nonce,
                title: title,
                url: $('#new_file_url').val(),
                cat: $('#new_file_cat').val(),
                lang: $('#new_file_lang').val()
            }, function(res) {
                btn.text(yadl_vars.publish_btn).prop('disabled', false);
                if (res.success) {
                    $('#yadl-add-modal').fadeOut(200);
                    loadFiles(1, '', $('#yadl-filter-cat').val()); 
                } else { alert(res.data); }
            });
        });

        $('#yadl-save-edit').on('click', function() {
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
                $('#yadl-edit-modal').fadeOut(200);
                loadFiles(currentPage, $('#yadl-manager-search').val(), $('#yadl-filter-cat').val());
                btn.text(yadl_vars.save_btn).prop('disabled', false);
            });
        });

        $('#yadl_upload_btn_new').on('click', function(e) {
            e.preventDefault();
            var frame = wp.media({ title: 'Select File', button: { text: 'Use File' }, multiple: false });
            frame.on('select', function() {
                var attachment = frame.state().get('selection').first().toJSON();
                $('#new_file_url').val(attachment.url);
            });
            frame.open();
        });

        $(document).on('click', '.copy-shortcode', function(e) {
            e.stopPropagation();
            var sc = $(this).data('sc');
            navigator.clipboard.writeText(sc).then(function() { alert('Copied: ' + sc); });
        });
    }

    if ($('.yadl-nav-tabs').length) {
        $('.yadl-nav-tabs a').on('click', function(e) {
            e.preventDefault();
            $('.yadl-nav-tabs a').removeClass('nav-tab-active');
            $(this).addClass('nav-tab-active');
            $('.yadl-tab-content').removeClass('active').hide();
            $('#' + $(this).data('tab')).fadeIn(200).addClass('active');
        });

        function updateThemeOptions() {
            var selectedTheme = $('#yadl_theme_selector').val();
            var targetClass = '';
            if (selectedTheme === 'modern-card') targetClass = 'modern-group';
            else if (selectedTheme === 'minimal-list') targetClass = 'minimal-group';
            else if (selectedTheme === 'table-style') targetClass = 'table-group';
            var $container = $('#yadl-dynamic-settings-container');
            if($container.length){
                $container.find('.yadl-dynamic-field').closest('tr').hide();
                if (targetClass) $('.' + targetClass).closest('tr').fadeIn(200);
            }
        }
        $('#yadl_theme_selector').on('change', updateThemeOptions);
        updateThemeOptions();
    }

    $('#yadl_upload_btn').on('click', function(e) {
        e.preventDefault();
        var frame = wp.media({ title: 'Select File', button: { text: 'Use File' }, multiple: false });
        frame.on('select', function() {
            var attachment = frame.state().get('selection').first().toJSON();
            $('#yadl_file_url').val(attachment.url);
        });
        frame.open();
    });
});