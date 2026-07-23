<?php

declare(strict_types=1);

namespace Drupal\support_ticket\Form;

use Drupal\Core\Entity\ContentEntityForm;
use Drupal\Core\Form\FormStateInterface;
use Drupal\support_ticket\Entity\TicketCommentInterface;
use Drupal\support_ticket\Entity\TicketInterface;

/**
 * Form handler for TicketComment add and edit forms.
 */
final class TicketCommentForm extends ContentEntityForm {

  /**
   * {@inheritdoc}
   */
  public function form(array $form, FormStateInterface $form_state): array {
    $form = parent::form($form, $form_state);
    /** @var \Drupal\support_ticket\Entity\TicketCommentInterface $comment */
    $comment = $this->entity;

    $form['#attached']['library'][] = 'support_ticket/ticket';
    $form['#attributes']['class'][] = 'support-ticket-form';
    $form['#attributes']['class'][] = 'support-ticket-comment-form';

    $form['ticket_id']['#access'] = FALSE;

    if ($comment->isNew()) {
      $form['created_by']['#access'] = FALSE;

      // Hidden reference widgets are not submitted (#access FALSE), so persist the
      // parent ticket ID via a value element that is always included in POST.
      $ticket_id = (int) ($comment->get('ticket_id')->target_id ?? 0);
      $form['support_ticket_parent_ticket_id'] = [
        '#type' => 'value',
        '#value' => $ticket_id,
      ];

      return $form;
    }

    $form['created_by']['#disabled'] = TRUE;

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  protected function actions(array $form, FormStateInterface $form_state): array {
    $actions = parent::actions($form, $form_state);

    if ($this->entity->isNew()) {
      $actions['submit']['#value'] = $this->t('Add comment');
    }

    return $actions;
  }

  /**
   * {@inheritdoc}
   */
  public function buildEntity(array $form, FormStateInterface $form_state) {
    /** @var \Drupal\support_ticket\Entity\TicketCommentInterface $entity */
    $entity = parent::buildEntity($form, $form_state);

    if ($entity->isNew()) {
      if ($entity->get('ticket_id')->isEmpty()) {
        $ticket_id = (int) $form_state->getValue('support_ticket_parent_ticket_id');
        if ($ticket_id > 0) {
          $entity->setTicketId($ticket_id);
        }
      }

      if ($entity->get('created_by')->isEmpty()) {
        $entity->setCreatedById((int) $this->currentUser()->id());
      }
    }

    return $entity;
  }

  /**
   * {@inheritdoc}
   */
  protected function prepareEntity(): void {
    parent::prepareEntity();
    /** @var \Drupal\support_ticket\Entity\TicketCommentInterface $comment */
    $comment = $this->entity;

    if ($comment->isNew() && $comment->get('created_by')->isEmpty()) {
      $comment->setCreatedById((int) $this->currentUser()->id());
    }
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    parent::validateForm($form, $form_state);

    if (!$this->entity->isNew()) {
      return;
    }

    $ticket_id = (int) $form_state->getValue('support_ticket_parent_ticket_id');
    if ($ticket_id <= 0 && $this->entity->get('ticket_id')->isEmpty()) {
      $form_state->setErrorByName(
        'message',
        $this->t('Cannot add a comment without a parent ticket.')
      );
    }
  }

  /**
   * {@inheritdoc}
   */
  public function save(array $form, FormStateInterface $form_state): int {
    /** @var \Drupal\support_ticket\Entity\TicketCommentInterface $comment */
    $comment = $this->entity;
    $is_new = $comment->isNew();

    if ($is_new && $comment->get('ticket_id')->isEmpty()) {
      $ticket_id = (int) $form_state->getValue('support_ticket_parent_ticket_id');
      if ($ticket_id > 0) {
        $comment->setTicketId($ticket_id);
      }
    }

    $result = parent::save($form, $form_state);

    if ($is_new) {
      $this->messenger()->addStatus($this->t('Comment added.'));
    }
    else {
      $this->messenger()->addStatus($this->t('Comment has been updated.'));
    }

    $ticket = $comment->get('ticket_id')->entity;
    if ($ticket instanceof TicketInterface) {
      $form_state->setRedirectUrl($ticket->toUrl('canonical'));
    }
    else {
      $form_state->setRedirectUrl($comment->toUrl('canonical'));
    }

    return $result;
  }

}
