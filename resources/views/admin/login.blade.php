<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Login</title>

    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">

    <style>
        :root {
            --maroon-900: #3B0715;
            --maroon-800: #570D25;
            --gold-600: #B8923F;
            --gold-500: #D6B36A;
            --gold-300: #E8D29C;
            --ivory-50: #F7EBDD;
            --ink-900: #2A1810;
            --on-dark-muted: #D8BBA4;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            font-family: 'Inter', 'Segoe UI', sans-serif;
        }

        .login-container {
            position: relative;
            width: 100%;
            min-height: 100vh;
            padding: 32px 16px;
            overflow: hidden;

            /* Clean studio-style gradient background — no stock photography */
            background:
                radial-gradient(circle at 14% 10%, rgba(227,200,120,0.12), transparent 42%),
                radial-gradient(circle at 88% 88%, rgba(227,200,120,0.08), transparent 46%),
                linear-gradient(155deg, #3A0C18 0%, #2A0910 55%, #170509 100%);

            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* Faint diagonal weave texture for depth, kept subtle so it reads as fabric/material rather than a pattern */
        .login-container::before {
            content: '';
            position: absolute;
            inset: 0;
            background-image: repeating-linear-gradient(
                135deg,
                rgba(227,200,120,0.035) 0px,
                rgba(227,200,120,0.035) 1px,
                transparent 1px,
                transparent 26px
            );
            pointer-events: none;
        }

        /* Soft corner glow ornaments */
        .login-container::after {
            content: '';
            position: absolute;
            width: 560px;
            height: 560px;
            right: -180px;
            bottom: -180px;
            background: radial-gradient(circle, rgba(227,200,120,0.08), transparent 68%);
            pointer-events: none;
        }

        .login-card {
            position: relative;
            z-index: 1;
            width: 860px;
            max-width: 100%;
            background: rgba(251, 246, 238, 0.09); /* ivory-tinted glass */
            border: 1px solid rgba(227, 200, 120, 0.3);
            border-radius: 18px;
            display: flex;
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            box-shadow: 0 30px 70px rgba(0, 0, 0, 0.4);
            overflow: hidden;
        }

        .login-corner {
            position: absolute;
            width: 20px;
            height: 20px;
            border: 1px solid var(--gold-300);
            opacity: 0.85;
            pointer-events: none;
        }

        .login-corner.tl { top: 14px; left: 14px; border-right: none; border-bottom: none; }
        .login-corner.br { bottom: 14px; right: 14px; border-left: none; border-top: none; }

        .login-left,
        .login-right {
            padding: 52px 44px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
        }

        .login-left {
            width: 44%;
            color: var(--gold-300);
            background: linear-gradient(160deg, rgba(227,200,120,0.07), transparent 60%);
            border-right: 1px solid rgba(227, 200, 120, 0.22);
            text-align: center;
        }

        .login-right {
            width: 56%;
            align-items: flex-start;
        }

        .login-logo-ring {
            width: 152px;
            height: 152px;
            border-radius: 50%;
            background: radial-gradient(circle at 42% 38%, #FFFDF9, var(--ivory-50));
            border: 1px solid var(--gold-300);
            box-shadow: 0 0 0 6px rgba(227,200,120,0.1), 0 18px 32px rgba(0,0,0,0.3);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 22px;
            flex-shrink: 0;
        }

        .company-logo {
            width: 104px;
            height: auto;
            object-fit: contain;
        }

        .login-brand-name {
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 18px;
            color: #ffffff;
            margin: 0 0 6px;
            letter-spacing: 0.2px;
        }

        .login-tagline {
            margin: 0;
            font-size: 12.5px;
            letter-spacing: 1.6px;
            text-transform: uppercase;
            color: var(--on-dark-muted);
        }

        .login-right form {
            width: 100%;
        }

        .login-eyebrow {
            display: inline-block;
            font-size: 12px;
            letter-spacing: 2px;
            text-transform: uppercase;
            color: var(--gold-300);
            font-weight: 600;
            margin-bottom: 10px;
        }

        .login-right h3 {
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 28px;
            color: #ffffff;
            margin: 0 0 30px;
        }

        .form-group {
            width: 100%;
            margin-bottom: 20px;
            position: relative;
        }

        .form-group .field-icon {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gold-300);
            opacity: 0.75;
            font-size: 13px;
            pointer-events: none;
        }

        .form-group input {
            width: 100%;
            border: 1px solid rgba(227, 200, 120, 0.3);
            border-radius: 9px;
            padding: 14px 44px;
            font-size: 14px;
            background: rgba(251, 246, 238, 0.06);
            outline: none;
            color: #fbf6ee;
            transition: border-color 0.2s ease, background 0.2s ease;
        }

        .form-group input::placeholder {
            color: rgba(251, 246, 238, 0.5);
        }

        .form-group input:focus {
            border-color: var(--gold-300);
            background: rgba(251, 246, 238, 0.1);
        }

        .toggle-password {
            position: absolute;
            right: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gold-300);
            cursor: pointer;
            opacity: 0.85;
        }

        .btn-login {
            width: 100%;
            margin-top: 10px;
            padding: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            background: linear-gradient(135deg, var(--gold-300), var(--gold-500));
            border: none;
            border-radius: 9px;
            color: var(--maroon-900);
            font-weight: 700;
            font-size: 15px;
            cursor: pointer;
            transition: background 0.2s ease, transform 0.2s ease;
        }

        .btn-login:hover {
            background: linear-gradient(135deg, var(--gold-500), var(--gold-600));
            transform: translateY(-1px);
        }

        .login-error {
            margin: 14px 0 0;
            padding: 10px 14px;
            border-radius: 8px;
            background: rgba(255, 90, 90, 0.12);
            border: 1px solid rgba(255, 90, 90, 0.35);
            color: #ffb3ab;
            font-size: 13.5px;
            text-align: center;
        }

        @media (max-width: 760px) {
            .login-card { flex-direction: column; border-radius: 16px; }
            .login-left, .login-right { width: 100%; padding: 36px 28px; }
            .login-left {
                border-right: none;
                border-bottom: 1px solid rgba(227, 200, 120, 0.22);
            }
            .login-right { align-items: center; text-align: center; }
            .login-logo-ring { width: 120px; height: 120px; }
            .company-logo { width: 82px; }
        }
    </style>
</head>

<body>

<div class="login-container">
    <div class="login-card">
        <span class="login-corner tl"></span>
        <span class="login-corner br"></span>

        <div class="login-left">
            <div class="login-logo-ring">
                <img src="{{ asset('images/logo.png') }}" alt="Logo" class="company-logo">
            </div>
            <p class="login-brand-name">Sri Sindhu Nagaimaligai</p>
            <p class="login-tagline">Admin Management System</p>
        </div>

        <div class="login-right">
            <form action="{{ route('admin.login.submit') }}" method="POST">
                @csrf

                <span class="login-eyebrow">Welcome Back</span>
                <h3>Admin Login</h3>

                <div class="form-group">
                    <i class="fa-solid fa-envelope field-icon"></i>
                    <input type="email" name="email" placeholder="Email" required>
                </div>

                <div class="form-group">
                    <i class="fa-solid fa-lock field-icon"></i>
                    <input type="password" name="password" id="password" placeholder="Password" required>
                    <i class="fa-solid fa-eye toggle-password" id="togglePassword"></i>
                </div>

                <button type="submit" class="btn-login">Sign In <i class="fa-solid fa-arrow-right"></i></button>

                @if(session('error'))
                    <p class="login-error">{{ session('error') }}</p>
                @endif
            </form>
        </div>

    </div>
</div>

<script>
    const togglePassword = document.getElementById('togglePassword');
    const password = document.getElementById('password');

    togglePassword.addEventListener('click', () => {
        password.type = password.type === 'password' ? 'text' : 'password';
        togglePassword.classList.toggle('fa-eye-slash');
    });
</script>

</body>
</html>
