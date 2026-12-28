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
