---
title: "سازگاری با persian-tools"
description: "پوشش تست‌های قراردادی و تفاوت‌های عمدی ابزار با کتابخانه جاوااسکریپت persian-tools."
---

# سازگاری با persian-tools

ابزار بخش عمده‌ای از قابلیت‌های کتابخانه جاوااسکریپت [persian-tools](https://github.com/persian-tools/persian-tools) را پوشش می‌دهد. تست‌های قراردادی، بردارهای تست خود پروژه بالادستی را روی ابزار اجرا می‌کنند. در این صفحه فهرست specهای پوشش‌داده‌شده، موارد خارج از محدوده و هر تفاوت عمدی ثبت شده است.

فایل‌های spec بالادستی در مسیر [`tests/fixtures/persian-tools/`](../../tests/fixtures/persian-tools/) با SHA قفل‌شده [`25a2dc9f`](https://github.com/persian-tools/persian-tools/tree/25a2dc9f22444b78bf16f6c48bda6727688e8552) نگهداری می‌شوند و هر بردار تست شماره خط `spec.ts:line` خود را ذکر می‌کند.

## پوشش تست‌ها

| Spec بالادستی | API ابزار | کلاس تست |
|---|---|---|
| `verifyIranianNationalId.spec.ts` | `NationalId::validate()` | `PersianToolsContractTest` |
| `verifyCardNumber.spec.ts` | `CardNumber::validate()` | `PersianToolsContractTest` |
| `sheba.spec.ts` | `Iban::validate()`, `Iban::bank()` | `PersianToolsContractTest` |
| `phoneNumber.spec.ts` | `PhoneNumber::validate()`, `operatorEnum()` | `PersianToolsContractTest` |
| `findCapitalByProvince.spec.ts` | `Province::fromPersian()` | `PersianToolsContractTest` |
| `bill.spec.ts` | `BillId::validatePair()`, `BillId::amount()` | `PersianToolsContractTest`, `LookupAndExtractionContractTest` |
| `verifyIranianLegalId.spec.ts` | `LegalId::validate()` | `LegalIdContractTest` |
| `NumberToWords.spec.ts` | `NumberToWords::convert()`, `OrdinalNumber::toWord()` | `NumberWordsContractTest` |
| `addOrdinalSuffix.spec.ts` | `OrdinalNumber::addSuffix()` | `NumberWordsContractTest` |
| `wordsToNumber.spec.ts` | `WordsToNumber::parse()` | `NumberWordsContractTest` |
| `addCommas.spec.ts` | `NumberFormatter::withSeparators()` | `FormattingContractTest` |
| `removeCommas.spec.ts` | `NumberFormatter::withSeparators($s, '')` | `FormattingContractTest` |
| `digits.spec.ts` | `DigitConverter::toPersian()` / `toEnglish()` / `toArabic()` | `FormattingContractTest` |
| `isPersian.spec.ts` | `Script::isPersian()`, `Script::hasPersian()` | `TextContractTest` |
| `isArabic.spec.ts` | `Script::isArabic()` | `TextContractTest` |
| `toPersianChars.spec.ts` | `CharNormalizer::normalize()` | `TextContractTest` |
| `halfSpace.spec.ts` | `HalfSpaceFixer::fix()` | `TextContractTest` |
| `extractCardNumber.spec.ts` | `CardNumber::extractAll()` | `LookupAndExtractionContractTest` |
| `getBankNameFromCardNumber.spec.ts` | `CardNumber::from()->bank()`, `DataSources::cardBanks()` | `LookupAndExtractionContractTest` |
| `getPlaceByIranNationalId.spec.ts` | `NationalId::from()->city()` / `province()` | `LookupAndExtractionContractTest` |
| `numberplate.spec.ts` | `PlateNumber::validate()`, `PlateNumber::from()` | `LookupAndExtractionContractTest` |

تست‌های پرتاب `TypeError` بالادستی در PHP به‌دلیل نوع‌گذاری سخت‌گیرانه (`strict_types=1`) معادل مستقیم ندارند.

### خارج از محدوده

- `slugify.spec.ts`: در خود پروژه بالادستی رد شده (`describe.skip`).
- `timeAgo.spec.ts`: ورودی‌های تاریخ شمسی می‌گیرد که در حوزه [`eram/daynum`](https://github.com/eramhq/daynum) است.
- `wordsToNumber-fuzzy.spec.ts` و `moneyWordsToNumber.spec.ts`: ابزار پارسر فازی ندارد.
- گزینه‌های خروجی `wordsToNumber.spec.ts` (`digits`, `addCommas`) و `autoConvert*`: در ابزار ترکیب‌پذیری از طریق `DigitConverter`، `NumberFormatter` و `CharNormalizer` انجام می‌شود.
- Specهای خارج از محدوده فعلی: `findProvinceFromCoordinate`، `remainingTime`، `removeOrdinalSuffix`، `textAnalyzer`، `URLfix`.

## تفاوت‌های عمدی

هر تفاوت عمدی در متد `divergences()` کلاس تست مربوطه با قالب `[api, input, upstream, abzar, reason]` ثبت می‌شود تا هم خروجی ابزار و هم متفاوت بودن آن با بالادستی قفل شود.

### اعتبارسنج‌ها

| ورودی | persian-tools | ابزار | دلیل |
|---|---|---|---|
| `CardNumber` معتبر از نظر Luhn با BIN ناشناخته (`1234567890123452`) | نامعتبر | معتبر با هشدار `CARD_NUMBER.UNKNOWN_BIN` و `bank: null` | BINهای جدید سریع‌تر از جدول منتشر می‌شوند و رد کردن آن‌ها کارت‌های واقعی را مسدود می‌کند. |
| `PhoneNumber` مانند `09802002580` (پیش‌شماره خارج از جدول اپراتورها) | نامعتبر | معتبر با هشدار `PHONE_NUMBER.UNKNOWN_OPERATOR` و `operator: null` | مشابه مورد بالا برای پیش‌شماره‌های MVNO. |
| `getPlaceByIranNationalId('0084545943')` | شهر برمی‌گرداند | نامعتبر (خطای رقم کنترل) | ابزار پیش از lookup رقم کنترل پیمانه ۱۱ را بررسی می‌کند. |
| پلاک با کد شهر `50` (`12الف451-50`) | استان `null` | `تهران` | جدول [`src/Data/PlateCodes.php`](../../src/Data/PlateCodes.php) با ویکی‌پدیای فارسی تطبیق داده شده است. |
| مبلغ قبض با `paymentId` ناسازگار (`1117753200140` / `1770165`) | `17000` | رد می‌شود (`null` در `tryFrom`) | ابزار پیش از استخراج مبلغ، تطابق checksum جفت قبض و پرداخت را بررسی می‌کند. |

### عدد به حروف و برعکس

ثبت‌شده در `NumberWordsContractTest::divergences()`:

| فراخوانی بالادستی | persian-tools | ابزار | دلیل |
|---|---|---|---|
| `numberToWords(500443)` | `پانصد هزار و چهار صد و چهل و سه` | `پانصد هزار و چهارصد و چهل و سه` | صدگان پیوسته (`چهارصد`، `نهصد`)، `یکصد` برای صد و املای `کوادریلیون`. |
| `numberToWords(-30, {ordinal: true})` | `منفی سی اُم` | پرتاب `ORDINAL_NUMBER.NON_POSITIVE` | عدد ترتیبی جایگاه را بیان می‌کند و برای `n < 1` معنا ندارد. |
| `addOrdinalSuffix('سی')` | `سی اُم` | `سی‌ام` | طبق رسم‌الخط استاندارد، پسوند `ام` پس از `ی` با نیم‌فاصله می‌آید. |
| ورودی‌های مختلط/نامعتبر در `wordsToNumber` (مثل `منفی ۳ هزار` یا `سلام دنیا`) | عدد حدس‌زده یا `0` | `null` | ابزار به جای حدس زدن، `null` برمی‌گرداند. |

### قالب‌بندی و ارقام

ثبت‌شده در `FormattingContractTest::divergences()`:

| فراخوانی بالادستی | persian-tools | ابزار | دلیل |
|---|---|---|---|
| `removeCommas('30,000,000')` | `30000000` (عدد) | `'30000000'` (رشته) | `withSeparators($s, '')` رشته برمی‌گرداند تا اعداد اعشاری و بالاتر از `2^53` دقیق بمانند. |
| `digitsArToFa('۸۹123۴۵')` و سایر تبدیل‌ها | فقط یک خط مبدا را تبدیل می‌کند | همه ارقام غیرمقصد را به خط مقصد تبدیل می‌کند | `DigitConverter` بر اساس خط مقصد طراحی شده است. |

### متن و نیم‌فاصله

ثبت‌شده در `TextContractTest::divergences()`. `Script` و `CharNormalizer` با همه بردارها یکسان‌اند و تفاوت‌ها صرفا در `HalfSpaceFixer` است:

| ورودی | persian-tools | ابزار | دلیل |
|---|---|---|---|
| `بزرگ تر`، `بزرگ ترین`، `(آبی تر)` | `بزرگتر`، `بزرگترین`، `(آبیتر)` | `بزرگ‌تر`، `بزرگ‌ترین`، `(آبی‌تر)` | طبق شیوه‌نامه فرهنگستان، `تر` و `ترین` با نیم‌فاصله می‌چسبند. |
| `بی دلیل`، `هم زمان` | `بی‌دلیل`، `هم‌زمان` | بدون تغییر | فقط `می` و `نمی` به‌عنوان پیشوند چسبانده می‌شوند؛ `بی` و `هم` می‌توانند واژه مستقل باشند. |
| ترکیب‌های ثابت (`به هر حال`، `به وجود آمد`، `این جا است`) | نیم‌فاصله داخل ترکیب | بدون تغییر (به‌جز `می‌رود`) | ابزار مبتنی بر قاعده است نه واژه‌نامه ترکیب‌های ثابت. |
| `سلام   دنیا`، `خانه ها ` | حذف فاصله‌های اضافی | حفظ فاصله‌ها | `HalfSpaceFixer` فقط فاصله بین وند و کلمه را به نیم‌فاصله تبدیل می‌کند. |

## به‌روزرسانی Fixtureها

برای همگام‌سازی مجدد فایل‌های spec با SHA ثبت‌شده در `tools/fixtures/SHA` دستور `composer fixtures:pull` را اجرا کنید. تغییر آن SHA باید در PR جداگانه همراه با به‌روزرسانی جدول‌های تفاوت انجام شود. [`tests/fixtures/persian-tools/README.md`](../../tests/fixtures/persian-tools/README.md) را ببینید.
