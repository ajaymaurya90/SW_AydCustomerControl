# CustomerApproval Plugin for Shopware 6.6+

## Overview

The CustomerApproval plugin adds a “Registration only after approval” feature to Shopware 6.6+.
It ensures that new customers must be reviewed and approved before they can log in.
Additionally, the plugin supports:
```
1. Configurable pending group for new registrations.
2. Auto-approval for selected groups.
3. Custom registration fields (VAT number, document upload).
4. Stable workflow: pending customers cannot log in until approved.
5. Automatic email templates (Pending, Approved, Rejected).
6. Full Flow Builder integration, so admins can add custom workflows (emails, Slack, ERP, etc.).
```

## Features
* Block login for unapproved users.
* Approve / Reject customers directly in the Admin Customer Detail page.
* Custom fields in registration: VAT number and company document upload.
* Plugin configuration in Administration:
  * Pending group ID.
  * Auto-approved groups.
  * Required registration fields.

* Built-in email templates:
  * Customer Pending Approval
  * Customer Approved
  * Customer Rejected

* Flow Builder events:
  * customer_approval.pending   
  * customer_approval.approved
  * customer_approval.rejected


## Installation

-> Copy the plugin to:
    
    custom/plugins/CustomerApproval

-> Install & activate via CLI:

    bin/console plugin:refresh
    bin/console plugin:install --activate CustomerApproval
    bin/console cache:clear

Log in to Shopware Admin → Extensions → My Extensions and confirm activation.


## Configuration

-> Navigate to:

    Settings → Plugins → Customer Approval

-> Available options:
* Pending Group ID – UUID of the group where pending users are assigned.
* Auto-Approved Groups – Customer groups that don’t require approval.
* Required Registration Fields – Choose which fields must be filled (VAT, Document).

## Workflow

1. Customer registers with VAT/document fields.
2. They are assigned to Pending group and cannot log in.
3. Customer receives “Pending Approval” email.
4. Admin reviews customer in Admin → Customers → Detail Page:
5. Approve → Customer moved to target group, receives “Approved” email.
6. Reject → Customer stays inactive, receives “Rejected” email.
7. Flow Builder events fire, allowing further automation (e.g., notify sales team, sync to ERP).

## Email Templates

The plugin auto-installs 3 templates:

    customer_approval_pending → “Your account is pending approval.”
    customer_approval_approved → “Your account has been approved.”
    customer_approval_rejected → “Your account has been rejected.”

You can edit them under:

    Settings → Email Templates.

## Flow Builder Integration

You get 3 new triggers in Flow Builder:

    Customer Approval: Pending
    Customer Approval: Approved
    Customer Approval: Rejected

Example use cases:

* Send “Approved” email automatically.
* Notify admin in Slack when a new customer is pending.
* Reject customers and automatically create a support ticket.

## File Structure (important parts)
````
custom/plugins/CustomerApproval/
├── CustomerApproval.php                 # Plugin entry point
├── src/
│   ├── Subscriber/                      # Registration & login subscribers
│   ├── Event/                           # Custom Flow Builder events
│   ├── Service/                         # Mail template installer
│   └── Resources/
│       ├── config/system.xml            # Plugin config form
│       ├── views/storefront/...         # Extended registration form
│       └── app/administration/...       # Admin extensions

````

## Testing

* Register as new customer → should be placed in Pending group.
* Try to log in as pending → should be blocked with error.
* Approve customer → should move to configured group & login allowed.
* Check emails → pending/approved/rejected mails should be sent.
* Open Flow Builder → configure additional automation.

## Requirements

    Shopware 6.6 or later
    PHP ≥ 8.1

📌 Notes
* Uploaded documents are stored in /files/customer_docs/. Adjust path & permissions as needed.
* Ensure mailer is configured correctly in Shopware.
* Extend easily with new fields via customFields.

