<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MassDestroyGraphRequest;
use App\Models\Graph;
use Gate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\Response;

class GraphController extends Controller
{
    private function getBackgrounds(): array
    {
        $dir = public_path('images/backgrounds');

        if (! File::isDirectory($dir)) {
            return [];
        }

        return collect(File::files($dir))
            ->filter(fn ($file) => in_array(strtolower($file->getExtension()), ['png', 'jpg', 'jpeg', 'svg', 'webp']))
            ->map(fn ($file) => asset('images/backgrounds/'.$file->getFilename()))
            ->values()
            ->all();
    }

    public function index()
    {
        abort_if(Gate::denies('graph_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $graphs = Graph::query()->orderBy('name')->where('class', '=', 1)->get();

        [$nodes, $edges] = app('App\Http\Controllers\Admin\ExplorerController')->getData();

        return view('admin.graphs.index', compact('graphs', 'nodes'));
    }

    public function create()
    {
        abort_if(Gate::denies('graph_create'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        // get nodes and edges from the explorer
        [$nodes, $edges] = app('App\Http\Controllers\Admin\ExplorerController')->getData();

        // Get types
        $type_list = Graph::query()->select('type')
            ->whereNotNull('type')
            ->where('class', '=', 1)
            ->distinct()
            ->orderBy('type')->pluck('type');

        $backgrounds = $this->getBackgrounds();

        return view(
            'admin.graphs.edit',
            compact('type_list', 'nodes', 'edges', 'backgrounds')
        )
            ->with('id', '-1')
            ->with('type', '')
            ->with('name', '')
            ->with('content', '<GraphDataModel></GraphDataModel>');
    }

    public function clone(Request $request)
    {
        abort_if(Gate::denies('graph_create'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        // Get graph
        $graph = Graph::query()->find($request->id);

        // Graph not found
        abort_if($graph === null, Response::HTTP_NOT_FOUND, '404 Not Found');

        // get nodes and edges from the explorer
        [$nodes, $edges] = app('App\Http\Controllers\Admin\ExplorerController')->getData();

        // Get types
        $type_list = Graph::select('type')
            ->whereNotNull('type')
            ->where('class', '=', 1)
            ->distinct()
            ->orderBy('type')
            ->pluck('type');

        $backgrounds = $this->getBackgrounds();

        return view(
            'admin.graphs.edit',
            compact('type_list', 'nodes', 'edges', 'backgrounds')
        )
            ->with('id', '-1')
            ->with('name', $graph->name)
            ->with('type', $graph->type)
            ->with('content', $graph->content);
    }

    public function store(Request $request)
    {
        abort_if(Gate::denies('graph_create'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        Graph::query()->create($request->all());

        return redirect()->route('admin.graphs.index');
    }

    public function edit(Graph $graph)
    {
        abort_if(Gate::denies('edit-object', $graph), Response::HTTP_FORBIDDEN, '403 Forbidden');

        // Get types
        $type_list = Graph::query()->select('type')
            ->whereNotNull('type')
            ->where('class', '=', 1)
            ->distinct()
            ->orderBy('type')
            ->pluck('type');

        // get nodes and edges from the explorer
        [$nodes, $edges] = app('App\Http\Controllers\Admin\ExplorerController')->getData();

        $backgrounds = $this->getBackgrounds();

        // return
        return view(
            'admin.graphs.edit',
            compact('type_list', 'nodes', 'edges', 'backgrounds')
        )
            ->with('id', $graph->id)
            ->with('name', $graph->name)
            ->with('type', $graph->type)
            ->with('content', $graph->content);
    }

    public function update(Request $request)
    {
        if ($request->id == '-1') {
            abort_if(Gate::denies('graph_edit'), Response::HTTP_FORBIDDEN, '403 Forbidden');
            $graph = Graph::query()->create($request->all());
        } else {
            $graph = Graph::query()->findOrFail($request->id);
            abort_if(Gate::denies('edit-object', $graph), Response::HTTP_FORBIDDEN, '403 Forbidden');
            $graph->update($request->all());
        }
        $graph->class = 1;
        $graph->save();

        return redirect()->route('admin.graphs.index');
    }

    public function show(Graph $graph)
    {
        abort_if(Gate::denies('graph_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        // Links to a Graph (show-link, global search, audit log) all lead here, whatever its
        // class: send BPMN and Cairn diagrams to their own page.
        if ($graph->class === 2) {
            return redirect()->route('admin.bpmn.show', $graph->id);
        }
        if ($graph->class === Graph::CLASS_CAIRN) {
            return redirect()->route('admin.cairn.show', $graph->id);
        }

        abort_if($graph->class !== 1, Response::HTTP_NOT_ACCEPTABLE, '406 Not a graph');

        // get nodes and edges from the explorer
        [$nodes, $edges] = app('App\Http\Controllers\Admin\ExplorerController')->getData();

        return view('admin.graphs.show', compact('graph', 'nodes'));
    }

    public function destroy(Graph $graph)
    {
        abort_if(Gate::denies('graph_delete'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        // Only maps: BPMN and Cairn diagrams are deleted from their own screens.
        abort_if((int) $graph->class !== 1, Response::HTTP_NOT_FOUND);

        $graph->delete();

        return redirect()->route('admin.graphs.index');
    }

    public function massDestroy(MassDestroyGraphRequest $request)
    {
        // Only maps: BPMN and Cairn diagrams cannot be deleted through this route.
        Graph::query()->where('class', '=', 1)->whereIn('id', $request->input('ids', []))->get()->each->delete();

        return response(null, Response::HTTP_NO_CONTENT);
    }
}
