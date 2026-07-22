<?php

declare(strict_types=1);

namespace Drupal\support_ticket\Entity;

use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Entity\EntityChangedInterface;
use Drupal\user\EntityOwnerInterface;

/**
 * Provides an interface for Ticket entities.
 */
interface TicketInterface extends ContentEntityInterface, EntityChangedInterface, EntityOwnerInterface {

  /**
   * Gets the ticket title.
   */
  public function getTitle(): string;

  /**
   * Sets the ticket title.
   */
  public function setTitle(string $title): static;

  /**
   * Gets the ticket description.
   */
  public function getDescription(): string;

  /**
   * Sets the ticket description.
   */
  public function setDescription(string $description): static;

  /**
   * Gets the ticket priority.
   */
  public function getPriority(): string;

  /**
   * Sets the ticket priority.
   */
  public function setPriority(string $priority): static;

  /**
   * Gets the ticket status.
   */
  public function getStatus(): string;

  /**
   * Sets the ticket status.
   */
  public function setStatus(string $status): static;

  /**
   * Gets the assigned user ID.
   */
  public function getAssignedToId(): ?int;

  /**
   * Sets the assigned user ID.
   */
  public function setAssignedToId(?int $uid): static;

  /**
   * Gets the creator user ID.
   */
  public function getCreatedById(): int;

  /**
   * Sets the creator user ID.
   */
  public function setCreatedById(int $uid): static;

}
