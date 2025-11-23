<?php
/**
 * Plugin Name: WP Code Snippets
 * Description: Manage and execute code snippets on your WordPress site.
 * Version: 1.7.32
 * Author: Zhovon
 * Text Domain: wp-code-snippets
 */

if (!defined('ABSPATH')) {
    return;
}

class WPCodeSnippets {
    
    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('init', array($this, 'execute_snippets'));
        add_action('wp_head', array($this, 'execute_head_snippets'));
        add_action('wp_footer', array($this, 'execute_footer_snippets'));
    }
    
    public function activate() {
        $this->create_table();
    }
    
    public function create_table() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'code_snippets';
        
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE $table_name (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            name tinytext NOT NULL,
            code longtext NOT NULL,
            location varchar(20) DEFAULT 'php',
            active tinyint(1) DEFAULT 0,
            PRIMARY KEY (id)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
    
    public function add_admin_menu() {
        add_menu_page('Code Snippets', 'Snippets', 'manage_options', 'code-snippets', array($this, 'admin_page'), 'dashicons-editor-code');
        add_submenu_page('code-snippets', 'Add New', 'Add New', 'manage_options', 'code-snippets-add', array($this, 'add_snippet_page'));
    }
    
    public function admin_page() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'code_snippets';
        
        if (isset($_GET['action']) && isset($_GET['_wpnonce']) && wp_verify_nonce($_GET['_wpnonce'], 'snippet_action')) {
            if ($_GET['action'] == 'toggle' && isset($_GET['id'])) {
                $id = intval($_GET['id']);
                $current = $wpdb->get_var($wpdb->prepare("SELECT active FROM $table_name WHERE id = %d", $id));
                $wpdb->update($table_name, array('active' => !$current), array('id' => $id));
            }
            
            if ($_GET['action'] == 'delete' && isset($_GET['id'])) {
                $wpdb->delete($table_name, array('id' => intval($_GET['id'])));
            }
        }
        
        $snippets = $wpdb->get_results($wpdb->prepare("SELECT * FROM %i ORDER BY id DESC", $table_name));
        ?>
        <div class="wrap">
            <h1>Code Snippets <a href="?page=code-snippets-add" class="page-title-action">Add New</a></h1>
            <table class="wp-list-table widefat fixed striped">
                <thead><tr><th>Name</th><th>Location</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($snippets as $snippet): ?>
                    <tr>
                        <td><strong><?php echo esc_html($snippet->name); ?></strong></td>
                        <td><?php echo esc_html($snippet->location); ?></td>
                        <td><?php echo $snippet->active ? '<span style="color:green">Active</span>' : '<span style="color:red">Inactive</span>'; ?></td>
                        <td>
                            <a href="?page=code-snippets&action=toggle&id=<?php echo $snippet->id; ?>&_wpnonce=<?php echo wp_create_nonce('snippet_action'); ?>"><?php echo $snippet->active ? 'Deactivate' : 'Activate'; ?></a> |
                            <a href="?page=code-snippets-add&edit=<?php echo $snippet->id; ?>">Edit</a> |
                            <a href="?page=code-snippets&action=delete&id=<?php echo $snippet->id; ?>&_wpnonce=<?php echo wp_create_nonce('snippet_action'); ?>" onclick="return confirm('Delete this snippet?')">Delete</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php
    }
    
    public function add_snippet_page() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'code_snippets';
        
        $snippet = null;
        if (isset($_GET['edit'])) {
            $snippet = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_name WHERE id = %d", intval($_GET['edit'])));
        }
        
        if (isset($_POST['submit']) && wp_verify_nonce($_POST['_wpnonce'], 'save_snippet')) {
            $name = sanitize_text_field($_POST['name']);
            $code = wp_kses_post($_POST['code']);
            $location = sanitize_text_field($_POST['location']);
            $active = isset($_POST['active']) ? 1 : 0;
            
            if ($snippet) {
                $result = $wpdb->update($table_name, array('name' => $name, 'code' => $code, 'location' => $location, 'active' => $active), array('id' => $snippet->id));
            } else {
                $result = $wpdb->insert($table_name, array('name' => $name, 'code' => $code, 'location' => $location, 'active' => $active));
            }
            
            if ($result !== false) {
                echo '<div class="notice notice-success"><p>Snippet saved!</p></div>';
            } else {
                echo '<div class="notice notice-error"><p>Error saving snippet!</p></div>';
            }
        }
        ?>
        <div class="wrap">
            <h1><?php echo $snippet ? 'Edit' : 'Add New'; ?> Snippet</h1>
            <form method="post">
                <?php wp_nonce_field('save_snippet'); ?>
                <table class="form-table">
                    <tr><th>Name</th><td><input type="text" name="name" value="<?php echo $snippet ? esc_attr($snippet->name) : ''; ?>" class="regular-text" required></td></tr>
                    <tr><th>Code</th><td><textarea name="code" rows="15" cols="80" class="large-text code"><?php echo $snippet ? esc_textarea($snippet->code) : ''; ?></textarea></td></tr>
                    <tr><th>Location</th><td>
                        <select name="location">
                            <option value="php" <?php selected($snippet ? $snippet->location : '', 'php'); ?>>PHP (Functions)</option>
                            <option value="head" <?php selected($snippet ? $snippet->location : '', 'head'); ?>>Head (wp_head)</option>
                            <option value="footer" <?php selected($snippet ? $snippet->location : '', 'footer'); ?>>Footer (wp_footer)</option>
                        </select>
                    </td></tr>
                    <tr><th>Active</th><td><input type="checkbox" name="active" <?php checked($snippet ? $snippet->active : 0); ?>></td></tr>
                </table>
                <?php submit_button($snippet ? 'Update Snippet' : 'Save Snippet'); ?>
            </form>
        </div>
        <?php
    }
    
    public function execute_snippets() {
        if (!current_user_can('unfiltered_html')) {
            return;
        }
        
        global $wpdb;
        $table_name = $wpdb->prefix . 'code_snippets';
        $snippets = $wpdb->get_results($wpdb->prepare("SELECT code FROM %i WHERE active = 1 AND location = 'php'", $table_name));
        
        foreach ($snippets as $snippet) {
            if (!empty($snippet->code)) {
                eval($snippet->code);
            }
        }
    }
    
    public function execute_head_snippets() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'code_snippets';
        $snippets = $wpdb->get_results($wpdb->prepare("SELECT code FROM %i WHERE active = 1 AND location = 'head'", $table_name));
        
        foreach ($snippets as $snippet) {
            echo wp_kses_post($snippet->code);
        }
    }
    
    public function execute_footer_snippets() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'code_snippets';
        $snippets = $wpdb->get_results($wpdb->prepare("SELECT code FROM %i WHERE active = 1 AND location = 'footer'", $table_name));
        
        foreach ($snippets as $snippet) {
            echo wp_kses_post($snippet->code);
        }
    }
}

$wp_code_snippets = new WPCodeSnippets();
register_activation_hook(__FILE__, array($wp_code_snippets, 'activate'));