<?php

namespace App\Http\Controllers;

use App\Models\CalculationVersion;
use App\Models\Customer;
use App\Models\PriceList;
use App\Models\Project;
use App\Models\ProjectElement;
use App\Services\AuditService;
use App\Services\CalculationRuleEngine;
use App\Support\RoleContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function __construct(private readonly CalculationRuleEngine $engine) {}

    public function index(Request $request): View
    {
        $statusFilter = $request->query('status');
        $projects = Project::with(['customer', 'elements', 'versions', 'supplierOrders', 'priceList'])
            ->when($statusFilter, fn ($q) => $q->where('status', $statusFilter))
            ->latest()
            ->get();

        return view('projects.index', [
            'projects' => $projects,
            'customers' => Customer::orderBy('name')->get(),
            'priceLists' => PriceList::orderByDesc('effective_from')->get(),
            'statusFilter' => $statusFilter,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'title' => ['required', 'string', 'max:200'],
            'site_address' => ['required', 'string', 'max:200'],
            'site_postal_code' => ['required', 'string', 'max:12'],
            'site_city' => ['required', 'string', 'max:100'],
            'distance_km' => ['required', 'integer', 'min:0', 'max:400'],
            'calculation_date' => ['nullable', 'date'],
            'object_type' => ['required', 'in:woning_oud,woning_nieuw,utiliteit,monument'],
            'wind_zone' => ['required', 'in:I,II,III'],
            'building_height_m' => ['required', 'numeric', 'min:1', 'max:100'],
            'accessibility_notes' => ['nullable', 'string'],
            'required_equipment' => ['nullable', 'array'],
            'notes' => ['nullable', 'string'],
        ]);

        $priceList = PriceList::current();
        $nextSeq = (Project::max('id') ?? 0) + 143;
        $calcNumber = sprintf('GCN-%s-%04d', now()->format('Y'), $nextSeq);

        $project = Project::create([
            ...$validated,
            'calculation_number' => $calcNumber,
            'calculation_date' => $validated['calculation_date'] ?? now()->toDateString(),
            'status' => 'calculatie',
            'price_list_id' => $priceList->id,
            'margin_pct' => $priceList->default_margin_pct,
            'calculation_duration_minutes' => 12,
            'created_by' => RoleContext::currentUser()->id,
        ]);

        AuditService::record(
            'project_aangemaakt',
            'Project',
            $project->id,
            "Nieuwe calculatie {$project->calculation_number} ({$project->title}) aangemaakt met actieve prijslijst {$priceList->code}.",
            $project->id
        );

        return redirect()->route('projects.show', $project)
            ->with('status', "Calculatie {$project->calculation_number} aangemaakt. Voeg nu elementen/ruiten toe.");
    }

    public function show(Request $request, Project $project): View
    {
        $project->load([
            'customer',
            'priceList',
            'elements',
            'versions.priceList',
            'supplierOrders',
            'schedules.planner',
            'executionLogs.user',
            'robawsSyncLogs',
            'auditLogs',
        ]);

        $totals = $this->engine->recalculateProject($project, false);
        $postOrderImpact = $this->engine->postOrderImpact($project);

        // Nacalculatie (Begroting vs Werkelijkheid)
        $approvedVersion = $project->versions->firstWhere('is_approved', true) ?? $project->versions->first();
        $actualHours = (float) $project->executionLogs->sum('hours');
        $extraMaterialCost = (float) $project->executionLogs->sum('material_cost');
        $extraWorkAmount = (float) $project->executionLogs->sum('extra_work_amount');
        $actualLaborCost = round($actualHours * 52.50, 2); // Interne kostprijs uur
        $orderedMaterialCost = (float) $project->supplierOrders->sum('total_excl_vat');
        $actualTotalCost = round($actualLaborCost + ($orderedMaterialCost > 0 ? $orderedMaterialCost : $totals['subtotal_material']) + $extraMaterialCost + $totals['subtotal_travel_equipment'], 2);
        $budgetRevenue = (float) ($approvedVersion?->total_excl_vat ?? $totals['total_excl_vat']) + $extraWorkAmount;
        $actualMarginEuro = round($budgetRevenue - $actualTotalCost, 2);
        $actualMarginPct = $budgetRevenue > 0 ? round(($actualMarginEuro / $budgetRevenue) * 100, 1) : 0;

        $nacalculatie = [
            'budget_hours' => (float) ($approvedVersion?->total_hours ?? $totals['total_hours']),
            'actual_hours' => $actualHours,
            'budget_material' => (float) ($approvedVersion?->subtotal_material ?? $totals['subtotal_material']),
            'ordered_material' => $orderedMaterialCost,
            'extra_material' => $extraMaterialCost,
            'extra_work_revenue' => $extraWorkAmount,
            'budget_revenue_excl_vat' => $budgetRevenue,
            'actual_total_cost' => $actualTotalCost,
            'actual_margin_euro' => $actualMarginEuro,
            'actual_margin_pct' => $actualMarginPct,
        ];

        $activeTab = $request->query('tab', 'calculatie');

        return view('projects.show', [
            'project' => $project,
            'totals' => $totals,
            'postOrderImpact' => $postOrderImpact,
            'nacalculatie' => $nacalculatie,
            'activeTab' => $activeTab,
            'clientRules' => $this->engine->clientRulesPayload(),
            'priceLists' => PriceList::orderByDesc('effective_from')->get(),
            'approvedVersion' => $approvedVersion,
        ]);
    }

    public function update(Request $request, Project $project): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'site_address' => ['nullable', 'string', 'max:200'],
            'site_postal_code' => ['nullable', 'string', 'max:12'],
            'site_city' => ['nullable', 'string', 'max:100'],
            'calculation_date' => ['nullable', 'date'],
            'object_type' => ['required', 'in:woning_oud,woning_nieuw,utiliteit,monument'],
            'wind_zone' => ['required', 'in:I,II,III'],
            'building_height_m' => ['required', 'numeric', 'min:1', 'max:100'],
            'distance_km' => ['required', 'integer', 'min:0', 'max:400'],
            'margin_pct' => ['required', 'numeric', 'min:0', 'max:65'],
            'status' => ['required', 'in:'.implode(',', array_keys(Project::STATUSES))],
            'agreed_execution_date' => ['nullable', 'date'],
            'accessibility_notes' => ['nullable', 'string'],
            'required_equipment' => ['nullable', 'array'],
            'notes' => ['nullable', 'string'],
        ]);

        $old = $project->only(array_keys($validated));
        $project->update([
            ...array_filter($validated, fn ($v) => $v !== null),
            'agreed_execution_date' => $validated['agreed_execution_date'] ?? null,
            'accessibility_notes' => $validated['accessibility_notes'] ?? $project->accessibility_notes,
            'notes' => $validated['notes'] ?? $project->notes,
            'required_equipment' => $request->has('required_equipment') ? ($validated['required_equipment'] ?? []) : ($project->required_equipment ?? []),
        ]);

        // Als windlast of hoogte wijzigt: herbereken en signaleer herbevestiging op elementen indien veiligheidsglas verandert
        $this->engine->recalculateProject($project, true);

        AuditService::record(
            'project_gewijzigd',
            'Project',
            $project->id,
            "Projectgegevens bijgewerkt (status: {$project->statusMeta()['label']}, windlast: {$project->wind_zone}, marge: {$project->margin_pct}%).",
            $project->id,
            'gebruiker',
            $old,
            $validated
        );

        return redirect()->route('projects.show', ['project' => $project, 'tab' => $request->input('tab', 'calculatie')])
            ->with('status', 'Projectgegevens en herberekening opgeslagen.');
    }

    public function storeElement(Request $request, Project $project): RedirectResponse
    {
        $validated = $request->validate([
            'facade_location' => ['required', 'string', 'max:60'],
            'floor_level' => ['required', 'string', 'max:40'],
            'element_type' => ['required', 'in:kozijn,raam,deur,schuifpui'],
            'existing_situation' => ['required', 'in:enkel_glas,dubbel_oud,hr_plus,geen_glas'],
            'removal_action' => ['required', 'in:geen,enkel_verwijderen,isolatie_verwijderen,stopverf_uitkappen'],
            'new_solution' => ['required', 'in:voorzetraam,nieuw_uitzetraam,glas_vervangen,renovatie_vleugel'],
            'glass_type' => ['required', 'in:'.implode(',', array_keys(CalculationRuleEngine::GLASS_TYPES))],
            'glazing_bead' => ['required', 'in:'.implode(',', array_keys(CalculationRuleEngine::GLAZING_BEADS))],
            'bottom_bead' => ['required', 'in:'.implode(',', array_keys(CalculationRuleEngine::BOTTOM_BEADS))],
            'cover_strip' => ['required', 'in:'.implode(',', array_keys(CalculationRuleEngine::COVER_STRIPS))],
            'ventilation_grille' => ['required', 'in:'.implode(',', array_keys(CalculationRuleEngine::VENTILATION_GRILLES))],
            'quantity' => ['required', 'integer', 'min:1', 'max:100'],
            'width_mm' => ['required', 'integer', 'min:150', 'max:4500'],
            'height_mm' => ['required', 'integer', 'min:150', 'max:4500'],
            'measurement_status' => ['required', 'in:indicatief_foto,calculatiemaat'],
            'photo_reference_note' => ['nullable', 'string', 'max:255'],
            'photo' => ['nullable', 'image', 'max:5120'],
        ]);

        // Valideer strikte keuzeregels & windlast/veiligheidsbeglazing!
        $this->engine->validateCombination($project, $validated);

        $nextNum = $project->elements()->count() + 1;
        $code = sprintf('E-%02d', $nextNum);
        while ($project->elements()->where('element_code', $code)->exists()) {
            $nextNum++;
            $code = sprintf('E-%02d', $nextNum);
        }

        $defaults = $this->engine->dependentDefaults($validated['element_type'], $validated['removal_action'], $validated['new_solution']);

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('element-photos', 'public');
        }
        unset($validated['photo']);

        $element = $project->elements()->create([
            ...$validated,
            'element_code' => $code,
            'mounting_method' => $defaults['mounting_method'],
            'photo_path' => $photoPath,
        ]);

        $this->engine->recalculateProject($project, true);

        AuditService::record(
            'element_toegevoegd',
            'ProjectElement',
            $element->id,
            "Element {$element->element_code} ({$element->quantity}× {$element->width_mm}×{$element->height_mm} mm, ".CalculationRuleEngine::NEW_SOLUTIONS[$element->new_solution].") toegevoegd.",
            $project->id
        );

        return redirect()->route('projects.show', ['project' => $project, 'tab' => 'calculatie'])
            ->with('status', "Element {$element->element_code} toegevoegd en doorgerekend (werkelijke m² en factuur m² bijgewerkt).");
    }

    public function updateElement(Request $request, Project $project, ProjectElement $element): RedirectResponse
    {
        abort_unless($element->project_id === $project->id, 404);

        $validated = $request->validate([
            'facade_location' => ['nullable', 'string', 'max:60'],
            'floor_level' => ['nullable', 'string', 'max:40'],
            'existing_situation' => ['nullable', 'in:enkel_glas,dubbel_oud,hr_plus,geen_glas'],
            'element_type' => ['required', 'in:kozijn,raam,deur,schuifpui'],
            'removal_action' => ['required', 'in:geen,enkel_verwijderen,isolatie_verwijderen,stopverf_uitkappen'],
            'new_solution' => ['required', 'in:voorzetraam,nieuw_uitzetraam,glas_vervangen,renovatie_vleugel'],
            'glass_type' => ['required', 'in:'.implode(',', array_keys(CalculationRuleEngine::GLASS_TYPES))],
            'glazing_bead' => ['required', 'in:'.implode(',', array_keys(CalculationRuleEngine::GLAZING_BEADS))],
            'bottom_bead' => ['required', 'in:'.implode(',', array_keys(CalculationRuleEngine::BOTTOM_BEADS))],
            'cover_strip' => ['required', 'in:'.implode(',', array_keys(CalculationRuleEngine::COVER_STRIPS))],
            'ventilation_grille' => ['required', 'in:'.implode(',', array_keys(CalculationRuleEngine::VENTILATION_GRILLES))],
            'quantity' => ['required', 'integer', 'min:1', 'max:100'],
            'width_mm' => ['required', 'integer', 'min:150', 'max:4500'],
            'height_mm' => ['required', 'integer', 'min:150', 'max:4500'],
            'photo_reference_note' => ['nullable', 'string', 'max:255'],
        ]);

        $this->engine->validateCombination($project, [
            ...$validated,
            'floor_level' => $validated['floor_level'] ?? $element->floor_level,
        ]);

        // Controleer of primaire keuzes gewijzigd zijn -> afhankelijke keuzes opnieuw laten bevestigen (Sectie 3!)
        $primaryChanged = $element->element_type !== $validated['element_type']
            || $element->removal_action !== $validated['removal_action']
            || $element->new_solution !== $validated['new_solution'];

        $oldValues = $element->only(array_keys($validated));

        $element->update([
            ...array_filter($validated, fn ($v) => $v !== null),
            'photo_reference_note' => $validated['photo_reference_note'] ?? $element->photo_reference_note,
            'requires_reconfirmation' => $primaryChanged,
            'reconfirmation_reason' => $primaryChanged
                ? 'Elementtype, verwijderen of oplossing gewijzigd — bevestig glaslatten, onderlat, opdeklat en rooster opnieuw.'
                : null,
            // Als maten wijzigen nadat bestelmaat was bevestigd, vervalt de bestelmaat-bevestiging!
            'measurement_status' => ($element->width_mm !== (int) $validated['width_mm'] || $element->height_mm !== (int) $validated['height_mm']) && $element->measurement_status === 'bestelmaat_gecontroleerd'
                ? 'calculatiemaat'
                : $element->measurement_status,
        ]);

        $this->engine->recalculateProject($project, true);

        AuditService::record(
            'element_gewijzigd',
            'ProjectElement',
            $element->id,
            "Element {$element->element_code} aangepast.".($primaryChanged ? ' Herbevestiging afhankelijke keuzes geactiveerd.' : ''),
            $project->id,
            'gebruiker',
            $oldValues,
            $validated
        );

        return redirect()->route('projects.show', ['project' => $project, 'tab' => $request->input('tab', 'calculatie')])
            ->with('status', $primaryChanged
                ? "Element {$element->element_code} gewijzigd. Let op: bevestig de afhankelijke keuzes (latten/rooster) opnieuw."
                : "Element {$element->element_code} bijgewerkt.");
    }

    public function confirmReconfirmation(Project $project, ProjectElement $element): RedirectResponse
    {
        abort_unless($element->project_id === $project->id, 404);

        $element->update([
            'requires_reconfirmation' => false,
            'reconfirmation_reason' => null,
        ]);

        AuditService::record(
            'keuzes_herbevestigd',
            'ProjectElement',
            $element->id,
            "Afhankelijke keuzes (glaslatten/onderlat/opdeklat/rooster) voor {$element->element_code} opnieuw bevestigd.",
            $project->id
        );

        return back()->with('status', "Afhankelijke keuzes voor {$element->element_code} herbevestigd.");
    }

    public function confirmOrderMeasurement(Request $request, Project $project, ProjectElement $element): RedirectResponse
    {
        abort_unless($element->project_id === $project->id, 404);

        $validated = $request->validate([
            'order_width_mm' => ['required', 'integer', 'min:150', 'max:4500'],
            'order_height_mm' => ['required', 'integer', 'min:150', 'max:4500'],
        ]);

        if ($element->requires_reconfirmation) {
            return back()->withErrors(['measurement' => "Element {$element->element_code} vereist eerst herbevestiging van afhankelijke keuzes voordat bestelmaten kunnen worden vrijgegeven."]);
        }

        $user = RoleContext::currentUser();
        $oldStatus = $element->measurement_status;

        $element->update([
            'order_width_mm' => $validated['order_width_mm'],
            'order_height_mm' => $validated['order_height_mm'],
            'measurement_status' => 'bestelmaat_gecontroleerd',
            'measurement_confirmed_by' => $user->name,
            'measurement_confirmed_at' => now(),
        ]);

        $this->engine->recalculateProject($project, true);

        AuditService::record(
            'bestelmaat_bevestigd',
            'ProjectElement',
            $element->id,
            "Definitieve bestelmaat voor {$element->element_code} gecontroleerd en vrijgegeven: {$validated['order_width_mm']}×{$validated['order_height_mm']} mm (was: {$oldStatus}).",
            $project->id
        );

        return redirect()->route('projects.show', ['project' => $project, 'tab' => 'werkvoorbereiding'])
            ->with('status', "Definitieve bestelmaat voor {$element->element_code} bevestigd door {$user->name}.");
    }

    public function destroyElement(Project $project, ProjectElement $element): RedirectResponse
    {
        abort_unless($element->project_id === $project->id, 404);
        $code = $element->element_code;
        $element->delete();
        $this->engine->recalculateProject($project, true);

        AuditService::record('element_verwijderd', 'ProjectElement', null, "Element {$code} verwijderd uit {$project->calculation_number}.", $project->id);

        return back()->with('status', "Element {$code} verwijderd.");
    }

    public function createVersion(Request $request, Project $project): RedirectResponse
    {
        $validated = $request->validate([
            'label' => ['required', 'string', 'max:150'],
            'approve' => ['nullable', 'boolean'],
        ]);

        $approve = (bool) ($validated['approve'] ?? false);
        $version = $this->engine->createVersionSnapshot(
            $project,
            $validated['label'],
            RoleContext::currentUser()->id,
            $approve
        );

        if ($approve && in_array($project->status, ['aanvraag', 'calculatie', 'offerte_verstuurd'], true)) {
            $project->update([
                'status' => 'opdracht',
                'work_package_generated_at' => now(),
                'work_package_locked_version' => $version->version_number,
            ]);
        }

        AuditService::record(
            'offerteversie_vastgelegd',
            'CalculationVersion',
            $version->id,
            "Offerteversie v{$version->version_number} (\"{$version->label}\") vergrendeld met prijslijst {$version->price_list_code} (€ ".number_format((float) $version->total_incl_vat, 2, ',', '.').' incl. BTW).',
            $project->id
        );

        return redirect()->route('projects.show', ['project' => $project, 'tab' => $approve ? 'werkvoorbereiding' : 'calculatie'])
            ->with('status', $approve
                ? "Offerteversie v{$version->version_number} goedgekeurd! Project is nu Opdracht en het werkpakket is aangemaakt."
                : "Offerteversie v{$version->version_number} vastgelegd (prijzen vergrendeld op {$version->price_list_code}).");
    }

    public function generateWorkPackage(Project $project): RedirectResponse
    {
        $latestVersion = $project->versions()->where('is_approved', true)->first()
            ?? $project->versions()->first()
            ?? $this->engine->createVersionSnapshot($project, 'Offerte v1 — Goedgekeurd voor opdracht', RoleContext::currentUser()->id, true);

        DB::transaction(function () use ($project, $latestVersion) {
            $project->versions()->update(['is_approved' => false]);
            $latestVersion->update(['is_approved' => true, 'approved_at' => now()]);

            $project->update([
                'status' => 'werkvoorbereiding',
                'work_package_generated_at' => now(),
                'work_package_locked_version' => $latestVersion->version_number,
            ]);
        });

        AuditService::record(
            'werkpakket_aangemaakt',
            'Project',
            $project->id,
            "Werkpakket aangemaakt op basis van goedgekeurde offerteversie v{$latestVersion->version_number} — zonder dubbele invoer.",
            $project->id
        );

        return redirect()->route('projects.show', ['project' => $project, 'tab' => 'werkvoorbereiding'])
            ->with('status', "Werkpakket gegenereerd o.b.v. offerteversie v{$latestVersion->version_number}. Controleer nu de definitieve bestelmaten.");
    }

    public function printOffer(Project $project, ?CalculationVersion $version = null): View
    {
        $project->load(['customer', 'elements', 'priceList', 'versions']);
        $selectedVersion = $version ?? $project->versions->first();

        return view('projects.print-offer', [
            'project' => $project,
            'version' => $selectedVersion,
            'totals' => $selectedVersion ? $selectedVersion->snapshot_json['totals'] : $this->engine->recalculateProject($project, false),
        ]);
    }
}
