<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MassDestroyPhysicalLinkRequest;
use App\Http\Requests\StorePhysicalLinkRequest;
use App\Http\Requests\UpdatePhysicalLinkRequest;
use App\Models\Cartographer;
use App\Models\LogicalServer;
use App\Models\NetworkSwitch;
use App\Models\Peripheral;
use App\Models\Phone;
use App\Models\PhysicalLink;
use App\Models\PhysicalRouter;
use App\Models\PhysicalSecurityDevice;
use App\Models\PhysicalServer;
use App\Models\PhysicalSwitch;
use App\Models\Router;
use App\Models\StorageDevice;
use App\Models\WifiTerminal;
use App\Models\Workstation;
use Gate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class PhysicalLinkController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $allowedIds = Gate::allows('physical_link_access') ? null : Cartographer::allowedIdsFor($user, PhysicalLink::class);
        if ($allowedIds !== null && empty($allowedIds)) {
            abort(Response::HTTP_FORBIDDEN, '403 Forbidden');
        }

        // TODO: optimise loading of related objects
        $physicalLinks = PhysicalLink::query()
            ->when(request('search'), function ($q, $search) {
                $q->where(function ($q) use ($search) {
                    foreach (PhysicalLink::$searchable as $field) {
                        $q->orWhereRaw('LOWER('.$field.') LIKE ?', ['%'.mb_strtolower($search).'%']);
                    }
                    $nameRelations = [
                        'peripheralSrc', 'phoneSrc', 'physicalRouterSrc', 'physicalSecurityDeviceSrc',
                        'physicalServerSrc', 'physicalSwitchSrc', 'storageDeviceSrc', 'wifiTerminalSrc',
                        'workstationSrc', 'routerSrc', 'networkSwitchSrc', 'logicalServerSrc',
                        'peripheralDest', 'phoneDest', 'physicalRouterDest', 'physicalSecurityDeviceDest',
                        'physicalServerDest', 'physicalSwitchDest', 'storageDeviceDest', 'wifiTerminalDest',
                        'workstationDest', 'routerDest', 'networkSwitchDest', 'logicalServerDest',
                    ];
                    foreach ($nameRelations as $relation) {
                        $q->orWhereHas($relation, fn ($r) => $r->whereRaw('LOWER(name) LIKE ?', ['%'.mb_strtolower($search).'%']));
                    }
                });
            })
            ->orderBy('id')
            ->with(['owner:id,name', 'responsibleEntity:id,name'])
            ->when($allowedIds !== null, fn ($q) => $q->whereIn('id', $allowedIds))->paginate($this->resolvePerPage());

        return view('admin.physical-links.index',
            compact('physicalLinks'));
    }

    public function create()
    {
        abort_if(Gate::denies('physical_link_create'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        // Types
        $types = PhysicalLink::query()->distinct('type')->orderBy('type')->pluck('type');
        $attributes_list = $this->getAttributes();

        // physical devices
        $peripherals = Peripheral::All()->sortBy('name')->pluck('name', 'id');
        $phones = Phone::All()->sortBy('name')->pluck('name', 'id');
        $physicalRouters = PhysicalRouter::All()->sortBy('name')->pluck('name', 'id');
        $physicalSecurityDevices = PhysicalSecurityDevice::All()->sortBy('name')->pluck('name', 'id');
        $physicalServers = PhysicalServer::All()->sortBy('name')->pluck('name', 'id');
        $physicalSwitches = PhysicalSwitch::All()->sortBy('name')->pluck('name', 'id');
        $storageDevices = StorageDevice::All()->sortBy('name')->pluck('name', 'id');
        $wifiTerminals = WifiTerminal::All()->sortBy('name')->pluck('name', 'id');
        $workstations = Workstation::All()->sortBy('name')->pluck('name', 'id');

        // logical devices
        $routers = Router::All()->sortBy('name')->pluck('name', 'id');
        $networkSwitches = NetworkSwitch::All()->sortBy('name')->pluck('name', 'id');
        $logicalServers = LogicalServer::All()->sortBy('name')->pluck('name', 'id');

        $devices = Collection::make();
        foreach ($peripherals as $key => $value) {
            $devices->put(Peripheral::$prefix.$key, $value);
        }
        foreach ($phones as $key => $value) {
            $devices->put(Phone::$prefix.$key, $value);
        }
        foreach ($physicalRouters as $key => $value) {
            $devices->put(PhysicalRouter::$prefix.$key, $value);
        }
        foreach ($physicalSecurityDevices as $key => $value) {
            $devices->put(PhysicalSecurityDevice::$prefix.$key, $value);
        }
        foreach ($physicalServers as $key => $value) {
            $devices->put(PhysicalServer::$prefix.$key, $value);
        }
        foreach ($physicalSwitches as $key => $value) {
            $devices->put(PhysicalSwitch::$prefix.$key, $value);
        }
        foreach ($storageDevices as $key => $value) {
            $devices->put(StorageDevice::$prefix.$key, $value);
        }
        foreach ($wifiTerminals as $key => $value) {
            $devices->put(WifiTerminal::$prefix.$key, $value);
        }
        foreach ($workstations as $key => $value) {
            $devices->put(Workstation::$prefix.$key, $value);
        }

        foreach ($routers as $key => $value) {
            $devices->put(Router::$prefix.$key, $value);
        }
        foreach ($networkSwitches as $key => $value) {
            $devices->put(NetworkSwitch::$prefix.$key, $value);
        }
        foreach ($logicalServers as $key => $value) {
            $devices->put(LogicalServer::$prefix.$key, $value);
        }

        return view('admin.physical-links.create', compact('devices', 'types', 'attributes_list'));
    }

    public function store(StorePhysicalLinkRequest $request)
    {
        $link = new PhysicalLink;

        // Save type and color
        $link->color = $request->color;
        $link->type = $request->type;
        $link->attributes = implode(' ', $request->get('attributes') !== null ? $request->get('attributes') : []);
        $link->description = $request->description;

        // Source device
        if (str_starts_with($request->src_id, Peripheral::$prefix)) {
            $link->peripheral_src_id = intval(substr($request->src_id, strlen(Peripheral::$prefix)));
        } elseif (str_starts_with($request->src_id, Phone::$prefix)) {
            $link->phone_src_id = intval(substr($request->src_id, strlen(Phone::$prefix)));
        } elseif (str_starts_with($request->src_id, PhysicalRouter::$prefix)) {
            $link->physical_router_src_id = intval(substr($request->src_id, strlen(PhysicalRouter::$prefix)));
        } elseif (str_starts_with($request->src_id, PhysicalSecurityDevice::$prefix)) {
            $link->physical_security_device_src_id = intval(substr($request->src_id, strlen(PhysicalSecurityDevice::$prefix)));
        } elseif (str_starts_with($request->src_id, PhysicalServer::$prefix)) {
            $link->physical_server_src_id = intval(substr($request->src_id, strlen(PhysicalServer::$prefix)));
        } elseif (str_starts_with($request->src_id, PhysicalSwitch::$prefix)) {
            $link->physical_switch_src_id = intval(substr($request->src_id, strlen(PhysicalSwitch::$prefix)));
        } elseif (str_starts_with($request->src_id, StorageDevice::$prefix)) {
            $link->storage_device_src_id = intval(substr($request->src_id, strlen(StorageDevice::$prefix)));
        } elseif (str_starts_with($request->src_id, WifiTerminal::$prefix)) {
            $link->wifi_terminal_src_id = intval(substr($request->src_id, strlen(WifiTerminal::$prefix)));
        } elseif (str_starts_with($request->src_id, Workstation::$prefix)) {
            $link->workstation_src_id = intval(substr($request->src_id, strlen(Workstation::$prefix)));
        } elseif (str_starts_with($request->src_id, Router::$prefix)) {
            $link->router_src_id = intval(substr($request->src_id, strlen(Router::$prefix)));
        } elseif (str_starts_with($request->src_id, NetworkSwitch::$prefix)) {
            $link->network_switch_src_id = intval(substr($request->src_id, strlen(NetworkSwitch::$prefix)));
        } elseif (str_starts_with($request->src_id, LogicalServer::$prefix)) {
            $link->logical_server_src_id = intval(substr($request->src_id, strlen(LogicalServer::$prefix)));
        }

        // Dest device
        if (str_starts_with($request->dest_id, Peripheral::$prefix)) {
            $link->peripheral_dest_id = intval(substr($request->dest_id, strlen(Peripheral::$prefix)));
        } elseif (str_starts_with($request->dest_id, Phone::$prefix)) {
            $link->phone_dest_id = intval(substr($request->dest_id, strlen(Phone::$prefix)));
        } elseif (str_starts_with($request->dest_id, PhysicalRouter::$prefix)) {
            $link->physical_router_dest_id = intval(substr($request->dest_id, strlen(PhysicalRouter::$prefix)));
        } elseif (str_starts_with($request->dest_id, PhysicalSecurityDevice::$prefix)) {
            $link->physical_security_device_dest_id = intval(substr($request->dest_id, strlen(PhysicalSecurityDevice::$prefix)));
        } elseif (str_starts_with($request->dest_id, PhysicalServer::$prefix)) {
            $link->physical_server_dest_id = intval(substr($request->dest_id, strlen(PhysicalServer::$prefix)));
        } elseif (str_starts_with($request->dest_id, PhysicalSwitch::$prefix)) {
            $link->physical_switch_dest_id = intval(substr($request->dest_id, strlen(PhysicalSwitch::$prefix)));
        } elseif (str_starts_with($request->dest_id, StorageDevice::$prefix)) {
            $link->storage_device_dest_id = intval(substr($request->dest_id, strlen(StorageDevice::$prefix)));
        } elseif (str_starts_with($request->dest_id, WifiTerminal::$prefix)) {
            $link->wifi_terminal_dest_id = intval(substr($request->dest_id, strlen(WifiTerminal::$prefix)));
        } elseif (str_starts_with($request->dest_id, Workstation::$prefix)) {
            $link->workstation_dest_id = intval(substr($request->dest_id, strlen(Workstation::$prefix)));
        } elseif (str_starts_with($request->dest_id, Router::$prefix)) {
            $link->router_dest_id = intval(substr($request->dest_id, strlen(Router::$prefix)));
        } elseif (str_starts_with($request->dest_id, NetworkSwitch::$prefix)) {
            $link->network_switch_dest_id = intval(substr($request->dest_id, strlen(NetworkSwitch::$prefix)));
        } elseif (str_starts_with($request->dest_id, LogicalServer::$prefix)) {
            $link->logical_server_dest_id = intval(substr($request->dest_id, strlen(LogicalServer::$prefix)));
        }

        // Ports
        $link->src_port = $request->src_port;
        $link->dest_port = $request->dest_port;

        // Empty validator
        $validator = Validator::make($request->all(), []);

        // Validate
        $validator->after(function ($validator) use ($link): void {
            if (($link->src_port !== null) && (DB::table('physical_links')
                ->where('id', '!=', $link->id)
                ->where('src_port', $link->src_port)
                ->where('peripheral_src_id', $link->peripheral_src_id)
                ->where('phone_src_id', $link->phone_src_id)
                ->where('physical_router_src_id', $link->physical_router_src_id)
                ->where('physical_security_device_src_id', $link->physical_security_device_src_id)
                ->where('physical_server_src_id', $link->physical_server_src_id)
                ->where('physical_switch_src_id', $link->physical_switch_src_id)
                ->where('storage_device_src_id', $link->storage_device_src_id)
                ->where('wifi_terminal_src_id', $link->wifi_terminal_src_id)
                ->where('workstation_src_id', $link->workstation_src_id)
                ->where('logical_server_src_id', $link->logical_server_src_id)
                ->where('network_switch_src_id', $link->network_switch_src_id)
                ->where('router_src_id', $link->router_src_id)
                ->whereNull('deleted_at')
                ->exists())) {
                $validator->errors()->add('src_port', 'Source port already used !');
            }
            if (($link->dest_port !== null) && (DB::table('physical_links')
                ->where('id', '!=', $link->id)
                ->where('src_port', $link->dest_port)
                ->where('peripheral_src_id', $link->peripheral_dest_id)
                ->where('phone_src_id', $link->phone_dest_id)
                ->where('physical_router_src_id', $link->physical_router_dest_id)
                ->where('physical_security_device_src_id', $link->physical_security_device_dest_id)
                ->where('physical_server_src_id', $link->physical_server_dest_id)
                ->where('physical_switch_src_id', $link->physical_switch_dest_id)
                ->where('storage_device_src_id', $link->storage_device_dest_id)
                ->where('wifi_terminal_src_id', $link->wifi_terminal_dest_id)
                ->where('workstation_src_id', $link->workstation_dest_id)
                ->where('logical_server_src_id', $link->logical_server_dest_id)
                ->where('network_switch_src_id', $link->network_switch_dest_id)
                ->where('router_src_id', $link->router_dest_id)
                ->whereNull('deleted_at')
                ->exists())) {
                $validator->errors()->add('dest_port', 'Destination port already used 1!');
            }
            if (($link->dest_port !== null) && (DB::table('physical_links')
                ->where('id', '!=', $link->id)
                ->where('dest_port', $link->dest_port)
                ->where('peripheral_dest_id', $link->peripheral_dest_id)
                ->where('phone_dest_id', $link->phone_dest_id)
                ->where('physical_router_dest_id', $link->physical_router_dest_id)
                ->where('physical_security_device_dest_id', $link->physical_security_device_dest_id)
                ->where('physical_server_dest_id', $link->physical_server_dest_id)
                ->where('physical_switch_dest_id', $link->physical_switch_dest_id)
                ->where('storage_device_dest_id', $link->storage_device_dest_id)
                ->where('wifi_terminal_dest_id', $link->wifi_terminal_dest_id)
                ->where('workstation_dest_id', $link->workstation_dest_id)
                ->where('logical_server_dest_id', $link->logical_server_dest_id)
                ->where('network_switch_dest_id', $link->network_switch_dest_id)
                ->where('router_dest_id', $link->router_dest_id)
                ->whereNull('deleted_at')
                ->exists())) {
                $validator->errors()->add('dest_port', 'Destination port already used 2!');
            }
            if (($link->src_port !== null) && (DB::table('physical_links')
                ->where('id', '!=', $link->id)
                ->where('dest_port', $link->src_port)
                ->where('peripheral_dest_id', $link->peripheral_src_id)
                ->where('phone_dest_id', $link->phone_src_id)
                ->where('physical_router_dest_id', $link->physical_router_src_id)
                ->where('physical_security_device_dest_id', $link->physical_security_device_src_id)
                ->where('physical_server_dest_id', $link->physical_server_src_id)
                ->where('physical_switch_dest_id', $link->physical_switch_src_id)
                ->where('storage_device_dest_id', $link->storage_device_src_id)
                ->where('wifi_terminal_dest_id', $link->wifi_terminal_src_id)
                ->where('workstation_dest_id', $link->workstation_src_id)
                ->where('logical_server_dest_id', $link->logical_server_src_id)
                ->where('network_switch_dest_id', $link->network_switch_src_id)
                ->where('router_dest_id', $link->router_src_id)
                ->whereNull('deleted_at')
                ->exists())) {
                $validator->errors()->add('src_port', 'Source port already used !');
            }
        });

        if ($validator->fails()) {
            return redirect()
                ->back()
                ->withErrors($validator)
                ->withInput();
        }

        $link->save();

        return redirect()->route('admin.physical-links.index');
    }

    /**
     * Show the form to edit the specified PhysicalLink.
     *
     * @param  PhysicalLink  $link  The PhysicalLink to edit; its current data populates the form.
     * @return View The edit view populated with the consolidated devices list and the provided link.
     */
    public function edit(PhysicalLink $link)
    {
        abort_if(Gate::denies('edit-object', $link), Response::HTTP_FORBIDDEN, '403 Forbidden');

        // Types
        $types = PhysicalLink::query()->distinct('type')->orderBy('type')->pluck('type');
        $attributes_list = $this->getAttributes();

        // Physical devices
        $peripherals = Peripheral::All()->sortBy('name')->pluck('name', 'id');
        $phones = Phone::All()->sortBy('name')->pluck('name', 'id');
        $physicalRouters = PhysicalRouter::All()->sortBy('name')->pluck('name', 'id');
        $physicalSecurityDevices = PhysicalSecurityDevice::All()->sortBy('name')->pluck('name', 'id');
        $physicalServers = PhysicalServer::All()->sortBy('name')->pluck('name', 'id');
        $physicalSwitches = PhysicalSwitch::All()->sortBy('name')->pluck('name', 'id');
        $storageDevices = StorageDevice::All()->sortBy('name')->pluck('name', 'id');
        $wifiTerminals = WifiTerminal::All()->sortBy('name')->pluck('name', 'id');
        $workstations = Workstation::All()->sortBy('name')->pluck('name', 'id');

        // logical devices
        $routers = Router::All()->sortBy('name')->pluck('name', 'id');
        $networkSwitches = NetworkSwitch::All()->sortBy('name')->pluck('name', 'id');
        $logicalServers = LogicalServer::All()->sortBy('name')->pluck('name', 'id');

        $devices = Collection::make();
        foreach ($peripherals as $key => $value) {
            $devices->put(Peripheral::$prefix.$key, $value);
        }
        foreach ($phones as $key => $value) {
            $devices->put(Phone::$prefix.$key, $value);
        }
        foreach ($physicalRouters as $key => $value) {
            $devices->put(PhysicalRouter::$prefix.$key, $value);
        }
        foreach ($physicalSecurityDevices as $key => $value) {
            $devices->put(PhysicalSecurityDevice::$prefix.$key, $value);
        }
        foreach ($physicalServers as $key => $value) {
            $devices->put(PhysicalServer::$prefix.$key, $value);
        }
        foreach ($physicalSwitches as $key => $value) {
            $devices->put(PhysicalSwitch::$prefix.$key, $value);
        }
        foreach ($storageDevices as $key => $value) {
            $devices->put(StorageDevice::$prefix.$key, $value);
        }
        foreach ($wifiTerminals as $key => $value) {
            $devices->put(WifiTerminal::$prefix.$key, $value);
        }
        foreach ($workstations as $key => $value) {
            $devices->put(Workstation::$prefix.$key, $value);
        }
        foreach ($routers as $key => $value) {
            $devices->put(Router::$prefix.$key, $value);
        }
        foreach ($networkSwitches as $key => $value) {
            $devices->put(NetworkSwitch::$prefix.$key, $value);
        }
        foreach ($logicalServers as $key => $value) {
            $devices->put(LogicalServer::$prefix.$key, $value);
        }

        return view('admin.physical-links.edit',
            compact('devices', 'link', 'types', 'attributes_list'));
    }

    /**
     * Update an existing physical link by assigning source/destination device IDs and ports, validate port uniqueness, and persist changes.
     *
     * The method derives specific device foreign keys from prefixed `src_id` and `dest_id` values, sets `src_port` and `dest_port`,
     * performs cross-record port conflict checks, and saves the updated link if validation passes.
     *
     * @param  UpdatePhysicalLinkRequest  $request  Validated input containing prefixed `src_id`, `dest_id`, `src_port`, and `dest_port`.
     * @param  PhysicalLink  $link  The physical link instance to update.
     * @return RedirectResponse Redirects to the physical links index on success; redirects back with validation errors and input on failure.
     */
    public function update(UpdatePhysicalLinkRequest $request, PhysicalLink $link)
    {
        abort_if(Gate::denies('edit-object', $link), Response::HTTP_FORBIDDEN, '403 Forbidden');

        // Update type and color
        $link->color = $request->color;
        $link->type = $request->type;
        $link->attributes = implode(' ', $request->get('attributes') !== null ? $request->get('attributes') : []);
        $link->description = $request->description;

        // Source device
        if (str_starts_with($request->src_id, Peripheral::$prefix)) {
            $link->peripheral_src_id = intval(substr($request->src_id, strlen(Peripheral::$prefix)));
        } else {
            $link->peripheral_src_id = null;
        }

        if (str_starts_with($request->src_id, Phone::$prefix)) {
            $link->phone_src_id = intval(substr($request->src_id, strlen(Phone::$prefix)));
        } else {
            $link->phone_src_id = null;
        }

        if (str_starts_with($request->src_id, PhysicalRouter::$prefix)) {
            $link->physical_router_src_id = intval(substr($request->src_id, strlen(PhysicalRouter::$prefix)));
        } else {
            $link->physical_router_src_id = null;
        }

        if (str_starts_with($request->src_id, PhysicalSecurityDevice::$prefix)) {
            $link->physical_security_device_src_id = intval(substr($request->src_id, strlen(PhysicalSecurityDevice::$prefix)));
        } else {
            $link->physical_security_device_src_id = null;
        }

        if (str_starts_with($request->src_id, PhysicalServer::$prefix)) {
            $link->physical_server_src_id = intval(substr($request->src_id, strlen(PhysicalServer::$prefix)));
        } else {
            $link->physical_server_src_id = null;
        }

        if (str_starts_with($request->src_id, PhysicalSwitch::$prefix)) {
            $link->physical_switch_src_id = intval(substr($request->src_id, strlen(PhysicalSwitch::$prefix)));
        } else {
            $link->physical_switch_src_id = null;
        }

        if (str_starts_with($request->src_id, StorageDevice::$prefix)) {
            $link->storage_device_src_id = intval(substr($request->src_id, strlen(StorageDevice::$prefix)));
        } else {
            $link->storage_device_src_id = null;
        }

        if (str_starts_with($request->src_id, WifiTerminal::$prefix)) {
            $link->wifi_terminal_src_id = intval(substr($request->src_id, strlen(WifiTerminal::$prefix)));
        } else {
            $link->wifi_terminal_src_id = null;
        }

        if (str_starts_with($request->src_id, Workstation::$prefix)) {
            $link->workstation_src_id = intval(substr($request->src_id, strlen(Workstation::$prefix)));
        } else {
            $link->workstation_src_id = null;
        }

        if (str_starts_with($request->src_id, Router::$prefix)) {
            $link->router_src_id = intval(substr($request->src_id, strlen(Router::$prefix)));
        } else {
            $link->router_src_id = null;
        }

        if (str_starts_with($request->src_id, NetworkSwitch::$prefix)) {
            $link->network_switch_src_id = intval(substr($request->src_id, strlen(NetworkSwitch::$prefix)));
        } else {
            $link->network_switch_src_id = null;
        }

        if (str_starts_with($request->src_id, LogicalServer::$prefix)) {
            $link->logical_server_src_id = intval(substr($request->src_id, strlen(LogicalServer::$prefix)));
        } else {
            $link->logical_server_src_id = null;
        }

        // Dest device
        if (str_starts_with($request->dest_id, Peripheral::$prefix)) {
            $link->peripheral_dest_id = intval(substr($request->dest_id, strlen(Peripheral::$prefix)));
        } else {
            $link->peripheral_dest_id = null;
        }

        if (str_starts_with($request->dest_id, Phone::$prefix)) {
            $link->phone_dest_id = intval(substr($request->dest_id, strlen(Phone::$prefix)));
        } else {
            $link->phone_dest_id = null;
        }

        if (str_starts_with($request->dest_id, PhysicalRouter::$prefix)) {
            $link->physical_router_dest_id = intval(substr($request->dest_id, strlen(PhysicalRouter::$prefix)));
        } else {
            $link->physical_router_dest_id = null;
        }

        if (str_starts_with($request->dest_id, PhysicalSecurityDevice::$prefix)) {
            $link->physical_security_device_dest_id = intval(substr($request->dest_id, strlen(PhysicalSecurityDevice::$prefix)));
        } else {
            $link->physical_security_device_dest_id = null;
        }

        if (str_starts_with($request->dest_id, PhysicalServer::$prefix)) {
            $link->physical_server_dest_id = intval(substr($request->dest_id, strlen(PhysicalServer::$prefix)));
        } else {
            $link->physical_server_dest_id = null;
        }

        if (str_starts_with($request->dest_id, PhysicalSwitch::$prefix)) {
            $link->physical_switch_dest_id = intval(substr($request->dest_id, strlen(PhysicalSwitch::$prefix)));
        } else {
            $link->physical_switch_dest_id = null;
        }

        if (str_starts_with($request->dest_id, StorageDevice::$prefix)) {
            $link->storage_device_dest_id = intval(substr($request->dest_id, strlen(StorageDevice::$prefix)));
        } else {
            $link->storage_device_dest_id = null;
        }

        if (str_starts_with($request->dest_id, WifiTerminal::$prefix)) {
            $link->wifi_terminal_dest_id = intval(substr($request->dest_id, strlen(WifiTerminal::$prefix)));
        } else {
            $link->wifi_terminal_dest_id = null;
        }
        if (str_starts_with($request->dest_id, Workstation::$prefix)) {
            $link->workstation_dest_id = intval(substr($request->dest_id, strlen(Workstation::$prefix)));
        } else {
            $link->workstation_dest_id = null;
        }

        if (str_starts_with($request->dest_id, Router::$prefix)) {
            $link->router_dest_id = intval(substr($request->dest_id, strlen(Router::$prefix)));
        } else {
            $link->router_dest_id = null;
        }

        if (str_starts_with($request->dest_id, NetworkSwitch::$prefix)) {
            $link->network_switch_dest_id = intval(substr($request->dest_id, strlen(NetworkSwitch::$prefix)));
        } else {
            $link->network_switch_dest_id = null;
        }

        if (str_starts_with($request->dest_id, LogicalServer::$prefix)) {
            $link->logical_server_dest_id = intval(substr($request->dest_id, strlen(LogicalServer::$prefix)));
        } else {
            $link->logical_server_dest_id = null;
        }

        // Ports
        $link->src_port = $request->src_port;
        $link->dest_port = $request->dest_port;

        // Empty validator
        $validator = Validator::make($request->all(), []);

        // Validate
        $validator->after(function ($validator) use ($link): void {
            if (($link->src_port !== null) && (DB::table('physical_links')
                ->where('id', '!=', $link->id)
                ->where('src_port', $link->src_port)
                ->where('peripheral_src_id', $link->peripheral_src_id)
                ->where('phone_src_id', $link->phone_src_id)
                ->where('physical_router_src_id', $link->physical_router_src_id)
                ->where('physical_security_device_src_id', $link->physical_security_device_src_id)
                ->where('physical_server_src_id', $link->physical_server_src_id)
                ->where('physical_switch_src_id', $link->physical_switch_src_id)
                ->where('storage_device_src_id', $link->storage_device_src_id)
                ->where('wifi_terminal_src_id', $link->wifi_terminal_src_id)
                ->where('workstation_src_id', $link->workstation_src_id)
                ->where('logical_server_src_id', $link->logical_server_src_id)
                ->where('network_switch_src_id', $link->network_switch_src_id)
                ->where('router_src_id', $link->router_src_id)
                ->whereNull('deleted_at')
                ->exists())) {
                $validator->errors()->add('src_port', 'Source port already used !');
            }
            if (($link->dest_port !== null) && (DB::table('physical_links')
                ->where('id', '!=', $link->id)
                ->where('src_port', $link->dest_port)
                ->where('peripheral_src_id', $link->peripheral_dest_id)
                ->where('phone_src_id', $link->phone_dest_id)
                ->where('physical_router_src_id', $link->physical_router_dest_id)
                ->where('physical_security_device_src_id', $link->physical_security_device_dest_id)
                ->where('physical_server_src_id', $link->physical_server_dest_id)
                ->where('physical_switch_src_id', $link->physical_switch_dest_id)
                ->where('storage_device_src_id', $link->storage_device_dest_id)
                ->where('wifi_terminal_src_id', $link->wifi_terminal_dest_id)
                ->where('workstation_src_id', $link->workstation_dest_id)
                ->where('logical_server_src_id', $link->logical_server_dest_id)
                ->where('network_switch_src_id', $link->network_switch_dest_id)
                ->where('router_src_id', $link->router_dest_id)
                ->whereNull('deleted_at')
                ->exists())) {
                $validator->errors()->add('dest_port', 'Destination port already used 1!');
            }
            if (($link->dest_port !== null) && (DB::table('physical_links')
                ->where('id', '!=', $link->id)
                ->where('dest_port', $link->dest_port)
                ->where('peripheral_dest_id', $link->peripheral_dest_id)
                ->where('phone_dest_id', $link->phone_dest_id)
                ->where('physical_router_dest_id', $link->physical_router_dest_id)
                ->where('physical_security_device_dest_id', $link->physical_security_device_dest_id)
                ->where('physical_server_dest_id', $link->physical_server_dest_id)
                ->where('physical_switch_dest_id', $link->physical_switch_dest_id)
                ->where('storage_device_dest_id', $link->storage_device_dest_id)
                ->where('wifi_terminal_dest_id', $link->wifi_terminal_dest_id)
                ->where('workstation_dest_id', $link->workstation_dest_id)
                ->where('logical_server_dest_id', $link->logical_server_dest_id)
                ->where('network_switch_dest_id', $link->network_switch_dest_id)
                ->where('router_dest_id', $link->router_dest_id)
                ->whereNull('deleted_at')
                ->exists())) {
                $validator->errors()->add('dest_port', 'Destination port already used 2!');
            }
            if (($link->src_port !== null) && (DB::table('physical_links')
                ->where('id', '!=', $link->id)
                ->where('dest_port', $link->src_port)
                ->where('peripheral_dest_id', $link->peripheral_src_id)
                ->where('phone_dest_id', $link->phone_src_id)
                ->where('physical_router_dest_id', $link->physical_router_src_id)
                ->where('physical_security_device_dest_id', $link->physical_security_device_src_id)
                ->where('physical_server_dest_id', $link->physical_server_src_id)
                ->where('physical_switch_dest_id', $link->physical_switch_src_id)
                ->where('storage_device_dest_id', $link->storage_device_src_id)
                ->where('wifi_terminal_dest_id', $link->wifi_terminal_src_id)
                ->where('workstation_dest_id', $link->workstation_src_id)
                ->where('logical_server_dest_id', $link->logical_server_src_id)
                ->where('network_switch_dest_id', $link->network_switch_src_id)
                ->where('router_dest_id', $link->router_src_id)
                ->whereNull('deleted_at')
                ->exists())) {
                $validator->errors()->add('src_port', 'Source port already used !');
            }
        });

        if ($validator->fails()) {
            return redirect()
                ->back()
                ->withErrors($validator)
                ->withInput();
        }

        // Update
        $link->update();

        return redirect()->route('admin.physical-links.index');
    }

    public function show(PhysicalLink $link)
    {
        abort_if(Gate::denies('show-object', $link), Response::HTTP_FORBIDDEN, '403 Forbidden');

        return view('admin.physical-links.show', compact('link'));
    }

    public function destroy(PhysicalLink $link)
    {
        abort_if(Gate::denies('physical_link_delete'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $link->delete();

        return redirect()->route('admin.physical-links.index');
    }

    public function massDestroy(MassDestroyPhysicalLinkRequest $request)
    {
        abort_if(Gate::denies('physical_link_delete'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        PhysicalLink::whereIn('id', request('ids'))->get()->each->delete();

        return response(null, Response::HTTP_NO_CONTENT);
    }

    private function getAttributes()
    {
        $attributes_list = PhysicalLink::query()
            ->select('attributes')
            ->where('attributes', '<>', null)
            ->pluck('attributes');
        $res = [];
        foreach ($attributes_list as $i) {
            foreach (explode(' ', $i) as $j) {
                if (strlen(trim($j)) > 0) {
                    $res[] = trim($j);
                }
            }
        }
        sort($res);

        return array_unique($res);
    }
}
