# BELUGA.COM — Universal Marketplace Empire & Admin Control Center

ระบบแพลตฟอร์มตลาดแบบครบวงจร (Universal Marketplace Empire) ที่สร้างขึ้นใหม่ทั้งหมดด้วยสถาปัตยกรรม Clean Modular Architecture บน PHP, MariaDB/MySQL, Vanilla JS และ CSS Design System (Apple / iOS 27 Liquid Glass & Fluid Physics)

Founder และทีมงานสามารถควบคุมทุกส่วนของเว็บไซต์ผ่าน **Admin Control Center** เพียงแห่งเดียว โดยไม่ต้องแก้ไขซอร์สโค้ดในงานประจำวัน

---

## 1. จุดเด่นและสถาปัตยกรรมสำคัญ (Key Architectural Highlights)

1. **Modular Architecture & Anti-Mock Rule:**
   - ฐานข้อมูล Relational Schema 33 ตาราง พร้อม Indexing, Foreign Keys และ Transactions
   - ข้อมูลทุกส่วนเชื่อมต่อ Database จริงทั้งหมด (ไม่มี Mock Data)
   - หน้าตาและ Action ทุกปุ่มผูกกับ Backend พร้อม Server-side Verification

2. **Apple / iOS 27 + Liquid Glass Design System:**
   - Design Tokens (`tokens.css`) ควบคุม Color, Typography (รองรับภาษาไทย + อังกฤษ + tabular-nums), Spacing, Border Radius, Shadows, Blur และ Spring Motion Curves
   - พื้นผิวโปร่งแสง Layered Liquid Glass panels พร้อม Backdrop Blur สบายตา
   - Fluid Physics & Matched Geometry Transitions (View Transitions API พร้อม JS Fallback)

3. **Universal Drawer & Smart Popup Framework:**
   - Collapsible Sidebar Desktop (ย่อเหลือเฉพาะ Icon พร้อม Tooltip) และ Slide-in Mobile Drawer (สไลด์เปิด-ปิด, รองรับ Swipe Gesture, ESC, Backdrop)
   - กรองเมนูตามสิทธิ์ RBAC ของผู้ใช้งานโดยอัตโนมัติ
   - Smart Popups ครบวงจร (Add/Edit User, Package, Category, Approve/Reject Payment พร้อมบังคับระบุเหตุผล, Delete/Suspend แสดงผลกระทบก่อนยืนยัน)
   - Loading State ป้องกันการกดซ้ำ, Validation ใต้ช่องกรอก, Focus Management และ Toast Notifications หลัง Backend ยืนยันผล

4. **Multi-Category Marketplace Engine:**
   - หมวดหลักเปิดพร้อมใช้งานจริง: Estates (อสังหาฯ), Motors (ยานยนต์), Tech (มือถือ & ไอที), Everything (สรรพสิ่ง) พร้อมตารางเปรียบเทียบสเปกและราคา
   - หมวดหมู่อนาคตเตรียมโครงสร้างไว้ล่วงหน้า (Fashion, Home & Living, Services, Auction) ปิดไว้จนกว่าจะพร้อม
   - ระบบค้นหา Full-Text Search, ลงประกาศตามโควตาแพ็กเกจ, นัดชม (Booking), แชทเจรจา และระบบ Escrow กลางถือเงิน

5. **Payment Approval Center & Financial Security:**
   - รองรับทุกสถานะ: `pending`, `pending_verification`, `processing`, `paid`, `rejected`, `failed`, `expired`, `refunded`
   - ป้องกันการอนุมัติซ้ำด้วย **Database Transaction + Idempotency Key**
   - ตรวจสอบยอดเงินและเลขอ้างอิงจากธนาคารฝั่ง Server ทุกครั้ง
   - Checkout จาก Dashboard เปิดใน Popup, คำนวณ VAT ฝั่ง Server และเก็บ snapshot ช่องทางรับเงินไว้กับคำสั่งซื้อ
   - หลักฐานสลิปเก็บใน private storage และเปิดดูได้เฉพาะผู้มีสิทธิ์ตรวจสอบการชำระเงิน; ใบเสร็จแสดงเมื่อรายการเป็น `paid` เท่านั้น
   - แพ็กเกจฟรีเปิดใช้ผ่าน Backend โดยไม่สร้างรายการชำระเงิน และป้องกันการเปิดใช้ซ้ำขณะมีแพ็กเกจใช้งานอยู่

