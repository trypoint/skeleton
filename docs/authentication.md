# Authentication

Set AUTH_ENABLED=true in development or testing to use registration, login, logout, dashboard, email verification and password recovery. Production account routes remain disabled even when the flag is true.

Configure MAIL_DSN and MAIL_FROM_ADDRESS with a trusted development SMTP transport. The log transport acknowledges delivery without recording the email body or code. Request verification at /verify-email. Request password recovery at /forgot-password and enter the emailed code at /reset-password. Codes expire after 30 minutes and are stored as digests. Codes are scoped to one purpose and consumed in a transaction. Successful password reset invalidates existing authenticated sessions and all outstanding reset codes.

Verification records email ownership. Development login permits existing unverified accounts. Sessions use the configured idle lifetime and a 24-hour absolute limit. MFA, Passkeys, Remember Me, reauthentication, account management and session inventory remain incomplete. Production activation requires reviewed verification enforcement, delivery and abuse controls, plus independent review.
