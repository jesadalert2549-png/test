-- Issue & Money Report center — tables, permissions, seeds
-- Phase 1 schema

CREATE TABLE IF NOT EXISTS issue_reports (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ticket_no VARCHAR(24) NOT NULL UNIQUE,
  user_id BIGINT UNSIGNED NOT NULL,
  listing_id BIGINT UNSIGNED DEFAULT NULL,
  payment_id BIGINT UNSIGNED DEFAULT NULL,
  category VARCHAR(24) NOT NULL DEFAULT 'other',
  subtype VARCHAR(40) NOT NULL DEFAULT 'other',
  priority VARCHAR(16) NOT NULL DEFAULT 'medium',
  status VARCHAR(20) NOT NULL DEFAULT 'open',
  subject VARCHAR(255) NOT NULL,
  description TEXT NOT NULL,
  admin_reply TEXT DEFAULT NULL,
  assigned_to BIGINT UNSIGNED DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_user (user_id),
  INDEX idx_status (status),
  INDEX idx_category (category),
  INDEX idx_assigned (assigned_to),
  INDEX idx_created (created_at),
  CONSTRAINT fk_issue_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_issue_assigned FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_issue_listing FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE SET NULL,
  CONSTRAINT fk_issue_payment FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS issue_comments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  report_id BIGINT UNSIGNED NOT NULL,
  author_id BIGINT UNSIGNED DEFAULT NULL,
  is_admin TINYINT(1) NOT NULL DEFAULT 0,
  message TEXT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_report (report_id),
  CONSTRAINT fk_issue_comment_report FOREIGN KEY (report_id) REFERENCES issue_reports(id) ON DELETE CASCADE,
  CONSTRAINT fk_issue_comment_author FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- New permissions
INSERT INTO permissions (code, name, description)
SELECT 'issues.view', 'Issue Reports: View', 'View issue & payment reports in the admin panel'
WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE code = 'issues.view');

INSERT INTO permissions (code, name, description)
SELECT 'issues.manage', 'Issue Reports: Manage', 'Resolve/assign/reply to issue reports'
WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE code = 'issues.manage');

INSERT INTO permissions (code, name, description)
SELECT 'issues.money.approve', 'Issue Reports: Money Approval', 'Approve/reject money-related issue reports'
WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE code = 'issues.money.approve');

INSERT INTO permissions (code, name, description)
SELECT 'issues.close', 'Issue Reports: Close', 'Close & reject issue reports'
WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE code = 'issues.close');

-- Grant: founder, admin, finance get all issue permissions
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r
CROSS JOIN permissions p
WHERE r.code IN ('founder', 'admin', 'finance')
  AND p.code IN ('issues.view', 'issues.manage', 'issues.money.approve', 'issues.close')
  AND NOT EXISTS (
    SELECT 1 FROM role_permissions rp
    WHERE rp.role_id = r.id AND rp.permission_id = p.id
  );

-- Grant: support gets view + manage
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r
CROSS JOIN permissions p
WHERE r.code = 'support'
  AND p.code IN ('issues.view', 'issues.manage')
  AND NOT EXISTS (
    SELECT 1 FROM role_permissions rp
    WHERE rp.role_id = r.id AND rp.permission_id = p.id
  );

-- Grant: payadmin gets view + money.approve
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r
CROSS JOIN permissions p
WHERE r.code = 'payadmin'
  AND p.code IN ('issues.view', 'issues.money.approve')
  AND NOT EXISTS (
    SELECT 1 FROM role_permissions rp
    WHERE rp.role_id = r.id AND rp.permission_id = p.id
  );
