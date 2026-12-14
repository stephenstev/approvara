=== Approvara – New User Approval ===
Contributors: steve003
Tags: user approval, registration, approve users, membership, woocommerce
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

New users must be approved by an admin before they can log in. Approvals page, dashboard widget and editable email templates.

== Description ==

Approvara makes every new registration wait for administrator approval. It works out of the box, is lightweight, and works with standard WordPress and WooCommerce registration.

Useful for membership sites, B2B and trade portals, schools, associations, private communities and any site that wants to stop spam sign-ups.

= Features =

* New registrations are marked **Pending** automatically
* **Approvals page** (Users > Approvals) with summary cards and Pending / Rejected tabs
* **Dashboard widget** to approve or reject the latest sign-ups in one click
* **Editable email templates** with placeholders like {display_name}, {site_name} and {login_url}
* Turn each email on or off
* Choose **admin notification recipients** (several addresses allowed)
* Custom **From name and email**
* Plain text or HTML emails
* **Send test email** button
* Pending and rejected users cannot log in, with a clear message on the login screen
* **Approve / Reject** links for each user in Users > All Users
* **Bulk approve / reject**
* **Approval** status column with colored badges
* **Pending** and **Rejected** filters above the users list
* Pending count bubble on the Users menu
* Emails to the admin when a new user is waiting, and to the user when they register, are approved or are rejected
* Rejected users are logged out of all sessions
* Works with WooCommerce My Account registration
* Blocks application passwords (REST API / XML-RPC) for users who are not approved
* Existing users stay approved when you activate the plugin
* Users created by an admin are approved automatically
* Administrators can never be locked out
* Developer hooks to customize emails and react to status changes
* Translation ready
* Removes all its data when deleted

== Installation ==

1. Upload the plugin through Plugins > Add New > Upload Plugin, or install it from the plugin directory.
2. Activate Approvara.
3. Make sure Settings > General > "Anyone can register" is ticked, or use WooCommerce registration.
4. New users now appear in Users > Approvals. Set up your emails under Users > Approvals > Settings.

== Frequently Asked Questions ==

= What happens to users who registered before I activated the plugin? =

They stay approved and can log in as usual.

= Can administrators be locked out? =

No. Administrators (and super admins on multisite) are never blocked or rejected.

= Does it work with WooCommerce? =

Yes. Customers who register on the My Account page are set to pending and are not logged in automatically.

= Can I change the email text or recipient? =

Yes. Go to Users > Approvals > Settings to edit every email, choose who gets admin notifications and set the sender. Developers can also use the `approvara_email` filter (return false to cancel an email).

`add_filter( 'approvara_email', function ( $email, $type, $user ) {
    if ( 'admin_pending' === $type ) {
        $email['to'] = 'team@example.com';
    }
    return $email;
}, 10, 3 );`

= Does this plugin track users or send data anywhere? =

No. Approvara makes no external HTTP requests and has no analytics or tracking. It only stores each user's approval status (pending, approved or rejected) as user meta on your own site, plus its settings. Emails are sent with your site's normal wp_mail() to the addresses you choose.

= Can I run my own code when a user is approved? =

Yes, with the `approvara_status_changed` action. It receives the user ID, the new status and the old status.

== Screenshots ==

1. Approvals page with summary cards and Approve / Reject buttons
2. Dashboard widget with the latest pending users
3. Email settings: recipients, sender and templates
4. Users list with the Approval column
5. Login blocked for a pending user

== Changelog ==

= 1.0.0 =
* Initial release.
