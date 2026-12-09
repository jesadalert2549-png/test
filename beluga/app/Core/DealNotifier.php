<?php
declare(strict_types=1);

namespace Beluga\Core;

/**
 * DealNotifier handles dual-party real-time notifications & chat synchronization
 * for all deal, order, shipment, and booking actions between buyer and seller.
 */
class DealNotifier
{
  /**
   * Helper to ensure a chat thread exists between buyer, seller, and listing.
   * Returns thread_id.
   */
  public static function getOrCreateThread(int $listingId, int $buyerId, int $sellerId): int
  {
    $db = Database::i();
    if ($listingId > 0) {
      $t = $db->one(
        "SELECT id FROM chat_threads WHERE listing_id=? AND buyer_id=? AND seller_id=?",
        [$listingId, $buyerId, $sellerId]
      );
      if ($t) {
        return (int)$t['id'];
      }
    }

    // Check if any thread exists between these two users
    $t = $db->one(
      "SELECT id FROM chat_threads WHERE ((buyer_id=? AND seller_id=?) OR (buyer_id=? AND seller_id=?)) AND (listing_id=? OR listing_id IS NULL) ORDER BY id DESC LIMIT 1",
      [$buyerId, $sellerId, $sellerId, $buyerId, $listingId ?: null]
    );
    if ($t) {
      return (int)$t['id'];
    }

    // Insert new thread
    $tid = $db->insert(
      "INSERT INTO chat_threads (listing_id, buyer_id, seller_id, last_message_at) VALUES (?, ?, ?, NOW())",
      [$listingId ?: null, $buyerId, $sellerId]
    );
    return (int)$tid;
  }

  /**
   * Push an automated deal event message directly into the chat room.
   */
  public static function pushChatMessage(int $threadId, int $senderId, string $body): int
  {
    $db = Database::i();
    $msgId = $db->insert(
      "INSERT INTO chat_messages (thread_id, sender_id, body, is_read, created_at) VALUES (?, ?, ?, 0, NOW())",
      [$threadId, $senderId, $body]
    );
    $db->q("UPDATE chat_threads SET last_message_at=NOW() WHERE id=?", [$threadId]);
    return (int)$msgId;
  }

  /**
   * Send In-App Notification to a user.
   */
  public static function sendNotification(int $userId, string $type, string $title, string $body, string $linkUrl = ''): int
  {
    if ($userId <= 0) {
      return 0;
    }
    $db = Database::i();
    return (int)$db->insert(
      "INSERT INTO notifications (user_id, type, title, body, link_url, is_read, created_at) VALUES (?, ?, ?, ?, ?, 0, NOW())",
      [$userId, $type, $title, $body, $linkUrl]
    );
  }

  /**
   * 1. Triggered when an Order is placed (ชำระเงินและเกิดคำสั่งซื้อใหม่)
   */
  public static function orderCreated(array $order, array $listing): void
  {
    $buyerId = (int)$order['buyer_id'];
    $sellerId = (int)$order['seller_id'];
    $orderNo = (string)$order['order_no'];
    $title = (string)($listing['title'] ?? 'สินค้าในดีล');
    $amount = number_format((float)$order['total_amount'], 2);
    $netAmount = number_format((float)$order['seller_net_amount'], 2);

    // 1. In-App Notification for Buyer
    self::sendNotification(
      $buyerId,
      'order_created',
      'คำสั่งซื้อ ' . $orderNo . ' สำเร็จแล้ว!',
      "คุณได้สั่งซื้อ {$title} ยอดรวม ฿{$amount} เรียบร้อยแล้ว ขณะนี้รอผู้ขายเตรียมจัดส่งสินค้า",
      '/dashboard/inbox'
    );

    // 2. In-App Notification for Seller
    self::sendNotification(
      $sellerId,
      'order_new',
      '🎉 คุณมีคำสั่งซื้อใหม่ (' . $orderNo . ')!',
      "มีคำสั่งซื้อใหม่สำหรับ {$title} ยอดเงินสุทธิที่จะได้รับ ฿{$netAmount} กรุณาเตรียมและจัดส่งสินค้า",
      '/dashboard/seller?section=orders'
    );

    // 3. Post Deal Status Card into Chat Room
    $threadId = self::getOrCreateThread((int)$order['listing_id'], $buyerId, $sellerId);
    $chatBody = "📦 [ดีลคำสั่งซื้อใหม่]\n"
      . "หมายเลขคำสั่งซื้อ: {$orderNo}\n"
      . "สินค้า: {$title}\n"
      . "ยอดรวมชำระแล้ว: ฿{$amount}\n"
      . "สถานะ: ชำระเงินเรียบร้อย รอผู้ขายเตรียมจัดส่ง\n"
      . "ผู้รับ: " . ($order['shipping_name'] ?? '-') . " (โทร: " . ($order['shipping_phone'] ?? '-') . ")";

    self::pushChatMessage($threadId, $buyerId, $chatBody);
  }

