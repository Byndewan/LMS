{{-- Shared top bar counters for student pages that have $stats. --}}
<x-ui.stat type="streak" :value="$stats['streak']" />
<x-ui.stat type="xp" :value="$stats['xp_total']" />
