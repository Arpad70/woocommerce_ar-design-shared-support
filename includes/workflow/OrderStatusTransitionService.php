<?php

declare(strict_types=1);

namespace ArDesign\Shared\Workflow;

defined('ABSPATH') || exit;

final class OrderStatusTransitionService
{
    /**
     * @param mixed $order
     * @param string[] $blockedStatuses
     */
    public static function transition(
        $order,
        string $targetStatus,
        string $internalNote,
        string $textDomain,
        string $customerNote = '',
        bool $notifyCustomer = false,
        array $blockedStatuses = array()
    ): bool {
        if (! $order instanceof \WC_Order) {
            return false;
        }

        $targetStatus = self::normalizeStatus($targetStatus);

        if ('' === $targetStatus) {
            return false;
        }

        if (! self::isStatusAvailable($targetStatus)) {
            $order->add_order_note(sprintf(
                /* translators: %s: requested WooCommerce order status slug. */
                __('Requested workflow status "%s" is not available, so the order status was not changed.', $textDomain),
                $targetStatus
            ));

            return false;
        }

        if ($order->has_status(array($targetStatus))) {
            return false;
        }

        $normalizedBlockedStatuses = array_values(array_filter(array_map(array(__CLASS__, 'normalizeStatus'), $blockedStatuses)));

        if ($normalizedBlockedStatuses !== array() && $order->has_status($normalizedBlockedStatuses)) {
            return false;
        }

        $order->update_status($targetStatus, $internalNote);

        if ($notifyCustomer && '' !== $customerNote) {
            $order->add_order_note($customerNote, true, false);
        }

        return true;
    }

    private static function normalizeStatus(string $status): string
    {
        if (function_exists('ard_workflow_normalize_status')) {
            return (string) ard_workflow_normalize_status($status);
        }

        return sanitize_key($status);
    }

    private static function isStatusAvailable(string $status): bool
    {
        $statuses = function_exists('wc_get_order_statuses') ? wc_get_order_statuses() : array();

        if (function_exists('ard_workflow_wc_status_key')) {
            return isset($statuses[ard_workflow_wc_status_key($status)]);
        }

        return isset($statuses['wc-' . $status]);
    }
}
