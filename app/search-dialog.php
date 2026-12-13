<dialog class="search-dialog" data-search-dialog aria-labelledby="search-dialog-title"
    data-search-api="<?= e(url('search_api')) ?>">
    <div class="search-dialog-head"><button type="button" data-search-close aria-label="Close search">×</button></div>
    <h2 id="search-dialog-title">Find your next favourite.</h2>
    <form action="index.php" method="get" data-search-form><input type="hidden" name="page" value="catalog"><label
            for="search-dialog-input">Search pieces, colours and occasions</label>
        <div class="search-input-row"><input id="search-dialog-input" name="search" type="search" maxlength="100"
                autocomplete="off" role="combobox" aria-autocomplete="list" aria-controls="search-suggestions"
                aria-expanded="false" data-search-input><button class="btn">Search</button></div>
    </form>
    <p class="search-status" data-search-status role="status" aria-live="polite">Enter at least 2 characters.</p>
    <ul id="search-suggestions" class="search-suggestions" role="listbox" aria-label="Product suggestions"
        data-search-results></ul>
    <a class="text-link" href="<?= e(url('catalog')) ?>" data-search-all>Explore the collection ↗</a>
</dialog>