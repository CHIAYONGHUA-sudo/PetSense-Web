<?php
// per-position staff IDs: each position counts on its own, e.g. DOC-001, DOC-002, RSP-001 (hex, see id-codes.php)
// prefixes come from $staffCodePrefixes in config.php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/id-codes.php';

// suggestions for Position: the ones in config.php, then any others staff already have
function staffPositions($conn) {
    global $staffPositions;
    $positions = $staffPositions;
    $used = $conn->query("SELECT DISTINCT staff_position FROM Staffs ORDER BY staff_position")->fetch_all();
    foreach (array_column($used, 0) as $position) {
        if (!in_array(strtolower($position), array_map('strtolower', $positions), true)) {
            $positions[] = $position;
        }
    }
    return $positions;
}

// doctors are kept in the Doctors table, everyone else in Staffs
function isDoctorPosition($position) {
    return strcasecmp(trim($position), 'Doctor') == 0;
}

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

// gives the staff member a new code for their position, e.g. RSP-003
function assignStaffCode($conn, $staffId, $position) {
    $prefix = staffCodePrefix($position);

    // highest number already used by this prefix
    $stmt = $conn->prepare("SELECT MAX(CAST(CONV(SUBSTRING(staff_code, 5), 16, 10) AS UNSIGNED)) FROM Staffs WHERE staff_code LIKE CONCAT(?, '-%')");
    $stmt->bind_param("s", $prefix);
    $stmt->execute();
    $max = (int) $stmt->get_result()->fetch_row()[0];
    $stmt->close();

    // doctors in the Doctors table already use DOC-<doctor_id>
    if ($prefix == 'DOC') {
        $max = max($max, (int) $conn->query("SELECT MAX(doctor_id) FROM Doctors")->fetch_row()[0]);
    }

    $code = idCode($prefix, $max + 1);
    $stmt = $conn->prepare("UPDATE Staffs SET staff_code = ? WHERE staff_id = ?");
    $stmt->bind_param("si", $code, $staffId);
    $stmt->execute();
    $stmt->close();
    return $code;
}

// fills in codes for staff saved before codes existed, oldest first
function fillMissingStaffCodes($conn) {
    // codes from before the IDs were hex had 2 decimal digits: RSP-01 -> RSP-001, RSP-10 -> RSP-00A
    $conn->query("UPDATE Staffs SET staff_code = CONCAT(LEFT(staff_code, 4), LPAD(HEX(CAST(SUBSTRING(staff_code, 5) AS UNSIGNED)), 3, '0'))
                  WHERE staff_code REGEXP '^[A-Z]{3}-[0-9]{2}$'");

    $rows = $conn->query("SELECT staff_id, staff_position FROM Staffs WHERE staff_code IS NULL ORDER BY staff_id")->fetch_all(MYSQLI_ASSOC);
    foreach ($rows as $row) {
        assignStaffCode($conn, $row['staff_id'], $row['staff_position']);
    }
}
