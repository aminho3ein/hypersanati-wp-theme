<?php
defined('ABSPATH') || exit;

function hsb_legal_settings_defaults($kind) {
    $privacy = $kind === 'privacy';

    return array(
        'title' => $privacy
            ? 'سیاست حفظ حریم خصوصی'
            : 'شرایط و مقررات خرید',

        'eyebrow' => $privacy
            ? 'شفافیت در نگهداری اطلاعات'
            : 'راهنمای حقوق و تعهدات خریدار و فروشگاه',

        'intro' => $privacy
            ? 'در این صفحه می‌توانید درباره اطلاعات دریافتی، اهداف پردازش و شیوه پیگیری درخواست‌های مرتبط با حریم خصوصی بخوانید.'
            : 'پیش از ثبت سفارش یا درخواست پیش‌فاکتور، روش خرید، پرداخت، ارسال و شرایط بررسی بازگشت کالا را مطالعه کنید.',

        'review_date' => '',
        'overview_pill' => 'راهنمای کاربردی فروشگاه',
        'overview_title' => 'پیش از ثبت سفارش این صفحه را مطالعه کنید',
        'overview_text' => 'اطلاعات این صفحه را برای آگاهی از روند خرید، مسئولیت‌ها و شیوه پیگیری در اختیار دارید.',

        'toc_title' => 'فهرست مطالب',
        'reading_title' => 'راهنمای رسمی فروشگاه',

        'help_title' => 'پرسشی دارید؟',
        'help_text' => 'برای بررسی مورد خاص، از صفحه تماس با ما با پشتیبانی فروش در ارتباط باشید.',
        'help_button' => 'ارتباط با پشتیبانی',
        'help_url' => '/contact-us/',

        'article_footer' => 'در صورت ابهام درباره شرایط یک کالا یا سفارش، پیش از ثبت نهایی با واحد فروش هماهنگ کنید.',

        'bottom_pill' => 'پشتیبانی فروشگاه',
        'bottom_title' => 'درباره شرایط خرید یا اطلاعات حساب سؤالی دارید؟',
        'bottom_text' => 'برای بررسی شرایط مربوط به یک محصول یا سفارش، با واحد فروش در تماس باشید.',
        'bottom_button' => 'تماس با ما',
        'bottom_url' => '/contact-us/',

        'cards' => $privacy
            ? array(
                array('اطلاعات حساب کاربری','داده‌های مورد نیاز برای ثبت و پیگیری سفارش'),
                array('پرداخت و امنیت','نحوه پردازش اطلاعات و تراکنش‌ها'),
                array('پیگیری درخواست‌ها','مسیرهای ارتباط و درخواست بررسی اطلاعات'),
                array('بازنگری سیاست','پیگیری آخرین تغییرات این صفحه')
            )
            : array(
                array('خرید مستقیم','ثبت و پرداخت سفارش محصولات قیمت‌دار'),
                array('درخواست پیش‌فاکتور','استعلام دقیق قیمت و موجودی محصولات'),
                array('ارسال و تحویل','بررسی شرایط ارسال و دریافت محصول'),
                array('مغایرت و مرجوعی','آگاهی از مقررات کالا و بسته‌بندی محافظ')
            )
    );
}

function hsb_legal_get_settings($id, $kind) {
    $saved = get_post_meta($id, '_hsb_legal_settings', true);

    return wp_parse_args(
        is_array($saved) ? $saved : array(),
        hsb_legal_settings_defaults($kind)
    );
}

function hsb_legal_settings_groups() {
    return array(
        'تنظیمات هیرو' => array(
            'title' => 'عنوان اصلی',
            'eyebrow' => 'عنوان کوچک',
            'intro' => 'متن معرفی',
            'review_date' => 'تاریخ آخرین بازنگری'
        ),
        'راهنمای مطالعه' => array(
            'overview_pill' => 'برچسب راهنما',
            'overview_title' => 'عنوان راهنما',
            'overview_text' => 'توضیحات راهنما',
            'toc_title' => 'عنوان فهرست مطالب',
            'reading_title' => 'عنوان بالای متن اصلی'
        ),
        'پشتیبانی و انتهای صفحه' => array(
            'help_title' => 'عنوان پشتیبانی کنار فهرست',
            'help_text' => 'توضیحات پشتیبانی',
            'help_button' => 'متن دکمه پشتیبانی',
            'help_url' => 'لینک پشتیبانی',
            'article_footer' => 'متن انتهای مقاله',
            'bottom_pill' => 'برچسب بخش پایانی',
            'bottom_title' => 'عنوان بخش پایانی',
            'bottom_text' => 'توضیحات بخش پایانی',
            'bottom_button' => 'متن دکمه پایانی',
            'bottom_url' => 'لینک دکمه پایانی'
        )
    );
}

