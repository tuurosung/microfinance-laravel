<?php

declare(strict_types=1);

namespace App\Domain\CIFs\Http\Controllers;

use App\Domain\CIFs\Contracts\CifServiceInterface;
use App\Domain\CIFs\Enums\SexEnum;
use App\Domain\CIFs\Enums\TitleEnum;
use App\Domain\CIFs\Http\Requests\StoreCifRequest;
use App\Domain\CIFs\Models\Cif;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class CifController extends Controller
{
    public function __construct(
        private readonly CifServiceInterface $cifs,
    ) {}


    public function index(): View
    {
        return view('app.cif.index', [
            'cifs' => $this->cifs->allCifs(),
        ]);
    }


    public function create(): View
    {
        return view('app.cif.create', [
            'sexOptions' => SexEnum::options(),
            'titleOptions' => TitleEnum::options(),
        ]);
    }


    public function store(StoreCifRequest $request): RedirectResponse
    {
        $cifId = $this->cifs->createNew($request->toData());

        return redirect()->back()->with('success', "Customer File created successfully. {$cifId}");
    }


    public function show(Cif $cif): View
    {
        return view('app.cif.show', [
            'cif' => $cif,
            'kyc' => $cif->kyc,
        ]);
    }
}
