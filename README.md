# tkotosz/types

[![License](https://poser.pugx.org/tkotosz/types/license)](https://packagist.org/packages/tkotosz/types)
[![Latest Stable Version](https://poser.pugx.org/tkotosz/types/version)](https://packagist.org/packages/tkotosz/types)
[![CI](https://github.com/tkotosz/types/actions/workflows/ci.yml/badge.svg)](https://github.com/tkotosz/types/actions/workflows/ci.yml)

Types of values as objects that PHPStan reads. `Type::listOf(User::class)` is a
`Type<list<User>>`: a method taking a `Type<T>` knows `T` from its argument, with nothing but
PHPDoc generics. At run time a type tells whether a value is of it, and writes itself as PHPDoc
does.

```php
use Tkotosz\Types\Type;

Type::string();                              // Type<string>
Type::listOf(User::class);                   // Type<list<User>>
Type::anyOf(Taken::class, Down::class);      // Type<Taken|Down>
```

It has no dependencies.

```sh
composer require tkotosz/types
```

PHP 8.4 or later.

## Usage

A function taking a `Type<T>` returns a `T`. Here it decodes JSON and checks the result:

```php
<?php

use Tkotosz\Types\Type;

/**
 * @template T
 * @param Type<T> $type
 * @return T
 */
function decode(string $json, Type $type): mixed
{
    $value = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
    if (!$type->matches($value)) {
        throw new UnexpectedValueException(sprintf('Not %s: %s', $type, $json));
    }

    return $value; // T here: PHPStan knows it from the argument
}

$ids = decode('[1, 2, 3]', Type::listOf(Type::int())); // list<int>
echo array_sum($ids), "\n";
// 6

try {
    decode('[1, "two"]', Type::listOf(Type::int()));
} catch (UnexpectedValueException $e) {
    echo $e->getMessage(), "\n";
    // Not list<int>: [1, "two"]
}
```

`matches()` tells PHPStan that `$value` is a `T`, and the type writes itself into the message as
`list<int>`.

## Why

A generic class needs its type from the call that creates it. A class string carries a class
(`class-string<T>`), but nothing names `string`, `list<User>` or `Taken|Down` in a way PHPStan
reads from an argument. A `Type<T>` does:

```php
/**
 * @template T
 * @param Type<T> $type
 * @return Collection<T>
 */
function collectionOf(Type $type): Collection { … }

collectionOf(Type::listOf(User::class));     // Collection<list<User>>
```

No PHPStan extension is needed: the types are plain PHPDoc generics. A class that does not exist
is reported by PHPStan itself (`Class App\Usr not found`), and the IDE finds and renames the
classes, as they are written as `User::class`.

## The types

| Helper | The type |
| --- | --- |
| `Type::string()`, `Type::int()`, `Type::float()`, `Type::bool()` | `Type<string>`, `Type<int>`, `Type<float>`, `Type<bool>` |
| `Type::null()`, `Type::mixed()` (or `Type::any()`) | `Type<null>`, `Type<mixed>` |
| `Type::value('active')`, `Type::value(3)` | `Type<'active'>`, `Type<3>`: that value exactly |
| `Type::of(User::class)` | `Type<User>`: objects of the class, interface or enum (its subclasses too) |
| `Type::listOf(User::class)`, `Type::listOf(Type::string())` | `Type<list<User>>`, `Type<list<string>>`: an array with the keys 0, 1, 2, … whose every item is of the type |
| `Type::nonEmptyListOf(User::class)` | `Type<non-empty-list<User>>`: such a list, with an item |
| `Type::arrayOf(User::class)`, `Type::arrayOf(User::class, Type::string())` | `Type<array<User>>`, `Type<array<string, User>>`: every value of the type, every key of the key type when given |
| `Type::iterableOf(User::class)` | `Type<iterable<User>>`: an array or a `Traversable` (a collection, a generator) of the type; see below |
| `Type::anyOf(Taken::class, Down::class)`, `Type::anyOf(Type::int(), Type::string())` | `Type<Taken\|Down>`, `Type<int\|string>`: a value of any of them |
| `Type::nullable(User::class)` | `Type<User\|null>` |
| `Type::allOf(Named::class, Dated::class)` | `Type<Named&Dated>`: a value of every one of them |

Where a type is wanted inside another, a class string is taken as `Type::of()`. `Type::of()`
refuses a class that does not exist (`InvalidArgumentException`).

`allOf()` takes two to four types, not any number: PHPStan makes a union of what a variadic
parameter's arguments give, never an intersection.

### Left out

- **Array shapes** (`array{user: User, count: int}`): PHPDoc cannot map each value of an array to
  its template, so a `Type::shape([...])` would need a PHPStan extension. Every type here is plain
  PHPDoc.
- **Refinements** (`non-empty-string`, `positive-int`, int ranges, `class-string`, `callable`, …):
  each is a line to add when needed.

## At run time

`matches()` tells whether a value is of the type, and PHPStan knows the value's type where it is:

```php
if (Type::listOf(User::class)->matches($value)) {
    // $value is list<User> here
}
```

**An iterable's items are checked only in an array.** For a `Traversable`, `Type::iterableOf()`'s
`matches()` checks that it is one and trusts its items: they cannot be looked at without iterating
it, and a generator would be used up. PHPStan still narrows the value to `iterable<User>`: there,
what the code says about the items is taken as it is, as PHPDoc's `iterable<User>` always is.

`toString()` (and `(string)`) writes the type as PHPDoc does, classes by their full names:

```php
Type::listOf(User::class)->toString();                 // 'list<App\User>'
Type::anyOf(Taken::class, Down::class)->toString();    // 'App\Taken|App\Down'
```

## Development

```sh
composer install
vendor/bin/phpunit                 # run time, the types PHPStan works out (tests/data/types.php), the README's example
vendor/bin/phpstan analyse         # level max
vendor/bin/phpcs                   # code style (PSR-12, classes imported with use); vendor/bin/phpcbf fixes it
```

## License

MIT
