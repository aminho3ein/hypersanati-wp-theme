<?php
/**
 * HSB Legal Pages Administration
 * Native WordPress pages remain the source of legal content.
 */

defined('ABSPATH') || exit;

function hsb_legal_admin_page_id($kind) {
    $id = $kind === 'terms'
        ? absint(get_option('woocommerce_terms_page_id'))
        : absint(get_option('wp_page_for_privacy_policy'));

    $page = get_post($id);

    return $page && $page->post_type === 'page' ? $id : 0;
}

function hsb_legal_admin_title($kind) {
    return $kind === 'terms'
        ? 'مدیریت شرایط و مقررات خرید'
        : 'مدیریت سیاست حریم خصوصی';
}

add_action('admin_menu', function () {
    foreach (array('terms', 'privacy') as $kind) {
        add_theme_page(
            hsb_legal_admin_title($kind),
            hsb_legal_admin_title($kind),
            'manage_options',
            'hsb-legal-' . $kind,
            function () use ($kind) {
                hsb_legal_admin_render($kind);
            }
        );
    }
});

add_action('admin_enqueue_scripts', function ($hook) {
    if (!in_array($hook, array(
        'appearance_page_hsb-legal-terms',
        'appearance_page_hsb-legal-privacy'
    ), true)) {
        return;
    }

    wp_enqueue_editor();
    wp_enqueue_script('jquery-ui-sortable');

    $file = '/assets/js/hsb-legal-admin.js';

    wp_enqueue_script(
        'hsb-legal-admin',
        get_template_directory_uri() . $file,
        array('jquery', 'jquery-ui-sortable', 'editor'),
        (string) filemtime(get_template_directory() . $file),
        true
    );
});

function hsb_legal_admin_split($content) {
    $parts = preg_split(
        '~(<h3\b[^>]*>.*?</h3\s*>)~is',
        $content,
        -1,
        PREG_SPLIT_DELIM_CAPTURE
    );

    $intro = array_shift($parts);
    $sections = array();

    for ($i = 0; $i < count($parts); $i += 2) {
        $sections[] = array(
            'heading' => $parts[$i],
            'body' => $parts[$i + 1] ?? ''
        );
    }

    return array($intro, $sections);
}

function hsb_legal_admin_row($section, $index) {
    ?>
    <div class="hsb-legal-admin-row postbox"
         style="padding:14px;margin-bottom:12px;">

        <div style="display:flex;gap:8px;align-items:center;">
            <span class="dashicons dashicons-menu hsb-drag"
                  style="cursor:move;"></span>

            <strong class="hsb-section-number"></strong>

            <input type="text"
                   class="large-text hsb-section-title"
                   value="<?php echo esc_attr(
                       wp_strip_all_tags($section['heading'])
                   ); ?>"
                   placeholder="عنوان بخش">

            <button type="button" class="button hsb-up">↑</button>
            <button type="button" class="button hsb-down">↓</button>

            <button type="button" class="button hsb-toggle">
                باز / بسته
            </button>

            <button type="button" class="button hsb-remove"
                    style="color:#b32d2e;">
                حذف
            </button>
        </div>

        <input type="hidden" class="hsb-original-heading"
               value="<?php echo esc_attr($section['heading']); ?>">

        <div class="hsb-section-content" style="margin-top:12px;">
            <p>
                <button type="button" class="button hsb-visual">
                    فعال‌سازی ویرایشگر دیداری
                </button>
            </p>

            <textarea
                id="hsb-legal-editor-<?php echo esc_attr($index); ?>"
                class="large-text hsb-section-body"
                rows="8"
                dir="rtl"
            ><?php echo esc_textarea($section['body']); ?></textarea>
        </div>
    </div>
    <?php
}

