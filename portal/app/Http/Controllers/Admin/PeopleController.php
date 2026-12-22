<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Person;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Executive committee, speakers and guests of honour, with photos. */
class PeopleController extends Controller
{
    private function rules(): array
    {
        return [
            'group' => ['required', Rule::in(array_keys(Person::GROUPS))],
            'name' => ['required', 'string', 'max:190'],
            'role_title' => ['nullable', 'string', 'max:190'],
            'organization' => ['nullable', 'string', 'max:190'],
            'bio' => ['nullable', 'string', 'max:30000'],
            'event_id' => ['nullable', 'exists:events,id'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_visible' => ['boolean'],
            'photo' => ['nullable', 'image', 'max:15360'],
        ];
    }

    public function index(Request $request)
    {
        $group = array_key_exists((string) $request->query('group'), Person::GROUPS) ? $request->query('group') : 'executive';

        return view('admin.people.index', [
            'group' => $group,
            'people' => Person::with('photo')->where('group', $group)->orderBy('sort_order')->get(),
            'events' => Event::orderByDesc('starts_at')->get(['id', 'title']),
        ]);
    }

    public function store(Request $request)
    {
        $request->merge(['is_visible' => $request->boolean('is_visible', true)]);
        $data = $request->validate($this->rules());
        $person = new Person(collect($data)->except('photo')->all());
        $person->slug = Str::slug($person->name);
        $this->photo($request, $person);
        $person->save();
        AuditLogger::record('person.created', $person, ['name' => $person->name]);

        return redirect()->route('admin.people.index', ['group' => $person->group])->with('success', $person->name.' added.');
    }

    public function edit(Person $person)
    {
        return view('admin.people.edit', ['person' => $person->load('photo'), 'events' => Event::orderByDesc('starts_at')->get(['id', 'title'])]);
    }

    public function update(Request $request, Person $person)
    {
        $request->merge(['is_visible' => $request->boolean('is_visible')]);
        $data = $request->validate($this->rules());
        $person->fill(collect($data)->except('photo')->all());
        $person->slug = Str::slug($person->name);
        $this->photo($request, $person);
        $person->save();
        AuditLogger::record('person.updated', $person, ['name' => $person->name]);

        return redirect()->route('admin.people.index', ['group' => $person->group])->with('success', 'Saved.');
    }

    public function destroy(Person $person)
    {
        AuditLogger::record('person.deleted', $person, ['name' => $person->name]);
        $person->delete();

        return back()->with('success', 'Removed.');
    }

    private function photo(Request $request, Person $person): void
    {
        if ($file = $request->file('photo')) {
            $person->photo_media_id = MediaController::storeImage($file, $person->name, $request->user()->id)->id;
        }
    }
}