  /**
   * 2. Triggered when Seller marks order as Shipping (ผู้ขายจัดส่งพัสดุและระบุเลขติดตาม)
   */
  public static function orderShipped(array $order, string $courierName, string $trackingNo): void
  {
    $buyerId = (int)$order['buyer_id'];
    $sellerId = (int)$order['seller_id'];
    $orderNo = (string)$order['order_no'];

    // 1. In-App Notification for Buyer
    self::sendNotification(
      $buyerId,
      'order_shipping',
      '🚚 พัสดุของคุณกำลังจัดส่ง!',
      "ผู้ขายจัดส่งพัสดุสำหรับคำสั่งซื้อ {$orderNo} แล้ว ขนส่ง: {$courierName} เลขพัสดุ: {$trackingNo}",
      '/dashboard/inbox'
    );

    // 2. In-App Notification for Seller
    self::sendNotification(
      $sellerId,
      'order_shipping',
      'ยืนยันการจัดส่งคำสั่งซื้อ ' . $orderNo,
      "บันทึกข้อมูลจัดส่งเรียบร้อย ({$courierName} - {$trackingNo}) ระบบได้แจ้งผู้ซื้อแล้ว",
      '/dashboard/seller?section=orders'
    );

    // 3. Post to Chat Room
    $threadId = self::getOrCreateThread((int)$order['listing_id'], $buyerId, $sellerId);
    $chatBody = "🚚 [อัปเดตการจัดส่งพัสดุ]\n"
      . "หมายเลขคำสั่งซื้อ: {$orderNo}\n"
      . "บริษัทขนส่ง: {$courierName}\n"
      . "เลขติดตามพัสดุ: {$trackingNo}\n"
      . "สถานะ: ผู้ขายส่งมอบพัสดุแล้ว อยู่ระหว่างการนำส่งปลายทาง";

    self::pushChatMessage($threadId, $sellerId, $chatBody);
  }

  /**
   * 3. Triggered when Courier delivers package (พัสดุจัดส่งถึงปลายทางแล้ว)
   */
  public static function orderDelivered(array $order): void
  {
    $buyerId = (int)$order['buyer_id'];
    $sellerId = (int)$order['seller_id'];
    $orderNo = (string)$order['order_no'];

    // 1. In-App Notification for Buyer
    self::sendNotification(
      $buyerId,
      'order_delivered',
      '📍 พัสดุของคุณจัดส่งถึงที่หมายแล้ว!',
      "พัสดุคำสั่งซื้อ {$orderNo} นำจ่ายสำเร็จ กรุณาตรวจสอบสินค้าและกดยืนยันการรับสินค้า",
      '/dashboard/inbox'
    );

    // 2. In-App Notification for Seller
    self::sendNotification(
      $sellerId,
      'order_delivered',
      'พัสดุคำสั่งซื้อ ' . $orderNo . ' ส่งถึงผู้รับแล้ว',
      "พนักงานนำจ่ายพัสดุถึงที่อยู่ผู้ซื้อแล้ว ระบบกำลังรอผู้ซื้อตรวจสอบและกดยืนยันรับสินค้า",
      '/dashboard/seller?section=orders'
    );

    // 3. Post to Chat Room
    $threadId = self::getOrCreateThread((int)$order['listing_id'], $buyerId, $sellerId);
    $chatBody = "📍 [พัสดุนำจ่ายสำเร็จ]\n"
      . "หมายเลขคำสั่งซื้อ: {$orderNo}\n"
      . "สถานะ: พัสดุถึงที่อยู่ปลายทางเรียบร้อยแล้ว\n"
      . "กรุณาตรวจสอบสินค้า และกดยืนยันรับสินค้าในระบบ";

    // Can be sent as seller or buyer context
    self::pushChatMessage($threadId, $sellerId, $chatBody);
  }

