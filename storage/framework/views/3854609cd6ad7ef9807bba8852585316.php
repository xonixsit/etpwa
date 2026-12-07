<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <title>E Tax Planner — Staff Portal</title>
    <link href="https://fonts.googleapis.com" rel="preconnect">
    <link crossorigin href="https://fonts.gstatic.com" rel="preconnect">
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&amp;family=Manrope:wght@500;600;700&amp;display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">
    <style>
        :root {
            --canvas: #f7f8f5;
            --panel: #ffffff;
            --ink: #142a33;
            --muted: #475467;
            --line: #e4e7ec;
            --line-strong: #d0d5dd;
            --control-line: #87929c;
            --primary: #0c6b58;
            --primary-hover: #095243;
            --primary-soft: #edf7f4;
            --primary-container: #0c6b58;
            --on-primary: #ffffff;
            --on-surface: #142a33;
            --on-surface-variant: #3f4945;
            --surface: #f9f9ff;
            --surface-container-lowest: #ffffff;
            --surface-container-low: #f0f3ff;
            --outline: #6f7975;
            --outline-variant: #bec9c4;
            --font-body-md: "IBM Plex Sans", Arial, sans-serif;
            --font-title-sm: "Manrope", Arial, sans-serif;
        }

        * { box-sizing: border-box; }

        html, body { height: 100%; }

        body {
            margin: 0;
            color: var(--ink);
            background: var(--canvas);
            font-family: var(--font-body-md);
            font-size: 13.5px;
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
        }

        .min-h-screen {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
            background: var(--surface);
        }

        .text-on-surface { color: var(--on-surface); }
        .text-on-surface-variant { color: var(--on-surface-variant); }
        .text-outline { color: var(--outline); }
        .text-primary { color: var(--primary); }
        .bg-surface { background-color: var(--surface); }
        .bg-surface-container-lowest { background-color: var(--surface-container-lowest); }
        .bg-surface-container-low { background-color: var(--surface-container-low); }

        .font-body-md { font-family: var(--font-body-md); font-size: 13.5px; }
        .font-body-sm { font-family: var(--font-body-md); font-size: 12px; }
        .font-title-sm { font-family: var(--font-title-sm); font-size: 13px; }
        .font-label-data-sm { font-family: var(--font-body-md); font-size: 11px; }

        .rounded-lg { border-radius: 8px; }
        .rounded-xl { border-radius: 12px; }
        .shadow-sm { box-shadow: 0 1px 2px rgba(0,0,0,0.05); }
        .shadow-xl { box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1), 0 4px 6px -2px rgba(0,0,0,0.05); }

        .p-space-md { padding: 16px; }
        .p-space-xl { padding: 24px; }
        .px-space-xs { padding-left: 4px; padding-right: 4px; }
        .py-space-md { padding-top: 16px; padding-bottom: 16px; }
        .py-space-xl { padding-top: 24px; padding-bottom: 24px; }

        .space-y-1 > * + * { margin-top: 4px; }
        .space-y-space-md > * + * { margin-top: 16px; }
        .space-y-space-xs > * + * { margin-top: 4px; }

        .flex { display: flex; }
        .flex-col { flex-direction: column; }
        .items-center { align-items: center; }
        .justify-center { justify-content: center; }
        .justify-between { justify-content: space-between; }
        .space-x-2 { gap: 8px; }
        .space-x-space-xs { gap: 4px; }
        .space-x-3 { gap: 12px; }

        .relative { position: relative; }
        .absolute { position: absolute; }

        .left-3 { left: 12px; top: 50%; transform: translateY(-50%); }
        .right-2\.5 { right: 10px; top: 50%; transform: translateY(-50%); }
        .right-3 { right: 12px; top: 50%; transform: translateY(-50%); }
        .top-3 { top: 12px; }
        .bottom-3 { bottom: 12px; }

        .pr-10 { padding-right: 40px !important; }

        .w-full { width: 100%; }
        .w-14 { width: 56px; }
        .h-14 { height: 56px; }
        .h-11 { height: 44px; }
        .min-h-\[1024px\] { min-height: 1024px; }
        .max-w-\[460px\] { max-width: 460px; }

        .pointer-events-none { pointer-events: none; }

        .mt-space-xs { margin-top: 4px; }
        .mt-space-lg { margin-top: 24px; }
        .mt-space-md { margin-top: 16px; }
        .mb-space-md { margin-bottom: 16px; }
        .pb-space-lg { padding-bottom: 24px; }

        .select-none { user-select: none; }

        /* Material Symbols */
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'opsz' 24;
            font-size: 18px;
        }
        .material-symbols-outlined.fill { font-variation-settings: 'FILL' 1, 'opsz' 24; }

        /* Inputs */
        input, select {
            width: 100%;
            padding: 8px 12px 8px 36px;
            background: var(--surface-container-lowest);
            border: 1px solid var(--outline);
            border-radius: 8px;
            font: inherit;
            color: var(--on-surface);
            outline: none;
            box-sizing: border-box;
        }
        input:focus, select:focus {
            box-shadow: 0 0 0 3px var(--focus);
            border-color: var(--primary);
        }
        input::placeholder { color: var(--outline); }
        input:-webkit-autofill {
            -webkit-text-fill-color: var(--on-surface);
            transition: background-color 5000s ease-in-out 0s;
        }

        /* Button */
        .btn-primary {
            background: var(--primary);
            color: var(--on-primary);
            font-family: var(--font-title-sm);
            font-size: 15px;
            font-weight: 600;
            height: 44px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: background-color 0.2s;
        }
        .btn-primary:hover { background: var(--primary-hover); }
        .btn-primary:active { transform: translateY(1px); }

        .btn-ghost {
            background: transparent;
            border: none;
            color: var(--ink);
            cursor: pointer;
            padding: 8px 12px;
            font: inherit;
        }

        /* Form styles */
        .form-label {
            font-family: var(--font-title-sm);
            font-size: 13px;
            color: var(--on-surface);
            margin-bottom: 4px;
            display: block;
        }

        .form-group { margin-bottom: 16px; }

        .checkbox-label {
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            user-select: none;
        }

        .checkbox-label input[type="checkbox"] {
            width: 16px;
            height: 16px;
            cursor: pointer;
            accent-color: var(--primary);
        }

        .text-primary-hover:hover { color: var(--primary); }

        .uppercase { text-transform: uppercase; }
        .tracking-wider { letter-spacing: 0.05em; }
        .text-label-data-sm { font-size: 11px; }

        .text-center { text-align: center; }

        /* Badge */
        .badge-status {
            font-family: var(--font-title-sm);
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: var(--primary);
            background: var(--primary-soft);
            padding: 2px 8px;
            border-radius: 4px;
            display: inline-block;
        }

        /* Logo container */
        .logo-container {
            width: 56px;
            height: 56px;
            background: var(--primary);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 1px 2px rgba(0,0,0,0.05);
        }
        .logo-text {
            font-family: var(--font-title-sm);
            font-size: 20px;
            font-weight: 700;
            color: var(--on-primary);
            letter-spacing: -0.02em;
        }

        /* Toggle password */
        .password-toggle {
            position: absolute;
            right: 10px;
            padding: 4px;
            cursor: pointer;
            border: none;
            background: transparent;
            color: var(--outline);
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 4px;
        }
        .password-toggle:hover { color: var(--on-surface); }

        /* Compliance notice */
        .compliance-notice {
            background: var(--surface-container-low);
            border-radius: 8px;
            padding: 12px;
            display: flex;
            align-items: flex-start;
            gap: 12px;
        }
        .compliance-icon {
            color: var(--primary);
            font-size: 20px;
            margin-top: 2px;
        }

        /* Footer metadata */
        .footer-metadata {
            margin-top: 24px;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
            text-align: center;
        }
        .footer-metadata .sep { color: var(--outline-variant); }

        /* Card */
        .auth-card {
            background: var(--surface-container-lowest);
            border-radius: 12px;
            box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1), 0 4px 6px -2px rgba(0,0,0,0.05);
            padding: 24px;
            width: 100%;
            max-width: 460px;
        }

        .text-outline-variant { color: var(--outline-variant); }
        .text-label-data-sm { font-size: 11px; }

        .outline-none { outline: none; }
        .focus\\:outline-none:focus { outline: none; }
    </style>