6. **RBAC 8 บทบาท, One-Time Staff Invites & Immutable Audit Logs:**
   - สิทธิ์ 8 บทบาทระบบ: Founder / Super Admin, Administrator, Finance Officer, Payment Administrator, Content Moderator, Customer Support, Marketing Manager, Developer
   - ระบบเชิญพนักงาน One-Time Hashed Invitation Code (`BLG-...`)
   - Immutable Audit Logs บันทึกแบบ Hash-Chain (`prev_hash` + `this_hash` HMAC-SHA256) ตรวจสอบความสมบูรณ์ได้แบบ Tamper-Evident

7. **Universal CMS & Website Builder:**
   - Homepage Visual Builder เพิ่ม/ลบ/ซ่อน/สลับลำดับ Section และตั้งค่า Hero/Categories/Banners
   - Page CMS พร้อมระบบ Draft / Published / Scheduled และ Snapshot Rollback
   - SEO Manager และระบบสร้าง 301 Redirect อัตโนมัติเมื่อมีการเปลี่ยน Slug

8. **Marketplace Attribute, Search & Trust Workflows:**
   - Admin จัดการ Attribute/filter ต่อหมวดได้ที่ `/admin/categories` พร้อม required/filterable/comparable flags
   - ฟอร์มลงประกาศและตัวกรอง `/categories/{code}` / `/search` อ่าน schema จากฐานข้อมูล; รองรับ text, number, select, multiselect, boolean และ range
   - ค้นหาภาษาไทยแยกหมวด ช่วงราคา สภาพ ปี และทำเล; เปรียบเทียบประกาศสูงสุด 5 รายการบนหน้า `/compare`
   - ผู้ขายส่งเอกสารที่ `/dashboard/verification`; เก็บใน `storage/private/verifications` และให้ผู้ตรวจที่มีสิทธิ์ดู/อนุมัติที่ `/admin/verifications`
   - Seller Studio มี Boost cooldown 12 ชั่วโมง และกล่องข้อความรวมที่ `/dashboard/inbox`
   - Admin รวมตัวเลขจากฐานข้อมูลจริงและทางเข้าทุกโมดูลไว้ที่ `/admin/marketplace`; หน้าตรวจประกาศแสดงรูป สเปก และประวัติ Boost
   - Admin/ฝ่ายบริการลูกค้าที่ได้รับสิทธิ์ `inbox.view` ดูบทสนทนาที่ `/admin/inbox` ได้ โดยการเปิดอ่านบันทึกใน Audit Log และไม่เปลี่ยนสถานะอ่านของผู้ขาย
   - ช่องทางภายนอกต้องตั้งค่า secret ที่ `/admin/integrations` และส่ง event ผ่าน signed webhook adapter; ยังต้องติดตั้ง/กำหนดค่า adapter และ credential ของผู้ให้บริการแต่ละรายก่อนรับข้อความจริง

---

## 2. โครงสร้างโฟลเดอร์ (Directory Structure)

```
c:\xampp\htdocs\test\beluga\
├── app/
│   ├── Api/                     # Server-guarded REST-like JSON API Endpoints
│   │   ├── auth/                # Login, Logout, Invite Redeem
│   │   ├── bookings/            # Create, Update Status
│   │   ├── chat/                # Send, Fetch Messages
│   │   ├── escrow/              # Open, Release, Refund
│   │   ├── homepage/            # Builder Save & Get
│   │   ├── listings/            # Save, Moderate (Approve/Reject)
│   │   ├── nav/                 # Navigation Save
│   │   ├── notifications/       # List, Mark Read
│   │   ├── packages/            # Save, Archive, Free Activation
│   │   ├── payments/            # Create, Proof/Status, Approve, Reject, Refund
│   │   ├── pages/               # Save, Delete, Rollback
│   │   ├── seo/                 # SEO & Redirects Save
│   │   ├── settings/            # System & Site Settings Save/Get
│   │   ├── staff/               # One-time Invite Creation
│   │   ├── system/              # Backup Test & Probes
│   │   └── users/               # Index, Save, Suspend
│   └── Core/                    # Clean Core Foundation
│       ├── Audit.php            # Immutable Hash-chain Logger
│       ├── Auth.php             # Hardened Session & Guard
│       ├── Database.php         # PDO Singleton & Transactions
│       ├── RBAC.php             # Role-based Server Authorization
│       ├── Request.php          # Input & Body Sanitizer
│       ├── Response.php         # Strict JSON & Redirect Responses
│       ├── Security.php         # CSRF, Pepper Password Hashing, XSS escape, Rate Limiter
│       └── bootstrap.php        # App Bootstrapper
├── bin/
│   └── seed.php                 # CLI Seeder (Founder & Default Packages)
├── config/
│   └── config.php               # Environment Configuration & Pepper Keys
├── database/
│   └── schema.sql               # Complete MySQL Schema & Initial Seed
├── public/
│   ├── assets/
│   │   ├── css/
│   │   │   ├── tokens.css       # Apple / iOS Design Tokens
│   │   │   └── beluga.css       # Liquid Glass, Drawer, Popups, Form Styling
│   │   └── js/
│   │       └── beluga.js        # Shared Modules (API, Popup, Drawer, Toast, Form)
│   ├── api/index.php            # API Front Controller & Router
│   ├── .htaccess                # Apache URL Rewriting
│   └── index.php                # Public / Admin Web Front Controller & Router
├── tests/
│   ├── verify_all.php           # Automated 11-step E2E Test Suite
│   ├── verify_design.php        # Design Tokens & Responsive CSS Checks
│   └── verify_routes.php        # HTTP Route & Template Render Tests
└── views/
    ├── admin/                   # Admin Control Center Views
    │   ├── audit.php
    │   ├── dashboard.php
    │   ├── homepage.php
    │   ├── listings.php
    │   ├── navigation.php
    │   ├── packages.php
    │   ├── pages.php
    │   ├── payments.php
    │   ├── seo.php
    │   ├── settings.php
    │   ├── staff.php
    │   └── system.php
    ├── auth/                    # Unified Entry Point (Login & Invite Redeem)
    ├── bookings/                # Booking Views
    ├── categories/              # Category Browsing & Specs Comparison
    ├── chat/                    # Real-time Chat & Escrow View
    ├── dashboard/               # Buyer/Seller Dashboards & New Listing Form
    ├── errors/                  # 403, 404, 500, Maintenance View
    ├── layouts/                 # Shared Head, Footer, Admin Shell Drawer
    ├── listings/                # Detail View & Booking Triggers
    ├── packages/                # Public Live-synced Packages Picker
    ├── pages/                   # Public Homepage & CMS Page View
    └── search/                  # Full-Text Search View
```

