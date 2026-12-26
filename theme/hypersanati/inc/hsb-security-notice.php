<?php
if (!defined('ABSPATH')) { exit; }

function hsb_security_notice_defaults() {
    return array(
        'enabled' => 0,
        'message' => 'هشدار امنیتی: پرداخت سفارش‌ها در صنعت گستران الفت صرفاً از طریق درگاه پرداخت رسمی همین وب‌سایت انجام می‌شود. محصولات در ترب صرفاً برای معرفی و نمایش قرار گرفته‌اند. به هیچ‌گونه درخواست پرداخت خارج از وب‌سایت، کارت‌به‌کارت یا لینک پرداخت ارسالی از سوی افراد دیگر اعتماد نکنید.',
        'effect' => 'loop', 'direction' => 'ltr', 'separator' => 'star', 'speed' => 'normal', 'background' => '#991b1b',
        'color' => '#ffffff', 'size' => 14, 'weight' => 'bold',
        'icon' => 1, 'mobile' => 1, 'desktop' => 1,
        'pad_top' => 10, 'pad_right' => 24, 'pad_bottom' => 10, 'pad_left' => 24,
    );
}
function hsb_security_notice_sanitize($input) {
    $d = hsb_security_notice_defaults();
    $input = is_array($input) ? $input : array();
    $out = $d;
    foreach (array('enabled','icon','mobile','desktop') as $key) {
        $out[$key] = empty($input[$key]) ? 0 : 1;
    }
    $out['message'] = isset($input['message']) && is_string($input['message'])
        ? sanitize_textarea_field($input['message']) : $d['message'];
    foreach (array('background','color') as $key) {
        $out[$key] = isset($input[$key]) && is_string($input[$key]) ? (sanitize_hex_color($input[$key]) ?: $d[$key]) : $d[$key];
    }
    foreach (array('effect'=>array('static','blink','scroll','bounce','loop','fade','pulse','float','glow'),'direction'=>array('ltr','rtl','ttb','btt','diag-dr','diag-dl','diag-ur','diag-ul'),'separator'=>array('star','diamond','dot','line'),'speed'=>array('very-slow','slow','normal','fast','very-fast'),'weight'=>array('normal','bold')) as $key=>$allowed) {
        $out[$key] = isset($input[$key]) && in_array($input[$key],$allowed,true) ? $input[$key] : $d[$key];
    }
    $out['size'] = max(12,min(24,isset($input['size']) ? (int)$input['size'] : $d['size']));
    foreach (array('pad_top','pad_right','pad_bottom','pad_left') as $key) {
        $out[$key] = isset($input[$key]) && is_numeric($input[$key]) ? max(0,min(80,(int)$input[$key])) : $d[$key];
    }
    if ($out['effect']==='loop' && !in_array($out['direction'],array('ltr','rtl'),true)) {
        $out['direction']='ltr';
    }
    return $out;
}
function hsb_security_notice_settings() {
    $raw = get_option('hsb_security_notice_v1',array());
    return hsb_security_notice_sanitize(wp_parse_args(is_array($raw)?$raw:array(), hsb_security_notice_defaults()));
}
function hsb_security_notice_assets() {
    $base = get_template_directory();
    $uri = get_template_directory_uri();
    wp_enqueue_style('hsb-security-notice', $uri.'/assets/css/hsb-security-notice.css', array(), filemtime($base.'/assets/css/hsb-security-notice.css'));
    wp_enqueue_script('hsb-security-notice', $uri.'/assets/js/hsb-security-notice.js', array(), filemtime($base.'/assets/js/hsb-security-notice.js'), true);
}
add_action('wp_enqueue_scripts',function(){
    $s=hsb_security_notice_settings();
    if ($s['enabled'] && trim($s['message']) !== '' && ($s['mobile'] || $s['desktop'])) {
        hsb_security_notice_assets();
    }
}, 130);
add_action('admin_menu',function(){
    $hook=add_theme_page('نوار هشدار سایت','نوار هشدار سایت','manage_options','hsb-security-notice','hsb_security_notice_admin');
    if ($hook) {
        add_action('admin_enqueue_scripts',function($current) use ($hook) {
            if ($current === $hook) { hsb_security_notice_assets(); }
        });
    }
});
add_action('admin_init',function(){
    register_setting('hsb_security_notice_group','hsb_security_notice_v1',array('type'=>'array','sanitize_callback'=>'hsb_security_notice_sanitize','default'=>hsb_security_notice_defaults()));
});