  /**
   * 4. Triggered when Buyer confirms receipt (ผู้ซื้อกดยืนยันรับสินค้า)
   */
  public static function orderReceived(array $order): void
  {
    $buyerId = (int)$order['buyer_id'];
    $sellerId = (int)$order['seller_id'];
    $orderNo = (string)$order['order_no'];
    $netAmount = number_format((float)$order['seller_net_amount'], 2);

    // 1. In-App Notification for Buyer
    self::sendNotification(
      $buyerId,
      'order_completed',
      'ยืนยันการรับสินค้าสำเร็จ',
      "คุณได้ยืนยันการรับสินค้าสำหรับคำสั่งซื้อ {$orderNo} เรียบร้อยแล้ว ขอบคุณที่ไว้วางใจ Beluga",
      '/dashboard/inbox'
    );

    // 2. In-App Notification for Seller
    self::sendNotification(
      $sellerId,
      'order_completed',
      '💰 ผู้ซื้อยืนยันรับสินค้าแล้ว!',
      "คำสั่งซื้อ {$orderNo} ได้รับการยืนยันแล้ว ระบบกำลังนำส่งยอดสุทธิ ฿{$netAmount} เข้าคิวอนุมัติโอนเงินให้คุณ",
      '/dashboard/seller?section=orders'
    );

    // 3. Post to Chat Room
    $threadId = self::getOrCreateThread((int)$order['listing_id'], $buyerId, $sellerId);
    $chatBody = "✅ [ดีลสำเร็จ - ผู้ซื้อยืนยันรับสินค้า]\n"
      . "หมายเลขคำสั่งซื้อ: {$orderNo}\n"
      . "ผู้ซื้อตรวจรับสินค้าเรียบร้อยแล้ว ธุรกรรมเสร็จสมบูรณ์\n"
      . "ระบบเตรียมส่งยอดเงินสุทธิ ฿{$netAmount} โอนเข้าบัญชีผู้ขาย";

    self::pushChatMessage($threadId, $buyerId, $chatBody);
  }

  /**
   * 5. Triggered when Admin approves Payout to Seller (แอดมินอนุมัติโอนเงินสุทธิให้ผู้ขาย)
   */
  public static function orderPayoutApproved(array $order): void
  {
    $buyerId = (int)$order['buyer_id'];
    $sellerId = (int)$order['seller_id'];
    $orderNo = (string)$order['order_no'];
    $netAmount = number_format((float)$order['seller_net_amount'], 2);

    // 1. In-App Notification for Seller
    self::sendNotification(
      $sellerId,
      'payout_approved',
      '💵 เงินค่าสินค้าถูกอนุมัติโอนแล้ว!',
      "คำสั่งซื้อ {$orderNo} ได้รับการอนุมัติจ่ายเงินเรียบร้อย ยอดสุทธิ ฿{$netAmount} โอนเข้าบัญชีของคุณเรียบร้อย",
      '/dashboard/seller?section=orders'
    );

    // 2. In-App Notification for Buyer (Inform closed deal)
    self::sendNotification(
      $buyerId,
      'order_closed',
      'ดีลคำสั่งซื้อ ' . $orderNo . ' ปิดสมบูรณ์',
      "คำสั่งซื้อเสร็จสิ้นสมบูรณ์และระบบได้จ่ายเงินให้แก่ผู้ขายเรียบร้อย ขอบคุณที่ใช้บริการ",
      '/dashboard/inbox'
    );

    // 3. Post to Chat Room
    $threadId = self::getOrCreateThread((int)$order['listing_id'], $buyerId, $sellerId);
    $chatBody = "💵 [ปิดการซื้อขายสมบูรณ์]\n"
      . "หมายเลขคำสั่งซื้อ: {$orderNo}\n"
      . "ระบบได้ดำเนินการอนุมัติโอนเงินค่าสินค้าให้แก่ผู้ขายเรียบร้อยแล้ว\n"
      . "ขอบคุณทั้งผู้ซื้อและผู้ขายที่ไว้วางใจ Beluga Platform";

    self::pushChatMessage($threadId, $sellerId, $chatBody);
  }

