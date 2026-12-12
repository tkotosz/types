<?php

declare(strict_types=1);

namespace Tkotosz\Types;

use Closure;
use InvalidArgumentException;
use Stringable;
use Traversable;

/**
 * A type of value, as an object. PHPStan reads the type it stands for from its template
 * (`Type::listOf(User::class)` is a `Type<list<User>>`), so a method taking a `Type<T>` knows `T`
 * from the argument. At run time it tells whether a value is of the type, and writes itself as
 * PHPDoc does.
 *
 * @template-covariant T
 */
final readonly class Type implements Stringable
{
    /** a type written as one piece (`string`, `list<App\User>`): never needs brackets */
    private const string SINGLE = 'single';
    /** a union (`A|B`): in brackets inside an intersection */
    private const string UNION = 'union';
    /** an intersection (`A&B`): in brackets inside a union */
    private const string INTERSECTION = 'intersection';

    /**
     * @param Closure(mixed): bool $test
     * @param self::SINGLE|self::UNION|self::INTERSECTION $form
     * @param list<string> $members a union's or an intersection's members, as written in it
     */
    private function __construct(
        private string $written,
        private Closure $test,
        private string $form = self::SINGLE,
        private array $members = [],
    ) {
    }

    /** @return self<string> */
    public static function string(): self
    {
        return new self('string', is_string(...));
    }

    /** @return self<int> */
    public static function int(): self
    {
        return new self('int', is_int(...));
    }

    /** @return self<float> */
    public static function float(): self
    {
        return new self('float', is_float(...));
    }

    /** @return self<bool> */
    public static function bool(): self
    {
        return new self('bool', is_bool(...));
    }

    /** @return self<null> */
    public static function null(): self
    {
        return new self('null', is_null(...));
    }

    /**
     * Any value.
     *
     * @return self<mixed>
     */
    public static function mixed(): self
    {
        return new self('mixed', static fn (mixed $value): bool => true);
    }

    /**
     * Any value: the same as `mixed()`, for code that reads better with it.
     *
     * @return self<mixed>
     */
    public static function any(): self
    {
        return self::mixed();
    }

    /**
     * One value exactly: `Type::value('active')` is `Type<'active'>`.
     *
     * @template V of int|float|string|bool
     * @param V $value
     * @return self<V>
     * @throws InvalidArgumentException for NAN, which equals no value, not even itself
     */
    public static function value(int|float|string|bool $value): self
    {
        if (is_float($value) && is_nan($value)) {
            throw new InvalidArgumentException(
                'NAN equals no value, not even itself: Type::value(NAN) would match nothing.',
            );
        }

        return new self(var_export($value, true), static fn (mixed $given): bool => $given === $value);
    }

    /**
     * Objects of a class or an interface (or the cases of an enum).
     *
     * @template C
     * @param class-string<C> $class (a class string names an object type already)
     * @return self<C>
     * @throws InvalidArgumentException when there is no such class, interface or enum
     */
    public static function of(string $class): self
    {
        if (!class_exists($class) && !interface_exists($class) && !enum_exists($class)) {
            throw new InvalidArgumentException(sprintf('No class, interface or enum %s.', $class));
        }
        $class = ltrim($class, '\\');

        return new self($class, static fn (mixed $value): bool => $value instanceof $class);
    }

    /**
     * A list (an array with the keys 0, 1, 2, …) whose every item is of the type.
     *
     * @template V
     * @param class-string<V>|self<V> $item
     * @return self<list<V>>
     * @throws InvalidArgumentException when the item is a class string naming no class
     */
    public static function listOf(string|self $item): self
    {
        $item = self::type($item);

        return new self(
            'list<' . $item->written . '>',
            static fn (mixed $value): bool => is_array($value) && array_is_list($value) && self::every($value, $item),
        );
    }

    /**
     * A list with at least one item, every item of the type.
     *
     * @template V
     * @param class-string<V>|self<V> $item
     * @return self<non-empty-list<V>>
     * @throws InvalidArgumentException when the item is a class string naming no class
     */
    public static function nonEmptyListOf(string|self $item): self
    {
        $item = self::type($item);

        return new self(
            'non-empty-list<' . $item->written . '>',
            static fn (mixed $value): bool => is_array($value)
                && $value !== []
                && array_is_list($value)
                && self::every($value, $item),
        );
    }

    /**
     * An array whose every value is of the type, and every key of the key type when given
     * (`Type::string()` or `Type::int()`).
     *
     * @template V
     * @template K of array-key = array-key
     * @param class-string<V>|self<V> $value
     * @param self<K>|null $key
     * @return self<array<K, V>>
     * @throws InvalidArgumentException when the value is a class string naming no class
     */
    public static function arrayOf(string|self $value, ?self $key = null): self
    {
        $value = self::type($value);

        return new self(
            $key === null
                ? 'array<' . $value->written . '>'
                : 'array<' . $key->written . ', ' . $value->written . '>',
            static fn (mixed $given): bool => is_array($given)
                && self::every($given, $value)
                && ($key === null || self::every(array_keys($given), $key)),
        );
    }

    /**
     * An array or a `Traversable` (an `Iterator`, an `IteratorAggregate`, a generator) whose items
     * are of the type. `matches()` checks every item of an array; of a `Traversable` it checks only
     * that it is one, and trusts its items: they cannot be looked at without iterating it, and a
     * generator would be used up.
     *
     * @template V
     * @param class-string<V>|self<V> $item
     * @return self<iterable<V>>
     * @throws InvalidArgumentException when the item is a class string naming no class
     */
    public static function iterableOf(string|self $item): self
    {
        $item = self::type($item);

        return new self(
            'iterable<' . $item->written . '>',
            static fn (mixed $value): bool => $value instanceof Traversable
                || (is_array($value) && self::every($value, $item)),
        );
    }

    /**
     * A value of the type, or null.
     *
     * @template V
     * @param class-string<V>|self<V> $type
     * @return self<V|null>
     * @throws InvalidArgumentException when the type is a class string naming no class
     */
    public static function nullable(string|self $type): self
    {
        return self::anyOf($type, self::null());
    }

    /**
     * A value of any of the types: their union.
     *
     * @template V
     * @param class-string<V>|self<V> $first
     * @param class-string<V>|self<V> ...$more
     * @return self<V>
     * @throws InvalidArgumentException when one is a class string naming no class
     */
    public static function anyOf(string|self $first, string|self ...$more): self
    {
        $types = array_map(self::type(...), [$first, ...$more]);
        $members = self::members($types, self::UNION);
        if (count($members) === 1) {
            return $types[0]; // one type, given once or more than once
        }

        return new self(
            implode('|', $members),
            static function (mixed $value) use ($types): bool {
                foreach ($types as $type) {
                    if ($type->matches($value)) {
                        return true;
                    }
                }

                return false;
            },
            self::UNION,
            $members,
        );
    }

    /**
     * A value of every one of the types: their intersection (`Type::allOf(Named::class,
     * Dated::class)` is `Type<Named&Dated>`). Two to four: PHPStan makes a union of what a variadic
     * parameter's arguments give, never an intersection.
     *
     * @template A
     * @template B
     * @template C = mixed
     * @template D = mixed
     * @param class-string<A>|self<A> $a
     * @param class-string<B>|self<B> $b
     * @param class-string<C>|self<C>|null $c
     * @param class-string<D>|self<D>|null $d
     * @return self<A&B&C&D>
     * @throws InvalidArgumentException when one is a class string naming no class
     */
    public static function allOf(
        string|self $a,
        string|self $b,
        string|self|null $c = null,
        string|self|null $d = null,
    ): self {
        $types = array_map(
            self::type(...),
            array_filter([$a, $b, $c, $d], static fn (string|self|null $type): bool => $type !== null),
        );
        $members = self::members($types, self::INTERSECTION);
        if (count($members) === 1) {
            return $types[0]; // one type, given more than once
        }

        return new self(
            implode('&', $members),
            static function (mixed $value) use ($types): bool {
                foreach ($types as $type) {
                    if (!$type->matches($value)) {
                        return false;
                    }
                }

                return true;
            },
            self::INTERSECTION,
            $members,
        );
    }

    /**
     * Whether the value is of the type. Where it is, PHPStan knows it.
     *
     * @phpstan-assert-if-true T $value
     */
    public function matches(mixed $value): bool
    {
        return ($this->test)($value);
    }

    /** The type as PHPDoc writes it, classes by their full names: `list<App\User>`, `App\Taken|App\Down`. */
    public function toString(): string
    {
        return $this->written;
    }

    public function __toString(): string
    {
        return $this->written;
    }

    /**
     * @param class-string|self<mixed> $type
     * @return self<mixed>
     * @throws InvalidArgumentException
     */
    private static function type(string|self $type): self
    {
        return is_string($type) ? self::of($type) : $type;
    }

    /**
     * The members a union or an intersection is written with. A member of the same kind gives its
     * own members (`A|B` in a union with `C` is `A|B|C`), one of the other kind is in brackets
     * (`(A&B)|C`), and a member given twice is written once.
     *
     * @param array<self<mixed>> $types
     * @param self::UNION|self::INTERSECTION $form
     * @return list<string>
     */
    private static function members(array $types, string $form): array
    {
        $members = [];
        foreach ($types as $type) {
            $members = [...$members, ...match ($type->form) {
                self::SINGLE => [$type->written],
                $form => $type->members,
                default => ['(' . $type->written . ')'],
            }];
        }

        return array_values(array_unique($members));
    }

    /**
     * @param array<mixed> $values
     * @param self<mixed> $type
     */
    private static function every(array $values, self $type): bool
    {
        foreach ($values as $value) {
            if (!$type->matches($value)) {
                return false;
            }
        }

        return true;
    }
}
