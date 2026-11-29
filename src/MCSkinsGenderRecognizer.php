<?php

namespace QuadVector;

use GdImage;
use MinecraftSkins\MinecraftSkins;
use InvalidArgumentException;

/**
 * Standalone Minecraft skin gender recognizer. Requires PHP 8+ and the GD extension.
 *
 * Example:
 * $gender = MCSkinsGenderRecognizer::GetInfo('skin.png');
 */
final class MCSkinsGenderRecognizer
{
	// Known hashes of standard Minecraft skins (Steve and Alex in different formats).
	private const DEFAULT_HASHES = [
		'102ad5c05bd761b384a097cb451b92062c6444276027958ae6bd903d42f3fdba',
		'4f9ccc75646188557e6f45426c95ac40a1b55837f3e5aea8f400b160ed1bbfed',
		'c3eabeecac998271cabe6bfed3849174bae336458800db6605676ad04a434d49',
		'5e40188c8f188ff2a95a6a991a312c52dd75beb9dfb2edbacfb5721a6423c37a',
		'72a989d4f049d79f1f46c4ecbd9d944a9196088961e640c7095620a8b4487d7a',
		'258ef918c475ec54d4c5c2a199c9aa560e1b90b4a69889834a0d309aaed23cb9',
		'6106ed9b8e8b55cc2ec3fce12dc632e794ca94acba4cb5cc28b36fad9dad6e20',
		'6dc74c2c396b785476e6c788185c95b25a397780cf18c0435fc03536e7beb70c',
		'8326cdee3be09d416439f802eb1df7d20dd811829b0984f63101d37f38c67b2a',
	];

	private function __construct() {}

	/**
	 * Recognizes the properties of a Minecraft skin.
	 *
	 * @param GdImage|string $skin Path, URL, or image resource.
	 *
	 * @return array
	 */
	public static function GetInfo(GdImage|string $skin): array
	{
		self::ValidateSkin($skin);
		$image = $skin instanceof GdImage ? $skin : @imagecreatefrompng($skin);
		if ($image === false) {
			throw new InvalidArgumentException('Unable to load skin PNG image.');
		}

		return [
			'format' => self::GetSkinFormat($image), // Skin format (e.g. classic, slim).
			'model' => self::GetSkinModel($image), // Skin model (e.g. classic, slim).
			'is_default' => self::IsDefaultSkin($image), // Whether the skin is a default skin.
			'gender' => self::PredictGender($image), // Skin gender (male, female, unknown).
			'width' => imagesx($image), // Skin width in pixels.
			'height' => imagesy($image), // Skin height in pixels.
		];
	}

	/**
	 * Checks the SHA-256 hash of the skin file against known hashes.
	 *
	 * @param GdImage|string $skin Path, URL, or image resource.
	 *
	 * @return bool
	 */
	public static function IsDefaultSkin(GdImage|string $skin): bool
	{
		self::ValidateSkin($skin);

		return in_array(self::GetSkinHash($skin), self::DEFAULT_HASHES, true);
	}

	/**
	 * Gets the SHA-256 hash of a PNG file or an image encoded as PNG.
	 *
	 * @param GdImage|string $skin Path, URL, or image resource.
	 *
	 * @return string Skin SHA-256 hash.
	 */
	public static function GetSkinHash(GdImage|string $skin): string
	{
		if (is_string($skin)) {
			$skin = @imagecreatefrompng($skin);
			if ($skin === false) {
				throw new InvalidArgumentException('Unable to load skin PNG image.');
			}
		}

		ob_start();
		try {
			imagepng($skin);

			return hash('sha256', (string) ob_get_contents());
		} finally {
			ob_end_clean();
		}
	}

