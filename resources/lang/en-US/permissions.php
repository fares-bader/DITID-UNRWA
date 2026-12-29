<?php

return [
    'warehouse-stocktakes' => ['name' => 'Warehouse stocktakes'],
    'warehouse-stocktakesreconcile' => ['name' => 'Reconcile approved stocktakes', 'note' => 'Adjust stock in managed or individually granted warehouses after approval.'],
    'warehouse-stocktakesview' => ['name' => 'View warehouse stocktakes', 'note' => 'Access reports only for individually granted warehouses. Warehouse managers retain access to their own warehouses.'],
    'warehouse-stocktakescreate' => ['name' => 'Create warehouse stocktakes', 'note' => 'Create stocktakes for individually granted warehouses.'],
    'warehouse-stocktakescount' => ['name' => 'Count warehouse stock', 'note' => 'Record counts and submit stocktakes for individually granted warehouses.'],
    'warehouse-stocktakesapprove' => ['name' => 'Approve warehouse stocktake reports', 'note' => 'Approve reports and reopen submitted stocktakes for individually granted warehouses. Approval does not adjust inventory.'],

    /*
    |--------------------------------------------------------------------------
    | Permissions
    |--------------------------------------------------------------------------
    | The following language lines are used in the user permissions system.
    | Each permission has a 'name' and a 'note' that describes
    | the permission in detail.
    |
    | DO NOT edit the keys (left-hand side) of each permission as these are
    | used throughout the system for translations.
    |---------------------------------------------------------------------------
    */

    'superuser' => [
        'name' => 'Super User',
        'note' => 'Determines whether the user has full access to all aspects of the admin. This setting overrides ALL more specific and restrictive permissions throughout the system. ',
    ],
    'admin' => [
        'name' => 'Admin Access',
        'note' => 'Determines whether the user has access to most aspects of the system EXCEPT the System Admin Settings. These users will be able to manage users, locations, categories, etc, but ARE constrained by Full Multiple Company Support if it is enabled.',
    ],

    'import' => [
        'name' => 'CSV Import',
        'note' => 'This will allow users to import even if access to users, assets, etc is denied elsewhere.',
    ],
    'import-permissions' => [
        'name' => 'Import Permissions',
        'note' => 'Controls which record types the user may import. The legacy CSV Import permission still grants access to all types.',
    ],
    'importsassets' => ['name' => 'Import Assets'],
    'importsasset-history' => ['name' => 'Import Asset History'],
    'importsasset-models' => ['name' => 'Import Asset Models'],
    'importsaccessories' => ['name' => 'Import Accessories'],
    'importscomponents' => ['name' => 'Import Components'],
    'importsconsumables' => ['name' => 'Import Consumables'],
    'importslicenses' => ['name' => 'Import Licenses'],
    'importsusers' => ['name' => 'Import Users'],
    'importslocations' => ['name' => 'Import Locations'],
    'importssuppliers' => ['name' => 'Import Suppliers'],
    'importsmanufacturers' => ['name' => 'Import Manufacturers'],
    'importscategories' => ['name' => 'Import Categories'],
    'importsdepartments' => ['name' => 'Import Departments'],
    'importscustom-fields' => ['name' => 'Import Custom Fields'],
    'importsfieldsets' => ['name' => 'Import Fieldsets'],
    'warehouse-transfersview' => [
        'name' => 'View Warehouse Transfers',
        'note' => 'Shows transfers for managed warehouses or individually assigned warehouses. Does not grant access to every warehouse.',
    ],
    'warehouse-transfersview-all' => [
        'name' => 'View All Warehouse Transfers',
        'note' => 'Allows the user to view transfers for every warehouse. Use this only for designated inventory supervisors.',
    ],
    'warehouse-transferscreate' => [
        'name' => 'Create Warehouse Transfers',
        'note' => 'Allows the user to create new warehouse transfer records.',
    ],
    'warehouse-transfersapprove' => [
        'name' => 'Approve Warehouse Transfers',
        'note' => 'Allows the user to approve warehouse transfer requests.',
    ],
    'warehouse-transfersreject' => [
        'name' => 'Reject Warehouse Transfers',
        'note' => 'Allows rejection of incoming transfers for individually assigned warehouses. Warehouse managers retain access to their own warehouses.',
    ],
    'warehouse-transfers' => [
        'name' => 'Warehouse Transfers',
    ],
    'reports' => [
        'name' => 'Reports Access',
        'note' => 'Determines whether the user has access to the Reports section of the application.',
    ],
    'reportsview' => [
        'name' => 'View Reports',
    ],
    'reportsexport' => [
        'name' => 'Export Reports',
        'note' => 'Requires View Reports. Allows exporting report data.',
    ],
    'reportstemplatesmanage' => [
        'name' => 'Manage Report Templates',
        'note' => 'Requires View Reports. Allows creating and managing your own report templates.',
    ],
    'reportsacceptancemanage' => [
        'name' => 'Manage Asset Acceptance',
        'note' => 'Requires View Reports. Allows sending reminders and deleting acceptance records.',
    ],
    'activityview' => [
        'name' => 'View Activity Report',
        'note' => 'Allows viewing and exporting the activity report.',
    ],

    'assets' => [
        'name' => 'Assets',
        'note' => 'Grants access to the Assets section of the application. ',
    ],

    'assetsview' => [
        'name' => 'View Assets',
        'note' => 'Note that users with this permission will also be able to see (not modify or delete) files uploaded to the asset model as well. This is to make it easier to share common documents like user manuals across assets without having to upload them to every asset, and to avoid having to grant the user permission to modify asset files.',
    ],

    'assetscreate' => [
        'name' => 'Create New Assets',
    ],

    'assetsedit' => [
        'name' => 'Edit Assets',
    ],

    'assetsdelete' => [
        'name' => 'Delete Assets',
    ],

    'assetscheckin' => [
        'name' => 'Check In',
        'note' => 'Check assets back into inventory that are currently checked out.',
    ],

    'assetscheckout' => [
        'name' => 'Check Out',
        'note' => 'Assign assets in inventory by checking them out.',
    ],

    'assetsaudit' => [
        'name' => 'Audit Assets',
        'note' => 'Allows the user to mark an asset as physically inventoried.',
    ],

    'assetsviewrequestable' => [
        'name' => 'View Requestable Assets',
        'note' => 'Allows the user to view assets that are marked as requestable.',
    ],

    'assetsviewencrypted-custom-fields' => [
        'name' => 'View Encrypted Custom Fields',
        'note' => 'Allows the user to view and modify encrypted custom fields on assets.',
    ],

    'accessories' => [
        'name' => 'Accessories',
        'note' => 'Grants access to the Accessories section of the application.',
    ],

    'accessoriesview' => [
        'name' => 'View Accessories',
    ],
    'accessoriescreate' => [
        'name' => 'Create New Accessories',
    ],
    'accessoriesedit' => [
        'name' => 'Edit Accessories',
    ],
    'accessoriesdelete' => [
        'name' => 'Delete Accessories',
    ],
    'accessoriescheckout' => [
        'name' => 'Check Out Accessories',
        'note' => 'Assign accessories in inventory by checking them out.',
    ],
    'accessoriescheckin' => [
        'name' => 'Check In Accessories',
        'note' => 'Check accessories back into inventory that are currently checked out.',
    ],
    'accessoriesfiles' => [
        'name' => 'Manage Accessory Files',
        'note' => 'Allows the user to upload, download, and delete files associated with accessories. (This only makes sense with view privileges or higher.)',
    ],

    'assetsfiles' => [
        'name' => 'Manage Asset Files',
        'note' => 'Allows the user to upload, download, and delete files associated with assets. (This only makes sense with view privileges or higher.)',
    ],

    'usersfiles' => [
        'name' => 'Manage User Files',
        'note' => 'Allows the user to upload, download, and delete files associated with users. (This only makes sense with view privileges or higher.)',
    ],

    'modelsfiles' => [
        'name' => 'Manage Model Files',
        'note' => 'Allows the user to upload, download, and delete files associated with asset models on both the model view and the asset view screens. (This only makes sense with view privileges or higher.)',
    ],

    'departmentsfiles' => [
        'name' => 'Manage Department Files',
        'note' => 'Allows the user to upload, download, and delete files associated with departments. (This only makes sense with view privileges or higher.)',
    ],

    'suppliersfiles' => [
        'name' => 'Manage Supplier Files',
        'note' => 'Allows the user to upload, download, and delete files associated with suppliers. (This only makes sense with view privileges or higher.)',
    ],

    'locationsfiles' => [
        'name' => 'Manage Location Files',
        'note' => 'Allows the user to upload, download, and delete files associated with locations.(This only makes sense with view privileges or higher.)',
    ],

    'companiesfiles' => [
        'name' => 'Manage Company Files',
        'note' => 'Allows the user to upload, download, and delete files associated with companies. (This only makes sense with view privileges or higher.)',
    ],

    'consumablesfiles' => [
        'name' => 'Manage Consumable Files',
        'note' => 'Allows the user to upload, download, and delete files associated with consumables. (This only makes sense with view privileges or higher.)',
    ],

    'consumables' => [
        'name' => 'Consumables',
        'note' => 'Grants access to the Consumables section of the application.',
    ],
    'consumablesview' => [
        'name' => 'View Consumables',
    ],
    'consumablescreate' => [
        'name' => 'Create New Consumables',
    ],
    'consumablesedit' => [
        'name' => 'Edit Consumables',
    ],
    'consumablesdelete' => [
        'name' => 'Delete Consumables',
    ],
    'consumablescheckout' => [
        'name' => 'Check Out Consumables',
        'note' => 'Assign consumables in inventory by checking them out.',
    ],

    'licenses' => [
        'name' => 'Licenses',
        'note' => 'Grants access to the Licenses section of the application.',
    ],
    'licensesview' => [
        'name' => 'View Licenses',
    ],
    'licensescreate' => [
        'name' => 'Create New Licenses',
    ],
    'licensesedit' => [
        'name' => 'Edit Licenses',
    ],
    'licensesdelete' => [
        'name' => 'Delete Licenses',
    ],
    'licensescheckout' => [
        'name' => 'Assign Licenses',
        'note' => 'Allows the user to assign licenses to assets or users.',
    ],
    'licensescheckin' => [
        'name' => 'Unassign Licenses',
        'note' => 'Allows the user to unassign licenses from assets or users.',
    ],
    'licensesfiles' => [
        'name' => 'Manage License Files',
        'note' => 'Allows the user to upload, download, and delete files associated with licenses.',
    ],
    'componentsfiles' => [
        'name' => 'Manage Component Files',
        'note' => 'Allows the user to upload, download, and delete files associated with components.',
    ],

    'licenseskeys' => [
        'name' => 'Manage License Keys',
        'note' => 'Allows the user to view product keys associated with licenses.',
    ],
    'components' => [
        'name' => 'Components',
        'note' => 'Grants access to the Components section of the application.',
    ],
    'componentsview' => [
        'name' => 'View Components',
    ],
    'componentscreate' => [
        'name' => 'Create New Components',
    ],
    'componentsedit' => [
        'name' => 'Edit Components',
    ],
    'componentsdelete' => [
        'name' => 'Delete Components',
    ],

    'componentscheckout' => [
        'name' => 'Check Out Components',
        'note' => 'Assign components in inventory by checking them out.',
    ],
    'componentscheckin' => [
        'name' => 'Check In Components',
        'note' => 'Check components back into inventory that are currently checked out.',
    ],
    'kits' => [
        'name' => 'Predefined Kits',
        'note' => 'Grants access to the Predefined Kits section of the application.',
    ],
    'kitsview' => [
        'name' => 'View Predefined Kits',
    ],
    'kitscreate' => [
        'name' => 'Create New Predefined Kits',
    ],
    'kitsedit' => [
        'name' => 'Edit Predefined Kits',
    ],
    'kitsdelete' => [
        'name' => 'Delete Predefined Kits',
    ],
    'users' => [
        'name' => 'Users',
        'note' => 'Grants access to the Users section of the application.',
    ],
    'usersview' => [
        'name' => 'View Users',
    ],
    'userscreate' => [
        'name' => 'Create New Users',
    ],
    'usersedit' => [
        'name' => 'Edit Users',
    ],
    'usersdelete' => [
        'name' => 'Delete Users',
    ],
    'models' => [
        'name' => 'Models',
        'note' => 'Grants access to the Models section of the application.',
    ],
    'modelsview' => [
        'name' => 'View Models',
    ],

    'modelscreate' => [
        'name' => 'Create New Models',
    ],
    'modelsedit' => [
        'name' => 'Edit Models',
    ],
    'modelsdelete' => [
        'name' => 'Delete Models',
    ],
    'categories' => [
        'name' => 'Categories',
        'note' => 'Grants access to the Categories section of the application.',
    ],
    'categoriesview' => [
        'name' => 'View Categories',
    ],
    'categoriescreate' => [
        'name' => 'Create New Categories',
    ],
    'categoriesedit' => [
        'name' => 'Edit Categories',
    ],
    'categoriesdelete' => [
        'name' => 'Delete Categories',
    ],
    'departments' => [
        'name' => 'Departments',
        'note' => 'Grants access to the Departments section of the application.',
    ],
    'departmentsview' => [
        'name' => 'View Departments',
    ],
    'departmentscreate' => [
        'name' => 'Create New Departments',
    ],
    'departmentsedit' => [
        'name' => 'Edit Departments',
    ],
    'departmentsdelete' => [
        'name' => 'Delete Departments',
    ],
    'locations' => [
        'name' => 'Locations',
        'note' => 'Grants access to the Locations section of the application.',
    ],
    'locationsview' => [
        'name' => 'View Locations',
    ],
    'locationscreate' => [
        'name' => 'Create New Locations',
    ],
    'locationsedit' => [
        'name' => 'Edit Locations',
    ],
    'locationsdelete' => [
        'name' => 'Delete Locations',
    ],
    'status-labels' => [
        'name' => 'Status Labels',
        'note' => 'Grants access to the Status Labels section of the application used by Assets.',
    ],
    'statuslabelsview' => [
        'name' => 'View Status Labels',
    ],
    'statuslabelscreate' => [
        'name' => 'Create New Status Labels',
    ],
    'statuslabelsedit' => [
        'name' => 'Edit Status Labels',
    ],
    'statuslabelsdelete' => [
        'name' => 'Delete Status Labels',
    ],
    'custom-fields' => [
        'name' => 'Custom Fields',
        'note' => 'Grants access to the Custom Fields section of the application used by Assets.',
    ],
    'customfieldsview' => [
        'name' => 'View Custom Fields',
    ],
    'customfieldscreate' => [
        'name' => 'Create New Custom Fields',
    ],
    'customfieldsedit' => [
        'name' => 'Edit Custom Fields',
    ],
    'customfieldsdelete' => [
        'name' => 'Delete Custom Fields',
    ],
    'suppliers' => [
        'name' => 'Suppliers',
        'note' => 'Grants access to the Suppliers section of the application.',
    ],
    'suppliersview' => [
        'name' => 'View Suppliers',
    ],
    'supplierscreate' => [
        'name' => 'Create New Suppliers',
    ],
    'suppliersedit' => [
        'name' => 'Edit Suppliers',
    ],
    'suppliersdelete' => [
        'name' => 'Delete Suppliers',
    ],
    'manufacturers' => [
        'name' => 'Manufacturers',
        'note' => 'Grants access to the Manufacturers section of the application.',
    ],
    'manufacturersview' => [
        'name' => 'View Manufacturers',
    ],
    'manufacturerscreate' => [
        'name' => 'Create New Manufacturers',
    ],
    'manufacturersedit' => [
        'name' => 'Edit Manufacturers',
    ],
    'manufacturersdelete' => [
        'name' => 'Delete Manufacturers',
    ],
    'companies' => [
        'name' => 'Companies',
        'note' => 'Grants access to the Companies section of the application.',
    ],
    'companiesview' => [
        'name' => 'View Companies',
    ],
    'companiescreate' => [
        'name' => 'Create New Companies',
    ],
    'companiesedit' => [
        'name' => 'Edit Companies',
    ],
    'companiesdelete' => [
        'name' => 'Delete Companies',
    ],
    'user-self-accounts' => [
        'name' => 'User Self Accounts',
        'note' => 'Grants non-admin users the ability to manage certain aspects of their own user accounts.',
    ],
    'selftwo-factor' => [
        'name' => 'Manage Two-Factor Authentication',
        'note' => 'Allows users to enable, disable, and manage two-factor authentication for their own accounts.',
    ],
    'selfapi' => [
        'name' => 'Manage API Tokens',
        'note' => 'Allows users to create, view, and revoke their own API tokens. User tokens will have the same permissions as the user who created them.',
    ],
    'selfedit-location' => [
        'name' => 'Edit Location',
        'note' => 'Allows users to edit the location associated with their own user account.',
    ],
    'selfcheckout-assets' => [
        'name' => 'Self Check Out Assets',
        'note' => 'Allows users to check out assets to themselves without admin intervention.',
    ],
    'selfview-purchase-cost' => [
        'name' => 'View Purchase Cost',
        'note' => 'Allows users to view the purchase cost of items in their account view.',
    ],

    'depreciations' => [
        'name' => 'Depreciation Management',
        'note' => 'Allows users to manage and view asset depreciation details.',
    ],
    'depreciationsview' => [
        'name' => 'View Depreciation Details',
    ],
    'depreciationsedit' => [
        'name' => 'Edit Depreciation Settings',
    ],
    'depreciationsdelete' => [
        'name' => 'Delete Depreciation Records',
    ],
    'depreciationscreate' => [
        'name' => 'Create Depreciation Records',
    ],

    'grant_all' => 'Grant all permissions for :area',
    'deny_all' => 'Deny all permissions for :area',
    'inherit_all' => 'Inherit all permissions for :area from permission groups',
    'grant' => 'Grant Permission for :area',
    'deny' => 'Deny Permission for :area',
    'inherit' => 'Inherit Permission for :area from permission groups',
    'use_groups' => 'We strongly suggest using Permission Groups instead of assigning individual permissions for easier management.',
    'cmdb-configurations' => [
        'name' => 'CMDB (Configurations)',
        'note' => 'Grants access to the CMDB (Configuration Management Database) section.',
    ],
    'cmdbview' => [
        'name' => 'View CMDB',
        'note' => 'Allows the user to view Configuration Items and Schemas.',
    ],
    'cmdbcreate' => [
        'name' => 'Create CMDB Items',
    ],
    'cmdbedit' => [
        'name' => 'Edit CMDB Items',
    ],
    'cmdbdelete' => [
        'name' => 'Delete CMDB Items',
    ],

    'unrwa-requests' => [
        'name' => 'UNRWA Requests',
        'note' => 'Controls the request queue and self-service equipment requests.',
    ],
    'unrwa_requestsmanage' => [
        'name' => 'Manage Requests',
        'note' => 'Allows the user to approve, fulfill, or cancel user requests.',
    ],

    'document-center' => [
        'name' => 'Document Center',
        'note' => 'Controls access to load notes and signed documents.',
    ],
    'document_centerview' => [
        'name' => 'View Document Center',
        'note' => 'Allows the user to access and view stored documents.',
    ],
    'document-centerview' => [
        'name' => 'View Document Center',
        'note' => 'Allows viewing document records and delivery history.',
    ],
    'document-centerprint' => [
        'name' => 'Print Combined Load Notes',
    ],
    'document-centerupload-signed' => [
        'name' => 'Upload Signed Documents',
    ],
    'document-centerdownload-signed' => [
        'name' => 'Download Signed Documents',
    ],
    'unrwa-requestsview' => [
        'name' => 'View All Requests',
    ],
    'unrwa-requestssubmit' => [
        'name' => 'Submit Equipment Requests',
        'note' => 'Allows users to submit requests and view their own request history.',
    ],
    'unrwa-requestsfulfill' => [
        'name' => 'Fulfill Requests',
        'note' => 'Requires Assets: Check Out to assign assets to requesters.',
    ],
    'unrwa-requestsedit' => [
        'name' => 'Edit Requests',
    ],
    'unrwa-requestscancel' => [
        'name' => 'Cancel or Reject Requests',
    ],
    'unrwa-requestsmanage' => [
        'name' => 'Full Request Management (Legacy)',
        'note' => 'Grants all request permissions. Clear this option to use the separate view, fulfill, edit, and cancel permissions.',
    ],
    'maintenance-types' => [
        'name' => 'Maintenance Types',
        'note' => 'Controls management of maintenance type definitions.',
    ],
    'maintenancesview' => [
        'name' => 'View Maintenance Types',
    ],
    'maintenancescreate' => [
        'name' => 'Create Maintenance Types',
    ],
    'maintenancesedit' => [
        'name' => 'Edit Maintenance Types',
    ],
    'maintenancesdelete' => [
        'name' => 'Delete Maintenance Types',
    ],
    'inventory-dashboard' => [
        'name' => 'Inventory Dashboard',
        'note' => 'Along with this permission, the user must manage a warehouse or have individual warehouse access selected on the user permissions tab. This permission does not grant system-wide inventory access. Administrators can view all inventory.',
    ],
    'inventory-dashboardview' => [
        'name' => 'View Inventory Dashboard',
    ],
    'load-notes' => [
        'name' => 'Load Notes',
        'note' => 'Controls printing asset delivery notes.',
    ],
    'load-notesprint' => [
        'name' => 'Print Load Notes',
    ],
    'check-in-receipts' => [
        'name' => 'Check-in Receipts',
        'note' => 'Controls printing asset check-in receipts.',
    ],
    'check-in-receiptsprint' => [
        'name' => 'Print Check-in Receipts',
    ],
    'cmdbmapview' => ['name' => 'View infrastructure map'],
    'cmdbracksmanage' => ['name' => 'Manage server rooms, racks and equipment placement'],
    'cmdbmapmanage' => ['name' => 'Arrange and save map layout'],
    'cmdbrelationships' => ['name' => 'Manage item and asset links'],
    'cmdbtypes' => ['name' => 'Manage configuration types'],
    'cmdbservices' => ['name' => 'Manage service items'],
    'cmdbincidents' => ['name' => 'Manage incidents and automatic downtime status'],
    'cmdbversionsrestore' => ['name' => 'Restore configuration versions'],
    'cmdbstatus' => ['name' => 'Update operational status'],
    'cmdbreports' => ['name' => 'View CMDB reports'],
    'cmdbexport' => ['name' => 'Export CMDB reports'],
    'cmdb-global-access' => ['name' => 'All CMDB locations, including unassigned items'],
    'cmdblocationsall' => ['name' => 'All CMDB locations, including unassigned items'],
];
