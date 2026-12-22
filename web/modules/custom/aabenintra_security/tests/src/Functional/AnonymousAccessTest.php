<?php

declare(strict_types=1);

namespace Drupal\Tests\aabenintra_security\Functional;

use Drupal\Tests\BrowserTestBase;
use Drupal\search\Entity\SearchPage;
use Drupal\user\Entity\Role;
use Drupal\user\RoleInterface;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Anonymous visitors see no content and land on the login form.
 */
#[Group('aabenintra_security')]
#[RunTestsInSeparateProcesses]
final class AnonymousAccessTest extends BrowserTestBase {

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['node', 'search', 'aabenintra_security', 'aabenintra_theme', 'aabenintra_dashboard'];

  /**
   * The post update closes an open tenant; visitors are sent to log in.
   */
  public function testPostUpdateClosesAnonymousAccess(): void {
    $permissions = ['access content', 'search content'];
    // Core ships no search page, so /search/node would be a 404 here.
    SearchPage::create([
      'id' => 'node_search',
      'label' => 'Content',
      'path' => 'node',
      'plugin' => 'node_search',
    ])->save();
    $anonymous = Role::load(RoleInterface::ANONYMOUS_ID);
    self::assertInstanceOf(RoleInterface::class, $anonymous);
    foreach ($permissions as $permission) {
      $anonymous->grantPermission($permission);
    }
    $anonymous->save();
    $this->drupalCreateContentType(['type' => 'story', 'name' => 'Story']);
    $node = $this->drupalCreateNode(['type' => 'story', 'title' => 'Intern nyhed', 'status' => 1]);
    $path = '/node/' . $node->id();

    $this->drupalGet($path);
    $this->assertSession()->pageTextContains('Intern nyhed');

    \Drupal::moduleHandler()->loadInclude('aabenintra_security', 'php', 'aabenintra_security.post_update');
    aabenintra_security_post_update_revoke_anonymous_content_access();
    $role = Role::load(RoleInterface::ANONYMOUS_ID);
    self::assertInstanceOf(RoleInterface::class, $role);
    self::assertSame([], array_intersect($permissions, $role->getPermissions()));

    foreach ([$path, '/search/node'] as $closed) {
      $this->drupalGet($closed);
      $this->assertSession()->addressEquals('/user/login');
      $this->assertSession()->statusCodeEquals(200);
      $this->assertSession()->pageTextNotContains('Intern nyhed');
    }

    // An incoming destination must not bypass the login form.
    $this->drupalGet($path, ['query' => ['destination' => 'user/password']]);
    $this->assertSession()->addressEquals('/user/login');

    $this->drupalGet('/dashboard');
    $this->assertSession()->addressEquals('/user/login');

    // Script endpoints keep the status their callers check for.
    $this->drupalGet('/aabenintra/preferences');
    $this->assertSession()->statusCodeEquals(403);

    // Logging in returns the visitor to the page they asked for.
    $account = $this->drupalCreateUser(['access content']);
    self::assertNotFalse($account);
    $this->drupalGet($path);
    $this->submitForm(['name' => $account->getAccountName(), 'pass' => $account->passRaw], 'Log in');
    $this->assertSession()->addressEquals($path);
    $this->assertSession()->pageTextContains('Intern nyhed');

    // A logged-in user without access still gets a real 403.
    $this->drupalGet('/admin/config');
    $this->assertSession()->statusCodeEquals(403);
  }

  /**
   * A public demo tenant stays readable, but only its content pages.
   */
  public function testPublicDemoStaysOpen(): void {
    $this->config('aabenintra_security.settings')->set('public_demo', TRUE)->save();
    \Drupal::service('router.builder')->rebuild();
    $anonymous = Role::load(RoleInterface::ANONYMOUS_ID);
    self::assertInstanceOf(RoleInterface::class, $anonymous);
    $anonymous->grantPermission('access content')->save();
    $this->drupalCreateContentType(['type' => 'story', 'name' => 'Story']);
    $this->drupalCreateNode(['type' => 'story', 'title' => 'Demo nyhed', 'status' => 1]);

    \Drupal::moduleHandler()->loadInclude('aabenintra_security', 'php', 'aabenintra_security.post_update');
    aabenintra_security_post_update_revoke_anonymous_content_access();

    $this->drupalGet('/dashboard');
    $this->assertSession()->addressEquals('/dashboard');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->pageTextContains('Demo nyhed');

    $this->drupalGet('/aabenintra/preferences');
    $this->assertSession()->statusCodeEquals(403);
    $this->drupalGet('/admin/config');
    $this->assertSession()->addressEquals('/user/login');
  }

}
