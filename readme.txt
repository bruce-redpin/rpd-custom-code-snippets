=== RPD Custom Code Snippets ===

Author: Redpin
Tested up to:      6.8
Stable tag: 2025.02
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Allows admins to create and manage custom CSS/JS code snippets stored as a custom post type.


== Description ==

Create blocks of CSS or JS and inject them into specific posts or pages.


== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/rpd-custom-code-snippets` directory, or install the plugin through the WordPress plugins screen directly.
2. Activate the plugin through the 'Plugins' screen in WordPress
3. Add new snippets via the Appearance menu


= Versions =

v2025.01 - Initial version
v2025.02 - rpd_ccs_save_code_meta() - Don't use wp_unslash here - otherwise unicode values stored in :before { content: "\f100"; } will be removed.