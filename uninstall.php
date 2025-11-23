<?php
/**
 * Uninstall script
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    return;
}

global $wpdb;
$table_name = $wpdb->prefix . 'code_snippets';
$wpdb->query($wpdb->prepare("DROP TABLE IF EXISTS %i", $table_name));