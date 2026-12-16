---
title: "اعتبارسنجی شماره تلفن"
description: "اعتبارسنجی و نرمال‌سازی شماره موبایل و تلفن ثابت ایران."
---

# شماره تلفن

`Eram\Abzar\Validation\PhoneNumber` شماره موبایل و تلفن ثابت ایران را اعتبارسنجی می‌کند، به قالب محلی (`09121234567`) و بین‌المللی E.164 (`+989121234567`) تبدیل می‌کند و اپراتور موبایل یا شهر/استان تلفن ثابت را تشخیص می‌دهد.

## نمونه کوتاه

فایل را کنار `vendor/` ذخیره و با PHP اجرا کنید:

```php
<?php
require 'vendor/autoload.php';

use Eram\Abzar\Validation\PhoneNumber;

$phone = PhoneNumber::from('+98 912 123 4567');
echo $phone->value(), "\n";
echo $phone->e164(), "\n";
```

```text
09121234567
+989121234567
```

## نمونه‌های بیشتر

```php
use Eram\Abzar\Validation\PhoneNumber;

PhoneNumber::validate('09121234567')->isValid();      // true
PhoneNumber::validate('+98 912 123 4567')->isValid(); // true
PhoneNumber::validate('00989121234567')->isValid();   // true
PhoneNumber::validate('9121234567')->isValid();       // true — بدون صفر ابتدایی
PhoneNumber::validate('۰۹۱۲۱۲۳۴۵۶۷')->isValid();      // true — ارقام فارسی پذیرفته می‌شود
PhoneNumber::validate('(021) 8888-7777')->isValid();  // true — تلفن ثابت
PhoneNumber::validate('0912123456')->isValid();       // false — یک رقم کم است

PhoneNumber::normalize('+98 912 123 4567');           // '09121234567'
PhoneNumber::normalize('abc');                        // null
```

## قواعد

- ارقام فارسی و عربی به ASCII تبدیل می‌شوند و فاصله، خط تیره، پرانتز، نقطه و نویسه‌های نامرئی حذف می‌شوند.
- پیشوند `+98`، `0098` یا `98` (۱۲ رقمی) با `0` جایگزین می‌شود. شماره ۱۰ رقمی با شروع `9` یا با پیش‌شماره شناخته‌شده ثابت، صفر ابتدایی می‌گیرد.
- **موبایل:** `09` + ۹ رقم.
- **تلفن ثابت:** `0[1-8]` + ۹ رقم که ۳ رقم اول پیش‌شماره شهر است. شروع با `00` پیش‌شماره بین‌المللی محسوب می‌شود نه تلفن ثابت.

## هشدارها

هر دو lookup به‌جای خطا، هشدار برمی‌گردانند:

| ورودی | نتیجه |
|---|---|
| پیش‌شماره موبایل خارج از جدول اپراتورها، مثلا `09802002580` | معتبر، `PHONE_NUMBER.UNKNOWN_OPERATOR`، `operator()` برابر `null` |
| پیش‌شماره تلفن ثابت خارج از جدول، مثلا `01234567890` | معتبر، `PHONE_NUMBER.UNKNOWN_AREA_CODE`، `city()` و `province()` برابر `null` |

پیش‌شماره‌های MVNO جدید سریع‌تر از جدول‌ها اضافه می‌شوند. `from()`، `tryFrom()` و `extractAll()` این شماره‌ها را می‌پذیرند؛ در صورت نیاز به پذیرش صرفا پیش‌شماره‌های ثبت‌شده از `isStrictlyValid()` استفاده کنید.

## کدهای خطا

