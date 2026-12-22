<?php

/*
| Society identity, policy and access configuration.
| Branding and contact details MUST be supplied by the society's authorised
| leadership; the defaults below are a working title only.
*/

return [
    'name' => env('SOCIETY_NAME', 'Ethiopian Society of Pediatric Hematology and Oncology'),
    'short_name' => env('SOCIETY_SHORT_NAME', 'ESPHO'),
    'tagline' => env('SOCIETY_TAGLINE', 'Advancing care for children with blood disorders and cancer in Ethiopia'),
    'logo' => env('SOCIETY_LOGO', '/images/logo.jpg'),
    'contact' => [
        'email' => env('SOCIETY_EMAIL'),
        'phone' => env('SOCIETY_PHONE'),
        'address' => env('SOCIETY_ADDRESS'),
    ],
    'timezone' => 'Africa/Addis_Ababa',

    // Require two-factor sign-in for staff roles. Off for now at the society's request; set MFA_REQUIRED=true to enforce.
    'mfa_required' => (bool) env('MFA_REQUIRED', false),
    'currency' => 'ETB',
    'locales' => ['en' => 'English', 'am' => 'አማርኛ'],

    'numbering' => [
        'member_prefix' => env('MEMBER_NO_PREFIX', 'ESPHO'),
        'invoice_prefix' => env('INVOICE_PREFIX', 'INV'),
        'receipt_prefix' => env('RECEIPT_PREFIX', 'RCT'),
    ],

    'membership' => [
        // Days before expiry on which renewal reminders are sent.
        'reminder_days' => array_map('intval', explode(',', env('RENEWAL_REMINDER_DAYS', '30,7,1'))),
        'invoice_due_days' => (int) env('INVOICE_DUE_DAYS', 30),
        // Days before expiry from which a member may renew early.
        'renewal_window_days' => (int) env('RENEWAL_WINDOW_DAYS', 60),
    ],

    'uploads' => [
        'max_kb' => (int) env('UPLOAD_MAX_KB', 5120),
        'document_mimes' => ['pdf', 'jpg', 'jpeg', 'png'],
        'resource_mimes' => ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png', 'zip'],
        // Optional virus scanner command, e.g. "clamdscan --no-summary". Empty = mark 'skipped'.
        'scan_command' => env('UPLOAD_SCAN_COMMAND'),
    ],

    'document_types' => [
        'license' => 'Professional license',
        'degree' => 'Degree / specialty certificate',
        'id' => 'Identification document',
        'student_letter' => 'Training or student letter',
        'other' => 'Other supporting document',
    ],

    'regions' => [
        'Addis Ababa', 'Afar', 'Amhara', 'Benishangul-Gumuz', 'Central Ethiopia', 'Dire Dawa', 'Gambela',
        'Harari', 'Oromia', 'Sidama', 'Somali', 'South Ethiopia', 'South West Ethiopia', 'Tigray', 'Outside Ethiopia',
    ],

    /*
    | Role slugs => human names. 'member' is implicit (any account).
    */
    'roles' => [
        'super_admin' => 'Super administrator',
        'membership_officer' => 'Membership officer',
        'finance_officer' => 'Finance officer',
        'finance_approver' => 'Finance approver',
        'content_editor' => 'Content editor',
        'publisher' => 'Publisher',
        'society_admin' => 'Society administrator',
        'system_admin' => 'System administrator',
    ],

    /*
    | Permission catalogue shown on the Roles screen, grouped. Every key here is
    | a Gate ability checked on protected actions. The super administrator role
    | always has every permission.
    */
    // Who a membership category is for. Shapes the application form and the public membership page.
    'member_types' => [
        'individual' => ['label' => 'Professionals', 'intro' => 'For doctors, nurses and other health professionals and trainees working with children with blood disorders and cancer.'],
        'organization' => ['label' => 'Organizations', 'intro' => 'For hospitals, universities, NGOs, government bodies and companies that support the society\'s mission.'],
        'supporter' => ['label' => 'Supporters', 'intro' => 'For parents, survivors, volunteers and anyone who wants to support children with cancer and blood disorders.'],
    ],
    'organization_types' => [
        'hospital' => 'Hospital or health facility', 'university' => 'University or training institution', 'ngo' => 'NGO or foundation',
        'government' => 'Government body', 'company' => 'Company (pharma, diagnostics, other)', 'other' => 'Other',
    ],

    'permissions' => [
        'General' => [
            'admin.access' => 'Open the staff admin area',
            'analytics.view' => 'View site analytics (visits, top pages, social media traffic)',
        ],
        'Members' => [
            'members.view' => 'View member records',
            'members.manage' => 'Add and edit members, change membership status and level',
            'members.delete' => 'Delete member accounts (financial records are kept)',
            'members.import' => 'Import members from CSV',
            'members.export' => 'Export member lists',
            'applications.review' => 'Review and decide applications',
            'documents.view' => 'Open applicants\' uploaded documents',
            'categories.manage' => 'Manage membership levels (categories)',
            'fees.manage' => 'Set membership fees',
        ],
        'Finance' => [
            'finance.view' => 'View invoices, payments and reports',
            'finance.operate' => 'Record transfers, reconcile, prepare refunds',
            'finance.approve' => 'Approve manual payments, waivers and refunds',
            'finance.export' => 'Export finance reports',
        ],
        'Content' => [
            'content.edit' => 'Write and edit pages, news, events, resources',
            'content.publish' => 'Publish, schedule and unpublish content',
            'knowledge.review' => 'Review members\' research, publication and grant submissions for the knowledge hub',
            'site.design' => 'Change the site theme, section layouts and navigation menus',
            'events.registrations' => 'View and manage event registrations',
        ],
        'Administration' => [
            'messages.view' => 'Read contact-form messages',
            'support.manage' => 'Answer help and support tickets and edit the help centre',
            'security.sessions' => 'View sign-in history and end other users\' sessions and devices',
            'templates.manage' => 'Edit e-mail templates',
            'settings.manage' => 'Change site settings',
            'roles.manage' => 'Create roles, set permissions and assign roles to users',
            'audit.view' => 'View the audit log',
            'system.health' => 'View system health',
        ],
    ],

    /*
    | Default permissions for the built-in roles, applied when a role is first
    | created. After that, permissions are edited on the Roles screen.
    | System administrators deliberately have no member-record or finance access.
    */
    'abilities' => [
        'admin.access' => ['membership_officer', 'finance_officer', 'finance_approver', 'content_editor', 'publisher', 'society_admin', 'system_admin'],
        'members.view' => ['membership_officer', 'society_admin'],
        'members.manage' => ['membership_officer', 'society_admin'],
        'members.import' => ['membership_officer', 'society_admin'],
        'members.export' => ['membership_officer', 'society_admin'],
        'applications.review' => ['membership_officer'],
        'documents.view' => ['membership_officer'],
        'categories.manage' => ['membership_officer', 'society_admin'],
        'fees.manage' => ['society_admin'],
        'finance.view' => ['finance_officer', 'finance_approver', 'society_admin'],
        'finance.operate' => ['finance_officer'],
        'finance.approve' => ['finance_approver'],
        'finance.export' => ['finance_officer', 'finance_approver', 'society_admin'],
        'content.edit' => ['content_editor', 'publisher'],
        'content.publish' => ['publisher'],
        'messages.view' => ['society_admin', 'membership_officer'],
        'templates.manage' => ['society_admin'],
        'settings.manage' => ['society_admin'],
        'roles.manage' => ['society_admin'],
        'audit.view' => ['society_admin'],
        'system.health' => ['system_admin', 'society_admin'],
        'analytics.view' => ['society_admin', 'publisher', 'content_editor'],
        'knowledge.review' => ['society_admin', 'publisher', 'content_editor'],
        'site.design' => ['society_admin', 'publisher'],
        'support.manage' => ['society_admin', 'membership_officer'],
        'security.sessions' => ['society_admin', 'system_admin'],
        'events.registrations' => ['society_admin', 'publisher', 'content_editor', 'membership_officer'],
        'members.delete' => ['society_admin'],
    ],
];
