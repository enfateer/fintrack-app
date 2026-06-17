<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    // public function __construct()
    // {
    //     $this->middleware('auth');
    // }

    public function index()
    {
        // Cek apakah user sudah login
        if (!auth()->check()) {
            // Jika belum login, redirect ke login dengan pesan
            return redirect()->route('login')->with('info', 'Anda harus login atau register dulu, agar bisa mengakses dashboard.');
        }

        $userId = auth()->id();

        // Hitung total & saldo
        $pemasukan = Transaction::where('user_id', $userId)->where('type', 'pemasukan');
        $pengeluaran = Transaction::where('user_id', $userId)->where('type', 'pengeluaran');

        $totalPemasukan = $pemasukan->sum('total');
        $totalPengeluaran = $pengeluaran->sum('total');
        $saldo = $totalPemasukan - $totalPengeluaran;

        // Hitung jumlah transaksi menggunakan cont
        $countPemasukan = $pemasukan->count();
        $countPengeluaran = $pengeluaran->count();

        // 5 transaksi terakhir
        $recentTransactions = Transaction::with('category')
            ->where('user_id', $userId)
            ->latest()
            ->take(5)
            ->get();

        // Ringkasan bulanan
        $monthlySummary = Transaction::select(
                DB::raw('MONTH(transaction_date) as month'), // mengamil bulan 1 - 12, dari kolom trx date, di simpan di month
                DB::raw('YEAR(transaction_date) as year'),
                DB::raw('SUM(CASE WHEN type = "pemasukan" THEN total ELSE 0 END) as pemasukan'), // menghitung seluruh total pemasukan
                DB::raw('SUM(CASE WHEN type = "pengeluaran" THEN total ELSE 0 END) as pengeluaran')
            )
            ->where('user_id', $userId)
            ->whereYear('transaction_date', date('Y'))
            ->groupBy('year', 'month')
            ->get();

        return view('home', [
            'totalPemasukan' => $totalPemasukan,
            'totalPengeluaran' => $totalPengeluaran,
            'saldo' => $saldo,
            'countPemasukan' => $countPemasukan,
            'countPengeluaran' => $countPengeluaran,
            'recentTransactions' => $recentTransactions,
            'monthlySummary' => $monthlySummary,
            'isGuest' => false
        ]);
    }
}
