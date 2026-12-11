<?php
/**
 * Plugin Name:       TernPass
 * Description:       Reklam tıklamalarındaki botları ve sahte trafiği ayıklar; filtrelenen ziyaretçiyi güvenli sayfanıza yönlendirir.
 * Version:           1.0.4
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

define('TERNPASS_VERSION', '1.0.4');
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

/*
 * Ziyaretçi IP'si. Başlıklar (CF-Connecting-IP, X-Forwarded-For, X-Real-IP) istemci
 * tarafından da yazılabilir; yalnızca isteği bize ileten sunucu onları yazabilecek biriyse
 * okunur. Aksi hâlde bir bot "CF-Connecting-IP: <temiz IP>" gönderip IP tabanlı filtreleri
 * atlatırdı.
 *   - Bağlantı bir Cloudflare adresinden geliyorsa: CF-Connecting-IP.
 *   - Bağlantı sunucunun kendi ters vekilinden (özel/yerel adres) ya da güvenilir vekilden
 *     geliyorsa: X-Forwarded-For sağdan sola okunur; vekil/Cloudflare adresleri atlanır.
 *     Vekilin arkasında Cloudflare varsa (zincirin sonu Cloudflare) CF-Connecting-IP okunur.
 *   - Diğer her durumda bağlantının kendi adresi (REMOTE_ADDR).
 * Herkese açık IP'li başka bir vekil/CDN (ör. Sucuri, yük dengeleyici) arkasındaysanız
 * adreslerini wp-config.php'de verin: define('TERNPASS_TRUSTED_PROXIES', '192.0.2.0/24,198.51.100.7');
 */
function ternpass_cloudflare_ranges() {
    return array(
        '173.245.48.0/20',
        '103.21.244.0/22',
        '103.22.200.0/22',
        '103.31.4.0/22',
        '141.101.64.0/18',
        '108.162.192.0/18',
        '190.93.240.0/20',
        '188.114.96.0/20',
        '197.234.240.0/22',
        '198.41.128.0/17',
        '162.158.0.0/15',
        '104.16.0.0/13',
        '104.24.0.0/14',
        '172.64.0.0/13',
        '131.0.72.0/22',
        '2400:cb00::/32',
        '2606:4700::/32',
        '2803:f800::/32',
        '2405:b500::/32',
        '2405:8100::/32',
        '2a06:98c0::/29',
        '2c0f:f248::/32'
    );
}

function ternpass_ip_in_ranges($ip, $ranges) {
    if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
        return false;
    }
    $bin = inet_pton($ip);
    foreach ($ranges as $range) {
        $parts = array_map('trim', explode('/', trim((string) $range), 2));
        if (filter_var($parts[0], FILTER_VALIDATE_IP) === false) {
            continue;
        }
        $net = inet_pton($parts[0]);
        $max = strlen($bin) * 8;
        if (strlen($net) !== strlen($bin)) {
            continue;
        }
        // Hatalı yazılmış önek (ör. /-1, /40, /abc) aralığı genişletmesin: o aralık yok sayılır.
        if (isset($parts[1]) && (!preg_match('/^[0-9]{1,3}$/', $parts[1]) || (int) $parts[1] > $max)) {
            continue;
        }
        $bits = isset($parts[1]) ? (int) $parts[1] : $max;
        $bytes = intdiv($bits, 8);
        if (substr($bin, 0, $bytes) !== substr($net, 0, $bytes)) {
            continue;
        }
        $rem = $bits % 8;
        if ($rem === 0) {
            return true;
        }
        $mask = (0xFF << (8 - $rem)) & 0xFF;
        if ((ord($bin[$bytes]) & $mask) === (ord($net[$bytes]) & $mask)) {
            return true;
        }
    }
    return false;
}

function ternpass_is_private_ip($ip) {
    return filter_var($ip, FILTER_VALIDATE_IP) !== false
        && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
}

function ternpass_resolve_client_ip($remote, $cfIp, $forwardedFor, $realIp, $trusted) {
    if (filter_var($remote, FILTER_VALIDATE_IP) === false) {
        return '';
    }
    $cloudflare = ternpass_cloudflare_ranges();
    $isProxy = function ($ip) use ($cloudflare, $trusted) {
        return ternpass_is_private_ip($ip) || ternpass_ip_in_ranges($ip, $cloudflare) || ternpass_ip_in_ranges($ip, $trusted);
    };
    if (ternpass_ip_in_ranges($remote, $cloudflare)) {
        return filter_var($cfIp, FILTER_VALIDATE_IP) !== false ? $cfIp : $remote;
    }
    if (!ternpass_is_private_ip($remote) && !ternpass_ip_in_ranges($remote, $trusted)) {
        return $remote;
    }
    // Kendi vekilimizden geldi: zincirde vekiller sağa eklenir, istemcinin yazdığı en soldadır.
    $chain = array_filter(array_map('trim', explode(',', (string) $forwardedFor)));
    $last = $remote;
    for ($i = count($chain) - 1; $i >= 0; $i--) {
        $ip = array_values($chain)[$i];
        if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
            break;
        }
        if (!$isProxy($ip)) {
            return $ip;
        }
        $last = $ip;
    }
    if (ternpass_ip_in_ranges($last, $cloudflare) && filter_var($cfIp, FILTER_VALIDATE_IP) !== false) {
        return $cfIp;
    }
    if (filter_var($realIp, FILTER_VALIDATE_IP) !== false && !$isProxy($realIp)) {
        return $realIp;
    }
    return $remote;
}

function ternpass_client_ip() {
    $h = function ($name) {
        return isset($_SERVER[$name]) ? sanitize_text_field(wp_unslash($_SERVER[$name])) : '';
    };
    $trusted = defined('TERNPASS_TRUSTED_PROXIES') ? array_filter(array_map('trim', explode(',', (string) TERNPASS_TRUSTED_PROXIES))) : array();
    return ternpass_resolve_client_ip($h('REMOTE_ADDR'), $h('HTTP_CF_CONNECTING_IP'), $h('HTTP_X_FORWARDED_FOR'), $h('HTTP_X_REAL_IP'), $trusted);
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
