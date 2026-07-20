import React, { useMemo, useState } from "react";
import {
  SafeAreaView,
  ScrollView,
  StatusBar,
  StyleSheet,
  Text,
  TouchableOpacity,
  View,
} from "react-native";

const TABS = ["command", "missions", "mining", "fleet", "log"];
const TAB_LABELS = {
  command: "Command",
  missions: "Missions",
  mining: "Mining",
  fleet: "Fleet",
  log: "Log",
};

const RESOURCE_LABELS = {
  iron: "Iron",
  crystal: "Crystal",
  gas: "Gas",
  credits: "Credits",
};

const START_RESOURCES = {
  iron: 500,
  crystal: 200,
  gas: 150,
  credits: 1000,
};

const START_MISSIONS = [
  {
    id: "survey-derelict",
    name: "Survey Derelict Station",
    description: "Map a drifting station wreck and secure navigation intel.",
    cost: { gas: 15, credits: 50 },
    reward: { crystal: 40, credits: 120 },
    durationLabel: "2 cycles",
  },
  {
    id: "escort-convoy",
    name: "Escort Mining Convoy",
    description: "Guard haulers crossing the asteroid belt route.",
    cost: { iron: 30, gas: 25, credits: 80 },
    reward: { iron: 60, credits: 200 },
    durationLabel: "3 cycles",
  },
  {
    id: "salvage-operation",
    name: "Deep Salvage Operation",
    description: "Recover alloy and reactor coils from a scuttled frigate.",
    cost: { crystal: 20, credits: 100 },
    reward: { iron: 100, gas: 35, credits: 150 },
    durationLabel: "4 cycles",
  },
];

const START_SHIPS = [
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
];

