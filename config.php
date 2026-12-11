<?php
// access codes needed to sign up as Admin (Customers need none)
// give each code only to people who should have that role, and change them before going live
$signupCodes = [
    "Admin" => "admin-change-me",
];

// the account that sends verification emails (see includes/mailer.php)
// for Gmail: turn on 2-Step Verification, then make an "App password" at https://myaccount.google.com/apppasswords
// and paste its 16 letters into 'password' (not your normal Gmail password)
// while 'username' is empty, no email is sent: the link is written to logs/mail.log and shown on screen instead
// keep real passwords out of git: don't commit this file once they are filled in
$mailSettings = [
    "host"      => "smtp.gmail.com",
    "port"      => 587,
    "username"  => "",              // the sending address, e.g. petsense.noreply@gmail.com
    "password"  => "",              // its app password
    "fromName"  => "PetSense",
];

// the site's address, used to build links in emails
$siteUrl = "http://localhost/PetSense-Web";
?>
