import { useEffect, useState } from "react";
import { Animated, Image, Pressable, StyleSheet, View } from "react-native";
import {
  coordsToMapPoint,
  NIGERIAN_HUBS,
  pointToNigeriaLocation,
} from "./nigeriaPlaces";
import { c, images, shadow } from "./theme";
import { Icon, T } from "./ui";

// Show primary hubs on the map cleanly without cluttering small viewports
const VISIBLE_PIN_NAMES = [
  "Lekki Phase 1",
  "Ikeja, Lagos",
  "Bodija, Ibadan",
  "Wuse II, Abuja",
  "Nassarawa, Kano",
  "New Haven, Enugu",
  "GRA Phase 2, Port Harcourt",
  "GRA, Benin City",
  "Ewet Housing, Uyo",
];

function Segment({ from, to, color = c.ink, dashed = false }) {
  const [size, setSize] = useState({ w: 320, h: 220 });
  const x1 = (from.x / 100) * size.w;
  const y1 = (from.y / 100) * size.h;
  const x2 = (to.x / 100) * size.w;
  const y2 = (to.y / 100) * size.h;
  const dx = x2 - x1;
  const dy = y2 - y1;
  const len = Math.hypot(dx, dy);
  const angle = `${(Math.atan2(dy, dx) * 180) / Math.PI}deg`;
  const cx = (x1 + x2) / 2;
  const cy = (y1 + y2) / 2;

  return (
    <View
      pointerEvents="none"
      onLayout={(e) => {
        const { width, height } = e.nativeEvent.layout;
        if (width > 0 && height > 0 && (width !== size.w || height !== size.h)) {
          setSize({ w: width, h: height });
        }
      }}
      style={StyleSheet.absoluteFill}
    >
      {len > 0 && (
        <View
          style={{
            position: "absolute",
            left: cx - len / 2,
            top: cy - 2,
            width: len,
            height: 4,
            borderRadius: 2,
            backgroundColor: dashed ? "transparent" : color,
            borderStyle: dashed ? "dashed" : "solid",
            borderBottomWidth: dashed ? 3 : 0,
            borderColor: color,
            transform: [{ rotate: angle }],
          }}
        />
      )}
    </View>
  );
}