---

## 3. ข้อมูลบัญชีผู้ดูแลระบบเริ่มต้น (Default Founder Account)

- **URL เข้าสู่ระบบ (Unified Entry):** `http://localhost/test/beluga/public/login`
- **Email:** `founder@beluga.com`
- **Password:** `Founder@2026`
- **บทบาท:** Founder / Super Admin (สิทธิ์ครอบคลุมครบทั้ง 32 Permissions)

---

## 4. วิธีการรันชุดทดสอบ (Automated Verification)

เปิด PowerShell หรือ Terminal แล้วสั่งรัน:

```powershell
# รันชุดทดสอบ E2E ทั้งหมด (14 checks รวม DB, RBAC, Payment Idempotency/VAT, Audit Chain, CMS และ Marketplace)
c:\xampp\php\php.exe c:\xampp\htdocs\test\beluga\tests\verify_all.php

# รันชุดทดสอบความถูกต้องของหน้าเว็บและ Route
c:\xampp\php\php.exe c:\xampp\htdocs\test\beluga\tests\verify_routes.php

# รันชุดทดสอบ Design Tokens และ Responsive Drawer
c:\xampp\php\php.exe c:\xampp\htdocs\test\beluga\tests\verify_design.php

# Migration เพิ่มเติม (ปลอดภัยต่อข้อมูลเดิม; อย่ารัน schema.sql ซ้ำกับฐานข้อมูลที่มีข้อมูลจริง)
c:\xampp\php\php.exe c:\xampp\htdocs\test\run_marketplace_migration.php
# เพิ่มคอลัมน์สำหรับ Checkout Popup, VAT snapshot และ idempotency key (ฐานข้อมูลเดิม)
# รัน beluga/database/package_popup_migration.sql หนึ่งครั้งบนฐานข้อมูล beluga

# ตรวจ parser, schema/RBAC และหน้าจอ
c:\xampp\php\php.exe c:\xampp\htdocs\test\beluga\tests\verify_search_parser.php
c:\xampp\php\php.exe c:\xampp\htdocs\test\beluga\tests\verify_marketplace_features.php
c:\xampp\php\php.exe c:\xampp\htdocs\test\beluga\tests\verify_32_screens.php
```

สำหรับฐานข้อมูลที่มีข้อมูลอยู่แล้ว ให้รัน `database/dashboard_workspace_migration.sql` บนฐานข้อมูล `beluga` หนึ่งครั้งก่อนใช้งาน Dashboard features ใหม่ ส่วนการส่งยืนยันตัวตนต้องตั้งค่า `BELUGA_PII_ENCRYPTION_KEY` ใน environment ของ Apache/PHP เป็น secret แบบสุ่มอย่างน้อย 32 bytes และห้าม commit ลง repository; ระบบจะปฏิเสธการส่งข้อมูลส่วนบุคคลหากไม่มี key นี้ และต้องเก็บ key สำรองอย่างปลอดภัยเพราะใช้ถอดรหัสข้อมูลที่จัดเก็บไว้
