<?php
/**
 * Plugin Name:       TernPass
 * Description:       Reklam tıklamalarındaki botları ve sahte trafiği ayıklar; filtrelenen ziyaretçiyi güvenli sayfanıza yönlendirir.
 * Version:           1.0.3
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            TernPass
 * Author URI:        https://ternpass.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       ternpass
 */

if (!defined('ABSPATH')) {
    exit;
}

define('TERNPASS_VERSION', '1.0.3');
if (!defined('TERNPASS_ENDPOINT')) {
    define('TERNPASS_ENDPOINT', 'https://ternpass.com');
}

const TERNPASS_OPTION_KEY = 'ternpass_key';
const TERNPASS_OPTION_SECRET = 'ternpass_secret';
const TERNPASS_TIMEOUT = 2;

/* -------------------------------------------------------------------------
 * Ayarlar
 * ---------------------------------------------------------------------- */

function ternpass_key() {
    $key = (string) get_option(TERNPASS_OPTION_KEY, '');
    return preg_match('/^tp_live_[0-9a-f]{32}$/', $key) ? $key : '';
}

function ternpass_secret() {
    $secret = (string) get_option(TERNPASS_OPTION_SECRET, '');
    return preg_match('/^tp_srv_[0-9a-f]{40}$/', $secret) ? $secret : '';
}

// Gizli anahtar girilmişse ziyaretçi sayfa açılmadan sunucuda denetlenir;
// girilmemişse sayfaya TernPass JS kodu eklenir (sayfa önbelleğiyle de çalışır).
function ternpass_server_mode() {
    return ternpass_key() !== '' && ternpass_secret() !== '';
}

function ternpass_sanitize_key($value) {
    $value = trim((string) $value);
    if ($value === '' || preg_match('/^tp_live_[0-9a-f]{32}$/', $value)) {
        return $value;
    }
    add_settings_error(TERNPASS_OPTION_KEY, 'ternpass_key', 'Bağlantı anahtarı "tp_live_" ile başlamalı. TernPass panelinde Entegrasyon sayfasından kopyalayın.');
    return (string) get_option(TERNPASS_OPTION_KEY, '');
}

function ternpass_sanitize_secret($value) {
    $value = trim((string) $value);
    if ($value === '' || preg_match('/^tp_srv_[0-9a-f]{40}$/', $value)) {
        return $value;
    }
    add_settings_error(TERNPASS_OPTION_SECRET, 'ternpass_secret', 'Sunucu gizli anahtarı "tp_srv_" ile başlamalı. TernPass panelinde Entegrasyon › PHP sekmesinden kopyalayın.');
    return (string) get_option(TERNPASS_OPTION_SECRET, '');
}

add_action('admin_init', function () {
    register_setting('ternpass', TERNPASS_OPTION_KEY, array(
        'type'              => 'string',
        'sanitize_callback' => 'ternpass_sanitize_key',
        'default'           => '',
    ));
    register_setting('ternpass', TERNPASS_OPTION_SECRET, array(
        'type'              => 'string',
        'sanitize_callback' => 'ternpass_sanitize_secret',
        'default'           => '',
    ));
});

add_action('admin_menu', function () {
    add_options_page('TernPass', 'TernPass', 'manage_options', 'ternpass', 'ternpass_settings_page');
});

add_filter('plugin_action_links_' . plugin_basename(__FILE__), function ($links) {
    array_unshift($links, '<a href="' . esc_url(admin_url('options-general.php?page=ternpass')) . '">Ayarlar</a>');
    return $links;
});

// Anahtar girilmeden koruma çalışmaz; yöneticiye eklentiler ve panel ekranında hatırlatılır.
add_action('admin_notices', function () {
    if (!current_user_can('manage_options') || ternpass_key() !== '') {
        return;
    }
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if ($screen && !in_array($screen->id, array('plugins', 'dashboard'), true)) {
        return;
    }
    echo '<div class="notice notice-warning"><p><strong>TernPass</strong> henüz bağlı değil. <a href="'
        . esc_url(admin_url('options-general.php?page=ternpass'))
        . '">Ayarlar › TernPass</a> ekranına bağlantı anahtarınızı yapıştırın.</p></div>';
});

