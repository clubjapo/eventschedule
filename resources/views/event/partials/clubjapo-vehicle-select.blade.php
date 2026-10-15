@php
    $vehicles = $clubJapoVehicles ?? [];
    $unavailable = $clubJapoVehiclesUnavailable ?? false;
    $selectId = $vehicleSelectId ?? 'vehicle_public_id';
@endphp

<div class="mb-6" data-cj-vehicle-creator
    data-endpoint="{{ route('clubjapo.vehicles.store', ['subdomain' => $role->subdomain]) }}"
    data-makes-endpoint="{{ route('clubjapo.vehicles.catalog.makes', ['subdomain' => $role->subdomain]) }}"
    data-models-endpoint="{{ route('clubjapo.vehicles.catalog.models', ['subdomain' => $role->subdomain]) }}"
    data-generations-endpoint="{{ route('clubjapo.vehicles.catalog.generations', ['subdomain' => $role->subdomain]) }}"
    data-engines-endpoint="{{ route('clubjapo.vehicles.catalog.engines', ['subdomain' => $role->subdomain]) }}">
    <label for="{{ $selectId }}" class="block text-gray-900 dark:text-gray-100">Tu coche *</label>
    @if (! $unavailable)
        <select name="vehicle_public_id" id="{{ $selectId }}" required
            class="mt-1 block w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-sm focus:border-[var(--brand-blue)] focus:ring-[var(--brand-blue)] dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100">
            <option value="">{{ $vehicles ? 'Elige un coche de tu colección' : 'Añade tu primer coche abajo' }}</option>
            @foreach ($vehicles as $vehicle)
                <option v-pre value="{{ $vehicle['publicId'] }}" @selected(old('vehicle_public_id') === $vehicle['publicId'])>
                    {{ trim($vehicle['make'].' '.$vehicle['model'].' '.($vehicle['generation'] ?? '').' '.($vehicle['trim'] ?? '').' '.($vehicle['year'] ?? '')) }} ({{ $vehicle['publicId'] }})
                </option>
            @endforeach
        </select>
        <details class="mt-3 rounded-lg border border-white/15 bg-black/20 p-3 text-sm text-gray-900 dark:text-gray-100" data-cj-vehicle-details>
            <summary class="cursor-pointer font-semibold text-[var(--brand-button-bg)]">{{ $vehicles ? 'Añadir otro coche' : 'Añadir mi coche' }}</summary>
            <p class="mt-2 text-xs text-gray-600 dark:text-gray-300">Se guardará en tu colección ClubJapo y podrás completarlo en Garage cuando quieras.</p>

            {{-- Catalog picker: año → marca → modelo → generación → versión, same flow as Studio.
                 Selecting a version submits immediately, exactly like Studio's own picker. --}}
            <div class="mt-3 space-y-3" data-cj-vehicle-catalog>
                <label class="block">Año (opcional, afina los resultados)
                    <input type="number" min="1900" max="{{ now()->year + 1 }}" inputmode="numeric" data-cj-catalog-year class="mt-1 block w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-sm dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100">
                </label>
                <label class="block">Marca
                    <select data-cj-catalog-make class="mt-1 block w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-sm dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100">
                        <option value="">Cargando…</option>
                    </select>
                </label>
                <label class="hidden block" data-cj-catalog-model-wrap>Modelo
                    <select data-cj-catalog-model class="mt-1 block w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-sm dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100">
                        <option value="">Cargando…</option>
                    </select>
                </label>
                <div class="hidden" data-cj-catalog-generation-wrap>
                    <p class="mb-1 text-xs font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300">Generación</p>
                    <div class="space-y-1.5" data-cj-catalog-generation-list></div>
                </div>
                <div class="hidden" data-cj-catalog-engine-wrap>
                    <p class="mb-1 text-xs font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300">¿Qué versión tienes?</p>
                    <div class="space-y-1.5" data-cj-catalog-engine-list></div>
                </div>
                <p class="text-xs text-gray-600 dark:text-gray-300">
                    ¿No encuentras tu coche o tu versión exacta?
                    <button type="button" class="font-semibold text-[var(--brand-button-bg)] underline" data-cj-vehicle-manual-toggle>Añádelo a mano</button>
                </p>
            </div>

            {{-- Manual fallback: catalog gaps (imports, swaps, rarezas JDM), same as Studio's own escape hatch. --}}
            <div class="hidden mt-3 grid gap-3 sm:grid-cols-2" data-cj-vehicle-manual>
                <label class="block">Marca *
                    <input type="text" maxlength="80" autocomplete="organization" data-cj-vehicle-make class="mt-1 block w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-sm dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100">
                </label>
                <label class="block">Modelo *
                    <input type="text" maxlength="80" data-cj-vehicle-model class="mt-1 block w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-sm dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100">
                </label>
                <label class="block">Año
                    <input type="number" min="1900" max="{{ now()->year + 1 }}" inputmode="numeric" data-cj-vehicle-year class="mt-1 block w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-sm dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100">
                </label>
                <label class="block">Generación / versión
                    <input type="text" maxlength="80" data-cj-vehicle-generation class="mt-1 block w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-sm dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100">
                </label>
                <div class="sm:col-span-2">
                    <button type="button" class="rounded-lg bg-[var(--brand-button-bg)] px-4 py-2 font-semibold text-white hover:bg-[var(--brand-button-bg-hover)] disabled:cursor-wait disabled:opacity-60" data-cj-vehicle-submit>Añadir a mi colección</button>
                    <button type="button" class="ml-2 text-sm font-semibold text-gray-600 underline dark:text-gray-300" data-cj-vehicle-manual-cancel>Volver al buscador</button>
                </div>
            </div>

            <p class="mt-3 hidden text-sm text-red-600 dark:text-red-300" role="alert" data-cj-vehicle-error></p>
        </details>
    @else
        <p class="mt-2 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900 dark:border-amber-700 dark:bg-amber-900/20 dark:text-amber-200">
            Ahora no podemos consultar tu colección. Recarga esta página dentro de unos minutos antes de inscribirte.
        </p>
    @endif
    <x-input-error class="mt-2" :messages="$errors->get('vehicle_public_id')" />
</div>

@once
<script {!! nonce_attr() !!}>
(() => {
    // This RSVP/tickets form is mounted by this page's own Vue app, which
    // replaces this whole subtree's descendants with freshly created DOM nodes
    // at some point after the server-rendered HTML first parses (Vue reads the
    // static markup as its own template source, compiles it, and re-renders).
    // Any listener bound once to a specific element — at DOMContentLoaded, or
    // even via a MutationObserver reacting to the element's first appearance —
    // gets silently orphaned the moment Vue swaps that element out, even though
    // the replacement looks character-for-character identical. The only
    // reliable approach is full event delegation on `document`: every handler
    // below re-locates its container and elements from the event's actual
    // target at the moment the event fires, so it is correct no matter how
    // many times Vue has re-rendered in between.

    const csrf = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const showError = (container, message) => {
        const errorEl = container.querySelector('[data-cj-vehicle-error]');
        if (! errorEl) return;
        errorEl.textContent = message;
        errorEl.classList.remove('hidden');
    };
    const clearError = (container) => container.querySelector('[data-cj-vehicle-error]')?.classList.add('hidden');

    const addVehicleToCollection = (container, vehicle) => {
        const select = container.querySelector('select[name="vehicle_public_id"]');
        if (! select) return;
        const option = document.createElement('option');
        option.value = vehicle.publicId;
        option.selected = true;
        option.textContent = [vehicle.make, vehicle.model, vehicle.generation, vehicle.trim, vehicle.year].filter(Boolean).join(' ') + ` (${vehicle.publicId})`;
        select.appendChild(option);
        const details = container.querySelector('[data-cj-vehicle-details]');
        if (details) details.open = false;
    };

    const submitVehicle = async (container, button, payload) => {
        clearError(container);
        button.disabled = true;
        const original = button.textContent;
        button.textContent = 'Guardando…';
        try {
            const response = await fetch(container.dataset.endpoint, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf() },
                body: JSON.stringify(payload),
            });
            const result = await response.json();
            if (! response.ok || ! result.data) throw new Error(result.message || 'No hemos podido guardar tu coche.');
            addVehicleToCollection(container, result.data);
            return true;
        } catch (exception) {
            showError(container, exception.message || 'No hemos podido guardar tu coche.');
            return false;
        } finally {
            button.disabled = false;
            button.textContent = original;
        }
    };

    const catalogGet = async (container, endpointKey, query) => {
        const url = new URL(container.dataset[endpointKey], window.location.origin);
        Object.entries(query).forEach(([key, value]) => { if (value) url.searchParams.set(key, value); });
        const response = await fetch(url.toString(), { credentials: 'same-origin', headers: { Accept: 'application/json' } });
        if (! response.ok) throw new Error('catalog request failed');
        const payload = await response.json();
        return Array.isArray(payload.data) ? payload.data : [];
    };

    const optionButton = (label, sub, dataset) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-left transition-colors hover:border-[var(--brand-blue)] dark:border-gray-600 dark:bg-gray-700';
        Object.entries(dataset).forEach(([key, value]) => { button.dataset[key] = value; });
        const strong = document.createElement('span');
        strong.className = 'block font-semibold text-gray-900 dark:text-gray-100';
        strong.textContent = label;
        button.appendChild(strong);
        if (sub) {
            const span = document.createElement('span');
            span.className = 'block text-xs text-gray-600 dark:text-gray-300';
            span.textContent = sub;
            button.appendChild(span);
        }
        return button;
    };

    const catalogEls = (container) => ({
        yearInput: container.querySelector('[data-cj-catalog-year]'),
        makeSelect: container.querySelector('[data-cj-catalog-make]'),
        modelWrap: container.querySelector('[data-cj-catalog-model-wrap]'),
        modelSelect: container.querySelector('[data-cj-catalog-model]'),
        generationWrap: container.querySelector('[data-cj-catalog-generation-wrap]'),
        generationList: container.querySelector('[data-cj-catalog-generation-list]'),
        engineWrap: container.querySelector('[data-cj-catalog-engine-wrap]'),
        engineList: container.querySelector('[data-cj-catalog-engine-list]'),
    });

    const resetFrom = (els, level) => {
        if (level <= 1) { els.modelWrap?.classList.add('hidden'); els.modelSelect.innerHTML = ''; }
        if (level <= 2) { els.generationWrap?.classList.add('hidden'); els.generationList.innerHTML = ''; }
        if (level <= 3) { els.engineWrap?.classList.add('hidden'); els.engineList.innerHTML = ''; }
    };

    const loadMakes = async (container) => {
        const els = catalogEls(container);
        if (! els.makeSelect) return;
        els.makeSelect.disabled = true;
        els.makeSelect.innerHTML = '<option value="">Cargando…</option>';
        resetFrom(els, 1);
        try {
            const makes = await catalogGet(container, 'makesEndpoint', { year: els.yearInput?.value.trim() });
            els.makeSelect.innerHTML = '<option value="">Selecciona marca</option>' + makes.map((m) => `<option value="${m.make}">${m.make}</option>`).join('');
        } catch (exception) {
            els.makeSelect.innerHTML = '<option value="">No disponible ahora mismo</option>';
        } finally {
            els.makeSelect.disabled = false;
        }
    };

    const loadModels = async (container, make) => {
        const els = catalogEls(container);
        if (! els.modelSelect) return;
        els.modelWrap?.classList.remove('hidden');
        els.modelSelect.disabled = true;
        els.modelSelect.innerHTML = '<option value="">Cargando…</option>';
        try {
            const models = await catalogGet(container, 'modelsEndpoint', { make, year: els.yearInput?.value.trim() });
            els.modelSelect.innerHTML = '<option value="">Selecciona modelo</option>' + models.map((m) => `<option value="${m}">${m}</option>`).join('');
        } catch (exception) {
            els.modelSelect.innerHTML = '<option value="">No disponible ahora mismo</option>';
        } finally {
            els.modelSelect.disabled = false;
        }
    };

    const loadGenerations = async (container, make, model) => {
        const els = catalogEls(container);
        if (! els.generationList) return;
        els.generationWrap?.classList.remove('hidden');
        els.generationList.innerHTML = '<p class="text-xs text-gray-600 dark:text-gray-300">Cargando…</p>';
        try {
            const generations = await catalogGet(container, 'generationsEndpoint', { make, model, year: els.yearInput?.value.trim() });
            els.generationList.innerHTML = '';
            if (generations.length === 0) {
                els.generationList.innerHTML = `<p class="text-xs text-gray-600 dark:text-gray-300">No hay generaciones de ${make} ${model} en el catálogo.</p>`;
                return;
            }
            generations.forEach((g) => {
                const sub = (g.yearStart || g.yearEnd) ? `${g.yearStart ?? '?'}–${g.yearEnd ?? 'hoy'}` : '';
                els.generationList.appendChild(optionButton(g.generation, sub, {
                    cjAction: 'pick-generation', cjMake: make, cjModel: model, cjGeneration: g.generation,
                }));
            });
        } catch (exception) {
            els.generationList.innerHTML = '<p class="text-xs text-red-600 dark:text-red-300">No disponible ahora mismo.</p>';
        }
    };

    const loadEngines = async (container, make, model, generation) => {
        const els = catalogEls(container);
        if (! els.engineList) return;
        resetFrom(els, 3);
        els.engineWrap?.classList.remove('hidden');
        els.engineList.innerHTML = '<p class="text-xs text-gray-600 dark:text-gray-300">Cargando…</p>';
        try {
            const engines = await catalogGet(container, 'enginesEndpoint', { make, model, generation });
            els.engineList.innerHTML = '';
            if (engines.length === 0) {
                els.engineList.innerHTML = '<p class="text-xs text-gray-600 dark:text-gray-300">No hay motores listados para esta generación.</p>';
                return;
            }
            engines.forEach((entry) => {
                const sub = [entry.powerHp ? `${entry.powerHp} CV` : null, entry.fuelType, entry.transmission].filter(Boolean).join(' · ');
                els.engineList.appendChild(optionButton(entry.engine, sub, {
                    cjAction: 'pick-engine', cjMake: make, cjModel: model, cjGeneration: generation, cjCatalogEntryId: entry.id,
                }));
            });
        } catch (exception) {
            els.engineList.innerHTML = '<p class="text-xs text-red-600 dark:text-red-300">No disponible ahora mismo.</p>';
        }
    };

    const detailsLoaded = new WeakSet();

    document.addEventListener('toggle', (event) => {
        const details = event.target.closest?.('[data-cj-vehicle-details]');
        if (! details || ! details.open || detailsLoaded.has(details)) return;
        detailsLoaded.add(details);
        const container = details.closest('[data-cj-vehicle-creator]');
        if (container) loadMakes(container);
    }, true);

    document.addEventListener('change', (event) => {
        const container = event.target.closest?.('[data-cj-vehicle-creator]');
        if (! container) return;
        const els = catalogEls(container);
        if (event.target === els.makeSelect) {
            resetFrom(els, 1);
            if (els.makeSelect.value) loadModels(container, els.makeSelect.value);
        } else if (event.target === els.modelSelect) {
            resetFrom(els, 2);
            if (els.makeSelect.value && els.modelSelect.value) loadGenerations(container, els.makeSelect.value, els.modelSelect.value);
        }
    });

    const yearTimers = new WeakMap();
    document.addEventListener('input', (event) => {
        if (! event.target.matches?.('[data-cj-catalog-year]')) return;
        const container = event.target.closest('[data-cj-vehicle-creator]');
        if (! container) return;
        clearTimeout(yearTimers.get(container));
        yearTimers.set(container, setTimeout(() => loadMakes(container), 300));
    });

    document.addEventListener('click', async (event) => {
        const container = event.target.closest?.('[data-cj-vehicle-creator]');
        if (! container) return;

        if (event.target.closest('[data-cj-vehicle-manual-toggle]')) {
            clearError(container);
            container.querySelector('[data-cj-vehicle-catalog]')?.classList.add('hidden');
            container.querySelector('[data-cj-vehicle-manual]')?.classList.remove('hidden');
            return;
        }
        if (event.target.closest('[data-cj-vehicle-manual-cancel]')) {
            clearError(container);
            container.querySelector('[data-cj-vehicle-manual]')?.classList.add('hidden');
            container.querySelector('[data-cj-vehicle-catalog]')?.classList.remove('hidden');
            return;
        }
        if (event.target.closest('[data-cj-vehicle-submit]')) {
            const button = event.target.closest('[data-cj-vehicle-submit]');
            const read = (selector) => container.querySelector(selector)?.value.trim() || '';
            const make = read('[data-cj-vehicle-make]');
            const model = read('[data-cj-vehicle-model]');
            if (! make || ! model) {
                showError(container, 'Indica la marca y el modelo de tu coche.');
                return;
            }
            const ok = await submitVehicle(container, button, {
                make,
                model,
                year: read('[data-cj-vehicle-year]') || null,
                generation: read('[data-cj-vehicle-generation]') || null,
            });
            if (ok) {
                container.querySelectorAll('[data-cj-vehicle-make], [data-cj-vehicle-model], [data-cj-vehicle-year], [data-cj-vehicle-generation]').forEach((field) => { field.value = ''; });
                container.querySelector('[data-cj-vehicle-manual]')?.classList.add('hidden');
                container.querySelector('[data-cj-vehicle-catalog]')?.classList.remove('hidden');
            }
            return;
        }

        const generationBtn = event.target.closest('[data-cj-action="pick-generation"]');
        if (generationBtn) {
            const { cjMake, cjModel, cjGeneration } = generationBtn.dataset;
            loadEngines(container, cjMake, cjModel, cjGeneration);
            return;
        }

        const engineBtn = event.target.closest('[data-cj-action="pick-engine"]');
        if (engineBtn) {
            const { cjMake, cjModel, cjGeneration, cjCatalogEntryId } = engineBtn.dataset;
            const els = catalogEls(container);
            await submitVehicle(container, engineBtn, {
                make: cjMake, model: cjModel, generation: cjGeneration,
                catalog_entry_id: cjCatalogEntryId,
                year: els.yearInput?.value.trim() || null,
            });
        }
    });
})();
</script>
@endonce
