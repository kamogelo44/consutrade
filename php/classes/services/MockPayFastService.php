<?php

/**
 * ConsuTrade - MockPayFastService
 *
 * Drop-in replacement for PayFastService used when PAYMENT_MODE=mock.
 * Skips signature verification and the outbound cURL validate call,
 * but reuses the exact same processPayment() logic so the order /
 * transaction / cart DB paths are exercised identically to production.
 *
 * @author Kamogelo Phale
 * @version 1.0.0
 */

require_once __DIR__ . '/PayFastService.php';

class MockPayFastService extends PayFastService
{
    /**
     * In mock mode we bypass verifySignature() and validateWithPayFast(),
     * going straight to processPayment() so the rest of the flow is real.
     */
    public function handleItn(array $postData): array
    {
        return $this->processPayment($postData);
    }
}
