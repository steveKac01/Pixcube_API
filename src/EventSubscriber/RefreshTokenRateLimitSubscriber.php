<?php

namespace App\EventSubscriber;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\RateLimiter\RateLimiterFactory;

final class RefreshTokenRateLimitSubscriber implements EventSubscriberInterface
{
    public function __construct(
        #[Autowire(service: 'limiter.refresh_token')]
        private readonly RateLimiterFactory $refreshTokenLimiter,
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => ['onKernelRequest', 10],
        ];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();

        file_put_contents(
    '/tmp/refresh-limiter.log',
    json_encode([
        'method' => $request->getMethod(),
        'path' => $request->getPathInfo(),
        'route' => $request->attributes->get('_route'),
        'main' => $event->isMainRequest(),
    ]) . PHP_EOL,
    FILE_APPEND
);

       if ($request->attributes->get('_route') !== 'gesdinet_jwt_refresh_token') {
    return;
}

        $limiter = $this->refreshTokenLimiter->create(
            $request->getClientIp() ?? 'unknown'
        );

        $limit = $limiter->consume(1);

        if (!$limit->isAccepted()) {
            throw new TooManyRequestsHttpException(
                $limit->getRetryAfter()->getTimestamp() - time()
            );
        }
    }
}
