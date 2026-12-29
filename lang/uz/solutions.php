<?php

// Solution pages: printers by kind of business. Tasks go in the order of App\Support\Solutions 'sections'.
return [
    'nav' => 'Yechimlar',
    'tag' => '// Yechimlar',
    'title' => 'Biznesingiz uchun printer',
    'sub' => 'Sohangizni tanlang: qaysi printer qaysi ish uchun kerakligini va mos modellarni ko\'rsatamiz.',
    'meta' => 'Do\'kon, kafe, dorixona, klinika, ombor, yetkazib berish va ishlab chiqarish uchun Xprinter printerlari: vazifalar, maslahatlar va modellar.',
    'count' => 'Modellar: :count',
    'tasks' => 'Nima chop etasiz',
    'models' => 'Mos modellar',
    'models_sub' => 'Narxlarni dilerlar belgilaydi. Kartochkada eng past narx ko\'rsatilgan.',
    'all' => 'Barchasi: :count',
    'tips' => 'Tanlashda nimaga qarash kerak',
    'articles' => 'Sozlash bo\'yicha qo\'llanmalar',
    'empty' => 'Bu soha uchun modellar hozircha tanlanmagan. Vazifangizni yozing: so\'rovni hududingiz dilerlari oladi.',
    'ask_title' => 'Qaysi model mosligini bilmayapsizmi?',
    'ask_text' => 'Vazifangizni yozing: hududingiz dilerlari model va narx taklif qiladi.',
    'ask' => 'Dilerlarga so\'rov yuborish',
    'others' => 'Boshqa sohalar',
    'more' => 'Batafsil',
    'all_link' => 'Barcha yechimlar',
    'items' => [
        'shop' => [
            'name' => 'Do\'kon va supermarket',
            'title' => 'Do\'kon va supermarket uchun printerlar',
            'sub' => 'Kassada chek, tokchada narx yorlig\'i, omborda shtrix-kod: har bir ish uchun mos Xprinter modeli.',
            'tasks' => [
                ['title' => 'Kassa cheklari', 'text' => 'Navbat to\'xtab qolmasligi uchun 80 mm qog\'ozli va avtokesuvchili tez printer.'],
                ['title' => 'Narx yorliqlari va shtrix-kodlar', 'text' => 'Mahsulot nomi, narxi va shtrix-kodini etiketkaga chop etadi.'],
                ['title' => 'Tokcha oldida chop etish', 'text' => 'Mobil printer bilan narxni zalning o\'zida almashtirasiz.'],
            ],
            'tips' => [
                'Navbat ko\'p bo\'lsa, tezligi 200 mm/s dan yuqori va avtokesuvchili modelni tanlang.',
                'Kassa dasturingiz qaysi ulanishni qo\'llashini aniqlang: USB, LAN yoki Bluetooth.',
                'Etiketkangiz kengligini o\'lchang: 2, 3 va 4 dyuymli printerlar turli kenglik uchun.',
            ],
        ],
        'cafe' => [
            'name' => 'Kafe va restoran',
            'title' => 'Kafe va restoran uchun printerlar',
            'sub' => 'Buyurtma oshxonaga darhol yetib boradi, mehmon chekini kutib qolmaydi.',
            'tasks' => [
                ['title' => 'Oshxonaga buyurtma', 'text' => 'Oshxona uchun chiqarilgan 80 mm printer buyurtmani oshpaz oldida chop etadi.'],
                ['title' => 'Mehmon cheki', 'text' => 'Kassadagi 58 yoki 80 mm chek printeri.'],
                ['title' => 'Olib ketish uchun yorliq', 'text' => 'Taom nomi va buyurtma raqami yozilgan etiketka qadoqqa yopishtiriladi.'],
            ],
            'tips' => [
                'Bir nechta kassa bitta oshxona printeriga yuborsa, LAN yoki Wi-Fi ulanishli modelni oling.',
                'Oshxona uchun katalogdagi «Oshxona uchun» belgisiga qarang.',
                'Kassada joy kam bo\'lsa, 58 mm printer ixchamroq.',
            ],
        ],
        'pharmacy' => [
            'name' => 'Dorixona',
            'title' => 'Dorixona uchun printerlar',
            'sub' => 'Kassa cheki va dori qutisiga sig\'adigan kichik, aniq yorliq.',
            'tasks' => [
                ['title' => 'Kassa cheklari', 'text' => 'Avtokesuvchili chek printeri navbatni tezlashtiradi.'],
                ['title' => 'Narx va shtrix-kod', 'text' => 'Etiketkada dori nomi, narxi, seriyasi va yaroqlilik muddati.'],
                ['title' => 'Kichik qutilar uchun yorliq', 'text' => '2 dyuymli printer tor etiketkaga chop etadi.'],
            ],
            'tips' => [
                'Kichik etiketkadagi mayda kod 300 DPI da aniqroq chiqadi.',
                'DataMatrix yoki QR kerak bo\'lsa, katalogda «2D kodlar» filtridan foydalaning.',
                'Chek va etiketka uchun odatda ikkita alohida printer qo\'yiladi.',
            ],
        ],
        'marketplace' => [
            'name' => 'Marketpleys sotuvchilari',
            'title' => 'Marketpleys sotuvchilari uchun printerlar',
            'sub' => 'Uzum, Yandex Market va boshqa maydonchalar uchun jo\'natma va mahsulot yorliqlari.',
            'tasks' => [
                ['title' => 'Jo\'natma yorliqlari', 'text' => 'Pochta va jo\'natma yorliqlari uchun chiqarilgan printerlar.'],
                ['title' => 'Katta etiketka, 100 mm', 'text' => '4 dyuymli printer yorliqni kichraytirmasdan chop etadi.'],
                ['title' => 'Mahsulot shtrix-kodi', 'text' => 'Kichikroq etiketkalar uchun 3 dyuymli printer.'],
            ],
            'tips' => [
                'Maydoncha talab qiladigan etiketka o\'lchamini oldindan aniqlang: printer kengligi shunga bog\'liq.',
                'To\'g\'ridan-to\'g\'ri termo printerga ribbon kerak emas, qisqa muddatli jo\'natma yorlig\'i uchun shu yetarli.',
                'Yorliqni telefondan chop etsangiz, Bluetooth yoki Wi-Fi ulanishli modelni tanlang.',
            ],
        ],
        'medical' => [
            'name' => 'Klinika',
            'title' => 'Klinika va shifoxona uchun printerlar',
            'sub' => 'Bemor bilakuzugi, probirka yorlig\'i va ro\'yxatxona cheki.',
            'tasks' => [
                ['title' => 'Bemor bilakuzuklari', 'text' => 'Bilakuzukka ism, sana va shtrix-kodni chop etadigan maxsus printerlar.'],
                ['title' => 'Tahlil va hujjat yorliqlari', 'text' => 'Probirka, namuna va kartotekaga yopishtiriladigan etiketkalar.'],
                ['title' => 'Kassa va ro\'yxatxona', 'text' => 'To\'lov cheki uchun printer.'],
            ],
            'tips' => [
                'Bilakuzuk uchun oddiy etiketka printeri emas, bilakuzuk printeri kerak.',
                'Probirkadagi mayda kod uchun 300 DPI modelni ko\'ring.',
                'Uzoq saqlanadigan yorliq uchun termotransfer printer va ribbon tanlang.',
            ],
        ],
        'courier' => [
            'name' => 'Yetkazib berish',
            'title' => 'Yetkazib berish xizmati uchun printerlar',
            'sub' => 'Omborda jo\'natma yorlig\'i, yo\'lda chek va etiketka.',
            'tasks' => [
                ['title' => 'Yuk xati va jo\'natma yorlig\'i', 'text' => '4 dyuymli jo\'natma printerlari.'],
                ['title' => 'Mijoz oldida chek', 'text' => 'Kuryer mobil printerda chekni joyida chop etadi.'],
                ['title' => 'Yo\'lda etiketka', 'text' => 'Batareyali mobil etiketka printeri.'],
            ],
            'tips' => [
                'Kuryer uchun batareya sig\'imi va printer og\'irligini solishtiring.',
                'Kuryer telefoni Android yoki iOS ekanini tekshiring va «Operatsion tizim» filtridan foydalaning.',
                'Saralash markazida Wi-Fi yoki LAN ulanishli printer qulay.',
            ],
        ],
        'warehouse' => [
            'name' => 'Ombor va logistika',
            'title' => 'Ombor va logistika uchun printerlar',
            'sub' => 'Tokcha, quti va jo\'natmada aniq shtrix-kod: tovarni topish va hisoblash oson.',
            'tasks' => [
                ['title' => 'Quti va palet yorliqlari', 'text' => '4 dyuymli etiketka printerlari.'],
                ['title' => 'Katta hajmda chop etish', 'text' => 'Kun bo\'yi ishlaydigan sanoat printerlari.'],
                ['title' => 'Tokcha oldida yorliq', 'text' => 'Mobil printer tokcha va tovarni joyida belgilaydi.'],
            ],
            'tips' => [
                'Uzoq turadigan tokcha yorlig\'i uchun termotransfer printer va ribbon oling.',
                'Bitta printerni bir necha kompyuter ishlatsa, LAN yoki Wi-Fi ulanish kerak.',
                'Ombor dasturingiz qaysi buyruqlar tilida ishlashini tekshiring: TSPL, ZPL yoki EPL.',
            ],
        ],
        'factory' => [
            'name' => 'Ishlab chiqarish',
            'title' => 'Ishlab chiqarish uchun printerlar',
            'sub' => 'Mahsulot, qadoq va partiyani belgilash uchun sanoat va termotransfer printerlar.',
            'tasks' => [
                ['title' => 'Uzluksiz chop etish', 'text' => 'Katta hajm uchun sanoat printerlari.'],
                ['title' => 'Chidamli yorliq', 'text' => 'Termotransfer bosma ribbon bilan ishlaydi va issiqdan qoraymaydi.'],
                ['title' => 'RFID belgilar', 'text' => 'Etiketkani chop etadi va RFID chipini yozadi.'],
            ],
            'tips' => [
                'Kuniga necha etiketka kerakligini hisoblang: sanoat modeli katta hajmga mo\'ljallangan.',
                'Ribbon turini etiketka materialiga moslang: qog\'oz yoki plyonka.',
                'Kichik detaldagi kod uchun 300 DPI modelni tanlang.',
            ],
        ],
    ],
];
