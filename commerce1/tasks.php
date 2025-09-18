<?php
session_start();
require_once 'db.php';

// Ensure user is authenticated
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_logged_in'])) {
    header('Location: login.php');
    exit;
}

$user_id = (int)$_SESSION['user_id'];

// Fetch user info for sidebar and package name
$stmt = $conn->prepare("SELECT username, current_package_id FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Fetch package name
$packageName = "";
if (!empty($user['current_package_id'])) {
    $pkg_stmt = $conn->prepare("SELECT name FROM packages WHERE id = ?");
    $pkg_stmt->bind_param("i", $user['current_package_id']);
    $pkg_stmt->execute();
    $pkg_stmt->bind_result($packageName);
    $pkg_stmt->fetch();
    $pkg_stmt->close();
}

// Fetch latest product image
$productImage = "";
$stmt = $conn->prepare("SELECT image_path FROM product_ads ORDER BY uploaded_at DESC LIMIT 1");
$stmt->execute();
$stmt->bind_result($productImage);
$stmt->fetch();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Complete daily tasks to earn rewards on our commerce platform.">
    <title>Daily Tasks - Commerce Platform</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        :root {
            --primary-color: #4361ee;
            --primary-hover: #3a56d4;
            --secondary-color: #f8f9fa;
            --background-color: #f0f2f5;
            --card-bg: #ffffff;
            --sidebar-bg: #2b2d42;
            --sidebar-text: #edf2f4;
            --sidebar-hover: #3a3d5a;
            --border-color: #e0e0e0;
            --text-color: #2b2d42;
            --text-muted: #6c757d;
            --success-color: #4cc9f0;
            --error-color: #f72585;
            --box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            --border-radius: 8px;
            --transition: all 0.2s ease-in-out;
        }

        html, body {
            height: 100%;
        }
        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background: var(--background-color);
            color: var(--text-color);
            line-height: 1.6;
            min-height: 100vh;
            height: 100%;
        }

        .dashboard-container {
            display: flex;
            flex-direction: row;
            align-items: stretch;
            min-height: 100vh;
            height: 100vh;
        }

        /* Sidebar Styles */
        .sidebar {
            width: 250px;
            background: var(--sidebar-bg);
            color: var(--sidebar-text);
            padding: 1.5rem 0;
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            transition: var(--transition);
            z-index: 1000;
            align-self: flex-start;
        }

        .sidebar-header {
            padding: 0 1.5rem 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            margin-bottom: 1.5rem;
            text-align: center;
        }

        .user-avatar img {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            margin-bottom: 0.5rem;
        }

        .user-name { font-size: 1.25rem; font-weight: 600; margin: 0; }
        .user-status { font-size: 0.9rem; color: var(--success-color); }

        .sidebar-menu { list-style: none; padding: 0 1rem; }
        .menu-item { margin-bottom: 0.5rem; }
        .menu-link {
            display: flex;
            align-items: center;
            text-decoration: none;
            color: var(--sidebar-text);
            padding: 0.75rem 1rem;
            border-radius: var(--border-radius);
            transition: var(--transition);
            font-size: 0.95rem;
        }
        .menu-link:hover { background: var(--sidebar-hover); transform: translateX(5px); }
        .menu-icon { width: 24px; margin-right: 0.75rem; text-align: center; }
        .menu-link.active { background: var(--primary-color); font-weight: 500; }
        .logout-item .menu-link { color: var(--error-color); }
        .logout-item .menu-link:hover { background: var(--error-color); color: #fff; }

        /* Main Content Styles */
        .main-content {
            flex: 1;
            padding: 2rem;
            background: var(--background-color);
            min-height: 100vh;
            height: 100%;
            display: flex;
            flex-direction: column;
            margin-left: 250px; /* Shift content to the right of the fixed sidebar */
        }

        .header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 2rem;
        }

        .toggle-sidebar {
            background: none;
            border: none;
            font-size: 1.5rem;
            color: var(--text-color);
            cursor: pointer;
            display: none;
            min-width: 44px;
            min-height: 44px;
        }

        .header-title {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--primary-color);
            margin: 0;
        }

        .notification-btn {
            position: relative;
            background: none;
            border: none;
            font-size: 1.25rem;
            color: var(--text-color);
            cursor: pointer;
        }
        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: var(--error-color);
            color: #fff;
            border-radius: 50%;
            padding: 0.2rem 0.5rem;
            font-size: 0.75rem;
        }

        /* Task Card Styles */
        .task-card {
            background: var(--card-bg);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            border: 1px solid var(--border-color);
            transition: var(--transition);
            animation: fadeIn 0.3s ease-out forwards;
        }
        .task-card:hover {
            box-shadow: 0 10px 15px rgba(0, 0, 0, 0.1);
            transform: translateY(-2px);
        }

        .task-header {
            display: flex;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 0.75rem;
            border-bottom: 1px solid var(--border-color);
        }
        .task-icon { width: 24px; height: 24px; margin-right: 0.75rem; color: var(--primary-color); }
        .task-title { font-size: 1.25rem; font-weight: 600; color: var(--primary-color); }
        .task-description { color: blue; margin-bottom: 1.25rem; font-size: 1rem; }

        /* Form Styles */
        .form-group { margin-bottom: 1rem; }
        .form-label { display: block; margin-bottom: 0.5rem; font-weight: 500; color: var(--text-color); }
        .form-control {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid var(--border-color);
            border-radius: var(--border-radius);
            font-size: 1rem;
            transition: var(--transition);
            background: #fff;
        }
        .form-control:focus {
            border-color: var(--primary-color);
            outline: none;
            box-shadow: 0 0 0 0.2rem rgba(67, 97, 238, 0.25);
        }
        textarea.form-control { resize: vertical; min-height: 100px; }
        select.form-control {
            appearance: none;
            background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 0.75rem center;
            background-size: 1rem;
        }

        /* Button Styles */
        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: var(--border-radius);
            font-size: 1rem;
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
            min-width: 44px;
            min-height: 44px;
        }
        .btn-primary { background: var(--primary-color); color: #fff; }
        .btn-primary:hover { background: var(--primary-hover); transform: translateY(-1px); }
        .btn-block { width: 100%; }

        /* Referral Styles */
        .referral-container { display: flex; gap: 0.75rem; align-items: center; }
        .referral-input { background: var(--secondary-color); }

        /* Checklist Styles */
        .task-checklist .checklist-item {
            display: flex;
            align-items: center;
            padding: 0.5rem 0;
            font-size: 0.95rem;
        }
        .checklist-item input { margin-right: 0.75rem; accent-color: var(--primary-color); }
        .status-note { font-size: 0.875rem; color: var(--text-muted); font-style: italic; margin-top: 1rem; }

        /* Writing Programs Styles */
        .writing-programs-list {
            display: flex;
            flex-wrap: wrap;
            gap: 1.5rem;
        }
        .writing-program-item {
            flex: 1 1 220px;
            min-width: 220px;
            max-width: 260px;
            background: #fff;
            border: 1px solid #eee;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
            padding: 1rem 1rem 1.5rem 1rem;
            margin-bottom: 0;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            transition: box-shadow 0.2s;
        }
        .writing-program-item:hover {
            box-shadow: 0 4px 16px rgba(67,97,238,0.10);
            border-color: #4361ee;
        }
        .writing-program-item strong { font-size: 1.1rem; margin-bottom: 0.5rem; }
        .writing-program-item p { flex: 1; margin-bottom: 1rem; }
        .writing-program-item form { margin-top: auto; }

        /* Desktop/Laptop: Sidebar fixed, content shifted right */
        @media (min-width: 993px) {
            .sidebar {
                position: fixed;
                top: 0;
                left: 0;
                height: 100vh;
                width: 250px;
                padding: 1.5rem 0;
            }
            .main-content {
                margin-left: 250px; /* Shift content to the right of the fixed sidebar */
            }
        }

        /* Responsive Styles */
        @media (max-width: 992px) {
            .dashboard-container {
                flex-direction: column;
                align-items: stretch;
                height: auto;
                min-height: 100vh;
            }
            .sidebar {
                position: fixed;
                left: 0;
                top: 0;
                height: 100vh;
                width: 80vw;
                max-width: 320px;
                min-width: 0;
                z-index: 1000;
                background: var(--sidebar-bg);
                color: var(--sidebar-text);
                transform: translateX(-100%);
                transition: transform 0.3s;
                padding: 1rem 0;
                align-self: stretch;
            }
            .sidebar.active {
                transform: translateX(0);
            }
            .main-content {
                padding: 1.5rem;
                min-height: 100vh;
                height: auto;
                margin-left: 0; /* Remove left margin on mobile */
            }
            .toggle-sidebar {
                display: block;
            }
        }
        @media (max-width: 768px) {
            .referral-container { flex-direction: column; }
            .task-card { padding: 1.25rem; }
            .header-title { font-size: 1.5rem; }
        }
        @media (max-width: 480px) {
            .main-content { padding: 0.5rem; }
            .task-card { padding: 0.75rem; }
            .header-title { font-size: 1.1rem; }
        }

        /* Animation */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>
    <button class="toggle-sidebar" id="toggle-sidebar" aria-label="Open sidebar">
        <i class="fas fa-bars"></i>
    </button>
    <div class="dashboard-container">
        <?php include 'sidebar.php'; ?>
        <main class="main-content" id="main-content">
            <header class="header">
                <h2 class="header-title">Daily Tasks</h2>
                <div class="header-actions">
                    <button class="notification-btn">
                        <i class="fas fa-bell"></i>
                        <span class="notification-badge">3</span>
                    </button>
                </div>
            </header>
            <div class="content">
                <!-- Success/Error Messages -->
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="success-message"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
                <?php endif; ?>
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="error-message"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
                <?php endif; ?>

                <!-- Task Checklist -->
                <div class="task-card task-checklist" aria-labelledby="checklist-title">
                    <div class="task-header">
                        <svg class="task-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                            <polyline points="22 4 12 14.01 9 11.01"></polyline>
                        </svg>
                        <h2 class="task-title" id="checklist-title">Task Checklist</h2>
                    </div>
                    <div class="checklist-item">
                        <input type="checkbox" id="task1" disabled aria-label="Advertise a product on WhatsApp">
                        <label for="task1">Advertise a product on WhatsApp</label>
                    </div>
                    <div class="checklist-item">
                        <input type="checkbox" id="task2" disabled aria-label="Submit Feedback">
                        <label for="task2">Submit Feedback</label>
                    </div>
                    <div class="checklist-item">
                        <input type="checkbox" id="task3" disabled aria-label="Invite Friends">
                        <label for="task3">Invite Friends</label>
                    </div>
                    <div class="checklist-item">
                        <input type="checkbox" id="task4" disabled aria-label="Complete Mini Survey">
                        <label for="task4">Complete Mini Survey</label>
                    </div>
                    <p class="status-note">Tasks are automatically marked as complete upon submission.</p>
                </div>

                <!-- 1. Advertise a Product on WhatsApp -->
                <div class="task-card" aria-labelledby="whatsapp-task">
                    <div class="task-header">
                        <svg class="task-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 2H2v20h20z"></path>
                            <path d="M7 2v20"></path>
                            <path d="M17 2v20"></path>
                            <path d="M2 12h20"></path>
                            <path d="M2 7h5"></path>
                            <path d="M2 17h5"></path>
                            <path d="M17 17h5"></path>
                            <path d="M17 7h5"></path>
                        </svg>
                        <h2 class="task-title" id="whatsapp-task">Advertise a Product</h2>
                    </div>
                    <p class="task-description">
                        Share the product below on your WhatsApp status and upload a screenshot showing the views to earn rewards.<br>
                        The product image is updated daily, so check back often for new items to advertise.
                        image will be uploaded here daily.<br> 1 view = ksh 50
                    </p>
                    <?php if (!empty($productImage)): ?>
                        <div style="margin-bottom:1rem;">
                            <img src="<?php echo htmlspecialchars($productImage); ?>" alt="Product to Advertise" style="max-width:200px;display:block;margin-bottom:0.5rem;">
                            <a href="<?php echo htmlspecialchars($productImage); ?>" download class="btn btn-primary btn-block" style="margin-bottom:1rem;">Download Product Image</a>
                        </div>
                    <?php else: ?>
                        <p style="color:#f72585;">No product image available at the moment.</p>
                    <?php endif; ?>
                    <?php if ($packageName === "Premium Package" || $packageName === "Elite Package"): ?>
                        <form action="upload_screenshot.php" method="POST" enctype="multipart/form-data" aria-describedby="whatsapp-task">
                            <div class="form-group">
                                <label class="form-label" for="screenshot">Upload Screenshot</label>
                                <input type="file" class="form-control" id="screenshot" name="screenshot" accept="image/*" required aria-required="true">
                            </div>
                            <button type="submit" class="btn btn-primary btn-block">Submit Screenshot</button>
                        </form>
                    <?php else: ?>
                        <div style="color: #f72585; font-weight: bold; margin-top: 1rem;">
                            You must purchase a <u>Premium</u> or <u>Elite</u> package to submit a screenshot for this task.
                        </div>
                    <?php endif; ?>
                </div>

                <!-- 2. Feedback Submission -->
                <div class="task-card" aria-labelledby="feedback-task">
                    <div class="task-header">
                        <svg class="task-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                        </svg>
                        <h2 class="task-title" id="feedback-task">Submit Feedback</h2>
                    </div>
                    <p class="task-description">Help us improve by sharing your thoughts and suggestions.</p>

                    <form id="feedbackForm">
                        <div class="form-group">
                            <label class="form-label" for="feedback">Your Feedback</label>
                            <textarea class="form-control" id="feedback" name="feedback" rows="4" placeholder="Share your feedback..." required aria-required="true"></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block">Submit Feedback</button>
                    </form>
                </div>

                <!-- 3. Invite Friends -->
                <div class="task-card" aria-labelledby="invite-task">
                    <div class="task-header">
                        <svg class="task-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                            <circle cx="8.5" cy="7" r="4"></circle>
                            <line x1="20" y1="8" x2="20" y2="14"></line>
                            <line x1="23" y1="11" x2="17" y2="11"></line>
                        </svg>
                        <h2 class="task-title" id="invite-task">Invite Friends</h2>
                    </div>
                    <p class="task-description">Earn rewards for every friend who joins using your referral link.</p>
                    <div class="referral-container">
                        <input type="text" class="form-control referral-input" value="http://investwiseonline.top/signup.php?ref=<?php echo $user_id; ?>" readonly aria-label="Referral link">
                        <button type="button" class="btn btn-primary" onclick="copyReferralLink()">Copy Link</button>
                    </div>
                </div>

                <!-- 4. Mini Survey -->
                <div class="task-card" aria-labelledby="survey-task">
                    <div class="task-header">
                        <svg class="task-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"></path>
                            <line x1="12" y1="17" x2="12.01" y2="17"></line>
                        </svg>
                        <h2 class="task-title" id="survey-task">Mini Survey</h2>
                    </div>
                    <p class="task-description">Answer a few quick questions to help us serve you better.</p>
                    <form id="surveyForm">
                        <div class="form-group">
                            <label class="form-label" for="source">How did you hear about us?</label>
                            <select class="form-control" id="source" name="source" required aria-required="true">
                                <option value="" disabled selected>Select an option</option>
                                <option value="friend">Friend</option>
                                <option value="social">Social Media</option>
                                <option value="ad">Advertisement</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="recommend">Would you recommend us?</label>
                            <select class="form-control" id="recommend" name="recommend" required aria-required="true">
                                <option value="" disabled selected>Select an option</option>
                                <option value="yes">Yes</option>
                                <option value="no">No</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block">Submit Survey</button>
                    </form>
                </div>

                <!-- 5. Courses Task -->
                <div class="task-card" aria-labelledby="courses-task">
                    <div class="task-header">
                        <svg class="task-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 12v7a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2v-7"></path>
                            <polyline points="17 8 12 3 7 8"></polyline>
                            <line x1="12" y1="3" x2="12" y2="15"></line>
                        </svg>
                        <h2 class="task-title" id="courses-task">Courses</h2>
                    </div>
                    <div class="course-section">
                        <h3 style="margin-bottom: 0.5rem; color: var(--primary-color);">Online Writing</h3>
                        <p class="task-description">
                            
                            <strong>Payment will be done weekly on Friday.<br> payment ranges from $10 to $27 per hour depending on your writing area <br>
                             select a program and purchase to get your online writing account and become our writer<br> 
                          <h1>  Freelance Writer Application</h1>
                            <strong>
Thank you for your interest in applying as a freelance writer with Online Writing Jobs!

Before you share any personal information with us, we’d like to tell you a little bit about ourselves:

Online Writing Jobs has been around since 2006, previously branded as QualityGal. We rebranded because this very lovely and relevant domain was available; it was time for a facelift (and that lift has held up quite well, if we do say so ourselves!), and nobody (of repute) searches for QualityGal or its variants.
We are limited to U.S.-based writers who can provide the required documentation. See step #3.
Writers can invoice at will, and we pay weekly via PayPal or check.
We use a per-project, rubric-driven pay scale, and final payment is linked to the grade indicated by the rubric. Average payout ranges between $27 and $10 per project, depending on the project specs.
                            .</strong>

                            </strong>
                        </p>
                        <div style="margin-bottom: 1rem; font-weight: bold; color: #222;">
                            Course Fee: <span style="color: #4361ee;">KES 4,500</span>
                        </div>
                        <!-- Writing Programs List -->
                        <div class="writing-programs-list" style="margin-top:1.5rem;">
                            <div class="writing-program-item" style="margin-bottom:1.2rem; border-bottom:1px solid #eee; padding-bottom:1rem;">
                                <strong>A blog</strong>
                                <p style="margin:0.3rem 0 0.5rem 0;">Look at the blog and do the exercises to improve your writing skills.</p>
                                <form action="purchase_course.php" method="POST">
                                    <input type="hidden" name="course_name" value="A blog">
                                    <input type="hidden" name="course_price" value="4500">
                                    <button type="submit" class="btn btn-primary btn-block">Purchase for KES 4,500</button>
                                </form>
                            </div>
                            <div class="writing-program-item" style="margin-bottom:1.2rem; border-bottom:1px solid #eee; padding-bottom:1rem;">
                                <strong>A CV</strong>
                                <p style="margin:0.3rem 0 0.5rem 0;">Look at the job adverts and the CV and do the exercises to improve your writing skills.</p>
                                <form action="purchase_course.php" method="POST">
                                    <input type="hidden" name="course_name" value="A CV">
                                    <input type="hidden" name="course_price" value="4500">
                                    <button type="submit" class="btn btn-primary btn-block">Purchase for KES 4,500</button>
                                </form>
                            </div>
                            <div class="writing-program-item" style="margin-bottom:1.2rem; border-bottom:1px solid #eee; padding-bottom:1rem;">
                                <strong>A for and against essay</strong>
                                <p style="margin:0.3rem 0 0.5rem 0;">Look at the essay and do the exercises to improve your writing skills.</p>
                                <form action="purchase_course.php" method="POST">
                                    <input type="hidden" name="course_name" value="A for and against essay">
                                    <input type="hidden" name="course_price" value="4500">
                                    <button type="submit" class="btn btn-primary btn-block">Purchase for KES 4,500</button>
                                </form>
                            </div>
                            <div class="writing-program-item" style="margin-bottom:1.2rem; border-bottom:1px solid #eee; padding-bottom:1rem;">
                                <strong>A letter to a friend</strong>
                                <p style="margin:0.3rem 0 0.5rem 0;">Look at the exam question and letter and do the exercises to improve your writing skills.</p>
                                <form action="purchase_course.php" method="POST">
                                    <input type="hidden" name="course_name" value="A letter to a friend">
                                    <input type="hidden" name="course_price" value="4500">
                                    <button type="submit" class="btn btn-primary btn-block">Purchase for KES 4,500</button>
                                </form>
                            </div>
                            <div class="writing-program-item" style="margin-bottom:1.2rem; border-bottom:1px solid #eee; padding-bottom:1rem;">
                                <strong>A short story</strong>
                                <p style="margin:0.3rem 0 0.5rem 0;">Look at the short story and do the exercises to improve your writing skills.</p>
                                <form action="purchase_course.php" method="POST">
                                    <input type="hidden" name="course_name" value="A short story">
                                    <input type="hidden" name="course_price" value="4500">
                                    <button type="submit" class="btn btn-primary btn-block">Purchase for KES 4,500</button>
                                </form>
                            </div>
                            <div class="writing-program-item" style="margin-bottom:1.2rem; border-bottom:1px solid #eee; padding-bottom:1rem;">
                                <strong>A website review</strong>
                                <p style="margin:0.3rem 0 0.5rem 0;">Look at the website review and do the exercises to improve your writing skills.</p>
                                <form action="purchase_course.php" method="POST">
                                    <input type="hidden" name="course_name" value="A website review">
                                    <input type="hidden" name="course_price" value="4500">
                                    <button type="submit" class="btn btn-primary btn-block">Purchase for KES 4,500</button>
                                </form>
                            </div>
                            <div class="writing-program-item" style="margin-bottom:1.2rem; border-bottom:1px solid #eee; padding-bottom:1rem;">
                                <strong>An email to a new friend</strong>
                                <p style="margin:0.3rem 0 0.5rem 0;">Look at the email and do the exercises to improve your writing skills.</p>
                                <form action="purchase_course.php" method="POST">
                                    <input type="hidden" name="course_name" value="An email to a new friend">
                                    <input type="hidden" name="course_price" value="4500">
                                    <button type="submit" class="btn btn-primary btn-block">Purchase for KES 4,500</button>
                                </form>
                            </div>
                            <div class="writing-program-item" style="margin-bottom:1.2rem; border-bottom:1px solid #eee; padding-bottom:1rem;">
                                <strong>An invitation to a party</strong>
                                <p style="margin:0.3rem 0 0.5rem 0;">Look at the exam question and invitation and do the exercises to improve your writing skills.</p>
                                <form action="purchase_course.php" method="POST">
                                    <input type="hidden" name="course_name" value="An invitation to a party">
                                    <input type="hidden" name="course_price" value="4500">
                                    <button type="submit" class="btn btn-primary btn-block">Purchase for KES 4,500</button>
                                </form>
                            </div>
                            <div class="writing-program-item" style="margin-bottom:1.2rem; border-bottom:1px solid #eee; padding-bottom:1rem;">
                                <strong>An opinion essay</strong>
                                <p style="margin:0.3rem 0 0.5rem 0;">Look at the essay and do the exercises to improve your writing skills.</p>
                                <form action="purchase_course.php" method="POST">
                                    <input type="hidden" name="course_name" value="An opinion essay">
                                    <input type="hidden" name="course_price" value="4500">
                                    <button type="submit" class="btn btn-primary btn-block">Purchase for KES 4,500</button>
                                </form>
                            </div>
                            <div class="writing-program-item" style="margin-bottom:1.2rem; border-bottom:1px solid #eee; padding-bottom:1rem;">
                                <strong>Checking out websites</strong>
                                <p style="margin:0.3rem 0 0.5rem 0;">Look at the article for a school magazine and do the exercises to improve your writing skills.</p>
                                <form action="purchase_course.php" method="POST">
                                    <input type="hidden" name="course_name" value="Checking out websites">
                                    <input type="hidden" name="course_price" value="4500">
                                    <button type="submit" class="btn btn-primary btn-block">Purchase for KES 4,500</button>
                                </form>
                            </div>
                            <div class="writing-program-item" style="margin-bottom:1.2rem; border-bottom:1px solid #eee; padding-bottom:1rem;">
                                <strong>Describing a bar chart</strong>
                                <p style="margin:0.3rem 0 0.5rem 0;">Look at the bar chart, exam question and sample answer and do the exercises to improve your writing skills.</p>
                                <form action="purchase_course.php" method="POST">
                                    <input type="hidden" name="course_name" value="Describing a bar chart">
                                    <input type="hidden" name="course_price" value="4500">
                                    <button type="submit" class="btn btn-primary btn-block">Purchase for KES 4,500</button>
                                </form>
                            </div>
                            <div class="writing-program-item" style="margin-bottom:1.2rem; border-bottom:1px solid #eee; padding-bottom:1rem;">
                                <strong>Someone I admire</strong>
                                <p style="margin:0.3rem 0 0.5rem 0;">Look at the description and do the exercises to improve your writing skills.</p>
                                <form action="purchase_course.php" method="POST">
                                    <input type="hidden" name="course_name" value="Someone I admire">
                                    <input type="hidden" name="course_price" value="4500">
                                    <button type="submit" class="btn btn-primary btn-block">Purchase for KES 4,500</button>
                                </form>
                            </div>
                            <div class="writing-program-item" style="margin-bottom:1.2rem; border-bottom:1px solid #eee; padding-bottom:1rem;">
                                <strong>Writing about a pie chart</strong>
                                <p style="margin:0.3rem 0 0.5rem 0;">Look at the pie chart, exam question and sample answer and do the exercises to improve your writing skills.</p>
                                <form action="purchase_course.php" method="POST">
                                    <input type="hidden" name="course_name" value="Writing about a pie chart">
                                    <input type="hidden" name="course_price" value="4500">
                                    <button type="submit" class="btn btn-primary btn-block">Purchase for KES 4,500</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const sidebar = document.getElementById('sidebar');
        const toggleSidebar = document.getElementById('toggle-sidebar');
        const mainContent = document.getElementById('main-content');

        toggleSidebar.addEventListener('click', function(e) {
            e.stopPropagation();
            sidebar.classList.toggle('active');
            mainContent.classList.toggle('sidebar-active');
        });

        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(e) {
            if (window.innerWidth <= 992 && sidebar.classList.contains('active')) {
                if (!sidebar.contains(e.target) && !toggleSidebar.contains(e.target)) {
                    sidebar.classList.remove('active');
                    mainContent.classList.remove('sidebar-active');
                }
            }
        });

        // Handle menu item clicks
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

        // Responsive behavior
        window.addEventListener('resize', () => {
            if (window.innerWidth >= 992) {
                sidebar.classList.remove('active');
                mainContent.classList.remove('sidebar-active');
            }
        });

        // Copy referral link
        window.copyReferralLink = function() {
            const link = document.querySelector('.referral-input');
            link.select();
            navigator.clipboard.writeText(link.value)
                .then(() => {
                    const btn = document.querySelector('[onclick="copyReferralLink()"]');
                    btn.textContent = 'Copied!';
                    setTimeout(() => {
                        btn.textContent = 'Copy Link';
                    }, 2000);
                })
                .catch(() => alert('Failed to copy link. Please try again.'));
        };

        // Example for Submit Survey
        const surveyForm = document.getElementById('surveyForm');
        if (surveyForm) {
            surveyForm.addEventListener('submit', function(e) {
                e.preventDefault();
                alert('Thank you for submitting the survey!');
            });
        }

        // Example for Submit Feedback
        const feedbackForm = document.getElementById('feedbackForm');
        if (feedbackForm) {
            feedbackForm.addEventListener('submit', function(e) {
                e.preventDefault();
                alert('Thank you for your feedback!');
            });
        }
    });
    </script>
</body>
</html>