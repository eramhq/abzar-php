---
title: "اعتبارسنجی کد ملی"
description: "بررسی ساختار و رقم کنترل کد ملی ایران و هشدارهای پیش‌شماره شهر."
---

# کد ملی

`Eram\Abzar\Validation\NationalId` کد ملی ۱۰ رقمی ایران را با الگوریتم رقم کنترل پیمانه ۱۱ اعتبارسنجی می‌کند و از روی ۳ رقم اول، شهر و استان محل صدور را برمی‌گرداند.

## نمونه کوتاه

فایل را کنار `vendor/` ذخیره و با PHP اجرا کنید:

```php
<?php
require 'vendor/autoload.php';

use Eram\Abzar\Validation\NationalId;

$id = NationalId::from('۰۰۱۳۵۴۲۴۱۹');
echo $id->value(), "\n";
echo $id->city(), "\n";
```

```text
0013542419
تهران مرکزی
```

## نمونه‌های بیشتر

```php
use Eram\Abzar\Validation\NationalId;

NationalId::validate('0013542419')->isValid();   // true
NationalId::validate('۰۰۱۳۵۴۲۴۱۹')->isValid();   // true — ارقام فارسی پذیرفته می‌شود
NationalId::validate('001-354241-9')->isValid(); // true — خط تیره و فاصله حذف می‌شود
NationalId::validate('1234567890')->isValid();   // false — رقم کنترل نادرست

$id = NationalId::tryFrom('0013542419');         // NationalId یا null
$id = NationalId::from('0013542419');            // NationalId یا پرتاب ValidationException
```

## قواعد

- ارقام فارسی و عربی به ASCII تبدیل می‌شوند و فاصله (از جمله NBSP)، خط تیره و نویسه‌های نامرئی (ZWNJ، نشانه‌های جهت متن) حذف می‌شوند.
- ورودی ۸ یا ۹ رقمی با کد `LIKELY_TRUNCATED` رد می‌شود. صفرهای ابتدایی اغلب در CSV، اکسل یا `intval()` حذف می‌شوند و ابزار به‌صورت خودکار صفر اضافه نمی‌کند تا باگ بالادستی پنهان نماند. اگر مطمئنید صفر ابتدایی حذف شده، قبل از فراخوانی از `str_pad($id, 10, '0', STR_PAD_LEFT)` استفاده کنید.
- دقیقا ۱۰ رقم لازم است.
- ارقام یکسان (`1111111111`) و `0123456789` رد می‌شوند.
- ارقام ۴ تا ۹ نباید همگی صفر باشند.
- رقم دهم باید با رقم کنترل پیمانه ۱۱ از ۹ رقم اول مطابقت داشته باشد.

## هشدارها

کد ملی با رقم کنترل درست که پیش‌شماره ۳ رقمی آن در جدول شهرها نباشد **معتبر** است و با هشدار برمی‌گردد؛ در این حالت `city` و `province` مقدار `null` دارند:

```php
$r = NationalId::validate('9997657934');
$r->isValid();         // true
$r->isStrictlyValid(); // false — دارای هشدار
$r->warningCodes();    // [ErrorCode::NATIONAL_ID_UNKNOWN_CITY_CODE]
```

متدهای `from()`، `tryFrom()` و `extractAll()` کدهای دارای هشدار را می‌پذیرند. اگر فقط پیش‌شماره‌های ثبت‌شده قابل قبول‌اند، ابتدا `isStrictlyValid()` را بررسی کنید.

## کدهای خطا

| کد | نوع | زمان وقوع |
|---|---|---|
| `NATIONAL_ID.EMPTY` | خطا | ورودی پس از نرمال‌سازی خالی است |
| `NATIONAL_ID.LIKELY_TRUNCATED` | خطا | ۸ یا ۹ رقم است و احتمالا صفرهای ابتدایی حذف شده است |
| `NATIONAL_ID.WRONG_LENGTH` | خطا | پس از نرمال‌سازی دقیقا ۱۰ رقم نیست |
| `NATIONAL_ID.ALL_SAME_DIGITS` | خطا | هر ده رقم یکسان است |
| `NATIONAL_ID.SEQUENTIAL_DIGITS` | خطا | برابر `0123456789` است |
| `NATIONAL_ID.MIDDLE_ZEROS` | خطا | ارقام ۴ تا ۹ همگی صفر هستند |
| `NATIONAL_ID.INVALID_CHECKSUM` | خطا | رقم دهم با رقم کنترل پیمانه ۱۱ نمی‌خواند |
| `NATIONAL_ID.UNKNOWN_CITY_CODE` | هشدار | معتبر است، اما پیش‌شماره ۳ رقمی در جدول شهرها نیست |

کدهای `ALL_SAME_DIGITS`، `SEQUENTIAL_DIGITS`، `MIDDLE_ZEROS` و `INVALID_CHECKSUM` پیام فارسی یکسان `کد ملی نامعتبر است` دارند اما کد آن‌ها متمایز است. فهرست کامل در [کدهای خطا](error-codes.md) آمده است.

## جزئیات

```php
$id = NationalId::from('0013542419');
$id->value();        // '0013542419'
$id->cityCode();     // '001'
$id->city();         // 'تهران مرکزی'
$id->province();     // 'تهران'
$id->provinceEnum(); // Province::TEHRAN
(string) $id;        // '0013542419'
json_encode($id, JSON_UNESCAPED_UNICODE); // {"value":"0013542419","city_code":"001","city":"تهران مرکزی","province":"تهران"}

// از طریق ValidationResult:
$detail = NationalId::validate('0013542419')->detail();
$detail->cityCode;   // '001'
```

## استخراج از متن

`extractAll()` رشته‌های ۱۰ رقمی (با ارقام فارسی یا انگلیسی) را در متن آزاد پیدا می‌کند و کدهای ملی معتبر را از چپ به راست برمی‌گرداند:

```php
NationalId::extractAll('کد ملی: ۰۰۱۳۵۴۲۴۱۹ و 1234567890'); // [NationalId('0013542419')]
```

یک رشته ۱۰ رقمی می‌تواند هم‌زمان کد پستی هم باشد؛ هنگام استخراج هم‌زمان از متن آزاد انتظار هم‌پوشانی داشته باشید.

## داده آزمایشی (Fixtures)

```php
NationalId::fake();      // کد ملی تصادفی با رقم کنترل معتبر
NationalId::fake('001'); // با پیش‌شماره تهران
```

اگر پیش‌شماره دقیقا ۳ رقم نباشد، `fake()` استثنای `ValidationException` (`FAKE.INVALID_ARGUMENT`) پرتاب می‌کند. کد تولیدشده از نظر ساختار معتبر است اما ممکن است متعلق به شخص واقعی باشد؛ در داده‌های واقعی استفاده نکنید.

## محدودیت‌ها و خطاهای رایج

این کلاس فقط قواعد محلی را بررسی می‌کند و جایگزین استعلام ثبت احوال یا احراز هویت نیست. کد ملی را همیشه به‌صورت `string` ذخیره کنید تا صفرهای ابتدایی از بین نروند. پیش‌شماره نشان‌دهنده محل صدور است نه محل سکونت فعلی.

مطالب مرتبط: [اعتبارسنجی](validation.md)، [خطاها و هشدارها](error-handling.md)، [کدهای خطا](error-codes.md).
