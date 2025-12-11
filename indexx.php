<?php
session_start();
include 'db.php';

// ==========================================
// IMPORTANT: APNA LINK YAHAN DALEIN 👇
// ==========================================
$short_link = "https://earnlinks.in/uZMZr"; 
// ==========================================

function getUserIP() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) return $_SERVER['HTTP_CLIENT_IP'];
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) return $_SERVER['HTTP_X_FORWARDED_FOR'];
    return $_SERVER['REMOTE_ADDR'];
}

$user_ip = getUserIP();
$show_key = false;
$final_key = "";
$error_msg = "";

// Check 24 Hours Logic
$checkSql = "SELECT * FROM ip_logs WHERE user_ip = '$user_ip' AND created_at > NOW() - INTERVAL 1 DAY";
$result = $conn->query($checkSql);

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $show_key = true;
    $final_key = $row['generated_key'];
}

// Generate Logic
if (isset($_POST['generate_final']) && !$show_key) {
    if (isset($_SESSION['verification_complete']) && $_SESSION['verification_complete'] == true) {
        $final_key = "XIRUS-" . strtoupper(bin2hex(random_bytes(3))) . "-MODZ";
        $stmt = $conn->prepare("INSERT INTO ip_logs (user_ip, generated_key) VALUES (?, ?)");
        $stmt->bind_param("ss", $user_ip, $final_key);
        $stmt->execute();
        $show_key = true;
        session_unset(); 
    } else {
        $error_msg = "SECURITY ALERT: Verification Failed.";
        session_destroy();
        header("Refresh: 2; url=index.php");
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>XIRUS-MODZ :: SYSTEM</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container">
    <div class="card">
        <img src="logo.png" alt="MODZ" class="logo-img">
        
        <h1>SAURABH<span class="highlight">XMOD</span></h1>
        <div class="subtitle">SECURE KEY GENERATION PROTOCOL</div>

        <div class="status-box">
            <div>
                <div class="status-text">USER_IP</div>
                <div class="status-val"><?php echo $user_ip; ?></div>
            </div>
            <div style="text-align:right;">
                <div class="status-text">SERVER STATUS</div>
                <div style="font-size:10px; color:#00ff41;">
                    <span class="live-dot"></span>ONLINE
                </div>
            </div>
        </div>

        <?php if ($error_msg): ?>
            <div style="background:rgba(255,0,0,0.2); border:1px solid red; color:red; padding:10px; font-size:12px; margin-bottom:15px;">
                [!] <?php echo $error_msg; ?>
            </div>
        <?php endif; ?>

        <?php if ($show_key): ?>
            <p style="color:#fff; font-size:12px; margin-bottom:5px; text-align:left;">> ACCESS_KEY_FOUND:</p>
            <input type="text" value="<?php echo $final_key; ?>" id="keyInput" readonly>
            <button onclick="copyKey()">[ COPY KEY ]</button>
        <?php else: ?>
            <p style="color:#00aaaa; font-size:11px; margin-bottom:15px; border:1px dashed #005555; padding:8px;">
                Authentication required. Complete the security check to proceed.
            </p>
            <a href="<?php echo $short_link; ?>" class="btn-cyber" target="_blank">
                INITIALIZE SYSTEM
            </a>
        <?php endif; ?>

        <div class="footer">
            SYSTEM VERSION 2.0 | ENCRYPTED CONNECTION
        </div>
    </div>
</div>

<script>
    function copyKey() {
        var k = document.getElementById("keyInput");
        k.select();
        document.execCommand("copy");
        
        var btn = document.querySelector("button");
        btn.innerHTML = "[ COPIED SUCCESSFULLY ]";
        btn.style.background = "#00ff41";
        btn.style.color = "#000";
        setTimeout(function(){
            btn.innerHTML = "[ COPY KEY ]";
            btn.style.background = "";
            btn.style.color = "#00ffff";
        }, 2000);
    }
</script>

</body>
</html>
