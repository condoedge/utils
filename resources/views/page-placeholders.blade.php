{{-- For the <head> of a layout with a menu: where the navigation reads the shapes of its pages. $context is what they depend on besides the user and the language. --}}
@auth
<meta name="kompo-placeholders" data-kompo-head content="{{ \Condoedge\Utils\Services\Navigation\PagePlaceholders::url($layout, $context ?? []) }}">
@endauth
