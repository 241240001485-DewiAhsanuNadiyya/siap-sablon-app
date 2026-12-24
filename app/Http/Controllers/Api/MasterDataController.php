<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AturanLoyalty;
use App\Models\AturanTarifTambahan;
use App\Models\KategoriProduk;
use App\Models\KatalogHarga;
use App\Models\KomponenHpp;
use App\Models\MasterTahapanProduksi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MasterDataController extends Controller
{
    public function index()
    {
        return response()->json(['data' => [
            'kategori_produk' => KategoriProduk::orderBy('nama_kategori')->get(),
            'katalog_harga' => KatalogHarga::with('kategori')->orderBy('kategori_id')->orderBy('id')->get(),
            'aturan_tarif_tambahan' => AturanTarifTambahan::orderBy('id')->get(),
            'komponen_hpp' => KomponenHpp::orderBy('kelompok_biaya')->orderBy('id')->get(),
            'master_tahapan_produksi' => MasterTahapanProduksi::orderBy('urutan')->get(),
            'aturan_loyalty' => AturanLoyalty::first(),
        ]]);
    }

    public function store(Request $request, string $resource)
    {
        if ($resource === 'aturan-loyalty') {
            $data = $request->validate([
                'syarat_minimal_qty' => 'required|integer|min:0',
                'nominal_per_poin' => 'required|numeric|min:0',
                'nilai_tukar_per_poin' => 'required|numeric|min:0',
                'masa_berlaku_hari' => 'required|integer|min:0',
                'is_active' => 'sometimes|boolean',
            ]);
            $rule = AturanLoyalty::first();
            if ($rule) {
                $rule->update($data);
            } else {
                $rule = AturanLoyalty::create($data);
            }
            $rule->update(['is_active' => (bool) ($data['is_active'] ?? false) && $rule->isConfigured()]);

            return response()->json(['data' => $rule->fresh()]);
        }

        $data = $this->validateResource($request, $resource);
        if ($resource === 'katalog-harga') {
            $category = KategoriProduk::findOrFail($data['kategori_id']);
            $this->assertCatalogFields($data, $category->butuh_kain_ukuran);
            if (!$category->butuh_kain_ukuran) {
                $data['jenis_kain'] = $data['model_lengan'] = $data['ukuran'] = null;
                $data['hpp_kain'] = 0;
            }
        }
        $class = $this->resourceClass($resource);

        return response()->json(['data' => $class::create($data)], 201);
    }

    public function update(Request $request, string $resource, int $id)
    {
        $model = $this->resourceClass($resource)::findOrFail($id);
        $data = $this->validateResource($request, $resource, true);
        if ($resource === 'katalog-harga') {
            $category = KategoriProduk::findOrFail($data['kategori_id'] ?? $model->kategori_id);
            $merged = array_merge($model->getAttributes(), $data);
            $this->assertCatalogFields($merged, $category->butuh_kain_ukuran);
            if (!$category->butuh_kain_ukuran) {
                $data['jenis_kain'] = $data['model_lengan'] = $data['ukuran'] = null;
                $data['hpp_kain'] = 0;
            }
        }
        $model->update($data);

        return response()->json(['data' => $model->fresh()]);
    }

    public function deactivate(string $resource, int $id)
    {
        $this->resourceClass($resource)::findOrFail($id)->update(['is_active' => false]);

        return response()->json(['message' => 'Data master dinonaktifkan.']);
    }

    public function bulkHpp(Request $request)
    {
        $data = $request->validate([
            'hpp_kain' => 'required|numeric|min:0',
            'kategori_id' => 'nullable|exists:kategori_produk,id',
            'jenis_kain' => 'nullable|string|max:80',
        ]);
        $affected = KatalogHarga::whereHas('kategori', fn ($query) => $query->where('butuh_kain_ukuran', true))
            ->when($data['kategori_id'] ?? null, fn ($query, $id) => $query->where('kategori_id', $id))
            ->when($data['jenis_kain'] ?? null, fn ($query, $fabric) => $query->where('jenis_kain', $fabric))
            ->update(['hpp_kain' => $data['hpp_kain']]);

        return response()->json(['jumlah_diperbarui' => $affected]);
    }

    public function matrix(Request $request)
    {
        $data = $request->validate([
            'kategori_id' => 'required|exists:kategori_produk,id',
            'items' => 'required|array|min:1',
            'items.*.id' => 'nullable|integer|exists:katalog_harga,id',
            'items.*.nama_paket' => 'nullable|string|max:100',
            'items.*.jenis_kain' => 'nullable|string|max:80',
            'items.*.model_lengan' => 'nullable|string|max:80',
            'items.*.ukuran' => 'nullable|string|max:10',
            'items.*.harga_jual' => 'required|numeric|min:0',
            'items.*.hpp_kain' => 'required|numeric|min:0',
        ]);
        $category = KategoriProduk::findOrFail($data['kategori_id']);
        return DB::transaction(function () use ($data, $category) {
            $saved = [];
            foreach ($data['items'] as $row) {
                $id = $row['id'] ?? null;
                unset($row['id']);
                $row['kategori_id'] = $category->id;
                if (!$category->butuh_kain_ukuran) {
                    $row['jenis_kain'] = $row['model_lengan'] = $row['ukuran'] = null;
                    $row['hpp_kain'] = 0;
                } else {
                    $this->assertCatalogFields($row, true);
                }
                $item = $id
                    ? KatalogHarga::where('kategori_id', $category->id)->findOrFail($id)
                    : new KatalogHarga();
                $item->fill($row)->save();
                $saved[] = $item;
            }

            return response()->json(['data' => $saved]);
        });
    }

    public function replaceStages(Request $request)
    {
        $data = $request->validate([
            'tahapan' => 'required|array|min:1',
            'tahapan.*.id' => 'nullable|integer|exists:master_tahapan_produksi,id',
            'tahapan.*.urutan' => 'required|integer|min:1',
            'tahapan.*.nama_tahapan' => 'required|string|max:80',
            'tahapan.*.bobot_persen' => 'required|integer|min:0|max:100',
            'tahapan.*.berlaku_maklun' => 'required|boolean',
            'tahapan.*.status_publik_label' => 'required|string|max:80',
        ]);
        if (collect($data['tahapan'])->sum('bobot_persen') !== 100) {
            throw ValidationException::withMessages(['tahapan' => 'Total bobot tahapan harus tepat 100%.']);
        }

        return DB::transaction(function () use ($data) {
            $ids = [];
            foreach ($data['tahapan'] as $row) {
                $id = $row['id'] ?? null;
                unset($row['id']);
                $stage = $id ? MasterTahapanProduksi::findOrFail($id) : new MasterTahapanProduksi();
                $stage->fill([...$row, 'is_active' => true])->save();
                $ids[] = $stage->id;
            }
            MasterTahapanProduksi::whereNotIn('id', $ids)->update(['is_active' => false]);

            return response()->json(['data' => MasterTahapanProduksi::orderBy('urutan')->get()]);
        });
    }

    private function validateResource(Request $request, string $resource, bool $partial = false): array
    {
        $r = $partial ? 'sometimes|required|' : 'required|';

        return match ($resource) {
            'kategori-produk' => $request->validate([
                'nama_kategori' => $r . 'string|max:80',
                'butuh_kain_ukuran' => $r . 'boolean',
                'is_active' => 'sometimes|boolean',
            ]),
            'katalog-harga' => $request->validate([
                'kategori_id' => $r . 'exists:kategori_produk,id',
                'nama_paket' => 'nullable|string|max:100',
                'jenis_kain' => 'nullable|string|max:80',
                'model_lengan' => 'nullable|string|max:80',
                'ukuran' => 'nullable|string|max:10',
                'harga_jual' => $r . 'numeric|min:0',
                'hpp_kain' => $r . 'numeric|min:0',
                'is_active' => 'sometimes|boolean',
            ]),
            'tarif-tambahan' => $request->validate([
                'nama_aturan' => $r . 'string|max:100',
                'tipe_aturan' => $r . 'in:melebihi_batas,pilihan_opsional',
                'batas_gratis' => $r . 'integer|min:0',
                'tarif_per_pcs' => $r . 'numeric|min:0',
                'is_active' => 'sometimes|boolean',
            ]),
            'komponen-hpp' => $request->validate([
                'nama_komponen' => $r . 'string|max:100',
                'kelompok_biaya' => $r . 'in:produksi,opex',
                'satuan_hitung' => $r . 'in:per_pcs,per_artikel,per_order,persentase_omzet',
                'nilai_biaya' => $r . 'numeric|min:0',
                'berlaku_maklun' => $r . 'boolean',
                'is_active' => 'sometimes|boolean',
            ]),
            default => abort(404, 'Jenis master data tidak dikenal.'),
        };
    }

    private function resourceClass(string $resource): string
    {
        return match ($resource) {
            'kategori-produk' => KategoriProduk::class,
            'katalog-harga' => KatalogHarga::class,
            'tarif-tambahan' => AturanTarifTambahan::class,
            'komponen-hpp' => KomponenHpp::class,
            default => abort(404, 'Jenis master data tidak dikenal.'),
        };
    }

    private function assertCatalogFields(array $data, bool $requiresGarment): void
    {
        if ($requiresGarment && (
            empty($data['jenis_kain']) || empty($data['model_lengan']) || empty($data['ukuran'])
        )) {
            throw ValidationException::withMessages([
                'jenis_kain' => 'Katalog produk yang menggunakan kain wajib memiliki kain, model lengan, dan ukuran.',
            ]);
        }
    }
}
