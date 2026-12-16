<?php
session_start();

// 员工登录验证（防止未登录直接访问）
if (!isset($_SESSION['username']) || $_SESSION['role'] != 'Staff') {
    header("Location: ../index.php");
    exit();
}

// 连接数据库
$conn = new mysqli("localhost", "root", "", "petsense_db");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// 搜索功能
$search = isset($_GET['search']) ? trim($_GET['search']) : "";
if ($search != "") {
    $stmt = $conn->prepare("SELECT * FROM Pets WHERE pet_name LIKE ? OR animal_type LIKE ?");
    $like = "%" . $search . "%";
    $stmt->bind_param("ss", $like, $like);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query("SELECT * FROM Pets");
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>PetSense - Pet Management</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: #f4f6f8; color: #333; }
        .navbar { background-color: #9ACD32; padding: 15px 30px; color: #2c3e50; display: flex; justify-content: space-between; align-items: center; font-weight: bold; font-size: 18px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .container { padding: 30px; max-width: 1100px; margin: 0 auto; }
        .card { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        h2 { color: #2E7D32; margin-bottom: 20px; }
        
        .top-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 10px; }
        .search-box { display: flex; gap: 10px; }
        .search-box input { padding: 10px; border: 1px solid #ccc; border-radius: 8px; width: 250px; }
        .search-box button { background-color: #8BC34A; color: white; padding: 10px 20px; border: none; border-radius: 8px; cursor: pointer; font-weight: bold; }
        .add-btn { background-color: #66BB6A; color: white; padding: 10px 20px; text-decoration: none; border-radius: 8px; font-weight: bold; }
        .add-btn:hover { background-color: #43A047; }
        
        table { width: 100%; border-collapse: collapse; }
        th { background-color: #8BC34A; color: white; padding: 12px; text-align: left; }
        td { padding: 12px; border-bottom: 1px solid #eee; }
        tr:hover { background-color: #f1f8e9; }
        
        .btn-edit { color: #2196F3; text-decoration: none; font-weight: bold; margin-right: 10px; }
        .btn-delete { color: #F44336; text-decoration: none; font-weight: bold; }
        
        .back-link { display: inline-block; margin-bottom: 20px; color: #666; text-decoration: none; font-weight: bold; }
    </style>
</head>
<body>

    <div class="navbar">
        <div>PetSense - Staff View</div>
        <div>Welcome, Staff!</div>
    </div>

    <div class="container">
        <a href="../staff/dashboard.php" class="back-link">← Back to Staff Dashboard</a>
        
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
                <tr>
                    <th>ID</th>
                    <th>Pet Name</th>
                    <th>Animal Type</th>
                    <th>Breed</th>
                    <th>Quantity</th>
                    <th>Action</th>
                </tr>

                <?php
                if ($result && $result->num_rows > 0) {
                    while($row = $result->fetch_assoc()) {
                        echo "<tr>";
                        echo "<td>#" . $row['pet_id'] . "</td>";
                        echo "<td><strong>" . htmlspecialchars($row['pet_name']) . "</strong></td>";
                        echo "<td>" . htmlspecialchars($row['animal_type']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['breed']) . "</td>";
                        echo "<td>" . $row['qty'] . "</td>";
                        echo "<td>
                                <a href='edit_pet.php?pet_id=" . $row['pet_id'] . "' class='btn-edit'>Edit</a>
                                <a href='delete_pet.php?pet_id=" . $row['pet_id'] . "' onclick=\"return confirm('Are you sure you want to delete this pet?');\" class='btn-delete'>Delete</a>
                              </td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='6' style='text-align:center;'>No pets found in the database.</td></tr>";
                }
                ?>
            </table>
        </div>
    </div>

</body>
</html>