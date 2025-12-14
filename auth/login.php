<?php
require_once __DIR__ . '/../config.php';

if (isLoggedIn()) {
    redirect('/index.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitizeInput($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $errors[] = "Email and password are required";
    }

    if (empty($errors)) {
        $hashed_password = md5($password);

        // First, try to find user as alumni (using email)
        $stmt = $pdo->prepare("SELECT * FROM alumni WHERE email = ? AND password = ?");
        $stmt->execute([$email, $hashed_password]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            // User found in alumni table
            if (!$user['is_approved']) {
                $errors[] = "Your account is pending approval from admin.";
            } elseif (!$user['is_active']) {
                $errors[] = "Your account has been deactivated. Please contact admin.";
            } else {
                // Alumni login successful
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['name'] = $user['first_name'] . ' ' . $user['last_name'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = ROLE_ALUMNI;
                
                setAlert('Login successful!', 'success');
                // Redirect alumni to home page instead of profile
                redirect('/index.php');
            }
        } else {
            // If not found in alumni, try admin table (using username or email)
            $stmt = $pdo->prepare("SELECT * FROM admin WHERE (username = ? OR email = ?) AND password = ?");
            $stmt->execute([$email, $email, $hashed_password]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user) {
                // Admin login successful
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['name'] = $user['username'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = ROLE_ADMIN;
                
                setAlert('Admin login successful!', 'success');
                redirect('/admin/dashboard.php');
            } else {
                $errors[] = "Invalid email/username or password";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - College Alumni System</title>
    <style>
        :root {
            --primary-green: #508f5e;
            --dark-green: #377c4d;
            --light-green: #e0efe0;
            --lighter-green: #f0f7f0;
            --accent-gold: #295f3e;
            --text-dark: #333333;
            --text-light: #ffffff;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            overflow: hidden;
            height: 100vh;
            width: 100vw;
        }

        .auth-page {
            min-height: 100vh;
            height: 100vh;
            display: flex;
            width: 100%;
        }

        .auth-left-side {
            flex: 1;
            background: linear-gradient(135deg, #37804a 0%, #1d4526 100%);
            padding: 4rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
            color: white;
            position: relative;
            overflow: hidden;
        }

        .bokeh-wrap {
            position: absolute;
            inset: 0;
            z-index: 0;
            pointer-events: none;
            overflow: hidden;
            /* Add transition for a smooth flash effect */
            transition: filter 0.3s ease, opacity 0.3s ease;
        }

        /* --- NEW CLASS FOR FLASH EFFECT --- */
        .bokeh-wrap.bokeh-flash .bokeh {
            /* Make particles disappear by reducing opacity and light */
            opacity: 0 !important; /* Force fade out */
            filter: blur(var(--blur, 20px)) brightness(0.1) !important; /* Goes dark */
            transition: opacity 0.3s ease, filter 0.3s ease; /* Smooth transition for the flash */
        }
        /* ---------------------------------- */

        .bokeh {
            position: absolute;
            filter: blur(var(--blur, 20px)) brightness(1.15);
            opacity: var(--opacity, 0.5);
            mix-blend-mode: plus-lighter; /* Kept plus-lighter for the original dynamic particles */
            backdrop-filter: blur(8px);
            will-change: transform;
            transform: translate3d(0,0,0) scale(1) rotate(var(--rotate, 0deg));
            
            /* Set border-radius for all to be round */
            border-radius: 50%; /* ENSURE ALL PARTICLES ARE ROUND */
            
            /* Apply custom transitions to individual particles to work with the flash class */
            transition: transform var(--d, 18s) ease-in-out infinite, opacity 0.3s ease, filter 0.3s ease;
        }

        /* The original three hardcoded bokehs also need the round shape applied */
        .bokeh.b1, .bokeh.b2, .bokeh.b3 { border-radius: 50%; }

        .bokeh.b1 { width: 260px; height: 260px; background: radial-gradient(circle at 30% 30%, rgba(255,255,255,0.18), rgba(120,200,180,0.08) 30%, transparent 100%); left: -10%; top: 10%; animation: bokehMove1 18s ease-in-out infinite; }
        .bokeh.b2 { width: 180px; height: 180px; background: radial-gradient(circle at 40% 40%, rgba(255,230,200,0.14), rgba(140,190,255,0.06) 40%, transparent 100%); left: 60%; top: -5%; animation: bokehMove2 20s ease-in-out infinite; }
        .bokeh.b3 { width: 140px; height: 140px; background: radial-gradient(circle at 50% 50%, rgba(200,240,220,0.12), rgba(220,200,255,0.06) 40%, transparent 100%); left: 30%; top: 60%; animation: bokehMove3 16s ease-in-out infinite; }

        @keyframes bokehMove1 {
            0% { transform: translate(0,0) scale(1); opacity: 0.7; }
            50% { transform: translate(8vw,-6vh) scale(1.05); opacity: 0.5; }
            100% { transform: translate(0,0) scale(1); opacity: 0.7; }
        }

        @keyframes bokehMove2 {
            0% { transform: translate(0,0) scale(1); opacity: 0.5; }
            50% { transform: translate(-10vw,8vh) scale(1.12); opacity: 0.35; }
            100% { transform: translate(0,0) scale(1); opacity: 0.5; }
        }

        @keyframes bokehMove3 {
            0% { transform: translate(0,0) scale(1); opacity: 0.45; }
            50% { transform: translate(6vw,-10vh) scale(1.08); opacity: 0.3; }
            100% { transform: translate(0,0) scale(1); opacity: 0.45; }
        }

        /* Generic floating animation (unmodified) */
        @keyframes float {
            0% { transform: translate(0, 0) scale(1) rotate(var(--rotate, 0deg)); }
            25% { transform: translate(var(--tx-quarter, calc(var(--tx, 6vw) * 0.7)), var(--ty-quarter, calc(var(--ty, -6vh) * 0.7))) scale(var(--s-mid, calc(var(--s, 1.05) * 0.8))); }
            50% { transform: translate(var(--tx, 6vw), var(--ty, -6vh)) scale(var(--s, 1.05)) rotate(var(--rotate-mid, var(--rotate, 0deg))); }
            75% { transform: translate(calc(var(--tx, 6vw) * 0.3), calc(var(--ty, -6vh) * 0.3)) scale(var(--s-mid, calc(var(--s, 1.05) * 0.9))); }
            100% { transform: translate(0, 0) scale(1) rotate(var(--rotate-end, var(--rotate, 0deg))); }
        }

        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        /* The rest of your styles are here, only showing what's relevant to the effect or ensuring the round shape */

        /* Ensure welcome content sits above the ambient layers */
        .auth-welcome { position: relative; z-index: 2; }

        .auth-left-side::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(0, 211, 127, 0.15) 0%, rgba(0, 82, 51, 0.15) 100%);
            z-index: 0;
        }

        .auth-welcome {
            position: relative;
            z-index: 1;
            max-width: 600px;
        }

        .auth-welcome h1 {
            font-size: 3.5rem;
            margin-bottom: 1.5rem;
            font-weight: 700;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            background: linear-gradient(to right, #ffffff, #e6f4ee);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
            line-height: 1.2;
        }

        .auth-welcome p {
            font-size: 1.2rem;
            line-height: 1.8;
            margin-bottom: 2rem;
            color: rgba(255, 255, 255, 0.95);
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
            max-width: 90%;
        }

        .auth-right-side {
            width: 500px;
            background: white;
            padding: 4rem;
            display: flex;
            align-items: center;
            overflow-y: auto;
        }

        .auth-form-container {
            width: 100%;
        }

        .auth-form-container h2 {
            color: var(--primary-green);
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }

        .auth-form-container > p {
            color: #666;
            margin-bottom: 2rem;
        }

        .login-form .form-group {
            margin-bottom: 1.5rem;
        }

        .login-form label {
            display: block;
            margin-bottom: 0.5rem;
            color: #555;
            font-size: 0.9rem;
            font-weight: 500;
        }

        .login-form .form-control {
            width: 100%;
            padding: 0.8rem 1rem;
            border: 1.5px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .login-form .form-control:focus {
            outline: none;
            border-color: var(--primary-green);
            box-shadow: 0 0 0 3px rgba(80, 143, 94, 0.1);
        }

        .login-form .login-btn {
            width: 100%;
            padding: 0.8rem;
            font-size: 1rem;
            background: linear-gradient(45deg, var(--primary-green), var(--dark-green));
            border: none;
            color: white;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 600;
        }

        .login-form .login-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(80, 143, 94, 0.3);
            background: linear-gradient(45deg, var(--dark-green), var(--primary-green));
        }

        .auth-links {
            text-align: center;
            margin-top: 2rem;
        }

        .auth-links a {
            color: var(--primary-green);
            text-decoration: none;
            font-weight: 500;
        }

        .auth-links a:hover {
            text-decoration: underline;
        }

        .auth-links p {
            margin: 0.5rem 0;
            color: #666;
        }

        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
        }

        .alert-error {
            background-color: #fff2f2;
            border: 1px solid #ffcdd2;
            color: #d32f2f;
        }

        .alert-error p {
            margin: 0.25rem 0;
        }

        @media (max-width: 1024px) {
            .auth-page {
                flex-direction: column;
                overflow-y: auto;
                height: auto;
                min-height: 100vh;
            }
            
            .auth-left-side {
                padding: 3rem 2rem;
                min-height: 40vh;
            }
            
            .auth-right-side {
                width: 100%;
                min-height: 60vh;
                padding: 3rem 2rem;
            }
            
            .auth-welcome h1 {
                font-size: 2.5rem;
            }
            
            .auth-welcome {
                margin: 0 auto;
                text-align: center;
            }
        }

        @media (max-width: 480px) {
            .auth-left-side {
                padding: 2rem 1.5rem;
            }
            
            .auth-right-side {
                padding: 2rem 1.5rem;
            }
            
            .auth-welcome h1 {
                font-size: 2rem;
            }
            
            .auth-welcome p {
                font-size: 1rem;
            }
        }
    </style>
</head>
<body>
    <div class="auth-page">
        <div class="auth-left-side">
            <div class="ambient-gradient" aria-hidden="true"></div>
            <div class="bokeh-wrap" aria-hidden="true">
                <div class="bokeh b1"></div>
                <div class="bokeh b2"></div>
                <div class="bokeh b3"></div>
                </div>
            <div class="auth-welcome">
                <h1>Welcome Back!</h1>
                <p>Connect with fellow alumni, discover opportunities, and stay updated with the latest from your alma mater. Your journey continues here.</p>
            </div>
        </div>
        <div class="auth-right-side">
            <div class="auth-form-container">
                <h2>Login</h2>
                <p>Sign in to your account</p>
                    
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error">
                        <?php foreach ($errors as $error): ?>
                            <p><?php echo $error; ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" class="login-form">
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="text" id="email" name="email" class="form-control" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required placeholder="Enter your email">
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" class="form-control" required placeholder="Enter your password">
                    </div>

                    <div class="form-group" style="margin: 1.5rem 0;">
                        <button type="submit" class="login-btn">Sign In</button>
                    </div>

                    <div class="auth-links">
                        <p>Don't have an account? <a href="register.php">Register here</a></p>
                        <p><a href="reset-password.php">Forgot your password?</a></p>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <script>
        (function(){
            const wrap = document.querySelector('.bokeh-wrap');
            if (!wrap) return;

            // --- NEW FUNCTION: Bokeh Flash Effect ---
            function flashBokeh(duration = 600) {
                wrap.classList.add('bokeh-flash');
                setTimeout(() => {
                    wrap.classList.remove('bokeh-flash');
                }, duration);
            }

            // Run the flash effect once on page load for demonstration
            setTimeout(flashBokeh, 1500); 
            // ----------------------------------------
            
            const palette = [
                // Soft luminous greens
                'rgba(180,255,150,0.25)',
                'rgba(190,255,160,0.28)',
                'rgba(200,255,170,0.22)',
                // Gentle yellow-greens
                'rgba(210,255,180,0.26)',
                'rgba(220,255,190,0.24)',
                'rgba(230,255,200,0.23)',
                // Ethereal highlights
                'rgba(240,255,220,0.25)',
                'rgba(255,255,230,0.22)',
                'rgba(255,255,240,0.20)'
            ];

            // helper to random between min and max
            const rand = (a, b) => Math.random() * (b - a) + a;

            // Many more smaller particles for a richer effect
            const NUM = 75;

            // Using only circles for all bokeh particles
            for (let i = 0; i < NUM; i++) {
                const el = document.createElement('div');
                el.className = 'bokeh';
                // Note: Removed shape logic as we are forcing circles
                
                // Mostly smaller particles with a few medium ones
                let size;
                const sizeRoll = Math.random();
                if (sizeRoll < 0.8) { // 80% small
                    size = Math.round(rand(15, 60));
                } else if (sizeRoll < 0.95) { // 15% medium
                    size = Math.round(rand(60, 100));
                } else { // 5% slightly larger
                    size = Math.round(rand(100, 140));
                }
                el.style.width = size + 'px';
                el.style.height = size + 'px';

                // Spread particles across the area, including slightly outside
                el.style.left = rand(-20, 110) + '%';
                el.style.top = rand(-30, 110) + '%';

                // Soft, natural light gradient with multiple transition points
                const gradientCenter = `${rand(30, 60)}% ${rand(30, 60)}%`;
                const color = palette[Math.floor(rand(0, palette.length))];
                const innerGlow = 'rgba(255,255,255,0.45)';  // Softer center
                const midGlow = color.replace(/[\d.]+\)$/, '0.35)'); // Mid transition
                const transitionStart = rand(15, 25);
                const transitionMid = rand(35, 45);
                el.style.background = `radial-gradient(circle at ${gradientCenter}, 
                    ${innerGlow}, 
                    ${midGlow} ${transitionStart}%, 
                    ${color} ${transitionMid}%, 
                    transparent 98%)`;

                // Smaller blur for sharper particles
                const blur = Math.round(size * rand(0.2, 0.35));
                el.style.setProperty('--blur', blur + 'px');
                
                // Higher base opacity for visibility
                const baseOpacity = size < 40 ? rand(0.5, 0.85) : 
                                     size < 80 ? rand(0.4, 0.75) : 
                                     rand(0.3, 0.65);
                el.style.setProperty('--opacity', baseOpacity.toFixed(2));

                // Gentler, more continuous movements
                const dur = rand(8, 20).toFixed(1) + 's';
                const tx = (rand(-15, 15)).toFixed(2) + 'vw';
                const ty = (rand(-12, 12)).toFixed(2) + 'vh';
                const scale = size < 40 ? rand(1.4, 1.6) :  // enhanced scaling for visibility
                                     size < 80 ? rand(1.3, 1.45) : 
                                     rand(1.2, 1.35);
                                    
                // Add rotation for some particles
                if (Math.random() < 0.4) { // 40% chance of rotation
                    const spinDur = rand(20, 40) + 's';
                    el.style.setProperty('--spin-duration', spinDur);
                    el.style.setProperty('--rotate', Math.round(rand(0, 360)) + 'deg');
                    el.style.setProperty('--rotate-mid', Math.round(rand(0, 720)) + 'deg');
                    el.style.setProperty('--rotate-end', Math.round(rand(0, 360)) + 'deg');
                }
                el.style.setProperty('--d', dur);
                el.style.setProperty('--tx', tx);
                el.style.setProperty('--ty', ty);
                el.style.setProperty('--s', scale);

                // slight custom z-index to layer them
                el.style.zIndex = 0;

                wrap.appendChild(el);
            }
            
            // Expose flashBokeh function globally (optional, but useful if you want to trigger it from a button)
            window.flashBokeh = flashBokeh;

        })();
    </script>
</body>
</html>