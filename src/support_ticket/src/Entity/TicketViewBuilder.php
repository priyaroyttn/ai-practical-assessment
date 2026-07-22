<?php

declare(strict_types=1);

namespace Drupal\support_ticket\Entity;

use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Entity\EntityViewBuilder;
use Drupal\support_ticket\Service\TicketCommentRenderer;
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

    $build['comments'] = $this->commentRenderer->build($entity, TRUE);
    $build['comments']['#weight'] = 100;

    return $build;
  }

}
