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
    user_password   VARCHAR(255) NOT NULL,
    user_role       ENUM('Customer', 'Doctor', 'Staff', 'Admin') NOT NULL DEFAULT 'Customer',
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    -- sign-up sets these to FALSE; accounts made by an admin, or that existed before, count as verified and approved
    user_emailVerified  BOOLEAN NOT NULL DEFAULT TRUE,  -- clicked the link in the verification email
    user_approved       BOOLEAN NOT NULL DEFAULT TRUE,  -- Admin sign-ups wait for an existing admin to approve them
    user_verifyToken    CHAR(64) NULL,                  -- SHA-256 of the emailed link's token, never the token itself
    user_verifyExpires  DATETIME NULL
);

-- adds the verification columns to databases made before they existed (existing accounts stay usable)
ALTER TABLE Users
    ADD COLUMN IF NOT EXISTS user_emailVerified BOOLEAN NOT NULL DEFAULT TRUE,
    ADD COLUMN IF NOT EXISTS user_approved BOOLEAN NOT NULL DEFAULT TRUE,
    ADD COLUMN IF NOT EXISTS user_verifyToken CHAR(64) NULL,
    ADD COLUMN IF NOT EXISTS user_verifyExpires DATETIME NULL;

-- profile picture: file name inside uploads/avatars/, NULL = none (set on user/settings.php)
ALTER TABLE Users ADD COLUMN IF NOT EXISTS user_avatar VARCHAR(40) NULL;

CREATE TABLE IF NOT EXISTS Customers (
    customer_id     INT AUTO_INCREMENT PRIMARY KEY,
    user_id         INT NOT NULL UNIQUE,     -- one customer profile per user
    cust_fullName   VARCHAR(100) NOT NULL,
    cust_phoneNo    VARCHAR(20)  NOT NULL,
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
    staff_phoneNo   VARCHAR(20)  NULL,
    staff_code      VARCHAR(12)  NULL UNIQUE, -- per-position ID, e.g. RSP-001 (hex); set by includes/staff-codes.php
    FOREIGN KEY (user_id) REFERENCES Users(user_id) ON DELETE CASCADE
);

ALTER TABLE Staffs ADD COLUMN IF NOT EXISTS staff_phoneNo VARCHAR(20) NULL AFTER staff_position;
ALTER TABLE Staffs ADD COLUMN IF NOT EXISTS staff_code VARCHAR(12) NULL UNIQUE AFTER staff_phoneNo;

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
    appt_medicineNotes  TEXT NULL,            -- medicine note
    FOREIGN KEY (pet_id)    REFERENCES Pets(pet_id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES Doctors(doctor_id),
    FOREIGN KEY (staff_id)  REFERENCES Staffs(staff_id) ON DELETE SET NULL
);

ALTER TABLE Appointments
ADD COLUMN IF NOT EXISTS appt_medicineNotes TEXT NULL AFTER appt_pickUpTime;

CREATE TABLE IF NOT EXISTS Payments (
    payment_id      INT AUTO_INCREMENT PRIMARY KEY,
    appt_id         INT NOT NULL UNIQUE,     -- one payment per appointment
    cost            DECIMAL(10, 2) NOT NULL, -- the fee, exact money values, e.g. 85.50
    paid_amount     DECIMAL(10, 2) NOT NULL DEFAULT 0, -- how much of the fee has been paid so far
    payment_date    DATETIME NULL,           -- set when paid
    payment_status  ENUM('Pending', 'Complete', 'Failed', 'Refunded') NOT NULL DEFAULT 'Pending',
    FOREIGN KEY (appt_id) REFERENCES Appointments(appt_id)
);

-- updates Payments made before paid_amount and the Pending/Complete/Failed statuses existed
-- (Unpaid becomes Pending, Paid becomes Complete); safe to run again
ALTER TABLE Payments ADD COLUMN IF NOT EXISTS paid_amount DECIMAL(10, 2) NOT NULL DEFAULT 0 AFTER cost;
ALTER TABLE Payments MODIFY payment_status ENUM('Unpaid', 'Paid', 'Pending', 'Complete', 'Failed', 'Refunded') NOT NULL DEFAULT 'Pending';
UPDATE Payments SET payment_status = 'Pending' WHERE payment_status = 'Unpaid';
UPDATE Payments SET payment_status = 'Complete', paid_amount = cost WHERE payment_status = 'Paid';
ALTER TABLE Payments MODIFY payment_status ENUM('Pending', 'Complete', 'Failed', 'Refunded') NOT NULL DEFAULT 'Pending';

