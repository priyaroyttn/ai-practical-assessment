<?php

declare(strict_types=1);

namespace Drupal\support_ticket\Plugin\Validation\Constraint;

use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\support_ticket\Entity\TicketInterface;
use Drupal\support_ticket\StateMachine\TicketStateMachine;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

/**
 * Validates the TicketStatusTransition constraint.
 */
final class TicketStatusTransitionConstraintValidator extends ConstraintValidator implements ContainerInjectionInterface {

  /**
   * Constructs the validator.
   */
  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly TicketStateMachine $stateMachine,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): self {
    return new self(
      $container->get('entity_type.manager'),
      $container->get('support_ticket.state_machine'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function validate(mixed $entity, Constraint $constraint): void {
    if (!$entity instanceof TicketInterface || $entity->isNew()) {
      return;
    }

    assert($constraint instanceof TicketStatusTransitionConstraint);

    $stored = $this->entityTypeManager->getStorage('ticket')->loadUnchanged($entity->id());
    if (!$stored instanceof TicketInterface) {
      return;
    }

    $from = $stored->getStatus();
    $to = $entity->getStatus();
    if ($from === $to || $this->stateMachine->isValidTransition($from, $to)) {
      return;
    }

    $this->context->buildViolation($constraint->message, [
      '%from' => $from,
      '%to' => $to,
    ])
      ->atPath('status')
      ->addViolation();
  }

}
