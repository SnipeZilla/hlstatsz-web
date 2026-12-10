const Fetch = {
    defaultId: null,
    _ctrl: new Map(),

    ini(id) {
        this.defaultId = id;
    },

    async run(url, el = null, his = true) {

        if (!el && this.defaultId) {
            el = document.getElementById(this.defaultId);
        } else if (el && document.getElementById(el)) {
            el = document.getElementById(el);
        }

        const key = el ?? '__root__';
        this._ctrl.get(key)?.abort();
        const ctrl = new AbortController();
        this._ctrl.set(key, ctrl);

        if (his) {
            if (!history.state?.fetchUrl) {
                history.replaceState({ fetchUrl: location.href, fetchTarget: el?.id ?? null }, "");
            }
            history.pushState({ fetchUrl: url, fetchTarget: el?.id ?? null }, "", url + location.hash);
        }

        if (el) {
            el.classList.add("is-loading");
        }

        try {
            const response = await fetch(url, {
                signal: ctrl.signal,
                headers: {
                    "X-Requested-With": "XMLHttpRequest"
                }
            });

            if (!response.ok) throw new Error(await response.text());

            const reader  = response.body.getReader();
            const decoder = new TextDecoder("utf-8");

            let buffer = "";
            let lastUpdate = 0;

            while (true) {
                const { done, value } = await reader.read();
                if (done) break;

                buffer += decoder.decode(value, { stream: true });

                if (el) {
                    const now = performance.now();
                    if (now - lastUpdate > 50) {
                        el.innerHTML = buffer;
                        lastUpdate = now;
                    }
                }
            }

            if (el) {
                el.classList.remove("is-loading");
                el.innerHTML = buffer;
                if (his) {
                    el.focus({ preventScroll: true });
                    //el.scrollIntoView({ behavior: 'instant', block: 'nearest' });
                } else {
                    clearStrayCaret();
                }
                el.querySelectorAll('[data-fetch-url]').forEach(function(sub) {
                    Fetch.run(sub.dataset.fetchUrl, sub, false);
                });
                el.dispatchEvent(new CustomEvent("fetch:loaded", {
                bubbles: true,
                detail: {
                  url,
                  html: buffer
                }
              }));
            }

            return buffer;
        } catch (err) {
            if (err.name === 'AbortError') return;
            if (el) el.classList.remove("is-loading");
            throw err;
        } finally {
            this._ctrl.delete(key);
        }
    }

};

window.addEventListener('popstate', (e) => {
    if (!e.state?.fetchUrl) return;
    if (window.location.href === e.state.fetchUrl) {
        window.location.reload();
    } else {
        window.location.href = e.state.fetchUrl;
    }
});

function waitForElement(selector, callback, { timeout = 0 } = {}) {
  const runIfReady = () => {
    const el = document.querySelector(selector);
    if (!el || el.offsetWidth <= 0) {
      return false;
    }

    const run = () => {
      requestAnimationFrame(() => {
        requestAnimationFrame(() => callback(el));
      });
    };

    if (timeout > 0) {
      setTimeout(run, timeout);
    } else {
      run();
    }

    return true;
  };

  if (runIfReady()) {
    return;
  }

    const observer = new MutationObserver(() => {
    if (runIfReady()) {
            observer.disconnect();
        }
    });

    observer.observe(document.documentElement, {
        childList: true,
        subtree: true
    });
}

/* Drop Menu */
document.addEventListener("click", function (e) {
  const btn = e.target.closest(".hlstats-dropbtn");

  if (btn) {
    e.stopPropagation();
    const dropdown = btn.closest(".hlstats-dropdown");
    if (!dropdown) return;

    // close any other open dropdowns first
    document.querySelectorAll(".hlstats-dropdown.open").forEach(d => {
      if (d !== dropdown) {
        d.classList.remove("open");
        d.querySelector(".hlstats-dropbtn")
         .setAttribute("aria-expanded", "false");
      }
    });

    const isOpen = dropdown.classList.toggle("open");
    btn.setAttribute("aria-expanded", isOpen);
    return;
  }

  // click outside — close all
  document.querySelectorAll(".hlstats-dropdown.open").forEach(d => {
    d.classList.remove("open");
    d.querySelector(".hlstats-dropbtn")
     .setAttribute("aria-expanded", "false");
  });
});

