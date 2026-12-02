export const NIGERIAN_HUBS = [
  { name: "Lekki Phase 1", city: "Lagos", state: "Lagos", lat: 6.447, lon: 3.472, x: 25, y: 74 },
  { name: "Victoria Island", city: "Lagos", state: "Lagos", lat: 6.428, lon: 3.422, x: 15, y: 79 },
  { name: "Ikoyi", city: "Lagos", state: "Lagos", lat: 6.454, lon: 3.435, x: 20, y: 70 },
  { name: "Oniru", city: "Lagos", state: "Lagos", lat: 6.427, lon: 3.448, x: 23, y: 82 },
  { name: "Ikeja, Lagos", city: "Lagos", state: "Lagos", lat: 6.6018, lon: 3.3515, x: 14, y: 65 },
  { name: "Oke-Ilewo, Abeokuta", city: "Abeokuta", state: "Ogun", lat: 7.1364, lon: 3.3441, x: 17, y: 56 },
  { name: "Bodija, Ibadan", city: "Ibadan", state: "Oyo", lat: 7.4193, lon: 3.9068, x: 28, y: 51 },
  { name: "GRA, Benin City", city: "Benin City", state: "Edo", lat: 6.3176, lon: 5.6145, x: 43, y: 72 },
  { name: "Wuse II, Abuja", city: "Abuja", state: "FCT", lat: 9.0765, lon: 7.476, x: 54, y: 40 },
  { name: "Maitama, Abuja", city: "Abuja", state: "FCT", lat: 9.0882, lon: 7.4934, x: 59, y: 35 },
  { name: "Garki, Abuja", city: "Abuja", state: "FCT", lat: 9.0339, lon: 7.4892, x: 52, y: 45 },
  { name: "Nassarawa, Kano", city: "Kano", state: "Kano", lat: 11.9964, lon: 8.5453, x: 66, y: 17 },
  { name: "New Haven, Enugu", city: "Enugu", state: "Enugu", lat: 6.4584, lon: 7.5142, x: 65, y: 68 },
  { name: "GRA Phase 2, Port Harcourt", city: "Port Harcourt", state: "Rivers", lat: 4.8242, lon: 7.0037, x: 57, y: 86 },
  { name: "Ewet Housing, Uyo", city: "Uyo", state: "Akwa Ibom", lat: 5.0211, lon: 7.9344, x: 74, y: 83 },
];

export const NIGERIAN_CITIES = [
  { label: "Lagos", defaultPickup: "Lekki Phase 1" },
  { label: "Abuja", defaultPickup: "Wuse II, Abuja" },
  { label: "Port Harcourt", defaultPickup: "GRA Phase 2, Port Harcourt" },
  { label: "Ibadan", defaultPickup: "Bodija, Ibadan" },
  { label: "Kano", defaultPickup: "Nassarawa, Kano" },
  { label: "Enugu", defaultPickup: "New Haven, Enugu" },
  { label: "Benin City", defaultPickup: "GRA, Benin City" },
  { label: "Uyo", defaultPickup: "Ewet Housing, Uyo" },
];

export function findHub(label) {
  if (!label) return null;
  const lower = label.trim().toLowerCase();
  return (
    NIGERIAN_HUBS.find((h) => h.name.toLowerCase() === lower) ||
    NIGERIAN_HUBS.find(
      (h) =>
        lower.includes(h.name.toLowerCase()) ||
        lower.includes(h.city.toLowerCase()),
    ) ||
    null
  );
}

export function pointToNigeriaLocation(xPct, yPct) {
  // Clamp inside map bounds
  const x = Math.max(6, Math.min(94, xPct));
  const y = Math.max(8, Math.min(92, yPct));
  const lon = Number((2.7 + (x / 100) * 11.2).toFixed(4));
  const lat = Number((13.4 - (y / 100) * 9.0).toFixed(4));

  let nearest = NIGERIAN_HUBS[0];
  let bestDist = Infinity;
  for (const h of NIGERIAN_HUBS) {
    const d = Math.hypot(h.x - x, h.y - y);
    if (d < bestDist) {
      bestDist = d;
      nearest = h;
    }
  }

  const label =
    bestDist < 5.5
      ? nearest.name
      : `Pin near ${nearest.name} (${lat.toFixed(2)}°N, ${lon.toFixed(2)}°E)`;

  return {
    label,
    coords: { lat, lon },
    x,
    y,
    city: nearest.city,
  };
}

export function coordsToMapPoint(label, suppliedCoords) {
  const exact = NIGERIAN_HUBS.find(
    (h) => h.name.toLowerCase() === (label || "").trim().toLowerCase(),
  );
  if (exact) return { x: exact.x, y: exact.y, name: exact.name };

  if (
    suppliedCoords &&
    typeof suppliedCoords.lat === "number" &&
    typeof suppliedCoords.lon === "number"
  ) {
    const x = Math.max(8, Math.min(92, ((suppliedCoords.lon - 2.7) / 11.2) * 100));
    const y = Math.max(10, Math.min(90, ((13.4 - suppliedCoords.lat) / 9.0) * 100));
    return { x, y, name: label };
  }

  const fuzzy = findHub(label);
  if (fuzzy) {
    return {
      x: Math.max(10, Math.min(90, fuzzy.x + 3)),
      y: Math.max(12, Math.min(88, fuzzy.y - 3)),
      name: label,
    };
  }

  return null;
}
