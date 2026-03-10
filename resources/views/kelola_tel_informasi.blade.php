<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Kelola Data Telepon</title>
    <link rel="icon" type="image/png" href="{{ asset('img/Logo.png') }}">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background-color: #F8FAFC;
        }

        .main-content {
            margin-left: 200px;
            padding: 40px;
        }

        .table-container {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            height: 100%;
        }

        table {
            text-align: center;
            font-size: 13px;
        }

        th,
        td {
            border: 1px solid #ddd;
            padding: 12px;
        }

        tbody tr:nth-child(odd) {
            background-color: #f9f9f9;
        }

        tbody tr:nth-child(even) {
            background-color: #ffffff;
        }

        th {
            background-color: #809DD9;
            color: white;
        }

        .aksi-icon {
            color: red;
            font-weight: bold;
            cursor: pointer;
            padding: 5px;
            border-radius: 7px;
        }

        .top-bar {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }

        .search-input {
            padding: 8px;
            width: 200px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        .bi-pencil-square {
            padding: 5px;
            border-radius: 7px;
        }

        .bi-pencil-square:hover {
            background-color: rgb(166, 190, 216);
            color: white;
        }

        .aksi-icon:hover {
            background-color: rgb(219, 201, 236);
        }

        .profile {
            position: relative;
            bottom: 5rem;
            left: 98%;
            color: #4665A4;
        }

        .logo-2 {
            display: none;
            width: 2rem;
            object-fit: cover;
        }

        .input-serch {
            width: 80%;
        }

        #editmodal {
            height: 30rem;
        }

        label {
            color: white;
        }

        @media screen and (max-width: 768px) {

            body {
                height: 250vh;
            }

            .main-content {
                margin-left: 0;
                padding: 20px 10px;
                margin-top: 0.5rem;
            }

            .logo-polda-head {
                display: none;
            }

            .button {
                width: 90%;
            }


            .laporan-btn {
                width: 20% !important;
                font-size: 13px !important;
            }

            .panggilan-btn {
                margin-top: 0;
                margin-bottom: 14px;
                font-size: 12px !important;
            }

            .table-container {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
                margin-top: 5rem;
            }

            table {
                min-width: 800px;
            }

            .top-bar {
                flex-direction: column;
                gap: 10px;
                align-items: flex-start;
            }

            .search-input {
                width: 100%;
            }

            .profile {
                bottom: 0;
                left: 0;
            }

            a.bg-\[\#7a9bd7\] {
                display: block;
                margin-top: 20px;
                text-align: center;
            }

            .kelola-head {
                display: flex;
                justify-content: space-between;
                align-items: center;

                padding: 10px;
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                background-color: white;
            }

            .title {
                position: relative;
                top: 0.5rem;
            }

            .logo-2 {
                display: block;
            }

            .kelola-pengaduan-title {
                font-size: 20px;
            }
        }
    </style>
</head>

