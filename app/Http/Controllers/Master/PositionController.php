<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Division;
use App\Models\Position;
use Illuminate\Http\Request;

class PositionController extends Controller
{
    public const ALLOWED_PER_PAGE = [10, 25, 50, 100];
    public const DEFAULT_PER_PAGE = 10;

    public function index(Request $request)
    {
        $perPage = (int) $request->query('per_page', self::DEFAULT_PER_PAGE);
        if (!in_array($perPage, self::ALLOWED_PER_PAGE, true)) {
            $perPage = self::DEFAULT_PER_PAGE;
        }

        $query = Position::with('division')->latest();
        $positions = (clone $query)
            ->paginate($perPage)
            ->withQueryString();

        if ($positions->lastPage() > 0 && $positions->currentPage() > $positions->lastPage()) {
            $positions = (clone $query)
                ->paginate($perPage, ['*'], 'page', $positions->lastPage())
                ->withQueryString();
        }

        $allowedPerPage = self::ALLOWED_PER_PAGE;

        return view('master.positions.index', compact('positions', 'perPage', 'allowedPerPage'));
    }

    public function create()
    {
        $divisions = Division::orderBy('name')->get();

        return view('master.positions.create', compact('divisions'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'division_id' => 'required|exists:divisions,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        Position::create($validated);

        return redirect()
            ->route('positions.index')
            ->with('success', 'Position berhasil ditambahkan.');
    }

    public function show(Position $position)
    {
        $position->load('division');

        return view('master.positions.show', compact('position'));
    }

    public function edit(Position $position)
    {
        $divisions = Division::orderBy('name')->get();

        return view('master.positions.edit', compact('position', 'divisions'));
    }

    public function update(Request $request, Position $position)
    {
        $validated = $request->validate([
            'division_id' => 'required|exists:divisions,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        $position->update($validated);

        return redirect()
            ->route('positions.index')
            ->with('success', 'Position berhasil diperbarui.');
    }

    public function destroy(Position $position)
    {
        $position->delete();

        return redirect()
            ->route('positions.index')
            ->with('success', 'Position berhasil dihapus.');
    }
}