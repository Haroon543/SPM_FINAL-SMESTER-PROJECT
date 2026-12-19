
<?php
session_start();
require_once "config.php";

if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "student"
) {
    header("Location: login.php");
    exit;
}

$message = "";
$error = "";

// Submit Complaint
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $category = trim($_POST["category"] ?? "");
    $description = trim($_POST["description"] ?? "");

    if ($category === "" || $description === "") {
        $error = "Please fill in all fields.";
    } else {

        $stmt = $conn->prepare(
            "INSERT INTO complaints (student_id, category, description)
             VALUES (?, ?, ?)"
        );

        $stmt->bind_param(
            "iss",
            $_SESSION["user_id"],
            $category,
            $description
        );

        if ($stmt->execute()) {
            $message = "Your complaint has been submitted successfully!";
        } else {
            $error = "Something went wrong. Please try again.";
        }

        $stmt->close();
    }
}

$studentId = $_SESSION["user_id"];

// Dashboard Statistics
$statsStmt = $conn->prepare(
    "SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) AS pending,
        SUM(CASE WHEN status = 'In Progress' THEN 1 ELSE 0 END) AS in_progress,
        SUM(CASE WHEN status = 'Resolved' THEN 1 ELSE 0 END) AS resolved
     FROM complaints
     WHERE student_id = ?"
);

$statsStmt->bind_param("i", $studentId);
$statsStmt->execute();

$stats = $statsStmt->get_result()->fetch_assoc();
$statsStmt->close();

// Student Complaints
$stmt = $conn->prepare(
    "SELECT * FROM complaints
     WHERE student_id = ?
     ORDER BY id DESC"
);

$stmt->bind_param("i", $studentId);
$stmt->execute();

$complaints = $stmt->get_result();

$total = (int)($stats["total"] ?? 0);
$pending = (int)($stats["pending"] ?? 0);
$inProgress = (int)($stats["in_progress"] ?? 0);
$resolved = (int)($stats["resolved"] ?? 0);

$studentName = $_SESSION["name"] ?? "Student";
$studentEmail = $_SESSION["email"] ?? "";
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Student Dashboard | CampusCare</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

html {
    scroll-behavior: smooth;
    scroll-padding-top: 30px;
}

body {
    font-family: Arial, Helvetica, sans-serif;
    background: #f4f6fa;
    color: #28374b;
}

/* SIDEBAR */

.sidebar {
    width: 255px;
    height: 100vh;
    background: #142c4d;
    color: white;
    position: fixed;
    left: 0;
    top: 0;
    display: flex;
    flex-direction: column;
    padding: 28px 17px;
    z-index: 100;
}

.logo {
    font-size: 25px;
    font-weight: bold;
    padding: 0 12px;
    letter-spacing: -0.5px;
}

.logo span {
    color: #d5b36a;
}

.logo-subtitle {
    font-size: 10px;
    color: #9eafc3;
    letter-spacing: 1.5px;
    padding: 8px 12px 28px;
    text-transform: uppercase;
}

.menu-heading {
    font-size: 10px;
    color: #879bb4;
    letter-spacing: 1.5px;
    padding: 10px 13px;
    font-weight: bold;
}

.nav-link {
    display: flex;
    align-items: center;
    gap: 13px;
    color: #c5d0df;
    text-decoration: none;
    padding: 13px 14px;
    border-radius: 7px;
    font-size: 13px;
    margin-bottom: 5px;
    transition: 0.2s;
}

.nav-link:hover,
.nav-link.active {
    background: #25476e;
    color: white;
}

.nav-icon {
    width: 21px;
    text-align: center;
    font-size: 17px;
}

.sidebar-bottom {
    margin-top: auto;
}

.sidebar-user {
    border-top: 1px solid #34506f;
    padding: 20px 8px 10px;
    display: flex;
    align-items: center;
    gap: 11px;
}

