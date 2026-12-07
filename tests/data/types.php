<?php

declare(strict_types=1);

namespace Turnout\Types\Tests\Data;

use Turnout\Types\Type;

use function PHPStan\Testing\assertType;

// the type each helper stands for
assertType('Turnout\Types\Type<string>', Type::string());
assertType('Turnout\Types\Type<int>', Type::int());
assertType('Turnout\Types\Type<float>', Type::float());
assertType('Turnout\Types\Type<bool>', Type::bool());
assertType('Turnout\Types\Type<Turnout\Types\Tests\Data\User>', Type::of(User::class));
assertType('Turnout\Types\Type<list<Turnout\Types\Tests\Data\User>>', Type::listOf(User::class));
assertType('Turnout\Types\Type<list<string>>', Type::listOf(Type::string()));
assertType('Turnout\Types\Type<list<list<int>>>', Type::listOf(Type::listOf(Type::int())));
assertType('Turnout\Types\Type<Turnout\Types\Tests\Data\Down|Turnout\Types\Tests\Data\Taken>', Type::anyOf(Taken::class, Down::class));
assertType('Turnout\Types\Type<int|string>', Type::anyOf(Type::int(), Type::string()));
assertType('Turnout\Types\Type<list<Turnout\Types\Tests\Data\User>|Turnout\Types\Tests\Data\User>', Type::anyOf(User::class, Type::listOf(User::class)));

/**
 * A method taking a Type<T> knows T.
 *
 * @template T
 * @param Type<T> $type
 * @return list<T>
 */
function none(Type $type): array
{
    return [];
}

assertType('list<list<Turnout\Types\Tests\Data\User>>', none(Type::listOf(User::class)));

// matches() narrows the value
function narrow(mixed $value): void
{
    if (Type::listOf(User::class)->matches($value)) {
        assertType('list<Turnout\Types\Tests\Data\User>', $value);
    }
    if (Type::anyOf(Taken::class, Down::class)->matches($value)) {
        assertType('Turnout\Types\Tests\Data\Down|Turnout\Types\Tests\Data\Taken', $value);
    }
    if (Type::string()->matches($value)) {
        assertType('string', $value);
    }
}
