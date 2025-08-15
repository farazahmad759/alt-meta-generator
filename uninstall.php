<?php

/**
 * Uninstall Alt Meta Generator
 *
 * @package AltMetaGenerator
 * @author Faraz Ahmad
 */

// If uninstall not called from WordPress, exit
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Delete plugin options
delete_option('amg_settings');

// Drop custom tables
global $wpdb;
$wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}amg_image_meta_history");

// Clear any cached data that has been removed
wp_cache_flush();