.avatar {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    background: #d5b36a;
    color: #142c4d;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    font-size: 15px;
    flex-shrink: 0;
}

.user-info {
    min-width: 0;
}

.user-info strong {
    display: block;
    font-size: 12px;
    margin-bottom: 5px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.user-info small {
    color: #9eafc3;
    font-size: 11px;
}

/* MAIN CONTENT */

.main-content {
    margin-left: 255px;
    min-height: 100vh;
    padding: 30px 38px;
}

.topbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 35px;
}

.page-label {
    color: #a17a36;
    text-transform: uppercase;
    letter-spacing: 1.5px;
    font-size: 10px;
    font-weight: bold;
    margin-bottom: 7px;
}

.topbar h2 {
    color: #17365d;
    font-size: 23px;
}

.logout-btn {
    text-decoration: none;
    background: white;
    color: #526176;
    border: 1px solid #e4e9f0;
    padding: 11px 17px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: bold;
    transition: 0.2s;
}

.logout-btn:hover {
    background: #17365d;
    color: white;
}

/* WELCOME */

.welcome-banner {
    background: linear-gradient(110deg, #17365d, #28527d);
    border-radius: 11px;
    padding: 32px;
    color: white;
    margin-bottom: 28px;
    position: relative;
    overflow: hidden;
}

.welcome-banner::after {
    content: "";
    position: absolute;
    width: 220px;
    height: 220px;
    border: 1px solid rgba(255,255,255,0.1);
    border-radius: 50%;
    right: -55px;
    top: -95px;
}

.welcome-banner h1 {
    font-size: 25px;
    margin-bottom: 11px;
    position: relative;
    z-index: 1;
}

.welcome-banner p {
    color: #d0dbea;
    font-size: 13px;
    line-height: 1.7;
    position: relative;
    z-index: 1;
}

.welcome-tag {
    display: inline-block;
    color: #e3c17e;
    font-size: 10px;
    font-weight: bold;
    letter-spacing: 1.5px;
    margin-bottom: 12px;
}

/* STATISTICS */

.section-title {
    color: #17365d;
    font-size: 17px;
    margin-bottom: 17px;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
    margin-bottom: 32px;
}

.stat-card {
    background: white;
    border: 1px solid #e9edf2;
    border-radius: 9px;
    padding: 21px 18px;
    display: flex;
    align-items: center;
    gap: 13px;
}

.stat-icon {
    width: 43px;
    height: 43px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    flex-shrink: 0;
}

.icon-blue {
    background: #e8f0fa;
    color: #315e91;
}

.icon-orange {
    background: #fff3df;
    color: #b27b22;
}

.icon-purple {
    background: #f0eafa;
    color: #7956a8;
}

.icon-green {
    background: #e5f4eb;
    color: #318457;
}

.stat-info p {
    color: #8490a0;
    font-size: 11px;
    margin-bottom: 7px;
}

.stat-info h3 {
    color: #263a54;
    font-size: 23px;
}

/* GENERAL SECTIONS */

.section {
    background: white;
    border: 1px solid #e8edf2;
    border-radius: 9px;
    margin-bottom: 28px;
    overflow: hidden;
}

.section-header {
    padding: 21px 24px;
    border-bottom: 1px solid #edf0f4;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.section-header h2 {
    color: #17365d;
    font-size: 17px;
}

.section-header p {
    font-size: 11px;
    color: #929dac;
    margin-top: 6px;
}

/* MESSAGES */

.message {
    margin: 20px 24px 0;
    padding: 13px 15px;
    border-radius: 6px;
    font-size: 13px;
    line-height: 1.5;
}

.success {
    background: #e7f5ec;
    color: #26734b;
    border: 1px solid #cce8d6;
}

.error {
    background: #fff0ef;
    color: #b43c35;
    border: 1px solid #f2d0cd;
}

/* FORM */

.form-content {
    padding: 25px;
}

.form-group {
    margin-bottom: 21px;
}

label {
    display: block;
    font-size: 12px;
    font-weight: bold;
    color: #35465b;
    margin-bottom: 9px;
}

input, select, textarea {
    width: 100%;
    border: 1px solid #dce3eb;
    border-radius: 6px;
    padding: 13px 14px;
    font-size: 13px;
    font-family: Arial, sans-serif;
    color: #35465b;
    background: #fcfdff;
    outline: none;
    transition: 0.2s;
}

input:focus, select:focus, textarea:focus {
    border-color: #315d8a;
    background: white;
}

textarea {
    min-height: 125px;
    resize: vertical;
}

textarea::placeholder,
input::placeholder {
    color: #a5afbc;
}

.submit-btn {
    background: #17365d;
    color: white;
    border: none;
    padding: 14px 24px;
    border-radius: 6px;
    font-size: 13px;
    font-weight: bold;
    cursor: pointer;
    transition: 0.2s;
}

.submit-btn:hover {
    background: #294f78;
}

/* COMPLAINT TABLE */

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 650px;
}

