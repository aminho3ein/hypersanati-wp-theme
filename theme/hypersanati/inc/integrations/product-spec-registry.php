<?php
defined('ABSPATH') || exit;

/**
 * Extensible registry of public product specifications.
 *
 * Defines metadata mappings only.
 * Does not create or duplicate product data.
 */

function hsb_integration_get_spec_registry(): array {

    $registry = array(
        '_mpn_part_number'    => ['label' => 'شماره فنی / پارت نامبر'],
        '_inner_diameter'     => ['label' => 'قطر داخلی', 'unit' => 'mm'],
        '_outer_diameter'     => ['label' => 'قطر خارجی', 'unit' => 'mm'],
        '_bearing_width'      => ['label' => 'عرض', 'unit' => 'mm'],
        '_bearing_seal'       => ['label' => 'نوع آب‌بندی'],
        '_bearing_clearance'  => ['label' => 'لقی'],
        '_bearing_precision'  => ['label' => 'کلاس دقت'],
        '_bearing_material'   => ['label' => 'جنس'],
        '_bearing_cage'       => ['label' => 'قفسه'],
        '_bearing_lubrication'=> ['label' => 'روانکاری'],
        '_dynamic_load'       => ['label' => 'بار دینامیکی'],
        '_static_load'        => ['label' => 'بار استاتیکی'],
        '_max_rpm'            => ['label' => 'حداکثر دور'],
        '_country_origin'     => ['label' => 'کشور سازنده'],
        '_bearing_usage'      => ['label' => 'کاربرد'],
        '_bearing_industry'   => ['label' => 'صنعت'],
        '_equivalent_codes'   => ['label' => 'کدهای معادل'],
    );

    return apply_filters(
        'hsb_integration_spec_registry',
        $registry
    );
}