export default function NigeriaMap({
  pickup = "Lekki Phase 1",
  destination,
  stop,
  pickupCoords,
  destinationCoords,
  stopCoords,
  height = 235,
  selectionMode, // "pickup" | "destination" | "stop" | undefined
  onPickFromMap, // ({ label, coords }) => void
  onSelectPlace, // (hubName) => void (for Home quick select)
  badgeText,
  showCars = true,
  compact = false,
}) {
  const [pulse] = useState(() => new Animated.Value(0));
  const [canvasSize, setCanvasSize] = useState({ w: 360, h: height });

  useEffect(() => {
    const loop = Animated.loop(
      Animated.sequence([
        Animated.timing(pulse, {
          toValue: 1,
          duration: 1800,
          useNativeDriver: true,
        }),
        Animated.timing(pulse, {
          toValue: 0,
          duration: 0,
          useNativeDriver: true,
        }),
      ]),
    );
    loop.start();
    return () => loop.stop();
  }, [pulse]);

  const pulseScale = pulse.interpolate({
    inputRange: [0, 1],
    outputRange: [1, 2.4],
  });
  const pulseOpacity = pulse.interpolate({
    inputRange: [0, 0.8, 1],
    outputRange: [0.55, 0.15, 0],
  });

  const pPoint =
    coordsToMapPoint(pickup, pickupCoords) || { x: 25, y: 74, name: pickup };
  const dPoint = destination ? coordsToMapPoint(destination, destinationCoords) : null;
  const sPoint = stop ? coordsToMapPoint(stop, stopCoords) : null;

  function handleCanvasTap(e) {
    if (!onPickFromMap && !onSelectPlace) return;
    const { locationX, locationY } = e.nativeEvent;
    if (typeof locationX !== "number" || typeof locationY !== "number") return;
    const xPct = (locationX / Math.max(1, canvasSize.w)) * 100;
    const yPct = (locationY / Math.max(1, canvasSize.h)) * 100;
    const picked = pointToNigeriaLocation(xPct, yPct);
    if (onPickFromMap) {
      onPickFromMap(picked);
    } else if (onSelectPlace) {
      onSelectPlace(picked.label);
    }
  }

  const visibleHubs = NIGERIAN_HUBS.filter(
    (h) =>
      VISIBLE_PIN_NAMES.includes(h.name) ||
      h.name === pickup ||
      h.name === destination ||
      h.name === stop,
  );

  // Check if pickup/destination/stop is a custom dropped pin not matching an exact hub dot
  const customPins = [
    { role: "pickup", label: pickup, point: pPoint },
    dPoint ? { role: "destination", label: destination, point: dPoint } : null,
    sPoint ? { role: "stop", label: stop, point: sPoint } : null,
  ].filter(
    (item) =>
      item &&
      !NIGERIAN_HUBS.some(
        (h) => h.name.toLowerCase() === (item.label || "").trim().toLowerCase(),
      ),
  );

  return (
    <Pressable
      onLayout={(e) => {
        const { width, height: h } = e.nativeEvent.layout;
        if (width > 0 && h > 0) setCanvasSize({ w: width, h });
      }}
      onPress={handleCanvasTap}
      accessibilityRole="button"
      accessibilityLabel="Interactive Nigeria map"
      style={[
        m.canvas,
        { height },
        selectionMode && m.canvasSelecting,
      ]}
    >
      <Image source={images.map} pointerEvents="none" style={m.mapImage} />
      {/* Atlantic Coastline & River Niger/Benue Geographic Terrain */}
      <View pointerEvents="none" style={m.atlanticBottom} />
      <View pointerEvents="none" style={m.nigerDeltaBay} />
      <View pointerEvents="none" style={m.riverNiger} />
      <View pointerEvents="none" style={m.riverBenue} />

      {/* Highway Corridors across Nigeria */}
      <View pointerEvents="none" style={m.hwyLagosIbadanAbuja} />
      <View pointerEvents="none" style={m.hwyAbujaKano} />
      <View pointerEvents="none" style={m.hwyAbujaPH} />
      <View pointerEvents="none" style={m.hwyEastWest} />

      {/* Subtle Terrain Watermark */}
      {!compact && (
        <View pointerEvents="none" style={m.waterLabel}>
          <T size={10} semi color="#7CA1BF" style={{ letterSpacing: 1.5 }}>
            ATLANTIC · GULF OF GUINEA
          </T>
        </View>
      )}

      {/* Route Polyline */}
      {dPoint && sPoint ? (
        <>
          <Segment from={pPoint} to={sPoint} color={c.primary} />
          <Segment from={sPoint} to={dPoint} color={c.ink} />
        </>
      ) : dPoint ? (
        <>
          <Segment from={pPoint} to={dPoint} color={c.primary} />
          <Segment from={pPoint} to={dPoint} color={c.ink} dashed />
        </>
      ) : null}

      {/* Fleet Vehicles */}
      {showCars && (
        <>
          <Image
            source={images.taxiCar}
            style={[m.carMarker, { left: "21%", top: "68%", transform: [{ rotate: "-18deg" }] }]}
          />
          <Image
            source={images.car}
            style={[m.carMarker, { left: "56%", top: "38%", transform: [{ rotate: "20deg" }] }]}
          />
          <Image
            source={images.taxiCar}
            style={[m.carMarker, { left: "60%", top: "80%", transform: [{ rotate: "12deg" }] }]}
          />
        </>
      )}

      {/* Hub Pins */}
      {visibleHubs.map((hub) => {
        const isPickup = hub.name === pickup;
        const isDest = hub.name === destination;
        const isStop = hub.name === stop;
        const shortLabel = hub.name.includes(",")
          ? hub.name.split(",")[1]?.trim() || hub.name
          : hub.name;

        return (
          <Pressable
            key={hub.name}
            onPress={(ev) => {
              ev.stopPropagation?.();
              if (onPickFromMap) {
                onPickFromMap({
                  label: hub.name,
                  coords: { lat: hub.lat, lon: hub.lon },
                });
              } else {
                onSelectPlace?.(hub.name);
              }
            }}
            style={[m.nodeWrap, { left: `${hub.x}%`, top: `${hub.y}%` }]}
          >
            {isPickup && (
              <Animated.View
                style={[
                  m.pulseRing,
                  {
                    transform: [{ scale: pulseScale }],
                    opacity: pulseOpacity,
                  },
                ]}
              />
            )}

            <View
              style={[
                m.pinBubble,
                isPickup && m.pinPickup,
                isDest && m.pinDest,
                isStop && m.pinStop,
              ]}
            >
              {isDest ? (
                <Icon name="flag" size={10} color={c.primary} />
              ) : isPickup ? (
                <View style={m.pickupCore} />
              ) : isStop ? (
                <T bold size={9} color={c.white}>
                  1
                </T>
              ) : (
                <View style={m.idleDot} />
              )}
            </View>

            <View
              style={[
                m.labelChip,
                (isPickup || isDest) && m.labelChipActive,
                isDest && { backgroundColor: c.ink },
              ]}
            >
              <T
                semi={isPickup || isDest}
                size={9}
                color={isDest ? c.white : c.primaryText}
                numberOfLines={1}
              >
                {shortLabel}
              </T>
            </View>
          </Pressable>
        );
      })}

      {/* Custom Dropped Bolt-Style Pins */}
      {customPins.map((pin) => (
        <View
          key={pin.role}
          pointerEvents="none"
          style={[
            m.nodeWrap,
            { left: `${pin.point.x}%`, top: `${pin.point.y}%` },
          ]}
        >
          {pin.role === "pickup" && (
            <Animated.View
              style={[
                m.pulseRing,
                {
                  transform: [{ scale: pulseScale }],
                  opacity: pulseOpacity,
                },
              ]}
            />
          )}
          <View
            style={[
              m.pinBubble,
              pin.role === "pickup"
                ? m.pinPickup
                : pin.role === "destination"
                  ? m.pinDest
                  : m.pinStop,
            ]}
          >
            {pin.role === "destination" ? (
              <Icon name="flag" size={10} color={c.primary} />
            ) : pin.role === "pickup" ? (
              <View style={m.pickupCore} />
            ) : (
              <T bold size={9} color={c.white}>
                1
              </T>
            )}
          </View>
          <View
            style={[
              m.labelChip,
              m.labelChipActive,
              pin.role === "destination" && { backgroundColor: c.ink },
            ]}
          >
            <T
              bold
              size={9}
              color={pin.role === "destination" ? c.white : c.ink}
              numberOfLines={1}
            >
              {pin.role === "pickup"
                ? "Pickup pin"
                : pin.role === "destination"
                  ? "Drop-off pin"
                  : "Stop pin"}
            </T>
          </View>
        </View>
      ))}

      {/* Top Status / Bolt Pin Mode Pill */}
      {!!badgeText && (
        <View pointerEvents="none" style={[m.topPill, shadow.card]}>
          <View
            style={[
              m.liveDot,
              selectionMode && { backgroundColor: c.primaryDeep },
            ]}
          />
          <T semi size={11} color={c.primaryText}>
            {badgeText}
          </T>
        </View>
      )}

      {/* Region Pill */}
      {!compact && (
        <View pointerEvents="none" style={[m.zonePill, shadow.card]}>
          <Icon name="navigation" size={11} color={c.ink} />
          <T bold size={11} color={c.ink}>
            Nigeria
          </T>
        </View>
      )}
    </Pressable>
  );
}

