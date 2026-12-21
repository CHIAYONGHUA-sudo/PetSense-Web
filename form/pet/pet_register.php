<?php
session_start();
// 角色检查（可选，如果测试时没登录可先注释）
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'Staff') {
    header("Location: ../../index.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "petsense_db");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// 处理提交
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $customer_id = (int)$_POST['customer_id'];
    $pet_name = trim($_POST['pet_name']);
    $pet_type = trim($_POST['pet_type']);
    $pet_breed = trim($_POST['pet_breed'] ?? '');
    $pet_medicalNotes = trim($_POST['pet_medicalNotes'] ?? '');

    $stmt = $conn->prepare("INSERT INTO Pets (customer_id, pet_name, pet_type, pet_breed, pet_medicalNotes) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issss", $customer_id, $pet_name, $pet_type, $pet_breed, $pet_medicalNotes);

    if ($stmt->execute()) {
        echo "<script>
                alert('Pet Registered Successfully!');
                window.location.href='../../staff/dashboard.php';
              </script>";
        exit();
    } else {
        $error = "Error: " . $conn->error;
    }
}

// 获取所有客户（用于下拉菜单）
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
        input:focus, select:focus, textarea:focus { outline: none; border-color: #8BC34A; box-shadow: 0 0 5px rgba(139,195,74,0.4); }
        button { background-color: #8BC34A; color: white; padding: 14px; border: none; border-radius: 8px; cursor: pointer; font-size: 16px; font-weight: bold; width: 100%; margin-top: 10px; }
        button:hover { background-color: #689F38; }
        .back-link { display: inline-block; margin-bottom: 20px; color: #666; text-decoration: none; font-weight: bold; }
        .error { color: #D32F2F; margin-top: 10px; }
    </style>
</head>
<body>

<div class="navbar">
    <div>PetSense - Staff View</div>
    <div>Welcome, <?php echo htmlspecialchars($_SESSION['username'] ?? 'Staff'); ?>!</div>
</div>

<div class="container">
    <a href="../../staff/dashboard.php" class="back-link">← Back to Dashboard</a>

    <div class="card">
        <h2>🐾 Register New Pet</h2>

        <?php if (!empty($error)) echo "<p class='error'>$error</p>"; ?>

        <form method="POST">
            <div class="form-group">
                <label>Customer (Owner)</label>
                <select name="customer_id" required>
                    <option value="">-- Select Customer --</option>
                    <?php while($c = $customers->fetch_assoc()): ?>
                        <option value="<?php echo $c['customer_id']; ?>">
                            <?php echo htmlspecialchars($c['cust_fullName']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Pet Name</label>
                <input type="text" name="pet_name" placeholder="e.g. Comot" required>
            </div>

            <div class="form-group">
                <label>Pet Type</label>
                <select name="pet_type" required>
                    <option value="">-- Select Type --</option>
                    <option value="Dog">Dog</option>
                    <option value="Cat">Cat</option>
                    <option value="Bird">Bird</option>
                    <option value="Rabbit">Rabbit</option>
                    <option value="Other">Other</option>
                </select>
            </div>

            <div class="form-group">
                <label>Breed (Optional)</label>
                <input type="text" name="pet_breed" placeholder="e.g. Persian">
            </div>

            <div class="form-group">
                <label>Medical Notes (Optional)</label>
                <textarea name="pet_medicalNotes" rows="4" placeholder="Any important medical notes for this pet..."></textarea>
            </div>

            <button type="submit">Register Pet</button>
        </form>
    </div>
</div>
</body>
</html>