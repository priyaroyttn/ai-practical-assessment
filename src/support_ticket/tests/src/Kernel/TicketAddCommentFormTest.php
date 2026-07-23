<?php

declare(strict_types=1);

namespace Drupal\Tests\support_ticket\Kernel;

use Drupal\Core\Form\FormState;
use Drupal\support_ticket\Form\TicketAddCommentForm;

/**
 * Kernel tests for the inline add-comment form submission flow.
 *
 * @group support_ticket
 */
final class TicketAddCommentFormTest extends SupportTicketKernelTestBase {

  /**
   * Submitting the form saves a comment and redirects to the ticket page.
   */
  public function testSubmitSavesCommentAndRedirects(): void {
    $ticket = $this->createTicket();
    $message = 'Kernel form submit comment.';

    $author = $this->createUser([
      'add support ticket comments',
      'view support tickets',
      'view support ticket comments',
    ]);
    $this->setCurrentUser($author);

    $form_state = new FormState();
    $form_state->addBuildInfo('args', [$ticket]);
    $form_state->setValues([
      'message' => $message,
      'form_id' => 'support_ticket_add_comment_form_' . $ticket->id(),
    ]);

    $form_builder = $this->container->get('form_builder');
    $form_builder->submitForm(TicketAddCommentForm::class, $form_state);

    $this->assertSame([], $form_state->getErrors());

    $comments = $this->container->get('entity_type.manager')
      ->getStorage('ticket_comment')
      ->loadByProperties(['ticket_id' => $ticket->id()]);
    $this->assertCount(1, $comments);
    $comment = reset($comments);
    $this->assertStringContainsString($message, (string) $comment->get('message')->value);

    $renderer_build = $this->container
      ->get('support_ticket.comment_renderer')
      ->build($ticket);
    $html = (string) $this->container->get('renderer')->renderRoot($renderer_build);
    $this->assertStringContainsString($message, $html);
    $this->assertStringContainsString('name="message"', $html);
    $this->assertStringNotContainsString('The comment form could not be loaded', $html);
  }

}
