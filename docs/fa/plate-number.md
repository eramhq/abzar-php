---
title: "پلاک خودرو"
description: "تجزیه پلاک خودروهای ایران و تشخیص نوع پلاک و استان."
---

# پلاک خودرو

`Eram\Abzar\Validation\PlateNumber` پلاک خودروهای ایران را در قالب استاندارد `NN[حرف]NNN-NN` تجزیه می‌کند: دو رقم، یک حرف فارسی، سه رقم و کد دو رقمی استان. حرف میانی نوع پلاک و کد دو رقمی آخر استان را مشخص می‌کند.

## نمونه کوتاه

فایل را کنار `vendor/` ذخیره و با PHP اجرا کنید:

```php
<?php
require 'vendor/autoload.php';

use Eram\Abzar\Validation\PlateNumber;

$plate = PlateNumber::from('۱۲ ب ۳۴۵ - ۱۱');
echo $plate->value(), "\n";
echo $plate->province(), "\n";
```

```text
12ب345-11
تهران
```

## نمونه‌های بیشتر

```php
use Eram\Abzar\Validation\PlateNumber;

PlateNumber::validate('12ب345-11')->isValid();     // true
PlateNumber::validate('12 ب 345 - 11')->isValid(); // true — فاصله و خط تیره اختیاری است
PlateNumber::validate('۱۲ب۳۴۵۱۱')->isValid();      // true — ارقام فارسی پذیرفته می‌شود
PlateNumber::validate('12ب34-11')->isValid();      // false — بعد از حرف دقیقا سه رقم لازم است

$plate = PlateNumber::tryFrom('12ب345-11');        // PlateNumber یا null
```

## قواعد

- ارقام فارسی و عربی به ASCII تبدیل می‌شوند و فاصله، خط تیره و نویسه‌های نامرئی حذف می‌شوند.
- قالب باید دو رقم، ۱ تا ۳ حرف (`الف` طولانی‌ترین مورد است)، سه رقم و دو رقم باشد.
- حروف عربی `ي` و `ك` در جایگاه حرف پلاک به `ی` و `ک` فارسی تبدیل می‌شوند.

## هشدارها

هر دو lookup در صورت نبود کلید در جدول، به‌جای خطا، هشدار برمی‌گردانند؛ بنابراین پلاک خوش‌ساختار همواره معتبر است:

| ورودی | نتیجه |
|---|---|
| حرف خارج از جدول، مثلا `12غ345-11` | معتبر، `PLATE_NUMBER.UNKNOWN_LETTER`، `type()` برابر `PlateType::OTHER` |
| کد شهر خارج از جدول، مثلا `12ب345-00` | معتبر، `PLATE_NUMBER.UNKNOWN_CITY_CODE`، `province()` برابر `null` |

یک پلاک می‌تواند هر دو هشدار را هم‌زمان داشته باشد. برای پذیرش صرفا حروف و کدهای ثبت‌شده، `isStrictlyValid()` را بررسی کنید.

## کدهای خطا

| کد | نوع | زمان وقوع |
|---|---|---|
| `PLATE_NUMBER.EMPTY` | خطا | ورودی پس از نرمال‌سازی خالی است |
| `PLATE_NUMBER.INVALID_FORMAT` | خطا | با قالب `NN[letter]NNN-NN` مطابقت ندارد |
| `PLATE_NUMBER.UNKNOWN_LETTER` | هشدار | حرف در جدول نوع پلاک وجود ندارد |
| `PLATE_NUMBER.UNKNOWN_CITY_CODE` | هشدار | کد شهر در جدول استان‌ها وجود ندارد |

## جزئیات

```php
$plate = PlateNumber::from('12ب345-11');
$plate->value();               // '12ب345-11'
$plate->twoDigit();            // '12'
$plate->letter();              // 'ب'
$plate->threeDigit();          // '345'
$plate->cityCode();            // '11'
$plate->type();                // PlateType::PRIVATE
$plate->type()->persianName(); // 'شخصی'
$plate->province();            // 'تهران'
$plate->provinceEnum();        // Province::TEHRAN
```

`PlateType` شامل موارد `PRIVATE` (شخصی)، `TAXI` (`ت`)، `PUBLIC` (`ع`)، `POLICE` (`پ`)، `GOVERNMENT` (`الف`)، `AGRICULTURAL` (`ک`)، `DISABLED` (`ژ`)، `MILITARY` (`ش` `ث` `ز` `ف`)، `DIPLOMATIC`، `TEMPORARY` (`گ`) و `OTHER` برای حروف ناشناخته است.

### کدهای مشترک بین چند استان

برخی کدها پیش از تقسیم استان‌ها صادر شده‌اند و به بیش از یک استان نگاشت می‌شوند. برای این کدها `provinceEnum()` مقدار `null` برمی‌گرداند و باید از `provinces()` یا `provinceEnums()` استفاده کنید:

```php
$plate = PlateNumber::from('12ب345-21');
$plate->province();      // 'تهران - البرز'
$plate->provinces();     // ['تهران', 'البرز']
$plate->provinceEnum();  // null
$plate->provinceEnums(); // [Province::TEHRAN, Province::ALBORZ]
```

جدول کدها بر پایه مجموعه داده persian-tools و تطبیق با ویکی‌پدیای فارسی تهیه شده و تفاوت‌ها در سرآیند [`src/Data/PlateCodes.php`](../../src/Data/PlateCodes.php) مستند است.

## استخراج از متن

```php
PlateNumber::extractAll('پلاک ۱۲ ب ۳۴۵ - ۱۱ ثبت شد'); // [PlateNumber('12ب345-11')]
```

## داده آزمایشی (Fixtures)

```php
use Eram\Abzar\Validation\PlateType;

PlateNumber::fake();                // حرف و کد شهر تصادفی شناخته‌شده
PlateNumber::fake(PlateType::TAXI); // مثلا '15ت075-14'
```

فراخوانی `fake(PlateType::OTHER)` استثنای `ValidationException` (`FAKE.INVALID_ARGUMENT`) پرتاب می‌کند، زیرا `OTHER` نشانه حرف ناشناخته است نه یک دسته واقعی پلاک.

## محدودیت‌ها و خطاهای رایج

این ابزار صرفا تجزیه‌گر قالب و جدول lookup محلی است و جایگزین استعلام راهور یا مالکیت خودرو نیست. جایگاه حرف ۱ تا ۳ حرف یونیکد را می‌پذیرد و برای حروف ناشناخته هشدار می‌دهد. همه قالب‌های خاص پلاک (مثل موتورسیکلت یا مناطق آزاد) پوشش داده نشده‌اند.

مطالب مرتبط: [اعتبارسنجی](validation.md)، [خطاها و هشدارها](error-handling.md)، [کدهای خطا](error-codes.md).