document.addEventListener("keydown", function (e) {
  if (e.key === "Escape") {
    document.querySelectorAll(".hlstats-dropdown.open").forEach(d => {
      d.classList.remove("open");
      d.querySelector(".hlstats-dropbtn")
       .setAttribute("aria-expanded", "false");
    });
  }
});

/* Tabs */
const Tabs = {
    state: {},
    baseParams: {},
    endpoint: "hlstats.php?",

    init(config = {}) {
        this.baseParams = { ...(config.baseParams || {}) };
        this.endpoint = config.endpoint || this.endpoint;

        document.querySelectorAll('.tab').forEach(tab => {
            tab.addEventListener('click', e => {
                e.preventDefault();
                this.activateTab(tab, true);
            });
        });

        if (config.loadFromHash !== false) {
            this.loadFromHash();
        }

        window.addEventListener('popstate', () => this.loadFromHash());
    },

    setParams(params) {
        Object.assign(this.state, params);
    },

    refreshTab(extraParams = {}) {
        Object.assign(this.state, extraParams);

        const activeTab = document.querySelector('.hlstats-tabs li.active .tab');
        if (!activeTab) return;

        this.activateTab(activeTab, false);
    },

    activateTab(tab, updateHash) {
        if (!tab) return;
        const url = tab.dataset.url;
        const target = tab.dataset.target;

       if (updateHash) {
           const hash = tab.getAttribute('href');
           if (location.hash !== hash) {
               history.pushState(null, '', location.pathname + location.search + hash);
           }
       }

        this.loadTabContent(url, target, tab);
    },

    loadTabContent(pages, targetId, clickedTab) {
        const targetDiv = document.getElementById(targetId);

        if (targetDiv.dataset.loaded === "true" && !this.state.forceReload) {
            this.showTab(targetId, clickedTab);
            return;
        }

        targetDiv.innerHTML = "<div style='width:100%;text-align:center;margin-top:30px;opacity:0.8;'>Loading...</div>";
        this.showTab(targetId, clickedTab);

        const params = new URLSearchParams({
            ...this.baseParams,
            tab: pages,
            ...this.state
        });

        const url = this.endpoint + "&" + params.toString();

        targetDiv.addEventListener('fetch:loaded', function(e) {
            const tmp = document.createElement('div');
            tmp.innerHTML = e.detail.html;
            if (!tmp.textContent.trim()) {
                targetDiv.innerHTML = `<p class="hlstats-no-data center"><em>${t('not.enough.data')}</em></p>`;
            }
        }, { once: true });

        Fetch.run(url, targetId, false);

        targetDiv.dataset.loaded = "true";
    },

    showTab(targetId, clickedTab) {
        document.querySelectorAll('.hlstats-tab-content')
            .forEach(div => div.classList.remove('active'));

        document.querySelectorAll('.hlstats-tabs li')
            .forEach(li => li.classList.remove('active'));

        document.getElementById(targetId).classList.add('active');

        if (clickedTab) {
            clickedTab.closest('li').classList.add('active');
        }

        // Shown: what needs its size to be drawn (the map of claninfo) can take it now
        document.getElementById(targetId).dispatchEvent(new CustomEvent('tab:shown', { bubbles: true }));
    },

    loadFromHash() {
        const hash = location.hash.replace('#', '');

        const tab =
            document.querySelector(`.tab[href="#${hash}"]`) ||
            document.querySelector('.tab'); // fallback to first tab

        this.activateTab(tab, false);
    }
};

