# Security Policy

## Supported versions

Only the latest release of Mirrora RTL Audit receives security fixes. Please update before reporting, and say which version you tested.

## Reporting a vulnerability

Please do not open a public issue for a security problem. Report it privately through GitHub:

1. Go to the repository's **Security** tab.
2. Choose **Report a vulnerability** (private vulnerability reporting).
3. Fill in the form.

## What to include

- The Mirrora RTL Audit version, WordPress version and PHP version.
- A description of the problem and who it affects (which user role, what they can do).
- Steps to reproduce, or a proof of concept.
- The impact you expect, and a suggested fix if you have one.

## What to expect

I will acknowledge your report within 7 days and aim to share an assessment or fix plan within 30 days. This is a volunteer project, so these are goals, not guarantees. I will keep you updated, credit you in the release notes if you want that, and ask you to wait until a fix is released before publishing details.

## Security model

- Admin-only: scanning, settings and previews require a capability check, and state-changing actions require a nonce.
- Read-only: the plugin reads theme and plugin CSS but never writes to theme or plugin files.
- No external requests: no remote HTTP calls, tracking or remote assets.

A report that breaks any of these three points is in scope and will be treated as a priority.