th {
    background: #f8fafc;
    color: #758398;
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    font-weight: bold;
}

th, td {
    text-align: left;
    padding: 16px 20px;
    border-bottom: 1px solid #edf0f4;
    font-size: 12px;
}

td {
    color: #526176;
    line-height: 1.6;
}

tbody tr:hover {
    background: #fbfcfe;
}

.description-cell {
    max-width: 240px;
    overflow-wrap: anywhere;
}

.status {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: bold;
    white-space: nowrap;
}

.pending {
    background: #fff3df;
    color: #a16c16;
}

.in-progress {
    background: #e5f2fc;
    color: #286a9c;
}

.resolved {
    background: #e2f4e9;
    color: #28784f;
}

.other-status {
    background: #edf0f4;
    color: #58677a;
}

.empty {
    text-align: center;
    padding: 35px !important;
    color: #8995a5;
}

/* PROFILE */

.profile-content {
    padding: 24px;
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 18px;
}

.profile-item {
    background: #f8fafc;
    border-radius: 7px;
    padding: 17px;
}

.profile-item small {
    display: block;
    color: #8995a5;
    font-size: 11px;
    margin-bottom: 8px;
}

.profile-item strong {
    font-size: 13px;
    color: #35465b;
    overflow-wrap: anywhere;
}

/* FOOTER */

.footer {
    text-align: center;
    color: #9aa5b3;
    font-size: 11px;
    padding: 10px 0 25px;
}

/* RESPONSIVE */

