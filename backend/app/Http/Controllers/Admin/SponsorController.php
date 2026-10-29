<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SponsorRequest;
use App\Repositories\SponsorRepository;
use App\Services\FileService;
use App\Services\SponsorEventService;

class SponsorController extends Controller
{
    public function __construct(
        private SponsorRepository $sponsorRepository,
        private FileService $fileService,
        private SponsorEventService $sponsorEvents,
    ) {}

    public function index()
    {
        $sponsors = $this->sponsorRepository->allSorted(
            ['name', 'tier', 'contact_person', 'year', 'is_active'],
            'name',
            'asc',
        );

        return view('sponsors.index', compact('sponsors'));
    }

    public function create()
    {
        return view('sponsors.create', ['eventOptions' => $this->sponsorEvents->eventOptions()]);
    }

    public function store(SponsorRequest $request)
    {
        $data = $request->validated();
        $assignments = $data['event_assignments'] ?? null;
        unset($data['event_assignments']);
        $data['created_by'] = auth()->id();

        if ($request->hasFile('logo')) {
            $data['logo'] = $this->fileService->upload($request->file('logo'), 'sponsors');
        }

        $sponsor = $this->sponsorRepository->create($data);
        if ($assignments !== null) $this->sponsorEvents->sync($sponsor, $assignments);

        return redirect()->route('admin.sponsors.index')->with('success', 'Sponsor berhasil ditambahkan');
    }

    public function edit(int $id)
    {
        $sponsor = $this->sponsorRepository->findById($id);

        $sponsor->load('events.category');
        return view('sponsors.edit', ['sponsor' => $sponsor, 'eventOptions' => $this->sponsorEvents->eventOptions()]);
    }

    public function update(int $id, SponsorRequest $request)
    {
        $sponsor = $this->sponsorRepository->findById($id);
        $data = $request->validated();
        $assignments = $data['event_assignments'] ?? null;
        unset($data['event_assignments']);

        if ($request->hasFile('logo')) {
            $data['logo'] = $this->fileService->uploadOrReplace(
                $sponsor->logo,
                $request->file('logo'),
                'sponsors',
            );
        }

        $this->sponsorRepository->update($sponsor, $data);
        if ($assignments !== null) $this->sponsorEvents->sync($sponsor, $assignments);

        return redirect()->route('admin.sponsors.index')->with('success', 'Sponsor berhasil diupdate');
    }

    public function destroy(int $id)
    {
        $sponsor = $this->sponsorRepository->findById($id);

        if (\App\Models\SponsorContribution::where('sponsor_id',$sponsor->id)->exists()) return back()->with('error','Sponsor memiliki riwayat kontribusi poin. Nonaktifkan sponsor untuk menyembunyikannya.');
        $this->fileService->delete($sponsor->logo);

        $this->sponsorRepository->delete($sponsor);

        return redirect()->route('admin.sponsors.index')->with('success', 'Sponsor berhasil dihapus');
    }
}