/* Map */
function iniMap() {
    var bounds = L.latLngBounds(
        L.latLng(-89.98155760646617, -180),
        L.latLng(89.99346179538875, 180)
    );

    const el = document.getElementById('map');
    const minZoom = Math.max(1, Math.floor(Math.log2(el.offsetWidth / 256)));
    OpenMap = L.map(el, { zoomControl: false, minZoom: minZoom, maxBounds: bounds }).setView([35.45, 0], minZoom);

    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        minZoom: minZoom,
        maxZoom: 19,
        attribution: '&copy; <a href="http://www.openstreetmap.org/copyright">OpenStreetMap</a>'
    }).addTo(OpenMap);

    OpenMap.on('drag', () => {
        OpenMap.panInsideBounds(bounds, { animate: false });
    });

    function clusterGroup(kind) {
      const spiderAt = (kind == 'servers' ? MapView.zoom + 1 : MapView.zoom);

      const group = L.markerClusterGroup({
        spiderfyOnMaxZoom: false,
        showCoverageOnHover: true,
        zoomToBoundsOnClick: false,
        maxClusterRadius: 20,
        // no disableClusteringAtZoom
        iconCreateFunction: c => L.divIcon({
          html: '<div><span>' + c.getChildCount() + '</span></div>',
          className: 'marker-cluster marker-cluster-' + kind,
          iconSize: L.point(40, 40)
        })
      });

      group.spiderAt = spiderAt;   // from this zoom on, a cluster in view opens by itself (one per group at a time)
      group.spiderKey = null;      // a marker of the cluster opened last: it is the one opened again (live redraw, pan)
      group.on('spiderfied', e => { group.spiderKey = markerKey(e.markers[0]); });

      // a click opens the cluster, zooming in first (but not past spiderAt) when the map is not that close yet
      group.on('clusterclick', e => {
        const cluster = e.layer;
        const map = group._map;
        const b = cluster.getBounds();

        if (map.getZoom() >= spiderAt) {
          cluster.spiderfy();
        } else if (map.getBoundsZoom(b, false, L.point(40, 40)) < spiderAt) {
          cluster.zoomToBounds({ padding: [20, 20] });          // still spread out: zoom in as usual
        } else {
          group.spiderKey = markerKey(cluster.getAllChildMarkers()[0]);
          map.setView(b.getCenter(), spiderAt);                 // autoSpider opens it there
        }
      });

      return group;
    }

    serverMarkers = clusterGroup('servers');
    playerMarkers = clusterGroup('players');
    OpenMap.addLayer(serverMarkers);
    OpenMap.addLayer(playerMarkers);
    OpenMap.on('moveend', () => { autoSpider(serverMarkers); autoSpider(playerMarkers); });
    MapView.watch(OpenMap);
}

function markerKey(m) {
    return m.options.key || m.getLatLng().toString();
}

// At spiderAt or closer, opens a cluster in view
function autoSpider(group) {
    clearTimeout(group.spiderTimer);
    group.spiderTimer = setTimeout(() => openSpider(group), 25);
}

function openSpider(group) {
    const map = group._map;
    if (!map || map.getZoom() < group.spiderAt) return;
    if (group._inZoomAnimation || map._animatingZoom) { autoSpider(group); return; }

    const view = map.getBounds(), center = map.getCenter();
    if (group._spiderfied && view.contains(group._spiderfied.getLatLng())) return;   // one is open already

    let keep = null, best = null, bestD = Infinity;
    group.eachLayer(m => {
        const c = group.getVisibleParent(m);
        if (!c || c === m || !view.contains(c.getLatLng())) return;
        if (group.spiderKey && markerKey(m) === group.spiderKey) keep = c;
        const d = map.distance(center, c.getLatLng());
        if (d < bestD) { bestD = d; best = c; }
    });
    const c = keep || best;
    if (c) c.spiderfy();
}

/*
 * The map follows what is going on by itself while the visitor leaves it alone: everybody playing in view; players
 * who just came first, then everybody again with the next live refresh; nobody playing: the whole world
 */
