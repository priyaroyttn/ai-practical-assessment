<?php

declare(strict_types=1);

namespace Drupal\support_ticket\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\support_ticket\Entity\Ticket;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Keyword + status filter for the ticket list.
 *
 * Uses the GET method so the active filters are preserved in the URL and the
 * list remains bookmarkable and shareable.
 */
final class TicketListFilterForm extends FormBase {

  /**
   * The request stack.
   *
   * @var \Symfony\Component\HttpFoundation\RequestStack
   */
  protected RequestStack $filterRequestStack;

  /**
   * Constructs the form.
   *
   * @param \Symfony\Component\HttpFoundation\RequestStack $request_stack
   *   The request stack.
   */
  public function __construct(RequestStack $request_stack) {
    $this->filterRequestStack = $request_stack;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): self {
    return new self($container->get('request_stack'));
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'support_ticket_list_filter_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $request = $this->filterRequestStack->getCurrentRequest();
    $keyword = $request ? (string) $request->query->get('keyword', '') : '';
    $status = $request ? (string) $request->query->get('status', '') : '';

    $form['#method'] = 'get';
    $form['#token'] = FALSE;
    $form['#action'] = Url::fromRoute('entity.ticket.collection')->toString();
    // Form API adds form_build_id/form_id after buildForm(); strip them in
    // #after_build so only keyword/status appear in the query string.
    $form['#after_build'][] = '::stripGetFormMetadata';
    $form['#attached']['library'][] = 'support_ticket/ticket';
    $form['#attributes']['class'][] = 'support-ticket-form';
    $form['#attributes']['class'][] = 'support-ticket-list-filter-form';
    $form['#cache']['contexts'][] = 'url.query_args:keyword';
    $form['#cache']['contexts'][] = 'url.query_args:status';

    $form['filters'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['support-ticket-filters']],
    ];

    $form['filters']['keyword'] = [
      '#type' => 'search',
      '#title' => $this->t('Keyword'),
      '#default_value' => $keyword,
      '#placeholder' => $this->t('Search title or description'),
      '#size' => 30,
    ];

    $form['filters']['status'] = [
      '#type' => 'select',
      '#title' => $this->t('Status'),
      '#options' => ['' => $this->t('- All -')] + Ticket::statusAllowedValues(),
      '#default_value' => $status,
    ];

    $form['filters']['actions'] = [
      '#type' => 'actions',
      'submit' => [
        '#type' => 'submit',
        '#value' => $this->t('Filter'),
      ],
      'reset' => [
        '#type' => 'link',
        '#title' => $this->t('Reset'),
        '#url' => Url::fromRoute('entity.ticket.collection'),
        '#attributes' => ['class' => ['button']],
      ],
    ];

    return $form;
  }

  /**
   * Removes internal form metadata from GET filter submissions.
   *
   * @param array<string, mixed> $form
   *   The form array.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state.
   *
   * @return array<string, mixed>
   *   The altered form array.
   */
  public static function stripGetFormMetadata(array $form, FormStateInterface $form_state): array {
    unset($form['form_build_id'], $form['form_id']);
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    // No-op: this is a GET form; values are carried in the query string.
  }

}
