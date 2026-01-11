/**
 * Theme Demo Importer Scripts
 * Corrected for WordPress Plugin Guidelines
 */

(function ($) {
    'use strict';

    // Wait for DOM to be ready
    $(document).ready(function () {

        /**
         * Preview Demo Handler
         */
        $('.ikreate-theme-demo-buttons .preview').on('click', function (e) {
            e.preventDefault();
            var href = $(this).attr('href');
            var $iframe = $('#demo-preview iframe');

            if (href) {
                $iframe.attr('src', href);
                $('#demo-preview').addClass('active');
                $('html, body').animate({ scrollTop: 0 }, 'slow');
                
                // Add ARIA attributes for accessibility
                $('#demo-preview').attr('aria-hidden', 'false');
            }
        });

        /**
         * Close Preview Handler
         */
        $('.preview-close').on('click', function (e) {
            e.preventDefault();
            $('#demo-preview').removeClass('active');
            var $iframe = $('#demo-preview iframe');
            $iframe.attr('src', '');
            $('#demo-preview').attr('aria-hidden', 'true');
        });

        /**
         * Open Modal Handler
         */
        $('.ikreate-theme-modal-button').on('click', function (e) {
            e.preventDefault();
            $('body').addClass('ikreate-theme-modal-opened');
            var modalId = $(this).attr('href');

            if (modalId) {
                $(modalId).fadeIn();
                $('html, body').animate({ scrollTop: 0 }, 'slow');
                
                // Focus trap for accessibility
                $(modalId).attr('aria-hidden', 'false');
                $(modalId).find('.ikreate-theme-import-demo').first().focus();
            }
        });

        /**
         * Close Modal Handler
         */
        $('.ikreate-theme-modal-back, .ikreate-theme-modal-cancel').on('click', function (e) {
            e.preventDefault();
            $('body').removeClass('ikreate-theme-modal-opened');
            $('.ikreate-theme-modal').hide().attr('aria-hidden', 'true');
            $('html, body').animate({ scrollTop: 0 }, 'slow');
        });

        /**
         * Demo Import Handler
         */
        $('body').on('click', '.ikreate-theme-import-demo', function (e) {
            e.preventDefault();

            var $el = $(this);
            var demo = $el.attr('data-demo-slug');
            var $resetCheckbox = $('#checkbox-reset-' + demo);
            var $excludeImagesCheckbox = $('#checkbox-exclude-image-' + demo);
            var reset = $resetCheckbox.length ? $resetCheckbox.is(':checked') : false;
            var excludeImages = $excludeImagesCheckbox.length ? $excludeImagesCheckbox.is(':checked') : false;
            var confirmMessage;

            // Validate required data
            if (!demo) {
                console.error('Demo slug is missing');
                showUserMessage('error', 'Demo slug is missing. Please try again.');
                return;
            }

            // Check if ajax data is available
            if (typeof ikreate_ajax_data === 'undefined') {
                console.error('ikreate_ajax_data is not defined');
                showUserMessage('error', 'Configuration error. Please refresh the page and try again.');
                return;
            }

            // Set confirmation message
            if (reset) {
                confirmMessage = ikreate_ajax_data.confirm_reset || 'Are you sure you want to proceed? Resetting the database will delete all your existing content, including posts, pages, and media. This action cannot be undone.';
            } else {
                confirmMessage = ikreate_ajax_data.confirm_import || 'Are you sure you want to import this demo?';
            }

            // Confirm action - use WordPress-style confirmation
            if (!confirm(confirmMessage)) {
                return;
            }

            // Disable the button to prevent multiple clicks
            $el.prop('disabled', true).text(ikreate_ajax_data.importing_text || 'Importing...');

            // Scroll to top
            $('html, body').animate({ scrollTop: 0 }, 'slow');

            // Hide modal and show progress
            $('#ikreate-theme-modal-' + demo).hide().attr('aria-hidden', 'true');
            $('#ikreate-theme-import-progress').show().attr('aria-live', 'polite');

            // Show initial message
            var prepareMessage = ikreate_ajax_data.prepare_importing || 'Preparing import...';
            $('#ikreate-theme-import-progress .ikreate-theme-import-progress-message')
                .html(prepareMessage)
                .fadeIn();

            // Prepare info object
            var info = {
                demo: demo,
                reset: reset,
                excludeImages: excludeImages,
                next_step: 'ikreate_themes_install_demo',
                next_step_message: reset ? (ikreate_ajax_data.reset_database || 'Resetting database...') : (ikreate_ajax_data.prepare_importing || 'Preparing to import demo...')
            };

            // Start import process
            setTimeout(function () {
                doAjax(info);
            }, 1000);
        });

        /**
         * AJAX Handler for Demo Import
         *
         * @param {Object} info - Import information object
         */
        function doAjax(info) {
            if (info.next_step) {
                // Validate required data
                if (typeof ajaxurl === 'undefined') {
                    console.error('ajaxurl is not defined');
                    showError();
                    return;
                }

                if (typeof ikreate_ajax_data === 'undefined' || !ikreate_ajax_data.nonce) {
                    console.error('Security nonce is missing');
                    showError();
                    return;
                }

                var data = {
                    action: info.next_step,
                    demo: info.demo,
                    reset: info.reset ? 'true' : 'false',
                    excludeImages: info.excludeImages ? 'true' : 'false',
                    security: ikreate_ajax_data.nonce
                };

                // Add additional data based on the step
                if (info.excludeImages) {
                    data.excludeImages = info.excludeImages;
                }

                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: data,
                    dataType: 'json',
                    timeout: 120000, // 120 second timeout for longer operations
                    beforeSend: function () {
                        if (info.next_step_message) {
                            $('#ikreate-theme-import-progress .ikreate-theme-import-progress-message')
                                .hide()
                                .html(info.next_step_message)
                                .fadeIn();
                        }
                    },
                    success: function (response) {
                        // Validate response
                        if (!response || typeof response !== 'object') {
                            console.error('Invalid response format:', response);
                            showError();
                            return;
                        }

                        // Check for errors
                        if (response.error) {
                            console.error('Import error:', response.error_message || response.message || 'Unknown error');
                            showError(response.error_message || response.message);
                            return;
                        }

                        // Show completion message if available
                        if (response.complete_message) {
                            $('#ikreate-theme-import-progress .ikreate-theme-import-progress-message')
                                .hide()
                                .html(response.complete_message)
                                .fadeIn();
                        }

                        // Continue to next step if available
                        if (response.next_step) {
                            // Update info with response data
                            var nextInfo = {
                                demo: response.demo || info.demo,
                                reset: info.reset,
                                excludeImages: response.excludeImages || info.excludeImages,
                                next_step: response.next_step,
                                next_step_message: response.next_step_message || ''
                            };

                            setTimeout(function () {
                                doAjax(nextInfo);
                            }, 2000);
                        } else {
                            // Import complete
                            var successMessage = ikreate_ajax_data.import_success || 'Import completed successfully!';
                            $('#ikreate-theme-import-progress .ikreate-theme-import-progress-message')
                                .html(successMessage);
                            $('#ikreate-theme-import-progress').addClass('import-success');
                            
                            // Re-enable import buttons
                            $('.ikreate-theme-import-demo').prop('disabled', false).text(ikreate_ajax_data.import_demo_text || 'Import Demo');
                        }
                    },
                    error: function (xhr, status, error) {
                        console.error('AJAX Error:', {
                            status: xhr.status,
                            statusText: xhr.statusText,
                            error: error,
                            responseText: xhr.responseText
                        });

                        var errorMsg = 'Request failed: ';
                        if (xhr.status === 0) {
                            errorMsg += 'Network error or request timeout.';
                        } else if (xhr.status === 403) {
                            errorMsg += 'Access forbidden. Please check your permissions.';
                        } else if (xhr.status === 500) {
                            errorMsg += 'Server error. Please try again later.';
                        } else {
                            errorMsg += xhr.statusText || 'Unknown error occurred.';
                        }

                        showError(errorMsg);
                        
                        // Re-enable import buttons on error
                        $('.ikreate-theme-import-demo').prop('disabled', false).text(ikreate_ajax_data.import_demo_text || 'Import Demo');
                    }
                });
            }
        }

        /**
         * Show error message
         *
         * @param {string} customMessage - Optional custom error message
         */
        function showError(customMessage) {
            var errorMessage = customMessage || (ikreate_ajax_data.import_error || 'Import failed. Please try again.');
            $('#ikreate-theme-import-progress .ikreate-theme-import-progress-message')
                .html(errorMessage);
            $('#ikreate-theme-import-progress').addClass('import-error');
            
            // Add retry button
            var retryButton = '<p style="margin-top: 15px;"><button class="button button-primary retry-import">' + 
                (ikreate_ajax_data.retry_text || 'Try Again') + 
                '</button></p>';
            $('#ikreate-theme-import-progress .ikreate-theme-import-progress-message').append(retryButton);
            
            // Bind retry event
            $('.retry-import').on('click', function() {
                location.reload();
            });
        }

        /**
         * Show user message (toast/notification style)
         *
         * @param {string} type - Message type (error, warning, success, info)
         * @param {string} message - Message text
         */
        function showUserMessage(type, message) {
            // Remove existing messages
            $('.ikreate-demo-notice').remove();
            
            var noticeClass = 'notice notice-' + type;
            var noticeHtml = '<div class="ikreate-demo-notice ' + noticeClass + ' is-dismissible" style="margin: 15px 0; padding: 10px 15px;">' +
                '<p>' + message + '</p>' +
                '<button type="button" class="notice-dismiss">' +
                '<span class="screen-reader-text">Dismiss this notice.</span>' +
                '</button>' +
                '</div>';
            
            $('.ikreate-theme-demo-importer-wrap').prepend(noticeHtml);
            
            // Auto-remove after 5 seconds for success/info messages
            if (type === 'success' || type === 'info') {
                setTimeout(function() {
                    $('.ikreate-demo-notice').fadeOut(300, function() {
                        $(this).remove();
                    });
                }, 5000);
            }
            
            // Bind dismiss event
            $('.ikreate-demo-notice .notice-dismiss').on('click', function() {
                $(this).closest('.ikreate-demo-notice').fadeOut(300, function() {
                    $(this).remove();
                });
            });
        }

        /**
         * Initialize Isotope Filtering
         */
        function initIsotopeFiltering() {
            var $filterContainer = $('.ikreate-theme-tab-filter');
            if ($filterContainer.length === 0) {
                return;
            }

            // Check for required libraries
            if (typeof $.fn.isotope === 'undefined') {
                console.warn('Isotope library is not loaded. Grid filtering will not work.');
                return;
            }

            if (typeof $.fn.imagesLoaded === 'undefined') {
                console.warn('imagesLoaded library is not loaded. Grid filtering may not work properly.');
            }

            var $grid = $('.ikreate-theme-demo-box-wrap');
            var filters = {};

            // Set first tab as active
            $('.ikreate-theme-tab-group').each(function () {
                $(this).find('.ikreate-theme-tab:first').addClass('ikreate-theme-active');
            });

            // Initialize Isotope
            function initIsotope() {
                $grid.isotope({
                    layoutMode: 'fitRows',
                    itemSelector: '.ikreate-theme-demo-box',
                    fitRows: {
                        gutter: 16
                    },
                    transitionDuration: '0.4s',
                    hiddenStyle: {
                        opacity: 0,
                        transform: 'scale(0.001)'
                    },
                    visibleStyle: {
                        opacity: 1,
                        transform: 'scale(1)'
                    }
                });
            }

            // Use imagesLoaded if available, otherwise initialize directly
            if (typeof $.fn.imagesLoaded !== 'undefined') {
                $grid.imagesLoaded(function () {
                    initIsotope();
                });
            } else {
                // Fallback: wait a bit for images to load
                setTimeout(function() {
                    initIsotope();
                }, 500);
            }

            /**
             * Handle filter clicks
             */
            $('.ikreate-theme-tab-group').on('click', '.ikreate-theme-tab', function (event) {
                event.preventDefault();
                
                var $button = $(event.currentTarget);
                var $buttonGroup = $button.parents('.ikreate-theme-tab-group');
                var filterGroup = $buttonGroup.attr('data-filter-group');
                var filterValue = $button.attr('data-filter');
                
                if (filterGroup && filterValue) {
                    filters[filterGroup] = filterValue;
                    var combinedFilter = concatValues(filters);
                    $grid.isotope({ filter: combinedFilter });
                }
            });

            /**
             * Handle active state
             */
            $('.ikreate-theme-tab-group').each(function (i, buttonGroup) {
                var $buttonGroup = $(buttonGroup);
                $buttonGroup.on('click', '.ikreate-theme-tab', function (event) {
                    $buttonGroup.find('.ikreate-theme-active').removeClass('ikreate-theme-active');
                    $(event.currentTarget).addClass('ikreate-theme-active');
                });
            });

            /**
             * Concatenate filter values
             *
             * @param {Object} obj - Filter object
             * @return {string} Combined filter string
             */
            function concatValues(obj) {
                var value = '';
                for (var prop in obj) {
                    if (obj.hasOwnProperty(prop)) {
                        value += obj[prop];
                    }
                }
                return value || '*'; // Show all if no filters
            }
        }

        // Initialize Isotope when DOM is ready
        initIsotopeFiltering();

        /**
         * Escape key to close preview and modals
         */
        $(document).on('keyup', function(e) {
            if (e.key === 'Escape' || e.keyCode === 27) {
                // Close preview
                if ($('#demo-preview').hasClass('active')) {
                    $('#demo-preview').removeClass('active');
                    $('#demo-preview iframe').attr('src', '');
                    $('#demo-preview').attr('aria-hidden', 'true');
                    return;
                }
                
                // Close modals
                var $openModal = $('.ikreate-theme-modal:visible');
                if ($openModal.length > 0) {
                    $('body').removeClass('ikreate-theme-modal-opened');
                    $openModal.hide().attr('aria-hidden', 'true');
                }
            }
        });

        /**
         * Handle click outside modal to close
         */
        $(document).on('click', function(e) {
            if ($(e.target).hasClass('ikreate-theme-modal')) {
                $('body').removeClass('ikreate-theme-modal-opened');
                $(e.target).hide().attr('aria-hidden', 'true');
            }
        });

        /**
         * Improve accessibility for modal focus trap
         */
        $(document).on('keydown', '.ikreate-theme-modal', function(e) {
            if (e.keyCode === 9) { // Tab key
                var $modal = $(this);
                var focusableElements = $modal.find('button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])');
                var firstElement = focusableElements.first();
                var lastElement = focusableElements.last();

                if (e.shiftKey) {
                    // Shift + Tab
                    if ($(document.activeElement).is(firstElement)) {
                        e.preventDefault();
                        lastElement.focus();
                    }
                } else {
                    // Tab
                    if ($(document.activeElement).is(lastElement)) {
                        e.preventDefault();
                        firstElement.focus();
                    }
                }
            }
        });

    }); // End document ready

})(jQuery);