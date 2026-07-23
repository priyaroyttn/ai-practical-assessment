<?php

declare(strict_types=1);

namespace Drupal\Tests\support_ticket\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\support_ticket\Entity\TicketInterface;
use Drupal\Tests\user\Traits\UserCreationTrait;
use Drupal\user\UserInterface;

/**
 * Base class for Support Ticket kernel tests.
 */
abstract class SupportTicketKernelTestBase extends KernelTestBase {

  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'field',
    'text',
    'options',
    'filter',
    'support_ticket',
  ];

  /**
   * A user referenced by tickets and comments.
   */
  protected UserInterface $ticketUser;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('ticket');
    $this->installEntitySchema('ticket_comment');
    $this->installConfig(['filter', 'system']);

    $this->ticketUser = $this->createUser([], NULL, FALSE, [
      'name' => 'ticket_kernel_user',
      'mail' => 'ticket_kernel_user@example.com',
    ]);
  }

  /**
   * Creates and saves a ticket with sensible defaults.
   *
   * @param array<string, mixed> $values
   *   Field values to override.
   */
  protected function createTicket(array $values = []): TicketInterface {
    $storage = $this->container->get('entity_type.manager')->getStorage('ticket');
    /** @var \Drupal\support_ticket\Entity\TicketInterface $ticket */
    $ticket = $storage->create($values + [
      'title' => 'Kernel test ticket',
      'description' => 'Kernel test description.',
      'priority' => 'Medium',
      'status' => 'Open',
      'created_by' => $this->ticketUser->id(),
    ]);
    $ticket->save();
    return $ticket;
  }

  /**
   * Reloads a ticket from storage without change tracking.
   */
  protected function loadTicketUnchanged(int $id): TicketInterface {
    $ticket = $this->container->get('entity_type.manager')
      ->getStorage('ticket')
      ->loadUnchanged($id);
    $this->assertInstanceOf(TicketInterface::class, $ticket);
    return $ticket;
  }

}
