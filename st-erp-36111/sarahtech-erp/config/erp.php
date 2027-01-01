<?php
return [
    'root'=>base_path('storage/erp-live'),
    'branches'=>[
        'zambia'=>['زامبيا','ZMW'], 'abidjan'=>['أبيدجان','XOF'], 'benin'=>['بنين','XOF'],
        'brazzaville'=>['برازافيل','XAF'], 'burundi'=>['بوروندي','BIF'], 'cameroon'=>['الكاميرون','XAF'],
        'equatorial_guinea'=>['غينيا الاستوائية','XAF'], 'ghana'=>['غانا','GHS'],
        'guyana'=>['غيانا','GYD'], 'guyana_representatives'=>['مناديب غيانا','GYD'],
        'kenya_1'=>['كينيا','KES'], 'liberia'=>['ليبيريا','LRD'], 'mali'=>['مالي','XOF'],
        'matadi'=>['ماتادي','CDF'], 'new_rwanda'=>['رواندا الجديدة','RWF'], 'rwanda'=>['رواندا','RWF'],
        'senegal'=>['السنغال','XOF'], 'new_senegal'=>['السنغال الجديدة','XOF'], 'sierra_leone'=>['سيراليون','SLE']
    ],
    'kinds'=>['customer'=>'العملاء','supplier'=>'الموردون','rep'=>'المندوبون','item'=>'الأصناف','store'=>'المخازن','cash'=>'الخزائن'],
    'types'=>['sale'=>'فاتورة مبيعات','purchase'=>'فاتورة مشتريات','rep'=>'فاتورة مندوب','receipt'=>'سند قبض','payment'=>'سند صرف','discount'=>'خصم لعميل أو مندوب','income'=>'إيراد','expense'=>'مصروف','deposit'=>'رصيد خزنة افتتاحي','cash_transfer'=>'تحويل خزنة','stock'=>'إدخال مخزني','transfer'=>'تحويل مخزني','opening'=>'رصيد طرف افتتاحي','return'=>'مرتجع','void'=>'إلغاء'],
    'roles'=>['viewer'=>'مشاهدة','operator'=>'إدخال وتشغيل دون القوائم المالية','accountant'=>'محاسب · إدخال وقوائم وتخصيص','manager'=>'مدير الفرع'],
];