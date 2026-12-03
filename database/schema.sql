-- PetSense database schema
-- Import once via phpMyAdmin (Import tab) or:
--   I:\xampp\mysql\bin\mysql -u root < database\schema.sql
-- Tables are created parent-first so foreign keys resolve.

CREATE DATABASE IF NOT EXISTS petsense_db;
USE petsense_db;

CREATE TABLE IF NOT EXISTS Users (
    user_id         INT AUTO_INCREMENT PRIMARY KEY,
    username        VARCHAR(50)  NOT NULL UNIQUE,
    user_email      VARCHAR(100) NOT NULL UNIQUE,
    user_password   VARCHAR(255) NOT NULL,   -- password_hash() output, never plain text
    user_role       ENUM('Customer', 'Doctor', 'Staff', 'Admin') NOT NULL DEFAULT 'Customer',
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS Customers (
    customer_id     INT AUTO_INCREMENT PRIMARY KEY,
    user_id         INT NOT NULL UNIQUE,     -- one customer profile per user
    cust_fullName   VARCHAR(100) NOT NULL,
    cust_phoneNo    VARCHAR(20)  NOT NULL,   -- text, so leading zeros and "+60" are kept
    cust_address    VARCHAR(200) NOT NULL,
    FOREIGN KEY (user_id) REFERENCES Users(user_id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS Doctors (
    doctor_id               INT AUTO_INCREMENT PRIMARY KEY,
    user_id                 INT NOT NULL UNIQUE,
    doctor_fullName         VARCHAR(100) NOT NULL,
    doctor_specialization   VARCHAR(100) NOT NULL,
    doctor_licenseNo        VARCHAR(50)  NOT NULL UNIQUE,
    FOREIGN KEY (user_id) REFERENCES Users(user_id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS Staffs (
    staff_id        INT AUTO_INCREMENT PRIMARY KEY,
    user_id         INT NOT NULL UNIQUE,
    staff_fullName  VARCHAR(100) NOT NULL,
    staff_position  VARCHAR(100) NOT NULL,
    FOREIGN KEY (user_id) REFERENCES Users(user_id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS Pets (
    pet_id              INT AUTO_INCREMENT PRIMARY KEY,
    customer_id         INT NOT NULL,        -- a customer can own many pets
    pet_name            VARCHAR(100) NOT NULL,
    pet_type            VARCHAR(50)  NOT NULL,
    pet_breed           VARCHAR(100) NULL,
    pet_medicalNotes    TEXT NULL,
    FOREIGN KEY (customer_id) REFERENCES Customers(customer_id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS Appointments (
    appt_id             INT AUTO_INCREMENT PRIMARY KEY,
    pet_id              INT NOT NULL,        -- owner is found through Pets.customer_id
    doctor_id           INT NOT NULL,
    staff_id            INT NULL,            -- staff member who handled the booking, if any
    appt_date           DATETIME NOT NULL,
    appt_serviceType    ENUM('Vaccination', 'Check-Up', 'Grooming') NOT NULL,
    appt_status         ENUM('Pending', 'Confirmed', 'Completed', 'Cancelled') NOT NULL DEFAULT 'Pending',
    appt_pickUpTime     DATETIME NULL,       -- filled in once known
    FOREIGN KEY (pet_id)    REFERENCES Pets(pet_id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES Doctors(doctor_id),
    FOREIGN KEY (staff_id)  REFERENCES Staffs(staff_id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS Payments (
    payment_id      INT AUTO_INCREMENT PRIMARY KEY,
    appt_id         INT NOT NULL UNIQUE,     -- one payment per appointment
    cost            DECIMAL(10, 2) NOT NULL, -- exact money values, e.g. 85.50
    payment_date    DATETIME NULL,           -- set when paid
    payment_status  ENUM('Unpaid', 'Paid', 'Refunded') NOT NULL DEFAULT 'Unpaid',
    FOREIGN KEY (appt_id) REFERENCES Appointments(appt_id)
);

CREATE TABLE IF NOT EXISTS Notifications (
    notif_id        INT AUTO_INCREMENT PRIMARY KEY,
    user_id         INT NOT NULL,            -- a user can get many notifications
    notif_message   VARCHAR(255) NOT NULL,
    notif_isRead    BOOLEAN NOT NULL DEFAULT FALSE,
    notif_sentAt    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES Users(user_id) ON DELETE CASCADE
);

-- Test accounts (password for all: password)
-- Remove before going live
INSERT IGNORE INTO Users (username, user_email, user_password, user_role) VALUES
('admin', 'admin@petsense.test',    '$2y$12$miB18fDVLXXlkErgNuheE.U//NIrAeX5OlasjDX9ADb7Z0XBifid2', 'Admin'),
('staff', 'staff@petsense.test',    '$2y$12$miB18fDVLXXlkErgNuheE.U//NIrAeX5OlasjDX9ADb7Z0XBifid2', 'Staff'),
('user',  'customer@petsense.test', '$2y$12$miB18fDVLXXlkErgNuheE.U//NIrAeX5OlasjDX9ADb7Z0XBifid2', 'Customer');
