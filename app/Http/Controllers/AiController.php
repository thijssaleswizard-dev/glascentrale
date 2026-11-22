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
            'source_label' => ['required', 'string', 'max:120'],
            'raw_input' => ['required', 'string', 'min:15'],
        ]);

        $extraction = $this->ai->parseInquiry($validated['raw_input'], $validated['source_label']);

        return redirect()->route('ai.index')
            ->with('status', "AI heeft aanvraag \"{$extraction->source_label}\" uitgelezen. Controleer de voorstellen, bronnen en ontbrekende velden voordat u ze bevestigt.");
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
        $nextSeq = (Project::max('id') ?? 0) + 143;
        $calcNumber = sprintf('GCN-%s-%04d', now()->format('Y'), $nextSeq);
        $user = RoleContext::currentUser();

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

            $project->elements()->create([
                'element_code' => $elData['element_code'],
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

        return redirect()->route('ai.index')
            ->with('status', $discrepancyCount > 0
                ? "AI-vergelijking afgerond: {$discrepancyCount} afwijking(en) gedetecteerd t.o.v. {$order->order_number}! Beoordeel deze hieronder."
                : "AI-vergelijking afgerond: alle regels en maten komen 100% overeen met {$order->order_number}. Bevestig om de orderstatus bij te werken.");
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

    public function estimatePhoto(Request $request): RedirectResponse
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
