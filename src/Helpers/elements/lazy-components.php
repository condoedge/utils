<?php

use Condoedge\Utils\Kompo\Elements\TabLoad;
use Condoedge\Utils\Services\LazyComponent\LazyComponentRegistry;

if (!function_exists('lazySpinnerPlaceholder')) {
    function lazySpinnerPlaceholder()
    {
        return _Rows(
            _Rows(
                _Rows()->class('bg-gray-200 opacity-50 w-full rounded-xl h-full'),
            )->class('vlPanelLoading w-full rounded-xl overflow-hidden')->style('min-height: var(--lazy-h, auto); width: var(--lazy-w, auto)')
        )->class('p-8 h-full');
    }
}

\Kompo\Elements\BaseElement::macro('refreshLazyComponent', function ($params = [], $componentName = null) {
    $componentName = $componentName ?? request('componentFn');

    return $this->selfGet($componentName, array_merge(request()->all(), $params))->inPanel(request('panel_id'));
});

// Per-tab load sugar: writes the TabLoad case name ResponsiveTabs reads from _tabLoad.
\Kompo\Elements\BaseElement::macro('loadEager', function () {
    $this->config(['_tabLoad' => TabLoad::Eager->name]);

    return $this;
});

\Kompo\Elements\BaseElement::macro('loadOnLoad', function () {
    $this->config(['_tabLoad' => TabLoad::OnLoad->name]);

    return $this;
});

\Kompo\Elements\BaseElement::macro('loadOnShow', function () {
    $this->config(['_tabLoad' => TabLoad::OnShow->name]);

    return $this;
});

// Routes a _LazyComponent into a named stream lane: the coalescer opens one fetch per key.
\Kompo\Elements\BaseElement::macro('lazyBatch', function (string $key) {
    $first = $this->elements[0] ?? null;

    $target = match (true) {
        $first instanceof \Condoedge\Utils\Kompo\Elements\LazyMarker => $first,
        $first instanceof \Condoedge\Utils\Kompo\Elements\LazyComponent => $first->elements[0] ?? $this,
        default => $this,
    };

    $target->config(['_lazyBatchKey' => $key]);

    return $this;
});

if (!function_exists('lazyComponent')) {
    function lazyComponent($componentFnName, $placeholder = null, $params = [])
    {
        $panelId = uniqid('lazy-component-');
        $containerId = uniqid('lazy-component-container-');

        $placeholder = $placeholder ?: lazySpinnerPlaceholder();

        $params = array_merge($params, ['_lazy' => true, 'panel_id' => $panelId, 'container_id' => $containerId, 'componentFn' => $componentFnName]);

        return _Rows(
            _Hidden()->onLoad->selfGet($componentFnName, $params)->inPanel($panelId)->panelLoading($containerId),

            _Panel(
                $placeholder
            )->id($panelId),
        )->id($containerId);
    }
}

if (!function_exists('lazyBatchComponent')) {
    function lazyBatchComponent($componentFnName, $placeholder = null, $placeholderSizes = 'w-6 h-4')
    {
        if ($placeholder) {
            return _Div($placeholder->id($componentFnName));
        }

        return _Div(
            _Rows()->class('bg-white animate-pulse rounded-lg opacity-40 animation-duration-100')->class($placeholderSizes)
                ->id($componentFnName)
        );
    }
}

if (!function_exists('_LazyComponent')) {
    /**
     * Create a lazy-loaded component using an inline closure or Komponent class.
     *
     * The closure's *code* is compiled to storage/framework/kompo-lazy/, keyed by the
     * closure's own file:line:mtime. Its captured variables are NOT compiled: they are
     * lifted out and travel with each request, encrypted. That separation is what lets
     * one compiled file serve every person — the cache is shared, the data is not.
     *
     * So capture freely; it is per-request:
     *   _LazyComponent(fn() => _Html('content'), 'card')
     *   _LazyComponent(fn() => $this->heavyMethod(), 'metric')     // $this is rebound per request
     *   _LazyComponent(function () use ($id) { ... }, 'table')     // $id travels encrypted
     *   _LazyComponent(MyForm::class, ['campaign_id' => $id], 'card')
     *
     * Two constraints:
     *  - Capture ids, not models — every captured value is serialized into each render's
     *    payload.
     *  - One lazy closure per line. Two closures declared on the same line cannot be told
     *    apart when their code is extracted, and both would compile to the first one's body.
     *
     * @param Closure|string $fn         Closure returning elements, or Komponent class name
     * @param string|array|object $placeholder  Preset name, custom element, or store array (when $fn is class)
     * @param string|object $presetOrPlaceholder  Preset name when using class syntax
     * @return \Condoedge\Utils\Kompo\Elements\LazyComponent
     */
    function _LazyComponent($fn, $placeholder = 'default', $presetOrPlaceholder = null)
    {
        // Sugar syntax: _LazyComponent(MyForm::class, ['store' => 'data'], 'card')
        // Normalised to a closure so there is exactly one code path to reason about.
        if (is_string($fn) && class_exists($fn)) {
            $store = is_array($placeholder) ? $placeholder : [];
            $placeholder = $presetOrPlaceholder ?? 'default';
            $class = $fn;

            $fn = fn () => new $class($store);
        }

        $ref = (new LazyComponentRegistry())->store($fn);

        return new \Condoedge\Utils\Kompo\Elements\LazyComponent($ref, $placeholder, $fn);
    }
}

