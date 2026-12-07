<?php

declare(strict_types=1);

namespace Turnout\Types;

/**
 * A type of value, as an object. PHPStan reads the type it stands for from its template
 * (`Type::listOf(User::class)` is a `Type<list<User>>`), so a method taking a `Type<T>` knows `T`
 * from the argument. At run time it tells whether a value is of the type, and writes itself as
 * PHPDoc does.
 *
 * @template-covariant T
 */
final readonly class Type implements \Stringable
{
    /** @param \Closure(mixed): bool $test */
    private function __construct(
        private string $written,
        private \Closure $test,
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

    /**
     * Objects of a class or an interface (or the cases of an enum).
     *
     * @template C
     * @param class-string<C> $class (a class string names an object type already)
     * @return self<C>
     * @throws \InvalidArgumentException when there is no such class, interface or enum
     */
    public static function of(string $class): self
    {
        if (!class_exists($class) && !interface_exists($class) && !enum_exists($class)) {
            throw new \InvalidArgumentException(sprintf('No class, interface or enum %s.', $class));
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
     * @throws \InvalidArgumentException when the item is a class string naming no class
     */
    public static function listOf(string|self $item): self
    {
        $item = self::type($item);

        return new self(
            'list<' . $item->written . '>',
            static function (mixed $value) use ($item): bool {
                if (!is_array($value) || !array_is_list($value)) {
                    return false;
                }
                foreach ($value as $one) {
                    if (!$item->matches($one)) {
                        return false;
                    }
                }

                return true;
            },
        );
    }

    /**
     * A value of any of the types: their union.
     *
     * @template V
     * @param class-string<V>|self<V> $first
     * @param class-string<V>|self<V> ...$more
     * @return self<V>
     * @throws \InvalidArgumentException when one is a class string naming no class
     */
    public static function anyOf(string|self $first, string|self ...$more): self
    {
        $types = array_map(self::type(...), [$first, ...$more]);

        return new self(
            implode('|', array_map(static fn (self $type): string => $type->written, $types)),
            static function (mixed $value) use ($types): bool {
                foreach ($types as $type) {
                    if ($type->matches($value)) {
                        return true;
                    }
                }

                return false;
            },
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
     * @throws \InvalidArgumentException
     */
    private static function type(string|self $type): self
    {
        return is_string($type) ? self::of($type) : $type;
    }
}
