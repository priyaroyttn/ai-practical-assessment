<?php

declare(strict_types=1);

namespace Drupal\support_ticket\Form;

use Drupal\Core\Entity\EntityStorageException;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Logger\LoggerChannelInterface;
use Drupal\support_ticket\Entity\TicketInterface;
use Drupal\support_ticket\StateMachine\InvalidTicketTransitionException;
use Drupal\support_ticket\StateMachine\TicketStateMachine;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Dedicated form for transitioning a ticket to an allowed next status.
 *
 * Only the currently-allowed next statuses (from the state machine) are offered,
 * and the transition is re-validated on submit so an invalid change forced by a
 * tampered request is rejected without persisting.
 */
final class TicketStatusForm extends FormBase {

  /**
   * The ticket being transitioned.
   */
  private ?TicketInterface $ticket = NULL;

  /**
   * Constructs the form.
   */
  public function __construct(
    private readonly TicketStateMachine $stateMachine,
    private readonly LoggerChannelInterface $logger,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): self {
    return new self(
      $container->get('support_ticket.state_machine'),
      $container->get('logger.channel.support_ticket'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'support_ticket_status_form';
  }

  /**
   * {@inheritdoc}
   */
  public function form(array $form, FormStateInterface $form_state): array {
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, ?TicketInterface $ticket = NULL): array {
    $this->ticket = $ticket;

    if (!$ticket instanceof TicketInterface) {
      $form['message'] = [
        '#markup' => $this->t('Ticket not found.'),
      ];
      return $form;
    }

    $form['#attached']['library'][] = 'support_ticket/ticket';
    $form['#attributes']['class'][] = 'support-ticket-form';
    $form['#attributes']['class'][] = 'support-ticket-status-form';

    $current = $ticket->getStatus();
    $allowed = $this->stateMachine->getAllowedTransitions($current);

    $form['current'] = [
      '#type' => 'item',
      '#title' => $this->t('Current status'),
      '#markup' => $current,
    ];

    if ($allowed === []) {
      $form['no_transitions'] = [
        '#markup' => '<p>' . $this->t('This ticket is @status and cannot be changed further.', [
          '@status' => $current,
        ]) . '</p>',
      ];
      return $form;
    }

    $options = array_combine($allowed, $allowed);
    $form['new_status'] = [
      '#type' => 'select',
      '#title' => $this->t('New status'),
      '#options' => $options,
      '#required' => TRUE,
      '#empty_option' => $this->t('- Select -'),
    ];

    $form['actions'] = [
      '#type' => 'actions',
      'submit' => [
        '#type' => 'submit',
        '#value' => $this->t('Update status'),
        '#button_type' => 'primary',
      ],
      'cancel' => [
        '#type' => 'link',
        '#title' => $this->t('Cancel'),
        '#url' => $ticket->toUrl('canonical'),
        '#attributes' => ['class' => ['button']],
      ],
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    if (!$this->ticket instanceof TicketInterface) {
      $form_state->setErrorByName('', $this->t('Ticket not found.'));
      return;
    }

    $to = (string) $form_state->getValue('new_status');
    if ($to === '') {
      return;
    }

    $from = $this->ticket->getStatus();
    if (!$this->stateMachine->isValidTransition($from, $to)) {
      $form_state->setErrorByName('new_status', $this->t('Cannot transition from @from to @to.', [
        '@from' => $from,
        '@to' => $to,
      ]));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $ticket = $this->ticket;
    if (!$ticket instanceof TicketInterface) {
      $this->messenger()->addError($this->t('Ticket not found.'));
      return;
    }

    $from = $ticket->getStatus();
    $to = (string) $form_state->getValue('new_status');

    try {
      // Re-assert as a final backend guard before persisting.
      $this->stateMachine->assertTransition($from, $to);
      $ticket->setStatus($to);
      $ticket->save();
    }
    catch (InvalidTicketTransitionException | EntityStorageException $e) {
      $this->logger->error('Rejected ticket @id transition @from -> @to: @message', [
        '@id' => $ticket->id(),
        '@from' => $from,
        '@to' => $to,
        '@message' => $e->getMessage(),
      ]);
      $this->messenger()->addError($this->t('Cannot transition from @from to @to.', [
        '@from' => $from,
        '@to' => $to,
      ]));
      $form_state->setRedirectUrl($ticket->toUrl('canonical'));
      return;
    }

    $this->messenger()->addStatus($this->t('Status updated to @status.', ['@status' => $to]));
    $form_state->setRedirectUrl($ticket->toUrl('canonical'));
  }

}
