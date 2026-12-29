<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveCmdbCustomListRequest;
use App\Models\CmdbCustomList;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

class CmdbCustomListController extends Controller
{
    public function index(): View
    {
        return view('cmdb.lists.index', ['lists' => CmdbCustomList::orderBy('name')->paginate(20)]);
    }

    public function create(): View
    {
        return view('cmdb.lists.edit', ['list' => new CmdbCustomList]);
    }

    public function edit(int $list): View
    {
        return view('cmdb.lists.edit', ['list' => CmdbCustomList::findOrFail($list)]);
    }

    public function store(SaveCmdbCustomListRequest $request): RedirectResponse
    {
        return $this->save($request, new CmdbCustomList);
    }

    public function update(SaveCmdbCustomListRequest $request, int $list): RedirectResponse
    {
        return $this->save($request, CmdbCustomList::findOrFail($list));
    }

    private function save(SaveCmdbCustomListRequest $request, CmdbCustomList $list): RedirectResponse
    {
        $list->fill($request->safe()->only(['name', 'description', 'values']));
        if (! $list->save()) {
            throw ValidationException::withMessages($list->getErrors()->toArray());
        }

        return redirect()->route('cmdb.lists.index')->with('success', trans('cmdb.saved'));
    }

    public function destroy(int $list): RedirectResponse
    {
        $list = CmdbCustomList::findOrFail($list);
        if ($list->isInUse()) {
            return back()->with('error', trans('cmdb.list_in_use'));
        }
        $list->delete();

        return redirect()->route('cmdb.lists.index')->with('success', trans('cmdb.saved'));
    }
}
