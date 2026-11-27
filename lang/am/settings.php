<?php

return [
    'key' => 'ቅንብር',
    'value' => 'እሴት',
    'history' => 'ታሪክ',
    'pending' => 'ለውጥ ማጽደቅ በመጠበቅ ላይ',
    'request_change' => 'ለውጥ ጠይቅ',
    'edit_setting' => 'ቅንብር አርትዕ',
    'saved' => 'ቅንብሩ በተሳካ ሁኔታ ተዘምኗል።',
    'request_sent' => 'ለውጡ ለማጽደቅ ተልኳል። ገና ሥራ ላይ አልዋለም።',
    'approval_note' => 'ሥራ ላይ ከመዋሉ በፊት የፋርማሲ ሥራ አስኪያጅ ወይም ባለቤቱ ማጽደቅ አለባቸው።',
    'read_only' => 'ቅንብሮችን ማየት ይችላሉ። ለውጥ መጠየቅ የሚችለው የሥርዓት አስተዳዳሪ ብቻ ነው፤ እርስዎ ያጸድቃሉ።',
    'list_hint' => 'ለዝርዝሮች እሴቶችን በነጠላ ሰረዝ ይለዩ።',
    'logo' => 'አርማ (PNG፣ JPG ወይም WebP፣ እስከ 1 ሜባ)',
    'summary' => 'ቅንብር :key ቀይር',
    'group' => [
        'profile' => 'የፋርማሲ መገለጫ',
        'security' => 'ደህንነት እና መዳረሻ',
        'approvals' => 'ማጽደቂያዎች',
        'staff' => 'ሠራተኞች እና ፈቃዶች',
        'inventory' => 'የክምችት ቁጥጥር',
        'sales' => 'ሽያጭ እና ፈረቃዎች',
        'prescriptions' => 'ማዘዣዎች እና ቁጥጥር ስር መድሃኒቶች',
        'finance' => 'ፋይናንስ እና ትርፍ',
        'general' => 'ቋንቋ እና ደረሰኞች',
        'backup' => 'የመረጃ ምትኬ እና ማቆያ',
        'pharmacy' => 'ቁጥጥር መድሃኒቶች እና ህግጋት',
        'shifts' => 'ካሳ እና የጥሬ ገንዘብ ፈረቃዎች',
        'reports' => 'ሪፖርቶች እና ትንታኔዎች',
    ],
    'error' => [
        'unknown' => 'ያልታወቀ ቅንብር።',
        'required' => 'እሴት ያስፈልጋል።',
        'pos_int' => 'ከዜሮ የሚበልጥ ሙሉ ቁጥር ያስገቡ።',
        'currency' => 'ባለ 3 ፊደል የገንዘብ ኮድ ያስገቡ፣ ለምሳሌ ETB።',
        'int_list' => 'ከዜሮ የሚበልጡ ሙሉ ቁጥሮችን በነጠላ ሰረዝ ተለይተው ያስገቡ።',
        'descending' => 'ቁጥሮች ከትልቅ ወደ ትንሽ መሄድ አለባቸው፣ ድግግሞሽ የለም፣ ለምሳሌ 90, 60, 30።',
        'money' => 'ዜሮ ወይም ከዚያ በላይ መጠን ያስገቡ።',
        'payment_methods' => 'ከእነዚህ ይምረጡ፦ cash, mobile_money, card, bank_transfer።',
        'locale' => 'የሚደገፍ ቋንቋ ይምረጡ።',
        'pending_exists' => 'ለዚህ ቅንብር ለውጥ አስቀድሞ ማጽደቅ እየጠበቀ ነው።',
    ],

    // Payment methods master (UC-30)
    'payment_method_created' => 'የክፍያ ዘዴ በተሳካ ሁኔታ ተፈጥሯል።',
    'payment_method_updated' => 'የክፍያ ዘዴ በተሳካ ሁኔታ ተዘምኗል።',
    'payment_method_status_updated' => 'የክፍያ ዘዴ ሁኔታ ተዘምኗል።',

    // Expense categories master (UC-28)
    'expense_category_created' => 'የወጪ ምድብ በተሳካ ሁኔታ ተፈጥሯል።',
    'expense_category_updated' => 'የወጪ ምድብ በተሳካ ሁኔታ ተዘምኗል።',
    'expense_category_status_updated' => 'የወጪ ምድብ ሁኔታ ተዘምኗል።',
];
