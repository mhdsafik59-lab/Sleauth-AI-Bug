<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Http;

class HoaxController extends Controller
{
    public function index(Request $request)
    {
        $supabaseUrl = "https://jhkseqcpksnycibaereu.supabase.co";
        $supabaseKey = "sb_publishable_0FEDsXD3JahnzZXdMamdYQ_PGJXtxJn";

        $searchQuery    = $request->input('q');
        $categoryFilter = $request->input('category');
        $perPage        = 9;
        $currentPage    = (int) $request->input('page', 1);
        $offset         = ($currentPage - 1) * $perPage;

        $queryParams = [
            'select' => 'title,content,source_url,published_year,category',
            'order'  => 'published_year.desc,id.desc',
            'limit'  => $perPage,
            'offset' => $offset,
        ];

        if ($searchQuery) {
            $queryParams['title'] = 'ilike.%' . $searchQuery . '%';
        }

        if ($categoryFilter) {
            $queryParams['category'] = 'ilike.%' . $categoryFilter . '%';
        }

        $client = Http::timeout(60)->withHeaders([
            'apikey'        => $supabaseKey,
            'Authorization' => 'Bearer ' . $supabaseKey,
            // Minta Supabase kirim total record di header Content-Range
            'Prefer'        => 'count=exact',
        ]);

        if (app()->environment('local')) {
            $client = $client->withoutVerifying();
        }

        $response = $client->get($supabaseUrl . '/rest/v1/hoax_articles', $queryParams);

        $items = $response->successful() ? $response->json() : [];

        // Supabase mengembalikan total di header: "Content-Range: 0-8/150"
        $total        = 0;
        $contentRange = $response->header('Content-Range');
        if ($contentRange && preg_match('/\/(\d+)$/', $contentRange, $matches)) {
            $total = (int) $matches[1];
        }

        // Bungkus jadi LengthAwarePaginator supaya bisa ->hasPages(), ->total(), dll di view
        $latestHoaxes = new LengthAwarePaginator(
            $items,
            $total,
            $perPage,
            $currentPage,
            [
                'path'  => $request->url(),
                'query' => $request->query(), // pertahankan ?q= dan ?category= saat ganti halaman
            ]
        );

        return view('partials.latest_hoax', compact('latestHoaxes', 'searchQuery', 'categoryFilter'));
    }
}