
<?php
session_start();
require_once "config.php";

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $name = trim($_POST["name"]);
    $email = trim($_POST["email"]);
    $password = $_POST["password"];

    if ($name == "" || $email == "" || strlen($password) < 6) {
        $message = "Please enter valid details. Password must be at least 6 characters.";
        $messageType = "error";
    } else {

        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        $result = $check->get_result();

        if ($result->num_rows > 0) {
            $message = "Email already registered!";
            $messageType = "error";
        } else {

            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $conn->prepare(
                "INSERT INTO users (name, email, password, role)
                 VALUES (?, ?, ?, 'student')"
            );

            $stmt->bind_param("sss", $name, $email, $hashedPassword);

            if ($stmt->execute()) {
                $message = "Registration successful! You can now login.";
                $messageType = "success";
            } else {
                $message = "Registration failed. Please try again.";
                $messageType = "error";
            }

            $stmt->close();
        }

        $check->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account | CampusCare</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            background: #eef1f5;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 25px;
            color: #202b3c;
        }

        .main-container {
            width: 100%;
            max-width: 1000px;
            min-height: 620px;
            background: #fff;
            display: grid;
            grid-template-columns: 0.9fr 1.1fr;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 15px 45px rgba(22, 38, 60, 0.12);
        }

        .brand-panel {
            background: #142c4d;
            color: white;
            padding: 55px 45px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .brand {
            font-size: 25px;
            font-weight: bold;
            letter-spacing: 0.5px;
        }

        .brand span {
            color: #d5b36a;
        }

        .brand-content {
            max-width: 340px;
        }

        .brand-content .eyebrow {
            color: #d5b36a;
            font-size: 12px;
            font-weight: bold;
            letter-spacing: 2px;
            margin-bottom: 18px;
        }

        .brand-content h1 {
            font-size: 36px;
            line-height: 1.25;
            margin-bottom: 20px;
            font-weight: 600;
        }

        .brand-content p {
            color: #c5d0de;
            font-size: 15px;
            line-height: 1.8;
        }

        .brand-footer {
            color: #aebdd0;
            font-size: 12px;
        }

        .form-panel {
            padding: 55px 65px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .form-heading {
            margin-bottom: 30px;
        }

        .form-heading h2 {
            font-size: 29px;
            color: #172f50;
            margin-bottom: 10px;
        }

        .form-heading p {
            color: #788495;
            font-size: 14px;
            line-height: 1.6;
        }

        .message {
            padding: 12px 14px;
            border-radius: 6px;
            font-size: 13px;
            margin-bottom: 20px;
            line-height: 1.5;
        }

        .success {
            background: #e8f5ed;
            color: #217346;
            border: 1px solid #c8e8d3;
        }

        .error {
            background: #fff0ef;
            color: #b43c35;
            border: 1px solid #f2d0cd;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            font-size: 13px;
            font-weight: bold;
            color: #34445a;
            margin-bottom: 9px;
        }

        input {
            width: 100%;
            height: 48px;
            padding: 0 14px;
            border: 1px solid #dce2e9;
            border-radius: 6px;
            font-size: 14px;
            outline: none;
            background: #fff;
            transition: border 0.2s;
        }

        input:focus {
            border-color: #234c7c;
        }

        input::placeholder {
            color: #a3adba;
        }

        button {
            width: 100%;
            height: 49px;
            background: #173b70;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
            margin-top: 5px;
            transition: background 0.2s;
        }

        button:hover {
            background: #24579b;
        }

        .login-link {
            text-align: center;
            margin-top: 25px;
            color: #7a8797;
            font-size: 13px;
        }

        .login-link a {
            color: #173b70;
            text-decoration: none;
            font-weight: bold;
        }

        .login-link a:hover {
            text-decoration: underline;
        }

        @media (max-width: 700px) {
            body {
                padding: 15px;
            }

            .main-container {
                grid-template-columns: 1fr;
            }

            .brand-panel {
                padding: 30px;
                min-height: 230px;
            }

            .brand-content {
                margin-top: 35px;
            }

            .brand-content h1 {
                font-size: 27px;
            }

            .brand-footer {
                margin-top: 25px;
            }

            .form-panel {
                padding: 35px 28px;
            }
        }
    </style>
</head>

<body>

<div class="main-container">

    <div class="brand-panel">

        <div class="brand">
            Campus<span>Care</span>
        </div>

        <div class="brand-content">
            <div class="eyebrow">JOIN YOUR CAMPUS COMMUNITY</div>

            <h1>Your Campus, Your Voice.</h1>

            <p>
                Create your student account and help make
                your university a better place.
                Report issues and stay updated on their progress.
            </p>
        </div>

        <div class="brand-footer">
            CampusCare &copy; 2026. All rights reserved.
        </div>

    </div>

    <div class="form-panel">

        <div class="form-heading">
            <h2>Create Account</h2>
            <p>Register as a student to get started with CampusCare.</p>
        </div>

        <?php if ($message != ""): ?>
            <div class="message <?= $messageType ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="form-group">
                <label for="name">Full Name</label>
                <input
                    type="text"
                    id="name"
                    name="name"
                    placeholder="Enter your full name"
                    value="<?= htmlspecialchars($_POST['name'] ?? '') ?>"
                    required>
            </div>

            <div class="form-group">
                <label for="email">Email Address</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Enter your email address"
                    value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                    required>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Minimum 6 characters"
                    minlength="6"
                    required>
            </div>

            <button type="submit">Create Student Account</button>

        </form>

        <div class="login-link">
            Already have an account?
            <a href="login.php">Sign In</a>
        </div>

    </div>

</div>

</body>
</html>
