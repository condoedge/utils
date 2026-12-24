<?php

namespace Condoedge\Utils\Kompo\Elements;

enum TabLoad
{
    case Eager;
    case OnLoad;
    case OnShow;

    public function fetchTrigger(): ?string
    {
        return match ($this) {
            self::Eager => null,
            self::OnLoad => 'load',
            self::OnShow => 'show',
        };
    }
}
