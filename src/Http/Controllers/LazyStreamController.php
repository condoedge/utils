<?php

namespace Condoedge\Utils\Http\Controllers;

use Illuminate\Http\Request;
use Kompo\Core\KompoInfo;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LazyStreamController extends LazyComponentBaseController
{
    protected array $hosts = [];

    public function stream(Request $request): StreamedResponse
    {
        $refs = $request->input('refs', []);

        // No auth middleware: public pages stream too, but only the fragments a guest page issued.
        abort_if(!auth()->check() && !collect($refs)->every(fn ($ref) => $this->issuedToGuest($ref['payload'] ?? [])), 401);

        return response()->stream(function () use ($refs) {
            foreach ($refs as $ref) {
                echo $this->renderOneRef($ref) . "\n";

                if (ob_get_level() > 0) {
                    ob_flush();
                }
                flush();
            }
        }, 200, [
            'Content-Type'      => 'application/x-ndjson',
            'X-Accel-Buffering' => 'no',
            'Cache-Control'     => 'no-cache',
        ]);
    }

    /** A line is {panelId, data} on success or {panelId, error: true} on failure, so one bad fragment never breaks the stream. */
    protected function renderOneRef(array $ref): string
    {
        $panelId = $ref['panelId'] ?? null;
        $payload = $ref['payload'] ?? [];

        try {
            request()->replace($payload);
            request()->headers->set(KompoInfo::$key, $ref['kompoInfo'] ?? null);

            return json_encode(['panelId' => $panelId, 'data' => $this->renderLazyPayload($payload)], JSON_THROW_ON_ERROR);
        } catch (\Throwable $e) {
            report($e);

            return json_encode(['panelId' => $panelId, 'error' => true]);
        }
    }

    /** One host per rendered komponent, so its fragments share what it computes with once(). */
    protected function bootHost()
    {
        return $this->hosts[request()->header(KompoInfo::$key)] ??= parent::bootHost();
    }

    protected function issuedToGuest(array $payload): bool
    {
        return $this->openEnvelope($payload)['guest'];
    }
}
