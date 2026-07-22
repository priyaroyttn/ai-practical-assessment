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
 * Defines a list builder for Ticket entities.
 */
final class TicketListBuilder extends EntityListBuilder {

  /**
   * Constructs a TicketListBuilder.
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

    if ($this->currentUser->hasPermission('create support tickets')
      || $this->currentUser->hasPermission('administer support tickets')) {
      $build['add_ticket'] = [
        '#type' => 'link',
        '#title' => $this->t('Add ticket'),
        '#url' => Url::fromRoute('entity.ticket.add_form'),
        '#attributes' => [
          'class' => ['button', 'button--action', 'button--primary'],
        ],
        '#weight' => -20,
      ];
    }

    $build += parent::render();

    if (empty($this->getEntityIds())) {
      $build['table']['#empty'] = isset($build['add_ticket'])
        ? $this->t('No tickets yet. Use the Add ticket button above to create one.')
        : $this->t('No tickets yet.');
    }

    return $build;
  }

  /**
   * {@inheritdoc}
   */
  public function buildHeader(): array {
    $header['title'] = $this->t('Title');
    $header['priority'] = $this->t('Priority');
    $header['status'] = $this->t('Status');
    $header['assigned_to'] = $this->t('Assigned to');
    $header['changed'] = $this->t('Updated');
    return $header + parent::buildHeader();
  }

  /**
   * {@inheritdoc}
   */
  public function buildRow(EntityInterface $entity): array {
    /** @var \Drupal\support_ticket\Entity\TicketInterface $entity */
    $assigned = $entity->get('assigned_to')->entity;
    $row['title'] = Link::fromTextAndUrl(
      $entity->label() ?? $this->t('(no title)'),
      $entity->toUrl('canonical')
    );
    $row['priority'] = $entity->getPriority();
    $row['status'] = $entity->getStatus();
    $row['assigned_to'] = $assigned ? $assigned->getDisplayName() : $this->t('Unassigned');
    $row['changed'] = $this->dateFormatter->format($entity->getChangedTime(), 'short');
    return $row + parent::buildRow($entity);
  }

}
