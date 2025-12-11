<?php
session_start();
include 'db.php';

// 1. LOGIN CHECK
if (isset($_POST['login'])) {
    $pass = $_POST['admin_pass'];
    if ($pass === "XIRUS123") { // <-- Password yahan change karein
        $_SESSION['is_admin'] = true;
    } else {
        $error = "Access Denied!";
    }
}

// 2. LOGOUT
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: admin.php");
}

// 3. GENERATE KEY LOGIC (Custom + Random)
$gen_msg = "";
if (isset($_POST['create_key']) && isset($_SESSION['is_admin'])) {
    $days = (int)$_POST['validity'];
    $max_dev = (int)$_POST['max_devices'];
    $custom_input = trim($_POST['custom_key_input']); // Naya input

    // Check: Agar custom key dali hai to wo use karo, nahi to random banao
    if (!empty($custom_input)) {
        $new_key = $custom_input;
    } else {
        $new_key = "VIP-" . strtoupper(bin2hex(random_bytes(3))) . "-XIRUS";
    }
    
    // Calculate Expiry
    $expiry = date('Y-m-d H:i:s', strtotime("+$days days"));
    
    // Database mein daalo
    // Pehle check karo ki ye key exist to nahi karti
    $check = $conn->query("SELECT * FROM premium_keys WHERE key_code = '$new_key'");
    if ($check->num_rows > 0) {
        $gen_msg = "<span style='color:red'>Error: Key Already Exists! Choose another name.</span>";
    } else {
        $stmt = $conn->prepare("INSERT INTO premium_keys (key_code, max_devices, expiry_date) VALUES (?, ?, ?)");
        $stmt->bind_param("sis", $new_key, $max_dev, $expiry);
        
        if ($stmt->execute()) {
            $gen_msg = "Success: <span style='color:#00ff41'>$new_key</span>";
        } else {
            $gen_msg = "Database Error.";
        }
    }
}

// 4. DELETE KEY LOGIC
if (isset($_GET['del']) && isset($_SESSION['is_admin'])) {
    $id = (int)$_GET['del'];
    $conn->query("DELETE FROM premium_keys WHERE id=$id");
    header("Location: admin.php");
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="viewport" content="width=device-width, initial-scale=1.0">
    <title>Owner Panel - SAURABHXMOD</title>
    <link href="https://fonts.googleapis.com/css2?family=Rajdhani:wght@600&display=swap" rel="stylesheet">
    <style>
        body { background-color: #050505; color: #fff; font-family: 'Rajdhani', sans-serif; margin: 0; padding: 20px; }
        .container { max-width: 800px; margin: auto; }
        
        .card {
            background: #111; border: 1px solid #333; border-radius: 10px; padding: 20px;
            box-shadow: 0 0 15px rgba(0, 255, 65, 0.1); margin-bottom: 20px;
        }
        
        h2, h3 { color: #00ff41; margin-top: 0; text-transform: uppercase; }
        
        input, select, button {
            width: 100%; padding: 10px; margin: 5px 0;
            background: #000; border: 1px solid #333; color: #fff;
            border-radius: 5px; font-family: 'Rajdhani', sans-serif; font-size: 16px;
        }
        
        input:focus, select:focus { border-color: #00ff41; outline: none; }
        
        button {
            background: linear-gradient(45deg, #009926, #00ff41);
            color: #000; font-weight: bold; cursor: pointer; border: none;
        }
        button:hover { box-shadow: 0 0 10px #00ff41; }
        
        .del-btn { background: #ff3333; color: #fff; width: auto; padding: 5px 10px; font-size: 12px; }
        
        table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 14px; }
        th, td { border: 1px solid #222; padding: 10px; text-align: left; }
        th { background: #1a1a1a; color: #00ff41; }
        tr:nth-child(even) { background: #0a0a0a; }
        
        .msg-box { background: #222; padding: 10px; border-left: 3px solid #00ff41; margin-bottom: 15px; }
        
        .flex-row { display: flex; gap: 10px; }
        .flex-row > * { flex: 1; }
    </style>
</head>
<body>

<div class="container">

    <?php if (!isset($_SESSION['is_admin'])): ?>
    <div class="card" style="max-width: 400px; margin: 100px auto; text-align: center;">
        <h2>OWNER LOGIN</h2>
        <form method="POST">
            <input type="password" name="admin_pass" placeholder="Enter Password">
            <button type="submit" name="login">ACCESS PANEL</button>
        </form>
        <?php if(isset($error)) echo "<p style='color:red'>$error</p>"; ?>
    </div>

    <?php else: ?>
    <div class="card">
        <div style="display:flex; justify-content:space-between; align-items:center;">
            <h2>KEY MANAGER</h2>
            <a href="?logout=true" style="color:#ff3333; text-decoration:none; border:1px solid #ff3333; padding:5px 10px; border-radius:5px;">LOGOUT</a>
        </div>
        
        <hr style="border-color:#222;">

        <h3>Create New Key</h3>
        <?php if($gen_msg): ?>
            <div class="msg-box"><?php echo $gen_msg; ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="flex-row">
                <div>
                    <label>Validity:</label>
                    <select name="validity">
                        <option value="1">1 Day</option>
                        <option value="3">3 Days</option>
                        <option value="7">7 Days</option>
                        <option value="30">1 Month</option>
                        <option value="365">1 Year</option>
                    </select>
                </div>
                <div>
                    <label>Max Devices:</label>
                    <input type="number" name="max_devices" value="1" min="1" placeholder="Devices">
                </div>
            </div>

            <label>Custom Key Name (Optional):</label>
            <input type="text" name="custom_key_input" placeholder="Leave empty for Random Key (e.g. VIP-1234)">
            
            <button type="submit" name="create_key">GENERATE KEY</button>
        </form>
    </div>

    <div class="card">
        <h3>Active VIP Keys</h3>
        <div style="overflow-x:auto;">
            <table>
                <tr>
                    <th>Key Code</th>
                    <th>Devices</th>
                    <th>Expires In</th>
                    <th>Action</th>
                </tr>
                <?php
                $sql = "SELECT * FROM premium_keys ORDER BY id DESC";
                $result = $conn->query($sql);
                while($row = $result->fetch_assoc()) {
                    $days_left = floor((strtotime($row['expiry_date']) - time()) / 86400);
                    $status_color = ($days_left < 0) ? 'red' : '#fff';
                    $status_text = ($days_left < 0) ? 'Expired' : $days_left . ' Days';

                    echo "<tr>";
                    echo "<td style='color:#00ff41; font-weight:bold;'>" . $row['key_code'] . "</td>";
                    echo "<td>" . $row['devices_used'] . " / " . $row['max_devices'] . "</td>";
                    echo "<td style='color:$status_color'>" . $status_text . "</td>";
                    echo "<td><a href='?del=" . $row['id'] . "' class='del-btn'>DELETE</a></td>";
                    echo "</tr>";
                }
                ?>
            </table>
        </div>
    </div>
    <?php endif; ?>

</div>

</body>
</html>
