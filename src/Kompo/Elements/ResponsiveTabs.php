<?php

namespace Condoedge\Utils\Kompo\Elements;

use Kompo\Rows;

class ResponsiveTabs extends Rows
{
    public $vueComponent = 'Rows';

    protected $tabLabels;
    protected $uniqueId;

    protected $breakpoint;

    protected $tabsClass;
    protected $tabsSelectedClass;
    protected $tabsUnselectedClass;
    protected $tabsCommonClass;

    protected $tabsCallbackDecoration;

    protected $tabParamKey = 'tab_number';

    protected $activeTab;
    protected $eagerActiveTab; // Tri-state: null unset, true active Eager, false active OnLoad.
    protected $containerLoad;

    public static $breakpoints = [
        'sm' => 'sm:block sm:hidden',
        'md' => 'md:block md:hidden',
        'lg' => 'lg:block lg:hidden',
        'xl' => 'xl:block xl:hidden',
        '2xl' => '2xl:block 2xl:hidden',
    ];

    public function __construct(...$args)
    {
        parent::__construct(...$args);

        $this->breakpoint('md');

        $this->tabLabels = collect($this->elements)->map(fn ($tab) => $tab?->label)->filter();
        $this->uniqueId = uniqid();
    }

    // Kompo boots the children here, before mounted(): an Eager tab's content has to be in place by then.
    public function prepareForDisplay($komponent)
    {
        $this->applyTabLoads();

        parent::prepareForDisplay($komponent);
    }

    public function mounted()
    {
        $activeTab = $this->activeTabIndex();

        $this->elements = [
            $this->selectTabs($activeTab),
            $this->tabsDecorated($activeTab),
        ];
    }

    /**
     * The tab shown first: its index (from 0) or the id given to the tab with ->id().
     * A tab parameter already in the URL (index or id) still wins, as it does in the browser.
     */
    public function activeTab($indexOrId = null)
    {
        $this->activeTab = $indexOrId;

        return $this;
    }

    /** Sugar for "the active tab loads Eager" (renders inline); eagerActiveTab(false) keeps it lazy. */
    public function eagerActiveTab($eager = true)
    {
        $this->eagerActiveTab = $eager;

        return $this;
    }

    /** Default load state for tabs that declare none of their own. */
    public function load(TabLoad $load)
    {
        $this->containerLoad = $load;

        return $this;
    }

    protected function activeTabIndex()
    {
        $persisted = $this->tabParamKey ? request($this->tabParamKey) : null;

        $index = $this->tabIndex($persisted) ?? $this->tabIndex($this->activeTab) ?? 0;

        // An index kept from a longer tab set: the browser falls back to the first tab too.
        return isset($this->elements[$index]) ? $index : 0;
    }

    /** Null for an id no tab has here: the tab can be absent for this user or this record. */
    protected function tabIndex($indexOrId)
    {
        if (is_numeric($indexOrId)) {
            return (int) $indexOrId;
        }

        $index = $indexOrId ? collect($this->elements)->search(fn ($tab) => $tab?->id == $indexOrId) : false;

        return $index === false ? null : $index;
    }

    protected function renderLazyTab($index)
    {
        $tab = $this->elements[$index] ?? null;
        $lazyElement = $tab?->elements[0] ?? null;
        $closure = is_object($lazyElement) ? getPrivateProperty($lazyElement, 'closure') : null;

        if ($closure) {
            $tab->content($closure());
        }
    }

    /** An Eager tab renders inline now; the others carry their resolved fetch trigger for the coalescer. */
    protected function applyTabLoads()
    {
        foreach ($this->elements as $index => $tab) {
            $load = $this->resolveTabLoad($index);

            if ($load === TabLoad::Eager) {
                $this->renderLazyTab($index);
                continue;
            }

            $this->setLazyTrigger($tab, $load->fetchTrigger());
            $this->setLazyBatchKey($tab, 'tab-' . $this->uniqueId . '-' . $index);
        }
    }

    protected function resolveTabLoad(int $index): TabLoad
    {
        $explicit = $this->tabExplicitLoad($this->elements[$index] ?? null);

        if ($explicit) {
            return $explicit;
        }

        $isActive = $index === $this->activeTabIndex();

        if ($isActive && $this->eagerActiveTab !== null) {
            return $this->eagerActiveTab ? TabLoad::Eager : TabLoad::OnLoad;
        }

        return $this->containerLoad ?? ($isActive ? TabLoad::Eager : TabLoad::OnShow);
    }

    protected function tabExplicitLoad($tab): ?TabLoad
    {
        $name = is_object($tab) ? $tab->config('_tabLoad') : null;

        return $name ? constant(TabLoad::class . '::' . $name) : null;
    }

    protected function setLazyTrigger($tab, ?string $trigger): void
    {
        $this->lazyMarker($tab)?->config(['_lazyTrigger' => $trigger]);
    }

