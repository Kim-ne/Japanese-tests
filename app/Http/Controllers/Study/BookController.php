<?php

namespace App\Http\Controllers\Study;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Services\Contracts\BookServiceInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class BookController extends Controller
{
    public function __construct(private BookServiceInterface $study) {}

    public function show(Request $request, Book $book): View
    {
        return view('study.book', ['book' => $this->study->book($book->id, $request->user()?->id)]);
    }
}
