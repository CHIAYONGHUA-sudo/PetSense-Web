<?php
session_start();
require_once __DIR__ . '/../includes/staff-page-nav.php'; // admins see the admin nav bar
// staff and admins only; Back goes to the user's own dashboard
$role = $_SESSION['user_role'] ?? '';
if (!in_array($role, ['Staff', 'Admin'], true)) {
    header("Location: ../index.php");
    exit();
}
$dashboardLink = $role == 'Admin' ? '../admin/dashboard.php' : '../staff/dashboard.php';

// token so a delete can't be triggered from another site
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}
// message from edit/delete, shown once (this page doesn't load style.css, so not includes/popup.php)
$notice = $_SESSION['popup'] ?? null;
unset($_SESSION['popup']);

$conn = new mysqli("localhost", "root", "", "petsense_db");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$search = isset($_GET['search']) ? trim($_GET['search']) : "";
if ($search != "") {
    $stmt = $conn->prepare("SELECT * FROM Pets WHERE pet_name LIKE ? OR pet_type LIKE ?");
    $like = "%" . $search . "%";
    $stmt->bind_param("ss", $like, $like);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query("SELECT * FROM Pets ORDER BY pet_id DESC");
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Pet Management</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: #f4f6f8; color: #333; }
        .navbar { background-color: #9ACD32; padding: 15px 30px; color: #2c3e50; display: flex; justify-content: space-between; align-items: center; font-weight: bold; font-size: 18px; }
        .container { padding: 30px; max-width: 1100px; margin: 0 auto; }
        .card { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        h2 { color: #2E7D32; margin-bottom: 20px; }
        .top-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 10px; }
        .search-box { display: flex; gap: 10px; }
        .search-box input { padding: 10px; border: 1px solid #ccc; border-radius: 8px; width: 250px; }
        .search-box button { background-color: #8BC34A; color: white; padding: 10px 20px; border: none; border-radius: 8px; cursor: pointer; font-weight: bold; }
        .add-btn { background-color: #66BB6A; color: white; padding: 10px 20px; text-decoration: none; border-radius: 8px; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; }
        th { background-color: #8BC34A; color: white; padding: 12px; text-align: left; }
        td { padding: 12px; border-bottom: 1px solid #eee; }
        tr:hover { background-color: #f1f8e9; }
        .btn-edit { color: #2196F3; text-decoration: none; font-weight: bold; margin-right: 10px; }
        .btn-delete { color: #F44336; background: none; border: none; padding: 0; font: inherit; font-weight: bold; cursor: pointer; }
        .delete-form { display: inline; }
        .notice { padding: 12px 16px; margin-bottom: 20px; border-radius: 8px; background-color: #E8F5E9; color: #2E7D32; font-weight: bold; }
        .notice-error { background-color: #FFEBEE; color: #D32F2F; }
        .back-link { display: inline-block; margin-bottom: 20px; color: #666; text-decoration: none; font-weight: bold; }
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
    <a href="<?= $dashboardLink ?>" class="back-link">← Back to Dashboard</a>
    <?php if ($notice): ?>
        <p class="notice <?= $notice['type'] == 'error' ? 'notice-error' : '' ?>" role="status"><?= htmlspecialchars($notice['message']) ?></p>
    <?php endif; ?>
    <div class="card">
        <div class="top-bar">
            <h2>🐾 Registered Pets</h2>
            <form method="GET" class="search-box">
                <input type="text" name="search" placeholder="Search pet name / type..." value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit">Search</button>
            </form>
            <a href="../form/pet/pet_register.php" class="add-btn">+ Add New Pet</a>
        </div>
        <table>
            <tr><th>ID</th><th>Pet Name</th><th>Type</th><th>Breed</th><th>Medical Notes</th><th>Action</th></tr>
            <?php
            if ($result && $result->num_rows > 0) {
                while($row = $result->fetch_assoc()) {
                    echo "<tr>";
                    echo "<td>#" . $row['pet_id'] . "</td>";
                    echo "<td><strong>" . htmlspecialchars($row['pet_name']) . "</strong></td>";
                    echo "<td>" . htmlspecialchars($row['pet_type']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['pet_breed'] ?? '-') . "</td>";
                    echo "<td>" . (trim($row['pet_medicalNotes'] ?? '') != '' ? 'Yes' : 'No') . "</td>";
                    echo "<td>
                            <a href='edit_pet.php?pet_id=" . $row['pet_id'] . "' class='btn-edit'>Edit</a>
                            <form action='delete_pet.php' method='POST' class='delete-form' onsubmit=\"return confirm('Delete this pet? This also removes its appointments.');\">
                                <input type='hidden' name='pet_id' value='" . $row['pet_id'] . "'>
                                <input type='hidden' name='csrf' value='" . $_SESSION['csrf'] . "'>
                                <button type='submit' class='btn-delete'>Delete</button>
                            </form>
                          </td>";
                    echo "</tr>";
                }
            } else {
                echo "<tr><td colspan='6' style='text-align:center;'>No pets found.</td></tr>";
            }
            ?>
        </table>
    </div>
</div>
</body>
</html>