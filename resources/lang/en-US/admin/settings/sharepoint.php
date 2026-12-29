<?php

return [
    'title' => 'SharePoint archiving',
    'description' => 'The system keeps every signed copy in internal storage. Choose whether to send a second copy to SharePoint.',
    'methods' => [
        'local' => 'Internal storage only',
        'email' => 'SharePoint via Power Automate (email)',
        'api' => 'Direct SharePoint upload (Microsoft Graph)',
    ],
    'fields' => [
        'sharepoint_method' => 'Archive method',
        'sharepoint_archive_email' => 'Archive email address',
        'sharepoint_tenant_id' => 'Directory (tenant) ID',
        'sharepoint_client_id' => 'Application (client) ID',
        'sharepoint_site_id' => 'SharePoint site ID',
        'sharepoint_drive_id' => 'Document library (drive) ID',
        'sharepoint_client_secret' => 'Client secret value',
    ],
    'email_help' => 'Enter the mailbox that receives signed copies. Set up a Power Automate flow to save the attachments to SharePoint.',
    'api_help' => 'Use a Microsoft Entra app registration with write access to the document library. Signed copies go in the UNRWA_Signed_Notes folder in that library.',
    'secret_help' => 'Leave blank to keep the saved secret.',
];
