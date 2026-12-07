<?php

declare(strict_types=1);

namespace Turnout\Types\Tests\Data;

final class User
{
}

final class Taken
{
}

final class Down
{
}

interface Named
{
}

interface Dated
{
}

final class Article implements Named, Dated
{
}

final class Tag implements Named
{
}

interface Owned
{
}
