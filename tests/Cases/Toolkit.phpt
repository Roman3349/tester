<?php declare(strict_types = 1);

use Contributte\Tester\Toolkit;
use Contributte\Tester\Utils\Notes;
use Tester\Assert;
use Tester\AssertException;

require_once __DIR__ . '/../bootstrap.php';

$bindObject = new class {

	public function call1(): void
	{
		Notes::add('CALL1');
	}

	protected function call2(): void
	{
		Notes::add('CALL2');
	}

};

Toolkit::setUp(function (): void {
	Notes::add('SETUP1');
});

Toolkit::setUp(function (): void {
	Notes::add('SETUP2');
});

Toolkit::tearDown(function (): void {
	Notes::add('DOWN1');
});

Toolkit::tearDown(function (): void {
	Notes::add('DOWN2');
});

Toolkit::bind($bindObject);

Toolkit::test(function (): void {
	$this->call1();
	Notes::add('INNER');
	$this->call2();
});

Assert::equal([
	'SETUP1',
	'SETUP2',
	'CALL1',
	'INNER',
	'CALL2',
	'DOWN1',
	'DOWN2',
], Notes::fetch());

Assert::exception(function (): void {
	Toolkit::test(function (): void {
		Notes::add('FAILED');

		throw new RuntimeException('Test failed');
	});
}, RuntimeException::class, 'Test failed');

Assert::equal([
	'SETUP1',
	'SETUP2',
	'FAILED',
	'DOWN1',
	'DOWN2',
], Notes::fetch());

// Failure of tearDown does not hide failure of test
Toolkit::tearDown(function (): void {
	throw new LogicException('TearDown failed');
});

Toolkit::tearDown(function (): void {
	Notes::add('DOWN4');
});

Assert::exception(function (): void {
	Toolkit::test(function (): void {
		throw new RuntimeException('Test failed');
	});
}, RuntimeException::class, 'Test failed');

Assert::equal(['SETUP1', 'SETUP2', 'DOWN1', 'DOWN2', 'DOWN4'], Notes::fetch());

Assert::exception(function (): void {
	Toolkit::test(function (): void {
		Notes::add('PASSED');
	});
}, LogicException::class, 'TearDown failed');

// Callbacks after the failed one are not called when the test passed
Assert::equal(['SETUP1', 'SETUP2', 'PASSED', 'DOWN1', 'DOWN2'], Notes::fetch());

// Failed assertion and error are passed as they are too
foreach ([new AssertException('%1 should be %2', 1, 2), new TypeError('Test failed')] as $failure) {
	$exception = Assert::exception(function () use ($failure): void {
		Toolkit::test(function () use ($failure): void {
			throw $failure;
		});
	}, $failure::class);

	Assert::same($failure, $exception);
	Assert::equal(['SETUP1', 'SETUP2', 'DOWN1', 'DOWN2', 'DOWN4'], Notes::fetch());
}
