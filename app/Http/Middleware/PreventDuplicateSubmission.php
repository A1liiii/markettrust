<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response as IlluminateResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class PreventDuplicateSubmission
{
    private const IN_FLIGHT_LOCK_SECONDS = 120;

    private const PAYLOAD_COOLDOWN_SECONDS = 30;

    private const TOKEN_COOLDOWN_SECONDS = 1800;

    private const IN_FLIGHT_WAIT_ATTEMPTS = 30;

    private const IN_FLIGHT_WAIT_MICROSECONDS = 100000;

    /**
     * Handle an incoming request: inject backend idempotency tokens into HTML forms
     * and block duplicate state-mutating submissions across slow or queued connections.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            $response = $next($request);

            if ($request->isMethod('GET')) {
                $this->injectFormIdempotencyTokens($request, $response);
            }

            return $response;
        }

        if ($this->shouldSkip($request)) {
            return $next($request);
        }

        $lockSpecs = $this->resolveLockSpecs($request);
        $acquiredKeys = [];
        $collidingKey = null;

        foreach ($lockSpecs as $lockSpec) {
            $acquired = Cache::add($lockSpec['key'], ['status' => 'processing'], self::IN_FLIGHT_LOCK_SECONDS);

            if (! $acquired) {
                $collidingKey = $lockSpec['key'];

                foreach ($acquiredKeys as $acquiredKey) {
                    Cache::forget($acquiredKey);
                }

                break;
            }

            $acquiredKeys[] = $lockSpec['key'];
        }

        if ($collidingKey !== null) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => 'Permintaan Anda sedang diproses. Mohon tunggu sebentar.',
                ], 429);
            }

            $existingState = $this->waitForCompletedState($collidingKey);
            if (is_array($existingState) && ! empty($existingState['redirect_url']) && is_string($existingState['redirect_url'])) {
                return redirect()->to($existingState['redirect_url'])
                    ->with('warning', 'Permintaan Anda sedang diproses. Mohon tidak menekan tombol berulang kali.');
            }

            return back()
                ->withInput($request->except(['password', 'password_confirmation', '_idempotency_token', 'submission_token']))
                ->with('warning', 'Permintaan Anda sedang diproses. Mohon tidak menekan tombol berulang kali.');
        }

        try {
            $response = $next($request);

            if ($this->shouldReleaseImmediately($request, $response)) {
                foreach ($acquiredKeys as $acquiredKey) {
                    Cache::forget($acquiredKey);
                }
            } else {
                $statePayload = [
                    'status' => 'completed',
                    'redirect_url' => $this->resolveForwardRedirectUrl($request, $response),
                ];

                foreach ($lockSpecs as $lockSpec) {
                    Cache::put($lockSpec['key'], $statePayload, $lockSpec['cooldown']);
                }
            }

            return $response;
        } catch (\Throwable $e) {
            foreach ($acquiredKeys as $acquiredKey) {
                Cache::forget($acquiredKey);
            }

            throw $e;
        }
    }

    /**
     * Inject a unique server-generated _idempotency_token hidden field after each CSRF _token field.
     */
    protected function injectFormIdempotencyTokens(Request $request, Response $response): void
    {
        if ($request->expectsJson() || $request->ajax()) {
            return;
        }

        if (! ($response instanceof IlluminateResponse)) {
            return;
        }

        $contentType = strtolower((string) $response->headers->get('Content-Type', 'text/html'));
        if (! str_contains($contentType, 'text/html')) {
            return;
        }

        $content = $response->getContent();
        if (! is_string($content) || ! str_contains($content, '_token')) {
            return;
        }

        $updated = preg_replace_callback(
            '/<input\b[^>]*\bname=["\']_token["\'][^>]*>/i',
            static fn (array $matches): string => $matches[0].'<input type="hidden" name="_idempotency_token" value="'.Str::uuid().'">',
            $content
        );

        if (is_string($updated)) {
            $original = $response->original;
            $response->setContent($updated);
            $response->original = $original;
        }
    }

    /**
     * Resolve all cache lock specifications (token-based + payload-based) for the incoming request.
     *
     * @return list<array{key: string, cooldown: int}>
     */
    protected function resolveLockSpecs(Request $request): array
    {
        $userIdentifier = (string) ($request->user()?->user_id ?? $request->ip());
        $pathIdentifier = trim($request->path(), '/');

        $explicitKey = trim((string) (
            $request->header('Idempotency-Key')
            ?? $request->header('X-Idempotency-Key')
            ?? ''
        ));

        if ($explicitKey !== '') {
            return [[
                'key' => 'idempotency:header:'.hash('sha256', implode('|', [
                    $userIdentifier,
                    $request->method(),
                    $pathIdentifier,
                    'key:'.$explicitKey,
                ])),
                'cooldown' => self::TOKEN_COOLDOWN_SECONDS,
            ]];
        }

        $specs = [];

        $formToken = trim((string) $request->input('_idempotency_token', ''));
        if ($formToken !== '') {
            $specs[] = [
                'key' => 'idempotency:token:'.hash('sha256', implode('|', [
                    $userIdentifier,
                    $request->method(),
                    $pathIdentifier,
                    'form_token:'.$formToken,
                ])),
                'cooldown' => self::TOKEN_COOLDOWN_SECONDS,
            ];
        }

        $submissionToken = trim((string) $request->input('submission_token', ''));
        if ($submissionToken !== '' && $submissionToken !== $formToken) {
            $specs[] = [
                'key' => 'idempotency:submission:'.hash('sha256', implode('|', [
                    $userIdentifier,
                    $request->method(),
                    $pathIdentifier,
                    'submission_token:'.$submissionToken,
                ])),
                'cooldown' => self::TOKEN_COOLDOWN_SECONDS,
            ];
        }

        $specs[] = [
            'key' => 'idempotency:payload:'.$this->buildPayloadFingerprint($request, $userIdentifier, $pathIdentifier),
            'cooldown' => self::PAYLOAD_COOLDOWN_SECONDS,
        ];

        return $specs;
    }

    /**
     * Wait briefly when a colliding lock is still processing so the duplicate request
     * can follow the completed forward redirect instead of bouncing back to the form.
     *
     * @return array{status?: string, redirect_url?: ?string}|null
     */
    protected function waitForCompletedState(string $lockKey): ?array
    {
        $existingState = Cache::get($lockKey);

        for ($attempt = 0; $attempt < self::IN_FLIGHT_WAIT_ATTEMPTS; $attempt++) {
            if (! is_array($existingState) || ($existingState['status'] ?? null) !== 'processing') {
                break;
            }

            usleep(self::IN_FLIGHT_WAIT_MICROSECONDS);
            $existingState = Cache::get($lockKey);
        }

        return is_array($existingState) ? $existingState : null;
    }

    /**
     * Extract the forward redirect target URL when a completed request redirects to a new destination.
     */
    protected function resolveForwardRedirectUrl(Request $request, Response $response): ?string
    {
        if (! $response->isRedirection()) {
            return null;
        }

        $targetLocation = $response->headers->get('Location');
        if (! is_string($targetLocation) || $targetLocation === '') {
            return null;
        }

        $referer = (string) $request->headers->get('referer', '');
        if ($referer !== '' && $targetLocation === $referer) {
            return null;
        }

        return $targetLocation;
    }

    /**
     * Build a deterministic SHA-256 fingerprint for the request payload (independent of form tokens).
     */
    protected function buildPayloadFingerprint(Request $request, string $userIdentifier, string $pathIdentifier): string
    {
        $allFiles = $request->allFiles();
        $excludedKeys = array_unique(array_merge([
            '_token',
            '_idempotency_token',
            'submission_token',
            'images',
            'evidence_files',
            'attachment',
            'password',
            'password_confirmation',
        ], array_keys($allFiles)));

        $payload = $this->normalizePayload($request->except($excludedKeys));
        $fileSignatures = $this->extractFileSignatures($allFiles);

        return hash('sha256', implode('|', [
            $userIdentifier,
            $request->method(),
            $pathIdentifier,
            json_encode($payload),
            json_encode($fileSignatures),
        ]));
    }

    /**
     * Recursively sort associative payload keys for deterministic JSON serialization.
     *
     * @param  array<int|string, mixed>  $data
     * @return array<int|string, mixed>
     */
    protected function normalizePayload(array $data): array
    {
        if (! array_is_list($data)) {
            ksort($data);
        }

        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = $this->normalizePayload($value);
            }
        }

        return $data;
    }

    /**
     * Extract lightweight metadata signatures for uploaded files.
     *
     * @param  array<int|string, mixed>  $files
     * @return array<int|string, mixed>
     */
    protected function extractFileSignatures(array $files): array
    {
        if (! array_is_list($files)) {
            ksort($files);
        }

        $signatures = [];

        foreach ($files as $key => $file) {
            if ($file instanceof UploadedFile) {
                $signatures[$key] = [
                    'name' => $file->getClientOriginalName(),
                    'size' => $file->getSize(),
                ];
            } elseif (is_array($file)) {
                $signatures[$key] = $this->extractFileSignatures($file);
            }
        }

        return $signatures;
    }

    /**
     * Determine whether the lock should be released immediately after a failed or invalid request.
     */
    protected function shouldReleaseImmediately(Request $request, Response $response): bool
    {
        if ($response->getStatusCode() >= 400) {
            return true;
        }

        if ($request->hasSession() && $request->session()->has('errors')) {
            return true;
        }

        return session()->has('errors');
    }

    /**
     * Determine whether the incoming request should bypass idempotency protection.
     */
    protected function shouldSkip(Request $request): bool
    {
        $path = trim($request->path(), '/');

        if (str_contains($path, 'midtrans/notification')) {
            return true;
        }

        if ($path === 'login' || $path === 'logout' || $path === 'fee/preview') {
            return true;
        }

        if (str_contains($path, '/like') || str_contains($path, 'toggle')) {
            return true;
        }

        return false;
    }
}
