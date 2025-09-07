<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Georeferenciación de Entidades</title>

    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body, html {
            margin: 0;
            padding: 0;
            height: 100%;
            font-family: 'Roboto', sans-serif;
            overflow: hidden;
        }
        /* Custom scrollbar for webkit browsers */
        .custom-scrollbar::-webkit-scrollbar {
            width: 8px;
        }
        .custom-scrollbar::-webkit-scrollbar-track {
            background: #1f2937; /* gray-800 */
        }
        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: #4b5563; /* gray-600 */
            border-radius: 4px;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover {
            background: #6b7280; /* gray-500 */
            }
        #map {
            border-radius: 0.5rem; /* rounded-lg */
        }
    </style>
</head>
<body class="bg-gray-900 text-white antialiased">

    <div class="relative w-full h-screen flex">
        <div id="info-panel" class="absolute top-0 left-0 w-full md:w-96 bg-gray-800 h-full shadow-lg transform -translate-x-full transition-transform duration-300 ease-in-out z-[1001] flex flex-col">
            <div class="flex items-center justify-between p-4 border-b border-gray-700">
                <h2 class="text-xl font-bold">Información Entidades</h2>
                <button id="close-panel-btn" class="text-gray-400 hover:text-white">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <div class="p-4">
                <div class="relative mb-4">
                    <input type="search" id="search-input" placeholder="Buscar entidad..." class="w-full px-4 py-2 text-gray-900 bg-white border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <div id="search-results" class="absolute mt-1 w-full bg-white rounded-md shadow-lg z-10 hidden"></div>
                </div>

                <div class="space-y-3">
                    <div>
                        <label for="filter-space-category" class="block text-sm font-medium text-gray-300">Tipo de Espacio</label>
                        <select id="filter-space-category" class="mt-1 block w-full px-3 py-2 bg-gray-700 border border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm text-white">
                            <option value="">Todos</option>
                        </select>
                    </div>
                    <div>
                        <label for="filter-service-type" class="block text-sm font-medium text-gray-300">Tipo de Servicio</label>
                        <select id="filter-service-type" class="mt-1 block w-full px-3 py-2 bg-gray-700 border border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm text-white">
                            <option value="">Todos</option>
                        </select>
                    </div>
                    <div>
                        <label for="filter-team-type" class="block text-sm font-medium text-gray-300">Tipo de Equipo</label>
                        <select id="filter-team-type" class="mt-1 block w-full px-3 py-2 bg-gray-700 border border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm text-white">
                            <option value="">Todos</option>
                        </select>
                    </div>
                    <div>
                        <label for="filter-team-name" class="block text-sm font-medium text-gray-300">Nombre de Equipo</label>
                        <select id="filter-team-name" class="mt-1 block w-full px-3 py-2 bg-gray-700 border border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm text-white">
                            <option value="">Todos</option>
                        </select>
                    </div>
                </div>
            </div>

            <div id="info-content" class="p-4 overflow-y-auto custom-scrollbar flex-grow">
                <div id="entity-details" class="hidden space-y-4">
                    <h2 class="text-2xl font-bold mb-4" id="entity-name"></h2>
                    <div>
                        <h3 class="font-semibold text-gray-400">Detalle</h3>
                        <p id="entity-detail"></p>
                    </div>
                    <div>
                        <h3 class="font-semibold text-gray-400">Categoría de Espacio</h3>
                        <p id="entity-space-category"></p>
                    </div>
                    <div>
                        <h3 class="font-semibold text-gray-400">Servicios/Asignaciones</h3>
                        <div id="entity-service-assignment-list" class="space-y-2 text-sm"></div>
                    </div>
                </div>
                <div id="no-entity-selected" class="text-center text-gray-500 pt-10">
                    <p>Selecciona un marcador en el mapa o usa el buscador para ver los detalles.</p>
                </div>
            </div>
            <footer class="bottom-0 left-0 w-full p-4 bg-gray-800  shadow text-center dark:bg-gray-900 dark:border-gray-900">
                <span class="text-sm text-gray-500 dark:text-gray-400">
                    <a href="#" class="hover:underline">Sistema Desarrollado por la Subsecretaría de Innovación</a>
                </span>
            </footer>
        </div>

        <div class="flex-grow h-full p-8 flex justify-center">
            <div id="map" 
                class="w-full max-w-7xl h-full" 
                data-entities="{{ json_encode($entities ?? []) }}">
            </div>
        </div>

        <button id="open-panel-btn" class="absolute top-6 left-6 z-[1000] bg-white p-2 rounded-md shadow-md text-gray-800 hover:bg-gray-100">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
        </button>

        <a href="/" class="absolute top-6 right-6 z-[1000] bg-blue-600 text-white p-2 rounded-md shadow-md hover:bg-blue-700 flex items-center space-x-2">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M9.707 14.707a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 1.414L7.414 9H15a1 1 0 110 2H7.414l2.293 2.293a1 1 0 010 1.414z" clip-rule="evenodd" />
            </svg>
            <span>Regresar</span>
        </a>
        
    </div>
    
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const initialCoords = [-33.124379672313, -64.35009104486977];
            const map = L.map('map').setView(initialCoords, 13);
            let markersLayer = L.layerGroup().addTo(map);
            let allEntities = [];
            let filteredEntities = []; // Nueva variable para las entidades filtradas
            const markers = {}; // Almacena marcadores por ID de entidad

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
            }).addTo(map);

            // Elementos del DOM
            const infoPanel = document.getElementById('info-panel');
            const openPanelBtn = document.getElementById('open-panel-btn');
            const closePanelBtn = document.getElementById('close-panel-btn');
            const searchInput = document.getElementById('search-input');
            const searchResults = document.getElementById('search-results');
            const entityDetails = document.getElementById('entity-details');
            const noEntitySelected = document.getElementById('no-entity-selected');
            const serviceAssignmentList = document.getElementById('entity-service-assignment-list');

            // Selectores de filtro
            const filterSpaceCategory = document.getElementById('filter-space-category');
            const filterServiceType = document.getElementById('filter-service-type');
            const filterTeamType = document.getElementById('filter-team-type');
            const filterTeamName = document.getElementById('filter-team-name');

            function showPanel() {
                infoPanel.classList.remove('-translate-x-full');
            }

            function hidePanel() {
                infoPanel.classList.add('-translate-x-full');
            }

            function showEntityDetails(entity) {
                document.getElementById('entity-name').textContent = entity.detail || 'Sin detalle';
                document.getElementById('entity-detail').textContent = entity.detail || 'No disponible';
                document.getElementById('entity-space-category').textContent = entity.spaceCategory || 'No disponible';
                
                serviceAssignmentList.innerHTML = ''; // Limpiar lista anterior

                if (entity.serviceAssignment && entity.serviceAssignment.length > 0) {
                    entity.serviceAssignment.forEach(item => {
                        const div = document.createElement('div');
                        div.className = 'bg-gray-700 p-2 rounded-md';

                        let content = `<p><strong class="text-blue-300">Servicio/Asignación:</strong> ${item.name || 'N/A'}</p>`;
                        if (item.serviceType) {
                            content += `<p><strong class="text-blue-300">Tipo de Servicio:</strong> ${item.serviceType}</p>`;
                        }
                        if (item.teamName !== false && item.teamName !== null && item.teamName !== undefined) {
                            content += `<p><strong class="text-blue-300">Nombre del Equipo:</strong> ${item.teamName}</p>`;
                        }
                        if (item.teamType !== false && item.teamType !== null && item.teamType !== undefined) {
                            content += `<p><strong class="text-blue-300">Tipo de Equipo:</strong> ${item.teamType}</p>`;
                        }
                        div.innerHTML = content;
                        serviceAssignmentList.appendChild(div);
                    });
                } else {
                    serviceAssignmentList.innerHTML = '<p>No hay servicios/asignaciones disponibles.</p>';
                }

                entityDetails.classList.remove('hidden');
                noEntitySelected.classList.add('hidden');
                showPanel();
            }

            function setupMarkers(entitiesToDisplay) {
                markersLayer.clearLayers();
                if (!Array.isArray(entitiesToDisplay)) return;
                
                entitiesToDisplay.forEach(entity => {
                    if (entity && entity.id && entity.latitude && entity.longitude) {
                        const marker = L.marker([entity.latitude, entity.longitude]);
                        marker.on('click', () => {
                            showEntityDetails(entity);
                        });
                        markers[entity.id] = marker; 
                        marker.addTo(markersLayer);
                    }
                });
            }

            function populateFilters() {
                const spaceCategories = new Set();
                const serviceTypes = new Set();
                const teamTypes = new Set();
                const teamNames = new Set();

                allEntities.forEach(entity => {
                    if (entity.spaceCategory) {
                        spaceCategories.add(entity.spaceCategory);
                    }
                    if (entity.serviceAssignment) {
                        entity.serviceAssignment.forEach(sa => {
                            if (sa.serviceType) {
                                serviceTypes.add(sa.serviceType);
                            }
                            if (sa.teamType !== false && sa.teamType !== null && sa.teamType !== undefined) {
                                teamTypes.add(sa.teamType);
                            }
                            if (sa.teamName !== false && sa.teamName !== null && sa.teamName !== undefined) {
                                teamNames.add(sa.teamName);
                            }
                        });
                    }
                });

                // Limpiar y poblar los selectores
                filterSpaceCategory.innerHTML = '<option value="">Todos</option>';
                Array.from(spaceCategories).sort().forEach(cat => {
                    filterSpaceCategory.innerHTML += `<option value="${cat}">${cat}</option>`;
                });

                filterServiceType.innerHTML = '<option value="">Todos</option>';
                Array.from(serviceTypes).sort().forEach(type => {
                    filterServiceType.innerHTML += `<option value="${type}">${type}</option>`;
                });

                filterTeamType.innerHTML = '<option value="">Todos</option>';
                Array.from(teamTypes).sort().forEach(type => {
                    filterTeamType.innerHTML += `<option value="${type}">${type}</option>`;
                });

                filterTeamName.innerHTML = '<option value="">Todos</option>';
                Array.from(teamNames).sort().forEach(name => {
                    filterTeamName.innerHTML += `<option value="${name}">${name}</option>`;
                });
            }

            function applyFiltersAndSearch() {
                const searchTerm = searchInput.value.toLowerCase();
                const selectedSpaceCategory = filterSpaceCategory.value;
                const selectedServiceType = filterServiceType.value;
                const selectedTeamType = filterTeamType.value;
                const selectedTeamName = filterTeamName.value;

                filteredEntities = allEntities.filter(entity => {
                    const matchesSearch = 
                        (entity.detail && entity.detail.toLowerCase().includes(searchTerm)) ||
                        (entity.spaceCategory && entity.spaceCategory.toLowerCase().includes(searchTerm)) ||
                        (entity.serviceAssignment && entity.serviceAssignment.some(sa => 
                            (sa.name && sa.name.toLowerCase().includes(searchTerm)) ||
                            (sa.serviceType && sa.serviceType.toLowerCase().includes(searchTerm)) ||
                            (sa.teamName && sa.teamName !== false && sa.teamName.toLowerCase().includes(searchTerm)) ||
                            (sa.teamType && sa.teamType !== false && sa.teamType.toLowerCase().includes(searchTerm))
                        ));

                    const matchesSpaceCategory = !selectedSpaceCategory || (entity.spaceCategory && entity.spaceCategory === selectedSpaceCategory);

                    const matchesServiceType = !selectedServiceType || (entity.serviceAssignment && entity.serviceAssignment.some(sa => sa.serviceType === selectedServiceType));
                    
                    const matchesTeamType = !selectedTeamType || (entity.serviceAssignment && entity.serviceAssignment.some(sa => sa.teamType === selectedTeamType));

                    const matchesTeamName = !selectedTeamName || (entity.serviceAssignment && entity.serviceAssignment.some(sa => sa.teamName === selectedTeamName));

                    return matchesSearch && matchesSpaceCategory && matchesServiceType && matchesTeamType && matchesTeamName;
                });

                setupMarkers(filteredEntities);
                updateSearchResults(searchTerm, filteredEntities); // Actualizar resultados de búsqueda con las entidades filtradas
            }

            function updateSearchResults(searchTerm, entitiesToDisplay) {
                searchResults.innerHTML = '';
                if (searchTerm.length === 0 || entitiesToDisplay.length === 0) {
                    searchResults.classList.add('hidden');
                    return;
                }

                entitiesToDisplay.forEach(entity => {
                    const resultItem = document.createElement('div');
                    resultItem.className = 'p-2 text-gray-800 cursor-pointer hover:bg-gray-200';
                    resultItem.textContent = entity.detail;
                    resultItem.onclick = () => {
                        const marker = markers[entity.id];
                        if (marker) {
                            map.setView(marker.getLatLng(), 16);
                        }
                        showEntityDetails(entity);
                        searchInput.value = entity.detail;
                        searchResults.classList.add('hidden');
                    };
                    searchResults.appendChild(resultItem);
                });
                searchResults.classList.remove('hidden');
            }


            // Event Listeners
            openPanelBtn.addEventListener('click', showPanel);
            closePanelBtn.addEventListener('click', hidePanel);
            searchInput.addEventListener('input', applyFiltersAndSearch); 
            filterSpaceCategory.addEventListener('change', applyFiltersAndSearch);
            filterServiceType.addEventListener('change', applyFiltersAndSearch);
            filterTeamType.addEventListener('change', applyFiltersAndSearch);
            filterTeamName.addEventListener('change', applyFiltersAndSearch);

            document.addEventListener('click', function(event) {
                const isClickInsideSearch = searchInput.contains(event.target) || searchResults.contains(event.target);
                if (!isClickInsideSearch) {
                    searchResults.classList.add('hidden');
                }
            });

            // Carga inicial
            try {
                const entitiesData = document.getElementById('map').dataset.entities;
                if (entitiesData) {
                    allEntities = JSON.parse(entitiesData);
                    console.log('Array de entidades cargadas:', allEntities); 
                    populateFilters(); // Poblar los filtros al cargar las entidades
                    applyFiltersAndSearch(); // Aplicar filtros iniciales y mostrar marcadores
                }
            } catch (e) {
                console.error("Error al procesar los datos de las entidades:", e);
            }
        });
    </script>
</body>
</html>