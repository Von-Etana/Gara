import { Platform } from "react-native";
import Constants from "expo-constants";
import * as SecureStore from "expo-secure-store";

const host =
  Platform.OS === "web"
    ? globalThis.location?.hostname
    : Constants.expoConfig?.hostUri?.split(":")[0];
const base =
  process.env.EXPO_PUBLIC_API_URL || `http://${host || "localhost"}:8765/api`;

const TOKEN_KEY = "gara-preview-v1";
const REFRESH_KEY = "gara-refresh-v1";

let session;

export async function hasSavedSession() {
  return Boolean(await storeGet(TOKEN_KEY));
}

async function storeGet(key) {
  return Platform.OS === "web"
    ? localStorage.getItem(key)
    : SecureStore.getItemAsync(key);
}

async function storeSet(key, val) {
  if (Platform.OS === "web") {
    if (val) localStorage.setItem(key, val);
    else localStorage.removeItem(key);
  } else if (val) {
    await SecureStore.setItemAsync(key, val);
  } else {
    await SecureStore.deleteItemAsync(key);
  }
}

function makeIdempotencyKey() {
  if (typeof globalThis.crypto?.randomUUID === "function") {
    return globalThis.crypto.randomUUID();
  }
  return `gara-${Date.now()}-${Math.random().toString(36).slice(2, 10)}`;
}

async function request(path, role, body, token, idempotencyKey, method) {
  const isPost = body !== undefined;
  const response = await fetch(base + path, {
    method: method || (isPost ? "POST" : "GET"),
    headers: {
      Accept: "application/json",
      "Content-Type": "application/json",
      "X-Gara-Role": role,
      Authorization: "Bearer " + (token || ""),
      ...(isPost && idempotencyKey ? { "Idempotency-Key": idempotencyKey } : {}),
    },
    ...(isPost ? { body: JSON.stringify(body) } : {}),
  });
  const result = await response.json();
  if (!response.ok) {
    const err = new Error(
      Object.values(result.errors || {}).flat()[0] ||
        result.message ||
        "Please try again.",
    );
    err.status = response.status;
    throw err;
  }
  return result;
}

async function refreshSession() {
  const rt = await storeGet(REFRESH_KEY);
  if (!rt) return null;
  try {
    const res = await request("/v1/auth/refresh", "Customer", {
      refresh_token: rt,
    });
    await storeSet(TOKEN_KEY, res.access_token);
    await storeSet(REFRESH_KEY, res.refresh_token);
    session = Promise.resolve(res.access_token);
    return res.access_token;
  } catch {
    await storeSet(REFRESH_KEY, null);
    return null;
  }
}

async function connect() {
  let token = await storeGet(TOKEN_KEY);
  if (!token) {
    token = (await request("/preview", "Customer", {})).token;
    await storeSet(TOKEN_KEY, token);
  }
  return token;
}

export async function api(path, role, body, method) {
  session ||= connect().catch((error) => {
    session = undefined;
    throw error;
  });
  const idempotencyKey = body !== undefined ? makeIdempotencyKey() : undefined;
  const token = await session;
  try {
    return await request(path, role, body, token, idempotencyKey, method);
  } catch (err) {
    if (err.status === 401) {
      const refreshed = await refreshSession();
      if (refreshed) {
        return await request(path, role, body, refreshed, idempotencyKey, method);
      }
    }
    throw err;
  }
}

export async function signIn(token) {
  const account = await request("/me", "Customer", undefined, token);
  await storeSet(TOKEN_KEY, token);
  await storeSet(REFRESH_KEY, null);
  session = Promise.resolve(token);
  return account;
}

export async function getProfile(role = "Customer") {
  return api("/v1/auth/profile", role);
}

export async function updateProfile(role = "Customer", profile = {}) {
  return api("/v1/auth/profile", role, profile);
}

export async function requestOtp(channel, identifier) {
  return request("/v1/auth/otp/request", "Customer", {
    channel,
    identifier,
    purpose: "login",
  });
}

export async function verifyOtp(channel, identifier, code, name) {
  const res = await request("/v1/auth/otp/verify", "Customer", {
    channel,
    identifier,
    code,
    name: name || undefined,
    platform: Platform.OS,
  });
  await storeSet(TOKEN_KEY, res.access_token);
  await storeSet(REFRESH_KEY, res.refresh_token);
  session = Promise.resolve(res.access_token);
  return res.account;
}

export async function upload(path, role, form) {
  const res = await fetch(base + path, {
    method: "POST",
    headers: {
      Accept: "application/json",
      Authorization: "Bearer " + (await session),
      "X-Gara-Role": role,
    },
    body: form,
  });
  const data = await res.json();
  if (!res.ok)
    throw new Error(Object.values(data.errors || {}).flat()[0] || data.message);
  return data;
}

export async function updatePresence(role, isOnline, coords = {}) {
  return api("/v1/partners/presence", role, {
    is_online: isOnline,
    ...coords,
  });
}

export async function rateOrder(role, orderId, score, comment) {
  return api(`/v1/orders/${orderId}/rate`, role, { score, comment });
}

export async function triggerSos(role, orderId, message) {
  return api(`/v1/orders/${orderId}/sos`, role, { message });
}

export async function getWallet(role) {
  return api("/v1/wallet", role);
}

export async function topUpWallet(role, amount) {
  return api("/v1/wallet/topup", role, { amount });
}

export async function getPartnerPayouts(role) {
  return api("/v1/partners/payouts", role);
}

export async function savePartnerPayoutAccount(role, account) {
  return api("/v1/partners/payout-account", role, account, "PUT");
}

export async function requestPartnerWithdrawal(role, amount) {
  return api("/v1/partners/withdrawals", role, { amount });
}

export async function getPilotManifest(role) {
  return api("/v1/deliveries/manifest", role);
}

export async function getPackageDetails(role, orderId) {
  return api(`/v1/orders/${orderId}/package`, role);
}

export async function batchFlexiOrder(role, orderId) {
  return api(`/v1/orders/${orderId}/package/batch`, role, {});
}

// Delivery execution APIs used by the Pilot handover workflow.
// Keeping these in one client module makes the mobile role switch safe to
// evolve from the legacy preview jobs endpoint to the production v1 API.
export async function getDeliveryPackage(role, orderId) {
  return api(`/v1/orders/${orderId}/package`, role);
}

export async function submitDeliveryProof(role, orderId, proof) {
  return api(`/v1/orders/${orderId}/package/proof`, role, proof);
}

export async function reportDeliveryException(role, orderId, exception) {
  return api(`/v1/orders/${orderId}/package/exception`, role, exception);
}

export async function createDeliveryBatch(role, orderId) {
  return api(`/v1/orders/${orderId}/package/batch`, role, {});
}

export async function listOrders(role) {
  return api("/v1/orders", role);
}
