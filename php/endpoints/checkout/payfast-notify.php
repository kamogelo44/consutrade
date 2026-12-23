<?php
/*
 * ConsuTrade - PayFast ITN Handler
 * PayFast calls this file after someone pays.
 * Server-to-server notification - no session, no output.
 *
 * In mock mode this endpoint is not called, but we keep it active
 * so existing PayFast integrations still work if PAYMENT_MODE=payfast.
 */

while (ob_get_level()) {
    ob_end_clean();
}
header('Content-Type: text/plain');

require_once dirname(__DIR__, 3) . '/init.php';

try {
    if (empty($_POST)) {
        http_response_code(200);
        die("OK");
    }

    $payfastService->handleItn($_POST);
} catch (Exception $e) {
}

http_response_code(200);
die("OK");
