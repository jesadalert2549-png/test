<?php
declare(strict_types=1);

/**
 * Beluga Autonomous Cron Worker
 * Handles scheduled tasks, expiration, auto-completion, and system maintenance.
 *
 * Usage:
 * CLI: php beluga/bin/cron_worker.php
 * Cron: * * * * * /usr/bin/php /var/www/beluga/bin/cron_worker.php >> /var/log/beluga_cron.log 2>&1
 */

if (!defined('BELUGA_ROOT')) {
  define('BELUGA_ROOT', dirname(__DIR__));
}

require_once BELUGA_ROOT . '/config/config.php';
require_once BELUGA_ROOT . '/app/Core/bootstrap.php';

use Beluga\Core\{Database, Audit, DealNotifier};

class CronWorker
{
  private Database $db;
  private array $results = [];

  public function __construct()
  {
    $this->db = Database::i();
  }

  public function run(): array
  {
    $startTime = microtime(true);
    $now = date('Y-m-d H:i:s');

    $this->expirePackages($now);
    $this->expireListings($now);
    $this->publishScheduledPages($now);
    $this->autoCompleteDeliveredOrders();
    $this->expireStalePayments();
    $this->cleanExpiredSessionsAndLimits($now);

    $elapsed = round((microtime(true) - $startTime) * 1000, 2);
    $this->results['execution_time_ms'] = $elapsed;
    $this->results['ran_at'] = $now;

    return $this->results;
  }

  /**
   * 1. Mark expired packages
   */
  private function expirePackages(string $now): void
  {
    $stmt = $this->db->q(
      "UPDATE user_packages SET status='expired' WHERE status='active' AND expires_at < ?",
      [$now]
    );
    $count = $stmt->rowCount();
    $this->results['expired_packages'] = $count;
    if ($count > 0) {
      Audit::log('cron.packages_expired', 'user_packages', null, ['count' => $count]);
    }
  }

  /**
   * 2. Mark expired listings
   */
  private function expireListings(string $now): void
  {
    $stmt = $this->db->q(
      "UPDATE listings SET status='expired' WHERE status='active' AND expires_at IS NOT NULL AND expires_at < ?",
      [$now]
    );
    $count = $stmt->rowCount();
    $this->results['expired_listings'] = $count;
    if ($count > 0) {
      Audit::log('cron.listings_expired', 'listings', null, ['count' => $count]);
    }
  }

  /**
   * 3. Publish scheduled CMS pages
   */
  private function publishScheduledPages(string $now): void
  {
    $stmt = $this->db->q(
      "UPDATE pages SET status='published' WHERE status='scheduled' AND publish_at IS NOT NULL AND publish_at <= ?",
      [$now]
    );
    $count = $stmt->rowCount();
    $this->results['published_scheduled_pages'] = $count;
    if ($count > 0) {
      Audit::log('cron.pages_published', 'pages', null, ['count' => $count]);
    }
  }

  /**
   * 4. Auto-complete delivered orders if buyer didn't confirm within 7 days
   */
  private function autoCompleteDeliveredOrders(): void
  {
    // Orders delivered > 7 days ago without confirmation
    $staleOrders = $this->db->all(
      "SELECT * FROM orders WHERE fulfillment_status='delivered' AND updated_at < (NOW() - INTERVAL 7 DAY)"
    );

    $completedCount = 0;
    foreach ($staleOrders as $order) {
      $orderId = (int)$order['id'];
      try {
        $this->db->transaction(function () use ($orderId, $order) {
          $this->db->q(
            "UPDATE orders SET fulfillment_status='completed' WHERE id=? AND fulfillment_status='delivered'",
            [$orderId]
          );

          $this->db->insert(
            "INSERT INTO order_trackings (order_id, status_key, status_title, status_desc, location_name, lat, lng)
             VALUES (?, 'completed', 'ระบบยืนยันรับสินค้าอัตโนมัติ', 'ระบบยืนยันรับสินค้าอัตโนมัติเนื่องจากครบกำหนดระยะเวลายืนยัน (7 วัน) รายการเข้าสู่คิวพร้อมโอนเงินให้ผู้ขาย', 'ระบบ Beluga', 13.7850, 100.5650)",
            [$orderId]
          );

          // Push chat and in-app notifications
          DealNotifier::orderReceived($order);

          Audit::log('order.auto_completed', 'orders', $orderId, [
            'reason' => '7_day_confirmation_window_expired',
            'seller_id' => (int)$order['seller_id'],
            'buyer_id' => (int)$order['buyer_id']
          ]);
        });
        $completedCount++;
      } catch (\Throwable $e) {
        error_log("Cron order auto-complete error for order {$orderId}: " . $e->getMessage());
      }
    }
    $this->results['auto_completed_orders'] = $completedCount;
  }

  /**
   * 5. Expire stale unpaid pending payments (older than 48 hours)
   */
  private function expireStalePayments(): void
  {
    $stmt = $this->db->q(
      "UPDATE payments SET status='expired' WHERE status='pending' AND created_at < (NOW() - INTERVAL 48 HOUR)"
    );
    $count = $stmt->rowCount();
    $this->results['expired_stale_payments'] = $count;
    if ($count > 0) {
      Audit::log('cron.payments_expired', 'payments', null, ['count' => $count]);
    }
  }

  /**
   * 6. Clean up expired user sessions & stale rate limit keys
   */
  private function cleanExpiredSessionsAndLimits(string $now): void
  {
    $deletedSessions = $this->db->q(
      "DELETE FROM user_sessions WHERE expires_at < ?",
      [$now]
    )->rowCount();

    $deletedRateLimits = $this->db->q(
      "DELETE FROM rate_limits WHERE window_start < (NOW() - INTERVAL 1 DAY)"
    )->rowCount();

    $this->results['cleaned_sessions'] = $deletedSessions;
    $this->results['cleaned_rate_limits'] = $deletedRateLimits;
  }
}

// If invoked directly from CLI, execute immediately
if (PHP_SAPI === 'cli' && isset($argv[0]) && realpath($argv[0]) === realpath(__FILE__)) {
  echo "[" . date('Y-m-d H:i:s') . "] Starting Beluga Cron Worker...\n";
  $worker = new CronWorker();
  $res = $worker->run();
  echo json_encode($res, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
  echo "[" . date('Y-m-d H:i:s') . "] Beluga Cron Worker Completed in {$res['execution_time_ms']} ms.\n";
  exit(0);
}
