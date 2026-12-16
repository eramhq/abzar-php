---
title: "پول و واحد ارز (تومان و ریال)"
description: "محاسبات ایمن با ریال صحیح، تقسیم نسبتی و نمایش تومان بدون حذف باقیمانده."
---

# پول و واحد ارز

`Eram\Abzar\Money\Currency` مبلغ‌ها را بین تومان و ریال قالب‌بندی، تبدیل و پارس می‌کند.

## نمونه کوتاه

```php
<?php
require 'vendor/autoload.php';

use Eram\Abzar\Money\{Amount, Currency, Unit};

$price = Amount::fromRials(12_345);
echo Currency::format($price), "\n";
echo $price->toWords(), "\n";
echo $price->inToman(), "\n";
echo $price->times(2)->inRials(), "\n";
echo Currency::format($price, Unit::RIAL), "\n";
echo Currency::parse('۱،۲۳۴.۵ تومان')->inRials(), "\n";
```

```text
۱،۲۳۴.۵ تومان
یک هزار و دویست و سی و چهار تومان و پنج ریال
1234
24690
۱۲،۳۴۵ ریال
12345
```

## نمونه‌های بیشتر

```php
use Eram\Abzar\Money\Amount;
use Eram\Abzar\Money\Currency;
use Eram\Abzar\Money\Unit;

Currency::format(1234);                                    // ۱،۲۳۴ تومان
Currency::format(12340, Unit::RIAL, persianDigits: false); // 12،340 ریال
Currency::format(1000, withUnit: false);                   // ۱،۰۰۰
Currency::convert(1234, Unit::TOMAN, Unit::RIAL);          // 12340

// شیء Amount با واحد درخواستی نمایش داده می‌شود و باقیمانده ریالی حفظ می‌شود.
Currency::format(Amount::fromRials(12_345));               // '۱،۲۳۴.۵ تومان'
Currency::format(Amount::fromToman(50_000), Unit::RIAL);   // '۵۰۰،۰۰۰ ریال'

// تبدیل رشته قالب‌بندی‌شده یا ورودی کاربر به Amount.
Currency::parse('۱۲۰،۰۰۰ تومان')->inRials();              // 1200000
Currency::parse('۱۲۰،۰۰۰', Unit::RIAL)->inRials();        // 120000
```

## گزینه‌ها

| پارامتر | پیش‌فرض | کاربرد |
|---|---|---|
| `amount` | — | `int`، `float`، رشته عددی یا `Amount`. رشته‌ها ابتدا نرمال‌سازی رقم می‌شوند و جداکننده‌های `،` / `٬` / `,` را می‌پذیرند. |
| `unit` | `TOMAN` | `Unit::TOMAN` یا `Unit::RIAL`. |
| `persianDigits` | `true` | تبدیل ارقام خروجی به فارسی (`۰-۹`). |
| `withUnit` | `true` | افزودن نام واحد (`تومان` / `ریال`). |
| `separator` | `'،'` | جداکننده هزارگان. گزینه‌های رایج: `'٬'` یا `','`. |

## تبدیل واحد

`Currency::convert()` تبدیل ×۱۰ و ÷۱۰ بین تومان و ریال را انجام می‌دهد. برای ورودی صحیح، تبدیل ریال به تومان در صورت بخش‌پذیر بودن بر ۱۰ مقدار `int` و در غیر این صورت `float` برمی‌گرداند. تبدیل اسکالر کنترل سرریز یا منفی بودنِ `Amount` را ندارد.

در فارسی واحدهای پول جمع بسته نمی‌شوند (`۱ تومان` و `۱۰۰ تومان`)، بنابراین نیازی به منطق جمع‌سازی نیست.

برای محاسبات و مقایسه‌ها از شیء مقدار `Amount` (`Eram\Abzar\Money\Amount`) استفاده کنید که مبلغ را داخلی به ریال نگه می‌دارد.

## کلاس Amount

`Eram\Abzar\Money\Amount` یک شیء مقدار تغییرناپذیر و غیرمنفی است. واحد داخلی همواره ریال است، سازنده‌ها هم ریال و هم تومان می‌پذیرند و عملیات ریاضی نمونه جدید برمی‌گردانند.

```php
use Eram\Abzar\Money\Amount;

$subtotal = Amount::fromToman(120_000);
$vat      = $subtotal->percentOf(9);                 // 108,000 ریال
$total    = $subtotal->add($vat);                    // 1,308,000 ریال
$qty      = $total->times(3);                        // 3,924,000 ریال

$amounts = [$total, $subtotal];
usort($amounts, fn (Amount $a, Amount $b) => $a->compareTo($b));
```

### نمایش به حروف

`toWords()` مبلغ را برای چک، فاکتور و رسید به حروف فارسی می‌نویسد. پیش‌فرض آن تومان است و باقیمانده ریالی را حذف نمی‌کند:

