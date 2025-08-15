<?php

/**
 * Plugin Name: Alt Meta Generator
 * Plugin URI: https://github.com/farazahmad759/alt-meta-generator
 * Description: Generate and improve alt tags, names, and descriptions for images using AI services (OpenAI, Gemini, Claude, and Cohere). Enhance accessibility and SEO with intelligent image meta generation.
 * Version: 1.0.0
 * Requires at least: 5.0
 * Tested up to: 6.8
 * Requires PHP: 7.4
 * Author: Faraz Ahmad
 * Author URI: https://stadiasoft.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: alt-meta-generator
 * Domain Path: /languages
 * 
 * @package AltMetaGenerator
 * @author Faraz Ahmad
 * @version 1.0.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('AMG_VERSION', '1.0.0');
define('AMG_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('AMG_PLUGIN_URL', plugin_dir_url(__FILE__));
define('AMG_PLUGIN_BASENAME', plugin_basename(__FILE__));

// Include required files
require_once AMG_PLUGIN_DIR . 'includes/class-alt-meta-generator.php';
require_once AMG_PLUGIN_DIR . 'includes/class-ai-service.php';
require_once AMG_PLUGIN_DIR . 'includes/class-openai-service.php';
require_once AMG_PLUGIN_DIR . 'includes/class-gemini-service.php';
require_once AMG_PLUGIN_DIR . 'includes/class-claude-service.php';
require_once AMG_PLUGIN_DIR . 'includes/class-cohere-service.php';
require_once AMG_PLUGIN_DIR . 'includes/class-image-processor.php';
require_once AMG_PLUGIN_DIR . 'includes/class-database.php';

// Initialize the plugin
function amg_init()
{
    $plugin = new Alt_Meta_Generator();
    $plugin->init();
}
add_action('plugins_loaded', 'amg_init');

// Activation hook
register_activation_hook(__FILE__, 'amg_activate');
function amg_activate()
{
    $database = new AMG_Database();
    $database->create_tables();

    // Set default options
    $default_options = array(
        'default_prompt' => 'Generate a descriptive alt text for this image that is accessible, SEO-friendly, and accurately describes the visual content. Keep it concise but informative.',
        'openai_api_key' => '',
        'gemini_api_key' => '',
        'claude_api_key' => '',
        'cohere_api_key' => '',
        'default_ai_service' => 'openai',
        'auto_generate_on_upload' => false,
        'generate_alt_tags' => true,
        'generate_names' => false,
        'generate_descriptions' => false,
    );

    add_option('amg_settings', $default_options);
}

// Deactivation hook
register_deactivation_hook(__FILE__, 'amg_deactivate');
function amg_deactivate()
{
    // Cleanup if needed
}
