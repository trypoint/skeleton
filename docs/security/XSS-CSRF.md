# Output and form security

PHP View escapes dynamic HTML and quoted attributes. Redirect and asset targets use validated local base paths. Forms use a session-bound random token and compare Origin when provided. Browser authentication uses an HttpOnly cookie. Bearer API authorization is independent.
