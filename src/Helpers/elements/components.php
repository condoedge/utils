<?php

use Condoedge\Utils\Kompo\Elements\CodeInput;
use Condoedge\Utils\Kompo\Elements\Collapsible;
use Condoedge\Utils\Kompo\Elements\ResponsiveTabs;
use Condoedge\Utils\Kompo\Elements\InternationalPhoneInput;
use Condoedge\Utils\Kompo\Elements\LazyHierarchy;
use Condoedge\Utils\Kompo\Elements\PasswordInput;
use Condoedge\Utils\Kompo\Elements\Repeater;

if (!function_exists('_Collapsible')) {
    function _Collapsible() {
        return Collapsible::form(...func_get_args());
    }
}

if (!function_exists('_LazyHierarchy')) {
    function _LazyHierarchy() {
        return LazyHierarchy::form(...func_get_args());
    }
}

if (!function_exists('_ResponsiveTabs')) {
    /**
     * Tabs element with a select dropdown for mobile.
     */
    function _ResponsiveTabs()
    {
        return ResponsiveTabs::form(...func_get_args());
    }
}

function _SwipeableTabs()
{
    return (\Condoedge\Utils\Kompo\Elements\SwipeableTabs::form(...func_get_args()))->swipeable();
}

function _SwipeableTab()
{
    return \Condoedge\Utils\Kompo\Elements\SwipeableTab::form(...func_get_args());
}

if (!function_exists('_ValidatedInput')) {
    function _ValidatedInput()
    {
        return \Condoedge\Utils\Kompo\Elements\ValidatedInput::form(...func_get_args());
    }
}


function _CreditCardInput()
{
    return \Condoedge\Utils\Kompo\Elements\CreditCardInput::form(...func_get_args());
}

function _DateTextInput()
{
    return \Condoedge\Utils\Kompo\Elements\DateTextInput::form(...func_get_args());
}

function _SignaturePad()
{
    return \Condoedge\Utils\Kompo\Elements\SignaturePad::form(...func_get_args());
}

function _Text()
{
    return \Condoedge\Utils\Kompo\Elements\Text::form(...func_get_args());
}

if (!function_exists('_InternationalPhoneInput')) {
    function _InternationalPhoneInput()
    {
        return InternationalPhoneInput::form(...func_get_args());
    }
}

if (!function_exists('_CodeInput')) {
    function _CodeInput()
    {
        return CodeInput::form(...func_get_args());
    }
}

if (!function_exists('_MaxSizeFile')) {
    function _MaxSizeFile()
    {
        return \Condoedge\Utils\Kompo\Elements\MaxSizeFile::form(...func_get_args());
    }
}

if (!function_exists('_PasswordInput')) {
    function _PasswordInput()
    {
        return PasswordInput::form(...func_get_args());
    }
}

if (!function_exists('_ApexChart')) {
    function _ApexChart($chartOptions = [])
    {
        return \Condoedge\Utils\Kompo\Elements\ApexChart::form()
            ->config(['chartOptions' => $chartOptions]);
    }
}

if (!function_exists('_DocxPreview')) {
    function _DocxPreview($url)
    {
        return \Condoedge\Utils\Kompo\Elements\DocxPreview::form()->config([
            'url' => $url,
            'fallbackLabel' => __('utils.no-preview-available'),
        ]);
    }
}