const MapView = {
    idle: 10000,    // ms after the visitor last touched the map before it moves by itself again
    zoom: 5,        // the closest it zooms by itself (one player, players in one place)
    spot: 0,        // ms on players who just came before everybody is shown again; 0: one live refresh (Live.every)
    radius: 2000,   // km: players coming together, closer than this one to the next, are shown together
    pad: 48,        // px kept free around the markers: a pin stands 43 px over its place
    touched: 0,     // when the visitor last touched the map
    seen: null,     // the players on the map at the last look, by key (null: none yet, the map was just drawn)
    until: 0,       // when it goes back from the players who just came to everybody, at the latest
    goal: null,     // the view it last moved to by itself; forgotten when the visitor touches the map
    timer: null,

    watch(map) {
        clearTimeout(this.timer);
        this.timer = null;
        this.touched = 0;
        this.seen = null;
        this.until = 0;
        this.goal = null;
        const el = map.getContainer();
        // capture: seen before Leaflet handles it; the same function is added once to an element
        ['pointerdown', 'pointermove', 'wheel', 'keydown'].forEach(ev =>
            el.addEventListener(ev, MapView.touch, { capture: true, passive: true }));
    },

    touch() {
        MapView.touched = Date.now();
        MapView.goal = null;
        if (!MapView.timer) MapView.timer = setTimeout(() => MapView.fit(), MapView.idle);
    },

    // The biggest group among these points: each one closer than `radius` to another one in it
    group(points) {
        const left = points.slice();
        let most = [];
        while (left.length) {
            const group = [left.pop()];
            for (let i = 0; i < group.length; i++) {                      // and whoever is close to one in it
                for (let j = left.length - 1; j >= 0; j--) {
                    if (group[i].distanceTo(left[j]) <= this.radius * 1000) group.push(left.splice(j, 1)[0]);
                }
            }
            if (group.length > most.length) most = group;
        }
        return most;
    },

    // All the points inside the map, away from its edges
    inView(points) {
        const pad = L.point(this.pad, this.pad);
        const inner = L.bounds(pad, OpenMap.getSize().subtract(pad));
        return points.every(p => inner.contains(OpenMap.latLngToContainerPoint(p)));
    },

    // Zoomed out all the way, on the latitude of the servers as far as the world lets it (not past its edges)
    world() {
        const zoom = OpenMap.getMinZoom(), half = OpenMap.getSize().y / 2, h = 256 * Math.pow(2, zoom);
        const servers = serverMarkers.getLayers().map(m => m.getLatLng());
        const lat = servers.length ? L.latLngBounds(servers).getCenter().lat : 35.45;
        const y = half * 2 >= h ? h / 2 : Math.min(Math.max(OpenMap.project([lat, 0], zoom).y, half), h - half);
        return OpenMap.unproject(L.point(h / 2, y), zoom);
    },

    // The view showing these points, zoomed in up to `zoom` (as fitBounds does it)
    view(points) {
        const bounds = L.latLngBounds(points);
        const zoom = Math.min(this.zoom, OpenMap.getBoundsZoom(bounds, false, L.point(this.pad * 2, this.pad * 2)));
        const sw = OpenMap.project(bounds.getSouthWest(), zoom), ne = OpenMap.project(bounds.getNorthEast(), zoom);
        return { center: OpenMap.unproject(sw.add(ne).divideBy(2), zoom), zoom: zoom };
    },

    // Moves to a view, unless it is the one it last moved to: it is there already, or on its way
    go(view, animate) {
        const goal = this.goal, px = ll => OpenMap.project(ll, view.zoom);
        if (goal && goal.zoom === view.zoom && px(goal.center).distanceTo(px(view.center)) < 2) return;
        this.goal = view;
        if (animate) OpenMap.flyTo(view.center, view.zoom, { duration: 1.2 });
        else OpenMap.setView(view.center, view.zoom, { animate: false });
    },

    fit(animate = true) {
        clearTimeout(this.timer);
        this.timer = null;
        if (!window.OpenMap || typeof serverMarkers === 'undefined') return;

        // who is on the map, and who came since the last look (nobody when it was just drawn)
        const markers = playerMarkers.getLayers();
        const came = this.seen ? markers.filter(m => !this.seen.has(m.options.key)) : [];
        this.seen = new Set(markers.map(m => m.options.key));

        const now = Date.now(), wait = this.touched + this.idle - now;
        if (wait > 0) {                                                   // in use: once it is left alone
            this.timer = setTimeout(() => this.fit(), wait);
            return;
        }
        if (OpenMap.getContainer().querySelector('.leaflet-popup')) return;   // closing it is a touch

        if (!markers.length) {                                            // nobody playing: the whole world
            this.until = 0;
            this.go({ center: this.world(), zoom: OpenMap.getMinZoom() }, animate);
            return;
        }
        const spot = this.spot || Live.every || 20000;
        if (came.length) {                                                // somebody came: to him (them) first
            this.until = now + spot * 1.1;                                // back to everybody with the next live
            this.timer = setTimeout(() => this.fit(), this.until - now);  // refresh, or this if it brings nothing
            this.go(this.view(this.group(came.map(m => m.getLatLng()))), animate);
            return;
        }
        if (now < this.until - spot * 0.2) {                              // still on who came
            this.timer = setTimeout(() => this.fit(), this.until - now);
            return;
        }
        // everybody; no small moves while they are all in view at that zoom already
        const points = markers.map(m => m.getLatLng()), view = this.view(points);
        if (this.goal && OpenMap.getZoom() === view.zoom && this.inView(points)) return;
        this.go(view, animate);
    }
};

