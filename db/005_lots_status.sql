ALTER TABLE lots
ADD COLUMN lot_status ENUM('Pending', 'Approved', 'Rejected') NOT NULL DEFAULT 'Pending',
ADD COLUMN approved_at TIMESTAMP NULL DEFAULT NULL;

-- Mark existing sample lots as Approved so they remain active
UPDATE lots SET lot_status = 'Approved', approved_at = CURRENT_TIMESTAMP;