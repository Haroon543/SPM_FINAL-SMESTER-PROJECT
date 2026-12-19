
<?php
session_start();
require_once "config.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.php");
    exit;
}

// Update complaint status
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_status"])) {

    $complaint_id = (int)$_POST["complaint_id"];
    $status = $_POST["status"];

    $allowed_statuses = ["Pending", "In Progress", "Resolved"];

    if (in_array($status, $allowed_statuses, true)) {
        $stmt = $conn->prepare(
            "UPDATE complaints SET status = ? WHERE id = ?"
        );

        $stmt->bind_param("si", $status, $complaint_id);
        $stmt->execute();
        $stmt->close();
    }

    header("Location: admin.php");
    exit;
}

// Dashboard statistics
$total = $conn->query(
    "SELECT COUNT(*) AS total FROM complaints"
)->fetch_assoc()["total"];

$pending = $conn->query(
    "SELECT COUNT(*) AS total FROM complaints WHERE status='Pending'"
)->fetch_assoc()["total"];

$progress = $conn->query(
    "SELECT COUNT(*) AS total FROM complaints WHERE status='In Progress'"
)->fetch_assoc()["total"];

$resolved = $conn->query(
    "SELECT COUNT(*) AS total FROM complaints WHERE status='Resolved'"
)->fetch_assoc()["total"];

// All complaints
$complaints = $conn->query(
    "SELECT complaints.*, users.name AS student_name
     FROM complaints
     JOIN users ON complaints.student_id = users.id
     ORDER BY complaints.id DESC"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Admin Dashboard | CampusCare</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f5f6f8;
    color: #26364a;
}

.sidebar {
    width: 250px;
    height: 100vh;
    background: #142d4e;
    color: white;
    position: fixed;
    left: 0;
    top: 0;
    padding: 28px 18px;
}

.logo {
    font-size: 25px;
    font-weight: bold;
    padding: 0 12px 35px;
    color: white;
}

.logo span {
    color: #d7aa58;
}

.menu-title {
    font-size: 11px;
    color: #91a3b9;
    margin: 15px 12px;
    letter-spacing: 1px;
}

.sidebar a {
    display: block;
    text-decoration: none;
    color: #c5d0dd;
    padding: 14px 13px;
    border-radius: 6px;
    margin-bottom: 7px;
    font-size: 14px;
    transition: .2s;
}

.sidebar a:hover,
.sidebar a.active {
    background: #294b72;
    color: white;
}

.sidebar .logout {
    position: absolute;
    bottom: 25px;
    left: 18px;
    right: 18px;
    background: #294b72;
    color: white;
}

.main {
    margin-left: 250px;
    min-height: 100vh;
}

.topbar {
    height: 75px;
    background: white;
    border-bottom: 1px solid #e9edf2;
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0 35px;
}

.topbar h2 {
    color: #17365d;
    font-size: 20px;
}

.admin-info {
    font-size: 13px;
    color: #64748b;
}

.admin-info strong {
    color: #17365d;
}

.content {
    padding: 35px;
    max-width: 1500px;
    margin: auto;
}

.welcome {
    margin-bottom: 28px;
}

.welcome h1 {
    color: #17365d;
    font-size: 27px;
    margin-bottom: 8px;
}

.welcome p {
    color: #8290a2;
    font-size: 14px;
}

.cards {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
    margin-bottom: 30px;
}

.card {
    background: white;
    padding: 24px;
    border-radius: 9px;
    border: 1px solid #e8edf2;
    border-top: 4px solid #315d8a;
    box-shadow: 0 3px 12px rgba(20,45,78,.03);
}

.card:nth-child(2) {
    border-top-color: #d69b32;
}

.card:nth-child(3) {
    border-top-color: #4388bd;
}

.card:nth-child(4) {
    border-top-color: #37966c;
}

.card h3 {
    font-size: 13px;
    font-weight: normal;
    color: #7b8797;
    margin-bottom: 15px;
}

.card p {
    font-size: 32px;
    font-weight: bold;
    color: #17365d;
}

.section {
    background: white;
    border: 1px solid #e8edf2;
    border-radius: 9px;
    overflow: hidden;
    box-shadow: 0 3px 12px rgba(20,45,78,.03);
}

.section-header {
    padding: 22px 25px;
    border-bottom: 1px solid #edf0f4;
}

.section-header h2 {
    color: #17365d;
    font-size: 18px;
    margin-bottom: 6px;
}

.section-header p {
    color: #8995a5;
    font-size: 12px;
}

.table-container {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 850px;
}

th, td {
    padding: 16px 20px;
    text-align: left;
    border-bottom: 1px solid #edf0f4;
    font-size: 13px;
}

th {
    background: #f8fafc;
    color: #738196;
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: .4px;
}

td {
    color: #45566c;
}

.student-name {
    font-weight: bold;
    color: #17365d;
}

.description {
    max-width: 230px;
    line-height: 1.5;
}

.status {
    display: inline-block;
    padding: 7px 11px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: bold;
    white-space: nowrap;
}

