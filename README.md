# Types

Types of values as objects that PHPStan reads. `Type::listOf(User::class)` is a
`Type<list<User>>`: a method taking a `Type<T>` knows `T` from its argument, with nothing but
PHPDoc generics. At run time a type tells whether a value is of it, and writes itself as PHPDoc
does.

```php
use Turnout\Types\Type;

Type::string();                              // Type<string>
Type::listOf(User::class);                   // Type<list<User>>
Type::anyOf(Taken::class, Down::class);      // Type<Taken|Down>
```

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
| `Type::string()` | `Type<string>` |
| `Type::int()` | `Type<int>` |
| `Type::float()` | `Type<float>` |
| `Type::bool()` | `Type<bool>` |
| `Type::of(User::class)` | `Type<User>`: objects of the class, interface or enum (its subclasses too) |
| `Type::listOf(User::class)`, `Type::listOf(Type::string())` | `Type<list<User>>`, `Type<list<string>>`: an array with the keys 0, 1, 2, … whose every item is of the type |
| `Type::anyOf(Taken::class, Down::class)`, `Type::anyOf(Type::int(), Type::string())` | `Type<Taken\|Down>`, `Type<int\|string>`: a value of any of them |

Where a type is wanted inside `listOf()` and `anyOf()`, a class string is taken as `Type::of()`.
`Type::of()` refuses a class that does not exist (`InvalidArgumentException`).

## At run time

`matches()` tells whether a value is of the type, and PHPStan knows the value's type where it is:

```php
if (Type::listOf(User::class)->matches($value)) {
    // $value is list<User> here
}
```

`toString()` (and `(string)`) writes the type as PHPDoc does, classes by their full names:

```php
Type::listOf(User::class)->toString();                 // 'list<App\User>'
Type::anyOf(Taken::class, Down::class)->toString();    // 'App\Taken|App\Down'
```

## Development

```sh
composer install
vendor/bin/phpunit                 # run time, and the types PHPStan works out (tests/data/types.php)
vendor/bin/phpstan analyse         # level max
```
