import Alpine from 'alpinejs';

window.Alpine = Alpine;

/**
 * Shell state incl. 1-klik Desktop <-> Mobiel (390px telefoon) weergave-wissel voor klantdemo's
 */
window.viewportShell = function (uitvoeringUrl = '/uitvoering') {
    const inFrame = window.self !== window.top;
    let savedMode = 'desktop';
    try {
        if (!inFrame && window.innerWidth >= 768 && sessionStorage.getItem('gcn_viewport_mode') === 'mobile') {
            savedMode = 'mobile';
        }
    } catch (e) {}

    return {
        inFrame,
        uitvoeringUrl,
        mobileNavOpen: false,
        cmdOpen: false,
        cmdQuery: '',
        viewMode: savedMode,
        frameSrc: savedMode === 'mobile' ? window.location.href : 'about:blank',
        lastFrameUrl: window.location.href,

        openCmd() {
            this.cmdOpen = true;
            this.$nextTick(() => this.$refs.cmdInput?.focus());
        },
        switchToMobile(targetUrl = null) {
            const url = targetUrl || window.location.href;
            this.frameSrc = url;
            this.lastFrameUrl = url;
            this.viewMode = 'mobile';
            try {
                sessionStorage.setItem('gcn_viewport_mode', 'mobile');
            } catch (e) {}
        },
        switchToDesktop() {
            try {
                sessionStorage.setItem('gcn_viewport_mode', 'desktop');
            } catch (e) {}
            if (this.lastFrameUrl && this.lastFrameUrl !== 'about:blank') {
                try {
                    const next = new URL(this.lastFrameUrl, window.location.origin);
                    const cur = new URL(window.location.href);
                    if (next.pathname + next.search !== cur.pathname + cur.search) {
                        window.location.href = next.pathname + next.search + next.hash;
                        return;
                    }
                } catch (e) {}
            }
            this.viewMode = 'desktop';
            this.frameSrc = 'about:blank';
        },
        onFrameLoad(iframeEl) {
            try {
                const href = iframeEl?.contentWindow?.location?.href;
                if (!href || href === 'about:blank') return;
                this.lastFrameUrl = href;
                const parsed = new URL(href, window.location.origin);
                window.history.replaceState({}, '', parsed.pathname + parsed.search + parsed.hash);
            } catch (e) {}
        },
    };
};

/**
 * Live Calculatie & Keuzeregels Configurator (incl. live prijs, uren & indicatieve AI-fotomaat)
 */
