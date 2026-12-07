<?php

declare(strict_types=1);

namespace Turnout\Types\Tests;

use PHPUnit\Framework\TestCase;
use Turnout\Types\Tests\Data\Down;
use Turnout\Types\Tests\Data\Taken;
use Turnout\Types\Tests\Data\User;
use Turnout\Types\Type;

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
        self::assertSame(['string', 'int', 'float', 'bool'], [Type::string()->toString(), Type::int()->toString(), Type::float()->toString(), Type::bool()->toString()]);
    }

    public function testAClassMatchesItsObjectsAndItsSubclasses(): void
    {
        $error = Type::of(\Throwable::class);

        self::assertTrue(Type::of(User::class)->matches(new User()));
        self::assertFalse(Type::of(User::class)->matches(new Taken()));
        self::assertTrue($error->matches(new \RuntimeException()));
        self::assertSame(User::class, Type::of('\\' . User::class)->toString(), 'written without a leading backslash');
    }

    public function testAClassThatDoesNotExistIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('No class, interface or enum App\Nope.');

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
}
