@php
    $sampleEmail = "Van: Familie H. Bakker\nAdres: Verlengde Hereweg 88, 9722 AG Groningen\nBetreft: Offerteaanvraag beglazing jaren 30 woning (ca. 7.5 meter hoog)\n\nGoedemiddag,\nGraag ontvangen wij een prijsopgave voor:\n- 2 stuks raam voorgevel begane grond 880 x 1340 mm stopverf uitkappen HR++ met ventilatierooster\n- 1x balkondeur achtergevel 860 x 2050 mm lek dubbel glas vervangen door veiligheidsglas\n\nMet vriendelijke groet,\nH. Bakker";
@endphp

<div x-show="showAiScan" x-cloak x-transition class="fi-section p-6 space-y-4" x-data="{ rawEmail: '' }">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 class="font-display text-base font-semibold text-gcn-ink">Nieuwe aanvraag uit e-mail inlezen</h2>
            <p class="text-xs text-gcn-muted">Maakt een aanvraagdossier aan waarin het AI-voorstel met broncitaten gecontroleerd kan worden.</p>
        </div>
        <button type="button" @click="rawEmail = @js($sampleEmail)" class="text-xs font-medium text-gcn-muted hover:text-gcn-ink underline cursor-pointer">
            Voorbeeld e-mail invullen
        </button>
    </div>

    <form action="{{ route('ai.parse-inquiry') }}" method="POST" data-sync class="space-y-3 text-sm">
        @csrf
        <input type="hidden" name="inline" value="1">
        @if(isset($targetProject))
            <input type="hidden" name="project_id" value="{{ $targetProject->id }}">
        @endif
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
                <label class="block text-xs font-medium text-gcn-muted mb-1">Bronomschrijving</label>
                <input type="text" name="source_label" value="E-mail offerteaanvraag" required class="w-full px-3 py-2 text-xs">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-medium text-gcn-muted mb-1">Tekst uit e-mail of aanvraagformulier</label>
                <textarea name="raw_input" x-model="rawEmail" rows="4" required placeholder="Plak hier de binnengekomen aanvraagmail..." class="w-full px-3 py-2 text-xs font-mono"></textarea>
            </div>
        </div>
        <div class="flex justify-end gap-2">
            <button type="button" @click="showAiScan = false" class="fi-btn-secondary text-xs !min-h-[38px]">Sluiten</button>
            <button type="submit" class="fi-btn-dark text-xs !min-h-[38px]">Aanvraag inlezen &amp; dossier openen →</button>
        </div>
    </form>
</div>