	/**
	 * Gets the SHA-256 hash of the skin's head region.
	 *
	 * @param GdImage|string $skin Path, URL, or image resource.
	 *
	 * @return string
	 */
	public static function GetHeadHash(GdImage|string $skin): string
	{
		self::ValidateSkin($skin);
		if (is_string($skin)) {
			$skin = @imagecreatefrompng($skin);
			if ($skin === false) {
				throw new InvalidArgumentException('Unable to load skin PNG image.');
			}
		}

		$head = imagecrop($skin, [
			'x' => 8,
			'y' => 8,
			'width' => 8,
			'height' => 8,
		]);
		if ($head === false) {
			throw new InvalidArgumentException('Unable to crop skin head image.');
		}

		imagesavealpha($head, true);
		$opaqueHead = imagecreatetruecolor(8, 8);
		imagecopy($opaqueHead, $head, 0, 0, 0, 0, 8, 8);

		return self::GetSkinHash($opaqueHead);
	}

	/**
	 * Validates a Minecraft skin image resource.
	 * Throws InvalidArgumentException if the skin is invalid.
	 *
	 * @throws InvalidArgumentException
	 *
	 * @param GdImage|string $skin Image resource, local path, or URL.
	 *
	 * @return void
	 */
	private static function ValidateSkin(GdImage|string $skin): void
	{
		if (is_string($skin)) {
			if ($skin === '') {
				throw new InvalidArgumentException('Skin image resource is empty.');
			}

			$imageInfo = @getimagesize($skin);
			if ($imageInfo === false || $imageInfo[2] !== IMAGETYPE_PNG) {
				throw new InvalidArgumentException('Unable to load skin PNG image.');
			}

			$width = $imageInfo[0];
			$height = $imageInfo[1];
		} else {
			$width = imagesx($skin);
			$height = imagesy($skin);
		}

		if ($width !== 64 || ! in_array($height, [32, 64], true)) {
			throw new InvalidArgumentException('Expected a 64x32 or 64x64 skin.');
		}
	}

	/**
	 * Gets the skin format: legacy (old) or modern (1.8+).
	 *
	 * @param GdImage|string $ImageSkin Minecraft skin image or PNG path.
	 *
	 * @return string Skin format: 'old' or '1.8+'.
	 */
	public static function GetSkinFormat(GdImage|string $ImageSkin): string
	{
		self::ValidateSkin($ImageSkin);
		$ImageSkin = self::LoadImage($ImageSkin);

		return imagesy($ImageSkin) === imagesx($ImageSkin) ? '1.8+' : 'old';
	}

	/**
	 * Gets the skin model: Steve or Alex.
	 *
	 * @param GdImage|string $ImageSkin Minecraft skin image or PNG path.
	 *
	 * @return string Canonical model name: 'Steve' or 'Alex'.
	 */
	public static function GetSkinModel(GdImage|string $ImageSkin): string
	{
		$ImageSkin = self::LoadImage($ImageSkin);
		if (self::GetSkinFormat($ImageSkin) === 'old') {
			return 'Steve';
		}

		// Coordinates of transparent arm regions for modern slim skins.
		$padding = [
			[54, 20, 2, 12],
			[46, 52, 2, 12],
		];

		foreach (
			$padding as [
				$x,
				$y,
				$width,
				$height,
			]
		) {
			if (! self::IsTransparentRegion($ImageSkin, $x, $y, $width, $height)) {
				return 'Steve';
			}
		}
		$hasRightArm = ! self::IsTransparentRegion($ImageSkin, 44, 20, 3, 12);
		$hasLeftArm = ! self::IsTransparentRegion($ImageSkin, 36, 52, 3, 12);

		return $hasRightArm && $hasLeftArm ? 'Alex' : 'Steve';
	}

	/**
	 * Loads a Minecraft skin image from a file path or returns the given image resource.
	 *
	 * @param GdImage|string $skin
	 *
	 * @return GdImage
	 */
	private static function LoadImage(GdImage|string $skin): GdImage
	{
		if ($skin instanceof GdImage) {
			return $skin;
		}

		$image = @imagecreatefrompng($skin);
		if ($image === false) {
			throw new InvalidArgumentException('Unable to load skin PNG image.');
		}

		return $image;
	}