function escHtml(s) {
  return String(s ?? "").replace(/[&<>"']/g, m => ({
    "&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"
  }[m]));
}

function decodeAndEsc(s) {
  const txt = document.createElement('textarea');
  txt.innerHTML = String(s ?? "");
  return escHtml(txt.value);
}

function stripBackslashes(s) {
  return String(s ?? "").replace(/\\/g, "");
}

function Location(country='', state='', city='')
{
    let loc = new Array();

    if (city && (countrydata == 1 || countrydata == 3) ) {
        loc.push(city);
    }

    if (state && (countrydata == 2 || countrydata == 3)) {
        loc.push(state);
    }

    if (country && countrydata > 0) {
        loc.push(country);
    }

    return loc.length ? loc.join(', ') : t('unknown');
}

function popupOpts() {
  return {
    closeButton: true,
    autoPan: true,
    maxWidth: 320,
    minWidth: 240,
    keepInView: true,
    className: "hlz-popup",
    offset: L.point(0, -8)
  };
}

function gameIcon(url) {
  return url ? `<img class="sb-field-icon" src="${escHtml(url)}" alt="">` : '';
}

function serverCard(server) {
  const name = decodeAndEsc(server.name);
  const city = escHtml(server.city);
  const country = escHtml(server.country);
  const addrRaw = stripBackslashes(server.addr);
  const addrText = escHtml(stripBackslashes(server.addr_text || server.addr));
  const geocity = Location(country, '', city);

  return `
    <div class="hlstats-map-card">
      <div class="hlstats-map-top">
        <div class="hlstats-map-title" data-tooltip="${t('title.server.live')}"><a href="hlstats.php?mode=servers&server_id=${encodeURIComponent(server.serverId)}">${gameIcon(server.game_icon)}${name}</a></div>
        <div class="hlstats-map-sub">${geocity}</div>
      </div>

      <div class="hlstats-map-row">
        <span class="hlstats-map-label">${t('th.server')}</span>
        <a class="hlstats-map-value" href="steam://connect/${encodeURI(addrRaw)}" data-tooltip="${t('map.join')}">${addrText}</a>
      </div>

      <div class="hlstats-map-row">
        <span class="hlstats-map-label">${t('players')}</span><span class="hlstats-map-value">${server.act_players}/${server.max_players}</span>
      </div>

      <div class="hlstats-map-row">
        <span class="hlstats-map-label">${t('th.map')}</span><span class="hlstats-map-value" data-tooltip="${escHtml(server.act_map)}">${server.act_map}</span>
      </div>

      <div class="hlstats-map-actions">
        <a class="hlstats-map-ghost" href="steam://connect/${encodeURI(addrRaw)}"><button>${t('map.join')}</button></a>
        ${DetailPage ? `
        <a class="hlstats-map-ghost" href="hlstats.php?game=${encodeURIComponent(server.game)}"><button>${t('map.details')}</button></a>` : ``}
      </div>
    </div>
  `;
}

