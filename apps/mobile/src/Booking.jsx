import { useRef, useState } from "react";
import {
  Image,
  Platform,
  Pressable,
  StyleSheet,
  Switch,
  TextInput,
  View,
  Animated,
  PanResponder,
} from "react-native";
import { api } from "./lib/api";
import NigeriaMap from "./NigeriaMap";
import { findHub, NIGERIAN_HUBS } from "./nigeriaPlaces";
import SchedulePicker from "./SchedulePicker";
import { fonts, images, money } from "./theme";
import { Btn, c, Choices, Field, Icon, RouteTimeline, s, T } from "./ui";

export { money };

const RIDE_TIERS = [
  {
    id: "Economy Ride",
    title: "Economy Ride",
    subtitle: "Everyday comfort · 4 seats",
    eta: "5–12 min",
    image: images.taxiCar,
  },
  {
    id: "VIP",
    title: "VIP Executive",
    subtitle: "Premium sedan · priority pickup",
    eta: "4–10 min",
    image: images.vipExecutiveSource,
  },
  {
    id: "First Class",
    title: "First Class",
    subtitle: "Chauffeur flagship · quiet cabin",
    eta: "5–12 min",
    image: images.firstClassSource,
  },
];

const DELIVERY_TIERS = [
  {
    id: "Flexi",
    title: "Flexi",
    subtitle: "Same-day batched · up to 5 hrs",
    eta: "Within 5 hrs",
    image: images.truck,
  },
  {
    id: "Economy Delivery",
    title: "Economy Delivery",
    subtitle: "Direct courier · standard parcel",
    eta: "25–40 min",
    image: images.van,
  },
  {
    id: "Swift",
    title: "Swift Priority",
    subtitle: "Express dispatch rider · fastest",
    eta: "15–25 min",
    image: images.bike,
  },
];

function BoltLocationInput({
  role, // "pickup" | "destination" | "stop"
  value,
  placeholder,
  activeField,
  mapTarget,
  onFocusField,
  onChangeText,
  onClear,
  onToggleMapTarget,
  onRemove,
}) {
  const isMapActive = mapTarget === role;
  const isFocused = activeField === role;

  return (
    <View style={[b.boltRow, isFocused && b.boltRowFocused]}>
      <View style={b.dotSlot}>
        {role === "pickup" ? (
          <View style={b.originOuter}>
            <View style={b.originInner} />
          </View>
        ) : role === "stop" ? (
          <View style={b.stopDot} />
        ) : (
          <View style={b.destOuter}>
            <Icon name="map-pin" size={11} color={c.white} />
          </View>
        )}
      </View>

      <TextInput
        accessibilityLabel={placeholder}
        value={value}
        onFocus={() => onFocusField(role)}
        onChangeText={onChangeText}
        placeholder={placeholder}
        placeholderTextColor={c.regularText}
        maxLength={120}
        style={b.boltInput}
      />

      {!!value && (
        <Pressable
          onPress={onClear}
          style={b.clearBtn}
          accessibilityLabel={`Clear ${role}`}
        >
          <Icon name="x" size={14} color={c.muted} />
        </Pressable>
      )}

      <Pressable
        onPress={onToggleMapTarget}
        style={[b.mapPickBtn, isMapActive && b.mapPickBtnActive]}
        accessibilityRole="button"
        accessibilityLabel={`Select ${role} on map`}
      >
        <Icon
          name="crosshair"
          size={13}
          color={isMapActive ? c.ink : c.muted}
        />
        <T bold size={11} color={isMapActive ? c.ink : c.muted}>
          Map
        </T>
      </Pressable>

      {onRemove && (
        <Pressable
          onPress={onRemove}
          style={b.clearBtn}
          accessibilityLabel="Remove stop"
        >
          <Icon name="trash-2" size={14} color={c.alert} />
        </Pressable>
      )}
    </View>
  );
}

