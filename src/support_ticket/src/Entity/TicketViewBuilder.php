<?php

declare(strict_types=1);

namespace Drupal\support_ticket\Entity;

use Drupal\Core\Datetime\DateFormatterInterface;
use Drupal\Core\Entity\EntityDisplayRepositoryInterface;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\EntityRepositoryInterface;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Entity\EntityViewBuilder;
use Drupal\Core\Language\LanguageManagerInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\Theme\Registry;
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
    EntityRepositoryInterface $entity_repository,
    LanguageManagerInterface $language_manager,
    Registry $theme_registry,
    EntityDisplayRepositoryInterface $entity_display_repository,
    protected readonly TicketCommentRenderer $commentRenderer,
    protected readonly TicketStateMachine $stateMachine,
    protected readonly AccountProxyInterface $currentUser,
    protected readonly DateFormatterInterface $dateFormatter,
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
      $container->get('date.formatter'),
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

    $description = $build['description'] ?? NULL;
    unset($build['description']);

    if ($description === NULL) {
      $description = [
        '#type' => 'processed_text',
        '#text' => $entity->getDescription(),
        '#format' => filter_fallback_format(),
      ];
    }

    // Fields rendered explicitly in the detail template.
    foreach (['title', 'priority', 'status', 'assigned_to', 'created_by', 'created', 'changed'] as $field_name) {
      unset($build[$field_name]);
    }

    $assigned = $entity->get('assigned_to')->entity;
    $created_by = $entity->get('created_by')->entity;

    $meta = [
      '#type' => 'container',
      '#attributes' => ['class' => ['support-ticket-detail__meta']],
      'assigned' => $this->buildMetaItem(
        (string) $this->t('Assigned to'),
        $assigned ? $assigned->getDisplayName() : (string) $this->t('Unassigned'),
      ),
      'created_by' => $this->buildMetaItem(
        (string) $this->t('Created by'),
        $created_by ? $created_by->getDisplayName() : (string) $this->t('Unknown'),
      ),
      'created' => $this->buildMetaItem(
        (string) $this->t('Created'),
        $this->dateFormatter->format((int) $entity->get('created')->value, 'short'),
      ),
      'updated' => $this->buildMetaItem(
        (string) $this->t('Updated'),
        $this->dateFormatter->format($entity->getChangedTime(), 'short'),
      ),
    ];

    $actions = [
      '#type' => 'container',
      '#attributes' => ['class' => ['support-ticket-detail__actions']],
      'edit' => [
        '#type' => 'link',
        '#title' => $this->t('Edit ticket'),
        '#url' => $entity->toUrl('edit-form'),
        '#attributes' => ['class' => ['button']],
        '#access' => $entity->access('update'),
      ],
    ];

    $can_transition = $this->currentUser->hasPermission('transition support ticket status')
      || $this->currentUser->hasPermission('administer support tickets');
    if ($can_transition && $this->stateMachine->getAllowedTransitions($entity->getStatus()) !== []) {
      $actions['transition'] = [
        '#type' => 'link',
        '#title' => $this->t('Change status'),
        '#url' => Url::fromRoute('entity.ticket.transition', ['ticket' => $entity->id()]),
        '#attributes' => ['class' => ['button']],
      ];
    }

    $comments = $this->commentRenderer->build($entity, TRUE);

    $cache = $build['#cache'] ?? [];
    $cache['tags'] = array_values(array_unique(array_merge(
      $cache['tags'] ?? [],
      [
        'ticket:' . $entity->id(),
        'support_ticket:ticket:' . $entity->id() . ':comments',
      ],
    )));
    $cache['contexts'] = array_values(array_unique(array_merge(
      $cache['contexts'] ?? [],
      ['user.permissions'],
    )));
    $cache['max-age'] = 0;

    return [
      '#theme' => 'support_ticket_detail',
      '#attached' => [
        'library' => ['support_ticket/ticket'],
      ],
      '#cache' => $cache,
      '#title' => $entity->getTitle(),
      '#status' => $entity->getStatus(),
      '#status_class' => $this->statusSlug($entity->getStatus()),
      '#priority' => $entity->getPriority(),
      'description' => $description,
      'meta' => $meta,
      'actions' => $actions,
      'comments' => $comments,
    ];
  }

  /**
   * Builds a labelled metadata row for the detail template.
   *
   * @return array<string, mixed>
   *   A render array.
   */
  private function buildMetaItem(string $label, string $value): array {
    return [
      '#type' => 'container',
      '#attributes' => ['class' => ['support-ticket-detail__meta-item']],
      'label' => [
        '#type' => 'html_tag',
        '#tag' => 'span',
        '#value' => $label,
        '#attributes' => ['class' => ['support-ticket-detail__meta-label']],
      ],
      'value' => [
        '#type' => 'html_tag',
        '#tag' => 'span',
        '#value' => $value,
        '#attributes' => ['class' => ['support-ticket-detail__meta-value']],
      ],
    ];
  }

  /**
   * Converts a label to a CSS-safe slug.
   */
  private function statusSlug(string $value): string {
    return strtolower(str_replace(' ', '-', $value));
  }

}
