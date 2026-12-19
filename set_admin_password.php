
<?php
require_once "config.php";

$email = "student@test.com";
$newPassword = "Admin@123";

$hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

$stmt = $conn->prepare(
    "UPDATE users SET password = ? WHERE email = ? AND role = 'admin'"
);

$stmt->bind_param("ss", $hashedPassword, $email);
$stmt->execute();

if ($stmt->affected_rows > 0) {
    echo "Admin password updated successfully!";
} else {
    echo "No account updated. Check email and admin role.";
}

$stmt->close();
?>
