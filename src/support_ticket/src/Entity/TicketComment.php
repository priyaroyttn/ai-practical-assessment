<?php

declare(strict_types=1);

namespace Drupal\support_ticket\Entity;

use Drupal\Core\Entity\Attribute\ContentEntityType;
use Drupal\Core\Entity\ContentEntityBase;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Entity\Routing\AdminHtmlRouteProvider;
use Drupal\Core\Field\BaseFieldDefinition;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\support_ticket\Form\TicketCommentDeleteForm;
use Drupal\support_ticket\Form\TicketCommentForm;
use Drupal\user\EntityOwnerTrait;

/**
 * Defines the TicketComment entity.
 */
#[ContentEntityType(
  id: 'ticket_comment',
  label: new TranslatableMarkup('Ticket comment'),
  label_collection: new TranslatableMarkup('Ticket comments'),
  label_singular: new TranslatableMarkup('ticket comment'),
  label_plural: new TranslatableMarkup('ticket comments'),
  entity_keys: [
    'id' => 'id',
    'uuid' => 'uuid',
    'label' => 'message',
    'owner' => 'created_by',
    'created' => 'created',
  ],
  handlers: [
    'list_builder' => TicketCommentListBuilder::class,
    'view_builder' => 'Drupal\Core\Entity\EntityViewBuilder',
    'access' => TicketCommentAccessControlHandler::class,
    'form' => [
      'default' => TicketCommentForm::class,
      'add' => TicketCommentForm::class,
      'edit' => TicketCommentForm::class,
      'delete' => TicketCommentDeleteForm::class,
    ],
    'route_provider' => [
      'html' => AdminHtmlRouteProvider::class,
    ],
  ],
  links: [
    'canonical' => '/admin/content/support-ticket-comments/{ticket_comment}',
    'add-form' => '/admin/content/support-ticket-comments/add',
    'edit-form' => '/admin/content/support-ticket-comments/{ticket_comment}/edit',
    'delete-form' => '/admin/content/support-ticket-comments/{ticket_comment}/delete',
    'collection' => '/admin/content/support-ticket-comments',
  ],
  collection_permission: 'view support ticket comments',
  base_table: 'support_ticket_comment',
  label_count: [
    'singular' => '@count comment',
    'plural' => '@count comments',
  ],
  field_ui_base_route: 'entity.ticket_comment.collection',
)]
final class TicketComment extends ContentEntityBase implements TicketCommentInterface {

  use EntityOwnerTrait;

  /**
   * {@inheritdoc}
   */
  public static function baseFieldDefinitions(EntityTypeInterface $entity_type): array {
    $fields = parent::baseFieldDefinitions($entity_type);

    $fields['ticket_id'] = BaseFieldDefinition::create('entity_reference')
      ->setLabel(new TranslatableMarkup('Ticket'))
      ->setRequired(TRUE)
      ->setSetting('target_type', 'ticket')
      ->setSetting('handler', 'default')
      ->setDisplayOptions('view', [
        'type' => 'entity_reference_label',
        'weight' => -10,
      ])
      ->setDisplayOptions('form', [
        'type' => 'entity_reference_autocomplete',
        'weight' => -10,
        'settings' => [
          'match_operator' => 'CONTAINS',
          'size' => 60,
          'placeholder' => '',
        ],
      ])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayConfigurable('view', TRUE);

    $fields['message'] = BaseFieldDefinition::create('text_long')
      ->setLabel(new TranslatableMarkup('Message'))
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

    $fields['created_by'] = BaseFieldDefinition::create('entity_reference')
      ->setLabel(new TranslatableMarkup('Created by'))
      ->setRequired(TRUE)
      ->setSetting('target_type', 'user')
      ->setSetting('handler', 'default')
      ->setDisplayOptions('view', [
        'type' => 'entity_reference_label',
        'weight' => -8,
      ])
      ->setDisplayOptions('form', [
        'type' => 'entity_reference_autocomplete',
        'weight' => -8,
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
      ->setDescription(new TranslatableMarkup('The time the comment was posted.'))
      ->setDisplayOptions('view', [
        'type' => 'timestamp',
        'weight' => -7,
      ])
      ->setDisplayConfigurable('view', TRUE);

    return $fields;
  }

  /**
   * {@inheritdoc}
   */
  public function getTicketId(): int {
    return (int) $this->get('ticket_id')->target_id;
  }

  /**
   * {@inheritdoc}
   */
  public function setTicketId(int $ticket_id): static {
    $this->set('ticket_id', $ticket_id);
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function getMessage(): string {
    return $this->get('message')->value ?? '';
  }

  /**
   * {@inheritdoc}
   */
  public function setMessage(string $message): static {
    $this->set('message', $message);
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
  public function getCreatedTime(): ?int {
    $value = $this->get('created')->value;
    return $value !== NULL ? (int) $value : NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function setCreatedTime(int $timestamp): static {
    $this->set('created', $timestamp);
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function label(): ?string {
    $message = trim($this->getMessage());
    if ($message === '') {
      return NULL;
    }

    if (mb_strlen($message) > 80) {
      return mb_substr($message, 0, 77) . '...';
    }

    return $message;
  }

}
