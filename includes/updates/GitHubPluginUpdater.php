<?php

declare(strict_types=1);

namespace ArDesign\Shared\Updates;

defined('ABSPATH') || exit;

class GitHubPluginUpdater
{
    private const CACHE_TTL = 900;

    private string $repositoryFullName;
    private string $pluginBasename;
    private string $currentVersion;

    /** @var array<string, mixed> */
    private array $config;

    /**
     * @param array<string, mixed> $config
     */
    public function __construct(string $repositoryFullName, string $pluginBasename, string $currentVersion, array $config)
    {
        $this->repositoryFullName = $repositoryFullName;
        $this->pluginBasename = $pluginBasename;
        $this->currentVersion = $currentVersion;
        $this->config = $config;
    }

    public function register(): void
    {
        add_filter('pre_set_site_transient_update_plugins', array($this, 'injectUpdateData'));
        add_filter('plugins_api', array($this, 'injectPluginInfo'), 20, 3);
        add_action('upgrader_process_complete', array($this, 'clearCacheAfterUpgrade'), 10, 2);
    }

    /**
     * @param mixed $transient
     * @return mixed
     */
    public function injectUpdateData($transient)
    {
        if (! is_object($transient) || ! isset($transient->checked) || ! is_array($transient->checked)) {
            return $transient;
        }

        $release = $this->getLatestRelease();

        if (empty($release)) {
            return $transient;
        }

        $latestVersion = (string) ($release['version'] ?? '');
        $packageUrl = (string) ($release['package_url'] ?? '');
        $detailsUrl = (string) ($release['details_url'] ?? '');

        if ('' === $latestVersion || '' === $packageUrl || version_compare($latestVersion, $this->currentVersion, '<=')) {
            return $transient;
        }

        $transient->response[$this->pluginBasename] = (object) array(
            'slug' => $this->getConfigString('plugin_slug'),
            'plugin' => $this->pluginBasename,
            'new_version' => $latestVersion,
            'url' => $detailsUrl,
            'package' => $packageUrl,
        );

        return $transient;
    }

    /**
     * @param mixed $result
     * @param mixed $action
     * @param mixed $args
     * @return mixed
     */
    public function injectPluginInfo($result, $action, $args)
    {
        if ('plugin_information' !== $action || ! is_object($args) || ! isset($args->slug) || $this->getConfigString('plugin_slug') !== (string) $args->slug) {
            return $result;
        }

        $release = $this->getLatestRelease();
        $version = ! empty($release['version']) ? (string) $release['version'] : $this->currentVersion;
        $details = ! empty($release['details_url']) ? (string) $release['details_url'] : 'https://github.com/' . $this->repositoryFullName;
        $body = ! empty($release['body']) ? (string) $release['body'] : '';
        $textDomain = $this->getConfigString('text_domain');
        $description = $this->getConfigString('description');
        $authorLabel = $this->getConfigString('author_label');

        return (object) array(
            'name' => $this->getConfigString('plugin_name'),
            'slug' => $this->getConfigString('plugin_slug'),
            'version' => $version,
            'author' => '<a href="https://github.com/' . esc_attr($this->repositoryFullName) . '">' . esc_html($authorLabel) . '</a>',
            'homepage' => $details,
            'download_link' => (string) ($release['package_url'] ?? ''),
            'sections' => array(
                'description' => __($description, $textDomain),
                'changelog' => '' !== $body
                    ? wp_kses_post(nl2br(esc_html($body)))
                    : __('Changelog nie je dostupný.', $textDomain),
            ),
        );
    }

