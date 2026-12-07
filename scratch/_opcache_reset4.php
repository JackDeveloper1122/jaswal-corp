<?php
if (function_exists('opcache_reset')) {
    $ok = opcache_reset();
    echo $ok ? 'opcache_reset success' : 'opcache_reset returned false';
} else {
    echo 'opcache not available';
}
