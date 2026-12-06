<?php
declare(strict_types=1);

/**
 * Beluga Automated Payment Gateway Webhook Handler
 * Supports PromptPay QR, Stripe, SlipOK, Omise, and bank slip auto-verification.
 */

use Beluga\Core\{Request, Response, PaymentProcessor};

if (Request::method() !== 'POST') {
  Response::fail('Method not allowed', 405);
}

$payload = Request::jsonBody();
if (empty($payload)) {
  $payload = $_POST;
}

$signatureHeader = $_SERVER['HTTP_X_BELUGA_SIGNATURE'] ?? ($_SERVER['HTTP_X_WEBHOOK_SIGNATURE'] ?? '');

try {
  $result = PaymentProcessor::handleWebhook($payload, (string)$signatureHeader);
  Response::ok([
    'message' => 'Payment processed successfully',
    'payment_no' => $result['payment_no'] ?? null,
    'duplicate' => $result['duplicate'] ?? false,
  ]);
} catch (\InvalidArgumentException $e) {
  Response::fail($e->getMessage(), 422);
} catch (\Beluga\Core\SecurityException | \UnexpectedValueException $e) {
  Response::fail($e->getMessage(), 401);
} catch (\RuntimeException $e) {
  $code = str_contains($e->getMessage(), 'not found') ? 404 : 409;
  Response::fail($e->getMessage(), $code);
} catch (\Throwable $e) {
  error_log('Payment webhook error: ' . $e->getMessage());
  Response::fail('Webhook processing failed', 500);
}
