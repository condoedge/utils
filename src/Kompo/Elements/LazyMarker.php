<?php

namespace Condoedge\Utils\Kompo\Elements;

use Kompo\Elements\Block;

/**
 * Hands its LazyComponent to the streaming engine (VlLazyMarker). It draws nothing, unless the
 * fragment fails: then it shows a retry link in place of the placeholder.
 */
class LazyMarker extends Block
{
    public $vueComponent = 'LazyMarker';

    const BATCH_KEY_DEFAULT = 'default';

    public function lazyConfig(array $payload, string $panelId)
    {
        return $this->config([
            '_lazyPayload' => $payload,
            '_lazyPanelId' => $panelId,
            '_lazyBatchKey' => static::BATCH_KEY_DEFAULT,
            '_lazyRetryLabel' => __('utils.lazy-retry'),
        ]);
    }
}
