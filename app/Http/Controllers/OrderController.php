<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Project;
use App\Models\SupplierOrder;
use App\Services\AuditService;
use App\Services\CalculationRuleEngine;
use App\Services\RobawsSyncService;
use App\Support\RoleContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends Controller
{
    public function __construct(private readonly RobawsSyncService $robaws) {}

    public function index(): View
    {
        $orders = SupplierOrder::with(['project.customer', 'aiExtractions'])->latest()->get();

        return view('orders.index', [
            'orders' => $orders,
            'projectsNeedingPrep' => collect(),
        ]);
    }

    public function show(SupplierOrder $order): View
    {
        $order->load([
            'project.customer',
            'project.supplierOrders',
            'project.schedules',
            'project.robawsSyncLogs',
            'aiExtractions.reviewer',
        ]);

        $auditLogs = AuditLog::where(function ($q) use ($order): void {
            $q->where(fn ($sub) => $sub->where('entity_type', 'SupplierOrder')->where('entity_id', $order->id))
                ->orWhere(fn ($sub) => $sub->where('entity_type', 'AiExtraction')->whereIn('entity_id', $order->aiExtractions->pluck('id')));
        })->latest()->get();

        $robawsInkoopLog = $order->project->robawsSyncLogs
            ->where('entity_type', 'inkoop')
            ->first();

        return view('orders.show', [
            'order' => $order,
            'siblingOrders' => $order->project->supplierOrders->where('id', '!=', $order->id)->values(),
            'auditLogs' => $auditLogs,
            'robawsInkoopLog' => $robawsInkoopLog,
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
                'dispatch_channel' => 'email_pdf',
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
            'dispatch_channel' => ['required', 'in:email_pdf,csv_export,leverancier_api'],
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

        $this->robaws->syncProjectEntity($order->project->fresh(), 'inkoop', false, 'order-'.$order->id);

        $channelLabel = match ($validated['dispatch_channel']) {
            'csv_export' => 'CSV-bestelbestand',
            'leverancier_api' => 'Digitaal bestelformaat',
            default => 'Vast PDF / E-mailformaat',
        };

        AuditService::record(
            'bestelling_vrijgegeven',
            'SupplierOrder',
            $order->id,
            "Bestelling {$order->order_number} ({$order->supplier_name}) vrijgegeven als concept voor verzending ({$channelLabel}) en gesynchroniseerd met Robaws.",
            $order->project_id
        );

        return back()->with('status', "Bestelling {$order->order_number} vrijgegeven ({$channelLabel}) en gekoppeld aan Robaws inkoop.");
    }

    public function updateStatus(Request $request, SupplierOrder $order): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:'.implode(',', array_keys(SupplierOrder::STATUSES))],
            'confirmed_delivery_date' => ['nullable', 'date'],
            'delivery_address' => ['nullable', 'string', 'max:255'],
            'confirmation_notes' => ['nullable', 'string', 'max:1000'],
            'discrepancy_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $oldStatus = $order->status;
        $order->update([
            'status' => $validated['status'],
            'confirmed_delivery_date' => $validated['confirmed_delivery_date'] ?? $order->confirmed_delivery_date,
            'delivery_address' => $validated['delivery_address'] ?? $order->delivery_address,
            'confirmation_notes' => array_key_exists('confirmation_notes', $validated) ? $validated['confirmation_notes'] : $order->confirmation_notes,
            'discrepancy_notes' => array_key_exists('discrepancy_notes', $validated) ? $validated['discrepancy_notes'] : $order->discrepancy_notes,
        ]);

        $project = $order->project()->with('supplierOrders')->first();
        $materialReady = $project?->materialStatusSummary()['ready'] ?? false;

        AuditService::record(
            'leverstatus_bijgewerkt',
            'SupplierOrder',
            $order->id,
            "Leverstatus {$order->order_number} gewijzigd: {$oldStatus} → {$order->statusMeta()['label']}.",
            $order->project_id
        );

        $suffix = $materialReady ? ' Alle materialen voor dit dossier zijn nu compleet — definitief inplannen is vrijgegeven.' : '';

        return back()->with('status', "Leverstatus van {$order->order_number} bijgewerkt naar \"{$order->statusMeta()['label']}\".{$suffix}");
    }

    public function printOrder(SupplierOrder $order): View
    {
        $order->load('project.customer');

        return view('orders.print', ['order' => $order]);
    }

    public function exportCsv(SupplierOrder $order): StreamedResponse
    {
        $order->load('project.customer');
        $filename = strtolower($order->order_number).'-'.Str::slug($order->supplier_name).'.csv';

        return response()->streamDownload(function () use ($order): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Bestelnummer', 'Dossier', 'Leverancier', 'Gewenste leverdatum', 'Element', 'Aantal', 'Bestelbreedte (mm)', 'Bestelhoogte (mm)', 'Glassoort', 'Rooster', 'Factuur m2'], ';');
            foreach ($order->items_json as $item) {
                fputcsv($out, [
                    $order->order_number,
                    $order->project->calculation_number,
                    $order->supplier_name,
                    $order->requested_delivery_date->format('Y-m-d'),
                    $item['element_code'],
                    $item['quantity'],
                    $item['order_width_mm'],
                    $item['order_height_mm'],
                    $item['glass_label'],
                    $item['ventilation_grille'] ?? 'Geen',
                    number_format((float) ($item['billing_area_m2'] ?? 0), 3, ',', ''),
                ], ';');
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