window.elementRuleForm = function (rules, minBillingM2, windZone, buildingHeightM, rates = {}, laborHourlyRate = 68, marginPct = 18, photoEstimateUrl = '', projectId = null) {
    return {
        rules,
        minBillingM2,
        windZone,
        buildingHeightM,
        rates,
        laborHourlyRate,
        marginPct,
        photoEstimateUrl,
        projectId,
        elementType: 'kozijn',
        existingSituation: 'enkel_glas',
        removalAction: 'geen',
        newSolution: 'voorzetraam',
        glassType: 'voorzet_enkel_4',
        glazingBead: 'alu_kliklijst',
        bottomBead: 'geen',
        coverStrip: 'geen',
        ventilationGrille: 'geen',
        floorLevel: 'Begane grond',
        quantity: 1,
        widthMm: 620,
        heightMm: 780,
        measurementStatus: 'calculatiemaat',
        photoReferenceNote: '',
        showPhotoAssist: false,
        photoRefObject: 'Standaard binnendeurkozijn',
        photoRefRealMm: 930,
        photoRefPx: 620,
        photoPaneWPx: 780,
        photoPaneHPx: 960,
        photoBusy: false,

        get allowedSolutions() {
            return (this.rules.allowed_matrix[this.elementType] || {})[this.removalAction] || [];
        },
        get filteredGlassTypes() {
            const entries = Object.entries(this.rules.glass_types || {});
            return this.newSolution === 'voorzetraam'
                ? entries.filter(([k]) => k.startsWith('voorzet_'))
                : entries.filter(([k]) => !k.startsWith('voorzet_'));
        },
        get paneArea() {
            return (Number(this.widthMm || 0) / 1000) * (Number(this.heightMm || 0) / 1000);
        },
        get actualArea() {
            return this.paneArea * Math.max(1, Number(this.quantity || 1));
        },
        get minPerPane() {
            const g = (this.rules.glass_types || {})[this.glassType];
            if (this.newSolution === 'voorzetraam') return 0.50;
            return (g && g.is_insulating) ? this.minBillingM2 : 0.50;
        },
        get billingArea() {
            return Math.max(this.paneArea, this.minPerPane) * Math.max(1, Number(this.quantity || 1));
        },
        get estimatedHours() {
            const qty = Math.max(1, Number(this.quantity || 1));
            const remH = Number((this.rates.removal_hours || {})[this.removalAction] ?? 0.25);
            const baseInstall = this.newSolution === 'voorzetraam' ? 0.55 : (this.elementType === 'deur' || this.elementType === 'schuifpui' ? 1.25 : 0.95);
            const floorExtra = this.floorLevel !== 'Begane grond' ? 0.20 : 0;
            return Math.round((remH + baseInstall + floorExtra) * qty * 10) / 10;
        },
        get estimatedLineExcl() {
            const qty = Math.max(1, Number(this.quantity || 1));
            const glassRate = Number((this.rates.glass || {})[this.glassType] ?? 115);
            const beadRate = Number((this.rates.glazing_bead || {})[this.glazingBead] ?? 0);
            const ventRate = Number((this.rates.ventilation_grille || {})[this.ventilationGrille] ?? 0);
            const perimM = 2 * ((Number(this.widthMm || 0) + Number(this.heightMm || 0)) / 1000);
            const matBase = (this.billingArea * glassRate) + (perimM * beadRate * qty) + (ventRate * qty);
            const matWithMargin = matBase * (1 + Number(this.marginPct || 0) / 100);
            const labor = this.estimatedHours * Number(this.laborHourlyRate || 68);
            return Math.round(matWithMargin + labor);
        },
        get safetyWarning() {
            const g = (this.rules.glass_types || {})[this.glassType];
            if (!g) return '';
            const needsSafety = this.elementType === 'deur' || this.elementType === 'schuifpui'
                || (this.floorLevel !== 'Begane grond' && (this.heightMm >= 1600 || this.paneArea >= 2.2))
                || (this.windZone === 'I' && (this.buildingHeightM >= 10 || this.paneArea >= 2.0));
            return (needsSafety && !g.is_safety) ? 'Veiligheidsglas (33.1 / 44.2) verplicht op deze positie (NEN 3569).' : '';
        },
        onExistingChange() {
            if (this.existingSituation === 'geen_glas') this.removalAction = 'geen';
            else if (this.existingSituation === 'enkel_glas') this.removalAction = 'enkel_verwijderen';
            else this.removalAction = 'isolatie_verwijderen';
            this.onPrimaryChange();
        },
        onPrimaryChange() {
            const allowed = this.allowedSolutions;
            if (allowed.length > 0 && !allowed.includes(this.newSolution)) this.newSolution = allowed[0];
            this.applySolutionDefaults();
        },
        applySolutionDefaults() {
            if (this.newSolution === 'voorzetraam') {
                this.glassType = this.elementType === 'deur' ? 'voorzet_gelaagd_331' : 'voorzet_enkel_4';
                this.glazingBead = 'alu_kliklijst';
                this.bottomBead = 'geen';
                this.coverStrip = 'geen';
                this.ventilationGrille = 'geen';
            } else if (this.newSolution === 'nieuw_uitzetraam') {
                this.glassType = 'hrpp_std';
                this.glazingBead = 'hardhout_afgelakt';
                this.bottomBead = 'neuslat_alu';
                this.coverStrip = 'geen';
                this.ventilationGrille = 'ducotop_60';
            } else {
                this.glassType = (this.elementType === 'deur' || this.elementType === 'schuifpui') ? 'hrpp_331_331' : 'hrpp_std';
                this.glazingBead = 'meranti_gegrond';
                this.bottomBead = 'neuslat_alu';
                this.coverStrip = this.removalAction === 'stopverf_uitkappen' ? 'opdeklat_22x45' : 'geen';
            }
        },
        async runPhotoEstimate() {
            if (!this.photoEstimateUrl) return;
            this.photoBusy = true;
            try {
                const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
                const res = await fetch(this.photoEstimateUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token,
                    },
                    body: JSON.stringify({
                        project_id: this.projectId,
                        reference_object: this.photoRefObject,
                        reference_real_mm: Number(this.photoRefRealMm),
                        reference_pixels: Number(this.photoRefPx),
                        pane_width_pixels: Number(this.photoPaneWPx),
                        pane_height_pixels: Number(this.photoPaneHPx),
                    }),
                });
                if (res.ok) {
                    const data = await res.json();
                    this.widthMm = data.estimated_width_mm;
                    this.heightMm = data.estimated_height_mm;
                    this.measurementStatus = 'indicatief_foto';
                    this.photoReferenceNote = `AI Fotomaat (±${data.uncertainty_mm} mm via ${this.photoRefObject}) — fysiek nameten verplicht`;
                    this.showPhotoAssist = false;
                }
            } finally {
                this.photoBusy = false;
            }
        },
    };
};

/**
 * Live Personeelsplanning & Conflictdetectie Widget (voor zowel Dossier als Planbord)
 */