| کد | نوع | زمان وقوع |
|---|---|---|
| `PHONE_NUMBER.EMPTY` | خطا | ورودی پس از نرمال‌سازی خالی است |
| `PHONE_NUMBER.INVALID_FORMAT` | خطا | پس از نرمال‌سازی قالب موبایل یا تلفن ثابت ایران ندارد |
| `PHONE_NUMBER.UNKNOWN_OPERATOR` | هشدار | موبایل است، اما پیش‌شماره `09xx` در جدول اپراتورها نیست |
| `PHONE_NUMBER.UNKNOWN_AREA_CODE` | هشدار | تلفن ثابت است، اما پیش‌شماره در جدول نیست |

## جزئیات

```php
$mobile = PhoneNumber::from('09121234567');
$mobile->value();               // '09121234567'
$mobile->e164();                // '+989121234567'
$mobile->formatted();           // '0912 123 4567'
$mobile->formatted(true);       // '+98 912 123 4567'
$mobile->masked();              // '0912 *** 4567'
$mobile->type();                // PhoneNumberType::MOBILE
$mobile->type()->persianName(); // 'موبایل'
$mobile->isMobile();            // true
$mobile->operator();            // 'همراه اول'
$mobile->operatorEnum();        // Operator::MCI

$landline = PhoneNumber::from('02188887777');
$landline->formatted();     // '021 8888 7777'
$landline->formatted(true); // '+98 21 8888 7777'
$landline->masked();        // '021 **** 7777'
$landline->isLandline();    // true
$landline->areaCode();      // '021'
$landline->city();          // 'تهران'
$landline->province();      // 'تهران'
$landline->provinceEnum();  // Province::TEHRAN
```

متدهای اپراتور برای تلفن ثابت `null` و متدهای پیش‌شماره/شهر برای موبایل `null` برمی‌گردانند. خروجی `json_encode()` شامل `type`، `normalized_local` و `normalized_e164` به‌همراه `operator` (برای موبایل) یا `area_code` / `city` / `province` (برای ثابت) است.

## استخراج از متن

`extractAll()` شماره‌هایی را که با `0`، `+98` یا `0098` شروع می‌شوند (با فاصله یا خط تیره اختیاری) پیدا می‌کند. رشته‌های ۱۰ رقمی بدون پیش‌شماره به‌دلیل ابهام نادیده گرفته می‌شوند:

```php
PhoneNumber::extractAll('تماس: ۰۹۱۲ ۱۲۳ ۴۵۶۷ یا +98 21 8888 7777'); // [PhoneNumber('09121234567'), PhoneNumber('02188887777')]
```

## داده آزمایشی (Fixtures)

```php
use Eram\Abzar\Validation\PhoneNumberType;

PhoneNumber::fake();                                                   // موبایل تصادفی شناخته‌شده
PhoneNumber::fake('912');                                              // با پیش‌شماره مشخص
PhoneNumber::fake(type: PhoneNumberType::LANDLINE);                    // تلفن ثابت تصادفی شناخته‌شده
PhoneNumber::fake(type: PhoneNumberType::LANDLINE, areaCode: '021');
```

اگر پیش‌شماره نامعتبر یا ناسازگار با نوع باشد (مثلا پیش‌شماره موبایل برای تلفن ثابت یا پیش‌شماره‌ای که با `9` شروع نشود)، `fake()` استثنای `ValidationException` (`FAKE.INVALID_ARGUMENT`) پرتاب می‌کند. شماره تولیدشده ممکن است متعلق به مشترک واقعی باشد.

## محدودیت‌ها و خطاهای رایج

هیچ پیامک OTP ارسال نمی‌شود و در دسترس بودن شماره بررسی نمی‌گردد. تشخیص اپراتور صرفا بر اساس جدول پیش‌شماره است و به‌خاطر ترابردپذیری شماره (MNP) ممکن است با اپراتور فعلی تفاوت داشته باشد. برای شماره‌های مبهم پیش‌شماره کشور یا شهر را صریح وارد کنید.

مطالب مرتبط: [اعتبارسنجی](validation.md)، [خطاها و هشدارها](error-handling.md)، [کدهای خطا](error-codes.md).
