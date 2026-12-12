<?php

declare(strict_types=1);

namespace Tkotosz\Types\Tests;

use ArrayIterator;
use ArrayObject;
use Generator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Throwable;
use Tkotosz\Types\Tests\Data\Article;
use Tkotosz\Types\Tests\Data\Dated;
use Tkotosz\Types\Tests\Data\Down;
use Tkotosz\Types\Tests\Data\Named;
use Tkotosz\Types\Tests\Data\Owned;
use Tkotosz\Types\Tests\Data\Tag;
use Tkotosz\Types\Tests\Data\Taken;
use Tkotosz\Types\Tests\Data\User;
use Tkotosz\Types\Type;

/** What a type matches at run time, and how it writes itself. */
final class TypeTest extends TestCase
{
    public function testScalars(): void
    {
        self::assertTrue(Type::string()->matches('a'));
        self::assertFalse(Type::string()->matches(1));
        self::assertTrue(Type::int()->matches(1));
        self::assertFalse(Type::int()->matches(1.0));
        self::assertTrue(Type::float()->matches(1.5));
        self::assertFalse(Type::float()->matches(1));
        self::assertTrue(Type::bool()->matches(false));
        self::assertFalse(Type::bool()->matches(0));
        self::assertSame(
            ['string', 'int', 'float', 'bool'],
            [
                Type::string()->toString(),
                Type::int()->toString(),
                Type::float()->toString(),
                Type::bool()->toString(),
            ],
        );
    }

    public function testAClassMatchesItsObjectsAndItsSubclasses(): void
    {
        $error = Type::of(Throwable::class);

        self::assertTrue(Type::of(User::class)->matches(new User()));
        self::assertFalse(Type::of(User::class)->matches(new Taken()));
        self::assertTrue($error->matches(new RuntimeException()));
        self::assertSame(User::class, Type::of('\\' . User::class)->toString(), 'written without a leading backslash');
    }

    public function testAClassThatDoesNotExistIsRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('No class, interface or enum App\Nope.');