@media(max-width: 1100px) {
    .main-content {
        padding: 25px;
    }

    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media(max-width: 700px) {
    .sidebar {
        width: 68px;
        padding: 22px 8px;
    }

    .logo {
        font-size: 17px;
        padding: 0;
        text-align: center;
    }

    .logo-subtitle,
    .menu-heading,
    .nav-text,
    .user-info {
        display: none;
    }

    .nav-link {
        justify-content: center;
        padding: 14px 5px;
    }

    .nav-icon {
        font-size: 19px;
    }

    .sidebar-user {
        justify-content: center;
        padding: 15px 0;
    }

    .main-content {
        margin-left: 68px;
        padding: 20px 14px;
    }

    .topbar {
        margin-bottom: 22px;
    }

    .topbar h2 {
        font-size: 19px;
    }

    .welcome-banner {
        padding: 23px 18px;
    }

    .welcome-banner h1 {
        font-size: 21px;
    }

    .stats-grid {
        gap: 10px;
    }

    .stat-card {
        padding: 14px 10px;
        gap: 8px;
    }

    .stat-icon {
        width: 34px;
        height: 34px;
        font-size: 16px;
    }

    .stat-info h3 {
        font-size: 19px;
    }

    .stat-info p {
        font-size: 10px;
    }

    .form-content {
        padding: 18px;
    }

    .section-header {
        padding: 18px;
    }

    .profile-content {
        grid-template-columns: 1fr;
        padding: 18px;
    }

    .logout-btn {
        padding: 9px 11px;
        font-size: 11px;
    }
}

@media(max-width: 380px) {
    .stats-grid {
        grid-template-columns: 1fr;
    }
}
</style>
</head>

<body>

<!-- LEFT SIDEBAR -->

<aside class="sidebar">

    <div class="logo">
        Campus<span>Care</span>
    </div>

    <div class="logo-subtitle">
        Campus Management System
    </div>

    <div class="menu-heading">MAIN MENU</div>

    <nav>
        <a href="#dashboard" class="nav-link active">
            <span class="nav-icon">▦</span>
            <span class="nav-text">Dashboard</span>
        </a>

        <a href="#submit" class="nav-link">
            <span class="nav-icon">＋</span>
            <span class="nav-text">Submit Complaint</span>
        </a>

        <a href="#complaints" class="nav-link">
            <span class="nav-icon">▤</span>
            <span class="nav-text">My Complaints</span>
        </a>

        <a href="#profile" class="nav-link">
            <span class="nav-icon">♙</span>
            <span class="nav-text">My Profile</span>
        </a>
    </nav>

    <div class="sidebar-bottom">

        <div class="menu-heading">ACCOUNT</div>

        <a href="logout.php" class="nav-link">
            <span class="nav-icon">⇥</span>
            <span class="nav-text">Logout</span>
        </a>

        <div class="sidebar-user">
            <div class="avatar">
                <?= strtoupper(substr($studentName, 0, 1)) ?>
            </div>

            <div class="user-info">
                <strong><?= htmlspecialchars($studentName) ?></strong>
                <small>Student Account</small>
            </div>
        </div>

    </div>

</aside>

<!-- MAIN CONTENT -->

<main class="main-content">

    <header class="topbar" id="dashboard">

        <div>
            <div class="page-label">STUDENT PORTAL</div>
            <h2>Dashboard Overview</h2>
        </div>

        <a href="logout.php" class="logout-btn">
            ⇥ Logout
        </a>

    </header>

    <!-- WELCOME BANNER -->

    <section class="welcome-banner">

        <div class="welcome-tag">WELCOME TO CAMPUSCARE</div>

        <h1>Hello, <?= htmlspecialchars($studentName) ?>!</h1>

        <p>
            Manage your campus complaints, track their progress
            and help us create a better university environment.
        </p>

    </section>

    <!-- STATISTICS -->

    <h2 class="section-title">Complaint Overview</h2>

    <div class="stats-grid">

        <div class="stat-card">
            <div class="stat-icon icon-blue">▤</div>
            <div class="stat-info">
                <p>Total Complaints</p>
                <h3><?= $total ?></h3>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon icon-orange">◷</div>
            <div class="stat-info">
                <p>Pending</p>
                <h3><?= $pending ?></h3>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon icon-purple">↻</div>
            <div class="stat-info">
                <p>In Progress</p>
                <h3><?= $inProgress ?></h3>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon icon-green">✓</div>
            <div class="stat-info">
                <p>Resolved</p>
                <h3><?= $resolved ?></h3>
            </div>
        </div>

    </div>

    <!-- SUBMIT COMPLAINT -->

    <section class="section" id="submit">

        <div class="section-header">
            <div>
                <h2>Submit a Complaint</h2>
                <p>Tell us about an issue on your campus.</p>
            </div>
        </div>

        <?php if ($message !== ""): ?>
            <div class="message success">
                ✓ <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <?php if ($error !== ""): ?>
            <div class="message error">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <div class="form-content">

            <form method="POST" action="#submit">

                <div class="form-group">

                    <label for="category">
                        Complaint Category
                    </label>

                    <select name="category" id="category" required>

                        <option value="">Select a category</option>

                        <option value="Electricity"
                            <?= (($_POST["category"] ?? "") === "Electricity") ? "selected" : "" ?>>
                            Electricity
                        </option>

                        <option value="Water"
                            <?= (($_POST["category"] ?? "") === "Water") ? "selected" : "" ?>>
                            Water
                        </option>

                        <option value="Classroom"
                            <?= (($_POST["category"] ?? "") === "Classroom") ? "selected" : "" ?>>
                            Classroom
                        </option>

                        <option value="Washroom"
                            <?= (($_POST["category"] ?? "") === "Washroom") ? "selected" : "" ?>>
                            Washroom
                        </option>

                        <option value="Furniture"
                            <?= (($_POST["category"] ?? "") === "Furniture") ? "selected" : "" ?>>
                            Furniture
                        </option>

                        <option value="Other"
                            <?= (($_POST["category"] ?? "") === "Other") ? "selected" : "" ?>>
                            Other
                        </option>

                    </select>

                </div>

                <div class="form-group">

                    <label for="description">
                        Complaint Description
                    </label>

                    <textarea
                        name="description"
                        id="description"
                        placeholder="Describe your issue and mention its location..."
                        required
                    ><?= htmlspecialchars($_POST["description"] ?? "") ?></textarea>

                </div>

                <button type="submit" class="submit-btn">
                    + Submit Complaint
                </button>

            </form>

        </div>

    </section>

    <!-- MY COMPLAINTS -->

    <section class="section" id="complaints">

        <div class="section-header">
            <div>
                <h2>My Complaints</h2>
                <p>View and track all your submitted complaints.</p>
            </div>
        </div>

        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>Complaint ID</th>
                        <th>Category</th>
                        <th>Description</th>
                        <th>Status</th>
                        <th>Date Submitted</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($complaints->num_rows > 0): ?>

                    <?php while ($row = $complaints->fetch_assoc()): ?>

                        <?php
                        $status = $row["status"] ?? "Pending";
                        $statusClass = "other-status";

                        if ($status === "Pending") {
                            $statusClass = "pending";
                        } elseif ($status === "In Progress") {
                            $statusClass = "in-progress";
                        } elseif ($status === "Resolved") {
                            $statusClass = "resolved";
                        }
                        ?>

                        <tr>

                            <td>
                                #<?= htmlspecialchars((string)$row["id"]) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row["category"]) ?>
                            </td>

                            <td class="description-cell">
                                <?= htmlspecialchars($row["description"]) ?>
                            </td>

                            <td>
                                <span class="status <?= $statusClass ?>">
                                    <?= htmlspecialchars($status) ?>
                                </span>
                            </td>

                            <td>
                                <?= htmlspecialchars($row["created_at"] ?? "") ?>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5" class="empty">
                            You haven't submitted any complaints yet.
                            <br><br>
                            Submit your first complaint to get started!
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

    <!-- MY PROFILE -->

    <section class="section" id="profile">

        <div class="section-header">
            <div>
                <h2>My Profile</h2>
                <p>Your registered student account information.</p>
            </div>
        </div>

        <div class="profile-content">

            <div class="profile-item">
                <small>Full Name</small>
                <strong>
                    <?= htmlspecialchars($studentName) ?>
                </strong>
            </div>

            <div class="profile-item">
                <small>Email Address</small>
                <strong>
                    <?= htmlspecialchars($studentEmail) ?>
                </strong>
            </div>

            <div class="profile-item">
                <small>Account Type</small>
                <strong>Student</strong>
            </div>

            <div class="profile-item">
                <small>Account ID</small>
                <strong>
                    #<?= htmlspecialchars((string)$studentId) ?>
                </strong>
            </div>

        </div>

    </section>

    <footer class="footer">
        © 2026 CampusCare | University Complaint Management System
    </footer>

</main>

</body>
</html>

<?php
$stmt->close();
?>