    // Each non-eager tab streams in its own lane unless the caller set one with ->lazyBatch().
    protected function setLazyBatchKey($tab, string $batchKey): void
    {
        $marker = $this->lazyMarker($tab);

        if ($marker && $marker->config('_lazyBatchKey') === LazyMarker::BATCH_KEY_DEFAULT) {
            $marker->config(['_lazyBatchKey' => $batchKey]);
        }
    }

    protected function lazyMarker($tab)
    {
        $lazyComponent = $tab?->elements[0] ?? null;

        return $lazyComponent instanceof LazyComponent ? ($lazyComponent->elements[0] ?? null) : null;
    }

    public function breakpoint(string $breakpoint)
    {
        $this->breakpoint = $breakpoint;

        return $this;
    }

    public function tabsClass(string|null $tabsClass, $override = false)
    {
        if ($override) {
            $this->tabsClass = $tabsClass;
        } else {
            $this->tabsClass = $this->tabsClass ? $this->tabsClass . ' ' . $tabsClass : $tabsClass;
        }

        return $this;
    }

    public function tabsSelectedClass(string|null $tabsSelectedClass, $override = false)
    {
        if ($override) {
            $this->tabsSelectedClass = $tabsSelectedClass;
        } else {
            $this->tabsSelectedClass = $this->tabsSelectedClass ? $this->tabsSelectedClass . ' ' . $tabsSelectedClass : $tabsSelectedClass;
        }

        return $this;
    }

    public function tabsUnselectedClass(string|null $tabsUnselectedClass, $override = false)
    {
        if ($override) {
            $this->tabsUnselectedClass = $tabsUnselectedClass;
        } else {
            $this->tabsUnselectedClass = $this->tabsUnselectedClass ? $this->tabsUnselectedClass . ' ' . $tabsUnselectedClass : $tabsUnselectedClass;
        }

        return $this;
    }

    public function tabsCommonClass(string|null $tabsCommonClass, $override = false)
    {
        if ($override) {
            $this->tabsCommonClass = $tabsCommonClass;
        } else {
            $this->tabsCommonClass = $this->tabsCommonClass ? $this->tabsCommonClass . ' ' . $tabsCommonClass : $tabsCommonClass;
        }

        return $this;
    }

    public function tabsCallbackDecoration($tabsCallbackDecoration)
    {
        $this->tabsCallbackDecoration = $tabsCallbackDecoration;

        return $this;
    }

    public function tabParamKey($key = 'tab_number')
    {
        $this->tabParamKey = $key;

        return $this;
    }

    protected function tabsDecorated($activeTab)
    {
        $callback = $this->tabsCallbackDecoration;

        return _SwipeableTabs(...$this->elements)
            ->activeTab($activeTab)
            ->commonClass("hidden {$this->breakpoint}:block mr-8")
            ->when($this->tabsClass, fn ($el) => $el->class($this->tabsClass))
            ->when($this->tabsCommonClass, fn ($el) => $el->commonClass($this->tabsCommonClass . " hidden {$this->breakpoint}:block"))
            ->when($this->tabsSelectedClass, fn ($el) => $el->selectedClass($this->tabsSelectedClass, $this->tabsUnselectedClass))
            ->id('responsive-tabs-' . $this->uniqueId)
            ->config(['selectId' => 'tabs-select-' . $this->uniqueId])
            ->config(['tabParamKey' => $this->tabParamKey])
            ->when($callback && is_callable($callback), fn ($el) => $callback($el));
    }

    protected function selectTabs($activeTab)
    {
        return _Select()
            ->placeholder($this->tabLabels[0])
            ->id('tabs-select-' . $this->uniqueId)
            ->name('tabs_select', false)
            ->class("block {$this->breakpoint}:hidden without-x-icon whiteField")
            ->attr([
                'readonly' => 'readonly',
            ])
            ->options($this->tabLabels)
            ->value($activeTab)
            ->onChange(
                fn ($e) => $e
                    ->run($this->jsSelect())
            );
    }

    protected function jsSelect()
    {
        return '() => {
            function activateTabFromSelect(id)
            {
                let tabOptions = $(`#tabs-select-${id}`).closest(".vlInputWrapper")[0].querySelectorAll(".vlOption");
                let tabIndex = [...tabOptions].findIndex(option => option.classList.contains("vlSelected"));

                if (tabIndex == -1) {
                    tabOptions[0].click();
                    return 0;
                }

                let tabs = document.querySelectorAll(`#responsive-tabs-${id} a[role=tab]`);

                // The clicked tab writes itself in the URL.
                [...tabs][tabIndex >= 0 ? tabIndex : 0].click();
            }

            activateTabFromSelect("' . $this->uniqueId . '");
        }';
    }
}
