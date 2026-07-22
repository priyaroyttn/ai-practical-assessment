<?php

declare(strict_types=1);

namespace Drupal\support_ticket\Entity;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Entity\EntityAccessControlHandler;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Session\AccountInterface;

/**
 * Access control handler for TicketComment entities.
 */
final class TicketCommentAccessControlHandler extends EntityAccessControlHandler {

  /**
   * {@inheritdoc}
   */
  protected function checkAccess(EntityInterface $entity, $operation, AccountInterface $account): AccessResult {
    if ($account->hasPermission('administer support tickets')) {
      return AccessResult::allowed()->cachePerPermissions();
    }

    return match ($operation) {
      'view', 'view label' => AccessResult::allowedIfHasPermission($account, 'view support ticket comments')
        ->cachePerPermissions(),
      'update' => AccessResult::allowedIfHasPermission($account, 'edit support tickets')
        ->cachePerPermissions(),
      'delete' => AccessResult::allowedIfHasPermission($account, 'edit support tickets')
        ->cachePerPermissions(),
      default => AccessResult::neutral(),
    };
  }

  /**
   * {@inheritdoc}
   */
  protected function checkCreateAccess(AccountInterface $account, array $context, $entity_bundle = NULL): AccessResult {
    return AccessResult::allowedIfHasPermission($account, 'add support ticket comments')
      ->orIf(AccessResult::allowedIfHasPermission($account, 'administer support tickets'))
      ->cachePerPermissions();
  }

}
