<?php

namespace App\Tests\Unit;

use App\SharedBundle\Enum\OrderStatus;
use PHPUnit\Framework\TestCase;

final class OrderStatusTest extends TestCase
{
    /**
     * @dataProvider allowedTransitions
     */
    public function testAllowsValidTransitions(OrderStatus $from, OrderStatus $to): void
    {
        self::assertTrue($from->canTransitionTo($to));
    }

    /**
     * @dataProvider forbiddenTransitions
     */
    public function testRejectsInvalidTransitions(OrderStatus $from, OrderStatus $to): void
    {
        self::assertFalse($from->canTransitionTo($to));
    }

    /** @return iterable<string, array{OrderStatus, OrderStatus}> */
    public function allowedTransitions(): iterable
    {
        yield 'pending to confirmed' => [OrderStatus::PENDING, OrderStatus::CONFIRMED];
        yield 'pending to rejected' => [OrderStatus::PENDING, OrderStatus::REJECTED];
        yield 'confirmed to cancelling' => [OrderStatus::CONFIRMED, OrderStatus::CANCELLING];
        yield 'cancelling to cancelled' => [OrderStatus::CANCELLING, OrderStatus::CANCELLED];
    }

    /** @return iterable<string, array{OrderStatus, OrderStatus}> */
    public function forbiddenTransitions(): iterable
    {
        yield 'pending to cancelling' => [OrderStatus::PENDING, OrderStatus::CANCELLING];
        yield 'pending to cancelled' => [OrderStatus::PENDING, OrderStatus::CANCELLED];
        yield 'confirmed to pending' => [OrderStatus::CONFIRMED, OrderStatus::PENDING];
        yield 'confirmed to rejected' => [OrderStatus::CONFIRMED, OrderStatus::REJECTED];
        yield 'confirmed to cancelled' => [OrderStatus::CONFIRMED, OrderStatus::CANCELLED];
        yield 'rejected to confirmed' => [OrderStatus::REJECTED, OrderStatus::CONFIRMED];
        yield 'rejected to cancelling' => [OrderStatus::REJECTED, OrderStatus::CANCELLING];
        yield 'cancelling to confirmed' => [OrderStatus::CANCELLING, OrderStatus::CONFIRMED];
        yield 'cancelled to pending' => [OrderStatus::CANCELLED, OrderStatus::PENDING];
        yield 'cancelled to confirmed' => [OrderStatus::CANCELLED, OrderStatus::CONFIRMED];
    }
}