    /**
     * @return array<string, string>
     */
    private function getLatestRelease(): array
    {
        $cached = get_transient($this->getCacheKey());

        if (is_array($cached) && isset($cached['version'])) {
            return $cached;
        }

        $requestUrl = sprintf('https://api.github.com/repos/%s/releases/latest', $this->repositoryFullName);
        $response = wp_remote_get(
            $requestUrl,
            array(
                'timeout' => 15,
                'headers' => array(
                    'Accept' => 'application/vnd.github+json',
                    'User-Agent' => $this->getConfigString('user_agent_slug') . '/' . $this->currentVersion,
                ),
            )
        );

        if (is_wp_error($response)) {
            return array();
        }

        if (200 !== (int) wp_remote_retrieve_response_code($response)) {
            return array();
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode((string) $body, true);

        if (! is_array($data)) {
            return array();
        }

        $tagName = isset($data['tag_name']) ? (string) $data['tag_name'] : '';
        $version = ltrim($tagName, 'v');
        $package = $this->extractZipAssetUrl($data, $version);
        $details = isset($data['html_url']) ? (string) $data['html_url'] : '';
        $changelog = isset($data['body']) ? (string) $data['body'] : '';

        if ('' === $version || '' === $package) {
            return array();
        }

        $release = array(
            'version' => $version,
            'package_url' => $package,
            'details_url' => $details,
            'body' => $changelog,
        );

        set_transient($this->getCacheKey(), $release, self::CACHE_TTL);

        return $release;
    }

    /**
     * @param mixed $upgrader
     * @param mixed $options
     */
    public function clearCacheAfterUpgrade($upgrader, $options): void
    {
        if (! is_array($options) || ! isset($options['type'], $options['action'])) {
            return;
        }

        if ('plugin' !== $options['type'] || 'update' !== $options['action']) {
            return;
        }

        $plugins = isset($options['plugins']) && is_array($options['plugins']) ? $options['plugins'] : array();

        if (in_array($this->pluginBasename, $plugins, true)) {
            delete_transient($this->getCacheKey());
        }
    }

    /**
     * @param array<string, mixed> $releaseData
     */
    private function extractZipAssetUrl(array $releaseData, string $releaseVersion): string
    {
        $assets = isset($releaseData['assets']) && is_array($releaseData['assets']) ? $releaseData['assets'] : array();
        $fallbackUrl = '';
        $prefixFallback = '';

        $preferredNames = $this->getPreferredZipNames($releaseVersion);
        $preferredPrefixes = $this->getPreferredZipPrefixes();
        $allowAnyFallback = (bool) ($this->config['allow_any_zip_fallback'] ?? true);

        foreach ($assets as $asset) {
            if (! is_array($asset)) {
                continue;
            }

            $name = isset($asset['name']) ? strtolower((string) $asset['name']) : '';
            $url = isset($asset['browser_download_url']) ? (string) $asset['browser_download_url'] : '';

            if ('' === $url || ! str_ends_with($name, '.zip')) {
                continue;
            }

            if (in_array($name, $preferredNames, true)) {
                return $url;
            }

            foreach ($preferredPrefixes as $prefix) {
                if ('' !== $prefix && 0 === strpos($name, $prefix) && '' === $prefixFallback) {
                    $prefixFallback = $url;
                }
            }

            if ('' === $fallbackUrl) {
                $fallbackUrl = $url;
            }
        }

        if ('' !== $prefixFallback) {
            return $prefixFallback;
        }

        return $allowAnyFallback ? $fallbackUrl : '';
    }

    /**
     * @return string[]
     */
    private function getPreferredZipNames(string $releaseVersion): array
    {
        $values = array();
        $configured = $this->config['preferred_zip_names'] ?? array();

        if (is_array($configured)) {
            foreach ($configured as $name) {
                if (is_string($name) && '' !== $name) {
                    $values[] = strtolower($name);
                }
            }
        }

        if ((bool) ($this->config['include_versioned_slug_zip'] ?? false) && '' !== $releaseVersion) {
            $values[] = strtolower($this->getConfigString('plugin_slug') . '-' . $releaseVersion . '.zip');
        }

        return array_values(array_unique($values));
    }

    /**
     * @return string[]
     */
    private function getPreferredZipPrefixes(): array
    {
        $configured = $this->config['preferred_zip_prefixes'] ?? array();

        if (! is_array($configured)) {
            return array();
        }

        $values = array();

        foreach ($configured as $prefix) {
            if (is_string($prefix) && '' !== $prefix) {
                $values[] = strtolower($prefix);
            }
        }

        return array_values(array_unique($values));
    }

    private function getCacheKey(): string
    {
        $prefix = $this->getConfigString('cache_key_prefix');

        return $prefix . md5($this->repositoryFullName);
    }

    private function getConfigString(string $key): string
    {
        $value = $this->config[$key] ?? '';

        return is_string($value) ? $value : '';
    }
}
