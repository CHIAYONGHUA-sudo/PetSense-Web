<?php
session_start();
require_once __DIR__ . '/../includes/staff-page-nav.php'; // admins see the admin nav bar
// staff and admins only; saved by update_pet.php
$role = $_SESSION['user_role'] ?? '';
if (!in_array($role, ['Staff', 'Admin'], true)) {
    header("Location: ../index.php");
    exit();
}

// token so the save can't be triggered from another site
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

require '../db_connect.php';

$pet_id = (int) ($_GET['pet_id'] ?? 0);
$stmt = $conn->prepare("SELECT p.*, c.cust_fullName FROM Pets p JOIN Customers c ON c.customer_id = p.customer_id WHERE p.pet_id = ?");
$stmt->bind_param("i", $pet_id);
$stmt->execute();
$pet = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$pet) {
    $_SESSION['popup'] = ['type' => 'error', 'message' => 'That pet was not found.'];
    header("Location: dashboard.php");
    exit();
}

// same types as the register form, plus this pet's own if it isn't one of them
$types = ['Cat', 'Dog', 'Rabbit', 'Bird', 'Other'];
if (!in_array($pet['pet_type'], $types, true)) {
    $types[] = $pet['pet_type'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Pet</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: #f4f6f8; color: #333; }
        .navbar { background-color: #9ACD32; padding: 15px 30px; color: #2c3e50; display: flex; justify-content: space-between; align-items: center; font-weight: bold; font-size: 18px; }
        .container { padding: 40px 20px; max-width: 700px; margin: auto; }
        .card { background: white; padding: 35px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        h2 { color: #2E7D32; margin-bottom: 20px; border-bottom: 2px solid #9ACD32; padding-bottom: 10px; }
        .form-group { margin-bottom: 18px; }
        label { display: block; font-weight: bold; margin-bottom: 6px; color: #333; }
        input, select, textarea { width: 100%; padding: 12px; border: 1px solid #ccc; border-radius: 8px; font-family: inherit; }
        .save-btn { background-color: #8BC34A; color: white; padding: 14px; border: none; border-radius: 8px; cursor: pointer; font-size: 16px; font-weight: bold; width: 100%; margin-top: 10px; }
        .back-link { display: inline-block; margin-bottom: 20px; color: #666; text-decoration: none; font-weight: bold; }
        .owner { margin-bottom: 18px; }
    </style>
    <?php adminNavHead('..'); // admin nav bar styles, see includes/staff-page-nav.php ?>
</head>
<body class="<?= bodyClass() ?>">
<?php if (isAdminView()): adminNav('..', 'pets/dashboard.php'); else: // staff nav bar ?>
<div class="navbar">
    <div>PetSense - Staff View</div>
    <div>Welcome, <?php echo htmlspecialchars($_SESSION['username'] ?? 'Staff'); ?>!</div>
</div>
<?php endif; ?>
<div class="container">
    <a href="dashboard.php" class="back-link">← Back to Pets</a>
    <div class="card">
        <h2>🐾 Edit Pet</h2>
        <p class="owner"><strong>Owner:</strong> <?= htmlspecialchars($pet['cust_fullName']) ?></p>
        <form action="update_pet.php" method="POST">
            <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
            <input type="hidden" name="pet_id" value="<?= $pet['pet_id'] ?>">
            <div class="form-group">
                <label for="pet_name">Pet Name</label>
                <input type="text" id="pet_name" name="pet_name" maxlength="100" value="<?= htmlspecialchars($pet['pet_name']) ?>" required>
            </div>
            <div class="form-group">
                <label for="pet_type">Pet Type</label>
                <select id="pet_type" name="pet_type" required>
                    <?php foreach ($types as $type): ?>
                        <option value="<?= htmlspecialchars($type) ?>" <?= $type === $pet['pet_type'] ? 'selected' : '' ?>><?= htmlspecialchars($type) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="pet_breed">Breed (Optional)</label>
                <input type="text" id="pet_breed" name="pet_breed" maxlength="100" value="<?= htmlspecialchars($pet['pet_breed'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label for="pet_medicalNotes">Medical Notes (Optional)</label>
                <textarea id="pet_medicalNotes" name="pet_medicalNotes" rows="4"><?= htmlspecialchars($pet['pet_medicalNotes'] ?? '') ?></textarea>
            </div>
            <button type="submit" class="save-btn">Save Changes</button>
        </form>
    </div>
</div>
</body>
</html>
