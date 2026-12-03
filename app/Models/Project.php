<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'calculation_date' => 'date',
            'agreed_execution_date' => 'date',
            'work_package_generated_at' => 'datetime',
            'required_equipment' => 'array',
            'building_height_m' => 'decimal:2',
            'margin_pct' => 'decimal:2',
        ];
    }

    public const STATUSES = [
        'aanvraag' => ['label' => 'Aanvraag', 'step' => 1, 'color' => 'bg-slate-100 text-slate-700 border-slate-200'],
        'calculatie' => ['label' => 'In calculatie', 'step' => 2, 'color' => 'bg-sky-50 text-sky-800 border-sky-200'],
        'offerte_verstuurd' => ['label' => 'Offerte verstuurd', 'step' => 2, 'color' => 'bg-amber-50 text-amber-800 border-amber-200'],
        'opdracht' => ['label' => 'Opdracht verleend', 'step' => 3, 'color' => 'bg-gcn-green-soft text-gcn-green-darker border-gcn-green-border'],
        'werkvoorbereiding' => ['label' => 'Werkvoorbereiding', 'step' => 3, 'color' => 'bg-indigo-50 text-indigo-800 border-indigo-200'],
        'besteld' => ['label' => 'Materiaal besteld', 'step' => 4, 'color' => 'bg-purple-50 text-purple-800 border-purple-200'],
        'ingepland' => ['label' => 'Ingepland', 'step' => 5, 'color' => 'bg-cyan-50 text-cyan-800 border-cyan-200'],
        'in_uitvoering' => ['label' => 'In uitvoering', 'step' => 5, 'color' => 'bg-emerald-50 text-emerald-800 border-emerald-200'],
        'gereed' => ['label' => 'Gereed / Nacalculatie', 'step' => 6, 'color' => 'bg-gcn-slate text-white border-gcn-slate'],
    ];

    public const OBJECT_TYPES = [
        'woning_oud' => 'Woning (> 2 jaar) — 9% arbeid / 21% materiaal',
        'woning_nieuw' => 'Woning nieuwbouw (< 2 jaar) — 21% BTW',
        'utiliteit' => 'Utiliteit / Zakelijk — 21% BTW',
        'monument' => 'Monumentaal pand — 9% arbeid / 21% materiaal',
    ];

    public const WIND_ZONES = [
        'I' => 'Gebied I (Kust / Waddengebied — hoogste windlast)',
        'II' => 'Gebied II (Groningen / Noord-Nederland — verhoogd)',
        'III' => 'Gebied III (Binnenland — standaard)',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function priceList(): BelongsTo
    {
        return $this->belongsTo(PriceList::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function elements(): HasMany
    {
        return $this->hasMany(ProjectElement::class)->orderBy('element_code');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(CalculationVersion::class)->orderByDesc('version_number');
    }

    public function supplierOrders(): HasMany
    {
        return $this->hasMany(SupplierOrder::class)->orderByDesc('created_at');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class)->orderBy('planned_date');
    }

    public function executionLogs(): HasMany
    {
        return $this->hasMany(ExecutionLog::class)->orderByDesc('work_date')->orderByDesc('created_at');
    }

    public function robawsSyncLogs(): HasMany
    {
        return $this->hasMany(RobawsSyncLog::class)->orderByDesc('created_at');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class)->orderByDesc('created_at');
    }

    public function aiExtractions(): HasMany
    {
        return $this->hasMany(AiExtraction::class)->orderByDesc('created_at');
    }

    /**
     * Bepaal synchroon de actuele ketenstap en eerstvolgende actie conform de offerteflow.
     *
     * @return array{step: int, tab: string, label: string, cta: string, tone: string}
     */
    public function nextChainAction(): array
    {
        if ($this->status === 'gereed') {
            return [
                'step' => 5,
                'tab' => 'uitvoering',
                'label' => 'Opgeleverd · nacalculatie gereed',
                'cta' => 'Nacalculatie',
                'tone' => 'success',
            ];
        }

        if ($this->elements->isEmpty()) {
            return [
                'step' => 1,
                'tab' => 'calculatie',
                'label' => 'Nog geen ruiten opgenomen',
                'cta' => 'Ruiten opnemen',
                'tone' => 'info',
            ];
        }

        if (! $this->isPostOrder() && ! $this->work_package_generated_at) {
            return [
                'step' => 1,
                'tab' => 'calculatie',
                'label' => 'Calculatie gereed · wacht op akkoord',
                'cta' => 'Opdracht & werkpakket',
                'tone' => 'info',
            ];
        }

        if (! $this->allOrderMeasurementsConfirmed()) {
            $openCount = $this->elements->filter(fn (ProjectElement $el) => $el->measurement_status !== 'bestelmaat_gecontroleerd' || $el->requires_reconfirmation)->count();
            $hasPhoto = $this->elements->contains('measurement_status', 'indicatief_foto');

            return [
                'step' => 2,
                'tab' => 'werkvoorbereiding',
                'label' => $hasPhoto
                    ? "Fotomaat fysiek nameten ({$openCount} open)"
                    : "{$openCount} bestel".($openCount === 1 ? 'maat' : 'maten').' bevestigen',
                'cta' => 'Maten bevestigen',
                'tone' => 'warning',
            ];
        }

        if ($this->supplierOrders->isEmpty()) {
            return [
                'step' => 2,
                'tab' => 'werkvoorbereiding',
                'label' => 'Alle bestelmaten akkoord',
                'cta' => 'Bestelvoorstel maken',
                'tone' => 'success',
            ];
        }

        if ($this->supplierOrders->contains('status', 'afwijking')) {
            return [
                'step' => 3,
                'tab' => 'bestellingen',
                'label' => 'Afwijking op orderbevestiging',
                'cta' => 'Afwijking bekijken',
                'tone' => 'danger',
            ];
        }

        if ($this->supplierOrders->contains('status', 'voorstel')) {
            return [
                'step' => 3,
                'tab' => 'bestellingen',
                'label' => 'Bestelvoorstel klaar voor vrijgave',
                'cta' => 'Bestelling vrijgeven',
                'tone' => 'warning',
            ];
        }

        $materialReady = $this->materialStatusSummary()['ready'];
        $definitiveSchedule = $this->schedules->first(fn (Schedule $s) => in_array($s->status, ['definitief', 'in_uitvoering', 'afgerond'], true));
        $provisionalSchedule = $this->schedules->firstWhere('status', 'voorlopig');

        if (! $definitiveSchedule && ! $provisionalSchedule) {
            if ($materialReady) {
                return [
                    'step' => 4,
                    'tab' => 'planning',
                    'label' => 'Materiaal compleet · klaar voor planning',
                    'cta' => 'Definitief inplannen',
                    'tone' => 'success',
                ];
            }

            return [
                'step' => 3,
                'tab' => 'bestellingen',
                'label' => 'Besteld · wacht op levering',
                'cta' => 'Leverstatus / Voorlopig plannen',
                'tone' => 'info',
            ];
        }

        if ($provisionalSchedule) {
            if ($materialReady) {
                return [
                    'step' => 4,
                    'tab' => 'planning',
                    'label' => 'Materiaal binnen · planning vrijgeven',
                    'cta' => 'Maak definitief',
                    'tone' => 'success',
                ];
            }

            return [
                'step' => 3,
                'tab' => 'bestellingen',
                'label' => 'Voorlopig gepland · wacht op glas',
                'cta' => 'Levering bijwerken',
                'tone' => 'warning',
            ];
        }

        return [
            'step' => 5,
            'tab' => 'uitvoering',
            'label' => $this->status === 'in_uitvoering' ? 'Montage loopt op locatie' : 'Definitief ingepland voor uitvoering',
            'cta' => 'Uitvoering & uren',
            'tone' => 'success',
        ];
    }

    public function statusMeta(): array
    {
        return self::STATUSES[$this->status] ?? ['label' => $this->status, 'step' => 1, 'color' => 'bg-gray-100 text-gray-700 border-gray-200'];
    }

    public function isPostOrder(): bool
    {
        return in_array($this->status, ['opdracht', 'werkvoorbereiding', 'besteld', 'ingepland', 'in_uitvoering', 'gereed'], true);
    }

    public function allOrderMeasurementsConfirmed(): bool
    {
        if ($this->elements->isEmpty()) {
            return false;
        }

        return $this->elements->every(fn (ProjectElement $el) => $el->measurement_status === 'bestelmaat_gecontroleerd' && ! $el->requires_reconfirmation);
    }

    public function materialStatusSummary(): array
    {
        $orders = $this->supplierOrders;
        if ($orders->isEmpty()) {
            return ['ready' => false, 'label' => 'Nog niet besteld', 'badge' => 'bg-slate-100 text-slate-700'];
        }

        if ($orders->contains('status', 'afwijking')) {
            return ['ready' => false, 'label' => 'Afwijking in levering', 'badge' => 'bg-red-50 text-red-700 border border-red-200'];
        }

        if ($orders->every(fn (SupplierOrder $o) => in_array($o->status, ['compleet', 'gereed_voor_uitvoering'], true))) {
            return ['ready' => true, 'label' => 'Compleet — Gereed voor uitvoering', 'badge' => 'bg-gcn-green-soft text-gcn-green-darker border border-gcn-green-border'];
        }

        if ($orders->contains('status', 'gedeeltelijk_geleverd')) {
            return ['ready' => false, 'label' => 'Gedeeltelijk geleverd', 'badge' => 'bg-amber-50 text-amber-800 border border-amber-200'];
        }

        if ($orders->contains('status', 'bevestigd')) {
            return ['ready' => false, 'label' => 'Bevestigd door leverancier', 'badge' => 'bg-sky-50 text-sky-800 border border-sky-200'];
        }

        if ($orders->contains('status', 'vrijgegeven')) {
            return ['ready' => false, 'label' => 'Besteld — wacht op bevestiging', 'badge' => 'bg-purple-50 text-purple-800 border border-purple-200'];
        }

        return ['ready' => false, 'label' => 'Bestelvoorstel (concept)', 'badge' => 'bg-slate-100 text-slate-700'];
    }
}
