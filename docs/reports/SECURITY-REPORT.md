# Alpha security review

The implementation agent reviewed the existing code and ran local regressions against applicable OWASP ASVS Level 2 controls. No unresolved critical or high-severity issue was found in the covered alpha paths. Full conformance and independent review remain pending. [Control matrix](../security/ASVS-MATRIX.md)

Concurrent reset requests previously reached recovery-code locks before account locks. Consumption now locks the account before its codes. Issuance checks the observed account version when inserting, so a request interrupted by a password change cannot insert a code for stale account state. The concurrent SQLite regression confirms that separate processes using two valid codes can increment the session version only once. Account cookies explicitly use a host-only domain.

API regressions verify expiry, revocation, strict payload fields, owner authorization and scopes. Trusted proxy handling remains driven by native server configuration. Production account routes remain disabled and password recovery and verification have been verified only with a local SMTP fixture.

The release-candidate review rechecked the frozen request paths, configuration, private-root validation and the two installer entry paths. Local Composer audits found no advisories. The public alpha keeps production account routes disabled. No runtime security change was introduced during packaging.

MFA, passkeys, Remember Me, reauthentication, account and session management, verified-email enforcement and production mail and abuse controls remain open. Provider validation and independent security review are still required.
