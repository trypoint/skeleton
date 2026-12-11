# Authentication

Development accounts use native Argon2id and native file sessions. Login and logout rotate the session ID. Idle and absolute expiry apply on request. Registration supplies no administrative role. Verification, recovery, remember-me, reauthentication and MFA remain outstanding. Production account routes are disabled.
