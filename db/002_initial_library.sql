-- TABLE #1 client table
CREATE TABLE IF NOT EXISTS clients (

    client_id INT AUTO_INCREMENT PRIMARY KEY,

    -- client name
    client_first_name VARCHAR(50) NOT NULL,
    client_last_name VARCHAR(50) NOT NULL,

    -- client's contact
    client_contact VARCHAR(50) NOT NULL,

    -- client created at timestamp
    client_created_at TIMESTAMP NOT NULL
    DEFAULT CURRENT_TIMESTAMP


) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci;

	-- Table #2 lots
CREATE TABLE IF NOT EXISTS lots(
    -- Primary key for lots table
    lot_id INT AUTO_INCREMENT PRIMARY KEY,

    -- Book details
    deceased_name VARCHAR(50) NOT NULL,
    lot_owner VARCHAR(100) NOT NULL,
    lot_category VARCHAR(50) NOT NULL,
    lot_reserved_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP

    -- Book created at timestamp
    lot_reserved_at TIMESTAMP NOT NULL
    DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci;

-- Table #3 payment 
CREATE TABLE IF NOT EXISTS payment (
    -- Primary key for borrow table
    payment_id INT AUTO_INCREMENT PRIMARY KEY,

    -- Foreign key references
    client_id INT NOT NULL,
    lot_id INT NOT NULL,

    -- payment timestamp not null by default
    payment_date TIMESTAMP NOT NULL
    DEFAULT CURRENT_TIMESTAMP,

    -- payment verified timestamp can be null
    verified_at TIMESTAMP NULL DEFAULT NULL,
    
    -- payment status
    payment_status ENUM('Pending', 'Approved') NOT NULL DEFAULT 'Pending',

     -- payment table constraints and foreign keys
    CONSTRAINT fk_payment_client
        FOREIGN KEY (client_id)
        REFERENCES clients(client_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_payment_lots
        FOREIGN KEY (lot_id)
        REFERENCES lots(lot_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT

) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci;

-- Insert statement #1: Insert client
INSERT INTO clients (
    client_first_name,
    client_last_name,
    client_contact
) VALUES
    ('Ariana', 'Grande', '123456'),
    ('Olivia', 'Rodrigo', '789012'),
    ('Sabrina', 'Carpenter', '345678');
  
-- Insert statement #2: Insert Books
  INSERT INTO lots (
    deceased_name,
    lot_owner,
    lot_category
) VALUES
    ('Juan Dela Cruz', 'Maria Dela Cruz', 'Lawn Lot'),
    ('Pedro Santos', 'Elena Santos', 'Garden Lot'),
    ('Jose Reyes', 'Clara Reyes', 'Mausoleum');
    

-- Insert statement #3: Insert Borrow transactions
INSERT INTO payment (
    client_id,
    lot_id
) VALUES
    (1, 2),
    (2, 1),
    (3, 3);