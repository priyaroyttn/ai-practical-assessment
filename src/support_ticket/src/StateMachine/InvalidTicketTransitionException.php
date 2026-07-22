<?php

declare(strict_types=1);

namespace Drupal\support_ticket\StateMachine;

/**
 * Thrown when a ticket status transition is not allowed.
 */
final class InvalidTicketTransitionException extends \InvalidArgumentException {

  /**
   * Constructs the exception.
   */
  public function __construct(string $from, string $to) {
    parent::__construct(sprintf('Cannot transition from %s to %s.', $from, $to));
  }

}
