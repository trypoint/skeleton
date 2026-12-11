# Shared-hosting verification

The optional hosting bundle passed certificate-verified local Nginx TLS with PHP FastCGI for configurable DocumentRoot and fixed public_html. A cleartext request with spoofed forwarded protocol was rejected. The default hosting bundle passed bearer setup in both layouts on the local PHP server with a simulated HTTPS variable.

Apache 2.4.71 passed local certificate-verified TLS, rewrite routing, private-file denial and the production account gate with configurable DocumentRoot. The Apache-specific fixed-root layout remains unverified.

The hosting checks used bundled production Composer dependencies. No Composer or SSH command was required on the test server. Real managed hosts, provider restrictions and Linux remain unverified. [Deployment instructions](../shared-hosting.md)
