<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Support\Lookups;
use App\Support\SchoolResources;
use App\Support\WebUploads;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** One controller for every simple list + form screen defined in {@see SchoolResources}. */
class ResourceController extends Controller
{
    public function index(Request $request, string $resource): Response
    {
        [$def] = $this->resolve($request, $resource, 'view');

        $filters = collect($def['filters'] ?? [])->mapWithKeys(fn ($f) => [$f['key'] => (string) $request->query($f['key'], '')])->all();
        $q = trim((string) $request->query('q', ''));

        $query = $def['model']::query();

        foreach ($def['filters'] ?? [] as $filter) {
            $value = $filters[$filter['key']];

            if ($value !== '' && empty($filter['virtual'])) {
                $query->where($filter['key'], $value);
            }
        }

        if (isset($def['filterQuery'])) {
            ($def['filterQuery'])($query, $filters);
        }

        if ($q !== '' && ! empty($def['search'])) {
            $like = '%'.addcslashes($q, '%_\\').'%';
            $query->where(fn ($w) => collect($def['search'])->each(fn ($col) => $w->orWhere($col, 'like', $like)));
        }

        if (! empty($def['with'])) {
            $query->with($def['with']);
        }

        foreach ($def['order'] ?? [['id', 'desc']] as [$column, $direction]) {
            $query->orderBy($column, $direction);
        }

        $page = $query->paginate(20)->withQueryString();
        $computed = $def['computed'] ?? null;

        $rows = $page->getCollection()->map(function (Model $m) use ($computed, $def) {
            $data = $m->toArray();

            foreach ($def['fields'] as $field) {
                $key = $field['key'];

                if (($field['type'] ?? '') === 'time' && ! empty($data[$key])) {
                    $data[$key] = substr((string) $data[$key], 0, 5);
                }

                if (($field['type'] ?? '') === 'checkbox') {
                    $data[$key] = (bool) ($data[$key] ?? false);
                }

                if (self::isUpload($field)) {
                    $data[$key.'_url'] = WebUploads::url($data[$key] ?? null);
                }
            }

            return [...$data, ...($computed ? $computed($m) : [])];
        })->values();

        $sources = collect([...$def['fields'], ...$def['columns'], ...($def['filters'] ?? [])])->pluck('source')->filter()->all();

        return Inertia::render('Admin/Resource/Index', [
            'resource' => $resource,
            'schema' => Arr::only($def, ['title', 'one', 'description', 'columns', 'fields', 'filters', 'links', 'rowActions', 'group']),
            'rows' => $rows,
            'pagination' => [
                'current' => $page->currentPage(),
                'last' => $page->lastPage(),
                'total' => $page->total(),
                'prev' => $page->previousPageUrl(),
                'next' => $page->nextPageUrl(),
            ],
            'query' => ['q' => $q, ...$filters],
            'lookups' => Lookups::many($sources),
            'canManage' => in_array($request->user()->role, $def['manage'], true),
            'stats' => isset($def['stats']) ? ($def['stats'])() : [],
        ]);
    }

    public function store(Request $request, string $resource): RedirectResponse
    {
        [$def] = $this->resolve($request, $resource, 'manage');
        [$data, $virtual] = $this->validated($request, $def);

        if ($def['created_by'] ?? false) {
            $data['created_by'] = $request->user()->id;
        }

        $record = $def['model']::create([...($def['defaults'] ?? []), ...$data, ...$this->uploads($request, $def, $resource)]);

        $extra = isset($def['afterSave']) ? ($def['afterSave'])($record, $virtual, $request) : null;

        Activity::record($request->user()->id, "{$resource}.created", 'Added '.$def['one']);

        return back()->with('success', is_string($extra) && $extra !== '' ? $extra : ucfirst($def['one']).' added.');
    }

    public function update(Request $request, string $resource, int $id): RedirectResponse
    {
        [$def] = $this->resolve($request, $resource, 'manage');
        $record = $def['model']::findOrFail($id);
        [$data, $virtual] = $this->validated($request, $def, $record);

        $record->update([...$data, ...$this->uploads($request, $def, $resource, $record)]);

        $extra = isset($def['afterSave']) ? ($def['afterSave'])($record->fresh(), $virtual, $request) : null;

        Activity::record($request->user()->id, "{$resource}.updated", 'Updated '.$def['one']);

        return back()->with('success', is_string($extra) && $extra !== '' ? $extra : ucfirst($def['one']).' updated.');
    }