function playerCard(player) {
  const server = decodeAndEsc(player.server_name);
  const name = escHtml(stripBackslashes(player.name));
  const addrRaw = stripBackslashes(player.server_addr);
  const city = escHtml(player.cli_city);
  const state = escHtml(player.cli_state);
  const country = escHtml(player.cli_country);
  const connected = escHtml(player.connected);
  const team = player.team_name ? escHtml(player.team_name) : (player.team ? escHtml(player.team) : 'Unassigned');
  const geocity = Location(country, state, city);
  const flag = imagePath+'/flags/'+escHtml(player.cli_flag)+'.png';

  return `
    <div class="hlstats-map-card">
      <div class="hlstats-map-top">
        <div class="hlstats-map-title">
          </span><a href="hlstats.php?mode=playerinfo&player=${encodeURIComponent(player.playerId)}"><span class="hlstats-name">${name}</span></a>
        </div>
        <div class="hlstats-map-sub"><span class="hlstats-flag"><img src="${flag}" onerror="this.style.display='none'"></span><span class="hlstats-name">${geocity}</span></div>
        <div class="hlstats-map-sub"><a href="steam://connect/${encodeURI(addrRaw)}" data-tooltip="${t('map.join')}">${gameIcon(player.game_icon)}${server}</a></div>
        ${Tabs.baseParams.mode != 'claninfo' ? `
        <div class="hlstats-map-sub" data-tooltip="${escHtml(player.act_map)}">${t('th.map')} &rarr; ${player.act_map}</div>` : 
        `<span class="hlstats-map-value" data-tooltip="${connected}">${connected}</span>`}
      </div>

      ${Tabs.baseParams.mode != 'claninfo' ? 
      `<div class="hlstats-map-row">
        <span class="hlstats-map-label">${t('map.connected')}</span> <span class="hlstats-map-value">${connected}</span>
      </div>

      <div class="hlstats-map-row">
        <span class="hlstats-map-label">${t('team')}</span> <span class="hlstats-map-value">${team}</span>
      </div>` : ``}

      <div class="hlstats-map-row">
        <span class="hlstats-map-label">${t('th.kd')}</span> <span class="hlstats-map-value">${player.kills}:${player.deaths}</span>
      </div>

      <div class="hlstats-map-actions">
        <a class="hlstats-map-ghost" href="hlstats.php?mode=playerinfo&player=${encodeURIComponent(player.playerId)}"><button>${t('map.profile')}</button></a>
      </div>
    </div>
  `;
}

function getTeamIcon(bg) {

const svg = `
<svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 48 48">
  <g fill="none" fill-rule="evenodd">
    <!-- Pin shape -->
    <path
      d="M24 4
         C16.8203 4 11 9.8203 11 17
         C11 24.1797 16.8203 32.5 24 44
         C31.1797 32.5 37 24.1797 37 17
         C37 9.8203 31.1797 4 24 4 Z"
      fill="${bg}"/>
    <!-- White inner circle -->
    <circle cx="24" cy="17" r="4" fill="#FFFFFF"/>
  </g>
</svg>
`;
  const url = "data:image/svg+xml;base64," + btoa(svg);

  return new LeafIcon({ iconUrl: url });
}

function syncMarkers(group, items) {
  const old = new Map();
  group.getLayers().forEach(m => old.set(m.options.key, m));

  const used = new Set(), add = [];
  items.forEach(item => {
    let key = item.key;
    for (let n = 2; used.has(key); n++) key = item.key + '#' + n;      // the same key twice: told apart
    used.add(key);

    const at = L.latLng(item.at), m = old.get(key);
    if (m && m.options.at.equals(at)) {                                 // (getLatLng() moves in an open cluster)
      old.delete(key);
      if (m.options.bg !== item.bg) {
        m.options.bg = item.bg;
        m.setIcon(getTeamIcon(item.bg));
      }
      m.setPopupContent(item.card);
    } else {
      add.push(L.marker(at, { icon: getTeamIcon(item.bg), key: key, at: at, bg: item.bg })
        .bindPopup(item.card, popupOpts()));
    }
  });

  const gone = Array.from(old.values());
  if (gone.length) group.removeLayers(gone);
  if (add.length) group.addLayers(add);
}

function createServers(servers) {
  syncMarkers(serverMarkers, servers.map(server => ({
    key: 's' + String(server.serverId ?? (server.lat + ',' + server.lng)),
    at: [server.lat, server.lng],
    bg: server.bg,
    card: serverCard(server)
  })));
}

function createPlayer(players) {
  syncMarkers(playerMarkers, players.map(player => ({
    // key: who it is, so the map knows who just came (MapView)
    key: String(player.playerId ?? (player.cli_lat + ',' + player.cli_lng)),
    at: [player.cli_lat, player.cli_lng],
    bg: player.bg,
    card: playerCard(player)
  })));
}

