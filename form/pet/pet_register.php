<?php
session_start();
require_once __DIR__ . '/../../includes/staff-page-nav.php'; // admins see the admin nav bar
// staff and admins only; Back goes to the user's own dashboard
$role = $_SESSION['user_role'] ?? '';
if (!in_array($role, ['Staff', 'Admin'], true)) {
    header("Location: ../../index.php");
    exit();
}
$dashboardLink = $role == 'Admin' ? '../../admin/dashboard.php' : '../../staff/dashboard.php';

$conn = new mysqli("localhost", "root", "", "petsense_db");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $customer_id = (int)$_POST['customer_id'];
    $pet_name = trim($_POST['pet_name']);
    $pet_type = trim($_POST['pet_type']);
    $pet_breed = trim($_POST['pet_breed'] ?? '');
    $pet_medicalNotes = trim($_POST['pet_medicalNotes'] ?? '');

    $stmt = $conn->prepare("INSERT INTO Pets (customer_id, pet_name, pet_type, pet_breed, pet_medicalNotes) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issss", $customer_id, $pet_name, $pet_type, $pet_breed, $pet_medicalNotes);

    if ($stmt->execute()) {
        echo "<script>alert('Pet Registered Successfully!'); window.location.href='" . $dashboardLink . "';</script>";
        exit();
    } else {
        $error = "Error: " . $conn->error;
    }
}

$customers = $conn->query("SELECT customer_id, cust_fullName FROM Customers ORDER BY cust_fullName ASC");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Register New Pet - Staff</title>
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
        button { background-color: #8BC34A; color: white; padding: 14px; border: none; border-radius: 8px; cursor: pointer; font-size: 16px; font-weight: bold; width: 100%; margin-top: 10px; }
        .back-link { display: inline-block; margin-bottom: 20px; color: #666; text-decoration: none; font-weight: bold; }
        .error { color: #D32F2F; margin-top: 10px; }
    </style>
    <?php adminNavHead('../..'); // admin nav bar styles, see includes/staff-page-nav.php ?>
</head>
<body class="<?= bodyClass() ?>">
<?php if (isAdminView()): adminNav('../..', 'form/pet/pet_register.php'); else: // staff nav bar ?>
<div class="navbar">
    <div>PetSense - Staff View</div>
    <div>Welcome, <?php echo htmlspecialchars($_SESSION['username'] ?? 'Staff'); ?>!</div>
</div>
<?php endif; ?>
<div class="container">
    <a href="<?= $dashboardLink ?>" class="back-link">← Back to Dashboard</a>
    <div class="card">
        <h2>🐾 Register New Pet</h2>
        <?php if (!empty($error)) echo "<p class='error'>$error</p>"; ?>
        <form method="POST">
            <div class="form-group">
                <label>Customer (Owner)</label>
                <select name="customer_id" required>
                    <option value="">-- Select Customer --</option>
                    <?php while($c = $customers->fetch_assoc()): ?>
                        <option value="<?php echo $c['customer_id']; ?>"><?php echo htmlspecialchars($c['cust_fullName']); ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Pet Name</label>
                <input type="text" name="pet_name" required>
            </div>
            <div class="form-group">
                <label>Pet Type</label>
                <select name="pet_type" required>
                    <option value="">-- Select Type --</option>
                    <option value="Cat">Cat</option>
                    <option value="Dog">Dog</option>
                    <option value="Rabbit">Rabbit</option>
                    <option value="Bird">Bird</option>
                    <option value="Other">Other</option>
                </select>
            </div>
            <div class="form-group">
                <label>Breed (Optional)</label>
                <input type="text" name="pet_breed">
            </div>
            <div class="form-group">
                <label>Medical Notes (Optional)</label>
                <textarea name="pet_medicalNotes" rows="4"></textarea>
            </div>
            <button type="submit">Register Pet</button>
        </form>
    </div>
</div>
</body>
</html>