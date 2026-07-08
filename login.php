<?php
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/Storage.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Nếu đã đăng nhập sẵn rồi thì chuyển về trang chủ
if (isset($_SESSION['authenticated']) && $_SESSION['authenticated'] === true) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    if (!empty($password)) {
        $storage = new Storage();
        $settings = $storage->getSettings();
        $hash = isset($settings['password_hash']) ? $settings['password_hash'] : password_hash('123456', PASSWORD_DEFAULT);

        if (password_verify($password, $hash)) {
            $_SESSION['authenticated'] = true;
            header('Location: index.php');
            exit;
        } else {
            $error = 'Mật khẩu bảo mật không chính xác!';
        }
    } else {
        $error = 'Vui lòng nhập mật khẩu!';
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập - FinanceFlow</title>
    <!-- Thư viện CSS Bootstrap 5 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --bg-color: #0f172a;
            --card-bg: rgba(30, 41, 59, 0.7);
            --card-border: rgba(255, 255, 255, 0.08);
            --text-primary: #f1f5f9;
            --text-secondary: #94a3b8;
            --primary-color: #4f46e5;
            --primary-hover: #4338ca;
            --input-bg: rgba(15, 23, 42, 0.6);
            --input-border: rgba(255, 255, 255, 0.1);
        }

        body {
            font-family: 'Outfit', sans-serif;
            background-color: var(--bg-color);
            color: var(--text-primary);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            padding: 20px;
            overflow: hidden;
            position: relative;
        }

        /* Hiệu ứng bong bóng nền nghệ thuật */
        .bg-glow-1, .bg-glow-2 {
            position: absolute;
            width: 300px;
            height: 300px;
            border-radius: 50%;
            filter: blur(100px);
            opacity: 0.15;
            z-index: 1;
        }
        .bg-glow-1 {
            background-color: #4f46e5;
            top: 20%;
            left: 25%;
        }
        .bg-glow-2 {
            background-color: #ec4899;
            bottom: 20%;
            right: 25%;
        }

        .login-container {
            width: 100%;
            max-width: 420px;
            z-index: 2;
        }

        .login-card {
            background: var(--card-bg);
            backdrop-filter: blur(16px);
            border: 1px solid var(--card-border);
            border-radius: 24px;
            padding: 40px 32px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
        }

        .brand-logo {
            width: 48px;
            height: 48px;
            background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%);
            color: #ffffff;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            margin: 0 auto 20px auto;
            box-shadow: 0 8px 16px rgba(79, 70, 229, 0.3);
        }

        .form-control {
            background-color: var(--input-bg);
            border: 1px solid var(--input-border);
            color: var(--text-primary);
            border-radius: 12px;
            padding: 12px 16px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .form-control:focus {
            background-color: var(--input-bg);
            border-color: var(--primary-color);
            color: var(--text-primary);
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.25);
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color) 0%, #6366f1 100%);
            border: none;
            border-radius: 12px;
            padding: 12px;
            font-weight: 600;
            transition: all 0.2s ease;
            box-shadow: 0 4px 12px rgba(79, 70, 229, 0.2);
        }

        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(79, 70, 229, 0.3);
        }

        .text-error {
            color: #f87171;
            font-size: 13.5px;
            font-weight: 500;
        }
    </style>
</head>
<body>
    <div class="bg-glow-1"></div>
    <div class="bg-glow-2"></div>

    <div class="login-container">
        <div class="login-card">
            <div class="text-center">
                <div class="brand-logo">
                    <i class="bi bi-wallet2"></i>
                </div>
                <h4 class="fw-bold mb-1" style="letter-spacing: -0.5px;">FinanceFlow</h4>
                <p class="text-secondary small mb-4">Vui lòng nhập mật khẩu để truy cập thông tin</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger border-0 bg-danger bg-opacity-10 text-error p-3 rounded-3 mb-4 d-flex align-items-center gap-2">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <span><?php echo $error; ?></span>
                </div>
            <?php endif; ?>

            <form action="login.php" method="POST">
                <div class="mb-4">
                    <label for="password" class="form-label text-secondary small fw-semibold">Mật khẩu truy cập</label>
                    <div class="position-relative">
                        <input type="password" name="password" id="password" class="form-control" placeholder="••••••" required autofocus>
                        <button type="button" id="btnTogglePassword" class="btn btn-link text-secondary position-absolute top-50 end-0 translate-middle-y me-2 p-0 text-decoration-none" style="z-index: 5;">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 fw-semibold">Xác nhận đăng nhập</button>
            </form>
        </div>
    </div>

    <script>
        const btnTogglePassword = document.getElementById('btnTogglePassword');
        const passwordInput = document.getElementById('password');

        if (btnTogglePassword && passwordInput) {
            btnTogglePassword.addEventListener('click', () => {
                const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordInput.setAttribute('type', type);

                const icon = btnTogglePassword.querySelector('i');
                if (type === 'text') {
                    icon.classList.remove('bi-eye');
                    icon.classList.add('bi-eye-slash');
                } else {
                    icon.classList.remove('bi-eye-slash');
                    icon.classList.add('bi-eye');
                }
            });
        }
    </script>
</body>
</html>
