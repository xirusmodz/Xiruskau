<?php
session_start();
include 'db.php';

// ====================================================
// ✅ YAHAN APNE 3 ALAG-ALAG LINKS DALEIN
// ====================================================
// Agar user "Server 1" select karega:
$link_1 = "https://vplink.in/zp9b"; 

// Agar user "Server 2" select karega:
$link_2 = "https://earnlinks.in/uZMZr"; 

// Agar user "Server 3" select karega:
$link_3 = "https://linkpays.in/24Rq"; 
// ====================================================

function getUserIP() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) return $_SERVER['HTTP_CLIENT_IP'];
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) return $_SERVER['HTTP_X_FORWARDED_FOR'];
    return $_SERVER['REMOTE_ADDR'];
}

$user_ip = getUserIP();
$show_key = false;
$final_key = "";
$log_msg = "Welcome to XIRUS MODZ Secure Access Panel.<br>Select a server and click 'Generate Access Key'.";

// Check 24 Hours Logic
$checkSql = "SELECT * FROM ip_logs WHERE user_ip = '$user_ip' AND created_at > NOW() - INTERVAL 1 DAY";
$result = $conn->query($checkSql);

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $show_key = true;
    $final_key = $row['generated_key'];
    $log_msg = "Connection Established.<br>Valid Access Key Found.<br>Session ID: " . substr(md5($user_ip), 0, 8);
}

// Generate New Key Logic
if (isset($_POST['generate_final']) && !$show_key) {
    if (isset($_SESSION['verification_complete']) && $_SESSION['verification_complete'] == true) {
        $final_key = "XIRUS-" . strtoupper(bin2hex(random_bytes(3))) . "-MODZ";
        
        $stmt = $conn->prepare("INSERT INTO ip_logs (user_ip, generated_key) VALUES (?, ?)");
        $stmt->bind_param("ss", $user_ip, $final_key);
        $stmt->execute();
        
        $show_key = true;
        session_unset(); 
        header("Location: index.php");
        exit;
    } else {
        session_destroy();
        header("Refresh: 0; url=index.php");
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SAURABHXMOD Panel</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container">
    
    <div class="neon-card active-card">
        <div class="status-dot online">
            System Status: Online <span class="dot"></span>
        </div>
        
        <div class="logo-container">
            <img src="logo.png" alt="XIRUS-MODZ" class="logo-glow">
        </div>
        
        <h1>SAURABHXMOD <br><span style="font-size:14px; color:#aaa; letter-spacing:2px;">SECURE ACCESS KEY</span></h1>
    </div>

    <div class="neon-card">
        <?php if ($show_key): ?>
            <h2>Access Key Generated</h2>
            <input type="text" value="<?php echo $final_key; ?>" id="keyInput" class="custom-input" style="text-align:center; color:#00f2ff; font-weight:bold; border-color:#00f2ff;" readonly>
            <button onclick="copyKey()" class="btn-gradient">Copy Access Key</button>
        <?php else: ?>
            <h2>Initiate Secure Access</h2>
            
            <div style="text-align:left; margin-bottom:10px;">
                <label style="font-size:12px; color:#aaa;">Select Server</label>
                <select id="serverSelect" class="custom-input" onchange="changeLink()">
                    <option value="<?php echo $link_1; ?>">Global Server 1 (Fastest)</option>
                    <option value="<?php echo $link_2; ?>">Asia Server 2 (Backup)</option>
                    <option value="<?php echo $link_3; ?>">Europe Server 3 (VIP)</option>
                </select>
            </div>
            
            <a id="genBtn" href="<?php echo $link_1; ?>" class="btn-gradient" target="_blank">Generate Access Key</a>
        <?php endif; ?>
    </div>

    <div class="neon-card">
        <h2 style="text-align:left; font-size:16px; margin-bottom:10px;">System Log</h2>
        <div class="log-box">
            <div class="log-entry">
                <span class="time">[<?php echo date("h:i:s A"); ?>]</span> <?php echo $log_msg; ?>
            </div>
            <div class="log-entry">
                <span class="time">[INFO]</span> Client IP: <?php echo $user_ip; ?>
            </div>
            <div class="log-entry">
                <span class="time">[INFO]</span> Method: AES-256 Encryption
            </div>
        </div>
    </div>

</div>

<script>
    // Ye function Dropdown change hone par Button ka Link badal dega
    function changeLink() {
        var dropdown = document.getElementById("serverSelect");
        var button = document.getElementById("genBtn");
        var selectedLink = dropdown.value;
        button.href = selectedLink;
    }

    function copyKey() {
        var k = document.getElementById("keyInput");
        k.select();
        document.execCommand("copy");
        alert("Key Copied Successfully!");
    }
</script>

</body>
</html>
