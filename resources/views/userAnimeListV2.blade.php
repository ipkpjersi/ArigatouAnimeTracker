<x-app-layout>
    <x-slot name="title">
        {{ config('app.name', 'Laravel') }} - User Anime List V2 for {{ $username }}
    </x-slot>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            User Anime List V2 for {{ $username }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-[1700px] mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-xs sm:rounded-lg">
                <div id="clearModal" class="fixed top-0 left-0 w-full h-full bg-black/50 flex justify-center items-center z-50 hidden overflow-y-auto">
                    <div class="bg-white dark:bg-gray-700 rounded-sm relative w-128 h-64">
                        <button id="closeModal" class="absolute top-2 right-4 bg-red-500 text-white p-2 pl-4 pr-4 mb-2 rounded-sm">X</button>
                        <div class="p-4 mt-10">
                            <p id="clearAnimeText"></p>
                            <div class="flex items-center mt-2">
                              <input type="checkbox" id="confirmCheckbox">
                              <label for="confirmCheckbox" class="ml-2">I understand the consequences</label>
                            </div>
                            <input type="text" id="confirmUsername" placeholder="Enter your username to confirm" class="bg-white dark:bg-gray-800 mt-3 w-full">
                            <button id="confirmClear" class="bg-red-500 text-white p-2 pl-6 pr-6 rounded-sm mt-4">Yes</button>
                            <button id="cancelClear" class="bg-gray-500 text-white p-2 pl-6 pr-6 rounded-sm mt-4 ml-3">No</button>
                            <div id="errorText" class="text-red-500 hidden mt-1"></div>
                        </div>
                    </div>
                </div>
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    {{-- The query string (status, showallanime, page, size, search) is kept in step with the table by saveTableStateToUrl() --}}
                    <form id="userAnimeListV2Form" action="{{ route('user.anime.update.v2', ['username' => $username] + request()->query()) }}" method="POST">
                        @csrf
                        <table id="userAnimeTable" class="min-w-full">
                            <thead>
                                <tr>
                                    @if ($show_anime_list_number)
                                        <th>#</th>
                                    @endif
                                    @if (auth()->user() != null && strtolower(auth()->user()->username) === strtolower($username))
                                        <th class="w-8"></th>
                                    @endif
                                    <th>Picture</th>
                                    <th>Name</th>
                                    <th>Type</th>
                                    <th>Status</th>
                                    <th>Watch Status</th>
                                    <th>Progress</th>
                                    <th>Score</th>
                                    @if (auth()->user() != null && strtolower(auth()->user()->username) === strtolower($username))
                                        <th>Sort Order</th>
                                    @endif
                                    <th>Episodes</th>
                                    <th>Season</th>
                                    <th>Year</th>
                                    <th>Notes</th>
                                    @if (auth()->user() != null && strtolower(auth()->user()->username) === strtolower($username))
                                        <th>Delete</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                <!-- DataTables will auto-populate this section based on the data returned from the server -->
                            </tbody>
                        </table>
                        @if (auth()->user() != null && strtolower(auth()->user()->username) === strtolower($username) && $userAnimeCount > 0)
                            <button type="submit" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-sm mt-4">
                                Save Changes
                            </button>
                            @if (session()->has('message'))
                                <span class="ml-2">{{ session()->get('message') }}</span>
                            @endif
                        @endif
                    </form>
                    @if (auth()->user() != null && strtolower(auth()->user()->username) === strtolower($username))
                        <form id="showAllAnimeForm" action="{{ route('user.anime.list.v2', ['username' => $username] + request()->query()) }}" method="GET" class="mb-3 mt-4">
                            @foreach(request()->except('showallanime') as $key => $value)
                                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                            @endforeach
                            <input type="checkbox" name="showallanime" value="1" onchange="this.form.submit()" {{ request('showallanime') ? 'checked' : '' }}> Show All Anime
                        </form>
                    @endif
                    @if (auth()->user() != null && strtolower(auth()->user()->username) === strtolower($username))
                        <div class="flex flex-col md:flex-row">
                            <a href="{{ route('import.animelist') }}">
                                <button type="button" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-sm mt-4">
                                    Import from MyAnimeList and More
                                </button>
                            </a>
                            <a href="{{ route('export.animelist') }}">
                                <button type="button" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-sm mt-4 md:ml-2">
                                    Export to MyAnimeList and More
                                </button>
                            </a>
                            @if (auth()->user()->show_clear_anime_list_button)
                                <form id="clearForm" class="inline-block" action="{{ route('user.anime.clear', ['username' => $username]) }}" method="post">
                                    @csrf
                                    <button type="button" id="clearListBtn" class="bg-red-500 hover:bg-red-700 text-white font-bold py-2 px-4 rounded-sm mt-4 md:ml-2">
                                        Clear Anime List
                                    </button>
                                </form>
                            @endif
                            @if (auth()->user()->show_clear_anime_list_sort_orders_button)
                                <form id="clearSortOrdersForm" class="inline-block" action="{{ route('user.anime.clearSortOrders', ['username' => $username]) }}" method="post">
                                    @csrf
                                    <button type="button" id="clearSortOrdersBtn" class="bg-red-500 hover:bg-red-700 text-white font-bold py-2 px-4 rounded-sm mt-4 md:ml-2">
                                        Delete Anime List Sort Orders
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
    <script>
        function deleteAnime(animeId, event) {
            axios.post(`/anime/${animeId}/delete-from-list/false`, {
                _token: '{{ csrf_token() }}',
                _method: 'DELETE'
            })
            .then(function (response) {
                location.reload();
            })
            .catch(function (error) {
                alert('Error removing anime. Please try again: ' + error);
                console.log('Error removing anime. Please try again: ' + error);
            });
        }
        function swapAndSubmitSortOrder(button, direction, event) {
            event.preventDefault(); // Prevent default form submission
            // Use the clicked button's own row. Looking it up by row id broke past page 1, because the row ids count
            // across all pages while the button only knew its position on the current page.
            const currentRow = button.closest('tr');
            const adjacentRow = direction === 'up' ? currentRow.previousElementSibling : currentRow.nextElementSibling;
            const currentSortOrderInput = currentRow.querySelector('[name="sort_order[]"]');
            // If there's an adjacent row with a sort_order input, swap values
            if (adjacentRow && adjacentRow.querySelector('[name="sort_order[]"]') && adjacentRow.querySelector('[name="sort_order[]"]').value > 0) {
                const adjacentSortOrderInput = adjacentRow.querySelector('[name="sort_order[]"]');
                // Parse the sort_order values as integers for proper comparison
                const currentSortOrderValue = parseInt(currentSortOrderInput.value, 10);
                const adjacentSortOrderValue = parseInt(adjacentSortOrderInput.value, 10);
                    // Perform the swap
                    currentSortOrderInput.value = adjacentSortOrderValue;
                    adjacentSortOrderInput.value = currentSortOrderValue;
            } /*else { //Comment this out since we only want to swap if there is an adjacent row, otherwise we end up with a list of two with a sort_order 4 followed by 5, clicking up on sort_order 4 results in both getting 5.
                // Adjust the sort_order for the current row if there's no adjacent row
                if (direction === 'up') {
                    currentSortOrderInput.value = Math.max(1, (parseInt(currentSortOrderInput.value) || 0) + 1);
                } else { // Assuming 'down' direction should also not decrease below 1
                    currentSortOrderInput.value = Math.max(1, (parseInt(currentSortOrderInput.value) || 0) - 1);
                }
            }*/
            // Submit the form to update the server
            currentRow.closest('form').submit();
        }
    </script>
    <style>
        .drag-handle {
            cursor: move;
            touch-action: none;
        }
        .drag-handle:hover {
            color: #9ca3af;
        }
        .reorder-processing {
            opacity: 0.4;
        }
    </style>
    <script type="module">
        import '/js/jquery.doubleScroll.js';
        import '/js/jquery.dataTables.yadcf.js';
        import '/js/dataTables.colReorder.min.js';
        $(document).ready(function() {
            $('.double-scroll').doubleScroll();
            var watchStatusMap = @json($watchStatusMap);
            var completedStatusId = null;
            @foreach ($watchStatuses as $status)
                @if ($status->status === 'COMPLETED')
                    completedStatusId = {{ $status->id }};
                @endif
            @endforeach

            let columns = [];
            if ("{{ $show_anime_list_number }}" == "1") {
                columns.push({ data: null, searchable: false, orderable: false, defaultContent: '', targets: 0 });
            }

            // Add drag handle column for owner
            if ('{{ strtolower(auth()->user()?->username ?? '') }}' === '{{ strtolower($username) }}') {
                columns.push({
                    data: 'watch_status_id',
                    name: 'drag_handle',
                    orderable: false,
                    searchable: false,
                    render: function(data, type, row) {
                        const isCompleted = data == completedStatusId;
                        if (isCompleted) {
                            return '<span class="drag-handle text-xl text-gray-600 dark:text-gray-400 hover:text-gray-400 dark:hover:text-gray-300" style="cursor: move;">⋮⋮</span>';
                        } else {
                            return '<span class="text-xl text-gray-400 dark:text-gray-600" style="cursor: not-allowed;">•</span>';
                        }
                    }
                });
            }

            columns.push(
                { data: 'thumbnail', name: 'thumbnail', searchable: false, render: function(data, type, row) {
                    return '<span style="display:none">' + row.id  + '</span>' + '<img src="'+data+'" alt="'+row.title+' thumbnail" width="50" height="50" onerror="this.onerror=null; this.src=\'{{ asset('img/notfound.gif') }}\'">' + '<input type="hidden" name="anime_id[]" value="'+row.anime_id+'">';
                }},
                { data: 'title', name: 'title', render: function(data, type, row) {
                    return '<a href="/anime/' + row.anime_id + '">' + data + '</a>';
                }},
                { data: 'anime_type.type', name: 'anime_type.type', searchable: 'false' },  // Adjust based on actual returned data structure
                { data: 'anime_status.status', name: 'anime_status.status', searchable: 'false' }, // Adjust based on actual returned data structure
                { data: 'watch_status_id', name: 'watch_status_id', searchable: 'false', render: function(data, type, row) {
                    //console.log("watch_status_id data" + data);
                    if('{{ strtolower(auth()->user()?->username ?? '') }}' === '{{ strtolower($username) }}') {
                        var options = '';
                        options += options += '<option value="">Pick an option...</option>';
                        options += '@foreach ($watchStatuses as $status) <option value="{{ $status->id }}" ' + (data === {{ $status->id }} ? 'selected' : '') + '>{{ $status->status }}</option> @endforeach';
                        return '<select name="watch_status_id[]" class="border rounded-sm w-[151px] py-2 px-3 dark:bg-gray-800" style="padding-right: 36px">' + options + '</select>';
                    } else {
                        return watchStatusMap[data] || 'UNKNOWN';
                    }
                }},
                {
                    data: 'progress',
                    name: 'progress',
                    searchable: false,
                    render: function(data, type, row) {
                        if('{{ strtolower(auth()->user()?->username ?? '') }}' === '{{ strtolower($username) }}') {
                            var options = '';
                            options += '<option value="">Pick an option...</option>';
                            for(var i = 1; i <= row.episodes; i++) {
                                options += '<option value="'+i+'" '+(data == i ? 'selected' : '')+'>'+i+'</option>';
                            }
                            return '<select name="progress[]" class="border rounded-sm w-full py-2 px-3 dark:bg-gray-800" style="padding-right: 36px">' + options + '</select>';
                        } else {
                            return data || '0';
                        }
                    }
                },
                {
                    data: 'score',
                    name: 'score',
                    searchable: false,
                    render: function(data, type, row) {
                        if('{{ strtolower(auth()->user()?->username ?? '') }}' === '{{ strtolower($username) }}') {
                            var options = '';
                            options += '<option value="">Pick an option...</option>';
                            for(var i = 1; i <= 10; i++) {
                                options += '<option value="'+i+'" '+(data == i ? 'selected' : '')+'>'+i+'</option>';
                            }
                            return '<select name="score[]" class="border rounded-sm w-[70px] py-2 px-3 dark:bg-gray-800" style="padding-right: 36px">' + options + '</select>';
                        } else {
                            return data || 'UNKNOWN';
                        }
                    }
                }
            );

            if ('{{ strtolower(auth()->user()?->username ?? '') }}' === '{{ strtolower($username) }}') {
                columns.push({
                    data: 'sort_order',
                    name: 'sort_order',
                    searchable: false,
                    render: function(data, type, row, meta) {
                        return `
                            <div style="display: flex; align-items: center;">
                                <input type="number" min="1" name="sort_order[]" value="${data}" class="border rounded-sm w-24 py-2 px-3 dark:bg-gray-800">
                                <!-- Up Arrow -->
                                <button onclick="swapAndSubmitSortOrder(this, 'up', event)" class="ml-2 text-gray-600 hover:text-gray-800">⬆️</button>
                                <!-- Down Arrow -->
                                <button onclick="swapAndSubmitSortOrder(this, 'down', event)" class="ml-2 text-gray-600 hover:text-gray-800">⬇️</button>
                            </div>
                        `;
                    }
                });
            }
            columns.push(
                {
                    data: 'episodes',
                    name: 'episodes',
                    searchable: false
                },
                {
                    data: 'season',
                    name: 'season',
                    searchable: false
                },
                {
                    data: 'year',
                    name: 'year',
                    searchable: false
                },
            );

            columns.push({
                data: 'notes', // assuming 'notes' is the key that holds the notes data
                name: 'notes',
                searchable: false,
                render: function(data, type, row) {
                    if('{{ strtolower(auth()->user()?->username ?? '') }}' === '{{ strtolower($username) }}') {
                        // If the user matches, make textarea editable
                        return '<textarea name="notes[]" class="border rounded-sm py-2 px-3 dark:bg-gray-800">' + (data ? data : '') + '</textarea>';
                    } else {
                        // If the user doesn't match, make textarea read-only
                        return '<textarea name="notes[]" class="border rounded-sm py-2 px-3 dark:bg-gray-800" readonly>' + (data ? data : '') + '</textarea>';
                    }
                }
            });

            if ('{{ strtolower(auth()->user()?->username ?? '') }}' === '{{ strtolower($username) }}') {
                columns.push({
                    data: 'anime_id',
                    name: 'delete',
                    orderable: false,
                    searchable: false,
                    render: function (data, type, row) {
                        return '<button type="button" onclick="deleteAnime(' + data + ', event)" class="bg-red-500 hover:bg-red-700 text-white font-bold py-1 px-3 rounded-sm">Delete</button>';
                    }
                });
            }
            //We cannot use datatables responsive for this because it injects additional rows which breaks updating our user anime list.
            let urlParams = new URLSearchParams(window.location.search);
            let showAllAnimeQueryParam = urlParams.get('showallanime') === '1';
            let isUserAuthenticatedAndMatching = '{{ Auth::check() && strtolower(Auth::user()->username) === strtolower($username) }}' === '1';
            let showAllAnime = showAllAnimeQueryParam && isUserAuthenticatedAndMatching ? '1' : '0';
            let customUrl = new URL('{{ route('user.anime.list.data.v2', ['username' => $username]) }}', window.location.origin);
            // Construct the URL with the showallanime parameter
            if (showAllAnime === '1') {
                customUrl.searchParams.set('showallanime', '1');
            }
            // Check if the status parameter is set and add it to the URL
            let statusParam = urlParams.get('status');
            if (statusParam !== null && statusParam !== "") {
                customUrl.searchParams.set('status', statusParam);
            }

            // The table's page, page size and search are kept in the page URL (status and showallanime already are),
            // so they survive Save Changes, the sort arrows, deleting an anime and the table being rebuilt on resize.
            const tableStateParams = ['page', 'size', 'search'];
            const allowedPageSizes = [10, 25, 50, 100]; // DataTables' default page size menu
            const defaultPageSize = 10;

            function getTableStateFromUrl() {
                const params = new URLSearchParams(window.location.search);
                const size = parseInt(params.get('size'), 10);
                const pageLength = allowedPageSizes.includes(size) ? size : defaultPageSize;
                const page = Math.max(1, parseInt(params.get('page'), 10) || 1);

                return {
                    pageLength: pageLength,
                    displayStart: (page - 1) * pageLength,
                    search: params.get('search') ?? '',
                };
            }

            function saveTableStateToUrl(dataTable) {
                const info = dataTable.page.info();
                const search = dataTable.search();
                const url = new URL(window.location.href);

                // Leave out values that are already the default to keep the URL short
                if (info.page > 0) {
                    url.searchParams.set('page', info.page + 1);
                } else {
                    url.searchParams.delete('page');
                }
                if (info.length !== defaultPageSize) {
                    url.searchParams.set('size', info.length);
                } else {
                    url.searchParams.delete('size');
                }
                if (search !== '') {
                    url.searchParams.set('search', search);
                } else {
                    url.searchParams.delete('search');
                }
                history.replaceState(null, '', url);

                // Save Changes and the sort arrows post with the same query string, so the controller redirects back to it
                const form = document.getElementById('userAnimeListV2Form');
                if (form) {
                    const formAction = new URL(form.action);
                    formAction.search = url.search;
                    form.action = formAction.toString();
                }

                // The Show All Anime form carries the query string in hidden inputs rendered at page load, so keep the
                // table ones current. page is dropped since showing more or fewer anime should start from page 1.
                const showAllForm = document.getElementById('showAllAnimeForm');
                if (showAllForm) {
                    tableStateParams.forEach(function(param) {
                        let input = showAllForm.querySelector(`input[type="hidden"][name="${param}"]`);
                        const value = param === 'page' ? null : url.searchParams.get(param);
                        if (value === null) {
                            input?.remove();
                            return;
                        }
                        if (!input) {
                            input = document.createElement('input');
                            input.type = 'hidden';
                            input.name = param;
                            showAllForm.prepend(input);
                        }
                        input.value = value;
                    });
                }
            }

            function resetTableState() {
                const url = new URL(window.location.href);
                tableStateParams.forEach(param => url.searchParams.delete(param));
                window.location.href = url.toString();
            }

            function initDataTable(scrollWidth) {
                let colReorder = [];
                let order = [];
                let isOwner = '{{ strtolower(auth()->user()?->username ?? '') }}' === '{{ strtolower($username) }}';
                let hasNumberColumn = "{{ $show_anime_list_number }}" == "1";

                // Adjust column indices based on whether owner is viewing (drag handle adds a column)
                if (hasNumberColumn) {
                    if (isOwner) {
                        order = [[9, 'asc'], [8, 'asc'], [2, 'asc']];
                    } else {
                        order = [[8, 'asc'], [7, 'asc'], [1, 'asc']];
                    }
                } else {
                    if (isOwner) {
                        order = [[8, 'asc'], [7, 'asc'], [1, 'asc']];
                    } else {
                        order = [[7, 'asc'], [6, 'asc'], [0, 'asc']];
                    }
                }

                if ($(window).width() <= 640) {
                    if (hasNumberColumn) {
                        if (isOwner) {
                            // 15 Columns: #, Drag, Picture, Name, Type, Status, Watch Status, Progress, Score, Sort Order, Episodes, Season, Year, Notes, Delete
                            // Mobile order: #, Drag, Picture, Name, Score, Season, Year, Type, Status, Watch Status, Progress, Episodes, Sort Order, Notes, Delete
                            colReorder = [0, 1, 2, 3, 8, 11, 12, 4, 5, 6, 7, 10, 9, 13, 14];
                        } else {
                            // 12 Columns: #, Picture, Name, Type, Status, Watch Status, Progress, Score, Episodes, Season, Year, Notes
                            // Mobile order: #, Picture, Name, Score, Year, Season, Type, Status, Watch Status, Progress, Episodes, Notes
                            colReorder = [0, 1, 2, 7, 10, 9, 3, 4, 5, 6, 8, 11];
                        }
                    } else {
                        if (isOwner) {
                            // 14 Columns: Drag, Picture, Name, Type, Status, Watch Status, Progress, Score, Sort Order, Episodes, Season, Year, Notes, Delete
                            // Mobile order: Drag, Picture, Name, Score, Season, Year, Type, Status, Watch Status, Progress, Episodes, Sort Order, Notes, Delete
                            colReorder = [0, 1, 2, 7, 10, 11, 3, 4, 5, 6, 9, 8, 12, 13];
                        } else {
                            // 11 Columns: Picture, Name, Type, Status, Watch Status, Progress, Score, Episodes, Season, Year, Notes
                            // Mobile order: Picture, Name, Score, Year, Season, Type, Status, Watch Status, Progress, Episodes, Notes
                            colReorder = [0, 1, 6, 9, 8, 2, 3, 4, 5, 7, 10];
                        }
                    }
                }
                let tableState = getTableStateFromUrl();
                let dtConfig = {
                    processing: true,
                    serverSide: true,
                    order: order,
                    ajax: customUrl.toString(),
                    columns: columns,
                    pageLength: tableState.pageLength,
                    displayStart: tableState.displayStart,
                    search: { search: tableState.search },
                    initComplete: function() {
                        // A plain reload would now restore the page, size and search from the URL, so drop them instead
                        let resetBtn = $('<button type="button" id="resetFilters" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-sm mr-4">Reset Filters</button>');
                        resetBtn.on('click', resetTableState);
                        $('#userAnimeTable_filter').prepend(resetBtn);
                    },
                    scrollX: scrollWidth,
                    bScrollCollapse: true,
                    createdRow: function(row, data, dataIndex) {
                        // Calculate the overall index based on the current page and data index
                        let pageIndex = $('#userAnimeTable').DataTable().page.info().page;
                        let pageSize = $('#userAnimeTable').DataTable().page.info().length;
                        let overallIndex = pageIndex * pageSize + dataIndex + 1;

                        // Assign the ID to the row and watch status data
                        $(row).attr('id', 'row-' + overallIndex);
                        $(row).attr('data-watch-status', data.watch_status_id);
                        $(row).attr('data-anime-id', data.anime_id);
                        $(row).attr('data-sort-order', data.sort_order);
                    }
                };

                // Only add colReorder if we have an order array
                if (colReorder.length > 0) {
                    dtConfig.colReorder = {
                        order: colReorder
                    };
                }

                // Add rowReorder for owner only
                if ('{{ strtolower(auth()->user()?->username ?? '') }}' === '{{ strtolower($username) }}') {
                    dtConfig.rowReorder = {
                        selector: '.drag-handle',
                        dataSrc: 'sort_order',
                        snapX: true
                    };
                }

                let dataTable = $('#userAnimeTable').DataTable(dtConfig);

                // Add row-reorder event handler for owner
                if ('{{ strtolower(auth()->user()?->username ?? '') }}' === '{{ strtolower($username) }}') {
                    dataTable.on('row-reorder', function(e, diff, edit) {
                        // Only process if there were actual changes
                        if (diff.length === 0) return;

                        // Get all current rows with their data
                        let currentRows = [];
                        dataTable.rows({ page: 'current' }).every(function() {
                            let data = this.data();
                            let node = this.node();
                            currentRows.push({
                                data: data,
                                watchStatus: $(node).attr('data-watch-status'),
                                animeId: data.anime_id,
                                sortOrder: data.sort_order
                            });
                        });

                        // Create new array to hold reordered items
                        let reorderedRows = [...currentRows];

                        // Apply the diff - move items from oldPosition (array index) to newPosition
                        diff.forEach(function(change) {
                            reorderedRows[change.newPosition] = currentRows[change.oldPosition];
                        });

                        // Extract completed anime in new order
                        let newOrder = [];
                        let minSortOrder = null;

                        reorderedRows.forEach(function(row) {
                            if (row.watchStatus == completedStatusId && row.animeId) {
                                newOrder.push(parseInt(row.animeId));

                                // Track the minimum sort_order
                                if (row.sortOrder && row.sortOrder !== null) {
                                    if (minSortOrder === null || row.sortOrder < minSortOrder) {
                                        minSortOrder = row.sortOrder;
                                    }
                                }
                            }
                        });

                        // Use the minimum sort_order - 1 as the offset
                        let pageOffset = minSortOrder ? minSortOrder - 1 : 0;

                        // Send AJAX request to update order
                        if (newOrder.length > 0) {
                            saveRowOrder(newOrder, pageOffset, dataTable);
                        }
                    });
                }

                // Update index on draw callback so the number in list is always shown when enabled
                dataTable.on('draw', function() {
                    // If the page from the URL no longer exists (e.g. rows left a status filter after saving), go to the last page
                    let info = dataTable.page.info();
                    if (info.pages > 0 && info.page >= info.pages) {
                        dataTable.page('last').draw('page');
                        return;
                    }
                    saveTableStateToUrl(dataTable);

                    if ("{{ $show_anime_list_number }}" == "1") {
                        dataTable.rows().every(function(rowIdx, tableLoop, rowLoop) {
                            this.nodes().to$().find('td:first').html(this.index() + 1);
                        });
                    }
                });
                return dataTable;
            }

            // Function to save row order via AJAX
            function saveRowOrder(animeIds, pageOffset, dataTable) {
                const username = '{{ $username }}';

                axios.post(`/animelist/${username}/reorder`, {
                    anime_ids: animeIds,
                    page_offset: pageOffset,
                    _token: '{{ csrf_token() }}'
                })
                .then(function(response) {
                    // Reload the DataTable to fetch updated data from server
                    dataTable.ajax.reload(null, false); // false = stay on current page
                })
                .catch(function(error) {
                    console.error('Error updating order:', error);
                    alert('Failed to save new order. Please refresh the page.');
                    location.reload();
                });
            }

            // Initial DataTable initialization
            let initialScrollWidth = window.innerWidth < 1700 ? "100%" : "";
            let dataTable = initDataTable(initialScrollWidth);

            // Resize event listener to reinitialize DataTable
            window.addEventListener("resize", function() {
                let newScrollWidth = window.innerWidth < 1700 ? "100%" : "";

                // Check if scrollWidth needs to be updated
                if (newScrollWidth !== initialScrollWidth) {
                    // Destroy the current DataTable instance
                    dataTable.destroy();

                    // Reinitialize the DataTable with the new sScrollX value
                    dataTable = initDataTable(newScrollWidth);

                    // Update the initialScrollWidth for the next resize event
                    initialScrollWidth = newScrollWidth;
                }
            });
        });
        document.addEventListener("DOMContentLoaded", function() {
            const clearListBtn = document.getElementById("clearListBtn");
            const clearSortOrdersBtn = document.getElementById("clearSortOrdersBtn");
            const clearModal = document.getElementById("clearModal");
            const confirmClear = document.getElementById("confirmClear");
            const cancelClear = document.getElementById("cancelClear");
            const clearForm = document.getElementById("clearForm");
            const clearSortOrdersForm = document.getElementById("clearSortOrdersForm");
            const confirmUsername = document.getElementById("confirmUsername");
            const confirmCheckbox = document.getElementById("confirmCheckbox");
            const errorText = document.getElementById("errorText");
            const closeModal = document.getElementById("closeModal");

            var username = @json(Auth::user()->username ?? "whyisitnull");

            let errorTimeout;
            let focusableElements = 'button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])';
            let firstFocusableElement = clearModal.querySelectorAll(focusableElements)[0];
            let focusableContent = clearModal.querySelectorAll(focusableElements);
            let lastFocusableElement = focusableContent[focusableContent.length - 1];
            if (clearListBtn) {
                clearListBtn.addEventListener("click", function(event) {
                    event.preventDefault();
                    document.getElementById("clearAnimeText").innerText = "Are you sure you want to delete your anime list?";
                    document.body.style.overflow = 'hidden';
                    clearModal.classList.remove("hidden");
                    confirmClear.onclick = function() {
                        if (!confirmCheckbox.checked) {
                            showError("Please check the confirmation box.");
                            return;
                        }
                        if (confirmUsername.value !== username) {
                            showError("Username does not match.");
                            return;
                        }
                        // Submit the clearSortOrdersForm instead of clearForm
                        clearForm.submit();
                    }
                    firstFocusableElement.focus(); // Set focus on the first focusable element
                });
            }

            if (clearSortOrdersBtn) {
                clearSortOrdersBtn.addEventListener("click", function(event) {
                    event.preventDefault();
                    document.getElementById("clearAnimeText").innerText = "Are you sure you want to delete your anime list sort orders?";
                    document.body.style.overflow = 'hidden';
                    clearModal.classList.remove("hidden");
                    confirmClear.onclick = function() {
                        if (!confirmCheckbox.checked) {
                            showError("Please check the confirmation box.");
                            return;
                        }
                        if (confirmUsername.value !== username) {
                            showError("Username does not match.");
                            return;
                        }
                        // Submit the clearSortOrdersForm instead of clearForm
                        clearSortOrdersForm.submit();
                    }
                    firstFocusableElement.focus(); // Set focus on the first focusable element
                });
            }

            if (confirmClear) {
                confirmClear.addEventListener("click", function() {
                    clearTimeout(errorTimeout); // Clear previous timeout if exists

                    if (!confirmCheckbox.checked) {
                        showError("Please check the confirmation box.");
                        return;
                    }

                    if (confirmUsername.value !== username) {
                        showError("Username does not match.");
                        return;
                    }

                    clearForm.submit();
                });
            }

            if (cancelClear) {
                cancelClear.addEventListener("click", closeModalAction);
            }

            window.addEventListener("click", function(event) {
                if (event.target === clearModal) {
                    closeModalAction();
                }
            });

            window.addEventListener("keydown", function(e) {
                if (e.key === "Escape") {
                    closeModalAction();
                }

                // Focus trapping logic
                let isTabPressed = e.key === 'Tab' || e.keyCode === 9;

                if (!isTabPressed) {
                    return;
                }

                if (e.shiftKey) {
                    if (document.activeElement === firstFocusableElement) {
                        lastFocusableElement.focus();
                        e.preventDefault();
                    }
                } else {
                    if (document.activeElement === lastFocusableElement) {
                        firstFocusableElement.focus();
                        e.preventDefault();
                    }
                }
            });

            function closeModalAction() {
                document.body.style.overflow = 'auto';
                clearModal.classList.add("hidden");
                errorText.classList.add("hidden");
            }

            function showError(message) {
                errorText.textContent = message;
                errorText.classList.remove("hidden");
                errorTimeout = setTimeout(() => {
                    errorText.classList.add("hidden");
                }, 3000);
            }

            if (closeModal) {
                closeModal.addEventListener("click", closeModalAction);
            }
        });
    </script>
</x-app-layout>
