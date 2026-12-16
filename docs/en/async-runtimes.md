---
title: "Long-running PHP workers"
description: "Use Abzar in persistent workers without storing request data in library state."
---

# Long-running PHP workers

Abzar's PHP code uses bundled data and synchronous computation. Its static caches contain source-derived lookup tables, word maps, or default normalizers. There is no public global configuration setter or cache of request input.

```php
<?php
require 'vendor/autoload.php';

use Eram\Abzar\Validation\PhoneNumber;

foreach (['09121234567', 'invalid', '02188887777'] as $input) {
    echo PhoneNumber::tryFrom($input)?->value() ?? 'invalid';
    echo "\n";
}
```

```text
09121234567
invalid
02188887777
```

## Process-wide static caches

Abzar holds only immutable, source-derived caches in function-scoped `static` variables — never user or request data:

- `DataSources::load()` — lazy-loaded bundled lookup tables (`NationalIdCityCodes`, `CardBanks`, `IbanBanks`, `PhoneOperators`, `PhoneAreaCodes`, `PlateCodes`, `PlateLetters`).
- `WordsToNumber::lookup()` — static Persian number-word dictionary.
- `KeyboardFixer::faToEn()` — reversed ISIRI 9147 layout map.
- `Slug::defaultNormalizer()` — default `CharNormalizer` instance.
- `PersianLookup::fromPersian()` / `normalizeInput()` — per-enum lookup index (`Bank`, `Operator`, `Province`) and shared default `CharNormalizer`.
- `PlateNumber::normalizeLetter()` — default `CharNormalizer` for folding Arabic `ي`/`ك` plate letters.
- `Currency::parse()` — default `CharNormalizer` for normalizing input currency labels.

## Integration limits

For ordinary sequential jobs in Octane or RoadRunner, the current implementation needs no Abzar-specific reset hook. Create or pass configured normalizers explicitly. `CharNormalizer` is final and cannot be subclassed.

Swoole and ReactPHP callers should treat these calls as synchronous CPU work: there is no promise or asynchronous I/O API. Large text processing still occupies the worker. This source review is not a blanket thread-safety guarantee or a tested runtime support matrix. Manage your application's retained references, native extension objects and worker lifecycle according to its runtime.

Related: [framework integration](framework-integration.md), [Persian text](persian-text.md), [stability](api-stability.md).
