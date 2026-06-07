<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | JJ Judejush Stores</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body class="bg-slate-900 flex items-center justify-center h-screen relative overflow-hidden">
    <div class="absolute w-[500px] h-[500px] bg-emerald-500/20 rounded-full blur-[120px] -top-20 -left-20 animate-pulse"></div>
    <div class="absolute w-[400px] h-[400px] bg-blue-500/10 rounded-full blur-[100px] -bottom-20 -right-20"></div>

    <div class="w-full max-w-md p-8 glass rounded-[40px] shadow-2xl relative z-10 border border-white/20">
        <div class="text-center mb-8">
            <div class="w-16 h-16 bg-emerald-500 text-white rounded-2xl flex items-center justify-center font-black text-3xl mx-auto mb-4 shadow-xl shadow-emerald-500/30">JJ</div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">TERMINAL ACCESS</h1>
            <p class="text-xs text-slate-500 font-bold uppercase tracking-widest mt-1">Gmail OTP Login — No Password</p>
        </div>

        <div id="alert" class="hidden mb-4 p-3 rounded-2xl text-xs font-bold"></div>

        <form id="login-form" class="space-y-4">
            <div id="step-1" class="space-y-4">
                <div class="relative">
                    <i data-lucide="mail" class="w-4 h-4 absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                    <input type="email" id="email" placeholder="Staff Gmail Address" required class="w-full bg-slate-50 border border-slate-200 rounded-2xl pl-12 pr-6 py-4 text-sm font-bold focus:ring-4 focus:ring-emerald-500/10 focus:border-emerald-500 outline-none transition-all">
                </div>
                <button type="button" id="send-btn" onclick="sendOTP()" class="w-full py-4 bg-emerald-500 text-white rounded-2xl text-[10px] font-black uppercase tracking-[0.2em] shadow-lg shadow-emerald-500/20 hover:bg-emerald-600 transition-all flex items-center justify-center gap-3">
                    SEND LOGIN CODE <i data-lucide="arrow-right" class="w-4 h-4"></i>
                </button>
            </div>

            <div id="step-2" class="space-y-4 hidden">
                <p class="text-[10px] font-bold text-slate-500 text-center">Code sent to <span id="email-display" class="text-emerald-600"></span></p>
                <div class="relative">
                    <i data-lucide="shield-check" class="w-4 h-4 absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                    <input type="text" id="otp" placeholder="6-Digit Code" maxlength="6" inputmode="numeric" pattern="[0-9]{6}" required class="w-full bg-slate-50 border border-slate-200 rounded-2xl pl-12 pr-6 py-4 text-sm font-black tracking-[0.5em] text-center outline-none">
                </div>
                <button type="submit" id="login-btn" class="w-full py-4 bg-slate-900 text-white rounded-2xl text-[10px] font-black uppercase tracking-[0.2em] hover:bg-black transition-all">
                    AUTHORIZE LOGIN
                </button>
                <button type="button" onclick="backToEmail()" class="w-full py-2 text-[10px] font-bold text-slate-400 uppercase tracking-widest hover:text-slate-600">Change email</button>
            </div>
        </form>

        <div class="mt-8 pt-8 border-t border-slate-100 flex flex-col items-center gap-4">
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest leading-none">OR SCAN TO LOG IN</p>
            <div class="p-4 bg-white border border-slate-200 rounded-[32px] shadow-inner">
                <div id="qr-reader" class="w-32 h-32 bg-slate-100 rounded-2xl flex items-center justify-center relative overflow-hidden cursor-pointer hover:bg-slate-200 transition-all group">
                    <i data-lucide="qr-code" class="w-12 h-12 text-slate-300 group-hover:text-emerald-500 transition-colors"></i>
                    <div class="absolute inset-0 border-2 border-emerald-500 opacity-20 animate-pulse"></div>
                </div>
            </div>
        </div>
    </div>

    <script>
        lucide.createIcons();

        function showAlert(msg, type) {
            const el = document.getElementById('alert');
            el.textContent = msg;
            el.className = 'mb-4 p-3 rounded-2xl text-xs font-bold ' + (type === 'error' ? 'bg-rose-50 text-rose-600' : 'bg-emerald-50 text-emerald-700');
            el.classList.remove('hidden');
        }

        async function sendOTP() {
            const email = document.getElementById('email').value.trim();
            if (!email) return showAlert('Enter your Gmail address.', 'error');

            const btn = document.getElementById('send-btn');
            btn.disabled = true;
            btn.textContent = 'SENDING...';

            try {
                const res = await fetch('auth_api.php?action=send_otp', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'email=' + encodeURIComponent(email)
                });
                const text = await res.text();
                let data;
                try {
                    data = JSON.parse(text);
                } catch (e) {
                    showAlert(text || 'Server error. Check if MySQL is running and database.sql is imported.', 'error');
                    return;
                }

                if (data.status === 'success') {
                    document.getElementById('step-1').classList.add('hidden');
                    document.getElementById('step-2').classList.remove('hidden');
                    document.getElementById('email-display').textContent = email;
                    showAlert(data.message, 'success');
                } else {
                    showAlert(data.message || 'Failed to send code.', 'error');
                }
            } catch (e) {
                showAlert('Cannot reach server. Start Apache and MySQL in XAMPP.', 'error');
            } finally {
                btn.disabled = false;
                btn.innerHTML = 'SEND LOGIN CODE <i data-lucide="arrow-right" class="w-4 h-4"></i>';
                lucide.createIcons();
            }
        }

        function backToEmail() {
            document.getElementById('step-2').classList.add('hidden');
            document.getElementById('step-1').classList.remove('hidden');
            document.getElementById('alert').classList.add('hidden');
        }

        document.getElementById('login-form').onsubmit = async (e) => {
            e.preventDefault();
            const email = document.getElementById('email').value.trim();
            const otp = document.getElementById('otp').value.trim();
            const btn = document.getElementById('login-btn');
            btn.disabled = true;
            btn.textContent = 'VERIFYING...';

            try {
                const res = await fetch('auth_api.php?action=login', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'email=' + encodeURIComponent(email) + '&otp=' + encodeURIComponent(otp)
                });
                const text = await res.text();
                let data;
                try {
                    data = JSON.parse(text);
                } catch (e) {
                    showAlert(text || 'Server error.', 'error');
                    return;
                }

                if (data.status === 'success') {
                    window.location.href = data.redirect || 'index.php';
                } else {
                    showAlert(data.message || 'Login failed.', 'error');
                }
            } catch (e) {
                showAlert('Cannot reach server. Start Apache and MySQL in XAMPP.', 'error');
            } finally {
                btn.disabled = false;
                btn.textContent = 'AUTHORIZE LOGIN';
            }
        };
    </script>
</body>
</html>
