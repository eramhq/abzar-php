---
title: "شناسه قبض و شناسه پرداخت"
description: "اعتبارسنجی شناسه قبض، تطبیق با شناسه پرداخت و استخراج مبلغ و نوع قبض."
---

# شناسه قبض و پرداخت

`Eram\Abzar\Validation\BillId` شناسه قبض بانکی ایران (`شناسه قبض`) و در صورت وجود، جفت آن با `شناسه پرداخت` را اعتبارسنجی می‌کند و نوع و مبلغ قبض را استخراج می‌کند.

## نمونه کوتاه

فایل را کنار `vendor/` ذخیره و با PHP اجرا کنید:

```php
<?php
require 'vendor/autoload.php';

use Eram\Abzar\Validation\BillId;

$bill = BillId::from('7748317800142', '1770160');
echo $bill->type()->value, ' (', $bill->type()->persianName(), ")\n";
echo $bill->amount()?->inRials(), "\n";
var_dump(BillId::validatePair('7748317800142', '1770199')->isValid());
```

```text
phone (تلفن ثابت)
17000
bool(false)
```

## نمونه‌های بیشتر

```php
use Eram\Abzar\Validation\BillId;
use Eram\Abzar\Validation\BillType;

$billId = '7748317800142';
$paymentId = '1770160';

// تک‌فیلدی: بسیاری از سیستم‌ها فقط شناسه قبض را ذخیره می‌کنند.
$single = BillId::from($billId);     // paymentId() و amount() برابر null
$r = BillId::validate($billId);
$r->isValid();
$r->detail()?->type;                 // enum BillType؛ paymentId برابر null

// اعتبارسنجی جفت و ساخت شیء مقدار (VO).
$bill = BillId::tryFrom($billId, $paymentId);
if ($bill !== null) {
    $type = $bill->type();           // BillType (WATER, ELECTRIC, GAS, PHONE, MOBILE, TAX, SERVICES, PASSPORT, OTHER)
    $typeString = $type->value;      // 'water' | 'electric' | ...
    $label = $type->persianName();   // 'تلفن ثابت'
    $amount = $bill->amount();       // Amount (17,000 ریال) یا null بدون شناسه پرداخت
}

// بررسی cross-checksum بدون ساخت VO.
BillId::validatePair($billId, $paymentId)->isValid();

// داده آزمایشی: شناسه قبض ۱۳ رقمی و شناسه پرداخت هماهنگ با آن.
$fakeBill    = BillId::fake(BillType::ELECTRIC);
$fakePayment = BillId::fakePaymentId($fakeBill);
```

## الگوریتم

- `bill_id` بین ۶ تا ۱۳ رقم است. رقم آخر رقم کنترل پیمانه ۱۱ روی ارقام قبلی است و رقم یکی‌مانده به آخر نوع قبض را مشخص می‌کند.
- `payment_id` بین ۶ تا ۱۸ رقم است. دو رقم آخر رقم‌های کنترل متقاطع روی `bill_id + payment_prefix` و `bill_id + payment_prefix + first_checksum` هستند و ارقام پیش از ۵ رقم پایانی مبلغ را به هزار ریال نشان می‌دهند.

بردار وزن‌ها `[2, 3, 4, 5, 6, 7]` است که از سمت راست تکرار می‌شود.

## کدهای خطا

| کد | زمان وقوع |
|---|---|
| `BILL_ID.EMPTY` | `bill_id` خالی است |
| `BILL_ID.WRONG_LENGTH` | طول `bill_id` خارج از بازه ۶ تا ۱۳ رقم است |
| `BILL_ID.INVALID_CHECKSUM` | رقم آخر `bill_id` با رقم کنترل پیمانه ۱۱ نمی‌خواند |
| `BILL_ID.PAYMENT_EMPTY` | `payment_id` خالی است (فقط در اعتبارسنجی جفت) |
| `BILL_ID.PAYMENT_WRONG_LENGTH` | طول `payment_id` خارج از بازه ۶ تا ۱۸ رقم است |
| `BILL_ID.PAYMENT_MISMATCH` | رقم‌های کنترل متقاطع `payment_id` با `bill_id` تطابق ندارد |

## تشخیص نوع قبض

رقم یکی‌مانده به آخر در شناسه قبض:

| رقم | نوع (`value`) | نام فارسی (`persianName()`) |
|---|---|---|
| 1 | `water` | آب |
| 2 | `electric` | برق |
| 3 | `gas` | گاز |
| 4 | `phone` | تلفن ثابت |
| 5 | `mobile` | تلفن همراه |
| 6 | `tax` | مالیات |
| 8 | `services` | عوارض شهرداری |
| 9 | `passport` | گذرنامه |
| سایر | `other` | سایر |

## محدودیت‌ها و خطاهای رایج

متدهای `validate($billId)`، `from($billId)` و `tryFrom($billId)` فقط شناسه قبض را بررسی می‌کنند و در این حالت `paymentId()` و `amount()` مقدار `null` دارند. `validatePair()` و `from($billId, $paymentId)` صرفا رقم‌های کنترل متقاطع را می‌سنجند و بدهی فعال، وضعیت پرداخت یا وجود قبض در سازمان صادرکننده را تایید نمی‌کنند. هر دو فیلد را رشته نگه دارید.

مطالب مرتبط: [اعتبارسنجی](validation.md)، [خطاها و هشدارها](error-handling.md)، [کدهای خطا](error-codes.md).
