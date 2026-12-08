<?php

declare(strict_types=1);

namespace Tkotosz\Types\Tests;

use PHPStan\Testing\TypeInferenceTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/** Each `assertType()` in tests/data/types.php, as PHPStan works it out: the type each helper stands for. */
final class TypesForPHPStanTest extends TypeInferenceTestCase
{
    /** @return iterable<mixed> */
    public static function assertions(): iterable
    {
        yield from self::gatherAssertTypes(__DIR__ . '/data/types.php');
    }

    #[DataProvider('assertions')]
    public function testTheTypeIsWorkedOut(string $assertType, string $file, mixed ...$args): void
    {
        $this->assertFileAsserts($assertType, $file, ...$args);
    }
}
