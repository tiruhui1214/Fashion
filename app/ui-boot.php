<?php
// Keep progressive-enhancement fallback controls out of the first paint only.
if (!in_array($page, ['catalog', 'product', 'newin', 'checkout', 'admin'], true))
  return;
?>
<style>
  html[data-ui-boot] .page-admin {
    background: #f1f2ef;
  }

  html[data-ui-boot] .admin-layout {
    visibility: hidden;
  }

  html[data-ui-boot] [data-product],
  html[data-ui-boot] [data-new-in-queue] {
    visibility: hidden;
  }

  html[data-ui-boot] [data-filter-surface] {
    display: none;
  }

  html[data-ui-boot] [data-address-initial="saved"] [data-new-address-details] {
    display: none;
  }
</style>
<script>
  (() => {
    const root = document.documentElement;
    root.setAttribute('data-ui-boot', '');
    const reveal = () => root.removeAttribute('data-ui-boot');
    // Deferred scripts initialise the controls before DOMContentLoaded.
    // No JS: no attribute is added. Slow/failed JS: always reveal the fallback.
    const fallback = setTimeout(reveal, 2500);
    document.addEventListener('DOMContentLoaded', () => { clearTimeout(fallback); reveal(); }, { once: true });
    window.addEventListener('pageshow', reveal, { once: true });
  })();
</script>