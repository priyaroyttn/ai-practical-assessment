<?php

declare(strict_types=1);

namespace Drupal\support_ticket\Entity;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Entity\EntityAccessControlHandler;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Session\AccountInterface;

/**
 * Access control handler for Ticket entities.
 */
final class TicketAccessControlHandler extends EntityAccessControlHandler {

  /**
   * {@inheritdoc}
   */
  protected function checkAccess(EntityInterface $entity, $operation, AccountInterface $account): AccessResult {
    if ($account->hasPermission('administer support tickets')) {
      return AccessResult::allowed()->cachePerPermissions();
    }

    return match ($operation) {
      'view', 'view label' => AccessResult::allowedIfHasPermission($account, 'view support tickets')
        ->cachePerPermissions(),
      'update' => AccessResult::allowedIfHasPermission($account, 'edit support tickets')
        ->cachePerPermissions(),
      'delete' => AccessResult::forbidden()->cachePerPermissions(),
      default => AccessResult::neutral(),
    };
  }

  /**
   * {@inheritdoc}
   */
  protected function checkCreateAccess(AccountInterface $account, array $context, $entity_bundle = NULL): AccessResult {
    return AccessResult::allowedIfHasPermission($account, 'create support tickets')
      ->orIf(AccessResult::allowedIfHasPermission($account, 'administer support tickets'))
      ->cachePerPermissions();
  }

}
