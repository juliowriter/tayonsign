<?php

namespace App\Http\Controllers;

use App\Support\Seo;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Public, indexable pages (home, verify, articles, use cases) and the crawler files. */
class MarketingController extends Controller
{
    public function page(Request $request)
    {
        $page = Seo::page() ?? 'home';
        $view = match (true) {
            $page === 'home' => 'marketing.home',
            $page === 'verify' => 'marketing.verify',
            in_array($page, Seo::USECASES, true) => 'marketing.usecase',
            default => 'marketing.article',
        };

        return view($view, ['page' => $page]);
    }

    public function sitemap(): Response
    {
        $lastmod = date('Y-m-d', max(array_map('filemtime', glob(lang_path('*/marketing.php')))));

        return response()
            ->view('marketing.sitemap', ['rows' => Seo::sitemap(), 'lastmod' => $lastmod])
            ->header('Content-Type', 'application/xml; charset=utf-8');
    }

    public function llms(): Response
    {
        return $this->text(view('marketing.llms', ['full' => false])->render());
    }

    public function llmsFull(): Response
    {
        return $this->text(view('marketing.llms', ['full' => true])->render());
    }

    protected function text(string $body): Response
    {
        return response($body, 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }
}
