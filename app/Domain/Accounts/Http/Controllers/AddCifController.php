<?php

declare(strict_types=1);

namespace App\Domain\Accounts\Http\Controllers;

use App\Domain\CIFs\Contracts\CifServiceInterface;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class AddCifController extends Controller
{
    public function __construct(
        private readonly CifServiceInterface $cifs,
    ) {}


    public function __invoke(): View
    {
        return view('app.accounts.accounts.add-cif', [
            'cifs' => $this->cifs->allCifs(),
        ]);
    }
}
