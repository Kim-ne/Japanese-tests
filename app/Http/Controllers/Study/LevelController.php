<?php

namespace App\Http\Controllers\Study;

use App\Http\Controllers\Controller;
use App\Models\Level;
use App\Services\Contracts\LevelServiceInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class LevelController extends Controller
{
    public function __construct(private LevelServiceInterface $study) {}

    public function index(Request $request): View
    {
        return view('study.levels', ['levels' => $this->study->levels($request->user()?->id)]);
    }

    public function show(Request $request, Level $level): View
    {
        return view('study.level', ['level' => $this->study->level($level->id, $request->user()?->id)]);
    }
}
