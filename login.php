<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StayHub | Staff Authentication</title>
    <!-- Google Fonts Outfit -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <header>
        <div class="container header-container">
            <a href="index.php" class="logo">
                🏢 Stay<span>Hub</span>
            </a>
            <div class="nav-links">
                <a href="index.php">Rooms</a>
                <a href="dashboard.php" class="active">Staff Dashboard</a>
            </div>
        </div>
    </header>

    <main class="container">
        <div class="login-wrapper">
            <div class="login-card">
                <h2 style="font-size: 1.75rem; font-weight:800; margin-bottom: 0.5rem; text-align: center;">Staff Login</h2>
                <p style="color: var(--text-secondary); text-align: center; font-size: 0.9rem; margin-bottom: 2rem;">Please authenticate to access the administration panel.</p>
                
                <form id="login-form">
                    <div class="form-group" style="margin-bottom: 1.25rem;">
                        <label for="username">Username</label>
                        <input type="text" id="username" class="form-control" required placeholder="Enter username" autocomplete="username">
                    </div>
                    
                    <div class="form-group" style="margin-bottom: 2rem;">
                        <label for="password">Password</label>
                        <input type="password" id="password" class="form-control" required placeholder="Enter password" autocomplete="current-password">
                    </div>
                    
                    <button type="submit" class="btn btn-primary" style="width: 100%; padding: 0.75rem;">Authenticate</button>
                </form>
                <div style="font-size: 0.8rem; text-align:center; color: var(--text-muted); margin-top: 1.5rem;">
                    Default Credentials: <code>admin</code> / <code>admin123</code>
                </div>
            </div>
        </div>
    </main>

    <div id="toast-container" class="toast-container"></div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const form = document.getElementById('login-form');
            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                
                const payload = {
                    username: document.getElementById('username').value,
                    password: document.getElementById('password').value
                };
                
                try {
                    const response = await fetch('api/auth.php?action=login', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify(payload)
                    });
                    
                    const result = await response.json();
                    
                    if (result.success) {
                        showToast('success', 'Authentication successful. Redirecting...');
                        setTimeout(() => {
                            window.location.href = 'dashboard.php';
                        }, 1000);
                    } else {
                        showToast('error', result.error || 'Authentication failed.');
                    }
                } catch (error) {
                    console.error('Login error:', error);
                    showToast('error', 'Network error. Please try again.');
                }
            });

            function showToast(type, message) {
                const container = document.getElementById('toast-container');
                const toast = document.createElement('div');
                toast.className = `toast ${type}`;
                toast.innerHTML = `<span>${message}</span>`;
                container.appendChild(toast);
                setTimeout(() => toast.remove(), 4000);
            }

            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('error') === 'shift_expired') {
                showToast('error', 'Session Expired: Outside your scheduled shift hours.');
            }
        });
    </script>
</body>
</html>
