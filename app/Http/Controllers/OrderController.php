<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\SupplierOrder;
use App\Services\AuditService;
use App\Services\CalculationRuleEngine;
use App\Support\RoleContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(): View
    {
        $orders = SupplierOrder::with('project.customer')->latest()->get();
        $projectsNeedingPrep = Project::with(['customer', 'elements', 'supplierOrders'])
            ->whereIn('status', ['opdracht', 'werkvoorbereiding', 'besteld'])
            ->latest()
            ->get();

        return view('orders.index', [
            'orders' => $orders,
            'projectsNeedingPrep' => $projectsNeedingPrep,
        ]);
    }

    /**
     * Genereer bestelvoorstellen per leverancier (Sectie 4):
     * - Blokkeert als ruiten nog indicatieve fotomaat / onbevestigde bestelmaat hebben!
     * - Idempotency-sleutel voorkomt dubbele bestellingen bij herhaalde verwerking!
     */
    public function generateProposals(Request $request, Project $project): RedirectResponse
    {
        $project->load(['elements', 'customer', 'supplierOrders']);

        if ($project->elements->isEmpty()) {
            return back()->withErrors(['order' => 'Dit project bevat nog geen elementen om te bestellen.']);
        }

        // HARDE CONTROLE: geen enkele indicatieve fotomaat of onbevestigde maat mag besteld worden!
        $unconfirmed = $project->elements->filter(fn ($el) => ! $el->canBeOrdered());
        if ($unconfirmed->isNotEmpty()) {
            $codes = $unconfirmed->map(fn ($el) => "{$el->element_code} ({$el->measurementStatusMeta()['label']})")->implode(', ');

            return back()->withErrors([
                'order' => "Bestelvoorstel geblokkeerd: de volgende elementen hebben nog géén gecontroleerde definitieve bestelmaat (of vereisen herbevestiging): {$codes}. Indicatieve fotomaten worden nooit automatisch bestelmaten.",
            ]);
        }

        $grouped = $project->elements->groupBy('supplier_name');
        $created = 0;
        $skippedDuplicate = 0;

        foreach ($grouped as $supplier => $elements) {
            $fingerprint = $elements->map(fn ($e) => "{$e->element_code}:{$e->order_width_mm}x{$e->order_height_mm}x{$e->quantity}:{$e->glass_type}")->implode('|');
            $idempotencyKey = 'order:project-'.$project->id.':'.Str::slug($supplier).':'.substr(sha1($fingerprint), 0, 10);

            // Idempotency check: herhaalde verwerking mag GEEN dubbele bestelling opleveren!
            if (SupplierOrder::where('idempotency_key', $idempotencyKey)->exists()) {
                $skippedDuplicate++;
                continue;
            }

            $nextSeq = (SupplierOrder::max('id') ?? 0) + 90;
            $orderNumber = sprintf('BST-%s-%04d', now()->format('Y'), $nextSeq);

            $items = $elements->map(fn ($el) => [
                'element_code' => $el->element_code,
                'quantity' => $el->quantity,
                'order_width_mm' => $el->order_width_mm,
                'order_height_mm' => $el->order_height_mm,
                'glass_type' => $el->glass_type,
                'glass_label' => CalculationRuleEngine::GLASS_TYPES[$el->glass_type]['label'] ?? $el->glass_type,
                'ventilation_grille' => CalculationRuleEngine::VENTILATION_GRILLES[$el->ventilation_grille] ?? 'Geen',
                'billing_area_m2' => $el->billing_area_m2,
            ])->values()->all();

            $order = SupplierOrder::create([
                'order_number' => $orderNumber,
                'idempotency_key' => $idempotencyKey,
                'project_id' => $project->id,
                'supplier_name' => $supplier,
                'delivery_address' => "Glas Centrale Noord Magazijn, Oosteind 14, Norg (Ref: {$project->calculation_number} — {$project->site_address})",
                'requested_delivery_date' => $request->input('requested_delivery_date', now()->addDays(7)->toDateString()),
                'dispatch_channel' => str_contains($supplier, 'Saint-Gobain') ? 'leverancier_api' : 'email_pdf',
                'status' => 'voorstel',
                'total_excl_vat' => round((float) $elements->sum('material_cost') * 0.72, 2), // Inkoopwaarde schatting
                'items_json' => $items,
            ]);

            $created++;

            AuditService::record(
                'bestelvoorstel_gegenereerd',
                'SupplierOrder',
                $order->id,
                "Bestelvoorstel {$order->order_number} aangemaakt voor {$supplier} ({$elements->count()} posities, idempotency-sleutel actief).",
                $project->id
            );
        }

        if ($created === 0 && $skippedDuplicate > 0) {
            return redirect()->route('projects.show', ['project' => $project, 'tab' => 'bestellingen'])
                ->with('status', "Idempotency-beveiliging actief: voor deze exacte bestelmaten bestaan al {$skippedDuplicate} bestelling(en). Er zijn geen dubbele bestellingen aangemaakt.");
        }

        return redirect()->route('projects.show', ['project' => $project, 'tab' => 'bestellingen'])
            ->with('status', "{$created} bestelvoorstel(len) per leverancier gegenereerd. Controleer en geef vrij vóór verzending.");
    }

    public function release(Request $request, SupplierOrder $order): RedirectResponse
    {
        $user = RoleContext::currentUser();
        if (! $user->canReleaseOrders()) {
            return back()->withErrors(['role' => "Uw huidige rol ({$user->roleLabel()}) mag geen bestellingen vrijgeven. Schakel over naar Werkvoorbereider of Directie."]);
        }

        $validated = $request->validate([
            'dispatch_channel' => ['required', 'in:leverancier_api,email_pdf'],
            'requested_delivery_date' => ['required', 'date'],
        ]);

        $order->update([
            'dispatch_channel' => $validated['dispatch_channel'],
            'requested_delivery_date' => $validated['requested_delivery_date'],
            'status' => 'vrijgegeven',
            'released_by' => $user->name,
            'released_at' => now(),
        ]);

        if (in_array($order->project->status, ['opdracht', 'werkvoorbereiding'], true)) {
            $order->project->update(['status' => 'besteld']);
        }

        $channelLabel = $validated['dispatch_channel'] === 'leverancier_api' ? 'Leveranciers-API (EDI)' : 'Vast PDF/E-mailformaat';

        AuditService::record(
            'bestelling_vrijgegeven',
            'SupplierOrder',
            $order->id,
            "Bestelling {$order->order_number} ({$order->supplier_name}) gecontroleerd, vrijgegeven en verzonden via {$channelLabel}.",
            $order->project_id
        );

        return back()->with('status', "Bestelling {$order->order_number} vrijgegeven en verzonden via {$channelLabel}.");
    }

    public function updateStatus(Request $request, SupplierOrder $order): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:'.implode(',', array_keys(SupplierOrder::STATUSES))],
            'confirmed_delivery_date' => ['nullable', 'date'],
            'confirmation_notes' => ['nullable', 'string'],
            'discrepancy_notes' => ['nullable', 'string'],
        ]);

        $oldStatus = $order->status;
        $order->update($validated);

        AuditService::record(
            'leverstatus_bijgewerkt',
            'SupplierOrder',
            $order->id,
            "Leverstatus {$order->order_number} gewijzigd: {$oldStatus} → {$order->statusMeta()['label']}.",
            $order->project_id
        );

        return back()->with('status', "Leverstatus van {$order->order_number} bijgewerkt naar \"{$order->statusMeta()['label']}\".");
    }

    public function printOrder(SupplierOrder $order): View
    {
        $order->load('project.customer');

        return view('orders.print', ['order' => $order]);
    }
}
