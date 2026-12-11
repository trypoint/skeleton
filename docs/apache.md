# Apache

Point DocumentRoot at public and allow the required rewrite directives. Set TraceEnable Off and LimitRequestBody to 16384 in the host configuration. Confirm HTTPS and Authorization reach PHP. Enable CGIPassAuth in the virtual host when your PHP handler needs it for bearer routes. With FastCGI, bind PHP privately and ensure it receives the canonical front-controller filename. A local Apache TLS and rewrite smoke test is available in tools/verify-apache.py.
