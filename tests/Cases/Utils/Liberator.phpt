<?php declare(strict_types = 1);

use Contributte\Tester\Toolkit;
use Contributte\Tester\Utils\Liberator;
use Tester\Assert;

require_once __DIR__ . '/../../bootstrap.php';

// Isset
Toolkit::test(function (): void {
	$liberator = Liberator::of(new class {

		private static string $static = 'bar';

		private string $initialized = 'foo';

		private ?string $null = null;

		private string $uninitialized;

	});

	Assert::true(isset($liberator->initialized));
	Assert::true(isset($liberator->static));
	Assert::false(isset($liberator->null));
	Assert::false(isset($liberator->uninitialized));
	Assert::false(isset($liberator->missing));
});

// Isset of property which is set and unset later, empty values are set
Toolkit::test(function (): void {
	$object = new class {

		private string $value; // @phpstan-ignore property.onlyWritten

		public function unset(): void
		{
			unset($this->value);
		}

	};
	$liberator = Liberator::of($object);

	foreach (['foo', '', '0'] as $value) {
		$liberator->value = $value;
		Assert::true(isset($liberator->value));
		Assert::same($value, $liberator->value);
	}

	$object->unset();
	Assert::false(isset($liberator->value));
});

// Isset of private property of parent class
Toolkit::test(function (): void {
	$exception = new LogicException('Foo', 0, new RuntimeException('Bar'));

	$parent = (string) get_parent_class($exception);

	Assert::true(isset(Liberator::ofClass($exception, $parent)->previous));
	Assert::false(isset(Liberator::ofClass(new LogicException('Foo'), $parent)->previous));
	Assert::false(isset(Liberator::of($exception)->previous));
});
