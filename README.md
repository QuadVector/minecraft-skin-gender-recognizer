# MCSkinsGenderRecognizer

A PHP library for analyzing Minecraft skins, recognizing gender, and generating skin and head hashes.

## Usage

Include the Composer autoloader and import the class:

```php
require_once 'vendor/autoload.php';

use QuadVector\MCSkinsGenderRecognizer;
```

## Public methods

### GetInfo()

Returns information about a Minecraft skin.

```php
$info = MCSkinsGenderRecognizer::GetInfo('skin.png');

print_r($info);
```

### GetSkinHash()

Returns the hash of a Minecraft skin texture.

```php
$hash = MCSkinsGenderRecognizer::GetSkinHash('skin.png');

echo $hash;
```

### GetHeadHash()

Returns the hash of the front face of a Minecraft skin's head, without the outer layer.

```php
$skin = imagecreatefrompng('skin.png');
$hash = MCSkinsGenderRecognizer::GetHeadHash($skin);

echo $hash;
```

This example requires the PHP GD extension.

## Complete example

```php
<?php

require_once 'vendor/autoload.php';

use QuadVector\MCSkinsGenderRecognizer;

$path = 'skin.png';

print_r(MCSkinsGenderRecognizer::GetInfo($path));
echo MCSkinsGenderRecognizer::GetSkinHash($path);
```