function clearStrayCaret() {
    const sel = window.getSelection();
    // only a collapsed caret, so a real text selection the user made is kept
    if (sel && sel.rangeCount && sel.isCollapsed) sel.removeAllRanges();

    // focus was on a node that no longer exists or the BODY
    if (!document.activeElement || document.activeElement === document.body) {
        document.activeElement?.blur?.();
    }
}

/* Tooltip
 * Replace title attribute.
 */
const Tooltip = (() => {
    let tip        = null;   // singleton DOM node
    let current    = null;   // element currently showing for
    let hideTimer  = null;
    let touchTimer = null;   // auto-close after touch

    function getEl() {
        if (!tip) {
            tip = document.createElement('div');
            tip.id = 'hlz-tooltip';
            tip.setAttribute('role', 'tooltip');
            document.body.appendChild(tip);
        }
        return tip;
    }

    function show(anchor) {
        const text = anchor.dataset.tooltip;
        if (!text) return;
        clearTimeout(hideTimer);
        current = anchor;
        const t = getEl();
        t.textContent = text;
        // reset so transition plays from scratch each time
        t.classList.remove('visible', 'hlz-tip--below');
        void t.offsetWidth;
        place(anchor, t);
        t.classList.add('visible');
    }

    function hide() {
        clearTimeout(hideTimer);
        clearTimeout(touchTimer);
        if (tip) tip.classList.remove('visible');
        current = null;
    }

    function place(anchor, t) {
        const r   = anchor.getBoundingClientRect();
        const tw  = t.offsetWidth;
        const th  = t.offsetHeight;
        const gap = 10;
        const vw  = document.documentElement.clientWidth;
        const GAP_EDGE = 8;

        // prefer above, fall back to below
        const goBelow = r.top - th - gap < GAP_EDGE;
        const top  = goBelow ? r.bottom + gap : r.top - th - gap;
        const left = Math.max(GAP_EDGE, Math.min(
            r.left + r.width / 2 - tw / 2,
            vw - tw - GAP_EDGE
        ));

        // point the arrow toward the anchor, not just the tooltip centre
        const anchorCx  = r.left + r.width / 2;
        const arrowLeft = Math.max(12, Math.min(anchorCx - left, tw - 12));

        t.classList.toggle('hlz-tip--below', goBelow);
        t.style.top  = top  + 'px';
        t.style.left = left + 'px';
        t.style.setProperty('--arrow-x', arrowLeft + 'px');
    }

    // Desktop: hover
    document.addEventListener('mouseenter', e => {
        if (!(e.target instanceof Element)) return;
        const a = e.target.closest('[data-tooltip]');
        if (a) show(a);
    }, true);

    document.addEventListener('mouseleave', e => {
        if (!(e.target instanceof Element)) return;
        const a = e.target.closest('[data-tooltip]');
        if (a && a === current) hideTimer = setTimeout(hide, 80);
    }, true);

    // Touch: tap to show/hide, auto-close after 3 s
    document.addEventListener('touchstart', e => {
        if (!(e.target instanceof Element)) return;
        const a = e.target.closest('[data-tooltip]');
        if (a) {
            if (current === a) {
                hide();
            } else {
                show(a);
                clearTimeout(touchTimer);
                touchTimer = setTimeout(hide, 3000);
            }
        } else {
            hide();
        }
    }, true);

    return { show, hide };
})();

/* Copy buttons: <button data-copy="text"> copies its text, then shows a check and "Copied" for a moment */
document.addEventListener('click', async e => {
    const button = e.target instanceof Element ? e.target.closest('[data-copy]') : null;
    if (!button) return;
    try {
        await navigator.clipboard.writeText(button.dataset.copy);
    } catch {
        // the Clipboard API needs HTTPS (or localhost)
        const area = document.createElement('textarea');
        area.value = button.dataset.copy;
        area.style.cssText = 'position:fixed;top:0;opacity:0';
        document.body.append(area);
        area.select();
        document.execCommand('copy');
        area.remove();
    }
    button.dataset.tip ??= button.dataset.tooltip ?? '';
    button.dataset.tooltip = t('copied');
    button.classList.add('is-copied');
    Tooltip.show(button);
    clearTimeout(button.copyTimer);
    button.copyTimer = setTimeout(() => {
        button.classList.remove('is-copied');
        button.dataset.tooltip = button.dataset.tip;
        Tooltip.hide();
    }, 1500);
});

