<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\ServiceAddon;
use App\Support\AdminPagination;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public const PER_PAGE = AdminPagination::PER_PAGE;

    public function index(Request $request): View|RedirectResponse
    {
        // Two tabs: main services and add-ons. Each list pages on its own query key; links keep the tab.
        $tab = $request->query('tab') === 'addons' ? 'addons' : 'services';

        $services = Service::orderBy('sort_order')->orderBy('id')->paginate(self::PER_PAGE, ['*'], 'services_page')->withQueryString();
        $addons = ServiceAddon::orderBy('sort_order')->orderBy('id')->paginate(self::PER_PAGE, ['*'], 'addons_page')->withQueryString();

        if ($redirect = AdminPagination::pastEnd($request, $services, $addons)) {
            return $redirect;
        }

        return view('admin.services.index', ['services' => $services, 'addons' => $addons, 'tab' => $tab]);
    }

    public function create(): View
    {
        return view('admin.services.create');
    }

    public function store(Request $request): RedirectResponse
    {
        Service::create([...$this->validated($request), 'bookable' => $request->boolean('bookable')]);

        return redirect()->route('admin.services.index')->with('status', 'Service added.');
    }

    public function edit(Service $service): View
    {
        return view('admin.services.edit', ['service' => $service]);
    }

    public function update(Request $request, Service $service): RedirectResponse
    {
        $service->update([...$this->validated($request, $service), 'bookable' => $request->boolean('bookable')]);

        return redirect()->route('admin.services.index')->with('status', 'Service updated.');
    }

    public function destroy(Service $service): RedirectResponse
    {
        $service->delete();

        return back()->with('status', 'Service removed.');
    }

    private function validated(Request $request, ?Service $service = null): array
    {
        $data = $request->validate([
            'slug' => 'required|alpha_dash|max:100|unique:services,slug'.($service ? ','.$service->id : ''),
            'name' => 'required|string|max:255',
            'tagline' => 'nullable|string|max:500',
            'description' => 'nullable|string|max:2000',
            'inclusions' => 'nullable|string|max:3000',
            'icon' => 'nullable|string|max:50',
            'base_price' => 'required|numeric|min:0',
            'included_bedrooms' => 'required|integer|min:0',
            'included_bathrooms' => 'required|integer|min:0',
            'bedroom_price' => 'required|numeric|min:0',
            'bathroom_price' => 'required|numeric|min:0',
            'extra_room_price' => 'required|numeric|min:0',
            'service_fee' => 'required|numeric|min:0',
            'minimum_price' => 'nullable|numeric|min:0',
            'pricing' => 'nullable|in:rooms,items',
            'avg_hours' => 'required|integer|min:0',
            'unit_label' => 'nullable|string|max:50',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $data['minimum_price'] = (float) ($data['minimum_price'] ?? 0);
        $data['pricing'] = $data['pricing'] ?? 'rooms';

        // The form takes one inclusion per line; store it as a clean list.
        $data['inclusions'] = collect(preg_split('/\r\n|\r|\n/', $data['inclusions'] ?? ''))
            ->map(fn (string $line) => trim(ltrim($line, "-•* \t")))
            ->filter()
            ->values()
            ->all();

        return $data;
    }
}