if (!function_exists('_LazyStat')) {
    /**
     * The value of a stat box, loaded after the box: _BoxLabelNum($icon, $label, _LazyStat(fn () => ...)).
     *
     * Figures read from one query share it with once() on the komponent and one ->lazyBatch() lane:
     *
     *   _LazyStat(fn () => _Currency($this->kpis()['revenue']))->lazyBatch('kpis')
     *   protected function kpis() { return once(fn () => $this->service->getKpis()); }
     */
    function _LazyStat($fn, string $preset = 'stat')
    {
        return _LazyComponent($fn, $preset);
    }
}

if (!function_exists('_LazyMethod')) {
    /**
     * Lazy-loads a public, argument-less method of the komponent: _LazyMethod('organismsCard', 'card').
     * To pass arguments, use _LazyComponent(fn () => $this->method($id)).
     */
    function _LazyMethod(string $method, $placeholder = 'default')
    {
        return _LazyComponent(function () use ($method) { return $this->{$method}(); }, $placeholder);
    }
}

if (!function_exists('_lazyPlaceholder')) {
    /**
     * Returns a skeleton placeholder element for the given preset.
     *
     * CSS variables (set via ->style() on the _LazyComponent container):
     *   --lazy-bg        Background color of shimmer bars (default: #e5e7eb / gray-200)
     *   --lazy-opacity   Opacity of secondary bars (default: varies by preset)
     *   --lazy-h         Height of the main skeleton block (default: varies by preset)
     *   --lazy-w         Width of the main skeleton block (default: 100%)
     *
     * Presets:
     *   'default' — Clean skeleton pulse (gray shimmer, no spinner)
     *   'spinner' — Legacy spinner overlay (vlPanelLoading)
     *   'metric'  — Small card matching _BoxLabelNum dimensions
     *   'number'  — Compact inline number placeholder
     *   'stat'    — Headline figure, tinted with the color of the text it stands for (_LazyStat)
     *   'chart'   — Tall card matching ApexChart dimensions
     *   'card'    — Standard card-sized skeleton
     *   'table'   — Multiple rows matching table layout
     *   'section' — Full-width section skeleton
     *   'tab'     — A title and a page of rows, on any background (_LazyTab)
     */
    function _lazyPlaceholder(string $preset = 'default')
    {
        $bar = 'animate-pulse rounded-lg';
        $bg = 'background-color: var(--lazy-bg, #e5e7eb)';
        $bgDim = 'background-color: var(--lazy-bg, #e5e7eb); opacity: var(--lazy-opacity, 0.5)';
        $bgFaint = 'background-color: var(--lazy-bg, #e5e7eb); opacity: var(--lazy-opacity, 0.3)';

        return match($preset) {
            'default' => _Rows(
                _Rows()->class("$bar rounded-xl")
                    ->style("$bgDim; min-height: var(--lazy-h, 200px); width: var(--lazy-w, 100%)"),
            )->class('animate-pulse'),

            'spinner' => lazySpinnerPlaceholder()
                ->style('min-height: var(--lazy-h, auto); width: var(--lazy-w, 100%)'),

            'metric' => _Rows(
                _Rows()->class("$bar h-3 w-24 mb-2")->style($bg),
                _Rows()->class("$bar h-7 w-16")->style($bg),
            )->class('animate-pulse')->style('min-height: var(--lazy-h, auto); width: var(--lazy-w, auto)'),

            'number' => _Rows(
                _Rows()->class("$bar h-6 w-16")->style($bg),
            )->class('animate-pulse')->style('min-height: var(--lazy-h, auto); width: var(--lazy-w, auto)'),

            'stat' => _Rows()->class('lazy-sheen rounded-lg h-9 w-28 max-w-full')
                ->style('background-color: color-mix(in srgb, currentColor 22%, transparent)'),

            'chart' => _Rows(
                _Rows()->class("$bar h-4 w-32 mb-4")->style($bg),
                _Rows()->class("$bar rounded-xl")
                    ->style("$bgDim; min-height: var(--lazy-h, 300px); width: var(--lazy-w, 100%)"),
            )->class('animate-pulse'),

            'card' => _Rows(
                _Rows()->class("$bar h-4 w-40 mb-3")->style($bg),
                _Rows()->class("$bar h-3 w-full mb-2")->style($bgDim),
                _Rows()->class("$bar h-3 w-3/4")->style($bgDim),
            )->class('animate-pulse')->style('min-height: var(--lazy-h, auto); width: var(--lazy-w, auto)'),

            'table' => _Rows(
                _Rows()->class("$bar h-4 w-full mb-4")->style($bg),
                ...array_map(fn() =>
                    _Rows()->class("$bar h-3 w-full mb-3")->style($bgDim),
                    range(1, 5)
                ),
            )->class('animate-pulse')->style('min-height: var(--lazy-h, auto); width: var(--lazy-w, auto)'),

            'section' => _Rows(
                _Rows()->class("$bar h-5 w-48 mb-4")->style($bg),
                _Columns(
                    _Rows()->class("$bar rounded-xl")->style("$bgFaint; min-height: var(--lazy-h, 200px)")->col('col-md-6'),
                    _Rows()->class("$bar rounded-xl")->style("$bgFaint; min-height: var(--lazy-h, 200px)")->col('col-md-6'),
                ),
            )->class('animate-pulse')->style('width: var(--lazy-w, auto)'),

            'tab' => _Rows(
                _Rows()->class('rounded h-6 w-48 max-w-full mb-8')->style($bg),
                _Rows(collect([1, 0.85, 0.7, 0.55, 0.4])->map(fn ($opacity) => _FlexBetween(
                    _Rows(
                        _Rows()->class('rounded h-4 w-44 max-w-full')->style($bg),
                        _Rows()->class('rounded h-3 w-56 max-w-full')->style($bgDim),
                    )->class('gap-2 flex-1 min-w-0'),
                    _Rows()->class('rounded-full h-6 w-24 shrink-0')->style($bgDim),
                )->class('gap-8 py-4')->style("opacity: $opacity"))),
            )->class('animate-pulse py-4'),

            'rows' => _Rows(
                ...array_map(fn() =>
                    _Rows()->class("$bar h-8 my-1")->style($bg),
                    range(1, 4)
                ),
            )->class('animate-pulse p-2 opacity-60')
              ->style('width: var(--lazy-w, auto)'),

            default => _Rows(
                _Rows()->class("$bar rounded-xl")
                    ->style("$bgDim; min-height: var(--lazy-h, 200px); width: var(--lazy-w, 100%)"),
            )->class('animate-pulse'),
        };
    }
}