        // @phpstan-ignore argument.type (the mistake checked here)
        Type::of('App\Nope');
    }

    public function testAListMatchesAListWhoseEveryItemMatches(): void
    {
        $users = Type::listOf(User::class);

        self::assertTrue($users->matches([new User(), new User()]));
        self::assertTrue($users->matches([]));
        self::assertFalse($users->matches([new User(), new Taken()]), 'an item of another class');
        self::assertFalse($users->matches([1 => new User()]), 'keys not 0, 1, 2, …');
        self::assertFalse($users->matches(new User()), 'not an array');
        self::assertSame('list<' . User::class . '>', $users->toString());
        self::assertSame('list<string>', Type::listOf(Type::string())->toString());
        self::assertTrue(Type::listOf(Type::listOf(Type::int()))->matches([[1, 2], []]));
    }

    public function testAnyOfMatchesWhatAnyOfItsTypesMatches(): void
    {
        $errors = Type::anyOf(Taken::class, Down::class);
        $mixed = Type::anyOf(Type::int(), Type::string(), Type::listOf(User::class));

        self::assertTrue($errors->matches(new Taken()));
        self::assertTrue($errors->matches(new Down()));
        self::assertFalse($errors->matches(new User()));
        self::assertTrue($mixed->matches(1));
        self::assertTrue($mixed->matches([new User()]));
        self::assertFalse($mixed->matches(1.5));
        self::assertSame(Taken::class . '|' . Down::class, $errors->toString());
        self::assertSame('int|string|list<' . User::class . '>', (string) $mixed);
        self::assertSame('string', Type::anyOf(Type::string())->toString(), 'one type is that type');
    }

    public function testNullAndMixed(): void
    {
        self::assertTrue(Type::null()->matches(null));
        self::assertFalse(Type::null()->matches(0));
        self::assertTrue(Type::mixed()->matches(null));
        self::assertTrue(Type::mixed()->matches(new User()));
        self::assertTrue(Type::any()->matches(1.5));
        self::assertSame(
            ['null', 'mixed', 'mixed'],
            [Type::null()->toString(), Type::mixed()->toString(), Type::any()->toString()],
        );
    }

    public function testAValueMatchesThatValueOnly(): void
    {
        self::assertTrue(Type::value('active')->matches('active'));
        self::assertFalse(Type::value('active')->matches('Active'));
        self::assertFalse(Type::value(1)->matches('1'), 'strictly');
        self::assertSame(
            ["'active'", '3', 'true', '1.5'],
            [
                Type::value('active')->toString(),
                Type::value(3)->toString(),
                Type::value(true)->toString(),
                Type::value(1.5)->toString(),
            ],
        );
    }

    public function testNullableMatchesNullOrTheType(): void
    {
        $user = Type::nullable(User::class);

        self::assertTrue($user->matches(null));
        self::assertTrue($user->matches(new User()));
        self::assertFalse($user->matches(new Taken()));
        self::assertSame(User::class . '|null', $user->toString());
    }

    public function testAllOfMatchesWhatEveryOneOfItsTypesMatches(): void
    {
        $both = Type::allOf(Named::class, Dated::class);

        self::assertTrue($both->matches(new Article()));
        self::assertFalse($both->matches(new Tag()), 'only one of them');
        self::assertSame(Named::class . '&' . Dated::class, $both->toString());
        self::assertTrue(Type::allOf(Named::class, Dated::class, Article::class)->matches(new Article()));
        self::assertTrue(
            Type::allOf(Named::class, Dated::class, Article::class, Type::of(Named::class))->matches(new Article()),
        );
    }

    public function testBracketsWhereAnIntersectionAndAUnionMeet(): void
    {
        self::assertSame(
            '(' . Named::class . '&' . Dated::class . ')|null',
            Type::nullable(Type::allOf(Named::class, Dated::class))->toString(),
        );
        self::assertSame(
            '(' . Named::class . '|' . Dated::class . ')&' . Owned::class,
            Type::allOf(Type::anyOf(Named::class, Dated::class), Owned::class)->toString(),
        );
        self::assertSame(
            'list<' . Named::class . '&' . Dated::class . '>',
            Type::listOf(Type::allOf(Named::class, Dated::class))->toString(),
            'none inside a list',
        );
        self::assertSame(
            Named::class . '&' . Dated::class,
            Type::anyOf(Type::allOf(Named::class, Dated::class))->toString(),
            'none around one type',
        );
    }

    public function testAUnionOrAnIntersectionWritesEachMemberOnce(): void
    {
        $intersection = Type::allOf(Named::class, Dated::class);

        self::assertSame('int|null', Type::nullable(Type::nullable(Type::int()))->toString());
        self::assertSame(
            'int|string|float',
            Type::anyOf(
                Type::anyOf(Type::int(), Type::string()),
                Type::anyOf(Type::string(), Type::float()),
            )->toString(),
        );
        self::assertSame('int', Type::anyOf(Type::int(), Type::int())->toString());
        self::assertSame(
            Named::class . '&' . Dated::class . '&' . Owned::class,
            Type::allOf($intersection, Type::allOf(Dated::class, Owned::class))->toString(),
        );
        self::assertSame(Named::class, Type::allOf(Named::class, Named::class)->toString());
        self::assertSame(
            Named::class . '|' . Dated::class,
            Type::anyOf(Type::allOf(Named::class, Named::class), Dated::class)->toString(),
            'the one type itself, not an intersection of it',
        );
        self::assertSame(Named::class . '&' . Dated::class, Type::anyOf($intersection, $intersection)->toString());
        self::assertTrue(Type::anyOf($intersection, $intersection)->matches(new Article()));
        self::assertFalse(Type::anyOf($intersection, $intersection)->matches(new Tag()));
    }

    public function testNanIsRefusedAsAValue(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('NAN equals no value, not even itself');

        Type::value(NAN);
    }

    public function testANonEmptyListHasAnItem(): void
    {
        $users = Type::nonEmptyListOf(User::class);

        self::assertTrue($users->matches([new User()]));
        self::assertFalse($users->matches([]));
        self::assertFalse($users->matches([new Taken()]));
        self::assertSame('non-empty-list<' . User::class . '>', $users->toString());
    }

    public function testAnIterableChecksAnArraysItemsAndTrustsATraversable(): void
    {
        $users = Type::iterableOf(User::class);
        $run = new ArrayObject();
        $generator = self::generator($run);

        self::assertTrue($users->matches(['ada' => new User()]));
        self::assertFalse($users->matches([new Taken()]), 'an array: every item checked');
        self::assertTrue($users->matches(new ArrayIterator([new User()])));
        self::assertTrue($users->matches($generator), 'a Traversable: its items trusted');
        self::assertCount(0, $run, 'the generator is not run');
        self::assertFalse($users->matches(new User()), 'not iterable');
        self::assertSame('iterable<' . User::class . '>', $users->toString());
    }

    public function testAnArrayChecksItsValuesAndItsKeysWhenAKeyTypeIsGiven(): void
    {
        $users = Type::arrayOf(User::class);
        $byName = Type::arrayOf(User::class, Type::string());

        self::assertTrue($users->matches(['a' => new User(), 3 => new User()]));
        self::assertFalse($users->matches([new Taken()]));
        self::assertFalse($users->matches(new User()));
        self::assertTrue($byName->matches(['ada' => new User()]));
        self::assertFalse($byName->matches([new User()]), 'an int key');
        self::assertSame(
            ['array<' . User::class . '>', 'array<string, ' . User::class . '>'],
            [$users->toString(), $byName->toString()],
        );
    }

    /**
     * A generator whose items are not users, as PHPStan sees it from here: anything.
     *
     * @param ArrayObject<int, string> $run told when it runs
     * @return Generator<mixed>
     */
    private static function generator(ArrayObject $run): Generator
    {
        $run[] = 'run';
        yield new Taken();
    }
}
