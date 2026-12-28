<?php

namespace Database\Seeders;

use App\Models\PartnerTerm;
use Illuminate\Database\Seeder;

/**
 * Starter partnership terms v1.0, created as a DRAFT. Review the text (ideally with a lawyer)
 * in /admin/terms and publish it there; publishing makes every owner accept it.
 */
class PartnerTermsSeeder extends Seeder
{
    public function run(): void
    {
        if (PartnerTerm::where('version', '1.0')->exists()) {
            return;
        }

        $term = PartnerTerm::create(['version' => '1.0', 'status' => 'draft', 'changes' => 'Birinchi versiya']);

        foreach ($this->texts() as $lang => [$title, $body]) {
            $term->translations()->create(['lang' => $lang, 'title' => $title, 'body' => $body]);
        }
    }

    private function texts(): array
    {
        return [
            'uz' => ['Hamkorlik shartlari', <<<'HTML'
<p>Ushbu shartlar Xprinter.uz platformasida ro'yxatdan o'tgan barcha kompaniyalarga — dilerlar, hamkorlar va servis markazlariga tegishli. Birinchi 3 oy bepul — birinchi mahsulot assortimentga qo'shilgan kundan boshlab; keyin obuna oyiga 500 000 so'm (bank o'tkazmasi). To'lanmagan davrda kompaniya takliflari saytda ko'rsatilmaydi.</p>
<h2>1. Faqat rasmiy Xprinter mahsulotlari</h2>
<ol>
<li>Platformada faqat rasmiy kanallar orqali olingan original Xprinter qurilmalari sotiladi.</li>
<li>Seriya raqamlari ishlab chiqaruvchi ma'lumotlari bilan solishtirilishi mumkin. Kulrang import yoki qalbaki mahsulot — shartlarning buzilishi.</li>
</ol>
<h2>2. Narxlar</h2>
<ol>
<li>Kompaniya haqiqiy chakana narxlarni ko'rsatadi. Narxlar xaridorlarga ommaviy ko'rinadi va boshqa dilerlar narxlari bilan yonma-yon taqqoslanadi.</li>
<li>Chakana narx model uchun platformada belgilangan minimal narxdan past bo'lmasligi kerak.</li>
<li>QQS holatini faqat platforma administratori belgilaydi.</li>
</ol>
<h2>3. To'g'ri ma'lumotlar</h2>
<ol>
<li>Mavjudlik va qoldiq ma'lumotlari dolzarb saqlanadi. Sotuvda bo'lmagan mahsulot «mavjud emas» deb belgilanadi.</li>
<li>Kompaniya ma'lumotlari (manzil, telefon, faoliyat turi) haqiqatga mos bo'lishi kerak.</li>
</ol>
<h2>4. Xaridor so'rovlari</h2>
<ol>
<li>Qabul qilingan so'rovga 1 ish kuni ichida javob beriladi va uning holati kabinetda yangilanadi.</li>
<li>Xizmat ko'rsata olmaydigan viloyat so'rovini qabul qilmang.</li>
</ol>
<h2>5. Kafolat va servis</h2>
<ol>
<li>Sotilgan qurilmalarga O'zbekiston hududida zavod kafolati beriladi; u ishlab chiqarilgan sanadan hisoblanadi.</li>
<li>Servis markazlari xaridorga ta'mir kafolat bo'yicha yoki pullik ekanini oldindan aytadi.</li>
</ol>
<h2>6. Brend va muloqot</h2>
<ol>
<li>Kompaniya o'zini ishlab chiqaruvchi yoki yagona/eksklyuziv distribyutor deb ko'rsatmaydi.</li>
<li>Xprinter brendi ishlab chiqaruvchiga tegishli; uning statistikasi o'z nomidan ishlatilmaydi.</li>
</ol>
<h2>7. Xaridor ma'lumotlari</h2>
<p>Xaridorning kontaktlari faqat uning so'rovi bo'yicha ishlatiladi: reklama tarqatish va uchinchi shaxslarga berish taqiqlanadi.</p>
<h2>8. Buzilishlar</h2>
<p>Buzilish aniqlansa: ogohlantirish → takliflarni vaqtincha yashirish → kompaniyani to'xtatish. Qarorni platforma administratori qabul qiladi; e'tirozni aloqa sahifasi orqali yuborish mumkin.</p>
<h2>9. O'zgarishlar</h2>
<p>Shartlarning yangi versiyasi e'lon qilinganda kompaniya egasiga xabar yuboriladi. Kabinetdan foydalanishni davom ettirish uchun yangi versiyani qabul qilish kerak.</p>
HTML],
            'ru' => ['Условия партнёрства', <<<'HTML'
<p>Эти условия распространяются на все компании, зарегистрированные на платформе Xprinter.uz: дилеров, партнёров и сервис-центры. Первые 3 месяца бесплатно — с даты добавления первого товара в ассортимент; далее подписка 500 000 сум в месяц (банковский перевод). В неоплаченный период предложения компании не показываются на сайте.</p>
<h2>1. Только официальная продукция Xprinter</h2>
<ol>
<li>На платформе продаются только оригинальные устройства Xprinter, полученные через официальные каналы.</li>
<li>Серийные номера могут сверяться с данными производителя. Серый импорт или подделка — нарушение условий.</li>
</ol>
<h2>2. Цены</h2>
<ol>
<li>Компания указывает реальные розничные цены. Цены видны покупателям публично и сравниваются с ценами других дилеров.</li>
<li>Розничная цена не может быть ниже минимальной цены, установленной на платформе для модели.</li>
<li>Статус плательщика НДС устанавливает только администратор платформы.</li>
</ol>
<h2>3. Достоверные данные</h2>
<ol>
<li>Наличие и остатки поддерживаются в актуальном состоянии. Товар, которого нет в продаже, отмечается «нет в наличии».</li>
<li>Данные компании (адрес, телефон, вид деятельности) должны соответствовать действительности.</li>
</ol>
<h2>4. Заявки покупателей</h2>
<ol>
<li>На принятую заявку компания отвечает в течение 1 рабочего дня и обновляет её статус в кабинете.</li>
<li>Не принимайте заявку из региона, который вы не можете обслужить.</li>
</ol>
<h2>5. Гарантия и сервис</h2>
<ol>
<li>На проданные устройства действует заводская гарантия на территории Республики Узбекистан; она считается с даты производства.</li>
<li>Сервис-центр заранее сообщает покупателю, гарантийный ремонт или платный.</li>
</ol>
<h2>6. Бренд и коммуникация</h2>
<ol>
<li>Компания не представляет себя производителем или единственным/эксклюзивным дистрибьютором.</li>
<li>Бренд Xprinter принадлежит производителю; его статистика не используется от своего имени.</li>
</ol>
<h2>7. Данные покупателей</h2>
<p>Контакты покупателя используются только для обработки его заявки: рассылка рекламы и передача третьим лицам запрещены.</p>
<h2>8. Нарушения</h2>
<p>При нарушении: предупреждение → временное скрытие предложений → приостановка компании. Решение принимает администратор платформы; возражение можно направить через страницу контактов.</p>
<h2>9. Изменения</h2>
<p>При публикации новой версии условий владелец компании получает уведомление. Чтобы продолжить работу в кабинете, новую версию нужно принять.</p>
HTML],
            'en' => ['Partnership terms', <<<'HTML'
<p>These terms apply to every company registered on the Xprinter.uz platform: dealers, partners and service centers. The first 3 months are free, starting on the day the first product is added to the assortment; after that the subscription is 500 000 UZS per month (bank transfer). While unpaid, the company's offers are not shown on the site.</p>
<h2>1. Official Xprinter products only</h2>
<ol>
<li>Only original Xprinter devices obtained through official channels are sold on the platform.</li>
<li>Serial numbers may be checked against manufacturer data. Grey imports or counterfeits are a breach of these terms.</li>
</ol>
<h2>2. Prices</h2>
<ol>
<li>The company shows its real retail prices. Prices are public and are compared side by side with other dealers.</li>
<li>The retail price may not be lower than the minimum price set on the platform for the model.</li>
<li>VAT status is set only by the platform administrator.</li>
</ol>
<h2>3. Accurate data</h2>
<ol>
<li>Availability and stock are kept up to date. A product that is not for sale is marked as unavailable.</li>
<li>Company details (address, phone, type of business) must be accurate.</li>
</ol>
<h2>4. Buyer requests</h2>
<ol>
<li>The company replies to an accepted request within 1 working day and updates its status in the cabinet.</li>
<li>Do not accept a regional request you cannot serve.</li>
</ol>
<h2>5. Warranty and service</h2>
<ol>
<li>Devices sold carry the factory warranty within the Republic of Uzbekistan; it counts from the production date.</li>
<li>Service centers tell the buyer in advance whether a repair is under warranty or paid.</li>
</ol>
<h2>6. Brand and communication</h2>
<ol>
<li>The company does not present itself as the manufacturer or as the only or exclusive distributor.</li>
<li>The Xprinter brand belongs to the manufacturer; its statistics are not used as the company's own.</li>
</ol>
<h2>7. Buyer data</h2>
<p>Buyer contacts are used only to handle their request: advertising and passing them to third parties are prohibited.</p>
<h2>8. Breaches</h2>
<p>On a breach: a warning, then temporary hiding of offers, then suspension of the company. The platform administrator decides; objections can be sent through the contact page.</p>
<h2>9. Changes</h2>
<p>When a new version is published, the company owner is notified. To keep using the cabinet, the new version must be accepted.</p>
HTML],
        ];
    }
}
