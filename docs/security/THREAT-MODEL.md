# Threat model

Browser, bearer API and hosting operator traffic reach the public document root. Private configuration, tokens, accounts and SQLite data must stay outside it. Trust the canonical configured host and PHP's direct HTTPS indicator. Treat request content, cookie identifiers and bearer tokens as untrusted input. Deployment assumes the web server process and owner are trusted. Host compromise, misconfigured aliases, unbounded upstream workloads and a leaked bearer token remain deployment risks.
