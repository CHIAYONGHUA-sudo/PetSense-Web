<!DOCTYPE html>
<html>
<head>
    <title>PetSense - Staff Portal</title>
    <style>
        body { background-color: #e6ee9c; font-family: Arial, sans-serif; margin: 0; }
        .navbar { background-color: #8bc34a; padding: 15px; color: white; display: flex; justify-content: space-between; }
        .container { padding: 20px; }
        .card { background: white; padding: 20px; border-radius: 8px; margin-bottom: 20px; }
        h1 { color: #33691e; }
        .btn { background-color: #558b2f; color: white; padding: 10px 15px; border: none; border-radius: 5px; cursor: pointer; }
    </style>
</head>
<body>
    <div class="navbar">
        <h2>PetSense - Staff View</h2>
        <span>Welcome, Staff!</span>
    </div>
    <div class="container">
        <h1>Staff Dashboard</h1>
        
        <div class="card">
            <h3>Quick Stats</h3>
            <p>Visits Today: <b>8</b> | Pets Admitted: <b>5</b> | Pick-ups Today: <b>3</b></p>
        </div>

        <div class="card">
            <h3>Today's Appointments</h3>
            <ul>
                <li><b>0930:</b> Comot, vaccination</li>
                <li><b>1100:</b> Pandan, check-up</li>
                <li><b>1430:</b> Pondan, grooming follow-up</li>
                <li><b>1600:</b> walk-in slot open</li>
            </ul>
        </div>
        
        <button class="btn">Update Pet Status</button>
    </div>
</body>
</html>
