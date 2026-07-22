<?php

declare(strict_types=1);

namespace Drupal\support_ticket\StateMachine;

/**
 * Enforces allowed ticket status transitions.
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

  /**
   * Target statuses that can be applied in bulk from the list page.
   *
   * @return array<string, string>
   *   Keys are target status values; values are machine-readable action ids.
   */
  public function getBulkTargetStatuses(): array {
    return [
      'In Progress' => 'In Progress',
      'Resolved' => 'Resolved',
      'Closed' => 'Closed',
      'Cancelled' => 'Cancelled',
    ];
  }

}