	/**
	 * Predicts the skin's gender based on its head.
	 * Returns 'male', 'female', or 'unknown' if the head is fully transparent.
	 *
	 * @param GdImage|string $SkinResource Minecraft skin image or PNG path.
	 *
	 * @return string Skin gender.
	 */
	private static function PredictGender(GdImage|string $SkinResource): string
	{
		self::ValidateSkin($SkinResource);
		$SkinResource = self::LoadImage($SkinResource);
		if (
			self::IsTransparentRegion($SkinResource, 8, 8, 8, 8)
			&& self::IsTransparentRegion($SkinResource, 40, 8, 8, 8)
		) {
			return 'unknown';
		}
		$features = self::GetFeatures($SkinResource);

		// Bit order: hair, longHair, bigEyes, mouth, pinkFace, facialHair.
		$genderData = [
			'000000' => 'female',
			'000001' => 'male',
			'000010' => 'female',
			'000011' => 'male',
			'000100' => 'male',
			'000101' => 'male',
			'000110' => 'female',
			'000111' => 'male',
			'001000' => 'male',
			'001001' => 'male',
			'001010' => 'female',
			'001011' => 'male',
			'001100' => 'male',
			'001101' => 'male',
			'001110' => 'female',
			'001111' => 'male',
			'010000' => 'male',
			'010001' => 'male',
			'010010' => 'female',
			'010011' => 'male',
			'010100' => 'male',
			'010101' => 'male',
			'010110' => 'female',
			'010111' => 'male',
			'011000' => 'female',
			'011001' => 'male',
			'011010' => 'female',
			'011011' => 'male',
			'011100' => 'male',
			'011101' => 'male',
			'011110' => 'female',
			'011111' => 'male',
			'100000' => 'male',
			'100001' => 'male',
			'100010' => 'female',
			'100011' => 'male',
			'100100' => 'male',
			'100101' => 'male',
			'100110' => 'female',
			'100111' => 'male',
			'101000' => 'male',
			'101001' => 'male',
			'101010' => 'female',
			'101011' => 'male',
			'101100' => 'male',
			'101101' => 'male',
			'101110' => 'female',
			'101111' => 'male',
			'110000' => 'male',
			'110001' => 'male',
			'110010' => 'female',
			'110011' => 'male',
			'110100' => 'male',
			'110101' => 'male',
			'110110' => 'female',
			'110111' => 'male',
			'111000' => 'female',
			'111001' => 'male',
			'111010' => 'female',
			'111011' => 'male',
			'111100' => 'male',
			'111101' => 'male',
			'111110' => 'female',
			'111111' => 'male',
		];
		$stroke = implode('', array_map(static function (bool $value): string {
			return $value ? '1' : '0';
		}, $features));

		return isset($genderData[$stroke]) ? $genderData[$stroke] : 'unknown';
	}

	/**
	 * Checks whether the specified skin region is transparent (all pixels have an alpha value of 127).
	 *
	 * @param GdImage|string $skin Minecraft skin image or PNG path.
	 * @param int $x X-coordinate of the region's top-left corner.
	 * @param int $y Y-coordinate of the region's top-left corner.
	 * @param int $width Region width.
	 * @param int $height Region height.
	 *
	 * @return bool
	 */
	private static function IsTransparentRegion(GdImage|string $skin, int $x, int $y, int $width, int $height): bool
	{
		$skin = self::LoadImage($skin);
		for ($row = $y; $row < $y + $height; $row++) {
			for ($column = $x; $column < $x + $width; $column++) {
				$color = imagecolorsforindex($skin, imagecolorat($skin, $column, $row));
				if ($color['alpha'] < 127) {
					return false;
				}
			}
		}

		return true;
	}