function hsb_security_notice_markup($s, $preview=false) {
    $classes = 'hsb-security-notice hsb-notice-effect-'.$s['effect'].' hsb-notice-speed-'.$s['speed'];
    $classes .= $preview ? ' hsb-notice-preview' : ' hsb-notice-front';
    if (!$preview && !$s['mobile']) { $classes .= ' hsb-notice-no-mobile'; }
    if (!$preview && !$s['desktop']) { $classes .= ' hsb-notice-no-desktop'; }
    $css = '--hsbn-bg:'.$s['background'].';--hsbn-color:'.$s['color'].';--hsbn-size:'.$s['size'].'px;--hsbn-weight:'.($s['weight']==='bold'?'700':'400').';';
    foreach (array('top','right','bottom','left') as $side) {
        $css .= '--hsbn-pad-'.$side.':'.$s['pad_'.$side].'px;';
    }
    ?>
    <aside class="<?php echo esc_attr($classes); ?>" style="<?php echo esc_attr($css); ?>" dir="rtl" data-hsbn-direction="<?php echo esc_attr($s['direction']); ?>" data-hsbn-separator="<?php echo esc_attr($s['separator']); ?>" aria-label="هشدار امنیتی سایت"<?php if ($s['effect'] !== 'static') echo ' tabindex="0"'; ?>>
        <span class="hsbn-icon" aria-hidden="true"<?php if (!$s['icon']) echo ' hidden'; ?>><svg viewBox="0 0 24 24" width="26" height="26" aria-hidden="true" focusable="false"><path fill="currentColor" d="M10.45 3.65a1.8 1.8 0 0 1 3.1 0l8.75 15.1A1.8 1.8 0 0 1 20.75 21H3.25a1.8 1.8 0 0 1-1.55-2.25z"/><path d="M12 8.5v5" stroke="#542000" stroke-width="2.2" stroke-linecap="round"/><circle cx="12" cy="16.8" r="1.15" fill="#542000"/></svg></span>
        <div class="hsbn-viewport"><span class="hsbn-message"><?php echo esc_html($s['message']); ?></span></div>
    </aside>
    <?php
}
function hsb_security_notice_render() {
    $s=hsb_security_notice_settings();
    if (!$s['enabled'] || trim($s['message'])==='' || (!$s['mobile'] && !$s['desktop'])) { return; }
    hsb_security_notice_markup($s);
}
function hsb_security_notice_admin() {
    if (!current_user_can('manage_options')) { return; }
    $s=hsb_security_notice_settings();
    $name='hsb_security_notice_v1';
    $checks=array('enabled'=>'فعال‌سازی نوار در سایت','icon'=>'نمایش آیکون هشدار','mobile'=>'نمایش در موبایل','desktop'=>'نمایش در دسکتاپ');
    $selects=array(
        'effect'=>array('نوع افکت',array('static'=>'ثابت','blink'=>'چشمک‌زن ملایم','scroll'=>'حرکت نواری یک‌طرفه','bounce'=>'حرکت رفت‌وبرگشتی','loop'=>'چرخش پیوسته بدون پرش','fade'=>'محوشونده','pulse'=>'ضربانی','float'=>'شناور ملایم','glow'=>'درخشش ملایم')),
        'direction'=>array('جهت حرکت نواری / رفت‌وبرگشتی / چرخشی',array('ltr'=>'چپ به راست','rtl'=>'راست به چپ','ttb'=>'بالا به پایین','btt'=>'پایین به بالا','diag-dr'=>'مورب: پایین و راست','diag-dl'=>'مورب: پایین و چپ','diag-ur'=>'مورب: بالا و راست','diag-ul'=>'مورب: بالا و چپ')),
        'separator'=>array('جداکننده متن چرخشی',array('star'=>'✦ ستاره','diamond'=>'◆ لوزی','dot'=>'● دایره','line'=>'| خط عمودی')),
        'speed'=>array('سرعت افکت',array('very-slow'=>'خیلی آهسته','slow'=>'آهسته','normal'=>'متوسط','fast'=>'سریع','very-fast'=>'خیلی سریع')),
        'weight'=>array('ضخامت متن',array('normal'=>'معمولی','bold'=>'پررنگ')),
    );
    ?>
    <div class="wrap hsb-security-notice-admin" dir="rtl">
      <h1>نوار هشدار سایت</h1>
      <p>این نوار در زیر هدر مشترک قالب نمایش داده می‌شود. تغییرات پس از ذخیره اعمال می‌شوند.</p>
      <?php settings_errors('hsb_security_notice_v1'); ?>
      <form method="post" action="options.php" id="hsbn-admin-form">
        <?php settings_fields('hsb_security_notice_group'); ?>
        <table class="form-table" role="presentation">
          <?php foreach ($checks as $key=>$label): ?>
          <tr><th scope="row"><?php echo esc_html($label); ?></th><td><label>
            <input type="checkbox" name="<?php echo esc_attr($name.'['.$key.']'); ?>" data-hsbn="<?php echo esc_attr($key); ?>" value="1" <?php checked($s[$key],1); ?>> فعال
          </label></td></tr>
          <?php endforeach; ?>
          <tr><th scope="row"><label for="hsbn-message">متن هشدار</label></th><td>
            <textarea id="hsbn-message" name="<?php echo esc_attr($name.'[message]'); ?>" data-hsbn="message" rows="5" class="large-text"><?php echo esc_textarea($s['message']); ?></textarea>
          </td></tr>
          <?php foreach ($selects as $key=>$field): ?>
          <tr><th scope="row"><label for="hsbn-<?php echo esc_attr($key); ?>"><?php echo esc_html($field[0]); ?></label></th><td>
            <select id="hsbn-<?php echo esc_attr($key); ?>" name="<?php echo esc_attr($name.'['.$key.']'); ?>" data-hsbn="<?php echo esc_attr($key); ?>">
              <?php foreach ($field[1] as $v=>$label): ?><option value="<?php echo esc_attr($v); ?>" <?php selected($s[$key],$v); ?>><?php echo esc_html($label); ?></option><?php endforeach; ?>
            </select>
          </td></tr>
          <?php endforeach; ?>
          <?php foreach (array('background'=>'رنگ پس‌زمینه','color'=>'رنگ متن') as $key=>$label): ?>
          <tr><th scope="row"><label for="hsbn-<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></label></th><td>
            <input type="color" id="hsbn-<?php echo esc_attr($key); ?>" name="<?php echo esc_attr($name.'['.$key.']'); ?>" data-hsbn="<?php echo esc_attr($key); ?>" value="<?php echo esc_attr($s[$key]); ?>">
          </td></tr>
          <?php endforeach; ?>
          <?php foreach (array('top'=>'بالا','right'=>'راست','bottom'=>'پایین','left'=>'چپ') as $side=>$label): $key='pad_'.$side; ?>
          <tr><th scope="row"><label for="hsbn-<?php echo esc_attr($key); ?>">فاصله داخلی <?php echo esc_html($label); ?> (px)</label></th><td>
            <input type="number" class="small-text" id="hsbn-<?php echo esc_attr($key); ?>" name="<?php echo esc_attr($name.'['.$key.']'); ?>" data-hsbn="<?php echo esc_attr($key); ?>" min="0" max="80" step="1" value="<?php echo esc_attr($s[$key]); ?>">
          </td></tr>
          <?php endforeach; ?>
          <tr><th scope="row"><label for="hsbn-size">اندازه متن (پیکسل)</label></th><td>
            <input type="number" id="hsbn-size" name="<?php echo esc_attr($name.'[size]'); ?>" data-hsbn="size" min="12" max="24" value="<?php echo esc_attr($s['size']); ?>">
          </td></tr>
        </table>
        <h2>پیش‌نمایش زنده</h2>
        <?php hsb_security_notice_markup($s,true); ?>
        <p class="description">چرخش پیوسته در دو جهت افقی قابل انتخاب است؛ جهت‌های عمودی و مورب برای حرکت نواری و رفت‌وبرگشتی هستند. روی نوار مکث کنید تا حرکت متوقف شود؛ در موبایل برای توقف یا ادامه روی نوار بزنید. پیش‌نمایش حتی در حالت غیرفعال نمایش داده می‌شود.</p>
        <?php submit_button('ذخیره تنظیمات هشدار'); ?>
      </form>
    </div>
    <?php
}
