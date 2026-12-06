ALTER TABLE payment
ADD COLUMN payment_status ENUM('Pending', 'Approved') NOT NULL DEFAULT 'Pending',
ADD COLUMN verified_at TIMESTAMP NULL DEFAULT NULL;