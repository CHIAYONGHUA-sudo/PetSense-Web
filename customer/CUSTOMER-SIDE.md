# Customer side: what was added

No existing table or column was changed. Everything uses the tables already in `database/schema.sql`
(Users, Customers, Pets, Appointments, Payments, Notifications, Doctors) and the existing helpers
(`includes/auth.php`, `includes/popup.php`, `includes/customer-nav.php`, `css/style.css`).

## New files
| File | What it does |
|---|---|
| `includes/customer-common.php` | Shared helpers: CSRF token, `currentIds()` (finds the customer from the login), `rows()` query helper, status badges |
| `includes/customer-head.php`, `includes/customer-foot.php` | Page top (head + nav) and bottom (pop-up + script) so each customer page stays short |
| `css/customer.css` | Customer-page styles, kept separate so `css/style.css` is untouched |
| `pets/save-pet.php` | Saves a new pet (blocks guests, checks CSRF) |
| `form/save-form.php` | Saves a booking as a Pending appointment and adds a notification |
| `form/cancel-form.php` | Cancels the customer's own form, only while Pending |
| `database/customer-test-data.sql` | Optional test data (profile, pets, forms, fee, notification) for the `user` test account |

## Files that were empty and are now filled in
`pets/register-pet.php`, `pets/overview.php`, `form/submit.php`, `form/overview.php`, `support/faq.php`, `support/contact.php`

## Existing file that was changed
`customer/dashboard.php`: was only a welcome line. Now shows active forms, completed visits, fees due, upcoming visits and notifications.

## Not done yet
`user/settings.php` (still empty), `view/view-customer.php` (still empty)

## To test
1. Import `database/schema.sql`, then `database/customer-test-data.sql`.
2. Log in as `user` / `password`, or sign up as a Customer.
3. Register a pet, submit a form, cancel it while Pending.
Staff pages should update `Appointments.appt_status`, `appt_pickUpTime` and add a `Payments` row for the customer to see changes.
