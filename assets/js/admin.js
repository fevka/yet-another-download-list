jQuery(document).ready(function ($) {

    // --- CONFIGURATION ---
    var YADL_CONFIG = {
        DRAG_NEST_THRESHOLD: 25,           // Pixels to drag right to nest under parent
        DRAG_UNNEST_THRESHOLD: -25,        // Pixels to drag left to unnest
        MIN_CHILD_HEIGHT: '5px',            // Minimum height for empty child lists
        CONFIRM_TIMEOUT: 3000,              // Time before confirm state resets (ms)
        SUCCESS_RELOAD_DELAY: 1500,         // Delay before page reload after success (ms)
        SORT_REVERT_SPEED: 200,             // Sortable animation speed (ms)
        NOTICE_DURATION: 2000,              // How long to show success notices (ms)
        SEARCH_DEBOUNCE: 500                // Debounce delay for search inputs (ms)
    };

    // --- GLOBAL VARIABLES ---
    var duplicateTargetId = null;
    var duplicateType = '';

    // --- 1. MINIMALIST STİL (GÜNCELLENDİ: CSS dosyasına taşındı) ---
    // Inline style removed for better separation of concerns using admin.css


    // --- 2. DEĞİŞKENLER VE BAŞLANGIÇ ---
    var savedView = localStorage.getItem('yadl_view_pref') || 'grid';
    var currentPage = 1; var currentCat = 0;

    applyView(savedView);
    var savedPerPage = localStorage.getItem('yadl_per_page');
    if (savedPerPage) { $('#yadl-per-page').val(savedPerPage); }

    if ($('#yadl-file-container').length > 0) { fetchFiles(); }
    if ($('#yadl-category-container').length > 0) { fetchCategories(); }

    var file_frame;
    $('body').on('click', '.yadl-upload-group button', function (e) {
        e.preventDefault();
        var $btn = $(this); var $input = $btn.prev('input');
        if (file_frame) { file_frame.open(); return; }
        file_frame = wp.media.frames.file_frame = wp.media({ title: 'Select File', button: { text: 'Use File' }, multiple: false });
        file_frame.on('select', function () { var attachment = file_frame.state().get('selection').first().toJSON(); $input.val(attachment.url); });
        file_frame.open();
    });

    $('.yadl-view-btn').on('click', function () {
        if ($(this).attr('disabled')) return;
        var viewType = $(this).data('view'); applyView(viewType); localStorage.setItem('yadl_view_pref', viewType);
    });
    function applyView(viewType) {
        $('.yadl-view-btn').removeClass('active'); $('.yadl-view-btn[data-view="' + viewType + '"]').addClass('active');
        $('#yadl-file-container, #yadl-category-container').removeClass('yadl-view-grid yadl-view-list').addClass('yadl-view-' + viewType);
    }

    function showSortNotice(msg) {
        var $notice = $('#yadl-sort-notice');
        if ($notice.length === 0) {
            $('body').append('<div id="yadl-sort-notice" class="yadl-sort-notice"></div>');
            $notice = $('#yadl-sort-notice');
        }
        $notice.html('<span class="dashicons dashicons-info"></span> ' + msg).fadeIn();
    }

    function hideSortNotice() {
        $('#yadl-sort-notice').fadeOut();
    }

    // --- 3. DOSYA SIRALAMA (FLAT) ---
    var isFileSortMode = false;
    $('#yadl-toggle-sort').click(function () {
        isFileSortMode = !isFileSortMode;
        var $btn = $(this);
        var $container = $('#yadl-file-container');

        if (isFileSortMode) {
            $btn.addClass('active').html('<i class="fa-solid fa-check-double"></i>');
            $container.addClass('sorting-active');
            showSortNotice(yadl_vars.reorder_files_on);

            if ($container.data('ui-sortable')) $container.sortable('enable');
            else {
                $container.sortable({
                    items: '.yadl-item',
                    cursor: 'move',
                    opacity: 0.8,
                    tolerance: 'pointer',
                    placeholder: 'yadl-simple-placeholder',
                    forcePlaceholderSize: true,
                    revert: YADL_CONFIG.SORT_REVERT_SPEED, // Smooth animation
                    start: function (e, ui) { $('body').addClass('yadl-grabbing'); },
                    stop: function (e, ui) { $('body').removeClass('yadl-grabbing'); },
                    update: function (event, ui) {
                        var order = [];
                        $container.find('.yadl-item').each(function (index) { order.push($(this).data('id')); });
                        $.post(ajaxurl, { action: 'yadl_save_file_order', security: yadl_vars.nonce, order: order });
                    }
                });
            }
        } else {
            $btn.removeClass('active').html('<i class="fa-solid fa-sort"></i>');
            $container.removeClass('sorting-active');
            hideSortNotice();
            if ($container.data('ui-sortable')) $container.sortable('disable');
            fetchFiles();
        }
    });

    // --- 4. KATEGORİ SIRALAMA (SADELEŞTİRİLMİŞ MANTIK) ---
    var isCatSortMode = false;
    $('#yadl-toggle-cat-sort').click(function () {
        isCatSortMode = !isCatSortMode;
        var $btn = $(this);
        var $mainContainer = $('#yadl-category-container');

        if (isCatSortMode) {
            $btn.addClass('active').html('<i class="fa-solid fa-check-double"></i>');
            $mainContainer.addClass('sorting-active');
            showSortNotice(yadl_vars.reorder_cats_on);

            // 1. Hazırlık: Her öğeye boş bir alt liste (children) ekle.
            // Bu, "altına sürükleme" işleminin her zaman çalışmasını sağlar.
            $mainContainer.find('.yadl-dd-item').each(function () {
                if ($(this).children('.children').length === 0) {
                    $(this).append('<ul class="children"></ul>');
                }
            });

            // Listeleri seç
            var $lists = $mainContainer.find('.yadl-dd-list, .children');

            $lists.sortable({
                items: '> li.yadl-dd-item',
                handle: '.yadl-dd-handle',

                // Sade Placeholder
                placeholder: 'yadl-simple-placeholder',
                connectWith: '#yadl-category-container .children, #yadl-category-container .yadl-dd-list',

                cursor: 'move',
                cursorAt: { left: 20, top: 20 }, // Mouse imleci, öğenin sol üstüne yakın

                opacity: 0.8,
                tolerance: 'pointer', // EN ÖNEMLİ AYAR: Mouse ucu nereye değerse oraya bırakır.

                forcePlaceholderSize: true,
                helper: 'clone',
                appendTo: 'body',
                zIndex: 999999,
                revert: false, // UX FIX: Animasyon bazen konum sapmasına (bıraktığımız yer tutmuyor hissine) neden oluyor. Instant snap daha sağlam.

                start: function (e, ui) {
                    $('body').addClass('yadl-grabbing'); // Global cursor

                    // Placeholder boyutu: Başlık değil, tüm blok (çocuklar dahil) kadar olsun
                    ui.placeholder.height(ui.item.outerHeight());

                    ui.item.hide();
                    ui.item.addClass('yadl-sort-hidden'); // Force hide override

                    // Titremeyi önlemek için

                    // Titremeyi önlemek için (Fakat çok büyük boşluk olmasın, config'te ayarlanabilir)
                    // Sadece boş olanlara uygulansa daha iyi olur ama hepsi .children class'ına sahip
                    $('.children').css('min-height', YADL_CONFIG.MIN_CHILD_HEIGHT);
                },
                sort: function (e, ui) {
                    // YATAY SÜRÜKLEME İLE İÇ İÇE GEÇİRME (Drag-Right-to-Nest)
                    var $placeholder = ui.placeholder;
                    var $helper = ui.helper;
                    var left = $helper.offset().left;
                    var parentOffset = $placeholder.parent().offset().left;
                    var offset = left - parentOffset;

                    // Sağa Çekme (Altına alma)
                    if (offset > YADL_CONFIG.DRAG_NEST_THRESHOLD) {
                        var $prev = $placeholder.prev('.yadl-dd-item');
                        // ÖNEMLİ: Eğer üstte eleman yoksa (liste başıysa) sağa çekme işlemini İPTAL ET.
                        // Bu sayede en tepeye atmaya çalışırken "sağa kaçarsa" saçma bir yere girmeye çalışmaz.
                        if ($prev.length > 0) {
                            var $childList = $prev.find('.children').first();
                            if ($childList.length > 0) {
                                $childList.append($placeholder);
                                $placeholder.css('margin-left', '');
                                $(this).sortable('refreshPositions');
                            }
                        }
                    }
                    // Sola Çekme (Üste çıkarma)
                    else if (offset < YADL_CONFIG.DRAG_UNNEST_THRESHOLD) {
                        var $currentList = $placeholder.parent();
                        // Eğer root değilse (yani bir alt kategoriyse)
                        if (!$currentList.hasClass('yadl-dd-list')) {
                            var $parentItem = $currentList.closest('.yadl-dd-item');
                            if ($parentItem.length > 0) {
                                $parentItem.after($placeholder);
                                $(this).sortable('refreshPositions');
                            }
                        }
                    }
                },
                stop: function (e, ui) {
                    $('body').removeClass('yadl-grabbing');
                    ui.item.show();
                    ui.item.removeClass('yadl-sort-hidden');

                    // Reset spacing: Clean up the forced min-height to prevent huge gaps after drop
                    $('.children').css('min-height', '');

                    // Veriyi kaydet
                    var serializedData = serializeCategoryOrder();
                    $.post(ajaxurl, {
                        action: 'yadl_save_category_order',
                        security: yadl_vars.nonce,
                        order: serializedData
                    }, function (res) {
                        if (res.success) {
                            showSortNotice(yadl_vars.order_saved);
                            setTimeout(function () {
                                if (isCatSortMode) showSortNotice(yadl_vars.reorder_cats_on);
                            }, YADL_CONFIG.NOTICE_DURATION);
                        }
                    });
                }
            });

        } else {
            $btn.removeClass('active').html('<i class="fa-solid fa-sort"></i>');
            $mainContainer.removeClass('sorting-active');
            hideSortNotice();

            // Sortable'ı temizle
            $mainContainer.find('.yadl-dd-list, .children').sortable('destroy');
            fetchCategories();
            $('.yadl-inline-help').slideUp(200);
        }
    });

    /**
     * Hiyerarşik yapıyı düz diziye çevirir
     */
    function serializeCategoryOrder() {
        var data = [];
        $('#yadl-category-container').find('.yadl-dd-item').each(function (index) {
            var $li = $(this);
            var id = $li.data('id');
            var parentId = 0;

            var $parentUl = $li.parent();
            if ($parentUl.hasClass('children')) {
                var $parentLi = $parentUl.closest('.yadl-dd-item');
                if ($parentLi.length > 0) {
                    parentId = $parentLi.data('id');
                }
            }
            var order = $li.index();
            data.push({ id: id, parent: parentId, order: order });
        });
        return data;
    }

    // --- DİĞER FONKSİYONLAR ---
    $('#yadl-start-scan').click(function () {
        var $btn = $(this); var $ui = $('#yadl-scan-progress'); var $bar = $ui.find('.yadl-progress-bar-fill'); var $status = $('#yadl-scan-status'); var $percent = $('#yadl-scan-percent');
        $btn.prop('disabled', true); $ui.show(); $bar.css('width', '0%'); $percent.text('0%'); $status.html('<span class="dashicons dashicons-update fa-spin"></span> Scanning files...');
        var totalFiles = 0; var processed = 0;
        function processBatch(page) {
            $.post(ajaxurl, { action: 'yadl_scan_sizes', security: yadl_vars.nonce, paged: page }, function (res) {
                if (res.success) {
                    var d = res.data; if (page === 1) totalFiles = d.total; processed = Math.min((page * 5), totalFiles); if (d.done) processed = totalFiles;
                    var pct = totalFiles > 0 ? Math.round((processed / totalFiles) * 100) : 100; $bar.css('width', pct + '%'); $percent.text(pct + '%'); $status.text('Updating... (' + processed + ' / ' + totalFiles + ')');
                    if (!d.done) { processBatch(page + 1); } else { $bar.css('background', '#46b450'); $status.html('<span style="color:#46b450; font-weight:bold;"><span class="dashicons dashicons-yes"></span> Scan Completed Successfully!</span>'); $btn.prop('disabled', false); }
                } else { $status.html('<span style="color:#d63638;">Error: ' + res.data + '</span>'); $btn.prop('disabled', false); }
            }).fail(function () { $status.html('<span style="color:#d63638;">Server Error. Please refresh and try again.</span>'); $btn.prop('disabled', false); });
        }
        processBatch(1);
    });

    // --- HELPER FUNCTIONS ---

    /**
     * Generic AJAX wrapper with consistent error handling
     * @param {string} action - WordPress AJAX action name
     * @param {object} data - Data to send (security/nonce added automatically)
     * @param {object} callbacks - {success, error, always} callback functions
     */
    function yadlAjax(action, data, callbacks) {
        callbacks = callbacks || {};

        var ajaxData = $.extend({}, {
            action: action,
            security: yadl_vars.nonce
        }, data);

        return $.post(ajaxurl, ajaxData)
            .done(function (response) {
                if (callbacks.success) {
                    callbacks.success(response);
                }
            })
            .fail(function (xhr, status, error) {
                console.error('YADL AJAX Error [' + action + ']:', {
                    status: status,
                    error: error,
                    response: xhr.responseText
                });

                if (callbacks.error) {
                    callbacks.error(xhr, status, error);
                } else {
                    // Default error message
                    alert('Server Error: ' + (error || 'Unknown error'));
                }
            })
            .always(function () {
                if (callbacks.always) {
                    callbacks.always();
                }
            });
    }

    /**
     * Enhanced error handler for AJAX operations with detailed logging
     */
    function handleAjaxError(prefix, xhr, status, error) {
        console.error('YADL Error [' + prefix + ']:', {
            status: status,
            error: error,
            response: xhr.responseText
        });

        var errorMsg = error || 'Unknown server error';
        if (showResult && prefix) {
            showResult(prefix, false, 'Error: ' + errorMsg);
        }
    }



    function updateCategoryFilterByLang(lang, targetSelector, subTargetSelector) {
        $.post(ajaxurl, {
            action: 'yadl_get_cats_by_lang',
            security: yadl_vars.nonce,
            lang: lang
        }, function (res) {
            if (res.success) {
                $(targetSelector).html(res.data.html);
                $(subTargetSelector).hide().val(0);
            }
        });
    }

    $('#yadl-per-page').on('change', function () {
        var perPage = $(this).val();
        localStorage.setItem('yadl_per_page', perPage);
        currentPage = 1;
        fetchFiles();
    });
    $('#yadl-filter-lang').on('change', function () {
        var lang = $(this).val();
        currentPage = 1;
        fetchFiles();
        updateCategoryFilterByLang(lang, '#yadl-filter-parent', '#yadl-filter-sub');
    });
    $('#yadl-filter-cat-lang').on('change', function () {
        var lang = $(this).val();
        fetchCategories();
        updateCategoryFilterByLang(lang, '#yadl-filter-cat-parent', '#yadl-filter-cat-sub');
    });
    $('#yadl-filter-parent').on('change', function () { var parentId = $(this).val(); currentCat = parentId; currentPage = 1; fetchFiles(); if (parentId > 0) { $.post(ajaxurl, { action: 'yadl_get_subcats', security: yadl_vars.nonce, parent_id: parentId }, function (response) { if (response.success && response.data.has_terms) { $('#yadl-filter-sub').html(response.data.html).show().css('display', 'inline-block'); } else { $('#yadl-filter-sub').hide().val(0); } }); } else { $('#yadl-filter-sub').hide().val(0); } });
    $('#yadl-filter-sub').on('change', function () { var subId = $(this).val(); var parentId = $('#yadl-filter-parent').val(); currentCat = (subId > 0) ? subId : parentId; currentPage = 1; fetchFiles(); });
    var searchTimer; $('#yadl-manager-search').on('keyup', function () { clearTimeout(searchTimer); searchTimer = setTimeout(function () { currentPage = 1; fetchFiles(); }, 500); });
    $(document).on('click', '.yadl-page-btn', function () { if ($(this).attr('disabled')) return; currentPage = $(this).data('page'); fetchFiles(); });

    function fetchFiles() { var search = $('#yadl-manager-search').val(); var lang = $('#yadl-filter-lang').val(); var perPage = $('#yadl-per-page').val() || 15; $('#yadl-file-container').html('<div class="yadl-loading"><span class="spinner is-active"></span> ' + (yadl_vars.loading || 'Loading...') + '</div>'); $.post(ajaxurl, { action: 'yadl_fetch_files', security: yadl_vars.nonce, paged: currentPage, search: search, category: currentCat, lang: lang, per_page: perPage }, function (response) { if (response.success) { $('#yadl-file-container').html(response.data.html); renderPagination(response.data.current_page, response.data.max_pages); updateBulkUI(); } else { $('#yadl-file-container').html('<div class="yadl-no-results">Error loading files.</div>'); } }); }
    function renderPagination(current, max) { var html = ''; if (max > 1) { for (var i = 1; i <= max; i++) { var active = (i == current) ? 'active' : ''; var disabled = (i == current) ? 'disabled' : ''; html += '<button type="button" class="yadl-page-btn ' + active + '" data-page="' + i + '" ' + disabled + '>' + i + '</button>'; } } $('#yadl-pagination').html(html); }

    $(document).on('click', '.yadl-item', function (e) {
        if (isFileSortMode) return;
        if ($(this).hasClass('yadl-dd-handle')) return;
        if ($(e.target).closest('button').length === 0) { $(this).toggleClass('selected'); updateBulkUI(); }
    });

    function updateBulkUI() { var count = $('.yadl-item.selected').length; if (count > 0) { $('.yadl-bulk-actions').show(); $('.count-selected').text(count + ' selected'); } else { $('.yadl-bulk-actions').hide(); } }
    $('#yadl-bulk-delete').click(function () { if (!confirm(yadl_vars.confirm_delete)) return; var ids = []; $('.yadl-item.selected').each(function () { ids.push($(this).data('id')); }); $.post(ajaxurl, { action: 'yadl_delete_files', security: yadl_vars.nonce, ids: ids }, function (res) { if (res.success) { fetchFiles(); $('.yadl-bulk-actions').hide(); } }); });
    $(document).on('click', '.delete-file', function (e) { e.stopPropagation(); if (!confirm(yadl_vars.confirm_delete)) return; $.post(ajaxurl, { action: 'yadl_delete_files', security: yadl_vars.nonce, ids: [$(this).data('id')] }, function (res) { if (res.success) { fetchFiles(); $('.yadl-bulk-actions').hide(); } }); });
    $(document).on('click', '[data-target]', function () { var target = $(this).data('target'); if ($(this).hasClass('yadl-modal-close') || $(this).text() === 'Cancel') { $('#' + target).hide(); } });
    $('#yadl-open-add-modal').click(function () { $('#yadl-add-form')[0].reset(); $('#yadl-add-modal').css('display', 'flex'); });

    $('#yadl-save-new').click(function () {
        var btn = $(this);
        var originalText = btn.text();
        btn.text(yadl_vars.publishing).prop('disabled', true);
        var data = {
            action: 'yadl_add_file',
            security: yadl_vars.nonce,
            title: $('#new_file_title').val(),
            url: $('#new_file_url').val(),
            cat: $('#new_file_cat').val(),
            info: $('#new_file_info').val(),
            polylang: $('#new_file_polylang').val()
        };
        $.post(ajaxurl, data, function (res) {
            btn.text(originalText).prop('disabled', false);
            if (res.success) {
                $('#yadl-add-modal').hide();
                $('#yadl-add-form')[0].reset();
                fetchFiles();
            } else {
                alert(res.data || 'Error');
            }
        });
    });

    $(document).on('click', '.edit-file', function (e) { e.stopPropagation(); var item = $(this).closest('.yadl-item'); $('#qe_post_id').val(item.data('id')); $('#qe_title').val(item.data('title')); $('#qe_url').val(item.data('url')); $('#qe_info').val(item.data('info')); $('#qe_category').val(item.data('cat')); $('#qe_polylang').val(item.data('pll')); $('#yadl-edit-modal').css('display', 'flex'); });
    $(document).on('click', '.yadl-dashboard-edit-file', function (e) {
        e.preventDefault();
        $('#qe_post_id').val($(this).data('id'));
        $('#qe_title').val($(this).data('title'));
        $('#qe_url').val($(this).data('url'));
        $('#qe_info').val($(this).data('info'));
        $('#qe_category').val($(this).data('cat'));
        $('#qe_polylang').val($(this).data('pll'));
        $('#yadl-edit-modal').css('display', 'flex');
    });

    $('#yadl-save-edit').click(function () {
        var btn = $(this);
        btn.text(yadl_vars.saving).prop('disabled', true);
        $.post(ajaxurl, {
            action: 'yadl_quick_save',
            security: yadl_vars.nonce,
            id: $('#qe_post_id').val(),
            title: $('#qe_title').val(),
            url: $('#qe_url').val(),
            info: $('#qe_info').val(),
            cat: $('#qe_category').val(),
            polylang: $('#qe_polylang').val()
        }, function (res) {
            btn.text(yadl_vars.save_btn).prop('disabled', false);
            if (res.success) {
                $('#yadl-edit-modal').hide();
                if ($('#yadl-file-container').length === 0) { location.reload(); } else { fetchFiles(); }
            }
        });
    });

    $(document).on('click', '.duplicate-file', function (e) { e.stopPropagation(); duplicateTargetId = $(this).data('id'); duplicateType = 'file'; $('#yadl-duplicate-modal').css('display', 'flex'); $('#yadl-duplicate-lang-select').val(''); });
    $(document).on('click', '.duplicate-cat', function (e) { e.stopPropagation(); duplicateTargetId = $(this).data('id'); duplicateType = 'cat'; $('#yadl-duplicate-modal').css('display', 'flex'); $('#yadl-duplicate-lang-select').val(''); });
    $('#yadl-confirm-duplicate').click(function () { var targetLang = $('#yadl-duplicate-lang-select').val(); if (!targetLang || targetLang === '') { alert(yadl_vars.select_lang_msg || 'Please select a language'); return; } var btn = $(this); btn.prop('disabled', true).text('Processing...'); var actionName = (duplicateType === 'file') ? 'yadl_duplicate_file' : 'yadl_duplicate_category'; $.post(ajaxurl, { action: actionName, security: yadl_vars.nonce, id: duplicateTargetId, lang: targetLang }, function (res) { btn.prop('disabled', false).text('Duplicate'); $('#yadl-duplicate-modal').hide(); if (res.success) { alert(res.data.message); if (duplicateType === 'file') fetchFiles(); else { fetchCategories(); reloadCategoryDropdowns(); } } else { alert(res.data); } }); });
    function reloadCategoryDropdowns() { $.post(ajaxurl, { action: 'yadl_reload_cat_dropdowns', security: yadl_vars.nonce }, function (res) { if (res.success) { $('#new_cat_parent, #edit_cat_parent').html(res.data.html); } }); }
    $('#yadl-filter-cat-parent').on('change', function () { var parentId = $(this).val(); fetchCategories(); if (parentId > 0) { $.post(ajaxurl, { action: 'yadl_get_subcats', security: yadl_vars.nonce, parent_id: parentId }, function (response) { if (response.success && response.data.has_terms) { $('#yadl-filter-cat-sub').html(response.data.html).show().css('display', 'inline-block'); } else { $('#yadl-filter-cat-sub').hide().val(0); } }); } else { $('#yadl-filter-cat-sub').hide().val(0); } });
    $('#yadl-filter-cat-sub').on('change', function () { fetchCategories(); });
    var catSearchTimer;
    $('#yadl-cat-search').on('keyup', function () {
        clearTimeout(catSearchTimer);
        catSearchTimer = setTimeout(function () {
            fetchCategories();
        }, YADL_CONFIG.SEARCH_DEBOUNCE);
    });
    function fetchCategories() { var search = $('#yadl-cat-search').val(); var parentVal = $('#yadl-filter-cat-parent').val() || 0; var subVal = $('#yadl-filter-cat-sub').val() || 0; var filterId = (subVal > 0) ? subVal : parentVal; var lang = $('#yadl-filter-cat-lang').val(); $('#yadl-category-container').html('<div class="yadl-loading"><span class="spinner is-active"></span> ' + (yadl_vars.loading || 'Loading...') + '</div>'); $.post(ajaxurl, { action: 'yadl_fetch_categories', security: yadl_vars.nonce, search: search, filter_id: filterId, lang: lang }, function (response) { if (response.success) { $('#yadl-category-container').html(response.data.html); } else { $('#yadl-category-container').html('<div class="yadl-no-results">Error.</div>'); } }); }
    $('#yadl-open-add-cat-modal').click(function () { $('#yadl-add-cat-form')[0].reset(); $('#yadl-add-cat-modal').css('display', 'flex'); });
    $('#yadl-save-new-cat').click(function () { var btn = $(this); btn.text(yadl_vars.saving).prop('disabled', true); $.post(ajaxurl, { action: 'yadl_add_category', security: yadl_vars.nonce, name: $('#new_cat_name').val(), desc: $('#new_cat_desc').val(), parent: $('#new_cat_parent').val(), polylang: $('#new_cat_polylang').val() }, function (res) { btn.text('Add New').prop('disabled', false); if (res.success) { $('#yadl-add-cat-modal').hide(); fetchCategories(); reloadCategoryDropdowns(); } else { alert(res.data); } }); });
    $(document).on('click', '.delete-cat', function (e) { e.stopPropagation(); if (!confirm('Are you sure you want to delete this category?')) return; $.post(ajaxurl, { action: 'yadl_delete_category', security: yadl_vars.nonce, id: $(this).closest('.yadl-dd-handle').data('id') }, function (res) { if (res.success) { fetchCategories(); reloadCategoryDropdowns(); } else { alert(res.data); } }); });
    $(document).on('click', '.edit-cat', function (e) { e.stopPropagation(); var item = $(this).closest('.yadl-dd-handle'); var catId = item.data('id'); $('#edit_cat_id').val(catId); $('#edit_cat_name').val(item.data('name')); $('#edit_cat_desc').val(item.data('desc')); $('#edit_cat_parent').val(item.data('parent')); $('#edit_cat_polylang').val(item.data('pll')); $('#edit_cat_parent option').prop('disabled', false); $('#edit_cat_parent option[value="' + catId + '"]').prop('disabled', true); $('#yadl-edit-cat-modal').css('display', 'flex'); });
    $('#yadl-save-edit-cat').click(function () { var btn = $(this); btn.text(yadl_vars.saving).prop('disabled', true); $.post(ajaxurl, { action: 'yadl_update_category', security: yadl_vars.nonce, id: $('#edit_cat_id').val(), name: $('#edit_cat_name').val(), desc: $('#edit_cat_desc').val(), parent: $('#edit_cat_parent').val(), polylang: $('#edit_cat_polylang').val() }, function (res) { btn.text('Update Category').prop('disabled', false); if (res.success) { $('#yadl-edit-cat-modal').hide(); fetchCategories(); reloadCategoryDropdowns(); } else { alert(res.data); } }); });
    $(document).on('click', '.copy-shortcode', function (e) { e.stopPropagation(); var sc = $(this).data('sc'); var $temp = $("<input>"); $("body").append($temp); $temp.val(sc).select(); document.execCommand("copy"); $temp.remove(); var $btn = $(this); var $msg = $('<span class="yadl-copy-msg">' + (yadl_vars.copied || 'Copied!') + '</span>'); $btn.find('.yadl-copy-msg').remove(); $btn.append($msg); setTimeout(function () { $msg.fadeOut(function () { $(this).remove(); }); }, 1000); });
    $('.yadl-nav-tabs a').click(function (e) { e.preventDefault(); $('.yadl-nav-tabs a').removeClass('nav-tab-active'); $(this).addClass('nav-tab-active'); $('.yadl-tab-content').removeClass('active'); $('#' + $(this).data('tab')).addClass('active'); });
    // --- REFINED: CONFIRMATION & FEEDBACK LOGIC ---

    // Generalized "Click to Confirm" handler
    function bindConfirmAction(btnSelector, actionCallback) {
        $(document).on('click', btnSelector, function (e) {
            e.preventDefault();
            var $btn = $(this);

            if ($btn.data('step') !== 'confirm') {
                $btn.data('original-text', $btn.html());
                $btn.data('step', 'confirm');
                $btn.addClass('yadl-confirm-state');
                $btn.html('<span class="dashicons dashicons-warning"></span> ' + (yadl_vars.are_you_sure || 'Click again to confirm'));

                setTimeout(function () {
                    if ($btn.data('step') === 'confirm') {
                        $btn.data('step', 'init');
                        $btn.removeClass('yadl-confirm-state');
                        $btn.html($btn.data('original-text'));
                    }
                }, YADL_CONFIG.CONFIRM_TIMEOUT);
            } else {
                $btn.data('step', 'init');
                $btn.removeClass('yadl-confirm-state');
                actionCallback($btn);
            }
        });
    }

    function showProgress(prefix) {
        $('#' + prefix + '-progress').slideDown();
        $('#' + prefix + '-msg').hide().removeClass('success error').text('');
    }

    function showResult(prefix, success, msg) {
        $('#' + prefix + '-progress').slideUp();
        var $msg = $('#' + prefix + '-msg');
        $msg.text(msg).addClass(success ? 'success' : 'error').fadeIn();
        if (success) {
            setTimeout(function () { location.reload(); }, YADL_CONFIG.SUCCESS_RELOAD_DELAY);
        }
    }

    // --- CUSTOM FILE INPUT HANDLERS ---
    $(document).on('click', '.yadl-file-label', function () {
        var targetId = $(this).data('for');
        $('#' + targetId).click();
    });

    $(document).on('change', '.yadl-file-input-wrapper input[type="file"]', function () {
        var fileName = $(this)[0].files[0] ? $(this)[0].files[0].name : (yadl_vars.no_file || 'No file selected');
        $(this).siblings('.yadl-file-name').text(fileName);
    });

    // Settings Import
    bindConfirmAction('#yadl-import-settings-btn', function ($btn) {
        var fileInput = $('#yadl-import-settings-file')[0];
        if (fileInput.files.length === 0) {
            showResult('yadl-import-settings', false, yadl_vars.select_file_msg || 'Select a file first');
            $btn.html($btn.data('original-text'));
            return;
        }

        var formData = new FormData();
        formData.append('action', 'yadl_import_settings');
        formData.append('nonce', yadl_vars.nonce);
        formData.append('import_file', fileInput.files[0]);

        $btn.prop('disabled', true).text(yadl_vars.importing || 'Importing...');
        showProgress('yadl-import-settings');

        $.ajax({
            url: ajaxurl, type: 'POST', data: formData, processData: false, contentType: false,
            success: function (res) {
                $btn.prop('disabled', false).html($btn.data('original-text'));
                showResult('yadl-import-settings', res.success, res.data);
            },
            error: function () {
                $btn.prop('disabled', false).html($btn.data('original-text'));
                showResult('yadl-import-settings', false, 'Server Error');
            }
        });
    });

    // Settings Reset
    bindConfirmAction('#yadl-reset-settings-btn', function ($btn) {
        $btn.prop('disabled', true).text(yadl_vars.resetting || 'Resetting...');
        showProgress('yadl-reset-settings');

        $.post(ajaxurl, { action: 'yadl_reset_settings', nonce: yadl_vars.nonce }, function (res) {
            $btn.prop('disabled', false).html($btn.data('original-text'));
            showResult('yadl-reset-settings', res.success, res.data);
        }).fail(function () {
            $btn.prop('disabled', false).html($btn.data('original-text'));
            showResult('yadl-reset-settings', false, 'Server Error');
        });
    });

    // Content Import
    bindConfirmAction('#yadl-import-content-btn', function ($btn) {
        var fileInput = $('#yadl-import-content-file')[0];
        if (fileInput.files.length === 0) {
            showResult('yadl-import-content', false, yadl_vars.select_file_msg || 'Select a file first');
            $btn.html($btn.data('original-text'));
            return;
        }

        var formData = new FormData();
        formData.append('action', 'yadl_import_content');
        formData.append('nonce', yadl_vars.nonce);
        formData.append('import_file', fileInput.files[0]);
        formData.append('overwrite', $('#yadl-import-overwrite').is(':checked') ? 1 : 0);

        $btn.prop('disabled', true).text(yadl_vars.importing || 'Importing...');
        showProgress('yadl-import-content');

        $.ajax({
            url: ajaxurl, type: 'POST', data: formData, processData: false, contentType: false,
            success: function (res) {
                $btn.prop('disabled', false).html($btn.data('original-text'));
                showResult('yadl-import-content', res.success, res.data);
            },
            error: function () {
                $btn.prop('disabled', false).html($btn.data('original-text'));
                showResult('yadl-import-content', false, 'Server Error');
            }
        });
    });

    var $themeSelect = $('#yadl_theme_selector'); function updateThemeSettings() { var selected = $themeSelect.val(); $('.yadl-dynamic-field').closest('tr').hide(); var groupClass = ''; if (selected === 'modern-card') groupClass = '.modern-group'; else if (selected === 'minimal-list') groupClass = '.minimal-group'; else if (selected === 'table-style') groupClass = '.table-group'; if (groupClass) $(groupClass).closest('tr').show(); } if ($themeSelect.length) { $themeSelect.on('change', updateThemeSettings); updateThemeSettings(); setTimeout(updateThemeSettings, 100); }
});