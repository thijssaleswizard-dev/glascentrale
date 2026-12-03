<?php

namespace App\Http\Controllers;

use App\Models\AiExtraction;
use App\Models\Customer;
use App\Models\PriceList;
use App\Models\Project;
use App\Models\SupplierOrder;
use App\Services\AiAssistantService;
use App\Services\AuditService;
use App\Services\CalculationRuleEngine;
use App\Support\RoleContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AiController extends Controller
{
    public function __construct(
        private readonly AiAssistantService $ai,
        private readonly CalculationRuleEngine $engine
    ) {}

    public function index(): View
    {
        return view('ai.index', [
            'extractions' => AiExtraction::with(['project', 'supplierOrder', 'reviewer'])->latest()->get(),
            'orders' => SupplierOrder::with('project')->latest()->get(),
            'projects' => Project::with('customer')->latest()->get(),
        ]);
    }

    public function parseInquiry(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'project_id' => ['nullable', 'exists:projects,id'],
            'source_label' => ['required', 'string', 'max:120'],
            'raw_input' => ['required', 'string', 'min:15'],
        ]);

        $extraction = $this->ai->parseInquiry($validated['raw_input'], $validated['source_label']);

        if ($request->boolean('inline')) {
            $project = ! empty($validated['project_id'])
                ? Project::findOrFail($validated['project_id'])
                : $this->createDraftProjectFromExtraction($extraction);

            $extraction->update(['project_id' => $project->id]);

            return redirect()->route('projects.show', ['project' => $project, 'tab' => 'calculatie'])
                ->with('status', "Aanvraag uitgelezen en gekoppeld aan dossier {$project->calculation_number}. Controleer en bevestig het AI-voorstel hieronder.");
        }

        return redirect()->route('ai.index')
            ->with('status', "AI heeft aanvraag \"{$extraction->source_label}\" uitgelezen. Controleer de voorstellen, bronnen en ontbrekende velden voordat u ze bevestigt.");
    }

    private function createDraftProjectFromExtraction(AiExtraction $extraction): Project
    {
        $ext = $extraction->extracted_json;
        $customerName = trim((string) ($ext['customer_name']['value'] ?? 'Nieuwe aanvrager'));
        $address = trim((string) ($ext['site_address']['value'] ?? '')) ?: 'Adres nog te bevestigen';
        $postalCode = trim((string) ($ext['site_postal_code']['value'] ?? '9711 AB'));
        $city = trim((string) ($ext['site_city']['value'] ?? 'Groningen'));
        $objectType = $ext['object_type']['value'] ?? 'woning_oud';

        $customer = Customer::firstOrCreate(
            ['name' => $customerName],
            [
                'address' => $address,
                'postal_code' => $postalCode,
                'city' => $city,
                'distance_km' => 18,
                'customer_type' => $objectType === 'utiliteit' ? 'zakelijk' : 'particulier',
            ]
        );

        $priceList = PriceList::current();
        $nextSeq = (Project::max('id') ?? 0) + 143;
        $calcNumber = sprintf('GCN-%s-%04d', now()->format('Y'), $nextSeq);

        return Project::create([
            'calculation_number' => $calcNumber,
            'customer_id' => $customer->id,
            'title' => "Aanvraag {$customerName} — {$city}",
            'site_address' => $address,
            'site_postal_code' => $postalCode,
            'site_city' => $city,
            'distance_km' => $customer->distance_km,
            'calculation_date' => now()->toDateString(),
            'status' => 'aanvraag',
            'object_type' => $objectType,
            'wind_zone' => $ext['wind_zone']['value'] ?? 'II',
            'building_height_m' => (float) ($ext['building_height_m']['value'] ?? 6.5),
            'price_list_id' => $priceList->id,
            'margin_pct' => $priceList->default_margin_pct,
            'calculation_duration_minutes' => 8,
            'notes' => "Binnengekomen via {$extraction->source_label} — AI-voorstel wacht op bevestiging.",
            'created_by' => RoleContext::currentUser()->id,
        ]);
    }

    /**
     * Menselijke bevestiging (met eventuele correcties) zet AI-aanvraag om in een echte calculatie!
     */
    public function confirmInquiry(Request $request, AiExtraction $extraction): RedirectResponse
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:150'],
            'site_address' => ['required', 'string', 'max:200'],
            'site_postal_code' => ['required', 'string', 'max:12'],
            'site_city' => ['required', 'string', 'max:100'],
            'object_type' => ['required', 'in:woning_oud,woning_nieuw,utiliteit,monument'],
            'wind_zone' => ['required', 'in:I,II,III'],
            'building_height_m' => ['required', 'numeric', 'min:1', 'max:100'],
        ]);

        // Registreer menselijke correcties t.o.v. AI-voorstel (Sectie 6!)
        $proposed = $extraction->extracted_json;
        $corrections = [];
        foreach (['customer_name', 'site_address', 'site_postal_code', 'site_city', 'object_type', 'building_height_m'] as $field) {
            $oldVal = (string) ($proposed[$field]['value'] ?? '');
            $newVal = (string) ($validated[$field] ?? '');
            if ($oldVal !== $newVal) {
                $corrections[$field] = ['ai_voorstel' => $oldVal, 'medewerker_correctie' => $newVal];
            }
        }

        $customer = Customer::firstOrCreate(
            ['name' => $validated['customer_name']],
            [
                'address' => $validated['site_address'],
                'postal_code' => $validated['site_postal_code'],
                'city' => $validated['site_city'],
                'distance_km' => 18,
                'customer_type' => $validated['object_type'] === 'utiliteit' ? 'zakelijk' : 'particulier',
            ]
        );

        $priceList = PriceList::current();
        $user = RoleContext::currentUser();

        if ($extraction->project_id && ($existingProject = Project::find($extraction->project_id))) {
            $existingProject->update([
                'customer_id' => $customer->id,
                'title' => "Aanvraag {$validated['customer_name']} — {$validated['site_address']}",
                'site_address' => $validated['site_address'],
                'site_postal_code' => $validated['site_postal_code'],
                'site_city' => $validated['site_city'],
                'distance_km' => $customer->distance_km,
                'status' => $existingProject->status === 'aanvraag' ? 'calculatie' : $existingProject->status,
                'object_type' => $validated['object_type'],
                'wind_zone' => $validated['wind_zone'],
                'building_height_m' => $validated['building_height_m'],
                'notes' => "AI-uitlezing ({$extraction->source_label}) gecontroleerd en bevestigd door {$user->name}.",
            ]);
            $project = $existingProject;
        } else {
            $nextSeq = (Project::max('id') ?? 0) + 143;
            $calcNumber = sprintf('GCN-%s-%04d', now()->format('Y'), $nextSeq);

            $project = Project::create([
                'calculation_number' => $calcNumber,
                'customer_id' => $customer->id,
                'title' => "Aanvraag {$validated['customer_name']} — {$validated['site_address']}",
                'site_address' => $validated['site_address'],
                'site_postal_code' => $validated['site_postal_code'],
                'site_city' => $validated['site_city'],
                'distance_km' => $customer->distance_km,
                'calculation_date' => now()->toDateString(),
                'status' => 'calculatie',
                'object_type' => $validated['object_type'],
                'wind_zone' => $validated['wind_zone'],
                'building_height_m' => $validated['building_height_m'],
                'price_list_id' => $priceList->id,
                'margin_pct' => $priceList->default_margin_pct,
                'calculation_duration_minutes' => 8,
                'notes' => "Aangemaakt vanuit AI-uitlezing ({$extraction->source_label}), gecontroleerd door {$user->name}.",
                'created_by' => $user->id,
            ]);
        }

        $nextElIndex = $project->elements()->count() + 1;

        // Maak voorgestelde elementen aan met naleving van deterministische keuzeregels!
        foreach (($proposed['elements'] ?? []) as $elData) {
            $elType = $elData['element_type'] ?? 'raam';
            $removal = $elData['removal_action'] ?? 'enkel_verwijderen';
            $allowed = $this->engine->allowedSolutions($elType, $removal);
            $solution = in_array($elData['new_solution'] ?? '', $allowed, true) ? $elData['new_solution'] : ($allowed[0] ?? 'glas_vervangen');
            $defaults = $this->engine->dependentDefaults($elType, $removal, $solution);
            $glassType = $elData['glass_type'] ?? $defaults['glass_type'];

            if ($solution === 'voorzetraam' && ! str_starts_with($glassType, 'voorzet_')) {
                $glassType = $defaults['glass_type'];
            }

            $compliance = $this->engine->evaluateGlassCompliance(
                $project,
                $elType,
                $elData['floor_level'] ?? 'Begane grond',
                (int) $elData['width_mm'],
                (int) $elData['height_mm'],
                $glassType,
                $solution
            );
            if (! $compliance['is_compliant']) {
                $glassType = $compliance['recommended_glass'];
            }

            $code = sprintf('E-%02d', $nextElIndex++);

            $project->elements()->create([
                'element_code' => $code,
                'facade_location' => $elData['facade_location'] ?? 'Voorgevel',
                'floor_level' => $elData['floor_level'] ?? 'Begane grond',
                'element_type' => $elType,
                'existing_situation' => $removal === 'isolatie_verwijderen' ? 'dubbel_oud' : 'enkel_glas',
                'removal_action' => $removal,
                'new_solution' => $solution,
                'glass_type' => $glassType,
                'glazing_bead' => $defaults['glazing_bead'],
                'bottom_bead' => $defaults['bottom_bead'],
                'cover_strip' => $defaults['cover_strip'],
                'ventilation_grille' => $elData['ventilation_grille'] ?? $defaults['ventilation_grille'],
                'quantity' => (int) ($elData['quantity'] ?? 1),
                'width_mm' => (int) $elData['width_mm'],
                'height_mm' => (int) $elData['height_mm'],
                'measurement_status' => 'calculatiemaat',
                'mounting_method' => $defaults['mounting_method'],
                'ai_source_excerpt' => $elData['source_excerpt'] ?? null,
                'ai_confidence' => $elData['confidence'] ?? 80,
                'ai_confirmed' => true,
            ]);
        }

        $this->engine->recalculateProject($project, true);

        $extraction->update([
            'project_id' => $project->id,
            'corrections_json' => $corrections,
            'status' => 'bevestigd',
            'reviewed_by' => $user->id,
            'reviewed_at' => now(),
        ]);

        AuditService::record(
            'ai_aanvraag_bevestigd',
            'AiExtraction',
            $extraction->id,
            "AI-aanvraag ({$extraction->source_label}) gecontroleerd door {$user->name} en omgezet naar calculatie {$project->calculation_number} (".count($corrections).' veldcorrectie(s) gelogd).',
            $project->id,
            'ai_bevestigd',
            null,
            $corrections
        );

        return redirect()->route('projects.show', $project)
            ->with('status', "AI-aanvraag bevestigd! Calculatie {$project->calculation_number} is aangemaakt en doorgerekend met vaste rekenregels.");
    }

    public function compareConfirmation(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'supplier_order_id' => ['required', 'exists:supplier_orders,id'],
            'source_label' => ['required', 'string', 'max:120'],
            'raw_input' => ['required', 'string', 'min:10'],
        ]);

        $order = SupplierOrder::findOrFail($validated['supplier_order_id']);
        $extraction = $this->ai->compareOrderConfirmation($order, $validated['raw_input'], $validated['source_label']);

        $discrepancyCount = count($extraction->discrepancies_json ?? []);
        $msg = $discrepancyCount > 0
            ? "AI-vergelijking afgerond: {$discrepancyCount} afwijking(en) gedetecteerd t.o.v. {$order->order_number}! Beoordeel het voorstel hieronder."
            : "AI-vergelijking afgerond: alle regels en maten komen overeen met {$order->order_number}. Bevestig om de leverstatus bij te werken.";

        if ($request->boolean('inline')) {
            return back()->with('status', $msg);
        }

        return redirect()->route('ai.index')->with('status', $msg);
    }

    public function decideConfirmation(Request $request, AiExtraction $extraction): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:akkoord,afwijking'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $user = RoleContext::currentUser();
        $order = $extraction->supplierOrder;

        if ($order) {
            if ($validated['decision'] === 'afwijking') {
                $order->update([
                    'status' => 'afwijking',
                    'discrepancy_notes' => $validated['note'] ?: 'Afwijking bevestigd uit AI-vergelijking — reclamatie bij leverancier.',
                ]);
            } else {
                $order->update([
                    'status' => 'bevestigd',
                    'confirmed_delivery_date' => $extraction->extracted_json['confirmed_delivery_date'] ?? $order->requested_delivery_date,
                    'confirmation_notes' => $validated['note'] ?: "Bevestiging gecontroleerd door {$user->name}.",
                ]);
            }
        }

        $extraction->update([
            'status' => $validated['decision'] === 'akkoord' ? 'bevestigd' : 'afgewezen',
            'reviewed_by' => $user->id,
            'reviewed_at' => now(),
        ]);

        AuditService::record(
            'ai_bevestiging_beoordeeld',
            'AiExtraction',
            $extraction->id,
            "AI-bevestigingscheck voor {$order?->order_number} door {$user->name} beoordeeld als: {$validated['decision']}.",
            $extraction->project_id,
            'ai_bevestigd'
        );

        return back()->with('status', "Beoordeling opgeslagen en leverstatus van {$order?->order_number} bijgewerkt.");
    }

    public function estimatePhoto(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'project_id' => ['nullable', 'exists:projects,id'],
            'reference_object' => ['required', 'string', 'max:120'],
            'reference_real_mm' => ['required', 'integer', 'min:100', 'max:3000'],
            'reference_pixels' => ['required', 'numeric', 'min:10', 'max:5000'],
            'pane_width_pixels' => ['required', 'numeric', 'min:10', 'max:5000'],
            'pane_height_pixels' => ['required', 'numeric', 'min:10', 'max:5000'],
        ]);

        $extraction = $this->ai->estimatePhotoMeasurement(
            $validated['reference_object'],
            (int) $validated['reference_real_mm'],
            (float) $validated['reference_pixels'],
            (float) $validated['pane_width_pixels'],
            (float) $validated['pane_height_pixels'],
            $validated['project_id'] ? (int) $validated['project_id'] : null
        );

        if ($request->wantsJson()) {
            return response()->json([
                'extraction_id' => $extraction->id,
                'source_label' => $extraction->source_label,
                ...$extraction->extracted_json,
            ]);
        }

        return redirect()->route('ai.index')
            ->with('status', "Indicatieve fotomaat berekend: {$extraction->extracted_json['estimated_width_mm']} × {$extraction->extracted_json['estimated_height_mm']} mm (±{$extraction->extracted_json['uncertainty_mm']} mm). Gemarkeerd als indicatief — nooit automatisch definitieve bestelmaat.");
    }

    public function attachPhotoToProject(Request $request, AiExtraction $extraction): RedirectResponse
    {
        $validated = $request->validate([
            'project_id' => ['required', 'exists:projects,id'],
            'facade_location' => ['required', 'string', 'max:60'],
            'floor_level' => ['required', 'string', 'max:40'],
        ]);

        $project = Project::findOrFail($validated['project_id']);
        $data = $extraction->extracted_json;
        $user = RoleContext::currentUser();

        $nextNum = $project->elements()->count() + 1;
        $code = sprintf('E-%02d', $nextNum);

        $project->elements()->create([
            'element_code' => $code,
            'facade_location' => $validated['facade_location'],
            'floor_level' => $validated['floor_level'],
            'element_type' => 'raam',
            'existing_situation' => 'enkel_glas',
            'removal_action' => 'enkel_verwijderen',
            'new_solution' => 'glas_vervangen',
            'glass_type' => 'hrpp_std',
            'glazing_bead' => 'meranti_gegrond',
            'bottom_bead' => 'neuslat_alu',
            'cover_strip' => 'geen',
            'ventilation_grille' => 'geen',
            'quantity' => 1,
            'width_mm' => (int) $data['estimated_width_mm'],
            'height_mm' => (int) $data['estimated_height_mm'],
            'measurement_status' => 'indicatief_foto', // HARDE REGEL: altijd indicatief_foto!
            'photo_reference_note' => "AI Fotomaat (±{$data['uncertainty_mm']} mm) via {$extraction->source_label} — fysiek nameten verplicht!",
            'ai_source_excerpt' => $extraction->source_label,
            'ai_confidence' => (int) $data['confidence'],
            'ai_confirmed' => true,
        ]);

        $this->engine->recalculateProject($project, true);

        $extraction->update([
            'project_id' => $project->id,
            'status' => 'bevestigd',
            'reviewed_by' => $user->id,
            'reviewed_at' => now(),
        ]);

        AuditService::record(
            'ai_fotomaat_gekoppeld',
            'AiExtraction',
            $extraction->id,
            "Indicatieve fotomaat ({$data['estimated_width_mm']}×{$data['estimated_height_mm']} mm) als element {$code} toegevoegd aan {$project->calculation_number} met bestelblokkade tot fysieke controle.",
            $project->id,
            'ai_bevestigd'
        );

        return redirect()->route('projects.show', $project)
            ->with('status', "Element {$code} toegevoegd met status \"Indicatieve fotomaat\" (automatisch geblokkeerd voor bestelling tot fysieke inmeting).");
    }
}
