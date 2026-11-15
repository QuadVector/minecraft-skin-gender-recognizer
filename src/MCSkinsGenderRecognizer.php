<?php

namespace QuadVector;

use GdImage;
use \MinecraftSkins\MinecraftSkins;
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
		'c8d78144f653a903d5b4118b94bd808c5522edc300bca3b674a2ffbb3a388dfd',
		'c640cf232ad66e4686a229653c20a9fae3f01e8dc666b2d85db8ee3b6f9dfc5d',
		'29a7b004d795ca97f2833030ead9fbd14290e34f6c96e71e592b95d6d37f00d1',
		'86312cb1215f9bf7a734e66791460581764ee12a6b790a5bd27da716d953bb40',
		'31f477eb1a7beee631c2ca64d06f8f68fa93a3386d04452ab27f43acdf1b60cb',
	];

	private function __construct() {}

	/**
	 * Recognizes the properties of a Minecraft skin.
	 *
	 * @param string $skinPath Path or URL to a Minecraft skin PNG image.
	 *
	 * @return array
	 */
	public static function GetInfo(string $skinPath): array
	{
		$image = null;

		if (!empty($skinPath)) {
			$image = @imagecreatefrompng($skinPath);
		}

		if ($image === false) {
			throw new InvalidArgumentException('Unable to load skin PNG image.');
		}

		return [
			'format' => self::GetSkinFormat($image), // Skin format (e.g. classic, slim).
			'model' => self::GetSkinModel($image), // Skin model (e.g. classic, slim).
			'is_default' => self::IsDefaultSkin($skinPath), // Whether the skin is a default skin.
			'gender' => self::PredictGender($image), // Skin gender (male, female, unknown).
			'width' => imagesx($image), // Skin width in pixels.
			'height' => imagesy($image), // Skin height in pixels.
		];
	}

	/**
	 * Gets the skin format: legacy (old) or modern (1.8+).
	 *
	 * @param GdImage|null $ImageSkin Minecraft skin image resource.
	 *
	 * @return string Skin format: 'old' or '1.8+'.
	 */
	private static function GetSkinFormat(?GdImage $ImageSkin = null): string
	{
		self::ValidateSkin($ImageSkin);

		return imagesy($ImageSkin) === imagesx($ImageSkin) ? '1.8+' : 'old';
	}

	/**
	 * Gets the skin model: Steve or Alex.
	 *
	 * @param GdImage|null $ImageSkin Minecraft skin image resource.
	 *
	 * @return string Canonical model name: 'Steve' or 'Alex'.
	 */
	private static function GetSkinModel(?GdImage $ImageSkin = null): string
	{
		if (self::GetSkinFormat($ImageSkin) === 'old') {
			return 'Steve';
		}

		// Coordinates of transparent arm regions for modern slim skins.
		$padding = [
			[54, 20, 2, 12],
			[46, 52, 2, 12]
		];

		foreach (
			$padding as [
				$x,
				$y,
				$width,
				$height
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
	 * Checks the SHA-256 hash of the skin file against known hashes.
	 *
	 * @param string $skinPath Path or URL to a Minecraft skin PNG image.
	 * @param list<string> $knownHashes List of known hashes to check.
	 *
	 * @return bool
	 */
	private static function IsDefaultSkin(string $skinPath, array $knownHashes = []): bool
	{
		$knownHashes = array_map('mb_strtolower', [...self::DEFAULT_HASHES, ...$knownHashes]);

		return in_array(self::GetSkinHash($skinPath), $knownHashes, true);
	}

	/**
	 * Gets the SHA-256 hash of the skin file.
	 *
	 * @param string $skinPath Path or URL to a Minecraft skin PNG image.
	 *
	 * @return string Skin SHA-256 hash.
	 */
	private static function GetSkinHash(string $skinPath): string
	{
		$hash = @hash_file('sha256', $skinPath);
		if ($hash === false) {
			throw new InvalidArgumentException('Unable to hash skin PNG image.');
		}

		return $hash;
	}

	/**
	 * Predicts the skin's gender based on its head.
	 * Returns 'male', 'female', or 'unknown' if the head is fully transparent.
	 *
	 * @param ?GdImage $SkinResource Minecraft skin image resource.
	 *
	 * @return string Skin gender.
	 */
	private static function PredictGender(?GdImage $SkinResource = null): string
	{
		self::ValidateSkin($SkinResource);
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
		$stroke = implode('', array_map(static fn(bool $value): string => $value ? '1' : '0', $features));

		return isset($genderData[$stroke]) ? $genderData[$stroke] : 'unknown';
	}

	/**
	 * Validates a Minecraft skin image resource.
	 * Throws InvalidArgumentException if the skin is invalid.
	 *
	 * @throws InvalidArgumentException
	 *
	 * @param GdImage|null $skin Minecraft skin image resource.
	 *
	 * @return void
	 */
	private static function ValidateSkin(?GdImage $skin): void
	{
		if ($skin === null) {
			throw new InvalidArgumentException('Skin image resource is empty.');
		}
		if (imagesx($skin) !== 64 || ! in_array(imagesy($skin), [32, 64], true)) {
			throw new InvalidArgumentException('Expected a 64x32 or 64x64 skin.');
		}
	}

	/**
	 * Checks whether the specified skin region is transparent (all pixels have an alpha value of 127).
	 *
	 * @param GdImage $skin Minecraft skin image resource.
	 * @param int $x X-coordinate of the region's top-left corner.
	 * @param int $y Y-coordinate of the region's top-left corner.
	 * @param int $width Region width.
	 * @param int $height Region height.
	 *
	 * @return bool
	 */
	private static function IsTransparentRegion(GdImage $skin, int $x, int $y, int $width, int $height): bool
	{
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
	 * @param GdImage $SkinHeadResource Minecraft skin head image resource.
	 *
	 * @return int Number of black pixels at the specified coordinates.
	 */
	private static function AnalyzePixels(GdImage $SkinHeadResource, array $pixels = []): int
	{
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
	 * @param GdImage $SkinHeadResource Minecraft skin head image resource.
	 *
	 * @return bool True if the skin head has hair; otherwise, false.
	 */
	private static function DoesSkinHeadHasHair(GdImage $SkinHeadResource): bool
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
				[7, 5]
			]
		) > 2;
	}

	/**
	 * Checks whether the skin head has a mouth.
	 *
	 * @param GdImage $SkinHeadResource Minecraft skin head image resource.
	 *
	 * @return bool True if the skin head has a mouth; otherwise, false.
	 */
	private static function DoesSkinHeadHasMouth(GdImage $SkinHeadResource): bool
	{
		return self::AnalyzePixels($SkinHeadResource, [
			[3, 5],
			[6, 6],
			[4, 6],
			[5, 5]
		]) >= 2;
	}

	/**
	 * Checks whether the lower face has a stubble-like pattern.
	 *
	 * @param GdImage $SkinHeadResource Minecraft skin head image resource.
	 *
	 * @return bool True if dark pixels form facial hair; otherwise, false.
	 */
	private static function DoesSkinHeadHasFacialHair(GdImage $SkinHeadResource): bool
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
	 * @param GdImage $SkinHeadResource Minecraft skin head image resource.
	 *
	 * @return bool
	 */
	private static function DoesSkinHeadHasPinkFace(GdImage $SkinHeadResource): bool
	{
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
	 * @param GdImage $SkinHeadResource Minecraft skin head image resource.
	 *
	 * @return bool True if the skin head has long hair; otherwise, false.
	 */
	private static function DoesSkinHeadHasLongHair(GdImage $SkinHeadResource): bool
	{
		return self::AnalyzePixels($SkinHeadResource, [
			[0, 5],
			[7, 5],
			[0, 7],
			[7, 7]
		]) >= 2;
	}

	/**
	 * Checks whether the skin head has large eyes (a feature of female skins).
	 *
	 * @param GdImage $SkinHeadResource Minecraft skin head image resource.
	 *
	 * @return bool True if the skin head has large eyes; otherwise, false.
	 */
	private static function DoesSkinHeadHasBigEyes(GdImage $SkinHeadResource): bool
	{
		return self::AnalyzePixels($SkinHeadResource, [
			[1, 4],
			[2, 4],
			[5, 5],
			[5, 4],
			[6, 4]
		]) >= 4;
	}

	/**
	 * Extracts the head from a full Minecraft skin image.
	 *
	 * @param GdImage $SkinResource Full Minecraft skin image resource.
	 * @param bool $binary Whether to convert the image to binary (black and white).
	 *
	 * @return GdImage
	 */
	private static function GetSkinHead(GdImage $SkinResource, bool $binary = false): GdImage
	{
		self::ValidateSkin($SkinResource);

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
	 * @param GdImage $SkinResource Full Minecraft skin image resource.
	 *
	 * @return array Associative array of six skin features.
	 */
	private static function GetFeatures(GdImage $SkinResource): array
	{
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
