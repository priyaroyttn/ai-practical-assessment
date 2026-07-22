<?php

declare(strict_types=1);

namespace Drupal\support_ticket\Entity;

use Drupal\Core\Entity\Attribute\ContentEntityType;
use Drupal\Core\Entity\ContentEntityBase;
use Drupal\Core\Entity\EntityChangedTrait;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Entity\Routing\AdminHtmlRouteProvider;
use Drupal\Core\Field\BaseFieldDefinition;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\support_ticket\Form\TicketDeleteForm;
use Drupal\support_ticket\Form\TicketForm;
use Drupal\user\EntityOwnerTrait;

/**
 * Defines the Ticket entity.
 */
#[ContentEntityType(
  id: 'ticket',
  label: new TranslatableMarkup('Ticket'),
  label_collection: new TranslatableMarkup('Tickets'),
  label_singular: new TranslatableMarkup('ticket'),
  label_plural: new TranslatableMarkup('tickets'),
  entity_keys: [
    'id' => 'id',
    'uuid' => 'uuid',
    'label' => 'title',
    'owner' => 'created_by',
    'created' => 'created',
    'changed' => 'changed',
  ],
  handlers: [
    'list_builder' => TicketListBuilder::class,
    'view_builder' => 'Drupal\Core\Entity\EntityViewBuilder',
    'access' => TicketAccessControlHandler::class,
    'form' => [
      'default' => TicketForm::class,
      'add' => TicketForm::class,
      'edit' => TicketForm::class,
      'delete' => TicketDeleteForm::class,
    ],
    'route_provider' => [
      'html' => AdminHtmlRouteProvider::class,
    ],
  ],
  links: [
    'canonical' => '/support-ticket/{ticket}',
    'add-form' => '/admin/content/support-tickets/add',
    'edit-form' => '/support-ticket/{ticket}/edit',
    'delete-form' => '/support-ticket/{ticket}/delete',
    'collection' => '/admin/content/support-tickets',
  ],
  collection_permission: 'view support tickets',
  base_table: 'support_ticket',
  constraints: [
    'TicketStatusTransition' => [],
  ],
  label_count: [
    'singular' => '@count ticket',
    'plural' => '@count tickets',
  ],
  field_ui_base_route: 'entity.ticket.collection',
)]
class Ticket extends ContentEntityBase implements TicketInterface {

  use EntityChangedTrait;
  use EntityOwnerTrait;

  /**
   * Allowed priority values.
   *
   * @return array<string, string>
   */
  public static function priorityAllowedValues(): array {
    return [
      'Low' => (string) new TranslatableMarkup('Low'),
      'Medium' => (string) new TranslatableMarkup('Medium'),
      'High' => (string) new TranslatableMarkup('High'),
      'Critical' => (string) new TranslatableMarkup('Critical'),
    ];
  }

  /**
   * Allowed status values.
   *
   * @return array<string, string>
   */
  public static function statusAllowedValues(): array {
    return [
      'Open' => (string) new TranslatableMarkup('Open'),
      'In Progress' => (string) new TranslatableMarkup('In Progress'),
      'Resolved' => (string) new TranslatableMarkup('Resolved'),
      'Closed' => (string) new TranslatableMarkup('Closed'),
      'Cancelled' => (string) new TranslatableMarkup('Cancelled'),
    ];
  }

  /**
   * Status values allowed when creating a ticket (always starts Open).
   *
   * @return array<string, string>
   */
  public static function initialStatusAllowedValues(): array {
    return [
      'Open' => (string) new TranslatableMarkup('Open'),
    ];
  }

  /**
   * The default status for new tickets.
   */
  public static function getInitialStatus(): string {
    return 'Open';
  }

