<?php
session_start();
require_once('dbcontroller.php');

$error = '';
$db = new DBController();

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    switch ($_SESSION['user_role']) {
        case 'admin':
            header("Location: admin/dashboard.php");
            break;
        case 'employee':
            header("Location: employee/dashboard.php");
            break;
        default:
            header("Location: dashboard.php");
    }
    exit();
}

// Handle login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $db->escapeString($_POST['username']);
    $password = $_POST['password'];
    
    if (!empty($username) && !empty($password)) {
        $query = "SELECT * FROM users WHERE username = '$username' AND is_active = 1 LIMIT 1";
        $result = $db->runQuery($query);
        
        if ($result && mysqli_num_rows($result) === 1) {
            $user = mysqli_fetch_assoc($result);
            
            if (password_verify($password, $user['password'])) {
                // Set session variables
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['user_role'] = $user['user_role'];

                // Update last login timestamp
                $update_query = "UPDATE users SET last_login = NOW() WHERE user_id = " . (int)$user['user_id'];
                $db->runQuery($update_query);

                // Redirect based on role
                switch ($user['user_role']) {
                    case 'admin':
                        header("Location: admin/dashboard.php");
                        break;
                    case 'employee':
                        header("Location: employee/dashboard.php");
                        break;
                    default:
                        header("Location: dashboard.php");
                }
                exit();
            } else {
                $error = "Invalid username or password!";
            }
        } else {
            $error = "Invalid username or password!";
        }
    } else {
        $error = "Please fill in all fields!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <title>Login - Maintenance System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            display: flex;
            min-height: 100vh;
            background: #f5f5f5;
        }

        .container {
            display: flex;
            width: 100%;
            max-width: 1200px;
            margin: auto;
            box-shadow: 0 20px 60px rgba(0,0,0,0.1);
            border-radius: 20px;
            overflow: hidden;
            background: white;
        }
        .left-panel {
            flex: 1;
            background: linear-gradient(135deg, #e8e8e8 0%, #d5d5d5 100%);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 40px;
            position: relative;
            overflow: visible;
        }
        .characters {
            position: relative;
            width: 100%;
            max-width: 350px;
            height: 250px;
            margin-bottom: 0;
        }

        .character {
            position: absolute;
            transition: all 0.3s cubic-bezier(0.68, -0.55, 0.265, 1.55);
        }

        .orange-semi {
            width: 180px;
            height: 90px;
            background: #ff9966;
            border-radius: 180px 180px 0 0;
            bottom: 0;
            left: -20px;
            z-index: 1;
        }

        .orange-semi::before,
        .orange-semi::after {
            content: '';
            position: absolute;
            background: #333;
            border-radius: 50%;
            transition: all 0.3s ease;
        }

        .orange-semi::before {
            width: 8px;
            height: 8px;
            top: 25px;
            left: 50px;
        }

        .orange-semi::after {
            width: 8px;
            height: 8px;
            top: 25px;
            left: 70px;
        }

        .orange-semi .mouth {
            position: absolute;
            width: 20px;
            height: 10px;
            border: 2px solid #333;
            border-top: none;
            border-radius: 0 0 30px 30px;
            top: 40px;
            left: 35%;
            transform: translateX(-50%);
            transition: all 0.3s ease;
        }

        .purple-rect {
            width: 100px;
            height: 140px;
            background: #7b3ff2;
            border-radius: 10px;
            bottom: 0;
            left: 90px;
            z-index: 3;
            transform-origin: bottom center;
        }

        .purple-rect::before,
        .purple-rect::after {
            content: '';
            position: absolute;
            background: white;
            border-radius: 50%;
            transition: all 0.3s ease;
        }

        .purple-rect::before {
            width: 10px;
            height: 10px;
            top: 30px;
            left: 25px;
        }

        .purple-rect::after {
            width: 10px;
            height: 10px;
            top: 30px;
            left: 45px;
        }

        .black-rect {
            width: 70px;
            height: 110px;
            background: #2d2d2d;
            border-radius: 8px;
            bottom: 0;
            left: 190px;
            z-index: 4;  /* Changed from z-index: 2 to z-index: 4 */
        }

        .black-rect::before,
        .black-rect::after {
            content: '';
            position: absolute;
            background: white;
            border-radius: 50%;
            transition: all 0.3s ease;
        }

        .black-rect::before {
            width: 8px;
            height: 8px;
            top: 40px;
            left: 18px;
        }

        .black-rect::after {
            width: 8px;
            height: 8px;
            top: 40px;
            left: 34px;
        }

        .yellow-rect {
            width: 90px;
            height: 120px;
            background: #ffd93d;
            border-radius: 10px 10px 45px 10px;
            bottom: 0;
            left: 240px;
            z-index: 4;
        }

        .yellow-rect::before,
        .yellow-rect::after {
            content: '';
            position: absolute;
            background: #333;
            border-radius: 50%;
            transition: all 0.3s ease;
        }

        .yellow-rect::before {
            width: 8px;
            height: 8px;
            top: 35px;
            left: 25px;
        }

        .yellow-rect::after {
            width: 8px;
            height: 8px;
            top: 35px;
            left: 40px;
        }



        /* Animation states */
        .character.happy {
            transform: scale(1.1) translateY(-10px);
        }

        .character.shy {
            transform: scale(0.95);
        }

        .character.peek {
            transform: translateY(-20px);
        }

        .character.shake {
            animation: shake 0.5s ease-in-out;
        }

        @keyframes shake {
            0%, 100% { transform: rotate(0deg); }
            25% { transform: rotate(-10deg); }
            75% { transform: rotate(10deg); }
        }

        .purple-rect.tilt-left {
            transform: rotate(-8deg);
        }

        .purple-rect.tilt-right {
            transform: rotate(8deg);
        }

        .black-rect.stretch {
            transform: scaleY(1.1);
        }

        /* Eyes closed when password visible */
        .character.eyes-closed::before,
        .character.eyes-closed::after {
            height: 2px !important;
            top: 35px !important;
        }

        .orange-semi.eyes-closed::before {
            top: 28px !important;
        }

        .orange-semi.eyes-closed::after {
            top: 28px !important;
        }

        .purple-rect.eyes-closed::before,
        .purple-rect.eyes-closed::after {
            top: 33px !important;
        }

        .black-rect.eyes-closed::before,
        .black-rect.eyes-closed::after {
            top: 42px !important;
        }

        .yellow-rect.eyes-closed::before,
        .yellow-rect.eyes-closed::after {
            top: 37px !important;
        }

        .right-panel {
            flex: 1;
            padding: 60px 50px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .logo {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 15px;
        }

        .logo img {
            max-width: 100px;
            height: auto;
        }

        .school-name {
            text-align: center;
            font-size: 16px;
            font-weight: 600;
            color: #333;
            margin-bottom: 30px;
            line-height: 1.4;
            max-width: 350px;
        }
        h1 {
            font-size: 28px;
            margin-bottom: 10px;
            color: #333;
            font-weight: 600;
        }

        .subtitle {
            color: #999;
            margin-bottom: 40px;
            font-size: 14px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-size: 14px;
            font-weight: 500;
        }

        .input-wrapper {
            position: relative;
        }

        input {
            width: 100%;
            padding: 14px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.3s ease;
            background: white;
        }

        input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .toggle-password {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #999;
            transition: color 0.3s ease;
            font-size: 20px;
        }

        .toggle-password:hover {
            color: #333;
        }

        .error-message {
            background: #fee;
            color: #c33;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            border-left: 4px solid #c33;
            animation: slideIn 0.3s ease;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .btn {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-bottom: 15px;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .register-link {
            text-align: center;
            margin-top: 30px;
            font-size: 14px;
            color: #666;
        }

        .register-link a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }

        .register-link a:hover {
            text-decoration: underline;
        }

        @media (max-width: 768px) {
            .container {
                flex-direction: column;
            }
            
            .left-panel {
                min-height: 250px;
            }

            .right-panel {
                padding: 40px 30px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="left-panel">
            <div class="logo">
                <img src="img/tesda-jzgmsat.png" alt="TESDA Logo">
            </div>
            <div class="school-name">
                Jacobo Z. Gonzales Memorial School<br>of Arts and Trades - TESDA
            </div>
            <div class="characters">
                <div class="character orange-semi">
                    <div class="mouth"></div>
                </div>
                <div class="character purple-rect"></div>
                <div class="character black-rect"></div>
                <div class="character yellow-rect">
                    <div class="beak"></div>
                </div>
            </div>
        </div>
        <div class="right-panel">

            <h1>Maintenance Ticketing System</h1>
            <p class="subtitle">Please login to continue</p>

            <?php if (!empty($error)): ?>
                <div class="error-message" id="errorMessage"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST" action="" id="loginForm">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required autocomplete="username">
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-wrapper">
                        <input type="password" id="password" name="password" required autocomplete="current-password">
                        <span class="toggle-password" id="togglePassword">
                            <i class="fas fa-eye"></i>
                        </span>
                    </div>
                </div>

                <button type="submit" class="btn" id="submitBtn">Login</button>
            </form>

            <div class="register-link">
                Don't have an account? <a href="register.php">Register here</a>
            </div>
        </div>
    </div>

    <script>
        const orange = document.querySelector('.orange-semi');
        const purple = document.querySelector('.purple-rect');
        const black = document.querySelector('.black-rect');
        const yellow = document.querySelector('.yellow-rect');
        const usernameInput = document.getElementById('username');
        const passwordInput = document.getElementById('password');
        const togglePassword = document.getElementById('togglePassword');
        const form = document.getElementById('loginForm');
        const errorMessage = document.getElementById('errorMessage');

        // Username input focus - characters peek
        usernameInput.addEventListener('focus', () => {
            orange.classList.add('peek');
            purple.classList.add('tilt-left');
            yellow.classList.add('peek');
            black.classList.add('peek');
        });

        usernameInput.addEventListener('blur', () => {
            orange.classList.remove('peek');
            purple.classList.remove('tilt-left');
            yellow.classList.remove('peek');
            black.classList.remove('peek');
        });

        // Password input focus - characters cover eyes (close eyes when typing)
        passwordInput.addEventListener('focus', () => {
            orange.classList.add('shy', 'eyes-closed');
            purple.classList.add('tilt-right', 'eyes-closed');
            black.classList.add('stretch', 'eyes-closed');
            yellow.classList.add('eyes-closed');
        });

        passwordInput.addEventListener('blur', () => {
            if (passwordInput.type === 'password') {
                orange.classList.remove('shy', 'eyes-closed');
                purple.classList.remove('tilt-right', 'eyes-closed');
                black.classList.remove('stretch', 'eyes-closed');
                yellow.classList.remove('eyes-closed');
            }
        });
        // Toggle password visibility
        let passwordVisible = false;
        togglePassword.addEventListener('click', () => {
            passwordVisible = !passwordVisible;
            passwordInput.type = passwordVisible ? 'text' : 'password';
            
            // Update icon
            const icon = togglePassword.querySelector('i');
            if (passwordVisible) {
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
            
            // Characters CLOSE eyes when password is shown (text visible)
            if (passwordVisible) {
                orange.classList.add('eyes-closed');
                purple.classList.add('eyes-closed');
                black.classList.add('eyes-closed');
                yellow.classList.add('eyes-closed');
            } else {
                // Open eyes when password is hidden
                orange.classList.remove('eyes-closed');
                purple.classList.remove('eyes-closed');
                black.classList.remove('eyes-closed');
                yellow.classList.remove('eyes-closed');
            }
        });

        // If there's an error message on page load, shake the characters
        if (errorMessage) {
            setTimeout(() => {
                orange.classList.add('shake');
                purple.classList.add('shake');
                black.classList.add('shake');
                yellow.classList.add('shake');
                
                setTimeout(() => {
                    orange.classList.remove('shake');
                    purple.classList.remove('shake');
                    black.classList.remove('shake');
                    yellow.classList.remove('shake');
                }, 500);
            }, 100);
        }

        // Random blinks for characters when idle
        setInterval(() => {
            if (!passwordInput.matches(':focus') && !usernameInput.matches(':focus')) {
                const randomChar = [orange, purple, black, yellow][Math.floor(Math.random() * 4)];
                randomChar.classList.add('eyes-closed');
                setTimeout(() => randomChar.classList.remove('eyes-closed'), 200);
            }
        }, 4000);
    </script>
</body>
</html>