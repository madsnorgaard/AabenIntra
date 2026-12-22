<?php

declare(strict_types=1);

namespace Drupal\aabenintra_security\Routing;

use Drupal\aabenintra_security\EventSubscriber\SecurityHeadersSubscriber;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Routing\RouteSubscriberBase;
use Symfony\Component\Routing\RouteCollection;

/**
 * Opens the read-only pages to visitors on a public demo tenant.
 *
 * Off unless aabenintra_security.settings:public_demo is TRUE. The routes
 * still require 'access content'. The people directory and the expert finder
 * stay behind the login: they print the mail address of every account,
 * including the administrator's.
 */
final class PublicDemoRouteSubscriber extends RouteSubscriberBase {

  private const PUBLIC_ROUTES = [
    'aabenintra_activity.feed',
    'aabenintra_channels.channel',
    'aabenintra_channels.directory',
    'aabenintra_channels.news',
    'aabenintra_dashboard.page',
    'aabenintra_directory.org_chart',
    'aabenintra_kudos.wall',
  ];

  public function __construct(
    private readonly ConfigFactoryInterface $configFactory,
  ) {}

  /**
   * {@inheritdoc}
   */
  protected function alterRoutes(RouteCollection $collection): void {
    if (!$this->configFactory->get(SecurityHeadersSubscriber::CONFIG_NAME)->get('public_demo')) {
      return;
    }
    foreach (self::PUBLIC_ROUTES as $name) {
      $route = $collection->get($name);
      if ($route) {
        $requirements = $route->getRequirements();
        unset($requirements['_user_is_logged_in']);
        $route->setRequirements($requirements);
      }
    }
  }

}