	/**
	 * Analyzes the specified skin head pixels and returns the number of black pixels.
	 *
	 * @param list<array{int,int}> $pixels List of pixel coordinates to analyze.
	 * @param GdImage|string $SkinHeadResource Minecraft skin head image or PNG path.
	 *
	 * @return int Number of black pixels at the specified coordinates.
	 */
	private static function AnalyzePixels(GdImage|string $SkinHeadResource, array $pixels = []): int
	{
		$SkinHeadResource = self::LoadImage($SkinHeadResource);
		// Validate the skin head dimensions.
		if (imagesx($SkinHeadResource) !== 8 || imagesy($SkinHeadResource) !== 8 || count($pixels) > 64) {
			throw new InvalidArgumentException('Skin head size must be 8x8 pixels.');
		}
		$result = 0;

		// Process the head pixels.
		foreach ($pixels as [$x, $y]) {
			if ($x < 0 || $x > 7 || $y < 0 || $y > 7) {
				throw new InvalidArgumentException('Head pixel coordinates must be in the range 0..7.'); // Validate the head pixel coordinates.
			}
			$color = imagecolorsforindex($SkinHeadResource, imagecolorat($SkinHeadResource, $x, $y));
			if ($color['red'] === 0 && $color['green'] === 0 && $color['blue'] === 0) {
				$result++;
			}
		}

		return $result;
	}

	/**
	 * Checks whether the skin head has hair.
	 *
	 * @param GdImage|string $SkinHeadResource Minecraft skin head image or PNG path.
	 *
	 * @return bool True if the skin head has hair; otherwise, false.
	 */
	private static function DoesSkinHeadHasHair(GdImage|string $SkinHeadResource): bool
	{
		return self::AnalyzePixels(
			$SkinHeadResource,
			[
				[0, 0],
				[1, 0],
				[2, 0],
				[3, 0],
				[4, 0],
				[5, 0],
				[6, 0],
				[7, 0],
				[0, 1],
				[0, 2],
				[0, 3],
				[0, 4],
				[0, 5],
				[7, 1],
				[7, 2],
				[7, 3],
				[7, 4],
				[7, 5],
			],
		) > 2;
	}

	/**
	 * Checks whether the skin head has a mouth.
	 *
	 * @param GdImage|string $SkinHeadResource Minecraft skin head image or PNG path.
	 *
	 * @return bool True if the skin head has a mouth; otherwise, false.
	 */
	private static function DoesSkinHeadHasMouth(GdImage|string $SkinHeadResource): bool
	{
		return self::AnalyzePixels($SkinHeadResource, [
			[3, 5],
			[6, 6],
			[4, 6],
			[5, 5],
		]) >= 2;
	}

	/**
	 * Checks whether the lower face has a stubble-like pattern.
	 *
	 * @param GdImage|string $SkinHeadResource Minecraft skin head image or PNG path.
	 *
	 * @return bool True if dark pixels form facial hair; otherwise, false.
	 */
	private static function DoesSkinHeadHasFacialHair(GdImage|string $SkinHeadResource): bool
	{
		return self::AnalyzePixels($SkinHeadResource, [
			[1, 6],
			[2, 6],
			[3, 6],
			[4, 6],
			[5, 6],
			[6, 6],
			[1, 7],
			[2, 7],
			[3, 7],
			[4, 7],
			[5, 7],
			[6, 7],
		]) >= 6;
	}

	/**
	 * Checks for a pink detail around the center of the face.
	 *
	 * @param GdImage|string $SkinHeadResource Minecraft skin head image or PNG path.
	 *
	 * @return bool
	 */
	private static function DoesSkinHeadHasPinkFace(GdImage|string $SkinHeadResource): bool
	{
		$SkinHeadResource = self::LoadImage($SkinHeadResource);
		$pinkPixels = 0;
		foreach ([[3, 6], [4, 6]] as [$x, $y]) {
			$color = imagecolorsforindex($SkinHeadResource, imagecolorat($SkinHeadResource, $x, $y));
			if (
				$color['red'] >= 150
				&& $color['red'] > $color['green'] * 1.08
				&& $color['blue'] >= $color['green'] * 0.9
			) {
				$pinkPixels++;
			}
		}

		return $pinkPixels === 2;
	}

