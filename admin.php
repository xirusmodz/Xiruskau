<?php
session_start();
include 'db.php';

// 1. LOGIN CHECK
if (isset($_POST['login'])) {
    $pass = $_POST['admin_pass'];
    if ($pass === "XIRUS123") { // Password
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

// 3. GENERATE VIP KEY LOGIC
$gen_msg = "";
if (isset($_POST['create_key']) && isset($_SESSION['is_admin'])) {
    $days = (int)$_POST['validity'];
    $max_dev = (int)$_POST['max_devices'];
    $custom_input = trim($_POST['custom_key_input']);

    if (!empty($custom_input)) {
        $new_key = $custom_input;
    } else {
        $new_key = "VIP-" . strtoupper(bin2hex(random_bytes(3))) . "-SAURABH";
    }
    
    $expiry = date('Y-m-d H:i:s', strtotime("+$days days"));
    
    // Check Duplicate
    $check = $conn->query("SELECT * FROM premium_keys WHERE key_code = '$new_key'");
    if ($check->num_rows > 0) {
        $gen_msg = "<span style='color:red'>Key Already Exists!</span>";
    } else {
        $stmt = $conn->prepare("INSERT INTO premium_keys (key_code, max_devices, expiry_date) VALUES (?, ?, ?)");
        $stmt->bind_param("sis", $new_key, $max_dev, $expiry);
        if ($stmt->execute()) {
            $gen_msg = "Created: <span style='color:#00ff41'>$new_key</span>";
        }
    }
}

// 4. DELETE LOGIC (VIP KEYS ONLY)
if (isset($_GET['del_vip']) && isset($_SESSION['is_admin'])) {
    $id = (int)$_GET['del_vip'];
    $conn->query("DELETE FROM premium_keys WHERE id=$id");
    header("Location: admin.php");
}

// 5. RESET IP LOGIC (FREE KEYS)
// Agar kisi user ka 24 hour limit hatana ho
if (isset($_GET['del_free']) && isset($_SESSION['is_admin'])) {
    $id = (int)$_GET['del_free'];
    $conn->query("DELETE FROM ip_logs WHERE id=$id");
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
        .container { max-width: 900px; margin: auto; }
        
        .card {
            background: #111; border: 1px solid #333; border-radius: 10px; padding: 20px;
            box-shadow: 0 0 15px rgba(0, 255, 65, 0.1); margin-bottom: 20px;
        }
        
        h2 { color: #fff; margin: 0; }
        h3 { color: #00ff41; border-bottom: 1px solid #333; padding-bottom: 10px; margin-top: 0; }
        
        input, select, button {
            width: 100%; padding: 10px; margin: 5px 0;
            background: #000; border: 1px solid #333; color: #fff;
            border-radius: 5px; font-family: 'Rajdhani', sans-serif; font-size: 16px;
        }
        
        button {
            background: linear-gradient(45deg, #009926, #00ff41);
            color: #000; font-weight: bold; cursor: pointer; border: none; margin-top: 15px;
        }
        
        .del-btn { background: #ff3333; color: #fff; width: auto; padding: 5px 10px; font-size: 12px; text-decoration:none; border-radius:3px; }
        
        table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 14px; }
        th, td { border: 1px solid #222; padding: 10px; text-align: left; }
        th { background: #1a1a1a; color: #00ff41; }
        tr:nth-child(even) { background: #0e0e0e; }
        
        .flex-row { display: flex; gap: 10px; }
        .flex-row > * { flex: 1; }
        
        .badge-free { background: #333; color: #aaa; padding: 2px 5px; border-radius: 3px; font-size: 10px; }
        .badge-vip { background: #004400; color: #00ff41; padding: 2px 5px; border-radius: 3px; font-size: 10px; }
    </style>
</head>
<body>

<div class="container">

    <?php if (!isset($_SESSION['is_admin'])): ?>
    <div class="card" style="max-width: 400px; margin: 100px auto; text-align: center;">
        <h2>OWNER LOGIN</h2><br>
        <form method="POST">
            <input type="password" name="admin_pass" placeholder="Enter Password">
            <button type="submit" name="login">ACCESS PANEL</button>
        </form>
        <?php if(isset($error)) echo "<p style='color:red'>$error</p>"; ?>
    </div>

    <?php else: ?>
    
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
        <h2>XIRUS<span style="color:#00ff41">MODZ</span></h2>
        <a href="?logout=true" style="color:#ff3333; border:1px solid #ff3333; padding:5px 15px; text-decoration:none; border-radius:5px;">LOGOUT</a>
    </div>

    <div class="card">
        <h3>Generate Custom VIP Key</h3>
        <?php if($gen_msg): ?>
            <div style="background:#222; padding:10px; border-left:3px solid #00ff41; margin-bottom:10px;">
                <?php echo $gen_msg; ?>
            </div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="flex-row">
                <input type="text" name="custom_key_input" placeholder="Custom Name (e.g. KING-KEY)">
                <input type="number" name="max_devices" value="1" min="1" placeholder="Devices" style="flex:0.5">
            </div>
            <select name="validity">
                <option value="1">1 Day</option>
                <option value="7">7 Days</option>
                <option value="30">30 Days</option>
                <option value="365">1 Year</option>
            </select>
            <button type="submit" name="create_key">CREATE KEY</button>
        </form>
    </div>

    <div class="card">
        <h3>Active VIP Keys (Manual)</h3>
        <div style="overflow-x:auto;">
            <table>
                <tr>
                    <th>Key</th>
                    <th>Devices</th>
                    <th>Expires</th>
                    <th>Action</th>
                </tr>
                <?php
                $sql = "SELECT * FROM premium_keys ORDER BY id DESC";
                $result = $conn->query($sql);
                while($row = $result->fetch_assoc()) {
                    $days = floor((strtotime($row['expiry_date']) - time()) / 86400);
                    $exp_color = ($days < 0) ? 'red' : '#ddd';
                    echo "<tr>";
                    echo "<td style='color:#00ff41'>" . $row['key_code'] . " <span class='badge-vip'>VIP</span></td>";
                    echo "<td>" . $row['devices_used'] . "/" . $row['max_devices'] . "</td>";
                    echo "<td style='color:$exp_color'>" . ($days < 0 ? 'Expired' : $days . ' Days') . "</td>";
                    echo "<td><a href='?del_vip=" . $row['id'] . "' class='del-btn'>DEL</a></td>";
                    echo "</tr>";
                }
                ?>
            </table>
        </div>
    </div>

    <div class="card">
        <h3>Recent Website Keys (Auto-Generated)</h3>
        <p style="font-size:12px; color:#777;">Last 50 keys generated by users.</p>
        <div style="overflow-x:auto;">
            <table>
                <tr>
                    <th>User IP</th>
                    <th>Generated Key</th>
                    <th>Time Ago</th>
                    <th>Action</th>
                </tr>
                <?php
                // Sirf last 50 dikhayenge taaki page hang na ho
                $sql2 = "SELECT * FROM ip_logs ORDER BY id DESC LIMIT 50";
                $result2 = $conn->query($sql2);
                
                if ($result2->num_rows > 0) {
                    while($row = $result2->fetch_assoc()) {
                        // Calculate Time Ago
                        $time_ago = round((time() - strtotime($row['created_at'])) / 60); // minutes
                        $time_text = ($time_ago > 60) ? round($time_ago/60)." Hours" : $time_ago." Mins";

                        echo "<tr>";
                        echo "<td>" . $row['user_ip'] . "</td>";
                        echo "<td>" . $row['generated_key'] . " <span class='badge-free'>FREE</span></td>";
                        echo "<td>" . $time_text . " ago</td>";
                        // Reset button (Agar kisi ka 24 hour limit hatana ho)
                        echo "<td><a href='?del_free=" . $row['id'] . "' class='del-btn' style='background:#444;'>RESET</a></td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='4' style='text-align:center;'>No keys generated yet.</td></tr>";
                }
                ?>
            </table>
        </div>
    </div>

    <?php endif; ?>

</div>

</body>
</html>
