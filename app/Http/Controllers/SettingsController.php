<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\PriceList;
use App\Models\Project;
use App\Services\AuditService;
use App\Services\CalculationRuleEngine;
use App\Support\RoleContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SettingsController extends Controller
{
    public function index(): View
    {
        return view('settings.index', [
            'priceLists' => PriceList::withCount(['projects', 'calculationVersions'])->orderByDesc('effective_from')->get(),
            'auditLogs' => AuditLog::with('project')->latest()->limit(50)->get(),
            'rulesEngine' => app(CalculationRuleEngine::class),
        ]);
    }

    /**
     * Maak een nieuwe prijslijst met ingangsdatum aan (bijv. prijsstijging +6%).
     * Bestaande offerteversies blijven 100% ongewijzigd en reproduceerbaar!
     */
    public function storePriceList(Request $request): RedirectResponse
    {
        $user = RoleContext::currentUser();
        if (! $user->canManagePrices()) {
            return back()->withErrors(['role' => "Uw rol ({$user->roleLabel()}) heeft geen rechten om prijslijsten te wijzigen."]);
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:32', 'unique:price_lists,code'],
            'name' => ['required', 'string', 'max:120'],
            'effective_from' => ['required', 'date'],
            'labor_hourly_rate' => ['required', 'numeric', 'min:20', 'max:250'],
            'travel_km_rate' => ['required', 'numeric', 'min:0', 'max:10'],
            'callout_fee' => ['required', 'numeric', 'min:0', 'max:500'],
            'default_margin_pct' => ['required', 'numeric', 'min:0', 'max:65'],
            'min_billing_area_m2' => ['required', 'numeric', 'min:0.1', 'max:2.0'],
            'glass_price_adjustment_pct' => ['required', 'numeric', 'min:-30', 'max:50'],
            'activate_immediately' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string'],
        ]);

        $base = PriceList::current();
        $factor = 1 + ((float) $validated['glass_price_adjustment_pct'] / 100);
        $rates = $base->rates_json;
        foreach ($rates['glass'] as $key => $val) {
            $rates['glass'][$key] = round($val * $factor, 2);
        }

        $activate = (bool) ($validated['activate_immediately'] ?? false);
        if ($activate) {
            PriceList::query()->update(['is_active' => false]);
        }

        $newList = PriceList::create([
            'code' => $validated['code'],
            'name' => $validated['name'],
            'effective_from' => $validated['effective_from'],
            'is_active' => $activate,
            'labor_hourly_rate' => $validated['labor_hourly_rate'],
            'travel_km_rate' => $validated['travel_km_rate'],
            'callout_fee' => $validated['callout_fee'],
            'default_margin_pct' => $validated['default_margin_pct'],
            'min_billing_area_m2' => $validated['min_billing_area_m2'],
            'rates_json' => $rates,
            'vat_rules_json' => $base->vat_rules_json,
            'notes' => $validated['notes'] ?? "Aangemaakt vanuit {$base->code} met {$validated['glass_price_adjustment_pct']}% glasprijsindexatie.",
        ]);

        AuditService::record(
            'prijslijst_aangemaakt',
            'PriceList',
            $newList->id,
            "Nieuwe prijslijst {$newList->code} (ingangsdatum {$newList->effective_from->format('d-m-Y')}, uurtarief € {$newList->labor_hourly_rate}, min. {$newList->min_billing_area_m2} m²) aangemaakt. Bestaande offerteversies blijven ongewijzigd.",
            null
        );

        return redirect()->route('settings.index')
            ->with('status', "Prijslijst {$newList->code} opgeslagen! Bestaande offerteversies behouden hun oorspronkelijke prijzen.");
    }

    public function activatePriceList(PriceList $priceList): RedirectResponse
    {
        PriceList::query()->update(['is_active' => false]);
        $priceList->update(['is_active' => true]);

        AuditService::record(
            'prijslijst_geactiveerd',
            'PriceList',
            $priceList->id,
            "Prijslijst {$priceList->code} ingesteld als actieve standaard voor nieuwe calculaties.",
            null
        );

        return back()->with('status', "Prijslijst {$priceList->code} is nu actief voor nieuwe calculaties (bestaande offerteversies blijven vergrendeld).");
    }

    /**
     * Beheer materiaalprijzen, arbeidsnormen, reis-/materieelkosten, marge, 0,65 m² minimum en BTW-regels (§3).
     */
    public function updatePriceList(Request $request, PriceList $priceList): RedirectResponse
    {
        $user = RoleContext::currentUser();
        if (! $user->canManagePrices()) {
            return back()->withErrors(['role' => "Uw rol ({$user->roleLabel()}) heeft geen rechten om prijslijsten en normen te wijzigen."]);
        }

        $validated = $request->validate([
            'labor_hourly_rate' => ['required', 'numeric', 'min:20', 'max:250'],
            'travel_km_rate' => ['required', 'numeric', 'min:0', 'max:15'],
            'callout_fee' => ['required', 'numeric', 'min:0', 'max:500'],
            'default_margin_pct' => ['required', 'numeric', 'min:0', 'max:65'],
            'min_billing_area_m2' => ['required', 'numeric', 'min:0.1', 'max:2.5'],
            'glass' => ['required', 'array'],
            'glazing_bead' => ['required', 'array'],
            'ventilation_grille' => ['required', 'array'],
            'removal_hours' => ['required', 'array'],
            'equipment' => ['required', 'array'],
            'vat_rules' => ['required', 'array'],
        ]);

        $rates = $priceList->rates_json;
        foreach (['glass', 'glazing_bead', 'ventilation_grille', 'removal_hours', 'equipment'] as $group) {
            foreach ($validated[$group] as $k => $v) {
                $rates[$group][$k] = round((float) $v, 2);
            }
        }

        $vatRules = $priceList->vat_rules_json;
        foreach ($validated['vat_rules'] as $objType => $pair) {
            $vatRules[$objType] = [
                'labor' => (int) ($pair['labor'] ?? 21),
                'material' => (int) ($pair['material'] ?? 21),
            ];
        }

        $priceList->update([
            'labor_hourly_rate' => $validated['labor_hourly_rate'],
            'travel_km_rate' => $validated['travel_km_rate'],
            'callout_fee' => $validated['callout_fee'],
            'default_margin_pct' => $validated['default_margin_pct'],
            'min_billing_area_m2' => $validated['min_billing_area_m2'],
            'rates_json' => $rates,
            'vat_rules_json' => $vatRules,
        ]);

        AuditService::record(
            'prijslijst_normen_bijgewerkt',
            'PriceList',
            $priceList->id,
            "Materiaalprijzen, arbeidsnormen, materieeltarieven en BTW-regels in {$priceList->code} bijgewerkt (bestaande offerteversies behouden hun snapshot-prijzen).",
            null
        );

        return back()->with('status', "Tarieven, arbeidsnormen en BTW-regels van {$priceList->code} zijn opgeslagen.");
    }

    /**
     * Exporteerbare gegevens (Sectie 9: CSV-export voor overdraagbaarheid en analyse).
     */
    public function exportCsv(): StreamedResponse
    {
        $filename = 'glas-centrale-noord-projecten-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM voor Nederlandse Excel
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'Calculatienummer', 'Robaws Project', 'Robaws Offerte', 'Klant', 'Adres', 'Plaats',
                'Status', 'Objecttype', 'Windlastgebied', 'Hoogte (m)', 'Prijslijst', 'Actieve versie',
                'Aantal elementen', 'Werkelijke m2', 'Factuur m2', 'Totaal excl. BTW', 'Totaal incl. BTW',
            ], ';');

            Project::with(['customer', 'priceList', 'elements', 'versions'])->chunk(100, function ($projects) use ($out) {
                foreach ($projects as $p) {
                    $v = $p->versions->first();
                    fputcsv($out, [
                        $p->calculation_number,
                        $p->robaws_project_id ?? '-',
                        $p->robaws_offer_id ?? '-',
                        $p->customer->name,
                        $p->site_address,
                        $p->site_city,
                        $p->statusMeta()['label'],
                        $p->object_type,
                        $p->wind_zone,
                        $p->building_height_m,
                        $p->priceList->code,
                        'v'.$p->active_version_number,
                        $p->elements->count(),
                        $v?->total_actual_m2 ?? $p->elements->sum('actual_area_m2'),
                        $v?->total_billing_m2 ?? $p->elements->sum('billing_area_m2'),
                        $v?->total_excl_vat ?? 0,
                        $v?->total_incl_vat ?? 0,
                    ], ';');
                }
            });

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
