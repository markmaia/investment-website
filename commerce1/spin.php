<?php
session_start();
require_once 'db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT username, current_package_id FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Fetch package name
$packageName = "Member";
if (!empty($user['current_package_id'])) {
    $pkg_stmt = $conn->prepare("SELECT name FROM packages WHERE id = ?");
    $pkg_stmt->bind_param("i", $user['current_package_id']);
    $pkg_stmt->execute();
    $pkg_result = $pkg_stmt->get_result()->fetch_assoc();
    if ($pkg_result) {
        $packageName = $pkg_result['name'];
    }
    $pkg_stmt->close();
}

// Only allow spin if user has a package and it's not Basic Package
$canSpin = ($packageName !== "Member" && $packageName !== "Basic Package");

// --- Spin limit logic ---
$today = date('Y-m-d');
$spinCount = 0;
$spinStmt = $conn->prepare("SELECT COUNT(*) as spins_today FROM spins WHERE user_id = ? AND DATE(spin_time) = ?");
$spinStmt->bind_param("is", $user_id, $today);
$spinStmt->execute();
$spinResult = $spinStmt->get_result()->fetch_assoc();
if ($spinResult) {
    $spinCount = $spinResult['spins_today'];
}
$spinStmt->close();

$spinsLeft = 3 - $spinCount;
$canSpinToday = $canSpin && ($spinsLeft > 0);

