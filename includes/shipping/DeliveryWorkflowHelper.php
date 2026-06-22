<?php

declare(strict_types=1);

namespace ArDesign\Shared\Shipping;

defined('ABSPATH') || exit;

final class DeliveryWorkflowHelper
{
    /**
     * @param callable(\WC_Order, string): bool $orderUsesCarrier
     */
    public static function canUpdateSharedShipmentData(
        \WC_Order $order,
        string $carrier,
        callable $orderUsesCarrier,
        string $carrierMetaKey = '_ard_shipping_carrier'
    ): bool {
        $existingCarrier = (string) $order->get_meta($carrierMetaKey, true);

        if ($existingCarrier === '' || $existingCarrier === $carrier) {
            return true;
        }

        return (bool) $orderUsesCarrier($order, $carrier);
    }

    /**
     * @param callable(string): bool $shippingMethodMatcher
     */
    public static function orderHasMatchingShippingMethod(\WC_Order $order, callable $shippingMethodMatcher): bool
    {
        foreach ($order->get_shipping_methods() as $shippingMethod) {
            if (! is_object($shippingMethod) || ! method_exists($shippingMethod, 'get_method_id')) {
                continue;
            }

            $methodId = sanitize_key((string) $shippingMethod->get_method_id());

            if ((bool) $shippingMethodMatcher($methodId)) {
                return true;
            }
        }

        return false;
    }

    public static function getWorkflowEventName(string $constantName, string $fallbackEvent): string
    {
        return defined($constantName)
            ? (string) constant($constantName)
            : $fallbackEvent;
    }

    /**
     * @param mixed $order
     * @param array<string, mixed> $shipmentData
     */
    public static function shouldHandleDeliveryWorkflowLocally($order, array $shipmentData): bool
    {
        $owner = function_exists('apply_filters')
            ? (string) apply_filters('ard_shipping_delivery_workflow_owner', 'carrier', $order, $shipmentData)
            : 'carrier';

        return 'carrier' === $owner;
    }

    /**
     * @param mixed $order
     * @param string[] $defaultMethods
     */
    public static function shouldSendInvoiceAfterDelivery($order, string $filterName, array $defaultMethods = array('cod')): bool
    {
        if (! $order instanceof \WC_Order || ! is_callable(array($order, 'get_payment_method'))) {
            return false;
        }

        $paymentMethod = sanitize_key((string) $order->get_payment_method());

        $codPaymentMethods = function_exists('apply_filters')
            ? (array) apply_filters($filterName, $defaultMethods, $order)
            : $defaultMethods;

        $codPaymentMethods = array_values(array_filter(array_map('sanitize_key', $codPaymentMethods)));

        return in_array($paymentMethod, $codPaymentMethods, true);
    }

    /**
     * @param mixed $order
     */
    public static function ensureInvoiceFile($order): ?string
    {
        if (! $order instanceof \WC_Order) {
            return null;
        }

        if (function_exists('ard_workflow_get_invoice_file_for_order')) {
            return \ard_workflow_get_invoice_file_for_order($order);
        }

        if (! function_exists('wcpdf_get_document') || ! function_exists('wcpdf_get_document_file')) {
            return null;
        }

        $document = wcpdf_get_document('invoice', $order, true);

        if (! $document) {
            return null;
        }

        $file = wcpdf_get_document_file($document, 'pdf');

        return $file && file_exists($file) ? $file : null;
    }

    public static function getDeliveryEventName(string $fallbackEvent): string
    {
        return self::getWorkflowEventName('ARD_WORKFLOW_EVENT_SHIPMENT_DELIVERED', $fallbackEvent);
    }
}