export default function Booking({
  kind,
  role,
  places,
  initialCategory,
  initialPickup,
  initialDestination,
  initialSchedule = 0,
  done,
  close,
}) {
  const delivery = kind === "Delivery";
  const tiers = delivery ? DELIVERY_TIERS : RIDE_TIERS;
  const allKnownPlaces = Array.from(
    new Set([
      ...(places || []),
      ...NIGERIAN_HUBS.map((h) => h.name),
    ]),
  );

  const fallbackPickup = initialPickup || allKnownPlaces[0] || "Lekki Phase 1";
  const fallbackDest =
    initialDestination !== undefined
      ? initialDestination
      : allKnownPlaces.find((p) => p !== fallbackPickup) || "Victoria Island";

  const [form, update] = useState({
    pickup: fallbackPickup,
    destination: fallbackDest,
    pickup_coords: findHub(fallbackPickup)
      ? { lat: findHub(fallbackPickup).lat, lon: findHub(fallbackPickup).lon }
      : null,
    destination_coords: findHub(fallbackDest)
      ? { lat: findHub(fallbackDest).lat, lon: findHub(fallbackDest).lon }
      : null,
    stop: null,
    stop_coords: null,
    category: initialCategory || tiers[0].id,
    passengers: 1,
    bags: 0,
    shared: false,
    handling: "Handy",
    customer: "",
    notes: "",
    schedule: initialSchedule,
    scheduled_at: null,
    weight: "1",
    length: "20",
    width: "15",
    height: "10",
  });

  const [offer, setOffer] = useState(null);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState("");
  const [mapTarget, setMapTarget] = useState("destination");
  const [sheetOpen, setSheetOpen] = useState(true);
  // Stable gesture refs intentionally persist across renders.
  // eslint-disable-next-line react-hooks/refs
  const sheetY = useRef(new Animated.Value(0)).current;
  // eslint-disable-next-line react-hooks/refs
  const pan = useRef(PanResponder.create({
    onMoveShouldSetPanResponder: (_, g) => Math.abs(g.dy) > 8,
    onPanResponderMove: (_, g) => sheetY.setValue(Math.max(-140, Math.min(110, g.dy))),
    onPanResponderRelease: (_, g) => {
      setSheetOpen(g.dy < -35);
      Animated.spring(sheetY, { toValue: 0, useNativeDriver: true, bounciness: 5 }).start();
    },
  })).current;
  const [activeField, setActiveField] = useState(null);
  const [showStopField, setShowStopField] = useState(false);

  function set(key, value) {
    update((prev) => ({
      ...prev,
      [key]: value,
      ...(key === "category" ? { shared: false } : {}),
    }));
    setOffer(null);
    setError("");
  }

  function handleLocationText(field, text) {
    const hub = findHub(text);
    const coordsKey = `${field}_coords`;
    update((prev) => ({
      ...prev,
      [field]: text,
      [coordsKey]:
        hub && hub.name.toLowerCase() === text.trim().toLowerCase()
          ? { lat: hub.lat, lon: hub.lon }
          : null,
    }));
    setOffer(null);
    setError("");
  }

  function pickSuggestion(field, hubObj) {
    const coordsKey = `${field}_coords`;
    update((prev) => ({
      ...prev,
      [field]: hubObj.name,
      [coordsKey]: { lat: hubObj.lat, lon: hubObj.lon },
    }));
    setActiveField(null);
    setOffer(null);
    setError("");
  }

  function handleMapPick(picked) {
    const target = mapTarget || "destination";
    const coordsKey = `${target}_coords`;
    update((prev) => ({
      ...prev,
      [target]: picked.label,
      [coordsKey]: picked.coords,
    }));
    if (target === "pickup" && !form.destination) {
      setMapTarget("destination");
    }
    setActiveField(null);
    setOffer(null);
    setError("");
  }

  function swapStops() {
    update((prev) => ({
      ...prev,
      pickup: prev.destination,
      destination: prev.pickup,
      pickup_coords: prev.destination_coords,
      destination_coords: prev.pickup_coords,
    }));
    setOffer(null);
    setError("");
  }

  async function submit() {
    if (!offer) {
      if (!form.pickup.trim()) {
        setError("Enter or pick a pickup location on the map.");
        return;
      }
      if (!form.destination.trim()) {
        setError("Enter or pick a destination on the map.");
        return;
      }
    }
    setBusy(true);
    setError("");
    try {
      if (offer) {
        // Prefer the production order lifecycle. The legacy endpoint remains
        // a safe fallback for preview sessions created before OTP sign-in.
        try {
          await api(`/v1/orders/${offer.id}/confirm`, role, {});
        } catch (v1Error) {
          if (![401, 404, 422].includes(v1Error.status)) throw v1Error;
          await api("/jobs/" + offer.id, role, { action: "Requested" });
        }
        done();
      } else {
        let quote;
        try {
          quote = await api("/v1/orders/quotes", role, form);
        } catch (v1Error) {
          if (![401, 404, 422].includes(v1Error.status)) throw v1Error;
          quote = await api("/quote", role, form);
        }
        setOffer(quote);
      }
    } catch (e) {
      setError(e.message);
    } finally {
      setBusy(false);
    }
  }

  // Autocomplete suggestions for activeField
  const query = activeField ? (form[activeField] || "").trim().toLowerCase() : "";
  const suggestions = activeField
    ? NIGERIAN_HUBS.filter((h) => {
        if (
          activeField === "destination" &&
          h.name.toLowerCase() === form.pickup.trim().toLowerCase()
        ) {
          return false;
        }
        if (
          activeField === "pickup" &&
          h.name.toLowerCase() === form.destination.trim().toLowerCase()
        ) {
          return false;
        }
        if (!query) return true;
        return (
          h.name.toLowerCase().includes(query) ||
          h.city.toLowerCase().includes(query) ||
          h.state.toLowerCase().includes(query)
        );
      }).slice(0, 6)
    : [];

  return (
    <View style={s.group}>
      {/* Header */}
      <View style={s.between}>
        <Pressable
          onPress={offer ? () => setOffer(null) : close}
          style={b.backBtn}
          accessibilityRole="button"
          accessibilityLabel="Go back"
        >
          <Icon name="arrow-left" size={19} color={c.ink} />
        </Pressable>
        <View style={{ flex: 1 }}>
          <T bold size={20}>
            {offer
              ? "Confirm booking"
              : delivery
                ? "Send a package"
                : "Select your ride"}
          </T>
          <T size={12} color={c.muted} numberOfLines={1}>
            {role === "Service Partner"
              ? "Booking on behalf of customer · Nigeria"
              : "Type any Nigerian address or tap the map like Bolt"}
          </T>
        </View>
        {!offer && (
          <Pressable
            onPress={swapStops}
            style={b.swapBtn}
            accessibilityRole="button"
            accessibilityLabel="Swap pickup and destination"
          >
            <Icon name="repeat" size={16} color={c.ink} />
          </Pressable>
        )}
      </View>

      {/* Bolt-Style Interactive Nigeria Map */}
      <NigeriaMap
        pickup={form.pickup}
        destination={form.destination}
        stop={form.stop}
        pickupCoords={form.pickup_coords}
        destinationCoords={form.destination_coords}
        stopCoords={form.stop_coords}
        height={440}
        selectionMode={offer ? undefined : mapTarget}
        onPickFromMap={offer ? undefined : handleMapPick}
        badgeText={
          offer
            ? `${offer.quote.distance} km · ${offer.quote.eta}`
            : `Tap map to set ${mapTarget}`
        }
      />

      {/* eslint-disable-next-line react-hooks/refs */}
      <Animated.View {...pan.panHandlers} style={[b.bookingSheet, { transform: [{ translateY: sheetY }] }, !sheetOpen && b.bookingSheetMinimized]}>
        <View style={b.sheetHandle}><View style={b.sheetHandleBar} /><T size={11} color={c.muted}>{sheetOpen ? "Swipe down to see more map" : "Swipe up to continue booking"}</T></View>
      {offer ? (
        /* Fare Review Ticket */
        <View style={s.card}>
          <View style={s.between}>
            <View>
              <T size={12} semi color={c.muted}>
                LOCKED FARE ESTIMATE
              </T>
              <T weight="extra" tabular size={34} color={c.ink}>
                {money(offer.quote.fare)}
              </T>
            </View>
            <View style={b.tierPill}>
              <T bold size={12} color={c.ink}>
                {form.category}
              </T>
            </View>
          </View>

          <View style={s.dashedDivider} />

          <RouteTimeline
            pickup={form.pickup}
            stop={form.stop}
            destination={form.destination}
          />

          <View style={s.divider} />

          <View style={{ gap: 8 }}>
            <View style={s.between}>
              <T size={13} color={c.muted}>
                Base fare
              </T>
              <T semi tabular size={13}>
                {money(offer.quote.base)}
              </T>
            </View>
            <View style={s.between}>
              <T size={13} color={c.muted}>
                Distance ({offer.quote.distance} km)
              </T>
              <T semi tabular size={13}>
                {money(offer.quote.distanceFare)}
              </T>
            </View>
            {offer.quote.sizeFee > 0 && (
              <View style={s.between}>
                <T size={13} color={c.muted}>
                  Package size & weight
                </T>
                <T semi tabular size={13}>
                  {money(offer.quote.sizeFee)}
                </T>
              </View>
            )}
            {offer.quote.handlingFee > 0 && (
              <View style={s.between}>
                <T size={13} color={c.muted}>
                  {form.handling} handling
                </T>
                <T semi tabular size={13}>
                  {money(offer.quote.handlingFee)}
                </T>
              </View>
            )}
          </View>

          <View style={b.etaStrip}>
            <View style={s.row}>
              <Icon name="clock" size={15} color={c.successDeep} />
              <T semi size={12} color={c.successDeep} style={{ flex: 1 }}>
                Pickup{" "}
                {form.scheduled_at
                  ? `scheduled: ${form.scheduled_at}`
                  : form.schedule
                    ? `in ${form.schedule} min`
                    : `in ${offer.quote.pickupEta}`}{" "}
                · {delivery ? "Delivery" : "Journey"} {offer.quote.eta}
              </T>
            </View>
            <T size={12} color={c.muted}>
              {offer.quote.grace} min free waiting at pickup
              {delivery ? " and delivery" : ""}, then {money(offer.quote.waiting)}
              /min. Quote valid for 10 min.
            </T>
          </View>

          <Btn light small onPress={() => setOffer(null)} icon="edit-2">
            Modify route or options
          </Btn>
        </View>
      ) : (
        <>
          {role === "Service Partner" && (
            <View style={s.card}>
              <Field
                label="Customer reference"
                icon="user"
                value={form.customer}
                onChangeText={(v) => set("customer", v)}
                placeholder="Customer name or booking code"
              />
            </View>
          )}

          {/* Bolt-Style Pickup & Destination Input Card */}
          <View style={s.card}>
            <View style={s.between}>
              <T bold size={15}>
                {delivery ? "Pickup & drop-off locations" : "Where are you heading?"}
              </T>
              {!delivery && !showStopField && (
                <Pressable
                  onPress={() => {
                    setShowStopField(true);
                    setActiveField("stop");
                  }}
                  style={b.addStopBtn}
                >
                  <Icon name="plus" size={13} color={c.ink} />
                  <T semi size={12} color={c.ink}>
                    Add stop
                  </T>
                </Pressable>
              )}
            </View>

            <View style={{ gap: 8 }}>
              <BoltLocationInput
                role="pickup"
                value={form.pickup}
                placeholder="Enter pickup address or Nigerian city"
                activeField={activeField}
                mapTarget={mapTarget}
                onFocusField={setActiveField}
                onChangeText={(v) => handleLocationText("pickup", v)}
                onClear={() => handleLocationText("pickup", "")}
                onToggleMapTarget={() => {
                  setMapTarget("pickup");
                  setActiveField(null);
                }}
              />

              {showStopField && !delivery && (
                <BoltLocationInput
                  role="stop"
                  value={form.stop || ""}
                  placeholder="Optional stop along the route"
                  activeField={activeField}
                  mapTarget={mapTarget}
                  onFocusField={setActiveField}
                  onChangeText={(v) => handleLocationText("stop", v)}
                  onClear={() => handleLocationText("stop", "")}
                  onToggleMapTarget={() => {
                    setMapTarget("stop");
                    setActiveField(null);
                  }}
                  onRemove={() => {
                    setShowStopField(false);
                    update((prev) => ({
                      ...prev,
                      stop: null,
                      stop_coords: null,
                    }));
                    if (mapTarget === "stop") setMapTarget("destination");
                  }}
                />
              )}

              <BoltLocationInput
                role="destination"
                value={form.destination}
                placeholder="Where to? (e.g. Wuse II Abuja, GRA PH, Lekki)"
                activeField={activeField}
                mapTarget={mapTarget}
                onFocusField={setActiveField}
                onChangeText={(v) => handleLocationText("destination", v)}
                onClear={() => handleLocationText("destination", "")}
                onToggleMapTarget={() => {
                  setMapTarget("destination");
                  setActiveField(null);
                }}
              />
            </View>

            {/* Suggestions List when typing or focused */}
            {activeField && suggestions.length > 0 && (
              <View style={b.suggestionsBox}>
                <View style={s.between}>
                  <T semi size={11} color={c.regularText}>
                    SUGGESTED NIGERIAN HUBS ({activeField.toUpperCase()})
                  </T>
                  <Pressable onPress={() => setActiveField(null)}>
                    <T semi size={11} color={c.muted}>
                      Done
                    </T>
                  </Pressable>
                </View>
                {suggestions.map((hub) => (
                  <Pressable
                    key={hub.name}
                    onPress={() => pickSuggestion(activeField, hub)}
                    style={b.suggestionRow}
                  >
                    <View style={b.suggIcon}>
                      <Icon name="map-pin" size={14} color={c.ink} />
                    </View>
                    <View style={{ flex: 1 }}>
                      <T semi size={13}>
                        {hub.name}
                      </T>
                      <T size={11} color={c.muted}>
                        {hub.city}, {hub.state} State
                      </T>
                    </View>
                    <Icon name="arrow-up-left" size={14} color={c.muted} />
                  </Pressable>
                ))}
              </View>
            )}
          </View>

          {/* Vehicle / Delivery Tier Selection */}
          <View style={s.card}>
            <T bold size={15}>
              {delivery ? "Select delivery speed" : "Choose vehicle tier"}
            </T>
            <View style={{ gap: 10 }}>
              {tiers.map((tier) => {
                const active = form.category === tier.id;
                return (
                  <Pressable
                    key={tier.id}
                    accessibilityRole="radio"
                    accessibilityState={{ checked: active }}
                    onPress={() => set("category", tier.id)}
                    style={[b.tierCard, active && b.tierCardActive]}
                  >
                    <View style={[b.tierImgWrap, active && { backgroundColor: c.white }]}>
                      <Image source={tier.image} style={b.tierImg} />
                    </View>
                    <View style={{ flex: 1, gap: 2 }}>
                      <View style={s.row}>
                        <T bold size={15}>
                          {tier.title}
                        </T>
                        {tier.id === "Swift" && (
                          <View style={b.fastBadge}>
                            <T bold size={10} color={c.ink}>
                              FASTEST
                            </T>
                          </View>
                        )}
                      </View>
                      <T size={12} color={c.muted}>
                        {tier.subtitle}
                      </T>
                    </View>
                    <View style={{ alignItems: "flex-end", gap: 4 }}>
                      <T semi size={12} color={active ? c.ink : c.muted}>
                        {tier.eta}
                      </T>
                      <View style={[b.radioOuter, active && b.radioOuterActive]}>
                        {active && <View style={b.radioInner} />}
                      </View>
                    </View>
                  </Pressable>
                );
              })}
            </View>
          </View>

          {/* Calendar & Clock Pickup Time + Preferences */}
          <View style={s.card}>
            <SchedulePicker
              scheduleMinutes={form.schedule}
              onChange={({ scheduleMinutes, scheduledAt }) => {
                update((prev) => ({
                  ...prev,
                  schedule: scheduleMinutes,
                  scheduled_at: scheduledAt,
                }));
                setOffer(null);
                setError("");
              }}
            />

            <View style={s.divider} />

            {delivery ? (
              <>
                <Choices
                  label="Package handling"
                  items={["Handy", "Bulky", "Fragile"]}
                  value={form.handling}
                  change={(v) => set("handling", v)}
                />
                <View style={b.dimGrid}>
                  {[
                    ["weight", "Weight (kg)"],
                    ["length", "Length (cm)"],
                    ["width", "Width (cm)"],
                    ["height", "Height (cm)"],
                  ].map(([k, label]) => (
                    <View key={k} style={b.dimCell}>
                      <Field
                        label={label}
                        keyboardType="numeric"
                        value={form[k]}
                        onChangeText={(v) => set(k, v)}
                      />
                    </View>
                  ))}
                </View>
              </>
            ) : (
              <>
                <Choices
                  label="Passengers · up to 4 seats"
                  items={[1, 2, 3, 4]}
                  value={form.passengers}
                  change={(v) => set("passengers", v)}
                />
                <Choices
                  label="Standard bags · up to 2"
                  items={[0, 1, 2]}
                  value={form.bags}
                  change={(v) => set("bags", v)}
                />
                {form.category === "Economy Ride" && (
                  <View style={b.sharedBox}>
                    <View style={{ flex: 1, gap: 2 }}>
                      <T bold size={14}>
                        Allow shared ride
                      </T>
                      <T size={12} color={c.muted}>
                        Other passengers & stops may extend travel time
                      </T>
                    </View>
                    <Switch
                      accessibilityLabel="Allow a shared ride"
                      trackColor={{ false: c.border, true: c.primary }}
                      thumbColor={c.ink}
                      value={form.shared}
                      onValueChange={(v) => set("shared", v)}
                    />
                  </View>
                )}
              </>
            )}

            <Field
              label={
                delivery
                  ? "Handling instructions"
                  : "Accessibility or pickup notes"
              }
              icon="message-square"
              value={form.notes}
              onChangeText={(v) => set("notes", v)}
              placeholder="Optional gate code, landmark or call note"
            />
          </View>
        </>
      )}
      </Animated.View>

      {!!error && (
        <View accessibilityRole="alert" style={b.errBox}>
          <Icon name="alert-circle" size={16} color={c.alert} />
          <T size={13} color={c.alert} style={{ flex: 1 }}>
            {error}
          </T>
        </View>
      )}

      <Btn
        disabled={busy}
        loading={busy}
        icon={offer ? "check-circle" : "arrow-right"}
        onPress={submit}
      >
        {busy ? "Calculating…" : offer ? "Confirm booking" : "See fare estimate"}
      </Btn>
      <Btn light disabled={busy} onPress={close}>
        Back to home
      </Btn>
    </View>
  );
}