  /**
   * {@inheritdoc}
   */
  public static function baseFieldDefinitions(EntityTypeInterface $entity_type): array {
    $fields = parent::baseFieldDefinitions($entity_type);

    $fields['title'] = BaseFieldDefinition::create('string')
      ->setLabel(new TranslatableMarkup('Title'))
      ->setRequired(TRUE)
      ->setSetting('max_length', 255)
      ->setDisplayOptions('view', [
        'label' => 'hidden',
        'type' => 'string',
        'weight' => -10,
      ])
      ->setDisplayOptions('form', [
        'type' => 'string_textfield',
        'weight' => -10,
      ])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayConfigurable('view', TRUE);

    $fields['description'] = BaseFieldDefinition::create('text_long')
      ->setLabel(new TranslatableMarkup('Description'))
      ->setRequired(TRUE)
      ->setDisplayOptions('view', [
        'type' => 'text_default',
        'weight' => -9,
      ])
      ->setDisplayOptions('form', [
        'type' => 'text_textarea',
        'weight' => -9,
      ])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayConfigurable('view', TRUE);

    $fields['priority'] = BaseFieldDefinition::create('list_string')
      ->setLabel(new TranslatableMarkup('Priority'))
      ->setRequired(TRUE)
      ->setSetting('allowed_values_function', [self::class, 'priorityAllowedValues'])
      ->setDefaultValue('Medium')
      ->setDisplayOptions('view', [
        'type' => 'string',
        'weight' => -8,
      ])
      ->setDisplayOptions('form', [
        'type' => 'options_select',
        'weight' => -8,
      ])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayConfigurable('view', TRUE);

    $fields['status'] = BaseFieldDefinition::create('list_string')
      ->setLabel(new TranslatableMarkup('Status'))
      ->setRequired(TRUE)
      ->setSetting('allowed_values_function', [self::class, 'statusAllowedValues'])
      ->setDefaultValue('Open')
      ->setDisplayOptions('view', [
        'type' => 'string',
        'weight' => -7,
      ])
      ->setDisplayOptions('form', [
        'type' => 'options_select',
        'weight' => -7,
      ])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayConfigurable('view', TRUE);

    $fields['assigned_to'] = BaseFieldDefinition::create('entity_reference')
      ->setLabel(new TranslatableMarkup('Assigned to'))
      ->setSetting('target_type', 'user')
      ->setSetting('handler', 'default')
      ->setDisplayOptions('view', [
        'type' => 'entity_reference_label',
        'weight' => -6,
      ])
      ->setDisplayOptions('form', [
        'type' => 'entity_reference_autocomplete',
        'weight' => -6,
        'settings' => [
          'match_operator' => 'CONTAINS',
          'size' => 60,
          'placeholder' => '',
        ],
      ])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayConfigurable('view', TRUE);

    $fields['created_by'] = BaseFieldDefinition::create('entity_reference')
      ->setLabel(new TranslatableMarkup('Created by'))
      ->setRequired(TRUE)
      ->setSetting('target_type', 'user')
      ->setSetting('handler', 'default')
      ->setDisplayOptions('view', [
        'type' => 'entity_reference_label',
        'weight' => -5,
      ])
      ->setDisplayOptions('form', [
        'type' => 'entity_reference_autocomplete',
        'weight' => -5,
        'settings' => [
          'match_operator' => 'CONTAINS',
          'size' => 60,
          'placeholder' => '',
        ],
      ])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayConfigurable('view', TRUE);

    $fields['created'] = BaseFieldDefinition::create('created')
      ->setLabel(new TranslatableMarkup('Created'))
      ->setDescription(new TranslatableMarkup('The time the ticket was created.'))
      ->setDisplayOptions('view', [
        'type' => 'timestamp',
        'weight' => -4,
      ])
      ->setDisplayConfigurable('view', TRUE);

    $fields['changed'] = BaseFieldDefinition::create('changed')
      ->setLabel(new TranslatableMarkup('Updated'))
      ->setDescription(new TranslatableMarkup('The time the ticket was last updated.'))
      ->setDisplayOptions('view', [
        'type' => 'timestamp',
        'weight' => -3,
      ])
      ->setDisplayConfigurable('view', TRUE);

    return $fields;
  }

  /**
   * {@inheritdoc}
   */
  public function getTitle(): string {
    return $this->get('title')->value ?? '';
  }

  /**
   * {@inheritdoc}
   */
  public function setTitle(string $title): static {
    $this->set('title', $title);
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function getDescription(): string {
    return $this->get('description')->value ?? '';
  }

  /**
   * {@inheritdoc}
   */
  public function setDescription(string $description): static {
    $this->set('description', $description);
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function getPriority(): string {
    return $this->get('priority')->value ?? 'Medium';
  }

  /**
   * {@inheritdoc}
   */
  public function setPriority(string $priority): static {
    $this->set('priority', $priority);
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function getStatus(): string {
    return $this->get('status')->value ?? 'Open';
  }

  /**
   * {@inheritdoc}
   */
  public function setStatus(string $status): static {
    $this->set('status', $status);
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function getAssignedToId(): ?int {
    $target_id = $this->get('assigned_to')->target_id;
    return $target_id !== NULL ? (int) $target_id : NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function setAssignedToId(?int $uid): static {
    $this->set('assigned_to', $uid);
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function getCreatedById(): int {
    return (int) $this->get('created_by')->target_id;
  }

  /**
   * {@inheritdoc}
   */
  public function setCreatedById(int $uid): static {
    $this->set('created_by', $uid);
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function label(): ?string {
    return $this->getTitle() ?: NULL;
  }

}
