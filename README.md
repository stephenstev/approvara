# Approvara – New User Approval

A lightweight WordPress plugin that makes every new user wait for **administrator approval** before they can log in.

Useful for membership sites, B2B / trade portals, partner areas and any site where you want to check who signs up.

## Features

- New registrations are marked **Pending** automatically
- **Approvals page** (Users → Approvals) with summary cards and Pending / Rejected tabs
- **Dashboard widget** to approve or reject new sign-ups in one click
- **Editable email templates** with placeholders, on/off switch per email
- **Admin recipients**, **From name / email**, plain text or HTML, and a **Send test email** button
- Pending and rejected users **cannot log in** (clear error message on the login screen)
- **Approve / Reject** links on each user in *Users → All Users*
- **Bulk approve / reject** many users at once
- **Approval** status column with coloured badges
- **Pending** and **Rejected** filters above the users list
- Pending count bubble on the **Users** menu
- **Email notifications**
  - Admin: when a new user is waiting
  - User: when their account is approved or rejected
- Rejected users are logged out of all sessions
- Works with **WooCommerce** "My Account" registration (no auto-login for pending customers)
- Blocks **application passwords** (REST API / XML-RPC) for users who are not approved
- Logs out pending users if another plugin logs them in automatically
- Safe by default:
  - Existing users stay approved when you activate the plugin
  - Users created by an admin are approved automatically
  - Administrators (and multisite super admins) can never be locked out or rejected
- Secure: nonces, capability checks, sanitised input and escaped output
- Translation ready (`approvara` text domain)
- Clean uninstall (removes all plugin data)

## Requirements

- WordPress 6.0+
- PHP 7.4+

## Installation

1. Download this repository as a ZIP (**Code → Download ZIP**).
2. In WordPress go to **Plugins → Add New → Upload Plugin** and upload the ZIP.
3. Activate **Approvara**.
4. Make sure **Settings → General → Anyone can register** is ticked (or use WooCommerce registration).

## How it works

| Step | What happens |
| --- | --- |
| 1. User registers | Status is set to **Pending**. Admin gets an email. |
| 2. User tries to log in | Login is blocked with a "waiting for approval" message. |
| 3. Admin approves | Status becomes **Approved**. User gets an email with the login link. |
| 3. Admin rejects | Status becomes **Rejected**. User gets an email and is logged out everywhere. |

## Screenshots

**Users → Approvals page**

![Approvals page with summary cards and the pending users table](screenshots/approvals-page.png)

**Dashboard widget**

![Dashboard widget listing users waiting for approval](screenshots/dashboard-widget.png)

| Users list with status column and Approve/Reject links | Login blocked for a pending user |
|---|---|
| ![Users list](screenshots/screenshot-1.png) | ![Login blocked](screenshots/screenshot-2.png) |
| **Pending filter and menu badge** | **Bulk approve** |
| ![Pending filter](screenshots/screenshot-3.png) | ![Bulk approve](screenshots/screenshot-4.png) |

## For developers

### Actions

```php
// Runs after a user's status changes.
add_action( 'approvara_status_changed', function ( $user_id, $status, $old_status ) {
    // $status: 'pending' | 'approved' | 'rejected'
}, 10, 3 );
```

### Filters

```php
// Change or cancel any email. Return false to cancel.
add_filter( 'approvara_email', function ( $email, $type, $user ) {
    // $type: 'admin_pending' | 'user_approved' | 'user_rejected'
    if ( 'admin_pending' === $type ) {
        $email['to'] = 'team@example.com';
    }
    return $email;
}, 10, 3 );
```

### Helper

```php
Approvara_Status::get( $user_id );                       // 'pending' | 'approved' | 'rejected'
Approvara_Status::set( $user_id, Approvara_Status::APPROVED ); // change status (fires the action + emails)
```

## File structure

```
approvara/
├── approvara.php   Main plugin file
├── assets/admin.css           Admin styles
├── includes/
│   ├── class-approvara-status.php     Status storage and helpers
│   ├── class-approvara-auth.php       Registration and login checks
│   ├── class-approvara-emails.php     Email templates and sending
│   ├── class-approvara-settings.php   Settings page and sanitizing
│   ├── class-approvara-actions.php    Secure approve / reject handling
│   ├── class-approvara-admin.php      Users screen: column, links, bulk, filters
│   ├── class-approvara-page.php       Users → Approvals page
│   └── class-approvara-dashboard.php  Dashboard widget
├── uninstall.php              Removes plugin data on delete
├── readme.txt                 WordPress.org plugin readme
└── README.md
```

## Development

Built with AI assistance (Claude Code), then tested and reviewed by me.

## License

GPL-2.0-or-later
