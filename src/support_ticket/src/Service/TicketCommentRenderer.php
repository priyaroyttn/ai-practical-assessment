<?php

declare(strict_types=1);

namespace Drupal\support_ticket\Service;

use Drupal\Component\Render\MarkupInterface;
use Drupal\Core\Database\Connection;
use Drupal\Core\Datetime\DateFormatterInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormBuilderInterface;
use Drupal\Core\Link;
use Drupal\Core\Logger\LoggerChannelInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\support_ticket\Form\TicketAddCommentForm;
use Drupal\support_ticket\Entity\TicketCommentInterface;
use Drupal\support_ticket\Entity\TicketInterface;
use Psr\Log\LogLevel;

/**
 * Builds ticket comment threads and add-comment forms.
 */
final class TicketCommentRenderer {

  use StringTranslationTrait;

  /**
   * Constructs the renderer.
   */
  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly FormBuilderInterface $formBuilder,
    private readonly AccountProxyInterface $currentUser,
    private readonly DateFormatterInterface $dateFormatter,
    private readonly LoggerChannelInterface $logger,
    private readonly Connection $database,
  ) {}

  /**
   * Builds the comments section for a ticket.
   *
   * @param bool $include_form
   *   Whether to include the add-comment form. Must be FALSE when embedding
   *   inside another form (e.g. ticket edit) to avoid nested HTML forms.
   *
   * @return array<string, mixed>
   *   A render array.
   */
  public function build(TicketInterface $ticket, bool $include_form = TRUE): array {
    $build = [
      '#type' => 'container',
      '#attributes' => ['class' => ['support-ticket-comments']],
      '#cache' => [
        'tags' => [
          'ticket:' . $ticket->id(),
          'support_ticket:ticket:' . $ticket->id() . ':comments',
        ],
        'contexts' => ['user.permissions'],
        'max-age' => 0,
      ],
    ];

    $build['heading'] = [
      '#type' => 'html_tag',
      '#tag' => 'h2',
      '#value' => $this->t('Comments'),
      '#attributes' => ['id' => 'support-ticket-comments-heading'],
    ];

    if (!$this->canViewComments()) {
      $build['restricted'] = $this->buildStatusMessage(
        'warning',
        $this->t('You do not have permission to view comments on this ticket.')
      );
      return $build;
    }

    if (!$this->entityTypeManager->hasDefinition('ticket_comment')) {
      $build['error'] = $this->buildStatusMessage(
        'error',
        $this->t('Comments are not available because the comment entity is not installed.')
      );
      return $build;
    }

    $table_name = $this->entityTypeManager->getDefinition('ticket_comment')->getBaseTable();
    if (!$this->database->schema()->tableExists($table_name)) {
      $build['error'] = $this->buildStatusMessage(
        'warning',
        $this->t('Comments are not available yet. Run database updates to finish installing this module.')
      );
      return $build;
    }

    try {
      $items = $this->loadCommentItems($ticket);
    }
    catch (\Throwable $e) {
      $this->logger->log(LogLevel::ERROR, 'Failed to load comments for ticket @id: @message', [
        '@id' => $ticket->id(),
        '@message' => $e->getMessage(),
      ]);
      $build['error'] = $this->buildStatusMessage(
        'error',
        $this->t('Comments could not be loaded. Please try again or contact an administrator.')
      );
      return $build;
    }

    if ($items === []) {
      $build['empty'] = $this->buildStatusMessage(
        'status',
        $include_form
          ? $this->t('No comments yet. Be the first to comment below.')
          : $this->t('No comments yet.')
      );
    }
    else {
      $build['list'] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['support-ticket-comment-list']],
      ];
      foreach ($items as $delta => $item) {
        $build['list']['comment_' . $delta] = $item;
      }
    }

    if ($include_form && $this->canAddComments()) {
      try {
        $build['form'] = $this->buildCommentForm($ticket);
      }
      catch (\Throwable $e) {
        $this->logger->log(LogLevel::ERROR, 'Failed to build comment form for ticket @id: @message', [
          '@id' => $ticket->id(),
          '@message' => $e->getMessage(),
        ]);
        $build['form_error'] = $this->buildStatusMessage(
          'error',
          $this->t('The comment form could not be loaded. Please try again later.')
        );
      }
    }
    elseif ($this->canAddComments()) {
      $build['add_link'] = Link::createFromRoute(
        $this->t('Add a comment on the ticket page'),
        'entity.ticket.canonical',
        ['ticket' => $ticket->id()],
        ['fragment' => 'support-ticket-comment-form']
      )->toRenderable();
    }

    return $build;
  }

  /**
   * Loads renderable comment items for a ticket.
   *
   * @return list<array<string, mixed>>
   *   Comment render arrays.
   */
  private function loadCommentItems(TicketInterface $ticket): array {
    $comment_storage = $this->entityTypeManager->getStorage('ticket_comment');
    // Section access is already checked in build(); load by ticket ID directly.
    $comment_ids = $comment_storage->getQuery()
      ->accessCheck(FALSE)
      ->condition('ticket_id', $ticket->id())
      // Newest comments first on the ticket detail page.
      ->sort('created', 'DESC')
      ->sort('id', 'DESC')
      ->execute();

    if ($comment_ids === []) {
      return [];
    }

    $items = [];
    foreach ($comment_storage->loadMultiple($comment_ids) as $comment) {
      if (!$comment instanceof TicketCommentInterface) {
        continue;
      }
      if (!$comment->access('view')) {
        continue;
      }
      $author = $comment->get('created_by')->entity;
      $created_time = $comment->getCreatedTime();
      $items[] = [
        '#theme' => 'support_ticket_comment',
        '#comment' => $comment,
        '#author_name' => $author ? $author->getDisplayName() : (string) $this->t('Unknown'),
        '#created' => $this->formatCommentDate($created_time),
        '#message' => $this->buildCommentMessage($comment),
        '#cache' => [
          'tags' => $comment->getCacheTags(),
        ],
      ];
    }

    return $items;
  }

  /**
   * Builds the filtered comment body for display.
   *
   * @return array<string, mixed>
   *   A processed_text render array.
   */
  private function buildCommentMessage(TicketCommentInterface $comment): array {
    $message_item = $comment->get('message')->first();

    return [
      '#type' => 'processed_text',
      '#text' => $message_item?->value ?? '',
      '#format' => $message_item?->format ?: filter_fallback_format(),
    ];
  }

  /**
   * Formats a comment timestamp for display.
   */
  private function formatCommentDate(?int $timestamp): string {
    if ($timestamp === NULL) {
      return (string) $this->t('Unknown date');
    }

    try {
      return $this->dateFormatter->format($timestamp, 'short');
    }
    catch (\Throwable) {
      return $this->dateFormatter->format($timestamp, 'custom', 'Y-m-d H:i');
    }
  }

  /**
   * Builds the add-comment form for a ticket.
   *
   * @return array<string, mixed>
   *   A render array.
   */
  private function buildCommentForm(TicketInterface $ticket): array {
    $form = $this->formBuilder->getForm(TicketAddCommentForm::class, $ticket);

    return [
      '#type' => 'container',
      '#attributes' => [
        'id' => 'support-ticket-comment-form',
        'class' => ['support-ticket-comment-form'],
      ],
      'heading' => [
        '#type' => 'html_tag',
        '#tag' => 'h3',
        '#value' => $this->t('Add a comment'),
      ],
      'inner' => $form,
    ];
  }

  /**
   * Builds a styled status message for the comments section.
   *
   * @param 'status'|'warning'|'error' $type
   *   The message type.
   * @param string|\Drupal\Component\Render\MarkupInterface $message
   *   The message text.
   *
   * @return array<string, mixed>
   *   A render array.
   */
  private function buildStatusMessage(string $type, string|MarkupInterface $message): array {
    return [
      '#type' => 'container',
      '#attributes' => [
        'class' => [
          'support-ticket-comments-message',
          'support-ticket-comments-message--' . $type,
          'messages',
          'messages--' . $type,
        ],
        'role' => 'status',
      ],
      'text' => [
        '#markup' => $message,
      ],
    ];
  }

  /**
   * Checks whether the current user can view ticket comments.
   */
  private function canViewComments(): bool {
    return $this->currentUser->hasPermission('view support ticket comments')
      || $this->currentUser->hasPermission('administer support tickets');
  }

  /**
   * Checks whether the current user can add ticket comments.
   */
  private function canAddComments(): bool {
    return $this->currentUser->hasPermission('add support ticket comments')
      || $this->currentUser->hasPermission('administer support tickets');
  }

}
