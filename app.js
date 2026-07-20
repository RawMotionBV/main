(function () {
  "use strict";

  const RESOURCES = ["iron", "crystal", "gas", "credits"];

  const RESOURCE_LABELS = {
    iron: "Iron",
    crystal: "Crystal",
    gas: "Gas",
    credits: "Credits",
  };

  const state = {
    resources: {
      iron: 500,
      crystal: 200,
      gas: 150,
      credits: 1000,
    },
    activeMissionId: null,
    missions: [
      {
        id: "survey-derelict",
        name: "Survey Derelict Station",
        description:
          "Send a scout team to map a drifting orbital wreck. Low risk intel run.",
        cost: { gas: 15, credits: 50 },
        reward: { crystal: 40, credits: 120 },
        durationLabel: "2 cycles",
      },
      {
        id: "escort-convoy",
        name: "Escort Mining Convoy",
        description:
          "Protect civilian haulers crossing the asteroid belt from raider pings.",
        cost: { iron: 30, gas: 25, credits: 80 },
        reward: { iron: 60, credits: 200 },
        durationLabel: "3 cycles",
      },
      {
        id: "salvage-operation",
        name: "Deep Salvage Operation",
        description:
          "Recover alloy plating and reactor coils from a scuttled frigate hulk.",
        cost: { crystal: 20, credits: 100 },
        reward: { iron: 100, gas: 35, credits: 150 },
        durationLabel: "4 cycles",
      },
    ],
    ships: [
      {
        id: "drone-alpha",
        name: "Mining Drone Alpha",
        role: "Automated extractor",
        hull: 88,
        status: "Docked at Outpost Vega",
      },
      {
        id: "harvester-prime",
        name: "Crystal Harvester Prime",
        role: "Refinery support vessel",
        hull: 72,
        status: "Idle in low orbit",
      },
      {
        id: "skimmer-ix",
        name: "Gas Skimmer IX",
        role: "Atmospheric skimmer",
        hull: 95,
        status: "Patrol route clear",
      },
    ],
    log: [],
    activeTab: "command",
  };

  const miningOps = [
    {
      id: "mine-iron",
      label: "Strip-mine Iron Asteroid",
      description: "Deploy cutters on a nearby iron-rich rock.",
      yield: { iron: 25 },
      cost: { gas: 5 },
    },
    {
      id: "mine-crystal",
      label: "Fracture Crystal Vein",
      description: "Precision lasers on a dormant geode field.",
      yield: { crystal: 12 },
      cost: { gas: 8, iron: 5 },
    },
    {
      id: "mine-gas",
      label: "Siphon Gas Cloud",
      description: "Skimmer drones harvest volatile nebula pockets.",
      yield: { gas: 18 },
      cost: { credits: 20 },
    },
  ];

  const REPAIR_COST = { credits: 75, iron: 15 };
  const REPAIR_AMOUNT = 20;

  function formatNum(n) {
    return Math.floor(n).toLocaleString();
  }

  function canAfford(cost) {
    if (!cost) return true;
    return Object.entries(cost).every(([key, amount]) => state.resources[key] >= amount);
  }

  function pay(cost) {
    if (!cost) return;
    Object.entries(cost).forEach(([key, amount]) => {
      state.resources[key] -= amount;
    });
  }

  function grant(reward) {
    if (!reward) return;
    Object.entries(reward).forEach(([key, amount]) => {
      state.resources[key] += amount;
    });
  }

  function gameTime() {
    const d = new Date();
    return d.toLocaleTimeString([], { hour: "2-digit", minute: "2-digit", second: "2-digit" });
  }

  function addLog(message, type) {
    state.log.unshift({
      time: gameTime(),
      message,
      type: type || "system",
    });
    if (state.log.length > 50) {
      state.log.length = 50;
    }
  }

  function setStatus(text) {
    const el = document.getElementById("command-status");
    if (el) el.textContent = text;
  }

  function costText(cost) {
    if (!cost || Object.keys(cost).length === 0) return "No cost";
    return Object.entries(cost)
      .map(([k, v]) => `${formatNum(v)} ${RESOURCE_LABELS[k]}`)
      .join(" · ");
  }

  function rewardText(reward) {
    return Object.entries(reward)
      .map(([k, v]) => `+${formatNum(v)} ${RESOURCE_LABELS[k]}`)
      .join(" · ");
  }

  function renderResources() {
    const hud = document.getElementById("resource-hud");
    if (!hud) return;
    hud.innerHTML = RESOURCES.map((key) => {
      const extra = key === "credits" ? " resource-chip--credits" : "";
      return `
        <div class="resource-chip${extra}">
          <span class="resource-chip__label">${RESOURCE_LABELS[key]}</span>
          <span class="resource-chip__value">${formatNum(state.resources[key])}</span>
        </div>
      `;
    }).join("");
  }

  function renderCommandPanel() {
    const active = state.missions.find((m) => m.id === state.activeMissionId);
    return `
      <section class="panel is-visible" data-panel="command" id="panel-command">
        <article class="card">
          <h2 class="card__title">Command Overview</h2>
          <p class="card__subtitle">Nexus Station · Outer Rim Command Link</p>
          <p class="card__body">
            Issue orders through the tabs below. Mining feeds your industry, missions bring
            contracts and salvage, and fleet upkeep keeps your hulls battle-ready.
          </p>
          <div class="stat-row"><span>Fleet readiness</span><strong>${fleetReadiness()}%</strong></div>
          <div class="stat-row"><span>Active operation</span><strong>${active ? active.name : "None"}</strong></div>
          <div class="stat-row"><span>Log entries</span><strong>${state.log.length}</strong></div>
        </article>
        <article class="card">
          <h2 class="card__title">Quick Briefing</h2>
          <p class="card__body">
            Raiders have been quiet this cycle. Crystal prices are rising—prioritize survey
            missions or vein fracturing if you need trade leverage at the hub.
          </p>
          <button type="button" class="btn btn--secondary" data-action="open-mining">
            Open mining operations
          </button>
        </article>
      </section>
    `;
  }

  function fleetReadiness() {
    if (state.ships.length === 0) return 0;
    const total = state.ships.reduce((sum, s) => sum + s.hull, 0);
    return Math.round(total / state.ships.length);
  }

  function renderMissionsPanel() {
    const cards = state.missions
      .map((m) => {
        const busy = state.activeMissionId !== null;
        const isThis = state.activeMissionId === m.id;
        const afford = canAfford(m.cost);
        const tag = isThis
          ? '<span class="tag tag--active">In progress</span>'
          : `<span class="tag">${m.durationLabel}</span>`;
        let btnLabel = "Launch mission";
        let btnAction = `start-mission:${m.id}`;
        let disabled = !afford || (busy && !isThis);

        if (isThis) {
          btnLabel = "Complete mission & claim rewards";
          btnAction = `complete-mission:${m.id}`;
          disabled = false;
        } else if (busy) {
          btnLabel = "Another mission active";
        } else if (!afford) {
          btnLabel = "Insufficient resources";
        }

        return `
          <article class="card" data-mission="${m.id}">
            ${tag}
            <h2 class="card__title">${m.name}</h2>
            <p class="card__body">${m.description}</p>
            <div class="stat-row"><span>Deployment cost</span><strong>${costText(m.cost)}</strong></div>
            <div class="stat-row"><span>Contract payout</span><strong>${rewardText(m.reward)}</strong></div>
            <button type="button" class="btn${isThis ? "" : " btn--secondary"}"
              data-action="${btnAction}" ${disabled ? "disabled" : ""}>
              ${btnLabel}
            </button>
          </article>
        `;
      })
      .join("");

    return `
      <section class="panel" data-panel="missions" id="panel-missions">
        <article class="card">
          <h2 class="card__title">Mission Board</h2>
          <p class="card__subtitle">Contract queue · Rim Trade Authority</p>
          <p class="card__body">Launch a mission to commit resources. Complete it when your crews report in.</p>
        </article>
        ${cards}
      </section>
    `;
  }

  function renderMiningPanel() {
    const cards = miningOps
      .map((op) => {
        const afford = canAfford(op.cost);
        return `
          <article class="card">
            <h2 class="card__title">${op.label}</h2>
            <p class="card__body">${op.description}</p>
            <div class="stat-row"><span>Operating cost</span><strong>${costText(op.cost)}</strong></div>
            <div class="stat-row"><span>Expected yield</span><strong>${rewardText(op.yield)}</strong></div>
            <button type="button" class="btn" data-action="mine:${op.id}"
              ${afford ? "" : "disabled"}>
              ${afford ? "Execute mining run" : "Insufficient resources"}
            </button>
          </article>
        `;
      })
      .join("");

    return `
      <section class="panel" data-panel="mining" id="panel-mining">
        <article class="card">
          <h2 class="card__title">Resource Extraction</h2>
          <p class="card__subtitle">Automated rigs · Local sector</p>
          <p class="card__body">Each run consumes fuel and supplies, then deposits ore into station storage.</p>
        </article>
        ${cards}
      </section>
    `;
  }

  function renderFleetPanel() {
    const cards = state.ships
      .map((ship) => {
        const low = ship.hull < 40;
        const full = ship.hull >= 100;
        const afford = canAfford(REPAIR_COST);
        const fillClass = low ? " hull-bar__fill--low" : "";
        return `
          <article class="card" data-ship="${ship.id}">
            <h2 class="card__title">${ship.name}</h2>
            <p class="card__subtitle">${ship.role}</p>
            <p class="card__body">${ship.status}</p>
            <div class="stat-row"><span>Hull integrity</span><strong>${ship.hull}%</strong></div>
            <div class="hull-bar" role="progressbar" aria-valuenow="${ship.hull}" aria-valuemin="0" aria-valuemax="100">
              <div class="hull-bar__fill${fillClass}" style="width: ${ship.hull}%"></div>
            </div>
            <div class="stat-row"><span>Repair cost</span><strong>${costText(REPAIR_COST)} (+${REPAIR_AMOUNT}% hull)</strong></div>
            <button type="button" class="btn btn--secondary" data-action="repair:${ship.id}"
              ${full || !afford ? "disabled" : ""}>
              ${full ? "Hull at maximum" : afford ? "Repair hull plating" : "Insufficient resources"}
            </button>
          </article>
        `;
      })
      .join("");

    return `
      <section class="panel" data-panel="fleet" id="panel-fleet">
        <article class="card">
          <h2 class="card__title">Fleet Registry</h2>
          <p class="card__subtitle">${state.ships.length} vessels under your command</p>
          <p class="card__body">Damaged hulls reduce mission efficiency. Keep skimmers and harvesters patched.</p>
        </article>
        ${cards}
      </section>
    `;
  }

  function renderLogPanel() {
    const entries =
      state.log.length === 0
        ? `<li class="log-entry"><span class="log-entry__time">—</span>No events yet. Take an action to begin the chronicle.</li>`
        : state.log
            .map(
              (e) => `
          <li class="log-entry log-entry--${e.type}">
            <span class="log-entry__time">${e.time}</span>
            ${e.message}
          </li>
        `
            )
            .join("");

    return `
      <section class="panel" data-panel="log" id="panel-log">
        <article class="card">
          <h2 class="card__title">Event Log</h2>
          <p class="card__subtitle">Tactical chronicle · Newest first</p>
          <ul class="log-list">${entries}</ul>
          <button type="button" class="btn btn--danger" data-action="clear-log"
            ${state.log.length === 0 ? "disabled" : ""}>
            Clear log display
          </button>
        </article>
      </section>
    `;
  }

  function renderMain() {
    const main = document.getElementById("main-content");
    if (!main) return;
    main.innerHTML =
      renderCommandPanel() +
      renderMissionsPanel() +
      renderMiningPanel() +
      renderFleetPanel() +
      renderLogPanel();
    updateVisiblePanel();
  }

  function updateVisiblePanel() {
    document.querySelectorAll(".panel").forEach((panel) => {
      const match = panel.dataset.panel === state.activeTab;
      panel.classList.toggle("is-visible", match);
    });
    document.querySelectorAll(".tab-nav__btn").forEach((btn) => {
      const active = btn.dataset.tab === state.activeTab;
      btn.classList.toggle("is-active", active);
      btn.setAttribute("aria-current", active ? "page" : "false");
    });
  }

  function switchTab(tab) {
    state.activeTab = tab;
    updateVisiblePanel();
  }

  function startMission(id) {
    const mission = state.missions.find((m) => m.id === id);
    if (!mission || state.activeMissionId) return;
    if (!canAfford(mission.cost)) return;

    pay(mission.cost);
    state.activeMissionId = id;
    addLog(
      `Mission launched: ${mission.name}. Crews en route (${mission.durationLabel}).`,
      "mission"
    );
    setStatus(`Operation active · ${mission.name}`);
    renderAll();
  }

  function completeMission(id) {
    const mission = state.missions.find((m) => m.id === id);
    if (!mission || state.activeMissionId !== id) return;

    grant(mission.reward);
    state.activeMissionId = null;
    state.ships.forEach((s) => {
      s.hull = Math.max(0, s.hull - 3);
    });
    addLog(
      `Mission complete: ${mission.name}. Payout secured (${rewardText(mission.reward)}). Fleet stress −3% hull per ship.`,
      "mission"
    );
    setStatus("Sector stable · Awaiting orders");
    renderAll();
  }

  function runMining(opId) {
    const op = miningOps.find((o) => o.id === opId);
    if (!op || !canAfford(op.cost)) return;

    pay(op.cost);
    grant(op.yield);
    addLog(`Mining: ${op.label}. ${rewardText(op.yield)} stored.`, "mining");
    setStatus(`Extraction complete · ${RESOURCE_LABELS[Object.keys(op.yield)[0]]} stock updated`);
    renderAll();
  }

  function repairShip(shipId) {
    const ship = state.ships.find((s) => s.id === shipId);
    if (!ship || ship.hull >= 100 || !canAfford(REPAIR_COST)) return;

    pay(REPAIR_COST);
    const before = ship.hull;
    ship.hull = Math.min(100, ship.hull + REPAIR_AMOUNT);
    ship.status = "Docked for maintenance";
    addLog(
      `Fleet: ${ship.name} repaired. Hull ${before}% → ${ship.hull}%.`,
      "fleet"
    );
    setStatus(`Dockyards busy · ${ship.name} patched`);
    renderAll();
  }

  function renderAll() {
    renderResources();
    renderMain();
  }

  function handleClick(event) {
    const btn = event.target.closest("[data-action]");
    if (!btn || btn.disabled) return;

    const action = btn.getAttribute("data-action");
    if (action === "open-mining") {
      switchTab("mining");
      return;
    }
    if (action === "clear-log") {
      state.log = [];
      addLog("Log display cleared by command authority.", "system");
      renderAll();
      return;
    }
    if (action.startsWith("start-mission:")) {
      startMission(action.split(":")[1]);
      return;
    }
    if (action.startsWith("complete-mission:")) {
      completeMission(action.split(":")[1]);
      return;
    }
    if (action.startsWith("mine:")) {
      runMining(action.split(":")[1]);
      return;
    }
    if (action.startsWith("repair:")) {
      repairShip(action.split(":")[1]);
      return;
    }
  }

  function init() {
    addLog("Galactic Commander online. Nexus Station systems green.", "system");
    addLog("Standing orders: expand resources, fulfill contracts, maintain fleet hulls.", "system");

    document.querySelector(".tab-nav")?.addEventListener("click", (e) => {
      const tabBtn = e.target.closest(".tab-nav__btn");
      if (tabBtn?.dataset.tab) {
        switchTab(tabBtn.dataset.tab);
      }
    });

    document.getElementById("main-content")?.addEventListener("click", handleClick);
    renderAll();
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", init);
  } else {
    init();
  }
})();
