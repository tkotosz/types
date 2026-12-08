<?php

declare(strict_types=1);

namespace Tkotosz\Types\Tests\Data;

use Tkotosz\Types\Type;

use function PHPStan\Testing\assertType;

// the type each helper stands for
assertType('Tkotosz\Types\Type<string>', Type::string());
assertType('Tkotosz\Types\Type<int>', Type::int());
assertType('Tkotosz\Types\Type<float>', Type::float());
assertType('Tkotosz\Types\Type<bool>', Type::bool());
assertType('Tkotosz\Types\Type<Tkotosz\Types\Tests\Data\User>', Type::of(User::class));
assertType('Tkotosz\Types\Type<list<Tkotosz\Types\Tests\Data\User>>', Type::listOf(User::class));
assertType('Tkotosz\Types\Type<list<string>>', Type::listOf(Type::string()));
assertType('Tkotosz\Types\Type<list<list<int>>>', Type::listOf(Type::listOf(Type::int())));
assertType('Tkotosz\Types\Type<Tkotosz\Types\Tests\Data\Down|Tkotosz\Types\Tests\Data\Taken>', Type::anyOf(Taken::class, Down::class));
assertType('Tkotosz\Types\Type<int|string>', Type::anyOf(Type::int(), Type::string()));
assertType('Tkotosz\Types\Type<list<Tkotosz\Types\Tests\Data\User>|Tkotosz\Types\Tests\Data\User>', Type::anyOf(User::class, Type::listOf(User::class)));

assertType('Tkotosz\Types\Type<null>', Type::null());
assertType('Tkotosz\Types\Type<mixed>', Type::mixed());
assertType('Tkotosz\Types\Type<mixed>', Type::any());
assertType("Tkotosz\\Types\\Type<'active'>", Type::value('active'));
assertType('Tkotosz\Types\Type<3>', Type::value(3));
assertType('Tkotosz\Types\Type<Tkotosz\Types\Tests\Data\User|null>', Type::nullable(User::class));
assertType('Tkotosz\Types\Type<Tkotosz\Types\Tests\Data\Dated&Tkotosz\Types\Tests\Data\Named>', Type::allOf(Named::class, Dated::class));
assertType('Tkotosz\Types\Type<Tkotosz\Types\Tests\Data\Article>', Type::allOf(Named::class, Dated::class, Article::class));
assertType('Tkotosz\Types\Type<(Tkotosz\Types\Tests\Data\Dated&Tkotosz\Types\Tests\Data\Named)|null>', Type::nullable(Type::allOf(Named::class, Dated::class)));
assertType('Tkotosz\Types\Type<non-empty-list<Tkotosz\Types\Tests\Data\User>>', Type::nonEmptyListOf(User::class));
assertType('Tkotosz\Types\Type<array<Tkotosz\Types\Tests\Data\User>>', Type::arrayOf(User::class));
assertType('Tkotosz\Types\Type<iterable<Tkotosz\Types\Tests\Data\User>>', Type::iterableOf(User::class));
assertType('Tkotosz\Types\Type<iterable<string>>', Type::iterableOf(Type::string()));
assertType('Tkotosz\Types\Type<array<string, Tkotosz\Types\Tests\Data\User>>', Type::arrayOf(User::class, Type::string()));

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

assertType('list<list<Tkotosz\Types\Tests\Data\User>>', none(Type::listOf(User::class)));

// matches() narrows the value
function narrow(mixed $value): void
{
    if (Type::listOf(User::class)->matches($value)) {
        assertType('list<Tkotosz\Types\Tests\Data\User>', $value);
    }
    if (Type::anyOf(Taken::class, Down::class)->matches($value)) {
        assertType('Tkotosz\Types\Tests\Data\Down|Tkotosz\Types\Tests\Data\Taken', $value);
    }
    if (Type::string()->matches($value)) {
        assertType('string', $value);
    }
    if (Type::allOf(Named::class, Dated::class)->matches($value)) {
        assertType('Tkotosz\Types\Tests\Data\Dated&Tkotosz\Types\Tests\Data\Named', $value);
    }
    if (Type::nullable(User::class)->matches($value)) {
        assertType('Tkotosz\Types\Tests\Data\User|null', $value);
    }
    if (Type::arrayOf(User::class, Type::string())->matches($value)) {
        assertType('array<string, Tkotosz\Types\Tests\Data\User>', $value);
    }
    if (Type::iterableOf(User::class)->matches($value)) {
        assertType('iterable<Tkotosz\Types\Tests\Data\User>', $value);
    }
    if (Type::value('active')->matches($value)) {
        assertType("'active'", $value);
    }
}
