<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BidangIlmuRequest;
use App\Http\Requests\Admin\JenisPublikasiRequest;
use App\Http\Requests\Admin\PenerbitJurnalRequest;
use App\Models\BidangIlmu;
use App\Models\JenisPublikasi;
use App\Models\PenerbitJurnal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DataMasterController extends Controller
{
    public function index(Request $request): Response
    {
        $availableTabs = ['jenis-publikasi', 'bidang-ilmu', 'penerbit-jurnal'];
        $tab = $request->query('tab', 'jenis-publikasi');

        if (! in_array($tab, $availableTabs, true)) {
            $tab = 'jenis-publikasi';
        }

        return Inertia::render('Admin/DataMaster/Index', [
            'activeTab' => $tab,
            'bidangIlmus' => BidangIlmu::query()
                ->withCount('publikasis')
                ->orderBy('nama_bidang')
                ->get(),
            'jenisPublikasis' => JenisPublikasi::query()
                ->withCount('publikasis')
                ->orderBy('nama_jenis')
                ->get(),
            'penerbitJurnals' => PenerbitJurnal::query()
                ->withCount('publikasis')
                ->orderBy('nama_jurnal')
                ->get(),
        ]);
    }

    public function storeBidangIlmu(BidangIlmuRequest $request): RedirectResponse
    {
        BidangIlmu::create($request->validated());

        return back()->with('success', 'Bidang ilmu berhasil ditambahkan.');
    }

    public function updateBidangIlmu(BidangIlmuRequest $request, BidangIlmu $bidangIlmu): RedirectResponse
    {
        $bidangIlmu->update($request->validated());

        return back()->with('success', 'Bidang ilmu berhasil diperbarui.');
    }

    public function destroyBidangIlmu(BidangIlmu $bidangIlmu): RedirectResponse
    {
        if ($bidangIlmu->publikasis()->exists()) {
            return back()->with('error', 'Bidang ilmu tidak dapat dihapus karena masih digunakan oleh publikasi.');
        }

        $bidangIlmu->delete();

        return back()->with('success', 'Bidang ilmu berhasil dihapus.');
    }

    public function storeJenisPublikasi(JenisPublikasiRequest $request): RedirectResponse
    {
        JenisPublikasi::create($request->validated());

        return back()->with('success', 'Jenis publikasi berhasil ditambahkan.');
    }

    public function updateJenisPublikasi(JenisPublikasiRequest $request, JenisPublikasi $jenisPublikasi): RedirectResponse
    {
        $jenisPublikasi->update($request->validated());

        return back()->with('success', 'Jenis publikasi berhasil diperbarui.');
    }

    public function destroyJenisPublikasi(JenisPublikasi $jenisPublikasi): RedirectResponse
    {
        if ($jenisPublikasi->publikasis()->exists()) {
            return back()->with('error', 'Jenis publikasi tidak dapat dihapus karena masih digunakan oleh publikasi.');
        }

        $jenisPublikasi->delete();

        return back()->with('success', 'Jenis publikasi berhasil dihapus.');
    }

    public function storePenerbitJurnal(PenerbitJurnalRequest $request): RedirectResponse
    {
        PenerbitJurnal::create($request->validated());

        return back()->with('success', 'Penerbit jurnal berhasil ditambahkan.');
    }

    public function updatePenerbitJurnal(PenerbitJurnalRequest $request, PenerbitJurnal $penerbitJurnal): RedirectResponse
    {
        $penerbitJurnal->update($request->validated());

        return back()->with('success', 'Penerbit jurnal berhasil diperbarui.');
    }

    public function destroyPenerbitJurnal(PenerbitJurnal $penerbitJurnal): RedirectResponse
    {
        if ($penerbitJurnal->publikasis()->exists()) {
            return back()->with('error', 'Penerbit jurnal tidak dapat dihapus karena masih digunakan oleh publikasi.');
        }

        $penerbitJurnal->delete();

        return back()->with('success', 'Penerbit jurnal berhasil dihapus.');
    }
}