```php
use Eram\Abzar\Money\Amount;
use Eram\Abzar\Money\Unit;

Amount::fromRials(1_200_000)->toWords();           // 'یکصد و بیست هزار تومان'
Amount::fromRials(1_200_000)->toWords(Unit::RIAL); // 'یک میلیون و دویست هزار ریال'
Amount::fromRials(12_345)->toWords();              // 'یک هزار و دویست و سی و چهار تومان و پنج ریال'
Amount::fromRials(5)->toWords();                   // 'پنج ریال'
Amount::fromRials(0)->toWords();                   // 'صفر تومان'
```

کل بازه `int` را پوشش می‌دهد و هیچ‌گاه استثنا پرتاب نمی‌کند.

### مرجع متدها

| متد | خروجی | توضیح |
|---|---|---|
| `zero()` | `Amount` | مبلغ صفر ریال (`Amount::fromRials(0)`). |
| `fromRials(int $rials)` | `Amount` | برای مقدار منفی `AMOUNT_NEGATIVE` پرتاب می‌کند. |
| `fromToman(int $toman)` | `Amount` | برای منفی `AMOUNT_NEGATIVE` و بالای `PHP_INT_MAX / 10` خطای `AMOUNT_OVERFLOW` می‌دهد. |
| `sum(Amount ...$amounts)` | `Amount` | جمع صفر یا چند مبلغ (ورودی خالی برابر `Amount::zero()`). در سرریز `AMOUNT_OVERFLOW` پرتاب می‌کند. |
| `min(Amount $first, Amount ...$rest)` / `max(...)` | `Amount` | کوچک‌ترین یا بزرگ‌ترین مبلغ. |
| `inRials()` | `int` | مقدار دقیق به ریال. |
| `inToman()` | `int` | اگر بر ۱۰ بخش‌پذیر نباشد باقیمانده ریالی را حذف (truncate) می‌کند. |
| `isZero()` | `bool` | |
| `equals(Amount)` | `bool` | |
| `greaterThan(Amount)` / `lessThan(Amount)` | `bool` | |
| `greaterThanOrEqual(Amount)` / `lessThanOrEqual(Amount)` | `bool` | بررسی آستانه. |
| `compareTo(Amount)` | `int` | `-1` / `0` / `1`؛ مناسب `usort`. |
| `add(Amount)` | `Amount` | در صورت سرریز `PHP_INT_MAX` خطای `AMOUNT_OVERFLOW` پرتاب می‌کند. |
| `subtract(Amount)` | `Amount` | اگر حاصل منفی شود `AMOUNT_NEGATIVE` پرتاب می‌کند. |
| `times(int $qty)` | `Amount` | برای تعداد منفی `AMOUNT_NEGATIVE` و در سرریز `AMOUNT_OVERFLOW` می‌دهد. `times(0)` صفر است. |
| `percentOf(int\|float $pct, int $mode = PHP_ROUND_HALF_EVEN)` | `Amount` | گرد کردن بانکی به‌صورت پیش‌فرض. برای درصد منفی `AMOUNT_NEGATIVE` و در `NAN`/`INF`/سرریز `AMOUNT_OVERFLOW` می‌دهد. |
| `allocate(list<int> $ratios)` | `non-empty-list<Amount>` | تقسیم نسبتی بدون اتلاف حتی یک ریال (`[1, 1, 1]` روی ۱۰۰ ریال ← `[34, 33, 33]`). برای نسبت خالی/منفی/صفر `AMOUNT_INVALID_RATIO` پرتاب می‌کند. |
| `toWords(Unit $unit = Unit::TOMAN)` | `string` | حروف فارسی همراه واحد؛ باقیمانده ریالی به‌صورت `… و N ریال` اضافه می‌شود. |
| `jsonSerialize()` | `array{rials: int}` | `json_encode($amount)` → `{"rials": …}`. |

همه خطاهای `Amount` از نوع `Eram\Abzar\Exception\MoneyException` هستند و با `catch (AbzarException)` قابل دریافت‌اند.

## دقت و اشتباه‌های رایج

`Amount` عدد صحیح ریال ذخیره می‌کند نه کسری از یک ریال. در نمایش تومان، باقیمانده ریالی حفظ می‌شود (`12,345` ریال ← `۱،۲۳۴.۵ تومان`) اما `inToman()` آن را حذف می‌کند؛ برای ذخیره دقیق همیشه از `inRials()` استفاده کنید. برای خواندن ورودی رشته‌ای کاربر از `Currency::parse()` استفاده کنید.

`Currency::format(1234, Unit::RIAL)` عدد اسکالر `1234` را صرفا با برچسب ریال نمایش می‌دهد و از تومان ضرب نمی‌کند؛ در مقابل `Amount` واحد داخلی خود را می‌داند و هنگام نمایش تبدیل انجام می‌دهد.

`percentOf()` با حساب ممیز شناور میانی به نزدیک‌ترین ریال گرد می‌کند و بالاتر از حدود 2^53 ریال ممکن است دقت خود را از دست بدهد. سقف مبالغ وابسته به `PHP_INT_MAX` است.

مطالب مرتبط: [نمایش عدد](formatting.md)، [حروف به عدد](words-to-number.md)، [مدیریت خطا](error-handling.md).
