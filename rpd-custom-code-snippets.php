<?php
/*
Plugin Name: RPD Custom Code Snippets
Description: Allows admins to create and manage custom CSS/JS code snippets stored as a custom post type.
Version: 2025.02
Author: RPD


Version history

v2025.01 - Initial version
v2025.02 - rpd_ccs_save_code_meta() - Don't use wp_unslash here - otherwise unicode values stored in :before { content: "\f100"; } will be removed.
*/

if (!defined('ABSPATH')) exit;

//
// Start - CPT setup
//

// Register Custom Post Type
function rpd_ccs_register_custom_post_type() {
    register_post_type('rpd_custom_code', [
        'labels' => [
            'name' => 'RPD Custom Code',
            'singular_name' => 'RPD Custom Code',
            'add_new' => 'Add New Code',
            'add_new_item' => 'Add New CSS/JS Snippet',
            'edit_item' => 'Edit Code',
            'new_item' => 'New Code',
            'view_item' => 'View Code',
            'search_items' => 'Search Code',
            'not_found' => 'No Code Found',
        ],
        'public' => false,
        'show_ui' => true,
        'show_in_menu' => 'themes.php',
        'menu_icon' => 'dashicons-editor-code',
        'supports' => ['title'],
        'capabilities' => array(
            'edit_post'          => 'update_core',
            'read_post'          => 'update_core',
            'delete_post'        => 'update_core',
            'edit_posts'         => 'update_core',
            'edit_others_posts'  => 'update_core',
            'delete_posts'       => 'update_core',
            'publish_posts'      => 'update_core',
            'read_private_posts' => 'update_core'
        ),
    ]);
}
add_action('init', 'rpd_ccs_register_custom_post_type');

//
// End - CPT setup
//



//
// Start - CodeMirror setup
//

function rpd_ccs_enqueue_codemirror_assets($hook) {
    $screen = get_current_screen();
    if ($screen->post_type !== 'rpd_custom_code') return;

    // Enqueue CodeMirror from WordPress core
    wp_enqueue_code_editor([
        'type' => 'text/html', // Will be overridden in JS
        'codemirror' => [
            'lineNumbers' => true,
            'tabSize' => 4,
            'indentUnit' => 4,
            'indentWithTabs' => true,
            'mode' => 'css', // Default — JS override per type
        ]
    ]);
    wp_enqueue_script('code-editor');
    wp_enqueue_style('code-editor');

    // Custom JS to configure tabbing and mode switching
    wp_enqueue_script('rpd-ccs-codemirror-init', plugin_dir_url(__FILE__) . 'rpd-ccs-codemirror-init.js', ['jquery', 'code-editor'], null, true);
}
add_action('admin_enqueue_scripts', 'rpd_ccs_enqueue_codemirror_assets');


function rpd_ccs_enqueue_vscode_theme() {
    $screen = get_current_screen();
    if ($screen->post_type !== 'rpd_custom_code') return;

    // Load the theme CSS (hosted or local copy)
    wp_enqueue_style(
        'codemirror-theme-dracula',
        'https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.13/theme/dracula.min.css',
        [],
        null
    );
}
add_action('admin_enqueue_scripts', 'rpd_ccs_enqueue_vscode_theme');

add_action('admin_head', function () {
    echo '<style>
        .CodeMirror {
            font-family: Menlo, Consolas, Monaco, "Courier New", monospace !important;
            font-size: 14px;
            height: auto;
            border: 1px solid #ccd0d4;
        }
    </style>';
});


//
// End - CodeMirror setup
//





//
// Start - CPT meta boxes
//

// Add Meta Boxes
function rpd_ccs_add_code_meta_boxes() {
    add_meta_box('rpd_ccs_code_meta_box', 'Custom Code Snippet', 'rpd_ccs_render_code_meta_box', 'rpd_custom_code', 'normal', 'high');

    // Conditional injection rules
    add_meta_box(
        'rpd_custom_code_targets',
        'Display Conditions',
        'rpd_ccs_render_display_conditions_box',
        'rpd_custom_code',
        'side',
        'default'
    );

}
add_action('add_meta_boxes', 'rpd_ccs_add_code_meta_boxes');

