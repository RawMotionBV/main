#!/usr/bin/env node
/**
 * Starts Metro + public tunnel and prints a clickable Expo Go link.
 * Uses localtunnel by default (works without signup).
 * Optional: set NGROK_AUTHTOKEN for ngrok instead of localtunnel.
 */
import { spawn } from "node:child_process";
import crypto from "node:crypto";
import { existsSync, readFileSync } from "node:fs";
import { createRequire } from "node:module";
import { fileURLToPath } from "node:url";
import path from "node:path";

const require = createRequire(import.meta.url);

const ROOT = path.resolve(path.dirname(fileURLToPath(import.meta.url)), "..");
const PORT = Number(process.env.EXPO_PORT || 8081);

loadEnvFile();

function loadEnvFile() {
  const envPath = path.join(ROOT, ".env");
  if (!existsSync(envPath)) return;
  for (const line of readFileSync(envPath, "utf8").split("\n")) {
    const trimmed = line.trim();
    if (!trimmed || trimmed.startsWith("#")) continue;
    const eq = trimmed.indexOf("=");
    if (eq === -1) continue;
    const key = trimmed.slice(0, eq).trim();
    let value = trimmed.slice(eq + 1).trim();
    if (
      (value.startsWith('"') && value.endsWith('"')) ||
      (value.startsWith("'") && value.endsWith("'"))
    ) {
      value = value.slice(1, -1);
    }
    if (process.env[key] === undefined) {
      process.env[key] = value;
    }
  }
}

function waitForMetro(child) {
  return new Promise((resolve, reject) => {
    const timeout = setTimeout(() => reject(new Error("Metro did not start in time")), 120000);
    const onData = (chunk) => {
      const text = chunk.toString();
      process.stdout.write(text);
      if (text.includes("Waiting on") || text.includes("Logs for your project")) {
        clearTimeout(timeout);
        resolve();
      }
    };
    child.stdout.on("data", onData);
    child.stderr.on("data", onData);
    child.on("exit", (code) => {
      clearTimeout(timeout);
      reject(new Error(`Metro exited early (code ${code ?? "unknown"})`));
    });
  });
}

function startExpo(extraEnv = {}) {
  return spawn("npx", ["expo", "start", "--port", String(PORT)], {
    cwd: ROOT,
    env: {
      ...process.env,
      CI: "1",
      EXPO_NO_TELEMETRY: "1",
      ...extraEnv,
    },
    stdio: ["ignore", "pipe", "pipe"],
  });
}

async function stopChild(child) {
  if (!child || child.killed) return;
  await new Promise((resolve) => {
    const timer = setTimeout(() => {
      child.kill("SIGKILL");
      resolve();
    }, 5000);
    child.once("exit", () => {
      clearTimeout(timer);
      resolve();
    });
    child.kill("SIGINT");
  });
}

function toExpoGoUrl(httpsTunnelUrl) {
  const parsed = new URL(httpsTunnelUrl);
  const host = parsed.hostname;
  const port = parsed.port || (parsed.protocol === "https:" ? "443" : "80");
  if (port === "443" || port === "80") {
    return `exp://${host}`;
  }
  return `exp://${host}:${port}`;
}

function expoGoDeepLink(expUrl) {
  return `https://expo.dev/go?url=${encodeURIComponent(expUrl)}`;
}

function startLocalTunnel(port) {
  return new Promise((resolve, reject) => {
    const child = spawn("npx", ["localtunnel", "--port", String(port)], {
      cwd: ROOT,
      stdio: ["ignore", "pipe", "pipe"],
    });

    let settled = false;
    const timeout = setTimeout(() => {
      if (!settled) {
        settled = true;
        child.kill("SIGINT");
        reject(new Error("localtunnel did not return a URL in time"));
      }
    }, 90000);

    const handleChunk = (chunk) => {
      const text = chunk.toString();
      process.stderr.write(text);
      const match = text.match(/https:\/\/[^\s]+\.loca\.lt/);
      if (match && !settled) {
        settled = true;
        clearTimeout(timeout);
        resolve({ httpsUrl: match[0], child });
      }
    };

    child.stdout.on("data", handleChunk);
    child.stderr.on("data", handleChunk);
    child.on("exit", (code) => {
      if (!settled) {
        settled = true;
        clearTimeout(timeout);
        reject(new Error(`localtunnel exited (code ${code ?? "unknown"})`));
      }
    });
  });
}

