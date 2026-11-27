<section class="traffic-panel" style="margin:25px 0;padding:18px;background:#fff;border-radius:14px;">
    <h2>Website Traffic</h2>
    <p id="traffic-status">Loading live statistics...</p>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(135px,1fr));gap:12px;">
        <div style="padding:16px;background:#eef5ff;border-radius:10px;">
            <small>Today's Views</small>
            <h2 id="today-views">0</h2>
        </div>
        <div style="padding:16px;background:#eef5ff;border-radius:10px;">
            <small>Today's Visitors</small>
            <h2 id="today-visitors">0</h2>
        </div>
        <div style="padding:16px;background:#eef5ff;border-radius:10px;">
            <small>Total Views</small>
            <h2 id="total-views">0</h2>
        </div>
        <div style="padding:16px;background:#eef5ff;border-radius:10px;">
            <small>Total Visitors</small>
            <h2 id="total-visitors">0</h2>
        </div>
    </div>

    <h3 style="margin-top:25px;">Last 7 Days</h3>
    <div id="traffic-days" style="display:grid;gap:10px;"></div>

    <h3 style="margin-top:25px;">Recent Page Activity</h3>
    <div id="traffic-recent">Loading...</div>
    <small id="traffic-updated" style="display:block;margin-top:15px;color:#777;"></small>
</section>

<script>
(function () {
    const api = 'traffic-api.php';

    function setText(id, value) {
        const el = document.getElementById(id);
        if (el) el.textContent = value;
    }

    async function loadTraffic() {
        try {
            const response = await fetch(api, {cache: 'no-store'});
            if (!response.ok) throw new Error('Request failed');

            const data = await response.json();
            if (!data.success) throw new Error('Analytics unavailable');

            setText('today-views', data.today.views);
            setText('today-visitors', data.today.visitors);
            setText('total-views', data.total.views);
            setText('total-visitors', data.total.visitors);
            setText('traffic-status', 'Live statistics · Refreshes every 30 seconds');

            const days = document.getElementById('traffic-days');
            days.replaceChildren();

            data.days.forEach(day => {
                const item = document.createElement('div');
                item.style.cssText = 'padding:10px;background:#f3f6fa;border-radius:8px;';
                const label = document.createElement('strong');
                label.textContent = day.visit_date + ' — ' + day.views + ' views';
                const detail = document.createElement('div');
                detail.textContent = day.visitors + ' unique visitors';
                item.append(label, detail);
                days.appendChild(item);
            });

            const recent = document.getElementById('traffic-recent');
            recent.replaceChildren();

            if (!data.recent.length) {
                recent.textContent = 'No visits recorded yet.';
            } else {
                data.recent.forEach(entry => {
                    const item = document.createElement('div');
                    item.style.cssText = 'padding:10px;border-bottom:1px solid #eee;';
                    item.textContent = entry.page_path + ' · ' + entry.visited_at;
                    recent.appendChild(item);
                });
            }

            setText('traffic-updated', 'Last updated: ' + new Date().toLocaleTimeString());
        } catch (error) {
            setText('traffic-status', 'Could not refresh. Please check your connection or login.');
        }
    }

    loadTraffic();
    setInterval(loadTraffic, 30000);
})();
</script>
