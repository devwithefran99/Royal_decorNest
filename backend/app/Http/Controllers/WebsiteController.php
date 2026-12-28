<?php

namespace App\Http\Controllers;

use App\Models\HeroSlide;
use App\Services\Seo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Sends the customer website (React), with each page's own title, text and share picture already inside. */
class WebsiteController extends Controller
{
    /** Old addresses of the two pages. */
    private const MOVED = ['page/privacy' => '/privacy-policy', 'page/terms' => '/terms-and-conditions'];

    public function __construct(private Seo $seo) {}

    /** On our own computers "/" is a shortcut to the admin. Live it is the website, and the admin's address must never show. */
    public function home(Request $request): Response|RedirectResponse
    {
        return app()->isProduction() ? $this->page($request) : redirect(config('app.admin_path'));
    }

    public function page(Request $request): Response|RedirectResponse
    {
        if ($to = self::MOVED[$request->path()] ?? null) {
            return redirect($to, 301);
        }

        $file = config('seo.index_file');
        // "logo.png" and the like are files; here they are missing ones
        abort_if(str_contains(basename($request->path()), '.') || ! is_file($file), 404);

        $page = $this->find($request, $request->path());
        $head = view('website.head', [
            'page' => $page,
            'brand' => config('seo.brand'),
            // The first big photo of the home page, so it is there when the page opens
            'preload' => $request->path() === '/' ? HeroSlide::shown()->first()?->photoUrl() : null,
        ])->render();
        $body = view('website.body', ['page' => $page, 'categories' => $this->seo->categories()])->render();

        $html = preg_replace(['~<title>.*?</title>~s', '~<meta\s+name="description"[^>]*>~'], '', file_get_contents($file));
        $html = str_replace(['</head>', '<div id="root"></div>'], ["{$head}</head>", "<div id=\"root\">{$body}</div>"], $html);

        return response($html, $page['status']);
    }

    /** For the website itself, when a customer moves to another page. */
    public function seo(Request $request): JsonResponse
    {
        $page = $this->find($request, $this->text($request, 'path') ?? '/');

        return response()->json(array_intersect_key($page, array_flip(['title', 'description', 'canonical', 'index'])));
    }

    public function sitemap(): Response
    {
        return response()->view('website.sitemap', ['urls' => $this->seo->sitemap()])->header('Content-Type', 'application/xml');
    }

    public function robots(): Response
    {
        // The admin address is never written here: anyone can read this file
        $lines = app()->isProduction()
            ? ['User-agent: *', 'Disallow: /api/', 'Allow: /api/catalog', 'Allow: /api/seo', '', 'Sitemap: '.$this->seo->url('/sitemap.xml')]
            : ['User-agent: *', 'Disallow: /'];

        return response(implode("\n", $lines)."\n")->header('Content-Type', 'text/plain');
    }

    private function find(Request $request, string $path): array
    {
        return $this->seo->page($path, $this->text($request, 'sub'), $this->text($request, 'q'));
    }

    private function text(Request $request, string $key): ?string
    {
        $value = $request->query($key);

        return is_string($value) ? $value : null;
    }
}
