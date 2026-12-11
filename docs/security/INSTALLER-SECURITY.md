# Installer security

The standard setup is a small local setup and migration script. A private lock coordinates setup calls. The generated .env is staged on the same filesystem and published without replacing an existing target. Private setup paths reject symbolic link escapes.

The base hosting bearer entry point checks native HTTPS, canonical host, an independently provisioned secret, an empty body and a private completion marker. Edge rate limiting remains part of that hosting profile.

The optional browser entry point delegates authorization expiry, CSRF, rate limiting, recovery and persistent completion to Point Installer. Application settings are provisioned privately. Both web profiles run the same Skeleton setup and migrations. Trust only native HTTPS derived from correctly configured server or proxy metadata.
