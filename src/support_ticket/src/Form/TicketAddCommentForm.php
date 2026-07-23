<?php

declare(strict_types=1);

namespace Drupal\support_ticket\Form;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\Url;
use Drupal\support_ticket\Entity\TicketComment;
use Drupal\support_ticket\Entity\TicketInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Inline add-comment form for the ticket canonical page.
 *
 * The form is embedded on the ticket view but must POST to its own route so
 * submission is not processed while the entity view is being rendered.
 */
final class TicketAddCommentForm extends FormBase {

  /**
   * Constructs the form.
   */
  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly AccountProxyInterface $currentUser,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): self {
    return new static(
      $container->get('entity_type.manager'),
      $container->get('current_user'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'support_ticket_add_comment_form';
  }

  /**
   * Builds a form ID scoped to a single ticket.
   */
  private function scopedFormId(TicketInterface $ticket): string {
    return $this->getFormId() . '_' . $ticket->id();
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, ?TicketInterface $ticket = NULL): array {
    if (!$ticket instanceof TicketInterface) {
      return $form;
    }

    $form['#form_id'] = $this->scopedFormId($ticket);
    $form['#attached']['library'][] = 'support_ticket/ticket';
    $form['#attributes']['class'][] = 'support-ticket-form';
    $form['#attributes']['class'][] = 'support-ticket-comment-form';
    $form['#action'] = Url::fromRoute('support_ticket.ticket.add_comment', [
      'ticket' => $ticket->id(),
    ])->toString();

    $form_state->set('ticket', $ticket);

    $form['message'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Message'),
      '#required' => TRUE,
      '#rows' => 4,
    ];

    $form['actions'] = [
      '#type' => 'actions',
      'submit' => [
        '#type' => 'submit',
        '#value' => $this->t('Add comment'),
        '#button_type' => 'primary',
      ],
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    $ticket = $form_state->get('ticket');
    if (!$ticket instanceof TicketInterface) {
      $form_state->setErrorByName('message', $this->t('Cannot add a comment without a parent ticket.'));
      return;
    }

    $comment = TicketComment::create([
      'ticket_id' => $ticket->id(),
      'message' => trim((string) $form_state->getValue('message')),
      'created_by' => (int) $this->currentUser->id(),
    ]);

    $violations = $comment->validate();
    foreach ($violations as $violation) {
      $form_state->setErrorByName('message', $violation->getMessage());
    }

    $form_state->set('comment', $comment);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    /** @var \Drupal\support_ticket\Entity\TicketComment|null $comment */
    $comment = $form_state->get('comment');
    /** @var \Drupal\support_ticket\Entity\TicketInterface|null $ticket */
    $ticket = $form_state->get('ticket');

    if (!$comment instanceof TicketComment || !$ticket instanceof TicketInterface) {
      $this->messenger()->addError($this->t('The comment could not be saved.'));
      return;
    }

    $comment->save();
    $this->messenger()->addStatus($this->t('Comment added.'));
    $form_state->setRedirectUrl(
      Url::fromRoute('entity.ticket.canonical', ['ticket' => $ticket->id()])
        ->setOption('fragment', 'support-ticket-comments-heading')
    );
  }

}
