@extends('adminlte::page')

@section('title', ($institutionSetting?->name ?? config('app.name', 'Sistema')))

@push('css')
    {{-- Añade el logotipo institucional como favicon de la pestaña --}}
    <link rel="icon" href="{{ $institutionSetting?->logo_url ?? asset(config('adminlte.logo_img', 'vendor/adminlte/dist/img/AdminLTELogo.png')) }}">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
@endpush

@section('content_header')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex align-items-center gap-2">
            <h1 class="h4 mb-0">Configuración institucional</h1>
        </div>
        <span class="badge text-bg-secondary">ID #{{ $setting->id ?? 1 }}</span>
    </div>
@stop

@section('content')
    @if (session('status'))
        <div class="alert alert-success alert-dismissible fade show py-2 small" role="alert">
            {{ session('status') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger py-2 small">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('institution.update') }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="row g-2">
            <div class="col-12 col-lg-8">
                <div class="card h-100 border border-secondary-subtle shadow-sm">
                    <div class="card-body p-3">
                        <div class="row g-2">
                            <div class="col-12 col-md-6">
                                <label class="form-label small fw-semibold mb-1">Nombre</label>
                                <input type="text" name="name" class="form-control form-control-sm border-secondary-subtle"
                                       value="{{ old('name', $setting->name) }}" required>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label small fw-semibold mb-1">Tipo legal</label>
                                <select name="legal_identifier_type" class="form-select form-select-sm border-secondary-subtle">
                                    <option value="">—</option>
                                    @foreach ($legalTypes as $key => $label)
                                        <option value="{{ $key }}" @selected(old('legal_identifier_type', $setting->legal_identifier_type) === $key)>
                                            {{ $label }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label small fw-semibold mb-1">Licencia / Res. / NIT</label>
                                <input type="text" name="legal_identifier" class="form-control form-control-sm border-secondary-subtle"
                                       value="{{ old('legal_identifier', $setting->legal_identifier) }}">
                            </div>

                            <div class="col-12">
                                <label class="form-label small fw-semibold mb-1">Descripción</label>
                                <textarea name="description" rows="2" class="form-control form-control-sm border-secondary-subtle">{{ old('description', $setting->description) }}</textarea>
                            </div>

                            <div class="col-12 col-md-6">
                                <label class="form-label small fw-semibold mb-1">Dirección</label>
                                <input type="text" name="address" class="form-control form-control-sm border-secondary-subtle"
                                       value="{{ old('address', $setting->address) }}">
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label small fw-semibold mb-1">Teléfono</label>
                                <input type="text" name="phone" class="form-control form-control-sm border-secondary-subtle"
                                       value="{{ old('phone', $setting->phone) }}">
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label small fw-semibold mb-1">Correo</label>
                                <input type="email" name="email" class="form-control form-control-sm border-secondary-subtle"
                                       value="{{ old('email', $setting->email) }}">
                            </div>

                            <div class="col-12">
                                <label class="form-label small fw-semibold mb-1">Sitio web</label>
                                <input type="url" name="website" class="form-control form-control-sm border-secondary-subtle"
                                       value="{{ old('website', $setting->website) }}" placeholder="https://...">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-4">
                <div class="card h-100 border border-secondary-subtle shadow-sm">
                    <div class="card-body p-3 d-flex flex-column justify-content-between gap-2">
                        <div>
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label small fw-semibold mb-0">Logotipo</label>
                                <span id="logo-badge" class="badge text-bg-secondary">
                                    {{ $setting->logo_url ? 'Actual' : 'Sin logo' }}
                                </span>
                            </div>

                            <div class="ratio ratio-16x9 bg-body-tertiary border border-secondary-subtle rounded d-flex align-items-center justify-content-center mb-2">
                                <img id="logo-preview"
                                     src="{{ $setting->logo_url ?? '' }}"
                                     alt="Vista previa del logotipo"
                                     class="img-fluid object-fit-contain p-2 {{ $setting->logo_url ? '' : 'd-none' }}">
                                <span id="logo-placeholder"
                                      class="d-flex align-items-center justify-content-center small text-muted {{ $setting->logo_url ? 'd-none' : '' }}">
                                    Vista previa al cargar
                                </span>
                            </div>

                            <input type="file" id="logo-input" name="logo"
                                   class="form-control form-control-sm border-secondary-subtle"
                                   accept=".png,.jpg,.jpeg,.webp,.svg">
                        </div>

                        @if ($setting->logo_url)
                            <div class="form-check small mb-0">
                                <input type="checkbox" id="remove-logo" name="remove_logo" value="1" class="form-check-input border-secondary-subtle">
                                <label for="remove-logo" class="form-check-label">Quitar logotipo actual</label>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-12">
                <div class="card border border-secondary-subtle shadow-sm">
                    <div class="card-body p-3">
                        <div class="row g-2 mb-2 align-items-end">
                            <div class="col-6 col-md-4">
                                <label class="form-label small fw-semibold mb-1">Latitud GPS</label>
                                <input type="text" id="latitude" name="latitude" class="form-control form-control-sm border-secondary-subtle"
                                       value="{{ old('latitude', $setting->latitude) }}">
                            </div>
                            <div class="col-6 col-md-4">
                                <label class="form-label small fw-semibold mb-1">Longitud GPS</label>
                                <input type="text" id="longitude" name="longitude" class="form-control form-control-sm border-secondary-subtle"
                                       value="{{ old('longitude', $setting->longitude) }}">
                            </div>
                            <div class="col-12 col-md-4 d-grid d-md-flex justify-content-md-end">
                                <button type="submit" class="btn btn-primary btn-sm px-3">
                                    Guardar configuración
                                </button>
                            </div>
                        </div>

                        <div class="ratio ratio-21x9 border border-secondary-subtle rounded overflow-hidden">
                            <div id="institution-map" class="w-100 h-100"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
@stop

@push('js')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const input = document.getElementById('logo-input');
            const preview = document.getElementById('logo-preview');
            const placeholder = document.getElementById('logo-placeholder');
            const badge = document.getElementById('logo-badge');
            const removeCheckbox = document.getElementById('remove-logo');
            const initialSrc = @json($setting->logo_url);
            let objectUrl = null;

            const showImage = (src, label, variant) => {
                preview.src = src;
                preview.classList.remove('d-none');
                placeholder.classList.add('d-none');
                badge.textContent = label;
                badge.className = `badge text-bg-${variant}`;
            };

            const hideImage = (label, variant) => {
                if (objectUrl) {
                    URL.revokeObjectURL(objectUrl);
                    objectUrl = null;
                }
                preview.removeAttribute('src');
                preview.classList.add('d-none');
                placeholder.classList.remove('d-none');
                badge.textContent = label;
                badge.className = `badge text-bg-${variant}`;
            };

            input?.addEventListener('change', () => {
                const file = input.files?.[0];
                if (!file) {
                    initialSrc ? showImage(initialSrc, 'Actual', 'secondary') : hideImage('Sin logo', 'secondary');
                    return;
                }
                if (objectUrl) URL.revokeObjectURL(objectUrl);
                objectUrl = URL.createObjectURL(file);
                if (removeCheckbox) removeCheckbox.checked = false;
                showImage(objectUrl, 'Nueva vista previa', 'info');
            });

            removeCheckbox?.addEventListener('change', () => {
                if (removeCheckbox.checked) {
                    input.value = '';
                    hideImage('Se eliminará', 'warning');
                } else if (initialSrc) {
                    showImage(initialSrc, 'Actual', 'secondary');
                }
            });

            const latInput = document.getElementById('latitude');
            const lngInput = document.getElementById('longitude');
            const lat = parseFloat(latInput.value) || -16.4955;
            const lng = parseFloat(lngInput.value) || -68.1336;

            const map = L.map('institution-map').setView([lat, lng], 15);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap'
            }).addTo(map);

            const marker = L.marker([lat, lng], { draggable: true }).addTo(map);
            const syncCoords = ({ lat: nextLat, lng: nextLng }) => {
                latInput.value = nextLat.toFixed(7);
                lngInput.value = nextLng.toFixed(7);
            };

            marker.on('dragend', () => syncCoords(marker.getLatLng()));
            map.on('click', (e) => {
                marker.setLatLng(e.latlng);
                syncCoords(e.latlng);
            });
        });
    </script>
@endpush
