<?php

declare(strict_types=1);

namespace Drupal\support_ticket\Entity;

use Drupal\Core\Datetime\DateFormatterInterface;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\EntityListBuilder;
use Drupal\Core\Entity\EntityStorageInterface;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Form\FormBuilderInterface;
use Drupal\Core\Link;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\Url;
use Drupal\support_ticket\Form\TicketListFilterForm;
use Symfony\Component\HttpFoundation\RequestStack;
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
    protected readonly RequestStack $requestStack,
    protected readonly FormBuilderInterface $formBuilder,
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
      $container->get('request_stack'),
      $container->get('form_builder'),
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

    $build['filter_form'] = $this->formBuilder->getForm(TicketListFilterForm::class);
    $build['filter_form']['#weight'] = -10;

    $build += parent::render();

    if (empty($this->getEntityIds())) {
      $build['table']['#empty'] = $this->hasActiveFilters()
        ? $this->t('No tickets match your search. Try different keywords or clear the filters.')
        : (isset($build['add_ticket'])
          ? $this->t('No tickets yet. Use the Add ticket button above to create one.')
          : $this->t('No tickets yet.'));
    }

    // Recalculated results depend on the query-string filters.
    $build['#cache']['contexts'][] = 'url.query_args:keyword';
    $build['#cache']['contexts'][] = 'url.query_args:status';
    $build['#attached']['library'][] = 'support_ticket/ticket';

    return $build;
  }

  /**
   * {@inheritdoc}
   *
   * Applies keyword and status filters from the request query string using the
   * entity query API (parameterised; no raw SQL).
   */
  protected function getEntityIds(): array {
    $query = $this->getStorage()->getQuery()
      ->accessCheck(TRUE)
      ->sort('changed', 'DESC');

    [$keyword, $status] = $this->getActiveFilters();

    if ($keyword !== '') {
      $keyword_group = $query->orConditionGroup()
        ->condition('title', $keyword, 'CONTAINS')
        ->condition('description', $keyword, 'CONTAINS');
      $query->condition($keyword_group);
    }

    if ($status !== '') {
      $query->condition('status', $status);
    }

    if ($this->limit) {
      $query->pager($this->limit);
    }

    return $query->execute();
  }

  /**
   * Returns the sanitised active filters as [keyword, status].
   *
   * @return array{0: string, 1: string}
   */
  private function getActiveFilters(): array {
    $request = $this->requestStack->getCurrentRequest();
    if ($request === NULL) {
      return ['', ''];
    }

    $keyword = trim((string) $request->query->get('keyword', ''));

    $status = (string) $request->query->get('status', '');
    // Only honour a status that is a valid allowed value.
    if ($status !== '' && !array_key_exists($status, Ticket::statusAllowedValues())) {
      $status = '';
    }

    return [$keyword, $status];
  }

  /**
   * Whether any valid filter is currently active.
   */
  private function hasActiveFilters(): bool {
    [$keyword, $status] = $this->getActiveFilters();
    return $keyword !== '' || $status !== '';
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
