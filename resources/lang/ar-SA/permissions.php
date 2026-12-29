<?php

return [
    'cmdb-global-access' => ['name' => 'كل مواقع CMDB بما فيها العناصر غير المرتبطة بموقع'],
    'warehouse-stocktakes' => ['name' => 'جرد المستودعات'],
    'warehouse-stocktakesreconcile' => ['name' => 'تنفيذ المطابقة الجردية', 'note' => 'تسوية الأرصدة بعد اعتماد الجرد ضمن المستودعات التي يديرها المستخدم أو الممنوحة له فردياً.'],
    'warehouse-stocktakesview' => ['name' => 'عرض جرد المستودعات', 'note' => 'عرض تقارير المستودعات الممنوحة فردياً فقط. يحتفظ مدير المستودع بالوصول لمستودعاته.'],
    'warehouse-stocktakescreate' => ['name' => 'إنشاء جرد مستودع', 'note' => 'إنشاء جلسات جرد للمستودعات الممنوحة فردياً.'],
    'warehouse-stocktakescount' => ['name' => 'عد مخزون المستودع', 'note' => 'تسجيل الأعداد وإرسال الجرد للاعتماد للمستودعات الممنوحة فردياً.'],
    'warehouse-stocktakesapprove' => ['name' => 'اعتماد تقارير الجرد', 'note' => 'اعتماد التقرير وإعادة فتح الجرد للمستودعات الممنوحة فردياً. الاعتماد لا يعدل المخزون.'],

    'warehouse-transfersview' => [
        'name' => 'عرض مناقلات المستودعات',
        'note' => 'تسمح للمستخدم بعرض المناقلات المرتبطة بمستودعاته.',
    ],
    'warehouse-transfersview-all' => [
        'name' => 'عرض جميع مناقلات المستودعات',
        'note' => 'تسمح للمستخدم بعرض مناقلات جميع المستودعات.',
    ],
    'warehouse-transferscreate' => [
        'name' => 'إنشاء مناقلات المستودعات',
    ],
    'warehouse-transfersapprove' => [
        'name' => 'الموافقة على مناقلات المستودعات',
    ],
    'warehouse-transfersreject' => [
        'name' => 'رفض مناقلات المستودعات',
        'note' => 'تسمح برفض المناقلات الواردة للمستودعات الممنوحة للمستخدم. يحتفظ المدير بصلاحية مراجعة مستودعاته.',
    ],
    'warehouse-transfers' => [
        'name' => 'مناقلات المستودعات',
    ],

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
        'name' => 'صلاحيات الاستيراد',
        'note' => 'تحدد أنواع السجلات التي يمكن للمستخدم استيرادها. صلاحية الاستيراد القديمة ما زالت تمنح الوصول إلى كل الأنواع.',
    ],
    'importsassets' => ['name' => 'استيراد الأصول'],
    'importsasset-history' => ['name' => 'استيراد سجل حركة الأصول'],
    'importsasset-models' => ['name' => 'استيراد موديلات الأصول'],
    'importsaccessories' => ['name' => 'استيراد الملحقات'],
    'importscomponents' => ['name' => 'استيراد المكونات'],
    'importsconsumables' => ['name' => 'استيراد المواد الاستهلاكية'],
    'importslicenses' => ['name' => 'استيراد التراخيص'],
    'importsusers' => ['name' => 'استيراد المستخدمين'],
    'importslocations' => ['name' => 'استيراد المواقع'],
    'importssuppliers' => ['name' => 'استيراد الموردين'],
    'importsmanufacturers' => ['name' => 'استيراد الشركات المصنّعة'],
    'importscategories' => ['name' => 'استيراد الفئات'],
    'importsdepartments' => ['name' => 'استيراد الأقسام'],
    'importscustom-fields' => ['name' => 'استيراد الحقول المخصصة'],
    'importsfieldsets' => ['name' => 'استيراد مجموعات الحقول'],

    'reports' => [
        'name' => 'Reports Access',
        'note' => 'Determines whether the user has access to the Reports section of the application.',
    ],

    'assets' => [
        'name' => 'الأصول',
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
        'name' => 'ملحقات',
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
        'name' => 'المواد الاستهلاكية',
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
        'name' => 'التراخيص',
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
        'name' => 'المكونات',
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
        'name' => 'مجموعات محددة مسبقاً',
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
        'name' => 'المستخدمين',
        'note' => 'Grants access to the Users section of the application.',
    ],
    'usersview' => [
        'name' => 'عرض المستخدمين',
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
        'name' => 'عرض الموديلات',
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
        'name' => 'التصنيفات',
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
        'name' => 'الإدارات',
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
        'name' => 'المواقع',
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
        'name' => 'تسميات الحالة',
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
        'name' => 'حقول مخصصة',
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
        'name' => 'الموردون',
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
        'name' => 'الشركات المصنعة',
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
        'name' => 'الشركات',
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

    'reportsview' => [
        'name' => 'عرض التقارير',
    ],
    'reportsexport' => [
        'name' => 'تصدير التقارير',
        'note' => 'تتطلب صلاحية عرض التقارير، وتسمح بتصدير بياناتها.',
    ],
    'reportstemplatesmanage' => [
        'name' => 'إدارة قوالب التقارير',
        'note' => 'تتطلب صلاحية عرض التقارير، وتسمح بإنشاء قوالب المستخدم وإدارتها.',
    ],
    'reportsacceptancemanage' => [
        'name' => 'إدارة استلام الأصول',
        'note' => 'تتطلب صلاحية عرض التقارير، وتسمح بإرسال التذكيرات وحذف سجلات الاستلام.',
    ],
    'activityview' => [
        'name' => 'عرض تقرير النشاط',
        'note' => 'تسمح بعرض تقرير النشاط وتصديره.',
    ],
    'document-center' => [
        'name' => 'مركز المستندات',
        'note' => 'تتحكم بالوصول إلى أذونات التسليم والمستندات الموقعة.',
    ],
    'document-centerview' => [
        'name' => 'عرض مركز المستندات',
        'note' => 'تسمح بعرض سجلات المستندات وسجل التسليم.',
    ],
    'document-centerprint' => [
        'name' => 'طباعة أذونات التسليم المجمعة',
    ],
    'document-centerupload-signed' => [
        'name' => 'رفع المستندات الموقعة',
    ],
    'document-centerdownload-signed' => [
        'name' => 'تنزيل المستندات الموقعة',
    ],
    'unrwa-requests' => [
        'name' => 'طلبات الأونروا',
        'note' => 'تتحكم بقائمة الطلبات وبطلبات المستخدم الذاتية.',
    ],
    'unrwa-requestsview' => [
        'name' => 'عرض جميع الطلبات',
    ],
    'unrwa-requestssubmit' => [
        'name' => 'إرسال طلبات المعدات',
        'note' => 'تسمح بإرسال الطلبات وعرض سجل طلبات المستخدم نفسه.',
    ],
    'unrwa-requestsfulfill' => [
        'name' => 'تنفيذ تسليم الطلبات',
        'note' => 'تتطلب أيضاً صلاحية تسليم الأصول إلى المستخدمين.',
    ],
    'unrwa-requestsedit' => [
        'name' => 'تعديل الطلبات',
    ],
    'unrwa-requestscancel' => [
        'name' => 'إلغاء الطلبات أو رفضها',
    ],
    'unrwa-requestsmanage' => [
        'name' => 'إدارة كاملة للطلبات (صلاحية قديمة)',
        'note' => 'تمنح جميع صلاحيات الطلبات. ألغِ تحديدها لاستخدام صلاحيات العرض والتسليم والتعديل والإلغاء المنفصلة.',
    ],
    'maintenance-types' => [
        'name' => 'أنواع الصيانة',
        'note' => 'تتحكم بإدارة تعريفات أنواع الصيانة.',
    ],
    'maintenancesview' => [
        'name' => 'عرض أنواع الصيانة',
    ],
    'maintenancescreate' => [
        'name' => 'إنشاء أنواع الصيانة',
    ],
    'maintenancesedit' => [
        'name' => 'تعديل أنواع الصيانة',
    ],
    'maintenancesdelete' => [
        'name' => 'حذف أنواع الصيانة',
    ],
    'inventory-dashboard' => [
        'name' => 'لوحة المخزون',
        'note' => 'إضافةً إلى هذه الصلاحية، يجب أن يدير المستخدم مستودعاً أو يتم تحديد المستودعات المسموح بها ضمن تبويب صلاحيات المستخدم الفردية. لا تمنح هذه الصلاحية عرض كامل المخزون وحدها. يستطيع الأدمن عرض كامل المخزون.',
    ],
    'inventory-dashboardview' => [
        'name' => 'عرض لوحة المخزون',
    ],
    'load-notes' => [
        'name' => 'أذونات التسليم',
        'note' => 'تتحكم بطباعة أذونات تسليم الأصول.',
    ],
    'load-notesprint' => [
        'name' => 'طباعة أذونات التسليم',
    ],
    'check-in-receipts' => [
        'name' => 'إيصالات الاستلام',
        'note' => 'تتحكم بطباعة إيصالات استلام الأصول.',
    ],
    'check-in-receiptsprint' => [
        'name' => 'طباعة إيصالات الاستلام',
    ],

    'grant_all' => 'Grant all permissions for :area',
    'deny_all' => 'Deny all permissions for :area',
    'inherit_all' => 'Inherit all permissions for :area from permission groups',
    'grant' => 'Grant Permission for :area',
    'deny' => 'Deny Permission for :area',
    'inherit' => 'Inherit Permission for :area from permission groups',
    'use_groups' => 'We strongly suggest using Permission Groups instead of assigning individual permissions for easier management.',

    'cmdb-configurations' => ['name' => 'إدارة التهيئة والبنية التحتية', 'note' => 'تتطلب الصلاحيات مشاهدة التهيئة ونطاق مواقع. تشمل المواقع المحددة فروعها.'],
    'cmdbview' => ['name' => 'مشاهدة التهيئة'],
    'cmdbcreate' => ['name' => 'إنشاء عناصر التهيئة'],
    'cmdbedit' => ['name' => 'تعديل عناصر التهيئة'],
    'cmdbdelete' => ['name' => 'أرشفة العناصر واستعادتها وحذف المرفقات'],
    'cmdbmapview' => ['name' => 'عرض خريطة البنية التحتية'],
    'cmdbracksmanage' => ['name' => 'إدارة غرف السيرفرات والخزائن وتركيب الأجهزة'],
    'cmdbmapmanage' => ['name' => 'ترتيب الخريطة وحفظها'],
    'cmdbrelationships' => ['name' => 'إدارة روابط العناصر والأصول'],
    'cmdbtypes' => ['name' => 'إدارة أنواع عناصر التهيئة'],
    'cmdbservices' => ['name' => 'إدارة عناصر الخدمات'],
    'cmdbincidents' => ['name' => 'إدارة الأعطال وتغيير الحالة تلقائياً عند التوقف'],
    'cmdbversionsrestore' => ['name' => 'استعادة إصدار سابق من إعدادات العنصر'],
    'cmdbstatus' => ['name' => 'تحديث الحالة التشغيلية'],
    'cmdbreports' => ['name' => 'عرض تقارير التهيئة'],
    'cmdbexport' => ['name' => 'تصدير تقارير التهيئة'],
    'cmdblocationsall' => ['name' => 'كل المواقع بما فيها العناصر بلا موقع'],
];