</head>
<body>
    <main class="min-h-screen flex items-center justify-center p-space-md">
        <div class="w-full flex flex-col">
            <!-- Top Compliance Ledger Stamp -->
            <div class="py-space-xl px-space-md mb-space-md flex items-center justify-between text-primary">
                <div class="flex items-center space-x-space-xs">
                    <span class="material-symbols-outlined fill" style="font-size: 16px;">verified_user</span>
                    <span class="font-label-data-sm uppercase tracking-wider text-on-surface-variant">PORTAL ACCESS: CIRCULAR 230 NODE</span>
                </div>
                <div class="flex items-center space-x-space-xs">
                    <span class="inline-block w-1.5 h-1.5 rounded-full bg-primary"></span>
                    <span class="font-label-data-sm text-on-surface-variant">GATEWAY TX-01 ACTIVE</span>
                </div>
            </div>

            <div class="w-full flex items-center justify-center">
                <div class="auth-card">
                    <!-- Brand Identification Block -->
                    <div class="flex flex-col items-center text-center pb-space-lg">
                        <div class="logo-container">
                            <span class="logo-text">ETP</span>
                        </div>
                        <h1 class="font-title-sm text-on-surface tracking-tight" style="font-size: 22px; line-height: 28px; letter-spacing: -0.015em; font-weight: 600; margin: 8px 0 4px;">E Tax Planner</h1>
                        <p class="font-body-md text-on-surface-variant" style="margin-top: 4px;">Client Messaging Desk • Secure Staff Portal</p>
                    </div>

                    <!-- System Authentication Form -->
                    <form class="flex flex-col space-y-space-md mt-space-xs" method="POST" action="/login">
                        <?php echo csrf_field(); ?>

                        <!-- Field: Staff Work Email -->
                        <div class="form-group">
                            <div class="flex items-center justify-between mb-1">
                                <label class="form-label" for="email">Staff email</label>
                                <span class="font-label-data-sm text-outline">SSO ENABLED</span>
                            </div>
                            <div class="relative">
                                <span class="material-symbols-outlined absolute left-3 text-[18px] pointer-events-none">alternate_email</span>
                                <input class="outline-none" id="email" name="email" type="email" placeholder="e.vance@etaxplanner.com" value="<?php echo e(old('email')); ?>" required>
                            </div>
                            <?php $__errorArgs = ['email'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="text-red-500 text-sm mt-1"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>

                        <!-- Field: Cryptographic Password -->
                        <div class="form-group">
                            <div class="flex items-center justify-between mb-1">
                                <label class="form-label" for="password">Password</label>
                                <a class="font-body-sm text-primary text-primary-hover" href="#">Forgot password?</a>
                            </div>
                            <div class="relative">
                                <span class="material-symbols-outlined absolute left-3 text-[18px] pointer-events-none">lock</span>
                                <input style="padding-right:40px" class="outline-none" id="password" name="password" type="password" placeholder="••••••••••••••••" required>
                                <button class="password-toggle" type="button" id="togglePassword" aria-label="Toggle password visibility">
                                    <span class="material-symbols-outlined" id="pwdIcon">visibility</span>
                                </button>
                            </div>
                            <?php $__errorArgs = ['password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="text-red-500 text-sm mt-1"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>

                        <!-- Field: Casework Desk Assignment -->
                        <!-- <div class="form-group">
                            <label class="form-label" for="office">Practice Office &amp; Jurisdiction</label>
                            <div class="relative">
                                <span class="material-symbols-outlined absolute left-3 text-[18px] pointer-events-none">domain</span>
                                <select class="outline-none pr-8 appearance-none" id="office" name="office">
                                    <option value="TX-01" selected>Austin Downtown — Casework Desk (TX-01)</option>
                                    <option value="TX-02">Dallas Northpark — Casework Desk (TX-02)</option>
                                    <option value="NY-01">New York Financial Dist — Casework Desk (NY-01)</option>
                                    <option value="CA-01">San Francisco SOMA — Casework Desk (CA-01)</option>
                                </select>
                                <span class="material-symbols-outlined absolute right-3 text-[18px] pointer-events-none">unfold_more</span>
                            </div>
                        </div> -->

                        <!-- Persistence Verification Checkbox -->
                        <div class="flex items-center justify-between pt-space-xs">
                            <label class="checkbox-label">
                                <input type="checkbox" name="remember" value="1" checked>
                                <span class="font-body-md text-on-surface">Remember this workstation for 12 hours</span>
                            </label>
                        </div>

                        <!-- Primary Authenticate CTA -->
                        <div class="pt-space-xs">
                            <button class="btn-primary w-full" type="submit">
                                <span>Sign in to workspace</span>
                                <span class="material-symbols-outlined" style="font-size: 18px;">arrow_forward</span>
                            </button>
                        </div>
                    </form>

                    <!-- Compliance & Privileged Wire Protocol Notice -->
                    <div class="compliance-notice mt-space-lg">
                        <span class="compliance-icon material-symbols-outlined fill">policy</span>
                        <div class="flex flex-col gap-1">
                            <span class="badge-status">Regulated Casework Channel</span>
                            <p class="font-body-sm text-on-surface-variant" style="margin: 4px 0 0;">
                                Authorized tax personnel only. All outbound WhatsApp messages are cryptographically logged for IRS Circular 230 compliance and client privilege.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Trust Credentials & Monospaced Metadata Footer -->
            <div class="footer-metadata">
                <div class="flex flex-wrap items-center justify-center gap-x-2 gap-y-1 font-label-data-sm">
                    <span>v3.4.2</span>
                    <span>•</span>
                    <div class="flex items-center gap-1">
                        <span class="material-symbols-outlined fill" style="font-size: 12px;">lock</span>
                        <span>End-to-end encrypted session</span>
                    </div>
                    <span>•</span>
                    <span>SOC2 Type II Certified</span>
                </div>
                <div class="font-label-data-sm text-on-surface-variant">
                    INTERNAL AUDIT ID: 4188-CAS-TX01 • SHA-256 VERIFIED
                </div>
            </div>
        </div>
    </main>

    <script>
        (function initLoginForm() {
            const pwdInput = document.getElementById('password');
            const toggleBtn = document.getElementById('togglePassword');
            const pwdIcon = document.getElementById('pwdIcon');

            if (toggleBtn && pwdInput && pwdIcon) {
                toggleBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    const isPassword = pwdInput.getAttribute('type') === 'password';
                    pwdInput.setAttribute('type', isPassword ? 'text' : 'password');
                    pwdIcon.textContent = isPassword ? 'visibility_off' : 'visibility';
                });
            }
        })();
    </script>
</body>
</html><?php /**PATH D:\etp-wa-inbox\resources\views/auth/login.blade.php ENDPATH**/ ?>