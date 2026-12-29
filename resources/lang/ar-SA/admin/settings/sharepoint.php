<?php

return [
    'title' => 'الأرشفة في SharePoint',
    'description' => 'يحتفظ النظام بكل نسخة موقّعة في التخزين الداخلي. اختر ما إذا كنت تريد إرسال نسخة إضافية إلى SharePoint.',
    'methods' => [
        'local' => 'التخزين الداخلي فقط',
        'email' => 'الإرسال إلى SharePoint عبر Power Automate (البريد الإلكتروني)',
        'api' => 'الرفع المباشر إلى SharePoint عبر Microsoft Graph',
    ],
    'fields' => [
        'sharepoint_method' => 'طريقة الأرشفة',
        'sharepoint_archive_email' => 'عنوان البريد الإلكتروني للأرشفة',
        'sharepoint_tenant_id' => 'معرّف الدليل (المستأجر)',
        'sharepoint_client_id' => 'معرّف التطبيق (العميل)',
        'sharepoint_site_id' => 'معرّف موقع SharePoint',
        'sharepoint_drive_id' => 'معرّف مكتبة المستندات (محرك الأقراص)',
        'sharepoint_client_secret' => 'قيمة سرّ العميل',
    ],
    'email_help' => 'أدخل عنوان البريد الذي يستقبل النسخ الموقّعة. أعدّ تدفقًا في Power Automate لحفظ المرفقات في SharePoint.',
    'api_help' => 'استخدم تطبيقًا مسجّلًا في Microsoft Entra يملك صلاحية الكتابة في مكتبة المستندات. تُحفظ النسخ الموقّعة في مجلد UNRWA_Signed_Notes داخل المكتبة.',
    'secret_help' => 'اترك الحقل فارغًا للاحتفاظ بالسرّ المحفوظ.',
];
