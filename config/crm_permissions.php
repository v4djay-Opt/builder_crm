<?php

/**
 * Versioned permission catalog and role presets (docs/04). Deny by default.
 * Scope: tenant | project | team | own.
 */
return [
    'permissions' => [
        'lead.read' => 'View leads', 'lead.create' => 'Create leads', 'lead.update' => 'Edit leads',
        'lead.assign' => 'Assign leads', 'lead.import' => 'Import leads', 'lead.export' => 'Export leads',
        'lead.merge' => 'Merge duplicate leads',
        'followup.manage' => 'Manage follow-up tasks',
        'visit.manage' => 'Manage site visits',
        'pipeline.configure' => 'Configure pipeline stages',
        'project.manage' => 'Manage projects, towers and pricing',
        'inventory.read' => 'View units and inventory', 'inventory.manage' => 'Block/unblock units',
        'inventory.hold' => 'Hold and release units',
        'booking.read' => 'View bookings', 'booking.create' => 'Create bookings', 'booking.approve' => 'Approve bookings',
        'booking.cancel' => 'Cancel bookings', 'discount.approve' => 'Approve discounts',
        'customer.read' => 'View customers', 'customer.update' => 'Edit customers',
        'kyc.read' => 'View KYC', 'kyc.manage' => 'Manage KYC',
        'payment.read' => 'View payments and ledger', 'payment.post' => 'Post payments',
        'payment.reverse' => 'Request reversals', 'payment.approve' => 'Approve reversals',
        'document.read' => 'View documents', 'document.manage' => 'Upload/manage documents',
        'document.generate' => 'Generate document PDFs',
        'partner.manage' => 'Manage channel partners', 'partner.lead.register' => 'Register partner leads',
        'partner.commission.approve' => 'Approve commissions', 'partner.payout.post' => 'Post payouts',
        'postsales.manage' => 'Manage post-sales requests and possession',
        'construction.update' => 'Update construction milestones',
        'report.read' => 'View reports', 'report.export' => 'Export reports',
        'integration.manage' => 'Manage integrations',
        'automation.manage' => 'Manage automation rules',
        'user.manage' => 'Manage users and memberships', 'role.manage' => 'Manage roles',
        'audit.read' => 'View audit log', 'settings.manage' => 'Manage company settings',
        'notification.manage' => 'Manage notification preferences for others',
    ],

    // preset => [permission => scope]; missing permissions are denied.
    'presets' => [
        'Super Admin' => ['*' => 'tenant'],
        'Sales Head' => [
            'lead.read' => 'project', 'lead.create' => 'project', 'lead.update' => 'project', 'lead.assign' => 'project',
            'lead.import' => 'project', 'lead.export' => 'project', 'lead.merge' => 'project',
            'followup.manage' => 'project', 'visit.manage' => 'project', 'pipeline.configure' => 'tenant',
            'inventory.read' => 'project', 'inventory.hold' => 'project',
            'booking.read' => 'project', 'booking.create' => 'project', 'booking.approve' => 'project', 'discount.approve' => 'project',
            'customer.read' => 'project', 'customer.update' => 'project',
            'payment.read' => 'project', 'document.read' => 'project', 'document.generate' => 'project',
            'report.read' => 'project', 'report.export' => 'project', 'audit.read' => 'tenant',
        ],
        'Sales Manager' => [
            'lead.read' => 'team', 'lead.create' => 'team', 'lead.update' => 'team', 'lead.assign' => 'team',
            'lead.merge' => 'team', 'followup.manage' => 'team', 'visit.manage' => 'team',
            'inventory.read' => 'project', 'inventory.hold' => 'team',
            'booking.read' => 'team', 'booking.create' => 'team', 'customer.read' => 'team', 'customer.update' => 'team',
            'document.read' => 'team', 'report.read' => 'team',
        ],
        'Pre-Sales Executive' => [
            'lead.read' => 'own', 'lead.create' => 'own', 'lead.update' => 'own',
            'followup.manage' => 'own', 'visit.manage' => 'own',
            'inventory.read' => 'project', 'customer.read' => 'own',
        ],
        'Sales Executive' => [
            'lead.read' => 'own', 'lead.create' => 'own', 'lead.update' => 'own',
            'followup.manage' => 'own', 'visit.manage' => 'own',
            'inventory.read' => 'project', 'inventory.hold' => 'own',
            'booking.read' => 'own', 'booking.create' => 'own', 'customer.read' => 'own', 'customer.update' => 'own',
            'document.read' => 'own',
        ],
        'Marketing Manager' => [
            'lead.read' => 'project', 'report.read' => 'project', 'report.export' => 'project',
            'integration.manage' => 'tenant',
        ],
        'Accountant' => [
            'payment.read' => 'project', 'payment.post' => 'project', 'payment.reverse' => 'project',
            'payment.approve' => 'project', 'customer.read' => 'project',
            'document.read' => 'project', 'document.generate' => 'project',
            'report.read' => 'project', 'report.export' => 'project',
            'booking.read' => 'project', 'booking.create' => 'project', 'inventory.read' => 'project',
        ],
        'CRM Executive' => [
            'customer.read' => 'project', 'customer.update' => 'project',
            'kyc.read' => 'project', 'kyc.manage' => 'project',
            'document.read' => 'project', 'document.manage' => 'project', 'document.generate' => 'project',
            'postsales.manage' => 'project', 'followup.manage' => 'project',
            'booking.read' => 'project', 'booking.create' => 'project', 'inventory.read' => 'project',
        ],
        'Channel Partner' => [
            'partner.lead.register' => 'own',
        ],
        'Project Engineer' => [
            'construction.update' => 'project', 'document.read' => 'project', 'document.manage' => 'project',
        ],
    ],
];