// Meta Box HTML
function rpd_ccs_render_code_meta_box($post) {
    wp_nonce_field('rpd_ccs_save_code_meta', 'rpd_ccs_code_meta_nonce');

    $code_type = get_post_meta($post->ID, '_rpd_ccs_code_type', true);
    $code_body = get_post_meta($post->ID, '_rpd_ccs_code_body', true);
    ?>
    <p>
        <label for="rpd_ccs_code_type"><strong>Code Type:</strong></label><br>
        <select name="rpd_ccs_code_type" id="rpd_ccs_code_type">
            <option value="css" <?php selected($code_type, 'css'); ?>>CSS</option>
            <option value="js" <?php selected($code_type, 'js'); ?>>JavaScript</option>
        </select>
    </p>
    <p>
        <label for="rpd_ccs_code_body"><strong>Code:</strong></label>
        <textarea id="rpd_ccs_code_body" name="rpd_ccs_code_body" style="width:100%; height:300px;"><?php echo esc_textarea($code_body); ?></textarea>
    </p>
    <script>
        jQuery(document).ready(function($){
            if (typeof CodeMirror !== 'undefined') {
                var editor = wp.codeEditor;
                //CodeMirror.fromTextArea(document.getElementById('rpd_ccs_code_body'), {
                editor.fromTextArea(document.getElementById('rpd_ccs_code_body'), {
                    lineNumbers: true,
                    mode: '<?php echo $code_type === "js" ? "javascript" : "css"; ?>',
                    theme: 'default'
                });
            }
        });
    </script>
    <?php
}

// Save Meta Box Data
function rpd_ccs_save_code_meta($post_id) {
    if (!isset($_POST['rpd_ccs_code_meta_nonce']) || !wp_verify_nonce($_POST['rpd_ccs_code_meta_nonce'], 'rpd_ccs_save_code_meta')) return;
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!current_user_can('edit_post', $post_id)) return;

    if (isset($_POST['rpd_ccs_code_type'])) {
        update_post_meta($post_id, '_rpd_ccs_code_type', wp_unslash(sanitize_text_field($_POST['rpd_ccs_code_type'])) );
    }

    if (isset($_POST['rpd_ccs_code_body'])) {
        // Don't use wp_unslash here - otherwise unicode values stored in :before { content: "\f100"; } will be removed.
        //update_post_meta($post_id, '_rpd_ccs_code_body', wp_unslash($_POST['rpd_ccs_code_body'] ) ); // Not sanitizing code body to preserve script
        update_post_meta($post_id, '_rpd_ccs_code_body', $_POST['rpd_ccs_code_body'] ); // Not sanitizing code body to preserve script
    }
}
add_action('save_post', 'rpd_ccs_save_code_meta');



//
// JS code validation
//
//add_action('save_post_rpd_custom_code', 'rpd_validate_custom_js_before_save', 10, 3);
function rpd_validate_custom_js_before_save($post_id, $post, $update) {
    if ($post->post_type !== 'rpd_custom_code') return;

    $custom_type = get_post_meta($post_id, '_rpd_ccs_code_type', true);

    if ( strtolower($custom_type) == 'js' ) {
        $custom_js = get_post_meta($post_id, '_rpd_ccs_code_body', true);

        // Check for disallowed functions
        $blacklist = ['eval', 'Function', 'setTimeout\\s*\\(', 'setInterval\\s*\\(', 'document.write', 'XMLHttpRequest', 'fetch', 'WebSocket'];

        foreach ($blacklist as $bad_func) {
            if (preg_match("/\b$bad_func\b/i", $custom_js)) {
                // Optional: prevent saving or flag for admin review
                wp_die("Custom JS contains disallowed functions: $bad_func");
            }
        }
    }
}

function rpd_ccs_render_display_conditions_box($post) {
    wp_nonce_field('rpd_ccs_display_conditions_nonce', 'rpd_ccs_display_conditions_nonce_field');

    $targets = get_post_meta($post->ID, '_rpd_ccs_display_targets', true);
    $targets = is_array($targets) ? $targets : [];

    ?>
    <p><strong>Post/Page IDs or Slugs</strong><br>
    <input type="text" name="rpd_ccs_targets[ids]" value="<?php echo esc_attr($targets['ids'] ?? ''); ?>" style="width:100%;" />
    <small>Comma-separated (e.g. <code>42, about-us</code>)</small></p>

    <p><strong>Post Types</strong><br>
    <input type="text" name="rpd_ccs_targets[post_types]" value="<?php echo esc_attr($targets['post_types'] ?? ''); ?>" style="width:100%;" />
    <small>e.g. <code>post,page</code></small></p>

    <p><strong>Categories</strong><br>
    <input type="text" name="rpd_ccs_targets[categories]" value="<?php echo esc_attr($targets['categories'] ?? ''); ?>" style="width:100%;" /></p>

    <p><strong>Tags</strong><br>
    <input type="text" name="rpd_ccs_targets[tags]" value="<?php echo esc_attr($targets['tags'] ?? ''); ?>" style="width:100%;" /></p>

    <p><strong>URL Regex</strong><br>
    <input type="text" name="rpd_ccs_targets[url_regex]" value="<?php echo esc_attr($targets['url_regex'] ?? ''); ?>" style="width:100%;" />
    <small>e.g. <code>/blog/.*/</code></small></p>
    <?php
}