window.plannerWidget = function (checkUrl, csrfToken, initialProjectId = '', defaultCrewIds = [], defaultResourceIds = [], defaultStatus = 'definitief', projectHoursMap = {}) {
    return {
        projectId: String(initialProjectId || ''),
        plannedDate: new Date().toISOString().slice(0, 10),
        status: defaultStatus,
        crewIds: defaultCrewIds.map(String),
        resourceIds: defaultResourceIds.map(String),
        estimatedHours: projectHoursMap[String(initialProjectId || '')] || 6.0,
        projectHoursMap,
        checkResult: null,
        checking: false,

        init() {
            if (this.projectId && this.crewIds.length > 0) {
                this.runCheck();
            }
        },
        onProjectChange() {
            if (this.projectHoursMap[this.projectId]) {
                this.estimatedHours = this.projectHoursMap[this.projectId];
            }
            this.runCheck();
        },
        async runCheck() {
            if (!this.projectId || this.crewIds.length === 0) return;
            this.checking = true;
            try {
                const res = await fetch(checkUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        project_id: this.projectId,
                        planned_date: this.plannedDate,
                        crew_user_ids: this.crewIds,
                        resource_ids: this.resourceIds,
                        status: this.status,
                    }),
                });
                if (res.ok) {
                    this.checkResult = await res.json();
                }
            } catch (e) {
                // Ignore transient network errors
            } finally {
                this.checking = false;
            }
        },
        applyAlternative(alt) {
            this.plannedDate = alt.date;
            this.crewIds = (alt.crew_ids || []).map(String);
            if (alt.vehicle_id) {
                this.resourceIds = [String(alt.vehicle_id)];
            }
            this.runCheck();
        },
    };
};

/**
 * Synchrone DOM-swap zonder paginaknipperen voor formulieren met [data-sync]
 */
function swapSyncedRegions(htmlText, finalUrl, previousUrl) {
    const doc = new DOMParser().parseFromString(htmlText, 'text/html');
    const newMain = doc.getElementById('gcn-main-view');
    const curMain = document.getElementById('gcn-main-view');
    if (!newMain || !curMain) {
        window.location.href = finalUrl;
        return;
    }

    const scrollY = window.scrollY;
    const prevParsed = new URL(previousUrl, window.location.origin);
    const nextParsed = new URL(finalUrl, window.location.origin);
    const samePath = prevParsed.pathname === nextParsed.pathname;

    if (doc.title) {
        document.title = doc.title;
    }

    for (const regionId of ['gcn-nav-list', 'gcn-robaws-pill', 'gcn-header-bar', 'gcn-main-view']) {
        const nextEl = doc.getElementById(regionId);
        const curEl = document.getElementById(regionId);
        if (nextEl && curEl) {
            Alpine.mutateDom(() => {
                Alpine.destroyTree(curEl);
                curEl.innerHTML = nextEl.innerHTML;
                Alpine.initTree(curEl);
            });
        }
    }

    if (finalUrl !== previousUrl) {
        window.history.pushState({}, '', nextParsed.pathname + nextParsed.search + nextParsed.hash);
    }

    if (samePath) {
        window.scrollTo({ top: scrollY, behavior: 'instant' });
    } else {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
}

document.addEventListener('submit', async (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-sync')) {
        return;
    }

    // Laat bestandsuploads met een daadwerkelijk geselecteerd bestand ook netjes via FormData lopen
    event.preventDefault();

    const submitter = event.submitter instanceof HTMLElement ? event.submitter : form.querySelector('button[type="submit"], button:not([type])');
    if (submitter) {
        submitter.dataset.prevDisabled = submitter.hasAttribute('disabled') ? '1' : '0';
        submitter.setAttribute('disabled', 'disabled');
        submitter.classList.add('opacity-65');
    }

    const previousUrl = window.location.href;
    const method = (form.getAttribute('method') || 'POST').toUpperCase();
    const actionUrl = form.getAttribute('action') || window.location.href;

    try {
        let res;
        if (method === 'GET') {
            const params = new URLSearchParams(new FormData(form, event.submitter || undefined));
            const target = actionUrl.split('?')[0] + '?' + params.toString();
            res = await fetch(target, {
                method: 'GET',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
                credentials: 'same-origin',
            });
        } else {
            const formData = new FormData(form, event.submitter || undefined);
            res = await fetch(actionUrl, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
                body: formData,
                credentials: 'same-origin',
            });
        }

        const html = await res.text();
        swapSyncedRegions(html, res.url || actionUrl, previousUrl);
    } catch (err) {
        form.removeAttribute('data-sync');
        form.submit();
    } finally {
        if (submitter && document.body.contains(submitter)) {
            if (submitter.dataset.prevDisabled !== '1') {
                submitter.removeAttribute('disabled');
            }
            submitter.classList.remove('opacity-65');
        }
    }
});

window.addEventListener('popstate', async () => {
    try {
        const res = await fetch(window.location.href, {
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
            credentials: 'same-origin',
        });
        if (res.ok) {
            const html = await res.text();
            swapSyncedRegions(html, res.url, window.location.href);
        }
    } catch (e) {
        window.location.reload();
    }
});

Alpine.start();
