<?php

namespace Condoedge\Utils\Services\Navigation;

use Condoedge\Utils\Contracts\HasPagePlaceholder;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route as Router;
use Illuminate\Support\Str;
use Kompo\Routing\Router as KompoRouter;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/** The placeholders the pages of a layout declare (HasPagePlaceholder), with the addresses each one stands for. */
class PagePlaceholders
{
    /** The address changes with the user, the language and what the host adds, so the browser never reuses the shapes of another. */
    public static function url(string $layout, array $context = []): string
    {
        return route('utils.page-placeholders', [
            'layout' => $layout,
            'for' => md5(json_encode([auth()->id(), app()->getLocale(), $context])),
        ]);
    }

    /** @return Collection<Route> */
    public function routes(string $layout): Collection
    {
        return $this->pages()->filter(fn (Route $route) => is_a($this->component($route), HasPagePlaceholder::class, true)
            && KompoRouter::getMergedLayout($route) === $layout
            && !in_array('browser-load', $route->gatherMiddleware()));
    }

    public function forLayout(string $layout): array
    {
        return $this->routes($layout)->map(fn (Route $route) => [
            'addresses' => $this->safeAddresses($route),
            'shape' => rescue(fn () => $this->component($route)::pagePlaceholder()),
        ])->filter(fn ($page) => $page['addresses'] && $page['shape'])->values()->all();
    }

    public function component(Route $route): string
    {
        return Str::before($route->getActionName(), '@');
    }

    /** The addresses that can only open this page: a wrong shape is worse than none. */
    protected function safeAddresses(Route $route): array
    {
        return collect($this->addresses($route))
            ->filter(fn ($address) => $this->opens($address, $route))
            ->reject(fn ($address) => str_contains($address, '*') && $this->pages()->contains(
                fn (Route $other) => $other->uri() !== $route->uri()
                    && collect($this->addresses($other))->contains(fn ($otherAddress) => $this->overlap($address, $otherAddress))
            ))
            ->map(fn ($address) => request()->getBasePath() . $address)
            ->values()->all();
    }

    /** One address with its optional parameter and one without, a parameter being written *. */
    protected function addresses(Route $route): array
    {
        $uri = '/' . ltrim($route->uri(), '/');
        $address = fn ($uri) => preg_replace('#[^/]*\{[^/]*#', '*', $uri);

        return array_unique([$address($uri), $address(preg_replace('#/\{[^/]+\?\}$#', '', $uri))]);
    }

    protected function opens(string $address, Route $route): bool
    {
        try {
            return Router::getRoutes()->match(Request::create(str_replace('*', '1', $address)))->uri() === $route->uri();
        } catch (HttpExceptionInterface) {
            return false;
        }
    }

    protected function overlap(string $address, string $other): bool
    {
        $segments = explode('/', $address);
        $otherSegments = explode('/', $other);

        return count($segments) === count($otherSegments) && collect($segments)->zip($otherSegments)
            ->every(fn ($pair) => $pair[0] === $pair[1] || $pair->contains('*'));
    }

    protected function pages(): Collection
    {
        return collect(Router::getRoutes()->getRoutesByMethod()['GET'] ?? [])->reject(fn (Route $route) => $route->isFallback);
    }
}
