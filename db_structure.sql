CREATE DATABASE IF NOT EXISTS coastal_villa_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE coastal_villa_db;

CREATE TABLE users (
    user_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    contact_number VARCHAR(30) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('guest', 'admin') NOT NULL DEFAULT 'guest',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX users_role_created (role, created_at)
) ENGINE = InnoDB;

CREATE TABLE rooms (
    room_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    room_name VARCHAR(120) NOT NULL,
    room_type ENUM('Deluxe', 'Suite', 'Family', 'Studio') NOT NULL,
    description TEXT NOT NULL,
    facilities TEXT NOT NULL,
    price_per_night DECIMAL(10, 2) UNSIGNED NOT NULL,
    max_guests TINYINT UNSIGNED NOT NULL DEFAULT 2,
    image_path VARCHAR(255) NOT NULL DEFAULT 'images/room-placeholder.svg',
    active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX rooms_active_type_price (active, room_type, price_per_night)
) ENGINE = InnoDB;

CREATE TABLE seasonal_discounts (
    discount_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    percentage DECIMAL(5, 2) UNSIGNED NOT NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    CHECK (percentage <= 100),
    CHECK (end_date >= start_date),
    INDEX discount_dates_active (active, start_date, end_date)
) ENGINE = InnoDB;

CREATE TABLE bookings (
    booking_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    room_id INT UNSIGNED NOT NULL,
    guest_name VARCHAR(120) NOT NULL,
    guest_email VARCHAR(190) NOT NULL,
    guest_contact VARCHAR(30) NOT NULL,
    guests_count TINYINT UNSIGNED NOT NULL,
    special_requests VARCHAR(1000) NULL,
    check_in DATE NOT NULL,
    check_out DATE NOT NULL,
    nights SMALLINT UNSIGNED NOT NULL,
    subtotal DECIMAL(10, 2) UNSIGNED NOT NULL,
    discount_amount DECIMAL(10, 2) UNSIGNED NOT NULL DEFAULT 0,
    total_amount DECIMAL(10, 2) UNSIGNED NOT NULL,
    discount_id INT UNSIGNED NULL,
    booking_status ENUM('Pending', 'Confirmed', 'Cancelled') NOT NULL DEFAULT 'Pending',
    booking_date TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT bookings_user_fk FOREIGN KEY (user_id) REFERENCES users (user_id) ON DELETE CASCADE,
    CONSTRAINT bookings_room_fk FOREIGN KEY (room_id) REFERENCES rooms (room_id) ON DELETE RESTRICT,
    CONSTRAINT bookings_discount_fk FOREIGN KEY (discount_id) REFERENCES seasonal_discounts (discount_id) ON DELETE SET NULL,
    INDEX booking_room_dates_status (room_id, booking_status, check_in, check_out),
    INDEX booking_user_date (user_id, booking_date),
    INDEX booking_status_date (booking_status, booking_date)
) ENGINE = InnoDB;

CREATE TABLE reviews (
    review_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    booking_id INT UNSIGNED NOT NULL UNIQUE,
    rating TINYINT UNSIGNED NOT NULL,
    review_text VARCHAR(1000) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT reviews_rating_check CHECK (rating BETWEEN 1 AND 5),
    CONSTRAINT reviews_user_fk FOREIGN KEY (user_id) REFERENCES users (user_id) ON DELETE CASCADE,
    CONSTRAINT reviews_booking_fk FOREIGN KEY (booking_id) REFERENCES bookings (booking_id) ON DELETE CASCADE,
    INDEX reviews_created (created_at)
) ENGINE = InnoDB;

-- No accounts or personal booking/review records are distributed.


INSERT INTO
    rooms (
        room_name,
        room_type,
        description,
        facilities,
        price_per_night,
        max_guests,
        image_path
    )
VALUES
    (
        'Ocean View Deluxe',
        'Deluxe',
        'Wake to the sound of the Indian Ocean in this airy room with a private balcony.',
        'King bed, Ocean view, Balcony, Wi-Fi, Air conditioning, Ensuite bathroom',
        18500,
        2,
        'images/ocean-view.svg'
    ),
    (
        'Palm Garden Suite',
        'Suite',
        'A calm, generous suite wrapped in tropical greenery, with space to slow down.',
        'Queen bed, Garden terrace, Wi-Fi, Air conditioning, Ensuite bathroom, Tea station',
        14500,
        3,
        'images/garden-suite.svg'
    ),
    (
        'Coastal Family Room',
        'Family',
        'A bright, flexible room for families and small groups travelling together.',
        'Two queen beds, Sitting area, Wi-Fi, Air conditioning, Ensuite bathroom',
        22000,
        4,
        'images/family-room.svg'
    ),
    (
        'Sunset Studio',
        'Studio',
        'A warm minimalist hideaway with a kitchenette and private patio.',
        'Queen bed, Kitchenette, Wi-Fi, Air conditioning, Private patio',
        12500,
        2,
        'images/sunset-studio.svg'
    );

INSERT INTO
    seasonal_discounts (name, start_date, end_date, percentage, active)
VALUES
    (
        'Southern Coast Early Summer',
        '2026-11-01',
        '2027-02-28',
        10.00,
        1
    ),
    (
        'New Year by the Sea',
        '2026-12-20',
        '2027-01-10',
        15.00,
        1
    );
