<?php

declare(strict_types=1);

namespace Drupal\support_ticket\Entity;

use Drupal\Core\Datetime\DateFormatterInterface;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\EntityListBuilder;
use Drupal\Core\Entity\EntityStorageInterface;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Link;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Defines a list builder for TicketComment entities.
 */
final class TicketCommentListBuilder extends EntityListBuilder {

  /**
   * Constructs a TicketCommentListBuilder.
   */
  public function __construct(
    EntityTypeInterface $entity_type,
    EntityStorageInterface $storage,
    protected readonly DateFormatterInterface $dateFormatter,
    protected readonly AccountProxyInterface $currentUser,
  ) {
    parent::__construct($entity_type, $storage);
  }

  /**
   * {@inheritdoc}
   */
  public static function createInstance(ContainerInterface $container, EntityTypeInterface $entity_type): static {
    return new static(
      $entity_type,
      $container->get('entity_type.manager')->getStorage($entity_type->id()),
      $container->get('date.formatter'),
      $container->get('current_user'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function render(): array {
    $build = [];

    if ($this->currentUser->hasPermission('add support ticket comments')
      || $this->currentUser->hasPermission('administer support tickets')) {
      $build['add_comment'] = [
        '#type' => 'link',
        '#title' => $this->t('Add comment'),
        '#url' => Url::fromRoute('entity.ticket_comment.add_form'),
        '#attributes' => [
          'class' => ['button', 'button--action', 'button--primary'],
        ],
        '#weight' => -20,
      ];
    }

    $build += parent::render();

    if (empty($this->getEntityIds())) {
      $build['table']['#empty'] = isset($build['add_comment'])
        ? $this->t('No comments yet. Use the Add comment button above to create one.')
        : $this->t('No comments yet.');
    }

    $build['#cache']['contexts'][] = 'user.permissions';

    return $build;
  }

  /**
   * {@inheritdoc}
   */
  public function buildHeader(): array {
    $header['ticket_id'] = $this->t('Ticket');
    $header['message'] = $this->t('Message');
    $header['created_by'] = $this->t('Author');
    $header['created'] = $this->t('Posted');
    return $header + parent::buildHeader();
  }

  /**
   * {@inheritdoc}
   */
  public function buildRow(EntityInterface $entity): array {
    /** @var \Drupal\support_ticket\Entity\TicketCommentInterface $entity */
    $ticket = $entity->get('ticket_id')->entity;
    $author = $entity->get('created_by')->entity;

    $row['ticket_id'] = $ticket instanceof TicketInterface
      ? Link::fromTextAndUrl($ticket->label() ?? $this->t('(no title)'), $ticket->toUrl('canonical'))
      : $this->t('Unknown ticket');

    $row['message'] = Link::fromTextAndUrl(
      $entity->label() ?? $this->t('(no message)'),
      $entity->toUrl('canonical')
    );
    $row['created_by'] = $author ? $author->getDisplayName() : $this->t('Unknown');
    $row['created'] = $this->dateFormatter->format($entity->getCreatedTime(), 'short');

    return $row + parent::buildRow($entity);
  }

}
