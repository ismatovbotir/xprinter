<?php

namespace Database\Seeders;

use App\Models\PartnerTerm;
use Illuminate\Database\Seeder;

/**
 * Sample partnership terms that follow the platform's current rules, created as a DRAFT. Review the text
 * (ideally with a lawyer) in /admin/terms and publish it there; publishing makes every owner accept it.
 * On a developer's machine it is published at once so /marketplace/terms has something to show.
 */
class PartnerTermsSeeder extends Seeder
{
    private const VERSION = '1.1';

    public function run(): void
    {
        if (PartnerTerm::where('version', self::VERSION)->exists()) {
            return;
        }

        $term = PartnerTerm::create(['version' => self::VERSION, 'status' => 'draft',
            'changes' => "Telegram, tasdiqlash, obuna, ehtiyot qismlar, dollar kursi va so'rovlarga javob muddati qo'shildi"]);

        foreach ($this->texts() as $lang => [$title, $body]) {
            $term->translations()->create(['lang' => $lang, 'title' => $title, 'body' => $body]);
        }

        if (app()->environment('local') && ! PartnerTerm::current()) {
            $term->publish();
        }
    }

    private function texts(): array
    {
        return [
            'uz' => ['Hamkorlik shartlari', <<<'HTML'
<p>Ushbu shartlar Xprinter.uz platformasidagi barcha kompaniyalarga tegishli: dilerlar, hamkorlar va servis markazlari. Platforma — xaridorlar va mustaqil sotuvchilar uchrashadigan katalog; u ishlab chiqaruvchi emas va savdoda tomon bo'lib qatnashmaydi.</p>
<h2>1. Ro'yxatdan o'tish va tasdiqlash</h2>
<ol>
<li>Kompaniya egasi ism, familiya va mobil raqamini ko'rsatadi, so'ng platformaning Telegram botini ulaydi. Botda ulashilgan raqam kabinetdagi raqamga mos kelishi kerak; bot ulanmaguncha kabinet yopiq.</li>
<li>Kompaniya INN bo'yicha ro'yxatdan o'tadi. Kompaniyani, QQS holatini va servis markazi maqomini faqat platforma administratori tasdiqlaydi.</li>
<li>Mahsulotlarni faqat tasdiqlangan kompaniya qo'sha oladi. Bitta ega — bitta kompaniya, manzillar esa bir nechta bo'lishi mumkin.</li>
<li>Ega xodimlarini o'zi qo'shadi, ularga ruxsat beradi va ularning kabinetdagi harakatlari uchun javob beradi.</li>
</ol>
<h2>2. Obuna va to'lov</h2>
<ol>
<li>Birinchi 3 oy bepul: muddat tasdiqlangan kompaniya birinchi mahsulotini qo'shgan kundan boshlanadi.</li>
<li>Keyin obuna oyiga 500 000 so'm. Amaldagi narx va hisoblar kabinetning «Obuna» bo'limida ko'rsatiladi; to'lov bank o'tkazmasi orqali amalga oshiriladi.</li>
<li>To'lanmagan davrda kompaniya sahifasi, takliflari va narxlari saytda ko'rsatilmaydi. Ma'lumotlar saqlanadi va to'lovdan keyin yana ochiladi.</li>
<li>Servis markazlariga ta'mir so'rovlari obuna tugaganda ham kelishi mumkin.</li>
</ol>
<h2>3. Faqat rasmiy mahsulotlar</h2>
<ol>
<li>Platformada faqat rasmiy kanallar orqali olingan original Xprinter mahsulotlari sotiladi. Seriya raqamlari ishlab chiqaruvchi ma'lumotlari bilan solishtirilishi mumkin.</li>
<li>Modellar katalogini administrator yuritadi. Kompaniya modelni tanlab, narx va qoldiqni kiritadi.</li>
<li>Ehtiyot qism va qo'shimcha jihozlar mos printerlarga bog'lanadi. Yangi taklif qilingan qism administrator tekshiruvidan keyin saytda chiqadi.</li>
</ol>
<h2>4. Narxlar</h2>
<ol>
<li>Kompaniya haqiqiy chakana narxni ko'rsatadi. U xaridorlarga ochiq va boshqa dilerlar narxlari bilan yonma-yon ko'rinadi.</li>
<li>Chakana narx model uchun belgilangan minimal narxdan past bo'lmaydi.</li>
<li>Saytdagi narx so'mda ko'rsatiladi. Dollarda kiritilgan narx platforma kursi yoki kompaniyaning o'z kursi bo'yicha hisoblanadi; o'z kursi har 3 kunda yangilanadi.</li>
<li>QQS holati tasdiqlangan kompaniya narxlari «QQS bilan» belgisi bilan ko'rsatiladi.</li>
</ol>
<h2>5. To'g'ri ma'lumotlar</h2>
<ol>
<li>Mavjudlik, qoldiq va narxlar dolzarb saqlanadi. Sotuvda yo'q mahsulot «mavjud emas» deb belgilanadi.</li>
<li>Manzil, xaritadagi nuqta, telefon va faoliyat turi haqiqatga mos bo'lishi kerak.</li>
</ol>
<h2>6. Xaridor so'rovlari</h2>
<ol>
<li>So'rovga imkon qadar tez, ko'pi bilan 24 soat ichida javob beriladi va uning holati kabinetda yangilanadi.</li>
<li>3 soat javob bo'lmasa, eslatma yuboriladi. 24 soat javob bo'lmasa yoki so'rov rad etilsa, xaridor uni viloyatdagi boshqa dilerlarga yuborishi mumkin.</li>
<li>Viloyat so'rovini birinchi qabul qilgan kompaniya oladi. Xizmat ko'rsata olmaydigan so'rovni qabul qilmang.</li>
</ol>
<h2>7. Savdo, yetkazib berish va hisob-kitob</h2>
<ol>
<li>Shartnoma, to'lov, yetkazib berish va qaytarish to'g'ridan-to'g'ri xaridor va kompaniya o'rtasida hal qilinadi. Platforma onlayn to'lov qabul qilmaydi.</li>
<li>Kompaniya xaridorga qonunda belgilangan savdo hujjatlarini beradi.</li>
</ol>
<h2>8. Kafolat va servis</h2>
<ol>
<li>Printerlarga O'zbekiston hududida zavod kafolati amal qiladi; u ishlab chiqarilgan sanadan hisoblanadi. Sotuvchi buni xaridorga oldindan aytadi.</li>
<li>Servis markazi ta'mirdan oldin uning kafolat bo'yicha yoki pullik ekanini va narxini aytadi, holatini kabinetda yangilaydi.</li>
</ol>
<h2>9. Brend</h2>
<ol>
<li>Kompaniya o'zini ishlab chiqaruvchi yoki yagona/eksklyuziv distribyutor deb ko'rsatmaydi.</li>
<li>Xprinter brendi ishlab chiqaruvchiga tegishli; uning ko'rsatkichlari kompaniya nomidan ishlatilmaydi.</li>
</ol>
<h2>10. Xaridor ma'lumotlari</h2>
<ol>
<li>Xaridor kontaktlari faqat uning so'rovi bo'yicha ishlatiladi. Reklama tarqatish va uchinchi shaxslarga berish taqiqlanadi.</li>
<li>Shaxsiy ma'lumotlar O'zbekiston Respublikasi qonunchiligiga muvofiq himoya qilinadi.</li>
</ol>
<h2>11. Buzilishlar</h2>
<ol>
<li>Shartlar buzilsa, administrator ogohlantiradi, takliflarni vaqtincha yashiradi yoki kompaniya tasdig'ini bekor qiladi. Qalbaki mahsulot aniqlansa, choralar ogohlantirishsiz ko'riladi.</li>
<li>E'tirozni aloqa sahifasi orqali yuborish mumkin.</li>
</ol>
<h2>12. O'zgarishlar</h2>
<ol>
<li>Yangi versiya e'lon qilinganda kompaniya egasiga xabar yuboriladi. Kabinetda ishlashni davom ettirish uchun uni qabul qilish kerak.</li>
<li>Har bir qabul qilingan versiya sanasi bilan saqlanadi.</li>
</ol>
HTML],
            'ru' => ['Условия партнёрства', <<<'HTML'
<p>Эти условия распространяются на все компании платформы Xprinter.uz: дилеров, партнёров и сервис-центры. Платформа — каталог, где покупатели находят независимых продавцов; она не является производителем и не выступает стороной сделки.</p>
<h2>1. Регистрация и подтверждение</h2>
<ol>
<li>Владелец компании указывает имя, фамилию и мобильный номер, затем подключает Telegram-бот платформы. Номер, которым он поделился в боте, должен совпасть с номером в кабинете; до подключения бота кабинет закрыт.</li>
<li>Компания регистрируется по ИНН. Компанию, статус НДС и статус сервис-центра подтверждает только администратор платформы.</li>
<li>Добавлять товары может только подтверждённая компания. Один владелец — одна компания, адресов может быть несколько.</li>
<li>Владелец сам добавляет сотрудников, выдаёт им права и отвечает за их действия в кабинете.</li>
</ol>
<h2>2. Подписка и оплата</h2>
<ol>
<li>Первые 3 месяца бесплатно: срок начинается в день, когда подтверждённая компания добавила первый товар.</li>
<li>Далее подписка стоит 500 000 сум в месяц. Действующая цена и счета показаны в разделе «Подписка» кабинета; оплата — банковским переводом.</li>
<li>В неоплаченный период страница компании, её предложения и цены не показываются на сайте. Данные сохраняются и снова открываются после оплаты.</li>
<li>Сервис-центры могут получать заявки на ремонт и после окончания подписки.</li>
</ol>
<h2>3. Только официальная продукция</h2>
<ol>
<li>На платформе продаётся только оригинальная продукция Xprinter, полученная через официальные каналы. Серийные номера могут сверяться с данными производителя.</li>
<li>Каталог моделей ведёт администратор. Компания выбирает модель и указывает цену и остаток.</li>
<li>Запчасти и дополнительные устройства привязываются к подходящим принтерам. Новая предложенная деталь появляется на сайте после проверки администратором.</li>
</ol>
<h2>4. Цены</h2>
<ol>
<li>Компания указывает реальную розничную цену. Она видна покупателям и показывается рядом с ценами других дилеров.</li>
<li>Розничная цена не бывает ниже минимальной цены, установленной для модели.</li>
<li>Цена на сайте показывается в сумах. Цена, введённая в долларах, пересчитывается по курсу платформы или по собственному курсу компании; собственный курс обновляется каждые 3 дня.</li>
<li>Цены компаний с подтверждённым статусом НДС показываются с пометкой «С НДС».</li>
</ol>
<h2>5. Достоверные данные</h2>
<ol>
<li>Наличие, остатки и цены поддерживаются в актуальном состоянии. Товар, которого нет в продаже, отмечается «нет в наличии».</li>
<li>Адрес, точка на карте, телефон и вид деятельности должны соответствовать действительности.</li>
</ol>
<h2>6. Заявки покупателей</h2>
<ol>
<li>На заявку отвечают как можно быстрее, не позднее 24 часов, и обновляют её статус в кабинете.</li>
<li>Через 3 часа без ответа приходит напоминание. Если ответа нет 24 часа или заявка отклонена, покупатель может отправить её другим дилерам региона.</li>
<li>Заявку по региону получает компания, которая приняла её первой. Не принимайте заявку, которую не можете выполнить.</li>
</ol>
<h2>7. Продажа, доставка и расчёты</h2>
<ol>
<li>Договор, оплата, доставка и возврат решаются напрямую между покупателем и компанией. Платформа не принимает онлайн-платежи.</li>
<li>Компания выдаёт покупателю документы о продаже, предусмотренные законом.</li>
</ol>
<h2>8. Гарантия и сервис</h2>
<ol>
<li>На принтеры действует заводская гарантия на территории Узбекистана; она считается с даты производства. Продавец сообщает об этом покупателю заранее.</li>
<li>Сервис-центр до начала ремонта сообщает, гарантийный он или платный, и его цену, а затем обновляет статус в кабинете.</li>
</ol>
<h2>9. Бренд</h2>
<ol>
<li>Компания не представляет себя производителем или единственным/эксклюзивным дистрибьютором.</li>
<li>Бренд Xprinter принадлежит производителю; его показатели не используются от имени компании.</li>
</ol>
<h2>10. Данные покупателей</h2>
<ol>
<li>Контакты покупателя используются только для обработки его заявки. Рассылка рекламы и передача третьим лицам запрещены.</li>
<li>Персональные данные защищаются в соответствии с законодательством Республики Узбекистан.</li>
</ol>
<h2>11. Нарушения</h2>
<ol>
<li>При нарушении условий администратор предупреждает компанию, временно скрывает предложения или отменяет подтверждение компании. При обнаружении подделки меры принимаются без предупреждения.</li>
<li>Возражение можно направить через страницу контактов.</li>
</ol>
<h2>12. Изменения</h2>
<ol>
<li>При публикации новой версии владелец компании получает уведомление. Чтобы продолжить работу в кабинете, её нужно принять.</li>
<li>Каждая принятая версия сохраняется вместе с датой.</li>
</ol>
HTML],
            'en' => ['Partnership terms', <<<'HTML'
<p>These terms apply to every company on the Xprinter.uz platform: dealers, partners and service centers. The platform is a catalog where buyers find independent sellers; it is not the manufacturer and is not a party to the sale.</p>
<h2>1. Sign-up and approval</h2>
<ol>
<li>The company owner gives a first name, last name and mobile number, then connects the platform's Telegram bot. The number shared in the bot must match the number in the cabinet; the cabinet stays closed until the bot is connected.</li>
<li>The company registers by its INN. Only the platform administrator approves the company, its VAT status and its service-center status.</li>
<li>Only an approved company can add products. One owner has one company, which can have several locations.</li>
<li>The owner adds employees, sets their permissions and is responsible for what they do in the cabinet.</li>
</ol>
<h2>2. Subscription and payment</h2>
<ol>
<li>The first 3 months are free, starting on the day an approved company adds its first product.</li>
<li>After that the subscription is 500 000 UZS per month. The current price and the bills are shown in the Subscription section of the cabinet; payment is by bank transfer.</li>
<li>While unpaid, the company's page, offers and prices are not shown on the site. The data is kept and opens again after payment.</li>
<li>Service centers may receive repair requests even after the subscription ends.</li>
</ol>
<h2>3. Official products only</h2>
<ol>
<li>Only original Xprinter products obtained through official channels are sold on the platform. Serial numbers may be checked against manufacturer data.</li>
<li>The administrator keeps the catalog of models. The company picks a model and enters its price and stock.</li>
<li>Spare parts and accessories are linked to the printers they fit. A newly suggested part appears on the site after the administrator checks it.</li>
</ol>
<h2>4. Prices</h2>
<ol>
<li>The company shows its real retail price. Buyers see it next to the prices of other dealers.</li>
<li>The retail price is never below the minimum price set for the model.</li>
<li>Prices on the site are shown in UZS. A price entered in dollars is converted at the platform rate or the company's own rate; an own rate is updated every 3 days.</li>
<li>Prices of companies with a confirmed VAT status are shown with the "With VAT" label.</li>
</ol>
<h2>5. Accurate data</h2>
<ol>
<li>Availability, stock and prices are kept up to date. A product that is not for sale is marked as unavailable.</li>
<li>The address, map point, phone number and type of business must be accurate.</li>
</ol>
<h2>6. Buyer requests</h2>
<ol>
<li>Requests are answered as soon as possible, within 24 hours at most, and their status is updated in the cabinet.</li>
<li>After 3 hours without an answer a reminder is sent. After 24 hours without an answer, or if the request is refused, the buyer can send it to other dealers in the region.</li>
<li>A regional request goes to the company that accepts it first. Do not accept a request you cannot serve.</li>
</ol>
<h2>7. Sale, delivery and payment</h2>
<ol>
<li>The contract, payment, delivery and returns are settled directly between the buyer and the company. The platform takes no online payments.</li>
<li>The company gives the buyer the sales documents required by law.</li>
</ol>
<h2>8. Warranty and service</h2>
<ol>
<li>Printers carry the factory warranty within Uzbekistan; it counts from the production date. The seller tells the buyer this in advance.</li>
<li>Before starting a repair, the service center says whether it is under warranty or paid, and its price, then updates the status in the cabinet.</li>
</ol>
<h2>9. Brand</h2>
<ol>
<li>The company does not present itself as the manufacturer or as the only or exclusive distributor.</li>
<li>The Xprinter brand belongs to the manufacturer; its figures are not used in the company's own name.</li>
</ol>
<h2>10. Buyer data</h2>
<ol>
<li>Buyer contacts are used only to handle their request. Sending advertising and passing them to third parties are prohibited.</li>
<li>Personal data is protected under the laws of the Republic of Uzbekistan.</li>
</ol>
<h2>11. Breaches</h2>
<ol>
<li>On a breach the administrator warns the company, temporarily hides its offers or withdraws its approval. If counterfeits are found, measures are taken without a warning.</li>
<li>Objections can be sent through the contact page.</li>
</ol>
<h2>12. Changes</h2>
<ol>
<li>When a new version is published, the company owner is notified. To keep working in the cabinet, the owner must accept it.</li>
<li>Every accepted version is kept with its date.</li>
</ol>
HTML],
        ];
    }
}
