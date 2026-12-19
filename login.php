
<?php
session_start();
require_once "config.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    $stmt = $conn->prepare(
        "SELECT id, name, email, password, role
         FROM users WHERE email = ?"
    );

    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();

        if (
            password_verify($password, $user["password"]) &&
            in_array($user["role"], ["student", "admin"])
        ) {
            session_regenerate_id(true);

            $_SESSION["user_id"] = $user["id"];
            $_SESSION["name"] = $user["name"];
            $_SESSION["email"] = $user["email"];
            $_SESSION["role"] = $user["role"];

            $stmt->close();

            if ($user["role"] === "admin") {
                header("Location: admin.php");
            } else {
                header("Location: student.php");
            }
            exit;
        }
    }

    $error = "Invalid email address or password.";
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sign In | CampusCare</title>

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
    justify-content: center;
    align-items: center;
    padding: 35px 20px;
    color: #26364a;
}

.main-wrapper {
    width: 100%;
    max-width: 1000px;
    min-height: 590px;
    background: white;
    display: grid;
    grid-template-columns: 1fr 1fr;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 18px 55px rgba(24, 45, 72, 0.12);
}

/* LEFT PANEL */

.left-panel {
    background: #17365d;
    color: white;
    padding: 48px 42px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    position: relative;
    overflow: hidden;
}

.left-panel::after {
    content: "";
    position: absolute;
    width: 300px;
    height: 300px;
    border: 1px solid rgba(255,255,255,0.09);
    border-radius: 50%;
    right: -125px;
    bottom: -100px;
}

.left-panel::before {
    content: "";
    position: absolute;
    width: 190px;
    height: 190px;
    border: 1px solid rgba(255,255,255,0.09);
    border-radius: 50%;
    right: -70px;
    bottom: -45px;
}

.brand {
    font-size: 27px;
    font-weight: bold;
    letter-spacing: -0.5px;
}

.brand span {
    color: #e2b45c;
}

.brand-subtitle {
    font-size: 11px;
    letter-spacing: 2px;
    color: #c2cfde;
    margin-top: 9px;
    text-transform: uppercase;
}

.intro {
    position: relative;
    z-index: 1;
    margin-top: -25px;
}

.intro .small-heading {
    color: #e2b45c;
    text-transform: uppercase;
    font-size: 11px;
    letter-spacing: 2px;
    font-weight: bold;
    margin-bottom: 18px;
}

.intro h1 {
    font-size: 35px;
    line-height: 1.3;
    margin-bottom: 19px;
    max-width: 350px;
}

.intro p {
    color: #c6d2e0;
    font-size: 14px;
    line-height: 1.9;
    max-width: 340px;
}

.left-footer {
    position: relative;
    z-index: 1;
    color: #aebed0;
    font-size: 12px;
    border-top: 1px solid rgba(255,255,255,0.15);
    padding-top: 20px;
}

/* RIGHT PANEL */

.right-panel {
    padding: 65px 55px;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.form-heading {
    margin-bottom: 34px;
}

.form-heading .welcome {
    color: #b48a42;
    font-size: 12px;
    font-weight: bold;
    text-transform: uppercase;
    letter-spacing: 1.5px;
    margin-bottom: 12px;
}

.form-heading h2 {
    color: #17365d;
    font-size: 30px;
    margin-bottom: 11px;
}

.form-heading p {
    color: #8490a0;
    font-size: 13px;
    line-height: 1.7;
}

.form-group {
    margin-bottom: 22px;
}

label {
    display: block;
    font-size: 13px;
    font-weight: bold;
    color: #35465b;
    margin-bottom: 10px;
}

.input-wrap {
    position: relative;
}

.input-wrap input {
    width: 100%;
    height: 50px;
    border: 1px solid #dce2e9;
    border-radius: 6px;
    padding: 0 15px;
    font-size: 14px;
    color: #26364a;
    outline: none;
    background: #fbfcfe;
    transition: border-color 0.2s, background 0.2s;
}

.input-wrap input:focus {
    border-color: #315d8a;
    background: white;
}

.input-wrap input::placeholder {
    color: #a7b0bb;
}

.error {
    background: #fff0f0;
    border-left: 3px solid #c54b4b;
    color: #a52b2b;
    padding: 13px;
    font-size: 13px;
    margin-bottom: 22px;
    border-radius: 4px;
}

.login-button {
    width: 100%;
    height: 50px;
    border: none;
    border-radius: 6px;
    background: #17365d;
    color: white;
    font-size: 14px;
    font-weight: bold;
    cursor: pointer;
    margin-top: 8px;
    transition: background 0.2s;
}

.login-button:hover {
    background: #294f78;
}

.register {
    text-align: center;
    margin-top: 27px;
    font-size: 13px;
    color: #8490a0;
}

.register a {
    color: #17365d;
    text-decoration: none;
    font-weight: bold;
    margin-left: 3px;
}

.register a:hover {
    text-decoration: underline;
}

.form-footer {
    text-align: center;
    margin-top: 55px;
    color: #a0aab6;
    font-size: 11px;
}

/* RESPONSIVE */

@media(max-width: 700px) {
    body {
        padding: 15px;
    }

    .main-wrapper {
        max-width: 430px;
        grid-template-columns: 1fr;
    }

    .left-panel {
        min-height: 230px;
        padding: 28px;
    }

    .intro {
        margin-top: 35px;
    }

    .intro h1 {
        font-size: 25px;
    }

    .intro p {
        font-size: 12px;
    }

    .left-footer {
        display: none;
    }

    .right-panel {
        padding: 35px 28px;
    }

    .form-footer {
        margin-top: 35px;
    }
}
</style>
</head>

<body>

<div class="main-wrapper">

    <div class="left-panel">

        <div>
            <div class="brand">Campus<span>Care</span></div>
            <div class="brand-subtitle">Campus Management System</div>
        </div>

        <div class="intro">
            <div class="small-heading">Your Campus, Your Voice</div>

            <h1>A Better Way to Manage Campus Complaints.</h1>

            <p>
                Report campus issues, stay updated on their progress
                and help make your university a better place.
            </p>
        </div>

        <div class="left-footer">
            University Complaint Management System
        </div>

    </div>

    <div class="right-panel">

        <div class="form-heading">
            <div class="welcome">Welcome Back</div>
            <h2>Sign In</h2>
            <p>Enter your account details to access CampusCare.</p>
        </div>

        <?php if ($error !== ""): ?>
            <div class="error">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="form-group">
                <label for="email">Email Address</label>

                <div class="input-wrap">
                    <input
                        type="email"
                        name="email"
                        id="email"
                        placeholder="name@example.com"
                        required
                    >
                </div>
            </div>

            <div class="form-group">
                <label for="password">Password</label>

                <div class="input-wrap">
                    <input
                        type="password"
                        name="password"
                        id="password"
                        placeholder="Enter your password"
                        required
                    >
                </div>
            </div>

            <button type="submit" class="login-button">
                Sign In to Your Account
            </button>

        </form>

        <div class="register">
            New to CampusCare?
            <a href="register.php">Create an Account</a>
        </div>

        <div class="form-footer">
            © 2026 CampusCare. All rights reserved.
        </div>

    </div>

</div>

</body>
</html>
