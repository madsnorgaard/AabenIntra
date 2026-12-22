<?php

declare(strict_types=1);

namespace Drupal\aabenintra_security\EventSubscriber;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Cache\CacheableRedirectResponse;
use Drupal\Core\EventSubscriber\HttpExceptionSubscriberBase;
use Drupal\Core\Routing\RedirectDestinationInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Url;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;

/**
 * Sends anonymous visitors to the login form instead of a 403 page.
 *
 * Only page views are redirected. Script endpoints keep their 403, because a
 * redirect would hand fetch() a login page with status 200.
 */
final class AnonymousLoginRedirectSubscriber extends HttpExceptionSubscriberBase {

  private const ENDPOINT_PREFIXES = ['/api/', '/aabenintra/'];

  public function __construct(
    private readonly AccountInterface $currentUser,
    private readonly RedirectDestinationInterface $redirectDestination,
  ) {}

  /**
   * {@inheritdoc}
   *
   * @return string[]
   *   The request formats this subscriber handles.
   */
  protected function getHandledFormats(): array {
    return ['html'];
  }

  /**
   * Redirects an anonymous 403 to /user/login?destination=<page>.
   */
  public function on403(ExceptionEvent $event): void {
    $request = $event->getRequest();
    if (!$this->currentUser->isAnonymous() || !$request->isMethodSafe()) {
      return;
    }
    // The route path carries no language prefix, unlike the request path.
    $path = $request->attributes->get('_route_object')?->getPath() ?? '';
    foreach (self::ENDPOINT_PREFIXES as $prefix) {
      if (str_starts_with($path, $prefix)) {
        return;
      }
    }

    $url = Url::fromRoute('user.login', [], [
      'absolute' => TRUE,
      'query' => $this->redirectDestination->getAsArray(),
    ])->toString(TRUE);
    // Core would otherwise redirect straight to an incoming ?destination=.
    $request->query->remove('destination');

    $response = new CacheableRedirectResponse($url->getGeneratedUrl());
    $response->addCacheableDependency($url);
    $response->addCacheableDependency($event->getThrowable());
    $response->addCacheableDependency((new CacheableMetadata())
      ->setCacheContexts(['user.roles:anonymous', 'url'])
      ->setCacheTags(['4xx-response']));
    $event->setResponse($response);
  }

}
