<?php

namespace App\Http\Controllers;

use App\Models\Distributor;
use App\Models\Image;
use App\Models\Setting;
use App\Services\CatalogueService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Throwable;

class CatalogueController extends Controller
{
    public function __construct(private CatalogueService $catalogue) {}

    public function home(Request $request): Response
    {
        $content = Cache::remember(
            CatalogueService::HOME_CACHE_KEY,
            (int) config('catalogue.home_cache_seconds', 60),
            function (): string {
                $seo = $this->seo();

                return view('catalogue', [
                    'pageTitle' => $seo['title'],
                    'intro' => $seo['intro'],
                    'about' => $seo['about'],
                    'seo' => $seo,
                    'inlineData' => null,
                ])->render();
            }
        );

        return $this->htmlResponse(
            $request,
            $content,
            maxAge: (int) config('catalogue.home_cache_seconds', 60),
            staleWhileRevalidate: 0,
        );
    }

    public function feed(Request $request): Response
    {
        $ok = true;

        try {
            $content = Cache::remember(
                CatalogueService::FEED_CACHE_KEY,
                (int) config('catalogue.feed_cache_seconds', 60),
                function (): string {
                    $data = json_encode(
                        $this->catalogue->publicData(),
                        JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
                    );

                    return 'globalThis.catalogueData = '.$data.';';
                }
            );
        } catch (Throwable $error) {
            report($error);
            $ok = false;
            $content = 'globalThis.catalogueData = null;';

            if (config('app.debug')) {
                $content = 'console.error('.json_encode(
                    'catalogue-feed: '.$error->getMessage(),
                    JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
                ).'); '.$content;
            }
        }

        $response = response($content, 200, [
            'Content-Type' => 'application/javascript; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => $ok
                ? 'public, max-age=60, stale-while-revalidate=120'
                : 'no-store',
        ]);

        if ($ok) {
            $etag = '"'.substr(sha1($content), 0, 20).'"';
            $response->headers->set('ETag', $etag);

            if ($this->isNotModified($request, $etag)) {
                $response->setNotModified();
            }
        }

        return $response;
    }

    public function distribution(Request $request, string $distributor): Response
    {
        $record = Distributor::query()->find($distributor);

        if ($record === null) {
            abort(404);
        }

        $data = json_encode(
            $this->catalogue->publicData($record),
            JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        );

        $canonical = route('distribution.show', ['distributor' => $record->id]);
        $intro = trim((string) $record->intro);
        $logo = $record->image_id !== null ? $this->imageUrl($record->image_id) : null;

        $seo = $this->seo(
            $record->name,
            noIndex: true,
            canonical: $canonical,
            pageDescription: $intro !== '' ? Str::limit($intro, 160) : null,
            pageImage: $logo,
        );

        $seo['logo'] = $logo ?? $seo['logo'];
        $seo['json_ld'] = (string) json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => $record->name,
            'url' => $canonical,
            'description' => $seo['description'],
            ...($seo['logo'] !== null ? ['logo' => $seo['logo']] : []),
        ], JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return $this->htmlResponse(
            $request,
            view('catalogue', [
                'pageTitle' => $seo['title'],
                'intro' => $intro !== '' ? $intro : $record->name,
                'about' => Setting::all()['about'] ?? '',
                'seo' => $seo,
                'inlineData' => $data,
            ])->render(),
            maxAge: 120,
            staleWhileRevalidate: 240,
            noIndex: true,
        );
    }

    public function legacyDistribution(Request $request): RedirectResponse
    {
        $id = $request->query('id');

        if (! is_string($id) || ! preg_match('/^[A-Za-z0-9_-]{1,80}$/D', $id)) {
            abort(404);
        }

        if (! Distributor::query()->whereKey($id)->exists()) {
            abort(404);
        }

        return redirect()->route('distribution.show', ['distributor' => $id], 301);
    }

    /**
     * Build the meta tags and structured data shared by every public page.
     *
     * @return array{
     *     site_name: string,
     *     title: string,
     *     description: string,
     *     keywords: string,
     *     canonical: string,
     *     robots: string,
     *     logo: string|null,
     *     image: string|null,
     *     about: string,
     *     intro: string,
     *     json_ld: string
     * }
     */
    private function seo(
        ?string $pageName = null,
        bool $noIndex = false,
        ?string $canonical = null,
        ?string $pageDescription = null,
        ?string $pageImage = null,
    ): array {
        $settings = Setting::all();
        $siteName = trim((string) ($settings['site_name'] ?? '')) ?: 'گروه آرسام';
        $about = trim((string) ($settings['about'] ?? ''));

        $title = trim((string) ($settings['seo_title'] ?? ''));
        $title = $title !== '' ? $title : $siteName.' | معرفی مجموعه';

        if ($pageName !== null && $pageName !== '') {
            $title = $siteName.' | '.$pageName;
        }

        $description = trim((string) ($settings['seo_description'] ?? ''));
        $description = $description !== '' ? $description : $about;
        $logo = $this->imageUrl((string) ($settings['site_logo'] ?? ''));
        $image = $this->imageUrl((string) ($settings['seo_image'] ?? '')) ?? $logo;

        if ($pageDescription !== null && trim($pageDescription) !== '') {
            $description = trim($pageDescription);
        }

        if ($pageImage !== null) {
            $image = $pageImage;
        }

        $jsonLd = [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => $siteName,
            'url' => route('home'),
            'description' => $description,
        ];

        if ($logo !== null) {
            $jsonLd['logo'] = $logo;
        }

        return [
            'site_name' => $siteName,
            'title' => $title,
            'description' => $description,
            'keywords' => trim((string) ($settings['seo_keywords'] ?? '')),
            'canonical' => $canonical ?? route('home'),
            'robots' => $noIndex ? 'noindex, follow' : 'index, follow',
            'logo' => $logo,
            'image' => $image,
            'about' => $about,
            'intro' => $pageName !== null && $pageName !== '' ? $pageName : 'کاتالوگ محصولات خانه و محل کار',
            'json_ld' => (string) json_encode(
                $jsonLd,
                JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            ),
        ];
    }

    private function imageUrl(string $id): ?string
    {
        if ($id === '') {
            return null;
        }

        $image = Image::query()->find($id);

        return $image === null ? null : asset($image->path);
    }

    private function htmlResponse(
        Request $request,
        string $content,
        int $maxAge,
        int $staleWhileRevalidate,
        bool $noIndex = false,
    ): Response {
        $etag = '"'.sha1($content).'"';
        $cacheControl = 'public, max-age='.$maxAge;

        if ($staleWhileRevalidate > 0) {
            $cacheControl .= ', stale-while-revalidate='.$staleWhileRevalidate;
        } else {
            $cacheControl .= ', must-revalidate';
        }

        $headers = [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Cache-Control' => $cacheControl,
            'ETag' => $etag,
        ];

        if ($noIndex) {
            $headers['X-Robots-Tag'] = 'noindex';
        }

        $response = response($content, 200, $headers);

        if ($this->isNotModified($request, $etag)) {
            $response->setNotModified();
        }

        return $response;
    }

    private function isNotModified(Request $request, string $etag): bool
    {
        $ifNoneMatch = $request->headers->get('If-None-Match');

        return is_string($ifNoneMatch) && str_contains($ifNoneMatch, $etag);
    }
}