if (!function_exists('_PagePlaceholder')) {
    /** What pagePlaceholder() returns: ->list(), ->cards(), ->fields(), or ->with() for any elements. */
    function _PagePlaceholder(?string $title = null)
    {
        return new \Condoedge\Utils\Kompo\Elements\PagePlaceholder($title);
    }
}

function _LazyTabs(...$tabs)
{
    return _ResponsiveTabs(...$tabs)->eagerActiveTab();
}

if (!function_exists('_LazyTab')) {
    /** A tab that loads when it is first opened; ->loadOnLoad() fetches it right after the page instead. */
    function _LazyTab($closure, $placeholderPreset = 'tab')
    {
        return _SwipeableTab(
            _LazyComponent($closure, $placeholderPreset),
        )->style('--lazy-bg: rgba(0, 21, 64, 0.12); --lazy-opacity: 0.65; --lazy-h: 300px');
    }
}

if (!function_exists('_LazyResponsive')) {
    /**
     * Render only the viewport-matching side now; lazy-load the other side once
     * on the first resize across the breakpoint. See LazyResponsive for details.
     *
     *   _LazyResponsive(
     *       fn () => new MyInvoicesMobile(),  // below breakpoint
     *       fn () => new MyInvoicesTable(),   // at/above breakpoint
     *       'md',
     *   )
     *
     * @param Closure|object $mobile  Closure (preferred) or pre-built element
     * @param Closure|object $desktop Closure (preferred) or pre-built element
     */
    function _LazyResponsive($mobile, $desktop, string $breakpoint = 'md', string $mobilePreset = 'spinner', string $desktopPreset = 'table')
    {
        return new \Condoedge\Utils\Kompo\Elements\LazyResponsive(
            $mobile instanceof \Closure ? $mobile : fn () => $mobile,
            $desktop instanceof \Closure ? $desktop : fn () => $desktop,
            $breakpoint,
            $mobilePreset,
            $desktopPreset,
        );
    }
}

if (!function_exists('_LazyCollapsible')) {
    /**
     * Lazy-loading collapsible. Title bar always visible; body slides in/out.
     * Body lazy-loads via the closure on FIRST expand; subsequent toggles
     * are pure slide animations (no re-fetch).
     *
     *   _LazyCollapsible(
     *       _Flex(_Html('Section'), _Html()->icon('icon-up')->id('icon-1')),
     *       fn() => new MyTable(['id' => $id]),
     *       'table',
     *       iconId: 'icon-1',
     *   )
     */
    function _LazyCollapsible($title, $bodyClosure, string $skeletonPreset = 'default', ?string $iconId = null)
    {
        return new \Condoedge\Utils\Kompo\Elements\LazyCollapsible($title, $bodyClosure, $skeletonPreset, $iconId);
    }
}