	/**
	 * Checks whether the skin head has long hair (a feature of female skins).
	 *
	 * @param GdImage|string $SkinHeadResource Minecraft skin head image or PNG path.
	 *
	 * @return bool True if the skin head has long hair; otherwise, false.
	 */
	private static function DoesSkinHeadHasLongHair(GdImage|string $SkinHeadResource): bool
	{
		return self::AnalyzePixels($SkinHeadResource, [
			[0, 5],
			[7, 5],
			[0, 7],
			[7, 7],
		]) >= 2;
	}

	/**
	 * Checks whether the skin head has large eyes (a feature of female skins).
	 *
	 * @param GdImage|string $SkinHeadResource Minecraft skin head image or PNG path.
	 *
	 * @return bool True if the skin head has large eyes; otherwise, false.
	 */
	private static function DoesSkinHeadHasBigEyes(GdImage|string $SkinHeadResource): bool
	{
		return self::AnalyzePixels($SkinHeadResource, [
			[1, 4],
			[2, 4],
			[5, 5],
			[5, 4],
			[6, 4],
		]) >= 4;
	}

	/**
	 * Extracts the head from a full Minecraft skin image.
	 *
	 * @param GdImage|string $SkinResource Full Minecraft skin image or PNG path.
	 * @param bool $binary Whether to convert the image to binary (black and white).
	 *
	 * @return GdImage
	 */
	private static function GetSkinHead(GdImage|string $SkinResource, bool $binary = false): GdImage
	{
		self::ValidateSkin($SkinResource);
		$SkinResource = self::LoadImage($SkinResource);

		/** @var GdImage $head */
		$head = MinecraftSkins::head($SkinResource);

		// Convert the head image to binary (black and white) when the $binary flag is set.
		if ($binary) {
			for ($y = 0; $y < imagesy($head); $y++) {
				for ($x = 0; $x < imagesx($head); $x++) {
					$rgb = imagecolorsforindex($head, imagecolorat($head, $x, $y));
					$gray = round(($rgb['red'] + $rgb['green'] + $rgb['blue']) / 3) > 0x99 ? 255 : 0; // Convert the color to grayscale and apply a binary threshold.
					imagesetpixel($head, $x, $y, imagecolorallocate($head, $gray, $gray, $gray));
				}
			}
		}
		return $head;
	}

	/**
	 * Extracts Minecraft skin features from a full skin image.
	 *
	 * @param GdImage|string $SkinResource Full Minecraft skin image or PNG path.
	 *
	 * @return array Associative array of six skin features.
	 */
	private static function GetFeatures(GdImage|string $SkinResource): array
	{
		$SkinResource = self::LoadImage($SkinResource);
		$head = self::GetSkinHead($SkinResource);
		$binaryHead = self::GetSkinHead($SkinResource, true);

		return [
			'hair' => self::DoesSkinHeadHasHair($binaryHead), // Checks whether the skin head has hair.
			'longHair' => self::DoesSkinHeadHasLongHair($binaryHead), // Checks whether the skin head has long hair.
			'bigEyes' => self::DoesSkinHeadHasBigEyes($binaryHead), // Checks whether the skin head has large eyes.
			'mouth' => self::DoesSkinHeadHasMouth($binaryHead), // Checks whether the skin head has a mouth.
			'pinkFace' => self::DoesSkinHeadHasPinkFace($head), // Checks for a pink facial detail.
			'facialHair' => self::DoesSkinHeadHasFacialHair($binaryHead), // Checks for stubble or a beard.
		];
	}
}
