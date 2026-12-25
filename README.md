# taza-ae/makani (PHP)

Zero-dependency PHP 8+ library converting Dubai 10-digit Makani building entrance numbers to and from WGS 84 coordinates and MGRS Zone 40R references completely offline.

- **Krueger UTM 40N / MGRS 40R projection:** sub-millimetre accuracy on WGS 84.
- **Dubai & Hatta polygons:** resolves the ~100 km overlap between inland Dubai (`CN`) and Hatta (`DN`), returning `ambiguous => true` and both readings in `candidates`.
- **Western & Arabic-Indic digits:** parses `30032 95320`, `٣٠٠٣٢ ٩٥٣٢٠`, `Makani No. 26036-71492`, and `مكاني 26036 71492`.

## Installation

```bash
composer require taza-ae/makani
```

## Usage

```php
<?php
use Taza\Makani\Makani;

$code = Makani::encode(25.1972, 55.2744); // "26132 87899"
$loc  = Makani::decode('30032 95320');    // ['lat' => 25.2646384, 'lon' => 55.3121655, 'mgrs' => '40R CN 30032 95320', ...]

// Hatta ~100 km collision
$ambig = Makani::decode('11054 43089');
var_dump($ambig['ambiguous'], count($ambig['candidates'])); // bool(true), int(2)

// Explicit MGRS resolves Hatta unambiguously
$hatta = Makani::fromMgrs('40R DN 11054 43089');
```

## Open Data & Companion Packages

Maintained by **Taza** (`info@taza.ae`):

- [Taza Open Data Portal](https://taza.ae/open-data/)
- [Taza Dubai Property Map](https://taza.ae/)
- [Canonical Repository & Shared Test Vectors](https://github.com/taza-ae/makani)

## License

MIT — Copyright (c) 2026 Taza (<https://taza.ae/>).
