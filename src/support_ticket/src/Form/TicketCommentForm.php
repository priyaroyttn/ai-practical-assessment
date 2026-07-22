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
      $form['actions']['submit']['#value'] = $this->t('Add comment');

      $ticket = $comment->get('ticket_id')->entity;
      if ($ticket instanceof TicketInterface) {
        $form['#action'] = $ticket->toUrl('canonical')->toString();
      }

      return $form;
    }

    $form['created_by']['#disabled'] = TRUE;

    return $form;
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
  public function save(array $form, FormStateInterface $form_state): int {
    /** @var \Drupal\support_ticket\Entity\TicketCommentInterface $comment */
    $comment = $this->entity;
    $is_new = $comment->isNew();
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