CREATE TABLE IF NOT EXISTS Notifications (
    notif_id        INT AUTO_INCREMENT PRIMARY KEY,
    user_id         INT NOT NULL,            -- a user can get many notifications
    notif_message   VARCHAR(255) NOT NULL,
    notif_isRead    BOOLEAN NOT NULL DEFAULT FALSE,
    notif_sentAt    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES Users(user_id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS StaffLeaves (
    leave_id        INT AUTO_INCREMENT PRIMARY KEY,
    user_id         INT NOT NULL,
    leave_type      ENUM('EL', 'AL') NOT NULL, -- EL: emergency leave, AL: annual leave
    leave_start     DATE NOT NULL,
    leave_end       DATE NOT NULL,           -- last day of leave, same as leave_start for one day
    FOREIGN KEY (user_id) REFERENCES Users(user_id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS StaffOvertimes (
    ot_id           INT AUTO_INCREMENT PRIMARY KEY,
    user_id         INT NOT NULL,            -- the doctor or staff member who worked overtime
    ot_date         DATE NOT NULL,
    ot_hours        DECIMAL(4, 1) NOT NULL,
    FOREIGN KEY (user_id) REFERENCES Users(user_id) ON DELETE CASCADE
);

-- staff profiles saved with "Draft Staff Profile", not yet made into accounts
-- every field can be blank, and there is no password: that is typed when the profile is created
CREATE TABLE IF NOT EXISTS StaffDrafts (
    draft_id        INT AUTO_INCREMENT PRIMARY KEY,
    draft_fullName  VARCHAR(100) NULL,
    draft_phoneNo   VARCHAR(20)  NULL,
    draft_position  VARCHAR(100) NULL,
    draft_email     VARCHAR(100) NULL,
    draft_username  VARCHAR(50)  NULL,
    draft_savedAt   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Test accounts (password for all: password)
-- Remove before going live
INSERT IGNORE INTO Users (username, user_email, user_password, user_role) VALUES
('admin',  'admin@petsense.test',    '$2y$12$miB18fDVLXXlkErgNuheE.U//NIrAeX5OlasjDX9ADb7Z0XBifid2', 'Admin'),
('staff',  'staff@petsense.test',    '$2y$12$miB18fDVLXXlkErgNuheE.U//NIrAeX5OlasjDX9ADb7Z0XBifid2', 'Staff'),
('user',   'customer@petsense.test', '$2y$12$miB18fDVLXXlkErgNuheE.U//NIrAeX5OlasjDX9ADb7Z0XBifid2', 'Customer'),
('doctor', 'doctor@petsense.test',   '$2y$12$miB18fDVLXXlkErgNuheE.U//NIrAeX5OlasjDX9ADb7Z0XBifid2', 'Doctor');

-- profiles for the test staff, doctor and customer
INSERT IGNORE INTO Customers (user_id, cust_fullName, cust_phoneNo, cust_address)
SELECT user_id, 'Casey Customer', '012-345 6789', '12 Jalan Test, Kuala Lumpur' FROM Users WHERE username = 'user';
INSERT IGNORE INTO Staffs (user_id, staff_fullName, staff_position)
SELECT user_id, 'Sam Staff', 'Receptionist' FROM Users WHERE username = 'staff';
INSERT IGNORE INTO Doctors (user_id, doctor_fullName, doctor_specialization, doctor_licenseNo)
SELECT user_id, 'Dana Doctor', 'General Practice', 'VET-0001' FROM Users WHERE username = 'doctor';

INSERT INTO Users (username, user_email, user_password, user_role)
VALUES ('cust1', 'cust1@test.com', '$2y$12$miB18fDVLXXlkErgNuheE.U//NIrAeX5OlasjDX9ADb7Z0XBifid2', 'Customer');

INSERT INTO Customers (user_id, cust_fullName, cust_phoneNo, cust_address)
SELECT user_id, 'Ali Customer', '0123456789', 'Somewhere' FROM Users WHERE username = 'cust1';

-- test leave (staff on AL from the day the schema is imported) and overtime (doctor, yesterday)
-- NOT EXISTS stops duplicates when the file is imported again
INSERT INTO StaffLeaves (user_id, leave_type, leave_start, leave_end)
SELECT user_id, 'AL', CURDATE(), CURDATE() + INTERVAL 2 DAY FROM Users
WHERE username = 'staff' AND NOT EXISTS (SELECT 1 FROM StaffLeaves);
INSERT INTO StaffOvertimes (user_id, ot_date, ot_hours)
SELECT user_id, CURDATE() - INTERVAL 1 DAY, 3.5 FROM Users
WHERE username = 'doctor' AND NOT EXISTS (SELECT 1 FROM StaffOvertimes);

-- test pet, appointments and payments for the payment sheet (one complete, one part-paid, one failed)
INSERT INTO Pets (customer_id, pet_name, pet_type, pet_breed)
SELECT c.customer_id, 'Milo', 'Cat', 'Domestic Shorthair' FROM Customers c JOIN Users u USING (user_id)
WHERE u.username = 'user' AND NOT EXISTS (SELECT 1 FROM Pets);
INSERT INTO Appointments (pet_id, doctor_id, appt_date, appt_serviceType, appt_status)
SELECT p.pet_id, d.doctor_id, x.appt_date, x.service, x.status
FROM Pets p
JOIN Doctors d ON d.doctor_id = (SELECT MIN(doctor_id) FROM Doctors)
JOIN (SELECT CURDATE() - INTERVAL 20 DAY AS appt_date, 'Vaccination' AS service, 'Completed' AS status
      UNION ALL SELECT CURDATE() - INTERVAL 6 DAY, 'Check-Up', 'Completed'
      UNION ALL SELECT CURDATE() - INTERVAL 2 DAY, 'Grooming', 'Completed') x
WHERE p.pet_id = (SELECT MIN(pet_id) FROM Pets) AND NOT EXISTS (SELECT 1 FROM Appointments);
INSERT INTO Payments (appt_id, cost, paid_amount, payment_date, payment_status)
SELECT a.appt_id,
       CASE a.appt_serviceType WHEN 'Vaccination' THEN 85.50 WHEN 'Check-Up' THEN 60.00 ELSE 45.00 END,
       CASE a.appt_serviceType WHEN 'Vaccination' THEN 85.50 WHEN 'Check-Up' THEN 30.00 ELSE 0 END,
       CASE a.appt_serviceType WHEN 'Grooming' THEN NULL ELSE a.appt_date END,
       CASE a.appt_serviceType WHEN 'Vaccination' THEN 'Complete' WHEN 'Check-Up' THEN 'Pending' ELSE 'Failed' END
FROM Appointments a WHERE NOT EXISTS (SELECT 1 FROM Payments);
