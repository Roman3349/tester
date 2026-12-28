<?php declare(strict_types = 1);

use Contributte\Tester\Environment;
use Contributte\Tester\Toolkit;
use Contributte\Tester\Utils\FileSystem;
use Tester\Assert;

require_once __DIR__ . '/../../bootstrap.php';

// Purge removes symbolic links, not their targets
Toolkit::test(function (): void {
	$dir = Environment::getTestDir() . '/purge';
	$outside = Environment::getTestDir() . '/outside';
	FileSystem::mkdir($dir . '/sub');
	FileSystem::mkdir($outside . '/dir');
	touch($dir . '/sub/file.txt');
	touch($outside . '/file.txt');
	symlink($outside . '/file.txt', $dir . '/file-link');
	symlink($outside . '/dir', $dir . '/dir-link');
	symlink($outside . '/missing', $dir . '/broken-link');

	FileSystem::purge($dir);

	Assert::same(['.', '..'], scandir($dir));
	Assert::true(is_file($outside . '/file.txt'));
	Assert::true(is_dir($outside . '/dir'));
});

// Purge removes nested content and creates missing directory
Toolkit::test(function (): void {
	$dir = Environment::getTestDir() . '/nested';

	FileSystem::purge($dir);
	Assert::same(['.', '..'], scandir($dir));

	FileSystem::mkdir($dir . '/logs/2026/empty');
	touch($dir . '/logs/2026/app.log');
	touch($dir . '/.hidden');

	FileSystem::purge($dir);
	Assert::same(['.', '..'], scandir($dir));
});

// Links in subdirectories, link to parent directory and removal of the whole directory
Toolkit::test(function (): void {
	$dir = Environment::getTestDir() . '/links';
	$outside = Environment::getTestDir() . '/outside';
	FileSystem::mkdir($dir . '/sub/deep');
	FileSystem::mkdir($outside . '/dir');
	touch($outside . '/dir/file.txt');
	symlink($outside . '/dir', $dir . '/sub/deep/dir-link');
	symlink('../../sub', $dir . '/sub/deep/parent-link');
	symlink($outside . '/dir/file.txt', $dir . '/sub/file-link');

	FileSystem::rmdir($dir);

	Assert::false(file_exists($dir));
	Assert::true(is_file($outside . '/dir/file.txt'));

	// Missing directory is ignored
	FileSystem::rmdir($dir);
	Assert::false(file_exists($dir));
});

// Directory which cannot be created
Toolkit::test(function (): void {
	$file = Environment::getTestDir() . '/file.txt';
	touch($file);

	Assert::exception(fn () => FileSystem::mkdir($file), RuntimeException::class, "Unable to create directory '%a%file.txt'. %a%");
	Assert::exception(fn () => FileSystem::mkdir($file . '/dir'), RuntimeException::class, "Unable to create directory '%a%file.txt/dir'. %a%");
});

// Link to missing target and missing parent
Toolkit::test(function (): void {
	$dir = Environment::getTestDir() . '/mkdir';
	FileSystem::mkdir($dir);
	symlink($dir . '/missing', $dir . '/broken-link');

	Assert::exception(fn () => FileSystem::mkdir($dir . '/broken-link'), RuntimeException::class, "Unable to create directory '%a%broken-link'. %a%");
	Assert::exception(fn () => FileSystem::mkdir($dir . '/parent/child', 0777, false), RuntimeException::class, "Unable to create directory '%a%parent/child'. %a%");
	Assert::false(file_exists($dir . '/parent'));
});

// Directory is created including its parents, existing one is kept
Toolkit::test(function (): void {
	$dir = Environment::getTestDir() . '/created/parent/child';

	FileSystem::mkdir($dir);
	touch($dir . '/file.txt');
	FileSystem::mkdir($dir);

	Assert::true(is_file($dir . '/file.txt'));
});

// Name with characters of format
Toolkit::test(function (): void {
	$file = Environment::getTestDir() . '/100%s.txt';
	touch($file);

	$exception = Assert::exception(fn () => FileSystem::mkdir($file), RuntimeException::class);
	Assert::contains(sprintf("Unable to create directory '%s'. ", $file), $exception->getMessage());
});
