<?php

namespace QuadVector;

use GdImage;
use \MinecraftSkins\MinecraftSkins;
use InvalidArgumentException;

/**
 * Автономный распознаватель гендера у скинов Minecraft. Требуются PHP 8+ и расширение GD.
 *
 * Пример:
 * $gender = MCSkinsGenderRecognizer::GetInfo('skin.png');
 */
final class MCSkinsGenderRecognizer
{
	// Список известных хешей стандартных скинов Minecraft. (Стив и Алекс в разных форматах)
	private const DEFAULT_HASHES = [
		'4aafb929c3c307a2fe1de8f75c0749a179e7e887af19a36d51057240d38dfad8',
		'c3eabeecac998271cabe6bfed3849174bae336458800db6605676ad04a434d49',
		'a5310e1cae2eb50d4d00daaf45994cc6fe4189a318ad714b333374f596a19474',
		'258ef918c475ec54d4c5c2a199c9aa560e1b90b4a69889834a0d309aaed23cb9',
		'6106ed9b8e8b55cc2ec3fce12dc632e794ca94acba4cb5cc28b36fad9dad6e20',
		'160c67a573daa171fb5ddb9980fd5959df77e90557e90612fa8b220fcb0bcdd4',
		'72a989d4f049d79f1f46c4ecbd9d944a9196088961e640c7095620a8b4487d7a',
	];

	private function __construct() {}

	/**
	 * Распознает характеристики скина Minecraft.
	 *
	 * @param string $skin Путь или ссылка на PNG-изображение скина Minecraft.
	 *
	 * @return array
	 */
	public static function GetInfo(string $skin): array
	{
		$image = $skin !== '' ? @imagecreatefrompng($skin) : false;
		if ($image === false) {
			throw new InvalidArgumentException('Unable to load skin PNG image.');
		}
		$skin = $image;

		return [
			'format' => self::GetSkinFormat($skin), // формат скина (например, classic, slim)
			'model' => self::GetSkinModel($skin), // модель скина (например, classic, slim)
			'is_default' => self::IsDefaultSkin($skin), // является ли скин стандартным (default)
			'gender' => self::PredictGender($skin), // гендер скина (male, female, unknown)
			'width' => imagesx($skin), // ширина скина в пикселях
			'height' => imagesy($skin), // высота скина в пикселях
		];
	}

	/**
	 * Получает формат скина: устаревший (old) или современный (1.8+).
	 *
	 * @param GdImage|null $ImageSkin Ресурс изображения скина Minecraft.
	 *
	 * @return string Формат скина: 'old' или '1.8+'.
	 */
	private static function GetSkinFormat(?GdImage $ImageSkin = null): string
	{
		self::ValidateSkin($ImageSkin);

		return imagesy($ImageSkin) === imagesx($ImageSkin) ? '1.8+' : 'old';
	}

