<?php
defined('ABSPATH') || exit;

require_once dirname(__DIR__) . '/product-data-provider.php';

/**
 * Torob integration adapter.
 *
 * Exposes existing product specifications as virtual
 * WooCommerce attributes during Torob product extraction.
 *
 * No database writes.
 * No changes to product selection or sales logic.
 */

function hsb_torob_is_extraction_context(): bool {
    $trace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 12);

    foreach ($trace as $frame) {
        if (
            ($frame['class'] ?? '') ===
                'Torob\ProductExtraction\ProductExtractor'
            && ($frame['function'] ?? '') === 'get_product_values'
        ) {
            return true;
        }
    }

    return false;
}

function hsb_torob_virtual_attributes($attributes, $product) {

    if (
        !is_array($attributes)
        || !($product instanceof WC_Product)
        || !hsb_torob_is_extraction_context()
    ) {
        return $attributes;
    }

    $specs = hsb_integration_get_product_specs(
        $product->get_id()
    );

    $existing_labels = array();

    foreach ($attributes as $attribute) {
        if ($attribute instanceof WC_Product_Attribute) {
            $label = wc_attribute_label(
                $attribute->get_name()
            );

            $existing_labels[$label] = true;
        }
    }

    foreach ($specs as $label => $value) {

        if (isset($existing_labels[$label])) {
            continue;
        }

        $key = sanitize_title($label);

        if ($key === '' || array_key_exists($key, $attributes)) {
            continue;
        }

        $attribute = new WC_Product_Attribute();

        $attribute->set_id(0);
        $attribute->set_name($label);
        $attribute->set_options(array($value));
        $attribute->set_position(count($attributes));
        $attribute->set_visible(true);
        $attribute->set_variation(false);

        $attributes[$key] = $attribute;
        $existing_labels[$label] = true;
    }

    return $attributes;
}

add_filter(
    'woocommerce_product_get_attributes',
    'hsb_torob_virtual_attributes',
    20,
    2
);
