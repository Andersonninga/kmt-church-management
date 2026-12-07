<?php

/*
|--------------------------------------------------------------------------
| KMT organizational module configuration
|--------------------------------------------------------------------------
| NOTE: No Dioceses, Majimbo or Matawi are defined here. All organizational
| units are registered dynamically through the application and stored in the
| database. Only formats and reference lists (geography, document types)
| live in configuration.
*/

return [

    // Registration code formats: prefix + zero-padded sequence number.
    'codes' => [
        'diocese' => ['prefix' => env('KMT_DIOCESE_CODE_PREFIX', 'KMT-DAY-'), 'pad' => 3],
        'jimbo' => ['prefix' => env('KMT_JIMBO_CODE_PREFIX', 'KMT-JMB-'), 'pad' => 4],
        'tawi' => ['prefix' => env('KMT_TAWI_CODE_PREFIX', 'KMT-TAW-'), 'pad' => 5],
        'member' => ['prefix' => env('KMT_MEMBER_CODE_PREFIX', 'KMT-MSH-'), 'pad' => 6],
    ],

    'document_types' => [
        'registration_certificate' => 'Cheti cha Usajili / Registration Certificate',
        'constitution' => 'Katiba / Constitution',
        'approval_letter' => 'Barua ya Idhini / Approval Letter',
        'title_deed' => 'Hati ya Kiwanja / Title Deed',
        'minutes' => 'Muhtasari wa Kikao / Meeting Minutes',
        'other' => 'Nyingine / Other',
    ],

    'document_mimes' => 'pdf,jpg,jpeg,png,doc,docx',
    'document_max_kb' => 10240,

    // Suggestions only (datalist) - users may type any region.
    'regions' => [
        'Arusha', 'Dar es Salaam', 'Dodoma', 'Geita', 'Iringa', 'Kagera', 'Katavi', 'Kigoma',
        'Kilimanjaro', 'Lindi', 'Manyara', 'Mara', 'Mbeya', 'Morogoro', 'Mtwara', 'Mwanza',
        'Njombe', 'Pemba Kaskazini', 'Pemba Kusini', 'Pwani', 'Rukwa', 'Ruvuma', 'Shinyanga',
        'Simiyu', 'Singida', 'Songwe', 'Tabora', 'Tanga', 'Unguja Kaskazini', 'Unguja Kusini',
        'Unguja Mjini Magharibi',
    ],

    'finance_categories' => [
        'income' => ['Sadaka', 'Zaka', 'Shukrani', 'Michango ya Ujenzi', 'Harambee', 'Nyingine'],
        'expense' => ['Mishahara', 'Huduma', 'Ujenzi', 'Uendeshaji', 'Misaada', 'Nyingine'],
    ],

    // Meta WhatsApp Cloud API settings (set in .env / Railway Variables)
    'whatsapp' => [
        'token' => env('WHATSAPP_TOKEN'),
        'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
        'api_version' => env('WHATSAPP_API_VERSION', 'v21.0'),
        'template_name' => env('WHATSAPP_TEMPLATE_NAME'), // optional authentication template name
        'template_lang' => env('WHATSAPP_TEMPLATE_LANG', 'en_US'),
    ],
];
