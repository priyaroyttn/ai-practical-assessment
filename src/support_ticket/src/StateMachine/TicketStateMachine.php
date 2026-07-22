<?php

declare(strict_types=1);

namespace Drupal\support_ticket\StateMachine;

/**
 * Enforces allowed ticket status transitions.
 *
 * The workflow is defined once in self::TRANSITIONS and is the single source of
 * truth for every status change. It is consumed by:
 * - TicketStatusTransitionConstraint (friendly, field-level validation for the
 *   edit form and JSON:API/REST writes), and
 * - support_ticket_entity_presave() (a hard backend guard that throws for any
 *   save arriving through any channel, e.g. programmatic entity saves).
 *
 * Creating a ticket (no prior status, defaults to Open) is always allowed:
 * callers skip validation for new entities, and same-state saves are no-ops.
 */
final class TicketStateMachine {

  /**
   * Allowed transitions keyed by current status.
   *
   * @var array<string, list<string>>
   */
  private const TRANSITIONS = [
    'Open' => ['In Progress', 'Cancelled'],
    'In Progress' => ['Resolved', 'Cancelled'],
    'Resolved' => ['Closed'],
    'Closed' => [],
    'Cancelled' => [],
  ];

  /**
   * Returns target statuses allowed from the current status.
   *
   * @return list<string>
   */
  public function getAllowedTransitions(string $current): array {
    return self::TRANSITIONS[$current] ?? [];
  }

  /**
   * Checks whether a transition is allowed.
   */
  public function isValidTransition(string $from, string $to): bool {
    return in_array($to, $this->getAllowedTransitions($from), TRUE);
  }

  /**
   * Asserts a transition is allowed.
   *
   * @throws \Drupal\support_ticket\StateMachine\InvalidTicketTransitionException
   */
  public function assertTransition(string $from, string $to): void {
    if ($from === $to) {
      return;
    }
    if (!$this->isValidTransition($from, $to)) {
      throw new InvalidTicketTransitionException($from, $to);
    }
  }

}
