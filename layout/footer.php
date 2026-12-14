      </div>
    </div>
  </main>

  <script>
  (function () {
    const btnBell = document.getElementById('btn-bell');
    const dropdown = document.getElementById('notif-dropdown');
    const countEl = document.getElementById('bell-count');
    const listEl = document.getElementById('notif-list');
    const markAllBtn = document.getElementById('btn-notif-read-all');
    const baseUrl = <?= json_encode(BASE_URL) ?>;

    if (!btnBell || !dropdown) return;

    btnBell.addEventListener('click', function (e) {
      e.stopPropagation();
      dropdown.classList.toggle('open');
    });

    document.addEventListener('click', function (e) {
      if (!dropdown.contains(e.target) && !btnBell.contains(e.target)) {
        dropdown.classList.remove('open');
      }
    });

    function bindItemClicks() {
      if (!listEl) return;
      listEl.querySelectorAll('.notif-item[data-nid]').forEach(function (a) {
        a.addEventListener('click', function () {
          const nid = Number(a.dataset.nid || 0);
          if (nid > 0) {
            navigator.sendBeacon
              ? navigator.sendBeacon(baseUrl + '/api/notifications.php?action=read', new Blob([JSON.stringify({ id: nid })], { type: 'application/json' }))
              : fetch(baseUrl + '/api/notifications.php?action=read', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id: nid }), keepalive: true });
          }
        });
      });
    }
    bindItemClicks();

    if (markAllBtn) {
      markAllBtn.addEventListener('click', async function () {
        await fetch(baseUrl + '/api/notifications.php?action=read_all', { method: 'POST' });
        if (countEl) {
          countEl.textContent = '0';
          countEl.classList.add('hidden');
        }
        listEl.querySelectorAll('.notif-item.unread').forEach(function (el) {
          el.classList.remove('unread');
          const d = el.querySelector('.notif-dot');
          if (d) d.remove();
        });
      });
    }

    function escHtml(s) {
      return String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    async function refreshNotifications() {
      try {
        const res = await fetch(baseUrl + '/api/notifications.php?action=list');
        if (!res.ok) return;
        const data = await res.json();
        if (!data.ok) return;
        const n = Number(data.unread_count || 0);
        if (countEl) {
          countEl.textContent = n > 99 ? '99+' : String(n);
          countEl.classList.toggle('hidden', n <= 0);
        }
        if (listEl) {
          if (!data.items || !data.items.length) {
            listEl.innerHTML = '<div class="notif-empty">Belum ada notifikasi baru.</div>';
          } else {
            listEl.innerHTML = data.items.map(function (it) {
              const unread = Number(it.is_read) === 0;
              const dt = String(it.created_at || '').slice(5, 16).replace('T', ' ');
              return '<a href="' + baseUrl + escHtml(it.link) + '" class="notif-item ' + (unread ? 'unread' : '') + '" data-nid="' + Number(it.id) + '">' +
                '<div class="notif-item-title"><span>' + escHtml(it.title) + '</span>' + (unread ? '<span class="notif-dot"></span>' : '') + '</div>' +
                '<div class="notif-item-msg">' + escHtml(it.message) + '</div>' +
                '<div class="notif-item-time">' + escHtml(dt) + '</div>' +
              '</a>';
            }).join('');
            bindItemClicks();
          }
        }
      } catch (err) {}
    }

    setInterval(refreshNotifications, 25000);
  })();
  </script>
</body>
</html>
