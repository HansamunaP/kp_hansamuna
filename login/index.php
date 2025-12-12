<?php
session_start();
include "db.php";

error_reporting(E_ALL);
ini_set('display_errors', 1);

$activeForm = 'login';
$errorLogin = '';
$errorRegister = '';
$successRegister = '';

// REGISTER - HANYA USER
if (isset($_POST['register'])) {
    $activeForm = 'register';
    $name     = trim($_POST['name']);
    $email    = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($name) || empty($email) || empty($password)) {
        $errorRegister = "Semua field wajib diisi!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorRegister = "Format email tidak valid!";
    } elseif (strlen($password) < 6) {
        $errorRegister = "Password minimal 6 karakter!";
    } else {
        $hashed = password_hash($password, PASSWORD_DEFAULT);

        // Cek email sudah terdaftar atau belum
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $check = $stmt->get_result();
        if ($check->num_rows > 0) {
            $errorRegister = "Email sudah terdaftar!";
        } else {
            // HANYA BISA DAFTAR SEBAGAI USER
            $role = 'user';
            $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $name, $email, $hashed, $role);
            if ($stmt->execute()) {
                $successRegister = "Registrasi berhasil! Silakan login.";
                $activeForm = 'login';
            } else {
                $errorRegister = "Gagal registrasi: " . $conn->error;
            }
        }
        $stmt->close();
    }
}

// LOGIN
if (isset($_POST['login'])) {
    $activeForm = 'login';
    $email    = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $errorLogin = "Email dan password wajib diisi!";
    } else {
        $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user'] = $user['name'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['email'] = $user['email'];

                // Arahkan sesuai role
                if ($user['role'] === 'admin') {
                    header("Location: admin.php");
                } elseif ($user['role'] === 'penjualan') {
                    header("Location: admin_penjualan.php");
                } elseif ($user['role'] === 'stok') {
                    header("Location: admin_stok.php");
                } elseif ($user['role'] === 'payment') {
                    header("Location: admin_payment.php");
                } else {
                    header("Location: dashboard.php");
                }
                exit;
            } else {
                $errorLogin = "Password salah!";
            }
        } else {
            $errorLogin = "Email tidak ditemukan!";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login & Register</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            background: linear-gradient(135deg, #08868f, #a467ff);
        }

        .container {
            position: relative;
            width: 350px;
            background: #fff;
            border-radius: 15px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
            overflow: hidden;
        }

        .forms {
            display: flex;
            width: 200%;
            transition: transform 0.5s ease;
        }

        form {
            width: 50%;
            padding: 40px;
        }

        h2 {
            text-align: center;
            margin-bottom: 20px;
            color: #333;
        }

        .input-box {
            margin-bottom: 15px;
        }

        .input-box input {
            width: 100%;
            padding: 10px 15px;
            border: 1px solid #ccc;
            border-radius: 8px;
            outline: none;
        }

        .btn {
            width: 100%;
            padding: 10px;
            border: none;
            border-radius: 8px;
            background: #ff7e5f;
            color: white;
            font-size: 16px;
            cursor: pointer;
        }

        .btn:hover {
            background: #e06b52;
        }

        .toggle {
            text-align: center;
            margin-top: 10px;
            font-size: 14px;
        }

        .toggle a {
            color: #ff7e5f;
            text-decoration: none;
            font-weight: bold;
            cursor: pointer;
        }

        .message {
            text-align: center;
            margin-bottom: 10px;
            color: red;
        }

        .success {
            color: green;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="forms" id="forms">
            <!-- Login Form -->
            <form method="POST" action="">
                <h2>Login</h2>
                <?php if (!empty($errorLogin)) echo "<div class='message'>$errorLogin</div>"; ?>
                <?php if (!empty($successRegister)) echo "<div class='message success'>$successRegister</div>"; ?>
                <div class="input-box">
                    <input type="email" name="email" placeholder="Email" required>
                </div>
                <div class="input-box">
                    <input type="password" name="password" placeholder="Password" required>
                </div>
                <button type="submit" name="login" class="btn">Login</button>
                <div class="toggle">
                    Belum punya akun? <a onclick="showRegister()">Daftar</a>
                </div>
                <div class="toggle">
                    <a href="beranda.php">Kembali ke Beranda</a>
                </div>
            </form>

            <!-- Register Form - HANYA USER -->
            <form method="POST" action="">
                <h2>Register</h2>
                <?php if (!empty($errorRegister)) echo "<div class='message'>$errorRegister</div>"; ?>
                <div class="input-box">
                    <input type="text" name="name" placeholder="Nama Lengkap" required>
                </div>
                <div class="input-box">
                    <input type="email" name="email" placeholder="Email" required>
                </div>
                <div class="input-box">
                    <input type="password" name="password" placeholder="Password" required>
                </div>
                <button type="submit" name="register" class="btn">Register</button>
                <div class="toggle">
                    Sudah punya akun? <a onclick="showLogin()">Login</a>
                </div>
                <div class="toggle">
                    <a href="beranda.php">Kembali ke Beranda</a>
                </div>
            </form>
        </div>
    </div>

    <script>
        const forms = document.getElementById('forms');

        function showRegister() {
            forms.style.transform = 'translateX(-50%)';
        }

        function showLogin() {
            forms.style.transform = 'translateX(0%)';
        }

        <?php if ($activeForm === 'register'): ?>
            showRegister();
        <?php else: ?>
            showLogin();
        <?php endif; ?>
    </script>
</body>
</html>