function ternpass_settings_page() {
    if (!current_user_can('manage_options')) {
        return;
    }
    $key = ternpass_key();
    $server = ternpass_server_mode();
    ?>
    <div class="wrap">
        <h1>TernPass</h1>
        <p>Reklamlarınıza gelen bot ve sahte tıklamaları ayıklar. Anahtarlarınız
            <a href="https://ternpass.com/panel/entegrasyon" target="_blank" rel="noopener">TernPass paneli › Entegrasyon</a>
            sayfasında.</p>

        <?php if ($key === '') : ?>
            <div class="notice notice-warning inline"><p>Koruma kapalı: bağlantı anahtarı girilmedi.</p></div>
        <?php elseif ($server) : ?>
            <div class="notice notice-success inline"><p>Koruma açık. Ziyaretçiler sayfa açılmadan sunucunuzda denetleniyor.</p></div>
        <?php else : ?>
            <div class="notice notice-success inline"><p>Koruma açık. Ziyaretçiler TernPass JS koduyla denetleniyor.</p></div>
        <?php endif; ?>

        <form method="post" action="options.php">
            <?php settings_fields('ternpass'); ?>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><label for="ternpass_key">Bağlantı anahtarı</label></th>
                    <td>
                        <input name="<?php echo esc_attr(TERNPASS_OPTION_KEY); ?>" id="ternpass_key" type="text" class="regular-text code"
                            value="<?php echo esc_attr((string) get_option(TERNPASS_OPTION_KEY, '')); ?>"
                            placeholder="tp_live_..." autocomplete="off" spellcheck="false" />
                        <p class="description">Kurulum için yalnızca bu yeterli.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="ternpass_secret">Sunucu gizli anahtarı <span style="font-weight:normal">(isteğe bağlı)</span></label></th>
                    <td>
                        <input name="<?php echo esc_attr(TERNPASS_OPTION_SECRET); ?>" id="ternpass_secret" type="password" class="regular-text code"
                            value="<?php echo esc_attr((string) get_option(TERNPASS_OPTION_SECRET, '')); ?>"
                            placeholder="tp_srv_..." autocomplete="new-password" spellcheck="false" />
                        <p class="description">
                            Girerseniz ziyaretçi, sayfanız açılmadan önce sunucunuzda denetlenir; bot sayfa içeriğini hiç görmez.
                            Bu modda denetlenen sayfalar önbelleğe alınmaz, her ziyarette TernPass'e kısa bir istek gider.
                        </p>
                    </td>
                </tr>
            </table>
            <?php submit_button('Kaydet'); ?>
        </form>
    </div>
    <?php
}

/* -------------------------------------------------------------------------
 * Hangi istekler denetlenir
 * ---------------------------------------------------------------------- */

// Yalnızca ziyaretçinin açtığı ön yüz sayfaları. Yönetici paneli, AJAX, REST, cron,
// besleme, robots.txt ve sitenin yöneticileri/editörleri hiç denetlenmez.
function ternpass_should_check() {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return false;
    }
    if (defined('REST_REQUEST') && REST_REQUEST) {
        return false;
    }
    if (defined('WP_CLI') && WP_CLI) {
        return false;
    }
    $method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper(sanitize_key(wp_unslash($_SERVER['REQUEST_METHOD']))) : 'GET';
    if ($method !== 'GET') {
        return false;
    }
    if (is_feed() || is_robots() || is_trackback() || (function_exists('is_favicon') && is_favicon())) {
        return false;
    }
    if (is_user_logged_in() && current_user_can('edit_posts')) {
        return false;
    }
    return true;
}

/* -------------------------------------------------------------------------
 * Sunucu modu: sayfa üretilmeden önce karar
 * ---------------------------------------------------------------------- */

function ternpass_client_ip() {
    $headers = array('HTTP_CF_CONNECTING_IP', 'HTTP_X_REAL_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR');
    foreach ($headers as $header) {
        if (empty($_SERVER[$header])) {
            continue;
        }
        $parts = explode(',', sanitize_text_field(wp_unslash($_SERVER[$header])));
        $ip = trim($parts[0]);
        if (filter_var($ip, FILTER_VALIDATE_IP)) {
            return $ip;
        }
    }
    return '';
}

function ternpass_server_header($name, $max) {
    if (empty($_SERVER[$name])) {
        return '';
    }
    $value = sanitize_text_field(wp_unslash($_SERVER[$name]));
    return strlen($value) > $max ? '' : $value;
}

function ternpass_current_url() {
    $scheme = is_ssl() ? 'https' : 'http';
    $host = ternpass_server_header('HTTP_HOST', 253);
    $uri = isset($_SERVER['REQUEST_URI']) ? esc_url_raw(wp_unslash($_SERVER['REQUEST_URI'])) : '/';
    if (strlen($uri) > 2000) {
        $uri = '/';
    }
    return esc_url_raw($scheme . '://' . $host . ($uri === '' ? '/' : $uri));
}

