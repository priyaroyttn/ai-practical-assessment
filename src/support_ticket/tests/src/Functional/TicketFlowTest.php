<?php

declare(strict_types=1);

namespace Drupal\Tests\support_ticket\Functional;

use Drupal\Tests\BrowserTestBase;

/**
 * End-to-end UI flow: create, list, view, update, and transition a ticket.
 *
 * Comment submission is covered by kernel tests (entity validation) and manual
 * QA; the inline comment form on the ticket detail page is not exercised here
 * because embedded entity forms are unreliable in BrowserTestBase.
 *
 * @group support_ticket
 */
final class TicketFlowTest extends BrowserTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['support_ticket'];

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * Permissions required for the happy-path workflow.
   *
   * @var list<string>
   */
  private const AGENT_PERMISSIONS = [
    'access administration pages',
    'view the administration theme',
    'view support tickets',
    'create support tickets',
    'edit support tickets',
    'transition support ticket status',
  ];

  /**
   * Tests create → list → view → update → status transition.
   */
  public function testTicketLifecycle(): void {
    $account = $this->drupalCreateUser(self::AGENT_PERMISSIONS);
    $this->drupalLogin($account);

    $title = 'Functional flow ticket ' . $this->randomMachineName(8);

    // Create.
    $this->drupalGet('/admin/content/support-tickets/add');
    $this->assertSession()->statusCodeEquals(200);
    $this->submitForm([
      'title[0][value]' => $title,
      'description[0][value]' => 'Created by TicketFlowTest.',
      'priority' => 'High',
    ], 'Save');
    $this->assertSession()->pageTextContains('has been created');
    $this->assertSession()->pageTextContains($title);

    // List.
    $this->drupalGet('/admin/content/support-tickets');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->pageTextContains($title);

    // View (canonical).
    $this->clickLink($title);
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->pageTextContains($title);
    $this->assertSession()->pageTextContains('Created by TicketFlowTest.');
    $this->assertSession()->pageTextContains('High');
    $this->assertSession()->pageTextContains('Open');

    $canonical_path = parse_url($this->getSession()->getCurrentUrl(), PHP_URL_PATH);
    $this->assertNotEmpty($canonical_path);

    $updated_title = $title . ' (updated)';

    // Update.
    $this->drupalGet($canonical_path . '/edit');
    $this->assertSession()->statusCodeEquals(200);
    $this->submitForm([
      'title[0][value]' => $updated_title,
      'description[0][value]' => 'Updated by TicketFlowTest.',
      'priority' => 'Medium',
    ], 'Save');
    $this->assertSession()->pageTextContains('has been updated');
    $this->assertSession()->pageTextContains($updated_title);
    $this->assertSession()->pageTextContains('Medium');

    // Transition Open → In Progress via the dedicated status form.
    $this->drupalGet($canonical_path . '/transition');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->pageTextContains('Current status');
    $this->assertSession()->pageTextContains('Open');
    $this->submitForm([
      'new_status' => 'In Progress',
    ], 'Update status');
    $this->assertSession()->pageTextContains('Status updated to In Progress');
    $this->assertSession()->pageTextContains($updated_title);
    $this->assertSession()->pageTextContains('In Progress');
  }

}
