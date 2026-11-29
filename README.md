# MCSkinsGenderRecognizer

A PHP library for analyzing Minecraft skins, recognizing gender, and generating skin and head hashes. Requires PHP 8+ and the GD extension.

## Usage

Include the Composer autoloader and import the class. Methods accept a PNG path (or URL, if enabled in PHP) or a `GdImage`. Skin analysis methods expect a Minecraft skin sized `64x32` or `64x64`.

```php
require_once 'vendor/autoload.php';

use QuadVector\MCSkinsGenderRecognizer;
```

### Passing a GD image

In PHP 8+, `imagecreatefrompng()` returns a `GdImage` object. You can pass it directly to the public methods instead of passing a file path. The methods accept `string|GdImage` (not a `GdResource` type).

```php
$skinImage = imagecreatefrompng('skin.png');
if ($skinImage === false) {
	throw new RuntimeException('Unable to load skin.png');
}

$info = MCSkinsGenderRecognizer::GetInfo($skinImage);
$skinHash = MCSkinsGenderRecognizer::GetSkinHash($skinImage);
$headHash = MCSkinsGenderRecognizer::GetHeadHash($skinImage);
$format = MCSkinsGenderRecognizer::GetSkinFormat($skinImage);
$model = MCSkinsGenderRecognizer::GetSkinModel($skinImage);
$isDefault = MCSkinsGenderRecognizer::IsDefaultSkin($skinImage);

imagedestroy($skinImage);
```

## Public methods

### GetInfo()

Returns information about a Minecraft skin: `format` (`old` or `1.8+`), `model` (`Steve` or `Alex`), `is_default` (`bool`), `gender` (`male`, `female`, or `unknown`), `width`, and `height`. Gender is a visual heuristic, not verified player information.

```php
$info = MCSkinsGenderRecognizer::GetInfo('skin.png');

print_r($info);
```

### GetSkinHash()

Returns the SHA-256 hash of a skin image encoded as PNG.

```php
$hash = MCSkinsGenderRecognizer::GetSkinHash('skin.png');

echo $hash;
```

### GetHeadHash()

Returns the hash of the front 8x8 face region of a Minecraft skin's head, without the outer layer. It accepts a PNG path or a GD image; this example uses GD directly.

```php
$skin = imagecreatefrompng('skin.png');
$hash = MCSkinsGenderRecognizer::GetHeadHash($skin);

echo $hash;
```

### GetSkinFormat() and GetSkinModel()

`GetSkinFormat()` returns `old` or `1.8+`; `GetSkinModel()` returns `Steve` or `Alex`.

```php
$format = MCSkinsGenderRecognizer::GetSkinFormat('skin.png');
$model = MCSkinsGenderRecognizer::GetSkinModel('skin.png');
```

### IsDefaultSkin()

Checks whether the skin matches one of the known default-skin hashes.

```php
$isDefault = MCSkinsGenderRecognizer::IsDefaultSkin('skin.png');
```

## Complete example

```php
<?php

require_once 'vendor/autoload.php';

use QuadVector\MCSkinsGenderRecognizer;

$path = 'skin.png';

print_r(MCSkinsGenderRecognizer::GetInfo($path));
echo MCSkinsGenderRecognizer::GetSkinHash($path);
```