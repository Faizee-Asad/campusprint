<section class="auth-shell">
    <div class="card auth-card">
        <div class="auth-head">
            <span class="chip chip-teal">Secure Sign In</span>
            <h1>Welcome to <?= e(config('app.name')) ?></h1>
            <p class="text-muted">Students sign in with mobile OTP. Print shop owners &amp; admins use email and password.</p>
        </div>

        <div class="tab-bar" role="tablist" aria-label="Login type">
            <button
                type="button"
                role="tab"
                class="tab-btn <?= $activeTab === 'customer' ? 'is-active' : '' ?>"
                aria-selected="<?= $activeTab === 'customer' ? 'true' : 'false' ?>"
                data-tab-target="panel-customer"
            >
                Student (OTP)
            </button>
            <button
                type="button"
                role="tab"
                class="tab-btn <?= $activeTab === 'staff' ? 'is-active' : '' ?>"
                aria-selected="<?= $activeTab === 'staff' ? 'true' : 'false' ?>"
                data-tab-target="panel-staff"
            >
                Shop / Admin
            </button>
        </div>

        <!-- Customer Phone OTP Panel -->
        <div
            id="panel-customer"
            class="tab-panel <?= $activeTab === 'customer' ? 'is-active' : '' ?>"
            role="tabpanel"
            data-send-url="<?= e(url('/api/auth/send-otp')) ?>"
            data-verify-url="<?= e(url('/api/auth/verify-otp')) ?>"
        >
            <div id="otp-feedback" class="alert alert-info" hidden></div>

            <form id="form-send-otp" class="stack-form" novalidate>
                <div class="field">
                    <label for="otp-phone">Mobile Number</label>
                    <div class="phone-input-wrap">
                        <span class="phone-prefix">+91</span>
                        <input
                            type="tel"
                            id="otp-phone"
                            name="phone"
                            inputmode="numeric"
                            maxlength="10"
                            placeholder="9876543210"
                            autocomplete="tel-national"
                            required
                        >
                    </div>
                    <small class="field-hint">Max 5 OTP requests per hour. Codes expire in 5 minutes.</small>
                </div>

                <button type="submit" class="btn btn-primary btn-block" id="btn-send-otp">
                    Send OTP
                </button>
            </form>

            <form id="form-verify-otp" class="stack-form" hidden novalidate>
                <div class="field">
                    <label for="otp-code">Enter 6-digit OTP</label>
                    <input
                        type="text"
                        id="otp-code"
                        name="otp"
                        inputmode="numeric"
                        maxlength="6"
                        placeholder="••••••"
                        autocomplete="one-time-code"
                        class="otp-input"
                        required
                    >
                    <small class="field-hint" id="otp-sent-hint"></small>
                </div>

                <div class="dev-otp-box" id="dev-otp-box" hidden>
                    <strong>Mock OTP (dev mode):</strong> <span id="dev-otp-value"></span>
                </div>

                <button type="submit" class="btn btn-primary btn-block" id="btn-verify-otp">
                    Verify &amp; Sign In
                </button>

                <div class="otp-secondary-actions">
                    <button type="button" class="link-btn" id="btn-change-phone">Change number</button>
                    <button type="button" class="link-btn" id="btn-resend-otp">Resend OTP</button>
                </div>
            </form>

            <p class="auth-privacy-note">
                Your phone number is never shown to other students and is used only for order &amp; delivery updates.
            </p>
        </div>

        <!-- Shop Owner / Delivery / Admin Email + Password Panel -->
        <div
            id="panel-staff"
            class="tab-panel <?= $activeTab === 'staff' ? 'is-active' : '' ?>"
            role="tabpanel"
        >
            <form method="post" action="<?= e(url('/login/staff')) ?>" class="stack-form">
                <?= csrf_field() ?>

                <div class="field">
                    <label for="staff-email">Email Address</label>
                    <input
                        type="email"
                        id="staff-email"
                        name="email"
                        value="<?= e(old('email')) ?>"
                        placeholder="owner@yourshop.com"
                        autocomplete="email"
                        required
                    >
                </div>

                <div class="field">
                    <label for="staff-password">Password</label>
                    <input
                        type="password"
                        id="staff-password"
                        name="password"
                        placeholder="Enter password"
                        autocomplete="current-password"
                        required
                    >
                </div>

                <button type="submit" class="btn btn-primary btn-block">
                    Sign In to Dashboard
                </button>
            </form>

            <?php if (config('app.env') !== 'production'): ?>
                <div class="dev-hint-box">
                    <strong>Local dev accounts</strong> (after importing <code>database/seed_dev.sql</code>):<br>
                    Admin: <code>admin@campusprint.local</code> / <code>Admin@1234</code><br>
                    Owner: <code>owner@campusprint.local</code> / <code>Owner@1234</code>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
