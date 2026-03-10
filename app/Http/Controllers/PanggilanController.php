<?php


namespace App\Http\Controllers;

use Illuminate\Support\Facades\File;
use Carbon\Carbon;
use App\Models\Laporan;
use App\Models\Panggilan;
use Illuminate\Http\Request;
use Smalot\PdfParser\Parser;
use App\Exports\PanggilanExport;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Services\AuditService;
use App\Helpers\MachineLearningHelper;





class PanggilanController extends Controller
{

    public function index(Request $request)
    {
        $kategori = $request->kategori ?? 'Prank';

        $query = Panggilan::where('kategori', $kategori);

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
                [$start, $end] = [$end, $start];
            }
            $query->whereBetween('waktu_laporan', [$start, $end]);
        } elseif ($start) {
            $query->where('waktu_laporan', '>=', $start);
        } elseif ($end) {
            $query->where('waktu_laporan', '<=', $end);
        }

        $panggilans = $query->orderBy('waktu_laporan', 'asc')->paginate(20);

        // ✅ Parameter filter untuk digunakan di link export Excel
        $queryParams = [
            'kategori' => $kategori,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'search' => $request->search,
        ];

        $totalPrank = $query->count();

        return view('kelola_tel', compact('panggilans', 'queryParams', 'totalPrank'));
    }



    public function pengaduan(Request $request)
    {
        $query = Panggilan::where('kategori', 'Pengaduan');

        // 🔍 Search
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

        // 📅 Filter tanggal:

        $start = $request->start_date ? Carbon::createFromFormat('Y-m-d', $request->start_date)->startOfDay() : null;
        $end = $request->end_date ? Carbon::createFromFormat('Y-m-d', $request->end_date)->endOfDay() : null;

        if ($start && $end) {
            if ($start->gt($end)) {
                [$start, $end] = [$end, $start];
            }
            $query->whereBetween('waktu_laporan', [$start, $end]);
        } elseif ($start) {
            $query->where('waktu_laporan', '>=', $start);
        } elseif ($end) {
            $query->where('waktu_laporan', '<=', $end);
        }

        $totalPengaduan = $query->count();

        $panggilans = $query->orderByDesc('waktu_laporan')->paginate(20);

        return view('kelola_tel_pengaduan', compact('panggilans', 'totalPengaduan'));
    }


    public function informasi(Request $request)
    {
        $kategori = $request->kategori ?? 'Informasi';

        $query = Panggilan::where('kategori', $kategori);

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
                [$start, $end] = [$end, $start];
            }
            $query->whereBetween('waktu_laporan', [$start, $end]);
        } elseif ($start) {
            $query->where('waktu_laporan', '>=', $start);
        } elseif ($end) {
            $query->where('waktu_laporan', '<=', $end);
        }

        $totalInformasi = $query->count();
        $panggilans = $query->orderBy('waktu_laporan', 'asc')->paginate(20);

        // ✅ Parameter filter untuk digunakan di link export Excel
        $queryParams = [
            'kategori' => $kategori,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'search' => $request->search,
        ];


        return view('kelola_tel_informasi', compact('panggilans', 'queryParams', 'totalInformasi'));
    }


    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,pdf',
        ]);

        $file = $request->file('file');
        $ext = $file->getClientOriginalExtension();

        if (in_array($ext, ['xlsx', 'xls'])) {
            return $this->importFromExcel($file);
        } elseif ($ext === 'pdf') {
            return $this->importFromPdf($file);
        }

        return back()->with('error', 'Format file tidak didukung.');
    }

    private function importFromExcel($file)
    {
        $data = Excel::toArray([], $file)[0];

        $header = array_map(function ($col) {
            $col = preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $col);
            $col = strtolower(str_replace([' ', '.', '-'], '_', trim($col)));
            return $col;
        }, $data[1]);

        $cleaned = [];

        foreach (array_slice($data, 2) as $row) {
            if (empty($row[1]) || empty($row[3]))
                continue;

            $item = [];
            foreach ($header as $i => $col) {
                $item[$col] = $row[$i] ?? null;
            }
            $cleaned[] = $item;
        }

        // Validasi header
        if (!isset($cleaned[0]['tanggal_laporan'])) {
            return back()->withErrors(['error' => 'Kolom "Tanggal Laporan" tidak ditemukan. Pastikan header berada di baris ke-2 dan sesuai.']);
        }

        $grouped = collect($cleaned)->groupBy('nomor_hp')->map(function ($group) {
            $jumlah = $group->count();

            $excelDate = $group->first()['tanggal_laporan'];
            try {
                $carbonDate = is_numeric($excelDate)
                    ? Carbon::instance(ExcelDate::excelToDateTimeObject($excelDate))
                    : Carbon::createFromFormat('d/m/Y H:i', $excelDate);
            } catch (\Exception $e) {
                try {
                    $carbonDate = Carbon::createFromFormat('d/m/Y', $excelDate)->startOfDay();
                } catch (\Exception $e2) {
                    $carbonDate = now();
                }
            }

            $item_kategori = [
                'no_laporan' => $group->first()['no_laporan'],
                'nama_pelapor' => $group->first()['nama_pelapor'],
                'nomor_telepon' => trim($group->first()['nomor_hp']),
                'diterima' => $group->first()['diterima'],
                'kategori' => $group->first()['kategori'],
                'waktu_laporan' => $carbonDate->format('Y-m-d H:i:s'),
                'status' => $group->first()['status'] ?? 'Belum Ditangani',
                'petugas' => '-',
                'jumlah_panggilan' => $jumlah,
                'dokumentasi' => '-',
                'keterangan' => '-',
            ];

            // Prediksi Kategori dengan ML untuk data baru selain Informasi
            if (strtolower($item_kategori['kategori']) !== 'informasi') {
                $prediksi = MachineLearningHelper::predictKategori($jumlah, $item_kategori['nomor_telepon']);
                if ($prediksi === 'Prank' || $prediksi === 'Pengaduan') {
                    $item_kategori['kategori'] = $prediksi;
                }
            }

            return $item_kategori;
        });

        // Simpan atau update ke DB
        foreach ($grouped as $data) {
            Panggilan::updateOrCreate(
                ['no_laporan' => $data['no_laporan']],
                $data
            );
        }
        AuditService::log(
            'IMPORT_EXCEL',
            'Panggilan',
            null,
            null,
            ['rows_imported' => count($grouped)]
        );

        return back()->with('success', 'Data berhasil diproses dan disimpan ke database.');
    }


    private function importFromPdf($file)
    {
        $parser = new \Smalot\PdfParser\Parser();
        $pdf = $parser->parseFile($file->getPathname());
        $text = $pdf->getText();

        $lines = explode("\n", $text);
        $start = false;
        $data = [];

        foreach ($lines as $line) {
            $line = trim($line);

            // Baris data dimulai saat ada 2 angka di awal (No + No Laporan)
            if (preg_match('/^\d+\s+\d+/', $line)) {
                $start = true;
            }

            if (!$start || empty($line))
                continue;

            // Cocokkan pola regex dari kanan ke kiri untuk akurasi tinggi
            if (preg_match('/^\d+\s+(\d+)\s+(.*?)\s+(\+?\d+)\s+(Prank|Pengaduan|Informasi)\s+([A-Z\s]+)\s+(\d{2}\/\d{2}\/\d{4})\s+(\d{2}:\d{2})\s+(.+)$/', $line, $match)) {
                $no_laporan = $match[1];
                $nama_pelapor = $match[2];
                $nomor_hp = $match[3];
                $kategori = $match[4];
                $diterima = trim($match[5]);
                $tanggal = $match[6];
                $jam = $match[7];
                $status = trim($match[8]);

                try {
                    $waktu = \Carbon\Carbon::createFromFormat('d/m/Y H:i', $tanggal . ' ' . $jam);
                } catch (\Exception $e) {
                    $waktu = now();
                }

                $data[] = [
                    'no_laporan' => $no_laporan,
                    'nama_pelapor' => $nama_pelapor,
                    'nomor_telepon' => $nomor_hp,
                    'kategori' => $kategori,
                    'diterima' => $diterima,
                    'status' => $status,
                    'waktu_laporan' => $waktu->format('Y-m-d H:i:s'),
                ];
            }
        }

        // Hitung jumlah_panggilan berdasarkan nomor_telepon
        $grouped = collect($data)->groupBy('nomor_telepon')->map(function ($group) {
            $jumlah = $group->count();
            $first = $group->first();

            $item_kategori = [
                'no_laporan' => $first['no_laporan'],
                'nama_pelapor' => $first['nama_pelapor'],
                'nomor_telepon' => $first['nomor_telepon'],
                'kategori' => $first['kategori'],
                'diterima' => $first['diterima'],
                'status' => $first['status'],
                'petugas' => '-',
                'waktu_laporan' => $first['waktu_laporan'],
                'jumlah_panggilan' => $jumlah,
                'dokumentasi' => '-',
                'keterangan' => '-',
            ];

            if (strtolower($item_kategori['kategori']) !== 'informasi') {
                $prediksi = MachineLearningHelper::predictKategori($jumlah, $item_kategori['nomor_telepon']);
                if ($prediksi === 'Prank' || $prediksi === 'Pengaduan') {
                    $item_kategori['kategori'] = $prediksi;
                }
            }

            return $item_kategori;
        });

        // Simpan ke DB
        foreach ($grouped as $row) {
            \App\Models\Panggilan::updateOrCreate(
                ['no_laporan' => $row['no_laporan']],
                $row
            );
        }

        return back()->with('success', 'Data berhasil diimpor dari PDF dan ditata sesuai kolom.');
    }

    public function exportExcel(Request $request)
    {
        $kategori = $request->kategori ?? 'Prank';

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

        return Excel::download(
            new PanggilanExport($kategori, $startDate, $endDate),
            'laporan-panggilan-' . strtolower($kategori) . '.xlsx'
        );
    }


    public function exportPdf(Request $request)
    {
        
        ini_set('memory_limit', '512M');
        set_time_limit(300);

        $kategori = $request->kategori ?? 'Prank';
        $startDate = $request->start_date ? Carbon::parse($request->start_date)->startOfDay() : null;
        $endDate = $request->end_date ? Carbon::parse($request->end_date)->endOfDay() : null;

        $query = Panggilan::where('kategori', $kategori);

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

        $pdf = Pdf::loadView('exports.panggilan_pdf', [
            'dataChunks' => $dataChunks,
            'kategori' => $kategori,
            'tanggal_awal' => $request->start_date,
            'tanggal_akhir' => $request->end_date,
        ])->setPaper('A4', 'landscape');

        return $pdf->download('laporan-panggilan-' . strtolower($kategori) . '.pdf');
    }
    public function update(Request $request, $id)
    {
        $panggilan = Panggilan::findOrFail($id);

        // Validasi input
        $request->validate(rules: [
            'no_laporan' => 'required',
            'nomor_telepon' => 'required',
            'jumlah_panggilan' => 'required|numeric',
            'nama_pelapor' => 'required',
            'waktu_laporan' => 'required|date',
            'kategori' => 'required',
            'status' => 'required',
            'petugas' => 'required',
            'dokumentasi' => 'nullable|image|mimes:jpg,jpeg,png|max:7048',
        ]);

        // Ambil semua data kecuali dokumentasi
        $data = $request->except('dokumentasi');

        // Jika ada file dokumentasi yang di-upload
        if ($request->hasFile('dokumentasi')) {
            // Hapus file lama jika ada
            $oldPath = public_path('dokumentasi/' . $panggilan->dokumentasi);
            if ($panggilan->dokumentasi && File::exists($oldPath)) {
                File::delete($oldPath);
            }

            $file = $request->file('dokumentasi');
            $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $extension = $file->getClientOriginalExtension();

            $safeName = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $originalName);
            $filename = time() . '_' . $safeName . '.' . $extension;

            // Simpan langsung ke folder public/dokumentasi
            $file->move(public_path('dokumentasi'), $filename);

            $data['dokumentasi'] = $filename;
        }

        // Simpan data ke database
        $panggilan->update($data);

        return back()->with('success', 'Data berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $panggilan = Panggilan::findOrFail($id);

        // Hapus dokumentasi jika ada
        $filePath = public_path('dokumentasi/' . $panggilan->dokumentasi);
        if ($panggilan->dokumentasi && file_exists($filePath)) {
            unlink($filePath);
        }

        $panggilan->delete();

        // Pastikan mengembalikan JSON agar fetch() bisa membacanya
        return response()->json(['message' => 'Data berhasil dihapus.']);
    }

    public function store(Request $request)
    {
        $request->validate([
            'no_laporan' => 'required',
            'nomor_telepon' => 'required',
            'jumlah_panggilan' => 'required|numeric',
            'nama_pelapor' => 'required',
            'waktu_laporan' => 'required|date',
            'kategori' => 'required',
            'status' => 'required',
            'dokumentasi' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        $data = $request->except('dokumentasi');

        // Otomatis Prediksi Kategori pake ML
        if (strtolower($data['kategori']) !== 'informasi') {
            $prediksi = MachineLearningHelper::predictKategori((int) $data['jumlah_panggilan'], $data['nomor_telepon']);
            if ($prediksi === 'Prank' || $prediksi === 'Pengaduan') {
                $data['kategori'] = $prediksi;
            }
        }

        if ($request->hasFile('dokumentasi')) {
            $file = $request->file('dokumentasi');
            $filename = time() . '_' . preg_replace('/[^a-zA-Z0-9_\-]/', '_', pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('dokumentasi'), $filename);
            $data['dokumentasi'] = $filename;
        }

        \App\Models\Panggilan::create($data);

        return redirect()->back()->with('success', 'Data berhasil ditambahkan.');
    }
}