// Denetlenen sayfa önbelleğe alınmaz: önbellekten servis edilen sayfada PHP hiç
// çalışmaz ve ziyaretçi denetlenmeden geçerdi.
function ternpass_disable_page_cache() {
    if (!defined('DONOTCACHEPAGE')) {
        define('DONOTCACHEPAGE', true);
    }
    do_action('litespeed_control_set_nocache', 'ternpass');
    nocache_headers();
}

add_action('template_redirect', function () {
    if (!ternpass_server_mode() || !ternpass_should_check()) {
        return;
    }
    $ip = ternpass_client_ip();
    if ($ip === '') {
        return;
    }
    ternpass_disable_page_cache();

    $response = wp_remote_post(TERNPASS_ENDPOINT . '/api/visit', array(
        'timeout'     => TERNPASS_TIMEOUT,
        'redirection' => 0,
        'headers'     => array(
            'Content-Type'      => 'application/json',
            'X-TernPass-Secret' => ternpass_secret(),
        ),
        'body'        => wp_json_encode(array(
            'key'            => ternpass_key(),
            'ip'             => $ip,
            'userAgent'      => ternpass_server_header('HTTP_USER_AGENT', 512),
            'acceptLanguage' => ternpass_server_header('HTTP_ACCEPT_LANGUAGE', 128),
            'referrer'       => ternpass_server_header('HTTP_REFERER', 2048),
            'url'            => ternpass_current_url(),
            'asnType'        => 'unknown',
        )),
    ));

    // Hata ya da zaman aşımında ziyaretçi engellenmez (fail-open): TernPass'e
    // ulaşılamaması sitenizi kapatmamalı.
    if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
        return;
    }
    $data = json_decode(wp_remote_retrieve_body($response), true);
    $action = is_array($data) && isset($data['action']) ? $data['action'] : null;

    // Sunucu bir hedef verdiyse oraya yönlendir. İki durum: filtrelenen (bot/denetçi)
    // trafik → güvenli sayfa; köprü modunda gerçek ziyaretçi → asıl sayfa (money page).
    // Hedef TernPass sunucusunun doğruladığı adrestir; açık yönlendirme korumasını
    // sürdürmek için wp_safe_redirect'in izinli host listesine yalnızca bu hedefin
    // alan adını ekliyoruz (güvenli sayfa ternpass.com'da, asıl sayfa başka alan adında olabilir).
    if (!empty($data['redirectUrl']) && is_string($data['redirectUrl'])
        && strpos($data['redirectUrl'], 'https://') === 0) {
        $redirect_host = wp_parse_url($data['redirectUrl'], PHP_URL_HOST);
        if ($redirect_host) {
            add_filter('allowed_redirect_hosts', function ($hosts) use ($redirect_host) {
                $hosts[] = $redirect_host;
                return $hosts;
            });
        }
        wp_safe_redirect(esc_url_raw($data['redirectUrl']), 302, 'TernPass');
        exit;
    }

    if ($action === 'block') {
        status_header(403);
        header('X-Robots-Tag: noindex, nofollow', true);
        header('Content-Type: text/plain; charset=utf-8', true);
        echo 'Forbidden';
        exit;
    }
}, 0);

/* -------------------------------------------------------------------------
 * JS modu: gizli anahtar yoksa sayfaya TernPass kodu eklenir
 * ---------------------------------------------------------------------- */

add_action('wp_enqueue_scripts', function () {
    if (ternpass_server_mode() || ternpass_key() === '') {
        return;
    }
    // Yönetici/editör kendi sitesini gezerken sayılmaz; önbellek eklentileri oturum
    // açmış kullanıcıların sayfasını saklamadığı için bu, ziyaretçi sayfasına taşınmaz.
    if (is_user_logged_in() && current_user_can('edit_posts')) {
        return;
    }
    // Sürüm parametresi eklenmez: t.js TernPass'te güncellenir, adresi sabit kalmalı.
    wp_enqueue_script('ternpass', TERNPASS_ENDPOINT . '/t.js', array(), null, array('strategy' => 'async', 'in_footer' => false));
}, 1);

// t.js anahtarı kendi etiketindeki data-key özniteliğinden okur.
add_filter('script_loader_tag', function ($tag, $handle) {
    if ($handle !== 'ternpass') {
        return $tag;
    }
    return str_replace(' src=', ' data-key="' . esc_attr(ternpass_key()) . '" src=', $tag);
}, 10, 2);
