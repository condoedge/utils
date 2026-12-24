<?php

namespace Condoedge\Utils\Http\Controllers;

use Closure;
use Condoedge\Utils\Services\LazyComponent\LazyComponentRegistry;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Kompo\Elements\BaseElement;
use Kompo\Routing\Dispatcher;

abstract class LazyComponentBaseController
{
    /** Renders what LazyComponent::lazyPayload() describes, against the host komponent of the current request. */
    protected function renderLazyPayload(array $payload)
    {
        $envelope = $this->openEnvelope($payload);

        $closure = (new LazyComponentRegistry())->retrieve($envelope['key'], $envelope['use']);

        if (!$closure) {
            abort(404, 'Lazy component expired or not found.');
        }

        $komponent = $this->bootHost();

        $bound = Closure::bind($closure, $komponent, get_class($komponent));
        $result = $bound ? $bound() : $closure();

        return static::prepareElementsResult($result, $komponent);
    }

    protected function bootHost()
    {
        app()->instance('bootFlag', false);

        $komponent = Dispatcher::bootKomponentForAction();

        app()->instance('bootFlag', true);

        return $komponent;
    }

    /**
     * The key, captured variables and audience of a fragment. The envelope is authenticated-encrypted
     * and tied to its key, so a tampered or swapped one fails closed.
     */
    protected function openEnvelope(array $payload): array
    {
        try {
            $envelope = Crypt::decrypt($payload['_lazyUse'] ?? '');
        } catch (DecryptException) {
            abort(400, 'Invalid lazy component payload.');
        }

        if (($envelope['key'] ?? null) !== ($payload['_lazyId'] ?? null)) {
            abort(400, 'Invalid lazy component payload.');
        }

        return $envelope;
    }

    protected static function prepareElementsResult($result, $komponent)
    {
        if (is_array($result)) {
            return collect($result)->filter()->each(function ($el) use ($komponent) {
                if ($el instanceof BaseElement) {
                    $el->prepareForDisplay($komponent);
                    $el->mountedHook($komponent);
                }
            })->values()->all();
        }

        return $result;
    }
}
