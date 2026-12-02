<?php

namespace App\Http\Controllers;

use App\Models\Blog;
use App\Models\Portfolio;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $blogs = Blog::query()
            ->with('category')
            ->withCount('comments')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(3)
            ->get();
        $portfolios = Portfolio::query()
            ->with('technologies')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(3)
            ->get();

        return view('home', [
            'blogs' => $blogs,
            'portfolios' => $portfolios,
        ]);
    }
}
