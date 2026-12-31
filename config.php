<?php
// access codes for Admin sign-up, change before going live
$signupCodes = [
    "Admin" => "admin-change-me",
];

// sender for verification emails
// Gmail: enable 2-Step Verification and use an app password (https://myaccount.google.com/apppasswords)
// empty username = test mode: the link goes to logs/mail.log and the screen
// don't commit real passwords
$mailSettings = [
    "host"      => "smtp.gmail.com",
    "port"      => 587,
    "username"  => "",              // e.g. petsense.noreply@gmail.com
    "password"  => "",              // app password
    "fromName"  => "PetSense",
];

// positions suggested on the Add/Edit Staff form (any other can be typed), add new ones here
// Doctor is special: it asks for a specialization and licence no., and customers can book them
$staffPositions = ["Receptionist", "Doctor", "Nurse", "Groomer", "Vet Assistant"];

// staff ID prefix per position, e.g. RSP-001; positions not listed use their first 3 letters
$staffCodePrefixes = [
    "Doctor"       => "DOC",
    "Receptionist" => "RSP",
];

// shown on support/contact.php; placeholders, change to the clinic's real details
$supportContact = [
    "email"   => "support@petsense.com",
    "phone"   => "+60 17-247 3232",
    "address" => "Cyber Jaya, Malaysia",
    "hours"   => [
        "Monday – Friday" => "9:00 am – 6:00 pm",
        "Saturday"        => "9:00 am – 1:00 pm",
        "Sunday & public holidays" => "Closed",
    ],
];

// base URL for email links
$siteUrl = "http://localhost/PetSense-Web";
?>
