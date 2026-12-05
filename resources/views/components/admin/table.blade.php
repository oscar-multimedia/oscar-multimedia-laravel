<div {{ $attributes->merge(['class' => 'admin-card']) }}>
    @isset($toolbar)
        <div class="admin-table-toolbar">
            {{ $toolbar }}
        </div>
    @endisset

    <div data-filter-results>
        <div class="table-responsive">
            <table class="table admin-table align-middle">
                @isset($head)
                    <thead>
                        {{ $head }}
                    </thead>
                @endisset
                <tbody>
                    {{ $body ?? $slot }}
                </tbody>
            </table>
        </div>

        @isset($footer)
            <div class="px-3 py-2 border-top" style="border-color: var(--admin-border) !important; background-color: var(--admin-bg);">
                {{ $footer }}
            </div>
        @endisset
    </div>
</div>
