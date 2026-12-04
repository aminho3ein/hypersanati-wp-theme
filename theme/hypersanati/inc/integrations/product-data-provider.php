<?php
defined('ABSPATH') || exit;

require_once __DIR__ . '/product-spec-registry.php';

/**
 * Shared product data provider for external integrations.
 *
 * Read-only access to existing product metadata.
 * No database writes or duplicated product data.
 */

function hsb_integration_get_product_specs($product_id): array {
    $product_id = absint($product_id);

    if (!$product_id || get_post_type($product_id) !== 'product') {
        return array();
    }

    $registry = hsb_integration_get_spec_registry();
    $specs = array();

    foreach ($registry as $meta_key => $definition) {

        if (
            !is_string($meta_key)
            || $meta_key === ''
            || !is_array($definition)
            || empty($definition['label'])
            || !is_string($definition['label'])
        ) {
            continue;
        }

        $label = trim($definition['label']);

        if ($label === '') {
            continue;
        }

        $raw = get_post_meta($product_id, $meta_key, true);

        if (!is_scalar($raw)) {
            continue;
        }

        $value = trim((string) $raw);

        if ($value === '') {
            continue;
        }

        $unit = isset($definition['unit'])
            && is_string($definition['unit'])
            ? trim($definition['unit'])
            : '';

        if (
            $unit !== ''
            && preg_match('/^-?[0-9]+(?:[.,][0-9]+)?$/', $value)
        ) {
            $value .= ' ' . $unit;
        }

        $specs[$label] = $value;
    }

    $brand = '';

    if (function_exists('hsb_get_product_brand_data')) {
        $brand_data = hsb_get_product_brand_data($product_id);

        if (is_array($brand_data) && !empty($brand_data['name'])) {
            $brand = trim((string) $brand_data['name']);
        }
    }

    if ($brand === '') {
        $terms = get_the_terms($product_id, 'product_brand');

        if (!empty($terms) && !is_wp_error($terms)) {
            $brand = trim((string) $terms[0]->name);
        }
    }

    if ($brand !== '') {
        $specs['برند'] = $brand;
    }

    return $specs;
}