<body>

    <x-sidebar />
    <div class="main-content">
        <div class="kelola-head z-10 shadow-md md:shadow-none">
            <img src="{{ asset('img/logo.png') }}" alt="" class="object-cover w-12 logo-2">
            <div class="header title kelola-pengaduan-title">Kelola Data Panggilan Informasi</div>
            <a class="profile text-3xl" href="{{ asset('/profile') }}"><i class="bi bi-person"></i></a>
        </div>
        <div class="table-container">
            <p class="text-[#4665A4] relative left-4 italic text-[13px] text-fw-bold">Total Data : <b>{{ $totalInformasi }}</b></p>
            <div class="top-bar w-full px-4 py-2 flex flex-col gap-4 sm:flex-row sm:justify-between sm:items-center">
                <form method="GET" action="{{ route('panggilan.informasi') }}" class="w-full sm:w-1/2 relative mb-4">
                    <input
                        type="text"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="Search..."
                        class="cari w-full pl-4 pr-10 py-2 rounded shadow text-sm border border-gray-300 focus:outline-none" />
                    <button class="absolute right-0 top-0 mt-2 mr-3">
                        <span class="text-gray-400">
                            <i class="bi bi-search"></i>
                        </span>
                    </button>
                </form>
                <form method="GET" class="w-full mb-4 sm:w-auto flex flex-col sm:flex-row gap-2 items-start sm:items-center">
                    <input
                        type="date"
                        name="start_date"
                        value="{{ request('start_date') }}"
                        class="border border-gray-300 rounded-lg px-3 py-2 text-sm w-full sm:w-auto">
                    <span class="text-gray-500">-</span>
                    <input
                        type="date"
                        name="end_date"
                        value="{{ request('end_date') }}"
                        class="border border-gray-300 rounded-lg px-3 py-2 text-sm w-full sm:w-auto">
                    <button
                        type="submit"
                        class="bg-amber-500 hover:bg-amber-600 text-white px-4 py-2 rounded-lg text-sm w-full sm:w-auto">
                        Filter
                    </button>
                </form>
            </div>
            <div class="overflow-x-auto">
                <table class="mb-2 min-w-full text-sm text-left border">
                    <thead class="bg-[#809DD9] text-white">
                        <tr>
                            <th class="px-4 py-2">No</th>
                            <th class="px-4 py-2">No Laporan</th>
                            <th class="px-4 py-2">Nomor Telepon</th>
                            <th class="px-4 py-2">Jumlah Panggilan</th>
                            <th class="px-4 py-2">Nama Pelapor</th>
                            <th class="px-4 py-2">Waktu Laporan</th>
                            <th class="px-4 py-2">Kategori</th>
                            <th class="px-4 py-2">Status</th>
                            <th class="px-4 py-2">Petugas</th>
                            <th class="px-4 py-2">Dokumentasi</th>
                            <th class="px-4 py-2">Keterangan</th>
                            <th class="px-4 py-2">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($panggilans as $index => $row)
                        <tr class="bg-white border-b">
                            <td class="px-4 py-2">{{ $panggilans->firstItem() + $index }}</td>
                            <td class="px-4 py-2">{{ $row->no_laporan }}</td>
                            <td class="px-4 py-2">{{ $row->nomor_telepon }}</td>
                            <td class="px-4 py-2">{{ $row->jumlah_panggilan }}x</td>
                            <td class="px-4 py-2">{{ $row->nama_pelapor }}</td>
                            <td class="px-4 py-2">
                                {{ $row->waktu_laporan ? \Carbon\Carbon::parse($row->waktu_laporan)->format('d/m/Y H:i') : '-' }}
                            </td>
                            <td class="px-4 py-2">{{ $row->kategori }}</td>
                            <td class="px-4 py-2">{{ $row->status }}</td>
                            <td class="px-4 py-2">{{ $row->petugas }}</td>
                            <td class="px-4 py-2">
                                @if($row->dokumentasi && $row->dokumentasi !== '-')
                                <img
                                    src="{{ asset('dokumentasi/' . $row->dokumentasi) }}"
                                    alt="bukti"
                                    class="w-20 h-20 object-cover cursor-pointer rounded shadow"
                                    onclick="showImageModal('{{ asset('dokumentasi/' . $row->dokumentasi) }}')">
                                @else
                                <span class="text-gray-400">Tidak ada</span>
                                @endif
                            </td>
                            <td class="px-4 py-2 {{ strtolower($row->keterangan) === 'diblokir' ? 'text-red-400' : '' }}">
                                {{ $row->keterangan ?? 'Belum Blokir' }}
                            </td>
                            <td class="px-4 py-2">
                                <div class="flex justify-center items-center gap-2">
                                    <a href="#" onclick="hapusLaporan({{ $row->id }})" class="text-red-500 hover:text-red-700" title="Hapus">
                                        <i class="bi bi-trash-fill"></i>
                                    </a>
                                    <a href="#" class="text-green-500 hover:text-green-700" title="Edit"
                                        onclick="openEditModal(this)"
                                        data-id="{{ $row->id }}"
                                        data-no_laporan="{{ $row->no_laporan }}"
                                        data-nomor_telepon="{{ $row->nomor_telepon }}"
                                        data-jumlah_panggilan="{{ $row->jumlah_panggilan }}"
                                        data-nama_pelapor="{{ $row->nama_pelapor }}"
                                        data-waktu_laporan="{{ \Carbon\Carbon::parse($row->waktu_laporan)->format('Y-m-d\TH:i') }}"
                                        data-kategori="{{ $row->kategori }}"
                                        data-status="{{ $row->status }}"
                                        data-petugas="{{ $row->petugas }}"
                                        data-dokumentasi="{{ $row->dokumentasi }}"
                                        data-keterangan="{{ $row->keterangan }}">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="12" class="text-center text-gray-500 py-4">Tidak ada data laporan.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="sm:overflow-x-none justify-content-end  w-[11rem] flex  mt-4 gap-2 relative left-36 sm:left-[82%]">
                {{ $panggilans->appends(request()->query())->links('pagination::tailwind') }}
            </div>
            <div class="mt-2 flex flex-wrap items-start gap-6 sm:gap-10 ">
                <div class="flex  justify-center flex-col align-items-center gap-7 sm:flex-row">
                    @auth('admin')
                    @if(auth('admin')->user()->role === 'admin')
                    <div class="flex  bg-gray-300 flex-col  p-2 rounded-lg shadow-lg">
                        <label class="font-medium text-sm mb-1 text-center text-black " for="file">Upload Laporan (PDF/Excel)</label>
                        <form action="{{ route('panggilan.import') }}" method="POST" enctype="multipart/form-data" class="flex items-center gap-2">
                            @csrf
                            <input class="bg-[#809DD9] text-white p-2.5 rounded-lg shadow-lg w-60" type="file" name="file" accept=".xlsx,.xls,.pdf" required>
                            <button type="submit" class="bg-amber-500 hover:bg-amber-600 text-white px-4 py-2 rounded mt-2">Upload</button>
                        </form>
                    </div>
                    @endif
                    @endauth
                    <div class="flex flex-col">
                        <label for="tambah-telepon" class="font-medium text-sm mb-1 text-black">Tambah Panggilan</label>
                        <button onclick="toggleModal()" id="tambah-telepon" class="bg-[#809DD9] text-white p-2.5 rounded-lg shadow-lg w-60">Tambah</button>
                    </div>
                </div>
                <div class="relative top-1 md:top-6 flex  flex-row md:flex-row sm:items-end gap-3 sm:gap-4">
                    <a href="{{ route('panggilan.export.pdf', [
                            'start_date' => request('start_date'),
                            'end_date' => request('end_date'),
                            'search' => request('search'),
                            'kategori' => 'Informasi'
                        ]) }}"
                        class="bg-red-400 px-4 py-2 text-white text-center rounded text-sm shadow-lg flex items-center justify-center"
                        target="_blank">
                        <i class="bi bi-filetype-pdf mr-2"></i> Unduh PDF
                    </a>
                    <a href="{{ route('panggilan.export.excel') . '?' . http_build_query($queryParams) }}"
                        class="bg-green-600 px-4 py-2 text-white text-center rounded text-sm shadow-lg flex items-center justify-center">
                        <i class="bi bi-file-spreadsheet-fill mr-2"></i> Unduh Excel
                    </a>
                </div>
            </div>
        </div>


        <!-- Modal edit -->
        <div id="editModal" class="fixed inset-0 p-4 sm:p-20 overflow-y-auto bg-black bg-opacity-40 backdrop-blur-sm flex items-center justify-center z-50 hidden">
            <div class="bg-[#809DD9] p-6 rounded shadow-lg w-full max-w-lg relative top-16 mt-96">
                <h2 class="text-xl font-bold mb-4 text-white">Edit Panggilan</h2>
                <form id="editForm" class="" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="id" id="edit-id">
                    <div class="mb-3">
                        <label class="block mb-1">No Laporan</label>
                        <input type="text" name="no_laporan" id="edit-no_laporan" class="w-full border px-3 py-2 rounded " required>
                    </div>
                    <div class="mb-3">
                        <label class="block mb-1">Nomor Telepon</label>
                        <input type="text" name="nomor_telepon" id="edit-nomor_telepon" class="w-full border px-3 py-2 rounded" required>
                    </div>
                    <div class="mb-3">
                        <label class="block mb-1">Jumlah Panggilan</label>
                        <input type="number" name="jumlah_panggilan" id="edit-jumlah_panggilan" class="w-full border px-3 py-2 rounded" required>
                    </div>
                    <div class="mb-3">
                        <label class="block mb-1">Nama Pelapor</label>
                        <input type="text" name="nama_pelapor" id="edit-nama_pelapor" class="w-full border px-3 py-2 rounded" required>
                    </div>
                    <div class="mb-3">
                        <label class="block mb-1">Waktu Laporan</label>
                        <input type="datetime-local" name="waktu_laporan" id="edit-waktu_laporan" class="w-full border px-3 py-2 rounded" required>
                    </div>
                    <div class="mb-3">
                        <label class="block mb-1">Kategori</label>
                        <select name="kategori" id="edit-kategori" class="w-full border px-3 py-2 rounded" required>
                            <option value="Prank">Prank</option>
                            <option value="Pengaduan">Pengaduan</option>
                            <option value="Informasi">Informasi</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="block mb-1">Status</label>
                        <input type="text" name="status" id="edit-status" class="w-full border px-3 py-2 rounded" required>
                    </div>
                    <div class="mb-3">
                        <label class="block mb-1">Petugas</label>
                        <input type="text" name="petugas" id="edit-petugas" class="w-full border px-3 py-2 rounded" required>
                    </div>
                    <div class="mb-3">
                        <label class="block mb-1">Upload Dokumentasi</label>
                        <input type="file" name="dokumentasi" class="w-full border px-3 py-2 rounded bg-[#ffffff] text-black">
                    </div>
                    <div class="mb-3">
                        <label class="block mb-1">Dokumentasi</label>
                        <img id="edit-dokumentasi-preview" src="" alt="Dokumentasi" class="w-20 h-20 object-cover rounded">
                    </div>
                    <div class="mb-3">
                        <label class="block mb-1">Blokir</label>
                        <a href="#" id="btn-blokir" onclick="blokirLaporan()" class="inline-block text-stone-500 bg-stone-200 p-2 rounded-lg hover:bg-stone-300" title="Blokir">
                            <i class="bi bi-ban"></i> Blokir
                        </a>
                        <span id="blokir-terblokir" class="hidden inline-block text-red-600 font-semibold">Sudah Diblokir</span>
                    </div>
                    <div class="mb-3">
                        <label class="block mb-1">Keterangan</label>
                        <textarea name="keterangan" id="edit-keterangan" class="w-full border px-3 py-2 rounded" required></textarea>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" onclick="closeEditModal()" class="px-4 py-2 bg-gray-300 hover:bg-gray-400 rounded hover:text-white">
                            Batal
                        </button>
                        <button type="submit" class="px-4 py-2 bg-white text-[#809DD9] font-semibold rounded">
                            Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>


        <!-- pop up tambah data -->
        <div id="modal" class="fixed inset-0    bg-black bg-opacity-40 backdrop-blur-sm flex items-center justify-center z-50 hidden">
            <div class="w-full max-w-xs sm:max-w-md overflow-y-auto max-h-[90vh] px-2">
                <form action="{{ route('panggilan.store') }}" method="POST" enctype="multipart/form-data" class="bg-[#809DD9] text-white rounded-2xl px-6 py-6 shadow-lg relative">
                    @csrf
                    <h2 class="text-lg font-bold text-center mb-4">Tambah Data Telepon Informasi</h2>

                    <div class="mb-2">
                        <label class="block text-sm mb-1">No Laporan</label>
                        <input type="text" name="no_laporan" class="w-full px-3 py-2 text-black rounded-lg shadow-sm" required>
                    </div>

                    <div class="mb-2">
                        <label class="block text-sm mb-1">Nomor Telepon</label>
                        <input type="text" name="nomor_telepon" class="w-full px-3 py-2 text-black rounded-lg shadow-sm" required>
                    </div>

                    <div class="mb-2">
                        <label class="block text-sm mb-1">Jumlah Panggilan</label>
                        <input type="number" name="jumlah_panggilan" class="w-full px-3 py-2 text-black rounded-lg shadow-sm" required>
                    </div>

                    <div class="mb-2">
                        <label class="block text-sm mb-1">Nama Pelapor</label>
                        <input type="text" name="nama_pelapor" class="w-full px-3 py-2 text-black rounded-lg shadow-sm" required>
                    </div>

                    <div class="mb-2">
                        <label class="block text-sm mb-1">Waktu Laporan</label>
                        <input type="datetime-local" name="waktu_laporan" class="w-full px-3 py-2 text-black rounded-lg shadow-sm" required>
                    </div>

                    <div class="mb-2">
                        <label class="block text-sm mb-1">Kategori</label>
                        <select name="kategori" class="w-full px-3 py-2 text-black rounded-lg shadow-sm" required>
                            <option value="Prank">Prank</option>
                            <option value="Pengaduan">Pengaduan</option>
                            <option value="Informasi">Informasi</option>

                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="block text-sm mb-1">Status</label>
                        <input type="text" name="status" class="w-full px-3 py-2 text-black rounded-lg shadow-sm" required>
                    </div>

                    <div class="mb-2">
                        <label class="block text-sm mb-1">Petugas</label>
                        <input type="text" name="petugas" class="w-full px-3 py-2 text-black rounded-lg shadow-sm" required>
                    </div>

                    <div class="mb-4">
                        <label class="block text-sm mb-1">Upload Dokumentasi</label>
                        <input type="file" name="dokumentasi" class="w-full bg-white px-3 py-2 text-black rounded-lg shadow-sm">
                    </div>

                    <div class="flex justify-end gap-2">
                        <button type="button" onclick="toggleModal()" class="bg-gray-200 text-gray-800 px-4 py-2 rounded hover:bg-gray-300">Batal</button>
                        <button type="submit" class="bg-white text-[#809DD9] font-semibold px-5 py-2 rounded hover:bg-gray-100">Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Preview Gambar -->
        <div id="imageModal" class="fixed backdrop-blur-sm inset-0 z-50 hidden  bg-opacity-40 flex items-center justify-center bg-black">
            <div class="relative">
                <img id="modalImage" src="" class="max-w-3xl max-h-[90vh] rounded shadow-lg">
                <button onclick="closeImageModal()" class="absolute h-8 w-8 top-2 right-2 text-white bg-red-600 rounded-full p-1 hover:bg-red-500">
                    ✕
                </button>
            </div>
        </div>


        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <!-- Script toggle -->

        <script>
            function showImageModal(src) {
                const modal = document.getElementById('imageModal');
                const image = document.getElementById('modalImage');
                image.src = src;
                modal.classList.remove('hidden');
            }

            function closeImageModal() {
                const modal = document.getElementById('imageModal');
                modal.classList.add('hidden');
                document.getElementById('modalImage').src = '';
            }

            // Optional: Close modal when clicking outside image
            document.getElementById('imageModal').addEventListener('click', function(e) {
                if (e.target.id === 'imageModal') {
                    closeImageModal();
                }
            });
        </script>

        <script>
            function openEditModal(button) {
                const modal = document.getElementById('editModal');
                modal.classList.remove('hidden');

                document.getElementById('edit-id').value = button.dataset.id;
                document.getElementById('edit-no_laporan').value = button.dataset.no_laporan;
                document.getElementById('edit-nomor_telepon').value = button.dataset.nomor_telepon;
                document.getElementById('edit-jumlah_panggilan').value = button.dataset.jumlah_panggilan;
                document.getElementById('edit-nama_pelapor').value = button.dataset.nama_pelapor;
                document.getElementById('edit-waktu_laporan').value = button.dataset.waktu_laporan;
                document.getElementById('edit-kategori').value = button.dataset.kategori;
                document.getElementById('edit-status').value = button.dataset.status;
                document.getElementById('edit-petugas').value = button.dataset.petugas;
                document.getElementById('edit-keterangan').value = button.dataset.keterangan;

                const dokumentasi = button.dataset.dokumentasi;
                const imgPreview = document.getElementById('edit-dokumentasi-preview');

                if (dokumentasi && dokumentasi !== '-') {
                    imgPreview.src = `/dokumentasi/${dokumentasi}`;
                    imgPreview.classList.remove('hidden');
                } else {
                    imgPreview.src = '';
                    imgPreview.classList.add('hidden');
                }

                const form = document.getElementById('editForm');
                form.action = `/panggilan/${button.dataset.id}`;

                const btnBlokir = document.getElementById('btn-blokir');
                const textBlokir = document.getElementById('blokir-terblokir');

                if (button.dataset.keterangan?.toLowerCase() === 'diblokir') {
                    btnBlokir.classList.add('hidden');
                    textBlokir.classList.remove('hidden');
                } else {
                    btnBlokir.classList.remove('hidden');
                    textBlokir.classList.add('hidden');
                }
            }

            function closeEditModal() {
                document.getElementById('editModal').classList.add('hidden');
            }

            function blokirLaporan() {
                Swal.fire({
                    title: 'Yakin ingin memblokir laporan ini?',
                    text: "Tindakan ini akan menetapkan keterangan sebagai 'diblokir'.",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#aaa',
                    confirmButtonText: 'Ya, Blokir'
                }).then((result) => {
                    if (result.isConfirmed) {
                        const keteranganField = document.getElementById('edit-keterangan');
                        keteranganField.value = 'diblokir';

                        const btnBlokir = document.getElementById('btn-blokir');
                        btnBlokir.classList.add('hidden');

                        const textBlokir = document.getElementById('blokir-terblokir');
                        textBlokir.classList.remove('hidden');

                        Swal.fire({
                            icon: 'success',
                            title: 'Laporan diblokir!',
                            text: 'Keterangan telah diatur ke "diblokir".',
                            timer: 1800,
                            showConfirmButton: false
                        });
                    }
                });
            }
        </script>

        <script>
            const modal = document.getElementById('modal');
            const modalCard = document.getElementById('modalCard');

            function toggleModal() {
                modal.classList.toggle('hidden');
            }

            // Tutup modal jika klik di luar modalCard
            document.addEventListener('mousedown', function(e) {
                if (!modal.classList.contains('hidden') && !modalCard.contains(e.target) && modal.contains(e.target)) {
                    toggleModal();
                }
            });
        </script>




        <script>
            function hapusLaporan(id) {
                Swal.fire({
                    title: 'Yakin ingin menghapus?',
                    text: "Data akan dihapus permanen!",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#e3342f',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Ya, hapus'
                }).then((result) => {
                    if (result.isConfirmed) {
                        fetch(`/panggilan/${id}`, {
                                method: 'DELETE',
                                headers: {
                                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                    'Content-Type': 'application/json',
                                }
                            })
                            .then(response => {
                                if (!response.ok) {
                                    throw new Error('Gagal menghapus');
                                }
                                return response.json();
                            })
                            .then(data => {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Berhasil',
                                    text: data.message,
                                    timer: 1500,
                                    showConfirmButton: false
                                }).then(() => location.reload());
                            })
                            .catch(error => {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Gagal',
                                    text: 'Terjadi kesalahan saat menghapus data.',
                                });
                            });
                    }
                });
            }
        </script>

    </div>

    @if(session('success'))
    <script>
        Swal.fire({
            icon: 'success',
            title: 'Berhasil!',
            text: '{{ session("success") }}',
            timer: 2000,
            showConfirmButton: false
        });
    </script>
    @endif
</body>

</html>