  /**
   * 6. Triggered when Booking is created (นัดชมสินค้า / ทดลองขับ)
   */
  public static function bookingCreated(int $bookingId, array $booking, array $listing): void
  {
    $buyerId = (int)$booking['buyer_id'];
    $sellerId = (int)$booking['seller_id'];
    $title = (string)($listing['title'] ?? 'สินค้า');
    $scheduledAt = (string)$booking['scheduled_at'];

    // 1. Notify Buyer
    self::sendNotification(
      $buyerId,
      'booking_created',
      'ส่งคำขอนัดหมายแล้ว',
      "คุณได้ส่งคำขอนัดชม {$title} ในวันที่ {$scheduledAt} กรุณารอผู้ขายตอบรับ",
      '/dashboard/inbox'
    );

    // 2. Notify Seller
    self::sendNotification(
      $sellerId,
      'booking_new',
      '📅 มีคำขอนัดหมายใหม่!',
      "มีคำขอนัดชม {$title} วันที่ {$scheduledAt} จากผู้ซื้อ กรุณาตรวจสอบและกดยืนยัน",
      '/dashboard/seller?section=bookings'
    );

    // 3. Post to Chat Room
    $threadId = self::getOrCreateThread((int)$booking['listing_id'], $buyerId, $sellerId);
    $chatBody = "📅 [ส่งคำขอนัดหมายใหม่]\n"
      . "รายการ: {$title}\n"
      . "วัน-เวลานัดหมาย: {$scheduledAt}\n"
      . "ข้อความเพิ่มเติม: " . (!empty($booking['message']) ? $booking['message'] : '-');

    self::pushChatMessage($threadId, $buyerId, $chatBody);
  }

  /**
   * 7. Triggered when Booking status changes (ยืนยัน/เลื่อน/ยกเลิก)
   */
  public static function bookingStatusChanged(array $booking, string $status, int $actorId): void
  {
    $buyerId = (int)$booking['buyer_id'];
    $sellerId = (int)$booking['seller_id'];
    $isActorBuyer = ($actorId === $buyerId);
    $targetId = $isActorBuyer ? $sellerId : $buyerId;

    $statusLabels = [
      'confirmed' => 'ยืนยันการนัดหมายแล้ว ✅',
      'rescheduled' => 'ขอเลื่อนเวลานัดหมาย 🕒',
      'completed' => 'การนัดชมเสร็จสิ้นสมบูรณ์ ✨',
      'cancelled' => 'ยกเลิกการนัดหมาย ❌',
      'declined' => 'ปฏิเสธคำขอนัดหมาย 🚫'
    ];
    $statusText = $statusLabels[$status] ?? $status;

    // Notify other party
    self::sendNotification(
      $targetId,
      'booking_' . $status,
      'อัปเดตสถานะนัดหมาย: ' . $statusText,
      "การนัดหมายวันที่ {$booking['scheduled_at']} ได้รับการอัปเดตสถานะเป็น {$statusText}",
      $isActorBuyer ? '/dashboard/seller?section=bookings' : '/dashboard/inbox'
    );

    // Post to Chat Room
    $threadId = self::getOrCreateThread((int)$booking['listing_id'], $buyerId, $sellerId);
    $chatBody = "📅 [อัปเดตการนัดหมาย]\n"
      . "วัน-เวลา: {$booking['scheduled_at']}\n"
      . "สถานะล่าสุด: {$statusText}";

    self::pushChatMessage($threadId, $actorId, $chatBody);
  }
}
