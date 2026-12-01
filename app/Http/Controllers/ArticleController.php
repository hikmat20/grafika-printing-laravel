<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Service;
use Illuminate\Contracts\View\View;

class ArticleController extends Controller
{
    public function index(): View
    {
        return view('pages.blog', [
            'articles' => Article::published()->paginate(9),
            'seo' => [
                'title' => setting('tenant.seo.pages.blog.title'),
                'description' => setting('tenant.seo.pages.blog.description'),
            ],
        ]);
    }

    public function show(Article $article): View
    {
        abort_unless($article->is_published, 404);

        return view('pages.article', [
            'article' => $article,
            'services' => Service::active()->with('category')->whereIn('slug', $article->services ?? [])->get(),
            'others' => Article::published()->where('id', '!=', $article->id)->limit(3)->get(),
            'seo' => [
                'title' => $article->title.' | '.setting('tenant.name', config('app.name')),
                'description' => $article->excerpt,
                'image' => $article->image,
            ],
        ]);
    }
}