.pending {
    background: #fff3dc;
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

.status-form {
    display: flex;
    gap: 7px;
    align-items: center;
}

.status-form select {
    padding: 8px;
    border: 1px solid #dce3eb;
    border-radius: 5px;
    color: #45566c;
    font-size: 12px;
    background: white;
}

.status-form button {
    padding: 8px 11px;
    background: #17365d;
    color: white;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-size: 11px;
}

.status-form button:hover {
    background: #294f78;
}

.empty {
    text-align: center;
    padding: 40px;
    color: #8995a5;
}

.footer {
    text-align: center;
    padding: 25px;
    color: #929eac;
    font-size: 12px;
}

@media(max-width: 1100px) {
    .cards {
        grid-template-columns: repeat(2, 1fr);
    }

    .content {
        padding: 25px;
    }
}

@media(max-width: 650px) {
    .sidebar {
        width: 65px;
        padding: 20px 8px;
    }

    .logo {
        font-size: 0;
        padding: 10px 5px 30px;
    }

    .logo span {
        font-size: 22px;
    }

    .sidebar a {
        font-size: 0;
        text-align: center;
        padding: 15px 5px;
    }

    .sidebar a::first-letter {
        font-size: 14px;
    }

    .menu-title {
        display: none;
    }

    .sidebar .logout {
        left: 8px;
        right: 8px;
    }

    .main {
        margin-left: 65px;
    }

    .topbar {
        padding: 0 15px;
    }

    .topbar h2 {
        font-size: 16px;
    }

    .admin-info {
        font-size: 11px;
    }

    .content {
        padding: 20px 12px;
    }

    .cards {
        gap: 10px;
    }

    .card {
        padding: 16px;
    }

    .card p {
        font-size: 25px;
    }

    .welcome h1 {
        font-size: 22px;
    }
}

@media(max-width: 380px) {
    .cards {
        grid-template-columns: 1fr;
    }
}
</style>
</head>

<body>

<aside class="sidebar">

    <div class="logo">Campus<span>Care</span></div>

    <div class="menu-title">ADMIN MENU</div>

    <a href="admin.php" class="active">Dashboard</a>
    <a href="#complaints">All Complaints</a>

    <a href="logout.php" class="logout">Logout</a>

</aside>

<main class="main">

    <header class="topbar">
        <h2>Admin Dashboard</h2>

        <div class="admin-info">
            Welcome, <strong>
                <?= htmlspecialchars($_SESSION["name"]) ?>
            </strong>
        </div>
    </header>

    <div class="content">

        <div class="welcome">
            <h1>Dashboard Overview</h1>
            <p>Monitor and manage all university complaints.</p>
        </div>

        <div class="cards">

            <div class="card">
                <h3>Total Complaints</h3>
                <p><?= (int)$total ?></p>
            </div>

            <div class="card">
                <h3>Pending Complaints</h3>
                <p><?= (int)$pending ?></p>
            </div>

            <div class="card">
                <h3>In Progress</h3>
                <p><?= (int)$progress ?></p>
            </div>

            <div class="card">
                <h3>Resolved</h3>
                <p><?= (int)$resolved ?></p>
            </div>

        </div>

        <div class="section" id="complaints">

            <div class="section-header">
                <h2>All Complaints</h2>
                <p>View student complaints and update their status.</p>
            </div>

            <div class="table-container">

                <table>

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Student</th>
                            <th>Description</th>
                            <th>Category</th>
                            <th>Status</th>
                            <th>Update Status</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($complaints && $complaints->num_rows > 0): ?>

                        <?php while ($row = $complaints->fetch_assoc()): ?>

                            <?php
                            $statusClass = "pending";

                            if ($row["status"] === "In Progress") {
                                $statusClass = "in-progress";
                            } elseif ($row["status"] === "Resolved") {
                                $statusClass = "resolved";
                            }
                            ?>

                            <tr>

                                <td>#<?= (int)$row["id"] ?></td>

                                <td class="student-name">
                                    <?= htmlspecialchars($row["student_name"]) ?>
                                </td>

                                <td class="description">
                                    <?= htmlspecialchars($row["description"] ?? "") ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row["category"]) ?>
                                </td>

                                <td>
                                    <span class="status <?= $statusClass ?>">
                                        <?= htmlspecialchars($row["status"]) ?>
                                    </span>
                                </td>

                                <td>

                                    <form method="POST" class="status-form">

                                        <input
                                            type="hidden"
                                            name="complaint_id"
                                            value="<?= (int)$row["id"] ?>"
                                        >

                                        <select name="status" required>
                                            <option value="Pending"
                                                <?= $row["status"] === "Pending" ? "selected" : "" ?>>
                                                Pending
                                            </option>

                                            <option value="In Progress"
                                                <?= $row["status"] === "In Progress" ? "selected" : "" ?>>
                                                In Progress
                                            </option>

                                            <option value="Resolved"
                                                <?= $row["status"] === "Resolved" ? "selected" : "" ?>>
                                                Resolved
                                            </option>
                                        </select>

                                        <button type="submit" name="update_status">
                                            Save
                                        </button>

                                    </form>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6" class="empty">
                                No complaints submitted yet.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

    <div class="footer">
        CampusCare | University Complaint Management System
    </div>

</main>

</body>
</html>
