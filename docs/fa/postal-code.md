---
title: "اعتبارسنجی کد پستی"
description: "بررسی الگوی کد پستی ۱۰ رقمی ایران بدون پایگاه‌داده آدرس."
---

# کد پستی

`Eram\Abzar\Validation\PostalCode` کد پستی ۱۰ رقمی ایران را بررسی می‌کند.

## نمونه کوتاه

فایل را کنار `vendor/` ذخیره و با PHP اجرا کنید:

```php
<?php
require 'vendor/autoload.php';

use Eram\Abzar\Validation\PostalCode;

$code = PostalCode::from('۱۶۱۹۷۳۵۷۴۴');
echo $code->value(), "\n";
echo $code->zoneCode(), "\n";
```

```text
1619735744
16197
```

## نمونه‌های بیشتر

```php
use Eram\Abzar\Validation\PostalCode;

PostalCode::validate('1619735744')->isValid();  // true
PostalCode::validate('16197-35744')->isValid(); // true — جداکننده‌ها حذف می‌شود
PostalCode::validate('۱۶۱۹۷۳۵۷۴۴')->isValid();  // true — ارقام فارسی پذیرفته می‌شود
PostalCode::extractAll('کد پستی ۱۶۱۹۷-۳۵۷۴۴'); // [PostalCode('1619735744')]
```

## قواعد

- پس از حذف فاصله و خط تیره و تبدیل ارقام، دقیقا ۱۰ رقم باشد.
- رقم اول صفر (`0`) نباشد.
- رقم پنجم صفر (`0`) نباشد.
- هیچ توالی ۴ رقم یا بیشتر یکسان در آن نباشد.

## کدهای خطا

| کد | زمان وقوع |
|---|---|
| `POSTAL_CODE.EMPTY` | ورودی پس از نرمال‌سازی خالی است |
| `POSTAL_CODE.WRONG_LENGTH` | پس از نرمال‌سازی دقیقا ۱۰ رقم نیست |
| `POSTAL_CODE.INVALID_PATTERN` | قوانین رقم اول، رقم پنجم یا تکرار ۴ رقم را نقض می‌کند |

## جزئیات

در حالت معتبر، `detail()` یک نمونه `PostalCodeDetails` برمی‌گرداند:

```php
$pc = PostalCode::from('1619735744');
$pc->value();        // '1619735744'
$pc->zoneCode();     // '16197' (۵ رقم اول — کد منطقه پستی)

// از طریق ValidationResult:
$detail = PostalCode::validate('1619735744')->detail();
$detail->postalCode; // '1619735744'
$detail->zoneCode;   // '16197'
```

## محدودیت‌ها و خطاهای رایج

این اعتبارسنج فقط الگو را بررسی می‌کند و رقم کنترل یا پایگاه‌داده آدرس ندارد. معتبر بودن کد پستی به معنی وجود آدرس یا امکان تحویل مرسوله نیست. رشته‌های ۱۰ رقمی استخراج‌شده از متن آزاد ممکن است کد ملی باشند نه کد پستی.

مطالب مرتبط: [اعتبارسنجی](validation.md)، [خطاها و هشدارها](error-handling.md)، [کدهای خطا](error-codes.md).
