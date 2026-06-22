<?php

declare(strict_types=1);

use ArDesign\Shared\Updates\GitHubPluginUpdater;
use ArDesign\Shared\Updates\PluginRollbackManager;

defined('ABSPATH') || exit;

require_once WP_PLUGIN_DIR . '/ar-design-shared-support/includes/updates/GitHubPluginUpdater.php';
require_once WP_PLUGIN_DIR . '/ar-design-shared-support/includes/updates/PluginRollbackManager.php';

if (!function_exists('ard_shared_register_reporting_module_update_runtime')) {
    /**
     * @param array<string, mixed> $config
     */
    function ard_shared_register_reporting_module_update_runtime(array $config): void
    {
        add_action('init', static function () use ($config): void {
            load_plugin_textdomain(
                (string) ($config['text_domain'] ?? ''),
                false,
                dirname((string) ($config['basename'] ?? '')) . '/languages'
            );
        });

        if (($config['register_updater'] ?? true) === true) {
            $slug = (string) ($config['slug'] ?? '');

            $updater = new GitHubPluginUpdater(
                (string) ($config['repository'] ?? ''),
                (string) ($config['basename'] ?? ''),
                (string) ($config['version'] ?? ''),
                array(
                    'plugin_slug' => $slug,
                    'plugin_name' => (string) ($config['plugin_name'] ?? ''),
                    'text_domain' => (string) ($config['text_domain'] ?? ''),
                    'description' => (string) ($config['description'] ?? ''),
                    'author_label' => 'Arpad70',
                    'user_agent_slug' => $slug,
                    'cache_key_prefix' => 'ard_reporting_release_' . $slug . '_',
                    'preferred_zip_names' => array($slug . '.zip'),
                    'preferred_zip_prefixes' => array($slug . '-'),
                    'allow_any_zip_fallback' => true,
                )
            );

            $updater->register();
        }

        $rollback = new PluginRollbackManager(
            (string) ($config['basename'] ?? ''),
            (string) ($config['path'] ?? ''),
            array(
                'backup_dir' => 'ard-reporting-module-backups',
                'hash_backup_by_plugin_basename' => true,
                'error_code' => 'ard_reporting_module_rollback_performed',
                'error_message' => (string) ($config['rollback_message'] ?? ''),
                'text_domain' => (string) ($config['text_domain'] ?? ''),
            )
        );

        $rollback->register();
    }
}