function formatNum(num) {

    if (typeof num !== 'number' || isNaN(num)) return num; // Validate input

    const absNum = Math.abs(num);
    let formatted;

    if (absNum >= 1.0e9) {
        formatted = (num / 1.0e9).toFixed(1).replace(/\.0$/, '') + "B";
    } else if (absNum >= 1.0e6) {
        formatted = (num / 1.0e6).toFixed(1).replace(/\.0$/, '') + "M";
    } else if (absNum >= 1.0e5) {
        formatted = (num / 1.0e5).toFixed(1).replace(/\.0$/, '') + "K";
    } else {
        formatted = num.toString();
    }

    return formatted;
}

/* Live refresh (front and game pages)
 * Every few seconds asks the same page with live=1 (hlstats.php, includes/live.php). Nothing changed: the
 * server answers 204 and nothing is done. Otherwise only the blocks marked data-live="..." whose content
 * changed are swapped (their element stays, so slider state and handlers on it survive), and the map
 * markers are redrawn; the map moves to them only while the visitor leaves it alone (MapView). Paused while the
 * tab is hidden.
 */
const Live = {
    url: '',
    version: '',
    every: 30000,
    timer: null,
    busy: false,
    mapData: null,

    start(version = '', every = 30000) {
        if (this.url) return;
        const url = new URL(location.href);
        url.hash = '';
        url.searchParams.set('live', '1');
        this.url = url.toString();
        this.version = version;
        this.every = every;
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) this.tick();
        });
        this.schedule();
    },

    schedule() {
        clearTimeout(this.timer);
        this.timer = setTimeout(() => this.tick(), this.every);
    },

    async tick() {
        if (document.hidden || this.busy) return;
        if (!document.querySelector('[data-live]')) return;   // left the page (search...): stop
        this.busy = true;
        try {
            const r = await fetch(this.url, {
                cache: 'no-store',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-Live-Version': this.version }
            });
            if (r.status === 200) {
                this.version = r.headers.get('X-Live-Version') || '';
                this.apply(await r.text());
            }
        } catch (e) {
            // offline, server restarting...: try again next time
        } finally {
            this.busy = false;
            this.schedule();
        }
    },

    apply(html) {
        const doc = new DOMParser().parseFromString(html, 'text/html');
        doc.querySelectorAll('[data-live]').forEach(fresh => {
            const cur = document.querySelector('[data-live="' + CSS.escape(fresh.dataset.live) + '"]');
            if (cur && cur.innerHTML !== fresh.innerHTML) cur.innerHTML = fresh.innerHTML;
        });
        this.applyMap(doc);
    },

    applyMap(doc) {
        if (!window.OpenMap || typeof serverMarkers === 'undefined') return;
        const s = doc.getElementById('servers-json');
        const p = doc.getElementById('players-json');
        if (!s || !p) return;
        const data = s.textContent + '\n' + p.textContent;
        if (this.mapData === null) {
            const s0 = document.getElementById('servers-json');
            const p0 = document.getElementById('players-json');
            this.mapData = (s0 ? s0.textContent : '') + '\n' + (p0 ? p0.textContent : '');
        }
        if (data === this.mapData) return;

        const redraw = () => {
            this.mapData = data;
            createServers(JSON.parse(s.textContent || '[]'));            // in place: an open cluster stays open
            createPlayer(JSON.parse(p.textContent || '[]'));
            autoSpider(serverMarkers);                                   // one that had to close opens again
            autoSpider(playerMarkers);
            MapView.fit();
        };
        // a popup is open: wait until it is closed, so it does not vanish under the mouse
        if (this._pending) OpenMap.off('popupclose', this._pending);
        this._pending = null;
        if (document.querySelector('#map .leaflet-popup')) {
            this._pending = () => { this._pending = null; redraw(); };
            OpenMap.once('popupclose', this._pending);
        } else {
            redraw();
        }
    }
};
