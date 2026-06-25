<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class HistoryController extends Controller
{
    public function index()
    {
        $historyItems = [
            [
                'title_id' => 'Klaim Minyak Kayu Putih Cegah Infeksi', 
                'date' => '19 Mei 2026', 
                'time' => '09:14 WIB', 
                'status' => 'hoax', 
                'score' => 88
            ],
            [
                'title_id' => 'Pengumuman Resmi Libur Nasional Diperpanjang', 
                'date' => '18 Mei 2026', 
                'time' => '14:30 WIB', 
                'status' => 'safe', 
                'score' => 12
            ]
        ];

        return view('partials.my-history', compact('historyItems'));
    }
}