async function startNgrokTunnel(port) {
  const token = process.env.NGROK_AUTHTOKEN;
  if (!token) {
    throw new Error(
      "NGROK_AUTHTOKEN ontbreekt. Kopieer .env.example naar .env en plak je token van https://dashboard.ngrok.com/get-started/your-authtoken"
    );
  }

  const ngrok = require("@expo/ngrok");
  const connectOptions = {
    port,
    authtoken: token,
    onLogEvent: (msg) => {
      if (msg.includes("failed to auth") || msg.includes("ERR_NGROK")) {
        console.error("\nNgrok-auth mislukt. Controleer NGROK_AUTHTOKEN in .env\n");
      }
    },
  };

  // exp.direct werkt alleen met Expo's gedeelde ngrok; eigen accounts krijgen een *.ngrok-free.app URL.
  if (process.env.NGROK_USE_EXPO_HOST === "1") {
    const random = crypto.randomBytes(5).toString("base64url").replace(/^_+/g, "");
    connectOptions.hostname = `${random}-anonymous-${port}.exp.direct`;
  }

  const httpsUrl = await ngrok.connect(connectOptions);

  return {
    httpsUrl,
    child: null,
    stop: async () => ngrok.kill().catch(() => {}),
  };
}

function useNgrok() {
  if (process.env.TUNNEL_PROVIDER === "localtunnel") return false;
  if (process.env.TUNNEL_PROVIDER === "ngrok" || process.env.NGROK_AUTHTOKEN) return true;
  return false;
}

async function openPublicTunnel(port) {
  if (useNgrok()) {
    return startNgrokTunnel(port);
  }
  const lt = await startLocalTunnel(port);
  return {
    httpsUrl: lt.httpsUrl,
    child: lt.child,
    stop: async () => {
      if (lt.child) await stopChild(lt.child);
    },
  };
}

async function main() {
  let metro = null;
  let tunnelChild = null;
  let tunnelStop = async () => {};

  try {
    const tunnel = await openPublicTunnel(PORT);
    tunnelChild = tunnel.child;
    tunnelStop = tunnel.stop;

    const expUrl = toExpoGoUrl(tunnel.httpsUrl);
    const openLink = expoGoDeepLink(expUrl);

    metro = startExpo({
      EXPO_PACKAGER_PROXY_URL: tunnel.httpsUrl,
    });

    metro.stdout.on("data", (chunk) => process.stdout.write(chunk));
    metro.stderr.on("data", (chunk) => process.stderr.write(chunk));

    await waitForMetro(metro);

    console.log("\n==============================");
    console.log("Expo Go — open this link on your phone:");
    console.log(openLink);
    console.log("\nDirect exp URL:");
    console.log(expUrl);
    console.log("\nPublic tunnel (HTTPS):");
    console.log(tunnel.httpsUrl);
    console.log("==============================\n");

    const shutdown = async () => {
      await stopChild(metro);
      if (tunnelChild) await stopChild(tunnelChild);
      await tunnelStop();
      process.exit(0);
    };

    process.on("SIGINT", shutdown);
    process.on("SIGTERM", shutdown);
  } catch (error) {
    if (metro) await stopChild(metro);
    if (tunnelChild) await stopChild(tunnelChild);
    await tunnelStop();
    throw error;
  }
}

main().catch((error) => {
  console.error("\nFailed to start Expo Go link:", error.message || error);
  process.exit(1);
});
