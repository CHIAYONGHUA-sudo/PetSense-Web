<?php
session_start();
$conn = new mysqli("localhost", "root", "", "petsense_db");
$pet_id = isset($_GET['pet_id']) ? (int)$_GET['pet_id'] : 0;

// 获取宠物当前信息
$result = $conn->query("SELECT * FROM Pets WHERE pet_id = $pet_id");
$pet = $result->fetch_assoc();

if (!$pet) {
    die("Pet not found.");
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Pet</title>
    <style>
        body { background-color: #f4f6f8; font-family: Arial; padding: 50px; }
        .card { background: white; padding: 30px; border-radius: 12px; max-width: 500px; margin: auto; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        h2 { color: #2E7D32; }
        label { display: block; margin-top: 15px; font-weight: bold; }
        input { width: 100%; padding: 10px; margin-top: 5px; border: 1px solid #ccc; border-radius: 8px; box-sizing: border-box; }
        button { background-color: #8BC34A; color: white; padding: 12px; border: none; border-radius: 8px; width: 100%; margin-top: 20px; cursor: pointer; font-size: 16px; }
        .back { display: block; margin-top: 15px; text-align: center; color: #666; text-decoration: none; }
    </style>
</head>
<body>
<div class="card">
    <h2>Edit Pet</h2>
    <form action="update_pet.php" method="POST">
        <input type="hidden" name="pet_id" value="<?php echo $pet['pet_id']; ?>">
        
        <label>Pet Name</label>
        <input type="text" name="pet_name" value="<?php echo htmlspecialchars($pet['pet_name']); ?>" required>
        
        <label>Animal Type</label>
        <input type="text" name="animal_type" value="<?php echo htmlspecialchars($pet['animal_type']); ?>" required>
        
        <label>Breed</label>
        <input type="text" name="breed" value="<?php echo htmlspecialchars($pet['breed']); ?>">
        
        <label>Quantity</label>
        <input type="number" name="qty" value="<?php echo $pet['qty']; ?>" min="1" required>
        
        <button type="submit">Save Changes</button>
    </form>
    <a href="dashboard.php" class="back">← Back to Pets</a>
</div>
</body>
</html>