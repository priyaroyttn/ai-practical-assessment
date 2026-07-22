<?php

declare(strict_types=1);

namespace Drupal\support_ticket\Install;

use Drupal\Core\Entity\EntityStorageInterface;
use Drupal\user\Entity\User;

/**
 * Seeds demo users, tickets, and comments on module install.
 *
 * Idempotent: skips work when the state flag is set or seed markers already
 * exist (seed usernames and ticket titles prefixed with "SEED:").
 */
final class SupportTicketSeedData {

  /**
   * State key set after a successful seed run.
   */
  public const STATE_KEY = 'support_ticket.seed_complete';

  /**
   * Prefix for seeded ticket titles so they can be detected without state.
   */
  private const TICKET_TITLE_PREFIX = 'SEED: ';

  /**
   * Default password for seeded accounts (local dev only — change in production).
   */
  public const DEFAULT_PASSWORD = 'ChangeMe123!';

  /**
   * Seeds sample data if not already present.
   */
  public static function seedIfNeeded(): void {
    if (\Drupal::state()->get(self::STATE_KEY)) {
      return;
    }

    $entity_type_manager = \Drupal::entityTypeManager();
    $ticket_storage = $entity_type_manager->getStorage('ticket');

    if (self::seedTicketsExist($ticket_storage)) {
      \Drupal::state()->set(self::STATE_KEY, TRUE);
      return;
    }

    $users = self::seedUsers();
    self::seedTicketsAndComments($ticket_storage, $entity_type_manager->getStorage('ticket_comment'), $users);

    \Drupal::state()->set(self::STATE_KEY, TRUE);
  }

  /**
   * Removes the seed state flag (called on module uninstall).
   */
  public static function clearSeedState(): void {
    \Drupal::state()->delete(self::STATE_KEY);
  }

  /**
   * Creates or loads the seeded user accounts.
   *
   * @return array<string, \Drupal\user\UserInterface>
   *   Users keyed by machine name (username).
   */
  private static function seedUsers(): array {
    $definitions = [
      'agent.alice' => [
        'mail' => 'agent.alice@example.com',
        'role' => 'support_agent',
      ],
      'agent.bob' => [
        'mail' => 'agent.bob@example.com',
        'role' => 'support_agent',
      ],
      'lead.carol' => [
        'mail' => 'lead.carol@example.com',
        'role' => 'support_agent',
      ],
      'reporter.dave' => [
        'mail' => 'reporter.dave@example.com',
        'role' => 'support_agent',
      ],
    ];

    $user_storage = \Drupal::entityTypeManager()->getStorage('user');
    $users = [];

    foreach ($definitions as $name => $info) {
      $existing = $user_storage->loadByProperties(['name' => $name]);
      if ($existing !== []) {
        $users[$name] = reset($existing);
        continue;
      }

      $user = User::create([
        'name' => $name,
        'mail' => $info['mail'],
        'status' => 1,
        'pass' => self::DEFAULT_PASSWORD,
      ]);
      $user->addRole($info['role']);
      $user->save();
      $users[$name] = $user;
    }

    return $users;
  }

  /**
   * Checks whether seeded tickets already exist.
   */
  private static function seedTicketsExist(EntityStorageInterface $ticket_storage): bool {
    $ids = $ticket_storage->getQuery()
      ->accessCheck(FALSE)
      ->condition('title', self::TICKET_TITLE_PREFIX, 'STARTS_WITH')
      ->range(0, 1)
      ->execute();

    return $ids !== [];
  }

