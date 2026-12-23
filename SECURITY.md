# Security policy

TayonSign handles signed documents, so security reports get priority.

## Reporting a vulnerability

Please **do not open a public issue**. Use one of these instead:

- **GitHub:** the repository's **Security** tab → **Report a vulnerability** (private)
- **Email:** support@tayon.ai, with "TayonSign security" in the subject

Include what you found, how to reproduce it, and what an attacker could do with it. Please don't send real documents or personal data.

## Testing

Test against your own installation, not against sign.tayon.app. Do not access other people's documents, send mail to people who did not agree to it, or run load tests on the hosted service.

## Supported versions

Fixes go to the `main` branch. If you host TayonSign yourself, keep up with `main` and run `composer audit` regularly.
