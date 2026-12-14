
<?php
session_start();

ini_set('display_errors', '0');
error_reporting(E_ALL);

$error = '';
$success = '';

/*
================================================
CHECK WHETHER AN OTP WAS ACTUALLY SENT
================================================
*/

if (
    !isset(
        $_SESSION['vlast_otp_hash'],
        $_SESSION['vlast_otp_email'],
        $_SESSION['vlast_otp_expiry']
    )
) {
    header("Location: forgot_password.php");
    exit;
}

/*
================================================
CHECK OTP EXPIRY
================================================
*/

if (time() > $_SESSION['vlast_otp_expiry']) {

    unset(
        $_SESSION['vlast_otp_hash'],
        $_SESSION['vlast_otp_email'],
        $_SESSION['vlast_otp_expiry'],
        $_SESSION['vlast_otp_attempts']
    );

    $error = "Your OTP has expired. Please request a new one.";
}

/*
================================================
VERIFY OTP
================================================
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$error) {

    $enteredOTP = trim($_POST['otp'] ?? '');

    if (!preg_match('/^[0-9]{6}$/', $enteredOTP)) {

        $error = "Enter a valid six-digit OTP.";

    } else {

        $attempts = (int)($_SESSION['vlast_otp_attempts'] ?? 0);

        if ($attempts >= 5) {

            unset(
                $_SESSION['vlast_otp_hash'],
                $_SESSION['vlast_otp_email'],
                $_SESSION['vlast_otp_expiry'],
                $_SESSION['vlast_otp_attempts']
            );

            $error = "Too many incorrect attempts. Request a new OTP.";

        } elseif (
            password_verify(
                $enteredOTP,
                $_SESSION['vlast_otp_hash']
            )
        ) {

            // Mark this email as verified
            $verifiedEmail = $_SESSION['vlast_otp_email'];

            unset(
                $_SESSION['vlast_otp_hash'],
                $_SESSION['vlast_otp_expiry'],
                $_SESSION['vlast_otp_attempts']
            );

            $_SESSION['vlast_otp_verified'] = true;
            $_SESSION['vlast_verified_email'] = $verifiedEmail;

            session_regenerate_id(true);

            header("Location: reset_password.php");
            exit;

        } else {

            $_SESSION['vlast_otp_attempts'] = $attempts + 1;

            $remaining = 5 - $_SESSION['vlast_otp_attempts'];

            $error = "Incorrect OTP. You have " .
                $remaining . " attempt(s) remaining.";
        }
    }
}

/*
================================================
MASK EMAIL ADDRESS
================================================
*/

$email = $_SESSION['vlast_otp_email'] ?? '';

$parts = explode('@', $email);

$maskedEmail = $email;

if (count($parts) === 2) {

    $name = $parts[0];

    $maskedName = substr($name, 0, 2) .
        str_repeat('*', max(2, strlen($name) - 2));

    $maskedEmail = $maskedName . '@' . $parts[1];
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Verify OTP | Vlast</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    min-height: 100vh;
    background: #f4f4f4;
    font-family: Arial, sans-serif;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
    color: #111;
}

.verify-container {
    width: 100%;
    max-width: 430px;
    background: #fff;
    padding: 40px 32px;
    border-radius: 14px;
    box-shadow: 0 15px 50px rgba(0,0,0,.07);
}

.logo {
    text-align: center;
    font-size: 30px;
    font-weight: 900;
    letter-spacing: 7px;
    margin-bottom: 35px;
}

.icon {
    width: 65px;
    height: 65px;
    border: 1px solid #ddd;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 22px;
    font-size: 25px;
}

h2 {
    text-align: center;
    font-size: 25px;
    margin-bottom: 12px;
}

.description {
    text-align: center;
    color: #777;
    font-size: 14px;
    line-height: 1.7;
    margin-bottom: 25px;
}

.email {
    color: #111;
    font-weight: bold;
}

input {
    width: 100%;
    height: 60px;
    border: 1px solid #ddd;
    border-radius: 9px;
    text-align: center;
    font-size: 27px;
    font-weight: bold;
    letter-spacing: 12px;
    outline: none;
    margin-bottom: 18px;
}

input:focus {
    border-color: #111;
}

button {
    width: 100%;
    padding: 17px;
    background: #111;
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 15px;
    font-weight: bold;
    cursor: pointer;
    transition: .2s;
}

button:hover {
    background: #333;
}

.message {
    padding: 13px;
    border-radius: 7px;
    margin-bottom: 18px;
    font-size: 13px;
    line-height: 1.5;
    text-align: center;
}

.error {
    background: #fff0f0;
    color: #c00000;
}

.success {
    background: #edfff2;
    color: #167532;
}

.footer {
    text-align: center;
    margin-top: 25px;
    font-size: 13px;
    color: #888;
}

.footer a {
    color: #111;
    font-weight: bold;
    text-decoration: none;
}

@media(max-width: 480px) {
    .verify-container {
        padding: 32px 22px;
    }
}

</style>

</head>

<body>

<div class="verify-container">

    <div class="logo">VLAST</div>

    <div class="icon">✉</div>

    <h2>Verify your email</h2>

    <p class="description">
        We've sent a six-digit verification code to
        <span class="email">
            <?= htmlspecialchars($maskedEmail, ENT_QUOTES, 'UTF-8') ?>
        </span>.
        Enter the code below to continue.
    </p>

    <?php if ($error): ?>

        <div class="message error">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>

    <?php endif; ?>

    <?php if ($success): ?>

        <div class="message success">
            <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
        </div>

    <?php endif; ?>

    <?php if (isset($_SESSION['vlast_otp_hash'])): ?>

        <form method="POST">

            <input
                type="text"
                name="otp"
                placeholder="000000"
                maxlength="6"
                minlength="6"
                pattern="[0-9]{6}"
                inputmode="numeric"
                autocomplete="one-time-code"
                required
                autofocus
            >

            <button type="submit">
                Verify OTP
            </button>

        </form>

    <?php endif; ?>

    <div class="footer">
        Didn't receive the code?
        <a href="forgot_password.php">Request another OTP</a>
    </div>

</div>

</body>
</html>
