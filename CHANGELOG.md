# Changelog

## [1.0.0] - 2026-05-25
### Added
- User registration and login with bcrypt passwords
- CSRF protection on all forms
- Survey CRUD (create, edit, delete, activate)
- Question builder: radio, checkbox, text types
- Public survey links for anonymous responses
- Email invitations via PHPMailer + SMTP
- Survey results with percentage bars
- CSV export of responses
- File upload and download (5MB limit)
- PayPal sandbox payment for premium upgrade
- Admin panel: user management, role editing
- Password reset via email token
- AES-256 email encryption option
- Session security with regeneration

### Fixed
- CSRF token not refreshing after submit
- Session secure flag on HTTPS
- CSV export encoding for Excel
- Flash message z-index overlap
- Login brute-force protection

### Database
- Full schema with 12 tables
- Performance indexes and composite indexes
- Stored procedure for token cleanup
- Views for survey stats and admin overview
