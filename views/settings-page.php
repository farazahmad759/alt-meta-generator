<?php
if (!defined('ABSPATH')) {
    exit;
}

$settings = get_option('amg_settings', array());
$database = new AMG_Database();
$stats = $database->get_statistics();

// Debug: Show current settings
if (isset($_GET['debug']) && current_user_can('manage_options')) {
    echo '<div class="notice notice-info"><p><strong>Debug Info:</strong></p>';
    echo '<pre>' . print_r($settings, true) . '</pre>';
    echo '</div>';
}
?>

<div class="wrap">
    <h1><?php _e('Alt Meta Generator Settings', 'alt-meta-generator'); ?></h1>

    <div class="amg-settings-container">
        <!-- API Configuration -->
        <div class="amg-settings-section">
            <h2><?php _e('API Configuration', 'alt-meta-generator'); ?></h2>
            <p><?php _e('Configure your AI service API keys. You only need to configure the services you plan to use.', 'alt-meta-generator'); ?></p>

            <form id="amg-settings-form" class="amg-settings-form">
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="openai_api_key"><?php _e('OpenAI API Key', 'alt-meta-generator'); ?></label>
                        </th>
                        <td>
                            <input type="password" id="openai_api_key" name="openai_api_key" value="<?php echo esc_attr($settings['openai_api_key'] ?? ''); ?>" class="regular-text">
                            <p class="description">
                                <?php _e('Get your API key from', 'alt-meta-generator'); ?>
                                <a href="https://platform.openai.com/api-keys" target="_blank">https://platform.openai.com/api-keys</a>
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="gemini_api_key"><?php _e('Google Gemini API Key', 'alt-meta-generator'); ?></label>
                        </th>
                        <td>
                            <input type="password" id="gemini_api_key" name="gemini_api_key" value="<?php echo esc_attr($settings['gemini_api_key'] ?? ''); ?>" class="regular-text">
                            <p class="description">
                                <?php _e('Get your API key from', 'alt-meta-generator'); ?>
                                <a href="https://makersuite.google.com/app/apikey" target="_blank">https://makersuite.google.com/app/apikey</a>
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="claude_api_key"><?php _e('Anthropic Claude API Key', 'alt-meta-generator'); ?></label>
                        </th>
                        <td>
                            <input type="password" id="claude_api_key" name="claude_api_key" value="<?php echo esc_attr($settings['claude_api_key'] ?? ''); ?>" class="regular-text">
                            <p class="description">
                                <?php _e('Get your API key from', 'alt-meta-generator'); ?>
                                <a href="https://console.anthropic.com/" target="_blank">https://console.anthropic.com/</a>
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="cohere_api_key"><?php _e('Cohere API Key', 'alt-meta-generator'); ?></label>
                        </th>
                        <td>
                            <input type="password" id="cohere_api_key" name="cohere_api_key" value="<?php echo esc_attr($settings['cohere_api_key'] ?? ''); ?>" class="regular-text">
                            <p class="description">
                                <?php _e('Get your API key from', 'alt-meta-generator'); ?>
                                <a href="https://dashboard.cohere.ai/api-keys" target="_blank">https://dashboard.cohere.ai/api-keys</a>
                            </p>
                        </td>
                    </tr>
                </table>
            </form>
        </div>

        <!-- Default Settings -->
        <div class="amg-settings-section">
            <h2><?php _e('Default Settings', 'alt-meta-generator'); ?></h2>

            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="default_ai_service"><?php _e('Default AI Service', 'alt-meta-generator'); ?></label>
                    </th>
                    <td>
                        <select id="default_ai_service" name="default_ai_service">
                            <option value="openai" <?php selected($settings['default_ai_service'] ?? 'openai', 'openai'); ?>><?php _e('OpenAI GPT-4o', 'alt-meta-generator'); ?></option>
                            <option value="gemini" <?php selected($settings['default_ai_service'] ?? 'openai', 'gemini'); ?>><?php _e('Google Gemini Pro Vision', 'alt-meta-generator'); ?></option>
                            <option value="claude" <?php selected($settings['default_ai_service'] ?? 'openai', 'claude'); ?>><?php _e('Anthropic Claude 3', 'alt-meta-generator'); ?></option>
                            <option value="cohere" <?php selected($settings['default_ai_service'] ?? 'openai', 'cohere'); ?>><?php _e('Cohere Command', 'alt-meta-generator'); ?></option>
                        </select>
                    </td>
                </tr>

                <tr>
                    <th scope="row">
                        <label for="default_prompt"><?php _e('Default Prompt', 'alt-meta-generator'); ?></label>
                    </th>
                    <td>
                        <textarea id="default_prompt" name="default_prompt" rows="4" class="large-text"><?php echo esc_textarea($settings['default_prompt'] ?? ''); ?></textarea>
                        <p class="description"><?php _e('This prompt will be used when no custom prompt is provided.', 'alt-meta-generator'); ?></p>
                    </td>
                </tr>

                <tr>
                    <th scope="row"><?php _e('Default Generation Options', 'alt-meta-generator'); ?></th>
                    <td>
                        <fieldset>
                            <label>
                                <input type="checkbox" name="generate_options[alt_tags]" value="1" <?php checked($settings['generate_alt_tags'] ?? true); ?>>
                                <?php _e('Generate Alt Tags', 'alt-meta-generator'); ?>
                            </label><br>
                            <label>
                                <input type="checkbox" name="generate_options[names]" value="1" <?php checked($settings['generate_names'] ?? false); ?>>
                                <?php _e('Generate Names', 'alt-meta-generator'); ?>
                            </label><br>
                            <label>
                                <input type="checkbox" name="generate_options[descriptions]" value="1" <?php checked($settings['generate_descriptions'] ?? false); ?>>
                                <?php _e('Generate Descriptions', 'alt-meta-generator'); ?>
                            </label>
                        </fieldset>
                    </td>
                </tr>

                <tr>
                    <th scope="row"><?php _e('Auto Generation', 'alt-meta-generator'); ?></th>
                    <td>
                        <fieldset>
                            <label>
                                <input type="checkbox" id="auto_generate_on_upload" name="auto_generate_on_upload" value="1" <?php checked($settings['auto_generate_on_upload'] ?? false); ?>>
                                <?php _e('Automatically generate alt tags when images are uploaded', 'alt-meta-generator'); ?>
                            </label>
                        </fieldset>
                    </td>
                </tr>
            </table>

            <!-- Save Button -->
            <div class="amg-settings-actions">
                <button type="button" class="button button-primary" id="save-settings"><?php _e('Save Settings', 'alt-meta-generator'); ?></button>
                <button type="button" class="button" id="test-api-keys"><?php _e('Test API Keys', 'alt-meta-generator'); ?></button>
            </div>
            </form>
        </div>

        <!-- Statistics -->
        <div class="amg-settings-section">
            <h2><?php _e('Usage Statistics', 'alt-meta-generator'); ?></h2>

            <div class="amg-stats-grid">
                <div class="amg-stat-card">
                    <h3><?php _e('Total Images Processed', 'alt-meta-generator'); ?></h3>
                    <div class="amg-stat-number"><?php echo esc_html($stats['total_processed'] ?? 0); ?></div>
                </div>

                <div class="amg-stat-card">
                    <h3><?php _e('Total Generations', 'alt-meta-generator'); ?></h3>
                    <div class="amg-stat-number"><?php echo esc_html($stats['total_generations'] ?? 0); ?></div>
                </div>

                <div class="amg-stat-card">
                    <h3><?php _e('Service Usage', 'alt-meta-generator'); ?></h3>
                    <div class="amg-stat-list">
                        <?php if (!empty($stats['service_usage'])): ?>
                            <?php foreach ($stats['service_usage'] as $usage): ?>
                                <div class="amg-stat-item">
                                    <span><?php echo esc_html($usage->ai_service); ?></span>
                                    <span><?php echo esc_html($usage->count); ?></span>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p><?php _e('No usage data available', 'alt-meta-generator'); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="amg-recent-activity">
                <h3><?php _e('Recent Activity', 'alt-meta-generator'); ?></h3>
                <?php if (!empty($stats['recent_activity'])): ?>
                    <table class="wp-list-table widefat fixed striped">
                        <thead>
                            <tr>
                                <th><?php _e('Image', 'alt-meta-generator'); ?></th>
                                <th><?php _e('Service', 'alt-meta-generator'); ?></th>
                                <th><?php _e('Generated', 'alt-meta-generator'); ?></th>
                                <th><?php _e('Date', 'alt-meta-generator'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($stats['recent_activity'] as $activity): ?>
                                <tr>
                                    <td>
                                        <?php
                                        $image_title = get_the_title($activity->image_id);
                                        echo esc_html($image_title ?: 'Unknown Image');
                                        ?>
                                    </td>
                                    <td><?php echo esc_html($activity->ai_service); ?></td>
                                    <td>
                                        <?php
                                        $generated = array();
                                        if (!empty($activity->generated_alt_tag)) $generated[] = __('Alt Tag', 'alt-meta-generator');
                                        if (!empty($activity->generated_name)) $generated[] = __('Name', 'alt-meta-generator');
                                        if (!empty($activity->generated_description)) $generated[] = __('Description', 'alt-meta-generator');
                                        echo esc_html(implode(', ', $generated));
                                        ?>
                                    </td>
                                    <td><?php echo esc_html(date('Y-m-d H:i', strtotime($activity->generation_date))); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p><?php _e('No recent activity', 'alt-meta-generator'); ?></p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>