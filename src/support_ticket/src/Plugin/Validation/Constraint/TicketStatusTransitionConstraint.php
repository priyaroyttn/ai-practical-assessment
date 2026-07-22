<?php

declare(strict_types=1);

namespace Drupal\support_ticket\Plugin\Validation\Constraint;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Validation\Attribute\Constraint;
use Symfony\Component\Validator\Constraint as SymfonyConstraint;

/**
 * Validates ticket status transitions against the workflow state machine.
 */
#[Constraint(
  id: 'TicketStatusTransition',
  label: new TranslatableMarkup('Ticket status transition', [], ['context' => 'Validation']),
  type: 'entity:ticket',
)]
final class TicketStatusTransitionConstraint extends SymfonyConstraint {

  /**
   * Message shown when a status transition is not allowed.
   */
  public string $message = 'Cannot transition from %from to %to.';

}
