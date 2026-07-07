<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Shared;

use App\Domain\Booking\ValueObject\BookingId;
use App\Domain\Booking\ValueObject\ResourceId;
use App\Domain\Shared\Exception\InvalidIdentifierException;
use PHPUnit\Framework\TestCase;

final class IdentifierTest extends TestCase
{
    public function test_generate_produces_a_valid_uuid_v4(): void
    {
        $id = BookingId::generate();

        self::assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/',
            $id->toString(),
        );
    }

    public function test_generate_produces_unique_values(): void
    {
        self::assertNotSame(BookingId::generate()->toString(), BookingId::generate()->toString());
    }

    public function test_from_string_accepts_a_valid_uuid(): void
    {
        $uuid = 'f47ac10b-58cc-4372-a567-0e02b2c3d479';

        self::assertSame($uuid, BookingId::fromString($uuid)->toString());
    }

    public function test_from_string_rejects_an_invalid_uuid(): void
    {
        $this->expectException(InvalidIdentifierException::class);

        BookingId::fromString('not-a-uuid');
    }

    public function test_equality_is_value_based(): void
    {
        $uuid = 'f47ac10b-58cc-4372-a567-0e02b2c3d479';

        self::assertTrue(BookingId::fromString($uuid)->equals(BookingId::fromString($uuid)));
    }

    public function test_two_identifiers_of_different_types_are_never_equal(): void
    {
        $uuid = 'f47ac10b-58cc-4372-a567-0e02b2c3d479';

        // Meme chaine UUID, mais types differents -> non egaux (type-safety).
        self::assertFalse(BookingId::fromString($uuid)->equals(ResourceId::fromString($uuid)));
    }
}
