/**
 * Ikreate Demo Importer - admin script.
 *
 * Modules (all inside one closure):
 *  1. Screens          - switch between the demo library and the manual import.
 *  2. Library filters  - search and filter chips with animated (FLIP) transitions.
 *  3. Images           - fade cards' screenshots in when they have loaded.
 *  4. Wizard           - step navigation, plugin selection counter.
 *  5. Manual import    - file pickers, menu detection, client-side checks.
 *  6. Import           - progress screen and the AJAX step chain.
 *
 * Markup hooks are data attributes (data-action, data-role); classes are for state only.
 */
(function ($) {
    'use strict';

    if (typeof ikreate_ajax_data === 'undefined') {
        return;
    }

    var settings = ikreate_ajax_data;
    var i18n = settings.i18n || {};

    // Rough progress (%) reached when each AJAX step starts.
    var PROGRESS = {
        ikreate_themes_install_demo: 10,
        ikreate_themes_install_plugin: 22,
        ikreate_themes_ajax_download_files: 38,
        ikreate_themes_import_xml: 55,
        ikreate_themes_customizer_import: 75,
        ikreate_themes_menu_import: 82,
        ikreate_themes_importing_widget: 88,
        ikreate_themes_import_redux: 94,
        ikreate_themes_finalize_elementor: 97
    };

    // Allowed extensions for the manual import, per file field.
    var MANUAL_FILES = {
        content_xml: ['xml'],
        widget_wie: ['wie', 'json'],
        customizer_dat: ['dat']
    };

    var EASE = 'cubic-bezier(0.2, 0.8, 0.2, 1)';

    function text(key, fallback) {
        return i18n[key] || fallback;
    }

    $(function () {
        var $app = $('#ikdi-app');

        if (!$app.length) {
            return;
        }

        var $screens = $('#ikdi-screens');
        var $progress = $('#ikdi-progress');
        var grid = document.getElementById('ikdi-grid');

        /* ====================================================================
         * 1. Screens
         * ================================================================== */

        function showScreen(name) {
            $screens.children('.ikdi-screen').removeClass('is-active');
            $('#ikdi-screen-' + name).addClass('is-active');

            // The button that leads to the screen we are already on is hidden.
            $('[data-action="switch"]').each(function () {
                $(this).prop('hidden', $(this).attr('data-screen') === name);
            });
        }

        $app.on('click', '[data-action="switch"]', function () {
            showScreen($(this).attr('data-screen'));
            window.scrollTo(0, 0);
        });

        /* ====================================================================
         * 2. Library filters (search + chips) with FLIP animation
         * ================================================================== */

        var filters = { tags: '*', builder: '*', query: '' };
        var canAnimate = typeof Element.prototype.animate === 'function' &&
            !(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
        var leaving = [];
        var settleTimer = null;
        var searchTimer = null;

        function hasToken(list, token) {
            return (' ' + list + ' ').indexOf(' ' + token + ' ') !== -1;
        }

        function matches(card) {
            var $card = $(card);

            if (filters.tags !== '*' && !hasToken($card.attr('data-tags') || '', filters.tags)) {
                return false;
            }
            if (filters.builder !== '*' && !hasToken($card.attr('data-builder') || '', filters.builder)) {
                return false;
            }
            return !filters.query || ($card.attr('data-name') || '').indexOf(filters.query) !== -1;
        }

        function resetLeavingCard(card) {
            card.style.position = '';
            card.style.left = '';
            card.style.top = '';
            card.style.width = '';
            card.style.height = '';
            card.style.margin = '';
            card.style.pointerEvents = '';
        }

        // Hide the cards that finished fading out and release the grid height.
        function settle() {
            clearTimeout(settleTimer);
            $.each(leaving, function (index, card) {
                if (card.getAnimations) {
                    $.each(card.getAnimations(), function (i, animation) {
                        animation.cancel();
                    });
                }
                resetLeavingCard(card);
                card.hidden = true;
            });
            leaving = [];
            if (grid) {
                grid.style.minHeight = '';
            }
        }

        function applyFilters() {
            if (!grid) {
                return;
            }

            settle();

            var cards = $(grid).children('.ikdi-card').get();
            var visibleCount = 0;

            if (!canAnimate) {
                $.each(cards, function (index, card) {
                    var show = matches(card);
                    card.hidden = !show;
                    visibleCount += show ? 1 : 0;
                });
                $('#ikdi-no-results').prop('hidden', visibleCount > 0);
                return;
            }

            // FIRST: where every visible card is now.
            var gridRect = grid.getBoundingClientRect();
            var first = [];
            $.each(cards, function (index, card) {
                if (card.getAnimations) {
                    $.each(card.getAnimations(), function (i, animation) {
                        animation.cancel();
                    });
                }
                first[index] = card.hidden ? null : card.getBoundingClientRect();
            });

            var entering = [];
            var staying = [];
            var going = [];

            $.each(cards, function (index, card) {
                var show = matches(card);
                visibleCount += show ? 1 : 0;

                if (show && card.hidden) {
                    entering.push(card);
                } else if (show) {
                    staying.push({ card: card, from: first[index] });
                } else if (!card.hidden) {
                    going.push({ card: card, from: first[index] });
                }
            });

            $('#ikdi-no-results').prop('hidden', visibleCount > 0);

            if (!entering.length && !going.length) {
                return;
            }

            // Keep the grid from collapsing while cards fade out.
            grid.style.minHeight = gridRect.height + 'px';

            // Cards that leave stay where they are, out of the layout flow.
            $.each(going, function (index, item) {
                var card = item.card;
                card.style.position = 'absolute';
                card.style.left = (item.from.left - gridRect.left) + 'px';
                card.style.top = (item.from.top - gridRect.top) + 'px';
                card.style.width = item.from.width + 'px';
                card.style.height = item.from.height + 'px';
                card.style.margin = '0';
                card.style.pointerEvents = 'none';
            });

            $.each(entering, function (index, card) {
                card.hidden = false;
            });

            // LAST + INVERT + PLAY: slide staying cards from their old to their new position.
            $.each(staying, function (index, item) {
                var last = item.card.getBoundingClientRect();
                var dx = item.from.left - last.left;
                var dy = item.from.top - last.top;

                if (dx || dy) {
                    item.card.animate(
                        [
                            { transform: 'translate(' + dx + 'px, ' + dy + 'px)' },
                            { transform: 'none' }
                        ],
                        { duration: 450, easing: EASE }
                    );
                }
            });

            $.each(entering, function (index, card) {
                card.animate(
                    [
                        { opacity: 0, transform: 'scale(0.85)' },
                        { opacity: 1, transform: 'none' }
                    ],
                    { duration: 420, delay: 120, easing: EASE, fill: 'backwards' }
                );
            });

            $.each(going, function (index, item) {
                item.card.animate(
                    [
                        { opacity: 1, transform: 'scale(1)' },
                        { opacity: 0, transform: 'scale(0.85)' }
                    ],
                    { duration: 300, easing: 'ease-out', fill: 'forwards' }
                );
                leaving.push(item.card);
            });

            settleTimer = setTimeout(settle, 560);
        }

        $app.on('click', '.ikdi-chip', function () {
            var $chip = $(this);
            var $group = $chip.closest('.ikdi-filter');

            $group.find('.ikdi-chip').removeClass('is-active').attr('aria-pressed', 'false');
            $chip.addClass('is-active').attr('aria-pressed', 'true');
            filters[$group.attr('data-group')] = $chip.attr('data-filter');
            applyFilters();
        });

        $('#ikdi-search').on('input', function () {
            var value = $.trim($(this).val()).toLowerCase();

            clearTimeout(searchTimer);
            searchTimer = setTimeout(function () {
                filters.query = value;
                applyFilters();
            }, 120);
        });

        // The staggered intro animation only runs once.
        setTimeout(function () {
            $('#ikdi-grid').removeClass('ikdi-grid--intro');
        }, 1600);

        /* ====================================================================
         * 3. Images
         * ================================================================== */

        function markLoaded(media) {
            $(media).addClass('is-loaded');
        }

        $('.ikdi-card__media').each(function () {
            var media = this;
            var img = $(media).find('.ikdi-card__img')[0];

            if (!img || (img.complete && img.naturalWidth)) {
                markLoaded(media);
                return;
            }

            $(img).on('load error', function () {
                markLoaded(media);
            });

            // Never leave a screenshot invisible.
            setTimeout(function () {
                markLoaded(media);
            }, 6000);
        });

        /* ====================================================================
         * 4. Wizard
         * ================================================================== */

        function stepKeys($wizard) {
            return $wizard.find('.ikdi-step').map(function () {
                return $(this).attr('data-step');
            }).get();
        }

        function showStep($wizard, index) {
            var keys = stepKeys($wizard);
            var last = keys.length - 1;

            index = Math.max(0, Math.min(index, last));
            $wizard.data('index', index);

            $wizard.find('.ikdi-step').each(function (position) {
                $(this).prop('hidden', position !== index);
            });

            $wizard.find('.ikdi-steps__item[data-step]').each(function () {
                var position = $.inArray($(this).attr('data-step'), keys);

                $(this).toggleClass('is-current', position === index);
                $(this).toggleClass('is-done', position !== -1 && position < index);
            });

            var $prev = $wizard.find('[data-action="prev"]');
            if (index === 0) {
                $prev.prop('hidden', $prev.attr('data-first') !== 'grid');
                $prev.text(text('back_to_demos', 'Back to demos'));
            } else {
                $prev.prop('hidden', false).text(text('back', 'Back'));
            }

            $wizard.find('[data-action="next"]').prop('hidden', index === last);
            $wizard.find('[data-action="start"]').prop('hidden', index !== last);
        }

        function openWizard(slug) {
            var $wizard = $('#ikdi-wizard-' + slug);

            if (!$wizard.length) {
                return;
            }

            $('#ikdi-library').prop('hidden', true);
            $wizard.prop('hidden', false);
            showStep($wizard, 0);
            window.scrollTo(0, 0);
        }

        function closeWizard($wizard) {
            $wizard.prop('hidden', true);
            $('#ikdi-library').prop('hidden', false);
            window.scrollTo(0, 0);
        }

        $app.on('click', '[data-action="open-wizard"]', function () {
            openWizard($(this).attr('data-demo'));
        });

        $app.on('click', '[data-action="prev"]', function () {
            var $wizard = $(this).closest('.ikdi-wizard');
            var index = $wizard.data('index') || 0;

            if (index > 0) {
                showStep($wizard, index - 1);
            } else if ($(this).attr('data-first') === 'grid') {
                closeWizard($wizard);
            }
        });

        $app.on('click', '[data-action="next"]', function () {
            var $wizard = $(this).closest('.ikdi-wizard');
            var index = $wizard.data('index') || 0;

            // The manual import checks the chosen files before moving on.
            if ($wizard.attr('data-mode') === 'manual' && stepKeys($wizard)[index] === 'files') {
                var result = collectManualFiles();

                if (result.problems.length) {
                    showManualErrors(result.problems);
                    return;
                }
                hideManualErrors();
            }

            showStep($wizard, index + 1);
            window.scrollTo(0, 0);
        });

        // Plugin checkboxes: highlight the row and update "N of M selected".
        $app.on('change', '[data-role="plugin"]', function () {
            var $plugins = $(this).closest('[data-role="plugins"]');

            $(this).closest('.ikdi-plugin').toggleClass('is-selected', this.checked);
            $plugins.find('[data-role="plugin-selected"]').text(
                $plugins.find('[data-role="plugin"]:checked').length
            );
        });

        $('.ikdi-wizard').each(function () {
            showStep($(this), 0);
        });

        /* ====================================================================
         * 5. Manual import
         * ================================================================== */

        function formatSize(bytes) {
            if (bytes >= 1048576) {
                return (bytes / 1048576).toFixed(1) + ' MB';
            }
            return Math.max(1, Math.round(bytes / 1024)) + ' KB';
        }

        function updateDropzone($zone) {
            var input = $zone.find('.ikdi-dropzone__input')[0];
            var $label = $zone.find('.ikdi-dropzone__file');
            var $remove = $zone.find('[data-action="remove-file"]');

            if (input && input.files && input.files.length) {
                var file = input.files[0];

                $label.text(file.name + ' (' + formatSize(file.size) + ')');
                $zone.addClass('has-file');
                $remove.prop('hidden', false);
            } else {
                $label.text($label.attr('data-empty'));
                $zone.removeClass('has-file');
                $remove.prop('hidden', true);
            }

            if ($zone.attr('data-field') === 'content_xml') {
                detectMenus(input && input.files && input.files.length ? input.files[0] : null);
            }
        }

        $app.on('change', '.ikdi-dropzone__input', function () {
            updateDropzone($(this).closest('.ikdi-dropzone'));
            hideManualErrors();
        });

        $app.on('click', '[data-action="remove-file"]', function () {
            var $zone = $(this).closest('.ikdi-dropzone');

            $zone.find('.ikdi-dropzone__input').val('');
            updateDropzone($zone);
        });

        $app.on('dragover dragenter', '.ikdi-dropzone', function (e) {
            e.preventDefault();
            $(this).addClass('is-dragging');
        });

        $app.on('dragleave dragend drop', '.ikdi-dropzone', function () {
            $(this).removeClass('is-dragging');
        });

        $app.on('drop', '.ikdi-dropzone', function (e) {
            var original = e.originalEvent;
            var files = original && original.dataTransfer ? original.dataTransfer.files : null;

            e.preventDefault();

            if (files && files.length) {
                try {
                    $(this).find('.ikdi-dropzone__input')[0].files = files;
                } catch (error) {
                    return;
                }
                updateDropzone($(this));
                hideManualErrors();
            }
        });

        function showManualErrors(problems) {
            var $box = $('#ikdi-manual-errors');
            var $paragraph = $box.find('p').first().empty();

            $.each(problems, function (index, message) {
                if (index > 0) {
                    $paragraph.append('<br>');
                }
                $paragraph.append(document.createTextNode(message));
            });
            $box.prop('hidden', false);
        }

        function hideManualErrors() {
            $('#ikdi-manual-errors').prop('hidden', true);
        }

        /**
         * Read the chosen manual files and check them in the browser first.
         */
        function collectManualFiles() {
            var formData = new FormData();
            var count = 0;
            var problems = [];
            var maxBytes = parseInt(settings.max_upload_bytes, 10) || 0;

            $.each(MANUAL_FILES, function (field, extensions) {
                var input = document.getElementById('ikdi-file-' + field);

                if (!input || !input.files || !input.files.length) {
                    return;
                }

                var file = input.files[0];
                var extension = file.name.split('.').pop().toLowerCase();

                if ($.inArray(extension, extensions) === -1) {
                    problems.push(file.name + ' ' + text('bad_ext', 'has the wrong file type. Expected:') + ' .' + extensions.join(', .'));
                } else if (maxBytes && file.size > maxBytes) {
                    problems.push(file.name + ' ' + text('too_large', 'is larger than the maximum upload size of this server:') + ' ' + settings.max_upload_label);
                } else {
                    formData.append(field, file);
                    count++;
                }
            });

            if (!problems.length && !count) {
                problems.push(text('no_files', 'Please choose at least one file to import.'));
            }

            return { formData: formData, problems: problems };
        }

        /* ---- Menu detection: read the menu names from the content file ---- */

        function decodeEntities(value) {
            var textarea = document.createElement('textarea');

            textarea.innerHTML = value;
            return textarea.value;
        }

        function normalize(value) {
            return String(value).toLowerCase().replace(/[^a-z0-9]/g, '');
        }

        function readMenuNames(xml) {
            var names = [];
            var itemStart = xml.indexOf('<item>');
            var header = itemStart > -1 ? xml.slice(0, itemStart) : xml;
            var termPattern = /<wp:term>([\s\S]*?)<\/wp:term>/g;
            var term;

            while ((term = termPattern.exec(header)) !== null) {
                if (!/<wp:term_taxonomy>\s*(?:<!\[CDATA\[)?nav_menu/.test(term[1])) {
                    continue;
                }

                var name = /<wp:term_name>\s*(?:<!\[CDATA\[)?([\s\S]*?)(?:\]\]>)?\s*<\/wp:term_name>/.exec(term[1]);

                if (name && $.trim(name[1]) !== '') {
                    names.push(decodeEntities($.trim(name[1])));
                }
            }

            return names;
        }

        function clearMenuSuggestions() {
            $('#ikdi-menu-names').empty();
            $('[data-role="menu-hint"]').prop('hidden', true).text('');
            $('[data-role="menu-input"][data-auto="1"]').val('').removeAttr('data-auto');
        }

        function prefillMenus(names) {
            $('[data-role="menu-input"]').each(function () {
                var $input = $(this);
                var key = normalize($input.attr('data-location'));
                var label = normalize($input.closest('.ikdi-field').find('.ikdi-field__label').clone().children().remove().end().text());

                if ($input.val() !== '' || $input.attr('data-touched') === '1') {
                    return;
                }

                $.each(names, function (index, name) {
                    var menu = normalize(name);

                    if (menu && (menu === key || menu === label || (menu.length >= 3 && label.indexOf(menu) === 0))) {
                        $input.val(name).attr('data-auto', '1');
                        return false;
                    }
                });
            });
        }

        function detectMenus(file) {
            clearMenuSuggestions();

            if (!file || !file.slice || !file.slice(0, 1).text || !$('#ikdi-menu-names').length) {
                return;
            }

            // The terms are at the top of a WXR file, so the first part is enough.
            file.slice(0, 5 * 1024 * 1024).text().then(function (xml) {
                var names = readMenuNames(xml);

                if (!names.length) {
                    return;
                }

                var $list = $('#ikdi-menu-names');

                $.each(names, function (index, name) {
                    $list.append($('<option>').attr('value', name));
                });

                $('[data-role="menu-hint"]')
                    .text(text('menus_found', 'Menus found in your content file:') + ' ' + names.join(', '))
                    .prop('hidden', false);

                prefillMenus(names);
            }, function () {
                return;
            });
        }

        // Remember when the user typed a menu name, so it is never overwritten.
        $app.on('input', '[data-role="menu-input"]', function () {
            $(this).attr('data-touched', '1').removeAttr('data-auto');
        });

        /* ====================================================================
         * 6. Import: start, progress screen and AJAX chain
         * ================================================================== */

        $app.on('click', '[data-action="start"]', function () {
            var $wizard = $(this).closest('.ikdi-wizard');
            var reset = $wizard.find('[data-role="reset"]').is(':checked');
            var excludeImages = $wizard.find('[data-role="exclude-images"]').is(':checked');
            var plugins = $wizard.find('[data-role="plugin"]:checked').map(function () {
                return $(this).val();
            }).get();

            if (reset && !window.confirm(text('confirm_reset', 'Are you sure you want to reset your website?'))) {
                return;
            }

            if ($wizard.attr('data-mode') === 'manual') {
                var files = collectManualFiles();

                if (files.problems.length) {
                    showManualErrors(files.problems);
                    showStep($wizard, 0);
                    return;
                }

                var menus = {};
                $('[data-role="menu-input"]').each(function () {
                    var name = $.trim($(this).val());

                    if (name !== '') {
                        menus[$(this).attr('data-location')] = name;
                    }
                });

                showProgress();
                uploadManual(files.formData, {
                    reset: reset,
                    excludeImages: excludeImages,
                    plugins: plugins,
                    homeSlug: $.trim($('#ikdi-home-slug').val()),
                    blogSlug: $.trim($('#ikdi-blog-slug').val()),
                    menus: menus
                });
                return;
            }

            showProgress();
            runStep({
                demo: $wizard.attr('data-demo'),
                reset: reset,
                excludeImages: excludeImages,
                plugins: plugins,
                next_step: 'ikreate_themes_install_demo',
                next_step_message: text('preparing', 'Preparing to import...')
            });
        });

        function showProgress() {
            $screens.prop('hidden', true);
            $('.ikdi-header__actions').prop('hidden', true);
            $('#ikdi-progress-log').empty();
            $('#ikdi-progress-actions').empty();
            $('#ikdi-progress-icon').html('<span class="ikdi-spinner"></span>');
            $('#ikdi-progress-title').text(text('import_title', 'Importing your demo'));
            $progress.removeClass('is-success is-error').prop('hidden', false);
            setBar(3);
            window.scrollTo(0, 0);
        }

        function setBar(percent) {
            $('#ikdi-progress-fill').css('width', percent + '%');
            $('#ikdi-progress-bar').attr('aria-valuenow', percent);
        }

        function setCurrent(html) {
            $('#ikdi-progress-current').html(html || '');
        }

        function appendLog(html) {
            var log = document.getElementById('ikdi-progress-log');

            if (html) {
                $('<li>').html(html).appendTo(log);
                log.scrollTop = log.scrollHeight;
            }
        }

        function finish() {
            setBar(100);
            $progress.addClass('is-success');
            $('#ikdi-progress-icon').html('<span class="dashicons dashicons-yes-alt"></span>');
            $('#ikdi-progress-title').text(text('done_title', 'Import completed successfully!'));
            $('#ikdi-progress-current').text(text('done_text', 'Your demo has been imported. Your website is ready.'));

            $('#ikdi-progress-actions').empty().append(
                $('<a>', {
                    'class': 'button button-primary button-hero',
                    href: settings.home_url,
                    target: '_blank',
                    rel: 'noopener noreferrer',
                    text: text('view_site', 'View website')
                }),
                $('<a>', {
                    'class': 'button button-hero',
                    href: '',
                    text: text('import_another', 'Import another demo')
                })
            );
        }

        function fail(html) {
            $progress.addClass('is-error');
            $('#ikdi-progress-icon').html('<span class="dashicons dashicons-warning"></span>');
            $('#ikdi-progress-title').text(text('error_title', 'The import could not be completed'));
            setCurrent(html || $('<div>').text(text('unknown_error', 'Unknown error occurred.')).html());

            $('#ikdi-progress-actions').empty().append(
                $('<a>', {
                    'class': 'button button-primary button-hero',
                    href: '',
                    text: text('try_again', 'Try again')
                })
            );
        }

        function requestError(xhr) {
            var detail;

            if (xhr && xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) {
                return xhr.responseJSON.data.message;
            }

            if (!xhr || xhr.status === 0) {
                detail = text('network_error', 'Network error or request timeout.');
            } else if (xhr.status === 403) {
                detail = text('forbidden_error', 'Access forbidden. Please check your permissions.');
            } else if (xhr.status >= 500) {
                detail = text('server_error', 'Server error. Please try again later.');
            } else {
                detail = xhr.statusText || text('unknown_error', 'Unknown error occurred.');
            }

            return $('<div>').text(text('request_failed', 'Request failed: ') + detail).html();
        }

        function handleResponse(response, info) {
            if (!response || typeof response !== 'object') {
                fail();
                return;
            }

            if (response.success === false) {
                fail(response.data && response.data.message ? response.data.message : '');
                return;
            }

            if (response.error) {
                fail(response.error_message || '');
                return;
            }

            appendLog(response.complete_message);

            if (!response.next_step) {
                finish();
                return;
            }

            var next = {
                demo: response.demo || info.demo,
                reset: info.reset,
                plugins: info.plugins,
                excludeImages: typeof response.excludeImages !== 'undefined' ? response.excludeImages === 'true' : info.excludeImages,
                next_step: response.next_step,
                next_step_message: response.next_step_message || ''
            };

            setTimeout(function () {
                runStep(next);
            }, 500);
        }

        function runStep(info) {
            setCurrent(info.next_step_message);

            if (PROGRESS[info.next_step]) {
                setBar(PROGRESS[info.next_step]);
            }

            $.ajax({
                url: ajaxurl,
                type: 'POST',
                dataType: 'json',
                timeout: 600000,
                data: {
                    action: info.next_step,
                    demo: info.demo,
                    reset: info.reset ? 'true' : 'false',
                    excludeImages: info.excludeImages ? 'true' : 'false',
                    plugins: info.plugins,
                    security: settings.nonce
                },
                success: function (response) {
                    handleResponse(response, info);
                },
                error: function (xhr) {
                    fail(requestError(xhr));
                }
            });
        }

        function uploadManual(formData, options) {
            formData.append('action', 'ikreate_themes_manual_upload');
            formData.append('security', settings.nonce);
            formData.append('reset', options.reset ? 'true' : 'false');
            formData.append('excludeImages', options.excludeImages ? 'true' : 'false');
            formData.append('home_slug', options.homeSlug);
            formData.append('blog_slug', options.blogSlug);

            $.each(options.menus, function (location, name) {
                formData.append('menus[' + location + ']', name);
            });

            setCurrent($('<div>').text(text('uploading', 'Uploading and checking your files...')).html());
            setBar(6);

            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                dataType: 'json',
                timeout: 600000,
                success: function (response) {
                    handleResponse(response, {
                        demo: 'manual',
                        reset: options.reset,
                        excludeImages: options.excludeImages,
                        plugins: options.plugins
                    });
                },
                error: function (xhr) {
                    fail(requestError(xhr));
                }
            });
        }
    });
})(jQuery);
