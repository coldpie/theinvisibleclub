<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\YearPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class YearPageController extends Controller
{
    public function edit(int $year): View
    {
        return view('year-pages.edit', ['page' => YearPage::firstOrNew(['year' => $year])]);
    }

    public function update(Request $request, int $year): RedirectResponse
    {
        $fields = $request->validate([
            'intro' => ['nullable', 'string', 'max:50000'],
            'outro' => ['nullable', 'string', 'max:50000'],
            'legend_link' => ['nullable', 'url:http,https', 'max:2000'],
        ]);

        YearPage::updateOrCreate(['year' => $year], $fields);

        return redirect()->route('years.show', $year)->with('status', 'Saved.');
    }
}
