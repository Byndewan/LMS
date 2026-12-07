{{-- Brand colour from Site Settings + the saved light/dark choice, applied before first paint. --}}
<style>{!! \App\Support\BrandColor::css(\App\Support\SiteMode::brandColor()) !!}</style>
<script>
    (function () {
        try {
            var saved = localStorage.getItem('theme');
            var dark = saved === 'dark' || (!saved && window.matchMedia('(prefers-color-scheme: dark)').matches);
            document.documentElement.classList.toggle('dark', dark);
        } catch (e) {}
    })();
</script>