const b = StyleSheet.create({
  bookingSheet: { backgroundColor: c.white, borderRadius: 20, paddingTop: 12, marginTop: 10, borderWidth: 1, borderColor: c.border },
  bookingSheetMinimized: { maxHeight: 250, overflow: "hidden" },
  sheetHandle: { alignItems: "center", gap: 5, marginBottom: 8 },
  sheetHandleBar: { width: 42, height: 4, borderRadius: 4, backgroundColor: c.border },
  backBtn: {
    width: 40,
    height: 40,
    borderRadius: 12,
    backgroundColor: c.white,
    borderWidth: 1,
    borderColor: c.border,
    alignItems: "center",
    justifyContent: "center",
  },
  swapBtn: {
    width: 40,
    height: 40,
    borderRadius: 12,
    backgroundColor: c.primarySoft,
    alignItems: "center",
    justifyContent: "center",
  },
  addStopBtn: {
    flexDirection: "row",
    alignItems: "center",
    gap: 4,
    paddingHorizontal: 10,
    paddingVertical: 5,
    borderRadius: 14,
    backgroundColor: c.primarySoft,
  },
  boltRow: {
    flexDirection: "row",
    alignItems: "center",
    gap: 8,
    backgroundColor: c.bottomSheet,
    borderWidth: 1.2,
    borderColor: c.border,
    borderRadius: 14,
    paddingHorizontal: 10,
    minHeight: 48,
  },
  boltRowFocused: {
    backgroundColor: c.white,
    borderColor: c.ink,
  },
  dotSlot: {
    width: 24,
    alignItems: "center",
    justifyContent: "center",
  },
  originOuter: {
    width: 20,
    height: 20,
    borderRadius: 10,
    backgroundColor: c.primarySoft,
    borderWidth: 1.5,
    borderColor: c.primary,
    alignItems: "center",
    justifyContent: "center",
  },
  originInner: {
    width: 7,
    height: 7,
    borderRadius: 4,
    backgroundColor: c.ink,
  },
  stopDot: {
    width: 14,
    height: 14,
    borderRadius: 7,
    backgroundColor: c.activeBg,
    borderWidth: 2,
    borderColor: c.active,
  },
  destOuter: {
    width: 20,
    height: 20,
    borderRadius: 10,
    backgroundColor: c.ink,
    alignItems: "center",
    justifyContent: "center",
  },
  boltInput: {
    flex: 1,
    fontFamily: fonts.medium,
    fontSize: 14,
    color: c.primaryText,
    paddingVertical: 10,
    ...(Platform.OS === "web" ? { outlineStyle: "none" } : null),
  },
  clearBtn: {
    padding: 5,
  },
  mapPickBtn: {
    flexDirection: "row",
    alignItems: "center",
    gap: 4,
    backgroundColor: c.white,
    borderWidth: 1,
    borderColor: c.border,
    borderRadius: 10,
    paddingHorizontal: 9,
    paddingVertical: 6,
  },
  mapPickBtnActive: {
    backgroundColor: c.primary,
    borderColor: c.primary,
  },
  suggestionsBox: {
    backgroundColor: c.bottomSheet,
    borderRadius: 12,
    padding: 10,
    gap: 6,
    borderWidth: 1,
    borderColor: c.border,
  },
  suggestionRow: {
    flexDirection: "row",
    alignItems: "center",
    gap: 10,
    paddingVertical: 7,
    paddingHorizontal: 8,
    backgroundColor: c.white,
    borderRadius: 10,
  },
  suggIcon: {
    width: 28,
    height: 28,
    borderRadius: 14,
    backgroundColor: c.primarySoft,
    alignItems: "center",
    justifyContent: "center",
  },
  tierCard: {
    flexDirection: "row",
    alignItems: "center",
    gap: 12,
    padding: 12,
    borderRadius: 14,
    borderWidth: 1.5,
    borderColor: c.border,
    backgroundColor: c.white,
  },
  tierCardActive: {
    borderColor: c.primary,
    backgroundColor: c.primarySoft,
  },
  tierImgWrap: {
    width: 58,
    height: 44,
    borderRadius: 10,
    backgroundColor: c.bg,
    alignItems: "center",
    justifyContent: "center",
  },
  tierImg: {
    width: 44,
    height: 32,
    resizeMode: "contain",
  },
  fastBadge: {
    backgroundColor: c.primary,
    paddingHorizontal: 6,
    paddingVertical: 2,
    borderRadius: 6,
  },
  radioOuter: {
    width: 18,
    height: 18,
    borderRadius: 9,
    borderWidth: 1.5,
    borderColor: c.go,
    alignItems: "center",
    justifyContent: "center",
  },
  radioOuterActive: {
    borderColor: c.ink,
    backgroundColor: c.primary,
  },
  radioInner: {
    width: 7,
    height: 7,
    borderRadius: 4,
    backgroundColor: c.ink,
  },
  tierPill: {
    backgroundColor: c.primary,
    paddingHorizontal: 12,
    paddingVertical: 6,
    borderRadius: 20,
  },
  etaStrip: {
    backgroundColor: c.successBg,
    padding: 12,
    borderRadius: 12,
    gap: 4,
  },
  dimGrid: {
    flexDirection: "row",
    flexWrap: "wrap",
    gap: 10,
  },
  dimCell: {
    width: "48%",
    flexGrow: 1,
  },
  sharedBox: {
    flexDirection: "row",
    alignItems: "center",
    gap: 12,
    backgroundColor: c.bottomSheet,
    padding: 12,
    borderRadius: 12,
  },
  errBox: {
    flexDirection: "row",
    alignItems: "center",
    gap: 8,
    backgroundColor: c.alertBg,
    padding: 12,
    borderRadius: 12,
  },
});
