<?php

defined('ABSPATH') || exit;

defined('ARD_WORKFLOW_STATUS_MANUAL_REVIEW') || define('ARD_WORKFLOW_STATUS_MANUAL_REVIEW', 'manual-review');
defined('ARD_WORKFLOW_STATUS_IN_TRANSIT') || define('ARD_WORKFLOW_STATUS_IN_TRANSIT', 'v-preprave');
defined('ARD_WORKFLOW_STATUS_PACKED') || define('ARD_WORKFLOW_STATUS_PACKED', 'zabalena');
defined('ARD_WORKFLOW_STATUS_FULFILLED') || define('ARD_WORKFLOW_STATUS_FULFILLED', 'vybavena');
defined('ARD_WORKFLOW_STATUS_PICKED_UP') || define('ARD_WORKFLOW_STATUS_PICKED_UP', 'prevzata');
defined('ARD_WORKFLOW_STATUS_NOT_PICKED_UP') || define('ARD_WORKFLOW_STATUS_NOT_PICKED_UP', 'neprevzata');
defined('ARD_WORKFLOW_STATUS_WAITING_FOR_RESTOCK') || define('ARD_WORKFLOW_STATUS_WAITING_FOR_RESTOCK', 'restock-wait');
defined('ARD_WORKFLOW_STATUS_COMPLETED') || define('ARD_WORKFLOW_STATUS_COMPLETED', 'completed');
defined('ARD_WORKFLOW_STATUS_CANCELLED') || define('ARD_WORKFLOW_STATUS_CANCELLED', 'cancelled');
defined('ARD_WORKFLOW_STATUS_CANCELLED_LOCAL') || define('ARD_WORKFLOW_STATUS_CANCELLED_LOCAL', 'zrusena');
defined('ARD_WORKFLOW_STATUS_FAILED') || define('ARD_WORKFLOW_STATUS_FAILED', 'failed');
defined('ARD_WORKFLOW_STATUS_REFUNDED') || define('ARD_WORKFLOW_STATUS_REFUNDED', 'refunded');

if (! function_exists('ard_workflow_normalize_status')) {
    function ard_workflow_normalize_status(string $status): string
    {
        $status = sanitize_key($status);

        return str_starts_with($status, 'wc-') ? substr($status, 3) : $status;
    }
}

if (! function_exists('ard_workflow_wc_status_key')) {
    function ard_workflow_wc_status_key(string $status): string
    {
        $status = ard_workflow_normalize_status($status);

        return $status !== '' ? 'wc-' . $status : '';
    }
}

if (! function_exists('ard_workflow_status_catalog')) {
    /**
     * Canonical Slovak labels for every current and recognized legacy order status.
     *
     * @return array<string, array{label: string, owner: string}>
     */
    function ard_workflow_status_catalog(): array
    {
        return array(
            'pending' => array(
                'label' => 'Prijatá',
                'owner' => 'woocommerce',
            ),
            'processing' => array(
                'label' => 'Spracováva sa',
                'owner' => 'woocommerce',
            ),
            'on-hold' => array(
                'label' => 'Čaká na platbu',
                'owner' => 'woocommerce',
            ),
            ARD_WORKFLOW_STATUS_MANUAL_REVIEW => array(
                'label' => 'Manuálna kontrola',
                'owner' => 'ar-design-order-review-guard',
            ),
            ARD_WORKFLOW_STATUS_WAITING_FOR_RESTOCK => array(
                'label' => 'Čaká na naskladnenie',
                'owner' => 'custom-order-statuses',
            ),
            ARD_WORKFLOW_STATUS_PACKED => array(
                'label' => 'Zabalená',
                'owner' => 'custom-order-statuses',
            ),
            ARD_WORKFLOW_STATUS_IN_TRANSIT => array(
                'label' => 'V preprave',
                'owner' => 'shared-carrier-workflow',
            ),
            ARD_WORKFLOW_STATUS_PICKED_UP => array(
                'label' => 'Prevzatá',
                'owner' => 'custom-order-statuses',
            ),
            ARD_WORKFLOW_STATUS_NOT_PICKED_UP => array(
                'label' => 'Neprevzatá',
                'owner' => 'custom-order-statuses',
            ),
            ARD_WORKFLOW_STATUS_CANCELLED => array(
                'label' => 'Zrušená',
                'owner' => 'woocommerce',
            ),
            ARD_WORKFLOW_STATUS_FULFILLED => array(
                'label' => 'Vybavená',
                'owner' => 'legacy-disabled',
            ),
            ARD_WORKFLOW_STATUS_COMPLETED => array(
                'label' => 'Vybavená',
                'owner' => 'legacy-disabled',
            ),
            ARD_WORKFLOW_STATUS_CANCELLED_LOCAL => array(
                'label' => 'Zrušená',
                'owner' => 'legacy-disabled',
            ),
            ARD_WORKFLOW_STATUS_FAILED => array(
                'label' => 'Neúspešná',
                'owner' => 'legacy-disabled',
            ),
            ARD_WORKFLOW_STATUS_REFUNDED => array(
                'label' => 'Refundovaná',
                'owner' => 'legacy-disabled',
            ),
        );
    }
}

if (! function_exists('ard_workflow_get_status_label')) {
    function ard_workflow_get_status_label(string $slug, string $fallback = ''): string
    {
        $slug = ard_workflow_normalize_status($slug);
        $catalog = ard_workflow_status_catalog();

        if (isset($catalog[$slug]['label'])) {
            return $catalog[$slug]['label'];
        }

        return $fallback !== '' ? $fallback : ucfirst(str_replace('-', ' ', $slug));
    }
}