add_action('save_post_rpd_custom_code', function($post_id) {
    if (!isset($_POST['rpd_ccs_display_conditions_nonce_field']) || !wp_verify_nonce($_POST['rpd_ccs_display_conditions_nonce_field'], 'rpd_ccs_display_conditions_nonce')) {
        return;
    }

    if (!current_user_can('edit_post', $post_id)) { 
        return;
    }

    if (isset($_POST['rpd_ccs_targets']) && is_array($_POST['rpd_ccs_targets'])) {
        $clean = array_map('sanitize_text_field', $_POST['rpd_ccs_targets']);
        update_post_meta($post_id, '_rpd_ccs_display_targets', $clean);
    }
});


//
// End - CPT meta boxes
//



//
// Start - Inject code into pages
//

add_action('wp_head', function() {
    $args = ['post_type' => 'rpd_custom_code', 'post_status' => 'publish', 'posts_per_page' => -1];
    $snippets = get_posts($args);

    foreach ($snippets as $snippet) {
        $rules = get_post_meta($snippet->ID, '_rpd_ccs_display_targets', true);
        if (!rpd_ccs_snippet_matches($snippet, $rules)) continue;

        $type = get_post_meta($snippet->ID, '_rpd_ccs_code_type', true);
        $code = wp_strip_all_tags( get_post_meta($snippet->ID, '_rpd_ccs_code_body', true), true);

        if ($type === 'css') {
            echo "<style id='rpd-ccs-snippet-{$snippet->ID}'>\n" . $code . "\n</style>";
        }
    }
}, 100);

add_action('wp_footer', function() {
    $args = ['post_type' => 'rpd_custom_code', 'post_status' => 'publish', 'posts_per_page' => -1];
    $snippets = get_posts($args);

    foreach ($snippets as $snippet) {
        $rules = get_post_meta($snippet->ID, '_rpd_ccs_display_targets', true);
        if (!rpd_ccs_snippet_matches($snippet, $rules)) continue;

        $type = get_post_meta($snippet->ID, '_rpd_ccs_code_type', true);
        $code = get_post_meta($snippet->ID, '_rpd_ccs_code_body', true);

        if ($type === 'js') {
            echo "<script id='rpd-ccs-snippet-{$snippet->ID}'>\n" . $code . "\n</script>";
        }
    }
}, 100);

function rpd_ccs_snippet_matches($snippet, $rules) {
    if (!is_array($rules)) return false;
    global $post;

    $url = $_SERVER['REQUEST_URI'] ?? '';

    if (!empty($rules['ids'])) {
        $ids = array_map('trim', explode(',', $rules['ids']));
        if ( $post ) {
            if (in_array((string)$post->ID, $ids) || in_array($post->post_name, $ids)) {
                return true;
            }
        }
    }

    if (!empty($rules['post_types'])) {
        $pt = array_map('trim', explode(',', $rules['post_types']));
        if (in_array(get_post_type(), $pt)) {
            return true;
        }
    }

    if (!empty($rules['categories']) && has_category(explode(',', $rules['categories']), $post)) {
        return true;
    }

    if (!empty($rules['tags']) && has_tag(explode(',', $rules['tags']), $post)) {
        return true;
    }

    if (!empty($rules['url_regex']) && preg_match('@' . $rules['url_regex'] . '@', $url)) {
        return true;
    }

    return false;
}

//
// End - Inject code into pages
//



//
// Import/Export functions
//
add_action('admin_menu', function () {
    require_once('rpd-custom-code-import-export.php');
    add_submenu_page('tools.php', 'RPD Custom Code Export/Import', 'RPD Custom Code Export/Import', 'manage_options', 'rpd-export-import', 'rpd_export_import_page');
});

function rpd_export_import_page() {
    $importer = new RPD_Custom_Code_Importer_Exporter();

    if (isset($_POST['export'])) {
        $importer->download_json_export();
    }

    if (isset($_POST['import']) && !empty($_FILES['import_file']['tmp_name'])) {
        $json = file_get_contents($_FILES['import_file']['tmp_name']);
        $result = $importer->import_from_json($json);

        if (is_wp_error($result)) {
            echo '<div class="error"><p>Error: ' . esc_html($result->get_error_message()) . '</p></div>';
        } else {
            echo '<div class="updated"><p>Imported ' . count($result) . ' posts.</p></div>';
        }
    }

    ?>
    <div class="wrap">
        <h1>RPD Custom Code Export/Import</h1>
        <form method="post">
            <p><input type="submit" name="export" class="button-primary" value="Export All"></p>
        </form>
        <hr>
        <form method="post" enctype="multipart/form-data">
            <p><input type="file" name="import_file" required></p>
            <p><input type="submit" name="import" class="button-secondary" value="Import"></p>
        </form>
    </div>
    <?php
}
//
// End - Import/Export functions
//

