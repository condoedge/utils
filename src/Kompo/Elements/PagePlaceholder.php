<?php

namespace Condoedge\Utils\Kompo\Elements;

use Kompo\Rows;

/** The shape of a page while it loads. Without a title, a grey bar takes its place. */
class PagePlaceholder extends Rows
{
    protected ?string $title;

    public function __construct(?string $title = null)
    {
        parent::__construct();

        $this->title = $title;
        $this->style('--lazy-bg: color-mix(in srgb, currentColor 11%, transparent)');
    }

    /** A title and its button, filters, then a table. */
    public function list()
    {
        return $this->with(
            _FlexBetween(
                $this->titleElement(),
                $this->bar('rounded-full h-[50px] w-28 shrink-0'),
            )->class('gap-4 mb-4'),
            _Flex(
                collect(range(1, 3))->map(fn () => _Rows()->class('bg-white rounded-lg h-[50px] w-full md:w-64')),
            )->class('flex-wrap gap-4 mb-5'),
            _CardWhite(_lazyPlaceholder('table'))->class('p-8'),
        );
    }

    /** A title, a line of figures, then a chart. */
    public function cards()
    {
        return $this->with(
            $this->titleElement()->class('mb-4 md:mb-8'),
            _Columns(
                collect(range(1, 3))->map(fn () => _CardWhite(_lazyPlaceholder('metric'))->class('p-6 h-24')->col('col-md-4')),
            ),
            _CardWhite(_lazyPlaceholder('chart'))->class('p-8'),
        );
    }

    /** A title, then a card of fields. */
    public function fields()
    {
        return $this->with(
            $this->titleElement()->class('mb-4 md:mb-8'),
            _CardWhite(
                collect(range(1, 4))->map(fn () => _Rows(
                    $this->bar('rounded h-3 w-32'),
                    $this->bar('rounded-lg h-[50px] w-full opacity-50'),
                )->class('gap-2')),
            )->class('p-8 gap-6'),
        );
    }

    /** Any elements, in place of the title too. */
    public function with(...$elements)
    {
        $this->setElementsFromArguments($elements);

        return $this;
    }

    protected function titleElement()
    {
        return $this->title ? _Html($this->title)->medTitle() : $this->bar('rounded h-6 w-48 my-1');
    }

    protected function bar(string $class)
    {
        return _Rows()->class($class)->style('background-color: var(--lazy-bg)');
    }
}
