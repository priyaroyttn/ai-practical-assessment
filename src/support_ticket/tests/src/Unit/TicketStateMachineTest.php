<?php

declare(strict_types=1);

namespace Drupal\Tests\support_ticket\Unit;

use Drupal\support_ticket\StateMachine\InvalidTicketTransitionException;
use Drupal\support_ticket\StateMachine\TicketStateMachine;
use Drupal\Tests\UnitTestCase;

/**
 * Tests ticket status transition rules.
 *
 * @group support_ticket
 * @coversDefaultClass \Drupal\support_ticket\StateMachine\TicketStateMachine
 */
final class TicketStateMachineTest extends UnitTestCase {

  /**
   * The state machine under test.
   */
  private TicketStateMachine $stateMachine;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->stateMachine = new TicketStateMachine();
  }

  /**
   * @covers ::isValidTransition
   * @dataProvider validTransitionProvider
   */
  public function testValidTransitions(string $from, string $to): void {
    $this->assertTrue($this->stateMachine->isValidTransition($from, $to));
    $this->stateMachine->assertTransition($from, $to);
  }

  /**
   * @covers ::isValidTransition
   * @dataProvider invalidTransitionProvider
   */
  public function testInvalidTransitions(string $from, string $to): void {
    $this->assertFalse($this->stateMachine->isValidTransition($from, $to));
    $this->expectException(InvalidTicketTransitionException::class);
    $this->stateMachine->assertTransition($from, $to);
  }

  /**
   * Valid transitions.
   *
   * @return array<string, array{0: string, 1: string}>
   */
  public static function validTransitionProvider(): array {
    return [
      'open to in progress' => ['Open', 'In Progress'],
      'open to cancelled' => ['Open', 'Cancelled'],
      'in progress to resolved' => ['In Progress', 'Resolved'],
      'in progress to cancelled' => ['In Progress', 'Cancelled'],
      'resolved to closed' => ['Resolved', 'Closed'],
    ];
  }

  /**
   * Invalid transitions.
   *
   * @return array<string, array{0: string, 1: string}>
   */
  public static function invalidTransitionProvider(): array {
    $statuses = ['Open', 'In Progress', 'Resolved', 'Closed', 'Cancelled'];
    $cases = [];

    foreach ($statuses as $from) {
      foreach ($statuses as $to) {
        if ($from === $to) {
          continue;
        }
        $stateMachine = new TicketStateMachine();
        if (!$stateMachine->isValidTransition($from, $to)) {
          $cases["$from to $to"] = [$from, $to];
        }
      }
    }

    return $cases;
  }

}
