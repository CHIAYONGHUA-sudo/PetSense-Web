-- OPTIONAL test data for the customer side. Import after database/schema.sql.
-- The schema's test customer ("user") has no Customers profile, so the customer pages would show nothing for it.
-- This gives it a profile, two pets, two forms, one fee and one notification. Safe to import twice.
USE petsense_db;

INSERT IGNORE INTO Customers (user_id, cust_fullName, cust_phoneNo, cust_address)
SELECT user_id, 'Test Customer', '012-3456789', 'Cyberjaya, Selangor' FROM Users WHERE username = 'user';

INSERT INTO Pets (customer_id, pet_name, pet_type, pet_breed)
SELECT c.customer_id, x.n, x.t, x.b
FROM Customers c JOIN Users u ON u.user_id = c.user_id
JOIN (SELECT 'Comot' n, 'Cat' t, 'Domestic shorthair' b UNION ALL SELECT 'Pandan', 'Dog', 'Beagle') x
WHERE u.username = 'user' AND NOT EXISTS (SELECT 1 FROM Pets WHERE customer_id = c.customer_id);

INSERT INTO Appointments (pet_id, doctor_id, appt_date, appt_serviceType, appt_status, appt_pickUpTime)
SELECT p.pet_id, (SELECT MIN(doctor_id) FROM Doctors),
       DATE_ADD(NOW(), INTERVAL IF(p.pet_name = 'Comot', 1, 3) DAY),
       IF(p.pet_name = 'Comot', 'Vaccination', 'Check-Up'),
       IF(p.pet_name = 'Comot', 'Confirmed', 'Pending'),
       IF(p.pet_name = 'Comot', DATE_ADD(NOW(), INTERVAL 28 HOUR), NULL)
FROM Pets p JOIN Customers c ON c.customer_id = p.customer_id JOIN Users u ON u.user_id = c.user_id
WHERE u.username = 'user' AND NOT EXISTS (SELECT 1 FROM Appointments a WHERE a.pet_id = p.pet_id);

INSERT IGNORE INTO Payments (appt_id, cost, payment_status)
SELECT a.appt_id, 102.50, 'Unpaid'
FROM Appointments a JOIN Pets p ON p.pet_id = a.pet_id JOIN Customers c ON c.customer_id = p.customer_id JOIN Users u ON u.user_id = c.user_id
WHERE u.username = 'user' AND p.pet_name = 'Comot' LIMIT 1;

INSERT INTO Notifications (user_id, notif_message)
SELECT user_id, 'Your Vaccination form for Comot was confirmed.' FROM Users
WHERE username = 'user' AND NOT EXISTS (SELECT 1 FROM Notifications n WHERE n.user_id = Users.user_id);
