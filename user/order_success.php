<?php
session_start();
if (!isset($_GET['id'])) {
    header("Location: ../index.php");
    exit;
}
 $order_id = $_GET['id'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Success | AR-innovation</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap');
        
        :root {
            --dark-blue: #1e293b;
            --medium-blue: #334155;
            --light-blue: #475569;
            --accent-blue: #3b82f6;
            --white: #ffffff;
            --light-gray: #f8fafc;
            --text-light: #e2e8f0;
            --text-dark: #1e293b;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, var(--dark-blue) 0%, var(--medium-blue) 100%);
            min-height: 100vh;
            overflow-x: hidden;
        }

        @keyframes confetti-fall {
            0% {
                transform: translateY(-100vh) rotate(0deg);
                opacity: 1;
            }
            100% {
                transform: translateY(100vh) rotate(720deg);
                opacity: 0;
            }
        }

        @keyframes checkmark {
            0% {
                stroke-dashoffset: 100;
            }
            100% {
                stroke-dashoffset: 0;
            }
        }

        @keyframes circle {
            0% {
                stroke-dashoffset: 240;
            }
            100% {
                stroke-dashoffset: 480;
            }
        }

        @keyframes scale-up {
            0% {
                transform: scale(0);
                opacity: 0;
            }
            50% {
                transform: scale(1.1);
            }
            100% {
                transform: scale(1);
                opacity: 1;
            }
        }

        @keyframes float {
            0%, 100% {
                transform: translateY(0) rotate(0deg);
            }
            50% {
                transform: translateY(-20px) rotate(5deg);
            }
        }

        @keyframes pulse-glow {
            0%, 100% {
                box-shadow: 0 0 20px rgba(59, 130, 246, 0.4), 0 0 40px rgba(59, 130, 246, 0.3);
            }
            50% {
                box-shadow: 0 0 40px rgba(59, 130, 246, 0.6), 0 0 80px rgba(59, 130, 246, 0.5);
            }
        }

        @keyframes slide-up {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .confetti {
            position: absolute;
            width: 10px;
            height: 10px;
            animation: confetti-fall linear forwards;
        }

        #confetti-container {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 9999;
        }

        .bg-blur {
            position: fixed;
            width: 400px;
            height: 400px;
            border-radius: 50%;
            filter: blur(80px);
            opacity: 0.3;
            pointer-events: none;
        }

        .bg-blur-1 {
            top: 80px;
            left: 40px;
            background: rgba(59, 130, 246, 0.2);
            animation: float 3s ease-in-out infinite;
        }

        .bg-blur-2 {
            bottom: 80px;
            right: 40px;
            background: rgba(59, 130, 246, 0.2);
            animation: float 3s ease-in-out infinite;
            animation-delay: 1s;
        }

        .bg-blur-3 {
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: rgba(59, 130, 246, 0.2);
            animation: float 3s ease-in-out infinite;
            animation-delay: 2s;
        }

        .container {
            position: relative;
            z-index: 10;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 50px 20px;
        }

        .success-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 30px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            padding: 60px 50px;
            max-width: 700px;
            width: 100%;
            text-align: center;
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.5);
        }

        .decorative-bar {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(90deg, var(--accent-blue), #2563eb, var(--accent-blue));
        }

        .checkmark-circle {
            stroke-dasharray: 240;
            stroke-dashoffset: 480;
            animation: circle 0.6s ease-in-out 0.3s forwards;
        }

        .checkmark-check {
            stroke-dasharray: 100;
            stroke-dashoffset: 100;
            animation: checkmark 0.6s ease-in-out 0.6s forwards;
        }

        .success-icon {
            animation: scale-up 0.6s ease-out;
            margin: 0 auto 40px;
            width: 130px;
            height: 130px;
        }

        .slide-up {
            animation: slide-up 0.8s ease-out;
        }

        h1 {
            font-size: 3rem;
            font-weight: 900;
            color: var(--dark-blue);
            margin-bottom: 20px;
        }

        .subtitle {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--medium-blue);
            margin-bottom: 15px;
        }

        .description {
            font-size: 1.1rem;
            color: var(--light-blue);
            margin-bottom: 40px;
            line-height: 1.6;
        }

        .info-cards {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 40px;
        }

        .info-card {
            background: linear-gradient(135deg, var(--light-gray) 0%, #e2e8f0 100%);
            border-radius: 20px;
            padding: 30px 20px;
            transition: all 0.3s ease;
        }

        .info-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        .info-icon {
            font-size: 2.5rem;
            margin-bottom: 15px;
            color: var(--accent-blue);
        }

        .info-title {
            font-weight: 700;
            color: var(--dark-blue);
            margin-bottom: 5px;
            font-size: 1rem;
        }

        .info-text {
            font-size: 0.85rem;
            color: var(--light-blue);
        }

        .btn {
            display: block;
            width: 100%;
            padding: 20px 40px;
            border: none;
            border-radius: 15px;
            font-size: 1.1rem;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.3s ease;
            text-align: center;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--accent-blue) 0%, #2563eb 100%);
            color: white;
            margin-bottom: 20px;
            animation: pulse-glow 2s ease-in-out infinite;
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 35px rgba(59, 130, 246, 0.4);
        }

        .btn-group {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .btn-secondary {
            background: white;
            color: var(--accent-blue);
            border: 2px solid var(--accent-blue);
            padding: 18px 30px;
        }

        .btn-secondary:hover {
            background: var(--light-gray);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
        }

        .footer-text {
            margin-top: 40px;
            padding-top: 30px;
            border-top: 2px solid #e5e7eb;
            font-size: 0.9rem;
            color: var(--light-blue);
        }

        .footer-text a {
            color: var(--accent-blue);
            font-weight: 600;
            text-decoration: none;
        }

        .footer-text a:hover {
            text-decoration: underline;
        }

        .brand-logo {
            text-align: center;
            margin-top: 30px;
        }

        .brand-text {
            font-size: 2.5rem;
            font-weight: 900;
            background: linear-gradient(135deg, #60a5fa, var(--accent-blue));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            display: inline-block;
        }

        /* Floating shapes */
        .floating-shapes {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            z-index: -1;
        }
        
        .shape {
            position: absolute;
            border-radius: 50%;
            background: rgba(59, 130, 246, 0.1);
        }
        
        .shape-1 {
            width: 300px;
            height: 300px;
            top: -150px;
            right: -100px;
        }
        
        .shape-2 {
            width: 200px;
            height: 200px;
            bottom: -100px;
            left: -50px;
        }
        
        .shape-3 {
            width: 150px;
            height: 150px;
            top: 50%;
            left: -75px;
        }

        @media (max-width: 768px) {
            .success-card {
                padding: 40px 30px;
            }

            h1 {
                font-size: 2rem;
            }

            .subtitle {
                font-size: 1.2rem;
            }

            .info-cards {
                grid-template-columns: 1fr;
                gap: 15px;
            }

            .btn-group {
                grid-template-columns: 1fr;
            }

            .brand-text {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    <!-- Confetti Container -->
    <div id="confetti-container"></div>

    <!-- Animated Background -->
    <div class="bg-blur bg-blur-1"></div>
    <div class="bg-blur bg-blur-2"></div>
    <div class="bg-blur bg-blur-3"></div>

    <!-- Floating shapes -->
    <div class="floating-shapes">
        <div class="shape shape-1"></div>
        <div class="shape shape-2"></div>
        <div class="shape shape-3"></div>
    </div>

    <!-- Main Content -->
    <div class="container">
        <div class="success-card">
            <div class="decorative-bar"></div>
            
            <!-- Success Icon -->
            <div class="success-icon">
                <svg width="130" height="130" viewBox="0 0 100 100">
                    <circle class="checkmark-circle" cx="50" cy="50" r="38" fill="none" stroke="var(--accent-blue)" stroke-width="4"/>
                    <path class="checkmark-check" fill="none" stroke="var(--accent-blue)" stroke-width="4" stroke-linecap="round" d="M30 50 L45 65 L70 35"/>
                </svg>
            </div>

            <!-- Success Message -->
            <div class="slide-up">
                <h1>🎉 Congratulations!</h1>
                
                <p class="subtitle">Your Order is Confirmed</p>

                <p class="description">
                    Thank you for shopping with us! We're preparing your order and you'll receive a confirmation email shortly.
                </p>

                <!-- Info Cards -->
                <div class="info-cards">
                    <div class="info-card">
                        <div class="info-icon"><i class="fas fa-envelope"></i></div>
                        <p class="info-title">Email Sent</p>
                        <p class="info-text">Confirmation email on its way</p>
                    </div>
                    <div class="info-card">
                        <div class="info-icon"><i class="fas fa-box"></i></div>
                        <p class="info-title">Processing</p>
                        <p class="info-text">We're preparing your order</p>
                    </div>
                    <div class="info-card">
                        <div class="info-icon"><i class="fas fa-truck"></i></div>
                        <p class="info-title">Delivery</p>
                        <p class="info-text">Ships within 2-3 days</p>
                    </div>
                </div>

                <!-- Action Buttons -->
                <a href="../index.php" class="btn btn-primary">
                    <i class="fas fa-shopping-bag"></i> Continue Shopping
                </a>
                
                <div class="btn-group">
                    <a href="my_orders.php" class="btn btn-secondary">
                        <i class="fas fa-list"></i> View Orders
                    </a>
                    <a href="../index.php" class="btn btn-secondary">
                        <i class="fas fa-home"></i> Go Home
                    </a>
                </div>

                <!-- Footer -->
                <div class="footer-text">
                    <p>
                        Need help? Contact us at 
                        <a href="mailto:support@ar-innovation.com">support@ar-innovation.com</a>
                    </p>
                </div>
            </div>
        </div>

        <!-- Brand Logo -->
        <div class="brand-logo">
            <span class="brand-text">AR-innovation</span>
        </div>
    </div>

    <script>
        // Confetti Animation
        function createConfetti() {
            const container = document.getElementById('confetti-container');
            const colors = ['var(--accent-blue)', '#2563eb', '#60a5fa', '#93c5fd', '#dbeafe'];
            const confettiCount = 100;

            for (let i = 0; i < confettiCount; i++) {
                const confetti = document.createElement('div');
                confetti.className = 'confetti';
                confetti.style.left = Math.random() * 100 + '%';
                confetti.style.backgroundColor = colors[Math.floor(Math.random() * colors.length)];
                confetti.style.animationDuration = (Math.random() * 3 + 2) + 's';
                confetti.style.animationDelay = (Math.random() * 3) + 's';
                confetti.style.transform = `rotate(${Math.random() * 360}deg)`;
                
                // Random shapes
                if (Math.random() > 0.5) {
                    confetti.style.borderRadius = '50%';
                } else {
                    confetti.style.width = '5px';
                    confetti.style.height = '15px';
                }
                
                container.appendChild(confetti);
            }

            // Remove confetti after animation
            setTimeout(() => {
                container.innerHTML = '';
            }, 5000);
        }

        // Initialize animations
        window.addEventListener('load', () => {
            createConfetti();
            
            // Add celebration emoji rain
            setTimeout(() => {
                const emojis = ['🎉', '🎊', '✨', '🌟', '💫', '⭐'];
                const container = document.getElementById('confetti-container');
                
                for (let i = 0; i < 20; i++) {
                    const emoji = document.createElement('div');
                    emoji.className = 'confetti';
                    emoji.style.left = Math.random() * 100 + '%';
                    emoji.style.fontSize = '24px';
                    emoji.textContent = emojis[Math.floor(Math.random() * emojis.length)];
                    emoji.style.animationDuration = (Math.random() * 3 + 2) + 's';
                    emoji.style.animationDelay = (Math.random() * 2) + 's';
                    container.appendChild(emoji);
                }
            }, 500);
        });

        // Add sparkle effect to success icon
        setInterval(() => {
            const icon = document.querySelector('.success-icon');
            const sparkle = document.createElement('div');
            sparkle.style.position = 'absolute';
            sparkle.style.width = '8px';
            sparkle.style.height = '8px';
            sparkle.style.backgroundColor = '#fbbf24';
            sparkle.style.borderRadius = '50%';
            sparkle.style.left = Math.random() * 100 + '%';
            sparkle.style.top = Math.random() * 100 + '%';
            sparkle.style.animation = 'scale-up 0.5s ease-out forwards';
            sparkle.style.pointerEvents = 'none';
            icon.appendChild(sparkle);
            setTimeout(() => sparkle.remove(), 500);
        }, 2000);
    </script>
</body>
</html>