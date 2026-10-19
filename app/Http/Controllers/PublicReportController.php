<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Gedung;
use App\Models\Geofence;
use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PublicReportController extends Controller
{
    public function index()
    {
        $reports = Report::select('lat', 'lng', 'status', 'judul', 'lokasi_fisik')->get();

        $mappedReports = $reports->map(function ($r) {
            $shape = 'dot-outline';
            if ($r->status === 'Voting') {
                $shape = 'dot-solid';
            } elseif ($r->status === 'Perbaikan' || $r->status === 'Selesai') {
                $shape = 'diamond';
            } elseif ($r->status === 'Ditolak') {
                $shape = 'x';
            }

            return [
                'lat' => (float)$r->lat,
                'lng' => (float)$r->lng,
                'status' => $r->status,
                'shape' => $shape,
                'judul' => $r->judul,
                'lokasi_fisik' => $r->lokasi_fisik,
            ];
        });

        $total = $reports->count();
        $validasi = $reports->where('status', 'Voting')->count();
        $proses = $reports->whereIn('status', ['Perbaikan', 'Selesai'])->count();
        $ditolak = $reports->where('status', 'Ditolak')->count();

        $stats = [
            [
                'label' => 'Total Laporan',
                'value' => $total,
                'display' => 0,
                'progress' => $total > 0 ? 100 : 0,
            ],
            [
                'label' => 'Layak Divalidasi',
                'value' => $validasi,
                'display' => 0,
                'progress' => $total > 0 ? round(($validasi / $total) * 100) : 0,
            ],
            [
                'label' => 'Sedang Diproses',
                'value' => $proses,
                'display' => 0,
                'progress' => $total > 0 ? round(($proses / $total) * 100) : 0,
            ],
            [
                'label' => 'Laporan Ditolak',
                'value' => $ditolak,
                'display' => 0,
                'progress' => $total > 0 ? round(($ditolak / $total) * 100) : 0,
            ],
        ];

        return view('welcome', compact('mappedReports', 'stats'));
    }

    public function create()
    {
        $untanZone = Geofence::where('scope', 'UNTAN')->first();
        $fakultasZones = Geofence::where('scope', 'Fakultas')->get();
        $gedungs = Gedung::where('is_active', true)->get();

        return view('lapor.pages.buatLaporan', compact('untanZone', 'fakultasZones', 'gedungs'));
    }

    public function validasi()
    {
        $reports = Report::where('status', 'Voting')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($r) {
                return [
                    'id' => $r->id,
                    'title' => $r->judul,
                    'lokasi' => $r->lokasi_fisik,
                    'waktu' => $r->created_at ? $r->created_at->diffForHumans() : '-',
                    'status' => $r->status,
                    'img' => asset($r->foto_url),
                    'lat' => (float)$r->lat,
                    'lng' => (float)$r->lng,
                    'votingRadius' => $r->voting_radius ?? 20,
                ];
            });

        return view('lapor.pages.validasi', compact('reports'));
    }

    public function riwayat()
    {
        $userEmail = auth()->check() ? auth()->user()->email : 'anonim@mhs.untan.ac.id';

        $reports = Report::where('email_pelapor', $userEmail)
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($r) {
                return [
                    'id' => $r->id,
                    'judul' => $r->judul,
                    'kategori' => $r->kategori,
                    'lokasi' => $r->lokasi_fisik,
                    'geotag' => 'Lat: ' . $r->lat . ', Lng: ' . $r->lng,
                    'lat' => (float)$r->lat,
                    'lng' => (float)$r->lng,
                    'catatan' => $r->catatan_pelapor ? '"' . $r->catatan_pelapor . '"' : '-',
                    'status' => $r->status,
                    'tanggal' => $r->created_at ? $r->created_at->format('d/m/Y - H:i') . ' WIB' : '-',
                    'dukungan' => $r->voting > 0 ? $r->voting . ' Vote' : '-',
                    'img' => asset($r->foto_url),
                    'spk' => $r->nomor_spk,
                ];
            });

        return view('lapor.pages.riwayatStatusLaporan', compact('reports'));
    }
    public function getCategories()
    {
        $categories = Category::where('is_active', true)->get();

        $data = $categories->map(function ($cat) {
            // Mapping group name to internal/external conceptually for the form if needed
            // The form groups are 'kelas' and 'luar'. 
            // We'll map 'Fasilitas Kelas' -> 'kelas', 'Fasilitas Gedung' -> 'luar'
            $groupKey = stripos($cat->group, 'kelas') !== false ? 'kelas' : 'luar';

            $subcategories = collect($cat->subkategori)->map(function ($sub, $index) {
                return [
                    'id' => $index,
                    'name' => $sub['nama'],
                    'allow_manual' => $sub['allowManual'] ?? false,
                    'petunjuk' => $sub['petunjuk'] ?? '',
                ];
            })->toArray();

            return [
                'id' => $cat->id,
                'group' => $groupKey,
                'name' => $cat->nama,
                'hint' => $cat->hint,
                'allow_manual' => false, // Top level categories usually don't have this in this schema, only subcategories do
                'subcategories' => $subcategories,
            ];
        });

        return response()->json($data);
    }

    public function store(Request $request)
    {
        $request->validate([
            'judul' => 'required|string|max:60',
            'photo_data' => 'required|string',
            'lat' => 'required|numeric',
            'lng' => 'required|numeric',
        ]);

        $lat = (float) $request->input('lat');
        $lng = (float) $request->input('lng');
        $point = [$lat, $lng];

        $untanZone = \App\Models\Geofence::where('scope', 'UNTAN')->first();
        if ($untanZone) {
            $untanPolygon = is_array($untanZone->coordinates) ? $untanZone->coordinates : json_decode($untanZone->coordinates, true);
            if ($untanPolygon && !$this->pointInPolygon($point, $untanPolygon)) {
                return back()->with('error', 'Anda berada di luar area kampus UNTAN. Laporan hanya dapat dibuat dari dalam area kampus UNTAN.');
            }
        }

        // Process base64 image
        $photoData = $request->input('photo_data');
        if (preg_match('/^data:image\/(\w+);base64,/', $photoData, $type)) {
            $photoData = substr($photoData, strpos($photoData, ',') + 1);
            $type = strtolower($type[1]); // jpg, png, gif

            if (!in_array($type, ['jpg', 'jpeg', 'gif', 'png'])) {
                return back()->with('error', 'Format gambar tidak valid.');
            }

            $photoData = base64_decode($photoData);
            $fileName = 'reports/' . \Illuminate\Support\Str::random(40) . '.' . $type;
            \Illuminate\Support\Facades\Storage::disk('public')->put($fileName, $photoData);
            $fotoUrl = \Illuminate\Support\Facades\Storage::url($fileName);
        } else {
            return back()->with('error', 'Data gambar tidak ditemukan.');
        }

        // Handle category names
        $categoryName = $request->input('category_name');
        if ($request->input('category_other')) {
            $categoryName = $request->input('category_other');
        }

        $subcategoryName = $request->input('subcategory_name');
        if ($request->input('subcategory_other')) {
            $subcategoryName = $request->input('subcategory_other');
        }

        // Handle location logic
        $statusGeofence = '📍 Dalam Zona Kampus UNTAN';
        $lokasiFisik = trim($request->input('faculty') . ' ' . $request->input('building'));
        if (empty($lokasiFisik)) {
            $lokasiFisik = 'Area Kampus';
        }

        \App\Models\Report::create([
            'judul' => $request->input('judul'),
            'kategori' => $categoryName,
            'detail_kategori' => $subcategoryName,
            'lokasi_fisik' => $lokasiFisik,
            'lat' => $lat,
            'lng' => $lng,
            'email_pelapor' => auth()->check() ? auth()->user()->email : 'anonim@mhs.untan.ac.id',
            'nama_pelapor' => auth()->check() ? auth()->user()->name : 'Anonim',
            'nim_pelapor' => '-',
            'role_pelapor' => 'Mahasiswa',
            'voting' => 0,
            'status' => 'Menunggu',
            'status_geofence' => $statusGeofence,
            'catatan_pelapor' => $request->input('catatan'),
            'foto_url' => $fotoUrl,
        ]);

        return back()->with('success', 'Laporan berhasil dikirim dan menunggu moderasi admin.');
    }

    private function pointInPolygon($point, $polygon)
    {
        $x = $point[0];
        $y = $point[1];
        $inside = false;
        
        $n = count($polygon);
        for ($i = 0, $j = $n - 1; $i < $n; $j = $i++) {
            $xi = $polygon[$i][0];
            $yi = $polygon[$i][1];
            $xj = $polygon[$j][0];
            $yj = $polygon[$j][1];
            
            if (($yi > $y) != ($yj > $y)) {
                if ($yj - $yi == 0) continue;
                $intersect = $x < ($xj - $xi) * ($y - $yi) / ($yj - $yi) + $xi;
                if ($intersect) $inside = !$inside;
            }
        }
        
        return $inside;
    }

    public function vote(Request $request, \App\Models\Report $report)
    {
        $request->validate([
            'vote' => 'required|in:setuju,tidak',
            'comment' => 'required|string|min:5'
        ]);

        if ($request->input('vote') === 'setuju') {
            $report->increment('voting');
        }

        // Ideally, store comments/votes in a separate table, but for now we just increment
        return response()->json([
            'message' => 'Voting berhasil disimpan.',
            'voting' => $report->voting
        ]);
    }
}
