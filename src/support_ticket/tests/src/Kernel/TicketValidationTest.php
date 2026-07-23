<?php

declare(strict_types=1);

namespace Drupal\Tests\support_ticket\Kernel;

use Drupal\support_ticket\Entity\Ticket;
use Drupal\support_ticket\Entity\TicketComment;

/**
 * Kernel tests for ticket and comment required-field validation.
 *
 * @group support_ticket
 */
final class TicketValidationTest extends SupportTicketKernelTestBase {

  /**
   * Title is required on tickets.
   */
  public function testTicketRequiresTitle(): void {
    $ticket = Ticket::create([
      'title' => '',
      'description' => 'Description present.',
      'priority' => 'Medium',
      'status' => 'Open',
      'created_by' => $this->ticketUser->id(),
    ]);

    $violations = $ticket->validate();
    $this->assertGreaterThan(0, $violations->count());
    $this->assertNotNull($violations->get(0));
  }

  /**
   * Description is required on tickets.
   */
  public function testTicketRequiresDescription(): void {
    $ticket = Ticket::create([
      'title' => 'Valid title',
      'description' => '',
      'priority' => 'Medium',
      'status' => 'Open',
      'created_by' => $this->ticketUser->id(),
    ]);

    $violations = $ticket->validate();
    $this->assertGreaterThan(0, $violations->count());
  }

  /**
   * created_by is required on tickets.
   */
  public function testTicketRequiresCreatedBy(): void {
    $ticket = Ticket::create([
      'title' => 'Valid title',
      'description' => 'Valid description.',
      'priority' => 'Medium',
      'status' => 'Open',
    ]);

    $violations = $ticket->validate();
    $this->assertGreaterThan(0, $violations->count());
  }

  /**
   * Priority must be one of the allowed list values.
   */
  public function testTicketRejectsInvalidPriority(): void {
    $ticket = Ticket::create([
      'title' => 'Valid title',
      'description' => 'Valid description.',
      'priority' => 'Urgent',
      'status' => 'Open',
      'created_by' => $this->ticketUser->id(),
    ]);

    $violations = $ticket->validate();
    $this->assertGreaterThan(0, $violations->count());
  }

  /**
   * A valid ticket passes entity validation.
   */
  public function testValidTicketPassesValidation(): void {
    $ticket = Ticket::create([
      'title' => 'Valid title',
      'description' => 'Valid description.',
      'priority' => 'High',
      'status' => 'Open',
      'created_by' => $this->ticketUser->id(),
    ]);

    $this->assertCount(0, $ticket->validate());
    $ticket->save();
    $this->assertNotNull($ticket->id());
  }

  /**
   * Comment message is required.
   */
  public function testCommentRequiresMessage(): void {
    $ticket = $this->createTicket();
    $comment = TicketComment::create([
      'ticket_id' => $ticket->id(),
      'message' => '',
      'created_by' => $this->ticketUser->id(),
    ]);

    $violations = $comment->validate();
    $this->assertGreaterThan(0, $violations->count());
  }

  /**
   * Comment must reference an existing ticket.
   */
  public function testCommentRequiresTicket(): void {
    $comment = TicketComment::create([
      'message' => 'Orphan comment.',
      'created_by' => $this->ticketUser->id(),
    ]);

    $violations = $comment->validate();
    $this->assertGreaterThan(0, $violations->count());
  }

  /**
   * A valid comment passes entity validation.
   */
  public function testValidCommentPassesValidation(): void {
    $ticket = $this->createTicket();
    $comment = TicketComment::create([
      'ticket_id' => $ticket->id(),
      'message' => [
        'value' => 'Kernel validation comment.',
        'format' => 'plain_text',
      ],
      'created_by' => $this->ticketUser->id(),
    ]);

    $this->assertCount(0, $comment->validate());
    $comment->save();
    $this->assertNotNull($comment->id());
  }

}
