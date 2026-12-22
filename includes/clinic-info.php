<?php
// Clinic facts used by the Species Guide, Health Plans and booking pages (one place to edit).
// These are SAMPLE values: change them to match the real clinic.
$CLINIC = [
    'open' => '09:00', 'close' => '18:00', 'slot_minutes' => 60,
    'days' => [1, 2, 3, 4, 5, 6],                                              // Monday to Saturday (date('N'): 1 = Monday, 7 = Sunday)
    'services' => ['Vaccination' => 60, 'Check-Up' => 45, 'Grooming' => 80],   // RM per visit
    'plan_includes' => ['Check-Up' => 2, 'Vaccination' => 1, 'Grooming' => 2], // visits per year in a health plan
    'plan_discount' => 0.20,                                                   // a plan costs 20% less than paying per visit
    'sizes' => ['Small' => 1.0, 'Medium' => 1.2, 'Large' => 1.5],
    'species' => [
        'Cat'    => ['factor' => 1.0, 'weights' => ['under 3.5 kg', '3.5 to 5.5 kg', 'over 5.5 kg'],
                     'first_vaccine' => 'Core vaccine (F3) at 8 to 9 weeks', 'schedule' => 'Booster 4 weeks later, then every year'],
        'Dog'    => ['factor' => 1.2, 'weights' => ['under 10 kg', '10 to 25 kg', 'over 25 kg'],
                     'first_vaccine' => 'Core vaccine (DHPP) at 6 to 8 weeks', 'schedule' => 'Boosters every 3 to 4 weeks until 16 weeks, then every year'],
        'Rabbit' => ['factor' => 0.9, 'weights' => ['under 1.5 kg', '1.5 to 3 kg', 'over 3 kg'],
                     'first_vaccine' => 'Myxomatosis and RHD vaccines from 5 weeks', 'schedule' => 'Booster every year'],
        'Bird'   => ['factor' => 0.8, 'weights' => ['under 50 g', '50 to 300 g', 'over 300 g'],
                     'first_vaccine' => 'No routine vaccine for most pet birds. First health check at 6 to 8 weeks', 'schedule' => 'Check-up every year'],
    ],
];

// monthly price, pay-per-visit cost and yearly saving for one animal and size
function planFigures(string $species, string $size): array {
    global $CLINIC;
    $base = 0;
    foreach ($CLINIC['plan_includes'] as $svc => $n) { $base += $CLINIC['services'][$svc] * $n; }
    $payg = $base * $CLINIC['sizes'][$size] * $CLINIC['species'][$species]['factor'];
    $monthly = (int)ceil($payg * (1 - $CLINIC['plan_discount']) / 12);
    return ['monthly' => $monthly, 'payg' => (int)round($payg), 'saving' => (int)round($payg - $monthly * 12)];
}
