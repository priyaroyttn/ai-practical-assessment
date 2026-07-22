<?php

declare(strict_types=1);

namespace Drupal\support_ticket\Entity;

use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\user\EntityOwnerInterface;

/**
 * Provides an interface for TicketComment entities.
 */
interface TicketCommentInterface extends ContentEntityInterface, EntityOwnerInterface {

  /**
   * Gets the parent ticket ID.
   */
  public function getTicketId(): int;

  /**
   * Sets the parent ticket ID.
   */
  public function setTicketId(int $ticket_id): static;

  /**
   * Gets the comment message.
   */
  public function getMessage(): string;

  /**
   * Sets the comment message.
   */
  public function setMessage(string $message): static;

  /**
   * Gets the author user ID.
   */
  public function getCreatedById(): int;

  /**
   * Sets the author user ID.
   */
  public function setCreatedById(int $uid): static;

  /**
   * Gets the created timestamp.
   */
  public function getCreatedTime(): ?int;

  /**
   * Sets the created timestamp.
   */
  public function setCreatedTime(int $timestamp): static;

}
