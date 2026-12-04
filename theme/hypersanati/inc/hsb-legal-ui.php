<?php
/**
 * Legal pages UI — presentation only. Does not publish pages or alter their contents.
 */
if (!defined('ABSPATH')) { exit; }

function hsb_legal_ui_is_target() {
    if (!is_page()) {
        return false;
    }

    $slug = get_post_field(
        'post_name',
        get_queried_object_id()
    );

    return in_array($slug, array(
        'olfat-privacy-policy',
        'olfat-terms-and-conditions',
        'privacy-policy',
        'terms-and-conditions'
    ), true);
}

function hsb_legal_ui_kind() {
    $slug = get_post_field(
        'post_name',
        get_queried_object_id()
    );

    return in_array($slug, array(
        'olfat-privacy-policy',
        'privacy-policy'
    ), true) ? 'privacy' : 'terms';
}

add_action('wp_enqueue_scripts', function () {
    $is_legal = hsb_legal_ui_is_target();
    $is_checkout = function_exists('is_checkout') && is_checkout();

    if (!$is_legal && !$is_checkout) { return; }

    $base = get_template_directory();
    $uri = get_template_directory_uri();
    $css = '/assets/css/hsb-legal-ui.css';
    $js = '/assets/js/hsb-legal-ui.js';
    wp_enqueue_style('hsb-legal-ui', $uri . $css, array(), (string) filemtime($base . $css));
    if ($is_legal) {
        wp_enqueue_script('hsb-legal-ui', $uri . $js, array(), (string) filemtime($base . $js), true);
    }
});

add_filter('body_class', function ($classes) {
    if (hsb_legal_ui_is_target()) { $classes[] = 'hsb-legal-page'; }
    return $classes;
});

add_filter('the_content', function ($content) {
    if (is_admin() || !is_main_query() || !in_the_loop() || !hsb_legal_ui_is_target()) { return $content; }
    $kind = hsb_legal_ui_kind();
    $legal = hsb_legal_get_settings(
        get_queried_object_id(),
        $kind
    );
    $title = $legal['title'];
    $eyebrow = $legal['eyebrow'];
    $intro = $legal['intro'];
    $footer_settings = function_exists('hypersanati_get_footer_settings')
        ? hypersanati_get_footer_settings()
        : array();

    $footer_logo_id = absint(
        $footer_settings['footer_logo_id'] ?? 0
    );

    $footer_logo_url = $footer_logo_id
        ? wp_get_attachment_image_url($footer_logo_id, 'full')
        : '';

    if (empty($footer_logo_url)) {
        $footer_logo_url = get_template_directory_uri()
            . '/assets/images/main-logo/logo.jpg';
    }

    $hero_logo = '<img class="hsb-legal__hero-logo" src="'
        . esc_url($footer_logo_url) . '" alt="">';

    $html = '<div class="hsb-legal" dir="rtl" data-kind="' . esc_attr($kind) . '">';
    $html .= '<div class="hsb-legal__breadcrumbs"><a href="' . esc_url(home_url('/')) . '">صفحه اصلی</a><span aria-hidden="true">‹</span><span>' . esc_html($title) . '</span></div>';
    $html .= '<header class="hsb-legal__hero"><span class="hsb-legal__hero-mark" aria-hidden="true">' . $hero_logo . '</span><div><p class="hsb-legal__eyebrow">' . esc_html($eyebrow) . '</p><h1>' . esc_html($title) . '</h1><p class="hsb-legal__intro">' . esc_html($intro) . '</p><div class="hsb-legal__review-slot" id="hsb-legal-review-slot">' . ($legal['review_date'] !== '' ? '<span>آخرین بازنگری: ' . esc_html($legal['review_date']) . '</span>' : '') . '</div></div></header>';
    $html .= '<section class="hsb-legal__overview" aria-label="راهنمای مطالعه"><div class="hsb-legal__overview-head"><span class="hsb-legal__pill">' . esc_html($legal['overview_pill']) . '</span><h2>' . esc_html($legal['overview_title']) . '</h2><p>' . esc_html($legal['overview_text']) . '</p></div><div class="hsb-legal__highlights">';
    foreach ($legal['cards'] as $i => $card) {
        $html .= '<div class="hsb-legal__highlight"><span>'
            . esc_html(sprintf('%02d', $i + 1))
            . '</span><strong>'
            . esc_html($card[0])
            . '</strong><small>'
            . esc_html($card[1])
            . '</small></div>';
    }
    $html .= '</div></section>';
    $html .= '<div class="hsb-legal__layout"><aside class="hsb-legal__sidebar"><nav aria-label="فهرست مطالب" class="hsb-legal__toc"><div class="hsb-legal__toc-head"><strong>' . esc_html($legal['toc_title']) . '</strong><span aria-hidden="true">☷</span></div><ol id="hsb-legal-toc"><li><span>در حال آماده‌سازی فهرست...</span></li></ol></nav><div class="hsb-legal__help"><strong>' . esc_html($legal['help_title']) . '</strong><p>' . esc_html($legal['help_text']) . '</p><a href="' . esc_url($legal['help_url']) . '">' . esc_html($legal['help_button']) . ' <span aria-hidden="true">←</span></a></div></aside>';
    $html .= '<main class="hsb-legal__article"><div class="hsb-legal__reading"><span class="hsb-legal__reading-dot"></span> ' . esc_html($legal['reading_title']) . '</div><div class="hsb-legal__body" id="hsb-legal-body">' . $content . '</div><footer class="hsb-legal__footer">' . esc_html($legal['article_footer']) . '</footer></main></div>';
    $html .= '<section class="hsb-legal__bottom-help" aria-label="نیاز به راهنمایی"><div><span class="hsb-legal__pill">' . esc_html($legal['bottom_pill']) . '</span><h2>' . esc_html($legal['bottom_title']) . '</h2><p>' . esc_html($legal['bottom_text']) . '</p></div><a href="' . esc_url($legal['bottom_url']) . '">' . esc_html($legal['bottom_button']) . ' <span aria-hidden="true">←</span></a></section></div>';
    return $html;
}, 30);