    public function destroy(Request $request, string $resource, int $id): RedirectResponse
    {
        [$def] = $this->resolve($request, $resource, 'manage');
        $record = $def['model']::findOrFail($id);

        if (isset($def['beforeDelete']) && ($problem = ($def['beforeDelete'])($record))) {
            return back()->with('error', $problem);
        }

        try {
            $record->delete();
        } catch (QueryException) {
            return back()->with('error', 'This '.$def['one'].' is in use and cannot be deleted.');
        }

        foreach ($def['fields'] as $field) {
            if (self::isUpload($field)) {
                WebUploads::delete($record->{$field['key']});
            }
        }

        Activity::record($request->user()->id, "{$resource}.deleted", 'Deleted '.$def['one']);

        return back()->with('success', ucfirst($def['one']).' deleted.');
    }

    /** @return array{0: array, 1: string} the definition and the role check result */
    private function resolve(Request $request, string $resource, string $ability): array
    {
        $def = SchoolResources::get($resource) ?? abort(404);

        if (! in_array($request->user()->role, $def[$ability], true)) {
            abort(403);
        }

        return [$def, $resource];
    }

    private static function isUpload(array $field): bool
    {
        return in_array($field['type'] ?? '', ['image', 'file'], true);
    }

    /**
     * Stores new uploads and handles "remove" ticks. Returns only the columns that change, so editing
     * a record without picking a new file keeps the current one.
     */
    private function uploads(Request $request, array $def, string $resource, ?Model $record = null): array
    {
        $changes = [];

        foreach ($def['fields'] as $field) {
            if (! self::isUpload($field)) {
                continue;
            }

            $key = $field['key'];

            if ($request->hasFile($key)) {
                $changes[$key] = WebUploads::store($request->file($key), $resource, $field['type'] === 'image');
            } elseif ($record && $request->boolean("remove_{$key}") && ! str_contains($field['rules'], 'required')) {
                $changes[$key] = null;
            } else {
                continue;
            }

            if ($record) {
                WebUploads::delete($record->{$key});
            }
        }

        return $changes;
    }

    /**
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    private function validated(Request $request, array $def, ?Model $record = null): array
    {
        $rules = [];
        $virtualKeys = [];

        foreach ($def['fields'] as $field) {
            if (! empty($field['virtual'])) {
                $virtualKeys[] = $field['key'];
            }

            if (self::isUpload($field)) {
                // A required file is only required when the record has none yet.
                $rule = explode('|', $record ? str_replace('required', 'nullable', $field['rules']) : $field['rules']);
                $rules[$field['key']] = $rule;

                continue;
            }

            $rule = explode('|', $field['rules']);

            if (! empty($field['unique'])) {
                $unique = Rule::unique((new $def['model'])->getTable(), $field['key'])->ignore($record?->getKey());
                if (in_array(\App\Models\Concerns\BelongsToSchool::class, class_uses_recursive($def['model']), true)) {
                    $schoolId = app(\App\Services\SchoolContext::class)->id();
                    if ($schoolId !== null) {
                        $unique->where('school_id', $schoolId);
                    }
                }
                $rule[] = $unique;
            }

            $rules[$field['key']] = $rule;
        }

        if (isset($def['extraRules'])) {
            foreach (($def['extraRules'])($request, $record?->getKey()) as $key => $extra) {
                $rules[$key] = [...($rules[$key] ?? []), ...$extra];
            }
        }

        // Multipart/FormData sends checkboxes as "true"/"false" strings; Laravel's boolean rule only
        // accepts 1/0/true/false. Normalize before validate so employee login ticks work.
        $merge = [];
        foreach ($def['fields'] as $field) {
            if (($field['type'] ?? '') !== 'checkbox' || ! $request->exists($field['key'])) {
                continue;
            }
            $merge[$field['key']] = filter_var($request->input($field['key']), FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
        }
        if ($merge !== []) {
            $request->merge($merge);
        }

        $data = $request->validate($rules);

        if (isset($def['check']) && ($errors = ($def['check'])($data, $record))) {
            throw ValidationException::withMessages($errors);
        }

        foreach ($def['fields'] as $field) {
            if (self::isUpload($field)) {
                unset($data[$field['key']]);
            }
        }

        $virtual = [];

        foreach ($virtualKeys as $key) {
            $virtual[$key] = $data[$key] ?? null;
            unset($data[$key]);
        }

        if (isset($def['prepare'])) {
            $data = ($def['prepare'])($data, $virtual, $record) ?? $data;
        }

        return [$data, $virtual];
    }
}