	/**
	 * Получает модель скина: Steve или Alex.
	 *
	 * @param GdImage|null $ImageSkin Ресурс изображения скина Minecraft.
	 *
	 * @return string Каноническое имя модели: 'Steve' или 'Alex'.
	 */
	private static function GetSkinModel(?GdImage $ImageSkin = null): string
	{
		if (self::GetSkinFormat($ImageSkin) === 'old') {
			return 'Steve';
		}

		// Координаты прозрачных областей рук для современных скинов slim.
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
	 * Проверяет SHA-256 PNG-представления скина по списку известных хешей.
	 *
	 * @param ?GdImage $ImageSkin Ресурс изображения скина Minecraft.
	 * @param list<string> $knownHashes Список известных хешей для проверки.
	 *
	 * @return bool
	 */
	private static function IsDefaultSkin(?GdImage $ImageSkin = null, array $knownHashes = []): bool
	{
		self::ValidateSkin($ImageSkin);
		$knownHashes = array_map('strtolower', [...self::DEFAULT_HASHES, ...$knownHashes]);

		return in_array(self::GetSkinHash($ImageSkin), $knownHashes, true);
	}

	/**
	 * Получает SHA-256 PNG-представления скина, сформированного GD.
	 *
	 * @param ?GdImage $ImageSkin Ресурс изображения скина Minecraft.
	 *
	 * @return string SHA-256 хеш скина.
	 */
	private static function GetSkinHash(?GdImage $ImageSkin = null): string
	{
		self::ValidateSkin($ImageSkin);
		ob_start();
		try {
			// Создаем непрозрачное изображение для корректного хеширования PNG без альфа-канала.
			$width = imagesx($ImageSkin);
			$height = imagesy($ImageSkin);
			$opaque = imagecreatetruecolor($width, $height);
			imagecopy($opaque, $ImageSkin, 0, 0, 0, 0, $width, $height);
			imagepng($opaque);
			return hash('sha256', (string) ob_get_contents());
		} finally {
			ob_end_clean();
		}
	}

	/**
	 * Определяет гендер скина по его голове.
	 * Возвращает 'male', 'female' или 'unknown' для полностью прозрачной головы.
	 *
	 * @param ?GdImage $SkinResource Ресурс изображения скина Minecraft.
	 *
	 * @return string Гендер скина.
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
		$stroke = implode('', array_map(static fn(bool $value): string => $value ? '1' : '0', $features)); // Преобразует признаки скина в строку битов (1 или 0).

		// массив комбинации признаков соответствует тому или иному гендеру персонажа
		$genderData = [
			'0000' => 'female',
			'0001' => 'male',
			'0010' => 'male',
			'0011' => 'male',
			'0100' => 'male',
			'0101' => 'male',
			'0110' => 'female',
			'0111' => 'male',
			'1000' => 'male',
			'1001' => 'male',
			'1010' => 'male',
			'1011' => 'male',
			'1100' => 'male',
			'1101' => 'male',
			'1110' => 'female',
			'1111' => 'male',
		];

		return isset($genderData[$stroke]) ? $genderData[$stroke] : 'unknown';
	}

	/**
	 * Валидирует ресурс изображения скина Minecraft.
	 * Если скин не валидный, выбрасывается исключение InvalidArgumentException.
	 *
	 * @throws InvalidArgumentException
	 *
	 * @param GdImage|null $skin Ресурс изображения скина Minecraft.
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
	 * Проверяет, является ли указанная область скина прозрачной (все пиксели имеют альфа-канал 127).
	 *
	 * @param GdImage $skin Ресурс изображения скина Minecraft.
	 * @param int $x Координата X верхнего левого угла области.
	 * @param int $y Координата Y верхнего левого угла области.
	 * @param int $width Ширина области.
	 * @param int $height Высота области.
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
	 * Анализирует указанные пиксели головы скина и возвращает количество черных пикселей.
	 *
	 * @param list<array{int,int}> $pixels Список координат пикселей для анализа.
	 * @param GdImage $SkinHeadResource Ресурс изображения головы скина Minecraft.
	 *
	 * @return int Количество черных пикселей среди указанных координат.
	 */
	private static function AnalyzePixels(GdImage $SkinHeadResource, array $pixels = []): int
	{
		// валидация размера головы скина
		if (imagesx($SkinHeadResource) !== 8 || imagesy($SkinHeadResource) !== 8 || count($pixels) > 64) {
			throw new InvalidArgumentException('Skin head size must be 8x8 pixels.');
		}
		$result = 0;

		// обработка пикселей головы
		foreach ($pixels as [$x, $y]) {
			if ($x < 0 || $x > 7 || $y < 0 || $y > 7) {
				throw new InvalidArgumentException('Head pixel coordinates must be in the range 0..7.'); // проверка координат пикселя головы
			}
			$color = imagecolorsforindex($SkinHeadResource, imagecolorat($SkinHeadResource, $x, $y));
			if ($color['red'] === 0 && $color['green'] === 0 && $color['blue'] === 0) {
				$result++;
			}
		}

		return $result;
	}

	/**
	 * Проверяет, есть ли у головы скина длиные волосы.
	 *
	 * @param GdImage $SkinHeadResource Ресурс изображения головы скина Minecraft.
	 *
	 * @return bool Возвращает true, если у головы скина есть волосы, иначе false.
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
	 * Проверяет, есть ли у головы скина рот.
	 *
	 * @param GdImage $SkinHeadResource Ресурс изображения головы скина Minecraft.
	 *
	 * @return bool Возвращает true, если у головы скина есть рот, иначе false.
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
	 * Проверяет, есть ли у головы скина длинные волосы (признак женского скина).
	 *
	 * @param GdImage $SkinHeadResource Ресурс изображения головы скина Minecraft.
	 *
	 * @return bool Возвращает true, если у головы скина есть длинные волосы, иначе false.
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
	 * Проверяет, есть ли у головы скина большие глаза (признак женского скина).
	 *
	 * @param GdImage $SkinHeadResource Ресурс изображения головы скина Minecraft.
	 *
	 * @return bool Возвращает true, если у головы скина есть большие глаза, иначе false.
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
	 * Извлекает голову скина Minecraft из полного изображения скина.
	 *
	 * @param GdImage $SkinResource Ресурс изображения полного скина Minecraft.
	 * @param bool $binary Флаг, указывающий, нужно ли преобразовать изображение в бинарное (черно-белое).
	 *
	 * @return GdImage
	 */
	private static function GetSkinHead(GdImage $SkinResource, bool $binary = false): GdImage
	{
		self::ValidateSkin($SkinResource);

		/** @var GdImage $head */
		$head = MinecraftSkins::head($SkinResource);

		// Преобразуем изображение головы в бинарное (черно-белое), если установлен флаг $binary.
		if ($binary) {
			for ($y = 0; $y < imagesy($head); $y++) {
				for ($x = 0; $x < imagesx($head); $x++) {
					$rgb = imagecolorsforindex($head, imagecolorat($head, $x, $y));
					$gray = round(($rgb['red'] + $rgb['green'] + $rgb['blue']) / 3) > 0x99 ? 255 : 0; // формула преобразования цвета в оттенок серого и бинаризация
					imagesetpixel($head, $x, $y, imagecolorallocate($head, $gray, $gray, $gray));
				}
			}
		}
		return $head;
	}

	/**
	 * Извлекает признаки скина Minecraft из полного изображения скина.
	 *
	 * @param GdImage $SkinResource Ресурс изображения полного скина Minecraft.
	 *
	 * @return array Ассоциативный массив с признаками скина: 'hair', 'longHair', 'bigEyes', 'mouth'.
	 */
	private static function GetFeatures(GdImage $SkinResource): array
	{
		$head = self::GetSkinHead($SkinResource, true);

		return [
			'hair' => self::DoesSkinHeadHasHair($head), // Проверяет наличие волос на голове скина.
			'longHair' => self::DoesSkinHeadHasLongHair($head), // Проверяет наличие длинных волос на голове скина.
			'bigEyes' => self::DoesSkinHeadHasBigEyes($head), // Проверяет наличие больших глаз на голове скина.
			'mouth' => self::DoesSkinHeadHasMouth($head), // Проверяет наличие рта на голове скина.
		];
	}
}
