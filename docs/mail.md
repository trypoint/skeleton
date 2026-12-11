# Mail

Use App\Infrastructure\Mail with an SMTP or SMTPS MAIL_DSN and a fixed MAIL_FROM_ADDRESS. With MAIL_DSN=log, development and testing record a generic delivery event without logging message bodies, addresses or links. Missing settings raise an explicit exception, and transport failures are redacted. Account recovery and verification do not yet invoke this service.
