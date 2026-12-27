<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\Country;
use App\Models\Region;
use Illuminate\Database\Seeder;

class UzbekistanSeeder extends Seeder
{
    public function run(): void
    {
        $country = Country::firstOrCreate(['code' => 'UZ']);

        foreach (['uz', 'ru', 'en'] as $lang) {
            $country->translations()->updateOrCreate(
                ['lang' => $lang],
                ['name' => match($lang) {
                    'uz' => "O'zbekiston",
                    'ru' => 'Узбекистан',
                    'en' => 'Uzbekistan',
                }]
            );
        }

        $data = [
            [
                'uz' => 'Andijon viloyati', 'ru' => 'Андижанская область', 'en' => 'Andijan region',
                'cities' => [
                    ['uz' => 'Andijon', 'ru' => 'Андижан', 'en' => 'Andijan'],
                    ['uz' => 'Asaka', 'ru' => 'Асака', 'en' => 'Asaka'],
                    ['uz' => "Xonobod", 'ru' => 'Ханабад', 'en' => 'Khanabad'],
                    ['uz' => "Shahrixon", 'ru' => 'Шахрихан', 'en' => 'Shahrikhan'],
                    ['uz' => "Jalaquduq", 'ru' => 'Джалакудук', 'en' => 'Jalaquduq'],
                    ['uz' => "Qorasuv", 'ru' => 'Карасу', 'en' => 'Qorasuv'],
                    ['uz' => "Qo'rg'ontepa", 'ru' => 'Кургантепа', 'en' => 'Kurgantepa'],
                    ['uz' => "Marhamat", 'ru' => 'Мархамат', 'en' => 'Marhamat'],
                    ['uz' => "Poytug'", 'ru' => 'Пайтуг', 'en' => 'Poytug'],
                    ['uz' => "Paxtaobod", 'ru' => 'Пахтаабад', 'en' => 'Pakhtaabad'],
                    ['uz' => "Xo'jaobod", 'ru' => 'Ходжаабад', 'en' => 'Khojaabad'],
                ],
            ],
            [
                'uz' => 'Buxoro viloyati', 'ru' => 'Бухарская область', 'en' => 'Bukhara region',
                'cities' => [
                    ['uz' => 'Buxoro', 'ru' => 'Бухара', 'en' => 'Bukhara'],
                    ['uz' => 'Kogon', 'ru' => 'Каган', 'en' => 'Kogon'],
                    ['uz' => "G'ijduvon", 'ru' => 'Гиждуван', 'en' => 'Gijduvan'],
                    ['uz' => "Vobkent", 'ru' => 'Вабкент', 'en' => 'Vobkent'],
                    ['uz' => "Galaosiyo", 'ru' => 'Галаасия', 'en' => 'Galaosiyo'],
                    ['uz' => "Gazli", 'ru' => 'Газли', 'en' => 'Gazli'],
                    ['uz' => "Jondor", 'ru' => 'Джандар', 'en' => 'Jondor'],
                    ['uz' => "Olot", 'ru' => 'Алат', 'en' => 'Olot'],
                    ['uz' => "Qorako'l", 'ru' => 'Каракуль', 'en' => 'Karakul'],
                    ['uz' => "Qorovulbozor", 'ru' => 'Караулбазар', 'en' => 'Karaulbazar'],
                    ['uz' => "Romitan", 'ru' => 'Рометан', 'en' => 'Romitan'],
                    ['uz' => "Shofirkon", 'ru' => 'Шафиркан', 'en' => 'Shofirkon'],
                ],
            ],
            [
                'uz' => 'Jizzax viloyati', 'ru' => 'Джизакская область', 'en' => 'Jizzakh region',
                'cities' => [
                    ['uz' => 'Jizzax', 'ru' => 'Джизак', 'en' => 'Jizzakh'],
                    ['uz' => "Dashtobod", 'ru' => 'Даштабад', 'en' => 'Dashtobod'],
                    ['uz' => "Do'stlik", 'ru' => 'Дустлик', 'en' => 'Dustlik'],
                    ['uz' => "Gagarin", 'ru' => 'Гагарин', 'en' => 'Gagarin'],
                    ['uz' => "G'allaorol", 'ru' => 'Галляарал', 'en' => 'Gallaorol'],
                    ['uz' => "Paxtakor", 'ru' => 'Пахтакор', 'en' => 'Pakhtakor'],
                    ['uz' => "Zomin", 'ru' => 'Зомин', 'en' => 'Zomin'],
                ],
            ],
            [
                'uz' => 'Qashqadaryo viloyati', 'ru' => 'Кашкадарьинская область', 'en' => 'Kashkadarya region',
                'cities' => [
                    ['uz' => 'Qarshi', 'ru' => 'Карши', 'en' => 'Karshi'],
                    ['uz' => 'Shahrisabz', 'ru' => 'Шахрисабз', 'en' => 'Shahrisabz'],
                    ['uz' => "Beshkent", 'ru' => 'Бешкент', 'en' => 'Beshkent'],
                    ['uz' => "Chiroqchi", 'ru' => 'Чиракчи', 'en' => 'Chirakchi'],
                    ['uz' => "G'uzor", 'ru' => 'Гузар', 'en' => 'Guzar'],
                    ['uz' => "Kitob", 'ru' => 'Китаб', 'en' => 'Kitab'],
                    ['uz' => "Koson", 'ru' => 'Касан', 'en' => 'Koson'],
                    ['uz' => "Muborak", 'ru' => 'Мубарек', 'en' => 'Mubarek'],
                    ['uz' => "Qamashi", 'ru' => 'Камаши', 'en' => 'Qamashi'],
                    ['uz' => "Talimarjon", 'ru' => 'Талимарджан', 'en' => 'Talimarjan'],
                    ['uz' => "Yakkabog'", 'ru' => 'Яккабаг', 'en' => 'Yakkabag'],
                    ['uz' => "Yangi Nishon", 'ru' => 'Янги-Нишан', 'en' => 'Yangi Nishon'],
                ],
            ],
            [
                'uz' => 'Navoiy viloyati', 'ru' => 'Навоийская область', 'en' => 'Navoiy region',
                'cities' => [
                    ['uz' => 'Navoiy', 'ru' => 'Навои', 'en' => 'Navoi'],
                    ['uz' => 'Zarafshon', 'ru' => 'Зарафшан', 'en' => 'Zarafshan'],
                    ['uz' => "G'ozg'on", 'ru' => 'Газган', 'en' => 'Gozgon'],
                    ['uz' => "Karmana", 'ru' => 'Кармана', 'en' => 'Karmana'],
                    ['uz' => "Nurota", 'ru' => 'Нурата', 'en' => 'Nurata'],
                    ['uz' => "Qiziltepa", 'ru' => 'Кызылтепа', 'en' => 'Kyzyltepa'],
                    ['uz' => "Uchquduq", 'ru' => 'Учкудук', 'en' => 'Uchkuduk'],
                    ['uz' => "Yangirabot", 'ru' => 'Янгирабат', 'en' => 'Yangirabot'],
                ],
            ],
            [
                'uz' => 'Namangan viloyati', 'ru' => 'Наманганская область', 'en' => 'Namangan region',
                'cities' => [
                    ['uz' => 'Namangan', 'ru' => 'Наманган', 'en' => 'Namangan'],
                    ['uz' => 'Chortoq', 'ru' => 'Чартак', 'en' => 'Chortoq'],
                    ['uz' => "Chust", 'ru' => 'Чуст', 'en' => 'Chust'],
                    ['uz' => "Haqqulobod", 'ru' => 'Хаккулабад', 'en' => 'Haqqulobod'],
                    ['uz' => "Kosonsoy", 'ru' => 'Касансай', 'en' => 'Kosonsoy'],
                    ['uz' => "Pop", 'ru' => 'Пап', 'en' => 'Pop'],
                    ['uz' => "To'raqo'rg'on", 'ru' => 'Туракурган', 'en' => 'Turakurgan'],
                    ['uz' => "Uchqo'rg'on", 'ru' => 'Учкурган', 'en' => 'Uchkurgan'],
                ],
            ],
            [
                'uz' => 'Samarqand viloyati', 'ru' => 'Самаркандская область', 'en' => 'Samarkand region',
                'cities' => [
                    ['uz' => 'Samarqand', 'ru' => 'Самарканд', 'en' => 'Samarkand'],
                    ['uz' => 'Kattaqo\'rg\'on', 'ru' => 'Каттакурган', 'en' => 'Kattakurgan'],
                    ['uz' => "Bulung'ur", 'ru' => 'Булунгур', 'en' => 'Bulungur'],
                    ['uz' => "Chelak", 'ru' => 'Челек', 'en' => 'Chelak'],
                    ['uz' => "Ishtixon", 'ru' => 'Иштыхан', 'en' => 'Ishtikhan'],
                    ['uz' => "Jomboy", 'ru' => 'Джамбай', 'en' => 'Jomboy'],
                    ['uz' => "Juma", 'ru' => 'Джума', 'en' => 'Juma'],
                    ['uz' => "Nurobod", 'ru' => 'Нурабад', 'en' => 'Nurabad'],
                    ['uz' => "Oqtosh", 'ru' => 'Акташ', 'en' => 'Aktash'],
                    ['uz' => "Payariq", 'ru' => 'Пайарык', 'en' => 'Payariq'],
                    ['uz' => "Urgut", 'ru' => 'Ургут', 'en' => 'Urgut'],
                ],
            ],
            [
                'uz' => 'Sirdaryo viloyati', 'ru' => 'Сырдарьинская область', 'en' => 'Sirdarya region',
                'cities' => [
                    ['uz' => 'Guliston', 'ru' => 'Гулистан', 'en' => 'Gulistan'],
                    ['uz' => 'Yangiyer', 'ru' => 'Янгиер', 'en' => 'Yangiyer'],
                    ['uz' => "Baxt", 'ru' => 'Бахт', 'en' => 'Bakht'],
                    ['uz' => "Shirin", 'ru' => 'Ширин', 'en' => 'Shirin'],
                    ['uz' => "Sirdaryo", 'ru' => 'Сырдарья', 'en' => 'Sirdarya'],
                ],
            ],
            [
                'uz' => 'Surxondaryo viloyati', 'ru' => 'Сурхандарьинская область', 'en' => 'Surkhandarya region',
                'cities' => [
                    ['uz' => 'Termiz', 'ru' => 'Термез', 'en' => 'Termez'],
                    ['uz' => 'Denov', 'ru' => 'Денау', 'en' => 'Denau'],
                    ['uz' => "Boysun", 'ru' => 'Байсун', 'en' => 'Baysun'],
                    ['uz' => "Jarqo'rg'on", 'ru' => 'Джаркурган', 'en' => 'Jarkurgan'],
                    ['uz' => "Qumqo'rg'on", 'ru' => 'Кумкурган', 'en' => 'Kumkurgan'],
                    ['uz' => "Sharg'un", 'ru' => 'Шаргунь', 'en' => 'Sharghun'],
                    ['uz' => "Sherobod", 'ru' => 'Шерабад', 'en' => 'Sherabad'],
                    ['uz' => "Sho'rchi", 'ru' => 'Шурчи', 'en' => 'Shurchi'],
                ],
            ],
            [
                'uz' => 'Toshkent viloyati', 'ru' => 'Ташкентская область', 'en' => 'Tashkent region',
                'cities' => [
                    ['uz' => 'Nurafshon', 'ru' => 'Нурафшон', 'en' => 'Nurafshon'],
                    ['uz' => 'Chirchiq', 'ru' => 'Чирчик', 'en' => 'Chirchiq'],
                    ['uz' => 'Olmaliq', 'ru' => 'Алмалык', 'en' => 'Olmaliq'],
                    ['uz' => 'Angren', 'ru' => 'Ангрен', 'en' => 'Angren'],
                    ['uz' => "Bekobod", 'ru' => 'Бекабад', 'en' => 'Bekabad'],
                    ['uz' => "Bo'ka", 'ru' => 'Бука', 'en' => 'Buka'],
                    ['uz' => "Chinoz", 'ru' => 'Чиназ', 'en' => 'Chinaz'],
                    ['uz' => "Do'stobod", 'ru' => 'Дустабад', 'en' => 'Dustabad'],
                    ['uz' => "G'azalkent", 'ru' => 'Газалкент', 'en' => 'Gazalkent'],
                    ['uz' => "Keles", 'ru' => 'Келес', 'en' => 'Keles'],
                    ['uz' => "Ohangaron", 'ru' => 'Ахангаран', 'en' => 'Ohangaron'],
                    ['uz' => "Oqqo'rg'on", 'ru' => 'Аккурган', 'en' => 'Akkurgan'],
                    ['uz' => "Parkent", 'ru' => 'Паркент', 'en' => 'Parkent'],
                    ['uz' => "Piskent", 'ru' => 'Пскент', 'en' => 'Piskent'],
                    ['uz' => "Qibray", 'ru' => 'Кибрай', 'en' => 'Kibray'],
                    ['uz' => "Yangiobod", 'ru' => 'Янгиабад', 'en' => 'Yangiabad'],
                    ['uz' => "Yangiyo'l", 'ru' => 'Янгиюль', 'en' => 'Yangiyul'],
                ],
            ],
            [
                'uz' => "Farg'ona viloyati", 'ru' => 'Ферганская область', 'en' => 'Fergana region',
                'cities' => [
                    ['uz' => "Farg'ona", 'ru' => 'Фергана', 'en' => 'Fergana'],
                    ['uz' => 'Marg\'ilon', 'ru' => 'Маргилан', 'en' => 'Margilan'],
                    ['uz' => 'Qo\'qon', 'ru' => 'Коканд', 'en' => 'Kokand'],
                    ['uz' => "Beshariq", 'ru' => 'Бешарык', 'en' => 'Beshariq'],
                    ['uz' => "Oltiariq", 'ru' => 'Алтыарык', 'en' => 'Oltiariq'],
                    ['uz' => "Quva", 'ru' => 'Кува', 'en' => 'Quva'],
                    ['uz' => "Quvasoy", 'ru' => 'Кувасай', 'en' => 'Kuvasay'],
                    ['uz' => "Rishton", 'ru' => 'Риштан', 'en' => 'Rishtan'],
                    ['uz' => "Tinchlik", 'ru' => 'Тинчлик', 'en' => 'Tinchlik'],
                    ['uz' => "Yaypan", 'ru' => 'Яйпан', 'en' => 'Yaypan'],
                ],
            ],
            [
                'uz' => 'Xorazm viloyati', 'ru' => 'Хорезмская область', 'en' => 'Khorezm region',
                'cities' => [
                    ['uz' => 'Urganch', 'ru' => 'Ургенч', 'en' => 'Urgench'],
                    ['uz' => 'Xiva', 'ru' => 'Хива', 'en' => 'Khiva'],
                    ['uz' => "Bog'ot", 'ru' => 'Багат', 'en' => 'Bagat'],
                    ['uz' => "Gurlan", 'ru' => 'Гурлен', 'en' => 'Gurlan'],
                    ['uz' => "Hazorasp", 'ru' => 'Хазарасп', 'en' => 'Khazarasp'],
                    ['uz' => "Pitnak", 'ru' => 'Питнак', 'en' => 'Pitnak'],
                    ['uz' => "Qo'shko'pir", 'ru' => 'Кошкупыр', 'en' => 'Koshkupir'],
                    ['uz' => "Shovot", 'ru' => 'Шават', 'en' => 'Shovot'],
                    ['uz' => "Xonqa", 'ru' => 'Ханка', 'en' => 'Khanka'],
                    ['uz' => "Yangiariq", 'ru' => 'Янгиарык', 'en' => 'Yangiariq'],
                ],
            ],
            [
                'uz' => "Qoraqalpog'iston Respublikasi", 'ru' => 'Республика Каракалпакстан', 'en' => 'Republic of Karakalpakstan',
                'cities' => [
                    ['uz' => 'Nukus', 'ru' => 'Нукус', 'en' => 'Nukus'],
                    ['uz' => 'Xo\'jayli', 'ru' => 'Ходжейли', 'en' => 'Xojayli'],
                    ['uz' => "Beruniy", 'ru' => 'Беруни', 'en' => 'Beruniy'],
                    ['uz' => "Bo'ston", 'ru' => 'Бустан', 'en' => 'Buston'],
                    ['uz' => "Chimboy", 'ru' => 'Чимбай', 'en' => 'Chimbay'],
                    ['uz' => "Mang'it", 'ru' => 'Мангит', 'en' => 'Mangit'],
                    ['uz' => "Mo'ynoq", 'ru' => 'Муйнак', 'en' => 'Muynak'],
                    ['uz' => "Qo'ng'irot", 'ru' => 'Кунград', 'en' => 'Kungrad'],
                    ['uz' => "Shumanay", 'ru' => 'Шуманай', 'en' => 'Shumanay'],
                    ['uz' => "Taxiatosh", 'ru' => 'Тахиаташ', 'en' => 'Takhiatash'],
                    ['uz' => "To'rtko'l", 'ru' => 'Турткуль', 'en' => 'Turtkul'],
                    ['uz' => "Xalqobod", 'ru' => 'Халкабад', 'en' => 'Khalkabad'],
                ],
            ],
            [
                'uz' => 'Toshkent shahri', 'ru' => 'город Ташкент', 'en' => 'Tashkent city',
                'cities' => [
                    ['uz' => 'Yunusobod tumani', 'ru' => 'Юнусабадский район', 'en' => 'Yunusabad district'],
                    ['uz' => 'Chilonzor tumani', 'ru' => 'Чиланзарский район', 'en' => 'Chilanzar district'],
                    ['uz' => 'Mirzo Ulug\'bek tumani', 'ru' => 'район Мирзо-Улугбека', 'en' => 'Mirzo Ulugbek district'],
                    ['uz' => 'Shayxontohur tumani', 'ru' => 'Шайхантахурский район', 'en' => 'Shaykhantakhur district'],
                    ['uz' => 'Yakkasaroy tumani', 'ru' => 'Яккасарайский район', 'en' => 'Yakkasaray district'],
                    ['uz' => 'Bektemir tumani', 'ru' => 'Бектемирский район', 'en' => 'Bektemir district'],
                    ['uz' => 'Sergeli tumani', 'ru' => 'Сергелийский район', 'en' => 'Sergeli district'],
                    ['uz' => 'Olmazor tumani', 'ru' => 'Алмазарский район', 'en' => 'Almazar district'],
                    ['uz' => 'Mirobod tumani', 'ru' => 'Мирабадский район', 'en' => 'Mirobod district'],
                    ['uz' => 'Uchtepa tumani', 'ru' => 'Учтепинский район', 'en' => 'Uchtepa district'],
                    ['uz' => 'Yashnobod tumani', 'ru' => 'Яшнободский район', 'en' => 'Yashnobod district'],
                    ['uz' => "Yangihayot tumani", 'ru' => 'Янгихаётский район', 'en' => 'Yangihayot district'],
                ],
            ],
        ];

        foreach ($data as $item) {
            $region = Region::where('country_id', $country->id)
                ->whereHas('translations', fn($q) =>
                    $q->where('lang', 'uz')->where('name', $item['uz'])
                )->first();

            if (!$region) {
                $region = Region::create(['country_id' => $country->id]);
            }

            foreach (['uz', 'ru', 'en'] as $lang) {
                $region->translations()->updateOrCreate(
                    ['lang' => $lang],
                    ['name' => $item[$lang]]
                );
            }

            foreach ($item['cities'] as $cityNames) {
                $city = City::where('region_id', $region->id)
                    ->whereHas('translations', fn($q) =>
                        $q->where('lang', 'uz')->where('name', $cityNames['uz'])
                    )->first();

                if (!$city) {
                    $city = City::create(['region_id' => $region->id]);
                }

                foreach (['uz', 'ru', 'en'] as $lang) {
                    $city->translations()->updateOrCreate(
                        ['lang' => $lang],
                        ['name' => $cityNames[$lang]]
                    );
                }
            }
        }
    }
}
