<?php
session_start();
require_once __DIR__ . '/../includes/staff-page-nav.php'; // admins see the admin nav bar

// staff and admins only (both reach this from the appointments page)
$role = $_SESSION['user_role'] ?? '';
if (!in_array($role, ['Staff', 'Admin'], true)) {
    header("Location: ../index.php");
    exit();
}

// token so the save can't be triggered from another site
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

// Back (and saving) return to the page the user came from, e.g. the appointments list for that date
require '../includes/back-link.php';
$backLink = backUrl($role == 'Admin' ? '../admin/dashboard.php' : 'dashboard.php');

$conn = new mysqli("localhost", "root", "", "petsense_db");
$appt_id = isset($_GET['appt_id']) ? (int)$_GET['appt_id'] : 0;

$stmt = $conn->prepare("SELECT a.appt_id, p.pet_name, a.appt_status, a.appt_medicineNotes
                        FROM Appointments a
                        JOIN Pets p ON a.pet_id = p.pet_id
                        WHERE a.appt_id = ?");
$stmt->bind_param("i", $appt_id);
$stmt->execute();
$pet = $stmt->get_result()->fetch_assoc();

// no such appointment: nothing to edit
if (!$pet) {
    header("Location: $backLink");
    exit();
}

$pet_name = $pet ? $pet['pet_name'] : "Unknown";
$current_status = $pet ? $pet['appt_status'] : "Pending";
$current_notes = $pet ? ($pet['appt_medicineNotes'] ?? '') : '';
?>
<!DOCTYPE html>
<html>
<head>
    <title>Edit Status</title>
    <style>
        body { background-color: #f4f6f8; font-family: Arial; padding: 50px; }
        .form-card { background: white; padding: 30px; border-radius: 10px; max-width: 450px; margin: auto; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        h2 { color: #2E7D32; }
        label { display: block; margin-top: 15px; font-weight: bold; }
        select, textarea { width: 100%; padding: 10px; margin-top: 5px; border-radius: 5px; border: 1px solid #ccc; box-sizing: border-box; }
        button { background-color: #8BC34A; color: white; padding: 10px 15px; border: none; border-radius: 5px; margin-top: 20px; width: 100%; cursor: pointer; font-size: 16px; }
        .back-link { display: block; text-align: center; margin-top: 15px; color: #666; text-decoration: none; }
        body.admin-view { padding: 0; margin: 0; }
        body.admin-view .form-card { margin: 50px auto; }
    </style>
    <?php adminNavHead('..'); // admin nav bar styles, see includes/staff-page-nav.php ?>
</head>
<body class="<?= bodyClass() ?>">
<?php if (isAdminView()) adminNav('..'); ?>
<div class="form-card">
    <h2>Update Status</h2>
    <p><strong>Pet:</strong> <?php echo htmlspecialchars($pet_name); ?></p>
    <form action="update_process.php" method="POST">
        <input type="hidden" name="appt_id" value="<?php echo $appt_id; ?>">
        <input type="hidden" name="csrf" value="<?php echo $_SESSION['csrf']; ?>">
        <input type="hidden" name="back" value="<?php echo htmlspecialchars($backLink); ?>">
        <label>New Status:</label>
        <select name="new_status">
            <option value="Pending" <?php if($current_status=='Pending') echo 'selected'; ?>>Pending</option>
            <option value="Confirmed" <?php if($current_status=='Confirmed') echo 'selected'; ?>>Confirmed</option>
            <option value="Completed" <?php if($current_status=='Completed') echo 'selected'; ?>>Completed</option>
            <option value="Cancelled" <?php if($current_status=='Cancelled') echo 'selected'; ?>>Cancelled</option>
        </select>

        <label>Medicine / Prescription Notes:</label>
        <textarea name="medicine_notes" rows="3"><?php echo htmlspecialchars($current_notes); ?></textarea>

        <button type="submit">Save Changes</button>
    </form>
    <a href="<?php echo htmlspecialchars($backLink); ?>" class="back-link">← Back</a>
</div>
</body>
</html>