  /**
   * Creates sample tickets and comments.
   *
   * @param \Drupal\Core\Entity\EntityStorageInterface $ticket_storage
   *   Ticket storage.
   * @param \Drupal\Core\Entity\EntityStorageInterface $comment_storage
   *   Comment storage.
   * @param array<string, \Drupal\user\UserInterface> $users
   *   Seeded users keyed by username.
   */
  private static function seedTicketsAndComments(
    EntityStorageInterface $ticket_storage,
    EntityStorageInterface $comment_storage,
    array $users,
  ): void {
    $alice = (int) $users['agent.alice']->id();
    $bob = (int) $users['agent.bob']->id();
    $carol = (int) $users['lead.carol']->id();
    $dave = (int) $users['reporter.dave']->id();

    $tickets = [
      [
        'title' => self::TICKET_TITLE_PREFIX . 'Login page returns 500',
        'description' => 'Users cannot log in since yesterday. Error appears after submitting credentials.',
        'priority' => 'High',
        'status' => 'Open',
        'assigned_to' => $alice,
        'created_by' => $dave,
        'comments' => [
          ['author' => $dave, 'message' => 'Reproduced on staging with Chrome and Firefox.'],
          ['author' => $alice, 'message' => 'Checking application logs for stack traces.'],
        ],
      ],
      [
        'title' => self::TICKET_TITLE_PREFIX . 'Payment gateway timeout',
        'description' => 'Checkout fails after 30 seconds on production. Payment provider status page shows no incidents.',
        'priority' => 'Critical',
        'status' => 'In Progress',
        'assigned_to' => $bob,
        'created_by' => $dave,
        'comments' => [
          ['author' => $bob, 'message' => 'Increased gateway timeout to 60s as a temporary measure.'],
          ['author' => $carol, 'message' => 'Escalated to payment provider support.'],
        ],
      ],
      [
        'title' => self::TICKET_TITLE_PREFIX . 'Email notifications delayed',
        'description' => 'Password reset emails arrive 2–3 hours late.',
        'priority' => 'Medium',
        'status' => 'Resolved',
        'assigned_to' => $carol,
        'created_by' => $dave,
        'comments' => [
          ['author' => $carol, 'message' => 'Mail queue backlog cleared; monitoring for 24 hours.'],
        ],
      ],
      [
        'title' => self::TICKET_TITLE_PREFIX . 'Dashboard widgets misaligned',
        'description' => 'Widgets overlap on narrow viewports after the last theme update.',
        'priority' => 'Low',
        'status' => 'Closed',
        'assigned_to' => $alice,
        'created_by' => $carol,
        'comments' => [
          ['author' => $alice, 'message' => 'CSS fix deployed to production.'],
          ['author' => $carol, 'message' => 'Verified on mobile and tablet. Closing ticket.'],
        ],
      ],
      [
        'title' => self::TICKET_TITLE_PREFIX . 'API rate limit errors',
        'description' => 'Partner integration reports HTTP 429 responses during peak hours.',
        'priority' => 'Medium',
        'status' => 'Open',
        'assigned_to' => NULL,
        'created_by' => $dave,
        'comments' => [],
      ],
      [
        'title' => self::TICKET_TITLE_PREFIX . 'Mobile app crash on launch',
        'description' => 'iOS app crashes immediately on cold start for version 2.1.0.',
        'priority' => 'High',
        'status' => 'Cancelled',
        'assigned_to' => $bob,
        'created_by' => $dave,
        'comments' => [
          ['author' => $bob, 'message' => 'Duplicate of internal incident #4412 — consolidating there.'],
        ],
      ],
    ];

    foreach ($tickets as $ticket_data) {
      $comments = $ticket_data['comments'];
      unset($ticket_data['comments']);

      /** @var \Drupal\support_ticket\Entity\TicketInterface $ticket */
      $ticket = $ticket_storage->create([
        'title' => $ticket_data['title'],
        'description' => $ticket_data['description'],
        'priority' => $ticket_data['priority'],
        'status' => $ticket_data['status'],
        'assigned_to' => $ticket_data['assigned_to'],
        'created_by' => $ticket_data['created_by'],
      ]);

      $ticket->save();

      foreach ($comments as $comment_data) {
        $comment = $comment_storage->create([
          'ticket_id' => $ticket->id(),
          'message' => [
            'value' => $comment_data['message'],
            'format' => 'plain_text',
          ],
          'created_by' => $comment_data['author'],
        ]);
        $comment->save();
      }
    }
  }

}
