<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::post('edit-place-fields', \Condoedge\Utils\Kompo\ContactInfo\Maps\AddressPlaceEditingForm::class)->name('edit-place-fields');
});

// Public on purpose: placeholder avatars render on the login screen and in printable
// sheets. It reflects the initials it is given and reads nothing, so there is nothing
// for an unauthenticated caller to learn.
Route::get('_avatar/{initials?}', \Condoedge\Utils\Http\Controllers\InitialsAvatarController::class)
    ->where('initials', '[^/]{0,16}')
    ->name('utils.avatar-initials');

Route::get('api/tutorials/{name}', function (string $name) {
    $path = resource_path("tutorials/{$name}.json");

    if (!file_exists($path)) {
        return response()->json(['error' => 'Tutorial not found'], 404);
    }

    $data = json_decode(file_get_contents($path), true);

    // Translate step html keys
    if (!empty($data['steps'])) {
        foreach ($data['steps'] as &$step) {
            if (!empty($step['html']) && trans()->has($step['html'])) {
                $step['html'] = __($step['html']);
            }
        }
    }

    return response()->json($data);
})->name('api.tutorials');

// Executes a stored closure against the caller's booted Komponent, so it must not be
// reachable unauthenticated. The encrypted payload proves the arguments were not
// tampered with; it does not prove who is asking.
Route::middleware(['auth'])->group(function () {
    Route::post('_execute-lazy', [\Condoedge\Utils\Http\Controllers\LazyComponentController::class, 'execute'])
        ->name('utils.execute-lazy');

    Route::get('_page-placeholders', \Condoedge\Utils\Http\Controllers\PagePlaceholdersController::class)
        ->name('utils.page-placeholders');
});

// Serves public pages too: the controller refuses a guest any fragment a guest page did not issue.
Route::post('_lazy-stream', [\Condoedge\Utils\Http\Controllers\LazyStreamController::class, 'stream'])
    ->name('utils.lazy-stream');

if (config('kompo-utils.lazy_hierarchy.enabled')) {
    Route::get('_lazy-hierarchy/bootstrap', [\Condoedge\Utils\Http\Controllers\LazyHierarchyController::class, 'bootstrap'])
        ->name('utils.lazy-hierarchy.bootstrap');

    Route::get('_lazy-hierarchy/nodes', [\Condoedge\Utils\Http\Controllers\LazyHierarchyController::class, 'children'])
        ->name('utils.lazy-hierarchy.nodes');
}

Route::get('api/tutorials/{name}', function (string $name) {
    $processor = new \Condoedge\Utils\Tutorials\TutorialProcessor();
    return response()->json($processor->process($name));
})->middleware('auth')->name('tutorial.data');
