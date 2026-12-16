---
title: "اعتبارسنجی شماره کارت"
description: "بررسی شماره کارت شتاب با الگوریتم Luhn و تشخیص بانک از روی BIN."
---

# شماره کارت

`Eram\Abzar\Validation\CardNumber` شماره کارت‌های ۱۶ رقمی بانکی ایران (شتاب) را با الگوریتم Luhn بررسی می‌کند و نام بانک صادرکننده را از ۶ رقم اول (BIN) تشخیص می‌دهد.

## نمونه کوتاه

فایل را کنار `vendor/` ذخیره و با PHP اجرا کنید:

```php
<?php
require 'vendor/autoload.php';

use Eram\Abzar\Validation\CardNumber;

$card = CardNumber::from('6037-7016-8909-5443');
echo $card->bank(), "\n";
echo $card->masked(), "\n";
```

```text
بانک کشاورزی
6037 70** **** 5443
```

## نمونه‌های بیشتر

```php
use Eram\Abzar\Validation\CardNumber;

CardNumber::validate('6037701689095443')->isValid();    // true
CardNumber::validate('6037-7016-8909-5443')->isValid(); // true — جداکننده‌ها حذف می‌شود
CardNumber::validate('۶۰۳۷۷۰۱۶۸۹۰۹۵۴۴۳')->isValid();    // true — ارقام فارسی پذیرفته می‌شود
CardNumber::validate('6037701689095444')->isValid();    // false — خطای Luhn

$card = CardNumber::tryFrom('6037701689095443');        // CardNumber یا null
```

## قواعد

- ارقام فارسی و عربی به ASCII تبدیل می‌شوند و فاصله، خط تیره و نویسه‌های نامرئی حذف می‌شوند.
- دقیقا ۱۶ رقم لازم است.
- ارقام یکسان (`0000000000000000`) رد می‌شوند؛ با وجود عبور از Luhn، هیچ کارت واقعی چنین الگویی ندارد.
- رقم کنترل Luhn باید معتبر باشد.

## هشدارها

کارتی که از Luhn عبور کند اما BIN آن در جدول همراه کتابخانه نباشد **معتبر** است و با هشدار و `bank: null` برمی‌گردد. BINهای جدید و مشترک سریع‌تر از جدول‌ها منتشر می‌شوند و رد کردن آن‌ها باعث مسدود شدن کارت‌های واقعی می‌شود.

```php
$r = CardNumber::validate('1234567890123452');
$r->isValid();         // true
$r->isStrictlyValid(); // false
$r->warningCodes();    // [ErrorCode::CARD_NUMBER_UNKNOWN_BIN]
CardNumber::from('1234567890123452')->bank(); // null
```

اگر فقط کارت‌های بانک‌های شناخته‌شده قابل قبول‌اند، قبل از `from()` خروجی `isStrictlyValid()` را بررسی کنید.

## کدهای خطا

| کد | نوع | زمان وقوع |
|---|---|---|
| `CARD_NUMBER.EMPTY` | خطا | ورودی پس از نرمال‌سازی خالی است |
| `CARD_NUMBER.WRONG_LENGTH` | خطا | پس از نرمال‌سازی دقیقا ۱۶ رقم نیست |
| `CARD_NUMBER.ALL_SAME_DIGITS` | خطا | هر شانزده رقم یکسان است |
| `CARD_NUMBER.INVALID_CHECKSUM` | خطا | بررسی Luhn ناموفق است |
| `CARD_NUMBER.UNKNOWN_BIN` | هشدار | معتبر است، اما BIN در جدول بانک‌ها نیست |

## جزئیات

```php
$card = CardNumber::from('6037701689095443');
$card->value();     // '6037701689095443'
$card->bin();       // '603770'
$card->bank();      // 'بانک کشاورزی'
$card->bankEnum();  // Bank::KESHAVARZI
$card->formatted(); // '6037 7016 8909 5443'
$card->masked();    // '6037 70** **** 5443'
json_encode($card, JSON_UNESCAPED_UNICODE); // {"value":"6037701689095443","bin":"603770","bank":"بانک کشاورزی"}
```

`masked()` شش رقم اول و چهار رقم آخر را نگه می‌دارد و ۶ رقم میانی را مخفی می‌کند. ماسک کردن به‌تنهایی تضمین انطباق امنیتی نیست؛ سیاست نمایش و لاگ بر عهده برنامه شماست. تبدیل به رشته `(string) $card` و `json_encode()` شماره کامل را برمی‌گردانند.

## استخراج از متن

`extractAll()` رشته‌های ۱۶ رقمی (حتی با فاصله یا خط تیره) را در متن پیدا می‌کند و کارت‌های معتبر (از جمله BIN ناشناخته) را برمی‌گرداند:

```php
CardNumber::extractAll('کارت 6037 7016 8909 5443 و 6037701689095444'); // [CardNumber('6037701689095443')]
```

## داده آزمایشی (Fixtures)

```php
CardNumber::fake();         // کارت معتبر Luhn با BIN تصادفی شناخته‌شده
CardNumber::fake('603770'); // با BIN مشخص
```

اگر BIN دقیقا ۶ رقم نباشد، `fake()` استثنای `ValidationException` (`FAKE.INVALID_ARGUMENT`) پرتاب می‌کند. این شماره‌ها صرفا از Luhn عبور می‌کنند و ممکن است با کارت واقعی تصادف کنند.

## محدودیت‌ها و خطاهای رایج

اعتبارسنجی Luhn به معنی وجود کارت، فعال بودن یا مالکیت آن نیست. نام بانک صرفا بر اساس جدول BIN همراه کتابخانه است. شماره کارت را رشته نگه دارید و از لاگ کردن شماره کامل خودداری کنید.

مطالب مرتبط: [اعتبارسنجی](validation.md)، [خطاها و هشدارها](error-handling.md)، [کدهای خطا](error-codes.md).
