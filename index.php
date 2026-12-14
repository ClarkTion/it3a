<?php
require 'config/config.php';

if(isset($_SESSION['user_id'])){
    header('Location: '. BASE_URL . '/app/' . $_SESSION['user_role']. '/index.php');
    exit;
}

$error = '';

if($_SERVER['REQUEST_METHOD'] === 'POST'){

     requireCsrfToken();

    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';


    if($login===' '||$password===' '){
        $error = 'Invalid login Credentials';
        logActivity(
            $pdo,
            null, 
            $login,
            'login',
            'failed'
        );


    } else {

        $result = loginUser($pdo,$login,$password);

        if ($result===true){
              logActivity(
                $pdo,
                $_SESSION['user_id'],
                $_SESSION['user_email'],
                'login',
                'success'
            );
            
           header('Location: '. BASE_URL . '/app/' . $_SESSION['user_role']. '/index.php');
            exit;

        }elseif ($result==='active_session'){
            $error = 'This account is already logged in on another device';
        } else{
            $error = 'Invalid login credentials';
        }

    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In</title>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        /* Materialize Base Typography */
        body {
            background: #f5f5f5; /* Material Grey 100 */
            font-family: Roboto, system-ui, -apple-system, sans-serif;
            color: #212121; /* Material Grey 900 */
            min-height: 100vh;
            padding: 2rem 1.5rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        .login { max-width: 420px; width: 100%; }

        /* ---- BRAND ---- */
        .brand {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            margin-bottom: 1.5rem;
            font-weight: 400;
            font-size: 1.8rem;
            color: #212121;
        } .brand .material-icons {
            font-size: 2.2rem;
            color: #1976d2;
        }

        /* Materialize Standard Card */
        .login-card {
            background: #ffffff;
            border-radius: 2px;
            padding: 2rem 1.5rem;
            box-shadow: 0 2px 2px 0 rgba(0,0,0,0.14),
                        0 3px 1px -2px rgba(0,0,0,0.12),
                        0 1px 5px 0 rgba(0,0,0,0.2);
        }

        /* ---- ALERTS ---- */
        .alert {
            background: #ffebee; /* Red 50 */
            border-left: 4px solid #f44336;
            border-radius: 2px;
            padding: 0.8rem 1rem;
            margin-bottom: 1.25rem;
            font-size: 0.9rem;
            color: #c62828; /* Red 800 */
        }

        /* ---- FORM ---- */
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 0.4rem;
            margin-bottom: 1.25rem;
        } .form-group label {
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            font-weight: 500;
            color: #757575; /* Material Grey 600 */
        } .form-group input {
            font: inherit;
            font-size: 0.95rem;
            color: #212121;
            padding: 0.6rem 0;
            background: transparent;
            border: none;
            border-bottom: 1px solid #9e9e9e;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
        } .form-group input:focus {
            border-bottom-color: #1976d2;
            box-shadow: 0 1px 0 0 #1976d2;
        }

        /* ---- BUTTONS ---- */
        .btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
            width: 100%;
            border: none;
            border-radius: 2px;
            padding: 0.7rem 1.2rem;
            font: 500 0.85rem Roboto, system-ui, -apple-system, sans-serif;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            text-decoration: none;
            cursor: pointer;
            transition: background-color 0.2s;
            box-shadow: 0 2px 2px 0 rgba(0,0,0,0.14),
                        0 3px 1px -2px rgba(0,0,0,0.12),
                        0 1px 5px 0 rgba(0,0,0,0.2);
        } .btn-primary {
            background: #1976d2;
            color: #ffffff;
            margin-top: 0.5rem;
        } .btn-primary:hover { background: #1e88e5; }
        .btn-google {
            background: #4285f4;
            color: #ffffff;
        } .btn-google:hover { background: #5a95f5; }

        .divider {
            display: flex;
            align-items: center;
            gap: 0.8rem;
            margin: 1.5rem 0;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #9e9e9e;
        } .divider::before,
        .divider::after {
            content: "";
            flex: 1;
            height: 1px;
            background: #e0e0e0;
        }
    </style>
</head>
<body>
    <div class="login">

        <div class="brand">
            <span class="material-icons">terrain</span>
           Welcome to Libing Things!
        </div>

        <div class="login-card">
            <?php if ($error): ?>
                <div class="alert"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <!-- Show error if Google login failed -->
            <?php if (($_GET['error'] ?? '') === 'oauth'): ?>
                <div class="alert">Google sign-in failed. Please try again.</div>
            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(generateCsrfToken()) ?>">

                <div class="form-group">
                    <label>Username or email</label>
                    <input type="text"
                           name="login"
                           required
                    >
                </div>

                <div class="form-group">
                    <label>Password</label>
                    <input type="password"
                           name="password"
                           required
                    >
                </div>

                <button type="submit" class="btn btn-primary">Sign In</button>
            </form>

            <div class="divider">or</div>

            <a class="btn btn-google" href="<?= BASE_URL ?>/auth/google-redirect.php">
                Sign in with Google
            </a>
        </div>

    </div>
</body>
</html>