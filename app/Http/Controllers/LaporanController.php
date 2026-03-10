<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\File;
use Illuminate\Http\Request;
use App\Models\Panggilan;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\LaporanExport;
use Illuminate\Support\Carbon;

class LaporanController extends Controller
{

    public function index(Request $request)
    {
        $kategori = $request->kategori ?? ['Pengaduan', 'Informasi'];

        $query = Panggilan::query();
        

        // 🔍 Filter kategori (pakai whereIn jika array)
        if (is_array($kategori)) {
            $query->whereIn('kategori', $kategori);
        } else {
            $query->where('kategori', $kategori);
        }

        // 🔍 Pencarian
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('no_laporan', 'like', "%{$search}%")
                    ->orWhere('nomor_telepon', 'like', "%{$search}%")
                    ->orWhere('nama_pelapor', 'like', "%{$search}%")
                    ->orWhere('status', 'like', "%{$search}%")
                    ->orWhere('kategori', 'like', "%{$search}%");
            });
        }

        // 📅 Filter tanggal
        $start = $request->start_date ? Carbon::createFromFormat('Y-m-d', $request->start_date)->startOfDay() : null;
        $end = $request->end_date ? Carbon::createFromFormat('Y-m-d', $request->end_date)->endOfDay() : null;

        if ($start && $end) {
            if ($start->gt($end)) {
                [$start, $end] = [$end, $start]; // tukar jika perlu
            }
            $query->whereBetween('waktu_laporan', [$start, $end]);
        } elseif ($start) {
            $query->where('waktu_laporan', '>=', $start);
        } elseif ($end) {
            $query->where('waktu_laporan', '<=', $end);
        }

        $panggilans = $query->orderBy('waktu_laporan', 'asc')->paginate(20);
        $totalLaporan = $query->count();

        // Buat parameter query untuk digunakan kembali di URL
        $queryParams = [
            'kategori' => $kategori,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'search' => $request->search,
        ];

        return view('history', compact('panggilans', 'queryParams', 'totalLaporan'));
    }


    public function exportPdf(Request $request)
    {
        ini_set('memory_limit', '512M');
        set_time_limit(300);

        $kategori = $request->kategori ?? 'Prank';

        // ✅ Normalize kategori ke bentuk array string
        if (is_string($kategori)) {
            $kategori = array_map('trim', explode(',', $kategori));
        } elseif (is_array($kategori)) {
            $kategori = collect($kategori)->flatten()->filter()->values()->all();
        } else {
            $kategori = [(string) $kategori];
        }

        $startDate = $request->start_date ? Carbon::parse($request->start_date)->startOfDay() : null;
        $endDate = $request->end_date ? Carbon::parse($request->end_date)->endOfDay() : null;

        // ✅ Query with whereIn
        $query = Panggilan::query();
        $query->whereIn('kategori', $kategori);

        // 🔍 FILTER SEARCH
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('no_laporan', 'like', "%{$search}%")
                    ->orWhere('nomor_telepon', 'like', "%{$search}%")
                    ->orWhere('nama_pelapor', 'like', "%{$search}%")
                    ->orWhere('status', 'like', "%{$search}%")
                    ->orWhere('kategori', 'like', "%{$search}%");
            });
        }

        if ($startDate && $endDate) {
            if ($startDate->gt($endDate)) {
                [$startDate, $endDate] = [$endDate, $startDate];
            }
            $query->whereBetween('waktu_laporan', [$startDate, $endDate]);
        } elseif ($startDate) {
            $query->where('waktu_laporan', '>=', $startDate);
        } elseif ($endDate) {
            $query->where('waktu_laporan', '<=', $endDate);
        }

        $panggilan = $query->orderByDesc('waktu_laporan')->get();
        $dataChunks = $panggilan->chunk(50);

        $namaKategori = implode('-', array_map('strtolower', $kategori));

        $pdf = Pdf::loadView('exports.laporan_pdf', [
            'dataChunks' => $dataChunks,
            'kategori' => $kategori, // bisa array di blade
            'tanggal_awal' => $request->start_date,
            'tanggal_akhir' => $request->end_date,
        ])->setPaper('A4', 'landscape');

        AuditService::log(
            'EXPORT_PDF',
            'Laporan',
            null,
            null,
            ['kategori'=>$kategori]
        );
        
        return $pdf->download('laporan-panggilan-' . $namaKategori . '.pdf');
    }


    public function exportExcel(Request $request)
    {
        $kategori = $request->kategori ?? 'Prank';

        // ✅ Normalize kategori ke bentuk array string satu dimensi
        if (is_string($kategori)) {
            $kategori = array_map('trim', explode(',', $kategori));
        } elseif (is_array($kategori)) {
            $kategori = collect($kategori)->flatten()->filter()->values()->all();
        } else {
            $kategori = [(string) $kategori];
        }

        try {
            $startDate = $request->filled('start_date')
                ? Carbon::createFromFormat('Y-m-d', $request->start_date)->startOfDay()
                : null;

            $endDate = $request->filled('end_date')
                ? Carbon::createFromFormat('Y-m-d', $request->end_date)->endOfDay()
                : null;
        } catch (\Exception $e) {
            return back()->with('error', 'Format tanggal tidak valid.');
        }

        // 🔠 Buat nama file
        $namaKategori = implode('-', array_map('strtolower', $kategori));

        AuditService::log(
            'EXPORT_EXCEL',
            'Laporan',
            null,
            null,
            [
                'kategori' => $kategori,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'filename' => 'laporan-panggilan-' . $namaKategori . '.xlsx'
            ]
        );

        return Excel::download(
            new LaporanExport($kategori, $startDate, $endDate),
            'laporan-panggilan-' . $namaKategori . '.xlsx'
        );
    }
}