const m = StyleSheet.create({
  mapImage: { ...StyleSheet.absoluteFillObject, width: "100%", height: "100%", resizeMode: "cover", opacity: 0.28 },
  canvas: {
    width: "100%",
    backgroundColor: "#EFEFE7",
    borderRadius: 20,
    overflow: "hidden",
    position: "relative",
    borderWidth: 1,
    borderColor: c.border,
  },
  canvasSelecting: {
    borderColor: c.primary,
    borderWidth: 2,
  },
  atlanticBottom: {
    position: "absolute",
    bottom: 0,
    left: 0,
    right: 0,
    height: "18%",
    backgroundColor: "#CFE4F5",
    borderTopRightRadius: 90,
  },
  nigerDeltaBay: {
    position: "absolute",
    bottom: 0,
    left: "45%",
    width: "38%",
    height: "24%",
    backgroundColor: "#D7EAF8",
    borderTopLeftRadius: 50,
    borderTopRightRadius: 40,
  },
  riverNiger: {
    position: "absolute",
    top: "26%",
    left: "34%",
    width: 10,
    height: "58%",
    backgroundColor: "#D7EAF8",
    transform: [{ rotate: "-26deg" }],
  },
  riverBenue: {
    position: "absolute",
    top: "38%",
    left: "48%",
    width: "44%",
    height: 9,
    backgroundColor: "#D7EAF8",
    transform: [{ rotate: "-18deg" }],
  },
  hwyLagosIbadanAbuja: {
    position: "absolute",
    top: "54%",
    left: "12%",
    width: "46%",
    height: 5,
    backgroundColor: "#FFFFFF",
    borderWidth: 1,
    borderColor: "#DFDDD4",
    transform: [{ rotate: "-38deg" }],
  },
  hwyAbujaKano: {
    position: "absolute",
    top: "28%",
    left: "52%",
    width: "22%",
    height: 5,
    backgroundColor: "#FFFFFF",
    borderWidth: 1,
    borderColor: "#DFDDD4",
    transform: [{ rotate: "-58deg" }],
  },
  hwyAbujaPH: {
    position: "absolute",
    top: "62%",
    left: "44%",
    width: "26%",
    height: 5,
    backgroundColor: "#FFF5D6",
    borderWidth: 1,
    borderColor: "#EAD28B",
    transform: [{ rotate: "82deg" }],
  },
  hwyEastWest: {
    position: "absolute",
    top: "76%",
    left: "18%",
    width: "56%",
    height: 5,
    backgroundColor: "#FFFFFF",
    borderWidth: 1,
    borderColor: "#DFDDD4",
    transform: [{ rotate: "7deg" }],
  },
  waterLabel: {
    position: "absolute",
    bottom: 8,
    left: 14,
  },
  carMarker: {
    position: "absolute",
    width: 22,
    height: 22,
    resizeMode: "contain",
  },
  nodeWrap: {
    position: "absolute",
    marginLeft: -42,
    marginTop: -12,
    width: 84,
    alignItems: "center",
  },
  pulseRing: {
    position: "absolute",
    top: 0,
    width: 22,
    height: 22,
    borderRadius: 11,
    backgroundColor: c.primary,
  },
  pinBubble: {
    width: 20,
    height: 20,
    borderRadius: 10,
    backgroundColor: c.white,
    borderWidth: 1.5,
    borderColor: c.border,
    alignItems: "center",
    justifyContent: "center",
  },
  pinPickup: {
    backgroundColor: c.primary,
    borderColor: c.ink,
    borderWidth: 2.5,
    width: 24,
    height: 24,
    borderRadius: 12,
  },
  pinDest: {
    backgroundColor: c.ink,
    borderColor: c.primary,
    borderWidth: 2,
    width: 24,
    height: 24,
    borderRadius: 12,
  },
  pinStop: {
    backgroundColor: c.active,
    borderColor: c.white,
    borderWidth: 2,
  },
  pickupCore: {
    width: 7,
    height: 7,
    borderRadius: 4,
    backgroundColor: c.ink,
  },
  idleDot: {
    width: 5,
    height: 5,
    borderRadius: 3,
    backgroundColor: c.muted,
  },
  labelChip: {
    marginTop: 2,
    paddingHorizontal: 6,
    paddingVertical: 1.5,
    borderRadius: 7,
    backgroundColor: "rgba(255,255,255,0.92)",
    borderWidth: 1,
    borderColor: c.border,
  },
  labelChipActive: {
    borderColor: c.primary,
  },
  topPill: {
    position: "absolute",
    top: 10,
    left: 12,
    flexDirection: "row",
    alignItems: "center",
    gap: 6,
    backgroundColor: c.white,
    paddingHorizontal: 10,
    paddingVertical: 6,
    borderRadius: 20,
    borderWidth: 1,
    borderColor: c.border,
  },
  liveDot: {
    width: 7,
    height: 7,
    borderRadius: 4,
    backgroundColor: c.success,
  },
  zonePill: {
    position: "absolute",
    top: 10,
    right: 12,
    flexDirection: "row",
    alignItems: "center",
    gap: 5,
    backgroundColor: c.primary,
    paddingHorizontal: 10,
    paddingVertical: 6,
    borderRadius: 20,
  },
});
