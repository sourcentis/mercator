<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MassDestroyGraphRequest;
use App\Http\Requests\StoreCairnRequest;
use App\Http\Requests\UpdateCairnRequest;
use App\Models\Cartographer;
use App\Models\Graph;
use App\Services\Cairn\CairnApplicationDiagramService;
use App\Services\Cairn\CairnRelatedObjects;
use App\Services\Cairn\CairnSelection;
use App\Services\Cairn\CairnSelectionResolver;
use App\Support\ModelRegistry;
use App\Support\TrashMode;
use Gate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cairn diagrams (application view), stored in `graphs` with class = Graph::CLASS_CAIRN.
 * `content` only holds the object selection (CairnSelection): the DSL is rebuilt on every display
 * by CairnApplicationDiagramService, so it is always up to date and scoped to what the user sees.
 * `search` (Select2) and `generate` (selection -> DSL) serve the editor canvas.
 */
class CairnController extends Controller
{
    public function index(): View
    {
        abort_if(Gate::denies('graph_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $graphs = Graph::query()->cairn()
            ->select(['id', 'name', 'type', 'updated_at'])
            ->orderBy('name')
            ->get();

        return view('admin.cairn.index', compact('graphs'));
    }

    public function create(): View
    {
        abort_if(Gate::denies('graph_create'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        return $this->editView(new Graph, [], 0);
    }

    public function store(StoreCairnRequest $request): RedirectResponse
    {
        abort_if(Gate::denies('graph_create'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $graph = new Graph;
        $this->fill($graph, $request);
        $graph->class = Graph::CLASS_CAIRN;
        $graph->save();

        return redirect()->route('admin.cairn.show', $graph->id);
    }

    public function show(Graph $graph, CairnSelectionResolver $resolver): View
    {
        abort_if(Gate::denies('graph_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        $this->ensureCairn($graph);

        $selection = CairnSelection::fromContent($graph->content);
        $resolved = $resolver->resolve($selection);
        $hiddenCount = $resolver->hiddenCount($selection, $resolved);

        $objects = array_map(fn (array $item) => $item + [
            'url' => route(ModelRegistry::routeName(CairnSelection::TYPES[$item['type']]), $item['id']),
        ], $resolved);

        return view('admin.cairn.show', compact('graph', 'objects', 'hiddenCount'));
    }

    public function edit(Graph $graph, CairnSelectionResolver $resolver): View
    {
        abort_if(Gate::denies('edit-object', $graph), Response::HTTP_FORBIDDEN, '403 Forbidden');
        $this->ensureCairn($graph);

        $selection = CairnSelection::fromContent($graph->content);
        $initialSelection = $resolver->resolve($selection);

        return $this->editView($graph, $initialSelection, $resolver->hiddenCount($selection, $initialSelection));
    }

    public function update(UpdateCairnRequest $request, Graph $graph): RedirectResponse
    {
        abort_if(Gate::denies('edit-object', $graph), Response::HTTP_FORBIDDEN, '403 Forbidden');
        $this->ensureCairn($graph);

        $this->fill($graph, $request);
        $graph->save();

        return redirect()->route('admin.cairn.show', $graph->id);
    }

    public function destroy(Graph $graph): RedirectResponse
    {
        abort_if(Gate::denies('graph_delete'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        $this->ensureCairn($graph);

        $graph->delete();

        return redirect()->route('admin.cairn.index');
    }

    public function massDestroy(MassDestroyGraphRequest $request): HttpResponse
    {
        abort_if(Gate::denies('graph_delete'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        // Only Cairn diagrams: maps and BPMN cannot be deleted through this route.
        Graph::query()->cairn()->whereIn('id', $request->input('ids', []))->get()->each->delete();

        return response(null, Response::HTTP_NO_CONTENT);
    }

    /**
     * Creation form prefilled from an existing diagram (same name and type, as for maps).
     */
    public function clone(Graph $graph, CairnSelectionResolver $resolver): View
    {
        abort_if(Gate::denies('graph_create'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        $this->ensureCairn($graph);

        $selection = CairnSelection::fromContent($graph->content);
        $initialSelection = $resolver->resolve($selection);

        $copy = new Graph;
        $copy->name = $graph->name;
        $copy->type = $graph->type;

        return $this->editView($copy, $initialSelection, $resolver->hiddenCount($selection, $initialSelection));
    }

    /**
     * DSL of a saved diagram, for the index preview and the show page. Resolved by id rather
     * than by route binding so that, in trash mode, deleted diagrams can be previewed as well.
     */
    public function dsl(string $id, CairnApplicationDiagramService $service, CairnSelectionResolver $resolver): JsonResponse
    {
        abort_if(Gate::denies('graph_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        /** @var Graph $graph */
        $graph = Graph::query()
            ->when(TrashMode::active(), fn ($query) => $query->withTrashed())
            ->findOrFail($id);
        $this->ensureCairn($graph);

        $selection = CairnSelection::fromContent($graph->content);
        $hidden = $resolver->hiddenCount($selection);
        $dsl = $selection->isEmpty() ? null : $service->build($selection->items(), $graph->name);

        if ($dsl === null) {
            return response()->json(['empty' => true, 'hidden' => $hidden]);
        }

        return response()->json(['dsl' => $dsl, 'hidden' => $hidden]);
    }

    /**
     * Direct parents, children, then application flows of one object (editor "parents/children"
     * option): parents and children sorted by name, each flow followed by the object at its other
     * end. Objects the user cannot see are left out.
     */
    public function related(Request $request, CairnRelatedObjects $related, CairnSelectionResolver $resolver): JsonResponse
    {
        abort_if(Gate::denies('graph_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $found = $related->find((string) $request->string('type'), $request->integer('id'));

        $resolveGroup = fn (array $items): array => collect($resolver->resolve(CairnSelection::fromArray($items)))
            ->sortBy(fn (array $item) => mb_strtolower($item['text']))
            ->values()
            ->all();

        // Flow then its other end, flows sorted by name; the resolver drops what is hidden.
        $flows = collect($found['flows'])
            ->map(fn (array $pair) => $resolver->resolve(CairnSelection::fromArray([$pair['flow'], $pair['peer']])))
            ->filter(fn (array $pair) => count($pair) === 2)
            ->sortBy(fn (array $pair) => mb_strtolower($pair[0]['text']))
            ->flatten(1)
            ->values()
            ->all();

        return response()->json([
            ...$resolveGroup($found['parents']),
            ...$resolveGroup($found['children']),
            ...$flows,
        ]);
    }

    public function search(Request $request): JsonResponse
    {
        abort_if(Gate::denies('graph_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $modelClass = CairnSelection::TYPES[(string) $request->string('type')] ?? null;

        if ($modelClass === null) {
            return response()->json([]);
        }

        $term = mb_strtolower(trim((string) $request->string('search')));
        $driver = DB::connection()->getDriverName();

        $results = Cartographer::scopedQueryByClass($modelClass)
            ->select(['id', 'name'])
            ->when($term !== '', function ($query) use ($term, $driver) {
                $sql = 'LOWER(name) LIKE ?';
                if ($driver === 'sqlite') {
                    $sql .= " ESCAPE '\\'";
                }
                $query->whereRaw($sql, ['%'.$this->escapeLike($term).'%']);
            })
            ->orderByRaw('LOWER(name)')
            ->limit(50)
            ->get();

        return response()->json(
            $results->map(fn ($item) => ['id' => $item->getAttribute('id'), 'text' => $item->getAttribute('name')])->values()
        );
    }

    public function generate(Request $request, CairnApplicationDiagramService $service): JsonResponse
    {
        abort_if(Gate::denies('graph_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $validated = $request->validate([
            'selection' => ['array', 'max:'.CairnSelection::MAX_ITEMS],
            'selection.*.type' => ['required_with:selection', 'string', 'in:'.implode(',', array_keys(CairnSelection::TYPES))],
            'selection.*.id' => ['required_with:selection', 'integer'],
            'title' => ['nullable', 'string', 'max:255'],
        ]);

        $dsl = $service->build($validated['selection'] ?? [], $validated['title'] ?? null);

        if ($dsl === null) {
            return response()->json(['empty' => true]);
        }

        return response()->json(['dsl' => $dsl]);
    }

    private function ensureCairn(Graph $graph): void
    {
        abort_if((int) $graph->class !== Graph::CLASS_CAIRN, Response::HTTP_NOT_FOUND, '404 Not Found');
    }

    private function fill(Graph $graph, StoreCairnRequest $request): void
    {
        $graph->name = (string) $request->validated('name');
        $graph->type = $request->validated('type');
        $graph->content = CairnSelection::fromArray($request->validated('selection'))->toContent();
    }

    /**
     * Form used by create, edit and clone: a graph that does not exist yet is posted to store.
     *
     * @param  list<array{type: string, id: int, text: string, typeLabel: string}>  $initialSelection
     */
    private function editView(Graph $graph, array $initialSelection, int $hiddenCount): View
    {
        // Back from a validation error: show the selection that was posted, not the saved one.
        $old = request()->old('selection_json');
        if (is_string($old) && $old !== '') {
            $posted = json_decode($old, true);
            $selection = CairnSelection::fromArray(is_array($posted) ? $posted : []);
            $resolver = app(CairnSelectionResolver::class);
            $initialSelection = $resolver->resolve($selection);
            $hiddenCount = $resolver->hiddenCount($selection, $initialSelection);
        }

        $type_list = Graph::query()->cairn()
            ->select('type')
            ->whereNotNull('type')
            ->distinct()
            ->orderBy('type')
            ->pluck('type');

        return view('admin.cairn.edit', compact('graph', 'type_list', 'initialSelection', 'hiddenCount'));
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['=', '%', '_'], ['==', '=%', '=_'], $value);
    }
}
