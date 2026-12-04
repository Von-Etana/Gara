const profiles = {
  customer: { name: "Gara", slug: "gara", scheme: "gara", package: "com.gara.mobility", role: "Customer" },
  pilot: { name: "Pilot App", slug: "gara-pilot", scheme: "garapilot", package: "com.gara.pilot", role: "Pilot" },
  mobility: { name: "Mobility Partner App", slug: "gara-mobility-partner", scheme: "garamobility", package: "com.gara.mobilitypartner", role: "Mobility Partner" },
  service: { name: "Service Partner App", slug: "gara-service-partner", scheme: "garaservice", package: "com.gara.servicepartner", role: "Service Partner" },
};

module.exports = ({ config }) => {
  const profile = profiles[process.env.GARA_APP_VARIANT || "customer"] || profiles.customer;
  return {
    ...config,
    name: profile.name,
    slug: profile.slug,
    scheme: profile.scheme,
    ios: { ...config.ios, bundleIdentifier: profile.package },
    android: { ...config.android, package: profile.package },
    extra: { ...config.extra, garaRole: profile.role },
  };
};
