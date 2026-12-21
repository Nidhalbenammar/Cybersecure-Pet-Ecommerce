<?php

namespace App\EventSubscriber;

use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

final class SqlInjectionProtectionSubscriber implements EventSubscriberInterface
{
    private const PATTERNS = [
        '/\b(union(?:\s+all)?\s+select\b|\bselect\b.+\bfrom\b)/i',
        '/\b(insert\s+into|update\s+\w+\s+set|delete\s+from|drop\s+(?:table|database)|alter\s+table|truncate\s+table|create\s+(?:table|database)\b)/i',
        '/\b(?:or|and)\s+(?:["\']?[a-z_][a-z0-9_.]*["\']?\s*)?(?:=|<>|!=|<|>|like\b)/i',
        '/\b(?:or|and)\s+(?:["\']?\d+["\']?\s*=\s*["\']?\d+|["\']?[a-z_][a-z0-9_.]*["\']?\s*=\s*["\']?[a-z_][a-z0-9_.]*["\']?)/i',
        '/(?:--\s|\/\*|\*\/)/',
        '/(?:;\s*(?:select|insert|update|delete|drop|alter|truncate|create)\b)/i',
        '/\b(?:sleep|benchmark|pg_sleep|waitfor\s+delay)\s*\(/i',
        '/\b(?:information_schema|sys(?:\.|\b)|xp_\w+|load_file|into\s+outfile)\b/i',
        '/(?:\b0x[0-9a-f]+\b)/i',
    ];

    public function __construct(
        private readonly LoggerInterface $logger,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => ['protectRequest', 100],
        ];
    }

    public function protectRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $fields = array_merge(
            $request->query->all(),
            $request->request->all(),
        );
        $routeParams = $request->attributes->get('_route_params', []);
        if (is_array($routeParams)) {
            $fields = array_merge($fields, $routeParams);
        }

        if ($request->getContentTypeFormat() === 'json') {
            try {
                $json = $request->toArray();
                if (is_array($json) && $json !== []) {
                    $fields = array_merge($fields, $json);
                }
            } catch (\Throwable) {
                // Invalid JSON will be handled by Symfony or the application.
            }
        }

        foreach ($fields as $fieldName => $value) {
            if ($this->containsSqlInjection($value)) {
                $this->logger->warning('Blocked potential SQL injection payload.', [
                    'field' => $fieldName,
                    'ip' => $request->getClientIp(),
                    'path' => $request->getPathInfo(),
                ]);

                if ($request->getContentTypeFormat() === 'json'
                    || str_contains((string) $request->headers->get('Accept'), 'application/json')) {
                    $event->setResponse(new Response(
                        json_encode(['error' => 'Invalid input detected.'], JSON_UNESCAPED_SLASHES),
                        400,
                        ['Content-Type' => 'application/json'],
                    ));
                    return;
                }

                $target = $request->getBaseUrl() . $request->getPathInfo();
                $referer = (string) $request->headers->get('referer', '');
                if ($referer !== '') {
                    $refererUrl = parse_url($referer);
                    $host = $request->getHost();
                    if (($refererUrl['host'] ?? null) === $host) {
                        $target = ($refererUrl['path'] ?? '/');
                        if (($refererUrl['query'] ?? '') !== '') {
                            $target .= '?' . $refererUrl['query'];
                        }
                    }
                }

                $response = new RedirectResponse($target, 303);
                $response->headers->setCookie(Cookie::create(
                    'invalid_input',
                    '1',
                    time() + 30,
                    '/',
                    null,
                    null,
                    false,
                    false,
                    Cookie::SAMESITE_LAX,
                ));
                $event->setResponse($response);
                return;
            }
        }
    }

    private function containsSqlInjection(mixed $value): bool
    {
        if (is_array($value)) {
            foreach ($value as $item) {
                if ($this->containsSqlInjection($item)) {
                    return true;
                }
            }
            return false;
        }

        if (!is_string($value) && !is_numeric($value)) {
            return false;
        }

        $value = trim((string) $value);
        if ($value === '') {
            return false;
        }

        foreach (self::PATTERNS as $pattern) {
            if (preg_match($pattern, $value) === 1) {
                return true;
            }
        }

        return false;
    }
}
