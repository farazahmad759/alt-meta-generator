/**
 * Alt Meta Generator Admin JavaScript
 */

(function ($) {
    'use strict';

    // Global variables
    let currentPage = 1;
    let currentFilters = {};
    let selectedImages = [];

    // Initialize when document is ready
    $(document).ready(function () {
        console.log('Document ready, amg_ajax object:', typeof amg_ajax !== 'undefined' ? amg_ajax : 'undefined');
        initEventListeners();
        initSelect2();
        loadImages();
    });

    /**
     * Initialize Select2 for filterable dropdowns
     */
    function initSelect2() {
        if (typeof $.fn.select2 !== 'undefined') {
            $('.amg-select2').select2({
                placeholder: 'Search and select content...',
                allowClear: true,
                width: '100%',
                dropdownParent: $('body')
            });
        }
    }

    /**
     * Initialize event listeners
     */
    function initEventListeners() {
        // Filter form submission
        $('#amg-filters-form').on('submit', function (e) {
            e.preventDefault();
            currentPage = 1;
            currentFilters = getFormData($(this));
            loadImages();
        });

        // Clear filters
        $('#clear-filters').on('click', function () {
            $('#amg-filters-form')[0].reset();
            currentFilters = {};
            currentPage = 1;
            loadImages();
        });

        // Select all images
        $('#select-all').on('click', function () {
            $('input[name="selected_images[]"]').prop('checked', true);
            updateSelectedImages();
        });

        // Deselect all images
        $('#deselect-all').on('click', function () {
            $('input[name="selected_images[]"]').prop('checked', false);
            updateSelectedImages();
        });

        // Generate for selected images
        $('#generate-selected').on('click', function () {
            generateForSelected();
        });

        // Individual image checkbox changes
        $(document).on('change', 'input[name="selected_images[]"]', function () {
            updateSelectedImages();
        });

        // View details button
        $(document).on('click', '.amg-view-btn', function () {
            const imageId = $(this).data('id');
            showImageDetails(imageId);
        });

        // Regenerate button
        $(document).on('click', '.amg-regenerate-btn', function () {
            const imageId = $(this).data('id');
            regenerateForImage(imageId);
        });

        // Edit button
        $(document).on('click', '.amg-edit-btn', function () {
            const imageId = $(this).data('id');
            editImage(imageId);
        });

        // Modal close
        $(document).on('click', '.amg-modal-close', function () {
            closeModal();
        });

        // Close modal when clicking outside
        $(document).on('click', '.amg-modal', function (e) {
            if (e.target === this) {
                closeModal();
            }
        });

        // Settings page events
        if ($('#save-settings').length) {
            $('#save-settings').on('click', saveSettings);
            $('#test-api-keys').on('click', testApiKeys);
        }

        // AI Service change handler
        $('#ai_service').on('change', function () {
            const selectedService = $(this).val();
            if (selectedService === 'openai') {
                $('#openai-model-group').show();
            } else {
                $('#openai-model-group').hide();
            }
        });

        // Trigger on page load
        $('#ai_service').trigger('change');
    }

    /**
     * Load images based on current filters and page
     */
    function loadImages() {
        console.log('loadImages called');
        const container = $('#amg-images-container');
        container.html('<div class="amg-loading">' + amg_ajax.strings.loading + '</div>');

        const ajaxData = {
            action: 'amg_get_images',
            nonce: amg_ajax.nonce,
            filters: currentFilters,
            page: currentPage,
            per_page: 20
        };

        console.log('loadImages AJAX data:', ajaxData);

        $.ajax({
            url: amg_ajax.ajax_url,
            type: 'POST',
            data: ajaxData,
            success: function (response) {
                console.log('loadImages success response:', response);
                if (response.success) {
                    displayImages(response.data);
                } else {
                    showNotice('error', response.data || 'Failed to load images');
                }
            },
            error: function (xhr, status, error) {
                console.log('loadImages error:', { xhr, status, error });
                showNotice('error', 'Network error occurred');
            }
        });
    }

    /**
     * Display images in the container
     */
    function displayImages(data) {
        const container = $('#amg-images-container');
        const template = $('#amg-image-template').html();

        if (data.images.length === 0) {
            container.html('<div class="amg-loading">No images found matching your criteria.</div>');
            return;
        }

        let html = '';
        data.images.forEach(function (image) {
            // Ensure all properties exist to prevent undefined errors
            const safeImage = {
                id: image.id || 0,
                title: image.title || 'Untitled',
                thumbnail: image.thumbnail || '',
                alt_text: image.alt_text || 'No alt text',
                date: image.date || '',
                generated_by_plugin: image.generated_by_plugin || false
            };

            let imageHtml = template
                .replace(/\{\{id\}\}/g, safeImage.id)
                .replace(/\{\{title\}\}/g, escapeHtml(safeImage.title))
                .replace(/\{\{thumbnail\}\}/g, safeImage.thumbnail)
                .replace(/\{\{alt_text\}\}/g, escapeHtml(safeImage.alt_text))
                .replace(/\{\{date\}\}/g, safeImage.date);

            if (safeImage.generated_by_plugin) {
                imageHtml = imageHtml.replace(/\{\{#if generated_by_plugin\}\}([\s\S]*?)\{\{\/if\}\}/g, '$1');
            } else {
                imageHtml = imageHtml.replace(/\{\{#if generated_by_plugin\}\}[\s\S]*?\{\{\/if\}\}/g, '');
            }

            html += imageHtml;
        });

        container.html(html);
        displayPagination(data);
    }

    /**
     * Display pagination controls
     */
    function displayPagination(data) {
        const pagination = $('#amg-pagination');

        if (data.pages <= 1) {
            pagination.empty();
            return;
        }

        let html = '';

        // Previous button
        if (data.current_page > 1) {
            html += '<button class="button" data-page="' + (data.current_page - 1) + '">Previous</button>';
        }

        // Page numbers
        for (let i = 1; i <= data.pages; i++) {
            if (i === data.current_page) {
                html += '<span class="button button-primary">' + i + '</span>';
            } else {
                html += '<button class="button" data-page="' + i + '">' + i + '</button>';
            }
        }

        // Next button
        if (data.current_page < data.pages) {
            html += '<button class="button" data-page="' + (data.current_page + 1) + '">Next</button>';
        }

        pagination.html(html);

        // Pagination click events
        pagination.find('button').on('click', function () {
            currentPage = parseInt($(this).data('page'));
            loadImages();
        });
    }

    /**
     * Update selected images array and button state
     */
    function updateSelectedImages() {
        selectedImages = [];
        $('input[name="selected_images[]"]:checked').each(function () {
            selectedImages.push(parseInt($(this).val()));
        });

        const generateBtn = $('#generate-selected');
        if (selectedImages.length > 0) {
            generateBtn.prop('disabled', false).text('Generate for ' + selectedImages.length + ' Selected');
        } else {
            generateBtn.prop('disabled', true).text('Generate for Selected');
        }
    }

    /**
     * Generate meta for selected images
     */
    function generateForSelected() {
        console.log('generateForSelected called');

        if (selectedImages.length === 0) {
            showNotice('warning', 'Please select at least one image');
            return;
        }

        const aiService = $('#ai_service').val();
        const prompt = $('#prompt').val();
        const generateOptions = getGenerateOptions();

        // Get OpenAI model if OpenAI is selected
        let modelOptions = {};
        if (aiService === 'openai') {
            const selectedModel = $('#openai_model').val();
            if (selectedModel) {
                modelOptions = { model: selectedModel };
            }
        }

        console.log('Selected images:', selectedImages);
        console.log('AI Service:', aiService);
        console.log('Prompt:', prompt);
        console.log('Generate options:', generateOptions);
        console.log('Model options:', modelOptions);

        if (!validateGenerationSettings(aiService, generateOptions)) {
            return;
        }

        const generateBtn = $('#generate-selected');
        const originalText = generateBtn.text();
        generateBtn.prop('disabled', true).html('<span class="amg-loading-spinner"></span> Generating...');

        const ajaxData = {
            action: 'amg_generate_alt_tags',
            nonce: amg_ajax.nonce,
            image_ids: selectedImages,
            ai_service: aiService,
            prompt: prompt,
            generate_options: generateOptions,
            model_options: modelOptions
        };

        console.log('AJAX data:', ajaxData);

        $.ajax({
            url: amg_ajax.ajax_url,
            type: 'POST',
            data: ajaxData,
            success: function (response) {
                console.log('AJAX success response:', response);
                if (response.success) {
                    showResultsModal(response.data);
                    loadImages(); // Refresh the image list
                } else {
                    showNotice('error', response.data || 'Generation failed');
                }
            },
            error: function (xhr, status, error) {
                console.log('AJAX error:', { xhr: xhr, status: status, error: error });
                showNotice('error', 'Network error occurred');
            },
            complete: function () {
                generateBtn.prop('disabled', false).text(originalText);
            }
        });
    }

    /**
     * Regenerate meta for a single image
     */
    function regenerateForImage(imageId) {
        console.log('regenerateForImage called with ID:', imageId);

        const aiService = $('#ai_service').val();
        const prompt = $('#prompt').val();
        const generateOptions = getGenerateOptions();

        // Get OpenAI model if OpenAI is selected
        let modelOptions = {};
        if (aiService === 'openai') {
            const selectedModel = $('#openai_model').val();
            if (selectedModel) {
                modelOptions = { model: selectedModel };
            }
        }

        console.log('AI Service:', aiService);
        console.log('Prompt:', prompt);
        console.log('Generate options:', generateOptions);
        console.log('Model options:', modelOptions);

        if (!validateGenerationSettings(aiService, generateOptions)) {
            return;
        }

        const btn = $('.amg-regenerate-btn[data-id="' + imageId + '"]');
        const originalText = btn.text();
        btn.prop('disabled', true).html('<span class="amg-loading-spinner"></span> Generating...');

        const ajaxData = {
            action: 'amg_generate_alt_tags',
            nonce: amg_ajax.nonce,
            image_ids: [imageId],
            ai_service: aiService,
            prompt: prompt,
            generate_options: generateOptions,
            model_options: modelOptions
        };

        console.log('Regenerate AJAX data:', ajaxData);

        $.ajax({
            url: amg_ajax.ajax_url,
            type: 'POST',
            data: ajaxData,
            success: function (response) {
                console.log('Regenerate AJAX success response:', response);
                if (response.success) {
                    showNotice('success', 'Meta generated successfully');
                    loadImages(); // Refresh the image list
                } else {
                    showNotice('error', response.data || 'Generation failed');
                }
            },
            error: function (xhr, status, error) {
                console.log('Regenerate AJAX error:', { xhr: xhr, status: status, error: error });
                showNotice('error', 'Network error occurred');
            },
            complete: function () {
                btn.prop('disabled', false).text(originalText);
            }
        });
    }

    /**
     * Show image details modal
     */
    function showImageDetails(imageId) {
        // Show loading state
        $('#amg-image-details-content').html('<div class="amg-loading">Loading image details...</div>');
        $('#amg-image-details-modal').show();

        // Get detailed image data from server
        $.ajax({
            url: amg_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'amg_get_image_details',
                nonce: amg_ajax.nonce,
                image_id: imageId
            },
            success: function (response) {
                if (response.success) {
                    displayImageDetails(response.data);
                } else {
                    $('#amg-image-details-content').html('<div class="amg-error">Failed to load image details</div>');
                }
            },
            error: function () {
                $('#amg-image-details-content').html('<div class="amg-error">Network error occurred</div>');
            }
        });
    }

    /**
     * Display image details in modal
     */
    function displayImageDetails(imageData) {
        // Format file size
        const fileSize = imageData.file_size ? formatFileSize(imageData.file_size) : 'Unknown';

        // Format dimensions
        const dimensions = imageData.dimensions ? imageData.dimensions.width + ' × ' + imageData.dimensions.height + ' px' : 'Unknown';

        let html = '<div class="amg-image-details">';

        // Image preview
        html += '<div class="amg-image-preview">';
        html += '<img src="' + escapeHtml(imageData.large || imageData.url) + '" alt="' + escapeHtml(imageData.title) + '">';
        html += '</div>';

        // Image information
        html += '<div class="amg-image-info-details">';

        // Basic info
        html += '<div class="amg-info-section">';
        html += '<h4>Basic Information</h4>';
        html += '<p><strong>Title:</strong> ' + escapeHtml(imageData.title) + '</p>';
        html += '<p><strong>File Name:</strong> ' + escapeHtml(imageData.file_name) + '</p>';
        html += '<p><strong>Date:</strong> ' + escapeHtml(imageData.date) + '</p>';
        html += '<p><strong>Modified:</strong> ' + escapeHtml(imageData.modified) + '</p>';
        html += '<p><strong>ID:</strong> ' + imageData.id + '</p>';
        html += '</div>';

        // File info
        html += '<div class="amg-info-section">';
        html += '<h4>File Information</h4>';
        html += '<p><strong>Type:</strong> ' + escapeHtml(imageData.mime_type) + '</p>';
        html += '<p><strong>Size:</strong> ' + fileSize + '</p>';
        html += '<p><strong>Dimensions:</strong> ' + dimensions + '</p>';
        if (imageData.parent_post_title) {
            html += '<p><strong>Attached to:</strong> <a href="' + amg_ajax.admin_url + 'post.php?post=' + imageData.parent_post + '&action=edit" target="_blank">' + escapeHtml(imageData.parent_post_title) + '</a></p>';
        }
        html += '</div>';

        // Alt text
        html += '<div class="amg-info-section">';
        html += '<h4>Alt Text</h4>';
        if (imageData.alt_text) {
            html += '<p>' + escapeHtml(imageData.alt_text) + '</p>';
        } else {
            html += '<p class="amg-empty">No alt text set</p>';
        }
        html += '</div>';

        // Description
        html += '<div class="amg-info-section">';
        html += '<h4>Description</h4>';
        if (imageData.description) {
            html += '<p>' + escapeHtml(imageData.description) + '</p>';
        } else {
            html += '<p class="amg-empty">No description set</p>';
        }
        html += '</div>';

        // Caption
        html += '<div class="amg-info-section">';
        html += '<h4>Caption</h4>';
        if (imageData.caption) {
            html += '<p>' + escapeHtml(imageData.caption) + '</p>';
        } else {
            html += '<p class="amg-empty">No caption set</p>';
        }
        html += '</div>';

        // Generation history
        if (imageData.latest_generation) {
            html += '<div class="amg-info-section">';
            html += '<h4>Last Generated</h4>';
            html += '<p><strong>Service:</strong> ' + escapeHtml(imageData.latest_generation.ai_service) + '</p>';
            html += '<p><strong>Date:</strong> ' + escapeHtml(imageData.latest_generation.generation_date) + '</p>';
            html += '</div>';
        }

        // Actions
        html += '<div class="amg-image-actions-modal">';
        html += '<button type="button" class="button button-primary amg-regenerate-btn" data-id="' + imageData.id + '">Regenerate</button>';
        html += '<a href="' + amg_ajax.admin_url + 'upload.php?item=' + imageData.id + '" class="button" target="_blank">View in Media Library</a>';
        html += '<a href="' + escapeHtml(imageData.url) + '" class="button" target="_blank">View Full Size</a>';
        html += '</div>';

        html += '</div>';
        html += '</div>';

        // Show the modal
        $('#amg-image-details-content').html(html);

        // Add event listener for regenerate button in modal
        $('#amg-image-details-modal .amg-regenerate-btn').on('click', function () {
            const modalImageId = $(this).data('id');
            regenerateForImage(modalImageId);
            closeModal();
        });
    }

    /**
     * Format file size in human readable format
     */
    function formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }

    /**
     * Edit image meta
     */
    function editImage(imageId) {
        // Show loading state
        $('#amg-edit-content').html('<div class="amg-loading">Loading image data...</div>');
        $('#amg-edit-modal').show();

        // Get image data from server
        $.ajax({
            url: amg_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'amg_get_image_details',
                nonce: amg_ajax.nonce,
                image_id: imageId
            },
            success: function (response) {
                if (response.success) {
                    displayEditForm(response.data);
                } else {
                    $('#amg-edit-content').html('<div class="amg-error">Failed to load image data</div>');
                }
            },
            error: function () {
                $('#amg-edit-content').html('<div class="amg-error">Network error occurred</div>');
            }
        });
    }

    /**
     * Display edit form
     */
    function displayEditForm(imageData) {
        let html = '<form id="amg-edit-form" class="amg-edit-form">';

        // Image preview
        html += '<div class="amg-edit-preview">';
        html += '<img src="' + escapeHtml(imageData.large || imageData.url) + '" alt="' + escapeHtml(imageData.title) + '">';
        html += '<p><strong>' + escapeHtml(imageData.title) + '</strong></p>';
        html += '</div>';

        // Edit fields
        html += '<div class="amg-edit-fields">';

        // Title
        html += '<div class="amg-edit-field">';
        html += '<label for="edit-title">Title</label>';
        html += '<input type="text" id="edit-title" name="title" value="' + escapeHtml(imageData.title) + '">';
        html += '</div>';

        // Alt text
        html += '<div class="amg-edit-field">';
        html += '<label for="edit-alt-text">Alt Text</label>';
        html += '<input type="text" id="edit-alt-text" name="alt_text" value="' + escapeHtml(imageData.alt_text || '') + '" placeholder="Enter descriptive alt text...">';
        html += '</div>';

        // Caption
        html += '<div class="amg-edit-field">';
        html += '<label for="edit-caption">Caption</label>';
        html += '<textarea id="edit-caption" name="caption" placeholder="Enter image caption...">' + escapeHtml(imageData.caption || '') + '</textarea>';
        html += '</div>';

        // Description
        html += '<div class="amg-edit-field">';
        html += '<label for="edit-description">Description</label>';
        html += '<textarea id="edit-description" name="description" placeholder="Enter image description...">' + escapeHtml(imageData.description || '') + '</textarea>';
        html += '</div>';

        html += '</div>';

        // Actions
        html += '<div class="amg-edit-actions">';
        html += '<button type="submit" class="button button-primary">Save Changes</button>';
        html += '<button type="button" class="button" onclick="closeModal()">Cancel</button>';
        html += '</div>';

        html += '</form>';

        $('#amg-edit-content').html(html);

        // Handle form submission
        $('#amg-edit-form').on('submit', function (e) {
            e.preventDefault();
            saveImageMeta(imageData.id);
        });
    }

    /**
     * Save image meta
     */
    function saveImageMeta(imageId) {
        const formData = new FormData($('#amg-edit-form')[0]);
        const metaData = {
            title: formData.get('title'),
            alt_text: formData.get('alt_text'),
            caption: formData.get('caption'),
            description: formData.get('description')
        };

        // Show loading state
        const submitBtn = $('#amg-edit-form button[type="submit"]');
        const originalText = submitBtn.text();
        submitBtn.prop('disabled', true).text('Saving...');

        $.ajax({
            url: amg_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'amg_save_image_meta',
                nonce: amg_ajax.nonce,
                image_id: imageId,
                meta_data: metaData
            },
            success: function (response) {
                if (response.success) {
                    showNotice('success', response.data);
                    closeModal();
                    // Reload images to show updated data
                    loadImages();
                } else {
                    showNotice('error', response.data || 'Failed to save changes');
                }
            },
            error: function () {
                showNotice('error', 'Network error occurred');
            },
            complete: function () {
                submitBtn.prop('disabled', false).text(originalText);
            }
        });
    }

    /**
     * Show results modal
     */
    function showResultsModal(results) {
        const modal = $('#amg-results-modal');
        const content = $('#amg-results-content');

        let html = '<div class="amg-results-summary">';
        html += '<h4>Generation Results</h4>';

        let successCount = 0;
        let errorCount = 0;

        Object.keys(results).forEach(function (imageId) {
            const result = results[imageId];
            if (result.alt_text || result.name || result.description) {
                successCount++;
            } else {
                errorCount++;
            }
        });

        html += '<p><strong>Success:</strong> ' + successCount + ' images</p>';
        html += '<p><strong>Errors:</strong> ' + errorCount + ' images</p>';
        html += '</div>';

        html += '<div class="amg-results-details">';
        Object.keys(results).forEach(function (imageId) {
            const result = results[imageId];
            html += '<div class="amg-result-item">';
            html += '<h5>Image ID: ' + imageId + '</h5>';

            if (result.alt_text) {
                html += '<p><strong>Alt Text:</strong> ' + escapeHtml(result.alt_text) + '</p>';
            }
            if (result.name) {
                html += '<p><strong>Name:</strong> ' + escapeHtml(result.name) + '</p>';
            }
            if (result.description) {
                html += '<p><strong>Description:</strong> ' + escapeHtml(result.description) + '</p>';
            }

            if (result.alt_text_error) {
                html += '<p class="amg-error"><strong>Alt Text Error:</strong> ' + escapeHtml(result.alt_text_error) + '</p>';
            }
            if (result.name_error) {
                html += '<p class="amg-error"><strong>Name Error:</strong> ' + escapeHtml(result.name_error) + '</p>';
            }
            if (result.description_error) {
                html += '<p class="amg-error"><strong>Description Error:</strong> ' + escapeHtml(result.description_error) + '</p>';
            }

            html += '</div>';
        });
        html += '</div>';

        content.html(html);
        modal.show();
    }

    /**
     * Close modal
     */
    function closeModal() {
        $('.amg-modal').hide();
    }

    /**
     * Save settings
     */
    function saveSettings() {
        const settings = {
            openai_api_key: $('#openai_api_key').val(),
            gemini_api_key: $('#gemini_api_key').val(),
            claude_api_key: $('#claude_api_key').val(),
            cohere_api_key: $('#cohere_api_key').val(),
            default_ai_service: $('#default_ai_service').val(),
            default_prompt: $('#default_prompt').val(),
            generate_alt_tags: $('input[name="generate_options[alt_tags]"]').is(':checked'),
            generate_names: $('input[name="generate_options[names]"]').is(':checked'),
            generate_descriptions: $('input[name="generate_options[descriptions]"]').is(':checked'),
            auto_generate_on_upload: $('#auto_generate_on_upload').is(':checked')
        };

        // Debug: Log settings being sent
        console.log('Settings being saved:', settings);
        console.log('generate_alt_tags checked:', $('input[name="generate_options[alt_tags]"]').is(':checked'));
        console.log('generate_names checked:', $('input[name="generate_options[names]"]').is(':checked'));
        console.log('generate_descriptions checked:', $('input[name="generate_options[descriptions]"]').is(':checked'));
        console.log('auto_generate_on_upload checked:', $('#auto_generate_on_upload').is(':checked'));

        // Debug: Check if elements exist
        console.log('generate_alt_tags element exists:', $('input[name="generate_options[alt_tags]"]').length);
        console.log('generate_names element exists:', $('input[name="generate_options[names]"]').length);
        console.log('generate_descriptions element exists:', $('input[name="generate_options[descriptions]"]').length);
        console.log('auto_generate_on_upload element exists:', $('#auto_generate_on_upload').length);

        // Debug: Check auto_generate_on_upload specifically
        console.log('auto_generate_on_upload element:', $('#auto_generate_on_upload')[0]);
        console.log('auto_generate_on_upload name attribute:', $('#auto_generate_on_upload').attr('name'));
        console.log('auto_generate_on_upload value attribute:', $('#auto_generate_on_upload').attr('value'));

        // Debug: Show all checkbox elements
        console.log('All checkboxes in form:', $('#amg-settings-form input[type="checkbox"]').length);
        console.log('Form exists:', $('#amg-settings-form').length);
        console.log('Form HTML:', $('#amg-settings-form').html().substring(0, 200) + '...');
        $('#amg-settings-form input[type="checkbox"]').each(function () {
            console.log('Checkbox:', $(this).attr('name'), 'checked:', $(this).is(':checked'));
        });

        const btn = $('#save-settings');
        const originalText = btn.text();
        btn.prop('disabled', true).text('Saving...');

        $.ajax({
            url: amg_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'amg_save_settings',
                nonce: amg_ajax.nonce,
                settings: settings
            },
            success: function (response) {
                if (response.success) {
                    showNotice('success', response.data);
                } else {
                    showNotice('error', response.data || 'Failed to save settings');
                }
            },
            error: function () {
                showNotice('error', 'Network error occurred');
            },
            complete: function () {
                btn.prop('disabled', false).text(originalText);
            }
        });
    }

    /**
     * Test API keys
     */
    function testApiKeys() {
        showNotice('info', 'API key testing functionality will be implemented in a future version');
    }

    /**
     * Get form data as object
     */
    function getFormData(form) {
        const data = {};
        form.serializeArray().forEach(function (item) {
            if (item.name.endsWith('[]')) {
                // Handle array inputs (like checkboxes)
                const key = item.name.slice(0, -2);
                if (!data[key]) {
                    data[key] = [];
                }
                data[key].push(item.value);
            } else {
                data[item.name] = item.value;
            }
        });
        return data;
    }

    /**
     * Get generation options from checkboxes
     */
    function getGenerateOptions() {
        const options = {};
        console.log('Looking for generate_options checkboxes...');

        $('input[name^="generate_options"]:checked').each(function () {
            const name = $(this).attr('name').match(/\[([^\]]+)\]/)[1];
            options[name] = true;
            console.log('Found checkbox:', name);
        });

        console.log('Final options:', options);
        return options;
    }

    /**
     * Validate generation settings
     */
    function validateGenerationSettings(aiService, generateOptions) {
        console.log('Validating generation settings...');
        console.log('aiService:', aiService);
        console.log('generateOptions:', generateOptions);

        if (Object.keys(generateOptions).length === 0) {
            console.log('No generation options selected');
            showNotice('warning', 'Please select at least one generation option');
            return false;
        }

        console.log('Validation passed');
        // For now, we'll skip API key validation on the main page
        // The server-side will handle the validation
        return true;
    }

    /**
     * Show notice message
     */
    function showNotice(type, message) {
        const noticeClass = 'amg-notice-' + type;
        const notice = $('<div class="amg-notice ' + noticeClass + '">' + message + '</div>');

        // Remove existing notices
        $('.amg-notice').remove();

        // Add new notice at the top
        $('.wrap h1').after(notice);

        // Auto-remove after 5 seconds
        setTimeout(function () {
            notice.fadeOut(function () {
                $(this).remove();
            });
        }, 5000);
    }

    /**
     * Escape HTML to prevent XSS
     */
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

})(jQuery);
