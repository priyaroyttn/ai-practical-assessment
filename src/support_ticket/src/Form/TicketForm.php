<?php

declare(strict_types=1);

namespace Drupal\support_ticket\Form;

use Drupal\Core\Entity\ContentEntityForm;
use Drupal\Core\Form\FormStateInterface;
use Drupal\support_ticket\Entity\Ticket;
use Drupal\support_ticket\Entity\TicketInterface;
use Drupal\support_ticket\Service\TicketCommentRenderer;
use Drupal\support_ticket\StateMachine\TicketStateMachine;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Form handler for Ticket add and edit forms.
 */
final class TicketForm extends ContentEntityForm {

  /**
   * The ticket state machine.
   */
  protected TicketStateMachine $stateMachine;

  /**
   * The ticket comment renderer.
   */
  protected TicketCommentRenderer $commentRenderer;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): self {
    $instance = parent::create($container);
    $instance->stateMachine = $container->get('support_ticket.state_machine');
    $instance->commentRenderer = $container->get('support_ticket.comment_renderer');
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function form(array $form, FormStateInterface $form_state): array {
    $form = parent::form($form, $form_state);
    /** @var \Drupal\support_ticket\Entity\TicketInterface $ticket */
    $ticket = $this->entity;

    $form['#attached']['library'][] = 'support_ticket/ticket';
    $form['#attributes']['class'][] = 'support-ticket-form';
    $form['#attributes']['class'][] = 'support-ticket-ticket-form';

    if ($ticket->isNew()) {
      $form['created_by']['#access'] = FALSE;
      $form['status']['#access'] = FALSE;
      return $form;
    }

    // Edit: the status field is only editable for users allowed to transition
    // ticket status; invalid transitions fail entity validation on save.
    $can_transition = $this->currentUser()->hasPermission('transition support ticket status')
      || $this->currentUser()->hasPermission('administer support tickets');
    $form['status']['#access'] = $can_transition;

    if ($can_transition) {
      $allowed = $this->stateMachine->getAllowedTransitions($ticket->getStatus());
      if ($allowed !== []) {
        $form['status']['#description'] = $this->t('Allowed next statuses: @statuses.', [
          '@statuses' => implode(', ', $allowed),
        ]);
      }
      else {
        $form['status']['#description'] = $this->t('This ticket status cannot be changed further.');
      }
    }

    $form['ticket_comments'] = $this->commentRenderer->build($ticket, FALSE);
    $form['ticket_comments']['#weight'] = 100;
    $form['ticket_comments']['#tree'] = TRUE;

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  protected function prepareEntity(): void {
    parent::prepareEntity();
    /** @var \Drupal\support_ticket\Entity\TicketInterface $ticket */
    $ticket = $this->entity;

    if ($ticket->isNew()) {
      if ($ticket->get('created_by')->isEmpty()) {
        $ticket->setCreatedById((int) $this->currentUser()->id());
      }
      $ticket->setStatus(Ticket::getInitialStatus());
    }
  }

  /**
   * {@inheritdoc}
   */
  public function save(array $form, FormStateInterface $form_state): int {
    /** @var \Drupal\support_ticket\Entity\TicketInterface $ticket */
    $ticket = $this->entity;
    $is_new = $ticket->isNew();
    $result = parent::save($form, $form_state);

    if ($is_new) {
      $this->messenger()->addStatus($this->t('Ticket %title has been created.', [
        '%title' => $ticket->getTitle(),
      ]));
    }
    else {
      $this->messenger()->addStatus($this->t('Ticket %title has been updated.', [
        '%title' => $ticket->getTitle(),
      ]));
    }

    $form_state->setRedirectUrl($ticket->toUrl('canonical'));

    return $result;
  }

}