// Handle spin POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $canSpinToday) {
    // Record the spin
    $conn->query("INSERT INTO spins (user_id, spin_time) VALUES ($user_id, NOW())");
    // You can add more logic here if you want to record win/loss, etc.
    $_SESSION['spin_result'] = "Failed, try again!";
    header("Location: spin.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lucky Wheel - Win Exciting Prizes!</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="dashboard.css">
    <style>
        :root {
            --primary-color: #4a6fa5;
            --secondary-color: #6b8cbe;
            --accent-color: #3d5a80;
            --text-color: #333;
            --text-light: #f8f9fa;
            --bg-light: #f5f7fa;
            --bg-white: #ffffff;
            --sidebar-width: 250px;
            --header-height: 60px;
            --shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            --transition: all 0.3s ease;
            
            /* New color scheme for excitement and rewards */
            --wheel-bg: #ff6b6b;
            --wheel-border: #ff9e6b;
            --wheel-gold: #ffd166;
            --wheel-silver: #c0c0c0;
            --wheel-bronze: #cd7f32;
            --success-color: #06d6a0;
            --warning-color: #ffd166;
            --danger-color: #ef476f;
            --info-color: #118ab2;
        }
        
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: var(--text-light);
            min-height: 100vh;
        }
        
        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }
        
        /* Sidebar Styles */
        .sidebar {
            width: var(--sidebar-width);
            background: rgba(74, 111, 165, 0.9);
            color: var(--text-light);
            padding: 1.5rem;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            transition: var(--transition);
            z-index: 100;
            backdrop-filter: blur(10px);
        }
        
        .sidebar-header {
            display: flex;
            flex-direction: column;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .user-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background-color: var(--bg-white);
            overflow: hidden;
            margin-bottom: 1rem;
            border: 3px solid rgba(255, 255, 255, 0.2);
        }
        
        .user-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .user-name {
            font-weight: 600;
            font-size: 1.1rem;
            margin-bottom: 0.25rem;
        }
        
        .user-status {
            font-size: 0.8rem;
            opacity: 0.8;
        }
        
        .sidebar-menu {
            list-style: none;
        }
        
        .menu-item {
            margin-bottom: 0.5rem;
        }
        
        .menu-link {
            display: flex;
            align-items: center;
            padding: 0.75rem 1rem;
            border-radius: 6px;
            text-decoration: none;
            color: var(--text-light);
            transition: var(--transition);
        }
        
        .menu-link:hover, .menu-link.active {
            background-color: rgba(255, 255, 255, 0.1);
        }
        
        .menu-icon {
            margin-right: 0.75rem;
            width: 20px;
            text-align: center;
        }
        
        .menu-text {
            font-size: 0.95rem;
        }
        
        .logout-item {
            margin-top: 2rem;
        }
        
        .logout-link {
            color: rgba(255, 255, 255, 0.8);
        }
        
        /* Main Content Styles */
        .main-content {
            flex: 1;
            margin-left: var(--sidebar-width);
            transition: var(--transition);
        }
        
        .header {
            height: var(--header-height);
            background-color: rgba(255, 255, 255, 0.9);
            box-shadow: var(--shadow);
            padding: 0 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 99;
            backdrop-filter: blur(10px);
        }
        
        .toggle-sidebar {
            background: none;
            border: none;
            color: var(--text-color);
            font-size: 1.25rem;
            cursor: pointer;
            display: none;
        }
        
        .header-title {
            font-weight: 600;
            color: var(--primary-color);
        }
        
        .header-actions {
            display: flex;
            align-items: center;
        }
        
        .notification-btn {
            background: none;
            border: none;
            color: var(--text-color);
            font-size: 1.1rem;
            margin-right: 1rem;
            cursor: pointer;
            position: relative;
        }
        
        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background-color: #e74c3c;
            color: white;
            border-radius: 50%;
            width: 16px;
            height: 16px;
            font-size: 0.7rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .content {
            padding: 1.5rem;
            text-align: center;
        }
        
        .dashboard-title {
            margin-bottom: 1.5rem;
            font-weight: 700;
            color: white;
            font-size: 2.5rem;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
        }
        
        .wheel-container {
            display: flex;
            justify-content: center;
            align-items: flex-start;
            gap: 2rem;
            margin-top: 2rem;
            flex-wrap: wrap;
        }
        
        .wheel-wrapper {
            position: relative;
            padding: 10px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            backdrop-filter: blur(10px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }
        
        .wheel {
            width: 320px;
            height: 320px;
            border-radius: 50%;
            border: 15px solid var(--wheel-border);
            position: relative;
            overflow: hidden;
            transform: rotate(0deg);
            transition: transform 4s ease-out;
            transform-origin: 50% 50%;
            background: linear-gradient(45deg, #ff9a9e 0%, #fad0c4 99%, #fad0c4 100%);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
        }
        
        .wheel-section {
            display: flex;
            align-items: left;
            justify-content: center;
            width: 39%;
            height: 50%;
            position: absolute;
            top: 0;
            left: 50%;
            transform-origin: 0% 100%;
            overflow: hidden;
            text-align: center;
            font-weight: bold;
            color: white;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.5);
        }
        
        .wheel-section:nth-child(1) { transform: rotate(0deg); background: linear-gradient(45deg, #ff9a9e 0%, #fad0c4 99%); }
        .wheel-section:nth-child(2) { transform: rotate(45deg); background: linear-gradient(45deg, #a1c4fd 0%, #c2e9fb 100%); }
        .wheel-section:nth-child(3) { transform: rotate(90deg); background: linear-gradient(45deg, #ff9a9e 0%, #fad0c4 99%); }
        .wheel-section:nth-child(4) { transform: rotate(135deg); background: linear-gradient(45deg, #84fab0 0%, #8fd3f4 100%); }
        .wheel-section:nth-child(5) { transform: rotate(180deg); background: linear-gradient(45deg, #a1c4fd 0%, #c2e9fb 100%); }
        .wheel-section:nth-child(6) { transform: rotate(225deg); background: linear-gradient(45deg, #ff9a9e 0%, #fad0c4 99%); }
        .wheel-section:nth-child(7) { transform: rotate(270deg); background: linear-gradient(45deg, #a1c4fd 0%, #c2e9fb 100%); }
        .wheel-section:nth-child(8) { transform: rotate(315deg); background: linear-gradient(45deg, #ffecd2 0%, #fcb69f 100%); }
        
        .wheel-section img {
            width: 40px;
            height: 40px;
            object-fit: contain;
            display: block;
            transform: rotate(-45deg);
            margin: 0 auto;
        }
        
        .pointer {
            width: 0;
            height: 0;
            border-left: 25px solid transparent;
            border-right: 25px solid transparent;
            border-bottom: 40px solid var(--wheel-gold);
            position: absolute;
            top: -20px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 10;
            filter: drop-shadow(0 5px 5px rgba(0,0,0,0.3));
        }
        
        .spin-button {
            margin-top: 2rem;
            padding: 1rem 2.5rem;
            border: none;
            border-radius: 50px;
            background: linear-gradient(45deg, #ff9a9e 0%, #fad0c4 99%, #fad0c4 100%);
            color: white;
            font-size: 1.2rem;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
            position: relative;
            overflow: hidden;
        }
        
        .spin-button:before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: rgba(255,255,255,0.1);
            transform: rotate(30deg);
            transition: all 0.5s ease;
        }
        
        .spin-button:hover:before {
            transform: rotate(30deg) translate(20%, 20%);
        }
        
        .spin-button:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.3);
        }
        
        .spin-button:active {
            transform: translateY(1px);
        }
        
        .spin-button:disabled {
            background: #bdc3c7;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }
        
        .spin-button:disabled:hover {
            transform: none;
        }
        
        .prizes-panel {
            background: rgba(45, 2, 2, 0.9);
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            padding: 1.5rem 2rem;
            min-width: 250px;
            text-align: left;
            backdrop-filter: blur(10px);
        }
        
        .prizes-panel h2 {
            color: var(--primary-color);
            font-size: 1.4rem;
            margin-bottom: 1rem;
            text-align: center;
            border-bottom: 2px solid var(--primary-color);
            padding-bottom: 0.5rem;
        }
        
        .prizes-panel ul {
            list-style: none;
            padding: 0;
            font-size: 1rem;
        }
        
        .prizes-panel li {
            margin-bottom: 0.8rem;
            padding: 0.5rem;
            border-radius: 5px;
            background: rgba(255, 255, 255, 0.5);
            display: flex;
            align-items: center;
        }
        
        .prizes-panel li strong {
            color: var(--primary-color);
            margin-right: 0.5rem;
            font-size: 1.1rem;
        }
        
        .spin-info {
            margin-top: 2rem;
            padding: 1rem;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.9);
            color: #333;
            font-weight: bold;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            backdrop-filter: blur(10px);
        }
        
        .spin-success {
            background: rgba(6, 214, 160, 0.2);
            color: #055a45;
            padding: 1rem;
            border-radius: 10px;
            margin: 1rem 0;
            font-weight: bold;
        }
        
        .spin-error {
            background: rgba(239, 71, 111, 0.2);
            color: #9e1946;
            padding: 1rem;
            border-radius: 10px;
            margin: 1rem 0;
            font-weight: bold;
        }
        
        .spin-warning {
            background: rgba(255, 209, 102, 0.2);
            color: #b38d30;
            padding: 1rem;
            border-radius: 10px;
            margin: 1rem 0;
            font-weight: bold;
        }
        
        /* Confetti effect */
        .confetti {
            position: absolute;
            width: 10px;
            height: 10px;
            background-color: #f00;
            opacity: 0.7;
            border-radius: 0;
        }
        
        /* Responsive Styles */
        @media (max-width: 992px) {
            .toggle-sidebar {
                display: block;
            }
            
            .sidebar {
                transform: translateX(-100%);
            }
            
            .sidebar.active {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .main-content.sidebar-active {
                margin-left: var(--sidebar-width);
            }
        }
        
        @media (max-width: 768px) {
            .wheel {
                width: 250px;
                height: 250px;
            }
            
            .wheel-section img {
                width: 40px;
                height: 30px;
            }
            
            .wheel-container {
                flex-direction: column;
                align-items: center;
            }
            
            .prizes-panel {
                width: 100%;
                max-width: 320px;
            }
            
            .dashboard-title {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <?php include 'sidebar.php'; ?>
        
        <!-- Main Content -->
        <main class="main-content" id="main-content">
            <header class="header">
                <button class="toggle-sidebar" id="toggle-sidebar">
                    <i class="fas fa-bars"></i>
                </button>
                <h2 class="header-title">Lucky Wheel</h2>
                <div class="header-actions">
                    <button class="notification-btn">
                        <i class="fas fa-bell"></i>
                        <span class="notification-badge">3</span>
                    </button>
                </div>
            </header>
            
            <div class="content">
                <h1 class="dashboard-title">Spin to Win Amazing Prizes!</h1>
                
                <div class="wheel-container">
                    <div class="wheel-wrapper">
                        <div class="pointer"></div>
                        <div class="wheel" id="wheel">
                            <div class="wheel-section" style="transform: rotate(0deg);">
                                <img src="fail.avif" alt="Try Again">
                            </div>
                            <div class="wheel-section" style="transform: rotate(45deg);">
                                <img src="phone.jpg" alt="Try Again">
                            </div>
                            <div class="wheel-section" style="transform: rotate(90deg);">
                                <img src="laptop.jpeg" alt="Try Again">
                            </div>
                            <div class="wheel-section" style="transform: rotate(135deg);">
                                <img src="fail.avif" alt="Try Again">
                            </div>
                            <div class="wheel-section" style="transform: rotate(180deg);">
                                <img src="fail.avif" alt="Try Again">
                            </div>
                            <div class="wheel-section" style="transform: rotate(225deg);">
                                <img src="money.webp" alt="Try Again">
                            </div>
                            <div class="wheel-section" style="transform: rotate(270deg);">
                                <img src="money.webp" alt="Try Again">
                            </div>
                            <div class="wheel-section" style="transform: rotate(315deg);">
                                <img src="fail.avif" alt="Try Again">
                            </div>
                        </div>
                    </div>
                    <div class="prizes-panel">
                        <h2>Prizes to be Won</h2>
                        <ul>
                            <li><strong>1.</strong> Smartphone</li>
                            <li><strong>2.</strong> 500 KSH Cash</li>
                            <li><strong>3.</strong> Laptop</li>
                            <li><strong>4.</strong> 5000 KSH Cash</li>
                            <li><strong>5.</strong> Special Bonus</li>
                        </ul>
                    </div>
                </div>
                
                <?php if (isset($_SESSION['spin_result'])): ?>
                    <div class="spin-error"><?php echo $_SESSION['spin_result']; unset($_SESSION['spin_result']); ?></div>
                <?php endif; ?>
                
                <form method="POST" id="spin-form">
                    <button class="spin-button" id="spin-button" type="submit"
                        <?php if (!$canSpinToday) echo 'disabled'; ?>>
                        <i class="fas fa-redo-alt"></i> SPIN NOW
                    </button>
                </form>
                
                <div class="spin-info">
                    <?php if (!$canSpin): ?>
                        <div class="spin-error">
                            <i class="fas fa-exclamation-circle"></i> Upgrade to a higher package to spin the wheel!
                        </div>
                    <?php elseif ($spinsLeft <= 0): ?>
                        <div class="spin-warning">
                            <i class="fas fa-info-circle"></i> You've used all 3 spins today. Come back tomorrow!
                        </div>
                    <?php else: ?>
                        <div class="spin-success">
                            <i class="fas fa-check-circle"></i> You have <?php echo $spinsLeft; ?> spin(s) remaining today!
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
    
    <script>
        // Sidebar toggle logic (prevent redeclaration)
        if (typeof window._sidebarToggleLoaded === 'undefined') {
            const toggleSidebar = document.getElementById('toggle-sidebar');
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('main-content');
            window._sidebarToggleLoaded = true;

            toggleSidebar.addEventListener('click', () => {
                sidebar.classList.toggle('active');
                mainContent.classList.toggle('sidebar-active');
            });

            const menuLinks = document.querySelectorAll('.menu-link');
            menuLinks.forEach(link => {
                link.addEventListener('click', function() {
                    menuLinks.forEach(item => item.classList.remove('active'));
                    this.classList.add('active');
                    if (window.innerWidth < 992) {
                        sidebar.classList.remove('active');
                        mainContent.classList.remove('sidebar-active');
                    }
                });
            });

            window.addEventListener('resize', () => {
                if (window.innerWidth >= 992) {
                    sidebar.classList.remove('active');
                    mainContent.classList.remove('sidebar-active');
                }
            });
        }

        // Spin wheel animation and result - ALWAYS LAND ON FAIL
        const spinButton = document.getElementById('spin-button');
        const wheel = document.getElementById('wheel');
        <?php if ($canSpinToday): ?>
        document.getElementById('spin-form').addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Create confetti effect
            createConfetti();
            
            // Always land on fail sections (all sections are fail now)
            // Choose random rotation that aligns with pointer (22.5, 67.5, 112.5, 157.5, 202.5, 247.5, 292.5, 337.5)
            const failRotations = [22.5, 67.5, 112.5, 157.5, 202.5, 247.5, 292.5, 337.5];
            const randomIndex = Math.floor(Math.random() * failRotations.length);
            const targetRotation = failRotations[randomIndex];

            wheel.style.transition = 'transform 4s cubic-bezier(.17,.67,.83,.67)';
            wheel.style.transform = `rotate(${targetRotation + 3600}deg)`;
            spinButton.disabled = true;
            
            setTimeout(() => {
                wheel.style.transition = 'none';
                wheel.style.transform = `rotate(${targetRotation}deg)`;
                this.submit();
            }, 4000);
        });
        
        function createConfetti() {
            const colors = ['#ff6b6b', '#ff9e6b', '#ffd166', '#06d6a0', '#118ab2', '#745bf2'];
            
            for (let i = 0; i < 50; i++) {
                const confetti = document.createElement('div');
                confetti.className = 'confetti';
                confetti.style.left = Math.random() * 100 + 'vw';
                confetti.style.top = -20 + 'px';
                confetti.style.backgroundColor = colors[Math.floor(Math.random() * colors.length)];
                confetti.style.transform = `rotate(${Math.random() * 360}deg)`;
                document.body.appendChild(confetti);
                
                const animation = confetti.animate([
                    { top: '-20px', transform: `rotate(0deg)` },
                    { top: '100vh', transform: `rotate(${Math.random() * 720}deg)` }
                ], {
                    duration: Math.random() * 3000 + 2000,
                    easing: 'cubic-bezier(0.1, 0.8, 0.9, 0.1)'
                });
                
                animation.onfinish = () => {
                    confetti.remove();
                };
            }
        }
        <?php else: ?>
        spinButton.addEventListener('click', function(e) {
            e.preventDefault();
            alert("You must purchase a higher package to spin the wheel!");
        });
        <?php endif; ?>
    </script>
</body>
</html>