const MINING_OPS = [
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
    description: "Use precision lasers on a dormant geode field.",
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

function canAfford(resources, cost) {
  return Object.entries(cost).every(([key, amount]) => resources[key] >= amount);
}

function applyDelta(resources, changes, direction = 1) {
  const next = { ...resources };
  Object.entries(changes).forEach(([key, amount]) => {
    next[key] += amount * direction;
  });
  return next;
}

function shortTime() {
  const now = new Date();
  return now.toLocaleTimeString([], { hour: "2-digit", minute: "2-digit", second: "2-digit" });
}

function costText(cost) {
  return Object.entries(cost)
    .map(([k, v]) => `${formatNum(v)} ${RESOURCE_LABELS[k]}`)
    .join(" · ");
}

function rewardText(reward) {
  return Object.entries(reward)
    .map(([k, v]) => `+${formatNum(v)} ${RESOURCE_LABELS[k]}`)
    .join(" · ");
}

function Card({ title, subtitle, children }) {
  return (
    <View style={styles.card}>
      <Text style={styles.cardTitle}>{title}</Text>
      {subtitle ? <Text style={styles.cardSubtitle}>{subtitle}</Text> : null}
      {children}
    </View>
  );
}

function PrimaryButton({ label, onPress, disabled, secondary, danger }) {
  return (
    <TouchableOpacity
      activeOpacity={0.85}
      onPress={onPress}
      disabled={disabled}
      style={[
        styles.button,
        secondary && styles.buttonSecondary,
        danger && styles.buttonDanger,
        disabled && styles.buttonDisabled,
      ]}
    >
      <Text
        style={[
          styles.buttonText,
          secondary && styles.buttonTextSecondary,
          danger && styles.buttonTextDanger,
        ]}
      >
        {label}
      </Text>
    </TouchableOpacity>
  );
}

export default function App() {
  const [activeTab, setActiveTab] = useState("command");
  const [resources, setResources] = useState(START_RESOURCES);
  const [missions] = useState(START_MISSIONS);
  const [ships, setShips] = useState(START_SHIPS);
  const [activeMissionId, setActiveMissionId] = useState(null);
  const [status, setStatus] = useState("Sector stable · Awaiting orders");
  const [log, setLog] = useState([
    {
      time: shortTime(),
      message: "Galactic Commander online. Nexus Station systems green.",
      type: "system",
    },
  ]);

  const activeMission = useMemo(
    () => missions.find((m) => m.id === activeMissionId) || null,
    [missions, activeMissionId]
  );

  const fleetReadiness = useMemo(() => {
    if (!ships.length) return 0;
    return Math.round(ships.reduce((sum, ship) => sum + ship.hull, 0) / ships.length);
  }, [ships]);

  function addLog(message, type = "system") {
    setLog((prev) => [{ time: shortTime(), message, type }, ...prev].slice(0, 50));
  }

  function startMission(mission) {
    if (activeMissionId || !canAfford(resources, mission.cost)) return;
    setResources((prev) => applyDelta(prev, mission.cost, -1));
    setActiveMissionId(mission.id);
    setStatus(`Operation active · ${mission.name}`);
    addLog(`Mission launched: ${mission.name}. Crews en route (${mission.durationLabel}).`, "mission");
  }

  function completeMission(mission) {
    if (activeMissionId !== mission.id) return;
    setResources((prev) => applyDelta(prev, mission.reward, 1));
    setShips((prev) =>
      prev.map((ship) => ({
        ...ship,
        hull: Math.max(0, ship.hull - 3),
      }))
    );
    setActiveMissionId(null);
    setStatus("Sector stable · Awaiting orders");
    addLog(`Mission complete: ${mission.name}. Payout secured (${rewardText(mission.reward)}).`, "mission");
  }

  function runMining(op) {
    if (!canAfford(resources, op.cost)) return;
    setResources((prev) => applyDelta(applyDelta(prev, op.cost, -1), op.yield, 1));
    setStatus(`Extraction complete · ${Object.keys(op.yield).map((r) => RESOURCE_LABELS[r])[0]} updated`);
    addLog(`Mining run complete: ${op.label}. ${rewardText(op.yield)} stored.`, "mining");
  }

  function repairShip(shipId) {
    const ship = ships.find((s) => s.id === shipId);
    if (!ship || ship.hull >= 100 || !canAfford(resources, REPAIR_COST)) return;
    setResources((prev) => applyDelta(prev, REPAIR_COST, -1));
    setShips((prev) =>
      prev.map((item) =>
        item.id === shipId ? { ...item, hull: Math.min(100, item.hull + REPAIR_AMOUNT), status: "Docked for maintenance" } : item
      )
    );
    setStatus(`Dockyards busy · ${ship.name} patched`);
    addLog(`Fleet repair: ${ship.name} restored by ${REPAIR_AMOUNT}% hull.`, "fleet");
  }

  function clearLog() {
    setLog([{ time: shortTime(), message: "Log display cleared by command authority.", type: "system" }]);
  }

  function renderTabContent() {
    if (activeTab === "command") {
      return (
        <>
          <Card title="Command Overview" subtitle="Nexus Station · Outer Rim Link">
            <Text style={styles.bodyText}>
              Issue orders through the tabs below. Mining feeds your industry, missions bring contracts and salvage, and fleet upkeep keeps hulls battle-ready.
            </Text>
            <View style={styles.statRow}>
              <Text style={styles.statLabel}>Fleet readiness</Text>
              <Text style={styles.statValue}>{fleetReadiness}%</Text>
            </View>
            <View style={styles.statRow}>
              <Text style={styles.statLabel}>Active operation</Text>
              <Text style={styles.statValue}>{activeMission ? activeMission.name : "None"}</Text>
            </View>
            <View style={styles.statRow}>
              <Text style={styles.statLabel}>Log entries</Text>
              <Text style={styles.statValue}>{log.length}</Text>
            </View>
          </Card>
          <Card title="Quick Briefing">
            <Text style={styles.bodyText}>
              Raiders are quiet this cycle. Crystal prices are climbing; prioritize survey contracts or vein fracturing if you need trade leverage.
            </Text>
            <PrimaryButton label="Open mining operations" secondary onPress={() => setActiveTab("mining")} />
          </Card>
        </>
      );
    }

    if (activeTab === "missions") {
      return (
        <>
          <Card title="Mission Board" subtitle="Contract queue · Rim Trade Authority">
            <Text style={styles.bodyText}>Launch a mission to commit resources, then complete it when crews report in.</Text>
          </Card>
          {missions.map((mission) => {
            const busy = activeMissionId !== null;
            const isThis = activeMissionId === mission.id;
            const afford = canAfford(resources, mission.cost);
            let label = "Launch mission";
            let onPress = () => startMission(mission);
            let disabled = !afford || (busy && !isThis);
            if (isThis) {
              label = "Complete mission";
              onPress = () => completeMission(mission);
              disabled = false;
            } else if (busy) {
              label = "Another mission active";
            } else if (!afford) {
              label = "Insufficient resources";
            }
            return (
              <Card key={mission.id} title={mission.name} subtitle={mission.description}>
                <Text style={styles.metaText}>{mission.durationLabel}</Text>
                <View style={styles.statRow}>
                  <Text style={styles.statLabel}>Deployment cost</Text>
                  <Text style={styles.statValue}>{costText(mission.cost)}</Text>
                </View>
                <View style={styles.statRow}>
                  <Text style={styles.statLabel}>Contract payout</Text>
                  <Text style={styles.statValue}>{rewardText(mission.reward)}</Text>
                </View>
                <PrimaryButton label={label} secondary={!isThis} disabled={disabled} onPress={onPress} />
              </Card>
            );
          })}
        </>
      );
    }

    if (activeTab === "mining") {
      return (
        <>
          <Card title="Resource Extraction" subtitle="Automated rigs · Local sector">
            <Text style={styles.bodyText}>Each run consumes fuel and supplies, then deposits ore into station storage.</Text>
          </Card>
          {MINING_OPS.map((op) => {
            const afford = canAfford(resources, op.cost);
            return (
              <Card key={op.id} title={op.label} subtitle={op.description}>
                <View style={styles.statRow}>
                  <Text style={styles.statLabel}>Operating cost</Text>
                  <Text style={styles.statValue}>{costText(op.cost)}</Text>
                </View>
                <View style={styles.statRow}>
                  <Text style={styles.statLabel}>Expected yield</Text>
                  <Text style={styles.statValue}>{rewardText(op.yield)}</Text>
                </View>
                <PrimaryButton
                  label={afford ? "Execute mining run" : "Insufficient resources"}
                  disabled={!afford}
                  onPress={() => runMining(op)}
                />
              </Card>
            );
          })}
        </>
      );
    }

    if (activeTab === "fleet") {
      return (
        <>
          <Card title="Fleet Registry" subtitle={`${ships.length} vessels under your command`}>
            <Text style={styles.bodyText}>Damaged hulls reduce mission efficiency. Keep skimmers and harvesters patched.</Text>
          </Card>
          {ships.map((ship) => {
            const full = ship.hull >= 100;
            const afford = canAfford(resources, REPAIR_COST);
            return (
              <Card key={ship.id} title={ship.name} subtitle={ship.role}>
                <Text style={styles.bodyText}>{ship.status}</Text>
                <View style={styles.statRow}>
                  <Text style={styles.statLabel}>Hull integrity</Text>
                  <Text style={styles.statValue}>{ship.hull}%</Text>
                </View>
                <View style={styles.hullTrack}>
                  <View style={[styles.hullFill, { width: `${ship.hull}%` }, ship.hull < 40 && styles.hullFillLow]} />
                </View>
                <View style={styles.statRow}>
                  <Text style={styles.statLabel}>Repair cost</Text>
                  <Text style={styles.statValue}>
                    {costText(REPAIR_COST)} (+{REPAIR_AMOUNT}%)
                  </Text>
                </View>
                <PrimaryButton
                  label={full ? "Hull at maximum" : afford ? "Repair hull plating" : "Insufficient resources"}
                  secondary
                  disabled={full || !afford}
                  onPress={() => repairShip(ship.id)}
                />
              </Card>
            );
          })}
        </>
      );
    }

    return (
      <Card title="Event Log" subtitle="Tactical chronicle · Newest first">
        {log.map((entry, index) => (
          <View key={`${entry.time}-${index}`} style={styles.logItem}>
            <Text style={styles.logTime}>{entry.time}</Text>
            <Text style={styles.logText}>{entry.message}</Text>
          </View>
        ))}
        <PrimaryButton label="Clear log display" danger onPress={clearLog} />
      </Card>
    );
  }

  return (
    <SafeAreaView style={styles.safe}>
      <StatusBar barStyle="light-content" />
      <View style={styles.app}>
        <View style={styles.header}>
          <Text style={styles.headerEyebrow}>Deep Space Operations</Text>
          <Text style={styles.headerTitle}>Galactic Commander</Text>
          <Text style={styles.headerStatus}>{status}</Text>
        </View>

        <View style={styles.hud}>
          <View style={styles.hudGrid}>
            {Object.keys(resources).map((key) => (
              <View key={key} style={styles.hudChip}>
                <Text style={styles.hudLabel}>{RESOURCE_LABELS[key]}</Text>
                <Text style={[styles.hudValue, key === "credits" && styles.hudCredits]}>
                  {formatNum(resources[key])}
                </Text>
              </View>
            ))}
          </View>
        </View>

        <ScrollView style={styles.content} contentContainerStyle={styles.contentInner}>
          {renderTabContent()}
        </ScrollView>

        <View style={styles.tabBar}>
          {TABS.map((tab) => (
            <TouchableOpacity
              key={tab}
              style={[styles.tabButton, activeTab === tab && styles.tabButtonActive]}
              onPress={() => setActiveTab(tab)}
            >
              <Text style={[styles.tabText, activeTab === tab && styles.tabTextActive]}>{TAB_LABELS[tab]}</Text>
            </TouchableOpacity>
          ))}
        </View>
      </View>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: "#070a0f" },
  app: { flex: 1, backgroundColor: "#070a0f" },
  header: {
    paddingHorizontal: 16,
    paddingTop: 12,
    paddingBottom: 10,
    borderBottomWidth: 1,
    borderBottomColor: "rgba(120,160,190,0.22)",
    backgroundColor: "#0f141c",
  },
  headerEyebrow: {
    color: "#8fa3b8",
    fontSize: 12,
    letterSpacing: 1,
    textTransform: "uppercase",
  },
  headerTitle: { color: "#e8eef4", fontSize: 24, fontWeight: "700", marginTop: 3 },
  headerStatus: { color: "#3ecfd4", fontSize: 14, marginTop: 6 },
  hud: {
    borderBottomWidth: 1,
    borderBottomColor: "rgba(120,160,190,0.22)",
    paddingHorizontal: 16,
    paddingVertical: 10,
    backgroundColor: "#0b1118",
  },
  hudGrid: { flexDirection: "row", flexWrap: "wrap", gap: 8 },
  hudChip: {
    width: "48.8%",
    backgroundColor: "#141b26",
    borderWidth: 1,
    borderColor: "rgba(120,160,190,0.22)",
    borderRadius: 10,
    paddingHorizontal: 10,
    paddingVertical: 8,
  },
  hudLabel: {
    color: "#8fa3b8",
    fontSize: 11,
    letterSpacing: 0.6,
    textTransform: "uppercase",
  },
  hudValue: { color: "#e8eef4", fontSize: 20, fontWeight: "700", marginTop: 1 },
  hudCredits: { color: "#e8b84a" },
  content: { flex: 1 },
  contentInner: { padding: 16, paddingBottom: 100, gap: 12 },
  card: {
    backgroundColor: "#141b26",
    borderWidth: 1,
    borderColor: "rgba(120,160,190,0.22)",
    borderRadius: 12,
    padding: 14,
    marginBottom: 12,
  },
  cardTitle: { color: "#e8eef4", fontSize: 18, fontWeight: "600" },
  cardSubtitle: { color: "#8fa3b8", fontSize: 14, marginTop: 3, marginBottom: 8 },
  bodyText: { color: "#a4b4c3", fontSize: 15, lineHeight: 22 },
  metaText: {
    color: "#8fa3b8",
    fontSize: 12,
    textTransform: "uppercase",
    marginBottom: 4,
    marginTop: -2,
  },
  statRow: {
    flexDirection: "row",
    justifyContent: "space-between",
    alignItems: "center",
    paddingVertical: 6,
    borderBottomWidth: 1,
    borderBottomColor: "rgba(255,255,255,0.05)",
  },
  statLabel: { color: "#8fa3b8", fontSize: 13 },
  statValue: { color: "#e8eef4", fontSize: 13, fontWeight: "600", flexShrink: 1, textAlign: "right" },
  button: {
    marginTop: 10,
    backgroundColor: "#3ecfd4",
    borderRadius: 8,
    minHeight: 44,
    justifyContent: "center",
    alignItems: "center",
    paddingHorizontal: 12,
  },
  buttonDisabled: { opacity: 0.45 },
  buttonSecondary: {
    backgroundColor: "#1a2332",
    borderWidth: 1,
    borderColor: "rgba(90, 200, 220, 0.35)",
  },
  buttonDanger: {
    backgroundColor: "transparent",
    borderWidth: 1,
    borderColor: "rgba(232,106,106,0.45)",
  },
  buttonText: { color: "#070a0f", fontSize: 15, fontWeight: "700" },
  buttonTextSecondary: { color: "#e8eef4" },
  buttonTextDanger: { color: "#e86a6a" },
  hullTrack: {
    height: 7,
    borderRadius: 999,
    overflow: "hidden",
    backgroundColor: "#1a2332",
    marginVertical: 8,
  },
  hullFill: {
    height: "100%",
    backgroundColor: "#3ecfd4",
  },
  hullFillLow: {
    backgroundColor: "#e86a6a",
  },
  logItem: {
    borderLeftWidth: 3,
    borderLeftColor: "#2a9a9e",
    backgroundColor: "#1a2332",
    borderRadius: 8,
    paddingVertical: 8,
    paddingHorizontal: 10,
    marginBottom: 8,
  },
  logTime: { color: "#8fa3b8", fontSize: 11, marginBottom: 2 },
  logText: { color: "#d5dfe9", fontSize: 14 },
  tabBar: {
    flexDirection: "row",
    borderTopWidth: 1,
    borderTopColor: "rgba(120,160,190,0.22)",
    backgroundColor: "#0f141c",
    paddingBottom: 6,
    paddingTop: 6,
    paddingHorizontal: 4,
  },
  tabButton: {
    flex: 1,
    minHeight: 52,
    justifyContent: "center",
    alignItems: "center",
    borderRadius: 8,
  },
  tabButtonActive: {
    backgroundColor: "rgba(62,207,212,0.14)",
  },
  tabText: {
    color: "#8fa3b8",
    fontSize: 11,
    textTransform: "uppercase",
    letterSpacing: 0.5,
    fontWeight: "600",
  },
  tabTextActive: {
    color: "#3ecfd4",
  },
});
