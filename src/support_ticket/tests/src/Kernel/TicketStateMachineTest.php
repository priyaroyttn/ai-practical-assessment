<?php

declare(strict_types=1);

namespace Drupal\Tests\support_ticket\Kernel;

use Drupal\Core\Entity\EntityStorageException;
use Drupal\support_ticket\StateMachine\InvalidTicketTransitionException;
use Drupal\support_ticket\StateMachine\TicketStateMachine;

/**
 * Kernel tests for ticket status transitions (service + entity enforcement).
 *
 * @group support_ticket
 * @coversDefaultClass \Drupal\support_ticket\StateMachine\TicketStateMachine
 */
final class TicketStateMachineTest extends SupportTicketKernelTestBase {

  /**
   * The state machine under test.
   */
  private TicketStateMachine $stateMachine;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->stateMachine = $this->container->get('support_ticket.state_machine');
  }

  /**
   * @covers ::isValidTransition
   * @covers ::assertTransition
   * @dataProvider validTransitionProvider
   */
  public function testValidTransitionsOnService(string $from, string $to): void {
    $this->assertTrue($this->stateMachine->isValidTransition($from, $to));
    $this->stateMachine->assertTransition($from, $to);
  }

  /**
   * @covers ::isValidTransition
   * @covers ::assertTransition
   * @dataProvider representativeInvalidTransitionProvider
   */
  public function testInvalidTransitionsOnService(string $from, string $to): void {
    $this->assertFalse($this->stateMachine->isValidTransition($from, $to));
    $this->expectException(InvalidTicketTransitionException::class);
    $this->stateMachine->assertTransition($from, $to);
  }

  /**
   * @covers ::isValidTransition
   * @dataProvider validTransitionProvider
   */
  public function testValidTransitionsPersistOnEntity(string $from, string $to): void {
    $ticket = $this->createTicket(['status' => $from]);
    $ticket = $this->loadTicketUnchanged((int) $ticket->id());
    $ticket->setStatus($to);

    $this->assertCount(0, $ticket->validate());
    $ticket->save();

    $reloaded = $this->loadTicketUnchanged((int) $ticket->id());
    $this->assertSame($to, $reloaded->getStatus());
  }

  /**
   * @dataProvider representativeInvalidTransitionProvider
   */
  public function testInvalidTransitionsRejectedOnEntity(string $from, string $to): void {
    $ticket = $this->createTicket(['status' => $from]);
    $ticket = $this->loadTicketUnchanged((int) $ticket->id());
    $ticket->setStatus($to);

    $violations = $ticket->validate();
    $this->assertGreaterThan(0, $violations->count(), "Expected validation failure for $from -> $to.");
    $this->assertStringContainsString('Cannot transition', (string) $violations->get(0)->getMessage());

    try {
      $ticket->save();
      $this->fail("Expected save to fail for invalid transition $from -> $to.");
    }
    catch (EntityStorageException $e) {
      $this->assertStringContainsString('Cannot transition', $e->getMessage());
    }
  }

  /**
   * Same-status updates must not trigger transition validation errors.
   */
  public function testSameStatusIsAllowedOnEntity(): void {
    $ticket = $this->createTicket(['status' => 'Open']);
    $ticket = $this->loadTicketUnchanged((int) $ticket->id());
    $ticket->setTitle('Updated title only');
    $ticket->setStatus('Open');

    $this->assertCount(0, $ticket->validate());
    $ticket->save();
    $this->assertSame('Open', $ticket->getStatus());
  }

  /**
   * Valid workflow transitions.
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
   * Representative invalid transitions called out in the test plan.
   *
   * @return array<string, array{0: string, 1: string}>
   */
  public static function representativeInvalidTransitionProvider(): array {
    return [
      'open to resolved' => ['Open', 'Resolved'],
      'open to closed' => ['Open', 'Closed'],
      'resolved to open' => ['Resolved', 'Open'],
      'resolved to in progress' => ['Resolved', 'In Progress'],
      'closed to open' => ['Closed', 'Open'],
      'closed to in progress' => ['Closed', 'In Progress'],
      'closed to resolved' => ['Closed', 'Resolved'],
      'cancelled to open' => ['Cancelled', 'Open'],
      'cancelled to in progress' => ['Cancelled', 'In Progress'],
      'cancelled to closed' => ['Cancelled', 'Closed'],
    ];
  }

}
