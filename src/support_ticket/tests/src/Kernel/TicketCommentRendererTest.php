<?php

declare(strict_types=1);

namespace Drupal\Tests\support_ticket\Kernel;

use Drupal\support_ticket\Entity\TicketComment;

/**
 * Kernel tests for ticket comment rendering on the detail page.
 *
 * @group support_ticket
 */
final class TicketCommentRendererTest extends SupportTicketKernelTestBase {

  /**
   * Saved comments appear in the ticket comment renderer output.
   */
  public function testCommentRendererShowsSavedComment(): void {
    $ticket = $this->createTicket();
    $message = 'Kernel renderer comment text.';

    $comment = TicketComment::create([
      'ticket_id' => $ticket->id(),
      'message' => [
        'value' => $message,
      ],
      'created_by' => $this->ticketUser->id(),
    ]);
    $comment->save();

    $this->assertEquals($ticket->id(), $comment->getTicketId());

    $viewer = $this->createUser([
      'view support ticket comments',
      'view support tickets',
    ]);
    $this->setCurrentUser($viewer);

    $build = $this->container
      ->get('support_ticket.comment_renderer')
      ->build($ticket);

    $html = (string) $this->container->get('renderer')->renderRoot($build);
    $this->assertStringContainsString($message, $html);
    $this->assertStringNotContainsString('No comments yet', $html);
    $this->assertStringNotContainsString('could not be loaded', $html);
  }

  /**
   * The add-comment form is included for users with add permission.
   */
  public function testCommentRendererIncludesAddCommentForm(): void {
    $ticket = $this->createTicket();

    $author = $this->createUser([
      'view support ticket comments',
      'view support tickets',
      'add support ticket comments',
    ]);
    $this->setCurrentUser($author);

    $build = $this->container
      ->get('support_ticket.comment_renderer')
      ->build($ticket);

    $html = (string) $this->container->get('renderer')->renderRoot($build);
    $this->assertStringContainsString('Add a comment', $html);
    $this->assertStringContainsString('name="message"', $html);
    $this->assertStringContainsString('/comments/add', $html);
    $this->assertStringNotContainsString('The comment form could not be loaded', $html);
  }

  /**
   * Ticket view permission alone does not grant access to the comment thread.
   */
  public function testCommentRendererRequiresCommentViewPermission(): void {
    $ticket = $this->createTicket();
    $message = 'Restricted comment body.';

    $comment = TicketComment::create([
      'ticket_id' => $ticket->id(),
      'message' => [
        'value' => $message,
      ],
      'created_by' => $this->ticketUser->id(),
    ]);
    $comment->save();

    $viewer = $this->createUser([
      'view support tickets',
    ]);
    $this->setCurrentUser($viewer);

    $build = $this->container
      ->get('support_ticket.comment_renderer')
      ->build($ticket);

    $html = (string) $this->container->get('renderer')->renderRoot($build);
    $this->assertStringNotContainsString($message, $html);
    $this->assertStringContainsString('do not have permission to view comments', $html);
  }

  /**
   * HTML stored in comment text is filtered, not shown as raw tags.
   */
  public function testCommentRendererFiltersHtmlInMessage(): void {
    $ticket = $this->createTicket();
    $plain = 'js fixes deployed on QA';

    $comment = TicketComment::create([
      'ticket_id' => $ticket->id(),
      'message' => [
        'value' => '<p>' . $plain . '</p>',
        'format' => filter_fallback_format(),
      ],
      'created_by' => $this->ticketUser->id(),
    ]);
    $comment->save();

    $viewer = $this->createUser([
      'view support ticket comments',
      'view support tickets',
    ]);
    $this->setCurrentUser($viewer);

    $build = $this->container
      ->get('support_ticket.comment_renderer')
      ->build($ticket, FALSE);

    $html = (string) $this->container->get('renderer')->renderRoot($build);
    $this->assertStringContainsString($plain, $html);
    $this->assertStringNotContainsString('<p>' . $plain . '</p>', $html);
  }

}
