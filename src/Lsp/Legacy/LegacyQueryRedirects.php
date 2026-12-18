<?php

declare(strict_types=1);

namespace App\Lsp\Legacy;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\InputBag;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final readonly class LegacyQueryRedirects implements EventSubscriberInterface
{
    private const ROUTES = ['lsp_index', 'lsp_legacy_index_php', 'lsp_legacy_download_file_php'];
    private const FEED_ROUTES = ['lsp_index', 'lsp_category', 'lsp_user'];
    private const FEED_PARAMETERS = ['search', 'q', 'sort', 'order', 'page', 'commentsearch', 'plugins', 'license'];

    public function __construct(
        private UrlGeneratorInterface $urls,
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::REQUEST => 'onRequest'];
    }

    public function onRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();

        $route = $request->attributes->get('_route');

        $target = in_array($route, self::ROUTES, true) ? $this->resolve($route, $request->query) : null;

        if ($target === null && in_array($route, self::FEED_ROUTES, true)) {
            $feed = array_intersect_key($request->query->all(), array_flip(self::FEED_PARAMETERS));

            if (count($feed) < $request->query->count()) {
                $target = [$route, [...$request->attributes->get('_route_params'), ...$feed]];
            }
        }

        if ($target !== null) {
            $event->setResponse(new RedirectResponse($this->urls->generate(...$target), 301));
        }
    }

    /**
     * @return array{string, array<string, mixed>}|null
     */
    private function resolve(string $route, InputBag $q): ?array
    {
        $file = $q->get('file');
        $fileId = $file !== null ? (int) $file : null;
        $feed = array_intersect_key($q->all(), array_flip(self::FEED_PARAMETERS));

        return match (true) {
            $route === 'lsp_legacy_download_file_php'                        => $fileId !== null ? ['lsp_file_download', ['id' => $fileId]] : null,
            $q->get('action') === 'register'                                 => ['lsp_register', []],
            ctype_digit($q->getString('file'))                               => ['lsp_file', ['id' => $fileId]],
            $q->getString('category') !== ''                                 => ['lsp_category', ['category' => $q->getString('category'), 'subcategory' => $q->getString('subcategory'), ...$feed]],
            $q->get('action') === 'browse' && $q->getString('user') !== ''   => ['lsp_user', ['login' => $q->getString('user'), ...$feed]],
            $q->get('action') === 'browse'                                   => ['lsp_index', $feed],
            default                                                          => null,
        };
    }
}
