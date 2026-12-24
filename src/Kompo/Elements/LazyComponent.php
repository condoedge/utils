<?php

namespace Condoedge\Utils\Kompo\Elements;

use Closure;
use Condoedge\Utils\Services\LazyComponent\LazyComponentRef;
use Illuminate\Support\Facades\Crypt;
use Kompo\Rows;

class LazyComponent extends Rows
{
    protected $lazyRef;
    protected $closure; // Kept so _LazyTabs can run the active tab eagerly.

    /**
     * Create a lazy-loaded component from a stored closure.
     *
     * The marker carries two separate things: the key of the shared compiled file,
     * and this render's captured variables, encrypted. Keeping them apart is the
     * point — the file is shared by every render of the call site, the variables
     * are not.
     *
     * @param LazyComponentRef $ref         Key + captured variables from the registry
     * @param string|object    $placeholder Preset name or custom placeholder element
     */
    public function __construct(LazyComponentRef $ref, $placeholder = 'default', ?Closure $closure = null)
    {
        $this->lazyRef = $ref;
        $this->closure = $closure;

        // Per-instance ids, not derived from the key: one call site rendered in a loop
        // shares a key, and would otherwise emit duplicate DOM ids for every row.
        $panelId = uniqid('lazy-p-');
        $containerId = uniqid('lazy-c-');

        $placeholderEl = is_string($placeholder)
            ? _lazyPlaceholder($placeholder)
            : $placeholder;

        $marker = LazyMarker::form()->lazyConfig(static::lazyPayload($ref), $panelId);

        // .lazy-pending is there exactly as long as the value is not.
        parent::__construct($marker, _Panel(_Div($placeholderEl)->class('lazy-pending'))->id($panelId));

        $this->id($containerId)
             ->config([
                 '_lazyId' => $ref->key,
                 '_lazyPanelId' => $panelId,
                 '_lazyContainerId' => $containerId,
             ]);
    }

    /**
     * Request params for a lazy fetch: the page's own, then the fragment's key and its encrypted envelope.
     *
     * The envelope hides the captured variables and proves they were not tampered with. It also says
     * whether a guest page issued it: any other fragment needs a signed-in user.
     */
    public static function lazyPayload(LazyComponentRef $ref): array
    {
        return array_merge(request()->all(), [
            '_lazyId' => $ref->key,
            '_lazyUse' => Crypt::encrypt(['key' => $ref->key, 'use' => $ref->use, 'guest' => !auth()->check()]),
        ]);
    }

    /** The captured variables for this render, for callers that execute the closure inline. */
    public function lazyUse(): array
    {
        return $this->lazyRef->use;
    }
}
