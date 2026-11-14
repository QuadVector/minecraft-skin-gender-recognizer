<?php
require_once("vendor/autoload.php");

use QuadVector\MCSkinsGenderRecognizer;

// Get the list of source files for testing.
$examplesFolderName = "example";
$examplesFolder = __DIR__ . DIRECTORY_SEPARATOR . $examplesFolderName;
$exampleFiles = [];
if (is_dir($examplesFolder)) {
	$exampleFiles = array_filter(
		scandir($examplesFolder),
		function ($name) {
			return !in_array($name, ['.', '..']);
		}
	);
}

echo "<h1>Example Files</h1>";

foreach ($exampleFiles as $file) {
	$imageUrl = $examplesFolderName . DIRECTORY_SEPARATOR . $file;

	$skinInfo = MCSkinsGenderRecognizer::GetInfo($examplesFolder . DIRECTORY_SEPARATOR . $file);

	echo "<img src=\"$imageUrl\">";
	echo "<pre>";
	print_r($skinInfo);
	echo "</pre>";
	echo "<hr>";
}