function hsb_legal_admin_render($kind) {
    if (!current_user_can('manage_options')) {
        return;
    }

    $id = hsb_legal_admin_page_id($kind);
    $page = $id ? get_post($id) : null;

    echo '<div class="wrap" dir="rtl">';
    echo '<h1>' . esc_html(hsb_legal_admin_title($kind)) . '</h1>';

    if (!$page || !current_user_can('edit_post', $id)) {
        echo '<div class="notice notice-error"><p>';
        echo 'برگه معتبر و قابل ویرایش در تنظیمات سایت انتخاب نشده است.';
        echo '</p></div></div>';
        return;
    }

    list($intro, $sections) = hsb_legal_admin_split(
        $page->post_content
    );

    if (isset($_GET['hsb_saved'])) {
        echo '<div class="notice notice-success is-dismissible">';
        echo '<p>تغییرات با موفقیت ذخیره شد.</p></div>';
    }

    ?>
    <p>
        محتوای این پنل مستقیماً از برگه اصلی وردپرس خوانده می‌شود.
        تغییرات پس از ذخیره در سایت اعمال خواهند شد.
    </p>

    <p>
        <a class="button"
           href="<?php echo esc_url(get_permalink($id)); ?>"
           target="_blank" rel="noopener">
            مشاهده صفحه سایت
        </a>

        <a class="button"
           href="<?php echo esc_url(get_edit_post_link($id)); ?>">
            ویرایشگر اصلی وردپرس
        </a>
    </p>

    <form method="post"
          id="hsb-legal-admin-form"
          action="<?php echo esc_url(admin_url('admin-post.php')); ?>">

        <?php wp_nonce_field('hsb_legal_save_' . $kind); ?>

        <input type="hidden" name="action" value="hsb_legal_save">
        <input type="hidden" name="kind"
               value="<?php echo esc_attr($kind); ?>">
        <input type="hidden" name="page_id"
               value="<?php echo esc_attr($id); ?>">
        <input type="hidden" name="content_hash"
               value="<?php echo esc_attr(
                   hash('sha256', $page->post_content)
               ); ?>">
        <input type="hidden" name="legal_payload"
               id="hsb-legal-payload">

        <?php hsb_legal_settings_render($id, $kind); ?>

        <h2>مقدمه و عنوان داخلی</h2>

        <?php wp_editor($intro, 'hsb_legal_intro', array(
            'textarea_rows' => 6,
            'media_buttons' => false,
            'default_editor' => 'tinymce',
            'textarea_name' => 'legal_intro'
        )); ?>

        <h2>مدیریت بخش‌های اصلی</h2>

        <p class="description">
            برای تغییر ترتیب، بخش‌ها را بکشید یا از دکمه‌های بالا و پایین
            استفاده کنید. حذف بخش فقط پس از ذخیره اعمال می‌شود.
        </p>

        <div id="hsb-legal-sections">
            <?php foreach ($sections as $i => $section) {
                hsb_legal_admin_row($section, $i);
            } ?>
        </div>

        <template id="hsb-legal-row-template">
            <?php hsb_legal_admin_row(array(
                'heading' => '',
                'body' => ''
            ), '__INDEX__'); ?>
        </template>

        <button type="button" class="button"
                id="hsb-legal-add">
            + افزودن بخش جدید
        </button>

        <?php submit_button('ذخیره تغییرات'); ?>

    </form>
    </div>
    <?php
}

add_action('admin_post_hsb_legal_save', function () {
    $kind = sanitize_key($_POST['kind'] ?? '');

    if (!in_array($kind, array('terms', 'privacy'), true)) {
        wp_die('نوع صفحه نامعتبر است.');
    }

    check_admin_referer('hsb_legal_save_' . $kind);

    $id = hsb_legal_admin_page_id($kind);

    if (!$id ||
        !current_user_can('manage_options') ||
        !current_user_can('edit_post', $id) ||
        $id !== absint($_POST['page_id'] ?? 0)) {
        wp_die('دسترسی یا برگه نامعتبر است.');
    }

    $page = get_post($id);
    $hash = sanitize_text_field($_POST['content_hash'] ?? '');

    if (!hash_equals(hash('sha256', $page->post_content), $hash)) {
        wp_die('محتوا هم‌زمان تغییر کرده است. صفحه را دوباره باز کنید.');
    }

    $data = json_decode(
        wp_unslash($_POST['legal_payload'] ?? ''),
        true
    );

    if (!is_array($data) ||
        !isset($data['intro'], $data['sections']) ||
        !is_string($data['intro']) ||
        !is_array($data['sections'])) {
        wp_die('اطلاعات ارسالی نامعتبر است.');
    }

    $content = wp_kses_post($data['intro']);

    foreach ($data['sections'] as $section) {
        if (!is_array($section) ||
            !isset($section['title'], $section['body'], $section['heading']) ||
            !is_string($section['title']) ||
            !is_string($section['body']) ||
            !is_string($section['heading'])) {
            wp_die('ساختار یکی از بخش‌ها نامعتبر است.');
        }

        $title = sanitize_text_field($section['title']);

        if ($title === '') {
            wp_die('عنوان بخش نباید خالی باشد.');
        }

        $original = $section['heading'];

        if (preg_match('~^<h3\b[^>]*>.*?</h3\s*>$~is', $original)
            && wp_strip_all_tags($original) === $title) {
            $heading = wp_kses_post($original);
        } else {
            $heading = '<h3>' . esc_html($title) . '</h3>';
        }

        $content .= $heading;
        $content .= wp_kses_post($section['body']);
    }

    if (trim(wp_strip_all_tags($content)) === '') {
        wp_die('ذخیره صفحه حقوقی خالی مجاز نیست.');
    }

    if ($content !== $page->post_content) {
        $result = wp_update_post(wp_slash(array(
            'ID' => $id,
            'post_content' => $content
        )), true);

        if (is_wp_error($result)) {
            wp_die(esc_html($result->get_error_message()));
        }
    }

    hsb_legal_settings_save($id, $kind);

    wp_safe_redirect(add_query_arg(array(
        'page' => 'hsb-legal-' . $kind,
        'hsb_saved' => 1
    ), admin_url('themes.php')));

    exit;
});
