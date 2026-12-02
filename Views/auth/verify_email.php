<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Email - Srishringarr Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700;800&family=Work+Sans:wght@400;500;600&display=swap" rel="stylesheet">
</head>
<body class="min-h-screen bg-black text-white flex items-center justify-center px-4" style="font-family: 'Work Sans', sans-serif;">
    <div class="w-full max-w-[400px] rounded-2xl p-8 border border-white/10 bg-zinc-950/90 shadow-2xl">
        <div class="mb-6">
            <h1 class="text-xl font-bold text-white" style="font-family: 'Manrope', sans-serif;">Verify Your Email</h1>
            <p class="text-sm text-zinc-400 mt-1">Enter your username or email and the 6-digit OTP sent to your inbox.</p>
        </div>

        <?php if (!empty($error)): ?>
        <div class="mb-4 p-3 rounded-lg bg-red-500/10 border border-red-500/20 text-sm text-red-400">
            <?php echo htmlspecialchars($error); ?>
        </div>
        <?php endif; ?>

        <form method="POST" action="index.php?controller=auth&action=verifyEmail" class="space-y-4">
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-zinc-400 mb-1.5">Username or Email</label>
                <input type="text" name="identifier" required value="<?php echo htmlspecialchars($prefillUser ?? ''); ?>"
                       placeholder="username or email"
                       class="w-full px-3.5 py-2.5 rounded-lg bg-zinc-900 border border-zinc-800 text-sm text-white focus:outline-none focus:border-amber-500">
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-zinc-400 mb-1.5">6-Digit OTP</label>
                <input type="text" name="otp" required maxlength="6" pattern="[0-9]{6}"
                       placeholder="e.g. 482910"
                       class="w-full px-3.5 py-2.5 rounded-lg bg-zinc-900 border border-zinc-800 text-sm text-white tracking-[0.3em] font-mono focus:outline-none focus:border-amber-500">
            </div>

            <button type="submit" class="w-full py-2.5 rounded-lg bg-amber-500 hover:bg-amber-400 text-black font-bold text-sm transition-colors cursor-pointer">
                Verify &amp; Activate Account
            </button>
        </form>

        <div class="mt-5 text-center">
            <a href="index.php?controller=auth&action=login" class="text-xs text-zinc-400 hover:text-white underline">Back to Sign In</a>
        </div>
    </div>
</body>
</html>
