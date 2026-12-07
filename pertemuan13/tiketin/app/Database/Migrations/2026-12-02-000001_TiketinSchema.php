<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Skema domain Tiketin: acara, kategori tiket, booking, pembayaran,
 * e-ticket, check-in, dan log. Semua tabel memakai InnoDB agar foreign key
 * dan transaksi database berlaku.
 */
class TiketinSchema extends Migration
{
    public function up()
    {
        $tables = [
            'event_categories' => <<<'SQL'
                CREATE TABLE event_categories (
                    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    category_name VARCHAR(100) NOT NULL,
                    slug VARCHAR(120) NOT NULL,
                    description VARCHAR(255) NULL,
                    PRIMARY KEY (id),
                    UNIQUE KEY uq_event_categories_slug (slug)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
                SQL,

            'events' => <<<'SQL'
                CREATE TABLE events (
                    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    organizer_id INT UNSIGNED NOT NULL,
                    category_id INT UNSIGNED NOT NULL,
                    event_name VARCHAR(200) NOT NULL,
                    slug VARCHAR(220) NOT NULL,
                    description TEXT NULL,
                    poster VARCHAR(255) NULL,
                    event_date DATE NOT NULL,
                    start_time TIME NOT NULL,
                    end_time TIME NOT NULL,
                    venue VARCHAR(150) NOT NULL,
                    address VARCHAR(255) NOT NULL,
                    status ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
                    published_at DATETIME NULL,
                    created_at DATETIME NULL,
                    updated_at DATETIME NULL,
                    PRIMARY KEY (id),
                    UNIQUE KEY uq_events_slug (slug),
                    KEY idx_events_status_date (status, event_date),
                    KEY idx_events_organizer (organizer_id),
                    CONSTRAINT fk_events_organizer FOREIGN KEY (organizer_id) REFERENCES users (id) ON UPDATE CASCADE,
                    CONSTRAINT fk_events_category FOREIGN KEY (category_id) REFERENCES event_categories (id) ON UPDATE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
                SQL,

            'ticket_categories' => <<<'SQL'
                CREATE TABLE ticket_categories (
                    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    event_id INT UNSIGNED NOT NULL,
                    ticket_name VARCHAR(100) NOT NULL,
                    description VARCHAR(255) NULL,
                    price INT UNSIGNED NOT NULL,
                    quota INT UNSIGNED NOT NULL,
                    reserved_qty INT UNSIGNED NOT NULL DEFAULT 0,
                    sold_qty INT UNSIGNED NOT NULL DEFAULT 0,
                    max_per_order INT UNSIGNED NOT NULL DEFAULT 5,
                    sale_start DATETIME NOT NULL,
                    sale_end DATETIME NOT NULL,
                    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
                    created_at DATETIME NULL,
                    updated_at DATETIME NULL,
                    PRIMARY KEY (id),
                    KEY idx_ticket_categories_event (event_id),
                    CONSTRAINT fk_ticket_categories_event FOREIGN KEY (event_id) REFERENCES events (id) ON UPDATE CASCADE,
                    CONSTRAINT chk_ticket_stock CHECK (reserved_qty + sold_qty <= quota)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
                SQL,

            'event_officers' => <<<'SQL'
                CREATE TABLE event_officers (
                    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    event_id INT UNSIGNED NOT NULL,
                    officer_id INT UNSIGNED NOT NULL,
                    assigned_by INT UNSIGNED NULL,
                    assigned_at DATETIME NOT NULL,
                    PRIMARY KEY (id),
                    UNIQUE KEY uq_event_officer (event_id, officer_id),
                    KEY idx_event_officers_officer (officer_id),
                    CONSTRAINT fk_event_officers_event FOREIGN KEY (event_id) REFERENCES events (id) ON DELETE CASCADE,
                    CONSTRAINT fk_event_officers_user FOREIGN KEY (officer_id) REFERENCES users (id) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
                SQL,

            'bookings' => <<<'SQL'
                CREATE TABLE bookings (
                    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    booking_code VARCHAR(30) NOT NULL,
                    user_id INT UNSIGNED NOT NULL,
                    event_id INT UNSIGNED NOT NULL,
                    customer_name VARCHAR(150) NOT NULL,
                    customer_email VARCHAR(191) NOT NULL,
                    customer_phone VARCHAR(30) NOT NULL,
                    booking_date DATETIME NOT NULL,
                    subtotal INT UNSIGNED NOT NULL,
                    admin_fee INT UNSIGNED NOT NULL DEFAULT 0,
                    discount INT UNSIGNED NOT NULL DEFAULT 0,
                    total_amount INT UNSIGNED NOT NULL,
                    status ENUM('Pending','Paid','Expired','Cancelled','Refunded') NOT NULL DEFAULT 'Pending',
                    expired_at DATETIME NOT NULL,
                    paid_at DATETIME NULL,
                    ticket_status ENUM('none','issued','failed') NOT NULL DEFAULT 'none',
                    created_at DATETIME NULL,
                    updated_at DATETIME NULL,
                    PRIMARY KEY (id),
                    UNIQUE KEY uq_bookings_code (booking_code),
                    KEY idx_bookings_user (user_id),
                    KEY idx_bookings_event_status (event_id, status),
                    KEY idx_bookings_status_expired (status, expired_at),
                    CONSTRAINT fk_bookings_user FOREIGN KEY (user_id) REFERENCES users (id) ON UPDATE CASCADE,
                    CONSTRAINT fk_bookings_event FOREIGN KEY (event_id) REFERENCES events (id) ON UPDATE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
                SQL,

            'booking_items' => <<<'SQL'
                CREATE TABLE booking_items (
                    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    booking_id INT UNSIGNED NOT NULL,
                    ticket_category_id INT UNSIGNED NOT NULL,
                    ticket_name VARCHAR(100) NOT NULL,
                    quantity INT UNSIGNED NOT NULL,
                    unit_price INT UNSIGNED NOT NULL,
                    subtotal INT UNSIGNED NOT NULL,
                    attendees JSON NOT NULL,
                    PRIMARY KEY (id),
                    KEY idx_booking_items_booking (booking_id),
                    KEY idx_booking_items_category (ticket_category_id),
                    CONSTRAINT fk_booking_items_booking FOREIGN KEY (booking_id) REFERENCES bookings (id) ON DELETE CASCADE,
                    CONSTRAINT fk_booking_items_category FOREIGN KEY (ticket_category_id) REFERENCES ticket_categories (id) ON UPDATE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
                SQL,

            'payments' => <<<'SQL'
                CREATE TABLE payments (
                    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    booking_id INT UNSIGNED NOT NULL,
                    payment_reference VARCHAR(50) NOT NULL COMMENT 'order_id yang dikirim ke gateway',
                    gateway VARCHAR(30) NOT NULL DEFAULT 'midtrans',
                    snap_token VARCHAR(100) NULL,
                    redirect_url VARCHAR(255) NULL,
                    payment_method VARCHAR(50) NULL,
                    gateway_transaction_id VARCHAR(100) NULL,
                    amount INT UNSIGNED NOT NULL,
                    payment_status ENUM('pending','paid','failed','expired') NOT NULL DEFAULT 'pending',
                    paid_at DATETIME NULL,
                    created_at DATETIME NULL,
                    updated_at DATETIME NULL,
                    PRIMARY KEY (id),
                    UNIQUE KEY uq_payments_reference (payment_reference),
                    KEY idx_payments_booking (booking_id),
                    KEY idx_payments_status (payment_status),
                    CONSTRAINT fk_payments_booking FOREIGN KEY (booking_id) REFERENCES bookings (id) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
                SQL,

            'payment_logs' => <<<'SQL'
                CREATE TABLE payment_logs (
                    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    payment_id INT UNSIGNED NULL,
                    order_id VARCHAR(50) NULL,
                    source VARCHAR(20) NOT NULL COMMENT 'webhook, status-api, simulator',
                    gateway_event_id VARCHAR(100) NULL,
                    transaction_status VARCHAR(30) NULL,
                    gross_amount VARCHAR(30) NULL,
                    payload JSON NOT NULL,
                    signature_valid TINYINT(1) NOT NULL DEFAULT 0,
                    result VARCHAR(50) NOT NULL,
                    message VARCHAR(255) NULL,
                    processed_at DATETIME NOT NULL,
                    PRIMARY KEY (id),
                    KEY idx_payment_logs_payment (payment_id),
                    KEY idx_payment_logs_order (order_id),
                    CONSTRAINT fk_payment_logs_payment FOREIGN KEY (payment_id) REFERENCES payments (id) ON DELETE SET NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
                SQL,

            'payment_reviews' => <<<'SQL'
                CREATE TABLE payment_reviews (
                    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    booking_id INT UNSIGNED NOT NULL,
                    payment_id INT UNSIGNED NOT NULL,
                    reason VARCHAR(255) NOT NULL,
                    status ENUM('open','approved','refunded') NOT NULL DEFAULT 'open',
                    resolution_note VARCHAR(255) NULL,
                    resolved_by INT UNSIGNED NULL,
                    resolved_at DATETIME NULL,
                    created_at DATETIME NOT NULL,
                    PRIMARY KEY (id),
                    UNIQUE KEY uq_payment_reviews_payment (payment_id),
                    KEY idx_payment_reviews_status (status),
                    CONSTRAINT fk_payment_reviews_booking FOREIGN KEY (booking_id) REFERENCES bookings (id) ON DELETE CASCADE,
                    CONSTRAINT fk_payment_reviews_payment FOREIGN KEY (payment_id) REFERENCES payments (id) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
                SQL,

            'e_tickets' => <<<'SQL'
                CREATE TABLE e_tickets (
                    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    booking_id INT UNSIGNED NOT NULL,
                    booking_item_id INT UNSIGNED NOT NULL,
                    unit_no INT UNSIGNED NOT NULL COMMENT 'Urutan unit dalam item, mencegah duplikat saat penerbitan diulang',
                    event_id INT UNSIGNED NOT NULL,
                    ticket_category_id INT UNSIGNED NOT NULL,
                    ticket_code VARCHAR(30) NOT NULL,
                    attendee_name VARCHAR(150) NOT NULL,
                    attendee_email VARCHAR(191) NULL,
                    qr_token CHAR(40) NOT NULL,
                    status ENUM('Valid','Used','Cancelled') NOT NULL DEFAULT 'Valid',
                    issued_at DATETIME NOT NULL,
                    used_at DATETIME NULL,
                    PRIMARY KEY (id),
                    UNIQUE KEY uq_e_tickets_unit (booking_item_id, unit_no),
                    UNIQUE KEY uq_e_tickets_code (ticket_code),
                    UNIQUE KEY uq_e_tickets_token (qr_token),
                    KEY idx_e_tickets_event_status (event_id, status),
                    KEY idx_e_tickets_booking (booking_id),
                    CONSTRAINT fk_e_tickets_booking FOREIGN KEY (booking_id) REFERENCES bookings (id) ON DELETE CASCADE,
                    CONSTRAINT fk_e_tickets_item FOREIGN KEY (booking_item_id) REFERENCES booking_items (id) ON DELETE CASCADE,
                    CONSTRAINT fk_e_tickets_event FOREIGN KEY (event_id) REFERENCES events (id) ON UPDATE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
                SQL,

            'check_ins' => <<<'SQL'
                CREATE TABLE check_ins (
                    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    e_ticket_id INT UNSIGNED NULL,
                    event_id INT UNSIGNED NOT NULL,
                    officer_id INT UNSIGNED NOT NULL,
                    checkin_time DATETIME NOT NULL,
                    status ENUM('accepted','rejected') NOT NULL,
                    reason VARCHAR(100) NULL,
                    scanned_value VARCHAR(100) NULL,
                    PRIMARY KEY (id),
                    KEY idx_check_ins_event (event_id, status),
                    KEY idx_check_ins_ticket (e_ticket_id),
                    CONSTRAINT fk_check_ins_ticket FOREIGN KEY (e_ticket_id) REFERENCES e_tickets (id) ON DELETE SET NULL,
                    CONSTRAINT fk_check_ins_event FOREIGN KEY (event_id) REFERENCES events (id) ON DELETE CASCADE,
                    CONSTRAINT fk_check_ins_officer FOREIGN KEY (officer_id) REFERENCES users (id) ON UPDATE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
                SQL,

            'activity_logs' => <<<'SQL'
                CREATE TABLE activity_logs (
                    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    user_id INT UNSIGNED NULL,
                    activity VARCHAR(60) NOT NULL,
                    description VARCHAR(255) NULL,
                    ip_address VARCHAR(45) NULL,
                    created_at DATETIME NOT NULL,
                    PRIMARY KEY (id),
                    KEY idx_activity_logs_user (user_id),
                    CONSTRAINT fk_activity_logs_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
                SQL,
        ];

        foreach ($tables as $sql) {
            $this->db->query($sql);
        }
    }

    public function down()
    {
        foreach ([
            'activity_logs', 'check_ins', 'e_tickets', 'payment_reviews', 'payment_logs',
            'payments', 'booking_items', 'bookings', 'event_officers', 'ticket_categories',
            'events', 'event_categories',
        ] as $table) {
            $this->forge->dropTable($table, true);
        }
    }
}
