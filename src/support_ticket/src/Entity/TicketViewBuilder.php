<?php

declare(strict_types=1);

namespace Drupal\support_ticket\Entity;

use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Entity\EntityViewBuilder;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\Url;
use Drupal\support_ticket\Service\TicketCommentRenderer;
use Drupal\support_ticket\StateMachine\TicketStateMachine;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * View builder for Ticket entities.
 */
final class TicketViewBuilder extends EntityViewBuilder {

  /**
   * Constructs a TicketViewBuilder.
   */
  public function __construct(
    EntityTypeInterface $entity_type,
    $entity_repository,
    $language_manager,
    $theme_registry,
    $entity_display_repository,
    protected readonly TicketCommentRenderer $commentRenderer,
    protected readonly TicketStateMachine $stateMachine,
    protected readonly AccountProxyInterface $currentUser,
  ) {
    parent::__construct(
      $entity_type,
      $entity_repository,
      $language_manager,
      $theme_registry,
      $entity_display_repository,
    );
  }

  /**
   * {@inheritdoc}
   */
  public static function createInstance(ContainerInterface $container, EntityTypeInterface $entity_type): static {
    return new static(
      $entity_type,
      $container->get('entity.repository'),
      $container->get('language_manager'),
      $container->get('theme.registry'),
      $container->get('entity_display.repository'),
      $container->get('support_ticket.comment_renderer'),
      $container->get('support_ticket.state_machine'),
      $container->get('current_user'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function view(EntityInterface $entity, $view_mode = 'full', $langcode = NULL): array {
    $build = parent::view($entity, $view_mode, $langcode);

    if (!$entity instanceof TicketInterface) {
      return $build;
    }

    $build['#attached']['library'][] = 'support_ticket/ticket';

    $build['ticket_actions'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['support-ticket-actions']],
      '#weight' => 50,
      'edit' => [
        '#type' => 'link',
        '#title' => $this->t('Edit ticket'),
        '#url' => $entity->toUrl('edit-form'),
        '#attributes' => ['class' => ['button']],
        '#access' => $entity->access('update'),
      ],
    ];

    // Offer a dedicated status-change control only when transitions are allowed
    // and the current user may perform them.
    $can_transition = $this->currentUser->hasPermission('transition support ticket status')
      || $this->currentUser->hasPermission('administer support tickets');
    if ($can_transition && $this->stateMachine->getAllowedTransitions($entity->getStatus()) !== []) {
      $build['ticket_actions']['transition'] = [
        '#type' => 'link',
        '#title' => $this->t('Change status'),
        '#url' => Url::fromRoute('entity.ticket.transition', ['ticket' => $entity->id()]),
        '#attributes' => ['class' => ['button']],
      ];
    }

    $build['comments'] = $this->commentRenderer->build($entity, TRUE);
    $build['comments']['#weight'] = 100;

    return $build;
  }

}
