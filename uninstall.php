<?php
// Eklenti silinince kayıtlı anahtarlar da silinir.
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}
delete_option('ternpass_key');
delete_option('ternpass_secret');
