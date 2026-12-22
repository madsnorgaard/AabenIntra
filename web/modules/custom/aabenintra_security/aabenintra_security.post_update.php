<?php

/**
 * @file
 * Post update functions for the AabenIntra Security module.
 */

declare(strict_types=1);

use Drupal\user\Entity\Role;
use Drupal\user\RoleInterface;

/**
 * Close anonymous access to content, search, comments and media.
 *
 * Hosted tenants deploy through `drush updb` and never run deploy_post.sh, so
 * the revoke there did not reach them. New tenants get it from
 * install_prod.sh. A public demo tenant (public_demo) keeps its permissions.
 */
function aabenintra_security_post_update_revoke_anonymous_content_access(): void {
  if (\Drupal::config('aabenintra_security.settings')->get('public_demo')) {
    return;
  }
  $role = Role::load(RoleInterface::ANONYMOUS_ID);
  if (!$role) {
    return;
  }
  foreach (['access content', 'search content', 'access comments', 'view media'] as $permission) {
    $role->revokePermission($permission);
  }
  $role->save();
}
