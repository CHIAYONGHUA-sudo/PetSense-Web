<?php
// per-position staff IDs: each position counts on its own, e.g. DOC-01, DOC-02, RSP-01
// prefixes come from $staffCodePrefixes in config.php
require_once __DIR__ . '/../config.php';

// "Receptionist" -> "RSP", "Nurse" -> "NUR"
function staffCodePrefix($position) {
    global $staffCodePrefixes;
    foreach ($staffCodePrefixes as $name => $prefix) {
        if (strcasecmp($name, trim($position)) == 0) {
            return $prefix;
        }
    }
    $letters = strtoupper(preg_replace('/[^A-Za-z]/', '', $position));
    return str_pad(substr($letters, 0, 3), 3, 'X');
}

// gives the staff member a new code for their position, e.g. RSP-03
function assignStaffCode($conn, $staffId, $position) {
    $prefix = staffCodePrefix($position);

    // highest number already used by this prefix
    $stmt = $conn->prepare("SELECT MAX(CAST(SUBSTRING(staff_code, 5) AS UNSIGNED)) FROM Staffs WHERE staff_code LIKE CONCAT(?, '-%')");
    $stmt->bind_param("s", $prefix);
    $stmt->execute();
    $max = (int) $stmt->get_result()->fetch_row()[0];
    $stmt->close();

    // doctors in the Doctors table already use DOC-<doctor_id>
    if ($prefix == 'DOC') {
        $max = max($max, (int) $conn->query("SELECT MAX(doctor_id) FROM Doctors")->fetch_row()[0]);
    }

    $code = sprintf('%s-%02d', $prefix, $max + 1);
    $stmt = $conn->prepare("UPDATE Staffs SET staff_code = ? WHERE staff_id = ?");
    $stmt->bind_param("si", $code, $staffId);
    $stmt->execute();
    $stmt->close();
    return $code;
}

// fills in codes for staff saved before codes existed, oldest first
function fillMissingStaffCodes($conn) {
    $rows = $conn->query("SELECT staff_id, staff_position FROM Staffs WHERE staff_code IS NULL ORDER BY staff_id")->fetch_all(MYSQLI_ASSOC);
    foreach ($rows as $row) {
        assignStaffCode($conn, $row['staff_id'], $row['staff_position']);
    }
}
