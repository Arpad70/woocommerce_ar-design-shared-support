<?php
/**
 * Plugin Name: AR Design Shared Support
 * Plugin URI: https://github.com/Arpad70/woocommerce_ar-design-shared-support
 * Description: Shared runtime classes for AR Design WooCommerce plugins.
 * Version: 1.0.1
 * Author: Arpád Horák
 * Author URI: https://arpad-horak.cz
 * Developer: Arpád Horák
 * Developer URI: https://arpad-horak.cz
 * Update URI: https://github.com/Arpad70/woocommerce_ar-design-shared-support
 * Requires at least: 6.7
 * Requires PHP: 8.0
 * Text Domain: ar-design-shared-support
 * Domain Path: /languages
 * License: GPLv2
 * License URI: https://www.gnu.org/licenses/gpl-2.0.txt
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

define('ARD_SHARED_SUPPORT_VERSION', '1.0.1');
define('ARD_SHARED_SUPPORT_FILE', __FILE__);
define('ARD_SHARED_SUPPORT_BASENAME', plugin_basename(__FILE__));
define('ARD_SHARED_SUPPORT_PATH', plugin_dir_path(__FILE__));
define('ARD_SHARED_SUPPORT_GITHUB_REPOSITORY', 'Arpad70/woocommerce_ar-design-shared-support');

require_once ARD_SHARED_SUPPORT_PATH . 'includes/workflow/OrderStatusCatalog.php';

add_action(
    'plugins_loaded',
    static function (): void {
        load_plugin_textdomain(
            'ar-design-shared-support',
            false,
            dirname(ARD_SHARED_SUPPORT_BASENAME) . '/languages'
        );
    }
);

add_action(
    'init',
    static function (): void {
        require_once ARD_SHARED_SUPPORT_PATH . 'includes/updates/GitHubPluginUpdater.php';

        $updater = new \ArDesign\Shared\Updates\GitHubPluginUpdater(
            ARD_SHARED_SUPPORT_GITHUB_REPOSITORY,
            ARD_SHARED_SUPPORT_BASENAME,
            ARD_SHARED_SUPPORT_VERSION,
            array(
                'plugin_slug' => 'ar-design-shared-support',
                'plugin_name' => 'AR Design Shared Support',
                'text_domain' => 'ar-design-shared-support',
                'description' => 'Shared runtime classes for AR Design WooCommerce plugins.',
                'author_label' => 'Arpad70',
                'user_agent_slug' => 'ar-design-shared-support',
                'cache_key_prefix' => 'ard_shared_support_release_data_',
                'preferred_zip_names' => array('ar-design-shared-support.zip'),
                'preferred_zip_prefixes' => array('ar-design-shared-support-'),
                'include_versioned_slug_zip' => true,
                'allow_any_zip_fallback' => true,
            )
        );

        $updater->register();
    }
);
