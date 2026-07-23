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
      'message' => $message,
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
      ->build($ticket);

    $html = (string) $this->container->get('renderer')->renderRoot($build);
    $this->assertStringContainsString($message, $html);
    $this->assertStringNotContainsString('No comments yet', $html);
  }

}