function hsb_legal_settings_render($id, $kind) {
    $values = hsb_legal_get_settings($id, $kind);

    echo '<input type="hidden" name="hsb_settings_present" value="1">';

    foreach (hsb_legal_settings_groups() as $group => $fields) {
        echo '<details class="postbox" style="padding:15px;margin:15px 0">';
        echo '<summary style="cursor:pointer;font-weight:600;font-size:15px">';
        echo esc_html($group);
        echo '</summary><table class="form-table">';

        foreach ($fields as $key => $label) {
            echo '<tr><th><label for="hsb-setting-' . esc_attr($key) . '">';
            echo esc_html($label) . '</label></th><td>';

            $name = 'hsb_settings[' . $key . ']';

            if (in_array($key, array(
                'intro','overview_text','help_text',
                'article_footer','bottom_text'
            ), true)) {
                printf(
                    '<textarea id="hsb-setting-%s" name="%s" class="large-text" rows="3">%s</textarea>',
                    esc_attr($key),
                    esc_attr($name),
                    esc_textarea($values[$key])
                );
            } else {
                printf(
                    '<input id="hsb-setting-%s" name="%s" type="text" class="large-text" value="%s">',
                    esc_attr($key),
                    esc_attr($name),
                    esc_attr($values[$key])
                );
            }

            echo '</td></tr>';
        }

        echo '</table></details>';
    }

    ?>
    <details class="postbox" style="padding:15px;margin:15px 0">
        <summary style="cursor:pointer;font-weight:600;font-size:15px">
            مدیریت کارت‌های راهنما
        </summary>

        <p class="description">
            ترتیب کارت‌ها با کشیدن یا دکمه‌های بالا و پایین تغییر می‌کند.
        </p>

        <div id="hsb-legal-cards">
            <?php foreach ($values['cards'] as $card) {
                hsb_legal_settings_card($card);
            } ?>
        </div>

        <template id="hsb-legal-card-template">
            <?php hsb_legal_settings_card(array('', '')); ?>
        </template>

        <button type="button" class="button" id="hsb-add-card">
            + افزودن کارت جدید
        </button>
    </details>

    <script>
    jQuery(function($) {
        const cards = $('#hsb-legal-cards');

        cards.sortable({
            handle: '.hsb-card-drag',
            items: '> .hsb-guide-card'
        });

        $('#hsb-add-card').on('click', function() {
            cards.append($('#hsb-legal-card-template').html());
        });

        cards.on('click', '.hsb-card-remove', function() {
            if (confirm('این کارت حذف شود؟')) {
                $(this).closest('.hsb-guide-card').remove();
            }
        });

        cards.on('click', '.hsb-card-up, .hsb-card-down', function() {
            const row = $(this).closest('.hsb-guide-card');

            if ($(this).hasClass('hsb-card-up')) {
                row.insertBefore(row.prev('.hsb-guide-card'));
            } else {
                row.insertAfter(row.next('.hsb-guide-card'));
            }
        });
    });
    </script>
    <?php
}

function hsb_legal_settings_card($card) {
    ?>
    <div class="hsb-guide-card"
         style="border:1px solid #dcdcde;padding:12px;margin:10px 0">

        <span class="dashicons dashicons-menu hsb-card-drag"
              style="cursor:move"></span>

        <button type="button" class="button hsb-card-up">↑</button>
        <button type="button" class="button hsb-card-down">↓</button>
        <button type="button" class="button hsb-card-remove">حذف</button>

        <p>
            <input type="text"
                   name="hsb_card_titles[]"
                   class="large-text"
                   placeholder="عنوان کارت"
                   value="<?php echo esc_attr($card[0] ?? ''); ?>">
        </p>

        <p>
            <textarea name="hsb_card_texts[]"
                      class="large-text"
                      rows="2"
                      placeholder="توضیحات کارت"><?php
                echo esc_textarea($card[1] ?? '');
            ?></textarea>
        </p>
    </div>
    <?php
}

function hsb_legal_settings_save($id, $kind) {
    if (empty($_POST['hsb_settings_present'])) {
        return;
    }

    $raw = wp_unslash($_POST['hsb_settings'] ?? array());
    $output = hsb_legal_settings_defaults($kind);

    foreach (hsb_legal_settings_groups() as $fields) {
        foreach ($fields as $key => $label) {
            if (!isset($raw[$key]) || !is_string($raw[$key])) {
                continue;
            }

            $output[$key] = substr($key, -4) === '_url'
                ? esc_url_raw($raw[$key], array('http','https'))
                : sanitize_textarea_field($raw[$key]);
        }
    }

    $titles = wp_unslash($_POST['hsb_card_titles'] ?? array());
    $texts = wp_unslash($_POST['hsb_card_texts'] ?? array());

    $output['cards'] = array();

    foreach ($titles as $i => $title) {
        $title = sanitize_text_field($title);
        $text = sanitize_textarea_field($texts[$i] ?? '');

        if ($title !== '') {
            $output['cards'][] = array($title, $text);
        }
    }

    update_post_meta(
        $id,
        '_hsb_legal_settings',
        wp_slash($output)
    );
}
